# Column-level relation probe — goal 46.85, step 1, measured 2026-10-18

**What this is.** A throwaway enumerator, run against the EXECUTED shipped DDL on
SQLite through `RelationConstraintTestCase::enforcingConnection()`, asking a
question the shipped gate cannot ask: not *which parent does this table derive its
name from*, but *which column of this child is NAMED after a parent row*.

The shipped enumerator (`src/Schema/Mirror/MirrorRelationPlan::reflect()`,
`src/Schema/Mirror/MirrorRelationPlan.php:470-480`) assigns **one parent per table**,
the first name-prefix match whose primary key is a subset of the child's. After
Phase 0 that first match is the tenant FK on every table, so the whole schema is
seen through one keyhole. That is why
`tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` is green over
relations nobody declared.

**The rule used.** For each `tf_*` table, the role a child would use to name it:
`tf_users` → `user_id`, `tf_todo_items` → `todo_item_id`, `tf_chats` → `chat_id`.
A candidate is any child column named exactly that role's `_id`, skipping
`account_id` (the tenant FK, already constrained everywhere) and `id`. A candidate
is CONSTRAINED when a real FOREIGN KEY on the child references the parent over
exactly `(account_id, <column>)` or exactly `(<column>)`, reflected through the
driver so the answer is the same on SQLite and MySQL.

**The probe is deleted, deliberately.** It asserts nothing; a passing test that
proves nothing is the exact failure shape this goal is about. What it measured is
kept here so the numbers are re-checkable without re-adding the probe.

--- UNCONSTRAINED ---
  tf_admin_log_events.user_id -> tf_users
  tf_admin_log_events_action.user_id -> tf_users
  tf_bot_infos_user_id.user_id -> tf_users
  tf_business_chat_links_entities.user_id -> tf_users
  tf_business_chat_links_entities.document_id -> tf_documents
  tf_channel_participants.user_id -> tf_users
  tf_channel_participants_peer.channel_id -> tf_channels
  tf_channel_participants_peer.user_id -> tf_users
  tf_channel_participants_rank.channel_id -> tf_channels
  tf_channel_participants_rank.user_id -> tf_users
  tf_channel_participants_subscription_until_date.channel_id -> tf_channels
  tf_channel_participants_subscription_until_date.user_id -> tf_users
  tf_channel_updates.channel_id -> tf_channels
  tf_channel_updates_dialog.channel_id -> tf_channels
  tf_channel_updates_pts.channel_id -> tf_channels
  tf_channel_updates_timeout.channel_id -> tf_channels
  tf_channels_emoji_status.document_id -> tf_documents
  tf_channels_photo.photo_id -> tf_photos
  tf_chats_migrated_to.channel_id -> tf_channels
  tf_chats_photo.photo_id -> tf_photos
  tf_dialog_filters_exclude_peers.chat_id -> tf_chats
  tf_dialog_filters_exclude_peers.user_id -> tf_users
  tf_dialog_filters_exclude_peers.channel_id -> tf_channels
  tf_dialog_filters_include_peers.chat_id -> tf_chats
  tf_dialog_filters_include_peers.user_id -> tf_users
  tf_dialog_filters_include_peers.channel_id -> tf_channels
  tf_dialog_filters_pinned_peers.chat_id -> tf_chats
  tf_dialog_filters_pinned_peers.user_id -> tf_users
  tf_dialog_filters_pinned_peers.channel_id -> tf_channels
  tf_dialog_filters_title_entities.user_id -> tf_users
  tf_dialog_filters_title_entities.document_id -> tf_documents
  tf_dialogs_folder_id.folder_id -> tf_folders
  tf_folders_photo.photo_id -> tf_photos
  tf_message_actions_users.message_action_id -> tf_message_actions
  tf_message_medias_ttl_seconds.message_media_id -> tf_message_medias
  tf_messages_entities.user_id -> tf_users
  tf_messages_entities.document_id -> tf_documents
  tf_messages_media.user_id -> tf_users
  tf_messages_media.channel_id -> tf_channels
  tf_messages_replies.channel_id -> tf_channels
  tf_messages_reply_markup_rows_buttons.user_id -> tf_users
  tf_messages_reply_to.todo_item_id -> tf_todo_items
  tf_messages_service_action.user_id -> tf_users
  tf_messages_service_action.channel_id -> tf_channels
  tf_messages_service_action.chat_id -> tf_chats
  tf_messages_service_reply_to.todo_item_id -> tf_todo_items
  tf_stars_transactions_extended_media.user_id -> tf_users
  tf_stars_transactions_extended_media.channel_id -> tf_channels
  tf_store_buckets.channel_id -> tf_channels
  tf_themes_document.document_id -> tf_documents
  tf_updates.channel_id -> tf_channels
  tf_updates.chat_id -> tf_chats
  tf_updates.user_id -> tf_users
  tf_updates_folder_id.folder_id -> tf_folders
  tf_updates_message.message_id -> tf_messages
  tf_updates_messages.message_id -> tf_messages
  tf_users_emoji_status.document_id -> tf_documents
  tf_users_photo.photo_id -> tf_photos

---

## WHAT THE NUMBER MEANS, AND WHY IT IS BIGGER THAN THE INVENTORY'S 42

`docs/schema/null-fk-inventory.md:98` records **DEFECT 42** = 34 class-B sentinels
+ 8 unrecorded soft links. This probe finds **58** unconstrained candidates, and that
is not a contradiction — the two enumerate different populations:

- The inventory enumerates **sentinel sites**: a column carrying `(0,0)` or
  `DEFAULT 0` where a relation was *supposed* to be. Its scope is "we tried to write
  a relation and it is null".
- This probe enumerates **name-shaped relations**: a column named after a parent row
  with **no constraint of any kind**, sentinel or not.

The probe's extra ~16 are therefore either (a) real relations the sentinel scan
cannot see because nothing ever wrote a 0 into them, or (b) columns that are named
like a parent reference and are not one. `docs/schema/null-fk-inventory.md` §4 already
classified some of that second kind — `tf_updates_messages.message_id` is
LEGITIMATE and load-bearing, `tf_updates_message.message_id` is a DEFECT whose stated
excuse is stale.

**So the next step is a TRIAGE, not a migration.** Every one of the 58 needs one of:
`DEFECT` (declare the constraint), `LEGITIMATE` (name why a column that looks like a
reference is not one), or `BACKLOG` (mechanically refused by the engine — the six
`tf_dialog_filters` ERROR 3780 rows). The gate then asserts every DEFECT carries a
constraint and every LEGITIMATE is named in the gate itself, so the next reader
cannot mistake silence for agreement.

**4 candidates already carry constraints**, so the probe can see constraints when
they exist — it is not a detector that reports everything unconstrained because it
cannot see anything. That is the control half a measurement needs before its misses
mean anything.
