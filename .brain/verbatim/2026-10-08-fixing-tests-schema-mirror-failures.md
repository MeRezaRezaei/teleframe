You are a CHILD AGENT at level L1. You OWN exactly ONE goal: make `tests/Schema/Mirror` pass. You may nest subagents (L2, then L3) — and you SHOULD, because these tests boot a real database and are SLOW; run independent test classes in parallel subagents rather than serially in one context. You must NOT touch migrations, generated models, the catalog's ctor lists, `docs/**`, or `.opencode-ci/**`, and you must NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## CRITICAL EXECUTION ADVICE (learned the hard way in this session)
The `tests/Schema/Mirror` suite is SLOW — booting the shipped dial takes minutes per class, and a naive serial run of the directory exceeds 25 minutes. **Always run phpunit in the BACKGROUND writing to `/tmp/<name>.log`, then poll the log.** Never call a long phpunit run in the foreground; it will be killed and you will lose the result. Use `timeout -k 5 <secs>` sized generously (1500-3000s) INSIDE the backgrounded command.

## Current measured state
The whole directory was run and showed failures at test indices 66, 67, 69, 72, 73 of 206. Mapping those indices through `vendor/bin/phpunit tests/Schema/Mirror --list-tests` points at these classes (VERIFY this mapping yourself — do not trust it blindly):

1. `tests/Schema/Mirror/RepeatedEntityConvergesTest.php`
   - `test_an_unclassifiable_failure_still_raises_on_this_path`
   - `test_a_user_repeated_while_a_concurrent_writer_commits_converges`
2. `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`
   - `test_no_write_reachable_table_lacks_a_column_the_resolver_emits`
3. `tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php`
   - `test_every_scalar_vector_child_value_column_exists_in_the_shipped_ddl`
   - `test_a_saved_star_gift_collection_id_lands_in_the_shipped_table_with_its_real_values`

**First job: get the EXACT failure list.** Run the three classes above in the background, and capture every failure verbatim: test name, the failing assertion message, and `file:line` of the failing assertion. Do not proceed on the index mapping alone.

## What changed in the working tree (uncommitted) — the likely cause
A concurrent lane, with its work already verified, did the following:
1. Folded three fabricated single-column tables away onto their parent as scalar columns, via a new forward-only migration `src/Laravel/Migrations/2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php`:
   - `tf_channel_participants_inviter`, `tf_channel_participants_kicked_by`, `tf_channel_participants_promoted_by` → scalar columns on `tf_channel_participants`.
2. Regenerated the model layer and `src/Schema/schema/mirror-shape.json` (261 model files, down from 264 — exactly the 3 folded tables).
3. Enriched `src/Schema/schema/mirror-catalog.json` with TL provenance for `tf_channels`, `tf_updates`, `tf_channel_updates`, `tf_update_differences`, and removed the duplicate `channel`/`channelForbidden` ctor claims from `tf_chats`.
4. Fixed one tripwire test (`PolymorphicRelationsResolveThroughTfPeersTest.php`) — now `OK (6 tests, 30 assertions)`, so that class is DONE; do not touch it.

So the failures are most likely **stale expectations that legitimately moved** because three tables no longer exist and columns moved onto a parent. The repo's own hard-won lesson (recorded in `docs/decisions.md`) is: **a gate that scrapes `Schema::create` asserts what the dial once CREATED, not what it PRODUCES**, and **a migration's constants are not its table list** — only what is actually passed to `drop` counts as retired. Expect pins like `EXPECTED_TENANT_TABLES`, `MEASURED_RELATIONS`, relation-population counts, and per-table column lists to have moved.

## How to fix each failure — the rule
For EACH failure, decide from evidence which side is wrong:
- If the code's shape is correct and the TEST's expectation is stale because a table was legitimately folded or a column legitimately moved, update the test to the **MEASURED** value and add a comment saying exactly what moved, why, and where it is measured. Never just bump a number silently.
- If the CODE is wrong, fix the code.
- **Never** weaken an assertion, never loosen a count into a range, never `markTestSkipped`, never delete a test, never allow-list a failure away. A red test is the pipeline working.
- Be especially careful about STAGE-vs-FINAL semantics: a migration legitimately sees a pre-fold table count at its point in the dial, and `2026_10_04_000700` pins 264 for that reason. Do NOT "fix" a stage pin to match the final dial.

## Proof obligations
1. **Negative controls.** For each expectation you change, PROVE the gate can still fail: show that with the corrected invariant removed/broken the test fails, and that you restored it. If you cannot prove this for a given change, say so explicitly instead of claiming the gate is sound.
2. **No collateral.** After the three classes pass, run the FULL directory in the background and report the verbatim summary line. Baseline for comparison: before this uncommitted work it was `OK (206 tests, 2754 assertions)`; the tripwire fix moved that class 29→30 assertions, so a small honest move is expected. Report the real numbers, measured — never copied.
3. **The audit must not regress.** `timeout -k 5 200 php bin/audit-fidelity.php --no-write 2>&1 | grep -iE "^verdict"` must still read `COPYING-GAP=0` with `UNEXPLAINED=9` (4 blind parents: `tf_bot_infos_description`, `tf_store_buckets`, `tf_update_routing`, `tf_updates_pts`). If it moved, explain why.
4. **Regeneration stays reproducible.** `timeout -k 5 400 php bin/generate-mirror-shape.php --check` — write output to a file and check the exit code, do NOT pipe it to `head`/`tail` (a SIGPIPE from the pipe makes a green gate look like exit 255). Must exit 0.

## Hard constraints
- You MAY edit test files and, if genuinely required, `bin/audit-fidelity.php`. You may NOT edit migrations, `src/Schema/Generated/**`, `src/Teleframe/Mirror/Models/**`, `src/Schema/schema/mirror-shape.json`, the catalog's ctor lists, `docs/**`, or `.opencode-ci/**`. Do NOT run `bin/generate-mirror-shape.php` in write mode.
- NEVER `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`. Other agents share this worktree; NEVER `git add -A`.
- NEVER read `.env` or any file containing credentials, session strings, or access hashes. NEVER run anything that dials Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. Exit 124 is a NAMED failure you report, never a silent retry and never reported as a pass.
- If a command fails, or a provider/network/429/AI-lost error hits you: RETRY THE SAME CALL about every 10 seconds, indefinitely. An external error is NEVER a reason to stop, narrow scope, abandon a failing test, or declare a blocker. The only authorities that may stop you are the orchestrator or a human.
- Register yourself by appending a row to `docs/agent-registry.md` (tail) as your first action, with your level, goal, and the files you must not touch.

## What to return
1. The exact failure list: test name, assertion message, `file:line`.
2. Per failure: which side you changed and WHY, with the evidence and the measured value.
3. Your negative-control results for each changed expectation.
4. The verbatim full-directory summary line.
5. The audit verdict line and the `--check` exit code.
6. Anything you could not honestly fix, with the reason.

I'll start by registering myself, then get the exact failure list.

Registered. Now kicking off the three classes in parallel background runs.

Three background runs launched. While they boot, let me read the three test files.

Now let me check the background runs' progress while I examine the migration.

`RepeatedEntityConvergesTest` is actually GREEN — the index mapping was wrong. Let me see the real failures.

`RepeatedEntityConvergesTest` is green — mapping was wrong. Real failure is `tf_updates_messages`. Let me check the res run and the catalog diff for `tf_updates`.

Now I have the real picture — and it's bigger than the brief's hypothesis. Let me launch the full-directory baseline and investigate the catalog change.

Proof of cause: with the committed catalog the gate is clean. Let me reconcile my probe's 30 vs the test's 27.
