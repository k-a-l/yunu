<?php
defined('YD') || exit;
$p = (array) ($settings['protection'] ?? []);
$w = (array) ($p['watermark'] ?? []);
$ids = array_map(static fn ($r) => (int) $r['id'], Photos::all());
?>
<div class="grid2 grid2--wide">
  <form method="post" class="card stack">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="protection.save">
    <h2>Keep her photos hers</h2>
    <p class="alert alert--info"><?= F::icon('shield') ?> These make copying much harder for normal visitors. No website can stop a screenshot, so the watermark is the strongest signal of ownership.</p>
    <?= F::toggle('rightClick', 'Block right-click “Save image”', !empty($p['rightClick'])) ?>
    <?= F::toggle('drag', 'Block dragging photos out of the page', !empty($p['drag'])) ?>
    <?= F::toggle('longPress', 'Block long-press “Save to Photos” on phones', !empty($p['longPress'])) ?>
    <?= F::toggle('shield', 'Invisible shield over every photo', !empty($p['shield'])) ?>
    <?= F::toggle('keyboard', 'Block Ctrl/⌘ + S (save page)', !empty($p['keyboard'])) ?>
    <?= F::toggle('print', 'Hide photos when printing', !empty($p['print'])) ?>
    <?= F::text('message', 'Little message shown when someone tries', $p['message'] ?? '', ['maxlength' => 140]) ?>

    <h3>Watermark</h3>
    <?= F::toggle('wm_enabled', 'Add a soft name watermark to every photo', !empty($w['enabled']), 'Baked into the image files — the clean originals stay private on the server, so you can turn it off any time.') ?>
    <div class="grid3">
      <?= F::range('wm_opacity', 'Strength', (float) ($w['opacity'] ?? 0.4), 0.1, 1, 0.05) ?>
      <?= F::range('wm_scale', 'Size', (float) ($w['scale'] ?? 0.24), 0.1, 0.6, 0.02) ?>
      <?= F::select('wm_position', 'Position', ['br' => 'Bottom right', 'bl' => 'Bottom left', 'tr' => 'Top right', 'tl' => 'Top left', 'center' => 'Centre'], $w['position'] ?? 'br') ?>
    </div>
    <div class="savebar"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save protection</button></div>
  </form>

  <section class="card stack">
    <h2>Apply watermark changes</h2>
    <p class="muted">After switching the watermark on or off (or changing its look), rebuild every photo’s sizes from its clean original.</p>
    <button class="btn btn--soft" type="button" data-rebuild='<?= e(json_encode($ids)) ?>'<?= isset($_GET['rebuild']) ? ' data-autofocus' : '' ?>><?= F::icon('refresh') ?> Rebuild all photo sizes (<?= count($ids) ?>)</button>
    <progress max="<?= max(1, count($ids)) ?>" value="0" hidden data-rebuild-progress></progress>
    <output data-rebuild-out></output>
    <h3>Also built in</h3>
    <ul class="checklist">
      <li class="is-done"><?= F::icon('check') ?> Photos only load on this site (hotlink protection).</li>
      <li class="is-done"><?= F::icon('check') ?> Random file names and no folder listings.</li>
      <li class="is-done"><?= F::icon('check') ?> Location data (GPS) is removed from every upload.</li>
      <li class="is-done"><?= F::icon('check') ?> AI training crawlers are asked to stay away (SEO page).</li>
    </ul>
  </section>
</div>
