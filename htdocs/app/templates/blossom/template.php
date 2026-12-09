<?php
/** Blossom — sweet & playful. Expects $site, $tpl, $look, $preview. */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$featured = array_values(array_filter($socials, static fn ($x) => $x['featured']))[0] ?? ($socials[0] ?? null);
$indexOf = array_flip(array_map(static fn ($p) => $p['uid'], $photos));
$styles = ['assets/themes/blossom/style.css'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 860px) 82vw, 40vw']);
?>
<body class="bl">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>
<div class="bl-blobs" aria-hidden="true"><i></i><i></i><i></i></div>

<header class="bl-nav">
  <a class="bl-brand" href="#top" aria-label="<?= e(plain($id['displayName'])) ?> — back to top">
    <span class="bl-brand__mark"><?= Tpl::icon('heart') ?></span>
    <span class="bl-brand__name"><?= e(plain($id['firstName'])) ?></span>
  </a>
  <nav class="bl-links" id="bl-menu" aria-label="Primary">
    <a href="#about">About</a>
    <a href="#moments">Moments</a>
    <a href="#hello">Say hello</a>
<?php if (!empty($site['notes']['enabled'])): ?>
    <a href="#note">Leave a note</a>
<?php endif; ?>
  </nav>
  <?php if ($featured): ?><a class="yd-btn yd-btn--solid bl-nav__cta" <?= Tpl::ext($featured['url']) ?>><?= Tpl::icon($featured['platform']) ?><span>Follow</span></a><?php endif; ?>
  <button class="bl-burger" type="button" data-yd-menu aria-controls="bl-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
</header>

<main id="main">
  <!-- Hero -->
  <section class="bl-hero" id="top">
    <div class="bl-hero__copy">
      <p class="bl-sticker" data-reveal><?= Tpl::icon('flower') ?> <?= e(plain($c['hero']['eyebrow'])) ?></p>
      <h1 class="bl-name" data-reveal>
        <span class="bl-name__first"><?= e(plain($id['firstName'])) ?></span>
        <span class="bl-name__last"><?= e(plain($id['lastName'])) ?></span>
      </h1>
      <ul class="bl-roles" data-reveal>
<?php foreach ((array) $id['roles'] as $i => $role): ?>
        <li class="bl-role bl-role--<?= $i % 3 ?>"><?= e(plain($role)) ?></li>
<?php endforeach; ?>
      </ul>
      <blockquote class="bl-quote" data-reveal>
        <p><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
      </blockquote>
      <p class="bl-sub" data-reveal><?= e(plain($c['hero']['sub'])) ?></p>
      <div class="bl-actions" data-reveal>
        <a class="yd-btn yd-btn--solid" href="#moments"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><?= Tpl::icon('arrow') ?></a>
<?php if (!empty($site['companion']['enabled'])): ?>
        <button class="yd-btn bl-btn-soft" type="button" data-yd-talk><?= Tpl::icon('talk') ?><span>Talk to <?= e($site['companion']['name']) ?></span></button>
<?php else: ?>
        <a class="yd-btn bl-btn-soft" href="#hello"><span><?= e(plain($c['hero']['ctaSecondary'])) ?></span></a>
<?php endif; ?>
      </div>
    </div>

    <figure class="bl-hero__art" data-yd-hearts>
      <div class="bl-hero__ring" aria-hidden="true"></div>
      <?= Tpl::photo($s['hero'], '(max-width: 860px) 82vw, 40vw', ['class' => 'frame bl-hero__photo', 'eager' => true]) ?>
<?php if ($s['aboutSupport']): ?>
      <?= Tpl::photo($s['aboutSupport'], '160px', ['class' => 'bl-hero__polaroid', 'alt' => '']) ?>
<?php endif; ?>
      <span class="bl-float bl-float--a" aria-hidden="true"><?= Tpl::icon('sparkle') ?></span>
      <span class="bl-float bl-float--b" aria-hidden="true"><?= Tpl::icon('heart') ?></span>
      <span class="bl-float bl-float--c" aria-hidden="true"><?= Tpl::icon('star') ?></span>
      <figcaption class="bl-tag"><?= Tpl::icon('camera') ?> <?= e(plain($c['hero']['cover'])) ?></figcaption>
    </figure>
  </section>

  <!-- Ribbon -->
  <div class="bl-ribbon" aria-hidden="true">
    <div class="bl-ribbon__track">
<?php for ($r = 0; $r < 2; $r++): foreach ((array) $c['phrases'] as $phrase): ?>
      <span><?= e(plain($phrase)) ?></span><?= Tpl::icon('flower') ?>
<?php endforeach; endfor; ?>
    </div>
  </div>

  <!-- About -->
  <section class="bl-section bl-about" id="about">
    <div class="bl-about__art" data-reveal>
      <?= Tpl::photo($s['aboutMain'], '(max-width: 860px) 80vw, 34vw', ['class' => 'frame bl-about__main']) ?>
      <span class="bl-about__badge" aria-hidden="true"><?= Tpl::icon('heart') ?></span>
    </div>
    <div class="bl-about__text">
      <p class="bl-eyebrow" data-reveal><?= e(plain($c['about']['eyebrow'])) ?></p>
      <h2 class="bl-title" data-reveal><?= rich($c['about']['title']) ?></h2>
      <p class="bl-lead" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
      <ul class="bl-facts" data-reveal-group>
<?php foreach ((array) $c['about']['facts'] as $i => $fact): ?>
        <li class="bl-fact bl-fact--<?= $i % 4 ?>" data-reveal><span><?= e(plain($fact['label'])) ?></span><strong><?= e(plain($fact['value'])) ?></strong></li>
<?php endforeach; ?>
<?php if ($featured): ?>
        <li class="bl-fact bl-fact--link" data-reveal><span><?= e($featured['label']) ?></span><a <?= Tpl::ext($featured['url']) ?>><?= e($featured['handle']) ?></a></li>
<?php endif; ?>
      </ul>
    </div>
  </section>

  <!-- Craft -->
  <section class="bl-section bl-craft" aria-labelledby="craft-title">
    <header class="bl-head" data-reveal>
      <p class="bl-eyebrow"><?= e(plain($c['craft']['kicker'])) ?></p>
      <h2 class="bl-title" id="craft-title"><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
      <p class="bl-lead"><?= e(plain($c['craft']['intro'])) ?></p>
    </header>
    <ol class="bl-cards" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
      <li class="bl-card bl-card--<?= $i % 3 ?>" data-reveal>
        <div class="bl-card__top">
          <span class="bl-card__emoji" aria-hidden="true"><?= e($item['emoji'] ?? '✨') ?></span>
          <?= $cp ? Tpl::photo($cp, '96px', ['class' => 'bl-card__thumb', 'alt' => '']) : '' ?>
        </div>
        <h3><?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <!-- Gallery -->
  <section class="bl-section bl-gallery" id="moments" aria-labelledby="gallery-title">
    <header class="bl-head bl-head--split">
      <div data-reveal>
        <p class="bl-eyebrow">The gallery</p>
        <h2 class="bl-title" id="gallery-title"><?= rich($c['gallery']['title']) ?></h2>
      </div>
      <div data-reveal>
        <p class="bl-lead"><?= e(plain($c['gallery']['intro'])) ?></p>
        <div class="yd-filters" data-yd-filters role="group" aria-label="Filter photos"></div>
      </div>
    </header>
    <div class="bl-masonry" data-yd-gallery data-masonry>
<?php foreach ($photos as $i => $p): ?>
      <figure class="bl-shot yd-gitem" data-photo="<?= $i ?>" data-tags="<?= e(implode(' ', $p['tags'])) ?>" tabindex="0" role="button" aria-label="Open photo: <?= e($p['title']) ?>" data-reveal>
        <?= Tpl::photo($p, '(max-width: 600px) 92vw, (max-width: 1000px) 46vw, 31vw', ['style' => 'aspect-ratio:' . $p['w'] . '/' . $p['h']]) ?>
        <button class="bl-love" type="button" data-yd-love="<?= e($p['uid']) ?>" aria-pressed="false" aria-label="Love “<?= e($p['title']) ?>”"><?= Tpl::icon('heart') ?></button>
        <figcaption><strong><?= e($p['title']) ?></strong><?php if ($p['meta'] !== ''): ?><span><?= e($p['meta']) ?></span><?php endif; ?></figcaption>
      </figure>
<?php endforeach; ?>
    </div>
  </section>

  <!-- Story -->
  <section class="bl-story" aria-label="A little story">
    <div class="bl-story__inner">
      <?= Tpl::photo($s['story'], '(max-width: 860px) 70vw, 30vw', ['class' => 'frame bl-story__photo']) ?>
      <blockquote class="bl-story__quote" data-reveal>
        <p><?= e(plain($c['story']['lineA'])) ?><br><em><?= e(plain($c['story']['lineB'])) ?></em></p>
        <svg class="bl-squiggle" viewBox="0 0 300 24" aria-hidden="true"><path d="M4 14c26-14 44 10 70-2s46-12 72 0 46 12 72 0 46-12 78 2" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
        <footer><?= Tpl::icon('camera') ?> <?= e(plain($c['story']['caption'])) ?></footer>
      </blockquote>
    </div>
  </section>

  <!-- Social -->
  <section class="bl-section bl-social" id="hello" aria-labelledby="social-title">
    <header class="bl-head" data-reveal>
      <p class="bl-eyebrow">Stay in touch</p>
      <h2 class="bl-title" id="social-title"><?= rich($c['social']['title']) ?></h2>
      <p class="bl-lead"><?= e(plain($c['social']['intro'])) ?></p>
    </header>
    <ul class="bl-socials" data-reveal-group>
<?php foreach ($socials as $i => $soc): ?>
      <li class="bl-soc bl-soc--<?= $i % 3 ?><?= $soc['featured'] ? ' is-featured' : '' ?>" data-reveal>
        <a class="bl-soc__link" <?= Tpl::ext($soc['url']) ?>>
          <span class="bl-soc__icon"><?= Tpl::icon($soc['platform']) ?></span>
          <span class="bl-soc__text"><strong><?= e($soc['label']) ?></strong><span><?= e($soc['handle']) ?></span></span>
          <?= Tpl::icon('arrow-out', 'bl-soc__go') ?>
        </a>
        <?php if ($soc['line'] !== ''): ?><p class="bl-soc__line"><?= e($soc['line']) ?></p><?php endif; ?>
        <div class="yd-qr bl-soc__qr" data-yd-qr="<?= e($soc['url']) ?>" data-label="QR code for <?= e($soc['label']) ?>"></div>
        <div class="yd-qrtools">
          <button class="yd-mini" type="button" data-yd-copy="<?= e($soc['url']) ?>"><?= Tpl::icon('copy') ?> Copy</button>
          <button class="yd-mini" type="button" data-yd-qr-download="<?= e($soc['url']) ?>" data-name="<?= e($soc['label']) ?>"><?= Tpl::icon('download') ?> Save QR</button>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if (!empty($site['notes']['enabled'])): ?>
  <!-- Note -->
  <section class="bl-section bl-note" id="note" aria-labelledby="note-title">
    <div class="bl-envelope" data-reveal>
      <span class="bl-envelope__stamp" aria-hidden="true"><?= Tpl::icon('flower') ?></span>
      <h2 class="bl-title" id="note-title"><?= rich($c['note']['title']) ?></h2>
      <p class="bl-lead"><?= e(plain($c['note']['intro'])) ?></p>
      <?php Tpl::partial('note', ['site' => $site, 'variant' => 'blossom']); ?>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="bl-footer">
  <p class="bl-eyebrow"><?= e(plain($c['footer']['kicker'])) ?></p>
  <h2 class="bl-footer__thanks"><?= rich($c['footer']['thanks']) ?></h2>
  <p class="bl-footer__name"><?= e(plain($id['displayName'])) ?></p>
  <p class="bl-footer__tag"><?= e(plain($id['tagline'])) ?></p>
  <ul class="bl-footer__social">
<?php foreach ($socials as $soc): ?>
    <li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li>
<?php endforeach; ?>
  </ul>
  <p class="bl-footer__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?>. All rights reserved. <a href="#top">Back to top ↑</a></p>
</footer>

<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
