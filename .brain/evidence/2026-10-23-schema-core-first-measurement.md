# schema-core — first complete measurement (2026-10-23)

Scope `schema-core` (`infection/schema-core.json5`, source `src/Schema` minus the
files the `schema-mirror`/`schema-ingest` slices own, 30 files).

## Result

| metric | value |
| --- | --- |
| total mutants | **2690** |
| killed | **1755** |
| escaped | **935** |
| timed out | 0 |
| skipped (no coverage) | 0 |
| Covered MSI | **65.24 %** (required ≥ 80) |
| wall clock | **1 h 12 m** |
| run | attempt 1, `TMPDIR=/var/tmp/tf-gate-schema-core-20261022T225450` |

Assertion line (verbatim from `/tmp/gate-schema-core.log`):

```
  result holds: total 2690 · killed 1755 · escaped 935 · timedOut 0 · skipped 0 · MSI measured over 2690 mutants (100.0% of the scope)
```

Infection line:

```
 [ERROR] The minimum required Covered Code MSI percentage should be 80%, but
         actual is 65.24%. Improve your tests!
```

Accounting closes, skip share is 0 and nothing timed out, so **65.24 % is a real
number over the whole scope** — not a number over a subset. The gate failed
only because the score is below the 80 % target. No baseline floor applied:
`infection-baseline.json` still holds the `0/0` placeholder for this scope.

## Why this run could complete at all

Three defects had killed every earlier attempt. Each is now fixed and measured.

1. **The suite wrote to stderr; Infection stops the initial run on the first
   stderr byte.** `vendor/infection/infection/src/Process/Runner/InitialTestsRunner.php`
   calls `$process->stop()` when the child writes any stderr, which surfaced as
   `PHPUnit reported an exit code of 143` and looked like an external killer.
   Removed at the emitters: `SchemaRegenerator` now takes a `?callable $warn`
   sink (two W-04 findings), and five test classes stopped using
   `fwrite(STDERR, ...)`. Measured: 44-file initial suite → `OK (273 tests,
   24746 assertions)`, `rc=0`, **stderr 0 bytes**.
2. **Tests leaked their scratch trees into `$TMPDIR`.** `SchemaRegeneratorTest`
   70 740 KB and `SchemaFixesW04Test` 56 624 KB per run; Infection runs the
   covering subset once per mutant, so the run wrote **61 GB** and died at
   mutant ~1150 with `errno=28 No space left on device` — no summary at all.
   `tests/Support/TempTree.php` owns and deletes the trees. Measured after:
   4 KB / 0 entries left per class pair.
3. **`/var/tmp` was on the same full filesystem.** The gate loop's per-attempt
   unique `TMPDIR` under `/var/tmp` was correct; the leak, not the location,
   was the cause.

## Survivors (935) by file

| file | surviving |
| --- | --- |
| `Generator/TeleframeSchemeLoader.php` | 82 |
| `Generator/SchemaRegenerator.php` | 81 |
| `Generator/ValidatorGenerator.php` | 68 |
| `Generator/ModelGenerator.php` | 65 |
| `Generator/TlParser.php` | 64 |
| `Generator/TlCanon.php` | 58 |
| `Generator/RequestGenerator.php` | 55 |
| `WireSchemaCoverage.php` | 45 |
| `Generator/FactoryGenerator.php` | 43 |
| `Generator/HorizontalEntityRelations.php` | 37 |
| `Generator/Model/TlParam.php` | 37 |
| `Generator/MigrationGenerator.php` | 32 |
| `Generator/Naming.php` | 23 |
| `SchemaArtifacts.php` | 13 |
| `Generator/Model/TlScheme.php` | 8 |
| `Generator/Manifest.php` | 4 |
| `Generator/Model/TlConstructor.php` | 3 |
| `Generator/Model/TlMethod.php` | 2 |
| `Generator/Model/TlType.php` | 1 |

Work trees (one markdown dossier per file, each mutant with its diff):
`/tmp/mutation-worktree/schema-core/`.

Extracted with:

```bash
python3 bin/mutation-escaped-by-file.py infection/schema-core-infection.log \
  --source src/Schema --out /tmp/mutation-worktree/schema-core
```

## Next

Kill campaign, one lane per file, largest first; 397 kills are needed for 80 %
(2152 of 2690). Then re-run the gate, and only then replace the `schema-core`
placeholder in `infection-baseline.json` with the measured `total`/`killed`.
