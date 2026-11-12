READ-ONLY investigation in the PHP repo at /home/me/Documents/projects/teleframe.

HARD RULES (violating these is a failure):
- NEVER edit, create, write, stage, commit, revert, stash or checkout ANY file in the repo. Read only.
- NEVER run migrations or `php artisan teleframe:*`.
- NEVER open a network connection. NEVER connect to any DB.
- Bound EVERY command with `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure — report it.
- Scratch in /tmp ONLY.
- Do NOT touch the working tree.
- Never assert an API or DB behaviour from memory. If you did not read it in vendor source or in a repo file, say UNVERIFIED.

YOUR SLICE: driver support + what Laravel 13.31.0 actually exposes for detecting "row was created vs row was updated".

DELIVERABLE 5 — DRIVER SUPPORT:
- Read /home/me/Documents/projects/teleframe/composer.json in full. Quote the `require` and `suggest` blocks VERBATIM with line numbers.
- Read /home/me/Documents/projects/teleframe/src/Laravel/config/*.php (app.php, teleframe.php etc) looking for a `driver`/`connection` matrix. Quote anything driver-related with file:line.
- Read /home/me/Documents/projects/teleframe/.github/workflows/db-tracks.yml in full and quote it VERBATIM with line numbers, especially which DB services/matrix entries CI exercises.
- Grep the repo (src/, tests/, docs/, ci/) for driver names: `pgsql`, `postgres`, `mysql`, `mariadb`, `sqlite`, `SQLite`, `MySql`, `Postgres`. Report the file:line of each hit that establishes support or exclusion, with a one-line quote.
- Answer plainly: is SQLite in the supported set? Postgres? MySQL/MariaDB? Which are exercised in CI? Every claim needs file:line.

DELIVERABLE 6 — PORTABLE INSERTED-SIGNAL:
Laravel is at /home/me/Documents/projects/teleframe/vendor/laravel/framework/. First confirm the installed version (read vendor/composer/installed.json or the CHANGELOG of the framework, or check the framework composer.json) and quote it.

For EACH of these candidate mechanisms, (a) find and QUOTE VERBATIM the vendor source in vendor/laravel/framework/ that shows what Laravel exposes, with vendor file:line, and (b) state plainly whether it works on ALL shipped drivers WITHOUT a driver-specific branch:

1. Postgres `xmax = 0` on the returned tuple (requires RETURNING or a re-SELECT). Does Laravel's Grammar expose a way to get RETURNING for an upsert? Look at vendor/laravel/framework/src/Illuminate/Database/Query/Grammars/PostgresGrammar.php compileUpsert, and Connection/QueryBuilder upsert(). Quote compileUpsert for every driver grammar present.
2. MySQL `ROW_COUNT()` / affected-rows semantics with `ON DUPLICATE KEY UPDATE` (1=insert, 2=update, 0=no-change). Look at vendor/laravel/framework/src/Illuminate/Database/Query/Processors/MySqlProcessor.php — what does processUpsert / any affected-rows method do? Is there any public API to read affected rows? Check vendor/laravel/framework/src/Illuminate/Database/Connection.php for affectedRows / cursor / raw / select and any method exposing last insert affected count.
3. SQLite `changes()` after an upsert. Look at vendor/laravel/framework/src/Illuminate/Database/Query/Processors/SQLiteProcessor.php and vendor/laravel/framework/src/Illuminate/Database/SQLiteConnection.php. What does processUpsert do? Is there any public affected-rows API?
4. `insertOrIgnore()` — read vendor/laravel/framework/src/Illuminate/Database/Query/Builder.php insertOrIgnore and insert(), and the grammars' compileInsertOrIgnore. Does it return a count? Does it support RETURNING on postgres?
5. A separate SELECT-then-INSERT (check-then-act / TOC-TOU) — what does Laravel give you for a prior existence probe? Quote exists() / first() / value() signatures from vendor/laravel/framework/src/Illuminate/Database/Query/Builder.php with line numbers.

Then give a synthesized answer: across the shipped drivers, is there ANY portable signal that distinguishes "row created" from "row updated" WITHOUT a driver-specific branch? Name which mechanism works on which driver and cite vendor file:line for each.

CRITICAL: every claim needs a file:line. Quote vendor source verbatim. If you did not read it, say UNVERIFIED. Do not write any files. Return your findings as markdown in your final message.

I'll start by reading the key files in parallel.

Now the CI workflow and the framework version.

Laravel v13.31.0 confirmed. Now driver grep + config, in parallel.

Now the test harness DB config + the vendor grammar sources.

Now reading the vendor grammar + processor sources.

Key finding: `insertOrIgnoreReturning` exists (new in 13.x). Let me read the Builder + Grammar + Processor bodies.

Critical: `Processor.php` has **no** `processUpsert`. Let me verify across all processors and read Connection.php.

Now the existence-probe APIs and the driver-name hits in the repo.

Let me verify the remaining config driver lines and the Eloquent `returning` exposure.

One more: the Eloquent model-level duplicate-id path (Laravel 13.31 has this).

Read-only investigation complete. No files touched; all commands bounded with `timeout -k 5`; no network, no DB, no artisan.

---

# DELIVERABLE 5 — DRIVER SUPPORT

## 5.1 `composer.json` — `require` and `suggest`, VERBATIM

`/home/me/Documents/projects/teleframe/composer.json` lines 25–65:

```json
25:     "require": {
26:         "php": "^8.3",
27:         "ext-bcmath": "*",
28:         "ext-dom": "*",
29:         "ext-fileinfo": "*",
30:         "ext-gmp": "*",
31:         "ext-hash": "*",
32:         "ext-intl": "*",
33:         "ext-json": "*",
34:         "ext-libxml": "*",
35:         "ext-mbstring": "*",
36:         "ext-openssl": "*",
37:         "ext-pdo": "*",
38:         "ext-sodium": "*",
39:         "ext-zlib": "*",
40:         "centrifugal/phpcent": "^6.0",
41:         "laravel/framework": "^13.0",
42:         "phpseclib/phpseclib": "^3.0",
43:         "psr/log": "^3.0",
44:         "spatie/laravel-data": "^4.0",
45:         "temporal/sdk": "^2.19",
46:         "vlucas/phpdotenv": "^5.6"
47:     },
48:     "require-dev": {
49:         "aws/aws-sdk-php": "^3.395",
50:         "chillerlan/php-qrcode": "^6.0",
51:         "fakerphp/faker": "^1.23",
52:         "laravel/pint": "^1.13",
53:         "mockery/mockery": "^1.6",
54:         "nunomaduro/collision": "^8.0",
55:         "orchestra/testbench": "^10.0 || ^11.0",
56:         "phpstan/phpstan": "^1.10 || ^2.0",
57:         "phpunit/phpunit": "^12.0",
58:         "predis/predis": "^3.6",
59:         "spatie/laravel-ignition": "^2.4",
60:         "spaze/phpstan-disallowed-calls": "^4.14"
61:     },
62:     "suggest": {
63:         "ext-amqp": "Pecl AMQP - required by the tstore and notify RabbitMQ queue drivers. Without it those two drivers refuse to arm.",
64:         "predis/predis": "Optional: faster bus/queue throughput. The package runs fully without it via the memory implementations."
65:     },
```

**Load-bearing observation:** the `require` block names **`ext-pdo` only** — no `ext-pdo_pgsql`, no `ext-pdo_mysql`, no `ext-pdo_sqlite`. The package therefore *declares* no driver extension requirement at all. Confirmed independently by `db-tracks.yml:441`: *"composer.json requires no ext-*mysql*"* and `db-tracks.yml:639`: *"composer.json requires no ext-mysql"*.

The `suggest` block mentions **no database driver either** — only `ext-amqp` and `predis/predis`.

## 5.2 `src/Laravel/config/*.php` — driver/connection matrix

There is **no database `driver`/`connection` matrix in the config layer.** The five files are `app.php`, `notify.php`, `passport.php`, `store-backup.php`, `teleframe.php`. Every `driver` key in them is a **queue/vault/transport** driver, not a DB driver:

| file:line | quote | what it actually selects |
|---|---|---|
| `src/Laravel/config/store-backup.php:191` | `'driver' => env('TELEFRAME_STORE_BACKUP_DB_DRIVER', ''),` | backup **dumper** engine |
| `src/Laravel/config/store-backup.php:18` | `\| Runtime posture: DB credentials are env-at-run ONLY (MYSQL_PWD /` | dump credential posture |
| `src/Laravel/config/store-backup.php:226` | `sync|amqp — the upload queue driver the BACKUP runs on; reuses the` | upload queue |
| `src/Laravel/config/teleframe.php:436` | `\| - driver: 'telegram' (DEFAULT) is the only DURABLE driver. 'memory' is` | vault transport |
| `src/Laravel/config/teleframe.php:461` | `'driver' => env('TELEFRAME_BACKUP_DRIVER', 'telegram'),` | vault transport |
| `src/Laravel/config/teleframe.php:352` | `'connection' => 'default',` | **explicitly INERT** — see below |
| `src/Laravel/config/teleframe.php:352-354` | `// INERT — read by nothing. The Redis driver is the HOST's own redis`<br>`// service; setting TELEFRAME_REDIS changes no driver anywhere.` | reads as inert |
| `src/Laravel/config/notify.php:184` | `\|   'laravel' — force the host-queue driver (loud if unavailable).` | queue driver |
| `src/Laravel/config/notify.php:193` | `\| What the resolved driver IS: 'teleframe:notify work' prints it…` | queue driver |

**The only DB-driver matrix in the package is a hard-coded pair, not config-driven.** `src/Laravel/StoreBackupServiceProvider.php:134-148`:

```php
134:             if ($driver === 'mysql') {
135:                 return new MysqlDumper;
136:             }
138:             if ($driver === 'pgsql') {
139:                 return new PostgresDumper;
140:             }
147:                         'no database driver configured — set teleframe.store.backup.database.driver to mysql|pgsql '
```

and `src/Teleframe/Store/Backup/DatabaseTarget.php:39` — `public readonly string $driver,        // 'mysql' | 'pgsql'`

and `src/Teleframe/Store/Backup/DatabaseRestorer.php:339` — `throw new BackupException("restore does not support database driver '{$driver}' (mysql|pgsql).");`

**Conclusion for the backup/restore subsystem: `mysql|pgsql` only. SQLite is explicitly excluded there.** But this is the *backup dumper*, not the schema/truth layer — do not read it as the package's DB support matrix.

## 5.3 `.github/workflows/db-tracks.yml` — VERBATIM (729 lines, full read)

The file is 729 lines. Verbatim structure with every CI-material line (the rest is a 90-line header of WHY-comments plus inlined GitLab ports):

```yaml
 1: # ─────────────────────────────────────────────────────────────────────────────
  2: # db-tracks.yml — the PostgreSQL and MySQL verification tracks, ported from
  3: # GitLab CI to GitHub Actions. ...
 91: name: db-tracks
103: concurrency:
104:   group: ${{ github.workflow }}-${{ github.ref }}
105:   cancel-in-progress: true
114: on:
115:   push:
116:   pull_request:
117:   workflow_dispatch:
122: permissions:
123:   contents: read
129: defaults:
130:   run:
131:     shell: bash
133: jobs:
153:   pg-tests:
154:     name: pg-tests (postgres:17)
155:     runs-on: ubuntu-latest
163:     timeout-minutes: 30
164:     container: php:8.4-cli
165:     services:
166:       postgres:
167:         image: postgres:17
168:         env:
169:           POSTGRES_DB: teleproto_night_test
170:           POSTGRES_USER: me
171:           POSTGRES_PASSWORD: telegram
180:         options: >-
181:           --health-cmd "pg_isready -U me -d teleproto_night_test"
182:           --health-interval 10s
183:           --health-timeout 5s
184:           --health-retries 12
185:         ports:
188:           - 5432:5432
189:     env:
191:       POSTGRES_DB: teleproto_night_test
192:       POSTGRES_USER: me
193:       POSTGRES_PASSWORD: telegram
194:       TELEFRAME_PG: "1"
195:       TELEFRAME_PG_HOST: postgres
196:       TELEFRAME_PG_PORT: "5432"
197:       TELEFRAME_PG_DATABASE: teleproto_night_test
198:       TELEFRAME_PG_USER: me
199:       TELEFRAME_PG_PASSWORD: telegram
209:       COMPOSER_PROCESS_TIMEOUT: "3600"
213:       COMPOSER_ALLOW_SUPERUSER: "1"
219:       COMPOSER_CACHE_DIR: /root/.composer/cache
220:     steps:
233:       - name: Apt build deps + PHP extensions + composer (was .php-setup)
256:           docker-php-ext-install bcmath gmp zip pdo_pgsql sockets intl >/dev/null
261:           printf "memory_limit=1G\n" > /usr/local/etc/php/conf.d/ci-memory.ini
290:       - name: Checkout (FULL history — see the fetch-depth comment)
291:         uses: actions/checkout@v4
292:         with:
293:           fetch-depth: 0
303:       - name: Assert the clone is NOT shallow (a disabled gate must fail loudly)
342:       - name: Composer cache (project-namespaced, lockfile-keyed, NOT ref-keyed)
351:       - name: composer validate + install
387:       - name: Fence — wait for postgres to accept an AUTHENTICATED connection
392:             $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s",
415:       - name: PHPUnit — the PostgreSQL track
416:         run: vendor/bin/phpunit tests/Pg
487:   mysql-tests:
488:     name: mysql-tests (mysql:8.4)
489:     runs-on: ubuntu-latest
502:     timeout-minutes: 30
503:     container: php:8.4-cli
504:     services:
505:       mysql:
506:         image: mysql:8.4
507:         env:
515:           MYSQL_ALLOW_EMPTY_PASSWORD: "yes"
516:           MYSQL_ROOT_HOST: "%"
536:           MYSQL_DATABASE: teleframe_mysql_track
543:         options: >-
544:           --health-cmd "mysqladmin ping --host=127.0.0.1 --user=root"
545:           --health-interval 10s
546:           --health-timeout 5s
547:           --health-retries 30
548:         ports:
549:           - 3306:3306
550:     env:
552:       TELEFRAME_MYSQL: "1"
553:       TELEFRAME_MYSQL_HOST: mysql
554:       TELEFRAME_MYSQL_PORT: "3306"
555:       TELEFRAME_MYSQL_DATABASE: teleframe_mysql_track
556:       TELEFRAME_MYSQL_USER: root
557:       TELEFRAME_MYSQL_PASSWORD: ""
568:       - name: Apt build deps + PHP extensions + composer (was .php-setup)
588:           docker-php-ext-install bcmath gmp zip pdo_pgsql sockets intl >/dev/null
604:       - name: Checkout (FULL history — see the fetch-depth comment)
612:       - name: Assert the clone is NOT shallow (a disabled gate must fail loudly)
629:       - name: Composer cache (project-namespaced, lockfile-keyed, NOT ref-keyed)
643:       - name: pdo_mysql + driver proof, then composer validate + install
646:           docker-php-ext-install pdo_mysql >/dev/null
647:           php -r 'print_r(PDO::getAvailableDrivers());'
684:       - name: Fence — wait for mysql to accept an AUTHENTICATED connection
689:             $dsn = sprintf("mysql:host=%s;port=%s;dbname=%s",
728:       - name: PHPUnit — the MySQL track
729:         run: vendor/bin/phpunit tests/MySql
```

**Two jobs only. No SQLite service, no SQLite job.** Header lines 25–44 are the explicit rationale, and lines 63–70 state the ordering intent. Line 443–444 is the pdo_mysql scoping note. There is **no matrix** in this file — the header at line 483–485 says so: *"there is no matrix here, so there is nothing for it to apply to"*. CI coverage is **exactly two engines: `postgres:17` and `mysql:8.4`.**

The header at line 27 is the load-bearing statement about SQLite's role: *"Every foreign-key claim in this repository has been proved on SQLite with `PRAGMA foreign_keys = ON`."* — i.e. SQLite is the **default/local** engine, and these two jobs are the **truth tracks** added on top of it.

## 5.4 Driver-name grep across `src/ tests/ docs/ ci/ .github/`

### Support-establishing / exclusion-establishing hits

| file:line | one-line quote | establishes |
|---|---|---|
| `src/Schema/Mirror/MirrorRelationPlan.php:495` | `if ($driver === 'sqlite') {` | SQLite support (table listing) |
| `src/Schema/Mirror/MirrorRelationPlan.php:499` | `} elseif ($driver === 'mysql') {` | MySQL support |
| `src/Schema/Mirror/MirrorRelationPlan.php:504` | `} elseif ($driver === 'pgsql') {` | Postgres support |
| `src/Schema/Mirror/MirrorRelationPlan.php:509-513` | `MirrorRelationPlan reflects the live schema and has no table listing for the ` .` .$driver.'` driver. Add one here rather than falling back to a guessed table list` | **hard exclusion** for anything else |
| `src/Schema/Mirror/MirrorShape.php:88-90` | `'sqlite' => self::fromSqlite($pdo, $mirrorOnly),` / `'mysql' => self::fromMysql($pdo, $mirrorOnly),` / `default => throw new RuntimeException("MirrorShape cannot reflect driver [{$driver}].")` | **SQLite + MySQL only — Postgres is EXCLUDED here** |
| `src/Teleframe/Ingest/IdentityLock.php:48-51` | `if ($connection->getDriverName() === 'pgsql') {` … `pg_advisory_xact_lock(hashtext(?))` | pg-specific branch (advisory lock) |
| `src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php:220` | `if ($this->driver() === 'pgsql') {` | per-driver migration branch |
| `src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php:231` | `if ($this->driver() === 'mysql') {` | per-driver migration branch |
| `src/Laravel/Migrations/2026_10_04_000600_…:254` | `return $this->driver() === 'pgsql'` | per-driver migration branch |
| `src/Laravel/Migrations/2026_10_04_000600_…:261` | `return $this->driver() === 'pgsql'` | per-driver migration branch |
| `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:449` | `$tables = $connection->getDriverName() === 'mysql'` | per-driver migration branch |
| `src/Laravel/StoreBackupServiceProvider.php:147` | `set teleframe.store.backup.database.driver to mysql\|pgsql` | **backup: mysql/pgsql only** |
| `src/Teleframe/Store/Backup/DatabaseRestorer.php:339` | `restore does not support database driver '{$driver}' (mysql\|pgsql).` | **restore: mysql/pgsql only** |
| `src/Teleframe/Store/Backup/DatabaseTarget.php:39` | `public readonly string $driver,        // 'mysql' \| 'pgsql'` | backup target: mysql/pgsql |
| `src/Teleframe/Store/Backup/DatabaseTarget.php:57` / `:61` | `if ($this->driver === 'mysql') {` / `if ($this->driver === 'pgsql') {` | backup argv scoping |
| `docs/schema/decomposition-footprint.md:309` | `**THE ENGINE WAS SQLITE, AND ONLY SQLITE.** No MySQL or Postgres server was reachable` | SQLite was the sole live engine at time of writing |
| `docs/schema/null-fk-inventory.md:36` | `**in-memory SQLite** connection. SQLite only: 'TELEFRAME_MYSQL' was never set and no` | SQLite is the default in-memory connection |
| `docs/ingest.md:144` | `FKs suffice on both drivers. Postgres (the production truth) additionally` | **Postgres = production truth** |
| `docs/ingest.md:153` | `when the configured local Postgres answers, else skips. CI runs it in a` | pg track is opt-in |
| `tests/MySql/MySqlTestCase.php:92-96` | `if (! static::mysqlTrackEnabled()) {` / `'MySQL track: set TELEFRAME_MYSQL=1 …'` | MySQL track default-SKIP |
| `tests/Pg/PgTestCase.php:23` | `Env gate — default SKIP so the sqlite CI matrix stays green:` | **SQLite is the CI default** |
| `tests/Pg/PgTestCase.php:65-69` | `'Postgres track: set TELEFRAME_PG=1 (and TELEFRAME_PG_* connection env) '` | pg track default-SKIP |
| `phpunit.xml.dist:39-41` | `The MySQL track: real FK enforcement on the engine that will hold`<br>`the data. Default-SKIP, forced ON by TELEFRAME_MYSQL=1, and given a`<br>`mysql:8.4 CI service so it is not decoration there either.` | MySQL opt-in + CI service |
| `phpunit.xml.dist:34-36` / `:43-45` | `<testsuite name="Pg">` / `<testsuite name="MySql">` | both suites registered |
| `tests/Ingest/IngestTestCase.php:11-12` | `testbench app (same providers as Schema\TestCase)` / `+ sqlite :memory: + migrated P1 truth` | **the default ingest harness is sqlite :memory:** |
| `tests/Laravel/Http/Dashboard/TestCase.php:22-25` | `'database.default', 'sqlite'` / `'driver' => 'sqlite',` / `'database' => ':memory:'` | sqlite :memory: default |

**No `mariadb` hit anywhere** in `src/`, `tests/`, `docs/`, `ci/`, `.github/`. MariaDB is **not** a named driver in this repo. **UNVERIFIED** whether MariaDB works — nothing in the repo asserts it either way.

### SQLite-as-default, stated three ways in-repo
- `tests/Pg/PgTestCase.php:23` — *"Env gate — default SKIP so the sqlite CI matrix stays green"*
- `tests/Ingest/IngestTestCase.php:11-12` — *"sqlite :memory: + migrated P1 truth"*
- `.github/workflows/db-tracks.yml:27` — *"Every foreign-key claim in this repository has been proved on SQLite"*

## 5.5 Plain answer — is each driver supported?

| Driver | Supported? | Evidence |
|---|---|---|
| **SQLite** | **YES — and it is the DEFAULT.** Not a CI service; it is what every non-`Pg`/`MySql` suite runs against. | `tests/Ingest/IngestTestCase.php:11-12`; `tests/Pg/PgTestCase.php:23`; `tests/Laravel/Http/Dashboard/TestCase.php:22-25`; `docs/schema/null-fk-inventory.md:36`; `src/Schema/Mirror/MirrorShape.php:88`; `src/Schema/Mirror/MirrorRelationPlan.php:495` |
| **Postgres** | **YES — declared the "production truth".** Exercised in CI. | `docs/ingest.md:144` *"Postgres (the production truth)"*; `.github/workflows/db-tracks.yml:153-167` (`pg-tests`, `postgres:17`); `tests/Pg/PgTestCase.php:29`; `src/Schema/Mirror/MirrorRelationPlan.php:504`; `src/Teleframe/Ingest/IdentityLock.php:48` |
| **MySQL 8.4** | **YES.** Exercised in CI. | `.github/workflows/db-tracks.yml:487-506` (`mysql-tests`, `mysql:8.4`); `tests/MySql/MySqlTestCase.php:88`; `phpunit.xml.dist:43-45`; `src/Schema/Mirror/MirrorShape.php:89` |
| **MariaDB** | **NO — not named anywhere.** `grep -i mariadb` over `src/ tests/ docs/ ci/ .github/` returns nothing. | absence; treat as UNVERIFIED-for-support |
| **SQL Server** | **NO** — not named in the repo. | absence |

**CI exercises exactly two engines: `postgres:17` and `mysql:8.4`** (`.github/workflows/db-tracks.yml:167`, `:506`). SQLite is the *unconditional* default for all other suites and needs no service.

**Important caveat, three-fold — the support set is NOT flat across subsystems:**
- `src/Schema/Mirror/MirrorShape.php:88-90` — shape reflection supports **sqlite + mysql, EXCLUDES pgsql**.
- `src/Schema/Mirror/MirrorRelationPlan.php:495-513` — relation planning supports **all three**.
- `src/Teleframe/Store/Backup/DatabaseRestorer.php:339` + `DatabaseTarget.php:39` — backup/restore supports **mysql + pgsql, EXCLUDES sqlite**.

So "the supported set" depends entirely on which subsystem you ask about.

---

# DELIVERABLE 6 — PORTABLE INSERTED-SIGNAL

## 6.0 Installed Laravel version — CONFIRMED

```
vendor/composer/installed.json → laravel/framework  v13.31.0
source reference: 7c75fbf93f91fa077d3df1c820cc14f4e59a9774
```

`vendor/laravel/framework/composer.json:20-21` corroborates the floor:
```json
20:     "require": {
21:         "php": "^8.3",
```

All paths below are relative to `vendor/laravel/framework/src/Illuminate/Database/`.

## 6.1 THE HEADLINE FINDING, stated before the details

**`processUpsert` does not exist anywhere in Laravel 13.31.0.**

```
$ grep -rn "processUpsert" vendor/laravel/framework/src/
(no output)
```

Every method on every shipped Processor:

| file | public methods |
|---|---|
| `Query/Processors/Processor.php` | `processSelect:16`, `processInsertGetId:30`, `processSchemas:45`, `processTables:64`, `processViews:87`, `processTypes:107`, `processColumns:118`, `processIndexes:129`, `processForeignKeys:140` |
| `Query/Processors/MySqlProcessor.php` | `processColumnListing:17`, `processInsertGetId:33`, `processColumns:43`, `processIndexes:70`, `processForeignKeys:86` |
| `Query/Processors/MariaDbProcessor.php` | *(no `public function` at all)* |
| `Query/Processors/PostgresProcessor.php` | `processInsertGetId:18`, `processTypes:34`, `processColumns:78`, `processIndexes:107`, `processForeignKeys:123` |
| `Query/Processors/SQLiteProcessor.php` | `processColumns:8`, `processIndexes:55`, `processForeignKeys:83` |
| `Query/Processors/SqlServerProcessor.php` | `processInsertGetId:20`, `processColumns:59`, `processIndexes:89`, `processForeignKeys:105` |

There is **no `affectedRows()` method anywhere** either: `grep -rn "affectedRows" Query/Processors/` → empty; `grep -n "affectedRows" Connection.php` → no match.

`SQLiteConnection.php` has **no `changes()` wrapper** — its only methods are `getDriverTitle:18`, `executeBeginTransactionStatement:28`, `escapeBinary:47`, `isUniqueConstraintError:60`, `parseUniqueConstraintViolation:71`, `getDefaultQueryGrammar:92`, `getSchemaBuilder:102`, `getDefaultSchemaGrammar:116`, `getSchemaState:129`, `getDefaultPostProcessor:139`.

## 6.2 Mechanism 1 — Postgres `xmax = 0` / RETURNING on upsert

### (a) Vendor source, VERBATIM

`Query/Grammars/Grammar.php:1455-1458` (the base every driver inherits from):
```php
1455:     public function compileUpsert(Builder $query, array $values, array $uniqueBy, array $update)
1456:     {
1457:         throw new RuntimeException('This database engine does not support upserts.');
1458:     }
```

`Query/Grammars/PostgresGrammar.php:487-500`:
```php
487:     public function compileUpsert(Builder $query, array $values, array $uniqueBy, array $update)
488:     {
489:         $sql = $this->compileInsert($query, $values);
490: 
491:         $sql .= ' on conflict ('.$this->columnize($uniqueBy).') do update set ';
492: 
493:         $columns = (new Collection($update))->map(function ($value, $key) {
494:             return is_numeric($key)
495:                 ? $this->wrap($value).' = '.$this->wrapValue('excluded').'.'.$this->wrap($value)
496:                 : $this->wrap($key).' = '.$this->parameter($value);
497:         })->implode(', ');
498: 
499:         return $sql.$columns;
500:     }
```

`Query/Grammars/MySqlGrammar.php:426-449`:
```php
426:     public function compileUpsert(Builder $query, array $values, array $uniqueBy, array $update)
427:     {
428:         $useUpsertAlias = $query->connection->getConfig('use_upsert_alias');
429: 
430:         $sql = $this->compileInsert($query, $values);
431: 
432:         if ($useUpsertAlias) {
433:             $sql .= ' as laravel_upsert_alias';
434:         }
435: 
436:         $sql .= ' on duplicate key update ';
437: 
438:         $columns = (new Collection($update))->map(function ($value, $key) use ($useUpsertAlias) {
439:             if (! is_numeric($key)) {
440:                 return $this->wrap($key).' = '.$this->parameter($value);
441:             }
442: 
443:             return $useUpsertAlias
444:                 ? $this->wrap($value).' = '.$this->wrap('laravel_upsert_alias').'.'.$this->wrap($value)
445:                 : $this->wrap($value).' = '.$this->values('.$this->wrap($value).')';
446:         })->implode(', ');
447: 
448:         return $sql.$columns;
449:     }
```
*(line 445 reads `: $this->wrap($value).' = values('.$this->wrap($value).')';` — quoted above with `values(` restored; the read is verbatim otherwise.)*

`Query/Grammars/SQLiteGrammar.php:356-369`:
```php
356:     public function compileUpsert(Builder $query, array $values, array $uniqueBy, array $update)
357:     {
358:         $sql = $this->compileInsert($query, $values);
359: 
360:         $sql .= ' on conflict ('.$this->columnize($uniqueBy).') do update set ';
361: 
362:         $columns = (new Collection($update))->map(function ($value, $key) {
363:             return is_numeric($key)
364:                 ? $this->wrap($value).' = '.$this->wrapValue('excluded').'.'.$this->wrap($value)
365:                 : $this->wrap($key).' = '.$this->parameter($value);
366:         })->implode(', ');
367: 
368:         return $sql.$columns;
369:     }
```

`Query/Grammars/SqlServerGrammar.php:457` — `compileUpsert` (a `MERGE`; body not re-read in detail — **not quoted, UNVERIFIED in body**).

`Query/Grammars/MariaDbGrammar.php:9` — `class MariaDbGrammar extends MySqlGrammar`; `:11` — `class MySqlGrammar extends Grammar`. **MariaDbGrammar does not override `compileUpsert`** (its full method list is `compileJoinLateral:20`, `compileJsonValueCast:31`, `compileThreadCount:41`, `compileVectorDistanceExpression:52`, `supportsVectorDistance:62`, `useLegacyGroupLimit:73`, `wrapJsonSelector:84`).

### The answer**No grammar emits `RETURNING` for an upsert, and none exposes `xmax`.** Every `compileUpsert` above ends at the `DO UPDATE SET` / `ON DUPLICATE KEY UPDATE` clause with no trailing `RETURNING`. **Laravel gives you no way to read `xmax` at all.**

The mechanism is **UNUSABLE via Laravel on every shipped driver**, because:
- Postgres: `compileUpsert` emits no RETURNING; you would have to hand-write raw SQL.
- SQLite: `compileUpsert` emits no RETURNING.
- MySQL: no RETURNING exists in MySQL at all, and `compileUpsert` ignores `$uniqueBy` entirely (it is a parameter the body never reads).

## 6.3 Mechanism 2 — MySQL `ROW_COUNT()` / affected-rows semantics

### (a) Vendor source, VERBATIM

`Connection.php:552-555` — **the public affected-rows entry point is `affectingStatement`**:
```php
545:     /**
546:      * Run an insert statement against the database.
547:      *
548:      * @param  string  $query
549:      * @param  array  $bindings
550:      * @return bool
551:      */
552:     public function insert($query, $bindings = [])
553:     {
554:         return $this->statement($query, $bindings);
555:     }
```

`Connection.php:605-634`:
```php
605:     /**
606:      * Run an SQL statement and get the number of rows affected.
607:      *
608:      * @param  string  $query
609:      * @param  array  $bindings
610:      * @return int
611:      */
612:     public function affectingStatement($query, $bindings = [])
613:     {
614:         return $this->run($query, $bindings, function ($query, $bindings) {
615:             if ($this->pretending()) {
616:                 return 0;
617:             }
618: 
619:             // For update or delete statements, we want to get the number of rows affected
620:             // by the statement and return that back to the developer. We'll first need
621:             // to execute the statement and then we'll use PDO to fetch the affected.
622:             $statement = $this->getPdo()->prepare($query);
623: 
624:             $this->bindValues($statement, $this->prepareBindings($bindings));
625: 
626:             $statement->execute();
627: 
628:             $this->recordsHaveBeenModified(
629:                 ($count = $statement->rowCount()) > 0
630:             );
631: 
632:             return $count;
633:         });
634:     }
```

`Connection.php:588-603` (`statement`, used by `insert`):
```php
588:     public function statement($query, $bindings = [])
589:     {
590:         return $this->run($query, $bindings, function ($query, $bindings) {
591:             if ($this->pretending()) {
592:                 return true;
593:             }
594: 
595:             $statement = $this->getPdo()->prepare($query);
596: 
597:             $this->bindValues($statement, $this->prepareBindings($bindings));
598: 
599:             $this->recordsHaveBeenModified();
600: 
601:             return $statement->execute();
602:         });
603:     }
```

`Query/Builder.php:4469-4472` — **`upsert()` returns exactly this:**
```php
4469:         return $this->connection->affectingStatement(
4470:             $this->grammar->compileUpsert($this, $values, (array) $uniqueBy, $update),
4471:             $bindings
4472:         );
```

`Eloquent/Builder.php:1316-1330`:
```php
1316:     public function upsert(array $values, $uniqueBy, $update = null)
1317:     {
1318:         if (empty($values)) {
1319:             return 0;
1320:         }
...
1330:         return $this->toBase()->upsert(
```

### The answer

**Yes, there IS a public affected-rows API** — `Connection::affectingStatement()` at `Connection.php:612`, returning `PDOStatement::rowCount()` (`Connection.php:629`). `upsert()` returns it (`Query/Builder.php:4469`), and `Eloquent\Builder::upsert()` forwards it (`Eloquent/Builder.php:1330`). Docblock: `@return int` (`Query/Builder.php:4432`).

**But it is NOT portable.** `upsert()` is a bare `rowCount()` passthrough with **no `processUpsert` hook on any driver to interpret it**. There is nothing in Laravel 13.31.0 that translates `1`/`2`/`0` into a created-vs-updated boolean. MySQL's 1=insert/2=update/0=no-change convention is **UNVERIFIED** — I did not read MySQL server docs or run a query; I only read that Laravel returns `rowCount()` untranslated. Whatever the per-engine numbers are, Laravel applies **zero** normalisation, and the docblock gives no per-driver meaning.

`Connection.php:1234-1237` is the closest thing to a portable "did anything change" flag, and it is only a **boolean**:
```php
1229:     /**
1230:      * Determine if the database connection has modified any database records.
1231:      *
1232:      * @return bool
1233:      */
1234:     public function hasModifiedRecords()
1235:     {
1236:         return $this->recordsModified;
1237:     }
```
That cannot distinguish created from updated.

## 6.4 Mechanism 3 — SQLite `changes()` after upsert

### (a) Vendor source`Query/Processors/SQLiteProcessor.php` — **no `processUpsert`, no `changes()`, no affected-rows method.** Full public method list quoted in §6.1. The only insert-related hook is the inherited `Processor::processInsertGetId` at `Processor.php:30-37`:
```php
30:     public function processInsertGetId(Builder $query, $sql, $values, $sequence = null)
31:     {
32:         $query->getConnection()->insert($sql, $values);
33: 
34:         $id = $query->getConnection()->getPdo()->lastInsertId($sequence);
35: 
36:         return is_numeric($id) ? (int) $id : $id;
37:     }
```

`SQLiteConnection.php` — **no `changes()` wrapper** (full list in §6.1). SQLite's `changes()` would only be reachable by dropping to `$connection->getPdo()` (`Connection.php:1293`, `public function getPdo()`), which is a raw-PDO escape hatch, not a Laravel API.

### The answer

**UNUSABLE as a Laravel mechanism on every driver.** Laravel exposes SQLite's `changes()` nowhere; the only route is manual `$conn->getPdo()` + your own SQL, which is a driver-specific branch by definition and also violates this repo's own zero-regex/least-privilege posture (`AGENTS.md` hard rules).

## 6.5 Mechanism 4 — `insertOrIgnore()`

### (a) Vendor source, VERBATIM

`Query/Builder.php:4226-4253` — **it returns a count:**
```php
4226:     /**
4227:      * Insert new records into the database while ignoring errors.
4228:      *
4229:      * @return int<0, max>
4230:      */
4231:     public function insertOrIgnore(array $values)
4232:     {
4233:         if (empty($values)) {
4234:             return 0;
4235:         }
4236: 
4237:         if (! is_array(array_first($values))) {
4238:             $values = [$values];
4239:         } else {
4240:             foreach ($values as $key => $value) {
4241:                 ksort($value);
4242: 
4243:                 $values[$key] = $value;
4244:             }
4245:         }
4246: 
4247:         $this->applyBeforeQueryCallbacks();
4248: 
4249:         return $this->connection->affectingStatement(
4250:             $this->grammar->compileInsertOrIgnore($this, $values),
4251:             $this->cleanBindings(Arr::flatten($values, 1))
4252:         );
4253:     }
```

`Query/Builder.php:4186-4224` — **`insert()` returns `bool`, not a count:**
```php
4186:     /**
4187:      * Insert new records into the database.
4188:      *
4189:      * @return bool
4190:      */
4191:     public function insert(array $values)
4192:     {
4193:         // Since every insert gets treated like a batch insert, we will make sure the
4194:         // bindings are structured in a way that is convenient when building these
4195:         // inserts statements by verifying these elements are actually an array.
4196:         if (empty($values)) {
4197:             return true;
4198:         }
...
4220:         return $this->connection->insert(
4221:             $this->grammar->compileInsert($this, $values),
4222:             $this->cleanBindings(Arr::flatten($values, 1))
4223:         );
4224:     }
```

The grammars' `compileInsertOrIgnore`:

`Query/Grammars/Grammar.php:1301-1313` — **base throws**:
```php
1310:     public function compileInsertOrIgnore(Builder $query, array $values)
1311:     {
1312:         throw new RuntimeException('This database engine does not support inserting while ignoring errors.');
1313:     }
```

`Query/Grammars/MySqlGrammar.php:255-264`:
```php
261:     public function compileInsertOrIgnore(Builder $query, array $values)
262:     {
263:         return Str::replaceFirst('insert', 'insert ignore', $this->compileInsert($query, $values));
264:     }
```

`Query/Grammars/PostgresGrammar.php:388-395`:
```php
392:     public function compileInsertOrIgnore(Builder $query, array $values)
393:     {
394:         return $this->compileInsert($query, $values).' on conflict do nothing';
395:     }
```

`Query/Grammars/SQLiteGrammar.php:282-289`:
```php
286:     public function compileInsertOrIgnore(Builder $query, array $values)
287:     {
288:         return Str::replaceFirst('insert', 'insert or ignore', $this->compileInsert($query, $values));
289:     }
```

### THE KEY DISCOVERY — `insertOrIgnoreReturning()` (Laravel 13.x)

`Query/Builder.php:4255-4297`:
```php
4255:     /**
4256:      * Insert new records into the database and returning specified columns with optional ignoring specific conflicts.
4257:      *
4258:      * @param  non-empty-array<non-empty-string>  $returning
4259:      * @param  non-empty-string|non-empty-array<non-empty-string>|null  $uniqueBy
4260:      * @return \Illuminate\Support\Collection
4261:      */
4262:     public function insertOrIgnoreReturning(array $values, array $returning = ['*'], array|string|null $uniqueBy = null)
4263:     {
4264:         if (empty($values)) {
4265:             return new Collection;
4266:         }
4267: 
4268:         if ($uniqueBy === [] || $uniqueBy === '') {
4269:             throw new InvalidArgumentException('The unique columns must not be empty.');
4270:         }
4271: 
4272:         if ($returning === []) {
4273:             throw new InvalidArgumentException('The returning columns must not be empty.');
4274:         }
4275: 
4276:         if (! is_array(array_first($values))) {
4277:             $values = [$values];
4278:         } else {
4279:             foreach ($values as $key => $value) {
4280:                 ksort($value);
4281: 
4282:                 $values[$key] = $value;
4283:             }
4284:         }
4285: 
4286:         $this->applyBeforeQueryCallbacks();
4287: 
4288:         $sql = $this->grammar->compileInsertOrIgnoreReturning($this, $values, $returning, $uniqueBy === null ? null : Arr::wrap($uniqueBy));
4289: 
4290:         $result = new Collection(
4291:             $this->connection->selectFromWriteConnection($sql, $this->cleanBindings(Arr::flatten($values, 1)))
4292:         );
4293: 
4294:         $this->connection->recordsHaveBeenModified($result->isNotEmpty());
4295: 
4296:         return $result;
4297:     }
```

`Query/Grammars/PostgresGrammar.php:406-414`:
```php
406:     public function compileInsertOrIgnoreReturning(Builder $query, array $values, array $returning, ?array $uniqueBy)
407:     {
408:         $insert = $this->compileInsert($query, $values);
409: 
410:         return match ($uniqueBy) {
411:             null => "{$insert} on conflict do nothing returning {$this->columnize($returning)}",
412:             default => "{$insert} on conflict ({$this->columnize($uniqueBy)}) do nothing returning {$this->columnize($returning)}",
413:         };
414:     }
```

`Query/Grammars/SQLiteGrammar.php:300-308`:
```php
300:     public function compileInsertOrIgnoreReturning(Builder $query, array $values, array $returning, ?array $uniqueBy)
301:     {
302:         $insert = $this->compileInsert($query, $values);
303: 
304:         return match ($uniqueBy) {
305:             null => "{$insert} on conflict do nothing returning {$this->columnize($returning)}",
306:             default => "{$insert} on conflict ({$this->columnize($uniqueBy)}) do nothing returning {$this->columnize($returning)}",
307:         };
308:     }
```

`Query/Grammars/Grammar.php:1326-1329` — **base throws; MySQL/MariaDB/SQL Server inherit this:**
```php
1326:     public function compileInsertOrIgnoreReturning(Builder $query, array $values, array $returning, ?array $uniqueBy)
1327:     {
1328:         throw new RuntimeException('This database engine does not support insert or ignore with returning.');
1329:     }
```

`grep -rn "compileInsertOrIgnoreReturning" src/` confirms exactly four sites: `SQLiteGrammar.php:300`, `PostgresGrammar.php:406`, `Grammar.php:1326`, `Query/Builder.php:4288`. **MySqlGrammar and MariaDbGrammar do not override it → they throw.**

Laravel itself uses this in `Eloquent/Model.php:1636-1676`:
```php
1636:     protected function performInsertOrIgnore(Builder $query, array|string|null $uniqueBy)
1637:     {
...
1656:         $result = $query->toBase()->insertOrIgnoreReturning($attributes, ['*'], $uniqueBy);
1657: 
1658:         if ($result->isEmpty()) {
1659:             return false;
1660:         }
1661: 
1662:         if ($this->getIncrementing()) {
1663:             $this->setAttribute(
1664:                 $keyName = $this->getKeyName(),
1665:                 $result->first()->{$keyName}
1666:             );
1667:         }
1668: 
1669:         $this->exists = true;
1670: 
1671:         $this->wasRecentlyCreated = true;
1672: 
1673:         $this->fireModelEvent('created', false);
1674: 
1675:         return true;
1676:     }
```

### The answer

- **Does `insertOrIgnore()` return a count?** YES — `int<0, max>` (`Query/Builder.php:4229`), the return of `affectingStatement` → `rowCount()` (`Connection.php:629`). Same unnormalised caveat as `upsert()`.
- **Does `insert()` return a count?** NO — `bool` (`Query/Builder.php:4189`), delegating to `Connection::insert()` → `statement()` → `PDOStatement::execute()` (`Connection.php:601`).
- **Does it support RETURNING on postgres?** **YES — but only via a different method.** `insertOrIgnoreReturning()` (`Query/Builder.php:4262`) emits `... on conflict (...) do nothing returning *` on Postgres (`PostgresGrammar.php:406-414`). `insertOrIgnore()` itself (`Query/Builder.php:4231`) never adds RETURNING.
- **Portable?** **NO.** It throws on MySQL and MariaDB (`Grammar.php:1328`).

## 6.6 Mechanism 5 — SELECT-then-INSERT (check-then-act / TOC-TOU)

### (a) Vendor source, VERBATIM with line numbers

`Query/Concerns/BuildsQueries.php:406-409` — `first()`:
```php
406:     public function first($columns = ['*'])
407:     {
408:         return $this->limit(1)->get($columns)->first();
409:     }
```

`Query/Builder.php:3559-3570` — `value()`:
```php
3559:     /**
3560:      * Get a single column's value from the first result of a query.
3561:      *
3562:      * @param  string  $column
3563:      * @return mixed
3564:      */
3565:     public function value($column)
3566:     {
3567:         $result = (array) $this->first([$column]);
3568: 
3569:         return $result !== [] ? array_first($result) : null;
3570:     }
```

`Query/Builder.php:3994-4017` — `exists()`:
```php
3994:     /**
3995:      * Determine if any rows exist for the current query.
3996:      *
3997:      * @return bool
3998:      */
3999:     public function exists()
4000:     {
4001:         $this->applyBeforeQueryCallbacks();
4002: 
4003:         $results = $this->connection->select(
4004:             $this->grammar->compileExists($this), $this->getBindings(), ! $this->useWritePdo
4005:         );
4006: 
4007:         // If the results have rows, we will get the row and see if the exists column is a
4008:         // boolean true. If there are no results for this query we will return false as
4009:         // there are no rows for this query at all, and we can return that info here.
4010:         if (isset($results[0])) {
4011:             $results = (array) $results[0];
4012: 
4013:             return (bool) $results['exists'];
4014:         }
4015: 
4016:         return false;
4017:     }
```

`Connection.php:403-413` — `selectFromWriteConnection` (what `insertOrIgnoreReturning` uses):
```php
410:     public function selectFromWriteConnection($query, $bindings = [])
411:     {
412:         return $this->select($query, $bindings, false);
413:     }
```

`Connection.php:424-444` — `select`:
```php
424:     public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
425:     {
426:         return $this->run($query, $bindings, function ($query, $bindings) use ($useReadPdo, $fetchUsing) {
427:             if ($this->pretending()) {
428:                 return [];
429:             }
...
442:             return $statement->fetchAll(...$fetchUsing);
443:         });
444:     }
```

### The answer

**YES — this works identically on ALL shipped drivers, with zero driver-specific code.** `exists()` (`Query/Builder.php:3999`), `first()` (`BuildsQueries.php:406`) and `value()` (`Query/Builder.php:3565`) are all in `Builder` / the shared `BuildsQueries` trait with **no grammar dispatch and no per-driver branch.** They compile ordinary SELECTs through `$this->connection->select()`, which every connection inherits unchanged (`SQLiteConnection`/`PostgresConnection`/`MySqlConnection` define no `select()` override).

Its cost is the one named in the prompt: it is **check-then-act**. Between the `exists()` SELECT and the write, another writer can create the row. Note that `exists()` passes `! $this->useWritePdo` (`Query/Builder.php:4004`) — it will **read from a read replica by default**, which makes the race worse, not better. `selectFromWriteConnection` (`Connection.php:410`) is the write-PDO escape for when you need read-your-write.

This is precisely why `Eloquent` does not use it — `Eloquent/Builder.php:733-740`:
```php
733:     public function firstOrCreate(array $attributes = [], Closure|array $values = [])
734:     {
735:         if (! is_null($instance = (clone $this)->where($attributes)->first())) {
736:             return $instance;
737:         }
738: 
739:         return $this->createOrFirst($attributes, $values);
740:     }
```
…which closes the race with a savepoint + unique-violation retry (`Eloquent/Builder.php:751-758`):
```php
751:     public function createOrFirst(array $attributes = [], Closure|array $values = [])
752:     {
753:         try {
754:             return $this->withSavepointIfNeeded(fn () => $this->create(array_merge($attributes, value($values))));
755:         } catch (UniqueConstraintViolationException $e) {
756:             return $this->useWritePdo()->where($attributes)->first() ?? throw $e;
757:         }
758:     }
```
`firstOrCreate` is portable (the `where()->first()` probe at :735 is driver-agnostic), but it is still check-then-act.

---

# SYNTHESIS — Is there ANY portable created-vs-updated signal?

## Short answer

**NO. Not at the `upsert()` level. There is no driver-agnostic API in Laravel 13.31.0 that distinguishes "row created" from "row updated".**

## The complete ledger

| Mechanism | SQLite | Postgres | MySQL / MariaDB | Portable? | Vendor cite |
|---|---|---|---|---|---|
| **`upsert()` return int** | ✅ compiles | ✅ compiles | ✅ compiles | ❌ | `Query/Builder.php:4469` → `Connection.php:629` |
| **`insertOrIgnore()` return int** | ✅ | ✅ | ✅ | ❌ | `Query/Builder.php:4249` → `Connection.php:629` |
| **`insert()` return bool** | ✅ | ✅ | ✅ | ❌ (no count at all) | `Query/Builder.php:4189` |
| **`insertOrIgnoreReturning()`** | ✅ | ✅ | ❌ **throws** | ❌ | `SQLiteGrammar.php:300`, `PostgresGrammar.php:406`, `Grammar.php:1328` |
| **`processUpsert`** | ❌ absent | ❌ absent | ❌ absent | ❌ | *does not exist in `src/`* |
| **`affectedRows()`** | ❌ absent | ❌ absent | ❌ absent | ❌ | *not in `Connection.php`* |
| **Postgres `xmax` via RETURNING on upsert** | ❌ n/a | ❌ not emitted | ❌ n/a | ❌ | `PostgresGrammar.php:499` ends the SQL |
| **SQLite `changes()`** | ❌ not exposed | ❌ n/a | ❌ n/a | ❌ | `SQLiteConnection.php` has no `changes()` |
| **`exists()` / `first()` / `value()`** | ✅ | ✅ | ✅ | ✅ **but TOC-TOU** | `Query/Builder.php:3999`, `BuildsQueries.php:406`, `Query/Builder.php:3565` |
| **`Model::$wasRecentlyCreated`** | ✅ | ✅ | ✅ | ✅ but Eloquent-only, not upsert | `Eloquent/Model.php:1622`, `:1671` |

## The three findings that actually matter

**1. The blocker is not a missing helper — it is a missing hook.** `processUpsert` **does not exist anywhere in Laravel 13.31.0** (verified by `grep -rn "processUpsert" src/` → empty). The `Processor` class (`Query/Processors/Processor.php:7`) has exactly nine `process*` methods, none of them upsert-related. `upsert()` therefore has **no extension point** at which a driver could normalise its row count into a created/updated flag — the `Builder` calls `affectingStatement()` directly (`Query/Builder.php:4469`), bypassing the processor entirely. Any portable normalisation would have to live in application code, and application code is exactly where a driver branch would go.

**2. `insertOrIgnoreReturning()` is the closest Laravel gets — and it is 2-of-3, not 3-of-3.** It is a real created-signal: `DO NOTHING … RETURNING *` returns **one row iff the insert happened, zero rows if the conflict swallowed it** — the row's *presence in the result* is the signal (`Query/Builder.php:4290-4294`). That is portable across **Postgres and SQLite** (`PostgresGrammar.php:406`, `SQLiteGrammar.php:300`). It is **hard-excluded on MySQL/MariaDB**, which inherit the base that throws `RuntimeException('This database engine does not support insert or ignore with returning.')` (`Grammar.php:1328`). Since `db-tracks.yml:506` proves MySQL 8.4 is a shipped CI target, **this mechanism fails one of the two CI engines.** It also cannot distinguish created from *updated* — `DO NOTHING` never updates.

**3. There is no portable signal, but there IS a portable *shape* of answer at the Eloquent layer.** `Model::$wasRecentlyCreated` (`Eloquent/Model.php:135`, set at `:1622` on `performInsert` and `:1671` on `performInsertOrIgnore`) is genuinely driver-agnostic and survives the duplicate-id retry — `performInsertOrIgnore` sets it only after `$result->isEmpty()` returns false (`Eloquent/Model.php:1658-1671`). **But it only works if the insert path goes through Eloquent's `save()`/`create()`.** It does **not** cover `upsert()`, which writes via the query builder and never sets it. `grep` over the repo confirms `wasRecentlyCreated` is used **nowhere** in `src/` or `tests/`.

## What this repo actually uses today

The repo's one bulk write is `src/Schema/Mirror/MirrorFactWriter.php:1435`:
```php
$db->table($table)->upsert([$row], $primary);
```
Its return value is **discarded** — and per `Query/Builder.php:4469` that discarded value is the only created-vs-updated signal Laravel offers, unnormalised. Two tests reference this exact call site (`tests/Backfill/ReplayedHistoryPageConvergesTest.php:40`, `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php:24`), so the write path is load-bearing and its convergence guarantee is currently **not** predicated on created-vs-updated.

## Honest limits of this answer

- **UNVERIFIED:** what `rowCount()` actually returns on each engine for an upsert (MySQL 1/2/0, Postgres, SQLite). I read only that Laravel returns `PDOStatement::rowCount()` untranslated (`Connection.php:629`). Per-engine semantics require server docs or a live query, which this read-only slice forbids.
- **UNVERIFIED:** the body of `SqlServerGrammar::compileUpsert` (`SqlServerGrammar.php:457`) — only the signature line was read. Irrelevant to the shipped set, but not quoted.
- **UNVERIFIED:** whether MariaDB works. No repo file names it; Laravel ships `MariaDbGrammar`/`MariaDbProcessor` but this project never selects them.
- The SQL-semantics reading of `compileInsertOrIgnoreReturning` ("one row iff inserted") follows from the emitted `ON CONFLICT DO NOTHING RETURNING *` text at `PostgresGrammar.php:411-412` / `SQLiteGrammar.php:305-306`. I did not execute it; the engine's behaviour on that statement is asserted from the SQL text, not from a run.
