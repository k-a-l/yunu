<?php
defined('YD') || exit;
$all = Photos::all();
$hidden = count(array_filter($all, static fn ($p) => (int) $p['visible'] === 0));
$uploaded = count(array_filter($all, static fn ($p) => $p['source'] === 'upload'));
$rule = Theme::scheduled((array) ($site['design'] ?? []));
$tplId = $rule !== null ? (string) $rule['template'] : (string) ($site['design']['template'] ?? 'blossom');
$tpl = Theme::TEMPLATES[$tplId] ?? Theme::TEMPLATES['blossom'];
$mode = $site['companion']['mode'] ?? 'offline';
$modeLabel = ['browser' => 'Free · no key', 'server' => 'Your API key', 'offline' => 'Built-in brain'][$mode] ?? $mode;
$recent = Db::all('SELECT action, detail, created_at FROM {audit} ORDER BY id DESC LIMIT 8');
$verified = (int) (Db::value('SELECT email_verified_at FROM {admins} WHERE id = ?', [(int) $user['id']]) ?? 0) > 0;
$checks = [
    ['done' => Mailer::configured() && $verified, 'text' => 'Set up email so “Forgot password?” works', 'link' => Mailer::configured() ? 'account' : 'email'],
    ['done' => $uploaded > 0, 'text' => 'Upload a new photo', 'link' => 'photos'],
    ['done' => (int) $user['totp_enabled'] === 1, 'text' => 'Turn on two-factor sign-in', 'link' => 'account'],
    ['done' => !empty($settings['securitytxt']['contact']), 'text' => 'Add a security contact (email) for security.txt', 'link' => 'seo'],
    ['done' => Http::isHttps(), 'text' => 'Serve the site over HTTPS (SSL in InfinityFree or Cloudflare)', 'link' => 'system'],
];
?>
<section class="card card--hello">
  <div>
    <h2>Hi <?= e(plain($site['identity']['firstName'] ?? '')) ?> 💕</h2>
    <p>Every word, photo, colour and mood on the site can be changed from here. Changes go live the moment you save.</p>
    <div class="row">
      <a class="btn btn--primary" href="?p=photos"><?= F::icon('upload') ?> Add photos</a>
      <a class="btn btn--soft" href="?p=design"><?= F::icon('palette') ?> Themes</a>
      <a class="btn btn--soft" href="?p=content"><?= F::icon('text') ?> Edit words</a>
      <a class="btn btn--ghost" href="/" target="_blank" rel="noopener"><?= F::icon('external') ?> View site</a>
    </div>
  </div>
  <div class="hello__mascot" aria-hidden="true" data-mascot="<?= e($site['companion']['avatar'] ?? 'mochi') ?>"></div>
</section>

<div class="tiles">
  <a class="tile tile--theme" href="?p=design">
    <?= Admin::themeThumb($site, $tplId, 'tile__thumb') ?>
    <span class="tile__k">Theme now</span><b><?= e($tpl['emoji'] . ' ' . $tpl['label']) ?></b><small><?= e($rule !== null ? 'scheduled' . (($rule['label'] ?? '') !== '' ? ' · ' . $rule['label'] : '') : $tpl['mood']) ?></small>
  </a>
  <a class="tile" href="?p=photos"><span class="tile__ic"><?= F::icon('image') ?></span><span class="tile__k">Photos</span><b><?= count($all) ?></b><small><?= $hidden ? $hidden . ' hidden' : 'all visible' ?></small></a>
  <a class="tile" href="?p=likes"><span class="tile__ic"><?= F::icon('heart') ?></span><span class="tile__k">Hearts</span><b><?= number_format(Likes::total()) ?></b><small><?= number_format(Likes::count('site')) ?> for the whole site</small></a>
  <a class="tile" href="?p=notes"><span class="tile__ic"><?= F::icon('mail') ?></span><span class="tile__k">Notes</span><b><?= $unread ?></b><small>unread</small></a>
  <a class="tile" href="?p=companion"><span class="tile__ic"><?= F::icon('talk') ?></span><span class="tile__k"><?= e(Companion::name($site['companion'] ?? [])) ?></span><b><?= !empty($site['companion']['enabled']) ? 'On' : 'Off' ?></b><small><?= e($modeLabel) ?></small></a>
</div>

<div class="grid2">
  <section class="card">
    <h2>Make it yours</h2>
    <ul class="checklist">
<?php foreach ($checks as $c): ?>
      <li class="<?= $c['done'] ? 'is-done' : '' ?>"><?= F::icon($c['done'] ? 'check' : 'sparkle') ?> <a href="?p=<?= e($c['link']) ?>"><?= e($c['text']) ?></a></li>
<?php endforeach; ?>
    </ul>
  </section>
  <section class="card">
    <h2>Recent activity</h2>
<?php if (!$recent): ?>
    <p class="muted">Nothing yet.</p>
<?php else: ?>
    <ul class="activity">
<?php foreach ($recent as $r): ?>
      <li><b><?= e($r['action']) ?></b> <span><?= e($r['detail']) ?></span> <time><?= e(time_ago((int) $r['created_at'])) ?></time></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </section>
</div>
