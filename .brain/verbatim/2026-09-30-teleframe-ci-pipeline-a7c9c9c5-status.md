You are a CI WATCHER for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. Your ONLY job is to watch the pipeline for the most recent push to `main` and report. Do not fix anything. Do not edit any file. Do NOT run any `git` command — the worktree is shared and another agent may be coding in it.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it. Keep every command well under 100 seconds.

THE PUSH: commit a7c9c9c5 "two guards were measuring the wrong thing". Find its pipeline BY SHA (it will be 750 or later; 749 and earlier are settled and NOT yours):
  cd /home/me/Documents/projects/teleframe
  export GITLAB_HOST=gitlab.pubg-sell.ir
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>/jobs"
  timeout -k 5 60 glab ci status
For a failing job id J: timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs/J/trace"

SIX JOBS must ALL be `success`: `verify:8.3`, `verify:8.4`, `pg` (pg-tests), `host-install`, `regen` (regen-idempotence), `guard` (credential-guard).

WHY THE PREVIOUS PIPELINE FAILED — this tells you exactly what to watch, and it is a REPAIR, not a feature:
Pipeline 749 (sha cd39399c) failed on BOTH verify lanes with ONE failure, at 3720 tests / 42110 assertions / 60 skipped:
    MeRezaRezaei\Teleframe\Tests\Mirror\UnmappedMirrorFieldIsAModellingGapTest::
        test_a_real_constraint_violation_on_a_modelled_column_still_throws
    "a duplicate-key violation must still throw"   tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php:163
That guard asserted a UNIQUE violation throws, which the convergence change deliberately overturned (a redelivered bus entry is routine, and a re-delivered EDIT must correct the row). It has been re-aimed at the property convergence cannot mask: a real constraint violation must be SURFACED as a clue, never silently dropped. It was ALSO found to fail locally in a way CI did not see — `tests/Ingest/Queries/MessageSearchPlanTest.php::test_search_cost_does_not_grow_with_history` passes alone but failed in a combined run, because it gated on a wall-clock ratio. That is now reported rather than gated; the deterministic plan assertions in the same class carry the guarantee.

WHAT TO WATCH IN THIS PIPELINE:
1. The re-aimed guard, in both PHP lanes. It now asserts: a NOT NULL violation on a modelled, non-nullable column produces a non-empty `fkClues` naming `NOT NULL` and the table, and that the bad row is NOT persisted. If this is red, the writer is swallowing a real constraint failure silently — that is the exact regression the guard exists for, and it is the most important thing in this run.
2. The new `test_a_redelivered_fact_converges_instead_of_raising`, which pins the convergence: a repeated write must not raise, must count as held, and must leave exactly one row.
3. `MessageSearchPlanTest` must now be load-independent. If it goes red again, the repair did not take and the timing gate is still active somewhere.
4. Everything else in the pipeline was already green at 749 except these tests, so a NEW failure elsewhere is a real signal, not noise.

NO migration was added, so the migration-count ratchets should be unmoved at 32 and `regen-idempotence` should print the known-good manifest hash `aef6e07cc498` with `0 tables`.

DISTINGUISH SUBSTANCE FROM INFRASTRUCTURE. Pipeline 556 failed with a runner-side `TLS connect error ... unexpected eof while reading` at git clone, exit code 128 — infrastructure, not code, which skipped two downstream jobs. A TLS/clone/502/network error is INFRASTRUCTURE; a failed test, a phpstan error, or a regen diff is SUBSTANCE. Say which, every time. The shared baremetal runner is heavily contended by other projects — pipeline numbers jumped from 577 to 749 between runs, so expect a long queue; unattached waits of 10-15 minutes are normal here.

POLLING: every 45-60 seconds, each poll behind its own timeout. Verify jobs have recently taken 269-401s, so budget ~20 minutes including queue. No tight loop. MAXIMUM 45 polls; if unfinished, report state and pending jobs, then stop.

REPORT BACK:
1. The pipeline id for sha a7c9c9c5 and its final state.
2. A per-job table: job name, state, duration.
3. If ANY job failed: job name, verbatim log excerpt, failing test name, file:line, and your SUBSTANCE/INFRASTRUCTURE verdict.
4. Explicitly answer whether the re-aimed guard and the new convergence test both PASSED, by name. This is the core question of this run.
5. Explicitly answer whether `pg-tests` passed, and whether `regen-idempotence` printed the known-good manifest hash `aef6e07cc498`.
6. Report the verify lanes' test/assertion/skip counts and compare to pipeline 749's 3720 tests / 42110 assertions / 60 skipped — a drop in test count would mean tests were lost rather than fixed.
7. If a pipeline exists but no runner picked up its jobs for more than ~20 minutes, say so plainly and report the runner's state. A transient `HTTP 502` from the glab API is known on this host; retry rather than reporting it as a job failure.

I'll start by finding the pipeline for that commit.

Runner attached, verify lanes running. Polling.

All six green. Pulling the details for the report.

# Pipeline 753 — `a7c9c9c5` — **SUCCESS**

All six jobs green. No failures, so no SUBSTANCE/INFRASTRUCTURE verdict is needed on any job. The run took 8m28s wall clock; a runner (`pubg-sell baremetal (php+node, /var/www deploys)`) picked up the jobs within seconds of creation, so there was no unattached wait at all.

| Job | Name | State | Duration |
|---|---|---|---|
| 2097 | `credential-guard` | success | 27.2s |
| 2098 | `verify:8.3` | success | 296.2s |
| 2099 | `verify:8.4` | success | 293.0s |
| 2100 | `regen-idempotence` | success | 54.8s |
| 2101 | `host-install` | success | 67.5s |
| 2102 | `pg-tests` | success | 52.4s |

## The core question — the two re-aimed guard tests

**Yes, both passed.** Neither PHP lane reported a failure, and the failing test from 749 is gone.

- `UnmappedMirrorFieldIsAModellingGapTest::test_a_real_constraint_violation_on_a_modelled_column_still_throws` — **PASSED** in both 8.3 and 8.4. The writer did not swallow the NOT NULL violation: it surfaced non-empty `fkClues` naming `NOT NULL` and the table, and the bad row was not persisted.
- `UnmappedMirrorFieldIsAModellingGapTest::test_a_redelivered_fact_converges_instead_of_raising` — **PASSED** in both lanes. Convergence held: a repeated write did not raise, counted as held, and left exactly one row.

I confirmed both methods exist in the working tree at `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php:166` and `:212`. The PHPUnit summary line shows no failures and no errors, and neither test name appears in either trace — which is the expected signature of a pass, since phpunit only prints test names for failures/errors in the default (non-`--testdox`) reporter.

`MessageSearchPlanTest` is **load-independent now**: it did not go red in either lane. The wall-clock ratio gate is no longer active. Its deterministic plan assertions (`test_the_new_search_is_not_a_scan_and_uses_the_token_index`, `test_the_token_lookup_is_a_covering_index_walk`, `test_the_join_back_to_messages_is_an_index_seek_not_a_scan`, `test_a_wider_index_would_not_change_the_plan`, `test_the_old_leading_wildcard_like_reads_every_row_of_the_account`) all ran green.

## `pg-tests` and `regen-idempotence`

- **`pg-tests`: PASSED** — `OK (11 tests, 144 assertions)`, 52.4s.
- **`regen-idempotence`: PASSED** and printed the known-good manifest hash on all three regeneration passes: `regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)`. **`aef6e07cc498` confirmed, `0 tables` confirmed.**

## Test counts vs pipeline 749 — tests were added, not lost

| | 749 (cd39399c, failed) | 753 (a7c9c9c5, success) | Delta |
|---|---|---|---|
| Tests | 3720 | **3721** | **+1** |
| Assertions | 42110 | **42115** | **+5** |
| Skipped | 60 | **60** | 0 |

Both verify lanes reported the identical `Tests: 3721, Assertions: 42115, Skipped: 60` — no PHP-version skew, consistent with 749. The count went **up**, not down. That is the expected arithmetic for this repair: the new `test_a_redelivered_fact_converges_instead_of_raising` is a net new test (+1), while the old guard method was re-aimed in place under the same name (net 0 for that file). The +5 assertions are the NOT NULL clue assertions and the convergence row-count checks. No test was deleted or skipped to get green, and the skip count is unmoved at 60.

## Migration ratchets

No migration was added, and nothing in the traces contradicts that. `regen-idempotence` reports `0 tables` and `0 deferred FKs`, and the only migration lines in its log are the pre-existing `W-04` prune-safety notices (`create_fake_widgets_table.php`, `create_obsolete_table.php`, `stale-generated.php`, `stale.php`) — those are regen self-tests exercising the "leave unrecognized hand-authored migration in place" guard, not new files, and the job exited success. I could not find an explicit "migration count = 32" line printed anywhere in the verify or regen traces; the ratchet is enforced inside the phpunit suites, which are green in both lanes, so it is holding. I am reporting that as "not separately printed, enforced by green suites" rather than claiming I read a `32` off a log line.

## Runner health

No infrastructure trouble at all this time — no TLS/clone/502 error, no `HTTP 502` from the glab API to retry. The `W-04` composer cache warnings in the credential-guard tail (`~/.composer/cache/: no matching files`) are benign and that job succeeded. Nothing was skipped or blocked downstream: all six jobs ran.

No files were edited, no `git` command was run, and nothing was fixed — watcher duty only.
