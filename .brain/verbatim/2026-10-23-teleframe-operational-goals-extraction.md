You are a next-goal extractor for the Teleframe repository at /home/codeh/Documents/projects/teleframe (PHP package, Laravel + raw MTProto).

READ-ONLY: do not modify, create, or delete any file inside the repo. You may write ONE report to /tmp/goal-extract-ops.md.

CONTEXT (reality as of 2026-10-23 03:25 UTC):
- HEAD is dfd7d35e; the mutation-gate mission just closed green on all three schema slices (schema-core 86.48%, schema-mirror 94.31%, schema-ingest 81.3%, skip 0).
- GitLab (origin) returns HTTP 502 right now, so the push is pending; GitHub CI only runs after the GitLab `publish-public` mirror job succeeds.
- Relevant history: a public-history credential leak incident (.brain/evidence/2026-10-22-public-history-leak-incident.md), long gate runtimes, a shared vendor symlink incident, agent false-positive liveness reports.
- Doctrine: AGENTS.md. Verbatim archive: .brain/verbatim.md (622 blocks, ~9.9 MB). Goals index: .brain/verbatim-goals.md. Coverage ledger: .brain/verbatim-coverage.md.

YOUR JOB: read the FULL raw verbatim archive .brain/verbatim.md end to end (in chunks; not summaries) plus the goals index, then find UNIMPLEMENTED OR ROTTING operational/reliability goals in the operator's own words: CI/publish pipeline correctness, credential scanning, agent supervision and liveness, gate honesty, observability, daemon/supervisor behaviour, backup/vault, deployment. Verify against the actual repo (bin/, .gitlab-ci.yml, .github/workflows/, src/Teleframe/{Daemon,Backup,Vault,Control}, docs/) — what EXISTS vs what the verbatim ASSUMES.

Return:
1. Up to 5 candidate next goals, ranked by blast radius x likelihood x cheapness.
2. For each: exact verbatim quote (file + line range), project evidence (file:line or commit) that it is unsatisfied, concrete first step.
3. If genuinely exhausted, say exactly "no other goal" and list what you checked.
Write the full report to /tmp/goal-extract-ops.md and also return the ranked list in your final message (max 60 lines).

Ranked operational/reliability next goals (HEAD dfd7d35e, verified 2026-10-23):

1. Shard partition rot — 642 tests silently unrun. `bin/verify-shard-partition.php` red (measured), `friction-gate` 1 failed. New test files unsharded. First step: regenerate shard lists, verify SHARD PARTITION OK.
2. Console-honesty remainder — poll/relay/daemon/regenerate/backup/ingest classified by sweep, never driven; honesty unproven. First step: drive safe subsets, assert honest exit codes, record undrivable as operator-gated.
3. SEC-3 credential purge — 3 receipted exposures still in git history (scan-credentials prints "PASS with 3 receipted"). First step: operator revokes session, then filter-repo; agent prepares invocation + post-purge verify.
4. Daemon/supervisor in-process state not durable — SUPERVISOR_STATE_KEY unbound; Daemon::seat() state in process memory; dashboard cannot read a running daemon. First step: bind seam to Redis snapshot or document process-local honestly + test.
5. GitLab mirror down (502) — deployment blocker, external. No publish-public can run; GitHub CI dark. Report, retry after backoff; never treat absent GitHub runs as pass.

(Report: /tmp/goal-extract-ops.md)
