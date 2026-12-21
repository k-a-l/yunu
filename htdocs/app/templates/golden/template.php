<?php
/**
 * Golden Hour — one evening, top to bottom. The sky behind the page turns from afternoon to
 * golden hour, dusk and night as you scroll, and the sun sets with it. Afternoon (about),
 * golden moments (a sliding row of postcards), dusk (what she does), night (a wish, postcards
 * to find her, a note). Expects $site, $tpl, $look, $preview.
 */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$notes = !empty($site['notes']['enabled']);
$collabs = Collabs::has($site);
$hours = ['Sunlight', 'Glow', 'Afterglow', 'Twilight'];
// The menu follows the page order; the Collaborations section sits where the dashboard puts it,
// with the hour of the evening that fits its place.
$nav = Collabs::arrange($site, ['afternoon', 'golden', 'dusk', 'collabs', 'night'], 'golden');
$navLabels = ['afternoon' => 'Afternoon', 'golden' => 'Golden hour', 'dusk' => 'Dusk', 'collabs' => 'Collabs', 'night' => 'Night'];
$hourAt = ['top' => 'Midday', 'hero' => 'Midday', 'gallery' => 'Late light', 'end' => 'Twilight'][Collabs::place($site)];
$cargs = ['variant' => 'golden', 'lead' => '<p class="gh-hour" data-reveal><span>' . $hourAt . '</span> {kicker}</p>'];
$styles = ['assets/themes/golden/style.css'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 860px) 80vw, 38vw']);
?>
<body class="gh" data-yd-scroll>
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>
<div class="gh-sky" aria-hidden="true"><i class="gh-sky__day"></i><i class="gh-sky__gold"></i><i class="gh-sky__dusk"></i><i class="gh-sky__night"></i><span class="gh-sun"></span><span class="gh-stars"></span></div>

<header class="gh-nav">
  <a class="gh-brand" href="#top"><span class="gh-brand__sun" aria-hidden="true"></span><?= e(plain($id['firstName'])) ?></a>
  <nav class="gh-links" id="gh-menu" aria-label="The evening">
<?php foreach ($nav as $k): ?>
    <a href="#<?= $k ?>"><?= e($navLabels[$k]) ?></a>
<?php endforeach; ?>
  </nav>
  <div class="gh-nav__end">
    <?= Tpl::like($site, 'site', 'Love this page', 'gh-love') ?>
    <?= Tpl::contactButton('gh-contact') ?>
    <button class="gh-burger" type="button" data-yd-menu aria-controls="gh-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
  </div>
</header>

<main id="main">
  <?php Tpl::collabs($site, 'top', $cargs); ?>

  <section class="gh-hero" id="top">
    <p class="gh-time" data-reveal>Golden hour · <?= e(plain($c['hero']['cover'])) ?></p>
    <h1 class="gh-name" data-reveal><span><?= e(plain($id['firstName'])) ?></span> <em><?= e(plain($id['lastName'])) ?></em></h1>
    <p class="gh-quote" data-reveal><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
    <figure class="gh-hero__art" data-reveal>
      <?= Tpl::photo($s['hero'], '(max-width: 860px) 80vw, 38vw', ['class' => 'frame gh-hero__photo', 'eager' => true]) ?>
      <figcaption><?= e(implode(' · ', array_map('plain', (array) $id['roles']))) ?></figcaption>
    </figure>
    <div class="gh-actions" data-reveal>
      <a class="yd-btn yd-btn--solid" href="#golden"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><?= Tpl::icon('arrow') ?></a>
      <?= Tpl::talk($site, 'yd-btn gh-btn-glass') ?>
    </div>
    <svg class="gh-hills" viewBox="0 0 1440 220" preserveAspectRatio="none" aria-hidden="true"><path d="M0 150c140-60 260-80 420-40s240 70 420 20 330-110 600-40v130H0Z"/><path class="gh-hills__front" d="M0 190c180-40 320-40 520-6s380 30 560-6 260-30 360-10v52H0Z"/></svg>
  </section>

  <?php Tpl::collabs($site, 'hero', $cargs); ?>

  <!-- Afternoon -->
  <section class="gh-section gh-afternoon" id="afternoon" aria-labelledby="gh-a-title">
    <p class="gh-hour" data-reveal><span>Afternoon</span> <?= e(plain($c['about']['eyebrow'])) ?></p>
    <div class="gh-afternoon__grid">
      <div class="gh-prints" data-reveal>
        <figure class="gh-print"><?= Tpl::photo($s['aboutMain'], '(max-width: 860px) 80vw, 34vw', ['class' => 'frame']) ?></figure>
        <?= $s['aboutSupport'] ? '<figure class="gh-print gh-print--small">' . Tpl::photo($s['aboutSupport'], '170px', ['alt' => '']) . '</figure>' : '' ?>
      </div>
      <div class="gh-glass" data-reveal>
        <h2 class="gh-title" id="gh-a-title"><?= rich($c['about']['title']) ?></h2>
        <p class="gh-lead"><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
        <dl class="gh-facts">
<?php foreach ((array) $c['about']['facts'] as $f): ?>
          <div><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
        </dl>
      </div>
    </div>
  </section>

  <!-- Golden hour: a sliding row of postcards -->
  <section class="gh-section gh-golden" id="golden" aria-labelledby="gh-g-title">
    <header class="gh-golden__head">
      <div>
        <p class="gh-hour" data-reveal><span>Golden hour</span> The gallery</p>
        <h2 class="gh-title" id="gh-g-title" data-reveal><?= rich($c['gallery']['title']) ?></h2>
      </div>
      <div>
        <p class="gh-lead" data-reveal><?= e(plain($c['gallery']['intro'])) ?></p>
        <div class="yd-filters gh-filters" data-yd-filters role="group" aria-label="Filter the photos"></div>
      </div>
    </header>
    <div class="gh-row">
      <div class="gh-row__track" data-yd-gallery data-yd-reel>
<?php foreach ($photos as $i => $p): ?>
        <?= Tpl::shot($site, $p, $i, [
            'class' => 'gh-card',
            'sizes' => '(max-width: 700px) 72vw, 340px',
            'reveal' => false,
            'like' => 'gh-like',
            'caption' => '<strong>' . e($p['title']) . '</strong><span>' . e($p['meta'] !== '' ? $p['meta'] : 'Golden hour') . '</span>',
        ]) ?>
<?php endforeach; ?>
      </div>
      <div class="gh-row__nav">
        <button class="gh-row__btn" type="button" data-reel-prev aria-label="Previous photos"><?= Tpl::icon('prev') ?></button>
        <button class="gh-row__btn" type="button" data-reel-next aria-label="Next photos"><?= Tpl::icon('arrow') ?></button>
      </div>
    </div>
  </section>

  <?php Tpl::collabs($site, 'gallery', $cargs); ?>

  <!-- Dusk -->
  <section class="gh-section gh-dusk" id="dusk" aria-labelledby="gh-d-title">
    <p class="gh-hour" data-reveal><span>Dusk</span> <?= e(plain($c['craft']['kicker'])) ?></p>
    <h2 class="gh-title gh-title--center" id="gh-d-title" data-reveal><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
    <p class="gh-lead gh-lead--center" data-reveal><?= e(plain($c['craft']['intro'])) ?></p>
    <ol class="gh-hours" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
      <li class="gh-hourcard gh-hourcard--<?= $i % 3 ?>" data-reveal>
        <?= $cp ? Tpl::photo($cp, '(max-width: 860px) 80vw, 26vw', ['class' => 'gh-hourcard__photo', 'alt' => '']) : '' ?>
        <p class="gh-hourcard__time"><?= e($hours[$i] ?? 'Glow') ?></p>
        <h3><?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <?php Tpl::collabs($site, 'end', $cargs); ?>

  <!-- Night -->
  <section class="gh-section gh-night" id="night" aria-labelledby="gh-n-title">
    <div class="gh-wish">
      <?= Tpl::photo($s['story'], '(max-width: 860px) 70vw, 30vw', ['class' => 'gh-wish__photo']) ?>
      <blockquote class="gh-wish__quote" data-reveal>
        <p><?= e(plain($c['story']['lineA'])) ?> <em><?= e(plain($c['story']['lineB'])) ?></em></p>
        <footer><?= e(plain($c['story']['caption'])) ?></footer>
      </blockquote>
      <div class="gh-wish__love" data-reveal><?= Tpl::like($site, 'site', 'Love this page', 'yd-like--big gh-love gh-love--big', 'Send some love') ?></div>
    </div>

    <p class="gh-hour gh-hour--light" data-reveal><span>Night</span> Stay in touch</p>
    <h2 class="gh-title gh-title--center gh-title--light" id="gh-n-title" data-reveal><?= rich($c['social']['title']) ?></h2>
    <p class="gh-lead gh-lead--center gh-lead--light" data-reveal><?= e(plain($c['social']['intro'])) ?></p>
    <ul class="gh-postcards" data-reveal-group>
<?php foreach ($socials as $i => $soc): ?>
      <li class="gh-postcard" data-reveal>
        <div class="gh-postcard__msg">
          <p class="gh-postcard__label"><?= Tpl::icon($soc['platform']) ?> <?= e($soc['label']) ?></p>
          <a class="gh-postcard__handle" <?= Tpl::ext($soc['url']) ?>><?= e($soc['handle']) ?></a>
          <?php if ($soc['line'] !== ''): ?><p class="gh-postcard__line"><?= e($soc['line']) ?></p><?php endif; ?>
        </div>
        <div class="gh-postcard__stamp"><?= Tpl::qr($soc, '', true) ?></div>
      </li>
<?php endforeach; ?>
    </ul>

<?php if ($notes): ?>
    <div class="gh-letter" id="note" data-reveal>
      <h2 class="gh-title" id="note-title"><?= rich($c['note']['title']) ?></h2>
      <p class="gh-lead"><?= e(plain($c['note']['intro'])) ?></p>
      <?php Tpl::partial('note', ['site' => $site, 'variant' => 'golden']); ?>
    </div>
<?php endif; ?>
  </section>
</main>

<footer class="gh-foot">
  <h2 class="gh-foot__thanks"><?= rich($c['footer']['thanks']) ?></h2>
  <p class="gh-foot__name"><?= e(plain($id['displayName'])) ?> — <?= e(plain($id['tagline'])) ?></p>
  <ul class="gh-foot__social">
<?php foreach ($socials as $soc): ?>
    <li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li>
<?php endforeach; ?>
  </ul>
  <p class="gh-foot__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?> · <a href="#top">Back to the afternoon ↑</a></p>
</footer>

<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
