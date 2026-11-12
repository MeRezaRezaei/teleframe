You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: the mirror writer bare-`insert`s with no transaction, so a redelivered bus entry raises an uncaught UNIQUE violation and leaves a half-written fact committed. **DO NOT SPAWN ANY SUBAGENTS** — a sibling goal failed silently once because its child never returned. Do the work yourself.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. **KEEP EVERY COMMAND UNDER 100 SECONDS.** The shell tool has a hard 120s ceiling; when it fires it kills the shell but leaves the phpunit child alive forever as an orphan (two were found deadlocked 6h48m later). If a run aborts, re-run it NARROWER, never raise the limit. `php bin/reap-orphan-tests.php` checks for leaks.

THE DEFECT — two parts, and the second is the worse one.
- `src/Schema/Mirror/MirrorFactWriter.php:163` is `$db->table($table)->insert($row)`. The catch at `:166-178` has FOREIGN KEY, NOT NULL and unknown-column arms, and **deliberately rethrows UNIQUE** (docblock `:36-45`).
- **No transaction on the mirror path at all**: `grep -rn "transaction" src/Schema/Mirror/ src/Teleframe/Ingest/Mirror*.php src/Laravel/MirrorIngesterFactory.php` returns 0 hits, versus `src/Teleframe/Ingest/UpdateIngestor.php:189` which wraps itself in `DB::transaction`. The live path is already atomic; the mirror path is not.
- Measured: a second identical write raises `UniqueConstraintViolationException` SQLSTATE 23000, and the partial-write probe left the PARENT row committed while the child kept its old value and the new one never landed. So a redelivery is not a duplicate row — it is a half-written fact plus a dead-letter.
- **Redelivery is ordinary here, not exotic.** Three producers, all documented features: a crash mid-batch (`IngestConsumer.php:64`), `XAUTOCLAIM` after 60s on a slow worker (`:316-353`, whose docblock at `:116-121` says "the work is done twice"), and `replayDeadLetter()` (`:375`, `IngestCommand.php:47`) whose own docblock at `:367-368` justifies double-publishing with the sentence **"ingestion is idempotent by message id"** — which this finding falsifies.
- Test gap: `tests/Ingest/MirrorUpdateIngesterTest.php:159,182,203` use ids 1/2/3 on fresh in-memory DBs, and `grep -rn "UNIQUE\|duplicate" tests/Schema/Mirror/ tests/Ingest/Mirror*` returns 0 hits. Nothing tests re-delivery at all.
- Contrast for the intended behaviour: `UpdateIngestor.php:295` uses `updateOrInsert`, and `tests/Ingest/IngestResponseTest.php:126` names that property.

WHAT TO DELIVER — decide, justify, implement:
1. **Converge on re-delivery.** Choose between (a) upsert/`updateOrInsert` semantics — the row ends up reflecting the newest fact, matching what the live path already does — and (b) insert-or-ignore — the FIRST fact wins and a redelivery is a no-op. These are different products, and the choice depends on what a mirror means here. Read the operator's own framing in `docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md` ("whatever comes as telegram update ... is now a fact that telegram has this data and gave it to us as update so this update absolutely should be added to our database") and in the Cycle 37 section at the END of `docs/verbatim-goals.md`, then choose from that and say which sentence in the verbatim decided it. Note the tension: a redelivered IDENTICAL fact is fine either way, but an EDITED message re-delivered is not — a mirror that ignores re-delivery keeps the stale text forever. Address that case explicitly.
2. **Make the write atomic.** A parent that commits while its child does not is worse than a raise, because nothing reports it. Wrap the write at the right boundary and justify where that boundary is — entry level, per-fact, or per-batch. `UpdateIngestor.php:189` is the precedent to match. Be careful: a nested transaction inside an already-open one must not silently degrade.
3. **Fix the false sentence.** `IngestConsumer.php:367-368` claims "ingestion is idempotent by message id". After your change that may be true — in which case the comment becomes correct and should be re-pointed at the mechanism that now guarantees it. If it is still not true in some case, correct the claim rather than leaving a lie in a docblock that justifies double-publishing.
4. **The test is the deliverable.** Run the REAL shipped migrations via `tests/Store/ShippedStoreSchema.php::capsuleFor()` (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today). Deliver: (a) the SAME fact delivered twice does not raise and does not duplicate; (b) an EDITED fact delivered second updates the row (if you chose upsert) or is deliberately ignored (if you chose insert-or-ignore) — assert whichever you chose, explicitly; (c) a failure part-way through a multi-table fact leaves NOTHING committed, which is the assertion that proves atomicity. Prove each bites: paste the before (UNIQUE raises / half-written) and after.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at the top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- Core classes must not call the Laravel container. Log via PSR-3 and RE-THROW — logging never swallows.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**` (the `regen-idempotence` CI job enforces this), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. `docs/verbatim-goals.md` is append-only and main-agent-owned — you may READ the Cycle 37 section, but do not append to it.
- Do NOT edit any migration's DDL and do NOT add a migration.
- FROZEN WIRE KEYS — never rename: `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, dead-letter stream, reload channel. FROZEN PUBLIC BIND KEYS — never rename: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backfill.vault-factory`.
- ALREADY KNOWN, do not re-report: the catalog has 52 `FK\u2192` declarations (an ASCII grep for `FK->` misses them); the live TL parse input is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT; `MirrorFactWriter` drops row keys the DDL lacks into `unmappedClues` and treats an EMPTY column listing as "table missing" so `no such table` still raises; the curated dial is hand-authored (`bin/regenerate` prints `0 tables`); the delete path is wired and the 38 message children are purged; the decomposer's peer columns are fixed (11 tables). `src/Teleframe/Bus/UpdateDedup.php` exists with zero `src/` callers — the bus relies on writer idempotence instead, which is what you are fixing; report whether it should now be wired or deleted, but do not wire it.
- SHARED WORKTREE: `AGENTS.md` is the operator's, not yours — leave it. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert anything you did not create.

VERIFICATION — narrow only, each under 100s:
  timeout -k 5 90 vendor/bin/phpunit tests/Ingest 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpunit tests/Schema tests/Bus 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -10
Do NOT run the full suite, `composer verify`, or `TELEFRAME_PG=1` — those belong to GitLab CI and are far too slow for this shell.

REPORT BACK (tight, this exact structure):
1. Upsert vs insert-or-ignore: which you chose, the verbatim sentence that decided it, and how you handled a redelivered EDITED fact.
2. Where you put the transaction boundary, why there, and what happens if it nests inside an already-open transaction.
3. What you did with the "idempotent by message id" claim at `IngestConsumer.php:367-368` — and whether it is now true.
4. The test name, and all three proofs (no-raise, edited-fact, all-or-nothing) pasted verbatim with their before states.
5. Your report (not fix) on `UpdateDedup.php`: should it be wired or deleted, with evidence.
6. Every file changed, one line each.
7. Both narrow phpunit runs + phpstan, pasted.
8. Anything that contradicts this brief — say so plainly with evidence.
9. Confirmation you edited no migration, nothing under `src/Schema/Generated/**`, no `docs/**`, renamed no frozen key, and staged/committed/pushed nothing.

I'll start by reading the actual code before deciding anything.

Confirmed: zero transaction in the mirror path. Now the mirror ingest call chain and the operator's framing.

Three callers, not one. Let me read the operator's framing and the live-path precedent together.

The Cycle 37 extraction is thorough and hands me the decision. Now the actual code seams.

Now the entry-level seams — `build()` and the two result routes.

Design is now determined. Let me verify the technical building blocks before writing code.

Laravel 13. Let me confirm the key-discovery API exists and returns primary keys on sqlite.

`getIndexes()` exists. Let me find the message migrations and prove key discovery works on sqlite.

Now let me prove primary-key discovery works on sqlite before I build on it.

`__DIR__` resolved to `/tmp` — my probe's bug, not the helper's. Fixing.

`getIndexes()` returned empty on sqlite — I need to understand why before relying on it.

Key discovery works (the earlier miss was an `array_filter` key-preservation artifact in Laravel's own sqlite processor, not a real gap). Now the ingester seams.

Everything I need is confirmed. Let me verify the transaction API is on the interface, then write.

All verified. Now the implementation — first the writer's convergence.

Now the two new private methods, placed next to the existing schema-introspection sibling.

Now the class docblock — its UNIQUE reasoning is precisely the thing that was wrong.

Now the transaction boundary at the entry seams.

Now the RPC-result route — the second entry seam.

One more mirror entry remains non-atomic — the session-register chunk gate. Leaving it would repeat the same defect.

Now the false sentence in the docblock that justifies double-publishing.

Now let me verify syntax, then measure the before/after on identical schema.

Now the before/after measurement on identical shipped schema.

(a) and (b) are fixed. (c) is not — because I called the writer directly, bypassing the entry. That's correct by design, so the proof must go through the real entry. Let me look at the existing test harness.

Let me confirm the real entry (`build()`) can be driven under `capsuleFor()`, and find the routing table migration.

Now let me validate the whole approach end-to-end in a probe before writing the test file.

The real entry converges. Now the atomicity probe through the same entry.

Now the same fault through the *old* (no-transaction) shape, to prove the probe bites.

Both directions proven. Now the real test file — let me check the restore helper `capsuleFor` expects.

Now I'll write the test using that established idiom.

All 3 pass. Now I must prove they **bite** — they have to fail against the old code. Let me temporarily revert the two fixes (backed up first) and confirm.

All three bite. Let me capture the exact failure text for the report, then restore.

Restored and green. Now the required narrow verification runs.

PHPStan found one real nit — the `??` is redundant given the known shape. Fixing.

Let me re-run the second suite after the last edit, and gather the UpdateDedup evidence.

Let me confirm exactly what I changed and that nothing protected was touched.

One honesty fix: `inserted` now means "rows placed", not strictly inserted. Let me document that.

Done. Report follows.

## 1. Upsert vs insert-or-ignore

**Chose upsert** (`updateOrInsert` on the table's real primary key).

The deciding sentence, verbatim `2026-09-14` (`docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md`):

> "what ever comes as telgram update has been procced in telgram and its now a fact that tegram has this data and gave it to us as update so this update absolutely should be added to our database"

Read literally: **an edit is an update**, and "absolutely should be added" is not satisfiable by a no-op. The structural proof: `updateEditMessage` and `updateEditChannelMessage` are both in `MirrorIngesterFactory::UPDATE_FACT_FIELD`, so an edit arrives as a *second* `message` fact for an id the mirror already holds. Under insert-or-ignore the mirror keeps pre-edit text and pre-edit `edit_date` forever with nothing to correct them.

**Redelivered EDITED fact:** now converges to the newest value. Measured, entry-level, real shipped schema:
```
BEFORE: UNIQUE constraint failed: tf_messages.account_id, tf_messages.id
        | STALE message=v1 edit_date=99
AFTER : message=v2-EDITED edit_date=100
```

## 2. Transaction boundary

**At the entry**, in all three mirror entries: `MirrorIngesterFactory::build()` (the bus route), `buildResultRoute()` (the RPC-result route), and `MirrorChunkSync::sync()` (session-register gate).

Not at `write()` and not per-fact, because one bus entry makes *several* `write()` calls — `ingestNestedSources()` runs one per nested fact **before** the top-level `ingest()` runs another — so a per-fact boundary leaves a nested fact committed when the top-level write then throws. Matches the live precedent at `UpdateIngestor.php:189`.

**Nesting:** the transaction is opened on the *same connection instance* the writes use (`$db` resolved once and passed to both), so it can never wrap nothing. Laravel nested `transaction()` without savepoints increments a level and takes no inner commit point, so a nested call inherits the outer commit — that is *not* a silent degradation, it is the safe direction: nothing partially commits. See §8 for the one real consequence.

## 3. The "idempotent by message id" claim

Re-pointed at the mechanism that now guarantees it (`IngestConsumer.php:367-372`): writer convergence on the real primary key + one transaction per entry. It is now true **with a scope I stated explicitly** — idempotent is not "inert": a re-delivered edited fact re-applies and *corrects* the row, which is the point. A genuinely wrong value still raises.

## 4. Test — `tests/Ingest/MirrorRedeliveryTest.php`

All three drive the **real entry** (`MirrorIngesterFactory::build()`) over the **real shipped migrations** via `ShippedStoreSchema::capsuleFor()`.

Before/after, by temporarily reverting both fixes and re-running:

| test | before | after |
|---|---|---|
| same fact twice | `UniqueConstraintViolationException: SQLSTATE[23000] UNIQUE constraint failed: tf_messages.account_id, tf_messages.id` | `OK`, 1 row |
| edited fact second | same UNIQUE raise | `OK`, `message=after the edit`, `edit_date=1726000999`, 1 row |
| all-or-nothing | `Failed asserting that 1 is identical to 0` — **parent committed** | `OK`, parent count `0` |

Reverted run: `Tests: 3, Assertions: 3, Errors: 2, Failures: 1`. Restored run: `OK (3 tests, 9 assertions)`.

Atomicity is proven through the entry **because the writer alone is not atomic** — asserting it on the writer would assert something untrue. Fault injection is a sqlite trigger on the child table in the test's own in-memory DB; no migration touched.

## 5. `UpdateDedup.php` — report only

**Delete it.** Evidence: `grep -rn "UpdateDedup" src/ bin/` returns only its own class declaration — zero production callers; the only other reference is `tests/Bus/UpdateDedupTest.php`. Its `tg:dedup:{accountId}` key appears nowhere else in `src/` or `tests/`.

Wiring it would be actively wrong, not merely redundant: it keys on an *update hash* with a 1-hour TTL, so an edit (a different update, same `message` id) would never collide and would still need writer convergence; while a redelivery landing inside the same hour would be *dropped* before reaching the writer, suppressing the legitimate correction. It is a transport-level dedup solving a problem the storage layer now solves correctly and more precisely (by primary key, not by hash, and with no TTL blind spot). It also duplicates `RouteIdempotency`, which is live. I did not wire it and did not delete it.

## 6. Files changed

- `src/Schema/Mirror/MirrorFactWriter.php` — added `placeRow()` (upsert on the real PK, read from `getIndexes()`) + `primaryKeyColumns()`; rewrote the UNIQUE docblock rationale; documented `inserted` as "placed".
- `src/Laravel/MirrorIngesterFactory.php` — entry transaction + single resolved connection in `build()`; same in `buildResultRoute()`.
- `src/Teleframe/Ingest/MirrorChunkSync.php` — chunk decompose+write wrapped in one transaction.
- `src/Teleframe/Bus/IngestConsumer.php` — corrected and re-pointed the idempotence claim.
- `tests/Ingest/MirrorRedeliveryTest.php` — new, 3 tests / 9 assertions.

## 7. Verification

```
vendor/bin/phpunit tests/Ingest      → Tests: 214, Assertions: 807, Skipped: 1   OK
vendor/bin/phpunit tests/Schema tests/Bus → Tests: 338, Assertions: 18757, Skipped: 6  OK
vendor/bin/phpstan analyse src --level=5 → [OK] No errors
php bin/reap-orphan-tests.php → no orphaned test processes
```
(Every run under 100s; no full suite, no `composer verify`, no PG.)

## 8. Contradicting / complicating the brief

- **The brief frames the UNIQUE rethrow as "deliberate" (`docblock :36-45`).** It was deliberate but wrong, and Cycle 37 says so too. I rewrote it rather than preserving the intent. However the *other* part of that intent is intact and I kept it: a genuinely wrong **value** (FK / NOT NULL / type) still rethrows, so the owner's "FK failure gives us a clue" loop is not retired. Convergence replaced the wrong half only.
- **Postgres caveat — reasoned, NOT measured** (I could not run the PG track here, so treat this as a prediction CI must confirm). The writer catches FK/NOT NULL and *continues looping*. On PostgreSQL a failed statement poisons the whole transaction, so the next statement raises "current transaction is aborted" — which matches no clue arm and rethrows, rolling back the entry. So on PG a fact carrying an FK clue will now abort its entry and dead-letter rather than partially land with clues recorded. I believe all-or-nothing + dead-letter + replay is the more correct loop here, and the SQLite/MySQL behaviour is unchanged, but this is a real change in PG signal that the `TELEFRAME_PG=1` job should be watched for. The fix if PG proves unhappy is savepoints (`useSavepoints()`) on the mirror connection; I did not apply it, as it is a design call with its own cost.
- **Three entries had the defect, not one.** The brief names the bus path; `MirrorResultIngester` and the session-register `MirrorChunkSync` gate were equally non-atomic. I fixed all three, since leaving two would reproduce exactly the "looks wired and never reached" defect this campaign is about.
- The brief's grep for the transaction gap is accurate as stated; I found no additional unatomic mirror entry.

## 9. Constraint confirmation

No migration DDL edited; no migration added; nothing under `src/Schema/Generated/**` touched; no `docs/**` written (I only *read* the verbatim and the Cycle 37 section — `docs/verbatim-goals.md` unmodified); `TeleframeServiceProvider.php`, `config/teleframe.php`, `RelayCommand.php` and all relay files untouched; no frozen wire key or frozen public bind key renamed or introduced; no `preg_*()` added (verified by grep on all four files — `src/Schema/*` and `src/Laravel/*` would have allowed it anyway); `declare(strict_types=1)` present, classes `final`, one class per file; every new public/protected element carries a provenance docblock.

Nothing staged, committed or pushed; no `git add -A`. **`AGENTS.md` shows as modified in `git status` — that is not mine; I did not touch it.**
