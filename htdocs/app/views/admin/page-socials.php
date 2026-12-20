<?php
defined('YD') || exit;
$rows = Socials::all();
$platforms = Socials::PLATFORMS;
$form = static function (array $r, bool $new = false) use ($platforms): string {
    F::$scope = $new ? 'new' : 's' . (int) $r['id'];
    ob_start(); ?>
    <form method="post" class="soc-form">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="social.save">
      <input type="hidden" name="id" value="<?= (int) ($r['id'] ?? 0) ?>">
      <div class="grid3">
        <?= F::select('platform', 'Platform', $platforms, $r['platform'] ?? 'instagram') ?>
        <?= F::text('label', 'Label', $r['label'] ?? '', ['placeholder' => 'Instagram']) ?>
        <?= F::text('handle', 'Handle', $r['handle'] ?? '', ['placeholder' => '@name']) ?>
      </div>
      <?= F::text('url', 'Full link', $r['url'] ?? '', ['type' => 'text', 'required' => true, 'placeholder' => 'https://www.instagram.com/…  or an email address']) ?>
      <?= F::text('line', 'Little line under it', $r['line'] ?? '', ['placeholder' => 'Moments, as they happen']) ?>
      <div class="row">
        <?= F::toggle('featured', 'Favourite (highlighted)', !empty($r['featured'])) ?>
        <?= F::toggle('visible', 'Show on the site', $new || !empty($r['visible'])) ?>
      </div>
      <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon($new ? 'plus' : 'check') ?> <?= $new ? 'Add link' : 'Save' ?></button></div>
    </form>
<?php F::$scope = '';
    return (string) ob_get_clean();
};
?>
<p class="lead">Every link opens in a new tab and gets its own scannable QR code on the site. They also show in the <b>Contact</b> panel that opens from the menu of every theme.</p>
<form method="post" class="card stack">
  <?= Auth::csrfField() ?>
  <input type="hidden" name="action" value="contact.save">
  <h2><?= F::icon('mail') ?> Contact panel</h2>
  <p class="muted">Visitors open it from “Contact” in the menu. It lists the links below, “Leave a note” and — if you add one — an email address.</p>
  <?= F::text('email', 'Email to show (optional)', (string) ($settings['contact']['email'] ?? ''), ['type' => 'email', 'maxlength' => 190, 'autocomplete' => 'off', 'placeholder' => 'Leave empty to show no email', 'help' => 'Anyone can see this address on the site.']) ?>
  <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save</button></div>
</form>
<?php foreach ($rows as $i => $r): ?>
<section class="card soc-card">
  <div class="card__head">
    <h2><?= Tpl::icon(Socials::platform($r['platform'])) ?> <?= e($r['label']) ?> <small><?= e($r['handle']) ?></small><?= (int) $r['visible'] ? '' : ' <em class="pill pill--muted">hidden</em>' ?></h2>
    <div class="row">
      <div class="qr-mini" data-qr="<?= e($r['url']) ?>" aria-hidden="true"></div>
      <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="social.move"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="dir" value="up"><button class="btn btn--ghost btn--icon" type="submit" aria-label="Move up"<?= $i === 0 ? ' disabled' : '' ?>><?= F::icon('up') ?></button></form>
      <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="social.move"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="dir" value="down"><button class="btn btn--ghost btn--icon" type="submit" aria-label="Move down"<?= $i === count($rows) - 1 ? ' disabled' : '' ?>><?= F::icon('down') ?></button></form>
      <form method="post" data-confirm="Remove this link?"><?= Auth::csrfField() ?><input type="hidden" name="action" value="social.delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn--danger btn--icon" type="submit" aria-label="Remove"><?= F::icon('trash') ?></button></form>
    </div>
  </div>
  <?= $form($r) ?>
</section>
<?php endforeach; ?>
<section class="card card--add">
  <h2><?= F::icon('plus') ?> Add a link</h2>
  <?= $form([], true) ?>
</section>
