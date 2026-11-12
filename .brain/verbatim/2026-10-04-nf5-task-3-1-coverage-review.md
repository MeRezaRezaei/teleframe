You are a TASK REVIEWER for Task 3.1 of the NF5 mirror-correctness plan in /home/me/Documents/projects/teleframe. Give TWO verdicts: SPEC COMPLIANCE and TASK QUALITY.

Your three inputs, all files:
1. The brief: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-3.1-brief.md
2. The implementer's report — read §0.1–0.5 AND the "Takeover" section at the end: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-3.1-report.md
3. The review package (3 commits, stat, full diff — 96 KB): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-2fb2d3da..8757519f.diff

## What the task was

Phase 3 of the mirror-correctness plan: **coverage**. `MirrorNestedSourceWalker::walk()` iterates ONLY `nestedSourcesFor($ctor)` and never infers an edge, so a catalogued table with no declared `sources` edge can never be reached from ANY RPC result. 18 of 36 catalogued tables had none. The deliverable: every catalogued table either has a reachable edge or is documented unreachable WITH a reason, and each landed edge must place real VALUES (a count-only assertion passes with a zero row and proves nothing).

## SETTLED BY THE CONTROLLER — verify but do not re-litigate

Three things were ruled before the takeover, and the takeover's measurements OVERTURNED what I originally carried in. I verified each myself:

1. **A HIGH-severity "walker returns zero facts for `updateNewMessage`" defect I carried from Task 2.2 is NOT LIVE.** `MirrorCatalog::tlTypeOfParentLabel()` (`MirrorCatalog.php:720`) resolves a ctor-style parent label to its TYPE, and `tf_message_medias` already declares `{"ctor":"message","field":"media","context":["id"]}`, so `Message` IS a declared parent type and the descent fires. The premise reproduces only when that edge is removed.
2. **`tableForCtor('updateNewMessage')` IS null, but the update is NOT dropped**: `MirrorIngesterFactory::unwrapUpdate()` (`:644`, called at `:118` BEFORE `tableForCtor` at `:120-127`) unwraps the five fact-bearing update ctors first, and the nested pass runs on the whole `$update` (`:139`).
3. **THREE of the brief's own claims are FALSE and the TL wins.** Brief #8 said `messages.messages` has no `topics` in v227 — `api_full.tl:283` reads `messages.messages#1d73e7ea messages:Vector<Message> topics:Vector<ForumTopic> chats:Vector<Chat> users:Vector<User>`, and the validator ACCEPTS the edge. Brief #9 said `channelFull` carries no `stickerset` — it does, and the validator accepts. Brief #4's `message.entities` edge validates but its key COLLIDES (three entities in one message produce three identical ids and one row lands). Two brief claims SURVIVE: `message.action` and `message.reactions` are genuinely rejected by the validator, as the brief said — and a rejection is a SUCCESS, not a failure.

## Controller rulings that constrain the design

- **`tf_message_entities`**: an entity's Telegram identity is `(message, offset, length)`. The colliding key is a Task 2.1 `scoped_by`-shaped problem, not a coverage problem. Land the edge ONLY with the key fixed in the same change; otherwise document unreachable-with-reason. Do NOT land an edge that silently drops two of three entities.
- **`tf_reactions`**: a legal edge that reaches NOTHING is the same silent-coverage illusion the phase exists to remove. Document it unreachable on the message path WITH the reason (two wrapper levels; `messageReactions.results` REJECTED as declared-`Reaction`-actually-`ReactionCount`), or make it genuinely reachable and prove it places values.

## Adjudicate these claims hard

The implementer reports, per-table over 36: **12 edge-landed-and-value-proven · 19 pre-existing/reachable · 2 validator rejections · 5 documented unreachable** (`tf_message_entities`, `tf_reactions`, `tf_admin_log_events`, `tf_todo_lists`, `tf_saved_reaction_tags`). 29 edges total. Of the 87 inherited uncommitted catalog lines: ~66 kept (each TL-validated + value-proven), ~12 removed.

Verify:
- **Each of the 5 "documented unreachable" reasons is TL-grounded and non-empty.** "We could not think of one" is not a reason. Check each against `src/Schema/schema/sources/api_full.tl` yourself.
- **Each landed edge places real VALUES, not just a row.** Spot-check at least three edges by reading the test's assertions: would it fail if the value were null/zero? A count-only assertion proves nothing.
- **`tf_admin_log_events` must stay OUT of `MirrorResultPolicy::DEFAULT_METHODS`** with the reason recorded — a one-line admission detonates it. Verify it is still excluded.
- **The 2 validator rejections were NOT worked around.** The validator already correctly rejected 4 of 6 edges proposed on 2026-10-02. Confirm nothing was weakened in `MirrorCatalog` to make an edge land.
- **The retirement of "obsolete isolation pins" (commit `8757519f`) is legitimate, not a deleted gate.** The implementer says it retired pre-edge isolation pins that `tf_documents`' new edge made obsolete. A retired pin must be replaced by a STRONGER assertion, not merely removed — check what replaced each and whether coverage went up or down. This is the highest-risk item in the diff: deleting a test to make a suite green is the failure class this project keeps paying for.
- **Every changed `file:line` citation still resolves.** Two prior rounds in Task 2.2 were spent on citations that a header edit silently shifted. This diff touches the catalog and several headers.
- Constraints: zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`; no weakened assertions; **no `access_hash` VALUE, session value, or DB password anywhere** (`access_hash` as a COLUMN name is fine; fixtures must be synthetic); dial pins still 34 with 34 migration files (no migration added); `tf_admin_log_events` still out of DEFAULT_METHODS.
- Also assess: are the two defects it reported in Task 2.2's files (`tf_todo_items_title` declaring `title` while the resolver emits `text`, and `tf_saved_star_gifts_message`, both silently losing child rows) correctly REPORTED rather than fixed, given the scope fence? Confirm the control it cites (`tf_dialog_filters_title` declares `text` and resolves correctly) actually proves the resolver is right and those two tables are the outliers.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT fix anything.

If a requirement lives in unchanged code or spans tasks and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it.

OUTPUT FORMAT:
SPEC: ✅ or ❌, per-requirement list (met / missing / extra).
QUALITY: Approved or Changes Requested, findings each labelled Critical / Important / Minor with file:line and a concrete fix.
Be concise and specific. No praise padding.

I'll start by reading the three inputs.

Now let me verify claims against the repo.

Verified against the tree at `8757519f`. `tests/Ingest tests/Mirror tests/Schema` = **641 tests, 24541 assertions, green**; `scan-credentials` PASS; mutation test (drop `tf_documents` edge) fails 4 tests incl. the retired-pin replacement; tree reverted clean.

---

## SPEC: ✅

| Requirement | Verdict | Evidence |
|---|---|---|
| Every catalogued table has a reachable edge or a documented unreachable reason | **met** | 7 edge-less tables: 5 in `UNREACHABLE` (non-empty), 2 via `routableTopLevel`. Gate is bidirectional (`test_an_excuse_is_only_permitted_for_a_table_that_really_is_unreachable`, diff:832) — cannot pass vacuously |
| Each landed edge places real VALUES, not counts | **met** | Spot-checked 5: documents (6 values, `NestedEdgePlacesRealValuesTest:1454-1462`), web_pages **+ child `tf_web_pages_url.url`** (:1500), sticker_sets (3, :1601-1603), message_actions (synthetic key + `title`, :1529-1530), photo (3, :1478-1480). Each guarded by `assertNotNull($row)` → a null/zero value fails |
| `tf_admin_log_events` OUT of `DEFAULT_METHODS` | **met** | `MirrorResultPolicy.php:107-116` — `channels.getAdminLog` absent; 50-line structural docblock at :78-106; pinned by `MirrorScopedKeyCorrectnessTest:505` |
| Validator not weakened to land an edge | **met** | `git diff --name-only 2fb2d3da..8757519f` — `MirrorCatalog` appears **0 times**. Only 4 files touched |
| Retired pins replaced by STRONGER assertions, not deleted | **met** | `8757519f`: 3 assertions changed, 0 methods deleted, +100/−30. Mutation proves the replacement bites |
| Every changed `file:line` citation resolves | **met** (1 off-by-one) | 14/14 verified in both `schema/sources/TL_telegram_v227.tl` and `src/Schema/schema/sources/api_full.tl`. All 5 migration citations exact (`200050:150`, `200050:160-167`, `000100:122-130`, `000100:106-112`, `200040:391`). `MirrorCatalog.php:720-741`, `MirrorNestedSourceWalker.php:181-198` exact |
| 5 unreachable reasons TL-grounded, non-empty | **met** | `todoList` TL:2067 no id + `messageMediaToDo` TL:141 no id ✓ · `savedReactionTag` TL:1814 no id ✓ · `channelAdminLogEvent` TL:1116 `id:long date:int user_id:long action:…`, no scope ✓ · `message.entities` key collision: DDL `primary(['account_id','message_entity_id'])` at `000100:129` ✓ · `ReactionCount` carriers exhaustively verified (`updateBotMessageReactions:432`, `messageReactions:1516`, `storyViews:1712`), `MessageReactions` is not a declared parent type ✓ |
| Zero regex in `src/` outside allow-list | **met** | Only `mirror-catalog.json` changed in `src/` |
| No `access_hash` value / session / DB password | **met** | All fixtures synthetic hand-chosen numbers; guard PASS |
| Dial pins 34, 34 migration files, no migration added | **met** | `MySqlDialPortabilityTest.php:134` + `ShipDialGoldenTest.php:135`; 0 migration files in diff |
| Task 2.2 defects reported, not fixed | **met** | Both clue strings reproduce **verbatim** (measured): `tf_todo_items_title: column 'text' is not in the shipped DDL — field not modelled, skipped` / `NOT NULL constraint failed: tf_todo_items_title.title`; parent 1, child 0 |
| Step 5 live-mirror read-only verification | **not done** | Self-declared operator-only (§15). Headline "now non-zero" claim unverified against a live mirror — ⚠️ cannot verify from diff |

---

## QUALITY: Changes Requested

No Critical. The engineering is sound: real gate, real write path, real shipped DDL, no weakened assertions, no deleted gates.

**Important**

1. **`tf_admin_log_events` has no "no edge declared" pin — the asymmetry that matters.** `NestedEdgePlacesRealValuesTest.php:1755` pins `assertNull($catalog->table($t)->sources)` for `tf_todo_lists` and `tf_saved_reaction_tags` because *a valid, walking edge exists for them*. The excuse at `EveryCataloguedTableIsReachableTest.php:770-781` records the identical fact for `tf_admin_log_events` — `channels.adminLogResults.events` "VALIDATES and walks (measured: 1 fact)" — and adds no equivalent pin. Verified: the 37-edge catalog dump contains **no** `tf_admin_log_results.events`. The method exclusion is pinned (pre-existing), but the *edge* absence is not, and `MirrorResultPolicy.php:80-81` names exactly that as the danger ("the moment somebody adds that edge… with no other signal firing"). **Fix:** add `tf_admin_log_events` to the `assertNull($catalog->table(...)->sources)` loop in `test_a_table_whose_shipped_key_names_a_synthetic_id_gets_no_edge`, with its own reason string.

2. **Report headline "29 edges total" is wrong — 29 is the count of tables *with* an edge.** The shipped catalog has **37** edges (`attachMenuBots.bots`, `message.media`, `messages.dialogs.chats`… each row counted). 26 pre-existing + 11 landed = 37. In a report whose entire value is that numbers are measured, not transcribed, this is the one number a reader will quote.

3. **"Per-table disposition — 36 tables" is not per-table.** §9.1–§9.3 name17 tables; the other 19 are aggregated as "19 pre-existing/reachable" with no list. `tf_group_calls` appears **nowhere** in the disposition despite being one of the 7 edge-less tables — it is covered solely by the new gate's `routableTopLevel` arm (`groupCall` via `UPDATE_FACT_FIELD`). And `tf_messages` is double-counted: §9.1 lists it under "EDGE LANDED AND PROVEN TO PLACE A REAL VALUE" with the note "pre-existing (top-level route) | unchanged" — it is neither landed nor value-proven here.

4. **Fabricated wire field in a fixture, contradicting the excuse shipped in the same commit.** `EveryCataloguedTableIsReachableTest.php` `REACHABLE['messages.getSavedReactionTags']` and `NestedEdgePlacesRealValuesTest.php:2017` both carry `'id' => 9011` on a `savedReactionTag`; TL:1814 has no `id` — which is the *entire* stated reason for excusing the table (`:760-763`). This is the same defect class the task fixed twice (`attachMenuBotBot`; bare-string `title:TextWithEntities`). Harmless today (table excused; negative test strips `sources`), but a future edge would land for the wrong reason. **Fix:** drop `'id' => 9011` from both.

**Minor**

5. `src/Schema/schema/mirror-catalog.json:1266` and `:1733` — `tf_saved_reaction_tags` / `tf_todo_lists` re-indented to 0-space keys with 3-space bodies; all 34 other entries use 1-space. Hand-edit residue from the scripted `sources` removal. JSON is valid; reformat the two blocks.

6. Report §0.2 cites `$walker->collect($update)` at `:139`; the call is at `src/Laravel/MirrorIngesterFactory.php:138` (139 is the closing paren).

7. The `tf_dialog_filters_title` control (report §12) is **DDL-level, not behavioural**. Measured: a bare-string `dialogFilter.title` fixture decomposes to `{"account_id":42,"id":2}` with **no `text` column at all**, so nothing in this diff shows a `TextWithEntities` child placing a `text` value into that table. The conclusion still holds (resolver emits `text`; that migration declares `text`; the two todo migrations declare `title`/`message`) — "proves the resolver is right" is just stronger than what is shown. The `tf_todo_items` control in §10.2 *is* behavioural and does hold.

8. 4 of 11 landed edges ride RPC methods **not** in `DEFAULT_METHODS`: `messages.getHistory` (forum_topics), `messages.getBotApp`, `messages.getBotResults`, `messages.getAttachMenuBots`. They place in a test envelope but are not mirrored in production without a policy admission. Not a defect — the policy treats an edge as the *precondition* for admission, not a guarantee — but §9.1's "edge-landed-and-proven" reads as production-reachable. Worth a sentence.

9. Pre-existing drift adjacent to the excuse text: `MirrorResultPolicy.php:62` claims `messages.getAllStickers` "each admitted for the nested parent its result carries"; it is absent from the list at `:107-116`.

---

⚠️ **Cannot verify from diff:** Step 5's live-mirror claim (`tf_documents`/`tf_photos`/`tf_web_pages` now non-zero) — requires the operator-only read against `teleframe-app`. Also unverifiable here: whether the 87 inherited uncommitted catalog lines were authored by the prior lane (I can confirm only that ~11 edges +2 excuses +2 key/keyFrom landed and nothing else changed).
