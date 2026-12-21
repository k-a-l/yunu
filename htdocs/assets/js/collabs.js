/**
 * collabs.js — Collaborations on the site:
 * - the details view: tap a company or product card (or open a #collab/<company>[/<product>]
 *   link) and a panel shows everything, with Visit / Buy buttons (through /go.php, which
 *   counts the click), the promo code to copy and a Share button; Back closes it;
 * - the pop-ups (flash) for promoted companies (partnership tiles) and products, in three
 *   designs switched on in the dashboard: full-screen stories, a card in the middle of the page
 *   and a tile in a corner. Each either moves on by itself after the seconds set there (with
 *   Skip, pause on hover / hold) or stays until the visitor closes it with ×.
 * Loaded only when the page has collaborations (see _shared/head.php).
 */
const YD = window.YD || {};
const DATA = YD.data || JSON.parse(document.getElementById('yd-data')?.textContent || '{}');
const C = DATA.collabs;
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const root = document.documentElement;
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches || root.dataset.motion === 'off';
const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const icon = (id) => `<svg class="ico" aria-hidden="true" focusable="false"><use href="#i-${id}"/></svg>`;
const PAUSE = '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5h3v14H8zM13 5h3v14h-3z" fill="currentColor"/></svg>';
const PLAY = '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5.5v13l11-6.5z" fill="currentColor"/></svg>';
const vars = (c) => (c && c.from ? `--g1:${c.from};--g2:${c.to};--ga:${Number(c.angle) || 135}deg;--gi:${c.text}` : '');
const initial = (name) => esc(String(name || '?').trim().charAt(0).toUpperCase());
const pic = (i, sizes, cls = '', alt = '') => (i
  ? `<picture class="${cls}${i.alpha ? ' is-clear' : ''}">${i.webp ? `<source type="image/webp" srcset="${esc(i.webp)}" sizes="${esc(sizes)}">` : ''}<img src="${esc(i.src)}" srcset="${esc(i.srcset)}" sizes="${esc(sizes)}" width="${i.w}" height="${i.h}" alt="${esc(alt)}" decoding="async" draggable="false"></picture>`
  : '');
const price = (p, cls) => (p.sale ? `<span class="${cls}"><b>${esc(p.sale)}</b> <s>${esc(p.price)}</s></span>` : p.price ? `<span class="${cls}"><b>${esc(p.price)}</b></span>` : '');
const toast = (msg) => (YD.toast ? YD.toast(msg) : null);
const copy = async (text, done = 'Copied ✨') => {
  let ok = false;
  try { ok = YD.copyText ? await YD.copyText(text) : (await navigator.clipboard.writeText(text), true); } catch { ok = false; }
  toast(ok ? done : 'Couldn’t copy — select it and copy it by hand.');
};

function focusTrap(box, e) {
  if (e.key !== 'Tab') return;
  const f = $$('a[href], button:not([disabled]), [tabindex="0"]', box).filter((el) => el.offsetParent !== null || el === document.activeElement);
  if (!f.length) return;
  if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
  else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
}

/* -------------------------------------------------------------- details view */
const brandBy = (slug) => (C?.brands || []).find((b) => b.slug === slug);
let sheet = null;
let panel = null;
let opener = null;
let shown = '';
let isOpen = false;

const codeHtml = (code, note) => (code
  ? `<div class="yd-code"><span><b>${esc(code)}</b>${note ? `<br><small>${esc(note)}</small>` : ''}</span><button type="button" data-cx-copy="${esc(code)}">${icon('copy')} Copy code</button></div>`
  : '');

const cardHtml = (b, p) => `<li><button class="yd-pick" type="button" data-cx-open="${esc(b.slug)}/${esc(p.slug)}" style="${vars(p.colors || b.colors)}">
  <span class="yd-pick__media">${p.images[0] ? pic(p.images[0], '(max-width: 640px) 46vw, 280px', 'yd-pick__img', p.name) : `<span class="yd-pick__ph">${initial(p.name)}</span>`}</span>
  <span class="yd-pick__name">${esc(p.name)}</span>${price(p, 'yd-pick__price')}</button></li>`;

function brandHtml(b) {
  const host = b.host ? b.host : 'their site';
  return `<button class="yd-cx__x" type="button" data-cx-close aria-label="Close">${icon('close')}</button>
  <header class="yd-cx__hero${b.cover ? ' has-cover' : ''}">${pic(b.cover, '(max-width: 640px) 100vw, 600px')}
    <div class="yd-cx__id"><span class="yd-cx__logo">${b.logo ? pic(b.logo, '80px') : initial(b.name)}</span>
      <div><h2 class="yd-cx__name" id="yd-cx-title" tabindex="-1">${esc(b.name)}</h2></div></div>
    ${b.label ? `<span class="yd-cx__label">${esc(b.label)}</span>` : ''}
    ${b.tagline ? `<p class="yd-cx__tagline">${esc(b.tagline)}</p>` : ''}
    <div class="yd-cx__actions">
      ${b.go ? `<a class="yd-cx__btn" href="${esc(b.go)}" target="_blank" rel="sponsored noopener">Visit ${esc(host)} ${icon('arrow-out')}</a>` : ''}
      <button class="yd-cx__btn yd-cx__btn--ghost" type="button" data-cx-share>${icon('share')} Share</button>
    </div>
    ${codeHtml(b.code, b.codeNote)}
  </header>
  <div class="yd-cx__body">
    ${b.about ? `<p class="yd-cx__about">${esc(b.about)}</p>` : ''}
    ${b.products.length ? `<h3 class="yd-cx__h">Products</h3><ul class="yd-cx__grid">${b.products.map((p) => cardHtml(b, p)).join('')}</ul>` : ''}
    ${C.disclosure ? `<p class="yd-cx__note">${esc(C.disclosure)}</p>` : ''}
  </div>`;
}

function productHtml(b, p) {
  const slides = p.images.length ? p.images.map((i, n) => `<div class="yd-cx__slide">${pic(i, '(max-width: 640px) 100vw, 600px', '', n === 0 ? p.name : '')}</div>`).join('')
    : `<div class="yd-cx__slide"><span class="yd-pick__ph">${initial(p.name)}</span></div>`;
  const dots = p.images.length > 1 ? `<div class="yd-cx__dots">${p.images.map((_, n) => `<button type="button" data-cx-dot="${n}" aria-label="Photo ${n + 1} of ${p.images.length}"${n === 0 ? ' aria-current="true"' : ''}></button>`).join('')}</div>` : '';
  const fields = p.fields.length ? `<dl class="yd-cx__fields">${p.fields.map((f) => `<div><dt>${esc(f.label)}</dt><dd>${esc(f.value)}</dd></div>`).join('')}</dl>` : '';
  const more = b.products.filter((x) => x.slug !== p.slug);
  return `<button class="yd-cx__x" type="button" data-cx-close aria-label="Close">${icon('close')}</button>
  <div class="yd-cx__gallery"><div class="yd-cx__slides" data-cx-slides>${slides}</div>${dots}</div>
  <div class="yd-cx__body">
    <div class="yd-cx__ptitle"><small>${esc(b.name)}${b.label ? ` · ${esc(b.label)}` : ''}</small><h2 id="yd-cx-title" tabindex="-1">${esc(p.name)}</h2></div>
    ${price(p, 'yd-cx__price')}
    ${p.summary ? `<p class="yd-cx__summary">${esc(p.summary)}</p>` : ''}
    ${codeHtml(p.code, p.codeNote)}
    ${p.details ? `<p class="yd-cx__details">${esc(p.details)}</p>` : ''}
    ${fields}
    <button class="yd-cx__back" type="button" data-cx-open="${esc(b.slug)}">${icon('prev')} All from ${esc(b.name)}</button>
    ${more.length ? `<h3 class="yd-cx__h">More from ${esc(b.name)}</h3><ul class="yd-cx__grid">${more.slice(0, 6).map((x) => cardHtml(b, x)).join('')}</ul>` : ''}
    ${C.disclosure ? `<p class="yd-cx__note">${esc(C.disclosure)}</p>` : ''}
  </div>
  <div class="yd-cx__buy">
    ${p.go ? `<a class="yd-cx__btn" href="${esc(p.go)}" target="_blank" rel="sponsored noopener">Buy from ${esc(b.name)} ${icon('arrow-out')}</a>` : ''}
    <button class="yd-cx__btn yd-cx__btn--ghost" type="button" data-cx-share aria-label="Share this product">${icon('share')}</button>
  </div>`;
}

function buildSheet() {
  sheet = document.createElement('div');
  sheet.className = 'yd-cx';
  sheet.hidden = true;
  sheet.setAttribute('role', 'dialog');
  sheet.setAttribute('aria-modal', 'true');
  sheet.setAttribute('aria-labelledby', 'yd-cx-title');
  sheet.innerHTML = '<div class="yd-cx__panel"></div>';
  panel = $('.yd-cx__panel', sheet);
  document.body.appendChild(sheet);
  sheet.addEventListener('click', (e) => {
    if (e.target === sheet || e.target.closest('[data-cx-close]')) { close(); return; }
    const to = e.target.closest('[data-cx-open]');
    if (to) {
      history.replaceState({ cx: history.state?.cx === true }, '', `#collab/${to.dataset.cxOpen}`);
      route();
      return;
    }
    const c = e.target.closest('[data-cx-copy]');
    if (c) { copy(c.dataset.cxCopy); return; }
    if (e.target.closest('[data-cx-share]')) { share(); return; }
    const dot = e.target.closest('[data-cx-dot]');
    if (dot) {
      const slides = $('[data-cx-slides]', panel);
      slides.scrollTo({ left: slides.clientWidth * Number(dot.dataset.cxDot), behavior: reduced ? 'auto' : 'smooth' });
    }
  });
  sheet.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { e.preventDefault(); close(); return; }
    focusTrap(sheet, e);
  });
}

async function share() {
  const url = location.href;
  const title = $('#yd-cx-title', panel)?.textContent || document.title;
  if (navigator.share) {
    try { await navigator.share({ title, url }); return; } catch (err) { if (err?.name === 'AbortError') return; }
  }
  copy(url, 'Link copied 💕');
}

function open() {
  isOpen = true;
  sheet.hidden = false;
  root.classList.add('cx-open');
  requestAnimationFrame(() => { if (isOpen) sheet.classList.add('is-open'); });
}

function hide() {
  if (!isOpen) return;
  isOpen = false;
  shown = '';
  sheet.classList.remove('is-open');
  root.classList.remove('cx-open');
  setTimeout(() => { if (!isOpen) { sheet.hidden = true; panel.innerHTML = ''; } }, reduced ? 0 : 280);
  opener?.focus?.({ preventScroll: true });
  opener = null;
}

/** Close from inside: go back if we added the history entry, else just drop the #collab part. */
function close() {
  if (history.state?.cx) { history.back(); return; }
  history.replaceState(null, '', location.pathname + location.search);
  hide();
}

function route() {
  const m = location.hash.match(/^#collab\/([a-z0-9-]+)(?:\/([a-z0-9-]+))?$/);
  if (!m || !C) { hide(); return; }
  const b = brandBy(m[1]);
  if (!b) { hide(); return; }
  const p = m[2] ? b.products.find((x) => x.slug === m[2]) : null;
  const key = `${b.slug}/${p ? p.slug : ''}`;
  if (isOpen && shown === key) return;
  shown = key;
  if (!sheet) buildSheet();
  panel.style.cssText = vars((p && p.colors) || b.colors);
  panel.innerHTML = p ? productHtml(b, p) : brandHtml(b);
  panel.scrollTop = 0;
  if (!isOpen) open();
  const slides = $('[data-cx-slides]', panel);
  if (slides && $('[data-cx-dot]', panel)) {
    slides.addEventListener('scroll', () => {
      const n = Math.round(slides.scrollLeft / Math.max(1, slides.clientWidth));
      $$('[data-cx-dot]', panel).forEach((d, i) => d.setAttribute('aria-current', String(i === n)));
    }, { passive: true });
  }
  $('#yd-cx-title', panel)?.focus({ preventScroll: true });
}

document.addEventListener('click', (e) => {
  const link = e.target.closest('[data-yd-collab]');
  if (!link || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button > 0) return;
  e.preventDefault();
  opener = link;
  history.pushState({ cx: true }, '', `#collab/${link.dataset.ydCollab}`);
  route();
});
addEventListener('popstate', route);
addEventListener('hashchange', route);
if (location.hash.startsWith('#collab/')) route();

/* ----------------------------------------------------- products row: arrows, filter */
$$('[data-yd-picks]').forEach((box) => {
  const row = $('.yd-picks__row', box);
  const nav = $('.yd-picks__nav', box);
  if (!row) return;
  const [back, more] = nav ? $$('[data-picks-step]', nav) : [];
  const sync = () => {
    if (!nav) return;
    const room = row.scrollWidth - row.clientWidth;
    nav.hidden = room <= 4;
    if (back) back.disabled = row.scrollLeft <= 2;
    if (more) more.disabled = row.scrollLeft >= room - 2;
  };
  nav?.addEventListener('click', (e) => {
    const b = e.target.closest('[data-picks-step]');
    if (!b) return;
    const card = $('li:not([hidden])', row);
    const step = Math.max(card ? card.getBoundingClientRect().width + 16 : 240, row.clientWidth * 0.8);
    row.scrollBy({ left: Number(b.dataset.picksStep) * step, behavior: reduced ? 'auto' : 'smooth' });
  });
  $('.yd-picks__filter', box)?.addEventListener('click', (e) => {
    const b = e.target.closest('[data-picks-filter]');
    if (!b) return;
    const brand = b.dataset.picksFilter;
    $$('[data-picks-filter]', box).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    $$('li[data-brand]', row).forEach((li) => { li.hidden = brand !== '' && li.dataset.brand !== brand; });
    row.scrollTo({ left: 0 });
    sync();
  });
  row.addEventListener('scroll', sync, { passive: true });
  addEventListener('resize', sync, { passive: true });
  sync();
  // pictures arriving can change the widths
  addEventListener('load', sync, { once: true });
});

/* --------------------------------------------------------------- pop-ups (flash) */
const F = C?.flash;
const PHRASE = { collab: 'Collaboration with', paid: 'Paid partnership with', ambassador: 'Brand ambassador for', affiliate: 'In partnership with', gifted: 'Gifted by', none: 'Featuring' };
const phrase = (b) => PHRASE[b.kind] || 'Collaboration with';
const forced = (d) => !!F && (F.force === 'all' || F.force === d);
const keyOf = ({ b, p }) => `${b.slug}${p ? `/${p.slug}` : ''}`;
const goOf = ({ b, p }) => (p ? p.go : b.go);
const codeOf = ({ b, p }) => (p ? [p.code, p.codeNote] : [b.code, b.codeNote]);
const kickerOf = ({ b, p }) => (p ? 'Featured pick' : (b.label || 'Collaboration'));

/** Promoted companies (as partnership tiles) and products, as the design's "Shows" setting asks. */
function itemsFor(d) {
  const show = F[d]?.show || 'all';
  let out = [];
  for (const b of C.brands) {
    const promoted = b.products.filter((p) => p.promoted);
    if (show !== 'products' && (b.promoted || (show === 'brands' && promoted.length))) out.push({ b, p: null });
    if (show !== 'brands') promoted.forEach((p) => out.push({ b, p }));
  }
  // Nothing promoted (★) for this design yet: a switched-on pop-up still shows, with every
  // company (as a partnership card) and product, in the order of the section.
  if (!out.length) {
    for (const b of C.brands) {
      if (show !== 'products') out.push({ b, p: null });
      if (show !== 'brands') b.products.forEach((p) => out.push({ b, p }));
    }
  }
  return out.slice(0, F.max || 5);
}

const today = () => {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

function due(d) {
  const cfg = F[d];
  if (forced(d)) return true;
  if (!cfg?.enabled || DATA.preview || location.hash.startsWith('#collab/')) return false;
  const t = today();
  if ((F.from && t < F.from) || (F.to && t > F.to)) return false;
  try {
    if (cfg.frequency === 'session' && sessionStorage.getItem(`yd-flash-${d}`)) return false;
    const seen = Number(localStorage.getItem(`yd-flash-${d}`) || 0);
    if (cfg.frequency === 'day' && Date.now() - seen < 864e5) return false;
    if (cfg.frequency === 'week' && Date.now() - seen < 6048e5) return false;
  } catch { /* storage blocked: show it */ }
  return true;
}

function markSeen(d) {
  try {
    sessionStorage.setItem(`yd-flash-${d}`, '1');
    localStorage.setItem(`yd-flash-${d}`, String(Date.now()));
  } catch { /* storage blocked */ }
}

const busy = () => ['contact-open', 'cx-open', 'menu-open', 'lightbox-open', 'is-locked', 'is-intro', 'fl-open', 'pop-open'].some((c) => root.classList.contains(c))
  || $('.yd-lb:not([hidden])') || $('.yd-howto:not([hidden])') || /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName || '');

/** Runs fn once nothing else is open (another pop-up, a menu, the photo viewer, typing). */
function whenFree(fn, delayMs, tries = 10) {
  let n = 0;
  const attempt = () => {
    if (busy()) {
      if (n++ < tries) setTimeout(attempt, 3000);
      return;
    }
    fn();
  };
  setTimeout(attempt, delayMs);
}

/** A progress clock for "moves on by itself": pauses while paused() or the tab is hidden. */
function clock(seconds, onTick, onDone, paused) {
  let elapsed = 0;
  let last = performance.now();
  let raf = 0;
  let stopped = false;
  const loop = (now) => {
    if (stopped) return;
    raf = requestAnimationFrame(loop);
    if (!paused() && !document.hidden) elapsed += now - last;
    last = now;
    const p = elapsed / (seconds * 1000);
    onTick(Math.min(1, p));
    if (p >= 1) {
      elapsed = 0;
      onDone();
    }
  };
  raf = requestAnimationFrame(loop);
  return {
    reset() { elapsed = 0; last = performance.now(); },
    stop() { stopped = true; cancelAnimationFrame(raf); },
  };
}

function openDetails(key) {
  history.pushState({ cx: true }, '', `#collab/${key}`);
  route();
}

/* ---- stories: full screen, one card after another */
let fl = null;
let card = null;
let items = [];
let idx = 0;
let paused = false;
let held = 0;
let flOpen = false;
let flClock = null;
const S = () => F.stories;
const storiesTimed = () => S().mode !== 'stay';

function paintCard() {
  const keep = focusKey(card, null);
  const it = items[idx];
  const { b, p } = it;
  const go = goOf(it);
  const [code, codeNote] = codeOf(it);
  const bg = (p && p.images[0]) || b.cover || (p ? null : b.logo);
  const last = idx === items.length - 1;
  card.style.cssText = vars((p && p.colors) || b.colors);
  card.innerHTML = `<div class="yd-fl__bg">${pic(bg, '(max-width: 520px) 100vw, 440px')}</div>
    <div class="yd-fl__bars" aria-hidden="true">${items.map((_, i) => `<i style="--p:${i < idx || (!storiesTimed() && i === idx) ? 1 : 0}"></i>`).join('')}</div>
    <div class="yd-fl__head"><span class="yd-fl__logo">${b.logo ? pic(b.logo, '48px') : initial(b.name)}</span>
      <span class="yd-fl__who"><b>${esc(b.name)}</b><small>${esc(b.label || 'Collaboration')}</small></span>
      ${storiesTimed() ? `<button class="yd-fl__icon" type="button" data-fl-pause aria-label="${paused ? 'Play' : 'Pause'}">${paused ? PLAY : PAUSE}</button>` : ''}
      <button class="yd-fl__icon" type="button" data-fl-close aria-label="Close">${icon('close')}</button></div>
    <div class="yd-fl__zones"><button type="button" data-fl-zone="-1" tabindex="-1" aria-hidden="true"></button><button type="button" data-fl-zone="1" tabindex="-1" aria-hidden="true"></button></div>
    <div class="yd-fl__text">
      <span class="yd-fl__kicker">${icon('sparkle')} ${esc(kickerOf(it))}</span>
      ${p ? '' : `<p class="yd-fl__with">${esc(phrase(b))}</p>`}
      <h2 class="yd-fl__name" id="yd-fl-title">${esc(p ? p.name : b.name)}</h2>
      ${p ? price(p, 'yd-fl__price') : ''}
      ${(p ? p.summary : b.tagline) ? `<p class="yd-fl__sum">${esc(p ? p.summary : b.tagline)}</p>` : ''}
      ${code ? `<span class="yd-fl__code">Code <b>${esc(code)}</b>${codeNote ? ` · ${esc(codeNote)}` : ''}</span>` : ''}
    </div>
    <div class="yd-fl__foot">
      ${go ? `<a class="yd-fl__btn" href="${esc(go)}" target="_blank" rel="sponsored noopener" data-fl-visit>${icon('arrow-out')} ${p ? 'Buy now' : 'Visit'}</a>` : ''}
      <button class="yd-fl__btn yd-fl__btn--ghost" type="button" data-fl-details>Details</button>
      <button class="yd-fl__btn yd-fl__btn--ghost" type="button" data-fl-skip>${last ? 'Done' : storiesTimed() ? 'Skip' : 'Next'} ${icon(last ? 'check' : 'arrow')}</button>
    </div>
    <p class="yd-fl__count" aria-live="polite">${idx + 1} of ${items.length}: ${esc(p ? p.name : b.name)}</p>`;
  refocus(card, keep, card);
  flClock?.reset();
}

function bar(progress) {
  const b = $$('.yd-fl__bars i', card)[idx];
  if (b) b.style.setProperty('--p', String(Math.min(1, progress)));
}

function step(dir) {
  const next = idx + dir;
  if (next < 0) { flClock?.reset(); return; }
  if (next >= items.length) { closeFlash(); return; }
  idx = next;
  paintCard();
}

function setPaused(on) {
  paused = on;
  const btn = $('[data-fl-pause]', card);
  if (btn) {
    btn.innerHTML = on ? PLAY : PAUSE;
    btn.setAttribute('aria-label', on ? 'Play' : 'Pause');
  }
}

function buildFlash() {
  fl = document.createElement('div');
  fl.className = 'yd-fl';
  fl.hidden = true;
  fl.setAttribute('role', 'dialog');
  fl.setAttribute('aria-modal', 'true');
  fl.setAttribute('aria-labelledby', 'yd-fl-title');
  fl.innerHTML = '<div class="yd-fl__card" tabindex="-1"></div>';
  card = $('.yd-fl__card', fl);
  document.body.appendChild(fl);
  fl.addEventListener('click', (e) => {
    if (e.target === fl || e.target.closest('[data-fl-close]')) { closeFlash(); return; }
    if (e.target.closest('[data-fl-pause]')) { setPaused(!paused); return; }
    if (e.target.closest('[data-fl-skip]')) { step(1); return; }
    if (e.target.closest('[data-fl-visit]')) { setPaused(true); return; }
    if (e.target.closest('[data-fl-details]')) {
      const it = items[idx];
      closeFlash();
      openDetails(keyOf(it));
    }
  });
  // Tap left/right to go back/on; hold anywhere on the picture to pause.
  let downAt = 0;
  fl.addEventListener('pointerdown', (e) => {
    if (!e.target.closest('[data-fl-zone]')) return;
    downAt = performance.now();
    held = 1;
  });
  fl.addEventListener('pointerup', (e) => {
    const zone = e.target.closest('[data-fl-zone]');
    held = 0;
    if (zone && performance.now() - downAt < 280) step(Number(zone.dataset.flZone));
  });
  fl.addEventListener('pointercancel', () => { held = 0; });
  fl.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { e.preventDefault(); closeFlash(); return; }
    if (e.key === 'ArrowRight') { e.preventDefault(); step(1); return; }
    if (e.key === 'ArrowLeft') { e.preventDefault(); step(-1); return; }
    focusTrap(fl, e);
  });
}

function showStories() {
  items = itemsFor('stories');
  if (!items.length) return;
  if (!fl) buildFlash();
  idx = 0;
  paused = false;
  flOpen = true;
  flClock?.stop();
  flClock = storiesTimed() ? clock(S().seconds, bar, () => step(1), () => paused || held) : null;
  paintCard();
  fl.hidden = false;
  root.classList.add('fl-open');
  requestAnimationFrame(() => { if (flOpen) fl.classList.add('is-open'); });
  card.focus({ preventScroll: true });
  if (!forced('stories')) markSeen('stories');
}

function closeFlash() {
  if (!flOpen) return;
  flOpen = false;
  flClock?.stop();
  flClock = null;
  fl.classList.remove('is-open');
  root.classList.remove('fl-open');
  setTimeout(() => { if (!flOpen) { fl.hidden = true; card.innerHTML = ''; } }, reduced ? 0 : 300);
}

/* ---- pop-up card: one card in the middle of the page */
let pop = null;
let popCard = null;
let popItems = [];
let popIdx = 0;
let popOpen = false;
let popClock = null;
let popHold = false;
const popTimed = () => F.popup.mode !== 'stay';

/**
 * A card repaint replaces its buttons. Note which control had keyboard focus, so it can go back
 * to the new twin (Esc, the arrows and Tab keep working); `fallback` when there is no twin.
 */
function focusKey(box, fallback, dotIndex = 0) {
  const a = document.activeElement;
  if (!a || a === box || !box.contains(a)) return null;
  if (a.hasAttribute('data-pop-dot')) return `[data-pop-dot="${dotIndex}"]`;
  if (a.hasAttribute('data-pop-step')) return `[data-pop-step="${a.getAttribute('data-pop-step')}"]`;
  return ['[data-pop-close]', '[data-pop-copy]', '[data-pop-go]', '[data-pop-details]', '[data-tile-next]', '[data-tile-close]', '.yd-tile__main', '.yd-tile__go',
    '[data-fl-pause]', '[data-fl-close]', '[data-fl-visit]', '[data-fl-details]', '[data-fl-skip]'].find((sel) => a.matches(sel)) || fallback;
}
const refocus = (box, key, fallbackEl) => { if (key) ($(key, box) || fallbackEl)?.focus({ preventScroll: true }); };

function paintPop() {
  const keep = focusKey(popCard, '#yd-pop-title', popIdx);
  const it = popItems[popIdx];
  const { b, p } = it;
  const go = goOf(it);
  const [code, codeNote] = codeOf(it);
  const img = (p && p.images[0]) || b.cover || null;
  const n = popItems.length;
  popCard.style.cssText = vars((p && p.colors) || b.colors);
  popCard.innerHTML = `${popTimed() ? '<i class="yd-pop__bar" aria-hidden="true"></i>' : ''}
    <button class="yd-pop__x" type="button" data-pop-close aria-label="Close">${icon('close')}</button>
    <div class="yd-pop__media">${img ? pic(img, '(max-width: 640px) 100vw, 380px') : ''}
      ${!p || !img ? `<span class="yd-pop__logo">${b.logo ? pic(b.logo, '96px') : initial(b.name)}</span>` : ''}</div>
    <div class="yd-pop__body">
      <span class="yd-pop__kicker">${icon('sparkle')} ${esc(kickerOf(it))}</span>
      <p class="yd-pop__with">${p ? esc(b.name) : esc(phrase(b))}</p>
      <h2 class="yd-pop__name" id="yd-pop-title" tabindex="-1">${esc(p ? p.name : b.name)}</h2>
      ${p ? price(p, 'yd-pop__price') : ''}
      ${(p ? p.summary : b.tagline) ? `<p class="yd-pop__sum">${esc(p ? p.summary : b.tagline)}</p>` : ''}
      ${code ? `<div class="yd-pop__code"><span>Code <b>${esc(code)}</b>${codeNote ? `<small>${esc(codeNote)}</small>` : ''}</span><button type="button" data-pop-copy="${esc(code)}">${icon('copy')} Copy</button></div>` : ''}
      <div class="yd-pop__actions">
        ${go ? `<a class="yd-pop__btn" href="${esc(go)}" target="_blank" rel="sponsored noopener" data-pop-go>${p ? 'Buy now' : 'Visit'} ${icon('arrow-out')}</a>` : ''}
        <button class="yd-pop__btn yd-pop__btn--ghost" type="button" data-pop-details>Details</button>
      </div>
      ${n > 1 ? `<div class="yd-pop__nav">
        <button type="button" data-pop-step="-1" aria-label="Previous">${icon('prev')}</button>
        <span class="yd-pop__dots">${popItems.map((_, i) => `<button type="button" data-pop-dot="${i}" aria-label="${i + 1} of ${n}"${i === popIdx ? ' aria-current="true"' : ''}></button>`).join('')}</span>
        <button type="button" data-pop-step="1" aria-label="Next">${icon('arrow')}</button></div>` : ''}
    </div>`;
  // The old buttons are gone: keep keyboard users where they were (Esc and the arrows keep working).
  refocus(popCard, keep, $('#yd-pop-title', popCard));
  popClock?.reset();
}

function stepPop(dir, byClock = false) {
  const next = popIdx + dir;
  if (next >= popItems.length) {
    if (byClock) { closePop(); return; }
    popIdx = 0;
  } else popIdx = next < 0 ? popItems.length - 1 : next;
  paintPop();
}

function buildPop() {
  pop = document.createElement('div');
  pop.className = 'yd-pop';
  pop.hidden = true;
  pop.setAttribute('role', 'dialog');
  pop.setAttribute('aria-modal', 'true');
  pop.setAttribute('aria-labelledby', 'yd-pop-title');
  pop.innerHTML = '<div class="yd-pop__card" tabindex="-1"></div>';
  popCard = $('.yd-pop__card', pop);
  document.body.appendChild(pop);
  pop.addEventListener('click', (e) => {
    if (e.target === pop || e.target.closest('[data-pop-close]')) { closePop(); return; }
    const st = e.target.closest('[data-pop-step]');
    if (st) { stepPop(Number(st.dataset.popStep)); return; }
    const dot = e.target.closest('[data-pop-dot]');
    if (dot) { popIdx = Number(dot.dataset.popDot); paintPop(); return; }
    const c = e.target.closest('[data-pop-copy]');
    if (c) { copy(c.dataset.popCopy); return; }
    if (e.target.closest('[data-pop-go]')) { popHold = true; return; }
    if (e.target.closest('[data-pop-details]')) {
      const it = popItems[popIdx];
      closePop();
      openDetails(keyOf(it));
    }
  });
  pop.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { e.preventDefault(); closePop(); return; }
    if (e.key === 'ArrowRight' && popItems.length > 1) { e.preventDefault(); stepPop(1); return; }
    if (e.key === 'ArrowLeft' && popItems.length > 1) { e.preventDefault(); stepPop(-1); return; }
    focusTrap(pop, e);
  });
  popCard.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') popCard.dataset.hover = '1'; });
  popCard.addEventListener('pointerleave', () => { delete popCard.dataset.hover; });
}

function popBar(progress) {
  const b = $('.yd-pop__bar', popCard);
  if (b) b.style.setProperty('--p', String(progress));
}

function showPop() {
  popItems = itemsFor('popup');
  if (!popItems.length) return;
  if (!pop) buildPop();
  popIdx = 0;
  popHold = false;
  popOpen = true;
  popClock?.stop();
  popClock = popTimed() ? clock(F.popup.seconds, popBar, () => stepPop(1, true), () => popHold || !!popCard.dataset.hover) : null;
  paintPop();
  pop.hidden = false;
  root.classList.add('pop-open');
  requestAnimationFrame(() => { if (popOpen) pop.classList.add('is-open'); });
  $('#yd-pop-title', popCard)?.focus({ preventScroll: true });
  if (!forced('popup')) markSeen('popup');
}

function closePop() {
  if (!popOpen) return;
  popOpen = false;
  popClock?.stop();
  popClock = null;
  pop.classList.remove('is-open');
  root.classList.remove('pop-open');
  setTimeout(() => { if (!popOpen) { pop.hidden = true; popCard.innerHTML = ''; } }, reduced ? 0 : 280);
}

/* ---- corner tile: a small partnership card while visitors browse */
let tile = null;
let tileItems = [];
let tileIdx = 0;
let tileClock = null;
let tileBottom = 0;
let tileDock = null;
const tileTimed = () => F.tile.mode !== 'stay';

/** On the right, the tile sits above the theme and chat buttons. */
function placeTile() {
  if (!tile || F.tile.side !== 'right') return;
  const dock = $('[data-yd-dock]');
  const top = dock && dock.getBoundingClientRect().height > 0 ? dock.getBoundingClientRect().top : innerHeight - 16;
  tileBottom = Math.max(16, Math.round(innerHeight - top + 14));
  tile.style.bottom = `${tileBottom}px`;
}

function paintTile() {
  const keep = focusKey(tile, '.yd-tile__main');
  const it = tileItems[tileIdx];
  const { b, p } = it;
  const go = goOf(it);
  const [code, codeNote] = codeOf(it);
  const thumb = p ? (p.images[0] || b.logo) : b.logo;
  const line = p ? (p.sale ? `${p.sale} · was ${p.price}` : p.price) || p.summary : (code ? `Code ${code}${codeNote ? ` · ${codeNote}` : ''}` : b.tagline);
  const name = p ? p.name : b.name;
  tile.style.cssText = vars((p && p.colors) || b.colors) + (tileBottom ? `;bottom:${tileBottom}px` : '');
  tile.innerHTML = `<a class="yd-tile__main" href="#collab/${esc(keyOf(it))}" data-yd-collab="${esc(keyOf(it))}">
      <span class="yd-tile__thumb">${thumb ? pic(thumb, '64px') : initial(name)}</span>
      <span class="yd-tile__text"><small>${p ? `${esc(b.name)} · ${esc(b.label || 'Collaboration')}` : esc(phrase(b))}</small><b>${esc(name)}</b>${line ? `<span>${esc(line)}</span>` : ''}</span>
    </a>
    <span class="yd-tile__side">
      ${go ? `<a class="yd-tile__go" href="${esc(go)}" target="_blank" rel="sponsored noopener" aria-label="${p ? 'Buy' : 'Visit'} ${esc(name)}">${icon('arrow-out')}</a>` : ''}
      ${tileItems.length > 1 ? `<button class="yd-tile__next" type="button" data-tile-next aria-label="Next (${tileIdx + 1} of ${tileItems.length})">${icon('arrow')}</button>` : ''}
    </span>
    <button class="yd-tile__x" type="button" data-tile-close aria-label="Close">${icon('close')}</button>
    ${tileTimed() && tileItems.length > 1 ? '<i class="yd-tile__bar" aria-hidden="true"></i>' : ''}`;
  refocus(tile, keep, null);
  tileClock?.reset();
}

function showTile() {
  tileItems = itemsFor('tile');
  if (!tileItems.length || tile) return;
  tileIdx = 0;
  const el = document.createElement('aside');
  tile = el;
  el.className = `yd-tile yd-tile--${F.tile.side === 'right' ? 'right' : 'left'}`;
  el.setAttribute('aria-label', 'Collaborations');
  document.body.appendChild(el);
  el.addEventListener('click', (e) => {
    if (tile !== el) return;
    if (e.target.closest('[data-tile-close]')) { closeTile(); return; }
    if (e.target.closest('[data-tile-next]')) { tileIdx = (tileIdx + 1) % tileItems.length; paintTile(); }
  });
  // Hold still while the pointer or keyboard focus is on it (a repaint inside keeps focus there).
  const hold = (on) => (e) => {
    if (!on && e.type === 'focusout' && el.contains(e.relatedTarget)) return;
    el.dataset.hold = on ? '1' : '';
  };
  el.addEventListener('pointerenter', hold(true));
  el.addEventListener('pointerleave', hold(false));
  el.addEventListener('focusin', hold(true));
  el.addEventListener('focusout', hold(false));
  if (tileTimed() && tileItems.length > 1) {
    tileClock = clock(F.tile.seconds, (p) => $('.yd-tile__bar', el)?.style.setProperty('--p', String(p)),
      () => { tileIdx = (tileIdx + 1) % tileItems.length; paintTile(); }, () => el.dataset.hold === '1' || busy());
  }
  placeTile();
  paintTile();
  addEventListener('resize', placeTile, { passive: true });
  // The buttons can grow later (the install button, a chat bubble): stay above them.
  const dock = $('[data-yd-dock]');
  if (dock && F.tile.side === 'right' && 'ResizeObserver' in window) {
    tileDock = new ResizeObserver(() => placeTile());
    tileDock.observe(dock);
  }
  requestAnimationFrame(() => tile?.classList.add('is-on'));
}

function closeTile() {
  if (!tile) return;
  tileClock?.stop();
  tileClock = null;
  tileDock?.disconnect();
  tileDock = null;
  removeEventListener('resize', placeTile);
  const t = tile;
  tile = null;
  t.classList.remove('is-on');
  setTimeout(() => t.remove(), reduced ? 0 : 300);
  // The tile shows until it is closed; "how often" counts from here.
  if (!forced('tile')) markSeen('tile');
}

/* ---- keys reach an open pop-up even when focus has wandered out of it */
document.addEventListener('keydown', (e) => {
  const box = flOpen ? fl : popOpen ? pop : null;
  if (!box || box.contains(document.activeElement) || e.defaultPrevented) return;
  if (e.key === 'Tab') { e.preventDefault(); (flOpen ? card : $('#yd-pop-title', popCard))?.focus({ preventScroll: true }); return; }
  if (!['Escape', 'ArrowRight', 'ArrowLeft'].includes(e.key)) return;
  e.preventDefault();
  if (e.key === 'Escape') { if (flOpen) closeFlash(); else closePop(); return; }
  const dir = e.key === 'ArrowRight' ? 1 : -1;
  if (flOpen) step(dir);
  else if (popItems.length > 1) stepPop(dir);
});

/* ---- when to show what */
if (F) {
  // Stories and the pop-up card never open together: the first one due wins this page.
  const modal = ['stories', 'popup'].find((d) => F[d] && due(d) && itemsFor(d).length);
  // Shown once the page is ready (after the set seconds; 0 = right away), waiting while the
  // opening titles, a menu, the photo viewer or another pop-up is open.
  if (modal) whenFree(modal === 'stories' ? showStories : showPop, forced(modal) ? 500 : F[modal].delay * 1000, 40);
  if (F.tile && due('tile') && itemsFor('tile').length) whenFree(showTile, forced('tile') ? 500 : F.tile.delay * 1000, 40);
}

window.YD = Object.assign(window.YD || {}, { collabs: { open: openDetails, stories: showStories, popup: showPop, tile: showTile } });
