<?php
/**
 * Copy to config.local.php for a local preview (php -S) — that file is git-ignored.
 * On InfinityFree the deploy workflow writes config.local.php for you from GitHub secrets.
 */
defined('YD') || exit;

return [
    'site_url' => 'http://localhost:8080',
    'debug'    => true,
    'db'       => [
        'driver' => 'sqlite',     // no MySQL needed locally
        // 'driver' => 'mysql', 'host' => '127.0.0.1', 'name' => 'yunudb', 'user' => 'root', 'pass' => 'secret',
    ],
    'mail'     => ['driver' => 'log'],   // write emails to storage/logs/mail.log instead of sending them
    // 'admin_email' => 'you@example.com',  // only needed to test the owner check with MySQL
];
