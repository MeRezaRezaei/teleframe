Repo: /home/me/Documents/projects/teleframe (PHP package `merezarezaei/teleframe`). READ-ONLY research. Do not edit anything. Use bounded commands (`timeout -k 5 30 grep ...`).

I need four exact facts. Report them with file:line and the literal code/string.

1. CONTAINER BINDINGS. For each of these four container keys, find WHERE in `src/` they are bound (a provider's register()/boot(), or a singleton/bind call), and the class/closure bound:
   - `teleclient.tstore.service`
   - `teleclient.store.backup.service`
   - `teleclient.store.backup.target`
   - `teleclient.notify.watchdog`
   - `teleclient.app.service`
   For each: is it bound UNCONDITIONALLY at boot, or only when some config/condition is met? If conditional, name the exact condition and config key. Show the bind line(s) verbatim.

2. TESTBENCH PATTERN. Read `tests/Schema/TestCase.php` (or whatever the base test case under tests/Schema is). Report: the full class, what it extends, how it boots a Laravel app, whether it is used for a Laravel-hosted test suite, and one or two example test classes that extend it (paths only). Also report the general base test class(es) used by tests under `tests/Store/` and `tests/Console/` (e.g. `Tests\TestCase`) and what they extend.

3. HOST-INSTALL CI JOB. Find the `host-install` CI job (look in `.gitlab-ci.yml` and/or `.github/workflows/`). Report the file:line, the exact commands it runs, what host it builds (laravel/laravel version? how is teleframe required? via path repository?), whether it runs any bin/ script, and whether the job boots a real Laravel app and runs a command from the host. Quote the relevant YAML block.

4. EXISTING BOOTSTRAP-IN-BIN PATTERNS. Search `bin/` for any existing script in this package that bootstraps a host Laravel application (looks for `bootstrap/app.php`, `Illuminate\Foundation\Application`, `Kernel`, `handleCommand`, `getApplication`). Report what exists, if anything, and the file:line. Also list every file in `bin/`.

Return a compact structured report, verbatim strings, no speculation. If something does not exist, say "NOT FOUND" explicitly rather than guessing.

I'll investigate all four areas. Let me start with parallel searches.

Key finding already: `teleclient.store.backup.target` (singular) vs `...targets` (plural). Let me dig into the providers.

Now the provider registration conditions, plus parts 2-4.

All four areas are confirmed. Here is the report.

---

# 1. CONTAINER BINDINGS

All five providers are **unconditionally auto-discovered** via `composer.json:120-129` (`extra.laravel.providers`), so every `register()` below runs on every host with no condition at bind time.

| Key | Bound at | Conditional? |
|---|---|---|
| `teleclient.tstore.service` | `src/Laravel/Providers/TeleframeServiceProvider.php:738` | **Unconditional** (config read happens *inside* the closure, at resolve time) |
| `teleclient.store.backup.service` | `src/Laravel/StoreBackupServiceProvider.php:572` | **Unconditional** |
| `teleclient.store.backup.target` (singular) | — | **NOT FOUND — never bound in `src/`** (see note) |
| `teleclient.notify.watchdog` | `src/Laravel/StoreBackupServiceProvider.php:238` (an **alias**, not a bind) | **Unconditional** |
| `teleclient.app.service` | `src/Laravel/AppServiceProvider.php:276` | **Unconditional** |

### `teleclient.tstore.service` — `src/Laravel/Providers/TeleframeServiceProvider.php:738`
Inside `public function register(): void` (line 106; the file has only `register()` and `boot()`, no private sub-methods). The whole closure is one `singleton()`:
```php
        $this->app->singleton(TstoreCommand::SERVICE_KEY, static function ($app) use ($config): StoreService {
```
Constant declared at `src/Laravel/Console/TstoreCommand.php:57`:
```php
    public const SERVICE_KEY = 'teleclient.tstore.service';
```

### `teleclient.store.backup.service` — `src/Laravel/StoreBackupServiceProvider.php:572`
`registerService()` is called unconditionally from `register()` at line 102 (`$this->registerService($config);`).
```php
        $this->app->singleton(BackupSupport::SERVICE_KEY, static function ($app) use ($config): DatabaseBackupService {
```
Constant: `src/Teleframe/Store/Backup/BackupSupport.php:38` — `public const SERVICE_KEY = 'teleclient.store.backup.service';`
Note it is `singleton` (not `bind`) and **throws** if the tstore seam is missing (line 575).

### `teleclient.store.backup.target` (SINGULAR) — **NOT BOUND**
The only occurrence in all of `src/` is a *const in a consumer*:
```
src/Teleframe/Store/Schedules/Worker/StoreBackupDumpActivity.php:44:    public const TARGET_SEAM = 'teleclient.store.backup.target';
```
which is resolved through `ContainerResolver` (line 99: `$target = $this->resolver->resolve(self::TARGET_SEAM);`).

What the provider actually binds is the **plural** `teleclient.store.backup.targets`:
```
src/Teleframe/Store/Backup/BackupSupport.php:53:    public const TARGETS_KEY = 'teleclient.store.backup.targets';
src/Laravel/StoreBackupServiceProvider.php:505:        $this->app->singleton(BackupSupport::TARGETS_KEY, static function () use ($config): mixed {
```
Both `'teleclient.store.backup.target'` (singular) and `'teleclient.store.backup.targets'` (plural) also appear as **config** paths (`teleframe.store.backup.target` at `StoreBackupServiceProvider.php:490` and `:578`) — those are config keys, not container keys.

### `teleclient.notify.watchdog` — `src/Laravel/StoreBackupServiceProvider.php:238`
An **alias** onto the backup watchdog binding, registered unconditionally inside `registerWatchdog()` (called from `register()` line 97):
```php
        $this->app->alias(BackupSupport::WATCHDOG_KEY, FacadeSupport::WATCHDOG_KEY);
```
The underlying binding is line 203:
```php
        $this->app->singleton(BackupSupport::WATCHDOG_KEY, static function ($app) use ($config): ?NoShowWatchdog {
```
`src/Teleframe/Notify/FacadeSupport.php:44`: `public const WATCHDOG_KEY = 'teleclient.notify.watchdog';`
**`src/Laravel/NotifyServiceProvider.php` does NOT bind or alias this key** (grep for `WATCHDOG_KEY` in that file returns nothing). The value is nullable: the closure wraps its body in `try { ... } catch (Throwable) { return null; }` (lines 231-233).

### `teleclient.app.service` — `src/Laravel/AppServiceProvider.php:276`
`registerService()` is called unconditionally from `register()` at line 80 (`$this->registerService();`).
```php
        $this->app->singleton(AppSupport::SERVICE_KEY, static function ($app): AppRuntime {
```
`src/Teleframe/App/AppSupport.php:32`: `public const SERVICE_KEY = 'teleclient.app.service';`

**Caveat — `boot()` resolves it conditionally:** `src/Laravel/AppServiceProvider.php:127-134`:
```php
        $rows = $this->app->make('config')->get('teleframe.app.apps');
        if (! is_array($rows) || $rows === []) {
            return;
        }

        $runtime = $this->app->make(AppSupport::SERVICE_KEY);
```
So the *binding* is unconditional; the *boot-time resolution* is gated on config key `teleframe.app.apps` being a non-empty array.

---

# 2. TESTBENCH PATTERN

### `tests/Schema/TestCase.php` (full file, 20 lines)
```php
abstract class TestCase extends TestbenchTestCase
```
- Namespace: `MeRezaRezaei\Teleframe\Tests\Schema` (line 5)
- Extends: `Orchestra\Testbench\TestCase as TestbenchTestCase` (line 7) — which is `abstract class TestCase extends PHPUnit\Framework\TestCase implements Contracts\TestCase` (`vendor/orchestra/testbench-core/src/TestCase.php:7`)
- Docblock (line 10): `Boots a minimal real Laravel app so config()/app()/spatie-laravel-data behave exactly as in a host application.`
- How it boots Laravel: **Testbench, not a real host app.** It overrides only:
```php
    protected function getPackageProviders($app): array
    {
        return [\Spatie\LaravelData\LaravelDataServiceProvider::class, \MeRezaRezaei\Teleframe\Laravel\Providers\TeleframeServiceProvider::class];
    }
```
- It is **NOT used for a Laravel-hosted test suite** — it is a Testbench-in-a-package harness. It is used by the **Schema** test suite (`phpunit.xml.dist:16-18`, `<testsuite name="Schema"><directory>tests/Schema</directory>`), and indirectly by the **Ingest** suite via `tests/Ingest/IngestTestCase.php:14` (`abstract class IngestTestCase extends TestCase` with `use RunsMigrations;`).
- 28 of the flat `tests/Schema/*.php` classes extend it, e.g.:
  - `/home/me/Documents/projects/teleframe/tests/Schema/CatalogueBoundaryIsEnforcedTest.php` (line 86)
  - `/home/me/Documents/projects/teleframe/tests/Schema/RegenerationGoldenTest.php` (line 32)
  - `/home/me/Documents/projects/teleframe/tests/Schema/PortSmokeTest.php` (line 9)

### `tests/Store/` — base classes
**There is NO `tests/Store/TestCase.php`.** There is no `Tests\TestCase` anywhere in the repo (grep for `use Tests\TestCase` → 0 matches; `tests/TestCase.php` does not exist).
- 32 of 33 flat `tests/Store/*.php` classes extend **`PHPUnit\Framework\TestCase`** directly (plain PHPUnit, no Laravel app). Example: `tests/Store/StoreServiceTest.php:18` `use PHPUnit\Framework\TestCase;`; `tests/Store/TemporalWorkerRegistrationTest.php:22`.
- 1 exception, the only Testbench test under `tests/Store/`: `tests/Store/Backup/BackupNoShowAlertTest.php:20` `use Orchestra\Testbench\TestCase as TestbenchTestCase;` and `:41` `final class BackupNoShowAlertTest extends TestbenchTestCase` — it extends **Orchestra Testbench directly**, not `tests/Schema/TestCase.php`.

### `tests/Console/` — base classes (4 files total)
| File | Base | Extends |
|---|---|---|
| `tests/Console/IngestCommandTest.php:14,24` | `Orchestra\Testbench\TestCase` | Orchestra Testbench |
| `tests/Console/BackupCommandTest.php:12,21` | `Orchestra\Testbench\TestCase` | Orchestra Testbench |
| `tests/Console/BackupDurabilityTest.php:13,29` | `Orchestra\Testbench\TestCase` | Orchestra Testbench |
| `tests/Console/BackfillCommandTest.php:14,26` | `MeRezaRezaei\Teleframe\Tests\Ingest\IngestTestCase` | → `tests/Schema/TestCase.php` → `Orchestra\Testbench\TestCase` |

`phpunit.xml.dist:37-39` declares `<testsuite name="Console"><directory>tests/Console</directory>`.

Other base TestCases in the repo (for completeness): `tests/Identity/TestCase.php:17` (`extends BaseTestCase`), `tests/Vault/TestCase.php:15` (same), `tests/MiniApp/TestCase.php:16` (`extends IdentityTestCase`), `tests/Laravel/Http/Dashboard/TestCase.php`. Autoload entry point is `tests/bootstrap.php` (prepend worktree-first PSR-4 loader, not a Laravel bootstrap).

---

# 3. HOST-INSTALL CI JOB

**File:** `/home/me/Documents/projects/teleframe/.gitlab-ci.yml:117-123` (plus stage at line 17).
`.github/workflows/` — **NOT FOUND** (the `.github/` dir contains only `SUPPORT.md`, `pull_request_template.md`, `ISSUE_TEMPLATE/*`; header comment at `.gitlab-ci.yml:1-2` says the GH Actions pipeline was replaced 2026-09-25).

```yaml
host-install:
  <<: *php-setup
  stage: host-install
  image: php:8.4-cli
  script:
    - composer install --no-interaction --prefer-dist
    - php bin/prove-host-install.php
```

Inherited `before_script` from the `&php-setup` anchor (`.gitlab-ci.yml:43-54`): apt install of `git curl unzip libgmp-dev libzip-dev libpq-dev`; `docker-php-ext-install bcmath gmp zip pdo_pgsql sockets`; `memory_limit=1G`; installs composer.

### What `bin/prove-host-install.php` actually does
- **Host built:** `composer create-project laravel/laravel <tmp> --no-interaction --prefer-dist --no-scripts --no-install` — line 301. **No version pin**; it is whatever `laravel/laravel` resolves to at run time.
- **Teleframe required via a path repository** — lines 317-322:
```php
$manifest['repositories'] = [[
    'type' => 'path',
    'url' => $repoRoot,
    'options' => ['symlink' => true, 'versions' => ['merezarezaei/teleframe' => 'dev-hostproof']],
]];
$manifest['require']['merezarezaei/teleframe'] = '*@dev';
```
then `composer update --no-interaction --prefer-dist --no-progress` (line 334), which runs `package:discover`.
- **Yes, it runs a `bin/` script** — the CI job's only teleframe-specific command is `php bin/prove-host-install.php`. That script also shells out to the *host's* composer (does not add a Composer dep of its own; see docblock line 43).
- **Yes, it boots a real Laravel app and runs commands from the host.** It writes a probe **into the throwaway host** and runs it there — `bin/prove-host-install.php:386-412`:
```php
$probePath = $host.'/teleframe-host-probe.php';
...
use Illuminate\Contracts\Console\Kernel;

$root = __DIR__;
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
```
- **Host artisan commands run** (helper at line 347-351 runs `[PHP_BINARY, 'artisan', ...]` with cwd `$host`):
  - `php artisan key:generate --force --no-interaction` (line 353)
  - `php artisan package:discover --ansi --no-interaction` (line 360)
  - `php artisan migrate --force --no-interaction` (line 371, 900s timeout)
  - `php artisan vendor:publish --tag=<tag> --force --no-interaction` (line 707) for each of 4 tags (lines 76-81)
  - `php artisan config:clear` (739), `php artisan about --only=environment` (746)
  - `php artisan teleframe:doctor --no-interaction` (line 758) — must terminate non-zero within 60s
  - `php artisan list --no-interaction` (line 786) — must carry 20 `teleframe:*` commands (list at lines 86-105)
- **Exit codes are distinct** (`bin/prove-host-install.php:49-53`): `0` ok, `1` regression, `2` usage, `3` no network, `4` repo dirtied. Asserts `git status --porcelain` is byte-identical before/after (docblock line 28-29).

---

# 4. EXISTING BOOTSTRAP-IN-BIN PATTERNS

**Two** scripts in `bin/` bootstrap a Laravel app. Both are the *only* occurrences.

### A. `bin/prove-host-install.php:407-412` — real host app bootstrap (written into a throwaway host)
```php
use Illuminate\Contracts\Console\Kernel;

$root = __DIR__;
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
```
This is a **heredoc string written into the temp host**, not a file in this repo. The parent script drives the host via `PHP_BINARY artisan ...` subprocesses (line 348), never `handleCommand`/`getApplication`.

### B. `bin/prove-mysql-curated-dial.php:24,47-49,80` — Testbench skeleton, not a host
```php
use Orchestra\Testbench\Foundation\Application;
...
$app = (new Application(
    __DIR__.'/../vendor/orchestra/testbench-core/laravel',
))->createApplication();
...
$app->make(Kernel::class)->call('migrate', [
```
No `bootstrap/app.php`; it builds the app from Testbench's own skeleton and calls a command through `Kernel::call()`.

- `handleCommand` — **NOT FOUND** anywhere in `bin/` or `src/`.
- `getApplication` — **NOT FOUND** anywhere in `bin/` or `src/`.

### Every file in `bin/` (21 files, `/home/me/Documents/projects/teleframe/bin/`)
```
build-tgweb.sh                  live-walkthrough.php
build-verbatim-teleframe.py     prove-host-install.php
export-subagent-ledger.py       prove-mysql-curated-dial.php
generate-botapi-schema.php      regenerate
generate-method-builders.php    scan-credentials.php
generate-method-schema.php      standalone-smoke.php
generate-rpc-catalog.php        teleframe
generate-skill-files.php        teleframe-worker
generate-userscope-schema.php   test-e2e.php
live-hot-reload-proof.php       test-me.php
```
`bin/live-hot-reload-proof.php:8` explicitly states: `headless and plain-PHP (no Laravel app bootstrap; ...)` and builds a bare `Illuminate\Container\Container` at line 99.

---

## Notable finding (not speculation — a literal key mismatch)
`teleclient.store.backup.target` **singular** is declared as `StoreBackupDumpActivity::TARGET_SEAM` (`src/Teleframe/Store/Schedules/Worker/StoreBackupDumpActivity.php:44`) and resolved through `ContainerResolver` (line 99), but **no provider binds that key**. The provider binds the plural `teleclient.store.backup.targets` (`BackupSupport::TARGETS_KEY`, `StoreBackupServiceProvider.php:505`). The config path `teleframe.store.backup.target` (singular) is read as *config* at `StoreBackupServiceProvider.php:490` and `:578`.
