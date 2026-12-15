<?php
/** Shown when MySQL is not configured or unreachable. Expects $error. */
defined('YD') || exit;
$title = 'Connect the database';
$missing = Db::missing();
$host = trim((string) config('db.host'));
$dbName = (string) config('db.name');
$shortName = (string) preg_replace('/^[^_]+_[^_]+_/', '', $dbName); // if0_12345678_yunudb → yunudb
$status = static fn (string $what): string => in_array($what, $missing, true)
    ? ' <span class="pill">needed</span>'
    : ' <span class="pill pill--muted">set</span>';

// Turn the usual MySQL answers into the step that fixes them.
$hint = '';
if ($missing === [] && $error) {
    $answer = (string) $error;
    if (preg_match('/\[(1044|1049)\]/', $answer)) {
        $hint = 'The database doesn’t exist yet (or has another name) — do step 1, then reload.';
    } elseif (str_contains($answer, '[1045]')) {
        $hint = 'MySQL refused the password — check the FTP_PASSWORD secret (or DB_PASSWORD) and deploy again.';
    } elseif (preg_match('/\[(2002|2005|2006)\]|getaddrinfo|timed out/i', $answer)) {
        $hint = 'The MySQL hostname doesn’t answer — copy it again from MySQL Databases into DB_HOST and deploy again.';
    }
}
$noApp = true; // no database: don't touch the settings for the app tags
include __DIR__ . '/_head.php';
?>
<body class="auth">
<?php include __DIR__ . '/sprite.php'; ?>
  <main class="auth__card auth__card--wide">
    <div class="auth__badge" aria-hidden="true">🧁</div>
    <h1>Almost there — connect the database</h1>
    <p class="auth__lead">The public site is already online (it uses built-in content until the database is ready). The dashboard needs MySQL.</p>
    <ol class="steps">
      <li><b>Create the database.</b> InfinityFree control panel → <i>MySQL Databases</i> → create <code><?= e($shortName) ?></code>. Its full name becomes <code><?= e($dbName) ?></code>.</li>
      <li><b>Copy the MySQL hostname to GitHub.</b> The same page shows it, like <code>sql123.infinityfree.com</code>. Repository → Settings → Secrets and variables → Actions → <i>Variables</i> → <code>DB_HOST</code>.<?= $status('host') ?></li>
      <li><b>Password.</b> Secret <code>FTP_PASSWORD</code> — InfinityFree uses the same password for FTP and MySQL.<?= $status('password') ?></li>
      <li><b>Deploy.</b> GitHub → <i>Actions</i> → “Deploy to InfinityFree” → <i>Run workflow</i> (or push to <code>main</code>). It writes these settings into <code>app/config.local.php</code> on the server.</li>
      <li>Reload this page and create your admin account.</li>
    </ol>
<?php if ($missing === [] && $error): ?>
    <p class="alert alert--error"><?= F::icon('warn') ?> <?= $hint !== '' ? e($hint) . ' ' : '' ?>The server answered: <?= e(mb_substr(preg_replace('/\s+/', ' ', (string) $error), 0, 220)) ?></p>
<?php endif; ?>
    <p class="auth__foot">Host <code><?= $host !== '' ? e($host) : 'not set yet' ?></code> · database <code><?= e($dbName) ?></code> · user <code><?= e((string) config('db.user')) ?></code></p>
  </main>
</body>
</html>
