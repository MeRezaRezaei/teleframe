You are a next-goal extractor for the Teleframe repository at /home/codeh/Documents/projects/teleframe (PHP package, Laravel + raw MTProto).

READ-ONLY: do not modify, create, or delete any file inside the repo. You may write ONE report to /tmp/goal-extract-survivors.md.

CONTEXT (reality as of 2026-10-23 03:25 UTC):
- Three mutation-testing slices are now measured green with skip 0: schema-ingest 399/491 = 81.3%, schema-mirror 1260/1336 = 94.31%, schema-core 2444/2826 = 86.48%. Baselines committed in infection-baseline.json. Evidence docs in .brain/evidence/2026-10-23-*.md.
- Documented survivors remain (not gate blockers): schema-core 382 (DtoGenerator 105, EventGenerator 67, SchemaRegenerator 36, ModelGenerator 36, WireSchemaCoverage 22, TlParser 16, ...); schema-mirror 76; schema-ingest 92.
- HEAD is dfd7d35e; push to GitLab currently returns HTTP 502 (upstream outage), so nothing is pushed yet.
- The repo doctrine is in AGENTS.md; the goals index is .brain/verbatim-goals.md (622 blocks of verbatim in .brain/verbatim.md, ~9.9 MB); coverage ledger .brain/verbatim-coverage.md.

YOUR JOB: read the FULL raw verbatim archive .brain/verbatim.md end to end (in chunks; do not rely on the goals index summaries) plus .brain/verbatim-goals.md and AGENTS.md, then determine whether the operator's verbatim still contains an UNIMPLEMENTED or UNDERSERVED goal in this focus area: TEST QUALITY AND MUTATION SURVIVORS (the operator repeatedly demanded trustworthy tests: "hollow runs", skip rates, MSI, agents faking results, tests that never fail). Check the project code to confirm what exists vs what the verbatim assumes.

Return:
1. Up to 5 candidate next goals, ranked by blast radius x likelihood x cheapness.
2. For each: the exact verbatim quote (file + line range), the project evidence (file:line or commit) showing it is not yet satisfied, and the concrete first step.
3. If your focus area is genuinely exhausted, say exactly "no other goal" and explain what you checked.
Write the full report to /tmp/goal-extract-survivors.md and also return the ranked list in your final message (max 60 lines).

1. Ingest hanging mutants (117 timed-out) — open task, unchecked plan at verbatim-goals.md:8461-8464; precedent 46.30 found a real infinite loop. First step: enumerate file:line+mutator, group by shape, plant+probe, fix/pin loops, re-measure.
2. Make src/Teleframe/Ingest mutation scope trustworthy — baseline placeholder 0/0; measured 2% MSI with 173 skipped + 117 timed-out (8389). First step: close #1, re-measure with infection-result-assert.php, commit baseline.
3. Close schema survivor wave — DtoGenerator 105 + EventGenerator 67 unassigned (evidence 2026-10-23-schema-core-gate.md); 382 core + 76 mirror + 92 ingest survivors documented. First step: kill lanes largest-first, red→green per 46.29 rule, re-run gate, raise floor.
4. Add mutation gate to CI — verify-php.yml has no infection step; gate proven locally both directions (46.42). First step: CI job running run-mutation-gate.sh for one slice with three-stage assert.
5. Fix Manifest::hash() dead branch — array_walk_recursive only visits leaves, nested ksort unreachable (evidence 2026-10-23-schema-core-gate.md #1). First step: rewrite normalise + red→green test + hash migration.

Focus area not exhausted. L5 named doubles (Cache, Vault, FakeDispatcher, Redis) now have differential lanes; remaining highest-value work is ingest hang triage (#1) and ingest scope trustworthiness (#2). Full report: /tmp/goal-extract-survivors.md.
