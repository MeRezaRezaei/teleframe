You are an IMPLEMENTER for a NARROW residual fix on the NF5 mirror-correctness branch, repo /home/me/Documents/projects/teleframe. HEAD is `b610ddf9`, working tree CLEAN. `tests/Console tests/Ingest tests/Schema` = 661 tests / 20636 assertions / 0 errors; phpstan level 5 clean; 34 migrations, both pins 34.

The final review returned MERGE-READY YES. I am fixing ONE residual before shipping because it misdirects the operator's diagnosis. Three small items — all prose, no behaviour.

## Residual 1 (Important) — the note describes the WRONG failure mode

The sentence **"the measured 80.98% silent-overwrite rate continues, unchanged, until the table is rebuilt"** appears in FOUR places and is **false**. It appears at:
- `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:103-105`
- `docs/schema/mirror-relation-graph.md` (honest-limits section — note this file is GENERATED, so fix it in `bin/generate-relation-graph.php:555-576`, not in the doc)
- `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md` §7a point 1
- `src/Laravel/Console/BackfillCommand.php:46-48` ("the defect is deferred there and not fixed")

**Why it is false.** A database the dial was applied to BEFORE the widening has **no `peer_type`/`peer_id` columns at all** — no ALTER adds them. So `UpdateIngestor.php:409`'s `updateOrInsert(['account_id','peer_type','peer_id','id'], …)` raises `no such column`. The mirror **stops writing loudly**. It does NOT keep overwriting silently. The same applies to `SafeDelete` and the search index.

The operational instruction is right — a rebuild IS required, and the already-collided rows ARE unrecoverable. **The failure mode described is what is wrong**, and wrong in the direction that would send an operator hunting silent corruption instead of diagnosing a broken mirror.

Fix all four to say what actually happens: the pre-widening database lacks the peer columns, so writes now fail LOUDLY with a missing-column error rather than silently overwriting; the rebuild is still required; the rows already collided under `(account_id, id)` remain unrecoverable.

**Verify the mechanism yourself before writing it** — confirm the columns really are absent on an old schema and that the failure is a missing-column error, rather than taking this from me. If you find it fails some OTHER way, say so and describe what you measured.

## Residual 2 (Minor) — "no ALTER" is false for the dial at large, and the report's basis for it was wrong

The notes say no ALTER exists. True only of `Schema::table('tf_messages', …)`. The dial at large has ~19 `Schema::table(...)` sites (`2026_09_14_299999:84-136`, `add_peer_type_to_tf_store_buckets`, `telegram_accounts`, `tl_user_bindings`). A stated measurement of "`grep -rn "Schema::table" src/Laravel/Migrations/` → 0 matches" is factually wrong.

Fix the wording to be precise: no ALTER adds the peer columns to `tf_messages`. Do not repeat a grep-derived number you have not run.

## Residual 3 (Minor) — a newly-written wrong pointer

`src/Teleframe/Mirror/Models/TfMessageServiceSavedPeerId.php:14` says "(`2026_09_14_200010:755, PK at :752`)". `:752` is `tf_messages_service_from_id`'s `primary([...])`; `tf_messages_service_saved_peer_id`'s PK is at **`:766`**. This is a newly-written wrong pointer, in the exact class of defect this branch exists to remove. Fix both numbers — and re-resolve every citation in that same docblock while you are there.

## Constraints

- **PROSE AND COMMENTS ONLY.** No behaviour may change. Nothing under `src/` except `bin/generate-relation-graph.php`'s emitted text and the one model's docblock.
- `bin/generate-relation-graph.php` is the source of the generated doc — edit the GENERATOR, then re-run it. Verify `php bin/generate-relation-graph.php --check` is byte-identical afterwards.
- **Every line number you state must be one you measured.** Three of the four residuals are a wrong number or a wrong pointer.
- **If you edit a file's header or body, re-resolve every `file:line` citation pointing into that file** and report which you checked. The migration `200010` alone has ~35 line-numbered citations across `model-relation-gap.md` and `model-build-order.md`; many are already stale from Task 2.2 — leave dated archives alone, but do not leave anything you newly broke.
- **Never weaken an assertion.** Nothing here should touch one.
- Zero regex in `src/` outside the allow-list; you add none.
- No `access_hash` VALUE, session value, or DB password.
- Dial ratchet: no migration added, both pins stay 34 with 34 files.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags.
- Stage explicit paths; NEVER `git add -A`. Commit on top of `b610ddf9` — do not amend.
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.** Operator-only, never automated.

## Tests you must run and report

- `timeout -k 5 120 php bin/generate-relation-graph.php --check` — byte-identical
- `timeout -k 10 400 vendor/bin/phpunit tests/Schema` — the graph gate must stay green
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 0 errors
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`
- `timeout -k 5 120 php bin/scan-credentials.php`

APPEND a "Residual fix" section to `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/final-fix-wave-report.md`: per residual, what you changed with file:line, and the measurement that establishes the corrected claim.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-residual addressed, and what you measured about the missing-column failure. Under 12 lines.

I'll start by measuring the actual mechanism before writing anything.

Now verifying the missing-column mechanism myself.

Now let me actually measure the failure, not assume it.

Measured on SQLite. Now on the production database — Postgres.

Confirmed on Postgres: SQLSTATE 42703, and the row is untouched. Let me verify the other two paths (SafeDelete, search index) rather than assume.

Mechanism confirmed on all three paths. Now the pointer residual — reading both files.

Now re-resolving every citation in that docblock.

All four citations resolved. Now the four Residual-1 sites.

All four sites located and both measurements confirmed. Let me capture the citation inventory before editing 200010.

The note must stay line-count neutral so the ~35 citations below it don't shift. Let me compose and verify that.

Need exactly 25 lines to stay neutral. Composing to fit.

Exactly 25 lines — neutral. Applying to the migration.

Note edit is line-neutral (819 unchanged) and all code anchors below it are unshifted. Now Residual 3.

Residual 3 done, all four citations in that docblock verified. Now the generator (source of the generated doc).

Verifying the `SafeDelete` `:194-220` citation I just wrote.

`:194-220` verified. Now the spec §7a and BackfillCommand.

Now the fourth site — BackfillCommand.

`BackfillCommand.php:499` is cited in a live spec, so I'll re-resolve it after the edit rather than guess.

My edit shifted this file by +7. Re-resolving the one live citation into it (it was already stale at HEAD).

My edit shifted 8 live citations in `src/` and `tests/`. Reverting to a line-neutral edit instead.

Line count restored to 1524 — no citation shifts. Verifying every live citation into that file resolves.

All resolve identically to HEAD by construction. Now reviewing the full diff.

One defect in my edit — the note heading lost its leading ` *`. Fixing.

Now the full test battery.

661 tests / 20636 assertions, 0 errors — matches the baseline. Now phpstan and the credential scan.

All gates green. Verifying the dial ratchet held.

Both pins found and green (34/34, 273 Schema tests). Committing with explicit paths.

Committed on top of `b610ddf9`. Now the report appendix.

Verifying the line numbers I just wrote into the report.

One off-by-one to correct in my own report.

**Status: COMPLETE.** Commit `1a282c28` on top of `b610ddf9`; tree clean (`.superpowers` is gitignored — report written to disk, untracked per repo convention).

**Tests:** graph `--check` byte-identical (`fresh`, exit 0) · Schema 273/18716 · Console+Ingest+Schema 661 tests/20636 assertions, **0 errors** · phpstan level 5 `[OK] No errors` · credential guard `PASS` · dial 34 files, both pins green.

**Measured missing-column failure** — your claim is CORRECT, confirmed against Postgres 17 over the unix socket on a scratch table shaped as `200010` leaves an already-migrated DB (`primary (account_id, id)`, no peer columns): `UpdateIngestor.php:409`'s `updateOrInsert(['account_id','peer_type','peer_id','id'],…)` raises `QueryException` **SQLSTATE 42703 `column "peer_type" does not exist`** — on the *existence probe*, so before any write; the pre-existing row read back byte-identical. `SafeDelete:194-220` and the search-index scope fail identically. Cross-checked on SQLite (`no column named peer_type`, also loud). Fails loudly; overwrites nothing.

**Residual 1** — corrected in all four: `200010:97-121`, the **generator** `bin/generate-relation-graph.php:565-589` (doc re-emitted, `776-801`), spec §7a `:1145-1168` (new point 2, list 4→5, `:1168` "four facts"→five; no inbound "§7a point N" refs), `BackfillCommand.php:41-49`.

**Residual 2** — your grep was wrong: **19** real `Schema::table(...)` sites across 8 files (8 in `299999`, 2×4, 1×3), **zero** on `tf_messages`. All four sites now say "NO ALTER adds the peer columns to `tf_messages`" and name the other sites instead of a grep number.

**Residual 3** — `:752`→**`:766`**; re-resolved and confirmed correct: `:755` create, `:268` `tf_messages_saved_peer_id`, `TfMessageService::savedPeer() :72-75`. Also verified the two citations I newly wrote (`SafeDelete :194-220`, `UpdateIngestor:409`).

**Two things I deliberately did NOT touch, recorded in the report:** `200010` and `BackfillCommand` were edited **line-count neutral** (819 and 1524 unchanged) precisely so the ~35 and 8 live citations below them don't shift — a longer draft of the latter shifted it +7 and would have newly broken eight, which I caught and reverted. Pre-existing (already wrong at HEAD, not mine): `dead-config-audit.md:47` cites `BackfillCommand.php:499` for `configInt()` (actually `:1525`), and the task-2.2 `200010:NNN` staleness in `model-relation-gap.md`/`model-build-order.md`.
