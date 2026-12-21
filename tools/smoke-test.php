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
    $check(str_contains($html, 'id="yd-contact"') && str_contains($html, 'data-yd-contact-open') && str_contains($html, 'data-yd-like="site"') && preg_match('/data-yd-like=(?:"|\\\\u0022)p:[a-z0-9]+/', $html), "mood “{$mood}”: Contact in the menu, a heart for the site and hearts on photos");
    file_put_contents("$out/$mood.html", $html);
}
[, , $html] = $http('GET', '/');
$check(str_contains($html, 'id="yd-contact"') && str_contains($html, 'data-yd-contact-open') && str_contains($html, 'data-yd-like="site"') && str_contains($html, 'data-yd-like="p:'), 'Blossom: Contact in the menu, hearts for the site and photos');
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
$ydData = static function (string $html): array {
    return preg_match('#<script type="application/json" id="yd-data">(.*?)</script>#s', $html, $m) ? (array) json_decode($m[1], true) : [];
};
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
foreach (['dashboard', 'content', 'photos', 'socials', 'collabs', 'design', 'companion', 'protection', 'seo', 'notes', 'likes', 'account', 'email', 'app', 'system'] as $page) {
    [$s, , $html] = $http('GET', '/super-admin/?p=' . $page);
    $check($s === 200 && $clean($html) && str_contains($html, 'class="main"'), "dashboard page: $page");
    if ($page === 'email' || $page === 'account') {
        file_put_contents("$out/admin-$page.html", $html);
    }
}
[, , $html] = $http('GET', '/super-admin/?p=dashboard');
preg_match_all('#<a href="/super-admin/\\?p=([a-z]+)"#', explode('</nav>', explode('class="side__nav"', $html)[1] ?? '')[0], $navKeys);
$check(count($navKeys[1]) === 15 && count(array_unique($navKeys[1])) === 15 && substr_count($html, 'class="side__group"') === 4, 'the menu lists every page once, in four groups');
$check(str_contains($html, 'class="tthumb tthumb--blossom') && str_contains($html, 'tile--theme'), 'home shows the current theme as a little drawing');
[, , $html] = $http('GET', '/super-admin/?p=design');
$check(substr_count($html, 'class="tthumb tthumb--') >= 9 && str_contains($html, 'mood__flag--default'), 'theme picker draws every theme');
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

echo "Hearts and the contact panel\n";
$likeJar = static fn (): string => (string) tempnam(sys_get_temp_dir(), 'ydvisitor');
$likeApi = static function (string $method, ?array $data, string $jar, bool $ajaxHeader = true) use ($base): array {
    $ch = curl_init($base . '/api/like.php');
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar,
        CURLOPT_HTTPHEADER => array_merge(['Origin: ' . $base, 'Content-Type: application/json'], $ajaxHeader ? ['X-Requested-With: yd'] : [])];
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = json_encode($data);
    }
    curl_setopt_array($ch, $opts);
    $raw = (string) curl_exec($ch);
    return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (array) json_decode($raw, true)];
};
[$v1, $v2, $v3] = [$likeJar(), $likeJar(), $likeJar()];
[$s, $j] = $likeApi('GET', null, $v1);
$check($s === 200 && !empty($j['ok']) && is_array($j['counts'] ?? null), 'GET /api/like.php gives the counts');
[$s] = $likeApi('POST', ['k' => 'site', 'on' => true], $v1, false);
$check($s === 405, 'a like without the site’s header is refused');
[$s, $j] = $likeApi('POST', ['k' => 'site', 'on' => true], $v1);
$check($s === 200 && ($j['n'] ?? null) === 1 && ($j['on'] ?? null) === true, 'a visitor likes the whole site');
[$s, $j] = $likeApi('POST', ['k' => 'site', 'on' => true], $v1);
$check($s === 200 && ($j['n'] ?? null) === 1, 'the same browser liking again does not count twice');
[$s, $j] = $likeApi('POST', ['k' => 'site', 'on' => true], $v2);
$check(($j['n'] ?? null) === 2, 'a second visitor adds a heart');
[$s, $j] = $likeApi('POST', ['k' => 'site', 'on' => false], $v1);
$check(($j['n'] ?? null) === 1, 'tapping again takes the like back');
[$s, $j] = $likeApi('POST', ['k' => 'p:doesnotexist', 'on' => true], $v1);
$check($s === 404, 'a heart for a photo that is not on the site is refused');
[, , $home] = $http('GET', '/');
preg_match('/data-yd-like="(p:[a-z0-9]+)"/', $home, $pm);
$photoKey = $pm[1] ?? '';
[$s, $j] = $likeApi('POST', ['k' => $photoKey, 'on' => true], $v3);
[, , $home] = $http('GET', '/');
$check($photoKey !== '' && ($j['n'] ?? null) === 1 && preg_match('/data-yd-like="' . preg_quote($photoKey, '/') . '"[^>]*>.*?data-yd-like-n>1</s', $home), 'a photo heart counts and the page shows the new number');
$check(str_contains($home, '"likes":{"enabled":true') && str_contains($home, '"endpoint":"/api/like.php"'), 'the page tells the script where hearts go');
[, , $html] = $http('GET', '/super-admin/?p=likes');
file_put_contents("$out/admin-likes.html", $html);
$check(str_contains($html, 'name="n[site]"') && str_contains($html, 'name="n[' . $photoKey . ']"') && preg_match('/name="n\[site\]"[^>]*value="1"/', $html), 'Likes page lists the whole site and every photo with their counts');
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'likes.counts', 'n' => ['site' => '250', $photoKey => '12', 'p:doesnotexist' => '9']], $ajax);
[$s2, $j] = $likeApi('GET', null, $v1);
$check(($j['counts']['site'] ?? null) === 250 && ($j['counts'][$photoKey] ?? null) === 12 && !isset($j['counts']['p:doesnotexist']), 'the owner sets the counts (unknown photos are ignored)');
[, $j] = $likeApi('POST', ['k' => 'site', 'on' => true], $v3);
$check(($j['n'] ?? null) === 251, 'new hearts add to the number the owner set');
[, , $home] = $http('GET', '/');
$check(preg_match('/data-yd-like="site"[^>]*>.*?data-yd-like-n>251</s', $home) === 1, 'the site shows the updated count');
[, , $html] = $http('GET', '/super-admin/?p=likes');
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'likes.save', 'showCounts' => '1', 'demo' => '1']);
[, , $home] = $http('GET', '/');
[$s2] = $likeApi('GET', null, $v1);
$check($s === 303 && !str_contains($home, 'data-yd-like=') && str_contains($home, '"likes":null') && $s2 === 403, 'switching hearts off removes them from the site and the API');
[, , $html] = $http('GET', '/super-admin/?p=likes');
$check(str_contains($html, 'name="photos"') && str_contains($html, 'name="site"') && str_contains($html, 'name="showCounts"'), 'Likes page has separate switches for photos, the whole page and the numbers');
$http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'likes.save', 'photos' => '1', 'site' => '1', 'demo' => '1']);
[, , $home] = $http('GET', '/');
$check(str_contains($home, 'data-yd-like="site"') && !str_contains($home, 'data-yd-like-n') && str_contains($home, '"showCounts":false'), 'hearts back on, with the numbers hidden');
[, , $html] = $http('GET', '/super-admin/?p=likes');
$http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'likes.save', 'site' => '1', 'showCounts' => '1', 'demo' => '1']);
[, , $home] = $http('GET', '/');
[$sp] = $likeApi('POST', ['k' => $photoKey, 'on' => true], $v2);
[$ss, $j] = $likeApi('POST', ['k' => 'site', 'on' => true], $v2);
$check(str_contains($home, 'data-yd-like="site"') && !str_contains($home, 'data-yd-like="p:') && str_contains($home, '"photos":false') && $sp >= 400 && $ss === 200, 'photo hearts off: only the page heart shows, and the API refuses photo hearts');
[, , $html] = $http('GET', '/super-admin/?p=likes');
$http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'likes.save', 'photos' => '1', 'showCounts' => '1', 'demo' => '1']);
[, , $home] = $http('GET', '/?mood=noir');
[$ss] = $likeApi('POST', ['k' => 'site', 'on' => false], $v2);
$check(!str_contains($home, 'data-yd-like="site"') && str_contains($home, 'data-yd-like="p:') && $ss >= 400, 'page heart off: photos keep their hearts, the page heart is gone (also from the API)');
[, , $html] = $http('GET', '/super-admin/?p=likes');
$http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'likes.save', 'photos' => '1', 'site' => '1', 'showCounts' => '1', 'demo' => '1']);
[, , $html] = $http('GET', '/super-admin/?p=socials');
[$s, , $html2] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'contact.save', 'email' => 'not an email'], $ajax);
$check(str_contains($html2, 'flash--error'), 'the contact panel refuses a mistyped email');
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'contact.save', 'email' => 'Hello@Example.com']);
[, , $home] = $http('GET', '/?mood=noir');
$check($s === 303 && str_contains($home, 'href="mailto:hello@example.com"'), 'an email added in the dashboard shows in every theme’s contact panel');
foreach ([$v1, $v2, $v3] as $jarFile) {
    @unlink($jarFile);
}

echo "Collaborations\n";
$browserUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
$go = static function (string $query, string $ua) use ($base): array {
    $ch = curl_init($base . '/go.php?' . $query);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => $ua]);
    $raw = (string) curl_exec($ch);
    return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), preg_match('/^Location:\s*(\S+)/mi', $raw, $m) ? $m[1] : ''];
};
$adminApi = static function (string $action, array $fields, string $csrf) use ($base, $jar): array {
    $ch = curl_init($base . '/super-admin/api.php?action=' . $action);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $fields, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar,
        CURLOPT_HTTPHEADER => ['Origin: ' . $base, 'X-CSRF-Token: ' . $csrf], CURLOPT_TIMEOUT => 60]);
    $raw = (string) curl_exec($ch);
    return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (array) json_decode($raw, true)];
};
$clicks = static function (string $table, int $id) use ($db): int {
    $pdo = new PDO('sqlite:' . $db);
    return (int) $pdo->query("SELECT clicks FROM yd_$table WHERE id = " . $id)->fetchColumn();
};
[, , $home] = $http('GET', '/');
$check(!str_contains($home, 'id="collabs"') && !str_contains($home, 'href="#collabs"') && !str_contains($home, 'collabs.js'), 'no Collaborations section, menu link or script before a company is added');
[, , $html] = $http('GET', '/super-admin/?p=collabs');
file_put_contents("$out/admin-collabs-empty.html", $html);
$check(str_contains($html, '?p=collabs&amp;brand=new') && str_contains($html, 'value="collabs.save"') && str_contains($html, 'value="collabs.flash"'), 'Collaborations page: add a company, the section and the pop-ups');
$csrf = $csrfOf($html);
$logoUid = '';
$photoUid = '';
if (function_exists('imagecreatetruecolor')) {
    $png = sys_get_temp_dir() . '/yd-smoke-logo-' . getmypid() . '.png';
    $im = imagecreatetruecolor(240, 240);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagefilledellipse($im, 120, 120, 200, 200, imagecolorallocate($im, 180, 88, 122));
    imagepng($im, $png);
    [$s, $j] = $adminApi('collab.image', ['role' => 'logo', 'image' => new CURLFile($png, 'image/png', 'logo.png')], $csrf);
    $logoUid = (string) ($j['image']['uid'] ?? '');
    $check($s === 200 && $logoUid !== '' && !empty($j['image']['alpha']) && str_ends_with((string) ($j['image']['src'] ?? ''), '.png'), 'a logo uploads and keeps its transparent background (PNG)');
    $jpg = sys_get_temp_dir() . '/yd-smoke-photo-' . getmypid() . '.jpg';
    $im = imagecreatetruecolor(900, 700);
    imagefill($im, 0, 0, imagecolorallocate($im, 240, 200, 210));
    imagejpeg($im, $jpg, 85);
    [$s, $j] = $adminApi('collab.image', ['role' => 'image', 'image' => new CURLFile($jpg, 'image/jpeg', 'photo.jpg')], $csrf);
    $photoUid = (string) ($j['image']['uid'] ?? '');
    $check($s === 200 && $photoUid !== '' && empty($j['image']['alpha']) && str_contains((string) ($j['image']['srcset'] ?? ''), '480w'), 'a product photo uploads as JPEG + WebP sizes');
    @unlink($png);
    @unlink($jpg);
    [$s, $j] = $adminApi('collab.image', ['role' => 'image', 'image' => new CURLFile(__FILE__, 'image/png', 'fake.png')], $csrf);
    $check($s === 422 && empty($j['ok']), 'a file that is not an image is refused');
} else {
    echo "  · GD is not installed here: image uploads not tested\n";
}
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrf, 'action' => 'collab.brand.save', 'id' => '0', 'name' => '', 'website' => 'https://example.com'], $ajax);
$check(str_contains($html, 'flash--error') && str_contains($html, 'Give the company a name'), 'a company needs a name');
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrf, 'action' => 'collab.brand.save', 'id' => '0', 'name' => 'Glow & Co', 'website' => 'javascript:alert(1)'], $ajax);
$check(str_contains($html, 'flash--error') && str_contains($html, 'should start with https://'), 'only https:// links are accepted');
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrf, 'action' => 'collab.brand.save', 'id' => '0', 'name' => 'Glow & Co', 'tagline' => 'Clean skincare <b>from Nepal</b>',
    'about' => "Small batches.\nCruelty free.", 'website' => 'https://glow.example.com/', 'link' => 'https://glow.example.com/?ref=yuneesha', 'label' => 'paid', 'code' => 'YUNU10', 'code_note' => '10% off',
    'color_from' => '#f7c6d3', 'color_to' => '#b4587a', 'color_angle' => '150', 'color_ink' => 'auto', 'visible' => '1', 'logo' => $logoUid], $ajax);
$brandId = preg_match('/brand=(\d+)/', $xUrl($headers), $m) ? (int) $m[1] : 0;
$check($brandId > 0 && str_contains($html, 'Glow &amp; Co') && str_contains($html, 'data-collab="brand"'), 'company saved; the editor stays open on it');
file_put_contents("$out/admin-collabs-company.html", $html);
$csrf = $csrfOf($html);
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrf, 'action' => 'collab.product.save', 'brand_id' => (string) $brandId, 'id' => '0', 'name' => 'Rose Serum', 'price' => '1,850', 'sale_price' => '1900', 'currency' => 'NPR'], $ajax);
$check(str_contains($html, 'flash--error') && str_contains($html, 'sale price should be lower'), 'a sale price above the price is refused');
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrf, 'action' => 'collab.product.save', 'brand_id' => (string) $brandId, 'id' => '0', 'name' => 'Rose Serum',
    'summary' => 'A dewy serum.', 'details' => 'Two drops a day.', 'price' => '1,850', 'sale_price' => '1490', 'currency' => 'NPR', 'link' => 'https://glow.example.com/rose?ref=yuneesha',
    'field_label' => ['Size', '', 'Made in'], 'field_value' => ['30 ml', 'ignored', 'Nepal'], 'images' => $photoUid, 'promoted' => '1', 'visible' => '1'], $ajax);
$productId = preg_match('/#product-(\d+)/', $xUrl($headers), $m) ? (int) $m[1] : 0;
$check($productId > 0 && str_contains($html, 'Rose Serum') && str_contains($html, 'Rs 1,490'), 'product saved with price, sale price and details');
$http('POST', '/super-admin/', ['_csrf' => $csrf, 'action' => 'collab.product.save', 'brand_id' => (string) $brandId, 'id' => '0', 'name' => 'Hidden Balm', 'price' => '900', 'visible' => '0'], $ajax);
[, , $html] = $http('GET', "/super-admin/?p=collabs&brand=$brandId&product=$productId");
file_put_contents("$out/admin-collabs-product.html", $html);
$check(str_contains($html, 'data-collab="product"') && str_contains($html, 'value="30 ml"') && str_contains($html, 'value="Nepal"') && !str_contains($html, 'ignored'), 'product editor shows the saved details (empty labels dropped)');
foreach ($allMoods as $m2) {
    [, , $page] = $http('GET', '/?mood=' . $m2);
    $ok = str_contains($page, 'id="collabs"') && str_contains($page, 'href="#collabs"') && str_contains($page, 'data-yd-collab="glow-co"') && str_contains($page, 'data-yd-collab="glow-co/rose-serum"')
        && str_contains($page, 'assets/js/collabs.js') && str_contains($page, 'assets/css/collabs.css') && !str_contains($page, 'Hidden Balm') && $clean($page);
    $check($ok, "mood “{$m2}”: Collaborations section, menu link, company card and featured pick");
    if ($m2 === 'blossom') {
        $home = $page;
    }
    file_put_contents("$out/collabs-$m2.html", $page);
}
$check(str_contains($home, '&lt;b&gt;from Nepal&lt;/b&gt;') || str_contains($home, 'Clean skincare from Nepal'), 'company text is shown as text (no HTML from the dashboard)');
$check(str_contains($home, '"go":"/go.php?b=' . $brandId . '"') && str_contains($home, '"go":"/go.php?p=' . $productId . '"') && !str_contains($home, 'glow.example.com/?ref='), 'the page links Visit/Buy through /go.php (referral links are not in the page)');
[$s, $loc] = $go('b=' . $brandId, $browserUa);
$check($s === 302 && $loc === 'https://glow.example.com/?ref=yuneesha' && $clicks('brands', $brandId) === 1, 'Visit opens the referral link and counts one click');
[$s, $loc] = $go('b=' . $brandId, $browserUa);
$check($s === 302 && $clicks('brands', $brandId) === 1, 'the same visitor within the hour is counted once');
[$s, $loc] = $go('p=' . $productId, 'Mozilla/5.0 (compatible; Googlebot/2.1)');
$check($s === 302 && $loc === 'https://glow.example.com/rose?ref=yuneesha' && $clicks('products', $productId) === 0, 'bots are sent on but not counted');
[$s, $loc] = $go('p=' . $productId, $browserUa);
$check($s === 302 && $clicks('products', $productId) === 1, 'Buy counts the product click');
[$s, $loc] = $go('p=999999', $browserUa);
[$s2, $loc2] = $go('b=' . $brandId . '&next=https://evil.example', $browserUa);
$check($s === 302 && $loc === '/#collabs' && $loc2 === 'https://glow.example.com/?ref=yuneesha', 'unknown items go back to the section; only saved links are ever opened');
[, , $robots] = $http('GET', '/robots.txt');
$check(str_contains($robots, 'Disallow: /go.php'), 'robots.txt keeps crawlers off /go.php');
[, , $html] = $http('GET', "/super-admin/?p=collabs&brand=$brandId");
$check(preg_match('/<b>1<\/b> click/', $html) === 1 || str_contains($html, '1 click'), 'the dashboard shows the clicks');
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'collab.clicks.reset', 'id' => (string) $brandId], $ajax);
$check($clicks('brands', $brandId) === 0 && $clicks('products', $productId) === 0, '“Start from zero” resets the company’s and its products’ clicks');
[, , $html] = $http('GET', '/super-admin/?p=collabs');
$check(str_contains($html, 'id="flash"') && substr_count($html, 'data-fdesign=') === 3 && str_contains($html, 'name="popup_mode" value="stay"') && str_contains($html, 'name="tile_side"') && str_contains($html, 'href="/?flash=tile"'), 'Pop-ups box: stories, pop-up card and corner tile, each with its own switch, mode and preview');
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'collabs.flash',
    'stories_enabled' => '1', 'stories_mode' => 'timed', 'stories_seconds' => '5', 'stories_delay' => '3', 'stories_frequency' => 'day', 'stories_show' => 'products',
    'popup_enabled' => '1', 'popup_mode' => 'stay', 'popup_seconds' => '99', 'popup_delay' => '500', 'popup_frequency' => 'week', 'popup_show' => 'everything',
    'tile_mode' => 'timed', 'tile_seconds' => '7', 'tile_delay' => '4', 'tile_frequency' => 'session', 'tile_show' => 'brands', 'tile_side' => 'right',
    'flash_max' => '4', 'flash_from' => '2020-01-01', 'flash_to' => '']);
[, , $home] = $http('GET', '/');
$fl = $ydData($home)['collabs']['flash'] ?? [];
$check($s === 303 && ($fl['force'] ?? null) === '' && ($fl['max'] ?? 0) === 4 && ($fl['from'] ?? '') === '2020-01-01'
    && ($fl['stories'] ?? []) === ['enabled' => true, 'mode' => 'timed', 'seconds' => 5, 'delay' => 3, 'frequency' => 'day', 'show' => 'products']
    && ($fl['popup'] ?? []) === ['enabled' => true, 'mode' => 'stay', 'seconds' => 60, 'delay' => 120, 'frequency' => 'week', 'show' => 'all']
    && ($fl['tile']['enabled'] ?? null) === false && ($fl['tile']['seconds'] ?? 0) === 7 && ($fl['tile']['side'] ?? '') === 'right', 'pop-ups saved per design: own mode, timing and choice; numbers kept in range');
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'collabs.flash', 'stories_enabled' => '1', 'flash_from' => '2030-01-02', 'flash_to' => '2030-01-01'], $ajax);
$check(str_contains($html, 'flash--error') && str_contains($html, 'before the first day'), 'pop-up dates in the wrong order are refused');
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'collabs.save', 'kicker' => 'Partners', 'title' => 'Brands I *love*', 'intro' => '', 'disclosure' => '']);
[, , $home] = $http('GET', '/');
$check($s === 303 && !str_contains($home, 'id="collabs"') && !str_contains($home, 'href="#collabs"') && str_contains($home, 'collabs.js') && str_contains($home, '"section":false'), 'section off: no section or menu link, but the flash cards still work');
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'collabs.save', 'enabled' => '1', 'kicker' => 'Partners', 'title' => 'Brands I *love*', 'intro' => '', 'disclosure' => 'Referral links.']);
[, , $home] = $http('GET', '/');
$check(str_contains($home, 'id="collabs"') && str_contains($home, 'Brands I <em>love</em>') && str_contains($home, 'Referral links.') && (($ydData($home)['collabs']['flash']['popup']['mode'] ?? '') === 'stay'), 'section back on with new words; saving it keeps the pop-up settings');
// Where the section sits and which products it lists
[, , $html] = $http('GET', '/super-admin/?p=collabs');
$check(str_contains($html, 'name="place"') && str_contains($html, 'value="top"') && str_contains($html, 'name="products"') && str_contains($html, 'name="picksTitle"'), 'the section form has “Where on the page”, the products to list and their heading');
$http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'collab.product.save', 'brand_id' => (string) $brandId, 'id' => '0', 'name' => 'Lip Oil', 'price' => '700', 'currency' => 'NPR', 'visible' => '1'], $ajax);
[, , $home] = $http('GET', '/');
$check(!str_contains($home, 'data-yd-collab="glow-co/lip-oil"') && str_contains($home, 'Featured picks'), 'by default only promoted products are listed under the companies');
$sectionForm = static fn (array $extra) => ['_csrf' => $csrfOf($http('GET', '/super-admin/?p=collabs')[2]), 'action' => 'collabs.save', 'enabled' => '1', 'kicker' => 'Partners', 'title' => 'Brands I *love*', 'intro' => '', 'disclosure' => 'Referral links.'] + $extra;
[$s, $headers, $html] = $http('POST', '/super-admin/', $sectionForm(['place' => 'top', 'products' => 'all', 'picksTitle' => 'Shop & save']), $ajax);
$check(str_contains($html, 'it shows first, before the home screen'), 'saving says where the section now shows');
$placed = [];
foreach ($allMoods as $m2) {
    [, , $page] = $http('GET', '/?mood=' . $m2);
    $head = substr($page, 0, (int) strpos($page, '<main'));
    if (($at = strpos($head, 'class="nav__links"')) !== false) {
        $head = substr($head, $at); // Ethereal: its logo links to #home before the menu
    }
    $main = substr($page, (int) strpos($page, '<main'));
    $ids = preg_match_all('/<section[^>]*\bid="([^"]+)"/', $main, $mm) ? $mm[1] : [];
    $links = preg_match_all('/<a[^>]*href="#([a-z-]+)"/', $head, $nn) ? array_values(array_diff($nn[1], ['top', 'main'])) : [];
    $ok = ($ids[0] ?? '') === 'collabs' && ($links[0] ?? '') === 'collabs' && substr_count($page, 'id="collabs"') === 1
        && str_contains($page, 'data-yd-collab="glow-co/lip-oil"') && str_contains($page, 'Shop &amp; save') && str_contains($page, 'data-yd-picks') && $clean($page);
    if (!$ok) {
        $placed[] = $m2;
    }
    if ($m2 === 'editorial') {
        $edTop = $page;
    }
}
$check($placed === [], '“First”: in every theme the section comes before the home screen, its menu link first, with all products listed' . ($placed ? ' — not in ' . implode(', ', $placed) : ''));
$check(str_contains($edTop, '<b>01</b><span>Partners</span>') && str_contains($edTop, '<b>02</b><span>The interview</span>'), 'Editorial numbers its pages in the new order');
[, , $html] = $http('POST', '/super-admin/', $sectionForm(['place' => 'gallery', 'products' => 'none', 'picksTitle' => '']), $ajax);
[, , $ed] = $http('GET', '/?mood=editorial');
[, , $mn] = $http('GET', '/?mood=minimal');
$check(str_contains($ed, '<b>03</b><span>Partners</span>') && str_contains($ed, '<b>04</b><span>Features</span>') && str_contains($mn, '03 — Partners') && str_contains($mn, '04 — ') && !str_contains($ed, 'data-yd-picks') && str_contains($ed, 'data-yd-collab="glow-co"'),
    '“After the photos”: Partners after the portfolio (numbers follow), and “None” lists only the companies');
$http('POST', '/super-admin/', $sectionForm(['place' => 'sideways', 'products' => 'everything']), $ajax);
[, , $html] = $http('GET', '/super-admin/?p=collabs');
[, , $home] = $http('GET', '/');
$check(str_contains($html, '<option value="end" selected>') && str_contains($html, '<option value="featured" selected>') && !str_contains($home, 'data-yd-collab="glow-co/lip-oil"'),
    'unknown places and lists fall back to the theme’s own spot and promoted products');
[, , $html] = $http('GET', "/super-admin/?p=collabs&brand=$brandId");
$yesterday = date('Y-m-d', time() - 172800);
[$s] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'collab.brand.save', 'id' => (string) $brandId, 'name' => 'Glow & Co', 'website' => 'https://glow.example.com/',
    'link' => 'https://glow.example.com/?ref=yuneesha', 'visible' => '1', 'ends' => $yesterday]);
[, , $home] = $http('GET', '/');
[$s2, $loc] = $go('b=' . $brandId, $browserUa);
$check(!str_contains($home, 'id="collabs"') && !str_contains($home, 'collabs.js') && $loc === '/#collabs', 'a campaign that has ended disappears by itself (and its link stops)');
[, , $html] = $http('GET', "/super-admin/?p=collabs&brand=$brandId");
$http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'collab.brand.save', 'id' => (string) $brandId, 'name' => 'Glow & Co', 'website' => 'https://glow.example.com/',
    'link' => 'https://glow.example.com/?ref=yuneesha', 'visible' => '1', 'ends' => '']);
[, , $home] = $http('GET', '/?flash=1');
[, , $home2] = $http('GET', '/?flash=tile');
[, , $home3] = $http('GET', '/?flash=%3Cscript%3E');
$check((($ydData($home)['collabs']['flash']['force'] ?? '') === 'all') && (($ydData($home2)['collabs']['flash']['force'] ?? '') === 'tile') && (($ydData($home3)['collabs']['flash']['force'] ?? '') === 'all') && !str_contains($home3, '<script>"'), '?flash=1 previews every pop-up, ?flash=tile just the tile; anything else is never echoed');
$legacy = sys_get_temp_dir() . '/yd-legacy-' . getmypid() . '.php';
file_put_contents($legacy, '<?php define("YD", true); require ' . var_export("$docroot/app/bootstrap.php", true) . '; echo json_encode(Collabs::settings(["collabs" => ["flash" => ["enabled" => true, "autoplay" => false, "seconds" => 9, "delay" => 2, "frequency" => "day", "max" => 3, "from" => "2024-05-01"]]])["flash"]);');
$old = (array) json_decode((string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($legacy)), true);
@unlink($legacy);
$check(($old['stories'] ?? []) === ['enabled' => true, 'mode' => 'stay', 'seconds' => 9, 'delay' => 2, 'frequency' => 'day', 'show' => 'all'] && ($old['max'] ?? 0) === 3 && ($old['from'] ?? '') === '2024-05-01'
    && ($old['popup']['enabled'] ?? null) === false && ($old['tile']['enabled'] ?? null) === false, 'v2.6.0 flash settings carry over as the stories design');
[$s, $j] = $adminApi('collab.fetch', ['kind' => 'product', 'url' => $base . '/'], $csrf = $csrfOf($html));
[$s2, $j2] = $adminApi('collab.fetch', ['kind' => 'brand', 'url' => 'http://localhost/'], $csrf);
[$s3, $j3] = $adminApi('collab.fetch', ['kind' => 'brand', 'url' => 'http://10.0.0.8/'], $csrf);
[$s4, $j4] = $adminApi('collab.fetch', ['kind' => 'brand', 'url' => 'file:///etc/passwd'], $csrf);
$check($s === 422 && $s2 === 422 && $s3 === 422 && $s4 === 422 && str_contains((string) ($j2['error'] ?? ''), 'not on the public internet'), '“Fill in from a link” refuses private and local addresses');
$fixture = '<!doctype html><html><head><title>Rose Serum – Glow Shop</title><meta property="og:site_name" content="Glow Shop"><meta name="theme-color" content="#B4587A">'
    . '<meta property="og:image" content="/img/og.jpg"><link rel="apple-touch-icon" sizes="180x180" href="/icons/touch.png"><link rel="icon" href="/favicon.svg">'
    . '<script type="application/ld+json">{"@context":"https://schema.org","@graph":[{"@type":"Organization","name":"Glow Shop","logo":"https://cdn.example.com/logo.png"},'
    . '{"@type":"Product","name":"Rose Serum","description":"A <b>dewy</b> serum &amp; more.","image":["../img/rose-1.jpg",{"url":"https://cdn.example.com/rose-2.jpg"}],'
    . '"brand":{"@type":"Brand","name":"Glow"},"offers":{"@type":"Offer","price":"1490.00","priceCurrency":"NPR"}}]}</script></head><body></body></html>';
$parser = sys_get_temp_dir() . '/yd-parse-' . getmypid() . '.php';
file_put_contents($parser, '<?php define("YD", true); require ' . var_export("$docroot/app/bootstrap.php", true) . '; echo json_encode(Fetcher::parse(stream_get_contents(STDIN), "https://shop.example.com.np/p/rose"));');
$pp = proc_open([PHP_BINARY, $parser], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
fwrite($pipes[0], $fixture);
fclose($pipes[0]);
$parsed = (array) json_decode((string) stream_get_contents($pipes[1]), true);
proc_close($pp);
@unlink($parser);
$check(($parsed['name'] ?? '') === 'Rose Serum' && ($parsed['brand'] ?? '') === 'Glow' && ($parsed['price'] ?? null) == 1490 && ($parsed['currency'] ?? '') === 'NPR'
    && ($parsed['images'] ?? []) === ['https://shop.example.com.np/img/rose-1.jpg', 'https://cdn.example.com/rose-2.jpg', 'https://shop.example.com.np/img/og.jpg']
    && ($parsed['logo'] ?? '') === 'https://cdn.example.com/logo.png' && ($parsed['color'] ?? '') === '#b4587a' && ($parsed['description'] ?? '') === 'A dewy serum & more.', 'a product page is read: name, brand, price, currency, photos, logo and colour');
[, , $backup] = $http('GET', '/super-admin/?p=system&export=1');
$backup = (array) json_decode($backup, true);
$check(($backup['collaborations'][0]['name'] ?? '') === 'Glow & Co' && ($backup['collaborations'][0]['products'][0]['name'] ?? '') === 'Rose Serum' && isset($backup['settings']['collabs']['flash']), 'the backup file lists the collaborations and keeps their settings');
[, , $html] = $http('GET', "/super-admin/?p=collabs&brand=$brandId&product=$productId");
[$s, $headers, $html] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'collab.product.delete', 'brand' => (string) $brandId, 'id' => (string) $productId], $ajax);
[, , $home] = $http('GET', '/');
$check(!str_contains($home, 'Rose Serum') && str_contains($home, 'data-yd-collab="glow-co"'), 'removing a product takes it off the site');
[, , $html] = $http('GET', "/super-admin/?p=collabs&brand=$brandId");
[$s, $headers] = $http('POST', '/super-admin/', ['_csrf' => $csrfOf($html), 'action' => 'collab.brand.delete', 'id' => (string) $brandId]);
[, , $home] = $http('GET', '/');
$pdo = new PDO('sqlite:' . $db);
$left = (int) $pdo->query('SELECT COUNT(*) FROM yd_products')->fetchColumn() + (int) $pdo->query("SELECT COUNT(*) FROM yd_collab_images WHERE owner <> ''")->fetchColumn();
$pdo = null;
$check($s === 303 && !str_contains($home, 'id="collabs"') && $left === 0, 'removing a company removes its products and images too');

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
