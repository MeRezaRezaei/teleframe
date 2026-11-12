Child level L2, WAVE W1. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Prior lanes at this wave nested and stalled for 45 minutes with no files written. Work solo and WRITE EARLY. Read only what you need, write, verify, report.

YOUR FAMILY: 7 classes referenced by relations already stubbed on TfDialogFilter.php (~lines 56-89). Get the EXACT names from that file.

Create each at src/Teleframe/Mirror/Models/<Class>.php:
TfDialogFilterTitle, TfDialogFilterTitleEntities, TfDialogFilterPinnedPeers, TfDialogFilterIncludePeers, TfDialogFilterExcludePeers, TfDialogFilterEmoticon, TfDialogFilterColor

TEMPLATES — read these two, copy their shape exactly:
src/Teleframe/Mirror/Models/TfDialogFilter.php  (the root you are completing)
src/Teleframe/Mirror/Models/TfMessageSavedPeerId.php (a bare peer-pair child)

PK shapes, which decide the base class and primaryKey:
title, emoticon, color -> (account_id, id): id unique per parent
title_entities, pinned_peers, include_peers, exclude_peers -> (account_id, id, position): id NOT unique

Several of your tables are peer-pair holders (include_peers, exclude_peers, pinned_peers carry chat_id/user_id/channel_id/msg_id). TfMessageSavedPeerId is exactly that shape — use it for those three.

HARD CONSTRAINTS
- src/Teleframe/** is STRICTLY ZERO-REGEX: no preg_* anywhere.
- Create ONLY your 7. Do NOT edit TfDialogFilter.php, TfMessage.php, TfMessageService.php, existing models, migrations, tests, docs. Sibling lanes work concurrently.
- Check each class does not already exist first (test -e). Duplicate = fatal redeclare.
- Do NOT add a filters() relation to TfDialog.php — a recorded decision says this family stands alone.
- Do NOT commit or push. No database, no .env, no Telegram.

Verify:
- php -l clean on all 7
- `timeout -k 5 600 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — paste the real tail and state explicitly whether TfDialogFilter.php's 14 errors cleared. Other families' errors are not yours.
- `timeout -k 5 300 vendor/bin/phpunit --filter RelationIntegrityTest` — paste the real tail

Return: 1) how many created 2) the shape/PK rule you applied 3) REAL phpstan tail with an explicit statement on whether your 14 cleared 4) REAL test tail 5) anything not done and why 6) any defect (file:line), not fixed

Evidence before assertions.

I'll start by reading the template files and checking what exists.

Now the exact columns from the migration:

All 7 absent. Writing now.

Sibling lanes are landing files concurrently (26 → 2 errors across two runs). Let me get a final stable run:

Done.

**1) Created: 7 of 7** — all verified absent first (`test -e`), so no redeclare.

**2) Shape/PK rule applied** — columns read from `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:185-273`, not guessed:

| Class | table | real PK | base | `$primaryKey` |
|---|---|---|---|---|
| TfDialogFilterTitle | tf_dialog_filters_title | (account_id, id) | TfChildModel + AccountScoped | `id` |
| TfDialogFilterEmoticon | tf_dialog_filters_emoticon | (account_id, id) | same | `id` |
| TfDialogFilterColor | tf_dialog_filters_color | (account_id, id) | same | `id` |
| TfDialogFilterTitleEntities | tf_dialog_filters_title_entities | (account_id, id, position) | same | `id` (best-effort) |
| TfDialogFilterPinnedPeers | tf_dialog_filters_pinned_peers | (account_id, id, position) | same | `id` (best-effort) |
| TfDialogFilterIncludePeers | tf_dialog_filters_include_peers | (account_id, id, position) | same | `id` (best-effort) |
| TfDialogFilterExcludePeers | tf_dialog_filters_exclude_peers | (account_id, id, position) | same | `id` (best-effort) |

All 7 extend `TfChildModel` + `AccountScoped` (not `MirrorChildModel`, whose `account_id` primaryKey suits child-tables whose parent key isn't a real column). `primaryKey = 'id'` in every case, per `TfMessageSavedPeerId:17`; the docblock states per class whether `id` is unique per parent or a best-effort stand-in. Peer-pair trio carries the `TfMessageSavedPeerId` shape plus `chat_id`/`user_id`/`access_hash`/`channel_id`/`msg_id`/`position` casts. Each has a `filter()` belongsTo. No `filters()` on TfDialog. Zero `preg_*` (grep confirmed). `php -l` clean on all 7.

**3) REAL phpstan tail** (final run):

```
 ------ -----------------------------------------------------------------------
  Line   Teleframe/Mirror/Models/TfMessageService.php                             ------ -----------------------------------------------------------------------
  74     Class                                                                         MeRezaRezaei\Teleframe\Mirror\Models\TfMessageServiceSavedPeerId not   
         found.                                                                 🪪  class.notFound                                                       💡  Learn more at https://phpstan.org/user-guide/discovering-symbols   
  74     Parameter #1 $related of method         Illuminate\Database\Eloquent\Model::hasOne() expects class-string<Ill  
         uminate\Database\Eloquent\Model>, string given.                        
         🪪  argument.type                                                       
 ------ ----------------------------------------------------------------------- [ERROR] Found 2 errors
```

**TfDialogFilter.php's 14 errors: CLEARED — 0 occurrences of the string `TfDialogFilter` in the phpstan output** (`grep -c` = 0). My 7 also contribute 0 errors. The 2 remaining are another lane's family (`TfMessageServiceSavedPeerId`), not mine.

**4) REAL test tail**:
```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist
...........                                                       11 / 11 (100%)
Time: 00:02.259, Memory: 105.00 MB
OK (11 tests, 64 assertions)
```

**5) Not done / why** — nothing in scope. Deliberately untouched: TfDialogFilter.php, TfMessage.php, TfMessageService.php, migrations, tests, docs. No commit, no push, no DB, no .env, no Telegram.

**6) Defects found, not fixed (not mine to fix):**
- `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:14` — the migration's own header comment says it was created for tables that "nine did not", but lines 168-273 *do* create the 8 `tf_dialog_filters*` tables. Stale/contradictory docblock; harmless to runtime.
- `src/Teleframe/Mirror/Models/TfMessageService.php:74` — references `TfMessageServiceSavedPeerId`, which does not exist. Live phpstan error in a sibling lane's territory; not created by me.
- Concurrency hazard worth flagging: two consecutive phpstan runs reported 26 then 2 errors purely because sibling lanes were writing files mid-run. Evidence-based tails are only valid for the instant they were taken.
