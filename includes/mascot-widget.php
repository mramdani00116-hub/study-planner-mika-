<?php
// Mika Chat: Live2D Anime Companion Widget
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
  data-live2d-runtime="https://cdn.jsdelivr.net/npm/live2d-web@0.9.0/dist/index.mjs"
>
  <!-- Floating Launcher Pill -->
  <button
    class="mika-chat-launcher"
    type="button"
    data-mika-toggle
    aria-label="Buka obrolan dengan Mika"
    aria-expanded="false"
    aria-controls="mika-chat-window"
  >
    <span class="mika-chat-launcher__spark" aria-hidden="true"></span>
    <span class="mika-chat-launcher__icon" aria-hidden="true">M</span>
    <span class="mika-chat-launcher__label">Ngobrol dengan Mika</span>
    <span class="mika-chat-launcher__dot" aria-hidden="true"></span>
  </button>

  <!-- Mika Chat Window -->
  <section
    class="mika-chat-window"
    id="mika-chat-window"
    data-mika-panel
    hidden
    aria-label="Obrolan dengan Mika AI"
  >
    <!-- Scalloped Cloud Top Bar (Theme Background Karakter) -->
    <div class="mika-scallop-topbar" aria-hidden="true">
      <div class="mika-topbar-actions">
        <a href="pengaturan.php" class="mika-top-btn" title="Pengaturan Mika">⚙</a>
      </div>
      <div class="mika-topbar-title">
        <span class="mika-badge-pink">Mika AI</span>
      </div>
      <div class="mika-topbar-controls">
        <button class="mika-chat-close" type="button" data-mika-close aria-label="Tutup obrolan">×</button>
      </div>
    </div>

    <!-- Live2D Hero Stage -->
    <div class="mika-chat-hero">
      <!-- Live2D Canvas Container -->
      <div class="mika-live2d-stage" data-mika-live2d-stage aria-hidden="true"></div>
      <div class="mika-chat-hero__wash" aria-hidden="true"></div>

      <!-- Status & Greeting -->
      <div class="mika-chat-hero__caption">
        
        <span class="mika-chat-hero__status" data-mika-live2d-status>Mika siap menemanimu belajar</span>
        <button class="mika-chat-retry" type="button" data-mika-retry hidden>Coba muat ulang Mika</button>
      </div>

      <div class="mika-chat-hero__fallback" data-mika-fallback>
        <span class="mika-chat-hero__fallback-mark">M</span>
        <span>Menyiapkan Mika…</span>
      </div>
    </div>

    <!-- Speech Dialogue Box / Messages -->
    <div class="mika-chat-messages" data-mika-messages aria-live="polite" aria-relevant="additions">
      <div class="mika-speech-card">
        <div class="mika-speech-badge">Mika-chan</div>
        <p class="mika-speech-text">Halo! Aku Mika, teman belajar AI-mu! Senang bisa menemanimu belajar hari ini. Ada tugas atau jadwal yang mau kamu tanyakan? Kamu bisa mengetik pesan, atau tekan tombol mic 🎙 sekali untuk mulai ngobrol tanpa menahan tombol. Tekan lagi untuk mematikan mikrofon!</p>
      </div>
    </div>

    <!-- Expression Controls -->
    <div class="mika-chat-expression-row" aria-label="Ekspresi Mika">
      <span class="mika-chat-expression-row__label">Mood</span>
      <button type="button" data-mika-expression="neutral" aria-label="Normal" title="Normal" aria-pressed="true">🙂</button>
      <button type="button" data-mika-expression="happy" aria-label="Senang" title="Senang" aria-pressed="false">😊</button>
      <button type="button" data-mika-expression="shy" aria-label="Malu" title="Malu" aria-pressed="false">😳</button>
      <button type="button" data-mika-expression="thinking" aria-label="Berpikir" title="Berpikir" aria-pressed="false">🤔</button>
      <button type="button" data-mika-expression="surprised" aria-label="Terkejut" title="Terkejut" aria-pressed="false">😮</button>
      <button type="button" data-mika-expression="angry" aria-label="Semangat" title="Semangat" aria-pressed="false">😤</button>
    </div>

    

    <!-- Composer: Gemini text chat + one-tap open-mic toggle -->
    <div class="mika-bottom-bar-wrapper">
      <form class="mika-chat-composer" data-mika-form>
        <!-- Toggle Microphone Button -->
        <button
          class="mika-chat-voice"
          type="button"
          data-mika-voice
          aria-label="Tekan sekali untuk mengaktifkan mikrofon Mika"
          aria-pressed="false"
          title="Klik sekali untuk mulai mendengarkan, klik lagi untuk mematikan mikrofon"
        >
          <span class="mic-icon">🎙</span>
          <span class="mic-pulse-ring" aria-hidden="true"></span>
        </button>

        <input
          type="text"
          maxlength="500"
          autocomplete="off"
          placeholder="Tanya Mika apa saja..."
          aria-label="Pesan untuk Mika"
          data-mika-input
          required
        >

        <button type="submit" class="mika-btn-send" aria-label="Kirim pesan" title="Kirim">➤</button>
        <button type="button" class="mika-btn-stop" data-mika-stop aria-label="Hentikan suara" title="Hentikan bicara">⏹</button>
      </form>

      <!-- Voice Status Banner -->
      <div class="mika-voice-status-bar">
        <span class="mika-live-indicator" aria-hidden="true"></span>
        <p class="mika-chat-voice-status" data-mika-voice-status aria-live="polite">
          Ketik pesan, atau tekan 🎙 sekali untuk mengaktifkan mikrofon. Tekan lagi untuk mematikannya.
        </p>
      </div>
    </div>
  </section>
</div>
