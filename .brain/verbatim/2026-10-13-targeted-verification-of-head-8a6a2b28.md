VERIFICATION lane, teleframe repo at /home/me/Documents/projects/teleframe (PHP 8.3, deps installed).

Goal: prove the committed work at HEAD 8a6a2b28 did not regress. HEAD commit message: "fix(v1): close the six capabilities' silent-loss defects, and re-score V1".

Run these targeted suites IN SEQUENCE, each with a real timeout. Do NOT run the whole suite. Report pass/fail per area with the actual summary line quoted.
- timeout -k 5 300 vendor/bin/phpunit tests/Notify
- timeout -k 5 300 vendor/bin/phpunit tests/Passport
- timeout -k 5 300 vendor/bin/phpunit tests/App
- timeout -k 5 300 vendor/bin/phpunit tests/Backup
- if a directory does not exist, run `timeout -k 5 30 ls tests` first and pick the closest matching path instead; record the substitution you made.

Then run:
- timeout -k 5 600 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Notify src/Teleframe/Passport src/Teleframe/App src/Teleframe/Backup src/Teleframe/Store src/Core/MTProto/Connection

Hard rules: read-only, do not edit or commit. Do not fix anything you find — report it. Do not ask questions.

Return: one line per command: the command, exit code, and the last 3 lines of its output. Nothing else.

I'll start by checking the HEAD commit and test directory structure, then run the suites in sequence.

All four directories exist. Note: the working tree has **uncommitted modifications** to several `src/` files (including `src/Teleframe/Passport/*`) on top of HEAD `8a6a2b28` — I'll flag that in the report. Running the suites in sequence now.

All four suites pass. Now the phpstan analysis.

```
timeout -k 5 300 vendor/bin/phpunit tests/Notify                          exit 0   Time: 00:00.314, Memory: 67.00 MB  /  OK (260 tests, 991 assertions)
timeout -k 5 300 vendor/bin/phpunit tests/Passport                        exit 0   Time: 00:11.368, Memory: 63.00 MB  /  OK (397 tests, 1757 assertions)
timeout -k 5 300 vendor/bin/phpunit tests/App                            exit 0   Time: 00:00.851, Memory: 63.00 MB  /  OK (101 tests, 353 assertions)
timeout -k 5 300 vendor/bin/phpunit tests/Backup                         exit 0   Time: 00:51.346, Memory: 81.00 MB  /  OK, but some tests were skipped!  /  Tests: 188, Assertions: 1089, Skipped: 1.
timeout -k 5 600 vendor/bin/phpstan analyse --level=5 --no-progress src/… exit 0   Note: Using configuration file …/phpstan.neon.dist.  /  [OK] No errors
```

Two findings, reported not fixed:

1. **The run did not test HEAD `8a6a2b28` in isolation.** The working tree carries uncommitted modifications on top of it, including `src/Teleframe/Passport/PassportLoginService.php` and `src/Teleframe/Passport/PassportAnonymousLoginService.php` — both inside a lane under test — plus 6 `tests/Ingest/*` files, `src/Teleframe/Ingest/*` (4 files), `src/Laravel/Providers/TeleframeServiceProvider.php`, and `composer.json`. So the Passport green is evidence about the *working tree*, not about the committed commit. Proving HEAD itself is unregressed needs a clean checkout or worktree at `8a6a2b28`; I did not do that because it would mean touching git state, and the lane is read-only.

2. **`tests/Backup` skips 1 test.** Green by exit code, but the skip is unexamined and its reason is not printed in the summary. Worth identifying before treating Backup as fully verified.

No path substitutions were needed — `tests/Notify`, `tests/Passport`, `tests/App`, and `tests/Backup` all exist, so the `ls tests` fallback was never used for selection (I ran it up front only to confirm). Untracked leftovers also present: `a.txt`, `f.txt`, `schema/schema`, `docs/agent-registry.md`, `docs/schema/decomposition-footprint.md`.

No regression detected in the four named areas or in phpstan level 5 — with the working-tree caveat above, which is the one thing that limits what this lane actually proves.
