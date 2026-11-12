You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: a mirror table that the resolver builds and the catalog declares, but for which NO migration exists, so any write against it raises `no such table`. You MUST NOT expand beyond this. **DO NOT SPAWN ANY SUBAGENTS** — a previous attempt at a sibling goal failed silently because its child never returned. Do the work yourself.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. **KEEP EVERY COMMAND UNDER 100 SECONDS.** The shell tool has a hard 120s ceiling; when it fires it kills the shell but leaves the phpunit child running FOREVER as an orphan. Two such orphans from this project were found alive 6h48m later, deadlocked in a futex wait. If a run aborts, re-run it NARROWER rather than raising the limit. Never run a suite that can exceed ~90s. (`php bin/reap-orphan-tests.php` exists if you ever need to check for leaks.)

THE DEFECT. `tf_messages_rich_message` is a table the `MirrorTableResolver` RESOLVES and the catalog declares, but there is NO `Schema::create` for it anywhere in the shipped migration set `src/Laravel/Migrations/`. So a write against it raises `no such table` at runtime. It was found while fixing a different defect — a prior agent deliberately EXCLUDED it from that fix's skip path, because "no such table" is a different and larger class than "the DDL lacks a column", and it must fail loudly rather than be silently swallowed.

This is the SAME class as the nine catalog tables that no shipped migration created (fixed earlier today in `2026_09_29_000100_create_tf_mirror_gap_tables.php`), but it is worse: those nine were missing TABLES, this is a table the resolver actively BUILDS a row for, so the code is pointed straight at it.

WHAT TO DELIVER:
1. **Establish the ground truth first.** Is `tf_messages_rich_message` genuinely reachable by the ingest path, or is it dead like the 22 tables that can place but have no caller? Trace it: does the resolver really produce a row for it, which TL constructor carries it, and is that constructor a top-level Update ctor, nested under a reachable one, or RPC-result-only? Read `src/Schema/Mirror/MirrorTableResolver.php`, the catalog entry, and `schema/sources/TL_telegram_v227.tl` (the live TL parse input is at the PACKAGE ROOT, not `src/Schema/schema/sources/`). Report this BEFORE deciding anything — if it is unreachable, the honest answer is still worth having, and it changes what the fix should be.
2. Decide the fix on that evidence and justify it:
   - If it IS reachable, it needs a migration. Migrations here are HAND-AUTHORED by owner directive — `MigrationGenerator` is disabled, `shipMigrations()` is called with an empty file map, and `bin/regenerate` prints `0 tables`. So a hand-authored migration in the curated dial is the only honest home. `tests/Schema/ShipDialGoldenTest.php` and `tests/Schema/MySqlDialPortabilityTest.php` are RATCHETS that pin the exact migration count — if you add a migration you MUST raise both and record the reason. Read them first.
   - Derive the columns from what the resolver ACTUALLY writes (run it and read the row), not from the TL definition alone, and match the curated-dial conventions used by the existing 24 migrations.
   - If it is NOT reachable, say so plainly with evidence and do NOT add a speculative migration; instead report the correct disposition.
3. **The test:** runs the REAL shipped migrations via `tests/Store/ShippedStoreSchema.php::capsuleFor()` (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today). Assert on ROWS. Prove it bites: before the fix the insert raises `no such table`; after, the row lands. Paste both.
4. **While you are in the catalog's neighbourhood, CHECK FOR SIBLINGS.** The nine-table fix added a test asserting every catalog table has a `Schema::create` in the shipped set — so how did this one get through? Find out, and report whether that assertion has a hole (e.g. it only covers top-level catalog parents and not resolver-produced children). If it has a hole, closing it is in scope and is the higher-value half: a test that catches the next one beats a test that proves this one.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at the top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**` (the `regen-idempotence` CI job enforces this), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. `docs/verbatim-goals.md` is append-only and main-agent-owned.
- `src/Laravel/Migrations/**` IS yours to add to (that is the fix), but never EDIT an existing migration's DDL — a migration header COMMENT is acceptable only if a claim in it is false.
- `src/Schema/schema/mirror-catalog.json`: only if you must, and write it **SURGICALLY** — it holds 52 `FK\u2192` declarations JSON-escaped; re-serialising with a non-ASCII JSON library unescapes all 52 and produces a ~116-line diff. Afterwards confirm it still parses with 36 top-level tables and all 52 escapes.
- ALREADY KNOWN, do not re-report: the catalog has 52 `FK\u2192` declarations (an ASCII grep for `FK->` misses them); a `sources` parent must name a wire CONSTRUCTOR never a METHOD name; six tables (`tf_message_actions`, `tf_message_entities`, `tf_message_medias`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`) have unfillable fabricated keys and are deliberately undeclared; `MirrorFactWriter` now drops row keys the DDL lacks into a separate `unmappedClues` channel but treats an EMPTY column listing as "table missing" so `no such table` still raises — so this defect must be fixed with a real migration, not worked around.
- SHARED WORKTREE: `AGENTS.md` is the operator's, not yours — leave it. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert anything you did not create.

VERIFICATION — narrow only, each under 100s:
  timeout -k 5 90 vendor/bin/phpunit tests/Schema 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpunit tests/Mirror tests/Ingest 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -10
  timeout -k 5 90 php bin/regenerate 2>&1 | tail -2   (twice — idempotent; paste both, known-good manifest hash aef6e07cc498)
Do NOT run the full suite, `composer verify`, or `TELEFRAME_PG=1` — those belong to GitLab CI and are far too slow for this shell.

REPORT BACK (tight, this exact structure):
1. Reachability: is `tf_messages_rich_message` actually written by the ingest path? The constructor, its carrier classification (top-level Update / nested / RPC-only / none), with file:line.
2. Your decision and its justification; if you added a migration, the columns and where they came from, plus both ratchet values old→new.
3. **Why the existing catalog⊆migrations assertion did not catch this** — the exact hole in the test, with file:line, and whether you closed it. This is the most important part of your report.
4. Any sibling tables with the same problem, with evidence.
5. The test name and the no-such-table-before / row-lands-after proof, pasted verbatim.
6. Every file changed, one line each.
7. Both narrow phpunit runs + phpstan + regen idempotence, pasted, with the manifest hash.
8. Anything that contradicts this brief — say so plainly with evidence.
9. Confirmation you edited no existing migration DDL, nothing under `src/Schema/Generated/**`, no `docs/**`, and staged/committed/pushed nothing.

I'll start by establishing ground truth on reachability.

Ground truth established. Now the test first, to capture the failing state.

**Before** captured verbatim. Now the migration.

Now closing the hole in the catalog⊆migrations assertion.

The new assertion bites. Now the two ratchets.

## Report

### 1. Reachability — YES, genuinely written by the ingest path

- **Constructor carrying it:** `message#7600b9d3` — `schema/sources/TL_telegram_v227.tl:121`, `rich_message:flags2.13?RichMessage = Message`. Target type `richMessage#baf39d8b` at `TL_telegram_v227.tl:2221`.
- **Carrier classification: top-level Update ctor.** `message` is a catalog ctor of `tf_messages` (`["messageEmpty","message","messageService"]`) and reaches updates via `updateNewMessage` / `updateMessageID` / `updateEditMessage` / `messages.messages`. Not nested, not RPC-only.
- **The chain, file:line:**
  - `src/Schema/schema/mirror-catalog.json:814` — `tf_messages.children` = `["rich_message","FK→RichMessage"]`.
  - `src/Schema/Mirror/MirrorTableResolver.php:255` — child table is *synthesized* by name: `"{$parentTf}_{$fieldName}"` = `tf_messages_rich_message`.
  - `src/Schema/Mirror/MirrorFactDecomposer.php:169` — `decomposeChildren()` iterates the direct children of a resolved parent, reads `$payload['rich_message']` and, at `:199-202`, emits a row.
  - `src/Schema/Mirror/MirrorFactWriter.php:116-118` — empty column listing is treated as "table missing", filter deliberately off; insert at `:135` raises.
- **Why it stayed hidden:** `rich_message` is `flags2.13`-gated — absent from virtually every message, and row existence = fact existence. Nothing was written until a rich message actually arrived.

### 2. Decision: hand-authored migration. Columns read off the real writer run, not the TL

Migrations are hand-authored by owner directive (`MigrationGenerator` disabled, `shipMigrations()` called with an empty map, `bin/regenerate` prints `0 tables`), so a curated-dial file is the only honest home.

I ran `MirrorFactDecomposer::decompose()` on a real `message` payload carrying a `richMessage`. The row it emits, verbatim:

```
{"account_id":7,"id":4242,"rtl":1,"part":0}
```

`account_id` scoping key; `id` is the **parent key travelling into the child as its FK**; `rtl`/`part` are boolean columns written unconditionally as `(int)(bool)`. `richMessage` is single-ctor → no `constructor` discriminator. Types follow the sibling convention (`tf_messages_factcheck`, `tf_messages_suggested_post`, the FK'd `tf_messages_media`): `integer('id')` matching the `tf_messages` PK, `unsignedBigInteger('account_id')` per MySQL-3780, booleans type-defaulted. No FK declared — the messages migration states cross-domain wiring belongs in `2026_09_14_299999_create_tf_foreign_keys.php`, whose DDL I must not edit.

**Ratchets:** `ShipDialGoldenTest` `assertLessThanOrEqual(30→31)`; `MySqlDialPortabilityTest::CURATED_DIAL_COUNT` `30→31`. Both record the reason inline.

### 3. Why the existing catalog⊆migrations assertion missed it — THE HOLE, and it is closed

`MirrorCatalogShipsInMigrationsTest::catalogTables()` returns **`array_keys($decoded)`** — the 36 catalog JSON top-level keys (`tests/Schema/MirrorCatalogShipsInMigrationsTest.php:378`, used at `:88`). `tf_messages_rich_message` is **not a JSON key at all**; it is a table name the *resolver* synthesizes from a parent's `children` entry. The name-set comparison could never see the ~360 synthesized children.

**Closed** with `test_every_write_reachable_child_table_is_created_by_a_shipped_migration` (`:201`): it walks `resolveAll($catalog->tableNames())`, takes each parent's `children` where `parentTf === parent->tfName` (the exact set `decomposeChildren()` writes — 154 tables), and asserts every one has a shipped `Schema::create`. Proven to bite, by removing the migration:

```
MirrorFactDecomposer::decomposeChildren() writes a row for 154 direct mirror child(ren),
and 1 of them no shipped migration creates: tf_messages_rich_message.
...
+Array &0 [ 0 => 'tf_messages_rich_message' ]
```

Plus `test_deep_child_gap_is_pinned_because_nothing_writes_them` (`:260`) pinning the dormant depth≥2 set as a count, so that class cannot grow silently.

### 4. Siblings

- **Depth-1 (actually written): ZERO.** `tf_messages_rich_message` was the *only* one of 154 write-reachable children with no shipped DDL.
- **Depth≥2: 206 tables** resolved with no shipped DDL — `tf_messages_rich_message_blocks/_photos/_documents`, `tf_admin_log_events_action_*` (18), `tf_bot_inline_results_send_message_rich_message*` (17), `tf_stars_transactions_*` (41), `tf_dialogs_draft_rich_message*`, etc. **They have no write path today**: `decomposeChildren()` walks only the resolved parent's direct children and `childRow()` (`:214`) does not recurse — `grep -rn -- "->children" src/` shows `MirrorFactDecomposer.php:169` is the only consumer. Real and dormant, one level further from any write; the new depth-1 assertion will name them the day the writer recurses. I did **not** create them — that would be speculative DDL for a write path that does not exist.

### 5. The test + before/after proof

`tests/Ingest/RichMessageChildPlacesRowTest.php`, two methods. Schema is the **real** shipped migrations via `ShippedStoreSchema::capsuleFor()`; nothing is hand-built; the row is the one the real decomposer emits.

**BEFORE** (control test + the same run without the new migration):
```
THROWN: Illuminate\Database\QueryException
SQLSTATE[HY000]: General error: 1 no such table: tf_messages_rich_message
(Connection: default, Database: :memory:, SQL: insert into "tf_messages_rich_message"
 ("account_id", "id", "rtl", "part") values (7, 4242, 1, 0))
tf_messages rows landed: 1
```

**AFTER** — permanent green, and the control is a permanent regression pin proving the writer still refuses to swallow it:
```
..                                                                  2 / 2 (100%)
OK (2 tests, 8 assertions)
```

### 6. Files changed
- `src/Laravel/Migrations/2026_09_29_000200_create_tf_messages_rich_message_table.php` — NEW, creates the table.
- `tests/Ingest/RichMessageChildPlacesRowTest.php` — NEW, before/after proof against real shipped DDL.
- `tests/Schema/MirrorCatalogShipsInMigrationsTest.php` — added the depth-1 write-reachable assertion (+the dormant-count pin) that closes the hole.
- `tests/Schema/ShipDialGoldenTest.php` — ratchet 30→31 with reason.
- `tests/Schema/MySqlDialPortabilityTest.php` — ratchet 30→31 with reason.

### 7. Verification

```
tests/Schema:            OK (229 tests, 18468 assertions)          11.6s
tests/Mirror tests/Ingest: OK, but some tests were skipped! Tests: 247, Skipped: 1   33.8s
phpstan src --level=5:   [OK] No errors
regenerate #1: regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
regenerate #2: regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
```
Manifest hash `aef6e07cc498` matches the known-good value both runs. No orphan phpunit in this repo (the two strays are a different project's CI under `/builds/`).

### 8. Contradicting the brief
- The brief said the live TL parse input is at the **package root**, not `src/Schema/schema/sources/`. Only `schema/sources/TL_telegram_v227.tl` exists; `src/Schema/schema/sources/TL_telegram_v227.tl` **does not exist** (`md5sum: No such file or directory`) — though `api.tl` / `api_full.tl` / `botapi-spec.json` do. My earlier grep hits on `src/Schema/schema/sources/api*.tl` were those other files. I used the root path, matching the existing tests.
- The brief framed `tf_messages_rich_message` as an isolated defect needing one migration. The evidence says it is the **unique instance of its class on the write path** (1 of 154) — which is a much better outcome than expected, and the 206 deep tables are a separate dormant class.
- I deliberately did **not** declare a foreign key, deviating from the `tf_messages_media`/`tf_messages_entities` precedent. Reason: the messages migration's own header states FK wiring is the 299999 migration's job, and editing that file's DDL is forbidden. This is recorded in the new migration's docblock as the same open gap its siblings carry.

### 9. Confirmations
- Edited **no** existing migration's DDL. `AGENTS.md` and `docs/verbatim-goals.md` show as modified in `git status` — **not by me**; they are the operator's / main-agent's and I left them untouched.
- Nothing under `src/Schema/Generated/**` touched. No `docs/**` touched. `src/Schema/schema/mirror-catalog.json` **not modified at all** (no surgery needed, no unescaping).
- **Nothing staged, nothing committed, nothing pushed.** No `git add -A`.
