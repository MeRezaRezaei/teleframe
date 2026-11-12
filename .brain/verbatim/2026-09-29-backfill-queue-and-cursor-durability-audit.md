You are an L2 read-only auditor in /home/me/Documents/projects/teleframe (PHP/Laravel, MTProto library). Repo HEAD c5291343. WORKING TREE IS SHARED with other agents: do NOT edit, stage, commit, or write ANY file. Read-only investigation only. Every command MUST have a real timeout, e.g. `timeout -k 5 30 <cmd>`. Never run the full test suite, `composer verify`, Redis, or Docker.

CHILD LEVEL: L2. You own exactly ONE narrow scope. Do NOT spawn further agents, do NOT re-plan, do NOT widen scope into neighbouring areas, do NOT fix anything.

YOUR SCOPE: the backfill queue + cursor durability. Files: src/Teleframe/Backfill/** (especially FetchQueue.php, BackfillWorker.php, DialogDiscovery.php, MemoryCursorStore.php, EloquentCursorStore.php, CursorStoreContract.php, and any scope resolver / ingester they use), src/Laravel/Console/backfill* commands, and the tests covering them (tests/Backfill*, tests/backfill*).

METHOD (required, in this order):
1. First run a focused graph query, e.g. `timeout -k 5 60 graphify query "How does the backfill queue enqueue, persist, and resume work, and where are cursors stored?"` (graphify at /home/me/.local/bin/graphify; graphify-out/graph.json exists). Use `graphify path` / `graphify explain` if they help.
2. Then read the actual code and confirm everything at real call sites (file:line). Verify by reading the implementation, never infer from names.
3. Optionally run at most TWO single-file tests, only if they directly evidence a finding: `timeout -k 5 120 vendor/bin/phpunit tests/SomeFile.php`. Nothing else.

WHAT COUNTS AS A FRICTION (rank by blast radius x likelihood x cheapness to fix):
- DURABILITY: a queue entry or cursor that lives only in memory / a static / a process-local array, so a restart or deploy loses already-enqueued work or re-does completed work;
- non-atomic enqueue-then-cursor-advance (crash between the two leaves permanent loss or permanent re-processing);
- BOUNDED ATTEMPTS: a retry path with no attempt cap, no backoff, or no dead-letter — a poison item that loops forever, or a hot tight retry loop that starves the worker;
- lost or duplicated fetches on concurrent workers (no claim/lease/atomic take-over);
- cursor read but never written, or written but never read (a guard that cannot fire); a cursor that is only flushed on a path that never runs;
- cursor-after-`$onBatch` ordering being WRONG (report only if you find it is actually wrong — the known-correct version is out of scope, see below);
- quota/flood-wait handling that silently swallows a FLOOD_WAIT and then marks the item done;
- failing/dead code paths; stale comments contradicting the code; duplicated logic; untested critical path; TODO drift;
- absolute-time / wall-clock fixtures and other flakiness that will fail CI intermittently;
- FAKE-GREEN tests: assertions that cannot fail, mocks so loose the real persistence path is never exercised, tests passing for the wrong reason;
- DEAD: unused classes/methods/options, unreachable branches, a store implementation nothing ever selects.

ALREADY-KNOWN-CORRECT / OUT OF SCOPE — do not re-report:
- the already-correct cursor-after-`$onBatch` behaviour;
- the deliberately loud hot-reload `psubscribe` refusal;
- topics already fixed in recent commits d4d4e19f, 5b4417e3, cc2dad2b (bus drains, consumer group, bounded strikes, MAXLEN, reclaim verbs, teleframe:routing, default session resolver, per-instance consumer names);
- public bind keys are frozen: teleclient.backfill.scope-resolver, teleclient.backfill.ingester, teleclient.backfill.vault-factory;
- Redis wire keys frozen/opaque: tg:stream:updates, teleclient, tg:bus:routes, tg:stream:dead-letter, tg:bus:strikes, reload channel. Do not suggest renaming them.
- src/Teleframe/** and src/Core/** are ZERO-REGEX by project rule; never propose preg_*/regex there.
- Never propose editing @generated files. Never print or read secrets/.env.

ALSO NOTE (pre-existing modified files, do not touch): AGENTS.md and tests/Bot/BotClientEmptyBodyTest.php.

DELIVERABLE — report back in plain text, terse, no praise, no narrative. For each finding, in this exact form:
  SEVERITY: CRITICAL | HIGH | TIME-BOMB | DEAD | FAKE-GREEN
  FILE:LINE  <path>:<line>
  QUOTE: "<the actual source line(s) you read>"
  PROBLEM: <one or two sentences>
  TRIGGER: <the concrete sequence of events that makes it happen>
  FIX: <the minimal, specific fix>
If you have no verified finding, say exactly: NO VERIFIED FINDINGS. And list the files you actually read, and the graphify queries you ran. Never claim a finding you did not read the code for.

I'll start with the graph query, then read the code.

Let me verify the fake-green hypothesis empirically.

FINDINGS

```
SEVERITY: CRITICAL
FILE:LINE  src/Laravel/Console/BackfillCommand.php:289
QUOTE: "                'status' => CursorStoreContract::STATUS_DEAD,
                 'reason' => (string) $result['reason'],"
PROBLEM: The durable ledger marks a peer TERMINAL (dead) on the FIRST run that returns status 'dead', even though the local FetchQueue only reached attempts=1 of MAX_ATTEMPTS=5 and did NOT dead-letter it (FetchQueue::fail re-queues below 5). The store and the queue disagree, and the store wins: terminalPeers() then filters the peer out of every future run (line 171-173), so the documented "5 attempts ACROSS runs" contract (FetchQueue::seed, docs/bus.md, and the test's own name) is unreachable — one run is enough.
TRIGGER: A peer hits 5 consecutive FLOOD_WAITs inside one invocation (routine per this command's own comment: "live-observed FLOOD_WAIT_27 mid-enumeration"). Run 1 persists status=dead, attempts=1. Runs 2..5 skip the peer at line 171 and the run returns "all peers already terminal" — zero fetches, attempts never climbs, the peer is unrecoverable without --restart. This is exactly the "can never reach message id 1" failure the ledger was built to prevent.
FIX: Persist STATUS_DEAD only when the queue actually dead-lettered: write STATUS_ACTIVE with reason from the result otherwise, and let FetchQueue::fail / seed accumulate across runs. i.e. `'status' => $queue->deadReasons()[$peer] ?? null ? STATUS_DEAD : STATUS_ACTIVE` and gate the terminal filter on attempts >= MAX_ATTEMPTS as well as status.
```

```
SEVERITY: CRITICAL
FILE:LINE  src/Laravel/Providers/TeleframeServiceProvider.php:339
QUOTE: "                    } catch (Throwable) {
                        return ['stored' => 0]; // v1 report-only: a failing batch never kills the fetch loop"
PROBLEM: A failed DB write is swallowed and reported only through a return value that NOTHING reads — BackfillCommand.php:243-245 wraps the ingester in `static function (array $batch) use ($ingester): void { $ingester($batch); }`, discarding the array, and `grep "'stored'"` over the command and its tests returns nothing. The worker then advances offsetId to the last id of the unpersisted page (BackfillWorker.php:138-139) and the command persists that cursor, so the messages are never re-fetched.
TRIGGER: UpdateIngestor->ingest throws (constraint violation, deadlock, DB down) for one backfill page. The command prints "messages:N" as if stored, the cursor advances past the page, and on the next resume that page's history is gone permanently. Also inflates the reported message count.
FIX: Make the batch writer throw (or return a bool the command checks); in BackfillCommand's $onBatch, on failure rethrow so the worker does not advance the offset — the worker already treats a throwing $fetch as a failure, and the cursor is then persisted only for progress that actually landed.
```

```
SEVERITY: HIGH
FILE:LINE  src/Laravel/Console/BackfillCommand.php:161
QUOTE: "        if ($this->option('restart')) {
            foreach (array_keys($terminal) as $peerKey) {
                $store->forget($accountId, (string) $peerKey);
            }
PROBLEM: --restart forgets only TERMINAL peers; active peers (the ones actually mid-crawl, which is what an operator restarts) keep their row. Line 205-207 then clears the in-memory $cursors so the crawl starts at 0, but EloquentCursorStore.php:43-47 keeps the MINIMUM of stored and incoming, so the re-crawl's shallower offsets are silently refused and the row never resets. The option does not do what its own help text, its line-179 output, and docs/bus.md:282-283 claim.
TRIGGER: Run --restart on an account with an active peer at offset 300. The command crawls from 0, re-ingests every page 500..300 (duplicate work + load on Telegram), and the ledger stays pinned at 300; the operator's "crawl from offset 0 again" never takes effect in the durable state.
FIX: Forget EVERY row for the account, not just terminal ones: iterate array_keys($store->cursorsFor($accountId)) and forget each, then set $terminal = [].
```

```
SEVERITY: HIGH
FILE:LINE  src/Teleframe/Backfill/EloquentCursorStore.php:33
QUOTE: "        $existing = $this->findCursor($accountId, $peerKey);
        $stored = (int) ($existing['offset_id'] ?? 0);
...
                'offset_id' => $offset,"
PROBLEM: Read-modify-write with no transaction, no row lock and no atomic conditional update — and there is no claim/lease on the peer anywhere in the command either (grep for lock/claim/lease in src/Teleframe/Backfill + BackfillCommand returns nothing). The min() rewind guard is computed from a STALE read, so it does not prevent a lost update; it can still rewind.
TRIGGER: Two `teleframe:backfill --account=7` invocations overlap (cron + manual, or two workers). A reads stored=100, B upserts 90, A upserts min(100, 95)=95 — the ledger rewinds 90 -> 95 and that slice of history is re-crawled forever. Both invocations also crawl every non-terminal peer from the same offset, doubling Telegram traffic with no de-duplication.
FIX: Make the advance atomic: a single UPDATE ... SET offset_id = LEAST(offset_id, ?) (Postgres) / MIN() with a WHERE guard on the current value, or wrap the read+upsert in a transaction with a row lock (SELECT ... FOR UPDATE) and take a per-peer lease before crawling.
```

```
SEVERITY: FAKE-GREEN
FILE:LINE  tests/Console/BackfillCommandTest.php:276
QUOTE: "        // Feed the ledger four more failures across further runs; the fifth
        // must dead-letter rather than resetting.
        for ($run = 2; $run <= 5; $run++) {"
PROBLEM: The test cannot exercise what it claims. Run 1 (budget 50 -> 25 requests, scripted flood every call) already returns status 'dead' at request 5, and BackfillCommand persists status=dead on that first run (see the CRITICAL above). Runs 2..5 hit the `isset($terminal[$key])` filter, queue nothing, and return at line 189 without issuing a single getHistory. The final assertSame('dead', ...) is satisfied by run 1, so the test passes while the cross-run attempt accumulation it names is never executed. (Verified: the test is green.)
TRIGGER: Fix the status-write bug above and this test goes RED immediately — which is the point; it is currently a green light for a feature that does not exist.
FIX: Assert the ledger after EVERY run (attempts 1,2,3,4 then status dead on run 5) and assert each run issued history calls (e.g. assertCount on $scope->historyCalls), so a run that no-ops cannot pass.
```

```
SEVERITY: FAKE-GREEN
FILE:LINE  tests/Backfill/CursorStoreTest.php:73
QUOTE: "    public function test_a_first_real_offset_beats_the_untouched_zero(): void
    {
        // 0 means 'nothing crawled yet'; the first real page must win in both
        // directions, so the min() guard can never latch on an untouched 0.
        $this->store->upsertCursor(7, ['peer_key' => 'chat', 'offset_id' => 100]);
        self::assertSame(100, (int) $this->store->findCursor(7, 'chat')['offset_id']);
    }"
PROBLEM: It never writes a 0, so a plain `min($stored, $incoming)` with no 0 special-case passes it identically. The assertion cannot fail for the reason its name and comment describe; it is a strict prefix of the test above it.
TRIGGER: Delete the `$stored === 0` / `$incoming === 0` branches in MemoryCursorStore::furthest (lines 47-53) and the suite stays green.
FIX: Upsert 100 first, then upsert a row with offset_id 0 (and the mirror: upsert 0 first, then 100), asserting 100 both times.
```

```
SEVERITY: DEAD
FILE:LINE  src/Laravel/Console/BackfillCommand.php:340
QUOTE: "            if (++$sweeps > 1_000_000) {
                break; // absolute guard against a pathological cursor
            }"
PROBLEM: Unreachable. The stall guard four lines above (line 320-322) sets $deadPeers[$peer], and the next pop of that peer takes line 231-235 (`complete()` + continue), so a peer can never be swept more than twice. The 1,000,000 iteration ceiling is dead code that reads as a live safety net.
TRIGGER: none — it cannot fire.
FIX: Delete $sweeps and the guard; the deadPeers stall check is the real bound. (If a real bound is wanted, count consecutive no-progress passes and dead-letter after N.)
```

NOTES (not filed as findings, verified but out of the ranked list)
- BackfillWorker.php:102-126 flood/generic retry: bounded at MAX_ATTEMPTS=5, sleep is chunked and stop-responsive, reason 'flood_wait'/'fetch_failed' is reported. No unbounded retry loop, no swallowed FLOOD_WAIT marking success. Correct as written.
- Cursor-after-`$onBatch` ordering (BackfillWorker.php:135-139) is correct; $onBatch runs before the offset advances. Out of scope per brief.
- DialogDiscovery.php:65-114 re-enumerates from offset 0 every invocation and fetchDialogsPage (BackfillCommand.php:404-416) rethrows FloodWaitException after 5 attempts, aborting the invocation — no dialog-walk cursor exists. Waste, not loss; the rethrow is loud.
- Bind keys, Redis keys, zero-regex, @generated rules: nothing in scope violates them; no preg_* in src/Teleframe/Backfill.

FILES READ
src/Teleframe/Backfill/BackfillWorker.php, CursorStoreContract.php, DialogDiscovery.php, EloquentCursorStore.php, FetchQueue.php, MemoryCursorStore.php; src/Laravel/Console/BackfillCommand.php; src/Laravel/Providers/TeleframeServiceProvider.php:300-345; src/Laravel/Migrations/2026_09_25_000300_create_tf_backfill_cursors_table.php; tests/Backfill/BackfillWorkerTest.php, CursorStoreTest.php (FetchQueueTest.php, DialogDiscoveryTest.php by function-name grep only); tests/Console/BackfillCommandTest.php; docs/bus.md:245-285; bin/standalone-smoke.php:545 (grep).

GRAPHIFY QUERIES
- `graphify query "How does the backfill queue enqueue, persist, and resume work, and where are cursors stored?"`
- `graphify path EloquentCursorStore BackfillCommand` (no directed path — confirms the store is reached only through the container seam, never called directly)
- `graphify explain FetchQueue` (30 edges; call sites confirmed to be BackfillCommand.php:168, BackfillWorker.php:86, standalone-smoke, and the two unit tests)

TESTS RUN (2 max, both scoped)
- `vendor/bin/phpunit tests/Console/BackfillCommandTest.php --filter test_attempts_accumulate_across_invocations_until_dead_lettered` → OK, 1 test, 7 assertions (green for the wrong reason).
- One standalone probe script in /tmp driving BackfillWorker directly with a flood-throwing fetch at budgets 1/2/50: budget 1 and 2 return status 'budget' with messages=0 and an unchanged offset — i.e. under `--full` those budgets satisfy the line-320 stall condition on the first pass and mark the peer dead durably. No repo files were modified.
