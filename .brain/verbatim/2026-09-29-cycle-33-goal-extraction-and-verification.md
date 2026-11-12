You are an extraction agent for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. READ-ONLY analysis, plus writing ONE append-only file. Another agent is coding in the worktree RIGHT NOW — read freely, but write ONLY the file named at the end of this prompt, and do not touch the working tree.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

CONTEXT. This project runs a verbatim goal-driven cycle. The operator's raw words live byte-for-byte in `docs/verbatim.md` and `docs/verbatim/*.md` — NEVER edit those; they are marked `-whitespace` in .gitattributes and must not be reflowed. Extracted goals are indexed in `docs/verbatim-goals.md`, newest at the BOTTOM, appended by main-agent-adjacent extraction agents.

WHAT HAS ALREADY LANDED THIS SESSION (do NOT re-extract any of these):
- Cycle 31: the 9 mirror-catalog tables no shipped migration creates (now created by `2026_09_29_000100_create_tf_mirror_gap_tables.php`); `MirrorCatalogShipsInMigrationsTest` (catalog ⊆ shipped `Schema::create`); TlAnchorModel's dead `tl_data`/`constructor_id`; the 3 store models' missing `$primaryKey` (surrogate `account_id` + `HasStoreCompositeKey`).
- Cycle 32: the per-entry `HGETALL` in `IngestConsumer` (now one snapshot per `consumeOnce()` pass, `RouteTable::matchIn`); the `RouteTable::set()` docblock that promised a reload publish (corrected — the only subscriber discards anything but `kind: accounts`).
- `MirrorTableResolver` key derivation: explicit `"key"` in the catalog, `tf_business_chat_links` fixed to `link`, plus `MirrorResolverKeyMatchesShippedDdlTest` comparing all 37 tables. The 3 designer-key tables (tf_bot_infos, tf_saved_star_gifts, tf_channel_participants) are named as needing key DERIVATION, not DDL change.
- The "a test that constructs its own schema is a test of the author's imagination" campaign: `tests/Teleframe/StoreVaultDaemonCoverageTest.php`, `tests/Ingest/IngestQueryCoverageTest.php`, `tests/Control/DaemonAutoRegistrationTest.php`, `tests/Store/StoreModelPrimaryKeyTest.php` all now execute the real migration via `tests/Store/ShippedStoreSchema.php`. This exposed the live `DialogQuery` `top_message_id` bug.

YOUR JOB: find the NEXT goal (call it Cycle 33). A real, concrete, actionable piece of work the operator's words ask for, or that the code demonstrably contradicts, that is NOT already indexed and NOT already closed.

METHOD:
1. Read the LAST ~250 lines of `docs/verbatim-goals.md` so you know exactly what is covered. Respect the "Index-coverage notes" section — items marked NEVER re-extractable stay covered.
2. Read the operator's most recent notes: `docs/verbatim/2026-09-29-notes.md` and `docs/verbatim/2026-09-27-notes.md` first, then scan the rest of `docs/verbatim/*.md` for any directive the index does not cover.
3. VERIFY each candidate in the code before claiming it. A directive whose work already landed is NOT a goal. Read the code; do not trust an index entry or a doc comment as proof.
4. Rank candidates by blast radius x likelihood x cheapness and pick the WORST, not the first found.

STRONG LEADS ALREADY ON THE TABLE (verify, then either confirm them as the goal or rule them out with evidence — do not just restate them):
- `src/Teleframe/Ingest/Queries/MessageSearchQuery.php` is a leading-wildcard `LIKE` over `tf_messages`, the largest table a real host has. No index can fix a leading wildcard; it needs FULLTEXT or a search table. Named as deferred leftover in earlier cycles.
- The 3 designer-key tables above: tf_bot_infos and tf_saved_star_gifts ship an `id` that no constructor carries; tf_channel_participants ships a `channel_id` that exists only in the enclosing `channels.channelParticipant.chats` context. Rows never place. This is a key-DERIVATION mechanism that does not exist yet.
- Whether any OTHER test suite still hand-builds a shipped table's schema (grep `Schema::create`/`schema()->create` inside `tests/`).
- `docs/verbatim/2026-09-29-session-crashes.md` records session crashes — a crash that left real damage in the tree or a latent defect is a legitimate goal.

WRITE ONE FILE ONLY: append to `docs/verbatim-goals.md` a section at the very end:
  ## Cycle 33 — <short title> (extraction round, 2026-09-29)
Same voice and format as the existing cycles: title, then PROSE on what the finding is and why it is the top friction (not a task list), `###` subsections for sub-findings, concrete evidence with file:line, method names and real command output. A goal that cannot be checked by reading the code is not a goal. If there is real leftover work, end with "### Not started, named so it is not lost".

DO NOT: edit any other file; touch src/ or tests/; commit or push or `git add`; touch `docs/verbatim.md` or `docs/verbatim/*.md`; re-extract anything already indexed (grep the index to confirm absence before writing).

REPORT BACK:
1. The verbatim file:line and the operator's exact words anchoring the goal, quoted. If it is a code-reality finding with no verbatim anchor, say so and name the closest directive.
2. The one-line goal statement.
3. Concrete code evidence (file:line, method names, actual output you saw).
4. What you ruled OUT and why, one line each, including your verdict on each of the strong leads above.
5. The exact section you appended, pasted.

I'll start by reading the index and verbatims.

Now verifying the strong leads against code.

Cycle 32 already indexes the 3 designer-key tables. Need a new finding. Checking other hot paths.

Found a strong candidate. Verifying.

Now proving the UNION column mismatch at runtime.

Verified. Writing the section.

Done. Only `docs/verbatim-goals.md` was written; tree otherwise untouched.

## 1. Verbatim anchor

**Code-reality finding, no verbatim anchor** — `MessagesUnion` has never appeared in `docs/verbatim-goals.md` (`grep` → 0 hits). Closest directives, both general, neither naming this class:

- `docs/verbatim/2026-09-29-notes.md:261` — *"i need you to get back to brain insturction and continue the work to spot and solve any remaining problem so this work works as all verbatims are intended"*
- `docs/verbatim/2026-09-27-notes.md:628` — *"we must get ready for first version usage"*

## 2. Goal

`MessagesUnion::forPeer()` — the only shipped peer-history read query — emits a `select * … union all select *` over two tables of 22 and 13 columns, so it throws on every driver; fix the projection and replace the `toSql()`-substring test with an executed query.

## 3. Evidence

- `src/Teleframe/Repositories/MessagesUnion.php:26-28` — bare `*` on both sides, no projection.
- Shipped DDL: `2026_09_14_200010_create_tf_messages_tables.php:84` = **22** cols; `:414` = **13**. Diff: `message, from_scheduled, edit_hide, pinned, noforwards, invert_media, offline, video_processing_pending, paid_suggested_post_stars, paid_suggested_post_ton` only on `tf_messages`; `reactions_are_possible` only on `tf_messages_service`.
- Executed on sqlite with those shapes: `THROWS: SQLSTATE[HY000]: … SELECTs to the left and right of UNION ALL do not have the same number of result columns`
- Premise is falsified by its own cited mechanism: `src/Schema/Mirror/MirrorCtorSplitter.php:31-64` builds `tf_messages_service` by **intersecting** the catalog with the ctor's params — an intersection guarantees non-identity. The same false claim is repeated at `MessagesUnion.php:12`, `TfMessageService.php:16`, `TfMessage.php:17`, `2026_09_14_200010:16-18`.
- `tests/Schema/Mirror/MessagesUnionTest.php:14-18` calls `->toSql()` and never `->get()`; `vendor/bin/phpunit tests/Schema/Mirror/MessagesUnionTest.php` → `OK (1 test, 3 assertions)` — green over an unexecutable query. It is a verbatim copy of the plan's own snippet, `docs/superpowers/plans/2026-09-11-telegram-mirror-nf5-generator.md:2093-2107`.
- No caller: `grep -rn "MessagesUnion::" src/` → 1 line, the declaration itself.

## 4. Ruled out

- **`MessageSearchQuery` leading-wildcard `LIKE`** — real (`:26`) but deferred **twice** (Cycles 31 + 32 "Not started"); needs a migration on the file set Cycle 31 regenerates. Deferred, not re-extracted.
- **3 designer-key tables** — **confirmed still broken** (DDL matches the index exactly at `200041:186-191`, `200040:358-369`, `200031:72-80`) but **already indexed** as Cycle 32's second finding, which names the ALTER. Not re-extracted.
- **Other hand-built test schemas** — campaign **complete**: only fixture tables (`isolated_*`, `fake_tl_*`, throwaway `users`, generator string-assertions). No shipped table hand-built anywhere.
- **Crash residue** — `git status` = ` M AGENTS.md` only; 8 clean commits, no `xrevrange`, no half-written migration. No damage.
- **`DialogQuery::ordered()`** — clean; `pinned`/`top_message` are real columns (`200004:56,67`), `inFolder()` EXISTS correct.
- **`UserQuery`/`MessageQuery`** — clean; `bot`/`contact`/`self`, the EXISTS rewrites, and the 4-col peer index (`200010:115`) all agree with the DDL.

## 5. Appended section

`## Cycle 33 — the one shipped peer-history read query cannot run, and its only test asserts on a string (extraction round, 2026-09-29)` — full text pasted above in the append; it runs from the blank line after *"It is the next schema goal."* to the end of file, with subsections: the false premise + DDL proof, why the claim was never true, the test as the known failure mode, the ranking argument, the ruled-out list with evidence, and `### Not started, named so it is not lost` (the view/dataset/column-list decision, plus the executed-query requirement).
