# Subagent report `ses_f55b6baf7ffedtavtDbRPNGC0h`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Live-deploy readiness report (@general subagent)
- started: 2026-09-16T12:55:23Z
- messages: 13
- tokens in/out/reasoning: 101298/11708/0

---

All research is complete. Here is the report.

---

# LIVE-DEPLOYMENT READINESS REPORT — pubg-sell.ir

**Target: deploy `main` (HEAD `b47394e7`) to the live environment. Read-only analysis; nothing modified.**

## 1. Deploy target topology

- **Docs say very little about live mechanics.** No deploy runbook, no cPanel/public_html step-by-step exists; only `ROADMAP.md` ("legacy public_html migration complete") and `HANDOFF-…` note that the **legacy live environment is baremetal `public_html`**, sharing a host with other baremetal apps. `ENVIRONMENT_BASELINE.md` confirms the dev host must NOT touch the shared baremetal MySQL (NEVER rules) — implying the **live DB is a separate baremetal MySQL** the operator controls.
- **Branches involved:**
  - `main` `b47394e7` — **integration target, to be deployed.** 58 commits ahead of `origin/stable`, 354 ahead of `origin/production`.
  - `origin/stable` `7ae1775d` — deliberately NOT advanced; no work absent from `main` (0 commits ahead).
  - `origin/production` `8d031ccb` — deliberately NOT advanced; the **only live-lineage branch**, a leaf diverged at merge-base `6bb49b0e` (2026-06-03).
- **How `main` gets onto the server is UNKNOWN** (git pull? zip? rsync? cPanel). Nothing in the repo automates it (no deploy workflow; `.github/workflows/ci.yml` is CI only).

## 2. Branch drift — what must be reconciled

| Direction | Count | What |
|---|---|---|
| `origin/production..main` | **354** | The entire clean-data-layer refactor: 60 canonical migrations, `App\Models\Clean`, enums (`app/Enums/` ×24), 5 new Admin controllers, `KycGatewayInterface`/`PaymentGatewayInterface`, `.env.example` rewritten (64→282 keys), CI, brain docs. ~1,285 files changed. |
| `main..origin/production` | **1** | Only `8d031ccb` "feat: major update across controllers, views, routes, and middleware" (473 files). It **adds back** 8 AI console commands (`AiAnalyze/AiAssist/AiBackfill/AiDistill/AiLabelRoles/AiPoll/AiBotBackfill`…), `AiBridgeController`, `AiControlWebhook`, plus dev artifacts (`ai-brain/`, `.agent-data/`, `.gemini/`, `typa_root/`). `main` **deliberately deleted** those AI commands/controllers in the teardown (ported to the clean lane in L10). |

**Operator action:** review `8d031ccb` and confirm it contains **nothing live-critical that `main` lacks** (auth/route/middleware changes on a 3-month-old branch). Do **not** merge it wholesale (agent-brain/typa_root are dev artifacts). Recommended: reconcile as "`production` is retired; `main` becomes the live branch; archive `production` after deploy."

## 3. DATABASE step (critical)

Live DB is **MySQL (baremetal)**; canonical schema = **60 migrations** in `database/migrations/` (verified `migrate:fresh` on hermetic sqlite; `scripts/check_mysql_schema.sh` exists for MySQL shape checks). Default connection is `env('DB_CONNECTION')`; models bound via `pubg_sell_clean` connection which **falls back to `DB_DATABASE`** unless `DB_DATABASE_CLEAN` is set (`config/database.php:119`).

**The collision risk:** the live DB still holds the **legacy 89-table schema** (e.g. `users`, `purchases`, `sbpayments`, `clashes`, `cms`, `navs`, …). Canonical migrations `CREATE TABLE` without drop-guards — running them **into the existing production database will fail with "table already exists"** (`users` most likely). BACKLOG records the ruling: **data port concept VOID — "DB recreated from live code, no legacy data port."** So the intended path is a **fresh database**, not mutation of the legacy one.

**Exact commands (operator, on the server):**
```
# 1. create a NEW empty DB (cPanel/MySQL), e.g. pubg_sell_clean
# 2. .env:  DB_DATABASE=pubg_sell_clean   (DB_DATABASE_CLEAN/DB_DATABASE_HAMSTER left empty → fall back)
php artisan migrate --force
php artisan db:seed --force          # runs DatabaseSeeder only (admin row + info settings) — see §5
php artisan storage:link             # required at least once
php artisan config:cache route:cache view:cache event:cache
php artisan queue:restart            # redis QUEUE_CONNECTION is set — needs a worker + supervisor on live
```

**Risks (per baseline):** migrating into the legacy DB = guaranteed `CREATE TABLE` errors or accidental cross-writes; **never** point the dev host `.env` at the shared MySQL (`ENVIRONMENT_BASELINE` NEVER rules). Legacy tables are left untouched if a fresh DB is used — which doubles as the **rollback path** (§7).

## 4. `.env` keys

`EnvContractTest` (`tests/Unit/EnvContractTest.php`) compares all config `env()` keys vs `.env.example` — **it currently passes (167/167 documented, 0 missing)**, so it is **not** a deploy blocker. But "documented" ≠ "has a value": the following have **empty/no meaningful code default** and **must be supplied with real live values**:

- **Core runtime:** `APP_KEY`, `APP_URL` (=`https://pubg-sell.ir`? baseline `.env.example` still says `pubgsell.com`), `APP_SITE_FA`, `APP_SITE_EN`
- **Database:** `DB_HOST`, `DB_PORT`, `DB_DATABASE` (new fresh DB name), `DB_USERNAME`, `DB_PASSWORD` (no code default), `DB_FOREIGN_KEYS=true`
- **Redis (cache/queue/session driver = redis):** `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`
- **Money/telecom (no defaults):** `PAYEER_SHOP_ID/_MERCHANT_KEY`, `BAHAMTA_API_KEY`, `SAMAN_PROXY_KEY`, `SEP_*`/`IDPAY_*` merchant+callbacks, `PAYPAL_LIVE_*`, `WEBPAY_*`
- **Comms/bot/AI (no defaults):** `TELEGRAM_BOT_TOKEN`, `TELEGRAM_ADMIN_LIST`, `MADELINE_AUTH_TOKEN`, `SMS_IR_API_KEY/_SECRET_KEY`, `OPENAI_API_KEY`, `RAPIDAPI_KEY`, `WEBSHARE_API_KEYS`
- **Ops bootstrap:** `SUDO_ADMIN_EMAIL`, `SUDO_ADMIN_PASSWORD` (DatabaseSeeder admin) — change to non-default.
- **Optional-but-check:** `DATABASE_URL`, `MYSQL_ATTR_SSL_CA`, `MAIL_*` (mailer driver), `FILESYSTEM_DRIVER`.

## 5. Seed policy

**`DemoSeeder` MUST NOT run on live.** It mass-creates mock users (~29), fake purchases/wallet transactions, bot groups/channels, WC matches, discount codes with real-shape but fabricated data (`DemoSeeder.php:139–527`), and is only wired into the test harness (`DemoSeederParityTest`), **not** into `DatabaseSeeder`. The safe command is `php artisan db:seed --force` → `DatabaseSeeder` only (admin_users row via `SUDO_ADMIN_*` + `InformationSettingSeeder`). Running the default `migrate` does **not** seed anything.

## 6. Ordered operator checklist

1. **Pre-flight review:** review `8d031ccb` (production leaf) for anything live-critical absent from `main`; decide retire/archive `origin/production`. Confirm server topology + how files arrive (git/zip/rsync) and that Redis + a queue worker/scheduler supervisor exist on live.
2. **SECRET ROTATION (prerequisite, required):** rotate all credentials found in the 23 live secrets in git history (MySQL, `TELEGRAM_BOT_TOKEN`, `MADELINE_AUTH_TOKEN`, `PAYEER_*`, `BAHAMTA_API_KEY`, `SAMAN_PROXY_KEY`, `OPENAI_API_KEY`, `WEBSHARE_*`, PAYPAL/SMS); write rotated values only into the live `.env`. Coordinate with deploy so the running system never uses a compromised key. (History rewrite is pending operator decision — rotation above is the safety floor.)
3. **Deploy code** for `main` `b47394e7` to the live path; verify `vendor/` via `composer install --no-dev --optimize-autoloader` and assets. `cp .env.example .env` then fill from §4.
4. **Create fresh DB** (`pubg_sell_clean`) in MySQL; leave legacy DB intact as rollback source.
5. **Migrate:** `php artisan migrate --force` on the fresh DB; verify `php artisan migrate:status` shows 60/60 ran.
6. **Seed control:** `php artisan db:seed --force` (DatabaseSeeder only). **Do NOT run DemoSeeder.** Confirm `SUDO_ADMIN_*` differs from defaults.
7. **Cache/queue restart:** `config:cache`, `route:cache`, `view:cache`, `event:cache`, `php artisan optimize`, `php artisan storage:link`, `queue:restart`; restart scheduler/cron + supervisor queue worker.
8. **Verify:** `php artisan about` (env, cache store, DB conn), `php artisan route:list` (route delta 0 expected vs gated tree), `php artisan migrate:status`, smoke-test live URLs (home, `/buy`, admin login, a payment callback, MadeLine/bot route) and error log watch.
9. **Known-issue triage:** confirm no live 500s on WC2026 blades (restore deferred in module-ports), `ucs` `priceend` (UcStale refund price = 0 until extended), `config('ai.ads_img_map_dir')` fallback to `/ott/uploads/map/`, and UTC-vs-Asia/Tehran timezone drift for seeded/derived datetimes (BACKLOG §final-wave follow-ups). Decide each before cut-over.
10. **Rollback plan:** because code went to a **fresh DB**, rollback = point `.env` `DB_DATABASE`/`DB_DATABASE_CLEAN` back at the legacy DB and re-deploy the previous artifact (keep a tagged archive of the pre-deploy build). Do **not** attempt schema rollback by reverting migrations — the 86 legacy migrations are deleted; the migration table is append-only.

## 7. UNKNOWN — operator must answer

- **Live server mechanics:** git checkout vs file upload, `public_html` exact path, PHP version, Redis/MySQL availability, whether a queue worker + scheduler supervisor already run.
- **Fresh vs. in-place DB:** is operator willing/able to create a new DB (strongly recommended, enables clean rollback), or must `main` run against the existing production database? In-place is **high-risk** (name collisions).
- **`8d031ccb` content:** does the production leaf carry a live-critical auth/route/middleware fix that `main` must absorb before go-live?
- **Secret rotation scope/order:** which of the 23 secrets rotate **before** deploy and which after; who holds the rotating party (payment/Telegram/webhook owners)? Rotated values must land in the live `.env` at step 2.
- **Cron/scheduler:** are live cron calls (MadeLine MTProto bot, `AdsAiReview`, UcStale, SMS/jobs) currently on the server's crontab/supervisor and preserved during the swap?
- **File assets:** the legacy `/ott/uploads` tree — symlink/copy needed for existing ad images given `ads_img_map_dir` fallback?

---
*Sources: `ENVIRONMENT_BASELINE.md`, `config/database.php:114–132`, `tests/Unit/EnvContractTest.php`, `database/migrations/` (60 files), `database/seeders/{DatabaseSeeder,DemoSeeder}.php`, BACKLOG §clean-data-layer + §final-wave follow-ups, `git rev-list`/`diff` of main/stable/production.*
