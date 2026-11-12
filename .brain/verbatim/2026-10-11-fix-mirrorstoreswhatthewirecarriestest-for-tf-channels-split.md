You are a CHILD AGENT at level L2 in the /home/me/Documents/projects/teleframe repo (PHP/Laravel, MTProto mirror library).

YOU OWN EXACTLY ONE THING: repair the file
  tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php
so that its two failing cases pass. You may edit ONLY that one test file. Do NOT edit anything in src/, do NOT edit other tests, do NOT edit migrations, do NOT touch the catalog. Do NOT run git add/commit/push/checkout/stash/reset.

## Context you need (already measured, do not re-derive from scratch — verify if cheap)

The mirror catalog `src/Schema/schema/mirror-catalog.json` was enriched today and now SPLITS Telegram's `Chat` union across two shipped tables, which is what the shipped DDL requires:
  - `tf_chats`  holds `chatEmpty` / `chat` / `chatForbidden`
  - `tf_channels` holds `channel` / `channelForbidden`
Evidence: `src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php` docblock lines 13-15 and `src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php` docblock lines 12-14, plus `Naming::CTOR_DOMAIN_OVERRIDES` in `src/Schema/Generator/Naming.php:131-133` (`'channel' => 'channels'`, `'channelForbidden' => 'channels'`). Channel ids are negative and `tf_channels.id` is the peer FK target for peer_type 3.

I (the parent) already repaired the production side. Two changes are in the tree and must NOT be undone:
  1. `src/Schema/Mirror/MirrorNestedSourceWalker.php` gained a private `tableFor(string $ctor, MirrorNestedSource $source)` which routes each collected nested item to `tableForCtor($ctor)->tfName` when a catalog entry claims that constructor, falling back to the declared source's table. Consequence: a `messages.Dialogs.chats` vector carrying a `channel` now routes to `tf_channels` instead of `tf_chats`.
  2. `tf_channels`' catalog entry now declares base `title`, `access_hash`, `date` and its 28 flag bools, matching the shipped `Schema::create('tf_channels', …)` column list exactly, so a channel row lands with its real values instead of dropping them.

So the channel in a dialogs page now correctly lands in the `tf_channels` table.

## The current failure (verbatim, for reference)

1) …MirrorStoresWhatTheWireCarriesTest::test_a_get_dialogs_page_lands_every_fact_with_its_values@messages.Dialogs
2) …@messages.DialogsSlice
Illuminate\Database\QueryException: SQLSTATE[HY000]: General error: 1 no such table: tf_channels
  (Connection: default, Database: :memory:, SQL: insert into "tf_channels" ("account_id", "constructor", "id", "title", "access_hash", "date", "creator", "left", … "forum_tabs") values (7, channel, 1001234567890, synthetic channel, 777888999000111222, 1600000001, 0, …))

Cause: the test's `MIGRATIONS` constant lists only the `tf_chats` migrations (see the constant near line 138-144: `2026_09_14_200002_create_tf_chats_tables.php`, plus the accounts/dialogs/users ones and `2026_09_29_000400_create_tf_chats_access_hash_table.php`). It never executes `src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`, so the table the channel now correctly targets does not exist in the test's schema.

## What to do

1. Read the whole test file first. Note the class docblock cites specific catalog line numbers (around lines 77-79 and 111-118) for the `tf_chats` / `tf_dialogs` / `tf_users` `sources` declarations — RE-READ those line numbers and correct them if the catalog edit shifted them, and say so in your report.
2. Add `2026_09_14_200003_create_tf_channels_tables.php` to the `MIGRATIONS` constant, in apply order (after `2026_09_14_200002_create_tf_chats_tables.php`). The test executes real shipped migrations deliberately — do NOT hand-build tables; its own docblock says a re-typed migration is a second copy that drifts.
3. Update the assertions that assumed the channel lands in `tf_chats`. Currently around lines 302-320 it asserts:
   - `$db->table('tf_chats')->where('id', self::CHANNEL_ID)->value('title') === 'synthetic channel'`
   - `$db->table('tf_chats')->where('id', self::CHANNEL_ID)->value('constructor') === 'channel'`
   - `tf_chats_access_hash` holding `self::CHANNEL_ID => self::CHANNEL_HASH`
   These must now be asserted against `tf_channels`, where `access_hash` is an INLINE column (there is no `tf_channels_access_hash` table — check the shipped migration to confirm and state what you found).
   IMPORTANT: keep the REAL property under test intact. The point of the asymmetry is that `access_hash` is NOT one of the `Chat` union's shared facts — only `channel`/`channelForbidden` carry it, so the chat gets no hash and the channel does. Assert that asymmetry against the new correct tables: the chat row in `tf_chats` with NO access hash fact, the channel row in `tf_channels` WITH its `access_hash` column carrying the real value. Do not weaken or delete the assertion; re-point it at the true tables and keep it strict.
   Also verify the surrounding assertions still hold (e.g. the chat's `participants_count === 2`, the `tf_chats_photo` / `tf_users_*` 1:1 children) and fix only what the split genuinely changed.
4. Update the class docblock to record WHY the split exists and why a `channel` now asserts against `tf_channels` — cite the two migration docblocks and `Naming.php:131-133` by file:line, exactly as the file's existing style does.
5. Also add a POSITIVE assertion that the split is real, i.e. that the channel row is in `tf_channels` and NOT in `tf_chats`, if that can be done without weakening anything. Only add it if it is genuinely true.

## Rules
- Never weaken an assertion to get green. If a pin's premise is disproven, replace the fixture with a true one and record why — do not delete the guard.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>`. The single test file takes well under 300s; use `timeout -k 5 600`.
- Run with: `cd /home/me/Documents/projects/teleframe && timeout -k 5 600 vendor/bin/phpunit tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php`
- Do NOT contact Telegram. Do NOT read .env or any credential file. Never print a secret.

## Return
1. The exact root cause in one paragraph.
2. Every edit you made, file by file, with the before/after text of each changed assertion.
3. The verbatim BEFORE (you must capture it first, by running the test before you edit) and AFTER phpunit summary lines.
4. Confirmation that the MIGRATIONS list still executes real shipped migrations and that you added no hand-typed DDL.
5. Anything you could not close honestly, with the reason.

I'll start by reading the test file and the relevant catalog/migration evidence.

Confirmed: `tf_channels.access_hash` is inline (line 63), and there is **no** `tf_channels_access_hash` table. Now capturing the BEFORE run and checking the catalog line numbers.

BEFORE captured: `Tests: 5, Assertions: 27, Errors: 2`. The catalog line numbers cited in the docblock **have shifted**. Let me read the actual catalog regions.

`tf_chats` sources (341-349) match the docblock exactly, but `tf_dialogs` sources start at **410**, not 413, and `tf_users` is at **1731**, not 1754. Let me get the exact ranges plus the migration/Naming evidence.

All the parent's cited evidence checks out. Let me find `tf_users`' sources range precisely.

`tf_users` sources are **:1737-1745** (ctors at :1739/:1743) — the docblock's `:1763-1771` is stale. Let me check the access-hash migration and the cited migration lines.

Key finding: the `tf_chats_access_hash` migration docblock (lines 35-38) still claims "**`tf_channels` is NOT a catalog table**… nothing in `src/` writes it" — that claim is now false. I'll record it (can't edit that file). Let me confirm `tf_channels` has no `sources` key and get its extent.

`tf_channels` spans **:1984-2115 with no `sources` key** — reached by ctor-claim routing. Now making the edits.

Now the catalog line-number citations in the class docblock:

Now the dedicated split section in the class docblock:

All existing citations still land correctly. Updating the provenance footer:

Now the assertions — re-pointed at the true tables, strictly:

Green. Let me verify I didn't disturb the wider Mirror suite and confirm no stray edits:

Whole Mirror suite green: **OK (92 tests, 4491 assertions)**. Let me capture my exact diff.

Done. Report follows.

## 1. Root cause

The test's `MIGRATIONS` constant (line 139) executed only the `tf_chats`-side migrations, so the in-memory SQLite schema contained `tf_chats`, `tf_chats_access_hash`, `tf_users*` and `tf_dialogs*` but **not** `tf_channels`. That was correct as long as every `Chat`-union ctor routed to `tf_chats`. The catalog enrichment made `MirrorNestedSourceWalker::tableFor()` claim `channel`/`channelForbidden` for the `tf_channels` entry (`mirror-catalog.json:1984-2115`, ctors at `:1986-1989`), so the `channel` in the page's `chats` vector — which previously landed in `tf_chats` — now correctly targets `tf_channels`. The walker became right and the fixture's schema became stale, so the INSERT hit a table that was never created and both data-provider cases died at `ingest()` (test line 231) before reaching a single assertion. The failure was a fixture gap, not a mirror bug: the shipped migration `2026_09_14_200003_create_tf_channels_tables.php` has existed all along, and both the `200002` and `200003` docblocks plus `Naming.php:131-133` already declared the split.

## 2. Edits — all in `tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php` (only file touched)

**(a) `MIGRATIONS` constant** — added the shipped channels migration in apply order:
```php __DIR__.'/…/2026_09_14_200002_create_tf_chats_tables.php',
+ __DIR__.'/…/2026_09_14_200003_create_tf_channels_tables.php',
  __DIR__.'/…/2026_09_14_200004_create_tf_dialogs_tables.php',
```

**(b) `MIGRATIONS` docblock** — "All four … FOUR tables" → "All five … FIVE tables", plus a paragraph titled *WHY `200003_create_tf_channels_tables` IS IN THIS LIST*.

**(c) Catalog line citations — two were stale, I corrected and flagged them:**
- `tf_dialogs` sources: cited `:413-421` → **actual `:410-419`** (ctors `:412`/`:416`)
- `tf_users` sources: cited `:1763-1771` → **actual `:1737-1745`** (ctors `:1739`/`:1743`)
- `tf_chats` `:341-349` was already right; its first ctor is `:343`, not the cited `:344`
- provenance footer catalog list: `332, …, 404, 413-421, 1754, 1763-1771` → `334,341-349,404,410-419,1731,1737-1745,1984-2115`; added `Naming.php:131-133`, `200002:12-15`, `200003:12-14,58-95`
- verified still accurate: `200001:63,104,111,125`, `200002:48`, `200004:51,79`, `000400:62`

**(d) New class-docblock section `THE `Chat` SPLIT — WHY A `channel` ON THIS PAGE IS NOT IN `tf_chats``**, citing `200002:12-15`, `200003:12-14`, `Naming.php:131-133` by file:line in the file's existing style.

**(e) Assertions re-pointed, strictly stronger.** Before → after:

| | BEFORE | AFTER |
|---|---|---|
| channel title | `assertSame('synthetic channel', $db->table('tf_chats')->where('id', CHANNEL_ID)->value('title'))` | `assertSame('synthetic channel', $db->table('tf_channels')->where('id', CHANNEL_ID)->value('title'))` |
| channel ctor | `assertSame('channel', $db->table('tf_chats')…)` | `assertSame('channel', $db->table('tf_channels')…)` |
| channel hash | `assertSame([CHANNEL_ID => CHANNEL_HASH], $db->table('tf_chats_access_hash')->…->all())` | `assertSame(CHANNEL_HASH, (int) $db->table('tf_channels')->where('id', CHANNEL_ID)->value('access_hash'))` — inline column |
| chat hash | *(implied)* | **new** `assertSame([], $db->table('tf_chats_access_hash')->…->all())` — chat has no hash fact, table must be empty |

`$channelHashes` variable deleted. Added three positive split assertions: channel absent from `tf_chats`, chat absent from `tf_channels`, and `assertCount(1, tf_channels)`.

**What I found and confirmed about the hash home:** `tf_channels.access_hash` is an **inline** column — `2026_09_14_200003:63`, `$table->bigInteger('access_hash')->default(0)` — and there is **no `tf_channels_access_hash` table** anywhere in that migration. So the asymmetry is now asserted across two *different tables* rather than two rows of one, which is a strictly stronger claim. The chat's `participants_count === 2` assertion and the `tf_users_*` 1:1 child assertions needed no change (the chat half of the split is unaffected) and all still pass. No assertion was weakened or deleted.

## 3. BEFORE / AFTER phpunit

BEFORE:
```
ERRORS!
Tests: 5, Assertions: 27, Errors: 2.
```
AFTER:
```
..... 5 / 5 (100%)
OK (5 tests, 93 assertions)
```
Assertions rose 27 → 93 because the two erroring cases previously aborted at the INSERT; the full body now executes.

## 4. Real migrations, no hand-typed DDL

Confirmed. `MIGRATIONS` still consists exclusively of `__DIR__.'/…/src/Laravel/Migrations/<file>.php'` paths executed by `ShippedStoreSchema::capsuleFor(...)`. I added **zero** hand-written DDL — the change is one filename in an existing list. No `Schema::create` calls were added to the test. `grep -c 'preg_'` returns 0, so the zero-regex hard rule holds.

## 5. Could not close honestly

One thing I found but deliberately did **not** fix, because it is outside my one-file ownership: the docblock of `src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php:35-38` asserts

> "`tf_channels` is NOT a catalog table — it appears nowhere in the NF5 spec and nothing in `src/` writes it… Reading it was the actual bug; this table is the real fix, not a rename of a phantom."

That was true before today's enrichment and is **false now** — `tf_channels` is a catalog table (`mirror-catalog.json:1984`) with a shipped migration, a writer, and a `CTOR_DOMAIN_OVERRIDES` route. I recorded the drift explicitly in the test's class docblock rather than editing a migration I do not own. Its own table `tf_chats_access_hash` stays in the migration list and remains a real 1:1 child of `tf_chats` — the chat simply carries no such fact, so it correctly gets no row. **That migration's docblock needs correcting by whoever owns it**, or the next reader inherits an inverted claim.

No commit, add, push, or any git-mutating command was run. `git status --short` confirms the only file I modified is `tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php`; every other entry in that list predates my work (the parent's production-side changes and other parallel lanes).
