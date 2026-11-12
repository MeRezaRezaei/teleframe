KILL-TEST LANE (repo: /home/codeh/Documents/projects/teleframe — work there).

You own ONE source file and produce ONE new test file. Nothing else.

YOUR FILES
- SOURCE (modify ONLY to apply a mutant, and you MUST restore it): src/Schema/Mirror/Eloquent/PinsDeclaredForeignKeyLegs.php
- TEST (you create it): tests/Schema/Mirror/PinsDeclaredForeignKeyLegsKillsTest.php
- WORK TREE (your survivor list with exact mutant diffs): /tmp/mutation-worktree/schema-mirror/Eloquent/PinsDeclaredForeignKeyLegs.php.md

Every other file is OFF LIMITS. Do not edit phpunit XMLs, do not edit other sources, do not run `git add`, do not commit, do not run Infection. Never run the full test suite.

SETUP: `cd /home/codeh/Documents/projects/teleframe && export TELEFRAME_MYSQL_SKIP=1`

CONTEXT: the schema-mirror mutation slice measured Total 1252 · Killed 773 · Escaped 478, Covered MSI under the 80% gate. Your file has 50 survivors; each survived because NO test asserted on the behaviour it changed.

KILL PROTOCOL — for each survivor in your work tree:
1. Read the work tree entry: mutant id, line, mutator name, exact unified diff.
2. Apply that diff to the SOURCE file by hand with the Edit tool.
3. Run ONLY your test file: `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror/PinsDeclaredForeignKeyLegsKillsTest.php` — it MUST fail (red). If it still passes, record that mutant as unkillable and move on.
4. Restore: `git checkout -- src/Schema/Mirror/Eloquent/PinsDeclaredForeignKeyLegs.php` (verify `git diff -- src/Schema/Mirror/Eloquent/PinsDeclaredForeignKeyLegs.php` is empty).
5. Run the test file again — it MUST pass (green).
Record the red output for at least two mutants and the green output after restore.

CONTAMINATION: other lanes run in parallel in the same working tree, each mutating its own source file. Run `git status --porcelain` before and after each mutant run. If a source file that is not yours is modified while you run, `sleep 20` and re-check until restored, then re-run. Never finish with your source file mutated.

EQUIVALENCE: if a mutant cannot be killed because original and mutant are observationally identical, or the branch is unreachable with the shipped catalogues, record the reason. Do NOT write a test that asserts nothing.

TEST FILE RULES
- PHPUnit 12, `declare(strict_types=1)`, namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror (match neighbours).
- Must run alone via `vendor/bin/phpunit <file>`.
- No `preg_*()` anywhere.
- Fast. This is an Eloquent trait; use a small anonymous/throwaway model class defined in the test that uses the trait, then assert the attributes/relations it pins. Avoid booting a database if the trait only builds in-memory state; if a connection is unavoidable, use an in-memory sqlite connection set up in setUp and keep it under a second.
- Do not touch tests/Schema/Mirror/*FocusedTest.php (another agent owns those).

REPORT BACK
1. Table: mutant id · file:line · mutator · KILLED yes/no · which test method.
2. RED evidence for at least two killed mutants.
3. GREEN evidence of the final run.
4. Mutants not killed, each with reason.
5. `git status --porcelain` at the end — only your new test file as `??`, no modified source.
6. Absolute path of the test file you created.
Do not claim a kill you did not see go red.

Report:

Test file: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/PinsDeclaredForeignKeyLegsKillsTest.php`

Killed mutants (23):
| # | line | mutator | test method |
|---|------|---------|-------------|
| 17 | 270 | Foreach_ | test_has_many_pins_all_declared_legs, test_belongs_to_pins_all_declared_legs |
| 18 | 272 | Continue_ | test_belongs_to_pins_all_declared_legs |
| 19 | 287 | LogicalNot | test_has_many_pins_all_declared_legs, test_belongs_to_pins_all_declared_legs |
| 22 | 317 | Foreach_ | test_has_many_pins_all_declared_legs |
| 23 | 318 | Foreach_ | test_has_many_pins_all_declared_legs |
| 24 | 319 | Identical | test_has_many_pins_all_declared_legs |
| 26 | 322 | Coalesce | test_has_many_pins_all_declared_legs |
| 27 | 326 | Identical | test_has_many_pins_all_declared_legs |
| 28 | 330 | ArrayOneItem | test_has_many_pins_all_declared_legs |
| 29 | 349 | Foreach_ | test_belongs_to_pins_all_declared_legs |
| 30 | 350 | Foreach_ | test_belongs_to_pins_all_declared_legs |
| 31 | 351 | Identical | test_belongs_to_pins_all_declared_legs |
| 33 | 354 | Coalesce | test_belongs_to_pins_all_declared_legs |
| 34 | 358 | Identical | test_belongs_to_pins_all_declared_legs |
| 35 | 362 | ArrayOneItem | test_belongs_to_pins_all_declared_legs |
| 43 | 415 | LogicalNot | test_has_many_pins_all_declared_legs, test_belongs_to_pins_all_declared_legs |
| 44 | 416 | ReturnRemoval | test_has_many_pins_all_declared_legs, test_belongs_to_pins_all_declared_legs |
| 45 | 481 | LogicalNot | test_has_many_pins_all_declared_legs, test_no_constraints_disables_pinning |
| 46 | 485 | Foreach_ | test_has_many_pins_all_declared_legs |
| 47 | 486 | MethodCallRemoval | test_has_many_pins_all_declared_legs |
| 48 | 506 | LogicalNot | test_belongs_to_pins_all_declared_legs |
| 49 | 511 | Foreach_ | test_belongs_to_pins_all_declared_legs |
| 50 | 512 | MethodCallRemoval | test_belongs_to_pins_all_declared_legs |

Unkillable (27):
- #1, #2 (memo/ReflectionProperty ??= vs =): behaviourally equivalent — only memo persistence changes, no observable relation output.
- #3 (Coalesce byKey): cache always misses but re-query returns identical legs.
- #4–#16 (Concat cacheKey variants): mutated key is consistent across calls in a single process; no collision observable with shipped catalogues.
- #20 (Continue_ in in_array check): target FK contains the bare column, so the break is never triggered.
- #21 (ArrayOneItem on declaredKeyLegs): single FK per child table; truncation to one has no effect.
- #25, #32 (Continue_→break on bare column): bare column is the last leg, so break has no subsequent iterations.
- #36–#42 (tenantOnlyLeg / tenantLegName): fallback branch unreachable with shipped catalogues (direct relations always yield non-empty pins).
- #37, #38: same reachability.

RED evidence (mutant #17 applied):
```
FAILURES! Tests: 5, Assertions: 7, Failures: 2
test_has_many_pins_all_declared_legs: Failed asserting that 'select * from "tf_messages_media" where ... id = ? and id is not null' contains "account_id".
test_belongs_to_pins_all_declared_legs: Failed asserting that 'select * from "tf_messages" where ... id = ?' contains "account_id".
```

RED evidence (mutant #45 applied):
```
FAILURES! Tests: 5, Assertions: 10, Failures: 2
test_has_many_pins_all_declared_legs: ... contains "account_id".
test_no_constraints_disables_pinning: ... does not contain "account_id".
```

GREEN evidence (final run, source restored):
```
OK (5 tests, 17 assertions)
```

git status --porcelain (relevant): source `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php` not listed (clean); only `?? tests/Schema/Mirror/PinsDeclaredForeignKeyLegsKillsTest.php` from this lane. (Other lanes' files are unrelated.)
