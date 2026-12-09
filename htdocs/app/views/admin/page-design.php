<?php
defined('YD') || exit;
$design = (array) ($settings['design'] ?? []);
$default = (string) ($design['template'] ?? 'blossom');
$edit = Theme::exists((string) ($_GET['edit'] ?? '')) ? (string) $_GET['edit'] : $default;
$look = Theme::look($site, $edit, is_array($_SESSION['design_draft'][$edit] ?? null) ? $_SESSION['design_draft'][$edit] : null);
$colorNames = ['bg' => 'Background', 'surface' => 'Cards', 'ink' => 'Text', 'muted' => 'Soft text', 'accent' => 'Accent', 'accent2' => 'Accent 2'];
?>
<form method="post" class="design" data-design data-edit="<?= e($edit) ?>">
  <?= Auth::csrfField() ?>
  <input type="hidden" name="action" value="design.save">
  <input type="hidden" name="edit" value="<?= e($edit) ?>">

  <div class="design__controls stack">
    <section class="card">
      <h2>Default mood</h2>
      <p class="muted">The mood visitors see first. Each mood shows the same content in its own way.</p>
      <div class="moods">
<?php foreach (Theme::catalogue() as $m): ?>
        <label class="mood<?= $m['id'] === $default ? ' is-on' : '' ?>">
          <input type="radio" name="template" value="<?= e($m['id']) ?>"<?= $m['id'] === $default ? ' checked' : '' ?>>
          <span class="mood__sw" aria-hidden="true"><?php foreach ($m['swatch'] as $sw): ?><i style="background:<?= e($sw) ?>"></i><?php endforeach; ?></span>
          <b><?= e($m['emoji'] . ' ' . $m['label']) ?></b><small><?= e($m['mood']) ?></small>
          <span class="mood__desc"><?= e($m['desc']) ?></span>
        </label>
<?php endforeach; ?>
      </div>
      <div class="grid2">
        <?= F::toggle('moodSwitcher', 'Let visitors switch moods', !empty($design['moodSwitcher']), 'Shows a little palette button in the corner.') ?>
        <?= F::select('motion', 'Animations', ['full' => 'Full & playful', 'calm' => 'Calm (fewer effects)', 'off' => 'Off'], $look['motion']) ?>
      </div>
    </section>

    <section class="card">
      <h2>Customise a mood</h2>
      <nav class="tabs" aria-label="Mood to customise">
<?php foreach (Theme::TEMPLATES as $id => $t): ?>
        <a href="?p=design&amp;edit=<?= e($id) ?>"<?= $id === $edit ? ' aria-current="page"' : '' ?>><?= e($t['emoji'] . ' ' . $t['label']) ?></a>
<?php endforeach; ?>
      </nav>

      <h3>Colour palette</h3>
      <div class="palettes" role="radiogroup" aria-label="Palette presets">
<?php foreach (Theme::PALETTES as $pid => $p): ?>
        <label class="pal"><input type="radio" name="paletteId" value="<?= e($pid) ?>"<?= $pid === $look['paletteId'] ? ' checked' : '' ?> data-palette='<?= e(json_encode(array_diff_key($p, ['label' => 1]))) ?>'>
          <span class="pal__sw" aria-hidden="true"><i style="background:<?= e($p['bg']) ?>"></i><i style="background:<?= e($p['accent']) ?>"></i><i style="background:<?= e($p['accent2']) ?>"></i><i style="background:<?= e($p['ink']) ?>"></i></span>
          <small><?= e($p['label']) ?></small></label>
<?php endforeach; ?>
      </div>
      <div class="colors">
<?php foreach ($colorNames as $k => $label): ?>
        <?= F::color('c_' . $k, $label, (string) $look['colors'][$k]) ?>
<?php endforeach; ?>
      </div>

      <h3>Shape</h3>
      <?= F::range('radius', 'Corner roundness', (int) $look['radius'], 0, 48, 1, 'px') ?>
      <div class="frames" role="radiogroup" aria-label="Photo frame shape">
<?php foreach (Theme::FRAMES as $fid => $label): ?>
        <label class="frm"><input type="radio" name="frame" value="<?= e($fid) ?>"<?= $fid === $look['frame'] ? ' checked' : '' ?>><span class="frm__shape frm__shape--<?= e($fid) ?>" aria-hidden="true"></span><small><?= e($label) ?></small></label>
<?php endforeach; ?>
      </div>

      <h3>Type</h3>
      <?= F::select('font', 'Font pairing', array_map(static fn ($f) => $f['label'], Theme::FONTS), $look['font']) ?>

      <h3>Effects</h3>
      <div class="fxs">
<?php foreach (Theme::EFFECTS as $fx => $label): ?>
        <?= F::toggle('fx_' . $fx, $label, !empty($look['effects'][$fx])) ?>
<?php endforeach; ?>
      </div>
      <p class="fld__help">The 3D jewel and custom cursor only exist in Ethereal; everything else works in every mood. Visitors who prefer reduced motion never see animations.</p>
    </section>

    <div class="savebar">
      <button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save &amp; publish</button>
      <button class="btn btn--ghost" type="submit" name="action" value="design.reset" formnovalidate data-confirm="Reset <?= e(Theme::TEMPLATES[$edit]['label']) ?> to its original look?"><?= F::icon('refresh') ?> Reset this mood</button>
    </div>
  </div>

  <aside class="design__preview">
    <div class="preview__bar">
      <span><?= F::icon('eye') ?> Live preview — <?= e(Theme::TEMPLATES[$edit]['label']) ?></span>
      <span class="seg" role="group" aria-label="Preview size"><button type="button" data-size="desktop" aria-pressed="true">Laptop</button><button type="button" data-size="phone" aria-pressed="false">Phone</button></span>
    </div>
    <div class="preview__frame"><iframe title="Live preview" src="/?preview=1&amp;tpl=<?= e($edit) ?>" data-preview loading="lazy"></iframe></div>
    <p class="fld__help">Changes show here instantly but only go live when you press “Save &amp; publish”.</p>
  </aside>
</form>
