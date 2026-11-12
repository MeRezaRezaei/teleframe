Child level L2. Repo /home/me/Documents/projects/teleframe. **YOU MAY SPAWN SUB-AGENTS (depth 3 max). Each child owns a DISJOINT file and WRITES EARLY.**

You own ONE file:
  src/Core/MTProto/Client.php
plus a test under `tests/Core/MTProto/`.
Touch NOTHING else — 6 lanes running concurrently. `StreamSocket.php` is NOT yours (already
merged and committed).

=== THE DEFECT — found live against the operator's real Telegram account ===

We just fixed `StreamSocket::read()`: it used to treat `fread() === ''` as EOF, which is also
what a READ TIMEOUT returns, so an ordinary slow DC response killed the whole ingest run with
`StreamSocket: EOF while reading`. It now distinguishes three causes and retries a timeout
under a bounded 30s budget (`READ_RETRY_BUDGET_SECONDS`).

**It left a consequence behind, and named it:**

> `Client::call()` (`src/Core/MTProto/Client.php:326-335`) still evicts the cached connection on
> *any* transport `RuntimeException`. It can now branch on `StreamSocket::isReadTimeout($e)` to
> decide "drop vs. wait".

**Why that matters now.** Before the fix, a timeout looked like an EOF and the connection was
correctly dropped. Now a timeout is RETRIED — and then, if the budget is spent, raised as
`StreamSocket: read timed out after 30s waiting for N bytes — the socket is still open, the
peer has not closed it`. `Client::call()` sees a transport `RuntimeException` and **evicts a
connection that is still open and perfectly usable.** So the retry buys nothing: the next call
pays a fresh handshake against a DC that was merely slow.

=== WHAT TO CHANGE ===

Make connection eviction **cause-aware**:
- A **timeout** is a reason to RETRY THE SAME cached connection, not to destroy it. The socket
  is open; the peer did not close it.
- A **genuine EOF / hard read error** is still a reason to drop it and reconnect.

**Read `StreamSocket::isReadTimeout()` and its new constants first** (`src/Core/MTProto/Transport/StreamSocket.php`,
~:63 for `READ_TIMEOUT_EVENT` and the predicate) — they exist precisely for this caller, and
the file documents that fact. Use them rather than re-deriving the condition.

**Requirements:**
1. **Preserve every existing behaviour** for the cases that are not timeouts. Read the current
   eviction path and its tests before changing anything; there is almost certainly a test
   pinning "a transport error drops the connection".
2. **Decide and justify the retry policy**: does a timeout retry once on the cached connection,
   then fall back to a reconnect? Bound it — an unbounded retry is a hang. Reuse an existing
   budget/ladder if one exists (the repo has a `relay` handshake budget and a
   `VaultMtprotoAnswererHandshakeBudgetTest` that SIGKILLs a wedged child, so a hang is a red
   test, not a wedged suite — follow that spirit).
3. **A timeout must not be cached as a poisoned connection.** If you retry, the retry must be
   honest: same socket, same budget, and a bounded number of attempts.
4. **Zero-regex: `src/Core/*` is STRICTLY zero-`preg_*`.** Use `str_*`/`in_array`/`instanceof`.

=== PROOF YOU OWED (verbatim output each) ===

1. **RED** — a test showing a timeout currently EVICTS the cached connection. Use the repo's
   existing fake/scripted connection harness (look for how `tests/Core/MTProto/` fakes a
   socket or transport — the `StreamSocketReadTimeoutTest` added yesterday shows the pattern).
2. **GREEN** — a timeout keeps the connection and retries; the existing
   `StreamSocket::isReadTimeout()` predicate is what distinguishes it.
3. **No regression** — a genuine EOF STILL evicts and reconnects. Pin it explicitly.
4. **The retry is bounded** — assert it gives up within its bound rather than looping. A hang
   test must fail, not wedge.
5. `timeout -k 10 900 vendor/bin/phpunit tests/Core/MTProto` — green.
6. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
7. `php -l`; `git diff --stat`; and state the retry policy you chose in one paragraph.

=== RULES ===
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** I run live.
- Do not commit. Do not push. Working tree only.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- Heavy comment style — explain WHY, since "evict on timeout" looks obviously right until you
  know a timeout means the socket is alive.

=== RETURN ===
The change, the retry policy and why, and each of the 7 proofs with command + verbatim output.

I'll start by reading the two files I need to understand, plus the existing test patterns.

Now I have the full picture. Writing the test first (for the RED proof):

RED captured (3 non-timeout tests already pass — those are the no-regression pins). Now the fix:

Now the `call()` eviction path:

Now `callMany()` and the shared decision helper:

Now update the two `@throws` docblocks to state the cause-aware policy:

Now let me prove the hang guard actually fires (so an unbounded ladder FAILS rather than wedges):

Final RED reproduction (temporarily swapping in the pre-fix `Client.php`, with a guaranteed restore):

## What changed

**`src/Core/MTProto/Client.php`** (only file I own) — the transport block of `call()` and `callMany()` became a **bounded ladder** instead of a single shot, and eviction became **cause-aware**:

- `Client::READ_TIMEOUT_MAX_ATTEMPTS = 2` + `Client::READ_TIMEOUT_RETRY_EVENT`
- private `shouldRetryOnCachedConnection(RuntimeException $e, int $attempt, array $context): bool` — branches on **`StreamSocket::isReadTimeout($e)`** (the shipped predicate, not a re-derived message test), plus "attempts remain" and "something is cached to retry on", and logs the retry as its own warning event so it never disappears into the terminal `rpc.failed` record.
- Non-timeout causes are untouched: EOF / hard read error / protocol failure still `close()` + evict + rethrow on the first raise. `TelegramException` still keeps the connection.
- `callMany()`'s `$bodies` is now copied instead of `unset` in place, because the retry re-enters the block and must re-send the *same* batch.

**`tests/Core/MTProto/ClientReadTimeoutEvictionTest.php`** (new, 7 tests) — all transport failures in it are raised by the **real** `StreamSocket` on real socket pairs (mute / closed / unopenable handle), with only the retry budget cut to milliseconds. Nothing hand-types a timeout message, so every assertion is a statement about the predicate, not a literal. Two doubles in-file: `ScriptedConnection` (scripted wire, counts calls/closes/seen-requests) and `ScriptedDialClient` (dial replaced, **real cache semantics kept**, so `freshConnections` counts handshakes).

## The retry policy, and why

A read timeout is re-issued **once**, unchanged, on the **same cached socket**; if it times out a second time the connection is **dropped** and the call fails. Two attempts total, because an unbounded ladder on a merely-slow DC trades a bounded failure for a silent hang, and a hung ingest process is indistinguishable from a working one — each attempt is itself bounded by `StreamSocket`'s read budget, so one `call()` costs at most two budgets plus at most one stream read timeout each, a number an operator can reason about. It deliberately mirrors the ladder `EncryptedConnection::runCall()` already uses for its `bad_server_salt` resend, so "at most two attempts, the second carrying a fresh msg_id/seq_no" is one house-wide convention. The resend is safe on this wire because the body is rebuilt from the **same** `($constructor, $args)` — every idempotency token (notably `messages.sendMessage`'s `random_id`) is unchanged, which is what makes an MTProto resend de-duplicable server-side. A **second** timeout is treated as "gone", not "slow": it evicts, so a timeout is never left cached as a poisoned connection. No reconnect is attempted *inside* the failing call — eviction is what makes the **next** call reconnect, which keeps one logical call to two wire attempts and lets the caller's own loop own the retry.

---

## Proof 1 — RED (a timeout currently evicts)

`git show HEAD:src/Core/MTProto/Client.php` swapped in temporarily (restored immediately after; verified by diff + `grep -c shouldRetryOnCachedConnection` = 4):

```
$ timeout -k 10 300 vendor/bin/phpunit --filter 'test_a_read_timeout_is_retried_on_the_same_connection_and_keeps_it_cached|test_the_retry_is_bounded_and_gives_up_after_one_resend' tests/Core/MTProto/ClientReadTimeoutEvictionTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
E.F 2 / 2 (100%)

There was 1 error:

1) ...ClientReadTimeoutEvictionTest::test_a_read_timeout_is_retried_on_the_same_connection_and_keeps_it_cached
RuntimeException: StreamSocket: read timed out after 0.01s waiting for 16 bytes — the socket is still open, the peer has not closed it
/home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/StreamSocket.php:795There was 1 failure:

1) ...ClientReadTimeoutEvictionTest::test_the_retry_is_bounded_and_gives_up_after_one_resend
exactly TWO attempts — the original plus one retry — and never a third
Failed asserting that 1 is identical to 2.

ERRORS!
Tests: 2, Assertions: 4, Errors: 1, Failures: 1.
phpunit exit=2
```

Full pre-fix run of the file: `Tests: 6, Assertions: 30, Errors: 2, Failures: 1` — and the **3 non-timeout tests already passed then**, which is itself the no-regression baseline.

## Proof 2 — GREEN (timeout keeps the connection, retries on it)

`test_a_read_timeout_is_retried_on_the_same_connection_and_keeps_it_cached` asserts: `calls === 2` (retried once), `freshConnections === 1` (no second handshake), `closes === 0` (the open socket is **not** closed), `cachedConn === $conn` (still cached), `seen === [['help.getNearestDc', []], ['help.getNearestDc', []]]` (same method+params, unchanged), exactly one `READ_TIMEOUT_RETRY_EVENT` warning with `attempt=1` / `max_attempts=2`, and **zero** `rpc.failed` records. The discriminator is pinned separately by `test_a_read_timeout_is_distinguishable_from_a_closed_peer`: the timeout message contains `still open` and no `EOF`, `isReadTimeout` is true for it and false for both the real EOF and the real hard read error.

```
$ timeout -k 10 300 vendor/bin/phpunit tests/Core/MTProto/ClientReadTimeoutEvictionTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
.......                                                             7 / 7 (100%)
Time: 00:02.147, Memory: 40.50 MB
OK (7 tests, 60 assertions)
```

## Proof 3 — No regression (a genuine EOF still evicts and reconnects)

`test_a_genuine_eof_still_evicts_and_the_next_call_reconnects`: EOF raised on the **first** read (`calls === 1` — a closed socket is never retried), `closes === 1`, cache `null`, then the **next** call dials (`freshConnections === 2`, `cachedConn === $replacement`) and answers. Same for `test_a_hard_read_error_still_evicts_without_a_retry`. The pre-existing pins still pass too: `tests/Core/Wire` (`ClientCallManyTest::test_transport_failure_evicts_cached_connection`, `ClientLiveModeTest::test_live_runtime_exception_evicts_cached_connection`) and `test_call_many_applies_the_same_cause_aware_policy`'s EOF half.

```
$ timeout -k 10 900 vendor/bin/phpunit tests/Core/Wire
OK (172 tests, 666 assertions)

$ timeout -k 10 900 vendor/bin/phpunit tests/Laravel/TeleframeClientTest.php tests/Laravel/UpdatePollerTest.php tests/Laravel/Services/TeleframeAuthServiceTest.php tests/Laravel/LiveSessionAdapterTest.php
OK (46 tests, 178 assertions)
```

## Proof 4 — The retry is bounded, and a hang FAILS

`test_the_retry_is_bounded_and_gives_up_after_one_resend` scripts `[timeout, timeout, ANSWER]` and asserts the third step is **never consumed** (`calls === 2`, `threw === true`, `is_timeout === true`, `closes === 1`, cache empty) — all inside a forked child the parent SIGKILLs at `DEADLINE_S = 15`, so it fails rather than wedges. And `test_the_deadline_fails_a_hang_instead_of_wedging_the_suite` proves the deadline itself fires: a child that loops forever is SIGKILLed, the test fails with the explicit `UNBOUNDED` message, in ~1s. Both green in the run above (the file costs 2.1s total).

## Proof 5 — Suite

```
$ timeout -k 10 900 vendor/bin/phpunit tests/Core/MTProto
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
...............................................................  63 / 185 ( 34%)
............................................................... 126 / 185 ( 68%)
...........................................................     185 / 185 (100%)
Time: 00:58.194, Memory: 48.50 MB
OK (185 tests, 5606 assertions)
phpunit exit=0
```

## Proof 6 — PHPStan

```
$ timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
 [OK] No errors
```

*(One honest caveat, and it is not mine: a later re-run of the same command is now `[ERROR] Found 2 errors`, both in `src/Schema/Mirror/MirrorFactWriter.php:201,220` — `VALUE_NOT_STORABLE_MYSQL_CODES` / `VALUE_NOT_STORABLE_SQLSTATES` unused. That file is another lane's uncommitted work, mtime `06:19:10`, ten minutes after my last edit at `06:09:32`; the full-tree run was `[OK] No errors` while the tree was in my hands, and it went red when that lane landed mid-flight. Scoped to my file it is clean:)*

```
$ timeout -k 5 300 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress src/Core/MTProto/Client.php
 [OK] No errors
```

## Proof 7 — Lint, diff, zero-regex, credential guard

```
$ php -l src/Core/MTProto/Client.php
No syntax errors detected in src/Core/MTProto/Client.php
$ php -l tests/Core/MTProto/ClientReadTimeoutEvictionTest.php
No syntax errors detected in tests/Core/MTProto/ClientReadTimeoutEvictionTest.php

$ grep -nE "preg_|regex" src/Core/MTProto/Client.php tests/Core/MTProto/ClientReadTimeoutEvictionTest.php
(no matches — exit 1)

$ git diff --stat src/Core/MTProto/Client.php
 src/Core/MTProto/Client.php | 232 +++++++++++++++++++++++++++++++++-----------
 1 file changed, 176 insertions(+), 56 deletions(-)
$ wc -l tests/Core/MTProto/ClientReadTimeoutEvictionTest.php
641 tests/Core/MTProto/ClientReadTimeoutEvictionTest.php

$ php bin/scan-credentials.php
credential-guard: PASS with 2 receipted exposure(s) still reachable — purge them (SEC-3), then delete their line from .credential-guard-baseline
credential-guard: clean (5155 files scanned (git working tree (tracked + untracked)), … history scanned (every commit reachable from all; 633 of 633 commits present, object set COMPLETE …)
exit=0
```

Not committed, not pushed, no live gate run, no `.env` read. Files touched: `src/Core/MTProto/Client.php`, `tests/Core/MTProto/ClientReadTimeoutEvictionTest.php` — nothing else. (`pint` flags `Client.php` identically on the pre-fix baseline and is in neither CI nor `composer verify`, so I left it; the new test file's only pint deltas were `new ArrayLogger()` — matching the sibling `StreamSocketReadTimeoutTest` — and the missing EOF newline, which I fixed.)
