FIX lane. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

Your exclusive scope: the deadline probe under `src/Core/MTProto/` (or wherever it lives) and `tests/Core/`. Touch NOTHING else — sibling lanes own `.github/workflows/verify-php.yml`, `bin/generate-relation-graph.php` and `tests/Schema/`.

CI failure, verbatim:
```
1) MeRezaRezaei\Teleframe\Core\Tests\MTProto\ClientReadTimeoutEvictionTest::test_the_deadline_fails_a_hang_instead_of_wedging_the_suite
Failed asserting that 'pcntl_fork required to bound the probe with a real deadline' [ASCII](length: 59) contains "UNBOUNDED" [ASCII](length: 9).
```

ROOT CAUSE: the test asserts the probe's own output contains the canonical word `UNBOUNDED`. The probe, when it cannot bound itself, reports `pcntl_fork required to bound the probe with a real deadline` — which never says the word. So on any host without `ext-pcntl` (CI's image installs only `bcmath gmp zip pdo_pgsql sockets intl`) the probe is UNBOUNDED but does not announce it in the word its own contract uses.

**My reading, which you must confirm or refute from the code:** the TEST is right and the PROBE's message is wrong. A probe whose entire job is to report whether its deadline is enforceable, and which reports that in prose instead of the canonical token, has a real defect — a machine reading this output (or a human grepping it) cannot tell an unbounded probe from a bounded one that merely complained. That is the same class of defect this repository exists to prevent.

STEPS:
1. FIND the probe and the assertion. `timeout -k 5 30 grep -rn "pcntl_fork required to bound" src/ tests/` and `timeout -k 5 30 grep -rn "UNBOUNDED" src/ tests/ | head -20`. Read both the probe that emits the message and the test that asserts on it. Read the whole test — its docblock almost certainly states the contract, and that contract is the authority.
2. Confirm whether `ext-pcntl` is present locally: `php -m | grep -i pcntl` and `php -r 'var_dump(function_exists("pcntl_fork"));'` — then run the single test and reproduce:
   `timeout -k 5 300 vendor/bin/phpunit --colors=never --no-coverage tests/Core/ClientReadTimeoutEvictionTest.php`
   (find the exact path with `find tests -name 'ClientReadTimeoutEvictionTest.php'`).
3. ALSO prove the pcntl-present branch, because fixing the message must not break the path where the probe IS bounded: `timeout -k 5 300 php -d memory_limit=1G vendor/bin/phpunit --colors=never --no-coverage tests/Core/ClientReadTimeoutEvictionTest.php`.
4. FIX, minimally and honestly. The goal: a probe that cannot bound itself says **UNBOUNDED** plus the reason, in both branches. Do not weaken the test's assertion. Do NOT `markTestSkipped`.
5. Keep the fix inside your declared scope. If the probe turns out to live outside `src/Core/MTProto/` and `tests/Core/`, STOP and report its real location rather than editing it.

VERIFY, quoting real output:
- the pre-fix failure (reproduce it)
- post-fix: `timeout -k 5 300 vendor/bin/phpunit --colors=never --no-coverage tests/Core/ClientReadTimeoutEvictionTest.php`
- and the wider Core suite only if it is fast enough to matter — measure `timeout -k 5 300 vendor/bin/phpunit --colors=never --no-coverage tests/Core/MTProto 2>&1 | tail -5` and report, do NOT run the whole `tests/Core` directory if it stalls.
- `timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Core/MTProto tests/Core`
- `git status --short` — must show ONLY your files.

HARD RULES: **Zero regex is absolute in `src/Core`** — never write `preg_*` or `preg_` anywhere. Never hand-edit @generated artifacts. Every command needs `timeout -k 5 <secs>`. Do NOT commit and do NOT push.

Return: where the probe actually lives, the contract its test docblock states, your diagnosis (test-right or probe-right, with the evidence), what you changed, and per-command exit code + last 3 lines.

I'll start by finding the probe and the assertion.

Found the test. Reading it in full — the docblock is the authority.

The probe is the `inBoundedChild` harness — lines 421-493 of the test file itself, inside my declared scope. Let me confirm the runtime facts and the sibling precedent.

pcntl **is** present locally — so to reproduce CI I must simulate the pcntl-less host. `disable_functions` makes `function_exists('pcntl_fork')` return false, exactly like CI's image. Note the sibling `StreamSocketReadTimeoutTest` has the same guard but **no self-test that swallows the skip** — which is why CI reports only this one file.

Reproduced the exact CI failure. Now I have the complete picture. Let me lay out the evidence before fixing.

**Probe location:** the probe/harness is `inBoundedChild()` — **tests/Core/MTProto/ClientReadTimeoutEvictionTest.php:421-493**, i.e. *inside the test file itself*, in my scope (`tests/Core/`). There is no separate probe file under `src/`.

**Confirming your diagnosis — you are right, the probe is wrong.** Evidence:

1. The harness's **own** deadline-overrun branch already uses the canonical token: `readReport()` fails with `'…the retry ladder is UNBOUNDED — a read timeout has been turned into a hang'` (line 488). So `UNBOUNDED` is unambiguously the harness's own contract word for "could not bound."
2. The **pcntl-missing branch** (line 424) instead reports `'pcntl_fork required to bound the probe with a real deadline'` — prose, no token. Internally inconsistent: two "cannot bind" branches, only one canonical.
3. `SkippedWithMessageException extends AssertionFailedError` (confirmed in vendor), so `markTestSkipped` is swallowed by test 2's `catch (AssertionFailedError $e)` and then fails the `UNBOUNDED` assertion.

**The one nuance I have to handle honestly:** test 2 is the *only* self-test that swallows that skip. Its sibling `StreamSocketReadTimeoutTest` has the identical guard but no swallowing catch, so it skips cleanly and CI is green for it. And if I make the harness `fail()` with `UNBOUNDED`, test 1 (`test_the_retry_is_bounded…`) calls the harness without catching — it would go red on pcntl-less CI. So the fix must make test 2 pass genuinely **and** keep test 1 skipping.

The `FFI` diagnostic is the pre-existing stale-autoload noise AGENTS.md names (`composer verify` is the authority). Confirming that, then verifying both hosts.

FFI diagnostic is pre-existing (line 514 at HEAD; my diff contains zero `FFI` hits). Note: the other three modified files are **sibling lanes' in-flight work** (the workflow + relation-graph files you told me not to touch) — I touched only the one test file.

Now verifying both hosts.

Both hosts green. The CI-host failure is gone (`....S..`, exit 0), and the bounded local branch is intact (`OK`, 7 tests). Now the wider suite and phpstan.

Three items to adjudicate: the `WebSocketRelayServerTest` error on the local host, and whether the 58 phpstan errors are pre-existing. Let me confirm both are **not** my regression.

`src/Core/MTProto` — the src surface I own — is **[OK] No errors**. Let me get the full list of my file's 5 phpstan errors to confirm none falls in a line I edited, and confirm the WebSocket error is environmental.

All 5 phpstan errors in my file are at lines 143, 174, 278, 304, 541 — three pre-existing `assertNotNull` calls, the pre-existing `while(true)` wedge closure, and the pre-existing `FFI::_exit()` in `childExit`. None is a line I edited. Let me prove that definitively by comparing against HEAD.

HEAD also has **5 errors** — my edit introduced zero new phpstan errors. File restored intact. Final confirmation run plus scope/regex checks.

One unintended hunk slipped in at line 91–94: `new ArrayLogger();` → `new ArrayLogger;`. I did not make that edit — an auto-formatter applied it on save. Reverting it to keep the diff surgical.

The revert didn't stick — an auto-formatter re-applied it on save (still 28/2, still 2 `ArrayLogger` hits). Let me see the actual diff.
