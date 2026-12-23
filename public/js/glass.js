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

// Hero concert stage: beams follow the pointer, a tap fires confetti and gets the crowd jumping.
document.addEventListener('DOMContentLoaded', () => {
  const stage = document.querySelector('.stage');
  const canvas = stage?.querySelector('canvas');
  if (!canvas) return;
  const g = canvas.getContext('2d');
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const colors = ['#D946EF', '#22D3EE', '#A78BFA', '#FDE68A'];
  let w, h, aim = null, hype = 0, bits = [], frame = 0, visible = true;

  const resize = () => {
    const d = window.devicePixelRatio || 1;
    w = canvas.clientWidth; h = canvas.clientHeight;
    canvas.width = w * d; canvas.height = h * d;
    g.setTransform(d, 0, 0, d, 0, 0);
  };
  const dot = (x, y, r, c) => { g.fillStyle = c; g.beginPath(); g.arc(x, y, r, 0, 7); g.fill(); };

  const draw = (ms) => {
    const t = ms / 1000;
    g.clearRect(0, 0, w, h);

    // Light beams
    [0.15, 0.5, 0.85].forEach((p, i) => {
      const x = w * p;
      const end = aim === null ? x + Math.sin(t * 0.7 + i * 2) * 90 : aim + (i - 1) * 40;
      const fade = g.createLinearGradient(0, 0, 0, h);
      fade.addColorStop(0, colors[i] + 'BB'); fade.addColorStop(1, colors[i] + '00');
      g.fillStyle = fade;
      g.beginPath(); g.moveTo(x - 4, 0); g.lineTo(x + 4, 0); g.lineTo(end + 38, h); g.lineTo(end - 38, h); g.fill();
    });

    // Equalizer at the back of the stage
    for (let i = 0; i < 17; i++) {
      const bar = 14 + Math.abs(Math.sin(t * 2.2 + i * 0.8)) * (34 + hype * 30);
      g.fillStyle = colors[i % 3] + '99';
      g.fillRect(w / 2 - 119 + i * 14, h * 0.62 - bar, 8, bar);
    }

    // Crowd with glow sticks, two rows
    [[h - 62, 13, '#2E1668'], [h - 34, 11, '#0B0320']].forEach(([y, n, shade], row) => {
      for (let i = 0; i < n; i++) {
        const x = (i + 0.5) * w / n;
        const up = y - Math.abs(Math.sin(t * (3 + hype * 3) + i * 1.3 + row)) * (4 + hype * 14);
        const sway = Math.sin(t * 2 + i + row) * 7;
        g.strokeStyle = colors[(i + row) % 4]; g.lineWidth = 3; g.lineCap = 'round';
        g.beginPath(); g.moveTo(x + 8, up + 8); g.lineTo(x + 8 + sway, up - 14); g.stroke();
        dot(x, up, 9, shade);
        g.fillRect(x - 11, up + 8, 22, h - up);
      }
    });

    bits.forEach((b) => {
      b.x += b.vx; b.y += b.vy; b.vy += 0.12; b.vx *= 0.98;
      g.fillStyle = b.c; g.fillRect(b.x, b.y, 5, 8);
    });
    bits = bits.filter((b) => b.y < h);
    hype *= 0.985;
  };

  const loop = (ms) => { draw(ms); frame = visible ? requestAnimationFrame(loop) : 0; };
  const cheer = (x) => {
    if (still) return;
    hype = 1;
    for (let i = 0; i < 40 && bits.length < 200; i++) {
      bits.push({ x, y: h * 0.55, vx: (Math.random() - 0.5) * 9, vy: -2 - Math.random() * 5, c: colors[i % 4] });
    }
  };

  resize();
  addEventListener('resize', () => { resize(); if (still) draw(0); });
  if (still) { stage.querySelector('button').hidden = true; draw(0); return; }

  canvas.addEventListener('pointermove', (e) => { aim = e.offsetX; });
  canvas.addEventListener('pointerleave', () => { aim = null; });
  canvas.addEventListener('pointerdown', (e) => cheer(e.offsetX));
  stage.querySelector('button').addEventListener('click', () => cheer(w / 2));

  // Stop drawing once the stage is scrolled out of view.
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    if (visible && !frame) frame = requestAnimationFrame(loop);
  }).observe(stage);
});
