/**
 * collabs.js — Collaborations on the site:
 * - the details view: tap a company or product card (or open a #collab/<company>[/<product>]
 *   link) and a panel shows everything, with Visit / Buy buttons (through /go.php, which
 *   counts the click), the promo code to copy and a Share button; Back closes it;
 * - the flash cards: pop-up stories for promoted products and companies, with progress bars,
 *   auto-skip after the seconds set in the dashboard, Skip / Visit / Details / pause / close,
 *   tap left or right to go back or on, hold to pause.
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

/* ------------------------------------------------------------- flash cards */
const F = C?.flash;
let fl = null;
let card = null;
let items = [];
let idx = 0;
let elapsed = 0;
let last = 0;
let paused = false;
let held = 0;
let raf = 0;
let flOpen = false;

function flashItems() {
  const out = [];
  for (const b of C.brands) {
    const promoted = b.products.filter((p) => p.promoted);
    promoted.forEach((p) => out.push({ b, p }));
    if (b.promoted && !promoted.length) out.push({ b, p: null });
  }
  return out.slice(0, F.max);
}

function flashDue() {
  if (F.force) return true;
  if (DATA.preview || location.hash.startsWith('#collab/')) return false;
  const d = new Date();
  const today = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  if ((F.from && today < F.from) || (F.to && today > F.to)) return false;
  try {
    if (F.frequency === 'session' && sessionStorage.getItem('yd-flash')) return false;
    const seen = Number(localStorage.getItem('yd-flash') || 0);
    if (F.frequency === 'day' && Date.now() - seen < 864e5) return false;
    if (F.frequency === 'week' && Date.now() - seen < 6048e5) return false;
  } catch { /* storage blocked: show it */ }
  return true;
}

function markSeen() {
  try {
    sessionStorage.setItem('yd-flash', '1');
    localStorage.setItem('yd-flash', String(Date.now()));
  } catch { /* storage blocked */ }
}

const busy = () => ['contact-open', 'cx-open', 'menu-open', 'lightbox-open', 'is-locked', 'is-intro'].some((c) => root.classList.contains(c))
  || $('.yd-lb:not([hidden])') || $('.yd-howto:not([hidden])') || /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName || '');

function paintCard() {
  const { b, p } = items[idx];
  const go = p ? p.go : b.go;
  const bg = (p && p.images[0]) || b.cover || (p ? null : b.logo);
  card.style.cssText = vars((p && p.colors) || b.colors);
  card.innerHTML = `<div class="yd-fl__bg">${pic(bg, '(max-width: 520px) 100vw, 420px')}</div>
    <div class="yd-fl__bars" aria-hidden="true">${items.map((_, i) => `<i style="--p:${i < idx ? 1 : 0}"></i>`).join('')}</div>
    <div class="yd-fl__head"><span class="yd-fl__logo">${b.logo ? pic(b.logo, '48px') : initial(b.name)}</span>
      <span class="yd-fl__who"><b>${esc(b.name)}</b><small>${esc(b.label || 'Collaboration')}</small></span>
      ${F.autoplay ? `<button class="yd-fl__icon" type="button" data-fl-pause aria-label="${paused ? 'Play' : 'Pause'}">${paused ? PLAY : PAUSE}</button>` : ''}
      <button class="yd-fl__icon" type="button" data-fl-close aria-label="Close">${icon('close')}</button></div>
    <div class="yd-fl__zones"><button type="button" data-fl-zone="-1" tabindex="-1" aria-hidden="true"></button><button type="button" data-fl-zone="1" tabindex="-1" aria-hidden="true"></button></div>
    <div class="yd-fl__text">
      <span class="yd-fl__kicker">${icon('sparkle')} ${p ? 'Featured pick' : 'Featured brand'}</span>
      <h2 class="yd-fl__name" id="yd-fl-title">${esc(p ? p.name : b.name)}</h2>
      ${p ? price(p, 'yd-fl__price') : ''}
      ${(p ? p.summary : b.tagline) ? `<p class="yd-fl__sum">${esc(p ? p.summary : b.tagline)}</p>` : ''}
      ${(p ? p.code : b.code) ? `<span class="yd-fl__code">Code <b>${esc(p ? p.code : b.code)}</b>${(p ? p.codeNote : b.codeNote) ? ` · ${esc(p ? p.codeNote : b.codeNote)}` : ''}</span>` : ''}
    </div>
    <div class="yd-fl__foot">
      ${go ? `<a class="yd-fl__btn" href="${esc(go)}" target="_blank" rel="sponsored noopener" data-fl-visit>${icon('arrow-out')} ${p ? 'Buy now' : 'Visit'}</a>` : ''}
      <button class="yd-fl__btn yd-fl__btn--ghost" type="button" data-fl-details>Details</button>
      <button class="yd-fl__btn yd-fl__btn--ghost" type="button" data-fl-skip>${idx < items.length - 1 ? 'Skip' : 'Done'} ${icon('arrow')}</button>
    </div>
    <p class="yd-fl__count" aria-live="polite">${idx + 1} of ${items.length}: ${esc(p ? p.name : b.name)}</p>`;
  elapsed = 0;
  last = performance.now();
}

function bar(progress) {
  const b = $$('.yd-fl__bars i', card)[idx];
  if (b) b.style.setProperty('--p', String(Math.min(1, progress)));
}

function tick(now) {
  raf = requestAnimationFrame(tick);
  if (!paused && !held && !document.hidden) elapsed += now - last;
  last = now;
  if (!F.autoplay) { bar(1); return; }
  const progress = elapsed / (F.seconds * 1000);
  bar(progress);
  if (progress >= 1) step(1);
}

function step(dir) {
  const next = idx + dir;
  if (next < 0) { elapsed = 0; return; }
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
      const { b, p } = items[idx];
      closeFlash();
      history.pushState({ cx: true }, '', `#collab/${b.slug}${p ? `/${p.slug}` : ''}`);
      route();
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

function showFlash() {
  items = flashItems();
  if (!items.length) return;
  if (!fl) buildFlash();
  idx = 0;
  paused = false;
  paintCard();
  flOpen = true;
  fl.hidden = false;
  root.classList.add('fl-open');
  requestAnimationFrame(() => { if (flOpen) fl.classList.add('is-open'); });
  card.focus({ preventScroll: true });
  markSeen();
  cancelAnimationFrame(raf);
  last = performance.now();
  raf = requestAnimationFrame(tick);
}

function closeFlash() {
  if (!flOpen) return;
  flOpen = false;
  cancelAnimationFrame(raf);
  fl.classList.remove('is-open');
  root.classList.remove('fl-open');
  setTimeout(() => { if (!flOpen) { fl.hidden = true; card.innerHTML = ''; } }, reduced ? 0 : 300);
}

if (F && flashDue()) {
  let tries = 0;
  const attempt = () => {
    if (busy() && tries++ < 8) { setTimeout(attempt, 3000); return; }
    if (!busy()) showFlash();
  };
  setTimeout(attempt, F.force ? 500 : Math.max(0, F.delay) * 1000);
}

window.YD = Object.assign(window.YD || {}, { collabs: { open: (key) => { history.pushState({ cx: true }, '', `#collab/${key}`); route(); }, flash: showFlash } });
