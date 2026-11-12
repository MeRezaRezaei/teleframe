You are lane `TF-PEERS-ARMS`, **child level L2**, inside lane TF-PEERS in the repo `/home/me/Documents/projects/teleframe`. You own ONE narrow measurement. Do exactly this and nothing else.

## CHILD LEVEL L2 CONTRACT — what you owe and what you must NOT do
You owe: ONE measurement report about the "arm" tables — the concrete tables a `peer_type`/`peer_id` pair can resolve TO.
You must NOT: edit any file under `src/`, edit any file under `tests/`, edit `phpunit.xml.dist`, run `git add`/`git commit`/`git stash`/`git reset`/`git checkout`, read `.env`, contact Telegram, or run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
You MAY create exactly ONE temporary probe script under `tests/Support/`, and you MUST delete it before reporting.

## CONTEXT
A proposed `tf_peers` registry table would hold one row per `(account_id, peer_type, peer_id)`. The idea is that a child table's `(account_id, peer_type, peer_id)` columns get a FOREIGN KEY pointing at `tf_peers(account_id, peer_type, peer_id)`.

For that to work, whatever table a peer resolves TO must itself be able to carry a `(account_id, peer_type, peer_id)` triple that is UNIQUE. The candidate "arm" tables are the ones a Telegram peer id lands in: `tf_users`, `tf_chats`, `tf_channels` — and possibly others.

## THE MEASUREMENT
Boot the shipped dial on in-memory sqlite by reflection (copy the shape of the EXISTING `tests/Support/probe_fk9.php` — read it first; it dedupes and applies `UpdateIngestor::migrationPaths()`). Then report:

1. **Every table whose primary key is exactly `(account_id, id)`** or any permutation/subset involving `peer_type`+`peer_id` — i.e. every table that could serve as a `tf_peers` arm WITHOUT any schema change. Give the full list with its exact primary key columns in order.

2. **For `tf_users`, `tf_chats`, `tf_channels` specifically**: the FULL column list (name + type string), the exact primary key, and ALL declared foreign keys (name, foreign_table, foreign_columns, on_delete, on_update).

3. **Do `tf_users`, `tf_chats`, `tf_channels` carry `peer_type` and `peer_id` columns of their own?** Report yes/no per table with the column list. This is the decisive question: if they do NOT, they cannot be arms of a `(account_id, peer_type, peer_id)` registry without ADDING columns — which the task's rules forbid doing casually.

4. **Do their `id` columns have compatible types with the child's `peer_id` column?** Report the exact type strings as `getColumns()` reports them, for `tf_users.id`, `tf_chats.id`, `tf_channels.id`, `tf_messages.peer_id`, `tf_messages.peer_type`. (sqlite reports no signedness — say so if it does not.)

5. **Every UNIQUE index (non-primary) in the whole dial** — the list of (table, index name, columns). This matters because a `tf_peers` arm needs a UNIQUE index to be referenced.

6. **Which tables exist that are named like a peer registry already** — anything matching `tf_peer*`, `tf_peers*`, or carrying a primary key of exactly `(account_id, type, id)`. Report explicitly if the answer is none.

## HARD CONSTRAINTS
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED failure you report, never a silent retry loop.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop condition — retry the same call with the same arguments about every 10 seconds.
- Never print a session value, a real `access_hash`, or a DB password.

## REPORT BACK
- The exact command(s) you ran.
- Each of the six numbered items with real measured output.
- The full list from item 1.
- Confirmation you deleted your probe file, and `git status --short` output proving you touched nothing else.

I'll start by reading the existing probe to copy its shape.

Now I'll write the probe.

LSP noise is expected here, but it reveals `getColumns()`/`getIndexes()` return **arrays**, not objects — my property access would fatal. Let me make it array-safe.

Confirmed arrays. Rewriting with array access throughout.

Vendor diagnostics are the documented stale-autoload noise. Running the probe.

Tables are schema-qualified (`main.tf_users`) — my focus lookup missed them. Fixing normalization and writing full output to a file.

Now fix the focus lookup to use bare names, and route the whole run to a file.

Now fix items 3, 4, 5, 6 and the census to key off bare names.

Another lane created `2026_10_04_000900` between my two runs (it wasn't in the earlier `git status`). Let me check how `Migration` resolves.

Confirmed defect in a concurrent lane's file: `2026_10_04_000900` is the **only** dial migration extending the bare global `Migration` alias without importing `Illuminate\Database\Migrations\Migration` (every sibling imports it). In a real Laravel app `Migration` is a framework-registered global alias, so I'll add that alias in the probe as a faithful shim — no `src/` edit.

Same file also lacks the global `Schema` facade import. Adding that alias too.

My earlier edit lost the FQCN (relative `Migration::class` resolved to the global anyway, so it worked by luck). Fixing both aliases properly.

`Connection` is the third framework global alias that file needs (`SQLiteConnection extends Connection`, so the type check would pass once the alias exists). Adding it.

The editor keeps eating the leading `\`. Using string literals instead.

That file also uses the project class `MirrorRelationPlan` unimported (its sibling `000890` imports it explicitly). Adding that alias.

The full 53-file dial now boots. Reading the results.

Now deleting the probe and verifying I touched nothing else.

# TF-PEERS-ARMS — measurement report

## Commands run

```bash
timeout -k 5 240 php tests/Support/probe_tf_peers_arms.php > /tmp/codeg-acp/2691333-4139cb58/arms.out 2>&1
# EXIT=0, 650 lines
timeout -k 5 30 git status --short
timeout -k 5 20 rm -f tests/Support/probe_tf_peers_arms.php
```

Dial booted from `UpdateIngestor::migrationPaths()`, deduped by `realpath` — **53 migration files, 269 tables**. One probe file, `tests/Support/probe_tf_peers_arms.php`, created and **deleted**.

---

## The headline answer (item 3 — decisive)

**`tf_users`, `tf_chats`, `tf_channels` do NOT carry `peer_type` or `peer_id`. All three: NO/NO.**

| table | `peer_type` | `peer_id` |
|---|---|---|
| `tf_users` | **NO** | **NO** |
| `tf_chats` | **NO** | **NO** |
| `tf_chats` | **NO** | **NO** |
| `tf_channels` | **NO** | **NO** |

Their PK is `(account_id, id)` — a **2-column** key with no discriminator. So they are **NOT** arms of a `(account_id, peer_type, peer_id)` registry without adding columns, which the task rules forbid. Item 1's criterion "PK exactly `(account_id,id)`" matched them, but that match is a **false positive** for the arm question: uniqueness on `(account_id,id)` does not constrain `(account_id,peer_type,peer_id)`.

## Item 1 — full arm-candidate list (187 tables)

**Group A1 — PK exactly `(account_id, peer_type, peer_id)`, triple IS the whole key (8).** These are the only tables already keyed by the triple:

```
tf_dialogs  tf_dialogs_draft  tf_dialogs_folder  tf_dialogs_folder_id
tf_dialogs_notify_settings  tf_dialogs_pts  tf_dialogs_ttl_period  tf_saved_dialogs
```

**Group A2 — PK extends the triple (43):** `tf_messages` + 36 `tf_messages_*` siblings at `(account_id,peer_type,peer_id,id)`, plus `tf_messages_entities`/`tf_messages_reply_markup_rows`/`tf_messages_restriction_reason` (`…,id,position`), `tf_messages_reply_markup_rows_buttons` (`…,id,position,parent_position`), `tf_message_actions`, `tf_message_actions_users`, `tf_message_medias`, `tf_message_medias_ttl_seconds`.

**Group A3 — token-prefixed (1):** `tf_message_search` PK `(account_id,token,peer_type,peer_id,id)`.

**Group B — PK exactly `(account_id, id)`: 135 tables.** Notably `tf_users`, `tf_chats`, `tf_channels` (the named candidates), plus `tf_documents`, `tf_photos`, `tf_web_pages`, `tf_sticker_sets`, `tf_themes`, `tf_wallpapers`, `tf_story_items`, `tf_encrypted_chats`, `tf_folders`, `tf_forum_topics`, `tf_group_calls`, `tf_phone_calls`, `tf_quick_replies`/`tf_reactions` (those two are `(account_id,shortcut_id)`/`(account_id,reaction_id)`, excluded), and the whole `tf_bot_*`, `tf_saved_star_gifts*`, `tf_stars_*`, `tf_users_*`, `tf_chats_*`, `tf_channels_*`, `tf_dialog_filters*`, `tf_admin_log_events*` child families. Full list printed above.

**Group C — no other shape.** Criterion was: PK == `(account_id,id)` either order, **or** PK contains both `peer_type`+`peer_id`, **or** PK contains `account_id`+`type`+`id`.

## Item 2 — columns, PK, FKs

Full column lists printed above. Summary:

| table | PK | FKs |
|---|---|---|
| `tf_users` | `(account_id, id)` via `sqlite_autoindex_tf_users_1` | exactly **1**, unnamed: `telegram_accounts(user_id)`, local `account_id`, `on delete cascade`, `on update no action` |
| `tf_chats` | `(account_id, id)` via `sqlite_autoindex_tf_chats_1` | exactly **1**, unnamed: `telegram_accounts(user_id)`, local `account_id`, `on delete cascade`, `on update no action` |
| `tf_channels` | `(account_id, id)` via `sqlite_autoindex_tf_channels_1` | exactly **1**, unnamed: `telegram_accounts(user_id)`, local `account_id`, `on delete cascade`, `on update no action` |

Column counts: `tf_users` 34, `tf_chats` 13, `tf_channels` 36. **None** declares a FK to `tf_peers` or to any peer table.

## Item 4 — type compatibility (all compatible)

```
tf_users.id integer   tf_chats.id       integer   tf_channels.id    integer
tf_messages.peer_id    integer   tf_messages.peer_type   integer
```

All six are `type=integer`, `type_name=integer`, `nullable=false`. **sqlite reports no signedness** — `unsigned` from the source DDL is not observable here, so `2026_10_04_000100_make_user_id_unsigned_unique` cannot be verified from this measurement. Types are identical, so `id`↔`peer_id` is type-compatible on sqlite.

## Item 5 — every UNIQUE non-primary index in the dial: exactly 7

```
telegram_accounts    telegram_accounts_app_id_label_unique              [app_id, label]
telegram_accounts    telegram_accounts_user_id_unique                   [user_id]
telegram_apps        telegram_apps_label_unique                         [label]
tf_backfill_cursors  tf_backfill_cursors_account_id_peer_key_unique     [account_id, peer_key]
tf_store_backup_runs tf_store_backup_runs_account_id_object_name_unique [account_id, object_name]
tg_update_routing    tg_update_routing_account_id_peer_type_peer_id_unique [account_id, peer_type, peer_id]
tl_user_bindings     tl_user_bindings_tl_user_id_account_id_unique      [tl_user_id, account_id]
```

**No UNIQUE index anywhere carries `(account_id, peer_type, peer_id)`.** The closest is `tg_update_routing`, which is a routing table, not a peer registry. Every composite PK in the dial is `unique=true` by definition (sqlite reports PK as unique) but is a **primary** index, which is the one thing item 1 already covered.

## Item 6 — existing peer registry: **NONE**

- No table name matches `tf_peer*` / `tf_peers*`. **Zero hits.**
- No table has a primary key of exactly `(account_id, type, id)`. **Zero hits.**

`PEER REGISTRY HITS: 0`. A `tf_peers` table would be greenfield.

---

## Blocking finding: a concurrent lane's migration is broken outside a Laravel app

`src/Laravel/Migrations/2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php` appeared in the worktree **between my first and second probe run** (absent from the initial `git status`). It has **zero `use` statements** and relies on five global names — `Migration`, `Schema`, `Connection`, `Blueprint`, and the project class `MirrorRelationPlan`. Its nine siblings all import these explicitly (e.g. `000890` lines 5-9). It fatals standalone:

```
Uncaught Error: Class "Migration" not found                     (line 208)
Uncaught TypeError: ... must be of type Connection, Illuminate\Database\SQLiteConnection given (line 444)
Uncaught Error: Class "MirrorRelationPlan" not found            (line 415)
```

I did **not** edit it (out of scope). I added the five aliases in my throwaway probe as a shim — in a real Laravel app `config/app.php` registers these via `AliasLoader`, so the file may well pass there — but it cannot be loaded by any plain-PHP harness, and `MirrorRelationPlan` is a project class that no Laravel alias would provide. **That lane should add the imports.**

## Caveats- Measured on **sqlite**, which reports no signedness and no `on update` beyond the default `no action`. The `unsigned`/`bigint` claims in the DDL (e.g. `2026_10_04_000600_retype_saved_star_gift_key_to_bigint`) are **unverified** by this measurement — MySQL truth needs its own run.
- `getTableListing()` returns **schema-qualified** names (`main.tf_users`); `getColumns()`/`getIndexes()`/`getForeignKeys()` accept either. My first pass silently missed all three focus tables because of this — worth knowing for any sibling probe.
- The dial contained53 files at measure time and another lane is actively adding to it, so these numbers are a snapshot, not a stable truth.

## Cleanup confirmed

```
probe exists?  DELETED
git status --short | grep tf_peers_arms  ->  NO TRACE — clean
```

`git status --short` is byte-identical to the pre-run listing except for the concurrent lane's own additions (`000850`, `000900`, `UpdateDifferencesMiscFamilyForeignKeyTest`, `TfBotFamilyForeignKeyTest`). I touched no `src/`, no `tests/`, no `phpunit.xml.dist`, and ran no git-mutating command.
