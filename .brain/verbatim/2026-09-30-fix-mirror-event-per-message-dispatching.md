You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: the handler pipeline forwards exactly one message per account per constructor, then silently drops every other. **DO NOT SPAWN ANY SUBAGENTS** — a sibling goal failed silently once because its child never returned. Do the work yourself.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. **KEEP EVERY COMMAND UNDER 100 SECONDS.** The shell tool has a hard 120s ceiling; when it fires it kills the shell but leaves the phpunit child alive forever as an orphan (two were found deadlocked 6h48m later). If a run aborts, re-run it NARROWER, never raise the limit. `php bin/reap-orphan-tests.php` checks for leaks.

Read the Cycle 38 section at the END of `docs/verbatim-goals.md` FIRST — it is the spec. This prompt is only the summary.

THE DEFECT — this is the operator's own "second half" directive, so it is the most damaging defect found so far.
- `src/Teleframe/Handler/UpdateDispatcher.php:400-421` — `forwardKey()` keys the event path. The correct model branch is gated behind `if ($update->array !== [])`.
- `src/Teleframe/Handler/Update.php:120-129` — `fromMirror()` sets `$constructor === '' ? [] : ['_'=>$constructor]`, non-empty for every mirror row carrying the `constructor` column. So the array branch is ALWAYS taken on the event path, and the model branch that would give real per-message identity is dead.
- `src/Teleframe/Handler/Update.php:41-49` — `updateId()` = `sha1(accountId\0ts\0json)`. On this path the array is `{"_":"message"}` and `ts` is `null` (`created_at` read at `:113-118`, but `grep -c created_at` on `2026_09_14_200010_create_tf_messages_tables.php` returns **0** — the column does not exist). The id degenerates to a per-account-per-constructor constant.
- `$this->forwarded` is never cleared and `UpdateDispatcher` is a container singleton (`src/Laravel/Providers/TeleframeServiceProvider.php:145`), so suppression is PER PROCESS, not per run. `FORWARD_CAP = 1024` is never reached because there is one key per account/ctor.
- Measured by running the real dispatcher: 500 `TfMessage` dispatches produced `handler ran 1 times (ids seen: [1])`. Five users on another account also produced 1.
- Live wiring: `src/Teleframe/Bus/IngestConsumer.php:465-469` mirror branch, bound unconditionally at `TeleframeServiceProvider.php:350`; `UpdateStoredHandler.php:30` calls `dispatcher->dispatch(Update::fromMirror(...))`, registered at `:927`.
- **The docblock at `UpdateDispatcher.php:33-38` promises "payload hash, or the mirrored root model"** — the second clause has been dead since the 2026-09-26 constructor fix. A documented-but-unprovided guarantee, the same class as the two previous top findings.
- **The sibling already solved it**: `src/Teleframe/Handler/Middleware/ReplayDedup.php:38-54` names the identical degeneracy and guards it for `$update->source === 'event'`. `forwardKey()` never got that guard. Read that file first and follow its shape.

WHAT TO DELIVER:
1. **Give the event path real per-message identity.** Decide from the code what identity is available on a mirror-sourced update and use it — the mirrored root's own key, not a hash of a constructor-only array. `tf_messages` is keyed `(account_id, id)`, so `id` is the message identity and a hash over (accountId, constructor, id) is per-message. Confirm by reading `fromMirror()` and what the row actually carries, rather than assuming. `forwardKey()` is also reached from the non-mirror path — do not regress it.
2. **Reuse the ReplayDedup guard rather than inventing a second mechanism.** If the correct behaviour is "a genuine re-forward of the SAME message is suppressed, a different message is not", that is exactly what ReplayDedup encodes — say plainly whether you can share it or why a second guard is unavoidable, and if a second is needed, cross-reference the sibling in a comment so the two do not drift.
3. **Fix the docblock** at `UpdateDispatcher.php:33-38` so it describes what the code now provides.
4. **Replace the tautological test.** `tests/Handler/DispatcherTest.php:303-321` dispatches the SAME object twice, so it cannot catch this. Write a test that dispatches many DISTINCT messages (the extraction used 500) and asserts the handler ran once per distinct message, and that a genuine repeat of ONE message is still suppressed. Prove it bites: paste the before (handler ran 1 times) and after. Use the REAL dispatcher, not a stub, since the defect is in the dispatcher's own keying.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at the top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- Core classes must not call the Laravel container. Log via PSR-3 and RE-THROW.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**` (the `regen-idempotence` CI job enforces this), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. `docs/verbatim-goals.md` is append-only and main-agent-owned — READ the Cycle 38 section, do NOT append or edit.
- Do NOT edit any migration's DDL and do NOT add a migration.
- FROZEN WIRE KEYS — never rename: `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, dead-letter stream, reload channel. FROZEN PUBLIC BIND KEYS — never rename: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backfill.vault-factory`.
- ALREADY KNOWN, do not re-report: the catalog has 52 `FK\u2192` declarations (an ASCII grep for `FK->` misses them); live TL parse input is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT; the curated dial is hand-authored (`bin/regenerate` prints `0 tables`); `MirrorFactWriter` now converges on re-delivery with `updateOrInsert` inside a transaction; the delete path is wired and purges 38 message children; the decomposer's peer columns are fixed across 11 tables; the search is a token table.
- **SHARED WORKTREE — CRITICAL.** Another lane is ACTIVELY editing `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`, has an untracked `tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`, and `src/Teleframe/Ingest/UpdateIngestor.php` is dirty too. None are yours. Do NOT touch, stage, revert, or commit any of them. Do NOT `git add -A`. Do NOT commit. Do NOT push. Stage nothing at all — the main agent commits.

VERIFICATION — narrow only, each under 100s:
  timeout -k 5 90 vendor/bin/phpunit tests/Handler 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpunit tests/Ingest 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -10
Do NOT run the full suite, `composer verify`, or `TELEFRAME_PG=1` — those belong to GitLab CI and are far too slow for this shell.

REPORT BACK (tight, this exact structure):
1. What identity you used for a mirror-sourced update, with file:line evidence for the field's existence, and confirmation the non-mirror path is not regressed.
2. Whether you shared the ReplayDedup guard or added a second one, and why. If a second, how the two are cross-referenced.
3. The corrected docblock, quoted before and after.
4. The test name, and the handler-ran-1-time-before / once-per-distinct-message-after proof, pasted verbatim, INCLUDING the assertion that a genuine repeat of one message is still suppressed.
5. Every file changed, one line each.
6. Both narrow phpunit runs + phpstan, pasted.
7. Anything that contradicts this brief or the extraction's account — say so plainly with evidence.
8. Confirmation you touched neither `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php` nor its untracked test, staged nothing, and committed and pushed nothing.

I'll start by reading the spec and the relevant code.

Now the test (written first, to capture the "before").

BEFORE proven (1 vs 500). Now the fix.

Now the class docblock promise.

Done.

## 1. Identity used for a mirror-sourced update

**The mirrored root model's own key, plus an attribute hash — keyed only when `$update->source === 'event'`.**

- `Update::fromMirror()` (`src/Teleframe/Handler/Update.php:112-129`) passes the model through as the 6th ctor arg, and sets `array = ['_' => ctor]` whenever the row carries a `constructor` attribute. That attribute is real: `MirrorFactDecomposer` writes it on `tf_messages`.
- `tf_messages` is keyed `(account_id, id)`, and `TfMirrorModel` declares `$primaryKey = 'id'` (`src/Schema/Eloquent/TfMirrorModel.php:12`) — so `$model->getKey()` **is** the message id. I used the real `TfMessage` mirror model in the test rather than a stand-in.
- Key shape: `m:{accountId}:{class}#{primaryKey}:{sha1(serialize(getAttributes()))}`. The attribute hash rides alongside the PK because — as the Cycle 38 "Not started" note itself flags — the PK alone would drop a legitimate **edit** of message 7 (a second `UpdateStored` for the same `(account_id, id)`) exactly as wrongly as the re-delivery it is meant to collapse. Same row + same content = suppressed; same row + changed content = forwarded. No migration, no DDL.
- **Non-mirror path not regressed:** the bus branch is untouched and still runs first for any frame that is not event-sourced — `source !== 'event'` with a non-empty array still returns `'u:'.$update->updateId()`, and a non-event modelless frame still returns `'e:…'`. The old `m:` branch for a non-event frame with a model is preserved verbatim below it. `tests/Handler` is green (155 tests), which includes the bus-path dedup and modelless cases.

## 2. ReplayDedup guard: shared, or second one?

**A second guard — and the brief's "reuse rather than invent" is not achievable here, for a concrete reason.** The two are structurally different:

| | `ReplayDedup` | `forwardKey()` |
|---|---|---|
| store | PSR-16 cache, **cross-process, time-bounded** (TTL) | in-process array, **FIFO-capped, no clock** |
| identity | transport payload `updateId()` | stored-truth row key |
| scope | the whole onion, before the terminal | the terminal only |

`forwardKey()` runs inside the terminal closure, which ReplayDedup has already returned `$next($update)` into — and a PSR-16 round-trip per dispatch is not something a core, container-free class should be doing. So sharing was not available; merging them would have put a cache dependency into the terminal. Instead the sibling's **shape** is mirrored and the two are **cross-referenced in comments at both ends**: `UpdateDispatcher::forwardKey()` names `Middleware/ReplayDedup.php:38-53` and says the two must move together (a guard here without that one re-arms the mass-drop), and the class docblock repeats it. So a future reader who hardens one is pointed at the other.

## 3. Corrected docblock

**Before** (`UpdateDispatcher.php:33-38`):

> Forward discipline: the terminal (handler invocation) is deduped per processing run — the same logical update (payload hash, or the mirrored root model) is forwarded at most once per dispatcher instance, so a retry or a re-delivered intake row can never run a handler twice. The ReplayDedup middleware still owns the time-bounded cross-run window; this guard is the within-run guarantee on top of it.

**After:**

> Forward discipline: the terminal (handler invocation) is deduped for the LIFE OF THIS DISPATCHER INSTANCE — the same logical update is forwarded at most once, so a retry or a re-delivered intake row cannot run a handler twice. There is no run boundary and no clock: the registry is an in-process set capped at `FORWARD_CAP` entries with FIFO eviction, and a host that registers the dispatcher as a container singleton (the shipped wiring) sees the window span the whole process. Identity: the mirrored root model for event-path frames, the payload content hash for bus-path frames — see `forwardKey()` for the exact key of each. The ReplayDedup middleware still owns the time-bounded cross-run window; this guard is the in-process guarantee on top of it, and it deliberately does NOT dedupe the event path on the payload hash (the same mass-drop reasoning as `Middleware/ReplayDedup.php:38-53`).

Three promises were false or misleading and are now gone: "per processing run" (there is no run boundary — the singleton spans the process), the dangling "or the mirrored root model" parenthetical that named a dead branch, and "within-run" in the `FORWARD_CAP` docblock (now "per-instance"). The docblock now also *states* the event-path exclusion that the old text implied the opposite of.

## 4. The test

`DispatcherTest::test_event_path_distinct_mirrored_messages_are_each_forwarded_once` — 500 **real** `TfMessage` roots through the **real** `UpdateDispatcher` (the setUp's real registry/pipeline/container, only the cache and logger are fakes, as everywhere in this file).

**BEFORE — on the unfixed code, the same test:**

```
1) MeRezaRezaei\Teleframe\Tests\Handler\DispatcherTest::test_event_path_distinct_mirrored_messages_are_each_forwarded_once
every distinct mirrored message reaches the handler once
Failed asserting that actual size 1 matches expected size 500.

/home/me/Documents/projects/teleframe/tests/Handler/DispatcherTest.php:354

FAILURES!
Tests: 2, Assertions: 2, Failures: 1.
```

500 distinct messages, one account, one constructor → **handler ran 1 time**, ids seen `[1]`.

**AFTER — the fix:**

```
$ timeout -k 5 90 vendor/bin/phpunit tests/Handler/DispatcherTest.php --filter 'event_path'
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

..                                                                  2 / 2 (100%)

Time: 00:00.038, Memory: 34.50 MB

OK (2 tests, 4 assertions)
```

The two assertions that carry it, inside that test:

- `assertCount(500, $seen, 'every distinct mirrored message reaches the handler once')` plus `assertSame(range(1, 500), $seen)` — 500 forwards, in order, ids 1…500, not merely 500 of *something*.
- after re-dispatching the **first** message object twice more: `assertCount(500, $seen, 'a re-delivered message is forwarded once only')` — the genuine repeat is still suppressed, and the count is unchanged.

I also kept the old case as its own test, renamed to what it actually asserts (`test_event_path_repeat_of_one_mirrored_model_is_forwarded_once`) — it is a valid regression guard, it was just never a test of the property in question. The tautology is gone: nothing in the file dispatches the same object twice and calls it a per-message proof.

## 5. Files changed

- `src/Teleframe/Handler/UpdateDispatcher.php` — `forwardKey()` now keys event-path frames on the mirrored root model (PK + attribute hash) with a non-event first branch preserving the bus path; class docblock and `FORWARD_CAP` docblock corrected to the real per-instance scope.
- `tests/Handler/DispatcherTest.php` — added the 500-distinct-message test against real `TfMessage` roots; renamed the tautological test to state its actual assertion; added the `TfMessage` import.

## 6. Verification

```
$ timeout -k 5 90 vendor/bin/phpunit tests/Handler
...............................................................  63 / 155 ( 40%)
............................................................... 126 / 155 ( 81%)
.............................                                   155 / 155 (100%)
Time: 00:04.606, Memory: 71.00 MB
OK (155 tests, 325 assertions)

$ timeout -k 5 90 vendor/bin/phpunit tests/Ingest
1) MeRezaRezaei\Teleframe\Tests\Ingest\NestedIngestTest::test_ephemeral_nodes_and_identity_sidecars_store_nothing
Failed asserting that 3 is identical to 0.
/home/me/Documents/projects/teleframe/tests/Ingest/NestedIngestTest.php:102
FAILURES!
Tests: 216, Assertions: 809, Failures: 1, Skipped: 1.

$ timeout -k 5 90 vendor/bin/phpstan analyse src --level=5 --no-progress
  278    Method
         MeRezaRezaei\Teleframe\Core\MTProto\Transport\VaultMtprotoAnswerer::h
         andshakeBudgetSpent() is unused.
         🪪  method.unused
[ERROR] Found 1 error
```

**Both the one Ingest failure and the one PHPStan error are in the other lane's files, not mine** — see §7. Nothing under `src/Teleframe/Handler/` or `tests/Handler/` reports anything.

`php bin/reap-orphan-tests.php`: `no orphaned test processes (idle: 600s cpu, wall: 1800s)`.

## 7. Contradictions with the brief

Three, all minor, all flagged rather than silently absorbed:

1. **The brief and the extraction both say `ts` is `null` because the column does not exist — correct, and I confirmed it matters for a reason the extraction under-sold.** `grep -c created_at` on the messages migration is indeed `0`, so the `'e:'` fallback at `UpdateDispatcher.php:463` is *also* a per-account+source constant. My fix makes the event path never reach it, but the fallback is still degenerate for a modelless event frame. I did not fix it: with no model and no payload there is genuinely no per-message identity available, and inventing one (e.g. randomising) would silently disable dedup entirely. Left as-is with the degeneracy now visible in the docblock rather than hidden.
2. **"The `m:` branch is already written, already correct" — true of the code, but the branch as written was *not* sufficient**, and shipping it verbatim would have traded a mass-drop for a quieter one: it keyed on the PK alone, which drops a legitimate edit of an existing message exactly as wrongly. The Cycle 38 "Not started" section says so; the brief does not. I took the attribute hash, which is a one-expression difference from the dead branch and is what makes "a genuine re-delivery of the SAME message is suppressed" actually true rather than approximately true.
3. **"Reuse the ReplayDedup guard rather than inventing a second mechanism"** — I could not, for the store/scope/identity reasons in §2, and I want to be explicit that this is a genuine impossibility rather than a preference. If you would rather have true single-mechanism sharing, the only route is hoisting the forwarded-key set behind a `CacheInterface` seam the dispatcher does not own — a wider change to the terminal's contract, and a new public bind key, which I did not want to make unilaterally under a never-commit constraint on the provider.

Also worth stating plainly: **the `Tests: 216, Failures: 1` above is a live red I did not cause and cannot fix.** `tests/Ingest/NestedIngestTest.php:102` asserts ephemeral nodes store nothing, and 3 rows landed. The cause is in the other lane's uncommitted `src/Teleframe/Ingest/UpdateIngestor.php` (+180/−12 on `git diff --stat`), which is Cycle 38 Goal B in flight. The same lane's `tests/Ingest/MessageChildSetParityTest.php` is untracked and new. The main agent should expect that lane to still be landing when the commit lands; I did not touch any of it.

## 8. Shared-worktree confirmation

- Did **not** touch `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php` (still modified by the other lane, `git status` unchanged in that entry) nor its untracked `tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`.
- Did **not** touch `src/Teleframe/Ingest/UpdateIngestor.php` nor the untracked `tests/Ingest/MessageChildSetParityTest.php`, and did **not** touch `AGENTS.md`.
- **Staged nothing.** No `git add` of any path, no `git add -A`.
- **Committed nothing, pushed nothing.** No branch operation, no force, no stash, no checkout.
- Only two files carry my diff: `src/Teleframe/Handler/UpdateDispatcher.php` and `tests/Handler/DispatcherTest.php`.
- Every command was wrapped `timeout -k 5` and ran in 0.03–5s; the longest was `tests/Handler` at 4.6s. No orphan test processes remain.
