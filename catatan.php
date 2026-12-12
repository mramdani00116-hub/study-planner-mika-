<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$username = htmlspecialchars((string) ($_SESSION['username'] ?? 'Siswa Mika'), ENT_QUOTES, 'UTF-8');
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Study Planner — Catatan & Refleksi Belajar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
  <link rel="stylesheet" href="assets/mascot/mascot.css?v=<?= filemtime(__DIR__ . '/assets/mascot/mascot.css') ?>">
  <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">
  <link rel="stylesheet" href="assets/sidebar-mobile.css?v=<?= filemtime(__DIR__ . '/assets/sidebar-mobile.css') ?>">
  <link rel="stylesheet" href="assets/mika-unified-theme.css?v=<?= filemtime(__DIR__ . '/assets/mika-unified-theme.css') ?>">
  <link rel="stylesheet" href="assets/serene-academic-focus.css?v=<?= filemtime(__DIR__ . '/assets/serene-academic-focus.css') ?>">
  <link rel="stylesheet" href="assets/taste-theme.css?v=<?= filemtime(__DIR__ . '/assets/taste-theme.css') ?>">
  <link rel="stylesheet" href="assets/elegan.css?v=<?= filemtime(__DIR__ . '/assets/elegan.css') ?>">
  <link rel="stylesheet" href="assets/font-system.css?v=<?= filemtime(__DIR__ . '/assets/font-system.css') ?>">
  <link rel="stylesheet" href="assets/catatan-left-align.css?v=<?= filemtime(__DIR__ . '/assets/catatan-left-align.css') ?>">
  <style>
    body[data-page="catatan"] .journal-card-actions {
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      margin-top: 16px;
      padding-top: 12px;
      border-top: 1px solid #eeeaf7;
    }
    body[data-page="catatan"] .journal-action-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border: 1px solid #e7e1f2;
      border-radius: 10px;
      padding: 7px 11px;
      background: #fff;
      color: #5b4a85;
      font: 600 12px Inter, sans-serif;
      cursor: pointer;
      transition: .18s ease;
    }
    body[data-page="catatan"] .journal-action-btn:hover {
      background: #f5f1ff;
      border-color: #cfc2ef;
    }
    body[data-page="catatan"] .journal-action-btn.delete { color: #b42335; }
    body[data-page="catatan"] .journal-action-btn.delete:hover {
      background: #fff1f2;
      border-color: #fecdd3;
    }
    body[data-page="catatan"] .journal-empty-state,
    body[data-page="catatan"] .journal-loading-state {
      padding: 36px 24px;
      text-align: center;
      color: #777486;
      background: rgba(255,255,255,.85);
      border: 1px dashed #dcd5eb;
      border-radius: 18px;
      margin-bottom: 18px;
    }
    body[data-page="catatan"] .journal-empty-state i { font-size: 34px; color: #8b75c7; }
    body[data-page="catatan"] .journal-empty-state h3 { margin: 8px 0 5px; color: #28233c; }
    body[data-page="catatan"] .journal-empty-state p { font-size: 13px; }
    body[data-page="catatan"] .journal-entry-card h3 { overflow-wrap: anywhere; }
    body[data-page="catatan"] .journal-entry-card .journal-body-text,
    body[data-page="catatan"] .journal-entry-card .journal-takeaway-box { overflow-wrap: anywhere; white-space: pre-wrap; }
    body[data-page="catatan"] #addJournalModal .modal-box {
      max-height: min(90vh, 760px);
      overflow-y: auto;
    }
    body[data-page="catatan"] #addJournalModal .form-input { box-sizing: border-box; }
    body[data-page="catatan"] #journalContent { resize: vertical; min-height: 110px; }
    body[data-page="catatan"] .journal-save-btn[disabled] { opacity: .65; cursor: wait; }
    @media (max-width: 600px) {
      body[data-page="catatan"] .journal-card-actions { justify-content: flex-start; }
      body[data-page="catatan"] .journal-action-btn { flex: 1; justify-content: center; }
    }
  </style>
</head>

<body data-page="catatan">
  <div class="app">
    <aside class="sidebar" id="studyPlannerSidebar">
      <div class="logo">
        <img src="assets/study-planner-logo.png" alt="Logo Study Planner" class="site-logo" width="36" height="36">
        <div class="logo-text-group">
          <span class="logo-text">Study Planner</span>
          <span class="logo-badge">with mika ai</span>
        </div>
      </div>

      <nav class="menu" aria-label="Navigasi utama">
        <a href="index.php" class="menu-item"><span class="menu-icon" aria-hidden="true">▦</span><span class="menu-label">Dashboard</span></a>
        <a href="tugas.php" class="menu-item"><span class="menu-icon" aria-hidden="true">✓</span><span class="menu-label">Daftar Tugas</span></a>
        <a href="jadwal.php" class="menu-item"><span class="menu-icon" aria-hidden="true">▣</span><span class="menu-label">Jadwal Belajar</span></a>
        <a href="pomodoro.php" class="menu-item"><span class="menu-icon" aria-hidden="true">◷</span><span class="menu-label">Sesi Fokus</span></a>
        <a href="catatan.php" class="menu-item active" aria-current="page"><span class="menu-icon" aria-hidden="true">≡</span><span class="menu-label">Catatan & Refleksi</span></a>
        <a href="pengaturan.php" class="menu-item"><span class="menu-icon" aria-hidden="true">⚙</span><span class="menu-label">Pengaturan</span></a>
        <a href="logout.php" class="menu-item menu-logout"><span class="menu-icon" aria-hidden="true">↪</span><span class="menu-label">Keluar</span></a>
      </nav>
    </aside>
    <button type="button" class="sidebar-overlay" data-sidebar-overlay aria-label="Tutup menu navigasi" tabindex="-1"></button>

    <main class="main-content">
      <header class="topbar">
        <button type="button" class="mobile-menu-toggle" data-sidebar-toggle aria-label="Buka menu navigasi" aria-controls="studyPlannerSidebar" aria-expanded="false">
          <span></span><span></span><span></span>
        </button>
        <div>
          <span class="page-meta-badge"><i class="bx bx-edit"></i> Digital Academic Journal</span>
          <h1 style="font-size:24px;font-weight:700;color:var(--cb-text)">Catatan Refleksi Belajar</h1>
          <p style="font-size:13px;color:#6b7280;margin-top:2px">Ruang hening untuk mengevaluasi pemahaman harian, kondisi mental belajar, serta wawasan penting.</p>
        </div>
        <div class="topbar-right">
          <button type="button" class="primary-button" id="openAddJournalButton"><span>+ Tulis Refleksi Baru</span></button>
        </div>
      </header>

      <section class="stats" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr))" aria-label="Statistik refleksi">
        <div class="stat-card">
          <span class="stat-icon purple">≡</span>
          <div><p>Mood Belajar Pekan Ini</p><h3 id="statMood">Memuat...</h3></div>
        </div>
        <div class="stat-card">
          <span class="stat-icon green">📅</span>
          <div><p>Konsistensi Refleksi</p><h3 id="statStreak">Memuat...</h3></div>
        </div>
        <div class="stat-card">
          <span class="stat-icon blue">📖</span>
          <div><p>Total Entri Jurnal</p><h3 id="statTotalJournal">Memuat...</h3></div>
        </div>
      </section>

      <div id="journalContainer" aria-live="polite">
        <div class="journal-loading-state">Memuat catatan refleksi...</div>
      </div>
    </main>
  </div>

  <div class="modal-overlay" id="addJournalModal" aria-hidden="true">
    <form class="modal-box" id="journalForm" novalidate>
      <div class="modal-header">
        <h2 class="modal-title" id="journalModalTitle">Tulis Refleksi Belajar Baru</h2>
        <button type="button" class="modal-close" id="closeJournalModal" aria-label="Tutup">&times;</button>
      </div>
      <input type="hidden" id="journalId" value="">
      <div class="form-group">
        <label class="form-label" for="journalTitle">Judul Refleksi / Bahasan</label>
        <input type="text" class="form-input" id="journalTitle" maxlength="180" placeholder="Contoh: Evaluasi Sesi Pemrograman Web & Pomodoro" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="journalMood">Mood & Kondisi Mental Belajar</label>
        <select class="form-select" id="journalMood" required>
          <option value="😊 Tenang & Fokus">😊 Tenang & Fokus (Optimal)</option>
          <option value="🔥 Berenergi Tinggi">🔥 Berenergi Tinggi (Deep Flow)</option>
          <option value="🤔 Sedikit Lelah">🤔 Sedikit Lelah tapi Produktif</option>
          <option value="💡 Penuh Wawasan">💡 Penuh Wawasan Baru</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" for="journalSessionLabel">Sesi Belajar</label>
        <input type="text" class="form-input" id="journalSessionLabel" maxlength="120" placeholder="Contoh: Sesi Pomodoro ke-3 (opsional)">
      </div>
      <div class="form-group">
        <label class="form-label" for="journalContent">Isi Refleksi</label>
        <textarea class="form-input" id="journalContent" rows="4" placeholder="Apa yang kamu pelajari hari ini? Apa hambatan yang kamu hadapi dan bagaimana kamu mengatasinya?" required></textarea>
      </div>
      <div class="form-group">
        <label class="form-label" for="journalTakeaway">Pelajaran Utama (Key Takeaway)</label>
        <input type="text" class="form-input" id="journalTakeaway" maxlength="1000" placeholder="Satu kalimat inti yang ingin selalu kamu ingat...">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" id="cancelJournalButton">Batal</button>
        <button type="submit" class="btn btn-primary journal-save-btn" id="saveJournalButton">Simpan Refleksi</button>
      </div>
    </form>
  </div>

  <script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>"></script>
  <script>
    (() => {
      'use strict';

      const API_URL = 'api/study-reflections.php';
      const CSRF_TOKEN = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES) ?>;
      const container = document.getElementById('journalContainer');
      const modal = document.getElementById('addJournalModal');
      const form = document.getElementById('journalForm');
      const saveButton = document.getElementById('saveJournalButton');
      let entries = [];

      function notify(message) {
        if (typeof window.showToast === 'function') {
          window.showToast(message);
          return;
        }
        window.alert(message);
      }

      async function apiRequest(method = 'GET', payload = null) {
        const options = {
          method,
          headers: { 'Accept': 'application/json' },
          cache: 'no-store'
        };
        if (payload !== null) {
          options.headers['Content-Type'] = 'application/json';
          options.headers['X-CSRF-Token'] = CSRF_TOKEN;
          options.body = JSON.stringify(payload);
        }
        const response = await fetch(API_URL, options);
        let result;
        try {
          result = await response.json();
        } catch (error) {
          throw new Error('Server mengirim respons yang tidak dapat dibaca. Periksa konfigurasi PHP.');
        }
        if (!response.ok || !result.ok) {
          throw new Error(result.message || 'Permintaan gagal diproses.');
        }
        return result;
      }

      function createElement(tag, className, text) {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined && text !== null) element.textContent = String(text);
        return element;
      }

      function dateKey(date) {
        return new Intl.DateTimeFormat('en-CA', {
          timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit'
        }).format(date);
      }

      function formatEntryDate(value) {
        if (!value) return 'Waktu tidak tersedia';
        const date = new Date(String(value).replace(' ', 'T') + '+07:00');
        if (Number.isNaN(date.getTime())) return String(value);
        const today = new Date();
        const yesterday = new Date(today.getTime() - 24 * 60 * 60 * 1000);
        const time = new Intl.DateTimeFormat('id-ID', {
          timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hour12: false
        }).format(date);
        if (dateKey(date) === dateKey(today)) return `Hari ini, ${time}`;
        if (dateKey(date) === dateKey(yesterday)) return `Kemarin, ${time}`;
        const day = new Intl.DateTimeFormat('id-ID', {
          timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', year: 'numeric'
        }).format(date);
        return `${day}, ${time}`;
      }

      function renderStats(stats) {
        document.getElementById('statMood').textContent = stats.mood || 'Belum ada refleksi';
        document.getElementById('statStreak').textContent = Number(stats.streak) > 0
          ? `${Number(stats.streak)} Hari Beruntun`
          : 'Belum ada streak';
        document.getElementById('statTotalJournal').textContent = `${Number(stats.total) || 0} Catatan`;
      }

      function renderEntries(data) {
        container.replaceChildren();
        if (!data.length) {
          const empty = createElement('section', 'journal-empty-state');
          empty.appendChild(createElement('i', 'bx bx-notepad'));
          empty.appendChild(createElement('h3', '', 'Belum ada catatan refleksi'));
          empty.appendChild(createElement('p', '', 'Mulai tulis refleksi pertamamu untuk merekam proses dan perkembangan belajar.'));
          const addButton = createElement('button', 'btn btn-primary', 'Tulis Refleksi Pertama');
          addButton.type = 'button';
          addButton.addEventListener('click', openAddJournalModal);
          empty.appendChild(addButton);
          container.appendChild(empty);
          return;
        }

        data.forEach((entry) => {
          const card = createElement('article', 'journal-entry-card');
          card.dataset.id = String(entry.id);

          const metaRow = createElement('div', 'journal-meta-row');
          const metaLeft = createElement('div');
          metaLeft.style.cssText = 'display:flex;align-items:center;gap:8px;flex-wrap:wrap';

          const dateChip = createElement('span', 'chip chip-subject');
          const calendarIcon = createElement('i', 'bx bx-calendar');
          dateChip.appendChild(calendarIcon);
          dateChip.appendChild(document.createTextNode(' ' + formatEntryDate(entry.created_at)));

          const moodChip = createElement('span', 'chip ' + (String(entry.mood).startsWith('🔥') ? 'chip-priority-medium' : 'chip-priority-low'), entry.mood);
          metaLeft.append(dateChip, moodChip);
          const session = createElement('span', '', entry.session_label || 'Refleksi Harian');
          session.style.cssText = 'font-size:12px;color:var(--cb-primary-ink);font-weight:700';
          metaRow.append(metaLeft, session);

          const title = createElement('h3', '', entry.title);
          title.style.cssText = 'font-size:18px;font-weight:700;color:var(--cb-text)';
          const content = createElement('p', 'journal-body-text', entry.content);
          card.append(metaRow, title, content);

          if (entry.takeaway) {
            const takeaway = createElement('div', 'journal-takeaway-box');
            const strong = createElement('strong', '', 'Pelajaran Utama: ');
            takeaway.append(strong, document.createTextNode(entry.takeaway));
            card.appendChild(takeaway);
          }

          const actions = createElement('div', 'journal-card-actions');
          const editButton = createElement('button', 'journal-action-btn');
          editButton.type = 'button';
          editButton.dataset.action = 'edit';
          editButton.dataset.id = String(entry.id);
          editButton.append(createElement('i', 'bx bx-edit'), document.createTextNode(' Edit'));

          const deleteButton = createElement('button', 'journal-action-btn delete');
          deleteButton.type = 'button';
          deleteButton.dataset.action = 'delete';
          deleteButton.dataset.id = String(entry.id);
          deleteButton.append(createElement('i', 'bx bx-trash'), document.createTextNode(' Hapus'));
          actions.append(editButton, deleteButton);
          card.appendChild(actions);
          container.appendChild(card);
        });
      }

      async function loadJournals() {
        container.replaceChildren(createElement('div', 'journal-loading-state', 'Memuat catatan refleksi...'));
        try {
          const result = await apiRequest('GET');
          entries = Array.isArray(result.entries) ? result.entries : [];
          renderStats(result.stats || { total: entries.length, mood: 'Belum ada refleksi', streak: 0 });
          renderEntries(entries);
        } catch (error) {
          container.replaceChildren();
          const errorBox = createElement('div', 'journal-empty-state');
          errorBox.appendChild(createElement('i', 'bx bx-error-circle'));
          errorBox.appendChild(createElement('h3', '', 'Catatan belum dapat dimuat'));
          errorBox.appendChild(createElement('p', '', error.message));
          const retry = createElement('button', 'btn btn-primary', 'Coba Lagi');
          retry.type = 'button';
          retry.addEventListener('click', loadJournals);
          errorBox.appendChild(retry);
          container.appendChild(errorBox);
          document.getElementById('statMood').textContent = '—';
          document.getElementById('statStreak').textContent = '—';
          document.getElementById('statTotalJournal').textContent = '—';
        }
      }

      function resetJournalForm() {
        form.reset();
        document.getElementById('journalId').value = '';
        document.getElementById('journalSessionLabel').value = '';
        document.getElementById('journalModalTitle').textContent = 'Tulis Refleksi Belajar Baru';
        saveButton.textContent = 'Simpan Refleksi';
      }

      function openAddJournalModal() {
        resetJournalForm();
        modal.classList.add('active');
        modal.setAttribute('aria-hidden', 'false');
        document.getElementById('journalTitle').focus();
      }

      function closeAddJournalModal() {
        modal.classList.remove('active');
        modal.setAttribute('aria-hidden', 'true');
      }

      function openEditJournalModal(entry) {
        document.getElementById('journalId').value = String(entry.id);
        document.getElementById('journalTitle').value = entry.title || '';
        document.getElementById('journalMood').value = entry.mood || '😊 Tenang & Fokus';
        document.getElementById('journalSessionLabel').value = entry.session_label || '';
        document.getElementById('journalContent').value = entry.content || '';
        document.getElementById('journalTakeaway').value = entry.takeaway || '';
        document.getElementById('journalModalTitle').textContent = 'Edit Refleksi Belajar';
        saveButton.textContent = 'Simpan Perubahan';
        modal.classList.add('active');
        modal.setAttribute('aria-hidden', 'false');
        document.getElementById('journalTitle').focus();
      }

      async function saveJournal(event) {
        event.preventDefault();
        const id = Number(document.getElementById('journalId').value || 0);
        const payload = {
          title: document.getElementById('journalTitle').value.trim(),
          mood: document.getElementById('journalMood').value,
          session_label: document.getElementById('journalSessionLabel').value.trim(),
          content: document.getElementById('journalContent').value.trim(),
          takeaway: document.getElementById('journalTakeaway').value.trim()
        };
        if (!payload.title || !payload.content) {
          notify('Judul dan isi refleksi wajib diisi.');
          return;
        }
        if (id > 0) payload.id = id;

        saveButton.disabled = true;
        saveButton.textContent = 'Menyimpan...';
        try {
          const result = await apiRequest(id > 0 ? 'PUT' : 'POST', payload);
          closeAddJournalModal();
          resetJournalForm();
          notify(result.message || 'Refleksi berhasil disimpan.');
          await loadJournals();
        } catch (error) {
          notify(error.message);
        } finally {
          saveButton.disabled = false;
          if (modal.classList.contains('active')) {
            saveButton.textContent = document.getElementById('journalId').value ? 'Simpan Perubahan' : 'Simpan Refleksi';
          }
        }
      }

      async function deleteJournal(id) {
        const entry = entries.find((item) => Number(item.id) === Number(id));
        if (!entry) return;
        if (!window.confirm(`Hapus catatan "${entry.title}"? Tindakan ini tidak dapat dibatalkan.`)) return;
        try {
          const result = await apiRequest('DELETE', { id: Number(id) });
          notify(result.message || 'Refleksi berhasil dihapus.');
          await loadJournals();
        } catch (error) {
          notify(error.message);
        }
      }

      document.getElementById('openAddJournalButton').addEventListener('click', openAddJournalModal);
      document.getElementById('closeJournalModal').addEventListener('click', closeAddJournalModal);
      document.getElementById('cancelJournalButton').addEventListener('click', closeAddJournalModal);
      form.addEventListener('submit', saveJournal);
      modal.addEventListener('click', (event) => {
        if (event.target === modal) closeAddJournalModal();
      });
      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('active')) closeAddJournalModal();
      });
      container.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const id = Number(button.dataset.id);
        if (button.dataset.action === 'edit') {
          const entry = entries.find((item) => Number(item.id) === id);
          if (entry) openEditJournalModal(entry);
        } else if (button.dataset.action === 'delete') {
          deleteJournal(id);
        }
      });

      loadJournals();
    })();
  </script>

  <?php require __DIR__ . '/includes/mascot-widget.php'; ?>
  <script src="assets/mascot/mika-animation-config.js" defer></script>
  <script src="assets/mascot/mascot.js" defer></script>
  <script src="assets/mascot/mika-voice.js?v=<?= filemtime(__DIR__ . '/assets/mascot/mika-voice.js') ?>" defer></script>
  <script src="assets/sidebar-mobile.js?v=<?= filemtime(__DIR__ . '/assets/sidebar-mobile.js') ?>" defer></script>
  <script src="assets/corbel-motion.js?v=<?= filemtime(__DIR__ . '/assets/corbel-motion.js') ?>" defer></script>
</body>
</html>
