You are an L3 agent (child level L3 of an L0 orchestrator). You own ONE narrow measurement: how many of the mirror's ~40 message-reachable tables does a typical Telegram channel post actually touch? You produce a NUMBER and a document. You do NOT change any product code, you do NOT propose a redesign, you do NOT fix anything.

FIRST ACTION, before anything else: append a row to `docs/agent-registry.md` tail with these fields — id `decomposition-footprint`, level `L3`, rung `measurement`, parent `L0-orchestrator`, artifact `docs/schema/decomposition-footprint.md`, start time. Then proceed.

REPO: /home/me/Documents/projects/teleframe, branch main. THE TREE IS DIRTY AND OTHER AGENTS ARE EDITING IT RIGHT NOW. Never run `git add -A`, never commit, never revert, never `git checkout`/`stash`. Create exactly ONE new file: `docs/schema/decomposition-footprint.md`. Touch nothing else.

WHY THIS NUMBER MATTERS — it is the single input that decides a live architectural fork already recorded as D-034 in `docs/decisions.md` (read that section first; it names this measurement as the deciding input). The fork: keep full relational decomposition (up to 40 tables reachable per message, everything queryable) versus adopt Telegram's own TDLib hybrid (1 row + a payload blob + a denormalised text column; from `td/telegram/MessageDb.cpp`: `CREATE TABLE messages (dialog_id INT8, message_id INT8, ..., data BLOB, ..., text STRING, PRIMARY KEY (dialog_id, message_id))`). If a typical post touches only a handful of the 40 tables, decomposition is cheap and wins. If it touches most of them, the row multiplier is the problem and the hybrid deserves a hearing. **Nobody can decide this without a measurement.**

WHAT IS ALREADY MEASURED (do not redo this, build on it):
From `src/Schema/schema/mirror-shape.json`: 261 tables, 2032 columns, 467 FKs. Exactly 35 tables have a PK of exactly `(account_id, peer_type, peer_id, id)`; 4 more have that key plus one column (`tf_messages_entities`, `tf_messages_reply_markup_rows`, `tf_messages_reply_markup_rows_buttons`, `tf_messages_restriction_reason`); 36 tables have an FK to `tf_messages`/`tf_messages_service`. So the per-message UNION footprint is ~40 tables. The remaining ~221 are catalogue (peers, stickers, bots, settings). Write path: `src/Teleframe/Ingest/UpdateIngestor.php`, and fact writes go through `src/Schema/Mirror/MirrorFactWriter.php::write()`. The write strategy is `updateOrInsert` on the table's introspected primary key, and a key's children are PURGED and REWRITTEN on every write (`UpdateIngestor.php:818-821`) — so a message with N entities costs N rows rewritten per update, which is a multiplier that compounds.

YOUR TASK — get a real number, by whatever honest route is available, in this priority order:

ROUTE 1 (best — real data): is there a live or seeded database? Look for `TELEFRAME_PG=1`, `TELEFRAME_MYSQL_*`, and the Postgres track (`tests/Concerns/RunsPostgresMigrations.php`, `tests/Pg/`). Run the migrations into a scratch database named `tf_footprint_$RANDOM` (NEVER use a shared default database name — concurrent lanes drop each other's DB). Then replay realistic `messages.channelMessages` / `messages.messages` updates through the REAL ingest path and count distinct tables written per update. Instrument by wrapping `MirrorFactWriter` or by querying `information_schema` / sqlite_master for tables whose row count advanced, or by adding a counting decorator in a THROWAWAY script outside `src/` (put it in `/tmp`, never in the repo).

ROUTE 2 (defensible synthetic): if no database is reachable, drive the ingestor with a CONSTRUCTED but TL-ACCURATE `Message` constructor — take the real shape from `src/Schema/schema/sources/api_full.tl` (`message#7600b9d3`) and populate every field that a real channel post populates. **Model at least these distinct shapes separately, because they are the whole point of the measurement:**
  (a) plain text message, no entities, no media
  (b) text with entities (bold/italic/URL/code) → touches `tf_messages_entities`
  (c) text with a photo → touches `tf_message_medias` and the photos subtree
  (d) text with a reply → touches `tf_messages_reply_to`
  (e) text with a forward header → touches `tf_messages_fwd_from`
  (f) a message with an inline keyboard → touches the `tf_messages_reply_markup_rows*` chain
  (g) a channel post with a poll
  (h) a service message (join/leave) → the `tf_messages_service` union
Report per-shape table counts AND the weighted average under a stated distribution. **If you choose a distribution, state it and defend it — and report the UNWEIGHTED numbers too, so the reader can re-weight.** Never present a distribution-weighted number without the raw per-shape numbers beside it.

ROUTE 3 (worst, only if 1 and 2 fail): a static reachability walk — for each of the ~40 message-reachable tables, determine whether it is OPTIONAL (`flags.N?X` in the TL) or REQUIRED, and report the count of REQUIRED vs OPTIONAL. Be explicit that this is a static upper bound, not a measurement.

METHOD RULES:
- Every command bounded: `timeout -k 5 <secs> <cmd>`. A migration run gets 180s+. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- **NEVER fabricate a number.** If you cannot get Route 1, say so plainly and fall back. A clearly-labelled estimate is worth far more than a precise-looking invention, because a wrong number here would corrupt an architectural decision.
- Report the ROUTE you actually achieved, prominently, at the top.
- Cross-check the ~40 figure against `src/Schema/Mirror/MirrorTableResolver.php` and `MirrorCatalog.php` rather than trusting my summary — I derived it from a subagent and you are the independent check.

DELIVERABLE: `docs/schema/decomposition-footprint.md` containing: the ROUTE achieved; the method; the raw per-shape table counts; the weighted and unweighted averages; the ~40 figure independently verified (or corrected); the D-034 fork restated with your number plugged in as the deciding input, and a clear statement of which side the measurement favours with what confidence; and an explicit "WHAT WOULD CHANGE THIS NUMBER" section. Cross-reference D-034 by name.

RETURN: a report stating (1) which ROUTE you achieved; (2) the per-shape table counts and the weighted/unweighted averages, as numbers in your message body AND in the file; (3) whether you verified or corrected the ~40 figure; (4) which side of the fork the measurement favours, with confidence; (5) every command you ran with its exit code; (6) anything UNDETERMINED. Quote real command output. Never claim a measurement you did not take.

I'll start with the registration gate, then work the measurement.

Registered. Now reading D-034 and probing the tooling in parallel.

Postgres is live — **Route 1 is available**. Let me fan out read-only cross-checks in parallel while I drive the ingest path myself.

Two lanes running. Meanwhile I'll do my own independent cross-check of the ~40 figure (Route 3 groundwork) and probe the PG environment.

The shape file parses cleanly — 261 tables. Let me compute the ~40 figure myself independently.

FK extraction returned 0 — my key guess for the FK dict was wrong. Let me inspect the real shape.

**~40 VERIFIED independently — but the composition differs.** Let me check whether 40 is the *closure* or only the direct frontier.

Schema-permitted footprint is **41**, not 40 — `_buttons` is a 2-hop grandchild, and `tf_message_search` is keyed per-**token**. Now to Route 1. Let me collect the harness lane.

Still working. I'll investigate the harness myself in parallel — reading is cheap and unblocks me.

Clean harness: **schema-per-class**, not DB-per-class. I'll still use my own scratch DB per the brief. Let me check what exists.

`teleproto_night_test` is empty and I'm superuser-level. Creating my own scratch DB (never touching the shared one).

Scratch DB created. Now let me find the counting seam in the write path.

`write()` takes `['table'=>..,'row'=>..]` — that's an ideal counting seam. Let me check the TestCase boot and my harness lane.

Still running. Let me build the harness myself — reading `UpdateIngestor`'s constructor and write path.

`(new MirrorFactWriter)` is hardcoded — no DI seam. But `DB::listen()` captures every SQL statement, which is *better* evidence: engine truth, no code change. Let me check my harness lane for the fixture shape.

I'll build the harness myself in parallel rather than idle. Let me find an existing message-fixture to reuse.

I have a TL-accurate fixture. Let me verify the exact constructor names from the TL source before building payloads.

All constructors confirmed from TL (`messageMediaPhoto#e216eb63` at layer 227 — the brief's `#695150d7` was a different layer). Building the harness now.

**ROUTE 1 ACHIEVED** — real Postgres, real ingest path. But a major finding is already visible: ~18 `tf_updates_*` tables are a **per-update envelope**, not message-attributable. Let me get the full numbers and fix the row counting.

Two shapes look suspiciously thin — photo touched no media subtree, and the keyboard touched no rows chain. I must determine whether that's real or my fixture. Investigating.

The tables exist but weren't written. The repo has its own `MessageMediaReachesTheWriterTest` — let me use its fixture rather than trust mine.

Critical finding: the `tf_message_medias` subtree is reached via **`MirrorFactDecomposer` + catalog `sources`** (the backfill path), not via `UpdateIngestor::writeMessage` (realtime). The ~40 figure describes the *catalog* ceiling. I must measure both paths.

Now I understand the architecture: `tf_messages` declares 32 children. Let me read how the repo's own test drives the full catalog decomposition.

Now I have the exact recipe for path 2. Let me read the decomposer's construction and write the second probe.

`decompose()` returned 0 — I used it wrong. Let me read its actual contract.

`decompose()` returns `['rows'=>…,'clues'=>…]` and the children come from `decomposeChildren()`. Fixing the probe.

The catalog probe under-reaches because I'm mis-driving `decomposeChildren`. Let me read how the real path calls it, and mirror it exactly.

Found my bug: `decomposeChildren()` returns `['rows'=>…,'clues'=>…]`, and I iterated its *keys*. Fixing.

Now both paths measure correctly. Let me verify a striking asymmetry the numbers revealed: the realtime path wrote **no** media subtree, while the backfill path did — same payload.

**Confirmed asymmetry**: `MirrorNestedSourceWalker` is used by `MirrorResultIngester` (backfill) but **never** by `UpdateIngestor` (realtime), and `decomposeChildren` skips children with `parentTf !== $tfName` — which is exactly the `MessageMedia` node. Now the crucial row-count measurement.

A sibling lane added migrations mid-run, so the tenant-FK guard's pinned count (264) is now stale — the tree mutated under me. Not my defect to fix. Let me confirm and retry.

No migration changed — the guard is not schema-qualified, so it counted my **own** leftover `fp_scratch` schema from run 1 (264 + 264 ≈ 524). My residue. Cleaning up and re-running in a fresh DB.

Row deltas are clean and consistent with the search tokeniser. But `tf_updates` shows zero delta, which contradicts probe 1's 18 `tf_updates_*` statements. Let me check the actual DB state.

`tf_updates=0` — probe 3's payloads dropped `pts`/`pts_count`, which probe 1 had. Let me reconcile with a controlled A/B so the numbers are consistent.

A sibling lane (the NFC one registered minutes ago) has just added a `ReindexSearchCommand` to the provider without creating the class yet — the console kernel can't boot. I'll bypass artisan and drive `Migrator` directly so my measurement is immune to sibling churn.

The guard counts `tf_*` across the **whole database**, unqualified — so my second probe run collided with my own first probe's schema. Each probe needs its own fresh DB, exactly as the brief warned.

Now the picture is precise: `tf_updates` is keyed `(account_id, seq, position)` with default `seq=0`, so the envelope **upserts one row** — it's 18 *statements*, not row growth. Final clean run: fresh DB, all 8 shapes with real `pts`.

Definitive measurement captured. Let me collect the harness lane and run the final frontier split.

Both lanes independently confirm my numbers. Let me compute the weighted averages.
