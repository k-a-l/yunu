/*
 * Service worker body (sw.php puts VERSION and PRECACHE in front of it).
 * - Pages: network first, so visitors always see the latest words and photos; when offline
 *   (or the network takes too long) the last copy is shown, else the offline page.
 * - Styles, scripts, fonts, icons (versioned URLs): cache first.
 * - Photos: cache first, keeping the most recent ones.
 * - The dashboard, the API (notes, chatbot) and previews are never touched or cached.
 * Only real pages from this site are stored (they carry an X-YD-Page header), so a host's
 * browser-check page or an error page never ends up in the cache.
 */
const STATIC = `yd-static-${VERSION}`;
const PAGES = 'yd-pages';
const MEDIA = 'yd-media';
const OFFLINE = '/offline';
const LIMITS = { [PAGES]: 15, [MEDIA]: 90, [STATIC]: 150 };
const PAGE_TIMEOUT = 4500;

const isHtml = (res) => (res.headers.get('Content-Type') || '').includes('text/html');
const sitePage = (res) => res.ok && res.headers.has('X-YD-Page');

/** One cache entry per page: ignore the hash and everything in the query but the theme. */
function pageKey(href) {
  const url = new URL(href);
  url.hash = '';
  const mood = url.searchParams.get('mood');
  url.search = mood ? `?mood=${encodeURIComponent(mood)}` : '';
  return url.href;
}

async function trim(name) {
  const cache = await caches.open(name);
  const keys = await cache.keys();
  for (let i = 0; i < keys.length - LIMITS[name]; i++) await cache.delete(keys[i]);
}

self.addEventListener('install', (event) => {
  event.waitUntil((async () => {
    const cache = await caches.open(STATIC);
    await Promise.all(PRECACHE.map(async (url) => {
      const res = await fetch(url, { cache: 'reload', credentials: 'same-origin' });
      if (url === OFFLINE ? !sitePage(res) : (!res.ok || isHtml(res))) throw new Error(`Could not cache ${url}`);
      await cache.put(url, res);
    }));
    await self.skipWaiting();
  })());
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    for (const key of await caches.keys()) {
      if (key.startsWith('yd-static-') && key !== STATIC) await caches.delete(key);
    }
    await self.clients.claim();
  })());
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  if (/^\/(super-admin|api)(\/|$)/.test(url.pathname) || url.searchParams.has('preview')) return;
  if (req.mode === 'navigate') {
    event.respondWith(page(event, url));
  } else if (url.pathname.startsWith('/assets/') || PRECACHE.includes(url.pathname + url.search)) {
    event.respondWith(cacheFirst(event, STATIC));
  } else if (url.pathname.startsWith('/media/')) {
    event.respondWith(cacheFirst(event, MEDIA));
  }
});

async function page(event, url) {
  const cache = await caches.open(PAGES);
  const key = pageKey(url.href);
  const network = fetch(event.request).then((res) => {
    if (sitePage(res)) {
      const copy = res.clone();
      event.waitUntil(cache.put(key, copy).then(() => trim(PAGES)));
    }
    return res;
  });
  const fallback = async () => {
    const home = url.pathname === '/' || url.pathname === '/contact' ? await cache.match(pageKey(new URL("/", url).href), { ignoreVary: true }) : null;
    return (await cache.match(key, { ignoreVary: true })) || home || (await caches.match(OFFLINE)) || new Response('You are offline.', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
  };
  let timer;
  const slow = new Promise((resolve) => { timer = setTimeout(() => resolve('slow'), PAGE_TIMEOUT); });
  try {
    const first = await Promise.race([network, slow]);
    if (first !== 'slow') return first;
    // The network is slow: show the saved copy if there is one, and keep updating it in the background.
    const saved = await cache.match(key, { ignoreVary: true });
    if (saved) { event.waitUntil(network.catch(() => {})); return saved; }
    return await network;
  } catch {
    return fallback();
  } finally {
    clearTimeout(timer);
  }
}

async function cacheFirst(event, name) {
  const req = event.request;
  const cache = await caches.open(name);
  const hit = await cache.match(req);
  if (hit) return hit;
  try {
    const res = await fetch(req);
    if (res.ok && res.type === 'basic' && !isHtml(res)) {
      const copy = res.clone();
      event.waitUntil(cache.put(req, copy).then(() => trim(name)));
    }
    return res;
  } catch {
    return (await caches.match(req)) || Response.error();
  }
}
