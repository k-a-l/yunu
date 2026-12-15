// Offline page (shown by the service worker when there is no connection).
// - Standing in for the dashboard: say so, and "Try again" reopens the same dashboard page.
// - Comes back by itself: when the connection returns (or the site answers again), reload.
//   Phones often report "online" a moment before the internet really works, so the page
//   checks with a tiny request first and keeps checking for a while.
if (location.pathname.startsWith('/super-admin')) {
  const title = document.querySelector('[data-off-title]');
  const text = document.querySelector('[data-off-text]');
  const retry = document.querySelector('[data-off-retry]');
  if (title) title.textContent = 'The dashboard needs the internet';
  if (text) text.textContent = 'Everything you saved is safe. Connect to the internet to keep editing — nothing private is stored on this device.';
  if (retry) retry.href = location.href;
}

const KEY = 'yd-offline-reload';
let tries = 0;
let timer = 0;

const reachable = async () => {
  try {
    // HEAD goes straight to the network (the service worker only answers GET requests).
    const res = await fetch(`/assets/icons/favicon.svg?ping=${Date.now()}`, { method: 'HEAD', cache: 'no-store' });
    return res.status > 0 && res.status < 500;
  } catch {
    return false;
  }
};

async function check() {
  clearTimeout(timer);
  if (await reachable()) {
    let recent = false;
    try {
      recent = Date.now() - Number(sessionStorage.getItem(KEY) || 0) < 4000;
      if (!recent) sessionStorage.setItem(KEY, String(Date.now()));
    } catch { /* storage blocked */ }
    if (!recent) {
      location.reload();
      return;
    }
  }
  if (++tries < 40) timer = setTimeout(check, Math.min(30000, 1500 * tries));
}

addEventListener('online', () => { tries = 0; check(); });
if (navigator.onLine) timer = setTimeout(check, 3000);
