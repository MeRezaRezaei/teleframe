# Subagent report `ses_f9c671b14ffewxd6fekziyuikM`

- agent: `explore`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f9c739df0ffelu6jJxgnXEJELG`
- title: Inventory models and god controllers (@explore subagent)
- started: 2026-09-02T19:29:19Z
- messages: 12
- tokens in/out/reasoning: 38578/16488/0

---

All data collected. Here is the inventory report.

---

# Inventory Report — pubg-sell.ir

**Stack**: Laravel `laravel/framework: ^13.0` (composer.json:18), hybrid structure — Laravel 11+ style `bootstrap/app.php` (withRouting/withMiddleware) + Laravel 10 legacy config (`config/app.php` full provider list, `app/Http/Middleware/*` classes).

---

## 1. Models

**Locations**: `app/Models/` = 49 files (42 root + 7 in `app/Models/hamsterkey/`), plus 2 Eloquent models in `app/` root (namespace `App`). Total 50 Eloquent model files = **48 distinct classes** (2 duplicate-name pairs, see warnings). 1 file in `app/Models` (`SBPayment.php`) is **not** an Eloquent model.

### Models with configuration / relationships

| Model file (path under `app/Models/`) | LOC | `$table` | casts | Relationships |
|---|---|---|---|---|
| `User.php` | 58 | — (convention `users`) | Y (`casts()` method, line 44: `email_verified_at`) | Y — `codes()` hasMany `hamsterkey\UserCode` (L56) |
| `WcMatch.php` | 128 | Y — `wc_match` (L10) | Y (`casts()` L22: `match_datetime`, `result_set`) | Y — `homeTeam()` (L30), `awayTeam()` (L37) belongsTo `WcTeam`; `predictions()` hasMany `WcPrediction` (L40) |
| `WcPrediction.php` | 46 | Y — `wc_prediction` (L9) | N | Y — `wcMatch()` (L16), `user()` (L21) |
| `WcTeam.php` | 21 | Y — `wc_team` (L9) | N | Y — `homeMatches()` (L12), `awayMatches()` (L17) hasMany `WcMatch` |
| `WcUserProfile.php` | 45 | Y — `wc_user_profile` (L12) | Y (`casts()` L28) | Y — `user()` (L36), `championTeam()` (L41) |
| `sbpayment.php` | 29 | Y — `sbpayments` (L10) | N (`$timestamps = false` L14) | N — `$fillable` only |
| `hamsterkey/UserCode.php` | 16 | Y — `user_codes` (L10) | N | Y — `user()` belongsTo (L14) |
| `hamsterkey/user_code.php` | 15 | Y — `user_codes` (L9) | N | Y — `user()` belongsTo (L13) — **duplicate of `UserCode.php`** |
| `hamsterkey/code.php` | 18 | N | N | N — `$fillable` only |
| `hamsterkey/proxylist.php` | 13 | N | N | N — `$fillable` only |
| `Groups.php` | 17 | N | N | N — `$fillable` only |
| `clash.php` | 14 | N | N | N — `$fillable` is commented out → effectively empty |

### Empty shells (`class X extends Model {}`, no table/casts/relations/fillable) — 36 files, all 9–10 LOC

`acc_send_tg`, `adminlog`, `amar`, `buy`, `cachelog`, `cms`, `comment`, `course`, `courses_buy`, `gateway_transaction`, `gateway_transactions_log`, `information_setting`, `ipblock`, `mahdi`, `maneg`, `moaref`, `moareflog`, `numbersmahds`, `payeerpay`, `payer`, `pyerment`, `pythonlog`, `receipt`, `regprice`, `robating`, `ry_acc`, `telgroup`, `testi`, `tornument`, `tornument2`, `tourmanga`, `tournomentinstagramis`, `uc` (all in `app/Models/`), plus `hamsterkey/game`, `hamsterkey/login_tmp`, `hamsterkey/log`.

### Models elsewhere + non-models in `app/Models`

| File | LOC | Notes |
|---|---|---|
| `/app/Models/SBPayment.php` | 362 | Plain class `sbpayment` (Saman/Shaparak gateway script, vendor header "netparadis.com") — **not Eloquent**, **class name collides** with `sbpayment.php` |
| `/app/shetabit_visit.php` | 7 | `App\shetabit_visit extends Model` — empty shell |
| `/app/Number_TId.php` | 8 | `App\Number_TId extends Model` — `$fillable` only |

`app/` root also holds ~12 legacy plain helper classes (non-models): `jdf`, `sms`, `sms2`, `sendsms`, `createinput`, `extractor`, `proxy`, `unzip`, `nusoap_client`, `sbpayment2`, `sbpayment_sep`, `sbpayment`.

---

## 2. Controllers

**Total: 79 files, 25,106 LOC** in `app/Http/Controllers/` (55 root + 24 `NextPanel/` + 6 `Auth/`).

### Top 15 by line count

| # | File | LOC | Route-facing class |
|---|---|---|---|
| 1 | `app/Http/Controllers/adminController.php` | 3,878 | `App\Http\Controllers\adminController` |
| 2 | `app/Http/Controllers/BotSupport.php` | 2,833 | `App\Http\Controllers\BotSupport` |
| 3 | `app/Http/Controllers/MadelineServiceController.php` | 1,259 | `App\Http\Controllers\MadelineServiceController` |
| 4 | `app/Http/Controllers/cpuController.php` | 1,021 | `App\Http\Controllers\cpuController` |
| 5 | `app/Http/Controllers/languageController.php` | 962 | `App\Http\Controllers\languageController` — **0 routes; instantiated on every request by AppServiceProvider::boot()** |
| 6 | `app/Http/Controllers/WcAdminController.php` | 926 | `App\Http\Controllers\WcAdminController` |
| 7 | `app/Http/Controllers/MadeLine.php` | 925 | `App\Http\Controllers\MadeLine` |
| 8 | `app/Http/Controllers/AdminActionExecutor.php` | 695 | `App\Http\Controllers\AdminActionExecutor` |
| 9 | `app/Http/Controllers/hamsterkeyController.php` | 628 | `App\Http\Controllers\hamsterkeyController` — **all routes commented out** (web.php L80–90) |
| 10 | `app/Http/Controllers/NextPanel/AdsController.php` | 622 | `App\Http\Controllers\NextPanel\AdsController` |
| 11 | `app/Http/Controllers/NextPanel/VerifyController.php` | 562 | `App\Http\Controllers\NextPanel\VerifyController` |
| 12 | `app/Http/Controllers/AdminAction.php` | 484 | `App\Http\Controllers\AdminAction` |
| 13 | `app/Http/Controllers/world_cup_2026Controller.php` | 430 | `App\Http\Controllers\world_cup_2026Controller` |
| 14 | `app/Http/Controllers/NextPanel/FinanceController.php` | 371 | `App\Http\Controllers\NextPanel\FinanceController` |
| 15 | `app/Http/Controllers/NextPanel/UserController.php` | 370 | `App\Http\Controllers\NextPanel\UserController` |

Naming irregularities: 8 files lack the `Controller` suffix (`MadeLine.php`, `BotSupport.php`, `AdminAction.php`, `AdminActionExecutor.php`, `ReceiptPick.php`, `authuser_class.php`, `AiPurgeDownAlerts.php`, `AiControlWebhook.php`, `AiHealthcheck.php`); casing is mixed (`adminController` vs `WcAdminController`).

---

## 3. Route mapping

**Route files**: `routes/web.php` (431 lines), `routes/nxpanel.php` (214), `routes/api.php` (19), `routes/channels.php` (18), `routes/console.php` (55). Total **307 active `Route::` registrations**.

- `routes/web.php`: 190 active `Route::` lines = 180 controller-action routes + 9 closures/`Route::view` + 1 `Auth::routes()` macro (L341). Requires `nxpanel.php` at **L431**.
- `routes/nxpanel.php`: 116 active routes, prefix `config('nxpanel.prefix')`, name `nxpanel.*`, `NextPanelAuth` middleware alias registered inline at L41, group `nxpanel.auth`.
- `routes/api.php`: **1 route** (sanctum closure `GET /api/user`). Dev DB is MySQL (`admin_pubg_clone` per `.env`).
- `routes/channels.php`: 1 broadcast channel. `BroadcastServiceProvider` that loads it is commented out (see §7).
- `nxpanel.php` is NOT in `bootstrap/app.php` `withRouting()` — loaded via `require` from web.php.

### Top route-carrying controllers (active routes in web.php + nxpanel.php)

| Rank | Controller | Active routes | Source |
|---|---|---|---|
| 1 | `adminController` | **79** (~42% of controller-backed web routes) | web.php |
| 2 | `WcAdminController` | 22 | web.php |
| 3 (tie) | `world_cup_2026Controller` | 13 | web.php |
| 3 (tie) | `NextPanel\AdsController` | 13 | nxpanel.php |
| 5 (tie) | `cpuController` | 12 | web.php |
| 5 (tie) | `NextPanel\AiController` | 12 | nxpanel.php |

Next: `MadeLine` 9, `HomeController` 9, `NextPanel\FinanceController` 9, `NextPanel\VerifyController` 7, `NextPanel\SystemController` 7.

Route collision: `GET moaref` registered **twice** with the same name `moaref` — web.php L362 (`moarefController@moaref`) and L364 (`HomeController@moaref`); first registration wins.

---

## 4. Services

**`app/Services/` = 78 files, 25,181 LOC** (root 17 files, `Admin/` 4, `Ai/` 54, `Finance/` 1, `Madeline/` 1, `Wallet/` 1).

### Top 10 by LOC

| # | File | LOC |
|---|---|---|
| 1 | `app/Services/Ai/BotSupport.php` | 3,117 |
| 2 | `app/Services/Admin/AdminFinancialService.php` | 2,463 |
| 3 | `app/Services/Ai/ControlRoom.php` | 960 |
| 4 | `app/Services/Ai/AiResponder.php` | 750 |
| 5 | `app/Services/Ai/TgAlbum.php` | 733 |
| 6 | `app/Services/Ai/AdminActionExecutor.php` | 721 |
| 7 | `app/Services/Finance/FinanceReport.php` | 695 |
| 8 | `app/Services/Ai/DmFacts.php` | 564 |
| 9 | `app/Services/Ai/BotGroupFlow.php` | 555 |
| 10 | `app/Services/Ai/AdPoster.php` | 554 |

Note the duplication triad: `Ai/BotSupport.php` (3,117) vs controller `Http/Controllers/BotSupport.php` (2,833); `Ai/AdminActionExecutor.php` (721) vs controller `AdminActionExecutor.php` (695); `Ai/AdminAction.php` (532) vs controller `AdminAction.php` (484).

---

## 5. Factories & Seeders

| Path | Size | Notes |
|---|---|---|
| `database/factories/UserFactory.php` | 965 B | **Only factory in the entire app** (49 models → 1 factory) |
| `database/seeders/DatabaseSeeder.php` | 282 B | Standard stub |
| `database/seeders/WcTeamsAndMatchesSeeder.php` | 13,896 B | World Cup teams/matches seeder |

---

## 6. Test infrastructure

| File | LOC | Content |
|---|---|---|
| `tests/TestCase.php` | 10 | Legacy style: `namespace Tests`, abstract, `use CreatesApplication` |
| `tests/CreatesApplication.php` | 22 | Legacy trait; `require bootstrap/app.php` + kernel bootstrap |
| `phpunit.xml` | 27 | See below |
| `phpunit.xml.bak` | 1,184 B | Identical DB settings |

**phpunit.xml env**: `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_DRIVER=array`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=array`, `TELESCOPE_ENABLED=false`, `BCRYPT_ROUNDS=4`. Testsuites: `Unit` + `Feature`. Coverage includes `./app`.

**So: default test DB is sqlite in-memory — BUT** `tests/Feature/InitialSchemaMigrationTest.php` (85 LOC) overrides in `setUp()`: `database.default = mysql`, `database.connections.mysql.database = admin_pubg_test`, runs `migrate:fresh`, asserts **103 tables**, and **requires the fixture `tests/fixtures/live_data_only.sql.gz`** (skips with an error if missing). Dev `.env` points at MySQL `admin_pubg_clone`.

**Test classes: 7 total, 769 LOC**
- Feature (2): `getnumbertogatherControllerTest.php` (229, includes a `MockHttpsStreamWrapper` helper class), `InitialSchemaMigrationTest.php` (85)
- Unit (5): `GroupInviteFallbackTest` (91), `UcStaleTest` (138), `UserNotifyTest` (89), `VerifyAutoApproveTest` (87), `WalletGuardTest` (50)
- Also present: `tests/TEST_PLAN.md`.

All extend `Tests\TestCase`. Only 5 of 78 services and 2 of 79 controllers have any test coverage.

---

## 7. Service providers

`app/Providers/` — 6 files. Registration is via the **legacy `config/app.php` providers array (L137–177)**, which still lists the full Laravel 10-era framework provider set (L142–163) — a hybrid on top of Laravel 13's `bootstrap/app.php` (which has no `withProviders`).

| Provider | Size | What it does / anomaly |
|---|---|---|
| `AppServiceProvider.php` | 1,086 B | **Heavy boot()**: on every non-console, non-testing request it instantiates `languageController` (a 962-LOC controller with 0 routes), calls `getinformationallsite()` (DB-backed site settings) and `View::share`s `namesite` + `var_infor` globally. Commented-out Braintree setup. |
| `AuthServiceProvider.php` | 608 B | Empty `$policies`, calls `$this->registerPolicies()` (verified still present in the Laravel 13 base class). |
| `BroadcastServiceProvider.php` | 401 B | `Broadcast::routes()` + loads `routes/channels.php` — **commented out** in config/app.php L174 → dead. |
| `EventServiceProvider.php` | 744 B | Single listener: `Registered → SendEmailVerificationNotification`. |
| `MadelineProtoServiceProvider.php` | 851 B | Registers `danog\MadelineProto\API` singleton — **referenced nowhere** (not in config/app.php, bootstrap/app.php, or composer `extra`) → dead/unregistered code. |
| `RouteServiceProvider.php` | 1,659 B | Full Laravel 10 legacy skeleton: `$namespace`, `HOME = '/admin'`, `map()/mapWebRoutes()/mapApiRoutes()`. In the Laravel 11+ bootstrap structure these `map*` methods are never invoked — routes actually load via `bootstrap/app.php` `withRouting()`. Vestigial. |

Also unusual in `bootstrap/app.php`: raw `header('Access-Control-Allow-Origin: *')` emitted for non-CLI requests; global `checkdomainMiddleware`; web-group appends `varibaleInformationMiddleware`, `RestorePayContext`, `TrackVisitor`; domain-gate aliases `pubgdomin` / `newstatedomin`; ~20 CSRF-exempt path patterns (`/noscrf/*`, `/change/changeadmin/*`, `/Ge518QtGT.../MadeLine/*`, etc.). Custom configs: `config/nxpanel.php`, `payeer.php`, `payment.php`, `paypal.php`, `youtube.php`.

---

## Key facts for the implementation plan

1. **God controller**: `adminController` = 3,878 LOC / 79 routes (~42% of controller-backed web routes).
2. **Duplicate class-name collisions** (case-insensitive PHP + PSR-4): `app/Models/SBPayment.php` vs `app/Models/sbpayment.php` (both `App\Models\sbpayment`, one non-Eloquent); `app/Models/hamsterkey/UserCode.php` vs `user_code.php` (both `App\Models\hamsterkey\UserCode`).
3. **36 of 50 model files are empty shells**; only 7 define relationships; only 1 factory exists (`UserFactory`).
4. **Test DB split**: sqlite `:memory:` by default; the sole schema test forces MySQL `admin_pubg_test` + gzipped live-data fixture. Coverage is 7 test classes / 769 LOC against 25k LOC of controllers + 25k LOC of services.
5. **Dead code**: `MadelineProtoServiceProvider` (unregistered), `BroadcastServiceProvider` (commented out), `hamsterkeyController` (628 LOC, all routes commented), `RouteServiceProvider.map*` (never invoked).
6. **Auth model gap**: auth uses cookie/cms-based admin paneling (NX panel reuses "old panel cookies + cms table" per `routes/nxpanel.php` header comment); `User` model exists but `Auth::routes()` and `auth` middleware are also active — two parallel auth paths.
