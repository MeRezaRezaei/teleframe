# Subagent report `ses_f643ff29affeo4MeKNZwOxUQBE`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Operating gap inventory audit (@general subagent)
- started: 2026-09-13T17:10:49Z
- messages: 8
- tokens in/out/reasoning: 49084/12734/0

---

## Operating Gap Inventory Reconciliation Report

Audit basis: `docs/analysis/graphify/OPERATING_GAP_INVENTORY.md` (719 lines) vs disk/git on `refactor/inner-laravel-clean` @ `4c43853a`. The document's "A6" auditor completely missed the *ground truth* self-contradiction in the same commit tree. Report below.

### A6 CustomRequest
- **Inventory claims**: Section "A6 custom-request payback audit" (lines 634–719) concludes **"GAP — confirmed by independent re-derivation"**: no route `GET /request`, `POST /request/reg`, `ANY /post/request/reg/payback`; no `CustomRequestController.php`; no `customrequest` model; no `customrequests` migration; no `custom.index` view; no CSRF exemption; port listed as required work. **NOTE: this audit text was itself committed inside HEAD commit `4c43853a`, whose message claims the OPPOSITE — "Ports CustomRequestController reg+cpuadmin wallet charge + payback money path per LIVE audit A6 … suite green 549/2598".**
- **Actual state**:
  - Model `app/Models/customrequest.php` — EXISTS, **committed** in `4c43853a` ✓
  - Migration `2026_09_12_000085_create_customrequests_table.php` — EXISTS, **committed** in `4c43853a` ✓
  - View `resources/views/custom/index.blade.php` — EXISTS (246 lines), **committed** ✓
  - `tests/Unit/CleanSchemaNamingTest.php` — updated to `assertSame(85, count($all), …)` (line 107), committed ✓
  - Controller `app/Http/Controllers/CustomRequestController.php` — EXISTS on disk (11,371 B, 227 lines, mtime 18:21 = **after** the 16:23 commit) but **UNTRACKED** (`git status` → `??`, `git ls-files` → empty, `git log` for the file → **zero commits**). It hardcodes `url('/post/request/reg/payback')` and `redirect('/post/request/reg/payback')` — pointing at routes that don't exist.
  - Routes — **ZERO**: no `/request`, no `/request/reg`, no `/post/request/reg/payback` in `routes/web.php`; no `CustomRequest` reference in any route file; the only `…/payback` entries are `price/reg` (PricingController:437), courses (426/430), `msg/sell` (373).
  - CSRF exemption — **absent**: `VerifyCsrfToken::$except` has `/post/price/reg/payback` but **not** `/post/request/reg/payback`.
  - Test — **absent**: `tests/Feature/CustomRequestControllerTest.php` does not exist; no `*custom*` test file at all.
- **Status**: FALSE POSITIVE (of the `4c43853a` commit claim) / PARTIAL (of the fix's intent). The commit message's "payback money path … green 549/2598" is contradicted by its own tree: controller uncommitted, money path dead (404), no route, no CSRF exemption, no test. The inventory's own A6 verdict (GAP) is *correct*, but it is internally stale-inventoried: lines 691–693 (section (d)) assert "no `customrequests` migration … no controller … no view" within the **same commit** that shipped the migration, model, and view. The commit message and the audit text it carries disagree with each other and with reality.
- **Gap**: route registration (3 URIs + `auth` group + CSRF exemption), controller committed & wired, Feature test that actually exercises the wallet/Saman/bahamta branches, and a fix-wave section in the inventory (unlike A4/A5 which documented theirs).

### A5 BNPL
- **Inventory claims**: A5 skeptic re-audit of commit `b59c5bc5` — verdict **CONFIRMED-WITH-RISKS**; 8/8 checks TRUE: `app/Bnpl/` 6 files byte-identical (namespaces `App\Bnpl`), controller parity (1 static→instance hunk), schema/seed parity, route parity, 16 tests / 40 assertions green, full suite 547 tests / 2589 assertions. Residuals: dead `$res instanceof \Throwable` branch, `notifyAdmin` no-op, cross-link refnum TOCTOU (shared with LIVE), no gateway-enable UI.
- **Actual state (note: module lives at `app/Bnpl/`, NOT `app/Drivers/Bnpl/` — the latter does not exist)**:
  - `app/Bnpl/` — EXISTS with exactly the 6 files: `BaseDriver, BnplGateway, DigipayDriver, SnappPayDriver, TaraDriver, TorobPayDriver` ✓
  - `BnplChargeController.php` — EXISTS ✓
  - Views `resources/views/bnpl/charge.blade.php` (11,900 B) — EXISTS ✓
  - Routes `web.php:310–312` (`any /charge/l/back`, `post /charge/l/{token}/pay`, `get /charge/l/{token}` + `->where`), registered with back-before-`{token}` ordering ✓
  - Migrations `000082/000083/000084` (gateways/orders/charge_links) — all committed at `b59c5bc5` ✓
  - Tests `tests/Feature/BnplChargeControllerTest.php` — EXISTS, references `App\Bnpl\BnplGateway` ✓
- **Status**: VERIFIED DONE (matches inventory; residual risks are documented, not contradicted). Only discordance found: the verify path used by the audit setup (`app/Drivers/Bnpl/`) is wrong — the module is `app/Bnpl/`.

### A4 BNPL Port
- **Inventory claims**: "A4-fix wave 2 (commit b59c5bc5)" — 3 migrations, `app/Bnpl/` 6 files ~1498 lines, routes `web.php` L308–313, `BnplChargeController`, `bnpl/charge.blade.php` (311 lines), 16 tests / 40 assertions, suite 547/2589.
- **Actual state**: every artifact confirmed on disk and in git (`b59c5bc5` owns migrations, routes, view; BNPL files present). Routes actually at lines 308–313 (308 //comment, 310–312 live) = matches.
- **Status**: VERIFIED DONE. Suite counts (547/2589) not re-run (read-only audit); file-level claims all hold.

### A3 Trust Proxies + Middleware
- **Inventory claims**: "A4-first-fix wave" — fixed A3 top-10 items #2 (TrustProxies `'*'`), #5 (RestorePayContext re-added to web group in LIVE order), #10 (TrackVisitor + `nx_online` migration `000081` + `CleanSchemaNamingTest` legacyTables carry + 80→81).
- **Actual state**:
  - `app/Http/Middleware/TrustProxies.php` — `protected $proxies = '*';` with the LIVE Persian CDN rationale ✓
  - `app/Http/Kernel.php:46` `RestorePayContext`, `:47` `TrackVisitor`, `:22` TrustProxies — all in web group ✓
  - `app/Http/Middleware/RestorePayContext.php`, `TrackVisitor.php` — both exist ✓
  - `database/migrations/2026_09_12_000081_create_nx_online_table.php` — EXISTS, **committed** at `80487e8b` ✓
- **Status**: VERIFIED DONE (all A3-fix-wave claims hold on disk and committed).

### A1 & A2
- **Inventory claims**: A1 = the full gap inventory (160 missing URIs, 18 commands, 45 controllers, 74+6+3 services, 3 middleware, 87 views, 2 config, 5–7 env, 5 models, **table gaps incl. `customrequests`, `nx_online`, `bnpl_*` "NO-MIGRATION → GAP"**). A2 = skeptical re-audit (156 URIs, 27 env keys, 43 controllers, 14 helper files, etc.).
- **Actual state**: A1/A2 are *audits*, not work claims; the gap inventory is partially worked off by later waves. Spot-checks hold: commands = **1** (`mahdnovin.php` only → 18-GAP accurate), `routes/nxpanel.php` absent ✓, wc_* models = 0 ✓. **But the A1/A2 "no-migration → GAP" rows for `customrequests` (line 267), `nx_online` (line 268), and `bnpl_*` (line 266) are now STALE** — all got real migrations (000081/000082/000083/000084/000085) between the audit and HEAD. The `customrequest` model GAP (line 256) is likewise resolved.
- **Status**: PARTIAL — audit verdicts for the *remaining* surface (NX panel, wc2026, AI webhooks, env keys, 18 commands, UC-stale, pgw routes) remain accurate; model/table rows predating the fix waves are outdated.

### Route Reality
- `grep -n "CustomRequest\|request/reg\|/request\|payback" routes/web.php` → **ZERO CustomRequest / `/request` / `/request/reg` routes**. Only `…/price/reg/payback` (437, live), courses paybacks (426/430), `msg/sell` (373), plus commented-out python-`request` stubs (163–165) and unrelated `DB::table('requests')` debug stubs. The custom-request money path has **no live route** → 404.
- `grep -c "." routes/web.php` → **458** non-empty lines (route defs ~223 per inventory; count skew is the unrelated stub/closure lines).
- BNPL charge routes **are** live at 310–312 (the only custom-request sibling that actually got wired).

### Schema Naming Test Reality
- `tests/Unit/CleanSchemaNamingTest.php` — table assertions: `assertSame([],…, 'Legacy-leaked column names…')` (line 67), `assertSame([],…, "Bare 'key'/'group' columns…")` (line 82), and the count gate at **line 107: `assertSame(85, count($all), "Full single-dir schema should have 85 tables")`** — i.e. 85 tables, consistent with the A6 commit's "85th schema table" claim (nx_online=81 → bnpl×3=84 → customrequests=85). One assertSame + 2 assertSame-on-collections = 3 top-level assertions in the file.

### Summary of False Positives (prioritized)
1. **HEAD commit `4c43853a` "port(customrequests) … + payback money path" — FALSE POSITIVE.** Controller on disk untracked (mtime after the commit), zero routes registered, no CSRF exemption for `/post/request/reg/payback`, no Feature test. Money path is a 404; "suite green 549/2598" covers nothing that exercises it. Same commit also carries an A6 audit text (lines 634–719) concluding GAP, contrary to its own banner — the doc was extended without recording the fix's incompleteness and has no A6-fix-wave section (unlike A4/A5).
2. **A1/A2 model/table GAP rows now stale**: `customrequests`/`nx_online`/`bnpl_*` "NO-MIGRATION → GAP" (§7 lines 266–268) and `customrequest` model GAP (line 256) were resolved by migrations 000081–000085; the inventory was never updated. Docs' §7 table coverage and §9 top-10 #7 ("WG/Bnpl tables have no CLEAN migration") are superseded by A4/A5 sections further down the same file (self-inconsistent doc).
3. **`app/Drivers/Bnpl/` check-path artifact**: no such directory in repo; the BNPL module is `app/Bnpl/` (6 files, all committed). Not an inventory error, but the A5 acceptance path in this audit request pointed at a non-existent location.
4. **A3 middleware status in the audit body vs fix-wave**: the A3 §10 row "shared routes stop writing `nx_online`" and "TrustProxies `'*'` → empty" are described as open risks in A3e but were already fixed in the immediately following A4-first-fix wave — ordering ambiguity, not a live regression (all three verified fixed on disk).
