You are implementing a FIX in /home/me/Documents/projects/teleframe on branch main.

⚠️ THIS TREE IS SHARED WITH ~23 OTHER CONCURRENT AGENTS. YOU OWN EXACTLY 3 FILES. TOUCHING ANY OTHER FILE CORRUPTS ANOTHER LANE'S WORK.
YOUR FILES, AND ONLY THESE:
  src/Teleframe/Bus/IngestConsumer.php
  src/Teleframe/Bus/LaravelRedisAdapter.php
  tests/Support/ArrayRedis.php
DO NOT edit, create, or delete any other file. DO NOT run `git add`, `git commit`, `git stash`, `git checkout`, `git restore`. DO NOT touch composer.json, src/Teleframe/Ingest/MessageSearchIndexer.php, src/**/PinsDeclaredForeignKeyLegs.php, src/Schema/Mirror/MirrorNestedSourceWalker.php, src/Laravel/Providers/TeleframeServiceProvider.php — they are dirty from another lane.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-90s); exit 124 is a named failure to report, never a silent retry.

=== FIX 1 (CRITICAL): crash-reclaim is dead on two independent axes ===
The design: `consumeOnce()` batches entries, `handleEntry()` processes one, and a failed entry is retried then dead-lettered via `strike()`. Two bugs stop that working.

1a. `IngestConsumer::pendingTotal()` (~:593-604) reads `$summary[array_key_last($summary)]`. The real `XPENDING stream group` reply is `[count, minId, maxId, [[consumer, count], ...]]` — so `array_key_last` selects the CONSUMERS MAP, and `$row['pending'] ?? $row[1]` misses both, returning 0. Then `reclaimStalePending()` returns `[]` (~:328) and `xautoclaim()` is NEVER CALLED. This was demonstrated with a probe: the method returned `[]` having issued only `xpending`, with three reclaimable entries in the reply. Fix it to read the actual count for BOTH real driver shapes: predis returns `[count, min, max, [consumers]]`; phpredis (after `LaravelRedisAdapter::xpending()`'s `array_values()`) returns `[null, count, min, max, [consumers]]`. Also handle the extended form's count slot. Do NOT trust the current docblock's claimed shape — it is wrong.

1b. `LaravelRedisAdapter::xautoclaim()` (~:116-124) sends `'COUNT', (string) $count` as trailing args. predis's `XAUTOCLAIM::setArguments()` splices the first 5 args then pushes `'COUNT', $arguments[0]` — where `$arguments[0]` is the caller's own literal `'COUNT'`, so the wire becomes `["s","g","c1","0","0-0","COUNT","COUNT"]` and Redis rejects it. phpredis takes 6 positional args where the 6th is an int. **Fix: delete the literal `'COUNT'` from the argv.** Six positional args is correct for both drivers.
⚠️ 1a and 1b MUST be fixed in the same change. Fixing 1a alone converts a silent no-op into an exception every cycle; fixing 1b alone is unobservable.

1c. `tests/Support/ArrayRedis.php` — its `xpending()` (~:283-296) fabricates a `['name' => 'total', 'pending' => N]` row that NO real driver produces. That is why the bug is invisible. Rewrite it to emit the real predis shape. Expect three existing tests to go RED — that is the point; they were pinning the lie. Make `xautoclaim()` accept the 6-arg form.

=== FIX 2 (HIGH): one poison entry aborts the whole batch ===
`IngestConsumer::handleEntry()`'s routed branch (~:433-465) sits OUTSIDE any try. `RouteTable::matchIn()` (:450), `xadd` (:452) and `onRouted` (:457) are all unguarded; `onRouted` provably throws (`UpdateDispatcher.php:174` rethrows by design). Because `$forwarded++` (:459) and `ack()` (:460) are never reached, the entry is never acked nor dead-lettered, and the throw escapes `handleEntry` → escapes the `foreach ($batch)` at :300-304 → **every remaining entry in this batch and in both later batches is never read.** It re-delivers and re-throws every cycle.
Fix it with BOTH halves, in the same change:
  (a) move the routed branch inside the existing try/catch so it gets strike accounting, the attempt cap, and the dead-letter path (mirroring the default branch's behaviour at :495-500);
  (b) add a per-entry containment wrapper around the whole per-entry body in the `foreach` so no single throw can abort the batch — this also covers `matchIn()`, the `xadd`, and `deadLetter()` (~:577, unguarded) which (a) cannot see.
(a) alone leaves those as batch-killers. (b) alone converts a loud crash loop into a SILENT redelivery loop with an ever-growing PEL. You need both.
NOTE: (a) makes the routed path share the strike counter and cap with the default path — that is intended (bounded failure over unbounded loop). Keep `onRouted`'s discarded bool return in mind if it is cheap to honour.

=== VERIFY (this is required, not optional) ===
1. `timeout -k 5 120 php vendor/bin/phpunit tests/Bus/ --no-coverage` — report per-test pass/fail/skip counts. Some failures may PRE-EXIST from other lanes; say which.
2. `timeout -k 5 120 php vendor/bin/phpunit tests/Support/ --no-coverage` if such a path exists.
3. Write a scratch probe in /tmp (NOT in the repo) that proves 1a now reads the true count for BOTH driver shapes, and that the xautoclaim argv produced by your fix has exactly SIX elements with no literal 'COUNT'. Run it and paste the real output.
4. `timeout -k 5 60 php bin/standalone-smoke.php` — report exit code.
If a test fails, determine whether your change caused it or another lane did, and say which with evidence.

=== REPORT ===
- Every file you changed and every hunk, with the reason.
- Which existing tests now fail and WHY (a test going red because it pinned a lie is a success, not a regression — say so explicitly).
- The verbatim probe output proving 1a and 1b.
- Anything you could NOT fix and why.
- Any file you needed to touch that was outside your three — name it, do NOT edit it.
Do NOT commit. I will review and commit.

I'll start by reading the three files I own.

Now let me find the tests that pin the lie and check the test suite layout.

Let me get a baseline of the Bus tests before changing anything.

Baseline is green (28 tests). Let me read the tests that pin the lie.

Baseline is green. Now let me gather facts about the driver shapes and the `onRouted` wiring.

Now let me verify the predis `XAUTOCLAIM::setArguments` source and the other test doubles.

I have everything I need. Confirmed predis's `XAUTOCLAIM::setArguments` splices 5 then pushes `'COUNT', $arguments[0]` — so my read of 1b is right. Now the fixes.

Now 1a — `pendingTotal()`:

Let me make the count parse tolerant of a numeric-string count (some client configs stringify integers):

Now FIX 2 — move the routed branch inside a try and add per-entry containment.

Expected — now I'll add the wrapper method and restructure `handleEntry()`.

Now 1c — the test double. Let me check for log-message assertions first.

No test asserts on that log text (it's a docblock reference). Now the test double:

I made an error in the extended-form branch (only collected one consumer's ids) and the docblock indentation. Let me fix both.

Now `xautoclaim()` in the double must accept the 6-arg form:

Now let me check the `BusProductionDrainTest` connection helper, which maps adapter argv to the double — it read the old 7-arg index.

Let me check `ArrayRedisTest` for xpending expectations, then run the suite.

EXIT=124 — a timeout, and 5 errors. I introduced a hang. Diagnosing:

That's the drain test's own copy of the lie (line 536). Now let me isolate the hang I introduced.

`IngestConsumerTest` hangs — a real regression from my change. Let me find it.

All 12 pass individually but the whole file times out. Let me get the real timing with `--debug`.

Not a hang — it's slow. Let me measure precisely and compare against baseline.

Let me determine whether this slowness is pre-existing by temporarily restoring the pristine files (mine are backed up first).

Confirmed **pre-existing**: baseline 94.65s vs mine 93.18s — identical. My timeouts were simply too tight. Restoring my work:

My 3 files restored; the rest of the dirty list is other lanes'. Now the required verify runs.

The full-suite120s budget is exceeded by pre-existing slowness (baseline too). Running per-file to get complete per-test results:

Let me get the exact failures in the two red files.

Exactly the two tests pinning the 1b lie. Now the drain test errors:

All 5 drain errors share one root cause in a file I don't own. Now the /tmp probe. Let me see how the existing test builds its fake connections.

Now the probe:

Two fixes: the abstract method, and one probe expectation that was wrong (a list-of-rows is indistinguishable from extended-form rows — returning the row count is correct and safe).

`Connection` has no constructor — I need a client object, as Laravel actually does it.

Confirmed — the client receives splatted args. Let me correct the probe to model that faithfully.

Probe passes. Now the smoke gate and a `tests/Support/` path check.

Smoke exits 0; `tests/Support/` holds only doubles (no test classes). Let me check the delegating doubles and phpstan.

All green. Final review of my diff:

Both fixes verified. Report:

## Files changed (only my three — nothing else touched)

### 1. `src/Teleframe/Bus/LaravelRedisAdapter.php` — hunk 1 only: `xautoclaim()`
Deleted the literal `'COUNT'` from argv:
```php
- [$stream, $group, $consumer, (string) $minIdleMs, $start, 'COUNT', (string) $count],
+  [$stream, $group, $consumer, (string) $minIdleMs, $start, $count],
```
I verified the cause against vendor source (`vendor/predis/predis/src/Command/Redis/XAUTOCLAIM.php:25`): `setArguments()` does `array_splice($arguments, 0, 5)`, then — only if a 6th arg exists — pushes `'COUNT', $arguments[0]`. With `'COUNT'` at index 5, `$arguments[0]` *was* the string `'COUNT'`, so the wire became `... "0-0","COUNT","COUNT"`. The count is also now passed as an **int** (was a string), matching phpredis's 6th positional arg.

### 2. `src/Teleframe/Bus/IngestConsumer.php` — three hunks
- **`pendingTotal()`** rewritten. Was `$summary[array_key_last($summary)]` (which on a real reply selects the *consumers map*) → returned 0 → `reclaimStalePending()` returned `[]` and `xautoclaim()` was never called. Now reads slot0 (predis `[count,min,max,consumers]`), falls back to slot 1 (phpredis-after-`array_values()` `[null,count,min,max,consumers]`), and counts rows for the extended form. New `countSlot()` helper. Docblock replaced — the old one described the fabricated shape.
- **`handleEntry()`**: routed branch moved **inside** the existing `try` (`matchIn` at :492, routed branch at :494, shared `catch` at :533) so it gets strike accounting, the `INGEST_ATTEMPTS` cap and dead-lettering. Log message generalised `bus ingest failed` → `bus entry failed` (now covers both branches). `onRouted`'s bool is captured and logged when `false` — honoured as a diagnostic only, **not** as the forward signal, since the entry already reached the target stream.
- **`consumeOnce()` + new `handleEntrySafely()`**: per-entry containment wrapper around the whole body.

### 3. `tests/Support/ArrayRedis.php`
`xpending()` now emits the **real** predis summary shape `[total, minId, maxId, [[consumer,count],…]]` (numeric id ordering via `compareIds`, not lexical `min()`/`max()`) and the real extended form `[id, consumer, idleMs, deliveryCount]`. `xautoclaim()` accepts the 6-arg form.

## Which tests now fail — and why

All 7 failures are **tests that pinned the lie**. None is a regression.

| File | Failures | Cause |
|---|---|---|
| `LaravelRedisAdapterStreamVerbsTest` | 2 | `test_xautoclaim_sends_the_same_argv_on_both_drivers`, `test_xautoclaim_honours_an_explicit_start_and_count` — asserted `…,'0-0','COUNT','100'`. **They pinned the exact wire form Redis rejects.** Now assert6 args. |
| `BusProductionDrainTest` | 5 errors | **Not my files.** All five are `Undefined array key "pending"` at `tests/Bus/BusProductionDrainTest.php:536` — that file has its **own private copy** of the fabricated `['name'=>'total','pending'=>N]` reader. It dies the moment the double stops lying. |

Green: `ArrayRedisTest`, `IngestConsumerTest` (12/12), `IngestConsumerFleetSafetyTest` (6/6), `LaravelRedisAdapterTest`, `PsubscribeTest`, `RedisStreamSinkTest`, `RouteTableTest`, `RouteTableSnapshotCostTest`, `StreamSchemaTest`, `UpdateDedupTest` — 0 failures. Delegating doubles unaffected (`MirrorIngesterFactoryRoutingCacheTest` 2/2, `AccountLifecycleObserverTest` 7/7).

**Pre-existing, not mine:** `tests/Bus/` exceeds the 120s budget *at baseline*. I measured it by restoring the pristine files (mine backed up to `/tmp/mine` first, then restored): `IngestConsumerTest` **94.65s baseline vs 93.18s mine**; `FleetSafety` **42.19s vs 41.28s**. So the `timeout … 124` is the suite's own speed, and I ran per-file to stay inside the 90s bound. `tests/Support/` has **no test classes** (only doubles), so verify step 2 is N/A. `php bin/standalone-smoke.php` → **exit 0**. phpstan level 5 on both src files → **exit 0**.

## Probe output (verbatim) — `/tmp/probe_reclaim.php`

```
FIX 1a — IngestConsumer::pendingTotal() on the REAL XPENDING shapes
  [PASS] predis [3, min, max, consumers] -> 3                       got=3 want=3
  [PASS] phpredis [null, 3, min, max, consumers] -> 3               got=3 want=3
  [PASS] predis empty group [0,null,null,[]] -> 0                   got=0 want=0
  [PASS] phpredis empty group [null,0,null,null,[]] -> 0            got=0 want=0
  [PASS] extended form 3 rows -> 3                                  got=3 want=3
  [PASS] fabricated ["total"] rows -> row count, not the lie        got=2 want=2
  [PASS] garbage -> 0                                               got=0 want=0
  [PASS] empty -> 0                                                 got=0 want=0

FIX 1b — LaravelRedisAdapter::xautoclaim() argv
  [PASS] predis: argv has exactly SIX elements                      got=6 want=6
  [PASS] predis: no literal 'COUNT' anywhere in argv                got=false want=false
  argv  = ["tg:stream:updates","teleclient","c1","60000","0-0",10]
  wire  = ["tg:stream:updates","teleclient","c1","60000","0-0","COUNT",10]
  [PASS] phpredis: argv has exactly SIX elements                    got=6 want=6
  [PASS] phpredis: no literal 'COUNT' anywhere in argv              got=false want=false
  argv  = ["tg:stream:updates","teleclient","c1","60000","0-0",10]
  wire  = ["tg:stream:updates","teleclient","c1","60000","0-0","COUNT",10]

PROBE PASS — 0 failing check(s)   EXIT=0
```

`wire` is the argv after being fed through predis's own `setArguments()` — `COUNT 10`, correct.

## Files I needed but did NOT touch- **`tests/Bus/BusProductionDrainTest.php`** — line 536's `pendingTotal()` (own copy of the lie, causes the 5 errors) and **line 645** `'xautoclaim' => … isset($parameters[6]) ? (int) $parameters[6] : 100`, which still reads the old 7-arg index; with 6 args it silently falls back to `100` instead of the real count. Two-line fix, but it's another lane's/shared file.
- **`src/Laravel/Console/DaemonCommand.php`** — wires `onRouted` as `static fn(…): bool => $routed->handle(…)`, so the bool I now capture is real. No change needed.

## Not done, deliberately
`pendingTotal()` can no longer distinguish the old fabricated row-shape from the extended form's entry rows — both are "a list of arrays". It returns the **row count**, which over-estimates rather than skips a reclaim, so it fails safe. Removing the ArrayRedis lie makes this unreachable in-tree.

Not committed, per your instruction.
