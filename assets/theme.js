/**
 * Theme & UI Shell Controller
 * Manages Light / Dark / System theme and Mobile Sidebar Drawer
 */
(() => {
  "use strict";

  // 1. Initial theme load
  function getPreferredTheme() {
    const saved = localStorage.getItem("studyPlannerTheme");
    if (saved === "dark" || saved === "light") return saved;
    return window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
  }

  function applyTheme(theme) {
    document.documentElement.setAttribute("data-theme", theme);
    // Update theme toggle icons
    document.querySelectorAll("[data-theme-toggle]").forEach((btn) => {
      btn.setAttribute("aria-pressed", theme === "dark" ? "true" : "false");
      const icon = btn.querySelector(".material-symbols-outlined");
      if (icon) {
        icon.textContent = theme === "dark" ? "light_mode" : "dark_mode";
      }
    });
  }

  // Apply immediately
  const initialTheme = getPreferredTheme();
  applyTheme(initialTheme);

  // 2. Global event listeners on DOM ready
  document.addEventListener("DOMContentLoaded", () => {
    applyTheme(getPreferredTheme());

    // Toggle theme button
    document.querySelectorAll("[data-theme-toggle]").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.preventDefault();
        const current = document.documentElement.getAttribute("data-theme") || "light";
        const next = current === "dark" ? "light" : "dark";
        localStorage.setItem("studyPlannerTheme", next);
        applyTheme(next);
      });
    });

    // Mobile sidebar toggle
    const sidebar = document.querySelector(".app-sidebar");
    const backdrop = document.querySelector(".sidebar-backdrop");
    const toggleBtns = document.querySelectorAll("[data-sidebar-toggle]");

    function openSidebar() {
      if (sidebar) sidebar.classList.add("is-open");
      if (backdrop) backdrop.classList.add("is-open");
    }

    function closeSidebar() {
      if (sidebar) sidebar.classList.remove("is-open");
      if (backdrop) backdrop.classList.remove("is-open");
    }

    toggleBtns.forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.preventDefault();
        if (sidebar && sidebar.classList.contains("is-open")) {
          closeSidebar();
        } else {
          openSidebar();
        }
      });
    });

    if (backdrop) {
      backdrop.addEventListener("click", closeSidebar);
    }
  });
})();
