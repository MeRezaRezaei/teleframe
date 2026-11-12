SWEEP: find every RED test area in the repo. Repo: /home/codeh/Documents/projects/teleframe

WHY: I found `tests/Config` is RED (2 failures) and NO local gate covered it. That proves I have been quoting green numbers for areas I happened to run while other areas may be red too. This lane closes that unknown. It is the highest-value thing in the session, because an unrun red area invalidates every "green" claim.

SCOPE: READ-ONLY diagnosis. Report; do not fix.

METHOD:
1. Enumerate every test area: `ls -d tests/*/` (37 of them).
2. Run EACH area once with a per-run timeout of 150s: `timeout -k 5 150 vendor/bin/phpunit tests/<area> --colors=never`. Capture: exit code, wall time, and the Tests:/OK line. 150 is a NAMED CUTOFF, not a pass -- an area that hits it is reported as TIMEOUT, never as green.
3. For every area that is RED or TIMEOUT, get the named failing tests and the first failure message. Do NOT summarise them as "1 failure" -- I need file::method and the assertion text.
4. EXPLICITLY SKIP (operator-gated, will skip by design — report them as such, not as red): tests/Pg, tests/MySql, tests/Live, tests/Credentials.

DELIVERABLE — write `.brain/evidence/2026-10-17-suite-wide-red-sweep.md`:
- table: area | exit | wall | tests | result (GREEN/RED/TIMEOUT/SKIPPED-BY-ENV) | named failures
- a ranked list of every RED area, most-severe first, with file::method and the failure message
- an explicit count: how many areas were actually run vs skipped vs timed out
- for each red area, ONE line on whether it looks like a test defect, a product defect, or an environment problem

CRITICAL RULES:
- Never the full suite. Never `composer verify`. `timeout -k 5` on every command.
- 150s exit 124 is a RESULT to report, not a failure to hide.
- Do NOT fix anything.
- Machine state matters: note that other lanes may be running concurrently, so a wall time is not comparable to an idle measurement. Say so if concurrency is present.

REPORT BACK: how many areas GREEN / RED / TIMEOUT / SKIPPED, the ranked red list with named tests, and which single area you would fix first and why.

I'll start by setting the goal, then enumerate and run each area.

37 areas confirmed. Let me check machine state for concurrency and the phpunit config first.

Machine: load 2.23 / 16 CPUs, concurrent codeg lanes present but no phpunit running. Sequential runs it is (parallel would risk false REDs on shared state).

All 37 areas are registered testsuites. Now the sweep driver — sequential, 150s per area, full output captured.

Concurrency confirmed — and it's serious. Let me investigate before continuing.

Two concurrent lanes found: another agent is sweeping the same areas (`/tmp/sweep.h9D7p6/`), and an **infection mutation run is mutating `src/` in place** right now. Let me verify source integrity before trusting any result.

`.brain/evidence/2026-10-17-suite-wide-red-sweep.md` already exists — written by the concurrent lane. Let me read it and record src/ as clean before I start.

A concurrent lane is doing this same sweep into the same file — I'll run my own independent pass and resolve the collision at the end. Restarting my driver with `setsid` so it survives, on the 27 areas not yet run.

Driver is detached and running. Config reproduced RED independently (exit=1). Let me read my own failure detail while the sweep continues.

Infection has entered its **mutation phase** — 4 mutant test runs in parallel. Checking whether `src/` is being mutated under my sweep:

`tests/Handler/*.php` are being **live-edited by another lane** mid-sweep. Capturing that state for the record:

Confirmed: another lane is rewriting `tests/Handler/*` **while my sweep runs** (156 insertions, newest edit 3s before my check). My Handler "green" is racing an edit — I'll re-verify that one area at the end. Continuing the sweep:

`tests/Ingest` hit the 150s cutoff — exit 124, a TIMEOUT. Capturing how far it got:

Ingest reached ~373/562 tests with **zero failures** before the cutoff — a TIMEOUT, not a green. Continuing:

Sweep complete. Full results:

Three things need drill-down: `Support` executed **no tests at all**, four areas are green-with-skips, and `Schema` also timed out. Investigating:

`tests/Support` holds 11 test-double helpers and **zero** `*Test.php` — it's a helper dir mis-registered as a testsuite. Now the skipped tests and the Handler validity re-check:

Skip names need `--display-skipped` to print; rather than re-run those areas, I'll name the skips from source (read-only) — and re-verify `Handler`, whose one measurement is known-compromised:

Now the `Handler` validity re-check — my single scheduled measurement raced a live edit, so it isn't a measurement. Recording tree state before/after:

Handler confirmed GREEN against the edited tree (186 tests, 398 assertions — 2 more assertions than the mid-sweep run, consistent with the other lane's additions). Verifying the skip gates are genuinely env-based, and that `src/` was never mutated:

`src/` verified unmodified (HEAD `7bc06e4`, zero diff) — every measurement is against clean product source. Computing exact totals, then resolving the file collision:

Self-check caught a gap: my area list omitted **`tests/Console`** — 32 areas ran, not 33. That's precisely the "reads as covered but wasn't" failure mode. Running it now:

All 33 covered: Console GREEN (103 tests). Let me pin down the named skips in the green-with-skips areas before writing:

Redis **is** reachable but answers `-NOAUTH` — so the 12 Bus skips are a local-auth mismatch, silently inactivating the very lane that guards the untested Redis double. Now writing the deliverable, generating the table from the raw logs to avoid transcription error:

Tally verified: 29 GREEN / 1 RED / 2 TIMEOUT / 1 no-tests = 33 run. Writing the deliverable:

Now verifying the deliverable's claims against the raw evidence before reporting done:

The main table has exactly 37 rows and the tally reconciles. But prior evidence on disk **contradicts** my Config one-line fix — let me resolve that rather than ship a wrong prescription:

The registry *deliberately* classifies these keys because product code reads them. Verifying whether product code still reads them — this decides test-defect vs product-defect:

This changes the Config diagnosis materially. Reading the test to state failure 2 precisely:

The test's own docblock reveals the real history — and that my one-line fix claim was **wrong**. Verifying the last link:

Verified: `TelegramVault::__construct(string $peerType = self::PEER_CHANNEL, ?int $peerId = null)` — real constructor params, never supplied. My "one edit" claim was wrong; correcting the deliverable:

Adding the two findings this lane discovered about its own evidence, then a final verification:

Sweep done. `.brain/evidence/2026-10-17-suite-wide-red-sweep.md` written (364 lines, 37-row table).

## Counts — 37 dirs: 33 run, 4 skipped by env

| bucket | count |
|---|---|
| GREEN | **29** (3728 tests) |
| RED | **1** |
| TIMEOUT | **2** |
| exit 0, zero tests executed | **1** |
| SKIPPED-BY-ENV (`Pg` `MySql` `Live` `Credentials`) | **4** |

**~662 tests have never been observed to pass by any lane** (Schema 444 + Ingest 218).

## Ranked non-green list

1. **`Schema` — TIMEOUT**, exit 124, **99/543 executed (18%)**. Zero failures in those 99. *Gate-design/size problem* — both lanes hit the cutoff independently, so no 150s gate can ever cover it.
2. **`Ingest` — TIMEOUT**, exit 124, 344/562 (61%), zero failures. *Gate-design + load-sensitivity.* The concurrent lane measured it **green at 148.1s** — 1.9s under the same cutoff. Its verdict is decided by machine load, not code.
3. **`Config` — RED**, 2 failures, `DeclaredKeyCoverageTest::test_no_classified_key_has_vanished_from_the_config_files` (:59) and `::test_the_registry_still_covers_the_whole_declared_surface` (:185, actual 173 vs expected 176).
4. **`Support` — exit 0 running nothing.** 11 test doubles, zero `*Test.php`, mis-registered as a testsuite. So the real count is 36 test areas, not 37.

Also non-green in substance: **`Bus` reports green while verifying nothing central** — 12 skips kill the Redis differential lane; Redis *is* up on `:6379` but answers `-NOAUTH`, so `ArrayRedis` is compared against nothing.

## Two things I got wrong and corrected in-file

- My area list **omitted `tests/Console`** for the first hour (ran separately: green, 103 tests).
- My first draft claimed "one edit clears both" Config failures and called it test-side bookkeeping. **Wrong** — the failure message's own remedy can't clear both (it breaks the next assertion, `assertCount(166, ::READ)`). Root cause is a **half-applied product change**: the registry classified `premium`/`peer_id`/`peer_type` on 2026-10-16, but `teleframe.php:503-515` never gained the declarations. Product code does read them (`BackupRunner::premiumFlag()`; `TelegramVault::__construct($peerType, $peerId)`). Not fixed — read-only lane.

## Fix first: `tests/Schema`

`Config` is cheaper but *visible* — a visible red can't invalidate a green claim. `Schema` is 444 tests (81% of the area) that no lane has ever seen pass, and it's **structurally uncoverable**: at 18% progress it implies multi-minute runtime, so re-running a 150s gate can never fix it. Until the area is split or given its own budget, "Schema is green" isn't a claim anyone is entitled to make — and by the same argument, any suite-level green number quoted from a fast subset is unsound.

Caveats stated in the file: load peaked at **6.67 on 16 cores** (a second sweep lane, an `infection` mutation run, and an agent editing `tests/Handler/*` all concurrent), so **wall times are not comparable to idle**. `src/` verified byte-clean and HEAD unchanged before and after; `tests/` was not stable. The concurrent lane's own deliverable was preserved as `...sweep.LANE-B.md` rather than overwritten.
