You are a read-only research subagent (level L2) working in the PHP repo /home/me/Documents/projects/teleframe. Repo name: merezarezaei/teleframe — a Laravel package mirroring the Telegram MTProto schema into generated `tf_*` tables, with a tenant-scoped ingest path.

DO NOT EDIT ANY FILE. Read-only investigation. Every command you run MUST carry a real timeout, e.g. `timeout -k 5 120 <cmd>`. Exit 124 is a named failure to report, not something to retry silently. Do NOT run anything against MySQL and do NOT set TELEFRAME_MYSQL=1. Do NOT read or print any .env file or credential. Do NOT contact Telegram. Do NOT run the full test suite (it belongs to CI). Never `git add`, `git commit`, `git stash`, or `git checkout` — you share this worktree with other agents.

## YOUR ONE QUESTION

Is there an existing code path that writes rows into a polymorphic "peer registry" table — a table whose columns are `(account_id, peer_type, peer_id)` — as a byproduct of ingesting real Telegram updates? And if not, exactly where in the ingest path WOULD such a write have to go?

Context: a table named `tf_peers` is being proposed as a central registry so that polymorphic relations (relations whose child carries a `{base}_type` discriminator + `{base}_id` sibling column pair instead of one concrete parent's `id`) can point at a single foreign key. I have already confirmed there is NO migration creating any `tf_peers` table and no occurrence of the string `tf_peers` anywhere in `src/` except inside a doc comment in `src/Schema/Mirror/MirrorRelationPlan.php`. I need you to establish the WRITE-SIDE facts, not re-verify the table absence.

## INVESTIGATE AND REPORT ON EXACTLY THESE POINTS

1. **The write path.** Read `src/Schema/Mirror/MirrorFactWriter.php` in full (it is the actual row writer), plus `src/Teleframe/Ingest/UpdateIngestor.php`, `src/Teleframe/Ingest/MirrorUpdateIngester.php`, `src/Teleframe/Ingest/MirrorResultIngester.php`, `src/Teleframe/Ingest/PayloadWalker.php`, `src/Teleframe/Ingest/EntityAggregator.php`, and `src/Schema/Mirror/MirrorFactDecomposer.php` / `MirrorFieldDecomposer.php`. Describe the actual call chain from an ingested update down to a single INSERT. State precisely: at the moment a row is about to be written to a child table that carries a `peer_type`/`peer_id`-style column pair, is the resolved peer identity ALREADY in hand in the writer as plain PHP scalars? If yes, name the exact variable/method/line. If no, say what it would take to get it.

2. **Every table the write path actually writes.** Does the write path write to ALL mirror tables, or only a curated subset? Look for a curated allow-list, a routing table, a "curated" concept (there is a `src/Schema/config/curated-methods.json` and a mirror catalog at `src/Schema/schema/mirror-catalog.json`). This matters enormously: a registry populated by ingest is only complete if ingest reaches every table that would get a foreign key. Report how the writer decides which tables it writes.

3. **The `fkClues` mechanism.** `MirrorFactWriter` reportedly returns an `fkClues` bucket when a foreign key fails. Read exactly how that works: is it a *detection after the fact* (an exception handler) or a *pre-write check*? Quote the relevant code. I want to know whether there is already a hook point that sees every would-be-written row and its column values.

4. **The `{base}_type` / `{base}_id` convention.** Using the executed schema rather than transcription, enumerate the actual discriminator column names in the shipped DDL (grep `src/Laravel/Migrations/*.php` for `*_type` columns, e.g. `peer_type`, `owner_type`, `host_id_type`, `to_id_type`, `from_id_type`, `saved_peer_id_type`, `reply_to_peer_id_type`, `recent_repliers_type`, `tf_attach_menu_bots_peer_type`, etc.). Group them by their `base`, and for each base note whether the matching `{base}_id` column also exists. Report the count per base.

5. **The real feasibility judgement.** Based on 1–4: could a single central registry population hook be added that would GUARANTEE one row per distinct `(peer_type, peer_id)` for every peer identity the ingest path resolves, such that adding a foreign key from a child table's `(account_id, peer_type, peer_id)` to the registry could never reject valid real data? Or is there a structural obstacle — e.g. tables reached by code paths that do not share one choke point, or peer identities that legitimately appear in a child row without ever having been separately "resolved" (so a registry row would never be written for them)? Name the obstacle concretely if one exists. This is the most important part of your report — be rigorous and honest, and if it is genuinely feasible say exactly why.

Useful context: `src/Schema/Mirror/MirrorRelationPlan.php` is the derived-relation source of truth and its `polymorphic()` method returns the polymorphic relations with a `reason` string; read its doc block (lines 60-175) and its `polymorphic()` implementation to understand the shape. Its doc block records a MEASURED count of 8 polymorphic relations on the 2026-10-04 tree, while a plan document claims 52 — I am re-deriving that number myself and you do not need to settle it, but do report anything you find that bears on it.

## WHAT TO RETURN

A prose report, under about 900 words, structured as the five numbered points above. For each, cite concrete `file.php:line` evidence. Do not speculate without labelling it as speculation. End with a one-paragraph verdict on point 5: FEASIBLE, FEASIBLE-WITH-A-NAMED-RESTRICTION, or NOT-FEASIBLE, and if the verdict is anything other than plain FEASIBLE, name the specific restriction or obstacle. Be concise and factual; no preamble.

I have enough. Compiling the report.

# Write-side report: peer-registry population

## 1. The write path

Two *distinct* write paths exist, not one.

**Path A — the mirror decomposer + writer** (bus updates, RPC results, chunks, and `UpdateIngestor`'s *child* rows):

`IngestConsumer` → `TeleframeClient::ingest` → `UpdateIngestor::ingest()` (`UpdateIngestor.php:317`, whole root in `DB::transaction` at :326) → `ingestImpl` → `writeMessage()` (:424) / `writeUpdate()` → `writeChildrenFromCatalog()` (:551) → `MirrorFactDecomposer::decomposeChildren()` (:559) → **`MirrorFactWriter::write()` (`UpdateIngestor.php:580`)**. Separately: `MirrorIngesterFactory::build()` (`MirrorIngesterFactory.php:73`, transaction :112) → `ingestNestedSources()` (:415) → `write()` (:428), and `MirrorUpdateIngester::ingest()` (`MirrorUpdateIngester.php:63-64`); `MirrorResultIngester::ingest()` (`MirrorResultIngester.php:99`); `MirrorChunkSync::sync()` (`MirrorChunkSync.php:63`).

The single INSERT is `MirrorFactWriter::placeRow()` → `$db->table($table)->upsert([$row], $primary)` (`MirrorFactWriter.php:1435`), reached from the loop at `:711`.

**Peer identity IS already in hand as plain scalars in the writer.** `$row` inside `placeRow()` is a flat `array<string,int|string|null>`, and `fillPeerHalf()` writes both halves of a pair into it: `$row[$column->name] = $isType ? $type : $id` (`MirrorFactDecomposer.php:615`), from `[$type,$id] = PeerShapeTool::normalize($value)` (:601). Verified by execution: a decomposed `message` yields `tf_messages_from_id` with `from_id_type,from_id_id` and `tf_messages_reply_to` with `reply_to_peer_id_type,reply_to_peer_id_id` as integers in the row array. `MirrorFactWriter` already reads them back off a row for the search index — `(int) $row['peer_type'], (int) $row['peer_id']` (`MirrorFactWriter.php:1255-1256`) — so the precedent for reading peer scalars inside the writer exists.

## 2. Which tables the write path writes

A **curated catalog**, not all265 `tf_*` tables. `mirror-catalog.json` holds **35 parent entries**; `MirrorTableResolver` expands those to **400 tables** (parents + synthesized children) reachable from ingest, verified by executing the resolver. The writer writes only what a decomposer produced for one of those — it has no allow-list itself, it just places the rows handed to it. Separately, **7 tables are written by bare `DB::table()` calls that bypass the writer entirely**: `tf_messages` / `tf_messages_service` (`UpdateIngestor.php:484`), `tf_updates*` (`:692`, `:922`, `:943`, `:954`, `:968`, `:981`) and `tf_message_search` (`MessageSearchIndexer.php:346`).

Critical gap: **5 of the 67 shipped tables carrying a `{base}_type`+`{base}_id` pair are reachable by no ingest path at all** — `tf_dialogs_folder`, `tf_messages_media`, `tf_messages_service_action`, `tf_channel_participants_peer`, `tf_channel_updates_dialog` (verified: absent from the400-table resolver set, absent from every writer call site; only `SafeDelete.php`/models name them).

## 3. `fkClues` — detection after the fact

Pure exception handler. In `write()` the `try` wraps only `placeRow()` (`:700-721`); the FK arm is `if (str_contains($message,'FOREIGN KEY') || …) { $fkClues[] = "{$table}: FK constraint failed — {$message}"; }` (`:723-724`). Nothing pre-checks FKs. The only pre-write filter is column-existence (`columnListing()`, `:686-694`).

There **is** a hook point that sees every would-be-written row with its full column values: the loop head `foreach ($rows as ['table' => $table, 'row' => $row])` (`:669`) — after `parentFirst()` ordering (`:667`) and before `placeRow()`. A registry upsert there would see `$row` exactly as it will be written. `indexSearchRow()` (:720) is the existing precedent for a per-row side-effect hook at that point.

## 4. Discriminator census (executed DDL)

Executed all 42 migrations on SQLite and introspected: **67 tables carry a `{base}_type`+`{base}_id` pair; 17 distinct bases**; 101 `*_type` column occurrences, of which `mime_type`(7), `venue_type`(3), `media_type`(1), `psa_type`(1) have **no** `_id` sibling — they are not pairs and are `TEXT`/`enum`, not peer shapes. Peer-shaped bases, count per base: `peer` 62 (62 of 64 `peer_type` tables pair; `tf_store_buckets`/`tf_store_backup_runs` do not), `from_id` 5, `venue` 3, `reply_to_peer_id` 2, `saved_peer_id` 2, `host_id` 2, `owner_id` 2, `released_by` 2, `theme_peer` 2, and1 each for `boost_peer`, `guestchat_via_from`, `message_peer`, `recent_repliers`, `saved_from_id`, `saved_from_peer`, `starref_peer`, `to_id`.

On the 8-vs-52 question: I re-derived `MirrorRelationPlan::fromConnection()` against the executed DDL — **`singleParent` 207, `polymorphic` 8, `unconstrained` 0**, confirming the docblock's 8, and the plan's 52 matches no definition I could reproduce (67 tables carry a pair; 17 bases). The 8 are all `tf_dialogs*` children, `tf_message_actions_users`, `tf_message_medias_ttl_seconds`.

## 5. Feasibility

**FEASIBLE-WITH-A-NAMED-RESTRICTION.** The mechanism is sound: the writer's per-row loop (`MirrorFactWriter.php:669`) sees every mirror-written row's peer halves as plain ints, and `indexSearchRow()` proves the hook shape works there. Two concrete obstacles. **(a) No single choke point.** `UpdateIngestor` writes `tf_messages`, `tf_messages_service` and five `tf_updates_*` children through bare `updateOrInsert` (`:484`, `:922-981`), and `MessageSearchIndexer` writes `tf_message_search` (`:346`) — none goes through `MirrorFactWriter`, so a hook there misses those peer identities. That is3 extra call sites, not an architectural blocker. **(b) Five pair-carrying tables are unreachable by any ingest path** (`tf_dialogs_folder`, `tf_messages_media`, `tf_messages_service_action`, `tf_channel_participants_peer`, `tf_channel_updates_dialog`) — an FK from them can never be satisfied by ingest, so it must not be created; and the registry can only ever mean "some child claimed this pair", never "this peer exists": `tf_users`, `tf_chats` and `tf_channels` all key `(account_id,id)` with no discriminator, and `tf_channels` is not even a catalog entry while `tf_chats.ctors` carries both `chat` and `channel` — so `peer_type` 2 and 3 share one row-space and are indistinguishable at the arm. Also note the registry must tolerate a defaulted `(0,0)` pair: `tf_messages_media`'s peer columns ship `->default(0)` and `placeRow()` explicitly refuses to fabricate 0/0 (`MirrorFactWriter.php:1312-1327`), so0/0 must be excluded from the registry or the FK becomes useless.
