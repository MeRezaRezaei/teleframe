Create BinderRegistry class at src/Telegram/MultiSession/BinderRegistry.php

Requirements:
- Stores QueryContract bindings with BindingId
- Methods:
  - bind(QueryContract $contract): BindingId
  - unbind(BindingId $id): void
  - getBindingsFor(Update $update): iterable<QueryContract>
  - getAllBindings(): array<BindingId, QueryContract>
  - getCycles(): array<CycleReport> (for loop detection integration)
- Uses QueryEngine components (Query, Action, Policy, QueryContract, BindingId)
- Thread-safe for concurrent access
- Query matching logic:
  - Match by update type (message, business_message, channel_post, callback_query, etc.)
  - Match by query type and params
  - Support correlationId for tracing related queries
- Uses Psr\Log\LoggerInterface

Created BinderRegistry and supporting QueryEngine components under src/Telegram/MultiSession.
