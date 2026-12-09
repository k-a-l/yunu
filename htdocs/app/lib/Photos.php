<?php
/** The photo library: presentation for templates + dashboard operations. */
defined('YD') || exit;

final class Photos
{
    /** Database row → the shape templates and the gallery script use. */
    public static function present(array $row): ?array
    {
        $variants = is_array($row['variants'] ?? null) ? $row['variants'] : json_decode((string) ($row['variants'] ?? ''), true);
        $jpg = (array) ($variants['jpg'] ?? []);
        if ($jpg === []) {
            return null;
        }
        ksort($jpg, SORT_NUMERIC);
        $webp = (array) ($variants['webp'] ?? []);
        ksort($webp, SORT_NUMERIC);
        $set = static fn (array $list) => implode(', ', array_map(static fn ($w, $p) => '/' . $p . ' ' . $w . 'w', array_keys($list), $list));
        $default = $jpg[array_key_last(array_filter($jpg, static fn ($w) => (int) $w <= 960, ARRAY_FILTER_USE_KEY)) ?? array_key_first($jpg)] ?? reset($jpg);
        $tags = is_array($row['tags'] ?? null) ? $row['tags'] : (json_decode((string) ($row['tags'] ?? '[]'), true) ?: []);
        $w = max(1, (int) ($row['width'] ?? 1));
        $h = max(1, (int) ($row['height'] ?? 1));
        return [
            'id'       => (int) ($row['id'] ?? 0),
            'uid'      => (string) $row['uid'],
            'title'    => (string) ($row['title'] ?? ''),
            'caption'  => (string) ($row['caption'] ?? ''),
            'alt'      => (string) ($row['alt'] ?? ''),
            'meta'     => (string) ($row['meta'] ?? ''),
            'tags'     => array_values(array_map('strval', $tags)),
            'w'        => $w,
            'h'        => $h,
            'ratio'    => round($w / $h, 3),
            'focus'    => (int) ($row['focal_x'] ?? 50) . '% ' . (int) ($row['focal_y'] ?? 50) . '%',
            'lqip'     => (string) ($row['lqip'] ?? ''),
            'color'    => is_hex_color($row['color'] ?? null) ? $row['color'] : '#eadfd6',
            'src'      => '/' . $default,
            'full'     => '/' . end($jpg),
            'srcset'   => $set($jpg),
            'webp'     => $webp ? $set($webp) : '',
            'featured' => (int) ($row['featured'] ?? 0) === 1,
        ];
    }

    public static function all(): array
    {
        return Db::all('SELECT * FROM {photos} ORDER BY sort_order ASC, id ASC');
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM {photos} WHERE id = ?', [$id]);
    }

    /** Handle one uploaded file from $_FILES. Returns the new row. */
    /** Where a photo shows: 1 = gallery and picture spots, 2 = picture spots only, 0 = nowhere. */
    public static function visibility($value): int
    {
        $v = (int) $value;
        return in_array($v, [0, 1, 2], true) ? $v : 0;
    }

    /** Path of the smallest JPEG, for dashboard thumbnails. */
    public static function thumb(array $row): string
    {
        $jpg = (array) (json_decode((string) ($row['variants'] ?? ''), true)['jpg'] ?? []);
        ksort($jpg, SORT_NUMERIC);
        return $jpg === [] ? '' : '/' . (string) reset($jpg);
    }

    public static function upload(array $file, int $visible = 1): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(match ((int) ($file['error'] ?? 0)) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'That file is bigger than the server allows. The dashboard normally shrinks photos first — try again in Chrome, Safari or Edge.',
                UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
                UPLOAD_ERR_NO_FILE => 'No file was received.',
                default => 'The server could not receive that file.',
            });
        }
        $tmpDir = YD_STORAGE . '/tmp';
        ensure_dir($tmpDir);
        // Move first: InfinityFree's open_basedir does not cover PHP's own temp folder.
        $tmp = $tmpDir . '/' . random_id(16) . '.upload';
        if (!@move_uploaded_file((string) $file['tmp_name'], $tmp)) {
            throw new RuntimeException('The server could not store the upload (storage/tmp is not writable).');
        }
        try {
            return self::ingest($tmp, (string) ($file['name'] ?? 'photo'), 'upload', $visible);
        } finally {
            @unlink($tmp);
        }
    }

    /** Process a local file into the library. */
    public static function ingest(string $path, string $originalName, string $source = 'upload', int $visible = 1): array
    {
        $uid = random_id(12);
        $master = 'storage/originals/' . $uid . '.jpg';
        Images::makeMaster($path, YD_ROOT . '/' . $master);
        $built = self::buildVariants($uid, $master);

        $title = ucwords(trim((string) preg_replace('/[_\-]+/', ' ', pathinfo($originalName, PATHINFO_FILENAME))));
        if ($title === '' || preg_match('/^(img|dsc|pxl|image|photo|screenshot)\s*\d*/i', $title)) {
            $title = 'New moment';
        }
        $id = Db::insert('photos', [
            'uid' => $uid,
            'title' => mb_substr($title, 0, 190),
            'caption' => '',
            'alt' => 'Photograph of ' . plain((string) (Store::get('identity')['displayName'] ?? 'her')),
            'meta' => '',
            'tags' => json_encode(['moments']),
            'width' => $built['width'],
            'height' => $built['height'],
            'focal_x' => 50,
            'focal_y' => 35,
            'lqip' => $built['lqip'],
            'color' => $built['color'],
            'variants' => json_encode($built['variants']),
            'master' => $master,
            'source' => $source,
            'watermarked' => $built['watermarked'],
            'visible' => $visible === 2 ? 2 : 1,
            'featured' => 0,
            'sort_order' => (int) Db::value('SELECT COALESCE(MIN(sort_order), 1) - 1 FROM {photos}'),
            'created_at' => time(),
            'updated_at' => time(),
        ]);
        return self::find($id) ?? [];
    }

    /** Create the public sizes (with the current watermark setting). */
    private static function buildVariants(string $uid, string $master): array
    {
        $wm = (array) (Store::get('protection')['watermark'] ?? []);
        $dir = 'media/uploads/' . gmdate('Y');
        $built = Images::makeVariants(YD_ROOT . '/' . $master, $dir, $uid . '-' . random_id(4), $wm);
        $built['watermarked'] = !empty($wm['enabled']) ? 1 : 0;
        return $built;
    }

    /** Rebuild sizes from the clean master (e.g. after turning the watermark on or off). */
    public static function regenerate(int $id): array
    {
        $row = self::find($id);
        if ($row === null) {
            throw new RuntimeException('Photo not found.');
        }
        $master = (string) $row['master'];
        if ($master === '' || !is_file(YD_ROOT . '/' . $master)) {
            throw new RuntimeException('The clean original of this photo is missing, so it cannot be rebuilt.');
        }
        $old = json_decode((string) $row['variants'], true) ?: [];
        $built = self::buildVariants((string) $row['uid'], $master);
        Db::update('photos', [
            'variants' => json_encode($built['variants']),
            'width' => $built['width'],
            'height' => $built['height'],
            'lqip' => $built['lqip'],
            'color' => $built['color'],
            'watermarked' => $built['watermarked'],
            'updated_at' => time(),
        ], 'id = :id', ['id' => $id]);
        self::removeFiles($old, (string) $row['source']);
        return self::find($id) ?? [];
    }

    public static function update(int $id, array $in): void
    {
        $tags = array_values(array_unique(array_filter(array_map(
            static fn ($t) => preg_replace('/[^a-z0-9-]/', '', strtolower((string) $t)),
            (array) ($in['tags'] ?? [])
        ))));
        Db::update('photos', [
            'title' => clean_text($in['title'] ?? '', 190),
            'caption' => clean_text($in['caption'] ?? '', 600),
            'alt' => clean_text($in['alt'] ?? '', 600),
            'meta' => clean_text($in['meta'] ?? '', 190),
            'tags' => json_encode($tags),
            'focal_x' => max(0, min(100, (int) ($in['focal_x'] ?? 50))),
            'focal_y' => max(0, min(100, (int) ($in['focal_y'] ?? 50))),
            'visible' => self::visibility($in['visible'] ?? 0),
            'featured' => !empty($in['featured']) ? 1 : 0,
            'updated_at' => time(),
        ], 'id = :id', ['id' => $id]);
    }

    public static function delete(int $id): void
    {
        $row = self::find($id);
        if ($row === null) {
            return;
        }
        Db::query('DELETE FROM {photos} WHERE id = ?', [$id]);
        self::removeFiles(json_decode((string) $row['variants'], true) ?: [], (string) $row['source']);
        if ($row['source'] !== 'seed' && $row['master'] !== '' && str_starts_with((string) $row['master'], 'storage/originals/')) {
            @unlink(YD_ROOT . '/' . $row['master']);
        }
    }

    public static function reorder(array $ids): void
    {
        $order = 1;
        foreach ($ids as $id) {
            Db::query('UPDATE {photos} SET sort_order = ? WHERE id = ?', [$order++, (int) $id]);
        }
    }

    /** Delete generated files — only ever inside media/uploads (seed files ship with the site). */
    private static function removeFiles(array $variants, string $source): void
    {
        foreach (['jpg', 'webp'] as $format) {
            foreach ((array) ($variants[$format] ?? []) as $path) {
                $path = (string) $path;
                if (str_starts_with($path, 'media/uploads/') && !str_contains($path, '..')) {
                    @unlink(YD_ROOT . '/' . $path);
                }
            }
        }
    }
}
