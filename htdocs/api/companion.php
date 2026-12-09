<?php
/**
 * The chatbot's server-side voice (only used when an API key is selected in the dashboard).
 * The key never leaves the server. Named "companion" because InfinityFree filters URLs
 * containing the word "chat".
 *   POST { messages: [{ role: "user"|"assistant", content }] } → { ok, reply }
 */
define('YD', true);
define('YD_API', true);
require __DIR__ . '/../app/bootstrap.php';

Http::securityHeaders('api');
if (Http::method() !== 'POST' || !Http::sameOrigin() || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'yd') {
    Http::json(['ok' => false, 'error' => 'Not allowed.'], 405);
}
$site = Store::snapshot();
if (($site['companion']['mode'] ?? '') !== 'server') {
    Http::json(['ok' => false, 'error' => 'Server mode is off.', 'fallback' => true], 409);
}
if (!Db::available()) {
    Http::json(['ok' => false, 'error' => 'Unavailable.', 'fallback' => true], 503);
}

$ip = Http::ipHash();
$perHour = max(5, min(500, (int) (Store::get('companion')['limitPerHour'] ?? 40)));
if (!RateLimit::hit('bot-ip:' . $ip, $perHour, 3600) || !RateLimit::hit('bot-all', 1500, 86400)) {
    Http::json(['ok' => false, 'error' => Companion::name($site['companion'] ?? []) . ' needs a tiny nap — try again in a little while.', 'fallback' => true], 429);
}

$messages = Companion::sanitize(Http::input()['messages'] ?? []);
if ($messages === [] || end($messages)['role'] !== 'user') {
    Http::json(['ok' => false, 'error' => 'Say something first!'], 422);
}

try {
    Http::json(['ok' => true, 'reply' => Companion::reply($site, $messages)]);
} catch (Throwable $e) {
    yd_log('warning', 'companion: ' . $e->getMessage());
    Http::json(['ok' => false, 'error' => 'Provider unavailable.', 'fallback' => true], 502);
}
