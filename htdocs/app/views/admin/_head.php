<?php
/** Admin <head>. Expects $title. */
defined('YD') || exit;
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title ?? 'Dashboard') ?> · Super admin</title>
  <link rel="icon" href="<?= asset('assets/icons/favicon.svg') ?>" type="image/svg+xml">
  <style><?= Theme::fontFaces(['Fraunces', 'Nunito']) ?></style>
  <link rel="stylesheet" href="<?= asset('super-admin/assets/admin.css') ?>">
  <script type="module" src="<?= asset('super-admin/assets/admin.js') ?>"></script>
</head>
