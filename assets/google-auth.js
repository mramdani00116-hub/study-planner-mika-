(() => {
  "use strict";

  const statusNodes = [
    document.getElementById("googleAuthStatus"),
    document.getElementById("googleRegisterStatus")
  ].filter(Boolean);

  const customGoogleBtn = document.getElementById("customGoogleBtn");
  const customGoogleRegBtn = document.getElementById("customGoogleRegBtn");
  const modalOverlay = document.getElementById("googleModalOverlay");
  const modalClose = document.getElementById("googleModalClose");

  function setStatus(message, type = "") {
    statusNodes.forEach((node) => {
      node.textContent = message;
      node.className = `google-auth-status${type ? ` ${type}` : ""}`;
    });
  }

  function showToast(msg, type = "success") {
    const toast = document.getElementById("toast");
    if (!toast) return;
    toast.textContent = msg;
    toast.className = `toast-msg show ${type}`;
    setTimeout(() => toast.classList.remove("show"), 4000);
  }

  function openModal() {
    if (modalOverlay) modalOverlay.classList.add("active");
  }

  function closeModal() {
    if (modalOverlay) modalOverlay.classList.remove("active");
  }

  if (modalClose) modalClose.addEventListener("click", closeModal);
  if (modalOverlay) {
    modalOverlay.addEventListener("click", (e) => {
      if (e.target === modalOverlay) closeModal();
    });
  }

  async function postCredential(credential, csrfToken) {
    const response = await fetch("api/google-auth.php", {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json"
      },
      body: JSON.stringify({ credential, csrfToken })
    });

    let result;
    const rawText = await response.text();
    try {
      result = JSON.parse(rawText);
    } catch (_) {
      console.error("Non-JSON response from server:", rawText);
      throw new Error("Server mengirim respons yang tidak dapat dibaca.");
    }

    if (!response.ok || !result.ok) {
      throw new Error(result.message || `Login Google gagal (HTTP ${response.status}).`);
    }
    return result;
  }

  function renderGoogleButtons(clientId, csrfToken, nonce) {
    if (!window.google?.accounts?.id) return;

    window.google.accounts.id.initialize({
      client_id: clientId,
      nonce,
      callback: async (response) => {
        if (!response?.credential) {
          setStatus("Google tidak mengirim kredensial login.", "error");
          return;
        }

        setStatus("Memverifikasi akun Google…");
        try {
          const result = await postCredential(response.credential, csrfToken);
          if (result && result.user) {
            const currentProfile = JSON.parse(localStorage.getItem("sp_profile") || "{}");
            const newProfile = {
              ...currentProfile,
              name: result.user.name || result.user.username,
              email: result.user.email
            };
            localStorage.setItem("sp_profile", JSON.stringify(newProfile));
          }
          setStatus("Login berhasil. Membuka Study Planner…", "success");
          window.location.assign(result.redirect || "index.php");
        } catch (error) {
          setStatus(error.message || "Login Google gagal.", "error");
        }
      },
      auto_select: false,
      cancel_on_tap_outside: true
    });

    const buttonOptions = {
      type: "standard",
      theme: "outline",
      size: "large",
      text: "continue_with",
      shape: "rectangular",
      logo_alignment: "left",
      width: Math.min(320, Math.max(240, Math.floor(
        document.querySelector(".form-box form")?.getBoundingClientRect().width || 300
      )))
    };

    ["googleSignInButton", "googleRegisterButton"].forEach((id) => {
      const target = document.getElementById(id);
      if (target) {
        target.innerHTML = "";
        window.google.accounts.id.renderButton(target, buttonOptions);
      }
    });
  }

  function loadGoogleScript() {
    return new Promise((resolve, reject) => {
      if (window.google?.accounts?.id) {
        resolve();
        return;
      }
      const existing = document.querySelector('script[data-google-identity="true"]');
      if (existing) {
        existing.addEventListener("load", resolve, { once: true });
        existing.addEventListener("error", reject, { once: true });
        return;
      }
      const script = document.createElement("script");
      script.src = "https://accounts.google.com/gsi/client";
      script.async = true;
      script.defer = true;
      script.dataset.googleIdentity = "true";
      script.onload = resolve;
      script.onerror = () => reject(new Error("Tidak dapat memuat Google Identity Services."));
      document.head.appendChild(script);
    });
  }

  async function init() {
    // Attach click events to the custom Google buttons
    if (customGoogleBtn) customGoogleBtn.addEventListener("click", openModal);
    if (customGoogleRegBtn) customGoogleRegBtn.addEventListener("click", openModal);

    try {
      const configResponse = await fetch("api/google-oauth-config.php", {
        credentials: "same-origin",
        cache: "no-store"
      });
      if (!configResponse.ok) return;
      const config = await configResponse.json();

      if (config.configured && config.clientId) {
        await loadGoogleScript();
        renderGoogleButtons(config.clientId, config.csrfToken, config.nonce);
        setStatus("Login dengan Google siap digunakan.", "success");
      } else {
        setStatus("Klik tombol Google untuk masuk.", "");
      }
    } catch (_) {
      // Fallback custom button remains active
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init, { once: true });
  } else {
    init();
  }
})();
