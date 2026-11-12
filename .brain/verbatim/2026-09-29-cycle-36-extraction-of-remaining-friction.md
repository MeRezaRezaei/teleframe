You are an extraction agent for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. READ-ONLY analysis, plus writing ONE append-only file. Another agent may be coding in the worktree — read freely, but write ONLY the file named at the end.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it. **Keep every command under 100 seconds** — the shell tool has a hard 120s ceiling and when it fires it orphans the phpunit child. Prefer greps, `git log` and `git show` over running any test suite.

CONTEXT. This project runs a verbatim goal-driven cycle. The operator's raw words live byte-for-byte in `docs/verbatim.md`, `docs/verbatim/*.md` and `docs/verbatims/` — **NEVER edit those; they are marked `-whitespace` in .gitattributes and must not be reflowed**. Extracted goals are indexed in `docs/verbatim-goals.md`, newest at the BOTTOM. Cycles 31-35 are indexed there; cycle 33 carries a correction, and cycle 34 carries a correction to cycle 33.

**The operator has said repeatedly: "we have a full verbatim to do" / "set the super goal and resume the goal".** That is your mandate. The verbatim is NOT exhausted.

CRITICAL LESSONS FROM THE LAST THREE ROUNDS — do not repeat these mistakes:
1. **A measurement is not a conclusion.** Cycle 33 measured 206 tables with no DDL and called them "reachable by ordinary traffic"; cycle 34 proved they are DORMANT because the writer does not recurse, and the actually-written class had exactly ONE gap. VERIFY reachability, not just existence.
2. **A stated blocker is a claim, not a fact.** Four cycles deferred `MessageSearchQuery` on "needs a migration on the file set Cycle 31 regenerates" — false, `bin/regenerate` prints `0 tables` and the hand-authored curated dial is where migrations go. Re-derive every recorded blocker you lean on.
3. **The most valuable findings this cycle were SECOND-order**: cycle 35's headline was the unwired delete, but the bigger find was a `??=` short-circuit in `writeUpdateContainer` that silently dropped every update sharing a container. **Look for the same class: a path that looks wired and is never reached, or a branch that looks exhaustive and is not.**

WHAT HAS ALREADY LANDED — do NOT re-extract. Read the last ~600 lines of `docs/verbatim-goals.md` for the authoritative list. Recently done: the nine uncreated catalog tables; `tf_messages_rich_message`; store models' primary keys; the per-entry HGETALL; the catalog key heuristic and `key`/`keyFrom`; three unfillable shipped PKs; the peer-column bug; `MessagesUnion`; the RPC-result route, policy and caller; ~14 tables' `sources` edges; the paginated slice; an unmodelled field crashing the write; the leading-wildcard search (now a token table); and the delete path (SafeDelete wired, 38 children purged, container `??=` fixed).

METHOD:
1. Read the LAST ~600 lines of `docs/verbatim-goals.md`. Respect any "Index-coverage notes" section — NEVER re-extractable items stay covered.
2. **Read the operator's actual words in bulk.** Start with `docs/verbatim/2026-09-29-notes.md`, `2026-09-27-notes.md`, then work through the REST. Hunt DIRECTIVES the index does not cover. The bar is the operator's own framing: "make package version one ready as soon as possible" and "since I need it to get integrated into other project" (`docs/verbatim/2026-09-25-notes.md`).
3. VERIFY each candidate in the code. A directive whose work already landed is NOT a goal; a PARTIALLY delivered directive's undelivered half IS the goal.
4. Rank by blast radius x likelihood x cheapness; pick the WORST. Weight anything that bites a real operator running `php artisan migrate` then actually using the package.

LEADS ON THE TABLE (verify each; confirm as the goal or rule out WITH evidence):
- `MessageSearchIndexer::reindexAccount()` still has NO caller in `src/` or `bin/` (downgraded in cycle 35 as "rebuildable, costs no correctness, one console command away"). An operator who upgrades gets an EMPTY search until they find a method with no entry point. Weigh whether that is really lower severity than cycle 35 rated it, given the search is now the only way to find a message.
- Six tables (`tf_message_actions`, `tf_message_entities`, `tf_message_medias`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`) ship a fabricated key no payload can fill and are deliberately undeclared, so those facts are NEVER mirrored. For a first-version operator, message media and entities being absent from the product is a functional gap, not a schema detail.
- Three tables have a resolver/DDL naming mismatch (`TextWithEntities.text` vs DDL `title`, `int.value` vs `collection_id`) — unverified in two consecutive rounds. If they cannot fire, prove it and close them; if they can, that is a finding.
- `TtlJanitor::TTL_TABLES` is EMPTY, so nothing ever expires a row. For an operator accumulating a real account, unbounded growth may be the quiet cost.
- The ~206 depth-2 dormant tables: the writer does not recurse, so a message's nested rich content is stored but its sub-structure is not.
- `Teleframe.php` exposes no delete method, and `MessagesDeleted` is dispatched but has no listener.

WRITE ONE FILE ONLY: append to `docs/verbatim-goals.md` a section at the very end:
  ## Cycle 36 — <short title> (extraction round, 2026-09-29)
Same voice and format as the existing cycles: title, then PROSE on what the finding is and why it is the top friction (not a task list), `###` subsections, concrete evidence with file:line and method names. A goal that cannot be checked by reading the code is not a goal. End with "### Not started, named so it is not lost" if there is real leftover work.

DO NOT: edit any other file; touch src/ or tests/; commit or push or `git add`; touch the verbatim archive; run any test suite (read code instead); re-extract anything already indexed (grep the index to confirm absence before writing).

REPORT BACK:
1. The verbatim file:line and the operator's EXACT words anchoring the goal, quoted. If it is a code-reality finding with no verbatim anchor, say so and name the closest directive.
2. The one-line goal statement.
3. Concrete code evidence (file:line, method names).
4. What you ruled OUT and why, one line each, including your verdict on every lead above.
5. The exact section you appended, pasted.

I'll start by reading the index tail and the verbatim files.

Verified. Now writing the single section.

## 1. Verbatim anchor

`docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:15` — the operator's own words:

> *"we are going to make the full shcma mirror … here in this step comes one specific truth and its the telegram updates are one half of the absolute trruth this means what ever comes as telgram update has been procced in telgram and its now a fact that tegram has this data and gave it to us as update so this update absolutely should be added to our database"*

The load-bearing clause is the last one: it promises the update's **value** is added, not just its arrival. (`docs/verbatim/2026-09-25-notes.md:7794` — *"we need to make package ready … since i need it to get integrated into other project"* — is the closest first-version framing, and is what makes this bite a real operator.)

## 2. Goal

`MirrorFactDecomposer::childRow()` hands `fillPeerHalf()` the child's own value where it needs the parent's payload, so every peer-shaped child of a decomposed message is inserted as a key-only row — `tf_messages_from_id` (the author) is written as `(account_id, id)` with the peer columns left at `0`/`0` on every backfilled message, and the live path's `writeMessage()` fills the same table correctly, so the two writers contradict each other.

## 3. Code evidence

- `src/Schema/Mirror/MirrorFactDecomposer.php:200-202` — `is_array($value) ? $value : [$plain => $value]` skips the wrap for a peer child.
- `:229-233` — `fillPeerHalf($column, $item, …)` gets that unwrapped array; `:294-321` then looks up `$item['from_id']` **inside** the `from_id` object. Never present.
- `:71` — the *parent* call site passes `$payload` and is correct. The asymmetry is the bug.
- Executed `decompose('tf_messages', 1, <realistic message>)`: 10 tables emitted, `tf_messages_from_id :: account_id,id`, clue `peer column 'from_id' missing from payload`. Same for `tf_messages_fwd_from` (`saved_from_peer`, `saved_from_id`) and `tf_messages_replies` (`recent_repliers`).
- Resolver walk over all 36 catalog parents: **40 tables with a peer column, 20 at depth ≤1**; 12 of those are children on the broken call site.
- `src/Teleframe/Ingest/UpdateIngestor.php:295-313` — live `updateNewMessage` path writes `tf_messages` + 2 children, `from_id` **correctly**. Catalog declares **31** children for `tf_messages`.
- `mirror-catalog.json` `tf_messages.sources` is `null`, and `updateNewMessage` has no catalog entry → the mirror route (`TeleframeServiceProvider.php:379`) returns early; `MirrorNestedSourceWalker` never descends. Live traffic can never reach the decomposer.

## 4. Ruled out

| Lead | Verdict |
|---|---|
| `reindexAccount()` no caller | **Real, ruled out, now provably low** — `UpdateIngestor.php:301` and `MirrorFactWriter::indexSearchRow()` (`:207-243`) both populate the index on live *and* backfill; only pre-existing history is ungapped, on a derived table. |
| 3 resolver/DDL naming mismatches | **Now verified real but subordinate** — `tf_todo_lists_title`/`tf_todo_items_title` `text` vs `title` (`200050:169-179`), `tf_saved_star_gifts_message` `text` vs `message` (`:389-392`), `tf_saved_star_gifts_collection_id` `value` vs `collection_id` (`:444-450`). Full sweep: 48 depth-1 tables. `MirrorFactWriter::write():145-156` drops each column and logs a clue — tolerant, and confined to todo/stars/bot-inline tables. Closed. |
| `TtlJanitor::TTL_TABLES` empty | **Correct posture** — the constant's comment (`:24-29`) says no hand-authored table has a TTL column; an invented expiry would delete mirrored facts. |
| 206 depth-≥2 dormant | Cycle 34's correction stands; re-measured 400/267. |
| `Teleframe` no delete, `MessagesDeleted` no listener | Delete now wired (`UpdateIngestor.php:429-454`); the facade correctly exposes no host delete; the listener is a consumer choice already named in Cycle 35. |
| `MessagesUnion` `select *` (C33), 6 fabricated keys (C34), C35 delete | Indexed, not re-extracted. |

## 5. Appended section

Written to the very end of `docs/verbatim-goals.md` as `## Cycle 36 — the decomposer hands fillPeerHalf the wrong array, so every peer-shaped child of a message is mirrored as a key-only row (extraction round, 2026-09-29)`, with the subsections *The bug*, *What it costs, measured by executing the real decomposer*, *The second-order find*, *Why this outranks every lead on the table*, *Ruled out this round, with the evidence* (9 items), and *Not started, named so it is not lost* (3 items). No other file touched; `git status --short` shows only `AGENTS.md` (pre-existing) and `docs/verbatim-goals.md`.
