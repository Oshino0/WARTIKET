@php
  $user = auth()->user();
  $scanLayout = $user->isAdmin() ? 'layouts.admin' : ($user->isOfficer() ? 'layouts.app' : 'layouts.eo');
  $scanPrefix = $user->isAdmin() ? 'admin' : ($user->isOfficer() ? 'officer' : 'eo');
  $scanCheck = route($scanPrefix . '.scan.check');
  $scanManifest = route($scanPrefix . '.scan.manifest');
  $scanSync = route($scanPrefix . '.scan.sync');
@endphp
@extends($scanLayout)
@section('title', 'Scan Barcode')
@section('content')
  <div class="mx-auto max-w-xl">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold">Scan Barcode</h1>
      <p class="text-sm text-gray-600">Masuk hari ini: <strong id="count">{{ $todayCount }}</strong></p>
    </div>

    <div class="mt-4">
      <div id="cam" class="relative mb-2 hidden overflow-hidden rounded-2xl bg-black">
        <video id="video" class="aspect-square max-h-[55vh] w-full object-cover" playsinline muted></video>
        <div class="pointer-events-none absolute inset-0 m-auto h-3/5 w-3/5 rounded-2xl border-4 border-white/80" aria-hidden="true"></div>
      </div>
      <p id="cam-hint" class="mb-2 flex aspect-[4/3] items-center justify-center rounded-2xl border-2 border-dashed border-violet-300 bg-white p-6 text-center text-gray-500">Aktifkan kamera, lalu arahkan ke QR tiket.</p>
      <button type="button" id="cam-btn" class="btn btn-primary min-h-[52px] w-full !text-base">Aktifkan kamera</button>
      <canvas id="canvas" class="hidden"></canvas>
    </div>

    <div id="pop" class="fixed inset-0 z-[60] hidden items-end justify-center bg-black/60 p-4 sm:items-center">
      <div id="panel" class="max-h-[85vh] w-full max-w-md overflow-y-auto rounded-3xl border-4 border-gray-200 bg-white p-6 text-center shadow-2xl" role="alertdialog" aria-labelledby="title" aria-describedby="message">
        <p id="icon" class="text-6xl font-black leading-none" aria-hidden="true"></p>
        <p id="title" class="mt-2 text-2xl font-extrabold"></p>
        <p id="message" class="mt-2"></p>
        <dl id="detail" class="mt-4 hidden space-y-1 text-left text-sm"></dl>
        <button type="button" id="pop-close" class="btn btn-primary mt-4 min-h-[52px] w-full !text-base">Scan berikutnya</button>
      </div>
    </div>

    <form id="manual" class="mt-4 flex gap-2" autocomplete="off">
      <input id="code" class="input" placeholder="Kode tiket / hasil scanner eksternal" aria-label="Kode tiket" autocapitalize="off" spellcheck="false">
      <button class="btn btn-primary">Cek</button>
    </form>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-gray-100 px-4 py-2 text-xs text-gray-600">
      <span id="net" role="status">Memeriksa koneksi…</span>
      <span id="offline-info">Data offline: belum ada</span>
      <button type="button" id="refresh-offline" class="font-semibold text-brand hover:underline">Perbarui data offline</button>
    </div>
    <div id="conflicts" class="mt-2 hidden rounded-xl bg-red-50 px-4 py-2 text-xs text-red-800" role="alert"></div>

    <h2 class="mt-8 font-bold">Riwayat scan</h2>
    <ul id="log" class="mt-2 space-y-1 text-sm"></ul>
    <p class="mt-2 text-sm text-gray-500 [#log:not(:empty)~&]:hidden">Belum ada scan.</p>
  </div>

  <script>
    (function () {
      var url = @json($scanCheck), csrf = document.querySelector('meta[name=csrf-token]').content;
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

      var pop = document.getElementById('pop'), popTimer;
      function popOpen() { return !pop.classList.contains('hidden'); }
      function closePop() {
        clearTimeout(popTimer); pop.classList.add('hidden'); pop.classList.remove('flex');
        lastAt = Date.now(); // QR yang sama masih di depan kamera: beri jeda dulu
      }
      document.getElementById('pop-close').addEventListener('click', closePop);
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && popOpen()) closePop(); });

      function show(r) {
        clearTimeout(popTimer); pop.classList.remove('hidden'); pop.classList.add('flex');
        document.getElementById('icon').textContent = r.result === 'valid' ? '✓' : r.result === 'wrong_day' ? '!' : '✕';
        document.getElementById('icon').className = 'text-6xl font-black leading-none ' + (styles[r.result] || styles.invalid)[1];
        // Tiket valid menutup sendiri agar antrean jalan; yang bermasalah menunggu ditutup petugas.
        if (r.result === 'valid') popTimer = setTimeout(closePop, 2500);
        var st = styles[r.result] || styles.invalid;
        panel.classList.remove.apply(panel.classList, all);
        panel.classList.add.apply(panel.classList, st[0].split(' '));
        title.className = 'text-2xl font-extrabold ' + st[1];
        title.textContent = r.title; msg.textContent = r.message; msg.className = 'mt-2 ' + st[1];
        var t = r.ticket;
        if (t) {
          detail.classList.remove('hidden');
          detail.innerHTML = [['Pemesan', t.buyer], ['Event', t.event], ['Tiket', t.type], ['Jumlah', (t.quantity || 1) + ' orang'], ['Berlaku', t.valid_for], ['Sumber', t.source]]
            .map(function (p) { return '<div class="flex justify-between gap-4"><dt class="text-gray-500">' + p[0] + '</dt><dd class="text-right font-medium">' + esc(p[1]) + '</dd></div>'; }).join('')
            + (t.history && t.history.length ? '<div class="pt-1 text-xs text-gray-500">' + t.history.map(esc).join(' • ') + '</div>' : '');
        } else { detail.classList.add('hidden'); detail.innerHTML = ''; }

        var li = document.createElement('li');
        li.className = 'rounded-lg px-4 py-1 ' + (r.result === 'valid' ? 'bg-emerald-50 text-emerald-800' : r.result === 'wrong_day' ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-800');
        li.textContent = new Date().toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit'}) + ' • ' + r.title + (t ? ' • ' + t.code : '');
        log.prepend(li); while (log.children.length > 12) log.lastChild.remove();

        if (r.result === 'valid') { count.textContent = (parseInt(count.textContent, 10) || 0) + ((t && t.quantity) || 1); beep([880, 1320]); if (navigator.vibrate) navigator.vibrate(80); }
        else { beep(r.result === 'wrong_day' ? [440, 440] : [220, 180, 220]); if (navigator.vibrate) navigator.vibrate([150, 80, 150]); }
      }

      // ---------- Offline store (IndexedDB): today's admissible tickets + queue of scans not yet synced ----------
      var dbp;
      function idb() {
        return dbp = dbp || new Promise(function (ok, fail) {
          var r = indexedDB.open('eo-scan', 1);
          r.onupgradeneeded = function () {
            var d = r.result;
            d.createObjectStore('tickets', { keyPath: 't' }).createIndex('cu', 'cu');
            d.createObjectStore('queue', { keyPath: 'q', autoIncrement: true });
            d.createObjectStore('meta');
          };
          r.onsuccess = function () { ok(r.result); };
          r.onerror = function () { fail(r.error); };
        });
      }
      function run(store, mode, fn) {
        return idb().then(function (d) {
          return new Promise(function (ok, fail) {
            var t = d.transaction(store, mode), res = fn(t.objectStore(store), t);
            t.oncomplete = function () { ok(res && 'result' in res ? res.result : undefined); };
            t.onerror = t.onabort = function () { fail(t.error); };
          });
        });
      }
      function reqP(r) { return new Promise(function (ok, fail) { r.onsuccess = function () { ok(r.result); }; r.onerror = function () { fail(r.error); }; }); }
      function getAll(store) { return idb().then(function (d) { return reqP(d.transaction(store).objectStore(store).getAll()); }); }
      function countOf(store) { return idb().then(function (d) { return reqP(d.transaction(store).objectStore(store).count()); }); }
      function getMeta(k) { return idb().then(function (d) { return reqP(d.transaction('meta').objectStore('meta').get(k)); }); }
      function findLocal(code) {
        return idb().then(function (d) {
          var st = d.transaction('tickets').objectStore('tickets');
          return reqP(st.get(code)).then(function (hit) { return hit || reqP(st.index('cu').get(code.toUpperCase())); });
        });
      }
      function putLocal(rec) { return run('tickets', 'readwrite', function (st) { st.put(rec); }); }

      var netEl = document.getElementById('net'), infoEl = document.getElementById('offline-info'), conflictsEl = document.getElementById('conflicts');
      var hasManifest = false, syncing = false, refreshing = false;

      async function renderStatus() {
        var q = await countOf('queue').catch(function () { return 0; });
        netEl.textContent = (navigator.onLine ? 'Online' : 'Offline – memakai data tersimpan') + (q ? ' • ' + q + ' scan menunggu sinkron' : '');
        netEl.className = navigator.onLine ? '' : 'font-semibold text-amber-700';
        var meta = await getMeta('info').catch(function () { return null; });
        infoEl.textContent = meta ? 'Data offline: ' + meta.count + ' tiket • ' + meta.at : 'Data offline: belum ada';
        hasManifest = !!meta;
      }

      async function loadManifest() {
        if (refreshing || !navigator.onLine) return;
        refreshing = true; infoEl.textContent = 'Mengunduh data offline…';
        try {
          var rows = [], after = 0, today = null;
          do {
            var res = await fetch(@json($scanManifest) + '?after=' + after, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error(res.status);
            var j = await res.json(); today = j.today;
            j.tickets.forEach(function (t) { t.cu = String(t.c).toUpperCase(); rows.push(t); });
            after = j.next;
          } while (after);

          // Scans still waiting in the queue must stay marked as used after a refresh.
          var queued = await getAll('queue'), byToken = {};
          queued.forEach(function (x) { byToken[x.code] = x.hm; });
          rows.forEach(function (t) { if (!t.u && byToken[t.t]) t.u = byToken[t.t]; });

          await run('tickets', 'readwrite', function (st) { st.clear(); rows.forEach(function (r) { st.put(r); }); });
          await run('meta', 'readwrite', function (st) {
            st.put({ today: today, count: rows.length, at: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }, 'info');
          });
        } catch (e) { /* keep the previous data; the strip shows its age */ }
        refreshing = false; renderStatus();
      }

      async function syncQueue() {
        if (syncing || !navigator.onLine) return;
        syncing = true;
        try {
          var items = (await getAll('queue')).slice(0, 100);
          if (items.length) {
            var res = await fetch(@json($scanSync), {
              method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
              body: JSON.stringify({ scans: items.map(function (x) { return { code: x.code, scanned_at: x.at }; }) })
            });
            if (!res.ok) throw new Error(res.status);
            var out = (await res.json()).results;
            await run('queue', 'readwrite', function (st) { items.forEach(function (x) { st.delete(x.q); }); });
            var bad = out.filter(function (r) { return r.result !== 'valid'; });
            if (bad.length) {
              conflictsEl.classList.remove('hidden');
              conflictsEl.innerHTML = '<strong>' + bad.length + ' scan offline ditolak server</strong> (mis. tiket sudah dipakai di gate lain):<br>'
                + bad.map(function (r) { return esc(r.code) + ' – ' + esc(r.message); }).join('<br>');
            }
          }
        } catch (e) { /* try again on the next tick */ }
        syncing = false; renderStatus();
        if ((await countOf('queue').catch(function () { return 0; })) > 0 && navigator.onLine) setTimeout(syncQueue, 1500);
      }

      async function offlineCheck(code) {
        if (!hasManifest) {
          return { result: 'invalid', title: 'Tidak Ada Data Offline', message: 'Koneksi terputus dan data offline belum diunduh. Sambungkan internet lalu tekan "Perbarui data offline".', ticket: null };
        }
        var rec = await findLocal(code);
        if (!rec) {
          return { result: 'invalid', title: 'Tidak Valid (Offline)', message: 'Kode tidak ada di daftar tiket hari ini: salah hari, belum lunas, atau bukan event ini.', ticket: null };
        }
        var info = { code: rec.c, quantity: rec.q || 1, buyer: rec.b, event: rec.e, type: rec.y, valid_for: rec.v, source: rec.s + ' • offline', history: [] };
        if (rec.u) return { result: 'used', title: 'Tiket Sudah Dipakai', message: 'Tiket Sudah Dipakai pada pukul ' + rec.u + '.', ticket: info };

        var now = new Date(), hm = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace('.', ':');
        rec.u = hm; await putLocal(rec);
        await run('queue', 'readwrite', function (st) { st.add({ code: rec.t, at: now.toISOString(), hm: hm }); });
        return { result: 'valid', title: 'Valid – Silakan Masuk', message: (rec.q || 1) + ' orang masuk. Check-in offline pukul ' + hm + '. Akan disinkronkan saat online.', ticket: info };
      }

      async function markLocalUsed(ticketCode) {
        try {
          var rec = await findLocal(ticketCode);
          if (rec && !rec.u) { rec.u = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace('.', ':'); await putLocal(rec); }
        } catch (e) {}
      }

      async function check(code) {
        code = (code || '').trim();
        if (!code || busy) return;
        var now = Date.now();
        if (code === lastCode && now - lastAt < 2500) return; // camera sees the same QR for several frames
        busy = true; lastCode = code; lastAt = now;
        try {
          var result = null;
          if (navigator.onLine) {
            try {
              var ctl = new AbortController(), timer = setTimeout(function () { ctl.abort(); }, 4000);
              var res = await fetch(url, { method: 'POST', signal: ctl.signal, headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ code: code }) });
              clearTimeout(timer);
              if (res.status === 401 || res.status === 419) {
                result = { result: 'invalid', title: 'Sesi Berakhir', message: 'Muat ulang halaman dan login kembali.', ticket: null };
              } else if (res.ok) {
                result = await res.json();
                if (result.result === 'valid' && result.ticket) markLocalUsed(result.ticket.code);
              }
            } catch (e) { /* network failure or timeout: fall through to the offline copy */ }
          }
          if (!result) { result = await offlineCheck(code); lastCode = ''; }
          show(result); renderStatus();
        } catch (e) {
          show({ result: 'invalid', title: 'Gagal Memproses', message: 'Scan ulang atau gunakan input kode manual.', ticket: null });
          lastCode = '';
        } finally { busy = false; }
      }

      document.getElementById('refresh-offline').addEventListener('click', function () { loadManifest().then(syncQueue); });
      window.addEventListener('online', function () { renderStatus(); syncQueue().then(loadManifest); });
      window.addEventListener('offline', renderStatus);
      setInterval(function () { syncQueue(); }, 20000);
      setInterval(function () { if (!busy) loadManifest(); }, 300000);
      // Do not leave ticket tokens on a shared device after logout.
      document.querySelectorAll('form[action$="/logout"]').forEach(function (f) {
        f.addEventListener('submit', function () { try { indexedDB.deleteDatabase('eo-scan'); } catch (e) {} });
      });
      // Yesterday's list is useless today: drop it when the date changed.
      getMeta('info').then(function (m) { return m && m.today !== new Date().toLocaleDateString('sv-SE') ? run('tickets', 'readwrite', function (st) { st.clear(); }) : null; })
        .catch(function () {}).then(renderStatus).then(function () { return navigator.onLine ? syncQueue().then(loadManifest) : null; });

      document.getElementById('manual').addEventListener('submit', function (e) {
        e.preventDefault(); var c = input.value; input.value = ''; lastCode = ''; check(c); if (mouse) input.focus(); else input.blur();
      });

      // Keyboard HP tidak dibuka otomatis; di komputer kolom tetap fokus untuk scanner eksternal.
      var mouse = window.matchMedia('(pointer: fine)').matches;
      if (mouse) input.focus();
      var wake;

      // Camera: native BarcodeDetector where available, jsQR as fallback (iOS Safari).
      var stream, timer, detector, jsqrLoaded = false;
      var video = document.getElementById('video'), canvas = document.getElementById('canvas'), ctx = canvas.getContext('2d', { willReadFrequently: true });
      var camBtn = document.getElementById('cam-btn'), cam = document.getElementById('cam'), camHint = document.getElementById('cam-hint');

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
          if (popOpen()) return;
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
        stream = null; cam.classList.add('hidden'); if (wake) wake.release().catch(function () {}); wake = null; camBtn.textContent = 'Aktifkan kamera';
      }

      camBtn.addEventListener('click', async function () {
        if (stream) return stopCam();
        try {
          if ('BarcodeDetector' in window) detector = new BarcodeDetector({ formats: ['qr_code'] }); else await loadJsQr();
          stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
          video.srcObject = stream; await video.play();
          cam.classList.remove('hidden'); camHint.classList.add('hidden'); camBtn.textContent = 'Matikan kamera';
          timer = setInterval(scanFrame, 200);
          if (navigator.wakeLock) navigator.wakeLock.request('screen').then(function (w) { wake = w; }).catch(function () {});
        } catch (e) {
          show({ result: 'invalid', title: 'Kamera Tidak Tersedia', message: 'Izinkan akses kamera (perlu HTTPS), atau pakai input kode manual.', ticket: null });
        }
      });
      window.addEventListener('pagehide', stopCam);
    })();
  </script>
@endsection
