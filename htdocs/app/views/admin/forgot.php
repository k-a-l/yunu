<?php
/** Ask for a password-reset link. Expects $error, $sent, $mailReady. */
defined('YD') || exit;
$title = 'Forgot password';
include __DIR__ . '/_head.php';
?>
<body class="auth">
<?php include __DIR__ . '/sprite.php'; ?>
  <main class="auth__card">
    <div class="auth__badge" aria-hidden="true">💌</div>
    <h1>Forgot your password?</h1>
<?php if ($sent): ?>
    <p class="auth__lead">If that email belongs to this dashboard, a reset link is on its way. It works once, for 30 minutes — check spam too.</p>
    <p class="auth__foot"><a href="/super-admin/">Back to sign in</a></p>
<?php else: ?>
    <p class="auth__lead">Type the email you sign in with and we’ll send you a link to choose a new password.</p>
<?php if (!$mailReady): ?>
    <p class="alert alert--info"><?= F::icon('warn') ?> This site can’t send email yet, so a reset link can’t be delivered. Whoever manages the site can set it up under Dashboard → Email, or follow “Locked out?” in the README.</p>
<?php endif; ?>
<?php if ($error): ?>
    <p class="alert alert--error" role="alert"><?= F::icon('warn') ?> <?= e($error) ?></p>
<?php endif; ?>
    <form method="post" action="/super-admin/?p=forgot" class="stack">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="forgot">
      <?= F::text('email', 'Email', '', ['type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
      <button class="btn btn--primary btn--wide" type="submit"><?= F::icon('mail') ?> Send me a reset link</button>
    </form>
    <p class="auth__foot"><a href="/super-admin/">Back to sign in</a></p>
<?php endif; ?>
  </main>
</body>
</html>
