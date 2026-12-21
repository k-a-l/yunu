<?php
defined('YD') || exit;
$design = (array) ($settings['design'] ?? []);
$default = (string) ($design['template'] ?? 'blossom');
$edit = Theme::exists((string) ($_GET['edit'] ?? '')) ? (string) $_GET['edit'] : $default;
// Picking another default theme switches this page to it before saving (admin.js); these carry
// the choices not saved yet: the picked theme, the theme button, its themes and the animations.
$picked = Theme::exists((string) ($_GET['pick'] ?? '')) ? (string) $_GET['pick'] : $default;
$switcherOn = isset($_GET['ms']) ? $_GET['ms'] === '1' : !empty($design['moodSwitcher']);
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
<form method="post" class="design" data-design data-edit="<?= e($edit) ?>" data-saved="<?= e($default) ?>">
  <?= Auth::csrfField() ?>
  <input type="hidden" name="edit" value="<?= e($edit) ?>">

  <div class="design__controls stack">
    <section class="card">
      <h2>Default theme</h2>
      <p class="muted">The theme visitors see when no schedule applies. Each theme shows the same words and photos in its own way.</p>
      <p class="now-showing"><?= F::icon('eye') ?> Showing right now: <b><?= e(Theme::TEMPLATES[$showing]['emoji'] . ' ' . Theme::TEMPLATES[$showing]['label']) ?></b><?= $activeRule !== null ? ' — scheduled' . (($activeRule['label'] ?? '') !== '' ? ' (“' . e($activeRule['label']) . '”)' : '') . ' · <a href="#schedule">schedule</a>' : '' ?></p>
      <div class="moods">
<?php foreach (Theme::catalogue() as $m): ?>
        <label class="mood<?= $m['id'] === $picked ? ' is-on' : '' ?><?= $m['id'] === $showing ? ' is-showing' : '' ?>">
          <input type="radio" name="template" value="<?= e($m['id']) ?>"<?= $m['id'] === $picked ? ' checked' : '' ?>>
          <?= Admin::themeThumb($site, $m['id'], 'mood__thumb') ?>
          <span class="mood__flag mood__flag--default">Default</span>
<?php if ($m['id'] === $showing && $activeRule !== null): ?>
          <span class="mood__flag mood__flag--live">Live now</span>
<?php endif; ?>
          <b><?= e($m['emoji'] . ' ' . $m['label']) ?></b><small><?= e($m['mood']) ?></small>
          <span class="mood__desc"><?= e($m['desc']) ?></span>
        </label>
<?php endforeach; ?>
      </div>
      <p class="note pick-note" data-pick-note<?= $picked === $default ? ' hidden' : '' ?>><?= F::icon('eye') ?> <span data-pick-text><?= $picked === $default ? '' : 'You picked <b>' . e(Theme::TEMPLATES[$picked]['label']) . '</b> — press “Save &amp; publish” to make it the default.' ?></span></p>
      <div class="grid2">
        <?= F::toggle('moodSwitcher', 'Show the theme button', $switcherOn, 'A little palette button in the corner lets visitors try other themes. Turn it off to show only your theme.') ?>
        <?= F::select('motion', 'Animations', ['full' => 'Full & playful', 'calm' => 'Calm (fewer effects)', 'off' => 'Off'], in_array($_GET['motion'] ?? '', ['full', 'calm', 'off'], true) ? (string) $_GET['motion'] : $look['motion']) ?>
      </div>
      <fieldset class="offer<?= $switcherOn ? '' : ' is-off' ?>" data-offer>
        <legend>Themes in the button</legend>
        <input type="hidden" name="offer_sent" value="1">
        <div class="offer__list">
<?php $offered = isset($_GET['offer']) ? array_values(array_intersect(explode(',', (string) $_GET['offer']), array_keys(Theme::TEMPLATES))) : Theme::offered($design); foreach (Theme::catalogue() as $m): ?>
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
        <a href="?p=design&amp;edit=<?= e($id) ?>" data-edit-theme="<?= e($id) ?>"<?= $id === $edit ? ' aria-current="page"' : '' ?>><?= e($t['emoji'] . ' ' . $t['label']) ?></a>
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
      <span><?= F::icon('eye') ?> Live preview — <?= e(Theme::TEMPLATES[$edit]['label']) ?><?= $edit === $default ? ' <small class="pill pill--ok">default</small>' : '' ?></span>
      <span class="seg" role="group" aria-label="Preview size"><button type="button" data-size="desktop" aria-pressed="true">Laptop</button><button type="button" data-size="phone" aria-pressed="false">Phone</button></span>
    </div>
    <div class="preview__frame"><iframe title="Live preview" src="/?preview=1&amp;tpl=<?= e($edit) ?>" data-preview loading="lazy"></iframe></div>
    <p class="fld__help">Changes show here instantly but only go live when you press “Save &amp; publish”.</p>
  </aside>
</form>

<?php
/** The fields of one schedule rule (used by "Add a rule" and by each rule's Edit form). */
$ruleFields = static function (array $r) use ($themeOptions, $dayNames): string {
    ob_start(); ?>
      <div class="rule__grid">
        <?= F::select('template', 'Theme', $themeOptions, $r['template'] ?? '') ?>
        <?= F::text('label', 'Name (optional)', $r['label'] ?? '', ['maxlength' => 40, 'placeholder' => 'e.g. Tihar, Birthday, Night']) ?>
        <?= F::text('from', 'From date', $r['from'] ?? '', ['type' => 'date']) ?>
        <?= F::text('to', 'To date', $r['to'] ?? '', ['type' => 'date']) ?>
        <?= F::text('start', 'From time', $r['start'] ?? '', ['type' => 'time']) ?>
        <?= F::text('end', 'To time', $r['end'] ?? '', ['type' => 'time']) ?>
      </div>
      <div class="rule__days" role="group" aria-label="Weekdays (none ticked = every day)">
<?php foreach ($dayNames as $d => $dn): ?>
        <label class="day"><input type="checkbox" name="days[]" value="<?= $d ?>"<?= in_array($d, array_map('intval', (array) ($r['days'] ?? [])), true) ? ' checked' : '' ?>><span><?= $dn ?></span></label>
<?php endforeach; ?>
      </div>
      <div class="rule__foot">
        <?= F::toggle('yearly', 'Every year', !empty($r['yearly']), 'Repeat the dates each year (birthdays, festivals on fixed dates).') ?>
        <?= F::toggle('enabled', 'On', !array_key_exists('enabled', $r) || !empty($r['enabled'])) ?>
      </div>
<?php return (string) ob_get_clean();
};
$today = (new DateTimeImmutable('now'))->format('Y-m-d');
$finished = static fn (array $r): bool => empty($r['yearly']) && ($r['to'] ?? '') !== '' && $r['to'] < $today;
?>
<section class="card stack schedule" id="schedule">
  <div class="card__head">
    <h2><?= F::icon('clock') ?> Theme schedule</h2>
<?php if ($schedule): ?>
    <form method="post" data-confirm="Remove all <?= count($schedule) ?> rule<?= count($schedule) === 1 ? '' : 's' ?>? You can undo it right after.">
      <?= Auth::csrfField() ?><input type="hidden" name="action" value="schedule.clear"><input type="hidden" name="edit" value="<?= e($edit) ?>">
      <button class="btn btn--ghost btn--sm" type="submit"><?= F::icon('trash') ?> Remove all</button>
    </form>
<?php endif; ?>
  </div>
  <p class="muted">Switch themes by themselves — for festivals, birthdays, evenings or weekends. Rules are checked from the top and the first one that matches wins; otherwise the default theme shows. Times follow <?= e((string) config('timezone', 'UTC')) ?> time. A visitor who picks a theme with the palette button still sees their pick on that visit.</p>
<?php if (!$schedule): ?>
  <p class="schedule__empty"><?= F::icon('sparkle') ?> No rules yet — the default theme shows all the time.</p>
<?php else: ?>
  <ol class="srules">
<?php foreach ($schedule as $i => $r): $rid = (string) ($r['id'] ?? ''); $t = Theme::TEMPLATES[$r['template']] ?? ['emoji' => '', 'label' => $r['template']]; $on = !empty($r['enabled']); $isActive = $activeRule !== null && ($activeRule['id'] ?? '') === $rid; $name = ($r['label'] ?? '') !== '' ? (string) $r['label'] : (string) $t['label']; F::$scope = 'r' . $rid; ?>
    <li class="srule<?= $isActive ? ' is-active' : '' ?><?= $on ? '' : ' is-off' ?>" id="rule-<?= e($rid) ?>">
      <div class="srule__row">
        <span class="srule__emoji" aria-hidden="true"><?= e($t['emoji']) ?></span>
        <div class="srule__text">
          <b><?= e($name) ?></b>
          <small><?= ($r['label'] ?? '') !== '' ? e($t['label']) . ' · ' : '' ?><?= e(Theme::describeRule($r)) ?></small>
        </div>
        <span class="srule__state"><?php if ($isActive): ?><em class="pill pill--ok">showing now</em><?php elseif (!$on): ?><em class="pill pill--muted">off</em><?php elseif ($finished($r)): ?><em class="pill pill--muted">finished</em><?php endif; ?></span>
        <div class="srule__actions">
          <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="schedule.toggle"><input type="hidden" name="id" value="<?= e($rid) ?>"><input type="hidden" name="edit" value="<?= e($edit) ?>">
            <button class="sw<?= $on ? ' is-on' : '' ?>" type="submit" aria-pressed="<?= $on ? 'true' : 'false' ?>" title="<?= $on ? 'Turn this rule off' : 'Turn this rule on' ?>"><span class="sw__ui" aria-hidden="true"></span><span class="sr-only"><?= e($name) ?> on</span></button></form>
          <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="schedule.move"><input type="hidden" name="id" value="<?= e($rid) ?>"><input type="hidden" name="dir" value="up"><input type="hidden" name="edit" value="<?= e($edit) ?>">
            <button class="btn btn--ghost btn--icon" type="submit" aria-label="Move “<?= e($name) ?>” up"<?= $i === 0 ? ' disabled' : '' ?>><?= F::icon('up') ?></button></form>
          <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="schedule.move"><input type="hidden" name="id" value="<?= e($rid) ?>"><input type="hidden" name="dir" value="down"><input type="hidden" name="edit" value="<?= e($edit) ?>">
            <button class="btn btn--ghost btn--icon" type="submit" aria-label="Move “<?= e($name) ?>” down"<?= $i === count($schedule) - 1 ? ' disabled' : '' ?>><?= F::icon('down') ?></button></form>
          <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="schedule.delete"><input type="hidden" name="id" value="<?= e($rid) ?>"><input type="hidden" name="edit" value="<?= e($edit) ?>">
            <button class="btn btn--danger btn--icon" type="submit" aria-label="Remove “<?= e($name) ?>”" title="Remove (you can undo it)"><?= F::icon('trash') ?></button></form>
        </div>
      </div>
      <details class="srule__edit">
        <summary class="btn btn--ghost btn--sm"><?= F::icon('edit') ?> Edit</summary>
        <form method="post" class="stack">
          <?= Auth::csrfField() ?>
          <input type="hidden" name="action" value="schedule.update">
          <input type="hidden" name="id" value="<?= e($rid) ?>">
          <input type="hidden" name="edit" value="<?= e($edit) ?>">
<?= $ruleFields($r) ?>
          <div class="row"><button class="btn btn--primary btn--sm" type="submit"><?= F::icon('check') ?> Save rule</button></div>
        </form>
      </details>
    </li>
<?php endforeach; F::$scope = ''; ?>
  </ol>
<?php endif; ?>
  <details class="sadd" id="schedule-add"<?= $schedule ? '' : ' open' ?>>
    <summary class="btn btn--primary"><?= F::icon('plus') ?> Add a rule</summary>
    <form method="post" class="stack sadd__form" data-schedule-add>
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="schedule.add">
      <input type="hidden" name="edit" value="<?= e($edit) ?>">
      <div class="presets" role="group" aria-label="Quick start">
        <span class="presets__k">Quick start</span>
        <button class="chip" type="button" data-preset="evening">🌙 Evenings</button>
        <button class="chip" type="button" data-preset="weekend">🎉 Sat &amp; Sun</button>
        <button class="chip" type="button" data-preset="days">📅 A few days</button>
        <button class="chip" type="button" data-preset="yearly">🎂 Every year</button>
      </div>
<?php F::$scope = 'new'; echo $ruleFields(['template' => '', 'enabled' => true]); F::$scope = ''; ?>
      <p class="fld__help">Leave a part empty to ignore it: no dates = every day, no times = all day, no weekdays = every weekday. Times can run past midnight (19:00 → 06:00).</p>
      <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('plus') ?> Add rule</button></div>
    </form>
  </details>
</section>
