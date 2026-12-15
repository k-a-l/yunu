<?php
/**
 * /site.webmanifest — what phones and computers use to install the site as an app:
 * names, colours of the default theme, icons (incl. maskable ones), screenshots and shortcuts.
 */
define('YD', true);
require __DIR__ . '/app/bootstrap.php';

$site = Store::snapshot();
if (empty($site['pwa']['enabled'])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    exit;
}
$tpl = (string) ($site['design']['template'] ?? 'blossom');
$look = Theme::look($site, Theme::exists($tpl) ? $tpl : 'blossom');
[$name, $short] = app_names($site);
$png = static fn (string $file, string $size, string $purpose): array => ['src' => asset('assets/icons/' . $file), 'sizes' => $size, 'type' => 'image/png', 'purpose' => $purpose];
$start = '/?source=pwa';

$manifest = [
    'id' => '/',
    'name' => $name,
    'short_name' => $short,
    'description' => plain($site['seo']['description'] ?? ''),
    'lang' => 'en',
    'dir' => 'ltr',
    'start_url' => $start,
    'scope' => '/',
    'display' => 'standalone',
    'display_override' => ['standalone', 'minimal-ui'],
    'orientation' => 'any',
    'background_color' => $look['colors']['bg'],
    'theme_color' => $look['colors']['bg'],
    'categories' => ['lifestyle', 'photo'],
    'icons' => [
        $png('icon-192.png', '192x192', 'any'),
        $png('icon-512.png', '512x512', 'any'),
        $png('icon-maskable-192.png', '192x192', 'maskable'),
        $png('icon-maskable-512.png', '512x512', 'maskable'),
        ['src' => asset('assets/icons/app-icon.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'],
    ],
    'shortcuts' => [
        ['name' => 'Moments', 'short_name' => 'Moments', 'description' => 'The photo gallery', 'url' => $start . '#moments', 'icons' => [$png('icon-192.png', '192x192', 'any')]],
    ],
    'prefer_related_applications' => false,
];
if (!empty($site['notes']['enabled'])) {
    $manifest['shortcuts'][] = ['name' => 'Leave a note', 'short_name' => 'Note', 'description' => 'Send a little note', 'url' => $start . '#note', 'icons' => [$png('icon-192.png', '192x192', 'any')]];
}
foreach ([['app-phone.jpg', '780x1688', 'narrow', 'The site on a phone'], ['app-desktop.jpg', '1280x800', 'wide', 'The site on a computer']] as [$file, $size, $form, $label]) {
    if (is_file(YD_ROOT . '/assets/images/' . $file)) {
        $manifest['screenshots'][] = ['src' => asset('assets/images/' . $file), 'sizes' => $size, 'type' => 'image/jpeg', 'form_factor' => $form, 'label' => $label];
    }
}

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
echo json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
