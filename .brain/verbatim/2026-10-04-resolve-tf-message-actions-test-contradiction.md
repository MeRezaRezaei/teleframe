You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`, tree CLEAN). You own ONE goal: **resolve a live contradiction between two tests about `tf_message_actions`, and correct one false claim that survives in two test files.** You may nest L2 subagents for narrow measurements; they must not edit files you did not assign them.

## Background you need

Commit `737d095d` widened `tf_message_medias`' key to `(account_id, peer_type, peer_id, message_media_id)`. Commit `e8a26be7` then corrected a false claim that had been repeated in three files: that **no `messageMedia*` constructor carries an `id` parameter**. That is false — `api_full.tl:137` reads:

```
messageMediaStory#68cb6283 flags:# via_mention:flags.1?true peer:Peer id:int story:flags.0?StoryItem = MessageMedia;
```

Exactly 1 of 19 carries a bare `id`, and it is a **StoryItem** id — a different namespace. The repo already documented this itself, two weeks earlier, at `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:18-19` (dropping it as a plain-name collision), and `src/Schema/schema/sources/extracted.json:845` labels it `"Story ID"`.

## Job 1 — a live contradiction needing a ruling

`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` (note: `tests/Schema/`, **not** `tests/Schema/Mirror/`) holds `'tf_message_actions' => ['message_action_id']` in its `UNPLACEABLE_KEY_TABLES` constant (~line 155).

But `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:440-447` states the actions edge "was written, validated, and then **REVERTED**" and that "the honest state is unchanged" — **while the shipped catalogue DOES declare that edge**: `tf_message_actions` carries `[{"ctor":"messageService","field":"action","context":["id"]}]`.

So either the catalogue is wrong (the edge should not exist) or that test's paragraph and `UNPLACEABLE_KEY_TABLES` are wrong (the edge exists and the table is placeable).

**Ruling required — decide by execution, not by reading:**
- Establish what the shipped `src/Schema/schema/mirror-catalog.json` actually declares for `tf_message_actions`.
- Establish whether a decomposed `messageAction` row **actually places** — run the real decomposer + resolver + writer against the shipped schema with a `messageService.action` payload. If it places with zero clues, the table is placeable and `UNPLACEABLE_KEY_TABLES` is wrong. If it declines or clues, the catalogue is wrong.
- Then make ONE side authoritative. Fix the wrong side — whichever that is — and say in your report which side won and on what evidence. **Do not paper over it by editing both to agree with a guess.**

Note this is delicate: `UNPLACEABLE_KEY_TABLES` is asserted **for equality in both directions** (~lines 404-412), so adding or removing an entry changes what the test means. A second consumer (~558-566) asserts each member's key column has **no DDL default**. Read both before you touch the array.

## Job 2 — the residual false claim

Two test files still assert the refuted claim:
- `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:131` — "`message_media_id` is still not a `MessageMedia` constructor parameter"
- `tests/Ingest/MessageMediaReachesTheWriterTest.php:43-44` — "a fabricated parent-link / column no `MessageMedia` constructor carries"

Correct both to the measured truth, in the same shape `e8a26be7` used: the column is not fillable from `messageMedia` itself, the overlay `context: ["id"]` fills it from the enclosing message, and exactly one of 19 constructors carries a bare `id` which is a StoryItem id in a different namespace.

**Read `git show e8a26be7` first** and match its wording and evidence style — cite `api_full.tl:137`, `api_full.tl:121`, and `2026_09_14_200012:18-19`. Consistency matters more than novelty here.

## DO NOT EDIT — these are historical records

The same false claim appears in `docs/verbatim-goals.md:4700` and in `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:387,448`. **Leave both alone.** The verbatim archive is byte-for-byte by repo rule and a plan is a historical record of what was believed when written. Note them in your report as known-and-intentional instead.

## Also falsified, in `MirrorDeclaredSourcesPlaceRowTest.php` — report only, do NOT edit

That file is owned by another lane right now. Two numbers in it were measured wrong: **:383** says "twenty-one edges rather than five" (measured **29**) and **:26** says "Thirty-four tables shipped with no edge" (measured **36** at first commit `07aef20`). Report both with your measurement; do not edit them.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```
Report exact counts from real output. Longer runs belong in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

If adding or removing a migration is ever on the table (it should not be — this is a test-and-comment job), the dial pins `CURATED_DIAL_COUNT` (tests/Schema/MySqlDialPortabilityTest.php) and `assertLessThanOrEqual` (tests/Schema/ShipDialGoldenTest.php) move **together**, with the reason in EACH test's own comment. Never delete a pin.

## Constraints

Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. Never weaken an assertion or `markTestSkipped` to get green — if a test encodes a wrong expectation, correct the expectation and say why in its docblock. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. **A comment carrying an unmeasured number is a defect.** If you edit a header or docblock with `file:line` citations, re-resolve every citation into that file.

**TOOL HAZARD:** the `edit` tool silently re-sorts `use` statements and re-indents on write in this repo (no pint/php-cs-fixer config exists). After your edits run `git diff` and confirm it contains ONLY what you meant to change; revert incidental hunks before committing.

**Files you own:** `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`, `tests/Ingest/MessageMediaReachesTheWriterTest.php`, and `src/Schema/schema/mirror-catalog.json` **only if** your ruling in Job 1 proves the catalogue itself is wrong.

**Do NOT touch:** `docs/decisions.md`, `docs/agent-registry.md`, `docs/verbatim-goals.md`, `docs/superpowers/plans/**`, `docs/schema/mirror-relation-graph.md` (generated), `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Mirror/BareDiscriminatorColumnTest.php`, `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php` — other lanes own those RIGHT NOW.

## Commit

One commit, **explicit paths, never `git add -A`**. Subject `test(mirror):`, blank line, body carrying the measurement that decided the ruling.

## Return

1. **The ruling**: which side is authoritative for `tf_message_actions`, and the command that proved it.
2. What the catalogue declares, and whether a `messageService.action` payload actually places (quote the clue buckets).
3. What you changed in `UNPLACEABLE_KEY_TABLES`, if anything, and what both-directions equality now means.
4. Before/after for both residual false claims.
5. The two falsified numbers in `MirrorDeclaredSourcesPlaceRowTest.php`, with your measurement.
6. Exact gate counts.
7. Commit SHA.
8. Anything else false or contradictory you found, `file:line`.

A claim you did not measure is worse than a gap you name.

I'll start by reading the key files and the refuting commit.

The catalogue declares both `keyFrom` and a `sources` edge for `tf_message_actions` — so the docblock's "REVERTED" claim needs checking. Let me read the other lane's file and dispatch parallel read-only measurements.

Now let me dispatch parallel L2 measurements while I run the placement probe myself.

Now the placement probe — the decisive measurement.

Decisive: `tf_message_actions` **places** (0 clues, inserted=1) — and a same-id/different-peer second write silently collapses. Let me verify the baseline and read the entry/overlay code.

Baseline confirmed: **579 tests, 20214 assertions, 2 skipped**. Now measuring `MessageAction` bare-`id` and the effect of an overlay-aware oracle.

Ruling is now measured. Let me make the edits — first the oracle, which is the actually-wrong side.

Now the constant and its two docblocks. Let me rewrite them to the measured state.

Now the placement test that proves the ruling, mirroring the peer-pair test's shape.

Ruling green. Now Job 2 — measuring the `MessageMedia` claim myself before writing it.

**21, not 19** — my count disagrees with the inherited number. Let me resolve this before writing it.

All three numbers confirmed independently (19 ctors at `api_full.tl:124-142`, 1 bare `id` at `:137`). Now the residual false claim in the file I own.

Now re-resolving every `file:line` citation I wrote into its file.

Diff is clean — only intended changes (the `docs/agent-registry.md` line is another lane's). Running gates.

**580 tests, 20225 assertions, 2 skipped** (was 579/20214). Now phpstan.

My working-tree changes were swept into another lane's commit `3f258a83`. Let me verify what actually landed.

My work landed inside another lane's commit `3f258a83` (it swept my files via its own commit). The code is intact; the *ruling measurement* was never recorded. Let me make it durable with a real assertion rather than only a comment.

Confirmed via the real scheme: **67 `MessageAction` ctors, 0 bare `id`; 19 `MessageMedia` ctors.** Adding the assertion so the number can't rot.

Both gates on the full suites, then the commit.

Done. Report:

## 1. The ruling

**The catalogue side is authoritative. `UNPLACEABLE_KEY_TABLES` was the wrong side.**

Proving command: `timeout -k 10 240 php /tmp/probe-actions.php` — real `MirrorNestedSourceWalker` → `MirrorFactDecomposer` → `MirrorFactWriter` → shipped migration `2026_09_29_000100`. Now also pinned by `test_a_context_overlaid_key_places_with_no_clue_at_all()`.

The premise was false before any execution: `mirror-catalog.json:955-963` declares **all three** — `"key":["message_action_id"]`, `"keyFrom":{"message_action_id":"id"}`, `"sources":[{"ctor":"messageService","field":"action","context":["id"]}]`. Nothing was reverted. I did not need to touch the catalogue.

## 2. What it declares, and whether it places

**It places. Clue buckets:** decomposer `clues` = `[]`, writer `fkClues` = `[]`, `inserted` = 1. (`dropped` is *absent* from the writer's return array, not 0.)

```
walk payload keys : ["id","_","title"]   <- `id` is the enclosing message's
row : {"account_id":7,"constructor":"messageActionChatEditTitle",
                    "message_action_id":5000111,"title":"new group title"}
```

The sub-claim that carried the old entry is **true**: **67** `MessageAction` constructors (`api_full.tl:144-210`), **zero** carry a bare `id:int`. So the ctor-param oracle genuinely could not see the key — the overlay is its only source. That is the blindness, not a catalogue defect. Fixed by teaching the oracle (`isContextSupplied()`), which is what the old docblock itself prescribed: *"both, not one."*

## 3. `UNPLACEABLE_KEY_TABLES`

**Removed `'tf_message_actions' => ['message_action_id']`.5 entries → 4** (`tf_message_entities`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`).

Both-directions equality now means: a table that **places** is not in a set of tables that **never place** — which is what the file always claimed. The DDL-default consumer loses its `message_action_id` assertion with the entry; that is honest, since that assertion is scoped to tables that never place.

## 4. Before/after, both residual false claims

| File | Before | After |
|---|---|---|
| `MirrorResolverKeyMatchesShippedDdlTest.php` (was :131) | "`message_media_id` is still not a `MessageMedia` constructor parameter" | not fillable from `messageMedia` itself; `context:["id","peer_id"]` supplies it; **1 of 19** carries a bare `id` — `messageMediaStory`, `api_full.tl:137` — a **StoryItem** id, different namespace |
| `MessageMediaReachesTheWriterTest.php` (was :43-44) | "a fabricated parent-link column no `MessageMedia` constructor carries" | same, plus the first half corrected too: the column is not fabricated, it is the overlay's name for the enclosing message's id |

Both re-measured independently (`19` ctors at `api_full.tl:124-142`; `1` bare id; distinct `*_id`: `user_id`, `venue_id`, `receipt_msg_id`, `channel_id`, `launch_msg_id`), and now **asserted against the real `TlScheme`** rather than narrated.

⚠️ My first count said **21** — wrong. `= MessageMedia;` also matches the return type of `messages.uploadImportedMedia`. `grep -c '^messageMedia'` = 19. Recorded so it can't recur.

## 5. The two falsified numbers (reported, not edited)

- `MirrorDeclaredSourcesPlaceRowTest.php:383` — "twenty-one edges rather than five" → **37 edges across 29 edge-bearing tables** (of 36).
- `MirrorDeclaredSourcesPlaceRowTest.php:26` — "Thirty-four tables shipped with no edge" → **36** at `07aef20`: zero of36 entries carried a `sources` key at all.

Also there: `:440-447`'s "REVERTED" paragraph is false — **you own that file**, so I left it.

## 6. Gates

- `phpunit tests/Schema tests/Ingest` → **581 tests, 20230 assertions, 2 skipped** (baseline 579 / 20214 / 2).
- `phpstan -c phpstan.neon.dist` → **No errors**, exit 0.

## 7. Commit

**`c719ccab`** — `test(mirror): the measurement that rules tf_message_actions placeable`

⚠️ **Read this.** Another lane committed my in-flight files into **`3f258a83`** (`test(mirror): tf_message_actions collides…`) — it swept the shared worktree. The Job1 + Job 2 code therefore landed under *its* message, and it quoted my collision numbers as its own. `c719ccab` carries the ruling measurement that no commit had. I left `3f258a83` alone (shared history) and staged explicit paths only; `docs/agent-registry.md` (another lane) is untouched.

## 8. Other things false, contradictory, or dangerous

- **`tf_message_actions` silently loses data — measured.** Same message id `5000111` in a *different* dialog (`peerUser 4242`) → `inserted=1`, `fkClues=[]`, and the stored row's `title` was **replaced**. PK is still `primary(['account_id','message_action_id'])` (`2026_09_29_000100:208`), no peer scope, `context:["id"]` alone — exactly the defect `737d095d` fixed for `tf_message_medias`. Documented in the constant's docblock, **not** added to the allow-list (it places), **not** fixed (migration I don't own).
- **Fatal, not a clue.** `tf_message_actions` declares `base: ["users","1:N child"]`, but `MessageAction`'s `users` is `Vector<long>`. A real `messageActionChatCreate` makes `MirrorFactDecomposer::childRow()` throw `TypeError` (`MirrorFactDecomposer.php:294` → `:317`) — an **uncaught** fatal, not the graceful degradation the decomposer is supposed to give. `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php` never exercises it.
- `MirrorCatalog::load()` **synthesises `tf_messages_service`** (absent from the JSON), so the API reports 37 tables where the JSON declares 36. Any count taken from the API is off by one.
- Known-and-intentional, untouched: `docs/verbatim-goals.md:4700`, `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:387,448`.
