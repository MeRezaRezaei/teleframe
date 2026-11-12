You are CHILD LEVEL L2 in a nested agent stack. Repo: /home/me/Documents/projects/teleframe (PHP 8.3/8.4, composer package).

YOUR EXACT JOB (do exactly this, nothing wider):
Establish whether the PACKAGE'S OWN GATES are green at the current commit, and report the truth. You are REPORT-ONLY: you change no files at all.

YOU OWN NO FILES. You must not create, edit, or delete anything in the repo. Another agent owns .gitlab-ci.yml and bin/prove-real-account.php; a third owns nothing else. If you find a bug, you REPORT it with file:line — you do not fix it.

=== WHY THIS LANE EXISTS ===
The last pipeline (923, commit c8854461) failed for ENVIRONMENT reasons, so every real code gate was SKIPPED, never run:
- `credential-guard` died at `apt-get install git` with `E: You don't have enough free space in /var/cache/apt/archives/.` (exit 100)
- `opencode-read` died because Debian's repo came back `not signed`, so `curl jq git` never installed and `command -v jq` printed `FATAL jq missing` (exit 1)
So verify:8.3, verify:8.4, regen-idempotence, host-install, pg-tests never executed. Whether the package itself is green is currently UNKNOWN, and an unknown is what let a previous agent session drift into claiming the code was broken when the environment was.

=== YOUR JOB, in order ===
Run the package's own gates LOCALLY, each behind a real `timeout -k 5 <secs>`, sized to what each genuinely needs. Vendor is already installed. Run them and paste the REAL tail of each output — pass or fail.

1. `composer validate --strict --no-check-publish`
2. `php bin/scan-credentials.php`  (the credential guard; I ran it and it exits 0 — confirm, and note the "ACCEPTED baseline" receipted exposures it prints)
3. `php bin/standalone-smoke.php`  (every module plain-PHP-constructible)
4. `vendor/bin/phpunit tests/Laravel/TeleframeClientTest.php` — quick, just to sanity-check the client. I already ran this: 22 tests, 110 assertions, OK.
5. The FULL suite: `vendor/bin/phpunit` — this is the long one (the project has ~3400 tests and CI needed COMPOSER_PROCESS_TIMEOUT=1800 because it exceeded composer's default 300s). Give it a generous but BOUNDED timeout, e.g. `timeout -k 5 1800 vendor/bin/phpunit`. If it hits exit 124, that is a REAL finding to report — it tells us the suite does not finish in 30 minutes on this machine — not something to retry in a loop or to hide.
6. `vendor/bin/phpstan analyse` — check composer.json for the exact configured command/level/paths first (do not guess the invocation; read the `verify` script in composer.json) and run exactly what the project runs.
7. `php bin/regenerate` idempotence is CI's regen job; do NOT run it (it is slow and writes generated artifacts). Instead just report `git status --porcelain` at the very end so we know whether anything you ran dirtied the tree.

=== RULES ===
- Every command bounded with `timeout -k 5 <secs>`. Exit 124 is a named failure you report honestly.
- If a gate is red, do NOT try to fix it and do NOT retry it more than once. Report the exact failing output.
- If phpstan reports errors, report them verbatim with file:line and count. Do not adjudicate whether they matter — that is the orchestrator's call.
- Do not run anything that contacts Telegram. No live session, no `bin/warm-live-host.php`, no `composer warm`, no `users.getUsers`. The gates above are all cold and offline; keep it that way.
- Do not push, commit, or trigger a pipeline.

=== RETURN FORMAT ===
1. A table: gate | command | exit code | time | one-line verdict.
2. For every red gate: the verbatim failing output (trimmed to the decisive part), plus file:line where relevant.
3. For phpstan specifically: exact error count and the first ~10 errors verbatim.
4. `git status --porcelain` at the end — state plainly whether YOUR runs dirtied the tree. If they did, say which command did it.
5. One honest paragraph: are the package's own gates green at commit c8854461, yes or no? If you cannot tell because something timed out or was unrunnable, say THAT instead of guessing.

Evidence before assertions. Never report a gate as passing unless you saw it pass.

I'll start by checking the composer.json verify script, then run gates in order.

Gate 1 is red — I'll note that `composer.lock` is gitignored per AGENTS.md. Now the credential guard, smoke, and client test.

Gates 2–4 green. Gate 1 red on a lockfile. Now checking phpstan's real invocation before running it.

phpstan config read: level 5, paths `src`. Note: `composer.json` `stan` script references `phpstan.phar`, which does **not** exist locally — `vendor/bin/phpstan` does. I'll run the same config through the vendor binary and report that substitution.

phpstan green. Now the long one — the full suite, bounded at 1800s.
