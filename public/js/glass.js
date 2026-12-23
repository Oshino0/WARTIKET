/* Progressive enhancement: every page works and stays visible without this file. */
document.addEventListener('DOMContentLoaded', () => {
  // Header gains a shadow once content slides beneath it.
  const header = document.querySelector('header.sticky');
  if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', scrollY > 8);
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // Pointer light on product cards.
  document.addEventListener('pointermove', (e) => {
    const card = e.target.closest('a.group');
    if (!card) return;
    const r = card.getBoundingClientRect();
    card.style.setProperty('--mx', `${e.clientX - r.left}px`);
    card.style.setProperty('--my', `${e.clientY - r.top}px`);
  }, { passive: true });

  // Staggered entrance. Skipped for reduced motion, and on scan/OTS screens
  // where gate staff need everything instantly.
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  if (/\/(scan|ots)/.test(location.pathname) || !('IntersectionObserver' in window)) return;
  const io = new IntersectionObserver((entries) => {
    entries.filter((e) => e.isIntersecting).forEach((e, i) => {
      // Web Animations API leaves no transform behind, so hover lifts still work.
      e.target.animate(
        [{ opacity: 0, translate: '0 16px' }, { opacity: 1, translate: '0 0' }],
        { duration: 500, delay: Math.min(i * 60, 300), easing: 'cubic-bezier(.22,1,.36,1)', fill: 'backwards' }
      );
      io.unobserve(e.target);
    });
  });
  document.querySelectorAll('main .rounded-2xl, main .rounded-3xl').forEach((el) => {
    // Animate outer blocks only, never a card inside a card.
    if (!el.parentElement.closest('.rounded-2xl, .rounded-3xl')) io.observe(el);
  });
});

// Hero tickets lean toward the pointer. Mouse only, and off for reduced motion.
document.addEventListener('DOMContentLoaded', () => {
  const hero = document.querySelector('.glass-hero');
  const stack = hero?.querySelector('.ticket-stack');
  if (!stack || !matchMedia('(hover: hover) and (prefers-reduced-motion: no-preference)').matches) return;
  hero.addEventListener('pointermove', (e) => {
    const r = hero.getBoundingClientRect();
    stack.style.setProperty('--ry', `${((e.clientX - r.left) / r.width - 0.5) * 18}deg`);
    stack.style.setProperty('--rx', `${(0.5 - (e.clientY - r.top) / r.height) * 14}deg`);
  });
  hero.addEventListener('pointerleave', () => {
    stack.style.removeProperty('--rx');
    stack.style.removeProperty('--ry');
  });
});
