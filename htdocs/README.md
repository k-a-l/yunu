# htdocs — the site

This file is not uploaded. Setup, deploy and Cloudflare notes are in the [root README](../README.md).

## How a page is made

1. `index.php` loads `storage/cache/site.php`, a PHP-array snapshot of all public content. Visitors never hit MySQL.
2. `Theme::resolve()` picks the mood: an admin preview, then the visitor's choice (`?mood=` or a cookie, if allowed), then the default.
3. `app/templates/<mood>/template.php` renders it, together with `assets/css/base.css` and `assets/themes/<mood>/style.css`.
4. `assets/js/site.js` adds the gallery, lightbox, QR codes, protection, notes, mood picker and effects. `buddy.js` is Mochi.

Every dashboard save rebuilds the snapshot. If MySQL is down, the last snapshot keeps the site online. With no snapshot at all, the defaults in `app/seed/defaults.php` render.

## Rules for InfinityFree

- Use rewrite rules only in `.htaccess`. `Header`, `Options` and `php_value` break sites there, so headers are sent from PHP.
- Everything stays inside `htdocs/` (open_basedir). `app/` and `storage/` are refused by rewrite rules. Their PHP files also exit when opened directly, and cached data is stored as PHP that prints nothing.
- No URL contains the word "chat" (InfinityFree filters it), which is why the bot endpoint is `api/companion.php`.
- `mail()` is disabled, so visitor notes go to the dashboard inbox.

## Adding a mood

Create `app/templates/<id>/template.php` and `assets/themes/<id>/style.css`, then register it in `Theme::TEMPLATES` (`app/lib/Theme.php`). Use these:

- the tokens `--bg --surface --ink --muted --accent --accent-2 --radius --font-display --font-body --font-script`;
- `Tpl::photo()` for photos (responsive, protected, focal point);
- `data-yd-gallery`, `data-yd-filters`, `data-yd-qr` and `data-reveal` hooks for behaviour.
