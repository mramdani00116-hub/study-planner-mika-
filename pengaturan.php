<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}
$userId = (int)($_SESSION["user_id"] ?? 0);
$username = htmlspecialchars($_SESSION["username"] ?? "Siswa Mika", ENT_QUOTES, "UTF-8");
$email = "";

if ($userId > 0) {
    require_once "db.php";
    $stmt = $conn->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $resUser = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($resUser && !empty($resUser["email"])) {
            $email = $resUser["email"];
            $_SESSION["email"] = $resUser["email"];
        }
    }
}
if (empty($email) && !empty($_SESSION["email"])) {
    $email = $_SESSION["email"];
}
$email = htmlspecialchars($email, ENT_QUOTES, "UTF-8");
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Study Planner - Pengaturan & Personalisasi</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="assets/mascot/mascot.css">
  <style>
    .settings-layout {
      display: grid;
      grid-template-columns: 240px 1fr;
      gap: 24px;
      align-items: start;
    }
    .settings-nav {
      background: rgba(255, 255, 255, 0.9);
      border: 1.5px solid #ede9fe;
      border-radius: 20px;
      padding: 14px;
      box-shadow: 0 4px 15px rgba(109, 40, 217, 0.05);
      position: sticky;
      top: 20px;
    }
    .settings-nav-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 11px 14px;
      border-radius: 12px;
      font-size: 13.5px;
      font-weight: 700;
      color: #4b5563;
      text-decoration: none;
      margin-bottom: 4px;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .settings-nav-item:hover, .settings-nav-item.active {
      background: #f5f3ff;
      color: #7c3aed;
    }
    .settings-section {
      background: #ffffff;
      border: 1.5px solid #ede9fe;
      border-radius: 24px;
      padding: 28px;
      margin-bottom: 24px;
      box-shadow: 0 10px 30px rgba(109, 40, 217, 0.06);
    }
    .settings-section h3 {
      font-size: 18px;
      font-weight: 800;
      color: #2e1065;
      margin-bottom: 6px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .settings-section p.sec-desc {
      font-size: 13px;
      color: #6b7280;
      margin-bottom: 20px;
    }
    .form-row {
      margin-bottom: 18px;
    }
    .form-row label {
      display: block;
      font-size: 13px;
      font-weight: 700;
      color: #374151;
      margin-bottom: 6px;
    }
    .form-row input[type="text"],
    .form-row input[type="email"],
    .form-row select {
      width: 100%;
      padding: 12px 14px;
      border: 1.5px solid #ddd6fe;
      border-radius: 12px;
      font-size: 13.5px;
      outline: none;
      background: #faf5ff;
      color: #1e1b4b;
      font-family: inherit;
    }
    .form-row input:focus, .form-row select:focus {
      border-color: #8b5cf6;
      background: #ffffff;
      box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
    }
    .toggle-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 14px 0;
      border-bottom: 1px solid #f3e8ff;
    }
    .toggle-row:last-child { border-bottom: none; }
    .toggle-meta h4 {
      font-size: 14px;
      font-weight: 700;
      color: #2e1065;
    }
    .toggle-meta p {
      font-size: 12px;
      color: #6b7280;
      margin-top: 2px;
    }
    .toggle-switch {
      position: relative;
      width: 48px;
      height: 26px;
    }
    .toggle-switch input { opacity: 0; width: 0; height: 0; }
    .toggle-slider {
      position: absolute;
      inset: 0;
      background: #cbd5e1;
      border-radius: 999px;
      cursor: pointer;
      transition: 0.3s;
    }
    .toggle-slider::before {
      content: "";
      position: absolute;
      height: 20px;
      width: 20px;
      left: 3px;
      bottom: 3px;
      background: #ffffff;
      border-radius: 50%;
      transition: 0.3s;
    }
    .toggle-switch input:checked + .toggle-slider {
      background: #8b5cf6;
    }
    .toggle-switch input:checked + .toggle-slider::before {
      transform: translateX(22px);
    }

    @media (max-width: 860px) {
      .settings-layout { grid-template-columns: 1fr; }
      .settings-nav { display: none; }
    }
  </style>
    <link rel="stylesheet" href="assets/sidebar-mobile.css?v=<?= filemtime(__DIR__ . '/assets/sidebar-mobile.css') ?>" />
    <link rel="stylesheet" href="assets/mika-unified-theme.css?v=<?= filemtime(__DIR__ . '/assets/mika-unified-theme.css') ?>" />
    <link rel="stylesheet" href="assets/serene-academic-focus.css?v=<?= filemtime(__DIR__ . '/assets/serene-academic-focus.css') ?>">
    <link rel="stylesheet" href="assets/taste-theme.css?v=<?= filemtime(__DIR__ . '/assets/taste-theme.css') ?>">
<link rel="stylesheet" href="assets/elegan.css?v=<?= filemtime(__DIR__ . '/assets/elegan.css') ?>">
    <link rel="stylesheet" href="assets/font-system.css?v=<?= filemtime(__DIR__ . "/assets/font-system.css") ?>">
</head>

<body data-page="pengaturan">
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
  <a href="pomodoro.php" class="menu-item">
    <span class="menu-icon" aria-hidden="true">◷</span>
    <span class="menu-label">Sesi Fokus</span>
  </a>
  <a href="catatan.php" class="menu-item">
    <span class="menu-icon" aria-hidden="true">≡</span>
    <span class="menu-label">Catatan & Refleksi</span>
  </a>
  <a href="pengaturan.php" class="menu-item active" aria-current="page">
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
          <h1>Pengaturan & Personalisasi</h1>
          <p>Kustomisasi profil, tema ungu Mika, preferensi suara hands-free, dan notifikasi belajarmu.</p>
        </div>
        <div>
          <button class="primary-button" onclick="saveAllSettings()">
            <span>Simpan Perubahan</span>
          </button>
        </div>
      </header>

      <div class="settings-layout">
        <!-- SETTINGS NAV -->
        <nav class="settings-nav">
          <a href="#sec-profile" class="settings-nav-item active">Profil Pengguna</a>
          <a href="#sec-theme" class="settings-nav-item">Tema & Warna</a>
          <a href="#sec-mika" class="settings-nav-item">Karakter Mika</a>
          <a href="#sec-voice" class="settings-nav-item">Suara & Mic</a>
          <a href="#sec-study" class="settings-nav-item">Preferensi Belajar</a>
          <a href="#sec-notif" class="settings-nav-item">Notifikasi & Reminder</a>
          <a href="#sec-account" class="settings-nav-item">Akun & Data</a>
        </nav>

        <!-- SECTIONS CONTENT -->
        <div>
          <!-- 1. PROFIL PENGGUNA -->
          <section class="settings-section" id="sec-profile">
            <h3>Profil Pengguna</h3>
            <p class="sec-desc">Atur identitas yang akan disapa oleh Mika saat kamu belajar.</p>
            <div class="form-row">
              <label for="profile-name">Nama Panggilan</label>
              <input id="profile-name" type="text" placeholder="Nama kamu" value="<?= $username ?>">
            </div>
            <div class="form-row">
              <label for="profile-email">Email Akun</label>
              <input id="profile-email" type="email" placeholder="email@contoh.com" value="<?= $email ?>">
            </div>
            <div class="form-row">
              <label for="profile-bio">Target Belajar (Bio)</label>
              <input id="profile-bio" type="text" placeholder="Contoh: Menguasai Web Development & lulus tepat waktu">
            </div>
          </section>

          <!-- 2. PENGATURAN TEMA -->
          <section class="settings-section" id="sec-theme">
            <h3>Pengaturan Tema</h3>
            <p class="sec-desc">Pilih gaya visual dashboard agar senada dengan warna rambut dan background Mika.</p>
            <div class="form-row">
              <label for="setting-theme">Palet Tema</label>
              <select id="setting-theme" onchange="changeTheme(this.value)">
                <option value="purple-mika" selected>Default (Tema Standar)</option>
                <option value="deep-violet">🔮 Deep Royal Violet</option>
                <option value="sakura-pink">🌸 Sakura Anime Pink</option>
                <option value="soft-lilac">🪻 Soft Lilac & Lavender</option>
              </select>
            </div>
          </section>

          <!-- 3. PENGATURAN KARAKTER MIKA -->
          <section class="settings-section" id="sec-mika">
            <h3>Pengaturan Karakter Mika</h3>
            <p class="sec-desc">Atur penampilan dan tingkah laku maskot Live2D Mika di aplikasi.</p>
            <div class="toggle-row">
              <div class="toggle-meta">
                <h4>Tampilkan Floating Widget Mika</h4>
                <p>Tampilkan maskot Mika di pojok kanan bawah setiap halaman.</p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" id="toggleMikaWidget" checked>
                <span class="toggle-slider"></span>
              </label>
            </div>
            <div class="toggle-row">
              <div class="toggle-meta">
                <h4>Animasi Bernapas & Gerak Mata Alami</h4>
                <p>Aktifkan fisika Cubism dan idle breath yang halus untuk Mika.</p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" id="toggleMikaBreath" checked>
                <span class="toggle-slider"></span>
              </label>
            </div>
            <div class="form-row" style="margin-top:14px">
              <label for="mika-default-mood">Mood Awal Mika</label>
              <select id="mika-default-mood">
                <option value="happy" selected>😊 Ceria & Ramah (Happy)</option>
                <option value="neutral">🙂 Normal & Tenang (Neutral)</option>
                <option value="shy">😳 Malu-malu (Shy)</option>
              </select>
            </div>
          </section>

          <!-- 4. PENGATURAN SUARA & MIC MIKA -->
          <section class="settings-section" id="sec-voice">
            <h3>Pengaturan Suara & Mikrofon Mika</h3>
            <p class="sec-desc">Mode mikrofon sekali tekan (hands-free) dan konfigurasi audio Mika.</p>
            <div class="toggle-row">
              <div class="toggle-meta">
                <h4>Mode Mic: Sekali Tekan (Hands-Free)</h4>
                <p>Cukup tekan tombol mic 🎙 sekali untuk berbicara tanpa perlu ditahan terus-menerus.</p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" id="toggleHandsFreeMic" checked>
                <span class="toggle-slider"></span>
              </label>
            </div>
            <div class="form-row" style="margin-top:14px">
              <label for="mika-voice-preset">Preset Suara AI</label>
              <select id="mika-voice-preset">
                <option value="Leda" selected>Leda (Soft-anime, feminin, manis & hangat)</option>
                <option value="Puck">Puck (Ceria & energik)</option>
                <option value="Kore">Kore (Tenang & lembut)</option>
              </select>
            </div>
          </section>

          <!-- 5. PREFERENSI BELAJAR & POMODORO -->
          <section class="settings-section" id="sec-study">
            <h3>Preferensi Belajar & Pomodoro</h3>
            <p class="sec-desc">Kustomisasi ritme durasi fokus dan target mingguanmu.</p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
              <div class="form-row">
                <label for="pomo-focus-min">Durasi Sesi Fokus (Menit)</label>
                <input type="number" id="pomo-focus-min" value="25" min="5" max="90" style="width:100%;padding:12px;border-radius:14px">
              </div>
              <div class="form-row">
                <label for="pomo-break-min">Durasi Istirahat Singkat (Menit)</label>
                <input type="number" id="pomo-break-min" value="5" min="1" max="30" style="width:100%;padding:12px;border-radius:14px">
              </div>
            </div>
            <div class="form-row">
              <label for="target-hours-week">Target Belajar Mingguan (Jam)</label>
              <input type="number" id="target-hours-week" value="12" min="1" max="60" style="width:100%;padding:12px;border-radius:14px">
            </div>
          </section>

          <!-- 6. SMART REMINDER & NOTIFICATION -->
          <section class="settings-section" id="sec-notif">
            <h3>Smart Reminder & Notifikasi</h3>
            <p class="sec-desc">Pengingat pintar agar tidak melewatkan deadline dan waktu istirahat.</p>
            <div class="toggle-row">
              <div class="toggle-meta">
                <h4>Browser Push Notification</h4>
                <p>Kirim notifikasi desktop browser ketika ada jadwal atau deadline mendekat.</p>
              </div>
              <button class="primary-button" type="button" onclick="requestBrowserNotification()" style="padding:7px 16px;font-size:12px">
                Aktifkan Izin Notifikasi
              </button>
            </div>
            <div class="toggle-row">
              <div class="toggle-meta">
                <h4>Pengingat Deadline Tugas</h4>
                <p>Beri peringatan jika deadline tugas tersisa kurang dari 24 jam.</p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" id="toggleDeadlineReminder" checked>
                <span class="toggle-slider"></span>
              </label>
            </div>
            <div class="toggle-row">
              <div class="toggle-meta">
                <h4>Pengingat Jadwal Belajar (15 Menit Sebelum)</h4>
                <p>Notifikasi sebelum kelas atau jadwal belajar dimulai.</p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" id="toggleScheduleReminder" checked>
                <span class="toggle-slider"></span>
              </label>
            </div>
            <div class="toggle-row">
              <div class="toggle-meta">
                <h4>Pengingat Istirahat (Break Reminder)</h4>
                <p>Ingatkan untuk istirahat mata setelah 25 menit belajar.</p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" id="toggleBreakReminder" checked>
                <span class="toggle-slider"></span>
              </label>
            </div>
          </section>

          <!-- 7. PENGATURAN AKUN & DATA -->
          <section class="settings-section" id="sec-account">
            <h3>Pengaturan Akun & Data</h3>
            <p class="sec-desc">Kelola penyimpanan data dan keamanan akunmu.</p>
            <div style="display:flex;gap:12px;flex-wrap:wrap">
              <button class="btn-primary" type="button" onclick="exportDataBackup()" style="padding:10px 18px;border-radius:12px;font-size:13px">
                📥 Backup / Export Data
              </button>
              <button type="button" onclick="resetPlannerData()" style="padding:10px 18px;border:1.5px solid #fca5a5;border-radius:12px;background:#fff1f2;color:#dc2626;font-weight:700;font-size:13px;cursor:pointer">
                ⚠️ Reset Data Planner
              </button>
            </div>
          </section>
        </div>
      </div>
    </main>
  </div>

  <script src="script.js"></script>
  <script>
    function saveAllSettings() {
      const name = document.getElementById("profile-name")?.value.trim();
      const email = document.getElementById("profile-email")?.value.trim();
      const bio = document.getElementById("profile-bio")?.value.trim();

      if (typeof saveProfile === "function") {
        saveProfile({ name: name || "Teman", email: email || "", bio: bio || "" });
      }

      const settings = {
        theme: document.getElementById("setting-theme")?.value,
        mikaWidget: document.getElementById("toggleMikaWidget")?.checked,
        mikaBreath: document.getElementById("toggleMikaBreath")?.checked,
        mikaMood: document.getElementById("mika-default-mood")?.value,
        handsFreeMic: document.getElementById("toggleHandsFreeMic")?.checked,
        voicePreset: document.getElementById("mika-voice-preset")?.value,
        pomoFocus: document.getElementById("pomo-focus-min")?.value,
        pomoBreak: document.getElementById("pomo-break-min")?.value,
        targetHours: document.getElementById("target-hours-week")?.value,
        deadlineReminder: document.getElementById("toggleDeadlineReminder")?.checked,
        scheduleReminder: document.getElementById("toggleScheduleReminder")?.checked,
        breakReminder: document.getElementById("toggleBreakReminder")?.checked
      };

      localStorage.setItem("sp_extended_settings", JSON.stringify(settings));
      localStorage.setItem("sp_pomodoro_settings", JSON.stringify({
        focus: parseInt(settings.pomoFocus, 10) || 25,
        break: parseInt(settings.pomoBreak, 10) || 5,
        targetHours: parseInt(settings.targetHours, 10) || 12
      }));

      if (settings.theme) {
        document.body.dataset.theme = settings.theme;
        localStorage.setItem("sp_theme", settings.theme);
      }

      alert("Semua pengaturan berhasil disimpan.");
    }

    document.addEventListener("DOMContentLoaded", () => {
      // Load saved extended settings
      try {
        const raw = localStorage.getItem("sp_extended_settings");
        if (raw) {
          const s = JSON.parse(raw);
          if (s.theme && document.getElementById("setting-theme")) document.getElementById("setting-theme").value = s.theme;
          if (s.mikaWidget !== undefined && document.getElementById("toggleMikaWidget")) document.getElementById("toggleMikaWidget").checked = s.mikaWidget;
          if (s.mikaBreath !== undefined && document.getElementById("toggleMikaBreath")) document.getElementById("toggleMikaBreath").checked = s.mikaBreath;
          if (s.mikaMood && document.getElementById("mika-default-mood")) document.getElementById("mika-default-mood").value = s.mikaMood;
          if (s.handsFreeMic !== undefined && document.getElementById("toggleHandsFreeMic")) document.getElementById("toggleHandsFreeMic").checked = s.handsFreeMic;
          if (s.voicePreset && document.getElementById("mika-voice-preset")) document.getElementById("mika-voice-preset").value = s.voicePreset;
          if (s.pomoFocus && document.getElementById("pomo-focus-min")) document.getElementById("pomo-focus-min").value = s.pomoFocus;
          if (s.pomoBreak && document.getElementById("pomo-break-min")) document.getElementById("pomo-break-min").value = s.pomoBreak;
          if (s.targetHours && document.getElementById("target-hours-week")) document.getElementById("target-hours-week").value = s.targetHours;
          if (s.deadlineReminder !== undefined && document.getElementById("toggleDeadlineReminder")) document.getElementById("toggleDeadlineReminder").checked = s.deadlineReminder;
          if (s.scheduleReminder !== undefined && document.getElementById("toggleScheduleReminder")) document.getElementById("toggleScheduleReminder").checked = s.scheduleReminder;
          if (s.breakReminder !== undefined && document.getElementById("toggleBreakReminder")) document.getElementById("toggleBreakReminder").checked = s.breakReminder;
        }

        const prof = typeof getProfile === "function" ? getProfile() : null;
        if (prof && prof.bio && document.getElementById("profile-bio")) {
          document.getElementById("profile-bio").value = prof.bio;
        }
      } catch (e) {
        console.warn("Could not load extended settings", e);
      }
    });

    function requestBrowserNotification() {
      if (!("Notification" in window)) {
        alert("Browser kamu tidak mendukung notifikasi desktop.");
        return;
      }
      Notification.requestPermission().then(permission => {
        if (permission === "granted") {
          new Notification("Study Planner with Mika", {
            body: "Notifikasi berhasil diaktifkan! Mika siap mengingatkan tugasmu.",
            icon: "assets/study-planner-logo.png"
          });
          alert("Izin notifikasi berhasil diberikan!");
        } else {
          alert("Izin notifikasi ditolak oleh browser.");
        }
      });
    }

    function changeTheme(themeVal) {
      document.body.dataset.theme = themeVal;
      localStorage.setItem("sp_theme", themeVal);
      alert("Tema berhasil diubah!");
    }

    function exportDataBackup() {
      const data = {
        tasks: typeof getTasks === "function" ? getTasks() : [],
        jadwal: typeof getJadwal === "function" ? getJadwal() : [],
        profile: typeof getProfile === "function" ? getProfile() : {},
        xp: typeof getXP === "function" ? getXP() : 0
      };
      const blob = new Blob([JSON.stringify(data, null, 2)], { type: "application/json" });
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = "study_planner_backup.json";
      a.click();
    }

    function resetPlannerData() {
      if (confirm("Apakah kamu yakin ingin mereset seluruh data tugas dan jadwal?")) {
        localStorage.clear();
        alert("Data telah direset.");
        window.location.reload();
      }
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
