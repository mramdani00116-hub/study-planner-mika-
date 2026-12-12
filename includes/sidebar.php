<?php
/**
 * Shared Global Sidebar Component
 * Expects $currentPage to be set (e.g. 'dashboard', 'tugas', 'jadwal', 'pomodoro', 'analitik', 'materi', 'target', 'catatan', 'pengaturan')
 */
$currentPage = $currentPage ?? 'dashboard';
?>
<!-- Mobile Backdrop -->
<div class="sidebar-backdrop" aria-hidden="true"></div>

<!-- Unified App Sidebar (240px) -->
<aside class="app-sidebar" aria-label="Navigasi Utama">
  <div>
    <!-- Brand Header -->
    <div class="sidebar-header">
      <div class="brand-badge">
        <img src="assets/study-planner-logo.png" alt="Logo Study Planner" width="40" height="40" style="display:block;object-fit:contain;background:#fff;padding:4px;border-radius:11px;">
      </div>
      <div class="brand-info">
        <span class="brand-title">Study Planner</span>
        <span class="brand-subtitle">with mika ai</span>
      </div>
    </div>

    <!-- Navigation Menu (10 Standard Items) -->
    <nav class="sidebar-nav">
      <a href="index.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>" <?= $currentPage === 'dashboard' ? 'aria-current="page"' : '' ?>>
        <span class="material-symbols-outlined">dashboard</span>
        <span>Dashboard</span>
      </a>

      <a href="tugas.php" class="nav-item <?= $currentPage === 'tugas' ? 'active' : '' ?>" <?= $currentPage === 'tugas' ? 'aria-current="page"' : '' ?>>
        <span class="material-symbols-outlined">check_circle</span>
        <span>My Tasks</span>
      </a>

      <a href="jadwal.php" class="nav-item <?= $currentPage === 'jadwal' ? 'active' : '' ?>" <?= $currentPage === 'jadwal' ? 'aria-current="page"' : '' ?>>
        <span class="material-symbols-outlined">calendar_month</span>
        <span>My Schedule</span>
      </a>

      <a href="pomodoro.php" class="nav-item <?= $currentPage === 'pomodoro' ? 'active' : '' ?>" <?= $currentPage === 'pomodoro' ? 'aria-current="page"' : '' ?>>
        <span class="material-symbols-outlined">timer</span>
        <span>Focus Pomodoro</span>
      </a>

      <a href="catatan.php" class="nav-item <?= $currentPage === 'catatan' ? 'active' : '' ?>" <?= $currentPage === 'catatan' ? 'aria-current="page"' : '' ?>>
        <span class="material-symbols-outlined">edit_note</span>
        <span>Catatan &amp; Refleksi</span>
      </a>

      <a href="pengaturan.php" class="nav-item <?= $currentPage === 'pengaturan' ? 'active' : '' ?>" <?= $currentPage === 'pengaturan' ? 'aria-current="page"' : '' ?>>
        <span class="material-symbols-outlined">settings</span>
        <span>Pengaturan</span>
      </a>

      <a href="logout.php" class="nav-item nav-item-logout">
        <span class="material-symbols-outlined">logout</span>
        <span>Keluar</span>
      </a>
    </nav>
  </div>

  <!-- Sidebar Footer Widget -->
  <div class="sidebar-footer">
    <div class="sidebar-metric-box">
      <div class="sidebar-metric-header">
        <span>Target Mingguan</span>
        <span class="sidebar-metric-val" id="sidebarTargetLabel">18/24 Jam</span>
      </div>
      <div class="sidebar-progress-track">
        <div class="sidebar-progress-bar" id="sidebarProgressBar" style="width: 75%"></div>
      </div>
    </div>
    <div class="sidebar-meta-row">
      <span>Mika Companion v2.4</span>
      <span class="chip chip-primary" style="height: 18px; font-size: 10px; padding: 0 6px;">AI Active</span>
    </div>
  </div>
</aside>
