/* Update otomatis: ambil ulang halaman tiap 10 detik, ganti hanya bagian [data-live] yang berubah. */
document.addEventListener('DOMContentLoaded', () => {
  if (!document.querySelector('[data-live]')) return;

  const status = document.querySelector('[data-live-status]');
  const last = new Map(); // HTML dari server pada pengambilan sebelumnya
  let busy = false;

  // Jangan ganti bagian yang sedang dipakai (dropdown terbuka, catatan sedang diketik).
  const inUse = (el) => el.contains(document.activeElement)
    || [...el.querySelectorAll('input:not([type=hidden]), textarea')].some((i) => i.value !== i.defaultValue);

  const refresh = async () => {
    if (busy || document.hidden) return;
    busy = true;
    try {
      const res = await fetch(location.href, { cache: 'no-store' });
      if (res.redirected) { location.reload(); return; } // sesi habis
      if (!res.ok) throw new Error(res.status);
      const doc = new DOMParser().parseFromString(await res.text(), 'text/html');

      document.querySelectorAll('[data-live]').forEach((el) => {
        const key = el.dataset.live;
        const next = doc.querySelector(`[data-live="${key}"]`);
        if (!next || last.get(key) === next.innerHTML || inUse(el)) return;
        const pos = [...el.querySelectorAll('.table-scroll')].map((t) => [t.scrollTop, t.scrollLeft]);
        el.innerHTML = next.innerHTML;
        el.querySelectorAll('.table-scroll').forEach((t, i) => { if (pos[i]) [t.scrollTop, t.scrollLeft] = pos[i]; });
        last.set(key, next.innerHTML);
      });
      if (status) status.textContent = `Update otomatis · ${new Date().toLocaleTimeString('id-ID')}`;
    } catch (e) {
      if (status) status.textContent = 'Update otomatis terputus, mencoba lagi…';
    } finally {
      busy = false;
    }
  };

  setInterval(refresh, 10000);
  document.addEventListener('visibilitychange', refresh);
});
