<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\MySql;

use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;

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

        // Measured expectation: the 265 tenant FKs of 2026_10_04_000700, plus
        // whatever 2026_10_04_000200 retargeted. Assert the FLOOR, not a
        // transcription — a transcription here is a second copy of the dial and
        // it drifts the moment a migration is added.
        self::assertGreaterThanOrEqual(
            265,
            $count,
            "expected at least the 265 tenant FKs of 2026_10_04_000700 on MySQL; found {$count}. "
            .'If this is lower, the migration applied fewer constraints than it claims — which is '
            .'invisible to the SQLite track because SQLite accepts a superset.',
        );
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

    /** @return list<string> */
    private function expectedRootTables(): array
    {
        $roots = [];
        foreach (UpdateIngestor::migrationPaths() as $path) {
            foreach (glob($path) ?: [] as $file) {
                $src = (string) file_get_contents($file);
                if (preg_match_all("/Schema::create\('(tf_[a-z0-9_]+)'/", $src, $m)) {
                    foreach ($m[1] as $name) {
                        $roots[$name] = true;
                    }
                }
            }
        }
        sort($roots);

        return array_keys($roots);
    }
}
