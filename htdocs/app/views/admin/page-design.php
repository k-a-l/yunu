<?php
defined('YD') || exit;
$design = (array) ($settings['design'] ?? []);
$default = (string) ($design['template'] ?? 'blossom');
$edit = Theme::exists((string) ($_GET['edit'] ?? '')) ? (string) $_GET['edit'] : $default;
$look = Theme::look($site, $edit, is_array($_SESSION['design_draft'][$edit] ?? null) ? $_SESSION['design_draft'][$edit] : null);
$colorNames = ['bg' => 'Background', 'surface' => 'Cards', 'ink' => 'Text', 'muted' => 'Soft text', 'accent' => 'Accent', 'accent2' => 'Accent 2'];
$schedule = array_values(array_filter((array) ($design['schedule'] ?? []), 'is_array'));
$activeRule = Theme::scheduled($design);
$showing = $activeRule !== null ? (string) $activeRule['template'] : $default;
$themeOptions = ['' => '— choose a theme —'] + array_map(static fn ($t) => $t['emoji'] . ' ' . $t['label'], Theme::TEMPLATES);
$dayNames = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
?>
<form method="post" class="design" data-design data-edit="<?= e($edit) ?>">
  <?= Auth::csrfField() ?>
  <input type="hidden" name="edit" value="<?= e($edit) ?>">

  <div class="design__controls stack">
    <section class="card">
      <h2>Default theme</h2>
      <p class="muted">The theme visitors see when no schedule applies. Each theme shows the same words and photos in its own way.</p>
      <p class="now-showing"><?= F::icon('eye') ?> Showing right now: <b><?= e(Theme::TEMPLATES[$showing]['emoji'] . ' ' . Theme::TEMPLATES[$showing]['label']) ?></b><?= $activeRule !== null ? ' — scheduled' . (($activeRule['label'] ?? '') !== '' ? ' (“' . e($activeRule['label']) . '”)' : '') . ' · <a href="#schedule">schedule</a>' : '' ?></p>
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
        <?= F::toggle('moodSwitcher', 'Let visitors switch themes', !empty($design['moodSwitcher']), 'Shows a little palette button in the corner.') ?>
        <?= F::select('motion', 'Animations', ['full' => 'Full & playful', 'calm' => 'Calm (fewer effects)', 'off' => 'Off'], $look['motion']) ?>
      </div>
    </section>

    <section class="card">
      <h2>Customise a theme</h2>
      <nav class="tabs" aria-label="Theme to customise">
<?php foreach (Theme::TEMPLATES as $id => $t): ?>
        <a href="?p=design&amp;edit=<?= e($id) ?>"<?= $id === $edit ? ' aria-current="page"' : '' ?>><?= e($t['emoji'] . ' ' . $t['label']) ?></a>
<?php endforeach; ?>
      </nav>

      <h3>Colour palette</h3>
      <div class="palettes" role="radiogroup" aria-label="Palette presets">
<?php foreach (Theme::PALETTES as $pid => $p): ?>
        <label class="pal"><input type="radio" name="paletteId" value="<?= e($pid) ?>"<?= $pid === $look['paletteId'] ? ' checked' : '' ?> data-palette="<?= e(json_encode(array_diff_key($p, ['label' => 1]))) ?>">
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
      <button class="btn btn--primary" type="submit" name="action" value="design.save"><?= F::icon('check') ?> Save &amp; publish</button>
      <button class="btn btn--ghost" type="submit" name="action" value="design.reset" formnovalidate data-confirm="Reset <?= e(Theme::TEMPLATES[$edit]['label']) ?> to its original look?"><?= F::icon('refresh') ?> Reset this theme</button>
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

<section class="card stack schedule" id="schedule">
  <h2><?= F::icon('clock') ?> Theme schedule</h2>
  <p class="muted">Switch themes automatically — for festivals, birthdays, evenings or weekends. Rules are checked from the top; the first one that matches wins, otherwise the default theme shows. Times follow <?= e((string) config('timezone', 'UTC')) ?> time. A visitor who picks a theme with the palette button still sees their pick on that visit.</p>
  <form method="post" class="stack">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="schedule.save">
<?php foreach (array_merge($schedule, [['template' => '', 'enabled' => true]]) as $i => $r): $new = ($r['template'] ?? '') === ''; F::$scope = 'r' . $i; ?>
    <fieldset class="rule<?= $new ? ' rule--new' : '' ?><?= !$new && $activeRule !== null && ($activeRule['id'] ?? '') === ($r['id'] ?? '-') ? ' is-active' : '' ?>">
      <legend><?= $new ? F::icon('plus') . ' Add a rule' : e(Theme::TEMPLATES[$r['template']]['emoji'] ?? '') . ' ' . e(($r['label'] ?? '') !== '' ? $r['label'] : (Theme::TEMPLATES[$r['template']]['label'] ?? '')) . ' <small>' . e(Theme::describeRule($r)) . '</small>' ?></legend>
      <input type="hidden" name="rules[<?= $i ?>][id]" value="<?= e($r['id'] ?? '') ?>">
      <div class="rule__grid">
        <?= F::select("rules[$i][template]", 'Theme', $themeOptions, $r['template'] ?? '') ?>
        <?= F::text("rules[$i][label]", 'Name (optional)', $r['label'] ?? '', ['maxlength' => 40, 'placeholder' => 'e.g. Tihar, Birthday, Night']) ?>
        <?= F::text("rules[$i][from]", 'From date', $r['from'] ?? '', ['type' => 'date']) ?>
        <?= F::text("rules[$i][to]", 'To date', $r['to'] ?? '', ['type' => 'date']) ?>
        <?= F::text("rules[$i][start]", 'From time', $r['start'] ?? '', ['type' => 'time']) ?>
        <?= F::text("rules[$i][end]", 'To time', $r['end'] ?? '', ['type' => 'time']) ?>
      </div>
      <div class="rule__days" role="group" aria-label="Weekdays (none ticked = every day)">
<?php foreach ($dayNames as $d => $dn): ?>
        <label class="day"><input type="checkbox" name="rules[<?= $i ?>][days][]" value="<?= $d ?>"<?= in_array($d, array_map('intval', (array) ($r['days'] ?? [])), true) ? ' checked' : '' ?>><span><?= $dn ?></span></label>
<?php endforeach; ?>
      </div>
      <div class="rule__foot">
        <?= F::toggle("rules[$i][yearly]", 'Every year', !empty($r['yearly']), 'Repeat the dates each year (birthdays, New Year).') ?>
        <?= F::toggle("rules[$i][enabled]", 'On', !empty($r['enabled'])) ?>
<?php if (!$new): ?>
        <span class="row">
          <button class="btn btn--ghost btn--sm" type="submit" name="move" value="<?= $i ?>:up"<?= $i === 0 ? ' disabled' : '' ?> aria-label="Move up"><?= F::icon('up') ?></button>
          <button class="btn btn--ghost btn--sm" type="submit" name="move" value="<?= $i ?>:down"<?= $i === count($schedule) - 1 ? ' disabled' : '' ?> aria-label="Move down"><?= F::icon('down') ?></button>
          <label class="rule__remove"><input type="checkbox" name="rules[<?= $i ?>][remove]" value="1"> Remove</label>
        </span>
<?php endif; ?>
      </div>
    </fieldset>
<?php endforeach; F::$scope = ''; ?>
    <p class="fld__help">Leave a part empty to ignore it: no dates = every day, no times = all day, no weekdays = every weekday. Times can run past midnight (19:00 → 06:00).</p>
    <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save schedule</button></div>
  </form>
</section>
