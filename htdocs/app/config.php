<?php
/**
 * Site configuration — safe to commit (no secrets here).
 *
 * The database password is written to app/config.local.php by the deploy workflow
 * (GitHub secret FTP_PASSWORD or DB_PASSWORD). That file is git-ignored.
 * InfinityFree uses one password for FTP, MySQL and the control panel.
 */
defined('YD') || exit;

$config = [
    'site_url' => 'https://yunishadhungana.com.np',
    'timezone' => 'Asia/Kathmandu',
    'debug'    => false,

    'db' => [
        'driver'  => 'mysql',                    // mysql (InfinityFree) or sqlite (local preview)
        'host'    => 'sql109.infinityfree.com',
        'port'    => 3306,
        'name'    => 'if0_36586694_yunudb',
        'user'    => 'if0_36586694',
        'pass'    => '',                         // set in config.local.php — never commit it
        'prefix'  => 'yd_',
        'path'    => '',                         // sqlite only; default storage/data/site.sqlite
    ],

    // Optional 32+ character secret for encrypting API keys. When empty, a random key is
    // generated once on the server in storage/keys/ (never uploaded, never in git).
    'app_key' => '',
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;
