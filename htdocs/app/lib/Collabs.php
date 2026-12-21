<?php
/**
 * Collaborations: companies she works with ({brands}), their products ({products}) and the
 * images of both ({collab_images}).
 * - Public pages read everything from the snapshot (no database per visit).
 * - Each company has its own gradient (products may override it), a label for visitors
 *   ("Paid partnership", "Affiliate link" …), an optional promo code and a referral link.
 * - Visit/Buy buttons go through /go.php, which counts the click and opens the link.
 * - Images are processed on upload (or when read from a link) and registered with no owner;
 *   saving a company or product claims them. Unclaimed images are swept after a day.
 */
defined('YD') || exit;

final class Collabs
{
    /** The pop-up designs: full-screen stories, a card in the middle, a tile in a corner. */
    public const DESIGNS = ['stories', 'popup', 'tile'];

    /**
     * Where the section sits on the page: first (before the home screen), right after the home
     * screen, after the photos, or the theme's own spot near the end.
     */
    public const PLACES = [
        'top'     => 'First — before the home screen',
        'hero'    => 'Right after the home screen',
        'gallery' => 'After the photos',
        'end'     => 'Near the end (the theme’s own spot)',
    ];

    /** Products listed under the companies: the promoted ones, all of them, or none. */
    public const LISTS = [
        'featured' => 'Only promoted ★ products',
        'all'      => 'All products',
        'none'     => 'None (only the companies)',
    ];

    public const LABELS = [
        'collab'     => 'Collaboration',
        'paid'       => 'Paid partnership',
        'ambassador' => 'Brand ambassador',
        'affiliate'  => 'Affiliate link',
        'gifted'     => 'Gifted',
        'none'       => 'No label',
    ];

    /** Currency code → what goes in front of the amount. */
    public const CURRENCIES = [
        'NPR' => 'Rs', 'INR' => '₹', 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'AUD' => 'A$', 'CAD' => 'C$',
        'AED' => 'AED', 'QAR' => 'QAR', 'SAR' => 'SAR', 'JPY' => '¥', 'KRW' => '₩', 'CNY' => 'CN¥', 'BDT' => '৳',
        'LKR' => 'LKR', 'PKR' => 'PKR', 'SGD' => 'S$', 'MYR' => 'RM', 'THB' => '฿', 'HKD' => 'HK$',
    ];

    private const IMAGE_DIR = 'media/collabs';

    /* ------------------------------------------------------------- settings */

    public static function settings(array $site): array
    {
        $d = (array) (Store::defaults()['settings']['collabs'] ?? []);
        $stored = (array) ($site['collabs']['settings'] ?? $site['collabs'] ?? []);
        $f = (array) ($stored['flash'] ?? []);
        // v2.6.0 kept one set of flash settings (the stories): carry them over.
        if (array_key_exists('enabled', $f) && !isset($f['stories'])) {
            $f['stories'] = [
                'enabled' => !empty($f['enabled']),
                'mode' => !array_key_exists('autoplay', $f) || !empty($f['autoplay']) ? 'timed' : 'stay',
                'seconds' => $f['seconds'] ?? 6, 'delay' => $f['delay'] ?? 6, 'frequency' => $f['frequency'] ?? 'session', 'show' => 'all',
            ];
        }
        unset($f['enabled'], $f['autoplay'], $f['seconds'], $f['delay'], $f['frequency']);
        $stored['flash'] = $f;
        $c = deep_merge($d, $stored);
        $f = (array) $c['flash'];
        $flash = [
            'from' => self::date((string) ($f['from'] ?? '')),
            'to'   => self::date((string) ($f['to'] ?? '')),
            'max'  => max(1, min(12, (int) ($f['max'] ?? 5))),
        ];
        foreach (self::DESIGNS as $name) {
            $x = (array) ($f[$name] ?? []);
            $def = (array) ($d['flash'][$name] ?? []);
            $flash[$name] = [
                'enabled'   => !empty($x['enabled']),
                'mode'      => in_array($x['mode'] ?? '', ['timed', 'stay'], true) ? $x['mode'] : ($def['mode'] ?? 'timed'),
                'seconds'   => max(2, min(60, (int) ($x['seconds'] ?? $def['seconds'] ?? 6))),
                'delay'     => max(0, min(120, (int) ($x['delay'] ?? $def['delay'] ?? 6))),
                'frequency' => in_array($x['frequency'] ?? '', ['every', 'session', 'day', 'week'], true) ? $x['frequency'] : ($def['frequency'] ?? 'session'),
                'show'      => in_array($x['show'] ?? '', ['all', 'brands', 'products'], true) ? $x['show'] : ($def['show'] ?? 'all'),
            ];
        }
        $flash['tile']['side'] = ($f['tile']['side'] ?? '') === 'right' ? 'right' : 'left';
        $c['flash'] = $flash;
        $c['enabled'] = !array_key_exists('enabled', $c) || !empty($c['enabled']);
        $c['place'] = isset(self::PLACES[$c['place'] ?? '']) ? (string) $c['place'] : 'end';
        $c['products'] = isset(self::LISTS[$c['products'] ?? '']) ? (string) $c['products'] : 'featured';
        $c['picksTitle'] = trim((string) ($c['picksTitle'] ?? ''));
        return $c;
    }

    /** The place chosen in the dashboard (see PLACES). */
    public static function place(array $site): string
    {
        return self::settings($site)['place'];
    }

    /**
     * A theme's menu and section numbers in page order, with 'collabs' moved to the chosen place.
     * $order is the theme's usual order (with 'collabs' at its own spot); $gallery the key it
     * follows for "after the photos"; $hero the home screen's key when the menu lists it.
     * Without anything to show, 'collabs' is left out.
     */
    public static function arrange(array $site, array $order, string $gallery, string $hero = ''): array
    {
        $order = array_values(array_filter($order, static fn ($k) => $k !== null && $k !== ''));
        if (!self::has($site)) {
            return array_values(array_filter($order, static fn ($k) => $k !== 'collabs'));
        }
        $place = self::place($site);
        if ($place === 'end' && in_array('collabs', $order, true)) {
            return $order;
        }
        $rest = array_values(array_filter($order, static fn ($k) => $k !== 'collabs'));
        $at = 0;
        if ($place === 'top') {
            $at = $hero !== '' && ($i = array_search($hero, $rest, true)) !== false ? (int) $i : 0;
        } elseif ($place === 'hero') {
            $at = $hero !== '' && ($i = array_search($hero, $rest, true)) !== false ? (int) $i + 1 : 0;
        } elseif ($place === 'gallery') {
            $i = array_search($gallery, $rest, true);
            $at = $i !== false ? (int) $i + 1 : count($rest);
        } else {
            $at = count($rest);
        }
        array_splice($rest, $at, 0, ['collabs']);
        return $rest;
    }

    /** The products the section lists under the companies, as [company, product] pairs. */
    public static function listed(array $site): array
    {
        $mode = self::settings($site)['products'];
        $out = [];
        if ($mode === 'none') {
            return $out;
        }
        foreach (self::live($site) as $b) {
            foreach ($b['products'] as $p) {
                if ($mode === 'all' || $p['promoted']) {
                    $out[] = [$b, $p];
                }
            }
        }
        return $out;
    }

    /** Is any pop-up design switched on? */
    public static function flashOn(array $settings): bool
    {
        foreach (self::DESIGNS as $name) {
            if (!empty($settings['flash'][$name]['enabled'])) {
                return true;
            }
        }
        return false;
    }

    /** ?flash=stories|popup|tile (or 1 / all) shows that pop-up right away: the dashboard's preview. */
    public static function forced(): string
    {
        $v = strtolower(trim((string) ($_GET['flash'] ?? '')));
        if ($v === '') {
            return '';
        }
        return in_array($v, self::DESIGNS, true) ? $v : 'all';
    }

    public static function date(string $value): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }

    /* ---------------------------------------------------------------- helpers */

    public static function slugify(string $text): string
    {
        $text = mb_strtolower(trim($text));
        if (function_exists('transliterator_transliterate')) {
            $text = (string) transliterator_transliterate('Any-Latin; Latin-ASCII', $text);
        }
        $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim(substr($text, 0, 70), '-');
        return $text !== '' ? $text : 'item';
    }

    /** A slug nobody else uses (companies: site-wide; products: within their company). */
    public static function uniqueSlug(string $table, string $slug, int $exceptId, int $brandId = 0): string
    {
        $base = self::slugify($slug);
        $try = $base;
        for ($i = 2; $i < 200; $i++) {
            $sql = $table === 'brands'
                ? 'SELECT COUNT(*) FROM {brands} WHERE slug = ? AND id <> ?'
                : 'SELECT COUNT(*) FROM {products} WHERE slug = ? AND id <> ? AND brand_id = ?';
            $params = $table === 'brands' ? [$try, $exceptId] : [$try, $exceptId, $brandId];
            if ((int) Db::value($sql, $params) === 0) {
                return $try;
            }
            $try = substr($base, 0, 64) . '-' . $i;
        }
        return $base . '-' . random_id(4);
    }

    /** "#abc" / "#AABBCC" → "#aabbcc", anything else → ''. */
    public static function hex($value): string
    {
        $v = strtolower(trim((string) $value));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $v, $m)) {
            return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }
        return preg_match('/^#[0-9a-f]{6}$/', $v) ? $v : '';
    }

    /** Gradient settings: from, to, angle and the text colour on top ('' = not set). */
    public static function colors($value): array
    {
        $c = is_array($value) ? $value : (json_decode((string) $value, true) ?: []);
        $from = self::hex($c['from'] ?? '');
        if ($from === '') {
            return [];
        }
        $to = self::hex($c['to'] ?? '') ?: self::shade($from, 0.35);
        $ink = in_array($c['ink'] ?? 'auto', ['light', 'dark'], true) ? $c['ink'] : 'auto';
        return [
            'from'  => $from,
            'to'    => $to,
            'angle' => max(0, min(360, (int) ($c['angle'] ?? 135))),
            'ink'   => $ink,
            'text'  => $ink === 'light' ? '#ffffff' : ($ink === 'dark' ? '#1d1a1c' : self::inkFor($from, $to)),
        ];
    }

    /** A second gradient colour: the same hue, a bit lighter and shifted. */
    public static function shade(string $hex, float $amount = 0.35): string
    {
        [$r, $g, $b] = self::rgb($hex);
        [$h, $s, $l] = self::hsl($r, $g, $b);
        $h = fmod($h + 28, 360);
        $l = $l < 0.5 ? min(0.88, $l + $amount) : max(0.18, $l - $amount * 0.6);
        return self::fromHsl($h, min(1, $s * 1.05), $l);
    }

    /** White or near-black text: whichever keeps the better contrast on both ends of the gradient. */
    public static function inkFor(string $from, string $to): string
    {
        $ratio = static fn (float $a, float $b): float => (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
        $l1 = self::luminance($from);
        $l2 = self::luminance($to);
        $dark = self::luminance('#1d1a1c');
        return min($ratio($dark, $l1), $ratio($dark, $l2)) > min($ratio(1.0, $l1), $ratio(1.0, $l2)) ? '#1d1a1c' : '#ffffff';
    }

    private static function rgb(string $hex): array
    {
        $hex = ltrim(self::hex($hex) ?: '#888888', '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    private static function luminance(string $hex): float
    {
        $c = array_map(static function ($v) {
            $v /= 255;
            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    private static function hsl(int $r, int $g, int $b): array
    {
        $r /= 255; $g /= 255; $b /= 255;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        if ($max === $min) {
            return [0.0, 0.0, $l];
        }
        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        $h = match ($max) {
            $r => fmod((($g - $b) / $d) + ($g < $b ? 6 : 0), 6),
            $g => ($b - $r) / $d + 2,
            default => ($r - $g) / $d + 4,
        };
        return [$h * 60, $s, $l];
    }

    private static function fromHsl(float $h, float $s, float $l): string
    {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        [$r, $g, $b] = match (true) {
            $h < 60 => [$c, $x, 0], $h < 120 => [$x, $c, 0], $h < 180 => [0, $c, $x],
            $h < 240 => [0, $x, $c], $h < 300 => [$x, 0, $c], default => [$c, 0, $x],
        };
        return sprintf('#%02x%02x%02x', (int) round(($r + $m) * 255), (int) round(($g + $m) * 255), (int) round(($b + $m) * 255));
    }

    /** "1,250.50" / "Rs. 1250" / 1250 → 1250.5; '' → null. */
    public static function amount($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        $v = preg_replace('/[^0-9.,]/', '', (string) $value) ?? '';
        if (substr_count($v, ',') > 0 && substr_count($v, '.') === 0 && preg_match('/,\d{2}$/', $v)) {
            $v = str_replace(',', '.', $v); // 12,50 → 12.50
        }
        $v = str_replace(',', '', $v);
        if ($v === '' || !is_numeric($v)) {
            return null;
        }
        return max(0, min(9999999999.99, round((float) $v, 2)));
    }

    public static function currency($value): string
    {
        $v = strtoupper(preg_replace('/[^a-z]/i', '', (string) $value) ?? '');
        return strlen($v) === 3 ? $v : 'NPR';
    }

    /** 1250 NPR → "Rs 1,250" · 19.9 USD → "$19.90". */
    public static function money(?float $amount, string $currency): string
    {
        if ($amount === null) {
            return '';
        }
        $symbol = self::CURRENCIES[$currency] ?? $currency;
        $decimals = floor($amount) == $amount ? 0 : 2;
        $num = $currency === 'INR' || $currency === 'NPR' ? self::southAsian($amount, $decimals) : number_format($amount, $decimals);
        return preg_match('/^[A-Z]{2,}$/', $symbol) || $symbol === 'Rs' || $symbol === 'RM' ? $symbol . ' ' . $num : $symbol . $num;
    }

    /** 1234567 → 12,34,567 (lakh grouping, as people in Nepal and India write prices). */
    private static function southAsian(float $amount, int $decimals): string
    {
        $fixed = number_format($amount, $decimals, '.', '');
        [$int, $frac] = array_pad(explode('.', $fixed), 2, '');
        if (strlen($int) > 3) {
            $last = substr($int, -3);
            $rest = substr($int, 0, -3);
            $rest = (string) preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest . ',' . $last;
        }
        return $int . ($frac !== '' ? '.' . $frac : '');
    }

    public static function host(string $url): string
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        return preg_replace('/^www\./i', '', $host) ?? $host;
    }

    /* ------------------------------------------------------------- images */

    /** Process an image file and register it (not yet attached to a company or product). */
    public static function storeImage(string $path, string $role): array
    {
        $role = in_array($role, ['logo', 'cover', 'image'], true) ? $role : 'image';
        $uid = random_id(14);
        $data = Images::collab($path, self::IMAGE_DIR . '/' . gmdate('Y'), $uid, $role);
        Db::insert('collab_images', ['uid' => $uid, 'owner' => '', 'owner_id' => 0, 'role' => $role, 'data' => json_encode($data, JSON_UNESCAPED_SLASHES), 'sort_order' => 0, 'created_at' => time()]);
        return ['uid' => $uid, 'role' => $role] + self::present($data);
    }

    /** Stored image data → what templates and the script use. */
    public static function present($data): array
    {
        $d = is_array($data) ? $data : (json_decode((string) $data, true) ?: []);
        $files = (array) ($d['files'] ?? []);
        $main = (array) ($files['jpg'] ?? $files['png'] ?? []);
        if ($main === []) {
            return [];
        }
        ksort($main, SORT_NUMERIC);
        $webp = (array) ($files['webp'] ?? []);
        ksort($webp, SORT_NUMERIC);
        $set = static fn (array $list) => implode(', ', array_map(static fn ($w, $p) => '/' . $p . ' ' . $w . 'w', array_keys($list), $list));
        $small = array_filter($main, static fn ($w) => (int) $w <= 960, ARRAY_FILTER_USE_KEY);
        $src = $small !== [] ? end($small) : reset($main);
        return [
            'src' => '/' . $src,
            'thumb' => '/' . reset($main),
            'srcset' => $set($main),
            'webp' => $set($webp),
            'w' => max(1, (int) ($d['w'] ?? 1)),
            'h' => max(1, (int) ($d['h'] ?? 1)),
            'color' => self::hex($d['color'] ?? '') ?: '#e9e2e6',
            'alpha' => !empty($d['alpha']),
        ];
    }

    /** Images of a company or product, in order. @return list<array> */
    public static function images(string $owner, int $ownerId, string $role = ''): array
    {
        $rows = Db::all('SELECT uid, role, data FROM {collab_images} WHERE owner = ? AND owner_id = ?' . ($role !== '' ? ' AND role = ?' : '') . ' ORDER BY sort_order ASC, id ASC',
            $role !== '' ? [$owner, $ownerId, $role] : [$owner, $ownerId]);
        $out = [];
        foreach ($rows as $r) {
            $p = self::present($r['data']);
            if ($p !== []) {
                $out[] = ['uid' => (string) $r['uid'], 'role' => (string) $r['role']] + $p;
            }
        }
        return $out;
    }

    /**
     * Make $uids (in this order) the images of an owner for one role. Images the owner had
     * before and no longer lists are deleted with their files. Only images that are
     * unclaimed or already this owner's can be claimed.
     */
    public static function attach(string $owner, int $ownerId, string $role, array $uids): void
    {
        $uids = array_values(array_unique(array_filter(array_map(static fn ($u) => preg_replace('/[^a-z0-9]/', '', (string) $u), $uids))));
        $current = array_column(Db::all('SELECT uid FROM {collab_images} WHERE owner = ? AND owner_id = ? AND role = ?', [$owner, $ownerId, $role]), 'uid');
        foreach (array_diff($current, $uids) as $gone) {
            self::deleteImage((string) $gone);
        }
        foreach ($uids as $i => $uid) {
            Db::query("UPDATE {collab_images} SET owner = ?, owner_id = ?, role = ?, sort_order = ? WHERE uid = ? AND ((owner = '' AND owner_id = 0) OR (owner = ? AND owner_id = ?))",
                [$owner, $ownerId, $role, $i, $uid, $owner, $ownerId]);
        }
    }

    public static function deleteImage(string $uid): void
    {
        $row = Db::one('SELECT data FROM {collab_images} WHERE uid = ?', [$uid]);
        if ($row === null) {
            return;
        }
        Db::query('DELETE FROM {collab_images} WHERE uid = ?', [$uid]);
        $data = json_decode((string) $row['data'], true) ?: [];
        foreach ((array) ($data['files'] ?? []) as $list) {
            foreach ((array) $list as $path) {
                $path = (string) $path;
                if (str_starts_with($path, self::IMAGE_DIR . '/') && !str_contains($path, '..')) {
                    @unlink(YD_ROOT . '/' . $path);
                }
            }
        }
    }

    /** Images uploaded or read from a link but never saved with a company or product. */
    public static function sweep(): void
    {
        foreach (Db::all("SELECT uid FROM {collab_images} WHERE owner = '' AND created_at < ?", [time() - 86400]) as $r) {
            self::deleteImage((string) $r['uid']);
        }
    }

    /* -------------------------------------------------------------- reading */

    public static function brands(): array
    {
        return Db::all('SELECT * FROM {brands} ORDER BY sort_order ASC, id ASC');
    }

    public static function brand(int $id): ?array
    {
        return Db::one('SELECT * FROM {brands} WHERE id = ?', [$id]);
    }

    public static function products(int $brandId): array
    {
        return Db::all('SELECT * FROM {products} WHERE brand_id = ? ORDER BY sort_order ASC, id ASC', [$brandId]);
    }

    public static function product(int $id): ?array
    {
        return Db::one('SELECT * FROM {products} WHERE id = ?', [$id]);
    }

    /** Custom details of a product: [['label' => …, 'value' => …], …]. */
    public static function fields($value): array
    {
        $list = is_array($value) ? $value : (json_decode((string) $value, true) ?: []);
        $out = [];
        foreach ($list as $f) {
            $label = clean_text($f['label'] ?? '', 40);
            $val = clean_text($f['value'] ?? '', 200);
            if ($label !== '' && $val !== '') {
                $out[] = ['label' => $label, 'value' => $val];
            }
        }
        return array_slice($out, 0, 20);
    }

    /* -------------------------------------------------------------- writing */

    /** Create (id 0) or update a company. @return int its id */
    public static function saveBrand(array $in, int $id): int
    {
        $name = clean_text($in['name'] ?? '', 120);
        if ($name === '') {
            throw new InvalidArgumentException('Give the company a name.');
        }
        $website = clean_url($in['website'] ?? '');
        $link = clean_url($in['link'] ?? '');
        if (trim((string) ($in['website'] ?? '')) !== '' && $website === '') {
            throw new InvalidArgumentException('The website link should start with https://');
        }
        if (trim((string) ($in['link'] ?? '')) !== '' && $link === '') {
            throw new InvalidArgumentException('The referral link should start with https://');
        }
        $label = array_key_exists((string) ($in['label'] ?? ''), self::LABELS) ? (string) $in['label'] : 'collab';
        $colors = self::colors(['from' => $in['color_from'] ?? '', 'to' => $in['color_to'] ?? '', 'angle' => $in['color_angle'] ?? 135, 'ink' => $in['color_ink'] ?? 'auto']);
        $starts = self::dayStart((string) ($in['starts'] ?? ''));
        $ends = self::dayEnd((string) ($in['ends'] ?? ''));
        if ($starts > 0 && $ends > 0 && $ends < $starts) {
            throw new InvalidArgumentException('The end date is before the start date.');
        }
        $data = [
            'slug' => self::uniqueSlug('brands', (string) ($in['slug'] ?? '') !== '' ? (string) $in['slug'] : $name, $id),
            'name' => $name,
            'tagline' => clean_text($in['tagline'] ?? '', 190),
            'about' => clean_text($in['about'] ?? '', 2000, true),
            'website' => $website,
            'link' => $link,
            'label' => $label,
            'code' => clean_text($in['code'] ?? '', 60),
            'code_note' => clean_text($in['code_note'] ?? '', 120),
            'colors' => $colors ? json_encode(array_intersect_key($colors, array_flip(['from', 'to', 'angle', 'ink']))) : '',
            'promoted' => !empty($in['promoted']) ? 1 : 0,
            'visible' => !empty($in['visible']) ? 1 : 0,
            'starts_at' => $starts,
            'ends_at' => $ends,
            'updated_at' => time(),
        ];
        if ($id > 0) {
            if (self::brand($id) === null) {
                throw new InvalidArgumentException('That company was not found.');
            }
            Db::update('brands', $data, 'id = :id', ['id' => $id]);
        } else {
            $data['sort_order'] = (int) Db::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM {brands}');
            $data['created_at'] = time();
            $id = Db::insert('brands', $data);
        }
        foreach (['logo', 'cover'] as $role) {
            if (array_key_exists($role, $in)) {
                self::attach('brand', $id, $role, array_filter([(string) $in[$role]]));
            }
        }
        self::sweep();
        return $id;
    }

    /** Create (id 0) or update a product of a company. @return int its id */
    public static function saveProduct(array $in, int $brandId, int $id): int
    {
        if (self::brand($brandId) === null) {
            throw new InvalidArgumentException('That company was not found.');
        }
        $name = clean_text($in['name'] ?? '', 160);
        if ($name === '') {
            throw new InvalidArgumentException('Give the product a name.');
        }
        $link = clean_url($in['link'] ?? '');
        if (trim((string) ($in['link'] ?? '')) !== '' && $link === '') {
            throw new InvalidArgumentException('The buy link should start with https://');
        }
        $price = self::amount($in['price'] ?? null);
        $sale = self::amount($in['sale_price'] ?? null);
        if ($sale !== null && $price !== null && $sale >= $price) {
            throw new InvalidArgumentException('The sale price should be lower than the normal price.');
        }
        $fields = [];
        $labels = (array) ($in['field_label'] ?? []);
        $values = (array) ($in['field_value'] ?? []);
        foreach ($labels as $i => $label) {
            $fields[] = ['label' => $label, 'value' => $values[$i] ?? ''];
        }
        $colors = !empty($in['own_colors'])
            ? self::colors(['from' => $in['color_from'] ?? '', 'to' => $in['color_to'] ?? '', 'angle' => $in['color_angle'] ?? 135, 'ink' => $in['color_ink'] ?? 'auto'])
            : [];
        $data = [
            'brand_id' => $brandId,
            'slug' => self::uniqueSlug('products', (string) ($in['slug'] ?? '') !== '' ? (string) $in['slug'] : $name, $id, $brandId),
            'name' => $name,
            'summary' => clean_text($in['summary'] ?? '', 300),
            'details' => clean_text($in['details'] ?? '', 4000, true),
            'price' => $price,
            'sale_price' => $sale,
            'currency' => self::currency($in['currency'] ?? 'NPR'),
            'link' => $link,
            'code' => clean_text($in['code'] ?? '', 60),
            'code_note' => clean_text($in['code_note'] ?? '', 120),
            'fields' => json_encode(self::fields($fields), JSON_UNESCAPED_UNICODE),
            'colors' => $colors ? json_encode(array_intersect_key($colors, array_flip(['from', 'to', 'angle', 'ink']))) : '',
            'promoted' => !empty($in['promoted']) ? 1 : 0,
            'visible' => !empty($in['visible']) ? 1 : 0,
            'updated_at' => time(),
        ];
        if ($id > 0) {
            $old = self::product($id);
            if ($old === null || (int) $old['brand_id'] !== $brandId) {
                throw new InvalidArgumentException('That product was not found.');
            }
            Db::update('products', $data, 'id = :id', ['id' => $id]);
        } else {
            $data['sort_order'] = (int) Db::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM {products} WHERE brand_id = ?', [$brandId]);
            $data['created_at'] = time();
            $id = Db::insert('products', $data);
        }
        if (array_key_exists('images', $in)) {
            $uids = is_array($in['images']) ? $in['images'] : array_filter(explode(',', (string) $in['images']));
            self::attach('product', $id, 'image', array_slice($uids, 0, 12));
        }
        self::sweep();
        return $id;
    }

    public static function deleteProduct(int $id): void
    {
        foreach (Db::all("SELECT uid FROM {collab_images} WHERE owner = 'product' AND owner_id = ?", [$id]) as $r) {
            self::deleteImage((string) $r['uid']);
        }
        Db::query('DELETE FROM {products} WHERE id = ?', [$id]);
    }

    public static function deleteBrand(int $id): void
    {
        foreach (self::products($id) as $p) {
            self::deleteProduct((int) $p['id']);
        }
        foreach (Db::all("SELECT uid FROM {collab_images} WHERE owner = 'brand' AND owner_id = ?", [$id]) as $r) {
            self::deleteImage((string) $r['uid']);
        }
        Db::query('DELETE FROM {brands} WHERE id = ?', [$id]);
    }

    /** Swap places with the neighbour above/below. */
    public static function move(string $table, int $id, string $dir): void
    {
        $row = $table === 'brands' ? self::brand($id) : self::product($id);
        if ($row === null) {
            return;
        }
        $list = $table === 'brands' ? self::brands() : self::products((int) $row['brand_id']);
        $ids = array_map(static fn ($r) => (int) $r['id'], $list);
        $pos = array_search($id, $ids, true);
        $to = $dir === 'up' ? $pos - 1 : $pos + 1;
        if ($pos === false || $to < 0 || $to >= count($ids)) {
            return;
        }
        [$ids[$pos], $ids[$to]] = [$ids[$to], $ids[$pos]];
        foreach ($ids as $i => $rowId) {
            Db::update($table, ['sort_order' => $i + 1], 'id = :id', ['id' => $rowId]);
        }
    }

    public static function flip(string $table, int $id, string $field): bool
    {
        if (!in_array($field, ['visible', 'promoted'], true) || !in_array($table, ['brands', 'products'], true)) {
            return false;
        }
        $now = (int) Db::value("SELECT $field FROM {" . $table . '} WHERE id = ?', [$id]);
        Db::update($table, [$field => $now ? 0 : 1, 'updated_at' => time()], 'id = :id', ['id' => $id]);
        return !$now;
    }

    private static function dayStart(string $date): int
    {
        return self::date($date) !== '' ? (int) (new DateTimeImmutable($date . ' 00:00:00', new DateTimeZone((string) config('timezone', 'UTC'))))->getTimestamp() : 0;
    }

    private static function dayEnd(string $date): int
    {
        return self::date($date) !== '' ? (int) (new DateTimeImmutable($date . ' 23:59:59', new DateTimeZone((string) config('timezone', 'UTC'))))->getTimestamp() : 0;
    }

    public static function dayOf(int $ts): string
    {
        return $ts > 0 ? (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone((string) config('timezone', 'UTC')))->format('Y-m-d') : '';
    }

    /* ------------------------------------------------------------- snapshot */

    /** Everything visitors may see, for the cached snapshot (date windows apply at render). */
    public static function forSnapshot(array $settings): array
    {
        $brands = [];
        try {
            $images = [];
            foreach (Db::all("SELECT uid, owner, owner_id, role, data FROM {collab_images} WHERE owner <> '' ORDER BY sort_order ASC, id ASC") as $r) {
                $p = self::present($r['data']);
                if ($p !== []) {
                    $images[$r['owner'] . ':' . $r['owner_id']][$r['role']][] = $p;
                }
            }
            $byBrand = [];
            foreach (Db::all('SELECT * FROM {products} WHERE visible = 1 ORDER BY sort_order ASC, id ASC') as $p) {
                $byBrand[(int) $p['brand_id']][] = $p;
            }
            foreach (Db::all('SELECT * FROM {brands} WHERE visible = 1 ORDER BY sort_order ASC, id ASC') as $b) {
                $bid = (int) $b['id'];
                $colors = self::colors($b['colors']); // [] = the theme's own accent colours
                $brandLink = (string) ($b['link'] !== '' ? $b['link'] : $b['website']);
                $products = [];
                foreach ($byBrand[$bid] ?? [] as $p) {
                    $price = $p['price'] !== null && $p['price'] !== '' ? (float) $p['price'] : null;
                    $sale = $p['sale_price'] !== null && $p['sale_price'] !== '' ? (float) $p['sale_price'] : null;
                    $cur = self::currency($p['currency']);
                    $products[] = [
                        'id' => (int) $p['id'],
                        'slug' => (string) $p['slug'],
                        'name' => (string) $p['name'],
                        'summary' => (string) $p['summary'],
                        'details' => (string) ($p['details'] ?? ''),
                        'price' => self::money($price, $cur),
                        'sale' => self::money($sale, $cur),
                        'currency' => $cur,
                        'amount' => $sale ?? $price,
                        'link' => (string) ($p['link'] !== '' ? $p['link'] : $brandLink),
                        'code' => (string) ($p['code'] !== '' ? $p['code'] : $b['code']),
                        'codeNote' => (string) ($p['code'] !== '' ? $p['code_note'] : $b['code_note']),
                        'fields' => self::fields($p['fields']),
                        'colors' => self::colors($p['colors']) ?: $colors,
                        'promoted' => (int) $p['promoted'] === 1,
                        'images' => $images['product:' . (int) $p['id']]['image'] ?? [],
                    ];
                }
                $brands[] = [
                    'id' => $bid,
                    'slug' => (string) $b['slug'],
                    'name' => (string) $b['name'],
                    'tagline' => (string) $b['tagline'],
                    'about' => (string) ($b['about'] ?? ''),
                    'website' => (string) $b['website'],
                    'host' => self::host((string) ($b['website'] !== '' ? $b['website'] : $b['link'])),
                    'link' => $brandLink,
                    'label' => (string) $b['label'],
                    'labelText' => $b['label'] === 'none' ? '' : (self::LABELS[$b['label']] ?? self::LABELS['collab']),
                    'code' => (string) $b['code'],
                    'codeNote' => (string) $b['code_note'],
                    'colors' => $colors,
                    'promoted' => (int) $b['promoted'] === 1,
                    'starts' => (int) $b['starts_at'],
                    'ends' => (int) $b['ends_at'],
                    'logo' => $images['brand:' . $bid]['logo'][0] ?? null,
                    'cover' => $images['brand:' . $bid]['cover'][0] ?? null,
                    'products' => $products,
                ];
            }
        } catch (Throwable $e) {
            yd_log('warning', 'collabs snapshot: ' . $e->getMessage());
        }
        return ['settings' => self::settings(['collabs' => (array) ($settings['collabs'] ?? [])]), 'brands' => $brands];
    }

    /** Companies showing right now (visible and inside their dates). */
    public static function live(array $site, ?int $now = null): array
    {
        $now ??= time();
        return array_values(array_filter((array) ($site['collabs']['brands'] ?? []), static fn ($b) => ((int) ($b['starts'] ?? 0) === 0 || $b['starts'] <= $now) && ((int) ($b['ends'] ?? 0) === 0 || $b['ends'] >= $now)));
    }

    /** Should the Collaborations section show? */
    public static function has(array $site): bool
    {
        return self::settings($site)['enabled'] && self::live($site) !== [];
    }

    /** Anything for the page's script: the section's details view and/or the flash cards. */
    public static function client(array $site, bool $preview = false, string $force = ''): ?array
    {
        $cfg = self::settings($site);
        $live = self::live($site);
        $flash = (self::flashOn($cfg) || $force !== '') && $live !== [];
        if ($live === [] || (!$cfg['enabled'] && !$flash)) {
            return null;
        }
        $img = static fn (?array $i) => $i ? array_intersect_key($i, array_flip(['src', 'srcset', 'webp', 'w', 'h', 'color', 'alpha'])) : null;
        $brands = [];
        foreach ($live as $b) {
            $brands[] = [
                'id' => $b['id'], 'slug' => $b['slug'], 'name' => $b['name'], 'tagline' => $b['tagline'], 'about' => $b['about'],
                'host' => $b['host'], 'go' => $b['link'] !== '' ? '/go.php?b=' . $b['id'] : '', 'label' => $b['labelText'], 'kind' => $b['label'],
                'code' => $b['code'], 'codeNote' => $b['codeNote'], 'colors' => $b['colors'], 'promoted' => $b['promoted'],
                'logo' => $img($b['logo']), 'cover' => $img($b['cover']),
                'products' => array_map(static fn ($p) => [
                    'id' => $p['id'], 'slug' => $p['slug'], 'name' => $p['name'], 'summary' => $p['summary'], 'details' => $p['details'],
                    'price' => $p['price'], 'sale' => $p['sale'], 'go' => $p['link'] !== '' ? '/go.php?p=' . $p['id'] : '',
                    'code' => $p['code'], 'codeNote' => $p['codeNote'], 'fields' => $p['fields'], 'colors' => $p['colors'],
                    'promoted' => $p['promoted'], 'images' => array_map($img, $p['images']),
                ], $b['products']),
            ];
        }
        return [
            'section' => $cfg['enabled'],
            'brands' => $brands,
            'disclosure' => plain($cfg['disclosure'] ?? ''),
            'flash' => $flash ? ['force' => $force] + $cfg['flash'] : null,
            'preview' => $preview,
        ];
    }

    /** Where a Visit/Buy click goes ('' = nowhere), from the snapshot. */
    public static function target(array $site, string $kind, int $id): string
    {
        foreach (self::live($site) as $b) {
            if ($kind === 'b' && (int) $b['id'] === $id) {
                return (string) $b['link'];
            }
            if ($kind === 'p') {
                foreach ($b['products'] as $p) {
                    if ((int) $p['id'] === $id) {
                        return (string) $p['link'];
                    }
                }
            }
        }
        return '';
    }

    public static function countClick(string $kind, int $id): void
    {
        Db::query('UPDATE {' . ($kind === 'b' ? 'brands' : 'products') . '} SET clicks = clicks + 1 WHERE id = ?', [$id]);
    }

    /* -------------------------------------------------------- add from link */

    /**
     * Read a company or product page and prepare the form: words, price, colours and the
     * images (downloaded and processed, waiting to be saved).
     */
    public static function fromLink(string $url, string $kind): array
    {
        $url = clean_url($url);
        if ($url === '' || !preg_match('~^https?://~i', $url)) {
            throw new InvalidArgumentException('Paste a full link that starts with https://');
        }
        $page = Fetcher::page($url);
        $notes = [];
        $grab = static function (string $src, string $role) use (&$notes): ?array {
            if ($src === '') {
                return null;
            }
            $tmp = '';
            try {
                $tmp = Fetcher::image($src);
                return self::storeImage($tmp, $role);
            } catch (Throwable $e) {
                $notes[] = 'An image could not be used (' . $e->getMessage() . ')';
                return null;
            } finally {
                if ($tmp !== '') {
                    @unlink($tmp);
                }
            }
        };
        $out = [
            'url' => $page['url'],
            'name' => $kind === 'brand' ? ($page['brand'] ?: $page['site'] ?: $page['name']) : $page['name'],
            'brand' => $page['brand'] ?: $page['site'],
            'description' => $page['description'],
            'price' => $page['price'],
            'currency' => $page['currency'],
            'images' => [],
        ];
        $seed = '';
        if ($kind === 'brand') {
            $out['logo'] = $grab($page['logo'], 'logo');
            $out['cover'] = $grab($page['images'][0] ?? '', 'cover');
            $seed = $page['color'] ?: (string) ($out['logo']['color'] ?? $out['cover']['color'] ?? '');
        } else {
            foreach (array_slice($page['images'], 0, 4) as $src) {
                $img = $grab($src, 'image');
                if ($img !== null) {
                    $out['images'][] = $img;
                }
            }
            $seed = $page['color'] ?: (string) ($out['images'][0]['color'] ?? '');
        }
        $from = self::hex($seed);
        if ($from !== '') {
            $c = self::colors(['from' => $from]);
            $out['colors'] = ['from' => $c['from'], 'to' => $c['to'], 'angle' => $c['angle'], 'text' => $c['text']];
        }
        $out['notes'] = $notes;
        return $out;
    }
}
