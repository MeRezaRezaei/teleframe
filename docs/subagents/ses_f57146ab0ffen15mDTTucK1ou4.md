# Subagent report `ses_f57146ab0ffen15mDTTucK1ou4`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Audit purge blind spots, read-only (@general subagent)
- started: 2026-09-16T06:33:26Z
- messages: 31
- tokens in/out/reasoning: 86742/58940/0

---

Audit complete. All scans done, lint passed. Here is the report.

---

## 1. BLOCKER list (10)

**`resources/views/home4.blade.php` — LIVE route (`GET /home`, `GET admin` → `HomeController::index()` → `view('home4')`), NO gate, 3 fatal derefs:**
- `resources/views/home4.blade.php:112-113` — `use App\Models\clash;` + `clash::where($queryclashnoe)->orderBy(...)->get()`
- `resources/views/home4.blade.php:189-190` — `use App\Models\buy;` + `buy::where(['numberical' => Auth::user()->username])...`
- `resources/views/home4.blade.php:229-230` — `use App\Models\uc;` + `uc::where(['username' => Auth::user()->username])...`
- All three inside raw `@php` blocks at template top-level; executed on render. No `class_exists`, no `Schema::hasTable`.

**`resources/views/moaref.blade.php` — LIVE route (`moaref`), NO gate:**
- `resources/views/moaref.blade.php:276` — `\App\Models\moaref::where(['username' => Auth::user()->username])->first()` inside `<?php ?>` ternary else-branch (runs when `$referral === null`). Zero `class_exists`/`hasTable` anywhere in the file.

**`resources/views/walletlogs.blade.php` — LIVE route (`walletlogs`), hasTable-only gate (rule 4 violation):**
- `resources/views/walletlogs.blade.php:44-47` — `use App\Models\cachelog;` + `Schema::hasTable('cachelogs') ? cachelog::where(...)` — the gate checks the **table**, never the **class**; `cachelog` model is deleted, so on any survivor DB where `cachelogs` still exists this fatals.

**`database/seeders/DemoSeeder.php` — hasTable-only gates, classes deleted (rule 4; sanctioned seeder, flagged for confirmation):**
- `:88` `CmsAdmin::create([...])` gated only by `Schema::hasTable('cms_admins')`
- `:539-546` `Nav::create([...])` gated only by `hasTable('navs')`
- `:550-553` `Slider::create([...])` gated only by `hasTable('sliders')`
- `:559` `Tag::create([...])` gated only by `hasTable('tags')`
- `:651` `RegPrice::create([...])` gated only by `hasTable('reg_prices')`
- All five classes (`P3\CmsAdmin`, `P3\Nav`, `P3\Slider`, `P3\Tag`, `P3\RegPrice`) were physically deleted (`git ls-files` empty; deletion in `2f8a89b7`). These are model derefs, NOT `DB::table()` tenants, so the sanctioned pattern does not apply.

**Orphan views (never rendered anywhere — would become BLOCKERs the moment included; not counted above):**
- `resources/views/home.blade.php:633` `\App\clash::where`, `:698` `\App\buy::where`
- `resources/views/home2.blade.php:69,165` `clash::where`, `:241` `buy::where` (imports `App\buy`/`App\clash` — no such files)
- `resources/views/home3.blade.php:68,173` `clash::where`, `:256` `buy::where`
- `resources/views/auth/dashboard/viea.blade.php:5` `use App\Models\clash;` — inert import, no deref, cannot fatal (note only)

## 2. GATED inventory (37, all `class_exists(\App\Models\{x}::class, false)`; verified gate wraps every deref)

- **clash (21):** `MadeLine.php:43,743`; `SmsBulkController.php:244,305,321`; `OrderController.php:38`; `Admin/UserVerificationController.php:100`; `Admin/CourseUcController.php:65`; `Admin/NotificationController.php:104,129,140,148,156,167,189,207,238`; `Services/ListingPostService.php:27,43`; `Admin/AuthController.php:174,194`
- **buy (6):** `MadeLine.php:98,580,787`; `SmsBulkController.php:252`; `Admin/NotificationController.php:248`; `Admin/AuthController.php:175`
- **uc (3):** `Admin/CourseUcController.php:92,96,117` (gate `:88`; also `hasTable('ucs')` guard at method head)
- **cms (2):** `Admin/AuthController.php:53,117` (gates also include `Schema::hasTable('cms')`)
- **robating (2):** `MadeLine.php:766,773`
- **adminlog/P3\AdminLog (1):** `Admin/AuthController.php:86` (`new AdminLog()` behind `class_exists(\App\Models\P3\AdminLog::class, false)`)
- **telgroup (2, in teardown array, deleted, not in your supplied list):** `MadeLine.php:64,697` (gated)

## 3. COMMENT count per class (comment-only source lines mentioning token — conservative, may include prose like "UC" currency)

clash: 15 | uc: 25 | cms: 21 | buy: 19 | robating: 2 | cachelog: 3 | moaref: 0 | adminlog: 3

In routes/web.php specifically, all `Clash::`/`uc::`/`clash::` are inside `/* */` blocks (`:76,103,213,232`) — confirmed COMMENT.

## 4. Gate-without-class-delete violations (BLOCKER)

The three `hasTable`-only cases in **section 1** (walletlogs/cachelog + 5 DemoSeeder models) are exactly this: the table-gate survives, the class does not → deref fatals. All flagged above.

## 5. Route verification

- `/setarchiveuc` (`routes/web.php:134-148`) uses `\App\Models\Clean\UcOrder` + `\App\Enums\UcChargeStatus` — **clean**, no bare `uc::`.
- It is the **only** live bare-closure route referencing purge-list classes; every other purge token in routes is inside `/* */` or points at surviving controllers (`cpuController`, `mahdiController`, `moarefController`, `pythonController` all exist).
- `php -l` on all of `app/` and `routes/`: **PASS** (0 failures).

## Verdict

BLOCKERS: 10 | GATED: 37 | COMMENTS: 88 (8 classes incl. 25×uc/21×cms/19×buy) | LINT: OK

**Critical gap:** `tests/CleanDataLayer/TeardownSanityTest.php::scanSurfaceFiles()` scans `app/Http|Services|Models|Middleware|Console`, `routes`, `database/seeders|factories` — it **does not scan `resources/views/`**, so all 5 live BLOCKER derefs (home4×3, moaref, walletlogs) are invisible to the teardown gate.
