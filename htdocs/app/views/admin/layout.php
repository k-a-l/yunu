<?php
/** Dashboard shell. Expects $page, $user, $flash, $site, $settings, $unread. */
defined('YD') || exit;
$title = Admin::navLabel($page, $site);
include __DIR__ . '/_head.php';
?>
<body class="adm" data-page="<?= e($page) ?>" data-csrf="<?= e(Auth::csrf()) ?>">
<?php include __DIR__ . '/sprite.php'; ?>
<svg class="sprite-extra" aria-hidden="true" focusable="false"><symbol id="a-phone" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="6.5" y="2.8" width="11" height="18.4" rx="2.6"/><path d="M10.5 17.6h3"/></g></symbol></svg>
<?php Tpl::partial('sprite'); ?>
<a class="skip" href="#adm-main">Skip to content</a>
<aside class="side" id="side">
  <a class="side__brand" href="/super-admin/">
    <span class="side__logo" aria-hidden="true">🌸</span>
    <span><b><?= e(plain($site['identity']['firstName'] ?? 'Site')) ?>’s</b><small>dashboard</small></span>
  </a>
  <nav class="side__nav" aria-label="Dashboard">
<?php foreach (Admin::NAV as $key => [$label, $ic]): ?>
    <a href="/super-admin/?p=<?= e($key) ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>><?= F::icon($ic) ?><span><?= e(Admin::navLabel($key, $site)) ?></span><?php if ($key === 'notes' && $unread > 0): ?><em class="pill"><?= $unread ?></em><?php endif; ?></a>
<?php endforeach; ?>
  </nav>
  <div class="side__foot">
    <a class="btn btn--soft btn--wide" href="/" target="_blank" rel="noopener"><?= F::icon('external') ?> View site</a>
    <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="logout"><button class="btn btn--ghost btn--wide" type="submit"><?= F::icon('logout') ?> Sign out</button></form>
  </div>
</aside>
<div class="shell">
  <header class="top">
    <button class="top__menu" type="button" aria-controls="side" aria-expanded="false" data-menu><?= Tpl::icon('menu') ?><span class="sr-only">Menu</span></button>
    <h1 class="top__title"><?= F::icon(Admin::NAV[$page][1]) ?> <?= e($title) ?></h1>
    <span class="top__user"><?= F::icon('user') ?> <?= e(($user['email'] ?? '') !== '' ? $user['email'] : $user['username']) ?></span>
  </header>
<?php if ($flash && ($flash['msg'] ?? '') !== ''): ?>
  <div class="flash flash--<?= e($flash['type']) ?>" role="status" data-flash><?= F::icon($flash['type'] === 'error' ? 'warn' : 'check') ?> <span><?= e($flash['msg']) ?></span><button type="button" aria-label="Dismiss" data-dismiss>×</button></div>
<?php endif; ?>
  <main class="main" id="adm-main">
<?php include __DIR__ . '/page-' . $page . '.php'; ?>
  </main>
</div>
</body>
</html>
