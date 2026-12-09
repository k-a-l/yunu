<?php
/**
 * Dashboard actions (form posts) and page data. Every handler runs after CSRF + login checks
 * in super-admin/index.php, and returns [flash type, message, page to return to].
 */
defined('YD') || exit;

final class Admin
{
    public const NAV = [
        'dashboard'  => ['Home', 'home'],
        'content'    => ['Words', 'text'],
        'photos'     => ['Photos', 'image'],
        'socials'    => ['Social links', 'link'],
        'design'     => ['Look & mood', 'palette'],
        'companion'  => ['Mochi & API keys', 'talk'],
        'protection' => ['Photo protection', 'shield'],
        'seo'        => ['SEO & crawlers', 'globe'],
        'notes'      => ['Notes inbox', 'mail'],
        'account'    => ['Account & 2FA', 'user'],
        'system'     => ['System', 'gear'],
    ];

    /** @return array{0:string,1:string,2:string} */
    public static function handle(string $action, array $in): array
    {
        $method = 'a' . str_replace(' ', '', ucwords(str_replace(['.', '-'], ' ', $action)));
        if (!method_exists(self::class, $method)) {
            return ['error', 'Unknown action.', 'dashboard'];
        }
        $result = self::$method($in);
        if ($result[0] === 'ok') {
            Store::rebuild();
        }
        return $result;
    }

    /* ------------------------------------------------------------------ words */
    private static function aContentSave(array $in): array
    {
        $t = static fn ($k, $max = 300) => clean_text($in[$k] ?? '', $max);
        $m = static fn ($k, $max = 1200) => clean_text($in[$k] ?? '', $max, true);
        $roles = array_slice(array_values(array_filter(array_map(static fn ($r) => clean_text($r, 40), explode(',', (string) ($in['roles'] ?? ''))))), 0, 4);
        $identity = [
            'displayName' => $t('displayName', 80) ?: 'Yuneesha Dhungana',
            'firstName' => $t('firstName', 40) ?: 'Yuneesha',
            'lastName' => $t('lastName', 40),
            'alsoKnownAs' => $t('alsoKnownAs', 80),
            'roles' => $roles ?: ['Content Creator'],
            'tagline' => $t('tagline', 160),
        ];
        $facts = [];
        foreach (F::splitLines($in['facts'] ?? '', 10, 160) as $line) {
            [$label, $value] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($label !== '' && $value !== '') {
                $facts[] = ['label' => mb_substr($label, 0, 40), 'value' => mb_substr($value, 0, 110)];
            }
        }
        $items = [];
        for ($i = 0; $i < 3; $i++) {
            $items[] = ['emoji' => clean_text($in["craft_emoji_$i"] ?? '✨', 8) ?: '✨', 'title' => $t("craft_title_$i", 60), 'desc' => $m("craft_desc_$i", 300)];
        }
        $content = [
            'hero' => [
                'eyebrow' => $t('hero_eyebrow', 60), 'introTagline' => $t('hero_introTagline', 80), 'quoteA' => $t('hero_quoteA', 120),
                'quoteB' => $t('hero_quoteB', 120), 'sub' => $t('hero_sub', 200), 'ctaPrimary' => $t('hero_ctaPrimary', 40),
                'ctaSecondary' => $t('hero_ctaSecondary', 40), 'cover' => $t('hero_cover', 60),
            ],
            'phrases' => F::splitLines($in['phrases'] ?? '', 10, 60),
            'about' => ['eyebrow' => $t('about_eyebrow', 60), 'title' => $t('about_title', 80), 'body' => $m('about_body', 700), 'bodyEnd' => $t('about_bodyEnd', 160), 'facts' => $facts],
            'craft' => ['kicker' => $t('craft_kicker', 40), 'titleA' => $t('craft_titleA', 60), 'titleB' => $t('craft_titleB', 60), 'intro' => $m('craft_intro', 300), 'items' => $items],
            'gallery' => ['title' => $t('gallery_title', 60), 'intro' => $m('gallery_intro', 300)],
            'story' => ['lineA' => $t('story_lineA', 80), 'lineB' => $t('story_lineB', 80), 'caption' => $t('story_caption', 80)],
            'social' => ['title' => $t('social_title', 60), 'intro' => $m('social_intro', 300)],
            'note' => ['title' => $t('note_title', 60), 'intro' => $m('note_intro', 200), 'button' => $t('note_button', 30), 'thanks' => $t('note_thanks', 120)],
            'footer' => ['kicker' => $t('footer_kicker', 40), 'thanks' => $t('footer_thanks', 80)],
        ];
        Store::set('identity', $identity);
        Store::set('content', $content);
        Auth::audit('content.save');
        return ['ok', 'Words saved — the site is updated. ✨', 'content'];
    }

    /* ----------------------------------------------------------------- photos */
    private static function aPhotoSave(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        if (Photos::find($id) === null) {
            return ['error', 'Photo not found.', 'photos'];
        }
        Photos::update($id, $in);
        Auth::audit('photo.save', '#' . $id);
        return ['ok', 'Photo details saved.', 'photos#photo-' . $id];
    }

    private static function aPhotoDelete(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        Photos::delete($id);
        Auth::audit('photo.delete', '#' . $id);
        return ['ok', 'Photo deleted.', 'photos'];
    }

    private static function aPhotoRegen(array $in): array
    {
        try {
            Photos::regenerate((int) ($in['id'] ?? 0));
        } catch (Throwable $e) {
            return ['error', $e->getMessage(), 'photos'];
        }
        return ['ok', 'Photo sizes rebuilt.', 'photos'];
    }

    private static function aSlotsSave(array $in): array
    {
        $uids = array_column(Photos::all(), 'uid');
        $ok = static fn ($v) => in_array($v, $uids, true) ? $v : null;
        Store::set('slots', [
            'hero' => $ok($in['slot_hero'] ?? ''), 'aboutMain' => $ok($in['slot_aboutMain'] ?? ''),
            'aboutSupport' => $ok($in['slot_aboutSupport'] ?? ''), 'story' => $ok($in['slot_story'] ?? ''),
            'craft' => [$ok($in['slot_craft0'] ?? ''), $ok($in['slot_craft1'] ?? ''), $ok($in['slot_craft2'] ?? '')],
        ]);
        Auth::audit('slots.save');
        return ['ok', 'Photo spots saved.', 'photos'];
    }

    private static function aCategoriesSave(array $in): array
    {
        $cats = [];
        foreach (F::splitLines($in['categories'] ?? '', 12, 60) as $line) {
            $label = trim(explode('|', $line)[1] ?? $line);
            $id = preg_replace('/[^a-z0-9-]/', '', strtolower(str_replace(' ', '-', trim(explode('|', $line)[0]))));
            if ($id !== '' && $id !== 'all') {
                $cats[] = ['id' => $id, 'label' => mb_substr($label, 0, 30)];
            }
        }
        Store::set('categories', $cats);
        return ['ok', 'Categories saved.', 'photos'];
    }

    /* ---------------------------------------------------------------- socials */
    private static function aSocialSave(array $in): array
    {
        [$id, $error] = Socials::save($in, (int) ($in['id'] ?? 0));
        if ($error) {
            return ['error', $error, 'socials'];
        }
        Auth::audit('social.save', '#' . $id);
        return ['ok', 'Link saved.', 'socials'];
    }

    private static function aSocialDelete(array $in): array
    {
        Socials::delete((int) ($in['id'] ?? 0));
        return ['ok', 'Link removed.', 'socials'];
    }

    private static function aSocialMove(array $in): array
    {
        $ids = array_map(static fn ($r) => (int) $r['id'], Socials::all());
        $i = array_search((int) ($in['id'] ?? 0), $ids, true);
        $j = $i === false ? false : $i + (($in['dir'] ?? '') === 'up' ? -1 : 1);
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            Socials::reorder($ids);
        }
        return ['ok', 'Order updated.', 'socials'];
    }

    /* ----------------------------------------------------------------- design */
    public static function lookFromInput(array $in): array
    {
        $look = [];
        if (isset($in['paletteId'], Theme::PALETTES[$in['paletteId']])) {
            $look['paletteId'] = $in['paletteId'];
        }
        $colors = [];
        foreach (['bg', 'surface', 'ink', 'muted', 'accent', 'accent2'] as $k) {
            if (is_hex_color($in['c_' . $k] ?? null)) {
                $colors[$k] = strtoupper($in['c_' . $k]);
            }
        }
        if ($colors) {
            $look['colors'] = $colors;
        }
        if (isset($in['radius'])) {
            $look['radius'] = max(0, min(48, (int) $in['radius']));
        }
        if (isset($in['frame'], Theme::FRAMES[$in['frame']])) {
            $look['frame'] = $in['frame'];
        }
        if (isset($in['font'], Theme::FONTS[$in['font']])) {
            $look['font'] = $in['font'];
        }
        $effects = [];
        foreach (array_keys(Theme::EFFECTS) as $fx) {
            if (isset($in['fx_' . $fx])) {
                $effects[$fx] = (string) $in['fx_' . $fx] === '1';
            }
        }
        if ($effects) {
            $look['effects'] = $effects;
        }
        if (isset($in['motion']) && in_array($in['motion'], ['full', 'calm', 'off'], true)) {
            $look['motion'] = $in['motion'];
        }
        return $look;
    }

    private static function aDesignSave(array $in): array
    {
        $design = (array) Store::get('design');
        $tpl = (string) ($in['edit'] ?? '');
        if (Theme::exists((string) ($in['template'] ?? ''))) {
            $design['template'] = $in['template'];
        }
        $design['moodSwitcher'] = !empty($in['moodSwitcher']);
        if (in_array($in['motion'] ?? '', ['full', 'calm', 'off'], true)) {
            $design['motion'] = $in['motion'];
        }
        if (Theme::exists($tpl)) {
            $look = self::lookFromInput($in);
            unset($look['motion']);
            $design['templates'] = (array) ($design['templates'] ?? []);
            $design['templates'][$tpl] = $look;
            unset($_SESSION['design_draft'][$tpl]);
        }
        Store::set('design', $design);
        Auth::audit('design.save', $tpl);
        return ['ok', 'Look saved — it’s live now. 🎀', 'design&edit=' . rawurlencode($tpl ?: (string) $design['template'])];
    }

    private static function aDesignReset(array $in): array
    {
        $tpl = (string) ($in['edit'] ?? '');
        $design = (array) Store::get('design');
        unset($design['templates'][$tpl], $_SESSION['design_draft'][$tpl]);
        Store::set('design', $design);
        return ['ok', 'That mood is back to its original look.', 'design&edit=' . rawurlencode($tpl)];
    }

    /* -------------------------------------------------------------- companion */
    private static function aCompanionSave(array $in): array
    {
        $keyIds = array_map(static fn ($k) => (int) $k['id'], Companion::keys());
        $provider = in_array($in['provider'] ?? '', ['pollinations', 'key', 'offline'], true) ? $in['provider'] : 'pollinations';
        $keyId = (int) ($in['keyId'] ?? 0);
        if ($provider === 'key' && !in_array($keyId, $keyIds, true)) {
            return ['error', 'Add an API key first (below), then choose it here.', 'companion'];
        }
        Store::set('companion', [
            'enabled' => !empty($in['enabled']),
            'name' => clean_text($in['name'] ?? 'Mochi', 30) ?: 'Mochi',
            'avatar' => in_array($in['avatar'] ?? '', ['mochi', 'kitty', 'cloud'], true) ? $in['avatar'] : 'mochi',
            'persona' => in_array($in['persona'] ?? '', ['sweet', 'playful', 'elegant'], true) ? $in['persona'] : 'sweet',
            'greeting' => clean_text($in['greeting'] ?? '', 220),
            'provider' => $provider,
            'keyId' => $keyId,
            'fallback' => !empty($in['fallback']),
            'knowledge' => clean_text($in['knowledge'] ?? '', 1200, true),
            'quickReplies' => F::splitLines($in['quickReplies'] ?? '', 6, 50),
            'voice' => [
                'enabled' => !empty($in['voice_enabled']), 'autoSpeak' => !empty($in['voice_autoSpeak']), 'listen' => !empty($in['voice_listen']),
                'pitch' => max(0.5, min(2.0, (float) ($in['voice_pitch'] ?? 1.25))), 'rate' => max(0.6, min(1.6, (float) ($in['voice_rate'] ?? 1.0))),
            ],
            'limitPerHour' => max(5, min(500, (int) ($in['limitPerHour'] ?? 40))),
        ]);
        Auth::audit('companion.save', $provider);
        return ['ok', 'Mochi’s settings saved. 🍓', 'companion'];
    }

    private static function aKeyAdd(array $in): array
    {
        try {
            $id = Companion::addKey((string) ($in['provider'] ?? ''), (string) ($in['label'] ?? ''), (string) ($in['secret'] ?? ''), (string) ($in['base_url'] ?? ''), (string) ($in['model'] ?? ''));
        } catch (Throwable $e) {
            return ['error', $e->getMessage(), 'companion'];
        }
        Auth::audit('key.add', '#' . $id . ' ' . ($in['provider'] ?? ''));
        return ['ok', 'Key saved (encrypted). Use “Test” to check it, then pick it for Mochi.', 'companion'];
    }

    private static function aKeyDelete(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        Db::query('DELETE FROM {api_keys} WHERE id = ?', [$id]);
        $c = (array) Store::get('companion');
        if ((int) ($c['keyId'] ?? 0) === $id) {
            $c['keyId'] = 0;
            $c['provider'] = 'pollinations';
            Store::set('companion', $c);
        }
        Auth::audit('key.delete', '#' . $id);
        return ['ok', 'Key deleted.', 'companion'];
    }

    /* ------------------------------------------------------------- protection */
    private static function aProtectionSave(array $in): array
    {
        $old = (array) Store::get('protection');
        $new = [
            'rightClick' => !empty($in['rightClick']), 'drag' => !empty($in['drag']), 'longPress' => !empty($in['longPress']),
            'keyboard' => !empty($in['keyboard']), 'print' => !empty($in['print']), 'shield' => !empty($in['shield']),
            'message' => clean_text($in['message'] ?? '', 140),
            'watermark' => [
                'enabled' => !empty($in['wm_enabled']),
                'opacity' => max(0.1, min(1, (float) ($in['wm_opacity'] ?? 0.4))),
                'position' => in_array($in['wm_position'] ?? '', ['br', 'bl', 'tr', 'tl', 'center'], true) ? $in['wm_position'] : 'br',
                'scale' => max(0.1, min(0.6, (float) ($in['wm_scale'] ?? 0.24))),
            ],
        ];
        Store::set('protection', $new);
        $changed = json_encode($old['watermark'] ?? []) !== json_encode($new['watermark']);
        return ['ok', $changed ? 'Saved. Watermark settings changed — press “Rebuild all photo sizes” to apply them.' : 'Protection settings saved.', 'protection' . ($changed ? '&rebuild=1' : '')];
    }

    /* -------------------------------------------------------------------- seo */
    private static function aSeoSave(array $in): array
    {
        $og = (string) ($in['ogImage'] ?? '');
        $valid = ['assets/images/og-image.jpg'];
        foreach (Photos::all() as $p) {
            $v = json_decode((string) $p['variants'], true);
            $valid[] = (string) end($v['jpg']);
        }
        Store::set('seo', [
            'title' => clean_text($in['title'] ?? '', 90), 'description' => clean_text($in['description'] ?? '', 300),
            'keywords' => clean_text($in['keywords'] ?? '', 300), 'ogTitle' => clean_text($in['ogTitle'] ?? '', 90),
            'ogImage' => in_array($og, $valid, true) ? $og : 'assets/images/og-image.jpg', 'indexable' => !empty($in['indexable']),
        ]);
        Store::set('crawlers', ['blockAi' => !empty($in['blockAi']), 'extra' => clean_text($in['extra'] ?? '', 2000, true)]);
        $contact = trim((string) ($in['st_contact'] ?? ''));
        if ($contact !== '' && !filter_var($contact, FILTER_VALIDATE_EMAIL) && clean_url($contact, true) === '') {
            return ['error', 'Security contact must be an email address or an https:// link.', 'seo'];
        }
        Store::set('securitytxt', ['contact' => $contact, 'languages' => clean_text($in['st_languages'] ?? 'en', 40), 'policy' => clean_url($in['st_policy'] ?? '', true)]);
        Auth::audit('seo.save');
        return ['ok', 'SEO, crawler and security.txt settings saved.', 'seo'];
    }

    /* ------------------------------------------------------------------ notes */
    private static function aNotesToggle(array $in): array
    {
        Store::set('notes', ['enabled' => !empty($in['enabled'])]);
        return ['ok', !empty($in['enabled']) ? 'Visitors can leave notes again.' : 'The note form is hidden.', 'notes'];
    }

    private static function aNoteRead(array $in): array
    {
        Db::update('notes', ['is_read' => !empty($in['read']) ? 1 : 0], 'id = :id', ['id' => (int) ($in['id'] ?? 0)]);
        return ['quiet', '', 'notes'];
    }

    private static function aNotesReadall(array $in): array
    {
        Db::query('UPDATE {notes} SET is_read = 1');
        return ['quiet', 'All caught up! 💌', 'notes'];
    }

    private static function aNoteDelete(array $in): array
    {
        Db::query('DELETE FROM {notes} WHERE id = ?', [(int) ($in['id'] ?? 0)]);
        return ['quiet', 'Note deleted.', 'notes'];
    }

    /* ---------------------------------------------------------------- account */
    private static function aAccountPassword(array $in): array
    {
        $user = Auth::user();
        $row = Db::one('SELECT * FROM {admins} WHERE id = ?', [(int) $user['id']]);
        if (!password_verify((string) ($in['current'] ?? ''), (string) $row['pass_hash'])) {
            return ['error', 'Your current password is not right.', 'account'];
        }
        $new = (string) ($in['new'] ?? '');
        if ($new !== (string) ($in['confirm'] ?? '')) {
            return ['error', 'The new passwords do not match.', 'account'];
        }
        if ($problem = Auth::passwordProblem($new, (string) $row['username'])) {
            return ['error', $problem, 'account'];
        }
        Db::update('admins', ['pass_hash' => Auth::hash($new)], 'id = :id', ['id' => $row['id']]);
        Auth::logoutEverywhere((int) $row['id']);
        Auth::login(Db::one('SELECT * FROM {admins} WHERE id = ?', [(int) $row['id']]));
        Auth::audit('account.password');
        return ['ok', 'Password changed. Other devices were signed out.', 'account'];
    }

    private static function aTotpBegin(array $in): array
    {
        $_SESSION['totp_pending'] = Totp::secret();
        return ['quiet', '', 'account&totp=setup'];
    }

    private static function aTotpEnable(array $in): array
    {
        $secret = (string) ($_SESSION['totp_pending'] ?? '');
        if ($secret === '' || !Totp::verify($secret, (string) ($in['code'] ?? ''))) {
            return ['error', 'That code did not match — check the time on your phone and try again.', 'account&totp=setup'];
        }
        $user = Auth::user();
        Db::update('admins', ['totp_secret' => Vault::encrypt($secret), 'totp_enabled' => 1], 'id = :id', ['id' => (int) $user['id']]);
        unset($_SESSION['totp_pending']);
        Auth::audit('totp.enable');
        return ['ok', 'Two-factor sign-in is on. 🔐', 'account'];
    }

    private static function aTotpDisable(array $in): array
    {
        $user = Auth::user();
        $row = Db::one('SELECT * FROM {admins} WHERE id = ?', [(int) $user['id']]);
        $secret = Vault::decrypt($row['totp_secret'] ?? null);
        if (!password_verify((string) ($in['password'] ?? ''), (string) $row['pass_hash']) || $secret === null || !Totp::verify($secret, (string) ($in['code'] ?? ''))) {
            return ['error', 'Password or code is not right.', 'account'];
        }
        Db::update('admins', ['totp_secret' => null, 'totp_enabled' => 0], 'id = :id', ['id' => (int) $row['id']]);
        Auth::audit('totp.disable');
        return ['ok', 'Two-factor sign-in is off.', 'account'];
    }

    private static function aAccountLogoutall(array $in): array
    {
        $user = Auth::user();
        Auth::logoutEverywhere((int) $user['id']);
        Auth::login(Db::one('SELECT * FROM {admins} WHERE id = ?', [(int) $user['id']]));
        Auth::audit('account.logoutall');
        return ['ok', 'Signed out everywhere else.', 'account'];
    }

    /* ----------------------------------------------------------------- system */
    private static function aSystemRebuild(array $in): array
    {
        Store::forget();
        return ['ok', 'Cache rebuilt from the database.', 'system'];
    }

    private static function aSystemImport(array $in): array
    {
        $file = $_FILES['backup'] ?? null;
        if (!$file || ($file['error'] ?? 1) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2000000) {
            return ['error', 'Choose a backup .json file (under 2 MB).', 'system'];
        }
        $tmp = YD_STORAGE . '/tmp/' . random_id(12) . '.upload';
        ensure_dir(dirname($tmp));
        move_uploaded_file((string) $file['tmp_name'], $tmp);
        $data = json_decode((string) file_get_contents($tmp), true);
        @unlink($tmp);
        if (!is_array($data) || ($data['format'] ?? '') !== 'yd-backup-1') {
            return ['error', 'That file is not a backup from this dashboard.', 'system'];
        }
        $allowed = ['identity', 'content', 'slots', 'categories', 'seo', 'design', 'companion', 'protection', 'crawlers', 'securitytxt', 'notes'];
        foreach ((array) ($data['settings'] ?? []) as $k => $v) {
            if (in_array($k, $allowed, true) && is_array($v)) {
                Store::set($k, $v);
            }
        }
        $uids = array_column(Photos::all(), 'id', 'uid');
        foreach ((array) ($data['photos'] ?? []) as $p) {
            if (isset($p['uid'], $uids[$p['uid']])) {
                Photos::update((int) $uids[$p['uid']], $p + ['visible' => $p['visible'] ?? 1]);
            }
        }
        if (!empty($data['socials']) && is_array($data['socials'])) {
            Db::query('DELETE FROM {socials}');
            foreach ($data['socials'] as $s) {
                Socials::save((array) $s);
            }
        }
        Auth::audit('system.import');
        return ['ok', 'Backup restored (words, settings, links and photo details).', 'system'];
    }

    public static function exportBackup(): array
    {
        $settings = [];
        foreach (Db::all("SELECT k, v FROM {settings} WHERE k NOT IN ('schema_version', 'seeded_at')") as $row) {
            $settings[$row['k']] = json_decode((string) $row['v'], true);
        }
        return [
            'format' => 'yd-backup-1',
            'exported' => gmdate('c'),
            'settings' => $settings,
            'photos' => array_map(static fn ($p) => array_intersect_key($p, array_flip(['uid', 'title', 'caption', 'alt', 'meta', 'focal_x', 'focal_y', 'visible', 'featured'])) + ['tags' => json_decode((string) $p['tags'], true) ?: []], Photos::all()),
            'socials' => array_map(static fn ($s) => array_intersect_key($s, array_flip(['platform', 'label', 'handle', 'url', 'line', 'featured', 'visible'])), Socials::all()),
        ];
    }

    /** Health checks for the System page. */
    public static function health(): array
    {
        $dirs = ['storage/cache', 'storage/keys', 'storage/originals', 'storage/tmp', 'media/uploads'];
        $writable = [];
        foreach ($dirs as $d) {
            ensure_dir(YD_ROOT . '/' . $d);
            $writable[$d] = is_writable(YD_ROOT . '/' . $d);
        }
        $dbVersion = '';
        try {
            $dbVersion = Db::driver() === 'sqlite' ? 'SQLite ' . Db::value('SELECT sqlite_version()') : (string) Db::value('SELECT VERSION()');
        } catch (Throwable $e) {
            $dbVersion = 'unavailable';
        }
        return [
            'php' => PHP_VERSION,
            'phpOk' => version_compare(PHP_VERSION, '8.1.0', '>='),
            'db' => $dbVersion,
            'ext' => [
                'GD (photo resizing)' => Images::available(),
                'WebP output' => Images::webp(),
                'EXIF (auto-rotate)' => function_exists('exif_read_data'),
                'Fileinfo (upload checks)' => class_exists('finfo'),
                'Sodium (key encryption)' => function_exists('sodium_crypto_secretbox'),
                'cURL (Mochi with a key)' => function_exists('curl_init'),
                'PDO MySQL' => extension_loaded('pdo_mysql'),
                'mbstring' => extension_loaded('mbstring'),
            ],
            'writable' => $writable,
            'limits' => [
                'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
                'post_max_size' => (string) ini_get('post_max_size'),
                'memory_limit' => (string) ini_get('memory_limit'),
                'max_execution_time' => (string) ini_get('max_execution_time') . ' s',
            ],
            'cacheAge' => is_file(YD_STORAGE . '/cache/site.php') ? time_ago((int) filemtime(YD_STORAGE . '/cache/site.php')) : 'not built',
        ];
    }
}
