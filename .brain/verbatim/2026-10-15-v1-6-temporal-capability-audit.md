Lane `v16-audit` in /home/me/Documents/projects/teleframe (PHP package, HEAD c26b61ab).

Read your full spec in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`, then obey it.

Job: audit V1.6 (sixth capability group — Temporal/workflow half of the v1 boundary, `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`) against the ACTUAL tree at HEAD. Measure: is `temporal/sdk` actually vendored (`vendor/temporal/sdk`)? Does `AppRunCallWorkflow` resolve? Worker bootstrap path? Report the Layer 229-schema vs Layer 227-wire gap as INTENTIONAL — never "fix" it. Do NOT carry forward scores from `.brain/verbatim-goals.md` (stale).

Shared Temporal server at 127.0.0.1:7233 belongs to another project: isolated task queue ONLY, never `default` queue/namespace, never delete/terminate/pause schedules you did not create.

Rules: evidence before claims — paste command output + file:line for every claim. Only targeted commands, each as `timeout -k 5 <n> <cmd>`: `vendor/bin/phpunit path/OneTest.php`, `vendor/bin/phpstan analyse --level=5 --no-progress src/<pkg>`, `php bin/standalone-smoke.php`, `php bin/scan-credentials.php`. NEVER the full suite, never `composer verify`, never bare `vendor/bin/phpunit`. Zero regex in `src/Teleframe/**` and `src/Core/**`. Never edit `@generated`; never print `.env` values; never dial a real Telegram account.

Write ONLY `.brain/evidence/2026-10-15-v1-6-audit.md` (+ your row in `.brain/agent-registry.md`). Progress goes to that file, not chat. Reply with ONLY: score /100, friction count, top-3 friction titles.
