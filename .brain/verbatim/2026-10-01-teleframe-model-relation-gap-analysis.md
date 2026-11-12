Child level L2. Repo /home/me/Documents/projects/teleframe. Write one file only: docs/schema/model-relation-gap.md

Purpose (operator's words): "then you make sure about the shape of data so you can start another step to build the models and relations to let you actaully relate thing aand deetermine depandancy of info since updates may come but lacking a depandant data might lead to query fail so you must make the full shpae". Determine the dependency of information: which relations exist, which are missing, exactly where a query would fail.

WORK FROM THE MIGRATIONS AND MODELS. Do not connect to any database; do not read credentials or .env files. A previous agent destroyed a live application schema with a migrate command; nothing here needs a live database, and the migrations are more authoritative than a possibly drifted schema. The schema is declared in:
- src/Laravel/Migrations/ — every table, column, index, foreign key
- src/Teleframe/Mirror/Models/ — the Eloquent models
- src/Teleframe/Ingest/ — what the payload walker already extracts

Other lanes own docs/schema/mtproto-data-shape-map.md and docs/schema/capability-method-matrix.md. Do not create or edit those. Edit ONLY your one file.

READ docs/schema/mtproto-data-shape-map.md FIRST. It already contains a map and a correction you must honour: the schema does NOT flatten a Message into one wide row. Scalars live on tf_messages and every optional or non-scalar field lives on its own 1:1 companion table keyed (account_id, id). Do not repeat the false claim that reference fields are absent.

Already measured, build on these:
- 2026_09_14_200010_create_tf_messages_tables.php declares 36 companion tables including tf_messages_from_id (:126-131), tf_messages_saved_peer_id (:148-153), tf_messages_fwd_from ("flattened 1:1", :156-163), tf_messages_reply_to, tf_messages_guestchat_via_from, plus a mirrored tf_messages_service* family and nested reply_markup_rows/_buttons.
- tf_dialogs keys on (account_id, peer_type, peer_id) — 2026_09_14_200004_create_tf_dialogs_tables.php:51-89.
- Chat participants ARE modelled: tf_channel_participants, _peer, _inviter, _kicked_by, _promoted_by, _rank, _subscription_until_date.
- tf_messages carries peer_id + peer_type on the parent row.
- Migration 2026_09_14_299999_create_tf_foreign_keys.php declares the intended FK graph — read it carefully, it is the backbone.
- Models live in src/Teleframe/Mirror/Models/ (e.g. TfAdminLogEvent, TfAttachMenuBot, MirrorChildModel). Determine whether a message model exists and whether it declares relations.

The analysis must contain:
1. THE FK GRAPH as the migrations declare it: which foreign keys exist between which tf_ tables, citing the migration file and the actual FK definitions. Call out any FK declared on a column that does not exist, and any key table with no FK at all.
2. PER KEY ENTITY (message, user, chat, channel, dialog, update-star): a table showing what exists — table, columns, model, declared relations — against what the wire carries. Exact counts from the migration files.
3. THE JOIN-FAILURE TABLE, the core deliverable. For each relation a consumer would reasonably expect (message to author, message to peer, message to reply target, message to forward source, message to media, dialog to peer, chat to participants, channel to full record): CAN JOIN / CANNOT JOIN naming the missing column / NO SUCH TABLE.
4. THE DEPENDENCY DAG: which table must be populated before which, so ingest can request missing rows in the right order. Derive it from the wire references, not assumption.
5. A MODEL GAP LIST: which of the declared companion tables have no Eloquent model and no relation, ordered by how many queries each would unblock. Recommend; do not write them.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- Do NOT contact Telegram. No live RPC, no warm lane, no prove-real-account.
- Do NOT connect to any database; do NOT read credentials or .env files.
- No full test suite, no composer verify, no phpstan over src. Targeted greps and php -l are fine.
- Do not write migrations or models; recommend them.
- Do not commit or push.
- Cite file:line for every claim. Mark unverified as UNVERIFIED.

Verify before declaring done:
- Doc exists, substantial, every claim cited.
- Independently re-verify at least 6 of your own schema claims and state which.
- git status --short shows exactly one new file, yours.
- Delete any sentence you did not verify.

Return: 1) path + size 2) FK graph: how many declared, how many key entities have no relation at all 3) the JOIN-FAILURE table summarised, most valuable part 4) the dependency DAG ordered 5) what you could not determine and why 6) any real defect (file:line), reported not fixed.

Evidence before assertions.

I'll start by reading the required input and mapping the migrations.

Reading the required input first.

Now the full FK survey across all migrations, plus model relation declarations.

Critical finding: zero relation methods. Verifying that carefully before I build on it.

Correcting my first grep — 218 models, relations DO exist. Now the exact companion inventory and the account-scoping question.
