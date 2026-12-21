<?php
/**
 * Natural — a field journal. A vine grows along the page as you scroll; field notes on a
 * specimen card, what she does as seed packets, a herbarium of pressed photos, a quiet clearing
 * and leaf cards to find her. Expects $site, $tpl, $look, $preview.
 */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$notes = !empty($site['notes']['enabled']);
$collabs = Collabs::has($site);
// The menu follows the page order; the Collaborations section sits where the dashboard puts it.
$nav = Collabs::arrange($site, ['notes-field', 'herbarium', 'collabs', 'wild', $notes ? 'note' : null], 'herbarium');
$navLabels = ['notes-field' => 'Field notes', 'herbarium' => 'Herbarium', 'collabs' => 'Collabs', 'wild' => 'In the wild', 'note' => 'Leave a note'];
$cargs = ['variant' => 'natural'];
$catLabel = [];
foreach ((array) $site['categories'] as $cat) {
    $catLabel[$cat['id']] = $cat['label'];
}
$styles = ['assets/themes/natural/style.css'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 860px) 80vw, 40vw']);
?>
<body class="nt" data-yd-scroll>
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>
<svg class="nt-vine" viewBox="0 0 60 1000" preserveAspectRatio="none" aria-hidden="true">
  <path class="nt-vine__stem" pathLength="1" d="M30 0C8 80 52 150 30 240S8 400 30 480s22 160 0 250 20 170 0 270"/>
  <g class="nt-vine__leaves">
<?php foreach ([[30, 120, -40], [30, 260, 40], [30, 400, -40], [30, 540, 40], [30, 680, -40], [30, 820, 40], [30, 950, -40]] as $n => [$x, $y, $a]): ?>
    <path style="--at:<?= number_format(($y - 40) / 1000, 2) ?>" d="M<?= $x ?> <?= $y ?>c<?= $a > 0 ? '18 -6 26 -20 22 -34-14 4-22 16-22 34' : '-18 -6 -26 -20 -22 -34 14 4 22 16 22 34' ?>z"/>
<?php endforeach; ?>
  </g>
</svg>

<header class="nt-nav">
  <a class="nt-brand" href="#top"><?= Tpl::icon('leaf') ?><span><?= e(plain($id['firstName'])) ?></span></a>
  <nav class="nt-links" id="nt-menu" aria-label="Primary">
<?php foreach ($nav as $k): ?>
    <a href="#<?= $k ?>"><?= e($navLabels[$k]) ?></a>
<?php endforeach; ?>
  </nav>
  <div class="nt-nav__end">
    <?= Tpl::like($site, 'site', 'Love this page', 'nt-love') ?>
    <?= Tpl::contactButton('nt-contact') ?>
    <button class="nt-burger" type="button" data-yd-menu aria-controls="nt-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
  </div>
</header>

<main id="main">
  <?php Tpl::collabs($site, 'top', $cargs); ?>

  <section class="nt-hero" id="top">
    <div class="nt-hero__text">
      <p class="nt-eyebrow" data-reveal><?= Tpl::icon('leaf') ?> <?= e(plain($c['hero']['eyebrow'])) ?></p>
      <h1 class="nt-name" data-reveal><?= e(plain($id['firstName'])) ?> <em><?= e(plain($id['lastName'])) ?></em></h1>
      <p class="nt-quote" data-reveal><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
      <p class="nt-roles" data-reveal><?= e(implode(' · ', array_map('plain', (array) $id['roles']))) ?></p>
      <div class="nt-actions" data-reveal>
        <a class="yd-btn yd-btn--solid" href="#herbarium"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><?= Tpl::icon('arrow') ?></a>
        <?= Tpl::talk($site, 'yd-btn yd-btn--ghost') ?>
      </div>
    </div>
    <figure class="nt-hero__art">
      <span class="nt-ring" aria-hidden="true"></span>
      <?= Tpl::photo($s['hero'], '(max-width: 860px) 80vw, 40vw', ['class' => 'frame nt-hero__photo', 'eager' => true]) ?>
      <svg class="nt-sprig nt-sprig--a" viewBox="0 0 80 120" aria-hidden="true"><path d="M40 118C40 80 38 50 30 10M36 80c-14-2-24-12-26-26 14 2 24 12 26 26M34 56c12-4 20-14 20-28-12 4-20 14-20 28M32 34c-10-4-16-12-16-24 10 4 16 12 16 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
      <svg class="nt-sprig nt-sprig--b" viewBox="0 0 80 120" aria-hidden="true"><path d="M40 118C40 80 38 50 30 10M36 80c-14-2-24-12-26-26 14 2 24 12 26 26M34 56c12-4 20-14 20-28-12 4-20 14-20 28" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
      <figcaption class="nt-hero__cap"><?= e(plain($c['hero']['cover'])) ?></figcaption>
    </figure>
  </section>

  <?php Tpl::collabs($site, 'hero', $cargs); ?>

  <!-- Field notes -->
  <section class="nt-section nt-field" id="notes-field" aria-labelledby="nt-field-title">
    <figure class="nt-field__photo" data-reveal>
      <?= Tpl::photo($s['aboutMain'], '(max-width: 860px) 80vw, 34vw', ['class' => 'frame']) ?>
      <?= $s['aboutSupport'] ? Tpl::photo($s['aboutSupport'], '140px', ['class' => 'nt-field__inset', 'alt' => '']) : '' ?>
    </figure>
    <article class="nt-specimen" data-reveal>
      <p class="nt-specimen__no">Field notes · No. 01</p>
      <p class="nt-eyebrow"><?= e(plain($c['about']['eyebrow'])) ?></p>
      <h2 class="nt-title" id="nt-field-title"><?= rich($c['about']['title']) ?></h2>
      <p class="nt-lead"><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
      <dl class="nt-tags">
<?php foreach ((array) $c['about']['facts'] as $f): ?>
        <div><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
      </dl>
    </article>
  </section>

  <!-- Seed packets -->
  <section class="nt-section nt-seeds" aria-labelledby="nt-seeds-title">
    <header class="nt-head" data-reveal>
      <p class="nt-eyebrow"><?= e(plain($c['craft']['kicker'])) ?></p>
      <h2 class="nt-title" id="nt-seeds-title"><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
      <p class="nt-lead"><?= e(plain($c['craft']['intro'])) ?></p>
    </header>
    <ol class="nt-packets" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
      <li class="nt-packet nt-packet--<?= $i % 3 ?>" data-reveal>
        <span class="nt-packet__flap" aria-hidden="true"></span>
        <?= $cp ? Tpl::photo($cp, '(max-width: 860px) 80vw, 26vw', ['class' => 'nt-packet__photo', 'alt' => '']) : '' ?>
        <p class="nt-packet__no">Seed no. <?= $i + 1 ?> <span aria-hidden="true"><?= e($item['emoji'] ?? '🌱') ?></span></p>
        <h3><?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <!-- Herbarium -->
  <section class="nt-section nt-herbarium" id="herbarium" aria-labelledby="nt-herb-title">
    <header class="nt-head nt-head--split">
      <div data-reveal>
        <p class="nt-eyebrow">The herbarium</p>
        <h2 class="nt-title" id="nt-herb-title"><?= rich($c['gallery']['title']) ?></h2>
      </div>
      <div data-reveal>
        <p class="nt-lead"><?= e(plain($c['gallery']['intro'])) ?></p>
        <div class="yd-filters nt-filters" data-yd-filters role="group" aria-label="Filter the herbarium"></div>
      </div>
    </header>
    <div class="nt-sheets" data-yd-gallery>
<?php foreach ($photos as $i => $p): $cat = $catLabel[$p['tags'][0] ?? ''] ?? 'Moments'; ?>
      <?= Tpl::shot($site, $p, $i, [
          'class' => 'nt-sheet',
          'sizes' => '(max-width: 600px) 46vw, (max-width: 1000px) 30vw, 22vw',
          'photoClass' => 'nt-sheet__photo',
          'like' => 'nt-like',
          'inner' => '<span class="nt-corner nt-corner--tl" aria-hidden="true"></span><span class="nt-corner nt-corner--br" aria-hidden="true"></span>',
          'caption' => '<span class="nt-label"><small>No. ' . sprintf('%03d', $i + 1) . ' · ' . e($cat) . '</small><strong>' . e($p['title']) . '</strong></span>',
      ]) ?>
<?php endforeach; ?>
    </div>
  </section>

  <?php Tpl::collabs($site, 'gallery', $cargs); ?>

  <!-- A clearing -->
  <section class="nt-clearing" aria-label="A quiet thought">
    <div class="nt-clearing__inner">
      <?= Tpl::photo($s['story'], '(max-width: 860px) 80vw, 36vw', ['class' => 'nt-clearing__photo']) ?>
      <blockquote class="nt-clearing__quote" data-reveal>
        <p><?= e(plain($c['story']['lineA'])) ?> <em><?= e(plain($c['story']['lineB'])) ?></em></p>
        <footer><?= Tpl::icon('leaf') ?> <?= e(plain($c['story']['caption'])) ?></footer>
      </blockquote>
    </div>
  </section>

  <?php Tpl::collabs($site, 'end', $cargs); ?>

  <!-- In the wild -->
  <section class="nt-section nt-wild" id="wild" aria-labelledby="nt-wild-title">
    <header class="nt-head nt-head--center" data-reveal>
      <p class="nt-eyebrow">In the wild</p>
      <h2 class="nt-title" id="nt-wild-title"><?= rich($c['social']['title']) ?></h2>
      <p class="nt-lead"><?= e(plain($c['social']['intro'])) ?></p>
    </header>
    <ul class="nt-leafcards" data-reveal-group>
<?php foreach ($socials as $soc): ?>
      <li class="nt-leafcard<?= $soc['featured'] ? ' is-featured' : '' ?>" data-reveal>
        <a class="nt-leafcard__link" <?= Tpl::ext($soc['url']) ?>><span class="nt-leafcard__icon"><?= Tpl::icon($soc['platform']) ?></span><span><b><?= e($soc['label']) ?></b><small><?= e($soc['handle']) ?></small></span></a>
        <?php if ($soc['line'] !== ''): ?><p class="nt-leafcard__line"><?= e($soc['line']) ?></p><?php endif; ?>
        <?= Tpl::qr($soc, 'nt-leafcard__qr') ?>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if ($notes): ?>
  <section class="nt-section nt-noteplot" id="note" aria-labelledby="note-title">
    <div class="nt-linen" data-reveal>
      <p class="nt-eyebrow"><?= Tpl::icon('leaf') ?> Plant a kind word</p>
      <h2 class="nt-title" id="note-title"><?= rich($c['note']['title']) ?></h2>
      <p class="nt-lead"><?= e(plain($c['note']['intro'])) ?></p>
      <?php Tpl::partial('note', ['site' => $site, 'variant' => 'natural']); ?>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="nt-foot">
  <p class="nt-eyebrow"><?= e(plain($c['footer']['kicker'])) ?></p>
  <h2 class="nt-foot__thanks"><?= rich($c['footer']['thanks']) ?></h2>
  <div class="nt-foot__love"><?= Tpl::like($site, 'site', 'Love this page', 'yd-like--big nt-love nt-love--big', 'Leave some love') ?></div>
  <ul class="nt-foot__social">
<?php foreach ($socials as $soc): ?>
    <li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li>
<?php endforeach; ?>
  </ul>
  <p class="nt-foot__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?> · <?= e(plain($id['tagline'])) ?> · <a href="#top">Back to the top ↑</a></p>
</footer>

<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
