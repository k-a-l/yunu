<?php
/**
 * Moods (templates), palettes, shapes and type — turned into CSS custom properties.
 * Each mood keeps its own saved look, so switching moods never loses customisations.
 */
defined('YD') || exit;

final class Theme
{
    public const TEMPLATES = [
        'blossom' => [
            'label' => 'Blossom', 'mood' => 'Sweet & playful', 'emoji' => '🌸',
            'desc' => 'A sticker book: a heart to press on the cover photo, a bubbly photo wall, flip cards and chat bubbles.',
            'palette' => 'strawberry', 'font' => 'fraunces-nunito', 'radius' => 28, 'frame' => 'arch',
            'effects' => ['petals' => true, 'sparkles' => true, 'hearts' => true],
        ],
        'ethereal' => [
            'label' => 'Ethereal', 'mood' => 'Dreamy & elegant', 'emoji' => '🕊️',
            'desc' => 'The original edition: a glass jewel in 3D, champagne and burgundy, editorial serif.',
            'palette' => 'champagne', 'font' => 'cormorant-jost', 'radius' => 4, 'frame' => 'arch',
            'effects' => ['jewel' => true, 'grain' => true, 'cursor' => true],
        ],
        'diary' => [
            'label' => 'Diary', 'mood' => 'Cozy & nostalgic', 'emoji' => '📔',
            'desc' => 'A notebook: taped polaroids, a corkboard of pinned photos, sticky notes and a letter in an envelope.',
            'palette' => 'paper', 'font' => 'caveat-quicksand', 'radius' => 6, 'frame' => 'soft',
            'effects' => ['doodles' => true, 'sparkles' => false],
        ],
        'noir' => [
            'label' => 'Noir', 'mood' => 'Bold & mysterious', 'emoji' => '🌙',
            'desc' => 'A film: opening titles, a film-strip gallery, rolling credits and a soft spotlight in dark gold.',
            'palette' => 'noir-gold', 'font' => 'bodoni-manrope', 'radius' => 2, 'frame' => 'rect',
            'effects' => ['grain' => true, 'spotlight' => true, 'twinkle' => true],
        ],
        'editorial' => [
            'label' => 'Editorial', 'mood' => 'Chic & confident', 'emoji' => '💄',
            'desc' => 'A magazine issue: the cover, an interview, a portfolio spread, features and classifieds.',
            'palette' => 'cherry', 'font' => 'bodoni-manrope', 'radius' => 0, 'frame' => 'rect',
            'effects' => ['marquee' => true],
        ],
        'natural' => [
            'label' => 'Natural', 'mood' => 'Fresh & grounded', 'emoji' => '🌿',
            'desc' => 'A field journal: a vine that grows as you scroll, herbarium sheets, seed packets and falling leaves.',
            'palette' => 'sage', 'font' => 'fraunces-manrope', 'radius' => 22, 'frame' => 'blob',
            'effects' => ['leaves' => true],
        ],
        'festive' => [
            'label' => 'Festive', 'mood' => 'Bright & celebratory', 'emoji' => '🪔',
            'desc' => 'Marigold garlands, lamps visitors can light and an album in arches — made for Tihar, Dashain and every celebration.',
            'palette' => 'marigold', 'font' => 'fraunces-nunito', 'radius' => 18, 'frame' => 'arch',
            'effects' => ['diyas' => true, 'petals' => true],
        ],
        'golden' => [
            'label' => 'Golden Hour', 'mood' => 'Warm & romantic', 'emoji' => '🌅',
            'desc' => 'One evening: the sky turns from afternoon to night as you scroll, with a sliding row of prints and postcards.',
            'palette' => 'sunset', 'font' => 'cormorant-jost', 'radius' => 14, 'frame' => 'soft',
            'effects' => ['sunrays' => true, 'grain' => true],
        ],
        'minimal' => [
            'label' => 'Minimal', 'mood' => 'Clean & modern', 'emoji' => '🤍',
            'desc' => 'One quiet column: words first, the gallery as an index with photo previews, hairline rules.',
            'palette' => 'mono', 'font' => 'jost-manrope', 'radius' => 0, 'frame' => 'rect',
            'effects' => [],
        ],
    ];

    public const EFFECTS = [
        'petals' => 'Falling petals', 'hearts' => 'Floating hearts', 'sparkles' => 'Sparkle cursor trail',
        'twinkle' => 'Twinkling stars', 'grain' => 'Film grain', 'jewel' => '3D glass jewel',
        'cursor' => 'Custom cursor', 'doodles' => 'Hand-drawn doodles', 'spotlight' => 'Spotlight follows cursor',
        'marquee' => 'Moving headline ribbon', 'leaves' => 'Falling leaves', 'diyas' => 'Glowing diyos & embers',
        'sunrays' => 'Sun glow & light leaks',
    ];

    public const PALETTES = [
        'strawberry'    => ['label' => 'Strawberry milk', 'bg' => '#FFF5F8', 'surface' => '#FFFFFF', 'ink' => '#4A2B38', 'muted' => '#9A6F81', 'accent' => '#EC5F92', 'accent2' => '#B39BF0'],
        'peach'         => ['label' => 'Peach fizz',      'bg' => '#FFF6EF', 'surface' => '#FFFFFF', 'ink' => '#4B2E2A', 'muted' => '#9E776C', 'accent' => '#F47A5B', 'accent2' => '#FFBE5C'],
        'lavender'      => ['label' => 'Lavender haze',   'bg' => '#F7F4FF', 'surface' => '#FFFFFF', 'ink' => '#35294F', 'muted' => '#857AA4', 'accent' => '#8F6FE6', 'accent2' => '#F294C0'],
        'mint'          => ['label' => 'Mint macaron',    'bg' => '#F1FBF6', 'surface' => '#FFFFFF', 'ink' => '#21403A', 'muted' => '#6A8F86', 'accent' => '#2FA98D', 'accent2' => '#F4A0B2'],
        'sky'           => ['label' => 'Sky blush',       'bg' => '#F3F8FF', 'surface' => '#FFFFFF', 'ink' => '#243452', 'muted' => '#7085A6', 'accent' => '#4F86EC', 'accent2' => '#F297BF'],
        'champagne'     => ['label' => 'Champagne',       'bg' => '#F7F3ED', 'surface' => '#E9DFD2', 'ink' => '#241D1B', 'muted' => '#5E5450', 'accent' => '#763C49', 'accent2' => '#C49A9B'],
        'paper'         => ['label' => 'Paper & ink',     'bg' => '#F5EEE2', 'surface' => '#FFFDF8', 'ink' => '#3A2F2A', 'muted' => '#87766A', 'accent' => '#D4566D', 'accent2' => '#5F9BB2'],
        'noir-gold'     => ['label' => 'Noir gold',       'bg' => '#121114', 'surface' => '#1D1B20', 'ink' => '#F3ECE2', 'muted' => '#A89F93', 'accent' => '#D9B36F', 'accent2' => '#C4737F'],
        'midnight-rose' => ['label' => 'Midnight rose',   'bg' => '#1A1220', 'surface' => '#26192E', 'ink' => '#FAEAF1', 'muted' => '#B79DB1', 'accent' => '#F27DA8', 'accent2' => '#A68BF1'],
        'cherry'        => ['label' => 'Cherry cola',     'bg' => '#FBF7F2', 'surface' => '#FFFFFF', 'ink' => '#1B1415', 'muted' => '#776966', 'accent' => '#C8102E', 'accent2' => '#E7B3A2'],
        'sage'          => ['label' => 'Sage & linen',    'bg' => '#F3F0E6', 'surface' => '#FFFDF7', 'ink' => '#26342A', 'muted' => '#6C7A68', 'accent' => '#4E7B54', 'accent2' => '#C67B4E'],
        'marigold'      => ['label' => 'Marigold',        'bg' => '#FFF6E5', 'surface' => '#FFFFFF', 'ink' => '#3C1A0D', 'muted' => '#8B5A3C', 'accent' => '#E35D0A', 'accent2' => '#B0175F'],
        'sunset'        => ['label' => 'Sunset',          'bg' => '#FFF3EA', 'surface' => '#FFFFFF', 'ink' => '#3A231F', 'muted' => '#93695B', 'accent' => '#D45F46', 'accent2' => '#E8A13A'],
        'mono'          => ['label' => 'Ink & paper',     'bg' => '#FFFFFF', 'surface' => '#F4F4F1', 'ink' => '#141414', 'muted' => '#6B6B6B', 'accent' => '#141414', 'accent2' => '#B59F82'],
        'forest-night'  => ['label' => 'Forest night',    'bg' => '#131A15', 'surface' => '#1C2520', 'ink' => '#EDEFE6', 'muted' => '#9DAA9B', 'accent' => '#8DBA7F', 'accent2' => '#E0A36F'],
    ];

    public const FONTS = [
        'fraunces-nunito'  => ['label' => 'Fraunces + Nunito — soft & sweet', 'display' => 'Fraunces', 'body' => 'Nunito', 'script' => 'Dancing Script'],
        'cormorant-jost'   => ['label' => 'Cormorant + Jost — elegant', 'display' => 'Cormorant Garamond', 'body' => 'Jost', 'script' => 'Dancing Script'],
        'caveat-quicksand' => ['label' => 'Caveat + Quicksand — handwritten', 'display' => 'Caveat', 'body' => 'Quicksand', 'script' => 'Caveat'],
        'bodoni-manrope'   => ['label' => 'Bodoni Moda + Manrope — high fashion', 'display' => 'Bodoni Moda', 'body' => 'Manrope', 'script' => 'Dancing Script'],
        'fraunces-manrope' => ['label' => 'Fraunces + Manrope — modern & warm', 'display' => 'Fraunces', 'body' => 'Manrope', 'script' => 'Dancing Script'],
        'jost-manrope'     => ['label' => 'Jost + Manrope — clean & modern', 'display' => 'Jost', 'body' => 'Manrope', 'script' => 'Dancing Script'],
    ];

    /** family => [[file, style, weight-range], …] — all self-hosted under assets/fonts. */
    private const FONT_FILES = [
        'Fraunces'           => [['fraunces-latin-full-normal.woff2', 'normal', '100 900'], ['fraunces-latin-wght-italic.woff2', 'italic', '100 900']],
        'Nunito'             => [['nunito-latin-wght-normal.woff2', 'normal', '200 1000']],
        'Cormorant Garamond' => [
            ['cormorant-garamond-latin-300-normal.woff2', 'normal', '300'], ['cormorant-garamond-latin-300-italic.woff2', 'italic', '300'],
            ['cormorant-garamond-latin-400-normal.woff2', 'normal', '400'], ['cormorant-garamond-latin-400-italic.woff2', 'italic', '400'],
            ['cormorant-garamond-latin-500-normal.woff2', 'normal', '500'], ['cormorant-garamond-latin-500-italic.woff2', 'italic', '500'],
        ],
        'Jost'               => [['jost-latin-300-normal.woff2', 'normal', '300'], ['jost-latin-400-normal.woff2', 'normal', '400'], ['jost-latin-500-normal.woff2', 'normal', '500']],
        'Caveat'             => [['caveat-latin-wght-normal.woff2', 'normal', '400 700']],
        'Quicksand'          => [['quicksand-latin-wght-normal.woff2', 'normal', '300 700']],
        'Bodoni Moda'        => [['bodoni-moda-latin-wght-normal.woff2', 'normal', '400 900'], ['bodoni-moda-latin-wght-italic.woff2', 'italic', '400 900']],
        'Manrope'            => [['manrope-latin-wght-normal.woff2', 'normal', '200 800']],
        'Dancing Script'     => [['dancing-script-latin-wght-normal.woff2', 'normal', '400 700']],
    ];

    private const FALLBACKS = [
        'Fraunces' => 'Georgia, "Times New Roman", serif', 'Cormorant Garamond' => 'Garamond, "Times New Roman", serif',
        'Bodoni Moda' => 'Didot, "Bodoni 72", Georgia, serif', 'Caveat' => '"Segoe Print", "Bradley Hand", cursive',
        'Dancing Script' => '"Brush Script MT", cursive', 'Nunito' => 'ui-rounded, "Segoe UI", system-ui, sans-serif',
        'Jost' => 'Futura, "Avenir Next", system-ui, sans-serif', 'Quicksand' => 'ui-rounded, "Segoe UI", system-ui, sans-serif',
        'Manrope' => '"Segoe UI", system-ui, sans-serif',
    ];

    public const FRAMES = ['rect' => 'Rectangle', 'soft' => 'Soft corners', 'arch' => 'Arch', 'circle' => 'Circle', 'blob' => 'Blob', 'heart' => 'Heart'];

    public static function exists(string $name): bool
    {
        return isset(self::TEMPLATES[$name]);
    }

    /**
     * Which mood to render: admin preview → the visitor's pick on this visit (?mood=, when the
     * picker is on) → a scheduled theme → the visitor's saved pick → the default.
     */
    public static function resolve(array $site, ?string $preview = null): string
    {
        if ($preview !== null && self::exists($preview)) {
            return $preview;
        }
        $design = (array) ($site['design'] ?? []);
        $default = (string) ($design['template'] ?? 'blossom');
        $default = self::exists($default) ? $default : 'blossom';
        $switcher = !empty($design['moodSwitcher']);
        $offered = self::offered($design);
        $asked = (string) ($_GET['mood'] ?? '');
        if ($switcher && $asked !== '' && in_array($asked, $offered, true)) {
            if (!headers_sent()) {
                setcookie('yd_mood', $asked, ['expires' => time() + 86400 * 60, 'path' => '/', 'samesite' => 'Lax', 'secure' => Http::isHttps()]);
            }
            return $asked;
        }
        $rule = self::scheduled($design);
        if ($rule !== null) {
            return (string) $rule['template'];
        }
        $cookie = (string) ($_COOKIE['yd_mood'] ?? '');
        return $switcher && in_array($cookie, $offered, true) ? $cookie : $default;
    }

    /** Picture spots each theme may fill with its own photo (the gallery stays shared). */
    public const PHOTO_SPOTS = [
        'hero'         => 'Main photo (top of the page)',
        'aboutMain'    => 'About photo',
        'aboutSupport' => 'Small about photo',
        'story'        => 'Story photo',
    ];

    /**
     * The site's picture spots for one theme: its own photos where it has them, otherwise the
     * shared ones from the Photos page. $draft holds the dashboard's unsaved picks (preview only).
     */
    public static function slots(array $site, string $template, ?array $draft = null): array
    {
        $slots = (array) ($site['slots'] ?? []);
        $own = (array) ($site['design']['photos'][$template] ?? []);
        if ($draft !== null && isset($draft['photos']) && is_array($draft['photos'])) {
            $own = $draft['photos'];
        }
        $pool = (array) ($site['pool'] ?? []);
        foreach (array_keys(self::PHOTO_SPOTS) as $spot) {
            $uid = (string) ($own[$spot] ?? '');
            if ($uid !== '' && isset($pool[$uid])) {
                $slots[$spot] = $pool[$uid];
            }
        }
        return $slots;
    }

    /** Themes visitors may pick with the theme button: all of them except those the admin turned off. */
    public static function offered(array $design): array
    {
        $hidden = array_map('strval', (array) ($design['hidden'] ?? []));
        return array_values(array_filter(array_keys(self::TEMPLATES), static fn (string $id): bool => !in_array($id, $hidden, true)));
    }

    /**
     * What the visitor's theme button lists: the offered themes plus the one showing now (so there
     * is always a way back). Empty when the button is off or there is nothing else to choose.
     */
    public static function picker(array $design, string $current): array
    {
        if (empty($design['moodSwitcher'])) {
            return [];
        }
        $ids = self::offered($design);
        $list = array_values(array_filter(self::catalogue(), static fn (array $m): bool => $m['id'] === $current || in_array($m['id'], $ids, true)));
        return count($list) >= 2 ? $list : [];
    }

    /** The schedule rule that applies at $now (the first enabled match wins), or null. */
    public static function scheduled(array $design, ?DateTimeImmutable $now = null): ?array
    {
        $now ??= new DateTimeImmutable('now');
        foreach ((array) ($design['schedule'] ?? []) as $rule) {
            if (is_array($rule) && !empty($rule['enabled']) && self::exists((string) ($rule['template'] ?? '')) && self::ruleMatches($rule, $now)) {
                return $rule;
            }
        }
        return null;
    }

    /**
     * A rule matches when every part it sets matches: a date range (optionally every year,
     * also across New Year), weekdays (1 = Monday … 7 = Sunday) and a daily time window
     * (which may run past midnight, e.g. 19:00–06:00).
     */
    public static function ruleMatches(array $r, DateTimeImmutable $now): bool
    {
        $from = (string) ($r['from'] ?? '');
        $to = (string) ($r['to'] ?? '');
        if ($from !== '' || $to !== '') {
            if (!empty($r['yearly'])) {
                $day = $now->format('m-d');
                $f = $from !== '' ? substr($from, 5) : '01-01';
                $t = $to !== '' ? substr($to, 5) : '12-31';
                $inRange = $f <= $t ? ($day >= $f && $day <= $t) : ($day >= $f || $day <= $t);
            } else {
                $day = $now->format('Y-m-d');
                $inRange = ($from === '' || $day >= $from) && ($to === '' || $day <= $to);
            }
            if (!$inRange) {
                return false;
            }
        }
        $days = array_map('intval', (array) ($r['days'] ?? []));
        if ($days !== [] && !in_array((int) $now->format('N'), $days, true)) {
            return false;
        }
        $start = (string) ($r['start'] ?? '');
        $end = (string) ($r['end'] ?? '');
        if ($start !== '' || $end !== '') {
            $time = $now->format('H:i');
            $s = $start !== '' ? $start : '00:00';
            $e = $end !== '' ? $end : '24:00';
            if (!($s <= $e ? ($time >= $s && $time < $e) : ($time >= $s || $time < $e))) {
                return false;
            }
        }
        return true;
    }

    /** Plain-language summary of a rule for the dashboard. */
    public static function describeRule(array $r): string
    {
        $parts = [];
        $fmt = static fn (string $d, bool $yearly) => $d === '' ? '' : date($yearly ? 'j M' : 'j M Y', (int) strtotime($d));
        $from = $fmt((string) ($r['from'] ?? ''), !empty($r['yearly']));
        $to = $fmt((string) ($r['to'] ?? ''), !empty($r['yearly']));
        if ($from !== '' || $to !== '') {
            $parts[] = ($from !== '' ? $from : '…') . ($to !== '' && $to !== $from ? ' – ' . $to : '') . (!empty($r['yearly']) ? ', every year' : '');
        }
        $names = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
        $days = array_map('intval', (array) ($r['days'] ?? []));
        if ($days !== []) {
            $parts[] = implode(', ', array_map(static fn ($d) => $names[$d] ?? '', $days));
        }
        if (($r['start'] ?? '') !== '' || ($r['end'] ?? '') !== '') {
            $parts[] = (($r['start'] ?? '') ?: '00:00') . '–' . (($r['end'] ?? '') ?: '24:00');
        }
        return $parts ? implode(' · ', $parts) : 'always';
    }

    /** The full look for a mood: template defaults + saved overrides (+ an unsaved draft). */
    public static function look(array $site, string $template, ?array $draft = null): array
    {
        $base = self::TEMPLATES[$template] ?? self::TEMPLATES['blossom'];
        $paletteId = $base['palette'];
        $look = [
            'template' => $template,
            'paletteId' => $paletteId,
            'colors' => array_diff_key(self::PALETTES[$paletteId], ['label' => 1]),
            'radius' => (int) $base['radius'],
            'frame' => $base['frame'],
            'font' => $base['font'],
            'effects' => $base['effects'],
            'motion' => (string) ($site['design']['motion'] ?? 'full'),
        ];
        $saved = (array) ($site['design']['templates'][$template] ?? []);
        if ($draft !== null) {
            $saved = deep_merge($saved, $draft);
        }
        if (isset($saved['paletteId'], self::PALETTES[$saved['paletteId']])) {
            $look['paletteId'] = $saved['paletteId'];
            $look['colors'] = array_diff_key(self::PALETTES[$saved['paletteId']], ['label' => 1]);
        }
        foreach ((array) ($saved['colors'] ?? []) as $k => $v) {
            if (isset($look['colors'][$k]) && is_hex_color($v)) {
                $look['colors'][$k] = strtoupper($v);
            }
        }
        if (isset($saved['radius'])) {
            $look['radius'] = max(0, min(48, (int) $saved['radius']));
        }
        if (isset($saved['frame'], self::FRAMES[$saved['frame']])) {
            $look['frame'] = $saved['frame'];
        }
        if (isset($saved['font'], self::FONTS[$saved['font']])) {
            $look['font'] = $saved['font'];
        }
        foreach ((array) ($saved['effects'] ?? []) as $k => $v) {
            if (isset(self::EFFECTS[$k])) {
                $look['effects'][$k] = (bool) $v;
            }
        }
        if (isset($draft['motion']) && in_array($draft['motion'], ['full', 'calm', 'off'], true)) {
            $look['motion'] = $draft['motion'];
        }
        return $look;
    }

    /** <style> contents: @font-face for the chosen fonts + the design tokens. */
    public static function css(array $look, bool $allFonts = false): string
    {
        $font = self::FONTS[$look['font']] ?? self::FONTS['fraunces-nunito'];
        $families = $allFonts ? array_keys(self::FONT_FILES) : array_unique([$font['display'], $font['body'], $font['script']]);
        $css = self::fontFaces($families);
        $c = $look['colors'];
        $dark = self::luminance($c['bg']) < 0.25;
        $css .= ':root{'
            . '--bg:' . $c['bg'] . ';--surface:' . $c['surface'] . ';--ink:' . $c['ink'] . ';--muted:' . $c['muted'] . ';'
            . '--accent:' . $c['accent'] . ';--accent-2:' . $c['accent2'] . ';'
            . '--accent-ink:' . (self::luminance($c['accent']) > 0.42 ? '#1b1416' : '#ffffff') . ';'
            . '--line:color-mix(in srgb,var(--ink) 13%,transparent);'
            . '--soft:color-mix(in srgb,var(--accent) 12%,var(--bg));'
            . '--radius:' . (int) $look['radius'] . 'px;'
            . '--font-display:"' . $font['display'] . '",' . self::FALLBACKS[$font['display']] . ';'
            . '--font-body:"' . $font['body'] . '",' . self::FALLBACKS[$font['body']] . ';'
            . '--font-script:"' . $font['script'] . '",' . self::FALLBACKS[$font['script']] . ';'
            . 'color-scheme:' . ($dark ? 'dark' : 'light') . ';}';
        return $css;
    }

    public static function fontFaces(array $families): string
    {
        $css = '';
        foreach ($families as $family) {
            foreach (self::FONT_FILES[$family] ?? [] as [$file, $style, $weight]) {
                $css .= '@font-face{font-family:"' . $family . '";font-style:' . $style . ';font-weight:' . $weight
                    . ';font-display:swap;src:url("' . asset('assets/fonts/' . $file) . '") format("woff2");}';
            }
        }
        return $css;
    }

    /** The two most important font files, for <link rel="preload">. */
    public static function preloads(array $look): array
    {
        $font = self::FONTS[$look['font']] ?? self::FONTS['fraunces-nunito'];
        $out = [];
        foreach ([$font['display'], $font['body']] as $family) {
            $first = self::FONT_FILES[$family][0][0] ?? null;
            if ($first) {
                $out[] = asset('assets/fonts/' . $first);
            }
        }
        return array_values(array_unique($out));
    }

    public static function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return 1.0;
        }
        $rgb = array_map(static function ($i) use ($hex) {
            $v = hexdec(substr($hex, $i, 2)) / 255;
            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, [0, 2, 4]);
        return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
    }

    /** Mood list for the visitor picker and the dashboard. */
    public static function catalogue(): array
    {
        $out = [];
        foreach (self::TEMPLATES as $id => $t) {
            $p = self::PALETTES[$t['palette']];
            $out[] = ['id' => $id, 'label' => $t['label'], 'mood' => $t['mood'], 'emoji' => $t['emoji'], 'desc' => $t['desc'], 'swatch' => [$p['bg'], $p['accent'], $p['accent2'], $p['ink']]];
        }
        return $out;
    }
}
