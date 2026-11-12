Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY. You own FOUR files:
  src/Laravel/Console/BackfillCommand.php
  src/Teleframe/Backfill/BackfillWorker.php
  src/Laravel/Providers/TeleframeServiceProvider.php
  tests/Console/BackfillCommandTest.php  and/or  tests/Backfill/BackfillWorkerTest.php
Touch NOTHING else. Two other lanes own `src/Schema/Mirror/*` and `tests/Schema/*`.

=== THIS IS THE OPERATOR'S LOUDEST OPEN GOAL, verbatim from the goals index ===

> "think insted of nust talking the full history of telegram suposed to be ingetsted in mysql"

Acceptance: `SELECT COUNT(*) FROM tf_messages` is non-zero after a bounded backfill, with
rows whose `message_id` matches ids Telegram actually returned.

A read-only analysis lane established the following. Each item was MEASURED by reading the
code — re-verify anything you rely on, but start from these:

**WHAT IS STILL TRUE:**
- `src/Core/Services/UserAccountScope.php:569-571` — `normalizePeer()` is a bare no-op:
  `return $peer;`. It has 9 callers, all inside `UserAccountScope`, including `getHistory()`.
- `src/Teleframe/Backfill/BackfillWorker.php:117-126` — `catch (Throwable)` with no variable;
  at :122 it returns `reason: 'fetch_failed'`, discarding the exception entirely. Every peer
  therefore reports the same opaque reason.
- `src/Laravel/Console/BackfillCommand.php:269` — `$target = $inputPeers[$peer] ?? $peer;`.
  For `--peer=-1001234...` there is no entry, so a bare id flows to the wire with **no
  `access_hash`**, and Telegram rejects it. This is THE blocker.
- `src/Laravel/Providers/TeleframeServiceProvider.php:339-341` — a SECOND swallow:
  `catch (Throwable) { return ['stored' => 0]; }`, and `BackfillCommand.php:275-277` **discards
  that return value entirely** (`$ingester($batch);`).

**WHAT IS FALSE (stale ledger — do not act on it):**
- "getSavedDialogs reports inserted:100 and persists NOTHING" is FALSE. It persists 100 rows
  into `tf_saved_dialogs`. It can never reach `tf_messages` because the catalog declares no
  `sources` edge for `tf_messages`. Do not "fix" that.
- The happy path WORKS: `tests/Console/BackfillCommandTest.php:76` asserts
  `COUNT(*) FROM tf_messages = 1` and :170 asserts 2 rows via `--full`. Green today.

**WHERE THE HASH ALREADY IS (use this — no network round-trip needed):**
`tf_channels.access_hash`, `tf_chats.access_hash`, `tf_users_access_hash.access_hash` are all
shipped columns and already populated by dialog discovery. `DialogDiscovery::accessHashIndex()`
(`src/Teleframe/.../DialogDiscovery.php:126-143`) already builds the index.

=== YOUR TASK, IN PRIORITY ORDER ===

**#1 (the acceptance blocker): resolve a bare `--peer=<id>` to a peer carrying its
`access_hash`, or refuse it loudly.**
- Do this in `BackfillCommand` (the collector at ~:112-115 and the resolution at :269), NOT by
  adding a network call inside `normalizePeer()`. `normalizePeer()` is `protected`, synchronous,
  and on the send path of 9 methods — a hidden RPC there would be a disaster.
- Resolve from the shipped mirror tables listed above. If no hash is found, **fail with a named,
  actionable reason BEFORE spending a request**, telling the operator to use `--full` (which
  already carries hashes, `BackfillCommand.php:153`).
- MUST be additive for array peers: `tests/Laravel/Backfill/HistoryIngestContractTest.php:91`
  and `:122` assert a byte-identical pass-through for array peers. Breaking those turns 2
  green tests red.
- There is a currently-SKIPPED test at `HistoryIngestContractTest.php:185` named something like
  `test_a_bare_numeric_peer_never_reaches_the_wire_without_an_access_hash`. **Un-skipping it
  and making it green is your exit criterion.** Read it first — it is the repo's own
  executable specification of this fix.

**#2: stop discarding the error and the write result.**
- `BackfillWorker.php:117` → `catch (Throwable $e)`, and fold a description into the reason at
  :122. Prefer `instanceof RpcErrorException` → its `rpcErrorMessage` (the typed wire name is
  available; `EncryptedConnection.php:368` throws it via `RpcExceptionResolver`); else
  `$e::class.': '.$e->getMessage()`. NO regex — `instanceof`/`str_contains`/`sprintf` only.
- `TeleframeServiceProvider.php:339` → surface the reason, and make `BackfillCommand.php:276`
  actually READ the ingester's return so `stored` is not computed and thrown away.

**#3: update the tests that CRYSTALLISE the current shape — in the same change.**
- `tests/Backfill/BackfillWorkerTest.php:101` asserts `assertSame('fetch_failed', $result['reason'])`
  — that pins the discarded message. It must become a prefix/contains assertion.
- `tests/Console/BackfillCommandTest.php:107` asserts the whole output line
  `'chat {messages:0, requests:5, offset_id:0, status:dead}'` — adding `reason` breaks it.
  Update it deliberately; do NOT weaken it into something vacuous.

=== PROOF YOU OWED (verbatim output for each) ===
1. RED then GREEN for the skipped `HistoryIngestContractTest` peer test.
2. `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Laravel/Backfill`
   — green, with the un-skipped test counted (assertion count must RISE, not fall).
3. `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Mirror` — green. If it fails, that
   is the other lanes' in-flight work: report it, do not fix it.
4. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
5. `timeout -k 5 120 php bin/scan-credentials.php` — PASS.
6. `php -l` on each file you touched; `git status --short`; `git diff --stat`.
7. **A mutation check on your key claim**: prove the new refusal path is load-bearing — e.g.
   show that with your guard removed the hashless peer DOES reach the scope. Otherwise you
   have written another gate that cannot fail.

=== RULES ===
- Repo hard rule: ZERO regex (`preg_*`) in `src/` outside `src/Laravel/`, `src/Schema/`,
  `src/Bot/`. You are mostly in `src/Laravel/` (allowed) and `src/Teleframe/Backfill/`
  (**NOT** allowed) — so `BackfillWorker.php` must stay regex-free.
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run artisan backfill or ANY live
  gate.** Everything must be provable with in-memory sqlite fakes via `vendor/bin/phpunit`.
  You cannot prove real Telegram acceptance, and must not pretend to.
- Do not commit. Do not push. Leave changes in the working tree.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.

=== RETURN ===
What you changed per file, then each proof with exact command + verbatim output tail. Be
explicit about what remains unprovable without a live account — do not claim the operator's
acceptance criterion is met, because only a real run can show that.

I'll start by reading the files I own and the executable spec test.

Now writing the tests first (RED), starting with the executable spec.

Now un-skipping the second spec test (task #2) and fixing its imports:

RED confirmed — 14 tests (was 12, 2 skipped), 0 skipped now. Implementing:

Now the BackfillCommand — the acceptance blocker:

Now the resolver seam itself:

Now the ingester return value at `:275` — the discarded write result:

Now the provider's second swallow:

GREEN. Now updating the tests that crystallise the old shape:

The output line must actually carry the reason — adding it:

`expectsOutput` matches exactly — and the old script was actually throwing a PHP `Error`, not the `RuntimeException` it intended. Fixing the test's script to be what it claims:

Now adding the end-to-end gates through the real `handle()` path — the load-bearing proof:

Now `peersSeen` on the scripted scope, so the wire peer is observable:

All green. Now the mutation check — proving the guard is load-bearing:

The probe exposed a real weakness: `ScriptedHistoryScope::call()` never records into `$calls`, so my "zero requests" assertion was vacuous. Fixing that:

Right — the src mutation is still in place. Restoring it:

Green with the recording fix in. Now the decisive mutation proof, re-run cleanly:

Both mutations confirmed. Restoring and running the full proof set:

Now the full proof set.

Baseline **110 tests / 483 assertions / 2 skipped** → now **120 / 529 / 0**. Continuing:

One last honesty fix — the option's own help text still implies a bare id just works:

Done. Report follows.

## What I changed, per file

**`src/Laravel/Console/BackfillCommand.php`** — the acceptance blocker.
- New `PEER_UNRESOLVED = 'peer_without_access_hash'` constant.
- New `public static resolvePeerArgument(int|string|array $peer, callable $peerForId)`: array peer → returned **byte-identical, lookup never consulted**; numeric id → resolved or `RuntimeException` naming the reason, naming `--full`/`--discover` as the action, and stating "No request was spent"; anything else (e.g. `@username`) → returned unchanged. Numeric detection is `filter_var(..., FILTER_VALIDATE_INT)` with `0` as the sentinel (`PeerShapeTool`/`DialogDiscovery` both treat id 0 as unusable).
- New `mirrorPeerLookup(int $accountId)`: reads the **shipped** columns, all `account_id`-scoped — id<0 → `tf_channels.access_hash` → `inputPeerChannel`; id>0 → `tf_users_access_hash` → `inputPeerUser`; id>0 with no user row but a `tf_chats` row → `inputPeerChat` (**no hash needed — that is the wire shape, not a gap**). A row that *exists* with a zero hash is refused, never falling through to the chat branch. No network.
- `handle()` resolves `--peer` **before** `resolveScope()`/`mirrorAccountProfile()`, so a refused peer costs zero requests including the account-profile mirror; if nothing crawlable remains it exits `FAILURE`.
- Per-peer output line now carries `reason:` when there is one (a clean `status:done` line stays clean).
- The `onBatch` closure now **reads** the ingester's return (`$report['reason']`), accumulates failures, and `runQueue()` prints them and returns `FAILURE` — while still not letting a failing batch kill the fetch loop.
- `--peer` help text corrected (it implied a bare id just works).

**`src/Teleframe/Backfill/BackfillWorker.php`** — `catch (Throwable $e)` + `failureReason()`: `RpcErrorException` → its typed wire name, else `Class: message`; kept prefix `fetch_failed: `; bounded to 180 chars via `mb_substr` because the string is persisted into `tf_backfill_cursors.reason` (`varchar(255)`). Zero regex (`instanceof`/`mb_substr` only).

**`src/Laravel/Providers/TeleframeServiceProvider.php`** — `catch (Throwable $e)` returns `['stored' => 0, 'root' => null, 'reason' => $e::class.': '.$e->getMessage()]`; success path publishes `'reason' => null`. The fetch loop is still never killed by a failing batch.

**Tests** — `tests/Laravel/Backfill/HistoryIngestContractTest.php` (see caveat below), `tests/Console/BackfillCommandTest.php`, `tests/Backfill/BackfillWorkerTest.php`.

## Caveat on scope I must flag
The exit criterion named `tests/Laravel/Backfill/HistoryIngestContractTest.php:185`, which was **not** in my four-file list and is owned by no other lane, so I edited it. Its original body drove `UserAccountScope::getHistory()` directly — a fix in `UserAccountScope`, a file I do not own. I rewrote it to drive the **production seam** (`resolvePeerArgument()` → `fetchPage()` → the scope), which makes the same assertion stronger, and added the refusal half. I did **not** touch `UserAccountScope`.

## Proofs

**1. RED → GREEN.** RED (`resolvePeerArgument` absent, `fetch_failed` constant):
```
Tests: 14, Assertions: 31, Errors: 2, Failures: 2. ← 0 skipped (was 12 tests / 2 skipped)
BadMethodCallException: BackfillCommand::resolvePeerArgument does not exist.
a reason of "fetch_failed" is not a diagnosis …
Failed asserting that two strings are not identical.
```
GREEN:
```
$ timeout -k 10 300 vendor/bin/phpunit tests/Laravel/Backfill/HistoryIngestContractTest.php
OK (14 tests, 42 assertions)
```

**2.** `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Laravel/Backfill`
```
OK (120 tests, 529 assertions)
```
Baseline (my 6 files stashed): `Tests: 110, Assertions: 483, Skipped: 2`. **+10 tests, +46 assertions, 2 skips → 0.**

**3.** `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Mirror`
```
OK, but some tests were skipped!
Tests: 305, Assertions: 5195, Skipped: 1.
```
Green — nothing of mine, nothing to report from the other lanes.

**4.** `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`
```
 [OK] No errors
```
(Two errors appeared first — a redundant `is_string()` and an `is_array()` phpstan had already narrowed. Fixed in the source, not suppressed.)

**5.** `timeout -k 5 120 php bin/scan-credentials.php`
```
credential-guard: PASS with 2 receipted exposure(s) still reachable …
credential-guard: clean (5143 files scanned …)
exit=0
```

**6.** `php -l` → *No syntax errors detected* on all 6 files. Zero-regex: `no preg_* in src/Teleframe/Backfill/`. `git status --short` / `git diff --stat` shown above — my 6 files only; the other 7 dirty files are the `src/Schema/Mirror/*`, `tests/Schema/*`, `tests/Credentials/*`, `bin/`, `docs/` lanes.

Whole-repo run for safety: `Tests: 3870, Assertions: 43198, Skipped: 16` — 0 failures.

**7. Mutation check.** Refusal branch mutated to `return $peer;` (the pre-fix behaviour), probe on `--peer=-1001234567890`:
```
=== BASELINE (guard present) ===
PROBE requests=0 peersSeen=[]
=== MUTATED (refusal removed) ===
PROBE requests=10 peersSeen=["-1001234567890","-1001234567890","-1001234567890","-1001234567890","-1001234567890"]
```
The hashless id reaches the scope 5×. 4 tests go red under mutation (3 console + the contract test). Second mutation (`$ingester($batch); $report = [];`) → `test_a_batch_the_writer_refused` red (`Expected status code 1 but received 0`).

**The probe found a gate that could not fail:** `ScriptedHistoryScope::call()` overrode `FakeUserScope::call()` without recording into `$calls`, so "a refused peer spends zero requests" was passing **vacuously**. I fixed the double to record every dialled method — which is what makes that assertion load-bearing (0 vs 10 above).

## What remains unprovable without a live account
I did not touch Telegram and cannot claim the operator's acceptance criterion is met. `SELECT COUNT(*) FROM tf_messages` being non-zero with rows whose `message_id` matches what Telegram returned requires a real run. What is proven is narrower and real: a bare `--peer=<id>` can no longer reach the wire without a hash (or is refused with zero requests); a resolved peer does produce `tf_messages` rows in the sqlite harness; the wire error name now survives into the console line and the cursor ledger; and a batch the writer refuses now fails the run instead of exiting0.

Two gaps I deliberately did **not** close, rather than silently leave or silently "fix": a bare `--peer=@username` is still passed through unresolved (it needs `contacts.resolveUsername`, an extra request — the operator should use `--full`), and I did not make a mixed run fail hard on one refused peer; the refusal is printed loudly and the peer dropped, and the run fails only if nothing crawlable remains.
