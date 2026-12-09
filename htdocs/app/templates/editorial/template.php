<?php
/** Editorial — chic & confident magazine. Expects $site, $tpl, $look, $preview. */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$first = plain($id['firstName']);
$pattern = ['xl', 'm', 'm', 'l', 's', 's', 'm', 'l'];
$styles = ['assets/themes/editorial/style.css'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 860px) 92vw, 46vw']);
?>
<body class="ed">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>

<header class="ed-bar">
  <span class="ed-bar__issue">Issue Nº 01 · <?= e(date('F Y')) ?></span>
  <nav class="ed-bar__nav" id="ed-menu" aria-label="Primary"><a href="#interview">The interview</a><a href="#spread">The spread</a><a href="#follow">Follow</a><?php if (!empty($site['notes']['enabled'])): ?><a href="#note">Letters</a><?php endif; ?></nav>
  <button class="ed-bar__menu" type="button" data-yd-menu aria-controls="ed-menu" aria-expanded="false">Contents</button>
</header>

<main id="main">
  <section class="ed-cover" id="top">
    <h1 class="ed-mast" style="--len:<?= max(3, mb_strlen($first)) ?>" data-reveal><?= e($first) ?></h1>
    <div class="ed-cover__grid">
      <ul class="ed-lines ed-lines--left" data-reveal-group>
        <li data-reveal><span>The</span> <?= e(plain($id['roles'][0] ?? 'Creator')) ?> <em>issue</em></li>
        <li data-reveal><b>p. 03</b> <?= e(plain($c['craft']['titleA'])) ?> <?= e(plain($c['craft']['titleB'])) ?></li>
        <li data-reveal><b>p. 05</b> <?= e(plain($c['about']['title'])) ?></li>
      </ul>
      <figure class="ed-cover__photo" data-reveal>
        <?= Tpl::photo($s['hero'], '(max-width: 860px) 92vw, 46vw', ['eager' => true, 'class' => 'frame']) ?>
        <figcaption><?= e(plain($c['hero']['cover'])) ?></figcaption>
      </figure>
      <ul class="ed-lines ed-lines--right" data-reveal-group>
        <li data-reveal class="ed-big">“<?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em>”</li>
        <li data-reveal><b>p. 07</b> <?= e(plain($c['gallery']['title'])) ?></li>
        <li data-reveal><b>p. 11</b> <?= e(plain($c['social']['title'])) ?></li>
        <li class="ed-barcode" aria-hidden="true"><i></i><span><?= e(strtoupper(plain($id['lastName']))) ?> · <?= e(date('Y')) ?></span></li>
      </ul>
    </div>
    <div class="ed-cover__foot" data-reveal>
      <p class="ed-sub"><?= e(plain($c['hero']['sub'])) ?></p>
      <div class="ed-actions">
        <a class="yd-btn yd-btn--solid" href="#spread"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><?= Tpl::icon('arrow') ?></a>
<?php if (!empty($site['companion']['enabled'])): ?>
        <button class="yd-btn" type="button" data-yd-talk><?= Tpl::icon('talk') ?><span>Ask <?= e($site['companion']['name']) ?></span></button>
<?php endif; ?>
      </div>
    </div>
  </section>

  <div class="ed-marquee" aria-hidden="true"><div class="ed-marquee__track"><?php for ($r = 0; $r < 2; $r++): foreach ((array) $c['phrases'] as $p): ?><span><?= e(plain($p)) ?></span><i>✦</i><?php endforeach; endfor; ?></div></div>

  <section class="ed-section ed-interview" id="interview" aria-labelledby="ed-int">
    <header class="ed-folio" data-reveal><span>05</span><span>The interview</span><span><?= e(plain($id['displayName'])) ?></span></header>
    <div class="ed-interview__grid">
      <div class="ed-interview__text">
        <h2 class="ed-title" id="ed-int" data-reveal><?= rich($c['about']['title']) ?></h2>
        <dl class="ed-qa">
          <div data-reveal><dt>Who is <?= e($first) ?>?</dt><dd class="ed-drop"><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></dd></div>
<?php foreach ((array) $c['craft']['items'] as $i => $item): if ($i > 1) { break; } ?>
          <div data-reveal><dt><?= $i === 0 ? 'What does she create?' : 'And behind the scenes?' ?></dt><dd><?= e(plain($item['desc'])) ?></dd></div>
<?php endforeach; ?>
        </dl>
      </div>
      <aside class="ed-factbox" data-reveal>
        <?= Tpl::photo($s['aboutMain'], '(max-width: 860px) 80vw, 26vw', ['class' => 'frame']) ?>
        <h3>Fact file</h3>
        <dl>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
          <div><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
        </dl>
      </aside>
    </div>
  </section>

  <section class="ed-section ed-columns" aria-labelledby="ed-craft">
    <header class="ed-folio" data-reveal><span>03</span><span><?= e(plain($c['craft']['kicker'])) ?></span><span>In three parts</span></header>
    <h2 class="ed-title ed-title--center" id="ed-craft" data-reveal><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
    <ol class="ed-cols" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): ?>
      <li data-reveal><span class="ed-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><h3><?= e(plain($item['title'])) ?></h3><p><?= e(plain($item['desc'])) ?></p></li>
<?php endforeach; ?>
    </ol>
  </section>

  <section class="ed-section ed-spread-wrap" id="spread" aria-labelledby="ed-spread">
    <header class="ed-folio" data-reveal><span>07</span><span>The spread</span><span>Photographs</span></header>
    <div class="ed-spread__head">
      <h2 class="ed-title" id="ed-spread" data-reveal><?= rich($c['gallery']['title']) ?></h2>
      <div data-reveal><p><?= e(plain($c['gallery']['intro'])) ?></p><div class="yd-filters" data-yd-filters role="group" aria-label="Filter photos"></div></div>
    </div>
    <div class="ed-spread" data-yd-gallery>
<?php foreach ($photos as $i => $p): $size = $pattern[$i % count($pattern)]; ?>
      <figure class="ed-shot ed-shot--<?= $size ?> yd-gitem" data-photo="<?= $i ?>" data-tags="<?= e(implode(' ', $p['tags'])) ?>" tabindex="0" role="button" aria-label="Open photo: <?= e($p['title']) ?>" data-reveal>
        <?= Tpl::photo($p, $size === 'xl' ? '(max-width: 860px) 92vw, 60vw' : '(max-width: 860px) 46vw, 30vw') ?>
        <figcaption><b>p. <?= str_pad((string) ($i + 8), 2, '0', STR_PAD_LEFT) ?></b> <?= e($p['title']) ?><?php if ($p['meta'] !== ''): ?> <span>— <?= e($p['meta']) ?></span><?php endif; ?></figcaption>
      </figure>
<?php endforeach; ?>
    </div>
  </section>

  <section class="ed-section ed-pull" aria-label="Pull quote">
    <figure class="ed-pull__photo" data-reveal><?= Tpl::photo($s['story'], '(max-width: 860px) 70vw, 34vw', ['class' => 'frame']) ?></figure>
    <blockquote class="ed-pull__quote" data-reveal><span class="ed-qmark" aria-hidden="true"><?= Tpl::icon('quote') ?></span><p><?= e(plain($c['story']['lineA'])) ?> <em><?= e(plain($c['story']['lineB'])) ?></em></p><footer><?= e(plain($c['story']['caption'])) ?></footer></blockquote>
  </section>

  <section class="ed-section ed-follow" id="follow" aria-labelledby="ed-follow">
    <header class="ed-folio" data-reveal><span>11</span><span>Where to follow</span><span>Contributors</span></header>
    <h2 class="ed-title" id="ed-follow" data-reveal><?= rich($c['social']['title']) ?></h2>
    <p class="ed-lead" data-reveal><?= e(plain($c['social']['intro'])) ?></p>
    <table class="ed-table">
      <caption class="sr-only">Social profiles</caption>
      <tbody>
<?php foreach ($socials as $soc): ?>
        <tr data-reveal>
          <th scope="row"><a <?= Tpl::ext($soc['url']) ?>><?= Tpl::icon($soc['platform']) ?> <?= e($soc['label']) ?></a></th>
          <td class="ed-table__handle"><?= e($soc['handle']) ?><?php if ($soc['line'] !== ''): ?><span><?= e($soc['line']) ?></span><?php endif; ?></td>
          <td class="ed-table__qr"><div class="yd-qr" data-yd-qr="<?= e($soc['url']) ?>" data-label="QR code for <?= e($soc['label']) ?>"></div></td>
          <td class="ed-table__tools"><button class="yd-mini" type="button" data-yd-copy="<?= e($soc['url']) ?>"><?= Tpl::icon('copy') ?> Copy</button><button class="yd-mini" type="button" data-yd-qr-download="<?= e($soc['url']) ?>" data-name="<?= e($soc['label']) ?>"><?= Tpl::icon('download') ?> QR</button></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </section>

<?php if (!empty($site['notes']['enabled'])): ?>
  <section class="ed-section ed-letters" id="note" aria-labelledby="ed-note">
    <header class="ed-folio" data-reveal><span>12</span><span>Letters to the editor</span><span>Write in</span></header>
    <div class="ed-letters__grid">
      <div data-reveal><h2 class="ed-title" id="ed-note"><?= rich($c['note']['title']) ?></h2><p class="ed-lead"><?= e(plain($c['note']['intro'])) ?></p></div>
      <div data-reveal><?php Tpl::partial('note', ['site' => $site, 'variant' => 'editorial']); ?></div>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="ed-footer">
  <p class="ed-footer__kicker"><?= e(plain($c['footer']['kicker'])) ?></p>
  <h2 class="ed-title ed-title--center"><?= rich($c['footer']['thanks']) ?></h2>
  <p class="ed-footer__mast" aria-hidden="true"><?= e(plain($id['displayName'])) ?></p>
  <ul class="ed-footer__social"><?php foreach ($socials as $soc): ?><li><a <?= Tpl::ext($soc['url']) ?>><?= e($soc['label']) ?></a></li><?php endforeach; ?></ul>
  <p class="ed-fine">© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?>. All rights reserved. <a href="#top">Back to the cover ↑</a></p>
</footer>
<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
