<?php
/** /offline — the friendly page the service worker shows when there is no connection. Self-contained. */
define('YD', true);
require __DIR__ . '/app/bootstrap.php';

$site = Store::snapshot();
$tpl = (string) ($site['design']['template'] ?? 'blossom');
$look = Theme::look($site, Theme::exists($tpl) ? $tpl : 'blossom');
$c = $look['colors'];
$first = plain($site['identity']['firstName'] ?? '') ?: plain($site['identity']['displayName'] ?? '');
Http::securityHeaders('public');
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header('X-YD-Page: offline');
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>You’re offline · <?= e(plain($site['identity']['displayName'] ?? '')) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="<?= e($c['bg']) ?>">
  <link rel="icon" href="<?= asset('assets/icons/favicon.svg') ?>" type="image/svg+xml">
  <style>
    :root { color-scheme: light; }
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; min-height: 100svh; display: grid; place-items: center; padding: 24px; background: <?= e($c['bg']) ?>; color: <?= e($c['ink']) ?>;
      font: 16px/1.6 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; text-align: center; }
    main { width: min(440px, 100%); padding: 36px 28px; border-radius: 28px; background: <?= e($c['surface']) ?>; box-shadow: 0 30px 70px -40px rgba(0, 0, 0, .45); }
    img { display: block; width: 84px; height: 84px; margin: 0 auto 18px; border-radius: 22px; }
    h1 { margin: 0 0 8px; font-size: 1.6rem; line-height: 1.2; }
    p { margin: 0 0 14px; color: <?= e($c['muted']) ?>; }
    a.btn { display: inline-block; margin-top: 6px; padding: .8em 1.6em; border-radius: 999px; background: <?= e($c['accent']) ?>; color: #fff; font-weight: 700; text-decoration: none; }
    a.btn:focus-visible { outline: 3px solid <?= e($c['accent2']) ?>; outline-offset: 3px; }
    small { display: block; margin-top: 18px; color: <?= e($c['muted']) ?>; }
  </style>
  <script src="<?= asset('assets/js/offline.js') ?>" defer></script>
</head>
<body>
  <main>
    <img src="<?= asset('assets/icons/icon-192.png') ?>" width="84" height="84" alt="">
    <h1 data-off-title>You’re offline</h1>
    <p data-off-text>There’s no internet connection right now. The pages and photos of <?= e($first) ?>’s site you opened before still work.</p>
    <a class="btn" href="/" data-off-retry>Try again</a>
    <small>This page reloads by itself when you’re back online.</small>
  </main>
</body>
</html>
