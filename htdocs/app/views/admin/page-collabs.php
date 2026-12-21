<?php
/**
 * Collaborations: companies, their products, the section on the site and the pop-ups (flash).
 *   ?p=collabs                         overview
 *   ?p=collabs&brand=new | <id>        a company (and its products)
 *   ?p=collabs&brand=<id>&product=new | <id>   a product
 */
defined('YD') || exit;
$maxBytes = (int) min(ini_bytes((string) ini_get('upload_max_filesize')), ini_bytes((string) ini_get('post_max_size')), 64 * 1048576);
$brandParam = (string) ($_GET['brand'] ?? '');
$productParam = (string) ($_GET['product'] ?? '');

/** Gradient CSS variables for a preview. */
$vars = static function (array $c): string {
    if ($c === []) {
        return '';
    }
    return '--g1:' . $c['from'] . ';--g2:' . $c['to'] . ';--ga:' . $c['angle'] . 'deg;--gi:' . $c['text'];
};
/** An image picker: hidden uid + preview + Upload / Remove. */
$picker = static function (string $name, string $role, ?array $img, string $label, string $help) use ($maxBytes): string {
    ob_start(); ?>
    <div class="cimg cimg--<?= e($role) ?>" data-collab-image data-role="<?= e($role) ?>" data-max-bytes="<?= $maxBytes ?>">
      <input type="hidden" name="<?= e($name) ?>" value="<?= e($img['uid'] ?? '') ?>" data-cimg-value>
      <span class="cimg__label"><?= e($label) ?></span>
      <div class="cimg__preview" data-cimg-preview><?php if ($img): ?><img src="<?= e($img['thumb']) ?>" alt=""><?php else: ?><span class="cimg__empty"><?= F::icon('image') ?></span><?php endif; ?></div>
      <div class="cimg__tools">
        <button class="btn btn--soft btn--sm" type="button" data-cimg-pick><?= F::icon('upload') ?> <?= $img ? 'Change' : 'Upload' ?></button>
        <button class="btn btn--ghost btn--sm" type="button" data-cimg-clear<?= $img ? '' : ' hidden' ?>><?= F::icon('trash') ?> Remove</button>
      </div>
      <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" hidden data-cimg-file>
      <p class="fld__help" data-cimg-state><?= $help ?></p>
    </div>
<?php return (string) ob_get_clean();
};
/** Gradient fields + live preview. */
$gradient = static function (array $c, string $name, ?array $logo, bool $optional = false, bool $own = true) use ($vars): string {
    $from = $c['from'] ?? '#e8578c';
    $to = $c['to'] ?? Collabs::shade($from);
    $angle = (int) ($c['angle'] ?? 135);
    $ink = $c['ink'] ?? 'auto';
    $preview = $c ?: Collabs::colors(['from' => $from, 'to' => $to, 'angle' => $angle]);
    ob_start(); ?>
    <fieldset class="cgrad<?= $optional && !$own ? ' is-off' : '' ?>" data-collab-gradient>
      <legend>Colours</legend>
<?php if ($optional): ?>
      <?= F::toggle('own_colors', 'Its own colours', $own, 'Off = it uses the company’s colours.') ?>
<?php endif; ?>
      <div class="cgrad__preview" data-cgrad-preview style="<?= e($vars($preview)) ?>">
        <span class="cgrad__logo"><?php if ($logo): ?><img src="<?= e($logo['thumb']) ?>" alt=""><?php else: ?><?= e(mb_substr($name !== '' ? $name : 'A', 0, 1)) ?><?php endif; ?></span>
        <b data-cgrad-name><?= e($name !== '' ? $name : 'Company name') ?></b>
      </div>
      <div class="cgrad__row">
        <label class="clr"><input type="color" name="color_from" value="<?= e($from) ?>"><span>From</span></label>
        <label class="clr"><input type="color" name="color_to" value="<?= e($to) ?>"><span>To</span></label>
        <div class="fld fld--range"><label for="f-color-angle">Direction</label> <output for="f-color-angle"><?= $angle ?>°</output><input id="f-color-angle" type="range" name="color_angle" value="<?= $angle ?>" min="0" max="360" step="5" data-unit="°"></div>
      </div>
      <?= F::select('color_ink', 'Text on it', ['auto' => 'Automatic (best contrast)', 'light' => 'White', 'dark' => 'Dark'], $ink) ?>
      <div class="presets" data-cgrad-presets>
        <span class="presets__k">Quick picks</span>
<?php foreach ([['#f6d365', '#fda085'], ['#a18cd1', '#fbc2eb'], ['#84fab0', '#8fd3f4'], ['#ff9a9e', '#fecfef'], ['#30cfd0', '#330867'], ['#0f2027', '#2c5364'], ['#f093fb', '#f5576c'], ['#c79081', '#dfa579']] as [$a, $b]): ?>
        <button class="cgrad__swatch" type="button" data-from="<?= $a ?>" data-to="<?= $b ?>" style="background:linear-gradient(135deg,<?= $a ?>,<?= $b ?>)" aria-label="Use <?= $a ?> to <?= $b ?>"></button>
<?php endforeach; ?>
      </div>
    </fieldset>
<?php return (string) ob_get_clean();
};

if ($brandParam === ''):
    /* ------------------------------------------------------------ overview */
    $cfg = Collabs::settings(['collabs' => (array) ($settings['collabs'] ?? [])]);
    $brands = Collabs::brands();
    $stats = [];
    foreach (Db::all('SELECT brand_id, COUNT(*) AS n, COALESCE(SUM(clicks), 0) AS c, SUM(CASE WHEN promoted = 1 AND visible = 1 THEN 1 ELSE 0 END) AS pr FROM {products} GROUP BY brand_id') as $r) {
        $stats[(int) $r['brand_id']] = $r;
    }
    $logos = [];
    foreach (Db::all("SELECT owner_id, data FROM {collab_images} WHERE owner = 'brand' AND role = 'logo'") as $r) {
        $logos[(int) $r['owner_id']] = Collabs::present($r['data']);
    }
    $now = time();
    $promotedCount = 0;
    $promotedBrands = 0;
    $promotedProducts = 0;
    foreach ($brands as $b) {
        if ((int) $b['visible'] === 1) {
            $promotedBrands += (int) $b['promoted'] === 1 ? 1 : 0;
            $promotedProducts += (int) ($stats[(int) $b['id']]['pr'] ?? 0);
        }
    }
    $promotedCount = $promotedBrands + $promotedProducts;
    $designInfo = [
        'stories' => ['Stories', 'Full-screen cards one after another, like Instagram stories.', 'flash-stories'],
        'popup'   => ['Pop-up card', 'One card in the middle of the page, over the dimmed site.', 'flash-popup'],
        'tile'    => ['Corner tile', 'A small partnership card in a corner while visitors browse.', 'flash-tile'],
    ];
    $howOften = ['every' => 'Every time a page opens', 'session' => 'Once per visit', 'day' => 'Once a day', 'week' => 'Once a week'];
    $tileOften = ['every' => 'On every page, even after closing', 'session' => 'Until closed (for this visit)', 'day' => 'Until closed, then not for a day', 'week' => 'Until closed, then not for a week'];
    $shows = ['all' => 'Companies and products', 'brands' => 'Partnerships only', 'products' => 'Products only'];
?>
<p class="lead">Companies you collaborate with and their products. Each company shows in its own colours; visitors open the details and visit or buy through your links (each click is counted).</p>

<section class="card" id="brands">
  <div class="card__head">
    <h2><?= F::icon('bag') ?> Companies <small><?= count($brands) ?></small></h2>
    <a class="btn btn--primary" href="?p=collabs&amp;brand=new"><?= F::icon('plus') ?> Add a company</a>
  </div>
<?php if (!$brands): ?>
  <div class="empty-state">
    <p class="empty__big" aria-hidden="true">🛍️</p>
    <p><b>No companies yet.</b> Add one by pasting its website link — the name, logo and colours fill in by themselves — or type the details.</p>
  </div>
<?php else: ?>
  <ul class="cbrands">
<?php foreach ($brands as $i => $b):
    $bid = (int) $b['id'];
    $c = Collabs::colors($b['colors']);
    $st = $stats[$bid] ?? ['n' => 0, 'c' => 0];
    $clicks = (int) $b['clicks'] + (int) $st['c'];
    $state = (int) $b['visible'] !== 1 ? 'hidden' : (((int) $b['starts_at'] > $now) ? 'starts ' . Collabs::dayOf((int) $b['starts_at']) : (((int) $b['ends_at'] > 0 && (int) $b['ends_at'] < $now) ? 'ended ' . Collabs::dayOf((int) $b['ends_at']) : ''));
?>
    <li class="cbrand<?= (int) $b['visible'] === 1 ? '' : ' is-off' ?>" id="brand-<?= $bid ?>">
      <a class="cbrand__card" href="?p=collabs&amp;brand=<?= $bid ?>" style="<?= e($vars($c)) ?>">
        <span class="cbrand__logo"><?php if (isset($logos[$bid])): ?><img src="<?= e($logos[$bid]['thumb']) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr((string) $b['name'], 0, 1))) ?><?php endif; ?></span>
        <span class="cbrand__text"><b><?= e($b['name']) ?></b><small><?= e(Collabs::LABELS[$b['label']] ?? '') ?><?= $b['code'] !== '' ? ' · code ' . e($b['code']) : '' ?></small></span>
        <?php if ((int) $b['promoted'] === 1): ?><span class="cbrand__star" title="Promoted"><?= F::icon('star') ?></span><?php endif; ?>
      </a>
      <div class="cbrand__meta">
        <span><?= (int) $st['n'] ?> product<?= (int) $st['n'] === 1 ? '' : 's' ?></span>
        <span><?= number_format($clicks) ?> click<?= $clicks === 1 ? '' : 's' ?></span>
        <?php if ($state !== ''): ?><em class="pill pill--muted"><?= e($state) ?></em><?php endif; ?>
      </div>
      <div class="cbrand__actions">
        <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="collab.brand.flip"><input type="hidden" name="id" value="<?= $bid ?>"><input type="hidden" name="field" value="visible">
          <button class="sw<?= (int) $b['visible'] === 1 ? ' is-on' : '' ?>" type="submit" aria-pressed="<?= (int) $b['visible'] === 1 ? 'true' : 'false' ?>" title="Show on the site"><span class="sw__ui" aria-hidden="true"></span><span class="sr-only">Show <?= e($b['name']) ?> on the site</span></button></form>
        <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="collab.brand.flip"><input type="hidden" name="id" value="<?= $bid ?>"><input type="hidden" name="field" value="promoted">
          <button class="btn btn--icon <?= (int) $b['promoted'] === 1 ? 'btn--soft' : 'btn--ghost' ?>" type="submit" aria-pressed="<?= (int) $b['promoted'] === 1 ? 'true' : 'false' ?>" title="Promote (pop-ups)"><?= F::icon('star') ?><span class="sr-only">Promote <?= e($b['name']) ?></span></button></form>
        <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="collab.brand.move"><input type="hidden" name="id" value="<?= $bid ?>"><input type="hidden" name="dir" value="up">
          <button class="btn btn--ghost btn--icon" type="submit" aria-label="Move <?= e($b['name']) ?> up"<?= $i === 0 ? ' disabled' : '' ?>><?= F::icon('up') ?></button></form>
        <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="collab.brand.move"><input type="hidden" name="id" value="<?= $bid ?>"><input type="hidden" name="dir" value="down">
          <button class="btn btn--ghost btn--icon" type="submit" aria-label="Move <?= e($b['name']) ?> down"<?= $i === count($brands) - 1 ? ' disabled' : '' ?>><?= F::icon('down') ?></button></form>
        <a class="btn btn--ghost btn--icon" href="?p=collabs&amp;brand=<?= $bid ?>" aria-label="Edit <?= e($b['name']) ?>"><?= F::icon('edit') ?></a>
      </div>
    </li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>
</section>

<div class="grid2 grid2--wide">
  <form method="post" class="card stack">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="collabs.save">
    <h2><?= F::icon('text') ?> The section on the site</h2>
    <p class="muted">Shown in every theme, with a “Collabs” link in the menu. It appears once at least one company is visible.</p>
    <?= F::toggle('enabled', 'Show the Collaborations section', $cfg['enabled']) ?>
    <?= F::select('place', 'Where on the page', Collabs::PLACES, $cfg['place'], ['help' => '“First” puts it before the home screen, so visitors see your collaborations and products straight away. The menu link moves with it.']) ?>
    <?= F::select('products', 'Products under the companies', Collabs::LISTS, $cfg['products'], ['help' => 'A row of product cards under the company cards, with arrows and a filter per company. Tapping one opens it.']) ?>
    <?= F::text('picksTitle', 'Heading over the products', $cfg['picksTitle'], ['maxlength' => 60, 'placeholder' => $cfg['products'] === 'all' ? 'Products' : 'Featured picks', 'help' => 'Leave empty for “Featured picks” (promoted only) or “Products” (all).']) ?>
    <?= F::text('kicker', 'Small heading', $cfg['kicker'] ?? '', ['maxlength' => 40]) ?>
    <?= F::text('title', 'Title', $cfg['title'] ?? '', ['maxlength' => 90, 'help' => 'Put *stars* around words to highlight them.']) ?>
    <?= F::area('intro', 'Intro', $cfg['intro'] ?? '', ['rows' => 2, 'maxlength' => 300]) ?>
    <?= F::text('disclosure', 'Note under the section', $cfg['disclosure'] ?? '', ['maxlength' => 200, 'help' => 'For example that some links are referral links. Leave empty to show nothing.']) ?>
    <div class="row"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save</button></div>
  </form>

  <div class="card stack">
    <h2><?= F::icon('star') ?> What the pop-ups show</h2>
    <p class="muted">The companies and products marked <b>promoted</b> ★ in the lists above and below: right now <b><?= $promotedBrands ?></b> <?= $promotedBrands === 1 ? 'company' : 'companies' ?> (shown as <b>partnership cards</b>) and <b><?= $promotedProducts ?></b> <?= $promotedProducts === 1 ? 'product' : 'products' ?>.</p>
<?php if ($promotedCount === 0): ?>
    <p class="note">Nothing is promoted, so a pop-up that is switched on shows all your companies and products (up to “At most”). Tap ☆ next to a company or a product to choose what it shows.</p>
<?php endif; ?>
    <ul class="hint-list">
      <li>A <b>partnership card</b> shows the company’s label (for example “Paid partnership with …”), its logo, promo code and a Visit button.</li>
      <li>A <b>product</b> shows its photo, price, sale price and a Buy button.</li>
      <li>Each design below can be on or off, and can move on by itself (with Skip) or stay until the visitor closes it with ×.</li>
    </ul>
  </div>
</div>

<form method="post" class="card stack" id="flash">
  <?= Auth::csrfField() ?>
  <input type="hidden" name="action" value="collabs.flash">
  <div class="card__head">
    <h2><?= F::icon('sparkle') ?> Pop-ups (flash)</h2>
<?php $onNow = array_filter(Collabs::DESIGNS, static fn ($d) => $cfg['flash'][$d]['enabled']); ?>
    <span class="pill <?= $onNow ? 'pill--ok' : '' ?>"><?= $onNow ? count($onNow) . ' on' : 'all off' ?></span>
  </div>
  <p class="muted">Pick one design or several. The stories and the pop-up card never open together on the same page: if both are on, the stories come first and the card waits for a later page.</p>
  <div class="fdesigns">
<?php foreach ($designInfo as $d => [$title, $about, $pic]): $x = $cfg['flash'][$d]; ?>
    <fieldset class="fdesign<?= $x['enabled'] ? '' : ' is-off' ?>" data-fdesign="<?= e($d) ?>">
      <legend class="sr-only"><?= e($title) ?></legend>
      <div class="fdesign__head">
        <span class="fpic fpic--<?= e($d) ?>" aria-hidden="true"><i></i><i></i><i></i></span>
        <div>
          <h3><?= e($title) ?></h3>
          <p class="muted"><?= e($about) ?></p>
        </div>
      </div>
      <?= F::toggle($d . '_enabled', 'Show ' . mb_strtolower($title) . ($d === 'stories' ? '' : 's') . ' to visitors', $x['enabled']) ?>
      <div class="fld">
        <span class="fld__label">How it moves</span>
        <div class="radios radios--tight">
          <div class="ropt">
            <label><input type="radio" name="<?= e($d) ?>_mode" value="timed"<?= $x['mode'] === 'timed' ? ' checked' : '' ?>> <span>Moves on by itself, with Skip</span></label>
            <small class="fsecs">every <input type="number" name="<?= e($d) ?>_seconds" value="<?= (int) $x['seconds'] ?>" min="2" max="60" step="1" inputmode="numeric" aria-label="<?= e($title) ?>: seconds for each item"> seconds<?= $d === 'tile' ? ', on repeat' : ', then closes' ?></small>
          </div>
          <label><input type="radio" name="<?= e($d) ?>_mode" value="stay"<?= $x['mode'] === 'stay' ? ' checked' : '' ?>> <span>Stays until closed</span>
            <small>No timer: visitors move on with the arrows and close it with ×.</small></label>
        </div>
      </div>
      <div class="grid2">
        <?= F::text($d . '_delay', 'Starts after (seconds)', (string) $x['delay'], ['type' => 'number', 'min' => 0, 'max' => 120, 'step' => 1, 'inputmode' => 'numeric', 'help' => '0 = as soon as the page opens.']) ?>
        <?= F::select($d . '_show', 'Shows', $shows, $x['show']) ?>
      </div>
      <?= F::select($d . '_frequency', 'How often', $d === 'tile' ? $tileOften : $howOften, $x['frequency']) ?>
<?php if ($d === 'tile'): ?>
      <?= F::select('tile_side', 'Corner', ['left' => 'Bottom left', 'right' => 'Bottom right'], $cfg['flash']['tile']['side']) ?>
<?php endif; ?>
      <a class="btn btn--ghost btn--sm" href="/?flash=<?= e($d) ?>" target="_blank" rel="noopener"><?= F::icon('eye') ?> Preview <?= e(mb_strtolower($title)) ?></a>
    </fieldset>
<?php endforeach; ?>
  </div>
  <div class="grid3">
    <?= F::text('flash_from', 'First day (optional)', $cfg['flash']['from'], ['type' => 'date']) ?>
    <?= F::text('flash_to', 'Last day (optional)', $cfg['flash']['to'], ['type' => 'date']) ?>
    <?= F::text('flash_max', 'At most (items)', (string) $cfg['flash']['max'], ['type' => 'number', 'min' => 1, 'max' => 12, 'step' => 1, 'inputmode' => 'numeric']) ?>
  </div>
  <div class="row">
    <button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save pop-ups</button>
  </div>
</form>
<?php
    return;
endif;

/* --------------------------------------------------------------- one company */
$brandId = $brandParam === 'new' ? 0 : (int) $brandParam;
$brand = $brandId > 0 ? Collabs::brand($brandId) : null;
if ($brandId > 0 && $brand === null): ?>
<section class="card empty-state"><p><b>That company isn’t here any more.</b></p><p><a class="btn btn--soft" href="?p=collabs"><?= F::icon('bag') ?> All companies</a></p></section>
<?php return; endif;

$logo = $brandId ? (Collabs::images('brand', $brandId, 'logo')[0] ?? null) : null;
$cover = $brandId ? (Collabs::images('brand', $brandId, 'cover')[0] ?? null) : null;
$bColors = Collabs::colors($brand['colors'] ?? '');

if ($productParam !== '' && $brand !== null):
    /* ------------------------------------------------------------ a product */
    $productId = $productParam === 'new' ? 0 : (int) $productParam;
    $product = $productId > 0 ? Collabs::product($productId) : null;
    if ($productId > 0 && ($product === null || (int) $product['brand_id'] !== $brandId)): ?>
<section class="card empty-state"><p><b>That product isn’t here any more.</b></p><p><a class="btn btn--soft" href="?p=collabs&amp;brand=<?= $brandId ?>"><?= F::icon('bag') ?> Back to <?= e($brand['name']) ?></a></p></section>
<?php return; endif;
    $images = $productId ? Collabs::images('product', $productId, 'image') : [];
    $pColors = Collabs::colors($product['colors'] ?? '');
    $fields = Collabs::fields($product['fields'] ?? '');
    $currencies = [];
    foreach (Collabs::CURRENCIES as $code => $sym) {
        $currencies[$code] = $code . ' (' . $sym . ')';
    }
    $price = $product !== null && $product['price'] !== null && $product['price'] !== '' ? rtrim(rtrim(number_format((float) $product['price'], 2, '.', ''), '0'), '.') : '';
    $sale = $product !== null && $product['sale_price'] !== null && $product['sale_price'] !== '' ? rtrim(rtrim(number_format((float) $product['sale_price'], 2, '.', ''), '0'), '.') : '';
?>
<p class="crumbs"><a href="?p=collabs"><?= F::icon('bag') ?> Companies</a> <span aria-hidden="true">›</span> <a href="?p=collabs&amp;brand=<?= $brandId ?>"><?= e($brand['name']) ?></a> <span aria-hidden="true">›</span> <b><?= $product ? e($product['name']) : 'New product' ?></b></p>

<section class="card cform" style="<?= e($vars($bColors)) ?>">
  <div class="cfetch" data-collab-fetch="product">
    <label for="cfetch-url"><b><?= F::icon('link2') ?> Fill in from a link</b> <small>Paste the product page — the name, price, description and photos are read for you.</small></label>
    <div class="cfetch__row">
      <input id="cfetch-url" type="url" inputmode="url" placeholder="https://shop.example.com/products/…" value="<?= e($product['link'] ?? '') ?>" data-cfetch-url>
      <button class="btn btn--soft" type="button" data-cfetch-go><?= F::icon('sparkle') ?> Read the page</button>
    </div>
    <p class="cfetch__state" data-cfetch-state aria-live="polite"></p>
  </div>

  <form method="post" class="stack" data-collab="product">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="collab.product.save">
    <input type="hidden" name="brand_id" value="<?= $brandId ?>">
    <input type="hidden" name="id" value="<?= $productId ?>">
    <div class="cform__grid">
      <div class="stack">
        <?= F::text('name', 'Product name', $product['name'] ?? '', ['required' => true, 'maxlength' => 160]) ?>
        <?= F::text('summary', 'Short line (on the card)', $product['summary'] ?? '', ['maxlength' => 300]) ?>
        <?= F::area('details', 'Full description', $product['details'] ?? '', ['rows' => 5, 'maxlength' => 4000]) ?>
        <div class="grid3">
          <?= F::text('price', 'Price', $price, ['inputmode' => 'decimal', 'placeholder' => '1250', 'maxlength' => 20]) ?>
          <?= F::text('sale_price', 'Sale price (optional)', $sale, ['inputmode' => 'decimal', 'placeholder' => '999', 'maxlength' => 20]) ?>
          <?= F::select('currency', 'Currency', $currencies, $product['currency'] ?? 'NPR') ?>
        </div>
        <?= F::text('link', 'Buy link (your referral link)', $product['link'] ?? '', ['type' => 'url', 'maxlength' => 600, 'placeholder' => 'https://…', 'help' => 'Empty = the company’s link. Visitors go through a short counter that adds a click, then land here.']) ?>
        <div class="grid2">
          <?= F::text('code', 'Promo code (optional)', $product['code'] ?? '', ['maxlength' => 60, 'placeholder' => 'YUNU10', 'help' => 'Empty = the company’s code, if it has one.']) ?>
          <?= F::text('code_note', 'What the code gives', $product['code_note'] ?? '', ['maxlength' => 120, 'placeholder' => '10% off']) ?>
        </div>
        <fieldset class="cfields" data-collab-fields>
          <legend>More details <small>(size, colour, material, delivery…)</small></legend>
          <ol class="cfields__list" data-cfields-list>
<?php foreach ($fields ?: [['label' => '', 'value' => '']] as $f): ?>
            <li class="cfields__row"><input type="text" name="field_label[]" value="<?= e($f['label']) ?>" placeholder="Label, e.g. Size" maxlength="40" aria-label="Detail name"><input type="text" name="field_value[]" value="<?= e($f['value']) ?>" placeholder="Value, e.g. S, M, L" maxlength="200" aria-label="Detail value"><button class="btn btn--ghost btn--icon" type="button" data-cfields-remove aria-label="Remove this detail"><?= F::icon('trash') ?></button></li>
<?php endforeach; ?>
          </ol>
          <button class="btn btn--soft btn--sm" type="button" data-cfields-add><?= F::icon('plus') ?> Add a detail</button>
          <template data-cfields-template><li class="cfields__row"><input type="text" name="field_label[]" value="" placeholder="Label" maxlength="40" aria-label="Detail name"><input type="text" name="field_value[]" value="" placeholder="Value" maxlength="200" aria-label="Detail value"><button class="btn btn--ghost btn--icon" type="button" data-cfields-remove aria-label="Remove this detail"><?= F::icon('trash') ?></button></li></template>
        </fieldset>
      </div>
      <div class="stack">
        <div class="cimgs" data-collab-images data-max-bytes="<?= $maxBytes ?>">
          <input type="hidden" name="images" value="<?= e(implode(',', array_column($images, 'uid'))) ?>" data-cimgs-value>
          <span class="cimg__label">Photos <small>(the first one is the main photo)</small></span>
          <ol class="cimgs__list" data-cimgs-list>
<?php foreach ($images as $img): ?>
            <li class="cimgs__item" data-uid="<?= e($img['uid']) ?>"><img src="<?= e($img['thumb']) ?>" alt=""><button class="cimgs__first" type="button" data-cimgs-first title="Make it the main photo" aria-label="Make it the main photo"><?= F::icon('star') ?></button><button class="cimgs__x" type="button" data-cimgs-remove title="Remove" aria-label="Remove this photo"><?= F::icon('trash') ?></button></li>
<?php endforeach; ?>
          </ol>
          <button class="btn btn--soft btn--sm" type="button" data-cimgs-pick><?= F::icon('upload') ?> Add photos</button>
          <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden data-cimgs-file>
          <p class="fld__help" data-cimgs-state>Up to 12. PNGs with a transparent background float on the company colours.</p>
        </div>
        <?= $gradient($pColors ?: $bColors, (string) ($product['name'] ?? $brand['name']), $logo, true, $pColors !== []) ?>
        <?= F::toggle('promoted', 'Promote it ★', !empty($product['promoted']), 'Shows in the pop-ups (flash) and the featured row.') ?>
        <?= F::toggle('visible', 'Show on the site', $product === null || !empty($product['visible'])) ?>
        <details class="cadv">
          <summary>Web address</summary>
          <?= F::text('slug', 'Short name in links', $product['slug'] ?? '', ['maxlength' => 70, 'placeholder' => 'made from the name', 'help' => 'Used in the shareable link: …/#collab/' . e($brand['slug']) . '/<b>this</b>']) ?>
        </details>
      </div>
    </div>
    <div class="savebar">
      <button class="btn btn--primary" type="submit"><?= F::icon('check') ?> <?= $product ? 'Save product' : 'Add product' ?></button>
      <a class="btn btn--ghost" href="?p=collabs&amp;brand=<?= $brandId ?>#products">Cancel</a>
    </div>
  </form>
</section>
<?php if ($product): ?>
<form method="post" class="card card--row" data-confirm="Remove “<?= e($product['name']) ?>” and its photos? This can’t be undone.">
  <?= Auth::csrfField() ?>
  <input type="hidden" name="action" value="collab.product.delete">
  <input type="hidden" name="id" value="<?= $productId ?>">
  <p><b>Remove this product</b><br><span class="muted"><?= number_format((int) $product['clicks']) ?> clicks so far.</span></p>
  <button class="btn btn--danger" type="submit"><?= F::icon('trash') ?> Remove product</button>
</form>
<?php endif; ?>
<?php
    return;
endif;

/* --------------------------------------------------------- company editor */
$products = $brandId ? Collabs::products($brandId) : [];
$thumbs = [];
foreach ($products as $p) {
    $thumbs[(int) $p['id']] = Collabs::images('product', (int) $p['id'], 'image')[0] ?? null;
}
$totalClicks = (int) ($brand['clicks'] ?? 0) + array_sum(array_map(static fn ($p) => (int) $p['clicks'], $products));
?>
<p class="crumbs"><a href="?p=collabs"><?= F::icon('bag') ?> Companies</a> <span aria-hidden="true">›</span> <b><?= $brand ? e($brand['name']) : 'New company' ?></b></p>

<section class="card cform">
  <div class="cfetch" data-collab-fetch="brand">
    <label for="cfetch-url"><b><?= F::icon('link2') ?> Fill in from a link</b> <small>Paste the company’s website — its name, description, logo, a cover image and colours are read for you.</small></label>
    <div class="cfetch__row">
      <input id="cfetch-url" type="url" inputmode="url" placeholder="https://brand.example.com" value="<?= e($brand['website'] ?? '') ?>" data-cfetch-url>
      <button class="btn btn--soft" type="button" data-cfetch-go><?= F::icon('sparkle') ?> Read the page</button>
    </div>
    <p class="cfetch__state" data-cfetch-state aria-live="polite"></p>
  </div>

  <form method="post" class="stack" data-collab="brand">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="collab.brand.save">
    <input type="hidden" name="id" value="<?= $brandId ?>">
    <div class="cform__grid">
      <div class="stack">
        <?= F::text('name', 'Company name', $brand['name'] ?? '', ['required' => true, 'maxlength' => 120]) ?>
        <?= F::text('tagline', 'Short line', $brand['tagline'] ?? '', ['maxlength' => 190, 'placeholder' => 'Handmade skincare from Kathmandu']) ?>
        <?= F::area('about', 'About the company / the collaboration', $brand['about'] ?? '', ['rows' => 4, 'maxlength' => 2000]) ?>
        <div class="grid2">
          <?= F::text('website', 'Website', $brand['website'] ?? '', ['type' => 'url', 'maxlength' => 600, 'placeholder' => 'https://…']) ?>
          <?= F::text('link', 'Referral link (optional)', $brand['link'] ?? '', ['type' => 'url', 'maxlength' => 600, 'placeholder' => 'https://…?ref=yuneesha', 'help' => 'The link the company gave you. Empty = the website.']) ?>
        </div>
        <div class="grid2">
          <?= F::select('label', 'Label for visitors', Collabs::LABELS, $brand['label'] ?? 'collab', ['help' => 'Shown on the company’s card and details.']) ?>
          <div class="grid2">
            <?= F::text('code', 'Promo code', $brand['code'] ?? '', ['maxlength' => 60, 'placeholder' => 'YUNU10']) ?>
            <?= F::text('code_note', 'It gives', $brand['code_note'] ?? '', ['maxlength' => 120, 'placeholder' => '10% off']) ?>
          </div>
        </div>
        <div class="grid2">
          <?= F::text('starts', 'Show from (optional)', Collabs::dayOf((int) ($brand['starts_at'] ?? 0)), ['type' => 'date']) ?>
          <?= F::text('ends', 'Show until (optional)', Collabs::dayOf((int) ($brand['ends_at'] ?? 0)), ['type' => 'date', 'help' => 'For campaigns: the company appears and disappears by itself.']) ?>
        </div>
        <div class="grid2">
          <?= F::toggle('visible', 'Show on the site', $brand === null || !empty($brand['visible'])) ?>
          <?= F::toggle('promoted', 'Promote it ★', !empty($brand['promoted']), 'Its partnership tile joins the pop-ups (flash).') ?>
        </div>
      </div>
      <div class="stack">
        <?= $gradient($bColors, (string) ($brand['name'] ?? ''), $logo) ?>
        <div class="grid2">
          <?= $picker('logo', 'logo', $logo, 'Logo', 'A square logo works best; transparent PNGs are kept clear.') ?>
          <?= $picker('cover', 'cover', $cover, 'Cover image', 'Shown behind the company’s card and details.') ?>
        </div>
        <details class="cadv">
          <summary>Web address</summary>
          <?= F::text('slug', 'Short name in links', $brand['slug'] ?? '', ['maxlength' => 70, 'placeholder' => 'made from the name', 'help' => 'Shareable link: …/#collab/<b>this</b>']) ?>
        </details>
      </div>
    </div>
    <div class="savebar">
      <button class="btn btn--primary" type="submit"><?= F::icon('check') ?> <?= $brand ? 'Save company' : 'Add company' ?></button>
<?php if ($brand): ?>
      <a class="btn btn--ghost" href="/#collab/<?= e($brand['slug']) ?>" target="_blank" rel="noopener"><?= F::icon('eye') ?> See it on the site</a>
<?php endif; ?>
    </div>
  </form>
</section>

<?php if ($brand): ?>
<section class="card" id="products">
  <div class="card__head">
    <h2><?= F::icon('bag') ?> Products <small><?= count($products) ?></small></h2>
    <a class="btn btn--primary" href="?p=collabs&amp;brand=<?= $brandId ?>&amp;product=new"><?= F::icon('plus') ?> Add a product</a>
  </div>
<?php if (!$products): ?>
  <p class="muted">No products yet. Add one by pasting its product page — or leave this company without products (its card still shows).</p>
<?php else: ?>
  <ul class="cprods">
<?php foreach ($products as $i => $p): $pid = (int) $p['id']; $priceText = Collabs::money($p['sale_price'] !== null && $p['sale_price'] !== '' ? (float) $p['sale_price'] : ($p['price'] !== null && $p['price'] !== '' ? (float) $p['price'] : null), Collabs::currency($p['currency'])); ?>
    <li class="cprod<?= (int) $p['visible'] === 1 ? '' : ' is-off' ?>" id="product-<?= $pid ?>">
      <a class="cprod__main" href="?p=collabs&amp;brand=<?= $brandId ?>&amp;product=<?= $pid ?>">
        <span class="cprod__thumb"><?php if ($thumbs[$pid]): ?><img src="<?= e($thumbs[$pid]['thumb']) ?>" alt=""><?php else: ?><?= F::icon('image') ?><?php endif; ?></span>
        <span class="cprod__text"><b><?= e($p['name']) ?></b><small><?= $priceText !== '' ? e($priceText) . ' · ' : '' ?><?= number_format((int) $p['clicks']) ?> click<?= (int) $p['clicks'] === 1 ? '' : 's' ?><?= (int) $p['visible'] === 1 ? '' : ' · hidden' ?></small></span>
        <?php if ((int) $p['promoted'] === 1): ?><span class="cbrand__star" title="Promoted"><?= F::icon('star') ?></span><?php endif; ?>
      </a>
      <div class="cbrand__actions">
        <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="collab.product.flip"><input type="hidden" name="id" value="<?= $pid ?>"><input type="hidden" name="field" value="visible">
          <button class="sw<?= (int) $p['visible'] === 1 ? ' is-on' : '' ?>" type="submit" aria-pressed="<?= (int) $p['visible'] === 1 ? 'true' : 'false' ?>" title="Show on the site"><span class="sw__ui" aria-hidden="true"></span><span class="sr-only">Show <?= e($p['name']) ?> on the site</span></button></form>
        <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="collab.product.flip"><input type="hidden" name="id" value="<?= $pid ?>"><input type="hidden" name="field" value="promoted">
          <button class="btn btn--icon <?= (int) $p['promoted'] === 1 ? 'btn--soft' : 'btn--ghost' ?>" type="submit" aria-pressed="<?= (int) $p['promoted'] === 1 ? 'true' : 'false' ?>" title="Promote (pop-ups)"><?= F::icon('star') ?><span class="sr-only">Promote <?= e($p['name']) ?></span></button></form>
        <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="collab.product.move"><input type="hidden" name="id" value="<?= $pid ?>"><input type="hidden" name="dir" value="up">
          <button class="btn btn--ghost btn--icon" type="submit" aria-label="Move <?= e($p['name']) ?> up"<?= $i === 0 ? ' disabled' : '' ?>><?= F::icon('up') ?></button></form>
        <form method="post"><?= Auth::csrfField() ?><input type="hidden" name="action" value="collab.product.move"><input type="hidden" name="id" value="<?= $pid ?>"><input type="hidden" name="dir" value="down">
          <button class="btn btn--ghost btn--icon" type="submit" aria-label="Move <?= e($p['name']) ?> down"<?= $i === count($products) - 1 ? ' disabled' : '' ?>><?= F::icon('down') ?></button></form>
        <a class="btn btn--ghost btn--icon" href="?p=collabs&amp;brand=<?= $brandId ?>&amp;product=<?= $pid ?>" aria-label="Edit <?= e($p['name']) ?>"><?= F::icon('edit') ?></a>
      </div>
    </li>
<?php endforeach; ?>
  </ul>
<?php endif; ?>
</section>

<div class="grid2">
  <form method="post" class="card card--row" data-confirm="Start the click counts of “<?= e($brand['name']) ?>” and its products from zero?">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="collab.clicks.reset">
    <input type="hidden" name="id" value="<?= $brandId ?>">
    <p><b><?= number_format($totalClicks) ?> clicks</b> to <?= e($brand['name']) ?> so far<br><span class="muted">Visits through Visit and Buy, counted once per visitor and hour.</span></p>
    <button class="btn btn--ghost" type="submit"><?= F::icon('refresh') ?> Start from zero</button>
  </form>
  <form method="post" class="card card--row" data-confirm="Remove “<?= e($brand['name']) ?>”, its <?= count($products) ?> product(s) and all their images? This can’t be undone.">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="collab.brand.delete">
    <input type="hidden" name="id" value="<?= $brandId ?>">
    <p><b>Remove this company</b><br><span class="muted">Its products and images go too.</span></p>
    <button class="btn btn--danger" type="submit"><?= F::icon('trash') ?> Remove</button>
  </form>
</div>
<?php endif; ?>
