/* =========================
   STUDY PLANNER - SCRIPT.JS
   Fitur: localStorage, CRUD tugas,
   CRUD jadwal, filter, pencarian,
   statistik dinamis
========================= */

/* ── DATA STORE ─────────────────────────────── */

const DEFAULT_TASKS = [
  {
    id: 1,
    name: "Membuat Website Study Planner",
    subject: "Pemrograman Web",
    deadline: "2026-10-10",
    status: "pending",
  },
  {
    id: 2,
    name: "Membuat Wireframe",
    subject: "UI/UX",
    deadline: "2026-10-12",
    status: "completed",
  },
  {
    id: 3,
    name: "Database MySQL",
    subject: "Basis Data",
    deadline: "2026-10-15",
    status: "pending",
  },
];

const DEFAULT_JADWAL = [
  {
    id: 101,
    nama: "Pemrograman Mobile",
    hari: "Senin",
    mulai: "08:30",
    selesai: "10:00",
    ruang: "Ruang Lab Komputer",
  },
  {
    id: 102,
    nama: "Desain UI/UX",
    hari: "Selasa",
    mulai: "10:30",
    selesai: "12:00",
    ruang: "Ruang 203",
  },
  {
    id: 103,
    nama: "Jaringan Komputer",
    hari: "Kamis",
    mulai: "13:30",
    selesai: "15:00",
    ruang: "Ruang 204",
  },
  {
    id: 104,
    nama: "Basis Data",
    hari: "Rabu",
    mulai: "13:30",
    selesai: "15:00",
    ruang: "Ruang 201",
  },
];

const DEFAULT_PROFILE = { name: "Teman", email: "" };

/* ── Tugas ── */
function getTasks() {
  const raw = localStorage.getItem("sp_tasks");
  return raw ? JSON.parse(raw) : DEFAULT_TASKS;
}
function saveTasks(tasks) {
  localStorage.setItem("sp_tasks", JSON.stringify(tasks));
}

/* ── Jadwal ── */
function getJadwal() {
  const raw = localStorage.getItem("sp_jadwal");
  return raw ? JSON.parse(raw) : DEFAULT_JADWAL;
}
function saveJadwal_store(list) {
  localStorage.setItem("sp_jadwal", JSON.stringify(list));
}

/* ── Profil ── */
function getProfile() {
  const raw = localStorage.getItem("sp_profile");
  if (raw) {
    try {
      const p = JSON.parse(raw);
      if (p && (p.name || p.email)) return p;
    } catch (_) {}
  }
  const nameEl = document.getElementById("profile-name")?.value ||
                 document.getElementById("welcome-name")?.textContent ||
                 "Teman";
  const emailEl = document.getElementById("profile-email")?.value || "";
  return { name: nameEl, email: emailEl };
}
function saveProfile(profile) {
  localStorage.setItem("sp_profile", JSON.stringify(profile));
}

/* ── UTILITY ─────────────────────────────────── */

const HARI_ORDER = [
  "Senin",
  "Selasa",
  "Rabu",
  "Kamis",
  "Jumat",
  "Sabtu",
  "Minggu",
];

function hariHariIni() {
  const days = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
  return days[new Date().getDay()];
}

function formatDeadline(dateStr) {
  const now = new Date();
  const date = new Date(dateStr);
  now.setHours(0, 0, 0, 0);
  date.setHours(0, 0, 0, 0);
  const diff = Math.round((date - now) / 86400000);
  if (diff < 0) return "Terlambat " + Math.abs(diff) + " hari";
  if (diff === 0) return "Hari ini";
  if (diff === 1) return "Besok";
  return diff + " Hari";
}

function generateId() {
  return Date.now();
}

function escHtml(str) {
  return String(str)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

/* ── DASHBOARD ────────────────────────────────── */

/* ── GAMIFICATION & XP ───────────────────────── */
function getXP() {
  return parseInt(localStorage.getItem("sp_user_xp") || "350", 10);
}
function saveXP(val) {
  localStorage.setItem("sp_user_xp", String(val));
}
function addXP(amount) {
  const current = getXP();
  const next = current + amount;
  saveXP(next);
  showToast(`🎉 +${amount} XP Belajar! Mika bangga padamu! 💜`);
  return next;
}

function toggleTaskDone(id) {
  let tasks = getTasks();
  const task = tasks.find((t) => t.id === Number(id));
  if (task) {
    const isNowDone = task.status !== "completed";
    task.status = isNowDone ? "completed" : "pending";
    saveTasks(tasks);
    if (isNowDone) {
      addXP(50);
    }
    initDashboard();
    if (typeof renderTasks === "function") renderTasks();
  }
}

function initDashboard() {
  const tasks = getTasks();
  const jadwal = getJadwal();
  const profile = getProfile();

  const total = tasks.length;
  const done = tasks.filter((t) => t.status === "completed").length;
  const late = tasks.filter((t) => {
    const d = new Date(t.deadline);
    d.setHours(0, 0, 0, 0);
    return t.status === "pending" && d < new Date().setHours(0, 0, 0, 0);
  }).length;

  const todaySchedule = jadwal.filter((j) => j.hari === hariHariIni());

  const el = (id) => document.getElementById(id);
  if (el("stat-total")) el("stat-total").textContent = total;
  if (el("stat-done")) el("stat-done").textContent = done;
  if (el("stat-late")) el("stat-late").textContent = late;
  if (el("stat-jadwal")) el("stat-jadwal").textContent = todaySchedule.length;

  const greet = document.getElementById("welcome-name");
  if (greet && profile.name && profile.name !== "PUTRA" && profile.name !== "Teman") {
    greet.textContent = profile.name;
  }

  // Donut completion ring calculation
  const pct = total > 0 ? Math.round((done / total) * 100) : 0;
  if (el("taskDonutText")) el("taskDonutText").textContent = pct + "%";
  const donutRing = document.getElementById("taskDonutFill");
  if (donutRing) {
    const circ = 314;
    donutRing.style.strokeDasharray = circ;
    donutRing.style.strokeDashoffset = circ - (pct / 100) * circ;
  }
  if (el("weeklyTargetLabel")) {
    el("weeklyTargetLabel").textContent = `${done}/${Math.max(total, 6)} Tugas Selesai`;
  }
  if (el("weeklyTargetProgressBar")) {
    const weeklyPct = Math.min(100, Math.round((done / Math.max(total, 6)) * 100));
    el("weeklyTargetProgressBar").style.width = `${weeklyPct}%`;
  }

  // Today's Tasks checklist with quick checkboxes
  const todayContainer = document.getElementById("todayTaskList");
  if (todayContainer) {
    todayContainer.innerHTML = "";
    const pendingAndToday = tasks.slice(0, 4);
    if (pendingAndToday.length === 0) {
      todayContainer.innerHTML = '<p style="color:#64748b;font-size:13px;padding:10px 0">Semua tugas hari ini sudah beres! 🌟</p>';
    } else {
      pendingAndToday.forEach((task) => {
        const isDone = task.status === "completed";
        todayContainer.insertAdjacentHTML(
          "beforeend",
          `
          <div class="today-task-row">
            <input type="checkbox" class="today-task-checkbox" ${isDone ? "checked" : ""} onchange="toggleTaskDone(${task.id})">
            <div style="flex:1">
              <h4 style="font-size:13px;font-weight:700;color:${isDone ? "#9ca3af" : "#2e1065"};text-decoration:${isDone ? "line-through" : "none"}">${escHtml(task.name)}</h4>
              <span style="font-size:11px;color:#8b5cf6">${escHtml(task.subject || "Umum")}</span>
            </div>
            <span class="deadline" style="font-size:11px">${formatDeadline(task.deadline)}</span>
          </div>
        `
        );
      });
    }
  }

  /* Tugas terdekat */
  const container = document.getElementById("dashboard-tasks");
  if (container) {
    container.innerHTML = "";
    const pending = tasks
      .filter((t) => t.status === "pending")
      .sort((a, b) => new Date(a.deadline) - new Date(b.deadline))
      .slice(0, 3);

    if (pending.length === 0) {
      container.innerHTML =
        '<p style="color:#64748b;font-size:13px;padding:10px 0">Tidak ada tugas tertunda 🎉</p>';
    } else {
      pending.forEach((task) => {
        container.insertAdjacentHTML(
          "beforeend",
          `
          <div class="task">
            <div class="task-check" onclick="toggleTaskDone(${task.id})" style="cursor:pointer" title="Selesaikan">✓</div>
            <div class="task-info">
              <h4>${escHtml(task.name)}</h4>
              <p>${escHtml(task.subject)}</p>
            </div>
            <span class="deadline">${formatDeadline(task.deadline)}</span>
          </div>
        `,
        );
      });
    }
  }

  /* Jadwal hari ini di dashboard */
  const dashJadwal = document.getElementById("dashboard-jadwal");
  if (dashJadwal) {
    dashJadwal.innerHTML = "";
    if (todaySchedule.length === 0) {
      dashJadwal.innerHTML =
        '<p style="color:#64748b;font-size:13px;padding:10px 0">Tidak ada kelas hari ini ✌️</p>';
    } else {
      todaySchedule
        .sort((a, b) => a.mulai.localeCompare(b.mulai))
        .forEach((j) => {
          dashJadwal.insertAdjacentHTML(
            "beforeend",
            `
            <div class="schedule">
              <span class="time">${escHtml(j.mulai)}</span>
              <div>
                <h4>${escHtml(j.nama)}</h4>
                <p>${escHtml(j.ruang)}</p>
              </div>
            </div>
          `,
          );
        });
    }
  }

  checkSmartReminders();
}

function checkSmartReminders() {
  const tasks = getTasks();
  const now = new Date();
  now.setHours(0, 0, 0, 0);
  const urgent = tasks.filter((t) => {
    if (t.status === "completed") return false;
    const d = new Date(t.deadline);
    d.setHours(0, 0, 0, 0);
    const diff = Math.round((d - now) / 86400000);
    return diff <= 1;
  });

  if (urgent.length > 0 && "Notification" in window && Notification.permission === "granted") {
    new Notification("Study Planner with Mika", {
      body: `Kamu punya ${urgent.length} tugas dengan deadline dekat! Yuk cek sekarang.`,
      icon: "assets/study-planner-logo.png"
    });
  }
}

function showMessage() {
  window.location.href = "tugas.php";
}

/* ── TUGAS ────────────────────────────────────── */

function renderTasks(filter, keyword) {
  const container = document.getElementById("task-list");
  if (!container) return;

  if (filter === undefined) filter = currentFilter();
  if (keyword === undefined) keyword = currentKeyword();

  let tasks = getTasks();

  if (filter === "pending") tasks = tasks.filter((t) => t.status === "pending");
  if (filter === "completed")
    tasks = tasks.filter((t) => t.status === "completed");

  if (keyword && keyword.trim()) {
    const kw = keyword.toLowerCase();
    tasks = tasks.filter(
      (t) =>
        t.name.toLowerCase().includes(kw) ||
        t.subject.toLowerCase().includes(kw),
    );
  }

  container.innerHTML = "";

  if (tasks.length === 0) {
    container.innerHTML =
      '<p style="color:#64748b;padding:20px 0">Tidak ada tugas ditemukan.</p>';
    return;
  }

  tasks.forEach((task) => {
    const isDone = task.status === "completed";
    container.insertAdjacentHTML(
      "beforeend",
      `
      <div class="task-card" data-id="${task.id}">
        <div class="task-check"
             style="${isDone ? "background:#e8f8ef;color:#16a34a;cursor:pointer" : "cursor:pointer"}"
             onclick="toggleTask(${task.id})" title="Tandai selesai/belum">✓</div>
        <div class="task-info">
          <h3 style="${isDone ? "text-decoration:line-through;color:#94a3b8" : ""}">${escHtml(task.name)}</h3>
          <p>${escHtml(task.subject)}</p>
          <small>Deadline: ${task.deadline}</small>
        </div>
        <span class="status ${isDone ? "completed" : "pending"}">${isDone ? "Selesai" : "Belum Selesai"}</span>
        <button class="edit-button" onclick="editTask(${task.id})">Edit</button>
        <button class="edit-button" style="color:#dc2626;border-color:#fecaca"
                onclick="deleteTask(${task.id})">Hapus</button>
      </div>
    `,
    );
  });
}

function openAddTaskModal() {
  addTask();
}
function saveTaskForm() {
  saveTask();
}
function openAddJadwalModal() {
  openJadwalModal();
}
function saveJadwalForm() {
  saveJadwal();
}

function addTask() {
  const modal = document.getElementById("task-modal");
  if (!modal) return;
  const title = document.getElementById("modal-title");
  if (title) title.textContent = "Tambah Tugas Baru";
  const idEl = document.getElementById("task-id-input");
  if (idEl) idEl.value = "";
  const nameEl = document.getElementById("task-name-input");
  if (nameEl) nameEl.value = "";
  const subEl = document.getElementById("task-subject-input");
  if (subEl) subEl.value = "";
  const deadEl = document.getElementById("task-deadline-input");
  if (deadEl) deadEl.value = "";
  const prioEl = document.getElementById("task-priority-input");
  if (prioEl) prioEl.value = "medium";
  const statEl = document.getElementById("task-status-input");
  if (statEl) statEl.value = "pending";
  const checkEl = document.getElementById("task-checklist-input");
  if (checkEl) checkEl.value = "";
  modal.style.display = "flex";
}

function editTask(id) {
  const task = getTasks().find((t) => t.id === Number(id));
  if (!task) return;
  const modal = document.getElementById("task-modal");
  if (!modal) return;
  const title = document.getElementById("modal-title");
  if (title) title.textContent = "Edit Tugas";
  const idEl = document.getElementById("task-id-input");
  if (idEl) idEl.value = task.id;
  const nameEl = document.getElementById("task-name-input");
  if (nameEl) nameEl.value = task.name || "";
  const subEl = document.getElementById("task-subject-input");
  if (subEl) subEl.value = task.subject || "";
  const deadEl = document.getElementById("task-deadline-input");
  if (deadEl) deadEl.value = task.deadline || "";
  const prioEl = document.getElementById("task-priority-input");
  if (prioEl) prioEl.value = task.priority || "medium";
  const statEl = document.getElementById("task-status-input");
  if (statEl) statEl.value = task.status || "pending";
  const checkEl = document.getElementById("task-checklist-input");
  if (checkEl) checkEl.value = Array.isArray(task.checklist) ? task.checklist.join("\n") : (task.checklist || "");
  modal.style.display = "flex";
}

function saveTask() {
  const id = document.getElementById("task-id-input")?.value;
  const name = document.getElementById("task-name-input")?.value.trim();
  const subject = document.getElementById("task-subject-input")?.value.trim();
  const deadline = document.getElementById("task-deadline-input")?.value;
  const status = document.getElementById("task-status-input")?.value || "pending";
  const priority = document.getElementById("task-priority-input")?.value || "medium";
  const checklistRaw = document.getElementById("task-checklist-input")?.value || "";
  const checklist = checklistRaw.split("\n").map(s => s.trim()).filter(Boolean);

  if (!name || !deadline) {
    alert("Harap isi nama tugas dan deadline!");
    return;
  }

  let tasks = getTasks();
  if (id) {
    tasks = tasks.map((t) =>
      t.id === Number(id) ? { ...t, name, subject, deadline, status, priority, checklist } : t,
    );
  } else {
    tasks.push({ id: generateId(), name, subject: subject || "Umum", deadline, status, priority, checklist });
  }
  saveTasks(tasks);
  closeModal();
  renderTasks(currentFilter(), currentKeyword());
  showToast(id ? "Tugas berhasil diperbarui!" : "🎉 Tugas baru ditambahkan!");
}

function toggleTask(id) {
  let isNowDone = false;
  const tasks = getTasks().map((t) => {
    if (t.id === Number(id)) {
      isNowDone = t.status !== "completed";
      return { ...t, status: isNowDone ? "completed" : "pending" };
    }
    return t;
  });
  saveTasks(tasks);
  if (isNowDone) {
    addXP(50);
  }
  renderTasks(currentFilter(), currentKeyword());
}

function deleteTask(id) {
  if (!confirm("Apakah kamu yakin ingin menghapus tugas ini?")) return;
  const tasks = getTasks().filter((t) => t.id !== Number(id));
  saveTasks(tasks);
  renderTasks(currentFilter(), currentKeyword());
  initDashboard();
  showToast("Tugas berhasil dihapus!");
}

function closeModal() {
  const modal = document.getElementById("task-modal");
  if (modal) modal.style.display = "none";
}

function currentFilter() {
  return document.getElementById("filter-status")?.value ?? "all";
}
function currentKeyword() {
  return document.getElementById("searchTask")?.value ?? "";
}
function searchTask() {
  renderTasks(currentFilter(), currentKeyword());
}
function filterTask() {
  renderTasks(currentFilter(), currentKeyword());
}

/* ── JADWAL ───────────────────────────────────── */

let _activeHariFilter = "semua"; // state filter hari aktif

function initJadwal() {
  renderTodayJadwal();
  renderWeeklyJadwal(_activeHariFilter);
}

/* Jadwal hari ini */
function renderTodayJadwal() {
  const today = hariHariIni();
  const jadwal = getJadwal()
    .filter((j) => j.hari === today)
    .sort((a, b) => a.mulai.localeCompare(b.mulai));
  const countEl = document.getElementById("today-count");
  const container = document.getElementById("today-list");
  if (!countEl || !container) return;

  countEl.textContent = jadwal.length;
  container.innerHTML = "";

  if (jadwal.length === 0) {
    container.innerHTML =
      '<div class="empty-state">Tidak ada kelas hari ini ✌️</div>';
    return;
  }

  jadwal.forEach((j) => {
    container.insertAdjacentHTML(
      "beforeend",
      `
      <div class="schedule-card" style="position:relative;margin-bottom:12px">
        <div class="schedule-time">
          ${escHtml(j.mulai)}
          <small>${escHtml(j.selesai)}</small>
        </div>
        <div class="schedule-detail">
          <h3>${escHtml(j.nama)}</h3>
          <p>${escHtml(j.hari)} • ${escHtml(j.ruang)}</p>
        </div>
        <div class="card-actions" style="position:absolute;top:14px;right:14px;display:flex;gap:8px">
          <button class="btn-icon" onclick="openEditJadwal(${j.id})">✏️ Edit</button>
          <button class="btn-icon del" onclick="deleteJadwal(${j.id})">🗑 Hapus</button>
        </div>
      </div>
    `,
    );
  });
}

/* Semua jadwal mingguan */
function renderWeeklyJadwal(hariFilter = "semua") {
  _activeHariFilter = hariFilter;
  let jadwal = getJadwal();
  if (hariFilter !== "semua")
    jadwal = jadwal.filter((j) => j.hari === hariFilter);

  // Urutkan: hari → jam
  jadwal.sort((a, b) => {
    const hi = HARI_ORDER.indexOf(a.hari) - HARI_ORDER.indexOf(b.hari);
    return hi !== 0 ? hi : a.mulai.localeCompare(b.mulai);
  });

  const container = document.getElementById("weekly-list");
  if (!container) return;
  container.innerHTML = "";

  if (jadwal.length === 0) {
    container.innerHTML =
      '<div class="empty-state" style="padding:24px 0">Belum ada jadwal. Klik "+ Tambah Jadwal"!</div>';
    return;
  }

  // Group per hari jika filter = semua
  if (hariFilter === "semua") {
    const grouped = {};
    jadwal.forEach((j) => {
      (grouped[j.hari] = grouped[j.hari] || []).push(j);
    });

    HARI_ORDER.forEach((hari) => {
      if (!grouped[hari]) return;
      container.insertAdjacentHTML(
        "beforeend",
        `<div style="padding:12px 20px 4px;font-size:12px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.04em">${hari}</div>`,
      );
      grouped[hari].forEach((j) =>
        container.insertAdjacentHTML("beforeend", jadwalRowHTML(j)),
      );
    });
  } else {
    jadwal.forEach((j) =>
      container.insertAdjacentHTML("beforeend", jadwalRowHTML(j)),
    );
  }
}

function jadwalRowHTML(j) {
  return `
    <div class="schedule-row">
      <span>${escHtml(j.mulai)}</span>
      <div>
        <strong>${escHtml(j.nama)}</strong>
        <small style="display:block;color:#64748b;margin-top:2px">${escHtml(j.ruang)}</small>
      </div>
      <div class="row-actions">
        <button class="btn-icon" onclick="openEditJadwal(${j.id})">✏️</button>
        <button class="btn-icon del" onclick="deleteJadwal(${j.id})">🗑</button>
      </div>
    </div>
  `;
}

function filterScheduleHari(hari, btn) {
  document
    .querySelectorAll(".day-chip, .day-chip-btn")
    .forEach((c) => c.classList.remove("active"));
  if (btn) btn.classList.add("active");
  renderWeeklyJadwal(hari);
}

function filterHari(hari, btn) {
  filterScheduleHari(hari, btn);
}

/* Modal Tambah Jadwal */
function openJadwalModal() {
  const modal = document.getElementById("jadwal-modal");
  if (!modal) return;
  document.getElementById("jadwal-modal-title").textContent = "Tambah Jadwal";
  document.getElementById("jadwal-id-input").value = "";
  document.getElementById("jadwal-nama-input").value = "";
  document.getElementById("jadwal-hari-input").value = "Senin";
  document.getElementById("jadwal-mulai-input").value = "";
  document.getElementById("jadwal-selesai-input").value = "";
  document.getElementById("jadwal-ruang-input").value = "";
  modal.style.display = "flex";
}

/* Modal Edit Jadwal */
function openEditJadwal(id) {
  const j = getJadwal().find((x) => x.id === id);
  if (!j) return;
  const modal = document.getElementById("jadwal-modal");
  if (!modal) return;
  document.getElementById("jadwal-modal-title").textContent = "Edit Jadwal";
  document.getElementById("jadwal-id-input").value = j.id;
  document.getElementById("jadwal-nama-input").value = j.nama;
  document.getElementById("jadwal-hari-input").value = j.hari;
  document.getElementById("jadwal-mulai-input").value = j.mulai;
  document.getElementById("jadwal-selesai-input").value = j.selesai;
  document.getElementById("jadwal-ruang-input").value = j.ruang;
  modal.style.display = "flex";
}

/* Simpan jadwal */
function saveJadwal() {
  const id = document.getElementById("jadwal-id-input")?.value;
  const nama = document.getElementById("jadwal-nama-input")?.value.trim();
  const hari = document.getElementById("jadwal-hari-input")?.value || "Senin";
  const mulai = document.getElementById("jadwal-mulai-input")?.value || "08:00";
  const selesai = document.getElementById("jadwal-selesai-input")?.value || "10:00";
  const ruang = document.getElementById("jadwal-ruang-input")?.value.trim() || "Ruang Kelas";
  const type = document.getElementById("jadwal-type-input")?.value || "kuliah";

  if (!nama) {
    alert("Harap isi nama mata kuliah atau kegiatan!");
    return;
  }

  let list = getJadwal();
  if (id) {
    list = list.map((j) =>
      j.id === Number(id) ? { ...j, nama, hari, mulai, selesai, ruang, type } : j,
    );
  } else {
    list.push({ id: generateId(), nama, hari, mulai, selesai, ruang, type });
  }

  saveJadwal_store(list);
  closeJadwalModal();
  initJadwal();
  showToast(id ? "Jadwal berhasil diperbarui!" : "📅 Jadwal berhasil ditambahkan!");
}

/* Hapus jadwal */
function deleteJadwal(id) {
  if (!confirm("Hapus jadwal ini?")) return;
  saveJadwal_store(getJadwal().filter((j) => j.id !== id));
  initJadwal();
  showToast("Jadwal berhasil dihapus!");
}

function closeJadwalModal() {
  const modal = document.getElementById("jadwal-modal");
  if (modal) modal.style.display = "none";
}

/* ── SETTINGS ─────────────────────────────────── */

function initSettings() {
  const profile = getProfile();
  const nameEl = document.getElementById("profile-name");
  const emailEl = document.getElementById("profile-email");

  if (nameEl) {
    if (nameEl.value && nameEl.value !== "Siswa Mika" && nameEl.value !== "PUTRA") {
      profile.name = nameEl.value;
    } else if (profile.name) {
      nameEl.value = profile.name;
    }
  }

  if (emailEl) {
    if (emailEl.value && emailEl.value !== "user@studyplanner.com" && emailEl.value !== "putra@email.com") {
      profile.email = emailEl.value;
    } else if (profile.email) {
      emailEl.value = profile.email;
    }
  }

  saveProfile(profile);
}

function saveSettings() {
  const name = document.getElementById("profile-name")?.value.trim();
  const email = document.getElementById("profile-email")?.value.trim();
  if (!name || !email) {
    alert("Isi nama dan email!");
    return;
  }
  saveProfile({ name, email });
  showToast("Pengaturan berhasil disimpan!");
}

/* ── AUTH / LOGOUT ───────────────────────────── */

function logout() {
  window.location.href = "logout.php";
}

/* ── TOAST ────────────────────────────────────── */

function showToast(msg) {
  let toast = document.getElementById("sp-toast");
  if (!toast) {
    toast = document.createElement("div");
    toast.id = "sp-toast";
    toast.style.cssText =
      "position:fixed;bottom:24px;right:24px;background:linear-gradient(135deg,#8b5cf6,#7c3aed);color:#fff;" +
      "padding:14px 24px;border-radius:16px;font-size:14px;font-weight:700;" +
      "box-shadow:0 12px 30px rgba(109,40,217,.32);z-index:9999;transition:all .3s ease;border:1px solid #ddd6fe";
    document.body.appendChild(toast);
  }
  toast.textContent = msg;
  toast.style.opacity = "1";
  toast.style.transform = "translateY(0)";
  clearTimeout(toast._timer);
  toast._timer = setTimeout(() => {
    toast.style.opacity = "0";
    toast.style.transform = "translateY(10px)";
  }, 3000);
}

/* ── AUTO-INIT ────────────────────────────────── */

document.addEventListener("DOMContentLoaded", function () {
  const page = document.body.dataset.page;
  if (page === "dashboard") initDashboard();
  if (page === "tugas") renderTasks();
  if (page === "jadwal") initJadwal();
  if (page === "pengaturan") initSettings();

  /* Tutup modal task saat klik luar */
  const modalTask = document.getElementById("task-modal");
  if (modalTask) {
    modalTask.addEventListener("click", (e) => {
      if (e.target === modalTask) closeModal();
    });
  }

  /* Tutup modal jadwal saat klik luar */
  const modalJadwal = document.getElementById("jadwal-modal");
  if (modalJadwal) {
    modalJadwal.addEventListener("click", (e) => {
      if (e.target === modalJadwal) closeJadwalModal();
    });
  }
});
