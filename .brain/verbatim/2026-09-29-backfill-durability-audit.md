READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe (PHP). Do NOT write/edit any file. Do NOT git add/commit/checkout/stash. Do NOT read .env. Do NOT run the test suite or `composer verify`. Do NOT start redis/docker/background processes. Every command MUST be wrapped: `timeout -k 5 <secs> <cmd>` (use 20-30s for reads/greps). If a command exits 124, report it as a named failure and move on.

Child level: L2. You do EXACTLY the narrow thing asked. Do not re-plan, do not widen scope, do not spawn other agents.

TASK — audit ONLY backfill durability, in these files:
- src/Teleframe/Backfill/BackfillWorker.php
- src/Teleframe/Backfill/FetchQueue.php
- src/Teleframe/Backfill/DialogDiscovery.php
- src/Teleframe/Backfill/EloquentCursorStore.php
- src/Teleframe/Backfill/MemoryCursorStore.php
- src/Laravel/Console/BackfillCommand.php
(src/Teleframe/** is STRICTLY ZERO-REGEX — never propose regex there. Redis wire keys are FROZEN: stream `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, `tg:bus:strikes`; read them from src/Teleframe/Bus/StreamSchema, never hardcode, never propose renaming.)

ANSWER THESE EXACTLY:
1. Is the fetch QUEUE durable across a process restart, or does an interrupted run lose its already-queued peers? Cite file:line for where the queue lives (in-memory array? Redis list? DB table?) and where peers are enqueued/dequeued.
2. Is the attempt/retry ledger bounded? If an entry is added per attempt per peer with no cap/TTL, say so with file:line.
3. Can a throttled (rate-limited/backoff) peer starve the others — i.e. does the loop break or continue when a peer is throttled? file:line.

KNOWN CORRECT, DO NOT REPORT: the backfill cursor advances only AFTER $onBatch returns, so a crash re-fetches rather than skipping. Do not re-report that.

OUTPUT FORMAT (terse, no praise, no narrative): numbered 1-3, each one to four lines, each claim carrying `file:line` and a severity tag CRITICAL/HIGH/MEDIUM/OK. If a suspicion clears at the call site, say so explicitly in one line ("clears at file:line because ..."). End with a single NUGGETS line. If the code is correct on a point, say OK — do not invent problems.

1. **Queue durability — MEDIUM/OK.** Queue is a plain in-memory array `private array $pending` (src/Teleframe/Backfill/FetchQueue.php:23); pop at FetchQueue.php:99, requeue at FetchQueue.php:109/127, fail-requeue FetchQueue.php:162. Nothing persists pending membership, but it does not lose work: every peer is re-pushed from discovery each run (src/Laravel/Console/BackfillCommand.php:171-175) and per-peer `offset_id` is written through on every status change (BackfillCommand.php:265/282/305/329 → EloquentCursorStore.php:49). Clears at BackfillCommand.php:171 because the peer set is rediscovered and the resume cursor is durable, so an interrupted run re-queues the same peers at their persisted offsets. Residual: with `--no-persist` the offsets die (BackfillCommand.php:459), and peers *discovered after* the interruption point are lost for that run only.

2. **Attempt ledger bounded — OK.** Bounded by count, not by TTL: in-memory `attempts` is one int per peer, dead-lettered and removed from pending at `FetchQueue::MAX_ATTEMPTS` (FetchQueue.php:20, 149-160); durable ledger is one row per (account_id, peer_key) via `updateOrInsert` (EloquentCursorStore.php:49-58), overwritten not appended. No per-attempt rows anywhere, so no unbounded growth; only unbounded dimension is one row per discovered dialog, no purge/pruning (no TTL column, only `last_offset_at_unix` at EloquentCursorStore.php:56).

3. **Throttled peer can starve others — MEDIUM.** On FLOOD_WAIT the worker sleeps and retries the same offset, consuming request budget, and returns `dead` only after 5 consecutive failures (BackfillWorker.php:102-116, 121-123). At the command layer a `dead` peer `continue`s to the next peer (BackfillCommand.php:296) — no starvation there — but a throttled peer that exhausts the budget first returns `budget`, and in default (non-`--full`) mode that hits `break` (BackfillCommand.php:314), so every remaining peer waits for the next invocation. Starvation only under `--full`, and it clears at BackfillCommand.php:324 because `requeueBack` moves the deferred peer behind the others; DialogDiscovery is unaffected (flood retries the same dialogs page in place, BackfillCommand.php:404-418).

NUGGETS: fetch queue is memory-only but rebuildable from discovery + `tf_backfill_cursors`; ledger is per-peer bounded at 5; real starvation vector is the default-mode `break` at BackfillCommand.php:314 after a flood-consumed budget, not the loop itself.
