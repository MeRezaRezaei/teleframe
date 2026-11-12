Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo. You own ONE file: `src/Schema/Mirror/MirrorFactDecomposer.php`
(plus a test under `tests/Mirror/` or `tests/Schema/`).

**Other lanes already committed changes to `BackfillCommand.php`, `mirror-catalog.json`,
`MirrorResultPolicy.php`, `MirrorFieldDecomposer.php` and `MirrorFactDecomposer.php` is
shared — read it fully before editing, and make the SMALLEST possible change.**

=== THE DEFECT — I hit it LIVE against the operator's real Telegram account ===

Discovery now routes into the mirror and the binary-bytes defect is fixed. The next failure,
reproduced live and now REPORTED rather than silent:

    mirror: messages.getDialogs page NOT stored for account=1724372757
      (SQLSTATE[HY000]: General error: 1364 Field 'constructor' doesn't have a default value
       … SQL: insert into `tf_chats_default_banned_rights`
       (`account_id`, `id`, `view_messages`, `send_message…)

**Root cause.** 49 shipped tables declare the discriminator as a BARE, defaultless
`$table->text('constructor');` — I enumerated them: `tf_chats`, `tf_users`, `tf_dialogs`,
`tf_messages`, `tf_chats_photo`, `tf_chats_default_banned_rights`, `tf_dialog_filters_*`,
`tf_messages_reply_markup_rows*`, and 40 more.

But `MirrorFactDecomposer` only sets it when the entry carries a discriminator
(`src/Schema/Mirror/MirrorFactDecomposer.php:68-69`):
```php
if ($table->constructor !== '') {
    $row['constructor'] = $ctor;
}
```
A CHILD table with no `constructor` field in the catalog never gets the column, so MySQL
strict rejects the insert with 1364. The whole page's transaction rolls back — which is why
`tf_chats` is still 0 while `tf_users` (whose entry does set it) landed.

=== WHAT TO CHANGE ===

A row destined for a table whose shipped DDL has a NOT NULL `constructor` column must carry
a value for it. The honest value is the TL constructor that produced the row — the same
string the sibling tables already store — so a child row records WHICH union member it came
from, exactly as `tf_chats` records `chat`/`channel`.

Decide, and justify:
1. **What value?** The parent's ctor, or the child's own ctor if the child payload has one,
   or something explicit. Read `MirrorTable::$constructor` and `MirrorColumn::$peer`-style
   flags to see what is reachable. **Check the generated data classes' convention** —
   `tests/Console/DiscoveryScope.php` and `BackfillCollectionArgsTest.php:222` assert
   `constructor` values like `'savedDialog'` for union tables; match that shape.
2. **Only set it when the table's DDL actually has the column.** Do NOT blanket-add
   `constructor` to every row — the writer already drops columns absent from the DDL, but
   adding it unconditionally would change rows for tables that have no such column and could
   alter existing assertions. Prefer the resolver/`MirrorColumn` knowledge over guessing.
3. **Make sure a value that is actually meaningful is stored** — a row whose ctor would be
   an empty string is worse than one that names its union member, because 1364 would still
   fire (or, on a lenient driver, store an empty discriminator).

=== A SECOND, SMALLER THING — answer it in your report, do NOT necessarily fix it ===

`tf_users_access_hash.access_hash` ships as **`bigInteger`**
(`2026_09_14_200001_create_tf_users_tables.php:107`). My live run stored `55123789…`
because that value happened to fit. A full 8-byte `access_hash` will overflow or silently
truncate. **That needs a TEXT/hex migration (the same treatment `stripped_thumb` just got),
and it is a SHIPPED-MIGRATION change — report it, do not make it.** It would also count
against the curated ship-dial ceiling of 32 (asserted by `ShipDialGoldenTest` and
`MySqlDialPortabilityTest::CURATED_DIAL_COUNT`), so the next reader needs to know.

=== PROOF YOU OWED (verbatim output each) ===

1. **RED first** — a child-table row (e.g. `tf_chats_default_banned_rights`) currently
   carries no `constructor` key. Use the REAL shipped migration via
   `ShippedStoreSchema::capsuleFor()` (`tests/Store/ShippedStoreSchema.php`). **Assert on
   what the row CARRIES, not on sqlite raising** — sqlite will happily insert `''` into a
   NOT NULL-without-default column, so a sqlite-only test would pass vacuously. The
   assertion is `array_key_exists('constructor', $row)` and its VALUE.
2. **GREEN** — the row carries a meaningful discriminator, and the column value is asserted.
3. A test that a table WITHOUT a `constructor` column does NOT gain one (no collateral).
4. A test that an existing union table's value is unchanged (`tf_chats` keeps `chat` /
   `channel`, `tf_saved_dialogs` keeps `savedDialog`) — those assertions already exist in
   `BackfillCollectionArgsTest` / `DiscoveryScope`, so simply keep them green and say so.
5. `timeout -k 10 900 vendor/bin/phpunit tests/Mirror tests/Schema tests/Ingest tests/Console`
   — green. Report, do not fix, any failure in a file another lane owns.
6. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
7. `php -l`; `git diff --stat` for your files.

=== RULES ===
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** I run the
  live verification. Fake/in-memory sqlite only.
- Zero-regex: `src/Schema/` is allow-listed, but prefer plain string functions anyway.
- Do not commit. Do not push. Leave changes in the working tree.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- Match the file's heavy comment style. Explain WHY, since "the child row forgot its
  constructor" is invisible until MySQL refuses an insert.

=== RETURN ===
The value you chose and why, your decision on scoping it to tables that have the column,
your answer on the `access_hash` bigInteger issue, and each of the 7 proofs with exact
command + verbatim output tail.

I'll start by reading the files I own and the surrounding context.

Now let me probe the actual graph vs shipped DDL correspondence to justify the design.

Now the RED test.

Now the fix.

Now the child row:

Now the full required suite and phpstan.

## Report

### 1. The value, and why

**The child's OWN TL ctor, falling back to the parent's ctor — never an empty string, never a label.**

I read `MirrorTable::$constructor` (`MirrorTableResolver.php:69,393`: set only when `count($ctors) > 1`), `MirrorTableEntry`, `MirrorCatalog::paramsOfCtor()`, and `TLDecoder.php:51`. The decisive fact is that the decoder stamps `'_' => $name` on **every** object it decodes, nested ones included — so the wire always names the union member. That makes the child's own ctor available and is the honest discriminator: it says which union member produced the row, exactly the job `tf_chats`→`chat`/`channel` does. Values stored, matching the `savedDialog`/`chat` shape the generated-data convention already asserts:

| table | stored |
|---|---|
| `tf_chats_default_banned_rights` | `chatBannedRights` |
| `tf_chats_admin_rights` | `chatAdminRights` |
| `tf_dialogs_notify_settings` | `notifySettings` |
| `tf_users_usernames` | `username` |
| `tf_users_stories_max_id` | `recentStory` |
| `tf_messages_service` / `tf_sticker_sets` (parents) | `messageService` / `stickerSet` |

`$parentPayload['_']` is the fallback, and it is never empty — `decompose()` has already validated it against `$entry->ctors` before any child is reached. When neither ctor is nameable the column is **left off** rather than filled with `''`, matching `placeRow()`'s "never fabricate" choice.

### 2. Scoping it to tables that have the column — a curated list, and why a rule was rejected

The gate is `MirrorTable::$constructor !== '' || in_array($tfName, self::BARE_DISCRIMINATOR_TABLES)` — the first arm is untouched, so union behaviour is byte-identical. Measured against the real resolver and the real migration set:

- 264 `tf_*` tables ship; **84** declare `constructor`, **12** of those with `->default('')` (cannot raise 1364), **72** bare.
- Of the direct children `childRow()` walks, exactly **8** ship a bare discriminator nothing else fills. That is the list.
- Every structural alternative admits ≥22 tables that must **not** gain the column (`tf_messages_replies`, `tf_users_restriction_reason`, `tf_todo_lists_title`, …), each of which the writer would drop while emitting an "is not in the shipped DDL" unmapped clue — flooding the one ledger you read to find what the mirror is not modelling. "Is the field an object?", "has no column named after its wire field?", and "does the item carry `_`?" all admit **the same 22**. So the only exact authority is the hand-authored DDL, which makes a curated list the honest shape — and `test_the_curated_list_is_exactly_the_set_the_shipped_ddl_demands` recomputes it from the migration files + the real resolver on every run, so a new bare column (or a column that gains a default) is red, not a stale constant. It also pins the count at 8.

**Bonus, same defect one level up:** `tf_messages_service` and `tf_sticker_sets` are single-ctor *catalog parents* whose shipped DDL also declares a bare discriminator — a `messageService` update would have died on 1364 exactly as the child row did. Same list, same mechanism, covered.

### 3. `access_hash` — I do not think this is a defect, and it should NOT consume a ship-dial slot

I measured it rather than taking the premise. `TLSerializer::packLong`/`unpackLong` use `pack('P')`/`unpack('P')` (`TLSerializer.php:97,164`), and 200000 random 8-byte TL longs decoded to **50.0 % negative PHP ints**, most negative `-9222877171319631606` — i.e. every value `unpackLong()` can return already fits a MySQL **signed** `BIGINT` (both minima are `-9223372036854775808`). `tf_users_access_hash.access_hash` is `$table->bigInteger('access_hash')` — signed — and the catalog shape is `BIGINT NOT NULL`. So the column is correct as shipped and **a TEXT/hex migration would be wrong**: `access_hash` is a TL `long`, not `bytes`, so it is not the `stripped_thumb` case at all; hex-encoding an integer turns every lookup into a string compare and loses the index. It also does not need to consume the curated ship-dial ceiling of 32 (`MySqlDialPortabilityTest::CURATED_DIAL_COUNT`) — a good outcome.

Two narrow residual risks, neither needing a migration: (a) `castValue()` passes **strings** through uncast, so a hand-built fixture carrying a decimal string above `2^63-1` (the fixtures use `'5512378901644'`) would raise MySQL 1264 rather than overflow silently; (b) the stored value is the signed projection of the wire word, so re-serializing it back needs `& 0xFFFFFFFFFFFFFFFF` — a round-trip hazard to document, not a storage bug.

### 4–7. Proofs

**1 — RED** (`timeout -k 5 300 vendor/bin/phpunit tests/Mirror/BareDiscriminatorColumnTest.php`):
```
FF..F                                                                   5 / 5 (100%)

1) …::test_a_child_row_for_a_table_that_ships_a_bare_discriminator_carries_it
a row for a table with a BARE discriminator column must carry it — MySQL strict rejects the insert with 1364 otherwise, and the whole page transaction rolls back
Failed asserting that an array has the key 'constructor'.

/home/…/tests/Mirror/BareDiscriminatorColumnTest.php:212

2) …::test_positioned_and_parent_sourced_children_also_carry_the_discriminator
a positioned vector child names the union member of its ELEMENT
--- Expected
+++ Actual
-'username'
+''

3) …::test_the_curated_list_is_exactly_the_set_the_shipped_ddl_demands
MirrorFactDecomposer::BARE_DISCRIMINATOR_TABLES no longer exists — this file is measuring nothing
Failed asserting that false is not false.

FAILURES!
Tests: 5, Assertions: 20, Failures: 3.
```
Asserted on `array_key_exists('constructor', $row)` **and** its value, never on sqlite raising; the real DDL comes from `ShippedStoreSchema::capsuleFor()`, and the TEXT precondition is asserted rather than assumed.

**2 — GREEN:**
```
......                                                                   6 / 6 (100%)
OK (6 tests, 40 assertions)
```
`tf_chats_default_banned_rights.constructor === 'chatBannedRights'`, `tf_chats_admin_rights === 'chatAdminRights'`, `tf_users_usernames === 'username'`, `tf_users_stories_max_id === 'recentStory'`, `tf_dialogs_notify_settings === 'notifySettings'`, `tf_messages_service === 'messageService'`, `tf_sticker_sets === 'stickerSet'` — asserted on the row **and** read back from the stored table, with `write()['fkClues'] === []`.

**3 — no collateral** (`test_a_table_without_the_discriminator_column_does_not_gain_one`): `tf_users_first_name` (scalar store) and `tf_users_restriction_reason` (object/vector child whose payload element *does* carry `_` — the case a "is it an object?" rule gets wrong) both `assertArrayNotHasKey('constructor', …)` while still placing their own facts. Covered by the drift guard too: the list is exactly the demanded set, so 180 tables are structurally excluded.

**4 — union values unchanged** (`test_an_existing_union_discriminator_is_unchanged` + the existing suite): `tf_chats` keeps `chat`, its union child keeps `chatPhoto`, `tf_saved_dialogs` keeps `savedDialog` (`BackfillCollectionArgsTest.php:222` is green). `tests/Console/BackfillDiscoveryPersistTest.php:190-212` still reads `channel` and `chat` off `DiscoveryScope::CHANNEL_ID` / `CHAT_ID` — **kept green, not modified.** The union arm of the gate is byte-identical to before.

**5 — suite** `timeout -k 10 900 vendor/bin/phpunit tests/Mirror tests/Schema tests/Ingest tests/Console`:
```
............................................................    627 / 627 (100%)
Time: 01:10.351, Memory: 199.00 MB
OK, but some tests were skipped!
Tests: 627, Assertions: 24201, Skipped: 1.
```
621 → 627 (my 6). The 1 skip is the pre-existing baseline skip. **No failure in any file another lane owns.**

**6 — phpstan** `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`:
```
 [OK] No errors
```

**7 — lint / stat:**
```
No syntax errors detected in src/Schema/Mirror/MirrorFactDecomposer.php
No syntax errors detected in tests/Mirror/BareDiscriminatorColumnTest.php
 src/Schema/Mirror/MirrorFactDecomposer.php | 219 ++++++++++++++++++++++++++++-
 1 file changed, 212 insertions(+), 7 deletions(-)
```
Of those 212, **88 are another lane's pre-existing uncommitted residue** (`encodeBytes()` + the bytes docblock, verified by diffing the working tree before I touched it); **my own delta is ~124 lines**, of which 94 is the constant block and ~80 of *that* is its provenance docblock. My three functional edits are the parent gate, the child gate, and the constant itself. Full tree: `docs/verbatim-goals.md`, `BackfillCommand.php`, `MirrorFactDecomposer.php`, `mirror-catalog.json`, `MirrorResultPolicy.php`, `BackfillCommandTest.php` modified (others' lanes); `tests/Mirror/BareDiscriminatorColumnTest.php` is mine and new. Nothing committed, nothing pushed; throwaway probe deleted. No live Telegram touched, no `.env` read, no live gate run.

One note for whoever owns `MirrorFactWriter`: MySQL's 1364 message is *"Field 'x' doesn't have a default value"* — it does **not** contain `NOT NULL`, so `write()` re-raises it and takes the transaction. That is the correct report-don't-swallow behaviour, but the writer classifies by substring and cannot currently catch 1364 into a clue, which is why this surfaced as a dead page rather than a degraded row.
