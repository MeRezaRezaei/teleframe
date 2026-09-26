# Subagent report `ses_f2e07c4a5ffeY4oSyaKOe3j42M`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Analyze live capture: public+unexpected (@general subagent)
- started: 2026-09-24T05:51:41Z
- messages: 22
- tokens in/out/reasoning: 48216/22060/0

---

Analysis complete. Report: `/tmp/codeg-acp/1585-6ba8c4f0/g62-analysis/public-unexpected.md`

## Findings

**Real features (a) — both already replicated in main, so no new capability for the refactor:**

- **`19MW3D7…/`** — old standalone PHP **CMS admin panel** (cookie-auth vs `cms` table, hardcoded `admin_pubg` DB creds in `include/sql.php:4`). Its 25 dashboard scripts (senduc, regreceipts, regprice, createcode, moaref, verify, walletlogs…) map to main's `AdminPanelController` (20 methods) + `NextPanel/` (27 controllers); same `/login/pnl/cms/…` route exists in both. SQLi-exposed, main `.htaccess` `[F]`-blocks it.
- **`telapibot/`+`telapibot2/`** — Telegram referral/lottery bots; superseded by `app/Services/Bot/*` (26 services; `BotInviteService.php:10` explicitly the counterpart). **Security:** telapibot2 ships the LIVE `TELEGRAM_SENDPM_BOT_TOKEN` (main `.env:126`) in a web-reachable dir.

**Third-party/assets (b):** phpqrcode, revolution(+addons), tour, slick, shoptest, botstrap, madelinesessions, web-3dmodel, web.config — all preserved in main except `python/` and madelinesessions.

**Junk/security (c):** `python/html_dom/` = **brute-force toolkit** (bruteforce.py targeting pubgsell.com + proxy list + 8.7MB password wordlist) — correctly absent from main; `cgirun/` (0-byte .pr), `sym/` (Sux.html web-shell config), `pentest/`, public_html empty.

**Capability gap:** QR generation — legacy had live `phpqrcode/index.php?data=` endpoint; lib+endpoint deleted in main, **0 QR code usage anywhere** in main (legacy app code also had 0). Minor gap if payment flows need QR.

**Separate app:** `typa_root/` = Typa Keyboard IAP backend (own DB/secrets/admin), deployed via symlink — independent of pubg-sell, absent in main.

**Composer:** payment stack retained (`shetabit/payment`→`multipay`); dropped `phabel`; added smsir/jalali. Root scaffold (`server.php`/`webpack.mix.js`) dev-only, absent in main (fine).
