<?php
/** Sign in (+ authenticator code step). Expects $error, $twoFactor, $flash. */
defined('YD') || exit;
$title = 'Sign in';
include __DIR__ . '/_head.php';
?>
<body class="auth">
<?php include __DIR__ . '/sprite.php'; ?>
  <main class="auth__card">
    <div class="auth__badge" aria-hidden="true"><?= $twoFactor ? '🔐' : '💗' ?></div>
    <h1><?= $twoFactor ? 'One more step' : 'Welcome back' ?></h1>
    <p class="auth__lead"><?= $twoFactor ? 'Open your authenticator app and type the 6-digit code.' : 'Sign in to edit the site.' ?></p>
<?php if ($error): ?>
    <p class="alert alert--error" role="alert"><?= F::icon('warn') ?> <?= e($error) ?></p>
<?php elseif (!empty($flash['msg'])): ?>
    <p class="alert alert--<?= ($flash['type'] ?? '') === 'error' ? 'error' : 'info' ?>" role="status"><?= F::icon(($flash['type'] ?? '') === 'error' ? 'warn' : 'check') ?> <?= e($flash['msg']) ?></p>
<?php endif; ?>
    <form method="post" class="stack">
      <?= Auth::csrfField() ?>
<?php if ($twoFactor): ?>
      <input type="hidden" name="action" value="login.2fa">
      <?= F::text('code', 'Authenticator code', '', ['required' => true, 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'pattern' => '[0-9 ]{6,7}', 'placeholder' => '123 456']) ?>
      <button class="btn btn--primary btn--wide" type="submit"><?= F::icon('lock') ?> Verify</button>
<?php else: ?>
      <input type="hidden" name="action" value="login">
      <?= F::text('email', 'Email', '', ['required' => true, 'inputmode' => 'email', 'autocomplete' => 'username', 'autocapitalize' => 'off', 'spellcheck' => 'false']) ?>
      <?= F::text('password', 'Password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <button class="btn btn--primary btn--wide" type="submit"><?= F::icon('lock') ?> Sign in</button>
<?php endif; ?>
    </form>
    <p class="auth__foot"><?php if (!$twoFactor): ?><a href="/super-admin/?p=forgot">Forgot your password?</a> · <?php endif; ?><a href="/">Back to the site</a></p>
  </main>
</body>
</html>
