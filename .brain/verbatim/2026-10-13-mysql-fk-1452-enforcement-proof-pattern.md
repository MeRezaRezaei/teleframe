PROOF lane, teleframe repo at /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command bounded with `timeout -k 5 <secs>`. Do NOT run tests/MySql — it needs TELEFRAME_MYSQL=1 and a live 8.4 server; reading is enough for this task.

Goal: extract the EXACT existing pattern for proving a foreign key actually fires on MySQL, so a plan can require the same proof per family rather than hand-waving it.

1. `timeout -k 5 30 ls -1 tests/MySql/` and `timeout -k 5 30 ls -1 tests/Concerns/` — inventory.

2. Read `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` and `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` IN FULL. Report verbatim:
   - the exact assertions that read `$e->errorInfo[1]` (the DRIVER slot) rather than SQLSTATE, and the literal error number asserted (should be 1452)
   - the exact CONTROL half — the assertion proving the same orphan lands with `SET SESSION foreign_key_checks = 0`. Quote it.
   - how the migrated MySQL connection is obtained (which trait / base class / method)
   - how the tenant is seeded
   - any gate that makes the test REFUSE TO SKIP rather than skip silently

3. Read `tests/Concerns/RunsMysqlMigrations.php` IN FULL and report every method it provides, exact signatures: `mysqlConnectionConfig()`, `mysqlLifecyclePdo()`, `mysqlTrackEnabled()`, `dropAndCreateMysqlDatabase()`, and anything else. Quote the signatures.

4. Read `tests/MySql/MySqlTestCase.php` and report the exact method that yields a migrated connection, its signature, and what it does about cleanup.

5. Check whether the MySQL track is runnable here AT ALL: `timeout -k 5 20 printenv TELEFRAME_MYSQL` and `timeout -k 5 20 printenv TELEFRAME_MYSQL_DATABASE`. Report whether they are set. Also report what `mysqlTrackEnabled()` keys off.

6. Report which CI job runs tests/MySql: `timeout -k 5 30 grep -n "mysql-tests\|mysql:8.4\|TELEFRAME_MYSQL" .gitlab-ci.yml | head -30`, and say whether that job currently exists in the file.

Return ONLY those six answers, with file:line references and verbatim code for the 1452 assertion and its control half. No preamble.

I'll work through the six items.

**1. Inventory**

`tests/MySql/` (18 files): BackfillCrawlReachesMessageIdOneOnMysqlTest.php · CuratedDialMigratesOnMysqlTest.php · DropFalseSiblingForeignKeyOnMysqlTest.php · EveryClassifiedEndpointIngestsOnMysqlTest.php · ForeignKeysAreEnforcedOnMysqlTest.php · MySqlTestCase.php · MysqlTrackIsReachableTest.php · PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php · RelationGraphTraversesOnMysqlTest.php · TfBotFamilyFkOnMysqlTest.php · TfBytesColumnsAreUnboundedOnMysqlTest.php · TfChannelParticipantsFamilyFkOnMysqlTest.php · TfChannelsFamilyFkOnMysqlTest.php · TfDialogFiltersFamilyFkOnMysqlTest.php · TfSavedStarGiftsFamilyFkOnMysqlTest.php · TfTodoListsTitleTextIsNotNullOnMysqlTest.php · TfUsersFamilyFkOnMysqlTest.php · UpdateDifferencesMiscFamilyFkOnMysqlTest.php

`tests/Concerns/` (5 files): AssertsEndpointInsertObligations.php · RunsMysqlMigrations.php · RunsPostgresMigrations.php · ShardPartitionTest.php · TestSuiteRegistrationTest.php

**2. The 1452 assertions, driver slot, control half, connection, seeding, skip gate**

Two families, both reading `$e->errorInfo[1]`:

`tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php:90-95`
```php
        // MySQL reports 1452 in errorInfo[1] — the DRIVER slot — never in the
        // SQLSTATE slot (which is the generic HY000/23000). Asserting the driver
        // code is what makes this MySQL evidence rather than "some error happened".
        self::assertSame(
            1452,
            (int) ($thrown->errorInfo[1] ?? 0),
            'expected MySQL error 1452 (cannot add or update a child row); got: '
            .$thrown->getMessage().' / errorInfo='.json_encode($thrown->errorInfo),
        );
```

`tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:546-550` (per-endpoint sweep)
```php
            // THE DRIVER SLOT, never SQLSTATE.
            $driver = (int) ($thrown->errorInfo[1] ?? 0);
            if ($driver !== 1452) {
                $wrongCode[$ctor] = 'driver code '.$driver.' / '.json_encode($thrown->errorInfo);
            }
```
plus `EveryClassifiedEndpointIngestsOnMysqlTest.php:860-865`
```php
        self::assertSame(
            1452,
            (int) ($thrown->errorInfo[1] ?? 0),
            'the carrier raised, but not with MySQL 1452. Read the DRIVER slot, not the SQLSTATE: '
            .json_encode($thrown->errorInfo),
        );
```

Control half #1 — same file, same insert, permissive session (`ForeignKeysAreEnforcedOnMysqlTest.php:51-71`):
```php
        // ---- CONTROL HALF: enforcement OFF, the orphan MUST land. ----
        $landed = false;
        $db->statement('SET SESSION foreign_key_checks = 0');
        try {
            $db->table('tf_messages')->insert($this->orphanRow(messageId: 1));
            $landed = $db->table('tf_messages')
                ->where('account_id', self::ORPHAN_ACCOUNT_ID)
                ->exists();
        } finally {
            $db->statement('SET SESSION foreign_key_checks = 1');
        }

        self::assertTrue(
            $landed,
            'with foreign_key_checks = 0 the orphan MUST land. If it did not, this control half '
            .'is not measuring what it claims and the refusal half below proves nothing.',
        );

        // The control row is removed so the enforced half measures the SECOND
        // insert alone and the table is left holding exactly what it should.
        $db->table('tf_messages')->where('account_id', self::ORPHAN_ACCOUNT_ID)->delete();
```

Control half #2 — the standalone control test (`EveryClassifiedEndpointIngestsOnMysqlTest.php:600-641`):
```php
    public function test_the_refusal_is_not_vacuous_the_orphan_lands_with_foreign_key_checks_off(): void
    {
        $db = $this->migratedMysqlConnection();

        $payload = self::endpointFixtures()['updateNewMessage'] ?? null;
        self::assertIsArray($payload, 'updateNewMessage must have a fixture — see the backlog gate');

        $fabricated = self::FABRICATED_BASE;

        $landed = false;
        $db->statement('SET SESSION foreign_key_checks = 0');
        try {
            (new UpdateIngestor)->ingest($payload, $fabricated);
            $landed = $db->table('tf_updates')->where('account_id', $fabricated)->exists();
        } finally {
            // Restored in a finally, so a raise below cannot leave the session
            // permissive for the rest of the process.
            $db->statement('SET SESSION foreign_key_checks = 1');
        }

        self::assertTrue(
            $landed,
            'with foreign_key_checks = 0 the orphan MUST land. It did not, so this control half is not '
            .'measuring what it claims and the 1452 refusal assertion above proves nothing.',
        );

        self::assertSame(
            1,
            (int) $db->selectOne('SELECT @@SESSION.foreign_key_checks AS fk')->fk,
            'foreign_key_checks was not restored to 1. Every later assertion in this process would then '
            .'be measuring a permissive session.',
        );

        // And the mirror row the orphan fact log implies is genuinely present,
        // so the control half did not merely create a fact row and stop.
        self::assertSame(
            1,
            $db->table('tf_messages')->where('account_id', $fabricated)->where('id', self::ENDPOINT_MESSAGE_ID)->count(),
            'the orphan reached tf_updates but no tf_messages row landed, so this control half only '
            .'proved the fact log is permissive — not that the same endpoint write the refusal gate '
            .'measured would otherwise succeed.',
        );
    }
```

Enforcement precondition asserted before any of it: `MySqlTestCase.php:219-229` reads `SELECT @@SESSION.foreign_key_checks AS enabled, @@SESSION.transaction_isolation AS isolation` and asserts `1`; `EveryClassifiedEndpointIngestsOnMysqlTest.php:256-270` re-asserts both `foreign_key_checks` and `STRICT_TRANS_TABLES`.

Connection: `$this->migratedMysqlConnection()`, declared `final protected function migratedMysqlConnection(): Connection` at `MySqlTestCase.php:127`. Both test classes `extends MySqlTestCase`, which `use RunsMysqlMigrations;` (`MySqlTestCase.php:57`).

Tenant seeding — a private per-file method, not shared:
```php
// ForeignKeysAreEnforcedOnMysqlTest.php:154-165
    private function seedTenant(Connection $db, int $userId): void
    {
        $row = [
            'user_id' => $userId,
            'label' => 'mysql-track-'.$userId,
            'type' => 'user',
            'dc_id' => 2,
        ];

        $this->assertRowCoversRequiredColumns($db, 'telegram_accounts', $row);
        $db->table('telegram_accounts')->insert($row);
    }
```
```php
// EveryClassifiedEndpointIngestsOnMysqlTest.php:1413-1421
    private function seedTenant(Connection $db, int $userId): void
    {
        $db->table('telegram_accounts')->insert([
            'user_id' => $userId,
            'label' => 'mysql-endpoint-'.$userId,
            'type' => 'user',
            'dc_id' => 2,
        ]);
    }
```
Keyed on `user_id`, never `id` — `2026_10_04_000700` lands the tenant FKs on `telegram_accounts.user_id`. The FK file additionally gates the fixture with `assertRowCoversRequiredColumns()` (`:221-263`), which reads `information_schema.COLUMNS` and refuses a payload naming a column the engine lacks or omitting a NOT NULL/no-default/non-auto-increment column.

Refuse-to-skip gates:
- `MySqlTestCase.php:92-97` — `setUp()` calls `self::markTestSkipped(...)` **only** when `! static::mysqlTrackEnabled()`.
- `RunsMysqlMigrations.php:147-164` — `mysqlTrackEnabled()` returns `true` unconditionally on `TELEFRAME_MYSQL=1` *before* ever opening a socket, so under the force flag there is no skip path and an unreachable server raises the real PDO error.
- `MysqlTrackIsReachableTest.php:47-53` — the skip is additionally conditional on `! $this->mysqlTrackIsForced()`; the driver-name and `/^8\.4\./` version assertions (`:62-65`) always run and fail a wrong server.
- The FK refusal tests also make missing endpoints RED rather than skipped: `EveryClassifiedEndpointIngestsOnMysqlTest.php:444-458` asserts `$noFixture === []` with the message "left RED and COUNTED rather than skipped — a skipped row is invisible in a count".

**3. `tests/Concerns/RunsMysqlMigrations.php` — full method list**

```php
protected static ?array $mysqlConfigCache = null;                                      // :68

protected static function mysqlConnectionConfig(): array                               // :71 // @return array{host:string,port:string,database:string,username:string,password:string}

protected static function mysqlDsn(?string $database = null): string                   // :113

protected static function mysqlLifecyclePdo(): PDO                                    // :126

protected static function mysqlTrackEnabled(): bool                                    // :147

protected function dropAndCreateMysqlDatabase(?string $database = null): void          // :171

protected const SENTINEL_TABLE_NAME = 'teleframe_harness_dial_fingerprint';            // :211protected const SENTINEL_FK_TABLE_NAME = 'teleframe_harness_dial_fk';                  // :221

private static function fkIdentity(array|object $row): array                            // :238    // @param  array<string,mixed>|object  $row
    // @return array{table:string, constraint:string}

protected static function mysqlForeignKeyIdentities(?PDO $pdo = null): array // :274

protected static function mysqlDialFingerprint(): string                               // :304

protected static function mysqlDialIsInstalled(?string $database = null): bool          // :329

protected static function mysqlRecordedForeignKeyDigest(PDO $pdo): ?string              // :360

protected static function mysqlForeignKeyDigest(?PDO $pdo = null): string               // :375

protected function resetMysqlData(?string $database = null): array                     // :445

private function dropForeignKeysTheDialDidNotInstall(PDO $pdo): array                  // :509

protected function stampMysqlDialSentinel(?string $database = null): void              // :572

protected function prepareMysqlSchemaForTest(): void                                   // :644

public static function mysqlMigrationFiles(): array                                    // :680
```
Password resolution is deliberately not `?:` (`:102-109`): `getenv()` `false` (unset) → `TrackLocal!2026`; `''` (set empty, which is CI's `mysql:8.4` + `MYSQL_ALLOW_EMPTY_PASSWORD=yes`) stays empty. Measured on pipeline 1592, where the `?:` collapse produced 56 `Access denied for user 'root'@'2001:db8:1::6' (using password: YES)` errors.

**4. `tests/MySql/MySqlTestCase.php`**

`final protected function migratedMysqlConnection(): Connection` at `:127`. Cleanup:
- Per-instance memo `$this->migrated` (`:62`), returned on repeat calls — avoids re-running the dial onto a database that already has every table.
- Process-wide static `self::$processMigrated` + `self::$processFingerprint` (`:84`, `:86`) bound to `mysqlDialFingerprint()`; the dial costs ~440s so it is installed once per process.
- `tearDown()` (`:103-116`) nulls `self::$processMigrated`/`$processFingerprint` whenever the fingerprint no longer matches `static::mysqlDialFingerprint()` — a changed migration set can never be served from the old connection — then nulls `$this->migrated`, restores `Container::setInstance()` and calls `Facade::clearResolvedInstances()`.
- Row-level reset between tests is `prepareMysqlSchemaForTest()` (trait, `:644`) → `resetMysqlData()`: batched `DELETE` (never `TRUNCATE`, which MySQL refuses with 1701 on 265 of 269 tables even with `FOREIGN_KEY_CHECKS = 0`), plus dropping any FK a test added and did not drop.
- The file also provides `final protected function mysqlTableNames(): array` (`:288`), excluding both sentinel tables.

**5. Runnability here**

Neither variable is set: `printenv TELEFRAME_MYSQL` → exit 1, `printenv TELEFRAME_MYSQL_DATABASE` → exit 1. **The track is NOT runnable here.** It is registered as a suite (`phpunit.xml.dist:43-44`, `<testsuite name="MySql">` → `tests/MySql`) but every class skips at `setUp()`.

`mysqlTrackEnabled()` keys off, in order:
1. `TELEFRAME_MYSQL_SKIP === '1'` → `false` (`:149-151`).
2. `TELEFRAME_MYSQL === '1'` → `true`, no socket opened (`:153-155`).
3. Otherwise probe: `self::mysqlLifecyclePdo()->query('SELECT 1')` → `true` on success, `false` on `PDOException` (`:157-163`).

Connection config defaults (`:104-110`): host `127.0.0.1`, port `3306`, database `teleframe_mysql_track`, user `teleframe_track`, password `TrackLocal!2026`.

**6. CI job**

`grep -n "mysql-tests\|mysql:8.4\|TELEFRAME_MYSQL" .gitlab-ci.yml` returns **zero matches**. The whole file (831 lines) has exactly one `mysql` mention, a comment at line 30 (`* the PostgreSQL track (tests/Pg) and the MySQL track (tests/MySql)`), and exactly one job: `publish-public` at `:215`. **No `mysql-tests` job currently exists in `.gitlab-ci.yml`.**

The job lives on GitHub: `.github/workflows/db-tracks.yml:499` `mysql-tests:` / `:500` `name: mysql-tests (mysql:8.4)`, service image `mysql:8.4` (`:518`), env `TELEFRAME_MYSQL: "1"`, host `mysql`, port `3306`, database `teleframe_mysql_track`, user `root`, empty password (`:564-569`), running `vendor/bin/phpunit tests/MySql` (`:752`). `db-tracks.yml` cites `.gitlab-ci.yml:585-717` as the source for those blocks — a stale cross-reference to a job that is not in that file.
