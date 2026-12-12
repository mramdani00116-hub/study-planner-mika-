/* ==========================================================================
   CORBEL MOTION ENGINE (Vanilla JS)
   - Injects ambient drifting mesh background (.cb-mesh)
   - Staggered card landing animation (.cb-land)
   - Smooth ease-out count-up for numeric KPI values
   ========================================================================== */
(function () {
  const prefersReduced =
    typeof window !== "undefined" &&
    window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function injectMesh() {
    if (document.querySelector(".cb-mesh")) return;
    const mesh = document.createElement("div");
    mesh.className = "cb-mesh";
    mesh.setAttribute("aria-hidden", "true");
    mesh.innerHTML = "<i></i><i></i><i></i>";
    document.body.prepend(mesh);
  }

  function animateLandingCards() {
    if (prefersReduced) return;
    const cards = document.querySelectorAll(
      ".focusmate-banner, .stat-card, .content-card, .goal-card, .journal-entry-card, .pomodoro-tasks-card, .pomodoro-center-card, .pomodoro-stats-card, .settings-section"
    );
    cards.forEach((el, idx) => {
      el.style.animationDelay = `${Math.min(idx * 55, 380)}ms`;
      el.classList.add("cb-land");
    });
  }

  function animateStatCounters() {
    if (prefersReduced) return;
    const counters = document.querySelectorAll(".stat-card h2, .stat-card .stat-value");
    counters.forEach((el) => {
      const raw = (el.textContent || "").trim();
      const match = raw.match(/^([^0-9-]*)(-?\d+(?:[.,]\d+)?)(.*)$/);
      if (!match) return;
      const prefix = match[1] || "";
      const targetNum = parseFloat(match[2].replace(/,/g, ""));
      const suffix = match[3] || "";
      if (isNaN(targetNum) || targetNum === 0) return;

      const hasDecimal = match[2].includes(".");
      const duration = 900;
      const start = performance.now();

      function tick(now) {
        const t = Math.min(1, (now - start) / duration);
        // Corbel ease-out cubic
        const eased = 1 - Math.pow(1 - t, 3);
        const current = targetNum * eased;
        el.textContent =
          prefix +
          (hasDecimal ? current.toFixed(1) : Math.round(current).toLocaleString("id-ID")) +
          suffix;
        if (t < 1) {
          requestAnimationFrame(tick);
        } else {
          el.textContent = raw;
        }
      }
      requestAnimationFrame(tick);
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => {
      injectMesh();
      animateLandingCards();
      animateStatCounters();
    });
  } else {
    injectMesh();
    animateLandingCards();
    animateStatCounters();
  }
})();
