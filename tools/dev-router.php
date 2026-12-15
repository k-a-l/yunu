<?php
// Local preview router for PHP's built-in server — mirrors the .htaccess rules.
//   php -S localhost:8080 -t htdocs tools/dev-router.php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = $_SERVER['DOCUMENT_ROOT'];
if (preg_match('~^/(app|storage)(/|$)~', $uri) || preg_match('~(^|/)\.(?!well-known/)~', $uri)) { http_response_code(403); echo 'Forbidden'; return true; }
$map = ['/robots.txt' => '/robots.php', '/sitemap.xml' => '/sitemap.php', '/site.webmanifest' => '/manifest.php', '/sw.js' => '/sw.php', '/offline' => '/offline.php', '/.well-known/security.txt' => '/security.php', '/contact' => '/index.php', '/super-admin' => '/super-admin/index.php'];
if (isset($map[$uri])) { $_SERVER['SCRIPT_NAME'] = $map[$uri]; require $root . $map[$uri]; return true; }
if (is_dir($root . $uri) && is_file($root . rtrim($uri, '/') . '/index.php')) { require $root . rtrim($uri, '/') . '/index.php'; return true; }
if (is_file($root . $uri)) { return false; }
require $root . '/404.php'; return true;
