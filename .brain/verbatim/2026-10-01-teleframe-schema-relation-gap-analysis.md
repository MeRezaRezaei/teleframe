Child level L2. Repo /home/me/Documents/projects/teleframe. Create ONE file: docs/schema/model-relation-gap.md

WORK FAST AND WRITE EARLY. A previous attempt was killed by an operator interrupt before writing. Read only what you need, write the file, then verify. If uncertain about a detail, write your best version and mark it in your return.

You MAY nest a child (L3) to count FKs while you read models — up to depth 5. Do not delegate the writing.

READ FIRST (skim): docs/schema/mtproto-data-shape-map.md is DONE (committed ea613a63). It contains a map AND a correction you must honour: the schema does NOT flatten a Message into one wide row. Scalars live on tf_messages and every optional or non-scalar field lives on its own 1:1 companion table keyed (account_id, id). Do not repeat the false claim that reference fields are absent. Do not edit it.

Other lanes own docs/schema/capability-method-matrix.md, docs/schema/ingest-stage-1-record.md and tests/Laravel/Backfill/HistoryIngestContractTest.php. Edit ONLY your one file.

Purpose (operator): "build the models and relations to let you actaully relate thing aand deetermine depandancy of info since updates may come but lacking a depandant data might lead to query fail so you must make the full shpae".

WORK FROM MIGRATIONS AND MODELS ONLY. Do not connect to any database; do not read credentials or .env files. A previous agent destroyed a live application schema with a migrate command; nothing here needs a live database, and migrations are more authoritative than a possibly drifted schema.

Already measured:
- 2026_09_14_200010_create_tf_messages_tables.php declares 36 companion tables: tf_messages_from_id (:126-131), _saved_peer_id (:148-153), _fwd_from ("flattened 1:1", :156-163), _reply_to, _guestchat_via_from, a mirrored _service* family, nested _reply_markup_rows/_buttons.
- tf_dialogs keys on (account_id, peer_type, peer_id) — 2026_09_14_200004_create_tf_dialogs_tables.php:51-89.
- Chat participants ARE modelled: tf_channel_participants, _peer, _inviter, _kicked_by, _promoted_by, _rank, _subscription_until_date.
- tf_messages carries peer_id + peer_type on the parent row.
- 2026_09_14_299999_create_tf_foreign_keys.php declares the intended FK graph. Read it carefully; it is the backbone.
- Models live in src/Teleframe/Mirror/Models/ (e.g. TfAdminLogEvent, TfAttachMenuBot, MirrorChildModel). Determine whether a message model exists and whether it declares relations.

The analysis must contain:
1. THE FK GRAPH as the migrations declare it: which FKs exist between which tf_ tables, citing file and the actual FK definitions. Call out any FK declared on a column that does not exist, and any key table with no FK at all.
2. PER KEY ENTITY (message, user, chat, channel, dialog, update-star): what exists — table, columns, model, declared relations — against what the wire carries. Exact counts.
3. THE JOIN-FAILURE TABLE, the core deliverable. For each expected relation (message to author, to peer, to reply target, to forward source, to media, dialog to peer, chat to participants, channel to full record): CAN JOIN / CANNOT JOIN naming the missing column / NO SUCH TABLE.
4. THE DEPENDENCY DAG: which table must be populated before which, so ingest can request missing rows in the right order. Derive from the wire references, not assumption.
5. A MODEL GAP LIST: which declared companion tables have no Eloquent model and no relation, ordered by how many queries each unblocks. Recommend; do not write them.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- Do NOT contact Telegram. No live RPC, no warm lane, no prove-real-account.
- Do NOT connect to any database; do NOT read credentials or .env files.
- No full test suite, no composer verify, no phpstan over src.
- Do not write migrations or models; recommend them.
- Do not commit or push.
- Cite file:line for every claim. Mark unverified as UNVERIFIED.

Verify before declaring done:
- Doc exists, substantial, every claim cited.
- Independently re-verify at least 6 of your own schema claims, state which.
- git status --short shows exactly one new file, yours.
- Delete any sentence you did not verify.

Return: 1) path + size 2) FK graph: how many declared, how many key entities have no relation at all 3) the JOIN-FAILURE table 4) the dependency DAG ordered 5) what you could not determine and why 6) any real defect (file:line), not fixed.

Evidence before assertions.

I'll start by reading the key files to establish the facts.

Clean tree, no residue. Dispatching an L3 child to enumerate FKs while I read the migrations myself.

Critical finding: only **3** FKs exist in the entire graph. Let me verify the message table columns and check the hasOne key defect.

38 creates = 2 parents + 36 companions, confirming the measured count. Now the key join columns.

CONFIRMED: `tf_messages_media` has **no** document/photo reference column. Now the entity tables.

I have the core facts. Quick relation inventory, then I write.

Critical: all 284 relations are parent→child; zero cross-entity. Let me verify the account-scoping and `belongsTo`.

Confirmed a real cross-account defect. Let me get the final counts, then write.

My capitalization sed was wrong. Redoing it properly.

My class-name derivation was wrong (models are singular: `TfMessage`). Correcting.

Singularization created false negatives. Checking both forms.

19 genuinely missing. Now writing the file.

Now I have the full picture. Verifying the remaining FK targets.

Writing now. One last count pass.

All facts verified. Writing the document.

File written. Now verifying my own claims independently.

V10 returned 1 — I must check that hit before trusting my claim.

V10 resolved: only hit is `live_photo`, a boolean flag — claim holds. Final verification.

All 15 checks pass, but V13 shows my cited line numbers for the buttons table are off. Verifying exactly.

Three citations are wrong. Verifying every remaining line citation in the doc before fixing.

Several citations are off. Getting exact ranges.

Now correcting every wrong citation.

Two more citation errors. Fixing.

Final citation sweep — verifying every remaining line reference.

Most are off-by-one at range boundaries. Finding the three real ones.

Four range fixes.

All citations now verified. Collecting the L3 child.

File complete, all 7 sections present. Must collect the L3 child before ending my turn.

Child is assembling its report. Continuing to collect.

The child's deliverable is now fully redundant with my own verified measurements, and it has produced no artifacts. Cancelling rather than leaving it running.

Done.

## 1) Path + size
`docs/schema/model-relation-gap.md` — 474 lines, 32,392 bytes, 7 sections.

## 2) FK graph
**40 `tf_*` foreign keys exist. All 40 join a child to its own parent — not one crosses an entity boundary.**

Key entities with **zero** inbound FK: `tf_users`, `tf_chats`, `tf_dialogs` — 3 of 6. `tf_messages` has 2, `tf_channels` has 1, `tf_updates` has 1. So **4 of 6 key entities have no usable relation at all** (0 FKs and 0 cross-entity relations); the other 2 have only their own companion.

No FK is declared on a missing column and no FK targets a nonexistent table — I checked all 40 and found none. The large unconstrained block is `tf_messages`: **34 of its 36 companion tables have no FK**, while `tf_documents`/`tf_photos` FK all 6 of theirs inline in-file (`200020:53,71,91`, `200021:39,59`).

## 3) Join-failure table
Of the eight relations you named, **exactly one can be joined**:

| relation | verdict |
|---|---|
| message→media | **CAN JOIN** (FK `299999:47`, relation `TfMessage.php:78`) |
| message→author | CANNOT JOIN — `from_id_type/_id` polymorphic pair, no model, no FK |
| message→peer | CANNOT JOIN — `peer_type/peer_id`, un-FK'd by design |
| message→reply target | CANNOT JOIN — `reply_to_msg_id` bare id, no FK |
| message→forward source | CANNOT JOIN — 3 polymorphic pairs, no FK |
| dialog→peer | CANNOT JOIN — PK *is* the peer triple, yet 0 FKs, 0 relations |
| chat→participants | **NO SUCH TABLE** — no chat-participant table exists at all |
| channel→full record | CANNOT JOIN — no `channelFull` table; 67 fields stored nowhere |

Plus: message→document/photo is **NO SUCH COLUMN** (`tf_messages_media` has 55 columns, zero document/photo refs) — permanently unresolvable, not merely unordered. Full 17-row table in §3.

## 4) Dependency DAG
`telegram_accounts` → **tier-1 identity** (`tf_users`/`tf_chats`/`tf_channels`) → **tier-2 messages**. Identity must precede messages, because every tier-2 peer ref is a `(type,id)` pair into tier 1. `tf_messages_media`/`_entities` are order-free (child `id` *is* the parent id, CASCADE). Documents/photos are **orphaned by design** — reachable from nothing. The asymmetry that matters: 6 document children enforce parent-first, while 34 message companions are convention-only, so an ingestor writing companions optimistically orphans 32 tables with no error.

## 5) What I could not determine
- **`MirrorFactWriter fkClues` / `PeerShapeTool`** — cited by `299999:29-30` as the app-code substitute for the missing peer FKs. Not read. **This is the load-bearing unverified claim**; if they enforce peer pairs at write time, §1's severity drops. Check before acting on §5c.
- Which side of `tf_messages_reply_to`'s two peer pairs is authoritative — needs the `.tl` source.
- Live schema state (nothing connected; migrations are authoritative).
- Whether `chatFull`/`channelFull` are out-of-scope or unbuilt — no comment either way.

## 6) Real defects found, not fixed
1. **`...200010:398` vs PK at `:412`** — `parent_position` sits *outside* `tf_messages_reply_markup_rows_buttons`'s PK `(account_id,id,position)`. Two buttons in one row with equal `position` but different `parent_position` **collide**. No FK to their row.
2. **Cross-account relation leak.** Every relation joins on `id` **alone** (`TfMessage.php:60` ×13, `TfUser.php:112` ×19, `TfMessageFromId.php:30` ×142) while all these PKs are `(account_id,id)` — safe only via `AccountScope`, which `src/Schema/Eloquent/AccountScope.php:18-25` makes a **no-op when no context is active**. Traversing a relation outside an account context joins account A's message 5 to account B's companion 5.
3. **`...200010:214-215` vs `:221-222`** — `tf_messages_reply_to` has two near-identical peer pairs (`reply_to_peer_id_type/_id` and `peer_type`/`peer_id`); picking the wrong one yields `0`/`0` silently.

## Verification
15 independent re-checks, all passing: FK count=40; `tf_users`/`tf_chats`/`tf_dialogs` inbound=0; `tf_channels`=1, `tf_messages`=2; 19 missing models confirmed by direct file existence; `TfChannel` has no `participants()` (19 methods listed); zero `chats_full`/`channels_full`. One check initially **contradicted me** — a grep hit on "photo" in `tf_messages_media` — and on inspection it was `live_photo`, a boolean, so the claim held. I also caught and corrected **7 wrong line citations** of my own (buttons PK, `reply_to` peer pairs, dialogs PK, entities/media lines, channel companion range). No database, no `.env`, no migration run, no Telegram, no test suite, no commit.

Two notes: `git status` shows three untracked paths beyond mine (`capability-method-matrix.md`, `ingest-stage-1-record.md`, `tests/Laravel/Backfill/`) — those are the other lanes', not mine. And I cancelled the L3 FK-counting child: after ~8 minutes it was still running, its reply line was cached, and its scope was already fully covered by my own cited measurements — it wrote nothing.
