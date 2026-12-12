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
  const speech = root.querySelector("[data-mika-speech]");
  const messagesEl = root.querySelector("[data-mika-messages]");
  const form = root.querySelector("[data-mika-form]");
  const input = root.querySelector("[data-mika-input]");
  const quickButtons = root.querySelectorAll("[data-mika-prompt]");
  const expressionButtons = root.querySelectorAll("[data-mika-expression]");

  const live2dStage = root.querySelector("[data-mika-live2d-stage]");
  const live2dStatus = root.querySelector("[data-mika-live2d-status]");
  let live2dCharacter = null;
  let live2dFrame = 0;
  let live2dTalkUntil = 0;
  let live2dStartTime = 0;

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

  function applyLive2DExpression(name) {
    if (!live2dCharacter) return;
    const expressionId = live2dExpressionMap[name] ?? null;
    if (!expressionId) {
      live2dCharacter.clearExpression();
      return;
    }
    live2dCharacter.expression(expressionId, { fadeInMs: 260, fadeOutMs: 360 })
      .catch((error) => console.warn("[Mika Live2D] Ekspresi gagal dimuat:", error));
  }

  function startLive2DIdle() {
    if (!live2dCharacter || live2dFrame) return;
    live2dStartTime = performance.now();

    const tick = (now) => {
      if (!live2dCharacter) {
        live2dFrame = 0;
        return;
      }

      const t = (now - live2dStartTime) / 1000;
      // Gerakan idle halus untuk model yang tidak menyertakan file motion3.
      live2dCharacter.setParameter("ParamBreath", 0.5 + 0.12 * Math.sin(t * 1.45));
      live2dCharacter.setParameter("ParamAngleX", 1.4 * Math.sin(t * 0.42));
      live2dCharacter.setParameter("ParamAngleY", 0.8 * Math.sin(t * 0.33 + 0.8));
      live2dCharacter.setParameter("ParamAngleZ", 1.0 * Math.sin(t * 0.28));
      live2dCharacter.setParameter("ParamBodyAngleZ", 0.45 * Math.sin(t * 0.31));

      if (now < live2dTalkUntil) {
        const mouth = 0.18 + 0.62 * Math.abs(Math.sin(t * 13.5));
        live2dCharacter.setParameter("ParamMouthOpenY", mouth);
      } else {
        live2dCharacter.setParameter("ParamMouthOpenY", 0);
      }

      live2dFrame = window.requestAnimationFrame(tick);
    };

    live2dFrame = window.requestAnimationFrame(tick);
  }

  function animateLive2DTalking(text) {
    if (!live2dCharacter) return;
    const duration = Math.min(4200, Math.max(1300, String(text || "").length * 24));
    live2dTalkUntil = performance.now() + duration;
  }

  async function loadLive2D() {
    if (!live2dStage) return;

    const modelUrl = root.dataset.live2dModel || "assets/live2d/schoolgirl_tona_Live2D/schoolgirl_tona.web.model3.json";
    const coreUrl = root.dataset.live2dCore || "https://cubism.live2d.com/sdk-web/core/06/live2dcubismcore.min.js";
    const runtimeUrl = root.dataset.live2dRuntime || "https://esm.sh/live2d-web@0.9.0";

    try {
      if (live2dStatus) live2dStatus.textContent = "Memuat model Live2D…";
      const runtime = await import(runtimeUrl);
      live2dCharacter = await runtime.createLive2D({
        container: live2dStage,
        coreUrl,
        src: modelUrl,
        fit: "full",
        followPointer: true,
        idleMotion: false,
        quality: "auto"
      });

      root.classList.add("is-live2d-ready");
      if (live2dStatus) live2dStatus.textContent = "Model Live2D siap.";
      applyLive2DExpression(root.dataset.expression || "neutral");
      startLive2DIdle();
    } catch (error) {
      console.warn("[Mika Live2D] Model belum dapat dimuat. Sprite fallback tetap digunakan.", error);
      if (live2dStatus) live2dStatus.textContent = "Model Live2D belum siap. Periksa aset model dan koneksi internet.";
    }
  }

  const expressionSpeech = {
    neutral: "Aku siap menemani belajarmu. ✨",
    happy: "Yeay! Kamu hebat! 💜",
    shy: "E-eh, makasih sudah mampir… 😳",
    angry: "Ayo fokus sedikit lagi! Jangan menyerah! 😤",
    sad: "Tidak apa-apa, kita coba pelan-pelan ya. 💧",
    surprised: "Eh?! Serius? Wah! 😮",
    thinking: "Hmm… biar Mika pikirkan dulu. 🤔",
    heart: "Ehehe… 💗",
    diamond: "Mata Mika berbinar! 💎",
    squint: "Hmm? Ada apa itu? >.<",
    white: "Eh?! Mika kaget! 👀",
    pale: "Wah, Mika sampai pucat… 😨"
  };

  const validExpressions = Object.keys(expressionSpeech);

  function setExpression(name, announce = false) {
    const expression = validExpressions.includes(name) ? name : "neutral";
    root.dataset.expression = expression;
    expressionButtons.forEach((button) => {
      button.setAttribute("aria-pressed", String(button.dataset.mikaExpression === expression));
    });
    applyLive2DExpression(expression);
    if (announce && speech) {
      speech.textContent = expressionSpeech[expression];
      speech.classList.remove("is-hidden");
    }
  }

  expressionButtons.forEach((button) => {
    button.addEventListener("click", () => setExpression(button.dataset.mikaExpression, true));
  });
  setExpression("neutral");

  const readJson = (key, fallback) => {
    try {
      const raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallback;
    } catch (_) {
      return fallback;
    }
  };

  const safeCall = (fn, fallback) => {
    try { return typeof fn === "function" ? fn() : fallback; }
    catch (_) { return fallback; }
  };

  const getTasks = () => safeCall(window.getTasks, readJson("sp_tasks", [])) || [];
  const getJadwal = () => safeCall(window.getJadwal, readJson("sp_jadwal", [])) || [];
  const getProfile = () => safeCall(window.getProfile, readJson("sp_profile", { name: userName })) || { name: userName };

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
    const d = new Date(`${String(value).slice(0, 10)}T00:00:00`);
    return Number.isNaN(d.getTime()) ? null : d;
  };

  const formatDate = (value) => {
    const d = parseDate(value);
    if (!d) return "tanggal belum diatur";
    return d.toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" });
  };

  const daysFromToday = (value) => {
    const d = parseDate(value);
    if (!d) return null;
    return Math.round((d.getTime() - today.getTime()) / 86400000);
  };

  let history = readJson(historyKey, []);
  if (!Array.isArray(history)) history = [];
  history.slice(-24).forEach((item) => addMessage(item.role, item.text, false));

  function addMessage(role, text, save = true) {
    const bubble = document.createElement("div");
    bubble.className = `mika-message mika-message--${role === "user" ? "user" : "assistant"}`;
    bubble.textContent = String(text);
    messagesEl.appendChild(bubble);
    messagesEl.scrollTop = messagesEl.scrollHeight;

    if (save) {
      history.push({ role, text: String(text), at: Date.now() });
      history = history.slice(-24);
      try { localStorage.setItem(historyKey, JSON.stringify(history)); } catch (_) {}
    }
    return bubble;
  }

  function openPanel() {
    panel.hidden = false;
    toggle.setAttribute("aria-expanded", "true");
    speech.classList.add("is-hidden");
    input.focus();
  }

  function closePanel() {
    panel.hidden = true;
    toggle.setAttribute("aria-expanded", "false");
  }

  toggle.addEventListener("click", () => panel.hidden ? openPanel() : closePanel());
  close.addEventListener("click", closePanel);

  function taskSummary(query) {
    const tasks = getTasks().filter((t) => t && t.status !== "completed");
    const sorted = tasks.slice().sort((a, b) => {
      const da = parseDate(a.deadline);
      const db = parseDate(b.deadline);
      return (da ? da.getTime() : Infinity) - (db ? db.getTime() : Infinity);
    });

    if (!sorted.length) {
      return "Wah, tidak ada tugas yang tertunda! Kamu bisa pakai waktu ini untuk review materi atau istirahat sebentar. 🎉";
    }

    const wantsToday = /hari ini|today/.test(query);
    const selected = wantsToday
      ? sorted.filter((t) => t.deadline === todayKey)
      : sorted.slice(0, 4);

    if (wantsToday && selected.length === 0) {
      return "Tidak ada tugas dengan deadline hari ini. Tapi coba cek tugas terdekat berikutnya supaya tetap siap, ya! 💜\n\n" +
        sorted.slice(0, 3).map((t) => `• ${t.name} — ${formatDate(t.deadline)}`).join("\n");
    }

    return (wantsToday ? "Ini tugas yang deadline-nya hari ini:" : "Ini tugas tertunda yang paling dekat deadline-nya:")
      + "\n" + selected.map((t) => {
        const diff = daysFromToday(t.deadline);
        const due = diff === null ? "deadline belum diatur" :
          diff < 0 ? `terlambat ${Math.abs(diff)} hari` :
          diff === 0 ? "deadline hari ini" :
          diff === 1 ? "deadline besok" : `deadline ${formatDate(t.deadline)}`;
        return `• ${t.name}${t.subject ? ` (${t.subject})` : ""} — ${due}`;
      }).join("\n")
      + "\n\nYuk cicil satu per satu. Kamu pasti bisa! ✨";
  }

  function scheduleSummary() {
    const list = getJadwal()
      .filter((j) => j && j.hari === todayName)
      .sort((a, b) => String(a.mulai || "").localeCompare(String(b.mulai || "")));

    if (!list.length) return `Hari ${todayName} belum ada jadwal kuliah yang tersimpan. Bisa jadi hari yang pas untuk fokus menyelesaikan tugas! 🌷`;

    return `Jadwal kamu hari ${todayName}:\n` + list.map((j) =>
      `• ${j.mulai || "--:--"}–${j.selesai || "--:--"} · ${j.nama}${j.ruang ? ` (${j.ruang})` : ""}`
    ).join("\n") + "\n\nJangan lupa siapkan perlengkapan sebelum kelas dimulai, ya!";
  }

  function progressSummary() {
    const tasks = getTasks();
    const completed = tasks.filter((t) => t && t.status === "completed").length;
    const pending = tasks.filter((t) => t && t.status !== "completed").length;
    const total = tasks.length;
    const percent = total ? Math.round((completed / total) * 100) : 0;
    return `Progress belajarmu sekarang:\n• Total tugas: ${total}\n• Selesai: ${completed}\n• Belum selesai: ${pending}\n• Progress: ${percent}%\n\nSedikit demi sedikit tetap kemajuan. Semangat! 💜`;
  }

  function makeReply(message) {
    const q = message.toLowerCase();
    const profile = getProfile();
    const name = (profile && profile.name) ? profile.name : userName;

    if (/(jadwal|kelas)/.test(q)) return scheduleSummary();
    if (/(tugas|deadline|dikumpul|dikumpulkan|pekerjaan)/.test(q)) return taskSummary(q);
    if (/(progress|progres|berapa.*selesai|statistik)/.test(q)) return progressSummary();
    if (/(motivasi|semangat|malas|capek|lelah)/.test(q)) {
      const quotes = [
        `Hei ${name}, kamu nggak harus menyelesaikan semuanya sekaligus. Mulai 15 menit saja dulu. Mika dukung kamu! 🌟`,
        "Satu halaman, satu latihan, satu langkah kecil. Konsistensi kecil bisa membawa hasil besar. Kamu hebat! 💜",
        "Istirahat boleh, menyerah jangan dulu. Tarik napas, minum air, lalu lanjut pelan-pelan. ✨"
      ];
      return quotes[Math.floor(Math.random() * quotes.length)];
    }
    if (/(halo|hai|hi|hello|pagi|siang|sore|malam)/.test(q)) {
      return `Hai ${name}! Senang kamu mampir. Mau cek tugas terdekat, lihat jadwal hari ini, atau butuh sedikit motivasi? 😊`;
    }
    if (/(siapa kamu|nama kamu|kamu siapa)/.test(q)) {
      return "Aku Mika, Study Companion kamu! Aku bisa bantu mengecek tugas, deadline, jadwal kuliah, dan progress yang tersimpan di Study Planner ini. 💜";
    }
    return "Aku masih dalam mode companion lokal, jadi aku paling jago membantu membaca data Study Planner-mu. Coba tanya: “Tugas apa yang paling dekat deadline-nya?”, “Ada jadwal apa hari ini?”, atau “Berapa progress tugasku?” ✨";
  }

  function expressionForMessage(message, answer) {
    const q = String(message).toLowerCase();
    if (/(marah|kesal|jengkel|sebel|ganggu)/.test(q)) return "angry";
    if (/(malu|deg-degan|grogi|crush)/.test(q)) return "shy";
    if (/(sayang|cinta|love|suka kamu)/.test(q)) return "heart";
    if (/(takut|panik|cemas)/.test(q)) return "pale";
    if (/(sedih|gagal|capek|lelah|stres|stress|kecewa)/.test(q)) return "sad";
    if (/(wow|serius|benarkah|masa sih|kaget)/.test(q)) return "surprised";
    if (/(bingung|bagaimana|gimana|kenapa|mengapa|jelaskan|apa itu)/.test(q)) return "thinking";
    if (/(motivasi|semangat|selesai|berhasil|yeay|terima kasih|makasih)/.test(q + " " + answer.toLowerCase())) return "happy";
    return "happy";
  }

  function handleMessage(text) {
    const clean = String(text || "").trim();
    if (!clean) return;

    addMessage("user", clean);
    setExpression("thinking", true);
    root.classList.remove("is-happy");
    root.classList.add("is-thinking");

    const pending = addMessage("assistant", "Hmm… Mika sedang berpikir. 🤔", false);
    window.setTimeout(() => {
      const answer = makeReply(clean);
      pending.textContent = answer;
      animateLive2DTalking(answer);
      history.push({ role: "assistant", text: answer, at: Date.now() });
      history = history.slice(-24);
      try { localStorage.setItem(historyKey, JSON.stringify(history)); } catch (_) {}
      root.classList.remove("is-thinking");
      root.classList.add("is-happy");
      setExpression(expressionForMessage(clean, answer), true);
      window.setTimeout(() => root.classList.remove("is-happy"), 1200);
      messagesEl.scrollTop = messagesEl.scrollHeight;
    }, 420);
  }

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
    const name = (profile && profile.name) ? profile.name : userName;
    addMessage("assistant", `Hai ${name}! Aku Mika, teman belajarmu. 💜\nAku bisa bantu cek tugas, deadline, jadwal kuliah, dan progress belajarmu.`);
  }

  window.setTimeout(() => speech.classList.add("is-hidden"), 8500);
  loadLive2D();

  window.addEventListener("pagehide", () => {
    if (live2dFrame) window.cancelAnimationFrame(live2dFrame);
    live2dFrame = 0;
    if (live2dCharacter) {
      live2dCharacter.dispose();
      live2dCharacter = null;
    }
  }, { once: true });
})();
