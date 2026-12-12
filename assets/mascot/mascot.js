(() => {
  "use strict";

  const root = document.querySelector("[data-mika-widget]");
  if (!root) return;

  const userId = root.dataset.userId || "guest";
  const userName = root.dataset.userName || "Teman";
  const historyKey = `mika_history_${userId}`;

  const panel = root.querySelector("[data-mika-panel]");
  const toggle = root.querySelector("[data-mika-toggle]");
  const close = root.querySelector("[data-mika-close]");
  const stage = root.querySelector("[data-mika-live2d-stage]");
  const live2dStatus = root.querySelector("[data-mika-live2d-status]");
  const fallback = root.querySelector("[data-mika-fallback]");
  const messagesEl = root.querySelector("[data-mika-messages]");
  const form = root.querySelector("[data-mika-form]");
  const input = root.querySelector("[data-mika-input]");
  const quickButtons = root.querySelectorAll("[data-mika-prompt]");
  const expressionButtons = root.querySelectorAll("[data-mika-expression]");

  let live2dCharacter = null;
  let live2dLoadPromise = null;
  let idleDriverDisposers = [];
  let pendingTypingBubble = null;
  let voiceMouthLevel = 0;

  const animationConfig = Object.assign({
    profile: "cute-active-smooth",
    breath: { centerRatio: 0.50, amplitudeRatio: 0.055, cyclesPerSecond: 0.16 },
    focus: {
      smoothingMs: 210,
      idleXRatio: 0.020,
      idleYRatio: 0.012,
      idleSecondaryXRatio: 0.008,
      idleSecondaryYRatio: 0.006,
      idleCyclesPerSecondX: 0.085,
      idleCyclesPerSecondY: 0.11,
      pointerIdleBlend: 0.22
    },
    quality: "auto"
  }, window.MIKA_ANIMATION_CONFIG || {});

  let focusFrameId = 0;
  let focusLastFrame = 0;
  let focusStartedAt = 0;
  let focusCurrent = null;
  let pointerTarget = null;
  let poseCue = { x: 0, y: 0, startedAt: 0, duration: 0 };
  const reducedMotion = window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  const live2dExpressionMap = {
    neutral: null,
    happy: "smile",
    shy: "cheek",
    angry: "angry",
    sad: "sad",
    surprised: "panic",
    thinking: "jitome",
    heart: "heart",
    diamond: "dia",
    squint: "kakkome",
    white: "shirome",
    pale: "aozameru"
  };

  const expressionSpeech = {
    neutral: "Aku siap menemani belajarmu. ✨",
    happy: "Yeay! Kamu hebat! 💜",
    shy: "E-eh, makasih sudah mampir… 😳",
    angry: "Ayo fokus sedikit lagi! Jangan menyerah! 😤",
    sad: "Tidak apa-apa, kita coba pelan-pelan ya. 💧",
    surprised: "Eh?! Serius? Wah! 😮",
    thinking: "Hmm… Mika pikirkan dulu, ya. 🤔",
    heart: "Ehehe… 💗",
    diamond: "Mata Mika berbinar! 💎",
    squint: "Hmm? Ada apa itu? >.<",
    white: "Eh?! Mika kaget! 👀",
    pale: "Wah, Mika sampai pucat… 😨"
  };
  const validExpressions = Object.keys(expressionSpeech);

  function setStatus(text) {
    if (live2dStatus) live2dStatus.textContent = text;
  }

  async function applyLive2DExpression(name) {
    if (!live2dCharacter) return;
    const expressionId = live2dExpressionMap[name] ?? null;
    try {
      if (!expressionId) {
        live2dCharacter.clearExpression();
        return;
      }
      await live2dCharacter.expression(expressionId, {
        fadeInMs: 520,
        fadeOutMs: 620
      });
    } catch (error) {
      console.warn("[Mika Live2D] Ekspresi tidak dapat diterapkan:", error);
    }
  }

  // Keep the creator's physics3.json untouched. Add only a gentle range-aware
  // ParamBreath driver; the model's original physics handles hair/scarf/body follow-through.
  function attachCuteBreathDriver(character) {
    if (!character || typeof character.addParameterDriver !== "function") return;

    try {
      const modelInfo = typeof character.getModelInfo === "function"
        ? character.getModelInfo()
        : null;
      const parameter = modelInfo && Array.isArray(modelInfo.parameters)
        ? modelInfo.parameters.find((item) => item.id === "ParamBreath")
        : null;

      const minimum = parameter && Number.isFinite(parameter.minimum) ? parameter.minimum : 0;
      const maximum = parameter && Number.isFinite(parameter.maximum) ? parameter.maximum : 1;
      const span = Math.max(0.001, maximum - minimum);
      const center = minimum + span * animationConfig.breath.centerRatio;
      const amplitude = reducedMotion ? 0 : span * animationConfig.breath.amplitudeRatio;
      const startedAt = performance.now();
      const frequency = animationConfig.breath.cyclesPerSecond;

      const dispose = character.addParameterDriver("ParamBreath", {
        getValue: () => {
          const seconds = (performance.now() - startedAt) / 1000;
          return center + amplitude * Math.sin(seconds * Math.PI * 2 * frequency);
        }
      });

      if (typeof dispose === "function") idleDriverDisposers.push(dispose);
    } catch (error) {
      // Optional idle animation must never stop model rendering.
      console.warn("[Mika Live2D] Breath driver tidak aktif; physics asli tetap berjalan.", error);
    }
  }

  function attachVoiceMouthDriver(character) {
    if (!character || typeof character.addParameterDriver !== "function") return;
    try {
      const modelInfo = typeof character.getModelInfo === "function"
        ? character.getModelInfo()
        : null;
      const parameter = modelInfo && Array.isArray(modelInfo.parameters)
        ? modelInfo.parameters.find((item) => item.id === "ParamMouthOpenY")
        : null;

      // The supplied tona model declares ParamMouthOpenY in its LipSync group.
      const minimum = parameter && Number.isFinite(parameter.minimum) ? parameter.minimum : 0;
      const maximum = parameter && Number.isFinite(parameter.maximum) ? parameter.maximum : 1;
      const span = Math.max(0.001, maximum - minimum);

      const dispose = character.addParameterDriver("ParamMouthOpenY", {
        getValue: () => minimum + span * Math.max(0, Math.min(1, voiceMouthLevel))
      });
      if (typeof dispose === "function") idleDriverDisposers.push(dispose);
    } catch (error) {
      console.warn("[Mika Live2D] Lip-sync driver tidak aktif; animasi karakter tetap berjalan.", error);
    }
  }

  root.addEventListener("mika:voice-level", (event) => {
    const level = Number(event.detail && event.detail.level);
    voiceMouthLevel = Number.isFinite(level) ? Math.max(0, Math.min(1, level)) : 0;
  });

  root.addEventListener("mika:voice-user-text", (event) => {
    const text = String(event.detail && event.detail.text || "").trim();
    if (!text) return;
    addMessage("user", text, true);
    setExpression("thinking");
    setStatus("Mika sedang menyiapkan jawaban…");
  });

  root.addEventListener("mika:voice-assistant-text", (event) => {
    const text = String(event.detail && event.detail.text || "").trim();
    if (!text) return;
    if (pendingTypingBubble) {
      pendingTypingBubble.remove();
      pendingTypingBubble = null;
    }
    addMessage("assistant", text, true);
    const expression = expressionForMessage(text, text);
    setExpression(expression);
    triggerCutePose(expression === "happy" ? "happy" : "reply");
    setStatus("Mika aktif · jawaban Gemini diterima");
  });

  root.addEventListener("mika:voice-error", (event) => {
    const message = String(event.detail && event.detail.message || "Koneksi Gemini Live gagal.").trim();
    if (pendingTypingBubble) {
      pendingTypingBubble.remove();
      pendingTypingBubble = null;
    }
    addMessage("assistant", `Maaf, Mika belum bisa menjawab. ${message}`, true);
    setExpression("sad");
    setStatus("Mika belum terhubung · periksa status Gemini");
  });

  function removeNaturalRigDrivers() {
    idleDriverDisposers.forEach((disposeDriver) => {
      try {
        if (typeof disposeDriver === "function") disposeDriver();
      } catch (_) {}
    });
    idleDriverDisposers = [];
  }

  function stopCuteFocusLoop() {
    if (focusFrameId) {
      cancelAnimationFrame(focusFrameId);
      focusFrameId = 0;
    }
    focusLastFrame = 0;
  }

  function startCuteFocusLoop() {
    if (!live2dCharacter || panel.hidden || document.hidden || focusFrameId) return;

    const now = performance.now();
    const rect = stage.getBoundingClientRect();
    if (!focusStartedAt) focusStartedAt = now;
    if (!focusCurrent) {
      focusCurrent = {
        x: rect.left + rect.width * 0.5,
        y: rect.top + rect.height * 0.46
      };
    }
    focusLastFrame = now;

    const tick = (frameTime) => {
      focusFrameId = 0;
      if (!live2dCharacter || panel.hidden || document.hidden) return;

      const bounds = stage.getBoundingClientRect();
      if (!bounds.width || !bounds.height) {
        focusFrameId = requestAnimationFrame(tick);
        return;
      }

      const deltaMs = Math.min(50, Math.max(0, frameTime - focusLastFrame));
      focusLastFrame = frameTime;
      const elapsed = (frameTime - focusStartedAt) / 1000;
      const focus = animationConfig.focus;

      // Tiny idle gaze drift: enough to feel alive, never a whole-character shake.
      const idleX =
        Math.sin(elapsed * Math.PI * 2 * focus.idleCyclesPerSecondX) *
          bounds.width * (reducedMotion ? 0 : focus.idleXRatio) +
        Math.sin(elapsed * Math.PI * 2 * 0.047 + 1.1) *
          bounds.width * (reducedMotion ? 0 : focus.idleSecondaryXRatio);
      const idleY =
        Math.sin(elapsed * Math.PI * 2 * focus.idleCyclesPerSecondY + 0.8) *
          bounds.height * (reducedMotion ? 0 : focus.idleYRatio) +
        Math.sin(elapsed * Math.PI * 2 * 0.061) *
          bounds.height * (reducedMotion ? 0 : focus.idleSecondaryYRatio);

      const centerX = bounds.left + bounds.width * 0.5;
      const centerY = bounds.top + bounds.height * 0.46;
      const idleBlend = pointerTarget ? focus.pointerIdleBlend : 1;
      let targetX = pointerTarget ? pointerTarget.x : centerX;
      let targetY = pointerTarget ? pointerTarget.y : centerY;
      targetX += idleX * idleBlend;
      targetY += idleY * idleBlend;

      // Short, soft gaze cues when Mika thinks or reacts to a reply.
      let cueStrength = 0;
      if (poseCue.duration > 0) {
        const age = frameTime - poseCue.startedAt;
        if (age < poseCue.duration) {
          cueStrength = Math.sin(Math.PI * age / poseCue.duration) * 0.85;
        } else {
          poseCue.duration = 0;
        }
      }
      targetX += poseCue.x * cueStrength * bounds.width;
      targetY += poseCue.y * cueStrength * bounds.height;

      if (!focusCurrent) focusCurrent = { x: targetX, y: targetY };
      const smoothingMs = Math.max(80, Number(focus.smoothingMs) || 210);
      const alpha = 1 - Math.exp(-deltaMs / smoothingMs);
      focusCurrent.x += (targetX - focusCurrent.x) * alpha;
      focusCurrent.y += (targetY - focusCurrent.y) * alpha;

      try {
        if (typeof live2dCharacter.focusAt === "function") {
          live2dCharacter.focusAt(focusCurrent.x, focusCurrent.y);
        }
      } catch (error) {
        console.warn("[Mika Live2D] Focus tracking dihentikan.", error);
        stopCuteFocusLoop();
        return;
      }

      focusFrameId = requestAnimationFrame(tick);
    };

    focusFrameId = requestAnimationFrame(tick);
  }

  function triggerCutePose(kind) {
    if (reducedMotion) return;
    const cues = {
      thinking: { x: 0.0, y: -0.045, duration: 900 },
      listening: { x: 0.0, y: 0.035, duration: 760 },
      reply: { x: 0.0, y: -0.025, duration: 820 },
      happy: { x: 0.025, y: -0.018, duration: 850 },
      surprised: { x: 0.0, y: -0.055, duration: 700 },
      sad: { x: 0.0, y: 0.025, duration: 900 },
      neutral: { x: 0, y: 0, duration: 450 }
    };
    const cue = cues[kind] || cues.neutral;
    poseCue = {
      x: cue.x,
      y: cue.y,
      startedAt: performance.now(),
      duration: cue.duration
    };
  }

  const focusSurface = stage.closest(".mika-chat-hero") || stage;
  focusSurface.addEventListener("pointermove", (event) => {
    pointerTarget = { x: event.clientX, y: event.clientY };
    if (live2dCharacter && !panel.hidden) startCuteFocusLoop();
  }, { passive: true });

  focusSurface.addEventListener("pointerleave", () => {
    pointerTarget = null;
    if (live2dCharacter && !panel.hidden) startCuteFocusLoop();
  }, { passive: true });

  async function loadLive2D() {
    if (!stage || live2dCharacter) return live2dCharacter;
    if (live2dLoadPromise) return live2dLoadPromise;

    live2dLoadPromise = (async () => {
      const modelUrl = root.dataset.live2dModel ||
        "assets/live2d/schoolgirl_tona_Live2D/schoolgirl_tona.web.model3.json";
      const coreUrl = root.dataset.live2dCore ||
        "https://cubism.live2d.com/sdk-web/core/06/live2dcubismcore.min.js";
      const runtimeUrl = root.dataset.live2dRuntime || "https://cdn.jsdelivr.net/npm/live2d-web@0.9.0/dist/index.mjs";

      setStatus("Memuat model Live2D…");

      try {
        const runtime = await import(runtimeUrl);
        // Minimal scene: default WebGL backend, one model, upper-body framing.
        // This deliberately avoids custom adapters and parameter drivers while diagnosing
        // the previous adapter-error.
        const character = await runtime.createLive2D({
          container: stage,
          coreUrl,
          src: modelUrl,
          fit: "upper-body",
          followPointer: false,
          idleMotion: false,
          quality: animationConfig.quality || "auto"
        });

        live2dCharacter = character;
        attachCuteBreathDriver(character);
        attachVoiceMouthDriver(character);
        // If the panel closed during loading, pause the renderer and its focus loop.
        if (panel.hidden || document.hidden) {
          character.pause();
        } else {
          startCuteFocusLoop();
        }
        root.classList.add("is-live2d-ready");
        root.classList.remove("is-live2d-error");
        const retry = root.querySelector("[data-mika-retry]");
        if (retry) retry.hidden = true;
        if (fallback) fallback.setAttribute("aria-hidden", "true");
        setStatus("Mika aktif · cute idle & physics bawaan");
        await applyLive2DExpression(root.dataset.expression || "neutral");
        return character;
      } catch (error) {
        const code = error && error.code ? error.code : "unknown-error";
        const details = error && error.details ? error.details : {};
        console.error("[Mika Live2D] Gagal memuat model", {
          code,
          message: error && error.message ? error.message : String(error),
          details,
          stack: error && error.stack ? error.stack : undefined
        });
        root.classList.add("is-live2d-error");
        const message = error && error.message ? String(error.message) : "Tidak diketahui";
        const shortMessage = message.length > 76 ? `${message.slice(0, 73)}…` : message;
        setStatus(`Gagal: ${code} · ${shortMessage}`);
        if (fallback) fallback.setAttribute("aria-hidden", "false");
        const retry = root.querySelector("[data-mika-retry]");
        if (retry) retry.hidden = false;
        throw error;
      } finally {
        live2dLoadPromise = null;
      }
    })();

    return live2dLoadPromise;
  }

  function setExpression(name, announce = false) {
    const expression = validExpressions.includes(name) ? name : "neutral";
    root.dataset.expression = expression;
    expressionButtons.forEach((button) => {
      button.setAttribute(
        "aria-pressed",
        String(button.dataset.mikaExpression === expression)
      );
    });
    applyLive2DExpression(expression);
    triggerCutePose(
      expression === "thinking" ? "thinking" :
      expression === "happy" || expression === "heart" ? "happy" :
      expression === "surprised" || expression === "white" ? "surprised" :
      expression === "sad" || expression === "pale" ? "sad" : "neutral"
    );
    if (announce && live2dStatus) {
      // Keep status concise; expression is conveyed visually by the Live2D model.
      live2dStatus.textContent = `Mika · ${expressionSpeech[expression]}`;
    }
  }

  expressionButtons.forEach((button) => {
    button.addEventListener("click", () => {
      setExpression(button.dataset.mikaExpression, true);
    });
  });
  setExpression("neutral");

  const readJson = (key, fallbackValue) => {
    try {
      const raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallbackValue;
    } catch (_) {
      return fallbackValue;
    }
  };

  const safeCall = (fn, fallbackValue) => {
    try {
      return typeof fn === "function" ? fn() : fallbackValue;
    } catch (_) {
      return fallbackValue;
    }
  };

  const getTasks = () => safeCall(window.getTasks, readJson("sp_tasks", [])) || [];
  const getJadwal = () => safeCall(window.getJadwal, readJson("sp_jadwal", [])) || [];
  const getProfile = () => safeCall(
    window.getProfile,
    readJson("sp_profile", { name: userName })
  ) || { name: userName };

  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const todayKey = [
    today.getFullYear(),
    String(today.getMonth() + 1).padStart(2, "0"),
    String(today.getDate()).padStart(2, "0")
  ].join("-");
  const dayNames = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
  const todayName = dayNames[new Date().getDay()];

  const parseDate = (value) => {
    if (!value) return null;
    const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
    return Number.isNaN(date.getTime()) ? null : date;
  };
  const formatDate = (value) => {
    const date = parseDate(value);
    return date
      ? date.toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" })
      : "tanggal belum diatur";
  };
  const daysFromToday = (value) => {
    const date = parseDate(value);
    return date ? Math.round((date.getTime() - today.getTime()) / 86400000) : null;
  };

  let history = readJson(historyKey, []);
  if (!Array.isArray(history)) history = [];

  function persistHistory() {
    history = history.slice(-30);
    try { localStorage.setItem(historyKey, JSON.stringify(history)); } catch (_) {}
  }

  function addMessage(role, text, save = true) {
    const bubble = document.createElement("div");
    bubble.className = `mika-message mika-message--${role === "user" ? "user" : "assistant"}`;
    bubble.textContent = String(text);
    messagesEl.appendChild(bubble);
    messagesEl.scrollTop = messagesEl.scrollHeight;

    if (save) {
      history.push({ role, text: String(text), at: Date.now() });
      persistHistory();
    }
    return bubble;
  }

  function addTypingIndicator() {
    const bubble = document.createElement("div");
    bubble.className = "mika-message mika-message--assistant mika-message--typing";
    bubble.setAttribute("aria-label", "Mika sedang mengetik");
    bubble.innerHTML = "<span></span>";
    messagesEl.appendChild(bubble);
    messagesEl.scrollTop = messagesEl.scrollHeight;
    return bubble;
  }

  history.slice(-24).forEach((item) => {
    if (item && (item.role === "user" || item.role === "assistant")) {
      addMessage(item.role, item.text, false);
    }
  });

  function openPanel() {
    panel.hidden = false;
    root.classList.add("is-open");
    toggle.setAttribute("aria-expanded", "true");
    if (live2dCharacter) {
      live2dCharacter.resume();
      startCuteFocusLoop();
    } else {
      window.requestAnimationFrame(() => {
        loadLive2D().catch(() => {});
      });
    }
    window.setTimeout(() => input.focus(), 120);
  }

  function closePanel() {
    panel.hidden = true;
    root.classList.remove("is-open");
    toggle.setAttribute("aria-expanded", "false");
    stopCuteFocusLoop();
    if (live2dCharacter) live2dCharacter.pause();
    toggle.focus();
  }

  toggle.addEventListener("click", openPanel);
  close.addEventListener("click", closePanel);
  const retryButton = root.querySelector("[data-mika-retry]");
  if (retryButton) {
    retryButton.addEventListener("click", () => {
      retryButton.hidden = true;
      root.classList.remove("is-live2d-error");
      if (live2dCharacter) {
        live2dCharacter.dispose();
        live2dCharacter = null;
      }
      stage.replaceChildren();
      loadLive2D().catch(() => {});
    });
  }

  function expressionForMessage(message, answer) {
    const query = String(message).toLowerCase();
    const combined = `${query} ${String(answer).toLowerCase()}`;
    if (/(marah|kesal|jengkel|sebel|ganggu)/.test(query)) return "angry";
    if (/(malu|deg-degan|grogi|crush)/.test(query)) return "shy";
    if (/(sayang|cinta|love|suka kamu)/.test(query)) return "heart";
    if (/(takut|panik|cemas)/.test(query)) return "pale";
    if (/(sedih|gagal|capek|lelah|stres|stress|kecewa)/.test(query)) return "sad";
    if (/(wow|serius|benarkah|masa sih|kaget)/.test(query)) return "surprised";
    if (/(bingung|bagaimana|gimana|kenapa|mengapa|jelaskan|apa itu)/.test(query)) return "thinking";
    if (/(motivasi|semangat|selesai|berhasil|yeay|terima kasih|makasih)/.test(combined)) return "happy";
    return "happy";
  }

  function handleMessage(text) {
    const clean = String(text || "").trim();
    if (!clean) return;

    addMessage("user", clean);
    setExpression("thinking");
    setStatus("Mika sedang berpikir dengan Gemini…");

    if (pendingTypingBubble) pendingTypingBubble.remove();
    pendingTypingBubble = addTypingIndicator();

    // Text chat is sent to the same Gemini Live session as voice chat.
    // Mika's spoken answer and its transcript are returned by mika-voice.js.
    root.dispatchEvent(new CustomEvent("mika:send-text-turn", {
      detail: { text: clean }
    }));
  }

  // When the student types, Mika gives a tiny attentive glance toward the chat,
  // then eases back to the pointer/idle gaze. No whole-canvas shaking is used.
  let lastTypingCueAt = 0;
  input.addEventListener("input", () => {
    if (!input.value.trim()) return;
    const now = performance.now();
    if (now - lastTypingCueAt < 1800) return;
    lastTypingCueAt = now;
    triggerCutePose("listening");
  });

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    handleMessage(input.value);
    input.value = "";
    input.focus();
  });

  quickButtons.forEach((button) => {
    button.addEventListener("click", () => handleMessage(button.dataset.mikaPrompt));
  });

  if (!history.length) {
    const profile = getProfile();
    const name = profile && profile.name ? profile.name : userName;
    addMessage(
      "assistant",
      `Hai ${name}! Aku Mika, teman belajarmu. 💜\nAku bisa bantu cek tugas, deadline, jadwal kuliah, dan progress belajarmu.`
    );
  }

  document.addEventListener("visibilitychange", () => {
    if (!live2dCharacter) return;
    if (document.hidden || panel.hidden) {
      stopCuteFocusLoop();
      live2dCharacter.pause();
    } else {
      live2dCharacter.resume();
      startCuteFocusLoop();
    }
  });

  window.addEventListener("pagehide", () => {
    stopCuteFocusLoop();
    removeNaturalRigDrivers();
    if (live2dCharacter) {
      live2dCharacter.dispose();
      live2dCharacter = null;
    }
  }, { once: true });
})();
