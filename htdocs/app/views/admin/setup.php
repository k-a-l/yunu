<?php
/** First run: create the dashboard account. Expects $error, $locked, $open. */
defined('YD') || exit;
$title = 'Welcome';
include __DIR__ . '/_head.php';
?>
<body class="auth">
<?php include __DIR__ . '/sprite.php'; ?>
  <main class="auth__card<?= $locked ? ' auth__card--wide' : '' ?>">
    <div class="auth__badge" aria-hidden="true">🌸</div>
    <h1>Let’s set up your dashboard</h1>
<?php if ($locked): ?>
    <p class="auth__lead">One small step first: tell the site which email owns it, so nobody else can create the account.</p>
    <ol class="steps">
      <li><b>Add the owner email to GitHub.</b> Repository → Settings → Secrets and variables → Actions → <i>Secrets</i> → New secret <code>ADMIN_EMAIL</code> with the email you’ll sign in with.</li>
      <li><b>Deploy.</b> Actions → “Deploy to InfinityFree” → <i>Run workflow</i> (or push to <code>main</code>).</li>
      <li>Reload this page and create your account with that email.</li>
    </ol>
<?php else: ?>
    <p class="auth__lead">This only happens once. Sign up with the owner email and choose a password — that’s how you’ll sign in from now on.</p>
<?php if ($error): ?>
    <p class="alert alert--error" role="alert"><?= F::icon('warn') ?> <?= e($error) ?></p>
<?php endif; ?>
<?php if ($open): ?>
    <p class="alert alert--info"><?= F::icon('sparkle') ?> Local preview: any email works on this computer.</p>
<?php endif; ?>
    <form method="post" class="stack">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="setup">
      <?= F::text('email', 'Your email', '', ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'placeholder' => 'you@example.com', 'help' => 'The owner email for this site. Password-reset links are sent here.']) ?>
      <?= F::text('password', 'Choose a password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'help' => 'At least 10 characters. A short sentence works great.']) ?>
      <?= F::text('confirm', 'Type it again', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
      <button class="btn btn--primary btn--wide" type="submit"><?= F::icon('sparkle') ?> Create my dashboard</button>
    </form>
<?php endif; ?>
  </main>
</body>
</html>
