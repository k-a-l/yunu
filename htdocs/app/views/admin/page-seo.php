<?php
defined('YD') || exit;
$seo = (array) ($settings['seo'] ?? []);
$cr = (array) ($settings['crawlers'] ?? []);
$st = (array) ($settings['securitytxt'] ?? []);
$og = ['assets/images/og-image.jpg' => 'Default share card (monogram)'];
foreach (Photos::all() as $p) {
    $v = json_decode((string) $p['variants'], true);
    $jpg = (array) ($v['jpg'] ?? []);
    ksort($jpg, SORT_NUMERIC);
    if ($jpg) {
        $og[(string) end($jpg)] = 'Photo: ' . $p['title'];
    }
}
?>
<form method="post" class="stack">
  <?= Auth::csrfField() ?>
  <input type="hidden" name="action" value="seo.save">
  <div class="grid2 grid2--wide">
    <section class="card stack">
      <h2>Search & sharing</h2>
      <?= F::text('title', 'Page title', $seo['title'] ?? '', ['maxlength' => 90]) ?>
      <?= F::area('description', 'Description', $seo['description'] ?? '', ['rows' => 3, 'maxlength' => 300, 'help' => 'Shown under the title in Google and in link previews.']) ?>
      <?= F::text('keywords', 'Keywords', $seo['keywords'] ?? '') ?>
      <?= F::text('ogTitle', 'Title when shared (WhatsApp, Facebook…)', $seo['ogTitle'] ?? '') ?>
      <?= F::select('ogImage', 'Picture when shared', $og, $seo['ogImage'] ?? '') ?>
      <?= F::toggle('indexable', 'Let search engines show the site', !empty($seo['indexable'])) ?>
    </section>
    <div class="stack">
      <section class="card stack">
        <h2>Crawlers & AI</h2>
        <?= F::toggle('blockAi', 'Ask AI crawlers not to collect her photos and words', !empty($cr['blockAi']), 'Adds GPTBot, ClaudeBot, CCBot, Google-Extended, Bytespider and others to robots.txt. Polite bots obey it; Cloudflare’s AI Labyrinth catches the rest.') ?>
        <?= F::area('extra', 'Extra robots.txt rules (advanced)', $cr['extra'] ?? '', ['rows' => 4, 'placeholder' => "User-agent: SomeBot\nDisallow: /"]) ?>
        <p class="row"><a class="btn btn--ghost btn--sm" href="/robots.txt" target="_blank" rel="noopener"><?= F::icon('external') ?> robots.txt</a><a class="btn btn--ghost btn--sm" href="/sitemap.xml" target="_blank" rel="noopener"><?= F::icon('external') ?> sitemap.xml</a></p>
      </section>
      <section class="card stack">
        <h2>security.txt</h2>
        <p class="muted">Tells security researchers how to reach you (RFC 9116). The expiry date renews itself.</p>
        <?= F::text('st_contact', 'Contact (email or https link)', $st['contact'] ?? '', ['placeholder' => 'Empty = this site’s note form', 'help' => 'An email that only you read is best.']) ?>
        <?= F::text('st_languages', 'Languages', $st['languages'] ?? 'en') ?>
        <?= F::text('st_policy', 'Policy link (optional)', $st['policy'] ?? '', ['placeholder' => 'https://…']) ?>
        <p class="row"><a class="btn btn--ghost btn--sm" href="/.well-known/security.txt" target="_blank" rel="noopener"><?= F::icon('external') ?> View security.txt</a></p>
      </section>
    </div>
  </div>
  <div class="savebar"><button class="btn btn--primary" type="submit"><?= F::icon('check') ?> Save</button></div>
</form>
