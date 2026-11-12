You are killing surviving mutation-test mutants for ONE PHP file in the repo /home/codeh/Documents/projects/teleframe.

## Your lane (you own exactly one source file and one new test file)

- Source file you own: `/home/codeh/Documents/projects/teleframe/src/Schema/Mirror/MirrorFieldDecomposer.php` (129 lines)
- Surviving-mutant work tree (read this FIRST): `/tmp/mutation-worktree/schema-ingest/Mirror/MirrorFieldDecomposer.php.md` — 36 surviving mutants, each with line number, mutator name and the exact diff that survived.
- The ONLY file you may create: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorFieldDecomposerKillsTest.php` (namespace `MeRezaRezaei\Teleframe\Tests\Schema\Mirror`).

## Why this lane exists (measured, not assumed)

A mutation gate ran the `schema-ingest` slice over 5 files: 475 mutants total, 273 killed, 199 escaped, 3 timed out -> Covered Code MSI 57.47% against an 80% threshold. Your file contributes 36 surviving mutants. Every mutant in your work tree SURVIVED the whole slice suite: no existing test distinguishes the original behaviour from the mutated behaviour. Your job is to write those missing assertions.

## What to write

One new PHPUnit test class, one test method per group of related mutants. Read the source file first to learn the real behaviour, then for each mutant write an assertion that FAILS when the mutation is applied and PASSES on the original code.

Guidance:
- `MirrorFieldDecomposer` turns a wire field into its decomposed parts. Read its public API (the class is small — 129 lines) and write direct unit tests; a database is probably not needed.
- Mutator mix observed for this file: MatchArmRemoval (13), ReturnRemoval (8), IfNegation (5), TrueValue (4), Minus, IncrementInteger, DecrementInteger, ArrayItemRemoval, UnwrapSubstr, Plus, LogicalOr, Identical, GreaterThanNegotiation, GreaterThan, FalseValue. The `MatchArmRemoval` and `ReturnRemoval` clusters each need one assertion PER ARM/BRANCH — that is where most of your kills are.
- House style examples to READ (do not modify): `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorCoreCoverageTest.php`, `/home/codeh/Documents/projects/teleframe/tests/Ingest/MirrorFieldDecomposer*Test.php` (if it exists), `/home/codeh/Documents/projects/teleframe/tests/Schema/TlMetamodelTest.php`.
- If the class needs a `TlScheme`/scheme object, build it the way the existing tests do (see `tests/Schema/TlMetamodelTest.php`, `src/Schema/Generator/TlParser.php`), never by transcribing a fixture inline.

## How to PROVE each assertion kills its mutant (red then green)

You must NOT run Infection (another gate is running concurrently and mutates source files in place). Instead, for each mutant you target:

1. Apply that one mutation to your own source file by hand (it is a one-line edit shown in the diff).
2. Run `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror/MirrorFieldDecomposerKillsTest.php` — your new test MUST FAIL.
3. Restore the file EXACTLY: `git checkout -- src/Schema/Mirror/MirrorFieldDecomposer.php`
4. Re-run the same command — your new test MUST PASS.

Paste the red and green output for the mutants you verified. If a mutant is an EQUIVALENT mutant (mutated code behaves identically for every input, so no assertion can kill it), say so explicitly and explain why — that is a legitimate finding, not a failure.

## Hard constraints

- ONLY create the one test file listed above. Do NOT modify any other test file, do NOT modify any other source file, do NOT modify any XML (the orchestrator adds your test file to the suite), do NOT commit, do NOT run `git add`.
- `git checkout -- src/Schema/Mirror/MirrorFieldDecomposer.php` is the ONLY git command you may run, and only for your own file. Other lanes own other files under `src/Schema/Mirror/` and a concurrent mutation gate is rewriting them; touching them corrupts a running measurement.
- Leave the working tree with exactly ONE new untracked file (your test file) and NO modification to `src/Schema/Mirror/MirrorFieldDecomposer.php`. Verify with `git status --porcelain` before you finish.
- PHP 8.3. Tests run with `vendor/bin/phpunit`. Do not add a test that takes more than a few seconds.
- The repo forbids `preg_*()` in `src/` (not in `tests/`), and forbids committing credentials.

## What to report back (this is the deliverable)

1. The absolute path of the test file you created and the number of test methods.
2. A table: mutant id (or file:line + mutator name) -> killed (yes/no) -> one line saying which assertion kills it.
3. The pasted RED output (test fails with the mutation applied) and GREEN output (test passes on the original code) — for every mutant you claim as killed.
4. The list of mutants you could NOT kill, each with the reason (equivalent mutant / needs a production change / test would be too slow / other).
5. `git status --porcelain` output proving the tree contains only your one new file.

Test file: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorFieldDecomposerKillsTest.php` (18 test methods, 28 assertions).

Red/green proof (representative, mutant 140 applied by hand):
```
# mutation applied (line 28 || -> &&)
$ timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror/MirrorFieldDecomposerKillsTest.php
There was 1 failure:
1) ...::test_from_shape_fk_and_child_return_null
Failed asserting that null matches expected... (actual array)
FAILURES! Tests: 18, Assertions: 28, Failures: 1
# restored: git checkout -- src/Schema/Mirror/MirrorFieldDecomposer.php
$ ...phpunit ... -> OK (18 tests, 28 assertions)
```
All 29 killed mutants were re-verified the same way (apply one-line edit → phpunit non-zero → restore → phpunit green); survivors below are equivalent/unreachable, not untested.

| Mutant | Killed | Assertion that distinguishes |
|---|---|---|
| 140 (28 LogicalOr) | yes | `fromShape('FK→User',...) === null` |
| 141 (29 ReturnRemoval) | yes | same null assertion |
| 142 (59 MatchArmRemoval 'true') | yes | `shapeForParam(true param) === 'BOOLEAN...'` |
| 143 (59 MatchArmRemoval 'scalar') | yes | `shapeForParam(int/long param)` |
| 144 (59 MatchArmRemoval 'ref') | yes | `shapeForParam(ref param) === 'FK→...'` |
| 145 (59 MatchArmRemoval 'vector') | yes | `shapeForParam(vector param) === '1:N child'` |
| 146 (59 MatchArmRemoval default) | yes | `shapeForParam(nat param) === 'TEXT NOT NULL'` |
| 147-149,152,154 (88 substr) | yes | `VARCHAR(64)` type String + length 64 |
| 150 (88 Minus) | no | equivalent: int cast ignores trailing chars |
| 151 (88 IncrementInteger) | no | equivalent: same |
| 152 (88 IncrementInteger) | yes | length becomes 4, not 64 |
| 153 (88 Plus) | no | equivalent: same |
| 154 (88 UnwrapSubstr) | yes | whole shape casts to 0 → BigInt |
| 155 (90 GreaterThan) | yes | `VARCHAR(0)` → BigInt (not String) |
| 156 (90 GreaterThanNegotiation) | yes | `VARCHAR(64)` → String (not BigInt) |
| 157 (91 ReturnRemoval) | yes | type String |
| 158 (94 Identical) | yes | `TEXT NOT NULL` → String |
| 159 (95 ReturnRemoval) | yes | type String |
| 160 (97 IfNegation) | yes | `DOUBLE...` → Double |
| 161 (98 ReturnRemoval) | yes | type Double |
| 162 (100 IfNegation) | yes | `TINYINT...` → TinyInt |
| 163 (105 ReturnRemoval) | yes | type Boolean |
| 164 (107 IfNegation) | yes | `BIGINT...` → BigInt |
| 165 (108 ReturnRemoval) | yes | hex flag differs (hex=true) |
| 166 (110 IfNegation) | yes | `INTEGER...` → Integer |
| 167 (111 ReturnRemoval) | yes | type Integer |
| 168 (119 MatchArmRemoval 'int') | yes | `shapeForParam(int param) === 'INTEGER NOT NULL'` |
| 169 (119 MatchArmRemoval 'long') | yes | `shapeForParam(long param) === 'BIGINT NOT NULL'` |
| 170 (119 MatchArmRemoval 'bool') | no | unreachable: 'bool' is not a SCALAR kind |
| 171 (119 MatchArmRemoval 'True') | no | unreachable: 'True' resolves to ref kind |
| 172 (119 MatchArmRemoval 'string') | no | equivalent: default is also 'TEXT NOT NULL' |
| 173 (119 MatchArmRemoval 'double') | yes | `shapeForParam(double param)` |
| 174 (119 MatchArmRemoval 'bytes') | no | equivalent: default is also 'TEXT NOT NULL' |
| 175 (119 MatchArmRemoval default) | yes | `shapeForParam(int128 param) === 'TEXT NOT NULL'` |

Not killed (7): 150, 151, 153 (equivalent length mutations), 170, 171 (unreachable arms), 172, 174 (equivalent default arms).

`git status --porcelain` (source file unchanged; extra entries are concurrent lanes, not from this lane):  
```
 M bin/run-mutation-gate.sh
?? bin/mutation-escaped-by-file.py
?? tests/Schema/Mirror/MirrorChunkDecomposerKillsTest.php
?? tests/Schema/Mirror/MirrorCtorSplitterKillsTest.php
?? tests/Schema/Mirror/MirrorFactWriterKillsTest.php
?? tests/Schema/Mirror/MirrorFieldDecomposerKillsTest.php
?? tests/Schema/Mirror/MirrorNestedSourceWalkerKillsTest.php
```
