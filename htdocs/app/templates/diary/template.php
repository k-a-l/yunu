<?php
/** Diary — cozy & nostalgic scrapbook. Expects $site, $tpl, $look, $preview. */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$tilt = static fn (int $i): string => ['-2.2deg', '1.6deg', '-1deg', '2.4deg', '-1.8deg', '1deg'][$i % 6];
$styles = ['assets/themes/diary/style.css'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 860px) 78vw, 38vw']);
?>
<body class="dy">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>
<svg class="sprite" aria-hidden="true" style="position:absolute;width:0;height:0">
  <symbol id="d-star" viewBox="0 0 40 40"><path d="M20 4c1.6 7 4.8 10.4 12 12-7.2 1.6-10.4 5-12 12-1.6-7-4.8-10.4-12-12 7.2-1.6 10.4-5 12-12Z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/></symbol>
  <symbol id="d-heart" viewBox="0 0 40 40"><path d="M20 34C9 26 4 20 5 13c1-6 9-8 15-1 6-7 14-5 15 1 1 7-4 13-15 21Z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"/></symbol>
  <symbol id="d-arrow" viewBox="0 0 80 40"><path d="M4 30C20 8 44 4 70 14M60 6l11 8-12 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="d-swirl" viewBox="0 0 60 30"><path d="M4 22c8-16 20-16 18-6s-10 8-6-2 18-12 26-2 10 8 14 2" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></symbol>
</svg>

<header class="dy-top">
  <a class="dy-logo" href="#top"><?= e(plain($id['firstName'])) ?><span>'s diary</span></a>
  <nav class="dy-tabs" id="dy-menu" aria-label="Primary">
    <a href="#about">about</a><a href="#moments">moments</a><a href="#hello">say hi</a><?php if (!empty($site['notes']['enabled'])): ?><a href="#note">write me</a><?php endif; ?>
  </nav>
  <button class="dy-burger" type="button" data-yd-menu aria-controls="dy-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
</header>

<main id="main">
  <section class="dy-hero" id="top">
    <div class="dy-hero__text">
      <p class="dy-date" data-reveal><?= e(date('l, j F Y')) ?></p>
      <p class="dy-hand dy-dear" data-reveal>Dear diary,</p>
      <p class="dy-small" data-reveal>today's page is all about</p>
      <h1 class="dy-name" data-reveal><?= e(plain($id['firstName'])) ?> <span><?= e(plain($id['lastName'])) ?></span>
        <svg class="dy-underline" viewBox="0 0 300 20" aria-hidden="true"><path d="M3 13c60-8 140-11 294-4" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round"/></svg></h1>
      <ul class="dy-stamps" data-reveal>
<?php foreach ((array) $id['roles'] as $role): ?>
        <li><?= e(plain($role)) ?></li>
<?php endforeach; ?>
      </ul>
      <p class="dy-quote" data-reveal>“<?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em>”</p>
      <div class="dy-actions" data-reveal>
        <a class="dy-label" href="#moments"><?= e(plain($c['hero']['ctaPrimary'])) ?> →</a>
<?php if (!empty($site['companion']['enabled'])): ?>
        <button class="dy-label dy-label--alt" type="button" data-yd-talk>talk to <?= e($site['companion']['name']) ?> ♡</button>
<?php endif; ?>
      </div>
    </div>
    <figure class="dy-polaroid dy-polaroid--hero" style="--r:2.5deg" data-reveal>
      <span class="dy-tape dy-tape--l" aria-hidden="true"></span><span class="dy-tape dy-tape--r" aria-hidden="true"></span>
      <?= Tpl::photo($s['hero'], '(max-width: 860px) 78vw, 38vw', ['eager' => true]) ?>
      <svg class="dy-doodle dy-doodle--star" aria-hidden="true"><use href="#d-star"/></svg>
      <svg class="dy-doodle dy-doodle--heart" aria-hidden="true"><use href="#d-heart"/></svg>
      <figcaption><?= e(plain($c['hero']['cover'])) ?> ♡</figcaption>
    </figure>
  </section>

  <section class="dy-page dy-about" id="about">
    <div class="dy-about__photos" data-reveal>
      <figure class="dy-polaroid" style="--r:-3deg"><span class="dy-tape" aria-hidden="true"></span><?= Tpl::photo($s['aboutMain'], '(max-width: 860px) 70vw, 30vw') ?><figcaption><?= e($s['aboutMain']['title'] ?? '') ?></figcaption></figure>
      <figure class="dy-polaroid dy-polaroid--small" style="--r:5deg"><span class="dy-clip" aria-hidden="true"></span><?= Tpl::photo($s['aboutSupport'], '220px', ['alt' => '']) ?></figure>
    </div>
    <div class="dy-lined" data-reveal>
      <p class="dy-hand dy-h2"><?= e(plain($c['about']['eyebrow'])) ?> —</p>
      <h2 class="dy-title"><?= rich($c['about']['title']) ?></h2>
      <p><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
      <ul class="dy-checks">
<?php foreach ((array) $c['about']['facts'] as $f): ?>
        <li><span class="dy-box" aria-hidden="true">✓</span><strong><?= e(plain($f['label'])) ?>:</strong> <?= e(plain($f['value'])) ?></li>
<?php endforeach; ?>
      </ul>
      <svg class="dy-doodle dy-doodle--arrow" aria-hidden="true"><use href="#d-arrow"/></svg>
    </div>
  </section>

  <section class="dy-page dy-craft" aria-labelledby="dy-craft">
    <h2 class="dy-title dy-center" id="dy-craft" data-reveal><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
    <p class="dy-center dy-intro" data-reveal><?= e(plain($c['craft']['intro'])) ?></p>
    <ul class="dy-stickies" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): ?>
      <li class="dy-sticky dy-sticky--<?= $i % 3 ?>" style="--r:<?= $tilt($i + 1) ?>" data-reveal>
        <span class="dy-pin" aria-hidden="true"></span>
        <span class="dy-sticky__emoji" aria-hidden="true"><?= e($item['emoji'] ?? '✨') ?></span>
        <h3><?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

  <section class="dy-page dy-gallery" id="moments" aria-labelledby="dy-gal">
    <div class="dy-gallery__head">
      <h2 class="dy-title" id="dy-gal" data-reveal><?= rich($c['gallery']['title']) ?></h2>
      <p data-reveal><?= e(plain($c['gallery']['intro'])) ?></p>
      <div class="yd-filters dy-filters" data-yd-filters role="group" aria-label="Filter photos"></div>
    </div>
    <div class="dy-board" data-yd-gallery>
<?php foreach ($photos as $i => $p): ?>
      <figure class="dy-polaroid dy-pin-photo yd-gitem" style="--r:<?= $tilt($i) ?>" data-photo="<?= $i ?>" data-tags="<?= e(implode(' ', $p['tags'])) ?>" tabindex="0" role="button" aria-label="Open photo: <?= e($p['title']) ?>" data-reveal>
        <span class="dy-tape" aria-hidden="true"></span>
        <?= Tpl::photo($p, '(max-width: 600px) 80vw, (max-width: 1000px) 40vw, 27vw', ['style' => 'aspect-ratio:4/5']) ?>
        <figcaption><?= e($p['title']) ?></figcaption>
      </figure>
<?php endforeach; ?>
    </div>
  </section>

  <section class="dy-story" aria-label="A little story">
    <div class="dy-torn" data-reveal>
      <figure class="dy-polaroid dy-polaroid--story" style="--r:-4deg"><span class="dy-tape" aria-hidden="true"></span><?= Tpl::photo($s['story'], '(max-width: 860px) 60vw, 26vw') ?></figure>
      <blockquote><p><?= e(plain($c['story']['lineA'])) ?><br><em><?= e(plain($c['story']['lineB'])) ?></em></p><footer>— <?= e(plain($c['story']['caption'])) ?></footer></blockquote>
      <svg class="dy-doodle dy-doodle--swirl" aria-hidden="true"><use href="#d-swirl"/></svg>
    </div>
  </section>

  <section class="dy-page dy-social" id="hello" aria-labelledby="dy-soc">
    <h2 class="dy-title dy-center" id="dy-soc" data-reveal><?= rich($c['social']['title']) ?></h2>
    <p class="dy-center dy-intro" data-reveal><?= e(plain($c['social']['intro'])) ?></p>
    <ul class="dy-tickets" data-reveal-group>
<?php foreach ($socials as $i => $soc): ?>
      <li class="dy-ticket" data-reveal>
        <a class="dy-ticket__main" <?= Tpl::ext($soc['url']) ?>>
          <span class="dy-ticket__kind">admit one · <?= e(strtolower($soc['label'])) ?></span>
          <span class="dy-ticket__icon"><?= Tpl::icon($soc['platform']) ?></span>
          <strong><?= e($soc['handle']) ?></strong>
          <?php if ($soc['line'] !== ''): ?><span class="dy-ticket__line"><?= e($soc['line']) ?></span><?php endif; ?>
        </a>
        <div class="dy-ticket__stub">
          <div class="yd-qr" data-yd-qr="<?= e($soc['url']) ?>" data-label="QR code for <?= e($soc['label']) ?>"></div>
          <div class="yd-qrtools"><button class="yd-mini" type="button" data-yd-copy="<?= e($soc['url']) ?>" aria-label="Copy link"><?= Tpl::icon('copy') ?></button><button class="yd-mini" type="button" data-yd-qr-download="<?= e($soc['url']) ?>" data-name="<?= e($soc['label']) ?>" aria-label="Save QR"><?= Tpl::icon('download') ?></button></div>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if (!empty($site['notes']['enabled'])): ?>
  <section class="dy-page dy-note" id="note" aria-labelledby="dy-note">
    <div class="dy-postcard" data-reveal>
      <div class="dy-postcard__left">
        <h2 class="dy-title" id="dy-note"><?= rich($c['note']['title']) ?></h2>
        <p><?= e(plain($c['note']['intro'])) ?></p>
        <?php Tpl::partial('note', ['site' => $site, 'variant' => 'diary']); ?>
      </div>
      <div class="dy-postcard__right" aria-hidden="true">
        <span class="dy-postage"><?= Tpl::icon('heart') ?></span>
        <span class="dy-postmark">sent with love</span>
        <i></i><i></i><i></i>
      </div>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="dy-footer">
  <p class="dy-hand dy-xo">xoxo,</p>
  <p class="dy-sign"><?= e(plain($id['displayName'])) ?></p>
  <h2 class="dy-title"><?= rich($c['footer']['thanks']) ?></h2>
  <ul class="dy-footer__social"><?php foreach ($socials as $soc): ?><li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li><?php endforeach; ?></ul>
  <p class="dy-fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?> · All rights reserved · <a href="#top">back to page one ↑</a></p>
</footer>
<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
