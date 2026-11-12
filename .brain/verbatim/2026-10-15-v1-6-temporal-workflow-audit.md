You are lane `v16-audit` in repo `/home/me/Documents/projects/teleframe` (PHP/Laravel package, HEAD c26b61ab, branch main).

Your full lane spec (fence, NOT-list, evidence path, quality bar) is in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md` — read it first and obey it exactly.

Task: audit V1.6 (sixth capability group per `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`) — the Temporal/workflow half of the v1 boundary. Measure the ACTUAL tree: `temporal/sdk` vendored? `AppRunCallWorkflow` resolvable? worker bootstrap? isolated task queue only. Report the Layer 229-schema vs Layer 227-wire gap as intentional — never "fix" it.

Rules:
- Evidence precedes claims: every claim needs pasted command output (file:line or terminal).
- Targeted fast commands only. NEVER the full suite, never `composer verify`, never bare `vendor/bin/phpunit`. Allowed: `vendor/bin/phpunit path/to/OneTestFile.php`, `vendor/bin/phpstan analyse --level=5 --no-progress src/<changed package>`, `php bin/standalone-smoke.php`, `php bin/scan-credentials.php`. Every command carries `timeout -k 5 <secs> <cmd>`.
- Shared Temporal server at 127.0.0.1:7233 is another project's: isolated task queue ONLY, never `default` queue/namespace, never delete/terminate/pause schedules you did not create.
- Zero regex in `src/Teleframe/**` and `src/Core/**` — any `preg_*()` there is a finding.
- Never edit `@generated` files; never print `.env` values (only `grep -c` key presence); never dial a real Telegram account; never widen `src/Teleframe/Warm/LiveEndpointPolicy.php`.
- Write ONLY `.brain/evidence/2026-10-15-v1-6-audit.md` plus your registry row in `.brain/agent-registry.md`. Keep turn outputs small — the parent 400s on large payloads.

Output: `.brain/evidence/2026-10-15-v1-6-audit.md` with per-claim verdict (true/false/unverifiable) + pasted evidence, honest 0-100 score for V1.6, ranked open frictions (file:line + concrete fix direction). Reply with ONLY: score, open-friction count, top-3 friction titles.
