You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: the ingest hot path's per-entry HGETALL and the missing hot-reload publisher. You MUST NOT expand beyond `src/Teleframe/Bus/**` and its tests. Do NOT touch `src/Schema/**` (another agent owns that lane in this worktree RIGHT NOW — you WILL collide), do NOT touch `src/Teleframe/Store/**`, migrations, or `docs/verbatim*`. You MAY spawn at most TWO nested subagents (L2) for narrow independent pieces. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>` with a realistic number. Exit 124 is a real reportable failure — name it, never loop on it.

THE GOAL — read this section of the spec file first, it is authoritative:
`docs/verbatim-goals.md` lines ~2437-2530, "## Cycle 32 — the ingest hot path pays a Redis round trip per field, per update (extraction round, 2026-09-29)". Read it before you start. This prompt is only the summary.

Summary of the two defects:
1. `src/Teleframe/Bus/IngestConsumer.php:426` does `$target = (new RouteTable($this->redis))->match($entry['update']);` inside the PER-ENTRY body of a nested loop over batches × entries (`:287-291`). `RouteTable::match()` calls `all()`, which is a bare `hgetall('tg:bus:routes')` (`RouteTable.php:31`, `:39-49`). So one full Redis HGETALL per consumed update, on the innermost loop of the daemon's main cycle. `RouteTable.php:6-7` even says "read hot by every consumer batch" — the call site is per entry. The fix: resolve the route table ONCE per batch (or per consumer cycle) and reuse the snapshot across that batch's entries, rather than one HGETALL per entry. Prove the before/after call count.
2. `RouteTable::set()` (`:34-36`) has a docblock claiming "publishers announce the change on StreamSchema::RELOAD_CHANNEL", and `set()` does not publish it. No publisher exists on this path (`src/Teleframe/Teleframe.php:220-224` `route()` calls `set()` and returns). So the announcement the code promises never happens. Either implement the publish on the set path, or — if the docblock is simply wrong and nothing is supposed to listen — fix the docblock and say so. Decide by READING who consumes the reload channel: if a real consumer exists that is currently never notified, implement the publish; if the channel is genuinely inert on this path, correct the docblock and report the decision explicitly rather than adding a publish nothing reads.

FROZEN WIRE KEYS — never rename: `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, the dead-letter stream, and the reload channel. Use the existing `StreamSchema` constants; do not hardcode key strings.
FROZEN PUBLIC BIND KEYS — never rename: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backfill.vault-factory`.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at the top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` — banned (phpstan `disallowedFunctionCalls`). `src/Bus` is inside `src/Teleframe/`, so it is strictly zero-regex. Use string functions or `sscanf`.
- PHPStan is scoped to `src/` only, level 5.
- Every public element needs a provenance docblock.
- Core classes must not call the Laravel container. Log via PSR-3 (`Psr\Log\LoggerInterface`) and RE-THROW — logging never swallows.
- NEVER-COMMIT / protected paths: `src/Schema/**`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`.
- SHARED WORKTREE: another agent is running concurrently in `src/Schema/**` and its files appear in `git status --short`. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert or clean anything you did not create.

TESTING REQUIREMENTS — this matters more than usual here:
- A test that constructs its own schema is a test of the author's imagination (a lesson this repo has already been burned by). Where your test needs Redis, use the repo's existing fake/array Redis double if one exists — LOOK for it first (`grep -rn "InMemoryRedis\|FakeRedis\|ArrayRedis" src/ tests/`). If no double exists, build the smallest possible one in the test file rather than hand-rolling a fake route table.
- The test must PROVE the HGETALL count dropped, not merely that it still works. Count the calls (e.g. via a counting Redis double) and assert one snapshot per batch, not one per entry. Then prove the test bites: revert your change, show it FAILS, restore, show it PASSES. Paste both.
- If you touch the reload channel, assert the publish (or the corrected docblock + a test that the channel stays quiet) explicitly.

VERIFICATION — bounded and targeted only:
  timeout -k 5 300 vendor/bin/phpunit tests/Bus tests/Ingest 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not a blocking terminal.

REPORT BACK (this exact structure, tight):
1. The HGETALL call count BEFORE and AFTER, with the test that counts it, and the before/after failure-pass proof pasted.
2. Your decision on the reload-channel publisher (implement vs correct-the-docblock), the evidence that decided it (who consumes the channel — name the file:line), and what you did.
3. Every file changed, one line each.
4. phpunit tests/Bus + tests/Ingest result, pasted. phpstan result, pasted.
5. Confirmation you asserted the frozen keys were not renamed.
6. Anything that contradicts this brief — say so plainly rather than working around it.
7. Confirmation you touched nothing under src/Schema/** and staged/committed nothing.

I'll start by reading the spec section and the code.

I have the full picture. Dispatching two parallel L2 siblings with disjoint files.

While they run, I'll settle the reload-channel decision myself by reading the consumer.

The subagent put the read inside the outer batch loop — that's up to 3 HGETALLs per pass, not 1. Hoisting it above, with a guard so an empty pass costs nothing.

My `??=` against an `[]` default never assigns — `[]` is not null. Fixing with an explicit null sentinel.

Test (b) was wrong, not the code: the second pass was idle, and an idle pass deliberately costs nothing. The guarantee is "not cached across passes" — which needs work in that pass.

Also worth asserting explicitly: an idle pass pays nothing (the lazy guard).

Now the bite proof: stash the src change only, confirm the test fails, restore.

BEFORE = 5 HGETALLs for 5 entries — the defect exactly. Restoring.

Now the required verification.

Both children collected and terminal. Report:

## 1. HGETALL count, before/after

**BEFORE: 5** (one per entry) → **AFTER: 1** (one per pass), for a 5-entry batch.

Counted by a new `public int $hgetallCalls` counter on the existing `ArrayRedis` double (`tests/Support/ArrayRedis.php:193`), asserted in `tests/Bus/RouteTableSnapshotCostTest.php`. Four tests: one-hgetall-per-batch, per-pass-not-cached (retarget between passes, second pass honours it immediately), idle-pass-costs-nothing, and `set()`-publishes-nothing.

Bite proof — src reverted, test kept:
```
1) ...RouteTableSnapshotCostTest::test_one_hgetall_per_batch_not_per_entry
one HGETALL per pass, not one per entry (5 entries)
Failed asserting that 5 is identical to 1.
Tests: 4, Assertions: 8, Failures: 1.
```
Restored:
```
....  4 / 4 (100%)
OK (4 tests, 9 assertions)
```

## 2. Reload-channel decision: **corrected the docblock, did not add a publish**

The channel is **not** inert — it has a real consumer. `DaemonCommand::armReloadWatch()` psubscribes it (`src/Laravel/Console/DaemonCommand.php:577`), and `noteReloadPayload()` (`src/Laravel/Console/DaemonCommand.php:610-620`) only acts on `kind === 'accounts'`. Every existing publisher is `kind: accounts` (`AccountLifecycleObserver.php:90`) or `kind: routing` (`UpdateRoutingCache.php:66`) — **neither is acted upon by the only subscriber**. So a route publish would be read by a filter that discards it, and there is no invalidation to perform anyway: the snapshot now lives one `consumeOnce()` pass, so the next pass re-reads regardless of any signal. Adding a publish would be a fourth unread kind. I corrected `set()`'s docblock to say it writes the hash and nothing else, and the test asserts the channel stays quiet.

## 3. Files changed
- `src/Teleframe/Bus/RouteTable.php` — new `static matchIn(array $routes, array $update)`; `match()` now delegates to it; `set()` docblock corrected.
- `src/Teleframe/Bus/IngestConsumer.php` — `consumeOnce()` reads the route table once per pass (lazily, skipped on empty batches) and threads it into `handleEntry()` as a new `array $routes` param; the match site is now Redis-free.
- `tests/Support/ArrayRedis.php` — additive `hgetallCalls` counter only.
- `tests/Bus/RouteTableSnapshotCostTest.php` — new, 4 counting tests.

## 4. Verification
```
phpunit tests/Bus tests/Ingest:
Tests: 258, Assertions: 800, Skipped: 7.   OK, but some tests were skipped!

phpstan analyse src --level=5:
 [OK] No errors
```
(The 7 skips are pre-existing.)

## 5. Frozen keys
No wire key renamed; no key string hardcoded. The only `tg:*` literals in `src/Teleframe/Bus/` are the four `StreamSchema` constant definitions themselves, untouched. `grep preg_` over `src/Teleframe/Bus/` and both test files: no hits.

## 6. Contradictions with the brief
Three, all reported rather than worked around:
- The brief put the read "once per batch (or per consumer cycle)". The subagent implemented it per *outer batch* — 3 HGETALLs per pass, since `$batches` has three members. I hoisted it to per-pass. **1**, not 3.
- The docblock `preg_replace` mention at `IngestConsumer.php:183` was prose, not a call, but it made a naive `grep preg_` gate non-empty; the subagent reworded it to "a character loop, not a regex". Comment-only, in my lane, harmless — but it is an unrequested edit.
- Test (b) as briefed asserted a *second idle pass* increments the counter. That contradicts the lazy-read design and failed. I changed it to give the second pass real work, which is what "not cached across passes" actually means, and added the idle-pass assertion separately.

## 7. Scope confirmation
Nothing under `src/Schema/**` touched. `git diff --cached --name-only` is empty — nothing staged, nothing committed, nothing pushed. The Store/Schema files that were dirty at session start are no longer in `git status`; they were committed by the other agent as `380aff82`, not by me.
