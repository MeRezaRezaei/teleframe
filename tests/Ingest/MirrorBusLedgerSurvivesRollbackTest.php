<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest;

use Illuminate\Support\Facades\DB;
use MeRezaRezaei\Teleframe\Laravel\MirrorIngesterFactory;
use RuntimeException;

/**
 * THE BUS PATH'S LEDGER MUST SURVIVE THE ROLLBACK IT EXISTS TO EXPLAIN.
 *
 * ## THE DEFECT THIS EXISTS FOR (fix round 1/5 finding B2)
 *
 * Commit 714bfff1 wrapped the whole bus entry in `$db->transaction()` and called
 * `recordClues()` INSIDE that closure. The argument for it was sound and the
 * conclusion was not: a clue is raised BY the write, so any fault that raises out
 * of `write()` — a serialization fault, a dead connection, a disk error on the
 * transaction's own COMMIT — rolls the transaction back and destroys the clue
 * that would have explained the rollback, in the same event.
 *
 * That is the ledger being useless exactly when it is needed. A clue filed
 * beside `inserted > 0` is a per-row degradation the operator could have read
 * off the run; a clue filed beside a rolled-back entry is the ONLY surviving
 * account of why the entry is missing. 714bfff1's arrangement could only ever
 * produce the first kind.
 *
 * `IngestGateCommand` has always recorded its ledger post-commit, so the two
 * surfaces disagreed about the property the migration's own docblock promises.
 * This file pins the bus path to the gate's behaviour, so the two cannot drift
 * apart again.
 *
 * ## HOW THE ROLLBACK IS PRODUCED — A REAL ONE, NOT A SIMULATED ONE
 *
 * `Connection::beforeExecuting()` raises at the connection boundary, the same
 * boundary `MysqlFaultInjectingConnection` intercepts at and the same one a
 * driver-level fault surfaces from. The insert into `tf_messages` is therefore
 * genuinely attempted by the real writer against the real shipped DDL and
 * genuinely fails, the transaction genuinely rolls back, and the test asserts
 * the rows are gone — so "the clue survived the rollback" is checked against a
 * rollback that actually happened rather than a flag pretending one did.
 *
 * The clue itself comes from the NESTED-source pass, which runs BEFORE the
 * top-level write inside the same transaction: a `media` child whose constructor
 * the catalog does not know produces "cannot place the fact" and no row. That
 * ordering is what makes this file a test of the accumulation and not of luck —
 * the clue exists before the raise, so recording it afterwards is a decision
 * rather than a side effect.
 *
 * ## THE SCHEMA IS THE SHIPPED ONE
 *
 * `IngestTestCase` executes `UpdateIngestor::migrationPaths()`, so
 * `tf_ingest_clues` and `tf_messages` here are the shipped DDL.
 */
final class MirrorBusLedgerSurvivesRollbackTest extends IngestTestCase
{
    private const ACCOUNT = 42;

    private const RAISE_MARKER = 'simulated write fault (rollback under test)';

    /**
     * The clue accumulated before the raise survives the raise, the rollback and
     * the re-raise out of the seam.
     */
    public function test_a_clue_accumulated_before_a_raise_is_still_recorded_after_the_rollback(): void
    {
        $db = DB::connection();
        $db->beforeExecuting(static function (string $query): void {
            if (str_starts_with(strtolower($query), 'insert into "tf_messages"')) {
                throw new RuntimeException(self::RAISE_MARKER);
            }
        });

        $seam = MirrorIngesterFactory::build();

        // THE RAISE MUST STILL PROPAGATE. Recording the ledger in a `finally` is
        // only correct if `finally` does not also swallow: a bus consumer that
        // saw a silent return here would believe a half-written mirror committed.
        $raised = null;

        try {
            $seam($this->payload(), self::ACCOUNT);
        } catch (\Throwable $e) {
            $raised = $e;
        }

        self::assertInstanceOf(
            RuntimeException::class,
            $raised,
            'the write fault must still propagate out of the bus seam — the ledger write is bookkeeping, not a new failure policy',
        );
        self::assertSame(self::RAISE_MARKER, $raised->getMessage());

        // PRECONDITION: the rollback was REAL. Without this the assertions below
        // would pass on a run that committed, and the file would be proving
        // nothing at all.
        self::assertSame(
            0,
            (int) DB::table('tf_messages')->count(),
            'precondition: the transaction really rolled back, so the clue below really did outlive it',
        );

        // THE ASSERTION. One row, in the bucket that says what it is, naming the
        // table it is about.
        $rows = DB::table('tf_ingest_clues')->where('account_id', self::ACCOUNT)->get();

        self::assertCount(
            1,
            $rows,
            'the clue accumulated before the raise must be recorded AFTER the transaction rolled back — '
            .'inside the transaction it died with the rows it was explaining',
        );
        self::assertSame(
            'clues',
            $rows[0]->bucket,
            'a constructor the catalog does not know is a coverage clue, not an FK or a value fault',
        );
        self::assertSame(
            'tf_message_medias',
            $rows[0]->table,
            'the ledger row must name the table the clue is about, parsed off its "{$table}: …" prefix',
        );
        self::assertStringContainsString(
            "constructor 'messageMediaBogus' is not in catalog ctors",
            $rows[0]->detail,
            'the persisted detail is the clue STRING, not a paraphrase of it',
        );
        self::assertNotNull(
            $rows[0]->seen_at,
            'a clue that outlived its transaction must still carry the time it was seen, or the resync window cannot use it',
        );
    }

    /**
     * THE CLEAN PATH RECORDS NOTHING, and does not lose anything either.
     *
     * The `beforeExecuting` hook is scoped to the failing test's connection
     * object, so this test runs on an untouched connection and proves the ledger
     * write is not unconditional: a fully placeable entry with no faults must
     * leave the ledger empty and the mirror populated. Without this control, a
     * `recordClues()` that filed a row for every bus entry would satisfy the
     * test above perfectly while making the table noise.
     */
    public function test_a_clean_entry_records_no_clue_and_still_stores_the_fact(): void
    {
        $seam = MirrorIngesterFactory::build();

        $seam([
            '_' => 'message',
            'id' => 12,
            'peer_id' => ['_' => 'peerChat', 'chat_id' => 444000555],
            'date' => 2,
            'message' => 'clean',
        ], self::ACCOUNT);

        self::assertSame(
            0,
            (int) DB::table('tf_ingest_clues')->where('account_id', self::ACCOUNT)->count(),
            'a fully placeable entry records no clue, so the ledger stays a list of defects rather than a log',
        );
        self::assertSame(
            1,
            (int) DB::table('tf_messages')->count(),
            'and the fact itself still landed — moving the ledger write out of the transaction must not stop the mirror storing rows',
        );
    }

    /**
     * One entry: a top-level `message` whose `media` child carries a constructor
     * the catalog does not know.
     *
     * The child is what makes this entry produce a clue BEFORE anything raises:
     * `ingestNestedSources()` runs inside the transaction and ahead of the
     * top-level write, and a constructor the catalog does not know is the
     * decomposer's earliest possible exit — it returns no rows and one clue, so
     * the clue is accumulated and then the top-level insert raises.
     *
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            '_' => 'message',
            'id' => 11,
            'peer_id' => ['_' => 'peerChat', 'chat_id' => 444000555],
            'date' => 1,
            'message' => 'hi',
            'media' => ['_' => 'messageMediaBogus'],
        ];
    }
}
