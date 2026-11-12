Child level L2. Repo /home/me/Documents/projects/teleframe. Create ONE test file: tests/Laravel/Backfill/HistoryIngestContractTest.php

Goal: the ingest path has never landed a row. `SELECT COUNT(*) FROM tf_messages` is 0 after real backfill runs, while the Telegram READ path demonstrably works (messages.getHistory with a peer carrying access_hash returned ids 12409-12413). So the gap is in ingest, and this test must pin the contract that ingest is supposed to satisfy.

Do NOT connect to any database. Do NOT read credentials or .env files. Do NOT contact Telegram. This is a COLD test: it must run in CI with no database and no network.

First read, to match house style and reuse what exists:
- tests/Laravel/Http/TelegramWebVersionOneBlockedTest.php (a recent test in this repo, shows the conventions)
- tests/Schema/TestCase.php (the base class)
- src/Teleframe/Backfill/BackfillWorker.php (note: process() takes a $fetch callable and catches bare Throwable at :117, recording only 'fetch_failed')
- src/Laravel/Console/BackfillCommand.php, especially fetchPage() at :646 which calls $scope->getHistory($peer, $limit, $offsetId)
- src/Core/Services/UserAccountScope.php getHistory() at :178 and normalizePeer() at :569
- src/Teleframe/Backfill/DialogDiscovery.php (builds a correct ['_'=>'inputPeerChannel','channel_id'=>…,'access_hash'=>…])

MEASURED FACTS you must build on:
- `UserAccountScope::normalizePeer()` is a no-op: `return $peer;`. A bare numeric peer id therefore reaches the wire with no access_hash, and Telegram rejects it.
- `BackfillWorker::process()` catches bare `Throwable` (:117) and records status 'dead', reason 'fetch_failed'. That is why the live run reported {messages:0, status:dead, reason:fetch_failed} with no diagnosis in the cursor ledger.
- `UserAccountScope::getHistory()` (:178) sends a CORRECT 8-field param set: offset_id, offset_date, add_offset, limit, max_id, min_id, hash. So the method call is not at fault.
- DialogDiscovery already builds the correct peer object. The command-line --peer=<id> form drops the access_hash.
- The 36 one-to-one companion tables are declared in 2026_09_14_200010_create_tf_messages_tables.php; the shape exists.

Write a test class that pins these behaviours:
1. A peer carrying access_hash is passed through normalizePeer() UNCHANGED (assert it does not strip or mutate it), and a peer array is accepted. This is the regression guard for the no-op.
2. The failure reason recorded for a fetch error is NOT silently 'fetch_failed': assert that whatever the worker records is sufficient to tell a missing access_hash from a genuine RPC error. If the current code cannot do that, write the test to assert the DESIRED behaviour and mark it skipped with a precise reason naming the line that must change — do not write a test that passes against the current broken behaviour.
3. fetchPage() returns the `messages` array from a getHistory response, and returns [] for an empty page, given a stubbed scope. Use the repo's existing test-double conventions if there are any; otherwise a small anonymous class.
4. BackfillWorker retries on a flood-wait and does NOT mark the peer dead on the first failure (MAX_ATTEMPTS is referenced at :105 and :117).

Keep it cold, hermetic and fast. Assert behaviour, not implementation. If a test cannot be written without a database, skip it with a one-line reason rather than inventing a fixture.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- No Telegram contact, no database connection, no credential or .env reads.
- Do not edit any file except your one test file. Do not modify src, do not fix normalizePeer, do not touch other tests. If you believe a test exposes a real defect, keep the test and report it.
- No full test suite, no composer verify, no phpstan over src.
- Do not commit or push.
- Cite file:line in comments where you pin a specific behaviour.

Verify before declaring done:
- php -l clean on your file.
- Run `timeout -k 5 180 vendor/bin/phpunit tests/Laravel/Backfill/HistoryIngestContractTest.php` and paste the REAL output.
- Run the whole tests/Laravel directory once to prove you broke nothing, and paste the tail.
- git status --short shows exactly one new file, yours.

Return: 1) path 2) each test name and what contract it pins 3) the REAL phpunit output for your file 4) the REAL tail of the directory run 5) any real defect you exposed, with file:line, NOT fixed 6) any test you skipped and the exact reason.

Evidence before assertions. A test that passes against known-broken behaviour is worse than no test.

I'll start by reading the required files to understand conventions and the code under test.
