REPRODUCE + FIX lane. Repo: /home/me/Documents/projects/teleframe, PHP 8.3.

You own CI shard-5 ONLY. Its path list is written at `/tmp/opencode/shard5.txt` (26 paths, one per line).

CI on the public mirror reported shard-5 failing with exactly one assertion failure (the previous run also had 36 errors from a since-fixed bootstrap/cache defect — those are gone, so what remains is only this):

```
Failed asserting that 'pcntl_fork required to bound the probe with a real deadline' contains "UNBOUNDED".
Tests: 840, Assertions: 9578, Errors: 36, Failures: 1, Skipped: 28
```

The earlier log placed this trace at `tests/Ingest/UpdateRouterTest.php:26`. Confirm or correct that — do not assume it.

STEP 1 — REPRODUCE, and identify the failing test by name.
Run the shard exactly as CI does, in the BACKGROUND with a generous bound, and poll it:
```
cd /home/me/Documents/projects/teleframe
nohup timeout -k 5 1800 php -d memory_limit=1G vendor/bin/phpunit --colors=never --no-coverage $(tr '\n' ' ' < /tmp/opencode/shard5.txt) > /tmp/opencode/shard5.log 2>&1 &
```
Then poll `tail -5 /tmp/opencode/shard5.log` every ~60s until the process exits. **Do NOT run any other heavy suite concurrently** — the machine stalls, and a sibling lane is running shard-4 at the same time. Do NOT run it twice.

STEP 2 — Report the failure VERBATIM from the log: the `1) …Test::test_name` line, the file:line, the full message, and expected-vs-actual. That is the deliverable if you cannot fix it.

STEP 3 — DIAGNOSE before fixing. The message says a probe's own text was expected to CONTAIN "UNBOUNDED" but did not; the text it got instead is about `pcntl_fork`. That reads like one of three things, and you must determine which by reading the code:
  (a) the probe reports "I could not bound myself, this is UNBOUNDED" on one host and a different message on another, and the test pins the wrong one;
  (b) an extension (`pcntl`) is present locally but absent in CI, or the reverse;
  (c) the test is asserting on a string that legitimately varies by host.
Check `php -m | grep -i pcntl` locally and reason about the CI image (`.github/workflows/verify-php.yml` — read its `extensions:` install list). Decide the honest contract and implement it. A probe whose result depends on which extensions the host happens to have is reporting the HOST, not the subject — that is worth fixing properly rather than pinning one host's string.

Rules if you do fix it:
- **No `markTestSkipped`.** A skipped gate is indistinguishable from a green one in the CI rollup.
- Never weaken an assertion to make it green. If the test is right and the code is wrong, report instead.
- One test class per file: edit in place.

STEP 4 — Verify ONLY the changed file, bounded, plus phpstan on it. Do NOT re-run the whole shard.

HARD RULES: Do NOT touch `bin/`, `.gitlab-ci.yml`, `.github/`, `ci/`, `composer.json`, or `src/Teleframe/Backup/**` — other work owns those and is committed. Zero regex is absolute in src/Teleframe and src/Core. Never hand-edit @generated artifacts. Every command needs `timeout -k 5 <secs>`. Do NOT commit and do NOT push.

Return: the failure verbatim with file:line and expected-vs-actual; which of (a)/(b)/(c) it is with the evidence; what you changed and why (or "no fix attempted" and why); per-command exit code + last 3 lines.

I'll start by reading the shard path list and launching the reproduction in the background.

The shard path list isn't there. Let me find where CI defines it.

The path list lives in `ci/phpunit-shards.json`. Let me extract shard-5's paths (read-only) and write them to `/tmp/opencode/shard5.txt`.

26 paths, and `tests/Ingest/UpdateRouterTest.php` is indeed in it. Launching the background run now.

While that runs, let me read the code (read-only, no heavy suite).

`UpdateRouterTest.php:26` is `parent::setUp()` — no assertion there. Let me find the real source of the string.

Key lead found. Let me locate the exact skip string.

Both candidates are in `tests/Core` (shard-5). Let me poll the run and read those two sites.

Confirmed the mechanism. Let me verify the exception hierarchy in PHPUnit 12 and read the second site.

Confirmed: `SkippedWithMessageException extends AssertionFailedError`. Now let me check the rollup's declared-skip contract.
