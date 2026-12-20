<?php
/** Dashboard shell. Expects $page, $user, $flash, $site, $settings, $unread. */
defined('YD') || exit;
$title = Admin::navLabel($page, $site);
// "Back" goes to the previous dashboard page (admin.js); without one, one level up.
$backTo = $page === 'dashboard' ? '' : (array_diff_key($_GET, ['p' => 1]) !== [] ? '/super-admin/?p=' . $page : '/super-admin/');
include __DIR__ . '/_head.php';
?>
<body class="adm" data-page="<?= e($page) ?>" data-csrf="<?= e(Auth::csrf()) ?>">
<?php include __DIR__ . '/sprite.php'; ?>
<svg class="sprite-extra" aria-hidden="true" focusable="false"><symbol id="a-phone" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="6.5" y="2.8" width="11" height="18.4" rx="2.6"/><path d="M10.5 17.6h3"/></g></symbol><symbol id="a-heart" viewBox="0 0 24 24"><path d="M12 20.3s-7.6-4.6-9.3-9.2C1.6 8 3.6 4.6 7 4.6c2 0 3.6 1.1 5 3 1.4-1.9 3-3 5-3 3.4 0 5.4 3.4 4.3 6.5-1.7 4.6-9.3 9.2-9.3 9.2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></symbol><symbol id="a-bag" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="M5.2 8.2h13.6l-1.1 12H6.3Z"/><path d="M9 10.5V7a3 3 0 0 1 6 0v3.5"/></g></symbol><symbol id="a-link2" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/></g></symbol><symbol id="a-back" viewBox="0 0 24 24"><path d="M19 12H5.5M11 18.5 4.5 12 11 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol><symbol id="a-plus-square" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 8v8M8 12h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol></svg>
<?php Tpl::partial('sprite'); ?>
<a class="skip" href="#adm-main">Skip to content</a>
<div class="progress" aria-hidden="true"></div>
<aside class="side" id="side">
  <a class="side__brand" href="/super-admin/">
    <span class="side__logo" aria-hidden="true">🌸</span>
    <span><b><?= e(plain($site['identity']['firstName'] ?? 'Site')) ?>’s</b><small>dashboard</small></span>
  </a>
  <nav class="side__nav" aria-label="Dashboard">
<?php foreach (Admin::NAV_GROUPS as $group => $keys): ?>
<?php if ($group !== ''): ?>
    <p class="side__group"><?= e($group) ?></p>
<?php endif; ?>
<?php foreach ($keys as $key): ?>
    <a href="/super-admin/?p=<?= e($key) ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>><?= F::icon(Admin::NAV[$key][1]) ?><span><?= e(Admin::navLabel($key, $site)) ?></span><?php if ($key === 'notes' && $unread > 0): ?><em class="pill"><?= $unread ?></em><?php endif; ?></a>
<?php endforeach; ?>
<?php endforeach; ?>
  </nav>
  <div class="side__foot">
    <a class="btn btn--soft btn--wide" href="/" target="_blank" rel="noopener"><?= F::icon('external') ?> View site</a>
    <form method="post" data-full><?= Auth::csrfField() ?><input type="hidden" name="action" value="logout"><button class="btn btn--ghost btn--wide" type="submit"><?= F::icon('logout') ?> Sign out</button></form>
  </div>
</aside>
<div class="shell">
  <header class="top">
    <button class="top__menu" type="button" aria-controls="side" aria-expanded="false" data-menu><?= Tpl::icon('menu') ?><span class="sr-only">Menu</span></button>
    <div class="top__lead" data-top-lead>
<?php if ($backTo !== ''): ?>
      <a class="top__back" href="<?= e($backTo) ?>" data-back title="Back"><?= F::icon('back') ?><span>Back</span></a>
<?php endif; ?>
      <h1 class="top__title"><?= F::icon(Admin::NAV[$page][1]) ?> <?= e($title) ?></h1>
    </div>
    <button class="top__install" type="button" title="Install the dashboard as an app" data-app-install hidden><?= F::icon('phone') ?><span>Install app</span></button>
    <span class="top__user"><?= F::icon('user') ?> <?= e(($user['email'] ?? '') !== '' ? $user['email'] : $user['username']) ?></span>
  </header>
<?php if ($flash && ($flash['msg'] ?? '') !== ''): ?>
  <div class="flash flash--<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>" data-flash><?= F::icon($flash['type'] === 'error' ? 'warn' : 'check') ?> <span class="flash__msg"><?= e($flash['msg']) ?></span>
<?php if (($flash['undo'] ?? '') !== ''): ?>
    <form method="post" class="flash__undo"><?= Auth::csrfField() ?><input type="hidden" name="action" value="<?= e($flash['undo']) ?>"><?php if (isset($_GET['edit']) && Theme::exists((string) $_GET['edit'])): ?><input type="hidden" name="edit" value="<?= e((string) $_GET['edit']) ?>"><?php endif; ?><button class="btn btn--sm" type="submit">Undo</button></form>
<?php endif; ?>
    <button class="flash__x" type="button" aria-label="Dismiss" data-dismiss>×</button></div>
<?php endif; ?>
  <main class="main" id="adm-main">
<?php include __DIR__ . '/page-' . $page . '.php'; ?>
  </main>
</div>
<dialog class="howto" data-app-howto aria-labelledby="howto-title">
  <form method="dialog"><button class="howto__x" type="submit" aria-label="Close"><?= Tpl::icon('close') ?></button></form>
  <h2 id="howto-title">Install the dashboard as an app</h2>
  <ol class="howto__steps" data-howto="ios" hidden>
    <li>Tap <b>Share</b> <?= Tpl::icon('share') ?> in Safari’s toolbar.</li>
    <li>Choose <b>Add to Home Screen</b> <?= F::icon('plus-square') ?>.</li>
    <li>Tap <b>Add</b> — the pink <b>Dashboard</b> icon appears on your home screen.</li>
  </ol>
  <ol class="howto__steps" data-howto="mac" hidden>
    <li>In Safari’s menu bar, choose <b>File</b>.</li>
    <li>Pick <b>Add to Dock…</b></li>
    <li>Click <b>Add</b> — the dashboard opens from your Dock.</li>
  </ol>
  <p class="muted">Sign in once inside the app. Like in the browser, you stay signed in for up to 12 hours (2 hours without activity).</p>
</dialog>
</body>
</html>
