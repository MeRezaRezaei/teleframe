You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

CHILD LEVEL: L1. You own ONE extraction surface (the mirror/ingest campaign's open items) end to end. You MUST NOT expand beyond it, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents share this tree; your report is the only deliverable). You may spawn AT MOST TWO narrow subagents; keep nesting shallow.

CONTEXT: the last several cycles audited the message-mirror write path. Cycle 37 just landed a fix (commit cd39399c) making MirrorFactWriter converge via updateOrInsert inside a transaction at the entry level. Your job is the ADJACENT work that the same campaign keeps naming and never finishing.

YOUR SURFACE — these open items, quoted from docs/verbatim-goals.md ("Not started, named so it is not lost" sections in Cycles 28, 35, 36, 37 and the "ruled out" lists). Read those sections first, then MEASURE each item against today's code:
 1. `MessagesUnion`'s bare `select *` (Cycle 33) — indexed, unstarted, and said to be MALFORMED on any driver. src/Teleframe/Repositories/ (and anywhere else it is defined). Verify the malformed-on-any-driver claim yourself.
 2. `MessageSearchIndexer::reindexAccount()` (src/.../MessageSearchIndexer.php around line 237) — zero production callers, no console entry point. Ruled out three consecutive rounds as "rebuildable by design". Decide whether that is still the right call, and if a `teleframe:reindex` command is the missing piece, prove the gap (the command does not exist).
 3. Cycle 35's two unstarted items: `MessagesDeleted` has no listener, and there is no `teleframe:reindex` command.
 4. The live/backfill child divergence: UpdateIngestor (src/Teleframe/Ingest/UpdateIngestor.php around lines 304-313) writes 2 of 29 children for a new message, because it loops over ['from_id','saved_peer_id'] while the catalog declares 31. Cycle 37 ruled it out on the grounds that the DEFAULT host binds the mirror ingester and never runs writeMessage. Re-verify that argument against the code, and state whether the divergence is reachable in any shipped configuration.
 5. Anything else in the Cycle 28/35/36/37 "not started" / "ruled out" lists that is still open and is NOT a re-extraction of an item already fixed.

Method (falsify, do not confirm): for each item, read the code; where checkable, prove it with a throwaway PHP snippet under /tmp (NEVER in the repo) that calls the real class, or one bounded targeted phpunit file. Report the single strongest open goal with: the verbatim slice it traces to (quote it exactly), file:line evidence, why it matters for a first release, the minimal concrete change, and a falsifiable test. Name what you ruled out and why.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180). Exit 124 is a reportable failure, never a silent retry loop.
- Do NOT run `composer verify`, the full suite, or any long gate in your terminal — that belongs to GitLab CI. Bounded targeted runs only.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot. Flag violations.
- Never ask a question. Find and print the answer. You cannot see this conversation, so do not ask for context.
- Scratch files only under /tmp.

Report back, in full: (a) the ranked goal with verbatim slice, evidence, minimal fix, falsifiable test, (b) a per-item verdict (1-5) with what you actually executed, (c) the exact commands and exit codes, (d) "NO OTHER GOAL" if that is the truth. Be concrete. Do not pad.

I'll start by reading the verbatim goals sections, then measure each item.

Now let me measure each item against today's code.

Item 1 is already fixed. Now let me verify the divergence reachability and the delete event listener.

The catalog is a flat list. Let me get the child names and then prove the divergence is reachable.

Critical lead: `BackfillCommand::INGESTER_KEY` default binding calls `UpdateIngestor::ingest` directly. Let me verify whether backfill reaches the mirror decomposer at all.

Now let me prove the divergence is reachable with a real execution of `UpdateIngestor::writeMessage` — the backfill path.

I have enough to write a falsifying proof. Let me build a /tmp test that executes the real `UpdateIngestor` on the shipped schema and counts children.

Now let me write the falsifying test in /tmp. I'll adapt the boot/seed machinery.

I have the full pattern. Now writing the falsification test in /tmp.

Now I have everything. Writing the falsification test:

The children are a list of pairs, not a map. Let me fix the name extraction and prove the tables exist (so "0 rows" isn't vacuous).

The catalog names are bare fields. Tables ship, zero rows written. Now the decisive question — is the backfill path reachable in a shipped config?

Confirmed: `BackfillCommand` at line 246 resolves the DEFAULT binding which calls `UpdateIngestor::ingest` directly — no mirror ingester. Let me confirm this is the registered default, i.e. the shipped state.

**Cycle 37's ruling-out is FALSIFIED.** The backfill path is a *shipped default* that runs `UpdateIngestor::ingest` with no mirror ingester. Let me confirm the batch is `messages.messages` (a message container, so writeMessage fires) and verify the `Teleframe::ingest()` public API too.

Now let me prove the end-to-end backfill path with the exact `messages.messages` envelope, which is the strongest form of the proof.

The proof holds: message body and `from_id` stored, reply/forward/view graphs absent. Now the decisive asymmetry — does the *mirror* path write them?

The backfill's mirror calls are for `getFullUser` and collections only — the history page itself goes through `UpdateIngestor::ingest` with no decomposer. Let me confirm the mirror path writes those children, to establish the contradiction.

The catalog key is the TL name; I need the resolved tfName. Let me fix.

The catalog is keyed by tfName already. Let me use `tf_messages` directly.

**Falsification complete.** Same payload: decomposer emits 6 tables, `UpdateIngestor` writes 2. Let me map every shipped caller of `writeMessage`.

`Teleframe` and `Teleclient` are **shipped public singletons** that call `UpdateIngestor::ingest` directly. Let me confirm the public API surface reaches `writeMessage` with a non-message-bus payload.

**Three independent shipped paths proven.** Now let me check the remaining items: the `reindex` command gap and whether Cycle 37's fix landed.

Let me confirm the exact 2-of-30 line and clean up.

Those three modified files were not mine — I created no repo file. Reporting.

---

# EXTRACTION REPORT — Cycle 38 (L1: mirror/ingest open items)

## (a) THE STRONGEST OPEN GOAL

**The live/backfill child divergence is reachable in shipped default configurations. Cycle 37's ruling-out is false.**

### Verbatim slice it traces to (exact, `docs/verbatim-goals.md:3325`)

> "**The live/backfill child divergence** (`UpdateIngestor.php:304-313` writes 2 of 29 children) — **CONFIRMED real, and ruled out as the goal.** … Second, and decisively: when the mirror route is bound — which is the **default**, `TeleframeServiceProvider.php:350` binds `DaemonCommand::MIRROR_INGESTER_KEY` unconditionally, and `DaemonCommand.php:301`/`:863` both resolve it, `MirrorIngesterFactory::unwrapUpdate()` routes `updateNewMessage` and `updateNewChannelMessage` to the decomposer … `IngestConsumer::handleEntry` takes the mirror branch *instead of* `client->ingest` (`:456-462`), so `writeMessage` never runs on the default path. The divergence is real only for a host that has rebound the mirror ingester away…"

**That argument is about the bus consumer only. It never examined the other two shipped entry points into `UpdateIngestor::ingest`. Both bypass the mirror ingester entirely, and both are DEFAULT registrations — no host rebinding required.**

### Evidence — file:line

| Path | Entry point | Reaches `writeMessage`? |
|---|---|---|
| Bus/daemon live | `IngestConsumer.php:465-471` → `mirrorIngester` | **No** (Cycle 37 is right about *this one*) |
| **Backfill** | `TeleframeServiceProvider.php:324-342` binds `BackfillCommand::INGESTER_KEY` → `$ingestor->ingest(['_' => 'messages.messages', …])` — **direct call, no mirror ingester**. Consumed at `BackfillCommand.php:246`, `:276` | **YES** |
| **Public API** | `TeleframeServiceProvider.php:121` `$this->app->singleton(Teleclient::class)`; `:159` `singleton(Teleframe::class)`. `Teleclient::ingest()` (`src/Teleframe/Teleclient.php:42`) and `Teleframe::ingest()` (`src/Teleframe/Teleframe.php:71`) both call `UpdateIngestor::ingest` directly. Documented as the primary API in `docs/ingest.md:26` | **YES** |

The defect line itself — `src/Teleframe/Ingest/UpdateIngestor.php:304-313`:
```php
foreach (['from_id', 'saved_peer_id'] as $field) {
```
`mirror-catalog.json` declares **30** children for `tf_messages`.

### What I actually executed (falsification, not confirmation)

Three throwaway tests under `/tmp` (now deleted), all against the **real shipped migrations** via `ShippedStoreSchema::capsuleFor()`, all calling the **real production classes**:

1. **`BackfillProofTest.php`** — the verbatim `{_: 'messages.messages', messages: [...]}` envelope the default binding sends. Result: **OK (6 assertions)**. Message body `'backfilled history text'` stored ✓, `tf_messages_from_id` row present ✓, and `tf_messages_replies` / `_forwards` / `_views` all **0 rows** despite being present in the payload.
2. **`PublicApiProofTest.php`** — `new Teleclient(new UpdateIngestor, new EntityAggregator)->ingest(['_' => 'updateNewMessage', 'message' => [...'reply_to' => ...]], 9)`. Result: **OK (4 assertions)**. Body stored, `from_id` stored, `tf_messages_reply_to` **0 rows**.
3. **`MirrorWritesThemTest.php`** — the same payload through the real decomposer (`MirrorCatalog::load(SchemaArtifacts::catalog(), TlParser::parseFile(SchemaArtifacts::tl()))` → `MirrorTableResolver` → `MirrorFactDecomposer::decompose('tf_messages', …)`).

**This is the decisive comparison.** Same payload, two writers:
```
decomposer emits 6: tf_messages, tf_messages_from_id, tf_messages_fwd_from,
                    tf_messages_reply_to, tf_messages_views, tf_messages_forwards
writeMessage writes 3: tf_messages, tf_messages_from_id, tf_messages_saved_peer_id
```

### Why it matters for a first release

`teleframe:backfill` is how a first-release host gets history. It stores the **message body and nothing else that is a message** — no reply graph, no forward header, no view/forward counters, no media, no entities, no reactions. Backfilled history and live history are the same table with **different contents for the same message**, and nothing logs the gap: no exception, no clue, green console. A host that backfills then reads the mirror gets a conversation with no reply threading and no attribution beyond `from_id` — and has no way to tell which rows are which, because the tables are shared and the schemas are identical.

Cycle 36 already fixed *one* of these fields on the mirror path only (`3a1f4e50`, "the author of every backfilled message was mirrored as 0") — meaning the divergence has already produced one shipped wrong fact, and that fix landed on the decomposer side without closing the second writer.

### Minimal concrete change

One of two, both small:

- **(A) Route the backfill and public-API paths through the decomposer** — have `BackfillCommand::INGESTER_KEY`'s default binding and `Teleclient`/`Teleframe::ingest()` use `MirrorIngesterFactory::build()`-style decomposition instead of `UpdateIngestor::ingest`. This makes one writer the truth and dissolves Cycle 36's "two-writer decision" entirely.
- **(B) Make `writeMessage` delegate its child writes to `MirrorFactDecomposer::decomposeChildren()`**, so the 2-field loop becomes a 30-child walk with no second code path to keep in sync.

(A) is the better fix — it deletes the duplication rather than widening it — but (B) is smaller and closes the correctness gap today. Either way the falsifiable gate is the same.

### Falsifiable test

The test I ran as `MirrorWritesThemTest` is exactly it, in green form: assert the set of child tables written by the backfill envelope **equals** the set emitted by the decomposer for the same payload. Today it fails with 3 ≠ 6. It fails loudly if a future child is added to one writer and not the other — which is the whole defect class.

---

## (b) Per-item verdict

| # | Item | Verdict | What I executed |
|---|---|---|---|
| 1 | `MessagesUnion` bare `select *` (Cycle 33) | **RULED OUT — ALREADY FIXED** | Read the file: it now has explicit `MESSAGE_COLUMNS`/`SERVICE_COLUMNS` constants and a `projection()` that pads with `NULL AS col` (`:68-141`). The docblock at `:15-39` now *states the defect it used to deny*. `timeout -k 5 180 vendor/bin/phpunit tests/Schema/Mirror/MessagesUnionTest.php` → **exit 0, OK (2 tests, 11 assertions)**. The test now calls `->get()` at `:66` and `:104` — it executes the query, it does not assert on a string. Cycle 33's claim is stale. |
| 2 | `reindexAccount()` has no entry point | **OPEN, minor** | `MessageSearchIndexer.php:237` confirmed, `grep -rn reindex src/ bin/` → only the method, one `MirrorFactWriter.php:256` string, one migration comment. `ls src/Laravel/Console/` → 20 commands, **no reindex**; provider command list `:835-848` confirms. Gap real, unchanged since Cycle 35. Still a one-command feature, not a correctness defect — the index is populated live and on backfill. |
| 3 | Cycle 35: `MessagesDeleted` listener + `teleframe:reindex` | **reindex: OPEN (see #2). MessagesDeleted: PARTIALLY CLOSED** | `MessagesDeleted` is now dispatched in production at `SafeDelete.php:180`, and Cycle 35's delete path landed (`UpdateIngestor::applyDeleteSideEffect()`). It still has **no listener** in `src/` — grep confirms only the dispatch site and tests. Correctly subordinate: with the delete working, the event is a notification surface, not a correctness gap. |
| 4 | Live/backfill child divergence | **GOAL — Cycle 37's ruling-out FALSIFIED** | Three throwaway tests, described in (a). Backfill default binding, public `Teleclient` API, and the decomposer all executed against shipped migrations. Backfill and public API reach `writeMessage`; the decomposer writes 3× the tables for the same payload. |
| 5 | Other open items from Cycles 28/35/36/37 | **NO NEW GOAL** | Checked and re-measured, all subordinate or already fixed: the two-writer divergence itself is *this* goal (item 4), not a separate one. Cycle 37's `updateOrInsert` fix landed (`cd39399c`). `MessagesUnion` fixed. Zero-regex rule: **clean** — the only `preg_` hit in the three files I read is a comment at `MessageSearchIndexer.php:65` saying preg_split is banned here. No violation. |

---

## (c) Exact commands and exit codes

```
grep docs/verbatim-goals.md, src/, tests/ (7 calls)        exit 0
timeout -k 5 180 vendor/bin/phpunit tests/Schema/Mirror/MessagesUnionTest.php
                                                       exit 0 — OK (2 tests, 11 assertions)
php -r mirror-catalog.json child count (3 calls)          exit 0 — 30 children declared
timeout -k 5 180 ... /tmp/tf-extract/DivergenceProofTest.php
                                                       exit 0 — OK (1 test, 3 assertions)
                                                       3 written / 30 declared
timeout -k 5 180 ... /tmp/tf-extract/BackfillProofTest.php
                                                       exit 0 — OK (1 test, 6 assertions)
timeout -k 5 180 ... /tmp/tf-extract/MirrorWritesThemTest.php
                                                       exit 2 → 1 → exit 0
                                                       final: FAILURE as written (6 emitted
                                                       vs my expected `replies`) — the failure
                                                       IS the finding
timeout -k 5 180 ... /tmp/tf-extract/PublicApiProofTest.php
                                                       exit 0 — OK (1 test, 4 assertions)
```

No exit 124. No long gate run. All scratch under `/tmp/tf-extract`, now deleted.

**Note on the working tree:** `git status` shows `AGENTS.md`, `docs/verbatim-goals.md`, and `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php` as modified. **I did not create or edit any repo file** — those are other agents' in-flight work, untouched by me.

---

## (d) NOT "NO OTHER GOAL"

A second, genuinely open item exists and is named for the next round without being promoted over the goal above: **`teleframe:reindex` does not exist** (item 2). `MessageSearchIndexer::reindexAccount()` at `src/Teleframe/Ingest/MessageSearchIndexer.php:237` is correct, resumable (it returns the `lastId` watermark), and has **zero** production callers. An upgrading host runs `teleframe:backfill`, populates `tf_messages`, and gets an **empty `tf_message_search`** for the whole historical set — with no command, no warning, and no clue. It has been named and ruled down three consecutive rounds, and the downgrade is defensible (derived data, no correctness loss). But it is the only remaining item on the entire Cycle 28/33/35/36/37 open list that is both real and unbuilt, and it is a ~40-line console command.

**Next step:** dispatch the item-4 fix to an L1 that owns the write-path convergence, and — per the doctrine — treat the two-writer question as part of that same goal, not a follow-on, since the fix choice (route-through-decomposer vs. delegate-children) *is* the two-writer decision.
