/**
 * buddy.js — the companion chatbot (named in the dashboard; Yunu by default): an original strawberry-mochi mascot that talks
 * (Web Speech synthesis), listens (speech recognition where supported) and answers from
 * the site's own facts.
 *   browser mode → Pollinations' free keyless endpoint, straight from the visitor's browser
 *   server mode  → /api/companion.php (provider key kept encrypted on the server)
 *   always       → a built-in offline brain if every provider fails
 */
const STORE = 'yd-buddy-v1';
const VOICE_KEY = 'yd-voice';
const EMOJI = /\p{Extended_Pictographic}|️|‍/gu;

let uid = 0;
export function mascot(variant = 'mochi') {
  const id = `m${++uid}`;
  const top = {
    mochi: `<g class="m-berry" transform="translate(60 31) scale(1.18) translate(-60 -27)"><path d="M60 41c-9 0-15-7-15-15 0-6 6-11 15-11s15 5 15 11c0 8-6 15-15 15Z" fill="#ff5c7a"/>
      <g fill="#ffe0e6"><circle cx="54" cy="23" r="1.2"/><circle cx="62" cy="21" r="1.2"/><circle cx="67" cy="28" r="1.2"/><circle cx="56" cy="31" r="1.2"/><circle cx="62" cy="35" r="1.1"/></g>
      <path d="M49 17c3.5-4.5 7.5-3.5 11 0 3.5-3.5 7.5-4.5 11 0-4.5 2.2-7.5 3-11 2-3.5 1-6.5.2-11-2Z" fill="#5cc58a"/></g>`,
    kitty: `<g class="m-ear-l"><path d="M26 58 30 22 54 44Z" fill="url(#${id}b)" stroke="#f1c3d3" stroke-width="2" stroke-linejoin="round"/><path d="M33 47 34 32 45 42Z" fill="#ffc3d6"/></g>
      <g class="m-ear-r"><path d="M94 58 90 22 66 44Z" fill="url(#${id}b)" stroke="#f1c3d3" stroke-width="2" stroke-linejoin="round"/><path d="M87 47 86 32 75 42Z" fill="#ffc3d6"/></g>`,
    cloud: '',
  }[variant] ?? '';
  const body = variant === 'cloud'
    ? `<path d="M30 104c-14 0-22-9-22-20 0-10 7-18 17-19 1-15 13-27 29-27 11 0 20 6 25 15 3-2 7-3 11-3 12 0 21 9 21 21 0 1 0 2-.2 3 6 3 10 9 10 16 0 8-7 14-16 14Z" fill="url(#${id}b)" stroke="#f1c3d3" stroke-width="2"/>`
    : `<path d="M60 38c28 0 48 19 48 43 0 17-19 26-48 26S12 98 12 81c0-24 20-43 48-43Z" fill="url(#${id}b)" stroke="#f1c3d3" stroke-width="2"/>`;
  return `<svg class="yd-mascot" viewBox="0 0 120 120" aria-hidden="true" focusable="false">
    <defs><radialGradient id="${id}b" cx="42%" cy="34%" r="75%"><stop offset="0" stop-color="#ffffff"/><stop offset=".72" stop-color="#fff4f7"/><stop offset="1" stop-color="#ffdbe7"/></radialGradient></defs>
    <g class="m-body">${variant === 'mochi' ? top : ''}${body}${variant === 'kitty' ? top : ''}
      <ellipse cx="34" cy="84" rx="8" ry="5" fill="#ff9fbe" opacity=".75"/><ellipse cx="86" cy="84" rx="8" ry="5" fill="#ff9fbe" opacity=".75"/>
      <g class="m-eye"><ellipse cx="45" cy="74" rx="5.4" ry="6.6" fill="#3a2430"/><circle cx="47.2" cy="71.4" r="2" fill="#fff"/><circle cx="43.6" cy="76.6" r=".9" fill="#fff"/></g>
      <g class="m-eye"><ellipse cx="75" cy="74" rx="5.4" ry="6.6" fill="#3a2430"/><circle cx="77.2" cy="71.4" r="2" fill="#fff"/><circle cx="73.6" cy="76.6" r=".9" fill="#fff"/></g>
      <path class="m-mouth" d="M54 84q3 3.4 6 0q3 3.4 6 0" fill="none" stroke="#3a2430" stroke-width="2.2" stroke-linecap="round"/>
      <ellipse class="m-mouth-open" cx="60" cy="86.5" rx="4.2" ry="3.8" fill="#8a2f4b"/>
    </g>
    <g transform="translate(96 30) scale(.15)"><path class="m-heart" d="M50 92S0 60 0 27C0 11 12 0 26 0c11 0 19 6 24 15C55 6 63 0 74 0c14 0 26 11 26 27 0 33-50 65-50 65Z" fill="#ff7aa2"/></g>
  </svg>`;
}

export function mountBuddy(host, DATA, ui) {
  const { toast, $, esc, icon, burst, reduced } = ui;
  const cfg = DATA.companion;
  const name = cfg.name || 'Yunu';
  const site = DATA.site || {};
  const allowedLinks = [site.url, ...(DATA.socials || []).map((s) => s.url)].filter(Boolean);

  const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  const synth = 'speechSynthesis' in window ? window.speechSynthesis : null;
  const canSpeak = !!synth && cfg.voice?.enabled;
  const canListen = !!SR && cfg.voice?.listen;
  let voiceOn = canSpeak && (readLocal(VOICE_KEY) ?? !!cfg.voice?.autoSpeak);

  let state = { messages: [] };
  try { state = JSON.parse(sessionStorage.getItem(STORE) || '') || state; } catch { /* first visit */ }
  const save = () => { try { sessionStorage.setItem(STORE, JSON.stringify({ messages: state.messages.slice(-30) })); } catch { /* ignore */ } };

  host.innerHTML = `
    <div class="yd-buddy__hello" hidden></div>
    <div class="yd-panel" role="dialog" aria-label="Talk with ${esc(name)}" hidden>
      <div class="yd-panel__head">
        <div class="yd-panel__face">${mascot(cfg.avatar)}</div>
        <div class="yd-panel__who"><p class="yd-panel__name">${esc(name)}</p><p class="yd-panel__status">${canSpeak ? 'Online · can talk out loud' : 'Online · here to help'}</p></div>
        ${canSpeak ? `<button class="yd-panel__icon" type="button" data-voice aria-pressed="${voiceOn}" aria-label="Read replies out loud">${icon(voiceOn ? 'speaker' : 'speaker-off')}</button>` : ''}
        <button class="yd-panel__icon" type="button" data-close aria-label="Close">${icon('close')}</button>
      </div>
      <div class="yd-msgs" role="log" aria-live="polite"></div>
      <div class="yd-chips"></div>
      <form class="yd-compose">
        ${canListen ? `<button class="yd-compose__btn" type="button" data-mic aria-label="Speak your message">${icon('mic')}</button>` : ''}
        <label class="sr-only" for="yd-buddy-input">Message ${esc(name)}</label>
        <textarea id="yd-buddy-input" rows="1" maxlength="600" placeholder="Ask ${esc(name)} anything…"></textarea>
        <button class="yd-compose__btn yd-compose__btn--send" type="submit" aria-label="Send">${icon('send')}</button>
      </form>
      <p class="yd-panel__fine">${esc(name)} is a friendly AI helper, not ${esc(site.first || 'her')} — replies may be imperfect.</p>
    </div>
    <button class="yd-buddy__launch" type="button" aria-expanded="false" aria-label="Talk with ${esc(name)}">${mascot(cfg.avatar)}<span class="yd-buddy__badge" aria-hidden="true"></span></button>`;

  const panel = $('.yd-panel', host);
  const list = $('.yd-msgs', host);
  const chips = $('.yd-chips', host);
  const form = $('.yd-compose', host);
  const input = $('textarea', form);
  const launch = $('.yd-buddy__launch', host);
  const hello = $('.yd-buddy__hello', host);
  let busy = false;

  /* ------------------------------------------------------------ render */
  function addBubble(role, text, { speakNow = false } = {}) {
    const el = document.createElement('div');
    el.className = `yd-msg yd-msg--${role === 'user' ? 'me' : 'bot'}`;
    appendRich(el, text);
    if (role !== 'user' && canSpeak) {
      const b = document.createElement('button');
      b.type = 'button'; b.className = 'yd-msg__say'; b.setAttribute('aria-label', 'Read this out loud');
      b.innerHTML = icon('speaker');
      b.addEventListener('click', () => speak(text));
      el.appendChild(b);
    }
    list.appendChild(el);
    list.scrollTop = list.scrollHeight;
    if (speakNow && voiceOn) speak(text);
    return el;
  }
  function appendRich(el, text) {
    const parts = String(text).split(/(https?:\/\/[^\s)]+)/g);
    parts.forEach((part) => {
      if (/^https?:\/\//.test(part) && allowedLinks.some((u) => part.replace(/[.,!?]+$/, '').startsWith(u.replace(/\/$/, '')))) {
        const a = document.createElement('a');
        const href = part.replace(/[.,!?]+$/, '');
        a.href = href; a.textContent = href.replace(/^https?:\/\/(www\.)?/, ''); a.target = '_blank'; a.rel = 'noopener noreferrer';
        el.appendChild(a);
        if (href !== part) el.appendChild(document.createTextNode(part.slice(href.length)));
      } else el.appendChild(document.createTextNode(part));
    });
  }
  function renderChips() {
    chips.innerHTML = '';
    (cfg.quickReplies || []).forEach((q) => {
      const b = document.createElement('button');
      b.type = 'button'; b.className = 'yd-chip'; b.textContent = q;
      b.addEventListener('click', () => send(q));
      chips.appendChild(b);
    });
  }
  function typing() {
    const el = document.createElement('div');
    el.className = 'yd-msg yd-msg--bot yd-typing';
    el.setAttribute('aria-label', `${name} is typing`);
    el.innerHTML = '<i></i><i></i><i></i>';
    list.appendChild(el); list.scrollTop = list.scrollHeight;
    return el;
  }

  /* ------------------------------------------------------------ voice */
  let voices = [];
  const loadVoices = () => { voices = synth?.getVoices?.() || []; };
  if (synth) { loadVoices(); synth.addEventListener?.('voiceschanged', loadVoices); }
  function pickVoice() {
    const lang = (navigator.language || 'en').slice(0, 2).toLowerCase();
    const pool = voices.filter((v) => (v.lang || '').toLowerCase().startsWith(lang)).concat(voices.filter((v) => (v.lang || '').toLowerCase().startsWith('en')));
    const sweet = /(female|samantha|victoria|karen|moira|tessa|zira|aria|jenny|libby|sonia|serena|ava|allison|susan|joanna|salli|kendra|google uk english female|google us english)/i;
    return pool.find((v) => sweet.test(v.name)) || pool[0] || voices[0] || null;
  }
  function speak(text) {
    if (!synth) return;
    synth.cancel();
    const clean = String(text).replace(EMOJI, '').replace(/https?:\/\/\S+/g, 'the link').replace(/[*_#`~]/g, '').trim();
    if (!clean) return;
    const u = new SpeechSynthesisUtterance(clean);
    const v = pickVoice();
    if (v) { u.voice = v; u.lang = v.lang; }
    u.pitch = cfg.voice?.pitch ?? 1.25;
    u.rate = cfg.voice?.rate ?? 1;
    u.onstart = () => host.classList.add('is-talking');
    u.onend = u.onerror = () => host.classList.remove('is-talking');
    synth.speak(u);
  }
  const voiceBtn = $('[data-voice]', host);
  voiceBtn?.addEventListener('click', () => {
    voiceOn = !voiceOn;
    writeLocal(VOICE_KEY, voiceOn);
    voiceBtn.setAttribute('aria-pressed', String(voiceOn));
    voiceBtn.innerHTML = icon(voiceOn ? 'speaker' : 'speaker-off');
    if (!voiceOn) synth?.cancel(); else speak(`Hi! I'm ${name}. I'll read my replies out loud.`);
  });

  const mic = $('[data-mic]', host);
  let rec = null;
  mic?.addEventListener('click', () => {
    if (rec) { rec.stop(); return; }
    try {
      rec = new SR();
      rec.lang = navigator.language || 'en-US';
      rec.interimResults = true;
      rec.maxAlternatives = 1;
      let finalText = '';
      rec.onresult = (e) => {
        let interim = '';
        for (let i = e.resultIndex; i < e.results.length; i++) {
          const t = e.results[i][0].transcript;
          if (e.results[i].isFinal) finalText += t; else interim += t;
        }
        input.value = (finalText + interim).trim();
      };
      rec.onerror = (e) => { if (e.error === 'not-allowed') toast('Microphone permission was blocked'); };
      rec.onend = () => {
        mic.classList.remove('is-live'); mic.setAttribute('aria-label', 'Speak your message'); rec = null;
        if (finalText.trim()) send(finalText.trim());
      };
      rec.start();
      synth?.cancel();
      mic.classList.add('is-live'); mic.setAttribute('aria-label', 'Stop listening');
    } catch { rec = null; toast('Voice input is not available in this browser'); }
  });

  /* ------------------------------------------------------------ brains */
  function cleanReply(text) {
    let t = String(text || '').replace(/\r/g, '');
    t = t.replace(/\n+\s*(?:-{3,}|—{2,}|\*{3,})[\s\S]*$/m, '');              // trailing separator blocks
    t = t.split(/\n{2,}/).filter((p) => !/pollinations/i.test(p)).join('\n\n'); // provider notices
    t = t.replace(/\[([^\]]+)\]\((https?:[^)]+)\)/g, '$1 $2').replace(/\*\*|__|`|^#+\s*/gm, '');
    t = t.replace(new RegExp(`^${name}\\s*:\\s*`, 'i'), '').trim();
    return t.length > 900 ? `${t.slice(0, 880).trim()}…` : t;
  }

  async function pollinations(init, ms = 25000) {
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), ms);
    try {
      const res = await fetch(init.url, { ...init, signal: ctrl.signal, credentials: 'omit' });
      if (!res.ok) throw new Error(`status ${res.status}`);
      const text = (await res.text()).trim();
      if (!text || /^\s*[{<]/.test(text)) throw new Error('unexpected reply');
      return cleanReply(text);
    } finally { clearTimeout(timer); }
  }

  /** Free, keyless brain: Pollinations, called straight from the visitor's browser. */
  async function askBrowser(messages) {
    const history = messages.slice(-8).map((m) => ({ role: m.role === 'user' ? 'user' : 'assistant', content: String(m.content).slice(0, 700) }));
    try {
      return await pollinations({
        url: 'https://text.pollinations.ai/',
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          model: 'openai', private: true, referrer: location.hostname, seed: Math.floor(Math.random() * 1e6),
          messages: [{ role: 'system', content: String(cfg.system || '').slice(0, 6000) }, ...history],
        }),
      });
    } catch {
      // Fallback: the classic GET endpoint with a compact prompt.
      const convo = history.slice(-4).map((m) => `${m.role === 'user' ? 'Visitor' : name}: ${m.content}`).join('\n').slice(-700);
      const url = `https://text.pollinations.ai/${encodeURIComponent(`${convo}\n${name}:`)}?system=${encodeURIComponent(String(cfg.system || '').slice(0, 1200))}`
        + `&model=openai&private=true&referrer=${encodeURIComponent(location.hostname)}`;
      return pollinations({ url, method: 'GET' }, 20000);
    }
  }

  async function askServer(messages) {
    const res = await fetch('/api/companion.php', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'yd' },
      body: JSON.stringify({ messages: messages.slice(-10) }),
    });
    const j = await res.json().catch(() => null);
    if (!j?.ok) throw new Error(j?.error || 'server');
    return cleanReply(j.reply);
  }

  function askOffline(text) { return offlineBrain(text, DATA, name); }

  async function think(messages) {
    const last = messages[messages.length - 1].content;
    const chain = cfg.mode === 'server' ? [askServer, ...(cfg.fallback ? [askBrowser] : [])]
      : cfg.mode === 'browser' ? [askBrowser] : [];
    for (const brain of chain) {
      try { const r = await brain(messages); if (r) return r; } catch { /* try the next one */ }
    }
    return askOffline(last);
  }

  async function send(text) {
    const msg = String(text || '').trim().slice(0, 600);
    if (!msg || busy) return;
    busy = true;
    input.value = ''; autoGrow();
    state.messages.push({ role: 'user', content: msg });
    addBubble('user', msg);
    save();
    const dots = typing();
    const started = performance.now();
    let reply;
    try { reply = await think(state.messages); } catch { reply = askOffline(msg); }
    const wait = Math.max(0, 450 - (performance.now() - started));
    await new Promise((r) => setTimeout(r, wait));
    dots.remove();
    state.messages.push({ role: 'assistant', content: reply });
    addBubble('assistant', reply, { speakNow: true });
    save();
    busy = false;
    if (/\b(love|cute|beautiful|pretty|sweet)\b/i.test(msg) && !reduced) {
      const r = launch.getBoundingClientRect(); burst(r.left + r.width / 2, r.top + 10, 6);
    }
  }

  /* ------------------------------------------------------------ open / close */
  function open() {
    panel.hidden = false; hello.hidden = true;
    launch.setAttribute('aria-expanded', 'true');
    if (!list.childElementCount) {
      if (state.messages.length) state.messages.forEach((m) => addBubble(m.role, m.content));
      else addBubble('assistant', cfg.greeting || `Hi! I'm ${name} 💕`, { speakNow: true });
      renderChips();
    }
    setTimeout(() => input.focus({ preventScroll: true }), 50);
    try { sessionStorage.setItem('yd-buddy-seen', '1'); } catch { /* ignore */ }
  }
  function close() {
    panel.hidden = true;
    launch.setAttribute('aria-expanded', 'false');
    synth?.cancel(); rec?.stop();
    launch.focus({ preventScroll: true });
  }
  launch.addEventListener('click', () => (panel.hidden ? open() : close()));
  $('[data-close]', host).addEventListener('click', close);
  hello.addEventListener('click', open);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) close(); });
  form.addEventListener('submit', (e) => { e.preventDefault(); send(input.value); });
  input.addEventListener('keydown', (e) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(input.value); } });
  function autoGrow() { input.style.height = 'auto'; input.style.height = `${Math.min(120, input.scrollHeight)}px`; }
  input.addEventListener('input', autoGrow);
  document.addEventListener('yd:buddy', (e) => { open(); if (e.detail) send(e.detail); });

  let seen = false;
  try { seen = sessionStorage.getItem('yd-buddy-seen') === '1'; } catch { seen = false; }
  if (!seen && !DATA.preview) {
    setTimeout(() => {
      if (!panel.hidden) return;
      const g = (cfg.greeting || `Hi! I'm ${name}`).split(/(?<=[.!?])\s/)[0];
      hello.textContent = g.length > 90 ? `${g.slice(0, 88)}…` : g;
      hello.hidden = false;
      setTimeout(() => { hello.hidden = true; }, 9000);
    }, 4200);
  }
}

function readLocal(key) { try { const v = localStorage.getItem(key); return v === null ? null : v === '1'; } catch { return null; } }
function writeLocal(key, on) { try { localStorage.setItem(key, on ? '1' : '0'); } catch { /* ignore */ } }

/* ---------------------------------------------------------------- offline brain */
const pick = (arr) => arr[Math.floor(Math.random() * arr.length)];
export function offlineBrain(text, DATA, name = 'Yunu') {
  const t = ` ${String(text).toLowerCase()} `;
  const site = DATA.site || {};
  const first = site.first || 'her';
  const full = site.name || first;
  const socials = DATA.socials || [];
  const insta = socials.find((s) => s.platform === 'instagram') || socials[0];
  const has = (...words) => words.some((w) => t.includes(w));
  const socialLine = socials.map((s) => `${s.label}: ${s.url}`).join('\n');

  if (has('who are you', 'your name', 'are you a bot', 'are you ai', 'are you real', 'are you human')) {
    return `I'm ${name}, a little AI helper living on this site 🍓 I'm not ${first} herself — but I know the sweet basics!`;
  }
  if (has('love you', 'marry', 'date me', 'girlfriend', 'crush', 'phone', 'number', 'address', 'where does she live', 'where she live', 'how old') || /\b(age|single|whatsapp)\b/.test(t)) {
    return `I keep personal things private 🤍 The nicest way to say hi is a friendly message to ${first}${insta ? ` on ${insta.label}: ${insta.url}` : ''}.`;
  }
  if (has('beautiful', 'pretty', 'gorgeous', 'cute', 'lovely', 'stunning', 'adorable')) {
    return pick([`Aww, that's so sweet! 🌸 You can leave ${first} a little note at the bottom of the page.`, `Right?! Every frame has its own magic ✨ Kind words like yours make this place even lovelier.`]);
  }
  const whatDo = /\bwhat\b[^?]*\b(do|does|doing)\b|\bwork\b|\bjob\b|creator|social media|career|service|collab|hire|brand|profession|skills?\b/.test(t);
  if (/\bwho\b|tell me about|about (her|yuneesha|yunisha)|introduce/.test(t) && !whatDo) {
    return `That's ${full}${DATA.site?.name && first ? '' : ''} — a self-driven content creator who has handled social media for a few organizations. ✨ The gallery is full of her favorite moments!`;
  }
  if (whatDo) {
    return `${first} is a content creator — at home in front of the camera — and she has handled social media for a few organizations, from planning posts to shaping how they show up online. 📸 For collabs, a DM on ${insta ? insta.label : 'social media'} is best!`;
  }
  if (has('instagram', 'insta', ' ig ', 'tiktok', 'facebook', ' fb ', 'follow', 'social', 'contact', 'reach', ' dm', 'message her', 'link')) {
    return socials.length ? `Here's where to find ${first} 💕\n${socialLine}` : `You can leave ${first} a note right here on the site 💌`;
  }
  if (has('photo', 'picture', 'gallery', 'pics', 'moment', 'image')) {
    return `There are ${(DATA.photos || []).length} photos in the gallery — scroll to "Moments of her" and tap any photo to see it big. 📷`;
  }
  if (has('note', 'letter', 'write to', 'send her')) {
    return `Scroll to the bottom and "leave a little note" — it goes straight to ${first}'s inbox 💌`;
  }
  if (has('mood', 'theme', 'colour', 'color', 'design', 'dark mode')) {
    return 'Tap the little palette button in the corner to switch the whole site\'s mood! 🎨';
  }
  if (has('joke', 'funny', 'laugh')) {
    return pick(['Why did the photo go to school? To get a little more developed! 📸', 'What do you call a sleepy strawberry? A straw-beddy! 🍓💤', 'I told my camera a secret… now it\'s in focus. 🤭']);
  }
  if (has('sweet', 'cheer', 'sad', 'compliment', 'happy', 'bad day')) {
    return pick(['You\'re doing better than you think. 🌷', 'Sending you a tiny hug and a big smile 🤍', 'Whatever today brings, you deserve kindness — especially from yourself. ✨']);
  }
  if (/\b(thanks?|thx|ty|thank you)\b/.test(t)) return pick(['Anytime! 💕', 'You\'re welcome, lovely! 🌸']);
  if (/\b(hi+|hello|hey+|hiya|namaste|hola|yo|good (morning|evening|afternoon))\b/.test(t)) {
    return `Hi there! 💕 I'm ${name}. Ask me about ${first}, her work, her photos, or where to follow her!`;
  }
  if (has('bye', 'goodnight', 'good night', 'see you')) return 'Bye for now! Come back soon 🌙✨';
  return pick([
    `Hmm, I'm not sure about that one 🙈 — but I can tell you about ${first}'s work, her photos, or where to follow her!`,
    `That's outside my little world 🍓 Try asking who ${first} is, what she does, or how to say hi!`,
  ]);
}
