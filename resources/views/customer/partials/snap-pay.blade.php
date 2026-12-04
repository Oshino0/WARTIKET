{{-- Midtrans Snap popup. Forms marked [data-snap-pay] ask the backend for a token (JSON) and open window.snap.pay().
     Without JS the same form still works: the backend redirects to the hosted Snap page. --}}
@if (config('midtrans.client_key'))
  <script src="{{ config('midtrans.snap_js_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
  <script>
    (function () {
      var csrf = document.querySelector('meta[name="csrf-token"]')?.content;

      document.querySelectorAll('form[data-snap-pay]').forEach(function (form) {
        var button = form.querySelector('button');
        var notice = document.createElement('p');
        notice.className = 'mt-2 text-sm text-red-600';
        notice.setAttribute('role', 'alert');
        notice.hidden = true;
        form.appendChild(notice);

        function busy(on) { if (button) button.disabled = on; }
        function fail(message) { notice.textContent = message; notice.hidden = false; busy(false); }

        form.addEventListener('submit', function (event) {
          if (!window.snap) return; // snap.js blocked or still loading: fall back to the normal redirect
          event.preventDefault();
          notice.hidden = true;
          busy(true);

          fetch(form.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
          })
            .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
            .then(function (r) {
              if (!r.ok) {
                var errors = r.data && r.data.errors ? Object.values(r.data.errors)[0] : null;
                return fail((errors && errors[0]) || (r.data && r.data.message) || 'Pembayaran belum bisa dibuat. Coba lagi sebentar lagi.');
              }
              var d = r.data;
              if (!d.token) { window.location.href = d.redirect_url; return; } // e.g. an older iPaymu attempt

              // The UI callbacks only navigate. Final status comes from the verified Midtrans notification.
              window.snap.pay(d.token, {
                onSuccess: function () { window.location.href = d.return_url; },
                onPending: function () { window.location.href = d.return_url; },
                onError: function () { fail('Pembayaran gagal diproses. Silakan coba lagi.'); },
                onClose: function () { busy(false); },
              });
            })
            .catch(function () { fail('Tidak bisa terhubung ke server. Periksa koneksi lalu coba lagi.'); });
        });
      });
    })();
  </script>
@endif
