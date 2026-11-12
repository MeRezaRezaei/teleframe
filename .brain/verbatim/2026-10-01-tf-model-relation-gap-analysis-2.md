Child level L2. Repo /home/me/Documents/projects/teleframe. Write one file only: docs/schema/model-relation-gap.md

Purpose (operator's words): "then you make sure about the shape of data so you can start another step to build the models and relations to let you actaully relate thing aand deetermine depandancy of info since updates may come but lacking a depandant data might lead to query fail so you must make the full shpae". So: determine the dependency of information — which relations exist, which are missing, and exactly where a query would fail.

WORK FROM THE MIGRATIONS AND MODELS, NOT A LIVE DATABASE. Do not connect to MySQL and do not read any credential or .env file. A previous agent destroyed a live application schema with a migrate command; nothing here needs a live database, and the migrations are more authoritative than a possibly drifted schema. The schema is fully declared in:
- src/Laravel/Migrations/ — every table, column, index, foreign key
- src/Teleframe/Mirror/Models/ — the Eloquent models
- src/Teleframe/Ingest/ — what the payload walker already extracts

Sibling lanes own docs/schema/mtproto-data-shape-map.md and docs/schema/capability-method-matrix.md. Do not create or edit those. Edit ONLY your one file.

Already measured, build on these:
- ~278 mirror tables use the tf_ prefix; other prefixes mark behaviour-control tables rather than Telegram facts.
- tf_messages declares 22 columns. The wire's message#7600b9d3 (src/Schema/schema/sources/api_full.tl:121) carries 49 fields. 30 absent, including all seven reference-bearing fields: from_id:Peer, peer_id:Peer, saved_peer_id:Peer, guestchat_via_from:Peer, fwd_from:MessageFwdHeader, reply_to:MessageReplyHeader, media:MessageMedia.
- Therefore a tf_messages row cannot be joined to its author, its reply target, its forward source, or its media. That is the operator's "lacking a dependant data might lead to query fail", measured.
- Migration 2026_09_14_299999_create_tf_foreign_keys.php declares the intended relation graph. Read it carefully; it is the backbone of your analysis.
- Models live in src/Teleframe/Mirror/Models/ (e.g. TfAdminLogEvent, TfAttachMenuBot, MirrorChildModel). Check whether a message model exists at all, and whether it declares relations.

The analysis must contain:
1. THE INTENDED RELATION GRAPH as the migrations declare it: which foreign keys exist between which tf_ tables, citing the migration file and the actual FK definitions. Call out any FK declared on a column that does not exist, and any key table with no FK at all.
2. PER KEY ENTITY (message, user, chat, channel, dialog, update-star), a table showing what exists — table, columns, model, declared relations — against what the wire carries. Exact counts from the migration files.
3. THE JOIN-FAILURE TABLE, the core deliverable. For each relation a consumer would reasonably expect (message to author, message to peer, message to reply, message to forward source, message to media, dialog to peer, chat to participants, channel to full record), state: CAN JOIN / CANNOT JOIN naming the missing column / NO SUCH TABLE. This is what "determine the dependency of information" means in practice.
4. THE DEPENDENCY DAG: which table must be populated before which, so ingest can request missing rows in the right order. Derive it from the wire references, not assumption.
5. A BUILD RECOMMENDATION: which tables, columns and models are missing, ordered by how many queries each unblocks. Recommend them; do not write them.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- Do NOT contact Telegram. No live RPC, no warm lane, no prove-real-account.
- Do NOT connect to any database; do NOT read credentials or .env files.
- No full test suite, no composer verify, no phpstan over src. Targeted greps and php -l are fine.
- Do not write migrations or models in this stage; recommend them.
- Do not commit or push.
- Cite file:line for every claim. Mark unverified as UNVERIFIED.

Verify before declaring done:
- Doc exists, substantial, every claim cited.
- Independently re-verify at least 6 of your own schema claims and state which.
- git status --short shows exactly one new file, yours.
- Delete any sentence you did not verify.

Return: 1) path + size 2) relation graph: how many FKs declared, how many key entities have no relation at all 3) the JOIN-FAILURE table summarised, most valuable part 4) the dependency DAG ordered 5) what you could not determine and why 6) any real defect (file:line), reported not fixed.

Evidence before assertions.

I'll start by examining the migrations and models to build the relation graph.

Interesting — side tables like `TfMessageFromId`, `TfMessageFwdFrom`, `TfMessageMedia` exist. Let me read the backbone migrations.
