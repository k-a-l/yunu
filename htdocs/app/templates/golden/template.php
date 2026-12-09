<?php
/** Golden Hour — warm & romantic: sunset light, light leaks, postcards and sun-faded prints. Expects $site, $tpl, $look, $preview. */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$featured = array_values(array_filter($socials, static fn ($x) => $x['featured']))[0] ?? ($socials[0] ?? null);
$styles = ['assets/themes/golden/style.css'];
$roman = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];
$ring = static fn (string $pid, string $text, string $class): string => '<svg class="' . $class . '" viewBox="0 0 120 120" aria-hidden="true"><defs><path id="' . $pid . '" d="M60 60m-42 0a42 42 0 1 1 84 0a42 42 0 1 1-84 0"/></defs>'
    . '<circle cx="60" cy="60" r="56"/><circle cx="60" cy="60" r="30"/><text><textPath href="#' . $pid . '">' . e($text) . '</textPath></text><use href="#i-sun" x="45" y="45" width="30" height="30"/></svg>';
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 900px) 80vw, 430px']);
?>
<body class="gh">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>

<header class="gh-nav">
  <a class="gh-brand" href="#top" aria-label="<?= e(plain($id['displayName'])) ?> — back to top"><?= Tpl::icon('sun') ?><span><?= e(plain($id['firstName'])) ?></span></a>
  <nav class="gh-links" id="gh-menu" aria-label="Primary">
    <a href="#about">About</a>
    <a href="#moments">Moments</a>
    <a href="#hello">Elsewhere</a>
<?php if (!empty($site['notes']['enabled'])): ?>
    <a href="#note">Leave a note</a>
<?php endif; ?>
  </nav>
  <?php if ($featured): ?><a class="yd-btn gh-nav__cta" <?= Tpl::ext($featured['url']) ?>><?= Tpl::icon($featured['platform']) ?><span>Follow</span></a><?php endif; ?>
  <button class="gh-burger" type="button" data-yd-menu aria-controls="gh-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
</header>

<main id="main">
  <section class="gh-hero" id="top">
    <div class="gh-hero__inner">
      <div class="gh-hero__copy">
        <p class="gh-eyebrow" data-reveal><?= Tpl::icon('sun') ?> <?= e(plain($c['hero']['eyebrow'])) ?></p>
        <h1 class="gh-name" data-reveal><span><?= e(plain($id['firstName'])) ?></span> <em><?= e(plain($id['lastName'])) ?></em></h1>
        <p class="gh-roles" data-reveal><?= e(implode(' · ', array_map('plain', (array) $id['roles']))) ?></p>
        <p class="gh-quote" data-reveal><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
        <p class="gh-sub" data-reveal><?= e(plain($c['hero']['sub'])) ?></p>
        <div class="gh-actions" data-reveal>
          <a class="yd-btn yd-btn--solid" href="#moments"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><?= Tpl::icon('arrow') ?></a>
<?php if (!empty($site['companion']['enabled'])): ?>
          <button class="yd-btn gh-btn-line" type="button" data-yd-talk><?= Tpl::icon('talk') ?><span>Talk to <?= e($site['companion']['name']) ?></span></button>
<?php else: ?>
          <a class="yd-btn gh-btn-line" href="#hello"><span><?= e(plain($c['hero']['ctaSecondary'])) ?></span></a>
<?php endif; ?>
        </div>
      </div>
      <figure class="gh-hero__art">
        <div class="gh-sun" aria-hidden="true"></div>
        <?= Tpl::photo($s['hero'], '(max-width: 900px) 80vw, 430px', ['class' => 'frame gh-hero__photo', 'eager' => true]) ?>
        <figcaption class="gh-caption"><?= Tpl::icon('camera') ?> <?= e(plain($c['hero']['cover'])) ?></figcaption>
      </figure>
    </div>
    <svg class="gh-hills" viewBox="0 0 1440 170" preserveAspectRatio="none" aria-hidden="true">
      <path class="gh-hills__a" d="M0 92C160 40 300 52 450 84s300 40 470-8 330-46 520 14v80H0Z"/>
      <path class="gh-hills__b" d="M0 120c190-44 380-46 560-8s360 32 540-4 250-26 340-6v68H0Z"/>
      <path class="gh-hills__c" d="M0 150c240-26 470-28 720-6s480 22 720-4v30H0Z"/>
    </svg>
  </section>

  <div class="gh-phrases" aria-hidden="true">
    <div class="gh-phrases__track">
<?php for ($r = 0; $r < 2; $r++): foreach ((array) $c['phrases'] as $phrase): ?>
      <span><?= e(plain($phrase)) ?></span><?= Tpl::icon('sun') ?>
<?php endforeach; endfor; ?>
    </div>
  </div>

  <section class="gh-section gh-about" id="about" aria-labelledby="gh-about-title">
    <div class="gh-about__art" data-reveal>
      <div class="gh-postcard"><?= Tpl::photo($s['aboutMain'], '(max-width: 900px) 80vw, 40vw', ['class' => 'gh-postcard__photo']) ?></div>
<?php if ($s['aboutSupport']): ?>
      <div class="gh-stamp"><?= Tpl::photo($s['aboutSupport'], '150px', ['alt' => '']) ?></div>
<?php endif; ?>
      <?= $ring('gh-ring-a', 'GOLDEN HOUR ✦ ' . mb_strtoupper(plain($id['firstName'])) . ' ✦ ', 'gh-postmark') ?>
    </div>
    <div class="gh-about__text">
      <p class="gh-eyebrow" data-reveal><?= e(plain($c['about']['eyebrow'])) ?></p>
      <h2 class="gh-title" id="gh-about-title" data-reveal><?= rich($c['about']['title']) ?></h2>
      <p class="gh-lead" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
      <dl class="gh-leaders" data-reveal-group>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
        <div data-reveal><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
      </dl>
    </div>
  </section>

  <section class="gh-section gh-craft" aria-labelledby="gh-craft-title">
    <header class="gh-head" data-reveal>
      <p class="gh-eyebrow"><?= e(plain($c['craft']['kicker'])) ?></p>
      <h2 class="gh-title" id="gh-craft-title"><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
      <p class="gh-lead"><?= e(plain($c['craft']['intro'])) ?></p>
    </header>
    <ol class="gh-crafts" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
      <li class="gh-crafts__item" data-reveal>
        <span class="gh-numeral" aria-hidden="true"><?= $roman[$i] ?? ($i + 1) ?>.</span>
        <?= $cp ? Tpl::photo($cp, '120px', ['class' => 'gh-crafts__photo', 'alt' => '']) : '<span class="gh-crafts__photo"></span>' ?>
        <h3><span aria-hidden="true"><?= e($item['emoji'] ?? '✨') ?></span> <?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <section class="gh-section gh-gallery" id="moments" aria-labelledby="gh-gallery-title">
    <header class="gh-head gh-head--split">
      <div data-reveal>
        <p class="gh-eyebrow">Sun-kissed prints</p>
        <h2 class="gh-title" id="gh-gallery-title"><?= rich($c['gallery']['title']) ?></h2>
      </div>
      <div data-reveal>
        <p class="gh-lead"><?= e(plain($c['gallery']['intro'])) ?></p>
        <div class="yd-filters" data-yd-filters role="group" aria-label="Filter photos"></div>
      </div>
    </header>
    <div class="gh-prints" data-yd-gallery>
<?php foreach ($photos as $i => $p): ?>
      <figure class="gh-print yd-gitem" data-photo="<?= $i ?>" data-tags="<?= e(implode(' ', $p['tags'])) ?>" tabindex="0" role="button" aria-label="Open photo: <?= e($p['title']) ?>" data-reveal>
        <div class="gh-print__img">
          <?= Tpl::photo($p, '(max-width: 640px) 90vw, (max-width: 1000px) 45vw, 380px') ?>
          <button class="gh-love" type="button" data-yd-love="<?= e($p['uid']) ?>" aria-pressed="false" aria-label="Love “<?= e($p['title']) ?>”"><?= Tpl::icon('heart') ?></button>
        </div>
        <figcaption><span class="gh-print__no"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><strong><?= e($p['title']) ?></strong><?php if ($p['meta'] !== ''): ?><small><?= e($p['meta']) ?></small><?php endif; ?></figcaption>
      </figure>
<?php endforeach; ?>
    </div>
  </section>

  <section class="gh-story" aria-label="A little story">
    <?= Tpl::photo($s['story'], '100vw', ['class' => 'gh-story__bg']) ?>
    <div class="gh-story__glow" aria-hidden="true"></div>
    <blockquote class="gh-story__quote" data-reveal>
      <p><?= e(plain($c['story']['lineA'])) ?><br><em><?= e(plain($c['story']['lineB'])) ?></em></p>
      <footer><?= Tpl::icon('camera') ?> <?= e(plain($c['story']['caption'])) ?></footer>
    </blockquote>
  </section>

  <section class="gh-section gh-social" id="hello" aria-labelledby="gh-social-title">
    <header class="gh-head" data-reveal>
      <p class="gh-eyebrow">Wish you were here</p>
      <h2 class="gh-title" id="gh-social-title"><?= rich($c['social']['title']) ?></h2>
      <p class="gh-lead"><?= e(plain($c['social']['intro'])) ?></p>
    </header>
    <ul class="gh-cards" data-reveal-group>
<?php foreach ($socials as $soc): ?>
      <li class="gh-card<?= $soc['featured'] ? ' is-featured' : '' ?>" data-reveal>
        <div class="gh-card__front">
          <a class="gh-card__link" <?= Tpl::ext($soc['url']) ?>>
            <span class="gh-card__icon"><?= Tpl::icon($soc['platform']) ?></span>
            <strong><?= e($soc['label']) ?></strong>
            <span><?= e($soc['handle']) ?></span>
          </a>
          <?php if ($soc['line'] !== ''): ?><p class="gh-card__line"><?= e($soc['line']) ?></p><?php endif; ?>
          <div class="yd-qrtools">
            <button class="yd-mini" type="button" data-yd-copy="<?= e($soc['url']) ?>"><?= Tpl::icon('copy') ?> Copy</button>
            <button class="yd-mini" type="button" data-yd-qr-download="<?= e($soc['url']) ?>" data-name="<?= e($soc['label']) ?>"><?= Tpl::icon('download') ?> Save QR</button>
          </div>
        </div>
        <div class="gh-card__stamp"><div class="yd-qr" data-yd-qr="<?= e($soc['url']) ?>" data-label="QR code for <?= e($soc['label']) ?>"></div></div>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if (!empty($site['notes']['enabled'])): ?>
  <section class="gh-section gh-note" id="note" aria-labelledby="gh-note-title">
    <div class="gh-letter" data-reveal>
      <h2 class="gh-title" id="gh-note-title"><?= rich($c['note']['title']) ?></h2>
      <p class="gh-lead"><?= e(plain($c['note']['intro'])) ?></p>
      <?php Tpl::partial('note', ['site' => $site, 'variant' => 'golden']); ?>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="gh-footer">
  <div class="gh-footer__sun" aria-hidden="true"></div>
  <div class="gh-footer__body">
    <p class="gh-eyebrow"><?= e(plain($c['footer']['kicker'])) ?></p>
    <h2 class="gh-footer__thanks"><?= rich($c['footer']['thanks']) ?></h2>
    <p class="gh-footer__name"><?= e(plain($id['displayName'])) ?> — <?= e(plain($id['tagline'])) ?></p>
    <ul class="gh-footer__social">
<?php foreach ($socials as $soc): ?>
      <li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li>
<?php endforeach; ?>
    </ul>
    <p class="gh-footer__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?>. All rights reserved. <a href="#top">Back to top ↑</a></p>
  </div>
</footer>
<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
