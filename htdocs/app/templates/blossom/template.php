<?php
/**
 * Blossom — sweet & playful, like a sticker book. A heart you can press right on the cover
 * photo, her photos straight after the hello in a bubbly bento of shapes, an "all about me"
 * card with flip cards for what she does, a speech-bubble story, and chat bubbles beside a
 * pink envelope for notes. Expects $site, $tpl, $look, $preview.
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
$nav = Collabs::arrange($site, ['moments', 'about', 'collabs', 'hello'], 'moments');
$navLabels = ['moments' => 'Moments', 'about' => 'All about me', 'collabs' => 'Collabs', 'hello' => 'Say hello'];
$cargs = ['variant' => 'blossom'];
$first = plain($id['firstName']);
$styles = ['assets/themes/blossom/style.css'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 860px) 78vw, 420px']);
?>
<body class="bl">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>
<div class="bl-blobs" aria-hidden="true"><i></i><i></i><i></i></div>

<header class="bl-nav">
  <a class="bl-brand" href="#top" aria-label="<?= e(plain($id['displayName'])) ?> — back to top">
    <span class="bl-brand__mark"><?= Tpl::icon('heart') ?></span>
    <span class="bl-brand__name"><?= e($first) ?></span>
  </a>
  <nav class="bl-links" id="bl-menu" aria-label="Primary">
<?php foreach ($nav as $k): ?>
    <a href="#<?= $k ?>"><?= e($navLabels[$k]) ?></a>
<?php endforeach; ?>
  </nav>
  <div class="bl-nav__end">
    <?= Tpl::like($site, 'site', 'Love this page', 'bl-love-nav') ?>
    <?= Tpl::contactButton('bl-contact') ?>
    <button class="bl-burger" type="button" data-yd-menu aria-controls="bl-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
  </div>
</header>

<main id="main">
  <?php Tpl::collabs($site, 'top', $cargs); ?>

  <!-- Hello -->
  <section class="bl-hero" id="top">
    <p class="bl-sticker" data-reveal><?= Tpl::icon('flower') ?> <?= e(plain($c['hero']['eyebrow'])) ?></p>
    <h1 class="bl-name" data-reveal>
      <span class="bl-name__first"><?= e($first) ?></span>
      <span class="bl-name__last"><?= e(plain($id['lastName'])) ?></span>
    </h1>
    <div class="bl-stage">
      <figure class="bl-hero__art" data-yd-hearts data-reveal>
        <div class="bl-hero__ring" aria-hidden="true"></div>
        <?= Tpl::photo($s['hero'], '(max-width: 860px) 78vw, 420px', ['class' => 'frame bl-hero__photo', 'eager' => true]) ?>
        <span class="bl-float bl-float--a" aria-hidden="true"><?= Tpl::icon('sparkle') ?></span>
        <span class="bl-float bl-float--b" aria-hidden="true"><?= Tpl::icon('heart') ?></span>
        <span class="bl-float bl-float--c" aria-hidden="true"><?= Tpl::icon('star') ?></span>
        <figcaption class="bl-tag"><?= Tpl::icon('camera') ?> <?= e(plain($c['hero']['cover'])) ?></figcaption>
      </figure>
      <ul class="bl-roles">
<?php foreach ((array) $id['roles'] as $i => $role): ?>
        <li class="bl-role bl-role--<?= $i % 3 ?>" data-reveal><?= e(plain($role)) ?></li>
<?php endforeach; ?>
      </ul>
      <div class="bl-hero__love" data-reveal><?= Tpl::like($site, 'site', 'Love this page', 'yd-like--big bl-love-big', 'Love') ?></div>
    </div>
    <blockquote class="bl-quote" data-reveal><p><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p></blockquote>
    <p class="bl-sub" data-reveal><?= e(plain($c['hero']['sub'])) ?></p>
    <div class="bl-actions" data-reveal>
      <a class="yd-btn yd-btn--solid" href="#moments"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><?= Tpl::icon('arrow') ?></a>
<?php if (!empty($site['companion']['enabled'])): ?>
      <?= Tpl::talk($site, 'yd-btn bl-btn-soft') ?>
<?php else: ?>
      <a class="yd-btn bl-btn-soft" href="#hello"><span><?= e(plain($c['hero']['ctaSecondary'])) ?></span></a>
<?php endif; ?>
    </div>
  </section>

  <div class="bl-ribbon" aria-hidden="true">
    <div class="bl-ribbon__track">
<?php for ($r = 0; $r < 2; $r++): foreach ((array) $c['phrases'] as $phrase): ?>
      <span><?= e(plain($phrase)) ?></span><?= Tpl::icon('heart') ?>
<?php endforeach; endfor; ?>
    </div>
  </div>

  <?php Tpl::collabs($site, 'hero', $cargs); ?>

  <!-- Moments, right after hello -->
  <section class="bl-section bl-moments" id="moments" aria-labelledby="bl-moments-title">
    <header class="bl-head">
      <p class="bl-eyebrow" data-reveal><?= Tpl::icon('camera') ?> Moments</p>
      <h2 class="bl-title" id="bl-moments-title" data-reveal><?= rich($c['gallery']['title']) ?></h2>
      <p class="bl-lead" data-reveal><?= e(plain($c['gallery']['intro'])) ?></p>
      <div class="yd-filters" data-yd-filters role="group" aria-label="Filter photos"></div>
    </header>
    <div class="bl-bento" data-yd-gallery data-masonry>
<?php foreach ($photos as $i => $p): ?>
      <?= Tpl::shot($site, $p, $i, [
          'class' => 'bl-bubble bl-bubble--' . ($i % 7),
          'sizes' => '(max-width: 640px) 46vw, (max-width: 1180px) 31vw, 370px',
          'like' => 'bl-like',
      ]) ?>
<?php endforeach; ?>
    </div>
  </section>

  <?php Tpl::collabs($site, 'gallery', $cargs); ?>

  <!-- All about me: about + what she does -->
  <section class="bl-section bl-me" id="about" aria-labelledby="bl-me-title">
    <div class="bl-me__card">
      <div class="bl-me__art" data-reveal>
        <?= Tpl::photo($s['aboutMain'], '(max-width: 860px) 70vw, 30vw', ['class' => 'frame bl-me__photo']) ?>
        <?= $s['aboutSupport'] ? Tpl::photo($s['aboutSupport'], '150px', ['class' => 'bl-me__polaroid', 'alt' => '']) : '' ?>
        <span class="bl-me__badge" aria-hidden="true"><?= Tpl::icon('heart') ?></span>
      </div>
      <div class="bl-me__text">
        <p class="bl-eyebrow" data-reveal><?= Tpl::icon('flower') ?> <?= e(plain($c['about']['eyebrow'])) ?></p>
        <h2 class="bl-title" id="bl-me-title" data-reveal><?= rich($c['about']['title']) ?></h2>
        <p class="bl-lead" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
        <dl class="bl-facts" data-reveal-group>
<?php foreach ((array) $c['about']['facts'] as $i => $fact): ?>
          <div class="bl-fact bl-fact--<?= $i % 4 ?>" data-reveal><dt><?= e(plain($fact['label'])) ?></dt><dd><?= e(plain($fact['value'])) ?></dd></div>
<?php endforeach; ?>
        </dl>
      </div>
    </div>

    <div class="bl-me__craft">
      <header class="bl-head bl-head--left">
        <p class="bl-eyebrow" data-reveal><?= Tpl::icon('sparkle') ?> <?= e(plain($c['craft']['kicker'])) ?></p>
        <h2 class="bl-title" data-reveal><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
        <p class="bl-lead" data-reveal><?= e(plain($c['craft']['intro'])) ?></p>
      </header>
      <ul class="bl-flips" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): ?>
        <li class="bl-flipwrap" data-reveal>
          <button class="bl-flip bl-flip--<?= $i % 3 ?>" type="button" data-yd-flip aria-pressed="false">
            <span class="bl-flip__face bl-flip__front">
              <span class="bl-flip__emoji" aria-hidden="true"><?= e($item['emoji'] ?? '✨') ?></span>
              <span class="bl-flip__title"><?= e(plain($item['title'])) ?></span>
              <span class="bl-flip__hint" aria-hidden="true"><?= Tpl::icon('hand') ?> Tap to flip</span>
            </span>
            <span class="bl-flip__face bl-flip__back">
              <span class="bl-flip__title"><?= e(plain($item['title'])) ?></span>
              <span class="bl-flip__desc"><?= e(plain($item['desc'])) ?></span>
            </span>
          </button>
        </li>
<?php endforeach; ?>
      </ul>
    </div>
  </section>

  <?php Tpl::collabs($site, 'end', $cargs); ?>

  <!-- A little story -->
  <section class="bl-story" aria-label="A little story">
    <div class="bl-story__inner">
      <?= Tpl::photo($s['story'], '(max-width: 860px) 60vw, 26vw', ['class' => 'frame bl-story__photo']) ?>
      <blockquote class="bl-bubble-quote" data-reveal>
        <p><?= e(plain($c['story']['lineA'])) ?> <em><?= e(plain($c['story']['lineB'])) ?></em></p>
        <footer><?= Tpl::icon('camera') ?> <?= e(plain($c['story']['caption'])) ?></footer>
      </blockquote>
    </div>
  </section>

  <!-- Say hello + leave a note, side by side -->
  <section class="bl-section bl-hello<?= $notes ? '' : ' bl-hello--solo' ?>" id="hello" aria-labelledby="bl-hello-title">
    <div class="bl-hello__chat">
      <p class="bl-eyebrow" data-reveal><?= Tpl::icon('chat') ?> Stay in touch</p>
      <h2 class="bl-title" id="bl-hello-title" data-reveal><?= rich($c['social']['title']) ?></h2>
      <p class="bl-lead" data-reveal><?= e(plain($c['social']['intro'])) ?></p>
      <ul class="bl-chats" data-reveal-group>
<?php foreach ($socials as $i => $soc): ?>
        <li class="bl-chat bl-chat--<?= $i % 3 ?>" data-reveal>
          <a class="bl-chat__link" <?= Tpl::ext($soc['url']) ?>>
            <span class="bl-chat__icon"><?= Tpl::icon($soc['platform']) ?></span>
            <span class="bl-chat__text"><strong><?= e($soc['label']) ?></strong><span><?= e($soc['handle']) ?></span></span>
            <?= Tpl::icon('arrow-out', 'bl-chat__go') ?>
          </a>
          <?php if ($soc['line'] !== ''): ?><p class="bl-chat__line"><?= e($soc['line']) ?></p><?php endif; ?>
          <details class="bl-chat__qr"><summary><?= Tpl::icon('qr') ?> QR code</summary><?= Tpl::qr($soc, 'bl-chat__code') ?></details>
        </li>
<?php endforeach; ?>
      </ul>
    </div>
<?php if ($notes): ?>
    <div class="bl-envelope" id="note" data-reveal>
      <span class="bl-envelope__stamp" aria-hidden="true"><?= Tpl::icon('flower') ?></span>
      <h2 class="bl-title" id="note-title"><?= rich($c['note']['title']) ?></h2>
      <p class="bl-lead"><?= e(plain($c['note']['intro'])) ?></p>
      <?php Tpl::partial('note', ['site' => $site, 'variant' => 'blossom']); ?>
    </div>
<?php endif; ?>
  </section>
</main>

<footer class="bl-footer">
  <p class="bl-eyebrow"><?= e(plain($c['footer']['kicker'])) ?></p>
  <h2 class="bl-footer__thanks"><?= rich($c['footer']['thanks']) ?></h2>
  <div class="bl-footer__love"><?= Tpl::like($site, 'site', 'Love this page', 'yd-like--big bl-love-big', 'Send love') ?></div>
  <p class="bl-footer__name"><?= e(plain($id['displayName'])) ?> · <?= e(plain($id['tagline'])) ?></p>
  <ul class="bl-footer__social">
<?php foreach ($socials as $soc): ?>
    <li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li>
<?php endforeach; ?>
  </ul>
  <p class="bl-footer__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?> · <a href="#top">Back to top ↑</a></p>
</footer>

<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
