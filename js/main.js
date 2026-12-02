/**
 * main.js — boots the portfolio.
 *
 * Intro → hero choreography, navigation, custom cursor, scroll reveals,
 * parallax, the editorial ribbon, the cinematic story section and the
 * Three.js stage. Everything runs on one shared requestAnimationFrame loop.
 */
import { CONFIG } from './config.js';
import { initGallery } from './gallery.js';
import { initSocial } from './social.js';

const root = document.documentElement;
root.classList.remove('no-js');
root.classList.add('js');

/* ------------------------------------------------------------------ */
/* Helpers                                                             */
/* ------------------------------------------------------------------ */
const $ = (s, c = document) => c.querySelector(s);
const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const easeInOutCubic = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);
const escapeHtml = (s = '') =>
  String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const getPath = (obj, path) => path.split('.').reduce((o, k) => (o == null ? undefined : o[k]), obj);

const mqReduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const mqFine = window.matchMedia('(hover: hover) and (pointer: fine)');
const reduced = mqReduced.matches;
const touchDevice = !mqFine.matches;
const smallScreen = () => window.innerWidth <= 960;
const mobileGPU = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent) || (touchDevice && window.innerWidth < 1100);

const state = {
  introRunning: true,
  heroVisible: true,
  footerNear: false,
  footerVisible: false,
  lightboxOpen: false,
  menuOpen: false,
  velocity: 0,
  lastY: window.scrollY,
  pointer: { nx: 0, ny: 0 },
};

/* ------------------------------------------------------------------ */
/* One animation loop for everything                                   */
/* ------------------------------------------------------------------ */
const ticker = (() => {
  const fns = new Set();
  let last = performance.now();
  let started = false;
  const frame = (now) => {
    const dt = Math.min((now - last) / 1000, 0.1);
    last = now;
    fns.forEach((fn) => {
      try {
        fn(now / 1000, dt);
      } catch (err) {
        console.error(err);
        fns.delete(fn);
      }
    });
    requestAnimationFrame(frame);
  };
  return {
    add(fn) {
      fns.add(fn);
      return fn;
    },
    remove(fn) {
      fns.delete(fn);
    },
    start() {
      if (started) return;
      started = true;
      requestAnimationFrame((t) => {
        last = t;
        frame(t);
      });
    },
  };
})();

/* ------------------------------------------------------------------ */
/* Scroll lock (keeps the layout from jumping)                         */
/* ------------------------------------------------------------------ */
let lockCount = 0;
function lockScroll() {
  if (lockCount++ > 0) return;
  // compensate for a disappearing desktop scrollbar (never on touch devices)
  const sbw = window.innerWidth - root.clientWidth;
  if (mqFine.matches && sbw > 0 && sbw < 40) document.body.style.paddingRight = `${sbw}px`;
  root.classList.add('is-locked');
}
function unlockScroll() {
  lockCount = Math.max(0, lockCount - 1);
  if (lockCount > 0) return;
  root.classList.remove('is-locked');
  document.body.style.paddingRight = '';
}

/* ------------------------------------------------------------------ */
/* Content from config                                                 */
/* ------------------------------------------------------------------ */
function bindContent() {
  $$('[data-bind]').forEach((el) => {
    const v = getPath(CONFIG, el.dataset.bind);
    if (typeof v === 'string' && v.trim()) el.textContent = v;
  });
  $$('img[data-img]').forEach((img) => {
    const conf = CONFIG.images?.[img.dataset.img];
    if (!conf) return;
    if (conf.src && img.getAttribute('src') !== conf.src) img.setAttribute('src', conf.src);
    if (conf.alt) img.alt = conf.alt;
    if (conf.position) img.style.objectPosition = conf.position;
  });
  $$('[data-year]').forEach((el) => (el.textContent = String(CONFIG.site?.year || new Date().getFullYear())));
  const track = $('#ribbon-track');
  if (track && CONFIG.content?.phrases?.length) {
    track.innerHTML = CONFIG.content.phrases.map((p) => `<span class="ribbon__item">${escapeHtml(p)}</span>`).join('');
  }
}

function watchImages() {
  $$('img').forEach((img) => {
    if (img.dataset.watched) return;
    img.dataset.watched = '1';
    const fail = () => {
      const host = img.closest('.frame, .story__media, .g-item__frame') || img.parentElement;
      host?.classList.add('is-missing');
    };
    if (img.complete && img.getAttribute('src') && img.naturalWidth === 0) fail();
    img.addEventListener('error', fail, { once: true });
  });
}

/* ------------------------------------------------------------------ */
/* Split text into words / characters (accessible)                     */
/* ------------------------------------------------------------------ */
function splitText(el) {
  if (el.dataset.splitDone) return;
  el.dataset.splitDone = '1';
  const mode = el.dataset.split;
  const label = el.textContent.replace(/\s+/g, ' ').trim();
  const visual = document.createElement('span');
  visual.className = 'split';
  visual.setAttribute('aria-hidden', 'true');
  let i = 0;
  const walk = (node, target) => {
    Array.from(node.childNodes).forEach((child) => {
      if (child.nodeType === Node.TEXT_NODE) {
        child.textContent.split(/(\s+)/).forEach((part) => {
          if (!part) return;
          if (/^\s+$/.test(part)) {
            target.appendChild(document.createTextNode(' '));
            return;
          }
          if (mode === 'chars') {
            const line = document.createElement('span');
            line.className = 'split-line';
            Array.from(part).forEach((ch) => {
              const c = document.createElement('span');
              c.className = 'split-c';
              c.textContent = ch;
              c.style.setProperty('--i', String(i++));
              line.appendChild(c);
            });
            target.appendChild(line);
          } else {
            const w = document.createElement('span');
            w.className = 'split-w';
            const inner = document.createElement('span');
            inner.textContent = part;
            inner.style.setProperty('--i', String(i++));
            w.appendChild(inner);
            target.appendChild(w);
          }
        });
      } else if (child.nodeType === Node.ELEMENT_NODE) {
        const clone = child.cloneNode(false);
        clone.removeAttribute('data-bind');
        clone.removeAttribute('id');
        walk(child, clone);
        target.appendChild(clone);
      }
    });
  };
  walk(el, visual);
  const sr = document.createElement('span');
  sr.className = 'sr-only';
  sr.textContent = label;
  el.replaceChildren(sr, visual);
}

/* ------------------------------------------------------------------ */
/* Three.js stage                                                      */
/* ------------------------------------------------------------------ */
let stage = null;
const stageEl = $('.stage');
const canvas = $('#stage-canvas');

function webglAvailable() {
  try {
    const c = document.createElement('canvas');
    return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl')));
  } catch (e) {
    return false;
  }
}

function fallbackToCss() {
  root.classList.add('no-webgl');
  root.classList.remove('webgl-ready');
  stageEl?.classList.remove('is-ready');
  if (stage) {
    try {
      stage.dispose();
    } catch (e) {
      /* ignore */
    }
    stage = null;
  }
}

async function loadStage() {
  if (!canvas || !webglAvailable()) {
    fallbackToCss();
    return;
  }
  try {
    const { createStage } = await import('./three-scene.js');
    stage = createStage(canvas, { mobile: mobileGPU, reducedMotion: reduced, onContextLost: fallbackToCss });
    stage.setTarget(stageTarget(), true);
    stage.update(0, 0.016);
    requestAnimationFrame(() => stageEl.classList.add('is-ready'));
    root.classList.add('webgl-ready');
  } catch (err) {
    console.warn('[stage] WebGL scene unavailable — using the CSS fallback.', err);
    fallbackToCss();
  }
}

function stageTarget() {
  const vw = window.innerWidth;
  const vh = window.innerHeight;
  if (state.introRunning) {
    return { x: vw / 2, y: vh * 0.46, r: Math.min(vw, vh) * (smallScreen() ? 0.24 : 0.2), night: 0 };
  }
  if (state.footerNear && !state.heroVisible) {
    const t = $('.footer__thanks');
    const r = t ? t.getBoundingClientRect() : { left: 0, top: vh / 2, width: vw, height: 0 };
    return { x: r.left + r.width / 2, y: r.top + r.height / 2, r: Math.min(vw, vh) * 0.2, night: 1 };
  }
  const p = $('.hero__portrait')?.getBoundingClientRect();
  if (!p) return { x: vw * 0.6, y: vh * 0.4, r: vh * 0.12, night: 0 };
  if (smallScreen()) return { x: p.right - p.width * 0.1, y: p.top + p.height * 0.02, r: p.width * 0.16, night: 0 };
  return { x: p.left + p.width * 0.015, y: p.top + p.height * 0.3, r: p.width * 0.2, night: 0 };
}

let lastNight = 0;
function stageFrame(t, dt) {
  if (!stage) return;
  const active =
    !document.hidden && !state.lightboxOpen && !state.menuOpen && (state.introRunning || state.heroVisible || state.footerVisible);
  stage.setActive(active);
  if (!active) return;
  const target = stageTarget();
  const jump = target.night !== lastNight; // hero ↔ footer are never on screen together
  lastNight = target.night;
  stage.setTarget(target, jump);
  stage.setPointer(state.pointer.nx, state.pointer.ny);
  stage.setScrollVelocity(state.velocity);
  stage.update(t, dt);
}

/* ------------------------------------------------------------------ */
/* Intro                                                               */
/* ------------------------------------------------------------------ */
function runIntro(stagePromise) {
  const intro = $('#intro');
  const hero = $('.hero');
  const countEl = $('#intro-count');
  if (!intro) {
    state.introRunning = false;
    hero?.classList.add('is-in');
    return;
  }

  $$('[data-intro-split]', intro).forEach((line) => {
    const text = line.textContent.trim();
    line.textContent = '';
    Array.from(text).forEach((ch, i) => {
      const s = document.createElement('span');
      s.className = 'split-c';
      s.textContent = ch;
      s.style.setProperty('--i', String(i));
      line.appendChild(s);
    });
  });

  const deepLink = location.hash && location.hash.length > 1 && document.getElementById(location.hash.slice(1));
  root.classList.add('is-intro');
  lockScroll();

  const heroImg = $('.hero__arch img');
  const imgReady = !heroImg
    ? Promise.resolve()
    : new Promise((resolve) => {
        if (heroImg.complete) return resolve();
        heroImg.addEventListener('load', resolve, { once: true });
        heroImg.addEventListener('error', resolve, { once: true });
      }).then(() => (heroImg.decode && heroImg.naturalWidth ? heroImg.decode().catch(() => {}) : null));
  const fontsReady = document.fonts ? document.fonts.ready.catch(() => {}) : Promise.resolve();
  // Required: hero photograph + type. The 3D stage is welcome but never holds the page hostage.
  let required = 0;
  let stageDone = false;
  [imgReady, fontsReady].forEach((p) => Promise.resolve(p).finally(() => required++));
  Promise.resolve(stagePromise).finally(() => (stageDone = true));

  const minTime = reduced ? 0 : 2600;
  const stageGrace = 1100;
  const maxTime = reduced ? 1200 : 4600;
  const start = performance.now();
  let shown = 0;
  let finished = false;

  const finish = (viaSkip = false) => {
    if (finished) return;
    finished = true;
    countEl.textContent = '100';
    intro.classList.add('is-leaving');
    state.introRunning = false;
    const settle = reduced ? 0 : 420;
    setTimeout(() => {
      root.classList.remove('is-intro');
      unlockScroll();
      hero?.classList.add('is-in');
      measureParallax();
      if (deepLink) {
        const el = document.getElementById(location.hash.slice(1));
        if (el) window.scrollTo(0, el.getBoundingClientRect().top + window.scrollY);
      }
      if (viaSkip) (deepLink || hero)?.focus?.({ preventScroll: true });
    }, settle);
    setTimeout(() => intro.classList.add('is-done'), reduced ? 50 : 1300);
  };

  $('#intro-skip')?.addEventListener('click', () => finish(true));
  window.addEventListener(
    'keydown',
    (e) => {
      if (!finished && (e.key === 'Escape' || e.key === 'Enter' || e.key === ' ')) {
        if (document.activeElement && document.activeElement.id === 'intro-skip' && e.key !== 'Escape') return;
        finish(true);
      }
    },
    { capture: true }
  );

  if (deepLink) {
    // the visitor asked for a specific section — keep the intro to a breath
    setTimeout(() => finish(false), 250);
    return;
  }

  const tick = () => {
    if (finished) return;
    const elapsed = performance.now() - start;
    const stageOk = stageDone || elapsed > minTime + stageGrace;
    const real = (required + (stageOk ? 1 : 0)) / 3;
    const timeP = minTime ? Math.min(elapsed / minTime, 1) : 1;
    const target = Math.min(timeP, real >= 1 ? 1 : 0.18 + real * 0.62);
    shown = reduced ? target : shown + (target - shown) * 0.1;
    if (target === 1 && shown > 0.985) shown = 1;
    countEl.textContent = String(Math.round(shown * 100)).padStart(3, '0');
    if (shown >= 1) setTimeout(() => finish(false), reduced ? 0 : 240);
    else if (elapsed > maxTime) finish(false);
    else requestAnimationFrame(tick);
  };
  requestAnimationFrame(tick);
}

/* ------------------------------------------------------------------ */
/* Reveals                                                             */
/* ------------------------------------------------------------------ */
function initReveals() {
  const targets = $$('[data-reveal], [data-reveal-img], [data-split="words"]').filter((el) => !el.closest('.hero'));
  // stagger siblings that reveal together
  const groups = new Map();
  targets.forEach((el) => {
    if (el.style.getPropertyValue('--delay')) return;
    const key = el.parentElement;
    const n = groups.get(key) || 0;
    groups.set(key, n + 1);
    if (n) el.style.setProperty('--delay', `${Math.min(n, 6) * 90}ms`);
  });
  if (reduced || !('IntersectionObserver' in window)) {
    targets.forEach((t) => t.classList.add('is-in'));
    return;
  }
  const io = new IntersectionObserver(
    (entries) => {
      entries.forEach((e) => {
        if (e.isIntersecting) {
          e.target.classList.add('is-in');
          io.unobserve(e.target);
        }
      });
    },
    { rootMargin: '0px 0px -10% 0px', threshold: 0.01 }
  );
  targets.forEach((t) => io.observe(t));
}

/* ------------------------------------------------------------------ */
/* Navigation                                                          */
/* ------------------------------------------------------------------ */
function initNav() {
  const header = $('#site-header');
  const links = $$('.nav__links a[data-nav]');
  const indicator = $('.nav__indicator');
  let current = '';

  const moveIndicator = () => {
    const a = links.find((l) => l.dataset.nav === current);
    if (!a || !indicator) return;
    indicator.style.setProperty('--x', `${a.offsetLeft + a.offsetWidth / 2 - 2.5}px`);
    indicator.classList.add('is-on');
  };
  const setActive = (id) => {
    if (!id || id === current) return;
    current = id;
    links.forEach((a) => {
      if (a.dataset.nav === id) a.setAttribute('aria-current', 'true');
      else a.removeAttribute('aria-current');
    });
    moveIndicator();
  };

  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((e) => {
          if (e.isIntersecting) setActive(e.target.dataset.navSection);
        });
      },
      { rootMargin: '-46% 0px -53% 0px', threshold: 0 }
    );
    $$('[data-nav-section]').forEach((s) => io.observe(s));
  }
  setActive('home');
  window.addEventListener('resize', moveIndicator);
  document.fonts?.ready.then(moveIndicator);

  let lastY = window.scrollY;
  ticker.add(() => {
    const y = window.scrollY;
    header.classList.toggle('is-scrolled', y > 24);
    if (!state.menuOpen && !state.introRunning) {
      if (y > lastY + 4 && y > window.innerHeight * 0.7) header.classList.add('is-hidden');
      else if (y < lastY - 4 || y < 80) header.classList.remove('is-hidden');
    }
    lastY = y;
  });
  header.addEventListener('focusin', () => header.classList.remove('is-hidden'));
}

function initMenu() {
  const toggle = $('.nav__toggle');
  const menu = $('#mobile-menu');
  if (!toggle || !menu) return;
  const label = toggle.querySelector('.sr-only');
  const focusables = () => [toggle, ...$$('a', menu)];

  const open = () => {
    state.menuOpen = true;
    root.classList.add('menu-open');
    lockScroll();
    menu.inert = false;
    toggle.setAttribute('aria-expanded', 'true');
    if (label) label.textContent = 'Close menu';
    setTimeout(() => $('a', menu)?.focus({ preventScroll: true }), 350);
  };
  const close = (restore = true) => {
    if (!state.menuOpen) return;
    state.menuOpen = false;
    root.classList.remove('menu-open');
    unlockScroll();
    menu.inert = true;
    toggle.setAttribute('aria-expanded', 'false');
    if (label) label.textContent = 'Open menu';
    if (restore) toggle.focus({ preventScroll: true });
  };
  toggle.addEventListener('click', () => (state.menuOpen ? close() : open()));
  menu.addEventListener('click', (e) => {
    if (e.target.closest('a')) close(false);
  });
  document.addEventListener('keydown', (e) => {
    if (!state.menuOpen) return;
    if (e.key === 'Escape') close();
    if (e.key === 'Tab') {
      const f = focusables();
      const first = f[0];
      const last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });
  window.addEventListener('resize', () => {
    if (!smallScreen()) close(false);
  });
}

/* ------------------------------------------------------------------ */
/* Smooth anchor scrolling                                             */
/* ------------------------------------------------------------------ */
let scrollAnim = 0;
function animateScroll(to, done) {
  cancelAnimationFrame(scrollAnim);
  const from = window.scrollY;
  const dist = to - from;
  if (reduced || Math.abs(dist) < 2) {
    window.scrollTo(0, to);
    done?.();
    return;
  }
  const dur = clamp(Math.abs(dist) * 0.4, 650, 1700);
  const start = performance.now();
  let cancelled = false;
  const cancel = () => {
    cancelled = true;
  };
  window.addEventListener('wheel', cancel, { once: true, passive: true });
  window.addEventListener('touchstart', cancel, { once: true, passive: true });
  const step = (now) => {
    if (cancelled) return;
    const p = clamp((now - start) / dur, 0, 1);
    window.scrollTo(0, from + dist * easeInOutCubic(p));
    if (p < 1) scrollAnim = requestAnimationFrame(step);
    else {
      window.removeEventListener('wheel', cancel);
      window.removeEventListener('touchstart', cancel);
      done?.();
    }
  };
  scrollAnim = requestAnimationFrame(step);
}

function initAnchors() {
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href^="#"]');
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey) return;
    const id = a.getAttribute('href').slice(1);
    const target = id && document.getElementById(id);
    if (!target) return;
    e.preventDefault();
    const top = id === 'home' ? 0 : target.getBoundingClientRect().top + window.scrollY;
    animateScroll(top, () => target.focus?.({ preventScroll: true }));
    if (history.replaceState) history.replaceState(null, '', id === 'home' ? location.pathname + location.search : `#${id}`);
  });

  const toTop = $('#to-top');
  if (toTop) {
    toTop.addEventListener('click', () => animateScroll(0, () => $('.hero')?.focus({ preventScroll: true })));
    let shown = false;
    let lastP = -1;
    ticker.add(() => {
      const max = root.scrollHeight - window.innerHeight;
      const p = max > 0 ? clamp(window.scrollY / max, 0, 1) : 0;
      if (Math.abs(p - lastP) > 0.001) {
        toTop.style.setProperty('--progress', p.toFixed(4));
        lastP = p;
      }
      const vis = window.scrollY > window.innerHeight * 0.9;
      if (vis !== shown) {
        shown = vis;
        toTop.classList.toggle('is-visible', vis);
      }
    });
  }
}

/* ------------------------------------------------------------------ */
/* Pointer + custom cursor                                             */
/* ------------------------------------------------------------------ */
function initPointer() {
  window.addEventListener(
    'pointermove',
    (e) => {
      state.pointer.nx = (e.clientX / window.innerWidth) * 2 - 1;
      state.pointer.ny = -((e.clientY / window.innerHeight) * 2 - 1);
    },
    { passive: true }
  );
}

function initCursor() {
  if (!mqFine.matches || reduced) return;
  const cursor = $('.cursor');
  const dot = $('.cursor__dot');
  const ring = $('.cursor__ring');
  const label = $('.cursor__label');
  if (!cursor) return;
  root.classList.add('has-cursor');
  cursor.classList.add('is-hidden');
  let x = -100;
  let y = -100;
  let rx = -100;
  let ry = -100;
  let seen = false;

  window.addEventListener(
    'pointermove',
    (e) => {
      if (e.pointerType && e.pointerType !== 'mouse') return;
      x = e.clientX;
      y = e.clientY;
      if (!seen) {
        seen = true;
        rx = x;
        ry = y;
        cursor.classList.remove('is-hidden');
      }
    },
    { passive: true }
  );
  document.addEventListener('mouseleave', () => cursor.classList.add('is-hidden'));
  document.addEventListener('mouseenter', () => seen && cursor.classList.remove('is-hidden'));
  document.addEventListener('mouseover', (e) => {
    const t = e.target.closest?.('[data-cursor], a, button');
    const mode = t ? t.dataset.cursor || 'link' : '';
    cursor.classList.toggle('is-view', mode === 'view');
    cursor.classList.toggle('is-link', mode === 'link');
    const dark = !!e.target.closest?.('[data-theme="dark"], .lightbox, .s-card--featured');
    cursor.classList.toggle('is-light', dark);
    if (label) label.textContent = mode === 'view' ? 'View' : '';
  });

  ticker.add((t, dt) => {
    const k = 1 - Math.exp(-dt * 16);
    rx += (x - rx) * k;
    ry += (y - ry) * k;
    dot.style.transform = `translate3d(${x}px, ${y}px, 0)`;
    ring.style.transform = `translate3d(${rx.toFixed(2)}px, ${ry.toFixed(2)}px, 0)`;
  });
}

/* ------------------------------------------------------------------ */
/* Parallax                                                            */
/* ------------------------------------------------------------------ */
let parallaxItems = [];
function measureParallax() {
  parallaxItems.forEach((it) => {
    it.el.style.transform = '';
    const r = it.el.getBoundingClientRect();
    it.top = r.top + window.scrollY;
    it.h = r.height;
  });
}
function initParallax() {
  if (reduced) return;
  parallaxItems = $$('[data-speed]').map((el) => ({ el, speed: parseFloat(el.dataset.speed) || 0, top: 0, h: 0, on: true }));
  if (!parallaxItems.length) return;
  measureParallax();
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(
      (entries) => entries.forEach((e) => {
        const it = parallaxItems.find((p) => p.el === e.target);
        if (it) it.on = e.isIntersecting;
      }),
      { rootMargin: '25% 0px 25% 0px' }
    );
    parallaxItems.forEach((it) => io.observe(it.el));
  }
  let timer;
  const remeasure = () => {
    clearTimeout(timer);
    timer = setTimeout(measureParallax, 150);
  };
  window.addEventListener('resize', remeasure);
  window.addEventListener('load', remeasure);
  if ('ResizeObserver' in window) new ResizeObserver(remeasure).observe(document.body);

  ticker.add(() => {
    const vh = window.innerHeight;
    const sy = window.scrollY;
    for (const it of parallaxItems) {
      if (!it.on) continue;
      const offset = (it.top + it.h / 2 - (sy + vh / 2)) * it.speed;
      it.el.style.transform = `translate3d(0, ${offset.toFixed(2)}px, 0)`;
    }
  });
}

/* ------------------------------------------------------------------ */
/* Ribbon (editorial marquee)                                          */
/* ------------------------------------------------------------------ */
function initRibbon() {
  const ribbon = $('.ribbon');
  const track = $('#ribbon-track');
  if (!ribbon || !track) return;
  const original = track.innerHTML;
  let setW = 0;
  let x = 0;
  let dir = -1;
  let visible = true;

  const build = () => {
    track.innerHTML = original;
    let guard = 0;
    while (track.scrollWidth < window.innerWidth * 1.15 && guard++ < 10) track.insertAdjacentHTML('beforeend', original);
    setW = track.scrollWidth;
    track.insertAdjacentHTML('beforeend', track.innerHTML); // two identical halves
  };
  build();
  document.fonts?.ready.then(build);
  let t;
  window.addEventListener('resize', () => {
    clearTimeout(t);
    t = setTimeout(build, 200);
  });
  if (reduced) return;

  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([e]) => (visible = e.isIntersecting)).observe(ribbon);
  }
  ticker.add((time, dt) => {
    if (!visible || !setW) return;
    if (state.velocity > 30) dir = -1;
    else if (state.velocity < -30) dir = 1;
    const speed = 36 + Math.min(Math.abs(state.velocity) * 0.16, 520);
    x += dir * speed * dt;
    if (x <= -setW) x += setW;
    if (x > 0) x -= setW;
    track.style.transform = `translate3d(${x.toFixed(2)}px, 0, 0)`;
  });
}

/* ------------------------------------------------------------------ */
/* Cinematic story (arch window → full bleed)                          */
/* ------------------------------------------------------------------ */
function initStory() {
  const section = $('#story');
  if (!section) return;
  if (reduced) {
    section.classList.add('is-static', 'is-quote');
    return;
  }
  let visible = false;
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([e]) => (visible = e.isIntersecting), { rootMargin: '10% 0px 10% 0px' }).observe(section);
  } else visible = true;

  let lastP = -1;
  ticker.add(() => {
    if (!visible) return;
    const r = section.getBoundingClientRect();
    const vh = window.innerHeight;
    const total = Math.max(r.height - vh, 1);
    const p = clamp(-r.top / total, 0, 1);
    if (Math.abs(p - lastP) < 0.0005) return;
    lastP = p;
    const e = easeInOutCubic(clamp(p / 0.58, 0, 1));
    const narrow = window.innerWidth < 720;
    const ix = lerp(narrow ? 10 : 33, 0, e);
    const it = lerp(narrow ? 16 : 14, 0, e);
    const ib = lerp(narrow ? 12 : 9, 0, e);
    const visibleW = window.innerWidth * (1 - (2 * ix) / 100);
    section.style.setProperty('--ix', `${ix.toFixed(3)}%`);
    section.style.setProperty('--it', `${it.toFixed(3)}%`);
    section.style.setProperty('--ib', `${ib.toFixed(3)}%`);
    section.style.setProperty('--rad', `${((visibleW / 2) * (1 - e)).toFixed(1)}px`);
    section.style.setProperty('--sc', (lerp(1.24, 1.02, e) + p * 0.03).toFixed(4));
    section.style.setProperty('--shade', clamp((p - 0.3) / 0.3, 0, 1).toFixed(3));
    section.classList.toggle('is-quote', p > 0.5);
  });
}

/* ------------------------------------------------------------------ */
/* Craft (career) — panel easing + hover preview                       */
/* ------------------------------------------------------------------ */
function initCraft() {
  const section = $('#craft');
  const panel = $('.craft__panel');
  if (!section || !panel) return;
  let visible = false;
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([e]) => (visible = e.isIntersecting)).observe(section);
  }
  if (!reduced) {
    ticker.add(() => {
      if (!visible) return;
      const r = section.getBoundingClientRect();
      const vh = window.innerHeight;
      const p = clamp(1 - (r.top - vh * 0.08) / (vh * 0.92), 0, 1);
      const e = easeOutCubic(p);
      panel.style.setProperty('--s', (0.93 + 0.07 * e).toFixed(4));
      panel.style.setProperty('--r', `${(48 - 24 * e).toFixed(1)}px`);
    });
  }

  const preview = $('.craft__preview');
  const img = preview?.querySelector('img');
  if (!preview || !img || !mqFine.matches) return;
  let tx = 0;
  let ty = 0;
  let px = 0;
  let py = 0;
  let on = false;
  panel.addEventListener('pointermove', (e) => {
    const r = panel.getBoundingClientRect();
    const s = r.width / panel.offsetWidth || 1;
    tx = (e.clientX - r.left) / s;
    ty = (e.clientY - r.top) / s;
  });
  $$('.craft__item', panel).forEach((item) => {
    item.addEventListener('pointerenter', () => {
      if (item.dataset.preview && img.getAttribute('src') !== item.dataset.preview) img.src = item.dataset.preview;
      if (!on) {
        px = tx;
        py = ty;
      }
      on = true;
      panel.classList.add('is-previewing');
    });
    item.addEventListener('pointerleave', () => {
      on = false;
      panel.classList.remove('is-previewing');
    });
  });
  ticker.add((t, dt) => {
    if (!on) return;
    const k = 1 - Math.exp(-dt * 9);
    px += (tx - px) * k;
    py += (ty - py) * k;
    preview.style.setProperty('--x', `${px.toFixed(1)}px`);
    preview.style.setProperty('--y', `${py.toFixed(1)}px`);
    preview.style.setProperty('--rot', `${clamp((tx - px) * 0.05, -8, 8).toFixed(2)}deg`);
  });
}

/* ------------------------------------------------------------------ */
/* Toast                                                               */
/* ------------------------------------------------------------------ */
let toastTimer = 0;
function toast(message) {
  const el = $('#toast');
  if (!el) return;
  el.innerHTML = `<svg aria-hidden="true"><use href="#i-check"/></svg><span>${escapeHtml(message)}</span>`;
  el.classList.add('is-visible');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove('is-visible'), 2400);
}

/* ------------------------------------------------------------------ */
/* Observers for the stage                                             */
/* ------------------------------------------------------------------ */
function initStageObservers() {
  const hero = $('.hero');
  const footer = $('.footer');
  if (!('IntersectionObserver' in window)) return;
  if (hero) new IntersectionObserver(([e]) => (state.heroVisible = e.isIntersecting)).observe(hero);
  if (footer) {
    new IntersectionObserver(([e]) => (state.footerNear = e.isIntersecting), { rootMargin: '0px 0px 70% 0px' }).observe(footer);
    new IntersectionObserver(([e]) => (state.footerVisible = e.isIntersecting)).observe(footer);
    const bottom = footer.querySelector('.footer__bottom');
    if (bottom) new IntersectionObserver(([e]) => root.classList.toggle('at-footer', e.isIntersecting)).observe(bottom);
  }
}

/* ------------------------------------------------------------------ */
/* Boot                                                                */
/* ------------------------------------------------------------------ */
function boot() {
  bindContent();
  $$('[data-split]').forEach(splitText);
  watchImages();

  initSocial(CONFIG, { toast });
  initGallery(CONFIG, {
    reduced,
    lock: lockScroll,
    unlock: unlockScroll,
    onOpen: () => (state.lightboxOpen = true),
    onClose: () => (state.lightboxOpen = false),
  });

  initReveals();
  initNav();
  initMenu();
  initAnchors();
  initPointer();
  initCursor();
  initParallax();
  initRibbon();
  initStory();
  initCraft();
  initStageObservers();

  // scroll velocity (shared)
  ticker.add((t, dt) => {
    const y = window.scrollY;
    const v = dt > 0 ? (y - state.lastY) / dt : 0;
    state.velocity += (v - state.velocity) * 0.2;
    state.lastY = y;
  });
  ticker.add(stageFrame);

  let resizeTimer;
  let lastW = window.innerWidth;
  let lastH = window.innerHeight;
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
      const w = window.innerWidth;
      const h = window.innerHeight;
      // ignore mobile URL-bar height jitter
      if (touchDevice && w === lastW && Math.abs(h - lastH) < 140) return;
      lastW = w;
      lastH = h;
      stage?.resize();
    }, 120);
  });

  window.addEventListener('pagehide', (e) => {
    if (!e.persisted && stage) stage.dispose();
  });

  ticker.start();
  // Let the hero photograph and fonts win the network race; the 3D stage follows a beat later.
  const heroImg = $('.hero__arch img');
  const heroReady = new Promise((resolve) => {
    if (!heroImg || heroImg.complete) return resolve();
    heroImg.addEventListener('load', resolve, { once: true });
    heroImg.addEventListener('error', resolve, { once: true });
    setTimeout(resolve, 1400);
  });
  const stagePromise = heroReady.then(loadStage);
  runIntro(stagePromise);
}

boot();
