<?php
/**
 * Editorial — a magazine issue. A full-bleed cover with the masthead and cover lines, contents
 * that follow your reading (with a progress bar), the interview spread with a fact file, the
 * portfolio with numbered figures, features, a pull-quote page, classifieds and letters.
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
// Contents and section numbers follow the page order; Partners sits where the dashboard puts it.
$nav = Collabs::arrange($site, ['interview', 'portfolio', 'features', 'collabs', 'classifieds', $notes ? 'note' : null], 'portfolio');
$navLabels = ['interview' => 'The interview', 'portfolio' => 'Portfolio', 'features' => 'Features', 'collabs' => 'Partners', 'classifieds' => 'Find her', 'note' => 'Letters'];
$no = static fn (string $k): string => sprintf('%02d', (int) array_search($k, $nav, true) + 1);
$cargs = ['variant' => 'editorial', 'lead' => '<header class="ed-folio" data-reveal><b>' . ($collabs ? $no('collabs') : '') . '</b><span>Partners</span><span>{kicker}</span></header>'];
$first = plain($id['firstName']);
$sizes = ['ed-fig--xl', 'ed-fig--m', 'ed-fig--m', 'ed-fig--tall', 'ed-fig--s', 'ed-fig--s', 'ed-fig--wide', 'ed-fig--m'];
$styles = ['assets/themes/editorial/style.css'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '100vw']);
?>
<body class="ed" data-yd-scroll>
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>

<header class="ed-bar">
  <span class="ed-bar__progress" aria-hidden="true"></span>
  <a class="ed-bar__brand" href="#top"><?= e($first) ?></a>
  <nav class="ed-bar__toc" id="ed-menu" aria-label="Contents" data-yd-toc>
<?php foreach ($nav as $k): ?>
    <a href="#<?= $k ?>"><b><?= $no($k) ?></b> <?= e($navLabels[$k]) ?></a>
<?php endforeach; ?>
  </nav>
  <div class="ed-bar__end">
    <?= Tpl::like($site, 'site', 'Like this issue', 'ed-like') ?>
    <?= Tpl::contactButton('ed-contact') ?>
    <button class="ed-bar__menu" type="button" data-yd-menu aria-controls="ed-menu" aria-expanded="false">Contents</button>
  </div>
</header>

<main id="main">
  <?php Tpl::collabs($site, 'top', $cargs); ?>

  <!-- The cover -->
  <section class="ed-cover" id="top">
    <?= Tpl::photo($s['hero'], '100vw', ['class' => 'ed-cover__photo', 'eager' => true]) ?>
    <div class="ed-cover__shade" aria-hidden="true"></div>
    <p class="ed-cover__issue">The <?= e(date('F')) ?> issue · <?= e(date('Y')) ?></p>
    <h1 class="ed-mast" style="--len:<?= max(3, mb_strlen($first)) ?>"><?= e($first) ?></h1>
    <ul class="ed-coverlines">
      <li class="ed-coverlines__lead"><small>Cover story</small><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></li>
<?php foreach ((array) $id['roles'] as $i => $role): ?>
      <li><b><?= sprintf('%02d', $i + 1) ?></b> <?= e(plain($role)) ?></li>
<?php endforeach; ?>
      <li><b>+</b> <?= e(plain($c['gallery']['title'])) ?></li>
    </ul>
    <div class="ed-barcode" aria-hidden="true"><span></span><small><?= e(date('Y')) ?> · <?= e(mb_strtoupper(mb_substr($first, 0, 3))) ?></small></div>
    <p class="ed-cover__cap"><?= e(plain($c['hero']['cover'])) ?></p>
  </section>

  <?php Tpl::collabs($site, 'hero', $cargs); ?>

  <!-- The interview -->
  <section class="ed-spread" id="interview" aria-labelledby="ed-int-title">
    <header class="ed-folio" data-reveal><b><?= $no('interview') ?></b><span>The interview</span><span><?= e(plain($id['displayName'])) ?></span></header>
    <div class="ed-spread__grid">
      <article class="ed-article">
        <p class="ed-kicker" data-reveal><?= e(plain($c['about']['eyebrow'])) ?></p>
        <h2 class="ed-headline" id="ed-int-title" data-reveal><?= rich($c['about']['title']) ?></h2>
        <p class="ed-standfirst" data-reveal><?= e(plain($c['hero']['sub'])) ?></p>
        <div class="ed-columns" data-reveal>
          <p class="ed-q">Who is <?= e($first) ?>?</p>
          <p class="ed-dropcap"><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
          <p class="ed-q">And what does she do?</p>
          <p><?= e(plain($c['craft']['intro'])) ?></p>
          <blockquote class="ed-pull"><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></blockquote>
<?php foreach ((array) $c['craft']['items'] as $item): ?>
          <p><b><?= e(plain($item['title'])) ?>.</b> <?= e(plain($item['desc'])) ?></p>
<?php endforeach; ?>
        </div>
      </article>
      <aside class="ed-side">
        <figure class="ed-side__photo" data-reveal>
          <?= Tpl::photo($s['aboutMain'], '(max-width: 900px) 90vw, 30vw', ['class' => 'frame']) ?>
          <?= $s['aboutSupport'] ? Tpl::photo($s['aboutSupport'], '130px', ['class' => 'ed-side__inset', 'alt' => '']) : '' ?>
          <figcaption><b>Above</b> <?= e((string) ($s['aboutMain']['title'] ?? '')) ?></figcaption>
        </figure>
        <div class="ed-factfile" data-reveal>
          <p class="ed-factfile__title">Fact file</p>
          <dl>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
            <div><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
          </dl>
        </div>
      </aside>
    </div>
  </section>

  <!-- Portfolio -->
  <section class="ed-portfolio" id="portfolio" aria-labelledby="ed-port-title">
    <header class="ed-folio" data-reveal><b><?= $no('portfolio') ?></b><span>Portfolio</span><span><?= count($photos) ?> photographs</span></header>
    <div class="ed-portfolio__head">
      <h2 class="ed-headline" id="ed-port-title" data-reveal><?= rich($c['gallery']['title']) ?></h2>
      <div>
        <p class="ed-standfirst" data-reveal><?= e(plain($c['gallery']['intro'])) ?></p>
        <div class="yd-filters ed-filters" data-yd-filters role="group" aria-label="Filter the portfolio"></div>
      </div>
    </div>
    <div class="ed-grid" data-yd-gallery>
<?php foreach ($photos as $i => $p): ?>
      <?= Tpl::shot($site, $p, $i, [
          'class' => 'ed-fig ' . $sizes[$i % count($sizes)],
          'sizes' => '(max-width: 700px) 92vw, 46vw',
          'like' => 'ed-like--photo',
          'caption' => '<b>Fig. ' . ($i + 1) . '</b> ' . e($p['title']) . ($p['meta'] !== '' ? ' <span>— ' . e($p['meta']) . '</span>' : ''),
      ]) ?>
<?php endforeach; ?>
    </div>
  </section>

  <?php Tpl::collabs($site, 'gallery', $cargs); ?>

  <!-- A pull-quote page -->
  <section class="ed-quotepage" aria-label="A thought">
    <?= Tpl::photo($s['story'], '(max-width: 900px) 100vw, 50vw', ['class' => 'ed-quotepage__photo']) ?>
    <blockquote class="ed-quotepage__quote" data-reveal>
      <p>“<?= e(plain($c['story']['lineA'])) ?> <em><?= e(plain($c['story']['lineB'])) ?></em>”</p>
      <footer><?= e(plain($c['story']['caption'])) ?></footer>
    </blockquote>
  </section>

  <!-- Features -->
  <section class="ed-features" id="features" aria-labelledby="ed-feat-title">
    <header class="ed-folio" data-reveal><b><?= $no('features') ?></b><span>Features</span><span><?= e(plain($c['craft']['kicker'])) ?></span></header>
    <h2 class="ed-headline ed-headline--center" id="ed-feat-title" data-reveal><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
    <ol class="ed-featlist" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
      <li class="ed-feat" data-reveal>
        <?= $cp ? Tpl::photo($cp, '(max-width: 900px) 90vw, 30vw', ['class' => 'ed-feat__photo', 'alt' => '']) : '' ?>
        <span class="ed-feat__no"><?= sprintf('%02d', $i + 1) ?></span>
        <h3><?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <?php Tpl::collabs($site, 'end', $cargs); ?>

  <!-- Classifieds + Letters -->
  <section class="ed-back" id="classifieds" aria-labelledby="ed-class-title">
    <header class="ed-folio" data-reveal><b><?= $no('classifieds') ?></b><span>Find her</span><span>Classifieds</span></header>
    <div class="ed-back__grid">
      <div>
        <h2 class="ed-headline" id="ed-class-title" data-reveal><?= rich($c['social']['title']) ?></h2>
        <p class="ed-standfirst" data-reveal><?= e(plain($c['social']['intro'])) ?></p>
        <ul class="ed-classifieds" data-reveal-group>
<?php foreach ($socials as $soc): ?>
          <li class="ed-ad<?= $soc['featured'] ? ' is-featured' : '' ?>" data-reveal>
            <div class="ed-ad__text">
              <p class="ed-ad__label"><?= Tpl::icon($soc['platform']) ?> <?= e($soc['label']) ?></p>
              <a class="ed-ad__handle" <?= Tpl::ext($soc['url']) ?>><?= e($soc['handle']) ?></a>
              <?php if ($soc['line'] !== ''): ?><p class="ed-ad__line"><?= e($soc['line']) ?></p><?php endif; ?>
            </div>
            <div class="ed-ad__qr"><?= Tpl::qr($soc, '', true) ?></div>
          </li>
<?php endforeach; ?>
        </ul>
      </div>
<?php if ($notes): ?>
      <div class="ed-letters" id="note">
        <header class="ed-folio ed-folio--small"><b><?= $no('note') ?></b><span>Letters to the editor</span></header>
        <h2 class="ed-headline ed-headline--small" id="note-title"><?= rich($c['note']['title']) ?></h2>
        <p class="ed-standfirst"><?= e(plain($c['note']['intro'])) ?></p>
        <?php Tpl::partial('note', ['site' => $site, 'variant' => 'editorial']); ?>
      </div>
<?php endif; ?>
    </div>
  </section>
</main>

<footer class="ed-colophon">
  <p class="ed-colophon__thanks"><?= rich($c['footer']['thanks']) ?></p>
  <p class="ed-colophon__mast"><?= e(plain($id['displayName'])) ?></p>
  <div class="ed-colophon__row">
    <span><?= e(plain($id['tagline'])) ?></span>
    <?= Tpl::like($site, 'site', 'Like this issue', 'ed-like ed-like--foot', 'Like this issue') ?>
    <span class="ed-colophon__social">
<?php foreach ($socials as $soc): ?>
      <a <?= Tpl::ext($soc['url']) ?> aria-label="<?= e($soc['label']) ?>"><?= Tpl::icon($soc['platform']) ?></a>
<?php endforeach; ?>
    </span>
  </div>
  <p class="ed-colophon__fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?>. All rights reserved. · <a href="#top">Back to the cover ↑</a></p>
</footer>

<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
