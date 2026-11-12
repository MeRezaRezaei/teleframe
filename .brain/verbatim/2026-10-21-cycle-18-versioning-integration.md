WORK AREA: Cycle 18 — Program Versioning Integration with New Components

CONTEXT: From 2026-10-20 verbatim: "we need some versioning that we can use them in programs so we dont lose the current usable state" — Phase 5 ProgramVersionManager is complete, needs integration testing with Cycle 18 components (Enhanced Singleton Handler, QueryEngine, StateMachine).

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

EXISTING FOUNDATION (Phase 5 — COMPLETE):
- src/Telegram/MultiSession/ProgramVersionManager.php — migration system, rollback, state backup/restore
- src/Telegram/MultiSession/MultiSessionProgram.php — VersionedProgram implementation
- src/Telegram/MultiSession/VersionedProgram.php — interface
- tests/Telegram/MultiSession/ProgramVersionManagerIntegrationTest.php — 6 tests passing
- tests/Telegram/MultiSession/ProgramVersionManagerSimpleTest.php — 9 tests passing

NEW CYCLE 18 COMPONENTS (being built in parallel):
- Enhanced Singleton Handler with Deduplication (Deduplicator, HandlerRegistry updates)
- QueryEngine with BinderRegistry loop prevention
- ConversationStateMachine with Telegram patterns

TASK: Integration testing and versioning compatibility
1. Ensure ProgramVersionManager state backup/restore works with new components:
   - Deduplicator state (dedup keys, TTL tracking)
   - QueryEngine state (registered queries, loop patterns detected)
   - ConversationStateMachine state (per-peer states, transitions)
2. Add migration steps for new component state schemas
3. Test rollback across all components: upgrade → verify state → rollback → verify state restored
4. Add integration tests covering full Cycle 18 stack with versioning

SPECIFIC DELIVERABLES:
- Migration registrations in ProgramVersionManager for new component state schemas
- tests/Telegram/MultiSession/ProgramVersionManagerCycle18IntegrationTest.php — full stack integration tests
- Ensure all existing Phase 5 tests still pass
- Gates: composer verify, standalone-smoke, phpstan L5, php -l clean

PARALLEL CONSTRAINT: Owns tests/Telegram/MultiSession/ (new integration test), may add migrations to ProgramVersionManager. Do NOT touch never-commit list. Coordinate with other Cycle 18 subagents for state schema definitions.

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe

Done. Created `tests/Telegram/MultiSession/ProgramVersionManagerCycle18IntegrationTest.php` (14 tests) and integrated Cycle 18 component state (deduplicator, query_engine, conversation_state_machine, state_machines) into `MultiSessionProgram` state schema/validation/initial state, added migration registration helpers to `ProgramVersionManager`, and added class aliases for `ConversationStateMachine`/`QueryEngine`/`Deduplicator`. All existing MultiSession tests pass; standalone-smoke and phpstan L5 clean.
