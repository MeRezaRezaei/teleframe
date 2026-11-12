You are an L4 read-only bug-hunt child in the Teleframe repo at /home/me/Documents/projects/teleframe (git branch `main`, working tree DIRTY, ~25 other agent lanes editing concurrently).

## ABSOLUTE RULES (violating any fails the task)
- NEVER edit, create, write, append, stage, commit, revert, stash, or checkout ANY file. Not even a scratch file. Read-only means read-only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- Every command MUST be bounded: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit 124 is a NAMED FAILURE to report, not retry silently.
- Do NOT run `bin/regenerate` or any `bin/generate-*.php` in write mode — they overwrite generated trees other lanes own.

## YOUR NARROW SLICE: regeneration fidelity for the METHOD layer

Directories in scope:
- `src/Core/Methods/Generated/` (currently: Account.php, Auth.php, Contacts.php, Help.php, Messages.php, Users.php)
- `src/Bot/Methods/Generated/` (currently: Bots.php)

### Hunt specifically for
1. **`@generated` marker audit.** Does EVERY `.php` file in those two directories carry an `@generated` marker (in a docblock or comment)? List any file missing it with `file:line`. Report the count checked.
2. **Hand-edit detection.** Compare each generated file against what the generator would emit, WITHOUT running the generator in write mode. Specifically: read the generator that produces these files (look in `src/Schema/Generator/` — likely `RequestGenerator.php`, `CodeWriter.php`, and/or `SchemaRegenerator.php`; also `bin/regenerate`) and determine what the emitted shape is. Then look for anything in the generated files that the generator would NOT produce: hand-added methods, hand-edited bodies, hand-added `if`/branches, suspicious magic constants, ids that appear nowhere in the source .tl.
   - A cheap high-signal version: for every embedded hex id in the generated files, check whether the corresponding name#id line exists in `src/Schema/schema/sources/api_full.tl` (the layer-227 WIRE MIRROR). An id present in generated code but ABSENT from the wire mirror .tl is a hand-injected or drifted id. Do this read-only with `grep`/`php -r`.
3. **Non-generator writers.** Find every code path that WRITES to those two directories. Grep the whole repo (including `bin/`, `src/Schema/`, `composer.json` scripts) for writes to `src/Core/Methods/Generated` or `src/Bot/Methods/Generated`. Report any writer that is not the schema pipeline.
4. **Idempotence.** The repo documents an idempotence gate: `php bin/regenerate --out=/tmp/regen-a && php bin/regenerate --out=/tmp/regen-b && diff -r /tmp/regen-a /tmp/regen-b`. DO NOT run this (it writes). Instead, statically reason about whether the generator is deterministic — look for unordered iteration (`foreach` over an assoc array built from a hash, `array_rand`, `glob` without `sort`, `uniqid`, `time()`, `mt_rand`) in the method-layer generation path. Determinism failures in a generated file are a real finding: the regeneration gate would be flaky and two lanes could produce different bytes for the same file.

## METHOD — mandatory
- Quote code with exact `file:line`.
- REFUTE each suspicion before reporting. Put refuted ones in RULES OUT. Do NOT pad findings with speculation.
- Distinguish CONFIRMED (you ran the check) from SUSPECTED (reasoned statically).

## RETURN FORMAT (exact structure)
1. `GROUND TRUTH` — how these dirs are produced, and by which generator, with file:line.
2. `FINDINGS` — numbered; each with severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, the defect, the concrete trigger, confidence, and the refutation check you ran.
3. `RULES OUT` — suspicions investigated and REFUTED, with the evidence.

Be rigorous and concise.

I'll start by orienting in the repo and understanding the generation pipeline.

The generator is `bin/generate-method-builders.php`, and it has a **read-only `--check` mode**. That's my strongest hand-edit detector. Let me verify it's truly read-only first, then run it.

Note: `graphify-out/` polluted that grep. Let me redo it cleanly, and run the generator's read-only `--check` mode with a before/after hash snapshot to *prove* I didn't write.

Excellent — `--check` passes and the tree is provably unchanged. Now the marker audit, writer inventory, and determinism analysis.

Marker audit clean; only the generator writes. Now the crucial part: verify the `--check` gate is actually **wired into CI** — an unwired drift gate is a real finding. And check determinism + the cleanup-loop scope.

Two structural leads. Let me pin down `composer.json:114`, the CI gate wiring, and run the hex-id audit.

Critical lead: the CI regen job never runs `--check`. Let me verify the drift-coverage gap and the wire-mirror name check.

Now the wire-mirror name check — the substitute for the hex-id probe (since no hex ids exist), plus verifying the `--check` gap is real.

Strong lead — but I must refute my own probe. Let me check whether my regex/format assumption is wrong, and what layer api_full.tl actually is.

My regex was wrong — `.tl` format is `name#id params = Type;` (no space before `=`). Re-running correctly:

All 20 wire-OK. Now let me confirm the CI gap is real and check the cleanup-loop scope (Bot dir never cleaned).

Let me verify the last two items: whether the generators excluded from the packagist archive can even run, and whether `verify` (the local gate) catches drift.

Let me confirm the last high-value check: whether a hand-edit to a generated file would actually be caught by the existing PHPUnit suite (the other possible drift net).

Investigation complete. All checks run read-only; the tree hash was identical before and after.

## 1. GROUND TRUTH

These two directories are produced by exactly one generator: **`bin/generate-method-builders.php`** — *not* `src/Schema/Generator/RequestGenerator.php` (that is the Schema/DataCore path, and `bin/regenerate` never touches these dirs).

- Output roots: `bin/generate-method-builders.php:31` (`src/Core/Methods/Generated`) and `:327` (`src/Bot/Methods/Generated`).
- Input: `src/Schema/config/curated-methods.json` (`:29`) → validated through `MethodRegistry::load()` against `methods-mtproto.json` (layer **229**) + `methods-botapi.json`.
- Emit shape: `$renderGroup()` `:209-239` (group class + one builder per curated method) and `$renderBuilder()` `:126-198`.
- Marker stamp: `const HEADER_DATE = '2026-08-28'` (`:25`), emitted at `:148` (per-builder) and `:217` (per-group).
- Writers: `mkdir` `:314`, `unlink` `:318`, `file_put_contents` `:342` — **all three are inside `if (! $checkOnly)`**, so `--check` (`:335-339`) is genuinely read-only.

## 2. FINDINGS

**1. HIGH — the method-builder drift gate is not wired into any CI job.** Confidence: **CONFIRMED** (grepped).
`bin/generate-method-builders.php` is the only writer, but `.github/workflows/` contains **zero** references to it, and `composer verify` is `["@guard","@test","@stan","@smoke"]` (`composer.json`) — no generator. `regen-gates.yml` runs `bin/regenerate` (`:347,348,384,416`) which covers only `src/Schema/Generated` and `src/Laravel/Migrations`. The `tests/` tree also has **zero** references to the generator.
*Trigger:* edit any builder body in `src/Core/Methods/Generated/*.php`, or add a curated entry to `curated-methods.json` and forget to re-run. Every gate stays green — `--check` is the only thing that can see it, and nothing runs it.
*Refutation I ran:* grepped `.github/` for `generate-`/`method-builders`/`Methods/Generated` → no hits; grepped `tests/` for `generate-method-builders` → no hits. The one non-archive hit at `composer.json:114` is inside `archive.exclude`, not a gate.
*Note:* `SchemaAuditCommand.php:102` lists it in `pipelineSteps()`, so the gate exists at the artisan surface — just not in any automated path.

**2. LOW — `composer.json:114` excludes the generator from the packagist dist, so consumers cannot run the drift check either.** Confidence: **CONFIRMED** (parsed `composer.json`). Downstream of finding 1: the shipped artifact keeps `@generated` files no consumer can validate.

**3. LOW — `--check` cannot detect an orphaned file; it only iterates the groups it will write.** Confidence: **CONFIRMED** by reading `:333-339` (iterates `$groups`, never lists the directory) vs `:316` (`scandir` is inside `if (! $checkOnly)`).
*Refutation:* I checked whether this is reachable — bot-http maps to exactly one hardcoded class `$groupClass = 'Bots'` (`:263-264`), so `src/Bot/Methods/Generated/` can never orphan. `src/Core/Methods/Generated/` *can* orphan in write mode (a group removed from the curated list leaves a stale file only if the `unlink` sweep misses it, which it does not at `:316-318`). **Currently latent, not exploitable** — reporting as LOW, not HIGH.

## 3. RULES OUT

- **Hand-edits / drift in the committed bytes.** `--check` returned `method builders: clean`, exit 0; tree hash `c252541b881f5a3ef39131faf1b34bf2` identical before and after; `git status` clean vs HEAD. The committed tree is **byte-identical to a fresh generation**.
- **My own hex-id probe (false alarm, self-refuted).** The task suggested cross-checking embedded hex ids against `api_full.tl`. There are **zero** hex/CRC literals in these files (`grep -cE "[0-9a-f]{8}"` → 0); the builders emit **name** strings (`'_' => 'messages.sendMessage'`), not wire ids. The probe has no subject here.
- **Drifted/hand-injected method names.** All 20 curated mtproto names resolve in **both** the 229 catalog (`layer=229`) and the 227 wire mirror — e.g. `messages.sendReaction#d30d78d4`, `auth.importBotAuthorization#67a3ff2c`, all20 `WIRE-OK`.
- **Non-generator writers.** Clean grep over `bin src tests config composer.json .github` → only the generator (writes) and `tests/Core/Schema/GeneratedBuildersTest.php:16` (a `require_once` read).
- **Missing `@generated` markers.** All **7 files** carry them (`Account.php:10`, `Auth.php:10`, `Contacts.php:10`, `Help.php:10`, `Messages.php:10`, `Users.php:10`, `Bots.php:10`), plus one per builder (35 markers total).
- **Non-determinism.** No `time()`/`rand`/`uniqid`/`shuffle`/`glob`/`usort`/`mt_rand` in the generator, `MethodRegistry`, or `TelegramMethod`. `HEADER_DATE` is a hardcoded const, not `date()`. Order flows `curated-methods.json` array → `$collect` list-append (`:246`) → `renderGroup` list iteration (`:213`). **The method layer is deterministic**; the documented idempotence gate would not be flaky here.

**Bottom line:** no corruption, no hand-edits, no determinism defect. The real defect is structural — the only gate that can detect a hand-edit to these seven files is not invoked by CI, the test suite, or `composer verify`.
