<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\MySql;

use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;
use ReflectionClass;

/**
 * The shipped curated dial must APPLY on real MySQL 8.4 — not merely avoid the
 * four shapes a source scanner looks for.
 */
final class CuratedDialMigratesOnMysqlTest extends MySqlTestCase
{
    public function test_the_whole_shipped_dial_migrates_on_mysql(): void
    {
        $db = $this->migratedMysqlConnection();
        $tables = $this->mysqlTableNames();

        self::assertNotEmpty($tables, 'the migration run created no tables at all');

        // Every root table the curated dial creates, by name. Taken from the
        // dial's own migration filenames, never from a table list typed here.
        foreach ($this->expectedRootTables() as $table) {
            self::assertContains($table, $tables, "{$table} must exist on MySQL after the full dial");
        }
    }

    public function test_the_tenant_foreign_keys_exist_on_mysql_and_not_only_in_sqlite(): void
    {
        $db = $this->migratedMysqlConnection();

        $count = (int) $db->selectOne(
            "SELECT COUNT(*) AS c FROM information_schema.REFERENTIAL_CONSTRAINTS
              WHERE CONSTRAINT_SCHEMA = DATABASE()
                AND REFERENCED_TABLE_NAME = 'telegram_accounts'",
        )->c;

        // Assert the FLOOR against the MIGRATION'S OWN PIN, read by reflection
        // rather than transcribed. A transcription here is a second copy of the
        // dial and it drifts: this test said 265 while
        // 2026_10_04_000700's own `EXPECTED_TENANT_TABLES` had already moved to
        // 264 (commit da926d87 deleted a table), so the test failed against a
        // schema that was exactly right. MEASURED on real MySQL 8.4.11:
        // 266 `tf_*` tables exist, 264 of them carry the tenant FK, and the
        // two that do not are `tf_accounts` (it IS the tenant table) and this
        // harness's own fingerprint sentinel. 264 is the correct number.
        $expected = $this->expectedTenantTables();

        self::assertGreaterThanOrEqual(
            $expected,
            $count,
            "expected at least the {$expected} tenant FKs of 2026_10_04_000700 on MySQL; found {$count}. "
            .'If this is lower, the migration applied fewer constraints than it claims — which is '
            .'invisible to the SQLite track because SQLite accepts a superset.',
        );
    }

    /**
     * The tenant-table count `2026_10_04_000700` pins in its own source.
     *
     * WHY IT IS READ AND NOT WRITTEN DOWN: a hard-coded number here is a second
     * copy of a constant that already exists in the migration, and the two WILL
     * drift — which is exactly what happened, and it cost a red MySQL track on a
     * schema that was correct. A missing or non-integer constant is a loud
     * failure rather than a silent default, because "the pin moved and the test
     * did not follow" must never read as "the pin is fine".
     */
    private function expectedTenantTables(): int
    {
        $file = dirname(__DIR__, 2)
            .'/src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php';

        self::assertFileIsReadable($file, "the tenant-FK migration is missing at {$file}");

        // The migration file RETURNS its object (that is how the dial runs it),
        // and ReflectionClass reflects an object — it does not take a file path.
        $migration = require $file;

        self::assertIsObject($migration, "{$file} did not return a Migration object");

        $constant = (new ReflectionClass($migration))->getConstant('EXPECTED_TENANT_TABLES');

        self::assertIsInt(
            $constant,
            '2026_10_04_000700 no longer declares an integer EXPECTED_TENANT_TABLES. If the pin was '
            .'renamed or removed, fix THIS test to follow it — never substitute a number of your own, '
            .'because a second copy of a dial constant is what drifted in the first place.',
        );

        return $constant;
    }

    public function test_every_mirror_table_is_innodb(): void
    {
        $db = $this->migratedMysqlConnection();

        $nonInnoDb = $db->select(
            "SELECT TABLE_NAME AS name, ENGINE AS engine FROM information_schema.TABLES
              WHERE TABLE_SCHEMA = DATABASE() AND ENGINE <> 'InnoDB'",
        );

        self::assertSame(
            [],
            array_map(static fn (object $r): string => $r->name.' ('.$r->engine.')', $nonInnoDb),
            'a non-InnoDB table silently ignores every foreign key. This is invisible on SQLite, '
            .'which has no such engine split.',
        );
    }

    /**
     * Root tables the dial creates, read out of the dial's OWN migration text
     * so the list is never a second hand-typed copy.
     *
     * WHY THE SHAPE IS RESOLVED EXPLICITLY (measured 2026-10-05): the obvious
     * `glob($path)` mishandles `UpdateIngestor::migrationPaths()`'s mixed
     * list in BOTH directions. On the DIRECTORY entry it returns
     * `[the directory itself]`, so `file_get_contents()` reads a directory and
     * this method silently discovers NOTHING — the caller then loops over an
     * empty root list and every `assertContains` beneath it is vacuously
     * green, which is the exact failure this class exists to prevent. On a
     * plain FILE entry glob returns that file, so only the two entity anchors
     * were ever being read: 2 of the dial's 42 migrations.
     *
     * So each entry is resolved by shape and the file list is de-duplicated,
     * for the same reason migrationPaths() itself is: a migration must be read
     * once, and exactly once.
     *
     * ## WHY `ksort` AND NOT `sort` — MEASURED 2026-10-05 on real MySQL 8.4.11
     *
     * `$roots` is a SET, built as `$roots[$tableName] = true`, so its KEYS are
     * the table names and its VALUES are all `true`. `sort()` sorts by VALUE and
     * REINDEXES, which throws the table names away: the array becomes `[0 => true,
     * 1 => true, 2 => true, …]` and `array_keys()` then hands the caller the
     * INTEGERS 0…264 instead of the names.
     *
     * That is not a subtle degradation, it is the test asserting nothing about
     * the dial. Measured on a fully-migrated database with all 265 root tables
     * present, it failed with the literal message `0 must exist on MySQL after
     * the full dial` — a table named "0" that no migration has ever created.
     * `ksort()` sorts by key and preserves the key/value pairing, which is what
     * a set of names needs.
     *
     * @return list<string>
     */
    private function expectedRootTables(): array
    {
        $roots = [];
        $seen = [];

        foreach (UpdateIngestor::migrationPaths() as $path) {
            $files = is_dir($path) ? (glob($path.'/*.php') ?: []) : [$path];

            foreach ($files as $file) {
                if (isset($seen[$file])) {
                    continue;
                }

                $seen[$file] = true;
                $src = (string) file_get_contents($file);
                if (preg_match_all("/Schema::create\('(tf_[a-z0-9_]+)'/", $src, $m)) {
                    foreach ($m[1] as $name) {
                        $roots[$name] = true;
                    }
                }
            }
        }

        ksort($roots);

        return array_map(strval(...), array_keys($roots));
    }
}
