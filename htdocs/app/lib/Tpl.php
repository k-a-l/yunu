<?php
/** Helpers used inside public templates. */
defined('YD') || exit;

final class Tpl
{
    /**
     * Responsive, protected photo: <picture> with WebP + JPEG srcsets, focal point and a
     * blurred placeholder. Wrapped in .ph so the copy-protection shield can sit on top.
     */
    public static function photo(?array $p, string $sizes = '100vw', array $o = []): string
    {
        $class = trim('ph ' . ($o['class'] ?? ''));
        if ($p === null) {
            return '<div class="' . e($class) . ' ph--empty" aria-hidden="true"></div>';
        }
        $eager = !empty($o['eager']);
        $alt = array_key_exists('alt', $o) ? (string) $o['alt'] : $p['alt'];
        $style = '--ph:' . $p['color'] . ';' . ($p['lqip'] !== '' ? '--lqip:url(' . $p['lqip'] . ');' : '') . ($o['style'] ?? '');
        $img = '<img src="' . e($p['src']) . '" srcset="' . e($p['srcset']) . '" sizes="' . e($sizes) . '"'
            . ' width="' . $p['w'] . '" height="' . $p['h'] . '" alt="' . e($alt) . '"'
            . ' loading="' . ($eager ? 'eager' : 'lazy') . '" decoding="async" draggable="false"'
            . ($eager ? ' fetchpriority="high"' : '')
            . ' style="object-position:' . e($p['focus']) . '">';
        $source = $p['webp'] !== '' ? '<source type="image/webp" srcset="' . e($p['webp']) . '" sizes="' . e($sizes) . '">' : '';
        $attrs = '';
        foreach ((array) ($o['attrs'] ?? []) as $k => $v) {
            $attrs .= ' ' . e($k) . '="' . e($v) . '"';
        }
        return '<div class="' . e($class) . '" style="' . e($style) . '"' . $attrs . '><picture>' . $source . $img . '</picture></div>';
    }

    public static function icon(string $id, string $class = ''): string
    {
        return '<svg class="ico' . ($class !== '' ? ' ' . e($class) : '') . '" aria-hidden="true" focusable="false"><use href="#i-' . e($id) . '"/></svg>';
    }

    /**
     * A heart button: "site" for the whole site, "p:<uid>" for a photo. The count comes from the
     * likes cache; site.js keeps it live. Nothing when likes are switched off.
     */
    public static function like(array $site, string $k, string $label, string $class = '', string $text = ''): string
    {
        $cfg = Likes::settings($site);
        if (!Likes::on($k, $site)) {
            return '';
        }
        $n = Likes::count($k);
        return '<button class="yd-like' . ($class !== '' ? ' ' . e($class) : '') . '" type="button" data-yd-like="' . e($k) . '" aria-pressed="false" aria-label="' . e($label) . '">'
            . '<span class="yd-like__heart">' . self::icon('heart') . self::icon('heart-line', 'yd-like__line') . '</span>'
            . ($text !== '' ? '<span class="yd-like__text">' . e($text) . '</span>' : '')
            . ($cfg['showCounts'] ? '<span class="yd-like__n" data-yd-like-n>' . e(self::short($n)) . '</span>' : '')
            . '</button>';
    }

    /** 1234 → "1.2k", 25000 → "25k". */
    public static function short(int $n): string
    {
        if ($n < 1000) {
            return (string) $n;
        }
        $v = $n / 1000;
        return ($v < 10 ? rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.') : (string) floor($v)) . 'k';
    }

    /**
     * One gallery photo: the tap target (opens the viewer, double-tap likes), its heart and a caption.
     * Options: class, sizes, style, caption (HTML; false = none), like (extra class for the heart),
     * inner (HTML added inside, e.g. tape), reveal (default true), photoClass.
     */
    public static function shot(array $site, array $p, int $i, array $o = []): string
    {
        $caption = $o['caption'] ?? ('<strong>' . e($p['title']) . '</strong>' . ($p['meta'] !== '' ? '<span>' . e($p['meta']) . '</span>' : ''));
        return '<figure class="yd-gitem' . (isset($o['class']) ? ' ' . e($o['class']) : '') . '" data-photo="' . $i . '" data-tags="' . e(implode(' ', $p['tags'])) . '"'
            . ' tabindex="0" role="button" aria-label="Open photo: ' . e($p['title']) . '"' . (($o['reveal'] ?? true) ? ' data-reveal' : '')
            . (isset($o['style']) ? ' style="' . e($o['style']) . '"' : '') . '>'
            . ($o['inner'] ?? '')
            . self::photo($p, $o['sizes'] ?? '(max-width: 700px) 92vw, 33vw', ['class' => $o['photoClass'] ?? '', 'style' => $o['photoStyle'] ?? ''])
            . self::like($site, 'p:' . $p['uid'], 'Like “' . $p['title'] . '”', 'yd-like--photo' . (isset($o['like']) ? ' ' . $o['like'] : ''))
            . ($caption !== false ? '<figcaption>' . $caption . '</figcaption>' : '')
            . '</figure>';
    }

    /** A social profile's QR code with Copy / Save QR buttons. */
    public static function qr(array $soc, string $class = '', bool $iconsOnly = false): string
    {
        $copy = $iconsOnly ? self::icon('copy') : self::icon('copy') . ' Copy';
        $save = $iconsOnly ? self::icon('download') : self::icon('download') . ' Save QR';
        return '<div class="yd-qr' . ($class !== '' ? ' ' . e($class) : '') . '" data-yd-qr="' . e($soc['url']) . '" data-label="QR code for ' . e($soc['label']) . '"></div>'
            . '<div class="yd-qrtools"><button class="yd-mini" type="button" data-yd-copy="' . e($soc['url']) . '"' . ($iconsOnly ? ' aria-label="Copy the ' . e($soc['label']) . ' link"' : '') . '>' . $copy . '</button>'
            . '<button class="yd-mini" type="button" data-yd-qr-download="' . e($soc['url']) . '" data-name="' . e($soc['label']) . '"' . ($iconsOnly ? ' aria-label="Save the ' . e($soc['label']) . ' QR code"' : '') . '>' . $save . '</button></div>';
    }

    /** Talk-to-the-chatbot button (only when it is on). */
    public static function talk(array $site, string $class = 'yd-btn', string $verb = 'Talk to'): string
    {
        if (empty($site['companion']['enabled'])) {
            return '';
        }
        return '<button class="' . e($class) . '" type="button" data-yd-talk>' . self::icon('talk') . '<span>' . e($verb . ' ' . $site['companion']['name']) . '</span></button>';
    }

    /** "Contact" button for a theme's menu: opens the shared contact panel. */
    public static function contactButton(string $class = '', string $text = 'Contact'): string
    {
        return '<button class="yd-contact-btn' . ($class !== '' ? ' ' . e($class) : '') . '" type="button" data-yd-contact-open aria-haspopup="dialog" aria-controls="yd-contact">'
            . self::icon('chat') . '<span>' . e($text) . '</span></button>';
    }

    /** Opening + closing external links safely. */
    public static function ext(string $url): string
    {
        return 'href="' . e($url) . '"' . (str_starts_with($url, 'http') ? ' target="_blank" rel="noopener noreferrer"' : '');
    }

    /** Data for the browser scripts (gallery, QR, chatbot, protection, moods). */
    public static function clientData(array $site, string $tpl, array $look, bool $preview): array
    {
        $photos = array_map(static fn ($p) => array_intersect_key($p, array_flip([
            'id', 'uid', 'title', 'caption', 'meta', 'alt', 'tags', 'src', 'full', 'srcset', 'webp', 'w', 'h', 'ratio', 'focus', 'lqip', 'color',
        ])), $site['photos']);
        $c = $site['companion'];
        return [
            'site' => [
                'name' => plain($site['identity']['displayName'] ?? ''),
                'first' => plain($site['identity']['firstName'] ?? ''),
                'url' => site_url(),
                'year' => (int) date('Y'),
            ],
            'template' => $tpl,
            'motion' => $look['motion'],
            'effects' => array_keys(array_filter($look['effects'])),
            'photos' => $photos,
            'categories' => $site['categories'],
            'socials' => $site['socials'],
            'companion' => $c['enabled'] ? $c : ['enabled' => false],
            'protection' => array_diff_key($site['protection'], ['watermark' => 1]),
            'moods' => $preview ? [] : Theme::picker((array) ($site['design'] ?? []), $tpl),
            'pwa' => [
                'on' => !empty($site['pwa']['enabled']),
                'install' => !empty($site['pwa']['enabled']) && !empty($site['pwa']['installButton']) && !$preview,
                'name' => app_names($site)[1],
            ],
            'likes' => Likes::settings($site)['enabled'] ? Likes::settings($site) + ['n' => Likes::counts(), 'endpoint' => '/api/like.php'] : null,
            'collabs' => Collabs::client($site, $preview, Collabs::forced()),
            'notes' => !empty($site['notes']['enabled']) ? [
                'endpoint' => '/api/note.php',
                'thanks' => plain($site['content']['note']['thanks'] ?? 'Thank you!'),
                'replyHint' => 'If ' . (plain($site['identity']['firstName'] ?? '') ?: 'the owner') . ' writes back, it will arrive at your email.',
            ] : null,
            'preview' => $preview,
            'assets' => [
                'qr' => asset('assets/js/qrcode.js'),
                'buddy' => asset('assets/js/buddy.js'),
            ],
        ];
    }

    public static function partial(string $name, array $vars = []): void
    {
        extract($vars, EXTR_SKIP);
        include YD_APP . '/templates/_shared/' . $name . '.php';
    }

    /**
     * The Collaborations section at one of its places. Every theme calls this at 'top' (before
     * the home screen), 'hero' (right after it), 'gallery' (after the photos) and 'end' (its own
     * spot); it shows only where the dashboard puts it. $args go to the partial (variant, lead…).
     */
    public static function collabs(array $site, string $slot, array $args = []): void
    {
        if (Collabs::place($site) !== $slot || !Collabs::has($site)) {
            return;
        }
        self::partial('collabs', ['site' => $site, 'slot' => $slot] + $args);
    }

    /** schema.org Person for search engines. */
    public static function jsonLd(array $site): string
    {
        $id = $site['identity'];
        return json_for_html([
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => plain($id['displayName'] ?? ''),
            'alternateName' => plain($id['alsoKnownAs'] ?? ''),
            'jobTitle' => plain(($id['roles'][0] ?? '')),
            'url' => site_url(),
            'image' => site_url((string) ($site['seo']['ogImage'] ?? '')),
            'sameAs' => array_values(array_map(static fn ($s) => $s['url'], array_filter($site['socials'], static fn ($s) => str_starts_with($s['url'], 'http')))),
        ]);
    }
}
