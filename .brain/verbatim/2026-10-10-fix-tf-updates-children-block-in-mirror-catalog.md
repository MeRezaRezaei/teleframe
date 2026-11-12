You are a CHILD AGENT at level L1. You OWN exactly ONE goal: repair an over-declared `children` block in the mirror catalog that is making four real tests fail. You may nest subagents (L2/L3). You must NOT touch migrations, generated models, `mirror-shape.json`, `docs/**`, `.opencode-ci/**`, or commit/push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## EXECUTION ADVICE (hard-won in this session)
The `tests/Schema/Mirror` classes boot a real DB and are slow-ish but tractable: running three of them took ~100 seconds. Run phpunit with `timeout -k 5 900` and redirect to `/tmp/<name>.log`, then read the log. Do NOT pipe phpunit into `head`/`tail`.

## THE DEFECT — diagnosed, verify it then fix it
A previous lane enriched `src/Schema/schema/mirror-catalog.json` with TL provenance for `tf_updates` and added this `children` block (lines ~2114+):

```json
["status","FK→UserStatus"], ["action","FK→SendMessageAction"], ["messages","1:N child"],
["channel","BIGINT NOT NULL"], ["chat","BIGINT NOT NULL"], ["user","BIGINT NOT NULL"],
["peer","TEXT NOT NULL"], ["from","TEXT NOT NULL"], ["message","TEXT NOT NULL"]
```

**The catalog's `children` convention names COLUMNS OF THE PARENT TABLE ITSELF, not nested types.** Proof from known-good entries:
- `tf_chats.children` = `[["access_hash","BIGINT NOT NULL"], ["migrated_to","FK→InputChannel"], ["admin_rights","FK→ChatAdminRights"], …]` — every one is a real column on the `tf_chats` table.
- `tf_bot_infos.children` = `[["description","TEXT NOT NULL"], ["description_photo","FK→Photo"], …]` — real columns on `tf_bot_infos`.

The last six entries are NOT columns of `tf_updates`. `channel`, `chat`, `user`, `peer`, `from`, `message` are Telegram **nested type names** (`Update.channel`, `Update.chat`, …), and this mirror already stores each as its **own child table**: `tf_updates_channel`, `tf_updates_chat`, `tf_updates_user`, `tf_updates_peer`, `tf_updates_from`, `tf_updates_message` all exist in `src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php` (e.g. `tf_updates_channel` is created at line 152 with columns `channel_id`, primary `[account_id, seq, position]`). Declaring the nested type's NAME as a scalar column of `tf_updates` makes the resolver emit columns the shipped DDL does not have.

## THE FOUR FAILING TESTS (measured, current)
```
1) ResolvedColumnsMatchShippedDdlTest::test_no_write_reachable_table_lacks_a_column_the_resolver_emits
   "7 resolver-emitted column(s) the shipped DDL does not declare:
    tf_updates_messages.value, tf_updates_channel.channel, tf_updates_chat.chat,
    tf_updates_user.user, tf_updates_peer.peer, tf_updates_from.from, tf_updates_message.message"
   at tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php:201
2) ResolvedColumnsMatchShippedDdlTest::test_the_columns_the_ddl_declares_but_the_resolver_never_emits_are_exactly_the_measured_set
   "the DDL-only column set changed. 97 now, 27 measured on 2026-10-04"
3) ResolvedColumnsMatchShippedDdlTest::test_the_audited_reachable_set_is_the_one_the_write_path_walks
   "Failed asserting that 40 is identical to 36."
4) ScalarVectorChildColumnMatchesShippedDdlTest::test_every_scalar_vector_child_value_column_exists_in_the_shipped_ddl
   "Failed asserting that an array contains 'value'." at tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php:158
```

## YOUR JOB
1. **Verify my diagnosis from the source** before changing anything. Read `tf_updates`' actual `Schema::create` columns and confirm none of `channel/chat/user/peer/from/message/messages` is a column of `tf_updates`. Confirm the six child tables exist. If I am wrong, say so and fix the real problem instead.
2. **Fix the catalog `children` for `tf_updates`** so it declares only what is true: the real scalar columns of `tf_updates` (`pts`, `pts_count`, `qts`, `date`, `max_id`, `top_msg_id`, `folder_id`, `still_unread_count`), the genuine relationship markers (`status` → `FK→UserStatus`, `action` → `FK→SendMessageAction`), and `messages` → `1:N child` (it is a real `Vector<Message>`). Remove the six entries that name nested types as if they were scalar columns. Follow the file's existing formatting EXACTLY (1-space indent; a whole-file rewrite would reformat ~2200 lines, so edit surgically).
   - Also AUDIT the other three entries the same lane added — `tf_channels`, `tf_channel_updates`, `tf_update_differences` — for the SAME class of mistake: any `children` entry whose name is a nested TYPE rather than a real column of that table. Fix any you find the same way. This is the general form of the bug; do not stop at the one table.
3. **Decide honestly whether the nested-type→child-table relationship still needs recording.** The goal of the catalog work was to let the auditor attribute these tables' columns to Telegram. If dropping those entries re-creates `UNEXPLAINED` rows, that is a real trade-off — report it, do not paper over it. The correct target is: no fabricated columns, and the audit's baseline must not regress below `COPYING-GAP=0` / `UNEXPLAINED=9`.
4. **Reconcile the count constants ONLY if they are genuinely stale as a result of this fix.** Tests 2 and 3 assert measured constants (`27 measured on 2026-10-04`, `36`, `97`). Read what each measures. If the value moved because the catalog no longer declares fabricated columns, update the constant to the NEW MEASURED value and add a comment saying exactly what changed and why. **Never bump a number silently, never loosen it into a range, never skip the test.** If after your fix a constant returns to its ORIGINAL value, that is the best outcome — prefer it and say so.
5. **Prove the gates still work.** Re-run the three classes and report the verbatim summary. Then:
   - `timeout -k 5 200 php bin/audit-fidelity.php --no-write 2>&1 | grep -iE "^verdict"` — must still be `COPYING-GAP=0`, `UNEXPLAINED=9`. If it moved, explain why.
   - `timeout -k 5 400 php bin/generate-mirror-shape.php --check > /tmp/shape.log 2>&1; echo $?` — must exit 0 (redirect to a file; piping to head/tail turns green into a SIGPIPE 255).
6. **Then run the FULL `tests/Schema/Mirror` directory** in the background and report the verbatim summary. Baseline before this uncommitted work: `OK (206 tests, 2754 assertions)`. Report measured numbers only.

## HARD CONSTRAINTS
- You may edit `src/Schema/schema/mirror-catalog.json` and test files. You may NOT edit migrations, `src/Schema/Generated/**`, `src/Teleframe/Mirror/Models/**`, `src/Schema/schema/mirror-shape.json`, `docs/**`, `.opencode-ci/**`. Do NOT run `bin/generate-mirror-shape.php` in write mode.
- NEVER `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`. Other agents share this worktree. NEVER `git add -A`.
- NEVER read `.env` or any file with credentials, session strings, or access hashes. NEVER run anything that dials Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. Exit 124 is a NAMED failure you report.
- If a command fails or a provider/network/429/AI-lost error hits you: RETRY THE SAME CALL about every 10 seconds, indefinitely. An external error is NEVER a reason to stop, narrow scope, or declare a blocker.
- Append a row to `docs/agent-registry.md` (tail) as your first action with your level, goal, and files you must not touch.

## WHAT TO RETURN
1. Your verification of the diagnosis with `file:line`.
2. The exact catalog diff you made, and whether you found the same mistake in the other three entries.
3. Whether `UNEXPLAINED` moved, and the trade-off if it did.
4. The verbatim summary line for the three classes AND for the full directory.
5. The audit verdict line and the `--check` exit code.
6. Anything you could not honestly fix, with the reason.

I'll start by registering myself, then verify the diagnosis.

Diagnosis partially confirmed — but note `pts`/`status` etc. are **not** columns of `tf_updates` either. Let me read the tests and resolver to get the conventions exactly right.

The drift is much bigger than one block (40 roots vs 36, 97 DDL-only vs 27). Let me see exactly what the previous lane changed.

All four tables ARE shipped. The real drift is 4 new catalog roots. Let me start the baseline test run while I read the migrations.

Key question: can the catalog express a child table whose column name differs from the field name? Let me read `fromShape`.

Verification complete. Now the surgical edit — remove the 7 fabricated entries from `tf_updates.children`.

Now let me measure the new reachable set and DDL-only set precisely before touching any constant.

Tests 1 and 4 are green. Now measuring the audit verdict and the shape check.

Audit regressed too (`COPYING-GAP=4`, `UNEXPLAINED=10`) and shape is STALE. I must determine whether *my* edit caused that or the lane's four roots.

The 4 COPYING-GAPs are migration FKs, not catalog entries. I need a rigorous before/after — let me measure in an isolated temp copy rather than mutate the shared file.

Decisive: HEAD gives `UNEXPLAINED=51` (blind), not 9. Let me confirm my edit is verdict-neutral and find where the `UNEXPLAINED=9` baseline is recorded.

My edit may be verdict-neutral, but I must prove it. Let me reconstruct the lane's pre-my-edit catalog and audit it.

Decisive result. Let me pin the exact delta.

The audit hints at the fix: declare `peer`/`from` with an `FK→` marker. Let me test that fast in the probe.

FK→Peer decomposes to `user_id/chat_id/channel_id` — also wrong. The six are definitively inexpressible in this catalog convention. Now reconciling the constants.

Now apply both constant updates to the test file.

Both green. Now the full directory run in background plus syntax checks.

While that runs — proving the shape staleness is pre-existing, not mine.
