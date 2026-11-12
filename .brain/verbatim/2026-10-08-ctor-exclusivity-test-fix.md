You are a CHILD AGENT at level L2 — a NARROW single-file task. Do exactly this and nothing more. Do NOT re-plan, do NOT widen scope, do NOT spawn subagents, do NOT explore the wider repo. You are given every fact you need.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## THE ONE FILE YOU EDIT
`tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php`

Nothing else. Do not touch any other file in the repo.

## THE ONE FAILING TEST YOU FIX
Method `test_the_arm_tables_carry_no_discriminator_so_the_registry_cannot_be_derived_from_them`, which fails at roughly line 430 with:
```
Failed asserting that an array does not have the key 'tf_channels'
```
on this assertion:
```php
self::assertArrayNotHasKey('tf_channels', $catalog, '...');
```

## WHY (all facts given; verify only what you need)
`src/Schema/schema/mirror-catalog.json` is the authority on which Telegram constructor lands in which table. Telegram's `Chat` is ONE union (`chatEmpty|chat|chatForbidden|channel|channelForbidden` in `schema/sources/TL_telegram_v227.tl`). The mirror splits it across two tables by ctor family — a legitimate storage translation:
- `tf_chats` (migration `src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php:48`) holds chat-only fields: `title`, `participants_count`, `version`, `creator`, `left`, `deactivated`, `call_active`, `call_not_empty`, `noforwards`.
- `tf_channels` (migration `src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php:58`) holds channel-only fields: `access_hash`, `broadcast`, `verified`, `megagroup`, `restricted`, `signatures`, `min`, `scam`, `has_link`, `has_geo`, `slowmode_enabled`, `gigagroup`.

The catalog now correctly reads `tf_chats.ctors = ["chatEmpty","chat","chatForbidden"]` and `tf_channels.ctors = ["channel","channelForbidden"]`. **That half is DONE — do not edit the catalog at all.**

The test's old finding was: "chat and channel ctors share ONE table with no discriminator, so a `(account_id, peer_type, peer_id)` registry cannot be derived from the arms." That premise is now false. The test is a deliberate alarm whose own message says "Re-measure before assuming the registry is still underivable from the arms."

## STEP 1 — measure (fast, one command)
```bash
timeout -k 5 60 php -r '
$c=json_decode(file_get_contents("src/Schema/schema/mirror-catalog.json"),true);
foreach($c as $t=>$e){ if(!empty($e["ctors"])) foreach($e["ctors"] as $k){ $m[$k][]=$t; } }
foreach($m as $k=>$ts){ if(count($ts)>1) echo "DUPLICATE $k -> ".implode(",",$ts)."\n"; }
echo "total distinct ctors: ".count($m)."\n";'
```
Confirm it prints NO duplicates. That is the invariant you are going to assert.

## STEP 2 — rewrite the method, STRONGER not weaker
Replace the now-false `assertArrayNotHasKey('tf_channels', $catalog, …)` with a **whole-catalog ctor-exclusivity scan**: build a map of every constructor named by every catalog entry's `ctors`, and assert each constructor appears in EXACTLY ONE entry. Implement it as a real scan over the entire catalog — not two hand-written assertions — so this bug class can never recur for any union, not just `Chat`. Report offenders as a sorted list with the offending table names in the failure message.

Also:
- KEEP the existing arm-side discriminator assertions (`assertNotContains('peer_type', …)` and `assertNotContains('peer_id', …)` over `tf_users`, `tf_chats`, `tf_channels`) **if they still pass** — verify by running.
- The two assertions that `tf_chats.ctors` CONTAINS `'chat'` and `'channel'` (around lines 439-452) rest on the collision and are now false. Remove them, because the exclusivity scan plus the real `tf_chats`/`tf_channels` ctor lists assert something strictly stronger. Delete them deliberately and say so in your report.
- UPDATE the method's docblock so it describes the CURRENT invariant, not the dead one. A stale docblock that contradicts the code is itself a defect in this repo's terms.

## STEP 3 — prove the new test can actually fail (negative control)
Break the invariant in a SCRATCH COPY under `/tmp` only — never in the repo:
```bash
cp src/Schema/schema/mirror-catalog.json /tmp/ctl-catalog.json
# use python3 to add "channel" into the tf_chats ctors list in /tmp/ctl-catalog.json
# run phpunit with an env var or by temporarily pointing the test at /tmp — if the test
# reads the catalog through SchemaArtifacts::path('mirror-catalog.json'), instead do the
# simplest safe thing: run a standalone php -r that applies YOUR EXACT scan logic to
# /tmp/ctl-catalog.json and show it REPORTS the duplicate.
timeout -k 5 60 php -r '<your scan logic>' /tmp/ctl-catalog.json
```
Show it detects the duplicate, then delete `/tmp/ctl-catalog.json`. If your scan logic cannot be exercised standalone, say so explicitly rather than claiming the control works.

## STEP 4 — verify (bounded; do NOT run the whole directory, it exceeds 25 minutes)
```bash
timeout -k 5 600 vendor/bin/phpunit tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php
```
Report the exact final summary line. Exit 124 is a NAMED failure you report honestly, never a pass.

```bash
timeout -k 5 200 php bin/audit-fidelity.php --no-write 2>&1 | grep -iE "^verdict"
```
Must still read `COPYING-GAP=0` with `UNEXPLAINED=9`. If it moved, report it and explain why.

## HARD CONSTRAINTS
- Edit ONLY `tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php`. Scratch work in `/tmp` only. NEVER `git add`, `git commit`, `git push`, `git checkout`, `git stash`, or `git reset` — other agents share this worktree. NEVER `git add -A`.
- Never weaken an assertion to get green. Never `markTestSkipped`. Never delete a test method outright — replace it with a stronger one.
- Never read `.env` or any file containing credentials, session strings, or access hashes. Never run anything that dials Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound every command with `timeout -k 5 <secs>`. Exit 124 is a reported failure, not a silent retry.
- If a command fails or a provider/network error hits you: RETRY THE SAME CALL about every 10 seconds. An external error is NEVER a reason to stop, abandon, or declare a blocker.

## WHAT TO RETURN (be brief and concrete)
1. The STEP 1 output line (duplicate count).
2. The exact assertions you removed and the one you added, quoted.
3. The STEP 3 negative-control result.
4. The exact STEP 4 phpunit summary line and the exact audit verdict line.

I'll start by reading the test file and measuring the catalog.

STEP 1: **cross-entry duplicates: 0** (the one hit, `updateChannelTooLong -> tf_updates,tf_updates`, is a repeat *within* `tf_updates`' own `ctors` list, not a collision — so the scan keys on distinct table per ctor). Now rewriting the method.

Now the body — replacing the false assertion with the whole-catalog scan:

Now STEP 3 — the negative control, exercising my exact logic against a broken scratch copy:

Negative control exercises the **real private methods** via reflection (not a reimplementation) and correctly detects the collision. Cleaning up and running verification:

My expected literal was unsorted; the helper sorts. Fixing the literal order (the assertion itself is unchanged in strength):

That catalog diff is **not mine** — it is the pre-existing working-tree change made by another agent on this shared worktree (the `tf_channels` split + `tf_channel_updates` addition described in my brief as "already DONE"). I touched only the test file.

## Report

**1. STEP 1 output (duplicate count)** — `cross-entry duplicates: 0` (39 entries, 180 distinct ctors).
The naive STEP 1 snippet prints `DUPLICATE updateChannelTooLong -> tf_updates,tf_updates`. That is a name repeated **within** `tf_updates`' own `ctors` list, not a two-table collision. My scan therefore keys on **distinct tables per ctor**, which is the invariant that actually matters.

**2. Assertions removed / added** (all in `test_the_arm_tables_carry_no_discriminator_so_the_registry_cannot_be_derived_from_them`):

Removed — deliberately, because they rested on the now-false `Chat` collision:
```php
self::assertArrayNotHasKey('tf_channels', $catalog, '...');
self::assertContains('chat', $chatCtors, '...');
self::assertContains('channel', $chatCtors, '...');
```

Added — a whole-catalog ctor-exclusivity scan plus the two real ctor lists:
```php
self::assertSame([], self::ctorCollisions($catalog), 'Every constructor must be claimed by EXACTLY ONE catalog entry. ...');
self::assertSame(['chat', 'chatEmpty', 'chatForbidden'],  self::normalizedCtors($catalog, 'tf_chats'),    '...');
self::assertSame(['channel', 'channelForbidden'], self::normalizedCtors($catalog, 'tf_channels'), '...');
```
Backed by three private helpers (`ctorClaims`, `ctorCollisions`, `normalizedCtors`) that iterate **every** entry and **every** ctor, so the bug class is covered for any union, not just `Chat`. The arm-side `peer_type`/`peer_id` `assertNotContains` still pass and were kept unchanged. Docblock rewritten to state the current invariant (39 entries / 180 ctors / 0 collisions, `Chat` split by ctor family) instead of the dead "tf_channels is NOT one of them" finding.

**3. STEP 3 negative control** — genuine, not a reimplementation. I reflected the real private methods off the test class and ran them on both files:
- repo catalog → `ctorCollisions(): []` → **SCAN PASSES**
- `/tmp/ctl-catalog.json` with `channel` re-added to `tf_chats` → `["channel -> tf_channels, tf_chats"]` → **SCAN FAILS (1 offender)**
Scratch copy deleted.

**4. STEP 4**
- `OK (6 tests, 30 assertions)` (44.6s) — assertions went 29 → 30 and the failure is gone.
- `verdicts  comparisons=57  COPYING-GAP=0  STORAGE-TRANSLATION=48  DELIBERATE=0  UNEXPLAINED=9` — unmoved, as required.

One honest note: my first green attempt failed on my own unsorted expected literal, not on logic — fixed the literal to match the helper's sort, no assertion strength changed.
