Lane `v15-audit` in /home/me/Documents/projects/teleframe (PHP package, HEAD c26b61ab).

Read your full spec in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`, then obey it.

Job: audit V1.5 (Passport/warm capability group, `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`) against the ACTUAL tree at HEAD.

PRIMARY QUESTION: does the Passport `allowed_types` validation actually enforce its constraint? A recorded finding claims a validation gap. Your job is to determine the real behavior by writing normal PHPUnit-style test cases (fixtures with allowed and disallowed document types) and running them — e.g. a test asserting the validator REJECTS a disallowed type, placed under `tests/` if a matching test file already exists for this area, otherwise as a throwaway script at `/tmp/v15-probe.php` run with `timeout -k 5 60 php /tmp/v15-probe.php`. Whichever way the assertion goes, paste the real output. This is defensive test work: prove what the code enforces.

Also audit the current Passport surface: 59 files including `PassportDocument.php`, `PassportDocumentResolver.php`, `PassportFileEnvelope.php`, `SecureValueTraversal.php`, `setPassportDataErrors` (5 `src/` files). Do NOT carry forward scores from `.brain/verbatim-goals.md` (stale).

Rules: evidence before claims — paste command output + file:line. Only targeted commands, each `timeout -k 5 <n> <cmd>`: `vendor/bin/phpunit path/OneTest.php`, `vendor/bin/phpstan analyse --level=5 --no-progress src/<pkg>`, `php bin/standalone-smoke.php`, `php bin/scan-credentials.php`. NEVER the full suite, never `composer verify`, never bare `vendor/bin/phpunit`. Zero regex in `src/Teleframe/**` and `src/Core/**`. Never edit `@generated`; never print `.env` values; never dial a real Telegram account; never widen `src/Teleframe/Warm/LiveEndpointPolicy.php`.

Write ONLY `.brain/evidence/2026-10-15-v1-5-audit.md` (+ your row in `.brain/agent-registry.md`). Progress to that file, not chat. Reply with ONLY: enforcement verdict (ENFORCED / GAP), score /100, friction count, top-3 friction titles.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent HTTP 400/429 turn failure canceled this child; same task, same fence.
