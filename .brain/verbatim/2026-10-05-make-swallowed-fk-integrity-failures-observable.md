You are lane `CLUE-LOUD`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: make the condition the operator named as his failure signal — **a fact that should have been placed and was not** — impossible to miss, instead of a number in a return array nobody reads.

## THE OPERATOR'S SPECIFICATION
> *"it can be used as a **sign of failure** since if we have added all telegram history whatever new update has the previous related data"*
> *"the **integrity of data in the database** means everything"*

## THE MEASURED PROBLEM
The mirror computes four clue buckets per fact — `fkClues`, `unmappedClues`, `valueClues` (and `clues` aggregated) — in `src/Schema/Mirror/MirrorFactWriter.php` and aggregates them in `src/Laravel/MirrorIngesterFactory.php`. The decisive detail is in `MirrorFactWriter`'s own docblock, around lines 34-45:

> a FK violation that the catch turns into a clue … the batch returns … and `inserted` does not advance.

So **a row that was supposed to be written is silently not written**, and the only evidence is a string in an array. That design is *deliberate and defensible* — the polymorphic `peer_type`/`peer_id` pair cannot be FK'd at all (one composite FK cannot branch on a type int), so the catch is the only enforcement available there. **Do not propose deleting the catch.** The catch is correct; the SILENCE around it is the defect.

A prior registry entry records the consequence in the wild: of 11 assertion failures in one suite, **9 were the tenant-FK disease arriving SWALLOWED into `fkClues`** — an FK breach caught and filed as a clue, so the test failed on an insert count rather than on the FK error that actually happened. **A swallowed integrity failure presents as an unrelated symptom.** That is the cost, and it is measurable.

## YOUR JOB — THREE PARTS
1. **Establish the current observability, measured.** Is there ANY signal today that surfaces a non-empty `fkClues` to an operator — a log line, an event, a metric, a persisted row? Grep the write path and the console commands (`src/Laravel/Console/`) and the ingest gate (`teleframe:ingest:gate`). **Report what exists, with file:line.** If the answer is "nothing surfaces it", that is the finding and it justifies the rest of your work.
2. **Make it loud, in the way this codebase already does things.** Read `Teleframe\Handler\EchoEliminator` (a PSR-16 registry that already exists for a similar "this must not fire silently" purpose) and the existing event classes under `src/Laravel/Events/`. **Follow an existing convention rather than inventing one** — this repo has strong conventions and a new bespoke mechanism will be the wrong answer. Whatever you add must be opt-out-safe for a library: this is a **package** (`merezarezaei/teleframe`), it is **silent by default** (the AGENTS.md states the engine is byte-for-byte silent when unconfigured, via `NullLogger`), and you must not break that promise.
3. **Gate it.** `tests/Schema/Mirror/CluedFactIsObservableTest.php` — prove the signal fires when a clue is produced and does **not** fire when none is. **A control half is mandatory**: the same operation on a clean path must be silent, or the assertion is vacuous.

## THE DESIGN QUESTION YOU MUST ANSWER, NOT ASK
Whether the signal is a log line, an event, or a persisted row is **your call** — decide it, implement it, and record the reasoning. Constraints that decide it for you: the package's silence-by-default promise; the fact that `fkClues` is per-fact and can be very high volume on a backfill (so an unbounded log storm is its own defect — consider what happens on a full history ingest); and PSR-3 is already the logging seam (`Psr\Log\LoggerInterface`, `NullLogger` by default). **Whatever you choose, it must be actionable, not merely present.**

## RULES
- **SQLite only. Do NOT run anything against MySQL and do NOT set `TELEFRAME_MYSQL=1`.** MySQL acceptance belongs to the `mysql-tests` GitLab CI job on ONE runner.
- **NEVER poll a log waiting for a run.** Foreground, bounded `timeout`, read once. Exit 124 is a NAMED failure you report, then move on.
- **TDD, RED first**, and confirm the RED is for the RIGHT reason.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** Fix the FIXTURE and keep or raise the assertion.
- **Every published number is measured in the task that publishes it**, with the command.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` and `src/Core/**` are strictly zero-regex — string functions only.
- **Do not delete or weaken the existing catch.** You are making its result visible, not removing it.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase. **Do not commit**; the integrator does.
- Never read `.env`, never print a session value or a real credential. Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## L1 CONTRACT
You own the new signal (wherever you decide it belongs) and `tests/Schema/Mirror/CluedFactIsObservableTest.php`. Do NOT change `MirrorFactWriter`'s catch semantics, another lane's migration, the dial pins, `docs/schema/mirror-relation-graph.md`, or `tests/MySql/**`. You MAY nest L2 subagents.

## REPORT BACK
1. **What observability exists today**, with file:line, or a clear statement that none does.
2. **What you built and why that mechanism** — the alternatives you rejected (log vs event vs persisted row) and the reasoning, including how you honoured silence-by-default and avoided a log storm on a full-history backfill.
3. Your gate's GREEN output, and the **control half** proving silence on the clean path.
4. How an operator would actually SEE this in production — the concrete command, log line, or query.
5. Whether you changed any existing behaviour, and if so exactly what.
6. `git status --short` for your files.

I'll start by establishing the current state — reading the write path, the aggregation, and grepping for any existing observability.

Now let me survey the existing observability surfaces in parallel.

Now let me check the ledger's DDL, an existing console-command test convention, and what's in flight from other lanes.

Now let me look at the command registration and the console test harness.

Now I have the measured picture. Let me verify the shipped FK I plan to drive, then write the RED test.

I have the full measured picture. Let me verify one detail that could affect which clue fires, then write the RED test.

Now the RED test. Writing it against the shipped dial with a real FK violation.

Two fixture bugs of my own. Let me see the full output.

The writer did its job (`inserted: 0`, real `fkClues`) — my fixture is missing the tenant row. That's the tenant-FK disease the registry names. Let me fix the fixture.

The tenant FK targets `telegram_accounts.user_id`, not `.id`. Fixture fix:

The two clue tests are RED for exactly the right reason. The control's precondition fails — the child needs more parents now. Let me measure what it's FK'd to.

The shipped composite FK includes `id` — the child's `id` must equal its parent message's `id`. Fixture fix:

All three RED for the right reason. Now the implementation.

Now register it, following the existing convention:

Found it — Mockery dispatches a `doWrite` to the *first* matching substring expectation, so `fkClues` consumed every line that also carried `tf_messages_media`. Asserting on the line that carries both is stricter, not weaker:

GREEN. Now let me capture the actual operator experience — the real output verbatim.

The probe exposed a probe bug (`--details=0` passed wrong). Let me verify it properly:

`--details=0` bounds the output correctly. Let me record the honest `faults` semantics the probe measured, then clean up.

Now the regression gates.

`tests/Console` green (95 tests, 491 assertions). Now the failures are in `tests/Schema/Mirror`:

Exit 124 — that suite exceeds 850s (each test migrates the whole 52-migration dial). Let me find the failures by targeting what my provider change could touch.

Let me chunk the suite to find the two failures.

Two failures, both in sibling lanes' gates. Let me prove they are not mine.

Both failures are sibling-lane gates (one asserts the anti-rot gap is still non-empty — the 7 FK lanes closed it; the other is a catalogued-table count drift). Neither touches the command registry. Let me confirm my diff is inert to them and run the static gates.

Sibling lanes are editing this same worktree right now. Let me verify my provider edit is intact and minimal.

The `use` is out of alphabetical order. Fixing to match the file's convention:

All gates green. Final verification of my files:

Lane `CLUE-LOUD` complete. Report:

## 1. What observability exists today — MEASURED

The answer is **not** "nothing". It is two halves, and both are broken in different ways.

**What exists:**
- **A persisted row.** `TfIngestClue::recordReport()` — `src/Laravel/Models/TfIngestClue.php:112` — appends one row per clue string into `tf_ingest_clues` (migration `2026_10_02_000500`, indexed `(account_id,bucket)` and `(account_id,seen_at)`). Called from **three** sites: bus path `MirrorIngesterFactory::recordClues()` (`:485`, in a `finally` at `:181`), `BackfillCommand::recordClues()` (`:941`), `IngestGateCommand::handle()` (`:110`).
- **A log line, on one path only.** `UpdateIngestor::clue()` — `src/Teleframe/Ingest/UpdateIngestor.php:1005` — `$this->logger?->notice($message)`, **unlabelled**, at `notice`, into the shipped `NullLogger`.
- **A ledger-write-failure warning.** `MirrorIngesterFactory.php:503`, `warning`, only when the ledger insert itself fails.

**What does not exist:**
- **No reader.** `grep -rn "tf_ingest_clues" src/ --include=*.php` filtered for select/count/where/orderBy/get → **zero hits**. `TfIngestClue` appears in `src/` only at `recordReport()` (the write) and `buckets()` (the fold). No command, controller, view or dashboard. The repo says so itself at `src/Schema/Mirror/MirrorFactWriter.php:208`. **A row nothing reads is a receipt, not a signal.**
- **The live single-update path persists nothing** — `grep TfIngestClue src/Teleframe/Ingest/UpdateIngestor.php` → no hits. Clues there reach a `notice` that `NullLogger` discards.
- **No aggregate anywhere.** `$incrementing = false`, `$primaryKey = null`, one row per clue. On the operator's own criterion (full history, then continuous updates) that is unreadable.

## 2. What I built, and why that mechanism

**`teleframe:clues`** — a read-only console command that reads the ledger, aggregates in SQL, exits non-zero. Reasoning, with the alternatives **rejected**:

- **Log line** — rejected. PSR-3 is the seam, but an unconfigured host resolves to `NullLogger`, so a log line emits nothing; making failure loud by default breaks the package's promised silence-by-default. Loud-on-demand still dies with the process and can't answer "how many facts did I lose Tuesday".
- **Event** — rejected. `src/Laravel/Events/` is right for notifying a host that *already wired a listener* (`TelegramGapDetected` ← `UpdatePollerService`). With no listener it is today's silence, and it fires per clue on the highest-volume path.
- **Second table** — rejected. `tf_ingest_clues` already is the ledger, already written from all three surfaces, already indexed for this query.

**Silence-by-default honoured:** the command writes nothing and dials nothing; a command nobody runs prints nothing. Zero new log lines, zero new events — the engine stays byte-for-byte silent.

**Storm avoided:** it aggregates `GROUP BY bucket, table` with `count(*)` (**rows** = volume) and `count(DISTINCT detail)` (**faults** = what to fix), plus `MIN/MAX(seen_at)` to say whether a fault is *still happening*. Output is bounded by distinct pairs, not by clue count; `--details=0` prints counts alone.

**Bonus finding, measured by being wrong:** the first run of my own test had the **ledger insert itself raise an FK**, because `2026_10_04_000700` puts a tenant FK on `tf_ingest_clues` too. On the bus path `recordClues()` catches exactly that and logs *"the ingest clue ledger could not be written"* (`:503`) — so the signal meant to make integrity failures visible **fails silently on precisely the hosts whose integrity is already broken**. Fixture fixed, assertions kept.

## 3. Gate output

```
OK (3 tests, 18 assertions)
```
- `test_an_fk_clue_is_reported_to_an_operator_and_fails_the_command` — real orphan `tf_messages_media`, `PRAGMA foreign_keys=ON` **asserted on**, real shipped composite FK → `inserted: 0` + non-empty `fkClues` → exit 1.
- `test_a_repeated_fault_is_reported_as_one_fault_not_a_row_per_page` — 6 rows vs 3 distinct faults.
- **CONTROL HALF** `test_a_clean_write_records_no_clue_and_the_command_is_silent` — parent present, child genuinely lands (`inserted: 1`), command prints *"no clue recorded"*, **exit 0**. Preconditions assert the row really is in the mirror, so the silence is not "quiet because broken".

RED was for the right reason: `CommandNotFoundException: The command "teleframe:clues" does not exist.` Two fixture faults I fixed rather than weakening anything.

## 4. How an operator SEES it

```
$ php artisan teleframe:clues --account=42
+---------------+-------------------+------+--------+---------------------+---------------------+
| bucket        | table             | rows | faults | first seen          | last seen           |
+---------------+-------------------+------+--------+---------------------+---------------------+
| fkClues       | tf_messages_media | 5    | 2      | 2026-10-05 13:09:13 | 2026-10-05 13:09:13 |
| unmappedClues | tf_messages_media | 1    | 1      | 2026-10-05 13:09:13 | 2026-10-05 13:09:13 |
+---------------+-------------------+------+--------+---------------------+---------------------+
  fkClues / tf_messages_media: tf_messages_media: FK constraint failed — SQLSTATE[23000]…
3 faults across 2 buckets from 6 ledger rows — facts the mirror did NOT store.
$ echo $?
1
```
Exit 1 makes it cron/deploy-gate-able. Options: `{account?}`, `--since=Y-m-d`, `--details=N`. Raw query also works: `select bucket, table, count(*), count(distinct detail) from tf_ingest_clues group by 1,2;`

## 5. Existing behaviour changed

**None.** No log line, event, row, migration, config key or existing command altered. `MirrorFactWriter` diff is **empty** — the catch is untouched, as is `inserted`, `placeRow()` and all four buckets. The only touch to shared code is **two lines** in the provider: one `use` and one entry in the existing `commands([...])`.

## 6. `git status --short` (mine only)

```
 M src/Laravel/Providers/TeleframeServiceProvider.php
?? src/Laravel/Console/CluesCommand.php
?? tests/Schema/Mirror/CluedFactIsObservableTest.php
```
Not committed, per contract. Also note: sibling lanes are editing this worktree **now** (`UpdateIngestor.php`, `EndpointCoverage.php`, `tests/Ingest/*`) — the provider is a shared file, so the integrator should take my 2-line hunk cleanly.

## Verification run
`phpunit tests/Schema/Mirror/CluedFactIsObservableTest.php` **OK (3 tests, 18 assertions)** · `tests/Console` **OK (95 tests, 491 assertions)** · `phpstan --level=5` on the new file **No errors** · `scan-credentials.php` **exit 0, 5292 files, object set COMPLETE** · `standalone-smoke.php` **exit 0** · zero regex in the new file.

**Two named failures in `tests/Schema/Mirror`, both NOT mine:** `MirrorRelationPlanPrefersParentPositionTest::test_the_gate_still_reports_the_relations_that_really_are_missing` asserts `count($plan->singleParent()) > 0` — the anti-rot non-vacuity half, now empty because the 7 FK lanes closed the gap it was pinning; and `ResolvedColumnsMatchShippedDdlTest` (36 vs 37 catalogued tables) — schema drift from concurrent sibling edits. Neither touches the command registry. I left both alone: they are another lane's gates and my contract forbids it.
