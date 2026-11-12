WORK AREA: Cycle 18 — State Machine for Telegram Conversation Flows

CONTEXT: From 2026-10-20 verbatim: "making any kind of telegram bot is a kind of state machine and its states that you can relay on... the state machine needs current state of what to be stored and what is the next state and those states are queries... a channel is really a kind of event driven work a notifyer and queue since it follows those patterns"

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

EXISTING FOUNDATION:
- src/Telegram/MultiSession/StateMachine/UserStateMachine.php — VERSION, SCHEMA_VERSION, state transitions
- src/Telegram/MultiSession/StateMachine/StateMachine.php — interface
- src/Teleframe/QueryEngine/ — Policy, QueryContract (Cycle 12/18)
- src/Teleframe/Handler/BinderRegistry.php — contracts, QueryContract
- Telegram patterns: channel (notifyer/queue), group (broadcast), private (direct), bot assistant (mirror)

TASK: Implement conversation StateMachine with query-based transitions
1. ConversationStateMachine — tracks per-conversation (peer) state: initial, active, waiting_input, completed, error
2. State transitions driven by queries (QueryEngine): "is user in group X?", "has user provided gender?", "is this a channel post?"
3. Telegram pattern modeling:
   - Channel: event-driven notifyer/queue pattern (one-to-many, ordered)
   - Group: broadcast pattern (many-to-many, unordered)
   - Private: direct pattern (one-to-one, stateful)
   - Bot assistant: mirror pattern (deduplicated via Cycle 18 singleton handler)
4. Binary data handling: base64-encoded markdown/code in messages — state machine validates/transforms
5. Integration with QueryEngine: state transitions validated against registered queries

SPECIFIC DELIVERABLES:
- src/Teleframe/StateMachine/ConversationStateMachine.php — per-peer state machine
- src/Teleframe/StateMachine/StateTransition.php — query-guarded transitions
- src/Teleframe/StateMachine/TelegramPattern.php — enum: Channel/Group/Private/BotAssistant with pattern logic
- Integration with QueryEngine (Cycle 18 subagent) and BinderRegistry
- Tests: tests/Teleframe/StateMachine/ConversationStateMachineTest.php (pattern scenarios, transitions)
- Gates: composer verify, standalone-smoke, phpstan L5, php -l clean

PARALLEL CONSTRAINT: Owns src/Teleframe/StateMachine/, tests/Teleframe/StateMachine/. Do NOT touch never-commit list. Coordinate with QueryEngine subagent for shared interfaces.

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe

Implemented. Files: src/Teleframe/StateMachine/{ConversationStateMachine,StateTransition,TelegramPattern}.php + tests. php -l, phpstan L5, standalone-smoke pass.
