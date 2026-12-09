<?php
/**
 * /super-admin — the dashboard. First visit: prove ownership with the database password and
 * create the admin account. After that: username + password (+ optional authenticator code).
 */
define('YD', true);
require __DIR__ . '/../app/bootstrap.php';

Http::securityHeaders('admin');
header('Content-Type: text/html; charset=utf-8');

$view = static function (string $name, array $vars = []): void {
    extract($vars, EXTR_SKIP);
    include YD_APP . '/views/admin/' . $name . '.php';
};

if (!Db::available()) {
    http_response_code(503);
    $view('nodb', ['error' => Db::lastError()]);
    exit;
}
Schema::ensure();
Auth::start();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$back = static function (string $type, string $message, string $page): void {
    if ($message !== '') {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
    }
    $hash = '';
    if (str_contains($page, '#')) {
        [$page, $hash] = explode('#', $page, 2);
        $hash = '#' . $hash;
    }
    Http::redirect('/super-admin/?p=' . $page . $hash);
};

$method = Http::method();
$action = (string) ($_POST['action'] ?? '');
if ($method === 'POST' && (!Auth::verifyCsrf($_POST['_csrf'] ?? null) || !Http::sameOrigin())) {
    $back('error', 'Your session expired — please try again.', (string) ($_GET['p'] ?? 'dashboard'));
}

/* ------------------------------------------------------------ first run */
if (!Auth::hasAdmins()) {
    $error = null;
    if ($method === 'POST' && $action === 'setup') {
        $username = strtolower(clean_text($_POST['username'] ?? '', 60));
        $password = (string) ($_POST['password'] ?? '');
        $ownerKey = (string) ($_POST['owner_key'] ?? '');
        $local = Db::driver() === 'sqlite' && in_array(Http::clientIp(), ['127.0.0.1', '::1'], true);
        $expected = (string) config('db.pass', '');
        $wait = Auth::lockedFor('setup');
        if ($wait > 0) {
            $error = 'Too many tries. Please wait ' . ceil($wait / 60) . ' minute(s).';
        } elseif (!$local && ($expected === '' || !hash_equals($expected, $ownerKey))) {
            Auth::recordAttempt('setup', false);
            $error = 'That is not the database password for this site.';
        } elseif (!preg_match('/^[a-z0-9._-]{3,40}$/', $username)) {
            $error = 'Username: 3–40 letters, numbers, dots, dashes or underscores.';
        } elseif ($password !== (string) ($_POST['confirm'] ?? '')) {
            $error = 'The passwords do not match.';
        } elseif ($problem = Auth::passwordProblem($password, $username)) {
            $error = $problem;
        } else {
            $id = Auth::createAdmin($username, $password);
            Auth::login(Db::one('SELECT * FROM {admins} WHERE id = ?', [$id]));
            Auth::audit('setup', $username);
            $back('ok', 'Welcome! Your dashboard is ready. 🌸', 'dashboard');
        }
    }
    $view('setup', ['error' => $error, 'local' => Db::driver() === 'sqlite']);
    exit;
}

/* ------------------------------------------------------------ sign in */
if (!Auth::check()) {
    $error = null;
    $pending = $_SESSION['pending_2fa'] ?? null;
    if ($pending && time() - (int) $pending['at'] > 300) {
        unset($_SESSION['pending_2fa']);
        $pending = null;
    }
    if ($method === 'POST' && $action === 'login') {
        $username = strtolower(clean_text($_POST['username'] ?? '', 60));
        $wait = Auth::lockedFor($username);
        if ($wait > 0) {
            $error = 'Too many attempts. Please wait ' . ceil($wait / 60) . ' minute(s) and try again.';
        } else {
            $admin = Auth::verifyPassword($username, (string) ($_POST['password'] ?? ''));
            Auth::recordAttempt($username, $admin !== null);
            if ($admin === null) {
                $error = 'Username or password is not right.';
            } elseif ((int) $admin['totp_enabled'] === 1) {
                session_regenerate_id(true);
                $_SESSION['pending_2fa'] = ['id' => (int) $admin['id'], 'at' => time()];
                $pending = $_SESSION['pending_2fa'];
            } else {
                Auth::login($admin);
                Auth::audit('login');
                $back('ok', 'Hello again! 💕', 'dashboard');
            }
        }
    } elseif ($method === 'POST' && $action === 'login.2fa' && $pending) {
        $admin = Db::one('SELECT * FROM {admins} WHERE id = ?', [(int) $pending['id']]);
        $secret = Vault::decrypt($admin['totp_secret'] ?? null);
        $wait = Auth::lockedFor((string) ($admin['username'] ?? ''));
        if ($wait > 0) {
            $error = 'Too many attempts. Please wait a few minutes.';
        } elseif ($admin && $secret && Totp::verify($secret, (string) ($_POST['code'] ?? ''))) {
            unset($_SESSION['pending_2fa']);
            Auth::recordAttempt((string) $admin['username'], true);
            Auth::login($admin);
            Auth::audit('login', '2fa');
            $back('ok', 'Hello again! 💕', 'dashboard');
        } else {
            Auth::recordAttempt((string) ($admin['username'] ?? ''), false);
            $error = 'That code did not match. Codes change every 30 seconds.';
        }
    }
    $view('login', ['error' => $error, 'twoFactor' => (bool) $pending]);
    exit;
}

/* ------------------------------------------------------------ signed in */
$user = Auth::user();
if ($method === 'POST') {
    if ($action === 'logout') {
        Auth::audit('logout');
        Auth::logout();
        Http::redirect('/super-admin/');
    }
    try {
        [$type, $message, $page] = Admin::handle($action, $_POST);
    } catch (Throwable $e) {
        yd_log('error', 'admin ' . $action . ': ' . $e->getMessage());
        [$type, $message, $page] = ['error', config('debug') ? $e->getMessage() : 'Something went wrong while saving. Please try again.', (string) ($_GET['p'] ?? 'dashboard')];
    }
    $back($type === 'quiet' ? 'ok' : $type, $message, $page);
}

$page = (string) ($_GET['p'] ?? 'dashboard');
if (!isset(Admin::NAV[$page])) {
    $page = 'dashboard';
}
if ($page === 'system' && isset($_GET['export'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="yuneesha-backup-' . date('Y-m-d') . '.json"');
    echo json_encode(Admin::exportBackup(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$view('layout', [
    'page' => $page,
    'user' => $user,
    'flash' => $flash,
    'site' => Store::snapshot(),
    'settings' => Store::settings(),
    'unread' => (int) Db::value('SELECT COUNT(*) FROM {notes} WHERE is_read = 0'),
    'view' => $view,
]);
