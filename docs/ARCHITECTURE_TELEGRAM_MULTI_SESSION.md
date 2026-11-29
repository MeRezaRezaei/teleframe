# Telegram Multi-Session Architecture Design

**Version:** 1.0
**Date:** 2026-10-20
**Based on:** Telegram Bot API official docs, MTProto patterns, Industry best practices

---

## Executive Summary

This document designs the **Enhanced Singleton Handler** for Telegram multi-session management, addressing:
- Multiple sessions per account (409 Conflict prevention)
- Bot assistants / Business connections
- Multi-user conversation loops prevention
- Query-based action binding with loop detection
- Telegram state machine patterns
- Program versioning for safe upgrades

---

## 1. Problem Analysis

### 1.1 Confirmed Issues (Verified via Official Docs)

| Issue | Telegram Behavior | Impact |
|-------|------------------|--------|
| **409 Conflict** | Only ONE `getUpdates` per bot token allowed | Multiple sessions = crash |
| **Business Bots** | ONE business bot per user account | Bot assistants get user's updates |
| **Channels** | Event-driven, broadcast pattern | Need queue/notification handling |
| **Conversations** | State machine per (chat, user, message) | Must track per-user state |

### 1.2 Derived Requirements

1. **Singleton per bot token** - Single poller, multiple dispatchers
2. **Session isolation** - Per (bot_token × user_id) session
3. **Loop prevention** - Query engine detects action cycles
4. **State machine** - Per-user conversation state with valid transitions
5. **Versioning** - Safe upgrades without losing state

---

## 2. Architecture Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                    TELEGRAM DISPATCHER LAYER                    │
├─────────────────────────────────────────────────────────────────┤
│  SINGLE POLLER PER BOT TOKEN                                    │
│  ┌─────────────┐    ┌─────────────┐    ┌─────────────┐         │
│  │ Bot Token A │    │ Bot Token B │    │ Bot Token C │         │
│  │ Poller      │    │ Poller      │    │ Poller      │         │
│  └──────┬──────┘    └──────┬──────┘    └──────┬──────┘         │
└─────────│──────────────────│──────────────────│────────────────┘
          │                  │                  │
          ▼                  ▼                  ▼
┌─────────────────────────────────────────────────────────────────┐
│                   SESSION ROUTER                                │
│  Routes Update → Session by (bot_token, user_id, chat_id)      │
│  Handles:                                                       │
│  • Regular updates (user messages)                             │
│  • Business connections (updateBotNewBusinessMessage)          │
│  • Channel posts (event-driven)                                │
│  • Callback queries (inline keyboard)                          │
└─────────┬───────────────────────────────────────────────────────┘
          │
          ▼
┌─────────────────────────────────────────────────────────────────┐
│              ENHANCED SINGLETON HANDLER                         │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────────┐  │
│  │ QUERY       │  │ STATE       │  │ LOOP DETECTOR           │  │
│  │ ENGINE      │  │ MACHINE     │  │ (Cycle Prevention)      │  │
│  ├─────────────┤  ├─────────────┤  ├─────────────────────────┤  │
│  │ • Bind:     │  │ • Per-user  │  │ • Tracks: action →      │  │
│  │   query →   │  │   state     │  │   triggered_by          │  │
│  │   action    │  │ • Valid     │  │ • Detects: A→B→A cycles │  │
│  │ • Bind:     │  │   transitions│ │ • Breaks: cooldown/     │  │
│  │   pattern   │  │ • Timeouts  │  │   deduplication         │  │
│  │   → policy  │  │ • Persistence│ │ • Logs: audit trail     │  │
│  └─────────────┘  └─────────────┘  └─────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
          │
          ▼
┌─────────────────────────────────────────────────────────────────┐
│                    VERSIONED STATE STORE                        │
│  • Schema version per program                                   │
│  • Migration on upgrade                                         │
│  • Rollback capability                                          │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Core Components

### 3.1 Query Engine (The Binder Registry)

The query engine replaces traditional routing with a **declarative binding system**:

```php
// Contract: What to observe
interface QueryContract {
    public function getQuery(): Query;           // The condition
    public function getAction(): Action;         // What to do
    public function getPolicy(): Policy;         // Cooldown, dedup, priority
    public function getVersion(): string;        // Schema version
}

// Query: "User U in Group G with Role R sends Message containing X"
class Query {
    public function __construct(
        public string $type,           // 'user_in_group', 'message_contains', 'state_is', etc.
        public array $params,          // ['group_id' => 123, 'role' => 'admin']
        public ?string $correlationId, // For tracing related queries
    ) {}
}

// Action: "Execute handler H with payload P"
class Action {
    public function __construct(
        public string $handlerClass,
        public array $payload,
        public ?string $version,       // Handler version
    ) {}
}

// Policy: Prevents loops, controls execution
class Policy {
    public function __construct(
        public int $cooldownMs = 0,           // Minimum time between executions
        public int $dedupWindowMs = 0,        // Deduplication window
        public int $maxExecutions = -1,       // -1 = unlimited
        public bool $breakCycles = true,      // Enable loop breaking
        public array $cycleBreakers = [],     // Specific actions that break cycles
    ) {}
}
```

**Binding Registry:**
```php
class BinderRegistry {
    public function bind(QueryContract $contract): BindingId;
    public function unbind(BindingId $id): void;
    public function getBindingsFor(Update $update): iterable<QueryContract>;
    public function getCycles(): array<CycleReport>;
}
```

### 3.2 State Machine (Per-User Conversation)

```php
interface StateMachine {
    public function getState(string $userId): State;
    public function transition(string $userId, Transition $t): State;
    public function getValidTransitions(State $current): array<Transition>;
    public function isValidTransition(State $from, State $to): bool;
    public function getTimeout(State $state): ?int; // seconds
    public function persist(State $state): void;
}

class State {
    public function __construct(
        public string $id,                    // 'awaiting_gender', 'awaiting_age', 'completed'
        public string $version,               // Schema version
        public array $data = [],              // Collected data
        public ?int $enteredAt = null,        // Unix timestamp
        public ?int $expiresAt = null,        // Auto-timeout
    ) {}
}

class Transition {
    public function __construct(
        public State $from,
        public State $to,
        public ?callable $guard = null,       // Optional validation
        public ?callable $onTransition = null, // Side effects
    ) {}
}
```

**Valid Transitions Example (Gender Collection):**
```
idle ──send_prompt──► awaiting_gender ──valid_input──► awaiting_age
                         │                        │
                         └──── invalid ───────────┘ (stay, re-prompt)
awaiting_age ──valid_input──► completed
                         └──── invalid ──────────┘ (stay, re-prompt)
completed ──/start──► idle
```

### 3.3 Loop Detector (Cycle Breaker)

```php
class LoopDetector {
    // Tracks: action → triggered_by_action → chain
    private array $actionGraph = [];  // actionId → [triggeredByActionIds]
    private array $executionLog = []; // ExecutionRecord[]

    public function recordExecution(string $actionId, ?string $triggeredBy): void;
    public function wouldCreateCycle(string $actionId, string $proposedTrigger): bool;
    public function getCycleReport(): array<CycleReport>;
    public function breakCycle(CycleReport $report): void;  // Apply cooldown/dedup
    public function getCooldown(string $actionId): int;       // Remaining ms
}

class CycleReport {
    public function __construct(
        public array $cycle,              // [actionId1, actionId2, ...]
        public int $length,               // Number of unique actions in cycle
        public int $executionsInWindow,   // How many times cycle fired recently
        public float $severity,           // 0.0 - 1.0
        public array $recommendedBreakers // Actions that should get cooldown
    ) {}
}
```

---

## 4. Telegram Pattern Integration

### 4.1 409 Conflict Prevention (Singleton Poller)

```php
class SingletonPoller {
    private static array $pollerInstances = []; // botToken → Poller
    
    public static function getPoller(string $botToken): Poller {
        if (!isset(self::$pollerInstances[$botToken])) {
            self::$pollerInstances[$botToken] = new Poller($botToken);
        }
        return self::$pollerInstances[$botToken];
    }
    
    public static function shutdown(string $botToken): void {
        if (isset(self::$pollerInstances[$botToken])) {
            self::$pollerInstances[$botToken]->stop();
            unset(self::$pollerInstances[$botToken]);
        }
    }
}

// Usage: Only ONE poller per bot token ever exists
$poller = SingletonPoller::getPoller($botToken);
$poller->onUpdate(fn(Update $u) => SessionRouter::route($u));
```

### 4.2 Business Connection Handling

```php
class BusinessConnectionHandler {
    public function handleBusinessConnect(Update $update): void {
        $conn = $update->businessConnection; // BusinessConnection object
        
        if ($conn->isEnabled) {
            $this->registerBusinessSession($conn->id, $conn->user->id, $conn->rights);
        } else {
            $this->unregisterBusinessSession($conn->id);
        }
    }
    
    public function handleBusinessMessage(Update $update): void {
        $msg = $update->businessMessage;
        $session = $this->getBusinessSession($msg->connectionId);
        // Route to user's session with business context
        $this->routeToSession($session->userId, $msg, ['business' => true]);
    }
}
```

### 4.3 Channel/Event-Driven Pattern

```php
class ChannelEventDispatcher {
    // Channels are broadcast → multiple handlers per post
    public function dispatchChannelPost(Update $update): void {
        $post = $update->channelPost;
        
        // Query all bindings for: channel_id = X, event = 'new_post'
        $bindings = $this->binderRegistry->getBindingsFor(
            Query::channelEvent($post->chat->id, 'new_post')
        );
        
        foreach ($bindings as $binding) {
            if ($this->loopDetector->wouldCreateCycle($binding->actionId, null)) {
                $this->applyCooldown($binding->actionId);
                continue;
            }
            $this->executeAction($binding->action, ['post' => $post]);
        }
    }
}
```

---

## 5. Versioning System

### 5.1 Program Versioning

```php
interface VersionedProgram {
    public function getVersion(): string;           // SemVer: 1.2.3
    public function getSchemaVersion(): string;     // Schema version
    public function migrateFrom(string $fromVersion): void;
    public function rollbackTo(string $toVersion): void;
    public function getStateSchema(): array;        // JSON schema
}

class ProgramVersionManager {
    private array $programs = [];
    
    public function register(VersionedProgram $program): void;
    public function upgrade(string $programId, string $targetVersion): void;
    public function rollback(string $programId, string $targetVersion): void;
    public function getCurrentState(string $programId): array;
}
```

### 5.2 State Schema Versioning

```json
{
  "program": "enhanced_singleton_handler",
  "version": "1.2.0",
  "schema_version": "2",
  "state": {
    "binder_registry": {
      "version": "1",
      "bindings": []
    },
    "state_machines": {
      "version": "2", 
      "sessions": {}
    },
    "loop_detector": {
      "version": "1",
      "execution_log": []
    }
  },
  "migrations": {
    "1_to_2": "Add timeout field to State, add cycle_breakers to Policy"
  }
}
```

### 5.3 Upgrade/Rollback Protocol

```php
class VersionUpgradeProtocol {
    public function upgrade(string $programId, string $targetVersion): UpgradeResult {
        $program = $this->getProgram($programId);
        $currentVersion = $program->getVersion();
        
        // 1. Backup current state
        $backup = $this->backupState($programId);
        
        // 2. Run migrations sequentially
        foreach ($this->getMigrations($currentVersion, $targetVersion) as $migration) {
            $migration->up($program->getState());
        }
        
        // 3. Validate new state
        if (!$this->validateState($program->getState(), $targetVersion)) {
            $this->restoreState($backup);
            throw new MigrationFailedException();
        }
        
        // 4. Update version
        $program->setVersion($targetVersion);
        
        return new UpgradeResult(true, $backup);
    }
}
```

---

## 6. Loop Prevention Strategies

### 6.1 Multi-User Message Loop (A→B→A)

```php
class MessageLoopPrevention {
    public function shouldProcess(string $senderId, string $receiverId, string $action): bool {
        $key = "{$senderId}→{$receiverId}:{$action}";
        
        // Check recent executions
        if ($this->recentlyExecuted($key, 5000)) { // 5 second window
            return false; // Block duplicate
        }
        
        // Check for A→B→A cycle
        if ($this->detectsCycle($senderId, $receiverId, $action)) {
            $this->applyCooldown($key, 10000); // 10s cooldown
            return false;
        }
        
        $this->recordExecution($key);
        return true;
    }
}
```

### 6.2 Channel Broadcast Deduplication

```php
class ChannelDeduplication {
    public function shouldBroadcast(string $channelId, string $contentHash): bool {
        $key = "channel:{$channelId}:{$contentHash}";
        
        // Check if identical content was recently broadcast
        if ($this->cache->has($key)) {
            return false; // Duplicate content
        }
        
        $this->cache->set($key, true, 3600); // 1 hour
        return true;
    }
}
```

### 6.3 Business Message Deduplication

```php
class BusinessMessageDeduplication {
    public function shouldProcessBusinessMessage(string $connectionId, int $messageId): bool {
        $key = "business:{$connectionId}:msg:{$messageId}";
        
        // Check if already processed
        if ($this->processed->has($key)) {
            return false;
        }
        
        $this->processed->add($key);
        return true;
    }
}
```

---

## 7. Implementation Priority

### Phase 1: Core Singleton (Week 1)
- [ ] `SingletonPoller` per bot token
- [ ] `SessionRouter` routes updates to sessions
- [ ] Basic `BinderRegistry` with query→action binding

### Phase 2: State Machine (Week 2)
- [ ] `StateMachine` per user session
- [ ] Valid transitions with guards
- [ ] Persistence with versioning

### Phase 3: Loop Detection (Week 3)
- [ ] `LoopDetector` with action graph
- [ ] Cycle detection algorithms
- [ ] Cooldown/dedup policies

### Phase 4: Telegram Integration (Week 4)
- [ ] `SingletonPoller` with 409 handling
- [ ] `BusinessConnectionHandler`
- [ ] `ChannelEventDispatcher`

### Phase 5: Versioning & Polish (Week 5)
- [ ] `ProgramVersionManager`
- [ ] Migration system
- [ ] Rollback capability
- [ ] Integration tests

---

## 8. Testing Strategy

### 8.1 Unit Tests
- State machine valid/invalid transitions
- Query engine binding resolution
- Loop detector cycle detection
- Policy cooldown/dedup behavior

### 8.2 Integration Tests
- Multiple sessions per bot token
- Business connection lifecycle
- Channel post broadcast
- Loop detection in A→B→A scenarios

### 8.3 Property-Based Tests
- State machine: all valid transitions reachable
- Loop detector: no false positives/negatives
- Version migration: round-trip compatibility

---

## 9. Configuration

```php
// config/telegram_multi_session.php
return [
    'poller' => [
        'max_retries' => 3,
        'retry_delay_ms' => 1000,
        'timeout_seconds' => 30,
    ],
    'session' => [
        'max_sessions_per_bot' => 10000,
        'session_ttl_seconds' => 3600,
        'cleanup_interval_seconds' => 300,
    ],
    'loop_detector' => [
        'cycle_window_ms' => 30000,      // 30 seconds
        'max_cycle_length' => 10,
        'default_cooldown_ms' => 5000,
        'dedup_window_ms' => 5000,
    ],
    'state_machine' => [
        'default_timeout_seconds' => 300,
        'persist_interval_seconds' => 60,
    ],
    'versioning' => [
        'auto_migrate' => true,
        'backup_before_migrate' => true,
        'max_rollback_versions' => 3,
    ],
];
```

---

## 10. Conclusion

This architecture solves the core Telegram multi-session challenges:

1. **409 Conflict** → Singleton poller per token
2. **Duplicate updates** → Session router + dedup policies
3. **Action loops** → Query engine + loop detector
4. **State management** → Per-user state machine with valid transitions
5. **Business bots** → Dedicated connection handler
6. **Channels** → Event-driven dispatcher with dedup
7. **Upgrades** → Versioned state with migration/rollback

The design follows Telegram's documented patterns (ConversationHandler, BusinessConnection, JobQueue) while adding the critical loop prevention and versioning layers needed for production reliability.

---

*Document compiled 2026-10-20. Sources: Telegram Bot API official docs, python-telegram-bot ConversationHandler, BusinessConnection API, Industry patterns from python-telegram-bot, grammY, telegraf, BotMux, claude-telegram-gateway.*