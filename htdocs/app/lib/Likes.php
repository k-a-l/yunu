<?php
/**
 * Likes: a heart on every photo ("p:<uid>") and one for the whole site ("site").
 * - Counts live in {counters} and are mirrored to storage/cache/likes.php, so public pages
 *   read them without touching the database.
 * - One like per visitor and item: {likes} keeps a hashed, random visitor id (cookie yd_v).
 * - The owner can set any count in the dashboard; new likes add to it.
 */
defined('YD') || exit;

final class Likes
{
    private const CACHE = YD_STORAGE . '/cache/likes.php';
    private static ?array $counts = null;

    /**
     * Settings with their defaults. Hearts on photos and the heart for the whole page switch on
     * and off separately ('enabled' = at least one of them); the numbers and the first-visit
     * hint have their own switches. Older saves only had 'enabled' for both kinds.
     */
    public static function settings(array $site): array
    {
        $l = (array) ($site['likes'] ?? []);
        $flag = static fn (string $k): bool => !array_key_exists($k, $l) || !empty($l[$k]);
        $all = $flag('enabled');
        $photos = $all && $flag('photos');
        $page = $all && $flag('site');
        return ['enabled' => $photos || $page, 'photos' => $photos, 'site' => $page, 'showCounts' => $flag('showCounts'), 'demo' => $photos && $flag('demo')];
    }

    /** Is this kind of heart switched on? ("site" or a photo key "p:…") */
    public static function on(string $k, array $site): bool
    {
        $cfg = self::settings($site);
        return $k === 'site' ? $cfg['site'] : (str_starts_with($k, 'p:') && $cfg['photos']);
    }

    /**
     * ['site' => n, 'p:uid' => n, …] from the cache file only, so public pages never wait for
     * the database. The file is rebuilt with the site snapshot, after every like and on saves.
     */
    public static function counts(): array
    {
        if (self::$counts !== null) {
            return self::$counts;
        }
        $cached = php_store_read(self::CACHE);
        return self::$counts = is_array($cached) ? $cached : [];
    }

    /** Changes whenever any count changes (part of the public page's ETag). */
    public static function stamp(): string
    {
        return substr(md5(serialize(self::counts())), 0, 12);
    }

    public static function count(string $k): int
    {
        return (int) (self::counts()[$k] ?? 0);
    }

    public static function total(): int
    {
        return (int) array_sum(self::counts());
    }

    public static function rebuild(): array
    {
        $out = [];
        try {
            if (Db::available()) {
                foreach (Db::all('SELECT k, n FROM {counters}') as $row) {
                    $out[(string) $row['k']] = max(0, (int) $row['n']);
                }
                php_store_write(self::CACHE, $out);
            }
        } catch (Throwable $e) {
            yd_log('warning', 'likes cache: ' . $e->getMessage());
        }
        return self::$counts = $out;
    }

    /** "site", or "p:<uid>" of a photo visitors can see. */
    public static function valid(string $k, array $site): bool
    {
        return self::on($k, $site) && self::known($k, $site);
    }

    /** "site", or "p:<uid>" of a gallery photo — whether or not hearts are switched on. */
    public static function known(string $k, array $site): bool
    {
        if ($k === 'site') {
            return true;
        }
        if (!str_starts_with($k, 'p:')) {
            return false;
        }
        $uid = substr($k, 2);
        foreach ((array) ($site['photos'] ?? []) as $p) {
            if (($p['uid'] ?? '') === $uid) {
                return true;
            }
        }
        return false;
    }

    /** A stable, private id for this browser (random cookie, hashed with the site key). */
    public static function visitor(): string
    {
        $raw = (string) ($_COOKIE['yd_v'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}$/', $raw)) {
            $raw = bin2hex(random_bytes(16));
            if (!headers_sent()) {
                setcookie('yd_v', $raw, ['expires' => time() + 400 * 86400, 'path' => '/', 'secure' => Http::isHttps(), 'httponly' => true, 'samesite' => 'Lax']);
            }
        }
        return hash_hmac('sha256', 'visitor|' . $raw, Vault::key());
    }

    /** Like or unlike once per visitor. @return int the new count */
    public static function toggle(string $k, string $visitor, bool $on): int
    {
        if ($on) {
            try {
                Db::insert('likes', ['k' => $k, 'visitor' => $visitor, 'created_at' => time()]);
                self::bump($k, 1);
            } catch (PDOException $e) {
                if (!self::duplicate($e)) {
                    throw $e;
                }
            }
        } elseif (Db::query('DELETE FROM {likes} WHERE k = ? AND visitor = ?', [$k, $visitor])->rowCount() > 0) {
            self::bump($k, -1);
        }
        return (int) (self::rebuild()[$k] ?? 0);
    }

    /** The dashboard sets a count; later likes add to it. */
    public static function set(string $k, int $n): void
    {
        Db::upsert('counters', 'k', ['k' => $k, 'n' => max(0, min(99999999, $n)), 'updated_at' => time()]);
    }

    /** Real taps per item (rows in {likes}), next to the shown counts. */
    public static function taps(): array
    {
        $out = [];
        foreach (Db::all('SELECT k, COUNT(*) AS c FROM {likes} GROUP BY k') as $row) {
            $out[(string) $row['k']] = (int) $row['c'];
        }
        return $out;
    }

    /** A photo was deleted: drop its count and likes. */
    public static function forget(string $uid): void
    {
        Db::query('DELETE FROM {counters} WHERE k = ?', ['p:' . $uid]);
        Db::query('DELETE FROM {likes} WHERE k = ?', ['p:' . $uid]);
        self::rebuild();
    }

    private static function bump(string $k, int $by): void
    {
        $now = time();
        $changed = Db::query('UPDATE {counters} SET n = CASE WHEN n + ? < 0 THEN 0 ELSE n + ? END, updated_at = ? WHERE k = ?', [$by, $by, $now, $k])->rowCount();
        if ($changed === 0 && $by > 0) {
            try {
                Db::insert('counters', ['k' => $k, 'n' => $by, 'updated_at' => $now]);
            } catch (PDOException $e) {
                if (!self::duplicate($e)) {
                    throw $e;
                }
                Db::query('UPDATE {counters} SET n = n + ? WHERE k = ?', [$by, $k]);
            }
        }
    }

    private static function duplicate(PDOException $e): bool
    {
        return (string) $e->getCode() === '23000' || (bool) preg_match('/duplicate|unique/i', $e->getMessage());
    }
}
