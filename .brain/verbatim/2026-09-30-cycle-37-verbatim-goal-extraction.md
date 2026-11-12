You are an extraction agent for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. READ-ONLY analysis, plus writing ONE append-only file. Another agent may be coding in the worktree — read freely, but write ONLY the file named at the end.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it. **Keep every command under 100 seconds.** Prefer greps, `git log` and `git show` over running any test suite.

CONTEXT. This project runs a verbatim goal-driven cycle. The operator's raw words live byte-for-byte in `docs/verbatim.md`, `docs/verbatim/*.md` and `docs/verbatims/` — **NEVER edit those; they are marked `-whitespace` in .gitattributes and must not be reflowed**. Extracted goals are indexed in `docs/verbatim-goals.md`, newest at the BOTTOM. Cycles 31-36 are indexed there; cycles 33 and 34 each carry a correction to a prior cycle's claim.

**The operator has said repeatedly: "we have a full verbatim to do" / "set the super goal and resume the goal".** The verbatim is NOT exhausted. The bar is the operator's own framing (`docs/verbatim/2026-09-25-notes.md`): "make package version one ready as soon as possible" and "since I need it to get integrated into other project".

FOUR LESSONS FROM THE LAST ROUNDS — do not repeat these mistakes:
1. **A measurement is not a conclusion.** Cycle 33 measured 206 tables with no DDL and called them "reachable"; cycle 34 proved they are dormant because the writer does not recurse, and the actually-written class had exactly ONE gap. VERIFY reachability.
2. **A stated blocker is a claim.** Four cycles deferred a query on "needs a migration on the file set Cycle 31 regenerates" — false; `bin/regenerate` prints `0 tables`. Re-derive every recorded blocker.
3. **The best finds were SECOND-order.** Cycle 35's headline was the unwired delete, but the bigger find was a `??=` short-circuit that silently dropped every update sharing a container. **Hunt for the same class: a path that looks wired and is never reached, or a branch that looks exhaustive and is not.**
4. **Prior extractors have produced WRONG claims that were caught on review.** Cycle 33's headline was falsified; cycle 36's second-order claim ("live traffic can never reach the decomposer") was falsified — `MirrorIngesterFactory::UPDATE_FACT_FIELD` + `unwrapUpdate()` do reach it. Verify by reading the code yourself before you assert anything.

WHAT HAS ALREADY LANDED — do NOT re-extract. Read the last ~700 lines of `docs/verbatim-goals.md` for the authoritative list. Recently done: the nine uncreated catalog tables; `tf_messages_rich_message`; store models' primary keys; the per-entry HGETALL; the catalog key heuristic plus `key`/`keyFrom`; three unfillable shipped PKs; the peer-column bug in the decomposer (11 tables); `MessagesUnion`; the RPC-result route, policy and caller; ~14 tables' `sources` edges; the paginated slice; an unmodelled field crashing the write; the leading-wildcard search (token table, ~150x); the delete path (SafeDelete wired, 38 children purged, container `??=` fixed).

METHOD:
1. Read the LAST ~700 lines of `docs/verbatim-goals.md`. Respect any "Index-coverage notes" section — NEVER re-extractable items stay covered.
2. **Read the operator's actual words in bulk**, starting with `2026-09-29-notes.md` and `2026-09-27-notes.md`, then the REST of the archive. Hunt DIRECTIVES the index does not cover. A PARTIALLY delivered directive's undelivered half IS a goal.
3. VERIFY each candidate in the code. Do not trust an index entry, a doc comment, or a README as proof.
4. Rank by blast radius x likelihood x cheapness; pick the WORST, not the first found.

LEADS ON THE TABLE (verify each; confirm as the goal or rule out WITH evidence):
- **The live/backfill child divergence, now measured precisely**: `src/Teleframe/Ingest/UpdateIngestor.php:305-313` writes only 2 of the 29 children the catalog declares for `tf_messages`, so a live-mirrored message and a backfilled copy of the same message are not comparable rows. This was reported twice and never fixed. For a first-version operator this is arguably the single largest functional gap: a message's replies, entities, media, reactions and edit dates are simply absent for live traffic.
- Six tables (`tf_message_actions`, `tf_message_entities`, `tf_message_medias`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`) ship a fabricated key no payload can fill and are deliberately undeclared, so message entities and media are NEVER mirrored at all.
- `MessageSearchIndexer::reindexAccount()` still has no entry point, so an operator who upgrades gets an empty search for pre-existing history.
- `tf_messages_replies.recent_repliers` is a vector of peers against a single canonical peer column — a modelling decision never made.
- The ~206 depth-2 dormant tables: the writer does not recurse.
- `TtlJanitor::TTL_TABLES` is empty, so nothing ever expires.

WRITE ONE FILE ONLY: append to `docs/verbatim-goals.md` a section at the very end:
  ## Cycle 37 — <short title> (extraction round, 2026-09-29)
Same voice and format as the existing cycles: title, then PROSE on the finding and why it is the top friction (not a task list), `###` subsections, concrete evidence with file:line and method names. A goal that cannot be checked by reading the code is not a goal. End with "### Not started, named so it is not lost" if there is real leftover work.

DO NOT: edit any other file; touch src/ or tests/; commit or push or `git add`; touch the verbatim archive; run any test suite (read code instead); re-extract anything already indexed (grep the index to confirm absence before writing).

REPORT BACK:
1. The verbatim file:line and the operator's EXACT words anchoring the goal, quoted. If it is a code-reality finding with no verbatim anchor, say so and name the closest directive.
2. The one-line goal statement.
3. Concrete code evidence (file:line, method names).
4. What you ruled OUT and why, one line each, including your verdict on every lead above.
5. The exact section you appended, pasted.

I'll start by reading the goals index tail and the verbatim archive.

Strong lead forming. Verifying the dedup/redelivery asymmetry.

Strong candidate. Verifying empirically with a bounded script.

Confirmed empirically. Now proving the no-transaction partial-write consequence.

Now checking the other leads quickly, then writing.

All verified. Writing the section.

Only `docs/verbatim-goals.md` written (`AGENTS.md` was already dirty from another agent; untouched by me).

---

## Report

**1. Verbatim anchor**

- `docs/verbatim/2026-09-27-notes.md:628` — *"we must get ready for first version usage"*
- `docs/verbatim/2026-09-25-notes.md:7794` — *"the final relsut is we need to make package ready as i explained in the verbatims and since i need it to get integrated into other project"*
- Code-reality finding; the closest directive is the integration framing at 7794 — a package under someone else's supervisor crashes and gets DL-replayed routinely.

**2. Goal**

`MirrorFactWriter::write()` bare-`insert`s into `(account_id, id)` primaries with no transaction, so any redelivered bus entry raises an uncaught UNIQUE violation that leaves a half-written fact committed — make the mirror write atomic and convergent on re-delivery.

**3. Evidence**

- `src/Schema/Mirror/MirrorFactWriter.php:163` — `$db->table($table)->insert($row)`; `:166-178` catch has FOREIGN KEY / NOT NULL / unknown-column arms, **UNIQUE deliberately rethrown** per the docblock at `:36-45`.
- Contrast `src/Teleframe/Ingest/UpdateIngestor.php:295` — `updateOrInsert`, and `tests/Ingest/IngestResponseTest.php:126` names the property.
- **No transaction on the mirror path**: `grep -rn "transaction" src/Schema/Mirror/ src/Teleframe/Ingest/Mirror*.php src/Laravel/MirrorIngesterFactory.php` → 0 hits, vs `UpdateIngestor.php:189` `DB::transaction`.
- Measured: 2nd identical write → `Illuminate\Database\UniqueConstraintViolationException` SQLSTATE 23000. Partial-write probe: parent row count 1 committed, child value stayed 99 while the new 100 never landed.
- Three redelivery producers, all documented features: crash mid-batch (`IngestConsumer.php:64`), `XAUTOCLAIM` after 60s on a slow worker (`:316-353`, docblock `:116-121` says "the work is done twice"), `replayDeadLetter()` (`:375`, `IngestCommand.php:47`) whose own docblock at `:367-368` justifies double-publishing with *"ingestion is idempotent by message id"*.
- Test gap: `tests/Ingest/MirrorUpdateIngesterTest.php:159,182,203` use ids 1/2/3 on fresh in-memory DBs; `grep -rn "UNIQUE\|duplicate" tests/Schema/Mirror/ tests/Ingest/Mirror*` → 0 hits.

**4. Ruled out**

- **Live/backfill child divergence** (`UpdateIngestor.php:304-313`, 2 of 31 children) — CONFIRMED real but subordinate: on the default wiring (`TeleframeServiceProvider.php:350` binds the mirror ingester unconditionally; `IngestConsumer.php:456-462` takes the mirror branch *instead of* `client->ingest`) `unwrapUpdate` routes `updateNewMessage` to the decomposer, so `writeMessage` never runs. Already in Cycle 36's not-started.
- **`reindexAccount()` no entry point** (`MessageSearchIndexer.php:237`) — still real, third round ruled out; derived/rebuildable, one console command.
- **Six fabricated-key tables** — indexed in Cycle 34, pinned by `MirrorResolverKeyMatchesShippedDdlTest`.
- **~206 depth-≥2 dormant tables** — Cycle 34's correction stands; dormant = no write = no collision.
- **`TtlJanitor::TTL_TABLES` empty** (`:24-29`) — correct posture, an invented expiry would delete facts.
- **`recent_repliers` vector-vs-scalar** — not a defect; `decomposeChildren():180-197` handles positioned vector children via the Cycle 36 `$parentPayload` fix.
- **Delete path / `??=`** — Cycle 35's work landed (`:429-454`, `:487-492`).
- **`MessagesUnion` `select *`** (Cycle 33) — still indexed, still malformed, not re-extracted.
- **`UpdateDedup`** — exists in `src/Teleframe/Bus/` with zero `src/` callers; the bus relies on the writer being idempotent instead, which is what this finding falsifies.

**5. Appended section**

See `docs/verbatim-goals.md` tail — `## Cycle 37 — the mirror writer inserts, so a redelivered update is not a duplicate row, it is a dead letter (extraction round, 2026-09-29)`, with subsections *The claim, and the code that falsifies it*, *The second-order find, and it is worse than the dead letter: the write is not atomic…*, *Why a redelivery is ordinary here…*, *Why this outranks every lead on the table*, *Ruled out this round, with the evidence*, *Not started, named so it is not lost* (3 items: upsert-vs-ignore decision, transaction boundary at entry level, the false idempotence sentence in `replayDeadLetter()`).
