KILL-TEST LANE (repo: /home/codeh/Documents/projects/teleframe — work there).

You own ONE source file and produce ONE new test file. Nothing else.

YOUR FILES
- SOURCE (modify ONLY to apply a mutant, and you MUST restore it): src/Schema/Mirror/MirrorCatalog.php
- TEST (you create it): tests/Schema/Mirror/MirrorCatalogKillsTest.php
- WORK TREE (your survivor list with exact mutant diffs): /tmp/mutation-worktree/schema-mirror/Mirror/MirrorCatalog.php.md

Every other file is OFF LIMITS. Do not edit phpunit XMLs, do not edit other sources, do not run `git add`, do not commit, do not run Infection. Never run the full test suite.

SETUP: `cd /home/codeh/Documents/projects/teleframe && export TELEFRAME_MYSQL_SKIP=1`

CONTEXT: the schema-mirror mutation slice measured Total 1252 · Killed 773 · Escaped 478, Covered MSI under the 80% gate. Your file has 67 survivors; each survived because NO test asserted on the behaviour it changed.

KILL PROTOCOL — for each survivor in your work tree:
1. Read the work tree entry: mutant id, line, mutator name, exact unified diff.
2. Apply that diff to the SOURCE file by hand with the Edit tool.
3. Run ONLY your test file: `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror/MirrorCatalogKillsTest.php` — it MUST fail (red). If it still passes, record that mutant as unkillable and move on.
4. Restore: `git checkout -- src/Schema/Mirror/MirrorCatalog.php` (verify `git diff -- src/Schema/Mirror/MirrorCatalog.php` is empty).
5. Run the test file again — it MUST pass (green).
Record the red output for at least two mutants and the green output after restore.

CONTAMINATION: other lanes run in parallel in the same working tree, each mutating its own source file. Run `git status --porcelain` before and after each mutant run. If a source file that is not yours is modified while you run, `sleep 20` and re-check until restored, then re-run. Never finish with your source file mutated.

EQUIVALENCE: if a mutant cannot be killed because original and mutant are observationally identical, or the branch is unreachable with the shipped catalogues, record the reason. Do NOT write a test that asserts nothing.

TEST FILE RULES
- PHPUnit 12, `declare(strict_types=1)`, namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror (match neighbours).
- Must run alone via `vendor/bin/phpunit <file>`.
- No `preg_*()` anywhere.
- Fast. Build the catalogue once in setUp: TlParser::parseFile(dirname(__DIR__, 3).'/schema/sources/TL_telegram_v227.tl') + SchemaArtifacts::catalog() + MirrorCatalog::load(...) as in tests/Schema/Mirror/MirrorChunkDecomposerKillsTest.php. Prefer querying real catalogue facts over inventing tables, but you may also construct MirrorCatalog directly if it is cheap.
- Do not touch tests/Schema/Mirror/*FocusedTest.php (another agent owns those).

REPORT BACK
1. Table: mutant id · file:line · mutator · KILLED yes/no · which test method.
2. RED evidence for at least two killed mutants.
3. GREEN evidence of the final run.
4. Mutants not killed, each with reason.
5. `git status --porcelain` at the end — only your new test file as `??`, no modified source.
6. Absolute path of the test file you created.
Do not claim a kill you did not see go red.

RED evidence (mutant 131, line 79 DecrementInteger): test `test_declared_peer_scope_index_zero_skipped` errored with `MirrorSchemaException: tf_x: base[0] 'id' ignores the enclosing scope...`.

RED evidence (mutant 194, line 906 UnwrapArrayValues): test `test_nested_sources_is_list` failed "Failed asserting that an array is a list."

GREEN final run: `OK (43 tests, 47 assertions)`.

Mutants not killed (reason): 136, 137 (json_decode depth unobservable on shipped catalog); 139, 141 (array_values removal no-op on list input); 184 (carrier value never read); 185 (paramFor only reached on validated carriers); 188, 189, 190 (cast removals yield same validation outcome); 193 (context cast removal still throws same); 196, 197 (no duplicate constructor names across types).

git status --porcelain: src/Schema/Mirror/MirrorCatalog.php clean; only tests/Schema/Mirror/MirrorCatalogKillsTest.php added by this lane.

Test file: /home/codeh/Documents/projects/teleframe/tests/Schema/Mirror/MirrorCatalogKillsTest.php
