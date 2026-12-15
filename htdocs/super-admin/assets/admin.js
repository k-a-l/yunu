/**
 * admin.js — dashboard niceties: uploads with on-device resizing, drag-to-reorder,
 * focal points, the live design preview, key tests, QR codes and mascot previews.
 */
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const csrf = document.body.dataset.csrf || '';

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

/* ------------------------------------------------------------ shell */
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
$$('[data-flash]').forEach((f) => {
  $('[data-dismiss]', f)?.addEventListener('click', () => f.remove());
  if (!f.classList.contains('flash--error')) setTimeout(() => f.remove(), 6000);
});
document.addEventListener('submit', (e) => {
  const btn = e.submitter;
  const msg = btn?.dataset.confirm || e.target.dataset.confirm;
  if (msg && !confirm(msg)) e.preventDefault();
});
$$('input[type="range"]').forEach((r) => {
  const out = r.closest('.fld')?.querySelector('output');
  const sync = () => { if (out) out.textContent = r.value + (r.dataset.unit || ''); };
  r.addEventListener('input', sync);
});

/* ------------------------------------------------------------ mascots & QR */
const mascots = $$('[data-mascot]');
if (mascots.length) {
  import('/assets/js/buddy.js').then(({ mascot }) => mascots.forEach((el) => { el.innerHTML = mascot(el.dataset.mascot); })).catch(() => {});
}
const qrs = $$('[data-qr]');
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

const drop = $('[data-upload]');
if (drop) {
  const input = $('input[type="file"]', drop);
  const list = $('[data-upload-list]');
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
    if (okCount) setTimeout(() => location.reload(), 900);
  }
}

/* ------------------------------------------------------------ sortable photos */
const sortable = $('[data-sortable]');
if (sortable) {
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
    try { await api(sortable.dataset.sortAction, { ids: $$('li[data-id]', sortable).map((li) => li.dataset.id) }); } catch (err) { alert(err.message); }
  });
}

/* ------------------------------------------------------------ focal points */
$$('[data-focal]').forEach((box) => {
  const dot = $('.focal__dot', box);
  const [fx, fy] = $$('input', box);
  box.addEventListener('click', (e) => {
    const r = box.getBoundingClientRect();
    const x = Math.round(((e.clientX - r.left) / r.width) * 100);
    const y = Math.round(((e.clientY - r.top) / r.height) * 100);
    fx.value = String(Math.max(0, Math.min(100, x)));
    fy.value = String(Math.max(0, Math.min(100, y)));
    dot.style.left = `${fx.value}%`;
    dot.style.top = `${fy.value}%`;
  });
});

/* ------------------------------------------------------------ rebuild sizes */
const rebuild = $('[data-rebuild]');
if (rebuild) {
  const bar = $('[data-rebuild-progress]');
  const out = $('[data-rebuild-out]');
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
const design = $('[data-design]');
if (design) {
  const frame = $('[data-preview]', design);
  const wrap = frame.parentElement;
  const map = { c_bg: '--bg', c_surface: '--surface', c_ink: '--ink', c_muted: '--muted', c_accent: '--accent', c_accent2: '--accent-2' };
  const post = (msg) => frame.contentWindow?.postMessage({ type: 'yd-look', ...msg }, location.origin);
  const pushDraft = debounce(async (reload) => {
    const fd = new FormData(design);
    fd.delete('action');
    try {
      await api('design.preview', Object.fromEntries(fd.entries()));
      if (reload) frame.contentWindow.location.reload();
    } catch (err) { console.warn(err); }
  }, 300);

  design.addEventListener('input', (e) => {
    const t = e.target;
    if (map[t.name]) { post({ vars: { [map[t.name]]: t.value } }); pushDraft(false); }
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
    if (t.name === 'moodSwitcher' && t.type === 'checkbox') { $('[data-offer]', design)?.classList.toggle('is-off', !t.checked); return; }
    if (t.name === 'offer[]') return;
    if (t.name === 'paletteId') {
      const p = JSON.parse(t.dataset.palette || '{}');
      Object.entries(map).forEach(([field, cssVar]) => {
        const key = field.slice(2);
        const input = design.elements[field];
        if (input && p[key]) { input.value = p[key].toLowerCase(); post({ vars: { [cssVar]: p[key] } }); }
      });
      pushDraft(true);
    } else if (t.name === 'frame') { post({ frame: t.value }); pushDraft(false); }
    else if (t.name === 'template') {
      $$('.mood', design).forEach((m) => m.classList.toggle('is-on', m.contains(t)));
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

/* ------------------------------------------------------------ chatbot */
$$('[data-key-test]').forEach((btn) => btn.addEventListener('click', async () => {
  const out = $(`[data-key-out="${btn.dataset.keyTest}"]`);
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
$('[data-voice-test]')?.addEventListener('click', () => {
  if (!('speechSynthesis' in window)) { alert('This browser has no speech voices.'); return; }
  const form = document.querySelector('[data-voice-test]').closest('form');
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

/* ------------------------------------------------------------ email presets */
$$('[data-mail-preset]').forEach((b) => b.addEventListener('click', () => {
  const f = b.closest('form');
  if (!f) return;
  f.elements.host.value = b.dataset.mailPreset;
  f.elements.port.value = '587';
  f.elements.secure.value = 'tls';
  f.elements.username.focus();
}));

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
const installButtons = $$('[data-app-install]');
const appState = $('[data-app-state]');
const standaloneApp = matchMedia('(display-mode: standalone)').matches || matchMedia('(display-mode: minimal-ui)').matches || navigator.standalone === true;
if (appState && standaloneApp) appState.textContent = 'You’re using the installed dashboard app right now ✨';
if (pwaOn && installButtons.length && window.isSecureContext && !standaloneApp) {
  const ua = navigator.userAgent;
  const ios = /iP(hone|od|ad)/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
  const macSafari = !ios && /Macintosh/.test(ua) && /Version\/\d+.*Safari\//.test(ua) && !/Chrome|Chromium|CriOS|Edg|Firefox|FxiOS|OPR/.test(ua);
  const howTo = $('[data-app-howto]');
  let deferred = null;
  const show = (on) => installButtons.forEach((b) => { b.hidden = !on; });
  installButtons.forEach((b) => b.addEventListener('click', async () => {
    if (deferred) {
      const prompt = deferred;
      deferred = null;
      prompt.prompt();
      const choice = await prompt.userChoice.catch(() => null);
      if (choice?.outcome === 'accepted') show(false);
    } else if (howTo) {
      $$('[data-howto]', howTo).forEach((list) => { list.hidden = list.dataset.howto !== (ios ? 'ios' : 'mac'); });
      if (typeof howTo.showModal === 'function') howTo.showModal(); else howTo.setAttribute('open', '');
    }
  }));
  addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); deferred = e; show(true); });
  addEventListener('appinstalled', () => { show(false); if (appState) appState.textContent = 'Installed — find the pink Dashboard icon on your home screen or desktop.'; });
  if (ios || macSafari) show(true);
}
