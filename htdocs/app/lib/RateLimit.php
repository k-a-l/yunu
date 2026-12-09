<?php
/** Fixed-window rate limiter stored in the database (keys are hashed, never raw IPs). */
defined('YD') || exit;

final class RateLimit
{
    /** @return bool true when the action is allowed */
    public static function hit(string $bucket, int $max, int $window): bool
    {
        $key = substr($bucket, 0, 40) . ':' . substr(hash('sha256', $bucket), 0, 40);
        $now = time();
        $row = Db::one('SELECT hits, window_start FROM {rate_limits} WHERE bucket = ?', [$key]);
        if ($row === null || (int) $row['window_start'] + $window <= $now) {
            Db::upsert('rate_limits', 'bucket', ['bucket' => $key, 'hits' => 1, 'window_start' => $now]);
            if (random_int(1, 50) === 1) {
                Db::query('DELETE FROM {rate_limits} WHERE window_start < ?', [$now - 172800]);
            }
            return true;
        }
        if ((int) $row['hits'] >= $max) {
            return false;
        }
        Db::query('UPDATE {rate_limits} SET hits = hits + 1 WHERE bucket = ?', [$key]);
        return true;
    }
}
