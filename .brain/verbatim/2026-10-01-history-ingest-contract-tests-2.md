Child level L2. Repo /home/me/Documents/projects/teleframe. Create ONE file: tests/Laravel/Backfill/HistoryIngestContractTest.php

You MAY nest further subagents (child level L3) to split the reading work, up to depth 5. Every child gets its own timeout-bounded commands. If you nest, you still own this one file and still verify the final result yourself.

Goal: the ingest path has never landed a row. `SELECT COUNT(*) FROM tf_messages` is 0 after real backfill runs, while the Telegram READ path demonstrably works (messages.getHistory with a peer carrying access_hash returned ids 12409-12413). The gap is in ingest; this test pins the contract ingest must satisfy.

Do NOT connect to any database. Do NOT read credentials or .env files. Do NOT contact Telegram. This is a COLD test: it must run in CI with no database and no network.

First read, to match house style and reuse what exists:
- tests/Laravel/Http/TelegramWebVersionOneBlockedTest.php (recent test in this repo, shows the conventions)
- tests/Schema/TestCase.php (the base class)
- src/Teleframe/Backfill/BackfillWorker.php (process() takes a $fetch callable; catches bare Throwable at :117 recording only 'fetch_failed')
- src/Laravel/Console/BackfillCommand.php, especially fetchPage() at :646 calling $scope->getHistory($peer, $limit, $offsetId)
- src/Core/Services/UserAccountScope.php getHistory() at :178 and normalizePeer() at :569
- src/Teleframe/Backfill/DialogDiscovery.php (builds a correct ['_'=>'inputPeerChannel','channel_id'=>…,'access_hash'=>…])

MEASURED FACTS to build on:
- UserAccountScope::normalizePeer() is a no-op: `return $peer;`. A bare numeric peer id reaches the wire with no access_hash and Telegram rejects it.
- BackfillWorker::process() catches bare Throwable (:117) and records status 'dead', reason 'fetch_failed'. That is why the live run reported {messages:0, status:dead, reason:fetch_failed} with no diagnosis.
- UserAccountScope::getHistory() (:178) sends a CORRECT 8-field param set: offset_id, offset_date, add_offset, limit, max_id, min_id, hash. The method call is not at fault.
- DialogDiscovery builds the correct peer object; the command-line --peer=<id> form drops the access_hash.

Pin these behaviours:
1. A peer carrying access_hash passes through normalizePeer() UNCHANGED (assert it does not strip or mutate it), and a peer array is accepted. This is the regression guard for the no-op.
2. The failure reason recorded for a fetch error is NOT silently 'fetch_failed': assert what is recorded is sufficient to tell a missing access_hash from a genuine RPC error. If the current code cannot do that, write the test to assert the DESIRED behaviour and mark it skipped with a precise reason naming the line that must change. Do NOT write a test that passes against the current broken behaviour.
3. fetchPage() returns the `messages` array from a getHistory response, and [] for an empty page, given a stubbed scope. Use the repo's existing test-double conventions if any; otherwise a small anonymous class.
4. BackfillWorker retries on a flood-wait and does NOT mark the peer dead on the first failure (MAX_ATTEMPTS referenced at :105 and :117).

Keep it cold, hermetic and fast. Assert behaviour, not implementation. If a test cannot be written without a database, skip it with a one-line reason rather than inventing a fixture.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- No Telegram contact, no database connection, no credential or .env reads.
- Edit ONLY your one test file. Do not modify src, do not fix normalizePeer, do not touch other tests. If a test exposes a real defect, keep the test and report it.
- Other lanes own docs/schema/*. Do not create or edit them.
- No full test suite, no composer verify, no phpstan over src.
- Do not commit or push.
- Cite file:line in comments where you pin specific behaviour.

Verify before declaring done:
- php -l clean.
- Run `timeout -k 5 180 vendor/bin/phpunit tests/Laravel/Backfill/HistoryIngestContractTest.php` and paste the REAL output.
- Run the whole tests/Laravel directory once to prove you broke nothing, and paste the tail.
- git status --short shows exactly one new file, yours.

Return: 1) path 2) each test name and the contract it pins 3) REAL phpunit output 4) REAL tail of the directory run 5) any real defect exposed, file:line, NOT fixed 6) any test skipped and the exact reason.

Evidence before assertions. A test that passes against known-broken behaviour is worse than no test.

I'll start by reading the required files to match conventions.

Everything I need is confirmed. Writing the test file.

Now marking the two desired-behaviour tests skipped with precise line references.

12 tests, 2 skipped, 0.014s. Now let me prove the two skipped tests actually FAIL against current code (not just claim it) — temporary edit, then restore.

Both skipped tests genuinely FAIL against current code. Restoring.

Now the full `tests/Laravel` directory run.

The two `docs/schema/*` files are another lane's (pre-existing, before my work at 21:43 and per my brief other lanes own them). Mine is exactly one new file.

## 1) Path

`tests/Laravel/Backfill/HistoryIngestContractTest.php` (new, 12 tests)

## 2) Tests and the contract each pins

**normalizePeer pass-through (regression guard for the no-op)**
- `test_peer_carrying_access_hash_survives_normalize_unchanged` — an `inputPeerChannel` peer with `access_hash` returns byte-identical from `normalizePeer()` (`src/Core/Services/UserAccountScope.php:569-571`). Same keys, same values, hash not stripped.
- `test_user_peer_carrying_access_hash_survives_normalize_unchanged` — same for `inputPeerUser`, asserted separately because the two shapes fail differently on the wire (`CHANNEL_INVALID` vs `USER_ID_INVALID`); a normalizer that only learned one shape would pass the first and break the second.
- `test_get_history_places_the_peer_array_and_its_access_hash_on_the_wire` — the full peer array reaches the `'peer'` param of `call()`, and `getHistory()` sends exactly the eight declared params (`UserAccountScope.php:180-189`). Pins that the method call is *not* at fault, so a future fix is not aimed at the wrong line.

**Failure diagnosability**
- `test_a_hashless_peer_rejection_is_available_as_a_typed_rpc_error` — `RpcExceptionResolver::resolve('CHANNEL_INVALID', 400, 'messages.getHistory')` yields a typed `RpcErrorException` whose `rpcErrorMessage` survives. This is the supporting fact: the diagnosis material exists, so the fault is downstream.
- `test_the_recorded_fetch_failure_reason_can_distinguish_a_missing_access_hash` — **SKIPPED, desired behaviour.** A `CHANNEL_INVALID` rejection and a `CHAT_WRITE_FORBIDDEN` rejection on the same peer must record *different* reasons, and neither may be `'fetch_failed'`.

**fetchPage()**
- `test_fetch_page_returns_the_messages_array_from_a_get_history_response` — returns the response's `messages` verbatim in wire order. It is the only place between the wire and the worker's `$page` (`BackfillCommand.php:646-654`, wired at `:273-274`), and the worker reads `$page[count-1]['id']` as the next cursor (`BackfillWorker.php:138`), so a rebuilt page corrupts the cursor. This is the seam that can starve ingest with no error anywhere.
- `test_fetch_page_returns_an_empty_list_for_an_empty_page` — `[]`, never null; the worker's only end-of-history signal is `$page === []` (`BackfillWorker.php:130-132`).
- `test_fetch_page_forwards_the_cursor_and_page_size_to_get_history` — `offsetId`→`offset_id`, `limit`→`limit`, peer with hash preserved. Guards the positional call at `BackfillCommand.php:648` against `getHistory(peer, limit, offsetId)`, where a swap pages the wrong window and still returns a plausible array.

**Not dead on first failure**
- `test_max_attempts_is_five` — `MAX_ATTEMPTS === 5` (`BackfillWorker.php:32`, consulted at `:106`/`:121`), so a change to the dead-letter threshold is deliberate and visible.
- `test_a_flood_wait_is_retried_and_does_not_kill_the_peer` — two `FLOOD_WAIT_3`s then a page then empty: status `done`, 6 one-second sleep chunks, and the two floods retried the **same** offset 0. A flood must never advance the cursor, and throttling is not rejection — a peer dead-lettered by a rate limit it could have waited out is self-inflicted history loss.
- `test_a_peer_survives_four_consecutive_failures_and_recovers` — four failures (one short of `MAX_ATTEMPTS`) then a success: status `done`, 1 message ingested, cursor on the oldest id actually fetched. Pins the streak reset at `BackfillWorker.php:134` at its exact boundary.

## 3) REAL phpunit output, my file

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

...S.S......                                                      12 / 12 (100%)

Time: 00:00.011, Memory: 32.50 MB

OK, but some tests were skipped!
Tests: 12, Assertions: 27, Skipped: 2.
```

`php -l`: `No syntax errors detected`.

I also verified the two skipped tests are not decorative: with the `markTestSkipped` calls temporarily removed (then restored from backup, `php -l` re-clean, `grep -c markTestSkipped` = 2), they fail for the right reasons:

```
1) …::test_a_bare_numeric_peer_never_reaches_the_wire_without_an_access_hash
a bare --peer=<id> must not be sent to Telegram as a bare id: it carries no access_hash and is
always rejected. It must be resolved to a peer array with a hash, or refused before the request.
Failed asserting that '-1001234567890' is of type array.
…/HistoryIngestContractTest.php:194

2) …::test_the_recorded_fetch_failure_reason_can_distinguish_a_missing_access_hash
a reason of "fetch_failed" is not a diagnosis: BackfillWorker.php:122 discards the exception at
:117, so a missing access_hash and a write-forbidden chat are indistinguishable.
Failed asserting that two strings are not identical.
…/HistoryIngestContractTest.php:285

FAILURES!
Tests: 12, Assertions: 31, Failures: 2.
```

## 4) REAL tail, whole `tests/Laravel`

```
......S......................................................  63 / 441 ( 14%)
........S...................................................... 126 / 441 ( 28%)
............................................................... 189 / 441 ( 42%)
............................................................... 252 / 441 ( 57%)
............................................................... 315 / 441 ( 71%)
............................................................... 378 / 441 ( 85%)
............................................................... 441 / 441 (100%)

Time: 01:07.237, Memory: 125.00 MB

OK, but some tests were skipped!
Tests: 441, Assertions: 1791, Skipped: 3.
```

441 tests green, nothing broken. The 3 skips are my 2 plus the 1 pre-existing skip in the directory.

`git status --short`:
```
?? docs/schema/capability-method-matrix.md
?? docs/schema/ingest-stage-1-record.md
?? tests/Laravel/Backfill/
```
The two `docs/schema/*` files belong to another lane (mtimes 21:46 and 21:53, vs my file at 21:43; and my brief states other lanes own `docs/schema/*`). I created and touched exactly one file. No commit, no push, no `src` edit, no `docs/schema` edit, no other test touched.

## 5) Real defects exposed — NOT fixed

1. **`src/Core/Services/UserAccountScope.php:569-571`** — `normalizePeer()` is `return $peer;`. A bare numeric id reaches the wire with no `access_hash` and Telegram rejects it. The command-line form is exactly that: `--peer=<id>` is documented at `src/Laravel/Console/BackfillCommand.php:94` and collected verbatim at `:112-115`, so it reaches `fetchPage()` (`:646`) as a bare int. `DialogDiscovery` (`:165-174`) builds the hash correctly, which is why `--full` and `--peer` fail differently. **Skipped test** — fixing needs a decision on whether a bare id is resolved (needs a `users.getFullUser`/`chats.getChannel` round trip, which costs budget) or refused loudly at parse time; the test accepts either.

2. **`src/Teleframe/Backfill/BackfillWorker.php:117` and `:122`** — `catch (Throwable)` discards the exception and returns the constant `'fetch_failed'`. This is the reason the live run was undiagnosable: `{messages:0, status:dead, reason:fetch_failed}` for a hashless peer is byte-identical to the report for a write-forbidden chat. **Skipped test** — the fix is to bind the exception and fold its identity into the reason (`$e->getMessage()`, and `rpcErrorMessage` for an `RpcErrorException`).

## 6) Skipped tests and exact reasons

- `test_a_bare_numeric_peer_never_reaches_the_wire_without_an_access_hash` — "SKIPPED — a real defect, not yet fixed. The assertion below is the DESIRED behaviour and FAILS against the shipped code. Cause: `UserAccountScope::normalizePeer()` is a no-op (src/Core/Services/UserAccountScope.php:569-571, `return $peer;`), so the bare id collected from `--peer` (src/Laravel/Console/BackfillCommand.php:94 documents `--peer=<id>`, collected verbatim at :112-115) is sent to the wire with no access_hash and Telegram rejects it — which is why tf_messages stayed empty. TO MAKE THIS PASS, change src/Core/Services/UserAccountScope.php:569-571 (resolve or reject a bare id) and/or src/Laravel/Console/BackfillCommand.php:112-115 (do not admit a hashless --peer as usable)."
- `test_the_recorded_fetch_failure_reason_can_distinguish_a_missing_access_hash` — "SKIPPED — a real defect, not yet fixed. … Cause: `BackfillWorker::process()` catches a bare `Throwable` at src/Teleframe/Backfill/BackfillWorker.php:117 and returns the constant string "fetch_failed" at :122, discarding the exception that carries the wire error name. Every hashless peer therefore reports identically to every genuine RPC error, which is exactly why the live run could not be diagnosed. TO MAKE THIS PASS, change src/Teleframe/Backfill/BackfillWorker.php:117 and :122 — bind the exception and fold its identity into the recorded reason."

Cold and hermetic by construction: no database, no network, no Telegram, no `.env`, no credentials. The scope is the repo's existing `FakeUserScope` (its `call()` answers from a script and never touches the transport), the command is instantiated directly with `new BackfillCommand` and `fetchPage()` reached by reflection, and the worker runs against `ScriptedFetch` + `SleepRecorder`. Whole file runs in 0.011s.
