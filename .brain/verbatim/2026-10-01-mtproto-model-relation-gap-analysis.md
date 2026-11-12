You are CHILD LEVEL L1. Repo: /home/me/Documents/projects/teleframe (PHP Telegram MTProto engine + Laravel package). You OWN ONE GOAL: assess the EXISTING relational model against what the MTProto wire actually carries, and produce a models-and-relations gap analysis. Nothing else.

=== WHY (the operator's words) ===
"then you make sure about the shape of data so you can start another step to build the models and relations to let you actaully relate thing aand deetermine depandancy of info since updates may come but lacking a depandant data might lead to query fail so you must make the full shpae"

So: determine the dependency of information. Which relations exist, which are missing, and exactly where a query would fail.

=== YOUR ONE FILE ===
docs/schema/model-relation-gap.md
Create it. Touch NOTHING else. Two sibling lanes own docs/schema/mtproto-data-shape-map.md and docs/schema/capability-method-matrix.md — do not create or edit those. If you find a real defect in the source, report it with a file:line reference rather than changing the code.

=== IMPORTANT: WORK FROM THE MIGRATIONS, NOT A LIVE DATABASE ===
Do NOT connect to MySQL, and do not read any credential or .env file. The schema is fully described in source, which is both authoritative and safe:
- src/Laravel/Migrations/ — every table, column, index and foreign key is declared here.
- src/Teleframe/Mirror/Models/ — the Eloquent models.
- src/Teleframe/Ingest/ — what the payload walker already extracts.
Read those files. A previous agent in this project destroyed a live application schema by running a migrate command; nothing in this task needs a live database, and reading the migrations is more reliable than reading a schema that may have drifted.

=== MEASURED FACTS — build on these, do not re-derive ===
- There are roughly 278 mirror tables using the `tf_` prefix; other prefixes mark behaviour-control tables rather than Telegram facts.
- `tf_messages` declares 22 columns. The wire's `message#7600b9d3` (src/Schema/schema/sources/api_full.tl:121) carries 49 fields. 30 are absent, including ALL seven reference-bearing fields: from_id:Peer, peer_id:Peer, saved_peer_id:Peer, guestchat_via_from:Peer, fwd_from:MessageFwdHeader, reply_to:MessageReplyHeader, media:MessageMedia.
- Consequently a tf_messages row cannot be joined to its author, its reply target, its forward source, or its media. That is the operator's "lacking a dependant data might lead to query fail", measured.
- A migration named 2026_09_14_299999_create_tf_foreign_keys.php declares the intended relation graph. Read it carefully — it is the backbone of your analysis.
- Mirror models live in src/Teleframe/Mirror/Models/ (for example TfAdminLogEvent, TfAttachMenuBot, MirrorChildModel). Check whether a message model exists at all, and whether it declares relations.

=== WHAT YOUR ANALYSIS MUST CONTAIN ===
1. THE INTENDED RELATION GRAPH, as the migrations declare it: which foreign keys exist between which tf_ tables, citing the migration file and the actual FK definitions. Call out any FK declared on a column that does not exist, and any key table with no FK at all.
2. PER KEY ENTITY (message, user, chat, channel, dialog, update-star), a table showing what exists — table, columns, model, declared relations — against what the wire carries. Give exact counts from the migration files.
3. THE JOIN-FAILURE TABLE, the core deliverable. For each relation a consumer would reasonably expect (message to author, message to peer, message to reply, message to forward source, message to media, dialog to peer, chat to participants, channel to full record), state: CAN JOIN / CANNOT JOIN, naming the missing column / NO SUCH TABLE. This is what "determine the dependency of information" means in practice.
4. THE DEPENDENCY DAG: which table must be populated before which, so ingest can request missing rows in the right order. Derive it from the wire references, not from assumption.
5. A BUILD RECOMMENDATION: which tables, columns and models are missing, ordered by how many queries each one unblocks. Recommend them; do not write them.

=== HARD CONSTRAINTS ===
- Every command bounded with `timeout -k 5 <secs>`.
- Do not contact Telegram: no live RPC calls, no warm lane, no account probe script.
- Do not connect to any database and do not read credentials or .env files.
- Do not run the full test suite, the verify script, or static analysis across src. Targeted greps and `php -l` are fine.
- Do not alter any file except your one document. Do not write migrations or models in this stage.
- Do not commit or push anything.
- Ground every claim in a real line you read, with a file:line reference. Mark anything unverified as UNVERIFIED.

=== VERIFY BEFORE DECLARING DONE ===
- The document exists, is substantial, and every claim is cited.
- Independently re-verify at least 6 of your own schema claims and state which ones.
- `git status --short` shows exactly one new file, yours.
- Remove any sentence you did not verify.

=== RETURN FORMAT ===
1. Path and size.
2. Relation graph: how many FKs are declared, how many key entities have no relation at all.
3. The JOIN-FAILURE table, summarised (most valuable part).
4. The dependency DAG, ordered.
5. What you could not determine, and why.
6. Any real defect found in the source, with file:line, reported rather than fixed.

Evidence before assertions.
