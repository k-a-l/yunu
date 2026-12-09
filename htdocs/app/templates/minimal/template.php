<?php
/** Minimal — clean & modern: white space, a precise grid, numbered sections and quiet type. Expects $site, $tpl, $look, $preview. */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$photos = $site['photos'];
$socials = $site['socials'];
$featured = array_values(array_filter($socials, static fn ($x) => $x['featured']))[0] ?? ($socials[0] ?? null);
$notes = !empty($site['notes']['enabled']);
$styles = ['assets/themes/minimal/style.css'];
$no = static fn (int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles') + ['heroSizes' => '(max-width: 900px) 92vw, 40vw']);
?>
<body class="mn">
<a class="skip-link" href="#main">Skip to content</a>
<?php Tpl::partial('sprite'); ?>

<header class="mn-nav">
  <a class="mn-brand" href="#top" aria-label="<?= e(plain($id['displayName'])) ?> — back to top"><?= e(plain($id['displayName'])) ?></a>
  <nav class="mn-links" id="mn-menu" aria-label="Primary">
    <a href="#about"><span>01</span>About</a>
    <a href="#work"><span>02</span>Work</a>
    <a href="#moments"><span>03</span>Moments</a>
    <a href="#hello"><span>04</span>Elsewhere</a>
<?php if ($notes): ?>
    <a href="#note"><span>05</span>Note</a>
<?php endif; ?>
  </nav>
  <?php if ($featured): ?><a class="mn-nav__cta" <?= Tpl::ext($featured['url']) ?>><span>Follow</span><?= Tpl::icon('arrow-out') ?></a><?php endif; ?>
  <button class="mn-burger" type="button" data-yd-menu aria-controls="mn-menu" aria-expanded="false" aria-label="Menu"><?= Tpl::icon('menu') ?></button>
</header>

<main id="main">
  <section class="mn-hero" id="top">
    <div class="mn-hero__copy">
      <p class="mn-label" data-reveal><?= e(plain($c['hero']['eyebrow'])) ?></p>
      <h1 class="mn-name" data-reveal><span><?= e(plain($id['firstName'])) ?></span> <span><?= e(plain($id['lastName'])) ?></span></h1>
      <ul class="mn-roles" data-reveal>
<?php foreach ((array) $id['roles'] as $role): ?>
        <li><?= e(plain($role)) ?></li>
<?php endforeach; ?>
      </ul>
      <div class="mn-hero__foot" data-reveal>
        <p class="mn-quote"><?= e(plain($c['hero']['quoteA'])) ?> <em><?= e(plain($c['hero']['quoteB'])) ?></em></p>
        <p class="mn-sub"><?= e(plain($c['hero']['sub'])) ?></p>
        <div class="mn-actions">
          <a class="yd-btn yd-btn--solid" href="#moments"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><?= Tpl::icon('arrow') ?></a>
<?php if (!empty($site['companion']['enabled'])): ?>
          <button class="yd-btn mn-btn-line" type="button" data-yd-talk><?= Tpl::icon('talk') ?><span>Talk to <?= e($site['companion']['name']) ?></span></button>
<?php else: ?>
          <a class="yd-btn mn-btn-line" href="#hello"><span><?= e(plain($c['hero']['ctaSecondary'])) ?></span></a>
<?php endif; ?>
        </div>
      </div>
    </div>
    <figure class="mn-hero__art" data-reveal>
      <?= Tpl::photo($s['hero'], '(max-width: 900px) 92vw, 40vw', ['class' => 'frame mn-hero__photo', 'eager' => true]) ?>
      <figcaption class="mn-figcap"><span>Fig. 01</span><?= e(plain($c['hero']['cover'])) ?></figcaption>
    </figure>
  </section>

  <div class="mn-ticker" aria-hidden="true">
    <div class="mn-ticker__track">
<?php for ($r = 0; $r < 2; $r++): foreach ((array) $c['phrases'] as $phrase): ?>
      <span><?= e(plain($phrase)) ?></span><i></i>
<?php endforeach; endfor; ?>
    </div>
  </div>

  <section class="mn-section mn-about" id="about" aria-labelledby="mn-about-title">
    <header class="mn-head" data-reveal>
      <p class="mn-index"><span>01</span><?= e(plain($c['about']['eyebrow'])) ?></p>
      <h2 class="mn-title" id="mn-about-title"><?= rich($c['about']['title']) ?></h2>
    </header>
    <div class="mn-about__grid">
      <div class="mn-about__photos" data-reveal>
        <?= Tpl::photo($s['aboutMain'], '(max-width: 900px) 60vw, 28vw', ['class' => 'mn-about__main']) ?>
<?php if ($s['aboutSupport']): ?>
        <?= Tpl::photo($s['aboutSupport'], '(max-width: 900px) 30vw, 14vw', ['class' => 'mn-about__side', 'alt' => '']) ?>
<?php endif; ?>
      </div>
      <div class="mn-about__text">
        <p class="mn-lead" data-reveal><?= e(plain($c['about']['body'])) ?> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
        <dl class="mn-table" data-reveal-group>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
          <div data-reveal><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
        </dl>
      </div>
    </div>
  </section>

  <section class="mn-section mn-work" id="work" aria-labelledby="mn-work-title">
    <header class="mn-head" data-reveal>
      <p class="mn-index"><span>02</span><?= e(plain($c['craft']['kicker'])) ?></p>
      <div>
        <h2 class="mn-title" id="mn-work-title"><?= e(plain($c['craft']['titleA'])) ?> <em><?= e(plain($c['craft']['titleB'])) ?></em></h2>
        <p class="mn-lead"><?= e(plain($c['craft']['intro'])) ?></p>
      </div>
    </header>
    <ol class="mn-services" data-reveal-group>
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
      <li class="mn-service" data-reveal>
        <span class="mn-service__no">(<?= $no($i + 1) ?>)</span>
        <?= $cp ? Tpl::photo($cp, '(max-width: 900px) 92vw, 30vw', ['class' => 'mn-service__photo', 'alt' => '']) : '<span class="mn-service__photo"></span>' ?>
        <h3><?= e(plain($item['title'])) ?></h3>
        <p><?= e(plain($item['desc'])) ?></p>
      </li>
<?php endforeach; ?>
    </ol>
  </section>

  <section class="mn-section mn-gallery" id="moments" aria-labelledby="mn-gallery-title">
    <header class="mn-head" data-reveal>
      <p class="mn-index"><span>03</span>Selected frames</p>
      <div>
        <h2 class="mn-title" id="mn-gallery-title"><?= rich($c['gallery']['title']) ?></h2>
        <p class="mn-lead"><?= e(plain($c['gallery']['intro'])) ?></p>
        <div class="yd-filters" data-yd-filters role="group" aria-label="Filter photos"></div>
      </div>
    </header>
    <div class="mn-grid" data-yd-gallery>
<?php foreach ($photos as $i => $p): ?>
      <figure class="mn-tile yd-gitem" data-photo="<?= $i ?>" data-tags="<?= e(implode(' ', $p['tags'])) ?>" tabindex="0" role="button" aria-label="Open photo: <?= e($p['title']) ?>" data-reveal>
        <div class="mn-tile__img">
          <?= Tpl::photo($p, '(max-width: 600px) 92vw, (max-width: 1000px) 46vw, 24vw') ?>
          <button class="mn-love" type="button" data-yd-love="<?= e($p['uid']) ?>" aria-pressed="false" aria-label="Love “<?= e($p['title']) ?>”"><?= Tpl::icon('heart') ?></button>
        </div>
        <figcaption><span><?= $no($i + 1) ?></span><strong><?= e($p['title']) ?></strong><?php if ($p['meta'] !== ''): ?><small><?= e($p['meta']) ?></small><?php endif; ?></figcaption>
      </figure>
<?php endforeach; ?>
    </div>
  </section>

  <section class="mn-section mn-story" aria-label="A little story">
    <?= Tpl::photo($s['story'], '(max-width: 900px) 92vw, 34vw', ['class' => 'frame mn-story__photo']) ?>
    <blockquote class="mn-story__quote" data-reveal>
      <p><?= e(plain($c['story']['lineA'])) ?> <em><?= e(plain($c['story']['lineB'])) ?></em></p>
      <footer>— <?= e(plain($c['story']['caption'])) ?></footer>
    </blockquote>
  </section>

  <section class="mn-section mn-social" id="hello" aria-labelledby="mn-social-title">
    <header class="mn-head" data-reveal>
      <p class="mn-index"><span>04</span>Elsewhere</p>
      <div>
        <h2 class="mn-title" id="mn-social-title"><?= rich($c['social']['title']) ?></h2>
        <p class="mn-lead"><?= e(plain($c['social']['intro'])) ?></p>
      </div>
    </header>
    <ul class="mn-rows" data-reveal-group>
<?php foreach ($socials as $soc): ?>
      <li class="mn-row<?= $soc['featured'] ? ' is-featured' : '' ?>" data-reveal>
        <a class="mn-row__link" <?= Tpl::ext($soc['url']) ?>>
          <span class="mn-row__icon"><?= Tpl::icon($soc['platform']) ?></span>
          <strong><?= e($soc['label']) ?></strong>
          <span class="mn-row__handle"><?= e($soc['handle']) ?></span>
          <?= Tpl::icon('arrow-out', 'mn-row__go') ?>
        </a>
        <?php if ($soc['line'] !== ''): ?><p class="mn-row__line"><?= e($soc['line']) ?></p><?php endif; ?>
        <div class="mn-row__qr">
          <div class="yd-qr" data-yd-qr="<?= e($soc['url']) ?>" data-label="QR code for <?= e($soc['label']) ?>"></div>
          <div class="yd-qrtools">
            <button class="yd-mini" type="button" data-yd-copy="<?= e($soc['url']) ?>"><?= Tpl::icon('copy') ?> Copy</button>
            <button class="yd-mini" type="button" data-yd-qr-download="<?= e($soc['url']) ?>" data-name="<?= e($soc['label']) ?>"><?= Tpl::icon('download') ?> Save QR</button>
          </div>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

<?php if ($notes): ?>
  <section class="mn-section mn-note" id="note" aria-labelledby="mn-note-title">
    <header class="mn-head" data-reveal>
      <p class="mn-index"><span>05</span>Write</p>
      <div>
        <h2 class="mn-title" id="mn-note-title"><?= rich($c['note']['title']) ?></h2>
        <p class="mn-lead"><?= e(plain($c['note']['intro'])) ?></p>
      </div>
    </header>
    <div class="mn-note__form" data-reveal><?php Tpl::partial('note', ['site' => $site, 'variant' => 'minimal']); ?></div>
  </section>
<?php endif; ?>
</main>

<footer class="mn-footer">
  <p class="mn-index"><span>—</span><?= e(plain($c['footer']['kicker'])) ?></p>
  <h2 class="mn-footer__thanks"><?= rich($c['footer']['thanks']) ?></h2>
  <div class="mn-footer__bar">
    <p><?= e(plain($id['displayName'])) ?> — <?= e(plain($id['tagline'])) ?></p>
    <ul class="mn-footer__social">
<?php foreach ($socials as $soc): ?>
      <li><a <?= Tpl::ext($soc['url']) ?>><?= e($soc['label']) ?></a></li>
<?php endforeach; ?>
    </ul>
    <p>© <span data-year><?= date('Y') ?></span> · <a href="#top">Back to top ↑</a></p>
  </div>
</footer>
<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
