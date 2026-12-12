/* Persistent light/dark mode for Study Planner.
   Does not touch Mika, Live2D, Gemini Live, voice or application data. */
(() => {
  "use strict";
  const STORAGE_KEY = "studyPlannerTheme";
  const root = document.documentElement;

  function getTheme() {
    try {
      return localStorage.getItem(STORAGE_KEY) === "dark" ? "dark" : "light";
    } catch (_) {
      return root.getAttribute("data-theme") === "dark" ? "dark" : "light";
    }
  }

  function applyTheme(theme) {
    const next = theme === "dark" ? "dark" : "light";
    root.setAttribute("data-theme", next);
    document.querySelectorAll("[data-theme-toggle]").forEach((button) => {
      const isDark = next === "dark";
      const icon = button.querySelector(".theme-toggle-icon");
      const label = button.querySelector(".theme-toggle-text");
      if (icon) icon.textContent = isDark ? "☀" : "☾";
      if (label) label.textContent = isDark ? "Light mode" : "Dark mode";
      button.setAttribute("aria-pressed", isDark ? "true" : "false");
      const action = isDark ? "Aktifkan light mode" : "Aktifkan dark mode";
      button.setAttribute("aria-label", action);
      button.setAttribute("title", action);
    });
  }

  applyTheme(getTheme());

  document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-theme-toggle]");
    if (!button) return;
    const next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
    applyTheme(next);
    try {
      localStorage.setItem(STORAGE_KEY, next);
    } catch (_) {
      // Theme still changes for the current page if storage is unavailable.
    }
  });
})();
