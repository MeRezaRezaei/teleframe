You are a CHILD AGENT at level L1. You OWN exactly ONE goal: rewrite one tripwire test to assert a stronger invariant, and get `tests/Schema/Mirror` green. You may spawn subagents (L2, then L3). You must NOT touch migrations, generated models, `src/Schema/schema/mirror-shape.json`, `docs/schema/fidelity-audit.md`, `.opencode-ci/**`, or the catalog's ctor lists, and you must NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## State: the first half of this work is ALREADY DONE — do not redo it
The duplicate-constructor collision is **already resolved** in `src/Schema/schema/mirror-catalog.json`:
- `tf_chats.ctors` = `["chatEmpty","chat","chatForbidden"]`
- `tf_channels.ctors` = `["channel","channelForbidden"]`

No Telegram constructor is claimed by two entries any more. Verify this yourself before starting, but do NOT edit those lists again.

**What is NOT done, and is your entire assignment:** the tripwire test was never rewritten, so it still fails.

## The failing test
`tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php`
→ `test_the_arm_tables_carry_no_discriminator_so_the_registry_cannot_be_derived_from_them`

It currently fails at (around line 430):
```php
self::assertArrayNotHasKey('tf_channels', $catalog, 'tf_channels is now a catalog entry, so the "no arm carries a discriminator" finding may have changed. Re-measure before assuming the registry is still underivable from the arms.');
```

Read that method in full (roughly lines 370-450) including its docblock. **It is a deliberate alarm, not a regression to silence**, and its own failure message instructs: re-measure, then update.

## What it was protecting, and why the world changed
Telegram's `Chat` is ONE union: `chatEmpty|chat|chatForbidden|channel|channelForbidden` (verify the line numbers in `schema/sources/TL_telegram_v227.tl`). The mirror physically splits that union across two tables by ctor family — a legitimate STORAGE-TRANSLATION:
- `src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php:48` — `tf_chats` holds chat-only fields: `title`, `participants_count`, `version`, `creator`, `left`, `deactivated`, `call_active`, `call_not_empty`, `noforwards`.
- `src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php:58` — `tf_channels` holds channel-only fields: `access_hash`, `broadcast`, `verified`, `megagroup`, `restricted`, `signatures`, `min`, `scam`, `has_link`, `has_geo`, `slowmode_enabled`, `gigagroup`, …

No channel-only field exists on `tf_chats`. So the OLD finding — "`peer_type = 2` (chat) and `peer_type = 3` (channel) share one row-space of one table with no discriminator, so a `(account_id, peer_type, peer_id)` registry cannot be derived from the arm tables" — rested on chat and channel ctors sharing ONE table. That is no longer the case.

## Your assignment, in order

1. **Re-derive, from measurement, whether the registry is still underivable from the arm tables.** Determine: with chat ctors in `tf_chats` and channel ctors in `tf_channels`, can a `(account_id, peer_type, peer_id)` registry now be derived? Which column would carry `peer_type`, and does it exist? Inspect the actual arm-table columns (read the create migrations, and boot the schema if the repo's test harness makes that easy). Report your measured answer with evidence — do not reason from assumption.

2. **Rewrite that test method to assert what is actually true now, and make it STRONGER than what it replaces — never weaker, and never delete the method.** The natural stronger invariant is **ctor-exclusivity**: every constructor named by ANY catalog entry's `ctors` appears in EXACTLY ONE entry. That makes this whole bug class unrepeatable for every union, not just `Chat`. Implement it as a real scan over the whole catalog, not a hand-written pair of assertions. Also KEEP the arm-side discriminator assertions (`peer_type`/`peer_id` absent from `tf_chats` and `tf_channels`) if your measurement shows they still hold, and DROP any assertion your measurement shows is now false — but say explicitly which ones you dropped and why.
   - The test must be **read as data where the repo convention already does so** (it reads the catalog as JSON rather than hardcoding), and it must still fail loudly if the invariant breaks.

3. **Verify the rewritten test genuinely fails when its invariant is violated.** Prove the control is not a no-op: temporarily introduce a duplicate ctor claim (or otherwise break exclusivity) in a SCRATCH COPY under `/tmp`, point the test at it, and show it fails; then restore. Use `/tmp` only — never leave a scratch file in the repo. If you cannot do this safely, say so explicitly rather than claiming the control works.

4. **Run the file, then the directory.** The directory currently fails with 6 failures before a timeout:
   - `timeout -k 5 600 vendor/bin/phpunit tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php`
   - `timeout -k 5 1500 vendor/bin/phpunit tests/Schema/Mirror`
   Report exit 124 as a NAMED failure, never as a pass. **Enumerate EVERY remaining failing test name and its assertion.** For each failure classify it as: (a) another consequence of the duplicate-ctor collision, (b) a count that legitimately moved because three fabricated tables (`tf_channel_participants_inviter`, `tf_channel_participants_kicked_by`, `tf_channel_participants_promoted_by`) were folded away into scalar columns, or (c) an unrelated pre-existing failure. Fix (a) and (b) properly — by correcting the stale expectation to the MEASURED value, with a comment explaining what moved and why — never by loosening or deleting the gate.

5. **Prove the audit did not regress.** `timeout -k 5 200 php bin/audit-fidelity.php --no-write 2>&1 | grep -iE "^verdict|COPYING-GAP|UNEXPLAINED"`. The baseline you must not regress is `COPYING-GAP=0` with `UNEXPLAINED=9` (4 blind parents: `tf_bot_infos_description`, `tf_store_buckets`, `tf_update_routing`, `tf_updates_pts`). If your change moves `UNEXPLAINED`, report it and explain why.

## Hard constraints
- NEVER fabricate a constructor, relation, or parent. "Cannot be attributed" is a correct answer; an invented mapping is a defect.
- Never weaken, skip, `markTestSkipped`, or delete an assertion to get green. A test that no longer protects anything must be REPLACED by one that does.
- Do NOT touch: migrations, `src/Schema/Generated/**`, `src/Teleframe/Mirror/Models/**`, `src/Schema/schema/mirror-shape.json`, `docs/**`, `.opencode-ci/**`, and do NOT edit the catalog's `ctors` lists. Do NOT run `bin/generate-mirror-shape.php`. Do NOT use `git add -A`. Do NOT commit or push — the orchestrator stages and commits. Do NOT use `git checkout`/`git stash`/`git reset` (other agents share this worktree).
- NEVER read `.env` or any file containing credentials, session strings, or access hashes. NEVER run anything that dials Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Every command bounded with `timeout -k 5 <secs>`. Exit 124 is a NAMED failure you report, never a silent retry loop.
- If a command fails, or a provider/network/429/AI-lost error hits you: RETRY THE SAME CALL about every 10 seconds. An external error is NEVER a reason to stop, narrow scope, or declare a blocker. The only authorities that may stop you are the orchestrator or a human.
- Write your findings into `docs/agent-registry.md` (append a row at the tail) as your first action, per the repo's LAW 11 registration convention, including your level, goal, and what you must not touch.

## What to return
1. Your measured answer on registry derivability, with `file:line` evidence.
2. The rewritten test and a precise statement of why the new invariant is STRONGER than the old one.
3. The negative-control result from step 3 (proof the test fails when the invariant is broken), or an explicit statement that you could not perform it.
4. The exact summary lines for the file and for the directory, plus EVERY remaining failure enumerated with its classification and its fix or explicit reason for being out of scope.
5. The audit line proving `COPYING-GAP=0` did not regress.

I'll start by registering myself in the agent registry, then work the assignment.

Registering first, then measuring.

Measurement complete. Now running the file to enumerate every failure.
