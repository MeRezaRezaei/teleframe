You are lane `v15-audit` in repo `/home/me/Documents/projects/teleframe` (PHP/Laravel package, HEAD c26b61ab, branch main). TOP PRIORITY of the whole wave.

Your full lane spec (fence, NOT-list, evidence path, quality bar) is in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md` — read it first and obey it exactly.

Task: audit V1.5 (fifth capability group per `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`). Primary job: VERIFY OR REFUTE the recorded security finding that a Passport `allowed_types` claim can be bypassed. This is a correctness/security verdict, not a score-keeping exercise.

Method: build throwaway probes under `/tmp/v15-probe-*.php` (plain PHP, run with `timeout -k 5 60 php /tmp/v15-probe-*.php`). Try to actually bypass `allowed_types` and paste the real output either way. Also audit the current Passport surface (59 files, incl. `PassportDocument.php`, `PassportDocumentResolver.php`, `PassportFileEnvelope.php`, `SecureValueTraversal.php`, `setPassportDataErrors` in 5 `src/` files).

Rules:
- Evidence precedes claims: every claim needs pasted command output (file:line or terminal).
- Targeted fast commands only. NEVER the full suite, never `composer verify`, never bare `vendor/bin/phpunit`. Allowed: `vendor/bin/phpunit path/to/OneTestFile.php`, `vendor/bin/phpstan analyse --level=5 --no-progress src/<changed package>`, `php bin/standalone-smoke.php`, `php bin/scan-credentials.php`. Every command carries `timeout -k 5 <secs> <cmd>`.
- Zero regex in `src/Teleframe/**` and `src/Core/**` — any `preg_*()` there is a finding.
- Never edit `@generated` files; never print `.env` values (only `grep -c` key presence); never dial a real Telegram account; never widen `src/Teleframe/Warm/LiveEndpointPolicy.php`.
- Write ONLY `.brain/evidence/2026-10-15-v1-5-audit.md` plus your registry row in `.brain/agent-registry.md`. Keep turn outputs small — the parent 400s on large payloads.

Output: `.brain/evidence/2026-10-15-v1-5-audit.md` with: bypass verdict (BYPASSES / DOES NOT BYPASS) + pasted probe output, per-claim verdict (true/false/unverifiable), honest 0-100 score for V1.5, ranked open frictions (file:line + concrete fix direction). Reply with ONLY: bypass verdict, score, open-friction count, top-3 friction titles.
