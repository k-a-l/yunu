<?php
/**
 * End-to-end smoke test (used by CI, runnable locally):
 *   php tools/smoke-test.php
 * Starts PHP's built-in server on a throwaway SQLite database, renders every mood and every
 * generated file, checks private folders are refused, then creates an admin, signs in and
 * opens every dashboard page. Rendered pages are saved to smoke-output/ for html-validate.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$root = dirname(__DIR__);
$out = $root . '/smoke-output';

// Serve a throwaway copy so the test never writes into the repository.
$docroot = sys_get_temp_dir() . '/yd-smoke-site-' . getmypid();
$copy = static function (string $from, string $to) use (&$copy): void {
    @mkdir($to, 0755, true);
    foreach (scandir($from) ?: [] as $name) {
        if ($name === '.' || $name === '..' || $name === 'config.local.php') {
            continue;
        }
        $src = "$from/$name";
        is_dir($src) ? $copy($src, "$to/$name") : copy($src, "$to/$name");
    }
};
$copy($root . '/htdocs', $docroot);
foreach (['storage/cache/site.php', 'storage/keys/app.key.php'] as $stale) {
    @unlink("$docroot/$stale");
}
$db = sys_get_temp_dir() . '/yd-smoke-' . getmypid() . '.sqlite';
$port = 18000 + random_int(0, 999);
$base = "http://127.0.0.1:$port";
@mkdir($out, 0755, true);

$serve = static function (int $port, array $env) use ($docroot) {
    $cmd = sprintf('exec php -S 127.0.0.1:%d -t %s %s', $port, escapeshellarg($docroot), escapeshellarg(__DIR__ . '/dev-router.php'));
    $log = sys_get_temp_dir() . '/yd-smoke-server.log';
    $proc = proc_open($cmd, [['pipe', 'r'], ['file', $log, 'a'], ['file', $log, 'a']], $pipes, $docroot, $env + getenv());
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
        usleep(100000);
    }
    return $proc;
};
// The site on a throwaway SQLite database, and the same files as a fresh InfinityFree
// account sees them before the database exists (MySQL with no host or password).
$proc = $serve($port, ['YD_DB_DRIVER' => 'sqlite', 'YD_DB_PATH' => $db, 'YD_SITE_URL' => $base, 'YD_DEBUG' => '0']);
$noDbBase = 'http://127.0.0.1:' . ($port + 1000);
$noDb = $serve($port + 1000, ['YD_DB_DRIVER' => 'mysql', 'YD_SITE_URL' => $noDbBase, 'YD_DEBUG' => '0']);
register_shutdown_function(static function () use ($proc, $noDb, $db, $docroot) {
    proc_terminate($proc);
    proc_terminate($noDb);
    foreach ([$db, $db . '-wal', $db . '-shm'] as $f) {
        @unlink($f);
    }
    exec('rm -rf ' . escapeshellarg($docroot));
});

$failures = 0;
$check = static function (bool $ok, string $label) use (&$failures): void {
    echo ($ok ? "  ✓ " : "  ✗ ") . $label . "\n";
    if (!$ok) {
        $failures++;
        if (getenv('GITHUB_ACTIONS')) {
            echo "::error::Smoke test failed: $label\n";
        }
    }
};
$jar = tempnam(sys_get_temp_dir(), 'ydjar');
$http = static function (string $method, string $path, array $post = [], array $headers = []) use ($base, $jar): array {
    $ch = curl_init(str_starts_with($path, 'http') ? $path : $base . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_HTTPHEADER => array_merge(['Origin: ' . $base], $headers),
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $size = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    return [$status, substr($raw, 0, $size), substr($raw, $size)];
};
$clean = static fn (string $html): bool => !preg_match('/(Warning|Notice|Deprecated|Fatal error|Parse error)\s*:/', $html);

echo "Files\n";
// InfinityFree's FTPS server breaks the TLS data connection when an empty file is uploaded,
// which stops the whole deploy, so every uploaded file needs content (deploy excludes skipped).
$empty = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/htdocs', FilesystemIterator::SKIP_DOTS)) as $file) {
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if ($file->isFile() && $file->getSize() === 0 && !preg_match('#^htdocs/(storage/(cache|keys|tmp|logs|data)|media/uploads)/#', $relative)) {
        $empty[] = $relative;
    }
}
$check($empty === [], 'no empty files to upload' . ($empty ? ' — add content to: ' . implode(', ', $empty) : ''));

echo "Before the database exists\n";
[$s, , $html] = $http('GET', $noDbBase . '/');
$check($s === 200 && str_contains($html, 'data-template="blossom"') && $clean($html), 'public site renders its built-in content');
[$s, , $html] = $http('GET', $noDbBase . '/super-admin/');
$check($s === 503 && str_contains($html, 'DB_HOST') && str_contains($html, 'not set yet') && $clean($html), '/super-admin lists the setup steps');
file_put_contents("$out/admin-nodb.html", $html);
$check(!is_file("$docroot/storage/cache/site.php"), 'nothing cached while the database is missing');
proc_terminate($noDb);

echo "Public site\n";
[$s, , $html] = $http('GET', '/');
$check($s === 200 && str_contains($html, 'data-template="blossom"'), 'home page renders (Blossom)');
$check($clean($html), 'home page has no PHP warnings');
file_put_contents("$out/blossom.html", $html);
foreach (['ethereal', 'diary', 'noir', 'editorial'] as $mood) {
    [$s, , $html] = $http('GET', '/?mood=' . $mood);
    $check($s === 200 && str_contains($html, 'data-template="' . $mood . '"') && $clean($html), "mood “{$mood}” renders");
    file_put_contents("$out/$mood.html", $html);
}
[$s, , $html] = $http('GET', '/contact');
$check($s === 200, '/contact renders');
[$s, , $body] = $http('GET', '/robots.txt');
$check($s === 200 && str_contains($body, 'User-agent: GPTBot') && str_contains($body, 'Sitemap:'), 'robots.txt with AI-crawler rules');
[$s, , $body] = $http('GET', '/sitemap.xml');
$check($s === 200 && str_contains($body, '<urlset'), 'sitemap.xml');
[$s, , $body] = $http('GET', '/site.webmanifest');
$check($s === 200 && is_array(json_decode($body, true)), 'site.webmanifest is JSON');
[$s, , $body] = $http('GET', '/.well-known/security.txt');
$check($s === 200 && str_contains($body, 'Contact:') && str_contains($body, 'Expires:'), 'security.txt (RFC 9116 fields)');
[$s] = $http('GET', '/does-not-exist');
$check($s === 404, 'unknown path → 404');
foreach (['/app/config.php', '/storage/cache/site.php', '/app/seed/defaults.php', '/.htaccess'] as $private) {
    [$s] = $http('GET', $private);
    $check($s === 403, "private path refused: $private");
}
[$s, , $body] = $http('GET', '/api/note.php');
$token = (string) (json_decode($body, true)['token'] ?? '');
$check($s === 200 && $token !== '', 'note form token');
[$s] = $http('POST', '/api/companion.php', [], ['X-Requested-With: yd']);
$check($s === 409, 'companion proxy refuses when no key is configured');

echo "Dashboard\n";
[$s, , $html] = $http('GET', '/super-admin/');
$check($s === 200 && str_contains($html, 'name="action" value="setup"'), 'first-run setup page');
preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $m);
[$s, $headers] = $http('POST', '/super-admin/', ['_csrf' => $m[1] ?? '', 'action' => 'setup', 'username' => 'smoketest', 'password' => 'a lovely long password', 'confirm' => 'a lovely long password']);
$check($s === 303 && str_contains($headers, 'p=dashboard'), 'admin account created and signed in');
foreach (['dashboard', 'content', 'photos', 'socials', 'design', 'companion', 'protection', 'seo', 'notes', 'account', 'system'] as $page) {
    [$s, , $html] = $http('GET', '/super-admin/?p=' . $page);
    $check($s === 200 && $clean($html) && str_contains($html, 'class="main"'), "dashboard page: $page");
}
[$s] = $http('POST', '/super-admin/api.php?action=photo.reorder', [], ['X-CSRF-Token: wrong']);
$check($s === 403, 'dashboard API rejects a bad CSRF token');

echo $failures === 0 ? "\nAll smoke tests passed.\n" : "\n$failures smoke test(s) failed.\n";
exit($failures === 0 ? 0 : 1);
