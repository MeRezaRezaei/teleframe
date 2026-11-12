You are lane `TF-PEERS-MEASURE`, **child level L2**, inside lane TF-PEERS in the repo `/home/me/Documents/projects/teleframe`. You own ONE narrow measurement. Do exactly this and nothing else.

## CHILD LEVEL L2 CONTRACT — what you owe and what you must NOT do
You owe: ONE measured number, with the command that produced it, plus the full list it counts.
You must NOT: edit any file under `src/`, edit any file under `tests/`, edit `phpunit.xml.dist`, run `git add`/`git commit`/`git stash`/`git reset`/`git checkout`, read `.env`, contact Telegram, or run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
You MAY create exactly ONE temporary probe script, and you MUST delete it before reporting.

## THE MEASUREMENT
Count how many tables in the SHIPPED MIGRATION DIAL carry a `{base}_type` + `{base}_id` sibling column pair — i.e. for some non-empty `{base}`, the table has BOTH a column named `{base}_type` AND a column named `{base}_id`.

This must be measured by **REFLECTION over the executed DDL on a real migrated connection**, NOT by grepping migration source. Source grep is not equivalent (shared Blueprint helpers emit columns at runtime) and a previous dispatch produced counts that did not reconcile.

### How to boot a migrated sqlite connection (copy this pattern; it is the repo's established harness)
Read `tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php` — see its `migrations()` method and how it uses `RelationConstraintTestCase::enforcingConnection()`. That harness boots every migration in `UpdateIngestor::migrationPaths()` on sqlite and READS BACK that `PRAGMA foreign_keys` is 1.

For a throwaway probe script, copy the shape of the EXISTING `tests/Support/probe_fk9.php` (read it) — it boots the dial via `ShippedStoreSchema::capsuleFor(...$files)->getConnection()` using the same deduped expansion of `UpdateIngestor::migrationPaths()`. Put your probe at `tests/Support/probe_tfpeers_measure.php`, run it with `timeout -k 5 300 php tests/Support/probe_tfpeers_measure.php`, and DELETE IT when done.

### What to report
1. The **exact command** you ran.
2. The **total table count** carrying at least one `{base}_type` + `{base}_id` pair.
3. The **full list** of those table names, one per line, each annotated with the `{base}` (or bases) found — so `tf_messages` → `peer`.
4. The count **restricted to tables whose `{base}_type`/`{base}_id` pair is in that table's PRIMARY KEY** versus merely present as ordinary columns. Report both numbers separately.
5. The distinct `{base}` values across the whole dial, with how many tables each base appears on.
6. For the `peer` base specifically: the exact column types (as reported by `getColumns()`) of `peer_type` and `peer_id` on a couple of representative tables, so signedness can be compared later.

## HARD CONSTRAINTS
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED failure you report, never a silent retry loop.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop condition — retry the same call with the same arguments about every 10 seconds.
- Never print a session value, a real `access_hash`, or a DB password.

## REPORT BACK
- The exact command(s).
- Each of the six numbered measurements above, with numbers.
- The full annotated table list.
- Confirmation you deleted your probe file, and `git status --short` output proving you touched nothing else.

I'll start by reading the harness files I need to copy.

## TF-PEERS-MEASURE — done

**Command run (the only one that produced the measurement):**
```
timeout -k 5 300 php tests/Support/probe_tfpeers_measure.php
```
Harness: probe copied from `tests/Support/probe_fk9.php`; dial = deduped expansion of `UpdateIngestor::migrationPaths()` → **46 migration files** → **269 tables** on in-memory sqlite, read back via `getColumns()` / `getIndexes()`.

### 2/3. Tables carrying ≥1 `{base}_type` + `{base}_id` pair
**71 tables.** Full annotated list (bases in parens; `PK` = both legs in that table's primary key):

```
telegram_accounts                                  (owner)
telegram_apps                                      (owner)
tf_bot_inline_results_send_message                 (venue)
tf_channel_participants_peer                       (peer)
tf_channel_updates_dialog                          (peer)
tf_chats_migrated_to                               (peer)
tf_dialogs                                         (peer) PK
tf_dialogs_draft                                   (peer) PK
tf_dialogs_folder                                  (peer) PK
tf_dialogs_folder_id                               (peer) PK
tf_dialogs_notify_settings (peer) PK
tf_dialogs_pts                                     (peer) PK
tf_dialogs_ttl_period                              (peer) PK
tf_message_actions                                 (peer) PK
tf_message_actions_users                           (peer) PK
tf_message_medias                                  (peer) PK
tf_message_medias_ttl_seconds                      (peer) PK
tf_message_search                                  (peer) PK
tf_messages                                        (peer) PK
tf_messages_edit_date                              (peer) PK
tf_messages_effect                                 (peer) PK
tf_messages_entities                               (peer) PK
tf_messages_factcheck                              (peer) PK
tf_messages_forwards                               (peer) PK
tf_messages_from_boosts_applied                    (peer) PK
tf_messages_from_id                                (peer, from_id)  PK:peer
tf_messages_from_rank                              (peer) PK
tf_messages_fwd_from                               (peer, from_id, saved_from_peer, saved_from_id)  PK:peer
tf_messages_grouped_id                            (peer) PK
tf_messages_guestchat_via_from                     (peer, guestchat_via_from)  PK:peer
tf_messages_media                                  (message_peer, venue, peer)  PK:message_peer
tf_messages_paid_message_stars                     (peer) PK
tf_messages_post_author                            (peer) PK
tf_messages_quick_reply_shortcut_id                (peer) PK
tf_messages_reactions                              (peer) PK
tf_messages_replies                                (peer, recent_repliers)  PK:peer
tf_messages_reply_markup                           (peer) PK
tf_messages_reply_markup_rows                      (peer) PK
tf_messages_reply_markup_rows_buttons              (peer) PK
tf_messages_reply_to                               (reply_to_peer_id, peer)  PK:peer
tf_messages_report_delivery_until_date             (peer) PK
tf_messages_restriction_reason                     (peer) PK
tf_messages_rich_message                           (peer) PK
tf_messages_saved_peer_id                          (peer, saved_peer_id)  PK:peer
tf_messages_schedule_repeat_period                 (peer) PK
tf_messages_service                                (peer) PK
tf_messages_service_action                         (peer, from_id, to_id, boost_peer)  PK:peer
tf_messages_service_from_id                        (peer, from_id)  PK:peer
tf_messages_service_reactions                      (peer) PK
tf_messages_service_reply_to                       (reply_to_peer_id, peer)  PK:peer
tf_messages_service_saved_peer_id                  (peer, saved_peer_id)  PK:peer
tf_messages_service_ttl_period                     (peer) PK
tf_messages_suggested_post                         (peer) PK
tf_messages_summary_from_language                  (peer) PK
tf_messages_ttl_period                             (peer) PK
tf_messages_via_bot_id                             (peer) PK
tf_messages_via_business_bot_id                    (peer) PK
tf_messages_views                                  (peer) PK
tf_saved_dialogs                                   (peer) PK
tf_saved_star_gifts_from_id                        (from_id)
tf_saved_star_gifts_gift                           (released_by, owner_id, theme_peer, host_id)
tf_stars_subscriptions                             (peer)
tf_stars_transactions_extended_media               (venue, peer)
tf_stars_transactions_peer                         (peer)
tf_stars_transactions_stargift                     (released_by, owner_id, theme_peer, host_id)
tf_stars_transactions_starref_peer                 (starref_peer)
tf_updates_from                                    (peer)
tf_updates_message                                 (peer)
tf_updates_peer                                    (peer)
tg_update_routing                                  (peer)
tl_user_bindings                                   (user)
```

### 4. PK membership- Pair **both legs in the PRIMARY KEY**: **53 tables** (53 pairs — no table has two PK pairs).
- Pair merely present as ordinary columns: **18 tables**.
- Partly in PK (one leg only): **0**.
- 53 + 18 = 71 ✓
- 11 tables carry `peer` but **not** in PK: `tf_channel_participants_peer`, `tf_channel_updates_dialog`, `tf_chats_migrated_to`, `tf_stars_subscriptions`, `tf_stars_transactions_extended_media`, `tf_stars_transactions_peer`, `tf_updates_from`, `tf_updates_message`, `tf_updates_peer`, `tg_update_routing`, `tf_messages_media` (its `peer_*` legs are NOT in the PK — only `message_peer_*` is).

### 5. Distinct bases (19) with table counts
```
peer=63   from_id=5   venue=3   host_id=2   owner=2   owner_id=2
released_by=2   saved_peer_id=2   theme_peer=2   reply_to_peer_id=2
boost_peer=1   guestchat_via_from=1   message_peer=1   recent_repliers=1
saved_from_id=1   saved_from_peer=1   starref_peer=1   to_id=1   user=1
```

### 6. `peer_type` / `peer_id` types
sqlite reports **no signedness** — the column-type string is bare, e.g.:
- `tf_messages`: `peer_type=[integer]`, `peer_id=[integer]`, pk=`account_id,peer_type,peer_id,id`
- `tf_dialogs`: `peer_type=[integer]`, `peer_id=[integer]`, pk=`account_id,peer_type,peer_id`
- `tg_update_routing`: `peer_type=[integer]`, `peer_id=[integer]`, pk=`id` (NOT in PK)
- `tf_messages_media`: `peer_type=[integer]`, `peer_id=[integer]`, pk uses `message_peer_*` instead

All 63 `peer`-base tables report `[integer]`/`[integer]` — no `unsigned` token anywhere, so **signedness comparison is impossible on sqlite**; only the MySQL lane can settle it.

### Cleanup
`tests/Support/probe_tfpeers_measure.php` created, run once, **deleted** (`ls` confirms it is gone). `git status --short` above shows no residue from this lane — every entry is a sibling lane's work (migrations, FK tests, plans, `bin/_probe_*`, `tests/Support/probe_fk9.php`), none authored or modified by TF-PEERS-MEASURE. No `src/`, `tests/`, `phpunit.xml.dist`, or git-index operation was touched; no session value or credential was read or printed.
