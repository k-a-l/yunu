<?php
/**
 * Diary — a notebook. A cover spread ("Dear diary"), a lined "all about me" page, sticky notes,
 * a corkboard of pinned polaroids, a torn-paper page, ticket stubs to find her and a letter.
 * Expects $site, $tpl, $look, $preview.
 */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$notes = !empty($site['notes']['enabled']);
$collabs = Collabs::has($site);
// The tabs follow the page order; the Collaborations section sits where the dashboard puts it.
$nav = Collabs::arrange($site, ['me', 'things', 'memories', 'collabs', $notes ? 'note' : null], 'memories');
$navTabs = ['me' => ['a', 'me'], 'things' => ['b', 'my things'], 'memories' => ['c', 'memories'], 'collabs' => ['b', 'collabs'], 'note' => ['d', 'letters']];
$cargs = ['variant' => 'diary'];
$tilt = static fn (int $i): string => ['-3deg', '2.2deg', '-1.4deg', '3deg', '-2.4deg', '1.4deg', '-0.8deg', '2.6deg'][$i % 8];
$pin = static fn (int $i): string => ['#e0566f', '#f2b630', '#4f97c4', '#6fae7c'][$i % 4];
$noteColors = ['#fff3a8', '#ffd5e1', '#cfe9ff'];
$styles = ['assets/themes/diary/style.css'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 860px) 70vw, 32vw']);
?>
<body class="dy">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>
<svg aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0">
  <symbol id="d-star" viewBox="0 0 40 40"><path d="M20 4c1.6 7 4.8 10.4 12 12-7.2 1.6-10.4 5-12 12-1.6-7-4.8-10.4-12-12 7.2-1.6 10.4-5 12-12Z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/></symbol>
  <symbol id="d-heart" viewBox="0 0 40 40"><path d="M20 34C9 26 4 20 5 13c1-6 9-8 15-1 6-7 14-5 15 1 1 7-4 13-15 21Z" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/></symbol>
  <symbol id="d-arrow" viewBox="0 0 80 40"><path d="M4 30C20 8 44 4 70 14M60 6l11 8-12 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="d-check" viewBox="0 0 30 30"><path d="M4 6h22v20H4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" transform="rotate(-2 15 15)"/><path d="M8 15l5 5 12-15" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" class="dy-tick"/></symbol>
  <symbol id="d-flower" viewBox="0 0 60 60"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="30" cy="24" r="5"/><path d="M30 19c-3-9 6-9 3 0M35 24c9-3 9 6 0 3M30 29c3 9-6 9-3 0M25 24c-9 3-9-6 0-3M30 29v26M30 44c-6-2-10-6-11-11M30 48c6-2 10-6 11-11"/></g></symbol>
</svg>

<header class="dy-top">
  <a class="dy-logo" href="#top"><?= e(plain($id['firstName'])) ?><span>’s diary</span></a>
  <nav class="dy-tabs" id="dy-menu" aria-label="Pages">
<?php foreach ($nav as $k): ?>
    <a class="dy-tab dy-tab--<?= $navTabs[$k][0] ?>" href="#<?= $k ?>"><?= e($navTabs[$k][1]) ?></a>
<?php endforeach; ?>
  </nav>
  <div class="dy-top__end">
    <?= Tpl::like($site, 'site', 'Leave a heart on this diary', 'dy-heart') ?>
    <?= Tpl::contactButton('dy-contact', 'contact ✎') ?>
    <button class="dy-burger" type="button" data-yd-menu aria-controls="dy-menu" aria-expanded="false" aria-label="Pages"><?= Tpl::icon('menu') ?></button>
  </div>
</header>

<main id="main">
  <?php Tpl::collabs($site, 'top', $cargs); ?>

  <!-- The cover spread -->
  <section class="dy-spread" id="top">
    <div class="dy-page dy-page--lined dy-spread__left">
      <p class="dy-date" data-reveal><?= e(date('l, j F Y')) ?></p>
      <p class="dy-dear" data-reveal>Dear diary,</p>
      <p class="dy-small" data-reveal>today’s page is all about</p>
      <h1 class="dy-name" data-reveal><?= e(plain($id['firstName'])) ?> <span><?= e(plain($id['lastName'])) ?></span>
        <svg class="dy-underline" viewBox="0 0 300 20" aria-hidden="true"><path d="M3 13c60-8 140-11 294-4" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round"/></svg></h1>
      <ul class="dy-stamps" data-reveal>
<?php foreach ((array) $id['roles'] as $i => $role): ?>
        <li style="--r:<?= $tilt($i + 3) ?>"><?= e(plain($role)) ?></li>
<?php endforeach; ?>
      </ul>
      <p class="dy-quote" data-reveal>“<?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em>”</p>
      <div class="dy-actions" data-reveal>
        <a class="dy-label" href="#memories"><?= e(plain($c['hero']['ctaPrimary'])) ?> →</a>
        <?= Tpl::talk($site, 'dy-label dy-label--alt', 'talk to') ?>
      </div>
    </div>
    <div class="dy-page dy-page--grid dy-spread__right">
      <figure class="dy-polaroid dy-polaroid--hero" style="--r:2.5deg" data-yd-tilt>
        <span class="dy-tape dy-tape--tl" aria-hidden="true"></span><span class="dy-tape dy-tape--br" aria-hidden="true"></span>
        <?= Tpl::photo($s['hero'], '(max-width: 860px) 70vw, 32vw', ['class' => 'dy-polaroid__photo', 'eager' => true]) ?>
        <figcaption><?= e(plain($c['hero']['cover'])) ?></figcaption>
      </figure>
<?php if ($s['aboutSupport']): ?>
      <figure class="dy-polaroid dy-polaroid--mini" style="--r:-8deg" aria-hidden="true">
        <?= Tpl::photo($s['aboutSupport'], '170px', ['class' => 'dy-polaroid__photo', 'alt' => '']) ?>
      </figure>
<?php endif; ?>
      <p class="dy-me" aria-hidden="true">that’s me! <svg><use href="#d-arrow"/></svg></p>
      <svg class="dy-doodle dy-doodle--star" aria-hidden="true"><use href="#d-star"/></svg>
      <svg class="dy-doodle dy-doodle--heart" aria-hidden="true"><use href="#d-heart"/></svg>
      <div class="dy-sticker" data-reveal><?= Tpl::like($site, 'site', 'Leave a heart on this diary', 'dy-sticker__btn', 'leave a heart') ?></div>
    </div>
  </section>

  <?php Tpl::collabs($site, 'hero', $cargs); ?>

  <!-- All about me -->
  <section class="dy-sheet dy-page dy-page--lined dy-about" id="me" aria-labelledby="dy-me-title">
    <p class="dy-pageno" aria-hidden="true">p. 2</p>
    <div class="dy-about__text">
      <p class="dy-eyebrow" data-reveal><?= e(plain($c['about']['eyebrow'])) ?></p>
      <h2 class="dy-title" id="dy-me-title" data-reveal><?= rich($c['about']['title']) ?></h2>
      <p class="dy-body" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
      <ul class="dy-checklist" data-reveal-group>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
        <li data-reveal><svg aria-hidden="true"><use href="#d-check"/></svg><span><b><?= e(plain($f['label'])) ?>:</b> <?= e(plain($f['value'])) ?></span></li>
<?php endforeach; ?>
      </ul>
    </div>
    <figure class="dy-polaroid dy-about__photo" style="--r:3deg" data-yd-tilt data-reveal>
      <span class="dy-clip" aria-hidden="true"></span>
      <?= Tpl::photo($s['aboutMain'], '(max-width: 860px) 70vw, 30vw', ['class' => 'dy-polaroid__photo']) ?>
      <figcaption><?= e((string) ($s['aboutMain']['title'] ?? '')) ?></figcaption>
    </figure>
  </section>

  <!-- My things: sticky notes -->
  <section class="dy-sheet dy-things" id="things" aria-labelledby="dy-things-title">
    <p class="dy-pageno" aria-hidden="true">p. 3</p>
    <p class="dy-eyebrow" data-reveal><?= e(plain($c['craft']['kicker'])) ?></p>
    <h2 class="dy-title" id="dy-things-title" data-reveal><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
    <p class="dy-body dy-body--narrow" data-reveal><?= e(plain($c['craft']['intro'])) ?></p>
    <ol class="dy-stickies" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
      <li class="dy-sticky" style="--r:<?= $tilt($i + 1) ?>;--note:<?= $noteColors[$i % 3] ?>" data-reveal>
        <span class="dy-sticky__emoji" aria-hidden="true"><?= e($item['emoji'] ?? '✨') ?></span>
        <?php if ($cp): ?><div class="dy-sticky__snap" aria-hidden="true"><?= Tpl::photo($cp, '90px', ['alt' => '']) ?></div><?php endif; ?>
        <h3><?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <!-- Memories: the corkboard -->
  <section class="dy-board" id="memories" aria-labelledby="dy-mem-title">
    <header class="dy-board__head">
      <p class="dy-washi" data-reveal>pressed memories</p>
      <h2 class="dy-title dy-title--light" id="dy-mem-title" data-reveal><?= rich($c['gallery']['title']) ?></h2>
      <p class="dy-body dy-body--light" data-reveal><?= e(plain($c['gallery']['intro'])) ?></p>
      <div class="yd-filters dy-filters" data-yd-filters role="group" aria-label="Filter memories"></div>
    </header>
    <div class="dy-wall" data-yd-gallery>
<?php foreach ($photos as $i => $p): ?>
      <?= Tpl::shot($site, $p, $i, [
          'class' => 'dy-pinned',
          'style' => '--r:' . $tilt($i) . ';--pin:' . $pin($i),
          'sizes' => '(max-width: 600px) 80vw, (max-width: 1000px) 40vw, 24vw',
          'photoClass' => 'dy-pinned__photo',
          'like' => 'dy-like',
          'inner' => '<span class="dy-pin" aria-hidden="true"></span>',
          'caption' => e($p['title']),
      ]) ?>
<?php endforeach; ?>
    </div>
  </section>

  <?php Tpl::collabs($site, 'gallery', $cargs); ?>

  <!-- A torn page -->
  <section class="dy-torn" aria-label="A little thought">
    <div class="dy-torn__paper" data-reveal>
      <?= Tpl::photo($s['story'], '(max-width: 860px) 80vw, 30vw', ['class' => 'dy-torn__photo']) ?>
      <blockquote class="dy-torn__quote">
        <p><?= e(plain($c['story']['lineA'])) ?><br><em><?= e(plain($c['story']['lineB'])) ?></em></p>
        <footer><svg aria-hidden="true"><use href="#d-flower"/></svg> <?= e(plain($c['story']['caption'])) ?></footer>
      </blockquote>
    </div>
  </section>

  <?php Tpl::collabs($site, 'end', $cargs); ?>

  <!-- Find me: ticket stubs -->
  <section class="dy-sheet dy-tickets" id="hello" aria-labelledby="dy-hello-title">
    <p class="dy-pageno" aria-hidden="true">p. 5</p>
    <p class="dy-eyebrow" data-reveal>where to find me</p>
    <h2 class="dy-title" id="dy-hello-title" data-reveal><?= rich($c['social']['title']) ?></h2>
    <p class="dy-body dy-body--narrow" data-reveal><?= e(plain($c['social']['intro'])) ?></p>
    <ul class="dy-stubs" data-reveal-group>
<?php foreach ($socials as $i => $soc): ?>
      <li class="dy-stub" style="--r:<?= $tilt($i + 5) ?>" data-reveal>
        <div class="dy-stub__main">
          <span class="dy-stub__no">No. <?= sprintf('%03d', $i + 1) ?></span>
          <a class="dy-stub__link" <?= Tpl::ext($soc['url']) ?>><?= Tpl::icon($soc['platform']) ?> <b><?= e($soc['label']) ?></b></a>
          <span class="dy-stub__handle"><?= e($soc['handle']) ?></span>
          <?php if ($soc['line'] !== ''): ?><span class="dy-stub__line"><?= e($soc['line']) ?></span><?php endif; ?>
        </div>
        <div class="dy-stub__qr"><?= Tpl::qr($soc, '', true) ?></div>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if ($notes): ?>
  <!-- A letter -->
  <section class="dy-letter" id="note" aria-labelledby="note-title">
    <div class="dy-envelope" data-reveal>
      <span class="dy-envelope__stamp" aria-hidden="true"><svg><use href="#d-heart"/></svg></span>
      <h2 class="dy-title" id="note-title"><?= rich($c['note']['title']) ?></h2>
      <p class="dy-body"><?= e(plain($c['note']['intro'])) ?></p>
      <div class="dy-page dy-page--lined dy-envelope__paper"><?php Tpl::partial('note', ['site' => $site, 'variant' => 'diary']); ?></div>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="dy-end">
  <p class="dy-end__kicker"><?= e(plain($c['footer']['kicker'])) ?></p>
  <h2 class="dy-end__thanks"><?= rich($c['footer']['thanks']) ?></h2>
  <p class="dy-end__sign">love, <?= e(plain($id['firstName'])) ?> <svg aria-hidden="true"><use href="#d-heart"/></svg></p>
  <ul class="dy-end__social">
<?php foreach ($socials as $soc): ?>
    <li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li>
<?php endforeach; ?>
  </ul>
  <p class="dy-end__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?> · <a href="#top">back to the first page ↑</a></p>
</footer>

<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
