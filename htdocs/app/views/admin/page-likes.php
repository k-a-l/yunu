<?php
defined('YD') || exit;
$cfg = Likes::settings($settings);
$raw = static fn (string $k): bool => !array_key_exists($k, (array) ($settings['likes'] ?? [])) || !empty($settings['likes'][$k]);
$counts = Likes::rebuild();
$taps = Likes::taps();
$rows = array_map(static fn (array $p): array => ['p' => $p, 'k' => 'p:' . $p['uid'], 'n' => (int) ($counts['p:' . $p['uid']] ?? 0)], $site['photos']);
usort($rows, static fn ($a, $b) => $b['n'] <=> $a['n'] ?: strcmp((string) $a['p']['title'], (string) $b['p']['title']));
$total = array_sum(array_column($rows, 'n')) + (int) ($counts['site'] ?? 0);
$fmt = static fn (int $n): string => number_format($n);
?>
<div class="tiles tiles--3">
  <div class="tile"><span class="tile__k">All hearts</span><b><?= $fmt($total) ?></b><small>photos + the whole site</small></div>
  <div class="tile"><span class="tile__k">The whole site</span><b><?= $fmt((int) ($counts['site'] ?? 0)) ?></b><small><?= $fmt((int) ($taps['site'] ?? 0)) ?> real taps</small></div>
  <div class="tile"><span class="tile__k">Most loved photo</span><b><?= $rows && $rows[0]['n'] > 0 ? e($rows[0]['p']['title']) : '—' ?></b><small><?= $rows && $rows[0]['n'] > 0 ? $fmt($rows[0]['n']) . ' hearts' : 'no hearts yet' ?></small></div>
</div>

<div class="grid2 grid2--wide">
  <form method="post" class="card stack">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="likes.save">
    <h2><?= F::icon('heart') ?> Hearts on the site</h2>
    <p class="muted">Visitors tap the heart on a photo (or double-tap the photo) to like it, and one big heart likes the whole page. Each browser counts once; tapping again takes the like back. Switch each kind on or off here.</p>
    <?= F::toggle('photos', 'Hearts on photos', $cfg['photos'], 'A heart on every photo in the gallery and in the photo viewer; visitors can also double-tap a photo.') ?>
    <?= F::toggle('site', 'Heart for the whole page', $cfg['site'], 'The big heart in the menu, on the cover or in the footer (depending on the theme).') ?>
    <?= F::toggle('showCounts', 'Show the numbers', $cfg['showCounts'], 'Off = hearts still work, but visitors don’t see how many there are.') ?>
    <?= F::toggle('demo', 'Show first-time visitors how to like', $raw('demo'), 'A short animated hint on the first photo, shown once per visitor (only while hearts on photos are on).') ?>
    <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save</button></div>
  </form>

  <section class="card stack">
    <h2><?= F::icon('sparkle') ?> Good to know</h2>
    <ul class="plain-list">
      <li>The numbers below are what visitors see. Change any of them and press <b>Save counts</b> — new hearts add to your number.</li>
      <li><b>Real taps</b> are the hearts visitors actually gave (one per browser), so you can always compare.</li>
      <li>No accounts or tracking: a random id in a cookie only stops the same browser from counting twice.</li>
    </ul>
  </section>
</div>

<form method="post" class="card stack likes">
  <?= Auth::csrfField() ?>
  <input type="hidden" name="action" value="likes.counts">
  <div class="card__head"><h2><?= F::icon('heart') ?> Counts</h2><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save counts</button></div>
  <ul class="likes__list">
    <li class="likes__row likes__row--site">
      <span class="likes__thumb likes__thumb--site" aria-hidden="true">💗</span>
      <span class="likes__name"><b>The whole site</b><small><?= $fmt((int) ($taps['site'] ?? 0)) ?> real taps</small></span>
      <label class="likes__count"><span class="sr-only">Hearts for the whole site</span><input type="number" name="n[site]" min="0" max="99999999" step="1" inputmode="numeric" value="<?= (int) ($counts['site'] ?? 0) ?>"></label>
    </li>
<?php foreach ($rows as $r): $thumb = Photos::thumb($r['p']) ?: (string) strtok((string) ($r['p']['srcset'] ?? ''), ' '); ?>
    <li class="likes__row">
      <?php if ($thumb !== ''): ?><img class="likes__thumb" src="<?= e($thumb) ?>" alt="" loading="lazy"><?php else: ?><span class="likes__thumb" aria-hidden="true"></span><?php endif; ?>
      <span class="likes__name"><b><?= e($r['p']['title']) ?></b><small><?= $fmt((int) ($taps[$r['k']] ?? 0)) ?> real taps</small></span>
      <label class="likes__count"><span class="sr-only">Hearts for “<?= e($r['p']['title']) ?>”</span><input type="number" name="n[<?= e($r['k']) ?>]" min="0" max="99999999" step="1" inputmode="numeric" value="<?= $r['n'] ?>"></label>
    </li>
<?php endforeach; ?>
  </ul>
  <div class="row row--end"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save counts</button></div>
</form>
