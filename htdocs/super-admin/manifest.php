<?php
/**
 * /super-admin/manifest.php — the dashboard as its own installable app (pink icon), separate
 * from the public site's app, so the owner can keep both on a phone or computer.
 * Nothing private here: signing in still happens inside the app.
 */
define('YD', true);
require dirname(__DIR__) . '/app/bootstrap.php';

$site = Store::snapshot();
if (empty($site['pwa']['enabled'])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    exit;
}
[$name, $short] = admin_app_names($site);
$png = static fn (string $file, string $size, string $purpose): array => ['src' => asset('assets/icons/' . $file), 'sizes' => $size, 'type' => 'image/png', 'purpose' => $purpose];
$start = '/super-admin/?source=pwa';
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
echo json_encode([
    'id' => '/super-admin/',
    'name' => $name,
    'short_name' => $short,
    'description' => 'Edit the words, photos, themes and settings of ' . plain($site['identity']['displayName'] ?? 'the site') . '.',
    'lang' => 'en',
    'dir' => 'ltr',
    'start_url' => $start,
    'scope' => '/super-admin/',
    'display' => 'standalone',
    'display_override' => ['standalone', 'minimal-ui'],
    'orientation' => 'any',
    'background_color' => '#FFF7FA',
    'theme_color' => '#FFF7FA',
    'categories' => ['productivity', 'utilities'],
    'icons' => [
        $png('admin-icon-192.png', '192x192', 'any'),
        $png('admin-icon-512.png', '512x512', 'any'),
        $png('admin-icon-maskable-192.png', '192x192', 'maskable'),
        $png('admin-icon-maskable-512.png', '512x512', 'maskable'),
    ],
    'shortcuts' => [
        ['name' => 'Photos', 'url' => '/super-admin/?p=photos&source=pwa', 'icons' => [$png('admin-icon-192.png', '192x192', 'any')]],
        ['name' => 'Themes & look', 'url' => '/super-admin/?p=design&source=pwa', 'icons' => [$png('admin-icon-192.png', '192x192', 'any')]],
        ['name' => 'Notes inbox', 'url' => '/super-admin/?p=notes&source=pwa', 'icons' => [$png('admin-icon-192.png', '192x192', 'any')]],
    ],
    'prefer_related_applications' => false,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
