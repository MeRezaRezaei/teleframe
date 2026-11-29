# Teleframe Project Standards - Based on Industry Research

**Version:** 1.1
**Date:** 2026-10-20
**Sources:** Telegram MTProto Client Research, PHP/Laravel Testing Standards Research, Telegram Multi-Session Architecture Research

---

## 1. Telegram MTProto Client Standards

### 1.1 Connection Management (Mandatory)

| Standard | Requirement | Rationale |
|----------|-------------|-----------|
| **Per-request timeout** | All MTProto RPC calls must have configurable deadline (default 30s) | Prevents indefinite hangs during connection drops |
| **Bounded retries** | Max 3 reconnection attempts with exponential backoff (1s, 2s, 4s) | Prevents infinite retry loops |
| **Per-invoke AbortSignal** | All RPC calls accept `timeoutMs` / `AbortSignal` parameter | Allows callers to bound latency |
| **No infinite retries** | `connectionRetries` and `reconnectRetries` must have finite max (default 3) | Prevents resource exhaustion |

### 1.2 IPv6 Handling (Mandatory)

| Standard | Requirement | Rationale |
|----------|-------------|-----------|
| **IPv6 detection** | Detect unstable IPv6 at connection time | Prevents 30-second reconnection loops |
| **Graceful degradation** | Auto-disable IPv6 after 2 consecutive connection failures | Prevents 30-second reconnection loops |
| **Config option** | `disable_ipv6` config flag for forced IPv4-only mode | Operator control for problematic networks |

### 1.3 Secondary DC Connection Management (Mandatory)

| Standard | Requirement | Rationale |
|----------|-------------|-----------|
| **Explicit lifecycle** | Separate connection pool for secondary DCs (file downloads) | File downloads use different DCs |
| **Normal shutdowns** | Secondary DC shutdowns treated as normal, not errors | Telegram behavior |
| **Auto-reconnect** | Auto-reestablish secondary DC when next file download needed | Transparent to application |

### 1.4 FloodWait & Rate Limit Handling (Mandatory)

| Standard | Requirement | Rationale |
|----------|-------------|-----------|
| **Auto-sleep threshold** | Configurable `flood_sleep_threshold` (default 20s) | Auto-handle FloodWaitError < threshold |
| **Exponential backoff** | 429 handling: wait `retry_after` + 1s, then 2x, 4x, 8x... | Respects Telegram limits |
| **Rate limit awareness** | Track ~30 msg/s diff chats, ~20 msg/min same group | Prevents 429 errors |

### 1.5 Duplicate Polling Detection (Mandatory)

| Standard | Requirement | Rationale |
|----------|-------------|-----------|
| **409 Conflict detection** | Detect "Conflict: terminated by other getUpdates request" | Prevents crash on second instance |
| **Graceful exit** | Log and exit cleanly on 409 (not crash) | Clean multi-instance handling |
| **PID file locking** | Optional PID file to prevent duplicate starts | Operator convenience |

### 1.6 Crash Handlers (Mandatory for All Entry Points)

```php
// Mandatory in every teleframe entry point (daemon, bot, artisan command)
PcntlSignalHandler::install();
process.on('unhandledRejection', (err) => logger.error('Unhandled rejection', err));
process.on('uncaughtException', (err) => logger.error('Uncaught exception', err));
```

### 1.7 Group Chat Protection (For Bots)

```php
// Middleware: block commands in non-private chats
$bot->use(async (ctx, next) => {
    if (ctx.chat?.type !== 'private' && ctx.message?.text?.startsWith('/')) {
        await ctx.reply('This bot only works in private messages. DM me directly!');
        return;
    }
    return next();
});
```

### 1.8 Conversation /cancel Command (Mandatory)

```php
// Every bot must implement /cancel
$bot->command('cancel', async (ctx) => {
    await ctx.conversation.exit();
    await ctx.reply('Cancelled. Use /help to see available commands.');
});
```

### 1.9 Login Rate Limiting (For PIN-based Auth)

| Standard | Requirement |
|----------|-------------|
| **Max attempts** | 5 failed PIN attempts |
| **Lockout duration** | 15 minutes per Telegram ID |
| **Storage** | Redis with TTL |

### 1.10 Database Schema Discipline (Mandatory)

| Checklist Item | Enforcement |
|----------------|-------------|
| Every INSERT/SELECT column exists in CREATE TABLE | Migration validation in CI |
| NOT NULL columns never inserted as null | Optional features = NULLABLE columns |
| Every SELECTed column exists in migration | Migration validation in CI |
| Run migrations BEFORE starting bot/daemon | Startup check in all entry points |

---

## 2. Telegram Multi-Session Architecture Standards (Mandatory)

Based on: Telegram Bot API official docs, python-telegram-bot ConversationHandler, BusinessConnection API, Industry patterns

### 2.1 Singleton Poller Pattern (Mandatory)

| Standard | Requirement | Rationale |
|----------|-------------|-----------|
| **Singleton per bot token** | Exactly ONE `getUpdates` poller per bot token | Prevents 409 Conflict: terminated by other getUpdates request |
| **PID file locking** | Optional PID file to prevent duplicate starts | Operator convenience |
| **Graceful 409 handling** | Detect 409, log, exit cleanly (not crash) | Clean multi-instance handling |

```php
// Implementation: src/Telegram/MultiSession/SingletonPoller.php
class SingletonPoller {
    private static array $instances = [];
    
    public static function getPoller(string $botToken): Poller {
        return self::$instances[$botToken] ??= new Poller($botToken);
    }
}
```

### 2.2 Session Router (Mandatory)

| Standard | Requirement | Rationale |
|----------|-------------|-----------|
| **Per-session routing** | Route updates by (bot_token, user_id, chat_id) | Isolate multi-session updates |
| **Business connection support** | Handle `updateBotNewBusinessMessage`, `updateBotEditBusinessMessage`, `updateBotDeleteBusinessMessage` | Bot assistants receive user's updates |
| **Channel event dispatch** | Event-driven broadcast with deduplication | Channels are event-driven, not conversational |

```php
// Implementation: src/Telegram/MultiSession/SessionRouter.php
class SessionRouter {
    public function route(Update $update): void {
        $sessionKey = $this->getSessionKey($update);
        $session = $this->sessionStore->getOrCreate($sessionKey);
        $session->handle($update);
    }
}
```

### 2.3 Enhanced Singleton Handler (Mandatory)

The handler is the central coordination point with three sub-components:

#### 2.3.1 Query Engine (Binder Registry)

```php
// src/Telegram/MultiSession/QueryEngine/QueryContract.php
interface QueryContract {
    public function getQuery(): Query;
    public function getAction(): Action;
    public function getPolicy(): Policy;
    public function getVersion(): string;
}
```

| Component | Requirement | Rationale |
|-----------|-------------|-----------|
| **Declarative bindings** | Query → Action with Policy | Separates "what to watch" from "what to do" |
| **Policy enforcement** | Cooldown, deduplication, cycle breaking | Prevents action loops |
| **Versioned contracts** | Every binding has schema version | Safe upgrades |

#### 2.3.2 State Machine (Per-User)

```php
// src/Telegram/MultiSession/StateMachine/StateMachine.php
interface StateMachine {
    public function getState(string $userId): State;
    public function transition(string $userId, Transition $t): State;
    public function getValidTransitions(State $current): array;
    public function isValidTransition(State $from, State $to): bool;
}
```

| Standard | Requirement | Rationale |
|----------|-------------|-----------|
| **Per-user state** | State keyed by (bot_token, user_id) | Isolate conversations |
| **Valid transitions only** | Guard functions prevent invalid transitions | Prevents invalid state |
| **Timeouts** | Auto-expire stale states | Prevents stuck conversations |
| **Persistence** | Versioned state with schema | Safe upgrades |

#### 2.3.3 Loop Detector (Cycle Prevention)

```php
// src/Telegram/MultiSession/LoopDetector/LoopDetector.php
class LoopDetector {
    public function recordExecution(string $actionId, ?string $triggeredBy): void;
    public function wouldCreateCycle(string $actionId, string $proposedTrigger): bool;
    public function breakCycle(CycleReport $report): void;
}
```

| Standard | Requirement | Rationale |
|----------|-------------|-----------|
| **Action graph** | Track action → triggered_by relationships | Detect A→B→A cycles |
| **Cycle breaking** | Cooldown/dedup on detected cycles | Prevents infinite loops |
| **Audit trail** | Log all executions with triggers | Debugging & compliance |

### 2.4 Telegram Pattern Integration (Mandatory)

| Pattern | Implementation | Reference |
|---------|---------------|-----------|
| **ConversationHandler** | State machine with entry_points, states, fallbacks | python-telegram-bot |
| **BusinessConnection** | Handle `updateBotBusinessConnect`, `updateBotNewBusinessMessage` | Bot API 9.0+ |
| **JobQueue** | Scheduled tasks, daily/interval jobs | APScheduler wrapper |
| **MessageEntity** | UTF-16 offsets, 4096 limit, entity-based formatting | Bot API |

### 2.5 Loop Prevention Strategies (Mandatory)

| Scenario | Prevention | Implementation |
|----------|------------|----------------|
| **A→B→A message loop** | Cooldown + dedup per (sender, receiver, action) | 5s window, 10s cooldown |
| **Channel broadcast dedup** | Content hash per channel | 1hr cache |
| **Business message dedup** | Per (connection_id, message_id) | Processed set |

### 2.6 Versioning System (Mandatory)

```php
// src/Telegram/MultiSession/Versioning/ProgramVersionManager.php
interface VersionedProgram {
    public function getVersion(): string;
    public function getSchemaVersion(): string;
    public function migrateFrom(string $fromVersion): void;
    public function rollbackTo(string $toVersion): void;
}
```

| Standard | Requirement | Rationale |
|----------|-------------|-----------|
| **SemVer for programs** | 1.2.3 format | Clear version ordering |
| **Schema versioning** | Separate schema version | Independent data migrations |
| **Migration scripts** | Up/Down per version | Safe upgrades/rollbacks |
| **Auto-backup** | Before every migration | Recovery on failure |
| **Rollback capability** | Down migrations tested | Quick recovery |

### 2.7 Program Versioning Configuration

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
    ],
    'loop_detector' => [
        'cycle_window_ms' => 30000,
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

## 3. Testing Standards (Mandatory)

### 2.1 Test Organization

```
tests/
├── Feature/          # Integration tests (bootstrapped Laravel)
│   ├── Bus/
│   ├── Ingest/
│   ├── Backup/
│   └── ...
├── Unit/             # Isolated unit tests (no framework boot)
│   ├── Core/
│   ├── Schema/
│   └── ...
└── Pest.php          # Pest configuration
```

### 2.2 Test Types & Attributes

| Type | Attribute | Bootstraps Laravel | Use For |
|------|-----------|-------------------|---------|
| **Feature** | (none) | Yes | HTTP, DB, full flows |
| **Unit** | `#[UnitTest]` | No | Pure logic, value objects |

```php
<?php
use Illuminate\Foundation\Testing\Attributes\UnitTest;
use Tests\TestCase;

class StreamSchemaTest extends TestCase
{
    #[UnitTest]
    public function test_key_label_concatenation_format_is_exact(): void
    {
        // Runs WITHOUT booting Laravel - FAST
    }
}
```

### 2.3 Parallel Testing (Mandatory)

```bash
# CI runs ALL tests in parallel
php artisan test --parallel --processes=4

# Local development
vendor/bin/pest --parallel
```

**CI Configuration:**
- 4 processes (adjust for runner cores)
- Laravel auto-creates `db_test_1`, `db_test_2`, etc.
- Each process gets unique `ParallelTesting::token()`

### 2.4 Mutation Testing Gate (Mandatory)

**Configuration (`infection.json5`):**
```json5
{
  "$schema": "vendor/infection/infection/resources/schema.json",
  "source": { "directories": ["src"] },
  "mutators": { "@default": true },
  "minMsi": 70,
  "minCoveredMsi": 85
}
```

**CI Gate Command:**
```bash
vendor/bin/infection \
  --threads=max \
  --git-diff-lines \
  --git-diff-base=origin/main \
  --logger-github \
  --min-covered-msi=85
```

**Quality Gates:**
- `minCoveredMsi: 85` - Tests must catch 85% of mutations in covered code
- `minMsi: 70` - Overall mutation score floor
- PR-scope mutation (`--git-diff-lines`) for fast CI

### 2.4 Per-Scope Mutation Gates

| Scope | Config | Target |
|-------|--------|--------|
| **Entity** | `infection/entity.json5` | Covered MSI ≥ 85% |
| **Bus** | `infection/bus.json5` | Covered MSI ≥ 80% |
| **Schema** | `infection/schema.json5` | Covered MSI ≥ 80% |
| **Ingest** | `infection/ingest.json5` | Covered MSI ≥ 80% |

### 2.5 Test Speed Targets

| Suite | Target | Command |
|-------|--------|---------|
| Unit tests | < 5 seconds | `php artisan test --testsuite=Unit` |
| Feature tests | < 60 seconds | `php artisan test --testsuite=Feature` |
| Full suite (parallel) | < 120 seconds | `php artisan test --parallel` |
| Mutation (CI, diff scope) | < 10 minutes | `vendor/bin/infection --threads=max --git-diff-lines` |
| Slowest single test | < 2 seconds | `php artisan test --profile` |

### 2.6 Profiling & Monitoring

```bash
# Identify slowest tests weekly
php artisan test --profile

# Mutation testing with coverage reuse (faster CI)
XDEBUG_MODE=coverage php artisan test --coverage
vendor/bin/infection --coverage=build/coverage --skip-initial-tests
```

### 2.7 Naming Convention

```php
// Pest
test('user can register with valid data', fn() => ...);
test('user cannot register with duplicate email', fn() => ...);

// PHPUnit
public function test_user_can_register_with_valid_data(): void
public function test_user_cannot_register_with_duplicate_email(): void
```

**Pattern:** `test_<action>_<condition>_<expected_result>`

### 2.8 Data Providers for Parameterized Tests

```php
#[DataProvider('registrationCases')]
public function test_registration_validation(array $data, bool $shouldPass): void
{
    // ...
}

public static function registrationCases(): array
{
    return [
        'valid' => [['email' => 'test@example.com', 'password' => 'secret'], true],
        'invalid_email' => [['email' => 'not-email', 'password' => 'secret'], false],
        'short_password' => [['email' => 'test@example.com', 'password' => '123'], false],
    ];
}
```

### 2.9 Anti-Patterns (Forbidden)

| Anti-Pattern | Why Forbidden | Enforcement |
|--------------|---------------|-------------|
| `sleep()` in tests | Flaky, slow | Code review + static analysis |
| No assertions | Green but useless | Code review + Infection MSI |
| Testing implementation details | Brittle on refactor | Code review |
| Shared database state | Flaky, order-dependent | `RefreshDatabase` or `DatabaseTransactions` |
| No parallel testing | Slow CI | CI config mandate |
| Coverage as quality metric | 100% coverage ≠ quality | Infection MSI gate |
| No mutation gate | Weak tests ship | CI gate mandate |

---

## 4. CI/CD Standards

### 3.1 Pipeline Stages

```yaml
# .github/workflows/ci.yml
jobs:
  lint:
    runs-on: ubuntu-latest
    steps:
      - composer install --prefer-dist --no-progress
      - vendor/bin/phpstan analyse --level=5 --no-progress src/
      - vendor/bin/phpcs --standard=phpcs.xml
  
  test:
    runs-on: ubuntu-latest
    steps:
      - php artisan test --parallel --processes=4
  
  mutation:
    runs-on: ubuntu-latest
    needs: test
    steps:
      - vendor/bin/infection --threads=max --git-diff-lines --min-covered-msi=85
  
  static-analysis:
    runs-on: ubuntu-latest
    steps:
      - vendor/bin/phpstan analyse --level=5 --no-progress src/
      - vendor/bin/psalm --no-cache
```

### 3.2 Credential Scanning (Mandatory)

```bash
# Runs in CI on every push
php bin/scan-credentials.php
```

### 3.3 Shard Verification (Mandatory)

```bash
# Runs in CI to ensure test partitioning
php bin/verify-shard-partition.php
```

---

## 5. Code Quality Gates

### 4.1 Static Analysis (Mandatory)

```bash
# PHPStan Level 5 (minimum)
vendor/bin/phpstan analyse --level=5 --no-progress src/

# Psalm (optional but recommended)
vendor/bin/psalm --no-cache
```

### 4.2 Code Style (Mandatory)

```bash
# PHP_CodeSniffer
vendor/bin/phpcs --standard=phpcs.xml src/ tests/
```

### 4.3 Regeneration Idempotence (Mandatory)

```bash
# Schema regeneration must be idempotent
php bin/regenerate --out=/tmp/regen-a && php bin/regenerate --out=/tmp/regen-b && diff -r /tmp/regen-a /tmp/regen-b
```

---

## 6. Documentation Standards

### 5.1 Research Documentation

All significant research must be documented in `docs/research/`:
- `telegram-mtproto-pains.md` - MTProto client issues
- `testing-standards.md` - Testing methodology
- Additional research as needed

### 5.2 Decision Records

Significant architectural decisions recorded in `docs/decisions/` with format:
- What was decided
- Why (referencing research)
- Alternatives considered
- Consequences

---

## 7. Enforcement

### 6.1 Code Review Checklist

Every PR must verify:
- [ ] Tests added for new behavior (Feature or Unit with `#[UnitTest]`)
- [ ] Mutation gate passes locally (`composer mutants:gate 85`)
- [ ] Static analysis passes (`vendor/bin/phpstan analyse --level=5`)
- [ ] Code style passes (`vendor/bin/phpcs`)
- [ ] No `sleep()` in tests
- [ ] No implementation-detail testing
- [ ] Parallel test compatibility verified

### 7.2 CI Gates (All Must Pass)

| Gate | Command | Failure = Block PR |
|------|---------|-------------------|
| Lint | `vendor/bin/phpcs` | Yes |
| Static Analysis | `vendor/bin/phpstan analyse --level=5` | Yes |
| Unit Tests | `php artisan test --testsuite=Unit` | Yes |
| Feature Tests | `php artisan test --testsuite=Feature` | Yes |
| Mutation (Entity) | `composer mutants:gate 85` | Yes |
| Mutation (Bus) | `TELEFRAME_INFECTION_SCOPE=bus vendor/bin/infection ...` | Yes |
| Mutation (MultiSession) | `TELEFRAME_INFECTION_SCOPE=multisession vendor/bin/infection ...` | Yes |
| Credential Scan | `php bin/scan-credentials.php` | Yes |
| Shard Verification | `php bin/verify-shard-partition.php` | Yes |
| Regeneration Idempotence | `php bin/regenerate && diff` | Yes |

---

## 8. Version Compatibility (2026)

| Tool | Minimum Version | Purpose |
|------|-----------------|---------|
| PHP | 8.3+ | Required for Infection 0.35+ |
| PHPUnit | 12.x | Test runner |
| Pest | 3.x | Modern test syntax |
| Infection | 0.35+ | Mutation testing |
| pcov | 1.0+ | Fast coverage |
| paratest | 7.x | Parallel execution |
| Laravel | 12.x | Framework |
| PHPStan | 1.10+ | Static analysis |
| PHP_CodeSniffer | 3.x | Code style |

---

## 9. Conclusion

These standards are derived from **real production failures** documented in the industry research. They are not arbitrary preferences — each standard addresses a specific, documented failure mode that has caused production outages, data loss, or security issues in real Telegram MTProto clients and PHP/Laravel applications.

**Adherence is mandatory.** These standards are enforced by CI gates that block merges. Exceptions require documented justification and architect approval.

---

*Standards compiled 2026-10-20 from industry research. Updated 2026-10-20 with Telegram Multi-Session Architecture. Review quarterly or when new failure modes are discovered.*