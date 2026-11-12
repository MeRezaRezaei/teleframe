Child level L2. Repo /home/me/Documents/projects/teleframe. **READ-ONLY → REPORT.** You may nest (depth 3, disjoint areas, read-only).

**You own NO files. Do not edit, commit, or push. `/tmp` probes only.**
**DELIVER INCREMENTALLY** — state each proven finding as soon as you have it; 4 lanes were
canceled mid-run this session and a read-only lane holding everything to the end has nothing to
show for it.

=== THE OPERATOR'S ORDER — your slice is RELATIONS and MODELS ===

> "it must have all the correct relations and models and migrations and analysis in the repo in
> advanced"

Other lanes cover primary KEYS and catalog COVERAGE. **You audit the RELATIONSHIP graph: are
Telegram's actual object relationships reproduced, with correct cardinality and correct targets?**

=== WHAT TO AUDIT ===

1. **The FK graph is real, not decorative.** Enumerate every
   `foreign([...], ...)->references(...)` in the 33 shipped migrations and check, for each:
   - does the referenced column list match the referenced table's PRIMARY KEY or a UNIQUE key?
     A FK pointing at a non-unique column is silently unenforced by MySQL.
   - does the referenced table EXIST at that point in migration order (or is `onDelete` cascade
     from a table created later)?
   - is the FK on a column the mirror actually POPULATES? A FK that can never be satisfied
     because the child is written before the parent is a defect — and in this codebase that is
     plausible, because the writer batches rows and the order within a page is not guaranteed.
   - `cascadeOnDelete` vs the actual deletion path — does the mirror ever delete? If not, the
     cascade is untested speculation.

2. **Cardinality: are 1:1 and 1:N children modelled correctly?** The design rule is "row
   existence = fact existence". For every child table, determine whether the design intends 1:1
   (then the key must be the parent's key — a second row is impossible) or 1:N (then the key
   must include a position/offset/index, and the writer must supply it). **Find any child whose
   key cannot distinguish two siblings** — that is a silent overwrite, the same class as the
   `tf_messages` key defect. Concretely check `tf_message_entities` (vector),
   `tf_message_medias` (vector), `tf_dialog_filters_title_entities`, and every
   `_photo`/`_rights`/`_usernames` style child.

3. **`peer_id` without `peer_type` is meaningless.** Telegram peer ids overlap across types — a
   user id and a chat id can both be `1`. Find every table that stores a bare `peer_id` with no
   `peer_type` alongside, and every table where `peer_type` exists but is NOT part of the key.
   Report the ones where that makes the row ambiguous.

4. **Models and accessors: do they match the DDL?** For each Eloquent model under
   `src/Laravel/Models/` that maps to a `tf_*` table: does its `$primaryKey`/`$keyType`/`casts`
   match the shipped DDL's actual PK and column types? A model declaring a different key than
   the migration is a defect — it is how a correct schema becomes an incorrect ORM.
   Report any mismatch between model declaration and DDL.

5. **Is the relationship analysis actually IN the repo, "in advanced", as ordered?** The
   operator expects the analysis to live in the repo. Find what documentation/analysis exists
   today (`docs/superpowers/specs/`, `docs/`, `AGENTS.md`, any generated model metadata) and
   judge honestly: does a competent engineer auditing this mirror today get a complete, accurate
   picture of its relations? **Name the specific gaps.** This is part of his order, so answer it
   directly rather than only hunting code defects.

=== HOW TO PROVE A FINDING (the whole job) ===

Per finding: quote the defect at `file:line`, state the SPECIFIC real Telegram data that fails
on it, and **demonstrate it** (a `/tmp` probe, e.g. build a schema with `ShippedStoreSchema`
(`tests/Store/ShippedStoreSchema.php`) on in-memory sqlite and show the FK does not enforce, or
the two siblings collide). State the blast radius.

**3–5 PROVEN findings beat 15 suspicions.** A clean negative is a real result — do not pad.

=== RULES ===
- **READ-ONLY. No DB writes. No `.env` content printed. No live Telegram. No live gate.**
- Do not edit/commit/push. `/tmp` only.
- Timeout syntax: `timeout -k 5 20 <cmd>` — duration right after the flags.
- Zero-regex: `src/Core/*`, `src/Teleframe/*` strictly zero-`preg_*`.
- Every claim marked MEASURED or INFERRED.

=== RETURN ===
1. FK graph findings, ranked by blast radius.
2. Child-cardinality / sibling-collision findings.
3. `peer_id`-without-`peer_type` ambiguities.
4. Model-vs-DDL mismatches.
5. **The repo-analysis gap, answered directly** — what is missing for the operator's order.

Lead with the worst.

I'll start by orienting in the repo, then fan out read-only probes.

FK migration and store DDL read. Now fanning out two read-only children for disjoint areas while I keep the FK core.

Two strong leads already. Reading the chain-bearing migrations.

Now the writer path — the FK-order hypothesis needs the actual write sequence.

Strong leads confirmed. Sweeping for the position-less vector children, then probing.

Heredoc mangled. Writing the probe properly.

120 FKs / 263 tables; 52 tables carry any FK. Now the two highest-value proofs: write order and delete path.

The author's own docblock states the mirror is fed out of order. That collides with the shipped FKs. Proving it.

Probes A and B proven. Fixing C/D and confirming the writer's actual behaviour on an FK violation.

Four findings proven. Collecting the two nested lanes.

Both children still working. Tightening the `peer_id`-without-`peer_type` finding while I wait.

The naive regex over-flagged. Narrowing to the genuine cases and verifying against the TL schema.

**Correction to my own hypothesis — and it's a clean negative worth reporting.** Layer 227 declares `inviter_id`/`promoted_by`/`kicked_by` as `long`, not `Peer`. The mirror is exactly right. Collecting the two lanes.

Model lane returned with 4 proven defects. Waiting on the docs lane.

Both lanes collected. One reconciliation count, then the report.

Both lanes terminal, nothing edited, repo untouched.

# RELATIONS & MODELS AUDIT — teleframe

All DDL facts below are **MEASURED by executing the shipped migrations** on in-memory sqlite via `tests/Store/ShippedStoreSchema.php` (24 files, apply order), then reflecting with `PRAGMA`. Probes: `/tmp/probe1..6.php`. Baseline: **263 tables (259 `tf_*`), 53 distinct FK constraints, 52 tables carry ≥1 FK, 211 carry ZERO.**

---

## 1. FK GRAPH — ranked by blast radius

### 🔴 F1 — WORST. Out-of-order child writes are **silently discarded**, and the repo documents that this feed order is normal. PROVEN.

This is the finding that answers the operator's order hardest: the mirror's stated purpose is *preventing loss*, and three shipped FKs make it drop facts.

The repo states the feed is out of order:

> `src/Teleframe/Ingest/SafeDelete.php:40-41` — "A mirror is fed out of order, so a child row may legitimately be written before its parent exists; promoting 38 of those to enforced FKs converts a tolerated out-of-order write into a hard raise on Postgres."

`2026_09_14_299999_create_tf_foreign_keys.php:65-98` then promotes exactly three of them anyway, with `cascadeOnDelete`.

The writer never re-orders, and silently swallows the violation:

> `src/Schema/Mirror/MirrorFactWriter.php:281` — `foreach ($rows as ['table' => $table, 'row' => $row])` — caller order, no sort.
> `MirrorFactWriter.php:332-333` — `if (str_contains($message,'FOREIGN KEY')…) { $fkClues[] = "…FK constraint failed…"; }` — **no rethrow, `inserted` not incremented** (`:328` is above the catch, `:350-353` confirms: "A row the mirror does not hold is a row the mirror does not hold").

MEASURED: no `usort`/`ksort`/`array_multisort` anywhere in `src/Schema/Mirror/`, `src/Teleframe/Ingest/`, or `MirrorIngesterFactory.php`.

The writer even names the fix and never applies it:

> `MirrorFactWriter.php:21-22` — "An ingest path that feeds a child before its parent triggers an FK clue; **re-ordering to parent-first fixes the path**."

**Demonstrated** (`/tmp/probe2.php`, `PRAGMA foreign_keys=ON`, real shipped DDL):

```
-- A1: messageMedia child arrives BEFORE its message parent --
   RESULT: child REFUSED -> SQLSTATE[23000] … FOREIGN KEY constraint failed
-- A2: MessageEntity vector child arrives BEFORE its parent --
   RESULT: child REFUSED -> FOREIGN KEY constraint failed
-- A3: replyMarkup BUTTON arrives before its parent ROW --
   RESULT: button REFUSED -> FOREIGN KEY constraint failed
```

**Specific real Telegram data that fails:** any `messages.getHistory` / `messages.getMessages` result where the `Message.media` (`messageMediaPhoto`), `Message.entities` (bold/italic/link entities), or `reply_markup` rows+buttons chunk arrives ahead of the message parent row — i.e. a re-delivery after a crash mid-batch, a `getDifference` slice, or a backfill page where a child object is re-sent without its parent. **The media, every entity, or every keyboard button is dropped, no exception is raised, and the watermark advances past them** because `inserted` was not counted. On sqlite this is invisible (`ShippedStoreSchema.php:56-58` leaves enforcement off) — which is exactly why the suite is green.

**Blast radius:** `tf_messages_media`, `tf_messages_entities`, `tf_messages_reply_markup_rows_buttons`. Silent, permanent, unrecoverable loss of message payloads. **This is the same failure class as the `tf_messages` PK defect the operator is already furious about — the same data, lost by a different mechanism.**

### 🟠 F2 — The entire 2026-09-29 gap domain (30+ tables) has **zero** FKs despite exact key-shape parent/child pairs, and orphans on parent delete. PROVEN.

Every curated domain cascades. The newer domain does not, even where the keys match perfectly.

**MEASURED** (`/tmp/probe2.php` B, `/tmp/probe4.php` G) — inserted real parent/child pairs, then deleted the parents:

```
tf_message_actions_users      -> tf_message_actions        FK columns declared: 0
tf_message_medias_ttl_seconds -> tf_message_medias         FK columns declared: 0
tf_saved_reaction_tags_title  -> tf_saved_reaction_tags    FK columns declared: 0
tf_dialog_filters_{title,title_entities,color,emoticon,pinned_peers,include_peers,exclude_peers}
                               -> tf_dialog_filters        FK columns declared: 0   (all 7)
tf_business_chat_links_{title,entities} -> tf_business_chat_links   FK columns declared: 0

after parent DELETE -> tf_message_actions_users      surviving orphan rows: 1
after parent DELETE -> tf_message_medias_ttl_seconds surviving orphan rows: 1
after parent DELETE -> tf_saved_reaction_tags_title  surviving orphan rows: 1
```

**Contrast, same schema, same probe:**
```
tf_folders_photo after parent DELETE: 0 rows => CASCADE WORKS here
tf_messages_reply_markup_rows_buttons after ROW delete: 0 rows => CASCADE WORKS
```

`2026_09_29_000100_create_tf_mirror_gap_tables.php` never calls `->foreign()` once. **Blast radius:** ~30 tables, every one a child of another table in the same file. Orphan rows are readable and joinable to nothing — the exact defect `SafeDelete.php:20-23` says it exists to prevent, in a domain `SafeDelete` does not cover (its list is `tf_messages*` only).

### 🟡 F3 — `tf_message_actions` cannot be attributed to a message. PROVEN.

```
tf_message_actions  [account_id, message_action_id, constructor, title]
tf_message_medias   [account_id, message_media_id, constructor, spoiler, live_photo]
tf_message_entities [account_id, message_entity_id, constructor, offset, length]
```

No `message_id`, no `msg_id`, no `id`. **MEASURED: no column exists that could reference the owning `tf_messages` row.** `Message.actions` is `Vector<MessageAction>` in the wire (`messageAction*` appears 10× in the schema catalog), and the inline vector child that would carry the edge does not exist — `grep -rn "tf_messages_actions"` → **zero hits repo-wide**. So the mirror stores message actions as free-floating objects with no incoming edge. Compare the correct sibling: `tf_messages_entities` keeps `(account_id, id=message_id, position)`. **Blast radius:** actions are unattributable and unprunable; they cannot be purged when their message is deleted, because nothing links them.

### 🟡 F4 — `tf_dialog_filters.id` is `integer` in the parent, `bigInteger` in all 7 children. MEASURED in DDL source.

`2026_09_29_000100:170` → `$table->integer('id')` (parent)
`:187, :195, :219, :233, :247, :261, :269` → `$table->bigInteger('id')` (all children)

sqlite renders both as `INTEGER` so the probe cannot see it — but MySQL/InnoDB requires matching type and sign for a FK. **Consequence: the FK that F2 says is missing could not simply be added on MySQL.** The one asymmetry blocking the fix for 7 tables. INFERRED (the DDL source is MEASURED; the MySQL refusal is INFERRED — no MySQL in this environment).

### ⚪ CLEAN NEGATIVES — the FKs that DO exist are all correct

Worth stating plainly, because it is the real answer to "is the FK graph decorative": **every one of the 53 declared FKs targets a genuine PRIMARY KEY, and no FK points at a non-unique column.** Checked: `tf_documents_attributes/ thumbs/ video_thumbs`, `tf_photos_sizes/video_sizes`, `tf_web_pages_url`, `tf_sticker_sets_*` (5), `tf_updates_*` (17, via `linkChild`), `tf_update_routing_*` (4), `tf_update_differences_*` (4, via `differenceLink`), `tf_channel_participants_*` (7, via `participantLink`), `tf_folders_photo`, `tf_themes_*` (4), `tf_todo_*` (3), `tf_phone_calls_*` (2), `tf_admin_log_events_action`, `tf_messages_media/entities/buttons`, `tf_store_objects/media`, `telegram_accounts` targets. Every referenced column list is a declared `primary()`. **No unenforced-by-non-unique FK exists in the repo.**

The mirror also **does** delete — `SafeDelete.php:155,164` and `UpdateIngestor::deleteUpdateChildren()` — so the cascades are not untested speculation; probe C/C2 confirm two of them fire.

---

## 2. CHILD CARDINALITY / SIBLING COLLISIONS — **clean, with one exception**

I checked every vector child the task named plus every `position`-bearing PK in the schema.

| Child | PK | Verdict |
|---|---|---|
| `tf_messages_entities` | `(account_id,id,position)` `:43` | ✅ correct 1:N |
| `tf_messages_reply_markup_rows` | `(account_id,id,position)` `:391` | ✅ correct 1:N |
| `tf_messages_reply_markup_rows_buttons` | `(account_id,id,position,parent_position)` `:432-434` | ✅ the vector-of-vector, correctly keyed |
| `tf_dialog_filters_title_entities` | `(account_id,id,position)` `:214` | ✅ correct 1:N |
| `tf_message_actions_users` | `(account_id,message_action_id,position)` `:165` | ✅ correct 1:N |
| `tf_business_chat_links_entities` | `(account_id,link,position)` | ✅ correct 1:N |
| `tf_messages_reactions_results` | `(account_id,id,position)` | ✅ correct 1:N |
| `tf_messages_media`, `tf_messages_service_action`, `tf_messages_reply_markup` | `(account_id,id)` | ✅ correct 1:1 (`Message.media` is a single object) |

**No child whose key cannot distinguish two siblings.** The `tf_messages_reply_markup_rows_buttons` bug was found and fixed by a prior pass — `:412-431` documents the exact silent-overwrite failure, and the FK + 4-column PK now ship. **This class of defect is closed.** Do not let anyone re-report it.

---

## 3. `peer_id` WITHOUT `peer_type` — **clean negative, and the mirror is right where I expected it to be wrong**

I hypothesised a defect here and **it is not one.** Layer 227 declares these as `long`, not `Peer`:

> `src/Schema/schema/sources/api.tl:766` — `channelParticipantAdmin#34c3bb53 … promoted_by:long`
> `api.tl:767` — `channelParticipantBanned#d5f0ad91 … peer:Peer kicked_by:long`
> `api.tl:764` — `channelParticipantSelf#a9478a1a … inviter_id:long`

So `tf_channel_participants_inviter.inviter_id` / `_promoted_by.promoted_by` / `_kicked_by.kicked_by` are **correctly** bare `bigInteger` (`:103, :112, :121`), while the one field that genuinely *is* a `Peer` — `channelParticipantBanned.peer` — is **correctly** split into `tf_channel_participants_peer.peer_type` + `.peer_id` (`:93-94`).

**The rule the mirror follows is exactly right: bare id where Telegram says `long`, `*_type`/`*_id` pair where Telegram says `Peer`.** Verified across `tf_messages.peer_type/peer_id` `:91-92`, `tf_dialogs` ×8 `:53-54…`, `tf_saved_dialogs` `:55-56`, `tf_stars_transactions_peer` `:179-180`, `tf_chats_migrated_to` `:90-91`, `tf_channel_updates_dialog` `:182-183`, `tf_updates_peer/from/message` `:137-138, 176-177, 184-185`, `tf_messages_media` `:72-73`. Where a bare `chat_id/user_id/channel_id` coexists (e.g. `tf_dialog_filters_pinned_peers` `:222-225`), the table also carries `constructor` (`:221`) — the union discriminator — so the row is not ambiguous.

**This is the strongest evidence in the audit that the mirror is a genuine reverse engineering and not a convenient shape.** INFERRED only in that I checked the 11 `*_type` sites I named rather than all 259 tables exhaustively.

---

## 4. MODEL-vs-DDL MISMATCHES (nested lane, all MEASURED)

275 models in `src/`. **1 439 casts cross-checked → 0 cast mismatches. 0 `$incrementing` mismatches. 0 `$table` misspellings outside the one below.** The layer is in excellent shape. Four real defects, all in the **generated** boundary:

**M1 — `TlDialog` / `TlUpdate` / `TlChannelParticipant` declare `$primaryKey` = a column that does not exist.** Root cause: `src/Schema/Generated/Models/TlAnchorModel.php` never sets `$primaryKey`, so all 12 inherit Eloquent's `id`.
- `TlDialog.php:18` → `id`, but `200004:71` PK is `(account_id,peer_type,peer_id)`, **no `id` column**
- `TlUpdate.php:18` → `id`, but `200030:45` PK is `(account_id,seq,position)`
- `TlChannelParticipant.php:18` → `id`, but `200031:83` PK is `(account_id,channel_id,user_id)`

MEASURED: `TlDialog::find(5)` → `SQLSTATE[HY000]: no such column: tf_dialogs.id`. **Blast radius: zero today** — each is referenced only by its own unused factory; the live code uses the hand-authored `TfDialog`/`TfUpdate`/`TfChannelParticipant`, all correct. **A landmine, not an outage.**

**M2 — `TlStory.php:18` → `$table = 'tf_stories'`, which no migration creates.** The mirror ships `tf_story_items`. Every query on this model fails, not just keyed ones. Zero current refs.

**M3 — 42 stars-business models declare `$keyType='int'` on a `varchar(255)` primary key** (`200040:522-526` `factKey()` → `$table->string($key,255)`). Currently inert because `TfMirrorModel.php:16` sets `$incrementing=false`, which gates the cast in `HasAttributes::getCasts()`. **One flag flip from silent row-targeting corruption.**

**M4 — `MirrorChildModel.php:19` is not `abstract`**, so it resolves to a phantom `mirror_child_models` table. Sibling bases are all abstract.

---

## 5. THE REPO-ANALYSIS GAP — answered directly

**No. A competent engineer auditing this mirror today does not get a complete or accurate picture, and is actively misled in three specific places.**

There *is* one real relation analysis — `docs/schema/model-relation-gap.md` (472 lines, file:line-cited, honest about its own limits). It is good work. But:

**G1 — There is no relation graph for the mirror, and there is not one diagram of any kind in the repo.** MEASURED: zero `erDiagram`, zero `graph TD/LR`, zero ` ```mermaid ` blocks anywhere in `docs/`, `README.md`, `AGENTS.md`. `model-relation-gap.md:471` concedes it: *"`tf_store`, `tf_misc`, `tf_bots`, stars/business … are enumerated for the FK count only. Their internal shape was not analysed"* — ~80 of 265 tables. Cardinality is conveyed only in prose.

**G2 — The design spec promises an integrity guarantee the schema does not provide. This is the most misleading document in the repo.**
> `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:149` — "**`FOREIGN KEY` constraints: on, enforced — the mirror must never allow orphan facts.**"
> `:147` — "A child row cannot exist without its parent row — **enforced by `FOREIGN KEY`**."

vs MEASURED: 53 FK constraints across 263 tables; **211 tables carry none**; 34 of 36 `tf_messages` companions are unconstrained. An auditor who trusts the spec believes a guarantee that does not exist.

**G3 — The spec collapses Telegram's chat/channel split, the single most consequential distinction in the model.** `nf5-design.md:51` says "## 4. The 36 mirror tables"; `:56` maps `Chat` (5 ctors: chat, channel, …) → `tf_chats`. MEASURED: `grep -c tf_channels` in that file → **0**. The code has a dedicated 34-column `tf_channels` with 18 companions and an FK from `tf_channel_participants` (`299999:95`). "36 tables" vs 259 `tf_*` shipped.

**G4 — The one analysis doc is stale in ways that flip a verdict.** `model-relation-gap.md` = commit `a8921418` @ 07:03; the buttons fix = `bae3ffff` @ 09:47, same day. `:245` still reports the buttons as colliding with no FK; `:420-424` still lists the fixed defect as open. It also undercounts FKs (says "40" `:27`) — and so does a plain `grep -- "->foreign("`, because FKs are emitted from shared `Blueprint` helpers (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`). **The number cannot be obtained by reading the migrations naively; it has to be measured.**

**G5 — Zero discoverability.** `docs/index.md` has no `docs/schema/*` row. `README.md` has 0 occurrences of `tf_`/`mirror`/`relation`/`foreign` outside one line. `llms.txt` lists 5 doc paths, none of them `docs/schema/`. The only inbound links to the relation analysis are from its own siblings in the same directory.

**G6 — The load-bearing unverified claim.** `model-relation-gap.md:461-465` admits: *"`MirrorFactWriter fkClues` and `PeerShapeTool` … **Not read.** … the single most load-bearing unverified claim in the document."* Both symbols exist; **nobody has verified either enforces anything.** That claim is the sole justification for every missing cross-entity FK. **I can now partly settle it, and it does not hold up: `MirrorFactWriter::fkClues` does not enforce peer correctness — it is a bucket of failure strings from rows already dropped (`:88, :332-333`). It is a diagnostic, not an enforcement mechanism.** The "peer correctness is enforced in app code instead" claim at `299999:47-49` is **not supported by the code it cites.**

**What is missing, concretely:** one generated `docs/schema/mirror-relation-graph.md` — for every `tf_*` table: parent, join columns, cardinality, FK-or-not, polymorphic-or-soft — plus a mermaid `erDiagram`, plus a self-check ("N tables declared, N rows") so it cannot rot. Plus a "Schema decisions" section carrying the deliberate non-FK rationale out of the migration docblock into `docs/`. Plus a generated data dictionary (265 tables, no catalogue exists). Plus a `measured at commit <sha>` header on every `docs/schema/` file.

---

## BOTTOM LINE FOR THE OPERATOR'S ORDER

The mirror is **genuinely well reverse-engineered where I expected it to be weak**: the `Peer`-vs-`long` discipline is exact, every vector child is correctly keyed with a position, every declared FK targets a real primary key, and the reply-markup button defect is closed. That is real fidelity and it should be said plainly.

**The relations are nonetheless not "in the repo, in advanced".** Three concrete reasons, in order of severity:

1. **The mirror can silently lose message payloads** (F1) — media, entities, and keyboard buttons, on any out-of-order delivery, with no exception and a watermark that advances past them. The repo documents this feed order as normal and then ships FKs that punish it.
2. **211 of 263 tables have no FK, and ~30 of those have a parent they provably orphan from** (F2/F3) — including `tf_message_actions`, which has no edge to its message at all.
3. **The docs assert an integrity guarantee the schema does not provide** (G2/G3), and the analysis that does exist is discoverable from nowhere and one day stale.

The single highest-leverage fix is one line: **sort `$rows` parent-first in `MirrorFactWriter::write()` before `placeRow()`** — the fix the writer's own docblock already names at `:21-22`. That converts F1 from silent data loss to a non-event without weakening a single constraint. F2/F4 are then worth doing together, since F4 blocks the FK that F2 needs.
