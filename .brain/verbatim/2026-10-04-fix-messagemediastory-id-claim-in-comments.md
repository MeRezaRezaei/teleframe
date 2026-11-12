You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`, tree CLEAN). You own ONE narrow goal: **correct one false claim that appears in three files.** Nothing else. You may nest L2 subagents for narrow checks; they must not edit files you did not assign them.

## The defect

Three files assert that **no `messageMedia*` constructor carries an `id` parameter**. That is false, and the file that refutes it is the same file the claim cites.

`src/Schema/schema/sources/api_full.tl:137`:
```
messageMediaStory#68cb6283 flags:# via_mention:flags.1?true peer:Peer id:int story:flags.0?StoryItem = MessageMedia;
```

`messageMediaStory` **does** carry a bare `id:int`. It is the only one of the 19 constructors that does — verify that yourself with a field-level scan, do not take my word for it.

The three false assertions, each quoting "19 constructors … carry NO `id` parameter" or equivalent:

1. `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` — **no.** Check these three locations yourself and correct whichever actually carry the claim:
   - `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:67-68`
   - `src/Schema/Mirror/MirrorTableResolver.php:183-184`
   - `tests/Schema/Mirror/FabricatedMediaKeyTest.php:32-34`

Also in that `FabricatedMediaKeyTest` docblock: the quoted command `grep -c '^messageMedia#'` returns **0**, not 19 — no constructor is named `messageMedia#<hash>`. The working form is `grep -c '^messageMedia'`. Fix the quoted command so a reader who runs it gets 19.

## What the correction must preserve — this matters

The claim being fixed is **load-bearing**: it is the stated reason `message_media_id` must come from the enclosing message rather than from the media itself. So correcting it must NOT quietly break the argument. The argument survives, and you must state it accurately:

- A `message` carries at most **one** `media` field (`api_full.tl:121`, `media:flags.9?MessageMedia`), so the peer coordinate plus the message's own id remains a valid identity for the row.
- `messageMediaStory`'s `id:int` is a **StoryItem** id — a different namespace entirely, and it cannot serve as `message_media_id`. That is the real reason the column is not fillable from the media.

**Reword so the conclusion is right and the evidence is true.** Do not simply delete the sentence and leave the conclusion unsupported, and do not keep a conclusion that no longer follows. Read `docs/decisions.md` D-002 for why this distinction was got wrong twice already.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```
Report exact counts from real output. If a run exceeds these bounds it belongs in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

**Two migration files exist in this area and only one of them is yours to touch.** `2026_09_29_000100_create_tf_mirror_gap_tables.php` is yours. `2026_09_14_200010_create_tf_messages_tables.php` is **NOT** — the plan that quotes it is wrong about which file holds the DDL, but you have no reason to edit it unless it genuinely carries the same false claim, in which case fix only that comment text.

## Constraints

Comment-only changes unless you find a real code defect — if you do, report it rather than fixing it unasked. Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. Never weaken an assertion or `markTestSkipped`. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. **If you edit any header or docblock containing `file:line` citations, re-resolve every citation into that file** — commits today shifted lines in `src/Schema/Mirror/MirrorFactWriter.php`.

**Files you own:** the three named above (only those, only their comment text).

**Do NOT touch:** `docs/decisions.md` (orchestrator's, untracked), `docs/agent-registry.md`, `docs/schema/mirror-relation-graph.md` (generated — regenerate with `php bin/generate-relation-graph.php`, never hand-edit), `src/Schema/Mirror/MirrorFactWriter.php` and `tests/Mirror/BareDiscriminatorColumnTest.php` (another lane owns them RIGHT NOW), `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php` and `src/Schema/Mirror/MirrorCatalog.php` (a third lane owns those).

## Commit

One commit, **explicit paths, never `git add -A`**. Subject `docs(mirror):`, blank line, body stating the false claim, the refuting TL line, and what the corrected justification now rests on.

## Return

1. Which of the three locations actually carried the claim.
2. Your field-level scan result — how many of the 19 carry an `id`, and which.
3. The before/after wording of each corrected passage.
4. Why the corrected conclusion still holds, in one sentence.
5. Exact gate counts.
6. The commit SHA.
7. Anything else you found that is false, `file:line`.

A claim you did not measure is worse than a gap you name.

I'll start by verifying the claim myself before touching anything.

19 constructors confirmed; only line 137 carries a bare `id:int`. Now a rigorous field-level scan plus a global sweep, fanned out, while I read the three files.

All three locations carry the claim. Verifying the remaining details myself while the sweep runs.

`2026_09_14_200010` does **not** carry the claim — the plan is wrong, and I leave it alone. But `TL_telegram_v227.tl` doesn't exist at the path that test declares. Checking whether that's live code or a dead constant.

Confirmed across all three TL files. Reading D-002 to align the corrected reasoning, and collecting the sweep.

Scan confirmed by both of us. Collecting the sweep and re-resolving every `file:line` citation in the docblocks I'm about to edit.

Sweep found extra claim sites in files I don't own (reporting those, not fixing). Verifying one off-by-one citation inside the docblock I must edit, plus the in-repo refutation the sweep surfaced.

All citations verified. The strongest fact: `2026_09_14_200012:18-19` already documents `messageMediaStory.id` being **dropped** as a plain-name collision. Now the three edits.

Verifying my edits are comment-only and syntax-clean, then running the gates.

Other lanes are editing the tree concurrently. Scoping the check to my three files only, and confirming that `use` line.

The `use` pair is byte-identical (diff-alignment noise). Proving it rigorously: strip all comment lines and compare HEAD vs working tree for my three files.

Two files show non-comment differences. I must determine whether I caused that or another lane did.

The `use` reorder in `FabricatedMediaKeyTest.php` is **not** mine — my edit only touched the docblock. Investigating what did it.

No formatter exists in this repo, so the import reorder wasn't tooling — it appeared in a file I own and did not intend to change. Reverting it to keep my diff provably comment-only.

Residual #2 persists after my revert — inspecting the live file directly rather than trusting the diff.

My revert was instantly undone — something re-sorts imports on every write. Testing whether it's the edit tool or a background watcher.

The sorter is bound to the edit tool's write path, not a background watcher. Re-verifying comment-only, then running the gates.

Residual is 5 whitespace-only lines (leftover indentation where comments were stripped). Proving that, then running both gates.

All three confirmed comment-only. Running both gates.

Gate 1 green: **579 tests, 20214 assertions, 2 skipped** (pre-existing skips), exit 0. Now PHPStan.

Both gates green. Final diff review before committing — explicit paths only, since other lanes have dirty files in the tree.

One redundancy: my closing sentence duplicates the paragraph that follows it. Trimming.

Reads cleanly and imports are back to HEAD order. Re-running both gates after that final edit, then committing.

Exactly three staged; another lane's file correctly left out. Committing.

Done. Committed `e8a26be7`; other lanes' work untouched.

## 1. Which locations carried the claim

**All three named locations carried it** — the plan's file list was wrong, but its line numbers were slightly off too:

| Location | Real lines | Carried claim? |
|---|---|---|
| `src/Laravel/Migrations/2026_09_14_200010_…messages_tables.php` | — | **NO.** Zero hits for `messageMedia`/`message_media`. Left untouched. |
| `2026_09_29_000100_create_tf_mirror_gap_tables.php` | **67-69** | Yes |
| `src/Schema/Mirror/MirrorTableResolver.php` | **183-185** | Yes |
| `tests/Schema/Mirror/FabricatedMediaKeyTest.php` | **30-36** (+ broken `grep` at 31) | Yes |

## 2. Field-level scan — measured, not taken on faith

**Exactly 1 of 19** carries a field named `id`: `messageMediaStory` (`api_full.tl:137`). Verified two ways (my own parse + independent L2 scan, agreeing).

Near-misses correctly excluded: `user_id` (Contact), `venue_id` (Venue), `receipt_msg_id` (Invoice), `channel_id` + `launch_msg_id` (GiveawayResults).

Both `grep` forms measured: `^messageMedia` → **19**, `^messageMedia#` → **0**. The one bare `id` appears in all three TL files (`api_full.tl:137`, `api.tl:140`, `TL_telegram_v227.tl:137`).

## 3. Before/after wording

**Migration 67-69** — before: *"`MessageMedia` is a pure union whose 19 constructors (`api_full.tl:124-142`) carry NO `id` parameter between them, and a message carries at most one `media`, so the enclosing message's id is what identifies the media row."*
After: keeps the one-`media` + enclosing-id argument, adds the true `api_full.tl:121` citation, and replaces the false premise with the sharper one — the Story id is a different namespace on 1 of 19, and `2026_09_14_200012:18-19` had already **dropped** it as a plain-name collision.

**Resolver 183-185** — before: *"all 19 `messageMedia*` constructors … have no `id` parameter, so there is no bare `message_media_id` to fall back to."*
After: *"`MessageMedia` has no union-wide identity of its own to name instead. … Exactly one carries a bare `id` (`messageMediaStory`, `api_full.tl:137`), and that `id` is a STORY id — a different namespace, on 1 of 19 — so it is not a fallback."*

**Test 30-36** — fixed the command to `grep -c '^messageMedia'`, explained why `^messageMedia#` returns 0, and replaced "NOT ONE `id` parameter" / "no per-media `id` in any TL file" with the Story-namespace reasoning.

## 4. Why the conclusion still holds

A message carries at most one `media`, and the single `id` any media ctor carries is a **StoryItem** id on 1 of 19 constructors — a different namespace the shipped DDL already refused to store — so `(peer_type, peer_id, message_media_id)` remains the identity and the column still comes from the enclosing message.

## 5. Gate counts

- `phpunit tests/Schema tests/Ingest` — **579 tests, 20214 assertions, 2 skipped**, exit 0 (skips pre-existing; comment-only diff adds none)
- `phpstan -c phpstan.neon.dist` — **No errors**, exit 0
- Both fit their bounds; **no CI needed**
- Comment-only **proved**, not asserted: stripped `T_COMMENT`/`T_DOC_COMMENT` via PHP tokenizer, HEAD vs working tree — all non-blank code lines identical (519/519 in the resolver)

## 6. Commit

`e8a26be7fff9ee9444507349982c29056901b7ce` — 3 files, +46/−15, explicit paths, no `git add -A`.

## 7. Else false — **not mine, reported only**

The same false claim survives in files I don't own:

- `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:131` — *"`message_media_id` is still not a `MessageMedia` constructor parameter"*
- `tests/Ingest/MessageMediaReachesTheWriterTest.php:43-44` — *"a fabricated parent-link / column no `MessageMedia` constructor carries"*
- `docs/verbatim-goals.md:4700` — *"`message_media_id` exists on no `MessageMedia` ctor"*
- `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:387,448` — same claim as the plan's premise

Two notes worth your attention:

- **The repo already contained its own refutation.** `2026_09_14_200012_create_tf_message_medias_tables.php:18-19` documents `messageMediaStory.id` being dropped as a plain-name collision — dated two weeks *before* `2026_09_29_000100` asserts the opposite as measured fact. `src/Schema/schema/sources/extracted.json:845` even labels it `"Story ID"`. I cited both rather than inventing support.
- **Environment, not a code defect:** the `edit` tool re-sorts `use` statements on write (no pint/php-cs-fixer config exists here). It silently reordered two imports in `FabricatedMediaKeyTest.php`; I reverted via a bash write and re-verified. Worth knowing before another lane commits an unexpected import diff.
