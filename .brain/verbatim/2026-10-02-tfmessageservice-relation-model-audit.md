READ-ONLY TASK. Repo: /home/me/Documents/projects/teleframe.

GOAL: determine, for every existing class referenced as a relation target from src/Teleframe/Mirror/Models/TfMessageService.php, whether the class file EXISTS — and separately, which tables of the `tf_messages_service*` family have NO model file yet.

STEP 1. The five relation targets currently in TfMessageService.php are these class names (verify by reading the file yourself):
  TfMessageServiceFromId, TfMessageServiceReplyTo, TfMessageAction, TfMessageServiceReactions, TfMessageServiceTtlPeriod
For EACH: run `LC_ALL=C test -e src/Teleframe/Mirror/Models/<ClassName>.php && echo EXISTS || echo MISSING`. Report EXISTS/MISSING verbatim, and if MISSING also check the whole repo (`glob **/<ClassName>.php`) and report where it actually lives if anywhere.

STEP 2. Enumerate ALL .php files in src/Teleframe/Mirror/Models/ (just filenames, one per line) whose name starts with `TfMessageService`. This gives the set of service-family models that DO exist.

STEP 3. Read the migration(s) that create tables named `tf_messages_service_from_id`, `tf_messages_service_reply_to`, `tf_messages_service_reactions`, `tf_messages_service_ttl_period`, `tf_messages_saved_peer_id` / `tf_messages_service_saved_peer_id` if present, and for EACH report: does that table exist in migrations? What is its declared table name exactly? What is its primary key / column set? Show the verbatim `Schema::create` line + the primary key declaration.

STEP 4. THE CRITICAL QUESTION: for each of the 5 relation targets, does the target model's table (read the `protected $table` inside the model file) actually match a real migrated table? Report a table-by-table MATCH / MISMATCH table. This catches a relation pointing at a class whose $table does not exist.

CONSTRAINTS:
- READ-ONLY. Create/edit/delete NOTHING. No mutating git commands.
- Bound every bash command with `timeout -k 5 60`.
- Do NOT touch src/Teleframe/Mirror/Models/TfMessage.php or TfMessageService.php.

RETURN: the four steps' factual output, plus a final verdict line of the form:
"MISSING MODEL FILES FOR TfMessageService RELATIONS: <comma list or NONE>"
and
"REAL MIGRATED TABLES WITH NO MODEL: <comma list>"

I'll start by reading the model file and checking existence of each relation target.

All five exist. Now enumerating the service family and locating migrations.

All checks done. Findings below.

## STEP 1 — Existence of the 5 relation targets

Verified against `src/Teleframe/Mirror/Models/TfMessageService.php:47-70` — the five relation targets are exactly as stated.

| Class | Result |
|---|---|
| TfMessageServiceFromId | **EXISTS** |
| TfMessageServiceReplyTo | **EXISTS** |
| TfMessageAction | **EXISTS** |
| TfMessageServiceReactions | **EXISTS** |
| TfMessageServiceTtlPeriod | **EXISTS** |

None MISSING, so no repo-wide fallback was needed; a confirming find (excluding vendor/node_modules) returned each at its own `src/Teleframe/Mirror/Models/<Class>.php` and nothing else.

## STEP 2 — `TfMessageService*` files in `src/Teleframe/Mirror/Models/`

```
TfMessageService.php
TfMessageServiceFromId.php
TfMessageServiceReactions.php
TfMessageServiceReplyTo.php
TfMessageServiceTtlPeriod.php
```
5 files (dir holds 218 model files total).

## STEP 3 — Migrations

Single source: `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` (methods `createServiceMessages()` / `createServiceMessageChildren()`), plus `2026_09_14_200012_create_tf_message_medias_tables.php:89` for the action table.

| Table | In migrations | Verbatim `Schema::create` | Primary key |
|---|---|---|---|
| `tf_messages_service_from_id` | yes | `Schema::create('tf_messages_service_from_id', function (Blueprint $table) {` (…200010:440) | `$table->primary(['account_id', 'id']);` (:445) |
| `tf_messages_service_reply_to` | yes | `Schema::create('tf_messages_service_reply_to', function (Blueprint $table) {` (…200010:456) | `$table->primary(['account_id', 'id']);` (:475) |
| `tf_messages_service_reactions` | yes | `Schema::create('tf_messages_service_reactions', function (Blueprint $table) {` (…200010:478) | `$table->primary(['account_id', 'id']);` (:484) |
| `tf_messages_service_ttl_period` | yes | `Schema::create('tf_messages_service_ttl_period', function (Blueprint $table) {` (…200010:487) | `$table->primary(['account_id', 'id']);` (:491) |
| `tf_messages_service_saved_peer_id` | yes | `Schema::create('tf_messages_service_saved_peer_id', function (Blueprint $table) {` (…200010:448) | `$table->primary(['account_id', 'id']);` (:453) |
| `tf_messages_saved_peer_id` (non-service variant) | yes | `Schema::create('tf_messages_saved_peer_id', function (Blueprint $table) {` (…200010:148) | `$table->primary(['account_id', 'id']);` (:153) |
| `tf_messages_service_action` | yes | `Schema::create('tf_messages_service_action', function (Blueprint $table) {` (…200012:89) | `$table->primary(['account_id', 'id']);` (…200012:194) |

Column sets: from_id = account_id, id, from_id_type, from_id_id. saved_peer_id (both variants) = account_id, id, saved_peer_id_type, saved_peer_id_id. reply_to = 17 cols (constructor, 4 bools, reply_to_msg_id, reply_to_peer_id_type/_id, reply_to_top_id, quote_text, quote_offset, todo_item_id, poll_option, peer_type, peer_id, story_id). reactions = account_id, id, min, can_see_list, reactions_as_tags. ttl_period = account_id, id, ttl_period.

Note: there is **no** `tf_messages_service_action` in the 200010 file — the action table lives in 200012. Unrelated but adjacent: `tf_message_actions` / `tf_message_actions_users` are a *different* pair (keyed on `message_action_id`) from 2026_09_29_000100:150/159.

## STEP 4 — $table vs real migrated table

| Relation target | Model `$table` (file:line) | Migrated? | Verdict |
|---|---|---|---|
| TfMessageServiceFromId | `tf_messages_service_from_id` (…FromId.php:15) | yes | **MATCH** |
| TfMessageServiceReplyTo | `tf_messages_service_reply_to` (…ReplyTo.php:15) | yes | **MATCH** |
| TfMessageAction | `tf_messages_service_action` (…Action.php:19) | yes | **MATCH** |
| TfMessageServiceReactions | `tf_messages_service_reactions` (…Reactions.php:15) | yes | **MATCH** |
| TfMessageServiceTtlPeriod | `tf_messages_service_ttl_period` (…TtlPeriod.php:15) | yes | **MATCH** |

All 5 relations resolve to classes whose `$table` is a genuinely migrated table. The full `tf_messages_service*` family is 7 tables: service, service_action, service_from_id, service_reactions, service_reply_to, service_saved_peer_id, service_ttl_period. Six are covered (service by TfMessageService; the other five by the relation targets / TfMessageAction). The gap is `tf_messages_service_saved_peer_id` — `TfMessageSavedPeerId.php:15` binds to the **non-service** `tf_messages_saved_peer_id`, so the service-side saved_peer_id table has no model and no relation reaches it.

One related hazard worth flagging (not a defect I changed, just adjacent): the relations use `$this->hasOne(X::class, 'id', 'id')` keyed on `id` alone, while every child table's primary key is the composite `['account_id', 'id']`. In a multi-account table set that key is not unique on its own — `TfChildModel` and the `AccountScoped` trait are what make it safe, so correctness depends on the scope trait being applied. Worth a targeted test rather than a change, since I did not read those files.

MISSING MODEL FILES FOR TfMessageService RELATIONS: NONE
REAL MIGRATED TABLES WITH NO MODEL: tf_messages_service_saved_peer_id
