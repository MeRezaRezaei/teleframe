# Subagent report `ses_f665336acffei5XLQlHfCQ4HO5`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Scout B: typa_root & public (@general subagent)
- started: 2026-09-13T07:30:32Z
- messages: 38
- tokens in/out/reasoning: 282772/20550/0

---

All reads complete. Here is the final classification report.

---

## 1. TYPA_ROOT
**Role:** A self-contained vanilla PHP 8 app (no Composer) — the live backend for the "Typa Keyboard" Android app (device registry, store purchase verification, entitlements, payment, events/crashes), served from `typa_root/public` on the live server. **Its own admin panel lives inside it** — the `panel_1d3b1f5636e60b2eb5630a76` directory is *not* a Laravel resource; it is a Typa admin panel served at `/api/v1/panel_1d3b1f5636e60b2eb5630a76/*`. Nothing here is Laravel.

**Inventory (path -> role):**
- `typa_root/config.php` — app config + live secrets (DB creds, admin bootstrap, Bazaar RSA pubkey, HS256 keys, EC key path)
- `typa_root/lib/*` — db, entitlements, helpers, jwt, sign (ECDSA), zibal, stores/{bazaar,myket,play,verify} (real purchase-verification code)
- `typa_root/public/api/v1/*` — REST API: config, catalog, verify, redeem, themes, rates, stats, crash, pay/{create,callback,status}, bazaar/{login,discount}
- `typa_root/public/panel_1d3b1f5636e60b2eb5630a76/*` — admin panel (CRUD on themes/devices/purchases/crashes, theme builder, asset upload)
- `typa_root/schema.sql`, `migrations/*.sql` — schema
- `typa_root/tools/generate_keys.php` — utility

## 2. PUBLIC_CODE_CLASSIFICATION
`public/` is the Laravel web root. `index.php` is the standard framework front controller → **NOT Typa code**. `public/package.json` + `package-lock.json` = video.js asset helper → not app code.

| File | Verdict | Reason |
|---|---|---|
| `index.php`, `.htaccess`, `web.config` | Framework | Standard Laravel front controller/Apache/IIS config |
| `.htaccess` root | Framework | Standard Laravel |
| `push-sw.js` | **INCLUDE** | App-specific web-push service worker (registers `/push/active`) |
| `placeholder.php` | **INCLUDE** | App helper (generates SVG placeholder) |
| `js/push2026.js`, `js/sell2026.js`, `js/buy.js`, `js/sell.js`, `js/buyen.js`, `js/sellen.js`, `js/login2.js`, `js/login_hamster.js`, `js/formlogin.js`, `js/uc1.js`, `js/uc2.js`, `js/sortaccounts.js`, `js/jsnewsite.js`, `js/photoupload2026.js`, `js/privacy-policy.js`, `js/warning.js`, `js/courses_rtl.js`, `css/index.js`, `css/barlood.js`, `css/barlooden.js`, `css/ajaxtable.js`, `css/pnale2.js`, `css/videoupload2026.js` | **INCLUDE** | Site-specific frontend JS (CSRF, resumable uploader, login, wizards) |
| `js/pushe-sw.js` | EXCLUDE | `importScripts` of static.pushe.co (vendored) |
| `js/courses_plugin.js` | EXCLUDE | Actually vendored jQuery 3.4.1 (misnamed) |
| `js/wallet.js` (22B), `js/headernew.js` (0B) | EXCLUDE (empty stubs) | No code |
| `js/jquery*.js`, `js/particles.min.js`, `js/video.min.js`, `js/allfontawv6.min.js`, `js/duotone*.min.js`, `css/jquery.form.min.js`, `css/duotone.min.js` (2.6MB) | EXCLUDE | Vendored libs |

## 3. PUBLIC_ASSETS
- **INCLUDE (site code):** all `css/*.css` app styles (buy*, sell*, sell2026, index, userpanel2026, wallet, login*, pubgsell*, cssnewsite, privacy-policy, custom, rules, etc.), `cssen/indexen.css`, `fonts/amazon-ember/fontcomposer.css`
- **EXCLUDE (vendored/third-party):** `botstrap/jquery.js` (jQuery 3.6), `slick/` (carousel), `phpqrcode/` (QR lib w/ LICENSE/tools), `formstepcss/` (template), `webfonts/` (FontAwesome .eot, untracked), `particlesjs-config.json`
- **EXCLUDE (junk):** 7× 0-byte numeric `.txt`, 5× Apache error `.shtml`, `robots.txt`, `google528...html` (verification), `payeer_...txt` (merchant verify)

## 4. WEBROOT_NOTE
Root `.htaccess` and `public/.htaccess` are identical standard Laravel rules; `public/web.config` is the IIS equivalent; `public/index.php` is the framework front controller. **Effective web root = `public/`** — the Laravel app hosted under `pubg-sell.ir`, `public_html` is a git-ignored legacy/hosting remnant (empty in this worktree), and `public/tp_5f89e07d69e42f59fb8f76706165` is a **tracked symlink** to `/var/www/pubg-sell.ir/typa_root/public` (mode 120000 in git) — proving typa_root is served cross-mounted on the live host.

## 5. INCLUDE_RECOMMENDATION
- `typa_root/**` (PHP API + panel + libs + SQL) — real business logic
- App-specific `public/js`, `public/css`, `public/cssen`, `css/index.js` etc. — frontend code
- `public/push-sw.js`, `public/placeholder.php` — app code

## 6. EXCLUDE_RECOMMENDATION
- Vendored: jquery*, slick, phpqrcode, video.js, particles, FontAwesome, jquery plugins, formstepcss, `botstrap/`, `webfonts/`
- Junk/verification: 0-byte txt, .shtml, robots/google/payeer verification files
- Suspicious/leftovers: `pentest/index.js` (XSS probe), `sym/.htaccess` (serves .php as text/plain — likely attack artifact), `cgi-bin/.htaccess` (CGI enable)
- Empty stubs: `wallet.js`, `headernew.js`
- Laravel framework files (`index.php`, htaccess, web.config, package.json/lock)

## 7. EVIDENCE
- `git ls-files public` (159 files) — full inventory, incl. tracked symlink `public/tp_5f89...` mode **120000**
- `readlink public/tp_5f89e07d69e42f59fb8f76706165` → `/var/www/pubg-sell.ir/typa_root/public`
- Root+public `.htaccess` byte-identical standard Laravel; `web.config` IIS-standard; `index.php` framework bootstrap
- `wc -c` confirmed: `headernew.js`=0, `wallet.js`=22, `duotone.min.js`=2,630,346
- `git ls-files` shows no tracked `hot/`, `dameti`, `learnfiles` in app root (only `app/Models/...`) → those are untracked/ignored
- `phpqrcode/LICENSE+README+INSTALL`, `slick/config.rb+scss/less` = vendored OSS packages
