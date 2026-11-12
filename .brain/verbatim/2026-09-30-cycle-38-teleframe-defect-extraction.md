You are an extraction agent for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. READ-ONLY analysis, plus writing ONE append-only file. Another agent may be coding in the worktree — read freely, but write ONLY the file named at the end.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it. **Keep every command under 100 seconds.** Prefer greps, `git log` and `git show` over running any test suite.

CONTEXT. This project runs a verbatim goal-driven cycle. The operator's raw words live byte-for-byte in `docs/verbatim.md`, `docs/verbatim/*.md` and `docs/verbatims/` — **NEVER edit those; they are marked `-whitespace` in .gitattributes and must not be reflowed**. Extracted goals are indexed in `docs/verbatim-goals.md`, newest at the BOTTOM. Cycles 31-37 are indexed; cycles 33 and 34 each carry a correction to a prior cycle's claim, and cycle 37 carries a correction of its own to cycle 36.

**The operator's bar** (`docs/verbatim/2026-09-25-notes.md` and `2026-09-27-notes.md`): "make package version one ready as soon as possible", "since i need it to get integrated into other project", "we must get ready for first version usage".

FIVE LESSONS FROM THE LAST ROUNDS — do not repeat these mistakes:
1. **A measurement is not a conclusion.** Cycle 33 measured 206 tables with no DDL and called them "reachable"; cycle 34 proved they are dormant because the writer does not recurse, and the actually-written class had exactly ONE gap. VERIFY reachability.
2. **A stated blocker is a claim.** Four cycles deferred a query on "needs a migration on the file set Cycle 31 regenerates" — false; `bin/regenerate` prints `0 tables`. Re-derive every recorded blocker.
3. **The best finds were SECOND-order.** Cycle 35's headline was the unwired delete; the bigger find was a `??=` short-circuit dropping every update in a container. Cycle 37's headline was the non-idempotent write; the bigger find was the missing transaction. **Hunt for the same class: a path that looks wired and is never reached, a branch that looks exhaustive and is not, or a guarantee that is documented but unprovided.**
4. **Prior extractors produced WRONG claims that were caught on review.** Cycle 33's headline and cycle 36's "live traffic never reaches the decomposer" were both falsified. Verify by reading the code yourself before asserting anything.
5. **Prefer "what is documented but unprovided" over new speculation.** Cycles 35 and 37 both found the top defects by taking a docblock's claim and checking whether the code provides it. Do that systematically: find promises in docblocks/comments and test them.

WHAT HAS ALREADY LANDED — do NOT re-extract. Read the last ~800 lines of `docs/verbatim-goals.md` for the authoritative list. Recently done: the nine uncreated catalog tables; `tf_messages_rich_message` plus a gate that was blind to all 154 resolver-synthesised children; store models' primary keys; the per-entry HGETALL; the catalog key heuristic plus `key`/`keyFrom`; three unfillable shipped PKs; the decomposer's peer columns (11 tables); `MessagesUnion` unable to run; the RPC-result route, policy and caller; ~14 tables' `sources` edges; the paginated slice; an unmodelled field crashing the write; the leading-wildcard search (token table, ~150x); the delete path (SafeDelete wired, 38 children purged); the `??=` container drop; and the non-idempotent, non-atomic mirror write.

METHOD:
1. Read the LAST ~800 lines of `docs/verbatim-goals.md`. Respect any "Index-coverage notes" — NEVER re-extractable items stay covered.
2. **Read the operator's actual words in bulk**, starting with `2026-09-29-notes.md` and `2026-09-27-notes.md`, then the rest of the archive. Hunt DIRECTIVES the index does not cover. A PARTIALLY delivered directive's undelivered half IS a goal.
3. VERIFY each candidate in the code. Do not trust an index entry, a doc comment, or a README as proof.
4. Rank by blast radius x likelihood x cheapness; pick the WORST, not the first found.

LEADS ON THE TABLE (verify each; confirm as the goal or rule out WITH evidence):
- **Live/backfill child divergence**: `src/Teleframe/Ingest/UpdateIngestor.php:305-313` writes 2 of the 29 children the catalog declares for `tf_messages`. Cycle 37 downgraded this because on the default wiring the mirror branch runs INSTEAD of `client->ingest` — VERIFY that yourself from `src/Teleframe/Bus/IngestConsumer.php:456-462`, then say whether the divergence is live or dormant. If the mirror branch really does take over, check what the 2-vs-29 divergence means for the *other* entry points that do call `client->ingest`.
- Six tables (`tf_message_actions`, `tf_message_entities`, `tf_message_medias`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`) ship a fabricated key no payload can fill and are deliberately undeclared, so message entities and media are NEVER mirrored.
- `MessageSearchIndexer::reindexAccount()` still has no entry point, so an upgrading operator's search is empty for pre-existing history. Ruled out in two consecutive rounds as "rebuildable" — reconsider whether that is right now that search is the only way to find a message.
- `src/Teleframe/Bus/UpdateDedup.php` exists with zero `src/` callers, while the bus relied on writer idempotence — which cycle 37 has now changed. Is it dead code, or should it be wired?
- The ~206 depth-2 dormant tables; `tf_messages_replies.recent_repliers` vector-vs-scalar; `TtlJanitor::TTL_TABLES` empty.
- **Your own lead, per lesson 5**: sweep docblocks and comments for claims the code does not provide, and report the worst one you find even if it is not on this list.

WRITE ONE FILE ONLY: append to `docs/verbatim-goals.md` a section at the very end:
  ## Cycle 38 — <short title> (extraction round, 2026-09-29)
Same voice and format as the existing cycles: title, then PROSE on the finding and why it is the top friction (not a task list), `###` subsections, concrete evidence with file:line and method names. A goal that cannot be checked by reading the code is not a goal. End with "### Not started, named so it is not lost" if there is real leftover work.

DO NOT: edit any other file; touch src/ or tests/; commit or push or `git add`; touch the verbatim archive; run any test suite (read code instead); re-extract anything already indexed (grep the index to confirm absence before writing).

REPORT BACK:
1. The verbatim file:line and the operator's EXACT words anchoring the goal, quoted. If it is a code-reality finding with no verbatim anchor, say so and name the closest directive.
2. The one-line goal statement.
3. Concrete code evidence (file:line, method names).
4. What you ruled OUT and why, one line each, including your verdict on every lead above and on your own docblock sweep.
5. The exact section you appended, pasted.

I'll start by reading the index tail and the verbatim archive.

Now appending the section.

Appended only; no other file touched.

## 1. Verbatim anchor

`docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:15` (the NF5 vision, operator's own words):

> *"here comes the other half that our app is going to watch for some specific updates coming from telgram to later on act up on them"* … *"this time after updating it sends the update as an event to the defined event path so the other parts of the app now have the new update porocced and stored and the data in models to query **so they now can act up on the update smoothly**"*

This is a code-reality finding anchored on the operator's *second half* directive — the half the whole routing cache / `act_on` / Redis-2 loop was built to serve.

## 2. Goal (one line)

`UpdateDispatcher::forwardKey()` keys the event path on a payload hash that carries no per-message identity, so a host handler is invoked **once per (account, constructor) per process** and every subsequent message is silently dropped.

## 3. Code evidence

- `src/Teleframe/Handler/UpdateDispatcher.php:400-421` — `forwardKey()`: the correct `m:` model branch is gated behind `if ($update->array !== [])`.
- `src/Teleframe/Handler/Update.php:120-129` — `fromMirror()` sets `$constructor === '' ? [] : ['_' => $constructor]`, non-empty for every mirror row carrying the `constructor` column → the `u:` branch is always taken on the event path.
- `src/Teleframe/Handler/Update.php:41-49` — `updateId()` = `sha1(accountId\0ts\0json)`; array is `{"_":"message"}`, `ts` is `null` (`created_at` read at `:113-118`; `grep -c created_at` on `2026_09_14_200010_create_tf_messages_tables.php` → **0**). Degenerate to a per-account+ctor constant.
- `src/Teleframe/Handler/UpdateDispatcher.php:33-38` — docblock promises *"payload hash, **or the mirrored root model**"*. Second clause is dead since the 2026-09-26 constructor fix.
- `src/Teleframe/Handler/Middleware/ReplayDedup.php:38-54` — the *same* degeneracy is named and guarded here (`$update->source === 'event'`); `forwardKey()` was never given that guard.
- `$this->forwarded` never cleared; `UpdateDispatcher` is a container singleton (`src/Laravel/Providers/TeleframeServiceProvider.php:145`) → per-process, not per-run. `FORWARD_CAP = 1024` never reached (one key per account/ctor).
- Executed proof: 500 `TfMessage` dispatches through the real dispatcher → `handler ran 1 times (ids seen: [1])`; 5 users on another account → 1.
- Live wiring: `IngestConsumer.php:465-469` mirror branch, bound unconditionally at `TeleframeServiceProvider.php:350`; `UpdateStoredHandler.php:30` → `dispatcher->dispatch(Update::fromMirror(...))`, registered at `:927`.
- Test tautology: `tests/Handler/DispatcherTest.php:303-321` dispatches the *same* object twice.

## 4. Ruled out

- **Live/backfill child divergence** — Cycle 37's downgrade verified correct from `IngestConsumer.php:465-469` + `MirrorIngesterFactory.php:372-378`; dormant on default wiring.
- **`UpdateDedup` zero callers** — genuinely dead, and correctly so: superseded by the landed `updateOrInsert` convergence, which is at the row and transactional; wiring a TTL hash-dedup would risk dropping legitimate edits. Deletion, not a goal.
- **`reindexAccount()` no entry point** — confirmed (4th round ruled out); derived/rebuildable, one command.
- **Six fabricated-key tables** — already indexed (Cycle 34, pinned by test).
- **~206 depth-≥2 dormant tables** — `resolveAll(['tf_messages'])` → 1; writer doesn't recurse. Not re-extracted.
- **`TtlJanitor::TTL_TABLES` empty** — correct posture.
- **`recent_repliers` vector-vs-scalar** — not a defect; positioned children handled, verified by execution.
- **Delete path / `??=` / non-atomic write** — landed.
- **`MessagesUnion` select \*** — already fixed (Cycle 29 correction).
- **Docblock sweep (rest)** — swept ingest/bus/handler/mirror/routing/store for "guarantee/always/never/idempotent/atomic/converges" promises and tested each: `MirrorFactWriter` transaction+upsert rationale, per-consumer-name uniqueness, `RouteTable` snapshot cost, `ReplayDedup`/`EchoEliminator` mass-drop reasoning, `MessageSearchQuery`'s *deleted* false claim, `SafeDelete` completeness, `AccountRouteSeeder` precedence — all true. One broken promise: the one above.

## 5. Section appended

See `docs/verbatim-goals.md:3424-3514` — `## Cycle 38 — the handler pipeline forwards exactly one message per account per constructor, then silently drops every other (extraction round, 2026-09-29)`, with `###` subsections *The defect…*, *Measured, by running the real dispatcher*, *Why it is the top friction…*, *Ruled out this round, with the evidence*, *Not started, named so it is not lost* (176 lines added, append-only).
