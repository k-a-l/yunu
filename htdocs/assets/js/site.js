/**
 * site.js — shared behaviour for every mood (vanilla ES module, no libraries).
 * Gallery filters + lightbox, QR codes, copy protection, notes, the mood picker,
 * cute effects and the dashboard's live preview. The chatbot lives in buddy.js.
 */
const DATA = (() => {
  try { return JSON.parse(document.getElementById('yd-data')?.textContent || '{}'); } catch { return {}; }
})();
const root = document.documentElement;
root.classList.remove('no-js');
root.classList.add('js');

const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches || DATA.motion === 'off';
const calm = DATA.motion === 'calm';
const finePointer = matchMedia('(pointer: fine)').matches;
const protectFlags = new Set((root.dataset.protect || '').split(/\s+/).filter(Boolean));

export const $ = (s, el = document) => el.querySelector(s);
export const $$ = (s, el = document) => [...el.querySelectorAll(s)];
export const esc = (s = '') => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
export const icon = (id, cls = '') => `<svg class="ico ${cls}" aria-hidden="true" focusable="false"><use href="#i-${id}"/></svg>`;

/* ---------------------------------------------------------------- toast */
let toastTimer = 0;
export function toast(message, ms = 2600) {
  const el = $('.yd-toast');
  if (!el) return;
  el.textContent = message;
  el.classList.add('is-on');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove('is-on'), ms);
}

/* ---------------------------------------------------------- photo fade-in */
function watchImage(img) {
  if (img.complete && img.naturalWidth) { img.classList.add('is-loaded'); return; }
  const done = () => img.classList.add('is-loaded');
  img.addEventListener('load', done, { once: true });
  img.addEventListener('error', done, { once: true });
}
function initImages() { $$('.ph img').forEach(watchImage); }

/* ------------------------------------------------------------- reveals */
function initReveals() {
  if (DATA.template === 'ethereal') return; // Ethereal runs its own choreography
  const els = $$('[data-reveal]');
  if (!els.length) return;
  $$('[data-reveal-group]').forEach((group) => {
    $$('[data-reveal]', group).forEach((el, i) => el.style.setProperty('--d', `${Math.min(i, 8) * 0.08}s`));
  });
  if (reduced || !('IntersectionObserver' in window)) { els.forEach((el) => el.classList.add('is-in')); return; }
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } });
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
  els.forEach((el) => io.observe(el));
}

/* -------------------------------------------------------------- gallery */
const photos = Array.isArray(DATA.photos) ? DATA.photos : [];

function pictureHtml(p, sizes, eager = false) {
  const style = `--ph:${esc(p.color)};${p.lqip ? `--lqip:url(${esc(p.lqip)});` : ''}`;
  const src = p.webp ? `<source type="image/webp" srcset="${esc(p.webp)}" sizes="${esc(sizes)}">` : '';
  return `<div class="ph" style="${style}"><picture>${src}<img src="${esc(p.full)}" srcset="${esc(p.srcset)}" sizes="${esc(sizes)}" width="${p.w}" height="${p.h}" alt="${esc(p.alt)}" decoding="async" draggable="false" ${eager ? 'fetchpriority="high"' : 'loading="lazy"'}></picture></div>`;
}

function initGallery() {
  const gallery = $('[data-yd-gallery]');
  if (!gallery) return;
  const items = $$('[data-photo]', gallery);
  const bar = $('[data-yd-filters]');
  if (bar && DATA.categories?.length) {
    const cats = [{ id: 'all', label: 'All' }, ...DATA.categories];
    bar.innerHTML = cats.map((c, i) => `<button class="yd-chip" type="button" data-filter="${esc(c.id)}" aria-pressed="${i === 0}">${esc(c.label)}</button>`).join('');
    bar.setAttribute('role', 'toolbar');
    bar.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-filter]');
      if (!btn) return;
      $$('[data-filter]', bar).forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
      const f = btn.dataset.filter;
      const apply = () => items.forEach((it) => { it.hidden = f !== 'all' && !(it.dataset.tags || '').split(' ').includes(f); });
      if (document.startViewTransition && !reduced) document.startViewTransition(apply); else apply();
      gallery.dispatchEvent(new CustomEvent('yd:filter', { detail: f }));
    });
  }
  if (gallery.hasAttribute('data-masonry')) masonry(gallery, items);
  const open = (el) => {
    const visible = items.filter((it) => !it.hidden);
    lightbox.open(visible.map((it) => Number(it.dataset.photo)), Math.max(0, visible.indexOf(el)), el);
  };
  // One tap opens the photo; a quick second tap likes it instead (Instagram-style).
  let tapTimer = 0, lastTap = 0, lastItem = null;
  gallery.addEventListener('click', (e) => {
    if (e.target.closest('[data-yd-like], [data-yd-love], a, button:not([data-photo])')) return;
    const it = e.target.closest('[data-photo]');
    if (!it || !gallery.contains(it)) return;
    const k = likeKey(it);
    if (!k) { open(it); return; }
    const now = performance.now();
    if (lastItem === it && now - lastTap < 330) {
      clearTimeout(tapTimer);
      lastItem = null;
      likes.double(it, k);
      return;
    }
    lastTap = now;
    lastItem = it;
    clearTimeout(tapTimer);
    tapTimer = setTimeout(() => { lastItem = null; open(it); }, 290);
  });
  gallery.addEventListener('keydown', (e) => {
    const it = e.target.closest('[data-photo]');
    if (it && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); open(it); }
  });
  $$('[data-open-photo]').forEach((btn) => btn.addEventListener('click', () => {
    const idx = Number(btn.dataset.openPhoto);
    lightbox.open(photos.map((_, i) => i), Math.max(0, idx), btn);
  }));
}

/* Balanced masonry: CSS grid with 8px rows, each item spans as many rows as it is tall. */
function masonry(grid, items) {
  const ROW = 8;
  const layout = () => {
    grid.classList.add('is-masonry');
    const gap = parseFloat(getComputedStyle(grid).columnGap) || 16;
    items.forEach((it) => {
      if (it.hidden) return;
      it.style.gridRowEnd = 'span 1';
      const h = it.getBoundingClientRect().height;
      it.style.gridRowEnd = `span ${Math.max(1, Math.ceil((h + gap) / ROW))}`;
    });
  };
  layout();
  let raf = 0;
  const again = () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(layout); };
  if ('ResizeObserver' in window) new ResizeObserver(again).observe(grid);
  else addEventListener('resize', again);
  grid.addEventListener('yd:filter', () => setTimeout(again, 30));
  document.fonts?.ready?.then(again);
}

const lightbox = (() => {
  let el = null, order = [], pos = 0, opener = null, startX = 0, startY = 0;
  const build = () => {
    el = document.createElement('div');
    el.className = 'yd-lb';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-modal', 'true');
    el.setAttribute('aria-label', 'Photo viewer');
    el.innerHTML = `
      <div class="yd-lb__bar"><span class="yd-lb__count" aria-live="polite"></span>
        ${DATA.likes?.photos ? `<button class="yd-like yd-lb__like" type="button" data-yd-like="" aria-pressed="false" aria-label="Like this photo"><span class="yd-like__heart">${icon('heart')}${icon('heart-line', 'yd-like__line')}</span>${DATA.likes.showCounts ? '<span class="yd-like__n" data-yd-like-n>0</span>' : ''}</button>` : ''}
        <button class="yd-lb__btn" type="button" data-lb="close" aria-label="Close viewer">${icon('close')}</button></div>
      <div class="yd-lb__stage">
        <button class="yd-lb__btn yd-lb__btn--prev" type="button" data-lb="prev" aria-label="Previous photo">${icon('prev')}</button>
        <figure class="yd-lb__figure"></figure>
        <button class="yd-lb__btn yd-lb__btn--next" type="button" data-lb="next" aria-label="Next photo">${icon('arrow')}</button>
      </div>
      <div class="yd-lb__cap"><p class="yd-lb__title"></p><p class="yd-lb__meta"></p></div>`;
    el.addEventListener('click', (e) => {
      const act = e.target.closest('[data-lb]')?.dataset.lb;
      if (act === 'close') close();
      else if (act === 'prev') go(-1);
      else if (act === 'next') go(1);
      else if (e.target === el || e.target.classList.contains('yd-lb__stage')) close();
    });
    el.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') close();
      else if (e.key === 'ArrowLeft') go(-1);
      else if (e.key === 'ArrowRight') go(1);
      else if (e.key === 'Tab') {
        const f = $$('button', el);
        if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
      }
    });
    const fig = $('.yd-lb__figure', el);
    let lastTap = 0;
    fig.addEventListener('click', () => {
      const now = performance.now();
      const k = likeKey(null, photos[order[pos]]);
      if (k && now - lastTap < 330) { likes.double(fig, k); lastTap = 0; } else lastTap = now;
    });
    fig.addEventListener('pointerdown', (e) => { startX = e.clientX; startY = e.clientY; });
    fig.addEventListener('pointerup', (e) => {
      const dx = e.clientX - startX, dy = e.clientY - startY;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) go(dx < 0 ? 1 : -1);
    });
    document.body.appendChild(el);
    protect(el);
  };
  const render = () => {
    const p = photos[order[pos]];
    if (!p) return;
    const fig = $('.yd-lb__figure', el);
    fig.innerHTML = pictureHtml(p, '(max-width: 900px) 100vw, 80vw', true);
    const ph = $('.ph', fig);
    ph.style.aspectRatio = `${p.w} / ${p.h}`;
    watchImage($('img', fig));
    $('.yd-lb__title', el).textContent = p.title || '';
    $('.yd-lb__meta', el).textContent = [p.meta, p.caption].filter(Boolean).join(' — ');
    $('.yd-lb__count', el).textContent = `${String(pos + 1).padStart(2, '0')} / ${String(order.length).padStart(2, '0')}`;
    const heart = $('.yd-lb__like', el);
    if (heart) {
      heart.dataset.ydLike = likeKey(null, p);
      heart.setAttribute('aria-label', `Like “${p.title || 'this photo'}”`);
      likes.paint(heart.dataset.ydLike);
    }
    const single = order.length < 2;
    $$('.yd-lb__btn--prev, .yd-lb__btn--next', el).forEach((b) => { b.hidden = single; });
    [order[pos + 1], order[pos - 1]].forEach((i) => { if (photos[i]) { const im = new Image(); im.srcset = photos[i].srcset; im.sizes = '80vw'; } });
  };
  const go = (d) => { if (order.length < 2) return; pos = (pos + d + order.length) % order.length; render(); };
  const open = (list, start = 0, from = null) => {
    if (!list.length) return;
    if (!el) build();
    order = list; pos = start; opener = from;
    render();
    el.hidden = false;
    root.style.overflow = 'hidden';
    requestAnimationFrame(() => el.classList.add('is-open'));
    $('[data-lb="close"]', el).focus({ preventScroll: true });
  };
  const close = () => {
    if (!el || el.hidden) return;
    el.classList.remove('is-open');
    root.style.overflow = '';
    setTimeout(() => { el.hidden = true; $('.yd-lb__figure', el).innerHTML = ''; }, reduced ? 0 : 300);
    opener?.focus?.({ preventScroll: true });
  };
  return { open, close };
})();

/* --------------------------------------------------------- film reels */
function initReels() {
  $$('[data-yd-reel]').forEach((reel) => {
    const wrap = reel.parentElement;
    const step = () => ($('[data-photo]:not([hidden])', reel)?.getBoundingClientRect().width || 300) + 14;
    const go = (d) => reel.scrollBy({ left: d * step(), behavior: reduced ? 'auto' : 'smooth' });
    $('[data-reel-prev]', wrap)?.addEventListener('click', () => go(-1));
    $('[data-reel-next]', wrap)?.addEventListener('click', () => go(1));
    if (!finePointer) return;
    let down = false, moved = false, startX = 0, startLeft = 0;
    reel.addEventListener('pointerdown', (e) => {
      if (e.pointerType !== 'mouse' || e.button !== 0) return;
      down = true; moved = false; startX = e.clientX; startLeft = reel.scrollLeft;
    });
    addEventListener('pointermove', (e) => {
      if (!down) return;
      const dx = e.clientX - startX;
      if (!moved && Math.abs(dx) > 6) { moved = true; reel.classList.add('is-dragging'); }
      if (moved) reel.scrollLeft = startLeft - dx;
    });
    addEventListener('pointerup', () => { if (!down) return; down = false; requestAnimationFrame(() => reel.classList.remove('is-dragging')); });
    reel.addEventListener('click', (e) => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
  });
}

/* ------------------------------------------------------------------ likes */
/** "p:<uid>" for a gallery item (or photo object), when likes are on. */
function likeKey(item, photo = null) {
  if (!DATA.likes?.photos) return '';
  const p = photo || photos[Number(item?.dataset.photo)];
  return p?.uid ? `p:${p.uid}` : '';
}

const likes = (() => {
  const cfg = DATA.likes;
  const KEY = 'yd-likes';
  const counts = { ...(cfg?.n || {}) };
  const timers = {};
  let mine = new Set();
  try { mine = new Set(JSON.parse(localStorage.getItem(KEY) || '[]')); } catch { /* private mode */ }
  const save = () => { try { localStorage.setItem(KEY, JSON.stringify([...mine])); } catch { /* storage blocked */ } };
  const short = (n) => {
    if (n < 1000) return String(n);
    const v = n / 1000;
    return `${v < 10 ? String(Math.round(v * 10) / 10) : String(Math.floor(v))}k`;
  };
  const buttons = (k) => $$('[data-yd-like]').filter((b) => b.dataset.ydLike === k);
  const paint = (k, tick = false) => {
    if (!k) return;
    buttons(k).forEach((b) => {
      b.setAttribute('aria-pressed', String(mine.has(k)));
      const n = $('[data-yd-like-n]', b);
      if (!n) return;
      n.textContent = short(counts[k] || 0);
      if (tick && !reduced) { n.classList.remove('is-tick'); void n.offsetWidth; n.classList.add('is-tick'); }
    });
  };
  const pop = (k) => {
    if (reduced) return;
    buttons(k).forEach((b) => { b.classList.remove('is-pop'); void b.offsetWidth; b.classList.add('is-pop'); });
  };
  async function send(k, on) {
    try {
      const res = await fetch(cfg.endpoint, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'yd' },
        body: JSON.stringify({ k, on }),
      });
      const j = await res.json().catch(() => ({ ok: false }));
      if (!res.ok || !j.ok) throw new Error(j.error || 'Your heart couldn’t be saved right now.');
      if (mine.has(k) === on) { counts[k] = j.n; paint(k); }
    } catch (err) {
      if (mine.has(k) === on) {
        if (on) mine.delete(k); else mine.add(k);
        save();
        counts[k] = Math.max(0, (counts[k] || 0) + (on ? -1 : 1));
        paint(k);
      }
      toast(err.message || 'Your heart couldn’t be saved right now.');
    }
  }
  function set(k, on, at = null) {
    if (!cfg || !k || mine.has(k) === on) return;
    if (on) mine.add(k); else mine.delete(k);
    save();
    counts[k] = Math.max(0, (counts[k] || 0) + (on ? 1 : -1));
    paint(k, true);
    if (on) { pop(k); if (at) burst(at.x, at.y, 10); }
    demo.done();
    clearTimeout(timers[k]);
    timers[k] = setTimeout(() => send(k, mine.has(k)), 350);
  }
  /** Double-tap: always a like (never an unlike), with a big heart on the photo. */
  function double(host, k) {
    if (!cfg || !k) return;
    if (!reduced) {
      const big = document.createElement('span');
      big.className = 'yd-dbl';
      big.innerHTML = icon('heart');
      host.appendChild(big);
      setTimeout(() => big.remove(), 1000);
    }
    const r = host.getBoundingClientRect();
    if (mine.has(k)) { pop(k); demo.done(); return; }
    set(k, true, { x: r.left + r.width / 2, y: r.top + r.height / 2 });
  }
  if (cfg) {
    document.addEventListener('click', (e) => {
      const b = e.target.closest('[data-yd-like]');
      if (!b || !b.dataset.ydLike) return;
      e.preventDefault();
      e.stopPropagation();
      const r = b.getBoundingClientRect();
      set(b.dataset.ydLike, !mine.has(b.dataset.ydLike), { x: r.left + r.width / 2, y: r.top + r.height / 2 });
    });
    new Set($$('[data-yd-like]').map((b) => b.dataset.ydLike)).forEach((k) => paint(k));
  }
  return { set, double, paint, has: (k) => mine.has(k), count: (k) => counts[k] || 0 };
})();

/* First visit: show once how to like, on the first photo that comes into view. */
const demo = (() => {
  const KEY = 'yd-like-demo';
  let el = null, timer = 0, io = null;
  let seen = false;
  try { seen = localStorage.getItem(KEY) === '1'; } catch { seen = true; }
  const done = () => {
    if (!seen) { seen = true; try { localStorage.setItem(KEY, '1'); } catch { /* blocked */ } }
    io?.disconnect();
    clearTimeout(timer);
    if (el) { const e2 = el; el = null; e2.classList.add('is-out'); setTimeout(() => e2.remove(), 320); }
    removeEventListener('pointerdown', done, true);
  };
  const show = (item, btn) => {
    if (el || seen) return;
    el = document.createElement('div');
    el.className = 'yd-coach';
    el.setAttribute('role', 'status');
    const ir = item.getBoundingClientRect(), br = btn.getBoundingClientRect();
    const cx = br.left - ir.left + br.width / 2, cy = br.top - ir.top + br.height / 2;
    el.innerHTML = `<p class="yd-coach__tip">${finePointer ? 'Click' : 'Tap'} <b>♥</b> to like — or ${finePointer ? 'double-click' : 'double-tap'} the photo</p>
      <span class="yd-coach__ring" style="left:${cx}px;top:${cy}px"></span>
      <span class="yd-coach__hand" style="left:${cx - 12}px;top:${cy - 6}px">${icon('hand')}</span>`;
    item.appendChild(el);
    timer = setTimeout(done, 5200);
    setTimeout(() => addEventListener('pointerdown', done, true), 400);
  };
  let started = false;
  const start = () => {
    if (started || seen || !DATA.likes?.demo || DATA.preview) return;
    const btn = $('[data-yd-gallery] [data-photo] [data-yd-like]') || $('[data-yd-demo] [data-yd-like]');
    const item = btn?.closest('[data-photo], [data-yd-demo]');
    if (!btn || !item || !('IntersectionObserver' in window)) return;
    started = true;
    let wait = 0;
    io = new IntersectionObserver(([entry]) => {
      clearTimeout(wait);
      if (entry.intersectionRatio >= 0.6) wait = setTimeout(() => { io.disconnect(); show(item, btn); }, 700);
    }, { threshold: [0, 0.6, 1] });
    io.observe(item);
  };
  return { start, done };
})();

/* ------------------------------------------------- theme interactions */
/** --scroll (0 → 1 down the page) for themes that change with scrolling (sky, vine, reading bar). */
function initScroll() {
  if (!document.body.hasAttribute('data-yd-scroll')) return;
  let raf = 0;
  const set = () => {
    raf = 0;
    const max = Math.max(1, document.documentElement.scrollHeight - innerHeight);
    root.style.setProperty('--scroll', Math.min(1, Math.max(0, scrollY / max)).toFixed(4));
  };
  set();
  addEventListener('scroll', () => { if (!raf) raf = requestAnimationFrame(set); }, { passive: true });
  addEventListener('resize', set);
}

/** Contents links that light up for the section in view. */
function initToc() {
  const nav = $('[data-yd-toc]');
  if (!nav) return;
  const links = $$('a[href^="#"]', nav).filter((a) => a.getAttribute('href').length > 1);
  const pairs = links.map((a) => [document.getElementById(a.getAttribute('href').slice(1)), a]).filter(([el]) => el);
  if (!pairs.length) return;
  let raf = 0;
  const update = () => {
    raf = 0;
    const line = innerHeight * 0.4;
    let current = null;
    pairs.forEach(([el, a]) => { if (el.getBoundingClientRect().top <= line) current = a; });
    // Scrolled to the very end: the last section counts even when it is short.
    if (current && innerHeight + scrollY >= document.documentElement.scrollHeight - 4) current = pairs[pairs.length - 1][1];
    links.forEach((a) => (a === current ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current')));
  };
  update();
  addEventListener('scroll', () => { if (!raf) raf = requestAnimationFrame(update); }, { passive: true });
  addEventListener('resize', update);
}

/** Festive: tap the little lamps to light them; when every lamp is lit, flowers rain. */
function initDiyas() {
  $$('[data-yd-diyas]').forEach((row) => {
    const lamps = $$('[data-diya]', row);
    const out = $('[data-diyas-out]', row.parentElement || row);
    const update = () => {
      const lit = lamps.filter((l) => l.getAttribute('aria-pressed') === 'true').length;
      if (out) out.textContent = lit === lamps.length ? 'Every lamp is glowing ✨' : `${lit} of ${lamps.length} lamps lit`;
      if (lit === lamps.length) {
        row.classList.add('is-all');
        if (!reduced) {
          const r = row.getBoundingClientRect();
          for (let i = 0; i < 4; i++) setTimeout(() => burst(r.left + Math.random() * r.width, r.top + r.height / 2, 9), i * 180);
        }
      } else row.classList.remove('is-all');
    };
    lamps.forEach((l) => l.addEventListener('click', () => {
      l.setAttribute('aria-pressed', String(l.getAttribute('aria-pressed') !== 'true'));
      update();
    }));
    update();
  });
}

/** Minimal: the photo index — hovering a row shows its photo next to the pointer. */
function initIndex() {
  const list = $('[data-yd-index]');
  if (!list || !finePointer || reduced) return;
  const peek = document.createElement('div');
  peek.className = 'yd-peek';
  peek.setAttribute('aria-hidden', 'true');
  document.body.appendChild(peek);
  let current = -1;
  list.addEventListener('pointermove', (e) => {
    const row = e.target.closest('[data-photo]');
    if (!row) { peek.classList.remove('is-on'); return; }
    const i = Number(row.dataset.photo);
    if (i !== current) {
      current = i;
      const p = photos[i];
      if (p) peek.innerHTML = pictureHtml(p, '320px');
      watchImage($('img', peek));
    }
    peek.style.transform = `translate(${e.clientX + 24}px, ${e.clientY - 120}px)`;
    peek.classList.add('is-on');
  });
  list.addEventListener('pointerleave', () => { peek.classList.remove('is-on'); current = -1; });
}

/** Blossom: cards that turn over when tapped (the back has the details). */
function initFlip() {
  document.addEventListener('click', (e) => {
    const card = e.target.closest('[data-yd-flip]');
    if (card) card.setAttribute('aria-pressed', String(card.getAttribute('aria-pressed') !== 'true'));
  });
}

/** Diary: polaroids pick up a slight random tilt (set in HTML) and wobble when liked. */
function initTilt() {
  if (reduced || !finePointer) return;
  $$('[data-yd-tilt]').forEach((el) => {
    el.addEventListener('pointermove', (e) => {
      const r = el.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
      el.style.setProperty('--tx', `${(-y * 8).toFixed(2)}deg`);
      el.style.setProperty('--ty', `${(x * 10).toFixed(2)}deg`);
    });
    el.addEventListener('pointerleave', () => { el.style.removeProperty('--tx'); el.style.removeProperty('--ty'); });
  });
}

/* ---------------------------------------------------------------- contact */
function initContact() {
  const panel = $('[data-yd-contact]');
  if (!panel) return;
  let opener = null;
  const openers = () => $$('[data-yd-contact-open]');
  const open = (from) => {
    opener = from;
    $$('[data-yd-menu][aria-expanded="true"]').forEach((b) => b.click());
    panel.hidden = false;
    openers().forEach((b) => b.setAttribute('aria-expanded', 'true'));
    requestAnimationFrame(() => panel.classList.add('is-open'));
    root.classList.add('contact-open');
    $('[data-yd-contact-close]', panel)?.focus({ preventScroll: true });
  };
  const close = (restore = true) => {
    if (panel.hidden) return;
    panel.classList.remove('is-open');
    root.classList.remove('contact-open');
    openers().forEach((b) => b.setAttribute('aria-expanded', 'false'));
    setTimeout(() => { panel.hidden = true; }, reduced ? 0 : 260);
    if (restore) opener?.focus?.({ preventScroll: true });
  };
  openers().forEach((b) => b.setAttribute('aria-expanded', 'false'));
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-yd-contact-open]');
    if (!b) return;
    e.preventDefault();
    if (panel.hidden) open(b); else close();
  });
  panel.addEventListener('click', (e) => {
    if (e.target === panel || e.target.closest('[data-yd-contact-close]')) close(!e.target.closest('[data-yd-talk]'));
    else if (e.target.closest('[data-yd-contact-note], a[href^="http"], a[href^="mailto:"]')) close(false);
  });
  panel.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { close(); return; }
    if (e.key !== 'Tab') return;
    const f = $$('a[href], button:not([disabled])', panel);
    if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
    else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
  });
}

export function burst(x, y, n = 8) {
  if (reduced) return;
  for (let i = 0; i < n; i++) {
    const h = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    h.setAttribute('class', 'yd-burst');
    h.innerHTML = '<use href="#i-heart"/>';
    const a = (Math.PI * 2 * i) / n + Math.random() * 0.6;
    const r = 40 + Math.random() * 50;
    h.style.left = `${x}px`; h.style.top = `${y}px`;
    h.style.setProperty('--dx', `${Math.cos(a) * r}px`);
    h.style.setProperty('--dy', `${Math.sin(a) * r - 30}px`);
    h.style.setProperty('--rot', `${(Math.random() - 0.5) * 60}deg`);
    h.style.width = h.style.height = `${12 + Math.random() * 14}px`;
    if (i % 3 === 1) h.style.color = 'var(--accent-2)';
    document.body.appendChild(h);
    setTimeout(() => h.remove(), 1000);
  }
}

/* ------------------------------------------------------------------- QR */
let qrModule = null;
async function qrLib() {
  qrModule ||= import(DATA.assets?.qr || './qrcode.js');
  return qrModule;
}
const HEART = 'M50 92S0 60 0 27C0 11 12 0 26 0c11 0 19 6 24 15C55 6 63 0 74 0c14 0 26 11 26 27 0 33-50 65-50 65Z';

export async function qrSvg(text, { logo = 'heart', label = 'QR code', color = 'currentColor', accent = null } = {}) {
  const { QrCode, ECC } = await qrLib();
  const qr = QrCode.encodeText(text, logo ? ECC.H : ECC.M);
  const Q = 4, n = qr.size + Q * 2;
  const finders = [[0, 0], [qr.size - 7, 0], [0, qr.size - 7]];
  const inFinder = (x, y) => finders.some(([fx, fy]) => x >= fx && x < fx + 7 && y >= fy && y < fy + 7);
  let k = logo ? Math.round(qr.size * 0.22) : 0;
  if (logo && k % 2 !== qr.size % 2) k += 1;
  const c0 = (qr.size - k) / 2;
  const inLogo = (x, y) => logo && x >= c0 && x < c0 + k && y >= c0 && y < c0 + k;
  let dots = '';
  for (let y = 0; y < qr.size; y++) {
    for (let x = 0; x < qr.size; x++) {
      if (qr.get(x, y) && !inFinder(x, y) && !inLogo(x, y)) dots += `M${x + Q + 0.08} ${y + Q + 0.5}a.42.42 0 1 0 .84 0a.42.42 0 1 0-.84 0`;
    }
  }
  const eyes = finders.map(([fx, fy]) => {
    const x = fx + Q, y = fy + Q;
    return `<rect x="${x + 0.5}" y="${y + 0.5}" width="6" height="6" rx="1.8" fill="none" stroke="${color}" stroke-width="1"/><rect x="${x + 2}" y="${y + 2}" width="3" height="3" rx="1" fill="${accent || color}"/>`;
  }).join('');
  let mark = '';
  if (logo) {
    const lx = c0 + Q, ly = c0 + Q, s = (k * 0.62) / 100;
    mark = `<rect x="${lx}" y="${ly}" width="${k}" height="${k}" rx="${(k * 0.3).toFixed(2)}" fill="#fff"/>`
      + `<path d="${HEART}" fill="${accent || color}" transform="translate(${(lx + (k - 100 * s) / 2).toFixed(3)} ${(ly + (k - 92 * s) / 2).toFixed(3)}) scale(${s.toFixed(4)})"/>`;
  }
  return `<svg viewBox="0 0 ${n} ${n}" role="img" aria-label="${esc(label)}" xmlns="http://www.w3.org/2000/svg"><rect width="${n}" height="${n}" rx="2" fill="#fff"/><path d="${dots}" fill="${color}"/>${eyes}${mark}</svg>`;
}

async function downloadQr(text, name) {
  const css = getComputedStyle(root);
  const ink = css.getPropertyValue('--ink').trim() || '#2a1d22';
  const accent = css.getPropertyValue('--accent').trim() || ink;
  const svg = await qrSvg(text, { color: ink, accent });
  const img = new Image();
  img.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
  await img.decode();
  const c = document.createElement('canvas');
  c.width = c.height = 1024;
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, 1024, 1024);
  ctx.drawImage(img, 0, 0, 1024, 1024);
  const a = document.createElement('a');
  a.download = `${name.replace(/[^a-z0-9]+/gi, '-').toLowerCase()}-qr.png`;
  a.href = c.toDataURL('image/png');
  a.click();
  toast('QR code saved ✨');
}

export async function copyText(text) {
  try { await navigator.clipboard.writeText(text); return true; } catch {
    const t = document.createElement('textarea');
    t.value = text; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0';
    document.body.appendChild(t); t.select();
    let ok = false; try { ok = document.execCommand('copy'); } catch { ok = false; }
    t.remove(); return ok;
  }
}

async function initQr() {
  const targets = $$('[data-yd-qr]');
  if (targets.length) {
    const css = getComputedStyle(root);
    const accent = css.getPropertyValue('--accent').trim();
    for (const el of targets) {
      try {
        el.innerHTML = await qrSvg(el.dataset.ydQr, { label: el.dataset.label || 'QR code', logo: el.dataset.logo === 'none' ? null : 'heart', accent: el.dataset.accent === 'none' ? null : accent });
      } catch { el.textContent = ''; }
    }
  }
  document.addEventListener('click', async (e) => {
    const dl = e.target.closest('[data-yd-qr-download]');
    if (dl) { e.preventDefault(); downloadQr(dl.dataset.ydQrDownload, dl.dataset.name || 'profile'); return; }
    const cp = e.target.closest('[data-yd-copy]');
    if (cp) {
      e.preventDefault();
      toast((await copyText(cp.dataset.ydCopy)) ? 'Link copied 💕' : 'Could not copy — long-press the link instead');
    }
    const sh = e.target.closest('[data-yd-share]');
    if (sh) {
      e.preventDefault();
      const url = sh.dataset.ydShare || location.href;
      if (navigator.share) { navigator.share({ title: document.title, url }).catch(() => {}); }
      else toast((await copyText(url)) ? 'Link copied 💕' : url);
    }
  });
}

/* ------------------------------------------------------------ protection */
const protectMessage = DATA.protection?.message || 'These photos are protected.';
function isPhoto(t) { return t instanceof Element && !!t.closest('.ph, picture, img, canvas, .yd-lb__figure'); }
function protect(scope = document) {
  if (protectFlags.has('rightClick')) {
    scope.addEventListener('contextmenu', (e) => { if (isPhoto(e.target)) { e.preventDefault(); toast(protectMessage); } });
  }
  if (protectFlags.has('drag')) {
    scope.addEventListener('dragstart', (e) => { if (isPhoto(e.target)) e.preventDefault(); });
  }
}
function initProtection() {
  protect(document);
  if (protectFlags.has('keyboard')) {
    document.addEventListener('keydown', (e) => {
      const k = e.key.toLowerCase();
      if ((e.ctrlKey || e.metaKey) && (k === 's' || (k === 'p' && protectFlags.has('print')))) {
        e.preventDefault();
        toast(protectMessage);
      }
    });
  }
  if (protectFlags.has('longPress')) {
    let timer = 0;
    document.addEventListener('touchstart', (e) => {
      if (!isPhoto(e.target)) return;
      timer = setTimeout(() => toast(protectMessage), 650);
    }, { passive: true });
    ['touchend', 'touchmove', 'touchcancel'].forEach((ev) => document.addEventListener(ev, () => clearTimeout(timer), { passive: true }));
  }
}

/* ------------------------------------------------------------------ notes */
function initNotes() {
  const form = $('[data-yd-note]');
  if (!form || !DATA.notes) return;
  let token = '';
  const status = $('.yd-note__status', form);
  const getToken = async () => {
    if (token) return token;
    try { const r = await fetch(DATA.notes.endpoint, { credentials: 'same-origin' }); const j = await r.json(); token = j.token || ''; } catch { token = ''; }
    return token;
  };
  form.addEventListener('focusin', getToken, { once: true });
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(form);
    const message = String(fd.get('message') || '').trim();
    const email = String(fd.get('email') || '').trim();
    if (message.length < 2) { status.textContent = 'Write a little something first 💭'; $('textarea', form).focus(); return; }
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { status.textContent = 'That email doesn’t look right — check it, or leave it empty.'; form.elements.email?.focus(); return; }
    const btn = $('button[type="submit"]', form);
    btn.disabled = true; status.className = 'yd-note__status'; status.textContent = 'Sending…';
    try {
      await getToken();
      await new Promise((r) => setTimeout(r, 300));
      const res = await fetch(DATA.notes.endpoint, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'yd' },
        body: JSON.stringify({ name: fd.get('name'), email, contact: fd.get('contact'), message, website: fd.get('website'), token }),
      });
      const j = await res.json().catch(() => ({ ok: false, error: 'Please refresh the page and try again.' }));
      if (!j.ok) { if (j.field && form.elements[j.field]) form.elements[j.field].focus(); throw new Error(j.error || 'Could not send.'); }
      form.reset(); token = '';
      status.classList.add('is-ok'); status.textContent = email && DATA.notes.replyHint ? `${DATA.notes.thanks} ${DATA.notes.replyHint}` : DATA.notes.thanks;
      const r = btn.getBoundingClientRect(); burst(r.left + r.width / 2, r.top, 12);
    } catch (err) {
      status.textContent = err.message || 'Could not send right now.';
    } finally { btn.disabled = false; }
  });
}

/* ------------------------------------------------------------ mood picker */
function initMoods() {
  const host = $('[data-yd-moods]');
  if (!host || !DATA.moods?.length) { host?.remove(); return; }
  host.innerHTML = `<button class="yd-round" type="button" aria-expanded="false" aria-controls="yd-moods-panel" aria-label="Change the theme">${icon('palette')}</button>
    <div class="yd-moods__panel" id="yd-moods-panel" role="dialog" aria-label="Pick a theme" hidden>
      <div class="yd-moods__head"><p class="yd-moods__title">Pick a theme</p><button class="yd-moods__close" type="button" aria-label="Close">${icon('close')}</button></div>
      <div class="yd-moods__list">${DATA.moods.map((m) => `
      <a class="yd-mood" href="?mood=${esc(m.id)}" ${m.id === DATA.template ? 'aria-current="true"' : ''}>
        <span class="yd-mood__emoji" aria-hidden="true">${esc(m.emoji)}</span>
        <span><span class="yd-mood__name">${esc(m.label)}</span><span class="yd-mood__desc">${esc(m.mood)}</span></span>
        <span class="yd-mood__sw" aria-hidden="true">${m.swatch.map((c) => `<i style="background:${esc(c)}"></i>`).join('')}</span></a>`).join('')}</div></div>`;
  const btn = $('.yd-round', host), panel = $('.yd-moods__panel', host);
  // Keep the panel inside the screen: as a popover it may use the room above the button; on
  // phones and short screens the CSS turns it into a bottom sheet. Either way it scrolls.
  const fit = () => {
    if (getComputedStyle(panel).position === 'fixed') { panel.style.maxHeight = ''; return; }
    const room = btn.getBoundingClientRect().top - 12 - 12;
    panel.style.maxHeight = `${Math.max(180, Math.min(600, room))}px`;
  };
  const set = (open) => {
    panel.hidden = !open;
    btn.setAttribute('aria-expanded', String(open));
    if (open) {
      fit();
      $('[aria-current="true"]', panel)?.scrollIntoView({ block: 'nearest' });
    }
  };
  btn.addEventListener('click', () => set(panel.hidden));
  $('.yd-moods__close', panel).addEventListener('click', () => { set(false); btn.focus(); });
  addEventListener('resize', () => { if (!panel.hidden) fit(); });
  document.addEventListener('click', (e) => { if (!host.contains(e.target)) set(false); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) { set(false); btn.focus(); } });
}

/* ------------------------------------------------ install as an app (PWA) */
function initApp() {
  const pwa = DATA.pwa || {};
  if (DATA.preview || !('serviceWorker' in navigator)) return;
  if (!pwa.on) {
    // Turned off in the dashboard: remove what an earlier visit installed.
    navigator.serviceWorker.getRegistrations().then((list) => list.forEach((r) => r.unregister())).catch(() => {});
    return;
  }
  if (window.isSecureContext) {
    const register = () => navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' }).catch(() => {});
    if (document.readyState === 'complete') register(); else addEventListener('load', register, { once: true });
  }
  if (pwa.install) initInstall(pwa);
}

function initInstall(pwa) {
  const standalone = matchMedia('(display-mode: standalone)').matches || matchMedia('(display-mode: minimal-ui)').matches || navigator.standalone === true;
  const dock = $('[data-yd-dock]');
  if (standalone || !dock || !window.isSecureContext) return;
  const KEY = 'yd-install-later';
  try { if (Date.now() - Number(localStorage.getItem(KEY) || 0) < 14 * 864e5) return; } catch { /* storage blocked */ }
  const ua = navigator.userAgent;
  const ios = /iP(hone|od|ad)/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
  const macSafari = !ios && /Macintosh/.test(ua) && /Version\/\d+.*Safari\//.test(ua) && !/Chrome|Chromium|CriOS|Edg|Firefox|FxiOS|OPR/.test(ua);
  let deferred = null;
  let shown = false;

  const show = () => {
    if (shown || $('.yd-install', dock)) return;
    shown = true;
    const wrap = document.createElement('div');
    wrap.className = 'yd-install';
    wrap.innerHTML = `<button class="yd-install__go" type="button">${icon('app')}<span>Install app</span></button>
      <button class="yd-install__x" type="button" aria-label="Not now">${icon('close')}</button>`;
    dock.prepend(wrap);
    $('.yd-install__go', wrap).addEventListener('click', async () => {
      if (deferred) {
        const prompt = deferred;
        deferred = null;
        prompt.prompt();
        const choice = await prompt.userChoice.catch(() => null);
        if (choice?.outcome === 'accepted') wrap.remove();
      } else {
        howTo(ios ? 'ios' : 'mac');
      }
    });
    $('.yd-install__x', wrap).addEventListener('click', () => {
      try { localStorage.setItem(KEY, String(Date.now())); } catch { /* storage blocked */ }
      wrap.remove();
    });
  };
  // Wait until the visitor has looked around a little before offering it.
  const later = () => {
    let done = false;
    const go = () => { if (!done) { done = true; removeEventListener('scroll', onScroll); show(); } };
    const onScroll = () => { if (scrollY > innerHeight * 0.8) go(); };
    setTimeout(go, 12000);
    addEventListener('scroll', onScroll, { passive: true });
  };

  addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); deferred = e; later(); });
  addEventListener('appinstalled', () => { $('.yd-install', dock)?.remove(); toast(`${pwa.name || 'The app'} is installed — find it on your home screen ✨`, 4200); });
  if (ios || macSafari) later();

  function howTo(kind) {
    $('.yd-howto')?.remove();
    const steps = kind === 'ios'
      ? [`Tap <b>Share</b> ${icon('share')} in Safari’s toolbar.`, `Choose <b>Add to Home Screen</b> ${icon('plus-square')}.`, 'Tap <b>Add</b> — the app appears on your home screen.']
      : ['In Safari’s menu bar, choose <b>File</b>.', 'Pick <b>Add to Dock…</b>', 'Click <b>Add</b> — the app opens from your Dock.'];
    const box = document.createElement('div');
    box.className = 'yd-howto';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-label', 'Install the app');
    box.innerHTML = `<button class="yd-howto__x" type="button" aria-label="Close">${icon('close')}</button>
      <h2 class="yd-howto__title">Install ${esc(pwa.name || 'this site')} as an app</h2><ol class="yd-howto__steps">${steps.map((s) => `<li>${s}</li>`).join('')}</ol>`;
    document.body.appendChild(box);
    const close = () => { box.remove(); document.removeEventListener('keydown', onKey); };
    const onKey = (e) => { if (e.key === 'Escape') close(); };
    $('.yd-howto__x', box).addEventListener('click', close);
    document.addEventListener('keydown', onKey);
    $('.yd-howto__x', box).focus();
  }
}

/* --------------------------------------------------------------- effects */
const fx = new Set(DATA.effects || []);
function makeCanvas(z = 60) {
  const c = document.createElement('canvas');
  c.className = 'yd-fx'; c.style.zIndex = String(z); c.setAttribute('aria-hidden', 'true');
  document.body.appendChild(c);
  const ctx = c.getContext('2d');
  const dpr = Math.min(1.5, window.devicePixelRatio || 1);
  const size = () => { c.width = innerWidth * dpr; c.height = innerHeight * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0); };
  size(); addEventListener('resize', size);
  return { c, ctx };
}
function loop(step) {
  let last = performance.now(), running = true, id = 0;
  const tick = (t) => { const dt = Math.min(50, t - last); last = t; step(dt, t); if (running) id = requestAnimationFrame(tick); };
  id = requestAnimationFrame(tick);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { running = false; cancelAnimationFrame(id); } else if (!running) { running = true; last = performance.now(); id = requestAnimationFrame(tick); }
  });
}
function cssColor(name, fallback) { return getComputedStyle(root).getPropertyValue(name).trim() || fallback; }

function petals() {
  const { ctx } = makeCanvas(5);
  const colors = [cssColor('--accent', '#ec5f92'), cssColor('--accent-2', '#b39bf0'), '#ffd1e0'];
  const count = calm ? 8 : (innerWidth < 700 ? 10 : 18);
  const P = Array.from({ length: count }, () => spawn(true));
  function spawn(initial) {
    return { x: Math.random() * innerWidth, y: initial ? Math.random() * innerHeight : -20, r: 5 + Math.random() * 7, vy: 0.25 + Math.random() * 0.55,
      sway: Math.random() * Math.PI * 2, rot: Math.random() * Math.PI, vr: (Math.random() - 0.5) * 0.02, c: colors[Math.floor(Math.random() * colors.length)], a: 0.35 + Math.random() * 0.35 };
  }
  loop((dt) => {
    ctx.clearRect(0, 0, innerWidth, innerHeight);
    P.forEach((p, i) => {
      p.sway += 0.012 * dt / 16; p.y += p.vy * dt / 16; p.x += Math.sin(p.sway) * 0.5; p.rot += p.vr * dt / 16;
      if (p.y > innerHeight + 20) P[i] = spawn(false);
      ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.rot); ctx.globalAlpha = p.a; ctx.fillStyle = p.c;
      ctx.beginPath(); ctx.ellipse(0, 0, p.r, p.r * 0.62, 0, 0, Math.PI * 2); ctx.fill(); ctx.restore();
    });
  });
}

function twinkle() {
  const { ctx } = makeCanvas(1);
  const stars = Array.from({ length: calm ? 30 : 70 }, () => ({ x: Math.random(), y: Math.random(), r: Math.random() * 1.3 + 0.3, p: Math.random() * Math.PI * 2, s: 0.5 + Math.random() }));
  const col = cssColor('--accent', '#d9b36f');
  loop((dt, t) => {
    ctx.clearRect(0, 0, innerWidth, innerHeight);
    ctx.fillStyle = col;
    stars.forEach((s) => { ctx.globalAlpha = 0.15 + 0.45 * (0.5 + 0.5 * Math.sin(t / 900 * s.s + s.p)); ctx.beginPath(); ctx.arc(s.x * innerWidth, s.y * innerHeight, s.r, 0, Math.PI * 2); ctx.fill(); });
  });
}

function sparkles() {
  if (!finePointer) return;
  let last = 0;
  addEventListener('pointermove', (e) => {
    const now = performance.now();
    if (now - last < 45) return;
    last = now;
    const s = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    s.setAttribute('class', 'yd-burst');
    s.innerHTML = `<use href="#i-${Math.random() < 0.5 ? 'sparkle' : 'heart'}"/>`;
    s.style.left = `${e.clientX}px`; s.style.top = `${e.clientY}px`;
    s.style.width = s.style.height = `${8 + Math.random() * 8}px`;
    s.style.setProperty('--dx', `${(Math.random() - 0.5) * 30}px`);
    s.style.setProperty('--dy', `${10 + Math.random() * 24}px`);
    if (Math.random() < 0.5) s.style.color = 'var(--accent-2)';
    document.body.appendChild(s);
    setTimeout(() => s.remove(), 900);
  }, { passive: true });
}

function hearts() {
  $$('[data-yd-hearts]').forEach((host) => {
    let alive = 0;
    setInterval(() => {
      if (document.hidden || alive > 7) return;
      const r = host.getBoundingClientRect();
      if (r.bottom < 0 || r.top > innerHeight) return;
      const h = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      h.setAttribute('class', 'yd-float-heart'); h.setAttribute('aria-hidden', 'true');
      h.innerHTML = '<use href="#i-heart"/>';
      h.style.left = `${10 + Math.random() * 80}%`;
      h.style.setProperty('--s', `${0.6 + Math.random() * 0.8}`);
      h.style.setProperty('--x', `${(Math.random() - 0.5) * 60}px`);
      host.appendChild(h); alive++;
      setTimeout(() => { h.remove(); alive--; }, 6000);
    }, calm ? 1800 : 900);
  });
}

function leaves() {
  const { ctx } = makeCanvas(5);
  const colors = [cssColor('--accent', '#4e7b54'), cssColor('--accent-2', '#c67b4e'), '#8aa874', '#b9c79a'];
  const count = calm ? 6 : (innerWidth < 700 ? 8 : 14);
  const L = Array.from({ length: count }, () => spawn(true));
  function spawn(initial) {
    return { x: Math.random() * innerWidth, y: initial ? Math.random() * innerHeight : -30, s: 7 + Math.random() * 9, vy: 0.22 + Math.random() * 0.4,
      sway: Math.random() * Math.PI * 2, swing: 0.5 + Math.random() * 0.8, rot: Math.random() * Math.PI * 2, vr: (Math.random() - 0.5) * 0.015,
      c: colors[Math.floor(Math.random() * colors.length)], a: 0.3 + Math.random() * 0.35 };
  }
  loop((dt) => {
    ctx.clearRect(0, 0, innerWidth, innerHeight);
    L.forEach((p, i) => {
      p.sway += 0.01 * dt / 16; p.y += p.vy * dt / 16; p.x += Math.sin(p.sway) * p.swing; p.rot += p.vr * dt / 16 + Math.cos(p.sway) * 0.004;
      if (p.y > innerHeight + 30) L[i] = spawn(false);
      ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.rot); ctx.globalAlpha = p.a; ctx.fillStyle = p.c;
      ctx.beginPath(); ctx.moveTo(0, -p.s); ctx.quadraticCurveTo(p.s * 0.8, 0, 0, p.s); ctx.quadraticCurveTo(-p.s * 0.8, 0, 0, -p.s); ctx.fill();
      ctx.globalAlpha = p.a * 0.7; ctx.strokeStyle = 'rgba(255,255,255,.75)'; ctx.lineWidth = 0.8;
      ctx.beginPath(); ctx.moveTo(0, -p.s * 0.8); ctx.lineTo(0, p.s * 0.85); ctx.stroke();
      ctx.restore();
    });
  });
}

/* Festive: flames flicker (CSS, via .fx-diyas) and warm embers drift upwards. */
function embers() {
  root.classList.add('fx-diyas');
  const { ctx } = makeCanvas(4);
  const colors = ['#ffd166', '#ffb347', cssColor('--accent', '#e35d0a')];
  const count = calm ? 10 : (innerWidth < 700 ? 14 : 26);
  const E = Array.from({ length: count }, () => spawn(true));
  function spawn(initial) {
    return { x: Math.random() * innerWidth, y: initial ? Math.random() * innerHeight : innerHeight + 10, r: 0.8 + Math.random() * 1.7,
      vy: 0.25 + Math.random() * 0.5, sway: Math.random() * Math.PI * 2, c: colors[Math.floor(Math.random() * colors.length)] };
  }
  loop((dt, t) => {
    ctx.clearRect(0, 0, innerWidth, innerHeight);
    E.forEach((p, i) => {
      p.sway += 0.02 * dt / 16; p.y -= p.vy * dt / 16; p.x += Math.sin(p.sway) * 0.35;
      if (p.y < -10) E[i] = spawn(false);
      ctx.globalAlpha = Math.max(0, 0.45 + 0.4 * Math.sin(t / 300 + p.sway * 3)) * Math.min(1, p.y / (innerHeight * 0.25));
      ctx.fillStyle = p.c; ctx.shadowColor = p.c; ctx.shadowBlur = 8;
      ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2); ctx.fill();
    });
    ctx.shadowBlur = 0;
  });
}

function spotlight() {
  if (!finePointer) return;
  addEventListener('pointermove', (e) => {
    root.style.setProperty('--mx', `${(e.clientX / innerWidth) * 100}%`);
    root.style.setProperty('--my', `${(e.clientY / innerHeight) * 100}%`);
  }, { passive: true });
}

function initEffects() {
  if (reduced || DATA.preview === 'static') return;
  if (fx.has('petals')) petals();
  if (fx.has('twinkle')) twinkle();
  if (fx.has('sparkles')) sparkles();
  if (fx.has('hearts')) hearts();
  if (fx.has('spotlight')) spotlight();
  if (fx.has('grain')) root.classList.add('has-grain');
  if (fx.has('leaves')) leaves();
  if (fx.has('diyas')) embers();
  if (fx.has('sunrays')) root.classList.add('fx-sunrays');
}

/* ------------------------------------------------- dashboard live preview */
function initPreview() {
  if (!DATA.preview) return;
  addEventListener('message', (e) => {
    if (e.origin !== location.origin || e.data?.type !== 'yd-look') return;
    const { vars = {}, frame, motion } = e.data;
    Object.entries(vars).forEach(([k, v]) => root.style.setProperty(k, v));
    if (frame) root.dataset.frame = frame;
    if (motion) root.dataset.motion = motion;
  });
  document.addEventListener('click', (e) => { const a = e.target.closest('a[href]'); if (a && !a.getAttribute('href').startsWith('#')) e.preventDefault(); });
}

/* ------------------------------------------------------------------ misc */
function initMisc() {
  if (location.pathname.replace(/\/$/, '') === '/contact') {
    setTimeout(() => $('#note')?.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth' }), 400);
  }
  $$('[data-year]').forEach((el) => { el.textContent = String(DATA.site?.year || new Date().getFullYear()); });
  $$('[data-yd-talk]').forEach((b) => b.addEventListener('click', () => document.dispatchEvent(new CustomEvent('yd:buddy'))));
  // Burger menus used by some moods.
  $$('[data-yd-menu]').forEach((btn) => {
    const menu = document.getElementById(btn.getAttribute('aria-controls'));
    if (!menu) return;
    const set = (o) => { btn.setAttribute('aria-expanded', String(o)); menu.classList.toggle('is-open', o); root.classList.toggle('menu-open', o); };
    btn.addEventListener('click', () => set(btn.getAttribute('aria-expanded') !== 'true'));
    menu.addEventListener('click', (e) => { if (e.target.closest('a')) set(false); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') set(false); });
  });
}

async function initBuddy() {
  const host = $('[data-yd-buddy]');
  if (!host || !DATA.companion?.enabled) { host?.remove(); return; }
  try {
    const mod = await import(DATA.assets?.buddy || './buddy.js');
    mod.mountBuddy(host, DATA, { toast, $, $$, esc, icon, burst, reduced });
  } catch (err) { console.warn('The chatbot could not load', err); host.remove(); }
}

window.YD = { data: DATA, toast, burst, lightbox, qrSvg, copyText, reduced, calm, likes, demo };

initImages();
initReveals();
initGallery();
initReels();
demo.start();
initContact();
initScroll();
initToc();
initDiyas();
initIndex();
initTilt();
initFlip();
initQr();
initProtection();
initNotes();
initMoods();
initEffects();
initPreview();
initMisc();
initBuddy();
initApp();
document.dispatchEvent(new CustomEvent('yd:ready'));
