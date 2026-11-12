Lane `v14-audit` in /home/me/Documents/projects/teleframe (PHP package, HEAD c26b61ab).

Read your full spec in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`, then obey it.

Job: audit V1.4 (fourth capability group — notification/logger/bot-framework surface, `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`) against the ACTUAL tree at HEAD. Prior plan claims 972/1008 methods resolve and 787 encodable mtproto methods carry TL signatures — verify or refute those numbers yourself; do NOT carry forward scores from `.brain/verbatim-goals.md` (stale). Note `BotAccountScope extends UserAccountScope` parity claim.

Rules: evidence before claims — paste command output + file:line for every claim. Only targeted commands, each as `timeout -k 5 <n> <cmd>`: `vendor/bin/phpunit path/OneTest.php`, `vendor/bin/phpstan analyse --level=5 --no-progress src/<pkg>`, `php bin/standalone-smoke.php`, `php bin/scan-credentials.php`. NEVER the full suite, never `composer verify`, never bare `vendor/bin/phpunit`. Zero regex in `src/Teleframe/**` and `src/Core/**` (any `preg_*()` there is a finding). Never edit `@generated`; never print `.env` values (only `grep -c` key presence); never dial a real Telegram account; never widen `src/Teleframe/Warm/LiveEndpointPolicy.php`.

Write ONLY `.brain/evidence/2026-10-15-v1-4-audit.md` (+ your row in `.brain/agent-registry.md`). Progress goes to that file, not chat. Reply with ONLY: score /100, friction count, top-3 friction titles.
