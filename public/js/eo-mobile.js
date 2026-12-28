/* Tampilan HP untuk halaman EO: tombol menu, dan nama kolom untuk tabel yang berubah jadi kartu. */
document.addEventListener('DOMContentLoaded', () => {
  const button = document.querySelector('[data-menu-toggle]');
  button?.addEventListener('click', () => {
    const hidden = document.getElementById('eo-menu').classList.toggle('hidden');
    button.setAttribute('aria-expanded', String(!hidden));
  });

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
