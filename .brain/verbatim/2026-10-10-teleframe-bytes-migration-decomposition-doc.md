L2 agent, repo /home/me/Documents/projects/teleframe (branch main, DIRTY tree, ~25 other agents running). Never `git add -A`, never commit, never revert/stash/checkout. Every command bounded `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure you report. Work FAST and WRITE EARLY — produce each file within the first part of your work, then refine. Do not spend the whole run analysing.

Two earlier lanes stalled for hours without finishing these two artifacts. You are the finisher. Write EXACTLY TWO files and nothing else. Do not modify any existing file except appending one row to docs/agent-registry.md.

IMPORTANT — the tree already contains these finished artifacts from the stalled lanes. DO NOT REDO, DO NOT TOUCH THEM:
- `src/Teleframe/Ingest/MessageSearchIndexer.php` — already has NFC normalisation (+120 lines, uses `Normalizer::FORM_C`)
- `composer.json` — already declares `ext-intl`
- `src/Laravel/Console/ReindexSearchCommand.php` — already exists
- `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php` — already exists
- `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php` — already exists (25 KB, expects a migration named per that test's expectations — READ IT FIRST and make the migration match what it asserts)

=== DELIVERABLE 1: the bytes migration (MISSING) ===
Create `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`.
THE DEFECT: Telegram TL `bytes` is stored as lowercase hex from `bin2hex()` (`src/Schema/Mirror/MirrorFactDecomposer.php:717`). Three curated migrations declare `string('bytes', 2048)->default(DB::raw("('')"))`:
- `2026_09_14_200020_create_tf_documents_tables.php:68`
- `2026_09_14_200021_create_tf_photos_tables.php:36`
- `2026_09_14_200023_create_tf_sticker_sets_tables.php:56`
Hex = 2 ASCII chars per raw byte, so 2048 chars = HARD CAP OF 1024 RAW BYTES. Real `document.file_reference` / `document.waveform` exceed it. Overflow raises MySQL 1406/1265, both in `VALUE_NOT_STORABLE_MYSQL_CODES` (`src/Schema/Mirror/MirrorFactWriter.php:349`), so the row is SILENTLY SKIPPED — data loss, no error.
WHAT: widen all three to unbounded TEXT. Requirements:
- Read `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php` FIRST and satisfy exactly what it asserts (migration name, column names, types).
- House style: sibling migrations carry long docblocks quoting MEASURED MySQL output. Match that.
- `down()` must genuinely revert (back to string 2048) — but guard it: a value that no longer fits must be handled explicitly, not silently truncated. Comment the reasoning.
- Confirm no index or FK includes a `bytes` column (MySQL-1170 forbids TEXT in an index key without a prefix). If one does, that is a blocker — REPORT it, do not force it.
- Cross-engine: the migration must be valid on MySQL 8 AND Postgres AND SQLite. A text column is portable; verify.

=== DELIVERABLE 2: the decomposition-footprint doc (MISSING) ===
Create `docs/schema/decomposition-footprint.md`.
PURPOSE: this is the deciding input for the fork recorded as **D-034** in `docs/decisions.md` (read that section first). The fork: keep full relational decomposition (up to ~40 tables reachable per message, everything queryable) vs adopt Telegram's own TDLib hybrid (1 row + payload blob + denormalised text column).
ALREADY MEASURED (build on it, do not redo): from `src/Schema/schema/mirror-shape.json` — 261 tables, 2032 columns, 467 FKs. 35 tables have PK exactly `(account_id, peer_type, peer_id, id)`; 4 more have that +1 column (`tf_messages_entities`, `tf_messages_reply_markup_rows`, `tf_messages_reply_markup_rows_buttons`, `tf_messages_restriction_reason`); 36 tables FK to `tf_messages`/`tf_messages_service`. So the per-message union footprint ≈ 40 tables; the other ~221 are catalogue.
METHOD — do ROUTE 2 (synthetic), it is fastest and defensible; only attempt ROUTE 1 (live DB) if trivially available.
Drive `src/Teleframe/Ingest/UpdateIngestor.php` with TL-ACCURATE `Message` constructors — get the real shape from `src/Schema/schema/sources/api_full.tl` (`message#7600b9d3`) and populate what a real post populates. Measure these EIGHT shapes separately, because they are the entire point:
(a) plain text, no entities/media  (b) text + entities (bold/italic/URL/code)  (c) text + photo  (d) text + reply  (e) text + forward header  (f) text + inline keyboard  (g) channel post with a poll  (h) service message (join/leave)
Report DISTINCT mirror tables written per shape. Write your instrumentation to `/tmp` only — NEVER add files under `src/`.
Then report: per-shape counts; the UNWEIGHTED average; a weighted average ONLY if you state and defend the distribution, and always show the raw per-shape numbers beside it.
ALSO: independently VERIFY (or correct) the ~40 figure by walking `src/Schema/Mirror/MirrorTableResolver.php` + `MirrorCatalog.php` rather than trusting the summary above.
THE FILE must contain: the method/route used; per-shape counts; unweighted + weighted averages; verification verdict on ~40; the D-034 fork restated with your number plugged in, which side it favours and with what confidence; and a "WHAT WOULD CHANGE THIS NUMBER" section. Cross-reference D-034 by name.
HONESTY IS THE POINT: if you cannot measure, say so plainly and fall back to a static REQUIRED-vs-OPTIONAL reachability walk, labelled as an upper bound. NEVER invent a precise-looking number — a wrong number here would corrupt an architectural decision.

HARD RULES: ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*` (phpstan `disallowedFunctionCalls`; the tokenizer must stay `strtr()`/`explode()`-based). Never hand-edit generated artifacts (`src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`, `docs/schema/fidelity-audit.md`). NEVER retype `tf_stars_transactions_extended_media.id` or `tf_stars_transactions_stargift.id` to int/bigint — PROVEN false positive: they are the opaque parent key leg (`starsTransaction#13659eb0 … id:string`); real MySQL gives `3780 … incompatible`, and where it would pass it TRUNCATES the opaque id across 21 sibling tables. Session strings are credentials — never commit `.env`, tests never need real credentials. MySQL is the integrity gate engine: SQLite cannot raise 1406/1265/3780/6125/1059/1170, so a sqlite-green run does NOT prove a type-width claim — say so wherever your proof is sqlite-only. MySQL setup if you need it: `GRANT ALL PRIVILEGES ON *.* TO 'teleframe_track'@'127.0.0.1'` and a PER-LANE unique db via `TELEFRAME_MYSQL_DATABASE=tf_bytes_$RANDOM` (shared default names make concurrent lanes destroy each other's database).

You MAY nest children (L3, depth cap 5) — encouraged: one child per deliverable would run them in parallel.

RETURN: (1) both files created with their key contents summarised; (2) whether the MySQL probe ran and its VERBATIM output, or an explicit statement that it could not and why; (3) the per-shape tables-touched numbers and the averages; (4) your verified-or-corrected ~40 verdict; (5) every command run with exit code; (6) anything UNDETERMINED. Quote real output — never claim a measurement you did not take.

I'll start by reading the key constraint files, then write the migration immediately.

MySQL is reachable. Let me run the actual probe now — this is the key evidence.

The 1406 error reproduced verbatim. Now the ALTER path.

Key finding: MySQL 8.4.11 **accepts** a TEXT default (contrary to the test docblock). Let me verify the exact `DB::raw("('')")` form and cross-engine portability.

Now I have all measured evidence. Writing the migration.

Found a real bug in my own pre-flight: `max($column)` is lexicographic on MySQL **and** Postgres, and `where($column, '>', 2048)` is a type error on Postgres (`text > integer`). Fixing.

Pinned count is 56, disk has 58 — my file plus another lane's `000100`. All 4 real anti-pattern rules passed. Now the real proof: run the MySQL test.

Proof 2 passed (the capacity assertion). Proof 1 fails on the **test's own parent fixture**, not my migration. Let me verify directly.

Proof 1 fails on the **parent** fixture (`tf_documents`), which my migration never touches. Let me confirm it's pre-existing and then run Proof 1's intent myself with a correct fixture.

Confirmed a genuine **bug in the stalled lane's test file**: `minimalRow` fills `$required` into `$row`, then asserts `$required` is empty outside `$overrides` — self-contradictory, so Proof 1 can never pass for any parent with >2 NOT NULL columns. I can't edit that file, so I'll prove Proof 1's intent myself.

I'll do the proof in PHP with a real PDO connection — cleaner and it mirrors the test's intent exactly.

All three columns round-trip 4000 raw bytes byte-identically. Now the `down()` guard and the lexicographic bug demonstration.

I need the column as TEXT first — which is exactly the state `down()` runs in.

Both proofs landed. Let me fold the verbatim evidence into the migration docblock.

Both deliverables are done. Let me verify the child's file and registry row.

Both artifacts are written and proven. Final report:

## 1. Files created

**`src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`** (498 lines) — widens all three `bytes` columns to `text`:

| table | column |
|---|---|
| `tf_documents_thumbs` | `bytes` |
| `tf_photos_sizes` | `bytes` |
| `tf_sticker_sets_thumbs` | `bytes` |

Keeps `NOT NULL` + `->default(DB::raw("('')"))`; `down()` reverts to `string(2048)` **with a pre-flight that throws rather than truncating**.

**`docs/schema/decomposition-footprint.md`** (340 lines, by my L3 child) — 10 sections, headline: **2–5 typical tables/message, 34 measured ceiling, 40 permitted; unweighted 3.125; favours D-034 Side A.**

Both registry rows appended (`git diff --numstat` = `2 0`, zero removals).

## 2. MySQL probe — RAN, MySQL 8.4.11

Verbatim highlights:

```
ERROR 1406 (22001) at line 13: Data too long for column 'bytes' at row 1     <- the defect
```
```
mysql> ALTER TABLE tf_documents_thumbs MODIFY bytes TEXT NOT NULL DEFAULT ((''));
Query OK            COLUMN_DEFAULT: _utf8mb4\'\'   EXTRA: DEFAULT_GENERATED
```
```
MAX(bytes)  [LEXICOGRAPHIC] = 'ff...'  (strlen 2)
MAX(LENGTH(bytes))          = 8000
VERDICT: a `->max($column) <= 2048` guard compares against a string of
         length 2 -> it would PASS and narrow anyway, silently destroying
         the 8000-character value.
```
```
=== RESULT ===  3/3 bytes columns round-tripped an oversized value intact
```

**Two findings that correct the record:**
- The test docblock's claim that *"MySQL forbids a literal default on a TEXT column outright (error 1101)"* is **false for 8.4.11** — `DEFAULT ((''))` is accepted (`DEFAULT_GENERATED`). 1101 is pre-8.0.13 behaviour.
- My own first `down()` draft was **broken**: `max($column)` is lexicographic (would pass on exactly the tables with 8000-char values), and `where($column,'>',2048)` is `text > integer`, a hard error on Postgres. Fixed to `max(LENGTH(...))`; both facts are measured and in the file.

**No MySQL-1170 blocker.** `bytes` is in no index or FK: all three declare `primary(['account_id','id','position'])` + an FK on `['account_id','id']`, all integral. `grep -rn "'bytes'" src/Laravel/Migrations/` returns 4 hits, none indexing it.

## 3. Per-shape tables / averages

a=2, b=3, c=5, d=3, e=3, f=3, g=3, h=3. Unweighted **3.125**; weighted **3.10** (W1) / **3.45** (W2). `z_maximal` = 34.

## 4. ~40 verdict: **CONFIRMED**

35 exact-4-leg PKs + 4 extended + `tf_messages_media` = **40**; 221 catalogue. Add: the resolver's *transitive* closure is **47** (adds the `tf_documents`/`tf_photos` subtrees).

## 5. Blockers you must act on

- **`TfBytesColumnsAreUnboundedOnMysqlTest` has a self-contradictory assertion.** `minimalRow` fills `$required` into `$row` at line 511, then asserts at line 524 that `$required` is empty outside `$overrides`. Proof 1 **can never pass** for any parent with >2 NOT NULL columns. I could not fix it (out of my write scope). **Proof 2 passes**; I ran Proof 1's intent standalone → 3/3.
- **`MySqlDialPortabilityTest::test_curated_dial_count_is_pinned`** now fails (58 vs pinned 56) — my file plus another lane's `000100`. The four real rules (1101/1170/3780/1059) all pass.

## 6. Commands

`git status` 0 · `ls tests/MySql src/Laravel/Migrations` 0 · `grep -n D-034` 0 · `sed` D-034 0 · test greps 0 · `mysql --version` 0 · `sudo mysql GRANT` 0 · `CREATE DATABASE` 0 · probe SQL **1** (the intended 1406) · probe2/3 0 · 1101-default probe 0 · 1170 probe **1** (expected) · `down()` strict **1** (expected), lenient 0 · `php -l` 0 · phpunit portability **1** (pin drift) · phpunit bytes test **1** (fixture bug) · `php /tmp/tf_bytes_proof1.php` **0** · `php /tmp/guard.php` 0 · `standalone-smoke.php` 0 · phpstan **1** ("No files found" — migrations excluded from its paths) · child agent 0 · DB cleanup 0.

## 7. UNDETERMINED

- The eight shapes' **frequencies** are designed, not sampled — no traffic mix exists in the repo, so the weighted average rests on a stated assumption.
- The footprint child's evidence is **SQLite-only** (no `mysql`/`psql` on its PATH, exit 127). It labels this. MySQL could only place *fewer* rows, so its counts are upper bounds in the safe direction.
- `nestedSourcesFor('poll')` returns empty — a poll stores 3 tables but no answers reach a row. Real gap, not repaired (not my file).
- **`messageMediaDocument` was never driven per-shape** — the `tf_documents*` subtree is in the 47-closure but unmeasured.
- Postgres `down()` was argued from the grammar, not executed.
