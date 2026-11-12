You are CHILD LEVEL L1. Repo: /home/me/Documents/projects/teleframe (PHP Telegram MTProto engine + Laravel package). You OWN ONE GOAL: assess the EXISTING `tf_*` relational model against what the wire actually carries, and produce a models+relations GAP analysis. Nothing else.

=== WHY (the operator's words) ===
"then you make sure about the shape of data so you can start another step to build the models and relations to let you actaully relate thing aand deetermine depandancy of info since updates may come but lacking a depandant data might lead to query fail so you must make the full shpae"

So: determine the dependency of information. Which relations exist, which are missing, and where a query would fail.

=== YOUR ONE FILE ===
docs/schema/model-relation-gap.md
Create it. Touch NOTHING else — no src/**, no tests/**, no migrations, no .gitlab-ci.yml. You do NOT write models or migrations in this stage; you determine what is needed. Two sibling lanes own docs/schema/mtproto-data-shape-map.md and docs/schema/capability-method-matrix.md — do NOT create or edit those. Real bug → REPORT with file:line, do not fix.

=== MEASURED FACTS — do not re-derive, build on these ===
- The live MySQL schema is in /home/me/Documents/projects/teleframe-app on database `teleframe`, user `teleframe`. Read the password from its .env: `DB_PASSWORD`. Inspect with:
  `PW=$(grep -oP '(?<=^DB_PASSWORD=).*' /home/me/Documents/projects/teleframe-app/.env | tr -d '"'); mysql -h127.0.0.1 -uteleframe -p"$PW" teleframe -e "SHOW TABLES;"`
  **READ ONLY. Never run migrate/fresh/rollback/db:wipe on this database — a previous agent destroyed an app schema that way.**
- There are ~278 `tf_*` tables. The mirror core uses the `tf_` prefix; other prefixes are behaviour-control tables.
- `tf_messages` has **22 columns**. The wire's `message#7600b9d3` (api_full.tl:121) has **49 fields**. **30 absent**, including ALL 7 reference-bearing fields: `from_id:Peer`, `peer_id:Peer`, `saved_peer_id:Peer`, `guestchat_via_from:Peer`, `fwd_from:MessageFwdHeader`, `reply_to:MessageReplyHeader`, `media:MessageMedia`.
- Because those are absent, a `tf_messages` row **cannot be joined** to its author, its reply target, its forward source, or its media. That is the operator's "lacking a dependant data might lead to query fail", measured.
- Existing Eloquent models live in src/Teleframe/Mirror/Models/ (e.g. TfAdminLogEvent, TfAttachMenuBot, MirrorChildModel). There is a migration named 2026_09_14_299999_create_tf_foreign_keys.php — read it to learn the intended relation graph.
- Models exist in src/Teleframe/Mirror/ — check whether a TfMessage model EXISTS at all, and whether it declares relations.

=== WHAT YOUR GAP ANALYSIS MUST CONTAIN ===
1. **The intended relation graph, as the migrations declare it.** Which FKs exist between which `tf_*` tables. Cite the migration file and the actual FK definitions. Note any FK declared on a column that does not exist, or any table with no FK at all.
2. **Per key entity (message, user, chat, channel, dialog, update*), a table**: what exists (table + columns + model + relations) vs what the wire carries. Give exact counts.
3. **The JOIN-FAILURE table** — the core deliverable. For each relation a consumer would reasonably expect (message→author, message→peer, message→reply, message→forward-source, message→media, dialog→peer, chat→participants, channel→full), state: CAN JOIN / CANNOT JOIN (name the missing column) / NO TABLE. This is what "determine the dependency of information" means in practice.
4. **The dependency DAG**: which table must be populated before which, so ingest can request missing rows in the right order. Derive it from the wire references, not from assumption.
5. **A build recommendation**: which tables/columns/models are missing, ordered by how many queries they unblock. Do NOT write the migrations — recommend them.

=== HARD CONSTRAINTS ===
- Every command bounded `timeout -k 5 <secs>`.
- MySQL access is READ ONLY. SELECT / SHOW / DESCRIBE only. Never INSERT/UPDATE/DELETE/ALTER/DROP, never any artisan migrate command. If you accidentally need a write, stop and report instead.
- NO Telegram contact. No live RPC, no warm lane.
- Do NOT push or commit.
- Ground EVERY claim in a real line you read — a migration file line, a model line, or real SHOW CREATE TABLE output. Mark unverified as UNVERIFIED.

=== VERIFY BEFORE CLAIMING DONE ===
- Doc exists, substantial, every claim cited.
- Independently re-run at least 6 of your own schema claims and say which.
- `git status --short` shows exactly ONE new file (yours).
- Delete any sentence you did not verify.

=== RETURN FORMAT ===
1. Path + size.
2. Relation graph: how many FKs exist, how many entities have no relation at all.
3. The JOIN-FAILURE table, summarised — the most valuable part.
4. The dependency DAG (ordered).
5. What you could NOT determine and why.
6. Any real bug (file:line), not fixed.

Evidence before assertions.

I'll start by verifying the environment and the measured facts, then read the migrations and models.
