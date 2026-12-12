<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}
$username = htmlspecialchars($_SESSION["username"] ?? "Siswa Mika", ENT_QUOTES, "UTF-8");
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Study Planner — Jadwal Belajar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>" />
    <link rel="stylesheet" href="assets/mascot/mascot.css?v=<?= filemtime(__DIR__ . '/assets/mascot/mascot.css') ?>" />
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" />
    <style>
      .day-filter-chips {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 22px;
      }
      .day-chip-btn {
        padding: 8px 18px;
        border-radius: var(--radius-pill);
        border: 1.5px solid var(--card-border);
        background: #ffffff;
        font-size: 13px;
        font-weight: 700;
        color: var(--text-sub);
        cursor: pointer;
        transition: all 0.2s;
      }
      .day-chip-btn:hover {
        border-color: var(--primary);
        color: var(--primary);
      }
      .day-chip-btn.active {
        background: var(--primary);
        color: #ffffff;
        border-color: var(--primary);
        box-shadow: 0 4px 12px var(--primary-glow);
      }
      .schedule-list-card {
        background: var(--card-bg);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-md);
        box-shadow: var(--card-shadow);
        overflow: hidden;
      }
    </style>
      <link rel="stylesheet" href="assets/sidebar-mobile.css?v=<?= filemtime(__DIR__ . '/assets/sidebar-mobile.css') ?>" />
      <link rel="stylesheet" href="assets/mika-unified-theme.css?v=<?= filemtime(__DIR__ . '/assets/mika-unified-theme.css') ?>" />
      <link rel="stylesheet" href="assets/serene-academic-focus.css?v=<?= filemtime(__DIR__ . '/assets/serene-academic-focus.css') ?>">
      <link rel="stylesheet" href="assets/taste-theme.css?v=<?= filemtime(__DIR__ . '/assets/taste-theme.css') ?>">
<link rel="stylesheet" href="assets/elegan.css?v=<?= filemtime(__DIR__ . '/assets/elegan.css') ?>">
    <link rel="stylesheet" href="assets/font-system.css?v=<?= filemtime(__DIR__ . "/assets/font-system.css") ?>">
</head>

  <body data-page="jadwal">
    <div class="app">
      <!-- SIDEBAR -->
      <aside class="sidebar" id="studyPlannerSidebar">
        <div class="logo">
          <img src="assets/study-planner-logo.png" alt="Logo Study Planner" class="site-logo" width="38" height="38" />
          <div class="logo-text-group">
            <span class="logo-text">Study Planner</span>
            <span class="logo-sub">with mika ai</span>
          </div>
        </div>

        <span class="sidebar-heading">Menu Utama</span>
        <nav class="menu" aria-label="Navigasi utama">
  <a href="index.php" class="menu-item">
    <span class="menu-icon" aria-hidden="true">▦</span>
    <span class="menu-label">Dashboard</span>
  </a>
  <a href="tugas.php" class="menu-item">
    <span class="menu-icon" aria-hidden="true">✓</span>
    <span class="menu-label">Daftar Tugas</span>
  </a>
  <a href="jadwal.php" class="menu-item active" aria-current="page">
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

        <div class="sidebar-user-card">
          <div class="sidebar-avatar">
            <?= strtoupper(substr($username, 0, 1)) ?>
          </div>
          <div class="sidebar-user-meta">
            <div class="sidebar-user-name"><?= $username ?></div>
            <div class="sidebar-user-role">Siswa Berprestasi</div>
          </div>
        </div>
      </aside>
      <button type="button" class="sidebar-overlay" data-sidebar-overlay
              aria-label="Tutup menu navigasi" tabindex="-1"></button>

      <!-- MAIN -->
      <main class="main-content">
        <header class="topbar">
          <button type="button" class="mobile-menu-toggle" data-sidebar-toggle
                  aria-label="Buka menu navigasi" aria-controls="studyPlannerSidebar"
                  aria-expanded="false">
            <span></span><span></span><span></span>
          </button>
          <div class="topbar-title">
            <h1>Jadwal Belajar</h1>
            <p>Jadwal kuliah, ujian, dan kegiatan mingguan bersama Mika.</p>
          </div>
          <button class="primary-btn" onclick="openAddJadwalModal()">
            <i class="bx bx-plus"></i> Tambah Jadwal
          </button>
        </header>

        <!-- FILTER HARI -->
        <div class="day-filter-chips">
          <button class="day-chip-btn active" onclick="filterScheduleHari('semua', this)">Semua Hari</button>
          <button class="day-chip-btn" onclick="filterScheduleHari('Senin', this)">Senin</button>
          <button class="day-chip-btn" onclick="filterScheduleHari('Selasa', this)">Selasa</button>
          <button class="day-chip-btn" onclick="filterScheduleHari('Rabu', this)">Rabu</button>
          <button class="day-chip-btn" onclick="filterScheduleHari('Kamis', this)">Kamis</button>
          <button class="day-chip-btn" onclick="filterScheduleHari('Jumat', this)">Jumat</button>
          <button class="day-chip-btn" onclick="filterScheduleHari('Sabtu', this)">Sabtu</button>
        </div>

        <!-- LIST JADWAL -->
        <div class="schedule-list-card" id="weekly-list">
          <!-- Diisi otomatis oleh script.js -->
        </div>
      </main>
    </div>

    <!-- MODAL TAMBAH / EDIT JADWAL -->
    <div class="modal-overlay" id="jadwal-modal">
      <div class="modal-box">
        <h2 id="jadwal-modal-title">Tambah Jadwal Baru</h2>
        <input type="hidden" id="jadwal-id-input" />

        <div class="form-group">
          <label>Nama Mata Kuliah / Kegiatan</label>
          <input type="text" id="jadwal-nama-input" placeholder="Contoh: Pemrograman Mobile..." required />
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
          <div class="form-group">
            <label>Hari</label>
            <select id="jadwal-hari-input">
              <option value="Senin">Senin</option>
              <option value="Selasa">Selasa</option>
              <option value="Rabu">Rabu</option>
              <option value="Kamis">Kamis</option>
              <option value="Jumat">Jumat</option>
              <option value="Sabtu">Sabtu</option>
              <option value="Minggu">Minggu</option>
            </select>
          </div>

          <div class="form-group">
            <label>Jenis Jadwal</label>
            <select id="jadwal-type-input">
              <option value="kuliah">Kuliah / Sekolah</option>
              <option value="ujian">Ujian / Test</option>
              <option value="kegiatan">Kegiatan / Belajar</option>
            </select>
          </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
          <div class="form-group">
            <label>Jam Mulai</label>
            <input type="time" id="jadwal-mulai-input" required />
          </div>

          <div class="form-group">
            <label>Jam Selesai</label>
            <input type="time" id="jadwal-selesai-input" required />
          </div>
        </div>

        <div class="form-group">
          <label>Ruangan / Link Pertemuan</label>
          <input type="text" id="jadwal-ruang-input" placeholder="Contoh: Lab Komputer 2, Google Meet..." />
        </div>

        <div class="modal-actions">
          <button class="btn-secondary" onclick="closeJadwalModal()">Batal</button>
          <button class="btn-primary" onclick="saveJadwalForm()">Simpan Jadwal</button>
        </div>
      </div>
    </div>

    <!-- SCRIPT UTAMA & MASCOT MIKA -->
    <script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>"></script>
    <?php require __DIR__ . "/includes/mascot-widget.php"; ?>
    <script src="assets/mascot/mika-animation-config.js" defer></script>
    <script src="assets/mascot/mascot.js" defer></script>
    <script src="assets/mascot/mika-voice.js?v=<?= filemtime(__DIR__ . '/assets/mascot/mika-voice.js') ?>" defer></script>
    <script src="assets/sidebar-mobile.js?v=<?= filemtime(__DIR__ . '/assets/sidebar-mobile.js') ?>" defer></script>
    <script src="assets/corbel-motion.js?v=<?= filemtime(__DIR__ . '/assets/corbel-motion.js') ?>" defer></script>
</body>
</html>
