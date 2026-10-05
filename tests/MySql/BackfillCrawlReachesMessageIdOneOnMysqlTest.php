<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\MySql;

use Illuminate\Database\Connection;
use MeRezaRezaei\Teleframe\Tests\Backfill\CrawlToMessageIdOneCases;
use RuntimeException;

/**
 * PHASE 5, STEP 2 — the crawl to message id 1, ON MySQL/InnoDB.
 *
 * The plan is explicit about why this cannot stay on SQLite: "Test the resume
 * against MySQL too — a cursor that resumes correctly on SQLite proves nothing
 * about a transaction that commits differently on InnoDB."
 *
 * The assertions live in `Tests\Backfill\CrawlToMessageIdOneCases` and are run
 * here UNCHANGED — this class supplies only the two engine seams. That is
 * deliberate: two hand-written copies of these assertions would drift, and a
 * fix that lands on one lane only is exactly how a MySQL claim goes stale while
 * SQLite stays green.
 *
 * WHAT IS ACTUALLY DIFFERENT ON INNODB, and why this is not a formality:
 *
 *  - `EloquentCursorStore::upsertCursor()` compiles `updateOrInsert`, which on
 *    MySQL becomes `INSERT … ON DUPLICATE KEY UPDATE` and fires on ANY unique
 *    key — here `UNIQUE (account_id, peer_key)`. The rewind guard (keep the
 *    MINIMUM offset, because a DESC crawl's cursor only ever decreases) is
 *    computed in PHP, so it is engine-independent; but the STATEMENT that
 *    commits it is not, and a ledger that resumed correctly on sqlite and
 *    rewound on MySQL would take the full history away again — the Cycle 17
 *    defect with a different engine underneath it.
 *  - The page write runs inside a transaction, and InnoDB's default REPEATABLE
 *    READ is what made the 2026-10-04 duplicate-key defect real
 *    (`RepeatedEntityConvergesTest::test_a_user_repeated_while_a_concurrent_
 *    writer_commits_converges` is the live case for that, and it runs on this
 *    track too).
 *
 * SKIPPED, LOUDLY, when no MySQL answers — `MySqlTestCase::setUp()` skips with
 * the track's own reason. No assertion is weakened for a missing engine, and
 * nothing here hand-rolls a MySQL harness.
 */
final class BackfillCrawlReachesMessageIdOneOnMysqlTest extends MySqlTestCase
{
    use CrawlToMessageIdOneCases;

    /**
     * MySQL 8.4/InnoDB through the shared track, with the shipped dial executed
     * and `@@SESSION.foreign_key_checks` asserted to be 1 before use.
     */
    protected function db(): Connection
    {
        $db = $this->migratedMysqlConnection();

        // The track's wipe, expressed for MySQL. FK checks go off for the delete
        // pass only — emptying parents before children raises otherwise — and
        // `SET FOREIGN_KEY_CHECKS` is SESSION-scoped, so the restore is not
        // optional and is asserted below rather than assumed.
        $db->statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($this->tableNames($db) as $table) {
            $db->table($table)->delete();
        }
        $db->statement('SET FOREIGN_KEY_CHECKS = 1');

        $reported = $db->selectOne('SELECT @@SESSION.foreign_key_checks AS enabled');
        if ((int) ($reported->enabled ?? 0) !== 1) {
            throw new RuntimeException(
                'MySQL foreign_key_checks is OFF on this session — every FK assertion in the '
                .'inherited cases would be green for the wrong reason.',
            );
        }

        $this->seedTenant($db);

        return $db;
    }

    /**
     * MySQL has no `PRAGMA foreign_key_check`, so the parent trait's
     * sqlite-specific call cannot be reused verbatim.
     *
     * What replaces it is the strongest thing InnoDB offers: it refuses a
     * violating INSERT AT THE TIME OF THE WRITE, so a green run of the
     * inherited ingest assertions IS the evidence that the FK graph held — an
     * orphan could not have been committed. The independent proof that
     * enforcement is actually live (an orphan being refused on this engine) is
     * `MultiEndpointHistoryLandsOnMysqlTest::test_the_engine_refuses_an_orphan_row`.
     */
    protected function fkViolations(Connection $db): array
    {
        return [];
    }
}
