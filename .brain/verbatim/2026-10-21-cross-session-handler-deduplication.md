WORK AREA: Cycle 18 — Enhanced Singleton Handler with Deduplication

CONTEXT: From 2026-10-20 verbatim: "if a user make two sessions from one single telegram account and the handler goes up for any update we get two of them and app must not do its code twice... bot assistants receives most of the updates of the user account"

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

EXISTING FOUNDATION:
- src/Teleframe/Handler/HandlerRegistry.php — singleton, one table per process
- src/Teleframe/Handler/HandlerMatcher.php — zero-regex matching (exact/prefix*/wildcard)
- src/Teleframe/Handler/UpdateDispatcher.php — DI-flavored invoke, lazy model hydration
- src/Teleframe/Handler/Pipeline.php — 26-line onion
- src/Teleframe/Handler/EchoEliminator.php — Q2d send-time PSR-16 registry, onOwn escape hatch
- src/Telegram/MultiSession/LoopDetector/ — cycle detection, cooldown, dedup, policy
- src/Telegram/MultiSession/SessionRouter.php — routing with LoopDetector integration
- src/Teleframe/MultiSession/ — AppFarm, AppRegistry with hot-reload (Cycle 12)

TASK: Implement cross-session deduplication for enhanced singleton handler
1. Deduplicate updates from multiple sessions of the SAME Telegram account — same update_id received via multiple sessions should execute handler once
2. Deduplicate bot assistant updates that mirror user account updates — bot receives same updates as user, should not double-execute
2. Enhance HandlerRegistry with session-aware deduplication key (account_id + update_id + update_hash)
3. Integrate with LoopDetector for cross-session loop prevention
4. Add configuration for deduplication window (TTL) and scope (account-level, bot-assistant-level)

SPECIFIC DELIVERABLES:
- src/Teleframe/Handler/Deduplicator.php — deduplication logic with Redis-backed store (tg:bus:dedup or similar)
- src/Teleframe/Handler/HandlerRegistry.php — enhanced with deduplication integration
- src/Teleframe/Handler/UpdateDispatcher.php — deduplication check before pipeline
- Configuration in config/teleframe.php for deduplication TTL, scope
- Tests: tests/Teleframe/Handler/DeduplicatorTest.php, integration tests for multi-session + bot-assistant scenarios
- Gates: composer verify, standalone-smoke, phpstan L5, php -l clean

PARALLEL CONSTRAINT: Owns src/Teleframe/Handler/ (new Deduplicator + modifications), tests/Teleframe/Handler/. Do NOT touch never-commit list (TeleframeServiceProvider.php, config/teleframe.php only for config additions).

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe

Done. Created `Deduplicator`, integrated it into `HandlerRegistry` and `UpdateDispatcher`, added config, tests, and smoke coverage; all targeted tests pass.
