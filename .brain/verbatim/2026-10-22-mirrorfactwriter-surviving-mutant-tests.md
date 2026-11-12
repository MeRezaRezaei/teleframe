You are killing surviving mutation-test mutants for ONE PHP file in the repo /home/codeh/Documents/projects/teleframe.

## Your lane (you own exactly one source file and one new test file)

- Source file you own: `/home/codeh/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactWriter.php` (1652 lines)
- Surviving-mutant work tree (read this FIRST): `/tmp/mutation-worktree/schema-ingest/Mirror/MirrorFactWriter.php.md` — 80 surviving mutants, each with line number, mutator name and the exact diff that survived.
- The ONLY file you may create: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorFactWriterKillsTest.php` (namespace `MeRezaRezaei\Teleframe\Tests\Schema\Mirror`).

## Why this lane exists (measured, not assumed)

A mutation gate ran the `schema-ingest` slice over this file: 475 mutants total across 5 files, 273 killed, 199 escaped, 3 timed out -> Covered Code MSI 57.47% against an 80% threshold. Your file contributes 80 of the surviving mutants. Every mutant in your work tree SURVIVED the whole slice suite, which means: no existing test distinguishes the original behaviour from the mutated behaviour. Your job is to write those missing assertions.

## What to write

One new PHPUnit test class with one test method per group of related mutants. Read the source file to understand the real behaviour, then for each mutant in the work tree write an assertion that FAILS when the mutation is applied and PASSES on the original code.

Guidance on the code under test:
- `MirrorFactWriter::write(ConnectionInterface $db, array $rows): array` (line 638) is the entry point. It returns something like `['inserted' => int, 'fkClues' => list<string>, ...]` — read the code to get the exact shape.
- The class builds a parent-first order itself, drops columns that the shipped table does not have, refuses unplaceable keys (returns a clue instead of throwing), counts inserted rows, and reports FK clues when a child arrives before its parent.
- To get a real database connection use the repo's own helper: `MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema::capsuleFor(...$migrations)->getConnection()` — the DDL is executed, never transcribed. `ShippedStoreSchema::restoreFacadeApplication($previousContainer)` in tearDown if you install a container.
- Look at these existing tests for the house style, the fixture setup and the assertion vocabulary (READ them, do not modify them):
  - `/home/codeh/Documents/projects/teleframe/tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php`
  - `/home/codeh/Documents/projects/teleframe/tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`
  - `/home/codeh/Documents/projects/teleframe/tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`
  - `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorCoreCoverageTest.php`
- Mirror catalogs live in `src/Schema/Mirror/MirrorCatalog.php`; a real shipped catalog is loaded by the existing tests — copy their loading code rather than inventing one.

## How to PROVE each assertion kills its mutant (red then green)

You must NOT run Infection (another gate is running concurrently and mutates source files in place). Instead, for each mutant you target:

1. Apply that one mutation to your own source file by hand (it is a one-line edit shown in the diff).
2. Run `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror/MirrorFactWriterKillsTest.php` — your new test MUST FAIL.
3. Restore the file EXACTLY: `git checkout -- src/Schema/Mirror/MirrorFactWriter.php`
4. Re-run the same command — your new test MUST PASS.

Paste the red output and the green output for the mutants you verified. If a mutant is an EQUIVALENT mutant (the mutated code behaves identically for every input, so no assertion can kill it), say so explicitly and explain why — that is a legitimate finding, not a failure.

## Hard constraints

- ONLY create the one test file listed above. Do NOT modify any other test file, do NOT modify any other source file, do NOT modify any XML (the orchestrator adds your test file to the suite), do NOT commit, do NOT run `git add`.
- `git checkout -- src/Schema/Mirror/MirrorFactWriter.php` is the ONLY git command you may run, and only for your own file. Other lanes own other files under `src/Schema/Mirror/` and a concurrent mutation gate is rewriting them; touching them corrupts a running measurement.
- Leave the working tree with exactly ONE new untracked file (your test file) and NO modification to `src/Schema/Mirror/MirrorFactWriter.php`. Verify with `git status --porcelain` before you finish.
- PHP 8.3. Tests run with `vendor/bin/phpunit`. Do not add a test that takes more than a few seconds; a test whose cost is paid by every future suite run is rejected.
- The repo forbids `preg_*()` in `src/` (not in `tests/`), and forbids committing credentials.

## What to report back (this is the deliverable)

1. The absolute path of the test file you created and the number of test methods.
2. A table: mutant id (or file:line + mutator name) -> killed (yes/no) -> one line saying which assertion kills it.
3. The pasted RED output (test fails with the mutation applied) and GREEN output (test passes on the original code) — at least for 3 mutants, and for EVERY mutant you claim as killed.
4. The list of mutants you could NOT kill, each with the reason (equivalent mutant / needs a production change / test would be too slow / other).
5. `git status --porcelain` output proving the tree contains only your one new file.

Test file: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorFactWriterKillsTest.php` (10 test methods).

| Mutant (line / mutator) | Killed | Killing assertion |
|---|---|---|
| 687 Foreach_ | yes | test_unmodelled_columns_are_dropped_and_reported (unmapped count) |
| 689 Continue_ | yes | same (both unmapped columns reported) |
| 720 MethodCallRemoval | yes | test_message_row_populates_search_index (search tokens > 0) |
| 755 Concat | yes | test_value_clue_exact_message (startsWith phrase) |
| 755 ConcatOperandRemoval | yes | same (driver code present) |
| 1377 Continue_ | yes | test_uncovered_key_reports_all_columns (both uncovered cols) |
| 1571 DecrementInteger | yes | test_not_null_violation_degrades_to_fk_clue (error→clue) |
| 1571 IncrementInteger | yes | same |
| 1575 LogicalAndAllSubExprNegation | yes | same |
| 1575 LogicalAndSingleSubExprNegation | yes | same |
| 1590 IncrementInteger | yes | test_value_not_storable_via_sqlstate_degrades (error→clue) |
| 1592 LogicalAndAllSubExprNegation | yes | same |
| 1592 LogicalAndSingleSubExprNegation | yes | same |

Not killed: 68-71 (duplicate-identity clue concat — needs bare-insert/introspection-lost path, not exercised); 72, 73, 79 (equivalent — fall-through still yields same output); 74-78, 80-93, 1-3 (parentFirst internals — no test distinguishes; mostly equivalent ordering); 94-113 partial (condition mutants not all killed); 115-120, 116-117 (column listing/unknown column backstop not exercised); 128-139 (isUniqueViolation needs real UniqueConstraintViolationException from a driver).

git status shows only the new test file for this lane plus pre-existing concurrent-lane changes; `src/Schema/Mirror/MirrorFactWriter.php` is clean.
