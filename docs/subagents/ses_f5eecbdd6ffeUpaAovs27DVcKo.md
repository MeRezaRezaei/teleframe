# Subagent report `ses_f5eecbdd6ffeUpaAovs27DVcKo`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Survey app data-access surface (@explore subagent)
- started: 2026-09-14T17:59:49Z
- messages: 20
- tokens in/out/reasoning: 79757/19292/0

---

Report written to `/tmp/opencode/data-access-survey.md`. Here's the summary.

## Data-Access Survey — pubg-sell.ir (stable)

Scope: Controllers, Services, Console Commands, Http/Middleware, Providers, routes. (`app/Jobs`, `app/Listeners`, `app/Middleware` don't exist; note `app/Bnpl/BnplGateway.php` also bypasses models — 11 extra `DB::table` hits.)

### Totals per pattern
- **`DB::table(...)` — 79 call sites, 76 live** (3 in routes/web.php are inside commented-out blocks = dead code). Zero of 8 gates (`DB::select/statement/update/insert/delete/unprepared`). **`DB::raw(` — 8**.
- **Raw builder methods — 31**: 13 `whereRaw` + 18 `selectRaw`, 0 `orderByRaw/groupByRaw/havingRaw`.
- **Joins — 14** (12 `join` + 2 `leftJoin`).
- **`Schema::` at runtime — 6 sites / 3 files**: services creating their own tables.
- **Cache — 16 hits**, all `Cache::` (locks, remembers, watermarks); no Redis.

### Most-hit tables outside models (live)
`clashes` (13), `bnpl_charge_links` (6), `users` (5), `ucs` (5), `buys` (5), `nx_online` (4), `wc_user_profile` (3), `receipts` (3), `push_subscriptions` (3), plus `sbpayments`, `codes`, `cachelogs`, `telgroups`, `regprices`, `login_tmps`, `courses_buys`, `push_campaigns`. No model exists for: `bnpl_*`, `nx_online`, `push_*`, `nx_ai_*`.

### 5 worst usages (file:line)
1. **`app/Http/Controllers/Admin/UserVerificationController.php:40,69`** — dynamic writes: `DB::table($reg->tablename)->where('id',...)->update(...)` where the table name comes from request input (arbitrary-table mutation straight from HTTP).
2. **`app/Http/Controllers/WcAdminController.php:589-599, 744-756`** — creates `users` rows via `DB::table('users')->insertGetId(...)` (bypasses the User model entirely) and mass-updates `wc_user_profile` via query builder even though the `WcUserProfile` model exists.
3. **`app/Services/Finance/FinanceReport.php`** — 18 `DB::table` + 18 raw-builder calls; worst single lines: `:527-530` `DB::table('users')->selectRaw('COALESCE(SUM(GREATEST(CAST(cache AS SIGNED),0)),0)...')` and `:700-702` `whereIn(DB::raw('LEFT(datefa,7)'),...)`. All 8 tables it hits have models.
4. **`app/Http/Middleware/TrackVisitor.php:74-122`** — `nx_online` (no model) insert/update + probabilistic delete on **every request** in middleware.
5. **`app/Http/Controllers/PushController.php:38-56`** — `push_subscriptions`/`push_campaigns` (no models) upsert/read in controller.

### Model usage (top referenced)
`User` (39 files; incl. P3\User), `Listing` (12, P3), `BotUser` (14), `clash` (12-18, inflated by property names), `WalletTransaction` (5, P3), `InformationSetting` (6, P3), `BotSubgroup` (6), `Course` (3-4). **Never referenced (0 files) — 30+ models**: most P3 ones (`Nav, Page, Slider, Tag, EnNav/Page/Slider/Tag/ZirNav, CmsAdmin, BotSetting/Message/GroupChat/DmState, VisitorMetric, TournamentMatch, RegPrice, ReferralLog, Pgw*`, `GatewayTransaction(s)`) and legacy (`adminlog, acc_send_tg, courses_buy, testi, maneg, ipblock, tornument*`, `hamsterkey/*`, `gateway_transaction(s)`).

### Routes
`web.php` 600 lines / **215 active routes** (+1 in api.php). ~48 admin-flavored (~22%): 22 under `/wc2026/admin`, a legacy CMS panel behind **obfuscated secret URLs** (lines 316-328, 445-447, 518-522), and `/admin`. Login/auth flows are fragmented: social login (loginsController:259-260), custom `cpuController` `loginuser/loginusersep2/loginkey` (281-304, 326), CMS panel login (:445-447), default `Auth\*` controllers, and a `auth`-gated `bot` prefix group (:597).

### Overall assessment
Moderate-to-far from "app only calls models". The two dominant bypass clusters are **(a) Finance/leaderboard aggregates** (FinanceReport alone = 36 of ~121 raw/bypass calls) and **(b) niche no-model tables** (`nx_online` in middleware, `push_*`, `bnpl_*`, plus 3 `nx_ai_*` tables that services auto-create via `Schema::create`). There's a clear P3 model layer evolving (Listing/WalletTransaction/InformationSetting), but legacy root models and the raw path coexist with it in the same files (e.g., WcAdminController mixes `WcUserProfile::where` and `DB::table('wc_user_profile')`). The riskiest patterns for a data-layer separation: dynamic-table writes from user input (UserVerificationController), model-less tables, fat raw-SQL in FinanceReport, and route-file closures containing DB logic (all currently commented; keep them that way). Roughly 2/3 of data access already flows through Eloquent; the remaining ~76 query-builder + 31 raw-builder calls are concentrated in ~20 files and are individually small enough to migrate table-by-table (each no-model table needing a model first).
