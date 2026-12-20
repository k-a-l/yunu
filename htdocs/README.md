# htdocs — the site

This file is not uploaded. Setup, deploy and Cloudflare notes are in the [root README](../README.md).

## How a page is made

1. `index.php` loads `storage/cache/site.php`, a PHP-array snapshot of all public content. Visitors never hit MySQL.
2. `Theme::resolve()` picks the mood: an admin preview, then the visitor's choice (`?mood=` or a cookie, if allowed), then the default.
3. `app/templates/<mood>/template.php` renders it, together with `assets/css/base.css` and `assets/themes/<mood>/style.css`.
4. `assets/js/site.js` adds the gallery, lightbox, hearts, the Contact panel, QR codes, protection, notes, mood picker and effects. `buddy.js` is Mochi. Heart counts come from `storage/cache/likes.php`, so pages still don't touch MySQL.
5. With collaborations to show, `assets/css/collabs.css` and `assets/js/collabs.js` load too (the details view and the flash cards). Their data is part of the snapshot; `go.php` reads the saved link from it, so a Visit / Buy only writes the click count.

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
- `data-yd-gallery`, `data-yd-filters`, `data-yd-qr` and `data-reveal` hooks for behaviour;
- `Tpl::shot()` for a gallery photo (it adds the heart, the double-tap and the viewer), `Tpl::like($site, 'site', …)` for the page's heart and `Tpl::contactButton()` for "Contact" in the menu (the panel itself comes with the shared end of the page);
- `Tpl::partial('collabs', ['site' => $site, 'variant' => '<id>'])` for the Collaborations section (it prints nothing when there is nothing to show), with an `<a href="#collabs">` menu link when `Collabs::has($site)`; theme touches go in `assets/css/collabs.css` under `.yd-collabs--<id>`;
- optional extras from `site.js`: `data-yd-reel` (a sliding row with prev/next buttons), `data-yd-scroll` on `<body>` (sets `--scroll` from 0 to 1 down the page), `data-yd-toc` (contents links that follow your reading), `data-yd-index` (photo previews beside the cursor), `data-yd-diyas` (lamps to light), `data-yd-flip` (cards that turn over) and `data-yd-tilt`.

Every theme should also use the four photo spots (`$s['hero']`, `aboutMain`, `aboutSupport`, `story`), because each one can be set per theme in the dashboard.
