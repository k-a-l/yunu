<?php
defined('YD') || exit;
$admin = Db::one('SELECT * FROM {admins} WHERE id = ?', [(int) $user['id']]);
$totpOn = (int) $admin['totp_enabled'] === 1;
$setup = isset($_GET['totp']) && !empty($_SESSION['totp_pending']) && !$totpOn;
$log = Db::all('SELECT action, detail, created_at FROM {audit} ORDER BY id DESC LIMIT 25');
$issuer = plain($site['identity']['firstName'] ?? 'Site') . ' admin';
?>
<div class="grid2 grid2--wide">
  <div class="stack">
    <form method="post" class="card stack" autocomplete="off">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="account.password">
      <h2><?= F::icon('lock') ?> Change password</h2>
      <?= F::text('current', 'Current password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <?= F::text('new', 'New password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'help' => 'At least 10 characters.']) ?>
      <?= F::text('confirm', 'New password again', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
      <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Change password</button></div>
    </form>

    <section class="card stack">
      <h2><?= F::icon('shield') ?> Two-factor sign-in <?= $totpOn ? '<em class="pill">on</em>' : '<em class="pill pill--muted">off</em>' ?></h2>
<?php if ($totpOn): ?>
      <p class="muted">Signing in needs your password and a code from your authenticator app.</p>
      <form method="post" class="stack" autocomplete="off">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="totp.disable">
        <div class="grid2">
          <?= F::text('password', 'Password', '', ['type' => 'password', 'required' => true]) ?>
          <?= F::text('code', 'Current code', '', ['required' => true, 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code']) ?>
        </div>
        <div class="row"><button class="btn btn--danger" type="submit">Turn off two-factor</button></div>
      </form>
<?php elseif ($setup): $secret = (string) $_SESSION['totp_pending']; ?>
      <ol class="steps">
        <li>Open Google Authenticator, Microsoft Authenticator, Authy or 1Password.</li>
        <li>Scan this code (or type the key below).</li>
      </ol>
      <div class="totp">
        <div class="totp__qr" data-qr="<?= e(Totp::uri($secret, (string) $admin['username'], $issuer)) ?>"></div>
        <code class="totp__key"><?= e(trim(chunk_split($secret, 4, ' '))) ?></code>
      </div>
      <form method="post" class="stack" autocomplete="off">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="totp.enable">
        <?= F::text('code', 'Type the 6-digit code it shows', '', ['required' => true, 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code']) ?>
        <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Turn on</button></div>
      </form>
<?php else: ?>
      <p class="muted">Adds a 6-digit code from your phone to every sign-in — the best protection for a public dashboard.</p>
      <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="totp.begin"><button class="btn btn--primary" type="submit"><?= F::icon('shield') ?> Set up two-factor</button></form>
<?php endif; ?>
    </section>

    <section class="card stack">
      <h2>Devices</h2>
      <p class="muted">Signed in somewhere you shouldn’t be? This signs out every other browser.</p>
      <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="account.logoutall"><button class="btn btn--soft" type="submit"><?= F::icon('logout') ?> Sign out everywhere else</button></form>
    </section>
  </div>

  <section class="card">
    <h2>Activity log</h2>
    <ul class="activity">
<?php foreach ($log as $r): ?>
      <li><b><?= e($r['action']) ?></b> <span><?= e($r['detail']) ?></span> <time><?= e(date('j M, H:i', (int) $r['created_at'])) ?></time></li>
<?php endforeach; ?>
    </ul>
  </section>
</div>
