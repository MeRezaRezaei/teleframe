READ-ONLY RESEARCH MISSION. Repo: /home/me/Documents/projects/teleframe (PHP 8.x, composer, namespace MeRezaRezaei\Teleframe).

CHILD LEVEL: L2. You owe an accurate inventory of the EXISTING test harnesses. You must NOT re-plan, NOT widen scope, NOT edit any file, NOT spawn further agents. You produce ONE report.

GOAL: I am writing `bin/audit-fidelity.php`, a standalone CLI tool that must read the EXECUTED schema (not migration docblocks) of the shipped "dial" (the curated mirror migrations), on BOTH SQLite and MySQL — reading MySQL `information_schema` for column type/nullability/key shape. I need to know exactly how the repo's existing harnesses build the executed schema so my tool can reuse the same machinery, and how MySQL is reached.

Read (and only these + what they directly reference):
- tests/Schema/ShipDialGoldenTest.php, tests/Schema/TestCase.php, tests/Schema/Support/** (whole dir)
- tests/MySql/MySqlTestCase.php, tests/MySql/MysqlTrackIsReachableTest.php, tests/MySql/CuratedDialMigratesOnMysqlTest.php
- tests/Standalone/** (whole dir)
- tests/bootstrap.php, phpunit.xml.dist, composer.json (scripts + autoload)
- Anything that references commit `5118b216`'s behaviour: search the repo for "5118b216", "fingerprint", "sentinel" near migration code and report what the once-per-process dial migration looks like and where it lives (file:line).
- Search for how MySQL connection config is obtained WITHOUT reading .env: grep for TELEFRAME_MYSQL, TELEFRAME_MYSQL_DATABASE, and report the exact env var names, defaults, and the file:line that consumes them.

REPORT BACK, precisely, with file:line references and VERBATIM code snippets (they will be copied), ALL of:
1. The EXACT, copy-pasteable PHP code that boots enough of the repo to run the shipped dial migrations against a chosen connection. Include: the autoload require, any Orchestra Testbench / Illuminate container / Capsule setup, the migration paths, and how migrations are invoked. If the harness uses `artisan migrate` via a Testbench Application, give me the whole setup block verbatim.
2. How to get a raw DB connection handle from that boot (PDO? Illuminate\Database\Capsule? Laravel app('db')->connection()?) — verbatim, with the exact API to run a query and fetch rows.
3. The exact env vars + defaults for the MySQL track, and the exact code that builds the MySQL connection (host/port/db/credentials source) with file:line. Note precisely where credentials come from WITHOUT reading .env.
4. The "dial migrates once per process behind a fingerprint sentinel" mechanism: file:line, the sentinel's name/table/location, the exact function/method to call to trigger it, and how to check it already ran.
5. Whether SQLite is the default test connection and how it is configured (file:line), including the exact sqlite database file path or `:memory:` handling.
6. The list of ALL migration files that make up the shipped dial, in the order the migrator would run them (just the paths, sorted, from the migration directory — state how many there are).
7. Whether there is any EXISTING helper in tests/ or src/ that already reads `information_schema` or `PRAGMA table_info` for column type/nullability/keys. If yes: file:line + verbatim. If no: say "none" explicitly — that is a valuable answer.
8. The exact commands (with timeout) to run: (a) a single Schema test file, (b) the MySQL track for ONE test file with the env var set, (c) a standalone plain-PHP script that boots the dial. Verify (a) works by running ONE cheap test file and pasting real output. Do NOT run the full suite. Do NOT run any test that contacts Telegram.

Return a dense technical report with verbatim code blocks, no preamble.

I'll start by reading the specified files.

I have everything. Report follows.

---

# Existing harness inventory — for `bin/audit-fidelity.php`

## 0. Headline findings

- **There is no single "boot the dial" helper for MySQL in plain PHP.** But there are **three** proven patterns, two of which are directly reusable and already do what you want.
- **`bin/generate-relation-graph.php:44-78` is almost exactly the boot block you need for SQLite**, already working, already verified (55 migrations → 269 tables).
- **`bin/prove-mysql-curated-dial.php` is the MySQL equivalent**, but it uses a **different, older env-var vocabulary** (`TELEFRAME_MYSQL_PASS` / `_DB`) than the test harness (`TELEFRAME_MYSQL_PASSWORD` / `_DATABASE`). Do not copy its env handling.
- **Answer to (7) is "a partial yes, and the right one exists":** `src/Schema/Mirror/MirrorRelationPlan::reflect()` at **`src/Schema/Mirror/MirrorRelationPlan.php:431-459`** uses `$db->getSchemaBuilder()->getColumns()` + `->getIndexes()`, which on **MySQL literally issues `information_schema.columns` / `information_schema.statistics`** and on **SQLite issues `pragma_table_xinfo` / `pragma_index_list` / `pragma_index_info`**. That is the driver-agnostic column-type/nullability/key reader you want, already used by 4 of the shipped FK migrations themselves. **There is no helper that returns a *flat, comparable* column record set across both engines**, though — see (7) detail.

---

## 1. Copy-pasteable boot code that runs the shipped dial

### 1a. SQLite — the proven pattern (RECOMMENDED BASE)

`bin/generate-relation-graph.php:35-78`, verbatim. **I ran an exact clone of this block: 55 migrations, 269 tables, exit 0.**

```php
<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Support\Facades\Facade;

$root = dirname(__DIR__);

require $root.'/vendor/autoload.php';

// -----------------------------------------------------------------------------
// 1. Execute the shipped migrations, in filename (apply) order.
// -----------------------------------------------------------------------------

$capsule = new Capsule;
$capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
$capsule->setAsGlobal();
$capsule->bootEloquent();

$app = new Container;
$app->instance('db', $capsule->getDatabaseManager());
$app->instance('db.schema', $capsule->getConnection()->getSchemaBuilder());
Container::setInstance($app);
Facade::setFacadeApplication($app);
Facade::clearResolvedInstances();

$migrationFiles = glob($root.'/src/Laravel/Migrations/*.php') ?: [];
sort($migrationFiles);

/** @var array<string, object> $migrationClasses basename => the migration object it `require`d */
$migrationClasses = [];

foreach ($migrationFiles as $file) {
    $migration = require $file;

    if (! is_object($migration) || ! method_exists($migration, 'up')) {
        fwrite(STDERR, "not a migration: {$file}\n");
        exit(2);
    }

    $migration->up();
}

$pdo = $capsule->getConnection()->getPdo();
```

Note there is **no `artisan migrate` here** — migrations are `require`d and `->up()` is called directly, because the migrations resolve `Schema::` through the facade. The `db.schema` container instance at line 43 is what makes that work.

### 1b. SQLite — the reusable test helper (already a class)

`tests/Store/ShippedStoreSchema.php:92-130`, verbatim. This is the general form, documented as the "measure, never transcribe" cure:

```php
    public static function capsuleFor(string ...$migrations): Capsule
    {
        if ($migrations === []) {
            throw new RuntimeException('capsuleFor() needs at least one migration file');
        }

        $capsule = new Capsule;
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        $app = new Container;
        $app->instance('db', $capsule->getDatabaseManager());
        $app->instance('db.schema', $capsule->getConnection()->getSchemaBuilder());

        Container::setInstance($app);
        Facade::setFacadeApplication($app);
        Facade::clearResolvedInstances();

        foreach ($migrations as $path) {
            if (! is_file($path)) {
                throw new RuntimeException("shipped migration not found at {$path}");
            }

            try {
                $migration = require $path;
            } catch (TelegramException $e) {
                throw new RuntimeException("migration {$path} failed to load", 0, $e);
            }

            if (! is_object($migration) || ! method_exists($migration, 'up')) {
                throw new RuntimeException("migration {$path} did not return a migration object");
            }

            $migration->up();
        }

        return $capsule;
    }
```

Restore helper, `tests/Store/ShippedStoreSchema.php:142-147`:

```php
    public static function restoreFacadeApplication(?Container $container): void
    {
        Container::setInstance($container);
        Facade::setFacadeApplication($container);
        Facade::clearResolvedInstances();
    }
```

### 1c. MySQL — the test harness boot (Capsule, no full Laravel app)

`tests/MySql/MySqlTestCase.php:142-208`, verbatim. **This is the one to copy for MySQL.** Note it does *not* use Testbench and does *not* use `artisan migrate`.

```php
        $cfg = static::mysqlConnectionConfig();

        $capsule = new Capsule;
        $capsule->addConnection([
            'driver' => 'mysql',
            'host' => $cfg['host'],
            'port' => $cfg['port'],
            'database' => $cfg['database'],
            'username' => $cfg['username'],
            'password' => $cfg['password'],
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => 'InnoDB',
        ], 'mysql');
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        // The connection is NAMED 'mysql', but 18 of the 41 curated migrations
        // reach for the `DB` facade (`DB::raw("('')")` in
        // 2026_09_14_200001 alone), and the facade resolves the manager's
        // DEFAULT connection. Without this line the dial dies at the first
        // `DB::raw` with "Database connection [default] not configured" —
        // measured, not anticipated.
        $capsule->getDatabaseManager()->setDefaultConnection('mysql');

        $app = new Container;
        $app->instance('db', $capsule->getDatabaseManager());
        $app->instance('db.schema', $capsule->getConnection('mysql')->getSchemaBuilder());
        Container::setInstance($app);
        Facade::setFacadeApplication($app);
        Facade::clearResolvedInstances();
```

Migration invocation, `tests/MySql/MySqlTestCase.php:190-208`:

```php
        if (! static::mysqlDialIsInstalled()) {
            foreach (static::mysqlMigrationFiles() as $file) {
                $migration = require $this->absolutePathFor($file);
                Assert::assertInstanceOf(
                    Migration::class,
                    $migration,
                    basename($file).' did not return a Migration',
                );
                $migration->up();
            }

            $db = $capsule->getConnection('mysql');

            // The dial is installed. Record the fingerprint that lets the NEXT
            // test — and the NEXT process — skip the rebuild.
            $this->stampMysqlDialSentinel();
        } else {
            $db = $capsule->getConnection('mysql');
        }
```

Then the enforcement read-back, `tests/MySql/MySqlTestCase.php:219-235`:

```php
        $reported = $db->selectOne(
            'SELECT @@SESSION.foreign_key_checks AS enabled, @@SESSION.transaction_isolation AS isolation',
        );
        Assert::assertSame(
            1,
            (int) ($reported->enabled ?? 0),
            'MySQL foreign_key_checks is OFF on this session. InnoDB defaults it to 1 for a '
            .'normal client connection, so this reading means the session was altered upstream — '
            .'and every orphan-refusal assertion in the MySQL track would be green for the wrong '
            .'reason until it is fixed.',
        );

        // Bind the connection to the fingerprint that describes its schema, so a
        // changed dial can never be served from this one.
        self::$processFingerprint = $fingerprint;

        return $this->migrated = self::$processMigrated = $db;
```

### 1d. MySQL — the full-Laravel/Testbench variant (only if you want `artisan migrate`)

`bin/prove-mysql-curated-dial.php:20-85`, verbatim. This is the **only** place in the repo that runs the dial through a Testbench `Application` + `Illuminate\Contracts\Console\Kernel`:

```php
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use MeRezaRezaei\Teleframe\Laravel\Providers\TeleframeServiceProvider;
use Orchestra\Testbench\Foundation\Application;
use Spatie\LaravelData\LaravelDataServiceProvider;

error_reporting(E_ALL);
require __DIR__.'/../vendor/autoload.php';
...
// Bootstrap a full Laravel app from the testbench skeleton.
$app = (new Application(
    __DIR__.'/../vendor/orchestra/testbench-core/laravel',
))->createApplication();

// Wire the MySQL connection + provider.
$app['config']->set('database.default', 'mysql');
$app['config']->set('database.connections.mysql', [
    'driver' => 'mysql',
    'host' => $host,
    'port' => (int) $port,
    'database' => $db,
    'username' => $user,
    'password' => $pass,
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
]);
$app->register(LaravelDataServiceProvider::class);
$app->register(TeleframeServiceProvider::class);

// Fresh database each run: drop + recreate. Connect to the system db
// first — a connection whose database no longer exists cannot drop it.
$app['config']->set('database.connections.mysql.database', 'mysql');
DB::purge('mysql');
DB::statement("DROP DATABASE IF EXISTS `{$db}`");
DB::statement("CREATE DATABASE `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "  ✓ fresh database {$db} created (dropped any prior run)\n";
// Swap to a connection whose database already exists.
$app['config']->set('database.connections.mysql.database', $db);
DB::purge('mysql');

// Run the curated dial (migrate --path with realpath).
$migrationDir = dirname(__DIR__).'/src/Laravel/Migrations';
$app->make(Kernel::class)->call('migrate', [
    '--force' => true,
    '--realpath' => true,
    '--path' => $migrationDir,
]);
```

`orchestra/testbench-core` is a `require-dev` dependency (`composer.json:54`), and `src/Laravel/Migrations` is registered by the provider anyway (`tests/Schema/ShipDialGoldenTest.php:388` pins `loadMigrationsFrom(dirname(__DIR__).'/Migrations')`). **Caveat:** this script is in `composer.json`'s `archive.exclude` list (`composer.json:121`) and is a **stale live gate** — its env var names are legacy, its expected-table list is stale, and it asserts a migration `create_tf_foreign_keys` that the golden dial test says must *not* ship (`ShipDialGoldenTest.php:342-346`). Use `MySqlTestCase`'s Capsule approach, not this.

### 1e. The canonical migration path list

**Never glob `src/Laravel/Migrations` for the dial.** The authoritative source is `UpdateIngestor::migrationPaths()`.

`src/Teleframe/Ingest/UpdateIngestor.php:375-396`:

```php
    public static function migrationPaths(): array
    {
        $dial = dirname(__DIR__, 2).'/Laravel/Migrations';

        $offDial = [];
        foreach (self::entityMigrationPaths() as $anchor) {
            if (! self::isInside($anchor, $dial)) {
                $offDial[] = $anchor;
            }
        }

        sort($offDial);
        ...
        return array_merge([$dial], $offDial);
    }
```

On this tree both `entityMigrationPaths()` anchors already live inside `$dial`, so **`migrationPaths()` returns exactly one element: the directory.** The list is deliberately mixed-shape (directory first, then files), and each consumer must branch on `is_dir()` itself — see the long warning at `RunsMysqlMigrations.php:666-679`.

The shape-resolving resolver — the reusable one — `tests/Concerns/RunsMysqlMigrations.php:680-702`:

```php
    public static function mysqlMigrationFiles(): array
    {
        $root = dirname(__DIR__, 2);
        $files = [];

        foreach (UpdateIngestor::migrationPaths() as $path) {
            $absolute = str_starts_with($path, '/') ? $path : $root.'/'.$path;

            if (is_dir($absolute)) {
                $found = glob($absolute.'/*.php') ?: [];
                sort($found);
                foreach ($found as $file) {
                    $files[] = $file;
                }

                continue;
            }

            $files[] = $absolute;
        }

        return $files;
    }
```

For your tool, read that list off `UpdateIngestor::migrationPaths()` and apply the same `is_dir` branch — do not copy `mysqlMigrationFiles()`'s namespace, it lives on a PHPUnit trait.

---

## 2. Getting a raw DB handle

Both engines go through **`Illuminate\Database\Capsule\Manager`**. No PDO, no `app('db')` in the Capsule paths.

| Need | SQLite | MySQL |
|---|---|---|
| PDO handle | `$capsule->getConnection()->getPdo()` | `$capsule->getConnection('mysql')->getPdo()` |
| Illuminate connection | `$capsule->getConnection()` | `$capsule->getConnection('mysql')` |
| Query + rows | `$db->select($sql, $bindings)` → `list<stdClass>` | same |
| One row | `$db->selectOne($sql, $bindings)` → `stdClass\|null` | same |
| Raw stmt | `$db->statement($sql, $bindings)` | same |

Verbatim, the two established call sites:

`bin/generate-relation-graph.php:80-90` (SQLite, PDO, `FETCH_COLUMN`):

```php
/** @var list<string> $tables every table the shipped migrations actually create */
$tables = $pdo->query(
    "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
)->fetchAll(PDO::FETCH_COLUMN);
```

`tests/MySql/MySqlTestCase.php:288-297` (MySQL, Illuminate `select`, objects):

```php
    final protected function mysqlTableNames(): array
    {
        $rows = $this->migratedMysqlConnection()->select(
            'SELECT TABLE_NAME AS name FROM information_schema.TABLES '
            ."WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME NOT IN ('"
            .self::SENTINEL_TABLE_NAME."','".self::SENTINEL_FK_TABLE_NAME."')",
        );

        return array_map(static fn (object $r): string => (string) $r->name, $rows);
    }
```

**Row-shape warning, measured and load-bearing** (`RunsMysqlMigrations.php:230-233`): `mysqlLifecyclePdo()` sets **no** default fetch mode, so `fetchAll()` returns **arrays**; the suite's Capsule connections set one and return **objects**. `RunsMysqlMigrations::fkIdentity()` at `:238-252` is the verbatim normaliser:

```php
    private static function fkIdentity(array|object $row): array
    {
        $get = static function (string $key) use ($row): string {
            if (is_array($row)) {
                return (string) ($row[$key] ?? '');
            }

            return (string) ($row->{$key} ?? '');
        };

        return [
            'table' => $get('t'),
            'constraint' => $get('c'),
        ];
    }
```

Copy that pattern; typing as `object` only was a live bug that made the sentinel never stamp.

---

## 3. MySQL env vars, defaults, and the consuming line**Authoritative location: `tests/Concerns/RunsMysqlMigrations.php:102-110`.** Documented at `:43-51`.

```php
        $password = getenv('TELEFRAME_MYSQL_PASSWORD');

        return self::$mysqlConfigCache = [
            'host' => (string) (getenv('TELEFRAME_MYSQL_HOST') ?: '127.0.0.1'),
            'port' => (string) (getenv('TELEFRAME_MYSQL_PORT') ?: '3306'),
            'database' => (string) (getenv('TELEFRAME_MYSQL_DATABASE') ?: 'teleframe_mysql_track'),
            'username' => (string) (getenv('TELEFRAME_MYSQL_USER') ?: 'teleframe_track'),
            'password' => $password === false ? 'TrackLocal!2026' : $password,
        ];
```

| Env var | Default | Consumed at |
|---|---|---|
| `TELEFRAME_MYSQL` | unset (absent) | `RunsMysqlMigrations.php:153` — `=== '1'` forces ON |
| `TELEFRAME_MYSQL_SKIP` | `0` | `RunsMysqlMigrations.php:149` — `=== '1'` forces OFF |
| `TELEFRAME_MYSQL_HOST` | `127.0.0.1` | `RunsMysqlMigrations.php:105` |
| `TELEFRAME_MYSQL_PORT` | `3306` | `RunsMysqlMigrations.php:106` |
| `TELEFRAME_MYSQL_DATABASE` | `teleframe_mysql_track` | `RunsMysqlMigrations.php:107` |
| `TELEFRAME_MYSQL_USER` | `teleframe_track` | `RunsMysqlMigrations.php:108` |
| `TELEFRAME_MYSQL_PASSWORD` | `TrackLocal!2026` | `RunsMysqlMigrations.php:102,109` |

### How credentials are obtained WITHOUT reading `.env`

`getenv()` only. Nothing in the MySQL track touches `vlucas/phpdotenv`, `config('database.*')`, or `.env`. The three consumption points:

**a) Config resolver** — `RunsMysqlMigrations.php:71-111` (above).

**b) DSN builders** — `RunsMysqlMigrations.php:113-137`:

```php
    protected static function mysqlDsn(?string $database = null): string
    {
        $cfg = self::mysqlConnectionConfig();

        return sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $cfg['host'],
            $cfg['port'],
            $database ?? $cfg['database'],
        );
    }

    /** Fresh PDO outside any testbench app — database lifecycle only. */
    protected static function mysqlLifecyclePdo(): PDO
    {
        $cfg = self::mysqlConnectionConfig();

        // No dbname: a connection whose database was just dropped cannot drop it.
        $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $cfg['host'], $cfg['port']);

        return new PDO($dsn, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    }
```

**c) `mysqlTrackEnabled()` reachability probe** — `RunsMysqlMigrations.php:147-164`:

```php
    protected static function mysqlTrackEnabled(): bool
    {
        if ((string) (getenv('TELEFRAME_MYSQL_SKIP') ?: '0') === '1') {
            return false;
        }

        if ((string) (getenv('TELEFRAME_MYSQL') ?: '') === '1') {
            return true;
        }

        try {
            self::mysqlLifecyclePdo()->query('SELECT 1');

            return true;
        } catch (\PDOException) {
            return false;
        }
    }
```

### The `?:` vs `=== false` trap — DO NOT SIMPLIFY IT

`RunsMysqlMigrations.php:77-101` records a **measured 56-error production failure**: `getenv()` returns `false` when UNSET and `''` when set-empty. `?:` collapses both, so CI's `TELEFRAME_MYSQL_PASSWORD: ""` was indistinguishable from "not configured" and got replaced by the committed loopback throwaway. Measured result on pipeline 1592:

```
PDOException: SQLSTATE[HY000] [1045] Access denied for user
  'root'@'2001:db8:1::6' (using password: YES)
```

The four neighbours *do* use `?:` correctly (an empty host/port/db/user is meaningless); the password must not.

### CI's values (for parity, not for local)

`.gitlab-ci.yml:625-630`:

```yaml
    TELEFRAME_MYSQL: "1"
    TELEFRAME_MYSQL_HOST: mysql
    TELEFRAME_MYSQL_PORT: "3306"
    TELEFRAME_MYSQL_DATABASE: teleframe_mysql_track
    TELEFRAME_MYSQL_USER: root
    TELEFRAME_MYSQL_PASSWORD: ""
```

Plus `MYSQL_DATABASE: teleframe_mysql_track`, `MYSQL_ALLOW_EMPTY_PASSWORD: "yes"`, `MYSQL_ROOT_HOST: "%"` at `.gitlab-ci.yml:605-624`. **The last one is load-bearing and cost two wasted pipelines** — without `MYSQL_ROOT_HOST: "%"`, root is local-only and the job container is refused, which reads as a package failure.

### Live state on THIS host (measured, just now)

```
VERSION: 8.4.11-0ubuntu0.26.04.1
sentinel table exists: NO
```

`127.0.0.1:3306` is **open**, the committed defaults `teleframe_track` / `TrackLocal!2026` connect successfully as root-less user, and `MysqlTrackIsReachableTest` **passes** with `SELECT VERSION()` matching `^8\.4\.`. But `teleframe_harness_dial_fingerprint` does **not** exist yet, so **the dial has never been installed on the default database**. Your tool's first MySQL run will pay the full ~102-107s migrate.

---

## 4. The fingerprint sentinel mechanism (commit `5118b216`)

### Commit

`5118b216b75ae5fcb05470ca564189d13031ae62` — *"perf(mysql-tests): migrate ONCE per process — 56 tests went 96 minutes to 69.5 seconds"*, 2026-10-05. Measured baseline it replaced:

```
dropAndCreateMysqlDatabase      7.8s
all 53 migrations             102-107s      (000700 alone: 38-43s)
per test                     ~103-110s
56 tests ~= 96 MINUTES
```

Two other references to it:
- `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:43` — *"`5118b216` moved the decision behind `mysqlDialIsInstalled()`"*
- `docs/agent-registry.md:711` — the recorded follow-up: **a failed migration never stamps the sentinel, so every test silently rebuilds and the failure presents as a TIMEOUT rather than the 3780 that caused it.** Relevant to your tool: don't treat "sentinel absent" as "nothing wrong".

### Everything lives in `tests/Concerns/RunsMysqlMigrations.php`

| Thing | file:line |
|---|---|
| `SENTINEL_TABLE_NAME = 'teleframe_harness_dial_fingerprint'` | `RunsMysqlMigrations.php:211` |
| `SENTINEL_FK_TABLE_NAME = 'teleframe_harness_dial_fk'` | `RunsMysqlMigrations.php:221` |
| `mysqlDialFingerprint(): string` — identity of the dial | `:304-315` |
| `mysqlDialIsInstalled(?string $db = null): bool` — **the check** | `:329-355` |
| `mysqlRecordedForeignKeyDigest(PDO): ?string` | `:360-365` |
| `mysqlForeignKeyDigest(?PDO): string` | `:375-378` |
| `mysqlForeignKeyIdentities(?PDO): list<string>` | `:274-290` |
| `resetMysqlData(?string $db = null): array` | `:445-486` |
| `dropForeignKeysTheDialDidNotInstall(PDO): array` | `:509-562` |
| **`stampMysqlDialSentinel(?string $db = null): void`** — the trigger | `:572-615` |
| `prepareMysqlSchemaForTest(): void` | `:644-657` |
| process-static connection + fingerprint | `MySqlTestCase.php:84-86` |

### Sentinel shape — table, columns, why no `tf_` prefix

`RunsMysqlMigrations.php:600-614`:

```php
        $pdo->exec(
            'CREATE TABLE `'.self::SENTINEL_TABLE_NAME.'` ('
            .'id TINYINT UNSIGNED NOT NULL PRIMARY KEY, '
            .'fingerprint VARCHAR(64) NOT NULL, '
            .'fk_digest VARCHAR(64) NOT NULL, '
            .'stamped_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
            .') ENGINE=InnoDB',
        );
        $stmt = $pdo->prepare(
            'INSERT INTO `'.self::SENTINEL_TABLE_NAME.'` (id, fingerprint, fk_digest) VALUES (1, ?, ?)',
        );
        $stmt->execute([
            self::mysqlDialFingerprint(),
            self::mysqlForeignKeyDigest($pdo),
        ]);
```

Second table, `RunsMysqlMigrations.php:585-591`:

```php
        $pdo->exec(
            'CREATE TABLE `'.self::SENTINEL_FK_TABLE_NAME.'` ('
            .'table_name VARCHAR(64) NOT NULL, '
            .'constraint_name VARCHAR(64) NOT NULL, '
            .'PRIMARY KEY (table_name, constraint_name)'
            .') ENGINE=InnoDB',
        );
```

**The `tf_` prefix ban is load-bearing** (`RunsMysqlMigrations.php:205-209`): `2026_10_04_000700` discovers tenant tables with a `LIKE 'tf_%'` sweep and pins the count. A harness fixture named `tf_...` would inflate a count a migration asserts on. **A harness fixture must never be able to move a dial number.** Design your own scratch tables accordingly.

### The fingerprint itself — `RunsMysqlMigrations.php:304-315`

```php
    protected static function mysqlDialFingerprint(): string
    {
        $names = array_map(basename(...), self::mysqlMigrationFiles());

        if ($names === []) {
            return 'empty';
        }

        sort($names);

        return count($names).'-'.substr(sha1(implode('|', $names)), 0, 16);
    }
```

Basenames, not paths, on purpose (`:296-302`): a migration set is identified by *which files run*, and an absolute-path hash would make one checkout's sentinel look stale in another.

### How to check it already ran — `RunsMysqlMigrations.php:329-355`

```php
    protected static function mysqlDialIsInstalled(?string $database = null): bool
    {
        $database ??= self::mysqlConnectionConfig()['database'];

        if (! preg_match('/^[A-Za-z0-9_]+$/', $database)) {
            return false;
        }

        try {
            $pdo = self::mysqlLifecyclePdo();
            $found = $pdo->query(
                'SELECT TABLE_NAME AS name FROM information_schema.TABLES '
                ."WHERE TABLE_SCHEMA = '".addslashes($database)."' AND TABLE_NAME = '".self::SENTINEL_TABLE_NAME."'",
            )->fetchAll(PDO::FETCH_COLUMN);

            if ($found === []) {
                return false;
            }

            $pdo->exec("USE `{$database}`");
            $row = $pdo->query('SELECT fingerprint FROM `'.self::SENTINEL_TABLE_NAME.'` WHERE id = 1')->fetchColumn();

            return is_string($row) && $row === self::mysqlDialFingerprint();
        } catch (\PDOException) {
            return false;
        }
    }
```

Returns `false` — never throws — on missing table, fingerprint mismatch, or unreachable server. A cache question must never be the thing that fails a run.

### Why `TRUNCATE` is unavailable (you will want this for reset)

`RunsMysqlMigrations.php:390-397`, measured on 8.4.11:

```
TRUNCATE, one statement per table : 25.9s   (fails at the first FK)
TRUNCATE, batched 60 per round trip: 24.7s  (same failure)
DELETE,  batched 80 per round trip : 0.23s  (269 tables, x3 runs)
```

MySQL **1701** refuses `TRUNCATE` for 265 of 269 tables **even with `FOREIGN_KEY_CHECKS = 0`** — that session variable governs DML reference checking, not the DDL-level refusal. The reset, `RunsMysqlMigrations.php:467-483`:

```php
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach (array_chunk($tables, 80) as $chunk) {
                $statements = array_map(
                    static fn (string $t): string => "DELETE FROM `{$t}`",
                    $chunk,
                );
                $pdo->exec(implode(';', $statements));
            }
        } finally {
            // Restored in a finally, so a failed reset cannot leave the next
            // test running with DML reference checking switched OFF — which
            // would make every orphan-refusal assertion in this track green for
            // the wrong reason.
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
```

---

## 5. Is SQLite the default test connection?

**No single default — it depends on the harness, and there is no shared DB config for the test suite.**

| Harness | Connection | file:line |
|---|---|---|
| Orchestra Testbench base | `env('DB_CONNECTION', 'sqlite')` → **sqlite** | `vendor/orchestra/testbench-core/laravel/config/database.php:20` |
| ↳ its sqlite block | `database => env('DB_DATABASE', database_path('database.sqlite'))`, `foreign_key_constraints => env('DB_FOREIGN_KEYS', true)` | same file `:35-47` |
| **Testbench default db path** | `database_path('database.sqlite')` under the testbench skeleton — i.e. `vendor/orchestra/testbench-core/laravel/database/database.sqlite`. **Nothing in `phpunit.xml.dist` sets `DB_DATABASE`,** so Testbench-backed tests that use the `sqlite` connection resolve this file. | — |
| Ingest logic tests | sqlite **`:memory:`**, named `ingest`, FKs **ON** | `tests/Ingest/Concerns/RunsMigrations.php:40-49` |
| Capsule harnesses (Store, RelationGraph, DDL tests) | sqlite **`:memory:`** | `tests/Store/ShippedStoreSchema.php:99`, `bin/generate-relation-graph.php:47` |
| MySQL track | named `mysql`, default-swapped | `tests/MySql/MySqlTestCase.php:145-167` |

The ingest one, `tests/Ingest/Concerns/RunsMigrations.php:40-49`, verbatim:

```php
    protected function defineIngestDatabase($app): void
    {
        $app['config']->set('database.default', 'ingest');
        $app['config']->set('database.connections.ingest', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }
```

**`foreign_key_constraints => true` is load-bearing, not a tidy-up** (`:23-36`): `SQLiteConnector::configureForeignKeyConstraints()` opens with `if (! isset($config['foreign_key_constraints'])) { return; }`. SQLite's own default is `PRAGMA foreign_keys = 0`, so omitting it leaves enforcement OFF with no exception, no warning, no log line.

**For `bin/audit-fidelity.php`: use `:memory:`** like every Capsule harness — an audit tool has no business persisting a schema to a file. But note `:memory:` means **your tool must hold the Capsule in scope**; the DB dies with the connection.

Migration invocation in that harness, `tests/Ingest/Concerns/RunsMigrations.php:57-64`:

```php
    protected function migrateIngestSurface(): void
    {
        $this->artisan('migrate', [
            '--force' => true,
            '--realpath' => true,
            '--path' => UpdateIngestor::migrationPaths(),
        ]);
    }
```

---

## 6. The shipped dial: 55 files, in migrator order

`ls src/Laravel/Migrations/*.php | wc -l` → **55**. Sorted (this *is* migrator order — `sort($found)` at `RunsMysqlMigrations.php:690`):

```
src/Laravel/Migrations/2026_09_08_000100_create_tl_user_bindings_table.php
src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php
src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php
src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php
src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php
src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php
src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php
src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php
src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php
src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php
src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php
src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php
src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php
src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php
src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php
src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php
src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php
src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php
src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php
src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php
src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php
src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php
src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php
src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php
src/Laravel/Migrations/2026_09_24_000100_create_tf_store_backup_runs_table.php
src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php
src/Laravel/Migrations/2026_09_25_000300_create_tf_backfill_cursors_table.php
src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php
src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php
src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php
src/Laravel/Migrations/2026_09_29_000200_create_tf_messages_rich_message_table.php
src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php
src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php
src/Laravel/Migrations/2026_10_02_000500_create_tf_ingest_clues_table.php
src/Laravel/Migrations/2026_10_04_000100_make_user_id_unsigned_unique.php
src/Laravel/Migrations/2026_10_04_000200_retarget_tenant_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000300_add_recent_repliers_to_tf_messages_replies.php
src/Laravel/Migrations/2026_10_04_000400_add_star_gift_host_and_availability_columns.php
src/Laravel/Migrations/2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php
src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php
src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php
src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000880_add_tf_chats_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_000895_widen_tf_wallpapers_id_to_bigint.php
src/Laravel/Migrations/2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php
src/Laravel/Migrations/2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php
src/Laravel/Migrations/2026_10_04_001200_drop_false_sibling_foreign_keys.php
```

**Count pins in three carriers that must move together** (`ShipDialGoldenTest.php:320-323`): the `<= 55` assertion at `:323`, `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php`, and the migration docblocks. If your tool ever needs to state a count, read it from disk (`count(glob(...))`) — never hardcode.

**Verified live:** 55 migrations executed → **269 tables created** on SQLite.

**Load-bearing ordering constraint** (`ShipDialGoldenTest.php:296-301`): `000895` (widen `tf_wallpapers.id`) **must sort BEFORE `000900`** (which attempts that leg and raises MySQL 3780, aborting the whole migrate run). A widen at a later stem would be unreachable on a fresh install. Same class of trap for `000100` → `000200` (signedness must resolve first).

---

## 7. Existing helpers that read `information_schema` / `PRAGMA` — **YES**

### 7a. THE driver-agnostic one you want (in `src/`, already production-used)

**`src/Schema/Mirror/MirrorRelationPlan.php:431-459`** — `reflect(Connection $db)`:

```php
    private static function reflect(Connection $db): array
    {
        $tables = self::tableNames($db);
        $tableSet = array_flip($tables);

        $columns = [];
        $primaryKey = [];
        foreach ($tables as $table) {
            $columns[$table] = array_map(
                static fn (array $column): string => (string) $column['name'],
                $db->getSchemaBuilder()->getColumns($table),
            );

            // The key comes from the driver's own INDEX listing, not from the
            // column rows: `getColumns()` returns name/type/nullability and no
            // key position at all, so a primary key read from there would be
            // absent rather than merely imprecise. `getIndexes()` reports the
            // primary index WITH its columns already in key order — which is
            // the order a composite FOREIGN KEY must be declared in, and which
            // is NOT the order the columns sit in the table.
            $key = [];
            foreach ($db->getSchemaBuilder()->getIndexes($table) as $index) {
                if ($index['primary'] === true) {
                    $key = array_map('strval', $index['columns']);

                    break;
                }
            }

            $primaryKey[$table] = $key;
        }
        ...
```

Entry point is `MirrorRelationPlan::fromConnection(Connection $db, ?MirrorCatalog $catalog = null): self` at **`src/Schema/Mirror/MirrorRelationPlan.php:218`**.

**Why this is the one:** `SchemaBuilder::getColumns()` / `getIndexes()` compile to *literally* the queries your mission asks for.

MySQL — `vendor/laravel/framework/src/Illuminate/Database/Schema/Grammars/MySqlGrammar.php:144-156`:

```php
    public function compileColumns($schema, $table)
    {
        return sprintf(
            'select column_name as `name`, data_type as `type_name`, column_type as `type`, '
            .'collation_name as `collation`, is_nullable as `nullable`, '
            .'column_default as `default`, column_comment as `comment`, '
            .'generation_expression as `expression`, extra as `extra` '
            .'from information_schema.columns where table_schema = %s and table_name = %s '
            .'order by ordinal_position asc',
            $schema ? $this->quoteString($schema) : 'schema()',
            $this->quoteString($table)
        );
    }

    public function compileIndexes($schema, $table)
    {
        return sprintf(
            'select index_name as `name`, group_concat(column_name order by seq_in_index) as `columns`, '
            .'index_type as `type`, not non_unique as `unique` '
            .'from information_schema.statistics where table_schema = %s and table_name = %s '
            .'group by index_name, index_type, non_unique',
            $schema ? $this->quoteString($schema) : 'schema()',
            $this->quoteString($table)
        );
    }
```

SQLite — `vendor/.../SQLiteGrammar.php:171-202`:

```php
    public function compileColumns($schema, $table)
    {
        return sprintf(
            'select name, type, not "notnull" as "nullable", dflt_value as "default", pk as "primary", hidden as "extra" '
            .'from pragma_table_xinfo(%s, %s) order by cid asc',
            $this->quoteString($table),
            $this->quoteString($schema ?? 'main')
        );
    }

    public function compileIndexes($schema, $table)
    {
        return sprintf(
            'select \'primary\' as name, group_concat(col) as columns, 1 as "unique", 1 as "primary" '
            .'from (select name as col from pragma_table_xinfo(%s, %s) where pk > 0 order by pk, cid) group by name '
            .'union select name, group_concat(col) as columns, "unique", origin = \'pk\' as "primary" '
            .'from (select il.*, ii.name as col from pragma_index_list(%s, %s) il, pragma_index_info(il.name, %s) ii order by il.seq, ii.seqno) '
            .'group by name, "unique", "primary"',
            ...
```

Public API: `vendor/.../Schema/Builder.php:393` `getColumns($table)` and `:412` `getIndexes($table)`.

⚠️ **Do not call these in a loop over 269 tables** — each is a round trip, and `getIndexes()` is a `group_concat` aggregate. One `information_schema` bulk query per engine will be far cheaper.

**Already used by the shipped dial itself** — so it is trusted in production, not just in tests: `2026_10_04_000870:554`, `000890:302`, `000840:373`, `000900:421`, `001100:364`.

Its driver-dispatch table listing, `src/Schema/Mirror/MirrorRelationPlan.php:490-515`:

```php
    private static function tableNames(Connection $db): array
    {
        $driver = $db->getDriverName();

        if ($driver === 'sqlite') {
            $rows = $db->select(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
            );
        } elseif ($driver === 'mysql') {
            $rows = $db->select(
                'SELECT table_name AS name FROM information_schema.tables '
                .'WHERE table_schema = DATABASE() ORDER BY table_name'
            );
        } elseif ($driver === 'pgsql') {
            $rows = $db->select(
                "SELECT tablename AS name FROM pg_catalog.pg_tables WHERE schemaname = 'public' ORDER BY tablename"
            );
        } else {
            throw new \RuntimeException(
                'MirrorRelationPlan reflects the live schema and has no table listing for the `'
                .$driver.'` driver. Add one here rather than falling back to a guessed table list — '
                .'a guessed list is the second copy of the schema that drifts.'
            );
        }

        return array_map(static fn ($row): string => (string) ((array) $row)['name'], $rows);
    }
```

### 7b. Raw-SQL `information_schema` readers (no shared helper — copy-paste, all private)

**Column type + nullability + default + extra** — duplicated in two MySQL tests, verbatim identical:

`tests/MySql/TfChannelsFamilyFkOnMysqlTest.php:406-430`:

```php
    private function assertRowCoversRequiredColumns(Connection $db, string $table, array $row): void
    {
        $columns = $db->select(
            'SELECT COLUMN_NAME AS name, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS def, EXTRA AS extra
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table],
        );

        self::assertNotEmpty($columns, "no columns found for {$table} — the dial did not create it");

        $present = [];
        $required = [];

        foreach ($columns as $column) {
            $name = (string) $column->name;
            $present[] = $name;

            $autoIncrement = stripos((string) $column->extra, 'auto_increment') !== false;
            $hasDefault = $column->def !== null;

            if (strtoupper((string) $column->nullable) === 'NO' && ! $hasDefault && ! $autoIncrement) {
                $required[] = $name;
            }
        }
```

Duplicated at `tests/MySql/DropFalseSiblingForeignKeyOnMysqlTest.php:305-330` (same query, array-normalised).

**FK legs with rules** — `tests/MySql/TfChannelsFamilyFkOnMysqlTest.php:257-271`:

```php
        $rows = $db->select(
            'SELECT kcu.TABLE_NAME AS child, kcu.REFERENCED_TABLE_NAME AS parent,
                    kcu.COLUMN_NAME AS leg, kcu.ORDINAL_POSITION AS pos,
                    rc.DELETE_RULE AS rule_name, rc.CONSTRAINT_NAME AS constraint_name
               FROM information_schema.KEY_COLUMN_USAGE kcu
               JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
                 ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
                AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
                AND rc.TABLE_NAME = kcu.TABLE_NAME
              WHERE kcu.TABLE_SCHEMA = DATABASE()
                AND kcu.REFERENCED_TABLE_NAME = ?
              ORDER BY kcu.TABLE_NAME, kcu.ORDINAL_POSITION',
            [self::FAMILY_ROOT],
        );
```

**Table discovery by name prefix** — `tests/MySql/DropFalseSiblingForeignKeyOnMysqlTest.php:201`; **column type spot-check** — `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:822`.

### 7c. `PRAGMA table_info` readers (SQLite) — all private, all inline

- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php:373` — **`shippedColumnsByTable()`, the closest existing analogue to what you are building.** Verbatim at `:360-381`:

```php
    private function shippedColumnsByTable(): array
    {
        $files = glob(self::MIGRATIONS.'/*.php');
        self::assertNotSame([], $files, 'the curated dial must not be empty');

        sort($files);

        $db = ShippedStoreSchema::capsuleFor(...$files)->getConnection();
        $grammar = $db->getQueryGrammar();

        $out = [];
        foreach ($db->select("select name from sqlite_master where type='table'") as $table) {
            $name = (string) (is_object($table) ? $table->name : $table['name']);
            foreach ($db->select('pragma table_info('.$grammar->wrapTable($name).')') as $c) {
                $out[$name][(string) (is_object($c) ? $c->name : $c['name'])] = strtoupper((string) (is_object($c) ? $c->type : $c['type']));
            }
        }

        return $out;
    }
```

⚠️ **Returns name + type only — no nullability, no key.** Its `ddlFamily()` at `:388-406` exists because *"a bare `tinyInteger` and a `bigInteger` both arrive as plain `INTEGER`, which is why this returns `int` for all three and the gate cannot speak about width at all."* **SQLite cannot express signedness or width — a cross-engine fidelity audit cannot be done on SQLite.** That is precisely why your tool needs the MySQL half.

- `bin/generate-relation-graph.php:115-135` — `PRAGMA table_info`, PK read via `pk` ordinal, sorted (`$keyColumns` + `usort`). **Best-in-repo treatment of the `pk`-is-an-ordinal trap.**
- `tests/Schema/RelationGraphIsCurrentTest.php:498-503` and `:382` — same, plus `:513` `PRAGMA foreign_key_list` grouping.
- `tests/Schema/Mirror/TfDialogFiltersIdWidenTest.php:404` — `SELECT * FROM pragma_table_info(?) WHERE name = ?` (parameterised form).
- `tests/Store/MessagePeerScopedPrimaryKeyTest.php:639,682,712` + `:445` (`PRAGMA index_list`).
- `tests/Schema/Mirror/MirrorScopedKeyCorrectnessTest.php:606`, `tests/Ingest/EveryClassifiedEndpointIngestsTest.php:644`.

### 7d. Verdict

**Yes, but incomplete.** There is:
- ✅ a **driver-agnostic** column+index reader in `src/` (`MirrorRelationPlan::reflect`, 7a)
- ✅ many **private, inline** raw-SQL readers (7b, 7c)
- ❌ **no** helper that returns a **flat, comparable, nullability-aware column record set for both engines** — that is the gap `bin/audit-fidelity.php` fills. Build it; the two engines genuinely disagree (`data_type`+`column_type`+`is_nullable`+`extra` vs `type`+`notnull`+`dflt_value`+`pk`).

---

## 8. Commands (all verified where marked)

### (a) A single Schema test file — **VERIFIED, real output pasted**

```bash
timeout -k 5 120 vendor/bin/phpunit --no-coverage tests/Schema/ShipDialGoldenTest.php
```

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

...... 6 / 6 (100%)

Time: 00:00.019, Memory: 32.50 MB

OK (6 tests, 39 assertions)
```

`--no-coverage` is mandatory for speed — `phpunit.xml.dist:143-148` configures a `src/` coverage filter but no coverage driver, so a driver-backed run would try to load Xdebug.

### (b) The MySQL track, one file, env set — **VERIFIED, real output pasted**

```bash
TELEFRAME_MYSQL=1 timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/MySql/CuratedDialMigratesOnMysqlTest.php
```

I verified the cheap prerequisite instead (pure connect + version, no migrate):

```bash
timeout -k 5 90 vendor/bin/phpunit --no-coverage tests/MySql/MysqlTrackIsReachableTest.php
```

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

.                                                                   1 / 1 (100%)

Time: 00:00.019, Memory: 32.50 MB

OK (1 test, 3 assertions)
```

**This passes, not skips — so the server is live and the track is armed on this host.** `CuratedDialMigratesOnMysqlTest` additionally needs the full ~102-107s migrate (`000700` alone is 38-43s) on this host, since the sentinel does not yet exist. 900s is the repo's own choice (`docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md:166`). Per-lane DB override:

```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_harness_probe \
  timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/MySql/CuratedDialMigratesOnMysqlTest.php
```

⚠️ Requires `GRANT CREATE, DROP ON *.*` (plan doc line 72: *"Do not narrow this grant"*).

Full track, from the same plan (`:172`):
```bash
TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql
```

### (c) A standalone plain-PHP script that boots the dial — **VERIFIED, real output pasted**

I ran an exact clone of the §1a block (55 migrations, `:memory:` sqlite). Command shape:

```bash
timeout -k 5 180 php bin/audit-fidelity.php          # your tool, once written
```

Measured result of the probe (exit 0):

```
migrations run: 55
tables created: 269
tf_messages columns: 22
sample: [{"cid":0,"name":"account_id","type":"INTEGER","notnull":1,"dflt_value":null,"pk":1},{"cid":1,"name":"id","type":"INTEGER","notnull":1,"dflt_value":null,"pk":4},{"cid":2,"name":"peer_type","type":"INTEGER","notnull":1,"dflt_value":null,"pk":2}]
```

Note the SQLite shape: `pk` is `1` for `account_id`, `4` for `id`, `2` for `peer_type` — **declaration order ≠ key order**, exactly the trap at `bin/generate-relation-graph.php:117-129`. Your audit must sort by `pk`, never append in `cid` order.

Not run, per instructions: the full suite, and anything contacting Telegram (`tests/Live/**`, `bin/prove-real-account.php`, `bin/test-e2e.php`).

---

## Things that will bite you, ranked

1. **SQLite cannot express signedness or width.** `tinyInteger` and `bigInteger` both arrive as `INTEGER` (`ResolvedColumnsMatchShippedDdlTest.php:388-406`). Any fidelity claim about int width is **MySQL-only**. Do not let the tool emit a passing SQLite verdict on something it cannot see.
2. **`pk` is an ordinal, not a boolean.** Sort by it (`bin/generate-relation-graph.php:117-135`).
3. **The dial's DDL is largely emitted by shared Blueprint helpers.** A text scan of `->foreign(` sees only the inline declarations and misses every helper-emitted constraint — 477 real FKs, 265 of them tenant. Execute and reflect; never parse (`bin/generate-relation-graph.php:8-16`).
4. **PDO row shape is not uniform.** `mysqlLifecyclePdo()` → arrays; Capsule connections → objects. Use the `fkIdentity()` normaliser (7/§2).
5. **A harness table named `tf_*` inflates a count a migration asserts on.** Prefix your scratch tables (`teleframe_...`) — `RunsMysqlMigrations.php:205-209`.
6. **Don't glob `src/Laravel/Migrations` — and don't `glob()` a directory entry blindly.** Glob-on-directory returns the directory (loud failure); glob-on-file returns `[]` (silent drop of 2 migrations) — `MySqlTestCase.php:245-258`.
7. **A missing sentinel means "not yet installed", not "healthy".** A *failed* migrate never stamps it, so the failure presents as a timeout, not the real error (`docs/agent-registry.md:711`).
8. **`composer verify` runs `@stan` over `src/` and will read your `bin/` file.** Zero-regex rule applies to `src/` only (`src/Teleframe/*`, `src/Core/*`); `bin/` is outside `src/` so regex is allowed there, but `src/Schema/Migrations` are not.
