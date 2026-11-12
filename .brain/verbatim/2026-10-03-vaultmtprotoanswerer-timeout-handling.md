Child level L2. Repo /home/me/Documents/projects/teleframe. **YOU MAY SPAWN SUB-AGENTS (depth 3 max). Each child owns a DISJOINT file and WRITES EARLY.**

You own ONE file:
  src/Teleframe/Vault/VaultMtprotoAnswerer.php   (locate it — it is the relay-side MTProto answerer)
plus a test under `tests/Teleframe/` or `tests/Core/`.
Touch NOTHING else — 6 lanes running concurrently.

=== THE DEFECT CLASS — a sibling had it, and it is almost certainly here too ===

Yesterday's live run against the operator's real Telegram account died with:

    StreamSocket: EOF while reading
      at src/Core/MTProto/Transport/StreamSocket.php:676
      1 StreamSocket::read()  2 FrameCodec::readExact()

The cause: `StreamSocket::read()` treated `fread() === ''` as EOF, but on a blocking socket
with `stream_set_timeout()` that is ALSO what a read timeout returns. **Measured truth:**

    situation                      fread()   timed_out   eof
    read timeout elapsed           false     true        false
    genuine EOF (peer closed)      ''        false       true

So an ordinary slow response was reported as a fatal EOF and killed the run. That is FIXED in
`StreamSocket` (it now classifies all three, retries a timeout under a bounded 30s budget, and
exposes `StreamSocket::isReadTimeout()` + `READ_TIMEOUT_EVENT`).

**The lane that fixed it reported, unprompted:**

> `VaultMtprotoAnswerer` has its own separate read path with its own empty-read budget — not
> touched, and **worth a look for the same bug class**.

Your job is to establish whether it has the same defect, and if so fix it.

=== WHAT TO DO ===

1. **Read the file and find its read path.** Determine HOW it reads: does it call
   `StreamSocket::read()`/`readExact()` (then it inherits the fix and your job is to verify
   that, and to check its own budget/timeout handling), or does it call `fread()` itself (then
   it has the same defect independently)?

2. **If it has its own empty-read handling, check it against the same three-way truth above.**
   Report which of the three cases it conflates, with `file:line`.

3. **If it does NOT have the defect, PROVE it** — a test that a timeout on this path is
   handled correctly (or a clear statement that it delegates to `StreamSocket` and inherits it).
   "No defect found" is a legitimate and valuable result; do not manufacture a change.

4. **Also check its budget.** The fixed `StreamSocket` uses `READ_RETRY_BUDGET_SECONDS = 30.0`.
   If this path has its own, make sure it is BOUNDED — an unbounded retry converts a timeout
   into a hang, which is worse than the original defect.

**Also note the relay context:** this class runs inside `VaultMtprotoAnswerer`, spawned per
request in the relay. There is an existing `VaultMtprotoAnswererHandshakeBudgetTest` that
SIGKILLs a wedged child so a hang is a RED TEST rather than a wedged suite — follow that
pattern for any hang assertion you write.

=== PROOF YOU OWED (verbatim output each) ===

1. **Your finding**, stated first: does the defect exist here? With `file:line` evidence.
2. If it exists: **RED** then **GREEN**, using the same fake-socket approach as
   `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php` (read it first — it shows
   exactly how to simulate a timed-out read deterministically, via `stream_socket_pair` +
   `stream_set_timeout`). Do NOT use a real network or a sleep-based flake.
3. If it does not exist: show the delegation/handling that makes it safe.
4. Its budget is bounded (or the inherited one is).
5. `timeout -k 10 900 vendor/bin/phpunit tests/Teleframe tests/Core/MTProto` — green.
6. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
7. `php -l`; `git diff --stat`.

=== RULES ===
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** Fake sockets only.
- **Zero-regex: `src/Core/*` and `src/Teleframe/*` are BOTH strictly zero-`preg_*`.**
- Do not commit. Do not push. Working tree only.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- Hangs must be BOUNDED — a hang test that wedges is worse than no test.

=== RETURN ===
Lead with the yes/no finding and the evidence. Then the change (or the proof there was none),
and each proof with exact command + verbatim output tail.

I'll start by locating and reading the file.

Found it at `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`. It reads via `$link->readPlain()` — let me trace that.

`readWire()` uses `stream_select()` + `fread()`, not `StreamSocket::read()`. Let me verify no `stream_set_timeout` is applied to that client socket, and study the existing test patterns.

No `stream_set_timeout` is ever applied to this socket. Let me read the existing test harnesses to build my proof.

Now let me check the cipher helpers available for decrypting the answerer's reply.

Finding is clear. Writing the proof test now.

The answerer **did** answer — my assertion was wrong (TL binary ctor id, not the string `resPQ`). Fixing to decode properly.

Now let me add the `DEADLINE_S` guard so the constant is load-bearing rather than decorative.

Green. Now proving the tests actually discriminate — temporarily injecting the exact bug class into the file I own, then reverting.

RED confirmed — with the defect injected the answerer tears the session down at the first idle window and the peer's write fails. Reverting.

Revert confirmed clean (`VaultMtprotoAnswerer.php` absent from the diff; the other two entries belong to sibling lanes). Now the required gates.

Failures are in `ClientReadTimeoutEvictionTest` (the sibling lane's area). Checking whether they're independent of my file.

`src/Core/MTProto/Client.php` is **modified** and `ClientReadTimeoutEvictionTest.php` is **untracked** — a sibling lane is editing that right now. Confirming the flakiness and isolating my lane.

Full run is now green (the sibling landed their fix mid-flight). Capturing verbatim output and running phpstan.

A different, pre-existing test failed this time (`VaultMtprotoAnswererTest` — not my file). Isolating whether my file causes it.

Green. Now phpstan.

## FINDING: **NO — the defect does not exist on this path.** No `src/` change was made, and none should be.

### Evidence

The answerer's read path is `nextFrame()` → `WebSocketObfuscated2Link::readPlain()` → `WebSocketObfuscated2Link::readWire()`:

- `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:596` — `$chunk = $link->readPlain(self::READ_TIMEOUT_S);`
- `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:597-599` — `null` ⇒ return (teardown); `:600-612` — `''` ⇒ `$emptyReads++`, return `''` (caller retries)

`readWire()` never calls `StreamSocket::read()`, and **never calls `stream_set_timeout()`**:

- `WebSocketObfuscated2Link.php:206` — `@stream_select($read, $write, $except, $timeoutSec, 0)`
- `WebSocketObfuscated2Link.php:207-209` — `ready === false || ready === 0` ⇒ `return ''` (**timeout**)
- `WebSocketObfuscated2Link.php:211-214` — `fread() === false || ''` ⇒ `return null` (**EOF**)

`fread()` is only reached *after* select says readable, and the link arms blocking mode only (`:69`) — so a `fread()` on that socket **cannot time out** and cannot produce the ambiguous empty shape. Its three outcomes map 1:1 onto the sibling's measured three cases; the timeout is a distinct **return value** (`''`), not a distinct exception. The reason the lane's report said "worth a look" — it has its own budget — is true; the defect class is not.

### Proof it's safe (new test, fake sockets only)

`tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php` — 6 tests, 30 assertions. No `src/` hunk was manufactured.

**RED** — I injected the exact bug class into `nextFrame()` (the file I own), ran the probe, reverted:
```
1) ...test_the_answerer_serves_a_request_that_arrives_after_a_timed_out_window
peer write failed at offset 0
/home/me/Documents/projects/teleframe/tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php:507
Tests: 1, Assertions: 2, Failures: 1.
```
Conflating `''` with EOF makes the answerer tear the session down at the first idle window and close the socket — the sibling defect verbatim. `git status` after revert confirms `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php` is **not** modified.

**GREEN**
```
$ timeout -k 10 300 vendor/bin/phpunit tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php
...... 6 / 6 (100%)
OK (6 tests, 30 assertions)
```
The load-bearing one drives the **real shipped class** (no shrunk copy): a ticketed peer stays mute 6s — past one full 5s `READ_TIMEOUT_S` — then sends `req_pq_multi`; the answerer must still answer `resPQ`. Ran in a forked child, SIGKILLed at `DEADLINE_S`, so a hang is red, never a wedge.

### Budget is boundedIts own, not inherited (`READ_RETRY_BUDGET_SECONDS` is irrelevant here): `MAX_EMPTY_READS=120` × `READ_TIMEOUT_S=5` = **600s**, and `test_the_empty_read_budget_is_bounded` asserts via reflection that it is finite, positive, and `<= MAX_LIFETIME_S (900)` — so the idle path is always capped. Reachability of both budgets is already pinned by `VaultMtprotoAnswererHandshakeBudgetTest`. Also asserted: no `stream_set_timeout` in the link, and `stream_select` present.

### Gates

```
$ timeout -k 10 900 vendor/bin/phpunit tests/Teleframe tests/Core/MTProto
Time: 01:15.107, Memory: 69.00 MB
OK, but some tests were skipped!
Tests: 247, Assertions: 5844, Skipped: 2.

$ timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
 [OK] No errors

$ php -l tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php
No syntax errors detected
$ php -l src/Core/MTProto/Transport/VaultMtprotoAnswerer.php
No syntax errors detected

$ git status --short   # my only change
?? tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php
```
(`Client.php`, `MirrorFactWriter.php`, `BackfillCommand.php`, the migration and `tests/Ingest/*` are sibling lanes', in flight — untouched by me.)

**Two honest caveats from the run, both not mine:** the suite failed twice mid-flight on `ClientReadTimeoutEvictionTest` while the owning lane had `src/Core/MTProto/Client.php` modified and its test untracked — it passed alone3/3 and went green in the final run; and `VaultMtprotoAnswererTest::test_dispatch_generation_bump_...` flaked once under 6-lane load (passes 3/3 alone, 2/2 alongside my file) — the repo's own docs warn about that `time()`-based race under load. Not committed, not pushed.
