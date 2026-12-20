<?php
/**
 * Reads a page or an image from a link pasted in the dashboard ("Add from a link"): the
 * product or company name, description, price, images, logo and brand colour.
 *
 * The server fetches a URL someone typed, so it is careful:
 * - only http/https on ports 80/443, no user:password@ in links;
 * - the host must resolve to public internet addresses only (no localhost, private or
 *   reserved ranges), and cURL is pinned to the checked address (no DNS rebinding);
 * - redirects are followed by hand (at most 4), each hop checked the same way;
 * - size and time limits, HTML only for pages and real images only for pictures.
 */
defined('YD') || exit;

final class Fetcher
{
    private const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36';
    private const PAGE_BYTES = 3 * 1048576;
    private const IMAGE_BYTES = 12 * 1048576;

    /** @return array{url:string,type:string,body:string} */
    public static function get(string $url, int $maxBytes, string $want): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('This server can’t read links (cURL is missing) — please fill the details in by hand.');
        }
        for ($hop = 0; $hop <= 4; $hop++) {
            [$host, $port, $ip] = self::target($url);
            $body = '';
            $tooBig = false;
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT => 14,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_RESOLVE => [$host . ':' . $port . ':' . $ip],
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_USERAGENT => self::UA,
                CURLOPT_ENCODING => '',
                CURLOPT_HTTPHEADER => [
                    'Accept: ' . ($want === 'image' ? 'image/webp,image/png,image/jpeg,image/gif;q=0.9,image/*;q=0.5' : 'text/html,application/xhtml+xml;q=0.9,*/*;q=0.5'),
                    'Accept-Language: en,ne;q=0.8',
                ],
                CURLOPT_WRITEFUNCTION => static function ($c, string $chunk) use (&$body, &$tooBig, $maxBytes): int {
                    $body .= $chunk;
                    if (strlen($body) > $maxBytes) {
                        $tooBig = true;
                        return 0;
                    }
                    return strlen($chunk);
                },
            ]);
            $ok = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $type = strtolower((string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE));
            $location = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            $error = curl_error($ch);
            unset($ch); // (curl_close() does nothing since PHP 8 and is deprecated in 8.5)
            if ($tooBig) {
                throw new RuntimeException($want === 'image' ? 'that image is too big' : 'That page is too big to read — please fill the details in by hand.');
            }
            if ($ok === false && $status === 0) {
                throw new RuntimeException('Couldn’t open that link' . ($error !== '' ? ' (' . $error . ')' : '') . '.');
            }
            if ($status >= 300 && $status < 400) {
                if ($location === '') {
                    throw new RuntimeException('That link points somewhere else without saying where.');
                }
                $url = self::absolute($location, $url);
                continue;
            }
            if ($status >= 400) {
                throw new RuntimeException('The site answered “' . $status . '” — it may not allow automatic reading. You can fill the details in by hand.');
            }
            return ['url' => $url, 'type' => $type, 'body' => $body];
        }
        throw new RuntimeException('That link redirects too many times.');
    }

    /** Check a URL and resolve its host to a public IPv4 address. @return array{0:string,1:int,2:string} */
    public static function target(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('Only normal web links (https://…) can be read.');
        }
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        if (!in_array($port, [80, 443], true)) {
            throw new RuntimeException('Only links on the usual web ports can be read.');
        }
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new RuntimeException('That address is not on the public internet.');
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $ips = @gethostbynamel($host) ?: [];
        }
        if ($ips === []) {
            throw new RuntimeException('Couldn’t find that website — check the link.');
        }
        foreach ($ips as $ip) {
            if (!self::publicIp($ip)) {
                throw new RuntimeException('That address is not on the public internet.');
            }
        }
        return [$host, $port, $ips[0]];
    }

    public static function publicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
            && !preg_match('/^(0\.|100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\.|169\.254\.|192\.0\.0\.|198\.1[89]\.)/', $ip);
    }

    /** Resolve a link found on a page against the page's address. */
    public static function absolute(string $ref, string $base): string
    {
        $ref = trim(html_entity_decode($ref, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($ref === '' || str_starts_with($ref, 'data:') || str_starts_with($ref, 'javascript:')) {
            return '';
        }
        if (preg_match('~^https?://~i', $ref)) {
            return $ref;
        }
        $b = parse_url($base);
        $origin = ($b['scheme'] ?? 'https') . '://' . ($b['host'] ?? '') . (isset($b['port']) ? ':' . $b['port'] : '');
        if (str_starts_with($ref, '//')) {
            return ($b['scheme'] ?? 'https') . ':' . $ref;
        }
        if (str_starts_with($ref, '/')) {
            return $origin . $ref;
        }
        $path = (string) ($b['path'] ?? '/');
        if (str_starts_with($ref, '?')) {
            return $origin . $path . $ref;
        }
        $dir = substr($path, 0, (int) strrpos($path, '/') + 1) ?: '/';
        $full = $dir . $ref;
        $segments = [];
        foreach (explode('/', $full) as $seg) {
            if ($seg === '..') {
                array_pop($segments);
            } elseif ($seg !== '.') {
                $segments[] = $seg;
            }
        }
        return $origin . '/' . ltrim(implode('/', $segments), '/');
    }

    /** Download an image to a temporary file (the caller deletes it). */
    public static function image(string $url): string
    {
        $res = self::get($url, self::IMAGE_BYTES, 'image');
        if (!preg_match('~^image/(jpeg|jpg|png|webp|gif)~', $res['type']) && @getimagesizefromstring($res['body']) === false) {
            throw new RuntimeException('that link is not an image');
        }
        $dir = YD_STORAGE . '/tmp';
        ensure_dir($dir);
        $tmp = $dir . '/' . random_id(16) . '.download';
        if (file_put_contents($tmp, $res['body']) === false) {
            throw new RuntimeException('could not store the image (storage/tmp is not writable)');
        }
        return $tmp;
    }

    /** Read a web page and pick out what a company or product card needs. */
    public static function page(string $url): array
    {
        $res = self::get($url, self::PAGE_BYTES, 'page');
        if (!str_contains($res['type'], 'html') && !preg_match('/^\s*</', $res['body'])) {
            throw new RuntimeException('That link is not a web page.');
        }
        return self::parse($res['body'], $res['url']);
    }

    /**
     * Pull the useful bits out of a page: structured data (JSON-LD Product / Organization),
     * Open Graph and Twitter tags, the title, icons and the theme colour.
     */
    public static function parse(string $html, string $base): array
    {
        $out = ['url' => $base, 'kind' => 'page', 'name' => '', 'brand' => '', 'site' => '', 'description' => '', 'images' => [], 'logo' => '', 'color' => '', 'price' => null, 'currency' => ''];
        if (!class_exists('DOMDocument')) {
            return $out;
        }
        $head = substr($html, 0, 600000);
        if (!preg_match('/<meta[^>]+charset/i', substr($head, 0, 4096))) {
            $head = '<meta charset="utf-8">' . $head;
        }
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        @$doc->loadHTML('<?xml encoding="utf-8" ?>' . $head, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xp = new DOMXPath($doc);

        $meta = [];
        foreach ($xp->query('//meta') ?: [] as $m) {
            /** @var DOMElement $m */
            $key = strtolower(trim($m->getAttribute('property') ?: $m->getAttribute('name') ?: $m->getAttribute('itemprop')));
            $val = trim($m->getAttribute('content'));
            if ($key !== '' && $val !== '') {
                $meta[$key][] = $val;
            }
        }
        $first = static function (array $keys) use ($meta): string {
            foreach ($keys as $k) {
                foreach ($meta[$k] ?? [] as $v) {
                    if (trim($v) !== '') {
                        return trim($v);
                    }
                }
            }
            return '';
        };

        // Structured data.
        $product = null;
        $org = null;
        foreach ($xp->query('//script[@type="application/ld+json"]') ?: [] as $script) {
            $json = json_decode(trim(preg_replace('/^\s*<!--|-->\s*$/', '', $script->textContent) ?? ''), true);
            if (!is_array($json)) {
                continue;
            }
            foreach (self::nodes($json) as $node) {
                $types = array_map('strtolower', array_map('strval', (array) ($node['@type'] ?? [])));
                if ($product === null && in_array('product', $types, true)) {
                    $product = $node;
                }
                if ($org === null && array_intersect($types, ['organization', 'corporation', 'brand', 'store', 'onlinestore', 'localbusiness'])) {
                    $org = $node;
                }
            }
        }

        $title = '';
        $t = $xp->query('//title');
        if ($t && $t->length) {
            $title = trim($t->item(0)->textContent);
        }
        $out['site'] = self::text($first(['og:site_name', 'application-name', 'apple-mobile-web-app-title']) ?: (string) ($org['name'] ?? ''), 120);
        $out['kind'] = $product !== null || str_contains(strtolower($first(['og:type'])), 'product') ? 'product' : 'page';

        $name = (string) ($product['name'] ?? '') ?: $first(['og:title', 'twitter:title']) ?: $title;
        $out['name'] = self::text(self::stripSite($name, $out['site']), 160);

        $brand = $product['brand'] ?? '';
        $out['brand'] = self::text(is_array($brand) ? (string) ($brand['name'] ?? '') : (string) $brand, 120) ?: self::text((string) ($org['name'] ?? ''), 120);

        $desc = (string) ($product['description'] ?? '') ?: $first(['og:description', 'description', 'twitter:description']);
        $out['description'] = self::text(strip_tags(html_entity_decode($desc, ENT_QUOTES | ENT_HTML5, 'UTF-8')), 600);

        // Images: the product's own, then Open Graph / Twitter.
        $imgs = [];
        foreach (self::ldImages($product['image'] ?? null) as $src) {
            $imgs[] = $src;
        }
        foreach (['og:image:secure_url', 'og:image', 'og:image:url', 'twitter:image', 'twitter:image:src'] as $k) {
            foreach ($meta[$k] ?? [] as $src) {
                $imgs[] = $src;
            }
        }
        foreach ($xp->query('//link[@rel="image_src"]') ?: [] as $l) {
            $imgs[] = $l->getAttribute('href');
        }
        $seen = [];
        foreach ($imgs as $src) {
            $abs = self::absolute((string) $src, $base);
            if ($abs !== '' && !isset($seen[$abs]) && !preg_match('/\.svg(\?|$)/i', $abs)) {
                $seen[$abs] = true;
                $out['images'][] = $abs;
            }
        }
        $out['images'] = array_slice($out['images'], 0, 6);

        // Logo: structured data, then the biggest PNG touch icon.
        $logo = $org['logo'] ?? ($product['brand']['logo'] ?? null);
        $logo = is_array($logo) ? (string) ($logo['url'] ?? ($logo[0] ?? '')) : (string) $logo;
        $best = ['', 0];
        foreach ($xp->query('//link[@rel]') ?: [] as $l) {
            /** @var DOMElement $l */
            $rel = strtolower($l->getAttribute('rel'));
            $href = $l->getAttribute('href');
            if ($href === '' || !str_contains($rel, 'icon') || preg_match('/\.(svg|ico)(\?|$)/i', $href) || str_contains(strtolower($l->getAttribute('type')), 'svg')) {
                continue;
            }
            $size = (int) (preg_match('/(\d+)x\d+/', $l->getAttribute('sizes'), $m) ? $m[1] : (str_contains($rel, 'apple-touch') ? 180 : 32));
            if ($size > $best[1]) {
                $best = [$href, $size];
            }
        }
        $out['logo'] = self::absolute($logo !== '' && !preg_match('/\.svg(\?|$)/i', $logo) ? $logo : (string) $best[0], $base);

        $color = strtolower($first(['theme-color', 'msapplication-tilecolor']));
        $out['color'] = preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $color) ? $color : '';

        // Price: structured data first, then product meta tags.
        [$price, $currency] = self::offer($product['offers'] ?? null);
        if ($price === null) {
            $price = Collabs::amount($first(['product:price:amount', 'og:price:amount', 'product:sale_price:amount', 'price']));
            $currency = $first(['product:price:currency', 'og:price:currency', 'pricecurrency']);
        }
        $out['price'] = $price;
        $out['currency'] = $currency !== '' ? Collabs::currency($currency) : (str_ends_with((string) parse_url($base, PHP_URL_HOST), '.np') ? 'NPR' : '');
        return $out;
    }

    /** Every object with an @type, through @graph and lists. */
    private static function nodes(array $json, int $depth = 0): array
    {
        if ($depth > 4) {
            return [];
        }
        $out = [];
        if (array_is_list($json)) {
            foreach ($json as $item) {
                if (is_array($item)) {
                    $out = array_merge($out, self::nodes($item, $depth + 1));
                }
            }
            return $out;
        }
        if (isset($json['@type'])) {
            $out[] = $json;
        }
        foreach (['@graph', 'mainEntity', 'itemListElement'] as $k) {
            if (isset($json[$k]) && is_array($json[$k])) {
                $out = array_merge($out, self::nodes($json[$k], $depth + 1));
            }
        }
        return $out;
    }

    private static function ldImages($image): array
    {
        if (is_string($image)) {
            return [$image];
        }
        if (!is_array($image)) {
            return [];
        }
        if (!array_is_list($image)) {
            return isset($image['url']) ? [(string) $image['url']] : (isset($image['contentUrl']) ? [(string) $image['contentUrl']] : []);
        }
        $out = [];
        foreach ($image as $i) {
            $out = array_merge($out, self::ldImages($i));
        }
        return $out;
    }

    /** @return array{0:?float,1:string} */
    private static function offer($offers): array
    {
        if (!is_array($offers)) {
            return [null, ''];
        }
        $list = array_is_list($offers) ? $offers : [$offers];
        foreach ($list as $o) {
            if (!is_array($o)) {
                continue;
            }
            $price = $o['price'] ?? $o['lowPrice'] ?? ($o['priceSpecification']['price'] ?? null);
            if (is_array($o['priceSpecification'] ?? null) && array_is_list($o['priceSpecification'])) {
                $price = $o['priceSpecification'][0]['price'] ?? $price;
            }
            $amount = Collabs::amount(is_scalar($price) ? (string) $price : null);
            if ($amount !== null) {
                $cur = (string) ($o['priceCurrency'] ?? ($o['priceSpecification']['priceCurrency'] ?? ''));
                return [$amount, $cur];
            }
            if (isset($o['offers'])) {
                $nested = self::offer($o['offers']);
                if ($nested[0] !== null) {
                    return $nested;
                }
            }
        }
        return [null, ''];
    }

    /** "Silk Scarf | Shop Name" → "Silk Scarf" when the second part is the site's name. */
    private static function stripSite(string $title, string $site): string
    {
        $title = trim(html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($site === '') {
            return $title;
        }
        $parts = preg_split('/\s+[|–—\-·:]\s+/u', $title) ?: [$title];
        if (count($parts) > 1 && mb_strtolower(trim((string) end($parts))) === mb_strtolower($site)) {
            array_pop($parts);
            return trim(implode(' – ', $parts));
        }
        return $title;
    }

    private static function text(string $value, int $max): string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        return clean_text($value, $max);
    }
}
