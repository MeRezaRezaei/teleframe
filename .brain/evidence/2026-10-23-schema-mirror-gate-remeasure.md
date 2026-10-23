# schema-mirror mutation gate — re-measured after the kill-test population change (2026-10-23)

## Result

| field | value |
| --- | --- |
| scope | `schema-mirror` (17 owned source files under `src/Schema`) |
| total mutants | **1336** |
| killed | **1260** |
| escaped | **75** |
| timed out | 1 |
| skipped (no coverage) | 0 |
| not covered | 0 |
| killed by static analysis | 0 |
| Covered MSI | **94.31 %** (threshold 80) |
| threads | 4 |
| wall time | **1 h 23 m 16 s** |
| gate rc | **0** |
| run | attempt 1, `TMPDIR=/var/tmp/tf-gate-schema-mirror-20261023T015843` |
| log | `/tmp/gate-schema-mirror.log` |
| pinned tree | `38eef6ad` (clean working tree for the whole run) |

Assertion line, verbatim:

```
  result holds: total 1336 · killed 1260 · escaped 75 · timedOut 1 · skipped 0 · MSI measured over 1336 mutants (100.0% of the scope)
== mutation gate (schema-mirror): PASSED ==
```

Infection line, verbatim:

```
         Covered Code MSI: 94%
 ! [NOTE] The Covered Code MSI is 14.31% percentage points over the required
 !        Covered Code MSI. Consider increasing the required Covered Code MSI
```

Accounting closes: 1260 killed + 75 escaped + 1 timed out = 1336. Skip share
**0 %** (<5 %), measured scope **100 %**.

## Why this run was owed

The previous green run (2026-10-22 19:51 UTC, 1311 mutants / 1122 killed /
85 %) predates `efe84791`, which added six `*KillsTest.php` files to the
mirror suite. Those files are covering tests for the mirror sources, so the
population and the kill count both move; a baseline measured before them is a
statement about a different suite. This run is the re-measurement.

Population **1311 → 1336** (+25), killed **1122 → 1260** (+138),
escaped **188 → 75** (−113), Covered MSI **85 % → 94.31 %**.

## Integration note

`38eef6ad` is a merge of `gitlab/main` (three upstream commits: verify-php
triage, rollup skip-owners, Cycle 30 check-mark). The merge touches
`src/Core/MTProto/Client.php`, `src/Laravel/config/teleframe.php`,
`tests/Config/*`, `phpunit.xml.dist`, `ci/*`, `bin/rollup-shard-reports.php`
and `.brain/*` — **nothing in `src/Schema` and nothing in `infection/*`**, so
the mirror scope is byte-identical to the pre-merge tree. The gate's initial
suite still ran green on the merged tree before the mutation phase began.

## Cost note (measured, not a blocker)

The run is slower than the 1 h 01 m measurement because the six kill-test files
joined the covering set for FK/relation mutants, whose tests boot a full
migration capsule per method. Observed rate: ~5 mutants/min for the first 200,
then ~47 mutants/min — the heavy mutants cluster at the start of the file
order. Total 1 h 23 m remains well inside the 6 h harness cap.

## Survivors (76) — documented, not a gate blocker

Extracted with:

```bash
python3 bin/mutation-escaped-by-file.py infection/schema-mirror-infection.log \
  --source src/Schema --out /tmp/mutation-worktree/schema-mirror-2026-10-23
```

| file | surviving |
| --- | --- |
| `Mirror/MirrorRelationPlan.php` | 19 |
| `Mirror/MirrorTableResolver.php` | 16 |
| `Mirror/MirrorCatalog.php` | 14 |
| `Eloquent/PinsDeclaredForeignKeyLegs.php` | 13 |
| `Mirror/EndpointCoverage.php` | 8 |
| `Mirror/MirrorFactDecomposer.php` | 6 |

(75 escaped + the single timed-out mutant is written with the escaped set.)

## Baseline

`infection-baseline.json` `schema-mirror` regenerated deliberately:
`{"total": 1311, "killed": 1122, "generated": "2026-10-22"}` →
`{"total": 1336, "killed": 1260, "generated": "2026-10-23"}`.
