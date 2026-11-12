You are a CHILD AGENT at level L2 in the /home/me/Documents/projects/teleframe repo (PHP/Laravel, MTProto mirror library).

YOU OWN EXACTLY ONE THING: repair TWO failures in
  tests/Mirror/UpdatesMirrorTest.php
You may edit ONLY that test file, plus ONE src file (see item 2 below). Do NOT edit other tests, do NOT edit migrations, do NOT touch src/Schema/schema/mirror-catalog.json. Do NOT run git add/commit/push/checkout/stash/reset.

## Context (already measured — do not re-derive, verify if cheap)

Today's session landed two forward-only fold migrations that RETIRED tables and MOVED their values onto the parent fact row. Two migrations are relevant:

1. `src/Laravel/Migrations/2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php`
   Folded `tf_channel_participants_{inviter,kicked_by,promoted_by}` — each held exactly ONE scalar value column — onto `tf_channel_participants` as columns, and dropped the three tables.

2. `src/Laravel/Migrations/2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php`
   Folded `tf_updates_{channel,chat,user}` — each held exactly ONE scalar column (`channel_id`, `chat_id`, `user_id`) — onto `tf_updates` and dropped the three tables. `tf_updates_from` was deliberately KEPT because `from_id` is `Peer` on every `Update` ctor that declares it, not a bare `long`.

## The two current failures (verbatim)

1) …UpdatesMirrorTest::test_update_user_status_and_typing_facts_round_trip
Illuminate\Database\QueryException: SQLSTATE[HY000]: General error: 1 no such table: tf_updates_chat
  (Connection: ingest, Database: :memory:, SQL: insert into "tf_updates_chat" ("account_id", "seq", "position", "chat_id") values (7, 7, 0, 22))

2) …UpdatesMirrorTest::test_channel_difference_and_participant_facts_round_trip
ErrorException: include(/home/me/.../src/Teleframe/Mirror/Models/TfChannelParticipantPromotedBy.php): Failed to open stream: No such file or directory
  src/Teleframe/Mirror/Models/TfChannelParticipant.php:94
  src/Teleframe/Mirror/Models/TfChannelParticipant.php:112

## Diagnose these two SEPARATELY — they have different owners

### Failure 1 — a stale test FIXTURE (your file)
The test's schema is built by executing a list of real shipped migrations. `tf_updates_chat` no longer exists because fold migration (2) dropped it. The test is still writing/asserting the retired table.
- Find which migration constant/list the test uses and whether `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` is missing from it. If missing, ADD IT (in correct apply order, after the migration that creates `tf_updates`).
- Then the assertion must reflect the fold: the `chat_id` value now lives as a COLUMN on the `tf_updates` fact row, not as a row in a child table. Re-point the assertion at `tf_updates.chat_id` carrying the REAL value (never a row written as 0 — the file's existing style explicitly rejects "a row written as 0 satisfies any count assertion"). Keep it strict; do not weaken it.
- Check the sibling assertions in the same test for the same class of staleness (`tf_updates_channel`, `tf_updates_user`, `inviter`, `kicked_by`) and fix any you find, the same way.

### Failure 2 — a real SRC defect (one src file, you own it)
`src/Teleframe/Mirror/Models/TfChannelParticipant.php` still declares Eager relations pointing at model classes that fold migration (1) deleted. VERIFY this before acting: list the model classes actually present in `src/Teleframe/Mirror/Models/` (the fold removed the generated ones) and read `TfChannelParticipant.php` around lines 78-118.
- Expected surviving children: `TfChannelParticipantPeer`, `TfChannelParticipantRank`, `TfChannelParticipantSubscriptionUntilDate`.
- Expected DEAD references: `TfChannelParticipantInviter`, `TfChannelParticipantPromotedBy`, `TfChannelParticipantKickedBy` (the `inviter()`, `promotedBy()`, `kickedBy()` methods) — and any matching `use` imports at the top.
- Those values are now COLUMNS on `tf_channel_participants`. Remove the dead relation methods AND their now-unused imports. Do NOT invent replacement relations to a different child class. Do NOT edit the fold migration.
- Confirm with `grep -rn "TfChannelParticipantInviter\|TfChannelParticipantPromotedBy\|TfChannelParticipantKickedBy" src/ tests/` afterwards and report every remaining hit (there may be legitimate ones elsewhere — report, do not blindly delete).

## Rules
- Never weaken an assertion to get green. If a pin's premise is disproven, replace the fixture with a TRUE one and record why — do not delete the guard.
- A retired table must not be resurrected anywhere.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>`. This test class takes ~60s; use `timeout -k 5 900`.
- Run with: `cd /home/me/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/phpunit tests/Mirror/UpdatesMirrorTest.php`
- After editing src, also run `timeout -k 5 300 vendor/bin/php -l src/Teleframe/Mirror/Models/TfChannelParticipant.php` to prove you did not break the syntax.
- Do NOT contact Telegram. Do NOT read .env or any credential file. Never print a secret.

## Return
1. Separate root-cause paragraph for each of the two failures, naming the OWNER of each (test fixture vs src).
2. Every edit, file by file, with before/after text of each changed assertion or removed method.
3. Verbatim BEFORE (capture by running the class before you edit) and AFTER phpunit summary lines.
4. The final grep result for the three dead model classes.
5. Anything you could not close honestly, with the reason.

I'll start by capturing the BEFORE state and investigating both failures.

Confirmed both root causes. Now the src fix.

Src fixed. Now the test fixture.

Now the test fixture edits.

`vendor/bin/php` doesn't exist in this repo; using system `php -l` (same check).

Both failures closed. Report below.

## 1. Root causes — two different owners

**Failure 1 — test fixture (mine, `tests/Mirror/UpdatesMirrorTest.php`).** `test_update_user_status_and_typing_facts_round_trip` still wrote a row into `tf_updates_chat` (`$typing->chat()->create([... 'chat_id' => 22])`, line 215) and `tf_updates_user` (`$status->user()->create([... 'user_id' => 501558149])`, line 226), then read the value back off the child. Migration `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:249-251` drops exactly those three tables, so the fixture's first write hits `no such table`.

**The migration was NOT missing from the fixture's list** — the premise in my brief was disproven and I did not act on it. `RunsMigrations::migrateIngestSurface()` runs `artisan migrate --path => UpdateIngestor::migrationPaths()`, and `migrationPaths()` (`UpdateIngestor.php`) returns the whole `src/Laravel/Migrations` **directory**, which already contains both fold files. Both are already applied; the table is dropped *because* the fixture ran the fold. The premise was already half-adopted: `UPDATE_TABLES` (line 61) had already been edited to drop the three names, and only the test *body* was stale. Adding the migration would have been a duplicate no-op.

**Failure 2 — real src defect (`src/Teleframe/Mirror/Models/TfChannelParticipant.php`, the one src file I own).** Fold migration (1) deleted the generated `TfChannelParticipantInviter/PromotedBy/KickedBy` model classes, but the model kept three Eager-style relation *methods* naming those now-nonexistent classes. Verified against `ls src/Teleframe/Mirror/Models/`: the surviving children are exactly `TfChannelParticipantPeer`, `TfChannelParticipantRank`, `TfChannelParticipantSubscriptionUntilDate` — the three dead classes are absent. `TfChannelParticipant.php:105-118` called `$this->child(TfChannelParticipantPromotedBy::class)`, which fatals on the class-autoload include. `RelationIntegrityTest` (14 tests) reflects over these relations, so the defect was live API surface, not just this one call site.

## 2. Edits

### `src/Teleframe/Mirror/Models/TfChannelParticipant.php` — 3 methods removed, 0 imports removed

Removed verbatim:
```php
    public function inviter(): Builder
    {
        return $this->child(TfChannelParticipantInviter::class);
    }

    public function promotedBy(): Builder
    {
        return $this->child(TfChannelParticipantPromotedBy::class);
    }

    public function kickedBy(): Builder
    {
        return $this->child(TfChannelParticipantKickedBy::class);
    }
```
**No `use` imports needed removing** — verified: the file's only three imports are `Illuminate\Database\Eloquent\Builder`, `AccountScoped`, `TfMirrorModel`; the child models are same-namespace (`MeRezaRezaei\Teleframe\Mirror\Models`) so they were referenced by bare name and never imported. `peer()`, `subscriptionUntilDate()`, `rank()`, `child()` untouched. `php -l` clean; phpstan level 5 on the file: `[OK] No errors`.

### `tests/Mirror/UpdatesMirrorTest.php`

**`test_update_user_status_and_typing_facts_round_trip`** — fixture re-pointed to the parent columns:
```php
// BEFORE
$typing->chat()->create([...$typing->childKey(), 'chat_id' => 22]);   // table retired
$status->user()->create([...$status->childKey(), 'user_id' => 501558149]);
self::assertSame(22, (int) $typing->chat()->sole()->getAttribute('chat_id'));

// AFTER
'chat_id' => 22,        // on the TfUpdate constructor
'user_id' => 501558149, // on the TfUpdate constructor
self::assertSame(22, (int) $typing->getAttribute('chat_id'));
self::assertSame(501558149, (int) $status->getAttribute('user_id'));
// strictness half — the columns these ctors do NOT declare:
self::assertSame(0, (int) $typing->getAttribute('user_id'));
self::assertSame(0, (int) $typing->getAttribute('channel_id'));
self::assertSame(0, (int) $status->getAttribute('chat_id'));
self::assertSame(0, (int) $status->getAttribute('channel_id'));
// tf_updates_from genuinely stays a nested object — now asserted, previously not:
self::assertSame(501558149, (int) $typing->from()->sole()->getAttribute('peer_id'));
// retired tables must not come back:
self::assertFalse(Schema::hasTable('tf_updates_chat'), …);   // + _channel, _user
```
No assertion was deleted or weakened — the guard on `chat_id`/`user_id` is *stronger* than before (real value **and** sentinel-half on siblings), and a sibling assertion that did not exist (`from()->peer_id`) was added.

**`test_channel_difference_and_participant_facts_round_trip`** — same treatment:
```php
// BEFORE
'can_edit' => true,
$participant->promotedBy()->create([...$participant->childKey(), 'promoted_by' => 7]);
self::assertTrue((bool) $stored->getAttribute('can_edit'));
self::assertSame('owner', $stored->rank()->sole()->getAttribute('rank'));

// AFTER
'can_edit' => true,
'promoted_by' => 7,   // column on the fact row
self::assertTrue((bool) $stored->getAttribute('can_edit'));
self::assertSame('owner', $stored->rank()->sole()->getAttribute('rank'));
self::assertSame(1751000000, (int) $stored->subscriptionUntilDate()->sole()->getAttribute('subscription_until_date')); // added
self::assertSame(7, (int) $stored->getAttribute('promoted_by'));
self::assertSame(0, (int) $stored->getAttribute('inviter_id'));  // flags.1 unset
self::assertSame(0, (int) $stored->getAttribute('kicked_by'));   // not declared on this ctor
self::assertFalse(Schema::hasTable('tf_channel_participants_promoted_by'), 'retired 2026-10-08'); // + _inviter, _kicked_by
```

## 3. phpunit summary — verbatim

BEFORE:
```
....E..E..                                                        10 / 10 (100%)
ERRORS!
Tests: 10, Assertions: 547, Errors: 2.
```
AFTER:
```
..........                                                        10 / 10 (100%)
OK (10 tests, 569 assertions)
```

## 4. Final grep — three dead model classes

```
$ grep -rn "TfChannelParticipantInviter\|TfChannelParticipantPromotedBy\|TfChannelParticipantKickedBy" src/ tests/
(no hits)
```
Zero remaining hits. No legitimate hits existed elsewhere, so nothing was reported-and-kept.

Related greps, all clean: `promotedBy()\|->inviter()\|->kickedBy()` → no hits.

The **table-name** grep does return hits, all legitimate and reported not touched: the two fold migrations (`2026_09_14_200031` creating them, `2026_10_08_000100` dropping/restoring them), the `2026_10_04_000860` FK docblock (which the fold migration's own docblock says was corrected to claim fewer edges — the stale six-edge prose there is a pre-existing drift, not mine), and `tests/MySql/*` + `tests/Schema/Mirror/*` which already carry the correct retired-table accounting (I read `CuratedDialMigratesOnMysqlTest.php:325-360` to confirm — it already lists these three as must-exist-then-dropped, with the `tf_updates_*` trio likewise. No stale expectation there).

## 5. Not closed honestly

1. **`TfUpdate::channel()/chat()/user()` are the SAME defect class in a file I do not own.** `src/Teleframe/Mirror/Models/TfUpdate.php:71-84` still declares three relations to `TfUpdateChannel` / `TfUpdateChat` / `TfUpdateUser` — model classes that still exist on disk but whose tables fold migration (2) dropped. They do not fatal today (the class files exist, unlike the participant trio), but `->chat()->create()` on them raises `no such table` — exactly the failure 1 was reporting from the test side. The structural fix is to delete those three methods plus the three now-orphaned model files, but that is a second src file and outside my granted write-set. **This needs an owner.** No test currently exercises them, which is why it stayed invisible.
2. **Full `composer verify` / CI was not run.** I ran the target class (10/10), the reflection sweep that could plausibly break from a relation removal (`RelationIntegrityTest`, 14/14), `php -l` and phpstan on the one src file I edited. The MySQL and Postgres tracks are opt-in and need service containers; the regeneration-idempotence gate is unrun. Those are unaffected by a test fixture + a relation removal, but I did not observe them green and am not claiming it.
3. **`vendor/bin/php` does not exist in this repo** (the brief's `timeout -k 5 300 vendor/bin/php -l` fails with ENOENT). I used system `php -l` — same check, and it reports `No syntax errors detected`.
