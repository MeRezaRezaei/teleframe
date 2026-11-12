Child level L2. Repo /home/me/Documents/projects/teleframe. **READ-ONLY → REPORT.** You may nest (depth 3, disjoint areas, all read-only).

**You own NO files. Do not edit, commit, or push. `/tmp` probes only.**
**DELIVER INCREMENTALLY** — state each proven finding as soon as you have it; 4 lanes were
canceled mid-run this session, and a read-only lane holding everything to its final answer has
nothing to show for it.

=== THE OPERATOR'S ORDER, verbatim — this is your entire brief ===

> "i ordered this database to be a reverse engiering of telegram database as a miror to prevent
> it i ordred nf 5 verification and making another usable database with lower levels and it must
> have all the correct relations and models and migrations and analysis in the repo in advanced
> ... i need you to make sure if the database is not correct mirror or correct reverse enginred
> you must do it its critical its one of the core of this app"

**So: audit the PRIMARY KEYS of the whole mirror for whether each one is Telegram's real
identity.** That is your slice. Other lanes cover relations/FKs and catalog coverage.

=== WHAT I ALREADY KNOW (do not re-derive; extend it) ===

- 264 `tf_*` tables ship. 33 in ONE migration declare `primary(['account_id','id'])`, including
  `tf_messages` and all its children.
- `tf_messages` with `(account_id, id)` silently overwrites **80.98%** of a real account's
  history, because Telegram numbers messages PER CHAT from 1 — measured live: **136 dialogs
  share message id 1**.
- NF5 spec `:146` states `(account_id, id)` as a blanket rule; `:94`'s premise ("disjoint id
  spaces guaranteed by Telegram") is false. Another lane is fixing the message family.

=== YOUR AUDIT: every table's key vs Telegram's real identity ===

1. **Enumerate EVERY `primary([...])` declaration** across all 32→33 shipped migrations
   (`grep -n "primary(\[" src/Laravel/Migrations/*.php`) and group them by key shape. Give me
   the real histogram — I want to know how many distinct shapes exist.

2. **For each shape, decide whether it is Telegram's real identity.** The test to apply: *in
   Telegram, is that identifier unique on its own, or only within an enclosing scope?* If only
   within a scope, the scope must be in the key. Known examples:
   - `message.id` — unique only WITHIN a peer ⇒ peer must be in the key. (being fixed)
   - `user.id`, `chat.id`, `channel.id` — globally unique ⇒ `id` alone is right.
   - `peer` itself — `(peer_type, peer_id)`; a `peer_id` alone is meaningless because 1 is a
     valid user id AND a valid chat id. **Check every table keyed on a bare `peer_id`.**
   - entities / medias / actions — are they keyed by their own id, or by
     `(message, offset/length/type)`? Which is Telegram's real identity? A `message_media` is
     identified by its offset IN the message, not by a globally unique id.
   - `sticker_set_id`, `savedReactionTag`, etc. — read the TL scheme
     (`src/Schema/schema/sources/api_full.tl`) for each and judge.

3. **Report every table whose key is WRONG**, with: the table, its shipped `primary([...])`,
   the TL constructor and the field that carries the real identity
   (`src/Schema/schema/sources/api_full.tl`), and the evidence. Rank by blast radius — how much
   real Telegram data silently overwrites.

4. **Report every table whose key is RIGHT**, briefly, so the picture is complete and the
   operator knows what was actually verified. A short "verified correct: N tables, here is the
   rule each satisfies" is worth as much as the defects.

5. **Then check the WRITER agrees with the DDL.** For each table, does
   `UpdateIngestor`/`MirrorFactWriter` upsert on the SAME key the migration declares? A table
   whose write key and primary key disagree is a defect even if each looks fine alone. This is
   a distinct class and it is easy to miss.

6. **And check `position`/`offset`-scoped children.** A 1:N child like `tf_message_entities` —
   is its PK `(message, position)` or something weaker? Read `MirrorTableResolver` for how
   positions are folded and compare against the DDL.

=== RULES ===
- **READ-ONLY. No DB writes. No `.env` content printed. No live Telegram. No live gate.** The
  operator has ONE real account.
- Do not edit/commit/push. `/tmp` only.
- Timeout syntax: `timeout -k 5 20 <cmd>` — the DURATION right after the flags, or `timeout`
  consumes the tool's own flags (`timeout -k 5 php -l f` is malformed).
- Zero-regex: `src/Core/*`, `src/Teleframe/*` strictly zero-`preg_*`; flag any fix needing it.
- Every claim marked MEASURED (read from code/DDL) or INFERRED.

=== RETURN ===
1. The histogram of key shapes across all tables.
2. Every WRONG key, ranked by blast radius, each with TL evidence.
3. What is verified correct, and the rule each satisfies.
4. Writer-vs-DDL key disagreements.
5. `position`/`offset`-scoped children findings.

Lead with the worst defect. Three proven defects beat fifteen suspicions; a clean negative is a
real result, so do not manufacture one.

I'll start by reading the DDL and TL scheme directly.

Histogram MEASURED. Delivering that first, then fanning out.

**Finding 1 (MEASURED): 261 `primary([...])` declarations, 24 distinct shapes. The dominant shape `(account_id, id)` is 171 tables — 65% of all keys.**

Histogram delivered. Now fanning out 3 disjoint read-only lanes while I keep the TL identity work myself.

3 lanes running. Meanwhile I verify the peer-keyed and bare-peer_id cases myself.

**Finding 2 (MEASURED, SEVERE — new, extends what you know):** the defect is not confined to `tf_messages`. **All 35 tables of the message family omit peer scope, and 31 of them don't even HAVE a peer column.**

`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` — `tf_messages` has `peer_type`/`peer_id` columns at lines 91-92 but the PK at line 108 is `primary(['account_id','id'])`. Its 34 children:

| has peer_type/peer_id col | tables |
|---|---|
| YES (5) | `tf_messages`, `tf_messages_fwd_from`, `tf_messages_reply_to`, `tf_messages_service`, `tf_messages_service_reply_to` |
| **NO (30)** | every other `tf_messages_*` child, plus `tf_messages_entities`, `tf_messages_media`, `tf_messages_service_action`, `tf_messages_rich_message`, `tf_message_search` |

So fixing `tf_messages` alone cannot work: the children are keyed on a bare `id` that cannot be resolved to a message without a peer, and they have no column to resolve it with. This is a *schema-wide* rewrite, not a 33-line patch.

**Finding 3 (MEASURED):** the NF5 spec's premise is textually confirmed at `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md` §4 (line ~94): *"duplicates impossible due to disjoint id spaces guaranteed by Telegram"* — and §7 (line ~146) states the blanket `(account_id, id)` rule. The spec asserts a guarantee Telegram does not make.

**Finding 4 (MEASURED, clean negative):** **no table is keyed on a bare `peer_id`.** All 8 peer-keyed tables use `(account_id, peer_type, peer_id)`, and every `peer_id` column in the DDL is paired with a sibling type column. TL confirms the pair is mandatory — `api_full.tl:73-75`: `peerUser user_id:long`, `peerChat chat_id:long`, `peerChannel channel_id:long`. This rule is correctly applied everywhere.

**Finding 5 (MEASURED, SEVERE — NEW): `tf_bot_infos` invents an `id` that does not exist in Telegram.** `api_full.tl:697`:
```
botInfo#4d8a0299 flags:# has_preview_medias:flags.6?true user_id:flags.0?long description:... commands:flags.2?Vector<BotCommand> ... = BotInfo;
```
No `id` field. BotInfo's real identity is `user_id`. But `create_tf_bots_tables.php:189` declares `tf_bot_infos(id)` with `primary(['account_id','id'])`, and then puts the real identity in a **separate child table** `tf_bot_infos_user_id` (:215, also `primary(['account_id','id'])`). 14 tables inherit the synthetic `id`. The mirror *has* the correct key and does not use it.

**Finding 6 (MEASURED, defect): `tf_bot_inline_results.id` is `bigInteger` but TL declares `id:string`.** `api_full.tl:816`: `botInlineResult#11965f3a flags:# id:string type:string ...`. A bot inline result with a non-numeric id cannot be stored — silently dropped or coerced to 0, which then collides.

**Clean negative (MEASURED):** `tf_update_routing` and `tg_update_routing` are **NOT** a duplicate-table defect — they are different subjects. `tg_update_routing` (`2026_09_14_000001`) is the **local autoload-route config** with a surrogate `$table->id()` plus `unique(['account_id','peer_type','peer_id'])`; `tf_update_routing` (`200030`) mirrors the TL update-routing payload. The local one is correctly keyed. Suspect (c) refuted.

Note also: `tg_update_routing` documents that it **fixes** a signed/unsigned bug the old mirror had (`$table->bigInteger('peer_id')` with a comment naming the exact class). Let me check whether the mirror tables still have that bug.

**Finding 7 (MEASURED — ROOT CAUSE, this is the important one):** the keys are not derived from TL semantics at all. They come from a **name heuristic** in `src/Schema/Mirror/MirrorTableResolver.php:138` `deriveKeyColumns()`, whose own docblock **admits the defect it causes**:

```
 *  1. base[0] = 'id'     → ['id'] (tf_messages, tf_users, tf_todo_items, ...)
 *  3. base[0] ends in '_id' → the entry's natural key, used directly
 *  4. Any other base[0]   → no self-identifying natural key (structural
 *     stores like tf_todo_lists whose real identity is contextual):
 *     synthetic `{singular}_id` from the table name.
 *  5. Empty base          → synthetic `{singular}_id` (tf_message_medias,
 *     tf_message_entities — union stores keyed by context, see spec §41).
```

Rule 1 is why 171 tables lost their peer scope: **it trusts the column's NAME, `id`, and never asks what scope Telegram scopes it to.** Rule 5 is why `message_entity_id` / `message_action_id` / `message_media_id` / `reaction_id` exist at all — the generator *fabricated* them from the table name precisely because it could find no identity. The code comment says "keyed by context"; the DDL keys by nothing.

**Finding 8 (MEASURED — the surrogate-key cluster is loud, not corrupt; this is good news with bad news attached):** all 6 fabricated `*_id` keys are **unplaceable, not colliding**. `MirrorFactWriter::placeRow()` (`src/Schema/Mirror/MirrorFactWriter.php:548-553`) refuses to fabricate a key:

> `row cannot cover its primary key(...) — row skipped, not stored under a fabricated key`

That safety is load-bearing only because those 6 columns ship with **no DDL default** — otherwise they'd collapse to `(account_id, 0)`. So their blast radius is **unreported data loss**, not overwrite. The repo already pins this: `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:123-127` lists exactly those six as `UNPLACEABLE_KEY_TABLES`.

**Finding 9 (MEASURED — NEW, no gate covers it): `tf_messages_media` and `tf_messages_service_action` are dead DDL.** Both have the **correct** key (`(account_id, id)` = real `message.id`, and Media/Action are 1:1 fields — `media:flags.9?MessageMedia`, `action:MessageAction` at `api_full.tl:121-122`). But the resolver emits 401 table names and neither is among them, because the catalog routes `MessageMedia` to the synthetic-keyed `tf_message_medias` instead. **Result: the correctly-keyed tables are unreachable and the reachable table is unkeyable — so every message's media and every service message's action is mirrored nowhere.**

**Finding 10 (MEASURED, NEW):** resolver emits `position` as `TINYINT` (`MirrorTableResolver.php:391`) while the migration declares `integer` (`200011:25`). A message with >127 entities overflows, and the parity test compares key column *names* only, so no gate catches the drift.

**Finding 11 (MEASURED — the writer-vs-DDL class the operator asked about is structurally near-empty; this is a clean negative with a caveat):** `MirrorFactWriter` **derives its write key from the live DDL at runtime**, so it cannot disagree. `src/Schema/Mirror/MirrorFactWriter.php:567-588` calls `getSchemaBuilder()->getIndexes($table)` and takes the columns where `primary === true`; `:555` then does `updateOrInsert($key, $row)` on exactly those. **~230 catalog-driven mirror tables agree by construction.** Only 9 hardcoded call sites can disagree — and the two real ones are:

- **`tl_route_*` — a live writer with ZERO DDL.** `src/Teleframe/Ingest/RouteIdempotency.php:46-50` declares its migration as `Laravel/Migrations/2026_08_28_000013_create_tf_routes_table.php`. That file does not exist (earliest migration is `2026_09_08_000100`), and no committed migration contains the string `tl_route_`. Its only producer, `MigrationGenerator`, has no caller outside its own unit test. Retired on the ingest path (`UpdateIngestor.php:291-302`), but `mark()` is still public and would raise "no such table" with no migration to fix it.
- **`tl_user_bindings` — the writer's identity contains NULL; the DDL's unique index cannot enforce it.** `2026_09_08_000100:29-33` declares `account_id` **nullable** with `unique(['tl_user_id','account_id'])`. `TlUserBinding.php:218-224` writes `'account_id' => $accountId` where `$accountId` may be null, and `:179` reads `where('account_id', null)` as an identity match. **MySQL, PostgreSQL and SQLite all treat NULLs as distinct in a unique index** (INFERRED from documented SQL semantics — no DB touched), so the constraint is a no-op for exactly the rows the writer creates. This is the **identity/authentication** path (`TgWebAppGuard`), and `ensureBinding()` is check-then-insert with no lock.

**Finding 12 (MEASURED — the repo already contains the correct message key, in dead code):** `src/Schema/Generator/MigrationGenerator.php:186,196` emits for `tf_messages`:
```php
$table->primary('id');
$table->unique(['peer_id', 'message_id', 'account_id'], 'ux_tf_messages_scope');
```
That is the right answer — per-peer, not per-account — and it is the **only** place in the repo that states it. It is switched off (`tests/Schema/ShipDialGoldenTest.php:9-14`: *"i dont want the auto generation any more"*). Worth mining when the message family is fixed.

**Finding 13 (MEASURED — confirms suspects (c),(d),(e) as clean negatives):** `tf_message_search`'s `token` is **not** ephemeral — it is the message's own indexed word, produced once per message by `MessageSearchIndexer::tokenize()` and written delete-then-insert keyed on `(account_id, id)` (`:296-314`). PK column order `(account_id, token, id)` is a deliberate **search-path** choice (`:41-48`), not an identity accident. `tf_messages_reactions`' shipped PK is **right for the table as shipped** (1:1 non-positioned child, resolver-measured `key=[id] positioned=no`).

**Finding 14 (MEASURED — SEVERE, new): `tf_dialog_filters_include_peers` / `_exclude_peers` / `_pinned_peers` are keyed by an ORDINAL over a SET, and the set's elements are peers.** `2026_09_29_000100`:

```php
Schema::create('tf_dialog_filters_include_peers', function (Blueprint $table) {
    $table->unsignedBigInteger('account_id');
    $table->bigInteger('id');
    $table->integer('position');        // <-- in the PK
    $table->bigInteger('chat_id')->default(0);
    $table->bigInteger('user_id')->default(0);
    $table->bigInteger('channel_id')->default(0);
    ...
    $table->primary(['account_id', 'id', 'position']);
```

TL `api_full.tl:1369`: `dialogFilterChatlist#96537bd7 … include_peers:Vector<InputPeer>`. An element's real identity is the peer itself — `inputPeerChat chat_id:long` / `inputPeerUser user_id:long access_hash:long` / `inputPeerChannel channel_id:long access_hash:long` (`:14-16`). Correct key is `(account_id, filter_id, peer_type, peer_id)`. Because `position` is a vector ordinal, **reordering the peer set in Telegram silently rewrites rows**: peer's access_hash is overwritten with the next peer's, in place. Also note the child stores the flattened `InputPeer` with **no `peer_type` column** — the discriminator is inferred from which of `chat_id`/`user_id`/`channel_id` is non-zero.

Also `dialogFilterDefault#363293ae = DialogFilter;` (`:1368`) has **no `id`**, so `tf_dialog_filters.id` is real for `dialogFilter#aa472651` (which does carry `id:int`) but synthetic for the default variant.

All 3 lanes collected. Verifying the live/latent distinction that drives the ranking before I report.

All 3 lanes collected and verified. Final report.

---

# PRIMARY KEY AUDIT — Telegram mirror identity

Repo `/home/me/Documents/projects/teleframe`. Read-only; `/tmp/pkaudit/` only. No DB, no live gate, no `.env`, no live Telegram.

---

## 1. HISTOGRAM — MEASURED

261 `primary([...])` declarations across 21 migrations, **24 distinct shapes**.

| n | shape |
|---|---|
| **171** | `(account_id, id)` |
| 21 | `(account_id, id, position)` |
| 21 | `(account_id, seq, position)` |
| 8 | `(account_id, peer_type, peer_id)` |
| 7 | `(account_id, channel_id, user_id)` |
| 5 | `(account_id, position)` |
| 4 | `(account_id, channel_id, position)` |
| 2 each | `(account_id, link)`, `(account_id, bot_id, position)`, `(account_id, todo_list_id)`, `(account_id, saved_reaction_tag_id)`, `(account_id, message_media_id)` |
| 1 each | `(account_id, id, position, parent_position)`, `(account_id, seq, position, message_position)`, `(account_id, link, position)`, `(account_id, bot_id)`, `(account_id, shortcut_id)`, `(account_id, todo_list_id, position)`, `(account_id, bucket)`, `(account_id, bucket, name)`, `(account_id, bucket, msg_id)`, `(account_id, reaction_id)`, `(account_id, message_entity_id)`, `(account_id, message_action_id)`, `(account_id, message_action_id, position)`, `(account_id, token, id)` |

Plus one invisible to a `primary([` grep: `tf_update_state` uses the scalar form `primary('account_id')`.

**The shape is not the verdict.** `(account_id, id)` is *correct* for `tf_users`/`tf_chats`/`tf_channels`/`tf_documents`/`tf_photos`/`tf_web_pages`/`tf_sticker_sets`/`tf_bot_apps`/`tf_story_items` (TL `id:long`, globally unique) and *wrong* for the 40 message-family tables and ~10 others. Judging by shape alone would have produced 171 false positives.

---

## 2. THE ROOT CAUSE — one heuristic, three defects

`src/Schema/Mirror/MirrorTableResolver.php:138` `deriveKeyColumns()` picks keys from a **column-name heuristic**. Its own docblock admits two of the three failure modes:

```
 *  1. base[0] = 'id'  → ['id'] (tf_messages, tf_users, tf_todo_items, ...)
 *  4. Any other base[0] → ... synthetic `{singular}_id` from the table name.
 *  5. Empty base → synthetic `{singular}_id` (tf_message_medias,
 *     tf_message_entities — union stores keyed by context, see spec §41).
```

Rule 1 **trusts the name `id` and never asks what scope Telegram scopes it to**. Rule 5 **fabricates an identity when none is found** — the comment says "keyed by context"; the DDL keys by nothing. One catalog entry escapes all of it: `tf_business_chat_links` has an explicit `"key":["link"]`.

---

## 3. WORONG KEYS, ranked by blast radius

### 🔴 1 — the message family: 40 tables, and 30 of them cannot be fixed (you know the parent; you do not know this)

`tf_messages` carries `peer_type`/`peer_id` as **columns** (`:91-92`) but excludes them from the PK (`:108`). Worse: of its 34 children, **only 5 have a peer column at all** — `tf_messages_fwd_from`, `tf_messages_reply_to`, `tf_messages_service`, `tf_messages_service_reply_to`, and the parent. The other 30 (`tf_messages_entities`, `tf_messages_media`, `tf_messages_from_id`, `tf_messages_views`, `tf_messages_service_action`, `tf_messages_rich_message`, `tf_message_search`, …) have **no column to resolve `id` with**.

This turns "fix `tf_messages`" from a migration edit into a **schema-wide rewrite**: 30 tables need two new columns plus a PK change. **The known 80.98% overwrite is the smaller half of this.**

Also: `tf_messages_service` and `tf_messages` share key space. Spec §4 line ~94 claims *"duplicates impossible due to disjoint id spaces guaranteed by Telegram"* — that guarantee does not exist. §7 line ~146 states the blanket `(account_id, id)` rule. **The spec asserts a property of Telegram that is false.**

### 🔴 2 — `tf_dialog_filters_{pinned,include,exclude}_peers`: **LIVE**, ordinal over an unordered SET (new)

3 tables, `primary(['account_id','id','position'])` (`:228,242,256`). TL `:1367`:
```
dialogFilter#aa472651 flags:# … id:int title:TextWithEntities … pinned_peers:Vector<InputPeer> include_peers:Vector<InputPeer> exclude_peers:Vector<InputPeer> = DialogFilter;
```
The columns **do** store the peer (`constructor`, `chat_id`, `user_id`, `channel_id`, `access_hash`, `msg_id`) — and the PK **ignores them**, keying on a slot ordinal instead. `include_peers` is a set. `messages.editPeerFilters` rewriting the vector in a different order silently reassigns each row's peer: peer A's `access_hash` is overwritten with peer B's, in place, no error, no clue. Live via `updateDialogFilter` (catalog source 12). Correct key is `(account_id, filter_id, peer_type, peer_id)`.

Bonus: the flattened `InputPeer` child has **no `peer_type` column** — the discriminator is inferred from which of `chat_id`/`user_id`/`channel_id` is non-zero.

### 🔴 3 — `tf_todo_lists{,_title,_list}`: **LIVE** (new)

`primary(['account_id','todo_list_id'])`. TL `:2067`:
```
todoList#49b92a26 flags:# others_can_append:flags.0?true … title:TextWithEntities list:Vector<TodoItem> = TodoList;
```
**`TodoList` has no id field at all.** `todo_list_id` is *also* a fabricated surrogate (resolver rule 4 — catalog `base[0]` is `title`). It is reached via `messageMediaToDo#8a53b014 todo:TodoList` (`:141`), so the id is a **per-dialog counter** — two chats both have todo list 1. **Live:** resolver path `tf_stars_transactions > tf_stars_transactions_extended_media > tf_todo_lists`, and `payments.getStarsStatus` **is** in `MirrorResultPolicy::DEFAULT_METHODS:85`. `tf_todo_items` (`:144`) has the same latent defect, scoped to its TodoList.

### 🟠 4 — `tf_channel_participants` + 6 children: **LIVE**, key names a column TL does not carry (new)

`primary(['account_id','channel_id','user_id'])` with `user_id` **NOT NULL and un-defaulted**. But TL `:770-771`:
```
channelParticipantBanned#d5f0ad91 flags:# left:flags.0?true peer:Peer kicked_by:long date:int banned_rights:ChatBannedRights rank:flags.2?string = ChannelParticipant;
channelParticipantLeft#1b03f006 peer:Peer = ChannelParticipant;
```
Two of six constructors carry **only `peer:Peer`**. The writer must synthesize `user_id`, and for `peerChat` that means **writing a chat id into a column named `user_id`**. A banned legacy chat whose `chat_id` happens to equal some user's `id` lands on an indistinguishable row. Live via `updateChannelParticipant`. The 6 children are sound (1:1, child key == parent key).

### 🟠 5 — `tf_bot_infos` + 13 children: synthetic `id`, and the repo *has* the right key in a child table (new)

TL `:697` — **`BotInfo` has no `id`**:
```
botInfo#4d8a0299 flags:# has_preview_medias:flags.6?true user_id:flags.0?long description:flags.1?string … commands:flags.2?Vector<BotCommand> … = BotInfo;
```
`create_tf_bots_tables.php:189` declares `tf_bot_infos(id)` with `primary(['account_id','id'])` — then puts the **real** identity in a separate child, `tf_bot_infos_user_id` (`:215`). 14 tables inherit the invention. (`tf_bot_apps` is fine — `botApp#95fcd1d6 … id:long`, `:1685`.)

### 🟠 6 — `tf_bot_inline_results.id` is `bigInteger`; TL says `id:string` (new, type defect)

TL `:816`: `botInlineResult#11965f3a flags:# id:string type:string …`. A bot inline result with a non-numeric id cannot be stored — coerced to 0, then everything collides.

### 🟡 7 — `tf_admin_log_events` + `_action`: severe, latent (new — and the TL *refutes* the key)

`primary(['account_id','id'])`, and the table has **no `channel_id` column at all**. TL `:1116`:
```
channelAdminLogEvent#1fad68cd id:long date:int user_id:long action:ChannelAdminLogEventAction = ChannelAdminLogEvent;
```
Neither the ctor **nor** its container `channels.adminLogResults#ed8af74d` (`:1118`) carries a chat id — the chat is only a request parameter of `channels.getAdminLog`. So the id must be per-chat sequential, and the missing scope is *absent*, not misplaced: **no rewrite of the existing key can recover it.** Latent only because `channels.getAdminLog` is **not** in `DEFAULT_METHODS` (`:80-89`). A one-line policy admission detonates it.

### 🟡 8 — `tf_forum_topics`: severe, latent (new)

`primary(['account_id','id'])`, columns `account_id, id, constructor`. **No `channel_id`.** TL `:1645`: `forumTopic#fcdad815 … id:int date:int peer:Peer …` — `peer` is the **topic author** (redundant with the same ctor's `from_id:Peer`), not the forum. Its `read_inbox_max_id`/`top_message` are per-dialog counters, i.e. a dialog living inside a channel. Two channels both have topic id 1.

### 🟡 9–10 — `tf_update_differences` (+4) and `tf_channel_updates` (+3): positional keys with no producer

`(account_id, position)` — no chat, no pts, no seq, no date. `position` is a **purely local ordinal** (`MirrorFactDecomposer.php:291` `foreach ($items as $position => $item)`), never a wire value. TL `:477-480` / `:759-761` carry `date`+`seq` / `pts`, but inconsistently across constructors, so no uniform key exists. Both are **absent from the 36-entry catalog with no writer** — a writer would store only the *latest* diff and destroy history. Latent.

### 🟡 11 — `tf_dialogs_folder` is keyed on the wrong entity (new, latent)

`primary(['account_id','peer_type','peer_id'])` — but it mirrors `Folder`, whose id is **account-global** (`folder#ff544e65 … id:int title:string`, `:1307`). One folder → N rows, each overwriting the others' `title`. Latent: unreachable (catalog omits the `folder` child), and `tf_folders` is already correctly keyed at `(account_id, id)`.

### 🟡 12 — dead DDL / missing DDL, the message subtree is broken **both** ways

- `tf_messages_media` and `tf_messages_service_action` have the **correct** key (`(account_id, id)`; Media/Action are 1:1 fields — `media:flags.9?MessageMedia`, `action:MessageAction`, `:121-122`) but the resolver emits **401** table names and neither is among them. **Every message's media and every service message's action is mirrored nowhere.**
- Conversely **40+ resolver-generated child names have no shipped `Schema::create`** (`tf_messages_reactions_results`, `_recent_reactions`, `_top_reactors`, `tf_messages_rich_message_blocks*` ×13, `tf_messages_reply_markup_rows_buttons_style`, …). Naming rule `MirrorTableResolver.php:312`. `MirrorFactWriter.php:286-296` deliberately does **not** filter these, and `"no such table"` matches none of its classification arms → rethrows. The gates iterate **catalog tables only**, which is exactly the blind spot.

### ⚪ 13 — the 6 fabricated `*_id` tables: silent data loss, **not** corruption (good news)

`tf_message_entities`, `tf_message_actions`, `tf_message_actions_users`, `tf_message_medias`, `tf_message_medias_ttl_seconds`, `tf_reactions`. All 6 key on a column Telegram never sends — `MessageEntity` has **no id in 25/25 constructors** (all are `offset:int length:int`, `:729`/`:731`), `MessageAction` in 0/67, `MessageMedia` in none, `Reaction` in 0/4.

But `MirrorFactWriter::placeRow()` (`:548-553`) refuses to fabricate:
> `row cannot cover its primary key(...) — row skipped, not stored under a fabricated key`

That safety is load-bearing *only* because those 6 columns ship with **no DDL default** — otherwise they'd collapse to `(account_id, 0)`. So: **unreported data loss, loudly flagged as a clue.** The repo already pins this correctly in `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:123-127` (`UNPLACEABLE_KEY_TABLES`) — that test is right and should not be "fixed".

Also worth fixing while in there: `reactionCustomEmoji.document_id` is the only real numeric id in `Reaction`, and `reactionEmoji.emoticon` is a **string** the DDL stores as `bigInteger` — both are dropped, not just unkeyed. `Reaction`'s real identity is **tagged**: `(account_id, emoticon)` for one arm, `(account_id, document_id)` for the other.

---

## 4. VERIFIED CORRECT

| Tables | Rule satisfied |
|---|---|
| `tf_users`, `tf_chats`, `tf_channels` (`:88,:101,:104`) | TL `id:long`, globally unique — no scope needed |
| `tf_documents`, `tf_photos`, `tf_web_pages` (`:538,:216,:653`) | TL `id:long` global; `Photo`/`Document`/`WebPage` ids are server-assigned monotonic |
| `tf_sticker_sets` (+4 children), `tf_bot_apps` (+2), `tf_folders`, `tf_wallpapers`, `tf_themes`, `tf_encrypted_chats`, `tf_group_calls`, `tf_phone_calls` | TL `id:long` global (`:690`, `:1685`) |
| **`tf_dialogs` + 5 children, `tf_saved_dialogs`** (8) | `(account_id, peer_type, peer_id)` — `dialog#fc89f7f3` / `dialogFolder#71bd134c` / `savedDialog#bd87cb6c` have **no id at all**; the peer *is* the identity, and `peer_type` disambiguates the namespace (`:73-75`) |
| **No table anywhere keys on a bare `peer_id`** | every `peer_id` column in the DDL is paired with a sibling type column — **clean negative** |
| `tf_users_usernames`, `tf_channels_usernames` | parent id is global; a username string has no intrinsic identity, so the slot ordinal is the only available key |
| `tf_quick_replies` | `quickReply#697102b shortcut_id:int` — account-global server counter, no peer scope exists |
| `tf_business_chat_links` + `_title` | `link` is present, required, globally-unique; the catalog's one explicit `"key":["link"]` |
| `tf_story_items` | `storyItem#16a4b93c … id:int` server-global; `from_id:flags.18?Peer` is an optional **author** ref, not a container — and `updateStory` delivers a bare story |
| `tf_saved_star_gifts*`, `tf_stars_transactions*` (+~40) | `_msg_id` names the **fact**, not the identity — standard 1:1 fact-child. Parent ids are `StarGift.id` (long) and `starsTransaction.id` (**string**, opaque server handle) — both global. **My hypothesis here was inverted; these are correct.** |
| `tf_channel_participants` 6 children | 1:1 facts, child key == parent key |
| 18 of the 21 `(account_id,id,position)` children | parents (`tf_documents`/`tf_photos`/`tf_users`/`tf_channels`/`tf_themes`/`tf_sticker_sets`/`tf_bot_infos`/`tf_dialog_filters`) are globally keyed; `position` is a deterministic array index and **is** the identity for an ordered vector |
| `tf_messages_entities` | `(account_id, message.id, ordinal)` — **the one defensible message-family key.** Not a surrogate |
| `tf_store_buckets/_objects/_media` | **local namespace, not a Telegram mirror** — `bucket` ∈ `store\|data\|backup` maps 1:1 to a `channel_id`; the scope test does not apply |
| `telegram_accounts`, `telegram_apps`, `tf_accounts`, `tf_backfill_cursors`, `tf_store_backup_runs`, `tg_update_routing`, `tf_update_state` | local/app tables; surrogate `id()` + a UNIQUE index that is exactly the writer key. Correct |

**~200 tables verified correct.** The `(account_id, id)` shape is right far more often than it is wrong — the defect is concentrated, not systemic.

---

## 5. WRITER-vs-DDL — 2 real disagreements out of ~240 tables

**Structurally, this class is nearly empty.** `MirrorFactWriter` derives its write key from the **live DDL** (`MirrorFactWriter.php:567-588` → `getSchemaBuilder()->getIndexes()`, take `primary === true`), then `updateOrInsert($key, $row)` at `:555`. **~230 catalog-driven mirror tables agree by construction** — they cannot disagree.

Only 9 hardcoded call sites can. Two matter:

- **`tl_route_*` — a live writer with ZERO DDL.** `RouteIdempotency.php:46-50` names its migration `2026_08_28_000013_create_tf_routes_table.php`. That file does not exist (earliest migration is `2026_09_08_000100`); no committed migration contains `tl_route_`. Its only producer, `MigrationGenerator`, has no caller outside its own test. Retired on the ingest path (`UpdateIngestor.php:291-302`), but `mark()` is public and would raise "no such table" with no migration to fix it.
- **`tl_user_bindings` — the writer's identity contains NULL.** `2026_09_08_000100:29-33`: `account_id` is **nullable** with `unique(['tl_user_id','account_id'])`. `TlUserBinding.php:218-224` writes `'account_id' => $accountId` where it may be null; `:179` reads `where('account_id', null)` as an identity match. MySQL/PostgreSQL/SQLite all treat NULLs as distinct in a unique index (INFERRED — no DB touched), so the constraint is a **no-op for exactly the rows the writer creates**. This is the **identity/authentication** path, and `ensureBinding()` is check-then-insert with no lock.

**Refuted — clean negatives:** `tf_update_routing` vs `tg_update_routing` are **not** duplicates (mirror fact vs local behaviour rule; the `tg_`/`tf_` prefix is the repo's own convention). `tf_message_search`'s `token` is **not** ephemeral — it is the message's own indexed word, delete-then-insert keyed on `(account_id, id)` (`MessageSearchIndexer.php:296-314`); the PK column order is a deliberate **search-path** choice (`:41-48`). `tf_messages_reactions` is **right for the table as shipped** (1:1 non-positioned child). All 23 `tf_updates*` tables agree, including the 4-column `tf_updates_messages` — **the strongest internal evidence that the convention is understood and simply not applied to the message surface.**

---

## 6. `position` / `offset`-SCOPED CHILDREN

`position` is computed at `MirrorFactDecomposer.php:291` — `foreach ($items as $position => $item)` — the **PHP array index**, written into the PK column at `:347-350`. It is never a wire value.

**Stable across re-ingest of unchanged data (MEASURED: same `Message` → byte-identical vectors). NOT stable across a server-side reorder, and NOT detected on a partial overwrite** — an upsert at slot 0 carrying a different element replaces the previous row in place, because the PK is `(account_id, id, position)` and nothing sees the swap.

- **Correct use** — genuinely *ordered* vectors: entities, markup rows, photo/document thumbs, usernames. A position **is** the identity here.
- **Wrong use** — *sets*: `tf_dialog_filters_{pinned,include,exclude}_peers` (defect #2 above). This is the one place the ordered-vector assumption is applied to an unordered collection.
- **Type drift, no gate covers it:** the resolver emits `position` as `TINYINT` (`MirrorTableResolver.php:391`) while the migration declares `integer` (`200011:25`). A message with **>127 entities overflows**. `MirrorResolverKeyMatchesShippedDdlTest` compares key column **names** only, so nothing catches it.
- **Amplifier:** `tf_messages_entities`, `tf_messages_reply_markup_rows`, `tf_messages_restriction_reason` inherit `id` from `tf_messages` — already collapsed across chats before `position` is even considered.

**Zero-regex:** no fix here needs `preg_*`. The relevant files are `src/Schema/Mirror/**` and `src/Laravel/Migrations/**`, both in the allow-list; `src/Core/*` and `src/Teleframe/*` are untouched.

---

## 7. MINE THIS — the repo already knows the right answer

`src/Schema/Generator/MigrationGenerator.php:186,196`, for `tf_messages`:
```php
$table->primary('id');
$table->unique(['peer_id', 'message_id', 'account_id'], 'ux_tf_messages_scope');
```
Per-peer, not per-account. **The only place in the repo that states the correct message identity** — and it is disabled (`tests/Schema/ShipDialGoldenTest.php:9-14`: *"i dont want the auto generation any more"*). It is diagnostic gold for the fix lane.

---

### Two things to fix before the message family

1. **`MirrorTableResolver::deriveKeyColumns()` is the single root cause.** Patching 40 migrations' PKs without fixing rule 1 means the next regeneration re-introduces the defect. Any real fix lands there plus `MirrorCatalog` — a `scoped_by` field on catalog entries, the way `tf_business_chat_links`'s explicit `"key":["link"]` already escapes the heuristic.
2. **The spec is the second source.** §4:94 and §7:146 assert a Telegram guarantee that does not exist. Any conforming implementation will keep re-deriving these keys until the spec text changes.

**One decision for you, with my recommendation:** the `position` column is `TINYINT` in the resolver and `integer` in the DDL. Fix the resolver to `integer` (recommend — one line, keeps the DDL and its tests valid, and 127 entities is reachable in a forwarded post) rather than widening the migration.
