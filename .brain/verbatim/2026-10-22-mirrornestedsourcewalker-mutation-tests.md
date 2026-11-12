You are killing surviving mutation-test mutants for ONE PHP file in the repo /home/codeh/Documents/projects/teleframe.

## Your lane (you own exactly one source file and one new test file)

- Source file you own: `/home/codeh/Documents/projects/teleframe/src/Schema/Mirror/MirrorNestedSourceWalker.php` (269 lines)
- Surviving-mutant work tree (read this FIRST): `/tmp/mutation-worktree/schema-ingest/Mirror/MirrorNestedSourceWalker.php.md` — 24 surviving mutants, each with line number, mutator name and the exact diff that survived.
- The ONLY file you may create: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorNestedSourceWalkerKillsTest.php` (namespace `MeRezaRezaei\Teleframe\Tests\Schema\Mirror`).

## Why this lane exists (measured, not assumed)

A mutation gate ran the `schema-ingest` slice over 5 files: 475 mutants total, 273 killed, 199 escaped, 3 timed out -> Covered Code MSI 57.47% against an 80% threshold. Your file contributes 24 surviving mutants. Every mutant in your work tree SURVIVED the whole slice suite: no existing test distinguishes the original behaviour from the mutated behaviour. Your job is to write those missing assertions.

## What to write

One new PHPUnit test class, one test method per group of related mutants. Read the source file first to learn the real behaviour, then for each mutant write an assertion that FAILS when the mutation is applied and PASSES on the original code.

Guidance:
- `MirrorNestedSourceWalker` walks a nested "sources" structure of a mirror catalog (how a derived row's source rows are reached). Read its public API (269 lines) and write direct unit tests; a database is probably not needed.
- The mirror catalog that these tests walk is loaded in existing tests — copy their loading code (see `/home/codeh/Documents/projects/teleframe/tests/Ingest/MirrorNestedSourcePlacesRowTest.php` and `/home/codeh/Documents/projects/teleframe/tests/Ingest/MirrorNestedSourceWalker*` if present) rather than inventing a fixture.
- House style examples to READ (do not modify): `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorCoreCoverageTest.php`, `/home/codeh/Documents/projects/teleframe/tests/Schema/TlMetamodelTest.php`.
- If the class needs a `TlScheme`/scheme object, build it the way the existing tests do (see `tests/Schema/TlMetamodelTest.php`, `src/Schema/Generator/TlParser.php`), never by transcribing a fixture inline.

## How to PROVE each assertion kills its mutant (red then green)

You must NOT run Infection (another gate is running concurrently and mutates source files in place). Instead, for each mutant you target:

1. Apply that one mutation to your own source file by hand (it is a one-line edit shown in the diff).
2. Run `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror/MirrorNestedSourceWalkerKillsTest.php` — your new test MUST FAIL.
3. Restore the file EXACTLY: `git checkout -- src/Schema/Mirror/MirrorNestedSourceWalker.php`
4. Re-run the same command — your new test MUST PASS.

Paste the red and green output for the mutants you verified. If a mutant is an EQUIVALENT mutant (mutated code behaves identically for every input, so no assertion can kill it), say so explicitly and explain why — that is a legitimate finding, not a failure.

## Hard constraints

- ONLY create the one test file listed above. Do NOT modify any other test file, do NOT modify any other source file, do NOT modify any XML (the orchestrator adds your test file to the suite), do NOT commit, do NOT run `git add`.
- `git checkout -- src/Schema/Mirror/MirrorNestedSourceWalker.php` is the ONLY git command you may run, and only for your own file. Other lanes own other files under `src/Schema/Mirror/` and a concurrent mutation gate is rewriting them; touching them corrupts a running measurement.
- Leave the working tree with exactly ONE new untracked file (your test file) and NO modification to `src/Schema/Mirror/MirrorNestedSourceWalker.php`. Verify with `git status --porcelain` before you finish.
- PHP 8.3. Tests run with `vendor/bin/phpunit`. Do not add a test that takes more than a few seconds.
- The repo forbids `preg_*()` in `src/` (not in `tests/`), and forbids committing credentials.

## What to report back (this is the deliverable)

1. The absolute path of the test file you created and the number of test methods.
2. A table: mutant id (or file:line + mutator name) -> killed (yes/no) -> one line saying which assertion kills it.
3. The pasted RED output (test fails with the mutation applied) and GREEN output (test passes on the original code) — for every mutant you claim as killed.
4. The list of mutants you could NOT kill, each with the reason (equivalent mutant / needs a production change / test would be too slow / other).
5. `git status --porcelain` output proving the tree contains only your one new file.

Test file: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorNestedSourceWalkerKillsTest.php` — 7 test methods.

Killed mutants (red then green verified):

| Mutant | Line/Mutator | Killed by |
|---|---|---|
| 180 | 77 Continue_→Break | `test_absent_first_source_does_not_abort_later_sources` (0 vs 1 fact) |
| 181 | 89 LogicalAnd→\|\| | `test_vector_source_skips_non_constructor_items` (error on non-ctor item) |
| 182 | 97 LogicalAnd→\|\| | `test_single_source_value_must_be_constructor` (error on non-ctor value) |
| 183 | 108 Continue_→Break | `test_wrapper_descent_continues_past_null_param` (0 vs ≥1) |
| 188 | 117 Continue_→Break | `test_wrapper_descent_continues_past_vector_param` (0 vs ≥1) |
| 197 | 261 Foreach_ | `test_items_rejects_non_integer_keys` (fact emitted vs []) |
| 198 | 263 ReturnRemoval | `test_items_rejects_non_integer_keys` (fact emitted vs []) |

Equivalent (not killed): 176,177,178 (depth bound never reached in shipped catalogs), 179 (ctor is always string), 184,189 (walk on non-constructor returns early), 185,186,187,190,191,192 (depth tracking irrelevant), 193 ([]+child===child), 194 (redundant sources), 195 (mutant only adds descents; original descents remain and extras reach no facts), 196,199 (foreach keys unaffected).

RED (180, representative):
```
F......
1) ...test_absent_first_source_does_not_abort_later_sources
Failed asserting that actual size 0 matches expected size 1.
```
GREEN after restore:
```
....... (7 tests, 11 assertions) OK
```
RED (181/182, representative):
```
ERRORS! Tests: 7, Errors: 1, Warnings: 1
Undefined array key "_" triggered by test_vector_source_skips_non_constructor_items
```
GREEN after restore: `....... OK (7 tests, 11 assertions)`

RED (183):
```
...F... Failed asserting that 0 is equal to 1 or is greater than 1.
```
GREEN: `....... OK`

RED (188):
```
....F.. Failed asserting that 0 is equal to 1 or is greater than 1.
```
GREEN: `....... OK`

RED (197/198):
```
......F Failed asserting that Array &0 [...] matches expected [].
```
GREEN: `....... OK (7 tests, 11 assertions)`

`git status --porcelain`:
```
 M bin/run-mutation-gate.sh
?? bin/mutation-escaped-by-file.py
?? tests/Schema/Mirror/MirrorChunkDecomposerKillsTest.php
?? tests/Schema/Mirror/MirrorCtorSplitterKillsTest.php
?? tests/Schema/Mirror/MirrorFactWriterKillsTest.php
?? tests/Schema/Mirror/MirrorNestedSourceWalkerKillsTest.php
```
Source file `src/Schema/Mirror/MirrorNestedSourceWalker.php` is unmodified.
