<?php
/**
 * /super-admin — the dashboard. First visit: create the account with the owner email (the
 * ADMIN_EMAIL secret) and a password. After that: email + password (+ optional authenticator
 * code). Forgotten passwords are reset with a one-time link sent by email.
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
// The dashboard script saves forms in place: it sends X-YD-Ajax and gets the next page back
// straight away (see "signed in" below) instead of a redirect.
$ajax = ($_SERVER['HTTP_X_YD_AJAX'] ?? '') === '1';
$flashOf = static function (string $type, string $message, array $extra = []): ?array {
    if ($message === '') {
        return null;
    }
    $undo = (string) ($extra['undo'] ?? '');
    return ['type' => $type, 'msg' => $message, 'undo' => preg_match('/^[a-z]+\.undo$/', $undo) ? $undo : ''];
};
$back = static function (string $type, string $message, string $page, array $extra = []) use ($flashOf): void {
    if (($f = $flashOf($type, $message, $extra)) !== null) {
        $_SESSION['flash'] = $f;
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
    $owners = Auth::ownerEmails();
    $local = Db::driver() === 'sqlite' && in_array(Http::clientIp(), ['127.0.0.1', '::1'], true);
    $locked = $owners === [] && !$local;
    $error = null;
    if ($method === 'POST' && $action === 'setup' && !$locked) {
        $email = Auth::normalizeEmail($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $wait = Auth::lockedFor('setup');
        if ($wait > 0) {
            $error = 'Too many tries. Please wait ' . ceil($wait / 60) . ' minute(s).';
        } elseif ($email === '') {
            $error = 'Please type a valid email address.';
        } elseif ($owners !== [] && !in_array($email, $owners, true)) {
            Auth::recordAttempt('setup', false);
            $error = 'That is not the owner email for this site — use the address saved in the ADMIN_EMAIL secret.';
        } elseif ($password !== (string) ($_POST['confirm'] ?? '')) {
            $error = 'The passwords do not match.';
        } elseif ($problem = Auth::passwordProblem($password, $email)) {
            $error = $problem;
        } else {
            $id = Auth::createAdmin($email, $password);
            Auth::login(Db::one('SELECT * FROM {admins} WHERE id = ?', [$id]));
            Auth::audit('setup', $email);
            $back('ok', Mailer::configured() ? 'Welcome! Your dashboard is ready. 🌸' : 'Welcome! Your dashboard is ready. 🌸 Next: set up Email so you can reset your password if you ever forget it.', Mailer::configured() ? 'dashboard' : 'email');
        }
    }
    $view('setup', ['error' => $error, 'locked' => $locked, 'open' => $owners === [] && $local]);
    exit;
}

/* --------------------------------------------- one-time email links (no sign-in needed) */
$route = (string) ($_GET['p'] ?? '');

if ($route === 'verify') {
    $raw = (string) ($_GET['token'] ?? '');
    $row = Auth::peekToken($raw, 'verify') ?? Auth::peekToken($raw, 'email');
    [$type, $message] = ['error', 'That link has expired or was already used. You can send a new one from Account.'];
    if ($row !== null && Auth::consumeToken($row)) {
        $adminId = (int) $row['admin_id'];
        if ($row['purpose'] === 'email') {
            $new = Auth::normalizeEmail($row['data']);
            $taken = $new === '' ? null : Auth::findByEmail($new);
            if ($new !== '' && ($taken === null || (int) $taken['id'] === $adminId)) {
                Db::update('admins', ['email' => $new, 'username' => mb_substr($new, 0, 60), 'email_verified_at' => time()], 'id = :id', ['id' => $adminId]);
                Auth::audit('email.change', 'confirmed', $adminId);
                [$type, $message] = ['ok', 'Email changed and confirmed. Password resets will go to ' . $new . '. 💌'];
            } else {
                [$type, $message] = ['error', 'That email is already used by another account.'];
            }
        } else {
            Db::update('admins', ['email_verified_at' => time()], 'id = :id', ['id' => $adminId]);
            Auth::audit('email.verify', '', $adminId);
            [$type, $message] = ['ok', 'Email confirmed — password resets will go there. 💌'];
        }
    }
    $back($type, $message, Auth::check() ? 'account' : 'signin');
}

if (!Auth::check() && ($route === 'forgot' || $action === 'forgot')) {
    $error = null;
    $sent = false;
    if ($method === 'POST' && $action === 'forgot') {
        $email = Auth::normalizeEmail($_POST['email'] ?? '');
        if (!RateLimit::hit('forgot-ip:' . Http::ipHash(), 5, 3600) || ($email !== '' && !RateLimit::hit('forgot-mail:' . $email, 3, 3600))) {
            $error = 'Too many requests. Please wait a while and try again.';
        } elseif ($email === '') {
            $error = 'Please type the email you sign in with.';
        } else {
            $admin = Auth::findByEmail($email);
            if ($admin !== null && Mailer::configured() && (string) $admin['email'] !== '') {
                $raw = Auth::issueToken((int) $admin['id'], 'reset', 1800);
                $first = plain(Store::get('identity')['firstName'] ?? 'the');
                [$text, $html] = Mailer::linkMail(
                    'Reset your password',
                    'Someone (hopefully you) asked to reset the password for ' . $first . '’s dashboard. This link works once, for 30 minutes.',
                    'Choose a new password',
                    site_url('super-admin/?p=reset&token=' . $raw),
                    'Didn’t ask for this? Ignore this email — your password stays the same.'
                );
                [$ok] = Mailer::send((string) $admin['email'], 'Reset your password — ' . $first . '’s dashboard', $text, $html);
                Auth::audit('password.forgot', $ok ? 'link sent' : 'email failed', (int) $admin['id']);
            }
            $sent = true;
        }
    }
    $view('forgot', ['error' => $error, 'sent' => $sent, 'mailReady' => Mailer::configured()]);
    exit;
}

if ($route === 'reset' || $action === 'reset') {
    $raw = (string) ($_POST['token'] ?? ($_GET['token'] ?? ''));
    $row = Auth::peekToken($raw, 'reset');
    $error = null;
    if ($row !== null && $method === 'POST' && $action === 'reset') {
        $admin = Db::one('SELECT * FROM {admins} WHERE id = ?', [(int) $row['admin_id']]);
        $password = (string) ($_POST['password'] ?? '');
        if (!RateLimit::hit('reset-ip:' . Http::ipHash(), 10, 3600)) {
            $error = 'Too many tries. Please wait a while.';
        } elseif ($password !== (string) ($_POST['confirm'] ?? '')) {
            $error = 'The passwords do not match.';
        } elseif ($problem = Auth::passwordProblem($password, (string) ($admin['email'] ?? ''))) {
            $error = $problem;
        } elseif ($admin !== null && Auth::consumeToken($row)) {
            $adminId = (int) $admin['id'];
            Db::update('admins', ['pass_hash' => Auth::hash($password), 'email_verified_at' => (int) $admin['email_verified_at'] ?: time()], 'id = :id', ['id' => $adminId]);
            Db::query('DELETE FROM {tokens} WHERE admin_id = ? AND purpose = ? AND used_at = 0', [$adminId, 'reset']);
            Auth::logoutEverywhere($adminId);
            Auth::audit('password.reset', '', $adminId);
            $back('ok', 'Password changed. Sign in with your new password. 💕', 'signin');
        } else {
            $row = null;
        }
    }
    $view('reset', ['valid' => $row !== null, 'token' => $raw, 'error' => $error]);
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
        $login = strtolower(clean_text($_POST['email'] ?? '', 190));
        $key = Auth::throttleKey($login);
        $wait = Auth::lockedFor($key);
        if ($wait > 0) {
            $error = 'Too many attempts. Please wait ' . ceil($wait / 60) . ' minute(s) and try again.';
        } else {
            $admin = Auth::verifyPassword($login, (string) ($_POST['password'] ?? ''));
            Auth::recordAttempt($key, $admin !== null);
            if ($admin === null) {
                $error = 'Email or password is not right.';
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
        $key = Auth::throttleKey((string) (($admin['email'] ?? '') !== '' ? $admin['email'] : ($admin['username'] ?? '')));
        $wait = Auth::lockedFor($key);
        if ($wait > 0) {
            $error = 'Too many attempts. Please wait a few minutes.';
        } elseif ($admin && $secret && Totp::verify($secret, (string) ($_POST['code'] ?? ''))) {
            unset($_SESSION['pending_2fa']);
            Auth::recordAttempt($key, true);
            Auth::login($admin);
            Auth::audit('login', '2fa');
            $back('ok', 'Hello again! 💕', 'dashboard');
        } else {
            Auth::recordAttempt($key, false);
            $error = 'That code did not match. Codes change every 30 seconds.';
        }
    }
    $view('login', ['error' => $error, 'twoFactor' => (bool) $pending, 'flash' => $flash]);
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
        $result = Admin::handle($action, $_POST);
    } catch (Throwable $e) {
        yd_log('error', 'admin ' . $action . ': ' . $e->getMessage());
        $result = ['error', config('debug') ? $e->getMessage() : 'Something went wrong while saving. Please try again.', (string) ($_GET['p'] ?? 'dashboard')];
    }
    [$type, $message, $target] = $result;
    $type = $type === 'quiet' ? 'ok' : $type;
    $extra = (array) ($result[3] ?? []);
    if (!$ajax) {
        $back($type, $message, $target, $extra);
    }
    // In-place save: render the page the redirect would have opened, and say where that is.
    $flash = $flashOf($type, $message, $extra);
    [$query, $hash] = array_pad(explode('#', $target, 2), 2, '');
    parse_str('p=' . $query, $_GET);
    header('X-YD-Url: ' . str_replace(["\r", "\n"], '', '/super-admin/?p=' . $query . ($hash !== '' ? '#' . $hash : '')));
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
