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
// Photos for the theme being customised: its own picks (unsaved ones first), the shared fallback, the library.
$draftPhotos = $_SESSION['design_draft'][$edit]['photos'] ?? null;
$ownPhotos = is_array($draftPhotos) ? $draftPhotos : (array) ($design['photos'][$edit] ?? []);
$library = array_values(array_filter(Photos::all(), static fn ($r) => Photos::visibility($r['visible']) > 0 && Photos::thumb($r) !== ''));
$thumbOf = static fn (?array $p): string => $p ? (string) strtok((string) ($p['srcset'] ?? ''), ' ') : '';
$maxBytes = min(ini_bytes((string) ini_get('upload_max_filesize')), ini_bytes((string) ini_get('post_max_size')));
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
        <?= F::toggle('moodSwitcher', 'Show the theme button', !empty($design['moodSwitcher']), 'A little palette button in the corner lets visitors try other themes. Turn it off to show only your theme.') ?>
        <?= F::select('motion', 'Animations', ['full' => 'Full & playful', 'calm' => 'Calm (fewer effects)', 'off' => 'Off'], $look['motion']) ?>
      </div>
      <fieldset class="offer<?= empty($design['moodSwitcher']) ? ' is-off' : '' ?>" data-offer>
        <legend>Themes in the button</legend>
        <input type="hidden" name="offer_sent" value="1">
        <div class="offer__list">
<?php $offered = Theme::offered($design); foreach (Theme::catalogue() as $m): ?>
          <label class="chk"><input type="checkbox" name="offer[]" value="<?= e($m['id']) ?>"<?= in_array($m['id'], $offered, true) ? ' checked' : '' ?>> <span><?= e($m['emoji'] . ' ' . $m['label']) ?></span></label>
<?php endforeach; ?>
        </div>
        <p class="fld__help">Untick a theme to leave it out of the button (and out of <code>?mood=</code> links). You can still make it the default or use it in the schedule.</p>
      </fieldset>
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

      <h3 id="theme-photos">Photos for <?= e(Theme::TEMPLATES[$edit]['label']) ?></h3>
      <p class="muted">Give this theme its own pictures — they switch in by themselves whenever it shows, also when the schedule turns it on. Spots left on “Same as other themes” use the photos chosen on the Photos page. Each theme crops a photo to fit its own frame around the focus point you set on that photo.</p>
      <input type="hidden" name="ph_sent" value="1">
      <div class="spots" data-spots data-max-bytes="<?= (int) min($maxBytes, 64 * 1048576) ?>">
<?php foreach (Theme::PHOTO_SPOTS as $spot => $label): $cur = (string) ($ownPhotos[$spot] ?? ''); $shared = $site['slots'][$spot] ?? null; $curRow = null; foreach ($library as $r) { if ($r['uid'] === $cur) { $curRow = $r; } } ?>
        <div class="spot<?= $curRow ? ' is-own' : '' ?>">
          <img class="spot__thumb" src="<?= e($curRow ? Photos::thumb($curRow) : $thumbOf($shared)) ?>" alt="" data-spot-thumb>
          <div class="spot__body">
            <div class="fld">
              <label for="f-ph_<?= e($spot) ?>"><?= e($label) ?></label>
              <select id="f-ph_<?= e($spot) ?>" name="ph_<?= e($spot) ?>" data-spot-select>
                <option value="" data-thumb="<?= e($thumbOf($shared)) ?>">Same as other themes<?= $shared ? ' (' . e($shared['title']) . ')' : '' ?></option>
<?php foreach ($library as $r): ?>
                <option value="<?= e($r['uid']) ?>" data-thumb="<?= e(Photos::thumb($r)) ?>"<?= $r['uid'] === $cur ? ' selected' : '' ?>><?= e($r['title']) ?><?= Photos::visibility($r['visible']) === 2 ? ' — spots only' : '' ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <button class="btn btn--soft btn--sm" type="button" data-spot-upload="<?= e($spot) ?>"><?= F::icon('upload') ?> Upload a photo</button>
            <small class="spot__state" data-spot-state aria-live="polite"></small>
          </div>
        </div>
<?php endforeach; ?>
      </div>
      <input type="file" accept="image/*" hidden data-spot-file>
      <p class="fld__help">Photos uploaded here stay out of the gallery (“picture spots only”); you can change that on the Photos page. Press “Save &amp; publish” to make your picks live.</p>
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
