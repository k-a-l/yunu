<?php
/**
 * Likes for photos and for the whole site.
 *   GET  → { counts } (from a small cache file, no database)
 *   POST → { k: "site" | "p:<photo uid>", on: true | false } → { n } — one like per visitor.
 */
define('YD', true);
define('YD_API', true);
require __DIR__ . '/../app/bootstrap.php';

Http::securityHeaders('api');
$site = Store::snapshot();
if (!Likes::settings($site)['enabled']) {
    Http::json(['ok' => false, 'error' => 'Likes are switched off right now.'], 403);
}
if (Http::method() === 'GET') {
    Http::json(['ok' => true, 'counts' => Likes::counts()]);
}
if (Http::method() !== 'POST' || !Http::sameOrigin() || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'yd') {
    Http::json(['ok' => false, 'error' => 'Not allowed.'], 405);
}
if (!Db::available()) {
    Http::json(['ok' => false, 'error' => 'Likes are resting for a moment — please try again later.'], 503);
}
Schema::ensure();

$in = Http::input();
$k = (string) ($in['k'] ?? '');
if (!Likes::valid($k, $site)) {
    Http::json(['ok' => false, 'error' => 'That photo is no longer here.'], 404);
}
$on = !empty($in['on']);
$ip = Http::ipHash();
if ($on && (!RateLimit::hit('like-ip10m:' . $ip, 40, 600) || !RateLimit::hit('like-ipday:' . $ip, 300, 86400)
    || !RateLimit::hit('like-ipkey:' . $ip . ':' . $k, 6, 86400) || !RateLimit::hit('like-all', 5000, 86400))) {
    Http::json(['ok' => false, 'error' => 'So much love! Please wait a little before the next one.'], 429);
}
$n = Likes::toggle($k, Likes::visitor(), $on);
Http::json(['ok' => true, 'k' => $k, 'n' => $n, 'on' => $on]);
