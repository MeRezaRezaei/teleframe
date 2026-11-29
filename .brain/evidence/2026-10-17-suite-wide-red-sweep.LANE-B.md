# Suite-wide red sweep — every `tests/<area>` run once

**Date:** 2026-10-17
**Lane:** SWEEP — read-only diagnosis. No source or test file was modified.
**Repo:** `/home/codeh/Documents/projects/teleframe`

## Why this lane exists

`tests/Config` was found RED (2 failures) by a lane that had covered no local gate.
An unrun area invalidates every "green" number quoted so far, because each number
only covers the areas that lane happened to run. This sweep runs **every** area once
so the green set is a measured set, not an inherited assumption.

## Method (verbatim, per lane brief)

- Enumerate `ls -d tests/*/` → 37 areas.
- Each area run exactly once:
  `timeout -k 5 150 vendor/bin/phpunit tests/<area> --colors=never`
- 150 s is a **named cutoff**, not a pass. Exit 124 is reported as **TIMEOUT**.
- Named failing tests (`file::method`) + first failure message captured for every
  RED or TIMEOUT area. No "1 failure" summaries.
- Explicitly SKIPPED-BY-ENV, never reported as red: `tests/Pg`, `tests/MySql`,
  `tests/Live`, `tests/Credentials` (gate on `TELEFRAME_PG` / `TELEFRAME_MYSQL` /
  live services).
- Never the full suite. Never `composer verify`.

⚠️ **Wall times in this report are NOT comparable to idle measurements.** Other lanes
were running concurrently against the same working tree during this sweep (load
average was already ~2.4 on 16 cores at start). Wall time here is evidence of *not
hitting the 150 s cutoff*, not of expected cost.

---

## Status: IN PROGRESS — this file is written incrementally

### Batch 1 — the six "added late" areas (App/Auth/Config/DataCore/Notify/Support/Concerns)

| area | exit | wall | tests | result |
| --- | --- | --- | --- | --- |
| `Config` | 1 | 1.6 s | 76 tests, 1649 assertions, **2 failures** | **RED** |
| `Concerns` | 0 | 2.7 s | OK (7 tests, 55 assertions) | GREEN |
| `Notify` | 0 | 0.5 s | OK (271 tests, 1036 assertions) | GREEN |
| `App` | 0 | 0.6 s | OK (171 tests, 1510 assertions) | GREEN |
| `Auth` | 0 | 0.2 s | OK (17 tests, 58 assertions) | GREEN |
| `DataCore` | 0 | 0.2 s | OK (40 tests, 241 assertions) | GREEN |

**`Config` RED — the known one, confirmed with named methods:**

```
1) MeRezaRezaei\Teleframe\Tests\Config\DeclaredKeyCoverageTest::test_no_classified_key_has_vanished_from_the_config_files
key(s) still classified but no longer declared in any config file:
  teleframe.backup.sets.default.premium
  teleframe.backup.sets.default.peer_id
  teleframe.backup.sets.default.peer_type

Remove them from ConfigKeyRegistry in the same change that removes the key.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'teleframe.backup.sets.default.premium',
+    1 => 'teleframe.backup.sets.default.peer_id',
+    2 => 'teleframe.backup.sets.default.peer_type',
]
tests/Config/DeclaredKeyCoverageTest.php:59

2) MeRezaRezaei\Teleframe\Tests\Config\DeclaredKeyCoverageTest::test_the_registry_still_covers_the_whole_declared_surface
Failed asserting that actual size 173 matches expected size 176.
tests/Config/DeclaredKeyCoverageTest.php:185
```

Both failures are the **same single root cause**: three `teleframe.backup.sets.default.*`
keys were removed from the published config files but left behind in
`ConfigKeyRegistry`. Failure 1 says "registry has 3 keys that no config file declares";
failure 2 says the registry is 3 short of the declared surface. One edit (drop those 3
entries from `ConfigKeyRegistry`) clears both. **This is a test-adjacent bookkeeping
defect, not a product defect** — the product config is the thing that changed and the
registry just wasn't kept in step.

### Batch 2 — consumer + facade areas

| area | exit | wall | tests | result |
| --- | --- | --- | --- | --- |
| `Support` | 0 | 0.2 s | **No tests executed!** | **EMPTY — see finding F1** |
| `Standalone` | 0 | 5.2 s | OK (72 tests, 441 assertions) | GREEN |
| `Store` | 0 | 18.3 s | Tests: 584, Assertions: 2837, **Skipped: 5** | GREEN (5 skips) |
| `Vault` | 0 | 0.3 s | OK (9 tests, 43 assertions) | GREEN |
| `Mirror` | 0 | 17.0 s | OK (99 tests, 18874 assertions) | GREEN |
| `Stage` | 0 | 0.3 s | OK (53 tests, 165 assertions) | GREEN |
| `Message` | 0 | 0.3 s | OK (55 tests, 127 assertions) | GREEN |
| `Bot` | 0 | 0.9 s | OK (8 tests, 15 assertions) | GREEN |
| `BotMap` | 0 | 4.9 s | OK (37 tests, 92 assertions) | GREEN |
| `MiniApp` | 0 | 0.3 s | OK (24 tests, 83 assertions) | GREEN |

**Finding F1 — `tests/Support` is NOT a test area; it executes zero tests and reports exit 0.**
`tests/Support/` holds only test doubles (`ArrayRedis.php`, `FakeVaultApi.php`,
`FakeStoreApi.php`, `FakeProcessSpawner.php`, `ArrayCache.php`, `RecordingConnection.php`,
`ScriptedFetch.php`, `SleepRecorder.php`, `ArrayContainer.php`, `ArrayLogger.php`,
`FakeUserScope.php`) — no `*Test.php` files at all. It is nevertheless registered as a
`<testsuite name="Support">` in `phpunit.xml.dist:130-132`, so `composer verify` spends a
PHPUnit process on a no-op testsuite that prints `No tests executed!` and exits **0**.
**A gate that exits 0 on zero tests is not a gate.** Not red — but it is one of the
37 rows that must never be counted as "an area that passed tests".

### Batch 3 — engine + framework-heavy areas (the slow ones)

| area | exit | wall | tests | result |
| --- | --- | --- | --- | --- |
| `Ingest` | 0 | **148.1 s** | Tests: 562, Assertions: 2548, Skipped: 1 | GREEN — **1.9 s under cutoff** |
| `Schema` | **124** | **150.0 s** | **CUT OFF at ~99 / 543 (18 %)** | **TIMEOUT** |
| `Core` | 0 | 57.1 s | OK (441 tests, 8412 assertions) | GREEN |
| `Laravel` | 0 | 96.5 s | Tests: 483, Assertions: 1932, Skipped: 1 | GREEN |
| `Bus` | 0 | 26.6 s | Tests: 150, Assertions: 486, **Skipped: 12** | GREEN (12 skips) |
| `Console` | 0 | 65.3 s | OK (103 tests, 553 assertions) | GREEN |

**`Schema` TIMEOUT — exit 124 at the named 150 s cutoff.** PHPUnit emitted **no failure
output at all**; the run was still progressing normally (`.` progress dots, 543 tests
discovered, reached roughly 99/543 = 18 % before SIGTERM). So the honest verdict is
**UNKNOWN, not red and not green**: the sweep cannot say whether `tests/Schema` contains
a failure, because it never got to run 82 % of its own tests. Last real output before
the kill was the FK-reachability audit printing clean:

```
REACHABLE 167 of 460 foreign-key constraints (764 legs).
DELIBERATELY OPEN: 293 key(s) across 14 parent(s) — D-028 credential vault plus parents with no TL provenance.
Unexpected unreachable: 0.
```

Two independent reasons this is an **environment / harness problem, not a red area**:
1. `tests/Schema` is on the repo's own documented slow list (`AGENTS.md`: "`tests/Ingest`,
   `tests/MySql`, `tests/Pg` and `tests/Schema` are NOT fast"), and `Ingest` — a smaller
   area — already consumed 148 s on this concurrent machine.
2. The cutoff, not the code, produced the exit 124.

⚠️ **`Ingest` passing at 148.1 s is a knife-edge result.** It cleared the 150 s cutoff by
**1.9 seconds** while other lanes were loading the same box. Treat "Ingest is green" as
true-but-unstable, not as a comfortable green: on a busier machine, or with any other
lane running, `Ingest` would have been reported TIMEOUT by this same method.

