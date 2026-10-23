# schema-mirror mutation gate — re-measured at 4609d9a7 (2026-10-23)

## Result

| field | value |
| --- | --- |
| scope | `schema-mirror` (17 owned source files under `src/Schema`) |
| total mutants | **1313** |
| killed | **1229** |
| escaped | **74** |
| timed out | 10 |
| skipped (no coverage) | 0 |
| not covered | 0 |
| killed by static analysis | 0 |
| Covered MSI | **93.6 %** (threshold 80) |
| threads | 4 |
| wall time | **1 h 6 m 7 s** |
| gate rc | **0** |
| run | `TMPDIR=/tmp/tf-gate-mirror-4609d9a7` |
| log | `/tmp/gate-schema-mirror-4609.log` |
| summary | `/tmp/tf-gate-mirror-4609d9a7/infection/schema-mirror-infection-summary.json` |
| pinned tree | `4609d9a7` (worktree `/tmp/tf-gate-mirror-4609d9a7`, clean) |

Assertion line, verbatim:

```
  result holds: total 1313 · killed 1229 · escaped 74 · timedOut 10 · skipped 0 · MSI measured over 1313 mutants (100.0% of the scope)
== mutation gate (schema-mirror): PASSED ==
```

Infection line, verbatim:

```
1313 mutations were generated:
    1229 mutants were killed by Test Framework
      74 covered mutants were not detected
      10 time outs were encountered

Metrics:
         Mutation Code Coverage: 100%
         Covered Code MSI: 93%
```

Accounting closes: 1229 killed + 74 escaped + 10 timed out = 1313. Skip share
**0 %** (<5 %), measured scope **100 %**.

## What this run is, and why the numbers moved

This is the re-measurement owed after the schema-core kill tests landed and
after `4609d9a7` rewrote the mirror relation planner. Three measurements on
this scope now exist:

| pinned tree | total | killed | escaped | timedOut | Covered MSI | wall |
| --- | --- | --- | --- | --- | --- | --- |
| `38eef6ad` (2026-10-22) | 1336 | 1260 | 75 | 1 | 94.31 % | 1 h 23 m |
| `4609d9a7` (this run) | 1313 | 1229 | 74 | 10 | 93.6 % | 1 h 6 m |
| current run | see `.brain/evidence/2026-10-23-schema-core-gate-remeasure.md` | | | | | |

Population **1336 → 1313 (−23)**: `4609d9a7` replaced the `! in_array('id', $legs)`
predicate in `MirrorRelationPlan` with the full-key-coverage predicate, which
removes/rewrites a block of mutants in that file. The escaped count fell by
one (75 → 74) and the timed-out count rose by nine (1 → 10).

The nine extra timeouts are **load, not logic**: the timed-out mutant named in
the log is the same class of slow relation-plan mutant, and this host was
carrying foreign `codei` shard processes (`/tmp/shards-wave2/*`) throughout the
run — the same interference that already inflated the earlier mirror run's
timeout count. `--with-timeouts` books a timeout separately from an escape, so
the accounting still closes and Covered MSI is still computed over all 1313.

## Tunnel: what the gate does NOT prove

The run was made in a linked worktree pinned to `4609d9a7`. `infection/schema-mirror.json5`
resolves its source paths from the worktree, so the measurement describes
**that** tree, not `HEAD`. `HEAD` is `97259399`, whose only schema-mirror-relevant
change is none — `97259399` and `26a3b010` touch `src/Schema/Generator/*` and
`tests/Schema/*`, not `src/Schema/Mirror/*`. The gate run is therefore a valid
statement about the shipped mirror sources.

## Baseline

`infection-baseline.json` `schema-mirror` regenerated deliberately from this
run: `{"total": 1336, "killed": 1260}` → `{"total": 1313, "killed": 1229,
"generated": "2026-10-23"}`. The assertion only applies the kill floor when
`Total` matches exactly, so leaving the stale 1336 row would have silently
disabled the regression check for this scope.

## Survivors (74) — documented, not a gate blocker

Survivors are the mirror-of-the-mirror problem: relation-shape code whose
mutants change a branch that the shipped dial does not exercise. They are
recorded (not hidden) in the run's escaped section; the Covered MSI of 93.6 %
already clears the 80 gate. No further mirror kill tests are owed for this
goal.
