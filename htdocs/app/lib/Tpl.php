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
