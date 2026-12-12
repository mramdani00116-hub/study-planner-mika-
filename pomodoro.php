<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}
$mikaUserId = (int) $_SESSION["user_id"];
$mikaUserName = htmlspecialchars((string) ($_SESSION["username"] ?? "Teman"), ENT_QUOTES, "UTF-8");
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Study Planner — Sesi Fokus</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="style.css" />
  <link rel="stylesheet" href="assets/mascot/mascot.css" />
  <style>
    /* Focus / Pomodoro Layout matching Image 1 */
    .pomodoro-container {
      display: grid;
      grid-template-columns: 320px 1fr 300px;
      gap: 24px;
      align-items: start;
    }

    /* Left Card: Tasks Focus Selector */
    .pomodoro-tasks-card {
      background: rgba(255, 255, 255, 0.9);
      border-radius: 24px;
      padding: 22px;
      border: 1.5px solid #ede9fe;
      box-shadow: 0 10px 30px rgba(109, 40, 217, 0.06);
    }
    .pomodoro-tasks-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
    }
    .pomodoro-tasks-header h3 {
      font-size: 16px;
      font-weight: 800;
      color: #2e1065;
    }
    .task-focus-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 14px;
      border-radius: 14px;
      background: #faf5ff;
      border: 1.5px solid #f3e8ff;
      margin-bottom: 10px;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .task-focus-item:hover, .task-focus-item.active {
      background: #f5f3ff;
      border-color: #8b5cf6;
      transform: translateX(3px);
      box-shadow: 0 4px 12px rgba(139, 92, 246, 0.12);
    }
    .task-focus-item.active {
      border-left: 4px solid #8b5cf6;
    }

    /* Center Timer Card (Image 1 Circular Focus Ring) */
    .pomodoro-center-card {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 32px;
      padding: 36px 28px;
      border: 1.5px solid #ddd6fe;
      box-shadow: 0 20px 50px rgba(109, 40, 217, 0.1);
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
    }

    /* Mode Tabs: Pomodoro, Short Break, Long Break */
    .pomodoro-tabs {
      display: flex;
      gap: 10px;
      background: #f5f3ff;
      padding: 6px;
      border-radius: 999px;
      margin-bottom: 30px;
      border: 1px solid #e9d5ff;
    }
    .pomodoro-tab-btn {
      padding: 8px 20px;
      border-radius: 999px;
      border: none;
      background: transparent;
      color: #6b7280;
      font-size: 13.5px;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .pomodoro-tab-btn.active {
      background: #ffffff;
      color: #7c3aed;
      box-shadow: 0 4px 12px rgba(124, 58, 237, 0.18);
    }

    /* Big Circular Timer */
    .timer-circle-wrapper {
      position: relative;
      width: 320px;
      height: 320px;
      margin: 10px 0 28px;
      display: grid;
      place-items: center;
    }
    .timer-svg {
      width: 100%;
      height: 100%;
      transform: rotate(-90deg);
    }
    .timer-bg-ring {
      fill: none;
      stroke: #ede9fe;
      stroke-width: 14;
    }
    .timer-progress-ring {
      fill: none;
      stroke: url(#timerGrad);
      stroke-width: 14;
      stroke-linecap: round;
      stroke-dasharray: 880;
      stroke-dashoffset: 0;
      transition: stroke-dashoffset 0.8s ease;
    }
    .timer-inner-content {
      position: absolute;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }
    .timer-digits {
      font-size: 64px;
      font-weight: 800;
      color: #f43f5e;
      letter-spacing: -1px;
      line-height: 1;
    }
    .timer-label {
      font-size: 15px;
      font-weight: 700;
      color: #6b7280;
      margin-top: 8px;
    }
    .timer-cycle {
      font-size: 12px;
      color: #8b5cf6;
      margin-top: 14px;
      font-weight: 600;
    }

    /* Timer Controls */
    .timer-action-row {
      display: flex;
      align-items: center;
      gap: 16px;
      margin-top: 10px;
    }
    .btn-start-timer {
      padding: 14px 44px;
      background: linear-gradient(135deg, #a855f7 0%, #ec4899 100%);
      color: #ffffff;
      border: none;
      border-radius: 999px;
      font-size: 16px;
      font-weight: 800;
      cursor: pointer;
      box-shadow: 0 10px 25px rgba(236, 72, 153, 0.35);
      transition: all 0.22s ease;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .btn-start-timer:hover {
      transform: translateY(-2px);
      box-shadow: 0 14px 30px rgba(236, 72, 153, 0.45);
    }
    .btn-reset-timer {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      background: #f5f3ff;
      border: 1.5px solid #ddd6fe;
      color: #7c3aed;
      font-size: 18px;
      cursor: pointer;
      display: grid;
      place-items: center;
      transition: all 0.2s ease;
    }
    .btn-reset-timer:hover {
      background: #ede9fe;
      transform: rotate(90deg);
    }

    /* Right Card: Leaderboard & Stats */
    .pomodoro-stats-card {
      background: rgba(255, 255, 255, 0.9);
      border-radius: 24px;
      padding: 22px;
      border: 1.5px solid #ede9fe;
      box-shadow: 0 10px 30px rgba(109, 40, 217, 0.06);
    }
    .pomodoro-stats-card h3 {
      font-size: 16px;
      font-weight: 800;
      color: #2e1065;
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .stat-pill-row {
      display: flex;
      justify-content: space-between;
      padding: 12px 14px;
      background: #faf5ff;
      border-radius: 14px;
      margin-bottom: 10px;
    }
    .stat-pill-label { font-size: 12.5px; color: #6b7280; font-weight: 600; }
    .stat-pill-val { font-size: 13.5px; color: #7c3aed; font-weight: 800; }

    /* Alarm Controls & Modal */
    .alarm-controls {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      margin-top: 18px;
      flex-wrap: wrap;
    }
    .alarm-pill-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 16px;
      border-radius: 999px;
      font-size: 12.5px;
      font-weight: 600;
      border: 1.5px solid #ede9fe;
      background: #ffffff;
      color: #5e4db2;
      cursor: pointer;
      box-shadow: 0 2px 8px rgba(94, 77, 178, 0.06);
      transition: all 0.2s ease;
    }
    .alarm-pill-btn:hover {
      background: #faf5ff;
      border-color: #c4b5fd;
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(94, 77, 178, 0.12);
    }
    .alarm-pill-btn.muted {
      color: #94a3b8;
      background: #f8fafc;
      border-color: #e2e8f0;
    }
    .alarm-pill-btn.test-btn {
      color: #64748b;
    }

    /* Modal Alarm Selesai */
    .alarm-modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(18, 17, 29, 0.6);
      backdrop-filter: blur(5px);
      z-index: 9999;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      animation: fadeIn 0.25s ease;
    }
    .alarm-modal-card {
      background: #ffffff;
      border: 1px solid #ede9fe;
      border-radius: 24px;
      padding: 32px 28px;
      max-width: 420px;
      width: 100%;
      text-align: center;
      box-shadow: 0 20px 48px rgba(94, 77, 178, 0.25);
      animation: scaleUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .alarm-modal-bell {
      width: 72px;
      height: 72px;
      border-radius: 50%;
      background: linear-gradient(135deg, #ede9fe 0%, #ddd6fe 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 16px;
      box-shadow: 0 8px 20px rgba(124, 58, 237, 0.2);
    }
    .alarm-modal-bell .bell-icon {
      font-size: 34px;
      display: inline-block;
      animation: ringBell 0.8s ease infinite;
    }
    @keyframes ringBell {
      0%, 100% { transform: rotate(0); }
      20% { transform: rotate(-18deg); }
      40% { transform: rotate(18deg); }
      60% { transform: rotate(-12deg); }
      80% { transform: rotate(12deg); }
    }
    @keyframes scaleUp {
      from { transform: scale(0.92); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }
    .alarm-modal-card h3 {
      font-size: 22px;
      font-weight: 750;
      color: #1e2337;
      margin: 0 0 8px;
    }
    .alarm-modal-card p {
      font-size: 13.5px;
      color: #64748b;
      margin: 0 0 16px;
      line-height: 1.5;
    }
    .alarm-modal-reward {
      display: inline-block;
      background: #ecfdf5;
      color: #059669;
      border: 1px solid #a7f3d0;
      padding: 6px 16px;
      border-radius: 999px;
      font-size: 13px;
      font-weight: 700;
      margin-bottom: 22px;
    }
    .alarm-modal-actions {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .btn-alarm-action {
      width: 100%;
      padding: 13px 20px;
      border-radius: 14px;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: all 0.2s ease;
      border: none;
    }
    .btn-alarm-action.primary {
      background: #5E4DB2;
      color: #ffffff;
      box-shadow: 0 8px 20px rgba(94, 77, 178, 0.3);
    }
    .btn-alarm-action.primary:hover {
      background: #4E3FA0;
      transform: translateY(-1px);
    }
    .btn-alarm-action.secondary {
      background: #f1f3f9;
      color: #475569;
    }
    .btn-alarm-action.secondary:hover {
      background: #e2e8f0;
    }

    body[data-theme="dark"] .alarm-modal-card {
      background: #1e1b2e !important;
      border-color: #2e2b45 !important;
      box-shadow: 0 20px 48px rgba(0, 0, 0, 0.45) !important;
    }
    body[data-theme="dark"] .alarm-modal-card h3 { color: #f0effe !important; }
    body[data-theme="dark"] .alarm-modal-card p { color: #c5c3e0 !important; }
    body[data-theme="dark"] .btn-alarm-action.secondary {
      background: #2a2740 !important;
      color: #c5c3e0 !important;
    }
    body[data-theme="dark"] .alarm-pill-btn {
      background: #1e1b2e;
      border-color: #2e2b45;
      color: #a797ec;
    }
    body[data-theme="dark"] .alarm-pill-btn:hover { background: #2a2740; }

    @media (max-width: 1024px) {
      .pomodoro-container {
        grid-template-columns: 1fr;
      }
    }
  </style>
    <link rel="stylesheet" href="assets/sidebar-mobile.css?v=<?= filemtime(__DIR__ . '/assets/sidebar-mobile.css') ?>" />
    <link rel="stylesheet" href="assets/mika-unified-theme.css?v=<?= filemtime(__DIR__ . '/assets/mika-unified-theme.css') ?>" />
    <link rel="stylesheet" href="assets/serene-academic-focus.css?v=<?= filemtime(__DIR__ . '/assets/serene-academic-focus.css') ?>">
    <link rel="stylesheet" href="assets/taste-theme.css?v=<?= filemtime(__DIR__ . '/assets/taste-theme.css') ?>">
<link rel="stylesheet" href="assets/elegan.css?v=<?= filemtime(__DIR__ . '/assets/elegan.css') ?>">
    <link rel="stylesheet" href="assets/font-system.css?v=<?= filemtime(__DIR__ . "/assets/font-system.css") ?>">
</head>

<body data-page="pomodoro">
  <div class="app">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="studyPlannerSidebar">
      <div class="logo">
        <img src="assets/study-planner-logo.png" alt="Logo Study Planner" class="site-logo" width="36" height="36">
        <div class="logo-text-group">
          <span class="logo-text">Study Planner</span>
          <span class="logo-badge">with mika ai</span>
        </div>
      </div>

      <nav class="menu" aria-label="Navigasi utama">
  <a href="index.php" class="menu-item">
    <span class="menu-icon" aria-hidden="true">▦</span>
    <span class="menu-label">Dashboard</span>
  </a>
  <a href="tugas.php" class="menu-item">
    <span class="menu-icon" aria-hidden="true">✓</span>
    <span class="menu-label">Daftar Tugas</span>
  </a>
  <a href="jadwal.php" class="menu-item">
    <span class="menu-icon" aria-hidden="true">▣</span>
    <span class="menu-label">Jadwal Belajar</span>
  </a>
  <a href="pomodoro.php" class="menu-item active" aria-current="page">
    <span class="menu-icon" aria-hidden="true">◷</span>
    <span class="menu-label">Sesi Fokus</span>
  </a>
  <a href="catatan.php" class="menu-item">
    <span class="menu-icon" aria-hidden="true">≡</span>
    <span class="menu-label">Catatan & Refleksi</span>
  </a>
  <a href="pengaturan.php" class="menu-item">
    <span class="menu-icon" aria-hidden="true">⚙</span>
    <span class="menu-label">Pengaturan</span>
  </a>
  <a href="logout.php" class="menu-item menu-logout">
    <span class="menu-icon" aria-hidden="true">↪</span>
    <span class="menu-label">Keluar</span>
  </a>
</nav>
    </aside>
      <button type="button" class="sidebar-overlay" data-sidebar-overlay
              aria-label="Tutup menu navigasi" tabindex="-1"></button>

    <!-- MAIN CONTENT -->
    <main class="main-content">
      <header class="topbar">
          <button type="button" class="mobile-menu-toggle" data-sidebar-toggle
                  aria-label="Buka menu navigasi" aria-controls="studyPlannerSidebar"
                  aria-expanded="false">
            <span></span><span></span><span></span>
          </button>
        <div>
          <h1>Sesi Fokus</h1>
          <p id="topbar-date"></p>
        </div>
        <div class="topbar-right">
          <button class="primary-button" onclick="toggleFullscreenFocus()">
            <span>⤢ Mode Layar Penuh</span>
          </button>
        </div>
      </header>

      <div class="pomodoro-container" id="pomodoroContainer">
        <!-- LEFT: FOCUS TASK SELECTOR -->
        <section class="pomodoro-tasks-card">
          <div class="pomodoro-tasks-header">
            <h3>Pilih Tugas Fokus</h3>
            <span style="font-size:12px;color:var(--cb-primary-ink);font-weight:700" id="taskFocusCount">3 Tugas</span>
          </div>
          <p style="font-size:12px;color:#6b7280;margin-bottom:14px">Pilih tugas yang ingin kamu selesaikan pada sesi fokus kali ini:</p>

          <div id="pomodoroTaskList">
            <!-- Diisi otomatis oleh JS -->
          </div>
        </section>

        <!-- CENTER: CIRCULAR TIMER (Image 1 Style) -->
        <section class="pomodoro-center-card">
          <div style="font-size:13px;font-weight:600;color:var(--ts-muted);margin-bottom:12px">
            Sesi Fokus Terstruktur
          </div>

          <!-- Mode Switcher -->
          <div class="pomodoro-tabs">
            <button class="pomodoro-tab-btn active" id="tabPomodoro" onclick="setTimerMode('pomodoro')">Pomodoro (25m)</button>
            <button class="pomodoro-tab-btn" id="tabShortBreak" onclick="setTimerMode('shortBreak')">Short Break (5m)</button>
            <button class="pomodoro-tab-btn" id="tabLongBreak" onclick="setTimerMode('longBreak')">Long Break (15m)</button>
          </div>

          <!-- Circular Ring SVG -->
          <div class="timer-circle-wrapper">
            <svg class="timer-svg" viewBox="0 0 300 300">
              <defs>
                <linearGradient id="timerGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                  <stop offset="0%" stop-color="#f43f5e" />
                  <stop offset="100%" stop-color="#a855f7" />
                </linearGradient>
              </defs>
              <circle class="timer-bg-ring" cx="150" cy="150" r="130"></circle>
              <circle class="timer-progress-ring" id="timerRing" cx="150" cy="150" r="130"></circle>
            </svg>

            <div class="timer-inner-content">
              <div class="timer-digits" id="timerDisplay">25:00</div>
              <div class="timer-label" id="timerLabel">Focus Time</div>
              <div class="timer-cycle" id="cycleDisplay">Cycle 1 of 4 · Auto-loop</div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="timer-action-row">
            <button class="btn-start-timer" id="btnStartTimer" onclick="toggleTimer()">
              <span id="startIcon">▶</span>
              <span id="startText">START</span>
            </button>
            <button class="btn-reset-timer" onclick="resetTimer()" title="Reset Timer">↺</button>
          </div>

          <!-- Alarm Toggle & Test Sound -->
          <div class="alarm-controls">
            <button type="button" class="alarm-pill-btn" id="btnToggleAlarm" onclick="toggleAlarmSound()" title="Aktifkan/Matikan Suara Alarm">
              <span id="alarmIcon">🔔</span>
              <span id="alarmText">Alarm: Aktif</span>
            </button>
            <button type="button" class="alarm-pill-btn test-btn" onclick="testAlarmSound()" title="Putar contoh bunyi alarm">
              <span>Tes Alarm</span>
            </button>
          </div>
        </section>

        <!-- RIGHT: STATS & MOTIVATION -->
        <section class="pomodoro-stats-card">
          <h3>Ringkasan Sesi</h3>
          <div class="stat-pill-row">
            <span class="stat-pill-label">Total Menit Fokus:</span>
            <span class="stat-pill-val" id="statFocusMinutes">75 Menit</span>
          </div>
          <div class="stat-pill-row">
            <span class="stat-pill-label">Sesi Selesai:</span>
            <span class="stat-pill-val" id="statSessionsDone">3 Sesi</span>
          </div>
          <div class="stat-pill-row">
            <span class="stat-pill-label">Daily Streak:</span>
            <span class="stat-pill-val" id="statStreak">🔥 4 Hari</span>
          </div>
          <div class="stat-pill-row">
            <span class="stat-pill-label">XP Diperoleh:</span>
            <span class="stat-pill-val" style="color:#059669">+150 XP</span>
          </div>

          <div style="margin-top:20px;padding:16px;background:var(--cb-well);border-radius:16px;border:1px solid var(--cb-line)">
            <h4 style="font-size:13px;font-weight:700;color:var(--cb-text);margin-bottom:6px">Catatan Fokus</h4>
            <p style="font-size:12px;color:#6b7280;line-height:1.5">
              Jauhkan gadget selain materi belajarmu, siapkan air minum, dan fokus selama 25 menit penuh. Mika selalu mendampingimu!
            </p>
          </div>
        </section>
      </div>
    </main>
  </div>

  <!-- ALARM COMPLETION MODAL -->
  <div class="alarm-modal-overlay" id="alarmModalOverlay" style="display:none">
    <div class="alarm-modal-card">
      <div class="alarm-modal-bell">
        <span class="bell-icon">🔔</span>
      </div>
      <h3 id="alarmModalTitle">Sesi Fokus Selesai</h3>
      <p id="alarmModalDesc">Kamu telah menyelesaikan sesi fokus ini dengan konsisten.</p>
      
      <div class="alarm-modal-reward" id="alarmModalReward">
        <span>+25 XP Berhasil Ditambahkan</span>
      </div>

      <div class="alarm-modal-actions">
        <button type="button" class="btn-alarm-action primary" id="btnAlarmNextSession" onclick="handleAlarmNextSession()">
          <span id="alarmNextBtnIcon"></span>
          <span id="alarmNextBtnText">Mulai Istirahat (5m)</span>
        </button>
        <button type="button" class="btn-alarm-action secondary" onclick="stopAlarmAndClose()">
          Matikan Alarm
        </button>
      </div>
    </div>
  </div>

  <script src="script.js"></script>
  <script>
    // Read dynamic Pomodoro settings saved from Pengaturan
    function getPomodoroSettings() {
      try {
        const raw = localStorage.getItem("sp_pomodoro_settings") || localStorage.getItem("sp_extended_settings");
        if (raw) {
          const s = JSON.parse(raw);
          const f = parseInt(s.focus || s.pomoFocus, 10);
          const b = parseInt(s.break || s.pomoBreak, 10);
          return {
            pomodoro: (!isNaN(f) && f > 0) ? f * 60 : 25 * 60,
            shortBreak: (!isNaN(b) && b > 0) ? b * 60 : 5 * 60,
            longBreak: 15 * 60
          };
        }
      } catch (_) {}
      return { pomodoro: 25 * 60, shortBreak: 5 * 60, longBreak: 15 * 60 };
    }

    // Pomodoro Timer Logic
    const DURS = getPomodoroSettings();
    let currentMode = "pomodoro";
    let timeLeft = DURS.pomodoro;
    let timerInterval = null;
    let isRunning = false;
    let currentCycle = 1;
    const RING_CIRC = 2 * Math.PI * 130; // ~816.8

    // Synchronize tab button text with configured minutes
    function syncTabLabels() {
      const pMin = Math.round(DURS.pomodoro / 60);
      const bMin = Math.round(DURS.shortBreak / 60);
      const lMin = Math.round(DURS.longBreak / 60);

      const tabP = document.getElementById("tabPomodoro");
      if (tabP) tabP.textContent = `Pomodoro (${pMin}m)`;

      const tabB = document.getElementById("tabShortBreak");
      if (tabB) tabB.textContent = `Short Break (${bMin}m)`;

      const tabL = document.getElementById("tabLongBreak");
      if (tabL) tabL.textContent = `Long Break (${lMin}m)`;
    }

    const timerRing = document.getElementById("timerRing");
    if (timerRing) {
      timerRing.style.strokeDasharray = RING_CIRC;
      timerRing.style.strokeDashoffset = 0;
    }

    function updateTimerDisplay() {
      const min = Math.floor(timeLeft / 60);
      const sec = timeLeft % 60;
      const str = `${String(min).padStart(2, '0')}:${String(sec).padStart(2, '0')}`;
      document.getElementById("timerDisplay").textContent = str;
      document.title = `${str} - Focus Pomodoro`;

      const total = DURS[currentMode];
      const offset = RING_CIRC - (timeLeft / total) * RING_CIRC;
      if (timerRing) timerRing.style.strokeDashoffset = offset;
    }

    function setTimerMode(mode) {
      if (isRunning) pauseTimer();
      currentMode = mode;
      timeLeft = DURS[mode];
      document.querySelectorAll(".pomodoro-tab-btn").forEach(b => b.classList.remove("active"));
      if (mode === "pomodoro") {
        document.getElementById("tabPomodoro").classList.add("active");
        document.getElementById("timerLabel").textContent = "Focus Time";
      } else if (mode === "shortBreak") {
        document.getElementById("tabShortBreak").classList.add("active");
        document.getElementById("timerLabel").textContent = "Short Break";
      } else {
        document.getElementById("tabLongBreak").classList.add("active");
        document.getElementById("timerLabel").textContent = "Long Break";
      }
      updateTimerDisplay();
    }

    // ==========================================
    // ALARM SOUND SYNTHESIZER (Web Audio API)
    // ==========================================
    let audioCtx = null;
    let alarmLoopInterval = null;
    let isAlarmMuted = localStorage.getItem("sp_pomodoro_alarm_muted") === "true";
    let pendingNextMode = "shortBreak";

    function getAudioContext() {
      if (!audioCtx) {
        const AudioCtxClass = window.AudioContext || window.webkitAudioContext;
        if (AudioCtxClass) {
          audioCtx = new AudioCtxClass();
        }
      }
      if (audioCtx && audioCtx.state === "suspended") {
        audioCtx.resume();
      }
      return audioCtx;
    }

    // Single harmonious chime bell tone with overtones
    function playChimeNote(ctx, freq, startTime, duration = 0.9, gainVal = 0.28) {
      try {
        const now = startTime;
        // 1. Fundamental sine wave
        const osc1 = ctx.createOscillator();
        const gain1 = ctx.createGain();
        osc1.type = "sine";
        osc1.frequency.setValueAtTime(freq, now);
        gain1.gain.setValueAtTime(gainVal, now);
        gain1.gain.exponentialRampToValueAtTime(0.0001, now + duration);
        osc1.connect(gain1);
        gain1.connect(ctx.destination);
        osc1.start(now);
        osc1.stop(now + duration);

        // 2. 2nd Harmonic (sparkle overtone)
        const osc2 = ctx.createOscillator();
        const gain2 = ctx.createGain();
        osc2.type = "triangle";
        osc2.frequency.setValueAtTime(freq * 2, now);
        gain2.gain.setValueAtTime(gainVal * 0.35, now);
        gain2.gain.exponentialRampToValueAtTime(0.0001, now + duration * 0.7);
        osc2.connect(gain2);
        gain2.connect(ctx.destination);
        osc2.start(now);
        osc2.stop(now + duration * 0.7);

        // 3. High shimmer bell frequency
        const osc3 = ctx.createOscillator();
        const gain3 = ctx.createGain();
        osc3.type = "sine";
        osc3.frequency.setValueAtTime(freq * 3, now);
        gain3.gain.setValueAtTime(gainVal * 0.15, now);
        gain3.gain.exponentialRampToValueAtTime(0.0001, now + duration * 0.45);
        osc3.connect(gain3);
        gain3.connect(ctx.destination);
        osc3.start(now);
        osc3.stop(now + duration * 0.45);
      } catch (err) {
        console.warn("Alarm audio tone error:", err);
      }
    }

    // Melodic Westminster / School Bell Chime: E5 -> G#5 -> B5 -> E6
    function playAlarmMelody() {
      if (isAlarmMuted) return;
      const ctx = getAudioContext();
      if (!ctx) return;

      const now = ctx.currentTime;
      playChimeNote(ctx, 659.25, now + 0.00, 0.65, 0.26);
      playChimeNote(ctx, 830.61, now + 0.22, 0.65, 0.26);
      playChimeNote(ctx, 987.77, now + 0.44, 0.65, 0.28);
      playChimeNote(ctx, 1318.51, now + 0.66, 1.45, 0.32);
    }

    // Start repeating alarm until dismissed
    function startAlarm() {
      if (alarmLoopInterval) clearInterval(alarmLoopInterval);

      playAlarmMelody();

      if ("vibrate" in navigator) {
        try { navigator.vibrate([300, 150, 300, 150, 600]); } catch (_) {}
      }

      // Loop chime every 2.3 seconds
      alarmLoopInterval = setInterval(() => {
        playAlarmMelody();
        if ("vibrate" in navigator) {
          try { navigator.vibrate([200, 100, 200]); } catch (_) {}
        }
      }, 2300);
    }

    // Stop active alarm loop
    function stopAlarm() {
      if (alarmLoopInterval) {
        clearInterval(alarmLoopInterval);
        alarmLoopInterval = null;
      }
    }

    // Test alarm sound
    function testAlarmSound() {
      getAudioContext();
      playAlarmMelody();
      if ("vibrate" in navigator) {
        try { navigator.vibrate([150, 80, 150]); } catch (_) {}
      }
    }

    // Toggle mute
    function toggleAlarmSound() {
      isAlarmMuted = !isAlarmMuted;
      localStorage.setItem("sp_pomodoro_alarm_muted", isAlarmMuted);
      updateAlarmUI();
    }

    function updateAlarmUI() {
      const icon = document.getElementById("alarmIcon");
      const text = document.getElementById("alarmText");
      const btn = document.getElementById("btnToggleAlarm");
      if (!icon || !text || !btn) return;

      if (isAlarmMuted) {
        icon.textContent = "🔕";
        text.textContent = "Alarm: Senyap";
        btn.classList.add("muted");
      } else {
        icon.textContent = "🔔";
        text.textContent = "Alarm: Aktif";
        btn.classList.remove("muted");
      }
    }

    function showAlarmModal({ title, desc, reward, nextMode, nextText, nextIcon }) {
      pendingNextMode = nextMode;
      const modal = document.getElementById("alarmModalOverlay");
      if (!modal) return;
      document.getElementById("alarmModalTitle").textContent = title;
      document.getElementById("alarmModalDesc").textContent = desc;
      document.getElementById("alarmModalReward").textContent = reward;
      document.getElementById("alarmNextBtnIcon").textContent = nextIcon;
      document.getElementById("alarmNextBtnText").textContent = nextText;
      modal.style.display = "flex";
    }

    function handleAlarmNextSession() {
      stopAlarm();
      const modal = document.getElementById("alarmModalOverlay");
      if (modal) modal.style.display = "none";
      if (pendingNextMode) {
        setTimerMode(pendingNextMode);
        startTimer();
      }
    }

    function stopAlarmAndClose() {
      stopAlarm();
      const modal = document.getElementById("alarmModalOverlay");
      if (modal) modal.style.display = "none";
      if (pendingNextMode) {
        setTimerMode(pendingNextMode);
      }
    }

    function toggleTimer() {
      getAudioContext();
      if (isRunning) {
        pauseTimer();
      } else {
        startTimer();
      }
    }

    function startTimer() {
      getAudioContext();
      isRunning = true;
      document.getElementById("startIcon").textContent = "⏸";
      document.getElementById("startText").textContent = "PAUSE";
      timerInterval = setInterval(() => {
        if (timeLeft > 0) {
          timeLeft--;
          updateTimerDisplay();
        } else {
          onTimerComplete();
        }
      }, 1000);
    }

    function pauseTimer() {
      isRunning = false;
      clearInterval(timerInterval);
      document.getElementById("startIcon").textContent = "▶";
      document.getElementById("startText").textContent = "RESUME";
    }

    function resetTimer() {
      stopAlarm();
      pauseTimer();
      // Reload any latest settings
      const latest = getPomodoroSettings();
      DURS.pomodoro = latest.pomodoro;
      DURS.shortBreak = latest.shortBreak;
      DURS.longBreak = latest.longBreak;
      syncTabLabels();

      timeLeft = DURS[currentMode];
      document.getElementById("startIcon").textContent = "▶";
      document.getElementById("startText").textContent = "START";
      updateTimerDisplay();
    }

    function onTimerComplete() {
      pauseTimer();

      // 1. Start Audio Alarm Chime Loop
      startAlarm();

      // 2. Browser Desktop Notification (if permitted)
      if ("Notification" in window && Notification.permission === "granted") {
        try {
          const isPomo = currentMode === "pomodoro";
          new Notification(isPomo ? "⏰ Sesi Fokus Selesai!" : "⏰ Waktu Istirahat Selesai!", {
            body: isPomo 
              ? "Luar biasa! 1 sesi fokus tuntas. Istirahat sejenak untuk memulihkan energi." 
              : "Waktu istirahat habis! Siap untuk kembali produktif bersama Mika?",
            icon: "assets/study-planner-logo.png"
          });
        } catch (_) {}
      }

      // 3. Award XP & show Completion Modal
      if (currentMode === "pomodoro") {
        addXP(25);
        currentCycle = (currentCycle % 4) + 1;
        document.getElementById("cycleDisplay").textContent = `Cycle ${currentCycle} of 4 · Auto-loop`;

        showAlarmModal({
          title: "Sesi Fokus Selesai",
          desc: "Kamu telah menuntaskan sesi fokus ini. Saatnya istirahat sejenak agar pikiran tetap segar.",
          reward: "+25 XP Berhasil Ditambahkan",
          nextMode: "shortBreak",
          nextText: `Mulai Istirahat (${Math.round(DURS.shortBreak / 60)}m)`,
          nextIcon: ""
        });
      } else {
        showAlarmModal({
          title: "Waktu Istirahat Selesai",
          desc: "Waktu istirahat telah selesai. Siap untuk memulai sesi fokus berikutnya?",
          reward: "Siap untuk Sesi Fokus Baru",
          nextMode: "pomodoro",
          nextText: `Mulai Fokus Lagi (${Math.round(DURS.pomodoro / 60)}m)`,
          nextIcon: ""
        });
      }
    }

    function toggleFullscreenFocus() {
      const elem = document.getElementById("pomodoroContainer");
      if (!document.fullscreenElement) {
        elem.requestFullscreen().catch(() => {});
      } else {
        document.exitFullscreen().catch(() => {});
      }
    }

    // Populate Task Focus List
    document.addEventListener("DOMContentLoaded", () => {
      const tasks = typeof getTasks === "function" ? getTasks() : [];
      const cont = document.getElementById("pomodoroTaskList");
      if (cont) {
        cont.innerHTML = "";
        const pending = tasks.filter(t => t.status === "pending").slice(0, 5);
        if (pending.length === 0) {
          cont.innerHTML = "<p style='font-size:12px;color:#6b7280'>Tidak ada tugas tertunda.</p>";
        } else {
          pending.forEach((task, idx) => {
            cont.insertAdjacentHTML("beforeend", `
              <div class="task-focus-item ${idx === 0 ? 'active' : ''}" onclick="selectFocusTask(this, '${task.name}')">
                <span>◎</span>
                <div style="flex:1">
                  <h4 style="font-size:13px;font-weight:700;color:var(--cb-text)">${task.name}</h4>
                  <p style="font-size:11px;color:var(--cb-muted)">${task.subject || 'Umum'}</p>
                </div>
              </div>
            `);
          });
        }
      }
      syncTabLabels();
      updateTimerDisplay();
      updateAlarmUI();
    });

    function selectFocusTask(el, name) {
      document.querySelectorAll(".task-focus-item").forEach(i => i.classList.remove("active"));
      el.classList.add("active");
      document.getElementById("timerLabel").textContent = "Fokus: " + name;
    }
  </script>

  <?php require __DIR__ . "/includes/mascot-widget.php"; ?>
  <script src="assets/mascot/mika-animation-config.js" defer></script>
  <script src="assets/mascot/mascot.js" defer></script>
  <script src="assets/mascot/mika-voice.js?v=<?= filemtime(__DIR__ . '/assets/mascot/mika-voice.js') ?>" defer></script>
  <script src="assets/sidebar-mobile.js?v=<?= filemtime(__DIR__ . '/assets/sidebar-mobile.js') ?>" defer></script>
  <script src="assets/corbel-motion.js?v=<?= filemtime(__DIR__ . '/assets/corbel-motion.js') ?>" defer></script>
</body>
</html>
