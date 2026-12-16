<?php
defined('YD') || exit;
$m = Mailer::settings();
$ready = Mailer::configured();
$hasPassword = $m['password'] !== '';
?>
<div class="grid2 grid2--wide">
  <form method="post" class="card stack" autocomplete="off" data-mail-form>
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="email.save">
    <h2><?= F::icon('send') ?> Sending email <?= $ready ? '<em class="pill pill--muted">ready</em>' : '<em class="pill">not set up</em>' ?></h2>
    <p class="muted">The site uses this for password-reset links, email confirmations, test messages and your replies to visitor notes (Notes inbox). InfinityFree blocks normal PHP mail, so it signs in to an email account of yours — like an email app would.</p>

    <div class="presets" role="group" aria-label="Quick setup">
<?php foreach (Mailer::PRESETS as $id => $preset): ?>
      <button class="btn btn--soft btn--sm" type="button" data-mail-preset="<?= e($preset['host']) ?>"><?= e($preset['label']) ?></button>
<?php endforeach; ?>
    </div>

    <?= F::text('host', 'SMTP server', $m['host'], ['placeholder' => 'smtp.gmail.com', 'autocomplete' => 'off']) ?>
    <div class="grid2">
      <?= F::text('port', 'Port', (string) $m['port'], ['type' => 'number', 'min' => 1, 'max' => 65535, 'help' => 'InfinityFree allows 587 only.']) ?>
      <?= F::select('secure', 'Security', ['tls' => 'STARTTLS (587)', 'ssl' => 'SSL (465)'], $m['secure']) ?>
    </div>
    <div class="grid2">
      <?= F::text('username', 'Sign-in (usually your email)', $m['username'], ['autocomplete' => 'off', 'placeholder' => 'you@gmail.com']) ?>
      <?= F::text('password', $hasPassword ? 'Password (saved — leave empty to keep it)' : 'Password or App Password', '', ['type' => 'password', 'autocomplete' => 'new-password', 'help' => 'Stored encrypted. For Gmail, use an App Password — not your normal password.']) ?>
    </div>
    <div class="grid2">
      <?= F::text('fromEmail', 'Send as (optional)', $m['fromEmail'], ['type' => 'email', 'placeholder' => 'same as the sign-in', 'help' => 'Gmail only sends as your own address.']) ?>
      <?= F::text('fromName', 'Sender name (optional)', $m['fromName'], ['maxlength' => 80, 'placeholder' => plain($site['identity']['displayName'] ?? '')]) ?>
    </div>
<?php if ($hasPassword): ?>
    <?= F::toggle('clearPassword', 'Forget the saved password', false) ?>
<?php endif; ?>
    <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save</button></div>
  </form>

  <div class="stack">
    <form method="post" class="card stack">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="email.test">
      <h2>Send a test</h2>
      <p class="muted">Save first, then send yourself a test. If it arrives, “Forgot password?” works too.</p>
      <?php F::$scope = 'test'; ?>
      <?= F::text('to', 'Send to', (string) ($user['email'] ?? ''), ['type' => 'email', 'autocomplete' => 'email']) ?>
      <?php F::$scope = ''; ?>
      <div class="row"><button class="btn btn--soft" type="submit"<?= $ready ? '' : ' disabled' ?>><?= F::icon('send') ?> Send test email</button></div>
    </form>

    <section class="card stack">
      <h2>Gmail in two minutes</h2>
      <ol class="steps">
        <li>Turn on <b>2-Step Verification</b> for the Google account (myaccount.google.com → Security).</li>
        <li>Open <b>App passwords</b> (search for it in your Google Account), create one called “Website” and copy the 16 letters.</li>
        <li>Here: press <b>Gmail</b>, type your Gmail address as the sign-in, paste the App Password, Save — then send a test.</li>
      </ol>
      <p class="fld__help">Any provider with SMTP on port 587 works the same way (Brevo’s free plan, Outlook, Zoho). Keep the App Password private; you can revoke it from Google at any time.</p>
    </section>
  </div>
</div>
