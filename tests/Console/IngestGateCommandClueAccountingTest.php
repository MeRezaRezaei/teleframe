<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Console;

use Illuminate\Support\Facades\DB;
use MeRezaRezaei\Teleframe\Ingest\ChunkFetcher;
use MeRezaRezaei\Teleframe\Ingest\PtsWatermark;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;
use MeRezaRezaei\Teleframe\Laravel\Console\IngestGateCommand;
use MeRezaRezaei\Teleframe\Laravel\Providers\TeleframeServiceProvider;
use MeRezaRezaei\Teleframe\Tests\Support\ArrayRedis;
use Orchestra\Testbench\TestCase as TestbenchTestCase;

/**
 * A coverage gap must be RECORDED, must FAIL the gate, and must NOT advance
 * the watermark.
 *
 * Measured 2026-10-02: nothing persisted the decomposer's clues (434 text
 * columns scanned for all eight clue substrings -> 0 hits; 0 tables with a
 * clue/ledger/telemetry column). IngestGateCommand failed only on fkClues,
 * so the decomposer's own coverage signals never affected the exit code while
 * it printed "Integrity OK — full schema is correct for this chunk". And the
 * watermark was persisted BEFORE the clue check, so a failing run advanced the
 * cursor over data it had just failed to place — with monotonic cursors, that
 * data falls outside the resync window and is never revisited.
 *
 * THE SCHEMA IS THE SHIPPED ONE. This suite runs `UpdateIngestor::migrationPaths()`
 * (the whole curated dial plus the off-dial entity anchors) against sqlite
 * :memory: exactly like `IngestGateCommandTest`, rather than hand-typing the
 * DDL — `ShippedStoreSchema` exists precisely because a transcribed second copy
 * of a migration silently drifts.
 *
 * FK ENFORCEMENT IS NOT ASSERTED and is not needed: the clue this suite drives
 * is raised by the DECOMPOSER (a constructor the catalog does not know), which
 * never reaches an insert at all. `foreign_key_constraints` is off here, so
 * nothing in this file may be read as a statement about FK behaviour.
 *
 * @property ?ArrayRedis $redis
 */
final class IngestGateCommandClueAccountingTest extends TestbenchTestCase
{
    private const ACCOUNT = 42;

    private const PRIOR_PTS = 3;

    private const NEXT_PTS = 11;

    private ?ArrayRedis $redis = null;

    protected function getApplicationBasePath()
    {
        return dirname(__DIR__, 2);
    }

    protected function getPackageProviders($app): array
    {
        return [TeleframeServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    /**
     * A constructor the catalog does not know produces the decomposer's OWN
     * clue — "cannot place the fact" — and no row. That is the coverage gap
     * the gate used to print and then forgive.
     */
    public function test_a_decomposer_coverage_clue_is_persisted_and_fails_the_gate(): void
    {
        $this->migrateMirror();
        $this->bind($this->fetcher(mysteryCtor: true));

        $this->artisan('teleframe:ingest:gate', ['account' => (string) self::ACCOUNT])
            ->doesntExpectOutputToContain('Integrity OK')
            ->assertExitCode(1);

        // (1) PERSISTED. The clue is a row, in its OWN bucket. The bucket is
        // asserted as 'clues' and not as 'fkClues' on purpose: this fault never
        // reached an insert, and filing a decomposer coverage gap under the
        // foreign-key axis would send the next reader to the relationship graph
        // instead of to the catalog.
        $rows = DB::table('tf_ingest_clues')
            ->where('account_id', self::ACCOUNT)
            ->where('bucket', 'clues')
            ->get();

        self::assertCount(1, $rows, 'a decomposer coverage gap must be persisted exactly once');
        self::assertSame(
            'tf_messages',
            $rows[0]->table,
            'the table name is parsed out of the clue\'s "{$table}: …" prefix so a ledger row can be grouped by table',
        );
        self::assertStringContainsString(
            "constructor 'messageMystery' not found in catalog",
            $rows[0]->detail,
            'the persisted detail is the clue STRING, not a paraphrase of it',
        );

        self::assertSame(
            0,
            (int) DB::table('tf_ingest_clues')->where('account_id', self::ACCOUNT)->where('bucket', 'fkClues')->count(),
            'a decomposer coverage gap is NOT an fkClue; the buckets stay distinct axes',
        );

        // (3) THE WATERMARK DID NOT MOVE. A failing chunk must leave the cursor
        // where it was, or the chunk falls outside the next resync window and
        // is never looked at again.
        self::assertSame(
            (string) self::PRIOR_PTS,
            $this->redis->hget('tg:pts:'.self::ACCOUNT, 'pts'),
            'a failing run must not advance the watermark over data it just failed to place',
        );
    }

    /**
     * The positive control: a clean chunk must still advance, or Task 1.2 has
     * broken the ingest loop rather than instrumented it.
     */
    public function test_a_chunk_with_no_clues_advances_the_watermark(): void
    {
        $this->migrateMirror();
        $this->bind($this->fetcher());

        $this->artisan('teleframe:ingest:gate', ['account' => (string) self::ACCOUNT])
            ->expectsOutputToContain('Integrity OK')
            ->assertExitCode(0);

        self::assertSame(
            (string) self::NEXT_PTS,
            $this->redis->hget('tg:pts:'.self::ACCOUNT, 'pts'),
            'a clean run still advances the cursor — the fix instruments the loop, it does not stall it',
        );
        self::assertSame(
            0,
            (int) DB::table('tf_ingest_clues')->where('account_id', self::ACCOUNT)->count(),
            'a clean run records no clues, so the ledger is a list of defects rather than noise',
        );
    }

    private function migrateMirror(): void
    {
        $this->artisan('migrate', [
            '--force' => true,
            '--realpath' => true,
            '--path' => UpdateIngestor::migrationPaths(),
        ])->assertExitCode(0);
    }

    /**
     * Bind the two seams the gate owns: the wire fetcher and the watermark
     * store. The watermark is seeded with a PRIOR state, so "unchanged" is a
     * value the test can read rather than an absence it has to infer.
     */
    private function bind(ChunkFetcher $fetcher): void
    {
        $this->app->bind(
            IngestGateCommand::FETCHER_KEY,
            fn (): callable => fn (int $accountId): ChunkFetcher => $fetcher,
        );
        $this->app->singleton(PtsWatermark::class, function () {
            $redis = new ArrayRedis;
            $watermark = new PtsWatermark($redis);
            $watermark->put(self::ACCOUNT, ['pts' => self::PRIOR_PTS, 'date' => 1, 'qts' => 1, 'seq' => 1]);
            $this->redis = $redis;

            return $watermark;
        });
    }

    /**
     * A `updates.difference` fixture. With `$mysteryCtor` it carries one extra
     * `new_messages` entry whose constructor is in NO catalog entry, which is
     * the cheapest reproducible way to make the DECOMPOSER — not the writer —
     * raise a coverage clue. The rest of the chunk is well formed, so the run
     * lands real rows and the failure is attributable to that one clue alone.
     */
    private function fetcher(bool $mysteryCtor = false): ChunkFetcher
    {
        return new class($mysteryCtor, self::NEXT_PTS) implements ChunkFetcher
        {
            public function __construct(
                private readonly bool $mysteryCtor,
                private readonly int $nextPts,
            ) {}

            public function getState(): array
            {
                return ['pts' => $this->nextPts, 'date' => 1726000000, 'qts' => 2, 'seq' => 5];
            }

            public function getDifference(array $state, ?array $priorState = null): array
            {
                $messages = [
                    [
                        '_' => 'message',
                        'id' => 7,
                        'peer_id' => ['_type' => 2, '_id' => 900],
                        'date' => 1726000000,
                        'message' => 'gate proof',
                    ],
                ];

                if ($this->mysteryCtor) {
                    $messages[] = ['_' => 'messageMystery', 'id' => 8, 'date' => 1726000000];
                }

                return [
                    '_' => 'updates.difference',
                    'new_messages' => $messages,
                    'users' => [
                        ['_' => 'user', 'id' => 101, 'verified' => true],
                    ],
                    'chats' => [
                        ['_' => 'chat', 'id' => 900, 'title' => 'gate lab', 'participants_count' => 3, 'date' => 1726000000, 'version' => 1],
                    ],
                    'state' => [
                        '_' => 'updates.state',
                        'pts' => $this->nextPts, 'qts' => 2, 'date' => 1726000000, 'seq' => 5,
                    ],
                ];
            }
        };
    }
}
