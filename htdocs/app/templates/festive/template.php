<?php
/**
 * Festive — a celebration. A marigold toran over a jharokha window with a turning rangoli,
 * a night band where visitors light the lamps one by one (and light one for her — the site
 * heart), a festival album in arched frames, rangoli cards, a lantern sky, invitation cards
 * and a greeting card for wishes. Expects $site, $tpl, $look, $preview.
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
$nav = Collabs::arrange($site, ['lamps', 'album', 'about', 'collabs', $notes ? 'note' : null], 'album');
$navLabels = ['lamps' => 'Light a lamp', 'album' => 'Album', 'about' => 'About', 'collabs' => 'Collabs', 'note' => 'Wishes'];
$cargs = ['variant' => 'festive'];
$first = plain($id['firstName']);
$deva = ['१', '२', '३', '४', '५', '६'];
$styles = ['assets/themes/festive/style.css'];
/* A rangoli mandala, drawn once per use as crisp SVG. */
$mandala = static function (string $class): string {
    $o = '<svg class="fs-mandala ' . $class . '" viewBox="-200 -200 400 400" aria-hidden="true"><g class="fs-m-dots">';
    for ($i = 0; $i < 48; $i++) {
        $a = deg2rad($i * 7.5);
        $o .= sprintf('<circle cx="%.1f" cy="%.1f" r="%s"/>', 186 * cos($a), 186 * sin($a), $i % 2 ? '2.4' : '3.6');
    }
    $o .= '</g><circle class="fs-m-ring" r="168"/><g class="fs-m-petals">';
    for ($i = 0; $i < 16; $i++) {
        $o .= '<ellipse rx="21" ry="50" cy="-120" transform="rotate(' . ($i * 22.5) . ')"/>';
    }
    $o .= '</g><g class="fs-m-petals2">';
    for ($i = 0; $i < 16; $i++) {
        $o .= '<ellipse rx="12" ry="30" cy="-104" transform="rotate(' . ($i * 22.5 + 11.25) . ')"/>';
    }
    return $o . '</g><circle class="fs-m-ring" r="78"/></svg>';
};
/* A marigold-and-mango-leaf toran, the garland hung over doorways for festivals. */
$toran = static fn (string $pid, string $class = ''): string => '<svg class="fs-toran ' . $class . '" width="100%" height="64" aria-hidden="true"><defs>'
    . '<pattern id="' . $pid . '" width="96" height="64" patternUnits="userSpaceOnUse">'
    . '<path class="fs-t-leaf" d="M24 16c-9 9-9 22 0 32 9-10 9-23 0-32Z"/><path class="fs-t-vein" d="M24 19v26"/>'
    . '<path class="fs-t-leaf" d="M72 16c-9 9-9 22 0 32 9-10 9-23 0-32Z"/><path class="fs-t-vein" d="M72 19v26"/>'
    . '<g class="fs-t-strand"><circle class="fs-t-m2" cx="48" cy="30" r="6.5"/><circle class="fs-t-m1" cx="48" cy="43" r="6"/><circle class="fs-t-m3" cx="48" cy="55" r="5.5"/></g>'
    . '<g class="fs-t-strand"><circle class="fs-t-m1" cx="0" cy="30" r="6.5"/><circle class="fs-t-m2" cx="0" cy="43" r="6"/><circle class="fs-t-m3" cx="0" cy="55" r="5.5"/></g>'
    . '<g class="fs-t-strand"><circle class="fs-t-m1" cx="96" cy="30" r="6.5"/><circle class="fs-t-m2" cx="96" cy="43" r="6"/><circle class="fs-t-m3" cx="96" cy="55" r="5.5"/></g>'
    . '<g class="fs-t-m1"><circle cx="12" cy="12" r="11.5"/><circle class="fs-t-ruff" cx="12" cy="12" r="7.5"/></g>'
    . '<g class="fs-t-m2"><circle cx="36" cy="12" r="11.5"/><circle class="fs-t-ruff" cx="36" cy="12" r="7.5"/></g>'
    . '<g class="fs-t-m1"><circle cx="60" cy="12" r="11.5"/><circle class="fs-t-ruff" cx="60" cy="12" r="7.5"/></g>'
    . '<g class="fs-t-m3"><circle cx="84" cy="12" r="11.5"/><circle class="fs-t-ruff" cx="84" cy="12" r="7.5"/></g>'
    . '</pattern></defs><rect width="100%" height="64" fill="url(#' . $pid . ')"/></svg>';
$diyas = static fn (int $n, string $class): string => '<div class="fs-diyas ' . $class . '" aria-hidden="true">' . str_repeat('<span class="fs-diya"><i></i></span>', $n) . '</div>';
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 1000px) 78vw, 400px']);
?>
<body class="fs">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>
<?= $toran('fs-toran-top') ?>

<header class="fs-nav">
  <a class="fs-brand" href="#top" aria-label="<?= e(plain($id['displayName'])) ?> — back to top">
    <span class="fs-brand__mark"><?= Tpl::icon('diya') ?></span>
    <span class="fs-brand__name"><?= e($first) ?></span>
  </a>
  <nav class="fs-links" id="fs-menu" aria-label="Primary">
<?php foreach ($nav as $k): ?>
    <a href="#<?= $k ?>"><?= e($navLabels[$k]) ?></a>
<?php endforeach; ?>
  </nav>
  <div class="fs-nav__end">
    <?= Tpl::contactButton('fs-contact') ?>
    <button class="fs-burger" type="button" data-yd-menu aria-controls="fs-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
  </div>
</header>

<main id="main">
  <?php Tpl::collabs($site, 'top', $cargs); ?>

  <!-- The jharokha window -->
  <section class="fs-hero" id="top">
    <p class="fs-eyebrow" data-reveal><?= Tpl::icon('diya') ?> <?= e(plain($c['hero']['eyebrow'])) ?></p>
    <h1 class="fs-name" data-reveal><?= e(plain($id['displayName'])) ?></h1>
    <ul class="fs-roles" data-reveal>
<?php foreach ((array) $id['roles'] as $role): ?>
      <li><?= e(plain($role)) ?></li>
<?php endforeach; ?>
    </ul>
    <figure class="fs-window" data-reveal>
      <?= $mandala('fs-mandala--hero') ?>
      <?= Tpl::photo($s['hero'], '(max-width: 1000px) 78vw, 400px', ['class' => 'frame fs-hero__photo', 'eager' => true]) ?>
      <?= $diyas(5, 'fs-diyas--hero') ?>
      <figcaption class="fs-caption"><?= Tpl::icon('flower') ?> <?= e(plain($c['hero']['cover'])) ?></figcaption>
    </figure>
    <p class="fs-quote" data-reveal><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
    <div class="fs-actions" data-reveal>
      <a class="yd-btn yd-btn--solid" href="#lamps"><span>Light a lamp</span><?= Tpl::icon('diya') ?></a>
      <a class="yd-btn fs-btn-soft" href="#album"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><?= Tpl::icon('arrow') ?></a>
    </div>
  </section>

  <div class="fs-phrases" aria-hidden="true">
    <div class="fs-phrases__track">
<?php for ($r = 0; $r < 2; $r++): foreach ((array) $c['phrases'] as $phrase): ?>
      <span><?= e(plain($phrase)) ?></span><?= Tpl::icon('flower') ?>
<?php endforeach; endfor; ?>
    </div>
  </div>

  <?php Tpl::collabs($site, 'hero', $cargs); ?>

  <!-- Light the lamps -->
  <section class="fs-night" id="lamps" aria-labelledby="fs-lamps-title">
    <div class="fs-night__inner">
      <p class="fs-eyebrow fs-eyebrow--light"><?= Tpl::icon('sparkle') ?> A little ritual</p>
      <h2 class="fs-title fs-title--light" id="fs-lamps-title">Light the <em>lamps.</em></h2>
      <p class="fs-lead fs-lead--light">Tap each lamp to light it — when every one is glowing, flowers fall. Then light one for <?= e($first) ?>: it counts as a heart for this page.</p>
      <div class="fs-lamps" data-yd-diyas role="group" aria-label="Lamps to light">
<?php for ($l = 1; $l <= 7; $l++): ?>
        <button class="fs-lamp" type="button" data-diya aria-pressed="false" aria-label="Lamp <?= $l ?>"><span class="fs-diya"><i></i></span></button>
<?php endfor; ?>
      </div>
      <p class="fs-lamps__out" data-diyas-out aria-live="polite">0 of 7 lamps lit</p>
      <div class="fs-bigdiya"><?= Tpl::like($site, 'site', 'Light a diyo for ' . $first, 'yd-like--big fs-light', 'Light a diyo for ' . $first) ?></div>
    </div>
  </section>

  <!-- Festival album -->
  <section class="fs-section fs-album" id="album" aria-labelledby="fs-album-title">
    <header class="fs-head">
      <p class="fs-eyebrow" data-reveal><?= Tpl::icon('camera') ?> The festival album</p>
      <h2 class="fs-title" id="fs-album-title" data-reveal><?= rich($c['gallery']['title']) ?></h2>
      <p class="fs-lead" data-reveal><?= e(plain($c['gallery']['intro'])) ?></p>
      <div class="yd-filters" data-yd-filters role="group" aria-label="Filter the album"></div>
    </header>
    <div class="fs-frames" data-yd-gallery>
<?php foreach ($photos as $i => $p): ?>
      <?= Tpl::shot($site, $p, $i, [
          'class' => 'fs-framed fs-framed--' . ($i % 3),
          'sizes' => '(max-width: 600px) 46vw, (max-width: 1000px) 30vw, 24vw',
          'photoClass' => 'fs-framed__photo',
          'like' => 'fs-like',
          'inner' => '<span class="fs-framed__garland" aria-hidden="true"></span>',
      ]) ?>
<?php endforeach; ?>
    </div>
  </section>

  <?php Tpl::collabs($site, 'gallery', $cargs); ?>

  <!-- About: two windows and rangoli tiles -->
  <section class="fs-section fs-about" id="about" aria-labelledby="fs-about-title">
    <div class="fs-about__art" data-reveal>
      <?= Tpl::photo($s['aboutMain'], '(max-width: 900px) 70vw, 30vw', ['class' => 'fs-arch']) ?>
      <?= $s['aboutSupport'] ? Tpl::photo($s['aboutSupport'], '140px', ['class' => 'fs-medallion', 'alt' => '']) : '' ?>
    </div>
    <div>
      <p class="fs-eyebrow" data-reveal><?= Tpl::icon('flower') ?> <?= e(plain($c['about']['eyebrow'])) ?></p>
      <h2 class="fs-title" id="fs-about-title" data-reveal><?= rich($c['about']['title']) ?></h2>
      <p class="fs-lead" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
      <dl class="fs-tiles" data-reveal-group>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
        <div data-reveal><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
      </dl>
    </div>
  </section>

  <section class="fs-section" aria-labelledby="fs-craft-title">
    <header class="fs-head">
      <p class="fs-eyebrow" data-reveal><?= Tpl::icon('sparkle') ?> <?= e(plain($c['craft']['kicker'])) ?></p>
      <h2 class="fs-title" id="fs-craft-title" data-reveal><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
      <p class="fs-lead" data-reveal><?= e(plain($c['craft']['intro'])) ?></p>
    </header>
    <ol class="fs-cards" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): ?>
      <li class="fs-card" data-reveal>
        <span class="fs-card__num" aria-hidden="true"><?= $deva[$i] ?? $i + 1 ?></span>
        <span class="fs-card__emoji" aria-hidden="true"><?= e($item['emoji'] ?? '✨') ?></span>
        <h3><?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <!-- Lantern sky -->
  <section class="fs-sky" aria-label="A thought">
    <div class="fs-lanterns" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>
    <?= $mandala('fs-mandala--story') ?>
    <div class="fs-sky__inner">
      <?= Tpl::photo($s['story'], '(max-width: 900px) 72vw, 30vw', ['class' => 'frame fs-sky__photo']) ?>
      <blockquote class="fs-sky__quote" data-reveal>
        <p><?= e(plain($c['story']['lineA'])) ?> <em><?= e(plain($c['story']['lineB'])) ?></em></p>
        <footer><?= Tpl::icon('camera') ?> <?= e(plain($c['story']['caption'])) ?></footer>
      </blockquote>
    </div>
    <?= $diyas(9, 'fs-diyas--story') ?>
  </section>

  <?php Tpl::collabs($site, 'end', $cargs); ?>

  <!-- Invitation cards -->
  <section class="fs-section fs-invites" id="hello" aria-labelledby="fs-hello-title">
    <header class="fs-head">
      <p class="fs-eyebrow" data-reveal><?= Tpl::icon('heart') ?> You’re invited</p>
      <h2 class="fs-title" id="fs-hello-title" data-reveal><?= rich($c['social']['title']) ?></h2>
      <p class="fs-lead" data-reveal><?= e(plain($c['social']['intro'])) ?></p>
    </header>
    <ul class="fs-invitecards" data-reveal-group>
<?php foreach ($socials as $i => $soc): ?>
      <li class="fs-invite fs-invite--<?= $i % 3 ?><?= $soc['featured'] ? ' is-featured' : '' ?>" data-reveal>
        <p class="fs-invite__top"><?= Tpl::icon($soc['platform']) ?> <?= e($soc['label']) ?></p>
        <a class="fs-invite__handle" <?= Tpl::ext($soc['url']) ?>><?= e($soc['handle']) ?></a>
        <?php if ($soc['line'] !== ''): ?><p class="fs-invite__line"><?= e($soc['line']) ?></p><?php endif; ?>
        <?= Tpl::qr($soc, 'fs-invite__qr') ?>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if ($notes): ?>
  <section class="fs-section fs-wishes" id="note" aria-labelledby="note-title">
    <div class="fs-greeting" data-reveal>
      <?= $mandala('fs-mandala--card') ?>
      <p class="fs-eyebrow"><?= Tpl::icon('note') ?> Send your wishes</p>
      <h2 class="fs-title" id="note-title"><?= rich($c['note']['title']) ?></h2>
      <p class="fs-lead"><?= e(plain($c['note']['intro'])) ?></p>
      <?php Tpl::partial('note', ['site' => $site, 'variant' => 'festive']); ?>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="fs-foot">
  <?= $toran('fs-toran-foot', 'fs-toran--foot') ?>
  <div class="fs-foot__inner">
    <p class="fs-eyebrow"><?= e(plain($c['footer']['kicker'])) ?></p>
    <h2 class="fs-foot__thanks"><?= rich($c['footer']['thanks']) ?></h2>
    <?= $diyas(3, 'fs-diyas--foot') ?>
    <ul class="fs-foot__social">
<?php foreach ($socials as $soc): ?>
      <li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li>
<?php endforeach; ?>
    </ul>
    <p class="fs-foot__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?> · <?= e(plain($id['tagline'])) ?> · <a href="#top">Back to top ↑</a></p>
  </div>
</footer>

<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
