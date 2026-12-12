/* Study Planner – Landing: Vanta NET, Rough Notation, Lottie */
(function () {
  "use strict";

  var reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var isSmall = window.matchMedia("(max-width: 700px)").matches;

  /* ---------- 1. Vanta NET di background hero ---------- */
  var heroEl = document.getElementById("hero");
  var fxEl = document.getElementById("hero-fx");
  var net = null;

  function startNet() {
    if (net || reduced || !window.VANTA || !window.THREE || !fxEl) return;
    try {
      net = window.VANTA.NET({
        el: fxEl,
        mouseControls: true,
        touchControls: true,
        gyroControls: false,
        minHeight: 200.0,
        minWidth: 200.0,
        scale: 1.0,
        scaleMobile: 1.0,
        color: 0xa78bfa,            // titik & garis: lavender
        backgroundColor: 0x140a30,  // ungu tinta
        points: isSmall ? 7 : 10,
        maxDistance: isSmall ? 20 : 23,
        spacing: isSmall ? 20 : 17,
        showDots: true
      });
    } catch (e) {
      net = null; // jika WebGL tidak tersedia, gradien CSS tetap tampil
    }
  }
  function stopNet() {
    if (net) { net.destroy(); net = null; }
  }

  startNet();

  // hemat baterai: hentikan efek saat hero tidak terlihat
  if ("IntersectionObserver" in window && !reduced) {
    new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { en.isIntersecting ? startNet() : stopNet(); });
    }, { threshold: 0.05 }).observe(heroEl);
  }
  window.addEventListener("pagehide", stopNet);

  /* ---------- 2. Rough Notation: sorot kata penting di judul ---------- */
  function annotateTitle() {
    var RN = window.RoughNotation;
    var a = document.getElementById("mark-tenang");
    var b = document.getElementById("mark-jelas");
    if (!RN || !a || !b) return;

    var hl = RN.annotate(a, {
      type: "highlight",
      color: "rgba(139, 92, 246, 0.62)",
      multiline: true,
      iterations: 1,
      animationDuration: 900,
      padding: [2, 6, 2, 6],
      animate: !reduced
    });
    var ul = RN.annotate(b, {
      type: "underline",
      color: "#f472b6",
      strokeWidth: 3,
      multiline: true,
      iterations: 2,
      animationDuration: 1100,
      padding: 4,
      animate: !reduced
    });
    var group = RN.annotationGroup([hl, ul]);
    var delay = reduced ? 0 : 900; // beri waktu judul selesai muncul
    setTimeout(function () { group.show(); }, delay);
  }

  var fontsReady = (document.fonts && document.fonts.ready) ? document.fonts.ready : Promise.resolve();
  fontsReady.then(annotateTitle);

  /* ---------- 3. Lottie di section fitur (loop pelan) ---------- */
  var data = window.SP_LOTTIE;
  var nodes = document.querySelectorAll("[data-lottie]");
  if (window.lottie && data && nodes.length) {
    var players = [];
    nodes.forEach(function (node) {
      var key = node.getAttribute("data-lottie");
      if (!data[key]) return;
      var anim = window.lottie.loadAnimation({
        container: node,
        renderer: "svg",
        loop: true,
        autoplay: false,
        animationData: JSON.parse(JSON.stringify(data[key])),
        rendererSettings: { preserveAspectRatio: "xMidYMid meet", progressiveLoad: true }
      });
      anim.setSpeed(0.6); // pelan
      if (reduced) {
        anim.addEventListener("DOMLoaded", function () { anim.goToAndStop(112, true); });
      }
      players.push({ node: node, anim: anim });
    });

    if (!reduced && "IntersectionObserver" in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          var p = players.find(function (x) { return x.node === en.target; });
          if (!p) return;
          en.isIntersecting ? p.anim.play() : p.anim.pause();
        });
      }, { threshold: 0.25 });
      players.forEach(function (p) { io.observe(p.node); });
    } else if (!reduced) {
      players.forEach(function (p) { p.anim.play(); });
    }
  }
})();
