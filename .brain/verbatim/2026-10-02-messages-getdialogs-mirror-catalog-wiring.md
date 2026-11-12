Child level L2. Repo /home/me/Documents/projects/teleframe. **NARROW, MECHANICAL TASK — do not re-investigate.**

DO NOT NEST. Work solo, WRITE EARLY. You own exactly TWO files:
  src/Schema/schema/mirror-catalog.json
  src/Teleframe/Ingest/MirrorResultPolicy.php
Touch NOTHING else. Another lane owns BackfillCommand.php — do not edit it.

=== I HAVE ALREADY DIAGNOSED THIS. Three gaps, all verified by me directly. ===

The operator's live account discovers real peers, but **no `access_hash` is ever persisted**.
A read-only lane and I both traced it to three independent gaps. Fix gaps 1 and 2 — they are
the catalog-level gates, and they are the whole of your job.

**GAP 1 — `messages.getDialogs` is not admitted by the policy.**
`src/Teleframe/Ingest/MirrorResultPolicy.php:76-84`:
```php
public const DEFAULT_METHODS = [
    'users.getFullUser',
    'channels.getFullChannel',
    'messages.getFullChat',
    'payments.getSavedStarGifts',
    'payments.getStarsStatus',
    'account.getBusinessChatLinks',
    'messages.getSavedDialogs',      // ← the SAVED dialogs, not the ACCOUNT's dialogs
];
```
`messages.getDialogs` is absent, so even a wired call returns `mirrored: false`
(`src/Laravel/MirrorIngesterFactory.php:241-246`). Add it, in the house style, WITH a
comment naming the TL edge the way its siblings do. The real path is
`messages.getDialogs` → `messages.dialogs` (the `Dialogs` ctor, with companion `users` and
`chats` vectors) → `tf_dialogs` / `tf_users` / `tf_chats`.

**GAP 2 — the catalog declares no `sources` edge the walker could follow.**
Only 14 of 36 catalog tables declare `sources`. `MirrorNestedSourceWalker::walk()`
(`src/Schema/Mirror/MirrorNestedSourceWalker.php:74`) iterates ONLY
`$this->catalog->nestedSourcesFor($ctor)` — it never guesses an edge. With no edge a dialogs
page yields ZERO facts.

I MEASURED this with a patched /tmp catalog copy: adding these edges made the walker emit
the correct rows, including the user's `access_hash`:
```
ROW tf_users:             {"id":8329480050}
ROW tf_users_access_hash: {"id":8329480050,"access_hash":"11111111111111"}   ← user hash LANDS
ROW tf_chats:             {"id":1915503741}
ROW tf_dialogs:           {"peer_id":1915503741,"top_message":12424}
```
So add the `sources` entries for the dialogs page to the relevant catalog tables
(`tf_dialogs`, `tf_users`, `tf_chats`). **Read the existing `sources` entries first and match
their EXACT shape** — several tables already have them (e.g. `tf_saved_dialogs` has
`messages.savedDialogs.dialogs`); copy that structure precisely, including how a ctor+field
pair is spelled and how `access_hash` reaches `tf_users_access_hash` (that is a CHILD table of
`tf_users` — check how `tf_users`'s existing children are declared).

**Read `MirrorCatalog`'s `assertNestedSources` / validation FIRST** — there IS a validation
(`tests/Schema/…` and/or `MirrorCatalog::fromEntries`) that will reject a malformed edge. Run
the catalog's own test to find out whether your shape is accepted, rather than guessing.

=== A GAP YOU MUST NOT "FIX" (it is bigger and it is not yours) ===

**`tf_channels` is NOT a catalog table.** Verified: `'tf_channels' in mirror-catalog.json` is
`False`. The `channel` ctor routes to `tf_chats`, whose catalogued children do not include an
`access_hash` table. And `tf_chats` itself has NO `access_hash` column — the one at
`2026_09_14_200002:89` is on `tf_chats_migrated_to`, a different table.

So a CHANNEL's hash has no column to land in on the curated surface. **Do NOT invent a
`tf_channels` catalog entry and do NOT add an `access_hash` column to `tf_chats`.** That is a
schema decision with schema-wide consequences (new table = new migration = the ship-dial
ceiling of 32 curated migrations, which is asserted by
`tests/Schema/ShipDialGoldenTest.php` and `MySqlDialPortabilityTest::CURATED_DIAL_COUNT`).
Record the gap in your report; do not close it. The USER (`tf_users`) + `tf_chats` identity
hashes landing is the whole of your scope.

=== PROOF YOU OWED (verbatim output for each) ===

1. **RED first** — show that with the current catalog, the walker over a realistic decoded
   `messages.getDialogs` page yields ZERO facts. Build the page fixture in `/tmp` (read
   `tests/Console/BackfillCollectionArgsTest.php` and the `DialogDiscovery` tests for the house
   shape — it must contain the companion `users` and `chats` vectors, or it proves nothing).
2. **GREEN after** — the same page now yields facts, and `tf_users_access_hash.access_hash`
   carries the VALUE the payload carried. Assert the value, not just the row count.
3. The catalog's OWN validation passes — run whatever `assertNestedSources` /
   `MirrorCatalog::load` test exists and show it green. A malformed edge that only works in
   your probe is not done.
4. `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Console` — green. If a failure is
   in a file the OTHER lane is editing, report it, do not fix it.
5. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
6. `php -r 'json_decode(file_get_contents(...));'` sanity on the JSON, plus `git diff --stat`
   for your two files.
7. Confirm the migration COUNT is unchanged (`glob(src/Laravel/Migrations/*.php)` count still
   32) — you must not have added a migration.

=== RULES ===
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.**
- Do not commit. Do not push. Leave changes in the working tree.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- Zero-regex: `src/Teleframe/` is STRICTLY zero-`preg_*`. `src/Schema/` is allow-listed.
- Prefer the SMALLEST correct change to the catalog. Do not restructure it.

=== RETURN ===
The exact entries you added (quoted), each of the 7 proofs with command + verbatim output
tail, and a plain statement of what remains unfixed (the `tf_channels` gap). Be explicit if
the channel hash still cannot land after your change — that is expected and correct.

I'll start by reading the two files I own and the catalog validation machinery.

Now the RED probe. Writing it before any edit:

Now the three edits (GAP 2), matching the `tf_saved_dialogs` shape exactly:

Now GAP 1 — the policy, with the TL edge named the way its siblings are:

GREEN value assertions added to the probe:

Now the catalog's own validation (proof 3) and the suites:

Both gaps fixed. Working tree, not committed.

## Exact entries added

**`src/Teleframe/Ingest/MirrorResultPolicy.php`** — one line in `DEFAULT_METHODS` (+ a docblock correction so the provenance paragraph names it):

```php
'messages.getDialogs',           // → messages.dialogs → dialogs/users/chats → tf_dialogs / tf_users (access_hash) / tf_chats
```

**`src/Schema/schema/mirror-catalog.json`** — three `sources` blocks, each matching `tf_saved_dialogs`' exact shape (bare `{"ctor","field"}`, no `context`, both page carriers):

```json
"tf_chats":   [{ "ctor": "messages.dialogs",      "field": "chats"   }, { "ctor": "messages.dialogsSlice", "field": "chats"   }]
"tf_dialogs": [{ "ctor": "messages.dialogs",      "field": "dialogs" }, { "ctor": "messages.dialogsSlice", "field": "dialogs" }]
"tf_users":   [{ "ctor": "messages.dialogs",      "field": "users"   }, { "ctor": "messages.dialogsSlice", "field": "users"   }]
```

`access_hash` needed no new declaration: it is a `children` column on `tf_users`, which the writer splits into the shipped `tf_users_access_hash` table. `dialogsSlice` is declared because the result type is paginated and `tf_saved_dialogs` already set that precedent; `messages.dialogsNotModified` carries neither field, so it is (correctly) not declared — `assertNestedSources` rejects it, per `SavedDialogsSlicePlacesRowTest`.

## Proofs

**1 — RED** (`timeout -k 5 180 php /tmp/probe-dialogs/probe.php`, current catalog, full walker→decomposer→writer against the shipped migrations, page carries `dialogs` + `chats` + `users`):
```
WALKER FACTS: 0
INSERTED: 0
CLUES: []
ROW tf_users: (none)   ROW tf_users_access_hash: (none)
ROW tf_chats: (none)   ROW tf_dialogs: (none)
```

**2 — GREEN** (same probe, same page, after the change):
```
WALKER FACTS: 3
  FACT tf_chats: {"id":1915503741,"access_hash":9223372036854775807,"title":"Teleframe"}
  FACT tf_dialogs: {"top_message":12424}
  FACT tf_users: {"id":8329480050,"access_hash":11111111111111}
INSERTED: 9
ROW tf_users: {"id":8329480050}
ROW tf_users_access_hash: {"id":8329480050,"access_hash":11111111111111}
ROW tf_chats: {"id":1915503741,"title":"Teleframe"}
ROW tf_dialogs: {"peer_id":1915503741,"top_message":12424}
ASSERT OK: tf_users_access_hash.access_hash === '11111111111111' (the payload value), tf_dialogs.peer_id === 1915503741, 3 walker facts
PROBE RESULT: PASS
```
The hash is asserted by value (probe `exit 1` on mismatch), not by row count. Probe lives in `/tmp`, not in the repo.

**3 — catalog validation** (`MirrorCatalog::load` runs `assertNestedSources` at load, so any malformed edge throws during these):
```
$ timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Mirror
OK, but some tests were skipped!  Tests: 305, Assertions: 5195, Skipped: 1.
```
covers `MirrorDeclaredSourcesPlaceRowTest` (loads shipped catalog, plus a copy with each edge deleted), `SavedDialogsSlicePlacesRowTest` (asserts the rejected `…NotModified` edge), `MirrorResultRoutePlacesRowTest`.

**4** — `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Console` → `OK (306 tests, 18901 assertions)`. Full suite also green on re-run: `Tests: 3881, Assertions: 43264, Skipped: 16`.

One note: my *first* full-suite run showed 7 errors + 3 risky, all in `tests/Console/BackfillCommandTest.php` ("did not remove its own error handlers") — files the **other lane is editing right now** (`git status` shows `BackfillCommand.php`, `BackfillCommandTest.php`, `BackfillDiscoveryPersistTest.php` dirty). It reproduced zero times afterwards. Not mine, not fixed by me.

**5** — `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors`.

**6** — JSON decodes: `JSON OK, tables=36`; `git diff --stat`:
```
 src/Schema/schema/mirror-catalog.json       | 30 +++++++++++++++++++++++++++++
 src/Teleframe/Ingest/MirrorResultPolicy.php |  7 ++++++-
 2 files changed, 36 insertions(+), 1 deletion(-)
```

**7** — `count(glob("src/Laravel/Migrations/*.php"))` → `32`. Unchanged; no migration touched.

## What remains unfixed

- **`tf_channels` does not exist and a channel's `access_hash` still cannot land.** Confirmed: `'tf_channels' in mirror-catalog.json` is `False`; the `channel` ctor routes to `tf_chats`, whose catalogued children are `migrated_to`/`admin_rights`/`default_banned_rights` — no `access_hash`, and no `access_hash` column on `tf_chats` itself. Per instruction I invented no table and no column. Closing it needs a schema decision (new table or new child table = new migration = the 32-migration ship-dial ceiling asserted by `ShipDialGoldenTest` / `MySqlDialPortabilityTest::CURATED_DIAL_COUNT`). **The channel hash does not land after my change — expected and correct.**
- **Newly exposed, not fixed:** writing a `tf_dialogs` row now attempts the `notify_settings` FK child and emits one non-fatal clue: `tf_dialogs_notify_settings: NOT NULL constraint failed … tf_dialogs_notify_settings.constructor`. `MirrorFactDecomposer::childRow()` (src/Schema/Mirror/MirrorFactDecomposer.php:218) only sets `constructor` when `$child->constructor !== ''`, i.e. the resolver believes `tf_dialogs_notify_settings` has no constructor column while the shipped DDL has it `NOT NULL` with no default. This is a pre-existing resolver/DDL mismatch on a child table, invisible until an edge makes `tf_dialogs` place at all; it does not block the insert (9 inserted, ingest continued) and it belongs to the child-table surface, not my two gates.
