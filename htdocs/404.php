<?php
/** Friendly 404 for unknown pretty URLs. */
define('YD', true);
require __DIR__ . '/app/bootstrap.php';
http_response_code(404);
Http::securityHeaders('public');
header('Content-Type: text/html; charset=utf-8');
$site = Store::snapshot();
$name = plain($site['identity']['displayName'] ?? '');
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Page not found · <?= e($name) ?></title>
  <link rel="icon" href="<?= asset('assets/icons/favicon.svg') ?>" type="image/svg+xml">
  <style>
    body{margin:0;min-height:100vh;display:grid;place-items:center;background:radial-gradient(circle at 30% 20%,#ffe3ee,#fff6f8 55%);font-family:ui-rounded,"Segoe UI",system-ui,sans-serif;color:#4a2b38;text-align:center;padding:24px}
    .b{font-size:72px;line-height:1;animation:f 3s ease-in-out infinite}
    h1{font-size:clamp(28px,6vw,44px);margin:.4em 0 .2em}
    p{margin:0 0 1.6em;color:#8a6474}
    a{display:inline-block;background:#ec5f92;color:#fff;text-decoration:none;padding:.9em 1.6em;border-radius:999px;font-weight:700;box-shadow:0 10px 30px -10px #ec5f92}
    @keyframes f{50%{transform:translateY(-10px) rotate(-4deg)}}
    @media (prefers-reduced-motion:reduce){.b{animation:none}}
  </style>
</head>
<body>
  <main>
    <div class="b" aria-hidden="true">🌸</div>
    <h1>This page wandered off</h1>
    <p>But every lovely moment is still right where you left it.</p>
    <a href="/">Back to <?= e($name) ?></a>
  </main>
</body>
</html>
