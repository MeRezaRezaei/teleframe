READ-ONLY TASK (you own NO file; do not edit or create anything). Repo: /home/me/Documents/projects/teleframe. Working dir for commands: that path.

You are a verification child at level L3. You must not widen scope, must not spawn further agents, and must not modify any file.

GOAL: audit CLASS-NAME COLLISION risk for a set of candidate Eloquent model class names, per the rule in docs/schema/model-build-order.md section 1f-bis ("grep the class name before writing the file, not after... A collision is a fatal redeclare at autoload time").

STEP 1. For EACH of these 20 candidate class names, report EXISTS / FREE:
TfMessageReplyMarkupRows, TfMessageGuestchatViaFrom, TfMessageServiceSavedPeerId, TfMessageRestrictionReason, TfMessageReplyMarkupRowsButtons, TfMessageRichMessage, TfMessageEditDate, TfMessageEffect, TfMessageFromBoostsApplied, TfMessageFromRank, TfMessageGroupedId, TfMessagePaidMessageStars, TfMessagePostAuthor, TfMessageQuickReplyShortcutId, TfMessageReportDeliveryUntilDate, TfMessageScheduleRepeatPeriod, TfMessageSummaryFromLanguage, TfMessageTtlPeriod, TfMessageViaBotId, TfMessageViaBusinessBotId.

For each EXISTING one, also print the exact `$table = '...'` line it binds (so a different-table binding is visible).

STEP 2. Also check the same names case-insensitively anywhere else in src/ (not just src/Teleframe/Mirror/Models/), because a class declared in a different namespace/dir would still be a redeclare risk: `LC_ALL=C grep -rniE 'class (TfMessageReplyMarkupRows|TfMessageGuestchatViaFrom|...all 20...)\b' src/`.

STEP 3. List every existing file matching src/Teleframe/Mirror/Models/TfMessage*.php and, for each, print its `$table` line. This shows the companion family already present.

STEP 4. Run `LC_ALL=C git status --short` and `LC_ALL=C git log --oneline -5` and report verbatim, so we can see whether other lanes are already editing files in that directory or whether TfMessage.php itself is dirty.

CONSTRAINTS: every shell command must be wrapped in `timeout -k 5 <secs> <cmd>` with a realistic bound (LC_ALL=C grep over src/ : 60s; ls/glob: 15s). Zero-regex rule applies to src/ code but you write no code.

RETURN, verbatim, with no summarising away of detail:
1. A table: candidate name | EXISTS/FREE | $table line if EXISTS.
2. The raw output of step 2 (or "no matches").
3. The TfMessage*.php file list with $table lines.
4. Raw `git status --short` and `git log --oneline -5` output.
5. Any collision or near-collision you found, with file:line.
Do not fix anything. Report only.

I'll run the audit steps now.

# Collision audit — verbatim report

## 1. Candidate table (20 names)

| Candidate class name | EXISTS/FREE | `$table` line if EXISTS |
|---|---|---|
| TfMessageReplyMarkupRows | FREE | — |
| TfMessageGuestchatViaFrom | FREE | — |
| TfMessageServiceSavedPeerId | FREE | — |
| TfMessageRestrictionReason | FREE | — |
| TfMessageReplyMarkupRowsButtons | FREE | — |
| TfMessageRichMessage | FREE | — |
| TfMessageEditDate | FREE | — |
| TfMessageEffect | FREE | — |
| TfMessageFromBoostsApplied | FREE | — |
| TfMessageFromRank | FREE | — |
| TfMessageGroupedId | FREE | — |
| TfMessagePaidMessageStars | FREE | — |
| TfMessagePostAuthor | FREE | — |
| TfMessageQuickReplyShortcutId | FREE | — |
| TfMessageReportDeliveryUntilDate | FREE | — |
| TfMessageScheduleRepeatPeriod | FREE | — |
| TfMessageSummaryFromLanguage | FREE | — |
| TfMessageTtlPeriod | FREE | — |
| TfMessageViaBotId | FREE | — |
| TfMessageViaBusinessBotId | FREE | — |

All 20 are FREE. Every one of the 20 backing tables already exists in migrations (so these are table-only gaps, not table gaps).

## 2. Step 2 raw output — case-insensitive class-declaration grep over `src/`

**no matches** (grep exit 1, zero lines printed):

```
LC_ALL=C grep -rniE 'class[ ]+(TfMessageReplyMarkupRows|TfMessageGuestchatViaFrom|TfMessageServiceSavedPeerId|TfMessageRestrictionReason|TfMessageReplyMarkupRowsButtons|TfMessageRichMessage|TfMessageEditDate|TfMessageEffect|TfMessageFromBoostsApplied|TfMessageFromRank|TfMessageGroupedId|TfMessagePaidMessageStars|TfMessagePostAuthor|TfMessageQuickReplyShortcutId|TfMessageReportDeliveryUntilDate|TfMessageScheduleRepeatPeriod|TfMessageSummaryFromLanguage|TfMessageTtlPeriod|TfMessageViaBotId|TfMessageViaBusinessBotId)\b' src/
---exit:1
```

## 3. `src/Teleframe/Mirror/Models/TfMessage*.php` — existing family with `$table`

```
src/Teleframe/Mirror/Models/TfMessageAction.php :: 19:    protected $table = 'tf_messages_service_action';
src/Teleframe/Mirror/Models/TfMessageEntity.php :: 19:    protected $table = 'tf_messages_entities';
src/Teleframe/Mirror/Models/TfMessageFactCheck.php :: 15:    protected $table = 'tf_messages_factcheck';
src/Teleframe/Mirror/Models/TfMessageForwards.php :: 15:    protected $table = 'tf_messages_forwards';
src/Teleframe/Mirror/Models/TfMessageFromId.php :: 30:    protected $table = 'tf_messages_from_id';
src/Teleframe/Mirror/Models/TfMessageFwdFrom.php :: 15:    protected $table = 'tf_messages_fwd_from';
src/Teleframe/Mirror/Models/TfMessageMedia.php :: 19:    protected $table = 'tf_messages_media';
src/Teleframe/Mirror/Models/TfMessage.php :: 31:    protected $table = 'tf_messages';
src/Teleframe/Mirror/Models/TfMessageReactions.php :: 15:    protected $table = 'tf_messages_reactions';
src/Teleframe/Mirror/Models/TfMessageReplies.php :: 15:    protected $table = 'tf_messages_replies';
src/Teleframe/Mirror/Models/TfMessageReplyMarkup.php :: 15:    protected $table = 'tf_messages_reply_markup';
src/Teleframe/Mirror/Models/TfMessageReplyTo.php :: 15:    protected $table = 'tf_messages_reply_to';
src/Teleframe/Mirror/Models/TfMessageSavedPeerId.php :: 15:    protected $table = 'tf_messages_saved_peer_id';
src/Teleframe/Mirror/Models/TfMessageServiceFromId.php :: 15:    protected $table = 'tf_messages_service_from_id';
src/Teleframe/Mirror/Models/TfMessageService.php :: 28:    protected $table = 'tf_messages_service';
src/Teleframe/Mirror/Models/TfMessageServiceReactions.php :: 15:    protected $table = 'tf_messages_service_reactions';
src/Teleframe/Mirror/Models/TfMessageServiceReplyTo.php :: 15:    protected $table = 'tf_messages_service_reply_to';
src/Teleframe/Mirror/Models/TfMessageServiceTtlPeriod.php :: 15:    protected $table = 'tf_messages_service_ttl_period';
src/Teleframe/Mirror/Models/TfMessageSuggestedPost.php :: 15:    protected $table = 'tf_messages_suggested_post';
src/Teleframe/Mirror/Models/TfMessageViews.php :: 15:    protected $table = 'tf_messages_views';
```

19 existing `TfMessage*` classes. Namespace is uniform: `MeRezaRezaei\Teleframe\Mirror\Models`.

## 4. Raw git output

```
=== git status --short ===
=== git log --oneline -5 ===
a8921418 stage 2 opens: the allowlist's dead entry is now pinned, and my 19 was actually 47
89398697 stage 1 complete: the map, the capability matrix, the model gap, and a drift record
ea613a63 the data-shape map, with its own first-draft error preserved on the record
a0709eaa the full-shape method, stored verbatim: map, then models, then ingest
100f6e24 history is not in mysql: the backfill path writes nothing, and says it did
=== end ===
```

Working tree is **completely clean** — `git status --short` produced zero lines. No lane has uncommitted work anywhere, including `src/Teleframe/Mirror/Models/`, and `TfMessage.php` is not dirty.

## 5. Collisions and near-collisions

**No collision.** Zero of the 20 class names is declared anywhere in `src/`.

Near-collisions (naming risk, not redeclare risk) — same *suffix* claimed by a differently-named class:

- `TfMessageTtlPeriod` (candidate, FREE) vs `TfMessageServiceTtlPeriod` — `src/Teleframe/Mirror/Models/TfMessageServiceTtlPeriod.php:15` binds `tf_messages_service_ttl_period`. Distinct table (`tf_messages_ttl_period` at `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:276`). No redeclare, but the two names differ only by the `Service` infix — the highest confusion risk in this batch.
- `TfMessageServiceSavedPeerId` (candidate, FREE) vs `TfMessageSavedPeerId` — `src/Teleframe/Mirror/Models/TfMessageSavedPeerId.php:15` binds `tf_messages_saved_peer_id`. Same shape, sibling table `tf_messages_service_saved_peer_id` (migration line 448). The `TfMessageService*` prefix family is the established convention (`TfMessageServiceFromId`, `TfMessageServiceReactions`, `TfMessageServiceReplyTo`, `TfMessageServiceTtlPeriod`), so the candidate name follows it correctly.
- `TfMessageRestrictionReason` (candidate, FREE) vs `TfChannelsRestrictionReason` (`src/Teleframe/Mirror/Models/TfChannelsRestrictionReason.php:27` → `tf_channels_restriction_reason`) and `TfUsersRestrictionReason` (`src/Teleframe/Mirror/Models/TfUsersRestrictionReason.php:27` → `tf_users_restriction_reason`). Both pre-existing, both different entities/tables; the `TfMessage` prefix keeps them distinct. Note the plural-vs-singular inconsistency: siblings use `TfChannels*`/`TfUsers*` (plural), while the whole `TfMessage*` family is singular (`TfMessageFromId`, not `TfMessagesFromId`).
- `TfMessageRichMessage` (candidate, FREE) — `src/Laravel/Migrations/2026_09_29_000200_create_tf_messages_rich_message_table.php:74` creates the table in a *separate, later* migration, unlike the other 19 which all live in `2026_09_14_200010`. `src/Core/MTProto/TL/TLRegistry.php:204` and `:376` carry comments stating `rich_message` is a layer-229 id. This is a data-provenance difference, not a name collision.

Cross-check supporting that all 20 tables already exist and are wired into the purge list: `src/Teleframe/Ingest/SafeDelete.php:63-100` (`MESSAGE_CHILD_TABLES`) already lists `tf_messages_edit_date`, `tf_messages_effect`, `tf_messages_from_boosts_applied`, `tf_messages_from_rank`, `tf_messages_guestchat_via_from`, `tf_messages_paid_message_stars`, `tf_messages_post_author`, `tf_messages_quick_reply_shortcut_id`, `tf_messages_reply_markup_rows`, `tf_messages_reply_markup_rows_buttons`, `tf_messages_report_delivery_until_date`, `tf_messages_restriction_reason`, `tf_messages_rich_message`, `tf_messages_schedule_repeat_period`, `tf_messages_service_saved_peer_id`, `tf_messages_summary_from_language`, `tf_messages_ttl_period`, `tf_messages_via_bot_id` — matching this candidate batch table-for-table. Note `tf_messages_via_business_bot_id` is **not** in that list at lines 63-100; it appears in migrations (line 186) but was not in the visible excerpt.

Nothing was fixed. Report only.
