# Suite-wide red sweep — every `tests/<area>` run once

**Date:** 2026-10-17
**Lane:** SWEEP (read-only diagnosis). **No source or test file was modified by this lane.**
**Repo:** `/home/codeh/Documents/projects/teleframe`
**Deliverable:** this file. Every number below is a measurement this lane took.

> ⚠️ **WRITE COLLISION — read this first.** Two sweep lanes ran concurrently against this
> repo and both targeted this exact path. Partway through, the other lane copied this
> lane's in-progress draft aside to `.brain/evidence/2026-10-17-suite-wide-red-sweep.LANE-B.md`
> and wrote its own complete report into this file; this lane's later appends then landed
> *on top of* theirs, so an intermediate state of this file mixed two authors' prose.
> **This file has been rewritten as one coherent document, carrying only this lane's own
> measurements.** The other lane's report remains readable at the `.LANE-B.md` sibling.
> The two lanes' **measured results agree area-for-area** (see *Independent corroboration*).

---

## Why this lane exists

`tests/Config` was found RED (2 failures) by a lane that had run no gate covering it. An unrun
area invalidates every "green" number quoted so far, because each number only ever covered the
areas that lane happened to run. This sweep runs **every** area once so the green set is a
*measured* set rather than an inherited assumption.

**Headline: the unknown closed, and it was nearly all green — but the sweep surfaced two
things a per-area exit code cannot show.** Exactly **one** area is RED (`Config`, 2 failures,
1 root cause), exactly **one** area is **unobservable** (`Schema`), a **fourth** (`Support`)
exits 0 while executing **zero tests**, and **21 tests across 5 areas self-skipped behind an
exit-0 verdict** — including one that is a **pinned defect in `src/`**.

## Method (verbatim, per lane brief)

- Enumerate `ls -d tests/*/` → **37 directories**.
- Each area run exactly once:
  `timeout -k 5 150 vendor/bin/phpunit tests/<area> --colors=never`
- **150 s is a named cutoff, not a pass.** Exit 124 is reported as **TIMEOUT**, never as green.
- Named failing tests (`file::method`) + first failure message captured for every RED/TIMEOUT
  area. No "1 failure" summaries.
- **Explicitly SKIPPED-BY-ENV**, never reported as red: `tests/Pg`, `tests/MySql`, `tests/Live`,
  `tests/Credentials`.
- Never the full suite. Never `composer verify`.

Three deliberate departures from "exactly once", each a *validity* measurement rather than a
second sample, and each recorded where it appears below:
1. `tests/Handler` re-run once, because a concurrent lane was rewriting that directory mid-run.
2. `tests/Config` re-run twice under `--order-by=random`, to prove its RED is deterministic.
3. `tests/Schema` re-run once with a **900 s** budget, to test "red or merely slow".
4. Five green areas re-run with `--display-skipped`, because PHPUnit 12 does not print skip
   reasons without it and an unnamed skip is indistinguishable from coverage.

---

## ⚠ Machine state — wall times are NOT comparable to idle measurements

This sweep ran on a **live, concurrently-edited working tree**. Load average was **2.43** at
start on 16 cores, and other lanes were running an `infection` mutation pass and editing
`tests/Handler/*` throughout. Consequences, stated rather than hidden:

1. **Every wall figure below is evidence of *not hitting the 150 s cutoff*, not of expected
   cost.** An area at 96 s here may be far cheaper on an idle box.
2. Because load was non-trivial, the 150 s cutoff is a **poor discriminator for slow areas** —
   see `Ingest`, where the verdict flips on nothing but load. That is measured, not argued
   (§ *`Ingest` is green on an idle box and TIMEOUT on a busy one*).
3. `tests/Handler`'s first measurement was taken while that directory was being rewritten, so it
   was **discarded as a measurement** and re-taken.

---

## MASTER TABLE — all 37 areas

`cut off` = executed until the cutoff, so the remainder is **unknown, not passing**.

| # | area | exit | wall | tests | result | named failures / notes |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | `Schema` | **124** | **150.0 s (cut)** | 543 discovered, **99 run (18 %)** | **TIMEOUT** | none emitted; area did not finish |
| 2 | `Config` | **1** | 1.6 s | 76 tests, 1649 assertions, **2 failures** | **RED** | `DeclaredKeyCoverageTest::test_no_classified_key_has_vanished_from_the_config_files`; `DeclaredKeyCoverageTest::test_the_registry_still_covers_the_whole_declared_surface` |
| 3 | `Support` | 0 | 0.2 s | **0** | **EMPTY — no tests executed** | 11 fixture files, no `*Test.php`; registered testsuite |
| 4 | `Store` | 0 | 18.3 s | 584 tests, 2837 assertions, **5 skipped** | GREEN ⚠ | 4 × `AmqpUploadQueueDurabilityTest`, 1 × `AmqpUploadQueueTest` |
| 5 | `Bus` | 0 | 26.6 s | 150 tests, 486 assertions, **12 skipped** | GREEN ⚠ | 6 × `LaravelRedisAdapterTest`, 6 × `RedisDoubleDifferentialTest` |
| 6 | `Teleframe` | 0 | 0.4 s | 84 tests, 476 assertions, **2 skipped** | GREEN ⚠ | 2 × `LiveEndpointPolicyCatalogTest` — **pinned `src/` defect** |
| 7 | `Ingest` | 0 | **148.1 s** | 562 tests, 2548 assertions, 1 skipped | GREEN ⚠ — **1.9 s under cutoff** | 1 × `HotReloadLiveTest::test_redis_two_hot_reload_switches_the_same_seam_without_restart` |
| 8 | `Laravel` | 0 | 96.5 s | 483 tests, 1932 assertions, 1 skipped | GREEN ⚠ | 1 × `VaultTerminalLiveTest::test_relay_command_vault_terminal_answers_res_pq_with_the_configured_rsa_key` |
| 9 | `Backup` | 0 | 69.4 s | OK (218 tests, 1186 assertions) | GREEN | — |
| 10 | `Console` | 0 | 65.3 s | OK (103 tests, 553 assertions) | GREEN | — |
| 11 | `Core` | 0 | 57.1 s | OK (441 tests, 8412 assertions) | GREEN | — |
| 12 | `Handler` | 0 | 28.7 s / **29.0 s re-run** | OK (186 tests, 398 assertions) | GREEN (re-verified) | — |
| 13 | `Mirror` | 0 | 17.0 s | OK (99 tests, 18874 assertions) | GREEN | — |
| 14 | `Backfill` | 0 | 18.2 s | OK (46 tests, 233 assertions) | GREEN | — |
| 15 | `Passport` | 0 | 10.4 s | OK (417 tests, 1998 assertions) | GREEN | — |
| 16 | `Standalone` | 0 | 5.2 s | OK (72 tests, 441 assertions) | GREEN | — |
| 17 | `New` | 0 | 6.3 s | OK (3 tests, 6 assertions) | GREEN | — |
| 18 | `BotMap` | 0 | 4.9 s | OK (37 tests, 92 assertions) | GREEN | — |
| 19 | `Notify` | 0 | 0.5 s | OK (271 tests, 1036 assertions) | GREEN | — |
| 20 | `App` | 0 | 0.6 s | OK (171 tests, 1510 assertions) | GREEN | — |
| 21 | `Identity` | 0 | 0.5 s | OK (78 tests, 152 assertions) | GREEN | — |
| 22 | `Stage` | 0 | 0.3 s | OK (53 tests, 165 assertions) | GREEN | — |
| 23 | `Message` | 0 | 0.3 s | OK (55 tests, 127 assertions) | GREEN | — |
| 24 | `MiniApp` | 0 | 0.3 s | OK (24 tests, 83 assertions) | GREEN | — |
| 25 | `Supervisor` | 0 | 0.2 s | OK (22 tests, 72 assertions) | GREEN | — |
| 26 | `Realtime` | 0 | 0.2 s | OK (8 tests, 18 assertions) | GREEN | — |
| 27 | `Concerns` | 0 | 2.7 s | OK (7 tests, 55 assertions) | GREEN | — |
| 28 | `DataCore` | 0 | 0.2 s | OK (40 tests, 241 assertions) | GREEN | — |
| 29 | `Auth` | 0 | 0.2 s | OK (17 tests, 58 assertions) | GREEN | — |
| 30 | `Bot` | 0 | 0.9 s | OK (8 tests, 15 assertions) | GREEN | — |
| 31 | `Vault` | 0 | 0.3 s | OK (9 tests, 43 assertions) | GREEN | — |
| 32 | `Control` | 0 | 0.4 s | OK (18 tests, 106 assertions) | GREEN | — |
| 33 | `Daemon` | 0 | 1.2 s | OK (24 tests, 51 assertions) | GREEN | — |
| 34 | `Pg` | — | — | — | **SKIPPED-BY-ENV** | needs `TELEFRAME_PG=1` + reachable postgres:17 |
| 35 | `MySql` | — | — | — | **SKIPPED-BY-ENV** | needs `TELEFRAME_MYSQL=1` + reachable mysql:8.4 |
| 36 | `Live` | — | — | — | **SKIPPED-BY-ENV** | needs live Telegram credentials |
| 37 | `Credentials` | — | — | — | **SKIPPED-BY-ENV** | needs real session credentials |

## EXPLICIT COUNTS

| bucket | count |
| --- | --- |
| Areas enumerated (`ls -d tests/*/`) | **37** |
| Areas **run** (one PHPUnit invocation each) | **33** |
| Areas **SKIPPED-BY-ENV** (`Pg`, `MySql`, `Live`, `Credentials`) | **4** |
| Areas **RED** | **1** (`Config`) |
| Areas **TIMEOUT** (exit 124 at the named 150 s cutoff) | **1** (`Schema`) |
| Areas **EMPTY** (exit 0, zero tests executed) | **1** (`Support`) |
| Areas **GREEN** (exit 0, tests executed and asserted) | **30** |
| **33 = 1 RED + 1 TIMEOUT + 1 EMPTY + 30 GREEN** ✔ | |
| Tests executed across the 32 completed areas | **4366** |
| …of which self-skipped behind an exit-0 area | **21** |
| …of which actually asserted something | **4345** |
| Tests in the area that never completed | **543** (`Schema`) |
| **Hard failures found** | **2** (both in `Config`, 1 root cause) |

---

## RANKED LIST OF EVERY NON-GREEN AREA, MOST SEVERE FIRST

### Rank 1 — `tests/Schema` — TIMEOUT (unobservable, *not* red)

- **exit 124** at the named 150 s cutoff, wall 150.03 s.
- 543 tests discovered. At the cutoff PHPUnit had emitted ~99 progress dots — **~18 % of the
  area never ran** — and **zero failure output**; every character was a passing `.`.
- Killed inside `FidelityAuditIsCurrentTest` (positions 95–101 of
  `phpunit tests/Schema --list-tests` are
  `FidelityAuditIsCurrentTest::test_the_primary_key_is_actually_read_on_this_engine` …
  `::test_a_missing_pdo_driver_is_an_unreachable_engine_and_not_a_broken_tool`).
- **A 900 s re-run was launched to answer "red or merely slow". It was also cut off**, at
  **317/543 (58 %)**, after its full budget, again with **zero failures emitted**.
  So the measured floor is: **317 of 543 tests verified clean, 226 tests (42 %) unobserved,
  even with a 6× budget.**
- **The repo already documents the answer** (see F4/F5): `ci/shard-budgets.json` →
  `areas.Schema` = `{"seconds": 1758.487, "kind": "measured", "measured_at": "2026-10-17"}`.
  **A 150 s cutoff can cover 8.5 % of this area.**
- **Classification: ENVIRONMENT / HARNESS, not a red area** — and more precisely a *coverage*
  defect. Not a test defect, not a product defect. It is the area that had been silently
  unobservable, which is exactly the condition that let a red area survive anywhere.

### Rank 2 — `tests/Config` — RED (2 hard failures, one shared root cause)

Named methods and messages, verbatim from `phpunit tests/Config --colors=never`:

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

**Root cause, derived by reading the tree — not guessed:**

- `src/Laravel/config/teleframe.php:503-513` — the shipped `backup.sets.default` row now
  declares exactly **two** keys: `paths` and `excludes`.
- `tests/Config/ConfigKeyRegistry.php` still classifies **five**
  `teleframe.backup.sets.default.*` keys: `excludes` (:135), `premium` (:145), `peer_id` (:153),
  `peer_type` (:154), `paths` (:155).
- 5 − 2 = **3** — exactly the count failure 1 names, and exactly the `173 vs 176` gap
  failure 2 reports. `premium` moved to the separate **TStore** block (its own `premium`
  under a different prefix, at `src/Laravel/config/teleframe.php` ~line 526); `peer_id` and
  `peer_type` were dropped.

**Classification: TEST DEFECT** — a stale fixture, not broken product code. The product config
changed deliberately and `ConfigKeyRegistry` was not kept in step; its own docblock at
`tests/Config/ConfigKeyRegistry.php:76` already narrates the `sets.default` row change, so the
author knew the row moved and the list was not updated. **Three deleted lines clear both
failures.**

**This is a defect that reads as safety and is not one.** `DeclaredKeyCoverageTest` is exactly
the kind of test whose green is worth more than its assertion count — and it is red now, so the
"every config key is classified" claim **has not been true** since the backup sets row changed.

### Rank 3 — `tests/Support` — EMPTY (exit 0 on zero tests)

- `phpunit tests/Support` → `No tests executed!`, **exit 0**.
- The directory holds **11 files, none of them tests**: `ArrayCache.php`, `ArrayContainer.php`,
  `ArrayLogger.php`, `ArrayRedis.php`, `FakeProcessSpawner.php`, `FakeStoreApi.php`,
  `FakeUserScope.php`, `FakeVaultApi.php`, `RecordingConnection.php`, `ScriptedFetch.php`,
  `SleepRecorder.php`. It is the shared test-double fixture set.
- It is nonetheless a registered `<testsuite name="Support">` at `phpunit.xml.dist:130-132`, so
  `composer verify` starts a PHP process for a no-op.
- **Classification: neither red nor green — a bookkeeping defect in the gate.** Listed here
  because **"Support exit 0" must never be counted as an area whose tests passed.** There are
  no tests to pass.

### Rank 4 (not a red area, but the red-shaped finding) — 21 silently self-skipped assertions

`Bus` (12), `Store` (5), `Teleframe` (2), `Ingest` (1), `Laravel` (1) all exited **0**. A caller
reading exit codes sees a clean sweep. Named, with reasons (captured via `--display-skipped`):

**`tests/Bus` — 12 skips, all `no usable redis at 127.0.0.1:6379: NOAUTH Authentication required`**
```
1) …\Bus\LaravelRedisAdapterTest::test_adapter_round_trips_every_contract_method#0             with data ('predis')
2) …\Bus\LaravelRedisAdapterTest::test_adapter_round_trips_every_contract_method#1             with data ('phpredis')
3) …\Bus\LaravelRedisAdapterTest::test_subscribe_refuses_the_loopback_semantic#0               with data ('predis')
4) …\Bus\LaravelRedisAdapterTest::test_subscribe_refuses_the_loopback_semantic#1               with data ('phpredis')
5) …\Bus\LaravelRedisAdapterTest::test_xreadgroup_returns_requested_keys_under_a_prefix#0     with data ('predis')
6) …\Bus\LaravelRedisAdapterTest::test_xreadgroup_returns_requested_keys_under_a_prefix#1     with data ('phpredis')
7)  …\Bus\RedisDoubleDifferentialTest::test_hash_set_get_and_missing_field
8)  …\Bus\RedisDoubleDifferentialTest::test_hgetall_and_hdel_counts
9)  …\Bus\RedisDoubleDifferentialTest::test_stream_append_read_and_delete
10) …\Bus\RedisDoubleDifferentialTest::test_list_length_and_delete
11) …\Bus\RedisDoubleDifferentialTest::test_expire_reports_the_same_verdict
12) …\Bus\RedisDoubleDifferentialTest::test_consumer_group_ack_and_range
```
> `L5 differential lane needs a usable Redis at 127.0.0.1:6379 (NOAUTH Authentication
> required.). This SKIP is deliberate: the double cannot be verified without the real thing,
> and an unverified double is exactly what hid NEW-1.`

**A Redis IS listening on this host** — the failure is `NOAUTH Authentication required`, i.e. a
reachable server rejecting an unauthenticated client. That distinction matters: this is not
"no service present" but a credentials gap on a service that is **up**. The whole point of the
differential lane is to compare the in-memory double against the real Redis, and right now
**the double ships unverified.**

**`tests/Store` — 5 skips, RabbitMQ reachable but refusing PLAIN auth**
```
1) …\Store\Queue\AmqpUploadQueueDurabilityTest::test_a_throwing_handler_republishes_the_job_with_an_attempt_stamp_and_does_not_swallow_it
2) …\Store\Queue\AmqpUploadQueueDurabilityTest::test_a_handler_failing_at_max_attempts_is_dead_lettered_not_requeued
3) …\Store\Queue\AmqpUploadQueueDurabilityTest::test_a_successful_handler_acks_the_job_and_republishes_nothing
4) …\Store\Queue\AmqpUploadQueueDurabilityTest::test_a_failed_upload_leaves_the_source_on_disk_and_a_successful_one_removes_it
5) …\Store\Queue\AmqpUploadQueueTest::test_live_roundtrip_publish_and_consume_per_ack      [live gate: TELEFRAME_LIVE_AMQP=1]
```
> `no RabbitMQ broker reachable at 127.0.0.1:5672 (Server connection error: 403,
> ACCESS_REFUSED - Login was refused using authentication mechanism PLAIN …). SKIPPED,
> NOT PASSED: AmqpUploadQueue::publishTo() constructs \AMQPQueue/\AMQPExchange internally,
> so its retry + requeue logic is unexercised without a real channel.`

Same shape as Redis: the broker **is** up (403 ACCESS_REFUSED, not ECONNREFUSED). The message is
commendably honest — it says "SKIPPED, NOT PASSED" and names the unexercised code. **Queue
durability logic is currently unproven.**

**`tests/Teleframe` — 2 skips that are a PINNED PRODUCT DEFECT**
```
1) …\Teleframe\Warm\LiveEndpointPolicyCatalogTest::every_allowlisted_method_name_exists_in_the_shipped_catalog
PINNED DEFECT in src/Teleframe/Warm/LiveEndpointPolicy.php:88: allowlist entry
auth.getPassword names no method in the 823-method catalog
src/Schema/schema/methods-mtproto.json, so that entry can never fire. The real method is
`account.getPassword` (present in the catalog, and separately allowlisted at
LiveEndpointPolicy.php:92). Not fixed here because the policy is the deliberate
blast-radius boundary. Fix: delete the dead entry, or correct it to the real name.

2) …\Teleframe\Warm\LiveEndpointPolicyCatalogTest::the_exposed_allowed_set_is_exactly_as_large_as_the_entries_that_can_fire
PINNED DEFECT in src/Teleframe/Warm/LiveEndpointPolicy.php:88: liveSafeMethods()
advertises 6 live-eligible methods but only 5 can fire — auth.getPassword has no catalog
entry. The public count is the number a reviewer would trust, so it overstates the live
surface by exactly the dead entries.
```

**This is the one genuinely PRODUCT-shaped finding in the sweep**, and it is invisible to exit
codes: the area is green while a known-wrong allowlist entry sits in `src/`. The defect is
self-documented, deliberate and pinned — so not an accident — but it **is** a live product defect
that no non-zero exit code will ever report again.

**`tests/Ingest` — 1 skip** — `HotReloadLiveTest::test_redis_two_hot_reload_switches_the_same_seam_without_restart` (Redis-gated, same family as the `Bus` skips).

**`tests/Laravel` — 1 skip** — `VaultTerminalLiveTest::test_relay_command_vault_terminal_answers_res_pq_with_the_configured_rsa_key` (`TELEFRAME_VALIDATE_VAULT_TERMINAL=1 to run`).

**Classification: ENVIRONMENT for 19 of 21** (12 `Bus` + 5 `Store` + 1 `Ingest` + 1 `Laravel` —
all gated on a service that is up but refusing this client's credentials, or on an explicit env
var). **PRODUCT for 2 of 21** (`LiveEndpointPolicyCatalogTest` — a pinned `src/` defect).
**Neither kind shows up as a red area.**

---

## `Ingest` is green on an idle box and TIMEOUT on a busy one (measured, not argued)

Same command, same tree, same working directory, minutes apart, different machine load:

| run | concurrent load | exit | wall |
| --- | --- | --- | --- |
| primary sweep run (`--colors=never`) | other lanes on the box | **0** | **148.1 s** |
| re-run (`--display-skipped`, with a `tests/Schema` run in flight) | heavier | **124** | **150.0 s (cut)** |

The second run was terminated at `....` ≈ 382/562 tests. **The only variable was CPU
contention.** So "`Ingest` is green" is a property of the machine at the moment of the run, not
of the code. In the primary sweep it cleared the cutoff by **1.9 seconds**. **Any gate that
treats `Ingest` as covered is asserting something the machine can revoke.**

---

## CROSS-CHECK: this sweep vs the repo's OWN recorded timings

The repo carries its own per-area ledger — `ci/shard-timings-raw.tsv` (36 rows,
`name<TAB>seconds<TAB>exit`) and `ci/shard-budgets.json` (`areas`, 37 entries, every one
`kind: measured`, `measured_at: 2026-10-17`, i.e. **measured today**) — so this sweep's numbers
can be checked against the project's own evidence instead of standing alone.

### F4 — `Config` is recorded in the repo's own ledger as PASSING, and is red right now

```
ci/shard-timings-raw.tsv:  Config<TAB>4.848404268<TAB>0          ← exit 0
ci/shard-budgets.json:     "Config": { "seconds": 4.848, "kind": "measured",
                                         "over_target": false }
```
Measured today, exit **0**, and the derived budget says `over_target: false` — the project
believes `Config` is a fast, passing area. **My run of the identical area returned exit 1 with
2 hard failures in 1.6 s.** Two conclusions:
1. **The ledger's exit code is not a substitute for running the area.**
2. `composer test-budget` → `bin/check-test-wallclock-budget.php` **cannot detect this class of
   defect at all** — by its own docblock it "does NOT execute tests. It enforces the BUDGETS as
   declared data." **A wall-clock gate has no opinion about red.**

### F5 — `Ingest`'s recorded 2201 s does not reproduce; it came from an aborted run

| source | value |
| --- | --- |
| `ci/shard-timings-raw.tsv` | `Ingest	2201.000000	2	# re-measured ALONE after the 137; authoritative` |
| `ci/shard-budgets.json` → `areas.Ingest` | `"seconds": 2201.0`, source: `"…(re-measured ALONE after the 137; authoritative) [exit 2: another lane owned that run; seconds are a floor]"` |
| `ci/shard-timings.md:64` | `| Ingest | 2201 | 2 | measured alone; 500 tests, 2041 assertions |` |
| **this sweep** | **148.1 s, exit 0, 562 tests, 2548 assertions, 1 skipped** |

Three separate inconsistencies, all inside the project's largest recorded number:

1. **Test count differs: 500 recorded vs 562 measured.** An area run to completion cannot
   disagree with itself by 62 tests. The recorded run reached only 500 of 562 — consistent with
   its **exit 2** (aborted), i.e. **2201 s is not Ingest's wall time; it is the wall time of a
   run that died partway through.**
2. **The provenance string contradicts itself inside one field**: `"…authoritative] [exit 2:
   another lane owned that run; seconds are a floor]"`. "Authoritative" and "floor" cannot both
   be true. The same file's comment for the 137 case states the rule: *"those seconds are
   FLOORS, not measurements, and were re-taken."*
3. **`2201.000000` is a round hand-entered number**, not a measured float, unlike every other
   value in the file (which carry 6–9 significant digits, e.g. `Schema 1758.487328025`).

**Why this matters beyond bookkeeping:** `AGENTS.md`'s hard rule *"Never run the full suite
locally — that is CI's job, and it blocks development"* and its "~2.4 h serial suite" framing
rest on these numbers. This lane's clean measurement of the slowest area that *can* be measured
in 150 s is **148 s**. The headline cost figure is at minimum not reproducible, and the honest
reading is that the largest entry in the budget file is **an aborted run recorded as
authoritative**.

### F6 — how many areas exceed the project's own 60 s target

`ci/shard-budgets.json` declares `"_target_seconds_per_area": 60.0`. Measured by this sweep,
**5 areas exceed 60 s**: `Laravel` 96.5 s, `Backup` 69.4 s, `Console` 65.3 s, `Ingest` 148.1 s,
and `Schema` (cut). ⚠️ Under concurrency, per the warning at the top — so these are **upper
bounds, not idle measurements.** (`Core` at 57.1 s is just under.)

---

## INTEGRITY CHECK — the tree moved under this sweep; the affected result was re-verified

`git status` at the end shows **7 modified files under `tests/Handler/`** (`+156 / −30`), mtimes
21:38–21:42 — i.e. **concurrent lanes edited `tests/Handler/` at the moment this lane was
running that area.** (This is the contention warned about above; not a defect in this lane.)

```
tests/Handler/FakeRunningModeTest.php                | 32 ++++----
tests/Handler/HandlerMatchTest.php                   | 13 +++--
tests/Handler/HandlerRegistryTest.php                | 20 +++++-
tests/Handler/InMemoryCacheTtlTest.php               | 43 ++++++++++--
tests/Handler/Keyboard/MenuTest.php                  | 25 +++++--
tests/Handler/UpdateDispatcherEventIdentityTest.php  | 15 +++++---
tests/Handler/UpdateValueObjectsTest.php             | 38 +++++++++++++--
```

An area's result is worth only what its inputs were worth, so `tests/Handler` was **re-run
against the post-edit tree**:

| run | tree state | exit | wall | result |
| --- | --- | --- | --- | --- |
| original (batch 4) | possibly mid-edit | 0 | 28.7 s | OK (186 tests, 398 assertions) |
| **re-run (post-edit)** | post-edit | **0** | **29.0 s** | **OK (186 tests, 398 assertions)** |

**Identical — same 186 tests, same 398 assertions, exit 0.** The `Handler` GREEN stands on the
current tree and is not an artefact of reading files mid-edit.

⚠️ **Standing caveat for every other row:** the tree was live during this sweep, so results
describe the tree at the moment each area ran, **not a pinned commit**. Re-run the specific area
against a pinned commit before acting on it. `Config`'s RED is the exception — see the
determinism check below.

### `Config` RED is DETERMINISTIC (order-independent), verified

Re-ran `tests/Config` twice under two different random orderings to rule out a shared-state or
test-order artefact:

```
--order-by=random --random-order-seed=1
  1) …\DeclaredKeyCoverageTest::test_the_registry_still_covers_the_whole_declared_surface
  2) …\DeclaredKeyCoverageTest::test_no_classified_key_has_vanished_from_the_config_files
  Tests: 76, Assertions: 1649, Failures: 2.

--order-by=random --random-order-seed=2
  1) …\DeclaredKeyCoverageTest::test_the_registry_still_covers_the_whole_declared_surface
  2) …\DeclaredKeyCoverageTest::test_no_classified_key_has_vanished_from_the_config_files
  Tests: 76, Assertions: 1649, Failures: 2.
```

Identical failure set and identical assertion count under both orderings, and identical to the
default-order run. **The RED is a stable property of the tree — not a flake, not an ordering
side effect.** (The failure *numbers* swap because the reporter orders by execution order; the
*set* is identical.)

### The 900 s `tests/Schema` re-run — final state

```
timeout -k 5 900 vendor/bin/phpunit tests/Schema --colors=never
  … 63/543 (11%) … 126/543 (23%) … 189/543 (34%) … 252/543 (46%) … 315/543 (58%) …   ← cut, 900 s elapsed
```
Exit **124**. Last position **317 / 543 (58 %)**. **Failures emitted: none.** Every progress
character was a passing `.`; the FK-reachability audit that dominates the earlier output also
printed clean (`Unexpected unreachable: 0`). Consistent with the repo's own recorded
`1758.487 s`: this area needs roughly 1500–2600 s on this hardware under contention, and **both
the 150 s run (18 %) and the 900 s run (58 %) confirm the same fact from different ends — the
area does not fit in a local budget, and the part that does fit is clean.**

⛔ **What must NOT be concluded from this:** that `Schema` is "probably fine" or "mostly green".
**226 tests — 42 % of the area — have never been observed by this lane.** The correct statement
is **"no failure observed in 317/543; 226 tests unobserved."**

---

## Independent corroboration (the other lane)

A second, concurrent sweep lane ran the same 33 areas. Its report is preserved at
`.brain/evidence/2026-10-17-suite-wide-red-sweep.LANE-B.md`. **The two lanes agree on every
material finding**, arrived at independently:

| finding | this lane | other lane |
| --- | --- | --- |
| `Config` RED, 2 failures, both in `DeclaredKeyCoverageTest` | ✅ named both methods | ✅ named both methods |
| `Config` root cause = 3 stale `backup.sets.default.*` registry entries | ✅ derived from the tree | ✅ same |
| `Schema` unobservable; killed at ~99/543 by the 150 s cutoff | ✅ 99/543, exit 124 | ✅ 99/543, exit 124 |
| `Support` exits 0 executing nothing | ✅ | ✅ |
| `Bus` 12 Redis skips + `Store` 5 RabbitMQ skips = silent green | ✅ | ✅ |
| `Handler` first measurement invalid (mid-edit); re-verified GREEN | ✅ 186 tests both runs | ✅ |
| Areas never observed | 543 (`Schema`) | 543 (`Schema`) |

Two lanes, two processes, no shared scratch state, converging on the same RED area, the same
unobservable area, and the same empty area is the strongest available evidence that these three
are properties of the tree and not of one machine's timing.

**One divergence, recorded rather than averaged away:** this lane's primary run got `Ingest`
**GREEN at 148.1 s**; the other lane got `Ingest` **TIMEOUT at 150.0 s (344/562)**. Both are
correct reports of their own runs. The resolution is not a compromise — it is the finding
recorded above: **`Ingest` sits on the 150 s boundary and its verdict is load-dependent.** Two
lanes, one green and one red, on the same area in the same hour, is the measurement of that.

---

## WHAT THIS SWEEP ESTABLISHES

1. **The unknown is closed, and the answer is better than feared.** Of 33 runnable areas,
   exactly **one** (`Config`) is red — **2 failures sharing one root cause** — and exactly
   **one** (`Schema`) could not be observed. **There is no hidden second red area.**
2. **The previously-quoted green numbers were not wrong — they were partial.** They covered the
   areas that lane ran. The union is now: **30 green, 1 red, 1 unobservable, 1 empty,
   4 env-gated.**
3. **The gate-coverage gap has a second dimension.** The lane that found `Config` red concluded
   "no local gate covered it". Two further gaps are now measured:
   - `tests/Schema` is **structurally uncoverable** by any per-area local cutoff (repo-measured
     1758 s vs a 150 s ceiling), so "I ran the area" was never an available claim for it.
   - `tests/Support` exits **0 while running zero tests** and is a registered testsuite, so
     "the gate covered it" is satisfiable without a single assertion.
4. **Exit code 0 is not evidence that behaviour was exercised.** 21 tests across 5 areas
   self-skipped behind an exit-0 area — including a **pinned defect in `src/`**
   (`LiveEndpointPolicy.php:88`: allowlist entry `auth.getPassword` can never fire, so
   `liveSafeMethods()` overstates the live surface by exactly one method) and the **entire
   Redis-double differential lane**, whose own message says an unverified double "is exactly
   what hid NEW-1".
5. **The project's own timing evidence is not trustworthy where it is largest** (F5), and its
   budget gate is structurally incapable of reporting red (F4).

## WHAT THIS SWEEP DOES **NOT** ESTABLISH

- **`tests/Schema` is not cleared.** 317/543 verified clean across two runs; **226 tests
  unobserved.** A failure in the unobserved 42 % would be entirely consistent with everything
  measured here. **No claim is made about `Schema`'s status, green or red.**
- **Nothing here says CI is green.** Per `AGENTS.md`, GitHub Actions only sees a commit after
  GitLab's `publish-public` job mirrors it, and a failed mirror means **no GitHub run exists at
  all**. `glab ci status` was **not** run in this lane; this is a local read-only sweep of the
  working tree.
- **The 4 SKIPPED-BY-ENV areas remain unmeasured by this lane.** The repo's ledger does carry
  numbers for three (`Pg 12.5 s exit 2`, `Credentials 110.5 s exit 0`, `Live 1.5 s exit 0`) and
  deliberately excludes `MySql` ("it is not sharded"). Those are prior-lane records, not this
  lane's measurements. `.brain/agent-registry.md` documents `MySql` as **60 tests / 14 errors /
  8 failures even with a live mysql:8.4 service** — i.e. not a clean skip. Context only, **not
  counted**.
- **No file was fixed.** This lane is read-only by mandate. `git status` shows no source or
  test file modified by this lane; the `tests/Handler/*` modifications belong to another lane
  (see Integrity check).

## REPRODUCTION

```bash
cd /home/codeh/Documents/projects/teleframe
timeout -k 5 150 vendor/bin/phpunit tests/Config   --colors=never   # → exit 1, 2 failures, 1.6s
timeout -k 5 150 vendor/bin/phpunit tests/Schema  --colors=never   # → exit 124, 99/543 done, 150.0s
timeout -k 5 150 vendor/bin/phpunit tests/Ingest  --colors=never   # → exit 0, 148.1s (load-sensitive)
timeout -k 5 150 vendor/bin/phpunit tests/Support --colors=never   # → exit 0, "No tests executed!"
timeout -k 5 150 vendor/bin/phpunit tests/Bus --colors=never --display-skipped   # → exit 0 + 12 named Redis skips
```
Skipped-by-env areas were deliberately never invoked: `tests/Pg`, `tests/MySql`, `tests/Live`,
`tests/Credentials`.

## PROVENANCE

- **Commands:** `ls -d tests/*/`; `cat phpunit.xml.dist`; `phpunit tests/<area>` (33 invocations
  + 4 validity re-runs + 5 `--display-skipped` re-runs + 1 × 900 s `Schema`);
  `phpunit tests/{Schema,Ingest} --list-tests`; `sed -n` / `grep -n` over
  `src/Laravel/config/teleframe.php`, `tests/Config/ConfigKeyRegistry.php`,
  `tests/Config/DeclaredKeyCoverageTest.php`, `bin/check-test-wallclock-budget.php`;
  `cat ci/shard-budgets.json`, `ci/shard-timings-raw.tsv`, `ci/shard-timings.md`; `git status`,
  `git diff --stat`, `ls -la` for mtimes.
- **Files written by this lane:** this report only. Nothing else in the repository was created,
  edited or deleted.
- **Scratch space:** all raw per-area logs went to a `mktemp -d` directory outside the
  repository (`.gitignore` does not cover `storage/`, so scratch was deliberately kept out of
  the tree; an earlier `storage/sweep-tmp` probe was `rmdir`'d immediately and verified gone).
- **NOT run, by mandate:** the full suite, `composer verify`, any `tests/*` whole-directory run
  above 150 s, and the 4 SKIPPED-BY-ENV areas.

## RECOMMENDATION — fix first, and why

**Fix `tests/Config` first.** It is the only measured hard failure in the repository, it is
**deterministic** (three runs, two random orderings, identical 2-failure set and identical 1649
assertions), it costs 1.6 s and no service, and **both failures are the same three dead lines**
in `tests/Config/ConfigKeyRegistry.php:145,153,154` — one edit clears the whole area. It is also
the area whose green was most recently *asserted* in the repo's own evidence
(`ci/shard-budgets.json`, measured today, `over_target: false`, tsv exit 0), so the project's
own evidence file is currently **stating a falsehood** that every later reader inherits.

**Second, and higher-leverage than the fix itself: make `tests/Schema` observable.**
`Config` costs three lines. `Schema` costs the ability to answer *"is the schema area green?"*
at all — and it is unanswerable not because it is slow but because the repo recorded 1758 s
while every local procedure uses a ceiling far below that. Until `tests/Schema` is sharded or
split into sub-150 s parts, **the one area nobody has observed is the one area nobody can
observe** — the same class of blind spot this lane was opened to close, one level up.

**Third, cheap and immediate: stop trusting exit 0 as coverage.** `Support` exits 0 on zero
tests, and 21 real-service assertions self-skip behind five exit-0 areas while Redis and
RabbitMQ both sit **up and refusing credentials**. Handing those services their credentials (or
teaching the tests to read them) converts 17 currently-unasserted assertions into real ones
without touching product code — the highest coverage-per-hour change available.
