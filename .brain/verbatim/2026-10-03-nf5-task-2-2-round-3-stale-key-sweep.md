You are an IMPLEMENTER for FIX ROUND 3/5 on Task 2.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is `65825ece`, working tree CLEAN, phpstan level 5 clean, `tests/Console tests/Ingest tests/Schema` = 636 tests / 20295 assertions / 0 errors.

Round 2 closed all five findings. Two Minor residuals remain, and both are the same failure class this session has been eliminating: **prose asserting something the code does not do.** These are small, documentation-only changes — but they are the last places the pattern can hide, so finish them properly.

## Residual 1 — the report cites a function that does not exist

`task-2.2-report.md:460` justifies the `MirrorIngesterSeamTest` assertion inversion with **`peerFlagColumns()` flagging `peer_id`**. `grep -rn peerFlagColumns` across the repo hits ONLY that report line — the symbol exists nowhere in the code.

The described EFFECT is real: `src/Schema/Mirror/MirrorFactDecomposer.php:458-470` does `$type === 0 || $id === 0` and emits a clue, RETURNING WITHOUT WRITING — so the row is not stored at 0/0, which is the loud direction and why the inversion is defensible.

Fix: replace the invented citation with the real mechanism and cite the file:line that actually does it. Verify the line numbers yourself before writing them — a corrected citation with a wrong line number is the same defect.

## Residual 2 — two more stale key shapes, one in the AUTHORITATIVE DDL doc

The real primary key of `tf_message_search` is `(account_id, token, peer_type, peer_id, id)`.

- `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:43` — the **migration header**, which is the authoritative DDL document, still reads "The primary key is (account_id, token, id)". This now **self-contradicts its own line 123**, which declares `$table->primary(['account_id','token','peer_type','peer_id','id'], 'tf_message_search_pk')`. A migration whose header disagrees with its own body is the worst instance of this class in the repo, because it is the file a reader trusts most.
- `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:29` — still says "(account_id, token, id) primary key".

Fix both. While you are in the migration header, check the REST of that header block for any other claim that the widening made false — it describes the table's shape and its `forget()` path, and the `tf_message_search_message_idx` index was itself re-added in round 1, so the header may also misdescribe the indexes.

## While you are there — sweep once, properly

Round 2's sweep found a third copy beyond the two it was given, and this review found two more. Do a **repo-wide** sweep for the stale shape rather than fixing only the named lines: search for `(account_id, token, id)` and for any prose describing `tf_message_search`'s key, and for `token, id` in comments near the message-search surface. Report every hit you find and fix each one. A partial sweep of this class has now failed twice — sweep the class, not the instances.

## Constraints

- These are documentation-only changes. Do NOT alter runtime behaviour — `git diff` should show comment lines only. Verify that before committing: `git diff | grep '^[+-]' | grep -v '^\s*[+-]\s*\*'` should come back empty (or contain only prose inside `*` comment lines).
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` and the migration under `src/Laravel/` are both in the allow-list, but you should not need regex at all here.
- **Comment density with a CORRECT measurement is a REQUIREMENT.**
- Dial ratchet: both pins 34, 34 migration files. You add no migration and change no DDL.
- Never print a session value, `access_hash`, or DB password.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 900 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit as a NEW commit on top of `65825ece` — do not amend.
- Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.

## Tests you must run and report

- `timeout -k 10 300 vendor/bin/phpunit tests/Schema/ShipDialGoldenTest.php tests/Schema/MySqlDialPortabilityTest.php` — the migration's own gate
- `timeout -k 10 300 vendor/bin/phpunit tests/Ingest` — must stay green
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 0 errors
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

APPEND a "Round 3 fix" section to the SAME report: per residual, what changed with file:line, and — importantly — the FULL list of stale-shape occurrences your repo-wide sweep found, with each one's resolution, so a later reader can tell a swept class from a patched instance.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, the count of stale occurrences your sweep found and fixed, and confirmation that the diff is comment-lines-only. Under 12 lines.

I'll start by reading the relevant files to verify the actual code before writing anything.

Confirmed the symbol exists nowhere in code. Now reading the real mechanism and the migration.

Now verifying exact line numbers with grep -n, and reading the rest of the migration header.

Exact lines confirmed: guard at **465**, `return;` at **470** (the prompt's "458" is a blank line). Now the header text with numbers, plus the repo-wide sweep.

Sweep found a **fourth** code occurrence. Checking it plus the wider `token, id` prose surface.

Sweep 5 is dominated by *other* tables (legitimately `(account_id, id)`). Narrowing to the message-search surface to judge which claims are live vs. historical.

Checking whether `model-build-order.md` is a frozen historical artifact or live doc before touching it.

`model-build-order.md` is a dated analysis artifact ("Every claim is cited `file:line`") — I'll report that hit rather than silently rewrite a frozen snapshot. Now reading via Read to edit.

Now making the four edits (report citation + three stale-shape claims).

Now Residual 1 — replacing the invented `peerFlagColumns()` citation with the real mechanism.

Verifying the diff is comment-lines-only before running tests.

Diff is comment-lines-only. The report edit isn't showing in `git diff` — checking whether `.superpowers/` is tracked.

`.superpowers/` is gitignored — my report edit lands on disk but is not committable. Now running the gates.

636 tests / 20295 assertions — exactly the baseline. Now phpstan.

All four gates green. Checking for a repo comment-density gate and measuring it correctly.

No dedicated tool, so measuring with PHP's tokenizer (accurate; a grep for `*` would miscount strings/URLs).

Flag-order slip on my part — `-k` took the seconds, leaving no duration. Rerunning correctly.

Density recorded. Now appending the Round 3 section to the report.

Now committing — explicit paths only, new commit on top of `65825ece`.

**Status: complete.**

- **Commit:** `00a89934` (parent `65825ece` — new commit, not an amend); tree clean.
- **Tests:** golden+portability 12/55 OK · `tests/Ingest` 275/1105 OK · `tests/Console tests/Ingest tests/Schema` **636 tests / 20295 assertions / 0 errors** (baseline-identical) · phpstan level 5 `[OK] No errors`.
- **Stale occurrences found & fixed: 4 live claims** — migration `:43` (PK shape), migration `:54-56` (a *second* false claim in the same header block: index is `tf_message_search_message_idx` on `(account_id, peer_type, peer_id, id)`, addressed by both `index()` and `forget()`), `MessageSearchQuery.php:29`, report `:460`.
- **5 more hits inspected and correctly left alone** (genuinely correct prose — incl. `TfMessageSearch.php:70`, which must keep naming the wrong shape as history). 1 found and **not** fixed, flagged in the report: `docs/schema/model-build-order.md:208`/`:537-541` claims `tf_message_search` has "no PK declared" — stale, but a different sub-class (never names the widened key) in a self-described dated analysis artifact.
- **Citation corrected, not just relocated:** the brief's "458-470" was wrong; measured, the guard is `MirrorFactDecomposer.php:465` and the `return;` is `:470` (`:458` is blank). `grep -rn peerFlagColumns` now hits no code.
- **Diff is comment-lines-only — confirmed** (`git diff 65825ece HEAD` non-comment lines empty). Density via `token_get_all`: 32.7% migration, 10.5% query. Ratchet 34/34 unchanged; no migration added, no DDL touched.
- **One caveat:** the report's Round 3 section was appended on disk but **is not in the commit** — `.superpowers/` is gitignored, so the two tracked `src/` files are all the commit contains.
