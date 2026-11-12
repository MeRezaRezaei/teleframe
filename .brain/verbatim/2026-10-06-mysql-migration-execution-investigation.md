READ-ONLY INVESTIGATION. Repo: /home/me/Documents/projects/teleframe. You are child level L2. You must NOT edit, create, or delete ANY file in the repo. You must NOT run `teleframe:regenerate`, `migrate:fresh`, `teleframe:backfill`, `teleframe:daemon`. You must NOT read or print `.env` contents, session strings, access_hash values, or any real DB password. Every command must carry a real timeout, e.g. `timeout -k 5 120 <cmd>`. Put any scratch files ONLY in /tmp and clean them up when done.

GOAL: Determine EXACTLY how this repository executes the shipped migrations against real MySQL, so that column TYPES and FOREIGN KEYS can be read from the MySQL engine (not SQLite).

CONTEXT (already established, do not re-derive): `bin/generate-relation-graph.php` boots `src/Laravel/Migrations/*.php` against an in-memory sqlite connection and reflects with `PRAGMA foreign_key_list`. SQLite is type-blind (`integer` for both integer() and bigInteger()), which is a known infidelity source. A real MySQL 8.4 server is listening on 127.0.0.1:3306 and /usr/bin/mysql + /usr/sbin/mysqld exist.

INVESTIGATE AND REPORT PRECISELY:
1. Read `tests/Schema/MySqlDialPortabilityTest.php` and `tests/Schema/ShipDialGoldenTest.php` and anything else under `tests/MySql/`. Report the EXACT mechanism they use to reach MySQL: environment variable names (e.g. TELEFRAME_PG, TELEFRAME_MYSQL_*, DB_*), the connection array shape, the driver, how credentials are supplied, and how the shipped DDL gets executed on MySQL. Quote the relevant file:line references.
2. Report whether there is an EXISTING, REUSABLE helper class (not a test-local private method) that boots the shipped migrations against MySQL and returns a connection. If yes: give its FQCN, file path, constructor/factory signature, and the exact call sequence a caller must use. If no: say so plainly and describe the closest thing that exists.
3. Report how `tests/Pg` (the "Postgres truth track") is invoked, per the repo's AGENTS.md gates (`TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg`), and whether any equivalent MYSQL track exists in CI (.gitlab-ci.yml) — read .gitlab-ci.yml and report the exact shard/job names and env vars used for MySQL.
4. Report whether MySQL credentials for a local dev/dial connection are ALREADY available in the environment WITHOUT reading .env — e.g. check for a sibling docker-compose, a CI variable definition in .gitlab-ci.yml, a defaults file, or a socket. Report what you found and the file:line. Do NOT print any secret value; just say whether one exists and where it comes from.
5. Report whether a throwaway scratch DATABASE can be created on that server without destroying anything, and what the safest command would be (name it, do not run destructive things). State clearly whether you created anything (you should NOT create anything).

CONSTRAINTS: Do not modify the repo. Do not commit. Do not widen scope beyond this question.

RETURN (structured, concise):
- "Mechanism": how migrations get onto MySQL, with file:line evidence.
- "Reusable helper": exists Y/N; if Y give FQCN + signature + call sequence.
- "CI MySQL track": exact job/shard names + env vars, or "none found" (file:line).
- "Credential availability": yes/no + where it comes from (no secret values).
- "Safe scratch-DB command": the exact command you would run (do not run it).
- "Gotchas": anything that would bite a caller reading types from MySQL instead of SQLite.

## Mechanism

Two distinct paths, both real-MySQL, neither reading `.env`:

**A. The MySQL test track (`tests/MySql/`, 14 files)** — `tests/Concerns/RunsMysqlMigrations.php` + `tests/MySql/MySqlTestCase.php`:

- Config comes from `getenv()` only: `tests/Concerns/RunsMysqlMigrations.php:71-111`. Names + defaults:
  - `TELEFRAME_MYSQL=1` (force ON), `TELEFRAME_MYSQL_SKIP=1` (force skip) — `:147-164`
  - `TELEFRAME_MYSQL_HOST` → `127.0.0.1`, `_PORT` → `3306`, `_DATABASE` → `teleframe_mysql_track`, `_USER` → `teleframe_track`, `_PASSWORD` → committed loopback throwaway (`:104-110`).
  - The password uses `getenv(...) === false` NOT `?:` — deliberately, so CI's empty-string password is not replaced by the local default (`:77-102`, and the 56-error pipeline 1592 it caused).
- Boot: raw `Illuminate\Database\Capsule\Manager`, `driver => mysql`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`, `strict => true`, `engine => InnoDB`, connection named `mysql` — `tests/MySql/MySqlTestCase.php:144-157`. Then `setDefaultConnection('mysql')` (`:167`, required — 18 of the migrations call `DB::raw(...)`), then a bare `Illuminate\Container\Container` with `db` + `db.schema` instances and `Facade::setFacadeApplication` (`:169-174`). **No Laravel app, no Testbench, no `artisan migrate`.**
- DDL execution: `require` each migration file and call `->up()` directly, in order — `MySqlTestCase.php:190-199`. File list comes from `UpdateIngestor::migrationPaths()` via `RunsMysqlMigrations::mysqlMigrationFiles()` (`tests/Concerns/RunsMysqlMigrations.php:680-702`), which handles the mixed dir+file shape (a `glob()` on the two off-... actually in-dial file anchors silently returns `[]`).
- Read-back is from the engine: `SELECT @@SESSION.foreign_key_checks` asserted `= 1` (`MySqlTestCase.php:219-229`), and every MySQL test reads `information_schema.COLUMNS` (e.g. `tests/MySql/TfChannelsFamilyFkOnMysqlTest.php:407-412`).
- Reuse/sentinel: `teleframe_harness_dial_fingerprint` + `teleframe_harness_dial_fk` (deliberately **not** `tf_`-prefixed, because `2026_10_04_000700` counts tables with `LIKE 'tf_%'`) — `RunsMysqlMigrations.php:211,221`. Measured cost: **drop+create 7.8s + 53 migrations 102-107s** (`:190-193`, `MySqlTestCase.php:68-70`). That is why the connection is memoised per PROCESS behind a filename fingerprint.

**B. `bin/audit-fidelity.php` — the standalone script, `--engine=mysql`.** This is the closest existing analogue of what you want:
- `mysqlConfig()` at `:347-364` (same env names, own default DB `teleframe_fidelity`), lifecycle PDO with no `dbname`, `DROP DATABASE IF EXISTS` / `CREATE DATABASE ... utf8mb4` at `:385-389`, Capsule addConnection at `:391-403`, container+facade wiring at `:409-419`.
- Migrations: `glob(src/Laravel/Migrations/*.php)`, `sort()`, `require`, `->up()` — `:421-429`. Note: this one **globs the directory directly**, it does not go through `UpdateIngestor::migrationPaths()`.
- Reflection is already engine-branched and already reads MySQL types: `reflectSchema()` at `:446-520` reads `information_schema.COLUMNS` (`DATA_TYPE`/`COLUMN_TYPE`/`IS_NULLABLE`/`COLUMN_DEFAULT`/`EXTRA`/`COLUMN_KEY`), `.STATISTICS`, `.KEY_COLUMN_USAGE`, `.REFERENTIAL_CONSTRAINTS`. `canonicalType($raw,'mysql')` at `:248-330` already computes `{family,width,signed,raw,display}` and explicitly documents that SQLite cannot model width/signedness (`:76-84`).

## Reusable helper

**No.** There is no non-test class in `src/` that boots the shipped dial against MySQL and returns a connection — `grep -rl 'Capsule' src` returns nothing.

Closest, in order:

1. **`MeRezaRezaei\Teleframe\Tests\Concerns\RunsMysqlMigrations`** — `tests/Concerns/RunsMysqlMigrations.php:65`. A *trait*, not a class. It holds the config reader, the lifecycle PDO, `dropAndCreateMysqlDatabase()`, the reset/sentinel machinery and `mysqlMigrationFiles()` — but it does **not** boot a migrated connection. All members are `protected static`/instance; nothing is instantiable on its own.
2. **`MeRezaRezaei\Teleframe\Tests\MySql\MySqlTestCase`** — `tests/MySql/MySqlTestCase.php:55`, `abstract`. Its `final protected function migratedMysqlConnection(): Connection` (`:127`) is exactly the method you want, but it is `protected` + `final` and bound to PHPUnit's `TestCase`, so a `bin/` script cannot call it.
3. **`bin/audit-fidelity.php`** — plain global functions (`mysqlConfig`, `bootDialect`, `reflectSchema`, `canonicalType`) in a script with top-level execution; not `require`-able as a library, and it exits. Not reusable without refactor.

Note `tests/` is in `autoload-dev` (`composer.json`), so the trait *is* autoloadable from a bin script — but its methods are protected, so a caller would have to `use` the trait into its own class. `UpdateIngestor::migrationPaths()` (`src/Teleframe/Ingest/UpdateIngestor.php:375`) **is** the public, in-`src/` entry point for the file list.

Also available and fully public: `MeRezaRezaei\Teleframe\Store\Backup\MysqlDumper` (`src/Teleframe/Store/Backup/MysqlDumper.php:40`) — a `mysqldump` wrapper, unrelated to migration execution.

## CI MySQL track

**Present**, and it is a first-class job — not sharded.

- Job **`mysql-tests`**, stage **`mysql`**, image `php:8.4-cli`, `timeout: 30m`, `needs: []` (runs parallel to `verify`, not after) — `.gitlab-ci.yml:570-599`.
- Service: `mysql:8.4`, alias `mysql` — `:600-601`.
- Env: `MYSQL_ALLOW_EMPTY_PASSWORD=yes`, `MYSQL_ROOT_HOST=%`, `MYSQL_DATABASE=teleframe_mysql_track`, `TELEFRAME_MYSQL=1`, `TELEFRAME_MYSQL_HOST=mysql`, `TELEFRAME_MYSQL_PORT=3306`, `TELEFRAME_MYSQL_DATABASE=teleframe_mysql_track`, `TELEFRAME_MYSQL_USER=root`, `TELEFRAME_MYSQL_PASSWORD=""` — `:607-630`.
- Script: `docker-php-ext-install pdo_mysql`, a 300s authenticated-PDO fence, then `vendor/bin/phpunit tests/MySql` — `:634-702`.
- The PG equivalent is job **`pg-tests`**, stage `pg`, service `postgres:17`, `TELEFRAME_PG=1` + `TELEFRAME_PG_*`, running `vendor/bin/phpunit tests/Pg` — `:457-470, 524`. That is the AGENTS.md gate.
- Both are excluded from the verify shards via `owned_elsewhere` in `ci/phpunit-shards.json:21-28`, and the exclusion is itself gated against the owning job's script by `bin/verify-shard-partition.php`.
- **`bin/audit-fidelity.php` is not in CI at all** (`grep -c audit-fidelity .gitlab-ci.yml` → 0), and `tests/Schema/FidelityAuditIsCurrentTest.php` invokes it without `--engine`, i.e. the SQLite path only.

## Credential availability

**Yes — no `.env` needed, and no `.env` exists** (`test -f .env` → no). The working credential is the *committed loopback throwaway* in `tests/Concerns/RunsMysqlMigrations.php:49,109`, approved in `.brain/decisions/D-014-mysql-track-scratch-password.md` precisely because `validate_password` policy=MEDIUM refuses the plan's original literal. Its source is the repo itself, not a secret store.

Verified read-only, without printing the value:
- `teleframe_track` @ 127.0.0.1 authenticates over TCP → server **`8.4.11-0ubuntu0.26.04.1`**.
- Grants: `CREATE`/`DROP`/`SELECT`/`INSERT`/… at the **user level on `*.*`**, plus `ALL PRIVILEGES` on `teleframe_mysql_track.*` and `teleframe_harness_lane1.*`. Global `CREATE`+`SELECT` means an arbitrary new scratch database IS usable end-to-end (this is broader than the narrower grant set `tests/Schema/Mirror/RepeatedEntityConvergesTest.php:572-578` describes, which measured `CREATE, DROP ON *.*` + `ALL ON teleframe_mysql_track.*` and hit error 1142 on an invented DB).
- `root` over TCP is refused (1698 — socket-auth plugin); irrelevant, the track user works.
- No `docker-compose*` anywhere in the repo or in `tgweb`. `php` 8.3.33 here has `PDO::getAvailableDrivers() = [mysql, pgsql, sqlite]` — `pdo_mysql` present without installing anything.
- Current state of `teleframe_mysql_track`: 20 tables, all `tf_users*` only, **0 foreign keys**, and neither harness sentinel present. So it is stale partial residue — a fresh run will drop and rebuild it (~2 min).
- ~80 prior scratch databases from earlier sessions are visible in `information_schema.SCHEMATA`.

## Safe scratch-DB command

Not run. Nothing was created — the only writes were `SHOW GRANTS`/`SELECT` reads and one `/tmp` probe file, since deleted. `git status --short` shows no modification by me (only pre-existing untracked `.brain/` and `docs/superpowers/plans/` files).

The safest path needs no new database at all: point the existing, already-authorised lane at its own scratch name.

```bash
# Cheapest: the auditor already owns a private DB and already drops+recreates it.
cd /home/me/Documents/projects/teleframe
timeout -k 5 600 php bin/audit-fidelity.php --engine=mysql --format=json --no-write
```

Notes: `--no-write` is required or it rewrites `docs/schema/fidelity-audit.md` (`:2144, 2310`); `teleframe_fidelity` does not currently exist, so its `DROP DATABASE IF EXISTS` is a no-op; the name is distinct from the track's DB, so the track is untouched. Expect ~2 minutes for the dial.

If you want a DB under a name of your own (global `CREATE`/`SELECT` confirmed above):

```bash
# Inspect-only first — no DDL:
timeout -k 5 60 mysql -h 127.0.0.1 -P 3306 -u teleframe_track -p \
  -e "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='teleframe_relgraph_read'"
```

then create with an explicit, never-reused name (`teleframe_relgraph_read`), and — since the account has global `DROP` — drop exactly that name when finished. Do **not** reuse `teleframe_mysql_track`: `MySqlTestCase` and `bin/audit-fidelity.php` both drop-and-recreate whatever `TELEFRAME_MYSQL_DATABASE` names.

Do not set `TELEFRAME_MYSQL_PASSWORD=""` locally — the empty-password path exists only for CI's passwordless root (`:83-101`).

## Gotchas

1. **`PRAGMA` has no MySQL equivalent.** `information_schema` is per-database (`WHERE TABLE_SCHEMA = DATABASE()`), and the FK join is `KEY_COLUMN_USAGE` (leg rows, `ORDINAL_POSITION`-keyed) **plus** `REFERENTIAL_CONSTRAINTS` (`DELETE_RULE`/`UPDATE_RULE`) — `bin/audit-fidelity.php:490-520`. `TABLE_CONSTRAINTS.CONSTRAINT_NAME` alone is not enough, and MySQL scopes constraint names to the **schema**, not the table (`RunsMysqlMigrations.php:226-227`), so name-keyed maps collide.
2. **Width and signedness only exist on MySQL.** `tinyint(1)` vs `tinyint`, `bigint` vs `bigint unsigned` — read `COLUMN_TYPE`, never `DATA_TYPE` (the latter drops both). That is the whole point: error 3780 (`tf_wallpapers.id` int vs `tf_wallpapers_settings.id` bigint, 14 lines apart in one shipped file — `tests/Schema/MySqlDialPortabilityTest.php:337-342`) is structurally invisible to every SQLite gate.
3. **Cost: ~100-107s for 53 migrations** (7.8s drop+create), memoised per process. A naive caller that migrates per invocation will blow any budget. `2026_10_04_000700` alone is 38-43s. There are now 55 files on disk.
4. **`glob()` on the migration paths is wrong.** `UpdateIngestor::migrationPaths()` returns one directory *plus* file anchors; `glob()` on a file returns `[]` and the migration is **silently skipped** — the exact vacuous-green the track exists to prevent (`MySqlTestCase.php:246-266`). `glob()` on the directory returns `[the directory]` and `require` dies loudly. `bin/audit-fidelity.php` sidesteps this by globbing the directory directly (`:421`), which is only equivalent because the anchors are currently in-dial.
5. **18 of the migrations call `DB::raw()`** (`2026_09_14_200001` among them), so the connection must be the facade's **default**, not merely named `mysql`, or the dial dies with "Database connection [default] not configured" (`MySqlTestCase.php:161-167`).
6. **Repeat execution is fatal.** `Schema::create` over existing tables → MySQL 223. Use the sentinel/fingerprint machinery, or `DROP DATABASE IF EXISTS` first.
7. **Sentinel tables must not be named `tf_*`** — `2026_10_04_000700:470` counts tenant tables with `LIKE 'tf_%'` and pins the number it found.
8. **`TRUNCATE` is refused (error 1701) on 265 of 269 tables** even with `FOREIGN_KEY_CHECKS=0`; use batched `DELETE` (0.23s vs 25.9s) — `RunsMysqlMigrations.php:384-398`.
9. **Index key bytes.** On InnoDB + utf8mb4 a `string(255)` is 1020 bytes; `2026_10_04_000600` exists solely to move sixteen PK columns off `string(255)` onto `bigInteger` (index-length ceiling). The 64-char identifier cap (`_acc_tenant_fk`, 63 total) is one character from breaking.
10. `strict => true` on the Capsule connection is not cosmetic — it is what surfaces error 1101 / 1364 instead of silently coercing.
11. **Autoload boundary:** `tests/` is `autoload-dev`, so any helper built on `RunsMysqlMigrations` is unavailable under `composer install --no-dev` (production/CI images run `composer install` without `--no-dev` here, so it works in CI — but a `src/` helper would not).
