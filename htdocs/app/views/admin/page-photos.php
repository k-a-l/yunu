<?php
defined('YD') || exit;
$rows = Photos::all();
$cats = (array) ($settings['categories'] ?? []);
$slots = (array) ($settings['slots'] ?? []);
$options = ['' => '— automatic —'];
foreach ($rows as $r) {
    $options[$r['uid']] = $r['title'] . [0 => ' (hidden)', 1 => '', 2 => ' (picture spots only)'][Photos::visibility($r['visible'])];
}
$maxUpload = (string) ini_get('upload_max_filesize');
$maxBytes = min(ini_bytes((string) ini_get('upload_max_filesize')), ini_bytes((string) ini_get('post_max_size')));
?>
<section class="card">
  <h2>Add photos</h2>
  <div class="drop" data-upload data-max-bytes="<?= (int) min($maxBytes, 64 * 1048576) ?>" tabindex="0" role="button" aria-label="Choose photos to upload">
    <input type="file" accept="image/*" multiple hidden>
    <span class="drop__icon"><?= F::icon('upload') ?></span>
    <b>Drop photos here, or tap to choose</b>
    <small>Any size — big photos are shrunk on your device first, then the server makes small, medium and large versions, fixes rotation and removes hidden location data. (Server limit <?= e($maxUpload) ?>.)</small>
  </div>
  <ul class="uploads" data-upload-list aria-live="polite"></ul>
</section>

<section class="card">
  <div class="card__head">
    <h2>Your photos <small>(<?= count($rows) ?>)</small></h2>
    <p class="muted">Drag <?= F::icon('grip') ?> to reorder. Click a photo to edit its words, categories and focal point.</p>
  </div>
  <ol class="pgrid" data-sortable data-sort-action="photo.reorder">
<?php foreach ($rows as $r): $p = Photos::present($r); if (!$p) { continue; } $tags = json_decode((string) $r['tags'], true) ?: []; $jpgs = (array) (json_decode((string) $r['variants'], true)['jpg'] ?? []); ksort($jpgs, SORT_NUMERIC); $thumb = '/' . (string) reset($jpgs); F::$scope = 'p' . (int) $r['id']; ?>
    <li class="pcard<?= (int) $r['visible'] ? '' : ' is-hidden' ?>" id="photo-<?= (int) $r['id'] ?>" data-id="<?= (int) $r['id'] ?>" draggable="true">
      <div class="pcard__img" style="background-color:<?= e($p['color']) ?>">
        <img src="<?= e($thumb) ?>" alt="" loading="lazy" style="object-position:<?= e($p['focus']) ?>">
        <span class="pcard__grip" aria-hidden="true"><?= F::icon('grip') ?></span>
        <span class="pcard__badges">
          <?php if (!(int) $r['visible']): ?><i><?= F::icon('eye-off') ?> hidden</i><?php elseif ((int) $r['visible'] === 2): ?><i><?= F::icon('image') ?> spots only</i><?php endif; ?>
          <?php if ((int) $r['featured']): ?><i><?= F::icon('star') ?> favourite</i><?php endif; ?>
          <?php if ((int) $r['watermarked']): ?><i><?= F::icon('shield') ?> watermark</i><?php endif; ?>
        </span>
      </div>
      <details class="pcard__edit">
        <summary><b><?= e($r['title']) ?></b><small><?= e(implode(' · ', $tags) ?: 'no categories') ?></small><?= F::icon('edit') ?></summary>
        <form method="post" class="stack">
          <?= Auth::csrfField() ?>
          <input type="hidden" name="action" value="photo.save">
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <div class="focal" data-focal>
            <img src="<?= e($thumb) ?>" alt="">
            <span class="focal__dot" style="left:<?= (int) $r['focal_x'] ?>%;top:<?= (int) $r['focal_y'] ?>%"></span>
            <input type="hidden" name="focal_x" value="<?= (int) $r['focal_x'] ?>"><input type="hidden" name="focal_y" value="<?= (int) $r['focal_y'] ?>">
          </div>
          <p class="fld__help">Tap her face (or the most important spot) — crops keep that point in view.</p>
          <?= F::text('title', 'Title', $r['title']) ?>
          <?= F::text('meta', 'Small label (e.g. Portrait · Festive)', $r['meta']) ?>
          <?= F::area('caption', 'Caption (shown in the viewer)', $r['caption'], ['rows' => 2]) ?>
          <?= F::area('alt', 'Description for screen readers', $r['alt'], ['rows' => 2, 'help' => 'Describe what is in the photo, simply.']) ?>
          <fieldset class="chips"><legend>Categories</legend>
<?php foreach ($cats as $cat): ?>
            <label><input type="checkbox" name="tags[]" value="<?= e($cat['id']) ?>"<?= in_array($cat['id'], $tags, true) ? ' checked' : '' ?>> <?= e($cat['label']) ?></label>
<?php endforeach; ?>
          </fieldset>
          <?= F::select('visible', 'Where it shows', [1 => 'Gallery and picture spots', 2 => 'Picture spots only (not in the gallery)', 0 => 'Hidden'], Photos::visibility($r['visible']), ['help' => 'Picture spots are the main, about and story photos — set per theme under Themes &amp; look.']) ?>
          <?= F::toggle('featured', 'Favourite', (int) $r['featured'] === 1) ?>
          <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save</button></div>
        </form>
        <div class="row row--end">
          <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="photo.regen"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= F::icon('refresh') ?> Rebuild sizes</button></form>
          <form method="post" data-confirm="Delete “<?= e($r['title']) ?>” for good?"><?= Auth::csrfField() ?><input type="hidden" name="action" value="photo.delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn--danger btn--sm" type="submit"><?= F::icon('trash') ?> Delete</button></form>
        </div>
      </details>
    </li>
<?php endforeach; F::$scope = ''; ?>
  </ol>
</section>

<div class="grid2">
  <section class="card">
    <h2>Which photo goes where</h2>
    <p class="muted">These are shared by every theme. To give one theme its own pictures, open <a href="?p=design#theme-photos">Themes &amp; look</a>, pick the theme and use “Photos for …”.</p>
    <form method="post" class="stack">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="slots.save">
      <?= F::select('slot_hero', 'Cover / hero photo', $options, $slots['hero'] ?? '') ?>
      <?= F::select('slot_aboutMain', 'About — main photo', $options, $slots['aboutMain'] ?? '') ?>
      <?= F::select('slot_aboutSupport', 'About — small photo', $options, $slots['aboutSupport'] ?? '') ?>
      <?= F::select('slot_story', 'Story photo', $options, $slots['story'] ?? '') ?>
      <div class="grid3">
<?php for ($i = 0; $i < 3; $i++): ?>
        <?= F::select("slot_craft$i", 'Work card ' . ($i + 1), $options, $slots['craft'][$i] ?? '') ?>
<?php endfor; ?>
      </div>
      <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save spots</button></div>
    </form>
  </section>
  <section class="card">
    <h2>Gallery categories</h2>
    <form method="post" class="stack">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="action" value="categories.save">
      <?= F::area('categories', 'One per line as  id | Label', implode("\n", array_map(static fn ($x) => $x['id'] . ' | ' . $x['label'], $cats)), ['rows' => 6, 'help' => 'The id is a short word (letters, numbers, dashes). Only categories that have photos show on the site.']) ?>
      <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save categories</button></div>
    </form>
  </section>
</div>
