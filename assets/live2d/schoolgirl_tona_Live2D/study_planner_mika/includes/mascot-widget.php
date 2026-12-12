<?php
// Widget Mika hanya dirender untuk sesi pengguna yang sudah login.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($_SESSION["user_id"])) {
    return;
}
$mikaUserId = (int) $_SESSION["user_id"];
$mikaUserName = htmlspecialchars((string) ($_SESSION["username"] ?? "Teman"), ENT_QUOTES, "UTF-8");
?>
<div
  class="mika-widget"
  data-mika-widget
  data-expression="neutral"
  data-user-id="<?= $mikaUserId ?>"
  data-user-name="<?= $mikaUserName ?>"
  data-live2d-model="assets/live2d/schoolgirl_tona_Live2D/schoolgirl_tona.web.model3.json"
  data-live2d-core="https://cubism.live2d.com/sdk-web/core/06/live2dcubismcore.min.js"
  data-live2d-runtime="https://esm.sh/live2d-web@0.9.0"
>
  <div class="mika-speech" data-mika-speech aria-live="polite">
    Hai! Aku Mika, teman belajarmu. ✨
  </div>

  <section class="mika-panel" data-mika-panel hidden aria-label="Percakapan dengan Mika">
    <header class="mika-panel__header">
      <div class="mika-panel__identity">
        <span class="mika-panel__avatar">✦</span>
        <span>
          <strong>Mika</strong>
          <small>Study Companion · Online</small>
        </span>
      </div>
      <button class="mika-panel__close" type="button" data-mika-close aria-label="Tutup chat">×</button>
    </header>

    <div class="mika-panel__messages" data-mika-messages aria-live="polite" aria-relevant="additions"></div>

    <div class="mika-panel__expressions" aria-label="Pilih ekspresi Mika">
      <span>Ekspresi:</span>
      <button type="button" data-mika-expression="neutral" aria-label="Normal" title="Normal">😐</button>
      <button type="button" data-mika-expression="happy" aria-label="Senang" title="Senang">😊</button>
      <button type="button" data-mika-expression="shy" aria-label="Malu" title="Malu">😳</button>
      <button type="button" data-mika-expression="angry" aria-label="Kesal" title="Kesal">😠</button>
      <button type="button" data-mika-expression="sad" aria-label="Sedih" title="Sedih">😢</button>
      <button type="button" data-mika-expression="surprised" aria-label="Terkejut" title="Terkejut">😮</button>
      <button type="button" data-mika-expression="thinking" aria-label="Berpikir" title="Berpikir">🤔</button>
      <button type="button" data-mika-expression="heart" aria-label="Mata hati" title="Mata hati">💗</button>
      <button type="button" data-mika-expression="diamond" aria-label="Mata berlian" title="Mata berlian">💎</button>
      <button type="button" data-mika-expression="squint" aria-label="Mata menyipit" title="Mata menyipit">😑</button>
      <button type="button" data-mika-expression="white" aria-label="Mata putih" title="Mata putih">👀</button>
      <button type="button" data-mika-expression="pale" aria-label="Pucat" title="Pucat">😨</button>
    </div>

    <div class="mika-panel__quick" aria-label="Pertanyaan cepat">
      <button type="button" data-mika-prompt="Tugas apa yang paling dekat deadline-nya?">📚 Tugas terdekat</button>
      <button type="button" data-mika-prompt="Ada jadwal apa hari ini?">🗓 Jadwal hari ini</button>
      <button type="button" data-mika-prompt="Kasih aku motivasi belajar dong!">✨ Motivasi</button>
    </div>

    <form class="mika-panel__form" data-mika-form>
      <input
        type="text"
        maxlength="500"
        autocomplete="off"
        placeholder="Tanya Mika tentang belajarmu..."
        aria-label="Pesan untuk Mika"
        data-mika-input
        required
      >
      <button type="submit" aria-label="Kirim pesan">➤</button>
    </form>
    <p class="mika-panel__note">Mika membaca tugas dan jadwal dari Study Planner kamu. Model Live2D memakai aset karya tona.</p>
  </section>

  <button
    class="mika-character"
    type="button"
    data-mika-toggle
    aria-label="Buka percakapan dengan Mika"
    aria-expanded="false"
  >
    <span class="mika-character__spark mika-character__spark--one">✦</span>
    <span class="mika-character__spark mika-character__spark--two">✧</span>

    <span class="mika-live2d-stage" data-mika-live2d-stage aria-hidden="true"></span>
    <span class="mika-avatar" role="img" aria-label="Ilustrasi fallback Mika jika model Live2D belum dimuat"></span>
    <span class="mika-live2d-status" data-mika-live2d-status aria-live="polite"></span>

    <span class="mika-character__label">Mika</span>
  </button>
</div>
