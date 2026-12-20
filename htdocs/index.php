<?php
/**
 * Public site. Renders the active mood from the cached snapshot (no database hit per visit).
 * ?mood=<name> lets visitors try another mood when the mood picker is enabled.
 * ?preview=1&tpl=<name> shows the dashboard's unsaved design (signed-in admins only).
 */
define('YD', true);
require __DIR__ . '/app/bootstrap.php';

$site = Store::snapshot();

$previewTpl = null;
$draft = null;
if (isset($_GET['preview']) && Db::available()) {
    try {
        if (Auth::check()) {
            $previewTpl = Theme::exists((string) ($_GET['tpl'] ?? '')) ? (string) $_GET['tpl'] : (string) ($site['design']['template'] ?? 'blossom');
            $draft = $_SESSION['design_draft'][$previewTpl] ?? null;
            session_write_close();
        }
    } catch (Throwable $e) {
        $previewTpl = null;
    }
}
$preview = $previewTpl !== null;
$tpl = Theme::resolve($site, $previewTpl);
$look = Theme::look($site, $tpl, is_array($draft) ? $draft : null);
$site['slots'] = Theme::slots($site, $tpl, is_array($draft) ? $draft : null);

Http::securityHeaders('public');
header('Content-Type: text/html; charset=utf-8');
header('X-YD-Page: ' . $tpl);
header('Vary: Cookie');
if ($preview) {
    header('Cache-Control: no-store');
} else {
    // Heart counts are part of the page, so a new like must change the ETag too; so does the
    // day (companies and flash cards can start and end on dates) and the ?flash preview.
    $etag = '"' . substr(md5($site['version'] . '|' . $tpl . '|' . YD_VERSION . '|' . @filemtime(YD_ROOT . '/assets/themes/' . $tpl . '/style.css') . '|' . @filemtime(YD_ROOT . '/assets/js/site.js')
        . '|' . @filemtime(YD_ROOT . '/assets/js/collabs.js') . '|' . @filemtime(YD_ROOT . '/assets/css/collabs.css') . '|' . Likes::stamp() . '|' . date('Y-m-d') . '|' . (isset($_GET['flash']) ? 'f' : '')), 0, 20) . '"';
    header('ETag: ' . $etag);
    header('Cache-Control: no-cache');
    if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
        http_response_code(304);
        exit;
    }
}

require YD_APP . '/templates/' . $tpl . '/template.php';
