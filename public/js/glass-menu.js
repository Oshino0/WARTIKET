/* Dropdown kaca di halaman Jelajahi: tutup otomatis, perbarui label, isian manual vs pilihan cepat. */
(() => {
  const menus = [...document.querySelectorAll('details[data-glass-menu]')];
  const close = (except) => menus.forEach((m) => { if (m !== except) m.open = false; });

  menus.forEach((menu) => {
    const current = menu.querySelector('[data-current]');
    menu.addEventListener('toggle', () => { if (menu.open) close(menu); });
    menu.addEventListener('change', (e) => {
      if (e.target.type !== 'radio') return;
      current.textContent = e.target.nextElementSibling.textContent;
      menu.querySelectorAll('.glass-menu-custom input').forEach((i) => { i.value = ''; });
    });
    menu.addEventListener('input', (e) => {
      if (e.target.type === 'radio') return;
      // Harga hanya boleh angka dan titik.
      if (e.target.inputMode === 'numeric') e.target.value = e.target.value.replace(/[^\d.]/g, '');
      menu.querySelectorAll('input[type=radio]').forEach((r) => { r.checked = false; });
      current.textContent = 'Atur sendiri';
    });
  });

  document.addEventListener('click', (e) => {
    const menu = e.target.closest('details[data-glass-menu]');
    close(menu);
    // detail 0 = pindah pakai tombol panah, daftar tetap terbuka
    if (menu && e.target.type === 'radio' && e.detail > 0) menu.open = false;
  });

  document.addEventListener('keydown', (e) => {
    const menu = menus.find((m) => m.open);
    if (!menu) return;
    const onOption = e.key === 'Enter' && e.target.type === 'radio';
    if (e.key !== 'Escape' && !onOption) return;
    e.preventDefault();
    menu.open = false;
    menu.querySelector('summary').focus();
  });
})();
