READ-ONLY extraction probe in the PHP repo /home/me/Documents/projects/teleframe. You are at CHILD LEVEL L2. You do EXACTLY the narrow thing asked and nothing more. You MUST NOT re-plan, MUST NOT widen scope, MUST NOT edit/create ANY file in the repo (scratch only under /tmp), MUST NOT commit/push, MUST NOT run `composer verify` or the full phpunit suite. EVERY command carries a real timeout: `timeout -k 5 <secs> <cmd>` (grep 30, php snippet 60, one phpunit file 180). Exit 124 is a reportable failure, not a retry.

QUESTION (one, narrow): the goal ledger docs/verbatim-goals.md Cycle 32 (around line 2520) claims: "the ingest hot path pays a Redis round trip per field, per update" — the routing-table lookup (`RouteTable`, redis key `tg:bus:routes`) is fetched per-field inside the ingest path. This claim is UNVERIFIED by me. MEASURE whether it is still true TODAY.

Method:
1. Read the Cycle 32 section of docs/verbatim-goals.md (search `grep -n "Cycle 32" docs/verbatim-goals.md`) to get the exact claim and its cited file:line, which are likely stale.
2. Find the real routing lookup: grep for RouteTable, tg:bus:routes, hgetall/hget across src/Teleframe/Bus/ and src/Teleframe/Ingest/.
3. Count how many redis round trips a SINGLE update does on the hot path, quoting file:line for each call site. If there is a per-field loop calling the route table, show the loop.
4. If a cache layer exists (array memo, in-process static, per-batch cache), verify by reading it and say so with file:line.
5. If cheap, execute one bounded targeted phpunit file that covers the routing lookup (find it under tests/, e.g. tests/ with RouteTable or Ingest in the name) with `timeout -k 5 180 vendor/bin/phpunit <file>` and report the exit code. Do not run more than one file.

Report back, concisely and concretely: (a) VERDICT: still true / already fixed / partially true, (b) exact file:line evidence, (c) the exact commands you ran with exit codes, (d) if still true, the minimal fix in one sentence, (e) if already fixed, the commit-shape of the fix and the exact file:line where the caching now happens. No padding. Do not touch docs/ (another agent is editing them).

I'll start by reading the Cycle 32 claim.

## (a) VERDICT: **ALREADY FIXED** — the Cycle 32 claim is stale as of today

Cycle 32 (docs/verbatim-goals.md:2432) described a per-entry `HGETALL` of `tg:bus:routes` inside the nested batch loop. That was true at extraction time (2026-09-29) and was fixed later the same day in commit **`e18d9128` — "the ingest hot path paid a Redis round trip per update, not per batch"** (2026-09-29 18:18). Cycle 32's own cited line `IngestConsumer.php:426` is dead; the call site moved to `:449`.

**Wording note for whoever edits the ledger:** the Cycle 32 *title* says "per **field**, per update". The measured defect was per **entry** (per update), not per field. The prose body of Cycle 32 gets this right ("one full `HGETALL` per consumed update"). Only the heading is wrong.

## (b) Evidence — file:line

| What | Where |
|---|---|
| The single `HGETALL`, read once per pass, **lazy** (`??=` so an idle pass costs 0) | `src/Teleframe/Bus/IngestConsumer.php:298` |
| Snapshot threaded into the per-entry body as a 4th parameter | `src/Teleframe/Bus/IngestConsumer.php:301` → `handleEntry(..., array $routes)` at `:424` |
| Per-entry match, **no Redis call** | `src/Teleframe/Bus/IngestConsumer.php:449` — `RouteTable::matchIn($routes, $entry['update'])` |
| Pure matcher, reads nothing | `src/Teleframe/Bus/RouteTable.php:76` — `matchIn(array $routes, array $update)` |
| Only remaining `hgetall` on the routes key | `src/Teleframe/Bus/RouteTable.php:31` — `all()`, reached from the hot path **only** at `IngestConsumer.php:298` |
| The one grep-able call site in `Bus/`+`Ingest/` | `grep -rn "matchIn\|RouteTable\|hgetall\|ROUTES_KEY" src/Teleframe/Bus/ src/Teleframe/Ingest/` → `IngestConsumer.php:298` and `:449` only. The other `hgetall` is `Ingest/PtsWatermark.php:31` (per-account PTS watermark, a different key, not the routing table). |

**Redis round trips for a single update on the ingest hot path, today:** **0 routing lookups per update** — one `HGETALL tg:bus:routes` per `consumeOnce()` pass regardless of N, amortized to ~0 at high N. The only remaining per-entry Redis calls are the actual work (`xack` per entry, `xadd` to the target stream when routed).

**(4) Cache layer:** per-pass array snapshot in a local `$routes`, deliberately NOT cached across passes — so a `RouteTable::set()` retarget lands on the very next pass with no reload-channel publish and no restart. Asserted by `tests/Bus/RouteTableSnapshotCostTest.php:73` (`test_second_pass_reads_the_table_again`, expects `hgetallCalls === 2` after two passes).

**(Cycle 32's second half — "the `set()` publisher hole" — also resolved.** Cycle 32 said `RELOAD_CHANNEL` was a promised-but-absent publisher. Resolution: it doesn't need one (`DaemonCommand::noteReloadPayload()` acts only on kind `accounts`, so a route publish would be discarded by the filter), because the snapshot now lives exactly one pass. The misleading docblock was *corrected*, not given a publisher — `RouteTable.php:35-38` now states plainly that `set()` publishes nothing, pinned by `RouteTableSnapshotCostTest.php:120` (`test_set_does_not_publish_on_the_reload_channel`, asserts the channel stays silent).

## (c) Commands run (exit codes)

```
timeout -k 5 30  grep -n "Cycle 32" docs/verbatim-goals.md                                        → 0
timeout -k 5 30  grep -rn "RouteTable\|tg:bus:routes" src/                                        → 0
timeout -k 5 30  sed -n '2432,2560p;3100,3140p' docs/verbatim-goals.md                             → 0
timeout -k 5 30  sed -n '270,310p;430,460p' src/Teleframe/Bus/IngestConsumer.php                  → 0
timeout -k 5 30  cat src/Teleframe/Bus/RouteTable.php                                              → 0
timeout -k 5 30  grep -rn "matchIn\|RouteTable\|hgetall\|ROUTES_KEY" src/Teleframe/{Bus,Ingest}/   → 0
timeout -k 5 180 vendor/bin/phpunit tests/Bus/RouteTableSnapshotCostTest.php                       → 0  (OK, 4 tests, 9 assertions, 4.968s)
timeout -k 5 30  git log --oneline -8 -- src/Teleframe/Bus/{RouteTable,IngestConsumer}.php         → 0
timeout -k 5 30  git show --stat e18d9128  /  git show e18d9128 -- src/                            → 0
timeout -k 5 30  cat tests/Bus/RouteTableSnapshotCostTest.php                                      → 0
```

No exit 124. No files written. `docs/` untouched. Nothing committed or pushed.

## (e) Commit shape of the fix

`e18d9128` — 4 files, +184/−7:

| File | Shape |
|---|---|
| `src/Teleframe/Bus/IngestConsumer.php` | +22/-… — hoisted the read out of the inner loop; added `if ($batch === []) { continue; }` before it (so an empty reclaimed batch doesn't force the read) and `$routes ??=`; `handleEntry()` gained a `array $routes` parameter; `:426` `new RouteTable(...)->match(...)` became `RouteTable::matchIn($routes, ...)` |
| `src/Teleframe/Bus/RouteTable.php` | +29 — `match()` reduced to `return self::matchIn($this->all(), $update)`; new `public static function matchIn(array $routes, array $update): ?string` holds the matching loop, moved out of the instance method; `set()` docblock corrected to say it publishes nothing |
| `tests/Bus/RouteTableSnapshotCostTest.php` | new, 135 lines — a call-**counter** test (`ArrayRedis::$hgetallCalls`), because "does it still route correctly" cannot distinguish N HGETALLs from 1 (byte-identical output). 4 tests: 1-per-pass, re-read-per-pass, idle-pass-zero, channel-stays-quiet |
| `tests/Support/ArrayRedis.php` | +5 — the `hgetallCalls` counter |

**The exact file:line where the caching now happens: `src/Teleframe/Bus/IngestConsumer.php:298`.**

**For the ledger editor:** Cycle 32 should be marked DONE with a pointer to `e18d9128`. The two follow-on lines that also need updating are `docs/verbatim-goals.md:3120` (Cycle 35's "not re-extracted" list, which still calls Cycle 32 unstarted) and the Cycle 35 paragraph above it. Also flag the heading word "field" → "entry" if the heading is kept.
