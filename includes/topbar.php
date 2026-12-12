<?php
/**
 * Shared Global Topbar Component
 * Expects $pageTitle and optionally $pageSubtitle
 */
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
$topbarUserName = htmlspecialchars((string) ($_SESSION["username"] ?? "Teman"), ENT_QUOTES, "UTF-8");
$topbarUserInitial = strtoupper(substr($topbarUserName, 0, 1));
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? date('l, d F Y');
?>
<header class="app-topbar">
  <div class="topbar-left">
    <!-- Hamburger button for mobile -->
    <button type="button" class="sidebar-toggle-btn" data-sidebar-toggle aria-label="Buka menu navigasi">
      <span class="material-symbols-outlined text-[20px]">menu</span>
    </button>
    <div class="topbar-page-info">
      <h1 class="topbar-title"><?= $pageTitle ?></h1>
      <span class="topbar-meta" id="topbar-date"><?= $pageSubtitle ?></span>
    </div>
  </div>

  <div class="topbar-right">
    <!-- Focus Pomodoro Indicator Pill -->
    <a href="pomodoro.php" class="topbar-timer-chip" title="Buka Focus Pomodoro">
      <span class="material-symbols-outlined text-primary text-[16px]">timer</span>
      <span class="label">Fokus:</span>
      <span class="timer-digit" id="topbar-timer-text">25:00</span>
    </a>

    <!-- Theme Mode Switcher -->
    <button type="button" class="theme-switch-btn" data-theme-toggle aria-label="Ganti mode gelap/terang" title="Ganti mode gelap/terang">
      <span class="material-symbols-outlined text-[18px]">dark_mode</span>
    </button>

    <!-- Quick Mika Companion Button -->
    <button type="button" class="btn btn-sm btn-secondary" onclick="document.querySelector('[data-mika-toggle]')?.click()" style="gap: 6px;">
      <span class="material-symbols-outlined text-primary text-[16px]">forum</span>
      <span class="hidden sm:inline">Mika AI</span>
    </button>

    <!-- User Profile Chip -->
    <div class="user-profile-chip" title="Profil <?= $topbarUserName ?>">
      <div class="user-avatar-circle"><?= $topbarUserInitial ?></div>
      <span class="user-name truncate" style="max-width: 120px;"><?= $topbarUserName ?></span>
    </div>
  </div>
</header>
