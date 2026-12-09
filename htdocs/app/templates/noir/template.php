<?php
/** Noir — bold & mysterious, cinematic. Expects $site, $tpl, $look, $preview. */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$roman = ['I', 'II', 'III', 'IV', 'V', 'VI'];
$styles = ['assets/themes/noir/style.css'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '100vw']);
?>
<body class="nr">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>
<div class="nr-spot" aria-hidden="true"></div>

<header class="nr-top">
  <a class="nr-mark" href="#top" aria-label="<?= e(plain($id['displayName'])) ?> — back to top"><svg aria-hidden="true"><use href="#i-letters"/></svg></a>
  <nav class="nr-links" id="nr-menu" aria-label="Primary">
    <a href="#credits">Credits</a><a href="#reel">The reel</a><a href="#elsewhere">Elsewhere</a><?php if (!empty($site['notes']['enabled'])): ?><a href="#note">A letter</a><?php endif; ?>
  </nav>
  <button class="nr-burger" type="button" data-yd-menu aria-controls="nr-menu" aria-expanded="false"><span>Menu</span></button>
</header>

<main id="main">
  <section class="nr-hero" id="top">
    <?= Tpl::photo($s['hero'], '100vw', ['class' => 'nr-hero__bg', 'eager' => true]) ?>
    <div class="nr-hero__shade" aria-hidden="true"></div>
    <div class="nr-bars" aria-hidden="true"><i></i><i></i></div>
    <div class="nr-hero__copy">
      <p class="nr-kicker" data-reveal>A portfolio starring</p>
      <h1 class="nr-name" data-reveal><span><?= e(plain($id['firstName'])) ?></span> <em><?= e(plain($id['lastName'])) ?></em></h1>
      <p class="nr-roles" data-reveal><?= e(implode('  ·  ', array_map('plain', (array) $id['roles']))) ?></p>
      <p class="nr-quote" data-reveal><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
      <div class="nr-actions" data-reveal>
        <a class="yd-btn yd-btn--solid" href="#reel"><span>Roll the reel</span><?= Tpl::icon('arrow') ?></a>
<?php if (!empty($site['companion']['enabled'])): ?>
        <button class="yd-btn nr-ghost" type="button" data-yd-talk><?= Tpl::icon('talk') ?><span>Ask <?= e($site['companion']['name']) ?></span></button>
<?php endif; ?>
      </div>
    </div>
    <p class="nr-scene" aria-hidden="true">Scene 01 — <?= e(plain($c['hero']['cover'])) ?></p>
  </section>

  <section class="nr-section nr-credits" id="credits" aria-labelledby="nr-credits">
    <figure class="nr-frame" data-reveal><?= Tpl::photo($s['aboutMain'], '(max-width: 860px) 80vw, 32vw', ['class' => 'frame']) ?><figcaption><?= e($s['aboutMain']['title'] ?? '') ?></figcaption></figure>
    <div class="nr-credits__text">
      <p class="nr-kicker" data-reveal><?= e(plain($c['about']['eyebrow'])) ?></p>
      <h2 class="nr-title" id="nr-credits" data-reveal><?= rich($c['about']['title']) ?></h2>
      <p class="nr-lead" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
      <dl class="nr-roll" data-reveal-group>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
        <div data-reveal><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
      </dl>
    </div>
  </section>

  <section class="nr-section nr-chapters" aria-labelledby="nr-craft">
    <header class="nr-head" data-reveal>
      <p class="nr-kicker"><?= e(plain($c['craft']['kicker'])) ?></p>
      <h2 class="nr-title" id="nr-craft"><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
      <p class="nr-lead"><?= e(plain($c['craft']['intro'])) ?></p>
    </header>
    <ol class="nr-chapter-list" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): ?>
      <li data-reveal><span class="nr-num"><?= $roman[$i] ?? ($i + 1) ?></span><h3><?= e(plain($item['title'])) ?></h3><p><?= e(plain($item['desc'])) ?></p></li>
<?php endforeach; ?>
    </ol>
  </section>

  <section class="nr-reel-wrap" id="reel" aria-labelledby="nr-reel">
    <header class="nr-section nr-head nr-head--row">
      <div data-reveal><p class="nr-kicker">The reel</p><h2 class="nr-title" id="nr-reel"><?= rich($c['gallery']['title']) ?></h2></div>
      <div data-reveal><p class="nr-lead"><?= e(plain($c['gallery']['intro'])) ?></p><div class="yd-filters" data-yd-filters role="group" aria-label="Filter photos"></div></div>
    </header>
    <div class="nr-film">
      <button class="nr-film__btn nr-film__btn--prev" type="button" data-reel-prev aria-label="Scroll back"><?= Tpl::icon('prev') ?></button>
      <div class="nr-reel" data-yd-gallery data-yd-reel tabindex="0" aria-label="Photo reel — scroll sideways">
<?php foreach ($photos as $i => $p): ?>
        <figure class="nr-shot yd-gitem" data-photo="<?= $i ?>" data-tags="<?= e(implode(' ', $p['tags'])) ?>" tabindex="0" role="button" aria-label="Open photo: <?= e($p['title']) ?>">
          <?= Tpl::photo($p, '(max-width: 700px) 70vw, 30vw') ?>
          <figcaption><span><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><?= e($p['title']) ?></figcaption>
        </figure>
<?php endforeach; ?>
      </div>
      <button class="nr-film__btn nr-film__btn--next" type="button" data-reel-next aria-label="Scroll forward"><?= Tpl::icon('arrow') ?></button>
    </div>
  </section>

  <section class="nr-story" aria-label="A visual story">
    <?= Tpl::photo($s['story'], '100vw', ['class' => 'nr-story__bg']) ?>
    <div class="nr-story__shade" aria-hidden="true"></div>
    <blockquote class="nr-story__quote" data-reveal><p><?= e(plain($c['story']['lineA'])) ?><br><em><?= e(plain($c['story']['lineB'])) ?></em></p><footer><?= e(plain($c['story']['caption'])) ?></footer></blockquote>
  </section>

  <section class="nr-section nr-elsewhere" id="elsewhere" aria-labelledby="nr-soc">
    <header class="nr-head" data-reveal><p class="nr-kicker">Elsewhere</p><h2 class="nr-title" id="nr-soc"><?= rich($c['social']['title']) ?></h2><p class="nr-lead"><?= e(plain($c['social']['intro'])) ?></p></header>
    <ul class="nr-socials" data-reveal-group>
<?php foreach ($socials as $i => $soc): ?>
      <li class="nr-soc" data-reveal>
        <span class="nr-soc__n"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <a class="nr-soc__link" <?= Tpl::ext($soc['url']) ?>><span class="nr-soc__name"><?= Tpl::icon($soc['platform']) ?> <?= e($soc['label']) ?></span><span class="nr-soc__handle"><?= e($soc['handle']) ?></span></a>
        <div class="yd-qr nr-soc__qr" data-yd-qr="<?= e($soc['url']) ?>" data-label="QR code for <?= e($soc['label']) ?>"></div>
        <div class="yd-qrtools nr-soc__tools"><button class="yd-mini" type="button" data-yd-copy="<?= e($soc['url']) ?>"><?= Tpl::icon('copy') ?> Copy</button><button class="yd-mini" type="button" data-yd-qr-download="<?= e($soc['url']) ?>" data-name="<?= e($soc['label']) ?>"><?= Tpl::icon('download') ?> QR</button></div>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if (!empty($site['notes']['enabled'])): ?>
  <section class="nr-section nr-note" id="note" aria-labelledby="nr-note">
    <div class="nr-letter" data-reveal>
      <p class="nr-kicker">A letter</p>
      <h2 class="nr-title" id="nr-note"><?= rich($c['note']['title']) ?></h2>
      <p class="nr-lead"><?= e(plain($c['note']['intro'])) ?></p>
      <?php Tpl::partial('note', ['site' => $site, 'variant' => 'noir']); ?>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="nr-footer">
  <p class="nr-fin">Fin.</p>
  <h2 class="nr-title"><?= rich($c['footer']['thanks']) ?></h2>
  <p class="nr-footer__name"><?= e(plain($id['displayName'])) ?> — <?= e(plain($id['tagline'])) ?></p>
  <ul class="nr-footer__social"><?php foreach ($socials as $soc): ?><li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li><?php endforeach; ?></ul>
  <p class="nr-fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?>. All rights reserved. <a href="#top">Back to the top ↑</a></p>
</footer>
<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
