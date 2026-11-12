You are a READ-ONLY bug-hunting sub-lane (L3) inside a larger audit of /home/me/Documents/projects/teleframe. Your scope is ONLY the BACKFILL subsystem.

READ-ONLY ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Read only, using grep/rg/read/glob. BOUND EVERY COMMAND: `timeout -k 5 <secs> <cmd>` with 10-40s for reads. Exit 124 is a NAMED FAILURE you must report, not a silent retry.

FILES IN YOUR SCOPE (read all of them fully):
- /home/me/Documents/projects/teleframe/src/Teleframe/Backfill/BackfillWorker.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Backfill/FetchQueue.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Backfill/EloquentCursorStore.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Backfill/MemoryCursorStore.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Backfill/CursorStoreContract.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Backfill/DialogDiscovery.php
- the `teleframe:backfill` console command under /home/me/Documents/projects/teleframe/src/Laravel/Console/
- /home/me/Documents/projects/teleframe/docs/scaling.md (backfill section — the CLAIMED behaviour/spec)
- any tests: `rg -l "Backfill|CursorStore|FetchQueue" /home/me/Documents/projects/teleframe/tests`

CLAIMED BEHAVIOUR (verify code against this):
- `PAGE_SIZE = 100`
- request budget is halved via `intdiv($budget, 2)` reserving >= 50% headroom
- `MAX_ATTEMPTS = 5`
- flood cap = 3600 seconds
- rewind-guard at EloquentCursorStore.php lines ~38-42 keeps the MINIMUM offset (never goes backwards)

HUNT FOR REAL DEFECTS, in this priority order:
1. A retry/attempt counter that RESETS on success — which would allow an infinite loop, or conversely a counter that NEVER resets so a permanently-failing message blocks the queue forever. Trace exactly where MAX_ATTEMPTS is compared and where the counter is reset.
2. A cursor that ADVANCES PAST a message it failed to fetch — silent history data loss. This is the highest-value bug class here. Trace: on a partial page failure (some messages fetched, some not), does the cursor advance by the full page, by the successful count, or not at all? Does a mid-page exception skip the rest?
3. The rewind-guard at EloquentCursorStore.php:38-42 — does keeping the MINIMUM offset mean a cursor can go backwards FOREVER (e.g. a stale writer repeatedly resets it to an old value, so backfill never progresses)? Find every writer of the cursor row and check whether any writes are unordered/unlocked.
4. `intdiv($budget, 2)` when `$budget == 1` → intdiv(1,2) = 0 → a zero request budget. Does that stall the loop forever (no progress, no exit) or spin at 100% CPU? Trace what the caller does with a 0 budget. Also check `$budget == 0` and negative budget paths.
5. Concurrent writers: two processes (e.g. two backfill workers, or a backfill worker and the daemon) writing the SAME account's cursor row with no DB lock / no compare-and-swap / no transaction. Look at EloquentCursorStore for `lockForUpdate`, transactions, or optimistic concurrency. Report if absent, with the concrete lost-update scenario.
6. Flood-wait handling: is the 3600s cap actually enforced, and does exceeding it exit/raise rather than sleep forever? Does a flood-wait sleep block the SIGTERM handler?
7. Busy-spin: any loop that spins at 100% CPU (no sleep) when the server is unreachable, the queue is empty, or the budget is 0.
8. Resource leaks per iteration: unclosed cursors/sockets/files accumulated per loop iteration.
9. Zero-regex violation: `preg_*()` anywhere under /home/me/Documents/projects/teleframe/src/Teleframe/** is FORBIDDEN. Run `rg -n "preg_" /home/me/Documents/projects/teleframe/src/Teleframe/Backfill/` and report ANY hit with file:line.

METHOD — THIS IS THE IMPORTANT PART:
- For each candidate defect, construct a CONCRETE failure scenario with real values (e.g. "budget=1 → reserve=intdiv(1,2)=0 → spend=0 → page never fetched → while(true) with no counter increment → infinite loop").
- Then TRY TO REFUTE it by reading further — find the guard that prevents it, check the caller, check the loop condition. A lot of suspicions die here and that is a GOOD outcome; do not report a refuted suspicion as a defect.
- If you cannot fully refute it, report it as SUSPECTED with explicit confidence AND a description of the refutation attempt.
- NEVER invent a defect. Quote real code (file:line plus actual lines) for every claim. If you did not read the line, do not cite it.

RETURN FORMAT (be precise and terse):
A numbered FINDINGS list. For each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, one-sentence defect, concrete trigger with real values, confidence (HIGH/MEDIUM/LOW), and what you tried to refute it and why it survived (or died).
Then a "RULES OUT" listing what you checked and found CORRECT, with file:line evidence.
Return raw findings text — no files written.

I'll start by reading all the in-scope files.

Now the supporting checks — regex policy, docs spec, migration DDL, and the config defaults.

Now let me check the ingester seam (partial-page storage), other writers of the cursor table, and signal wiring.

Now the ingester seam and the tests/docs claims.

Now checking the second writer of the cursor table, the replay test, and the ingest failure path.

Now let me verify the concurrency and loop-termination claims with targeted greps.

Let me verify the offset semantics and check what the tests actually cover.

Let me verify the two highest-value suspicions with exact line reads and check for refutations.

Let me verify the cross-run attempt claim and the ingest-failure path precisely.

I've read every file in scope plus the DDL, the provider bindings, the docs claim, and the tests. Here are the results.

---

# FINDINGS

## 1. CRITICAL — A page the writer REFUSED to store is still counted as crawled: the cursor advances past it and the durable ledger makes the loss permanent

`src/Laravel/Console/BackfillCommand.php:749-762` + `:769` + `:830`/`:854`, with `src/Teleframe/Backfill/BackfillWorker.php:143-147`.

The worker's `onBatch` seam is `callable(list): void` and is invoked at `BackfillWorker.php:143`, **before** `$offsetId = $lastId` at `:147`. The command's callback reads the writer's report and only appends to `$ingestFailures` — it never throws and never signals failure back:

```php
749:  static function (array $batch) use ($ingester, &$ingestFailures): void {
756:      $report = $ingester($batch);
757:      $reason = trim((string) ($report['reason'] ?? ''));
759:      if ($reason !== '') {
760:          $ingestFailures[] = sprintf('%d message(s): %s', count($batch), $reason);
761:      }
762:  },
```

The default binding (`src/Laravel/Providers/TeleframeServiceProvider.php:331-352`) returns `['stored' => 0, 'root' => null, 'reason' => ...]` when the write throws — it does **not** rethrow. So control returns to `BackfillWorker.php:144-147`, which advances the offset by the **full page length**:

```php
144:  $messages += count($page);
146:  $lastId = $page[count($page) - 1]['id'];
147:  $offsetId = $lastId;
```

That offset is then persisted as durable progress at `BackfillCommand.php:854-863` (and `:830-837`), and `$cursors[$peer]` is overwritten at `:769`.

**Concrete trigger:** account 7, peer `chat`, budget 25 (→ 12 requests). Pass 1 fetches a 12-message page (ids 900..889). `UpdateIngestor::ingest()` throws `QueryException: SQLSTATE 42703 column … does not exist` (the exact older-DB failure the command's own header documents at `:47-49`). The writer returns `stored=0`. The worker sets `offset_id = 889`. The ledger persists `offset_id=889, status=active`. The run ends and `BackfillCommand.php:881-893` prints `ingest: 1 batch(es) were NOT stored` and returns `FAILURE`. The operator fixes the schema and re-runs: `$cursors['chat'] = 889` (`:695`), so the crawl resumes **below** the lost page. Messages 890–900 are never requested again, and the run now exits 0 with no indication they are missing.

**Confidence: HIGH.**

**Refutation attempt and why it survived.** I looked for every place the failed page could be recovered or the cursor held back:
- The rewind guard cannot help — `EloquentCursorStore.php:43-47` keeps `min($stored, $incoming)`, so a later run starting at 889 writes 889 or lower; nothing ever re-requests 890–900.
- `$ingestFailures` is checked at `:881`, **after** the `while (true)` loop and after every `upsertCursor` call. There is no rollback, no cursor hold-back, and no `break` on ingest failure.
- The `ReplayedHistoryPageConvergesTest` guarantees a *successful* replay is idempotent, but nothing re-drives an *unsuccessful* page, so idempotency is not reached.
- `tests/Console/BackfillCommandTest.php` asserts the error line and exit code, but I found no assertion anywhere on the persisted `offset_id` after a refused batch. The defect is untested.

The only recovery is `--restart` (and even that is broken for active rows — see finding 2).

---

## 2. HIGH — `--restart` does not forget ACTIVE cursors, and the `min()` rewind guard silently discards the restart

`src/Laravel/Console/BackfillCommand.php:655-660`, `:699-701`, against `src/Teleframe/Backfill/EloquentCursorStore.php:43-47`.

`--restart` is documented in the signature at `:172` as *"Forget every durable cursor for this account and crawl from offset 0 again"*, and the run prints exactly that claim at `:673`. But the `forget()` loop is scoped to terminal peers only:

```php
655:  if ($this->option('restart')) {
656:      foreach (array_keys($terminal) as $peerKey) {
657:          $store->forget($accountId, (string) $peerKey);
658:      }
659:      $terminal = [];
660:  }
```

`$terminal` comes from `terminalPeers()` (`:653`), which returns only `complete|dead` rows (`EloquentCursorStore.php:91`). An `active` row — which is exactly what every budget stop and every `--full` requeue writes (`:834`, `:860`) — is **never forgotten**. `:700` clears only the in-memory map:

```php
699:  if ($this->option('restart')) {
700:      $cursors = []; // rows were already forgotten above; crawl from 0
701:  }
```

The comment on `:700` is factually wrong about the store.

**Concrete trigger:** peer `chat` has a durable row `offset_id=500, status=active` (written by a budget stop on a previous run). Operator runs `--full --restart`. `$terminal` is empty → no `forget()`. `$cursors=[]` → the crawl starts at 0 and immediately fetches the newest page, producing `offset_id=1000`. `upsertCursor` computes `match`: `stored=500`, `incoming=1000`, both non-zero → `min(500, 1000) = 500`. **The restart is discarded by the rewind guard on the very first write.** The next plain `--full` run resumes at 500 and re-crawls 500→1000, re-fetching and re-writing every message the `--restart` run already stored.

**Confidence: HIGH.**

**Refutation attempt and why it survived.** I checked whether `forget()` is reached another way — it is only called at `:657`, and `--restart` is the only caller. I checked whether `min()` would be bypassed by the `$stored === 0` arm (`EloquentCursorStore.php:44`) — it is not, because `$stored` is 500, not 0. I checked whether the in-memory `$cursors=[]` compensates — it does for the current run only; the persisted row is what the *next* run reads at `:695`. The two mechanisms (`forget`-scoped-to-terminal, and `min`-guard) are individually defensible and jointly wrong.

---

## 3. HIGH — No lock, no transaction, no CAS on the cursor row: `offset_id`, `attempts` and `status` are all last-writer-wins

`src/Teleframe/Backfill/EloquentCursorStore.php:33` and `:49-58`.

```php
33:  $existing = $this->findCursor($accountId, $peerKey);
34:  $stored = (int) ($existing['offset_id'] ?? 0);
...
49:  DB::table('tf_backfill_cursors')->updateOrInsert(
```

This is a read-modify-write with no `DB::transaction`, no `lockForUpdate`, and no compare-and-swap. I grepped the whole Backfill directory and `BackfillCommand.php` for `lockForUpdate|sharedLock|DB::transaction|->transaction(|beginTransaction|advisory|GET_LOCK|compareAndSwap` — **zero hits**.

The `min()` guard at `:46` protects `offset_id` from *increasing*, but it is computed from a **stale read**, so it does not prevent the cursor from moving backwards under interleaving:

- A reads `stored=1000`. B reads `stored=1000`.
- B crawls deeper, writes `min(1000,500)=500`.
- A writes `min(1000,900)=900` — **overwriting B's deeper progress.** The cursor regresses from 500 to 900.

`attempts`, `status` and `reason` (`:53-55`) have **no guard at all** — they are written verbatim from `$row`:

- Worker B finishes the peer and writes `status=complete`. Concurrent worker A, seeded from a pre-B read, writes `status=active`. `terminalPeers()` (`:91`) no longer reports the peer, so it is re-crawled and its offset rewound by the `min()` guard.
- Worker B dead-letters the peer (`attempts=5, status=dead`). Concurrent worker A writes `attempts=0, status=active`. **The dead-letter is erased and a permanently failing peer is retried indefinitely**, defeating the cross-run ledger documented at `docs/bus.md:258`.

**Concrete trigger:** two operators (or a cron plus a manual run) both execute `php artisan teleframe:backfill --account=501558149 --full` against the same account and peer `channel:1232026269`. Both read `offset_id=1000`. Worker A reaches 900, worker B reaches 500. Final row: whichever writes last wins — a re-crawl of 400 messages' worth of pages, or a resurrected dead peer.

**Confidence: HIGH** that the guard is absent and the mechanism is real; **MEDIUM** on real-world likelihood, since nothing in the codebase prevents an operator from running two instances and `--restart` actively encourages re-running.

**Refutation attempt and why it survived.** I looked for a lock at a higher layer — a container-level mutex, an advisory lock in the command, or a unique-constraint trick. The DDL (`src/Laravel/Migrations/2026_09_25_000300_create_tf_backfill_cursors_table.php:47`) has `unique(['account_id','peer_key'])` and no version/updated_at column to CAS on; `$table->timestamps()` at `:45` exists but is never populated or compared by `updateOrInsert`. I confirmed the daemon does not write this table (only `EloquentCursorStore` and the mirror catalog comment reference it), so the collision is between backfill invocations, which is a realistic operator action.

---

## 4. HIGH — `--budget=1` (or `0`, or any negative) permanently dead-letters EVERY peer as `stalled-no-progress`

`src/Teleframe/Backfill/FetchQueue.php:44` + `src/Laravel/Console/BackfillCommand.php:704` + `:845-863`.

`quotaSlice(1, 1) = intdiv(intdiv(1, 2), 1) = intdiv(0, 1) = 0`. The worker's loop is then never entered:

```php
94:   $maxRequests = FetchQueue::quotaSlice($this->requestBudget, 1);
...
100:  while ($requests < $maxRequests) {   // 0 < 0 === false
...
150:  return $this->result($messages, $requests, $offsetId, 'budget', 'request_budget_exhausted');
```

The budget is floored at 1, never rejected, and there is no lower-bound validation on the option:

```php
704:  max(1, (int) ($this->option('budget') ?: $this->configInt('request_budget', 25))),
```

`--budget=1`, `--budget=0`, `--budget=-99` and `TELEFRAME_BACKFILL_BUDGET=1` all yield `requestBudget=1` → `maxRequests=0`. With `--full`, the command's stall guard conflates *"the budget is too small to ever issue a request"* with *"the server refused to go deeper"*:

```php
845:  if ($result['messages'] === 0 && $result['offset_id'] === $start) {
846:      $deadPeers[$peer] = true;
847:  }
...
858:      'status' => $deadPeers[$peer] ?? false
859:          ? CursorStoreContract::STATUS_DEAD
860:          : CursorStoreContract::STATUS_ACTIVE,
861:      'reason' => $deadPeers[$peer] ?? false ? 'stalled-no-progress' : '',
```

**Concrete trigger:** `php artisan teleframe:backfill --account=501558149 --full --budget=1` against an account with 103 dialogs. For every peer: zero requests issued, `messages=0`, `offset_id` unchanged → `stalled-no-progress` → `status=dead` written to `tf_backfill_cursors`. All 103 rows are now terminal. Every subsequent run — including one with `--budget=25` — is filtered at `:665` (`if (isset($terminal[$key])) continue;`) and exits at `:676-684` with *"all 103 peer(s) already terminal in the cursor ledger (nothing to crawl)"*. **Zero requests are ever spent and the crawl is unrecoverable without `--restart`, which is itself broken by finding 2 for active rows — though these are `dead`, so `forget()` does fire and recovery is possible here.**

**Confidence: HIGH.**

**Refutation attempt and why it survived.** I first suspected an infinite loop or 100% CPU spin here and was wrong to keep that framing: the `while` loop is never entered, so there is **no spin** — it is a single clean pass per peer. I then checked whether `$sweeps` (`:865`) or the `deadPeers` short-circuit (`:737-741`) rescues the peers — they do prevent looping, but that is exactly what makes the outcome terminal-and-permanent. I checked whether `--budget=1` is rejected upstream — it is not; `max(1, …)` actively preserves it. The `docs/bus.md:255` claim *"budget 25 → at most 12 requests"* documents only the normal case; nothing documents or guards the degenerate one.

---

## 5. MEDIUM — A peer dead-lettered after ONE bad run is never retried; the cross-run 5-attempt ledger in `FetchQueue::seed()` is unreachable dead code

`src/Laravel/Console/BackfillCommand.php:803-818` + `:653-670` + `:689-697`, against `src/Teleframe/Backfill/FetchQueue.php:75-93`.

When `process()` returns `dead`, the command writes `status = STATUS_DEAD` immediately (`BackfillCommand.php:814`), regardless of the restored attempt count. `terminalPeers()` (`EloquentCursorStore.php:91`) then reports it, and `:665` drops it from the queue **before** the restore loop at `:689-697` ever reaches `seed()`.

So `FetchQueue::seed()`'s entire exhausted branch — the `attempts >= self::MAX_ATTEMPTS` arm at `:81-90`, whose docblock at `:63-70` explicitly describes restoring the cross-run ledger — can never fire from this command. Tracing the write sites: `attempts` is only ever written as `0` (`:793`, done), `< 5` (`:833`/`:857`, budget/active), or `>= 5` **together with** `status=dead` (`:813-814`). There is no reachable state of `attempts >= 5 && status != dead`.

**Concrete trigger:** a peer that hits a 30-minute network outage during a `--full` run. `BackfillWorker.php:125-131` counts 5 consecutive `Throwable`s and returns `dead`. `BackfillCommand.php:806-817` writes `attempts=1, status=dead` — note **one** attempt, not five. The peer is now terminal forever. The next run, with the network healthy, filters it at `:665` and never retries. `docs/bus.md:258` claims *"FetchQueue attempt accounting across runs dead-letters after 5"*; the shipped behaviour is "dead-letters after the first run that ends in 5 consecutive in-run failures".

**Confidence: HIGH** on the reachability analysis (the write-site trace is exhaustive); **MEDIUM** on severity, since a peer needing 5 *consecutive* failures is a weak peer.

**Refutation attempt and why it survived.** I looked for a path that re-activates a `dead` peer without `--restart` — there is none; `terminalPeers` is the only filter and `--restart` (`:655-660`) is the only bypass. I checked whether `$queue->fail()` could leave the peer in `pending` for a later pop within the same run — no, `:806` re-queues it, but `:818` sets `$deadPeers[$peer]=true` and `:737-741` immediately completes and skips it.

---

## 6. MEDIUM — The interruptible-sleep design is inert in production: no caller ever passes `$shouldStop`, and discovery uses a raw blocking `sleep()`

`src/Teleframe/Backfill/BackfillWorker.php:98` + `:186-198`, and `src/Laravel/Console/BackfillCommand.php:746-764` + `:1259`.

`BackfillWorker.php:98` defaults the stop flag to a constant-false closure:

```php
98:   $stop = $shouldStop !== null ? Closure::fromCallable($shouldStop) : static fn (): bool => false;
```

The command calls `process()` with **four** arguments at `:746-764` — `$peer`, `$fetch`, `$onBatch`, `$start`. There is no fifth. I grepped every `process(` call site in `tests/Backfill/BackfillWorkerTest.php` and none passes one either. So `$stop()` is always `false` and `interruptibleSleep` (`:195`) degenerates to a plain sleep of the same total duration.

This falsifies the worker's own docblock at `:70-71` and `:82-83` (*"a `$shouldStop` flag flipping mid-wait is honored within ~1s … the run returns with status 'budget' / reason 'stopped'"*) — no shipped code path can produce `reason: 'stopped'`.

**Concrete trigger:** a peer answers `FLOOD_WAIT_900`. `BackfillWorker.php:118` sleeps `min(900, 3600) = 900` seconds in 900 one-second slices inside `runQueue`'s `while (true)`. Operator presses Ctrl-C / the supervisor sends SIGTERM. I grepped `pcntl|SIGTERM|register_shutdown` across `src/` — the only hits are in `src/Teleframe/Daemon/`, none in `BackfillCommand.php`. No handler is registered, no cursor is persisted for the in-flight peer (writes only happen after `process()` returns), so the pass's work is lost and the peer restarts from its last persisted offset on the next run.

Discovery is worse: `fetchDialogsPage` uses a **raw** `sleep($wait)` at `:1259`, not the interruptible sleeper, retried up to 5 times (`:1253`):

```php
1257: $wait = (int) min($e->seconds, $cap);
1259: sleep($wait);
```

Four floods of 3600s each = **up to 4 hours of uninterruptible blocking sleep**, during which the peer queue has not even been built. These sleeps also consume **none** of the request budget, because discovery runs outside `BackfillWorker`.

**Confidence: HIGH.**

**Refutation attempt and why it survived.** I checked that the flood cap itself is genuinely enforced — it is, at `BackfillWorker.php:118` (`min($e->seconds, $this->floodCapSeconds)`) and `:1257`, and exceeding it does not loop forever (it sleeps the cap and retries the same offset, bounded by the 5-consecutive-failure dead-letter). So finding 7 of the hunt list is a **RULES OUT**, not a defect. What survives is narrower: the stop-responsiveness machinery is present, documented, tested-by-none, and unreachable, and the discovery sleep is both uninterruptible and unbudgeted.

---

## 7. MEDIUM — `--full`'s stall guard misses a repeated page, so a non-advancing cursor spins up to 1,000,000 network sweeps

`src/Laravel/Console/BackfillCommand.php:845` + `:865`.

```php
845:  if ($result['messages'] === 0 && $result['offset_id'] === $start) {
846:      $deadPeers[$peer] = true;
847:  }
```

The guard requires **both** zero messages **and** an unmoved cursor. A peer that returns the *same non-empty page* every pass satisfies neither: `messages > 0` and — because `BackfillWorker.php:146-147` sets `$offsetId = $page[last]['id']` from the returned page — `offset_id` differs from `$start` on the first pass but then repeats a fixed value. The peer is requeued at `:849` and re-polled forever. The only backstop is:

```php
865:  if (++$sweeps > 1_000_000) {
866:      break; // absolute guard against a pathological cursor
867:  }
```

**Concrete trigger:** an intermediary or a buggy server that ignores `offset_id` and returns the newest 12 messages on every call. Peer `chat`, budget 25 → 12 requests per sweep. Each sweep fetches 12 messages, `messages=12`, cursor pinned at 889, never marked stalled. The loop runs to 1,000,000 sweeps ≈ **12,000,000 `messages.getHistory` requests** with no sleep between them, before `:866` finally breaks. The run then reports a plausible `messages:12000000` and exits 0.

**Confidence: MEDIUM** — the code path is unambiguous and unguarded; the trigger requires a server that misbehaves, so real-world likelihood is uncertain. Note the operator-visible harm is high (an unthrottled request flood against Telegram, which will earn a much larger flood-wait, compounding finding 6).

**Refutation attempt and why it survived.** I checked whether `$cursors[$peer]` (`:769`) or the store's `min()` guard would converge the cursor — both faithfully reproduce the non-advancing value, so neither breaks the cycle. I checked whether `$sweeps` is reached — it is, but only after a million iterations. I checked whether the worker's own budget bounds it — it bounds each `process()` call (12 requests), not the outer `while (true)`. `docs/bus.md` describes no such outer bound.

---

## 8. LOW — `MAX_ATTEMPTS = 5` is duplicated as two independent constants that can silently diverge

`src/Teleframe/Backfill/BackfillWorker.php:32-33` and `src/Teleframe/Backfill/FetchQueue.php:19-20`.

```php
// BackfillWorker.php
32:  /** Consecutive failed fetches (flood or generic) before a run goes dead (mirrors FetchQueue::MAX_ATTEMPTS). */
33:  public const MAX_ATTEMPTS = 5;

// FetchQueue.php
19:  /** Attempts before a peer is dead-lettered (mirrors the fork). */
20:  public const MAX_ATTEMPTS = 5;
```

`BackfillWorker` compares against `self::MAX_ATTEMPTS` (`:114`, `:129`) and never references `FetchQueue::MAX_ATTEMPTS`, despite the docblock saying it mirrors it. The two counters govern different lifetimes (consecutive-in-run vs. across-runs), so editing one to change in-run tolerance would leave the cross-run ledger at 5 with no compile-time or test-time signal.

**Confidence: HIGH** (both definitions read directly). No behavioural defect today — both are 5 — hence LOW.

---

## 9. LOW — `PAGE_SIZE = 100` is never reached in practice; it is a ceiling, not the page size

`src/Teleframe/Backfill/BackfillWorker.php:27` and `:105`.

```php
27:   private const PAGE_SIZE = 100;
...
105:  $limit = min($maxRequests - $requests, self::PAGE_SIZE);
```

With the shipped default `--budget=25` → `maxRequests = 12` → `limit = 12`. `PAGE_SIZE=100` is only reached at `--budget >= 200`. Verified by `tests/Console/BackfillCommandTest.php:120-122`, which asserts `requests:2` for a 1-message page under `--budget=10` → `maxRequests=5`. Not a defect — the code is correct and the docblock at `:64` states the formula honestly — but the hunt brief's claim "`PAGE_SIZE = 100`" describes a bound that no default configuration exercises.

---

# RULES OUT

- **`preg_*` in the Backfill subsystem — CLEAN.** `rg -n "preg_" src/Teleframe/Backfill/` returned **exit 1, zero hits**. A wider `rg` over `src/Teleframe/` found only three matches, all inside prose comments explaining the ban (`src/Teleframe/Ingest/MessageSearchIndexer.php:92`, `src/Teleframe/Store/Backup/PeerTarget.php:32`, `src/Teleframe/Warm/WarmLedger.php:171`). The zero-regex rule holds. `BackfillWorker.php:174` explicitly cites `instanceof` + `mb_substr` as the regex-free alternative and uses them at `:179-183`.

- **Attempt counter that resets on success, allowing an infinite loop — REFUTED.** `BackfillWorker.php:142` (`$failStreak = 0`) resets only on a *successful* fetch, exactly as documented at `:73`. Every exit path from the `while` loop increments `$requests` — `:111` (flood), `:126` (generic throwable), `:136` (success) — so `while ($requests < $maxRequests)` at `:100` is strictly bounded. There is no path that loops without consuming budget.

- **Attempt counter that never resets, blocking a queue forever — REFUTED at the in-run level.** `FetchQueue::complete()` (`:168-171`) unsets the peer, and `BackfillCommand.php:793` persists `attempts=0` on `done`. The cross-run half of this concern is real but is reported as finding 5 (the counter's *terminal write* is premature, not its reset).

- **Flood cap of 3600s not enforced / sleeping forever — REFUTED.** Enforced in both paths: `BackfillWorker.php:118` `min($e->seconds, $this->floodCapSeconds)` with the default `3600` from `src/Laravel/config/teleframe.php:407`, and `BackfillCommand.php:1257` `min($e->seconds, $cap)`. Exceeding the cap does not raise or exit — it sleeps the cap and retries the same offset, bounded by the 5-consecutive-failure dead-letter at `BackfillWorker.php:114-116`. Pinned by `tests/Backfill/BackfillWorkerTest.php:59-80` (flood 7200 → 3600 chunks). The *interruptibility* gap is finding 6, which is a different defect.

- **Resource leaks per iteration — NONE FOUND.** No sockets, file handles, or database cursors are opened inside any loop in this subsystem. `EloquentCursorStore.php:63-66` and `:89-92` use `->get()`, which materialises a collection and releases the connection; `MemoryCursorStore` holds only arrays. `BackfillWorker` and `DialogDiscovery` are pure-array transforms. `FetchQueue::pending` is bounded by the number of peers (`fail()` at `:154-157` and `seed()` at `:84-87` both filter, never grow unboundedly).

- **Busy-spin on an unreachable server / empty queue — REFUTED.** The empty-queue case exits cleanly at `BackfillCommand.php:733-735` (`if ($peer === null) break;`). The unreachable-server case is bounded by `failStreak >= MAX_ATTEMPTS` (`BackfillWorker.php:114`, `:129`) and by the budget. The zero-budget case is a single clean pass, not a spin (see finding 4). The one spin-shaped path I found is the pathological-cursor case, reported as finding 7.

- **`--restart` short-circuit on `queued === 0` — correct.** `:676-684` returns 0 before constructing the worker, so a fully-terminal ledger cannot burn requests. This is what makes finding 4 silent rather than loud.

- **Claimed constants verified against code:** `PAGE_SIZE = 100` ✓ (`BackfillWorker.php:27`, with the caveat in finding 9); `intdiv($budget, 2)` halving ✓ (`FetchQueue.php:44`, `intdiv(intdiv($remaining, 2), $costPerFetch)`); `MAX_ATTEMPTS = 5` ✓ (duplicated, finding 8); flood cap 3600 ✓ (`BackfillWorker.php:44`, `config/teleframe.php:407`); rewind-guard keeps the minimum ✓ (`EloquentCursorStore.php:43-47`, `MemoryCursorStore.php:43-56`) — but see findings 2 and 3 for where that guard misfires.
