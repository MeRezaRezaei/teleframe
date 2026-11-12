You are taking over Task 3.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. A prior lane did substantial MEASUREMENT work and then stopped mid-task with RED tests. You own it now.

READ FIRST, in this order:
1. `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-3.1-report.md` — sections 0.1 through 0.5 are a careful, code-verified measurement log. **Trust its measurements; they overturn some of what I told the last lane.**
2. `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-3.1-brief.md` — the requirements, but see Rulings 3-5 below: the brief is WRONG in three places.

## State you inherit

- HEAD `01c70dcc` — the RED reachability gate ONLY. Tree clean apart from **87 uncommitted lines** in `src/Schema/schema/mirror-catalog.json` (candidate `sources` edges). Do not discard them; read them, validate each against the TL, and keep the ones that are correct.
- `EveryCataloguedTableIsReachableTest.php` and `NestedEdgePlacesRealValuesTest.php` exist and are RED: 17 tests, 1 error, 3 failures. The three failures are the work in progress — `test_an_attach_menu_bot_from_the_get_attach_menu_bots_result_places`, `test_a_todo_list_and_its_items_both_place`, `test_a_saved_reaction_tag_from_the_get_saved_reaction_tags_result_places`.
- Baseline before this task: `tests/Console tests/Ingest tests/Schema` = 636 tests / 20295 assertions / 0 errors. phpstan level 5 clean.
- Full suite has ONE pre-existing load-sensitive wall-clock flake at `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:148` — unrelated, not yours.

## MY RULINGS — these are settled, do not re-litigate

**Ruling 1.** The HIGH-severity walker defect I carried in from Task 2.2 is **NOT LIVE at HEAD**. `MirrorCatalog::tlTypeOfParentLabel()` (`MirrorCatalog.php:720`) resolves a ctor-style parent label to its TYPE, and `tf_message_medias` already declares `{"ctor":"message","field":"media","context":["id"]}`, so `Message` IS a declared parent type and the descent fires. I verified both. There is nothing to fix there.

**Ruling 2.** `tableForCtor('updateNewMessage')` IS null, but `MirrorIngesterFactory::unwrapUpdate()` (`:644`, called at `:118` BEFORE `tableForCtor` at `:120-127`) unwraps the five fact-bearing update ctors first, and the nested pass runs on the whole `$update` (`:139`). So updates are not dropped and `message.media` is not lost. What IS true: `media` was the only nested fact reachable inside an update.

**Ruling 3. The brief is WRONG in three places; the TL is the layer of truth.**
- Brief #8 claims `messages.messages` has no `topics` in v227. It does: `api_full.tl:283` reads `messages.messages#1d73e7ea messages:Vector<Message> topics:Vector<ForumTopic> chats:Vector<Chat> users:Vector<User>`. I verified. The validator ACCEPTS `messages.messages.topics`.
- Brief #9 claims `channelFull` carries no `stickerset`. It does (and `emojiset` too). The validator ACCEPTS `channelFull.stickerset`.
- Brief #4's `message.entities` edge validates but its key COLLIDES — three entities in one message produce three identical `message_entity_id` values and ONE row lands.
Two brief claims survive: `message.action` and `message.reactions` are genuinely REJECTED by the validator, as the brief said. Those rejections are a SUCCESS — report them as such.

**Ruling 4 (design decision, mine).** `tf_message_entities`: an entity's Telegram identity is `(message, offset, length)`. The colliding key is a Task 2.1 `scoped_by`-shaped problem, not a coverage problem. Land the entity edge ONLY if you also fix the key in the same change; otherwise document `tf_message_entities` unreachable-with-reason and leave the collision visible. Do NOT land an edge that silently drops two of three entities.

**Ruling 5 (design decision, mine).** `tf_reactions`: a legal edge that reaches NOTHING is the same silent-coverage illusion this phase exists to remove. Document it unreachable on the message path WITH the reason (two wrapper levels; `messageReactions.results` REJECTED as declared-`Reaction`-actually-`ReactionCount`) rather than landing it. If you can make it reachable with a second edge that the validator ACCEPTS, do that instead — and prove it places real values.

## The three blockers the last lane named — these are your work

1. **`attachMenuBotBot` does not exist in v227.** Its fixture used the wrong constructor; the real one is `attachMenuBot`. Fix the fixture. Then decide honestly whether `tf_attach_menu_bots` gets a working edge or a documented-unreachable entry.
2. **`tf_todo_lists` / `tf_saved_reaction_tags`** carry synthetic key columns (`todo_list_id`, `saved_reaction_tag_id`) that no constructor carries and no enclosing context supplies — unlike `messageService.id`. Assess against the TL and rule: either a real edge with a real key, or documented-unreachable with the reason. Do not fabricate a key column.
3. **The third blocker** — read the report and the failing tests to identify it. I did not get it in the truncated return.

## What "done" means

- `EveryCataloguedTableIsReachableTest` GREEN: every catalogued table either has a reachable edge or appears in an UNREACHABLE list whose value is a non-empty, TL-grounded reason. "We could not think of one" is not a reason.
- `NestedEdgePlacesRealValuesTest` GREEN: **assert VALUES, never counts.** A count-only assertion passes with a zero row and proves nothing — assert the `access_hash` or `dc_id` actually lands, with a synthetic value.
- The 87 uncommitted catalog lines: each one either validated against the real TL or removed. Say which, per line-group.
- `tests/Console tests/Ingest tests/Schema` back to 0 errors. phpstan level 5 clean.

## Constraints

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Schema/**` is allow-listed but prefer `str_contains`.
- **TDD, RED first, per edge.** RED, edge + descent + key, GREEN. A commit per coherent group.
- **The validator works — let it reject you.** It already correctly rejected 4 of 6 edges proposed on 2026-10-02. Never weaken it to make an edge land.
- **Never weaken an assertion.** Comment density with a CORRECT measurement is a REQUIREMENT. **If you edit a file's header, RE-RESOLVE every `file:line` citation pointing into that file** — editing a header shifts the lines and manufactures the staleness you were dispatched to remove. Two rounds in Task 2.2 were spent on exactly that.
- **Never print a session value, `access_hash` VALUE, or DB password.** `access_hash` is a legitimate column name; it is the VALUE that must never appear. Use synthetic values in fixtures.
- Dial ratchet: both pins 34, 34 migration files. You add no migration.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit on top of `01c70dcc` — do not amend.
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate` / `teleframe:daemon`.** Operator-only, never automated.
- Scope fence: `src/Laravel/Migrations/**`, `src/Teleframe/Ingest/{UpdateIngestor,SafeDelete,MessageSearchIndexer}.php`, `src/Teleframe/Mirror/Models/**`, `src/Schema/Mirror/MirrorTableResolver.php` are Task 2.2's. If you find a defect there, REPORT it; do not fix it.

## Honest partial completion

A phase reported honestly-part-done is acceptable. A phase reported done that is not, is a failure. Name explicitly: which edges landed, which the validator rejected, which tables are documented unreachable with what reason, and what remains.

## Report

APPEND a "Takeover" section to the SAME report file: per table, the disposition (edge landed / rejected / unreachable+reason), the TL line that grounds each unreachable reason, the commands and outputs, and every deviation with its reason.

YOU MUST NOT DISPATCH ANY SUBAGENT.

RETURN ONLY: status, commit shas, one-line test summary, per-table disposition counts, the third blocker you identified, and any defects found in Task 2.2's files (reported, not fixed). Under 20 lines.

I'll start by reading the two documents in the order specified.

Now the third blocker. Let me examine the code and TL.

Now let me read the validator and walker internals.

Third blocker identified: the negative test's `catalogWithout()` strips `sources` but leaves the task-added `key`/`keyFrom`, so the stripped catalog fails to *load*. Now let me measure the todo/saved-reaction questions against the TL.

Let me probe the validator and walker with candidates for `tf_todo_items`.

Key measurements in. Let me confirm the remaining tables' dispositions and the current suite state.

Root causes all measured. Blocker 3 = `catalogWithout()` strips `sources` but leaves the new `key`/`keyFrom`, so `MirrorCatalog::load()` throws. Starting TDD on group 1: the two unplaceable-key edges.

All three blockers measured. Writing the fixes now.

Blocker 1: fix the fixtures to the real `attachMenuBot` constructor.

Bracket count is off — missing the outer close.

Blocker 1 GREEN. Now blocker 2: `tf_todo_lists` and `tf_saved_reaction_tags`. Both keys are unplaceable — `TodoList`/`SavedReactionTag` carry no `id` in the TL, and no enclosing context supplies one. Removing those two edges.

Now rewrite the two failing value tests to reflect the measured truth: `tf_todo_items` is reachable (its key `id` is real), `tf_todo_lists` is not.

Now blocker 3: `catalogWithout()` strips `sources` but leaves `key`/`keyFrom`, so the stripped catalog throws at load.

The parent table has no `title` column (title is the FK child). Fixing my assertion to the real shape.

`title` is `TextWithEntities`, a nested object — so `title` is the wire value under `.text`. Fixing the fixture, not the assertion.

Found a real defect. Let me characterize it precisely.

Real migration defect found. Let me characterize its full blast radius before deciding.

Migration defect confirmed: `tf_todo_items_title` DDL names the column `title` but the resolver emits `text` (compare `tf_dialog_filters_title.text`, which is correct). That's Task 2.2's file — report, don't fix. Adjusting my test to assert what is true.

Both gates GREEN. Let me commit this group, then verify the whole baseline.

Now the full baseline verification.

A pre-existing test from the earlier lane asserts the OLD state ("the nested document still has no declared edge") — now obsolete, since I landed that edge. Let me read it.

Landing the `tf_documents` edge invalidated three assertions in a prior lane's test — including one whose own docblock says it must be replaced by a real value assertion. Let me read the full file.

Three assertions in that file are now obsolete because `tf_documents` places. Its own docblock says the negative test must be *replaced* by a real value assertion. Fixing all three.

Now the third test — obsolete by its own instruction. Replacing it with the real value assertion it demands.

654 tests / 20612 assertions / 0 errors. Now the wider mirror + Laravel suites, and phpstan.

phpstan level 5 clean. Let me commit and run the remaining suites.

Full suite green, credential guard PASS. Now the report and citation re-resolution.

I edited no `src/` file headers, but I did add a `MIG_DOCUMENTS` constant and docblocks in one test. Let me verify every `file:line` citation I wrote or that points into files I touched.

All citations resolve. Two remaining checks: `channelFull` line and the migration-column defect's second instance.

Both migration defects confirmed with identical mechanism. Writing the Takeover report section.

The report is gitignored (prior lanes' convention). One bad citation I wrote — let me fix it.

Both gates green, no migrations added, working tree clean.

**Status:** COMPLETE. Both gates GREEN; tree clean.

**Commits:** `4369d6f4` (edges + excuses + fixture fixes), `8757519f` (retire obsolete isolation pins). Report appended to `.superpowers/.../task-3.1-report.md` (gitignored, per prior lanes).

**Tests:** `tests/Console tests/Ingest tests/Schema` = 654 tests / 20612 assertions / **0 errors** (was 636/20295 with 1 error + 3 failures). phpstan level 5 `[OK] No errors`. Credential guard PASS.

**Per-table disposition (36):** 12 edge-landed-and-value-proven · 19 pre-existing/reachable · 2 validator rejections (successes) · **5 documented unreachable**: `tf_message_entities` (key collision), `tf_reactions` (2 wrapper levels, 2nd edge REJECTED), `tf_admin_log_events` (policy, no TL scope), `tf_todo_lists` + `tf_saved_reaction_tags` (unfillable synthetic key). 29 edges total. 87 uncommitted lines: **~66 kept** (each TL-validated + value-proven), **~12 removed** (the two unkeyable).

**Third blocker:** the negative test's own `catalogWithout()` could not *load* the stripped catalog — it removed `sources` but left the task-added `key`/`keyFrom`, so `MirrorCatalog::load()` threw ("nor a declared context field of any of its sources"). Not a mirror bug. Fixed by stripping all three, reconstructing `01c70dcc` exactly.

**Task 2.2 defects (reported, not fixed):**
1. `2026_09_14_200050:150` — `tf_todo_items_title` declares `title`, resolver emits `text` → value skipped + NOT NULL failure. Parent 1 / child 0. Pinned by a dedicated test.
2. `2026_09_14_200040:391` — `tf_saved_star_gifts_message`, identical mechanism (parent 2 / child 0).
3. `tf_dialog_filters_title` (`2026_09_29_000100:188` declares `text`) proves the resolver is right; the two above are the outliers.
