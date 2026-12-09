<?php
/**
 * Admin authentication: email + password sign-in, throttled logins, optional TOTP 2FA,
 * one-time email links (password reset, email confirmation) and CSRF tokens.
 */
defined('YD') || exit;

final class Auth
{
    private const IDLE = 7200;          // 2 h without activity
    private const ABSOLUTE = 43200;     // 12 h maximum
    private const IP_LIMIT = 5;         // failures per IP per window
    private const USER_LIMIT = 10;      // failures per username per window
    private const WINDOW = 900;         // 15 minutes

    private static ?array $user = null;
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }
        if (function_exists('ini_set')) { @ini_set('session.use_strict_mode', '1'); }
        if (function_exists('ini_set')) { @ini_set('session.use_only_cookies', '1'); }
        if (function_exists('ini_set')) { @ini_set('session.gc_maxlifetime', (string) self::ABSOLUTE); }
        session_name('yd_admin');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => Http::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        self::$started = true;
    }

    public static function hasAdmins(): bool
    {
        return (int) Db::value('SELECT COUNT(*) FROM {admins}') > 0;
    }

    /** Lower-case, trimmed, valid email address — or ''. */
    public static function normalizeEmail($value): string
    {
        $email = strtolower(trim((string) $value));
        return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    /** Emails allowed to create the first account (config admin_email, comma-separated). */
    public static function ownerEmails(): array
    {
        $out = [];
        foreach (explode(',', (string) config('admin_email', '')) as $email) {
            $email = self::normalizeEmail($email);
            if ($email !== '') {
                $out[] = $email;
            }
        }
        return array_values(array_unique($out));
    }

    /** Throttle key for a sign-in name: hashed, so the attempts log never stores addresses. */
    public static function throttleKey(string $login): string
    {
        return 'e:' . substr(hash('sha256', strtolower(trim($login))), 0, 32);
    }

    /** The admin with this email (or, for accounts made before emails existed, this username). */
    public static function findByEmail(string $login): ?array
    {
        $login = strtolower(trim($login));
        if ($login === '') {
            return null;
        }
        return Db::one("SELECT * FROM {admins} WHERE email = ? OR (email = '' AND username = ?) ORDER BY id ASC LIMIT 1", [$login, mb_substr($login, 0, 60)]);
    }

    /** The signed-in admin, or null. Enforces idle/absolute timeouts and "log out everywhere". */
    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        self::start();
        $id = (int) ($_SESSION['admin_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        $now = time();
        if ($now - (int) ($_SESSION['last_seen'] ?? 0) > self::IDLE || $now - (int) ($_SESSION['login_at'] ?? 0) > self::ABSOLUTE) {
            self::logout();
            return null;
        }
        $row = Db::one('SELECT id, username, email, email_verified_at, totp_enabled, session_epoch, last_login_at, created_at FROM {admins} WHERE id = ?', [$id]);
        if ($row === null || (int) $row['session_epoch'] !== (int) ($_SESSION['epoch'] ?? -1)) {
            self::logout();
            return null;
        }
        $_SESSION['last_seen'] = $now;
        return self::$user = $row;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function hash(string $password): string
    {
        return defined('PASSWORD_ARGON2ID')
            ? password_hash($password, PASSWORD_ARGON2ID)
            : password_hash($password, PASSWORD_DEFAULT);
    }

    public static function passwordProblem(string $password, string $email = ''): ?string
    {
        if (mb_strlen($password) < 10) {
            return 'Use at least 10 characters.';
        }
        $name = strtolower((string) strstr($email . '@', '@', true));
        if (strlen($name) >= 3 && stripos($password, $name) !== false) {
            return 'The password should not contain the name part of your email.';
        }
        if (preg_match('/^(.)\1+$/', $password) || in_array(strtolower($password), ['password123', '1234567890', 'qwertyuiop', 'iloveyou123'], true)) {
            return 'That password is too easy to guess.';
        }
        return null;
    }

    public static function createAdmin(string $email, string $password): int
    {
        return Db::insert('admins', [
            'username' => mb_substr($email, 0, 60),
            'email' => $email,
            'email_verified_at' => 0,
            'pass_hash' => self::hash($password),
            'session_epoch' => 1,
            'created_at' => time(),
        ]);
    }

    /** Seconds the visitor must wait before another attempt, or 0. */
    public static function lockedFor(string $username): int
    {
        $since = time() - self::WINDOW;
        $ip = Http::ipHash();
        $ipFails = Db::all('SELECT created_at FROM {login_attempts} WHERE ip_hash = ? AND success = 0 AND created_at > ? ORDER BY created_at ASC', [$ip, $since]);
        $wait = 0;
        if (count($ipFails) >= self::IP_LIMIT) {
            $wait = max($wait, (int) $ipFails[count($ipFails) - self::IP_LIMIT]['created_at'] + self::WINDOW - time());
        }
        if ($username !== '') {
            $userFails = Db::all('SELECT created_at FROM {login_attempts} WHERE username = ? AND success = 0 AND created_at > ? ORDER BY created_at ASC', [$username, $since]);
            if (count($userFails) >= self::USER_LIMIT) {
                $wait = max($wait, (int) $userFails[count($userFails) - self::USER_LIMIT]['created_at'] + self::WINDOW - time());
            }
        }
        return max(0, $wait);
    }

    public static function recordAttempt(string $username, bool $success): void
    {
        Db::insert('login_attempts', [
            'ip_hash' => Http::ipHash(),
            'username' => mb_substr($username, 0, 60),
            'success' => $success ? 1 : 0,
            'created_at' => time(),
        ]);
        if (random_int(1, 25) === 1) {
            Db::query('DELETE FROM {login_attempts} WHERE created_at < ?', [time() - 86400 * 30]);
        }
    }

    /**
     * Check an email + password. Returns the admin row on success, null on failure.
     * Always runs password_verify so timing does not reveal which emails exist.
     */
    public static function verifyPassword(string $login, string $password): ?array
    {
        $row = self::findByEmail($login);
        $hash = $row['pass_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuJtVxF1vQ2bqG0Jb1l8o2Pz5H7a8qKS6';
        $ok = password_verify($password, $hash) && $row !== null;
        if ($ok && password_needs_rehash($hash, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT)) {
            Db::update('admins', ['pass_hash' => self::hash($password)], 'id = :id', ['id' => $row['id']]);
        }
        return $ok ? $row : null;
    }

    public static function login(array $admin): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION = [
            'admin_id'  => (int) $admin['id'],
            'epoch'     => (int) $admin['session_epoch'],
            'login_at'  => time(),
            'last_seen' => time(),
            'csrf'      => bin2hex(random_bytes(32)),
        ];
        Db::update('admins', ['last_login_at' => time(), 'last_login_ip' => substr(Http::ipHash(), 0, 16)], 'id = :id', ['id' => $admin['id']]);
        self::$user = null;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        @session_destroy();
        self::$user = null;
    }

    /** Sign out every device: bumping the epoch invalidates all existing sessions. */
    public static function logoutEverywhere(int $adminId): void
    {
        Db::query('UPDATE {admins} SET session_epoch = session_epoch + 1 WHERE id = ?', [$adminId]);
    }

    public static function csrf(): string
    {
        self::start();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::csrf()) . '">';
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::start();
        $expected = (string) ($_SESSION['csrf'] ?? '');
        return $expected !== '' && is_string($token) && hash_equals($expected, $token);
    }

    /* ------------------------------------------------------------ one-time links */

    /** Creates a one-time link token (only its hash is stored) and returns the raw token. */
    public static function issueToken(int $adminId, string $purpose, int $ttl, string $data = ''): string
    {
        $raw = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        // A new link replaces older unused ones of the same kind; long-dead rows are tidied up.
        Db::query('DELETE FROM {tokens} WHERE (admin_id = ? AND purpose = ? AND used_at = 0) OR expires_at < ?', [$adminId, $purpose, time() - 86400 * 7]);
        Db::insert('tokens', [
            'admin_id' => $adminId,
            'purpose' => $purpose,
            'token_hash' => hash('sha256', $raw),
            'data' => mb_substr($data, 0, 190),
            'expires_at' => time() + $ttl,
            'used_at' => 0,
            'created_at' => time(),
        ]);
        return $raw;
    }

    /** The token row when the link is valid (right purpose, unused, not expired), else null. */
    public static function peekToken(string $raw, string $purpose): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{30,100}$/', $raw)) {
            return null;
        }
        $row = Db::one('SELECT * FROM {tokens} WHERE token_hash = ?', [hash('sha256', $raw)]);
        if ($row === null || $row['purpose'] !== $purpose || (int) $row['used_at'] !== 0 || (int) $row['expires_at'] < time()) {
            return null;
        }
        return $row;
    }

    /** Marks a token used. False when another request used it first. */
    public static function consumeToken(array $row): bool
    {
        return Db::update('tokens', ['used_at' => time()], 'id = :id AND used_at = 0', ['id' => (int) $row['id']]) === 1;
    }

    public static function audit(string $action, string $detail = '', ?int $adminId = null): void
    {
        try {
            Db::insert('audit', [
                'admin_id' => $adminId ?? (int) (self::$user['id'] ?? ($_SESSION['admin_id'] ?? 0)),
                'action' => mb_substr($action, 0, 60),
                'detail' => mb_substr($detail, 0, 500),
                'ip_hash' => substr(Http::ipHash(), 0, 64),
                'created_at' => time(),
            ]);
        } catch (Throwable $e) {
            yd_log('warning', 'audit failed: ' . $e->getMessage());
        }
    }
}
