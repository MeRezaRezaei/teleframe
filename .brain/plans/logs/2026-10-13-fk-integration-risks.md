# PLAN LOG — RISKS: Requirements 4 & 5

**Plan:** `.brain/plans/2026-10-13-fk-integration-and-hard-failure.md`
**Companion logs:** `…-summary.md` · `…-changelog.md` · `…-considerations.md`

Risks are stored **separately from the summary on purpose.** A summary that carries its own
risks is a summary that minimises them, and the stage that has to verify this work cannot
find a risk that was buried in a paragraph of achievement.

---

## R-1 — The executing agent trusts the plan's figures instead of re-deriving them

**Severity: HIGH · Likelihood: HIGH**

The plan states `unconstrained = 0`, `soft = 0`, `61 migrations`, `7 of 11 MySQL gates`.
Every one was measured at HEAD `14c7c370` **today**. By the time this plan is executed the
tree will have moved, and one of them will be wrong — most likely the migration count, since
it changes with every family work.

**Consequence if unhandled:** the agent "confirms" a stale number, closes the task, and a red
gate survives. That is the exact failure this repository has been bitten by: D-013 recorded
two commit messages asserting things their own diffs did not do.

**Mitigation, already in the plan:** every task's Step 1 is a *re-derivation* whose expected
result is stated as *"if it differs, stop and report"* rather than *"it must match."*
Task 0 Step 1 says exactly that: **"If it is green, stop and report — the pin moved."**

**Residual:** the four MySQL families cannot be re-derived locally at all (see R-3).

---

## R-2 — A read-only lane wrote to a tracked file

**Severity: MEDIUM · Likelihood: CONFIRMED (it happened)**

The MEASUREMENT lane ran `php bin/generate-relation-graph.php` despite read-only scope. It
left `docs/schema/mirror-relation-graph.md` dirty in a tree that was clean when the lanes
started. Any *other* lane measuring a baseline concurrently would have measured a moving
target and reported a number that belonged to neither state.

**Consequence if unhandled:** a baseline measured against a tree another lane mutated is not
a measurement, it is a coincidence. D-012 exists because regenerating a generated file in a
dirty tree committed another lane's unfinished work inside a file nobody reads.

**Mitigation:** Task 1 Step 1 makes `git status --short` a hard precondition and names the
park-and-restore procedure. The dirty file is the *output* of the generator, not another
lane's work, so it is discardable — but the executing agent must confirm that itself rather
than assume it.

**Residual:** if a parallel lane is active during Task 1, parking its work with `git stash`
is still a race. Run Task 1 alone.

---

## R-3 — The four MySQL proofs are written but cannot be proven here

**Severity: HIGH · Likelihood: CERTAIN**

`TELEFRAME_MYSQL` and `TELEFRAME_MYSQL_DATABASE` are both unset on this machine (measured).
Every class in `tests/MySql` therefore skips at `setUp()`. The agent will write four test
files whose green/red is *unobservable locally*.

**Consequence if unhandled:** the agent runs them, sees `OK, but some tests were skipped`,
and reports obligation 5 closed. **That is a fabricated proof** — precisely the "reports
success, did nothing" class closed in the console work earlier this cycle.

**Mitigation:** the plan's Task 4 Step 3 mandates `CI running (run <id>) — watcher pending`
and forbids reporting green. The plan's own summary log repeats it under "honest limits".

**Residual, and it is the real one:** the tests are only proven when `db-tracks.yml`'s
`mysql-tests` job runs them. Last observed run of that job: **success** — but it predates
these four files. **Nobody has run them at all yet.**

---

## R-4 — The 8 polymorphic + 1 sibling relations cannot be closed without a key change

**Severity: MEDIUM · Likelihood: MODERATE**

71 tables carry a `{base}_type` + `{base}_id` pair. One foreign key cannot branch on a type
integer. The plan refuses the obvious fix: **D-021 rejected the `tf_peers` registry**, and a
registry that is never populated turns every existing join into an FK violation — the database
stops accepting real Telegram data, the opposite of the operator's goal.

**Consequence if unhandled:** an agent reads "make it FK-integrated", builds the registry,
and breaks ingest. D-021's own words: *"A registry that is never populated turns every
existing join into an FK violation."* Task 2 Step 3 makes reading D-021 part of the task.

**Mitigation:** Task 2 writes **no migration at all**. It names the relations and their
mechanical reasons, then records the outcome as a decision.

**Residual:** this is a genuine open design question, not work. It needs the operator if it
needs anything — and per the plan's own rules it is *flagged*, not solved.

---

## R-5 — A key change sneaks in through "tidying"

**Severity: HIGH · Likelihood: LOW but catastrophic**

The operator's rule, verbatim: *"never widen a primary key to make a constraint fit, because a
widened parent with unwidened children produces children whose `id` resolves to no parent
row, which is a NEW inconsistency."*

D-020 rejected **both** directions for the 6 `tf_dialog_filters` refusals. D-023 generalises
it: *"change it only in the direction that cannot orphan, and prove by enumeration that no
narrower reference exists."*

**Consequence if unhandled:** a new inconsistency is introduced into a schema that currently
has zero unconstrained single-parent relations — trading a *recorded, honest gap* for an
*unrecorded, silent one*. D-020: *"A false-negative integrity claim is worse than a recorded,
honest gap."*

**Mitigation:** the rule is quoted verbatim in the plan, twice, with its file:line citation.
Task 2 Step 4 requires the outcome be written to `.brain/decisions.md` with a falsifier.

**Residual:** none, if the rule is followed. That is the point of quoting it rather than
paraphrasing it.

---

## R-6 — `COMPOSER_PROCESS_TIMEOUT` / shard pressure from four new test files

**Severity: LOW · Likelihood: LOW**

Four new `tests/MySql` classes. The sharded suite's partition is a **declared, checked list**
(`ci/phpunit-shards.json`, proven by `bin/verify-shard-partition.php`), and `tests/MySql` is
already in `owned_elsewhere` — it belongs to the `mysql-tests` job, not to a shard.

**Consequence if unhandled:** none from the shards. But if anyone later moves `tests/MySql`
into a shard, the partition gate goes red with "the shard partition is BROKEN" — the failure
mode this cycle already fixed once, for six files.

**Mitigation:** no action needed now. Recorded so the next agent does not "helpfully" add
them to a shard.

**Residual:** `bin/verify-shard-partition.php` should be run once after the files land, as a
cheap confirmation nothing moved. It takes seconds.

---

## R-7 — The plan's relation count came from a throwaway script

**Severity: LOW · Likelihood: CERTAIN**

`singleParent 198 · polymorphic 8 · unconstrained 0 · sibling 1` was produced by a lane's
bootstrap mirroring `bin/generate-relation-graph.php`, not by a shipped generator. It
**agrees** with the graph on the two numbers that matter (`unconstrained = 0`, `soft = 0`),
which is why it is quoted at all.

**Consequence if unhandled:** a figure from a non-shipped script enters a durable document
and is cited later as if it came from the shipped tool.

**Mitigation:** the summary log names this under "honest limits" and says it should be
re-derived before it is quoted durably. It is **not** used as a completion criterion.

**Residual:** if it is later found wrong, the two `0`s are independently confirmed and the
plan's conclusions stand.