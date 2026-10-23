# schema-core mutation gate — measured green (2026-10-23)

## Result

| field | value |
| --- | --- |
| scope | `schema-core` (`infection/schema-core.json5`, 30 owned files under `src/Schema`) |
| total mutants | **2826** |
| killed | **2444** |
| escaped | **382** |
| timed out | 0 |
| skipped (no coverage) | 0 |
| not covered | 0 |
| killed by static analysis | 0 |
| Covered MSI | **86.48 %** (threshold 80) |
| threads | 4 |
| wall time | **34 m 13 s** |
| gate rc | **0** |
| run | attempt 1, `TMPDIR=/var/tmp/tf-gate-schema-core-20261023T005749` |
| log | `/tmp/gate-schema-core.log` |
| commit (tests) | `e3527e27` |

Assertion line, verbatim:

```
  result holds: total 2826 · killed 2444 · escaped 382 · timedOut 0 · skipped 0 · MSI measured over 2826 mutants (100.0% of the scope)
== mutation gate (schema-core): PASSED ==
```

Infection line, verbatim:

```
         Covered Code MSI: 86%
 ! [NOTE] The Covered Code MSI is 6.48% percentage points over the required
 !        Covered Code MSI. Consider increasing the required Covered Code MSI
```

Accounting closes: 2444 killed + 382 escaped = 2826, skip share **0 %** (<5 %),
measured scope **100 %**. The number describes the whole scope, not a subset.

## Population 2690 → 2826

First measurement (`761dab3f`, `.brain/evidence/2026-10-23-schema-core-first-measurement.md`)
was **2690** mutants at **65.24 %**. The 18 committed `*KillsTest.php` files are
now inside `infection/schema-core/phpunit.xml`, so they cover code the earlier
suite never reached; Infection generates mutants there instead of excluding them
as not-covered. Population **+136**, killed **+689**, escaped **935 → 382**,
Covered MSI **65.24 % → 86.48 %**.

## Kill campaign — 18 test files, 3973 lines

One lane per surviving file, largest first, then fan-in verified scoped before a
file entered the shared suite:

| wave | file | tests | scoped total / killed / escaped |
| --- | --- | --- | --- |
| 1 | `SchemaRegeneratorKillsTest` | 20 | 81 / 45 / 36 documented |
| 1 | `TeleframeSchemeLoaderKillsTest` | 64 | 234 / 220 / 14 |
| 1 | `ValidatorGeneratorKillsTest` | 19 | 68 / 60 / 8 |
| 1 | `TlCanonKillsTest` | 19 | 87 / 87 / 0 |
| 1 | `ModelGeneratorKillsTest` | 16 | green (count not captured; lane respawn loop) |
| 1 | `TlParserKillsTest` | 39 | 17 escaped → 1 killed, 16 documented equivalents |
| 2 | `RequestGeneratorKillsTest` | 19 | 76 / 71 / 5 equivalent |
| 2 | `WireSchemaCoverageKillsTest` | 16 | 120 / 99 / 21 equivalent |
| 2 | `FactoryGeneratorKillsTest` | 22 | 124 / 119 / 5 |
| 2 | `HorizontalEntityRelationsKillsTest` | 43 | 225 / 121 / 104 |
| 2 | `TlParamKillsTest` | 29 | 158 / 153 / 5 |
| 2 | `MigrationGeneratorKillsTest` | 6 | 56 / 55 / 1 equivalent |
| 3 | `NamingKillsTest` | 14 | 87 / 82 / 5 equivalent |
| 3 | `SchemaArtifactsKillsTest` | 6 | 36 / 33 / 3 equivalent |
| 3 | `TlTypeKillsTest` | 2 | 5 / 2 / 3 equivalent |
| 3 | `TlConstructorKillsTest` | 3 | (same file pair) |
| 3 | `TlSchemeKillsTest` | 13 | 30 / 30 / 0 |
| 3 | `ManifestKillsTest` | 4 | 7 / 6 / 1 equivalent |

Suite with all 62 files in `infection/schema-core/phpunit.xml`: `OK (627 tests,
25982 assertions)`, rc=0, **stderr 0 bytes**.

The gate was observed **failing** (65.24 %, `761dab3f` run) before it was observed
passing — the 80 % threshold genuinely fires on this scope.

## Findings

1. **`Manifest::hash()` dead branch (source defect, documented not fixed).**
   The `array_walk_recursive` callback checks `is_array($v)`, but that function
   only visits leaves, so the nested-`ksort` branch is unreachable and nested key
   order is **not** normalised. Mutant 298 is therefore equivalent (killing it
   would require rewriting the method). Recorded in the `ManifestKillsTest.php`
   file docblock; a behaviour fix is its own mission because it changes the hash
   algorithm.
2. **`infection/schema-core/phpunit.xml` was tampered with mid-wave.** The wave-1
   block of 18 `<file>` entries was silently removed between 02:40 and 02:50 UTC
   (most likely a lane rewriting the file from a stale copy). Re-added centrally;
   after re-add: 62 `<file>` entries, md5 `0f23d7726d3ab554839550dea81c8cee`.
   Any future edit to this file must be verified against that count before a
   commit or a gate; new lane files are appended one line each by the main agent.
3. **Both earlier defects that blocked measurement are fixed and re-measured.**
   stderr from the initial suite (Infection stops the child on the first stderr
   byte) and leaked scratch trees (`TempTree.php`) — see
   `.brain/evidence/2026-10-23-schema-core-first-measurement.md`.

## Survivors (382) — documented, not a gate blocker

Extracted with:

```bash
python3 bin/mutation-escaped-by-file.py infection/schema-core-infection.log \
  --source src/Schema --out /tmp/mutation-worktree/schema-core-2026-10-23
```

| file | surviving |
| --- | --- |
| `Generator/DtoGenerator.php` | 105 |
| `Generator/EventGenerator.php` | 67 |
| `Generator/SchemaRegenerator.php` | 36 |
| `Generator/ModelGenerator.php` | 36 |
| `WireSchemaCoverage.php` | 22 |
| `Generator/TlParser.php` | 16 |
| `Generator/TeleframeSchemeLoader.php` | 14 |
| `Generator/CodeWriter.php` | 13 |
| `Eloquent/PeerShapeTool.php` | 12 |
| `Generator/ValidatorGenerator.php` | 8 |
| `Generator/HorizontalEntityRelations.php` | 7 |
| `Generator/Naming.php` | 6 |
| `Generator/FactoryGenerator.php` | 6 |
| `Eloquent/PeerResolution.php` | 6 |
| `Generator/RequestGenerator.php` | 5 |
| `Generator/Model/TlParam.php` | 5 |
| `SchemaArtifacts.php` | 3 |
| `Eloquent/AccountScoped.php` | 3 |
| `Eloquent/AccountContext.php` | 3 |
| `Generator/Model/TlMethod.php` | 2 |
| `Generator/Model/TlConstructor.php` | 2 |
| `Eloquent/PeerIdTool.php` | 2 |
| `Generator/Model/TlType.php` | 1 |
| `Generator/MigrationGenerator.php` | 1 |
| `Generator/Manifest.php` | 1 |

`DtoGenerator` + `EventGenerator` (172) were never assigned a lane in this
campaign — they are the natural next wave, not a regression.

## Baseline

`infection-baseline.json` `schema-core` regenerated deliberately:
`0/0 placeholder` → `{"total": 2826, "killed": 2444, "generated": "2026-10-23"}`.
The assert floor is 90 % of 2444 in effect (see `bin/infection-result-assert.php`).
