/* Tampilan HP untuk halaman EO: tombol menu, dan nama kolom untuk tabel yang berubah jadi kartu. */
document.addEventListener('DOMContentLoaded', () => {
  const button = document.querySelector('[data-menu-toggle]');
  const menu = button && document.getElementById(button.getAttribute('aria-controls'));
  const setMenu = (open) => {
    menu.classList.toggle('hidden', !open);
    document.body.classList.toggle('menu-open', open);
    button.setAttribute('aria-expanded', String(open));
  };
  button?.addEventListener('click', (e) => { e.stopPropagation(); setMenu(menu.classList.contains('hidden')); });
  menu?.querySelector('[data-menu-close]')?.addEventListener('click', () => setMenu(false));
  // Ketuk di luar laci atau tekan Esc untuk menutup, tanpa ikut mengeklik isi halaman.
  document.addEventListener('click', (e) => {
    if (!menu || menu.classList.contains('hidden') || menu.contains(e.target)) return;
    e.preventDefault(); e.stopPropagation(); setMenu(false);
  }, true);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && menu) setMenu(false); });

  // Filter panjang dilipat di HP, kecuali kolom cari.
  if (window.matchMedia('(max-width: 767px)').matches) {
    document.querySelectorAll('#main form[role=search]').forEach((form) => {
      const fields = [...form.querySelectorAll('select, input:not([type=hidden])')];
      const search = form.querySelector('input[name=q]');
      if (!search || fields.length < 3) return;
      [...form.children].forEach((el) => {
        if (el !== search && !el.contains(search) && el.type !== 'hidden' && !el.classList.contains('sr-only')) el.classList.add('folded');
      });
      const active = fields.some((f) => f !== search && f.value && f.type !== 'checkbox');
      const toggle = document.createElement('button');
      toggle.type = 'button';
      toggle.className = 'btn btn-ghost';
      toggle.textContent = active ? 'Filter (aktif)' : 'Filter';
      toggle.addEventListener('click', () => form.classList.toggle('open'));
      (search.parentElement === form ? search : search.parentElement).after(toggle);
      form.classList.add('fold');
    });
  }

  const main = document.getElementById('main');
  const label = () => main.querySelectorAll('table').forEach((table) => {
    const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
    if (!heads.length) return;
    table.classList.add('stack');
    table.querySelectorAll('tbody tr').forEach((tr) => [...tr.cells].forEach((td, i) => {
      if (td.colSpan === 1 && heads[i]) td.dataset.label = heads[i];
    }));
  });

  label();
  // live.js mengganti isi tabel tiap beberapa detik, jadi beri label lagi.
  new MutationObserver(label).observe(main, { childList: true, subtree: true });
});
