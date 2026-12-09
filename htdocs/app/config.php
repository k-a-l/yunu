<?php
/**
 * Site configuration — safe to commit (no secrets here).
 *
 * The deploy workflow writes app/config.local.php (git-ignored) with the database password
 * (GitHub secret FTP_PASSWORD or DB_PASSWORD) and the MySQL hostname (variable DB_HOST).
 * InfinityFree uses one password for FTP, MySQL and the control panel.
 */
defined('YD') || exit;

$config = [
    'site_url' => 'https://yunishadhungana.com.np',
    'timezone' => 'Asia/Kathmandu',
    'debug'    => false,

    'db' => [
        'driver'  => 'mysql',                    // mysql (InfinityFree) or sqlite (local preview)
        'host'    => '',                         // sqlNNN.infinityfree.com — from the DB_HOST variable
        'port'    => 3306,
        'name'    => 'if0_38007276_yunudb',
        'user'    => 'if0_38007276',
        'pass'    => '',                         // set in config.local.php — never commit it
        'prefix'  => 'yd_',
        'path'    => '',                         // sqlite only; default storage/data/site.sqlite
    ],

    // Optional 32+ character secret for encrypting API keys. When empty, a random key is
    // generated once on the server in storage/keys/ (never uploaded, never in git).
    'app_key' => '',

    // The email allowed to create the first dashboard account (GitHub secret ADMIN_EMAIL,
    // written to config.local.php by the deploy). Several owners: separate with commas.
    'admin_email' => '',

    // Outgoing email (password resets) is set up in the dashboard → Email.
    // driver 'log' writes messages to storage/logs/mail.log instead (local preview, smoke test).
    'mail' => ['driver' => 'smtp', 'cafile' => ''],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;
