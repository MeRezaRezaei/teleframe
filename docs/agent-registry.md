# Agent registry — crash-resume ledger

Every agent appends ONE line here as its FIRST ACTION, before reading its task or
running any command. A fresh L0 reads the tail of this file to learn what every
agent was, what it owned, and where the work stood.

Format: `HH:MM:SS | agent | LEVEL | rung | parent | artifact | started | registered`

| first-action time | agent | level | rung | parent | assigned artifact | started | registered |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 2026-10-04T07:41:17+02:00 | `open_code/WriterIntegrity-1-2` | L2 | execute | L0 orchestrator | `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` | 2026-10-04T07:41:17+02:00 | 2026-10-04T07:41:17+02:00 |
| 2026-10-04T08:02:00+02:00 | `open_code/MirrorWriterIntegrity-Task1` | L1 | execute | L0 orchestrator | `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (Task 1 of mirror-writer-integrity) | 2026-10-04T08:02:00+02:00 | 2026-10-04T08:02:00+02:00 |
| 2026-10-04T07:43:33+02:00 | `open_code/MediaKeyTruth-L1` | L1 | execute | L0 orchestrator | `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (truthfully-named equivalent), `mirror-catalog.json`/`MirrorTableResolver.php`/gap-migration ONLY if evidence proves wrong | 2026-10-04T07:43:33+02:00 | 2026-10-04T07:43:33+02:00 |
| 2026-10-04T08:27:11+02:00 | `open_code/FkPlan-Task1` | L2 | execute | L0 orchestrator | `tests/Schema/Mirror/RelationConstraintTestCase.php`, `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` (Task 1 of foreign-key-structure plan) | 2026-10-04T08:27:11+02:00 | 2026-10-04T08:27:11+02:00 |
| 2026-10-04T08:27:10+02:00 | `open_code/WriterIntegrity-Task2` | L2 | execute | L0 orchestrator | `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (Task 2 of mirror-writer-integrity) | 2026-10-04T08:27:10+02:00 | 2026-10-04T08:27:10+02:00 |
| 2026-10-04T08:46:08+02:00 | `open_code/CitationDrift-Graph` | L2 | execute | L0 orchestrator | `src/Schema/Mirror/MirrorTableResolver.php` (2 citations), `tests/Schema/Mirror/StarSubscriptionKeyingLeavesNoModellingGapTest.php` (1 citation), `docs/schema/mirror-relation-graph.md` (regenerate only) | 2026-10-04T08:46:08+02:00 | 2026-10-04T08:46:08+02:00 |
