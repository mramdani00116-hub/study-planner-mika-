<?php
// HALAMAN DEBUG MIKA VOICE - Hapus setelah selesai debug
session_start();
$_SESSION['user_id'] = 1; // bypass login untuk test
$_SESSION['username'] = 'DebugUser';
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Debug Mika Voice</title>
  <style>
    body { font-family: monospace; background: #0f0f1a; color: #e2e8f0; padding: 20px; margin: 0; }
    .section { background: #1e1e2e; border: 1px solid #3f3f5f; border-radius: 8px; padding: 16px; margin: 12px 0; }
    .ok { color: #4ade80; } .err { color: #f87171; } .warn { color: #fbbf24; } .info { color: #60a5fa; }
    button { background: #7c3aed; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; margin: 4px; font-size: 14px; }
    button:hover { background: #6d28d9; }
    pre { white-space: pre-wrap; word-break: break-all; font-size: 12px; max-height: 200px; overflow-y: auto; }
    #log { background: #0a0a1a; padding: 12px; border-radius: 6px; min-height: 100px; max-height: 400px; overflow-y: auto; }
    .log-line { margin: 2px 0; padding: 2px 0; border-bottom: 1px solid #1f1f3f; }
  </style>
</head>
<body>
  <h2>🎙 Debug Mika Voice</h2>
  <p>Halaman ini test koneksi suara Mika step by step.</p>

  <div class="section">
    <h3>Step 1: Test Token PHP</h3>
    <button onclick="testToken()">🔑 Minta Token Gemini</button>
    <pre id="token-out">Tekan tombol...</pre>
  </div>

  <div class="section">
    <h3>Step 2: Test WebSocket Gemini Live</h3>
    <button onclick="testWS()" id="btn-ws" disabled>🔌 Test WebSocket (butuh token dulu)</button>
    <pre id="ws-out">Tunggu token...</pre>
  </div>

  <div class="section">
    <h3>Step 3: Test Microphone</h3>
    <button onclick="testMic()">🎤 Test Mikrofon</button>
    <pre id="mic-out">Tekan tombol...</pre>
  </div>

  <div class="section">
    <h3>Step 4: Full Voice Test (mic → Gemini Live → audio)</h3>
    <button onclick="startFullTest()" id="btn-full" disabled>▶️ Mulai Test Lengkap</button>
    <button onclick="stopFullTest()" id="btn-stop" disabled>⏹ Stop</button>
    <pre id="full-out">Tunggu step 1 & 2 dulu...</pre>
  </div>

  <div class="section">
    <h3>Live Log</h3>
    <div id="log"></div>
  </div>

  <script>
  let gotToken = null;
  let wsTest = null;
  let fullSocket = null;
  let fullAudioCtx = null;
  let fullStream = null;
  let fullProcessor = null;

  function log(msg, cls = 'info') {
    const d = document.getElementById('log');
    const line = document.createElement('div');
    line.className = 'log-line ' + cls;
    line.textContent = new Date().toISOString().slice(11,19) + ' ' + msg;
    d.appendChild(line);
    d.scrollTop = d.scrollHeight;
    console.log(msg);
  }

  async function testToken() {
    const out = document.getElementById('token-out');
    out.textContent = 'Meminta token...';
    log('Requesting token from api/gemini-live-token.php...');
    try {
      const r = await fetch('api/gemini-live-token.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: '{}'
      });
      const text = await r.text();
      out.textContent = 'HTTP ' + r.status + ':\n' + text;
      let data;
      try { data = JSON.parse(text); } catch (e) { 
        out.textContent += '\n\n⛔ Bukan JSON valid: ' + e.message;
        log('Token response not JSON: ' + text.slice(0,200), 'err');
        return;
      }
      if (data.token) {
        gotToken = data.token;
        log('✅ Token berhasil: ' + data.token.slice(0,40) + '...', 'ok');
        document.getElementById('btn-ws').disabled = false;
        document.getElementById('btn-full').disabled = false;
        out.textContent = '✅ Token OK!\n' + text;
      } else {
        log('❌ Token gagal: ' + JSON.stringify(data), 'err');
        out.textContent = '❌ Gagal:\n' + text;
      }
    } catch (e) {
      out.textContent = '❌ Fetch error: ' + e.message;
      log('Fetch error: ' + e.message, 'err');
    }
  }

  async function testWS() {
    if (!gotToken) { log('No token!', 'err'); return; }
    const out = document.getElementById('ws-out');
    out.textContent = 'Connecting...';
    const wsUrl = 'wss://generativelanguage.googleapis.com/ws/google.ai.generativelanguage.v1beta.GenerativeService.BidiGenerateContentConstrained?access_token=' + encodeURIComponent(gotToken);
    log('Opening WebSocket to Gemini Live...', 'info');
    wsTest = new WebSocket(wsUrl);
    wsTest.onopen = () => {
      log('✅ WebSocket connected! Sending setup...', 'ok');
      wsTest.send(JSON.stringify({
        setup: {
          model: 'models/gemini-3.8-live',
          generationConfig: {
            responseModalities: ['AUDIO'],
            speechConfig: { voiceConfig: { prebuiltVoiceConfig: { voiceName: 'Leda' } } }
          },
          systemInstruction: { parts: [{ text: 'Kamu adalah Mika. Jawab singkat ya.' }] }
        }
      }));
    };
    wsTest.onmessage = async (ev) => {
      const txt = ev.data instanceof Blob ? await ev.data.text() : ev.data;
      log('WS msg: ' + txt.slice(0, 120), 'ok');
      let p;
      try { p = JSON.parse(txt); } catch(e) { return; }
      if (p.setupComplete) {
        out.textContent = '✅ Setup complete! WebSocket OK\nSending test text message...';
        wsTest.send(JSON.stringify({
          clientContent: {
            turns: [{ role: 'user', parts: [{ text: 'Halo Mika! Suara kamu bagaimana?' }] }],
            turnComplete: true
          }
        }));
      } else if (p.serverContent?.modelTurn) {
        const parts = p.serverContent.modelTurn.parts || [];
        for (const part of parts) {
          if (part.inlineData?.mimeType?.includes('audio')) {
            log('🔊 Audio chunk received! ' + part.inlineData.data.length + ' bytes base64', 'ok');
            out.textContent = '✅ Mika merespons dengan AUDIO! WebSocket berfungsi. 🎉\nSekarang test mic...';
            playBase64Audio(part.inlineData.data);
          }
        }
      } else if (p.serverContent?.turnComplete) {
        log('Turn complete!', 'ok');
      }
    };
    wsTest.onerror = (e) => {
      log('❌ WS error: ' + JSON.stringify(e), 'err');
      out.textContent = '❌ WebSocket error!';
    };
    wsTest.onclose = (e) => {
      log('WS closed: code=' + e.code + ' reason=' + e.reason, e.code===1000 ? 'ok' : 'err');
      if (e.code !== 1000) out.textContent = '❌ WS closed: ' + e.code + ' ' + e.reason;
    };
  }

  async function playBase64Audio(b64) {
    try {
      const ctx = new AudioContext({ sampleRate: 24000 });
      const binary = atob(b64);
      const bytes = new Uint8Array(binary.length);
      for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
      const samples = bytes.length / 2;
      const floats = new Float32Array(samples);
      const view = new DataView(bytes.buffer);
      for (let i = 0; i < samples; i++) floats[i] = view.getInt16(i * 2, true) / 32768;
      const buf = ctx.createBuffer(1, samples, 24000);
      buf.copyToChannel(floats, 0);
      const src = ctx.createBufferSource();
      src.buffer = buf;
      src.connect(ctx.destination);
      src.start();
      log('🔊 Playing audio chunk!', 'ok');
    } catch (e) {
      log('Audio play error: ' + e.message, 'err');
    }
  }

  async function testMic() {
    const out = document.getElementById('mic-out');
    log('Requesting mic permission...', 'info');
    try {
      const stream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
      const tracks = stream.getAudioTracks();
      log('✅ Mic OK: ' + tracks[0].label, 'ok');
      out.textContent = '✅ Mikrofon berhasil!\nTrack: ' + tracks[0].label;
      stream.getTracks().forEach(t => t.stop());
    } catch (e) {
      log('❌ Mic error: ' + e.name + ': ' + e.message, 'err');
      out.textContent = '❌ ' + e.name + ': ' + e.message;
    }
  }

  async function startFullTest() {
    if (!gotToken) { log('No token for full test!', 'err'); return; }
    const out = document.getElementById('full-out');
    document.getElementById('btn-stop').disabled = false;
    log('=== STARTING FULL VOICE TEST ===', 'info');

    // 1. AudioContext
    fullAudioCtx = new AudioContext({ latencyHint: 'interactive' });
    if (fullAudioCtx.state === 'suspended') await fullAudioCtx.resume();
    log('AudioContext state: ' + fullAudioCtx.state, 'ok');

    // 2. Mic
    try {
      fullStream = await navigator.mediaDevices.getUserMedia({
        audio: { channelCount: 1, echoCancellation: true, noiseSuppression: true },
        video: false
      });
      log('Mic stream OK', 'ok');
    } catch (e) {
      log('Mic FAILED: ' + e.message, 'err');
      out.textContent = '❌ Mic: ' + e.message;
      return;
    }

    // 3. WebSocket
    const newToken = await (async () => {
      const r = await fetch('api/gemini-live-token.php', {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: '{}'
      });
      const d = await r.json();
      return d.token;
    })();
    if (!newToken) { log('No fresh token!', 'err'); return; }

    const wsUrl = 'wss://generativelanguage.googleapis.com/ws/google.ai.generativelanguage.v1beta.GenerativeService.BidiGenerateContentConstrained?access_token=' + encodeURIComponent(newToken);
    fullSocket = new WebSocket(wsUrl);
    let setupDone = false;
    let playbackCursor = 0;
    const activeSources = new Set();

    const analyser = fullAudioCtx.createAnalyser();
    analyser.fftSize = 512;
    const gain = fullAudioCtx.createGain();
    analyser.connect(gain);
    gain.connect(fullAudioCtx.destination);

    function playChunk(b64) {
      const binary = atob(b64);
      const bytes = new Uint8Array(binary.length);
      for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
      const samples = bytes.length / 2;
      if (!samples) return;
      const floats = new Float32Array(samples);
      const view = new DataView(bytes.buffer);
      for (let i = 0; i < samples; i++) floats[i] = view.getInt16(i*2, true) / 32768;
      const buf = fullAudioCtx.createBuffer(1, samples, 24000);
      buf.copyToChannel(floats, 0);
      const src = fullAudioCtx.createBufferSource();
      src.buffer = buf;
      src.connect(analyser);
      const startAt = Math.max(fullAudioCtx.currentTime + 0.015, playbackCursor);
      playbackCursor = startAt + buf.duration;
      activeSources.add(src);
      src.onended = () => activeSources.delete(src);
      src.start(startAt);
    }

    fullSocket.onopen = () => {
      log('Full test WS connected!', 'ok');
      out.textContent = 'Menghubungkan ke Gemini Live...';
      fullSocket.send(JSON.stringify({
        setup: {
          model: 'models/gemini-3.8-live',
          generationConfig: {
            responseModalities: ['AUDIO'],
            speechConfig: { voiceConfig: { prebuiltVoiceConfig: { voiceName: 'Leda' } } }
          },
          systemInstruction: { parts: [{ text: 'Kamu adalah Mika, teman belajar AI. Jawab dalam Bahasa Indonesia.' }] }
        }
      }));
    };

    fullSocket.onmessage = async (ev) => {
      const txt = ev.data instanceof Blob ? await ev.data.text() : ev.data;
      let p; try { p = JSON.parse(txt); } catch(e) { return; }

      if (p.setupComplete && !setupDone) {
        setupDone = true;
        log('✅ Gemini Live siap! Sekarang bicara...', 'ok');
        out.textContent = '✅ TERHUBUNG! Sekarang bicara ke mikrofon...';

        // Start mic streaming
        const micSrc = fullAudioCtx.createMediaStreamSource(fullStream);
        fullProcessor = fullAudioCtx.createScriptProcessor(2048, 1, 1);
        const silence = fullAudioCtx.createGain();
        silence.gain.value = 0;

        fullProcessor.onaudioprocess = (evAudio) => {
          if (!fullSocket || fullSocket.readyState !== WebSocket.OPEN) return;
          if (activeSources.size > 0) return; // Don't send while Mika is speaking
          const mono = evAudio.inputBuffer.getChannelData(0);
          const ratio = fullAudioCtx.sampleRate / 16000;
          const len = Math.floor(mono.length / ratio);
          const down = new Float32Array(len);
          for (let i = 0; i < len; i++) {
            const pos = i * ratio;
            const l = Math.floor(pos), r = Math.min(l+1, mono.length-1);
            down[i] = mono[l] * (1-(pos-l)) + mono[r] * (pos-l);
          }
          const pcm = new ArrayBuffer(down.length * 2);
          const view = new DataView(pcm);
          for (let i = 0; i < down.length; i++) {
            const c = Math.max(-1, Math.min(1, down[i]));
            view.setInt16(i*2, c < 0 ? c*0x8000 : c*0x7fff, true);
          }
          const bytes = new Uint8Array(pcm);
          let bin = '';
          for (let i = 0; i < bytes.length; i += 32768)
            bin += String.fromCharCode(...bytes.subarray(i, Math.min(i+32768, bytes.length)));
          const data = btoa(bin);
          fullSocket.send(JSON.stringify({
            realtimeInput: {
              mediaChunks: [{ mimeType: 'audio/pcm;rate=16000', data }]
            }
          }));
        };

        micSrc.connect(fullProcessor);
        fullProcessor.connect(silence);
        silence.connect(fullAudioCtx.destination);
        log('Mic streaming started. Bicara sekarang!', 'ok');
      }

      if (p.serverContent?.modelTurn) {
        const parts = p.serverContent.modelTurn.parts || [];
        for (const part of parts) {
          if (part.inlineData?.mimeType?.includes('audio')) {
            log('🔊 Mika menjawab! Playing audio...', 'ok');
            out.textContent = '🔊 Mika sedang bicara!';
            playChunk(part.inlineData.data);
          }
        }
      }

      if (p.serverContent?.turnComplete) {
        log('Turn complete - siap mendengar lagi', 'ok');
        out.textContent = '✅ Mika selesai bicara. Bicara lagi ke mikrofon!';
      }
    };

    fullSocket.onerror = (e) => { log('Full test WS error!', 'err'); };
    fullSocket.onclose = (e) => { log('Full test WS closed: ' + e.code + ' ' + e.reason, e.code===1000?'ok':'err'); };
  }

  function stopFullTest() {
    if (fullProcessor) { try { fullProcessor.disconnect(); } catch(e){} fullProcessor = null; }
    if (fullStream) { fullStream.getTracks().forEach(t=>t.stop()); fullStream = null; }
    if (fullSocket) { try { fullSocket.close(1000, 'User stop'); } catch(e){} fullSocket = null; }
    if (fullAudioCtx) { try { fullAudioCtx.close(); } catch(e){} fullAudioCtx = null; }
    document.getElementById('btn-stop').disabled = true;
    document.getElementById('full-out').textContent = 'Test dihentikan.';
    log('Full test stopped.', 'warn');
  }
  </script>
</body>
</html>
