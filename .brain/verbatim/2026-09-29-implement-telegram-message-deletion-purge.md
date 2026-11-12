You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: the mirror records that a message was deleted and never deletes it. **DO NOT SPAWN ANY SUBAGENTS** — a sibling goal failed silently once because its child never returned. Do the work yourself.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. **KEEP EVERY COMMAND UNDER 100 SECONDS.** The shell tool has a hard 120s ceiling; when it fires it kills the shell but leaves the phpunit child running FOREVER as an orphan (two were found alive 6h48m later, deadlocked). If a run aborts, re-run it NARROWER, never raise the limit. Never run a suite that can exceed ~90s. `php bin/reap-orphan-tests.php` checks for leaks.

THE DEFECT — this is the strongest finding of the cycle, because it makes shipped rows WRONG rather than missing. Silent in both directions, no exception, no clue, green migrate.
- `UpdateIngestor.php:254` routes `updateDeleteMessages` / `updateDeleteChannelMessages`; `:496-506` writes the deleted ids into `tf_updates_messages` and does nothing else. There is no delete on that path.
- `src/Teleframe/Ingest/SafeDelete.php` is the WHOLE implementation — it deletes the `tf_messages` row, calls `MessageSearchIndexer::forget()` so the search tokens go too, and dispatches a `MessagesDeleted` event. **It has zero production callers**: `grep -rn SafeDelete src/ bin/` finds only its own declaration and one docblock reference.
- `src/Teleframe/Ingest/Events/MessagesDeleted.php` is likewise declared and never listened to.
- So: an operator deletes a message in Telegram, the mirror keeps the row, and search keeps returning it. Forever, with no signal.
- The FK migration that would have caught the orphan rows, `2026_09_14_299999_create_tf_foreign_keys.php`, wires exactly 3 FKs. 40 `tf_messages*` tables ship; only 2 children cascade. So a delete will leave ~38 tables of orphan rows even once SafeDelete is called.
- Precedent to follow: `UpdateIngestor.php:360` and `:453-462` already purge 17 update child tables — the same class of fix, done for updates, never done for messages. Read that first and match its style.

WHAT TO DELIVER:
1. **Wire SafeDelete into the update path** so a real `updateDeleteMessages` actually deletes. Find the correct point in `UpdateIngestor` — the delete is a side effect of the update, and the ids arrive in the update payload. Be careful about ORDER: the update's own fact row must still be written (the update is itself a fact), and the purge of message children must not delete rows the same update just wrote. Say explicitly why you chose the point you chose.
2. **Give the delete a real child-table purge for the ~38 non-cascading `tf_messages*` children.** Decide between (a) an explicit purge list in the delete path, or (b) declaring the missing foreign keys so the cascade does it, and justify from evidence. Read `MySqlDialPortabilityTest` BEFORE designing if you touch DDL: it forbids specific constructs and, critically, a cascade FK on a token table like `tf_message_search` would delete tokens you may want gone anyway — but check what the test actually forbids. Note that adding FKs means editing or extending the 299999 migration, so a new migration may be cleaner than editing that one.
3. **Decide what "deleted" means for a row that was never mirrored** (an id the mirror never stored) and for `updateDeleteChannelMessages`, and handle both without erroring.
4. **The test is the deliverable and it must prove the whole chain.** It must run the REAL shipped migrations via `tests/Store/ShippedStoreSchema.php::capsuleFor()` (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today). Feed a realistic `updateDeleteMessages` payload and assert: the message row is GONE, the search tokens are GONE, the child rows are GONE, and the update's own fact row SURVIVED. That last one is the assertion that stops a lazy fix that just deletes everything. Prove it bites: before your change the row is still there; after, it is gone. Paste both.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at the top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- Core classes must not call the Laravel container. Log via PSR-3 and RE-THROW — logging never swallows.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**` (the `regen-idempotence` CI job enforces this), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. `docs/verbatim-goals.md` is append-only and main-agent-owned.
- Do NOT edit the DDL of any EXISTING migration. `src/Laravel/Migrations/**` you may ADD to; a migration header COMMENT is acceptable only if a claim in it is false. If you add a migration, raise BOTH ratchets: `tests/Schema/ShipDialGoldenTest.php` (currently `assertLessThanOrEqual(32, ...)`) and `tests/Schema/MySqlDialPortabilityTest.php` (`CURATED_DIAL_COUNT = 32`), each with the reason inline.
- ALREADY KNOWN, do not re-report: the catalog has 52 `FK\u2192` declarations (an ASCII grep for `FK->` misses them); the live TL parse input is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT; `MirrorFactWriter` drops row keys the DDL lacks into `unmappedClues` but treats an EMPTY column listing as "table missing" so `no such table` still raises; the search index is a token table keyed `(account_id, token, id)` with `MessageSearchIndexer::forget()` already handling the token purge; the curated dial is hand-authored (`bin/regenerate` prints `0 tables`).
- SHARED WORKTREE: `AGENTS.md` is the operator's, not yours — leave it. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert anything you did not create.

VERIFICATION — narrow only, each under 100s:
  timeout -k 5 90 vendor/bin/phpunit tests/Ingest 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpunit tests/Schema 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -10
  timeout -k 5 90 php bin/regenerate 2>&1 | tail -2   (twice if you touched a migration; known-good manifest hash aef6e07cc498)
Do NOT run the full suite, `composer verify`, or `TELEFRAME_PG=1` — those belong to GitLab CI and are far too slow for this shell.

REPORT BACK (tight, this exact structure):
1. Where you wired the delete, with file:line, and why that point in the ingest — specifically why the update's own fact row still survives and no row written by the same update is purged.
2. How you handle the ~38 non-cascading children: explicit purge list or new FKs, the trade-off you rejected, and (if you added a migration) both ratchet values old→new plus confirmation that `MySqlDialPortabilityTest`'s forbidden constructs do not bite.
3. Your decisions for a never-mirrored id and for `updateDeleteChannelMessages`, and the evidence behind each.
4. The test name and the row-still-there-before / row-gone-after proof, pasted verbatim, INCLUDING the assertion that the update's own fact row survived and that the search tokens are gone.
5. Every file changed, one line each.
6. Both narrow phpunit runs + phpstan (+ regen idempotence if you added a migration), pasted, with the manifest hash.
7. Anything that contradicts this brief or the extraction's account — say so plainly with evidence.
8. Confirmation you edited no existing migration DDL, nothing under `src/Schema/Generated/**`, no `docs/**`, and staged/committed/pushed nothing.

I'll start by reading the key files to understand the current state.

Now I have the picture. Let me get the exact table list and check how the update-child list is pinned by a test.

Now I'll implement. First `SafeDelete` gets the child purge:

Also update the class docblock to state the delete is idempotent:

Now wire it into `UpdateIngestor`. The right point is at the end of `writeUpdate()`, after the fact row and children are written:

Now the test. It must run real shipped migrations and prove the whole chain.

The wiring works. The listing comes back schema-prefixed (`main.tf_messages_*`); fixing the discovery:

Position is the member's slot index — one member means position 0, not 4:

Found a pre-existing defect: `$first ??= $this->writeUpdate(...)` short-circuits, so only the **first** member of a container is ever written.

This is directly in the blast radius: a delete arriving as a non-first container member is dropped entirely. One-line fix:

All 6 green. Let me check the warning, and add a test that pins the container fix.

Now add a test pinning the container fix:

Clean. Now the "before" proof — stash the src change and confirm the test bites:

6 of 7 fail before the fix. Restoring:

Now the full narrow verification set:

All green, no orphans. `AGENTS.md` / `docs/verbatim-goals.md` were already dirty from another lane — I never touched them. No migration was added, so no regen ratchet change is needed; confirming the manifest is untouched anyway:

Manifest hash `aef6e07cc498` — unchanged, as expected (no migration added).

## 1. Where I wired the delete

`src/Teleframe/Ingest/UpdateIngestor.php:453` — `applyDeleteSideEffect()`, called from `writeUpdate()` at `:429`, the **last** statement before `return $stored`.

Order argument:
- The update's own fact row (`tf_updates`) and every `tf_updates_*` child are already written, and `$stored` has been re-read and verified non-null before the purge runs. The update is a fact — "these ids ceased to exist at pts N" — and it must outlive the operation it describes. Purging first would mean a crash mid-delete leaves messages gone with no record of why.
- **The two cannot collide**, structurally rather than by luck: the purge is scoped to `tf_messages*` + `tf_message_search`, keyed `(account_id, id)`; the update's rows are `tf_updates*`, keyed `(account_id, seq, position)`. Disjoint key spaces. This includes `tf_updates_messages`, the child that *records* the deleted ids — the audit trail of the delete — which is exactly what a "delete everything the payload mentions" fix would destroy.
- Same transaction: `ingest()`/`ingestBatch()` both wrap `ingestImpl`, so the delete and its record commit together or not at all.

**I also had to fix a second, adjacent defect** (`UpdateIngestor.php:478`, now `:480-486`): `writeUpdateContainer()` read `$first ??= $this->writeUpdate(...)`. `??=` short-circuits the **call**, not just the assignment, so a container wrote only its FIRST member and silently dropped the rest. A real `updateDeleteMessages` shares a container with whatever the server batched beside it — position 0 was the lucky case and every other position was a total no-op. This is in the blast radius of the goal (a delete that never happens), so I fixed it and pinned it with its own test.

## 2. The ~38 children: explicit purge list, not FKs

`SafeDelete::MESSAGE_CHILD_TABLES` — 38 names, `src/Teleframe/Ingest/SafeDelete.php:33-77`. Justification from evidence, not taste:

- **The dial already says no.** `2026_09_14_299999_create_tf_foreign_keys.php` header: 3 FKs across 40 `tf_messages*` tables, and the omitted refs are *"deliberate soft routing links (the row may be mirror-id or not yet mirrored); never FK'd"*. A mirror is fed out of order — a child row may legitimately precede its parent — so promoting 38 of those to enforced FKs converts a tolerated write into a hard raise on Postgres.
- **Adding an FK to a table already holding violating rows fails the whole `migrate`** on MySQL and Postgres alike. Any host that has run the mirror seam a while may hold such rows; the cure would then be a data-cleanup migration — strictly more dangerous than the silent orphan this goal removes.
- **`tf_message_search` can't carry one at all**: keyed `(account_id, token, id)` with a 255-char indexed token, and its purge is already owned by `MessageSearchIndexer::forget()`. The one child search actually reads has no cascade available.
- **The precedent exists**: `UpdateIngestor::deleteUpdateChildren()` purges 17 `tf_updates_*` children with a PHP list, same reason.

I also widened the parent set to `['tf_messages', 'tf_messages_service']` — `message` and `messageService` are two curated surfaces over one id space, so a deleted service message was leaking on the identical defect.

**No migration added, so no ratchet was raised.** `MySqlDialPortabilityTest`'s four forbidden constructs (MySQL-1101 bare TEXT default, 3780 signed `account_id`, 1059 FK name >64 chars, 1170 TEXT in PK) are all DDL-scanning rules and cannot bite a PHP-side purge — no DDL was touched at all. `ShipDialGoldenTest` (32) and `CURATED_DIAL_COUNT` (32) are unchanged. `bin/regenerate` manifest hash `aef6e07cc498` — identical to the known-good value.

## 3. Never-mirrored id, and `updateDeleteChannelMessages`

**Never-mirrored id → no-op, never a raise.** Telegram deletes messages this account never received (filtered out of an update gap, or a `messageEmpty` that never placed). `applyDeleteSideEffect` runs *inside* the ingest transaction, so raising would roll back the update's own fact row and the replay would raise again, forever — a routine delete becomes a permanent poison pill. `deleteMessages` removes zero rows and returns 0; the token purge still runs for the full id set, because a token row can outlive its message through any path that writes tokens without the row.

**Channel delete → same code path, same id set.** The curated dial keys both message surfaces `(account_id, id)` and stores **no channel column on the parent**, so no narrower predicate is expressible; inventing one would make channel deletes a silent no-op. `channel_id` is still read and passed as the event's `peerId` so `MessagesDeleted` consumers can scope by peer. Evidence: `writeMessage()` (`UpdateIngestor.php:276-300`) fills `account_id/id/constructor/peer_type/peer_id/date/message` — no channel column exists to filter on.

## 4. The test and the before/after proof

`tests/Ingest/DeleteUpdateRemovesTheMessageTest.php` — 7 tests, 75 assertions. Schema is **executed** via `ShippedStoreSchema::capsuleFor()` over 7 real shipped migration files; the 38 child rows are seeded by **discovering** each table's columns from the live schema, never re-typed.

**BEFORE** (src changes stashed, same test file):

```
1) …::test_a_delete_update_removes_the_message_row_its_tokens_and_its_children
the mirrored row survived the delete
Failed asserting that 1 is identical to 0.
/home/me/Documents/projects/teleframe/tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:117

2) …::test_the_delete_updates_own_fact_row_survives_the_delete
the delete update fact row did not survive its own side effect — a delete with no record is unreplayable
Failed asserting that null is not null.

3) …::test_a_channel_delete_removes_the_message_too
a channel delete left the message row behind
Failed asserting that 1 is identical to 0.

4) …::test_the_delete_is_a_no_op_without_the_wiring
the wired path did not delete the row
Failed asserting that 1 is identical to 0.

5) …::test_every_container_member_is_written_not_only_the_first
a container member was dropped
Failed asserting that 1 is identical to 2.

6) …::test_safe_delete_counts_both_message_surfaces
Failed asserting that 1 is identical to 2.

FAILURES! Tests: 7, Assertions: 23, Failures: 6.
```

**AFTER:**

```
.......                                                             7 / 7 (100%)
OK (7 tests, 75 assertions)
```

The four assertions that carry the weight (`:117-131`, `:151-172`):

```php
self::assertSame(0, $this->rowCount($db, 'tf_messages', self::MESSAGE_ID), 'the mirrored row survived the delete');
self::assertSame(0, $this->rowCount($db, 'tf_messages_service', self::MESSAGE_ID), 'the service-message surface survived the delete');
self::assertSame(0, $this->rowCount($db, 'tf_message_search', self::MESSAGE_ID), 'search tokens survived: the deleted message is still findable');

foreach ($seeded as $table) {
    self::assertSame(0, $this->rowCount($db, $table, self::MESSAGE_ID),
        "orphan row left in {$table} — the parent is gone but its child is still readable");
}
```

and the fact-row survival — the assertion a lazy fix fails:

```php
self::assertNotNull($update, 'the delete update fact row did not survive its own side effect — a delete with no record is unreplayable');
self::assertSame('updateDeleteMessages', $update->constructor);
self::assertCount(1, $recorded, 'the deleted ids were not recorded on the update');
self::assertSame(self::MESSAGE_ID, (int) $recorded[0]->message_id);
self::assertSame(1, $db->table('tf_updates_pts')->where(...)->count(),
    'a child row written by the same update was purged by its own side effect');
self::assertSame(0, $this->rowCount($db, 'tf_messages', self::MESSAGE_ID));
```

`test_the_delete_is_a_no_op_without_the_wiring()` is the explicit "before" — same schema, same seed, same payload, the pre-fix ctor path inlined verbatim (routing into `tf_updates` + `tf_updates_messages`, stopping there, no `SafeDelete`), asserting the row/tokens/children are all **still present**, then feeding the identical id set through the wired path and asserting they're **gone**.

## 5. Files changed

| File | Change |
|---|---|
| `src/Teleframe/Ingest/SafeDelete.php` | Added `MESSAGE_PARENT_TABLES` (both surfaces) + `MESSAGE_CHILD_TABLES` (38); delete is now parents → children → tokens, complete-or-no-op; documented the FK-vs-purge-list evidence inline. |
| `src/Teleframe/Ingest/UpdateIngestor.php` | Added `applyDeleteSideEffect()` (called last in `writeUpdate()`) and the `safeDelete()` seam; fixed the `??=` short-circuit that dropped all but the first container member. |
| `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php` | **New** — 7 tests over the real shipped migrations proving the whole chain, incl. before/after. |

## 6. Verification

```
$ vendor/bin/phpunit tests/Ingest
OK, but some tests were skipped!
Tests: 202, Assertions: 768, Skipped: 1.

$ vendor/bin/phpunit tests/Schema
OK (229 tests, 18470 assertions)

$ vendor/bin/phpstan analyse src --level=5 --no-progress
 [OK] No errors

$ php bin/regenerate
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)

$ php bin/reap-orphan-tests.php
no orphaned test processes (idle: 600s cpu, wall: 1800s)
```

The 1 skip in `tests/Ingest` is pre-existing (PG-gated), not introduced. No full suite, no `composer verify`, no `TELEFRAME_PG=1` — those are CI's.

## 7. Contradictions with the brief

Two, both factual:

- **"`SafeDelete` … deletes the `tf_messages` row"** — it deleted only `tf_messages`, not `tf_messages_service`. Both are parents over the same `(account_id, id)` id space, so a deleted service message leaked on the identical defect. I widened the parent set; `deleteMessages()`'s return value now counts both.
- **The brief's framing implies the defect is the missing wiring alone.** The wiring alone would not have fixed deletes in practice: `writeUpdateContainer()`'s `$first ??=` short-circuit meant any `updateDeleteMessages` not in container position 0 was never stored at all. Wiring a call into a path that is never reached leaves the operator-visible symptom identical. Both are fixed and both are pinned.

Nothing else contradicts. The "40 tables, 2 cascade" figures check out exactly (38 children confirmed by parsing the shipped DDL, not by grep).

## 8. Constraint confirmation

I edited **no existing migration DDL** and added **no migration** (so no ratchet was raised and no regen idempotence concern arises — hash identical anyway). Nothing under `src/Schema/Generated/**`, nothing under `docs/**`, no `AGENTS.md`, no relay file, no provider, no config. Zero `preg_*()` in either changed `src/` file (verified by grep). Both changed classes remain `final`, one class per file, `declare(strict_types=1)` intact, public elements carry provenance docblocks, no Laravel container called from the core path. I staged nothing, committed nothing, pushed nothing, and reverted nothing I did not create — the stash/pop was my own two files only, and the `AGENTS.md` / `docs/verbatim-goals.md` dirt in `git status` belongs to another lane and was there before I started.
