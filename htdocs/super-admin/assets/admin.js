/**
 * admin.js — the dashboard's behaviour.
 * - Saving in place: every form saves without reloading the page. The server answers with the
 *   next page (header X-YD-Url says where); the content is swapped, the message shows as a toast,
 *   scroll position, open panels and other unsaved forms are kept. Ctrl/Cmd+S saves.
 * - Back button, unsaved-changes warning, uploads with on-device resizing, drag-to-reorder,
 *   focal points, the live design preview, key tests, QR codes, mascots, schedule presets and
 *   the dashboard as an installable app.
 * Everything inside <main> is set up by init(root), which runs again after every swap.
 */
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
let csrf = document.body.dataset.csrf || '';
const isShell = document.body.classList.contains('adm');

async function api(action, data = {}, { form = null } = {}) {
  const res = await fetch(`/super-admin/api.php?action=${encodeURIComponent(action)}`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: form ? { 'X-CSRF-Token': csrf } : { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
    body: form || JSON.stringify(data),
  });
  const json = await res.json().catch(() => ({ ok: false, error: 'The server sent an unexpected reply — reload the page.' }));
  if (!json.ok) throw new Error(json.error || 'Something went wrong.');
  return json;
}
const debounce = (fn, ms) => { let t = 0; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

/* ------------------------------------------------------------ shell (set up once) */
const side = $('#side');
const menuBtn = $('[data-menu]');
menuBtn?.addEventListener('click', () => {
  const open = !side.classList.contains('is-open');
  side.classList.toggle('is-open', open);
  menuBtn.setAttribute('aria-expanded', String(open));
});
document.addEventListener('click', (e) => {
  if (side?.classList.contains('is-open') && !side.contains(e.target) && !menuBtn.contains(e.target)) side.classList.remove('is-open');
});

// Back: to the previous dashboard page when there is one, otherwise the link's own target.
document.addEventListener('click', (e) => {
  const back = e.target.closest?.('[data-back]');
  if (!back || e.metaKey || e.ctrlKey || e.shiftKey || e.button > 0) return;
  let ref = null;
  try { ref = new URL(document.referrer); } catch { /* no referrer */ }
  if (ref && ref.origin === location.origin && ref.pathname.startsWith('/super-admin') && ref.pathname + ref.search !== location.pathname + location.search && history.length > 1) {
    e.preventDefault();
    history.back();
  }
});

/* Messages (toasts): disappear by themselves unless they report a problem. */
function initFlash(el) {
  const close = () => { el.classList.add('is-leaving'); setTimeout(() => el.remove(), 260); };
  $('[data-dismiss]', el)?.addEventListener('click', close);
  if (el.classList.contains('flash--error')) return;
  let t = setTimeout(close, $('.flash__undo', el) ? 10000 : 5000);
  const pause = () => clearTimeout(t);
  const resume = () => { clearTimeout(t); t = setTimeout(close, 4000); };
  el.addEventListener('mouseenter', pause);
  el.addEventListener('mouseleave', resume);
  el.addEventListener('focusin', pause);
  el.addEventListener('focusout', resume);
}
function toast(type, message, link = null) {
  $$('[data-flash]').forEach((f) => f.remove());
  const el = document.createElement('div');
  el.className = `flash flash--${type === 'error' ? 'error' : 'ok'}`;
  el.setAttribute('role', type === 'error' ? 'alert' : 'status');
  el.dataset.flash = '';
  el.innerHTML = `<svg class="ai" aria-hidden="true" focusable="false"><use href="#a-${type === 'error' ? 'warn' : 'check'}"/></svg> <span class="flash__msg"></span>${link ? '<a class="btn btn--sm flash__link" target="_blank" rel="noopener"></a>' : ''}<button class="flash__x" type="button" aria-label="Dismiss" data-dismiss>×</button>`;
  $('.flash__msg', el).textContent = message;
  if (link) { const a = $('.flash__link', el); a.href = link.href; a.textContent = link.text; }
  ($('#adm-main') || document.body).before(el);
  initFlash(el);
}
$$('[data-flash]').forEach(initFlash);

/* ------------------------------------------------------------ unsaved changes */
// Read form attributes with getAttribute: our forms have an <input name="action">, which hides
// form.action (and a field could hide form.method or form.target the same way).
const methodOf = (f) => (f.getAttribute('method') || 'get').toLowerCase();
const urlOf = (f) => new URL(f.getAttribute('action') || location.href, location.href);
const dirty = new Set();
let leaving = false;
const markDirty = (e) => {
  const form = e.target.form || e.target.closest?.('form');
  if (form && methodOf(form) === 'post' && !form.hasAttribute('data-clean') && e.target.name && e.target.name !== '_csrf') dirty.add(form);
};
document.addEventListener('input', markDirty);
document.addEventListener('change', markDirty);
addEventListener('beforeunload', (e) => {
  if (leaving || ![...dirty].some((f) => f.isConnected)) return;
  e.preventDefault();
  e.returnValue = '';
});

/* ------------------------------------------------------------ saving in place */
const mainEl = () => $('#adm-main');
const actionOf = (f) => $('[name="action"]', f)?.value || '';
const idOf = (f) => $('input[name="id"]', f)?.value || '';
/** A form's identity that survives a swap: its action, its record id and its position. */
function formKey(f, root = mainEl() || document) {
  const same = $$('form', root).filter((x) => actionOf(x) === actionOf(f) && idOf(x) === idOf(f));
  return `${actionOf(f)}|${idOf(f)}|${same.indexOf(f)}`;
}
const findForm = (key, root) => $$('form', root).find((f) => formKey(f, root) === key) || null;
function detailsKey(d, root = mainEl()) {
  const host = d.closest('[id]');
  const scope = host && host !== root && root.contains(host) ? host : root;
  return `${scope === root ? '' : host.id}#${$$('details', scope).indexOf(d)}`;
}
const readFields = (f) => [...f.elements]
  .filter((el) => el.name && !['_csrf', 'action', 'id'].includes(el.name) && !['file', 'submit', 'button', 'reset', 'image'].includes(el.type))
  .map((el) => ({ name: el.name, type: el.type, value: el.value, checked: el.checked, multi: el.multiple ? [...el.selectedOptions].map((o) => o.value) : null }));
function writeFields(f, fields) {
  const seen = new Map();
  for (const v of fields) {
    const k = `${v.name}\u0000${v.type}`;
    const n = seen.get(k) || 0;
    seen.set(k, n + 1);
    const el = [...f.elements].filter((x) => x.name === v.name && x.type === v.type)[n];
    if (!el) continue;
    if (v.type === 'checkbox' || v.type === 'radio') el.checked = v.checked;
    else if (v.multi) [...el.options].forEach((o) => { o.selected = v.multi.includes(o.value); });
    else el.value = v.value;
  }
}

/** What to keep across a swap: unsaved forms, open panels and focus. */
function capture(submitted) {
  const main = mainEl();
  const focused = document.activeElement;
  let focus = null;
  if (focused && main?.contains(focused)) {
    const f = focused.form || focused.closest('form');
    focus = focused.id ? { id: focused.id } : f ? { form: formKey(f), tag: focused.tagName, name: focused.name || '', value: focused.value || '' } : null;
  }
  return {
    submitted: submitted ? formKey(submitted) : null,
    forms: [...dirty].filter((f) => f.isConnected && main?.contains(f)).map((f) => ({ key: formKey(f), fields: readFields(f), isSubmitted: f === submitted })),
    open: main ? $$('details[open]', main).map((d) => ({ key: detailsKey(d, main), withSubmitted: !!submitted && d.contains(submitted) })) : [],
    focus,
    page: location.pathname + location.search,
  };
}
function restore(state, main, failed) {
  for (const s of state.forms) {
    if (s.isSubmitted && !failed) continue;
    const f = findForm(s.key, main);
    if (!f) continue;
    writeFields(f, s.fields);
    dirty.add(f);
    for (let d = f.closest('details'); d; d = d.parentElement?.closest('details')) d.open = true;
  }
  const keys = state.open.filter((o) => failed || !o.withSubmitted).map((o) => o.key);
  $$('details', main).forEach((d) => { if (keys.includes(detailsKey(d, main))) d.open = true; });
  let target = null;
  if (state.focus?.id) target = document.getElementById(state.focus.id);
  else if (state.focus?.form) {
    const f = findForm(state.focus.form, main);
    if (f) target = [...f.elements].find((x) => x.tagName === state.focus.tag && (x.name || '') === state.focus.name && (x.value || '') === state.focus.value) || $('button[type="submit"], button:not([type])', f);
  }
  if (!target || target.disabled) target = $('[data-flash] .flash__undo button');
  if (target) target.focus({ preventScroll: true });
  else if (state.submitted) { main.setAttribute('tabindex', '-1'); main.focus({ preventScroll: true }); }
}

/**
 * Show a dashboard page the server sent back: 'ok', or why not — 'signed-out' (the sign-in
 * page came back) or 'other' (e.g. the host's browser check). Nothing is changed then, so
 * whatever was typed stays on the page.
 */
function apply(html, url, state) {
  const doc = new DOMParser().parseFromString(html, 'text/html');
  const next = doc.getElementById('adm-main');
  if (!next || !doc.body.classList.contains('adm')) return $('input[name="password"]', doc) ? 'signed-out' : 'other';
  const token = doc.body.dataset.csrf || '';
  if (token && token !== csrf) {
    csrf = token;
    document.body.dataset.csrf = token;
    $$('input[name="_csrf"]').forEach((i) => { i.value = token; });
  }
  document.title = doc.title;
  document.body.dataset.page = doc.body.dataset.page || '';
  for (const sel of ['[data-top-lead]', '.side__nav']) {
    const mine = $(sel);
    const theirs = $(sel, doc);
    if (mine && theirs) mine.replaceWith(theirs);
  }
  $$('[data-flash]').forEach((f) => f.remove());
  mainEl().replaceWith(next);
  const flash = $('[data-flash]', doc);
  if (flash) { next.before(flash); initFlash(flash); }
  const target = new URL(url, location.href);
  history.replaceState(history.state, '', target.pathname + target.search + target.hash);
  if (state) restore(state, next, !!flash?.classList.contains('flash--error'));
  init(next);
  syncInstall();
  if (!state || state.page !== target.pathname + target.search) {
    const anchor = target.hash ? document.getElementById(decodeURIComponent(target.hash.slice(1))) : null;
    if (anchor) anchor.scrollIntoView({ block: 'start' }); else scrollTo(0, 0);
  }
  return 'ok';
}

function busy(form, btn, on) {
  form.classList.toggle('is-saving', on);
  if (on) form.setAttribute('aria-busy', 'true'); else form.removeAttribute('aria-busy');
  $$('button[type="submit"], button:not([type]), input[type="submit"]', form).forEach((b) => {
    if (on) { b.dataset.ydWas = b.disabled ? '1' : ''; b.disabled = true; } else { b.disabled = b.dataset.ydWas === '1'; delete b.dataset.ydWas; }
  });
  btn?.classList.toggle('is-busy', on);
  document.documentElement.classList.toggle('is-saving', on);
}

async function save(form, btn) {
  if (form.classList.contains('is-saving')) return;
  if (navigator.onLine === false) {
    toast('error', 'You’re offline, so nothing was saved. Your changes are still here — save again once you’re back online.');
    return;
  }
  let fd;
  try { fd = btn ? new FormData(form, btn) : new FormData(form); } catch { fd = new FormData(form); }
  if (btn?.name && !fd.has(btn.name)) fd.append(btn.name, btn.value);
  const state = capture(form);
  busy(form, btn, true);
  const ctl = new AbortController();
  const timer = setTimeout(() => ctl.abort(), 45000);
  try {
    const res = await fetch(urlOf(form).href, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-YD-Ajax': '1' }, signal: ctl.signal });
    if (res.status >= 500 && res.status !== 503) throw new Error(`The server had a problem (${res.status}), so nothing was saved. Please try again.`);
    const html = await res.text();
    const result = apply(html, res.headers.get('X-YD-Url') || res.url, state);
    if (result === 'signed-out') {
      busy(form, btn, false);
      toast('error', 'You were signed out (a while without activity), so this wasn’t saved. Sign in again in a new tab — your changes stay here — then save again.', { href: '/super-admin/', text: 'Sign in' });
      return;
    }
    if (result !== 'ok') throw new Error('The site sent back an unexpected page, so nothing was saved. Your changes are still here — try again in a moment.');
    dirty.delete(form);
    document.documentElement.classList.remove('is-saving');
  } catch (err) {
    busy(form, btn, false);
    toast('error', err.name === 'AbortError' ? 'This is taking too long — check your connection and try again. Your changes are still here.'
      : err instanceof TypeError ? 'Couldn’t reach the site — check your connection. Your changes are still here.' : err.message);
  } finally { clearTimeout(timer); }
}

/** Reload the page content in place (after uploads), keeping unsaved forms and open panels. */
async function refresh() {
  const state = capture(null);
  try {
    const res = await fetch(location.href, { credentials: 'same-origin' });
    if (!res.ok || apply(await res.text(), location.href, state) !== 'ok') throw new Error(String(res.status));
  } catch { leaving = true; location.reload(); }
}

const inPlace = (form, btn) => isShell && 'DOMParser' in window && methodOf(form) === 'post' && !form.hasAttribute('data-full')
  && !form.getAttribute('target') && !btn?.hasAttribute('formaction') && urlOf(form).origin === location.origin
  && /^\/super-admin\/?(index\.php)?$/.test(urlOf(form).pathname);

document.addEventListener('submit', (e) => {
  const form = e.target;
  if (!(form instanceof HTMLFormElement)) return;
  const btn = e.submitter || null;
  const msg = btn?.dataset.confirm || form.dataset.confirm;
  if (msg && !confirm(msg)) { e.preventDefault(); return; }
  if (!inPlace(form, btn)) { if (methodOf(form) === 'post') leaving = true; return; }
  e.preventDefault();
  save(form, btn);
});

// Ctrl/Cmd+S saves the form you're typing in (or the only form with unsaved changes).
document.addEventListener('keydown', (e) => {
  if (!isShell || !(e.metaKey || e.ctrlKey) || e.altKey || e.key.toLowerCase() !== 's') return;
  const el = document.activeElement;
  let form = el?.form && ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName) ? el.form : null;
  if (!form) { const open = [...dirty].filter((f) => f.isConnected); if (open.length === 1) form = open[0]; }
  if (!form || methodOf(form) !== 'post') return;
  e.preventDefault();
  const submitter = [...form.elements].find((b) => (b.type === 'submit') && !b.disabled && !b.dataset.confirm);
  if (submitter) form.requestSubmit(submitter); else form.requestSubmit();
});

/* ------------------------------------------------------------ uploads */
async function decodeImage(file) {
  if ('createImageBitmap' in window) {
    try { return await createImageBitmap(file, { imageOrientation: 'from-image' }); } catch { /* fall back */ }
  }
  const url = URL.createObjectURL(file);
  try {
    const img = new Image();
    img.src = url;
    await img.decode();
    return img;
  } finally { setTimeout(() => URL.revokeObjectURL(url), 1000); }
}

/** Shrink big photos on the device so uploads are fast and fit the server limits. */
async function preparePhoto(file, maxBytes) {
  const MAX = 2400;
  const simple = /^image\/(jpeg|png|webp)$/.test(file.type);
  let bmp;
  try { bmp = await decodeImage(file); } catch {
    if (simple && file.size < 9e6) return file;
    throw new Error('This browser can’t read that photo format — please save it as JPG and try again.');
  }
  const w = bmp.naturalWidth || bmp.width;
  const h = bmp.naturalHeight || bmp.height;
  const scale = Math.min(1, MAX / Math.max(w, h));
  if (scale === 1 && simple && file.size < Math.min(6e6, maxBytes)) return file;
  const attempts = [[1, 0.92], [1, 0.84], [0.8, 0.82], [0.62, 0.8], [0.5, 0.76]];
  for (const [shrink, quality] of attempts) {
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(w * scale * shrink));
    canvas.height = Math.max(1, Math.round(h * scale * shrink));
    const ctx = canvas.getContext('2d');
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(bmp, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise((r) => canvas.toBlob(r, 'image/jpeg', quality));
    if (!blob) break;
    if (blob.size <= maxBytes) return new File([blob], `${file.name.replace(/\.[^.]+$/, '') || 'photo'}.jpg`, { type: 'image/jpeg' });
  }
  throw new Error('Could not make that photo small enough for the server.');
}

function sendPhoto(file, onProgress, extra = {}) {
  return new Promise((resolve, reject) => {
    const fd = new FormData();
    fd.append('photo', file);
    Object.entries(extra).forEach(([k, v]) => fd.append(k, v));
    const x = new XMLHttpRequest();
    x.open('POST', '/super-admin/api.php?action=photo.upload');
    x.setRequestHeader('X-CSRF-Token', csrf);
    x.upload.onprogress = (e) => { if (e.lengthComputable) onProgress(e.loaded / e.total); };
    x.onload = () => {
      let j = null;
      try { j = JSON.parse(x.responseText); } catch { /* not json */ }
      if (j?.ok) resolve(j); else reject(new Error(j?.error || `Upload failed (${x.status}).`));
    };
    x.onerror = () => reject(new Error('Network problem — check your connection.'));
    x.send(fd);
  });
}

const uploadLimit = (el) => Math.max(512 * 1024, Number(el?.dataset.maxBytes || 8e6) * 0.92);

function initUploads(root) {
  const drop = $('[data-upload]', root);
  if (!drop) return;
  const input = $('input[type="file"]', drop);
  const list = $('[data-upload-list]', root);
  drop.addEventListener('click', () => input.click());
  drop.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
  ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
  ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, () => drop.classList.remove('is-over')));
  drop.addEventListener('drop', (e) => { e.preventDefault(); handle([...e.dataTransfer.files]); });
  input.addEventListener('change', () => { handle([...input.files]); input.value = ''; });

  async function handle(files) {
    const images = files.filter((f) => f.type.startsWith('image/') || /\.(heic|heif)$/i.test(f.name));
    if (!images.length) return;
    let okCount = 0;
    for (const file of images) {
      const li = document.createElement('li');
      const thumb = URL.createObjectURL(file);
      li.innerHTML = `<img alt="" src="${thumb}"><div><b></b><progress max="1" value="0"></progress></div><span>Preparing…</span>`;
      $('b', li).textContent = file.name;
      list.prepend(li);
      const bar = $('progress', li), state = $('span', li);
      try {
        const ready = await preparePhoto(file, uploadLimit(drop));
        state.textContent = 'Uploading…';
        await sendPhoto(ready, (p) => { bar.value = p * 0.9; });
        state.textContent = 'Processing…';
        bar.value = 1;
        state.textContent = 'Added ✓';
        state.className = 'is-ok';
        okCount++;
      } catch (err) {
        state.textContent = err.message;
        state.className = 'is-bad';
      }
    }
    if (okCount) setTimeout(() => { refresh().then(() => toast('ok', okCount === 1 ? 'Photo added ✨' : `${okCount} photos added ✨`)); }, 700);
  }
}

/* ------------------------------------------------------------ sortable photos */
function initSortable(root) {
  const sortable = $('[data-sortable]', root);
  if (!sortable) return;
  let dragging = null;
  sortable.addEventListener('dragstart', (e) => {
    const li = e.target.closest('li[draggable]');
    if (!li || e.target.closest('details[open]')) { e.preventDefault(); return; }
    dragging = li;
    li.classList.add('is-dragging');
    e.dataTransfer.effectAllowed = 'move';
  });
  sortable.addEventListener('dragover', (e) => {
    if (!dragging) return;
    e.preventDefault();
    const over = e.target.closest('li[draggable]');
    if (!over || over === dragging) return;
    const r = over.getBoundingClientRect();
    const after = (e.clientY - r.top) / r.height > 0.5 || (e.clientX - r.left) / r.width > 0.5;
    over.parentNode.insertBefore(dragging, after ? over.nextSibling : over);
  });
  sortable.addEventListener('dragend', async () => {
    if (!dragging) return;
    dragging.classList.remove('is-dragging');
    dragging = null;
    try {
      await api(sortable.dataset.sortAction, { ids: $$('li[data-id]', sortable).map((li) => li.dataset.id) });
      toast('ok', 'New order saved.');
    } catch (err) { toast('error', err.message); }
  });
}

/* ------------------------------------------------------------ focal points */
function syncFocal(root) {
  $$('[data-focal]', root).forEach((box) => {
    const dot = $('.focal__dot', box);
    const [fx, fy] = $$('input', box);
    if (dot && fx && fy) { dot.style.left = `${fx.value}%`; dot.style.top = `${fy.value}%`; }
  });
}
function initFocal(root) {
  $$('[data-focal]', root).forEach((box) => {
    const [fx, fy] = $$('input', box);
    box.addEventListener('click', (e) => {
      const r = box.getBoundingClientRect();
      fx.value = String(Math.max(0, Math.min(100, Math.round(((e.clientX - r.left) / r.width) * 100))));
      fy.value = String(Math.max(0, Math.min(100, Math.round(((e.clientY - r.top) / r.height) * 100))));
      syncFocal(box.parentElement || box);
      fx.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });
  syncFocal(root);
}

/* ------------------------------------------------------------ rebuild sizes */
function initRebuild(root) {
  const rebuild = $('[data-rebuild]', root);
  if (!rebuild) return;
  const bar = $('[data-rebuild-progress]', root);
  const out = $('[data-rebuild-out]', root);
  if (rebuild.hasAttribute('data-autofocus')) rebuild.focus();
  rebuild.addEventListener('click', async () => {
    const ids = JSON.parse(rebuild.dataset.rebuild || '[]');
    rebuild.disabled = true;
    bar.hidden = false;
    let failed = 0;
    for (let i = 0; i < ids.length; i++) {
      out.textContent = `Rebuilding ${i + 1} of ${ids.length}…`;
      try { await api('photo.regen', { id: ids[i], last: i === ids.length - 1 }); } catch { failed++; }
      bar.value = i + 1;
    }
    out.textContent = failed ? `Done, but ${failed} photo(s) could not be rebuilt.` : 'All photos rebuilt ✨';
    rebuild.disabled = false;
  });
}

/* ------------------------------------------------------------ design preview */
function initDesign(root) {
  const design = $('[data-design]', root);
  if (!design) return;
  const frame = $('[data-preview]', design);
  const wrap = frame.parentElement;
  const map = { c_bg: '--bg', c_surface: '--surface', c_ink: '--ink', c_muted: '--muted', c_accent: '--accent', c_accent2: '--accent-2' };
  const post = (msg) => frame.contentWindow?.postMessage({ type: 'yd-look', ...msg }, location.origin);
  const sendDraft = () => {
    const fd = new FormData(design);
    fd.delete('action');
    return api('design.preview', Object.fromEntries(fd.entries()));
  };
  const pushDraft = debounce(async (reload) => {
    try {
      await sendDraft();
      if (reload) frame.contentWindow.location.reload();
    } catch (err) { console.warn(err); }
  }, 300);

  // Show (and customise) another theme without leaving the page: the look being edited is kept
  // as a draft first, and choices not saved yet (the picked default, the theme button, its
  // themes, the animations) come along, so the preview always shows the theme in question.
  let switching = false;
  const switchTheme = async (edit, pick) => {
    if (switching) return;
    switching = true;
    design.classList.add('is-switching');
    try { await sendDraft(); } catch { /* the edits stay in the form below */ }
    const fd = new FormData(design);
    const q = new URLSearchParams({ p: 'design', edit, pick });
    q.set('ms', fd.getAll('moodSwitcher').includes('1') ? '1' : '0');
    if (fd.get('motion')) q.set('motion', String(fd.get('motion')));
    q.set('offer', fd.getAll('offer[]').join(','));
    const y = scrollY;
    try {
      const res = await fetch(`${location.pathname}?${q}`, { credentials: 'same-origin' });
      if (!res.ok || apply(await res.text(), `${location.pathname}?p=design&edit=${encodeURIComponent(edit)}`, null) !== 'ok') throw new Error(String(res.status));
      scrollTo(0, y);
      const next = $('[data-design]');
      // A picked default (or another unsaved choice) still needs "Save & publish".
      if (next && (pick !== next.dataset.saved || design.dataset.dirtyGlobals === '1')) {
        dirty.add(next);
        next.dataset.dirtyGlobals = '1';
      }
    } catch {
      leaving = true;
      location.href = `${location.pathname}?${q}`;
    }
  };
  const pickNote = (id) => {
    const note = $('[data-pick-note]', design);
    if (!note) return;
    const label = $(`input[name="template"][value="${id}"]`, design)?.closest('.mood')?.querySelector('b')?.textContent.replace(/^\S+\s/, '') || id;
    note.hidden = id === design.dataset.saved;
    $('[data-pick-text]', note).innerHTML = note.hidden ? '' : `You picked <b>${escHtml(label)}</b> — press “Save &amp; publish” to make it the default.`;
  };
  // Tapping the card that is already picked also brings its preview back.
  $$('.mood', design).forEach((card) => card.addEventListener('click', (e) => {
    const r = $('input[name="template"]', card);
    if (!r || e.target === r || !r.checked || r.value === design.dataset.edit) return;
    switchTheme(r.value, r.value);
  }));
  $$('[data-edit-theme]', design).forEach((a) => a.addEventListener('click', (e) => {
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.button > 0) return;
    e.preventDefault();
    const pick = $('input[name="template"]:checked', design)?.value || design.dataset.saved;
    if (a.dataset.editTheme !== design.dataset.edit) switchTheme(a.dataset.editTheme, pick);
  }));

  // The theme cards' little drawings follow the colours being edited, too.
  const thumbVar = { c_bg: '--tb', c_surface: '--ts', c_ink: '--ti', c_muted: '--tm', c_accent: '--ta', c_accent2: '--t2' };
  const tint = (field, value) => $$(`.tthumb--${design.dataset.edit}`, design).forEach((th) => th.style.setProperty(thumbVar[field], value));

  design.addEventListener('input', (e) => {
    const t = e.target;
    if (map[t.name]) { post({ vars: { [map[t.name]]: t.value } }); tint(t.name, t.value); pushDraft(false); }
    else if (t.name === 'radius') { post({ vars: { '--radius': `${t.value}px` } }); pushDraft(false); }
  });
  const spotThumb = (sel) => {
    const spot = sel.closest('.spot');
    $('[data-spot-thumb]', spot).src = sel.selectedOptions[0]?.dataset.thumb || '';
    spot.classList.toggle('is-own', sel.value !== '');
  };
  design.addEventListener('change', (e) => {
    const t = e.target;
    if (t.matches('[data-spot-select]')) spotThumb(t);
    if (t.name === 'moodSwitcher' && t.type === 'checkbox') { design.dataset.dirtyGlobals = '1'; $('[data-offer]', design)?.classList.toggle('is-off', !t.checked); return; }
    if (t.name === 'offer[]') { design.dataset.dirtyGlobals = '1'; return; }
    if (t.name === 'motion') design.dataset.dirtyGlobals = '1';
    if (t.name === 'paletteId') {
      const p = JSON.parse(t.dataset.palette || '{}');
      Object.entries(map).forEach(([field, cssVar]) => {
        const key = field.slice(2);
        const input = design.elements[field];
        if (input && p[key]) { input.value = p[key].toLowerCase(); post({ vars: { [cssVar]: p[key] } }); tint(field, p[key]); }
      });
      pushDraft(true);
    } else if (t.name === 'frame') { post({ frame: t.value }); pushDraft(false); }
    else if (t.name === 'template') {
      $$('.mood', design).forEach((m) => m.classList.toggle('is-on', m.contains(t)));
      pickNote(t.value);
      // The preview and the colours below follow the theme you pick.
      if (t.value !== design.dataset.edit) switchTheme(t.value, t.value);
    } else if (!map[t.name] && t.name !== 'radius' && t.name !== 'moodSwitcher') { pushDraft(true); }
  });
  // Upload a photo straight into one of this theme's picture spots ("picture spots only").
  const spots = $('[data-spots]', design);
  const spotFile = $('[data-spot-file]', design);
  let spotTarget = null;
  $$('[data-spot-upload]', design).forEach((btn) => btn.addEventListener('click', () => { spotTarget = btn.closest('.spot'); spotFile.click(); }));
  spotFile?.addEventListener('change', async () => {
    const file = spotFile.files[0];
    spotFile.value = '';
    if (!file || !spotTarget) return;
    const spot = spotTarget, state = $('[data-spot-state]', spot), btn = $('[data-spot-upload]', spot);
    state.className = 'spot__state';
    state.textContent = 'Preparing…';
    btn.disabled = true;
    try {
      const ready = await preparePhoto(file, uploadLimit(spots));
      const j = await sendPhoto(ready, (p) => { state.textContent = `Uploading… ${Math.round(p * 100)}%`; }, { visible: '2' });
      $$('[data-spot-select]', design).forEach((sel) => {
        const o = document.createElement('option');
        o.value = j.uid;
        o.dataset.thumb = j.thumb || '';
        o.textContent = `${j.title} — spots only`;
        sel.append(o);
      });
      const sel = $('[data-spot-select]', spot);
      sel.value = j.uid;
      sel.dispatchEvent(new Event('change', { bubbles: true }));
      state.className = 'spot__state is-ok';
      state.textContent = 'Added. Press “Save & publish” to make it live.';
    } catch (err) {
      state.className = 'spot__state is-bad';
      state.textContent = err.message;
    } finally { btn.disabled = false; }
  });
  $$('[data-size]', design).forEach((b) => b.addEventListener('click', () => {
    $$('[data-size]', design).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    wrap.classList.toggle('is-phone', b.dataset.size === 'phone');
  }));
}

/* ------------------------------------------------------------ theme schedule: quick start */
function initSchedule(root) {
  $$('[data-schedule-add]', root).forEach((form) => {
    const pad = (n) => String(n).padStart(2, '0');
    const day = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    const box = (name) => $(`input[type="checkbox"][name="${name}"]`, form);
    $$('[data-preset]', form).forEach((chip) => chip.addEventListener('click', () => {
      const today = new Date();
      const inAWeek = new Date(today.getFullYear(), today.getMonth(), today.getDate() + 6);
      const p = { from: '', to: '', start: '', end: '', days: [], yearly: false, label: '' };
      switch (chip.dataset.preset) {
        case 'evening': Object.assign(p, { start: '19:00', end: '06:00', label: 'Evenings' }); break;
        case 'weekend': Object.assign(p, { days: ['6', '7'], label: 'Weekend' }); break;
        case 'days': Object.assign(p, { from: day(today), to: day(inAWeek) }); break;
        case 'yearly': Object.assign(p, { from: day(today), to: day(today), yearly: true }); break;
        default: break;
      }
      ['from', 'to', 'start', 'end'].forEach((n) => { if (form.elements[n]) form.elements[n].value = p[n]; });
      $$('input[name="days[]"]', form).forEach((c) => { c.checked = p.days.includes(c.value); });
      if (box('yearly')) box('yearly').checked = p.yearly;
      const label = form.elements.label;
      if (label && (label.value === '' || label.dataset.preset === label.value)) { label.value = p.label; label.dataset.preset = p.label; }
      $$('[data-preset]', form).forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
      dirty.add(form);
      const theme = form.elements.template;
      (theme && !theme.value ? theme : p.from ? form.elements.from : label)?.focus();
    }));
  });
}

/* ------------------------------------------------------------ small things */
function initMisc(root) {
  $$('input[type="range"]', root).forEach((r) => {
    const out = r.closest('.fld')?.querySelector('output');
    const sync = () => { if (out) out.textContent = r.value + (r.dataset.unit || ''); };
    r.addEventListener('input', sync);
    sync();
  });
  const mascots = $$('[data-mascot]', root);
  if (mascots.length) {
    import('/assets/js/buddy.js').then(({ mascot }) => mascots.forEach((el) => { el.innerHTML = mascot(el.dataset.mascot); })).catch(() => {});
  }
  const qrs = $$('[data-qr]', root);
  if (qrs.length) {
    import('/assets/js/qrcode.js').then(({ QrCode, ECC }) => {
      qrs.forEach((el) => {
        try {
          const qr = QrCode.encodeText(el.dataset.qr, ECC.M);
          const n = qr.size + 8;
          el.innerHTML = `<svg viewBox="0 0 ${n} ${n}" role="img" aria-label="QR code"><rect width="${n}" height="${n}" fill="#fff"/><path d="${qr.toPathData(4)}" fill="#3b2431" shape-rendering="crispEdges"/></svg>`;
        } catch { el.textContent = ''; }
      });
    });
  }
  // Chatbot: test a key, hear the voice.
  $$('[data-key-test]', root).forEach((btn) => btn.addEventListener('click', async () => {
    const out = $(`[data-key-out="${btn.dataset.keyTest}"]`, root);
    out.className = 'keys__out';
    out.textContent = 'Asking…';
    btn.disabled = true;
    try {
      const j = await api('companion.test', { id: btn.dataset.keyTest });
      out.textContent = `It works! “${j.reply}”`;
      out.classList.add('is-ok');
    } catch (err) {
      out.textContent = err.message;
      out.classList.add('is-bad');
    } finally { btn.disabled = false; }
  }));
  $('[data-voice-test]', root)?.addEventListener('click', (e) => {
    if (!('speechSynthesis' in window)) { toast('error', 'This browser has no speech voices.'); return; }
    const form = e.currentTarget.closest('form');
    const name = form.elements.name?.value || 'Yunu';
    const u = new SpeechSynthesisUtterance(`Hi! I'm ${name}. It's so nice to meet you!`);
    u.pitch = parseFloat(form.elements.voice_pitch?.value || '1.25');
    u.rate = parseFloat(form.elements.voice_rate?.value || '1');
    const voices = speechSynthesis.getVoices();
    const sweet = /(female|samantha|victoria|karen|moira|tessa|zira|aria|jenny|libby|sonia|serena|ava|allison|google uk english female)/i;
    const v = voices.find((x) => x.lang?.startsWith('en') && sweet.test(x.name)) || voices.find((x) => x.lang?.startsWith('en'));
    if (v) u.voice = v;
    speechSynthesis.cancel();
    speechSynthesis.speak(u);
  });
  // Email: fill in a provider's server.
  $$('[data-mail-preset]', root).forEach((b) => b.addEventListener('click', () => {
    const f = b.closest('form');
    if (!f) return;
    f.elements.host.value = b.dataset.mailPreset;
    f.elements.port.value = '587';
    f.elements.secure.value = 'tls';
    dirty.add(f);
    f.elements.username.focus();
  }));
}

/* ------------------------------------------------------------ collaborations */
const aicon = (id) => `<svg class="ai" aria-hidden="true" focusable="false"><use href="#a-${id}"/></svg>`;
const escHtml = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const luminance = (hex) => {
  const v = /^#[0-9a-f]{6}$/i.test(hex) ? hex.slice(1) : '888888';
  const c = [0, 2, 4].map((i) => parseInt(v.slice(i, i + 2), 16) / 255).map((x) => (x <= 0.03928 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4));
  return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
};
/** Same rule as Collabs::inkFor(): the text colour with the better contrast on both ends. */
const inkFor = (from, to) => {
  const ratio = (a, b) => (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
  const l1 = luminance(from);
  const l2 = luminance(to);
  const dark = luminance('#1d1a1c');
  return Math.min(ratio(dark, l1), ratio(dark, l2)) > Math.min(ratio(1, l1), ratio(1, l2)) ? '#1d1a1c' : '#ffffff';
};
const firstSentence = (text, max = 140) => {
  const t = String(text || '').replace(/\s+/g, ' ').trim();
  const m = t.match(/^(.{20,}?[.!?])(\s|$)/);
  const s = m ? m[1] : t;
  return s.length > max ? `${s.slice(0, max - 1).trim()}…` : s;
};
const touch = (el) => el?.dispatchEvent(new Event('input', { bubbles: true }));

async function uploadCollabImage(file, role, maxBytes) {
  const ready = await preparePhoto(file, Math.max(512 * 1024, (maxBytes || 8e6) * 0.92));
  const fd = new FormData();
  fd.append('image', ready);
  fd.append('role', role);
  return (await api('collab.image', {}, { form: fd })).image;
}

function initCollabs(root) {
  // Gradient: live preview, quick picks, "its own colours" for products.
  $$('[data-collab-gradient]', root).forEach((box) => {
    const form = box.closest('form');
    const preview = $('[data-cgrad-preview]', box);
    const el = (n) => form.elements[n];
    const paint = () => {
      const from = el('color_from').value;
      const to = el('color_to').value;
      const choice = el('color_ink').value;
      const ink = choice === 'light' ? '#ffffff' : choice === 'dark' ? '#1d1a1c' : inkFor(from, to);
      preview.style.setProperty('--g1', from);
      preview.style.setProperty('--g2', to);
      preview.style.setProperty('--ga', `${el('color_angle').value}deg`);
      preview.style.setProperty('--gi', ink);
    };
    box.addEventListener('input', paint);
    box.addEventListener('change', paint);
    $$('[data-from]', box).forEach((sw) => sw.addEventListener('click', () => {
      el('color_from').value = sw.dataset.from;
      el('color_to').value = sw.dataset.to;
      touch(el('color_from'));
      paint();
    }));
    const own = $('input[type="checkbox"][name="own_colors"]', box);
    if (own) {
      const sync = () => box.classList.toggle('is-off', !own.checked);
      own.addEventListener('change', sync);
      sync();
    }
    const name = el('name');
    name?.addEventListener('input', () => { $('[data-cgrad-name]', box).textContent = name.value.trim() || 'Name'; });
    box.paint = paint;
    paint();
  });

  // One image (company logo / cover): upload, change, remove.
  $$('[data-collab-image]', root).forEach((box) => {
    const value = $('[data-cimg-value]', box);
    const file = $('[data-cimg-file]', box);
    const preview = $('[data-cimg-preview]', box);
    const state = $('[data-cimg-state]', box);
    const clear = $('[data-cimg-clear]', box);
    const pick = $('[data-cimg-pick]', box);
    box.setImage = (img) => {
      value.value = img ? img.uid : '';
      preview.innerHTML = img ? `<img src="${escHtml(img.thumb)}" alt="">` : `<span class="cimg__empty">${aicon('image')}</span>`;
      clear.hidden = !img;
      pick.innerHTML = `${aicon('upload')} ${img ? 'Change' : 'Upload'}`;
      if (box.dataset.role === 'logo') {
        const logo = $('.cgrad__logo', box.closest('form'));
        if (logo && img) logo.innerHTML = `<img src="${escHtml(img.thumb)}" alt="">`;
      }
      touch(value);
    };
    pick.addEventListener('click', () => file.click());
    clear.addEventListener('click', () => { box.setImage(null); state.textContent = 'Removed — press Save to keep it that way.'; });
    file.addEventListener('change', async () => {
      const f = file.files[0];
      file.value = '';
      if (!f) return;
      state.className = 'fld__help';
      state.textContent = 'Uploading…';
      pick.disabled = true;
      try {
        box.setImage(await uploadCollabImage(f, box.dataset.role, Number(box.dataset.maxBytes)));
        state.textContent = 'Ready — press Save to keep it.';
      } catch (err) {
        state.className = 'fld__help is-bad';
        state.textContent = err.message;
      } finally { pick.disabled = false; }
    });
  });

  // A product's photos: add several, remove, make one the main photo.
  $$('[data-collab-images]', root).forEach((box) => {
    const value = $('[data-cimgs-value]', box);
    const list = $('[data-cimgs-list]', box);
    const file = $('[data-cimgs-file]', box);
    const state = $('[data-cimgs-state]', box);
    const sync = () => { value.value = $$('[data-uid]', list).map((li) => li.dataset.uid).join(','); touch(value); };
    box.addImage = (img) => {
      if ($$('[data-uid]', list).length >= 12 || $(`[data-uid="${CSS.escape(img.uid)}"]`, list)) return;
      list.insertAdjacentHTML('beforeend', `<li class="cimgs__item" data-uid="${escHtml(img.uid)}"><img src="${escHtml(img.thumb)}" alt=""><button class="cimgs__first" type="button" data-cimgs-first title="Make it the main photo" aria-label="Make it the main photo">${aicon('star')}</button><button class="cimgs__x" type="button" data-cimgs-remove title="Remove" aria-label="Remove this photo">${aicon('trash')}</button></li>`);
      sync();
    };
    list.addEventListener('click', (e) => {
      const li = e.target.closest('[data-uid]');
      if (!li) return;
      if (e.target.closest('[data-cimgs-remove]')) { li.remove(); sync(); }
      else if (e.target.closest('[data-cimgs-first]')) { list.prepend(li); sync(); }
    });
    $('[data-cimgs-pick]', box).addEventListener('click', () => file.click());
    file.addEventListener('change', async () => {
      const files = [...file.files];
      file.value = '';
      state.className = 'fld__help';
      for (const [i, f] of files.entries()) {
        if ($$('[data-uid]', list).length >= 12) { state.textContent = 'That’s 12 photos — the most a product can have.'; return; }
        state.textContent = `Uploading ${i + 1} of ${files.length}…`;
        try { box.addImage(await uploadCollabImage(f, 'image', Number(box.dataset.maxBytes))); } catch (err) {
          state.className = 'fld__help is-bad';
          state.textContent = err.message;
          return;
        }
      }
      if (files.length) state.textContent = 'Added — press Save to keep them.';
    });
  });

  // More details (label + value rows).
  $$('[data-collab-fields]', root).forEach((box) => {
    const list = $('[data-cfields-list]', box);
    const tpl = $('[data-cfields-template]', box);
    $('[data-cfields-add]', box).addEventListener('click', () => {
      if (list.children.length >= 20) return;
      list.append(tpl.content.cloneNode(true));
      $('li:last-child input', list)?.focus();
    });
    list.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-cfields-remove]');
      if (!btn) return;
      const li = btn.closest('li');
      if (list.children.length > 1) li.remove(); else $$('input', li).forEach((i) => { i.value = ''; });
      touch($('input', list));
    });
  });

  // Pop-ups (flash): a design that is off looks quiet; typing seconds picks "Moves on by itself".
  $$('[data-fdesign]', root).forEach((box) => {
    const on = $('input[type="checkbox"][name$="_enabled"]', box);
    const sync = () => box.classList.toggle('is-off', !on.checked);
    on?.addEventListener('change', sync);
    $('.fsecs input', box)?.addEventListener('input', () => {
      const timed = $('input[type="radio"][value="timed"]', box);
      if (timed && !timed.checked) { timed.checked = true; touch(timed); }
    });
    if (on) sync();
  });

  // Fill in from a link: the server reads the page, the form fills itself.
  $$('[data-collab-fetch]', root).forEach((box) => {
    const kind = box.dataset.collabFetch;
    const form = box.parentElement.querySelector(`[data-collab="${kind}"]`);
    if (!form) return;
    const url = $('[data-cfetch-url]', box);
    const go = $('[data-cfetch-go]', box);
    const state = $('[data-cfetch-state]', box);
    const fresh = () => (form.elements.id?.value || '0') === '0';
    const fill = (name, val, onlyEmpty = !fresh()) => {
      const input = form.elements[name];
      if (!input || val === null || val === undefined || val === '') return false;
      if (onlyEmpty && String(input.value).trim() !== '') return false;
      input.value = val;
      touch(input);
      return true;
    };
    const run = async () => {
      const link = url.value.trim();
      if (!/^https?:\/\//i.test(link)) { state.className = 'cfetch__state is-bad'; state.textContent = 'Paste a full link that starts with https://'; url.focus(); return; }
      go.disabled = true;
      go.classList.add('is-busy');
      state.className = 'cfetch__state';
      state.textContent = kind === 'brand' ? 'Reading the website… (this can take a few seconds)' : 'Reading the product page… (this can take a few seconds)';
      try {
        const j = await api('collab.fetch', { url: link, kind });
        let host = '';
        try { host = new URL(j.url).hostname.replace(/^www\./, ''); } catch { /* keep empty */ }
        if (kind === 'brand') {
          fill('name', j.name);
          fill('about', j.description);
          fill('tagline', firstSentence(j.description, 120), true);
          try { fill('website', new URL(j.url).origin, true); } catch { /* not a URL */ }
          const logoBox = $('[data-collab-image][data-role="logo"]', form);
          const coverBox = $('[data-collab-image][data-role="cover"]', form);
          if (j.logo && logoBox && (fresh() || !$('[data-cimg-value]', logoBox).value)) logoBox.setImage(j.logo);
          if (j.cover && coverBox && (fresh() || !$('[data-cimg-value]', coverBox).value)) coverBox.setImage(j.cover);
        } else {
          fill('name', j.name);
          fill('details', j.description);
          fill('summary', firstSentence(j.description), true);
          fill('link', j.url, true);
          if (j.price !== null && j.price !== undefined) fill('price', String(j.price));
          if (j.currency && form.elements.currency && [...form.elements.currency.options].some((o) => o.value === j.currency)) { form.elements.currency.value = j.currency; touch(form.elements.currency); }
          (j.images || []).forEach((img) => $('[data-collab-images]', form)?.addImage(img));
        }
        const own = $('input[type="checkbox"][name="own_colors"]', form);
        if (j.colors && (kind === 'brand' ? fresh() : own?.checked)) {
          form.elements.color_from.value = j.colors.from;
          form.elements.color_to.value = j.colors.to;
          touch(form.elements.color_from);
          $('[data-collab-gradient]', form)?.paint?.();
        }
        state.className = 'cfetch__state is-ok';
        state.textContent = `Filled in from ${host || 'the page'}. Check everything, then press ${kind === 'brand' ? (fresh() ? 'Add company' : 'Save company') : (fresh() ? 'Add product' : 'Save product')}.${(j.notes || []).length ? ` (${j.notes.join(' ')})` : ''}`;
      } catch (err) {
        state.className = 'cfetch__state is-bad';
        state.textContent = err.message;
      } finally {
        go.disabled = false;
        go.classList.remove('is-busy');
      }
    };
    go.addEventListener('click', run);
    url.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); run(); } });
  });
}

function init(root) {
  initMisc(root);
  initCollabs(root);
  initUploads(root);
  initSortable(root);
  initFocal(root);
  initRebuild(root);
  initDesign(root);
  initSchedule(root);
}
init(document);

/* ------------------------------------------------------------ dashboard as an app (PWA) */
// <html data-app="on|off">: on every dashboard page, sign-in pages included. Missing (no database)
// means "unknown", and then the worker is left alone.
const appSetting = document.documentElement.dataset.app || '';
const pwaOn = appSetting === 'on';
if ('serviceWorker' in navigator) {
  if (pwaOn && window.isSecureContext) {
    const register = () => navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' }).catch(() => {});
    if (document.readyState === 'complete') register(); else addEventListener('load', register, { once: true });
  } else if (appSetting === 'off') {
    navigator.serviceWorker.getRegistrations().then((list) => list.forEach((r) => r.unregister())).catch(() => {});
  }
}
const standaloneApp = matchMedia('(display-mode: standalone)').matches || matchMedia('(display-mode: minimal-ui)').matches || navigator.standalone === true;
const ua = navigator.userAgent;
const ios = /iP(hone|od|ad)/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
const macSafari = !ios && /Macintosh/.test(ua) && /Version\/\d+.*Safari\//.test(ua) && !/Chrome|Chromium|CriOS|Edg|Firefox|FxiOS|OPR/.test(ua);
const canOffer = pwaOn && window.isSecureContext && !standaloneApp;
let deferred = null;
let installed = false;
/** Show or hide every install button (top bar + App page) for the current state. */
function syncInstall() {
  const show = canOffer && !installed && (deferred !== null || ios || macSafari);
  $$('[data-app-install]').forEach((b) => { b.hidden = !show; });
  const state = $('[data-app-state]');
  if (state && standaloneApp) state.textContent = 'You’re using the installed dashboard app right now ✨';
  else if (state && installed) state.textContent = 'Installed — find the pink Dashboard icon on your home screen or desktop.';
}
if (canOffer) {
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest?.('[data-app-install]');
    if (!btn) return;
    if (deferred) {
      const prompt = deferred;
      deferred = null;
      prompt.prompt();
      const choice = await prompt.userChoice.catch(() => null);
      if (choice?.outcome === 'accepted') installed = true;
      syncInstall();
    } else {
      const howTo = $('[data-app-howto]');
      if (!howTo) return;
      $$('[data-howto]', howTo).forEach((list) => { list.hidden = list.dataset.howto !== (ios ? 'ios' : 'mac'); });
      if (typeof howTo.showModal === 'function') howTo.showModal(); else howTo.setAttribute('open', '');
    }
  });
  addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); deferred = e; syncInstall(); });
  addEventListener('appinstalled', () => { installed = true; deferred = null; syncInstall(); });
}
syncInstall();
