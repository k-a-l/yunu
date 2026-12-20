<?php
/**
 * Dashboard JSON endpoints: photo uploads (one file per request, so big batches never hit
 * time limits), reordering, size rebuilds, the live design preview, API-key tests, and for
 * Collaborations: image uploads and reading a company or product from a link.
 * Signed-in admins only; every call needs the X-CSRF-Token header.
 */
define('YD', true);
define('YD_API', true);
require __DIR__ . '/../app/bootstrap.php';

Http::securityHeaders('api');
if (!Db::available()) {
    Http::json(['ok' => false, 'error' => 'Database unavailable.'], 503);
}
Schema::ensure();
Auth::start();
if (!Auth::check()) {
    Http::json(['ok' => false, 'error' => 'Please sign in again.'], 401);
}
if (Http::method() !== 'POST' || !Http::sameOrigin() || !Auth::verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    Http::json(['ok' => false, 'error' => 'Your session expired — reload the page.'], 403);
}

$action = (string) ($_GET['action'] ?? '');
$in = Http::input();

try {
    switch ($action) {
        case 'photo.upload':
            if (function_exists('set_time_limit')) { @set_time_limit(60); }
            $row = Photos::upload($_FILES['photo'] ?? [], (int) ($in['visible'] ?? 1) === 2 ? 2 : 1);
            Store::rebuild();
            Auth::audit('photo.upload', (string) ($row['uid'] ?? ''));
            Http::json(['ok' => true, 'id' => (int) $row['id'], 'uid' => (string) $row['uid'], 'title' => $row['title'], 'thumb' => Photos::thumb($row)]);

        case 'photo.reorder':
            Photos::reorder(array_map('intval', (array) ($in['ids'] ?? [])));
            Store::rebuild();
            Http::json(['ok' => true]);

        case 'photo.regen':
            if (function_exists('set_time_limit')) { @set_time_limit(60); }
            Photos::regenerate((int) ($in['id'] ?? 0));
            if (!empty($in['last'])) {
                Store::rebuild();
            }
            Http::json(['ok' => true]);

        case 'design.preview':
            $tpl = (string) ($in['edit'] ?? '');
            if (!Theme::exists($tpl)) {
                Http::json(['ok' => false, 'error' => 'Unknown mood.'], 422);
            }
            $_SESSION['design_draft'][$tpl] = Admin::lookFromInput($in);
            Http::json(['ok' => true]);

        case 'collab.image':
            // One image for a company (logo / cover) or a product, shrunk in the browser first.
            if (function_exists('set_time_limit')) { @set_time_limit(60); }
            $file = $_FILES['image'] ?? [];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                Http::json(['ok' => false, 'error' => 'The image didn’t arrive — please try again.'], 422);
            }
            $tmpDir = YD_STORAGE . '/tmp';
            ensure_dir($tmpDir);
            $tmp = $tmpDir . '/' . random_id(16) . '.upload';
            if (!@move_uploaded_file((string) $file['tmp_name'], $tmp)) {
                Http::json(['ok' => false, 'error' => 'The server could not store the upload (storage/tmp is not writable).'], 422);
            }
            try {
                $img = Collabs::storeImage($tmp, (string) ($in['role'] ?? 'image'));
            } finally {
                @unlink($tmp);
            }
            Http::json(['ok' => true, 'image' => $img]);

        case 'collab.fetch':
            // Read a company or product page from a link and prepare the form.
            if (function_exists('set_time_limit')) { @set_time_limit(90); }
            if (!RateLimit::hit('collab-fetch:' . Http::ipHash(), 30, 600)) {
                Http::json(['ok' => false, 'error' => 'That’s a lot of links at once — wait a few minutes and try again.'], 429);
            }
            $found = Collabs::fromLink((string) ($in['url'] ?? ''), ($in['kind'] ?? '') === 'brand' ? 'brand' : 'product');
            Auth::audit('collab.fetch', Collabs::host((string) $found['url']));
            Http::json(['ok' => true] + $found);

        case 'companion.test':
            $row = Db::one('SELECT * FROM {api_keys} WHERE id = ?', [(int) ($in['id'] ?? 0)]);
            if ($row === null) {
                Http::json(['ok' => false, 'error' => 'Key not found.'], 404);
            }
            $reply = Companion::call($row, [
                ['role' => 'system', 'content' => 'You are a cheerful test. Reply in under 12 words.'],
                ['role' => 'user', 'content' => 'Say hello to the site owner!'],
            ], 60);
            Db::update('api_keys', ['last_used_at' => time()], 'id = :id', ['id' => (int) $row['id']]);
            Http::json(['ok' => true, 'reply' => $reply]);

        default:
            Http::json(['ok' => false, 'error' => 'Unknown action.'], 404);
    }
} catch (Throwable $e) {
    yd_log('warning', 'admin api ' . $action . ': ' . $e->getMessage());
    Http::json(['ok' => false, 'error' => $e instanceof RuntimeException || $e instanceof InvalidArgumentException ? $e->getMessage() : 'Something went wrong.'], 422);
}
