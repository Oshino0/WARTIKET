/* Dropdown kode negara: perbarui bendera yang terpilih dan tutup daftar. */
(() => {
  const open = () => document.querySelectorAll('details[data-phone-code][open]');

  document.addEventListener('change', (e) => {
    const box = e.target.closest('details[data-phone-code]');
    if (!box) return;
    const flag = box.querySelector('summary [data-flag]');
    flag.src = e.target.dataset.flag;
    flag.alt = e.target.dataset.country;
    box.querySelector('[data-dial]').textContent = `+${e.target.value}`;
  });

  document.addEventListener('click', (e) => {
    open().forEach((box) => {
      // detail 0 = dipilih dengan tombol panah, daftar tetap terbuka
      const picked = e.target.type === 'radio' && e.detail > 0;
      if (!box.contains(e.target) || picked) box.open = false;
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape' && e.key !== 'Enter') return;
    const box = e.target.closest('details[data-phone-code][open]');
    if (!box || e.target.tagName === 'SUMMARY') return;
    e.preventDefault(); // Enter jangan sampai mengirim form
    box.open = false;
    box.querySelector('summary').focus();
  });
})();
