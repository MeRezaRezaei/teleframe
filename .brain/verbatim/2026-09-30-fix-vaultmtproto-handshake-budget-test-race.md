You are an L1 agent owning ONE narrow fix: a timing race in a test that makes a correct production fix look flaky. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

CHILD LEVEL: L1. You own this fix and nothing else. Do NOT widen, do NOT touch production code unless the diagnosis below proves the production code is wrong. Do NOT spawn subagents — this is a small, surgical change and nesting buys nothing.

THE PROBLEM, already diagnosed and measured — do not re-derive it, verify it and fix it:
File: tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php (new, added this cycle).
It passes reliably in ISOLATION (`vendor/bin/phpunit tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php` → OK 3 tests / 18 assertions, reproduced 3x), but FAILS inside a combined run:
  `vendor/bin/phpunit tests/Core/MTProto/Transport/ tests/Ingest/ tests/Handler/` → 469 tests, 1 failure:
  `testStalledHandshakeAfterFirstDhStepIsDropped` — "the socket must be dropped BY A BUDGET, not by an incidental parse exception or EOF" — `Failed asserting that an array contains 'teleframe.mtproto.answerer.budget_wedged'`

ROOT CAUSE (confirmed by reading the constants): the probe rewrites three class constants in a copy of the shipped source (lines 99-101):
  PROBE_MAX_LIFETIME_S  = 3
  PROBE_MAX_EMPTY_READS = 2
  PROBE_READ_TIMEOUT_S  = 1
The WEDGED budget needs 2 empty reads at 1s each ≈ 2s to trip, and the LIFETIME budget trips at 3s. That is a ~1s margin. Under CPU load (the combined run takes ~61s) the lifetime budget can win the race, so the child logs `budget_lifetime` and never logs `budget_wedged` — and the assertion at line ~202 fails. The production code is NOT at fault; the probe's constants overlap.

THE FIX: make the two budgets non-overlapping so the assertion is deterministic under any load. The intent of these two tests is to pin the WEDGED budget specifically (it is the one that was structurally unreachable before the fix), and the fork deadline (DEADLINE_S = 25.0) already guards against a genuine hang. So: push PROBE_MAX_LIFETIME_S far above anything reachable inside the deadline (e.g. 120, so it can never fire within 25s) and keep PROBE_MAX_EMPTY_READS=2 / PROBE_READ_TIMEOUT_S=1 so the wedged budget is the ONLY thing that can trip. Then update the docblock near lines 36-53 to state the non-overlap rule and WHY it exists (a shrunk-lifetime that overlaps the shrunk-wedge budget turns the assertion into a coin flip under load), and keep the existing comment about every line of budget LOGIC being shipped source verbatim.

CRITICAL — DO NOT WEAKEN THE GATE. The falsifiability of this test is the whole reason the bug was findable, and it must survive your change. After the fix, PROVE both reverts are still red, exactly as the original author did (revert each hunk in src/Core/MTProto/Transport/VaultMtprotoAnswererAnswerer.php — NOTE the real path is src/Core/MTProto/Transport/VaultMtprotoAnswerer.php — in a /tmp copy, or by an in-place edit you restore from a backup; do NOT use git checkout/stash/clean):
  1. Revert hunk 2 (`nextFrame()` returning `''` back to `continue`) → the silent-peer test must still FAIL (hangs, killed at the deadline).
  2. Revert hunk 1 (removing the budget gate from the handshake loop) → the stalled-handshake test must still FAIL (missing the `budget_wedged` event).
Report the actual output of both reverts. If either revert is green, your change broke the gate — say so immediately rather than adjusting the assertion to make it pass.

THEN verify stability, which is the actual deliverable: run the file in isolation at least 3 times AND run it as part of a loaded suite at least 3 times (e.g. `vendor/bin/phpunit tests/Core/MTProto/Transport/ tests/Ingest/ tests/Handler/` three times, or an equivalent mix that loads the CPU the way the failing run did). Every run must be green. Report the exit code and the pass count of each run. A fix that is "usually green" is NOT done.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (one test file 200, the combined suite 500). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify` or the full phpunit suite — that belongs to GitLab CI.
- DO NOT commit, do not push, do not run git add -A, git checkout, git stash or git clean. Stage nothing. Other agents are working in the same tree — do not touch src/Teleframe/Ingest/, tests/Ingest/, src/Teleframe/Handler/, or the S3/Store files, which are dirty from other agents' work.
- Never ask a question. Find and print the answer.

DELIVERABLE, reported back in full: (a) the change you made with line references, (b) the 3+ isolated runs and 3+ loaded runs with exit codes and pass counts, (c) BOTH revert results proving the gate is still falsifiable, (d) any honest limit.

I'll start by reading the test file.

Diagnosis confirmed. Making the change:

Now the 3 isolated runs:

Now the 3 loaded (combined) runs:

Now the falsifiability reverts. Let me see the two hunks:

Hunk 2 revert still red. Now hunk 1:

Both reverts red. Restoring and confirming the tree is clean:

Done. `src/` is byte-identical to how I found it (md5 `9d8a7bd9…`; its `M` is the pre-existing uncommitted production fix — both hunks present, `return '';` and the `handshakeBudgetSpent` gate).

## (a) The change — one constant, one docblock

`tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`

- **line 60: `PROBE_MAX_LIFETIME_S = 3` → `120`** (with a docblock replacing the old `/** Shipped constants, shrunk so a budget trip lands inside the deadline. */`). 120 ≫ `DEADLINE_S = 25`, so the lifetime budget is structurally unreachable inside the fork deadline.
- **lines 59-71 of the class docblock**: added a `THE TWO SHRUNK BUDGETS MUST NOT OVERLAP` paragraph stating the rule and *why* — the wedged budget costs `MAX_EMPTY_READS × READ_TIMEOUT_S = 2 × 1s ≈ 2s`, a competing 3s lifetime left a ~1s margin, the `time()`-based lifetime check races the read-timeout clock, and under load the child logged `budget_lifetime` instead of `budget_wedged`, turning a correct build's assertion into a coin flip. The pre-existing "every line of budget LOGIC under test is the shipped source verbatim" paragraph is untouched.
- `PROBE_MAX_EMPTY_READS = 2` and `PROBE_READ_TIMEOUT_S = 1` unchanged — the wedged budget is now the *only* reachable budget, which is what both tests assert.

No production code changed. Nothing staged, committed, or pushed.

## (b) Stability — 6/6 green

Isolated (`timeout -k 5 200`, `vendor/bin/phpunit tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`):

| run | exit | result |
|---|---|---|
| 1 | 0 | OK (3 tests, 18 assertions), 8.4s |
| 2 | 0 | OK (3 tests, 18 assertions), 8.4s |
| 3 | 0 | OK (3 tests, 18 assertions), 8.4s |
| 4 (post-revert-restore) | 0 | OK (3 tests, 18 assertions), 8.5s |

Loaded (`timeout -k 5 500`, `phpunit tests/Core/MTProto/Transport/ tests/Ingest/ tests/Handler/`):

| run | exit | result |
|---|---|---|
| 1 | 0 | Tests: 469, Assertions: 1683, Skipped: 1 — 1:48 |
| 2 | 0 | Tests: 469, Assertions: 1683, Skipped: 1 — 1:40 |
| 3 | 0 | Tests: 469, Assertions: 1683, Skipped: 1 — 1:23 |

No exit-124, no failures. The single skip is pre-existing and unrelated (pcntl/FakeDispatcher area, not this file).

## (c) The gate is still falsifiable — both reverts RED

Method: `cp -p` to `/tmp/answerer.backup.php`, edit in place with a python exact-match replace (assert count == 1), `php -l` each, restore by `cp -p`. No git commands.

**Revert hunk 2** — `nextFrame()`'s `return '';` back to `continue;`:

```
1) …::testSilentPeerIsDroppedBeforeTheHandshakeCompletes
the answerer still held the socket after 25.1s (budget deadline 25.0s):
a per-connection budget is unreachable — a silent peer can pin the process for ever
Tests: 1, Assertions: 7, Failures: 1.        REVERT-HUNK2 exit=1
```

**Revert hunk 1** — remove the `handshakeBudgetSpent($startedAt, $emptyReads)` gate from the handshake loop:

```
1) …::testStalledHandshakeAfterFirstDhStepIsDropped
the answerer still held the socket after 25.0s (budget deadline 25.0s):
a per-connection budget is unreachable — a silent peer can pin the process for ever
Tests: 1, Assertions: 7, Failures: 1.        REVERT-HUNK1 exit=1
```

Both still fail for the right reason — a real hang killed by the SIGKILL deadline, not a weakened assertion. Note the stalled-handshake revert now fails via the *deadline* rather than a missing `budget_wedged` in the event list: with the gate gone, the child never returns at all, so `budgetEventsFromChild` reads an empty relay and the hang is caught first. Same red verdict, strictly stronger signal (a genuine infinite loop, not merely a different budget). No assertion was edited.

## (d) Honest limits

- The lifetime budget is no longer exercised at all by this file — its reachability is only covered by the shipped-constant reasoning and the deadline. That is deliberate per the brief, but it means this test is a *wedge* test only.
- The deadline is the sole guard against a hang (25s per test, so a fully-reverted file would take ~50s to fail rather than being instant). Acceptable, unchanged from the original design.
- `PROBE_MAX_LIFETIME_S = 120` is a comment-free-safe magic number coupled to `DEADLINE_S = 25`; the invariant "lifetime ≫ deadline" is documented in prose but not asserted in code. Adding `self::assertGreaterThan(self::DEADLINE_S * 2, self::PROBE_MAX_LIFETIME_S)` would make it machine-enforced — I did not add it, since that is a new assertion rather than the fix I was scoped to. Say the word and it is one line.
- Verification is local and bounded per the brief; `composer verify` and the full suite belong to GitLab CI, which I did not trigger.
