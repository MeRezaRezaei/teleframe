You are an L2 agent (narrow operations) in the teleframe repo at /home/me/Documents/projects/teleframe, branch `main`. You own EXACTLY the slice below — a citation-drift repair plus a generated-artifact refresh. Do not re-plan it, do not widen it, do not spawn subagents (you may NOT).

# Context

Three commits landed today that INSERTED lines into `src/Schema/Mirror/MirrorFactWriter.php`, which shifted every `file:line` citation pointing into it. Three citations are now stale and were correct at `35ed3d90`:

1. `src/Schema/Mirror/MirrorTableResolver.php:479` cites `MirrorFactWriter.php:284` — should now be `:299`
2. `src/Schema/Mirror/MirrorTableResolver.php:481` cites `:472` for the `else { throw $e; }` arm — should now be `:651`
3. `tests/Schema/Mirror/StarSubscriptionKeyingLeavesNoModellingGapTest.php:81` cites `:410` — should now be `:546`

**Do NOT trust those target line numbers blindly — they came from another agent's reading.** Your first job is to RE-RESOLVE each one yourself: open `src/Schema/Mirror/MirrorFactWriter.php`, find what the citing comment says the target IS, and report the line that actually holds it. If an agent's number is wrong, the code wins — say so.

Then there is a second, separate item:

4. `tests/Schema/Mirror/RelationGraphIsCurrentTest.php::test_the_generated_graph_is_byte_identical_to_a_fresh_run` is FAILING because `docs/schema/mirror-relation-graph.md` records commit `1a282c28` while `git log -1 -- src/Laravel/Migrations/` is now `737d095d`. `docs/schema/mirror-relation-graph.md` is a GENERATED artifact stamped with the migrations commit it was generated from. Regenerate it with `timeout -k 5 120 php bin/generate-relation-graph.php`, then confirm with `timeout -k 5 120 php bin/generate-relation-graph.php --check`. **Never hand-edit it.**

# Files you own
- `src/Schema/Mirror/MirrorTableResolver.php` (edit the two citations ONLY — touch nothing else in this file)
- `tests/Schema/Mirror/StarSubscriptionKeyingLeavesNoModellingGapTest.php` (edit the one citation ONLY)
- `docs/schema/mirror-relation-graph.md` (regenerate only, never hand-edit)

A sibling agent is concurrently creating `tests/Schema/Mirror/RelationConstraintTestCase.php` and `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php`. DO NOT touch those two files.

**Edit scope is tight:** in `MirrorTableResolver.php` and the star-subscription test, change ONLY the line numbers inside comments/docblocks. If you believe a comment's *claim* is wrong beyond its line number, report it — do not rewrite the prose.

# Hard constraints
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **A comment carrying a wrong number is a defect** — that is this entire task.
- **Never weaken an assertion.** Do not touch any assertion; these are comments.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **Never hand-edit `docs/schema/mirror-relation-graph.md`** — regenerate it.
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.**
- Stage explicit paths. NEVER `git add -A`.

# Registry gate — FIRST ACTION, BEFORE reading anything
Append a line to `docs/agent-registry.md` (it exists and is now tracked; append to the table) with: agent id `open_code/CitationDrift-Graph`, LEVEL L2, rung execute, parent L0 orchestrator, artifact the three files above, start time, and the timestamp of that first action.

# Shared worktree etiquette
A sibling agent works in the same repo concurrently. Stage explicit paths only. If you hit `git: index.lock exists`, wait a few seconds and retry (up to 3 times) — never delete a lock you did not create. Never run `git checkout`, `git stash`, `git reset`, `git clean`.

# Verify before you commit
- `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` — the previously-failing `RelationGraphIsCurrentTest` must now PASS. Quote the real summary line.
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — must be clean.

# Report back (this is your whole deliverable)
1. Your registry line.
2. For EACH of the three citations: what the comment claims the target is, the line you verified it at, and whether the other agent's number was right or wrong.
3. Any OTHER stale citation you found in the files you own while looking — report, don't necessarily fix.
4. The relation-graph regeneration: the command output, and confirmation that `--check` passes.
5. The phpunit summary line showing `RelationGraphIsCurrentTest` green.
6. phpstan result.
7. The commit SHA.

I'll start with the registry gate, then re-resolve each citation myself.

Registry line appended. Now re-resolving the citations myself.

All three resolved. Now the edits — citation 1 (const,284→299):

Now the relation-graph regeneration:

Only the stamp changed. Now scanning for other stale citations into `MirrorFactWriter.php` repo-wide:

Verifying the other citations that target the drifted file:

Citations verified. Now the gates:

666 tests green. Isolating the previously-failing test to prove it:

Both gates clean. Staging explicit paths only:

All work committed. Report:

## 1. Registry lineAppended to `docs/agent-registry.md` as the first action (before any reading):

```
| 2026-10-04T08:46:08+02:00 | `open_code/CitationDrift-Graph` | L2 | execute | L0 orchestrator | `src/Schema/Mirror/MirrorTableResolver.php` (2 citations), `tests/Schema/Mirror/StarSubscriptionKeyingLeavesNoModellingGapTest.php` (1 citation), `docs/schema/mirror-relation-graph.md` (regenerate only) | 2026-10-04T08:46:08+02:00 | 2026-10-04T08:46:08+02:00 |
```

## 2. The three citations — re-resolved independently

All three of the other agent's numbers were **right**, but I verified each against the current file rather than trusting them, and one thing it got could not have been read off the old file.

| # | Comment claims the target is | Verified at | Agent's number |
|---|---|---|---|
| `MirrorTableResolver.php:479` | `MirrorFactWriter::VALUE_NOT_STORABLE_MYSQL_CODES` = `[1265, 1364, 1366, 1406]` | **299** | 299 — **correct** |
| `MirrorTableResolver.php:481` | the `else { throw $e; }` fall-through arm | **651** (`} else {` at 650) | 651 — **correct** |
| `StarSubscriptionKeying…Test.php:81` | the unmapped-clue string asserted below | **546** | 546 — **correct** |

Two things worth reporting that the brief did not state:

- **Citation 2's OLD number was already wrong, by 2 lines.** At `35ed3d90` the file had `} else {` at 469 and `throw $e;` at 470 — so the old `:472` pointed at a closing brace two lines past the throw, never at the throw itself. `:651` is therefore *more* accurate than the number it replaces, not merely equal. The claim (a strict-mode 1264 falls through to a raise) is true as written.
- **Citation 2 has a second `else` in the file at 846** (`$deferred[$blocker][] = $scan`, unrelated to error handling). I confirmed 650/651 is the value-fault arm and 846 is the topological deferral — no ambiguity.

Also confirmed for citation 1: the constant's *value* is unchanged (`[1265, 1364, 1366, 1406]`), so the surrounding prose claim ("1264 is NOT in it") is still true — only the pointer was stale.

**Path correction:** the brief gave the star-subscription test as `tests/Schema/Mirror/StarSubscriptionKeyingLeavesNoModellingGapTest.php`. That file does not exist; the real path is `tests/Schema/StarSubscriptionKeyingLeavesNoModellingGapTest.php` (one level up, flat under `tests/Schema/`, matching the repo's flat layout for `Schema` suites). I edited the real file — same artifact, wrong directory in the brief.

## 3. Other stale citations found (reported, not fixed — not my files)

A repo-wide sweep for `MirrorFactWriter.php:<n>` turned up four live-code hits plus records:

- **`tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php:55` — genuinely STALE.** Cites `MirrorFactWriter.php:21-22` for the quoted prose *"An ingest path that feeds a child before its parent…"*. That sentence now lives at **line 24** (the section opens at 23). Same defect class as my slice, still red. Not mine; reporting.
- **`docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:183` — STALE.** Cites `:983` for `primaryKeyColumns()`. The method is now at **1210**. Note `docs/decisions.md:23` records the remap as `:983 → :1002`, so **that remap is itself stale too** (1002 → 1210). Dated plan + decisions records, so left alone.
- **`src/Laravel/Migrations/2026_09_29_000200_create_tf_messages_rich_message_table.php:67` and `tests/Ingest/RichMessageChildPlacesRowTest.php:48` — both cite `:116`.** `:116` is still inside the correct docblock section ("The line drawn here: a column the shipped DDL does not have is a MODELLING GAP"), but the section now *opens* at `:110`. Imprecise rather than falsified — low priority.
- **`tests/Schema/Mirror/RepeatedEntityConvergesTest.php:128` cites `:523`.** `:523` is `$rows = $this->parentFirst($db, $rows, $graph);` — consistent with the claim about a flat `{table, row}` list. Looks live, and that file is a concurrent sibling's, so I did not go deeper.
- **`IngestGateCommand.php:208,218-223`** (cited on line 82 of my test file) — I checked these too, since my file owns the citation. `:208` is the `$holds` computation and `218-223` is the `unmappedClues`-alone branch with its error. **Both correct**; that file has not drifted.

No prose claim needed rewriting; every drift was purely a shifted line number.

## 4. Relation-graph regeneration

```
$ timeout -k 5 120 php bin/generate-relation-graph.php
wrote docs/schema/mirror-relation-graph.md at commit 737d095d
  tables 270 (tf_ 266) · with FK 53 · without FK 213 · constraints 54rc=0

$ timeout -k 5 120 php bin/generate-relation-graph.php --check
fresh at commit 737d095d
rc=0
```

Never hand-edited — regenerated only. The diff is **2 insertions / 2 deletions**: only the two commit-stamp lines (`<!-- measured at commit … -->` and the `Generated by … at commit …` line) moved `1a282c28 → 737d095d`. **The graph body was already current** — the test was red purely on the stale stamp. Re-ran `--check` after committing: still `fresh`, confirming it tracks the migrations head rather than HEAD.

## 5. PHPUnit — `RelationGraphIsCurrentTest` green

Full required scope:

```
$ timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest
Time: 03:40.562, Memory: 225.00 MB

OK, but some tests were skipped!
Tests: 666, Assertions: 24719, Skipped: 2.
```

Exit 0. **Zero failures, zero errors** (the 2 skips are the pre-existing opt-in live gates). The2 skips are unrelated to my change. Isolated proof of the previously-failing test:

```
$ timeout -k 10 300 vendor/bin/phpunit --filter RelationGraphIsCurrentTest
OK (7 tests, 17 assertions)
```

## 6. phpstan

```
$ timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
 [OK] No errors
```

Exit 0, clean.

## 7. Commit

```
19f58c86a9fc79bb5ec18d5a88515521dbe57a17
fix(citation-drift): re-resolve 3 shifted MirrorFactWriter citations; regenerate relation graph
```

4 files,6 insertions / 5 deletions: the two `MirrorTableResolver.php` comment lines, the one star-subscription comment line, the two relation-graph stamp lines, plus my registry line. Staged explicit paths only — never `git add -A`. I never touched `RelationConstraintTestCase.php` or `RelationConstraintsAreEnforcedTest.php`, and I left the untracked `docs/decisions.md` (another agent's) alone. No Telegram, no `.env`, no backfill/migrate/daemon/regenerate, no credential values read or printed. The full diff is three integers — no assertion was weakened.

One caveat on the gates: they were run against a tree where a sibling's test files were concurrently being written and have since been committed by that sibling. Both gates were green for my change; if you want them re-confirmed against the merged sibling commit, that belongs to the L1 that owns the merge.
