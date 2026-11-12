WORK AREA: Cycle 18 — Query Engine with Binder Registry for Action Loop Prevention

CONTEXT: From 2026-10-20 verbatim: "we need a query engine that spots the thing will make loop or not unless preventing it will become impossible... the binder registry that first lists a contract for working with handler and second binds to the possible things situations observed like a query that lets us break any logic for making bots separated to series of tiny conditions which has query as what it want to bind and action base on it"

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

EXISTING FOUNDATION:
- src/Teleframe/Handler/BinderRegistry.php — contracts for handler bindings, CycleReport
- src/Telegram/MultiSession/LoopDetector/LoopDetector.php — cycle detection, cooldown, dedup, policy, breakCycles
- src/Telegram/MultiSession/StateMachine/UserStateMachine.php — state machine with VERSION/SCHEMA_VERSION
- src/Teleframe/Handler/HandlerRegistry.php — singleton, on()/onMessage() registrations
- src/Teleframe/QueryEngine/ — Policy, QueryContract (from Phase 3/Cycle 12)
- src/Teleframe/Handler/UpdateDispatcher.php — dispatches to handlers

TASK: Implement QueryEngine that analyzes handler bindings for infinite loop potential
1. QueryEngine analyzes BinderRegistry contracts at registration time to detect mutual recursion (A triggers B triggers A)
2. BinderRegistry contracts extended with preconditions/postconditions (what update patterns trigger, what actions emit)
3. Loop prevention: when a loop pattern is detected (e.g., user A messages user B → handler for B messages A → handler for A messages B...), QueryEngine either:
   - Rejects the binding registration with clear error
   - Auto-injects LoopDetector policy (cooldown, dedup, breakCycles)
   - Requires explicit @BreakCycle annotation on one handler
4. State machine integration: QueryEngine understands conversation state transitions (Telegram patterns: channel=notifyer/queue, group=broadcast, private=direct)

SPECIFIC DELIVERABLES:
- src/Teleframe/QueryEngine/QueryEngine.php — analyzes bindings, detects loops, suggests/auto-applies prevention
- src/Teleframe/QueryEngine/BinderRegistry.php — extended with preconditions/postconditions, loop annotations
- src/Teleframe/QueryEngine/LoopPattern.php — value objects for detected loop patterns (mutual recursion, chain, broadcast)
- Integration with LoopDetector: QueryEngine → LoopDetector policy injection
- Tests: tests/Teleframe/QueryEngine/QueryEngineTest.php (loop detection scenarios), tests/Teleframe/QueryEngine/BinderRegistryTest.php
- Gates: composer verify, standalone-smoke, phpstan L5, php -l clean, zero preg_*

PARALLEL CONSTRAINT: Owns src/Teleframe/QueryEngine/, tests/Teleframe/QueryEngine/. Do NOT touch never-commit list.

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe

Done. Implemented `src/Teleframe/QueryEngine/` with `QueryEngine`, `BinderRegistry`, `LoopPattern`, supporting classes, and tests. Gates: phpstan L5 clean, php -l clean, standalone-smoke pass, targeted PHPUnit pass.
