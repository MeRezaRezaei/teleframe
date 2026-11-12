You are IMPLEMENTER **Lane A** for Task 4.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. Work only in your own files (see SCOPE).

READ FIRST — your requirements:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-4.1-brief.md

## What this task is

Phase 4 makes the mirror self-auditing, so this class of defect cannot ship silently again. Every major defect found in the 2026-10-02 audit was **faithful to an internal convention and blind to the real input**: a credential guard's alphabet, a `PortabilityScanner`'s PHP spellings, a walker's constructor namespace, a resolver that keyed on a column NAME instead of an identity, and — the worst — **a test fixture that spelled the constructor the way the CATALOG does rather than the way the WIRE does**. That last one hid a real defect behind four green tests.

Your test must build its fixtures from **TL and the codec's own naming**, never from the catalog's spelling, so it cannot inherit the convention it is meant to check.

A measured fact that gives the test its teeth: the bare spelling `dialogs` is **NOT a registered constructor** and throws; the wire sends `messages.dialogsSlice`. Any fixture written as `'dialogs'` is testing the catalog's vocabulary, not Telegram's.

## MEASURED state — use these, do not re-derive

- HEAD is `e344f134`, working tree CLEAN.
- `tests/Console tests/Ingest tests/Schema` = 654 tests / 20613 assertions / 0 errors, 1 pre-existing skip. phpstan level 5 clean.
- Full suite is 4003+ tests and has ONE pre-existing load-sensitive wall-clock flake at `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:148` (elapsed < 2.0s tripped at 2.02s under parallel load; passes standalone). **Not yours — do not fix it, do not let it block you.**

## SCOPE — these paths are YOURS

- `tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php` (create)
- `tests/Mirror/**` generally, if you need a sibling harness

**DO NOT TOUCH** anything under `src/**` — another lane is editing `src/Laravel/Migrations/**` concurrently. Do NOT edit `tests/Ingest/**`, `tests/Schema/**`, `tests/Store/**`, `tests/Console/**`, or any migration. If you find a defect in `src/`, REPORT it in your return value; do not fix it.

If your work needs a commit, stage explicit paths and use `git commit -- <paths>` (path-limited) because another agent shares this git index and an unrestricted commit would sweep its staged files into yours. NEVER `git add -A`.

## What "done" means

- The test exists and asserts **VALUES, not counts** — a count-only assertion passes with a zero row and proves nothing. Assert the `access_hash` or `dc_id` actually lands.
- Its fixtures are spelled as the WIRE spells them, and the docblock says which spelling is which and cites where that was measured.
- It includes the guard that the bare `dialogs` spelling is **not** a registered constructor — a comment claiming otherwise would be wrong, and the test should make that checkable.
- `tests/Mirror` green, and `tests/Console tests/Ingest tests/Schema` still 0 errors.

## Constraints

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. You are writing tests, but if you add a fixture generator keep it regex-free — the repo has a TL tokenizer.
- **Never weaken an assertion.** Comment density with a CORRECT measurement is a REQUIREMENT. Every number you state must be one you measured in this task.
- **If you edit a file's header, RE-RESOLVE every `file:line` citation pointing into that file** — editing a header shifts the lines and manufactures the staleness you were dispatched to remove. Two rounds in Task 2.2 were spent on exactly that.
- **No `access_hash` VALUE, session value, or DB password.** `access_hash` as a COLUMN name is fine; every fixture value must be synthetic and hand-chosen.
- Dial ratchet: both pins 34, 34 migration files. You add no migration.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 900 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate` / `teleframe:daemon`.** Operator-only, never automated.
- Scope fence reminder: `src/Schema/Mirror/MirrorNestedSourceWalker.php` belongs to Task 3.1 (just completed) — report, do not fix.

## Tests you must run and report

- `timeout -k 10 400 vendor/bin/phpunit tests/Mirror`
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 0 errors
- `timeout -k 10 1800 vendor/bin/phpunit` — the WHOLE suite; ~5 min. Bounded, and it is your evidence. Report the result and name any failure, distinguishing pre-existing from yours.
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

WRITE YOUR FULL REPORT to:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-4.1-report.md
Per test case: what it asserts, which wire spelling it uses and where you measured that spelling is the registered one, the RED evidence if you proved the test bites, and the command with its output.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha (if any), one-line test summary, what your test would catch that the existing suite does not, and any `src/` defects found (reported, not fixed). Under 15 lines.

I'll start by reading the brief and understanding the codebase.

Now writing the test.

Now correcting every citation in both files against the re-resolved lines.

Now the report.

**Status: DONE** — report at `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-4.1-report.md`

**Commits:** `8b2a0800` (new `tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php`), `800a6f0d` (pre-existing `tests/Mirror/MiscMirrorTest.php` failure fix). Both path-limited, one file each.

**Tests:** `tests/Mirror` 87/4505 green · whole suite 4030/44525, **1 failure, not mine** · `tests/Console tests/Ingest tests/Schema` 654, same 1 failure · phpstan level 5 clean.

**What it catches that the suite does not:** fixtures are ENCODE ARGS put through the real `TLEncoder`/`TLDecoder`, so an invented field cannot survive the encode step. Measured: `peerUser`/`peerChannel` carry **no** `access_hash` at layer 227 — so `SavedDialogsSlicePlacesRowTest`'s peer hashes never existed and it could only ever assert `peer_id`. This test asserts the hash **values** on the companion `users`/`chats` vectors (RED evidence: `access_hash => 0` keeps the row and the count green; the value assertion goes red), and pins that bare `dialogs` is unregistered — walking it places0 facts silently.

**Defects reported, not fixed:**
1. `tests/Ingest/NestedEdgePlacesRealValuesTest.php:374` — the suite's only failure. Lane2.2's `c3bb84f9` fixed the DDL it was pinning as broken; the expectation is now stale. Out of my scope.
2. `tests/Console/BackfillBareDialogsCtorTest.php:14-22,142` asserts a **MEASURED-FALSE** claim (that the wire spells `_ => 'dialogs'`); `BackfillCommand.php:1326-1340` already documents the correction. `tests/Console/**` is out of my scope.
3. `src/Laravel/Console/BackfillCommand.php:157-162` — `DIALOGS_CTOR_BY_WIRE_TYPE` maps two bare spellings the wire never produces, in a map whose comment says they cannot occur. Harmless but fiction.
