<?php
/** Choose a new password from an emailed link. Expects $valid, $token, $error. */
defined('YD') || exit;
$title = 'New password';
include __DIR__ . '/_head.php';
?>
<body class="auth">
<?php include __DIR__ . '/sprite.php'; ?>
  <main class="auth__card">
    <div class="auth__badge" aria-hidden="true"><?= $valid ? '🔑' : '⏳' ?></div>
<?php if (!$valid): ?>
    <h1>That link has expired</h1>
    <p class="auth__lead">Reset links work once, for 30 minutes. Ask for a fresh one and use the newest email.</p>
    <p class="auth__foot"><a href="/super-admin/?p=forgot">Send a new link</a> · <a href="/super-admin/">Sign in</a></p>
<?php else: ?>
    <h1>Choose a new password</h1>
    <p class="auth__lead">After this, every device that was signed in is signed out.</p>
<?php if ($error): ?>
    <p class="alert alert--error" role="alert"><?= F::icon('warn') ?> <?= e($error) ?></p>
<?php endif; ?>
    <form method="post" action="/super-admin/?p=reset" class="stack">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="reset">
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <?= F::text('password', 'New password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'help' => 'At least 10 characters.']) ?>
      <?= F::text('confirm', 'Type it again', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
      <button class="btn btn--primary btn--wide" type="submit"><?= F::icon('check') ?> Save new password</button>
    </form>
<?php endif; ?>
  </main>
</body>
</html>
