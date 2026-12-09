<?php
defined('YD') || exit;
$admin = Db::one('SELECT * FROM {admins} WHERE id = ?', [(int) $user['id']]);
$totpOn = (int) $admin['totp_enabled'] === 1;
$setup = isset($_GET['totp']) && !empty($_SESSION['totp_pending']) && !$totpOn;
$log = Db::all('SELECT action, detail, created_at FROM {audit} ORDER BY id DESC LIMIT 25');
$issuer = plain($site['identity']['firstName'] ?? 'Site') . ' admin';
$email = (string) ($admin['email'] ?? '');
$verified = (int) ($admin['email_verified_at'] ?? 0) > 0;
$mailReady = Mailer::configured();
?>
<div class="grid2 grid2--wide">
  <div class="stack">
    <section class="card stack">
      <h2><?= F::icon('mail') ?> Email <?= $email === '' ? '' : ($verified ? '<em class="pill pill--muted">confirmed</em>' : '<em class="pill">not confirmed</em>') ?></h2>
      <p class="muted">You sign in with <b><?= e($email !== '' ? $email : (string) $admin['username']) ?></b>. If you ever forget your password, the reset link is sent here.</p>
<?php if (!$mailReady): ?>
      <p class="alert alert--info"><?= F::icon('warn') ?> This site can’t send email yet, so “Forgot password?” can’t help you. <a href="?p=email">Set up email sending</a> — it takes two minutes with Gmail.</p>
<?php elseif ($email !== '' && !$verified): ?>
      <form method="post" class="row"><?= Auth::csrfField() ?><input type="hidden" name="action" value="account.verify"><button class="btn btn--soft" type="submit"><?= F::icon('send') ?> Send me a confirmation link</button></form>
<?php endif; ?>
      <form method="post" class="stack" autocomplete="off">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="account.email">
        <?php F::$scope = 'em'; ?>
        <div class="grid2">
          <?= F::text('email', 'New email', '', ['type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
          <?= F::text('current', 'Current password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
        </div>
        <?php F::$scope = ''; ?>
        <div class="row"><button class="btn btn--ghost" type="submit"><?= F::icon('edit') ?> Change email</button></div>
        <p class="fld__help"><?= $mailReady ? 'We’ll send a link to the new address; it takes over once you open it.' : 'Changes right away (no confirmation until email sending is set up).' ?></p>
      </form>
    </section>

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
        <div class="totp__qr" data-qr="<?= e(Totp::uri($secret, $email !== '' ? $email : (string) $admin['username'], $issuer)) ?>"></div>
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
