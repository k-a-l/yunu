<?php
/**
 * First-run content: the seven original photographs and three social links.
 * Settings are NOT copied into the database — defaults merge in until the owner edits them.
 */
defined('YD') || exit;

final class Seed
{
    public static function run(): void
    {
        // A unique row doubles as a lock so two simultaneous first visits cannot seed twice.
        try {
            Db::insert('settings', ['k' => 'seeded_at', 'v' => json_encode(time()), 'updated_at' => time()]);
        } catch (PDOException $e) {
            return;
        }
        $defaults = Store::defaults();
        $now = time();

        if ((int) Db::value('SELECT COUNT(*) FROM {photos}') === 0) {
            $order = 1;
            foreach ($defaults['photos'] as $p) {
                Db::insert('photos', [
                    'uid' => $p['uid'],
                    'title' => $p['title'],
                    'caption' => $p['caption'] ?? '',
                    'alt' => $p['alt'],
                    'meta' => $p['meta'] ?? '',
                    'tags' => json_encode($p['tags']),
                    'width' => $p['width'],
                    'height' => $p['height'],
                    'focal_x' => $p['focal_x'],
                    'focal_y' => $p['focal_y'],
                    'lqip' => $p['lqip'],
                    'color' => $p['color'],
                    'variants' => json_encode($p['variants']),
                    'master' => $p['master'],
                    'source' => 'seed',
                    'watermarked' => 0,
                    'visible' => 1,
                    'featured' => !empty($p['featured']) ? 1 : 0,
                    'sort_order' => $order++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if ((int) Db::value('SELECT COUNT(*) FROM {socials}') === 0) {
            $order = 1;
            foreach ($defaults['socials'] as $s) {
                Db::insert('socials', $s + ['visible' => 1, 'sort_order' => $order++, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
