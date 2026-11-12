You are a CHILD AGENT at level L1. You OWN exactly ONE goal: resolve the duplicate-constructor collision between `tf_chats` and `tf_channels` in the mirror catalog, and re-derive the tripwire test that exists to detect it. You may spawn subagents (L2, then L3). You must NOT touch migrations, generated models, `src/Schema/schema/mirror-shape.json`, `.opencode-ci/**`, or commit/push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## The defect (already diagnosed — verify it yourself, then fix it)
`src/Schema/schema/mirror-catalog.json` is the authority on **which Telegram constructor lands in which table**. A constructor must land in exactly ONE entry. It currently does not:

- `tf_chats.ctors` = `["chatEmpty","chat","chatForbidden","channel","channelForbidden"]`
- `tf_channels.ctors` = `["channel","channelForbidden"]`   ← added by a concurrent lane today

So `channel` and `channelForbidden` are claimed by BOTH tables. That is the bug.

## Why the split is legitimate and `tf_chats` is the stale side
Telegram's `Chat` is ONE union: `chatEmpty|chat|chatForbidden|channel|channelForbidden` (see `schema/sources/TL_telegram_v227.tl` — verify the line numbers yourself). The mirror physically splits that union across two tables by ctor family, which is a legitimate STORAGE-TRANSLATION:

- `src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php:48` — `tf_chats` holds chat-only fields: `title`, `participants_count`, `version`, `creator`, `left`, `deactivated`, `call_active`, `call_not_empty`, `noforwards`.
- `src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php:58` — `tf_channels` holds channel-only fields: `access_hash`, `broadcast`, `verified`, `megagroup`, `restricted`, `signatures`, `min`, `scam`, `has_link`, `has_geo`, `slowmode_enabled`, `gigagroup`, …

No channel-only field exists on `tf_chats`. So `tf_chats` cannot faithfully hold a channel row, and its `channel`/`channelForbidden` ctor claims are stale — the catalog was simply never updated to match the DDL that has been shipped since the beginning.

## The tripwire that fired, and what it asks for
`tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php::test_the_arm_tables_carry_no_discriminator_so_the_registry_cannot_be_derived_from_them` currently FAILS with:
```
Failed asserting that an array does not have the key 'tf_channels'
```
It is a **deliberate alarm**, not a regression to silence. Its own failure message says: *"tf_channels is now a catalog entry, so the 'no arm carries a discriminator' finding may have changed. Re-measure before assuming the registry is still underivable from the arms."* Read its docblock (around lines 370-395) for the finding it protects.

The finding: because `tf_chats` held BOTH chat and channel ctors with no discriminator column, `peer_type = 2` (chat) and `peer_type = 3` (channel) landed in the same row-space of the same table, so a `(account_id, peer_type, peer_id)` registry could NOT be derived from the arm tables.

**Your job is to resolve the collision and RE-DERIVE that finding — not to delete the test and not to weaken it.** Specifically:

1. Verify my diagnosis above against the real files and the TL (do not take it on faith; if I am wrong, say so and fix the real problem instead).
2. Remove `channel` and `channelForbidden` from `tf_chats.ctors` in `src/Schema/schema/mirror-catalog.json`, so every `Chat` ctor lands in exactly one entry. Follow the file's existing formatting conventions EXACTLY — it uses 1-space indent; a whole-file rewrite would reformat ~2200 lines, so make a surgical edit.
3. Then RE-DERIVE, from evidence, whether the `(account_id, peer_type, peer_id)` registry is still underivable from the arm tables now that chat and channel ctors live in different tables. Answer this by measuring: does `tf_chats` or `tf_channels` carry a discriminator that would let a registry be derived? Which arm column would carry `peer_type`?
4. Rewrite that test method to assert the invariant that is actually true NOW, and make it **STRONGER than what it replaces**, not weaker. The natural stronger invariant is **ctor-exclusivity**: every Telegram constructor named by any catalog entry's `ctors` appears in exactly ONE entry — so this class of bug can never recur, for any union, not just `Chat`. Also keep or re-state the arm-side discriminator assertions (`peer_type`/`peer_id` absent from the arm tables) if they still hold.
   - If your measurement shows the arms now ARE attributable, say so plainly and make the test assert the corrected fact. Never leave a test asserting something you have not measured.
5. Run the test and every sibling in that file: `timeout -k 5 600 vendor/bin/phpunit tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php`. Report the exact summary line.
6. Then run the whole directory, which is currently FAILING with 6 failures before a timeout. Use a bound sized to reality and REPORT exit 124 as a named failure rather than hiding it: `timeout -k 5 1500 vendor/bin/phpunit tests/Schema/Mirror`. **Enumerate EVERY failing test name and its assertion.** If failures other than this tripwire remain, determine for each whether it is (a) another consequence of the duplicate-ctor collision, (b) a count that legitimately moved, or (c) an unrelated pre-existing failure — and fix (a) and (b) properly, never by loosening the gate.
7. Confirm your catalog edit is valid JSON and that the fidelity audit still runs to completion: `timeout -k 5 60 php -r 'json_decode(file_get_contents("src/Schema/schema/mirror-catalog.json"), true, 512, JSON_THROW_ON_ERROR); echo "catalog json OK\n";'` and `timeout -k 5 200 php bin/audit-fidelity.php --no-write 2>&1 | grep -iE "^verdict|COPYING-GAP|UNEXPLAINED"`. The baseline you must not regress is `COPYING-GAP=0`, and `UNEXPLAINED=9` (4 blind parents: `tf_bot_infos_description`, `tf_store_buckets`, `tf_update_routing`, `tf_updates_pts`). If your change moves UNEXPLAINED, report it and explain why.

## Hard constraints
- NEVER fabricate a constructor, relation, or parent. If the honest answer is "this cannot be attributed", that is a correct outcome.
- Never weaken, skip, or delete an assertion to get green. A test that no longer protects anything must be REPLACED by one that does.
- Do NOT touch: migrations, `src/Schema/Generated/**`, `src/Teleframe/Mirror/Models/**`, `src/Schema/schema/mirror-shape.json`, `docs/schema/fidelity-audit.md`, `.opencode-ci/**`. Do NOT run `bin/generate-mirror-shape.php`. Do NOT use `git add -A`. Do NOT commit or push — the orchestrator stages and commits.
- NEVER read `.env` or any file containing credentials, session strings, or access hashes. NEVER run anything that dials Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Every command bounded with `timeout -k 5 <secs>`. Exit 124 is a NAMED failure you report, never a silent retry loop.
- If a command fails, or a provider/network/429/AI-lost error hits you: RETRY THE SAME CALL about every 10 seconds. An external error is NEVER a reason to stop, narrow scope, or declare a blocker.

## What to return
1. Your independent verification of the diagnosis, with `file:line` for every claim.
2. The exact catalog edit you made.
3. Your measured answer to question 3 (is the registry still underivable from the arms?) with the evidence.
4. The rewritten test, and why the new invariant is STRONGER than the one it replaces.
5. The exact test summary lines, and EVERY remaining failure in tests/Schema/Mirror enumerated with its classification (a/b/c) and its fix or its explicit reason for being out of scope.
6. The audit line proving `COPYING-GAP=0` did not regress.

I'll start by verifying the diagnosis against the real files.

The TL filename in my brief doesn't exist. Let me find the real source and confirm the layer.

Baseline confirmed. Now measuring the arms directly.

Diagnosis confirmed. Now the surgical edit.

Now let me measure question 3 properly against the real DDL, not assumptions.

Baseline preserved. Now let me boot the real DDL and measure the arms empirically.
