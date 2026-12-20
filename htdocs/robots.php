<?php
/** /robots.txt — generated so the dashboard can switch AI-crawler blocking on and off. */
define('YD', true);
require __DIR__ . '/app/bootstrap.php';

$site = Store::snapshot();
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$lines = ['# ' . plain($site['identity']['displayName'] ?? 'Portfolio'), ''];
$lines[] = 'User-agent: *';
if (empty($site['seo']['indexable'])) {
    $lines[] = 'Disallow: /';
} else {
    $lines[] = 'Allow: /';
    foreach (['/super-admin/', '/api/', '/app/', '/storage/', '/go.php'] as $path) {
        $lines[] = 'Disallow: ' . $path;
    }
}

if (!empty($site['crawlers']['blockAi'])) {
    $lines[] = '';
    $lines[] = '# AI training and scraping crawlers — her photos are not training data.';
    foreach ([
        'GPTBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-Web', 'anthropic-ai', 'CCBot', 'Google-Extended', 'GoogleOther',
        'Applebot-Extended', 'PerplexityBot', 'Perplexity-User', 'Bytespider', 'meta-externalagent', 'FacebookBot', 'Amazonbot',
        'cohere-ai', 'cohere-training-data-crawler', 'Diffbot', 'ImagesiftBot', 'Omgilibot', 'Timpibot', 'YouBot', 'AI2Bot',
        'Ai2Bot-Dolma', 'DuckAssistBot', 'MistralAI-User', 'PetalBot', 'Scrapy', 'img2dataset', 'Kangaroo Bot', 'Panscient',
    ] as $bot) {
        $lines[] = 'User-agent: ' . $bot;
    }
    $lines[] = 'Disallow: /';
}

$extra = trim((string) ($site['crawlers']['extra'] ?? ''));
if ($extra !== '') {
    $lines[] = '';
    $lines[] = '# Custom rules';
    foreach (preg_split('/\R/', $extra) as $line) {
        if (preg_match('/^(User-agent|Allow|Disallow|Crawl-delay)\s*:/i', trim($line))) {
            $lines[] = trim($line);
        }
    }
}

$lines[] = '';
$lines[] = 'Sitemap: ' . site_url('sitemap.xml');
echo implode("\n", $lines), "\n";
