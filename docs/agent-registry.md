# Agent registry

Every agent appends one row here as its FIRST ACTION, before any other work.

| id | level | goal / rung | parent | artifact | start (UTC) | must not touch |
| --- | --- | --- | --- | --- | --- | --- |
| l1-fidelity-gap-close | L1 | Goal: close last COPYING-GAP (tf_updates_from false positive) + last MySQL/Mirror test failures; verify all gates. Rung: EXECUTION | orchestrator (L0) | src/Schema/schema/mirror-catalog.json (tf_updates.ctors only), tests/MySql/*, tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php, bin/audit-fidelity.php (only on genuine auditor defect) | 2026-10-10T20:15Z | migrations, src/Schema/Generated/**, src/Teleframe/Mirror/Models/**, src/Schema/schema/mirror-shape.json, docs/** (other than this registry row), .opencode-ci/** |
| l1-verifier-leak-closure-101527 | L1 | VERIFY — public-history leak closure evidence at pinned c35e9076 | open_code/main (L0) | read-only A–H verdict returned to parent | 2026-10-22T10:15:27Z | all source/CI/.brain files except this row |
