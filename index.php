<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: landing.html");
    exit;
}
$username = htmlspecialchars((string) ($_SESSION["username"] ?? "Siswa"), ENT_QUOTES, "UTF-8");
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Study Planner with Mika - Smart Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="assets/mascot/mascot.css" />
    <style>
      /* Welcome Banner with Mini Calendar Widget (FocusMate style, Image 2) */
      .focusmate-banner {
        background: linear-gradient(135deg, #a855f7 0%, #7c3aed 45%, #6d28d9 100%);
        color: #ffffff;
        border-radius: 26px;
        padding: 26px 30px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        box-shadow: 0 16px 40px rgba(109, 40, 217, 0.22);
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
      }
      .banner-greeting h2 {
        font-size: clamp(20px, 2.2vw, 26px);
        font-weight: 800;
        margin-bottom: 6px;
      }
      .banner-greeting p {
        font-size: 13.5px;
        opacity: 0.9;
        margin-bottom: 16px;
        max-width: 440px;
      }
      .banner-greeting .btn-quick-task {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 20px;
        background: #ffffff;
        color: #6d28d9;
        font-size: 13px;
        font-weight: 700;
        border-radius: 999px;
        border: none;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
        transition: all 0.2s ease;
      }
      .banner-greeting .btn-quick-task:hover {
        transform: translateY(-2px);
        background: #faf5ff;
      }

      /* Mini Calendar Box inside Banner (Image 2 style) */
      .mini-calendar-widget {
        background: #ffffff;
        border-radius: 18px;
        padding: 14px 18px;
        display: flex;
        flex-direction: column;
        align-items: center;
        min-width: 230px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
      }
      .mini-cal-title {
        font-size: 13px;
        font-weight: 800;
        color: #2e1065;
        margin-bottom: 8px;
        text-align: center;
      }
      .mini-cal-days {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 6px;
        width: 100%;
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        color: #94a3b8;
        margin-bottom: 8px;
      }
      .mini-cal-dates {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 6px;
        width: 100%;
        text-align: center;
        font-size: 12.5px;
        font-weight: 600;
      }
      .mini-cal-date-cell {
        width: 26px;
        height: 26px;
        display: grid;
        place-items: center;
        border-radius: 8px;
        margin: 0 auto;
        color: #4b5563;
        transition: all 0.2s ease;
      }
      .mini-cal-date-cell.today {
        background: #5E4DB2;
        color: #ffffff !important;
        font-weight: 800;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(94, 77, 178, 0.35);
      }

      /* Donut progress ring */
      .donut-wrapper {
        position: relative;
        width: 120px;
        height: 120px;
        margin: 10px auto;
      }
      .donut-svg {
        transform: rotate(-90deg);
        width: 100%;
        height: 100%;
      }
      .donut-bg {
        fill: none;
        stroke: #f3e8ff;
        stroke-width: 10;
      }
      .donut-fill {
        fill: none;
        stroke: #8b5cf6;
        stroke-width: 10;
        stroke-linecap: round;
        stroke-dasharray: 314;
        stroke-dashoffset: 80;
        transition: stroke-dashoffset 0.8s ease;
      }
      .donut-center-text {
        position: absolute;
        inset: 0;
        display: grid;
        place-items: center;
        font-size: 22px;
        font-weight: 800;
        color: #2e1065;
      }

      /* Today's Tasks checklist with quick checkboxes */
      .today-task-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 14px;
        background: #faf5ff;
        border: 1px solid #f3e8ff;
        margin-bottom: 8px;
        transition: all 0.2s ease;
      }
      .today-task-row:hover {
        background: #f5f3ff;
        border-color: #ddd6fe;
        transform: translateX(2px);
      }
      .today-task-checkbox {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        border: 2px solid #8b5cf6;
        cursor: pointer;
        accent-color: #8b5cf6;
      }

      @media (max-width: 768px) {
        .focusmate-banner {
          flex-direction: column;
          align-items: flex-start;
        }
        .mini-calendar-widget {
          width: 100%;
        }
      }
    </style>
    <link rel="stylesheet" href="assets/dashboard-modern.css?v=<?= filemtime(__DIR__ . '/assets/dashboard-modern.css') ?>" />
    <link rel="stylesheet" href="assets/mascot/mascot-dashboard.css?v=<?= filemtime(__DIR__ . '/assets/mascot/mascot-dashboard.css') ?>" />
      <link rel="stylesheet" href="assets/sidebar-mobile.css?v=<?= filemtime(__DIR__ . '/assets/sidebar-mobile.css') ?>" />
      <link rel="stylesheet" href="assets/mika-unified-theme.css?v=<?= filemtime(__DIR__ . '/assets/mika-unified-theme.css') ?>" />
      <link rel="stylesheet" href="assets/serene-academic-focus.css?v=<?= filemtime(__DIR__ . '/assets/serene-academic-focus.css') ?>">
      <link rel="stylesheet" href="assets/taste-theme.css?v=<?= filemtime(__DIR__ . '/assets/taste-theme.css') ?>">
<link rel="stylesheet" href="assets/elegan.css?v=<?= filemtime(__DIR__ . '/assets/elegan.css') ?>">
    <link rel="stylesheet" href="assets/font-system.css?v=<?= filemtime(__DIR__ . "/assets/font-system.css") ?>">
</head>

  <body data-page="dashboard">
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
  <a href="index.php" class="menu-item active" aria-current="page">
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
  <a href="pomodoro.php" class="menu-item">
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
        <!-- TOPBAR -->
        <header class="topbar">
          <button type="button" class="mobile-menu-toggle" data-sidebar-toggle
                  aria-label="Buka menu navigasi" aria-controls="studyPlannerSidebar"
                  aria-expanded="false">
            <span></span><span></span><span></span>
          </button>
          <div class="dashboard-topbar-copy">
            <span class="dashboard-eyebrow">STUDY SPACE</span>
            <h1>Smart Dashboard</h1>
            <p id="topbar-date"></p>
          </div>
          <div class="topbar-right">
            <span class="badge-streak">🔥 4 Hari Streak</span>
            <button type="button" class="btn-mika-quick" onclick="document.querySelector('[data-mika-toggle]')?.click()" style="border:none;cursor:pointer">
              <span>Ngobrol dengan Mika</span>
            </button>
          </div>
        </header>

        <!-- WELCOME BANNER (FocusMate Style, Image 2) -->
        <section class="focusmate-banner">
          <div class="banner-greeting">
            <span class="banner-eyebrow">RINGKASAN BELAJAR</span>
            <h2>Selamat <span id="greeting-time">Pagi</span>, <span id="welcome-name"><?= $username ?></span></h2>
            <p>Mika sudah menyiapkan ringkasan tugas dan jadwalmu hari ini. </p>
         
            <a href="tugas.php" class="btn-quick-task">
              <span>+ Tambah / Kelola Tugas</span>
            </a>
          </div>

          <!-- Mini Calendar Widget -->
          <div class="mini-calendar-widget" aria-label="Kalender Mingguan">
            <div class="mini-cal-title" id="miniCalMonthYear">November 2026</div>
            <div class="mini-cal-days">
              <span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span><span>S</span>
            </div>
            <div class="mini-cal-dates" id="miniCalDates">
              <!-- Diisi dinamis oleh JavaScript sesuai tanggal login hari ini -->
            </div>
          </div>
        </section>

        <!-- STATISTICS CARDS -->
        <section class="stats">
          <div class="stat-card">
            <span class="stat-icon purple">✓</span>
            <div>
              <p>Total Tugas</p>
              <h3 id="stat-total">—</h3>
            </div>
          </div>

          <div class="stat-card">
            <span class="stat-icon green">★</span>
            <div>
              <p>Tugas Selesai</p>
              <h3 id="stat-done">—</h3>
            </div>
          </div>

          <div class="stat-card">
            <span class="stat-icon blue">📅</span>
            <div>
              <p>Jadwal Hari Ini</p>
              <h3 id="stat-jadwal">—</h3>
            </div>
          </div>

          <div class="stat-card">
            <span class="stat-icon red">⏱</span>
            <div>
              <p>Deadline Dekat</p>
              <h3 id="stat-late">—</h3>
            </div>
          </div>
        </section>

        <!-- DASHBOARD GRID -->
        <div class="dashboard-grid">
          <!-- LEFT COLUMN -->
          <div style="display:flex;flex-direction:column;gap:22px">
            <!-- Weekly Productivity & Performance Card -->
            <section class="content-card">
              <div class="card-header">
                <h3>Progress Belajar & Kinerja</h3>
              </div>
              <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
                <!-- Donut Chart -->
                <div class="donut-wrapper">
                  <svg class="donut-svg" viewBox="0 0 120 120">
                    <circle class="donut-bg" cx="60" cy="60" r="50"></circle>
                    <circle class="donut-fill" id="taskDonutFill" cx="60" cy="60" r="50"></circle>
                  </svg>
                  <div class="donut-center-text" id="taskDonutText">75%</div>
                </div>

                <div style="flex:1">
                  <h4 style="font-size:14px;font-weight:700;color:var(--cb-text)">Tingkat Penyelesaian Tugas</h4>
                  <p style="font-size:12px;color:var(--cb-muted);margin:4px 0 10px">Terus pertahankan ritme belajarmu hari ini!</p>
                  <div style="font-size:12px;font-weight:700;color:var(--cb-primary-ink)">
                    Target Mingguan: <span id="weeklyTargetLabel">5/6 Tugas Selesai</span>
                  </div>
                  <div style="height:6px;background:var(--cb-well);border-radius:999px;margin-top:6px;overflow:hidden">
                    <div style="width:83%;height:100%;background:var(--cb-primary);border-radius:999px" id="weeklyTargetProgressBar"></div>
                  </div>
                </div>
              </div>
            </section>

            <!-- Upcoming Deadlines -->
            <section class="content-card">
              <div class="card-header">
                <h3>Deadline Terdekat</h3>
                <a href="tugas.php">Lihat Semua Tugas</a>
              </div>
              <div id="dashboard-tasks">
                <!-- Diisi oleh JS -->
              </div>
            </section>
          </div>

          <!-- RIGHT COLUMN -->
          <div style="display:flex;flex-direction:column;gap:22px">
            <!-- Today's Tasks Checklist -->
            <section class="content-card">
              <div class="card-header">
                <h3>Tugas Hari Ini</h3>
                <a href="tugas.php">+ Tambah</a>
              </div>
              <div id="todayTaskList">
                <!-- Diisi oleh JS dengan checklist interaktif -->
              </div>
            </section>

            <!-- Next Schedule (Jadwal Hari Ini) -->
            <section class="content-card">
              <div class="card-header">
                <h3>Jadwal Berikutnya</h3>
                <a href="jadwal.php">Lihat Jadwal</a>
              </div>
              <div id="dashboard-jadwal">
                <!-- Diisi oleh JS -->
              </div>
            </section>

            <!-- Mini Pomodoro Focus Widget Card -->
            <section class="content-card">
              <div class="card-header">
                <h3>Fokus Pomodoro</h3>
                <a href="pomodoro.php">Buka Penuh</a>
              </div>
              <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0">
                <div>
                  <div style="font-size:28px;font-weight:800;color:var(--cb-text)" id="dashPomodoroDigits">25:00</div>
                  <div style="font-size:12px;color:var(--cb-muted);font-weight:600" id="dashPomodoroSubtitle">Sesi Fokus Belajar</div>
                </div>
                <a href="pomodoro.php" class="primary-button" style="padding:10px 20px;font-size:13px">
                  ▶ Mulai Fokus
                </a>
              </div>
            </section>
          </div>
        </div>
      </main>
    </div>

    <script src="script.js"></script>
    <script>
      // 1. Set Topbar Full Date (e.g. "Jumat, 20 November 2026")
      const opts = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
      const topDate = document.getElementById('topbar-date');
      if (topDate) topDate.textContent = new Date().toLocaleDateString('id-ID', opts);

      // 2. Dynamic Greeting based on time of day
      function updateDynamicGreeting() {
        const hour = new Date().getHours();
        let greeting = "Pagi";
        if (hour >= 11 && hour < 15) greeting = "Siang";
        else if (hour >= 15 && hour < 18) greeting = "Sore";
        else if (hour >= 18 || hour < 4) greeting = "Malam";

        const greetEl = document.getElementById("greeting-time");
        if (greetEl) greetEl.textContent = greeting;
      }

      // 3. Render Realtime Current Week Mini Calendar (Matching Today's Date)
      function renderLiveMiniCalendar() {
        const now = new Date();

        // Month & Year header (e.g. "November 2026")
        const miniMonth = document.getElementById('miniCalMonthYear');
        if (miniMonth) {
          const m = now.toLocaleDateString('id-ID', { month: 'long' });
          miniMonth.textContent = m.charAt(0).toUpperCase() + m.slice(1) + " " + now.getFullYear();
        }

        // Find Monday of the current week (Senin = hari ke-1)
        const dayOfWeek = now.getDay(); // 0 is Sunday, 1 is Monday ... 6 is Saturday
        const diffToMonday = dayOfWeek === 0 ? 6 : dayOfWeek - 1;

        const monday = new Date(now);
        monday.setDate(now.getDate() - diffToMonday);

        const container = document.getElementById('miniCalDates');
        if (!container) return;
        container.innerHTML = '';

        for (let i = 0; i < 7; i++) {
          const d = new Date(monday);
          d.setDate(monday.getDate() + i);

          const isToday = d.toDateString() === now.toDateString();
          const cell = document.createElement('span');
          cell.className = `mini-cal-date-cell${isToday ? ' today' : ''}`;
          cell.textContent = d.getDate();
          cell.title = d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
          container.appendChild(cell);
        }
      }

      updateDynamicGreeting();
      renderLiveMiniCalendar();

      // 4. Synchronize Mini Pomodoro Widget with Settings
      function syncDashboardPomodoro() {
        try {
          const raw = localStorage.getItem("sp_pomodoro_settings") || localStorage.getItem("sp_extended_settings");
          if (raw) {
            const s = JSON.parse(raw);
            const f = parseInt(s.focus || s.pomoFocus, 10);
            if (!isNaN(f) && f > 0) {
              const str = `${String(f).padStart(2, '0')}:00`;
              const dEl = document.getElementById("dashPomodoroDigits");
              if (dEl) dEl.textContent = str;
              const subEl = document.getElementById("dashPomodoroSubtitle");
              if (subEl) subEl.textContent = `Sesi Fokus Belajar (${f} Menit)`;
            }
          }
        } catch (_) {}
      }
      syncDashboardPomodoro();
    </script>
  
    <?php require __DIR__ . "/includes/mascot-widget.php"; ?>
    <script src="assets/mascot/mika-animation-config.js" defer></script>
    <script src="assets/mascot/mascot.js" defer></script>
    <script src="assets/mascot/mika-voice.js?v=<?= filemtime(__DIR__ . '/assets/mascot/mika-voice.js') ?>" defer></script>
    <script src="assets/sidebar-mobile.js?v=<?= filemtime(__DIR__ . '/assets/sidebar-mobile.js') ?>" defer></script>
    <script src="assets/corbel-motion.js?v=<?= filemtime(__DIR__ . '/assets/corbel-motion.js') ?>" defer></script>
</body>
</html>
