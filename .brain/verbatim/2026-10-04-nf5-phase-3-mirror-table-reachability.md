You are an IMPLEMENTER for Task 3.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe (PHP 8.3 / Laravel 11 / PHPUnit 12).

READ FIRST — your requirements, with exact values:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-3.1-brief.md

## WHERE THIS FITS

The mirror is a four-stage pipeline: transport → schema → catalog → writers. Correctness fails silently at each seam. Phases 1 and 2 are done. **Phase 3 is coverage: every Telegram fact the account can reach.** `MirrorNestedSourceWalker::walk()` iterates ONLY `nestedSourcesFor($ctor)` and never infers an edge, so a catalogued table with no declared `sources` edge can never be reached from ANY RPC result — its Telegram facts are unrecoverable. Measured right now: **18 of 36 catalogued tables have no edge**, including `tf_documents`, `tf_photos`, `tf_web_pages`, `tf_messages`, `tf_message_entities`, `tf_reactions`, `tf_message_actions`, `tf_folders`.

## PRIORITY INPUT — a HIGH-severity defect carried into this task from Task 2.2

Task 2.2's implementation found this while building a fixture, and it is the most valuable thing in this dispatch. Fix or characterise it; do not leave it silent.

**`MirrorNestedSourceWalker` returns ZERO facts for `collect(['_' => 'updateNewMessage', 'message' => …])`.** Mechanism, measured by the Task 2.2 reviewer: `declaredParentTypesFor()` (`MirrorNestedSourceWalker.php:143-159`) descends only into params whose `baseType()` equals some declared source's `parentTlType`. For `updateNewMessage` the only candidate is `message:Message`, and NO declared source has `Message` as its parent type (the `message` source's parent type is the `messages.messages` envelope). So `walk()` never enters the wrapper, step 1 never fires on the inner `message`, and the `media` fact is invisible.

The blast radius is worse than "the nested pass finds nothing", for two reasons that were established by measurement:
- It is **NOT masked** by the `UpdateIngestor` path. `IngestConsumer.php:465-472` is an exclusive either/or: when the mirror ingester is bound (the default daemon binding, `TeleframeServiceProvider.php:389`), `$this->client->ingest(...)` does **not run at all**. So on the live bus path there is no second writer to recover the row.
- The affected ctors are `updateNewMessage` / `updateNewChannelMessage` / `updateEditMessage` — the highest-volume update shapes in Telegram. **Verify** whether `tableForCtor('updateNewMessage')` returns a catalog entry: if it does, the loss is scoped to nested children; if it does not, `MirrorIngesterFactory.php:508`'s early return drops the **whole update**, message row and children included — which is exactly what the class docblock at `:92-99` claims to cover.

## MEASURED facts — use these, do not re-derive

- HEAD is `2fb2d3da`, working tree CLEAN. `tests/Console tests/Ingest tests/Schema` = 636 tests / 20295 assertions / 0 errors, 1 pre-existing skip. phpstan level 5 clean. Full suite 4003 tests (one pre-existing load-sensitive wall-clock flake in `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:148`, unrelated).
- **The catalog validator WORKS and you must let it reject you.** It already rejected 4 of 6 edges proposed on 2026-10-02: `message.actions` is on `messageService`, not `message`; `message.reactions` is `MessageReactions`, not `Reaction`; `messages.messages.topics` and `channelFull.stickerset` do not exist in layer 227. Every rejection was correct. Do not weaken the validator to make an edge land.
- **An edge is not enough on its own.** `message.media` needed THREE fixes: the edge, a descent that actually ENTERS the node, and a fillable key. Two of those were invisible because all 21 shipped parents are top-level, so no fixture ever exercised the descent branch.
- **Assert VALUES, never counts.** A count-only assertion passes with a zero row and proves nothing. Assert the `access_hash` or `dc_id` actually lands.
- Priority order for the 17 (per the brief): `tf_documents` via `message.media.document` (the biggest live loss — `tf_message_medias` declares `photo`/`ttl_seconds`/`video`, NOT `document`, which is what `messageMediaDocument` actually carries), `tf_photos` via `message.media.photo`, `tf_web_pages` via `message.media.webpage`, `tf_message_entities` via `message.entities`, `tf_reactions` via `reactionCount.reaction`, `tf_message_actions` via `messageService.action`, `tf_folders`, then the genuinely-unreachable ones (`tf_forum_topics`, `tf_sticker_sets`, `tf_admin_log_events` — these must be documented as unreachable WITH a reason, and `tf_admin_log_events` must stay out of `MirrorResultPolicy::DEFAULT_METHODS`).
- The deliverable includes a **table-driven reachability gate**: every catalogued table either has a reachable edge or appears in an UNREACHABLE list whose value is a non-empty reason. "We could not think of one" is not a reason.

## YOUR SCOPE

- `src/Schema/Mirror/MirrorNestedSourceWalker.php`
- `src/Schema/Mirror/MirrorCatalog.php` (edge validation only, if needed)
- `src/Schema/schema/mirror-catalog.json` (the `sources` edges)
- `tests/Ingest/EveryCataloguedTableIsReachableTest.php` (new)
- test files under `tests/Ingest/` and `tests/Schema/` as needed

**DO NOT TOUCH** `src/Laravel/Migrations/**`, `src/Teleframe/Ingest/UpdateIngestor.php`, `src/Teleframe/Ingest/SafeDelete.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Teleframe/Mirror/Models/**`, or `src/Schema/Mirror/MirrorTableResolver.php` — Task 2.2 owns those and they were just landed. If you find a defect there, REPORT it in your return value; do not fix it.

## Constraints

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Schema/**` is allow-listed but prefer `str_contains`/`str_starts_with`.
- **TDD, RED first, per edge.** Write a test with a realistic DECODED payload carrying the fact, watch it fail, add the edge PLUS its descent fix PLUS its key, watch it pass. A commit per edge or a small coherent group — your judgement, but say which you did.
- **Never weaken an assertion.** Comment density with a CORRECT measurement is a REQUIREMENT — a comment carrying a wrong number is a defect, and this session has repeatedly found them. If you edit a file's header, RE-RESOLVE every `file:line` citation pointing into that file afterwards: editing a header shifts the lines and manufactures the very staleness you were dispatched to remove. (Two rounds in Task 2.2 were spent on exactly that.)
- **Never print a session value, `access_hash`, or DB password** in any fixture or comment — use synthetic values. Note `access_hash` is a legitimate COLUMN name; it is the VALUE that must never appear.
- Dial ratchet: both pins 34, 34 migration files on disk. You add no migration.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 900 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit on top of `2fb2d3da` — do not amend.
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate` / `teleframe:daemon`.** Operator-only, never automated. The plan's live verification step is the operator's, not yours.

## EXPECT

Work the edges in the priority order above and stop where the evidence stops you. A partly-done phase reported HONESTLY is acceptable; a phase reported done that is not is a failure. Name explicitly which edges landed, which were REJECTED by the validator (that is a success, not a failure), and which tables are documented unreachable with what reason.

## Report

WRITE YOUR FULL REPORT to:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-3.1-report.md
Per edge: the RED output, what the validator said, the three fixes (edge + descent + key), the GREEN output, and the asserted VALUE. Plus your finding on the carried walker defect — whether `tableForCtor('updateNewMessage')` returns an entry, and therefore whether whole updates are dropped or only nested children. Plus the unreachable table with its reason, per table. Plus every command and output, and every deviation with its reason.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit shas, one-line test summary, which edges landed / which the validator rejected / which tables are documented unreachable, your ruling on the carried walker defect, and any defects you found in Task 2.2's files (reported, not fixed). Under 20 lines.

I'll start by reading my brief and the relevant source files.

Now let me verify the carried defect empirically before fixing anything.

Key finding already. Let me verify the descent mechanism precisely.

Critical finding: the carried defect is **already fixed at HEAD**. Let me verify the descent mechanism and check the shipped DDL for the target tables.

Now let me probe the TL scheme for the actual edge candidates.

Key finding already: the brief's "does not exist" claims need re-verification against the actual TL. Let me probe precisely.

Critical findings so far. Let me pin down the remaining facts.

Excellent — several brief claims are contradicted by the TL. Let me test every candidate edge against the real validator.

Now let me compute honest reachability closure rather than guessing.

Now I have the ground truth. Let me verify the three brief claims I found contradicted, and check keys.

Now let me measure whether an edge on `messageMediaDocument` is even reachable — the descent into `MessageMedia` is the third fix.

Now the critical part — does the row actually LAND? Let me probe the full write path for every candidate edge.

Critical discovery. Let me measure the entity key collision and the reactions descent.

Two decisive findings. Let me verify them.

Let me verify the key-collision defect empirically against the real writer and shipped DDL.

Now the decisive test — reachability from a REAL envelope, not a top-level stub.

That line is valid; the parse error must be earlier. Let me isolate.

My earlier `sed` deleted a trailing comma on line 44. Let me fix.

Both end with `],`. The issue is line 45's inner `botInlineResult` array closing. Let me count brackets.

One extra `]` — my rewrite dropped the envelope's own closing bracket.

Now I over-trimmed. Rewriting that line cleanly:

Now let me verify keys for each landing edge against the shipped DDL, and settle the two must-not-land cases.

Now the decisive test: run each candidate edge through the real writer against shipped DDL.

Now I'll write the RED test suite. Let me set up the work plan.

Let me record my findings so far, then write the RED test.

Now the RED reachability gate test.

RED confirmed and the gate is honest — it demands envelopes for the 16 already-shipped edges too. That's correct: those tables ARE reachable, my probe just lacked their envelopes. Let me add them.

Now let me add envelopes for all 16 shipped edges.

Typo `'_\'' =>`. Let me fix.

Down to 3. `tf_chats`/`tf_users` need non-empty vectors; `tf_stars_subscriptions` needs a real subscription.

Also fix the `implode` bug in the excuse test.

My own gate caught an inconsistency: `tf_messages` is both top-level-routable AND excused. Since routability already covers it, it should not be excused.

My `routableTopLevel` is too loose — it accepts any table with ctors. Let me derive the real dispatchable set from `MirrorIngesterFactory` instead.

A clean, honest RED: 14 real gaps + one surprise (`tf_messages_service`). Let me check that one.

`tf_messages_service` is a *derived* table (from `MirrorCtorSplitter`), and my probe found `tf_message_actions` via `messageService` but not the service row itself. Let me check.

`tf_messages_service` IS top-level routable — my `tableForCtor` check should find it. The bug is that `tableForCtor('messageService')` returns it but `routableTopLevel` is checking the *reflection* map values which are field names (`message`, `call`), not ctors.

The map values are field names, not ctors. Let me derive the real dispatchable set from the TL types those fields carry.

Imports are already there (an auto-fixer added them). Let me tidy the fully-qualified names and run.

Clean RED: 12 real gaps, `tf_messages_service` and `tf_group_calls` correctly resolved as top-level routable. Now let me land the edges TDD-style, group by group.

First, verify `tf_todo_lists`'s real edge name — the brief listed `messageMediaToDo.todolist` which the validator rejected.

The real field is `todo`, not `todolist`. Let me write the value-asserting write test (RED) for all groups at once.

Each migration file is its own in-memory DB. I need one connection carrying all migrations.

`capsuleFor` is variadic. Let me build one connection from all migrations.

The method-body replacement didn't apply (escaping). Let me fix it directly.

Need `tf_photos` and `tf_dialogs` migrations too. Let me find them.

Clean RED — all 12 edges missing, and only a signature slip in the negative test. Let me fix that, then confirm RED is genuine.

**RED confirmed: 12/12 edges genuinely missing.** Let me commit this RED state, then land the edges.

Now land the edges. Group A first — the media descent.

That reformatted the whole file. Let me check the original format and redo surgically.

Indent is 1 space, no trailing newline. Let me redo with matching formatting.

The file escapes non-ASCII. Let me match exactly.

Empty arrays/objects are formatted as `[]` inline rather than expanded. Let me handle that.

Only one extra space — mixed indent levels. The file was hand-edited at different depths. Safer to edit surgically with text replacement instead of re-serializing.

`tf_message_medias` shows the canonical shape: `sources` after `keyFrom`. Let me write a surgical inserter that follows it.

Canonical order: `key`, `keyFrom`, `sources`, `base`. Let me write a precise inserter.

Surgical diff — 87 insertions, no reformatting. Now GREEN:

9 GREEN, 3 to diagnose + 1 negative-test interaction. Let me diagnose the 3.

Three distinct causes, all real findings. Let me measure each.

Three genuine findings, each a different real blocker:

1. **`attachMenuBotBot` does not exist in v227** — my fixture was wrong; the real ctor is `attachMenuBot`.
2. **`tf_todo_lists` / `tf_saved_reaction_tags`** — synthetic key columns (`todo_list_id`, `saved_reaction_tag_id`) no ctor carries, and no enclosing context supplies them (unlike `messageService.id
