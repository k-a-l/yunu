<?php
/**
 * /sw.js — the service worker. Built here (not a static file) so it is never cached by the
 * host or Cloudflare and changes whenever the site's files do, which makes browsers update it.
 * Turned off in the dashboard, it removes itself and its caches from every visitor's browser.
 */
define('YD', true);
require __DIR__ . '/app/bootstrap.php';

$site = Store::snapshot();
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

if (empty($site['pwa']['enabled'])) {
    echo <<<'JS'
// Install-as-app is turned off: remove this worker and everything it cached.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    for (const key of await caches.keys()) if (key.startsWith('yd-')) await caches.delete(key);
    await self.registration.unregister();
  })());
});
JS;
    exit;
}

$tpl = (string) ($site['design']['template'] ?? 'blossom');
$precache = ['/offline', asset('assets/css/base.css'), asset('assets/js/site.js'), asset('assets/js/offline.js'),
    asset('assets/icons/icon-192.png'), asset('assets/icons/favicon.svg')];
if (Theme::exists($tpl) && is_file(YD_ROOT . '/assets/themes/' . $tpl . '/style.css')) {
    $precache[] = asset('assets/themes/' . $tpl . '/style.css');
}
$version = substr(md5(YD_VERSION . '|' . implode('|', $precache) . '|' . filemtime(YD_APP . '/sw/worker.js') . '|' . filemtime(__DIR__ . '/offline.php') . '|' . ($site['updated'] ?? 0)), 0, 12);
echo '// Portfolio service worker · ', $version, "\n";
echo 'const VERSION = ', json_encode($version), ";\n";
echo 'const PRECACHE = ', json_encode($precache, JSON_UNESCAPED_SLASHES), ";\n";
readfile(YD_APP . '/sw/worker.js');
