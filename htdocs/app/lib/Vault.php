<?php
/**
 * Encrypts API keys and 2FA secrets before they are stored in the database.
 * libsodium (XSalsa20-Poly1305) when available, AES-256-GCM otherwise.
 */
defined('YD') || exit;

final class Vault
{
    private static ?string $key = null;

    public static function key(): string
    {
        if (self::$key !== null) {
            return self::$key;
        }
        $configured = (string) config('app_key', '');
        if (strlen($configured) >= 16) {
            return self::$key = hash('sha256', 'yd-vault|' . $configured, true);
        }
        $file = YD_STORAGE . '/keys/app.key.php';
        $stored = php_store_read($file);
        if (is_string($stored) && strlen($decoded = (string) base64_decode($stored, true)) === 32) {
            return self::$key = $decoded;
        }
        $fresh = random_bytes(32);
        if (!php_store_write($file, base64_encode($fresh))) {
            // Storage not writable: derive a stable key from secrets we do have.
            yd_log('warning', 'storage/keys is not writable; deriving the vault key from config.');
            return self::$key = hash('sha256', 'yd-vault-fallback|' . (string) config('db.pass') . '|' . (string) config('db.name'), true);
        }
        return self::$key = $fresh;
    }

    public static function encrypt(string $plain): string
    {
        $key = self::key();
        if (function_exists('sodium_crypto_secretbox')) {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, $key));
        }
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return 'v2:' . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(?string $blob): ?string
    {
        if (!is_string($blob) || strlen($blob) < 4) {
            return null;
        }
        $raw = base64_decode(substr($blob, 3), true);
        if ($raw === false) {
            return null;
        }
        $key = self::key();
        if (str_starts_with($blob, 'v1:') && function_exists('sodium_crypto_secretbox_open')) {
            $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $key);
            return $plain === false ? null : $plain;
        }
        if (str_starts_with($blob, 'v2:')) {
            $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
            return $plain === false ? null : $plain;
        }
        return null;
    }

    /** Short signed tokens (note form, preview links). */
    public static function sign(string $payload): string
    {
        return $payload . '.' . substr(hash_hmac('sha256', $payload, self::key()), 0, 32);
    }

    public static function verify(string $token): ?string
    {
        $pos = strrpos($token, '.');
        if ($pos === false) {
            return null;
        }
        $payload = substr($token, 0, $pos);
        return hash_equals(self::sign($payload), $token) ? $payload : null;
    }
}
