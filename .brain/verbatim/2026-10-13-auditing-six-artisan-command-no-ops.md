READ-ONLY analysis task. Repo: /home/me/Documents/projects/teleframe. Do NOT edit any file. Do NOT run git commands. PHP 8.3.

We are auditing the artisan console surface for the "reports success, did nothing" defect class: a command that exits 0 having performed no work, when it should have signalled failure.

Analyze EXACTLY these 6 files (read them fully):
- src/Laravel/Console/DaemonCommand.php
- src/Laravel/Console/BackfillCommand.php
- src/Laravel/Console/PollCommand.php
- src/Laravel/Console/RelayCommand.php
- src/Laravel/Console/SuperviseCommand.php
- src/Laravel/Console/IngestCommand.php

For EACH command/sub-action, report:
1. `signature` (the artisan name + its sub-actions).
2. The "work seam" — what it calls to actually DO work (service method, DB query, loop).
3. The honest no-op verdict: if the work seam returns an empty result / zero count, what exit code does the command return TODAY, and what SHOULD it return? Classify as one of:
   - HONEST_FAIL (already returns FAILURE/non-zero when nothing was done) — give the line number proving it
   - LEGITIMATE_NOOP (zero work is genuinely correct and success is right, e.g. "nothing to prune because nothing expired") — give the line + a one-line justification
   - DEFECT (returns SUCCESS while having done nothing, where failure is warranted) — give the line number and explain the silent-loss
4. Whether the command can be driven in a test WITHOUT network/Redis/Telegram credentials, or whether it needs live gates. Note the DI injection point that a test would bind/fake (e.g. a container bind key, a method that can be overridden, or a model it queries).

Be precise and cite `file.php:LINE` for every claim. Do not speculate — quote the actual code. Report a compact table plus, for each DEFECT you find, the exact minimal change needed (which line, what it becomes, and the message text to print). Return that report as your final result.

I'll read all 6 files fully.

## Audit: "reports success, did nothing" — 6 console commands

Method: each file read in full; supporting seams (`Daemon::run`, `IngestConsumer`, `Supervisor::tick/start`, `RelayListener::runPass`, `UpdatePollerService::pollBot`, `BackfillWorker::process`, provider bindings) read only to establish what the work seam returns. No edits, no git.

---

### 1. `src/Laravel/Console/DaemonCommand.php`

`signature` — `teleframe:daemon` + sub-actions `--once`, `--ingest-only`, `--poll-only` (`:122-125`).

| Sub-action | Work seam | Honest no-op verdict |
| --- | --- | --- |
| account resolution `handle():147` | `resolveAccounts():322` → `TfAccount::query()->where('enabled',true)` (`:400`) | **HONEST_FAIL** — `return self::FAILURE` at `:156` |
| invalid-`account_id` filter `:186-202` | pure loop | **HONEST_FAIL** — `:201` |
| default supervise loop `:208-262` | `Daemon::run()` `:217`; failures in `Daemon::lastErrors()` `:227` | **DEFECT-4** — pass-through `:262`; `Daemon::run()` returns 0 unless *every* account climbed the ladder (`Daemon.php:213-215`), and its only 0-with-no-work path (`:174-176`) is unreachable here |
| `--ingest-only --once` `:168` → `runIngestLoop():993-998` | `IngestConsumer::consumeOnce()` `:994` | **LEGITIMATE_NOOP** — `:995-997`; group already ensured at `:162`, an empty stream means nothing to drain |
| `--ingest-only` loop `:1003-1018` | `consumeOnce()` `:1004` until signal | **LEGITIMATE_NOOP** — `:1018`; operator-requested stop |
| per-rotation bus drain `:278-291` (registered `:542-545`) | `IngestConsumer::ensureGroup()/consumeOnce()` `:282-283` | **DEFECT-4b** — every throwable is swallowed to a warning at `:289`, never reaches the exit code |
| consumer-group bootstrap `:945-956` | `Redis::connection()->command('xgroup',…)` `:948` | **DEFECT-4** — non-`BUSYGROUP` failure is warned at `:953` and execution continues to a daemon that ingests nothing and exits 0 |
| `--poll-only` `:125` | — | **DEFECT-3** — declared, never read; no `option('poll-only')` exists in the file |
| `--once` outside `--ingest-only` | `$once` read `:164`, used **only** at `:168`; `Daemon::run():168` takes no tick bound | **DEFECT-1** — documented "one cycle then exit" never exits |

**Testability:** yes, no network. Bind `teleclient.daemon.worker-factory` (`WORKER_FACTORY_KEY` `:97`, resolved `:442`), `teleclient.daemon.session-resolver` (`:112`), `teleclient.daemon.route-seeder` (`:120`), `teleclient.ingest.mirror-ingester` (`:89`), and `RedisConnectionContract` (`:504-511`). **But** `ensureConsumerGroup():948` and `runIngestLoop():968` use the `Redis` facade directly, not the contract seam — a test must bind the `redis` service (the pattern at `tests/Console/IngestCommandTest.php:126`). `TfAccount::query()` `:400` is guarded by `catch` → `[]` `:401-403`, so no DB needed.

### 2. `src/Laravel/Console/BackfillCommand.php`

`signature` — `teleframe:backfill` + `--account`, `--peer=*`, `--full`, `--discover`, `--state`, `--budget`, `--no-persist`, `--restart` (`:164-172`).

| Sub-action | Work seam | Honest no-op verdict |
| --- | --- | --- |
| arg validation `:189-193` | pure | **HONEST_FAIL** — `:192` |
| unresolved peers `:213-234` | `mirrorPeerLookup():423` → `tf_dialogs`/`tf_chats`/`tf_channels`/`tf_users_access_hash` | **HONEST_FAIL** — `:232` |
| `--discover` `:275-277` | `DialogDiscovery::discover()` `:249`, persister `dialogsPagePersister():1411` | **DEFECT-2** — `return self::SUCCESS` at `:276` with **no** check that any statement was stored; page-write failures are only warnings (`:1442-1448`), ctor misses return silently (`:1427-1429`), and `:1456` prints nothing when `inserted === 0` |
| no peers left `:280-284` | pure | **HONEST_FAIL** — `:283` |
| all peers terminal in ledger `:723-731` | `CursorStoreContract::terminalPeers()` `:700` | **LEGITIMATE_NOOP** — `:730`; "nothing to crawl because every peer is already complete/dead in the durable ledger" |
| writer refused a batch `:928-940` | `$ingester($batch)` `:803` (default returns `['stored'=>0,'reason'=>…]`, provider `:351`) | **HONEST_FAIL** — `:939` |
| normal crawl end `:917-942` | `BackfillWorker::process()` `:793` | **DEFECT-5** — `:942` returns SUCCESS when `$messages === 0 && $dead > 0`; the summary at `:918` prints `messages:0 … N dead` and a cron re-run exits 0 forever while history never arrives |

**Testability:** fully, no network. `SCOPE_RESOLVER_KEY` (`:91`, resolved `:1504`), `INGESTER_KEY` (`:94`, `:1518`), `CURSOR_STORE_KEY` (`:103`, `:1538`) are the three public bind keys; `--no-persist` swaps in `MemoryCursorStore` (`:1543`). `mirrorPeerLookup():425` reads via `$this->getLaravel()->make('db')->connection()` — needs a migrated schema. Existing proof: `tests/Console/BackfillCommandTest.php`, `BackfillDiscoveryPersistTest.php`.

### 3. `src/Laravel/Console/PollCommand.php`

`signature` — `teleframe:poll` + `--bot`, `--timeout`, `--limit` (`:17-20`).

| Sub-action | Work seam | Honest no-op verdict |
| --- | --- | --- |
| bot resolution `:32` | `TF::bot()` → `TeleframeClient::bot()` (throws on empty token) | **HONEST_FAIL** — uncaught `RuntimeException`, artisan exits 1 |
| poll loop `:43-50` | `UpdatePollerService::pollBot()` `:212-286` (Bot API `getUpdates` `:219`) | **LEGITIMATE_NOOP** — `:52`; `pollBot` returns only after `stop()` (SIGINT, `:38-40`) or rethrows; terminal errors are `ACTION_RETHROW` (`UpdatePollerService.php:425-446`), so 401/revoked-key exit non-zero |

**Testability:** **no.** `new UpdatePollerService()` is inline (`:34`) with no seam, and `BotClient::call()` dials `api.telegram.org`. A test can swap `TeleframeClient::class` (the `TF` accessor, `src/Laravel/Facades/Teleframe.php:127-130`) but not the poll loop itself.

### 4. `src/Laravel/Console/RelayCommand.php`

`signature` — `teleframe:relay` + `--once`, `--host`, `--socket`, `--account` (`:61-65`).

| Sub-action | Work seam | Honest no-op verdict |
| --- | --- | --- |
| relay disabled `:95-99` | config | **HONEST_FAIL** — `:98` |
| no accounts `:102-107` / unknown `--account` `:115-119` | config | **HONEST_FAIL** — `:106`, `:118` |
| non-loopback tcp without secret `:133-139` | `RelayServer::isLoopbackHost()` | **HONEST_FAIL** — `:138` |
| vault terminal key `:167-176`, throwable `:216-220` | `RSA::load`, `ServerDhHandshake::MIN_RELAY_RSA_BITS` | **HONEST_FAIL** — `:170`, `:173`, `:219` |
| bind sockets `:243-251` | `RelayListener::listenSocket()` → `RelayServer::listen()` | **HONEST_FAIL** — `:249` |
| `--once` `:253-259` | `RelayListener::runPass()` `:255` (0.5s bounded accept) | **LEGITIMATE_NOOP** — `:258`; zero clients in a bounded accept pass is the normal case |
| daemon loop `:274-286` | `runPass()` → `serveOnce()` | **DEFECT-6** — `return self::SUCCESS` at `:286` after the loop breaks; `runPass()` returns `false` both for `stop()` **and** for a caught throwable (`RelayListener.php:64-68`), and with the default `null` logger (`:77-89`) that error reaches no sink at all |

**Testability:** yes. Constructor injection is the seam: `$serverFactory`, `$logger`, `$vaultFactoryResolver` (`:77-89`); config comes from `config('teleframe.relay')` `:93`. No upstream dial happens unless a client is accepted (`upstreamResolver():290-307`).

### 5. `src/Laravel/Console/SuperviseCommand.php`

`signature` — `teleframe:supervise` + `--process=*`, `--once`, `--status`, `--ticks=` (`:44-48`).

| Sub-action | Work seam | Honest no-op verdict |
| --- | --- | --- |
| unknown process name `:61-68` | `ProcessCatalog::commandFor()` `:182` | **HONEST_FAIL** — `:67` (`UnknownProcessException`) |
| empty spec set `:70-76` | `specsFor()` `:212` | **HONEST_FAIL** — `:75` |
| `--status` `:80-95` | `Supervisor::report()` `:128` | **LEGITIMATE_NOOP** — `:134`; a status query answered successfully (specs are registered at `:90-92`, so the old `supervised: []` bug is closed) |
| supervise run `:105-115` | `Supervisor::supervise()` → `tick()` → `spawner->spawn()` | **DEFECT-7** — unconditional `return self::SUCCESS` at `:115`: a bounded `--once`/`--ticks` run in which every row is non-`RUNNING` (spawn threw → `Supervisor.php:291-302` sets the handle null + backoff, or `EXHAUSTED`) prints a table and exits 0 |

**Testability:** yes. `teleclient.supervisor.spawner` (`ProcessSpawnerContract`) `:245`, `ProcessCatalog::SPECS_KEY` `:29`, `OpsReadModel::REDIS_KEY` `:36`, `LoggerInterface` `:296`. `--status` starts no process (spawner resolved lazily at `:78` — wait, it *is* resolved at `:78` before the `--status` branch, but only *called* on adoption, which `--status` skips).

### 6. `src/Laravel/Console/IngestCommand.php`

`signature` — `teleframe:ingest` + `--once`, `--max=`, `--replay-dead-letters` (`:23-26`).

| Sub-action | Work seam | Honest no-op verdict |
| --- | --- | --- |
| `--replay-dead-letters` `:46-55` | `IngestConsumer::replayDeadLetter()` `:47` | **LEGITIMATE_NOOP** — `:54`; zero replayed is warned explicitly at `:51` naming both causes (empty DL / all-poison) |
| group creation `:74-78` | `IngestConsumer::ensureGroup()` (`:219-242`) | **HONEST_FAIL** — `:77`; the exact false-success shape its own comment at `:69-73` describes |
| `--once` `:80-84` | `consumeOnce()['processed']` `:81` | **LEGITIMATE_NOOP** — `:83`; group verified at `:74`, so `processed:0` means an idle stream, not a missing group |
| daemon loop `:96-112` | `consumeOnce()` `:98` until `--max`/signal | **LEGITIMATE_NOOP** — `:112`; iteration count printed at `:110` |

**Testability:** fully. `IngestCommand::CONSUMER_CLASS` `:21` resolved at `:36`, plus `RedisConnectionContract` for `LaravelRedisAdapter`. Existing proof: `tests/Console/IngestCommandTest.php:149-150`.

---

## DEFECTs — exact minimal changes

**D1 · `DaemonCommand.php:542-545` — `--once` never bounds the supervisor.**
Replace the registered closure:
```php
$rotations = 0;
$daemon->onLoop(function () use ($daemon, $once, &$rotations): void {
    if ($once && $rotations > 0) {
        $daemon->stop();

        return;
    }
    $rotations++;
    $this->reseatAccounts($daemon);
    $this->drainBusOnce();
});
```
(`onLoop` is single-slot, `Daemon.php:107-110`, so this must extend the existing closure, not add one. `stop()` fires at the top of the *second* rotation — calling it in the first would exit before any worker ticked.) Alternative (outside the audited set): a `maxRotations` parameter on `Daemon::run()`.

**D2 · `BackfillCommand.php:275-277` — `--discover` exits 0 having stored nothing.**
Add a property `private int $storedStatements = 0;` and increment it in the persister where `:1456` tests `$written['inserted'] > 0`. Then:
```php
if ($discoverOnly && ! $full) {
    if ($this->discoveredPages > 0 && $this->storedStatements === 0) {
        $this->error('discover: no dialogs page wrote any statement — --peer=<id> stays unresolvable until a later run stores its access_hash.');

        return self::FAILURE;
    }

    return self::SUCCESS;
}
```
`$discoveredPages` = `count($discovered) > 0`. Silent loss: the run prints a full peer list, stores zero hashes, exits 0, and every later `--peer=<id>` is refused with `peer_without_access_hash` — the defect the block at `:1311-1345` documents.

**D3 · `DaemonCommand.php:125` + `:542` — `--poll-only` is a dead flag.** Add `$pollOnly = (bool) $this->option('poll-only');` next to `:164-166` and guard the drain in the closure: `if (! $pollOnly) { $this->drainBusOnce(); }`. (Deleting the option is the other honest choice — the drain is now unconditional by design, `:531-541`.)

**D4 · `DaemonCommand.php:950-955` + `:288-290` — a dead ingest half exits 0.** Make `ensureConsumerGroup(): bool` return `false` on non-`BUSYGROUP`, and at `:162-163`:
```php
if (! $this->ensureConsumerGroup()) {
    $this->components->error('Redis consumer group could not be created — the daemon would ingest nothing.');

    return self::FAILURE;
}
```
`drainBusOnce()`'s catch stays (a drain failure must not kill the poller), but a first-pass group failure now stops the run instead of starting a healthy-looking daemon. Silent loss as written: poll → stream grows, `tf_messages` stays 0, no handler runs, exit 0 — exactly `:531-541`.

**D5 · `BackfillCommand.php:942` — 0 messages + all peers dead exits 0.** Insert before the `$ingestFailures` check at `:928`:
```php
if ($messages === 0 && $dead > 0) {
    $this->error(sprintf('backfill account=%d: 0 message(s) fetched and %d peer(s) ended dead — no history was crawled.', $accountId, $dead));

    return self::FAILURE;
}
```

**D6 · `RelayCommand.php:274-286` — an accept-loop error exits 0, silently.** In `RelayListener.php`, add `private ?\Throwable $lastFailure = null;` + a `lastFailure(): ?\Throwable` accessor, and set it in the catch at `:65`. Then in `RelayCommand.php`, before `:284`:
```php
foreach ($listeners as $listener) {
    if (($failure = $listener->lastFailure()) !== null) {
        $this->components->error('Relay listener pass failed: '.$failure->getMessage());

        return self::FAILURE;
    }
}
```
The message text matters because with the default `null` logger (`:77-89`) the current failure never reaches any sink at all.

**D7 · `SuperviseCommand.php:112-115` — a bounded run that supervised nothing exits 0.**
```php
$this->render($rows);
$supervisor->stop();

$bounded = (bool) $this->option('once') || $this->option('ticks') !== null;
if ($bounded) {
    foreach ($rows as $row) {
        if ($row->status === ProcessState::RUNNING) {
            return self::SUCCESS;
        }
    }

    $this->components->error('No supervised process is running — the bounded run supervised nothing.');

    return self::FAILURE;
}

return self::SUCCESS;
```
(`ProcessState` is already imported, `:11`.) Unbounded-mode exit 0 stays correct — that path only ends on Ctrl-C.
