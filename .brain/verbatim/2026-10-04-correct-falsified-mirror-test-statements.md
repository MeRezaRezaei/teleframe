You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`, tree clean). You own ONE goal: **correct four falsified statements in one test file.** Nothing else. You may nest L2 subagents for narrow measurements; they must not edit files you did not assign them.

## The file

`tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php`. Four things in it are now measurably false. Re-measure each yourself before editing — the numbers below are from an earlier lane and must be confirmed, not inherited.

## 1. Line ~383 — "twenty-one edges rather than five"

Measured **37 edges across 29 edge-bearing tables** (of 36 catalogued). Fix the number and make the sentence around it true.

**And here is the trap that produced the wrong figure twice already:** `= MessageMedia;` also matches the RETURN TYPE of `messages.uploadImportedMedia`. So a naive count returns **21**. The correct discriminator is `grep -c '^messageMedia'` → **19**. Whatever counting method you use, **state it in the comment so the next reader cannot repeat the error.** If this line counts something other than `MessageMedia` constructors, say what it counts and how it filters.

## 2. Line ~26 — "Thirty-four tables shipped with no edge"

Measured: at first commit `07aef20`, **36** tables shipped and **zero of 36** carried a `sources` key at all. Fix both numbers.

## 3. Lines ~440-447 — "the actions edge was REVERTED"

This paragraph says `tf_message_actions`' catalogue edge "was written, validated, and then **REVERTED**" and that "the honest state is unchanged". **That is false, and it has been independently disproven by execution:** the shipped `src/Schema/schema/mirror-catalog.json:955-963` declares all three of `"key":["message_action_id"]`, `"keyFrom":{"message_action_id":"id"}`, and `"sources":[{"ctor":"messageService","field":"action","context":["id"]}]`. Nothing was reverted.

A real `messageService.action` payload **places with zero clues** — decomposer `clues=[]`, writer `fkClues=[]`, `inserted=1`.

Consequence, already committed elsewhere: `tf_message_actions` was **removed** from `UNPLACEABLE_KEY_TABLES` in `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`, because the catalogue side is authoritative. Your paragraph now contradicts that test. Rewrite it to say what is true — the edge exists and the table places — and note where the allow-list decision is recorded.

## 4. The `:478` array — verify it still holds exactly one entry

Commit `4b89050c` changed "Two tables now DO carry an edge" to "**ONE**". Confirm the array really holds one and that the surrounding sentence matches. If another lane has since added to it, re-measure rather than forcing it back to one.

## One measurement trap to record

`MirrorCatalog::load()` **synthesises** a `tf_messages_service` entry that is absent from the JSON, so the API reports **37** tables where the JSON declares **36**. Any count you take from that API is off by one. Decide per number whether you are counting the JSON or the API, and say which — several numbers in this file are ambiguous on that point, and that ambiguity is how "34" and "36" both looked right.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```
Exact counts from real output. Longer runs belong in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

## Constraints

**Never weaken an assertion or `markTestSkipped`.** If a test's *assertion* (not just its docblock) encodes a wrong expectation — particularly anything about `tf_message_actions` being unplaceable — correct the expectation and say why in its docblock. That is not weakening; a test asserting a falsehood is the defect.

Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. **A comment carrying an unmeasured number is a defect** — cite the command for every number you write. If you edit a docblock with `file:line` citations, re-resolve every citation into that file.

**⚠️ TOOL HAZARDS, both hit for real in this repo today:** (a) the `edit` tool silently re-sorts `use` statements and re-indents on write — after editing, run `git diff` and revert any incidental churn; (b) **a concurrent lane ran `git add -A` and swept another lane's in-flight work into its commit.** Stage explicit paths only, never `-A`, and check `git status --short` immediately before committing.

## Files you own

`tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php` only.

**Do NOT touch** — other lanes own these RIGHT NOW: `docs/decisions.md`, `docs/agent-registry.md`, `docs/verbatim-goals.md`, `src/Schema/schema/mirror-catalog.json`, `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorTableResolver.php`, `tests/Schema/Mirror/FabricatedMediaKeyTest.php`, `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`, `tests/Ingest/MessageMediaReachesTheWriterTest.php`.

**One thing you must NOT do:** another lane is fixing `tf_message_actions`' under-scoped primary key, which will re-point its `context` and add a `scoped_by`. **Do not assert anything about `tf_message_actions`' key columns or its `context` contents** — you would be racing it and your assertion would be stale on arrival. Restrict yourself to the four statements above. If you find yourself wanting to assert on that table's key, stop and report it instead.

## Commit

One commit, explicit path, **never `git add -A`**. Subject `test(mirror):`, blank line, body carrying each measurement and the command that produced it.

## Return

1. Each of the four, before → after, with the command that measured it.
2. Your count of `MessageMedia` constructors and the exact method used.
3. Whether the API-vs-JSON table-count ambiguity affected any of the four.
4. Whether any **assertion** (not just prose) encoded a falsehood, and what you did.
5. Confirmation the `:478` array holds one entry.
6. Exact gate counts.
7. Commit SHA.
8. Anything else false you found, `file:line`.

A claim you did not measure is worse than a gap you name.

I'll start by reading the file and re-measuring everything myself.

Now let me re-measure everything myself, independently.

Confirmed the trap precisely — **two** methods, not one. Now measurement 2: the first commit.

Two findings there. Let me pin down the second one before I write anything.

Now let me verify the "rather than five" baseline and the edge-count history.

All four measured. Now the edits.

Now item 3 — the falsified "REVERTED" paragraph:

Now item 4 — rescope the "ONE table" sentence so it no longer contradicts item 3:

Comment-only, no tool-induced churn. Now the gates.

Both gates green. Committing with an explicit path.

`docs/agent-registry.md` is another lane's in-flight work — staging only my path.

Done. Commit `3b5bf1b7`, pushed, `CI running (run #1419) — watcher pending` (not observed green).

## 1. "twenty-one edges rather than five" → thirty-seven edges

`tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:405`

```
php -r '$r=json_decode(file_get_contents("src/Schema/schema/mirror-catalog.json"),true,512,JSON_THROW_ON_ERROR);
$e=0;$w=0; foreach($r as $t=>$d){ if(!empty($d["sources"])){ $e+=count($d["sources"]); $w++; } }
echo count($r)." tables, $w edge-bearing, $e source entries\n";'
=> 36 tables, 29 edge-bearing, 37 source entries
```

The "five" baseline is real and I pinned it: I walked every commit touching the catalog, and `fbd1d711` = 2 edge-bearing / 5 entries. So only "twenty-one" was wrong.

## 2. "MessageMedia constructors" — 19, via `grep -c '^messageMedia'`

```
grep -c '= MessageMedia;'  -> 21      # WRONG
grep -c '^messageMedia'    -> 19      # correct
```

The trap is **two** lines, not one: `messages.uploadMedia#14967978` (TL line 2512) *and* `messages.uploadImportedMedia#2a862092` (line 2559) both return `= MessageMedia;`. 19 + 2 = 21. Recorded in the comment with both grep commands, plus the explicit note that **neither figure is the edge count** — 19 describes the TL scheme, 37 is the catalog, and no grep of the scheme yields37.

## 3. API-vs-JSON ambiguity — it caused exactly one of the four

`MirrorCatalog::load()` synthesises `tf_messages_service` (confirmed by `array_diff` of `tableNames()` against the JSON keys — that name is the sole difference). So `tableNames()` = 37 tables, JSON = 36. Statement 2 is a table count and would have been wrong by one if taken from the API — this is exactly how "34" and "36" both looked defensible. Every count in the file is now labelled a JSON count with its command inline.

## 4. "the actions edge was REVERTED" — false, and execution disproves it

`grep -n '"tf_message_actions"' -A 80 src/Schema/schema/mirror-catalog.json` shows `key`, `keyFrom` **and** `sources` (carrier `messageService`, field `action`) all declared.

I ran a real `messageService` payload with a `messageActionChatEditTitle` action through `MirrorResultIngester` against the real shipped migration:

```
clues: null fkClues: []   inserted: 1   rows: 1
title: "Renamed chat"   constructor: messageActionChatEditTitle
```

Zero clues, real value carried. Stronger still: delete that one entry's `sources` and **`MirrorCatalog::load()` refuses the artifact** — `MirrorSchemaException` from `assertDerivable()` (`src/Schema/Mirror/MirrorCatalog.php:222`) via `assertEntryInvariants()`. The edge isn't decoration; it's what makes the entry loadable.

Rewrote the paragraph. Cited the allow-list by constant name (`UNPLACEABLE_KEY_TABLES`), not line number, because that file is under another lane's active edit and a line citation would rot on arrival.

I also had to remove a `context: ["id"]` claim at the old `:415-419` that covered **both** tables — that asserted `tf_message_actions`' context contents, exactly what I was told not to touch. Now it defers to each entry's own declaration.

## Assertions

**None encoded a falsehood.** The diff is provably comment-only — I filtered `git diff -U0` for non-comment lines and got zero hits. `test_a_table_whose_key_no_payload_can_fill_is_left_undeclared`'s four-table array matches `UNPLACEABLE_KEY_TABLES` exactly, and both stay truthful. Nothing weakened, nothing skipped (the 2 skips are pre-existing; my diff adds none).

## `:478` array

Holds exactly one entry — `foreach (['tf_message_medias'] as $table)` at `:479`, confirmed by grep. **No other lane added to it.** But the surrounding sentence said "ONE table now DOES carry an edge and DOES place a row" — a universal claim that statement 3 falsifies. Rescoped it to describe the array (whose full shape is asserted) rather than the catalog. That's the one edit beyond a pure number swap, and leaving it would have made the file contradict itself.

## Gates

```
vendor/bin/phpunit tests/Schema tests/Ingest   → Tests: 581, Assertions: 20230, Skipped: 2   exit 0
vendor/bin/phpstan analyse --no-progress        → [OK] No errors                            exit 0
```

Staged explicit path only; `docs/agent-registry.md` (another lane's in-flight work) stayed unstaged and out of the commit, verified by `git show --stat` and `git status --short` on both sides.

## Anything else false

- **`value('call_id')` returned the literal string `'call_id'`** during my first probe against `tf_message_actions`. I could not reproduce it on re-measurement with the correct column, and it was reading a column that doesn't exist on that table, so I'm discarding it rather than reporting it as a finding — flagging only so nobody else chases it.
- Catalog history is a genuinely useful invariant I confirmed and would flag to whoever owns the next edge: **all 16 commits** touching `mirror-catalog.json` declare exactly 36 tables. The `tf_messages_service` synthesised entry has never been in the artifact.

## Not touched, as instructed

`tf_message_actions`' key columns and `context` contents — no assertion, no prose claim about either. Its entry is under another lane's repair, so anything I wrote there would be stale on arrival.
