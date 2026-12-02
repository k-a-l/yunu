# yunu

Source for **[yunishadhungana.com.np](https://yunishadhungana.com.np)** — portfolio of Yuneesha (Yunisha) Dhungana.

[![Deploy to InfinityFree](https://github.com/k-a-l/yunu/actions/workflows/deploy.yml/badge.svg)](https://github.com/k-a-l/yunu/actions/workflows/deploy.yml)

- `htdocs/` — the website (HTML, CSS, vanilla JS, Three.js). See [`htdocs/README.md`](htdocs/README.md) for editing content and running locally.
- `.github/workflows/deploy.yml` — CI/CD: every push to `main` that touches `htdocs/` is validated and uploaded to InfinityFree over FTPS (`/yunishadhungana.com.np/htdocs/`), retrying up to three times if InfinityFree's FTP server times out. You can also run it manually from the **Actions** tab.
- `tools/check-site.mjs` — the validation step: missing files, broken references, `config.js` sanity.

## One-time setup

Repo → **Settings → Secrets and variables → Actions → New repository secret**

| Name | Value |
| --- | --- |
| `FTP_PASSWORD` | FTP password from InfinityFree → Accounts → (account) → FTP Details |

Until it exists the upload is skipped (validation still runs).

Optional repository **variables** (same page, *Variables* tab):

| Name | Default | Change it when |
| --- | --- | --- |
| `FTP_USERNAME` | `if0_36586694` | the site lives in a different InfinityFree account |
| `FTP_SERVER_DIR` | `/yunishadhungana.com.np/htdocs/` | the account shows a different folder for the domain |
| `FTP_SERVER` | `ftpupload.net` | your network blocks it (alternative: `ftp.epizy.com`) |
| `FTP_PROTOCOL` | `ftps` | TLS keeps failing → `ftp` (unencrypted) |
| `FTP_SECURITY` | `strict` | `FTP_SERVER` is `ftp.epizy.com` or an IP → `loose` |
| `SITE_URL` | `https://yunishadhungana.com.np` | the site moves |

## Local preview

```bash
cd htdocs && python3 -m http.server 8080
```
