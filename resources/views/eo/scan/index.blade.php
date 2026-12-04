@extends('layouts.eo')
@section('title', 'Scan Barcode')
@section('content')
  <div class="mx-auto max-w-xl">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold">Scan Barcode</h1>
      <p class="text-sm text-gray-600">Masuk hari ini: <strong id="count">{{ $todayCount }}</strong></p>
    </div>

    <div id="panel" class="mt-4 rounded-2xl border-2 border-gray-200 bg-white p-6 text-center transition-colors" role="status" aria-live="assertive">
      <p id="title" class="text-2xl font-extrabold text-gray-400">Siap memindai</p>
      <p id="message" class="mt-2 text-gray-500">Arahkan kamera ke QR tiket, atau ketik/scan kode di bawah.</p>
      <dl id="detail" class="mt-4 hidden space-y-1 text-left text-sm"></dl>
    </div>

    <form id="manual" class="mt-4 flex gap-2" autocomplete="off">
      <input id="code" class="input" placeholder="Kode tiket / hasil scanner eksternal" aria-label="Kode tiket" autofocus autocapitalize="off" spellcheck="false">
      <button class="btn btn-primary">Cek</button>
    </form>

    <div class="mt-4">
      <button type="button" id="cam-btn" class="btn btn-ghost w-full">Aktifkan kamera</button>
      <div id="cam" class="mt-3 hidden overflow-hidden rounded-2xl bg-black"><video id="video" class="w-full" playsinline muted></video></div>
      <canvas id="canvas" class="hidden"></canvas>
    </div>

    <h2 class="mt-8 font-bold">Riwayat scan</h2>
    <ul id="log" class="mt-2 space-y-1 text-sm"></ul>
  </div>

  <script>
    (function () {
      var url = @json(route('eo.scan.check')), csrf = document.querySelector('meta[name=csrf-token]').content;
      var panel = document.getElementById('panel'), title = document.getElementById('title'), msg = document.getElementById('message');
      var detail = document.getElementById('detail'), log = document.getElementById('log'), count = document.getElementById('count');
      var input = document.getElementById('code'), busy = false, lastCode = '', lastAt = 0;
      var styles = {
        valid: ['border-emerald-500 bg-emerald-50', 'text-emerald-700'],
        used: ['border-red-500 bg-red-50', 'text-red-700'],
        wrong_day: ['border-amber-500 bg-amber-50', 'text-amber-700'],
        invalid: ['border-red-500 bg-red-50', 'text-red-700']
      };
      var all = ['border-gray-200','bg-white','border-emerald-500','bg-emerald-50','border-red-500','bg-red-50','border-amber-500','bg-amber-50'];

      var audio;
      function beep(freqs) {
        try {
          audio = audio || new (window.AudioContext || window.webkitAudioContext)();
          var t = audio.currentTime;
          freqs.forEach(function (f, i) {
            var o = audio.createOscillator(), g = audio.createGain();
            o.frequency.value = f; o.connect(g); g.connect(audio.destination);
            g.gain.setValueAtTime(0.25, t + i * 0.18); g.gain.exponentialRampToValueAtTime(0.001, t + i * 0.18 + 0.16);
            o.start(t + i * 0.18); o.stop(t + i * 0.18 + 0.17);
          });
        } catch (e) {}
      }

      function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

      function show(r) {
        var st = styles[r.result] || styles.invalid;
        panel.classList.remove.apply(panel.classList, all);
        panel.classList.add.apply(panel.classList, st[0].split(' '));
        title.className = 'text-2xl font-extrabold ' + st[1];
        title.textContent = r.title; msg.textContent = r.message; msg.className = 'mt-2 ' + st[1];
        var t = r.ticket;
        if (t) {
          detail.classList.remove('hidden');
          detail.innerHTML = [['Pemesan', t.buyer], ['Event', t.event], ['Tiket', t.type], ['Berlaku', t.valid_for], ['Sumber', t.source]]
            .map(function (p) { return '<div class="flex justify-between gap-3"><dt class="text-gray-500">' + p[0] + '</dt><dd class="text-right font-medium">' + esc(p[1]) + '</dd></div>'; }).join('')
            + (t.history && t.history.length ? '<div class="pt-1 text-xs text-gray-500">' + t.history.map(esc).join(' • ') + '</div>' : '');
        } else { detail.classList.add('hidden'); detail.innerHTML = ''; }

        var li = document.createElement('li');
        li.className = 'rounded-lg px-3 py-1 ' + (r.result === 'valid' ? 'bg-emerald-50 text-emerald-800' : r.result === 'wrong_day' ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-800');
        li.textContent = new Date().toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit'}) + ' • ' + r.title + (t ? ' • ' + t.code : '');
        log.prepend(li); while (log.children.length > 12) log.lastChild.remove();

        if (r.result === 'valid') { count.textContent = (parseInt(count.textContent, 10) || 0) + 1; beep([880, 1320]); if (navigator.vibrate) navigator.vibrate(80); }
        else { beep(r.result === 'wrong_day' ? [440, 440] : [220, 180, 220]); if (navigator.vibrate) navigator.vibrate([150, 80, 150]); }
      }

      async function check(code) {
        code = (code || '').trim();
        if (!code || busy) return;
        var now = Date.now();
        if (code === lastCode && now - lastAt < 2500) return; // camera sees the same QR for several frames
        busy = true; lastCode = code; lastAt = now;
        try {
          var res = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ code: code }) });
          if (!res.ok) throw new Error(res.status);
          show(await res.json());
        } catch (e) {
          show({ result: 'invalid', title: 'Gagal Menghubungi Server', message: 'Periksa koneksi internet lalu scan ulang.', ticket: null });
          lastCode = '';
        } finally { busy = false; }
      }

      document.getElementById('manual').addEventListener('submit', function (e) {
        e.preventDefault(); var c = input.value; input.value = ''; lastCode = ''; check(c); input.focus();
      });

      // Camera: native BarcodeDetector where available, jsQR as fallback (iOS Safari).
      var stream, timer, detector, jsqrLoaded = false;
      var video = document.getElementById('video'), canvas = document.getElementById('canvas'), ctx = canvas.getContext('2d', { willReadFrequently: true });
      var camBtn = document.getElementById('cam-btn'), cam = document.getElementById('cam');

      function loadJsQr() {
        return new Promise(function (ok, fail) {
          if (window.jsQR) return ok();
          var s = document.createElement('script');
          s.src = 'https://cdnjs.cloudflare.com/ajax/libs/jsQR/1.4.0/jsQR.min.js'; s.onload = ok; s.onerror = fail; document.head.appendChild(s);
        });
      }

      async function scanFrame() {
        if (video.readyState < 2) return;
        try {
          if (detector) {
            var found = await detector.detect(video);
            if (found.length) check(found[0].rawValue);
          } else if (window.jsQR) {
            canvas.width = video.videoWidth; canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0);
            var d = ctx.getImageData(0, 0, canvas.width, canvas.height);
            var q = jsQR(d.data, d.width, d.height);
            if (q) check(q.data);
          }
        } catch (e) {}
      }

      function stopCam() {
        clearInterval(timer); if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
        stream = null; cam.classList.add('hidden'); camBtn.textContent = 'Aktifkan kamera';
      }

      camBtn.addEventListener('click', async function () {
        if (stream) return stopCam();
        try {
          if ('BarcodeDetector' in window) detector = new BarcodeDetector({ formats: ['qr_code'] }); else await loadJsQr();
          stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
          video.srcObject = stream; await video.play();
          cam.classList.remove('hidden'); camBtn.textContent = 'Matikan kamera';
          timer = setInterval(scanFrame, 200);
        } catch (e) {
          show({ result: 'invalid', title: 'Kamera Tidak Tersedia', message: 'Izinkan akses kamera (perlu HTTPS), atau pakai input kode manual.', ticket: null });
        }
      });
      window.addEventListener('pagehide', stopCam);
    })();
  </script>
@endsection
