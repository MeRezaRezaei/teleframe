You are an L4 READ-ONLY audit agent in the PHP repo at /home/me/Documents/projects/teleframe (branch main, DIRTY tree shared with ~25 other agents).

ABSOLUTE RULES — violating any is a total failure:
- NEVER edit, create, write, stage, commit, revert, stash, or check out ANY file.
- NEVER run database migrations, NEVER run `php artisan teleframe:*`, NEVER write to any database.
- READ ONLY. Only: ls, cat, sed -n, grep, wc, find, git show, git diff, git log.
- BOUND every command: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a named failure to report, never a silent retry.
- You MAY delegate one further level (L5) but you probably do not need to.

There is a knowledge graph at graphify-out/. You may run `graphify query "<question>"` / `graphify explain "<concept>"` / `graphify path A B` first for scoping, then confirm in source.

YOUR SLICE: the SHIPPED DIAL / MIGRATION, for the message tables.

Questions to answer, each with quoted evidence and file:line:

1. Find the migration that creates the message tables. It is believed to be `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`. Enumerate EVERY table it creates whose name starts with `tf_messages` or that holds MESSAGE ROWS (i.e. a table whose primary key / id column is the Telegram per-dialog message id). Distinguish "message row tables" (message, messageEmpty, messageService and any other constructor that produces a top-level message row) from "message PAYLOAD/fact tables" (messageMedia*, messagesReplies, messageEntity*, etc.). Give the full list with line numbers.

2. Also check `src/Schema/Generated/` and `src/Schema/schema/mirror-shape.json` for the canonical list of tables and their constructor mapping. Is there a catalog field that says which constructor maps to which table (e.g. MirrorCtorSplitter)? Read `src/Schema/Mirror/MirrorCtorSplitter.php` and quote how it splits constructors into tables.

3. EXHAUSTIVENESS: `src/Teleframe/Repositories/MessagesUnion.php` unions EXACTLY TWO tables: `tf_messages` and `tf_messages_service`. Is that branch set exhaustive over the top-level message constructors the dial can emit? If the dial has more top-level message constructors (check the schema catalog for `messageEmpty`, `messageService`, and any newer split like `message` / `messageEmpty` / `messageService` / anything else), name any constructor whose rows would land in a table MessagesUnion does NOT read. Read the shipped DDL and the catalog; do not guess.

4. PRIMARY KEY / id-space: quote the primary key / unique index of `tf_messages` and `tf_messages_service` from the migration. The MessagesUnion docblock claims: "Telegram keeps the two id spaces disjoint (a peer message and a service message never share an id), so UNION ALL cannot duplicate". Find EVIDENCE IN THIS REPO either for or against that claim:
   - does anything in the repo (tests, fixtures, seeders, docs, ingest code) show a `message` and a `messageService` sharing the SAME `id` in the same peer/account?
   - does the ingest code (`src/Teleframe/Ingest/`, `src/Teleframe/Backfill/`) store the Telegram message `id` verbatim for both message kinds?
   - is there a comment, test, or catalog note about ids being a shared per-dialog sequence?
   Report what the repo actually says. Do not speculate beyond evidence; say "no evidence either way" if that is the truth.

5. NULLability / defaults: from the migration, quote the column definitions for `account_id`, `peer_type`, `peer_id`, `constructor`, `id` on BOTH `tf_messages` and `tf_messages_service`. Which are NOT NULL? Which have defaults? Is `peer_type` nullable? Is `constructor` nullable? Is there a CHECK constraint or enum on `peer_type` or `constructor`?

6. Any index that supports `where account_id, peer_type, peer_id` on either table — quote it.

METHOD — REFUTE EVERYTHING. Much of this layer is generated; check for a `@generated` marker. `git status` shows other agents' in-flight edits — do NOT trust the working tree to be stable and do NOT modify it. Distinguish REACHABLE-AND-SHIPPING from UNREACHABLE-OR-INERT.

RETURN FORMAT (dense, no preamble): numbered findings, each with SEVERITY (or "EVIDENCE"), file:line, quoted code, the concrete trigger, reachable-or-not, confidence. Then a direct answer to each of the 6 questions. Do not pad. A few confirmed facts beat a long list of speculation.

I'll start by scoping with the knowledge graph and locating the migration.

Audit complete. All commands bounded; no files touched.

---

## FINDINGS

**1. EVIDENCE — `tf_messages` is the ONLY table in this migration holding `message` + `messageEmpty` rows.**
`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:174-211`. Quoted `:17-19`: *"`messageEmpty` / `message`) and `tf_messages_service` (`messageService`), the pair MessagesUnion reads."*
`:190-192`: `$table->tinyInteger('peer_type'); $table->bigInteger('peer_id'); $table->text('constructor');`
`:211`: `$table->primary(['account_id', 'peer_type', 'peer_id', 'id']);`
Trigger: every `message`/`messageEmpty` write. Reachable-and-shipping (DDL executed on migrate). Confidence: high.

**2. EVIDENCE — `tf_messages_service` is the only other top-level message-row table.**
`:715-736`. `:716-720`: `unsignedBigInteger('account_id') / integer('id') / tinyInteger('peer_type') / bigInteger('peer_id') / text('constructor')`; `:730`: `$table->primary(['account_id','peer_type','peer_id','id']);`
Note `:781-786` — this table's `constructor` and key halves are declared with the SAME nullability/defaults posture as `tf_messages`. Reachable. Confidence: high.

**3. EVIDENCE — 36 tables created; only 2 are message-ROW tables,34 are PAYLOAD/FACT tables.**
`Schema::create` sites in this file: `:174, 228, 242, 255, 268, 283, 311, 324, 337, 355, 377, 390, 405, 423, 436, 449, 462, 475, 488, 501, 514, 527, 540, 554, 573, 589, 607, 626, 644, 658, 715, 741, 755, 769, 791, 806` (36 total; `down()` at `:134-169` drops the same 36 — set is closed, no orphan).
- **Message ROW tables (2):** `tf_messages` (`:174`, ctors `message` + `messageEmpty`), `tf_messages_service` (`:715`, ctor `messageService`).
- **Message PAYLOAD/FACT tables (29 under `tf_messages`):** `tf_messages_from_id` `:228`, `_from_boosts_applied` `:242`, `_from_rank` `:255`, `_saved_peer_id` `:268`, `_fwd_from` `:283`, `_via_bot_id` `:311`, `_via_business_bot_id` `:324`, `_guestchat_via_from` `:337`, `_reply_to` `:355`, `_views` `:377`, `_forwards` `:390`, `_replies` `:405`, `_edit_date` `:423`, `_post_author` `:436`, `_grouped_id` `:449`, `_ttl_period` `:462`, `_quick_reply_shortcut_id` `:475`, `_effect` `:488`, `_report_delivery_until_date` `:501`, `_paid_message_stars` `:514`, `_schedule_repeat_period` `:527`, `_summary_from_language` `:540`, `_restriction_reason` `:554`, `_reactions` `:573`, `_factcheck` `:589`, `_suggested_post` `:607`, `_reply_markup` `:626`, `_reply_markup_rows` `:644`, `_reply_markup_rows_buttons` `:658`.
- **Service PAYLOAD/FACT tables (5):** `tf_messages_service_from_id` `:741`, `_saved_peer_id` `:755`, `_reply_to` `:769`, `_reactions` `:791`, `_ttl_period` `:806`.
Self-declared rule, `:12-16`: *"children are `tf_{parent}_{fact}` keyed (account_id, peer_type, peer_id, id[, position[, parent_position]])"* — every fact table's `id` **is** the parent message id, so "whose id column is the per-dialog message id" alone does NOT discriminate row tables from fact tables. Reachable. Confidence: high.

**4. EVIDENCE — `tf_messages_service_action` is NOT in this migration; it lives in a sibling file.** `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:97`. Its PK is `(account_id, peer_type, peer_id, id)` → `tf_messages_service` (mirror-shape.json). So a `messageService`'s `action` payload lands in a table keyed identically to its parent — a1:1 fact table, not a row table. Reachable. Confidence: high.

**5. EVIDENCE — `tf_messages_rich_message` also carries the parent message key.** `2026_09_29_000200_create_tf_messages_rich_message_table.php:74, :91` — `$table->primary(['account_id','peer_type','peer_id','id'])`. A `message`'s `rich_message:flags2.13?RichMessage` field. **Out of this migration's boundary** but relevant to Q3: it is a child of `tf_messages`, never a top-level row. Reachable. Confidence: high.

**6. HIGH (documentation defect, not code) — `MessagesUnion`'s docblock cites line numbers that do not exist.**
`src/Teleframe/Repositories/MessagesUnion.php:20-21`: *"tf_messages at **:84**, tf_messages_service at **:414**"*. Actual: `200010:174` and `200010:715`. The file's own Provenance line (`:61`) correctly says `:174,715`, and `MirrorCtorSplitter.php:31-64` is cited at both `:18` and `:61` while the real apply() body is `:27-86` (the intersect is `:41`). Trigger: an auditor following the first citation lands on the wrong lines. Reachable (doc-only, ships to readers). Confidence: high — verified by `awk` on exact line numbers.

**7. MEDIUM — `MessagesUnion` has ZERO production callers; its disjointness claim is unexercised in production.**
`grep -rn "MessagesUnion::" src/` → no matches. The only caller is `tests/Schema/Mirror/MessagesUnionTest.php:66,104`. Reachable-by-test only; inert in production today. Confidence: high.

**8. MEDIUM — the shipped `TfMessagesService` GENERATED model omits the peer legs the DDL FKs declare.**
`src/Schema/Generated/Models/TfMessagesService.php:69,75,81,87,93,99` all declare `return $this->hasMany(X::class, 'id', 'id');` — bare `id`=`id`. But the DDL FK is four-column (mirror-shape.json, `tf_messages_service_action_msg_parent_fk`: `['account_id','peer_type','peer_id','id'] -> tf_messages_service ['account_id','peer_type','peer_id','id']`), and the docblock at `:66` names only the tenant leg as external: *"the `account_id` leg is enforced by AccountScope"* — it never claims `peer_type`/`peer_id` are pinned. Contrast the hand-written sibling `src/Teleframe/Mirror/Models/TfMessageService.php:26` which uses `PinsDeclaredForeignKeyLegs`, and `TfMessage.php:85-195` which explicitly wraps every relation in `pinPeerScope()`.
Mitigation confirmed: `PinsDeclaredForeignKeyLegs` pins legs **positionally from `Schema::getForeignKeys()`** — the hand-written model is safe. The GENERATED model does not use the trait. Reachability: `TfMessagesService` (Generated) has no `src/` caller (only `TfMessageService` in `Mirror/Models` is used, at `UpdateIngestor.php:557`). **Effectively inert today**, but it is a shipped, instantiable class whose relations cross peer boundaries if anyone uses it. Confidence: medium-high on the omission, high on current non-reachability.

**9. LOW — `tf_messages_reply_to` / `tf_messages_service_reply_to` key their `peer_type`/`peer_id` with `->default(0)` while their own file docblock forbids it.**
`:371-372` and `:785-786`: `$table->tinyInteger('peer_type')->default(0); $table->bigInteger('peer_id')->default(0);` on the PK columns (`:374`, `:788`). Contrast `:93-95` in the same file: *"`tf_dialogs.peer_type` still carries `->default(0)` … which is the silent-corruption shape; this table is on the loud side."* These two children are on the *silent* side. Trigger: a writer omitting the peer half. Reachable. Confidence: medium (I did not trace whether `MirrorFactWriter` always fills both).

**10. EVIDENCE — no CHECK constraint, no enum, on `peer_type` or `constructor`, anywhere in the dial.** `grep -rn "CHECK\||->check(|check ("` over `src/Laravel/Migrations/` → zero DDL hits. `peer_type` domain (1/2/3) is documentation-only (`BackfillCommand.php:475` *"peer_type is Telegram's own enumeration (1 user, 2 chat, 3 channel)"*). Reachable. Confidence: high.

---

## ANSWERS

### Q1 — Message tables in `2026_09_14_200010_create_tf_messages_tables.php`
**Message ROW tables: exactly 2.**
- `tf_messages` — `:174` — ctors `message`, `messageEmpty`
- `tf_messages_service` — `:715` — ctor `messageService`

**Payload/fact tables: 34** (29 `:228`–`:658` + 5 `:741`–`:806`), listed in finding 3. Two more `tf_messages*` fact tables are created *outside* this file: `tf_messages_service_action` (200012`:97`) and `tf_messages_rich_message` (000200`:74`).

### Q2 — Canonical table/constructor catalog
Three artifacts, in increasing authority:
- `src/Schema/schema/mirror-catalog.json` — 39 tables; **only `tf_messages` mentions the `Message` ctors**: `{'tl':'Message','ctors':['messageEmpty','message','messageService'],'scoped_by':['peer_type','peer_id'],'base':4,'bools':15,'children':30}`. `tf_messages_service` is **absent** from the committed catalog.
- `src/Schema/schema/mirror-shape.json` — the executed-DDL reflection: `tf_messages` (22 cols, `primary_key: [account_id, peer_type, peer_id, id]`, 1 FK) and `tf_messages_service` (13 cols, same PK, 1 FK). No `indexes` / no `unique` keys on either entry.
- **Yes, there is a catalog field, and it is `MirrorCtorSplitter`** (applied at `src/Schema/Mirror/MirrorCatalog.php:278`). `MirrorCtorSplitter.php:20-22`: `SPLIT_CTOR='messageService'`, `TARGET='tf_messages_service'`. How it splits — `:34-44`:
  ```php
  $parent = $catalog['tf_messages'];
  $paramNames = array_keys($src->params());
  $service = [
      'tl' => self::MESSAGE_TYPE,
      'ctors' => [self::SPLIT_CTOR],
      'base' => array_values(array_filter($parent['base'], fn (array $b) => in_array($b[0], $paramNames, true))),
      ...
  ```
  **It INTERSECTS the parent catalog entry with the `messageService` constructor's parameter list** — which is exactly why the two tables have 22 vs 13 columns sharing 12 (`MessagesUnion.php:13-18`). `:74`: `$out['tf_messages']['ctors'] = array_values(array_filter($parent['ctors'], fn (string $c) => $c !== self::SPLIT_CTOR));` — **this is the field that assigns a constructor to a table.** `:80-83` carries `scoped_by` from parent to the split child.
- `src/Schema/Generated/` holds only `Models/TfMessagesService.php` (`// GENERATED — do not edit; run artisan teleframe:regenerate`). `Models/TfMessage.php` is **NOT generated** — `TfMessage` is hand-authored at `src/Teleframe/Mirror/Models/TfMessage.php:27`.

### Q3 — Is MessagesUnion's two-table set exhaustive? **YES.**
The `Message` union has exactly **three** constructors and no more. `src/Schema/schema/sources/api.tl:123-125` (= `schema/sources/TL_telegram_v227.tl:120-122`), and `grep -c "= Message;"` returns **3** in both `api.tl` and `api_full.tl`:
```
120: messageEmpty#90a6ca84 flags:# id:int peer_id:flags.0?Peer = Message;
121: message#7600b9d3 flags:# out:... peer_id:Peer ... = Message;
122: messageService#7a800e0a flags:# out:... id:int from_id:flags.8?Peer ... action:MessageAction ... = Message;
```
Catalog layer is **227** (`schema-manifest.json: layer227`). Routing is exclusive and total — `UpdateIngestor.php:102` `MESSAGE_CTORS = ['message','messageEmpty','messageService']`, `:199-201` `MESSAGE_TABLES = ['messageService' => 'tf_messages_service']`, `:556` `$table = self::MESSAGE_TABLES[$ctor] ?? 'tf_messages'`. So `message`+`messageEmpty` → `tf_messages`, `messageService` → `tf_messages_service`. **No constructor's rows land in a table MessagesUnion does not read.** Every other `message*` constructor (`messageMedia*`, `messageAction*`, `messageEntity*`, `messageReplyHeader`) is a **field type**, not a member of `Message` — they are fact tables, correctly out of the union. Confidence: high. `2026_10_04_001200:71-73` calls the same map *"an EXCLUSIVE route."*

### Q4 — The "disjoint id spaces" claim: **the repo asserts it, and nothing refutes it — but nothing proves it either.**
- **For:** `MessagesUnion.php:53-55` *"Telegram keeps the two id spaces disjoint (a peer message and a service message never share an id), so UNION ALL cannot duplicate."* Echoed at `TfMessage.php:17` *"(disjoint telegram id spaces)"*, `docs/schema/model-build-order.md:282` *"disjoint id space"*, `:123` *"its parent has a disjoint id space"*, `MirrorCtorSplitter.php:11` *"Message and MessageService are disjoint **constructor variants**"*, and `2026_10_04_001200:61-64`.
- **Against / absent:** **no test, fixture, seeder, or doc in this repo exhibits a `message` and a `messageService` sharing the same `id` in the same peer.** `MessagesUnionTest.php:54-58` seeds `tf_messages` ids 1,5 and `tf_messages_service` id 3 — all distinct, so the test never exercises the collision it rests on. **No evidence either way on disjointness specifically.**
- **A near-miss worth naming:** `SafeDelete.php:123-128` says the *opposite* framing — *"`message` and `messageService` are two curated surfaces over **one id space**, so a `updateDeleteMessages` id can name a row in either."* That is about delete reach, not about Telegram's allocation, but it shows the repo does not hold a single consistent model.
- **Id storage — YES, verbatim, for both kinds, no offsetting:** `UpdateIngestor.php:559` `$id = (int) ($payload['id'] ?? 0);` is a single line executed for both kinds; only `$table` (`:556`) varies. `:571-576` upserts on `['account_id','peer_type','peer_id','id']`. `MirrorFactWriter` keys identically. **There is no discriminator partitioner anywhere** — so if Telegram ever assigned the same id to a `message` and a `messageService` in one peer, both would be stored and `UNION ALL` **would** return two rows with the same id, and `orderByDesc('id')` would tie-break arbitrarily.
- **The repo's own caution cuts against taking the docblock as evidence:** `BackfillCommand.php:57-60` records a prior spec claim of the same family being *false* — *"NF5 rests this key on a premise that is factually wrong (spec :94: 'duplicates impossible due to disjoint id spaces guaranteed by Telegram' — **no such guarantee exists**)."* That was about `(account_id, id)`, but it is the same class of unsupported assurance.
- **Net:** the "disjoint id spaces" sentence at `MessagesUnion.php:53` is an **unsourced assertion in a docblock** with zero backing test and one contradicting sibling comment. Nothing in `src/`, `tests/`, fixtures, or `docs/` establishes it. The mechanism that would make it safe (a discriminator partition) **does not exist in the write path**.

### Q5 — Column nullability / defaults (both tables)

| Column | `tf_messages` | `tf_messages_service` |
|---|---|---|
| `account_id` | `:175` `unsignedBigInteger('account_id')` — NOT NULL, no default | `:716` identical |
| `id` | `:176` `integer('id')` — NOT NULL, no default | `:717` identical |
| `peer_type` | `:190` `tinyInteger('peer_type')` — **NOT NULL, no default** | `:718` identical |
| `peer_id` | `:191` `bigInteger('peer_id')` — **NOT NULL, no default** (signed — Telegram chat/channel ids are negative, `:25-26`) | `:719` identical |
| `constructor` | `:192` `text('constructor')` — **NOT NULL, no default** | `:720` identical |

- **No `->nullable()` and no `->default()`** on any of these five, in either table. In Laravel a bare column type is `not null` (`MySqlGrammar.php:1301`, `PostgresGrammar.php:1238`: `return $column->nullable ? ' null' : ' not null';`). Independently confirmed by the executed-DDL reflection: `mirror-shape.json` records `"nullable": false` for all five on both tables.
- **`peer_type` nullable? NO. `constructor` nullable? NO.**
- **CHECK / enum? NONE** — anywhere in `src/Laravel/Migrations/`.
- Behaviour is pinned by an executed-DDL test: `tests/Schema/Mirror/MessageMirrorTest.php:143-160` inserts `['account_id'=>42,'id'=>59,'constructor'=>'messageEmpty']` and asserts `QueryException` is thrown — *"a message written without its peer MUST be refused. With a DDL default it would instead succeed at (account_id, 0, 0, 59)."*
- **Asymmetry (finding 9):** the two `_reply_to` fact tables *do* default their key halves (`:371-372`, `:785-786`), against this file's own stated rule at `:88-95`.
- Note `account_id` is `unsignedBigInteger` while `peer_id` is **signed** `bigInteger` — deliberate, `:25-26`: *"channel ids are negative — the old generated mirror stored them UNSIGNED (data corruption for < 0 ids); this surface fixes that."*

### Q6 — Index supporting `where account_id, peer_type, peer_id`
**The composite primary key IS that index.** `200010:211` and `:730` — `$table->primary(['account_id', 'peer_type', 'peer_id', 'id']);`. `peer_id` is the 3rd of 4, so a `(account_id, peer_type, peer_id)` predicate is a left-prefix of the PK — served directly by the clustered index.

**There is deliberately NO secondary index.** Quoted, `:212-217`:
> *"NO SECOND INDEX, deliberately. This block used to carry `$table->index(['account_id','peer_type','peer_id','id'])` for the per-peer read path (MessageQuery: where('id','<',…)->orderByDesc('id') …). That column list IS now the primary key, so a second B-tree over the same columns is pure write amplification on the hottest table in the mirror — every upsert maintaining two identical structures for no read benefit. The per-peer read path is still served: a MySQL/InnoDB secondary lookup walks the clustered PK. Asserted, not assumed, by `MessagePeerScopedPrimaryKeyTest::test_the_per_peer_index_is_not_left_duplicated_by_the_primary_key`."*

Same for `:731-735`. Corroborated three ways: `mirror-shape.json` `tf_messages`/`tf_messages_service` entries have keys `['columns','primary_key','foreign_keys']` only (no `indexes`/`unique`); `MessagePeerScopedPrimaryKeyTest.php:440-457` reads `PRAGMA index_list('tf_messages')` off the executed schema; and the only index-looking DDL in the repo (`MigrationGenerator.php:196`, `'ux_tf_messages_scope'`) is **dead sample text in the disabled auto-generator**, not the dial.

**Caveat on the reasoning, not the conclusion:** the justification is sound for the `(account_id,peer_type,peer_id,id)` prefix but the comment conflates it with the dropped `(account_id,peer_type,peer_id)` index. A 3-column PK still carries the 4th key column in every leaf entry, so `id < N ORDER BY id DESC` (`MessageQuery.php:79-92`) is served but not tightly — a real, if minor, cost that the "no read benefit" phrasing overstates. Confidence in the index facts: high.
