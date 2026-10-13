# PLAN — G1: make the fidelity gate capable of failing

**Date:** 2026-10-13 · **Stage:** PLAN (rung 4) · **Goal:** `G1` from `.brain/plans/goals-index.md`
**Companion logs:** `.brain/plans/logs/2026-10-13-g1-fidelity-gate-summary.md` · `…-changelog.md` · `…-risks.md` · `…-considerations.md`

---

## WHY THIS PLAN IS ABOUT VACUITY, NOT ABOUT NEW CHECKS

`G1` is written as *"the fidelity invariant proven on MySQL, not SQLite"*. **The MySQL run
already exists and already passes in CI.** `.github/workflows/fidelity-audit.yml:417-431`
runs `php bin/audit-fidelity.php --engine=mysql --check` against a `mysql:8.4` service, and
the last observed run of that job was **success**.

So G1 as written is done. But it is done *by a gate that cannot fail*, and this plan is the
one that says so. Four read-only lanes measured the auditor; the findings below are
**file:line, verbatim**, not inferred.

**The operator's own doctrine, from the verbatim this gate encodes** —
`.brain/verbatim/2026-10-05-notes.md:25682`:

> *"what ever comes to the system cant be a surprise of realational data but we have all of
> them in advance"*

A gate that exits 0 because it iterated nothing is exactly that surprise.

---

## THE DEFECTS — ordered by how badly each can lie

### D-1 — `COPYING-GAP` never affects the exit code

`bin/audit-fidelity.php:2402`:
```php
exit($counts['UNEXPLAINED'] > 0 ? EXIT_DIVERGENCE : EXIT_CLEAN);
```
`COPYING-GAP` is not in that expression. The file's own header at `:64-65` calls it
**"A DEFECT AND IT IS THE DELIVERABLE."** A run with 500 COPYING-GAPs **exits 0**.

This is the single worst defect in the file: the thing the header names as *the* deliverable
is the one thing that cannot fail the build.

### D-2 — no non-vacuity guard on the foreign-key count

There **is** one for primary keys, `:1046-1053`:
```php
$keysRead = count(array_filter($schema['primaryKey'], static fn (array $k): bool => $k !== []));
if ($keysRead === 0) {
    fwrite(STDERR, "the audit read ZERO primary keys on the {$options['engine']} engine.\n" ...);
    exit(EXIT_USAGE);
}
```
**There is no equivalent for `foreignKeys`.** `foreign_keys` is counted into `measured` at
`:2084` and **never asserted non-zero**. And C1, C2, C5, C6 all iterate:
```php
foreach ($schema['foreignKeys'] as $fk)   // :1158, :1225, :1784, :1858
```
**An empty FK set makes all four vacuous, exits 0, and prints a clean seven-row table.**

### D-3 — nothing guards that the checks examined anything

No assertion anywhere that `C1['pairs']`, `C2['pairs']`, `C5['edges']`, `C6['edges']` is
`> 0`. Poison any of them to iterate nothing and you get zero findings and exit 0 —
**indistinguishable from a clean tree.**

### D-4 — `--scope` is never validated

`:167-175` accepts any string. `:1138-1140`:
```php
$inScope = static function (string $check) use ($options): bool {
    return $options['scope'] === [] || in_array($check, $options['scope'], true);
};
```
`--scope=c1` (lowercase) or `--scope=C1,C8` runs **nothing**; the second silently drops `C8`.
Both exit 0 and print the same seven-row table with no "in scope" indicator.

### D-5 — the drift test returns early when the engine is unreachable

`tests/Schema/FidelityAuditIsCurrentTest.php:667-671`:
```php
if ($fresh === null) {
    $this->driftIsOwnedByAGate($engine);

    return;
}
```
Combined with `:801-805` — *"This shard has no MySQL service and no `pdo_mysql` — measured:
`.github/workflows/verify-php.yml` … contains zero `services:` blocks, zero `pdo_mysql`, and
no occurrence of the string `mysql` at all"* (confirmed: `grep -cE "mysql|pdo_mysql|services:"
.github/workflows/verify-php.yml` → `0`) — **the sharded suite's copy of this gate can never
run the engine that makes it meaningful.** It degrades to a no-op.

### D-6 — `--no-write`, the command in G1's own acceptance line, checks nothing

`:2384-2400`:
```php
if ($options['write'] || $options['check']) {
```
`--no-write` sets `$write = false` and never sets `check`, so **the entire block is skipped**.
The acceptance command in the goals index —
`timeout -k 5 120 php bin/audit-fidelity.php --no-write … → EXIT=0` — **prints a report and
checks nothing about the committed `docs/schema/fidelity-audit.md`.** Only `--check` compares
(`:2389-2394`).

### D-7 — two null-width comparisons silently pass

`:1183-1186`:
```php
if ($childWidth === null || $parentWidth === null) {
    if ($childWidth === $parentWidth) {
        continue;
    }
```
When **both** legs are unmeasurable, `null === null` → `continue`, no finding. The tool's own
message at `:1193` says *"an unmeasurable leg is not a matching leg"* — **the code does the
opposite.**

`:1553`:
```php
$widthOk = $expect['width'] === null || $ours['width'] === null || $ours['width'] === $expect['width'];
```
`canonicalType()` only sets a width on MySQL (`:287-295`). **On SQLite a TL `long` against
our `int` passes silently** — and D-024's two worst defects were exactly width/signedness
defects. `:1314-1326` records the same class already biting once: a `static function` closure
without `use` so `$tenantColumn`/`$schema` were undefined — *"Neither raised — PHP emits a
warning and carries on — so the effect was not a crash but a SILENTLY DISABLED RULE."*

### D-8 — a skipped key column is judged by nothing and counted by nothing

`:1502-1510`:
```php
$resolved = $resolveColumnParam($table, $column);
if ($structural($table, $column, $resolved)) {
    continue;                      // <-- skipped BEFORE it can be counted
}
if ($resolved === null) {
    $unattributed[] = $table.'.'.$column;
    continue;
}
```
`$structural()` returns `true` at `:1422-1424` for an unresolvable key column, so it is
skipped before reaching `$unattributed`. This directly contradicts the tool's own stated
design at `:1266-1271`:
> *"Columns with no derivable provenance are counted and LISTED (authority coverage), never
> silently passed: a column nobody can attribute to a wire field is a column nobody has
> checked against Telegram."*

### D-9 — the residual D-024 instance: an FK that auto-passes C5

`bin/audit-fidelity.php:1664-1675` — `declaredDescent()` returns `declared => true` from the
**resolver's own ancestry first**, and the TL below *"can only add to it"* — it is never
consulted to **contradict**. Any FK where the resolver happened to parent the child under the
same table **auto-passes C5 with no cross-check.**

### D-10 — the auditor drops and recreates the database

`:388-389` does `DROP DATABASE IF EXISTS` + `CREATE DATABASE` on `TELEFRAME_MYSQL_DATABASE`
(default `teleframe_fidelity`). **Two concurrent `--engine=mysql` runs on the same name destroy
each other's schema.** The verbatim records the identical hazard for the FK lanes:
*"nine sibling lanes run MySQL concurrently and `dropAndCreateMysqlDatabase()` drops whatever
name it is given."*

---

## THE TASKS

### Task 0 — Baseline, and the one command that must change

- [ ] **Step 1 — Confirm the tree is clean before touching a tool that writes and DROPs.**
  ```bash
  git status --short
  ```
  Anything non-empty is a **STOP**. The auditor rewrites `docs/schema/fidelity-audit.md`
  (`:2397`) and drops its database; on a dirty tree both are invisible.
- [ ] **Step 2 — Record the current baseline, verbatim, and keep it:**
  ```bash
  timeout -k 5 300 php bin/audit-fidelity.php --engine=mysql --no-write 2>&1 | tail -30
  ```
  Copy the whole summary line. **Expect `COPYING-GAP` to be present in the report and absent
  from the exit code** (D-1). That asymmetry is the thing you are fixing.
- [ ] **Step 3 — Run the SQLite form too, and note that C1 is `NOT MEASURABLE ON THIS ENGINE`.**
  ```bash
  timeout -k 5 300 php bin/audit-fidelity.php --no-write 2>&1 | tail -20
  ```
  A SQLite `COPYING-GAP=0` **closes nothing** — the engine cannot express width or signedness,
  and D-024's two worst defects were width/signedness defects.

### Task 1 — Make `COPYING-GAP` able to fail (D-1)

**Files:** `bin/audit-fidelity.php:2402`

- [ ] **Step 1 — Decide the policy and record it in `.brain/decisions.md` before coding.**
  Two honest options; **pick one, do not ship the tool half-changed**:
  - **(a)** `COPYING-GAP > 0` → `EXIT_DIVERGENCE`. Strictest; matches the header's own words.
  - **(b)** `COPYING-GAP > 0` → a **distinct non-zero exit**, leaving `EXIT_CLEAN` reserved for
    `UNEXPLAINED == 0`. Distinguishes "copying gap" from "unexplained", which are different
    failure kinds.

  **Recommendation: (b).** The two buckets mean different things and D-024 proved that acting
  on the wrong one moves the mirror *away* from Telegram. Collapsing them loses that.

- [ ] **Step 2 — Write the test FIRST, in `tests/Schema/FidelityAuditIsCurrentTest.php`,
  which already runs the tool as a subprocess (`:43-47`) and asserts **properties, not the
  tool's own tally.** Match that style.
  The test must inject a COPYING-GAP and prove the exit code is non-zero. The existing
  non-vacuity assertions to copy in shape: `:482` (C3/C4 `compared > 0`, poison-proven) and
  `:594` (a clean scope exits 0 **and** the same scope with an injected divergence exits 1 —
  both exit codes proven).
- [ ] **Step 3 — Prove the test bites:** run it against the pre-fix tool, watch it fail, then
  fix, then watch it pass. A gate never observed failing for the right reason is not a gate.

### Task 2 — Non-vacuity guards on every population (D-2, D-3)

**Files:** `bin/audit-fidelity.php` · `tests/Schema/FidelityAuditIsCurrentTest.php`

- [ ] **Step 1 — Add the FK guard beside the existing PK guard** (`:1046-1053`). Same shape,
  same `EXIT_USAGE`. Quote the existing PK guard in your commit message as the template.
- [ ] **Step 2 — Guard every check population is non-empty.** Assert
  `C1['pairs']`, `C2['pairs']`, `C5['edges']`, `C6['edges']` `> 0` — but **scope each one to
  its own check** so `--scope=C1` does not fail on C6's emptiness. An out-of-scope guard is
  a guard that fires on a run that was never supposed to measure that check.
- [ ] **Step 3 — Poison-prove each guard**, following the pattern already used at `:459-481`.
  The existing suite proves C3/C4's non-vacuity by injection; do the same for the FK guard and
  for each population count. Report both directions.

### Task 3 — Validate `--scope` (D-4)

- [ ] **Step 1 — Reject an unknown check name at parse time**, mirroring how `--engine` is
  validated at `:221-224`. `--scope=C1,C8` where `C8` does not exist must be a **usage error
  (exit 2)**, never a silently narrower run that exits 0.
- [ ] **Step 2 — Make the run say what it measured.** The seven-row table at `:2168-2175` has
  no "in scope" indicator. Add one, so a scoped run is visibly narrower rather than
  indistinguishable from a full one.
- [ ] **Step 3 — Test both:** valid scope runs only what was named **and says so**; invalid
  scope exits 2.

### Task 4 — Fix the two null-width silent passes (D-7)

- [ ] **Step 1 — `:1183-1186`.** `null === null` must **not** `continue`. Decide honestly:
  either an unmeasurable leg is a finding (`measurable: false`, already published by C1 at
  `:1157`) or it is an explicit non-comparison recorded as such. **Never let both-null pass
  silently** — that is the case the tool's own message at `:1193` forbids.
- [ ] **Step 2 — `:1553`.** `$ours['width'] === null` currently makes `widthOk` true. On
  SQLite that hides every width divergence, which is precisely D-024's defect class. Make an
  unknown width a **recorded non-comparison**, not a pass.
- [ ] **Step 3 — Prove both.** Add the injection test the suite already uses: force the width
  to be unmeasurable and show the finding/record appears.

### Task 5 — Close D-8 and D-9

- [ ] **Step 1 — D-8, `:1502-1510`.** Reorder so a structurally-skipped key column is still
  **counted** before it is skipped. This is the tool contradicting its own stated principle
  at `:1266-1271`.
- [ ] **Step 2 — D-9, `:1664-1675`.** Make the TL able to **contradict** the resolver's
  ancestry, not only add to it. An FK the resolver happens to have parented correctly must
  still be cross-checked against the `.tl` — otherwise C5's green is an artefact of the
  resolver agreeing with itself. This is the residual instance of D-024's exact shape.
- [ ] **Step 3 — Record both as a `.brain/decisions.md` entry** naming what changed and what
  would make it wrong.

### Task 6 — Give the auditor its own database per run (D-10)

- [ ] **Step 1 — Do not share a database name across concurrent runs.** Either derive a
  unique name per run (PID/random suffix) or take it from an explicit env var that CI sets
  uniquely. The verbatim's own rule for sibling MySQL lanes applies verbatim here.
- [ ] **Step 2 — Verify two concurrent runs do not collide**, with the real command, not by
  inspection.

### Task 7 — CI: prove the gate is required, and runs where it can measure

- [ ] **Step 1 — Do NOT add a new job.** `fidelity-audit.yml` already runs the MySQL audit.
  What is missing is the **non-vacuity** assertion on that job — that the run measured
  something. Add it to the existing job, not beside it.
- [ ] **Step 2 — Record the D-5 limit rather than pretending to fix it.** The sharded suite
  has no MySQL (`verify-php.yml` contains zero `services:`), and the drift test returns early
  at `:667-671`. **Either** move the drift assertion into `fidelity-audit.yml` where MySQL
  exists, **or** make the early return loud. An early return that reads as a pass is D-5.
- [ ] **Step 3 — Push and report `CI running (run <id>) — watcher pending`.** Then `gh` to
  watch. **Never report the audit green from a local run** — see Step 0's note that SQLite
  cannot measure width at all.

---

## COMPLETION CRITERIA — each with the command that proves it

1. `COPYING-GAP > 0` produces a non-zero exit. → inject one, run, show the code.
2. An empty `foreignKeys` set is a named failure, exactly like `$keysRead === 0`. → `:1046-1053` shape.
3. Every check population (`C1/C2/C5/C6`) is asserted non-empty, scoped to its own check. → poison each.
4. `--scope=BOGUS` exits 2; a valid scope prints what it measured. → Task 3.
5. Both null-width paths are fixed and poison-proven. → Task 4.
6. A structurally-skipped key column is counted. → Task 5.
7. Two concurrent `--engine=mysql` runs do not destroy each other. → Task 6.
8. `php bin/audit-fidelity.php --engine=mysql --check` exits 0 **and** `git status --porcelain
   -- docs/schema/fidelity-audit.md` is empty, in CI. → `fidelity-audit.yml:417-431` already
   asserts this; confirm it fires.
9. `timeout -k 5 120 php bin/scan-credentials.php` → exit 0.

## WHAT THIS PLAN DELIBERATELY DOES NOT DO

- **Does not add a fidelity check.** The instrument is rich enough (seven checks); it is
  **vacuous**, and adding an eighth check to a suite that cannot prove it ran is more
  decoration.
- **Does not re-decide D-024.** The audit's recommendations were verified against the engine
  in that decision. This plan fixes the *gates*, not the verdicts.
- **Does not run the MySQL audit locally.** `TELEFRAME_MYSQL` is unset here and the auditor
  `DROP`s its database; a local run is neither possible nor safe. **Task 0's SQLite run is for
  comparison only and proves nothing about width.**
- **Does not run the full suite locally** (`AGENTS.md`, D-036).
- **Does not touch `src/` at all.** Every defect here is in the instrument or its test. If you
  find a **schema** divergence while working, report it — do not fix it in this plan.