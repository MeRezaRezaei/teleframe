KILL-TEST LANE (repo: /home/codeh/Documents/projects/teleframe — work there).

You own ONE source file and produce ONE new test file. Nothing else.

YOUR FILES
- SOURCE (modify ONLY to apply a mutant, and you MUST restore it): src/Schema/Mirror/MirrorTableResolver.php
- TEST (you create it): tests/Schema/Mirror/MirrorTableResolverKillsTest.php
- WORK TREE (your survivor list with exact mutant diffs): /tmp/mutation-worktree/schema-mirror/Mirror/MirrorTableResolver.php.md

Every other file is OFF LIMITS. Do not edit phpunit XMLs, do not edit other sources, do not run `git add`, do not commit, do not run Infection. Never run the full test suite.

SETUP: `cd /home/codeh/Documents/projects/teleframe && export TELEFRAME_MYSQL_SKIP=1`

CONTEXT: the schema-mirror mutation slice measured Total 1252 · Killed 773 · Escaped 478, Covered MSI under the 80% gate. Your file has 77 survivors; each survived because NO test asserted on the behaviour it changed.

KILL PROTOCOL — for each survivor in your work tree:
1. Read the work tree entry: mutant id, line, mutator name, exact unified diff.
2. Apply that diff to the SOURCE file by hand with the Edit tool.
3. Run ONLY your test file: `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror/MirrorTableResolverKillsTest.php` — it MUST fail (red). If it still passes, record that mutant as unkillable and move on.
4. Restore: `git checkout -- src/Schema/Mirror/MirrorTableResolver.php` (verify `git diff -- src/Schema/Mirror/MirrorTableResolver.php` is empty).
5. Run the test file again — it MUST pass (green).
Record the red output for at least two mutants and the green output after restore.

CONTAMINATION: other lanes run in parallel in the same working tree, each mutating its own source file. Run `git status --porcelain` before and after each mutant run. If a source file that is not yours is modified while you run, `sleep 20` and re-check until restored, then re-run. Never finish with your source file mutated.

EQUIVALENCE: if a mutant cannot be killed because original and mutant are observationally identical, or the branch is unreachable with the shipped catalogues, record the reason. Do NOT write a test that asserts nothing.

TEST FILE RULES
- PHPUnit 12, `declare(strict_types=1)`, namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror (match neighbours).
- Must run alone via `vendor/bin/phpunit <file>`.
- No `preg_*()` anywhere.
- Fast: use a small hand-built MirrorCatalog from the shipped catalogue, or the shipped catalogue via TlParser::parseFile(dirname(__DIR__, 3).'/schema/sources/TL_telegram_v227.tl') + SchemaArtifacts::catalog() + MirrorCatalog::load, modelled on tests/Schema/Mirror/MirrorChunkDecomposerKillsTest.php. Prefer one shared setUp over per-test catalogue loads.
- Do not touch tests/Schema/Mirror/*FocusedTest.php (another agent owns those).

REPORT BACK
1. Table: mutant id · file:line · mutator · KILLED yes/no · which test method.
2. RED evidence for at least two killed mutants.
3. GREEN evidence of the final run.
4. Mutants not killed, each with reason.
5. `git status --porcelain` at the end — only your new test file as `??`, no modified source.
6. Absolute path of the test file you created.
Do not claim a kill you did not see go red.
