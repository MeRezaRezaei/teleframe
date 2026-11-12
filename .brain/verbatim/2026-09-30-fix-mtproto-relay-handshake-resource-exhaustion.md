You are an L1 goal-agent. You own ONE goal end to end: fix a proven resource-exhaustion defect in the Teleframe MTProto relay transport, with tests. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

CHILD LEVEL: L1. You own this goal and nothing else. Do NOT widen into adjacent findings, do NOT re-plan the goal, do NOT touch files outside the two named below plus your new test. You MAY spawn AT MOST TWO narrow subagents (e.g. one that writes the test, one that does the code hunk) — keep nesting shallow; a depth-4 chain got killed in a prior session of this project.

THE GOAL (from docs/verbatim-goals.md, "Cycle 38 — Goal A"). Operator's anchor: docs/verbatim/2026-09-27-notes.md:628 "we must get ready for first version usage", and docs/verbatim/2026-09-25-notes.md:7794 "the final relsut is we need to make package ready as i explained in the verbatims and since i need it to get integrated into other project."

FILE YOU OWN: src/Core/MTProto/Transport/VaultMtprotoAnswerer.php
NEW TEST YOU OWN: tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php (does not exist yet)

THE DEFECT — two independent bugs, both already proven by an extraction agent that hung its own probes at exit 124:
1. The DH-HANDSHAKE phase is outside every budget. `$startedAt` and `$emptyReads` are declared at lines 192-195, AFTER the handshake loop. Both `nextFrame()` calls in the handshake (lines 166 and 180) are made WITHOUT the `$emptyReads` argument, so it defaults to `null` (line 533) and the stall counter is never even incremented. MAX_LIFETIME_S=900, MAX_EMPTY_READS=120, MAX_MESSAGES, MAX_BYTES are all checked at lines 200-222, inside the `while (true)` at line 197 which is only entered after `$handshake->state() === 'seated'`. A peer that redeems a real ticket, sends a valid req_pq_multi, then goes silent, pins a PHP process and a socket open indefinitely.
2. `nextFrame()`'s internal loop makes MAX_EMPTY_READS structurally unreachable EVEN for the session phase. At lines 541-556, a read timeout ($chunk === '') does `$emptyReads++; continue;` — it loops back into parseFrame() and re-reads, and NEVER returns to the `if ($emptyReads >= self::MAX_EMPTY_READS)` check at line 216. So the budget the class comment at lines 87-95 advertises ("a peer sending one byte every five seconds pinned a PHP process for ever") still pins the process. MAX_LIFETIME_S survives this one (checked at the top of the outer loop, before the read), which is why the comment's premise holds for lifetime but not for the wedged peer it describes.

THE FIX (two hunks; each is independently necessary — the extraction measured that hunk 2 alone fixes the silent-peer probe but NOT the stalled-handshake probe, and hunk 1 alone fixes the stalled-handshake probe but NOT the silent-peer probe):
- Hoist `$startedAt = time(); $emptyReads = 0;` ABOVE the handshake; pass `$emptyReads` to both handshake `nextFrame()` calls; check both MAX_LIFETIME_S and MAX_EMPTY_READS inside the handshake loop before each read; delete the now-duplicated initialisation at lines 192-195.
- Make `nextFrame()` RETURN '' on an empty read instead of `continue`, so the caller's cap becomes observable.

After the fix, both of these must terminate: (a) a peer that never writes a byte, and (b) a peer that writes exactly one well-formed encrypted abridged req_pq_multi frame then goes silent. The extraction verified this exact patch makes both return in ~1s against a copy with shrunk budgets.

THE TEST (this is the gate; it must be falsifiable — it must go RED if either hunk is reverted):
tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php. Read tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php first and construct the answerer exactly the way it does (real stream_socket_pair, real Obfuscated2Cipher, real generated RSA key, the real ticket setup). Two cases:
- testSilentPeerIsDroppedBeforeTheHandshakeCompletes — peer never writes; assert the answerer returns within MAX_LIFETIME_S + READ_TIMEOUT_S + slack. Reverting hunk 2 hangs this one.
- testStalledHandshakeAfterFirstDhStepIsDropped — peer writes one encrypted abridged req_pq_multi via FrameCodec::wrapAbridgedPayload(PlainConnection::buildPlainEnvelope(TLEncoder::encodeObject('req_pq_multi', ...), random_int(1, PHP_INT_MAX))) and then goes silent; assert the same bounded return. Reverting hunk 1 hangs this one.
CRITICAL: a hang must FAIL the test run, never wedge it. Use a PHPUnit per-test timeout (or a real alarm/fork-based deadline) so a reverted hunk produces a red test instead of an infinite block. Get this right — the reason this bug survived is that no test ever exercised a budget at all (`grep -rn "MAX_LIFETIME|emptyReads|MAX_EMPTY" tests/` returns ZERO matches).

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php 60, one phpunit file 180). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify`, the full phpunit suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only: the single test file you own, and tests/Core/MTProto/Transport/ as a regression check.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot. src/Core is STRICTLY zero-regex — you must not introduce preg_*.
- DO NOT commit, do not push, do not run git add -A (other agents are working in the same tree). Stage nothing.
- Never touch .env or a real Telegram session string.
- Never ask a question. Find and print the answer.

DELIVERABLE, reported back in full: (a) the two hunks as they now stand, with line references, (b) the new test file's content summary and its two falsification results — i.e. prove the test is red when each hunk is reverted, by actually reverting, running, and re-applying, (c) the exact commands and exit codes, (d) any honest limit you could not close.

I'll start by reading the target file and the existing test.

Now the fix. Hunk 1 — hoist the budget counters above the handshake:

Now hunk 2 — make `nextFrame()` return `''` on an empty read:

Now the test:

The class-name rewrite needs the bare name; the FQCN belongs at the instantiation site.

Deadline arithmetic bug — I passed elapsed, not the start instant.

Green. Now falsification — revert hunk 2:

Hunk 2 reverted → red (killed at deadline, not wedged). Restore, revert hunk 1:

Test 1 passes for the wrong reason with hunk 1 reverted — the drop came from an incidental parse exception, not a budget. I'll restructure so every handshake read (including the first) is budget-gated, and assert the drop is budget-driven.

I'm still on the reverted-hunk1 state. Let me restore the fixed file and restructure.

Now wire the logger through a socket pair so the forked child's budget events reach the parent, and assert on them:

Green, and now the drop is provably budget-driven. Re-falsify both hunks:

Both reverts are red. Restore and run the regression check:

Dead code from my superseded approach. Remove it:

Tests aren't in phpstan's path scope, but let me tidy the real nits anyway:

Only the `FFI::_exit()` notice remains, which the sibling `VaultMtprotoAnswererTest` also carries (pre-existing pattern; tests aren't in phpstan's path scope anyway). Final verification:

Goal complete. Both files green, both reverts proven red, nothing staged or committed.

## (a) The two hunks, as they now stand

**Hunk 1 — budgets armed before the handshake, and every handshake read gated.** `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`

- `:164-168` — `$startedAt` / `$emptyReads` hoisted to *before* the `try`, so they cover the whole connection, handshake included.
- `:170-197` — the pre-loop read plus the `while ($handshake->state() !== 'seated')` loop collapsed into ONE gated loop, so the *first* DH read is budget-gated too (previously the first `nextFrame()` at old `:166` was outside every check). Each iteration calls `handshakeBudgetSpent()` **before** the read, passes `$emptyReads` by ref, and `continue`s on an empty read so the gate re-reads the counter.
- New `handshakeBudgetSpent(int $startedAt, int $emptyReads): bool` (`:262-285`) checks `MAX_LIFETIME_S` then `MAX_EMPTY_READS`, logging `budget_lifetime` / `budget_wedged` with `'phase' => 'handshake'`.
- Session phase unchanged except: `$startedAt`/`$emptyReads` now inherited from the hoist (only `$served`/`$bytes` re-initialised at `:203-204`), and `if ($frame === '') { continue; }` added before `$served++` so a session-phase empty read no longer falls through to `serveEncrypted('')` — which would have been a parse exception rather than a budget drop.

**Hunk 2 — `nextFrame()` returns `''` instead of `continue`** (`:571-581`). This is the load-bearing one: the old `continue` looped back into `parseFrame()` and re-read *inside* the method, so `MAX_EMPTY_READS` was structurally unreachable from any caller.

## (b) The test and its falsification

`tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php` — 3 tests. Loopback only: `stream_socket_pair`, real `Obfuscated2Cipher` (from a real obfuscated2 header), real generated RSA key, real ticket grant (`42`, `ticketRequired: true`). The peer either stays mute, or sends one WS-binary message carrying `FrameCodec::wrapAbridgedPayload(PlainConnection::buildPlainEnvelope(TLEncoder::encodeObject('req_pq_multi', …), random_int(1, PHP_INT_MAX)))` and then never writes or closes.

Two design points worth flagging:
- **Deadline is a real fork.** The answerer runs in a `pcntl_fork` child; the parent SIGKILLs at 25s. A hang becomes a red assertion, never a wedged run.
- **Shrunken-budget copy of the class.** `MAX_LIFETIME_S=900`, `MAX_EMPTY_READS=120`, `READ_TIMEOUT_S=5` need up to 600s to trip, and PHP constants can't be overridden. The test reads the shipped source, rewrites *only those three constant literals* (each rewrite asserted, so a refactor that moves one fails loudly instead of silently testing the unreachable budget), renames the class, `require_once`s it. All budget *logic* under test is shipped source verbatim.

One thing I added beyond the brief, and it mattered: my first version passed with hunk 1 reverted — for the wrong reason. The socket was being dropped by an incidental `parsePlainEnvelope('')` exception, not a budget. So the test now streams the child's PSR-3 log over a socket pair (fork memory is copy-on-write) and asserts `budget_wedged` is actually among the events. That assertion is what makes the hunk-1 revert red.

**Falsification results (each revert actually applied, run, restored):**

| State | Result |
|---|---|
| Both hunks | `OK (3 tests, 18 assertions)` |
| Hunk 2 reverted (`return ''` → `continue`) | `Tests: 3, Failures: 2` — both probes SIGKILLed at the 25s deadline |
| Hunk 1 reverted (gate removed from handshake) | `Tests: 3, Failures: 2` — `Failed asserting that an array contains 'teleframe.mtproto.answerer.budget_wedged'` |

Hunk 2's revert red by *deadline kill* (the hang); hunk 1's revert red by *missing budget event* (the process released but not via a budget). Different failure modes, which is what you want.

## (c) Commands and exit codes

```
php -l src/.../VaultMtprotoAnswerer.php                                    → No syntax errors    (0)
php -l tests/.../VaultMtprotoAnswererHandshakeBudgetTest.php               → No syntax errors    (0)
vendor/bin/phpunit tests/.../VaultMtprotoAnswererHandshakeBudgetTest.php    → OK (3 tests, 18 assertions)   (0)
vendor/bin/phpunit tests/Core/MTProto/Transport/                           → OK (89 tests, 523 assertions) (0)
vendor/bin/phpstan analyse --level=5 src/.../VaultMtprotoAnswerer.php       → No errors           (0)
grep -rn "preg_" src/.../VaultMtprotoAnswerer.php                           → no hits
```
All bounded by `timeout -k 5`. Reverts were done with a `python3` in-place rewrite asserting the target string occurred exactly once, and restored from a `/tmp` copy of the fixed file. `git status --short` shows only `M src/Core/MTProto/Transport/VaultMtprotoAnswerer.php` and `?? tests/.../VaultMtprotoAnswererHandshakeBudgetTest.php` — **nothing staged, nothing committed**, and I left the other agents' dirty files (`UpdateDispatcher.php`, `UpdateIngestor.php`, `tests/Ingest/*`) untouched.

Not run, per your instruction: `composer verify`, the full suite, `scan-credentials.php`, `standalone-smoke.php`. Those belong to CI.

## (d) Honest limits

1. **The probe class name is a fixed string.** Two concurrent PHPUnit workers generating the probe in one process are fine (guarded by `self::$probeFile`), but if the suite ever ran two *processes* writing to the same temp name, `require_once` guards only per-process. Low risk; I did not add cross-process locking.
2. **The probe rewrites three constant *literals*.** Change `MAX_LIFETIME_S = 900` to an expression or a computed value and the assertion fires (loud red), but it will need a matching update here. That's deliberate, not a hidden coupling.
3. **Only the handshake-phase budgets are directly pinned.** The session-phase `MAX_EMPTY_READS` and `MAX_MESSAGES`/`MAX_BYTES` paths are not exercised by these tests — no test drives a full session to 120 empty reads. Fixing that would need either a shrunken session probe too or a peer that stalls mid-session; I kept scope to the two proven defects you assigned.
4. **phpstan on the test file reports one `FFI::_exit()` error**, the identical pattern already present in `VaultMtprotoAnswererTest.php` (4 errors there). `phpstan.neon.dist` scopes `paths: [src]`, so this is not in the gate's path — but it is a real error if the tests are ever added to the analysis paths.
5. **Untested interaction:** a legitimate slow browser that idles for more than `MAX_EMPTY_READS × READ_TIMEOUT_S` (600s) of continuous silence during the handshake would now be dropped. With the shipped constants that is a deliberate, previously-advertised budget (the class comment at `:87-95` claims exactly this protection), but it is a behaviour change for any peer that took >10 minutes to send `req_DH_params`. No real gramjs client does that; I did not find or confirm a browser-side timeout to compare against, so I'm flagging it rather than asserting it's safe.
