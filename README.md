# yunu

The personal site of **Yuneesha (Yunisha) Dhungana**, built in PHP and MySQL for InfinityFree. Everything on it can be edited from a private dashboard at **`/super-admin`**: the words, photos, colours, shapes, fonts and the mood. It also has a talking companion bot called Mochi.

[![Deploy to InfinityFree](https://github.com/k-a-l/yunu/actions/workflows/deploy.yml/badge.svg)](https://github.com/k-a-l/yunu/actions/workflows/deploy.yml)

- **5 moods.** Blossom (cute, the default), Ethereal (the original 3D edition), Diary, Noir and Editorial. Each shows the same content in its own layout, and visitors can switch between them.
- **Theme engine.** Palettes or your own six colours, corner roundness, photo frames (arch, circle, blob, heart and more), font pairings and effects, with a live preview.
- **Photos.** Upload any size from a phone or laptop. Each upload is shrunk on the device, then the server fixes the rotation and removes location data. It also makes 480, 960 and 1600 px JPEG and WebP copies, a blurred placeholder and an optional watermark.
- **Copy protection.** Right-click, drag, long-press and Ctrl+S are blocked. There's an invisible shield over each photo, photos are hidden when printing, and hotlinking from other sites is refused. These are all switchable. No website can block screenshots.
- **Mochi.** An original strawberry-mochi mascot that talks (Web Speech) and listens (microphone). It answers from the site's own facts:
  - free with no key, through Pollinations;
  - or with any OpenAI-compatible API key, which is stored **encrypted in the database** and used only by the server;
  - with a built-in offline brain if both fail.
- **Notes.** Visitors can leave a "little note" (InfinityFree has no email), which you read in the dashboard inbox.
- **Generated files.** `robots.txt` (AI crawlers blocked if you choose), `sitemap.xml`, `site.webmanifest` and `/.well-known/security.txt` are all built automatically.

The full brief is in [`docs/MASTER_PROMPT.md`](docs/MASTER_PROMPT.md).

## Folders

```
htdocs/                    → uploaded to the account's web folder (/htdocs/ or /<domain>/htdocs/)
  index.php                public site (renders the active mood from a cache)
  super-admin/             the dashboard (+ api.php for uploads and the live preview)
  api/                     companion.php (Mochi with a key) · note.php (visitor notes)
  app/                     PHP library, templates, seed content (blocked from the web)
  assets/                  shared CSS/JS, mood styles, fonts, icons
  media/seed/              the original photos in every size · media/uploads/ new uploads
  storage/                 cache, encryption key, clean photo masters, logs (blocked)
tools/                     smoke test, config writer, dev router, seed builder
database/yunudb.sql        the same tables + starting content, for a phpMyAdmin import
.github/workflows/deploy.yml   checks → FTPS deploy with retries
```

## One-time setup

1. **Create the database.** In the InfinityFree control panel (account `if0_38007276`), go to **MySQL Databases** and create `yunudb`. Its full name becomes `if0_38007276_yunudb`. The same page shows the **MySQL hostname**, like `sql123.infinityfree.com`. The site creates its tables by itself on the first visit; to set them up yourself instead, import `database/yunudb.sql` with phpMyAdmin.
2. **Add the secret and the hostname.** In GitHub, open **Settings → Secrets and variables → Actions**:
   - **Secrets** tab: `FTP_PASSWORD` = your InfinityFree account password. InfinityFree uses the same password for FTP and MySQL.
   - **Variables** tab: `DB_HOST` = the MySQL hostname from step 1.
   ```bash
   gh secret set FTP_PASSWORD --repo k-a-l/yunu
   gh variable set DB_HOST --repo k-a-l/yunu --body "sql123.infinityfree.com"   # your hostname
   ```
3. **Deploy.** Push to `main`, or run **Actions → Deploy to InfinityFree → Run workflow**. The workflow checks everything, then signs in to FTP once to find the web folder: `/htdocs/` when the domain is the account's main domain, or `/<domain>/htdocs/` when it was added later. A wrong username or password stops the run at that point with a clear message. Then it writes `app/config.local.php` from the secret and variables on the fly (the file is never committed) and uploads over FTPS.
4. **Claim the dashboard.** Open `https://yunishadhungana.com.np/super-admin`. On the first visit it asks for the **database password** to prove you own the site, then lets you choose your username and password.
5. In the dashboard, open **Account & 2FA** and turn on two-factor sign-in.

Optional settings (repository variables or secrets):

| Name | Default | Use |
| --- | --- | --- |
| `FTP_USERNAME` | `if0_38007276` | the InfinityFree account (also the MySQL user) |
| `FTP_SERVER_DIR` | found at sign-in | only to force a different folder on the server |
| `FTP_PROTOCOL` | `ftps` | set `ftp` if TLS gives trouble |
| `DB_NAME` / `DB_USER` | `<FTP_USERNAME>_yunudb` / FTP user | if yours differ |
| `DB_PASSWORD` (secret) | = `FTP_PASSWORD` | only if MySQL uses another password |
| `APP_KEY` (secret) | generated on the server | 32+ random characters used to encrypt API keys |
| `SITE_URL` | `https://yunishadhungana.com.np` | canonical address |

Until the database is connected, the public site still works with the built-in content, and the dashboard explains what's missing. Deploys never touch server-owned folders (uploads, cache, keys, logs).

## Mochi's brain

- **Free (default).** The visitor's browser asks Pollinations' keyless endpoint directly. No account is needed.
- **Your key.** In the dashboard, open **Mochi & API keys**, add a key and press **Test**, then choose **Your API key**. Supported: Google Gemini (AI Studio), Groq, OpenRouter (`:free` models), Cerebras, Mistral, Pollinations, LLM7, OpenAI or any OpenAI-compatible URL. Keys are encrypted with libsodium before they are stored.
- **Offline.** Friendly answers from the site's own words, used when no AI is available.

Mochi only knows what is on the site plus the "extra things" you type in. It never pretends to be Yuneesha and politely declines personal or flirty questions.

## Cloudflare (when the domain is connected)

These five items in Cloudflare's security insights have to be set in the Cloudflare dashboard for the domain:

1. **SPF.** DNS → Add record → `TXT`, name `@`, content `v=spf1 -all` (the domain sends no email).
2. **DMARC.** DNS → `TXT`, name `_dmarc`, content `v=DMARC1; p=reject; sp=reject; adkim=s; aspf=s;`
3. **Bot Fight Mode.** Security → Bots → turn **Bot Fight Mode** on.
4. **AI Labyrinth.** Security → Bots → turn **AI Labyrinth** on (optionally also "Block AI bots").
5. **security.txt.** The site already serves `/.well-known/security.txt`, and you set the contact under **SEO & crawlers**. To clear the Cloudflare insight too, open Security → Settings → **Security.txt** and enter the same contact.

Then enable SSL (Cloudflare "Full", or InfinityFree's free certificate) and uncomment the HTTPS rule at the top of `htdocs/.htaccess`.

## Local preview

```bash
cp htdocs/app/config.local.example.php htdocs/app/config.local.php   # uses SQLite, no MySQL needed
php -S localhost:8080 -t htdocs tools/dev-router.php
```
Open http://localhost:8080, and http://localhost:8080/super-admin (no owner check on localhost).

## Checks

```bash
php tools/smoke-test.php                        # renders every mood, checks private paths, signs in to the dashboard
npx --yes html-validate@9 smoke-output/*.html   # validates the rendered HTML
```
CI runs both, plus PHP and JavaScript syntax checks, before every deploy.

To regenerate the shipped seed photos from `tools/seed-photos/`, run `php tools/build-seed.php`.
