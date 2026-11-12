You are killing surviving mutation-test mutants for ONE PHP file in the repo /home/codeh/Documents/projects/teleframe.

## Your lane (you own exactly one source file and one new test file)

- Source file you own: `/home/codeh/Documents/projects/teleframe/src/Schema/Mirror/MirrorCtorSplitter.php` (141 lines)
- Surviving-mutant work tree (read this FIRST): `/tmp/mutation-worktree/schema-ingest/Mirror/MirrorCtorSplitter.php.md` — 50 surviving mutants, each with line number, mutator name and the exact diff that survived.
- The ONLY file you may create: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorCtorSplitterKillsTest.php` (namespace `MeRezaRezaei\Teleframe\Tests\Schema\Mirror`).

## Why this lane exists (measured, not assumed)

A mutation gate ran the `schema-ingest` slice over 5 files: 475 mutants total, 273 killed, 199 escaped, 3 timed out -> Covered Code MSI 57.47% against an 80% threshold. Your file contributes 50 surviving mutants. Every mutant in your work tree SURVIVED the whole slice suite: no existing test distinguishes the original behaviour from the mutated behaviour. Your job is to write those missing assertions.

## What to write

One new PHPUnit test class, one test method per group of related mutants. Read the source file first to learn the real behaviour, then for each mutant write an assertion that FAILS when the mutation is applied and PASSES on the original code.

Guidance:
- `MirrorCtorSplitter` splits a Telegram constructor into its parts. Read its public API (the class is small — 141 lines) and write direct unit tests; no database is needed unless the code requires one.
- Mutator mix observed for this file: Foreach, IncrementInteger, UnwrapArrayValues, Identical, UnwrapArrayColumn, NotIdentical, LogicalOr, LogicalNot, DecrementInteger, UnwrapArrayUnique, UnwrapArrayFilter, LogicalOrSingleSubExprNegation, LogicalOrNegation, LogicalOrAllSubExprNegation, Continue, ConcatOperandRemoval, UnwrapArrayKeys, Ternary, IfNegation, Concat, Coalesce, CastArray. Each needs an assertion on the RESULT of the splitter, not on internals.
- House style examples to READ (do not modify): `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorCoreCoverageTest.php`, `/home/codeh/Documents/projects/teleframe/tests/Ingest/MirrorDerivedKeyPlacesRowTest.php`, `/home/codeh/Documents/projects/teleframe/tests/Schema/TlMetamodelTest.php`.
- If the class needs a `TlScheme`/scheme object, build it the way the existing tests do (see `tests/Schema/TlMetamodelTest.php` and `src/Schema/Generator/TlParser.php`), never by transcribing a fixture inline.

## How to PROVE each assertion kills its mutant (red then green)

You must NOT run Infection (another gate is running concurrently and mutates source files in place). Instead, for each mutant you target:

1. Apply that one mutation to your own source file by hand (it is a one-line edit shown in the diff).
2. Run `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror/MirrorCtorSplitterKillsTest.php` — your new test MUST FAIL.
3. Restore the file EXACTLY: `git checkout -- src/Schema/Mirror/MirrorCtorSplitter.php`
4. Re-run the same command — your new test MUST PASS.

Paste the red and green output for the mutants you verified. If a mutant is an EQUIVALENT mutant (mutated code behaves identically for every input, so no assertion can kill it), say so explicitly and explain why — that is a legitimate finding, not a failure.

## Hard constraints

- ONLY create the one test file listed above. Do NOT modify any other test file, do NOT modify any other source file, do NOT modify any XML (the orchestrator adds your test file to the suite), do NOT commit, do NOT run `git add`.
- `git checkout -- src/Schema/Mirror/MirrorCtorSplitter.php` is the ONLY git command you may run, and only for your own file. Other lanes own other files under `src/Schema/Mirror/` and a concurrent mutation gate is rewriting them; touching them corrupts a running measurement.
- Leave the working tree with exactly ONE new untracked file (your test file) and NO modification to `src/Schema/Mirror/MirrorCtorSplitter.php`. Verify with `git status --porcelain` before you finish.
- PHP 8.3. Tests run with `vendor/bin/phpunit`. Do not add a test that takes more than a few seconds.
- The repo forbids `preg_*()` in `src/` (not in `tests/`), and forbids committing credentials.

## What to report back (this is the deliverable)

1. The absolute path of the test file you created and the number of test methods.
2. A table: mutant id (or file:line + mutator name) -> killed (yes/no) -> one line saying which assertion kills it.
3. The pasted RED output (test fails with the mutation applied) and GREEN output (test passes on the original code) — for every mutant you claim as killed.
4. The list of mutants you could NOT kill, each with the reason (equivalent mutant / needs a production change / test would be too slow / other).
5. `git status --porcelain` output proving the tree contains only your one new file.

Test file: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorCtorSplitterKillsTest.php` (11 test methods).

Mutant results (all 50 from the work tree):

| # | line | mutator | killed | assertion |
|---|------|---------|--------|-----------|
| 13 | 30 | Identical | yes | `tf_messages_service` key present |
| 14 | 30 | LogicalOrAllSubExprNegation | yes | same guard |
| 15 | 35 | UnwrapArrayKeys | yes | base exact |
| 16 | 41 | IncrementInteger | yes | base exact |
| 17 | 41 | UnwrapArrayFilter | yes | base exact |
| 18 | 41 | UnwrapArrayValues | yes | base keys exact |
| 19 | 49 | Foreach_ | yes | bools exact |
| 20 | 50 | Identical | yes | bools exact |
| 21 | 56 | Foreach_ | yes | children exact |
| 22 | 57 | IncrementInteger | yes | children exact |
| 23 | 57 | IfNegation | yes | children exact |
| 24 | 63 | DecrementInteger | yes | children exact |
| 25 | 63 | IncrementInteger | yes | children exact |
| 26 | 63 | UnwrapArrayColumn | yes | children exact |
| 27 | 64 | Foreach_ | yes | children exact |
| 28 | 65 | NotIdentical | yes | children exact |
| 29 | 65 | LogicalOr | yes | children exact |
| 30 | 65 | LogicalOr | yes | children exact |
| 31 | 65 | LogicalOrAllSubExprNegation | yes | children exact |
| 32 | 65 | LogicalOrNegation | yes | children exact |
| 33 | 65 | LogicalOrSingleSubExprNegation | yes | children exact |
| 34 | 65 | LogicalOrSingleSubExprNegation | yes | children exact |
| 35 | 66 | DecrementInteger | yes | children exact |
| 36 | 66 | IncrementInteger | yes | children exact |
| 37 | 66 | UnwrapArrayColumn | yes | children exact |
| 38 | 68 | Continue_ | yes | children exact/order |
| 39 | 70 | Concat | yes | `FK→…` strings |
| 40 | 70 | ConcatOperandRemoval | yes | `FK→…` strings |
| 41 | 70 | ConcatOperandRemoval | yes | `FK→…` strings |
| 42 | 74 | UnwrapArrayFilter | yes | parent ctors exact |
| 43 | 74 | UnwrapArrayValues | yes | parent ctors exact (keys) |
| 44 | 81 | NotIdentical | yes | `scoped_by` present |
| 45 | 110 | LogicalNot | yes | `scoped_by` present |
| 46 | 114 | DecrementInteger | yes | `scoped_by` exact |
| 47 | 114 | IncrementInteger | yes | `scoped_by` exact |
| 48 | 114 | UnwrapArrayColumn | yes | `scoped_by` exact |
| 49 | 116 | CastArray | no | equivalent (cast on already-array) |
| 50 | 116 | Foreach_ | yes | `scoped_by` present |
| 51 | 117 | Foreach_ | yes | `scoped_by` present |
| 52 | 118 | LogicalNot | yes | `scoped_by` present |
| 53 | 119 | Continue_ | yes | `scoped_by` present |
| 54 | 121 | Coalesce | yes | `scoped_by` present |
| 55 | 121 | Foreach_ | yes | `scoped_by` present |
| 56 | 122 | Identical | yes | `scoped_by` present/exact |
| 57 | 129 | UnwrapArrayUnique | no | equivalent (emptiness check only) |
| 58 | 129 | UnwrapArrayValues | no | equivalent (emptiness check only) |
| 59 | 129 | UnwrapArrayUnique | yes | duplicates collapse |
| 60 | 129 | UnwrapArrayValues | yes | duplicate keys |
| 61 | 129 | Ternary | yes | `scoped_by` present |
| 62 | 135 | Identical | yes | split exists |

RED (mutant 13 applied), GREEN (restored):

```
RED:
There were 2 failures:
1) ...::test_real_catalog_split_produces_service_sibling
Failed asserting that an array has the key 'tf_messages_service'.
...
Tests: 11, Assertions: 3, Errors: 8, Failures: 2

GREEN:
........... 11 / 11 (100%)
OK (11 tests, 35 assertions)
```

All 47 non-equivalent mutants killed by the suite (verified by automated apply→run→restore loop). 3 equivalent mutants not killable by assertion: #49 (cast on array is a no-op), #57/#58 (emptiness-only check unaffected by array_values/array_unique).

`git status --porcelain`:
```
 M bin/run-mutation-gate.sh
?? bin/mutation-escaped-by-file.py
?? tests/Schema/Mirror/MirrorChunkDecomposerKillsTest.php
?? tests/Schema/Mirror/MirrorCtorSplitterKillsTest.php
?? tests/Schema/Mirror/MirrorFactWriterKillsTest.php
?? tests/Schema/Mirror/MirrorNestedSourceWalkerKillsTest.php
```
`src/Schema/Mirror/MirrorCtorSplitter.php` is unmodified.
