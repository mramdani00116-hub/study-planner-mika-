document.addEventListener("DOMContentLoaded", () => {
  const container = document.querySelector(".container");
  document.querySelectorAll(".register-btn").forEach(btn => {
    btn.addEventListener("click", () => {
      container?.classList.add("active");
    });
  });
  document.querySelectorAll(".login-btn").forEach(btn => {
    btn.addEventListener("click", () => {
      container?.classList.remove("active");
    });
  });

  // Tautan dari landing page: login.html#daftar langsung membuka formulir daftar.
  if (window.location.hash === "#daftar") {
    container?.classList.add("active");
  }

  // Tampilkan pesan yang dikirim oleh login.php/register.php melalui query string.
  const params = new URLSearchParams(window.location.search);
  const toast = document.getElementById("toast");
  const messages = {
    username: ["Username tidak ditemukan!", "error"],
    password: ["Password salah! Silakan coba lagi.", "error"],
    duplicate: ["Username atau email sudah terdaftar!", "error"],
    register: ["Data registrasi tidak valid.", "error"],
    registered: ["Registrasi berhasil! Silakan login.", "success"],
    google_setup: ["Login Google belum dikonfigurasi. Ikuti GOOGLE_LOGIN_SETUP.md.", "error"]
  };
  const error = params.get("error");
  const message = error ? messages[error] : (params.get("registered") === "1" ? messages.registered : null);
  if (toast && message) {
    toast.textContent = message[0];
    toast.classList.add("show", message[1]);
    window.setTimeout(() => toast.classList.remove("show"), 3500);
  }
});
