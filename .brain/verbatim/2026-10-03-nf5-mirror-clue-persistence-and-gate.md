You are an IMPLEMENTER for Task 1.2 of the NF5 mirror-correctness plan, in the repo /home/me/Documents/projects/teleframe (PHP 8.3 / Laravel 11 / PHPUnit 12).

READ FIRST — this is your requirements, with the exact values to use verbatim:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-brief.md

WHERE THIS FITS: the mirror already computes four clue buckets (fkClues, unmappedClues, valueClues, and the decomposer's own `clues`), and four layers on the way to the console DISCARD them. Nothing persists them anywhere, and the integrity gate prints "Integrity OK" while failing only on fkClues. Your task makes the mirror's coverage accounting real: persist the clues, gate on all four buckets, and stop a failing chunk from advancing the watermark.

MEASURED FACTS that supersede the brief where they differ — I checked the tree myself:
- src/Laravel/MirrorIngesterFactory.php:112 calls `$ingester->ingest(...)` and does NOT assign the return. The ingester class there is `MeRezaRezaei\Teleframe\Ingest\MirrorUpdateIngester`, and its signature is `ingest($db, $accountId, $payload, $tfName, Closure)` — READ the real return shape, do not assume.
- `ingestNestedSources()` is declared `: void` at MirrorIngesterFactory.php:347 and its body calls `$writer->write($db, $fact_rows['rows'])` discarding the return. Give it a real return type.
- src/Laravel/Console/IngestGateCommand.php: the watermark is persisted at ~line 94 (`$watermark->put($accountId, $report['state'])`) and the FK-failure exit is at ~line 141 (`if ($report['fkClues'] !== [])`). The four buckets are already printed/iterated at lines 103-137 — you are changing the EXIT CONDITION and the ORDER, not inventing new output.
- THE DIAL PIN IS CURRENTLY 33, NOT 32. `MySqlDialPortabilityTest.php:116` has `CURATED_DIAL_COUNT = 33`; `ShipDialGoldenTest.php:101` has `assertLessThanOrEqual(33, $files, ...)`; and there are exactly 33 migration files in src/Laravel/Migrations/. Your new migration makes it 34, so raise **33 -> 34 in BOTH places** and put the ratchet comment in BOTH. The brief's literal "32 -> 33" is stale by one generation. Read both files before editing; do not assume their shape.
- `tests/Console/BackfillDiscoveryPersistTest.php` is the harness to copy for a real in-memory schema + a gate invocation, per the brief.
- `ShippedStoreSchema::capsuleFor(string ...$migrations)` exists in tests/Store/ShippedStoreSchema.php and executes shipped migrations against in-memory sqlite WITHOUT enabling `PRAGMA foreign_keys`. Your clue test does not depend on FK enforcement, but the global constraint says any test depending on FK enforcement MUST assert the pragma is on.

REQUIRED DISCIPLINE (from the plan's Global Constraints):
- TDD, RED step mandatory: write the test, run it, confirm it FAILS for the RIGHT reason (no tf_ingest_clues table + gate returns success), then implement.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` — seconds go IMMEDIATELY after `-k 5`, e.g. `timeout -k 10 600 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. You are editing src/Laravel/ so preg_* is permitted there, but prefer `str_contains`.
- Never fix a test by weakening its assertion. Keep `valueClues` distinct from `fkClues` — a binary-encoding fault reported as an FK failure sends the next reader to the wrong place.
- NEVER run `git add -A`. Another agent works concurrently in this same tree on a different set of files. Stage ONLY your own paths, explicitly listed.
- Commit with the message the brief gives.
- Never print a session string, access_hash, or DB password anywhere.
- Do NOT touch Telegram, read .env, or run `artisan teleframe:backfill` — operator-only, never automated.

YOU MUST NOT DISPATCH ANY SUBAGENT. Not a helper, not a reviewer. Review arrives from the controller after your report.

WRITE YOUR FULL REPORT to:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md
It must contain: the four test assertions and their RED output, the exact return shapes you found, the pin values before/after in both files, the commands run and their output, and any deviation from the brief with its reason.

RETURN ONLY: status (DONE / DONE_WITH_CONCERNS / NEEDS_CONTEXT / BLOCKED), the commit sha, a one-line test summary, and any concerns. Keep the return under 15 lines.

I'll start by reading the brief and the key source files.

Now writing the failing test (RED step).

Now the RED run:

RED confirmed for the right reasons. Now the migration:

Now the gate command:

Now the output labelling, exit condition, and watermark ordering:

Also update the class docblock which describes the old gate semantics:

Now the `MirrorIngesterFactory` layers that discard the returns:

Now the dial pins (33 → 34 in both files):

Pre-existing (line 457 in untouched code; phpstan analyzes `src` only). Now the golden test pin:

Now the full relevant suites:

Green. Now phpstan and the credential guard:

Now the credential guard + standalone smoke (the two bounded local gates):

One stale comment to fix (the "not a gate failure" line is now wrong):

Now write the report and commit.

Exactly my seven paths staged, nothing else. Committing:

**Status: DONE**

**Commit:** `714bfff1a2243fd14a5513b7cf27ba75e0339032`

**Tests:** new `IngestGateCommandClueAccountingTest` 2/2 green (13 assertions); `tests/Console tests/Ingest tests/Schema` 588 pass / 1 pre-existing skip; `tests/Bus tests/Teleframe` + `HotReloadLiveTest` 172 pass; phpstan `[OK] No errors`; credential guard + standalone smoke exit 0. RED confirmed first: "no such table: tf_ingest_clues" + "Expected status code 1 but received 0".

**Concerns (full detail in `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md`):**

1. **Review this hardest call:** per the brief ("any bucket non-empty"), `unmappedClues` now fails the gate — two shipped comments said it is "reported, never a failure". I followed the brief and rewrote the stale comments. An operator whose mirror schema is incomplete will now see the gate fail. That is the intent, but it is a behaviour change.
2. **Brief was wrong about the layer count:** measured 2 droppers, not 4 (`MirrorIngesterFactory:112` and `ingestNestedSources()`). `MirrorChunkSync`/`MirrorUpdateIngester` already forwarded all four. Same two files the brief names, so the file set is unchanged.
3. **Pin move was 33 → 34**, not the brief's stale 32 → 33 — raised in both files, with the anti-pattern walk-through in `MySqlDialPortabilityTest` (no `->foreign()`, no TEXT in any index, no TEXT default).
4. **Harness deviation:** used `IngestGateCommandTest`'s Testbench + `migrationPaths()` shape instead of `BackfillDiscoveryPersistTest`; the gate needs a real app container that `ShippedStoreSchema::capsuleFor()`'s bare Capsule cannot provide. Same guarantee (shipped DDL executed, nothing transcribed).
5. **Unreconciled:** a bus-path clue is lost if its write rolls back (ledger shares the transaction, deliberately); the gate's survives. Flagged, not silently chosen.
6. Not run in the terminal: `composer verify` full suite and `TELEFRAME_PG=1 tests/Pg` — CI-lane per this repo's AGENTS.md conflict note.
