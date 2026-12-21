# yunu

The personal site of **Yuneesha (Yunisha) Dhungana**, built in PHP and MySQL for InfinityFree. Everything on it can be edited from a private dashboard at **`/super-admin`**: the words, photos, colours, shapes, fonts and the mood. It also has a talking chatbot, called **Yunu** by default (you can rename it in the dashboard).

[![Deploy to InfinityFree](https://github.com/k-a-l/yunu/actions/workflows/deploy.yml/badge.svg)](https://github.com/k-a-l/yunu/actions/workflows/deploy.yml)

- **9 moods, each with its own layout.** The same words and photos, told 9 different ways, and visitors can switch between them:
  - **Blossom** (the default): a sticker book with a heart on the cover photo, a bubbly photo wall, flip cards and chat bubbles.
  - **Ethereal**: the original 3D edition with the glass jewel.
  - **Diary**: a notebook with taped polaroids, a corkboard of pinned photos, sticky notes and a letter in an envelope.
  - **Noir**: a film with opening titles, a film-strip gallery and rolling credits.
  - **Editorial**: a magazine issue with a cover, an interview, a portfolio spread and a contents bar that follows your reading.
  - **Natural**: a field journal where a vine grows as you scroll, with herbarium sheets and seed packets.
  - **Festive**: marigold garlands, lamps visitors light one by one, and an album in arches, for Tihar and Dashain.
  - **Golden Hour**: one evening, where the sky turns from afternoon to night as you scroll.
  - **Minimal**: one quiet column, with the gallery as an index that previews each photo.
- **Hearts.** Every photo has a heart, and there is one big heart for the whole page. Visitors can tap it or double-tap a photo (Instagram-style), and first-time visitors see a short tap-to-like hint. Each browser counts once, and the counts show on the site. On the dashboard's **Likes** page you can switch the photo hearts and the page heart on or off separately, hide the numbers, or set any count yourself.
- **Collaborations.** The companies she works with and their products, each in the company's own colour gradient, in every theme (with a "Collabs" link in the menu). Tapping a company or product opens its details, with Visit / Buy buttons to the company's referral link, the promo code to copy, and a link of its own to share. Add them by hand or paste a link and let the dashboard read the name, price, photos, logo and colours. Promoted companies and products can also **pop up** in three designs you switch on separately: full-screen **stories**, a **pop-up card** in the middle of the page, and a small **corner tile** while visitors browse ("Paid partnership with Glow Botanica"). Each one either moves on by itself with a Skip button or stays until it is closed with ×, and you choose when it starts, what it shows, how often visitors see it and between which dates. Each Visit / Buy is counted (no personal data kept), and companies can show between set dates for campaigns.
- **Contact in every menu.** "Contact" opens a panel with her social profiles, an email (if you add one under **Social links**), "Leave a note" and the chatbot. On phones it slides up from the bottom.
- **Default theme and schedule.** Pick the theme everyone sees, or let themes switch by themselves on dates (every year if you like), at times of day or on weekdays: Festive for Tihar, Golden Hour in the evenings, and so on.
- **Theme button.** Show or hide the visitors' palette button, and choose which themes it offers. On phones it opens as a scrollable sheet.
- **Photos for each theme.** Any theme can have its own main, about and story photos (upload them right there), which switch in by themselves whenever that theme shows.
- **Install as an app (PWA).** Visitors can add the site to the home screen on Android and iPhone or install it on a computer. It opens full-screen with its own icon and keeps working offline: pages and photos opened before still show, anything else gets a friendly offline page. The dashboard installs as its own app too (pink "Dashboard" icon). Needs https://.
- **Theme engine.** Palettes or your own six colours, corner roundness, photo frames (arch, circle, blob, heart and more), font pairings and effects, with a live preview.
- **Photos.** Upload any size from a phone or laptop. Each upload is shrunk on the device, then the server fixes the rotation and removes location data. It also makes 480, 960 and 1600 px JPEG and WebP copies, a blurred placeholder and an optional watermark.
- **Copy protection.** Right-click, drag, long-press and Ctrl+S are blocked. There's an invisible shield over each photo, photos are hidden when printing, and hotlinking from other sites is refused. These are all switchable. No website can block screenshots.
- **Yunu, the chatbot.** An original strawberry-mochi mascot that talks (Web Speech) and listens (microphone). Its name is set in the dashboard. It answers from the site's own facts:
  - free with no key, through Pollinations;
  - or with any OpenAI-compatible API key, which is stored **encrypted in the database** and used only by the server;
  - with a built-in offline brain if both fail.
- **Notes.** Visitors can leave a "little note", with their email if they'd like an answer. You read them in the dashboard inbox and reply by email right there.
- **A quick dashboard.** Saving never reloads the page: you stay where you were, a small message confirms it, and removals (schedule rules, notes) can be undone. Every page has a Back button, Ctrl/Cmd+S saves, and you're warned before leaving with unsaved changes. The menu is grouped (Your site, Look & feel, Visitors, Settings), and the theme picker shows a small drawing of each theme in its own colours.
- **Email sign-in.** You sign in with your email and password (plus optional two-factor). "Forgot your password?" emails a one-time link, and email addresses are confirmed by link. Mail goes out through an SMTP account you add in the dashboard, such as Gmail with an App Password, because InfinityFree blocks PHP's own mail.
- **Generated files.** `robots.txt` (AI crawlers blocked if you choose), `sitemap.xml`, `site.webmanifest` and `/.well-known/security.txt` are all built automatically.

The full brief is in [`docs/MASTER_PROMPT.md`](docs/MASTER_PROMPT.md).

## Folders

```
htdocs/                    → uploaded to the account's web folder (/htdocs/ or /<domain>/htdocs/)
  index.php                public site (renders the active mood from a cache)
  super-admin/             the dashboard (+ api.php for uploads and the live preview)
  api/                     companion.php (the chatbot with a key) · note.php (visitor notes) · like.php (hearts)
  go.php                   Visit / Buy buttons of Collaborations: counts the click, then opens the saved link
  app/                     PHP library, templates, seed content (blocked from the web)
  assets/                  shared CSS/JS, mood styles, fonts, icons
  media/seed/              the original photos in every size · media/uploads/ new uploads
  storage/                 cache, encryption key, clean photo masters, logs (blocked)
tools/                     smoke test, config writer, dev router, seed builder, ftp-sync.py (the FTPS upload)
database/yunudb.sql        the same tables + starting content, for a phpMyAdmin import (a fresh start)
database/upgrade-v5.sql    adds the newer tables to a database that already has content (keeps everything)
.github/workflows/deploy.yml   checks → FTPS upload of what changed, retried file by file (tools/ftp-sync.py)
```

## One-time setup

1. **Create the database.** In the InfinityFree control panel (account `if0_38007276`), go to **MySQL Databases** and create `yunudb`. Its full name becomes `if0_38007276_yunudb`. The same page shows the **MySQL hostname**, like `sql123.infinityfree.com`. The site creates its tables by itself on the first visit; to set them up yourself instead, import `database/yunudb.sql` with phpMyAdmin. A database that already has content needs nothing: new tables are added on the next visit (or import `database/upgrade-v5.sql`, which only adds what's missing).
2. **Add the secret and the hostname.** In GitHub, open **Settings → Secrets and variables → Actions**:
   - **Secrets** tab: `FTP_PASSWORD` = your InfinityFree account password. InfinityFree uses the same password for FTP and MySQL.
   - **Secrets** tab: `ADMIN_EMAIL` = the email that will own the dashboard. Only this address can create the dashboard account, so nobody else can claim it first.
   - **Variables** tab: `DB_HOST` = the MySQL hostname from step 1.
   ```bash
   gh secret set FTP_PASSWORD --repo k-a-l/yunu
   gh secret set ADMIN_EMAIL --repo k-a-l/yunu      # type the owner email when asked
   gh variable set DB_HOST --repo k-a-l/yunu --body "sql123.infinityfree.com"   # your hostname
   ```
3. **Deploy.** Push to `main`, or run **Actions → Deploy to InfinityFree → Run workflow**. The workflow checks everything, then signs in to FTP once to find the web folder: `/htdocs/` when the domain is the account's main domain, or `/<domain>/htdocs/` when it was added later. A wrong username or password stops the run at that point with a clear message. Then it writes `app/config.local.php` from the secret and variables on the fly (the file is never committed) and uploads over FTPS.
4. **Create your account.** Open `https://yunishadhungana.com.np/super-admin`. On the first visit, sign up with the `ADMIN_EMAIL` address and choose a password (10+ characters). From then on you sign in with that email and password.
5. **Set up email** so "Forgot your password?" works. In the dashboard, open **Email**:
   - For Gmail, first turn on 2-Step Verification for the Google account, then create an **App Password** at myaccount.google.com → Security → App passwords.
   - Press **Gmail**, type your Gmail address as the sign-in, paste the 16-letter App Password, and save. The server is `smtp.gmail.com`, port `587`, STARTTLS (InfinityFree only allows port 587).
   - Press **Send test email**. Keep "Send as" empty or your Gmail address; Gmail only sends as you, and the domain's SPF record says the domain itself sends no mail.
6. In **Account & 2FA**, press **Send me a confirmation link** to confirm your email, and turn on two-factor sign-in.

Optional settings (repository variables or secrets):

| Name | Default | Use |
| --- | --- | --- |
| `FTP_USERNAME` | `if0_38007276` | the InfinityFree account (also the MySQL user) |
| `FTP_SERVER_DIR` | found at sign-in | only to force a different folder on the server |
| `FTP_PROTOCOL` | `ftps` | set `ftp` if TLS gives trouble |
| `DB_NAME` / `DB_USER` | `<FTP_USERNAME>_yunudb` / FTP user | if yours differ |
| `DB_PASSWORD` (secret) | = `FTP_PASSWORD` | only if MySQL uses another password |
| `APP_KEY` (secret) | generated on the server | 32+ random characters used to encrypt API keys and the email password |
| `ADMIN_EMAIL` (secret or variable) | none | owner email; comma-separate several |
| `SITE_URL` | `https://yunishadhungana.com.np` | canonical address |

Until the database is connected, the public site still works with the built-in content, and the dashboard explains what's missing. Deploys never touch server-owned folders (uploads, cache, keys, logs).

## Themes and the schedule

Open **Themes & look**:

- **Default theme.** The theme visitors see when no schedule rule applies. "Showing right now" tells you which theme is live at this moment.
- **Theme button.** "Show the theme button" turns the visitors' palette button on or off. Under "Themes in the button", untick any theme you don't want visitors to pick; it also stops working in `?mood=` links, but you can still make it the default or schedule it.
- **Photos for each theme.** Pick a theme under "Customise a theme" and scroll to "Photos for …". Each spot (main photo, about photo, small about photo, story photo) can use any of your photos, or "Same as other themes". "Upload a photo" adds a new one straight into that spot; photos uploaded there are "picture spots only", so they stay out of the gallery (change that on the Photos page under "Where it shows"). Each theme crops a photo to its own frame around the focus point you set on the Photos page. Press **Save & publish** to make the picks live.
- **Customise a theme.** Each theme keeps its own palette, corner roundness, photo frame, fonts and effects. "Reset this theme" brings back its original look.
- **Theme schedule.** Press **Add a rule**, pick a quick start (Evenings, Sat & Sun, A few days, Every year) or fill it in yourself: a theme, optional dates (tick **Every year** for things like Tihar or a birthday), an optional time window (it can run past midnight, like 19:00 → 06:00) and optional weekdays. Each rule then shows as a card: the switch turns it on or off, the arrows reorder it (the first match from the top wins), **Edit** changes it, and the bin removes it at once, with **Undo** in the message that follows. **Remove all** clears the schedule (also undoable). Times follow Asia/Kathmandu.

A visitor who picks a theme with the palette button still sees their choice on that visit.

## Hearts (likes)

- Visitors tap ♥ on a photo, or double-tap the photo. One more tap takes the like back, but a double-tap only ever likes. The big heart in the menu or footer likes the whole page. The viewer that opens a photo has its own heart too.
- On a first visit, a short hint shows how to like ("Tap ♥ to like — or double-tap the photo") once the photos come into view. It shows once per browser and goes away at the first tap.
- **Dashboard → Likes:** switch the hearts on photos and the heart for the whole page on or off separately (with both off, no hearts show at all), show or hide the numbers, and switch the first-visit hint. Under **Counts**, every photo and the whole page has the number visitors see. Change any number and press **Save counts**, and new hearts add to it. **Real taps** shows how many hearts visitors actually gave.
- **How likes are counted:** each browser gets a random id in a cookie, stored only as a keyed hash, so the same browser can't like twice. There are no accounts and no tracking, and there are limits per visitor and per day against floods. Public pages read the counts from a small cache file, never the database, and the cache is refreshed after every like.

## Collaborations

- **Dashboard → Collaborations → Add a company.** Paste the company's website and press **Read the page**: its name, description, logo, a cover image and its colour are filled in for you (check them, then save). Or type everything yourself. Then set:
  - **Colours:** two colours, the direction and the text colour (automatic picks white or dark text, whichever reads better), or one of the quick picks. The preview shows the card as visitors will see it.
  - **Referral link:** the link the company gave you. Visit buttons open it; empty means their website.
  - **Label:** Collaboration, Paid partnership, Brand ambassador, Affiliate link, Gifted, or no label. Promo code and what it gives.
  - **Show from / until:** for campaigns, the company appears and disappears by itself.
  - **Promote it ★:** the company joins the pop-ups as a partnership card ("Brand ambassador for …"). Products have their own ★ too.
- **Add a product** under a company: paste the product page to fill in the name, price, description and up to 4 photos, or type them. Price, sale price (shown with the old price crossed out) and currency; the buy link (your referral link; empty means the company's); **More details** for anything else (size, colour, material, delivery…); up to 12 photos (★ makes one the main photo; PNGs with a transparent background float on the colours); its own colours if it should look different from the company.
- **On the site:** the section shows in every theme (in the theme's own style) with a "Collabs" link in the menu. Each company card opens the details: about, products, Visit, the promo code with a Copy button, and Share. Every company and product has a link of its own (`…/#collab/company/product`) to send to people.
- **Where on the page** (the section box): **First — before the home screen** (visitors see your collaborations and products straight away, with the home screen second), **Right after the home screen**, **After the photos**, or **Near the end** (each theme's own spot, the default). The menu link moves with it, and the themes that number their pages (Editorial, Minimal, Noir, Ethereal's menu) number them in the new order.
- **Products under the companies:** a row of product cards (photo, company, name, price, *View*) under the company cards — **only promoted ★ products** (the default, headed "Featured picks"), **all products** (headed "Products"), or **none**. You can write your own heading. With products from several companies there's a filter (All / each company); arrows scroll the row on a computer, a swipe on a phone; tapping a card opens that product.
- **Pop-ups (flash):** in the **Pop-ups** box, switch on one design or several:
  - **Stories:** full screen, one card after another, like Instagram stories. Visitors can pause, skip, go back (tap left/right or use the arrow keys), open the details, buy, or close them.
  - **Pop-up card:** one card in the middle of the page (a sheet from the bottom on phones) with Buy / Visit, Details, the promo code with Copy, and arrows and dots to look through the items.
  - **Corner tile:** a small card in the bottom-left or bottom-right corner (on the right it sits above the theme and chat buttons) that names the partnership, with a link and ›. It never covers the page and stays until it is closed.
  - For each design: **How it moves** — *moves on by itself, with Skip* (choose the seconds; it waits while the mouse is on it) or *stays until closed* (no timer, the visitor moves on and closes it with ×); **Starts after** (seconds after the page opens: 1 by default, 0 = right away — Ethereal's opening titles play first); **Shows** — companies and products, only companies (partnership cards) or only products; and **How often** — every page, once per visit, once a day or once a week (the tile counts from when it is closed).
  - A switched-on pop-up always has something to show: the promoted ★ companies and products, or — while nothing is promoted — all of them, in the order of the section (up to **At most**).
  - The stories and the card never open together on the same page (the stories come first), and the tile waits while either is open. First and last day and the most items apply to all three. Each design has a **Preview** button that shows it on the site right away, even while it is switched off.
- **Clicks:** each Visit / Buy goes through `/go.php`, which adds one click (once per visitor and hour, never for bots) and opens the saved link. Only links saved in the dashboard can be opened through it. The numbers show in the dashboard; **Start from zero** resets them. The section can be hidden while the pop-ups keep working.
- A note under the section ("Some links are referral links from the brands.") can be changed or left empty. The System backup lists the collaborations for your records (their images are not in it).

## Notes and email replies

- Visitors can add their email to a note. It's optional ("only if you'd like a reply"), and a mistyped address is pointed out before sending.
- **Dashboard → Notes inbox:** notes with an email get **Reply by email**. Write your answer (the subject starts as "Re: your note to Yuneesha"), keep or untick "Include their note below my reply", and press **Send reply** (or Ctrl/Cmd+S). It goes out through the account on the **Email** page, and their answer comes back to your sign-in email. Each reply stays listed under the note, which is marked "replied".
- If sending fails, or Email isn't set up yet, your text is kept, so nothing is lost. Pressing Send twice sends one email.
- Deleting a note can be undone from the message that follows. Older notes that had an email typed into "How to reach you" can be answered too.
- Visitors' emails are only used for these replies and are not part of the System backup.

## Install as an app (PWA)

The site is a Progressive Web App: `site.webmanifest` (name, colours of the default theme, normal and maskable icons, screenshots, shortcuts), a service worker at `/sw.js` and an offline page at `/offline`. Browsers only allow installing and offline mode over **https://**, so it switches on by itself once the site opens over https.

- **Dashboard → App & offline:** turn it on or off, show or hide the "Install app" button, and set the app name and the name under the icon (up to 12 letters). Turning it off makes `/sw.js` remove itself and its caches from visitors' devices.
- **Android** (Chrome, Samsung Internet, Edge) and **computers** (Chrome, Edge): the "Install app" button appears after a few seconds, or use the browser's install menu or address-bar icon.
- **iPhone and iPad** (Safari): the button shows the steps: Share → **Add to Home Screen**. **Safari on a Mac:** File → **Add to Dock**.
- **Offline behaviour:** pages are network-first (visitors always get your latest changes when online) and fall back to the last saved copy, then to the offline page. The saved copy is also shown when the server has a bad moment (a 5xx such as InfinityFree's "resource limit" page). Styles, scripts, fonts and icons are cache-first (their URLs change with every deploy); photos are cache-first and the cache keeps the most recent ones. The API (notes, chatbot) and previews are never cached. The offline page reloads by itself once the site answers again.
- Only real pages are saved (they carry an `X-YD-Page` header), so a host's browser-check page or an error never ends up in the offline copy. `/sw.js` is built by PHP and sent with `Cache-Control: no-store`, so neither the host nor Cloudflare keeps an old copy.
- **The dashboard as an app:** `/super-admin/manifest.php` makes the dashboard its own installable app (id and scope `/super-admin/`, pink icons, shortcuts to Photos, Themes & look and the Notes inbox), separate from the public site's app. Install it from the "Install app" button in the dashboard's top bar or on **App & offline**; on iPhone/iPad and Safari on a Mac the button shows the steps. On iPhone, iPad and Safari on a Mac the app keeps its own sign-in, so sign in once inside it (same 12-hour / 2-hours-idle sessions).
- **Dashboard and privacy:** dashboard pages are always loaded from the network and never stored, and photos opened in the dashboard or in a preview are not kept on the device. Without a connection the dashboard shows the offline page with its own words ("The dashboard needs the internet") and comes back by itself. Only its stylesheet and script are cached. Form posts and the API always go straight to the server.
- **Check it:** in Chrome DevTools → Application → Manifest (no errors) and Service workers (activated), then tick "Offline" and reload. Do the same on `/super-admin/` for the dashboard app.

## Locked out?

- **Forgot the password:** press **Forgot your password?** on the sign-in page. The link arrives at your email, works once and expires after 30 minutes. Using it signs out every other device.
- **Email not set up, or the address is gone:** open phpMyAdmin from the InfinityFree control panel, choose the `if0_38007276_yunudb` database, open the `yd_admins` table and delete its row. Then open `/super-admin` and sign up again with the `ADMIN_EMAIL` address. Words, photos, themes, keys and notes are all kept; only the sign-in is replaced, and two-factor will need setting up again.

## Yunu's brain

- **Free (default).** The visitor's browser asks Pollinations' keyless endpoint directly. No account is needed.
- **Your key.** In the dashboard, open **Yunu & API keys** (the menu uses the chatbot's current name), add a key and press **Test**, then choose **Your API key**. Supported: Google Gemini (AI Studio), Groq, OpenRouter (`:free` models), Cerebras, Mistral, Pollinations, LLM7, OpenAI or any OpenAI-compatible URL. Keys are encrypted with libsodium before they are stored.
- **Offline.** Friendly answers from the site's own words, used when no AI is available.

Yunu only knows what is on the site plus the "extra things" you type in. It never pretends to be Yuneesha and politely declines personal or flirty questions. Its name, look, personality, first message and quick questions are all set on the same page; write `{name}` in the first message where the name should go.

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
Open http://localhost:8080, and http://localhost:8080/super-admin (on this local SQLite preview any email can create the account, and emails are written to `htdocs/storage/logs/mail.log` when `mail.driver` is `log`).

## Checks

```bash
php tools/smoke-test.php                        # renders every mood, checks private paths, sign-in, password reset, the theme schedule, note replies, hearts, the contact panel and collaborations
npx --yes html-validate@9 smoke-output/*.html   # validates the rendered HTML
```
CI runs both, plus PHP and JavaScript syntax checks, before every deploy.

To regenerate the shipped seed photos from `tools/seed-photos/`, run `php tools/build-seed.php`.
