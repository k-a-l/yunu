<?php
/** /site.webmanifest — name and colours follow the active mood. */
define('YD', true);
require __DIR__ . '/app/bootstrap.php';

$site = Store::snapshot();
$tpl = (string) ($site['design']['template'] ?? 'blossom');
$look = Theme::look($site, Theme::exists($tpl) ? $tpl : 'blossom');
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=86400');
echo json_encode([
    'name' => plain($site['identity']['displayName'] ?? 'Portfolio'),
    'short_name' => plain($site['identity']['firstName'] ?? 'Portfolio'),
    'description' => plain($site['seo']['description'] ?? ''),
    'start_url' => '/',
    'scope' => '/',
    'display' => 'standalone',
    'background_color' => $look['colors']['bg'],
    'theme_color' => $look['colors']['bg'],
    'icons' => [
        ['src' => '/assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
        ['src' => '/assets/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
        ['src' => '/assets/icons/app-icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
