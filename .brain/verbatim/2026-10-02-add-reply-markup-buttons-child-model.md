Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY. One file, one job.

Create exactly ONE file: src/Teleframe/Mirror/Models/TfMessageReplyMarkupRowsButtons.php

It binds tf_messages_reply_markup_rows_buttons, the LAST genuinely-unbound table in the project. The other five unbound tables (tf_message_actions, tf_message_actions_users, tf_message_entities, tf_message_medias, tf_message_medias_ttl_seconds) are SETTLED DEAD — the plural family is live and modelled, and the singular ones have no writer because mirror-catalog.json gives them an empty "base", so MirrorTableResolver fabricates a column no payload carries. Do NOT create models for those five. If you think that is wrong, say so in your return with evidence, but do not act on it.

TEMPLATES — read these first, copy their shape exactly:
- src/Teleframe/Mirror/Models/TfMessageReplyMarkupRows.php  (the direct parent; position IN its PK)
- src/Teleframe/Mirror/Models/TfChannelsRestrictionReason.php  (a positioned 1:N child with childKey() and an @property block)
- src/Teleframe/Mirror/Models/TfDialogFilterTitleEntities.php  (a fresh positioned child from the previous wave)

KEY FACTS YOU MUST NOT GET WRONG
- The table's primary key was JUST corrected to (account_id, id, position, parent_position) in src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php. Read that file's buttons block — the comment there explains why. Eloquent has one key slot, so follow the same ruling the siblings use and say in your return what you chose and why.
- Its real parent is tf_messages_reply_markup_rows via parent_position, NOT TfMessage directly. The parent accessor therefore belongs on tf_messages_reply_markup_rows and joins on parent_position, not on position. Get this right.
- TfMessageReplyMarkupRows.php:14-15 currently carries a docblock saying this model is "blocked behind its parent_position migration". That blocker is now GONE. Fix that stale sentence in that file (it is the only existing file you may edit) and add the child relation there, since the parent is where it belongs.

CONSTRAINTS
- src/Teleframe/** is STRICTLY ZERO-REGEX: no preg_* anywhere you write.
- Create your one file; edit ONLY TfMessageReplyMarkupRows.php and only for the stale docblock plus the child relation. Touch nothing else — no migrations, tests, docs, or other models.
- Check the class does not already exist first (test -e plus a grep for the declaration).
- Do NOT commit or push. No database, no .env reads, no Telegram contact.

VERIFY
- php -l clean on both files
- `timeout -k 5 600 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — paste the REAL tail and state explicitly whether it is [OK] No errors
- `timeout -k 5 300 vendor/bin/phpunit --filter "RelationIntegrityTest"` — paste the REAL tail
- grep preg_ across both files returns nothing
- git status --short shows only your two files

Return: 1) the paths 2) the base class and key ruling you chose and why 3) how the parent relation joins on parent_position rather than position 4) REAL phpstan tail 5) REAL test tail 6) anything not done and why

Evidence before assertions.

I'll start by reading the templates and constraints.

No pre-existing class. Writing the model now.

Now the parent file — stale docblock plus the child relation.

Done. Evidence below.

**1) Paths**
- Created: `src/Teleframe/Mirror/Models/TfMessageReplyMarkupRowsButtons.php`
- Edited (only the stale docblock + the child relation): `src/Teleframe/Mirror/Models/TfMessageReplyMarkupRows.php:12-18` (docblock), `:8` (`use …HasMany`), `:56-81` (`buttons()`)
- Pre-existence check: `test -e …` → `FILE ABSENT`; `grep -rn "TfMessageReplyMarkupRowsButtons" src/ tests/` → no hits. Nothing else touched.

**2) Base class and key ruling**
`TfChildModel` + `AccountScoped` — same as its siblings. `protected $primaryKey = 'id'`, **not** `'parent_position'`, and not a composite (Eloquent has one key slot). Why `id`: no single column of `(account_id, id, position, parent_position)` is unique — `id` repeats per position and per parent row, exactly the case the just-corrected migration comment cites (`position` 0 for every lone button of a one-button-per-row keyboard). So `id` is a documented best-effort scalar stand-in; the full four-column identity is carried by `childKey()`, which I returned as all four columns. This is the same ruling `TfChannelsRestrictionReason` (real PK `account_id, id, position`) and `TfDialogFilterTitleEntities` use, extended to the fourth column.

**3) How the parent relation joins on `parent_position`**
The accessor lives on the parent (`TfMessageReplyMarkupRows::buttons()`), not as a `belongsTo` on the child, and the *foreign* key is the child's `parent_position` matched against the parent's `position` — never the button's own `position`. Verified generated SQL (sqlite resolver, model only, no DB):

```
select * from "tf_messages_reply_markup_rows_buttons"
 where "tf_messages_reply_markup_rows_buttons"."parent_position" = ?
   and "tf_messages_reply_markup_rows_buttons"."parent_position" is not null
   and "id" = ?
bindings: [2,5]     (row position=2, message id=5)
```

I added the `id` leg deliberately: row identity is `(account_id, id, position)`, `position` is not unique inside a message, and `account_id` arrives via `AccountScope`. Without it, row 2 of message A would also return message B's row-2 buttons — the same silent cross-row collision class the widened PK was created to kill. `childKey()` proof: `{"account_id":41,"id":5,"position":0,"parent_position":2}`.

**4) REAL phpstan tail**
```
 [OK] No errors
PHPSTAN_EXIT=0
```
Explicitly: it **is** `[OK] No errors`.

**5) REAL test tail**
```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist
...........                                                       11 / 11 (100%)
Time: 00:01.521, Memory: 105.00 MB
OK (11 tests, 64 assertions)
PHPUNIT_EXIT=0
```
Plus `php -l`: "No syntax errors detected" on both files; `grep -n "preg_"` on both → exit 1, no matches; `git status --short` → exactly ` M src/Teleframe/Mirror/Models/TfMessageReplyMarkupRows.php` and `?? src/Teleframe/Mirror/Models/TfMessageReplyMarkupRowsButtons.php`. No commit, no push, no DB, no `.env`.

**6) Not done, and why**
- No test coverage added for `buttons()` — outside my file budget (only one new file + one edit). `RelationIntegrityTest`'s FK tables live in the `2026_09_14_299999` migration and `tf_messages_reply_markup_rows_buttons` is not among them; adding it there would mean touching the migration and the test, both out of scope. If you want it, that is a follow-up wave: one FK (`account_id, id, parent_position → tf_messages_reply_markup_rows(account_id, id, position)`) plus a `test_model_relations_resolve_to_the_fk_pairs` entry.
- No `belongsTo` from the button to its row. With one key slot the only pair is `(parent_position → position)`, which is ambiguous across rows of one message and would resolve to whichever row sorted first — a silent wrong answer, so I documented its absence in the child's docblock instead. Read the link from the parent.
- The five dead tables (`tf_message_actions`, `tf_message_actions_users`, `tf_message_entities`, `tf_message_medias`, `tf_message_medias_ttl_seconds`): I concur, no evidence against. `mirror-catalog.json` declares no `base` for them (`"entities"` is `"1:N child"`, plural → `tf_messages_entities`), and the live plural family is modelled and FK-backed (`RelationIntegrityTest` asserts `tf_messages_entities` CASCADE from `tf_messages`); `TfMessageEntity`/`TfMessageMedia` exist. A singular model would only add a column `MirrorTableResolver` fabricates.
