<?php
/**
 * Settings + the public snapshot.
 *
 * Visitors never touch MySQL: the public site renders from storage/cache/site.php, a PHP
 * array rebuilt whenever the dashboard saves something. If the database is unreachable the
 * last snapshot keeps the site online; with no snapshot at all the built-in defaults render.
 */
defined('YD') || exit;

final class Store
{
    private const CACHE = YD_STORAGE . '/cache/site.php';
    /** After a failed connection, visitors skip MySQL for a minute instead of each waiting on it. */
    private const DB_PAUSE = YD_STORAGE . '/cache/db-pause.php';
    private const DB_PAUSE_SECONDS = 60;
    private static ?array $settings = null;
    private static ?array $defaults = null;

    public static function defaults(): array
    {
        return self::$defaults ??= require YD_APP . '/seed/defaults.php';
    }

    /** All settings, merged over defaults so new keys always exist. */
    public static function settings(): array
    {
        if (self::$settings !== null) {
            return self::$settings;
        }
        $settings = self::defaults()['settings'];
        foreach (Db::all('SELECT k, v FROM {settings}') as $row) {
            $value = json_decode((string) $row['v'], true);
            if ($row['k'] === 'schema_version' || $value === null) {
                continue;
            }
            $base = $settings[$row['k']] ?? null;
            $settings[$row['k']] = is_array($value) && !array_is_list($value) && is_array($base) && !array_is_list($base)
                ? deep_merge($base, $value)
                : $value;
        }
        return self::$settings = $settings;
    }

    public static function get(string $key, $default = null)
    {
        return self::settings()[$key] ?? $default;
    }

    public static function set(string $key, $value): void
    {
        Db::upsert('settings', 'k', [
            'k' => $key,
            'v' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => time(),
        ]);
        self::$settings = null;
    }

    /** Public data for rendering — from cache, then database, then defaults. */
    public static function snapshot(): array
    {
        $cached = php_store_read(self::CACHE);
        if (is_array($cached) && ($cached['_schema'] ?? 0) === YD_SCHEMA && ($cached['_app'] ?? '') === YD_VERSION) {
            return $cached;
        }
        $pause = php_store_read(self::DB_PAUSE);
        $paused = is_array($pause) && (int) ($pause['until'] ?? 0) > time();
        if (!$paused && Db::configured()) {
            if (Db::available()) {
                try {
                    Schema::ensure();
                    return self::rebuild();
                } catch (Throwable $e) {
                    yd_log('error', 'snapshot rebuild failed: ' . $e->getMessage());
                }
            } else {
                php_store_write(self::DB_PAUSE, ['until' => time() + self::DB_PAUSE_SECONDS]);
                yd_log('warning', 'database unreachable, public pages use the built-in content: ' . Db::lastError());
            }
        }
        if (is_array($cached)) {
            return $cached; // stale but better than nothing
        }
        return self::build(self::defaults()['settings'], self::defaults()['photos'], self::defaults()['socials'], false);
    }

    public static function rebuild(): array
    {
        self::$settings = null;
        $photos = Db::all('SELECT * FROM {photos} ORDER BY sort_order ASC, id ASC');
        $socials = Db::all('SELECT * FROM {socials} ORDER BY sort_order ASC, id ASC');
        $snapshot = self::build(self::settings(), $photos, $socials, true);
        if (!php_store_write(self::CACHE, $snapshot)) {
            yd_log('warning', 'Could not write storage/cache/site.php — check folder permissions.');
        }
        Likes::rebuild();
        return $snapshot;
    }

    /** Turn raw rows + settings into the shape templates expect. */
    public static function build(array $settings, array $photoRows, array $socialRows, bool $fromDb): array
    {
        $photos = [];   // the gallery
        $byUid = [];    // every photo a picture spot may use (gallery + "spots only")
        foreach ($photoRows as $row) {
            $visible = (int) ($row['visible'] ?? 1);
            if ($visible !== 1 && $visible !== 2) {
                continue;
            }
            $photo = Photos::present($row);
            if ($photo === null) {
                continue;
            }
            $byUid[$photo['uid']] = $photo;
            if ($visible === 1) {
                $photos[] = $photo;
            }
        }

        $slotsCfg = (array) ($settings['slots'] ?? []);
        $pick = static function ($uid, int $fallbackIndex) use ($byUid, $photos) {
            if (is_string($uid) && isset($byUid[$uid])) {
                return $byUid[$uid];
            }
            return $photos[$fallbackIndex] ?? ($photos[0] ?? null);
        };
        $slots = [
            'hero'         => $pick($slotsCfg['hero'] ?? null, 0),
            'aboutMain'    => $pick($slotsCfg['aboutMain'] ?? null, 1),
            'aboutSupport' => $pick($slotsCfg['aboutSupport'] ?? null, 2),
            'story'        => $pick($slotsCfg['story'] ?? null, 3),
            'craft'        => [],
        ];
        foreach ([0, 1, 2] as $i) {
            $slots['craft'][$i] = $pick(($slotsCfg['craft'][$i] ?? null), ($i + 4) % max(1, count($photos)));
        }

        $socials = [];
        foreach ($socialRows as $row) {
            if ((int) ($row['visible'] ?? 1) !== 1 || clean_url($row['url'] ?? '') === '') {
                continue;
            }
            $socials[] = [
                'id'       => (int) ($row['id'] ?? 0),
                'platform' => Socials::platform((string) ($row['platform'] ?? 'link')),
                'label'    => (string) ($row['label'] ?? ''),
                'handle'   => (string) ($row['handle'] ?? ''),
                'url'      => (string) $row['url'],
                'line'     => (string) ($row['line'] ?? ''),
                'featured' => (int) ($row['featured'] ?? 0) === 1,
            ];
        }

        $usedTags = [];
        foreach ($photos as $p) {
            foreach ($p['tags'] as $t) {
                $usedTags[$t] = true;
            }
        }
        $categories = array_values(array_filter(
            (array) ($settings['categories'] ?? []),
            static fn ($c) => isset($c['id'], $usedTags[$c['id']])
        ));

        $companion = (array) ($settings['companion'] ?? []);
        $snapshot = [
            '_schema'     => YD_SCHEMA,
            '_app'        => YD_VERSION,
            'fromDb'      => $fromDb,
            'updated'     => time(),
            'identity'    => (array) ($settings['identity'] ?? []),
            'content'     => (array) ($settings['content'] ?? []),
            'seo'         => (array) ($settings['seo'] ?? []),
            'design'      => (array) ($settings['design'] ?? []),
            'protection'  => (array) ($settings['protection'] ?? []),
            'crawlers'    => (array) ($settings['crawlers'] ?? []),
            'securitytxt' => (array) ($settings['securitytxt'] ?? []),
            'notes'       => (array) ($settings['notes'] ?? []),
            'pwa'         => (array) ($settings['pwa'] ?? []),
            'likes'       => (array) ($settings['likes'] ?? []),
            'contact'     => (array) ($settings['contact'] ?? []),
            'collabs'     => $fromDb ? Collabs::forSnapshot($settings) : ['settings' => Collabs::settings(['collabs' => (array) ($settings['collabs'] ?? [])]), 'brands' => []],
            'categories'  => $categories,
            'photos'      => $photos,
            'slots'       => $slots,
            'pool'        => $byUid,
            'socials'     => $socials,
            'companion'   => Companion::publicConfig($companion),
        ];
        $snapshot['companion']['knowledge'] = Companion::knowledge($snapshot, (string) ($companion['knowledge'] ?? ''));
        $snapshot['companion']['system'] = Companion::systemPrompt($snapshot);
        $snapshot['version'] = substr(md5(serialize($snapshot)), 0, 12);
        return $snapshot;
    }

    public static function forget(): void
    {
        @unlink(self::DB_PAUSE);
        @unlink(self::CACHE);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate(self::CACHE, true);
        }
    }
}
