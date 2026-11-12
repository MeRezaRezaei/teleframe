KILL-TEST LANE (repo: /home/codeh/Documents/projects/teleframe — work there).

You own ONE source file and produce ONE new test file. Nothing else.

YOUR FILES
- SOURCE (modify ONLY to apply a mutant, and you MUST restore it): src/Schema/Mirror/EndpointCoverage.php
- TEST (you create it): tests/Schema/Mirror/EndpointCoverageKillsTest.php
- WORK TREE (your survivor list with exact mutant diffs): /tmp/mutation-worktree/schema-mirror/Mirror/EndpointCoverage.php.md

Every other file is OFF LIMITS. Do not edit phpunit XMLs, do not edit other sources, do not run `git add`, do not commit, do not run Infection. Never run the full test suite.

SETUP: `cd /home/codeh/Documents/projects/teleframe && export TELEFRAME_MYSQL_SKIP=1`

CONTEXT: the schema-mirror mutation slice measured Total 1252 · Killed 773 · Escaped 478, Covered MSI under the 80% gate. Your file has 78 survivors; each survived because NO test asserted on the behaviour it changed.

KILL PROTOCOL — for each survivor in your work tree:
1. Read the work tree entry: mutant id, line, mutator name, exact unified diff.
2. Apply that diff to the SOURCE file by hand with the Edit tool.
3. Run ONLY your test file: `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror/EndpointCoverageKillsTest.php` — it MUST fail (red). If it still passes, that mutant is NOT killed by your test: record it as unkillable and move on.
4. Restore: `git checkout -- src/Schema/Mirror/EndpointCoverage.php` (verify `git diff -- src/Schema/Mirror/EndpointCoverage.php` is empty).
5. Run the test file again — it MUST pass (green).
Record the red output for at least two mutants and the green output after restore.

CONTAMINATION: other lanes run in parallel in the same working tree, each mutating its own source file. Run `git status --porcelain` before and after each mutant run. If a source file that is not yours is modified while you run, `sleep 20` and re-check until restored, then re-run. Never finish with your source file mutated.

EQUIVALENCE: if a mutant cannot be killed because original and mutant are observationally identical, or the branch is unreachable with the shipped catalogues, that is a legitimate finding — record the reason. Do NOT write a test that asserts nothing, and do not weaken assertions.

TEST FILE RULES
- PHPUnit 12, `declare(strict_types=1)`, namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror (match neighbours).
- Must run alone via `vendor/bin/phpunit <file>`.
- No `preg_*()` anywhere.
- Every test well under a second; prefer plain PHPUnit\Framework\TestCase and direct construction. If the class needs the shipped catalogue, model on tests/Schema/Mirror/MirrorChunkDecomposerKillsTest.php.
- Do not touch tests/Schema/Mirror/*FocusedTest.php (another agent owns those).

REPORT BACK
1. Table: mutant id · file:line · mutator · KILLED yes/no · which test method.
2. RED evidence for at least two killed mutants.
3. GREEN evidence of the final run.
4. Mutants not killed, each with reason.
5. `git status --porcelain` at the end — only your new test file as `??`, no modified source.
6. Absolute path of the test file you created.
Do not claim a kill you did not see go red.

RED evidence (mutant 62, 285 ArrayItemRemoval): 19 tests, 1 failure — `test_updates_carrier_kind_and_tables` Expected `['tf_updates']`, Actual `[]`.
RED evidence (mutant 97, 353 NotIdentical): 4 failures incl. `test_not_identical_carries_nested_branch` (1 not greater than 1) and reason-string mismatches.

GREEN evidence (final run): 19 tests, 901 assertions, OK.

Killed: 65/78. Not killed (13): 53-61 (CastString/Continue_/Foreach_/Identical/LogicalNot on string-keyed/unreachable nested-source paths), 127 (LogicalOrAllSubExprNegation — condition always true but shipped catalog has no Update-base params on RPC results), 128 (ArrayOneItem — no carrier has >1 field), 129 (UnwrapArrayUnique — no duplicate tables), 130 (UnwrapArrayValues — no duplicate keys). Reasons: observational equivalence / unreachable with shipped catalogues.

`git status --porcelain` for source: clean. Only new test file `?? tests/Schema/Mirror/EndpointCoverageKillsTest.php` (plus pre-existing lane artifacts).

Test file: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/EndpointCoverageKillsTest.php`
