<?php
/** Request/response helpers. Headers are sent from PHP because InfinityFree rejects them in .htaccess. */
defined('YD') || exit;

final class Http
{
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }
        return str_contains((string) ($_SERVER['HTTP_CF_VISITOR'] ?? ''), 'https');
    }

    /** Visitor IP. Behind Cloudflare the real address is in CF-Connecting-IP. */
    public static function clientIp(): string
    {
        foreach (['HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR'] as $key) {
            $ip = trim((string) ($_SERVER[$key] ?? ''));
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
        return '0.0.0.0';
    }

    /** Keyed hash of the IP — we never store raw addresses. */
    public static function ipHash(): string
    {
        return hash_hmac('sha256', self::clientIp(), Vault::key());
    }

    public static function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    /** Decoded JSON body, or $_POST for forms. */
    public static function input(): array
    {
        $type = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if (str_contains($type, 'application/json')) {
            $raw = file_get_contents('php://input', false, null, 0, 1048576);
            $data = json_decode((string) $raw, true);
            return is_array($data) ? $data : [];
        }
        return $_POST;
    }

    /**
     * @param string $context public | admin | api
     */
    public static function securityHeaders(string $context = 'public'): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), geolocation=(), payment=(), usb=(), microphone=(self)');
        header_remove('X-Powered-By');

        if ($context === 'admin') {
            header('X-Frame-Options: SAMEORIGIN');
            header('X-Robots-Tag: noindex, nofollow');
            header('Cache-Control: no-store, max-age=0');
            header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; "
                . "img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; frame-src 'self'; "
                . "frame-ancestors 'self'; form-action 'self'; base-uri 'none'; object-src 'none'");
        } elseif ($context === 'api') {
            header('X-Frame-Options: DENY');
            header('X-Robots-Tag: noindex');
            header('Cache-Control: no-store, max-age=0');
        } else {
            // Kept light on purpose: Cloudflare may inject its own scripts into public pages.
            header('X-Frame-Options: SAMEORIGIN');
            header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'; form-action 'self'");
        }
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=15552000');
        }
    }

    /** @return never */
    public static function json($data, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, max-age=0');
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** @return never */
    public static function redirect(string $url, int $status = 303): void
    {
        header('Location: ' . $url, true, $status);
        exit;
    }

    /** Same-origin check for state-changing requests (defence in depth on top of CSRF tokens). */
    public static function sameOrigin(): bool
    {
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origin === '') {
            $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
            if ($referer === '') {
                return true; // some privacy tools strip both; the CSRF token still protects us
            }
            $origin = (string) parse_url($referer, PHP_URL_SCHEME) . '://' . (string) parse_url($referer, PHP_URL_HOST)
                . (parse_url($referer, PHP_URL_PORT) ? ':' . parse_url($referer, PHP_URL_PORT) : '');
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        return $host !== '' && strcasecmp((string) preg_replace('~^https?://~i', '', $origin), $host) === 0;
    }
}
