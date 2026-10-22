# schema-mirror mutation gate — measured green (2026-10-22)

## Result

| field | value |
| --- | --- |
| scope | `schema-mirror` (17 owned source files under `src/Schema`) |
| total mutants | 1311 |
| killed | 1122 |
| escaped | 188 |
| timed out | 1 |
| skipped | 0 |
| not covered | 0 |
| Mutation Code Coverage | 100% |
| Covered Code MSI | **85%** (threshold 80) |
| threads | 4 |
| wall time | 1h 01m 43s |
| gate rc | **0** |
| date | 2026-10-22 19:51:53 UTC |
| commit (baseline) | `b194c589` |

Assertion line, verbatim:

```
  result holds: total 1311 · killed 1122 · escaped 188 · timedOut 1 · skipped 0 · MSI measured over 1311 mutants (100.0% of the scope)
== mutation gate (schema-mirror): PASSED ==
```

Population grew from the 1252-mutant measurement because the focused + kill tests
committed in `594c2834` cover code the earlier suite never reached; mutants in that
code were previously excluded as not covered.

## Why the two earlier attempts produced no result

Neither failure was a test or schema defect.

1. **17:57 run** was stopped manually at 18:10:36 because the 3h harness cap left
   too little margin over the projected duration; the cap was raised to 6h.
2. **18:10 run** died at ~mutant 215 with
   `Could not find the XML coverage file ".../coverage-xml/Mirror/MirrorShape.php.xml" listed in ".../coverage-xml/index.xml"`.
   `coverage-xml/` had vanished mid-run while per-mutant artifacts survived.
   Root cause: two launches stamped `18:10:36` each derived the SAME
   `${TMPDIR}/teleframe-infection-schema-mirror`, and every run starts with
   `rm -rf "$TMPDIR"` — so one run deleted the other's live coverage index.
   `/tmp` and `/ott` are also the same nvme device, so retrying in the system temp
   reproduced the same state.

## Fix that produced the green run

A unique temp dir per run on a different device:

```
TMPDIR=/var/tmp/tf-gate-schema-mirror-20261022T185009
```

(`/var/tmp` is on `/dev/md2`, 20.7M free inodes, separate from the `/tmp`+`/ott`
nvme.) `coverage-xml/index.xml` was verified present at 6 minutes, past the old
crash point (~215 mutants), at 300/500/950 mutants, and at completion. Launcher:
`/tmp/gate-run2.sh`. No retry in the system temp is needed or useful.

## Survivors (documented, not a gate blocker)

Extracted with `bin/mutation-escaped-by-file.py` to
`/tmp/mutation-worktree/schema-mirror-2026-10-22` (189 written; the timed-out
mutant is logged with the escaped set):

| file | survivors |
| --- | --- |
| `Mirror/MirrorTableResolver.php` | 60 |
| `Mirror/MirrorCatalog.php` | 53 |
| `Eloquent/PinsDeclaredForeignKeyLegs.php` | 28 |
| `Mirror/MirrorRelationPlan.php` | 25 |
| `Mirror/EndpointCoverage.php` | 13 |
| `Mirror/MirrorFactDecomposer.php` | 10 |

## Suite wall-clock: measured, no interaction (2026-10-23)

The 509-test `tests/Schema/Mirror` run takes 14m49s. Earlier notes suspected an
ordering interaction because each `*KillsTest.php` file runs in 0-5s. That
premise was wrong — those are the six new files only. Measured from
`--log-junit`: **509 testcases, sum of per-test times 893.3s (14m53s)**, i.e.
the wall clock IS the sum. No shared-state slowdown exists to fix.

Cost is per-method full migration-capsule boot inside the FK/relation classes:

| class | tests | seconds |
| --- | --- | --- |
| `UpdateDifferencesMiscFamilyForeignKeyTest` | 20 | 118.2 |
| `TfDialogFiltersFamilyForeignKeyTest` | 12 | 95.8 |
| `TenantAccountForeignKeyTest` | 14 | 75.3 |
| `TfDialogFiltersIdWidenTest` | 12 | 68.6 |
| `TfMessagesFamilyForeignKeyTest` | 9 | 67.5 |

The mutation slice is not affected: its per-mutant runs select tests from
coverage, and the gate measured 1h01m43s. Recorded as a suite-cost note, not a
gate blocker; a boot-once refactor of ~40 classes would be its own mission.
