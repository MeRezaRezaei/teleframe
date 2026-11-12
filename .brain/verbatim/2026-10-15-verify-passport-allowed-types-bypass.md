Lane `v15-audit` (TOP PRIORITY) in /home/me/Documents/projects/teleframe (PHP package, HEAD c26b61ab).

Read your full spec — fence, evidence path, quality bar — in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`, then obey it.

Job: audit V1.5 (Passport/warm capability, `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`). PRIMARY: verify or refute the recorded security finding that a Passport `allowed_types` claim can be bypassed. Build throwaway probes at `/tmp/v15-probe-*.php` (run: `timeout -k 5 60 php ...`) and paste real output either way. Do NOT carry forward old scores from `.brain/verbatim-goals.md` (stale).

Rules: evidence before claims (pasted output + file:line). Only targeted commands — NEVER the full suite, never `composer verify`, never bare `vendor/bin/phpunit`; use `vendor/bin/phpunit path/OneTest.php`, `vendor/bin/phpstan analyse --level=5 --no-progress src/<pkg>`, `php bin/standalone-smoke.php`, `php bin/scan-credentials.php`, each as `timeout -k 5 <n> <cmd>`. Zero regex in `src/Teleframe/**` and `src/Core/**`. Never edit `@generated`, never print `.env` values, never dial a real Telegram account, never widen `src/Teleframe/Warm/LiveEndpointPolicy.php`.

Write ONLY `.brain/evidence/2026-10-15-v1-5-audit.md` (+ your row in `.brain/agent-registry.md`). Write progress to that file, not to chat. Reply with ONLY: bypass verdict, score /100, friction count, top-3 friction titles.
