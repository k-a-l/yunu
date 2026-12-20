<?php
/**
 * Visit / Buy buttons of the Collaborations section: /go.php?b=<company id> or ?p=<product id>.
 * Adds one to that company's or product's click count (once per visitor and hour, never for
 * bots), then opens the company's own link — its referral link when one is set.
 * Only links saved in the dashboard can be opened from here (no open redirect).
 */
define('YD', true);
require __DIR__ . '/app/bootstrap.php';

Http::securityHeaders('api');
header('X-Robots-Tag: noindex, nofollow');
$site = Store::snapshot();
$kind = isset($_GET['p']) ? 'p' : (isset($_GET['b']) ? 'b' : '');
$id = $kind !== '' ? (int) $_GET[$kind] : 0;
$target = $id > 0 ? Collabs::target($site, $kind, $id) : '';
if ($target === '' || clean_url($target) === '') {
    Http::redirect('/#collabs', 302);
}

$agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
$bot = $agent === '' || (bool) preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|whatsapp|telegram|discord|curl|wget|python|httpclient|headless/i', $agent);
if (!$bot && Db::available()) {
    try {
        Schema::ensure();
        if (RateLimit::hit('go:' . Http::ipHash() . ':' . $kind . $id, 1, 3600)) {
            Collabs::countClick($kind, $id);
        }
    } catch (Throwable $e) {
        yd_log('warning', 'click count: ' . $e->getMessage());
    }
}
Http::redirect($target, 302);
