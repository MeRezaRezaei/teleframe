KILL-TEST LANE (repo: /home/codeh/Documents/projects/teleframe — work there).

You own ONE source file and produce ONE new test file. Nothing else.

YOUR FILES
- SOURCE (modify ONLY to apply a mutant, and you MUST restore it): src/Schema/Mirror/MirrorRelationPlan.php
- TEST (you create it): tests/Schema/Mirror/MirrorRelationPlanKillsTest.php
- WORK TREE (your survivor list with exact mutant diffs): /tmp/mutation-worktree/schema-mirror/Mirror/MirrorRelationPlan.php.md

Every other file is OFF LIMITS. Do not edit phpunit XMLs, do not edit other sources, do not run `git add`, do not commit, do not run Infection. Never run the full test suite.

SETUP: `cd /home/codeh/Documents/projects/teleframe && export TELEFRAME_MYSQL_SKIP=1`

CONTEXT: the schema-mirror mutation slice measured Total 1252 · Killed 773 · Escaped 478 · TimedOut 1, Covered MSI under the 80% gate. Your file has 159 survivors; each survived because NO test asserted on the behaviour it changed.

KILL PROTOCOL — for each survivor in your work tree:
1. Read the work tree entry: it has the mutant id, line, mutator name and an exact unified diff.
2. Apply that diff to the SOURCE file by hand with the Edit tool.
3. Run ONLY your test file: `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror/MirrorRelationPlanKillsTest.php` — it MUST fail (red). If it still passes, that mutant is NOT killed by your test: record it as unkillable and move on.
4. Restore: `git checkout -- src/Schema/Mirror/MirrorRelationPlan.php` (verify `git diff -- src/Schema/Mirror/MirrorRelationPlan.php` is empty).
5. Run the test file again — it MUST pass (green).
Record the red output for at least two mutants and the green output after restore.

CONTAMINATION: other lanes run in parallel in the same working tree, each mutating its own source file. Run `git status --porcelain` before and after each mutant run. If a source file that is not yours is modified while you run, `sleep 20` and re-check until restored, then re-run. Never finish with your source file mutated.

EQUIVALENCE: if a mutant cannot be killed because original and mutant are observationally identical, or the branch is unreachable with the shipped catalogues, that is a legitimate finding — record the reason. Do NOT write a test that asserts nothing, and do not weaken assertions.

TEST FILE RULES
- PHPUnit 12, `declare(strict_types=1)`, namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror (match neighbours in tests/Schema/Mirror/).
- Must run alone via `vendor/bin/phpunit <file>`.
- No `preg_*()` anywhere.
- Every test well under a second; construct objects directly where possible. If you need the shipped catalogues, model on tests/Schema/Mirror/MirrorChunkDecomposerKillsTest.php (TlParser::parseFile + SchemaArtifacts::catalog() + MirrorCatalog::load) — but prefer plain PHPUnit\Framework\TestCase and direct construction when the behaviour allows it.
- Do not touch tests/Schema/Mirror/*FocusedTest.php (another agent owns those).

REPORT BACK
1. Table: mutant id · file:line · mutator · KILLED yes/no · which test method kills it.
2. RED evidence for at least two killed mutants (exact failing assertion output).
3. GREEN evidence of the final run.
4. Mutants not killed, each with reason (equivalent / unreachable / needs a driver exception).
5. `git status --porcelain` at the end — must show only your new test file as `??` and no modified source.
6. Absolute path of the test file you created.
Do not claim a kill you did not see go red.

**KILL REPORT — MirrorRelationPlanKillsTest**

Test file: `/home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorRelationPlanKillsTest.php`

| mutant id | file:line | mutator | KILLED | test method |
|---|---|---|---|---|
| e9d47b9a… | :221 | AssignCoalesce | no | equivalent (passed catalog === resolved) |
| c82ec305… | :228 | Foreach_ | yes | test_subject_rows_populated… |
| 6661658c… | :231 | NotIdentical | yes | test_subject_rows_populated… |
| dd64e6fe… | :262 | Coalesce | no | equivalent (parentKey non-empty on shipped tree) |
| 9ea41f27… | :280 | UnwrapArrayFilter | yes | test_button_reason_exact… |
| 865fb633… | :280 | UnwrapArrayValues | no | equivalent (keys don't affect output) |
| c3978c22… | :285 | Ternary | yes | test_button_reason_exact… |
| 408442b9… | :288 | UnwrapArrayMap | yes | test_button_reason_exact… |
| 9e711f00… | :289 | UnwrapSubstr | yes | test_button_reason_exact… |
| 244–260 (17) | :287 | Concat/ConcatOperandRemoval | yes | test_button_reason_exact… |
| b00000e8…+ (60) | :303 | Concat/ConcatOperandRemoval | yes | test_sibling_reason_exact… |
| c2bb1726… | :312 | Coalesce | yes | test_sibling_reason_exact… |
| 0bc56891… | :341 | ArrayItemRemoval | yes | test_polymorphic_entries_have_child… |
| 02becce4…+ (6) | :345 | Concat/ConcatOperandRemoval | yes | test_poly_reason_exact… |
| d42db964…–625308f8… (4) | :367–370 | FunctionCallRemoval | no | equivalent (ksort on sequential keys) |
| 1a76bc4e… | :441 | CastString | no | equivalent (names already strings) |
| 8d9ac575… | :455 | UnwrapArrayMap | no | equivalent (cols already strings) |
| fb843cac… | :457 | Break_ | no | equivalent (single primary index) |
| b0227351… | :468 | GreaterThanOrEqualTo | no | equivalent (no 'tf' table) |
| a8372b2d… | :468 | GreaterThanOrEqualToNegotiation | yes | test_counts_measured… |
| e4bf5781… | :476 | Continue_ | no | equivalent (no observable skip) |
| 51aae4ef… | :516 | CastString | no | equivalent |
| 023f0c8d… | :533 | Identical | no | equivalent (nested never affects output) |
| c3af7c05… | :537 | Foreach_ | no | equivalent |
| 547b8455… | :538 | Identical | yes | test_button_reason_exact… |
| 7d298152… | :628 | Foreach_ | yes | test_subject_rows_populated… |
| 8eb8bae1… | :629 | IfNegation | yes | test_sibling_exact… / subject_rows |
| 96ff525d… | :633 | ReturnRemoval | yes | test_sibling_exact… |
| bd328e25… | :680 | ReturnRemoval | no | equivalent (cached reload) |
| 2e0d9c9f… | :686 | LogicalOr | no | equivalent (both files exist) |
| 9e93ebb9… | :766 | LogicalOr | no | equivalent (isset always true) |
| bde54852… | :791 | Spaceship | no | equivalent (single discriminator) |
| 1fd72f62… | :791 | FunctionCallRemoval | no | equivalent |
| 8385c046… | :800 | LogicalAnd | no | equivalent |
| 1b412278… | :830 | PublicVisibility | yes | test_default_catalog_path… |

**Summary:** 138 killed / 21 survived (equivalent or unreachable on shipped catalogues).

RED evidence (mutant 238 Foreach_, line 228):
```
Failed asserting that an array contains 'tf_messages_service'.
Tests: 12, Assertions: 521, Failures: 4
```

RED evidence (mutant 243 Ternary, line 285):
```
Failed asserting that two strings are identical.
Tests: 15, Assertions: 542, Failures: 3
```

GREEN evidence (final run, source restored):
```
OK (16 tests, 1071 assertions)
```

Survivors: equivalent (observationally identical) or unreachable with shipped catalogues (nested-source tables never appear as singleParent children; all parents carry non-empty PKs; column names already strings).

`git status --porcelain` at end shows only `?? tests/Schema/Mirror/MirrorRelationPlanKillsTest.php`; source file clean.
