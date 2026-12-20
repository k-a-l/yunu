<?php
/** Ethereal — the original edition (Three.js glass jewel), now fed from the dashboard. */
defined('YD') || exit;

$id = $site['identity'];
$c = $site['content'];
$s = $site['slots'];
$collabs = Collabs::has($site);
$first = plain($id['firstName']);
$last = plain($id['lastName']);
$featured = array_values(array_filter($site['socials'], static fn ($x) => $x['featured']))[0] ?? ($site['socials'][0] ?? null);

$img = static function (?array $p, string $sizes, string $attrs = ''): string {
    if (!$p) {
        return '';
    }
    return '<img src="' . e($p['src']) . '" srcset="' . e($p['srcset']) . '" sizes="' . e($sizes) . '" width="' . $p['w'] . '" height="' . $p['h']
        . '" alt="' . e($p['alt']) . '" decoding="async" draggable="false" style="object-position:' . e($p['focus']) . '" ' . $attrs . '>';
};
$conf = static fn (?array $p) => $p ? ['src' => $p['src'], 'width' => $p['w'], 'height' => $p['h'], 'position' => $p['focus'], 'alt' => $p['alt'], 'lqip' => $p['lqip']] : null;
$ethereal = [
    'site' => ['url' => site_url(), 'title' => plain($site['seo']['title'] ?? ''), 'year' => (int) date('Y')],
    'person' => ['displayName' => plain($id['displayName']), 'firstName' => $first, 'lastName' => $last, 'alsoKnownAs' => plain($id['alsoKnownAs'] ?? ''), 'role' => plain($id['roles'][0] ?? '')],
    'content' => [
        'introTagline' => plain($c['hero']['introTagline']), 'tagline' => plain($id['tagline']),
        'heroQuoteA' => plain($c['hero']['quoteA']), 'heroQuoteB' => plain($c['hero']['quoteB']), 'heroSub' => plain($c['hero']['sub']),
        'aboutBody' => plain($c['about']['body']), 'aboutBodyEnd' => plain($c['about']['bodyEnd']),
        'storyLineA' => plain($c['story']['lineA']), 'storyLineB' => plain($c['story']['lineB']),
        'footerThanks' => plain($c['footer']['thanks']), 'phrases' => array_map('plain', (array) $c['phrases']),
    ],
    'images' => array_filter(['hero' => $conf($s['hero']), 'aboutMain' => $conf($s['aboutMain']), 'aboutSupport' => $conf($s['aboutSupport']), 'story' => $conf($s['story'])]),
    'categories' => array_merge([['id' => 'all', 'label' => 'All']], $site['categories']),
    'gallery' => array_map(static fn ($p) => [
        'src' => $p['src'], 'srcset' => $p['srcset'], 'full' => $p['full'], 'width' => $p['w'], 'height' => $p['h'],
        'ratio' => max(0.5, min(1.4, $p['ratio'])), 'position' => $p['focus'], 'title' => $p['title'], 'meta' => $p['meta'],
        'tags' => $p['tags'], 'alt' => $p['alt'], 'lqip' => $p['lqip'], 'uid' => $p['uid'],
        'like' => Tpl::like($site, 'p:' . $p['uid'], 'Like “' . $p['title'] . '”', 'yd-like--photo g-item__like'),
    ], $site['photos']),
    'social' => array_map(static fn ($x) => ['id' => $x['platform'], 'platform' => $x['label'], 'handle' => $x['handle'], 'url' => $x['url'], 'line' => $x['line'], 'featured' => $x['featured']], $site['socials']),
];

$styles = ['assets/themes/ethereal/style.css'];
$scripts = ['assets/themes/ethereal/main.js'];
Tpl::partial('head', compact('site', 'tpl', 'look', 'preview', 'styles', 'scripts') + ['heroSizes' => '(max-width: 760px) 80vw, 34vw', 'heroFormat' => 'jpg']);
?>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <?php Tpl::partial('sprite'); ?>
  <script type="application/json" id="yd-ethereal"><?= json_for_html($ethereal) ?></script>

  <div class="stage" aria-hidden="true">
    <canvas class="stage__canvas" id="stage-canvas"></canvas>
    <div class="stage__fallback"><span class="aura aura--a"></span><span class="aura aura--b"></span><span class="orb"></span><span class="orbit orbit--a"></span><span class="orbit orbit--b"></span></div>
  </div>
  <div class="grain" aria-hidden="true"></div>

  <div class="intro" id="intro">
    <div class="intro__center">
      <svg class="intro__mono" viewBox="0 0 200 250" aria-hidden="true">
        <path class="draw" pathLength="1" d="M2.5,247.5V100A97.5,97.5 0 0 1 197.5,100V247.5Z" fill="none" stroke-width="2.6"/>
        <path class="draw draw--late" pathLength="1" d="M10.5,239.5V100A89.5,89.5 0 0 1 189.5,100V239.5Z" fill="none" stroke-width="1.1"/>
        <path class="draw draw--fill" pathLength="1" d="M117.37 204.53L117.37 204.53Q112.95 204.53 106.47 204.05Q99.99 203.58 94.46 203.58L94.46 203.58Q89.41 203.58 84.67 203.74Q79.93 203.89 76.14 203.89L76.14 203.89Q75.82 203.89 75.82 202.95Q75.82 202 76.14 202L76.14 202Q82.14 202 85.22 201.21Q88.3 200.42 89.33 198.05Q90.36 195.68 90.36 191.1L90.36 191.1L90.36 117.94Q90.36 113.36 89.33 111.07Q88.3 108.78 85.3 107.91Q82.3 107.04 76.29 107.04L76.29 107.04Q75.98 107.04 75.98 106.09Q75.98 105.14 76.29 105.14L76.29 105.14Q80.09 105.14 84.75 105.38Q89.41 105.62 94.46 105.62L94.46 105.62Q99.52 105.62 105.29 105.22Q111.05 104.83 115.16 104.83L115.16 104.83Q132.07 104.83 144.71 111.15Q157.35 117.47 164.38 128.37Q171.41 139.27 171.41 152.86L171.41 152.86Q171.41 164.71 167.14 174.27Q162.88 183.83 155.37 190.54Q147.87 197.26 138.07 200.89Q128.28 204.53 117.37 204.53M115.79 202.47L115.79 202.47Q129.07 202.47 139.26 197.18Q149.45 191.89 155.29 181.54Q161.14 171.19 161.14 156.34L161.14 156.34Q161.14 142.43 155.69 131.29Q150.24 120.15 140.28 113.52Q130.33 106.88 116.58 106.88L116.58 106.88Q106.95 106.88 102.84 108.86Q98.73 110.83 98.73 118.26L98.73 118.26L98.73 189.36Q98.73 196.15 101.97 199.31Q105.21 202.47 115.79 202.47" mask="url(#mono-knock)"/>
        <path class="draw draw--fill draw--late" pathLength="1" d="M43.84 211.79L43.84 211.79Q43.12 211.79 43.12 210.72Q43.12 209.65 43.84 209.65L43.84 209.65Q49.55 209.65 52.68 208.76Q55.8 207.87 57.32 205.19Q58.83 202.51 59.55 197.33L59.55 197.33L66.33 158.05L48.12 115.03Q45.27 108.24 42.05 105.29Q38.84 102.35 33.3 102.35L33.3 102.35Q32.59 102.35 32.59 101.28Q32.59 100.21 33.3 100.21L33.3 100.21Q35.8 100.21 38.75 100.47Q41.69 100.74 44.37 100.74L44.37 100.74Q50.26 100.74 55.62 100.47Q60.98 100.21 64.91 100.21L64.91 100.21Q65.08 100.21 65.08 100.21L65.08 100.21Q65.44 100.38 65.26 101.28L65.26 101.28Q65.08 102.35 64.37 102.35L64.37 102.35Q58.3 102.35 56.6 103.96Q54.91 105.56 56.51 109.49L56.51 109.49L74.72 153.41L99.9 118.24Q105.61 110.38 105.08 106.37Q104.54 102.35 97.76 102.35L97.76 102.35Q97.22 102.35 97.22 101.28Q97.22 100.21 97.76 100.21L97.76 100.21Q101.86 100.21 105.43 100.47Q109 100.74 114.72 100.74L114.72 100.74Q118.47 100.74 120.88 100.47Q123.29 100.21 126.68 100.21L126.68 100.21Q127.39 100.21 127.39 101.28Q127.39 102.35 126.68 102.35L126.68 102.35Q121.15 102.35 115.16 106.46Q109.18 110.56 103.47 118.42L103.47 118.42L75.08 156.8L67.94 197.33Q66.69 205.01 68.57 207.33Q70.44 209.65 79.19 209.65L79.19 209.65Q79.9 209.65 79.9 210.72Q79.9 211.79 79.19 211.79L79.19 211.79Q75.62 211.79 71.24 211.62Q66.87 211.44 61.69 211.44L61.69 211.44Q56.34 211.44 51.87 211.62Q47.41 211.79 43.84 211.79"/>
      </svg>
      <p class="intro__name" aria-hidden="true">
        <span class="intro__line intro__line--first" data-intro-split><?= e($first) ?></span>
        <span class="intro__line intro__line--last" data-intro-split><?= e($last) ?></span>
      </p>
      <p class="intro__tagline"><?= e(plain($c['hero']['introTagline'])) ?></p>
    </div>
    <div class="intro__foot">
      <span class="label">Nº 01 — The Ethereal Edition</span>
      <span class="intro__count" aria-hidden="true"><span id="intro-count">000</span><small>%</small></span>
    </div>
    <button class="intro__skip" type="button" id="intro-skip">Skip intro</button>
  </div>

  <div class="cursor" aria-hidden="true"><div class="cursor__ring"><span class="cursor__label">View</span></div><div class="cursor__dot"></div></div>

  <header class="site-header" id="site-header">
    <nav class="nav" aria-label="Primary">
      <a class="nav__brand" href="#home">
        <svg class="nav__mono" aria-hidden="true"><use href="#i-mono"/></svg>
        <span class="nav__brand-text"><span><?= e($first) ?></span> <span><?= e($last) ?></span></span>
        <span class="sr-only"> — back to the top</span>
      </a>
      <ul class="nav__links">
        <li><a href="#home" data-nav="home">Home</a></li>
        <li><a href="#about" data-nav="about">About</a></li>
        <li><a href="#gallery" data-nav="gallery">Gallery</a></li>
<?php if ($collabs): ?>
        <li><a href="#collabs" data-nav="collabs">Collabs</a></li>
<?php endif; ?>
        <li><a href="#social" data-nav="social">Social</a></li>
        <li class="nav__indicator" aria-hidden="true"></li>
      </ul>
      <div class="nav__end">
        <?= Tpl::like($site, 'site', 'Love this page', 'et-love') ?>
        <?= Tpl::contactButton('et-contact') ?>
        <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="mobile-menu"><span class="sr-only">Open menu</span><span class="nav__toggle-lines" aria-hidden="true"></span></button>
      </div>
    </nav>
  </header>

  <div class="menu" id="mobile-menu" inert>
    <nav class="menu__nav" aria-label="Mobile">
      <ol class="menu__links">
        <li><a href="#home"><span class="menu__num">01</span><span class="menu__label">Home</span></a></li>
        <li><a href="#about"><span class="menu__num">02</span><span class="menu__label">About</span></a></li>
        <li><a href="#gallery"><span class="menu__num">03</span><span class="menu__label">Gallery</span></a></li>
<?php if ($collabs): ?>
        <li><a href="#collabs"><span class="menu__num">04</span><span class="menu__label">Collabs</span></a></li>
<?php endif; ?>
        <li><a href="#social"><span class="menu__num"><?= $collabs ? '05' : '04' ?></span><span class="menu__label">Social</span></a></li>
      </ol>
    </nav>
    <div class="menu__foot"><p class="label">Find her elsewhere</p><ul class="menu__social" data-social-list></ul></div>
  </div>

  <main id="main">
    <section class="hero" id="home" data-nav-section="home" aria-labelledby="hero-title" tabindex="-1">
      <div class="hero__inner">
        <div class="hero__topline" data-hero-in><span class="label">Issue Nº 01</span><span class="label hero__topline-mid">The Ethereal Edition</span><span class="label"><?= e(date('Y')) ?></span></div>
        <h1 class="hero__title" id="hero-title"><span class="hero__first" data-split="chars"><?= e($first) ?></span> <span class="hero__last" data-split="chars"><?= e($last) ?></span></h1>
        <p class="hero__role label" data-hero-in><?php foreach ((array) $id['roles'] as $i => $role): ?><?= $i ? '<i aria-hidden="true"></i>' : '' ?><span><?= e(plain($role)) ?></span><?php endforeach; ?></p>
        <figure class="hero__portrait" data-hero-in>
          <div class="hero__arch-line" aria-hidden="true"></div>
          <div class="hero__arch frame"><div class="hero__parallax" data-speed="-0.06"><?= $img($s['hero'], '(max-width: 760px) 80vw, 34vw', 'fetchpriority="high" data-img="hero"') ?></div></div>
          <div class="hero__badge" aria-hidden="true">
            <svg class="hero__badge-ring" viewBox="0 0 120 120"><defs><path id="badge-circle" d="M60 60m-47 0a47 47 0 1 1 94 0a47 47 0 1 1-94 0"/></defs><text><textPath href="#badge-circle" textLength="292" lengthAdjust="spacing">Elegance in every frame · A story in every moment ·</textPath></text></svg>
            <svg class="hero__badge-mono"><use href="#i-letters"/></svg>
          </div>
          <figcaption class="hero__caption"><span class="label">Cover</span><em><?= e(plain($c['hero']['cover'])) ?></em></figcaption>
        </figure>
        <div class="hero__copy">
          <blockquote class="hero__quote" data-hero-in><p><span data-bind="content.heroQuoteA"><?= e(plain($c['hero']['quoteA'])) ?></span> <em data-bind="content.heroQuoteB"><?= e(plain($c['hero']['quoteB'])) ?></em></p></blockquote>
          <p class="hero__sub" data-hero-in><?= e(plain($c['hero']['sub'])) ?></p>
          <div class="hero__actions" data-hero-in>
            <a class="btn btn--solid" href="#gallery" data-cursor="link"><span><?= e(plain($c['hero']['ctaPrimary'])) ?></span><svg aria-hidden="true"><use href="#i-arrow"/></svg></a>
            <a class="btn btn--text" href="#social" data-cursor="link"><span>Find her elsewhere</span></a>
          </div>
        </div>
        <p class="hero__vertical label" aria-hidden="true" data-hero-in>Portraits · Moments · Memories</p>
        <a class="hero__scroll" href="#about" data-hero-in data-cursor="link"><span class="label">Scroll</span><i aria-hidden="true"></i></a>
      </div>
    </section>

    <div class="ribbon" aria-hidden="true"><div class="ribbon__track" id="ribbon-track"><?php foreach ((array) $c['phrases'] as $p): ?><span class="ribbon__item"><?= e(plain($p)) ?></span><?php endforeach; ?></div></div>

    <section class="about section" id="about" data-nav-section="about" aria-labelledby="about-title" tabindex="-1">
      <header class="folio" data-reveal><span>Nº 02</span><span>About</span><span>Beyond the frame</span></header>
      <div class="about__grid">
        <figure class="about__main" data-reveal-img>
          <div class="frame frame--arch"><div class="frame__parallax" data-speed="-0.05"><?= $img($s['aboutMain'], '(max-width: 760px) 86vw, 36vw', 'loading="lazy" data-img="aboutMain"') ?></div></div>
          <figcaption class="cap"><span class="label">Nº 02</span><em><?= e($s['aboutMain']['title'] ?? '') ?></em></figcaption>
        </figure>
        <figure class="about__support" data-reveal-img data-speed="0.08">
          <div class="frame"><div class="frame__parallax"><?= $img($s['aboutSupport'], '(max-width: 760px) 50vw, 20vw', 'loading="lazy" data-img="aboutSupport"') ?></div></div>
          <figcaption class="cap"><em><?= e($s['aboutSupport']['title'] ?? '') ?></em></figcaption>
        </figure>
        <div class="about__text">
          <p class="eyebrow" data-reveal><?= e(plain($c['about']['eyebrow'])) ?></p>
          <h2 class="display" id="about-title" data-split="words"><?= rich($c['about']['title']) ?></h2>
          <p class="lead" data-reveal><span><?= e(plain($c['about']['body'])) ?></span> <em><?= e(plain($c['about']['bodyEnd'])) ?></em></p>
          <dl class="factfile" data-reveal>
<?php foreach ((array) $c['about']['facts'] as $f): ?>
            <div><dt><?= e(plain($f['label'])) ?></dt><dd><?= e(plain($f['value'])) ?></dd></div>
<?php endforeach; ?>
<?php if ($featured): ?>
            <div><dt><?= e($featured['label']) ?></dt><dd><a <?= Tpl::ext($featured['url']) ?> data-cursor="link"><?= e($featured['handle']) ?><span class="sr-only"> (opens in a new tab)</span></a></dd></div>
<?php endif; ?>
          </dl>
        </div>
      </div>
    </section>

    <section class="craft" id="craft" data-nav-section="about" data-theme="dark" aria-labelledby="craft-title">
      <div class="craft__panel">
        <header class="folio folio--light" data-reveal><span>Nº 03</span><span>The Craft</span><span><?= e(plain($c['craft']['kicker'])) ?></span></header>
        <h2 class="craft__title" id="craft-title"><span class="craft__title-a" data-split="words"><?= e(plain($c['craft']['titleA'])) ?></span> <em class="craft__title-b" data-split="words"><?= e(plain($c['craft']['titleB'])) ?></em></h2>
        <p class="craft__intro" data-reveal><?= e(plain($c['craft']['intro'])) ?></p>
        <ol class="craft__list">
<?php foreach ((array) $c['craft']['items'] as $i => $item): $cp = $s['craft'][$i] ?? null; ?>
          <li class="craft__item" data-reveal<?= $cp ? ' data-preview="' . e($cp['src']) . '"' : '' ?>>
            <span class="craft__num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
            <h3 class="craft__name"><?= e(plain($item['title'])) ?></h3>
            <p class="craft__desc"><?= e(plain($item['desc'])) ?></p>
          </li>
<?php endforeach; ?>
        </ol>
        <div class="craft__preview" aria-hidden="true"><?php if ($s['craft'][0] ?? null): ?><img src="<?= e($s['craft'][0]['src']) ?>" alt="" width="<?= $s['craft'][0]['w'] ?>" height="<?= $s['craft'][0]['h'] ?>" loading="lazy" decoding="async" draggable="false"><?php endif; ?></div>
      </div>
    </section>

    <section class="gallery section" id="gallery" data-nav-section="gallery" aria-labelledby="gallery-title" tabindex="-1">
      <header class="folio" data-reveal><span>Nº 04</span><span>Gallery</span><span>Portraits &amp; memories</span></header>
      <div class="gallery__head">
        <h2 class="display" id="gallery-title" data-split="words"><?= rich($c['gallery']['title']) ?></h2>
        <div class="gallery__aside" data-reveal>
          <p><?= e(plain($c['gallery']['intro'])) ?></p>
          <div class="filters" role="toolbar" aria-label="Filter photographs" id="gallery-filters"></div>
        </div>
      </div>
      <div class="masonry" id="masonry"></div>
      <noscript><div class="masonry masonry--static"><?php foreach ($site['photos'] as $p): ?><img src="<?= e($p['src']) ?>" alt="<?= e($p['alt']) ?>" width="<?= $p['w'] ?>" height="<?= $p['h'] ?>"><?php endforeach; ?></div></noscript>
    </section>

    <section class="story" id="story" data-nav-section="gallery" data-theme="dark" aria-label="A visual story">
      <div class="story__sticky">
        <figure class="story__media"><?= $img($s['story'], '100vw', 'loading="lazy" data-img="story"') ?></figure>
        <div class="story__shade" aria-hidden="true"></div>
        <blockquote class="story__quote"><p><span class="story__line"><span><?= e(plain($c['story']['lineA'])) ?></span></span> <span class="story__line"><em><?= e(plain($c['story']['lineB'])) ?></em></span></p></blockquote>
        <p class="story__caption label">Frame — <?= e(plain($c['story']['caption'])) ?></p>
      </div>
    </section>

    <?php Tpl::partial('collabs', ['site' => $site, 'variant' => 'ethereal', 'attrs' => 'data-nav-section="collabs"']); ?>

    <section class="social section" id="social" data-nav-section="social" aria-labelledby="social-title" tabindex="-1">
      <header class="folio" data-reveal><span>Nº 06</span><span>Elsewhere</span><span>Follow along</span></header>
      <div class="social__head">
        <h2 class="display" id="social-title" data-split="words"><?= rich($c['social']['title']) ?></h2>
        <p class="social__intro" data-reveal><?= e(plain($c['social']['intro'])) ?></p>
      </div>
      <div class="social__grid" id="social-grid"></div>
      <div class="connect" id="connect" data-reveal></div>
      <noscript><ul class="social__fallback"><?php foreach ($site['socials'] as $x): ?><li><a <?= Tpl::ext($x['url']) ?>><?= e($x['label'] . ' — ' . $x['handle']) ?></a></li><?php endforeach; ?></ul></noscript>
    </section>

<?php if (!empty($site['notes']['enabled'])): ?>
    <section class="note-section" id="note" aria-labelledby="note-title">
      <div class="note-card" data-reveal>
        <p class="eyebrow">Nº 07 — Letters</p>
        <h2 class="display" id="note-title"><?= rich($c['note']['title']) ?></h2>
        <p class="lead"><?= e(plain($c['note']['intro'])) ?></p>
        <?php Tpl::partial('note', ['site' => $site, 'variant' => 'ethereal']); ?>
      </div>
    </section>
<?php endif; ?>
  </main>

  <footer class="footer" id="footer" data-nav-section="social" data-theme="dark">
    <div class="footer__inner">
      <p class="footer__kicker label" data-reveal><?= e(plain($c['footer']['kicker'])) ?></p>
      <h2 class="footer__thanks" data-split="words"><?= rich($c['footer']['thanks']) ?></h2>
      <div class="footer__brand" data-reveal>
        <svg class="footer__mono" aria-hidden="true"><use href="#i-mono"/></svg>
        <p class="footer__name"><span><?= e($first) ?></span> <span><?= e($last) ?></span></p>
        <p class="footer__tagline"><?= e(plain($id['tagline'])) ?></p>
        <?= Tpl::like($site, 'site', 'Love this page', 'yd-like--big et-love-big', 'Love this page') ?>
      </div>
      <ul class="footer__social" data-social-list data-reveal></ul>
      <div class="footer__bottom">
        <p>© <span data-year><?= date('Y') ?></span> <?= e(plain($id['displayName'])) ?>. All rights reserved.</p>
        <a class="footer__top" href="#home" data-cursor="link"><span>Back to top</span><svg aria-hidden="true"><use href="#i-arrow-up"/></svg></a>
      </div>
    </div>
  </footer>

  <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-labelledby="lightbox-title" hidden>
    <div class="lightbox__backdrop" data-close></div>
    <div class="lightbox__top">
      <p class="lightbox__count label"><span id="lightbox-index">01</span><i></i><span id="lightbox-total">07</span></p>
      <button class="lightbox__close" type="button" data-close aria-label="Close viewer"><svg aria-hidden="true"><use href="#i-close"/></svg></button>
    </div>
    <div class="lightbox__stage" id="lightbox-stage">
      <button class="lightbox__nav lightbox__nav--prev" type="button" aria-label="Previous photograph"><svg aria-hidden="true"><use href="#i-prev"/></svg></button>
      <figure class="lightbox__figure"><img class="lightbox__img" id="lightbox-img" src="<?= e($site['photos'][0]['src'] ?? '') ?>" alt="" width="960" height="1280" loading="lazy" decoding="async" draggable="false"></figure>
      <button class="lightbox__nav lightbox__nav--next" type="button" aria-label="Next photograph"><svg aria-hidden="true"><use href="#i-arrow"/></svg></button>
    </div>
    <div class="lightbox__bottom">
      <div class="lightbox__caption" aria-live="polite"><h2 class="lightbox__title" id="lightbox-title">Photograph</h2><p class="lightbox__meta label" id="lightbox-meta"></p></div>
      <?= Tpl::like($site, 'p:', 'Like this photograph', 'lightbox__like') ?>
      <div class="lightbox__thumbs" id="lightbox-thumbs" role="group" aria-label="All photographs"></div>
    </div>
  </div>

  <button class="to-top" type="button" id="to-top" aria-label="Back to top" data-cursor="link">
    <svg class="to-top__ring" viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="22" pathLength="100"/></svg>
    <svg class="to-top__icon" aria-hidden="true"><use href="#i-arrow-up"/></svg>
  </button>
  <div class="toast" id="toast" role="status" aria-live="polite"></div>
<?php Tpl::partial('end', ['site' => $site]); ?>
</body>
</html>
