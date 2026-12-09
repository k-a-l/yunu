<?php
/** /.well-known/security.txt (RFC 9116) — contact details come from the dashboard. */
define('YD', true);
require __DIR__ . '/app/bootstrap.php';

$site = Store::snapshot();
$cfg = (array) ($site['securitytxt'] ?? []);
$contact = trim((string) ($cfg['contact'] ?? ''));
if ($contact === '') {
    $contact = site_url('contact');
} elseif (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
    $contact = 'mailto:' . $contact;
}
// Expires must stay in the future and under a year away: roll it forward automatically.
$expires = gmdate('Y-m-d\T00:00:00\Z', strtotime('first day of next month +5 months'));

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=86400');
$lines = [
    'Contact: ' . $contact,
    'Expires: ' . $expires,
    'Preferred-Languages: ' . (preg_replace('/[^a-z, -]/i', '', (string) ($cfg['languages'] ?? 'en')) ?: 'en'),
    'Canonical: ' . site_url('.well-known/security.txt'),
];
$policy = clean_url((string) ($cfg['policy'] ?? ''), true);
if ($policy !== '') {
    $lines[] = 'Policy: ' . $policy;
}
echo implode("\n", $lines), "\n";
