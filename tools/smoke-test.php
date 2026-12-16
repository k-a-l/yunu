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
$owner = 'owner@example.com';
$proc = $serve($port, ['YD_DB_DRIVER' => 'sqlite', 'YD_DB_PATH' => $db, 'YD_SITE_URL' => $base, 'YD_DEBUG' => '0', 'YD_ADMIN_EMAIL' => $owner, 'YD_MAIL_DRIVER' => 'log']);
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
$check(!str_contains($html, 'data-app=') && !str_contains($html, 'rel="manifest"'), 'without a database the dashboard leaves the app (service worker) alone');
file_put_contents("$out/admin-nodb.html", $html);
$check(!is_file("$docroot/storage/cache/site.php"), 'nothing cached while the database is missing');
proc_terminate($noDb);

echo "Public site\n";
[$s, , $html] = $http('GET', '/');
$check($s === 200 && str_contains($html, 'data-template="blossom"'), 'home page renders (Blossom)');
$check($clean($html), 'home page has no PHP warnings');
file_put_contents("$out/blossom.html", $html);
preg_match_all("/^        '([a-z]+)' => \\[\\s*\n\\s*'label'/m", (string) file_get_contents("$docroot/app/lib/Theme.php"), $tm);
$moods = array_values(array_diff($tm[1], ['blossom']));
$check(count($moods) >= 8 && in_array('natural', $moods, true) && in_array('minimal', $moods, true), 'every mood in Theme::TEMPLATES is listed (' . (count($moods) + 1) . ')');
foreach ($moods as $mood) {
    $check(is_file("$docroot/app/templates/$mood/template.php") && is_file("$docroot/assets/themes/$mood/style.css"), "mood “{$mood}” has a template and a stylesheet");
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
$man = (array) json_decode($body, true);
$iconFiles = array_map(static fn ($i) => $docroot . strtok((string) $i['src'], '?'), array_merge((array) ($man['icons'] ?? []), (array) ($man['screenshots'] ?? [])));
$check(($man['id'] ?? '') === '/' && ($man['display'] ?? '') === 'standalone' && str_starts_with((string) ($man['start_url'] ?? ''), '/')
    && in_array('maskable', array_column((array) ($man['icons'] ?? []), 'purpose'), true) && count((array) ($man['screenshots'] ?? [])) === 2
    && array_filter($iconFiles, static fn ($f) => !is_file($f)) === [], 'manifest is installable: id, standalone, maskable icons and screenshots that exist');
[$s, $headers, $body] = $http('GET', '/sw.js');
$check($s === 200 && stripos($headers, 'application/javascript') !== false && stripos($headers, 'no-store') !== false && str_contains($body, 'const PRECACHE') && str_contains($body, '"/offline"'), 'service worker at /sw.js, never cached, with an offline page');
[$s, $headers, $body] = $http('GET', '/offline');
$check($s === 200 && stripos($headers, 'X-YD-Page:') !== false && str_contains($body, 'You’re offline') && str_contains($body, 'noindex'), 'offline page');
[$s, $headers, $body] = $http('GET', '/');
$check(stripos($headers, 'X-YD-Page:') !== false && str_contains($body, 'rel="manifest"') && str_contains($body, 'apple-mobile-web-app-capable') && str_contains($body, '"pwa":{"on":true'), 'pages carry the app tags for Android, iPhone and computers');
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
$csrfOf = static function (string $html): string {
    preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $m);
    return $m[1] ?? '';
};
$mailLog = static fn (): string => (string) @file_get_contents("$docroot/storage/logs/mail.log");
$pw = 'a lovely long password';
[$s, , $html] = $http('GET', '/super-admin/');
$check($s === 200 && str_contains($html, 'name="action" value="setup"') && str_contains($html, 'name="email"') && !str_contains($html, 'owner_key'), 'first-run setup asks for email + password (no database password)');
[$s, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'setup', 'email' => 'someone@else.example', 'password' => $pw, 'confirm' => $pw]);
$check($s === 200 && str_contains($html, 'not the owner email'), 'setup refuses an email that is not ADMIN_EMAIL');
[$s, $headers] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'setup', 'email' => 'Owner@Example.com', 'password' => $pw, 'confirm' => $pw]);
$check($s === 303 && str_contains($headers, 'p=dashboard'), 'owner account created with email and signed in');
foreach (['dashboard', 'content', 'photos', 'socials', 'design', 'companion', 'protection', 'seo', 'notes', 'account', 'email', 'app', 'system'] as $page) {
    [$s, , $html] = $http('GET', '/super-admin/?p=' . $page);
    $check($s === 200 && $clean($html) && str_contains($html, 'class="main"'), "dashboard page: $page");
    if ($page === 'email' || $page === 'account') {
        file_put_contents("$out/admin-$page.html", $html);
    }
}
[$s] = $http('POST', '/super-admin/api.php?action=photo.reorder', [], ['X-CSRF-Token: wrong']);
$check($s === 403, 'dashboard API rejects a bad CSRF token');

echo "Theme schedule\n";
[, , $html] = $http('GET', '/super-admin/?p=design');
$check(str_contains($html, 'id="schedule"') && str_contains($html, 'Showing right now'), 'design page shows the schedule and the current theme');
[$s, $headers] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.save',
    'rules' => [['template' => 'noir', 'label' => 'Always night', 'enabled' => '1'], ['template' => 'diary', 'enabled' => '1', 'days' => ['1', '2', '3', '4', '5', '6', '7']], ['template' => '']]]);
$check($s === 303 && str_contains($headers, 'p=design'), 'schedule saved');
[, , $html] = $http('GET', '/');
$check(str_contains($html, 'data-template="noir"'), 'a matching rule switches the public theme (over a saved visitor pick)');
[, , $html] = $http('GET', '/?mood=diary');
$check(str_contains($html, 'data-template="diary"'), 'a visitor’s explicit pick still wins on that visit');
[, , $html] = $http('GET', '/super-admin/?p=design');
$check(str_contains($html, 'Always night') && str_contains($html, '— scheduled'), 'dashboard shows which rule is active');
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.save', 'move' => '1:up',
    'rules' => [['template' => 'noir', 'label' => 'Always night', 'enabled' => '1'], ['template' => 'diary', 'enabled' => '1']]]);
[, , $html] = $http('GET', '/');
$check(str_contains($html, 'data-template="diary"'), 'moving a rule up changes which one wins');
[, , $html] = $http('GET', '/super-admin/?p=design');
file_put_contents("$out/admin-design.html", $html);
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.save', 'rules' => [['template' => 'noir', 'remove' => '1'], ['template' => 'diary', 'remove' => '1']]]);
[, , $html] = $http('GET', '/super-admin/?p=design');
$check(!str_contains($html, '— scheduled') && !str_contains($html, 'Always night'), 'removing rules clears the schedule');

echo "Theme schedule: one rule at a time\n";
$ajax = ['X-YD-Ajax: 1'];
$xUrl = static fn (string $headers): string => preg_match('/^X-YD-Url:\s*(\S+)/mi', $headers, $m) ? $m[1] : '';
$ruleIds = static fn (string $html): array => preg_match_all('/id="rule-([a-z0-9]+)"/', $html, $m) ? $m[1] : [];
[, , $html] = $http('GET', '/super-admin/?p=design');
$check(str_contains($html, 'No rules yet') && str_contains($html, 'data-schedule-add') && substr_count($html, 'data-preset=') === 4, 'empty schedule offers “Add a rule” with quick-start presets');
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.add', 'edit' => 'noir', 'template' => ''], $ajax);
$check($s === 200 && str_contains($html, 'flash--error') && str_contains($html, 'Choose which theme'), 'adding a rule without a theme is refused');
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.add', 'edit' => 'noir', 'template' => 'noir', 'label' => 'Evenings', 'start' => '00:00', 'end' => '', 'enabled' => '1'], $ajax);
$check($s === 200 && $xUrl($headers) === '/super-admin/?p=design&edit=noir#schedule' && str_contains($html, 'class="main"') && str_contains($html, 'Rule added: Evenings'), 'in-place save: the next page comes straight back with X-YD-Url (theme editor kept)');
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.add', 'template' => 'diary', 'days' => ['1', '2', '3', '4', '5', '6', '7'], 'enabled' => '1'], $ajax);
$ids = $ruleIds($html);
$check(count($ids) === 2 && str_contains($html, 'showing now'), 'second rule added; the first matching one shows “showing now”');
[, , $home] = $http('GET', '/');
$check(str_contains($home, 'data-template="noir"'), 'the first rule wins on the public site');
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.move', 'id' => $ids[1], 'dir' => 'up'], $ajax);
[, , $home] = $http('GET', '/');
$check($ruleIds($html) === [$ids[1], $ids[0]] && str_contains($home, 'data-template="diary"'), 'moving a rule up changes which one wins');
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.toggle', 'id' => $ids[1]], $ajax);
[, , $home] = $http('GET', '/');
$check(str_contains($html, 'Diary is off.') && str_contains($home, 'data-template="noir"'), 'switching a rule off hands over to the next one');
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.update', 'id' => $ids[0], 'template' => 'noir', 'label' => 'Night owl', 'start' => '00:00', 'enabled' => '1'], $ajax);
$check(str_contains($html, 'Rule saved: Night owl') && $ruleIds($html) === [$ids[1], $ids[0]], 'editing a rule keeps its place');
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.delete', 'id' => $ids[0]], $ajax);
$check($ruleIds($html) === [$ids[1]] && str_contains($html, 'Removed: Night owl') && str_contains($html, 'value="schedule.undo"'), 'one click removes a rule, with Undo in the message');
file_put_contents("$out/admin-design-undo.html", $html);
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.undo'], $ajax);
$check($ruleIds($html) === [$ids[1], $ids[0]] && str_contains($html, 'Rule restored'), 'Undo puts the rule back in its place');
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.clear'], $ajax);
$fresh = static function (string $path) use ($base): string {
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true]);
    return (string) curl_exec($ch);
};
$check($ruleIds($html) === [] && str_contains($html, 'All 2 rules removed') && str_contains($fresh('/'), 'data-template="blossom"'), '“Remove all” clears the schedule (a new visitor sees the default theme)');
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.undo'], $ajax);
$check(count($ruleIds($html)) === 2, 'Undo brings all rules back');
file_put_contents("$out/admin-design-rules.html", $html);
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.clear'], $ajax);
[$s, $headers] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'schedule.toggle', 'id' => 'nosuchrule']);
$check($s === 303 && str_contains($headers, 'p=design'), 'without the script, saves still redirect as before');

echo "Back button\n";
[, , $html] = $http('GET', '/super-admin/?p=notes');
$check(str_contains($html, 'class="top__back" href="/super-admin/" data-back'), 'pages have a Back button (to Home when there is no history)');
[, , $html] = $http('GET', '/super-admin/?p=design&edit=noir');
$check(str_contains($html, 'class="top__back" href="/super-admin/?p=design" data-back'), 'sub-views go back one level');
[, , $html] = $http('GET', '/super-admin/');
$check(!str_contains($html, 'data-back'), 'Home has no Back button');

echo "Theme button and photos for each theme\n";
$allMoods = array_merge(['blossom'], $moods);
$heroSrc = static function (string $html, string $class): string {
    return preg_match('#class="ph frame ' . preg_quote($class, '#') . '"[^>]*>.*?<img src="([^"]+)"#s', $html, $m) ? $m[1] : '';
};
[, , $html] = $http('GET', '/super-admin/?p=design&edit=festive');
file_put_contents("$out/admin-design-festive.html", $html);
$check(str_contains($html, 'name="offer[]"') && str_contains($html, 'name="ph_hero"') && str_contains($html, 'Photos for Festive'), 'design page lists the button’s themes and this theme’s photo spots');
$designPost = static fn (array $extra): array => $extra + ['_csrf' => $csrfOf($html), 'action' => 'design.save', 'edit' => 'festive', 'template' => 'blossom', 'motion' => 'full', 'moodSwitcher' => '1', 'offer_sent' => '1', 'ph_sent' => '1'];
[$s] = $http('POST', '/super-admin/', $designPost(['offer' => array_values(array_diff($allMoods, ['noir'])), 'ph_hero' => 'lake']));
$check($s === 303, 'design saved with a theme left out of the button and a photo for Festive');
[, , $festive] = $http('GET', '/?mood=festive');
[, , $golden] = $http('GET', '/?mood=golden');
$check(str_contains($heroSrc($festive, 'fs-hero__photo'), 'lake') && $heroSrc($golden, 'gh-hero__photo') !== '' && !str_contains($heroSrc($golden, 'gh-hero__photo'), 'lake'), 'Festive shows its own main photo; other themes keep the shared one');
$check(str_contains($golden, '"id":"festive"') && !str_contains($golden, '"id":"noir"'), 'a theme left out is not in the visitor’s theme button');
[, , $html2] = $http('GET', '/?mood=noir');
$check(!str_contains($html2, 'data-template="noir"'), '?mood= ignores a theme left out of the button');
[, , $photosPage] = $http('GET', '/super-admin/?p=photos');
file_put_contents("$out/admin-photos.html", $photosPage);
$lakeId = preg_match('#id="photo-(\d+)"(?:(?!id="photo-).)*?Where the Lake Meets the Sky#s', $photosPage, $m) ? (int) $m[1] : 0;
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($photosPage), 'action' => 'photo.save', 'id' => $lakeId, 'title' => 'Where the Lake Meets the Sky',
    'alt' => 'Yuneesha looking out over a lake', 'meta' => 'Moment · Outdoors', 'tags' => ['moments'], 'focal_x' => '50', 'focal_y' => '55', 'visible' => '2']);
[, , $festive] = $http('GET', '/?mood=festive');
$check($lakeId > 0 && str_contains($heroSrc($festive, 'fs-hero__photo'), 'lake') && !str_contains($festive, 'Open photo: Where the Lake Meets the Sky'), 'a “picture spots only” photo fills a spot but stays out of the gallery');
[$s] = $http('POST', '/super-admin/', $designPost(['moodSwitcher' => '0', 'offer' => $allMoods, 'ph_hero' => 'lake']));
[, , $html2] = $http('GET', '/');
$check(!str_contains($html2, 'data-yd-moods') && str_contains($html2, 'data-template="blossom"'), 'turning the theme button off hides it and ignores saved visitor picks');
[$s] = $http('POST', '/super-admin/', $designPost(['offer' => $allMoods, 'ph_hero' => '']));
$http('POST', '/super-admin/', ['_csrf' => $csrfOf($photosPage), 'action' => 'photo.save', 'id' => $lakeId, 'title' => 'Where the Lake Meets the Sky',
    'alt' => 'Yuneesha looking out over a lake', 'meta' => 'Moment · Outdoors', 'tags' => ['moments'], 'focal_x' => '50', 'focal_y' => '55', 'visible' => '1']);
[, , $festive] = $http('GET', '/?mood=festive');
$check(!str_contains($heroSrc($festive, 'fs-hero__photo'), 'lake') && str_contains($festive, 'data-yd-moods') && str_contains($festive, 'Open photo: Where the Lake Meets the Sky'), 'clearing the pick and turning the button back on restores everything');

echo "Install as an app\n";
[, , $html] = $http('GET', '/super-admin/?p=app');
file_put_contents("$out/admin-app.html", $html);
$check(str_contains($html, 'href="/super-admin/manifest.php"') && str_contains($html, 'admin-apple-touch-icon.png') && str_contains($html, 'apple-mobile-web-app-title" content="Dashboard"')
    && str_contains($html, '<html lang="en" data-app="on">') && str_contains($html, 'data-app-install') && str_contains($html, 'data-app-howto'), 'dashboard pages carry their own app tags, install button and Safari steps');
[$s, $headers, $body] = $http('GET', '/super-admin/manifest.php');
$aman = (array) json_decode($body, true);
$aIcons = array_map(static fn ($i) => $docroot . strtok((string) $i['src'], '?'), (array) ($aman['icons'] ?? []));
$check($s === 200 && stripos($headers, 'application/manifest+json') !== false && stripos($headers, 'noindex') !== false
    && ($aman['id'] ?? '') === '/super-admin/' && ($aman['scope'] ?? '') === '/super-admin/' && str_starts_with((string) ($aman['start_url'] ?? ''), '/super-admin/')
    && ($aman['short_name'] ?? '') === 'Dashboard' && in_array('maskable', array_column((array) ($aman['icons'] ?? []), 'purpose'), true)
    && count($aIcons) === 4 && array_filter($aIcons, static fn ($f) => !is_file($f)) === [] && ($aman['id'] ?? '') !== ($man['id'] ?? ''), 'dashboard manifest: its own app (id and scope /super-admin/) with icons that exist');
[, , $sw] = $http('GET', '/sw.js');
$check(str_contains($sw, 'dashboard(event)') && str_contains($sw, "'/super-admin/assets/'") && str_contains($sw, 'privateReferrer'), 'service worker: dashboard pages network-only with the offline page, never stored');
[, , $off] = $http('GET', '/offline');
$check(str_contains($off, 'data-off-title') && str_contains($off, 'data-off-retry') && str_contains($off, 'offline.js'), 'offline page adapts its words for the dashboard');
[, , $login] = (static function () use ($base): array {
    $c = curl_init($base . '/super-admin/');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true]);
    $b = (string) curl_exec($c);
    return [curl_getinfo($c, CURLINFO_HTTP_CODE), '', $b];
})();
$check(str_contains($login, 'href="/super-admin/manifest.php"') && str_contains($login, 'data-app="on"') && str_contains($login, 'name="email"'), 'the sign-in page links the dashboard manifest too, so the app can be installed before signing in');
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'app.save', 'enabled' => '0', 'installButton' => '1', 'name' => '', 'shortName' => '']);
[, , $sw] = $http('GET', '/sw.js');
[$ms] = $http('GET', '/site.webmanifest');
[, , $home] = $http('GET', '/');
$check($s === 303 && str_contains($sw, 'registration.unregister') && !str_contains($sw, 'PRECACHE') && $ms === 404 && !str_contains($home, 'rel="manifest"') && str_contains($home, '"pwa":{"on":false'), 'turning the app off serves a self-removing worker and drops the manifest');
[$ams] = $http('GET', '/super-admin/manifest.php');
[, , $appOff] = $http('GET', '/super-admin/?p=app');
$check($ams === 404 && !str_contains($appOff, 'rel="manifest"') && str_contains($appOff, 'data-app="off"') && !str_contains($appOff, 'Install the dashboard</button>') && str_contains($appOff, 'pill--warn">off'), 'with the app off the dashboard drops its manifest and install button too');
file_put_contents("$out/admin-app-off.html", $appOff);
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'app.save', 'enabled' => '1', 'installButton' => '1', 'name' => 'Yuneesha D.', 'shortName' => 'Yuneesha']);
[, , $body] = $http('GET', '/site.webmanifest');
$check(($man = (array) json_decode($body, true)) && ($man['name'] ?? '') === 'Yuneesha D.' && ($man['short_name'] ?? '') === 'Yuneesha', 'app names saved from the dashboard');

echo "Visitor notes and email replies\n";
[, , $home] = $http('GET', '/');
$check(str_contains($home, 'name="email" maxlength="190" autocomplete="email"') && str_contains($home, 'only if you’d like a reply') && str_contains($home, '"replyHint"'), 'note form has an optional email field');
[, , $body] = $http('GET', '/api/note.php');
$token = (string) (json_decode($body, true)['token'] ?? '');
sleep(3);
$noteHeaders = ['Content-Type: application/json', 'X-Requested-With: yd'];
$postNote = static function (array $data) use ($http, $base, $noteHeaders): array {
    $ch = curl_init($base . '/api/note.php');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($data), CURLOPT_HTTPHEADER => array_merge(['Origin: ' . $base], $noteHeaders)]);
    $raw = (string) curl_exec($ch);
    return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (array) json_decode($raw, true)];
};
[$s, $j] = $postNote(['name' => 'Asha', 'email' => 'not-an-email', 'message' => 'Hello!', 'token' => $token]);
$check($s === 422 && ($j['field'] ?? '') === 'email', 'a mistyped email is refused (and the form points at it)');
[$s, $j] = $postNote(['name' => 'Asha', 'email' => 'Asha.Visitor@Example.com', 'contact' => '@asha', 'message' => "Your photos are lovely!\nKeep going.", 'token' => $token]);
$check($s === 200 && !empty($j['ok']), 'note with an email saved');
[$s, $j] = $postNote(['name' => 'Bina', 'message' => 'No email from me.', 'token' => $token]);
$check($s === 200 && !empty($j['ok']), 'note without an email still works');
[, , $html] = $http('GET', '/super-admin/?p=notes');
file_put_contents("$out/admin-notes.html", $html);
preg_match_all('/id="note-(\d+)"/', $html, $m);
[$bina, $asha] = array_map('intval', $m[1]);
$check(str_contains($html, 'asha.visitor@example.com') && substr_count($html, 'value="note.reply"') === 1 && str_contains($html, 'Re: your note to Yuneesha'), 'inbox: Reply by email only where an email was left');
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'note.reply', 'id' => (string) $asha, 'subject' => 'Thank you!', 'body' => '', 'quote' => '1'], $ajax);
$check(str_contains($html, 'flash--error') && str_contains($html, 'Write your reply first') && str_contains($html, '<details class="reply" open>'), 'an empty reply is refused and the reply box stays open');
$before = strlen($mailLog());
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'note.reply', 'id' => (string) $asha, 'subject' => 'Thank you!', 'body' => "Hi Asha,\nthank you so much!", 'quote' => '1'], $ajax);
$mail = substr($mailLog(), $before);
$check(str_contains($html, 'Reply sent to asha.visitor@example.com') && $xUrl($headers) === '/super-admin/?p=notes#note-' . $asha, 'reply sent from the inbox');
$check(str_contains($mail, 'To: asha.visitor@example.com') && str_contains($mail, 'Reply-To: owner@example.com') && str_contains($mail, 'Subject: Thank you!')
    && str_contains($mail, "thank you so much!") && str_contains($mail, '> Your photos are lovely!') && str_contains($mail, 'you left a note with your email'), 'the email has the reply, their note quoted, and answers go to the owner');
$check(str_contains($html, 'pill pill--ok">replied') && str_contains($html, 'You replied') && str_contains($html, 'Write again'), 'the note shows the reply and “replied”');
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'note.reply', 'id' => (string) $asha, 'subject' => 'Thank you!', 'body' => "Hi Asha,\nthank you so much!", 'quote' => '1'], $ajax);
$check(str_contains($html, 'already sent') && substr_count($mailLog(), 'To: asha.visitor@example.com') === 1, 'pressing Send twice sends one email');
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'note.delete', 'id' => (string) $asha], $ajax);
$check(!str_contains($html, 'id="note-' . $asha . '"') && str_contains($html, 'value="note.undo"'), 'deleting a note offers Undo');
[, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'note.undo'], $ajax);
$check(str_contains($html, 'id="note-' . $asha . '"') && str_contains($html, 'You replied'), 'Undo restores the note with its replies');
// Upgrading from schema 2: an email typed into "How to reach you" becomes replyable.
$pdo = new PDO('sqlite:' . $db);
$pdo->exec("INSERT INTO yd_notes (name, contact, message, ip_hash, is_read, created_at) VALUES ('Old', 'old.friend@example.com', 'From before', '', 0, " . time() . ')');
$pdo->exec("UPDATE yd_settings SET v = '2' WHERE k = 'schema_version'");
$pdo = null;
[, , $html] = $http('GET', '/super-admin/?p=notes');
$check(substr_count($html, 'value="note.reply"') === 2 && str_contains($html, 'old.friend@example.com'), 'upgrade to schema 3 makes older notes with an email replyable');

echo "Sign-in and password reset\n";
[, , $html] = $http('GET', '/super-admin/?p=account');
$http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'logout']);
[$s, , $html] = $http('GET', '/super-admin/');
$check(str_contains($html, 'value="login"') && str_contains($html, 'name="email"') && str_contains($html, 'inputmode="email"') && str_contains($html, '?p=forgot'), 'sign-in asks for email and offers “Forgot your password?”');
file_put_contents("$out/admin-login.html", $html);
[$s, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'login', 'email' => $owner, 'password' => 'not the password']);
$check($s === 200 && str_contains($html, 'Email or password is not right'), 'wrong password refused');
[, , $html] = $http('GET', '/super-admin/?p=forgot');
file_put_contents("$out/admin-forgot.html", $html);
[$s, , $html] = $http('POST', '/super-admin/?p=forgot', ['_csrf' => $csrfOf($html), 'action' => 'forgot', 'email' => 'nobody@example.com']);
$check($s === 200 && str_contains($html, 'reset link is on its way') && !str_contains($mailLog(), 'nobody@example.com'), 'unknown email gets the same answer and no email');
[, , $html] = $http('GET', '/super-admin/?p=forgot');
[$s, , $html] = $http('POST', '/super-admin/?p=forgot', ['_csrf' => $csrfOf($html), 'action' => 'forgot', 'email' => $owner]);
preg_match_all('#\?p=reset&token=([A-Za-z0-9_-]+)#', $mailLog(), $mm);
$resetToken = (string) (end($mm[1]) ?: '');
$check($s === 200 && $resetToken !== '' && str_contains($mailLog(), 'To: ' . $owner), 'reset link emailed to the owner');
[$s, , $html] = $http('GET', '/super-admin/?p=reset&token=' . $resetToken);
$check($s === 200 && str_contains($html, 'Choose a new password'), 'reset link opens the new-password form');
file_put_contents("$out/admin-reset.html", $html);
$pw2 = 'an even lovelier password';
[$s, $headers] = $http('POST', '/super-admin/?p=reset', ['_csrf' => $csrfOf($html), 'action' => 'reset', 'token' => $resetToken, 'password' => $pw2, 'confirm' => $pw2]);
$check($s === 303 && str_contains($headers, 'p=signin'), 'new password saved from the link');
[, , $html] = $http('GET', '/super-admin/?p=reset&token=' . $resetToken);
$check(str_contains($html, 'expired'), 'a reset link works only once');
[, , $html] = $http('GET', '/super-admin/');
[$s, , $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'login', 'email' => $owner, 'password' => $pw]);
$check(str_contains($html, 'Email or password is not right'), 'old password stops working');
[$s, $headers] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'login', 'email' => strtoupper($owner), 'password' => $pw2]);
$check($s === 303 && str_contains($headers, 'p=dashboard'), 'sign in with email (any case) + the new password');
[, , $html] = $http('GET', '/super-admin/?p=account');
[$s, $headers] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'account.email', 'email' => 'new@example.com', 'current' => $pw2]);
preg_match_all('#\?p=verify&token=([A-Za-z0-9_-]+)#', $mailLog(), $mm);
$verifyToken = (string) (end($mm[1]) ?: '');
$check($s === 303 && $verifyToken !== '' && str_contains($mailLog(), 'To: new@example.com'), 'changing email sends a confirmation link to the new address');
[$s, $headers] = $http('GET', '/super-admin/?p=verify&token=' . $verifyToken);
[, , $html] = $http('GET', '/super-admin/?p=account');
$check($s === 303 && str_contains($html, 'new@example.com') && str_contains($html, 'confirmed'), 'the link confirms and switches the sign-in email');
// An account made before email sign-in existed (no email yet) still signs in with its username.
$pdo = new PDO('sqlite:' . $db);
$pdo->exec("UPDATE yd_admins SET email = '', email_verified_at = 0, username = 'yuneesha'");
$http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'logout']);
[, , $html] = $http('GET', '/super-admin/');
[$s, $headers] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'login', 'email' => 'Yuneesha', 'password' => $pw2]);
[, , $html] = $http('GET', '/super-admin/?p=account');
$check($s === 303 && str_contains($headers, 'p=dashboard') && str_contains($html, 'value="account.email"'), 'an older account without an email signs in with its username and can add an email');
$pdo = null;

echo $failures === 0 ? "\nAll smoke tests passed.\n" : "\n$failures smoke test(s) failed.\n";
exit($failures === 0 ? 0 : 1);
