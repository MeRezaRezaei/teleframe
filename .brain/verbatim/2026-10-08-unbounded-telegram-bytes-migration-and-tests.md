L2 agent, repo /home/me/Documents/projects/teleframe (branch main, DIRTY tree, other agents editing now). Never `git add -A`, never commit, never revert/stash/checkout. Touch only your own files. Every command bounded: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you report, never a silent retry.

TASK: make every Telegram `bytes` column unbounded so no row is silently dropped for size.

THE DEFECT (verified): TL `bytes` is stored as lowercase hex from `bin2hex()` at `src/Schema/Mirror/MirrorFactDecomposer.php:717`. Three curated migrations declare `string('bytes', 2048)->default(DB::raw("('')"))`:
- `src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php:68`
- `src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php:36`
- `src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php:56`

Hex is 2 ASCII chars per raw byte, so 2048 chars = a HARD CAP OF 1024 RAW BYTES. Real `document.file_reference` and `document.waveform` exceed that. Overflow raises MySQL 1406/1265, and BOTH are in `VALUE_NOT_STORABLE_MYSQL_CODES` at `src/Schema/Mirror/MirrorFactWriter.php:349` — so the row is SILENTLY SKIPPED as a per-row degradation. Data loss, no error.

DELIVERABLES:
1. New migration in `src/Laravel/Migrations/` dated after `2026_10_08_000100` (newest shipped) widening those 3 columns to unbounded TEXT. Match the house style: sibling migrations carry long docblocks quoting MEASURED MySQL output. `down()` must be a genuine reversal.
2. A test proving a >1024-raw-byte value now persists intact. Name it so no other agent collides. MySQL proof is REQUIRED (SQLite cannot raise 1406/1265) — put it in `tests/MySql/` per `tests/MySql/MySqlTestCase.php` and SAY it needs a MySQL lane rather than claiming a sqlite-green run proves it. MySQL setup: `GRANT ALL PRIVILEGES ON *.* TO 'teleframe_track'@'127.0.0.1'` and a PER-LANE unique db via `TELEFRAME_MYSQL_DATABASE=tf_bytes_$RANDOM` (shared default names make concurrent lanes destroy each other).
3. Confirm or refute, each in one line: (a) `MirrorFieldDecomposer::hexLengthForBytes()` returns 0 and is never called — wire it up or remove it, say which; (b) the audit expects `bytes` as unbounded `text` at `bin/audit-fidelity.php:710-716`, contradicting the curated dial — reconcile; (c) no docblock justifies the 2048; (d) whether `MigrationGenerator.php` would regenerate a 2048 (I believe not); (e) no index or FK includes a `bytes` column (MySQL-1170 forbids TEXT in an index key without a prefix).
4. Your call: should `VALUE_NOT_STORABLE_MYSQL_CODES` still absorb 1406/1265? My read is NO — a length overflow is real data loss and should surface, not be absorbed. Implement or argue against, with evidence.
5. Append an entry to `docs/decisions.md` (append only, never rewrite existing).

HARD RULES: ZERO regex — `preg_*()` banned in `src/Teleframe/*` and `src/Core/*` (phpstan `disallowedFunctionCalls`). Never hand-edit generated artifacts (`src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`, `docs/schema/fidelity-audit.md`). NEVER retype `tf_stars_transactions_extended_media.id` or `tf_stars_transactions_stargift.id` to int/bigint — PROVEN false positive (opaque parent key leg `starsTransaction#13659eb0 … id:string`; MySQL gives 3780 "incompatible", and where it would pass it TRUNCATES the opaque id across 21 sibling tables). Session strings are credentials — never commit `.env`.

You MAY nest children (L3, depth cap 5) and are encouraged to parallelise.

RETURN: (1) files changed, file:line; (2) verbatim MySQL probe output proving or disproving the fix; (3) verdicts on (a)-(e); (4) your decision on 1406/1265 with reasoning; (5) every test run with exit code + output; (6) UNDETERMINED items with what you inspected. Quote real output — never claim an unobserved result.

I'll start by verifying the defect and reading the relevant files.

Defect confirmed. Now let me investigate items (a)-(e) in parallel.

MySQL is reachable. Let me set up the lane DB and gather remaining evidence in parallel.

MySQL lane is up. Now let me get **measured** MySQL evidence for the migration docblock.

Confirmed: **1406 raised, 2048 chars = 1024 raw bytes**. Let me capture the clean verbatim transcript, then fan out.

Measured and confirmed. Now let me gather real-size evidence, then fan out parallel children.

Audit shows 48 STORAGE-TRANSLATION, and it does **not** flag these bytes widths. Let me check why, then fan out.

All 48 are C7 (vector `position`), not C3 — so the audit never compared these columns. Let me find the `mirror-shape.json` source of truth, then fan out.

Let me gather the last evidence pieces, then fan out parallel children.

Evidence complete. Now fanning out three parallel L3 children with disjoint file ownership.

Now the MySQL test child and the audit-reconciliation child in parallel.

Children dispatched. While they run, let me investigate item (4) — the 1406/1265 absorption decision.

Let me check whether the clue actually surfaces, since that decides item (4).

Important find — `string('waveform', 255)` exists. Let me investigate.

A worse instance found: `tf_documents.waveform` is `string(..., 255)` — a **127 raw byte** cap on a TL `bytes` field. Let me sweep for all `bytes` columns.
