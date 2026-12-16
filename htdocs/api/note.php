<?php
/**
 * Visitor notes ("leave a little note"). InfinityFree disables mail(), so notes are stored in
 * the database and read in the dashboard inbox.
 *   GET  → a short-lived form token
 *   POST → { name, email, contact, message, website (honeypot), token }
 * The email is optional and only used by the owner to answer the note (Dashboard → Notes inbox).
 */
define('YD', true);
define('YD_API', true);
require __DIR__ . '/../app/bootstrap.php';

Http::securityHeaders('api');
$site = Store::snapshot();
if (empty($site['notes']['enabled'])) {
    Http::json(['ok' => false, 'error' => 'Notes are switched off right now.'], 403);
}

if (Http::method() === 'GET') {
    Http::json(['ok' => true, 'token' => Vault::sign('n' . time())]);
}
if (Http::method() !== 'POST' || !Http::sameOrigin() || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'yd') {
    Http::json(['ok' => false, 'error' => 'Not allowed.'], 405);
}
if (!Db::available()) {
    Http::json(['ok' => false, 'error' => 'Notes are resting for a moment — please try again later.'], 503);
}
Schema::ensure();

$in = Http::input();
$payload = Vault::verify((string) ($in['token'] ?? ''));
$issued = $payload !== null && str_starts_with($payload, 'n') ? (int) substr($payload, 1) : 0;
$age = time() - $issued;
if ($issued === 0 || $age < 3 || $age > 172800 || trim((string) ($in['website'] ?? '')) !== '') {
    // Honeypot or bot timing: pretend success, store nothing.
    Http::json(['ok' => true]);
}

$message = clean_text($in['message'] ?? '', 1000, true);
if (mb_strlen($message) < 2) {
    Http::json(['ok' => false, 'error' => 'Please write a little something first.'], 422);
}
if (preg_match_all('~https?://~i', $message) > 2) {
    Http::json(['ok' => false, 'error' => 'Please keep links to a minimum.'], 422);
}
$emailIn = trim((string) ($in['email'] ?? ''));
$email = Auth::normalizeEmail($emailIn);
if ($emailIn !== '' && $email === '') {
    Http::json(['ok' => false, 'error' => 'That email doesn’t look right — check it, or leave it empty.', 'field' => 'email'], 422);
}

$ip = Http::ipHash();
if (!RateLimit::hit('note-ip10m:' . $ip, 3, 600) || !RateLimit::hit('note-ipday:' . $ip, 10, 86400) || !RateLimit::hit('note-all', 120, 86400)) {
    Http::json(['ok' => false, 'error' => 'That’s a lot of love! Please wait a little before sending another note.'], 429);
}

Db::insert('notes', [
    'name' => clean_text($in['name'] ?? '', 80),
    'email' => $email,
    'contact' => clean_text($in['contact'] ?? '', 190),
    'message' => $message,
    'ip_hash' => $ip,
    'is_read' => 0,
    'created_at' => time(),
]);
Http::json(['ok' => true]);
