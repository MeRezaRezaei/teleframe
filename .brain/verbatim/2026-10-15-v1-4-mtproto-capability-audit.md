Lane `v14-audit` in /home/me/Documents/projects/teleframe (PHP package, HEAD c26b61ab). Read your spec in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md` and obey it.

Job: audit V1.4 (capability group 4 — "must be able to do whatever telegram activity needed using mtproto call both for user and bot", `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`) against the ACTUAL tree at HEAD. Verify-or-refute the recorded claims (972/1008 methods resolve; 787 encodable methods have TL signatures; `BotAccountScope extends UserAccountScope` parity) — keep resolvable / encodable / wired-to-handler as three distinct predicates. Old scores in `.brain/verbatim-goals.md` are stale — do not carry them forward.

FIRST ACTION: create `.brain/evidence/2026-10-15-v1-4-audit.md` with your plan + a registry row in `.brain/agent-registry.md`, then append findings after every probe — if you are interrupted, that file is your resume point.

Rules: evidence before claims (pasted output + file:line). Only targeted commands with `timeout -k 5 <n>`: `vendor/bin/phpunit path/OneTest.php`, `vendor/bin/phpstan analyse --level=5 --no-progress src/<pkg>`, `php bin/standalone-smoke.php`, `php bin/scan-credentials.php`. NEVER the full suite / `composer verify` / bare `vendor/bin/phpunit`. Zero regex in `src/Teleframe/**` and `src/Core/**`. Never edit `@generated`, print `.env` values, dial a real Telegram account, or widen `src/Teleframe/Warm/LiveEndpointPolicy.php`.

Write ONLY your evidence file + registry row. Reply with ONLY: score /100, friction count, top-3 titles.
