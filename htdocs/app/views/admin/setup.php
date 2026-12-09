<?php
/** First run: claim the site. Expects $error, $local. */
defined('YD') || exit;
$title = 'Welcome';
include __DIR__ . '/_head.php';
?>
<body class="auth">
<?php include __DIR__ . '/sprite.php'; ?>
  <main class="auth__card">
    <div class="auth__badge" aria-hidden="true">🌸</div>
    <h1>Let’s set up your dashboard</h1>
    <p class="auth__lead">This only happens once. Prove you own the site, then choose the username and password you’ll sign in with.</p>
<?php if ($error): ?>
    <p class="alert alert--error" role="alert"><?= F::icon('warn') ?> <?= e($error) ?></p>
<?php endif; ?>
    <form method="post" class="stack" autocomplete="off">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="setup">
<?php if (!$local): ?>
      <?= F::text('owner_key', 'Database password (owner check)', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'off', 'help' => 'The InfinityFree account password — the same one in your GitHub secret. It is only compared, never stored.']) ?>
<?php else: ?>
      <p class="alert alert--info"><?= F::icon('sparkle') ?> Local preview: no owner check needed on this computer.</p>
<?php endif; ?>
      <?= F::text('username', 'Choose a username', '', ['required' => true, 'autocomplete' => 'username', 'placeholder' => 'e.g. yuneesha', 'pattern' => '[A-Za-z0-9._\-]{3,40}']) ?>
      <?= F::text('password', 'Choose a password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'help' => 'At least 10 characters. A short sentence works great.']) ?>
      <?= F::text('confirm', 'Type it again', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
      <button class="btn btn--primary btn--wide" type="submit"><?= F::icon('sparkle') ?> Create my dashboard</button>
    </form>
  </main>
</body>
</html>
