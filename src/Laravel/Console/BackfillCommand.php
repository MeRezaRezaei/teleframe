<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Console;

use Illuminate\Console\Command;
use MeRezaRezaei\Teleframe\Backfill\BackfillWorker;
use MeRezaRezaei\Teleframe\Backfill\CursorStoreContract;
use MeRezaRezaei\Teleframe\Backfill\DialogDiscovery;
use MeRezaRezaei\Teleframe\Backfill\FetchQueue;
use MeRezaRezaei\Teleframe\Backfill\MemoryCursorStore;
use MeRezaRezaei\Teleframe\Core\Exceptions\Rpc\FloodWaitException;
use MeRezaRezaei\Teleframe\Core\Services\UserAccountScope;
use MeRezaRezaei\Teleframe\Core\Types\InputUser;
use MeRezaRezaei\Teleframe\Laravel\MirrorIngesterFactory;
use RuntimeException;
use Throwable;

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

    /**
     * Container seam: callable(int $accountId): CursorStoreContract (Cycle 17).
     * The durable per-peer cursor + attempt ledger, so a throttled crawl
     * RESUMES instead of restarting every peer at offset 0 and never reaching
     * message id 1. Unbound is a LOUD failure, never a silent fallback to a
     * fresh crawl: --no-persist is the explicit opt-out.
     */
    public const CURSOR_STORE_KEY = 'teleclient.backfill.cursor-store';

    /**
     * The NAMED reason a bare `--peer=<id>` is refused, and the string the
     * operator greps for. It exists because the alternative was silent: the
     * bare id reached `messages.getHistory` with no access_hash, Telegram
     * answered CHANNEL_INVALID/USER_ID_INVALID, and every such run reported
     * the same opaque `fetch_failed` — so a run that could never have
     * succeeded looked identical to a run that hit a rate limit.
     */
    public const PEER_UNRESOLVED = 'peer_without_access_hash';

    /**
     * The ACCOUNT-SCOPED collection methods the backfill run dials, in call
     * order. Exact names, allow-list shape, and the reason each is here is in
     * mirrorAccountCollections()'s docblock; the list is deliberately NOT read
     * from config, because admission is `MirrorResultPolicy`'s decision — a
     * name this loop no longer carries simply stops being dialled, and a name it
     * carries but the policy refuses is a no-op write, not a policy bypass.
     *
     * @var list<string>
     */
    private const ACCOUNT_COLLECTION_METHODS = [
        'payments.getSavedStarGifts',
        'payments.getStarsStatus',
        'account.getBusinessChatLinks',
        'messages.getSavedDialogs',
    ];

    /**
     * The page size every collection fetch below asks for. One constant, not
     * four: these are all "give me the first page of a list the account owns",
     * and a backfill run must cost a bounded, predictable number of requests.
     * Read through `configInt()` so an operator can widen or narrow it with
     * `teleframe.backfill.collection_limit` (a missing key is the default).
     */
    private const COLLECTION_LIMIT = 100;

    protected $signature = 'teleframe:backfill
        {--account= : Telegram account id (tenant) the history lands under}
        {--peer=* : Peer to backfill (repeatable: "@username", numeric id, "-100..."). A NUMERIC id is resolved to the access_hash the account already holds in the mirror, or refused before any request is spent — prefer --full}
        {--full : Discover EVERY dialog and backfill each down to message id 1}
        {--discover : Enumerate and print every dialog, then stop (no crawl, no writes)}
        {--state : Print the account update state (updates.getState) first}
        {--budget=25 : Per-run request budget — the headroom rule halves it}
        {--no-persist : Keep cursors in memory only (explicit opt-out: progress is LOST on exit)}
        {--restart : Forget every durable cursor for this account and crawl from offset 0 again}';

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

        /**
         * @var array<string, int|string|array<string, mixed>> $inputPeers peer key => getHistory peer argument
         */
        $inputPeers = [];
        /** @var list<string> $keys */
        $keys = $peers;

        // THE ACCEPTANCE BLOCKER, resolved BEFORE the run spends a single
        // request. `--peer=<id>` is a documented form (:94) and was collected
        // verbatim, so a bare id flowed to the wire with no access_hash and
        // Telegram rejected it — five attempts, zero messages, forever. Each
        // unresolvable peer is now REFUSED with a named, actionable reason and
        // dropped from the queue; a run with nothing left to crawl fails here
        // rather than after the account-profile fetch has already cost five
        // requests proving nothing.
        $peerForId = $this->mirrorPeerLookup($accountId);
        $refused = [];

        foreach ($peers as $peer) {
            try {
                $inputPeers[$peer] = self::resolvePeerArgument($peer, $peerForId);
            } catch (RuntimeException $e) {
                $refused[] = $peer;
                $this->error($e->getMessage());
            }
        }

        if ($refused !== []) {
            $keys = array_values(array_diff($keys, $refused));

            if ($keys === [] && ! $full && ! $discoverOnly) {
                $this->error(sprintf(
                    '%s: no crawlable peer remains (%d refused) — nothing to do.',
                    self::PEER_UNRESOLVED,
                    count($refused),
                ));

                return self::FAILURE;
            }
        }

        $scope = $this->resolveScope()($accountId);

        $this->mirrorAccountProfile($accountId, $scope);
        $this->mirrorAccountCollections($accountId, $scope);

        if ((bool) $this->option('state')) {
            $this->reportState($scope);
        }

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
     * Turn one `--peer` argument into the peer `messages.getHistory` is
     * allowed to receive — or refuse it, by name, before a request is spent.
     *
     * WHY THE COLLECTOR, NOT `UserAccountScope::normalizePeer()`: that method
     * is `protected`, synchronous, and on the send path of NINE methods
     * (getHistory among them). A hidden RPC inside it would fire an
     * un-requestable lookup on every call of every one of them, so the
     * resolution lives here — where the operator typed the id, where the
     * account's mirror rows are addressable, and where refusing is free
     * because nothing has been dialled yet.
     *
     * THE THREE SHAPES:
     *  - an ARRAY peer is already constructed and already correct (that is
     *    exactly what `--full` produces at :153 and what DialogDiscovery
     *    builds), so it is returned BYTE-IDENTICAL and the lookup is never
     *    consulted. This is the additive guarantee: the new step can only
     *    ever leave a resolved peer alone, never rewrite a good one.
     *  - a NUMERIC id (negative = channel/broadcast, positive = user or basic
     *    group) carries no hash of its own and MUST be resolved.
     *  - anything else (a bare `@username`, for instance) is returned
     *    unchanged. That form is still unresolvable without an extra RPC and
     *    is deliberately out of scope here; what is NOT out of scope is that
     *    it is not silently rewritten into something wrong.
     *
     * REFUSAL IS NOT A FALLBACK — it is the outcome that makes the failure
     * legible. Dialling a hashless peer spends up to MAX_ATTEMPTS requests to
     * learn something this process already knows, and reports it as
     * `fetch_failed`, the same string every other rejection produces.
     *
     * @param  callable(int $peerId): (array<string, mixed>|null)  $peerForId
     *         the account's mirror index; null means "this account holds no
     *         usable hash for that id"
     *
     * @return int|string|array<string, mixed>
     *
     * @throws RuntimeException named self::PEER_UNRESOLVED, with the action
     *                          that would have worked
     */
    public static function resolvePeerArgument(int|string|array $peer, callable $peerForId): int|string|array
    {
        if (is_array($peer)) {
            return $peer; // already constructed: never re-derived, never touched
        }

        // `false` from FILTER_VALIDATE_INT casts to 0, and 0 is a safe "not an id"
        // sentinel: `PeerShapeTool::normalize()` and `DialogDiscovery::entry()`
        // both treat peer id 0 as unusable, so no real peer can collide with it.
        $peerId = is_int($peer) ? $peer : (int) filter_var($peer, FILTER_VALIDATE_INT);

        if ($peerId === 0) {
            return $peer; // not a numeric id (@username, a label): untouched
        }

        $resolved = $peerForId($peerId);

        if (! is_array($resolved) || (string) ($resolved['_'] ?? '') === '') {
            throw new RuntimeException(sprintf(
                '%s: --peer=%d cannot be crawled — this account holds no access_hash for peer id %d in '
                .'tf_channels / tf_users_access_hash / tf_chats, and Telegram rejects a hashless peer '
                .'(CHANNEL_INVALID / USER_ID_INVALID). No request was spent. Crawl it with `--full`, which '
                .'discovers dialogs that already carry their hashes (:153), or run `--discover` first to see '
                .'the peer ids this account can actually reach.',
                self::PEER_UNRESOLVED,
                $peerId,
                $peerId,
            ));
        }

        return $resolved;
    }

    /**
     * The account's own mirror index of peer id → a fetchable inputPeer, read
     * from the SHIPPED columns dialog discovery already fills. No network, no
     * extra request: `tf_channels.access_hash` and
     * `tf_users_access_hash.access_hash` are written by every dialogs page the
     * mirror has ever seen, so for any peer the account has actually met, the
     * hash is already in the database.
     *
     * The three shapes mirror `DialogDiscovery::entry()` exactly, because that
     * is the construction proven to work on the wire:
     *
     *  - id < 0  → `inputPeerChannel` + hash from `tf_channels`.
     *  - id > 0  → `inputPeerUser` + hash from `tf_users_access_hash`.
     *  - id > 0, no user row, but a `tf_chats` row → `inputPeerChat`. A basic
     *    group needs NO hash by design — that is the wire shape, not a gap —
     *    so this case is resolvable, and refusing it would be wrong.
     *
     * A row that EXISTS with a zero/empty hash is NOT resolvable and must not
     * fall through to the chat branch: a user fact row with no hash means the
     * hash is unknown, and `inputPeerChat` would then name a different peer
     * entirely.
     *
     * Scoped by `account_id` throughout: an access_hash is per-account state,
     * and reading another tenant's would be reading another account's data.
     *
     * @return callable(int): (array<string, mixed>|null)
     */
    private function mirrorPeerLookup(int $accountId): callable
    {
        $db = $this->getLaravel()->make('db')->connection();

        return static function (int $peerId) use ($db, $accountId): ?array {
            if ($peerId < 0) {
                $row = $db->table('tf_channels')
                    ->where('account_id', $accountId)
                    ->where('id', $peerId)
                    ->first(['id', 'access_hash']);

                $hash = $row === null ? null : self::usableHash($row->access_hash ?? null);

                return $hash === null
                    ? null
                    : ['_' => 'inputPeerChannel', 'channel_id' => $peerId, 'access_hash' => $hash];
            }

            $user = $db->table('tf_users_access_hash')
                ->where('account_id', $accountId)
                ->where('id', $peerId)
                ->first(['id', 'access_hash']);

            if ($user !== null) {
                $hash = self::usableHash($user->access_hash ?? null);

                return $hash === null
                    ? null
                    : ['_' => 'inputPeerUser', 'user_id' => $peerId, 'access_hash' => $hash];
            }

            $isBasicGroup = $db->table('tf_chats')
                ->where('account_id', $accountId)
                ->where('id', $peerId)
                ->exists();

            return $isBasicGroup ? ['_' => 'inputPeerChat', 'chat_id' => $peerId] : null;
        };
    }

    /**
     * A hash is usable when it is present AND non-zero. Both mirror columns
     * are `bigInteger` with a 0 default, and 0 is exactly the value that
     * means "Telegram has not told us this peer's hash" — sending it is worse
     * than sending nothing, because it looks resolved.
     */
    private static function usableHash(mixed $value): ?string
    {
        $hash = is_scalar($value) ? trim((string) $value) : '';

        return ($hash === '' || $hash === '0') ? null : $hash;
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
        // Cycle 17: resolve the durable ledger FIRST, and drop peers it already
        // marks terminal BEFORE they reach the queue. Filtering after the queue
        // is built would still crawl them (the queue would pop them), which is
        // the bug the terminal filter must prevent.
        $store = $this->resolveCursorStore($accountId);
        $terminal = $store->terminalPeers($accountId);

        if ($this->option('restart')) {
            foreach (array_keys($terminal) as $peerKey) {
                $store->forget($accountId, (string) $peerKey);
            }
            $terminal = [];
        }

        $queue = new FetchQueue;
        $queued = 0;
        foreach ($keys as $key) {
            if (isset($terminal[$key])) {
                continue; // complete or dead in the ledger: never re-crawled
            }
            $queue->push($key);
            $queued++;
        }

        if ($this->option('restart')) {
            $this->info('--restart: durable cursors forgotten; every peer walks from offset 0.');
        }

        if ($queued === 0) {
            $this->info(sprintf(
                'backfill account=%d — all %d peer(s) already terminal in the cursor ledger (nothing to crawl)',
                $accountId,
                count($terminal),
            ));

            return 0;
        }

        // Restore cross-run cursors and attempt counts for the queued peers.
        /** @var array<string, int> peer => resume offset_id */
        $cursors = [];
        foreach ($store->cursorsFor($accountId) as $peerKey => $row) {
            $peerKey = (string) $peerKey;
            if (isset($terminal[$peerKey])) {
                continue; // finished or exhausted: never re-crawled silently
            }

            $cursors[$peerKey] = (int) ($row['offset_id'] ?? 0);
            $queue->seed($peerKey, (int) ($row['attempts'] ?? 0), (string) ($row['reason'] ?? ''));
        }

        if ($this->option('restart')) {
            $cursors = []; // rows were already forgotten above; crawl from 0
        }

        $worker = new BackfillWorker(
            max(1, (int) ($this->option('budget') ?: $this->configInt('request_budget', 25))),
            max(1, $this->configInt('flood_cap_seconds', 3600)),
        );

        $ingester = $this->resolveIngester()($accountId);

        /**
         * @var list<string> $ingestFailures one line per batch the writer
         *        REFUSED to store, carrying its own reason. The default writer
         *        reports `['stored' => 0, 'reason' => …]` when a batch throws;
         *        that value used to be discarded here (`$ingester($batch);`),
         *        so a run that fetched pages and wrote NOTHING still exited 0
         *        with "messages:N" in its summary — which is precisely how
         *        `SELECT COUNT(*) FROM tf_messages` stayed 0 with no error
         *        anywhere.
         */
        $ingestFailures = [];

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
                static function (array $batch) use ($ingester, &$ingestFailures): void {
                    // The worker's onBatch is `void`, so the writer's report is
                    // read HERE and carried out in $ingestFailures rather than
                    // returned — otherwise the only signal that a page was
                    // never persisted dies at this call boundary. The seam's
                    // declared type is `array<string, mixed>`, so `reason` is
                    // always addressable once the writer publishes it.
                    $report = $ingester($batch);
                    $reason = trim((string) ($report['reason'] ?? ''));

                    if ($reason !== '') {
                        $ingestFailures[] = sprintf('%d message(s): %s', count($batch), $reason);
                    }
                },
                $start,
            );

            $messages += $result['messages'];
            $requests += $result['requests'];
            $status = $result['status'];
            $cursors[$peer] = $result['offset_id'];

            // The reason is PART of the line, not a debug channel: this line is the whole
            // diagnosis an operator gets for a dead peer, and it used to print
            // `status:dead` alone — five identical lines for a peer Telegram
            // could not resolve. Printed only when there IS one, so a clean
            // `status:done` line stays clean.
            $reason = (string) ($result['reason'] ?? '');

            $this->line(sprintf(
                '%s {messages:%d, requests:%d, offset_id:%d, status:%s%s}',
                $peer,
                $result['messages'],
                $result['requests'],
                $result['offset_id'],
                $result['status'],
                $reason === '' ? '' : ', reason:'.$reason,
            ));

            if ($result['status'] === 'done') {
                $queue->complete($peer);
                $store->upsertCursor($accountId, [
                    'peer_key' => $peer,
                    'offset_id' => $result['offset_id'],
                    'attempts' => 0,
                    'status' => CursorStoreContract::STATUS_COMPLETE,
                    'reason' => '',
                    'last_offset_at_unix' => time(),
                ]);
                $done++;

                continue;
            }

            if ($result['status'] === 'dead') {
                // attempts++ for the cross-run ledger — dead-lettered after
                // 5 runs (FetchQueue::MAX_ATTEMPTS); this run moves on.
                $queue->fail($peer, (string) $result['reason']);
                $store->upsertCursor($accountId, [
                    'peer_key' => $peer,
                    'offset_id' => $result['offset_id'],
                    // Read the queue's own count: the run may have been seeded
                    // with prior attempts, so $attempts++ from the local var
                    // would reset a peer at 1 every invocation.
                    'attempts' => $queue->attemptsFor($peer),
                    'status' => CursorStoreContract::STATUS_DEAD,
                    'reason' => (string) $result['reason'],
                    'last_offset_at_unix' => time(),
                ]);
                $deadPeers[$peer] = true;
                $dead++;

                continue;
            }

            // status === 'budget'
            if (! $full) {
                $queue->requeue($peer);
                // Cycle 17: a budget stop is the NORMAL case, not an error —
                // persist the cursor now so the NEXT invocation resumes here
                // instead of re-fetching this whole page from offset 0.
                $store->upsertCursor($accountId, [
                    'peer_key' => $peer,
                    'offset_id' => $result['offset_id'],
                    'attempts' => $queue->attemptsFor($peer),
                    'status' => CursorStoreContract::STATUS_ACTIVE,
                    'reason' => '',
                    'last_offset_at_unix' => time(),
                ]);

                break; // budget: the peer stays queued at the front; the next run resumes from the persisted offset_id
            }

            // Full mode: move to the back and keep going. A pass that fetched
            // nothing AND did not advance the cursor (server refuses to go
            // deeper) is stalled — complete it rather than spin forever.
            if ($result['messages'] === 0 && $result['offset_id'] === $start) {
                $deadPeers[$peer] = true;
            }

            $queue->requeueBack($peer);

            // Write through on every requeue: --full is the mode that actually
            // gets interrupted by FLOOD_WAIT_27 mid-enumeration, so this is the
            // line that decides whether the crawl can ever reach id 1.
            $store->upsertCursor($accountId, [
                'peer_key' => $peer,
                'offset_id' => $result['offset_id'],
                'attempts' => $queue->attemptsFor($peer),
                'status' => $deadPeers[$peer] ?? false
                    ? CursorStoreContract::STATUS_DEAD
                    : CursorStoreContract::STATUS_ACTIVE,
                'reason' => $deadPeers[$peer] ?? false ? 'stalled-no-progress' : '',
                'last_offset_at_unix' => time(),
            ]);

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

        if ($ingestFailures !== []) {
            // A fetched page that was never written is a failed run, not a
            // quiet one. Reported per-batch and failed loudly, because the
            // operator's criterion is `SELECT COUNT(*) FROM tf_messages` and
            // "messages:N" in the summary counts FETCHED, not stored.
            $this->error(sprintf(
                'ingest: %d batch(es) were NOT stored — %s',
                count($ingestFailures),
                implode(' | ', array_slice($ingestFailures, 0, 3)),
            ));

            return self::FAILURE;
        }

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
     * Mirror the ACCOUNT'S OWN full profile — the live caller of the
     * RPC-result mirror route.
     *
     * Until this call the route was proven and unreachable: the mirror's only
     * ingest surface was fed by the Redis bus, so it only ever saw updates,
     * and every constructor Telegram delivers solely as an RPC result shipped
     * DDL, a model, a write path and no data. `botInfo` is the cleanest
     * instance — it is never an update's own constructor, it rides
     * `userFull.bot_info` behind flag 3, so `tf_bot_infos` could not fill from
     * any update the account could ever receive.
     *
     * WHY THIS METHOD AND NOT THE CRAWLED PAGES: a `messages.getHistory` page
     * carries no constructor the catalog declares as a nested source, so
     * routing it would be a call that provably writes nothing — a wiring that
     * changes no behaviour, which is the defect being closed. The account's
     * OWN full user is the one full-user shape Telegram hands over without an
     * id (`inputUserSelf`), it is the row the account owns and the mirror has
     * no other source for, and it costs exactly one request per run.
     *
     * WHY IT IS SAFE TO BE AWAITED HERE: the write is keyed on the shipped
     * `(account_id, id)` primary key, so a re-run overwrites rather than
     * duplicates, and it runs before the crawl so a throttled or failing
     * profile fetch costs one request, not the run.
     *
     * IT IS OPT-IN BY CONSTRUCTION, twice over. The operator ran the command
     * at all, and the call only happens for a method
     * `MirrorResultPolicy` admits — an operator who publishes
     * `teleframe.mirror.result_methods = []` turns it off without touching
     * this file. A failure is reported and the crawl proceeds: an auxiliary
     * profile fetch must not take the history down with it.
     */
    private function mirrorAccountProfile(int $accountId, UserAccountScope $scope): void
    {
        $mirror = MirrorIngesterFactory::buildResultMirror();

        try {
            $result = $scope->getFullUser(InputUser::self());
        } catch (Throwable $e) {
            $this->warn(sprintf(
                'mirror: users.getFullUser failed for account=%d (%s) — history crawl continues',
                $accountId,
                $e->getMessage(),
            ));

            return;
        }

        $written = $mirror('users.getFullUser', $result, $accountId);

        if ($written['mirrored'] && $written['inserted'] > 0) {
            $this->line(sprintf('mirror account=%d {method:users.getFullUser, inserted:%d}', $accountId, $written['inserted']));
        }

        foreach ($written['fkClues'] as $clue) {
            $this->components->warn("mirror FK clue: {$clue}");
        }
        foreach ($written['unmappedClues'] as $clue) {
            $this->components->warn("mirror unmapped field: {$clue}");
        }
    }

    /**
     * Dial the ACCOUNT-SCOPED collections the account owns and nobody else can
     * fetch for it: the saved star gifts, the stars balance with its
     * transaction and subscription history, the business chat links, the saved
     * dialogs, and the installed sticker sets.
     *
     * WHY IT SITS BESIDE mirrorAccountProfile() AND NOT INSIDE IT: the profile
     * fetch is ONE call with a name the method registry exposes as a typed
     * method (`getFullUser(inputUserSelf)`), so it needs no param assembly.
     * These four are dialled through the generic `UserAccountScope::call()`
     * seam, and three of them DO need param assembly — see
     * accountCollectionParams() for the per-method argument set, which is
     * read off the shipped catalog, not guessed. Pagination beyond that first
     * page is deliberately NOT driven from here: a backfill run must cost a
     * bounded, predictable number of requests, and walking a whole collection
     * would be unbounded.
     *
     * WHY EVERY ARGUMENT HERE IS THE ACCOUNT'S OWN, NEVER A PLACEHOLDER: each
     * required `InputPeer` is `inputPeerSelf`, which is the documented value
     * for "the account asking about itself" (payments.getStarsStatus's own
     * description names inputPeerSelf for the current account's balance), and
     * each pagination cursor is the "start from the beginning" value its type
     * demands. A wrong-but-nonempty peer here would silently mirror ANOTHER
     * account's data, so a peer the command cannot prove is self is never
     * invented — see accountCollectionParams(), which names that per method.
     *
     * WHY A FAILURE WARNS AND CONTINUES: a server that refuses a payload (an
     * account with no business connection, a method it does not accept)
     * answers with an RPC error, which surfaces as a throwable — hence the
     * PER-METHOD try/catch below rather than one around the loop. A method
     * that fails warns and is skipped; it never takes the other three, and
     * never takes the history crawl, down with it.
     *
     * ONE mirror callable, built once and reused for all four: the callable is
     * the policy-gated route, and building it per method would re-resolve the
     * operator's `teleframe.mirror.result_methods` override four times for no
     * gain.
     *
     * IT IS OPT-IN BY CONSTRUCTION, exactly as the profile fetch is. The
     * admission list is NOT read from config here — that is
     * `MirrorResultPolicy`'s job, and the route is a no-op for any method the
     * policy does not admit, so an operator who narrows
     * `teleframe.mirror.result_methods` turns any of these four off without
     * touching this file, and a name dropped from the policy simply stops
     * writing.
     *
     * Provenance: the four names are the admitted defaults
     * `MirrorResultPolicy::DEFAULT_METHODS` names for the account-scoped
     * collections — payments.getSavedStarGifts, payments.getStarsStatus,
     * account.getBusinessChatLinks, messages.getSavedDialogs — each verified
     * present in src/Schema/schema/methods-mtproto.json and cross-checked
     * against schema/sources/TL_telegram_v227.tl. The write path is the same
     * policy-gated `MirrorIngesterFactory::buildResultMirror()` route the
     * profile fetch uses, so the catalog's `sources` edge is still the second,
     * independent gate on what actually lands.
     */
    private function mirrorAccountCollections(int $accountId, UserAccountScope $scope): void
    {
        $mirror = MirrorIngesterFactory::buildResultMirror();

        foreach (self::ACCOUNT_COLLECTION_METHODS as $method) {
            $params = $this->accountCollectionParams($method);

            try {
                $result = $scope->call($method, $params);
            } catch (Throwable $e) {
                $this->warn(sprintf(
                    'mirror: %s failed for account=%d (%s) — history crawl continues',
                    $method,
                    $accountId,
                    $e->getMessage(),
                ));

                continue;
            }

            $written = $mirror($method, $result, $accountId);

            if ($written['mirrored'] && $written['inserted'] > 0) {
                $this->line(sprintf('mirror account=%d {method:%s, inserted:%d}', $accountId, $method, $written['inserted']));
            }

            foreach ($written['fkClues'] as $clue) {
                $this->components->warn("mirror FK clue: {$clue}");
            }
            foreach ($written['unmappedClues'] as $clue) {
                $this->components->warn("mirror unmapped field: {$clue}");
            }
        }
    }

    /**
     * The exact argument set each account-scoped collection method is dialled
     * with, read off the shipped catalog and cross-checked against the live TL
     * scheme. An UNKNOWN method returns `[]` and is NOT dialled with a guess:
     * the loop is a constant list, so a name reaching this switch unmatched
     * means the list and this table have drifted, and the `default` arm keeps
     * that failure a no-op rather than a wrong-account write.
     *
     * Only UNFLAGGED params appear below — every `flags.N?` param is optional
     * on the wire and is deliberately omitted, because passing `true` for an
     * exclusion filter (e.g. `exclude_pinned`) would quietly narrow what the
     * collection returns and hide rows that do exist.
     *
     * `peer` is `inputPeerSelf` on all three that need one, and that is a
     * DERIVED value, not a default: it means "the account that made this call"
     * (payments.getStarsStatus's own catalog description says the current
     * account's balance is fetched "with peer=inputPeerSelf"), which is
     * exactly the tenancy these tables are keyed by. A non-empty peer id here
     * would mirror SOMEONE ELSE's stars/gifts into this account's rows, so no
     * such value is ever constructed.
     *
     * Pagination: the pagination cursor params are set to the
     * "start from the beginning" value each type requires — int 0, the empty
     * string for getSavedStarGifts' `offset` (a STRING offset, not an int; the
     * catalog types it `string` and this is where that is honoured), the
     * account's own `inputPeerSelf` where a peer-typed cursor is required, and
     * `hash` 0 (an empty cache hash is the documented first-page value). Only
     * the FIRST page is fetched, by design: a backfill run has a bounded
     * request budget and a whole collection walk does not.
     *
     * `limit` is the one value that is an operator preference rather than a
     * derivation, so it is read from `teleframe.backfill.collection_limit`
     * (falling back to COLLECTION_LIMIT) rather than hard-coded per method.
     *
     * Provenance: parameter names, types and flag words are those of
     * src/Schema/schema/methods-mtproto.json — account.getBusinessChatLinks
     * (line 851, `params: []`), messages.getSavedDialogs (line 18157),
     * payments.getSavedStarGifts (line 26117), payments.getStarsStatus
     * (line 26652) — and match the constructor lines
     * schema/sources/TL_telegram_v227.tl:2370, :2618, :2872, :2846.
     *
     * @return array<string, mixed>
     */
    private function accountCollectionParams(string $method): array
    {
        $limit = $this->configInt('collection_limit', self::COLLECTION_LIMIT);
        $self = ['_' => 'inputPeerSelf'];

        return match ($method) {
            // TL:2370 — `account.getBusinessChatLinks#6f70dde1 = account.BusinessChatLinks;`
            // Genuinely param-free: the catalog lists an EMPTY `params` array.
            'account.getBusinessChatLinks' => [],

            // TL:2872 — `peer:InputPeer offset:string limit:int` are all unflagged.
            // `offset` is a STRING cursor; '' is its first-page value.
            'payments.getSavedStarGifts' => [
                'peer' => $self,
                'offset' => '',
                'limit' => $limit,
            ],

            // TL:2846 — `peer:InputPeer` is the only unflagged param. inputPeerSelf
            // is the account's own balance, per this method's own description.
            'payments.getStarsStatus' => [
                'peer' => $self,
            ],

            // TL:2618 — `offset_date:int offset_id:int offset_peer:InputPeer
            // limit:int hash:long` are all unflagged. The peer-typed cursor gets
            // the same self value: it is the position, not a target account.
            'messages.getSavedDialogs' => [
                'offset_date' => 0,
                'offset_id' => 0,
                'offset_peer' => $self,
                'limit' => $limit,
                'hash' => 0,
            ],

            default => [],
        };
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

    /**
     * Resolve the durable cursor ledger (Cycle 17).
     *
     * --no-persist is the ONLY way to get a non-durable store, and it says so
     * out loud. An unbound seam throws rather than quietly handing back a
     * MemoryCursorStore, because "no ledger" is indistinguishable from "a fresh
     * crawl" in the output — which is precisely the silent data-loss shape that
     * made the full history unreachable in the first place.
     */
    private function resolveCursorStore(int $accountId): CursorStoreContract
    {
        if ($this->option('no-persist')) {
            $this->warn('--no-persist: cursors stay in memory, so this run\'s progress is LOST on exit.');

            return new MemoryCursorStore;
        }

        if (! $this->getLaravel()->bound(self::CURSOR_STORE_KEY)) {
            throw new RuntimeException(sprintf(
                '%s is not bound. The backfill cursor ledger is what lets a throttled crawl RESUME '
                .'and reach message id 1 (verbatim 2026-09-16: "i need the full acount hsitory in my '
                .'database"). Bind it to a callable(int): %s, or pass --no-persist to opt out '
                .'explicitly and accept that progress is lost on exit.',
                self::CURSOR_STORE_KEY,
                CursorStoreContract::class,
            ));
        }

        $factory = $this->getLaravel()->make(self::CURSOR_STORE_KEY);

        if (! is_callable($factory) || is_string($factory)) {
            throw new RuntimeException(
                self::CURSOR_STORE_KEY.' must bind a callable(int): '.CursorStoreContract::class,
            );
        }

        $store = $factory($accountId);

        if (! $store instanceof CursorStoreContract) {
            throw new RuntimeException(sprintf(
                '%s factory must return a %s, got %s',
                self::CURSOR_STORE_KEY,
                CursorStoreContract::class,
                get_debug_type($store),
            ));
        }

        return $store;
    }

    private function configInt(string $key, int $fallback): int
    {
        $value = $this->getLaravel()->make('config')->get('teleframe.backfill.'.$key);

        return is_numeric($value) ? (int) $value : $fallback;
    }
}
