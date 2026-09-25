<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Console;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use MeRezaRezaei\Teleframe\Backfill\CursorStoreContract;
use MeRezaRezaei\Teleframe\Backfill\EloquentCursorStore;
use MeRezaRezaei\Teleframe\Core\Exceptions\Rpc\FloodWaitException;
use MeRezaRezaei\Teleframe\Core\Services\UserAccountScope;
use MeRezaRezaei\Teleframe\Laravel\Console\BackfillCommand;
use MeRezaRezaei\Teleframe\Tests\Ingest\IngestTestCase;
use MeRezaRezaei\Teleframe\Tests\Support\FakeUserScope;
use RuntimeException;
use Throwable;

/**
 * teleframe:backfill (plan Phase 3, Task 4): FetchQueue + Task-5
 * BackfillWorker driven end-to-end against canned messages.getHistory
 * pages. The default batch ingester writes into the migrated sqlite
 * truth; the scope is swapped through the command's container seam —
 * no network anywhere.
 */
final class BackfillCommandTest extends IngestTestCase
{
    public function test_requires_account_and_peer(): void
    {
        $this->artisan('teleframe:backfill')
            ->expectsOutput('Both --account=<id> and --peer=<peer> are required (or pass --full/--discover).')
            ->assertExitCode(1);
    }

    public function test_discover_only_enumerates_dialogs_without_writing(): void
    {
        $scope = new ScriptedHistoryScope([]);
        $scope->dialogPages = [[
            '_' => 'messages.dialogsSlice',
            'count' => 1,
            'dialogs' => [
                ['_' => 'dialog', 'peer' => ['_' => 'peerUser', 'user_id' => 7], 'top_message' => 20, 'date' => 9],
            ],
            'chats' => [],
            'users' => [['_' => 'user', 'id' => 7, 'access_hash' => '777']],
        ]];
        $this->bindScope($scope);

        $this->artisan('teleframe:backfill', ['--account' => 7, '--discover' => true])
            ->expectsOutput('discovered 1 dialog(s) for account=7')
            ->assertExitCode(0);

        self::assertSame(0, DB::table('tf_messages')->where('account_id', 7)->count(), '--discover never writes');
        self::assertSame([], $scope->historyCalls, '--discover never crawls history');
    }

    public function test_full_backfill_prints_per_peer_and_total_lines(): void
    {
        $this->bindScope(new ScriptedHistoryScope([
            'chat' => [
                [['id' => 30, '_' => 'message', 'message' => 'oldest', 'date' => 1_700_000_030, 'out' => false, 'peer_id' => ['_' => 'peerUser', 'user_id' => 5]]],
                [],
            ],
        ]));

        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--budget' => 10])
            ->expectsOutput('chat {messages:1, requests:2, offset_id:30, status:done}')
            ->expectsOutput('backfill account=7 {messages:1, requests:2, status:done} — 1 done, 0 dead, 0 queued')
            ->assertExitCode(0);
    }

    public function test_fetched_pages_ingest_into_the_truth(): void
    {
        $this->bindScope(new ScriptedHistoryScope([
            'chat' => [
                [['id' => 30, '_' => 'message', 'message' => 'oldest', 'date' => 1_700_000_030, 'out' => false, 'peer_id' => ['_' => 'peerUser', 'user_id' => 5]]],
                [],
            ],
        ]));

        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat']])->assertExitCode(0);

        self::assertSame(1, DB::table('tf_messages')->where('account_id', 7)->count(), 'message row landed');
        self::assertSame(1, DB::table('tf_messages')->where('account_id', 7)->where('id', 30)->count(), 'message id landed');
    }

    public function test_budget_stop_leaves_the_peer_queued_for_the_next_run(): void
    {
        $pages = [];

        for ($i = 0; $i < 12; $i++) {
            $pages[] = [['id' => 900 - $i, '_' => 'message', 'message' => "m$i", 'date' => 1_700_000_000, 'out' => false, 'peer_id' => ['_' => 'peerUser', 'user_id' => 5]]];
        }

        $this->bindScope(new ScriptedHistoryScope(['chat' => $pages]));

        // budget 6 → headroom rule halves it to 3 requests: the 12 pages never finish
        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--budget' => 6])
            ->expectsOutput('backfill account=7 {messages:3, requests:3, status:budget} — 0 done, 0 dead, 1 queued')
            ->assertExitCode(0);
    }

    public function test_permanent_fetch_failure_reports_dead(): void
    {
        $this->bindScope(new ScriptedHistoryScope(['chat' => new RuntimeException('no history for you')]));

        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--budget' => 10])
            ->expectsOutput('chat {messages:0, requests:5, offset_id:0, status:dead}')
            ->expectsOutput('backfill account=7 {messages:0, requests:5, status:dead} — 0 done, 1 dead, 0 queued')
            ->assertExitCode(0);
    }

    public function test_flood_wait_is_slept_through_by_the_worker(): void
    {
        $this->bindScope(new ScriptedHistoryScope([
            'chat' => [
                new FloodWaitException(0, 'FLOOD_WAIT_0', 420), // zero-second flood: sleep(0), budget ticks
                [['id' => 5, '_' => 'message', 'message' => 'm5', 'date' => 1_700_000_005, 'out' => false, 'peer_id' => ['_' => 'peerUser', 'user_id' => 5]]],
                [],
            ],
        ]));

        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--budget' => 8])
            ->expectsOutput('chat {messages:1, requests:3, offset_id:5, status:done}')
            ->assertExitCode(0);
    }

    public function test_command_is_registered(): void
    {
        $kernel = $this->app->make(Kernel::class);

        self::assertArrayHasKey('teleframe:backfill', $kernel->all());
    }

    public function test_state_prints_updates_state(): void
    {
        $scope = new ScriptedHistoryScope(['chat' => [[], []]]);
        $scope->state = ['_' => 'updates.state', 'pts' => 4242, 'qts' => 3, 'date' => 1_700_000_000, 'seq' => 7];
        $this->bindScope($scope);

        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--state' => true, '--budget' => 10])
            ->expectsOutput('state {pts:4242, qts:3, date:1700000000, seq:7}')
            ->assertExitCode(0);
    }

    public function test_full_discovers_every_dialog_and_backfills_each(): void
    {
        $scope = new ScriptedHistoryScope([
            'inputPeerChannel' => [
                [['id' => 10, '_' => 'message', 'message' => 'chan', 'date' => 1, 'out' => false, 'peer_id' => ['_' => 'peerChannel', 'channel_id' => 100]]],
                [],
            ],
            'inputPeerUser' => [
                [['id' => 20, '_' => 'message', 'message' => 'dm', 'date' => 2, 'out' => false, 'peer_id' => ['_' => 'peerUser', 'user_id' => 7]]],
                [],
            ],
        ]);
        $scope->dialogPages = [[
            '_' => 'messages.dialogsSlice',
            'count' => 2,
            'dialogs' => [
                ['_' => 'dialog', 'peer' => ['_' => 'peerChannel', 'channel_id' => 100], 'top_message' => 10, 'date' => 10],
                ['_' => 'dialog', 'peer' => ['_' => 'peerUser', 'user_id' => 7], 'top_message' => 20, 'date' => 9],
            ],
            'chats' => [['_' => 'channel', 'id' => 100, 'access_hash' => '555']],
            'users' => [['_' => 'user', 'id' => 7, 'access_hash' => '777']],
        ]];
        $this->bindScope($scope);

        $this->artisan('teleframe:backfill', ['--account' => 7, '--full' => true, '--budget' => 10])
            ->expectsOutput('discovered 2 dialog(s) for account=7')
            ->assertExitCode(0);

        self::assertSame(2, DB::table('tf_messages')->where('account_id', 7)->count());
        self::assertSame(1, DB::table('tf_messages')->where('account_id', 7)->where('id', 10)->where('peer_id', 100)->count());
        self::assertSame(1, DB::table('tf_messages')->where('account_id', 7)->where('id', 20)->where('peer_id', 7)->count());
    }

    public function test_full_resumes_a_budget_stopped_peer_until_the_queue_drains(): void
    {
        // Five single-message pages then exhaustion; budget 6 halves to 3
        // requests per pass, so the peer needs two passes to finish.
        $pages = [];
        for ($i = 0; $i < 5; $i++) {
            $pages[] = [['id' => 500 - $i, '_' => 'message', 'message' => "m$i", 'date' => 1_700_000_000, 'out' => false, 'peer_id' => ['_' => 'peerUser', 'user_id' => 7]]];
        }
        $pages[] = [];

        $scope = new ScriptedHistoryScope(['chat' => $pages]);
        $this->bindScope($scope);

        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--full' => true, '--budget' => 6])
            ->expectsOutput('backfill account=7 {messages:5, requests:6, status:done} — 1 done, 0 dead, 0 queued')
            ->assertExitCode(0);

        self::assertSame(5, DB::table('tf_messages')->where('account_id', 7)->count());
    }

    /**
     * Cycle 17: a budget-stopped run must PERSIST its cursor, and the next
     * invocation must resume from the stored offset — never re-fetch the first
     * page. Before the cursor ledger, run 2 issued getHistory at offset 0 and
     * re-crawled the whole history from the top, so the crawl could never
     * reach message id 1 across a throttled sequence.
     *
     * Uses DEFAULT (non-full) mode, where a budget stop genuinely ends the
     * run — which is the real-world case the ledger exists for, and the case
     * docs/bus.md previously told operators to handle by hand.
     */
    public function test_second_invocation_resumes_from_the_persisted_offset(): void
    {
        $pages = [
            [['id' => 100, '_' => 'message', 'message' => 'a', 'date' => 1_700_000_000, 'out' => false, 'peer_id' => ['_' => 'peerUser', 'user_id' => 7]]],
            [['id' => 90, '_' => 'message', 'message' => 'b', 'date' => 1_700_000_001, 'out' => false, 'peer_id' => ['_' => 'peerUser', 'user_id' => 7]]],
            [],
        ];
        $scope = new ScriptedHistoryScope(['chat' => $pages]);
        $this->bindScope($scope);

        // Run 1: budget 2 halves to a single fetch, then the run stops at budget.
        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--budget' => 2])
            ->assertExitCode(0);

        $persisted = (int) DB::table('tf_backfill_cursors')->where('account_id', 7)->value('offset_id');
        self::assertSame(100, $persisted, 'run 1 must persist the oldest id it fetched');
        self::assertSame(
            'active',
            (string) DB::table('tf_backfill_cursors')->where('account_id', 7)->value('status'),
            'a budget stop leaves the peer active, not terminal',
        );

        // Run 2: a fresh scope and a fresh invocation over the same account.
        $scope2 = new ScriptedHistoryScope(['chat' => $pages]);
        $this->bindScope($scope2);
        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--budget' => 10])
            ->assertExitCode(0);

        self::assertNotEmpty($scope2->historyCalls, 'run 2 must have issued a getHistory call');
        // THE PROOF: run 2's first request carried the stored cursor, not 0.
        self::assertSame(100, $scope2->historyCalls[0][0], 'run 2 must resume at the persisted offset, never 0');
    }

    /**
     * A peer whose ledger says COMPLETE is never silently re-crawled. This is
     * the difference between a durable ledger and a fresh crawl every run.
     */
    public function test_a_completed_peer_is_not_recrawled_on_the_next_run(): void
    {
        $pages = [
            [['id' => 100, '_' => 'message', 'message' => 'a', 'date' => 1_700_000_000, 'out' => false, 'peer_id' => ['_' => 'peerUser', 'user_id' => 7]]],
            [],
        ];
        $scope = new ScriptedHistoryScope(['chat' => $pages]);
        $this->bindScope($scope);
        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--full' => true, '--budget' => 10])
            ->assertExitCode(0);

        self::assertSame(1, DB::table('tf_backfill_cursors')->where('account_id', 7)->where('status', 'complete')->count());

        // Second run: the scope records zero history calls because the peer is
        // already terminal in the ledger.
        $scope2 = new ScriptedHistoryScope(['chat' => $pages]);
        $this->bindScope($scope2);
        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--full' => true, '--budget' => 10])
            ->assertExitCode(0);

        self::assertSame([], $scope2->historyCalls, 'a completed peer must not be re-crawled');
    }

    /**
     * Cycle 17: the "5 attempts across runs" contract in docs/bus.md is now
     * real. Before the ledger, each invocation started every peer at 0
     * attempts, so a peer that failed once per run could NEVER reach the
     * dead-letter threshold — it was reset before it could count.
     */
    public function test_attempts_accumulate_across_invocations_until_dead_lettered(): void
    {
        // A scope whose every getHistory throws: each run records one failure.
        $failing = ['chat' => [new FloodWaitException(0, "FLOOD_WAIT_0", 420)]];
        $scope = new ScriptedHistoryScope($failing);
        $this->bindScope($scope);

        // One failing run ⇒ attempts 1, still active.
        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--budget' => 50])
            ->assertExitCode(0);
        self::assertSame(1, (int) DB::table('tf_backfill_cursors')->where('account_id', 7)->value('attempts'));

        // Feed the ledger four more failures across further runs; the fifth
        // must dead-letter rather than resetting.
        for ($run = 2; $run <= 5; $run++) {
            $s = new ScriptedHistoryScope(['chat' => [new FloodWaitException(0, "FLOOD_WAIT_0", 420)]]);
            $this->bindScope($s);
            $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['chat'], '--budget' => 50])
                ->assertExitCode(0);
        }

        self::assertSame(
            'dead',
            (string) DB::table('tf_backfill_cursors')->where('account_id', 7)->value('status'),
            'a peer that failed across runs must eventually be dead-lettered',
        );
    }

    private function bindScope(UserAccountScope $scope): void
    {
        $this->app->instance(BackfillCommand::SCOPE_RESOLVER_KEY, static fn (): UserAccountScope => $scope);
        // Cycle 17: the real Eloquent cursor ledger against the migrated
        // sqlite, so resume is exercised through the actual store.
        $this->app->bind(
            BackfillCommand::CURSOR_STORE_KEY,
            static fn (): callable => static fn (int $accountId): CursorStoreContract => new EloquentCursorStore,
        );
    }
}

/**
 * Canned messages.getHistory / messages.getDialogs scope: a script of pages
 * per peer (DESC order like the wire); a Throwable step is thrown. Records
 * calls. Dialog pages are served in order; history is keyed by the InputPeer
 * constructor (inputPeerUser / inputPeerChat / inputPeerChannel).
 */
final class ScriptedHistoryScope extends FakeUserScope
{
    /** @var list<array{int, int}> */
    public array $historyCalls = [];

    /** @var array<string, mixed> the updates.state answer */
    public array $state = ['_' => 'updates.state', 'pts' => 0, 'qts' => 0, 'date' => 0, 'seq' => 0];

    /** @var list<array<string, mixed>> dialogs responses, in order */
    public array $dialogPages = [];

    /** @var list<array<string, mixed>> recorded getDialogs params */
    public array $dialogsCalls = [];

    private int $dialogCursor = 0;

    /** @var array<string, int> per-peer script cursor */
    private array $cursors = [];

    /** @param array<string, list<array<string, mixed>|Throwable>> $script */
    public function __construct(private readonly array $script)
    {
        parent::__construct();
    }

    public function call(string $method, array $params = []): array
    {
        return match ($method) {
            'messages.getHistory' => $this->history($params),
            'messages.getDialogs' => $this->dialogs($params),
            'updates.getState' => $this->state,
            default => ['_' => 'rpc_result', 'method' => $method, 'params' => $params],
        };
    }

    /** @param array<string, mixed> $params */
    private function history(array $params): array
    {
        $this->historyCalls[] = [(int) ($params['offset_id'] ?? 0), (int) ($params['limit'] ?? 0)];

        $rawPeer = $params['peer'] ?? '';
        $peer = is_array($rawPeer) ? (string) ($rawPeer['_'] ?? 'peer') : (string) $rawPeer;

        $step = $this->script[$peer][$this->cursors[$peer] ?? 0]
            ?? throw new RuntimeException('ScriptedHistoryScope script exhausted for '.$peer);
        $this->cursors[$peer] = ($this->cursors[$peer] ?? 0) + 1;

        if ($step instanceof Throwable) {
            throw $step;
        }

        return ['_' => 'messages.messagesSlice', 'count' => 1000, 'messages' => $step];
    }

    /** @param array<string, mixed> $params */
    private function dialogs(array $params): array
    {
        $this->dialogsCalls[] = $params;

        if (! isset($this->dialogPages[$this->dialogCursor])) {
            return ['_' => 'messages.dialogs', 'dialogs' => [], 'users' => [], 'chats' => []];
        }

        return $this->dialogPages[$this->dialogCursor++];
    }
}
