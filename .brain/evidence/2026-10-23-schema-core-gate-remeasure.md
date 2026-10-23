# schema-core mutation gate — re-measured after the kill tests and the dead-code removal (2026-10-23)

## Result

| field | value |
| --- | --- |
| scope | `schema-core` (`infection/schema-core.json5`, owned files under `src/Schema`) |
| total mutants | **2855** |
| killed | **2617** |
| escaped | **238** |
| timed out | 0 |
| skipped (no coverage) | 0 |
| not covered | 0 |
| killed by static analysis | 0 |
| Covered MSI | **91.66 %** (threshold 80) |
| threads | 4 |
| wall time | **27 m 12 s** |
| gate rc | **0** |
| run | `TMPDIR=/ott/devtmp/codeh/codeg-acp/397052-e84df37c/teleframe-infection-schema-core` |
| log | `/tmp/gate-schema-core-34b099b3.log` |
| summary | `infection/schema-core-infection-summary.json` |
| pinned tree | `34b099b3` (clean; the two pre-gate reds repaired in that commit) |

Assertion line, verbatim:

```
  result holds: total 2855 · killed 2617 · escaped 238 · timedOut 0 · skipped 0 · MSI measured over 2855 mutants (100.0% of the scope)
== mutation gate (schema-core): PASSED ==
```

Infection line, verbatim:

```
         Mutation Code Coverage: 100%
         Covered Code MSI: 91%
 ! [NOTE] The Covered Code MSI is 11.66% percentage points over the required
 !        Covered Code MSI. Consider increasing the required Covered Code MSI
```

Accounting closes: 2617 killed + 238 escaped = 2855. Skip share **0 %**
(<5 %), measured scope **100 %**.

## What moved since the first measurement

First measured green run (`.brain/evidence/2026-10-23-schema-core-gate.md`,
`e3527e27`): **2826 · 2444 killed · 382 escaped · 86.48 % · 34 m 13 s**.

| field | first | this run | delta |
| --- | --- | --- | --- |
| total | 2826 | **2855** | +29 |
| killed | 2444 | **2617** | +173 |
| escaped | 382 | **238** | **−144** |
| Covered MSI | 86.48 % | **91.66 %** | +5.18 pts |
| wall time | 34 m 13 s | **27 m 12 s** | −7 m (less load) |

Population +29 because the new `*KillsTest.php` files joined the covering suite
and infection now generates mutants in lines only they reach. Killed +173 is
the measured effect of:

- `26a3b010` — `DtoGeneratorKillsTest` (16 tests), `EventGeneratorKillsTest`
  (17), `CodeWriterKillsTest` (4), all red-proofed by hand mutation.
- `97259399` — deleted the dead `$ctorIds` block in `ModelGenerator`
  (3 unkillable mutants), and re-made `test_constructor_prefers_passed_catalog`
  shape-independent.
- `34b099b3` — repaired the two red tests the gate itself found (documented in
  `.brain/evidence/2026-10-23-schema-core-pre-gate-red.md`): the scalar-relation
  kill tests and the manifest pin.

`CodeWriter` now has **0** survivors (all 13 closed). `DtoGenerator` is down
105 → 16 and `EventGenerator` 67 → 8. `HorizontalEntityRelations` shows 27
survivors now, up from 7, because the repaired tests exercise only the two
scalar flags on a synthetic fixture; the mutants there are back on the open
list rather than silently dropped.

## Survivors (238) — extracted to a fresh dossier

```bash
python3 bin/mutation-escaped-by-file.py infection/schema-core-infection.log \
  --source src/Schema --out /tmp/mutation-worktree/schema-core-2026-10-23-r2
```

| file | surviving |
| --- | --- |
| `Generator/SchemaRegenerator.php` | 36 |
| `Generator/ModelGenerator.php` | 33 |
| `Generator/HorizontalEntityRelations.php` | 27 |
| `WireSchemaCoverage.php` | 22 |
| `Generator/DtoGenerator.php` | 16 |
| `Generator/TlParser.php` | 16 |
| `Generator/TeleframeSchemeLoader.php` | 14 |
| `Generator/EventGenerator.php` | 8 |
| `Generator/ValidatorGenerator.php` | 8 |
| `Generator/FactoryGenerator.php` | 6 |
| `Generator/Naming.php` | 6 |
| `Generator/RequestGenerator.php` | 5 |
| `Generator/Model/TlParam.php` | 5 |
| `SchemaArtifacts.php` | 3 |
| `Generator/Model/TlConstructor.php` | 2 |
| `Generator/Model/TlMethod.php` | 2 |
| `Generator/Manifest.php` | 1 |
| `Generator/MigrationGenerator.php` | 1 |
| `Generator/Model/TlType.php` | 1 |

These are recorded, not hidden: the gate's job was a number measured over the
whole scope with no skips, and 91.66 % clears the 80 threshold.

## Baseline

`infection-baseline.json` `schema-core` regenerated deliberately from this run:
`{"total": 2826, "killed": 2444}` → `{"total": 2855, "killed": 2617,
"generated": "2026-10-23"}`. The assertion applies the kill floor only when
`Total` matches exactly; leaving the stale row would silently disable the
regression check.
