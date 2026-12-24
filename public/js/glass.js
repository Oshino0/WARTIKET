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

// Hero: glass bubbles that drift around a glass logo tile. The pointer nudges them; drag to throw.
document.addEventListener('DOMContentLoaded', () => {
  const canvas = document.querySelector('.glass-play');
  if (!canvas) return;
  const g = canvas.getContext('2d');
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const logo = new Image();
  const tints = ['217,70,239', '34,211,238', '167,139,250'];
  const hero = canvas.parentElement;
  const slot = hero.querySelector('.glass-slot');
  // Home position (offset from the logo tile) and radius.
  const orbs = [[-150, -90, 30], [140, -110, 40], [170, 70, 22], [-125, 100, 44], [70, 125, 17], [-20, -135, 13], [-190, 10, 11]]
    .map(([ox, oy, r], i) => ({ ox, oy, r, i, x: 0, y: 0, vx: 0, vy: 0 }));
  let cx = 0, cy = 0, spread = 1;
  // Keep a bubble fully inside the banner, bouncing off its sides.
  const wall = (o) => {
    for (const [p, v, max] of [['x', 'vx', w], ['y', 'vy', h]]) {
      const c = Math.min(Math.max(o[p], o.r + 2), max - o.r - 2);
      if (c !== o[p]) { o[p] = c; o[v] *= -.8; }
    }
  };
  let w, h, mouse = null, held = null, frame = 0, visible = true;

  const resize = () => {
    const d = Math.min(window.devicePixelRatio || 1, 1.5);
    w = canvas.clientWidth; h = canvas.clientHeight;
    canvas.width = w * d; canvas.height = h * d;
    g.setTransform(d, 0, 0, d, 0, 0);
    sprites = orbs.map((o) => sprite(o.r, tints[o.i % 3], d));
    const a = canvas.getBoundingClientRect(), b = slot.getBoundingClientRect();
    cx = b.left - a.left + b.width / 2; cy = b.top - a.top + b.height / 2;
    spread = Math.min(1, b.width / 440);
    orbs.forEach((o) => { o.x = cx + o.ox * spread; o.y = cy + o.oy * .7; wall(o); });
  };

  let sprites = [], last = 0;
  // Each bubble is painted once, then only moved: far cheaper than new gradients every frame.
  const sprite = (r, tint, d) => {
    const c = document.createElement('canvas'), size = r * 2 + 4;
    c.width = c.height = Math.ceil(size * d);
    const x = c.getContext('2d');
    x.scale(d, d);
    glass(() => x.arc(size / 2, size / 2, r, 0, 7), size / 2, size / 2, r, tint, x);
    return c;
  };

  // One pane of glass: tinted fill, bright top edge.
  const glass = (path, x, y, r, tint, g) => {
    const fill = g.createLinearGradient(x - r, y - r, x + r, y + r);
    fill.addColorStop(0, 'rgba(255,255,255,.34)');
    fill.addColorStop(.5, `rgba(${tint},.14)`);
    fill.addColorStop(1, `rgba(${tint},.40)`);
    const edge = g.createLinearGradient(x, y - r, x, y + r);
    edge.addColorStop(0, 'rgba(255,255,255,.85)');
    edge.addColorStop(.5, 'rgba(255,255,255,.12)');
    edge.addColorStop(1, `rgba(${tint},.7)`);
    g.beginPath(); path();
    g.fillStyle = fill; g.fill();
    g.strokeStyle = edge; g.lineWidth = 1.5; g.stroke();
  };

  const draw = (ms) => {
    const t = ms / 1000;
    // Same speed on 60Hz and 144Hz screens.
    const k = last ? Math.min((ms - last) / 16.7, 3) : 1;
    last = ms;
    g.clearRect(0, 0, w, h);

    orbs.forEach((o) => {
      if (o !== held) {
        o.vx += (cx + o.ox * spread + Math.sin(t * .6 + o.i * 2) * 14 - o.x) * .004 * k;
        o.vy += (cy + o.oy * .7 + Math.cos(t * .5 + o.i) * 14 - o.y) * .004 * k;
        if (mouse) {
          const dx = o.x - mouse.x, dy = o.y - mouse.y, d = Math.hypot(dx, dy) || 1;
          if (d < o.r + 50) { o.vx += dx / d * .7 * k; o.vy += dy / d * .7 * k; }
        }
        o.vx *= .93 ** k; o.vy *= .93 ** k; o.x += o.vx * k; o.y += o.vy * k;
        wall(o);
      }
      g.drawImage(sprites[o.i], o.x - o.r - 2, o.y - o.r - 2, o.r * 2 + 4, o.r * 2 + 4);
    });

    // Centre tile leans toward the pointer.
    const lean = mouse ? Math.max(-.12, Math.min(.12, (mouse.x - cx) / 1500)) : Math.sin(t * .5) * .06;
    g.save();
    g.translate(cx, cy + Math.sin(t * .9) * 6);
    g.rotate(lean);
    glass(() => g.roundRect(-72, -72, 144, 144, 34), 0, 0, 72, tints[2], g);
    if (logo.complete && logo.naturalWidth) g.drawImage(logo, -48, -48, 96, 96);
    g.restore();
  };

  const loop = (ms) => { draw(ms); frame = visible ? requestAnimationFrame(loop) : 0; };
  const at = (e) => {
    const r = canvas.getBoundingClientRect();
    return { x: e.clientX - r.left, y: e.clientY - r.top };
  };

  resize();
  new ResizeObserver(() => { resize(); if (still) draw(0); }).observe(canvas);
  logo.onload = () => { if (still) draw(0); };
  logo.src = canvas.dataset.logo;
  if (still) { draw(0); return; }

  hero.addEventListener('pointerdown', (e) => {
    const p = at(e);
    held = orbs.find((o) => Math.hypot(o.x - p.x, o.y - p.y) < o.r) || null;
    if (held && e.pointerType === 'mouse') e.preventDefault();
    if (held) hero.setPointerCapture(e.pointerId);
  });
  hero.addEventListener('pointermove', (e) => {
    mouse = at(e);
    if (!held) return;
    held.vx = mouse.x - held.x; held.vy = mouse.y - held.y;
    held.x = mouse.x; held.y = mouse.y;
    wall(held);
  });
  ['pointerup', 'pointercancel'].forEach((type) => hero.addEventListener(type, () => { held = null; }));
  hero.addEventListener('pointerleave', () => { mouse = null; });

  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    if (visible && !frame) frame = requestAnimationFrame(loop);
  }).observe(canvas);
});
