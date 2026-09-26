# Subagent report `ses_f99199f54ffer5ebYeyNfbhNTy`

- agent: `explore`
- model: `{"id":"opencode-zen/mimo-v2.5-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f991b0c05ffeHPfDWlTFymptSM`
- title: Explore FixR codebase patterns (@explore subagent)
- started: 2026-09-03T10:52:49Z
- messages: 9
- tokens in/out/reasoning: 97457/5828/0

---

Here is a comprehensive analysis of the codebase at `/home/me/Documents/projects/pubg-sell.ir`.

---

## 1. DATABASE MIGRATION PATTERNS

**Key files:**
- `/home/me/Documents/projects/pubg-sell.ir/database/migrations/2024_01_01_000000_create_initial_pubg_schema.php` (2004 lines, creates ~103 tables)
- `/home/me/Documents/projects/pubg-sell.ir/database/migrations/2026_09_02_000100_convert_myisam_tables_to_innodb.php`
- `/home/me/Documents/projects/pubg-sell.ir/database/migrations/2026_09_02_000200_unify_collation_to_utf8mb4_unicode_ci.php`
- `/home/me/Documents/projects/pubg-sell.ir/database/migrations/2026_09_02_000500_widen_users_id_to_bigint_unsigned.php`
- `/home/me/Documents/projects/pubg-sell.ir/database/migrations/2026_09_02_000700_add_user_foreign_keys_core_orders.php`
- `/home/me/Documents/projects/pubg-sell.ir/database/migrations/2026_09_02_000900_add_clash_and_gateway_foreign_keys.php`

**Conventions:**
- **Naming**: `YYYY_MM_DD_NNNNN_descriptive_snake_case.php`
- **Style**: Anonymous class (`return new class extends Migration`) -- Laravel 11 pattern
- **Return types**: `public function up(): void`
- **Column types**: Heavy use of `$table->string('col', length)`, `$table->integer('col', true)` (unsigned auto-increment), `$table->bigIncrements('id')`, `$table->unsignedBigInteger()`, `$table->timestamp()`, `$table->boolean()`, `$table->decimal()`, `$table->text()`
- **Indexing**: Named indexes are common: `$table->index('name')`, `$table->unique('name')`, `$table->string('status', 20)->default('pending')->index('table_name_status')`
- **Foreign keys**: `$table->foreign('col')->references('id')->on('table')->cascadeOnDelete()` or `->nullOnDelete()`
- **Collation/Engine**: Older tables explicitly set `$table->engine = 'MyISAM'` and `$table->collation = 'utf8mb4_persian_ci'`; newer migrations unify to `utf8mb4_unicode_ci`
- **Defensive checks**: Migrations check `Schema::hasTable()` and `Schema::hasColumn()` before modifying tables
- **Reversible**: All migrations implement `down()` to drop the changes

---

## 2. ELOQUENT MODEL PATTERNS

**Key files:**
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/User.php`
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/WcMatch.php`
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/WcPrediction.php`
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/Groups.php`
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/clash.php`
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/gateway_transaction.php`
- `/home/me/Documents/projects/pubg-sell.ir/app/Models/buy.php`

**Conventions:**
- **Namespace**: `App\Models`
- **No `HasFactory` trait** -- none of the models use it; 42+ models total, all minimal
- **Naming**: Inconsistent casing -- some PascalCase (`WcMatch`, `Groups`, `User`), many lowercase (`clash`, `buy`, `gateway_transaction`)
- **`$table`**: Set explicitly when table name differs from convention: `protected $table = 'wc_match';`
- **`$fillable`**: Simple array: `['field1', 'field2']`; some models have empty/commented-out fillable
- **`$casts`**: Uses the **method-based** pattern (Laravel 11+ style): `protected function casts(): array { return [...]; }` -- not the `$casts` property
- **Relationships**: Standard Eloquent: `belongsTo()`, `hasMany()`, with explicit foreign key args: `$this->belongsTo(WcTeam::class, 'home_team_id')`
- **Business logic on models**: Custom methods like `isLocked()`, `stageLabel()`, `matchDateJalali()` with Persian/ Jalali date helpers
- **Timestamps**: `$timestamps = true` on User; most rely on default behavior
- **Hidden**: `protected $hidden = ['password', 'remember_token']` on User

---

## 3. API ROUTE PATTERNS

**Key files:**
- `/home/me/Documents/projects/pubg-sell.ir/routes/api.php` -- **minimal**: only the default Sanctum `/user` endpoint
- `/home/me/Documents/projects/pubg-sell.ir/routes/web.php` -- **main routing** (431 lines), heavily used
- `/home/me/Documents/projects/pubg-sell.ir/routes/nxpanel.php` -- **NX Panel admin routes** (214 lines)
- `/home/me/Documents/projects/pubg-sell.ir/bootstrap/app.php` -- **middleware config** (Laravel 11 style)

**Conventions:**
- **Web routes dominate**: Almost all endpoints are in `web.php`, not `api.php`. The API is essentially unused.
- **Controller references**: String-based class references: `[adminController::class, 'method']` and fully qualified `\App\Http\Controllers\NextPanel\...`
- **Named routes**: `->name('wc2026.index')`, prefixed: `name('nxpanel.')` for the panel
- **Middleware groups**:
  - `pubgdomin` -- main site routes (PUBG domain check)
  - `newstatedomin` -- alternative domain
  - `auth` -- standard Laravel auth
  - `nxpanel.auth` -- custom NX Panel authentication (cookie-based)
  - `throttle:10,1` -- rate limiting on login
- **CSRF exemptions**: Extensive list in `bootstrap/app.php` via `$middleware->validateCsrfTokens(except: [...])`
- **Route grouping**: `Route::group(['middleware' => 'X'], function () { ... })` and `Route::middleware('X')->group(function () { ... })`

**Middleware** (from `bootstrap/app.php`):
- Global: `TrustProxies`, `HandleCors`, `PreventRequestsDuringMaintenance`, `ValidatePostSize`, `TrimStrings`, `ConvertEmptyStringsToNull`, `checkdomainMiddleware`
- Web: `varibaleInformationMiddleware`, `RestorePayContext`, `TrackVisitor`
- Aliases: `pubgdomin`, `newstatedomin`, standard Laravel aliases

---

## 4. FILAMENT RESOURCE PATTERNS

**No Filament resources exist.** The `app/Filament/` directory is empty/missing.

The admin panel is a **custom-built "NX Panel"** system:
- **Base controller**: `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/NextPanel/PanelController.php`
- **Auth middleware**: `/home/me/Documents/projects/pubg-sell.ir/app/Http/Middleware/NextPanelAuth.php` -- cookie-based (key1/key2/key3) matching `cms` table
- **Route prefix**: Dynamic from `config('nxpanel.prefix')`, default `nxp-83Kq2Zr7Vd51mW9t`
- **Authorization**: Permission-based via comma-separated `permission` field on the admin record; checked with `$this->can('permission_name')`
- **Helper methods on PanelController**: `logAction()`, `applySort()`, `ok()`/`fail()` JSON responses, `faDigits()`, `normalizePhone()`, `jnow()` (Jalali date)
- **28+ controllers** in `app/Http/Controllers/NextPanel/` covering: Dashboard, Ads, AI, Analytics, BNPL, Bot Oversight, Codes, Comments, Courses, Dedicated, Finance, Madeline, Moaref, Push, Receipts, RegPrice, Search, System, Table, Tournament, UC, User, Verify, Auth, Prefs, Panel (base)

---

## 5. NOTIFICATION PATTERNS

**No Laravel notification classes exist** in `app/Notifications/`. The project does not use the `Notification` system.

Instead, notifications are handled via:
- **Telegram bot** (MadelineProto) -- `sendtelchange()` calls throughout the codebase
- **Push notifications (Web Push)**: Custom implementation via `/home/me/Documents/projects/pubg-sell.ir/app/Services/WebPush.php` and controllers `PushController`
- **SMS**: Custom `sms` class referenced in `PanelController::sendSms()`

---

## 6. SERVICE PROVIDER PATTERNS

**Key files:**
- `/home/me/Documents/projects/pubg-sell.ir/app/Providers/AppServiceProvider.php`
- `/home/me/Documents/projects/pubg-sell.ir/app/Providers/RouteServiceProvider.php`
- `/home/me/Documents/projects/pubg-sell.ir/app/Providers/MadelineProtoServiceProvider.php`
- `/home/me/Documents/projects/pubg-sell.ir/app/Providers/EventServiceProvider.php`

**Conventions:**
- **AppServiceProvider::boot()**: Shares global view variables (`namesite`, `var_infor`) using `View::share()` -- guarded by `!app()->runningInConsole() && !app()->environment('testing')`
- **RouteServiceProvider**: Laravel 10-style `map()` method with explicit `$this->namespace = 'App\Http\Controllers'` for string-based controller references
- **MadelineProtoServiceProvider**: Registers a singleton `API::class` (MadelineProto Telegram client) with factory settings
- **EventServiceProvider**: Default Laravel event/listener mapping (minimal)
- **80+ service classes** in `app/Services/` -- especially a large `Ai/` subdirectory (~50+ classes for Telegram bot AI support)

---

## 7. EXISTING ONBOARDING / CAROUSEL / WELCOME CODE

**No dedicated onboarding, splash, or welcome-screen flow exists.**

However, there are **slider/carousel components** used on the homepage:
- `/home/me/Documents/projects/pubg-sell.ir/resources/views/inc/slider.blade.php` -- Revolution Slider
- `/home/me/Documents/projects/pubg-sell.ir/resources/views/inc/slider2.blade.php`
- `/home/me/Documents/projects/pubg-sell.ir/resources/views/inc/slider3.blade.php` (Persian, 3-slide)
- `/home/me/Documents/projects/pubg-sell.ir/resources/views/inc/slider3en.blade.php` (English version)
- `/home/me/Documents/projects/pubg-sell.ir/resources/views/inc/state_slider3.blade.php` -- New State game variant
- `/home/me/Documents/projects/pubg-sell.ir/resources/views/inc/callof_slider3.blade.php` -- Call of Duty variant

These are **Revolution Slider** jQuery-based fullscreen banners included via `@include('inc.slider3')` in:
- `/home/me/Documents/projects/pubg-sell.ir/resources/views/welcome.blade.php`
- `/home/me/Documents/projects/pubg-sell.ir/resources/views/index.blade.php`

Database tables `sliders` and `ensliders` exist in the schema for storing slider content.

---

## 8. CONFIG FILES

**Custom config files:**
- `/home/me/Documents/projects/pubg-sell.ir/config/nxpanel.php` -- NX Panel settings (prefix, cookie_days, log_channel, ehraz_token, per_page)
- `/home/me/Documents/projects/pubg-sell.ir/config/payment.php` -- Shetabit Multipay drivers (17 Iranian payment gateways: IDPay, Zarinpal, etc.)
- `/home/me/Documents/projects/pubg-sell.ir/config/paypal.php` -- PayPal API credentials
- `/home/me/Documents/projects/pubg-sell.ir/config/payeer.php` -- Payeer gateway
- `/home/me/Documents/projects/pubg-sell.ir/config/youtube.php` -- Google/YouTube OAuth config

**Standard Laravel configs also present**: `database.php`, `app.php`, `auth.php`, `cache.php`, `cors.php`, `mail.php`, `queue.php`, `session.php`, `sanctum.php`, `services.php`, `broadcasting.php`, `hashing.php`, `logging.php`, `filesystems.php`, `view.php`

---

## 9. TEST PATTERNS

**Key files:**
- `/home/me/Documents/projects/pubg-sell.ir/phpunit.xml`
- `/home/me/Documents/projects/pubg-sell.ir/tests/TestCase.php`
- `/home/me/Documents/projects/pubg-sell.ir/tests/CreatesApplication.php`
- `/home/me/Documents/projects/pubg-sell.ir/tests/Unit/Models/ModelsTest.php` (331 lines)
- `/home/me/Documents/projects/pubg-sell.ir/tests/Feature/InitialSchemaMigrationTest.php`
- `/home/me/Documents/projects/pubg-sell.ir/tests/Feature/SchemaStorageFoundationTest.php`
- `/home/me/Documents/projects/pubg-sell.ir/tests/Feature/SchemaReferentialIntegrityTest.php`

**62+ test files** across `tests/Unit/` and `tests/Feature/`.

**Conventions:**
- **PHPUnit 11.5** with PHP 8 attributes: `#[Test]`
- **Base class**: `Tests\TestCase` extends Laravel's base with `CreatesApplication` trait
- **PHPUnit XML**: SQLite in-memory for unit tests (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`); array for cache/session/mail/queue
- **Test suites**: `Unit` and `Feature` directories
- **Database setup in tests**: Tables are created in `setUp()` using `Schema::create()` with `Blueprint`, and dropped in `tearDown()` using `Schema::dropIfExists()` -- no factory usage
- **Assertions**: Standard PHPUnit: `assertNotNull`, `assertEquals`, `assertCount`, `assertArrayNotHasKey`, `assertStringContainsString`, `assertSame`
- **Feature tests**: Use `$this->artisan()` for migration commands; some tests force MySQL connection for integration tests
- **Naming**: `it_can_create_and_query_X_model()` style with descriptive snake_case test names
- **Namespace**: `Tests\Unit\Models`, `Tests\Feature`, etc.
- **No Pest** -- all PHPUnit (note: `composer.json` has `laravel/framework: ^13.0` and `phpunit/phpunit: ^11.5`)

---

## SUMMARY OF KEY PATTERNS

| Aspect | Pattern |
|---|---|
| **Laravel version** | 13.0 (composer.json), but uses Laravel 10-style file structure (no streamlined Laravel 11 layout) |
| **PHP version** | 8.4 |
| **Database** | MySQL with `utf8mb4_unicode_ci`; legacy MyISAM tables being migrated to InnoDB |
| **Admin panel** | Custom "NX Panel" with cookie-based auth, permission system, 28+ controllers |
| **API** | Minimal; all routes are web-based |
| **Services** | 80+ service classes, especially large AI/Telegram bot subsystem |
| **Models** | ~42 models, mostly bare-bones, no factories, no HasFactory trait |
| **Testing** | PHPUnit 11.5, in-memory SQLite, manual Schema setup in setUp/tearDown |
| **Frontend** | Blade views with Revolution Slider; no Filament/Vue/React frontend framework |
| **Payment** | Shetabit Multipay (17 Iranian gateways) + PayPal + custom BNPL |
| **Notifications** | Telegram bot + Web Push + SMS (no Laravel Notification classes) |
