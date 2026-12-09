<?php
/**
 * Deploy helper (GitHub Actions): writes htdocs/app/config.local.php from environment
 * variables so the database password never lives in git. Values are exported with
 * var_export, so quotes or backslashes in passwords are safe.
 *   DB_PASSWORD (required) · DB_HOST · DB_NAME · DB_USER · APP_KEY · SITE_URL
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$get = static fn (string $k): string => trim((string) getenv($k));
$config = ['db' => []];
foreach (['host' => 'DB_HOST', 'name' => 'DB_NAME', 'user' => 'DB_USER', 'pass' => 'DB_PASSWORD'] as $key => $var) {
    if ($get($var) !== '') {
        $config['db'][$key] = $get($var);
    }
}
if (empty($config['db']['pass'])) {
    fwrite(STDERR, "DB_PASSWORD is empty — set the FTP_PASSWORD (or DB_PASSWORD) secret.\n");
    exit(1);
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
echo "Wrote app/config.local.php (host " . ($config['db']['host'] ?? 'default') . ", database " . ($config['db']['name'] ?? 'default') . ")\n";
