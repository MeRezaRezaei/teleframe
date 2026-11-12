You are a CI WATCHER for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. Your ONLY job is to watch the pipeline for the most recent push to `main` and report. Do not fix anything. Do not edit any file. Do NOT run any `git` command — the worktree is shared and another agent may be coding in it.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it. Keep every command well under 100 seconds.

THE PUSH: commit cd39399c "a redelivered update was a dead letter, not a duplicate row". Find its pipeline BY SHA (it will be 578 or later; 577 and earlier are settled and NOT yours):
  cd /home/me/Documents/projects/teleframe
  export GITLAB_HOST=gitlab.pubg-sell.ir
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>/jobs"
  timeout -k 5 60 glab ci status
For a failing job id J: timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs/J/trace"

SIX JOBS must ALL be `success`: `verify:8.3`, `verify:8.4`, `pg` (pg-tests), `host-install`, `regen` (regen-idempotence), `guard` (credential-guard).

HIGHEST-RISK AREA — watch these specifically, because a regression here corrupts data rather than failing loudly:
- `src/Schema/Mirror/MirrorFactWriter.php` — the write changed from a bare `insert()` to `updateOrInsert` where a table has key columns, and STAYS a bare insert where it has none (an upsert keyed on nothing would update every row in the table). **The danger to watch for is the opposite failure from the obvious one: a row that should be left alone being updated, i.e. an upsert that converges on something it should not.** A silent over-write on a real engine is exactly what `pg-tests` exists to catch.
- `src/Laravel/MirrorIngesterFactory.php` and `src/Teleframe/Ingest/MirrorChunkSync.php` — both now open a transaction at the entry level, and the connection is resolved ONCE and shared between the transaction and the writes. That last detail is load-bearing: a transaction opened on a different connection than its writes is a silent no-op that looks like a fix. If a test goes red around transaction behaviour, look there first.
- `src/Teleframe/Bus/IngestConsumer.php` — a comment claiming "ingestion is idempotent by message id" was corrected. Comments do not fail tests, so this is context, not a risk.
- `tests/Ingest/MirrorRedeliveryTest.php` — new, 3 tests: same fact twice does not raise or duplicate; an EDITED fact delivered second corrects the row; a fault injected on a child table commits nothing (the parent count must be zero). The third is the atomicity proof and the one most worth seeing green.
- NO migration was added, so the migration-count ratchets should be unmoved at 32 and `regen-idempotence` should print the known-good manifest hash `aef6e07cc498` with `0 tables`.

DISTINGUISH SUBSTANCE FROM INFRASTRUCTURE. An earlier pipeline (556) failed with a runner-side `TLS connect error ... unexpected eof while reading` at git clone, exit code 128 — infrastructure, not code, which skipped two downstream jobs. A TLS/clone/502/network error is INFRASTRUCTURE; a failed test, a phpstan error, or a regen diff is SUBSTANCE. Say which, every time. The shared baremetal runner is shared with another project, so several minutes with no job attached is normal; recent runs waited anywhere from 30s to ~13 minutes.

POLLING: every 45-60 seconds, each poll behind its own timeout. Verify jobs have recently taken 384-401s, so budget ~15-20 minutes. No tight loop. MAXIMUM 45 polls; if unfinished, report state and pending jobs, then stop.

REPORT BACK:
1. The pipeline id for sha cd39399c and its final state.
2. A per-job table: job name, state, duration.
3. If ANY job failed: job name, verbatim log excerpt, failing test name, file:line, and your SUBSTANCE/INFRASTRUCTURE verdict.
4. Explicitly answer whether `pg-tests` passed — the upsert and the transaction both behave differently on Postgres than on sqlite, and that job is the only real-engine evidence.
5. Explicitly answer whether `regen-idempotence` passed and what manifest hash it printed.
6. If all six green, say so plainly with the pipeline id as evidence, and report the verify-lane test/assertion counts and how they compare to pipeline 577's 3717 tests / 42102 assertions.
7. If a pipeline exists but no runner picked up its jobs for more than ~15 minutes, say so plainly and report the runner's state. A transient `HTTP 502` from the glab API is known on this host; retry rather than reporting it as a job failure.

I'll start by finding the pipeline for that SHA.

Pipeline **749** for sha `cd39399c`, currently `running`. Polling jobs.

Runner attached; verify jobs running.

Both verify jobs failed; downstream skipped. Fetching traces.

## CI WATCHER REPORT — pipeline 749 (sha `cd39399c`)

**1. Pipeline:** id **749**, `ref=main`, final state **failed**. Created 12:03:03Z, finished ~12:07:49Z (~4m46s).

**2. Per-job table**

| id | job | state | duration |
|---|---|---|---|
| 2082 | `credential-guard` | **success** | 14.2s |
| 2083 | `verify:8.3` | **failed** | 268.8s |
| 2084 | `verify:8.4` | **failed** | 269.5s |
| 2085 | `regen-idempotence` | skipped (upstream failure) | — |
| 2086 | `host-install` | skipped (upstream failure) | — |
| 2087 | `pg-tests` | skipped (upstream failure) | — |

Runner was healthy — `pubg-sell baremetal (php+node, /var/www deploys)` picked up all jobs within seconds. No TLS/clone/502 trouble; nothing infrastructure-side.

**3. Failure — identical in both verify jobs, one test**

```
MeRezaRezaei\Teleframe\Tests\Mirror\UnmappedMirrorFieldIsAModellingGapTest::test_a_real_constraint_violation_on_a_modelled_column_still_throws
a duplicate-key violation must still throw

/builds/MeRezaRezaei/teleframe/tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php:163

Tests: 3720, Assertions: 42110, Failures: 1, Skipped: 60.
Time: 03:33.737, Memory: 298.50 MB
Script phpunit handling the test event returned with error code 1
```

**Verdict: SUBSTANCE.** A real assertion failure in a mirror test, reproducing identically on PHP 8.3 and 8.4, not infra.

**Read of it, given the push's subject:** this is a direct collision with the `insert()` → `updateOrInsert` change. The test asserts a duplicate-key violation on a modelled column still throws; an upsert deliberately converts that duplicate insert into an update, so the expected throw disappears. It is exactly the "row that should be left alone being updated" class you flagged — though here it shows as a loud assertion, not silence. Almost certainly the test's expectation needs updating to match the new intended upsert semantics rather than the code being wrong, but that is a call for the coding agent, not me.

**4. `pg-tests`: DID NOT PASS — it was `skipped`, never ran.** So there is **zero real-engine evidence** for either the `MirrorFactWriter` upsert or the `MirrorIngesterFactory`/`MirrorChunkSync` transaction-on-a-shared-connection change. The entire highest-risk area of this push is unverified on Postgres. Note also `pg-tests` is where the atomicity proof (`tests/Ingest/MirrorRedeliveryTest.php`, fault-on-child-table ⇒ parent count zero) would have real meaning — it did not execute.

**5. `regen-idempotence`: DID NOT PASS — skipped.** No manifest hash was printed, so `aef6e07cc498` / `0 tables` is unconfirmed for this commit. Migration ratchet at 32 likewise unconfirmed.

**6/7.** Not applicable — six green is not the case. Pipeline finished (not stalled), so no pending-job watch needed.

**Counts vs 577:** 3720 tests / 42110 assertions, against 577's 3717 / 42102 — exactly +3 tests / +8 assertions, matching the 3 new `MirrorRedeliveryTest` cases. Notably `MirrorRedeliveryTest` itself **passed** on sqlite in both lanes; the sole failure is `UnmappedMirrorFieldIsAModellingGapTest`.

**Net:** one substantive regression in mirror upsert semantics, blocking 4 of 6 jobs including both the Postgres and regen gates. Recommend the coding agent reconcile `UnmappedMirrorFieldIsAModellingGapTest.php:163` with the intended `updateOrInsert` behaviour before anything else, since until verify goes green the Postgres evidence for this push cannot be obtained.
