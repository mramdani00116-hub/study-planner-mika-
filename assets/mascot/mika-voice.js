(() => {
  "use strict";

  const root = document.querySelector("[data-mika-widget]");
  if (!root) return;

  const panel = root.querySelector("[data-mika-panel]");
  const voiceButton = root.querySelector("[data-mika-voice]");
  const voiceStatus = root.querySelector("[data-mika-voice-status]");
  const closeButton = root.querySelector("[data-mika-close]");
  if (!voiceButton || !voiceStatus) return;

  const TOKEN_ENDPOINT = "api/gemini-live-token.php";
  const WS_ENDPOINT =
    "wss://generativelanguage.googleapis.com/ws/google.ai.generativelanguage.v1beta.GenerativeService.BidiGenerateContentConstrained?access_token=";
  const MODEL = "models/gemini-3.8-live";
  const OUTPUT_RATE = 24000;
  const INPUT_RATE = 16000;

  let socket = null;
  let connectPromise = null;
  let setupReady = false;
  let setupResolve = null;
  let setupReject = null;
  let isVoiceActive = false;
  let isConnecting = false;
  let recording = false;
  let voiceRequested = false;
  let audioOutputSeen = false;
  let mediaStream = null;
  let micSource = null;
  let processor = null;
  let silentGain = null;
  let audioContext = null;
  let playbackAnalyser = null;
  let playbackGain = null;
  let playbackCursor = 0;
  let activeSources = new Set();
  let meterFrame = 0;
  let inputTranscript = "";
  let outputTranscript = "";
  let closeRequested = false;

  function setVoiceStatus(message, state = "idle") {
    voiceStatus.textContent = message;
    voiceStatus.dataset.state = state;
    voiceButton.dataset.state = state;
    voiceButton.setAttribute("aria-pressed", String(voiceRequested || isVoiceActive));
  }

  function emit(name, detail) {
    root.dispatchEvent(new CustomEvent(name, { detail }));
  }

  function safeJsonParse(text) {
    try { return JSON.parse(text); } catch (_) { return null; }
  }

  function getPlannerSnapshot() {
    const read = (key, fallback) => {
      try {
        const raw = localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
      } catch (_) {
        return fallback;
      }
    };

    let tasks = [];
    let schedules = [];
    let profile = {};
    try {
      tasks = typeof window.getTasks === "function"
        ? window.getTasks()
        : read("sp_tasks", []);
    } catch (_) {
      tasks = read("sp_tasks", []);
    }
    try {
      schedules = typeof window.getJadwal === "function"
        ? window.getJadwal()
        : read("sp_jadwal", []);
    } catch (_) {
      schedules = read("sp_jadwal", []);
    }
    try {
      profile = typeof window.getProfile === "function"
        ? window.getProfile()
        : read("sp_profile", {});
    } catch (_) {
      profile = read("sp_profile", {});
    }

    const safeTasks = (Array.isArray(tasks) ? tasks : []).slice(0, 30).map((task) => ({
      name: String(task?.name || task?.judul || "Tugas").slice(0, 120),
      subject: String(task?.subject || task?.mataKuliah || "").slice(0, 80),
      deadline: String(task?.deadline || "").slice(0, 20),
      status: String(task?.status || "pending").slice(0, 30),
      priority: String(task?.priority || task?.prioritas || "").slice(0, 20)
    }));

    const safeSchedules = (Array.isArray(schedules) ? schedules : []).slice(0, 35).map((item) => ({
      name: String(item?.nama || item?.name || "Kegiatan").slice(0, 100),
      day: String(item?.hari || item?.day || "").slice(0, 20),
      start: String(item?.mulai || item?.start || "").slice(0, 10),
      end: String(item?.selesai || item?.end || "").slice(0, 10),
      room: String(item?.ruang || item?.room || "").slice(0, 80)
    }));

    const profileName = String(profile?.name || root.dataset.userName || "Teman").slice(0, 80);

    return {
      profileName,
      tasks: safeTasks,
      schedules: safeSchedules
    };
  }

  function makeSystemInstruction() {
    const snapshot = getPlannerSnapshot();
    const now = new Date();
    const dateLabel = now.toLocaleString("id-ID", {
      dateStyle: "full",
      timeStyle: "short"
    });

    return [
      "Kamu adalah Mika, teman belajar anime AI yang imut, ramah, dan ceria di Study Planner.",
      "Gunakan Bahasa Indonesia yang natural, hangat, ceria, santun, dan ringkas (1-3 kalimat).",
      "Gaya bicaramu lembut, manis, bersahabat, dan suportif layaknya sahabat belajar.",
      "Nama pengguna: " + snapshot.profileName + ".",
      "Waktu lokal browser saat ini: " + dateLabel + ".",
      "Jawab pertanyaan pengguna mengenai tugas, jadwal, atau motivasi belajar berdasarkan data Study Planner yang disertakan.",
      "Jika pengguna hanya menyapa atau mengajak ngobrol santai, tanggapi dengan riang dan antusias.",
      "Jangan mengarang tugas, jadwal, atau tenggat waktu jika tidak ada dalam data.",
      "Kamu tidak memiliki izin untuk mengubah data aplikasi secara sepihak.",
      "Data tugas dan jadwal pengguna:",
      JSON.stringify({
        profile: { name: snapshot.profileName },
        tasks: snapshot.tasks,
        schedules: snapshot.schedules
      })
    ].join("\n");
  }

  function buildSetupMessage() {
    return {
      setup: {
        model: MODEL,
        generationConfig: {
          responseModalities: ["AUDIO"],
          speechConfig: {
            voiceConfig: {
              prebuiltVoiceConfig: {
                voiceName: "Leda"
              }
            }
          }
        },
        realtimeInputConfig: {
          automaticActivityDetection: {
            disabled: false,
            prefixPaddingMs: 300,
            silenceDurationMs: 700
          }
        },
        inputAudioTranscription: {},
        outputAudioTranscription: {},
        systemInstruction: {
          parts: [{ text: makeSystemInstruction() }]
        }
      }
    };
  }

  async function ensureAudioContext() {
    if (!audioContext || audioContext.state === "closed") {
      audioContext = new (window.AudioContext || window.webkitAudioContext)({
        latencyHint: "interactive"
      });
      playbackAnalyser = audioContext.createAnalyser();
      playbackAnalyser.fftSize = 512;
      playbackGain = audioContext.createGain();
      playbackGain.gain.value = 1;
      playbackAnalyser.connect(playbackGain);
      playbackGain.connect(audioContext.destination);
    }
    if (audioContext.state === "suspended") {
      await audioContext.resume();
    }
    return audioContext;
  }

  async function fetchEphemeralToken() {
    const response = await fetch(TOKEN_ENDPOINT, {
      method: "POST",
      credentials: "same-origin",
      cache: "no-store",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest"
      },
      body: "{}"
    });

    let data;
    try {
      data = await response.json();
    } catch (err) {
      console.error("[Mika Voice] Gagal mengurai JSON dari server:", err);
      throw new Error("Format respons server tidak valid.");
    }
    if (!response.ok) {
      throw new Error(data?.error || `Tidak bisa mendapatkan token Gemini (HTTP ${response.status}).`);
    }
    if (!data?.token) {
      throw new Error("Server tidak mengembalikan token Gemini.");
    }
    return data.token;
  }

  function discardBrokenSocket() {
    const brokenSocket = socket;
    if (brokenSocket && (!setupReady || brokenSocket.readyState !== WebSocket.OPEN)) {
      socket = null;
      setupReady = false;
      try { brokenSocket.close(); } catch (_) {}
    }
    if (!setupReady) {
      setupResolve = null;
      setupReject = null;
    }
  }

  async function ensureConnection() {
    if (socket && socket.readyState === WebSocket.OPEN && setupReady) return;
    if (connectPromise) return connectPromise;
    if (closeRequested) closeRequested = false;

    connectPromise = (async () => {
      setVoiceStatus("Menghubungkan ke Gemini Live…", "connecting");
      await ensureAudioContext();
      const token = await fetchEphemeralToken();

      return new Promise((resolve, reject) => {
        let settled = false;
        setupResolve = () => {
          if (settled) return;
          settled = true;
          setupReady = true;
          resolve();
        };
        setupReject = (error) => {
          if (settled) return;
          settled = true;
          reject(error);
        };

        console.log("[Mika Voice] Membuka WebSocket ke Gemini Live...");
        const ws = new WebSocket(WS_ENDPOINT + encodeURIComponent(token));
        socket = ws;

        const timeout = window.setTimeout(() => {
          if (!setupReady && socket === ws) {
            setupReject(new Error("Gemini tidak menyelesaikan setup dalam 20 detik."));
            try { ws.close(); } catch (_) {}
          }
        }, 20000);

        ws.addEventListener("open", () => {
          if (socket !== ws) return;
          console.log("[Mika Voice] WebSocket terhubung! Mengirim pesan setup...");
          try {
            ws.send(JSON.stringify(buildSetupMessage()));
          } catch (error) {
            window.clearTimeout(timeout);
            setupReject(error);
            try { ws.close(); } catch (_) {}
          }
        });

        ws.addEventListener("message", async (event) => {
          if (socket !== ws) return;

          let rawText = "";
          if (event.data instanceof Blob) {
            rawText = await event.data.text();
          } else if (typeof event.data === "string") {
            rawText = event.data;
          } else if (event.data instanceof ArrayBuffer) {
            rawText = new TextDecoder().decode(event.data);
          } else {
            rawText = String(event.data || "");
          }

          // Ignore late events from a socket that has already been replaced.
          if (socket !== ws) return;
          const message = safeJsonParse(rawText);
          if (!message) return;

          if (message.setupComplete) {
            console.log("[Mika Voice] Setup berhasil diterima (setupComplete).");
            window.clearTimeout(timeout);
            setupResolve();
            if (isVoiceActive) {
              setVoiceStatus("Mika mendengarkan… bicara kapan saja", "recording");
            } else {
              setVoiceStatus("Terhubung · ketik pesan atau tekan 🎙 untuk mulai bicara", "ready");
            }
            return;
          }

          if (message.error) {
            const messageText = message.error.message || "Gemini Live mengirim error.";
            console.error("[Mika Voice] Pesan error dari server Gemini:", message.error);
            setVoiceStatus(messageText, "error");
            if (!setupReady) {
              window.clearTimeout(timeout);
              setupReject(new Error(messageText));
              try { ws.close(1008, "Gemini setup rejected"); } catch (_) {}
            } else {
              emit("mika:voice-error", { message: messageText });
            }
            return;
          }

          handleServerMessage(message);
        });

        ws.addEventListener("error", (event) => {
          if (socket !== ws) return;
          console.error("[Mika Voice] WebSocket error:", event);
          window.clearTimeout(timeout);
          const error = new Error("Koneksi WebSocket Gemini gagal. Periksa jaringan atau API Key.");
          if (!setupReady) {
            setupReject(error);
            try { ws.close(); } catch (_) {}
          } else {
            setVoiceStatus(error.message, "error");
            emit("mika:voice-error", { message: error.message });
          }
        });

        ws.addEventListener("close", (event) => {
          if (socket !== ws) return;
          console.warn("[Mika Voice] WebSocket close event: code=" + event.code + ", reason=" + event.reason);
          window.clearTimeout(timeout);
          const wasReady = setupReady;
          setupReady = false;
          socket = null;

          if (!settled) {
            setupReject(new Error(
              "Gemini menutup koneksi (" + event.code + (event.reason ? ": " + event.reason : "") + "). Periksa kuota/jaringan."
            ));
          } else if (!closeRequested && wasReady) {
            const closeMessage = "Koneksi Gemini Live terputus (" + event.code +
              (event.reason ? ": " + event.reason : "") + "). Kirim pesan lagi untuk menyambungkan ulang.";
            setVoiceStatus(closeMessage, "error");
            emit("mika:voice-error", { message: closeMessage });
            stopVoiceConversation(false);
          }
        });
      });
    })();

    try {
      await connectPromise;
    } finally {
      connectPromise = null;
    }
  }

  function handleServerMessage(message) {
    const serverContent = message.serverContent || message.server_content;
    if (!serverContent) return;

    const inputText = serverContent.inputTranscription?.text
      || serverContent.input_transcription?.text
      || "";
    if (inputText) inputTranscript += inputText;

    const outputText = serverContent.outputTranscription?.text
      || serverContent.output_transcription?.text
      || "";
    if (outputText) outputTranscript += outputText;

    const modelTurn = serverContent.modelTurn || serverContent.model_turn;
    const parts = modelTurn?.parts || [];
    for (const part of parts) {
      const inlineData = part.inlineData || part.inline_data;
      if (inlineData?.data && String(inlineData.mimeType || inlineData.mime_type || "").includes("audio/pcm")) {
        audioOutputSeen = true;
        setVoiceStatus("Mika sedang menjawab…", "processing");
        playPcmChunk(inlineData.data);
      }
      if (part.text && !outputText) {
        outputTranscript += part.text;
      }
    }

    if (serverContent.interrupted) {
      stopPlayback();
      if (isVoiceActive) {
        setVoiceStatus("Mika mendengarkan…", "recording");
      }
    }

    if (serverContent.turnComplete || serverContent.turn_complete) {
      const userText = inputTranscript.trim();
      const assistantText = outputTranscript.trim();

      if (userText) emit("mika:voice-user-text", { text: userText });
      if (assistantText) {
        emit("mika:voice-assistant-text", { text: assistantText });
      } else if (audioOutputSeen) {
        emit("mika:voice-assistant-text", { text: "Mika membalas lewat suara. 💜" });
      }

      inputTranscript = "";
      outputTranscript = "";
      audioOutputSeen = false;
      if (isVoiceActive) {
        setVoiceStatus("Mika mendengarkan… bicara kapan saja", "recording");
      } else {
        setVoiceStatus("Terhubung · tekan 🎙 untuk mulai bicara", "ready");
      }
    }
  }

  function base64ToBytes(base64) {
    const binary = atob(base64);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i += 1) {
      bytes[i] = binary.charCodeAt(i);
    }
    return bytes;
  }

  function playPcmChunk(base64) {
    if (!audioContext || !playbackAnalyser) return;
    const bytes = base64ToBytes(base64);
    const sampleCount = Math.floor(bytes.byteLength / 2);
    if (!sampleCount) return;

    const view = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength);
    const floatSamples = new Float32Array(sampleCount);
    for (let i = 0; i < sampleCount; i += 1) {
      floatSamples[i] = view.getInt16(i * 2, true) / 32768;
    }

    const buffer = audioContext.createBuffer(1, sampleCount, OUTPUT_RATE);
    buffer.copyToChannel(floatSamples, 0);

    const source = audioContext.createBufferSource();
    source.buffer = buffer;
    source.connect(playbackAnalyser);

    const startAt = Math.max(audioContext.currentTime + 0.015, playbackCursor);
    playbackCursor = startAt + buffer.duration;
    activeSources.add(source);
    source.addEventListener("ended", () => {
      activeSources.delete(source);
      if (activeSources.size === 0) {
        playbackCursor = audioContext.currentTime;
        stopMouthMeter();
      }
    }, { once: true });
    source.start(startAt);

    if (!meterFrame) startMouthMeter();
  }

  function startMouthMeter() {
    if (!playbackAnalyser || meterFrame) return;
    const samples = new Float32Array(playbackAnalyser.fftSize);

    const tick = () => {
      meterFrame = 0;
      if (!playbackAnalyser || activeSources.size === 0) {
        emit("mika:voice-level", { level: 0 });
        return;
      }

      playbackAnalyser.getFloatTimeDomainData(samples);
      let sum = 0;
      for (let i = 0; i < samples.length; i += 1) sum += samples[i] * samples[i];
      const rms = Math.sqrt(sum / samples.length);
      const level = Math.min(1, Math.max(0, (rms - 0.012) * 11));
      emit("mika:voice-level", { level });
      meterFrame = requestAnimationFrame(tick);
    };

    meterFrame = requestAnimationFrame(tick);
  }

  function stopMouthMeter() {
    if (meterFrame) cancelAnimationFrame(meterFrame);
    meterFrame = 0;
    emit("mika:voice-level", { level: 0 });
  }

  function stopPlayback() {
    for (const source of activeSources) {
      try { source.stop(); } catch (_) {}
    }
    activeSources.clear();
    if (audioContext) playbackCursor = audioContext.currentTime;
    stopMouthMeter();
  }

  function resampleFloat32(input, fromRate, toRate) {
    if (fromRate === toRate) return input;
    const ratio = fromRate / toRate;
    const outputLength = Math.max(1, Math.floor(input.length / ratio));
    const output = new Float32Array(outputLength);

    for (let i = 0; i < outputLength; i += 1) {
      const position = i * ratio;
      const left = Math.floor(position);
      const right = Math.min(left + 1, input.length - 1);
      const weight = position - left;
      output[i] = input[left] * (1 - weight) + input[right] * weight;
    }
    return output;
  }

  function floatToPcm16Base64(floatData) {
    const buffer = new ArrayBuffer(floatData.length * 2);
    const view = new DataView(buffer);
    for (let i = 0; i < floatData.length; i += 1) {
      const clamped = Math.max(-1, Math.min(1, floatData[i]));
      view.setInt16(i * 2, clamped < 0 ? clamped * 0x8000 : clamped * 0x7fff, true);
    }
    const bytes = new Uint8Array(buffer);
    let binary = "";
    const step = 0x8000;
    for (let i = 0; i < bytes.length; i += step) {
      binary += String.fromCharCode(...bytes.subarray(i, Math.min(i + step, bytes.length)));
    }
    return btoa(binary);
  }

  async function startMicrophone() {
    if (!navigator.mediaDevices?.getUserMedia) {
      throw new Error("Browser tidak mendukung mikrofon. Gunakan localhost atau HTTPS.");
    }

    const requestedStream = await navigator.mediaDevices.getUserMedia({
      audio: {
        channelCount: 1,
        echoCancellation: true,
        noiseSuppression: true,
        autoGainControl: true
      },
      video: false
    });

    // If the user toggled the microphone off while the browser permission
    // prompt was open, stop the newly granted stream immediately.
    if (!voiceRequested) {
      requestedStream.getTracks().forEach((track) => track.stop());
      return false;
    }

    mediaStream = requestedStream;
    await ensureAudioContext();
    micSource = audioContext.createMediaStreamSource(mediaStream);
    processor = audioContext.createScriptProcessor(2048, 1, 1);
    silentGain = audioContext.createGain();
    silentGain.gain.value = 0;

    processor.onaudioprocess = (event) => {
      if (!recording || !socket || socket.readyState !== WebSocket.OPEN || !setupReady) return;
      // Browser echoCancellation is enabled on the microphone track. Keep the
      // stream live during Mika's reply so Gemini VAD can detect barge-in.
      // Server-side automatic VAD detects speech boundaries; no button release
      // or per-utterance manual activityEnd is needed.
      const mono = event.inputBuffer.getChannelData(0);
      const pcm16k = resampleFloat32(mono, audioContext.sampleRate, INPUT_RATE);
      if (!pcm16k.length) return;

      const data = floatToPcm16Base64(pcm16k);
      try {
        socket.send(JSON.stringify({
          realtimeInput: {
            audio: {
              mimeType: "audio/pcm;rate=16000",
              data
            }
          }
        }));
      } catch (err) {
        console.error("[Mika Voice] Gagal mengirim paket audio:", err);
      }
    };

    micSource.connect(processor);
    processor.connect(silentGain);
    silentGain.connect(audioContext.destination);
    return true;
  }

  function releaseMicrophoneNodes() {
    recording = false;

    if (processor) {
      processor.onaudioprocess = null;
      try { processor.disconnect(); } catch (_) {}
      processor = null;
    }
    if (micSource) {
      try { micSource.disconnect(); } catch (_) {}
      micSource = null;
    }
    if (silentGain) {
      try { silentGain.disconnect(); } catch (_) {}
      silentGain = null;
    }
    if (mediaStream) {
      mediaStream.getTracks().forEach((track) => track.stop());
      mediaStream = null;
    }
    voiceButton.setAttribute("aria-pressed", "false");
    voiceButton.classList.remove("is-recording");
  }

  async function startVoiceConversation() {
    if (isVoiceActive || isConnecting || !voiceRequested) return;
    isConnecting = true;

    try {
      setVoiceStatus("Menyiapkan mikrofon dan menghubungkan Mika…", "connecting");

      // AudioContext must be resumed from the user's click gesture.
      await ensureAudioContext();
      if (!voiceRequested) {
        isConnecting = false;
        return;
      }

      const micStarted = await startMicrophone();
      if (!micStarted || !voiceRequested) {
        isConnecting = false;
        releaseMicrophoneNodes();
        setVoiceStatus("Mikrofon mati · tekan 🎙 untuk mulai bicara", "ready");
        return;
      }

      setVoiceStatus("Menghubungkan ke Gemini Live…", "connecting");
      await ensureConnection();

      // A second click during token/WebSocket setup cancels microphone mode.
      if (!voiceRequested) {
        isConnecting = false;
        releaseMicrophoneNodes();
        setVoiceStatus("Mikrofon mati · tekan 🎙 untuk mulai bicara", "ready");
        return;
      }

      isVoiceActive = true;
      isConnecting = false;
      recording = true;
      voiceButton.classList.add("is-recording");
      voiceButton.setAttribute("aria-pressed", "true");
      setVoiceStatus("Mika mendengarkan… bicara kapan saja", "recording");
      emit("mika:voice-status", { state: "listening" });
      console.log("[Mika Voice] Open mic aktif. Gemini automatic VAD mendeteksi jeda bicara.");
    } catch (error) {
      voiceRequested = false;
      isVoiceActive = false;
      isConnecting = false;
      releaseMicrophoneNodes();
      discardBrokenSocket();

      let userFriendlyMessage = error.message || "Mikrofon tidak dapat dimulai.";
      if (error.name === "NotAllowedError" || String(error.message).includes("Permission denied")) {
        if (String(error.message).toLowerCase().includes("system")) {
          userFriendlyMessage = "Mikrofon diblokir Windows. Buka Settings Windows > Privacy > Microphone, lalu aktifkan izin mikrofon untuk browser.";
        } else {
          userFriendlyMessage = "Izin mikrofon ditolak browser. Klik ikon di address bar untuk mengizinkan mikrofon.";
        }
      }
      setVoiceStatus(userFriendlyMessage, "error");
      emit("mika:voice-error", { message: userFriendlyMessage });
      console.error("[Mika Voice] Gagal memulai obrolan open mic:", error);
    }
  }

  function stopVoiceConversation(userInitiated = true, stopAudio = false) {
    const wasActive = voiceRequested || isVoiceActive || isConnecting || recording;
    const wasRecording = recording;

    // Flush any buffered audio when the mic is switched off. The Live session
    // remains open and Gemini allows a later audio message to reopen the stream.
    if (wasRecording && socket && socket.readyState === WebSocket.OPEN && setupReady) {
      try {
        socket.send(JSON.stringify({
          realtimeInput: { audioStreamEnd: true }
        }));
      } catch (error) {
        console.warn("[Mika Voice] Gagal mengakhiri stream mikrofon:", error);
      }
    }

    voiceRequested = false;
    recording = false;
    isVoiceActive = false;
    isConnecting = false;
    releaseMicrophoneNodes();

    if (stopAudio) stopPlayback();

    if (userInitiated) {
      setVoiceStatus(
        wasActive
          ? "Mikrofon dimatikan · tekan 🎙 untuk bicara lagi"
          : "Mikrofon mati · tekan 🎙 untuk mulai bicara",
        "ready"
      );
      emit("mika:voice-status", { state: "idle" });
    }
  }

  async function toggleVoiceConversation() {
    if (voiceRequested || isVoiceActive || isConnecting) {
      stopVoiceConversation(true, false);
      return;
    }

    voiceRequested = true;
    await startVoiceConversation();
  }

  // One click enables continuous microphone capture. A second click disables it.
  voiceButton.addEventListener("click", (event) => {
    event.preventDefault();
    toggleVoiceConversation();
  });

  // Text messages also use Gemini Live. The same session returns Leda audio
  // and output transcription, even when the microphone is not active.
  root.addEventListener("mika:send-text-turn", async (event) => {
    const text = String(event.detail?.text || "").trim();
    if (!text) return;

    try {
      await ensureConnection();
      if (!socket || socket.readyState !== WebSocket.OPEN || !setupReady) {
        throw new Error("Sesi Gemini Live belum siap. Coba kirim pesan sekali lagi.");
      }

      socket.send(JSON.stringify({
        clientContent: {
          turns: [{
            role: "user",
            parts: [{ text }]
          }],
          turnComplete: true
        }
      }));
      setVoiceStatus("Mika sedang memikirkan jawaban…", "processing");
    } catch (error) {
      discardBrokenSocket();
      const message = error.message || "Pesan belum berhasil dikirim ke Gemini.";
      setVoiceStatus(message, "error");
      emit("mika:voice-error", { message });
      console.error("[Mika Voice] Gagal mengirim pesan teks ke Gemini Live:", error);
    }
  });

  const stopButton = root.querySelector("[data-mika-stop]");
  if (stopButton) {
    stopButton.addEventListener("click", (event) => {
      event.preventDefault();
      stopPlayback();
      if (voiceRequested || isVoiceActive || isConnecting) {
        stopVoiceConversation(true, true);
      }
    });
  }

  async function closeVoiceSession() {
    closeRequested = true;
    stopVoiceConversation(false);

    if (socket) {
      try { socket.close(1000, "Mika chat panel closed"); } catch (_) {}
      socket = null;
    }
    setupReady = false;
    connectPromise = null;
    if (audioContext && audioContext.state !== "closed") {
      try { await audioContext.close(); } catch (_) {}
    }
    audioContext = null;
    playbackAnalyser = null;
    playbackGain = null;
    voiceRequested = false;
    setVoiceStatus("Sesi berakhir. Tekan 🎙 untuk mengobrol lagi.", "idle");
  }

  if (closeButton) {
    closeButton.addEventListener("click", () => {
      closeVoiceSession();
    });
  }

  window.addEventListener("pagehide", () => {
    closeRequested = true;
    stopVoiceConversation(false);
    try { socket?.close(1000, "Page closed"); } catch (_) {}
    try { audioContext?.close(); } catch (_) {}
  }, { once: true });

  setVoiceStatus("Ketik pesan, atau tekan 🎙 sekali untuk mengaktifkan mikrofon.", "idle");
})();
