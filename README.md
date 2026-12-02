# yunu

**Yuneesha Dhungana — Personal Portfolio · “ETHEREAL”**
*Elegance in every frame. A story in every moment.*

A private digital exhibition for Yuneesha (Yunisha) Dhungana — content creator. Hand-built with plain HTML, CSS and vanilla JavaScript, with a single Three.js scene. No frameworks, no build step.

[![CI/CD](https://github.com/k-a-l/yunu/actions/workflows/deploy.yml/badge.svg)](https://github.com/k-a-l/yunu/actions/workflows/deploy.yml)

![Share preview](assets/images/og-image.jpg)

---

## What's inside

| Section | Highlights |
| --- | --- |
| **Cinematic intro** | YD monogram draws itself, the name rises letter by letter, a glass pearl floats behind it. Real load progress, **Skip intro** button (or Esc), never longer than ~4.6 s, near-instant with reduced motion. |
| **Hero** | Magazine-cover layout, arched portrait with a hairline double frame, rotating “Elegance in every frame” seal, 3D pearl peeking from behind the photograph. |
| **Ribbon** | Editorial phrases in a scroll-reactive marquee. |
| **About** | “Beyond the frame.” Arched portrait + monochrome inset, fact file (name, also written as Yunisha, craft, experience, spirit). |
| **The Craft** | Career section: content creator, social media management for organizations, self-driven. Hover rows to reveal a floating arched photograph. |
| **Gallery** | “Moments of her.” Balanced editorial masonry, captions, filters (Portraits · Moments · Memories · Favorites), View Transitions, blur-up placeholders, full-screen lightbox with keyboard, swipe, thumbnails and focus trap. |
| **Visual story** | Sticky scroll: an arched window opens into a full-bleed photograph — “Not every beautiful thing needs an explanation.” |
| **Social** | Facebook, Instagram, TikTok cards with real QR codes, copy-link, PNG download, plus a combined “Scan to connect” sheet (downloadable) and Web Share. |
| **Footer** | The 3D scene returns in night mode: “Thank you for being here.” |

Also: floating navigation with active-section indicator, hide-on-scroll, mobile full-screen menu, custom cursor (desktop only), back-to-top progress ring, film grain, toast messages, `prefers-reduced-motion` support, CSS fallback when WebGL is unavailable.

## Project structure

```
.github/workflows/      CI/CD — checks + FTPS deploy to InfinityFree (deploy.yml)
tools/check-site.mjs    pre-deploy checks: missing files, broken links, config sanity
.htaccess               Apache: caching, compression, security headers, private files
.htmlvalidate.json      HTML validator rules used by CI
index.html              page markup, SEO + Open Graph + JSON-LD
site.webmanifest        app name, icons, theme colour
robots.txt, sitemap.xml
css/style.css           design system + every section
js/config.js            ← edit photos, captions, social links, copy here
js/main.js              intro, nav, cursor, reveals, parallax, story, stage loop
js/three-scene.js       the Three.js “ETHEREAL” scene
js/gallery.js           masonry, filters, lightbox
js/social.js            social cards, QR rendering, downloads, clipboard
js/qrcode.js            dependency-free QR Code encoder (ISO/IEC 18004)
js/vendor/              three.js r187 (MIT), vendored so the site works offline
assets/images/          photographs + og-image.jpg (1200×630 share card)
assets/icons/           YD monogram, wordmark, favicons, app icons
assets/fonts/           Cormorant Garamond + Jost (self-hosted, SIL OFL)
```

## Run it locally

ES modules need a web server (opening the file directly won't work):

```bash
cd yunishadhungana.com.np
python3 -m http.server 8000      # then open http://localhost:8000
# or: npx serve .
```

## Customise

Everything editable lives in **`js/config.js`**:

- **Photos** — replace a file in `assets/images/` keeping its name, or change `src` (and `width`/`height`).
  `position` is the focal point used when a photo is cropped (CSS `object-position`).
- **Hero photo** — `images.hero`. If you change its filename also update the `<img>` and the
  `<link rel="preload">` in `index.html` so it still loads first.
- **Gallery** — add an object to `gallery` for each new photograph: `src`, `width`, `height`,
  `ratio` (width ÷ height of the frame), `position`, `title`, `meta`, `tags`, `alt`.
  Filters only show categories that actually contain photographs.
  (Optional: `lqip` is a tiny base64 blur placeholder; leave it out and a champagne tone is used.)
- **Social links** — `social[]`. QR codes, cards, menu and footer links all regenerate from this list.
- **Copy** — headline strings in `content`. The same copy is in `index.html` for search engines;
  update both if you rewrite a line.

Colours and type are CSS variables at the top of `css/style.css` (`--ivory`, `--burgundy`, `--serif`, …).

Missing photos degrade gracefully to an elegant “Photograph coming soon” placeholder.

## QR codes

Generated in the browser by `js/qrcode.js` — a from-scratch encoder (numeric / alphanumeric / byte
modes, versions 1–40, error-correction L/M/Q/H, Reed–Solomon, all 8 masks with standard penalty scoring).
The social codes use level **H** (30 % recovery) with a 4-module quiet zone, so the YD monogram in the
centre is safe.

Verified before shipping:

- encoder output is **bit-identical to python-qrcode** for 174 test symbols (every version 1–40 at every level);
- every code rendered on the page, every downloaded PNG and the combined sheet were decoded with ZXing and
  return exactly:
  - `https://www.facebook.com/yunisha.dhungana.7`
  - `https://www.instagram.com/___yunisha.d`
  - `https://www.tiktok.com/@__yunisha.d`

## The 3D scene

`js/three-scene.js` builds a glass pearl, a glass halo and two hairline gold orbits, floating droplets and
drifting motes over a softly breathing ivory backdrop, lit by a procedural brand-tinted studio environment.

- Desktop: physically based glass (transmission, iridescence, dispersion).
- Phones / slower GPUs: a lighter pearl finish, fewer particles, capped pixel ratio — and the scene
  measures its own frame time and steps down automatically if needed.
- It renders only while the hero or footer is on screen (and pauses for the lightbox, menu and hidden tabs),
  shares one `requestAnimationFrame` loop with the rest of the page, and disposes its GPU resources on exit.
- No WebGL? A CSS-only pearl and orbit take its place.

## Deploy — CI/CD to InfinityFree

Every push to `main` runs [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml):

1. **Check site** — JavaScript syntax, HTML validation, a scan for missing files and broken
   references, and a sanity check of `js/config.js`. Pull requests run this too.
2. **Deploy to InfinityFree** — uploads only what changed, over **FTPS** (FTP with TLS), into
   `htdocs/`. Repo-only files (README, workflow, tools, validator config) are never uploaded.

### One-time setup

1. **InfinityFree** → Accounts → your account → **Manage** → *FTP Details*: note the FTP username
   (`if0_…`) and the password.
2. **GitHub** → `k-a-l/yunu` → Settings → Secrets and variables → Actions → *New repository secret*:
   - `FTP_USERNAME` — the `if0_…` username
   - `FTP_PASSWORD` — the FTP / hosting-account password

   Or from a terminal (each command asks for the value):

   ```bash
   gh secret set FTP_USERNAME --repo k-a-l/yunu
   gh secret set FTP_PASSWORD --repo k-a-l/yunu
   ```
3. Push to `main`, or open **Actions → CI/CD → Run workflow**.

Until both secrets exist the deploy job is skipped with a warning; the checks still run and pushes
stay green.

Optional repository **variables** (same page, *Variables* tab) — the defaults suit InfinityFree:

| Variable | Default | Change it when |
| --- | --- | --- |
| `FTP_SERVER` | `ftpupload.net` | your network blocks it — InfinityFree's alternative is `ftp.epizy.com` (then set `FTP_SECURITY` to `loose`) |
| `FTP_SERVER_DIR` | `/htdocs/` | the domain is an addon domain → `/yunishadhungana.com.np/htdocs/` |
| `FTP_PROTOCOL` | `ftps` | TLS keeps failing → `ftp` (credentials then travel unencrypted) |
| `FTP_SECURITY` | `strict` | the hostname isn't covered by the server's certificate → `loose` |
| `SITE_URL` | `https://yunishadhungana.com.np/` | the site lives at another address |

### Good to know

- The deploy keeps a `.ftp-deploy-sync-state.json` file in `htdocs` to know what changed;
  `.htaccess` blocks public access to it. Delete that file on the server to force a full re-upload.
- InfinityFree's placeholder `index2.html` in `htdocs` can be deleted.
- `.htaccess` adds caching, gzip and security headers and contains a commented-out HTTPS
  redirect — enable it once SSL is active for the domain.
- If the site ever shows InfinityFree's 500 error page, rename `.htaccess` to `.htaccess.bak`
  in the File Manager.
- Domain: add `yunishadhungana.com.np` to the hosting account and point the domain's nameservers
  to the ones InfinityFree shows. Then update `SITE_URL` only if the address differs.

## Quality

Lighthouse (desktop, local): **Performance 98 · Accessibility 100 · Best Practices 100 · SEO 100**.
Semantic landmarks, skip link, visible focus styles, keyboard-operable lightbox and menu with focus traps,
descriptive alt text, live regions for status messages, reduced-motion support, no layout shift.

## Credits

- Photography © Yuneesha Dhungana. All rights reserved.
- YD monogram & wordmark: drawn for this site (outlined from Cormorant Garamond).
- [three.js](https://threejs.org) — MIT licence (`js/vendor/three.LICENSE.txt`).
- Cormorant Garamond & Jost — SIL Open Font License 1.1 (`assets/fonts/`).
- Platform glyphs from Simple Icons (CC0); the logos are trademarks of their respective owners.

© 2026 Yuneesha Dhungana.
