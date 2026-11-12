You are an L2 research agent. Work ONLY in /home/me/Documents/projects/teleframe. DO NOT modify ANY file. DO NOT commit, git add, push, checkout, stash, reset. Bound every command with `timeout -k 5 <secs>`.

GOAL: give a parent agent an exact, copy-pasteable map of the real column sets needed to INSERT rows into real MySQL tables so that Eloquent relations can be traversed — no guessing, everything read off the committed schema artefacts.

STEPS:
1. Find the committed schema description of the mirror tables. Candidates: `src/Schema/schema/mirror-shape.json`, `src/Schema/schema/mirror-catalog.json`, `docs/schema/*`, and `src/Schema/Generated/Models/*`. Establish which file is authoritative for COLUMN NAMES + TYPES + NULLABILITY of each `tf_*` table, and report the file path and its top-level JSON shape (paste ~20 lines of real output).

2. For EACH of these table families, report the FULL column list (name, type, null?, default, and whether it is part of the PRIMARY KEY / a UNIQUE index):
   a. `tf_bot_infos` and its children: `tf_bot_infos_commands`, `tf_bot_infos_user_id`, `tf_bot_infos_menu_button`, `tf_bot_infos_privacy_policy_url`, `tf_bot_infos_app_settings`, `tf_bot_infos_verifier_settings`, `tf_bot_infos_description_photo`, `tf_bot_infos_description_document`.
   b. `telegram_accounts` (the tenant table) — its primary key, unique columns.
   c. `tf_channels` and `tf_channel_participants` and any obvious 1:N child (e.g. `tf_channel_participants_peer`, `tf_channel_participants_rank`).
   d. One more simple, genuinely hasMany-shaped family of your choosing that has a `account_id` tenant leg — state which and why it is a good hasMany subject.

3. Also report, for each of those tables, the FOREIGN KEY columns and the constraint name, read from `src/Laravel/Migrations/*.php` (grep for the table name) — with file:line for the migration that creates it.

4. Report whether `telegram_accounts` insert requires columns beyond the obvious (`user_id`, `account_id`?). Quote the migration DDL verbatim for `telegram_accounts`.

CONSTRAINTS: read-only. Never read `.env`. Never run migrate/migrate:fresh/teleframe:regenerate/backfill/daemon. Never contact Telegram. Do not weaken anything.

RETURN:
- The authoritative artefact path + its JSON shape.
- For each table: a compact but COMPLETE column table (every column, no truncation), plus PK/unique info.
- The FK legs + constraint name + migration file:line per table.
- The verbatim DDL for `telegram_accounts`.
- Any table where a NOT NULL column has NO default and no sensible value, flagged explicitly — a parent agent will need to know the minimum viable insert payload.
- Anything you could not determine honestly, with the reason.

I'll start by exploring the schema artefacts and migrations, read-only.

Read-only investigation complete. Everything below is read off committed artefacts.

---

# 1. Authoritative artefact

**`src/Schema/schema/mirror-shape.json`** — authoritative for **column names, types, nullability, PRIMARY KEY, and foreign keys** of all 257 `tf_*` tables. It does **NOT** contain defaults, and it does **NOT** contain `telegram_accounts` / `telegram_apps` / `tl_user_bindings` (those are cross-layer; `_provenance.cross_layer_foreign_keys = {"telegram_accounts": 256}`).

Its own `_generated` string: *"MirrorShape — MEASURED from the shipped DDL, not transcribed. Regenerate with: `php bin/generate-mirror-shape.php` (boots both engines)."* `_provenance` says sources were `src/Laravel/Migrations/*.php` executed in filename order, then reflected; types read from `mysql information_schema.COLUMNS.COLUMN_TYPE` on MySQL 8.4.11. Committed at `ed3ecc6f`, the same commit that last touched migrations — so it is current.

Top-level shape (real output):

```json
{
  "_generated": "MirrorShape — MEASURED from the shipped DDL, not transcribed. Regenerate with: php bin/generate-mirror-shape.php (boots both engines).",
  "_provenance": {
    "source": "src/Laravel/Migrations/*.php executed in filename order, then reflected",
    "column_types_from": "mysql information_schema.COLUMNS.COLUMN_TYPE",
    "mysql_server": "8.4.11-0ubuntu0.26.04.1",
    "sqlite_tables": 257, "sqlite_columns": 2021, "sqlite_foreign_keys": 459,
    "mysql_tables": 257, "mysql_columns": 2021, "mysql_foreign_keys": 459,
    "engines_agree_on_foreign_key_graph": true,
    "in_layer_foreign_keys": 203,
    "cross_layer_foreign_keys": { "telegram_accounts": 256 }
  },
  "tables": { "tf_accounts": { "columns": { "id": { "type": "bigint unsigned", "nullable": false, "primary": true, "ordinal": 1 }, ...
```

Record shapes, measured across all 257 tables:
- table keys: `columns`, `foreign_keys`, `primary_key`
- column keys: `type`, `nullable`, `primary`, `ordinal` — **no `default` key exists anywhere** (the two `"default"` hits in the file are a *column named* `default` on `tf_chats_default_banned_rights`/`tf_chats_default_banned_rights`-style entries).

**Authoritative for DEFAULTS: the migrations themselves** (`src/Laravel/Migrations/*.php`), quoted below per table.

Supporting artefacts:
- `src/Schema/schema/mirror-catalog.json` — TL-level intent (ctors, key, base/children), **not** authoritative for column sets. `telegram_accounts` is absent from it.
- `src/Schema/Generated/Models/*.php` — reflected Eloquent; `$table`, `$casts`, `$primaryKey`, `$incrementing=false`, `$timestamps=false`, `$guarded=[]`, and one `hasMany`/`belongsTo` per declared FK.
- `docs/schema/mirror-relation-graph.md` — narrative relation graph.

---

# 2a. `tf_bot_infos` family

Created by `2026_09_14_200041_create_tf_bots_tables.php`. `tf_bot_infos` was later amended by `2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php` (added `description`, dropped `tf_bot_infos_description`).

### `tf_bot_infos` — PK `(account_id, id)` — no timestamps, no autoincrement
| col | type | null | PK | default |
|---|---|---|---|---|
| account_id | bigint unsigned | NOT NULL | ✔ | none |
| id | bigint | NOT NULL | ✔ | none |
| has_preview_medias | tinyint(1) | NOT NULL | | `false` |
| description | text | NOT NULL | | `''` (folded, `DB::raw("('')")`) |

FK: `tf_bot_infos_acc_tenant_fk` — `(account_id)` → `telegram_accounts(user_id)` **CASCADE**.

### `tf_bot_infos_commands` — PK `(account_id, id, position)` — **the only genuinely 1:N child** (key is a strict superset of the parent's)
| col | type | null | PK | default |
|---|---|---|---|---|
| account_id | bigint unsigned | NOT NULL | ✔ | none |
| id | bigint | NOT NULL | ✔ | none |
| position | smallint | NOT NULL | ✔ | none |
| command | text | NOT NULL | | **none** |
| description | text | NOT NULL | | **none** |

Non-unique secondary index `(account_id, id)` (migration line 230). FKs: `tf_bot_infos_commands_acc_tenant_fk` `(account_id)`→`telegram_accounts(user_id)` CASCADE; `tf_bot_infos_commands_bot_parent_fk` `(account_id,id)`→`tf_bot_infos(account_id,id)` CASCADE.

### `tf_bot_infos_user_id` — PK `(account_id, id)`
account_id · id · user_id (bigint, NOT NULL, **no default**).
FKs: `…_acc_tenant_fk`, `tf_bot_infos_user_id_bot_parent_fk` → `tf_bot_infos`, CASCADE.

### `tf_bot_infos_menu_button` — PK `(account_id, id)`
account_id · id · constructor (varchar(64), NOT NULL, **no default**) · text (text, NOT NULL, `''`) · url (text, NOT NULL, `''`).
FKs: `…_acc_tenant_fk`, `tf_bot_infos_menu_button_bot_parent_fk`, CASCADE.

### `tf_bot_infos_privacy_policy_url` — PK `(account_id, id)`
account_id · id · privacy_policy_url (text, NOT NULL, **no default**).
FKs: `…_acc_tenant_fk`, `tf_bot_infos_privacy_policy_url_bot_parent_fk`, CASCADE.

### `tf_bot_infos_app_settings` — PK `(account_id, id)`
account_id · id · placeholder_path (text, `''`) · background_color (int, `0`) · background_dark_color (int, `0`) · header_color (int, `0`) · header_dark_color (int, `0`).
FKs: `…_acc_tenant_fk`, `tf_bot_infos_app_settings_bot_parent_fk`, CASCADE.

### `tf_bot_infos_verifier_settings` — PK `(account_id, id)`
account_id · id · can_modify_custom_description (tinyint(1), `false`) · icon (bigint, `0`) · company (text, `''`) · custom_description (text, `''`).
FKs: `…_acc_tenant_fk`, `tf_bot_infos_verifier_settings_bot_parent_fk`, CASCADE.

### `tf_bot_infos_description_photo` — PK `(account_id, id)`
account_id · id · constructor (varchar(64), NOT NULL, **no default**) · access_hash (bigint, `0`) · file_reference (text, `''`) · date (int, `0`) · dc_id (int, `0`) · has_stickers (tinyint(1), `false`).
FKs: `…_acc_tenant_fk`, `tf_bot_infos_description_photo_bot_parent_fk` → **`tf_bot_infos`** (not `tf_bot_infos_description`), CASCADE.

### `tf_bot_infos_description_document` — PK `(account_id, id)`
account_id · id · constructor (varchar(64), **no default**) · access_hash (`0`) · file_reference (`''`) · date (`0`) · mime_type (`''`) · size (`0`) · dc_id (`0`).
FKs: `…_acc_tenant_fk`, `tf_bot_infos_description_document_bot_parent_fk` → `tf_bot_infos`, CASCADE.

**`tf_bot_infos_description` NO LONGER EXISTS** — dropped by the 2026-10-11 fold. Do not insert into it.

---

# 2b. `telegram_accounts` — the tenant table

Verbatim DDL, `src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:23-39`:

```php
Schema::create('telegram_accounts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('app_id')->nullable()->constrained('telegram_apps')->nullOnDelete();
    $table->string('label', 255);
    $table->string('type', 16);
    $table->bigInteger('user_id')->nullable();
    $table->string('owner_type', 255)->nullable();
    $table->bigInteger('owner_id')->nullable();
    $table->text('session')->nullable();
    $table->text('bot_token')->nullable();
    $table->integer('dc_id')->default(2);
    $table->timestamps();
    $table->unique(['app_id', 'label']);
});
Schema::table('telegram_accounts', function (Blueprint $table) {
    $table->index(['owner_type', 'owner_id']);
});
```

Plus two additive migrations:
- `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php:76` → `$table->timestamp('revoked_at')->nullable()->after('dc_id');`
- `2026_10_04_000100_make_user_id_unsigned_unique.php:132-143` → adds UNIQUE index named `telegram_accounts_user_id_unique`, then `unsignedBigInteger('user_id')->nullable()->change()`.

Resulting shape:

| col | type | null | key | default |
|---|---|---|---|---|
| id | bigint unsigned AUTO_INCREMENT | NOT NULL | **PK** | — |
| app_id | bigint unsigned | **NULL** | FK → `telegram_apps(id)` ON DELETE SET NULL | none |
| label | varchar(255) | NOT NULL | part of UNIQUE `(app_id,label)` | **none** |
| type | varchar(16) | NOT NULL | | **none** |
| user_id | **bigint unsigned** | **NULL** | **UNIQUE `telegram_accounts_user_id_unique`** | none |
| owner_type | varchar(255) | NULL | with owner_id in index `telegram_accounts_owner_type_owner_id_index` | none |
| owner_id | bigint | NULL | " | none |
| session | text | NULL | | none (encrypted cast) |
| bot_token | text | NULL | | none (encrypted cast) |
| dc_id | integer | NOT NULL | | **`2`** |
| revoked_at | timestamp | NULL | | none |
| created_at / updated_at | timestamp | NULL | | none (nullable timestamps) |

PK = `id` (the **vault row id**). The tenant join key is **`user_id`** — which is nullable, unsigned, and UNIQUE.

**Answer to "does insert need columns beyond the obvious":** the tenant leg for every `tf_*` FK is `telegram_accounts.**user_id**`, not `id` and not `account_id` (see constraint names below: `…_acc_tenant_fk … REFERENCES telegram_accounts(user_id)`). So to make relations traversable you must insert a `telegram_accounts` row whose **`user_id` is non-NULL**, and then use that same value as `account_id` on every `tf_*` row. `app_id`, `owner_*`, `session`, `bot_token`, `revoked_at` are all optional.

**Minimum viable `telegram_accounts` insert:** `user_id` (non-null), `label`, `type`. `dc_id` defaults to 2; `id` autoincrements.

Related: `telegram_apps` (FK target) — `id` PK autoincr, `label` varchar(255) NOT NULL UNIQUE, `owner_type`/`owner_id` nullable, `api_id` bigint NOT NULL no default, `api_hash` text NOT NULL no default, timestamps (`2026_09_09_000200:20-31`). Only needed if you set `app_id`.

---

# 2c. `tf_channels` / `tf_channel_participants`

### `tf_channels` — PK `(account_id, id)` — `2026_09_14_200003_create_tf_channels_tables.php:58`
account_id (bigint unsigned, NOT NULL, PK) · id (bigint, NOT NULL, PK) · constructor (text, NOT NULL, **no default**) · title (text, `''`) · access_hash (bigint, `0`) · date (int, `0`) · then **33 boolean columns, all `default false`**: creator, left, broadcast, verified, megagroup, restricted, signatures, min, scam, has_link, has_geo, slowmode_enabled, call_active, call_not_empty, fake, gigagroup, noforwards, join_to_send, join_request, forum, stories_hidden, stories_hidden_min, stories_unavailable, signature_profiles, autotranslation, broadcast_messages_allowed, monoforum, forum_tabs.

FK: `tf_channels_acc_tenant_fk` `(account_id)`→`telegram_accounts(user_id)` CASCADE. **No self-parent FK — `tf_channels` is a family root.** 18 children carry `…_ch_parent_fk` → `tf_channels(account_id,id)` CASCADE.

### `tf_channel_participants` — PK `(account_id, channel_id, user_id)` — `2026_09_14_200031_…:72`
account_id · channel_id (bigint) · user_id (bigint) · constructor (varchar(64), NOT NULL, **no default**) · date (int, `0`) · via_request / is_self / can_edit / is_left (tinyint(1), `false`) · **inviter_id / kicked_by / promoted_by** (bigint, each `0` — folded off three now-dropped child tables by `2026_10_08_000100`).

FKs (two):
- `tf_channel_participants_account_id_channel_id_foreign` — `(account_id, channel_id)` → `tf_channels(account_id, id)` **RESTRICT** (`2026_09_14_299999_create_tf_foreign_keys.php:114-118`)
- `tf_channel_participants_tenant_fk` — `(account_id)` → `telegram_accounts(user_id)` **CASCADE** (`2026_10_04_000200_retarget_tenant_foreign_keys.php:146`)

### `tf_channel_participants_peer` — PK `(account_id, channel_id, user_id)`
account_id · channel_id · user_id · peer_type (tinyint, NOT NULL, **no default**) · peer_id (bigint, NOT NULL, **no default**).
FKs: `tf_channel_participants_peer_acc_tenant_fk` CASCADE; `tf_channel_participants_peer_ch_parent_fk` `(account_id,channel_id,user_id)`→`tf_channel_participants` CASCADE.

### `tf_channel_participants_rank` — PK `(account_id, channel_id, user_id)`
account_id · channel_id · user_id · rank (text, NOT NULL, **no default**).
FKs: `tf_channel_participants_rank_acc_tenant_fk`; `tf_channel_participants_rank_ch_parent_fk` → `tf_channel_participants`, CASCADE.

> Note: the create migration also named these constraints `fk_participant_link_<table>` (line 244). Those names are **NOT in the executed schema** — `2026_10_04_000860` states it measured this and re-declared them as `…_ch_parent_fk`. Use the `_ch_parent_fk` names.

Also present under this root, still live: `tf_channel_participants_subscription_until_date` (`subscription_until_date` int, no default), `tf_channel_updates` (+ `_pts`, `_timeout`, `_dialog`), `tf_update_differences` (+ `_date`, `_seq`, `_pts`, `_state`).

---

# 2d. Chosen fourth family: **`tf_updates`** (model `TlUpdate.php`)

**Why it is a good hasMany subject:** it is the single cleanest genuinely-multi-child family in the schema — **14 children, all sharing the parent's exact PK `(account_id, seq, position)`**, all with a real FK to the parent. No1:1 ambiguity, no vector-position ambiguity (except `tf_updates_messages`, whose PK is a superset). Every child also carries the `account_id` tenant leg. Its generated model declares 14 `hasMany` methods.

### `tf_updates` — PK `(account_id, seq, position)`
account_id (bigint unsigned) · seq (int, **no default**) · position (smallint, **no default**) · constructor (varchar(64), **no default**) · channel_id (bigint, `0`) · chat_id (bigint, `0`) · user_id (bigint, `0` — the last three folded from dropped tables by `2026_10_10_000100`).
FK: `tf_updates_tenant_fk` `(account_id)`→`telegram_accounts(user_id)` CASCADE (retargeted, `2026_10_04_000200:143`).

### The 14 children — every one has PK `(account_id, seq, position)` except `tf_updates_messages`
| table | payload col(s) | type | default |
|---|---|---|---|
| tf_updates_pts | pts | int | none |
| tf_updates_pts_count | pts_count | int | none |
| tf_updates_qts | qts | int | none |
| tf_updates_date | date | int | none |
| tf_updates_max_id | max_id | int | none |
| tf_updates_still_unread_count | still_unread_count | int | none |
| tf_updates_top_msg_id | top_msg_id | int | none |
| tf_updates_folder_id | folder_id | int | none |
| tf_updates_peer | peer_type, peer_id | tinyint, bigint | none |
| tf_updates_from | peer_type, peer_id | tinyint, bigint | none |
| tf_updates_message | peer_type, peer_id, message_id | tinyint, bigint, bigint | none |
| tf_updates_messages | message_position, message_id — **PK `(account_id, seq, position, message_position)`** | smallint, bigint | none |
| tf_updates_status | constructor (varchar64), by_me, expires, was_online | — | ctor **none**; by_me `false`; expires `0`; was_online `0` |
| tf_updates_action | constructor, progress, emoticon, msg_id, random_id | — | ctor **none**; progress `0`; emoticon `''`; msg_id `0`; random_id `0` |

Each child carries two FKs: `tf_updates_<x>_acc_tenant_fk` → `telegram_accounts(user_id)` CASCADE, and `tf_updates_<x>_account_id_seq_position_foreign` → `tf_updates(account_id, seq, position)` CASCADE. One extra: `tf_updates_pts_count_udiff_parent_fk` → `tf_updates_pts` CASCADE.

---

# 3. FK legs + constraint names + migration file:line

**Naming convention** — three migrations generate the names; the name is always `{child_table}{suffix}`:

| suffix | parent | on delete | declared at |
|---|---|---|---|
| `_acc_tenant_fk` | `telegram_accounts(user_id)` on `account_id` | CASCADE | `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:278` (const), applied `:303-306`, link `:388-390` |
| `_bot_parent_fk` | the bot-family parent (the parent's own PK columns) | CASCADE | `2026_10_04_000850_add_tf_bot_family_foreign_keys.php:206` (const), applied `:248-250`, link `:311-317` |
| `_ch_parent_fk` | channels / channel-participants parent (own PK) | CASCADE | `2026_10_04_000830_add_tf_channels_family_foreign_keys.php:184` **and** `2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php:245`, links `:282-286` / `:351-357` |
| `_usr_parent_fk` | `tf_users(account_id,id)` | CASCADE | `2026_10_04_000820_add_tf_users_family_foreign_keys.php:156`, link `:252` |

Explicit-name exceptions:

| constraint | table | leg → parent | on delete | file:line |
|---|---|---|---|---|
| `tf_channel_participants_account_id_channel_id_foreign` | tf_channel_participants | `(account_id, channel_id)` → `tf_channels(account_id,id)` | RESTRICT | `2026_09_14_299999_create_tf_foreign_keys.php:114-118` |
| `tf_updates_tenant_fk` | tf_updates | `account_id` → `telegram_accounts(user_id)` | CASCADE | `2026_10_04_000200_retarget_tenant_foreign_keys.php:143`, link `:273-290` |
| `tf_channel_participants_tenant_fk` | tf_channel_participants | `account_id` → `telegram_accounts(user_id)` | CASCADE | `2026_10_04_000200_retarget_tenant_foreign_keys.php:146` |
| `tf_update_routing_tenant_fk` | tf_update_routing | `account_id` → `telegram_accounts(user_id)` | CASCADE | `2026_10_04_000200:144` |
| `tf_update_state_tenant_fk` | tf_update_state | " | CASCADE | `2026_10_04_000200:145` |
| `tf_channel_updates_tenant_fk` | tf_channel_updates | " | CASCADE | `2026_10_04_000200:147` |
| `tf_update_differences_tenant_fk` | tf_update_differences | " | CASCADE | `2026_10_04_000200:148` |
| `tf_updates_<x>_account_id_seq_position_foreign` | each tf_updates child | `(account_id,seq,position)` → `tf_updates` | CASCADE | `2026_09_14_200030_create_tf_updates_tables.php:96-99` (helper `linkChild`) |
| `tf_bot_infos_description_photo_bot_parent_fk` / `…_document_…` | those two tables | `(account_id,id)` → `tf_bot_infos` | CASCADE | first created by `2026_10_04_000850`; **re-parented onto `tf_bot_infos`** by `2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php:553-563` (`linkChild`, called from `reparentChildren()` `:502-542`) |
| `telegram_accounts_user_id_unique` | telegram_accounts | UNIQUE on `user_id` | — | `2026_10_04_000100_make_user_id_unsigned_unique.php:116,132-135` |
| `telegram_accounts_app_id_label_unique` | telegram_accounts | UNIQUE `(app_id,label)` | — | `2026_09_09_000201:35` (Laravel default name) |
| `telegram_accounts_app_id_foreign` | telegram_accounts | `app_id` → `telegram_apps(id)` | SET NULL | `2026_09_09_000201:25` (`->constrained('telegram_apps')->nullOnDelete()`) |

**There is exactly one `->foreign(` call site per family migration** — the leg lists are *derived* by `MirrorRelationPlan::reflect()`, not transcribed. Each migration documents that a hand-written leg list would be a second, drifting copy of the schema.

---

# 4. NOT NULL / no-default columns — minimum viable insert payload

**Everything below is NOT NULL with no default, so it must appear in every INSERT.**

**`telegram_accounts`** → `user_id` (nullable! but required if you want FK traversal), `label`, `type`. (`dc_id` defaults 2; `id` autoincrements.)

**`tf_bot_infos`** → `account_id`, `id`.
**`tf_bot_infos_commands`** → `account_id`, `id`, `position`, `command`, `description`.
**`tf_bot_infos_user_id`** → `account_id`, `id`, `user_id`.
**`tf_bot_infos_menu_button`** → `account_id`, `id`, `constructor`.
**`tf_bot_infos_privacy_policy_url`** → `account_id`, `id`, `privacy_policy_url`.
**`tf_bot_infos_description_photo`** / **`_document`** → `account_id`, `id`, `constructor`.
**`tf_bot_infos_app_settings`** / **`_verifier_settings`** → `account_id`, `id` only.
**`tf_channels`** → `account_id`, `id`, **`constructor`** (text, no default — the only such one; all 33 bools and `title` default).
**`tf_channel_participants`** → `account_id`, `channel_id`, `user_id`, **`constructor`**.
**`tf_channel_participants_peer`** → `account_id`, `channel_id`, `user_id`, **`peer_type`, `peer_id`**.
**`tf_channel_participants_rank`** → `account_id`, `channel_id`, `user_id`, **`rank`**.
**`tf_updates`** → `account_id`, `seq`, `position`, **`constructor`**.
**`tf_updates` children** → the three key columns + their payload columns, all no-default (except `tf_updates_status` / `tf_updates_action` where `constructor` is the only bare one and the rest default).

**Sentinel values the schema itself uses** for "absent": `0` for bigint/int (e.g. `access_hash`, `icon`, `inviter_id`), `''` for text (`DB::raw("('')")`), `false` for booleans. Where a column is *not* given a default it is because the decomposer always has a real value for it.

**Ordering matters for FK satisfaction.** Every child FK is `ON DELETE CASCADE`, and there is **no FK from any `tf_*` table up to its own root other than the tenant leg** — but children FK to their parent with no deferred support, so parents must be inserted first (`MirrorFactWriter::write()` batches parent-first for exactly this reason).

---

# 5. Two things a parent agent must know before writing Eloquent

1. **Every generated mirror model is `$guarded = []`, `$incrementing = false`, `$timestamps = false`, and has `$primaryKey` set to a single column** (`id` for `tf_bot_infos`, `position` for `tf_updates` children, etc.) even though the real key is composite. Do not use bare `find()`.
2. **`AccountScope` is a global scope on every mirror model** (`src/Schema/Eloquent/AccountScope.php:18-25`), filtering `account_id` to `AccountContext::current()`, which itself falls back to `config('teleframe.primary_account_id')`. With no context set the scope is a no-op and you see every account's rows. Set `AccountContext::set()` / `::for()`, or call `::forAccount($id)` / `::acrossAccounts()` on the model, before traversing. The generated `hasMany`/`belongsTo` methods key on the **single** column only (`hasMany(TfBotInfosCommands::class, 'id', 'id')`) — the `account_id` leg is enforced by `AccountScope` plus the DB constraint, not by the relation.

---

# 6. What I could not determine, honestly

- **Per-column DEFAULT values are not in any generated JSON artefact.** `mirror-shape.json` column records carry exactly `{type, nullable, primary, ordinal}` — no `default` key. Every default in this report is quoted from the migration that declares it, which is the authority, but it is *transcribed from source*, not *measured off a running engine*. The `default` for TEXT columns in particular (`DB::raw("('')")`) renders as an expression on MySQL 8.0.13+ and as `''` on PostgreSQL/SQLite — if the target is MySQL 8.4 (which `mirror-shape.json` says it was measured on), `''` is right.
- **The exact generated name of the `telegram_accounts.app_id` FK** (`telegram_accounts_app_id_foreign`) is Laravel's default `constrained()` convention — it appears in no committed file verbatim. Same for `telegram_accounts_app_id_label_unique` and `telegram_accounts_owner_type_owner_id_index`. `telegram_accounts_app_id_label_unique` *is* confirmed by name in `docs/schema/residue-reconcile-verdict.md:138`.
- **`telegram_accounts` is not in `mirror-shape.json`**, so its column types/nullability are read from four migration files rather than from a reflected engine. The pieces are unambiguous (each migration is additive and `hasColumn`-guarded), but there is no single measured artefact for it.
- **I did not verify the deployed database matches these artefacts** — that would require connecting to MySQL, which is out of scope here. `mirror-shape.json` is measured at commit `ed3ecc6f` on MySQL 8.4.11 and is the newest committed schema evidence in the repo.
- **`tf_bot_infos` is a 1:1 fact with 1:N `commands`**, and its other seven children are 1:1 (same PK as parent). The generated model exposes all eight as `hasMany`, which is harmless but means a "hasMany" traversal there yields 0-or-1 rows, not many.
