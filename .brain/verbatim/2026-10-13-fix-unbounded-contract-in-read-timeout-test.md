FINISH + VERIFY lane. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

A previous lane was interrupted by a prompt rejection. Its edit is ON DISK, UNCOMMITTED, and its diagnosis was correct. DO NOT START OVER — read the diff, then finish and PROVE the job.

YOUR EXCLUSIVE FILE: `tests/Core/MTProto/ClientReadTimeoutEvictionTest.php`. Touch NOTHING else — sibling lanes own `.github/workflows/verify-php.yml`, `bin/generate-relation-graph.php`, `tests/Schema/**`, `docs/schema/**`.

THE DEFECT, for your own understanding (verify it, do not take it on trust):
CI failed with:
```
1) MeRezaRezaei\Teleframe\Core\Tests\MTProto\ClientReadTimeoutEvictionTest::test_the_deadline_fails_a_hang_instead_of_wedging_the_suite
Failed asserting that 'pcntl_fork required to bound the probe with a real deadline' contains "UNBOUNDED".
```
CI's image installs only `bcmath gmp zip pdo_pgsql sockets intl` — no `pcntl`. The harness's `inBoundedChild()` reported its own inability to bind in prose only, never using the canonical `UNBOUNDED` token its own overrun branch uses, so the test asserting that contract failed. The test was right; the harness's message was wrong.

THE RESIDUE ON DISK:
- `inBoundedChild()` now calls `self::fail('UNBOUNDED: pcntl_fork is required … this host cannot enforce a deadline, so the probe is UNBOUNDED')`.
- `test_the_retry_is_bounded_and_gives_up_after_one_resend()` gained a `markTestSkipped` when `pcntl_fork` is absent, with a comment explaining the bound is unverifiable there.
- Docblock updates, plus one cosmetic `new ArrayLogger()` → `new ArrayLogger`.

WHAT TO DO:
1. Read the whole test file and the diff. Then JUDGE THE RESIDUE HONESTLY — and this is the part that matters:
   - **Is the skip acceptable?** On a pcntl-less host that second test genuinely cannot run its forked-child probe. A skip with a named reason is defensible THERE. But a skipped gate is indistinguishable from a green one in the CI rollup, which is the failure mode this repository exists to prevent. Consider whether that second test can instead be made to assert the honest UNBOUNDED contract on such a host, the way the first one now does — a real guarantee rather than a skip. Say which you chose and why. **If you keep the skip, say so explicitly and name what coverage CI loses.**
   - **Is the first test's new pass vacuous on a pcntl-less host?** It now passes because the harness self-fails with the right token. That is a real assertion about the harness's honesty, but it does NOT prove the deadline kills a hang on such a host — and on the CI runner that is the host that matters. State plainly what CI now proves and what it does not.
2. **PROVE BOTH HOST CLASSES.** `php -m | grep -i pcntl` and `php -r 'var_dump(function_exists("pcntl_fork"));'` locally, then:
   - pcntl PRESENT: `timeout -k 5 300 vendor/bin/phpunit --colors=never --no-coverage tests/Core/MTProto/ClientReadTimeoutEvictionTest.php`
   - pcntl ABSENT: simulate it. Do NOT uninstall anything globally. Use a php.ini that omits pcntl, e.g. run with `PHP_INI_SCAN_DIR` pointing at a dir containing only the ini files you need, or `php -n -d extension=... ` carefully — verify your simulation ACTUALLY removes pcntl before trusting its result (`php -r 'var_dump(function_exists("pcntl_fork"));'` under the SAME invocation must print false). Then run the test file under it and report exactly what passes, what skips, and what fails.
3. If the second test CAN be converted from skip to a real assertion on a pcntl-less host, do it — and make sure it still exercises the fork path when pcntl IS present. Prove both directions.
4. **NEGATIVE PROOF.** Revert the `UNBOUNDED` token in the harness's message and confirm `test_the_deadline_fails_a_hang_instead_of_wedging_the_suite` goes RED on a pcntl-less host. A gate never observed failing is not a gate. Restore afterwards and confirm green.

VERIFY, quoting real output:
- both host classes, with the pcntl-presence check printed alongside each
- the negative test
- `timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress tests/Core/MTProto/ClientReadTimeoutEvictionTest.php`
- `git status --short` — must show ONLY your file plus the sibling lanes' files.

HARD RULES: **Zero regex is absolute in `src/Core`** — never write `preg_*`. One test class per file; edit in place. Never hand-edit @generated artifacts. Every command needs `timeout -k 5 <secs>`. Do NOT commit and do NOT push.

Return: your verdict on the residue; whether the skip survived and why; exactly what CI now proves and does not prove; both host-class runs; the negative test; per-command exit code + last 3 lines.

I'll start by reading the residue on disk.

Residue read. Now the whole file.

Now the key question for the skip: does the probe actually wedge inline if the bound were reverted? Let me read `Client`'s retry loop.

Now I have what I need to judge. The retry loop exits on any non-timeout `RuntimeException`, and `ScriptedConnection::nextStep()` raises once the script is exhausted — so an unbounded ladder would **terminate**, not wedge. Let me confirm that structurally before changing anything.

Confirmed: `shouldRetryOnCachedConnection()` returns false for a non-timeout, and the scripted connection raises once exhausted. So the wedge premise behind the skip is false — the skip is costing real coverage. Converting it.

Now the harness: split the strict fork-only runner from the degrading one.

Now update the two docblocks to describe the degradation honestly.

Now build the pcntl-less simulation and verify it actually removes pcntl before trusting it.

pcntl is compiled statically into this build (no conf.d entry), so scan-dir can't remove it. `disable_functions` does remove the function entirely — let me verify that actually flips `function_exists`.

Simulation verified: `pcntl_fork` genuinely absent, everything else intact. Now **Host A — pcntl PRESENT**.

Host A green, zero skips. Now **Host B — pcntl ABSENT (simulated)**.

Host B is green with the **same 60 assertions** as Host A — no coverage lost. Now let me prove the judgment that made this safe: that an unbounded ladder terminates inline rather than wedging. Isolated worktree so sibling lanes are untouched.

Isolated copy confirmed (`/tmp/tf-wedge/src/...`). Now the decisive experiment: revert the bound in the copy and run the **inline** path with no pcntl.

Definitive: with the bound **reverted** and no pcntl, the inline path fails in **0.471s** — no wedge, no exit 124. The skip would have hidden this. Same check with pcntl present:

Both host classes catch a reverted bound. Now the **negative proof**: strip the `UNBOUNDED` token back out and confirm the deadline test goes red on a pcntl-less host.

The gate fires with the **exact original CI failure**. Restoring and confirming green:

Green again. Now the remaining gates — phpstan, the pcntl-present re-run, and repo state.

PHPStan exits 1. I must determine whether those 5 are mine or pre-existing — comparing against the HEAD baseline of this same file.

PHPStan's 5 errors are **identical at HEAD and in my version** — all pre-existing, none introduced. Final state check:

Done. Report below.

## Verdict on the residue

**The residue was half right and half wrong — I kept the right half and deleted the wrong half.**

- **Correct, kept as-is:** `inBoundedChild()` now `self::fail('UNBOUNDED: …')`. The diagnosis was right: the harness reported its own inability to bind in prose, while its own overrun branch (`readReport`) says `UNBOUNDED`. A test asserting that contract was red for the right reason.
- **Wrong, removed:** the `markTestSkipped` in `test_the_retry_is_bounded_and_gives_up_after_one_resend`. Its stated reason — *"running the ladder inline could wedge the suite if the bound were ever reverted"* — is **false**, and I proved it rather than arguing it (below).

## Did the skip survive? **No.**

I converted it. `Client::call()`'s ladder (`src/Core/MTProto/Client.php:354`) exits on any non-timeout `RuntimeException` (`shouldRetryOnCachedConnection`, `Client.php:544`), and `ScriptedConnection::nextStep()` raises once its script is exhausted. So a reverted bound **terminates** — it does not hang.

Decisive experiment in an isolated copy (`/tmp/tf-wedge`, `Client.php` = `1000`), inline, no pcntl:

```
pcntl_fork: bool(false)
1) …::test_the_retry_is_bounded_and_gives_up_after_one_resend
a twice-timed-out call must GIVE UP, not keep retrying:
Failed asserting that false is true.
Tests: 1, Assertions: 2, Failures: 1.     EXIT=1     (0.471s — no wedge, no exit 124)
```

Same result with pcntl present. The skip would have made CI report green for a **reverted bound** — precisely the failure mode this repo exists to prevent.

The mechanism: `underDeadline()` forks and SIGKILLs where it can; on a pcntl-less host it runs `inlineProbe()`, which measures against the same `DEADLINE_S` and fails `UNBOUNDED` on overrun. `inBoundedChild()` stays strict (`fail UNBOUNDED`) — the deadline test needs it, since its probe is `while(true) usleep()` and *would* wedge inline.

**Coverage CI would have lost under the skip:** all five assertions of the bound test — `calls === 2`, `is_timeout`, `closes === 1`, `cached === false`, `threw`, plus the elapsed bound. CI image has no `pcntl`, so that was the *only* host CI runs. Measured: **60 assertions on both host classes now; the skip would have dropped 6 and hidden the reverted-bound case entirely.**

## What CI now proves, and what it does not

**Proves:** the harness never silently degrades — a host that cannot enforce a deadline fails with the canonical token; and the retry ladder makes **exactly two** attempts, then evicts and rethrows the timeout, on the real CI runner. (60 assertions, 0 skips.)

**Does NOT prove:** that a deadline *kills* a hang. On the CI runner nothing can kill a wedged child. The SIGKILL-overrun path is exercised only where pcntl exists (verified here, host A). The inline path can *name* an overrun, not prevent one — stated in its own docblock rather than glossed. The `UNBOUNDED` harness contract test is a genuine assertion about harness honesty, not a vacuous green, but it is not the deadline-kills-a-hang proof.

## Proofs

| Check | pcntl | Result | Exit |
|---|---|---|---|
| Host A suite | `bool(true)` | `OK (7 tests, 60 assertions)` | 0 |
| Host B suite | `bool(false)` | `OK (7 tests, 60 assertions)` | 0 |
| Negative: token removed, Host B | `bool(false)` | **RED** — `Failed asserting that 'pcntl_fork is required…' contains "UNBOUNDED"` (reproduces the original CI failure verbatim) | 1 |
| Restored, Host B | `bool(false)` | `OK (7 tests, 60 assertions)` | 0 |
| Bound reverted (copy), Host B / Host A | `false` / `true` | `Failures: 1` each, 0.47s — no wedge | 1 / 1 |
| phpstan level 5 | — | **5 errors — identical set at HEAD and in my version** (pre-existing; CI's phpstan gate is `src` only) | 1 |
| `php -l` | — | `No syntax errors detected` | 0 |
| `preg_` in `src/Core` | — | `0 hits` | 0 |

Simulation integrity: pcntl is statically compiled into this build (no `conf.d` entry), so `disable_functions` was used — verified genuinely absent under the *same* invocation (`function_exists("pcntl_fork") === false`) with `posix_kill`, `FFI` and `stream_socket_pair` intact. Nothing was uninstalled.

## Commands (exit code + last 3 lines)

- `php -r 'var_dump(function_exists("pcntl_fork"));'` (Host A) → `bool(true)` — 0
- `php -d disable_functions=pcntl_fork,… -r …` (Host B) → `bool(false)` — 0
- Host A suite → `Time: 00:02.111, Memory: 40.50 MB` / `OK (7 tests, 60 assertions)` — 0
- Host B suite → `Time: 00:01.081, Memory: 40.50 MB` / `OK (7 tests, 60 assertions)` — 0
- Negative proof → `Failed asserting that … contains "UNBOUNDED"` / `Tests: 1, Assertions: 3, Failures: 1.` — 1
- `phpstan … ClientReadTimeoutEvictionTest.php` → `tests/…:602:Call to an undefined method FFI::_exit(). [identifier=method.notFound]` / `------ …` / `[ERROR] Found 5 errors` — 1
- `git status --short` → ` M tests/Core/MTProto/ClientReadTimeoutEvictionTest.php` (+3 sibling-lane files) — 0

```
 M bin/generate-relation-graph.php
 M docs/schema/mirror-relation-graph.md
 M tests/Core/MTProto/ClientReadTimeoutEvictionTest.php
 M tests/Schema/RelationGraphIsCurrentTest.php
```

Only my file is mine; `git diff -- src/` is empty, so `Client.php` is untouched. `.github/workflows/verify-php.yml` was dirty when I started and is no longer listed — a sibling lane changed it, not me. Nothing committed, nothing pushed; scratch dirs removed.
