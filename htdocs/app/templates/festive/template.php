<?php
/** Festive — bright & celebratory: marigold garlands, glowing diyos and rangoli colours. Expects $site, $tpl, $look, $preview. */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$featured = array_values(array_filter($socials, static fn ($x) => $x['featured']))[0] ?? ($socials[0] ?? null);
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
    <span class="fs-brand__name"><?= e(plain($id['firstName'])) ?></span>
  </a>
  <nav class="fs-links" id="fs-menu" aria-label="Primary">
    <a href="#about">About</a>
    <a href="#moments">Moments</a>
    <a href="#hello">Elsewhere</a>
<?php if (!empty($site['notes']['enabled'])): ?>
    <a href="#note">Leave a note</a>
<?php endif; ?>
  </nav>
  <?php if ($featured): ?><a class="yd-btn yd-btn--solid fs-nav__cta" <?= Tpl::ext($featured['url']) ?>><?= Tpl::icon($featured['platform']) ?><span>Follow</span></a><?php endif; ?>
  <button class="fs-burger" type="button" data-yd-menu aria-controls="fs-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
</header>

<main id="main">
  <section class="fs-hero" id="top">
    <header class="fs-hero__head">
      <p class="fs-eyebrow" data-reveal><?= Tpl::icon('diya') ?> <?= e(plain($c['hero']['eyebrow'])) ?></p>
      <h1 class="fs-name" data-reveal><span><?= e(plain($id['firstName'])) ?></span> <span><?= e(plain($id['lastName'])) ?></span></h1>
      <ul class="fs-roles" data-reveal>
<?php foreach ((array) $id['roles'] as $role): ?>
        <li><?= e(plain($role)) ?></li>
<?php endforeach; ?>
      </ul>
    </header>
    <p class="fs-quote" data-reveal><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
    <figure class="fs-hero__art">
      <?= $mandala('fs-mandala--hero') ?>
      <?= Tpl::photo($s['hero'], '(max-width: 1000px) 78vw, 400px', ['class' => 'frame fs-hero__photo', 'eager' => true]) ?>
      <?= $diyas(5, 'fs-diyas--hero') ?>
      <figcaption class="fs-caption"><?= Tpl::icon('camera') ?> <?= e(plain($c['hero']['cover'])) ?></figcaption>
    </figure>
    <div class="fs-hero__more" data-reveal>
      <p class="fs-sub"><?= e(plain($c['hero']['sub'])) ?></p>
      <div class="fs-actions">
        <a class="yd-btn yd-btn--solid" href="#moments"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><?= Tpl::icon('arrow') ?></a>
<?php if (!empty($site['companion']['enabled'])): ?>
        <button class="yd-btn fs-btn-soft" type="button" data-yd-talk><?= Tpl::icon('talk') ?><span>Talk to <?= e($site['companion']['name']) ?></span></button>
<?php else: ?>
        <a class="yd-btn fs-btn-soft" href="#hello"><span><?= e(plain($c['hero']['ctaSecondary'])) ?></span></a>
<?php endif; ?>
      </div>
    </div>
  </section>

  <div class="fs-phrases" aria-hidden="true">
    <div class="fs-phrases__track">
<?php for ($r = 0; $r < 2; $r++): foreach ((array) $c['phrases'] as $phrase): ?>
      <span><?= e(plain($phrase)) ?></span><?= Tpl::icon('diya') ?>
<?php endforeach; endfor; ?>
    </div>
  </div>

  <section class="fs-section fs-about" id="about" aria-labelledby="fs-about-title">
    <div class="fs-about__text">
      <p class="fs-eyebrow" data-reveal><?= e(plain($c['about']['eyebrow'])) ?></p>
      <h2 class="fs-title" id="fs-about-title" data-reveal><?= rich($c['about']['title']) ?></h2>
      <p class="fs-lead" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
      <dl class="fs-facts" data-reveal-group>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
        <div data-reveal><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
      </dl>
    </div>
    <div class="fs-about__art" data-reveal>
      <?= Tpl::photo($s['aboutMain'], '(max-width: 900px) 76vw, 36vw', ['class' => 'fs-arch']) ?>
<?php if ($s['aboutSupport']): ?>
      <?= Tpl::photo($s['aboutSupport'], '170px', ['class' => 'fs-medallion', 'alt' => '']) ?>
<?php endif; ?>
    </div>
  </section>

  <section class="fs-section fs-craft" aria-labelledby="fs-craft-title">
    <header class="fs-head" data-reveal>
      <p class="fs-eyebrow"><?= e(plain($c['craft']['kicker'])) ?></p>
      <h2 class="fs-title" id="fs-craft-title"><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
      <p class="fs-lead"><?= e(plain($c['craft']['intro'])) ?></p>
    </header>
    <ol class="fs-cards" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
      <li class="fs-card" data-reveal>
        <div class="fs-card__medal">
          <?= $cp ? Tpl::photo($cp, '110px', ['class' => 'fs-card__photo', 'alt' => '']) : '<span class="fs-card__photo"></span>' ?>
          <span class="fs-card__emoji" aria-hidden="true"><?= e($item['emoji'] ?? '✨') ?></span>
        </div>
        <h3><?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <section class="fs-section fs-gallery" id="moments" aria-labelledby="fs-gallery-title">
    <header class="fs-head" data-reveal>
      <p class="fs-eyebrow">Through every window</p>
      <h2 class="fs-title" id="fs-gallery-title"><?= rich($c['gallery']['title']) ?></h2>
      <p class="fs-lead"><?= e(plain($c['gallery']['intro'])) ?></p>
      <div class="yd-filters" data-yd-filters role="group" aria-label="Filter photos"></div>
    </header>
    <div class="fs-windows" data-yd-gallery>
<?php foreach ($photos as $i => $p): ?>
      <figure class="fs-win yd-gitem" data-photo="<?= $i ?>" data-tags="<?= e(implode(' ', $p['tags'])) ?>" tabindex="0" role="button" aria-label="Open photo: <?= e($p['title']) ?>" data-reveal>
        <?= Tpl::photo($p, '(max-width: 640px) 88vw, (max-width: 1000px) 44vw, 360px') ?>
        <button class="fs-love" type="button" data-yd-love="<?= e($p['uid']) ?>" aria-pressed="false" aria-label="Love “<?= e($p['title']) ?>”"><?= Tpl::icon('heart') ?></button>
        <figcaption><strong><?= e($p['title']) ?></strong><?php if ($p['meta'] !== ''): ?><small><?= e($p['meta']) ?></small><?php endif; ?></figcaption>
      </figure>
<?php endforeach; ?>
    </div>
  </section>

  <section class="fs-story" aria-label="A little story">
    <?= $mandala('fs-mandala--story') ?>
    <div class="fs-story__inner">
      <?= Tpl::photo($s['story'], '(max-width: 900px) 70vw, 360px', ['class' => 'frame fs-story__photo']) ?>
      <blockquote class="fs-story__quote" data-reveal>
        <p><?= e(plain($c['story']['lineA'])) ?><br><em><?= e(plain($c['story']['lineB'])) ?></em></p>
        <footer><?= Tpl::icon('camera') ?> <?= e(plain($c['story']['caption'])) ?></footer>
      </blockquote>
    </div>
    <?= $diyas(7, 'fs-diyas--story') ?>
  </section>

  <section class="fs-section fs-social" id="hello" aria-labelledby="fs-social-title">
    <header class="fs-head" data-reveal>
      <p class="fs-eyebrow">Stay in touch</p>
      <h2 class="fs-title" id="fs-social-title"><?= rich($c['social']['title']) ?></h2>
      <p class="fs-lead"><?= e(plain($c['social']['intro'])) ?></p>
    </header>
    <ul class="fs-greetings" data-reveal-group>
<?php foreach ($socials as $soc): ?>
      <li class="fs-greet<?= $soc['featured'] ? ' is-featured' : '' ?>" data-reveal>
        <div class="fs-greet__band"><span class="fs-greet__icon"><?= Tpl::icon($soc['platform']) ?></span></div>
        <a class="fs-greet__link" <?= Tpl::ext($soc['url']) ?>><strong><?= e($soc['label']) ?></strong><span><?= e($soc['handle']) ?></span></a>
        <?php if ($soc['line'] !== ''): ?><p class="fs-greet__line"><?= e($soc['line']) ?></p><?php endif; ?>
        <div class="yd-qr fs-greet__qr" data-yd-qr="<?= e($soc['url']) ?>" data-label="QR code for <?= e($soc['label']) ?>"></div>
        <div class="yd-qrtools">
          <button class="yd-mini" type="button" data-yd-copy="<?= e($soc['url']) ?>"><?= Tpl::icon('copy') ?> Copy</button>
          <button class="yd-mini" type="button" data-yd-qr-download="<?= e($soc['url']) ?>" data-name="<?= e($soc['label']) ?>"><?= Tpl::icon('download') ?> Save QR</button>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if (!empty($site['notes']['enabled'])): ?>
  <section class="fs-section fs-note" id="note" aria-labelledby="fs-note-title">
    <div class="fs-invite" data-reveal>
      <h2 class="fs-title" id="fs-note-title"><?= rich($c['note']['title']) ?></h2>
      <p class="fs-lead"><?= e(plain($c['note']['intro'])) ?></p>
      <?php Tpl::partial('note', ['site' => $site, 'variant' => 'festive']); ?>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="fs-footer">
  <?= $toran('fs-toran-foot', 'fs-toran--foot') ?>
  <div class="fs-footer__body">
    <p class="fs-eyebrow"><?= e(plain($c['footer']['kicker'])) ?></p>
    <h2 class="fs-footer__thanks"><?= rich($c['footer']['thanks']) ?></h2>
    <p class="fs-footer__name"><?= e(plain($id['displayName'])) ?> — <?= e(plain($id['tagline'])) ?></p>
    <ul class="fs-footer__social">
<?php foreach ($socials as $soc): ?>
      <li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li>
<?php endforeach; ?>
    </ul>
    <p class="fs-footer__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?>. All rights reserved. <a href="#top">Back to top ↑</a></p>
  </div>
</footer>
<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
