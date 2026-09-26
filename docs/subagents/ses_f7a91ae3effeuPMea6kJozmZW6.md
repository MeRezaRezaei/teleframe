# Subagent report `ses_f7a91ae3effeuPMea6kJozmZW6`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f7a91db63ffe9ZVs7eUAOvEgCd`
- title: Explore repo structure (@explore subagent)
- started: 2026-09-09T09:09:54Z
- messages: 7
- tokens in/out/reasoning: 120278/5317/0

---

Here is the complete research report of the teleframe repository.

---

## 1. Directory Structure

### Top-level (`/home/me/Documents/projects/tele/teleframe/`)

```
.env, .git/, .github/, .gitignore, .opencode/, .phpunit.cache/,
.phpunit.result.cache, .superpowers/, .worktrees/, AGENTS.md, bin/,
CHANGELOG.md, composer.json, composer.lock, CONTRIBUTING.md, docs/,
examples/, generated/, LICENSE, llms.txt, migrations/, phpstan.neon.dist,
phpunit.xml.dist, README.md, schema/, SECURITY.md, skills/, src/, tests/, vendor/
```

### `src/` subdirectories

```
Bot/   Core/   Laravel/   Schema/   Teleframe/
```

### `src/Schema/` (the schema pipeline)

```
config/   Eloquent/   Generator/   schema/   SchemaArtifacts.php   skills/
```

### `src/Schema/Generator/`

```
CodeWriter.php   DtoGenerator.php   FactoryGenerator.php   Manifest.php
MigrationGenerator.php   Model/   ModelGenerator.php   Naming.php
SchemaRegenerator.php   TeleframeSchemeLoader.php   TlCanon.php
TlParseException.php   TlParser.php   TlRegenerateException.php
```

### `src/Schema/Eloquent/`

```
AccountContext.php   AccountScope.php   AccountScoped.php   HasTlChildren.php
PeerIdTool.php   PeerResolution.php   TlAnchorModel.php   TlInstanceModel.php
```

### `tests/` subdirectories

```
Backfill/   Backup/   Bot/   BotMap/   Bus/   Concerns/   Console/   Core/
Daemon/   Handler/   Identity/   Ingest/   Laravel/   Message/   MiniApp/
Pg/   Schema/   Stage/   Standalone/   Support/
```

### `tests/Ingest/` contents

```
Concerns/   EntityAggregatorTest.php   IdentityLockTest.php   IngestResponseTest.php
IngestTestCase.php   InjectableClockTest.php   NestedIngestTest.php
PayloadWalkerTest.php   RouteIdempotencyTest.php   TeleclientTest.php
UpdateIngestorDispatchTest.php   UpdateIngestorTest.php
```

### `tests/Ingest/Concerns/`

```
HasNestedUpdateFixtures.php   RunsMigrations.php
```

### `tests/Schema/` contents

```
AccountIsolationTest.php   DtoGeneratorTest.php   FactoryGeneratorTest.php
fixtures/   GeneratedLoadTest.php   MetamodelFromTeleframeTest.php
MigrationGeneratorTest.php   ModelGeneratorTest.php   NamingTest.php
PeerIdToolTest.php   PeerResolutionTest.php   PortSmokeTest.php
RegenerationGoldenTest.php   ScaffoldTest.php   SchemaArtifactsTest.php
SchemaRegeneratorTest.php   ShipDialGoldenTest.php   SkillFilesTest.php
TestCase.php   TlMetamodelTest.php   TlParserTest.php
```

### `generated/` subdirectories

```
Data/   Factories/   migrations/   Models/   schema-manifest.json
```

### `generated/Models/` (2928 entries total)

All files follow the pattern `Tl*.php`. Key examples:
- `TlMessage.php`, `TlMessageMessage.php`, `TlMessageMedia.php`, `TlMessageMessageEntities.php`
- `TlUser.php`, `TlUserUser.php`, `TlChat.php`, `TlChatChannel.php`
- `TlPeer.php`, `TlPeerPeerUser.php`, `TlPeerPeerChannel.php`
- `TlUpdate.php`, `TlUpdateUpdateNewMessage.php`
- Plus ~2900 more generated model files

### `migrations/` (100+ files, all dated `2026_08_28_000XXX`)

Pattern: `YYYY_MM_DD_NNNNNN_create_tl_<namespace>_<table>_table.php`
Plus one exception: `2026_09_08_000100_create_tl_user_bindings_table.php`

---

## 2. `tests/Schema/ModelGeneratorTest.php` (294 lines)

**Full contents provided above.** Key patterns:
- Extends `PHPUnit\Framework\TestCase` (NOT the Testbench TestCase)
- Uses `final class` with `declare(strict_types=1)`
- Namespace: `MeRezaRezaei\Teleframe\Tests\Schema`
- Tests use inline TL scheme strings via `generateFromString()` helper
- Asserts generated PHP string content: `assertStringContainsString`, `assertStringNotContainsString`
- Tests cover: anchor models, ctor models, vector child methods, belongsTo, reverse hasMany, PeerResolution trait, AccountScoped trait, determinism, PHP validity, duplicate-use guards
- Helper method `importsOf()` parses use statements for duplicate detection
- All test methods follow `test_*` naming (snake_case with `test_` prefix)

---

## 3. `tests/Ingest/NestedIngestTest.php` (238 lines)

**Full contents provided above.** Key patterns:
- `final class NestedIngestTest extends IngestTestCase`
- Uses `HasNestedUpdateFixtures` trait
- Constants: `FIXTURE_ACCOUNT = 7`, `FIXTURE_CHANNEL_ID = 1737473577`, `FIXTURE_USER_ID = 501558149`
- `ingestTree()` helper: calls `UpdateIngestor->ingest()` 3 times (channel, user, updateNewMessage)
- Tests: full tree ingestion, entity child row ordering, UpdateStored event, tenant isolation, re-ingest idempotency, root-without-constructor error
- Uses `self::assertSame`, `self::assertInstanceOf`, `self::assertTrue`, `self::assertCount`, `self::assertSame(array)` patterns
- References model classes directly from `MeRezaRezaei\Teleframe\Schema\Generated\Models\*`
- Uses `Illuminate\Support\Facades\Event::fake([UpdateStored::class])` for event testing

---

## 4. `tests/Ingest/IngestTestCase.php` (28 lines)

**Full contents provided above.** Key patterns:
- Abstract class extending `MeRezaRezaei\Teleframe\Tests\Schema\TestCase`
- Uses `RunsMigrations` trait
- `getEnvironmentSetUp()` calls `$this->defineIngestDatabase($app)` (SQLite :memory:)
- `setUp()` calls `$this->migrateIngestSurface()` (runs all migrations)

---

## 5. `tests/Ingest/Concerns/HasNestedUpdateFixtures.php` (97 lines)

**Full contents provided above.** Key patterns:
- Trait providing 3 fixture constants (`FIXTURE_ACCOUNT`, `FIXTURE_CHANNEL_ID`, `FIXTURE_USER_ID`)
- 3 static methods returning fixture arrays: `channelPayload()`, `userPayload()`, `updateNewMessagePayload()`
- Payloads are raw TL wire arrays with `_` constructor keys, `flags` ints, nested peer objects, vector-of-objects entities
- Shared 1:1 with Postgres mirror track (`tests/Pg/FullMirrorPgTest`)

---

## 6. `generated/Models/` (2928 files)

All model files follow these patterns:

**Anchor models** (e.g., `TlMessage.php`, `TlUser.php`, `TlChat.php`, `TlPeer.php`, `TlUpdate.php`, `TlMessageMedia.php`):
- `final class Tl<Type> extends TlAnchorModel`
- `use AccountScoped;`
- `$guarded = [];`
- Reverse `hasMany` methods for incoming references

**Instance/ctor models** (e.g., `TlMessageMessage.php`, `TlUserUser.php`, `TlChatChannel.php`, `TlUpdateUpdateNewMessage.php`):
- `final class Tl<Type><Ctor> extends TlInstanceModel`
- `use HasFactory, HasTlChildren; use AccountScoped;`
- `$guarded = [];`
- `$casts` array mapping column types
- `BelongsTo` methods for object-ref params
- `HasMany` via `tlChild()` for vector params
- `PeerResolution` trait for Peer/InputPeer refs (when applicable)

**Child vector models** (e.g., `TlMessageMessageEntities.php`):
- `final class Tl<Type><Ctor><Param> extends TlAnchorModel`
- `use AccountScoped;`
- `$timestamps = false;`
- `$guarded = [];`

---

## 7. Plan File (571 lines)

**Full contents provided above.** Summary:
- **Goal:** Mirror Telegram's real ID engineering through the generated pipeline
- **3 Tasks:** (1) Peer canonical long + account isolation + unique keys, (2) Generated relations (belongsTo, hasMany, PeerResolution), (3) Cross-account queries + ingest dedup
- **Each task has 5 sub-steps:** Write failing test, verify FAIL, implement, verify PASS, commit
- Key files created: `PeerIdTool.php`, `AccountContext.php`, `AccountScope.php`, `AccountScoped.php`, `PeerResolution.php`
- Key files modified: `MigrationGenerator.php`, `ModelGenerator.php`, `UpdateIngestor.php`, `TeleframeServiceProvider.php`

---

## 8. Schema/Eloquent Classes

### `AccountContext.php` (97 lines)
Container singleton carrying the current account ID. Static API: `current()`, `for(int, callable)`, `set(int)`, `reset()`. Uses a nesting stack for `for()`. Falls back to `config('teleframe.primary_account_id')`.

### `AccountScope.php` (31 lines)
Global Eloquent scope filtering by `account_id = AccountContext::current()`. No-op when no context is active.

### `AccountScoped.php` (64 lines)
Bootable trait applied to every generated model. Boots `AccountScope`. Provides: `scopeForAccount()`, `scopeAcrossAccounts()`, static `forAccount(int)`, static `acrossAccounts()`.

### `PeerIdTool.php` (55 lines)
Canonical peer-to-long encoding: `userLong(int) => +id`, `chatLong(int) => -id`, `channelLong(int) => -(2^32) - id`. Decoding by value ranges: `>0` = user, `<-(2^32)` = channel, `else` = chat. Methods: `userLong()`, `chatLong()`, `channelLong()`, `decode()`, `isUser()`.

### `PeerResolution.php` (99 lines)
Trait for models with peer-long columns. Provides: `scopeWherePeerLong()`, `scopeWherePeerIsUser/Chat/Channel()`, `resolvePeerModel(string $col, ?array $classMap)` which decodes the long and queries the matching anchor model. Default class map: `TlUser`, `TlChat`, `TlChannel`.

### `HasTlChildren.php` (25 lines)
Trait providing `tlChild(string $related, string $foreignKey = 'parent_id'): HasMany` with `orderBy('idx')`.

### `TlAnchorModel.php` (33 lines)
Abstract base for anchor models. UUIDv7 PK on create. `$incrementing = false`, `$keyType = 'string'`. Accessor `getConstructorIdAttribute()`.

### `TlInstanceModel.php` (15 lines)
Extends `TlAnchorModel`, uses `HasTlChildren`.

---

## 9. `composer.json` Autoload Config

```json
"autoload": {
    "psr-4": {
        "MeRezaRezaei\\Teleframe\\Core\\": "src/Core/",
        "MeRezaRezaei\\Teleframe\\Bot\\": "src/Bot/",
        "MeRezaRezaei\\Teleframe\\Laravel\\": "src/Laravel/",
        "MeRezaRezaei\\Teleframe\\Schema\\": "src/Schema/",
        "MeRezaRezaei\\Teleframe\\": "src/Teleframe/",
        "MeRezaRezaei\\Teleframe\\Schema\\Generated\\": "generated/"
    }
},
"autoload-dev": {
    "psr-4": {
        "MeRezaRezaei\\Teleframe\\Tests\\": "tests/"
    }
}
```

Key: `MeRezaRezaei\Teleframe\Schema\Generated\` maps to `generated/` (top-level), so all models in `generated/Models/` are accessed as `MeRezaRezaei\Teleframe\Schema\Generated\Models\Tl*`.

---

## 10. Generated Model Structure Patterns

### `TlMessageMessage.php` (124 lines)
- `final class TlMessageMessage extends TlInstanceModel`
- Traits: `HasFactory, HasTlChildren`, `AccountScoped`, `PeerResolution`
- Table: `tl_message_message`
- `$casts`: 37 entries (flags, bools, ints, strings for all TL params)
- 2 vector child methods: `entities()`, `restrictionReason()` via `tlChild()`
- 8 belongsTo methods: `fwdFrom()`, `replyTo()`, `media()`, `replyMarkup()`, `replies()`, `reactions()`, `factcheck()`, `suggestedPost()`, `richMessage()`
- No PeerResolution import visible (the Peer refs are handled by the trait)

### `TlMessageMedia.php` (82 lines)
- `final class TlMessageMedia extends TlAnchorModel` (anchor)
- Traits: `AccountScoped`
- Table: `tl_message_media`
- 12 reverse `hasMany` methods (e.g., `media()` -> `TlMessageMessage`, `replyMedia()` -> `TlMessageReplyHeaderMessageReplyHeader`, etc.)

### `TlMessageMessageEntities.php` (26 lines)
- `final class TlMessageMessageEntities extends TlAnchorModel`
- Traits: `AccountScoped`
- Table: `tl_message_message__entities`
- `$timestamps = false`
- `$casts = []` (empty - child rows hold no typed columns beyond parent_id/idx/value)

### `TlMessage.php` (133 lines)
- Anchor for TL type Message
- 17 reverse `hasMany` methods referencing all constructors that take a Message ref

### `TlUpdateUpdateNewMessage.php` (36 lines)
- Instance model for `updateNewMessage` constructor
- `$casts`: `pts`, `pts_count` as int
- Single `belongsTo`: `message()` -> `TlMessage`

### `TlUserUser.php` (114 lines)
- 30+ `$casts` entries (many bool flags)
- 2 vector children: `restrictionReason()`, `usernames()`
- 6 `belongsTo` methods: `photo()`, `status()`, `emojiStatus()`, `storiesMaxId()`, `color()`, `profileColor()`
- `color()` and `profileColor()` both point to `TlPeerColor::class`

### `TlChatChannel.php` (120 lines)
- 30+ `$casts` entries (many bool flags)
- 2 vector children: `restrictionReason()`, `usernames()`
- 7 `belongsTo` methods: `photo()`, `adminRights()`, `bannedRights()`, `defaultBannedRights()`, `storiesMaxId()`, `color()`, `profileColor()`, `emojiStatus()`

---

## Summary of Architecture

The teleframe repository implements a deterministic code-generation pipeline for Telegram's TL schema:

1. **TL Schema** (`schema/sources/*.tl`) is parsed by `TlParser` into a metamodel
2. **ModelGenerator** produces Eloquent models (anchor/instance/child hierarchy)
3. **MigrationGenerator** produces Laravel migrations
4. **UpdateIngestor** walks nested TL wire payloads bottom-up, writing anchor/instance/child rows with account-scoped tenancy
5. **AccountScope/AccountContext** provides global query isolation per tenant
6. **PeerIdTool** encodes Telegram's peer types as canonical int64 longs
7. **PeerResolution** provides scope helpers and model resolution for peer-long columns
8. All generated artifacts carry `@generated` markers and are regenerated via `php bin/regenerate`
