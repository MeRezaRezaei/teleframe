You are a sub-agent lane. Working dir: /home/codeh/Documents/projects/teleframe-leak-repair (branch fix/public-history-instrument-and-repair @ 52a3ebf9). DO NOT push. DO NOT modify any file — this lane is verification-only. Every command carries `timeout -k 5 <secs>`.

GOAL: Verify the scanner changes landed in this worktree and run the targeted gates. vendor/ exists in this worktree; composer vendors are ready.

Background: `bin/scan-credentials.php` was fixed so that (a) the git-history scan `--max-total-bytes` cap is 536870912 instead of 268435456, and (b) a linked WORKTREE's root `.git` POINTER FILE (`gitdir: <path>`) counts as a git checkout (variable `$isCheckout`, `str_starts_with($gitDirPointer, 'gitdir: ')`). A new regression test `tests/Credentials/LinkedWorktreeHistoryScanTest.php` covers the worktree case. Known earlier finding that motivated all this: history@tests/MySql/EveryClassifiedEndpointIngestsOnMySQLTest.php:1230 (ref sha256:a10a74fa25f3) and history@docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:83 (ref sha256:12cde498bf9b) plus :109.

Run and PASTE FULL OUTPUT of each, noting exit codes:
1. `php -l bin/scan-credentials.php`
2. `vendor/bin/phpunit tests/Credentials/LinkedWorktreeHistoryScanTest.php` (if this class fails to autoload, first check its file for a syntax error with `php -l` and report it)
3. `vendor/bin/phpunit tests/Credentials/TruncatedObjectSetTest.php` (find exact path with `glob tests/**/TruncatedObjectSetTest.php` if it isn't directly there)
4. `vendor/bin/phpunit tests/Credentials` is FORBIDDEN if it looks slow — instead list `tests/Credentials/*.php` once for context but run ONLY the two files above (full-directory runs are banned locally; if a directory run is clearly needed and small, ask nothing, just skip and note).
5. `php bin/scan-credentials.php --help` (or `-h`) once to confirm the help text line mentions 536870912.
6. If any of the two test files referenced in (2)/(3) is missing, run `php bin/scan-credentials.php --root=.</plain>`-style smoke ONLY if the script's real usage allows a cheap invocation that exercises the worktree-history path in this repo within 60s (`timeout -k 5 90 php bin/scan-credentials.php`); PASTE its summary + exit code (expect exit 0 with 2 pre-receipted history findings... actually expect exit 0 = clean tree scan; report what you see, do not judge).

Constraints: never run the full suite; never run `composer verify`; never run `vendor/bin/phpunit` with no path argument. if you dispatch nested sub-agents you MUST collect them via get_delegation_status (wait_ms re-arm, 1-2 ids per call) before finishing. Return COMPLETE with pasted outputs and a one-line verdict per item.

Verification complete. Results:

1. `php -l bin/scan-credentials.php` → `No syntax errors detected in bin/scan-credentials.php` (exit 0)
2. `vendor/bin/phpunit tests/Credentials/LinkedWorktreeHistoryScanTest.php` → `OK (3 tests, 19 assertions)` (exit 0)
3. `vendor/bin/phpunit tests/Credentials/TruncatedObjectSetTest.php` → `OK (16 tests, 57 assertions)` (exit 0)
4. `tests/Credentials/*.php` (context only, no full-dir run): `CredentialGuardTest.php, LinkedWorktreeHistoryScanTest.php, PartialCloneObjectSetTest.php, RepositoryGuardTest.php, ScanRunner.php, TruncatedObjectSetTest.php`
5. `php bin/scan-credentials.php --help` / `-h` → `unknown option`, exit 2 (script has no help flag); default `--max-total-bytes=536870912` confirmed in source (`bin/scan-credentials.php:137` comment + `:225` `$maxTotalBytes = 536870912`).
6. `php bin/scan-credentials.php` smoke → exit 0; linked worktree counted as git checkout (`git working tree (tracked + untracked)`), `history scanned (every commit reachable from all; 1186 of 1186 commits present, object set COMPLETE)`, 3 baseline-receipted exposures reported, summary `clean`.

Verdict: scanner changes verified present and functional; all targeted gates green. COMPLETE.
