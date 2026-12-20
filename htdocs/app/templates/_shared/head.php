<?php
/**
 * Shared <head> for every mood. Expects: $site, $tpl, $look, $preview.
 * Optional: $styles (extra stylesheet paths), $scripts (extra module paths), $heroSizes.
 */
defined('YD') || exit;

$seo = $site['seo'];
$id = $site['identity'];
$hero = $site['slots']['hero'] ?? null;
$ogImage = site_url((string) ($seo['ogImage'] ?? 'assets/images/og-image.jpg'));
$indexable = !empty($seo['indexable']) && !$preview;
$protect = $site['protection'];
$protectFlags = implode(' ', array_keys(array_filter(array_intersect_key($protect, array_flip(['rightClick', 'drag', 'longPress', 'keyboard', 'print', 'shield'])))));
$styles = $styles ?? [];
$scripts = $scripts ?? [];
// Collaborations (section, details view, flash cards): only loaded when there is something to show.
$collabsOn = Collabs::client($site, $preview, isset($_GET['flash'])) !== null;
?><!DOCTYPE html>
<html lang="en" class="no-js" data-template="<?= e($tpl) ?>" data-frame="<?= e($look['frame']) ?>" data-motion="<?= e($look['motion']) ?>" data-protect="<?= e($protectFlags) ?>"<?= $preview ? ' data-preview' : '' ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= e(plain($seo['title'] ?? $id['displayName'])) ?></title>
  <meta name="description" content="<?= e(plain($seo['description'] ?? '')) ?>">
  <meta name="author" content="<?= e(plain($id['displayName'] ?? '')) ?>">
  <meta name="keywords" content="<?= e(plain($seo['keywords'] ?? '')) ?>">
  <meta name="robots" content="<?= $indexable ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' ?>">
  <link rel="canonical" href="<?= e(site_url()) ?>">
  <meta name="theme-color" content="<?= e($look['colors']['bg']) ?>">

  <meta property="og:type" content="profile">
  <meta property="og:site_name" content="<?= e(plain($id['displayName'] ?? '')) ?>">
  <meta property="og:title" content="<?= e(plain($seo['ogTitle'] ?? $seo['title'] ?? '')) ?>">
  <meta property="og:description" content="<?= e(plain($seo['description'] ?? '')) ?>">
  <meta property="og:url" content="<?= e(site_url()) ?>">
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <meta property="og:image:alt" content="<?= e(plain($id['displayName'] ?? '')) ?>">
  <meta property="og:locale" content="en_US">
  <meta property="profile:first_name" content="<?= e(plain($id['firstName'] ?? '')) ?>">
  <meta property="profile:last_name" content="<?= e(plain($id['lastName'] ?? '')) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e(plain($seo['ogTitle'] ?? $seo['title'] ?? '')) ?>">
  <meta name="twitter:description" content="<?= e(plain($seo['description'] ?? '')) ?>">
  <meta name="twitter:image" content="<?= e($ogImage) ?>">

  <link rel="icon" href="<?= asset('assets/icons/favicon.svg') ?>" type="image/svg+xml">
  <link rel="icon" href="<?= asset('assets/icons/favicon-32.png') ?>" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="<?= asset('assets/icons/apple-touch-icon.png') ?>">
<?php if (!empty($site['pwa']['enabled'])): [, $appShort] = app_names($site); /* use-credentials: the host only serves the manifest to browsers that passed its cookie check */ ?>
  <link rel="manifest" href="/site.webmanifest" crossorigin="use-credentials">
  <meta name="application-name" content="<?= e($appShort) ?>">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="<?= e($appShort) ?>">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
<?php endif; ?>

<?php foreach (Theme::preloads($look) as $font): ?>
  <link rel="preload" href="<?= e($font) ?>" as="font" type="font/woff2" crossorigin>
<?php endforeach; ?>
<?php if ($hero): $useWebp = ($heroFormat ?? 'webp') === 'webp' && $hero['webp'] !== ''; ?>
  <link rel="preload" as="image" href="<?= e($hero['src']) ?>" imagesrcset="<?= e($useWebp ? $hero['webp'] : $hero['srcset']) ?>" imagesizes="<?= e($heroSizes ?? '(max-width: 760px) 90vw, 46vw') ?>"<?= $useWebp ? ' type="image/webp"' : '' ?> fetchpriority="high">
<?php endif; ?>
  <style id="yd-theme"><?= Theme::css($look, $preview) ?></style>
  <link rel="stylesheet" href="<?= asset('assets/css/base.css') ?>">
<?php if ($collabsOn): ?>
  <link rel="stylesheet" href="<?= asset('assets/css/collabs.css') ?>">
<?php endif; ?>
<?php foreach ($styles as $css): ?>
  <link rel="stylesheet" href="<?= asset($css) ?>">
<?php endforeach; ?>
  <script type="application/ld+json"><?= Tpl::jsonLd($site) ?></script>
  <script type="application/json" id="yd-data"><?= json_for_html(Tpl::clientData($site, $tpl, $look, $preview)) ?></script>
  <script type="module" src="<?= asset('assets/js/site.js') ?>"></script>
<?php if ($collabsOn): ?>
  <script type="module" src="<?= asset('assets/js/collabs.js') ?>"></script>
<?php endif; ?>
<?php foreach ($scripts as $js): ?>
  <script type="module" src="<?= asset($js) ?>"></script>
<?php endforeach; ?>
</head>
