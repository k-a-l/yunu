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
        'collabs'    => ['Collaborations', 'bag'],
        'design'     => ['Themes & look', 'palette'],
        'companion'  => ['Chatbot & API keys', 'talk'],
        'protection' => ['Photo protection', 'shield'],
        'seo'        => ['SEO & crawlers', 'globe'],
        'notes'      => ['Notes inbox', 'mail'],
        'likes'      => ['Likes', 'heart'],
        'account'    => ['Account & 2FA', 'user'],
        'email'      => ['Email', 'send'],
        'app'        => ['App & offline', 'phone'],
        'system'     => ['System', 'gear'],
    ];

    /** The menu in groups ('' = no heading). Every key of NAV appears exactly once. */
    public const NAV_GROUPS = [
        ''            => ['dashboard'],
        'Your site'   => ['content', 'photos', 'socials', 'collabs'],
        'Look & feel' => ['design', 'companion', 'protection'],
        'Visitors'    => ['notes', 'likes'],
        'Settings'    => ['seo', 'email', 'app', 'account', 'system'],
    ];

    /**
     * A small drawing of a theme's layout in its current colours with its main photo — for the
     * theme picker and the dashboard. Purely decorative (aria-hidden).
     */
    public static function themeThumb(array $site, string $id, string $class = ''): string
    {
        if (!Theme::exists($id)) {
            return '';
        }
        $c = Theme::look($site, $id)['colors'];
        $hero = Theme::slots($site, $id)['hero'] ?? null;
        $src = is_array($hero) ? (string) strtok((string) ($hero['srcset'] ?? ''), ' ') : '';
        $style = '--tb:' . $c['bg'] . ';--ts:' . $c['surface'] . ';--ti:' . $c['ink'] . ';--tm:' . $c['muted'] . ';--ta:' . $c['accent'] . ';--t2:' . $c['accent2'];
        return '<span class="tthumb tthumb--' . e($id) . ($class !== '' ? ' ' . e($class) : '') . '" style="' . e($style) . '" aria-hidden="true">'
            . ($src !== '' ? '<img src="' . e($src) . '" alt="" loading="lazy" decoding="async">' : '<b class="tthumb__ph"></b>')
            . str_repeat('<i></i>', 6) . '</span>';
    }

    /** Menu label — the chatbot entry carries the bot's current name. */
    public static function navLabel(string $key, array $site): string
    {
        if ($key === 'companion') {
            return Companion::name($site['companion'] ?? []) . ' & API keys';
        }
        return self::NAV[$key][0] ?? $key;
    }

    /**
     * @return array{0:string,1:string,2:string,3?:array} [flash type, message, page to return to,
     *         extras such as ['undo' => action]]
     */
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
        $uid = (string) (Photos::find($id)['uid'] ?? '');
        Photos::delete($id);
        if ($uid !== '') {
            Likes::forget($uid);
        }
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

    /** The email shown in the Contact panel (optional). */
    private static function aContactSave(array $in): array
    {
        $raw = trim((string) ($in['email'] ?? ''));
        $email = Auth::normalizeEmail($raw);
        if ($raw !== '' && $email === '') {
            return ['error', 'That email doesn’t look right.', 'socials'];
        }
        Store::set('contact', ['email' => $email]);
        return ['ok', $email !== '' ? 'The Contact panel now shows ' . $email . '.' : 'No email in the Contact panel.', 'socials'];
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
        if (isset($in['ph_sent'])) {
            $look['photos'] = [];
            foreach (array_keys(Theme::PHOTO_SPOTS) as $spot) {
                $uid = (string) ($in['ph_' . $spot] ?? '');
                if (preg_match('/^[A-Za-z0-9_-]{4,24}$/', $uid)) {
                    $look['photos'][$spot] = $uid;
                }
            }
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
        if (isset($in['offer_sent'])) {
            $offer = array_map('strval', (array) ($in['offer'] ?? []));
            $design['hidden'] = array_values(array_diff(array_keys(Theme::TEMPLATES), $offer));
        }
        if (in_array($in['motion'] ?? '', ['full', 'calm', 'off'], true)) {
            $design['motion'] = $in['motion'];
        }
        if (Theme::exists($tpl)) {
            $look = self::lookFromInput($in);
            $photos = $look['photos'] ?? null;
            unset($look['motion'], $look['photos']);
            $design['templates'] = (array) ($design['templates'] ?? []);
            $design['templates'][$tpl] = $look;
            if (is_array($photos)) {
                $uids = array_column(Photos::all(), 'uid');
                $photos = array_filter($photos, static fn ($uid) => in_array($uid, $uids, true));
                $design['photos'] = (array) ($design['photos'] ?? []);
                if ($photos === []) {
                    unset($design['photos'][$tpl]);
                } else {
                    $design['photos'][$tpl] = $photos;
                }
            }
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

    /**
     * One schedule rule from form fields (template, label, from, to, start, end, days[],
     * yearly, enabled), or null without a valid theme. Dates in the wrong order are swapped.
     */
    private static function scheduleRule(array $r, string $id = ''): ?array
    {
        if (!Theme::exists((string) ($r['template'] ?? ''))) {
            return null;
        }
        $date = static fn ($v): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) && strtotime((string) $v) !== false ? (string) $v : '';
        $time = static fn ($v): string => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $v) ? (string) $v : '';
        [$from, $to] = [$date($r['from'] ?? ''), $date($r['to'] ?? '')];
        if ($from !== '' && $to !== '' && empty($r['yearly']) && $to < $from) {
            [$from, $to] = [$to, $from];
        }
        $days = array_values(array_unique(array_filter(array_map('intval', (array) ($r['days'] ?? [])), static fn ($d) => $d >= 1 && $d <= 7)));
        sort($days);
        return [
            'id' => preg_match('/^[a-z0-9]{6,16}$/', $id) ? $id : random_id(8),
            'enabled' => !empty($r['enabled']),
            'template' => (string) $r['template'],
            'label' => clean_text($r['label'] ?? '', 40),
            'from' => $from,
            'to' => $to,
            'yearly' => !empty($r['yearly']),
            'start' => $time($r['start'] ?? ''),
            'end' => $time($r['end'] ?? ''),
            'days' => count($days) === 7 ? [] : $days,
        ];
    }

    /** Rule name for messages: its label, else its theme ("🌙 Noir"). */
    private static function ruleName(array $rule): string
    {
        $t = Theme::TEMPLATES[$rule['template']] ?? ['emoji' => '', 'label' => $rule['template']];
        return ($rule['label'] ?? '') !== '' ? (string) $rule['label'] : trim($t['emoji'] . ' ' . $t['label']);
    }

    /** Back to the schedule, keeping the theme whose look is open in the editor. */
    private static function scheduleBack(array $in): string
    {
        $edit = (string) ($in['edit'] ?? '');
        return 'design' . (Theme::exists($edit) ? '&edit=' . rawurlencode($edit) : '') . '#schedule';
    }

    /** @return array{0:array,1:int} [rules, position of $id or -1] */
    private static function scheduleFind(string $id): array
    {
        $rules = array_values(array_filter((array) (Store::get('design')['schedule'] ?? []), 'is_array'));
        foreach ($rules as $i => $r) {
            if (($r['id'] ?? '') === $id) {
                return [$rules, $i];
            }
        }
        return [$rules, -1];
    }

    private static function scheduleStore(array $rules, string $audit): void
    {
        $design = (array) Store::get('design');
        $design['schedule'] = array_slice(array_values($rules), 0, 20);
        Store::set('design', $design);
        Auth::audit('schedule.' . $audit, count($design['schedule']) . ' rule(s)');
    }

    /** Theme schedule as one form (all rules at once): rows in priority order; empty and "remove" rows are dropped. */
    private static function aScheduleSave(array $in): array
    {
        $rules = [];
        foreach ((array) ($in['rules'] ?? []) as $pos => $r) {
            if (is_array($r) && empty($r['remove']) && ($rule = self::scheduleRule($r, (string) ($r['id'] ?? ''))) !== null) {
                $rules[(int) $pos] = $rule;
            }
        }
        if (preg_match('/^(\d+):(up|down)$/', (string) ($in['move'] ?? ''), $m) && isset($rules[$m[1]])) {
            $keys = array_keys($rules);
            $i = (int) array_search((int) $m[1], $keys, true);
            $j = $m[2] === 'up' ? $i - 1 : $i + 1;
            if (isset($keys[$j])) {
                [$keys[$i], $keys[$j]] = [$keys[$j], $keys[$i]];
                $rules = array_combine($keys, array_map(static fn ($k) => $rules[$k], $keys));
            }
        }
        self::scheduleStore($rules, 'save');
        return ['ok', $rules ? 'Theme schedule saved. 🗓️' : 'Schedule cleared — the default theme shows all the time.', self::scheduleBack($in)];
    }

    private static function aScheduleAdd(array $in): array
    {
        $rule = self::scheduleRule($in);
        if ($rule === null) {
            return ['error', 'Choose which theme the rule should show.', self::scheduleBack($in)];
        }
        [$rules] = self::scheduleFind('');
        if (count($rules) >= 20) {
            return ['error', 'That’s 20 rules already — remove one first.', self::scheduleBack($in)];
        }
        $rules[] = $rule;
        self::scheduleStore($rules, 'add');
        return ['ok', 'Rule added: ' . self::ruleName($rule) . ' · ' . Theme::describeRule($rule) . '.', self::scheduleBack($in)];
    }

    private static function aScheduleUpdate(array $in): array
    {
        [$rules, $i] = self::scheduleFind((string) ($in['id'] ?? ''));
        if ($i < 0) {
            return ['error', 'That rule is no longer there.', self::scheduleBack($in)];
        }
        $rule = self::scheduleRule($in, (string) $rules[$i]['id']);
        if ($rule === null) {
            return ['error', 'Choose which theme the rule should show.', self::scheduleBack($in)];
        }
        $rules[$i] = $rule;
        self::scheduleStore($rules, 'update');
        return ['ok', 'Rule saved: ' . self::ruleName($rule) . '.', self::scheduleBack($in)];
    }

    private static function aScheduleToggle(array $in): array
    {
        [$rules, $i] = self::scheduleFind((string) ($in['id'] ?? ''));
        if ($i < 0) {
            return ['error', 'That rule is no longer there.', self::scheduleBack($in)];
        }
        $rules[$i]['enabled'] = empty($rules[$i]['enabled']);
        self::scheduleStore($rules, 'toggle');
        return ['ok', self::ruleName($rules[$i]) . ($rules[$i]['enabled'] ? ' is on.' : ' is off.'), self::scheduleBack($in)];
    }

    private static function aScheduleMove(array $in): array
    {
        [$rules, $i] = self::scheduleFind((string) ($in['id'] ?? ''));
        $j = ($in['dir'] ?? '') === 'up' ? $i - 1 : $i + 1;
        if ($i < 0 || !isset($rules[$j])) {
            return ['quiet', '', self::scheduleBack($in)];
        }
        [$rules[$i], $rules[$j]] = [$rules[$j], $rules[$i]];
        self::scheduleStore($rules, 'move');
        return ['ok', '', self::scheduleBack($in)];
    }

    private static function aScheduleDelete(array $in): array
    {
        [$rules, $i] = self::scheduleFind((string) ($in['id'] ?? ''));
        if ($i < 0) {
            return ['quiet', '', self::scheduleBack($in)];
        }
        $rule = $rules[$i];
        array_splice($rules, $i, 1);
        self::scheduleStore($rules, 'delete');
        self::stash('schedule.undo', ['rules' => [$rule], 'at' => $i]);
        return ['ok', 'Removed: ' . self::ruleName($rule) . '.', self::scheduleBack($in), ['undo' => 'schedule.undo']];
    }

    private static function aScheduleClear(array $in): array
    {
        [$rules] = self::scheduleFind('');
        if (!$rules) {
            return ['quiet', '', self::scheduleBack($in)];
        }
        self::scheduleStore([], 'clear');
        self::stash('schedule.undo', ['rules' => $rules, 'at' => 0]);
        return ['ok', count($rules) === 1 ? 'The rule was removed — the default theme shows all the time.' : 'All ' . count($rules) . ' rules removed — the default theme shows all the time.', self::scheduleBack($in), ['undo' => 'schedule.undo']];
    }

    private static function aScheduleUndo(array $in): array
    {
        $data = self::unstash('schedule.undo');
        $back = array_values(array_filter((array) ($data['rules'] ?? []), 'is_array'));
        if (!$back) {
            return ['error', 'There is nothing to undo any more.', self::scheduleBack($in)];
        }
        [$rules] = self::scheduleFind('');
        $ids = array_column($rules, 'id');
        $back = array_values(array_filter($back, static fn ($r) => !in_array($r['id'] ?? '', $ids, true)));
        array_splice($rules, max(0, min(count($rules), (int) ($data['at'] ?? 0))), 0, $back);
        self::scheduleStore($rules, 'undo');
        return ['ok', count($back) === 1 ? 'Rule restored.' : count($back) . ' rules restored.', self::scheduleBack($in)];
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
            'name' => clean_text($in['name'] ?? 'Yunu', 30) ?: 'Yunu',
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
        return ['ok', Companion::name((array) Store::get('companion')) . '’s settings saved. 🍓', 'companion'];
    }

    private static function aKeyAdd(array $in): array
    {
        try {
            $id = Companion::addKey((string) ($in['provider'] ?? ''), (string) ($in['label'] ?? ''), (string) ($in['secret'] ?? ''), (string) ($in['base_url'] ?? ''), (string) ($in['model'] ?? ''));
        } catch (Throwable $e) {
            return ['error', $e->getMessage(), 'companion'];
        }
        Auth::audit('key.add', '#' . $id . ' ' . ($in['provider'] ?? ''));
        return ['ok', 'Key saved (encrypted). Use “Test” to check it, then pick it for the chatbot.', 'companion'];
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
    /** Install as an app (PWA): on/off, the install button and the names under the icon. */
    private static function aAppSave(array $in): array
    {
        Store::set('pwa', [
            'enabled' => !empty($in['enabled']),
            'installButton' => !empty($in['installButton']),
            'name' => clean_text($in['name'] ?? '', 45),
            'shortName' => clean_text($in['shortName'] ?? '', 12),
        ]);
        Auth::audit('app.save');
        return ['ok', 'App settings saved.', 'app'];
    }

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
    /* ------------------------------------------------------------------ likes */
    private static function aLikesSave(array $in): array
    {
        $photos = !empty($in['photos']);
        $page = !empty($in['site']);
        Store::set('likes', ['enabled' => $photos || $page, 'photos' => $photos, 'site' => $page, 'showCounts' => !empty($in['showCounts']), 'demo' => !empty($in['demo'])]);
        Auth::audit('likes.save', ($photos ? 'photos ' : '') . ($page ? 'page ' : '') . (!empty($in['showCounts']) ? 'numbers' : 'no numbers'));
        $msg = match (true) {
            $photos && $page => 'Likes saved. 💗',
            $photos => 'Saved — hearts show on photos only (no heart for the whole page).',
            $page => 'Saved — only the heart for the whole page shows (none on photos).',
            default => 'Likes are switched off — no hearts show on the site.',
        };
        return ['ok', $msg, 'likes'];
    }

    /** Set the shown counts; later likes from visitors add to them. */
    private static function aLikesCounts(array $in): array
    {
        $site = Store::snapshot();
        $changed = 0;
        $counts = Likes::counts();
        foreach ((array) ($in['n'] ?? []) as $k => $n) {
            $k = (string) $k;
            if (!Likes::known($k, $site) || !is_numeric($n)) {
                continue;
            }
            $n = max(0, min(99999999, (int) $n));
            if ($n !== (int) ($counts[$k] ?? 0)) {
                Likes::set($k, $n);
                $changed++;
            }
        }
        Likes::rebuild();
        if ($changed > 0) {
            Auth::audit('likes.counts', $changed . ' changed');
        }
        return ['quiet', $changed > 0 ? 'Like counts saved (' . $changed . ' changed).' : 'Nothing changed.', 'likes'];
    }

    /* --------------------------------------------------------- collaborations */
    /** The section on the site: on/off and its words. */
    private static function aCollabsSave(array $in): array
    {
        $cur = (array) Store::get('collabs', []);
        $cur['enabled'] = !empty($in['enabled']);
        $cur['kicker'] = clean_text($in['kicker'] ?? '', 40);
        $cur['title'] = clean_text($in['title'] ?? '', 90) ?: 'Collaborations';
        $cur['intro'] = clean_text($in['intro'] ?? '', 300, true);
        $cur['disclosure'] = clean_text($in['disclosure'] ?? '', 200);
        $cur['place'] = isset(Collabs::PLACES[$in['place'] ?? '']) ? (string) $in['place'] : 'end';
        $cur['products'] = isset(Collabs::LISTS[$in['products'] ?? '']) ? (string) $in['products'] : 'featured';
        $cur['picksTitle'] = clean_text($in['picksTitle'] ?? '', 60);
        Store::set('collabs', $cur);
        Auth::audit('collabs.save', ($cur['enabled'] ? 'on' : 'off') . ', ' . $cur['place'] . ', ' . $cur['products']);
        $where = ['top' => 'first, before the home screen', 'hero' => 'right after the home screen', 'gallery' => 'after the photos', 'end' => 'near the end of the page'];
        return ['ok', $cur['enabled'] ? 'Collaborations section saved: it shows ' . $where[$cur['place']] . '.' : 'The Collaborations section is hidden on the site.', 'collabs'];
    }

    /** Flash cards: the pop-up stories for promoted products and companies. */
    private static function aCollabsFlash(array $in): array
    {
        $from = Collabs::date((string) ($in['flash_from'] ?? ''));
        $to = Collabs::date((string) ($in['flash_to'] ?? ''));
        if ($from !== '' && $to !== '' && $to < $from) {
            return ['error', 'The pop-ups’ last day is before the first day.', 'collabs#flash'];
        }
        $flash = ['from' => $from, 'to' => $to, 'max' => max(1, min(12, (int) ($in['flash_max'] ?? 5)))];
        $on = [];
        $names = ['stories' => 'the stories', 'popup' => 'the pop-up card', 'tile' => 'the corner tile'];
        foreach (Collabs::DESIGNS as $d) {
            $flash[$d] = [
                'enabled'   => !empty($in[$d . '_enabled']),
                'mode'      => ($in[$d . '_mode'] ?? '') === 'stay' ? 'stay' : 'timed',
                'seconds'   => max(2, min(60, (int) ($in[$d . '_seconds'] ?? 6))),
                'delay'     => max(0, min(120, (int) ($in[$d . '_delay'] ?? 6))),
                'frequency' => in_array($in[$d . '_frequency'] ?? '', ['every', 'session', 'day', 'week'], true) ? (string) $in[$d . '_frequency'] : 'session',
                'show'      => in_array($in[$d . '_show'] ?? '', ['all', 'brands', 'products'], true) ? (string) $in[$d . '_show'] : 'all',
            ];
            if ($flash[$d]['enabled']) {
                $on[] = $names[$d];
            }
        }
        $flash['tile']['side'] = ($in['tile_side'] ?? '') === 'right' ? 'right' : 'left';
        $cur = (array) Store::get('collabs', []);
        $cur['flash'] = $flash;
        Store::set('collabs', $cur);
        Auth::audit('collabs.flash', $on ? implode(', ', $on) : 'off');
        $list = count($on) > 1 ? implode(', ', array_slice($on, 0, -1)) . ' and ' . end($on) : ($on[0] ?? '');
        return ['ok', $on ? 'Pop-ups saved. Showing: ' . $list . '.' : 'Pop-ups saved (all switched off).', 'collabs#flash'];
    }

    private static function aCollabBrandSave(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        try {
            $saved = Collabs::saveBrand($in, $id);
        } catch (InvalidArgumentException $e) {
            return ['error', $e->getMessage(), 'collabs&brand=' . ($id ?: 'new')];
        }
        Auth::audit($id ? 'collab.brand.save' : 'collab.brand.add', clean_text($in['name'] ?? '', 120));
        return ['ok', $id ? 'Company saved.' : 'Company added — now add its products. ✨', 'collabs&brand=' . $saved . ($id ? '' : '#products')];
    }

    private static function aCollabBrandDelete(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        $brand = Collabs::brand($id);
        if ($brand === null) {
            return ['error', 'That company was not found.', 'collabs'];
        }
        Collabs::deleteBrand($id);
        Auth::audit('collab.brand.delete', (string) $brand['name']);
        return ['ok', '“' . $brand['name'] . '” and its products were removed.', 'collabs'];
    }

    private static function aCollabBrandFlip(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        $brand = Collabs::brand($id);
        if ($brand === null) {
            return ['error', 'That company was not found.', 'collabs'];
        }
        $field = ($in['field'] ?? '') === 'promoted' ? 'promoted' : 'visible';
        $on = Collabs::flip('brands', $id, $field);
        $msg = $field === 'visible' ? ($on ? '“' . $brand['name'] . '” shows on the site.' : '“' . $brand['name'] . '” is hidden.') : ($on ? '“' . $brand['name'] . '” is promoted (flash cards).' : '“' . $brand['name'] . '” is no longer promoted.');
        return ['ok', $msg, ($in['back'] ?? '') === 'brand' ? 'collabs&brand=' . $id : 'collabs#brand-' . $id];
    }

    private static function aCollabBrandMove(array $in): array
    {
        Collabs::move('brands', (int) ($in['id'] ?? 0), ($in['dir'] ?? '') === 'up' ? 'up' : 'down');
        return ['ok', 'Order saved.', 'collabs#brand-' . (int) ($in['id'] ?? 0)];
    }

    private static function aCollabClicksReset(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        if (Collabs::brand($id) === null) {
            return ['error', 'That company was not found.', 'collabs'];
        }
        Db::update('brands', ['clicks' => 0], 'id = :id', ['id' => $id]);
        Db::query('UPDATE {products} SET clicks = 0 WHERE brand_id = ?', [$id]);
        Auth::audit('collab.clicks.reset', '#' . $id);
        return ['ok', 'Click counts start again from zero.', 'collabs&brand=' . $id];
    }

    private static function aCollabProductSave(array $in): array
    {
        $brandId = (int) ($in['brand_id'] ?? 0);
        $id = (int) ($in['id'] ?? 0);
        try {
            $saved = Collabs::saveProduct($in, $brandId, $id);
        } catch (InvalidArgumentException $e) {
            return ['error', $e->getMessage(), 'collabs&brand=' . $brandId . '&product=' . ($id ?: 'new')];
        }
        Auth::audit($id ? 'collab.product.save' : 'collab.product.add', clean_text($in['name'] ?? '', 160));
        return ['ok', $id ? 'Product saved.' : 'Product added. 🛍️', 'collabs&brand=' . $brandId . '#product-' . $saved];
    }

    private static function aCollabProductDelete(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        $product = Collabs::product($id);
        if ($product === null) {
            return ['error', 'That product was not found.', 'collabs'];
        }
        Collabs::deleteProduct($id);
        Auth::audit('collab.product.delete', (string) $product['name']);
        return ['ok', '“' . $product['name'] . '” was removed.', 'collabs&brand=' . (int) $product['brand_id'] . '#products'];
    }

    private static function aCollabProductFlip(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        $product = Collabs::product($id);
        if ($product === null) {
            return ['error', 'That product was not found.', 'collabs'];
        }
        $field = ($in['field'] ?? '') === 'promoted' ? 'promoted' : 'visible';
        $on = Collabs::flip('products', $id, $field);
        $msg = $field === 'visible' ? ($on ? '“' . $product['name'] . '” shows on the site.' : '“' . $product['name'] . '” is hidden.') : ($on ? '“' . $product['name'] . '” is promoted (flash cards).' : '“' . $product['name'] . '” is no longer promoted.');
        return ['ok', $msg, 'collabs&brand=' . (int) $product['brand_id'] . '#product-' . $id];
    }

    private static function aCollabProductMove(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        $product = Collabs::product($id);
        Collabs::move('products', $id, ($in['dir'] ?? '') === 'up' ? 'up' : 'down');
        return ['ok', 'Order saved.', 'collabs&brand=' . (int) ($product['brand_id'] ?? 0) . '#product-' . $id];
    }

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
        $id = (int) ($in['id'] ?? 0);
        $note = Db::one('SELECT * FROM {notes} WHERE id = ?', [$id]);
        if ($note === null) {
            return ['quiet', '', 'notes'];
        }
        $replies = Db::all('SELECT * FROM {note_replies} WHERE note_id = ?', [$id]);
        Db::query('DELETE FROM {note_replies} WHERE note_id = ?', [$id]);
        Db::query('DELETE FROM {notes} WHERE id = ?', [$id]);
        unset($_SESSION['reply_draft'][$id]);
        self::stash('note.undo', ['note' => $note, 'replies' => $replies]);
        return ['quiet', 'Note deleted.', 'notes', ['undo' => 'note.undo']];
    }

    private static function aNoteUndo(array $in): array
    {
        $data = self::unstash('note.undo');
        if (!is_array($data['note'] ?? null)) {
            return ['error', 'There is nothing to undo any more.', 'notes'];
        }
        Db::insert('notes', $data['note']);
        foreach ((array) ($data['replies'] ?? []) as $reply) {
            Db::insert('note_replies', $reply);
        }
        return ['quiet', 'Note restored.', 'notes#note-' . (int) $data['note']['id']];
    }

    /** The subject a reply starts with: "Re: your note to Yuneesha". */
    public static function replySubject(array $site): string
    {
        $first = plain((string) ($site['identity']['firstName'] ?? ''));
        return 'Re: your note' . ($first !== '' ? ' to ' . $first : '');
    }

    /**
     * Answer a visitor note by email (notes that came with an email only). The visitor sees it
     * from the Email page's sender; their answer goes to the signed-in owner's email. If the
     * message can't be sent, the typed reply is kept for the next try.
     */
    private static function aNoteReply(array $in): array
    {
        $id = (int) ($in['id'] ?? 0);
        $back = 'notes#note-' . $id;
        $note = Db::one('SELECT * FROM {notes} WHERE id = ?', [$id]);
        if ($note === null) {
            return ['error', 'That note is no longer there.', 'notes'];
        }
        $to = Auth::normalizeEmail($note['email'] ?? '');
        if ($to === '') {
            return ['error', 'This note came without an email address, so it can’t be answered by email.', $back];
        }
        $draft = [
            'subject' => clean_text($in['subject'] ?? '', 150),
            'body' => clean_text($in['body'] ?? '', 5000, true),
            'quote' => !empty($in['quote']),
        ];
        $keep = static function (string $message) use ($id, $draft, $back): array {
            $_SESSION['reply_draft'][$id] = $draft;
            return ['error', $message, $back];
        };
        if (mb_strlen($draft['body']) < 2) {
            return $keep('Write your reply first.');
        }
        if (!Mailer::configured()) {
            return $keep('Email sending isn’t set up yet — set it up on the Email page. Your reply is kept here.');
        }
        $subject = $draft['subject'] !== '' ? $draft['subject'] : self::replySubject(Store::snapshot());
        $again = (int) Db::value('SELECT COUNT(*) FROM {note_replies} WHERE note_id = ? AND body = ? AND created_at > ?', [$id, $draft['body'], time() - 300]);
        if ($again > 0) {
            unset($_SESSION['reply_draft'][$id]);
            return ['quiet', 'That reply was already sent.', $back];
        }
        $user = (array) Auth::user();
        [$text, $html] = Mailer::replyMail($draft['body'], $note, $draft['quote']);
        [$sent, $error] = Mailer::send($to, $subject, $text, $html, ['replyTo' => (string) ($user['email'] ?? ''), 'personal' => true]);
        if (!$sent) {
            return $keep('The reply was not sent: ' . rtrim($error, '.') . '. Your text is kept — try again.');
        }
        Db::insert('note_replies', ['note_id' => $id, 'admin_id' => (int) ($user['id'] ?? 0), 'to_email' => $to, 'subject' => $subject, 'body' => $draft['body'], 'created_at' => time()]);
        Db::update('notes', ['replied_at' => time(), 'is_read' => 1], 'id = :id', ['id' => $id]);
        unset($_SESSION['reply_draft'][$id]);
        Auth::audit('note.reply', 'note #' . $id);
        return ['quiet', 'Reply sent to ' . $to . ' ✉️', $back];
    }

    /* -------------------------------------------------------------------- undo */
    /** Keep what was just removed for 10 minutes, so the flash message can offer "Undo". */
    private static function stash(string $action, array $data): void
    {
        $_SESSION['undo'] = ['action' => $action, 'data' => $data, 'at' => time()];
    }

    private static function unstash(string $action): ?array
    {
        $undo = $_SESSION['undo'] ?? null;
        unset($_SESSION['undo']);
        if (!is_array($undo) || ($undo['action'] ?? '') !== $action || time() - (int) ($undo['at'] ?? 0) > 600) {
            return null;
        }
        return (array) ($undo['data'] ?? []);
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
        if ($problem = Auth::passwordProblem($new, (string) $row['email'])) {
            return ['error', $problem, 'account'];
        }
        Db::update('admins', ['pass_hash' => Auth::hash($new)], 'id = :id', ['id' => $row['id']]);
        Auth::logoutEverywhere((int) $row['id']);
        Auth::login(Db::one('SELECT * FROM {admins} WHERE id = ?', [(int) $row['id']]));
        Auth::audit('account.password');
        return ['ok', 'Password changed. Other devices were signed out.', 'account'];
    }

    /** Change the sign-in email. With email set up, the new address must be confirmed first. */
    private static function aAccountEmail(array $in): array
    {
        $user = Auth::user();
        $row = Db::one('SELECT * FROM {admins} WHERE id = ?', [(int) $user['id']]);
        if (!password_verify((string) ($in['current'] ?? ''), (string) $row['pass_hash'])) {
            return ['error', 'Your current password is not right.', 'account'];
        }
        $new = Auth::normalizeEmail($in['email'] ?? '');
        if ($new === '') {
            return ['error', 'That email address does not look right.', 'account'];
        }
        if ($new === (string) $row['email']) {
            return ['quiet', 'That is already your email.', 'account'];
        }
        $taken = Auth::findByEmail($new);
        if ($taken !== null && (int) $taken['id'] !== (int) $row['id']) {
            return ['error', 'That email is already used by another account.', 'account'];
        }
        if (!Mailer::configured()) {
            Db::update('admins', ['email' => $new, 'username' => mb_substr($new, 0, 60), 'email_verified_at' => 0], 'id = :id', ['id' => (int) $row['id']]);
            Auth::audit('email.change', 'direct');
            return ['ok', 'Email changed. Set up email sending (Email page), then confirm the address here.', 'account'];
        }
        $raw = Auth::issueToken((int) $row['id'], 'email', 172800, $new);
        [$ok, $err] = self::sendLink($new, 'Confirm your new email', 'You asked to use this address to sign in to ' . self::owner() . '’s dashboard. Confirm it and password-reset links will come here.', 'Confirm this email', $raw, 'Didn’t ask for this? Ignore this email — nothing changes.');
        if (!$ok) {
            return ['error', 'Could not send the confirmation email: ' . $err, 'account'];
        }
        Auth::audit('email.change', 'link sent');
        return ['ok', 'Almost done — open the link we just sent to ' . $new . '. Until then you keep signing in with your current email.', 'account'];
    }

    private static function aAccountVerify(array $in): array
    {
        $user = Auth::user();
        $email = (string) ($user['email'] ?? '');
        if ($email === '') {
            return ['error', 'Add your email first.', 'account'];
        }
        if (!Mailer::configured()) {
            return ['error', 'Set up email sending first — then come back and confirm your address.', 'email'];
        }
        $raw = Auth::issueToken((int) $user['id'], 'verify', 172800);
        [$ok, $err] = self::sendLink($email, 'Confirm your email', 'One tap confirms that password-reset links for ' . self::owner() . '’s dashboard reach you here.', 'Confirm my email', $raw, 'Didn’t ask for this? You can ignore this email.');
        if (!$ok) {
            return ['error', 'Could not send the email: ' . $err, 'account'];
        }
        Auth::audit('email.verify', 'link sent');
        return ['ok', 'Sent! Open the link in ' . $email . ' to confirm it.', 'account'];
    }

    private static function owner(): string
    {
        return plain(Store::get('identity')['firstName'] ?? 'the');
    }

    private static function sendLink(string $to, string $title, string $intro, string $button, string $token, string $outro): array
    {
        [$text, $html] = Mailer::linkMail($title, $intro, $button, site_url('super-admin/?p=verify&token=' . $token), $outro);
        return Mailer::send($to, $title . ' — ' . self::owner() . '’s dashboard', $text, $html);
    }

    /* ------------------------------------------------------------------ email */
    private static function aEmailSave(array $in): array
    {
        $old = (array) Store::get('mail');
        $host = strtolower(clean_text($in['host'] ?? '', 190));
        if ($host !== '' && !preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $host)) {
            return ['error', 'The server should be a hostname like smtp.gmail.com.', 'email'];
        }
        $fromEmail = Auth::normalizeEmail($in['fromEmail'] ?? '');
        if (trim((string) ($in['fromEmail'] ?? '')) !== '' && $fromEmail === '') {
            return ['error', 'The “send as” address does not look like an email.', 'email'];
        }
        $password = (string) ($in['password'] ?? '');
        $stored = !empty($in['clearPassword']) ? '' : ($password !== '' ? Vault::encrypt($password) : (string) ($old['password'] ?? ''));
        Store::set('mail', [
            'host' => $host,
            'port' => max(1, min(65535, (int) ($in['port'] ?? 587) ?: 587)),
            'secure' => ($in['secure'] ?? 'tls') === 'ssl' ? 'ssl' : 'tls',
            'username' => clean_text($in['username'] ?? '', 190),
            'password' => $stored,
            'fromEmail' => $fromEmail,
            'fromName' => clean_text($in['fromName'] ?? '', 80),
        ]);
        Auth::audit('email.save', $host);
        return ['ok', 'Email settings saved — send a test to check them.', 'email'];
    }

    private static function aEmailTest(array $in): array
    {
        $user = Auth::user();
        $to = Auth::normalizeEmail($in['to'] ?? '') ?: (string) ($user['email'] ?? '');
        if ($to === '') {
            return ['error', 'Type an address to send the test to.', 'email'];
        }
        [$ok, $err] = Mailer::send($to, 'Test email from ' . self::owner() . '’s dashboard', "It works! Your website can send email.\n\nPassword-reset links will arrive this way.");
        Auth::audit('email.test', $ok ? 'sent' : 'failed');
        return $ok ? ['quiet', 'Test email sent to ' . $to . ' — check the inbox (and spam). 💌', 'email'] : ['error', 'Could not send: ' . $err, 'email'];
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
        $allowed = ['identity', 'content', 'slots', 'categories', 'seo', 'design', 'companion', 'protection', 'crawlers', 'securitytxt', 'notes', 'pwa', 'likes', 'contact', 'collabs'];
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
        foreach (Db::all("SELECT k, v FROM {settings} WHERE k NOT IN ('schema_version', 'seeded_at', 'mail')") as $row) {
            $settings[$row['k']] = json_decode((string) $row['v'], true);
        }
        return [
            'format' => 'yd-backup-1',
            'exported' => gmdate('c'),
            'settings' => $settings,
            'photos' => array_map(static fn ($p) => array_intersect_key($p, array_flip(['uid', 'title', 'caption', 'alt', 'meta', 'focal_x', 'focal_y', 'visible', 'featured'])) + ['tags' => json_decode((string) $p['tags'], true) ?: []], Photos::all()),
            'socials' => array_map(static fn ($s) => array_intersect_key($s, array_flip(['platform', 'label', 'handle', 'url', 'line', 'featured', 'visible'])), Socials::all()),
            // For your records (images are not included; restoring a backup does not add these back).
            'collaborations' => array_map(static fn ($b) => array_intersect_key($b, array_flip(['name', 'slug', 'tagline', 'about', 'website', 'link', 'label', 'code', 'code_note', 'clicks']))
                + ['products' => array_map(static fn ($p) => array_intersect_key($p, array_flip(['name', 'slug', 'summary', 'details', 'price', 'sale_price', 'currency', 'link', 'code', 'clicks'])) + ['fields' => Collabs::fields($p['fields'])], Collabs::products((int) $b['id']))],
                Collabs::brands()),
        ];
    }

    /** Health checks for the System page. */
    public static function health(): array
    {
        $dirs = ['storage/cache', 'storage/keys', 'storage/originals', 'storage/tmp', 'media/uploads', 'media/collabs'];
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
                'cURL (chatbot key, “Fill in from a link”)' => function_exists('curl_init'),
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
