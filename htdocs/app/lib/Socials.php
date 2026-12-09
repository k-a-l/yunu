<?php
/** Social links: platforms we have icons for, plus CRUD for the dashboard. */
defined('YD') || exit;

final class Socials
{
    public const PLATFORMS = [
        'instagram' => 'Instagram',
        'tiktok'    => 'TikTok',
        'facebook'  => 'Facebook',
        'youtube'   => 'YouTube',
        'x'         => 'X (Twitter)',
        'threads'   => 'Threads',
        'pinterest' => 'Pinterest',
        'snapchat'  => 'Snapchat',
        'whatsapp'  => 'WhatsApp',
        'telegram'  => 'Telegram',
        'spotify'   => 'Spotify',
        'linkedin'  => 'LinkedIn',
        'email'     => 'Email',
        'link'      => 'Website / other',
    ];

    public static function platform(string $platform): string
    {
        return isset(self::PLATFORMS[$platform]) ? $platform : 'link';
    }

    public static function all(): array
    {
        return Db::all('SELECT * FROM {socials} ORDER BY sort_order ASC, id ASC');
    }

    /** @return array{0:?int,1:?string} [id, error] */
    public static function save(array $in, int $id = 0): array
    {
        $platform = self::platform((string) ($in['platform'] ?? 'link'));
        $url = trim((string) ($in['url'] ?? ''));
        if ($platform === 'email' && $url !== '' && !str_starts_with($url, 'mailto:') && filter_var($url, FILTER_VALIDATE_EMAIL)) {
            $url = 'mailto:' . $url;
        }
        $url = clean_url($url);
        if ($url === '') {
            return [null, 'Please enter a full link starting with https:// (or an email address).'];
        }
        $data = [
            'platform' => $platform,
            'label'    => clean_text($in['label'] ?? self::PLATFORMS[$platform], 80) ?: self::PLATFORMS[$platform],
            'handle'   => clean_text($in['handle'] ?? '', 120),
            'url'      => $url,
            'line'     => clean_text($in['line'] ?? '', 190),
            'featured' => !empty($in['featured']) ? 1 : 0,
            'visible'  => array_key_exists('visible', $in) ? (!empty($in['visible']) ? 1 : 0) : 1,
            'updated_at' => time(),
        ];
        if ($data['featured']) {
            Db::query('UPDATE {socials} SET featured = 0');
        }
        if ($id > 0) {
            Db::update('socials', $data, 'id = :id', ['id' => $id]);
            return [$id, null];
        }
        $data['created_at'] = time();
        $data['sort_order'] = (int) Db::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM {socials}');
        return [Db::insert('socials', $data), null];
    }

    public static function delete(int $id): void
    {
        Db::query('DELETE FROM {socials} WHERE id = ?', [$id]);
    }

    public static function reorder(array $ids): void
    {
        $order = 1;
        foreach ($ids as $id) {
            Db::query('UPDATE {socials} SET sort_order = ? WHERE id = ?', [$order++, (int) $id]);
        }
    }
}
