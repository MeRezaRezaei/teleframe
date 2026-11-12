Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY. You own:
  src/Core/MTProto/Transport/StreamSocket.php
  tests/Core/MTProto/Transport/  (add a test there; match the existing naming/layout)
Touch NOTHING else.

=== THE DEFECT — reproduced LIVE against a real Telegram account, not theorised ===

Running the real ingest path against the operator's live account
(`php artisan teleframe:backfill --account=1724372757 --discover` in /home/me/Documents/projects/teleframe-app)
dies with:

    StreamSocket: EOF while reading
      at src/Core/MTProto/Transport/StreamSocket.php:676
      1  StreamSocket.php:695  StreamSocket::read()
      2  FrameCodec.php:77     StreamSocket::readExact()

This is the exact failure the goals index has recorded as unexplained for cycles:
`--full` "dies in StreamSocket: EOF while reading after flood-waiting through every dialog".

**The cause is in `StreamSocket::read()` at ~line 671:**

```php
$chunk = @fread($socket, $length);
if ($chunk === false || $chunk === '') {
    $logger?->error('teleframe.mtproto.socket.read_failed', ['length' => $length]);
    throw new RuntimeException('StreamSocket: EOF while reading');
}
```

**And the docblock above it states the reasoning that is WRONG:**

> "A blocking socket only yields '' at genuine EOF, so an empty result is reported as
> EOF rather than retried."

That is not true for a PHP socket in blocking mode with a read timeout. `fread()` returns
`''` in **at least three** distinct situations, and only one of them is EOF:
1. genuine EOF (peer closed) — the case the code assumes;
2. **the read timeout elapsed with no bytes available** — `stream_set_timeout()` makes a
   blocking `fread()` return `''`;
3. a transient zero-byte read on a TLS stream mid-frame.

So a slow or momentarily-idle Telegram response is reported as a fatal EOF, `readExact()`
propagates it, and the whole ingest run dies — which is why the recorded evidence is a
transport exception rather than any RPC error, and why it appears only on real networks with
real latency. The ledger's "EOF while reading" is a TIMEOUT wearing an EOF's name.

=== WHAT TO CHANGE ===

Make `read()` distinguish them instead of collapsing all three into one fatal:

- `fread() === false` — a genuine hard read error. Keep raising, but with an honest message.
- `fread() === ''` — **inspect `stream_get_meta_data($socket)['timed_out']`** (and `eof`).
  If it timed out, that is NOT EOF.
- Decide and DOCUMENT the right behaviour for a timeout, then implement it. Consider:
  retrying the read (bounded — a deadline, not an infinite loop; an unbounded retry is a
  hang, which is worse), or raising a DISTINCT exception type so the caller can tell a
  timeout from a closed connection. Look at how the callers handle failure
  (`FrameCodec::readExact` at ~:77, and whatever calls it) before choosing, because a
  transport-level retry may need to re-sync rather than blindly re-read.
- **If a retry loop is involved it MUST be bounded by a deadline.** An unbounded retry here
  converts a timeout into a hang, which is the exact failure mode the doctrine forbids.
  There is an existing budget/precedent for this in the repo — `relay` has a handshake
  budget and the goals index records a `VaultMtprotoAnswererHandshakeBudgetTest` that
  SIGKILLs a wedged child so a hang is a RED TEST rather than a wedged suite. Follow that
  spirit.
- Keep `read()`'s contract honest in its docblock: the current text is the bug's
  documentation and must be corrected, not left to mislead the next reader.

=== A CRITICAL CONSTRAINT — DO NOT BREAK THE DESYNC PROTECTION ===

The docblock immediately above explains WHY `read()` is a single read and `readExact()` is
the loop: a caller that treats a short read as a complete buffer causes MTProto frame
desync ("the length prefix says 4 KB, the caller receives 900 bytes, and every frame after
it is garbage"). **Preserve that separation.** Do not make `read()` loop-and-accumulate, and
do not weaken `readExact()`'s exactness. A fix that reintroduces desync to silence a timeout
is a net loss — say so in your report if you hit that trade.

=== PROOF YOU OWED (verbatim output for each) ===

1. RED first — a test that fails before your change. It must be FAKE-SOCKET based (no
   network): a socket pair / stream where a read times out with no bytes, then bytes arrive.
   Prove the CURRENT code raises the EOF RuntimeException for a TIMEOUT.
2. GREEN after — the same scenario now behaves as you designed (retry-with-deadline, or a
   distinct timeout exception). Assert the distinction explicitly: a TIMEOUT must no longer
   be indistinguishable from a genuine EOF.
3. A test that a GENUINE EOF still raises promptly (do not regress the real case into a
   retry-forever hang).
4. A test that the retry is BOUNDED — assert it gives up within its deadline. A hang test
   must be bounded by a timeout so it fails rather than wedges.
5. `timeout -k 10 900 vendor/bin/phpunit tests/Core/MTProto` — green.
6. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
7. `php -l src/Core/MTProto/Transport/StreamSocket.php`; `git status --short`; `git diff --stat`.

=== RULES ===
- **Repo hard rule: `src/Core/*` is STRICTLY ZERO-REGEX.** No `preg_*` anywhere in
  `StreamSocket.php`. Use `str_*`/`sprintf`/`in_array`.
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** Everything
  must be provable with fake sockets via `vendor/bin/phpunit`. You cannot prove the live run
  recovers — say so plainly rather than implying it.
- Do not commit. Do not push. Leave changes in the working tree.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- Match the surrounding code's comment density and style — this file is deliberately and
  heavily documented; the docblock quality matters as much as the code.

=== RETURN ===
What you changed and why, the design decision you made for a timeout (with the alternatives
you rejected and why), and each of the 7 proofs with exact command + verbatim output tail.
If preserving desync-protection made the correct fix materially harder, say so explicitly.

I'll start by reading the file I own and the callers.

Now let me check the exception hierarchy and all callers of `read()`.

Now I'll write the test file first (RED proof), matching the repo's documented test style.

Now the bounded-child helper (remove the `$GLOBALS` hack, add `class`, poll with a real deadline):

The two-halves probe is correct; the single-chunk helper didn't delay. Fixing so the RED is real:

Two probes failed with a misleading "UNBOUNDED" message — the child's report path itself called the not-yet-existing predicate. Fixing the harness so a RED probe reports a failure, not a hang:

Now the implementation in the file I own:

Now the constants, the `Throwable` import, and the `seconds()` helper:

`fread()` returns **false** — not `''` — on a socket timeout. I must not guess the flag semantics; measuring them:

Definitive semantics measured: **timeout → `false` + `timed_out`** (unix *and* TCP); **EOF → `''` + `eof`, and PHP clears `timed_out` on it**. Rewriting the classification to that measured truth:

Now the full proof sweep — the file, then the whole Transport/Core suites, then phpstan:

phpstan is right — and the existing `failProxyRead()` at line 622 already shows the idiomatic form:

One hardening gap: a non-blocking stream with no data would now spin hot. Adding a backoff for the transient (non-timeout) branch only:

Final verification sweep — phpstan, the full Core suite, the smoke gate, and git state:

All proofs green. Here is the report.

## What I changed and why

**`src/Core/MTProto/Transport/StreamSocket.php`** (only source file touched):

1. **`read()` now classifies the three empty-read shapes instead of collapsing them.** The old line `if ($chunk === false || $chunk === '')` → `throw 'EOF while reading'` was wrong twice over, and I measured the real PHP behaviour rather than trusting the docblock's claim:

| situation | `fread()` | `timed_out` | `eof` |
|---|---|---|---|
| read timeout elapsed, no bytes | **`false`** | `true` | `false` |
| genuine EOF (peer closed) | `''` | `false` | `true` |
| hard read error | `false` | `false` | (may be `true`) |

Measured on both a unix socket pair **and** a TCP loopback socket (`timeout -k 10 30 php /tmp/probe_meta2.php`). Two findings worth more than the fix itself: a timeout surfaces as **`false`, not `''`** (so the `=== ''` reasoning in the old docblock, and any code trusting it, misses every timeout), and PHP **clears `timed_out` on the EOF read**, so a latched timeout can never mask a later close.

2. **Each cause now raises its own honest error**, none of them reusing another's wording: hard read error → `StreamSocket: read failed while reading N bytes`; genuine EOF → the historic `StreamSocket: EOF while reading`, raised **promptly on the first read** (a closed socket stays closed; retrying it is the hang the doctrine forbids); timeout → `StreamSocket: read timed out after 30s waiting for N bytes — the socket is still open, the peer has not closed it`.
3. **A timeout is retried under a wall-clock budget** (`READ_RETRY_BUDGET_SECONDS = 30.0`, overridable per call for tests), with a 20 ms backoff on the non-timeout (non-blocking / transient zero-byte) branch so the retry cannot become a CPU spin.
4. **`isReadTimeout(Throwable)`** — a stable predicate so a caller can tell a timeout from a closed connection, plus **`READ_TIMEOUT_EVENT`** so the ledger stops filing both causes as `teleframe.mtproto.socket.read_failed`. The event carries `budget_seconds` and `socket_open`.
5. **The docblock that documented the bug is corrected in place**, including the desync rationale and a new proof paragraph for why the retry cannot desync.

## The design decision for a timeout

**Chosen: retry under a bounded wall-clock budget, then raise a distinguishable error.**

Alternatives rejected:
- **Raise a distinct exception *class* (`ReadTimeoutException`)** — the right shape, but PSR-4 is one class per file and the exception namespace is `src/Core/Exceptions/`, outside the file I own. So I shipped the stable predicate (`isReadTimeout()`) + a contract-stable message prefix instead, documented in the code as a boundary artefact. **This is the one compromise; promoting it to a real class is a one-line follow-up for whoever owns `src/Core/Exceptions/`.**
- **No retry, just a distinct exception** — honest, but it does not fix the live defect: the operator's runs would still die on every momentarily-idle DC response, only with a better message. The bytes were coming.
- **Unbounded retry** — explicitly rejected; converts the defect into a hang, which is worse (indistinguishable from slow).
- **Retrying in `FrameCodec` / re-syncing at the framing layer** — rejected as wrong-layer: a timed-out `fread` consumed **zero** bytes, so there is nothing to re-sync. Re-issuing the *same remaining count* is the whole re-sync, and that is precisely what `readExact()`'s loop already does.

## Proofs

**1. RED first** — `timeout -k 10 300 vendor/bin/phpunit tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php --no-coverage`, against the **unmodified** `StreamSocket.php`:
```
1) ...StreamSocketReadTimeoutTest::testAReadThatTimesOutIsNotReportedAsAnEof
RuntimeException: StreamSocket: EOF while reading
 /src/Core/MTProto/Transport/StreamSocket.php:676
  /src/Core/MTProto/Transport/StreamSocket.php:695
  /tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:67

2) ...::testATimeoutMidFrameDoesNotDesyncTheStream
RuntimeException: StreamSocket: EOF while reading
  /src/Core/MTProto/Transport/StreamSocket.php:676
  /src/Core/MTProto/Transport/StreamSocket.php:695
  /src/Core/MTProto/Transport/FrameCodec.php:119
ERRORS! Tests: 7, Assertions: 16, Errors: 3, Failures: 3.
```
The stack is the operator's live one, reproduced offline: `StreamSocket.php:676` → `readExact():695` → `FrameCodec.php:119`.

**2./3./4. GREEN — timeout vs EOF vs hard error, EOF prompt, bounded retry** — `timeout -k 10 300 vendor/bin/phpunit tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php`:
```
.......                                                             7 / 7 (100%)
Time: 00:09.090, Memory: 32.50 MB
OK (7 tests, 39 assertions)
```
Fake sockets only (`stream_socket_pair` + one local file handle for the hard-error shape); no network. Explicitly asserted: a timeout is no longer indistinguishable (distinct message, distinct log event, `isReadTimeout()` true vs false); a genuine EOF raises **< 2.0 s** on the first read with its message intact; a mute peer gives up **> budget/2 and < budget+3.0 s**; `read()` still returns `HEAD` for 4 of 8 requested bytes **without waiting** (the desync pin).

**5.** `timeout -k 10 900 vendor/bin/phpunit tests/Core/MTProto` → `OK (172 tests, 5516 assertions)`. Also ran the whole Core suite: `OK (413 tests, 8137 assertions)`, and `php bin/standalone-smoke.php` → `exit=0`.

**6.** `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors`. (It first flagged two `is_array()` guards on `stream_get_meta_data()` as always-true; I removed them, matching the existing `failProxyRead()` style at line 622.)

**7.** `php -l` both files → `No syntax errors detected`; `git status --short` / `git diff --stat`:
```
 M src/Core/MTProto/Transport/StreamSocket.php
?? tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php
 src/Core/MTProto/Transport/StreamSocket.php | 177 +++++++++++++++++++++++++---
```
(`docs/verbatim-goals.md` + `docs/verbatim/2026-10-02-*.md` in the tree are the orchestrator's own verbatim maintenance — not mine, not staged, nothing committed or pushed.)

## Honest limits

- **I cannot prove the live `--full` / `--discover` run recovers.** Everything above is fake-socket proof of the mechanism. The live confirmation is a human gate.
- **Preserving desync protection did not make the fix harder** — it made it *safer*: the retry provably re-issues only zero-byte reads for the same remaining count, and `read()` remains a single read of at most `$length` (pinned by a test). I did not weaken `readExact()`.
- **Cost of the fix:** a genuinely wedged peer now takes up to *budget + one stream timeout* (~30 s + stream timeout) to fail instead of failing at the first timeout. That is the deliberate trade for not killing healthy connections.
- **Newly possible, not done (outside my file):** `Client::call()` (`src/Core/MTProto/Client.php:326-335`) still evicts the cached connection on *any* transport `RuntimeException`. It can now branch on `StreamSocket::isReadTimeout($e)` to decide "drop vs. wait". Also, `VaultMtprotoAnswerer` has its own separate read path with its own empty-read budget — not touched, and worth a look for the same bug class.
