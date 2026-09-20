<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Console;

use Illuminate\Console\Command;
use MeRezaRezaei\Teleframe\Backfill\BackfillWorker;
use MeRezaRezaei\Teleframe\Backfill\DialogDiscovery;
use MeRezaRezaei\Teleframe\Backfill\FetchQueue;
use MeRezaRezaei\Teleframe\Core\Exceptions\Rpc\FloodWaitException;
use MeRezaRezaei\Teleframe\Core\Services\UserAccountScope;
use RuntimeException;

/**
 * artisan teleframe:backfill (plan Phase 3, Task 4): quota-sliced
 * history backfill for one account (--account) over a FetchQueue seeded
 * either from --peer (repeatable) or, with --full, from EVERY dialog the
 * account can see (DialogDiscovery) — each walked down to message id 1.
 *
 * Full history needs the dialogs path, not getDifference: Telegram bounds
 * the update window, so an account's whole history can only be recovered
 * by enumerating dialogs (messages.getDialogs) and crawling each peer
 * (messages.getHistory to id 1). --state prints the account's
 * updates.getState first.
 *
 * Each fetched page is stored through the P2 ingest surface as a
 * messages.messages payload under the account's tenancy — plain ingest,
 * deliberately NOT ingestResponse: backfill pages are one-shot history
 * fetches, and the route-dedup key would collapse distinct pages with
 * identical shapes. The ingest write-path keys messages peer-scoped
 * (account_id, peer_type, peer_id, id) so same-id messages from different
 * chats never overwrite each other.
 *
 * --full keeps working the queue until it drains (per-pass budget still
 * halves for live-traffic headroom); per-peer resume cursors are held for
 * the invocation. Durable cross-run cursors remain the Phase 4
 * persistence story (docs/bus.md).
 *
 * Transports are container seams (mirrors IngestCommand): SCOPE_RESOLVER_KEY
 * binds callable(int $accountId): UserAccountScope, INGESTER_KEY binds
 * callable(int): callable(list<messages>): array — tests swap both.
 */
final class BackfillCommand extends Command
{
    /** Container seam: callable(int $accountId): UserAccountScope (provider binds the live default). */
    public const SCOPE_RESOLVER_KEY = 'teleclient.backfill.scope-resolver';

    /** Container seam: callable(int $accountId): callable(list<array<string, mixed>>): array<string, mixed>. */
    public const INGESTER_KEY = 'teleclient.backfill.ingester';

    protected $signature = 'teleframe:backfill
        {--account= : Telegram account id (tenant) the history lands under}
        {--peer=* : Peer to backfill (repeatable: "@username", numeric id, "-100...")}
        {--full : Discover EVERY dialog and backfill each down to message id 1}
        {--discover : Enumerate and print every dialog, then stop (no crawl, no writes)}
        {--state : Print the account update state (updates.getState) first}
        {--budget=25 : Per-run request budget — the headroom rule halves it}';

    protected $description = 'Quota-aware history backfill into the P2 truth (fetch queue + offset cursor per peer)';

    protected $aliases = [];

    public function handle(): int
    {
        $accountId = (int) $this->option('account');
        $full = (bool) $this->option('full');
        $discoverOnly = (bool) $this->option('discover');

        $peers = array_values(array_filter(array_map(
            static fn ($peer): string => trim((string) $peer),
            (array) $this->option('peer'),
        )));

        if ($accountId <= 0 || ($peers === [] && ! $full && ! $discoverOnly)) {
            $this->error('Both --account=<id> and --peer=<peer> are required (or pass --full/--discover).');

            return self::FAILURE;
        }

        $scope = $this->resolveScope()($accountId);

        if ((bool) $this->option('state')) {
            $this->reportState($scope);
        }

        /** @var array<string, int|string|array<string, mixed>> $inputPeers peer key => getHistory peer argument */
        $inputPeers = [];
        /** @var list<string> $keys */
        $keys = $peers;

        if ($full || $discoverOnly) {
            $discovery = new DialogDiscovery;
            $discovered = $discovery->discover(
                fn (int $offsetDate, int $offsetId, array $offsetPeer, int $limit): array => $this->fetchDialogsPage($scope, $offsetDate, $offsetId, $offsetPeer, $limit),
                function (array $entry): void {
                    $this->line(sprintf(
                        'discovered %s {%d:%d, top_message:%d}',
                        $entry['key'],
                        $entry['peer_type'],
                        $entry['peer_id'],
                        $entry['top_message'],
                    ));
                },
            );

            foreach ($discovered as $entry) {
                $inputPeers[$entry['key']] = $entry['peer'];
                $keys[] = $entry['key'];
            }

            $this->info(sprintf('discovered %d dialog(s) for account=%d', count($discovered), $accountId));

            if ($discoverOnly && ! $full) {
                return self::SUCCESS; // preview only: no crawl, no writes
            }
        }

        if ($keys === []) {
            $this->error('No peers to backfill (no --peer given and discovery found none).');

            return self::FAILURE;
        }

        return $this->runQueue($accountId, $keys, $inputPeers, $scope, $full);
    }

    /**
     * Drive the FetchQueue through BackfillWorker.
     *
     * Default mode stops at the first per-run budget exhaustion (v1
     * behaviour: the peer stays queued, resume by re-running). --full keeps
     * draining: a peer at budget is moved to the back with its resume cursor
     * held in $cursors, so every peer progresses until the queue empties.
     *
     * @param  list<string>  $keys
     * @param  array<string, int|string|array<string, mixed>>  $inputPeers
     */
    private function runQueue(int $accountId, array $keys, array $inputPeers, UserAccountScope $scope, bool $full): int
    {
        $queue = new FetchQueue;
        foreach ($keys as $key) {
            $queue->push($key);
        }

        $worker = new BackfillWorker(
            max(1, (int) ($this->option('budget') ?: $this->configInt('request_budget', 25))),
            max(1, $this->configInt('flood_cap_seconds', 3600)),
        );

        $ingester = $this->resolveIngester()($accountId);

        /** @var array<string, int> $cursors peer => resume offset_id */
        $cursors = [];
        $messages = 0;
        $requests = 0;
        $done = 0;
        $dead = 0;
        $deadPeers = [];
        $status = 'empty';
        $sweeps = 0;

        while (true) {
            $peer = $queue->pop();

            if ($peer === null) {
                break;
            }

            if (isset($deadPeers[$peer])) {
                $queue->complete($peer); // stalled/dead this run: future-run material only

                continue;
            }

            $target = $inputPeers[$peer] ?? $peer;
            $start = $cursors[$peer] ?? 0;

            $result = $worker->process(
                $peer,
                fn (int $offsetId, int $limit): array => $this->fetchPage($scope, $target, $offsetId, $limit),
                static function (array $batch) use ($ingester): void {
                    $ingester($batch); // the default writer reports per batch; the worker only needs delivery
                },
                $start,
            );

            $messages += $result['messages'];
            $requests += $result['requests'];
            $status = $result['status'];
            $cursors[$peer] = $result['offset_id'];

            $this->line(sprintf(
                '%s {messages:%d, requests:%d, offset_id:%d, status:%s}',
                $peer,
                $result['messages'],
                $result['requests'],
                $result['offset_id'],
                $result['status'],
            ));

            if ($result['status'] === 'done') {
                $queue->complete($peer);
                $done++;

                continue;
            }

            if ($result['status'] === 'dead') {
                // attempts++ for the cross-run ledger — dead-lettered after
                // 5 runs (FetchQueue::MAX_ATTEMPTS); this run moves on.
                $queue->fail($peer, (string) $result['reason']);
                $deadPeers[$peer] = true;
                $dead++;

                continue;
            }

            // status === 'budget'
            if (! $full) {
                $queue->requeue($peer);

                break; // budget: the peer stays queued at the front; the next run resumes from the reported offset_id
            }

            // Full mode: move to the back and keep going. A pass that fetched
            // nothing AND did not advance the cursor (server refuses to go
            // deeper) is stalled — complete it rather than spin forever.
            if ($result['messages'] === 0 && $result['offset_id'] === $start) {
                $deadPeers[$peer] = true;
            }

            $queue->requeueBack($peer);

            if (++$sweeps > 1_000_000) {
                break; // absolute guard against a pathological cursor
            }
        }

        $this->info(sprintf(
            'backfill account=%d {messages:%d, requests:%d, status:%s} — %d done, %d dead, %d queued',
            $accountId,
            $messages,
            $requests,
            $status,
            $done,
            $dead,
            $queue->counts()['pending'],
        ));

        return self::SUCCESS;
    }

    private function reportState(UserAccountScope $scope): void
    {
        $state = $scope->getState();

        $this->info(sprintf(
            'state {pts:%d, qts:%d, date:%d, seq:%d}',
            (int) ($state['pts'] ?? 0),
            (int) ($state['qts'] ?? 0),
            (int) ($state['date'] ?? 0),
            (int) ($state['seq'] ?? 0),
        ));
    }

    /**
     * One messages.getHistory page (DESC); the BackfillWorker script owns
     * offset/limit sequencing.
     *
     * @param  int|string|array<string, mixed>  $peer
     * @return list<array<string, mixed>>
     */
    private function fetchPage(UserAccountScope $scope, int|string|array $peer, int $offsetId, int $limit): array
    {
        $response = $scope->getHistory($peer, $limit, $offsetId);

        /** @var list<array<string, mixed>> $messages */
        $messages = $response['messages'] ?? [];

        return $messages;
    }

    /**
     * One messages.getDialogs page, honoring FLOOD_WAIT. Discovery runs
     * OUTSIDE BackfillWorker (it seeds the queue), so it cannot lean on the
     * worker's flood handling: on FLOOD_WAIT_<n> sleep min(n, cap) and retry
     * the SAME cursor page, up to a small attempt cap. Telegram throttles a
     * big dialogs walk (live-observed FLOOD_WAIT_27 mid-enumeration) — this
     * is expected, not an error.
     *
     * @param  array<string, mixed>  $offsetPeer
     * @return array<string, mixed>
     */
    private function fetchDialogsPage(UserAccountScope $scope, int $offsetDate, int $offsetId, array $offsetPeer, int $limit): array
    {
        $cap = max(1, $this->configInt('flood_cap_seconds', 3600));

        for ($attempt = 0; ; $attempt++) {
            try {
                return $scope->getDialogsPage($limit, $offsetDate, $offsetId, $offsetPeer);
            } catch (FloodWaitException $e) {
                if ($attempt >= 4) {
                    throw $e;
                }

                $wait = (int) min($e->seconds, $cap);
                $this->line(sprintf('flood_wait %ds on messages.getDialogs — sleeping', $wait));
                sleep($wait);
            }
        }
    }

    /**
     * @return callable(int): UserAccountScope
     */
    private function resolveScope(): callable
    {
        $resolver = $this->getLaravel()->make(self::SCOPE_RESOLVER_KEY);

        if (! is_callable($resolver) || is_string($resolver)) {
            throw new RuntimeException(self::SCOPE_RESOLVER_KEY.' must bind a callable(int): UserAccountScope');
        }

        return $resolver(...);
    }

    /**
     * @return callable(int): (callable(list<array<string, mixed>>): array<string, mixed>)
     */
    private function resolveIngester(): callable
    {
        $factory = $this->getLaravel()->make(self::INGESTER_KEY);

        if (! is_callable($factory) || is_string($factory)) {
            throw new RuntimeException(self::INGESTER_KEY.' must bind a callable(int): callable');
        }

        return $factory(...);
    }

    private function configInt(string $key, int $fallback): int
    {
        $value = $this->getLaravel()->make('config')->get('teleframe.backfill.'.$key);

        return is_numeric($value) ? (int) $value : $fallback;
    }
}
