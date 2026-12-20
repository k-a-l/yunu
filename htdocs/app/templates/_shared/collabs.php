<?php
/**
 * The Collaborations section, shared by every theme: company cards in each company's own
 * gradient, then the promoted products ("Featured picks"). Tapping opens the details view
 * (assets/js/collabs.js) with a shareable #collab/<company>[/<product>] link.
 * Expects $site and $variant (the theme), styled by assets/css/collabs.css + theme tokens.
 * Optional: $lead (the theme's own small heading in place of the kicker, trusted markup where
 * {kicker} becomes the kicker text) and $attrs (extra attributes for the section).
 */
defined('YD') || exit;
if (!Collabs::has($site)) {
    return;
}
$cfg = Collabs::settings($site);
$brands = Collabs::live($site);
$variant = (string) ($variant ?? '');
$lead = (string) ($lead ?? '');
$attrs = (string) ($attrs ?? '');
$vars = static fn (array $c): string => $c ? '--g1:' . $c['from'] . ';--g2:' . $c['to'] . ';--ga:' . $c['angle'] . 'deg;--gi:' . $c['text'] : '';
$img = static function (?array $i, string $sizes, string $class = '', string $alt = ''): string {
    if (!$i) {
        return '';
    }
    $webp = $i['webp'] !== '' ? '<source type="image/webp" srcset="' . e($i['webp']) . '" sizes="' . e($sizes) . '">' : '';
    return '<picture class="' . e($class) . ($i['alpha'] ? ' is-clear' : '') . '">' . $webp . '<img src="' . e($i['src']) . '" srcset="' . e($i['srcset']) . '" sizes="' . e($sizes)
        . '" width="' . (int) $i['w'] . '" height="' . (int) $i['h'] . '" alt="' . e($alt) . '" loading="lazy" decoding="async" draggable="false"></picture>';
};
$featured = [];
foreach ($brands as $b) {
    foreach ($b['products'] as $p) {
        if ($p['promoted']) {
            $featured[] = [$b, $p];
        }
    }
}
?>
<section class="yd-collabs<?= $variant !== '' ? ' yd-collabs--' . e($variant) : '' ?>" id="collabs" aria-labelledby="collabs-title"<?= $attrs !== '' ? ' ' . $attrs : '' ?>>
<?= $lead !== '' ? str_replace('{kicker}', e(plain(($cfg['kicker'] ?? '') !== '' ? $cfg['kicker'] : 'Collaborations')), $lead) . "\n" : '' ?>
  <header class="yd-collabs__head" data-reveal>
<?php if ($lead === '' && ($cfg['kicker'] ?? '') !== ''): ?>
    <p class="yd-collabs__kicker"><?= Tpl::icon('sparkle') ?> <?= e(plain($cfg['kicker'])) ?></p>
<?php endif; ?>
    <h2 class="yd-collabs__title" id="collabs-title"><?= rich($cfg['title'] ?? 'Collaborations') ?></h2>
<?php if (($cfg['intro'] ?? '') !== ''): ?>
    <p class="yd-collabs__intro"><?= e(plain($cfg['intro'])) ?></p>
<?php endif; ?>
  </header>

  <ul class="yd-brands" data-reveal-group>
<?php foreach ($brands as $b): $count = count($b['products']); ?>
    <li data-reveal>
      <a class="yd-brand<?= $b['cover'] ? ' has-cover' : '' ?>" href="#collab/<?= e($b['slug']) ?>" data-yd-collab="<?= e($b['slug']) ?>" style="<?= e($vars($b['colors'])) ?>">
        <?= $img($b['cover'], '(max-width: 700px) 92vw, 400px', 'yd-brand__cover') ?>
        <span class="yd-brand__top">
          <span class="yd-brand__logo"><?= $b['logo'] ? $img($b['logo'], '64px', '', '') : e(mb_strtoupper(mb_substr($b['name'], 0, 1))) ?></span>
<?php if ($b['labelText'] !== ''): ?>
          <span class="yd-brand__label"><?= e($b['labelText']) ?></span>
<?php endif; ?>
        </span>
        <span class="yd-brand__name"><?= e($b['name']) ?></span>
<?php if ($b['tagline'] !== ''): ?>
        <span class="yd-brand__tagline"><?= e($b['tagline']) ?></span>
<?php endif; ?>
        <span class="yd-brand__foot">
          <span class="yd-brand__thumbs" aria-hidden="true">
<?php foreach (array_slice(array_filter($b['products'], static fn ($p) => $p['images'] !== []), 0, 3) as $p): ?>
            <?= $img($p['images'][0], '48px', 'yd-brand__thumb') ?>
<?php endforeach; ?>
          </span>
          <span class="yd-brand__more"><?= $count > 0 ? $count . ' product' . ($count === 1 ? '' : 's') : 'See more' ?> <?= Tpl::icon('arrow') ?></span>
        </span>
<?php if ($b['code'] !== ''): ?>
        <span class="yd-brand__code"><?= Tpl::icon('sparkle') ?> Code <b><?= e($b['code']) ?></b><?= $b['codeNote'] !== '' ? ' · ' . e($b['codeNote']) : '' ?></span>
<?php endif; ?>
      </a>
    </li>
<?php endforeach; ?>
  </ul>

<?php if ($featured): ?>
  <div class="yd-picks">
    <h3 class="yd-picks__title" data-reveal><?= Tpl::icon('heart') ?> Featured picks</h3>
    <ul class="yd-picks__row">
<?php foreach ($featured as [$b, $p]): $main = $p['images'][0] ?? null; ?>
      <li>
        <a class="yd-pick" href="#collab/<?= e($b['slug']) ?>/<?= e($p['slug']) ?>" data-yd-collab="<?= e($b['slug']) ?>/<?= e($p['slug']) ?>" style="<?= e($vars($p['colors'] ?: $b['colors'])) ?>">
          <span class="yd-pick__media"><?= $main ? $img($main, '(max-width: 700px) 60vw, 260px', 'yd-pick__img', $p['name']) : '<span class="yd-pick__ph">' . e(mb_strtoupper(mb_substr($p['name'], 0, 1))) . '</span>' ?></span>
          <span class="yd-pick__brand"><?= e($b['name']) ?></span>
          <span class="yd-pick__name"><?= e($p['name']) ?></span>
<?php if ($p['price'] !== '' || $p['sale'] !== ''): ?>
          <span class="yd-pick__price"><?php if ($p['sale'] !== ''): ?><b><?= e($p['sale']) ?></b> <s><?= e($p['price']) ?></s><?php else: ?><b><?= e($p['price']) ?></b><?php endif; ?></span>
<?php endif; ?>
        </a>
      </li>
<?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if (($cfg['disclosure'] ?? '') !== ''): ?>
  <p class="yd-collabs__note"><?= e(plain($cfg['disclosure'])) ?></p>
<?php endif; ?>
</section>
