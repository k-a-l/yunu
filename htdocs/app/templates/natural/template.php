<?php
/** Natural — fresh & grounded: sage, linen and botanical shapes. Expects $site, $tpl, $look, $preview. */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$featured = array_values(array_filter($socials, static fn ($x) => $x['featured']))[0] ?? ($socials[0] ?? null);
$styles = ['assets/themes/natural/style.css'];
$sprig = static fn (string $class): string => '<svg class="nt-sprig ' . $class . '" viewBox="0 0 120 170" aria-hidden="true"><path class="nt-sprig__stem" d="M62 168C58 120 60 70 74 6"/>'
    . '<path d="M61 140c-20-4-34-18-38-38 20 2 34 16 38 38Z"/><path d="M62 112c18-6 30-20 32-40-18 4-30 18-32 40Z"/><path d="M63 86c-18-6-28-20-28-38 18 4 28 18 28 38Z"/>'
    . '<path d="M66 58c14-6 22-18 22-34-14 4-22 16-22 34Z"/><path d="M68 34c-10-4-16-12-16-24 10 3 16 11 16 24Z"/></svg>';
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 860px) 84vw, 42vw']);
?>
<body class="nt">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>

<header class="nt-nav">
  <a class="nt-brand" href="#top" aria-label="<?= e(plain($id['displayName'])) ?> — back to top">
    <span class="nt-brand__mark"><?= Tpl::icon('leaf') ?></span>
    <span class="nt-brand__name"><?= e(plain($id['firstName'])) ?></span>
  </a>
  <nav class="nt-links" id="nt-menu" aria-label="Primary">
    <a href="#about">About</a>
    <a href="#moments">Moments</a>
    <a href="#hello">Elsewhere</a>
<?php if (!empty($site['notes']['enabled'])): ?>
    <a href="#note">Leave a note</a>
<?php endif; ?>
  </nav>
  <?php if ($featured): ?><a class="yd-btn yd-btn--solid nt-nav__cta" <?= Tpl::ext($featured['url']) ?>><?= Tpl::icon($featured['platform']) ?><span>Follow</span></a><?php endif; ?>
  <button class="nt-burger" type="button" data-yd-menu aria-controls="nt-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
</header>

<main id="main">
  <section class="nt-hero" id="top">
    <div class="nt-hero__copy">
      <p class="nt-eyebrow" data-reveal><?= Tpl::icon('leaf') ?> <?= e(plain($c['hero']['eyebrow'])) ?></p>
      <h1 class="nt-name" data-reveal><span><?= e(plain($id['firstName'])) ?></span> <em><?= e(plain($id['lastName'])) ?></em></h1>
      <ul class="nt-tags" data-reveal>
<?php foreach ((array) $id['roles'] as $role): ?>
        <li><?= e(plain($role)) ?></li>
<?php endforeach; ?>
      </ul>
      <p class="nt-quote" data-reveal><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
      <p class="nt-sub" data-reveal><?= e(plain($c['hero']['sub'])) ?></p>
      <div class="nt-actions" data-reveal>
        <a class="yd-btn yd-btn--solid" href="#moments"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><?= Tpl::icon('arrow') ?></a>
<?php if (!empty($site['companion']['enabled'])): ?>
        <button class="yd-btn nt-btn-soft" type="button" data-yd-talk><?= Tpl::icon('talk') ?><span>Talk to <?= e($site['companion']['name']) ?></span></button>
<?php else: ?>
        <a class="yd-btn nt-btn-soft" href="#hello"><span><?= e(plain($c['hero']['ctaSecondary'])) ?></span></a>
<?php endif; ?>
      </div>
    </div>
    <figure class="nt-hero__art">
      <div class="nt-hero__wash" aria-hidden="true"></div>
      <?= Tpl::photo($s['hero'], '(max-width: 860px) 84vw, 42vw', ['class' => 'frame nt-hero__photo', 'eager' => true]) ?>
      <?= $sprig('nt-sprig--a') ?>
      <?= $sprig('nt-sprig--b') ?>
      <svg class="nt-stamp" viewBox="0 0 120 120" aria-hidden="true"><defs><path id="nt-ring" d="M60 60m-43 0a43 43 0 1 1 86 0a43 43 0 1 1-86 0"/></defs><circle cx="60" cy="60" r="57"/><text><textPath href="#nt-ring"><?= e(mb_strtoupper(plain($c['hero']['introTagline'] !== '' ? $c['hero']['introTagline'] : $id['tagline']))) ?> ✿ </textPath></text><use href="#i-leaf" x="44" y="44" width="32" height="32"/></svg>
      <figcaption class="nt-caption"><?= Tpl::icon('camera') ?> <?= e(plain($c['hero']['cover'])) ?></figcaption>
    </figure>
  </section>

  <div class="nt-phrases" aria-hidden="true">
    <div class="nt-phrases__track">
<?php for ($r = 0; $r < 2; $r++): foreach ((array) $c['phrases'] as $phrase): ?>
      <span><?= e(plain($phrase)) ?></span><?= Tpl::icon('leaf') ?>
<?php endforeach; endfor; ?>
    </div>
  </div>

  <section class="nt-section nt-about" id="about" aria-labelledby="nt-about-title">
    <div class="nt-about__art" data-reveal>
      <?= Tpl::photo($s['aboutMain'], '(max-width: 860px) 78vw, 34vw', ['class' => 'nt-arch']) ?>
<?php if ($s['aboutSupport']): ?>
      <?= Tpl::photo($s['aboutSupport'], '170px', ['class' => 'nt-pebble', 'alt' => '']) ?>
<?php endif; ?>
      <?= $sprig('nt-sprig--c') ?>
    </div>
    <div class="nt-about__text">
      <p class="nt-eyebrow" data-reveal><?= e(plain($c['about']['eyebrow'])) ?></p>
      <h2 class="nt-title" id="nt-about-title" data-reveal><?= rich($c['about']['title']) ?></h2>
      <p class="nt-lead" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
      <dl class="nt-specimen" data-reveal-group>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
        <div data-reveal><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
      </dl>
    </div>
  </section>

  <section class="nt-section nt-craft" aria-labelledby="nt-craft-title">
    <header class="nt-head" data-reveal>
      <p class="nt-eyebrow"><?= e(plain($c['craft']['kicker'])) ?></p>
      <h2 class="nt-title" id="nt-craft-title"><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
      <p class="nt-lead"><?= e(plain($c['craft']['intro'])) ?></p>
    </header>
    <ol class="nt-packets" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
      <li class="nt-packet" data-reveal>
        <div class="nt-packet__top">
          <?= $cp ? Tpl::photo($cp, '120px', ['class' => 'nt-packet__seed', 'alt' => '']) : '<span class="nt-packet__seed"></span>' ?>
          <span class="nt-packet__no">No. <?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        </div>
        <h3><span aria-hidden="true"><?= e($item['emoji'] ?? '🌱') ?></span> <?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <section class="nt-section nt-gallery" id="moments" aria-labelledby="nt-gallery-title">
    <header class="nt-head nt-head--split">
      <div data-reveal>
        <p class="nt-eyebrow">Pressed moments</p>
        <h2 class="nt-title" id="nt-gallery-title"><?= rich($c['gallery']['title']) ?></h2>
      </div>
      <div data-reveal>
        <p class="nt-lead"><?= e(plain($c['gallery']['intro'])) ?></p>
        <div class="yd-filters" data-yd-filters role="group" aria-label="Filter photos"></div>
      </div>
    </header>
    <div class="nt-grid" data-yd-gallery data-masonry>
<?php foreach ($photos as $i => $p): ?>
      <figure class="nt-sheet yd-gitem" data-photo="<?= $i ?>" data-tags="<?= e(implode(' ', $p['tags'])) ?>" tabindex="0" role="button" aria-label="Open photo: <?= e($p['title']) ?>" data-reveal>
        <?= Tpl::photo($p, '(max-width: 600px) 90vw, (max-width: 1000px) 45vw, 30vw', ['style' => 'aspect-ratio:' . $p['w'] . '/' . $p['h']]) ?>
        <button class="nt-love" type="button" data-yd-love="<?= e($p['uid']) ?>" aria-pressed="false" aria-label="Love “<?= e($p['title']) ?>”"><?= Tpl::icon('heart') ?></button>
        <figcaption><span class="nt-sheet__no">No. <?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><strong><?= e($p['title']) ?></strong><?php if ($p['meta'] !== ''): ?><small><?= e($p['meta']) ?></small><?php endif; ?></figcaption>
      </figure>
<?php endforeach; ?>
    </div>
  </section>

  <section class="nt-story" aria-label="A little story">
    <div class="nt-story__inner">
      <?= Tpl::photo($s['story'], '(max-width: 860px) 80vw, 36vw', ['class' => 'frame nt-story__photo']) ?>
      <blockquote class="nt-story__quote" data-reveal>
        <?= $sprig('nt-sprig--d') ?>
        <p><?= e(plain($c['story']['lineA'])) ?><br><em><?= e(plain($c['story']['lineB'])) ?></em></p>
        <footer><?= Tpl::icon('camera') ?> <?= e(plain($c['story']['caption'])) ?></footer>
      </blockquote>
    </div>
  </section>

  <section class="nt-section nt-social" id="hello" aria-labelledby="nt-social-title">
    <header class="nt-head" data-reveal>
      <p class="nt-eyebrow">Stay in touch</p>
      <h2 class="nt-title" id="nt-social-title"><?= rich($c['social']['title']) ?></h2>
      <p class="nt-lead"><?= e(plain($c['social']['intro'])) ?></p>
    </header>
    <ul class="nt-socials" data-reveal-group>
<?php foreach ($socials as $soc): ?>
      <li class="nt-soc<?= $soc['featured'] ? ' is-featured' : '' ?>" data-reveal>
        <a class="nt-soc__link" <?= Tpl::ext($soc['url']) ?>>
          <span class="nt-soc__icon"><?= Tpl::icon($soc['platform']) ?></span>
          <span class="nt-soc__text"><strong><?= e($soc['label']) ?></strong><span><?= e($soc['handle']) ?></span></span>
          <?= Tpl::icon('arrow-out', 'nt-soc__go') ?>
        </a>
        <?php if ($soc['line'] !== ''): ?><p class="nt-soc__line"><?= e($soc['line']) ?></p><?php endif; ?>
        <div class="yd-qr nt-soc__qr" data-yd-qr="<?= e($soc['url']) ?>" data-label="QR code for <?= e($soc['label']) ?>"></div>
        <div class="yd-qrtools">
          <button class="yd-mini" type="button" data-yd-copy="<?= e($soc['url']) ?>"><?= Tpl::icon('copy') ?> Copy</button>
          <button class="yd-mini" type="button" data-yd-qr-download="<?= e($soc['url']) ?>" data-name="<?= e($soc['label']) ?>"><?= Tpl::icon('download') ?> Save QR</button>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if (!empty($site['notes']['enabled'])): ?>
  <section class="nt-section nt-note" id="note" aria-labelledby="nt-note-title">
    <div class="nt-letter" data-reveal>
      <?= $sprig('nt-sprig--e') ?>
      <h2 class="nt-title" id="nt-note-title"><?= rich($c['note']['title']) ?></h2>
      <p class="nt-lead"><?= e(plain($c['note']['intro'])) ?></p>
      <?php Tpl::partial('note', ['site' => $site, 'variant' => 'natural']); ?>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="nt-footer">
  <svg class="nt-vine" viewBox="0 0 600 40" aria-hidden="true"><path d="M0 22c60-18 100 14 150 0s90-16 150 0 100 14 150 0 90-14 150 0"/><path class="nt-vine__leaf" d="M150 22c-8-14-2-20 10-22-2 12-4 18-10 22Zm150 0c8-14 2-20-10-22 2 12 4 18 10 22Zm150 0c-8-14-2-20 10-22-2 12-4 18-10 22Z"/></svg>
  <p class="nt-eyebrow"><?= e(plain($c['footer']['kicker'])) ?></p>
  <h2 class="nt-footer__thanks"><?= rich($c['footer']['thanks']) ?></h2>
  <p class="nt-footer__name"><?= e(plain($id['displayName'])) ?> — <?= e(plain($id['tagline'])) ?></p>
  <ul class="nt-footer__social">
<?php foreach ($socials as $soc): ?>
    <li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li>
<?php endforeach; ?>
  </ul>
  <p class="nt-footer__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?>. All rights reserved. <a href="#top">Back to top ↑</a></p>
</footer>
<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
