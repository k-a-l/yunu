<?php
/** /sitemap.xml — one page, with the last time the content changed. */
define('YD', true);
require __DIR__ . '/app/bootstrap.php';

$site = Store::snapshot();
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc><?= e(site_url()) ?></loc>
    <lastmod><?= gmdate('Y-m-d', (int) ($site['updated'] ?? time())) ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>1.0</priority>
  </url>
</urlset>
