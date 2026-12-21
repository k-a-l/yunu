<?php
/**
 * Noir — a film. A title card with a spotlight, then scenes: the protagonist (a poster and a
 * cast sheet), the reel (a draggable film strip), an interlude subtitle, what she does as rolling
 * credits, and the end credits (find her, leave a review). Expects $site, $tpl, $look, $preview.
 */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$notes = !empty($site['notes']['enabled']);
$collabs = Collabs::has($site);
$roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII'];
// Scenes are numbered in page order; Partners sits where the dashboard puts it.
$nav = Collabs::arrange($site, ['protagonist', 'reel', 'credits', 'collabs', $notes ? 'note' : null], 'reel');
$navLabels = ['protagonist' => 'The protagonist', 'reel' => 'The reel', 'credits' => 'Credits', 'collabs' => 'Partners', 'note' => 'Reviews'];
$scene = static fn (string $k): string => $roman[(int) array_search($k, $nav, true)] ?? '';
$cargs = ['variant' => 'noir', 'lead' => '<p class="nr-slate" data-reveal><b>In association with</b> <span>{kicker}</span></p>'];
$styles = ['assets/themes/noir/style.css'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '100vw']);
?>
<body class="nr">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>
<div class="nr-spot" aria-hidden="true"></div>

<header class="nr-top">
  <a class="nr-mark" href="#top" aria-label="<?= e(plain($id['displayName'])) ?> — back to the opening"><svg aria-hidden="true"><use href="#i-letters"/></svg></a>
  <nav class="nr-links" id="nr-menu" aria-label="Scenes">
<?php foreach ($nav as $k): ?>
    <a href="#<?= $k ?>"><i><?= $scene($k) ?></i> <?= e($navLabels[$k]) ?></a>
<?php endforeach; ?>
  </nav>
  <div class="nr-top__end">
    <?= Tpl::like($site, 'site', 'Applaud this page', 'nr-applause') ?>
    <?= Tpl::contactButton('nr-contact') ?>
    <button class="nr-burger" type="button" data-yd-menu aria-controls="nr-menu" aria-expanded="false" aria-label="Scenes"><span></span><span></span></button>
  </div>
</header>

<main id="main">
  <?php Tpl::collabs($site, 'top', $cargs); ?>

  <!-- Opening titles -->
  <section class="nr-open" id="top">
    <?= Tpl::photo($s['hero'], '100vw', ['class' => 'nr-open__bg', 'eager' => true]) ?>
    <div class="nr-open__shade" aria-hidden="true"></div>
    <div class="nr-letterbox" aria-hidden="true"><i></i><i></i></div>
    <div class="nr-open__titles">
      <p class="nr-open__kicker" data-reveal>Now showing</p>
      <h1 class="nr-open__name" data-reveal><span><?= e(plain($id['firstName'])) ?></span><em><?= e(plain($id['lastName'])) ?></em></h1>
      <p class="nr-open__roles" data-reveal><?= e(implode('  ·  ', array_map('plain', (array) $id['roles']))) ?></p>
      <p class="nr-open__line" data-reveal><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
      <div class="nr-open__cta" data-reveal>
        <a class="yd-btn yd-btn--solid" href="#reel"><span>Roll the reel</span><?= Tpl::icon('arrow') ?></a>
        <?= Tpl::talk($site, 'yd-btn nr-ghost', 'Ask') ?>
      </div>
    </div>
    <p class="nr-open__scene" aria-hidden="true"><span>Scene 01</span> <?= e(plain($c['hero']['cover'])) ?></p>
    <a class="nr-open__down" href="#protagonist" aria-label="Start the film"><?= Tpl::icon('arrow') ?></a>
  </section>

  <?php Tpl::collabs($site, 'hero', $cargs); ?>

  <!-- The protagonist -->
  <section class="nr-scene nr-protagonist" id="protagonist" aria-labelledby="nr-p-title">
    <p class="nr-slate" data-reveal><b>Scene <?= $scene('protagonist') ?></b> <span><?= e(plain($c['about']['eyebrow'])) ?></span></p>
    <div class="nr-poster" data-reveal>
      <?= Tpl::photo($s['aboutMain'], '(max-width: 860px) 86vw, 34vw', ['class' => 'frame nr-poster__photo']) ?>
      <?= $s['aboutSupport'] ? Tpl::photo($s['aboutSupport'], '150px', ['class' => 'nr-poster__inset', 'alt' => '']) : '' ?>
      <div class="nr-poster__bill">
        <p>Starring</p>
        <strong><?= e(plain($id['displayName'])) ?></strong>
        <small><?= e(plain($id['tagline'])) ?></small>
      </div>
    </div>
    <div class="nr-protagonist__text">
      <h2 class="nr-title" id="nr-p-title" data-reveal><?= rich($c['about']['title']) ?></h2>
      <p class="nr-lead" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
      <dl class="nr-cast" data-reveal-group>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
        <div data-reveal><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
      </dl>
    </div>
  </section>

  <!-- The reel -->
  <section class="nr-scene nr-reelscene" id="reel" aria-labelledby="nr-r-title">
    <header class="nr-reelscene__head">
      <p class="nr-slate" data-reveal><b>Scene <?= $scene('reel') ?></b> <span>The reel</span></p>
      <h2 class="nr-title" id="nr-r-title" data-reveal><?= rich($c['gallery']['title']) ?></h2>
      <p class="nr-lead" data-reveal><?= e(plain($c['gallery']['intro'])) ?> Drag the film, or double-tap a frame to applaud it.</p>
      <div class="yd-filters nr-filters" data-yd-filters role="group" aria-label="Filter the reel"></div>
    </header>
    <div class="nr-film">
      <div class="nr-film__strip" data-yd-gallery data-yd-reel>
<?php foreach ($photos as $i => $p): ?>
        <?= Tpl::shot($site, $p, $i, [
            'class' => 'nr-frame',
            'sizes' => '(max-width: 700px) 70vw, 340px',
            'like' => 'nr-heart',
            'reveal' => false,
            'caption' => '<b>' . sprintf('%02d', $i + 1) . '</b> <span>' . e($p['title']) . '</span>',
        ]) ?>
<?php endforeach; ?>
      </div>
      <div class="nr-film__controls">
        <button class="nr-film__btn" type="button" data-reel-prev aria-label="Rewind"><?= Tpl::icon('prev') ?></button>
        <span class="nr-film__hint" aria-hidden="true">drag · scroll · tap</span>
        <button class="nr-film__btn" type="button" data-reel-next aria-label="Forward"><?= Tpl::icon('arrow') ?></button>
      </div>
    </div>
  </section>

  <?php Tpl::collabs($site, 'gallery', $cargs); ?>

  <!-- Interlude — a subtitle -->
  <section class="nr-interlude" aria-label="Interlude">
    <?= Tpl::photo($s['story'], '100vw', ['class' => 'nr-interlude__bg']) ?>
    <div class="nr-interlude__shade" aria-hidden="true"></div>
    <blockquote class="nr-subtitle" data-reveal>
      <p>— <?= e(plain($c['story']['lineA'])) ?><br><em><?= e(plain($c['story']['lineB'])) ?></em></p>
      <footer><?= e(plain($c['story']['caption'])) ?></footer>
    </blockquote>
  </section>

  <!-- Credits roll -->
  <section class="nr-scene nr-credits" id="credits" aria-labelledby="nr-c-title">
    <p class="nr-slate" data-reveal><b>Scene <?= $scene('credits') ?></b> <span><?= e(plain($c['craft']['kicker'])) ?></span></p>
    <h2 class="nr-title nr-title--center" id="nr-c-title" data-reveal><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
    <p class="nr-lead nr-lead--center" data-reveal><?= e(plain($c['craft']['intro'])) ?></p>
    <ol class="nr-roll" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
      <li class="nr-roll__item" data-reveal>
        <span class="nr-roll__num"><?= $roman[$i] ?? $i + 1 ?></span>
        <?= $cp ? Tpl::photo($cp, '120px', ['class' => 'nr-roll__photo', 'alt' => '']) : '' ?>
        <h3><?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <?php Tpl::collabs($site, 'end', $cargs); ?>

  <!-- End credits -->
  <section class="nr-scene nr-end" id="elsewhere" aria-labelledby="nr-e-title">
    <p class="nr-slate" data-reveal><b>End credits</b> <span>Stay in touch</span></p>
    <h2 class="nr-title nr-title--center" id="nr-e-title" data-reveal><?= rich($c['social']['title']) ?></h2>
    <p class="nr-lead nr-lead--center" data-reveal><?= e(plain($c['social']['intro'])) ?></p>
    <ul class="nr-endcards" data-reveal-group>
<?php foreach ($socials as $soc): ?>
      <li class="nr-endcard<?= $soc['featured'] ? ' is-featured' : '' ?>" data-reveal>
        <a class="nr-endcard__link" <?= Tpl::ext($soc['url']) ?>><?= Tpl::icon($soc['platform']) ?><span><small><?= e($soc['label']) ?></small><b><?= e($soc['handle']) ?></b></span></a>
        <?= Tpl::qr($soc, 'nr-endcard__qr', true) ?>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if ($notes): ?>
  <section class="nr-scene nr-review" id="note" aria-labelledby="note-title">
    <div class="nr-ticket" data-reveal>
      <p class="nr-slate"><b>Reviews</b> <span>One line is enough</span></p>
      <h2 class="nr-title" id="note-title"><?= rich($c['note']['title']) ?></h2>
      <p class="nr-lead"><?= e(plain($c['note']['intro'])) ?></p>
      <?php Tpl::partial('note', ['site' => $site, 'variant' => 'noir']); ?>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="nr-fin">
  <p class="nr-fin__word" data-reveal>Fin.</p>
  <h2 class="nr-fin__thanks" data-reveal><?= rich($c['footer']['thanks']) ?></h2>
  <div class="nr-fin__applause" data-reveal><?= Tpl::like($site, 'site', 'Applaud this page', 'yd-like--big nr-applause nr-applause--big', 'Applaud') ?></div>
  <p class="nr-fin__credit"><?= e(plain($id['displayName'])) ?> — <?= e(plain($id['tagline'])) ?></p>
  <ul class="nr-fin__social">
<?php foreach ($socials as $soc): ?>
    <li><a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a></li>
<?php endforeach; ?>
  </ul>
  <p class="nr-fin__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?> · <a href="#top">Back to the opening ↑</a></p>
</footer>

<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
