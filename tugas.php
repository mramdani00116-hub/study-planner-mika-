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
    <title>Study Planner — Daftar Tugas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>" />
    <link rel="stylesheet" href="assets/mascot/mascot.css?v=<?= filemtime(__DIR__ . '/assets/mascot/mascot.css') ?>" />
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" />
    <style>
      .filter-toolbar {
        display: flex;
        gap: 12px;
        margin-bottom: 22px;
        flex-wrap: wrap;
      }
      .filter-toolbar input, .filter-toolbar select {
        padding: 10px 16px;
        border: 1.5px solid var(--card-border);
        border-radius: var(--radius-sm);
        background: #ffffff;
        font-family: inherit;
        font-size: 13px;
        outline: none;
        color: var(--text-main);
      }
      .filter-toolbar input:focus, .filter-toolbar select:focus {
        border-color: var(--primary);
      }
      .filter-toolbar input { flex: 1; min-width: 220px; }
      .task-card-full {
        background: var(--card-bg);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-md);
        padding: 18px 20px;
        display: flex;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 12px;
        box-shadow: var(--card-shadow);
        transition: all 0.2s;
      }
      .task-card-full:hover {
        transform: translateY(-2px);
        box-shadow: var(--card-shadow-hover);
      }
    </style>
    <link rel="stylesheet" href="assets/sidebar-mobile.css?v=<?= filemtime(__DIR__ . '/assets/sidebar-mobile.css') ?>" />
    <link rel="stylesheet" href="assets/mika-unified-theme.css?v=<?= filemtime(__DIR__ . '/assets/mika-unified-theme.css') ?>" />
    <link rel="stylesheet" href="assets/serene-academic-focus.css?v=<?= filemtime(__DIR__ . '/assets/serene-academic-focus.css') ?>">
    <link rel="stylesheet" href="assets/taste-theme.css?v=<?= filemtime(__DIR__ . '/assets/taste-theme.css') ?>">
<link rel="stylesheet" href="assets/elegan.css?v=<?= filemtime(__DIR__ . '/assets/elegan.css') ?>">
    <link rel="stylesheet" href="assets/font-system.css?v=<?= filemtime(__DIR__ . "/assets/font-system.css") ?>">
</head>

  <body data-page="tugas">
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
  <a href="tugas.php" class="menu-item active" aria-current="page">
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

      <!-- CONTENT -->
      <main class="main-content">
        <header class="topbar">
          <button type="button" class="mobile-menu-toggle" data-sidebar-toggle
                  aria-label="Buka menu navigasi" aria-controls="studyPlannerSidebar"
                  aria-expanded="false">
            <span></span><span></span><span></span>
          </button>
          <div class="topbar-title">
            <h1>My Tasks (Manajemen Tugas)</h1>
            <p>Kelola semua tugas kuliah, deadline, prioritas, dan checklist dengan mudah.</p>
          </div>
          <button class="primary-btn" onclick="openAddTaskModal()">
            <i class="bx bx-plus"></i> Tambah Tugas
          </button>
        </header>

        <!-- TOOLBAR FILTER -->
        <div class="filter-toolbar">
          <input
            type="text"
            id="searchTask"
            placeholder="Cari tugas atau mata pelajaran..."
            oninput="searchTask()"
          />

          <select id="filter-status" onchange="filterTask()">
            <option value="all">Semua Status</option>
            <option value="pending">Belum Selesai</option>
            <option value="completed">Sudah Selesai</option>
          </select>
        </div>

        <!-- LIST TUGAS -->
        <div id="task-list">
          <!-- Diisi otomatis oleh script.js -->
        </div>
      </main>
    </div>

    <!-- MODAL TAMBAH / EDIT TUGAS -->
    <div class="modal-overlay" id="task-modal">
      <div class="modal-box">
        <h2 id="modal-title">Tambah Tugas Baru</h2>
        <input type="hidden" id="task-id-input" />

        <div class="form-group">
          <label>Nama Tugas</label>
          <input type="text" id="task-name-input" placeholder="Contoh: Belajar Python, Membuat Resume..." required />
        </div>

        <div class="form-group">
          <label>Mata Pelajaran</label>
          <input type="text" id="task-subject-input" placeholder="Contoh: Pemrograman Web, Matematika..." />
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
          <div class="form-group">
            <label>Prioritas</label>
            <select id="task-priority-input">
              <option value="high">Tinggi</option>
              <option value="medium" selected>Sedang</option>
              <option value="low">Rendah</option>
            </select>
          </div>

          <div class="form-group">
            <label>Deadline</label>
            <input type="date" id="task-deadline-input" required />
          </div>
        </div>

        <div class="form-group">
          <label>Status</label>
          <select id="task-status-input">
            <option value="pending">Belum Selesai</option>
            <option value="completed">Sudah Selesai</option>
          </select>
        </div>

        <div class="form-group">
          <label>Checklist Langkah (Pisahkan per baris)</label>
          <textarea id="task-checklist-input" rows="2" placeholder="Langkah 1&#10;Langkah 2"></textarea>
        </div>

        <div class="modal-actions">
          <button class="btn-secondary" onclick="closeModal()">Batal</button>
          <button class="btn-primary" onclick="saveTaskForm()">Simpan Tugas</button>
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
