You are a CHILD AGENT at level L2 (narrow, single-slice operations). You OWN exactly one slice: enriching the mirror catalog with Telegram layer-227 TL provenance for eight "blind" parent tables. You must NOT re-plan, widen scope, touch migration files, touch generated PHP models, regenerate anything, run migrations, or commit/push anything. You may spawn your own subagents (they would be L3) if a piece genuinely splits further, but most likely you will not need to.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Background
This repo (merezarezaei/teleframe) is building a Telegram MTProto mirror schema that must be a VERIFIED COPY of Telegram's database design, not a re-design. The specification of record is the TL schema file at schema/sources/TL_telegram_v227.tl. The routing/column-type authority is src/Schema/schema/mirror-catalog.json.

The fidelity auditor bin/audit-fidelity.php compares the actual generated mirror shape against that catalog + the TL source. It currently reports COPYING-GAP=5 (owned by another agent — do not touch) and UNEXPLAINED=51. All 51 unexplained rows are caused by these EIGHT parent tables having no usable TL provenance in the catalog:

- tf_bot_infos_description
- tf_channel_updates
- tf_channels
- tf_store_buckets
- tf_update_differences
- tf_update_routing
- tf_updates
- tf_updates_pts

Because the catalog cannot name their TL constructor / source entity, the auditor cannot attribute their columns to Telegram and classifies every column comparison against them as UNEXPLAINED.

## Your task
1. Read bin/audit-fidelity.php fully to understand EXACTLY what a "parent table needs in the catalog" for a column comparison to be attributable. Look at how it resolves a parent table's TL entity/constructor and how it derives expected columns/types. Do not guess — read the code.
2. For each of the eight parent tables above, find the corresponding Telegram constructor(s) in schema/sources/TL_telegram_v227.tl (search by the domain concepts: bot info description, channel updates, channels, store buckets, update differences, update routing, updates, updates_pts). Note that several of these may be *constructed* types in Telegram (e.g. a bare Vector or a wrapper) rather than plain tables — work out what the real shape is and record it honestly.
3. Read the existing entries in src/Schema/schema/mirror-catalog.json so you match its exact schema/field conventions for routing and provenance. Look at how OTHER tables already carry their provenance.
4. Add the minimal, honest provenance entries for those eight parents so the auditor can attribute their columns. Follow the file's existing conventions exactly — do not invent new fields. Where Telegram genuinely has no matching constructor, record that fact in the way the catalog's existing "unexplained"/absent-provenance convention does; do NOT fabricate a relation or a parent that does not exist in the TL source.
5. Validate the catalog is still well-formed JSON and that the auditor still runs to completion. Run, with real timeouts:
   - timeout -k 5 60 php -r 'json_decode(file_get_contents("src/Schema/schema/mirror-catalog.json"), true, 512, JSON_THROW_ON_ERROR); echo "catalog json OK\n";'
   - timeout -k 5 180 php bin/audit-fidelity.php 2>&1 | tail -40   (this is a read-only audit; it must not modify the tree — confirm with git status --short afterwards)
   Report the BEFORE and AFTER UNEXPLAINED counts exactly as printed.
6. Do NOT regenerate docs/schema/fidelity-audit.md, do NOT run bin/generate-mirror-shape.php, do NOT run any migration, do NOT touch src/Schema/Generated/**, and do NOT git add / commit / push. Another agent is editing migration files concurrently; stay in your lane.

## Hard constraints
- NEVER read .env or any file containing credentials, session strings, or access hashes. NEVER run anything that dials Telegram.
- Never run: teleframe:backfill, migrate:fresh, teleframe:daemon, teleframe:regenerate, any `php artisan migrate` against a real database.
- Every command must be bounded with `timeout -k 5 <seconds>`. An exit code 124 is a named failure you report, never a silent retry loop.
- If a command fails or a provider error hits you, RETRY THE SAME CALL roughly every 10 seconds. An external error is never a reason to stop, change scope, or declare a blocker.
- Never weaken or delete an assertion, never mark anything skipped, never fabricate a relationship to make a check pass.

## What to return
A compact report containing:
1. The exact mechanism bin/audit-fidelity.php uses to attribute a parent table's columns (the code path, with file:line references).
2. For each of the eight parents: the TL constructor(s) you matched (verbatim from the .tl file, with line numbers), and exactly what you added or changed in mirror-catalog.json.
3. The BEFORE and AFTER audit summary lines (comparisons / COPYING-GAP / UNEXPLAINED), verbatim from the run.
4. Confirmation that COPYING-GAP is unchanged at 5 and that you made no edits outside src/Schema/schema/mirror-catalog.json.
5. Anything you could NOT honestly attribute, and why, quoting the TL evidence.

I'll start by reading the auditor to understand exactly what attribution requires.

Clean tree (only untracked plan docs). Reading the auditor now.

Now I have the mechanism. Baseline run first (with `--no-write` so the tree isn't touched):

Baseline locked. Now the catalog loader's contract:

Now let me read the catalog and the ctor splitter:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Interruption: the whole wave was killed together by the upstream provider failure (all three siblings returned the identical `canceled: parent canceled` signature). Working tree is clean — `git diff` is empty, so you left no residue and lost nothing on disk. Your ORIGINAL task is unchanged and still in force. Pick up exactly where you stopped; do not re-plan and do not trust residue.

Re-orienting after the wave cancel. My baseline is established; the next step is measuring *why* each of the eight parents is blind rather than guessing. Let me write a read-only probe (in `/tmp`, so the repo tree stays clean).

No `constructorsNamed()` accessor — let me build the ctor→params map directly.
