FIX padded assertions — replace with REAL observations. Repo: /home/codeh/Documents/projects/teleframe

YOUR FILES ONLY (do not touch any other test file):
- tests/Core/Wire/EncryptedConnectionTest.php
- tests/Core/Wire/ClientCallManyTest.php
- tests/Core/Wire/PlainConnectionTest.php

THE DEFECT: `$this->addToAssertionCount(1)` (11 occurrences suite-wide) pads the assertion count while observing nothing, and `assertTrue(true)` does the same. A suite with a fake assertion in it cannot be measured — every number used to prioritise is measuring the wrong thing.

CONCRETE EXAMPLE ALREADY VERIFIED IN THIS REPO — tests/Core/Wire/EncryptedConnectionTest.php::test_close_is_idempotent:
    $conn->close();
    $conn->close();
    $this->addToAssertionCount(1);   // observes nothing; fakes the count
The test has SOME value — a throw on the second close() would fail it — but nothing observes the RESULT of closing twice. That is the gap to close.

THE RULE (this is the whole task):
- Replace `$this->addToAssertionCount(1)` with a REAL assertion about observable state: what a socket close actually leaves behind (resource released / readable returns false / a double close is a no-op rather than an error / a close counter equals 2).
- `assertTrue(true)` -> DELETE the line.
- Prefer asserting an OUTCOME (state, return value, result produced) over asserting that a call HAPPENED. An interaction assertion with no result assertion is a change-detector and must be upgraded, not kept.
- NEVER delete a test, and never replace a fake assertion with a weaker real one. If a test genuinely cannot be given a real assertion, report that instead of inventing one.

HARD REPO RULES: `preg_*()` is BANNED in src/** and must not be introduced into tests either — use string functions. Do not edit an `@generated` file.

MANDATORY PROOF — a replacement not observed failing is not a fix:
For each replacement, plant a defect (invert the expected value, or break the SUT), run, and PASTE THE RED. Then restore and paste the green. Report honestly for any assertion you cannot make red — that is a finding about the test, not a nuisance.

GATE:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 600 vendor/bin/phpunit tests/Core/Wire --testdox --colors=never
  timeout -k 5 300 vendor/bin/phpunit tests/Core --colors=never
  timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Core 2>&1 | tail -2
Report the before/after count of REAL assertions in your 3 files. Do NOT commit.

I'll start by examining the three files to find the padded assertions.

Now let me make the edits. First, `EncryptedConnectionTest::test_close_is_idempotent`:

Now the second occurrence in `EncryptedConnectionTest` (the batch rpc_error catch):

Now `ClientCallManyTest` and `PlainConnectionTest`:

Now remove the earlier copy (helpers belong at the bottom, next to `recordsOf`):

Now the mandatory proof. Baseline check first:

Pre-existing modifications belong to other lanes — my plants will only touch clean `src/Core` files. **PLANT 1**: break `EncryptedConnection::close()` (never actually closes the socket):

RED at line 361. Restore the SUT, then prove the **other two** observations in this test independently (inverted expected value, per the rule):

EOF observation is live (real SUT reaches EOF). Now invert the public-API disconnect observation:

Now **PLANT 2** — remove the `is_resource` guard so the second close re-runs teardown on a dead resource (proves "double close is a no-op, not an error" is observed):

**PLANT 3a** — the batch rpc_error throws with the code dropped (message kept):

**PLANT 3b** — the message dropped, code kept:

**PLANT 4a** — a dead peer misclassified as a business (Telegram) error:

**PLANT 4b** — the transport failure loses its socket-layer attribution:

**PLANT 5a** — the close log line emitted unconditionally (second close re-runs teardown bookkeeping):

**PLANT 5b** — the socket is never actually closed (peer EOF + resource release):

Restore, then invert PlainConnection's EOF expectations to prove that observation is live too:

All plants red, all restored. Now the gate:

One docblock got orphaned in `PlainConnectionTest` — fixing the helper placement:

Clean. Re-running the full gate after the fix:

All 4 padded assertions replaced with real observations, each proven red-then-green. Not committed.

## Before / after — REAL assertions in my 3 files

| Test | Before | After | Fake removed |
|---|---|---|---|
| `EncryptedConnectionTest::test_close_is_idempotent` | 2 (1 fake) | **8** | `addToAssertionCount(1)` |
| `EncryptedConnectionTest::test_batch_state_cleared_after_rpc_error` | 3 (1 fake) | **4** | `addToAssertionCount(1)` |
| `ClientCallManyTest::test_transport_failure_evicts_cached_connection` | 3 (1 fake) | **4** | `addToAssertionCount(1)` |
| `PlainConnectionTest::test_close_is_idempotent` | 4 (1 fake) | **8** | `addToAssertionCount(1)` |
| **file totals (49 tests)** | 204 reported = **200 real + 4 fake** | **216 real, 0 fake** | net **+16 real** |

## What each fake became
- **close idempotency (Encrypted)**: resource released (`is_resource` false), peer reached EOF (`stream_get_meta_data()['eof']` — a probe that distinguishes EOF from "no data yet"), and the next `call()` raises `EncryptedConnection: not connected` **through the public API**. All three re-asserted after the second close, so "no-op, not a second teardown" is observed rather than assumed.
- **close idempotency (Plain)**: injected an `ArrayLogger` — the teardown log record list must be *exactly* `['teleframe.mtproto.plain.close']` after each close (the record is the observable that the second close ran no teardown), plus peer EOF after each close.
- **batch rpc_error**: `assertSame(400, $e->getCode())` + message contains `QUERY_TOO_LOUD` — the raise is the error the server actually sent.
- **transport failure**: `assertSame(RuntimeException::class, $e::class)` + message names `StreamSocket` — a dead peer must stay classified as transport, never as a `TelegramException` (which would keep the dead connection cached).

## Proof (all planted in `src/Core`, all reverted — `git diff --stat -- src/Core` = 0 lines)
Red observed for: SUT close that doesn't close (Encrypted + Plain), inverted EOF expectation (both files), inverted disconnect-message expectation, SUT guard removed → `TypeError: fclose(): supplied resource is not a valid stream resource`, rpc_error code dropped, rpc_error message dropped, `Client::callMany` relabelling a transport failure as `TelegramException`, `StreamSocket` prefix dropped, close-log moved outside the `is_resource` guard. Every assertion was made red — none needed an honest-report exception.

## Gates
- `phpunit tests/Core/Wire --testdox` → **OK (176 tests, 716 assertions)**
- `phpunit tests/Core` → **OK (441 tests, 8389 assertions)**
- `phpstan --level=5 src/Core` → **[OK] No errors**

No `preg_*` in the tests (EOF probe uses `stream_set_blocking`/`stream_get_meta_data`), no `@generated` file touched, no other test file touched. Two findings worth a follow-up: the `test_transport_failure_evicts_cached_connection` comment claims "the next batch hits EOF" but the observable here is the **write** failing first (`StreamSocket: write failed at offset 0`) — my assertion asserts layer attribution, not the read/write branch, so it holds either way; and 16 padded assertions remain suite-wide in other lanes' files, which I left alone.
