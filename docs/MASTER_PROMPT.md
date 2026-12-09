# Master prompt — "Yuneesha" v2: a lovable, fully dynamic PHP portfolio

> Improved brief for the second version of yunishadhungana.com.np. Paste it into any AI
> builder or hand it to a developer; every decision below is deliberate.

## 1. The goal in one sentence

Turn Yuneesha (Yunisha) Dhungana's static portfolio into a **cute, warm, irresistibly
lovable** personal site that she can run herself: every word, photo, colour, shape, font
and mood is editable from a private **/super-admin** dashboard, with a sweet talking
companion bot, and it must run on **InfinityFree free hosting** (PHP + MySQL) behind
Cloudflare.

## 2. Who she is (the only facts the site and the bot may use)

- Name: **Yuneesha Dhungana** (legal spelling **Yunisha Dhungana**)
- Work: **self-driven content creator**; **has handled social media for a few organizations**
- Instagram `@___yunisha.d` — https://www.instagram.com/___yunisha.d
- TikTok `@__yunisha.d` — https://www.tiktok.com/@__yunisha.d
- Facebook `yunisha.dhungana.7` — https://www.facebook.com/yunisha.dhungana.7
- Never invent follower counts, age, school, relationships, achievements, quotes or
  history. New facts only come from the admin panel.

## 3. Hard technical constraints

| Area | Rule |
| --- | --- |
| Server | PHP 8.1–8.4 (InfinityFree runs 8.4), MySQL/MariaDB via PDO, no Composer, no framework |
| Front end | HTML5, CSS3, vanilla ES modules; Three.js is the only library (Ethereal mood) |
| Forbidden | React, Vue, Next, Angular, TypeScript, Tailwind, Bootstrap, jQuery, GSAP, any CDN |
| Hosting | Everything lives inside `htdocs/` (open_basedir); no `php_value`, no `Options`, no `Header` in `.htaccess` (InfinityFree rejects them) — only rewrite rules |
| Mail | `mail()` is disabled → messages are stored in the database and read in the dashboard |
| Bots | InfinityFree's JS challenge blocks non-browser clients → no cron, no webhooks, migrations run on first admin visit |
| URLs | Avoid the word "chat" in any path (InfinityFree filters it) → the bot lives at `/api/companion.php` |
| Secrets | Database password and API keys never enter git. CI writes `app/config.local.php` from GitHub secrets; API keys are encrypted (libsodium) in the database |
| Resilience | Public pages render from a cached snapshot; if MySQL is down the site still shows the last good content (or the built-in defaults) |

## 4. Architecture

- `index.php` — renders the active mood template from `storage/cache/site.php`
  (a PHP-array snapshot, so no database hit per visitor, and nothing leaks if `.htaccess` fails).
- `super-admin/` — the dashboard; `super-admin/api.php` — its JSON endpoints.
- `api/companion.php` (bot proxy for keyed providers) and `api/note.php` (visitor notes).
- `app/` — library, migrations, seed content, templates (denied to the web).
- `storage/` — cache, encryption key, clean photo masters, logs (denied to the web).
- `media/` — public photo sizes; scripts can never execute there.
- Dynamic `robots.txt`, `sitemap.xml`, `site.webmanifest` and `/.well-known/security.txt`.

## 5. Moods (templates) — same content, five personalities

Each mood re-tells the same story with a different layout, so "details are shown in a
different way" depending on how she feels. The admin picks the default mood; visitors may
switch moods with a floating picker (toggle).

1. **Blossom** *(default — sweet & playful)*: strawberry-milk pinks, Fraunces "soft" + Nunito,
   arch-framed hero with floating hearts and petals, bubbly fact stickers, candy social cards,
   a love-letter note form.
2. **Ethereal** *(dreamy & elegant)*: the original award-style edition with the Three.js
   glass jewel, champagne & burgundy, editorial serif.
3. **Diary** *(cozy & nostalgic)*: scrapbook paper, washi-taped polaroids, handwriting,
   sticky notes, postage-stamp socials, a postcard note.
4. **Noir** *(bold & mysterious)*: cinematic dark gold, film-reel gallery, credits-roll facts,
   spotlight cursor.
5. **Editorial** *(chic & confident)*: magazine cover with cover lines, Q&A interview,
   numbered spreads, pull quotes.

## 6. Theme engine (per mood, saved separately)

- **Colour**: palette presets plus six custom colours (background, surface, ink, muted,
  accent, accent 2).
- **Shape**: corner radius 0–40 px; photo frame = rectangle, soft, arch, circle, blob or heart.
- **Type**: font pairings (Cormorant + Jost, Fraunces + Nunito, Caveat + Quicksand,
  Bodoni Moda + Manrope) with a script accent; all fonts self-hosted.
- **Effects**: petals, sparkle cursor, twinkles, film grain, 3D jewel, motion level
  (full / calm / off), and `prefers-reduced-motion` is always respected.
- Live preview in the dashboard before saving.

## 7. Photos

- Upload any photo, at any size, from phone or laptop (JPEG, PNG, WebP; HEIC where the
  browser can read it). The browser pre-scales huge files; the server re-encodes with GD:
  fixes EXIF rotation, strips metadata (no GPS leaks), stores a clean master, creates
  480/960/1600 px JPEG + WebP sizes, a blurred placeholder and an accent colour.
- Per photo: title, caption, alt text, categories, focal point (click to set), visibility,
  featured, drag-to-reorder; pick which photo is the hero, about and story image.
- **Copy protection** (each switchable): no right-click / drag / long-press save, invisible
  shield over images, print hides photos, Ctrl/Cmd+S is blocked, hotlinking is refused,
  random file names, and an optional baked-in watermark. Be honest: screenshots cannot be
  blocked by any website.

## 8. Mochi — the companion bot

- An original round "mochi bunny" mascot that blinks, bounces and moves its mouth while it
  talks; floats in the corner of every mood.
- **Speaks and listens**: replies are read aloud with the Web Speech API (voice, pitch, rate
  configurable), and visitors can talk to it with the microphone where supported.
- **Free by default, no sign-up**: the browser calls Pollinations' keyless text endpoint.
- **Keys in the database**: optionally add any OpenAI-compatible provider key (Gemini, Groq,
  OpenRouter, Cerebras, Mistral, Pollinations, custom) — stored encrypted, used only
  server-side, never sent to visitors.
- **Offline heart**: if every provider fails, a built-in brain answers from the site content.
- Knows only the facts in section 2 plus what the admin adds; never pretends to be her,
  never invents personal details, politely declines flirting, rate-limited.

## 9. /super-admin

- First run: claim the site by proving ownership with the database password, then create
  the admin account. After that: username + password (Argon2id/bcrypt), optional
  authenticator-app 2FA, throttled logins, CSRF on every form, session idle timeout,
  "log out everywhere", audit log.
- Pages: Dashboard · Content · Photos · Social links · Design (mood, palette, shape, fonts,
  effects, live preview) · Mochi & API keys · Protection · SEO & crawlers (AI-crawler blocking,
  security.txt) · Notes inbox · Account · System (health checks, cache rebuild, JSON backup
  export/import).
- The dashboard itself is cute: blush + lavender, rounded, mobile-friendly.

## 10. Security & ops

- Prepared statements everywhere, output escaping, strict upload validation (finfo +
  getimagesize + GD re-encode), random names, no script execution in uploads.
- Headers sent from PHP: CSP, nosniff, Referrer-Policy, frame rules, Permissions-Policy
  (microphone only for the bot).
- Cloudflare: SPF `v=spf1 -all`, DMARC `p=reject` (the domain sends no mail), Bot Fight Mode,
  AI Labyrinth, security.txt.
- CI/CD (GitHub Actions): PHP lint, JS syntax, a full smoke test on SQLite, then FTPS deploy
  to InfinityFree with retries; server-owned folders (uploads, cache, keys) are never
  overwritten or deleted by deploys.

## 11. Quality bar

- Lighthouse-friendly: one shared stylesheet plus one per mood, lazy images with `srcset`,
  fonts preloaded, no layout shift.
- Accessible: keyboard everywhere, focus rings, ARIA for lightbox/bot, readable contrast.
- Every mood works on a 360 px phone and a 1440 px laptop.
- No fake content, no stock photos, no face-altering filters.
