<?php
/**
 * Admin authentication: sessions, throttled logins, optional TOTP 2FA, CSRF tokens.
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
        $row = Db::one('SELECT id, username, totp_enabled, session_epoch, last_login_at, created_at FROM {admins} WHERE id = ?', [$id]);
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

    public static function passwordProblem(string $password, string $username = ''): ?string
    {
        if (mb_strlen($password) < 10) {
            return 'Use at least 10 characters.';
        }
        if ($username !== '' && stripos($password, $username) !== false) {
            return 'The password should not contain the username.';
        }
        if (preg_match('/^(.)\1+$/', $password) || in_array(strtolower($password), ['password123', '1234567890', 'qwertyuiop', 'iloveyou123'], true)) {
            return 'That password is too easy to guess.';
        }
        return null;
    }

    public static function createAdmin(string $username, string $password): int
    {
        return Db::insert('admins', [
            'username' => $username,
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
     * Check a username + password. Returns the admin row on success, null on failure.
     * Always runs password_verify so timing does not reveal valid usernames.
     */
    public static function verifyPassword(string $username, string $password): ?array
    {
        $row = Db::one('SELECT * FROM {admins} WHERE username = ?', [$username]);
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

    public static function audit(string $action, string $detail = ''): void
    {
        try {
            Db::insert('audit', [
                'admin_id' => (int) (self::$user['id'] ?? ($_SESSION['admin_id'] ?? 0)),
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
