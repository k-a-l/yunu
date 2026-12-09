<?php
/**
 * Yuneesha Dhungana — application bootstrap.
 *
 * Every public entry point defines YD and requires this file. Nothing in app/ can be
 * opened directly: .htaccess refuses the folder and every file starts with a guard.
 */
defined('YD') || exit;

const YD_VERSION = '2.2.0';
const YD_SCHEMA  = 2;

define('YD_ROOT', dirname(__DIR__));      // htdocs/
define('YD_APP', __DIR__);                // htdocs/app
define('YD_STORAGE', YD_ROOT . '/storage');

error_reporting(E_ALL);
if (function_exists('ini_set')) { @ini_set('display_errors', '0'); }
if (function_exists('ini_set')) { @ini_set('log_errors', '1'); }
if (function_exists('ini_set')) { @ini_set('default_charset', 'UTF-8'); }

spl_autoload_register(static function (string $class): void {
    $file = YD_APP . '/lib/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require YD_APP . '/lib/helpers.php';

$GLOBALS['yd_config'] = (static function (): array {
    $config = require YD_APP . '/config.php';

    // Environment overrides (CI smoke test, local preview). Never needed on InfinityFree.
    $env = [
        'YD_DB_DRIVER' => 'db.driver', 'YD_DB_PATH' => 'db.path', 'YD_DB_HOST' => 'db.host',
        'YD_DB_NAME' => 'db.name', 'YD_DB_USER' => 'db.user', 'YD_DB_PASS' => 'db.pass',
        'YD_SITE_URL' => 'site_url', 'YD_DEBUG' => 'debug', 'YD_ADMIN_EMAIL' => 'admin_email',
        'YD_MAIL_DRIVER' => 'mail.driver', 'YD_MAIL_CAFILE' => 'mail.cafile',
    ];
    foreach ($env as $var => $path) {
        $value = getenv($var);
        if ($value === false || $value === '') {
            continue;
        }
        $ref = &$config;
        foreach (explode('.', $path) as $key) {
            $ref = &$ref[$key];
        }
        $ref = $var === 'YD_DEBUG' ? (bool) (int) $value : $value;
        unset($ref);
    }
    return $config;
})();

date_default_timezone_set((string) config('timezone', 'UTC'));
Db::$cfg = (array) config('db', []);

if (config('debug')) {
    if (function_exists('ini_set')) { @ini_set('display_errors', '1'); }
}

set_exception_handler(static function (Throwable $e): void {
    yd_log('error', get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (defined('YD_API')) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['ok' => false, 'error' => config('debug') ? $e->getMessage() : 'Something went wrong. Please try again.']);
        return;
    }
    $message = config('debug') ? e($e->getMessage()) : 'Something went wrong on our side. Please try again in a moment.';
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Oops</title><body style="font-family:system-ui;background:#fff6f8;color:#4a2b38;display:grid;place-items:center;min-height:100vh;margin:0">'
        . '<div style="text-align:center;padding:24px"><p style="font-size:48px;margin:0">🌸</p><h1 style="font-weight:600">Oops</h1><p>' . $message . '</p></div>';
});
