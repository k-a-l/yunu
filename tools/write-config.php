<?php
/**
 * Deploy helper (GitHub Actions): writes htdocs/app/config.local.php from environment
 * variables so the database password never lives in git. Values are exported with
 * var_export, so quotes or backslashes in passwords are safe.
 *   DB_PASSWORD (required) · DB_HOST · DB_NAME · DB_USER · APP_KEY · SITE_URL · ADMIN_EMAIL
 * Without DB_HOST the site still deploys: it shows its built-in content and /super-admin
 * lists the remaining setup steps. ADMIN_EMAIL is the owner email (or a comma-separated
 * list): only that address may create the dashboard account.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$get = static fn (string $k): string => trim((string) getenv($k));
$warn = static function (string $title, string $message): void {
    echo getenv('GITHUB_ACTIONS') === 'true' ? "::warning title=$title::$message\n" : "Warning: $message\n";
};
$config = ['db' => []];
foreach (['name' => 'DB_NAME', 'user' => 'DB_USER', 'pass' => 'DB_PASSWORD'] as $key => $var) {
    if ($get($var) !== '') {
        $config['db'][$key] = $get($var);
    }
}
if (empty($config['db']['pass'])) {
    fwrite(STDERR, "DB_PASSWORD is empty — set the FTP_PASSWORD (or DB_PASSWORD) secret.\n");
    exit(1);
}

// MySQL hostname such as sql123.infinityfree.com (a pasted "mysql://" or ":3306" is tolerated).
$host = rtrim((string) preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $get('DB_HOST')), '/');
if (preg_match('/^(.+):(\d{2,5})$/', $host, $m)) {
    $host = $m[1];
    $config['db']['port'] = (int) $m[2];
}
if ($host === '') {
    $warn('Database not connected yet', 'Add the DB_HOST repository variable (the MySQL hostname from InfinityFree → MySQL Databases), then run this workflow again. Until then the site shows its built-in content.');
} elseif (!preg_match('/^[A-Za-z0-9.-]{1,253}$/', $host)) {
    $warn('DB_HOST ignored', 'DB_HOST should be just a hostname, like sql123.infinityfree.com.');
} else {
    $config['db']['host'] = $host;
}

$owners = array_values(array_filter(array_map(static fn (string $x): string => strtolower(trim($x)), explode(',', $get('ADMIN_EMAIL'))), static fn (string $x): bool => $x !== ''));
if ($owners === []) {
    $warn('Owner email not set', 'Add the ADMIN_EMAIL secret (the email allowed to create the dashboard account) and run this workflow again. Until then /super-admin stays locked for new sign-ups. Not needed once the account exists.');
} elseif (array_filter($owners, static fn (string $x): bool => !filter_var($x, FILTER_VALIDATE_EMAIL) || strlen($x) > 190) !== []) {
    $warn('ADMIN_EMAIL ignored', 'ADMIN_EMAIL should be an email address, or several separated by commas.');
} else {
    $config['admin_email'] = implode(',', $owners);
}

if ($get('APP_KEY') !== '') {
    $config['app_key'] = $get('APP_KEY');
}
if ($get('SITE_URL') !== '') {
    $config['site_url'] = rtrim($get('SITE_URL'), '/');
}
$file = dirname(__DIR__) . '/htdocs/app/config.local.php';
$code = "<?php\n// Written by the deploy workflow — do not commit.\ndefined('YD') || exit;\n\nreturn " . var_export($config, true) . ";\n";
if (file_put_contents($file, $code) === false) {
    fwrite(STDERR, "Could not write $file\n");
    exit(1);
}
printf(
    "Wrote app/config.local.php (host %s, database %s, user %s, owner email %s)\n",
    $config['db']['host'] ?? 'not set',
    $config['db']['name'] ?? 'default',
    $config['db']['user'] ?? 'default',
    isset($config['admin_email']) ? 'set' : 'not set'
);
