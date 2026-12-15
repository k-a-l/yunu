<?php
/**
 * Admin <head>. Expects $title; $noApp = true leaves out the app (PWA) tags.
 * <html data-app="on|off"> tells admin.js to register or remove the service worker; it is left
 * out when the app setting can't be read (no database), so nothing is changed then.
 */
defined('YD') || exit;
$appState = empty($noApp) ? (!empty(Store::snapshot()['pwa']['enabled']) ? 'on' : 'off') : '';
?><!DOCTYPE html>
<html lang="en"<?= $appState !== '' ? ' data-app="' . $appState . '"' : '' ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title ?? 'Dashboard') ?> · Super admin</title>
  <link rel="icon" href="<?= asset('assets/icons/favicon.svg') ?>" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= asset('assets/icons/admin-apple-touch-icon.png') ?>">
  <meta name="theme-color" content="#FFF7FA">
<?php if ($appState === 'on'): ?>
  <link rel="manifest" href="/super-admin/manifest.php" crossorigin="use-credentials">
  <meta name="application-name" content="Dashboard">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="Dashboard">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
<?php endif; ?>
  <style><?= Theme::fontFaces(['Fraunces', 'Nunito']) ?></style>
  <link rel="stylesheet" href="<?= asset('super-admin/assets/admin.css') ?>">
  <script type="module" src="<?= asset('super-admin/assets/admin.js') ?>"></script>
</head>
