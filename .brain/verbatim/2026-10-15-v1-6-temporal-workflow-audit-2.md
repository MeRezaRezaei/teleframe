Lane `v16-audit` in /home/me/Documents/projects/teleframe (PHP package, HEAD c26b61ab). Read your spec in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md` and obey it.

Job: audit V1.6 (capability group 6 — app framework / Temporal workflow half, `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`) against the ACTUAL tree at HEAD. Measure: is `vendor/temporal/sdk` actually installed; does `AppRunCallWorkflow` resolve; worker bootstrap path; the installSpec→publisher→SDK client→workflow→activity hop trace. Report the Layer 229-schema vs Layer 227-wire gap as INTENTIONAL — never "fix" it. Old scores in `.brain/verbatim-goals.md` are stale — do not carry them forward.

Shared Temporal server 127.0.0.1:7233 belongs to another project: isolated task queue ONLY, never `default`, never delete/terminate/pause schedules you did not create.

FIRST ACTION: create `.brain/evidence/2026-10-15-v1-6-audit.md` with your plan + a registry row in `.brain/agent-registry.md`, then append findings after every probe — if you are interrupted, that file is your resume point.

Rules: evidence before claims (pasted output + file:line). Only targeted commands with `timeout -k 5 <n>`: `vendor/bin/phpunit path/OneTest.php`, `vendor/bin/phpstan analyse --level=5 --no-progress src/<pkg>`, `php bin/standalone-smoke.php`, `php bin/scan-credentials.php`. NEVER the full suite / `composer verify` / bare `vendor/bin/phpunit`. Zero regex in `src/Teleframe/**` and `src/Core/**`. Never edit `@generated`, print `.env` values, dial a real Telegram account, install RoadRunner (lane `env-roadrunner` owns that).

Write ONLY your evidence file + registry row. Reply with ONLY: score /100, friction count, top-3 titles.
