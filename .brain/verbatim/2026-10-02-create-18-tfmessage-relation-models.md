Child level L2, WAVE W1. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Four previous lanes at this wave nested children and spent 45 minutes reading without writing a single file. Work solo and WRITE EARLY. Read only what you need, write, verify, report.

YOUR FAMILY: 18 classes referenced by relations already stubbed on TfMessage.php (~lines 122-211). Get the EXACT names from that file — do NOT derive from table names, the naming rule is not a pure function and two are deliberate exceptions.

Create each at src/Teleframe/Mirror/Models/<Class>.php:
TfMessageReplyMarkupRows, TfMessageGuestchatViaFrom, TfMessageRestrictionReason, TfMessageRichMessage, TfMessageEditDate, TfMessageEffect, TfMessageFromBoostsApplied, TfMessageFromRank, TfMessageGroupedId, TfMessagePaidMessageStars, TfMessagePostAuthor, TfMessageQuickReplyShortcutId, TfMessageReportDeliveryUntilDate, TfMessageScheduleRepeatPeriod, TfMessageSummaryFromLanguage, TfMessageTtlPeriod, TfMessageViaBotId, TfMessageViaBusinessBotId

TEMPLATES — read these two, then copy their shape exactly:
src/Teleframe/Mirror/Models/TfMessageSavedPeerId.php
src/Teleframe/Mirror/Models/TfMessageFromId.php

Most of your 18 are scalar-holder companions (a single int/string/bigint column beside (account_id,id)) and follow the same 25-line shape. Do not over-engineer: base class, $table, $primaryKey, casts, class PHPDoc, and the parent relation ONLY if your template has one.

Do NOT create TfMessageReplyMarkupRowsButtons — it is blocked behind the parent_position migration.

HARD CONSTRAINTS
- src/Teleframe/** is STRICTLY ZERO-REGEX: no preg_* anywhere.
- Create ONLY your 18. Do NOT edit TfMessage.php, TfMessageService.php, TfDialogFilter.php, existing models, migrations, tests, docs. Sibling lanes work concurrently.
- Check each class does not already exist before creating (test -e). Duplicate = fatal redeclare.
- Do NOT commit or push. No database, no .env, no Telegram.

Verify:
- php -l clean on all 18
- `timeout -k 5 600 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — paste the real tail and state explicitly whether TfMessage.php's 36 errors cleared. That is the point of your wave.
- `timeout -k 5 300 vendor/bin/phpunit --filter "RelationIntegrityTest|MessageMirrorTest|MessageQueryTest"` — paste the real tail

Return: 1) how many created 2) the shape rule you applied 3) REAL phpstan tail with an explicit before/after on your 36 4) REAL test tail 5) anything not done and why 6) any defect (file:line), not fixed

Evidence before assertions.

I'll start by reading the two templates and the relations in TfMessage.php.

Now let me get the exact column definitions from the migration.

Let me capture the phpstan BEFORE state while I write the files.

All 18 free. Writing now.

All 18 written. Now verify: `php -l` + zero-regex check.

Baseline confirmed: **38 total, of which 36 in TfMessage.php** (18 classes × 2 errors each). Now the after run.

The `childKey()` needs the `@property` PHPDoc — exactly what `TfChannelsRestrictionReason` has. Let me see all 8 errors.

**TfMessage.php's 36 errors are CLEARED.** Fixing my own 6 (`childKey()` needs `@property` PHPDoc, same as `TfChannelsRestrictionReason`).

Only2 remain, both in `TfMessageService.php` (a sibling lane's scope — `TfMessageServiceSavedPeerId`, not mine). Now the tests.

Done.

## 1) Created: 18 of 18

All under `src/Teleframe/Mirror/Models/`. (`git status` shows 25 untracked in that dir: my 18 + 7 `TfDialogFilter*` from a sibling lane. `git diff --stat` is empty — I touched zero tracked files.)

## 2) Shape rule applied

Copied `TfMessageFromId.php` (the richer template) exactly: `TfChildModel` base + `AccountScoped` trait, `$table` from the migration's `Schema::create` name, `$primaryKey = 'id'`, `$guarded = []`, casts for `account_id`/`id` **plus** every remaining column mapped to its migration type (`integer`/`bigInteger`/both → `'integer'`; `text` → no cast; `boolean` → `'boolean'`), and a `message(): BelongsTo` returning `$this->belongsTo(TfMessage::class, 'id', 'id')`.

Two variants off that base:
- **2 positioned1:N** — `TfMessageReplyMarkupRows`, `TfMessageRestrictionReason` — add `childKey(): array` returning `account_id`+`id`+`position` (their real PK is 3-part, per `TfChannelsRestrictionReason`) **plus** a `@property` PHPDoc block, which that template also carries and which the other 16 omit.
- `TfMessageGuestchatViaFrom` uses the flattened peer-pair shape (`_type`/`_id`, same as `TfMessageFromId`).
- **3 text columns get no cast** — `from_rank`, `post_author`, `summary_from_language` are `text` in the migration.

## 3) PHPStan — real tails, before/after

**BEFORE** (captured before writing, `/tmp/w1-phpstan-before.txt`):
```
  Line   Teleframe/Mirror/Models/TfMessage.php125    Class MeRezaRezaei\Teleframe\Mirror\Models\TfMessageReplyMarkupRows not found.
 🪪  class.notFound
  125    Parameter #1 $related of method Illuminate\Database\Eloquent\Model::hasMany()
         expects class-string<Illuminate\Database\Eloquent\Model>, string given.
         🪪  argument.type130    Class ...TfMessageGuestchatViaFrom not found.      [×2 errors]
  ...
 [ERROR] Found 38 errors
```

**AFTER:**
```
 ------ -----------------------------------------------------------------------
  Line   Teleframe/Mirror/Models/TfMessageService.php
 ------ -----------------------------------------------------------------------
  74     Class MeRezaRezaei\Teleframe\Mirror\Models\TfMessageServiceSavedPeerId not found.
         🪪  class.notFound
  74     Parameter #1 $related of method Illuminate\Database\Eloquent\Model::hasOne()
         expects class-string<Illuminate\Database\Eloquent\Model>, string given.
         🪪  argument.type
 ------ -----------------------------------------------------------------------

 [ERROR] Found 2 errors
```

**Explicit before/after on the 36: 36 → 0. `TfMessage.php` no longer appears in the output at all.** 38 → 2 overall. The 2 survivors are a sibling lane's `TfMessageService.php:74` (`TfMessageServiceSavedPeerId`) — not my scope, not created by me.

One intermediate step worth recording honestly: my first pass left 6 `property.notFound` errors because `childKey()` reads `$this->position` etc. and I had omitted the `@property` PHPDoc. Fixed by adding it, matching `TfChannelsRestrictionReason`. Final run is clean for my files.

## 4) Tests — real tail

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

........................ 24 / 24 (100%)

Time: 00:04.090, Memory: 109.00 MB

OK (24 tests, 116 assertions)
```

Also verified: `php -l` clean on all 18 (scripted, zero failures), and a `grep -E "preg_"` scan across all 18 → **zero-regex clean**.

## 5) Not done

`TfMessageReplyMarkupRowsButtons` — deliberately skipped per your instruction; blocked behind the `parent_position` migration. Nothing else in my scope was left.

## 6) Defects found, not fixed (all outside my scope)

- `src/Teleframe/Mirror/Models/TfMessageService.php:74` — references `TfMessageServiceSavedPeerId`, which does not exist; still 2 PHPStan errors. Another lane's `class.notFound`. I did not create it.
- **My own judgment call worth a reviewer's eye:** `TfMessageReplyMarkupRows` models `tf_messages_reply_markup_rows`, but its real parent is `tf_messages_reply_markup` (the ReplyMarkup union row), not `tfMessage` directly — and it has no `replyMarkupRows()` relation from `TfMessageReplyMarkup.php`. My `message()` relation is what `TfMessage.php:123-126` requires (it wires the `HasMany` there), so it matches the stub, but the table's true FK is to the reply_markup child. That's a genuine schema/relation mismatch someone with the migration should reconcile. I did not edit `TfMessageReplyMarkup.php` or any migration.

Nothing committed or pushed. No database, no `.env`, no network.
