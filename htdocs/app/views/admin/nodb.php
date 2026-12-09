<?php
/** Shown when MySQL is not configured or unreachable. Expects $error. */
defined('YD') || exit;
$title = 'Connect the database';
$configured = Db::configured();
include __DIR__ . '/_head.php';
?>
<body class="auth">
<?php include __DIR__ . '/sprite.php'; ?>
  <main class="auth__card auth__card--wide">
    <div class="auth__badge" aria-hidden="true">🧁</div>
    <h1>Almost there — connect the database</h1>
    <p class="auth__lead">The public site is already online (it uses built-in content until the database is ready). The dashboard needs MySQL.</p>
    <ol class="steps">
      <li><b>Create the database.</b> InfinityFree control panel → <i>MySQL Databases</i> → create <code><?= e((string) config('db.name')) ?></code> (type <code><?= e(preg_replace('/^[^_]+_[^_]+_/', '', (string) config('db.name'))) ?></code> in the name box).</li>
      <li><b>Add the password to GitHub.</b> Repository → Settings → Secrets and variables → Actions → secret <code>FTP_PASSWORD</code> (InfinityFree uses the same password for FTP and MySQL).</li>
      <li><b>Deploy.</b> Push to <code>main</code> or run the “Deploy to InfinityFree” workflow — it writes the password into <code>app/config.local.php</code> on the server.</li>
      <li>Reload this page and create your admin account.</li>
    </ol>
<?php if ($configured && $error): ?>
    <p class="alert alert--error"><?= F::icon('warn') ?> The server answered: <?= e(mb_substr(preg_replace('/\s+/', ' ', (string) $error), 0, 220)) ?></p>
<?php endif; ?>
    <p class="auth__foot">Host <code><?= e((string) config('db.host')) ?></code> · user <code><?= e((string) config('db.user')) ?></code></p>
  </main>
</body>
</html>
