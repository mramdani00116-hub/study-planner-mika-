(() => {
  "use strict";

  const sidebar = document.getElementById("studyPlannerSidebar");
  const toggle = document.querySelector("[data-sidebar-toggle]");
  const overlay = document.querySelector("[data-sidebar-overlay]");
  if (!sidebar || !toggle || !overlay) return;

  const mobileQuery = window.matchMedia("(max-width: 768px)");

  function setOpen(open, options = {}) {
    const shouldOpen = Boolean(open && mobileQuery.matches);
    document.body.classList.toggle("sidebar-open", shouldOpen);
    toggle.setAttribute("aria-expanded", String(shouldOpen));
    toggle.setAttribute(
      "aria-label",
      shouldOpen ? "Tutup menu navigasi" : "Buka menu navigasi"
    );
    sidebar.setAttribute("aria-hidden", String(mobileQuery.matches && !shouldOpen));

    if (options.focusToggle) {
      toggle.focus({ preventScroll: true });
    }
  }

  toggle.addEventListener("click", () => {
    setOpen(!document.body.classList.contains("sidebar-open"));
  });

  overlay.addEventListener("click", () => setOpen(false));

  sidebar.addEventListener("click", (event) => {
    const link = event.target.closest("a[href]");
    if (link && mobileQuery.matches) setOpen(false);
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && document.body.classList.contains("sidebar-open")) {
      setOpen(false, { focusToggle: true });
    }
  });

  function handleViewportChange() {
    document.body.classList.remove("sidebar-open");
    toggle.setAttribute("aria-expanded", "false");
    toggle.setAttribute("aria-label", "Buka menu navigasi");
    sidebar.setAttribute("aria-hidden", String(mobileQuery.matches));
  }

  if (typeof mobileQuery.addEventListener === "function") {
    mobileQuery.addEventListener("change", handleViewportChange);
  } else {
    mobileQuery.addListener(handleViewportChange);
  }

  handleViewportChange();
})();
