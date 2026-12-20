/**
 * gallery.js — editorial masonry, filters and a full-screen lightbox.
 * Vanilla JS: IntersectionObserver, View Transitions (when available),
 * Pointer Events for swipe, and a keyboard-accessible dialog.
 */

const pad = (n) => String(n).padStart(2, '0');
const escapeHtml = (s = '') =>
  String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

export function initGallery(config, { reduced = false, lock, unlock, onOpen, onClose } = {}) {
  const grid = document.getElementById('masonry');
  const filtersEl = document.getElementById('gallery-filters');
  if (!grid || !Array.isArray(config.gallery)) return null;

  const items = config.gallery.map((data, i) => ({ data, index: i, el: buildItem(data, i) }));
  let current = 'all';
  let cols = 0;

  /* ---------- filters (only categories that actually have photographs) ---------- */
  const live = document.createElement('p');
  live.className = 'sr-only';
  live.setAttribute('aria-live', 'polite');
  grid.after(live);

  (config.categories || [{ id: 'all', label: 'All' }]).forEach((cat) => {
    const count = cat.id === 'all' ? items.length : items.filter((it) => it.data.tags?.includes(cat.id)).length;
    if (!count) return;
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'filter';
    b.dataset.filter = cat.id;
    b.dataset.cursor = 'link';
    b.setAttribute('aria-pressed', String(cat.id === 'all'));
    b.innerHTML = `${escapeHtml(cat.label)}<sup aria-hidden="true">${pad(count)}</sup><span class="sr-only"> (${count} photographs)</span>`;
    b.addEventListener('click', () => applyFilter(cat.id, cat.label));
    filtersEl?.appendChild(b);
  });

  const visibleItems = () => items.filter((it) => !it.el.classList.contains('is-filtered'));

  /* ---------- masonry layout ---------- */
  function columnCount() {
    const w = grid.clientWidth || window.innerWidth;
    return w >= 980 ? 3 : w >= 600 ? 2 : 1;
  }

  function layout(force = false) {
    const n = columnCount();
    if (!force && n === cols) return;
    cols = n;
    const weights = n === 3 ? [1.12, 0.86, 1] : n === 2 ? [1, 0.88] : [1];
    grid.style.setProperty('--cols', weights.map((w) => `minmax(0, ${w}fr)`).join(' '));
    grid.dataset.cols = String(n);

    const colEls = weights.map(() => {
      const c = document.createElement('div');
      c.className = 'masonry__col';
      return c;
    });
    grid.replaceChildren(...colEls);

    const gap = parseFloat(getComputedStyle(grid).columnGap) || 24;
    const total = weights.reduce((a, b) => a + b, 0);
    const width = grid.clientWidth - gap * (n - 1);
    const colW = weights.map((w) => (width * w) / total);
    const heights = colEls.map((c) => parseFloat(getComputedStyle(c).marginTop) || 0);
    const rowGap = parseFloat(getComputedStyle(colEls[0]).rowGap) || 48;

    const vis = visibleItems();
    const cost = (it, k, pos) => (n === 1 ? colW[0] * itemWidthFactor(pos) : colW[k]) / (it.data.ratio || 0.75) + 70 + rowGap;
    const assignment = n > 1 && vis.length <= 10 ? balance(vis, n, heights, cost) : null;
    vis.forEach((it, i) => {
      let k = 0;
      if (assignment) k = assignment[i];
      else for (let j = 1; j < n; j++) if (heights[j] < heights[k] - 1) k = j;
      const pos = colEls[k].children.length;
      colEls[k].appendChild(it.el);
      if (!assignment) heights[k] += cost(it, k, pos);
    });
    // filtered-out items stay in the DOM (hidden) so state is preserved
    items.filter((it) => it.el.classList.contains('is-filtered')).forEach((it) => colEls[n - 1].appendChild(it.el));
  }

  /**
   * Small galleries: try every column assignment and keep the most even one
   * (first photograph pinned top-left, order preserved inside each column).
   */
  function balance(list, n, startHeights, cost) {
    let best = null;
    let bestScore = Infinity;
    const assign = new Array(list.length).fill(0);
    const h = startHeights.slice();
    const rec = (i) => {
      if (i === list.length) {
        const max = Math.max(...h);
        const min = Math.min(...h);
        // prefer short overall height, then evenness, then keeping early photos in early columns
        const order = assign.reduce((a, k, j) => a + k * (list.length - j), 0);
        const score = max * 1 + (max - min) * 0.6 + order * 0.5;
        if (score < bestScore) {
          bestScore = score;
          best = assign.slice();
        }
        return;
      }
      for (let k = 0; k < n; k++) {
        if (i === 0 && k !== 0) continue;
        const c = cost(list[i], k, 0);
        h[k] += c;
        assign[i] = k;
        if (Math.max(...h) * 1 < bestScore) rec(i + 1);
        h[k] -= c;
      }
    };
    rec(0);
    return best;
  }

  // single-column rhythm (mirrors CSS)
  function itemWidthFactor(i) {
    return [1, 0.8, 0.9][i % 3];
  }

  function applyFilter(id, label) {
    if (id === current) return;
    current = id;
    filtersEl?.querySelectorAll('.filter').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.filter === id)));

    const update = () => {
      items.forEach((it) => {
        const show = id === 'all' || it.data.tags?.includes(id);
        it.el.classList.toggle('is-filtered', !show);
        if (show) it.el.classList.add('is-in');
      });
      layout(true);
    };

    if (document.startViewTransition && !reduced) {
      items.forEach((it) => (it.el.style.viewTransitionName = `g-item-${it.index}`));
      const vt = document.startViewTransition(update);
      vt.finished.finally(() => items.forEach((it) => (it.el.style.viewTransitionName = '')));
    } else if (!reduced) {
      grid.classList.add('is-switching');
      setTimeout(() => {
        update();
        requestAnimationFrame(() => grid.classList.remove('is-switching'));
      }, 260);
    } else {
      update();
    }
    const count = visibleItems().length;
    live.textContent = id === 'all' ? `Showing all ${count} photographs` : `Showing ${count} photographs in ${label}`;
  }

  layout(true);

  let resizeTimer;
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => layout(false), 120);
  });

  /* ---------- reveal on scroll ---------- */
  if (reduced || !('IntersectionObserver' in window)) {
    items.forEach((it) => it.el.classList.add('is-in'));
  } else {
    const io = new IntersectionObserver(
      (entries) => {
        let n = 0;
        entries.forEach((e) => {
          if (!e.isIntersecting) return;
          e.target.style.setProperty('--delay', `${n++ * 110}ms`);
          e.target.classList.add('is-in');
          io.unobserve(e.target);
        });
      },
      { rootMargin: '0px 0px -8% 0px', threshold: 0.05 }
    );
    items.forEach((it) => io.observe(it.el));
  }

  /* ---------- hearts: show this visitor's own likes, then the first-visit demo ---------- */
  const likes = window.YD?.likes;
  if (likes) items.forEach((it) => it.data.uid && likes.paint(`p:${it.data.uid}`));
  window.YD?.demo?.start();

  /* ---------- lightbox ---------- */
  const lightbox = createLightbox({ lock, unlock, onOpen, onClose, reduced });
  items.forEach((it) => {
    it.el.querySelector('.g-item__btn').addEventListener('click', (e) => {
      const list = visibleItems();
      lightbox.open(
        list.map((x) => x.data),
        list.indexOf(it),
        e.currentTarget
      );
    });
  });

  return { layout, lightbox };
}

/* ======================================================================== */

function buildItem(data, i) {
  const fig = document.createElement('figure');
  fig.className = 'g-item' + (data.shape === 'arch' ? ' g-item--arch' : '');
  fig.style.setProperty('--ratio', String(data.ratio || 0.75));
  fig.dataset.tags = (data.tags || []).join(' ');

  const btn = document.createElement('button');
  btn.type = 'button';
  btn.className = 'g-item__btn';
  btn.dataset.cursor = 'view';
  btn.setAttribute('aria-label', `Open photograph ${i + 1}: ${data.title}`);

  const frame = document.createElement('div');
  frame.className = 'g-item__frame';

  const img = document.createElement('img');
  img.alt = data.alt || data.title || '';
  img.width = data.width || 960;
  img.height = data.height || 1280;
  img.loading = 'lazy';
  img.decoding = 'async';
  if (data.position) img.style.objectPosition = data.position;
  const done = () => {
    img.classList.add('is-loaded');
    frame.classList.add('is-loaded');
  };
  img.addEventListener('load', done, { once: true });
  img.addEventListener(
    'error',
    () => {
      frame.classList.add('is-missing');
    },
    { once: true }
  );
  img.draggable = false;
  if (data.srcset) {
    img.srcset = data.srcset;
    img.sizes = '(max-width: 700px) 92vw, (max-width: 1100px) 46vw, 31vw';
  }
  img.src = data.src;
  if (img.complete && img.naturalWidth) done();

  const lqip = document.createElement('div');
  lqip.className = 'g-item__lqip';
  lqip.setAttribute('aria-hidden', 'true');
  if (data.lqip) lqip.style.backgroundImage = `url("${data.lqip}")`;

  const veil = document.createElement('div');
  veil.className = 'g-item__veil';
  veil.setAttribute('aria-hidden', 'true');

  const open = document.createElement('span');
  open.className = 'g-item__open';
  open.setAttribute('aria-hidden', 'true');
  open.innerHTML = '<svg><use href="#i-arrow-out"/></svg>';

  frame.append(lqip, img, veil, open);
  btn.appendChild(frame);

  const cap = document.createElement('figcaption');
  cap.className = 'g-item__caption';
  cap.innerHTML = `<span class="g-item__num">Nº ${pad(i + 1)}</span><span class="g-item__title">${escapeHtml(
    data.title || ''
  )}</span><span class="g-item__meta">${escapeHtml(data.meta || '')}</span>`;

  fig.append(btn, cap);
  // Hearts (rendered by the server, so the markup matches every other theme).
  if (data.like) {
    fig.insertAdjacentHTML('beforeend', data.like);
    fig.dataset.ydDemo = '';
  }
  return fig;
}

/* ======================================================================== */

function createLightbox({ lock, unlock, onOpen, onClose, reduced }) {
  const el = document.getElementById('lightbox');
  if (!el) return { open() {} };
  const img = el.querySelector('#lightbox-img');
  const title = el.querySelector('#lightbox-title');
  const meta = el.querySelector('#lightbox-meta');
  const idx = el.querySelector('#lightbox-index');
  const total = el.querySelector('#lightbox-total');
  const thumbs = el.querySelector('#lightbox-thumbs');
  const stage = el.querySelector('#lightbox-stage');
  const prev = el.querySelector('.lightbox__nav--prev');
  const next = el.querySelector('.lightbox__nav--next');
  const closeBtn = el.querySelector('.lightbox__close');

  let list = [];
  let index = 0;
  let lastFocus = null;
  let isOpen = false;
  let token = 0;
  let closeTimer = 0;

  function buildThumbs() {
    thumbs.innerHTML = '';
    list.forEach((item, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-label', `Show photograph ${i + 1}: ${item.title}`);
      b.innerHTML = `<img src="${item.src}" alt="" loading="lazy" decoding="async">`;
      const t = b.querySelector('img');
      if (item.position) t.style.objectPosition = item.position;
      b.addEventListener('click', () => go(i - index));
      thumbs.appendChild(b);
    });
  }

  function render(dir = 0) {
    const item = list[index];
    if (!item) return;
    const my = ++token;
    idx.textContent = pad(index + 1);
    total.textContent = pad(list.length);
    title.textContent = item.title || 'Photograph';
    meta.textContent = item.meta || '';
    const like = el.querySelector('.lightbox__like');
    if (like && item.uid) {
      like.dataset.ydLike = `p:${item.uid}`;
      like.setAttribute('aria-label', `Like “${item.title || 'this photograph'}”`);
      window.YD?.likes?.paint(like.dataset.ydLike);
    }
    thumbs.querySelectorAll('button').forEach((b, i) => {
      if (i === index) b.setAttribute('aria-current', 'true');
      else b.removeAttribute('aria-current');
    });
    thumbs.children[index]?.scrollIntoView?.({ block: 'nearest', inline: 'center', behavior: reduced ? 'auto' : 'smooth' });

    img.classList.remove('is-shown');
    img.style.setProperty('--dx', `${dir * 46}px`);

    const pre = new Image();
    pre.decoding = 'async';
    pre.src = item.full || item.src;
    const ready = pre.decode ? pre.decode().catch(() => {}) : Promise.resolve();
    const wait = dir && !reduced ? new Promise((r) => setTimeout(r, 180)) : Promise.resolve();
    Promise.all([ready, wait]).then(() => {
      if (my !== token) return;
      img.src = item.full || item.src;
      img.alt = item.alt || item.title || '';
      img.width = item.width || 960;
      img.height = item.height || 1280;
      img.style.setProperty('--dx', `${-dir * 46}px`);
      requestAnimationFrame(() =>
        requestAnimationFrame(() => {
          if (my !== token) return;
          img.style.setProperty('--dx', '0px');
          img.classList.add('is-shown');
        })
      );
    });

    // warm the neighbours
    [1, -1].forEach((d) => {
      const n = list[(index + d + list.length) % list.length];
      if (n) {
        const p = new Image();
        p.src = n.full || n.src;
      }
    });
  }

  function open(items, i, trigger) {
    clearTimeout(closeTimer);
    list = items;
    index = Math.max(0, i);
    lastFocus = trigger || document.activeElement;
    buildThumbs();
    el.hidden = false;
    lock?.();
    document.documentElement.classList.add('lightbox-open');
    requestAnimationFrame(() => el.classList.add('is-open'));
    isOpen = true;
    render(0);
    onOpen?.();
    closeBtn.focus({ preventScroll: true });
    document.addEventListener('keydown', onKey);
  }

  function close() {
    if (!isOpen) return;
    isOpen = false;
    token++;
    el.classList.remove('is-open');
    img.classList.remove('is-shown');
    document.removeEventListener('keydown', onKey);
    closeTimer = setTimeout(
      () => {
        el.hidden = true;
        img.removeAttribute('src');
      },
      reduced ? 0 : 600
    );
    document.documentElement.classList.remove('lightbox-open');
    unlock?.();
    onClose?.();
    if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus({ preventScroll: true });
  }

  function go(delta) {
    if (!list.length || !delta) return;
    index = (index + delta + list.length) % list.length;
    render(Math.sign(delta));
  }

  function onKey(e) {
    switch (e.key) {
      case 'Escape':
        e.preventDefault();
        close();
        break;
      case 'ArrowRight':
        e.preventDefault();
        go(1);
        break;
      case 'ArrowLeft':
        e.preventDefault();
        go(-1);
        break;
      case 'Home':
        e.preventDefault();
        go(-index);
        break;
      case 'End':
        e.preventDefault();
        go(list.length - 1 - index);
        break;
      case 'Tab': {
        const f = Array.from(el.querySelectorAll('button:not([disabled])')).filter((b) => b.offsetParent !== null);
        if (!f.length) return;
        const first = f[0];
        const last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
        break;
      }
      default:
    }
  }

  prev.addEventListener('click', () => go(-1));
  next.addEventListener('click', () => go(1));
  el.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', close));
  el.querySelector('.lightbox__figure').addEventListener('click', (e) => {
    if (e.target === e.currentTarget) close();
  });

  /* swipe / drag */
  let startX = 0;
  let startY = 0;
  let dx = 0;
  let dragging = false;
  stage.addEventListener('pointerdown', (e) => {
    if (e.target.closest('button')) return;
    dragging = true;
    startX = e.clientX;
    startY = e.clientY;
    dx = 0;
    img.classList.add('is-dragging');
  });
  stage.addEventListener('pointermove', (e) => {
    if (!dragging) return;
    dx = e.clientX - startX;
    if (Math.abs(e.clientY - startY) > Math.abs(dx) * 1.2) return;
    img.style.setProperty('--dx', `${dx * 0.6}px`);
  });
  const end = () => {
    if (!dragging) return;
    dragging = false;
    img.classList.remove('is-dragging');
    if (Math.abs(dx) > 60) go(dx < 0 ? 1 : -1);
    else img.style.setProperty('--dx', '0px');
  };
  stage.addEventListener('pointerup', end);
  stage.addEventListener('pointercancel', end);
  stage.addEventListener('pointerleave', end);

  return { open, close, go };
}
