<?php
/**
 * Minimal — one quiet column. Text first, generous white space, hairline rules. The gallery is
 * an index you read like a contents page: hover a row and the photo peeks out beside the
 * cursor (thumbnails show on touch screens). Expects $site, $tpl, $look, $preview.
 */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$notes = !empty($site['notes']['enabled']);
$collabs = Collabs::has($site);
$no = static fn (int $n): string => sprintf('%02d', $n + ($collabs ? 1 : 0)); // section numbers after Collabs
$catLabel = [];
foreach ((array) $site['categories'] as $cat) {
    $catLabel[$cat['id']] = $cat['label'];
}
$styles = ['assets/themes/minimal/style.css'];
$no = static fn (int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 760px) 92vw, 680px']);
?>
<body class="mn">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>

<header class="mn-nav">
  <a class="mn-brand" href="#top" aria-label="<?= e(plain($id['displayName'])) ?> — back to top"><?= e(plain($id['displayName'])) ?></a>
  <nav class="mn-links" id="mn-menu" aria-label="Primary">
    <a href="#about">About</a>
    <a href="#index">Index</a>
    <a href="#practice">Practice</a>
<?php if ($collabs): ?>
    <a href="#collabs">Collabs</a>
<?php endif; ?>
    <a href="#elsewhere">Elsewhere</a>
  </nav>
  <div class="mn-nav__end">
    <?= Tpl::like($site, 'site', 'Like this page', 'mn-like-site') ?>
    <?= Tpl::contactButton('mn-contact') ?>
    <button class="mn-burger" type="button" data-yd-menu aria-controls="mn-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
  </div>
</header>

<main id="main" class="mn-col">
  <section class="mn-hero" id="top">
    <p class="mn-label" data-reveal><?= e(plain($c['hero']['eyebrow'])) ?></p>
    <h1 class="mn-name" data-reveal><?= e(plain($id['displayName'])) ?></h1>
    <p class="mn-roles" data-reveal><?= e(implode(', ', array_map('plain', (array) $id['roles']))) ?>.</p>
    <p class="mn-intro" data-reveal><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
    <p class="mn-sub" data-reveal><?= e(plain($c['hero']['sub'])) ?></p>
    <p class="mn-actions" data-reveal>
      <a class="mn-link" href="#index"><?= e(plain($c['hero']['ctaPrimary'])) ?> <?= Tpl::icon('arrow') ?></a>
      <?= Tpl::talk($site, 'mn-link mn-link--btn') ?>
    </p>
    <figure class="mn-cover" data-reveal>
      <?= Tpl::photo($s['hero'], '(max-width: 760px) 92vw, 680px', ['class' => 'frame mn-cover__photo', 'eager' => true]) ?>
      <figcaption><span><?= e(plain($c['hero']['cover'])) ?></span><span><?= e(plain($id['tagline'])) ?></span></figcaption>
    </figure>
  </section>

  <section class="mn-section" id="about" aria-labelledby="mn-about-title">
    <p class="mn-label" data-reveal>01 — <?= e(plain($c['about']['eyebrow'])) ?></p>
    <h2 class="mn-title" id="mn-about-title" data-reveal><?= rich($c['about']['title']) ?></h2>
    <p class="mn-body" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
    <dl class="mn-facts" data-reveal>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
      <div><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
    </dl>
    <div class="mn-pair" data-reveal>
      <?= Tpl::photo($s['aboutMain'], '(max-width: 760px) 56vw, 400px', ['class' => 'mn-pair__main']) ?>
      <?= $s['aboutSupport'] ? Tpl::photo($s['aboutSupport'], '(max-width: 760px) 32vw, 220px', ['class' => 'mn-pair__small', 'alt' => '']) : '' ?>
    </div>
  </section>

  <section class="mn-section" id="index" aria-labelledby="mn-index-title">
    <p class="mn-label" data-reveal>02 — Index</p>
    <h2 class="mn-title" id="mn-index-title" data-reveal><?= rich($c['gallery']['title']) ?></h2>
    <p class="mn-body" data-reveal><?= e(plain($c['gallery']['intro'])) ?></p>
    <div class="yd-filters" data-yd-filters role="group" aria-label="Filter the index"></div>
    <div class="mn-index" data-yd-gallery data-yd-index>
      <div class="mn-index__head" aria-hidden="true"><span>No.</span><span>Title</span><span>Notes</span><span>Kind</span><span></span></div>
<?php foreach ($photos as $i => $p):
    $kind = $p['tags'] ? ($catLabel[$p['tags'][0]] ?? ucfirst((string) $p['tags'][0])) : '';
?>
      <?= Tpl::shot($site, $p, $i, [
          'class' => 'mn-row',
          'sizes' => '64px',
          'photoClass' => 'mn-row__thumb',
          'like' => 'mn-like',
          'caption' => '<span class="mn-row__no">' . $no($i + 1) . '</span><strong class="mn-row__title">' . e($p['title']) . '</strong>'
              . '<span class="mn-row__meta">' . e($p['meta']) . '</span><span class="mn-row__kind">' . e($kind) . '</span>',
      ]) ?>
<?php endforeach; ?>
    </div>
  </section>

  <section class="mn-section" id="practice" aria-labelledby="mn-practice-title">
    <p class="mn-label" data-reveal>03 — <?= e(plain($c['craft']['kicker'])) ?></p>
    <h2 class="mn-title" id="mn-practice-title" data-reveal><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
    <p class="mn-body" data-reveal><?= e(plain($c['craft']['intro'])) ?></p>
    <ol class="mn-practice">
<?php foreach ((array) $c['craft']['items'] as $i => $item): ?>
      <li data-reveal><span class="mn-practice__no"><?= $no($i + 1) ?></span><h3><?= e(plain($item['title'])) ?></h3><p><?= e(plain($item['desc'])) ?></p></li>
<?php endforeach; ?>
    </ol>
  </section>

  <figure class="mn-still" data-reveal>
    <?= Tpl::photo($s['story'], '(max-width: 760px) 92vw, 680px', ['class' => 'mn-still__photo']) ?>
    <figcaption><p><?= e(plain($c['story']['lineA'])) ?> <em><?= e(plain($c['story']['lineB'])) ?></em></p><span><?= e(plain($c['story']['caption'])) ?></span></figcaption>
  </figure>

  <?php Tpl::partial('collabs', ['site' => $site, 'variant' => 'minimal', 'lead' => '<p class="mn-label" data-reveal>04 — {kicker}</p>']); ?>

  <section class="mn-section" id="elsewhere" aria-labelledby="mn-else-title">
    <p class="mn-label" data-reveal><?= $no(4) ?> — Elsewhere</p>
    <h2 class="mn-title" id="mn-else-title" data-reveal><?= rich($c['social']['title']) ?></h2>
    <p class="mn-body" data-reveal><?= e(plain($c['social']['intro'])) ?></p>
    <ul class="mn-else">
<?php foreach ($socials as $soc): ?>
      <li data-reveal>
        <span class="mn-else__label"><?= e($soc['label']) ?></span>
        <a class="mn-else__handle" <?= Tpl::ext($soc['url']) ?>><?= e($soc['handle']) ?> <?= Tpl::icon('arrow-out') ?></a>
        <details class="mn-else__qr"><summary>QR</summary><div class="mn-else__qrbox"><?= Tpl::qr($soc, '', true) ?></div></details>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if ($notes): ?>
  <section class="mn-section" id="note" aria-labelledby="note-title">
    <p class="mn-label" data-reveal><?= $no(5) ?> — Note</p>
    <h2 class="mn-title" id="note-title" data-reveal><?= rich($c['note']['title']) ?></h2>
    <p class="mn-body" data-reveal><?= e(plain($c['note']['intro'])) ?></p>
    <?php Tpl::partial('note', ['site' => $site, 'variant' => 'minimal']); ?>
  </section>
<?php endif; ?>
</main>

<footer class="mn-foot mn-col">
  <p class="mn-foot__thanks"><?= rich($c['footer']['thanks']) ?></p>
  <?= Tpl::like($site, 'site', 'Like this page', 'mn-like-end', 'Like this page') ?>
  <p class="mn-foot__fine"><span>© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?></span>
<?php foreach ($socials as $soc): ?>
    <a <?= Tpl::ext($soc['url']) ?>><?= e($soc['label']) ?></a>
<?php endforeach; ?>
    <a href="#top">Top ↑</a></p>
</footer>

<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
