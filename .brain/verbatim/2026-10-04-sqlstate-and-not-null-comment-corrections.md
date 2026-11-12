You are a **Level L2 agent** in /home/me/Documents/projects/teleframe (branch `main`, tree CLEAN). You have a NARROW job: two small edits. Do exactly these. **Do NOT delegate and do NOT fan out** — two previous attempts at this job spent their whole budget delegating measurement subagents and produced no edits at all. Measure inline yourself, with your own tools. Budget your time so the edits and the commit definitely land.

## Job 1 — `src/Schema/Mirror/MirrorFactWriter.php`

The file asserts, in one passage, that two comments in the file claim SQLite's SQLSTATE "is `HY000` for every error it ever raises", and that this claim is **FALSE**. But **those two comments were never changed.** `grep -n HY000 src/Schema/Mirror/MirrorFactWriter.php` still shows the original wording at lines **254** and **313** (also at 1060, 1264, 1268, 1287, 1290, 1292).

So the file contradicts itself: one passage denies the claim; the file still makes it.

1. `grep -n HY000 src/Schema/Mirror/MirrorFactWriter.php` and read every site.
2. Measure what SQLite actually reports: boot the test connection and trigger representative errors — a constraint violation, a missing table, a syntax fault — and record the SQLSTATE each raises. Use `tests/Store/ShippedStoreSchema.php::capsuleFor()` (read it first).
3. Act on your measurement:
   - Old comments genuinely false → fix the wording at `:254` and `:313` so the file stops asserting what it elsewhere denies. Keep the newer passage.
   - Newer passage itself wrong → remove or rewrite it instead, and say why.
   Either way the file must end up asserting ONE thing, not two.

## Job 2 — `tests/Mirror/BareDiscriminatorColumnTest.php`

Docblock near lines 76-78 says: *"a test that waits for a `QueryException` would pass forever"*. That is **inverted** — a test awaiting an exception that never arrives would **fail** forever, the opposite harm.

Its neighbour claims SQLite does **not** enforce `NOT NULL`. Measure it: insert `''` into an `INTEGER NOT NULL` column and into a `TEXT NOT NULL` column. Test the hypothesis that SQLite **does** enforce NOT NULL and that what is lax is **type** (a loose value landing in `INTEGER NOT NULL` succeeds where MySQL would coerce or reject). Record what you measured.

Fix both statements.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```
Report exact counts from real output. If a run is going long, report what you have and commit — do not stall.

## Constraints

Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. Never weaken an assertion or `markTestSkipped`. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. **A comment carrying an unmeasured number is a defect** — cite the command for every number.

**TOOL HAZARD, hit by a previous lane on this exact job:** the `edit` tool silently re-indents or re-sorts code on write — it reordered two `use` imports in another file and re-indented a docblock line in `tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php`, producing a whitespace-only diff that had to be reverted. **After your edits, run `git diff` and confirm your diff contains ONLY the lines you meant to change.** If you see incidental re-indentation or import reordering, revert those hunks before committing.

**Line-shift caution:** commits today added large comment blocks inside `MirrorFactWriter.php`. Re-grep before quoting or editing any `file:line` citation into it, and if you edit a header or large docblock, re-resolve every citation pointing into that file.

**Files you own:** `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Mirror/BareDiscriminatorColumnTest.php`.

**Do NOT touch:** `docs/decisions.md`, `docs/agent-registry.md`, `docs/schema/mirror-relation-graph.md` (generated — `php bin/generate-relation-graph.php`, never hand-edit), `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`, `tests/Ingest/MessageMediaReachesTheWriterTest.php` (another lane owns those RIGHT NOW), and the rest of `src/Schema/Mirror/` and `tests/Schema/Mirror/`.

## Commit

One commit, **explicit paths, never `git add -A`**. Subject `docs(mirror):`, blank line, body carrying what you measured and which contradictory statement you made true.

## Return

1. SQLSTATE per error class triggered, and the NOT NULL / type findings, with commands.
2. Every `HY000` site and which you changed.
3. Which contradictory statement you made true, and why.
4. Before/after wording at both docblocks.
5. Confirmation that `git diff` showed no incidental whitespace or import churn.
6. Exact gate counts.
7. Commit SHA.
8. Anything else false you found, `file:line`.

A claim you did not measure is worse than a gap you name.

I'll start by registering and measuring. Let me first look at the actual files.

Now let me measure. First, read the test helper.

Now the measurement script.

Fixing the probe (unique case hit NOT NULL first; array insert is a Laravel-side error).

One clean typeof probe to nail the type finding:

Now the crux for Job 2 — does the pre-fix row (key **absent**) actually raise on sqlite?

Measurements are decisive. Now the edits — Job 1 first.

Now the two remaining repetitions of the same false claim (`:1060`, `:1264`, `:1290`):

Now Job 2 — the inverted claim and its false neighbour.

Now verifying the diff has no incidental churn.

My edits were swept into a concurrent lane's `git add -A` salvage commit (`3fc09873`). Let me verify content, then check the one passage my edits made stale.

Diff is clean. Verifying my earlier edits survived into HEAD, then running gates.

All edits are in place. Running the gates.

One failure — let me determine whether it is mine before reporting.

Generator never reads my files. Running phpstan, then proving the failure's provenance in an isolated worktree.

Proven inherited: the failure reproduces identically at `HEAD~1`, before my edits. Cleaning up and committing.

Done. Both files now assert one thing each; gates run; committed as `15c9e781`.

## 1. Measurements

SQLite 3.46.1 (PDO), one statement per class, via an in-memory capsule booted by `tests/Store/ShippedStoreSchema::capsuleFor()`:

| error class | SQLSTATE | driver code | message |
|---|---|---|---|
| missing table (INSERT + SELECT) | `HY000` | 1 | `no such table: tf_no_such_table` |
| unknown column (INSERT) | `HY000` | 1 | `table tf_probe has no column named nope` |
| unknown column (SELECT) | `HY000` | 1 | `no such column: nope` |
| syntax fault (`selct 1`) | `HY000` | 1 | `near "selct": syntax error` |
| UNIQUE violation | **`23000`** | 19 | `UNIQUE constraint failed: tf_probe.uniq` |
| NOT NULL, omitted | **`23000`** | 19 | `NOT NULL constraint failed: tf_probe.i` / `.t` |
| NOT NULL, explicit `NULL` | **`23000`** | 19 | same |

NOT NULL / type finding, against the shipped `tf_chats_default_banned_rights` (`constructor` = `TEXT notnull=1 dflt_value=NULL`):

- pre-fix row, key **ABSENT** → **REJECTED** `23000`/19 `NOT NULL constraint failed: …constructor`
- same row with `constructor => ''` → **ACCEPTED**
- on a probe table: `''`, `0`, `'abc'`, `1.5` all landed in `INTEGER NOT NULL` (`typeof()` → text, integer, text, real); `'12'` → integer `12`; a 400-char value landed in `varchar(8)`

Commands: `timeout -k 5 180 php /tmp/codeg-acp/2052-66b1b27e/measure_sqlite.php`, `…/measure_nn.php`, `…/measure_prefix.php`.

## 2. Every `HY000` site, and what changed

Old line numbers → disposition:

- **254** `UNKNOWN_COLUMN_SQLSTATES` — **changed** (was "for EVERY error")
- **313** `VALUE_NOT_STORABLE_SQLSTATES` — **changed** (was "for every error it ever raises")
- **1060** `placeRow()` — **changed** ("HY000 for every error" parenthetical)
- **1264** `isUnknownColumn()` inline comment — **changed** ("its code for everything")
- **1287–1293** value/column arm — **changed** (kept the true MySQL half, corrected the sqlite half)
- **382–400** the correction passage itself — **kept and rewritten as APPLIED**; it was the only correct statement, so per your instruction I kept it and fixed the four false ones
- `if ($state === 'HY000')` at now-1306 — **code, untouched**

## 3. Which contradictory statement I made true

The **old comments (254/313)**. The newer passage was right on my measurement, so it stayed. `HY000` is sqlite's *generic* state for the non-integrity family — integrity violations are `23000`/19. No behaviour changed: `isUnknownColumn()` always also required a phrase no integrity violation contains, and `23000` never entered that branch anyway.

## 4. Before/after

**`MirrorFactWriter.php:254`** — before: `SQLite HY000 — for EVERY error, so the code carries no information` → after: `SQLite HY000 (driver code 1) — its GENERIC state, NOT the state of every error it raises: measured on sqlite 3.46.1 an integrity violation (UNIQUE and NOT NULL both) reports 23000 / 19 instead`, plus a provenance paragraph naming `capsuleFor()` and the six measured classes.

**`MirrorFactWriter.php:313`** — before: `it does not enforce VARCHAR(n) length at all, so there is no such failure to catch, and its SQLSTATE is HY000 for every error it ever raises` → after: the `VARCHAR(n)` half kept and *measured* (40- and 400-char values landed in `varchar(8)`), and the SQLSTATE half corrected to `an integrity violation reports 23000/19 and every other fault the generic HY000/1, so neither state names THIS fault`.

**`BareDiscriminatorColumnTest.php:76`** — before: `sqlite will happily insert '' into a NOT NULL-without-default column, so a test that waits for a QueryException would pass forever` → after: measured bullets (absent key REJECTED `23000`/19; `''` ACCEPTED), the corrected claim that sqlite **does** enforce NOT NULL and that what is lax is **type**, and the inversion named — the post-fix row raises nothing, so an exception-awaiting test waits on an exception that never comes and fails forever, and would still pass on a row carrying `''`.

## 5. Diff hygiene

`git diff` before committing showed exactly one hunk in one file: the correction passage. `git diff -w --stat` showed the same 27/8 lines — i.e. **no whitespace-only or import churn**. Final `git status --short` clean.

## 6. Gate counts (real output)

- `phpunit tests/Schema tests/Mirror tests/Ingest` → `Tests: 666, Assertions: 24719, Failures: 1, Skipped: 2` (54.656s). The 2 skips pre-exist; I added none.
- `phpstan -c phpstan.neon.dist` → `[OK] No errors`

**The 1 failure is not mine, and I proved it rather than asserting it:** `RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run` (generated `docs/schema/mirror-relation-graph.md` is stale). It reproduces identically in a throwaway worktree at `HEAD~1`, and `bin/generate-relation-graph.php` greps clean for both files I touched. I did **not** regenerate it — that file is on your do-not-touch list and another lane owns it.

## 7. Commit

`15c9e781` — `docs(mirror): make the sqlite SQLSTATE correction the file's only claim`

**One thing you must know about the commit split.** A concurrent lane ran `git add -A` and its salvage commit `3fc09873` swept my first five edits (254, 313, 1060, 1264, 1290) *and* the test-file rewrite into its own commit, before I could stage them. So `15c9e781` carries only the correction-passage rewrite; the rest of my work is inside `3fc09873` under someone else's message. Content is correct and complete in `HEAD` — I verified each site post-hoc — but the attribution is wrong, and that is the `git add -A` hazard the doctrine warns about, happening for real.

## 8. Other things false

- `tests/Mirror/BareDiscriminatorColumnTest.php:190-191` (pre-edit) and `:235` — both claimed sqlite "would have papered over" the pre-fix row. Measured false: it raises `23000`/19. Both fixed.
- `src/Schema/Mirror/MirrorFactWriter.php:311-312` asserted the `VARCHAR(n)` non-enforcement without a measurement. True, but it is the exact defect you warned about — a comment carrying an unmeasured claim. Now cited.
- **Not fixed, outside my two files:** `docs/schema/mirror-relation-graph.md` is stale against the executed schema, and some commit before mine changed a migration without regenerating it. That is a red gate in `tests/Schema/` owned by another lane.
- One caveat on my own method: my first probe mislabelled three rows "UNIQUE violation" because a `NOT NULL` violation fired first, and my `$base + ['id' => …]` union kept the left-hand `id`, so two "distinct" inserts collided on one key. Both scripts were corrected and re-run; only the re-run numbers appear above.
