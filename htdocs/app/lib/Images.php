<?php
/**
 * Photo processing with GD (available on InfinityFree):
 * any size in → fixed rotation, metadata stripped, clean master + responsive JPEG/WebP sizes,
 * a blurred placeholder and an accent colour out. Optional baked-in watermark.
 */
defined('YD') || exit;

final class Images
{
    public const WIDTHS = [480, 960, 1600];
    public const MASTER_MAX = 2400;
    private const MAX_PIXELS = 40000000; // ~40 MP; the dashboard pre-scales bigger files in the browser

    public static function available(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatetruecolor');
    }

    public static function webp(): bool
    {
        return function_exists('imagewebp');
    }

    /**
     * Validate a file and turn it into a clean master JPEG (max 2400 px).
     * @return array{width:int,height:int}
     */
    public static function makeMaster(string $source, string $masterPath): array
    {
        if (!self::available()) {
            throw new RuntimeException('This server cannot process images (GD is missing).');
        }
        $info = @getimagesize($source);
        if ($info === false) {
            throw new RuntimeException('That file is not an image we can read. Please use JPG, PNG or WebP.');
        }
        [$w, $h, $type] = $info;
        if ($w < 32 || $h < 32) {
            throw new RuntimeException('That image is too small.');
        }
        if ($w * $h > self::MAX_PIXELS) {
            throw new RuntimeException('That photo is huge! Please upload it from the dashboard (it shrinks photos automatically) or resize it under 6000 px.');
        }
        $mime = function_exists('finfo_open') ? (string) (new finfo(FILEINFO_MIME_TYPE))->file($source) : (string) $info['mime'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'];
        if (!in_array($mime, $allowed, true) || !in_array((string) $info['mime'], $allowed, true)) {
            throw new RuntimeException('Only JPG, PNG, WebP or GIF photos can be uploaded.');
        }

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG  => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            IMAGETYPE_GIF  => @imagecreatefromgif($source),
            default        => (defined('IMAGETYPE_AVIF') && $type === IMAGETYPE_AVIF && function_exists('imagecreatefromavif')) ? @imagecreatefromavif($source) : false,
        };
        if (!$image) {
            throw new RuntimeException('This server could not open that image format. Please try a JPG.');
        }
        if ($type === IMAGETYPE_JPEG) {
            $image = self::orient($image, $source);
        }
        $image = self::flatten($image);
        $master = self::fit($image, self::MASTER_MAX);
        unset($image);

        ensure_dir(dirname($masterPath));
        if (!imagejpeg($master, $masterPath, 90)) {
            throw new RuntimeException('Could not save the photo (storage folder not writable).');
        }
        return ['width' => imagesx($master), 'height' => imagesy($master)];
    }

    /**
     * Build public sizes from a master. Returns variants + placeholder data.
     * @return array{width:int,height:int,variants:array,lqip:string,color:string}
     */
    public static function makeVariants(string $masterPath, string $publicDir, string $baseName, ?array $watermark = null): array
    {
        $master = @imagecreatefromjpeg($masterPath);
        if (!$master) {
            throw new RuntimeException('The original photo is missing, so its sizes cannot be rebuilt.');
        }
        $w = imagesx($master);
        $h = imagesy($master);
        ensure_dir(YD_ROOT . '/' . $publicDir);

        $widths = array_values(array_filter(self::WIDTHS, static fn ($x) => $x < $w));
        $widths[] = min($w, self::WIDTHS[count(self::WIDTHS) - 1]);
        $widths = array_values(array_unique($widths));
        sort($widths);

        $variants = ['jpg' => [], 'webp' => []];
        foreach ($widths as $width) {
            $img = self::fit($master, $width, PHP_INT_MAX);
            if ($watermark && !empty($watermark['enabled']) && $width >= 480) {
                self::watermark($img, $watermark);
            }
            $rel = $publicDir . '/' . $baseName . '-' . $width;
            imageinterlace($img, true);
            imagejpeg($img, YD_ROOT . '/' . $rel . '.jpg', $width >= 1600 ? 80 : 82);
            $variants['jpg'][(string) $width] = $rel . '.jpg';
            if (self::webp()) {
                imagewebp($img, YD_ROOT . '/' . $rel . '.webp', 80);
                $variants['webp'][(string) $width] = $rel . '.webp';
            }
            unset($img);
        }
        return [
            'width' => $w,
            'height' => $h,
            'variants' => $variants,
            'lqip' => self::lqip($master),
            'color' => self::color($master),
        ];
    }

    /** Rotate/flip according to the camera's EXIF orientation tag. */
    public static function orient(GdImage $image, string $file): GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($file);
        $o = (int) ($exif['Orientation'] ?? 1);
        if ($o === 2) { imageflip($image, IMG_FLIP_HORIZONTAL); }
        if ($o === 3) { $image = imagerotate($image, 180, 0); }
        if ($o === 4) { imageflip($image, IMG_FLIP_VERTICAL); }
        if ($o === 5) { $image = imagerotate($image, -90, 0); imageflip($image, IMG_FLIP_HORIZONTAL); }
        if ($o === 6) { $image = imagerotate($image, -90, 0); }
        if ($o === 7) { $image = imagerotate($image, 90, 0); imageflip($image, IMG_FLIP_HORIZONTAL); }
        if ($o === 8) { $image = imagerotate($image, 90, 0); }
        return $image;
    }

    /** Palette/transparent images → true colour on white (photos are saved as JPEG). */
    private static function flatten(GdImage $image): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $out = imagecreatetruecolor($w, $h);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagealphablending($out, true);
        imagecopy($out, $image, 0, 0, 0, 0, $w, $h);
        return $out;
    }

    /** Scale down (never up) to fit inside maxW × maxH. */
    public static function fit(GdImage $image, int $maxW, int $maxH = 0): GdImage
    {
        $maxH = $maxH ?: $maxW;
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, $maxW / $w, $maxH / $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($out, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $out;
    }

    /** Composite the white wordmark (app/assets/watermark.png) at the chosen corner. */
    public static function watermark(GdImage $image, array $opts): void
    {
        $file = YD_APP . '/assets/watermark.png';
        $mark = is_file($file) ? @imagecreatefrompng($file) : false;
        if (!$mark) {
            return;
        }
        $iw = imagesx($image);
        $ih = imagesy($image);
        $scale = max(0.1, min(0.6, (float) ($opts['scale'] ?? 0.24)));
        $mw = max(60, (int) round($iw * $scale));
        $mh = (int) round(imagesy($mark) * $mw / imagesx($mark));
        $scaled = imagecreatetruecolor($mw, $mh);
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);
        imagefill($scaled, 0, 0, imagecolorallocatealpha($scaled, 0, 0, 0, 127));
        imagecopyresampled($scaled, $mark, 0, 0, 0, 0, $mw, $mh, imagesx($mark), imagesy($mark));
        $opacity = max(0.1, min(1.0, (float) ($opts['opacity'] ?? 0.4)));
        imagefilter($scaled, IMG_FILTER_COLORIZE, 0, 0, 0, (int) round((1 - $opacity) * 127));
        $m = (int) round($iw * 0.035);
        [$x, $y] = match ((string) ($opts['position'] ?? 'br')) {
            'bl' => [$m, $ih - $mh - $m],
            'tr' => [$iw - $mw - $m, $m],
            'tl' => [$m, $m],
            'center' => [intdiv($iw - $mw, 2), intdiv($ih - $mh, 2)],
            default => [$iw - $mw - $m, $ih - $mh - $m],
        };
        imagealphablending($image, true);
        imagecopy($image, $scaled, $x, $y, 0, 0, $mw, $mh);
    }

    /**
     * Collaboration images (logos, covers, product photos): no watermark, and transparency is
     * kept for PNG/WebP/GIF (a logo or a cut-out product sits nicely on its brand gradient).
     * Logos get small sizes, everything else the usual ones.
     * @return array{w:int,h:int,color:string,lqip:string,alpha:bool,files:array<string,array<string,string>>}
     */
    public static function collab(string $source, string $publicDir, string $baseName, string $role): array
    {
        if (!self::available()) {
            throw new RuntimeException('This server cannot process images (GD is missing).');
        }
        $info = @getimagesize($source);
        if ($info === false) {
            throw new RuntimeException('That file is not an image we can read. Please use JPG, PNG or WebP.');
        }
        [$w, $h, $type] = $info;
        if ($w < 16 || $h < 16) {
            throw new RuntimeException('That image is too small.');
        }
        if ($w * $h > self::MAX_PIXELS) {
            throw new RuntimeException('That image is huge — please use one under 6000 px.');
        }
        $mime = function_exists('finfo_open') ? (string) (new finfo(FILEINFO_MIME_TYPE))->file($source) : (string) $info['mime'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($mime, $allowed, true) || !in_array((string) $info['mime'], $allowed, true)) {
            throw new RuntimeException('Only JPG, PNG, WebP or GIF images can be used.');
        }
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG  => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            IMAGETYPE_GIF  => @imagecreatefromgif($source),
            default        => false,
        };
        if (!$image) {
            throw new RuntimeException('This server could not open that image. Please try a JPG or PNG.');
        }
        if ($type === IMAGETYPE_JPEG) {
            $image = self::orient($image, $source);
        } elseif (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagesavealpha($image, true);
        $alpha = $type !== IMAGETYPE_JPEG && self::hasAlpha($image);
        $w = imagesx($image);
        $h = imagesy($image);
        $flat = self::flatten($image);
        $widths = $role === 'logo' ? [160, 320] : self::WIDTHS;
        $sizes = array_values(array_filter($widths, static fn ($x) => $x < $w));
        $sizes[] = min($w, $widths[count($widths) - 1]);
        $sizes = array_values(array_unique($sizes));
        sort($sizes);
        ensure_dir(YD_ROOT . '/' . $publicDir);
        $files = $alpha ? ['png' => [], 'webp' => []] : ['jpg' => [], 'webp' => []];
        foreach ($sizes as $width) {
            $rel = $publicDir . '/' . $baseName . '-' . $width;
            if ($alpha) {
                $img = self::fitAlpha($image, $width);
                imagepng($img, YD_ROOT . '/' . $rel . '.png', 7);
                $files['png'][(string) $width] = $rel . '.png';
            } else {
                $img = self::fit($flat, $width, PHP_INT_MAX);
                imageinterlace($img, true);
                imagejpeg($img, YD_ROOT . '/' . $rel . '.jpg', $width >= 1600 ? 80 : 84);
                $files['jpg'][(string) $width] = $rel . '.jpg';
            }
            if (self::webp()) {
                imagewebp($img, YD_ROOT . '/' . $rel . '.webp', 82);
                $files['webp'][(string) $width] = $rel . '.webp';
            }
            unset($img);
        }
        if (!self::webp()) {
            unset($files['webp']);
        }
        return ['w' => $w, 'h' => $h, 'color' => self::color($flat), 'lqip' => self::lqip($flat), 'alpha' => $alpha, 'files' => $files];
    }

    /** Does the image use transparency anywhere? (samples a grid, so big images stay quick) */
    private static function hasAlpha(GdImage $image): bool
    {
        if (!imageistruecolor($image)) {
            return imagecolortransparent($image) >= 0;
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $step = max(1, (int) floor(min($w, $h) / 48));
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                if (((imagecolorat($image, $x, $y) >> 24) & 0x7f) > 0) {
                    return true;
                }
            }
        }
        foreach ([[0, 0], [$w - 1, 0], [0, $h - 1], [$w - 1, $h - 1]] as [$x, $y]) {
            if (((imagecolorat($image, $x, $y) >> 24) & 0x7f) > 0) {
                return true;
            }
        }
        return false;
    }

    /** Scale down keeping transparency. */
    private static function fitAlpha(GdImage $image, int $maxW): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, $maxW / $w);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $out;
    }

    public static function lqip(GdImage $image): string
    {
        $tiny = self::fit($image, 24, 24);
        ob_start();
        imagejpeg($tiny, null, 45);
        return 'data:image/jpeg;base64,' . base64_encode((string) ob_get_clean());
    }

    public static function color(GdImage $image): string
    {
        $px = imagecreatetruecolor(1, 1);
        imagecopyresampled($px, $image, 0, 0, 0, 0, 1, 1, imagesx($image), imagesy($image));
        $rgb = imagecolorat($px, 0, 0);
        return sprintf('#%02x%02x%02x', ($rgb >> 16) & 0xff, ($rgb >> 8) & 0xff, $rgb & 0xff);
    }
}
