<?php
/** Small global helpers used everywhere. */
defined('YD') || exit;

function config(string $path, $default = null)
{
    return dget($GLOBALS['yd_config'] ?? [], $path, $default);
}

/** Read a dotted path from nested arrays: dget($a, 'content.hero.title'). */
function dget($data, string $path, $default = null)
{
    foreach (explode('.', $path) as $key) {
        if (is_array($data) && array_key_exists($key, $data)) {
            $data = $data[$key];
        } else {
            return $default;
        }
    }
    return $data;
}

/** Merge settings: associative arrays merge recursively, lists are replaced wholesale. */
function deep_merge(array $base, array $over): array
{
    foreach ($over as $key => $value) {
        if (is_array($value) && !array_is_list($value) && isset($base[$key]) && is_array($base[$key]) && !array_is_list($base[$key])) {
            $base[$key] = deep_merge($base[$key], $value);
        } else {
            $base[$key] = $value;
        }
    }
    return $base;
}

/** HTML-escape. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape, then *word* → <em>word</em> and new lines → <br>. Used for editable titles. */
function rich($value): string
{
    $html = e($value);
    $html = preg_replace('/\*([^*\n]+)\*/u', '<em>$1</em>', $html) ?? $html;
    return nl2br($html, false);
}

/** Text without emphasis markers (for meta tags, alt text, the bot). */
function plain($value): string
{
    return trim(str_replace('*', '', (string) $value));
}

/** Trim, drop control characters and cap the length. */
function clean_text($value, int $max = 500, bool $multiline = false): string
{
    $text = (string) $value;
    $text = $multiline
        ? preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r\n", "\n", $text))
        : preg_replace('/\p{C}+/u', ' ', $text);
    $text = trim((string) $text);
    if (mb_strlen($text) > $max) {
        $text = rtrim(mb_substr($text, 0, $max));
    }
    return $text;
}

/** Only http(s), mailto and tel links survive. */
function clean_url($value, bool $httpsOnly = false): string
{
    $url = trim((string) $value);
    if ($url === '') {
        return '';
    }
    $pattern = $httpsOnly ? '~^https://~i' : '~^(https?://|mailto:|tel:)~i';
    if (!preg_match($pattern, $url) || preg_match('~[\s<>"\']~', $url)) {
        return '';
    }
    return mb_substr($url, 0, 600);
}

function is_hex_color($value): bool
{
    return is_string($value) && (bool) preg_match('/^#[0-9a-f]{6}$/i', $value);
}

function random_id(int $length = 12): string
{
    $alphabet = 'abcdefghijkmnopqrstuvwxyz23456789';
    $out = '';
    $bytes = random_bytes($length);
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[ord($bytes[$i]) % strlen($alphabet)];
    }
    return $out;
}

/** Absolute site URL (canonical, sitemap, security.txt). */
function site_url(string $path = ''): string
{
    $base = rtrim((string) config('site_url', ''), '/');
    if ($base === '' && isset($_SERVER['HTTP_HOST'])) {
        $base = (Http::isHttps() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
    }
    return $base . '/' . ltrim($path, '/');
}

/** Root-relative asset URL with a cache-busting version from the file's modified time. */
/** App names for the install screen and home screen: [name, short name]. */
function app_names(array $site): array
{
    $pwa = (array) ($site['pwa'] ?? []);
    $name = plain((string) ($pwa['name'] ?? '')) ?: plain((string) ($site['identity']['displayName'] ?? '')) ?: 'Portfolio';
    $short = plain((string) ($pwa['shortName'] ?? '')) ?: plain((string) ($site['identity']['firstName'] ?? '')) ?: $name;
    return [$name, mb_substr($short, 0, 12)];
}

/** The dashboard's own app names: ["Yuneesha’s dashboard", "Dashboard"]. */
function admin_app_names(array $site): array
{
    $first = plain((string) ($site['identity']['firstName'] ?? '')) ?: plain((string) ($site['identity']['displayName'] ?? ''));
    return [$first !== '' ? $first . '’s dashboard' : 'Dashboard', 'Dashboard'];
}

function asset(string $path): string
{
    static $cache = [];
    $path = ltrim($path, '/');
    if (!isset($cache[$path])) {
        $file = YD_ROOT . '/' . $path;
        $version = is_file($file) ? base_convert((string) filemtime($file), 10, 36) : YD_VERSION;
        $cache[$path] = '/' . $path . '?v=' . $version;
    }
    return $cache[$path];
}

/** JSON that is safe inside <script type="application/json">. */
function json_for_html($data): string
{
    return (string) json_encode(
        $data,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
}

function ensure_dir(string $dir): bool
{
    if (is_dir($dir)) {
        return true;
    }
    if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }
    @file_put_contents($dir . '/index.html', '');
    return true;
}

/**
 * Store data as a PHP file that returns an array. Opening it in a browser prints nothing,
 * so cached content and keys stay private even if .htaccess rules are ignored.
 */
function php_store_write(string $file, $data): bool
{
    ensure_dir(dirname($file));
    $code = "<?php\n// Generated " . gmdate('c') . " — do not edit.\nreturn " . var_export($data, true) . ";\n";
    $tmp = $file . '.' . random_id(6) . '.tmp';
    if (@file_put_contents($tmp, $code, LOCK_EX) === false) {
        return false;
    }
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($file, true);
    }
    return true;
}

function php_store_read(string $file)
{
    if (!is_file($file)) {
        return null;
    }
    try {
        return include $file;
    } catch (Throwable $e) {
        return null;
    }
}

function yd_log(string $level, string $message): void
{
    $dir = YD_STORAGE . '/logs';
    if (!ensure_dir($dir)) {
        error_log('[yd] ' . $message);
        return;
    }
    $file = $dir . '/app-' . gmdate('Y-m') . '.log.php';
    $line = gmdate('c') . ' [' . $level . '] ' . str_replace(["\r", "\n"], ' ', $message) . "\n";
    if (!is_file($file)) {
        $line = "<?php exit; ?>\n" . $line;
    }
    @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
}

/** "8M" → 8388608 (php.ini sizes). */
function ini_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '' || $value === '-1') {
        return PHP_INT_MAX;
    }
    $n = (float) $value;
    return (int) match (strtolower(substr($value, -1))) {
        'g' => $n * 1073741824,
        'm' => $n * 1048576,
        'k' => $n * 1024,
        default => $n,
    };
}

/** Human-friendly relative time for the dashboard. */
function time_ago(int $timestamp): string
{
    if ($timestamp <= 0) {
        return 'never';
    }
    $diff = time() - $timestamp;
    if ($diff < 60) {
        return 'just now';
    }
    foreach ([[86400 * 365, 'year'], [86400 * 30, 'month'], [86400 * 7, 'week'], [86400, 'day'], [3600, 'hour'], [60, 'minute']] as [$secs, $unit]) {
        if ($diff >= $secs) {
            $n = intdiv($diff, $secs);
            return $n . ' ' . $unit . ($n === 1 ? '' : 's') . ' ago';
        }
    }
    return 'just now';
}
