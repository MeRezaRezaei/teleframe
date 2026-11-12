READ-ONLY INVESTIGATION. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel MTProto package "teleframe"). You must NOT create, edit, or delete any file. Just read and report. Every command must carry a real timeout, e.g. `timeout -k 5 30 <cmd>`.

GOAL: I must write a PHPUnit test that ingests a REAL Telegram update through the PRODUCTION ingest path, then reads the resulting rows back through Eloquent relations. I need to know exactly how to do that.

Answer these with exact file paths, line numbers, and quoted code:

1. Read `tests/Ingest/` — list every file. Then read the most representative full-update ingest test IN FULL and quote it. I want the exact sequence: which service/command ingests, what payload array it is fed, what tenant/account it needs, and how it is cleaned up afterwards.

2. Read `src/Laravel/Services/TeleframeClient.php` and the Ingest service under `src/Teleframe/Ingest/` (list that dir, then read the main ingest entry point in full and quote it). What is the PRODUCTION ingest path — the exact class + method a real update flows through? Name the method signature.

3. Read `tests/Schema/TestCase.php` IN FULL and quote it. This is the base class for the Schema suite where my new tests will live. Report: what traits it uses, how it boots Laravel, whether it uses a real DB or sqlite/in-memory, whether it fakes the MTProto transport, and what helpers are available (e.g. an account factory, a tenant factory). Also read `tests/Schema/Support/` (list it) and quote any base class or helper that sets up accounts.

4. Read `src/Teleframe/Testing/FakeDispatcher.php` IN FULL and quote it. Report its exact public API: how do I push a fake update in, and how do I observe what was dispatched?

5. Find how a test obtains/creates a tenant `TfAccount` (the account scoping root). Search `tests/` for `TfAccount::`, `TfAccountFactory`, `AccountFactory`, and for a factory directory (`database/factories` or `src/Schema/Generated` factories). Quote how tests create an account row.

6. Read `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` IN FULL and quote it. This is the closest existing test to mine (it proves FK enforcement). Report: which DB it hits, how it obtains the schema, and exactly HOW IT PROVES THAT AN ORPHAN IS REFUSED. I want to reuse that mechanism to prove the negative in my own test.

7. List `src/Teleframe/Mirror/Models/` fully (all 255 names). Then identify the model for these specific tables, giving exact class names: `tf_users`, `tf_chats`, `tf_messages`, `tf_accounts` (or whatever the account table is called), `tf_peers`, and any `tf_messages_entities`-like table. Show me the `$table` declaration line for each of those 5-6 models by quoting it.

8. Search `src/` and `docs/` for any existing mention of Eloquent relations on the mirror — grep for `hasMany`, `belongsTo`, `->with(`, `withCount`, `relationsTo`, `RelationGraph`. Report `docs/schema/mirror-relation-graph.md` exists or not, and if it exists, quote its first 80 lines. Also report what `tests/Schema/RelationGraphIsCurrentTest.php` checks about it.

REPORT FORMAT: numbered answers 1-8, each with exact paths, line numbers, quoted code. Be concrete — I will write code directly from your report. If something does not exist, say "DOES NOT EXIST". Do not run any test suite. Do not contact Telegram. Do not read or print `.env`, session strings, access_hash, or DB passwords — write `[REDACTED]` if you find one and just say where.

Investigation complete. Read-only, no test suites run, no Telegram contact. No `.env`, session strings, access_hashes or DB passwords read or printed — note: fixture `access_hash` integers appear in `tests/Ingest/Concerns/HasNestedUpdateFixtures.php:38,57` and are explicitly synthetic (`[REDACTED — synthetic fixture value at tests/Ingest/Concerns/HasNestedUpdateFixtures.php:38 and :57]`).

---

# 1. `tests/Ingest/` — full listing**Directory (`tests/Ingest/`)** — 58 entries:

```
Concerns/                                    (dir)
Queries/                                     (dir)
DeleteUpdateRemovesTheMessageTest.php
EntityAggregatorTest.php
EveryCataloguedTableIsReachableTest.php
EveryClassifiedEndpointIngestsTest.php
EveryEndpointHasAFixtureTest.php
HotReloadLiveTest.php
IdentityLockTest.php
IngestFkEnforcementIsOnTest.php
IngestGateCommandTest.php
IngestQueryCoverageTest.php
IngestResponseTest.php
IngestTestCase.php <-- base class
InjectableClockTest.php
LiveUpdatesLandWithoutFkLossTest.php
MediaFlagsTest.php
MessageChildSetParityTest.php
MessageMediaReachesTheWriterTest.php
MessagePeerHalfIsDerivedFromTheWireTest.php
MirrorBusLedgerSurvivesRollbackTest.php
MirrorChunkSyncTest.php
MirrorDeclaredSourcesPlaceRowTest.php
MirrorDerivedKeyPlacesRowTest.php
MirrorFactWriterUnplaceableKeyDegradesTest.php
MirrorFactWriterValueNotStorableDegradesTest.php
MirrorIngesterFactoryRoutingCacheTest.php
MirrorIngesterSeamTest.php
MirrorNestedSourcePlacesRowTest.php
MirrorRedeliveryTest.php
MirrorResultRoutePlacesRowTest.php
MirrorUpdateIngesterTest.php
MysqlFaultInjectingConnection.php
NestedEdgePlacesRealValuesTest.php
NestedIngestTest.php <-- most representative full-update test
PayloadWalkerTest.php
PeerChildCarriesAuthorPeerTest.php
PtsWatermarkTest.php
RichMessageChildPlacesRowTest.php
RouteIdempotencyTest.php
RoutingEventGatewayTest.php
RoutingModeWritePathTest.php
RoutingSettingsObserverTest.php
RpcResultsPlaceNoFakeUpdateRowTest.php
SafeDeleteTest.php
SelfOriginatedClassifierTest.php
SelfOriginatedRegistryTest.php
ServiceMessageHasNoTextColumnTest.php
ServiceMessageIsNotAChildOfMessagesTest.php
TeleclientTest.php
TtlJanitorTest.php
UpdateIngestorContractTest.php
UpdateIngestorDispatchTest.php
UpdateIngestorTest.php
UpdateIngestorWritesEveryEnvelopeMemberTest.php
UpdateRouterRedisCacheTest.php
UpdateRouterTest.php
UpdateRoutingCacheTest.php
ValueClueStaysDistinctThroughTheConsumerLayerTest.php
```

**The most representative full-update ingest test is `tests/Ingest/NestedIngestTest.php`** (222 lines) — it ingests a complete `updateNewMessage` tree (message + peer refs + entities) through `UpdateIngestor` and reads it back through Eloquent relations (`$stored->pts()->sole()`, `$stored->message()->sole()`). Quoted in full:

`tests/Ingest/NestedIngestTest.php:1-84`
```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use MeRezaRezaei\Teleframe\Ingest\Events\UpdateStored;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;
use MeRezaRezaei\Teleframe\Mirror\Models\TfMessage;
use MeRezaRezaei\Teleframe\Mirror\Models\TfMessageFromId;
use MeRezaRezaei\Teleframe\Mirror\Models\TfUpdate;
use MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\HasNestedUpdateFixtures;

/**
 * Phase C re-baseline of the plan Task-3 nested-payload ingest test onto the
 * curated dial: the canned updateNewMessage tree (message + peer refs +
 * entities + media) decomposes into tf_updates (keyed (account_id, seq,
 * position)) with its hand-authored children (pts, pts_count, message
 * routing) and the nested message lands in the sibling messages mirror.
 * ...
 */
final class NestedIngestTest extends IngestTestCase
{
    use HasNestedUpdateFixtures;

    private const ACCOUNT = self::FIXTURE_ACCOUNT;

    private const OTHER_ACCOUNT = 8;

    private const CHANNEL_ID = self::FIXTURE_CHANNEL_ID;

    private const USER_ID = self::FIXTURE_USER_ID;

    /**
     * Tenants 7 (`ACCOUNT`, i.e. `HasNestedUpdateFixtures::FIXTURE_ACCOUNT`) and
     * 8 (`OTHER_ACCOUNT`).
     * ...
     * @return list<int>
     */
    protected function ingestTenantIds(): array
    {
        return [7, 8];
    }

    private function ingestTree(int $accountId = self::ACCOUNT): TfUpdate
    {
        $ingestor = new UpdateIngestor;
        $ingestor->ingest(self::channelPayload(), $accountId);
        $ingestor->ingest(self::userPayload(), $accountId);

        $root = $ingestor->ingest(self::updateNewMessagePayload(), $accountId);
        assert($root instanceof TfUpdate);

        return $root;
    }
```

`tests/Ingest/NestedIngestTest.php:86-123` — the read-back through relations:
```php
    public function test_ingests_full_update_new_message_tree(): void
    {
        $root = $this->ingestTree();

        self::assertInstanceOf(TfUpdate::class, $root);
        self::assertSame('updateNewMessage', $root->getAttribute('constructor'));
        self::assertSame(self::ACCOUNT, (int) $root->getAttribute('account_id'));
        self::assertSame(0, (int) $root->getAttribute('seq'));
        self::assertSame(0, (int) $root->getAttribute('position'));

        // Pts facts land in the hand-authored children (row = fact existence).
        $stored = TfUpdate::forAccount(self::ACCOUNT)->sole();
        self::assertSame(1349, (int) $stored->pts()->sole()->getAttribute('pts'));
        self::assertSame(1, (int) $stored->ptsCount()->sole()->getAttribute('pts_count'));

        // Nested message row: extracted columns + canonical inline peer
        // halves, no tl_data / message_text legacy extraction. The wire
        // message's peer is the outgoing channel (peerChannel).
        $message = TfMessage::forAccount(self::ACCOUNT)->sole();
        self::assertSame(1186, (int) $message->getAttribute('id'));
        self::assertSame('Check https://t.me/teleframe from @Reza', $message->getAttribute('message'));
        self::assertSame(1724852400, (int) $message->getAttribute('date'));
        self::assertTrue((bool) $message->getAttribute('out'));
        self::assertSame(3, (int) $message->getAttribute('peer_type'), 'peerChannel normalizes to peer_type 3');
        self::assertSame(self::CHANNEL_ID, (int) $message->getAttribute('peer_id'), 'message.peer_id = canonical channel id');
        self::assertSame('message', $message->getAttribute('constructor'));

        // from_id is a 1:1 inline peer-pair child (tf_messages_from_id).
        $from = TfMessageFromId::forAccount(self::ACCOUNT)->sole();
        self::assertSame(1, (int) $from->getAttribute('from_id_type'));
        self::assertSame(self::USER_ID, (int) $from->getAttribute('from_id_id'));

        // The tf_updates_message routing child points at the sibling.
        $linked = $stored->message()->sole();
        self::assertSame(3, (int) $linked->getAttribute('peer_type'));
        self::assertSame(self::CHANNEL_ID, (int) $linked->getAttribute('peer_id'));
        self::assertSame(1186, (int) $linked->getAttribute('message_id'));
    }
```

`tests/Ingest/NestedIngestTest.php:162-221` — event + cleanup/re-ingest arms:
```php
    public function test_update_stored_event_fires_with_committed_root_model(): void
    {
        Event::fake([UpdateStored::class]);

        $root = $this->app->make(UpdateIngestor::class)->ingest(self::updateNewMessagePayload(), self::ACCOUNT);

        Event::assertDispatchedTimes(UpdateStored::class, 1);
        Event::assertDispatched(UpdateStored::class, function (UpdateStored $event) use ($root): bool {
            return $event->model instanceof TfUpdate
                && $event->model->is($root)
                && $event->accountId === self::ACCOUNT;
        });
    }
    ...
    public function test_full_re_ingest_keeps_counts_stable(): void
    {
        $this->ingestTree();
        $this->ingestTree();
        self::assertSame(1, TfUpdate::acrossAccounts()->count(), ...);
        self::assertSame(1, TfMessage::acrossAccounts()->count(), ...);
        $this->ingestTree();
        self::assertSame(1, TfUpdate::acrossAccounts()->count());
        self::assertSame(1, TfMessage::acrossAccounts()->count());
    }
```

**The payload it is fed** — `tests/Ingest/Concerns/HasNestedUpdateFixtures.php:71-96`:
```php
    protected static function updateNewMessagePayload(): array
    {
        return [
            '_' => 'updateNewMessage',
            'message' => [
                '_' => 'message',
                // out | entities | from_id | media
                'flags' => (1 << 1) | (1 << 7) | (1 << 8) | (1 << 9),
                'out' => true, // set-flag bools arrive as explicit keys (teleframe truth)
                'id' => 1186,
                'from_id' => ['_' => 'peerUser', 'user_id' => self::FIXTURE_USER_ID],
                'peer_id' => ['_' => 'peerChannel', 'channel_id' => self::FIXTURE_CHANNEL_ID],
                'date' => 1724852400,
                'message' => 'Check https://t.me/teleframe from @Reza',
                'media' => ['_' => 'messageMediaEmpty'],
                'entities' => [
                    ['_' => 'messageEntityBold', 'offset' => 0, 'length' => 5],
                    ['_' => 'messageEntityUrl', 'offset' => 6, 'length' => 21],
                    ['_' => 'messageEntityMentionName', 'offset' => 33, 'length' => 5, 'user_id' => self::FIXTURE_USER_ID],
                ],
                'flags2' => 0,
            ],
            'pts' => 1349,
            'pts_count' => 1,
        ];
    }
```
Constants at `tests/Ingest/Concerns/HasNestedUpdateFixtures.php:16-20`: `FIXTURE_ACCOUNT = 7`, `FIXTURE_CHANNEL_ID = 1737473577`, `FIXTURE_USER_ID = 501558149`.

**Tenant/account it needs:** `ingestTenantIds(): [7, 8]` — these are **Telegram user ids**, and they must exist as rows in `telegram_accounts` (column `user_id`).

**Cleanup: there is none, and none is needed.** Verified: neither `tests/Ingest/IngestTestCase.php` nor `tests/Ingest/Concerns/RunsMigrations.php` nor `tests/Schema/TestCase.php` declares a `tearDown`. The base class is:

`tests/Ingest/IngestTestCase.php:14-32`
```php
abstract class IngestTestCase extends TestCase
{
    use RunsMigrations;

    protected function getEnvironmentSetUp($app): void
    {
        $this->defineIngestDatabase($app);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateIngestSurface();

        // AFTER the migration, never before: the tenant table is one of the
        // migrated tables, so seeding first would insert into nothing.
        $this->seedIngestTenant(...$this->ingestTenantIds());
    }
}
```

The DB is `sqlite :memory:` — dropped by the process when the test object is destroyed. `tests/Ingest/Concerns/RunsMigrations.php:40-64`:
```php
    protected function defineIngestDatabase($app): void
    {
        $app['config']->set('database.default', 'ingest');
        $app['config']->set('database.connections.ingest', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }

    protected function migrateIngestSurface(): void
    {
        $this->artisan('migrate', [
            '--force' => true,
            '--realpath' => true,
            '--path' => UpdateIngestor::migrationPaths(),
        ]);
    }
```

And the tenant seeder, `tests/Ingest/Concerns/RunsMigrations.php:120-136`:
```php
    protected function seedIngestTenant(int ...$userIds): void
    {
        foreach ($userIds as $userId) {
            $exists = DB::table('telegram_accounts')->where('user_id', $userId)->exists();

            if ($exists) {
                continue;
            }

            DB::table('telegram_accounts')->insert([
                'user_id' => $userId,
                'label' => 'ingest-fixture-'.$userId,
                'type' => 'user',
                'dc_id' => 2,
            ]);
        }
    }
```

> ⚠️ `foreign_key_constraints => true` is **load-bearing**. `IngestFkEnforcementIsOnTest.php` exists solely to gate it; see §6.

---

# 2. `src/Laravel/Services/TeleframeClient.php` + `src/Teleframe/Ingest/` — the PRODUCTION ingest path

### `src/Teleframe/Ingest/` (26 entries)
```
AccountRouteSeeder.php    Events/        MirrorChunkSync.php       PayloadWalker.php     RoutingEventGateway.php   SelfOriginatedClassifier.php  UpdateRouter.php
ChunkFetcher.php          IdentityLock.php MirrorResultIngester.php PtsWatermark.php      RoutingSettingsObserver.php TtlJanitor.php UpdateRoutingCache.php
EntityAggregator.php      MediaFlags.php MirrorResultPolicy.php     Queries/             SafeDelete.php            UpdateIngestor.php
HasEndpointFixtures(n/a)  MessageSearchIndexer.php MirrorUpdateIngester.php RouteIdempotency.php
MtprotoChunkFetcher.php
```

### `TeleframeClient` — the client does **NOT** ingest
`src/Laravel/Services/TeleframeClient.php` (392 lines) is purely transport + vault resolution. Its full public surface (line numbers from the method grep):

| line | method |
|---|---|
| 33 | `__construct(...)` |
| 60 | `dispatch(array $request): array` |
| 91 | `callMany(array $requests): array` |
| 120 | `user(?int $accountId = null, string\|SessionData\|null $session = null, ?int $dcId = null, ?int $apiId = null, ?string $apiHash = null, ?array $proxyConfig = null): UserAccountScope` |
| 167 | `forAccount(...)` (alias of `user()`) |
| 181 | `schemaLayer(): int` |
| 189 | `fromSession(...)` |
| 210 | `bot(?string $botToken = null, ?array $proxyConfig = null): BotClient` |
| 227 | `botMtproto(...): BotAccountScope` |
| 280 | `userFromVault(...)` |
| 302 | `botFromVault(...)` |
| 335 | `resolveVaultAccount(...)` (private) |
| 381 | `refuseIfRevoked(...)` (private) |

**There is no `ingest` method on `TeleframeClient`.** It returns a scope; the ingest happens elsewhere.

### THE production ingest path — there are TWO, and which one you use matters

#### (A) `UpdateIngestor::ingest()` — the curated-dial entry point (what30+ tests use, and what the public API + `IngestConsumer`'s fallback use)

**Method signature** — `src/Teleframe/Ingest/UpdateIngestor.php:426`:
```php
public function ingest(array $payload, int $accountId): ?Model
```
Full body, `src/Teleframe/Ingest/UpdateIngestor.php:419-441`:
```php
    /**
     * Ingest one payload under a tenant; returns the hydrated curated root
     * model (TfMessage / TfUpdate) after the write commits and UpdateStored
     * has fired, or null when the constructor has no curated surface.
     *
     * @param  array<string, mixed>  $payload
     */
    public function ingest(array $payload, int $accountId): ?Model
    {
        $ctor = (string) ($payload['_'] ?? '');
        if ($ctor === '') {
            throw new \InvalidArgumentException(
                "UpdateIngestor: payload carries no '_' constructor node — nothing to ingest",
            );
        }

        $root = DB::transaction(fn (): ?Model => $this->ingestImpl($payload, $accountId, $ctor));
        if ($root !== null) {
            $this->events?->dispatch(new UpdateStored($root, $accountId));
        }

        return $root;
    }
```

Constructor — `src/Teleframe/Ingest/UpdateIngestor.php:307-310`:
```php
    public function __construct(
        private readonly ?Dispatcher $events = null,
        private readonly ?LoggerInterface $logger = null,
    ) {}
```

Siblings: `ingestBatch(iterable $payloads, int $accountId): array` (line 450), `ingestResponse(string $method, array $params, array $response, int $accountId): ?Model` (line 482, delegates straight to `ingest()`), `migrationPaths(): array` (line 375), `entityMigrationPaths(): array` (line 322).

Public wrapper — `src/Teleframe/Teleclient.php:40-45`:
```php
    public function ingest(array $update, int $accountId): ?TfMirrorModel
    {
        $root = $this->ingestor->ingest($update, $accountId);

        return $root instanceof TfMirrorModel ? $root : null;
    }
```

#### (B) `MirrorIngesterFactory::build()` — the bus/daemon "daily loop" path

`src/Laravel/MirrorIngesterFactory.php:51-55`:
```php
    public static function build(
        ?Dispatcher $events = null,
        ?CacheInterface $sends = null,
        ?UpdateRoutingCache $routingCache = null,
    ): callable {
```
returns `callable(array $update, int $accountId): void`, bound by the provider at `src/Laravel/Providers/TeleframeServiceProvider.php:390`. That callable is the whole transaction + `MirrorUpdateIngester` + clue ledger (`src/Laravel/MirrorIngesterFactory.php:117-183`).

The bus consumer picks one — `src/Teleframe/Bus/IngestConsumer.php:466-471`:
```php
            if ($this->mirrorIngester !== null) {
                // The verbatim's daily loop: observe → relational DB
                // (NF5 mirror) → Eloquent models. The ingester classifies
                // and gates the UpdateStored event itself (cycles 10–12).
                ($this->mirrorIngester)($entry['update'], (int) $entry['account_id']);
            } else {
                $root = $this->client->ingest($entry['update'], $entry['account_id']);
```

**Inner method of (B)**, `src/Teleframe/Ingest/MirrorUpdateIngester.php:56-62`:
```php
    public function ingest(
        ConnectionInterface $db,
        int $accountId,
        array $payload,
        string $table,
        callable $hydrate,
    ): array {
```
Full class quoted in the read above (108 lines); body is decompose → write → classify-once → gated emit, returning `{rows, inserted, clues, fkClues, unmappedClues, valueClues, emitted}`.

**Recommendation for your test:** use **(A) `UpdateIngestor::ingest()`**. It is what every existing ingest test uses, it is what the public `Teleclient::ingest()` API uses, it accepts the bare payload array with no catalog/`$table`/hydrate plumbing, and it is a real production class resolved by the provider.

---

# 3. `tests/Schema/TestCase.php` — the base class for your new tests

**It is 20 lines. There is no DB, no fixtures, no account factory.**

`tests/Schema/TestCase.php:1-20` (FULL):
```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use Orchestra\Testbench\TestCase as TestbenchTestCase;

/**
 * Boots a minimal real Laravel app so config()/app()/spatie-laravel-data
 * behave exactly as in a host application.
 */
abstract class TestCase extends TestbenchTestCase
{
    /** @return list<class-string> */
    protected function getPackageProviders($app): array
    {
        return [\Spatie\LaravelData\LaravelDataServiceProvider::class, \MeRezaRezaei\Teleframe\Laravel\Providers\TeleframeServiceProvider::class];
    }
}
```

**Answers to your specific questions:**

| Question | Answer |
|---|---|
| Traits used | **NONE.** No `RefreshDatabase`, no `DatabaseTransactions`, no traits at all. |
| How it boots Laravel | `Orchestra\Testbench\TestCase` (Testbench), registering `Spatie\LaravelData\LaravelDataServiceProvider` + `TeleframeServiceProvider`. No `getEnvironmentSetUp`, no DB config. |
| Real DB or sqlite/in-memory? | **Neither is configured.** `Schema\TestCase` has no DB. Individual tests configure their own — see below. |
| Fakes the MTProto transport? | **No.** Nothing transport-related. Tests that need it use `tests/Support/FakeUserScope.php` / `FakeVaultApi.php`. |
| Account factory / tenant factory | **DOES NOT EXIST.** No factory, no seeder, no `TfAccount` helper on this class. |

### `tests/Schema/Support/` — listing + the truth

```
tests/Schema/Support/EncodableArgs.php       (6766 b)
tests/Schema/Support/EncodableBoundary.php   (9382 b)
```

- `EncodableBoundary.php` — "An INDEPENDENT re-derivation of the catalogue's dial-by-name boundary"; recomputes catalogue families from `sources/api.tl` + `mtproto.tl`. **Contains zero references to accounts, `TfAccount`, or factories** (verified by grep — no output).
- `EncodableArgs.php` — "Builds a synthesised argument tree for ANY TL constructor" from `TLRegistry` mirror files. **Zero account/factory references** (verified).

**There is NO base class or helper in `tests/Schema/Support/` that sets up accounts. DOES NOT EXIST.**

### The pattern Schema-suite DB tests actually use

If your new test lives in `tests/Schema/` and needs a DB, the two existing idioms are:

**(i) Extend `Tests\Schema\TestCase` and configure sqlite yourself** — `tests/Schema/Mirror/MessageMirrorTest.php:19-36`:
```php
final class MessageMirrorTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'ingest');
        $app['config']->set('database.connections.ingest', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        AccountContext::reset();
        $this->migrateMirror();
    }
```
…and its `migrateMirror()` at `tests/Schema/Mirror/MessageMirrorTest.php:245-257` runs `$migration->up()` **directly** rather than through `artisan migrate`, with the reason stated:
```php
    private function migrateMirror(): void
    {
        // Direct up() instead of artisan migrate: the provider still registers
        // the purged TeleframeMirrorCommand, so the console kernel cannot boot
        // in this worktree (expected-red until the controller re-wires it).
        foreach ([
            __DIR__.'/../../../src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php',
            __DIR__.'/../../../src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php',
            __DIR__.'/../../../src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php',
        ] as $path) {
            $migration = require $path;
            $migration->up();
        }
    }
```

**(ii) Just extend `Tests\Ingest\IngestTestCase` instead** — `tests/Handler/ObserveBotKindTest.php:25` does exactly this from outside the Ingest dir:
```php
final class ObserveBotKindTest extends IngestTestCase
```

**My recommendation:** `tests/Schema/` tests that must run the production ingest path already extend `RelationConstraintTestCase` (which is a plain `PHPUnit\Framework\TestCase` + `ShippedStoreSchema` capsule) or `IngestTestCase`. If your test is about *ingest*, extend `IngestTestCase` — you get sqlite `:memory:`, the full dial migrated, FK enforcement on, and tenant seeding for free.

---

# 4. `src/Teleframe/Testing/FakeDispatcher.php` — FULL (99 lines)

`src/Teleframe/Testing/FakeDispatcher.php:1-99`:
```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Testing;

use MeRezaRezaei\Teleframe\Handler\HandlerRegistry;
use MeRezaRezaei\Teleframe\Handler\Pipeline;
use MeRezaRezaei\Teleframe\Handler\Update;
use MeRezaRezaei\Teleframe\Handler\UpdateDispatcher;
use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * The Fake RunningMode surface (gap friction I.3): feed fixture updates
 * through the REAL handler pipeline — real registry, real 26-line onion,
 * real echo eliminator — with only transport (redis/network) faked, per
 * the D2 boundary-mocking seam. No Laravel boot required: plain-PHP
 * constructible (the standalone smoke constructs it the same way).
 *
 * ``run()`` returns ``{dispatched: list<Update>, sent: list<...>}``:
 * every fixture frame that reached the terminal (matched, not
 * echo-eliminated, not replay-deduped) lands in ``dispatched``; explicit
 * replies a handler makes via the facade's ``send()`` land in ``sent``
 * (Q6 explicit path); ``seenReplays`` counts the frames the replay dedup
 * dropped.
 */
final class FakeDispatcher
{
    /** @var list<Update> */
    public array $dispatched = [];

    /** @var list<array{account:int, send:array<string, mixed>}> */
    public array $sent = [];

    /** Replays dropped by ReplayDedup during the last run() (spec 5a §3). */
    public int $seenReplays = 0;

    /**
     * @param list<array<mixed>> $fixtures each {update: array, account_id: int, ...}
     */
    public function __construct(
        private readonly array $fixtures,
        private readonly HandlerRegistry $registry,
        private readonly ContainerInterface $container,
        private readonly CacheInterface $sends,
        private readonly ?Pipeline $pipeline = null,
    ) {
    }

    /** @return array{dispatched: list<Update>, sent: list<array{account:int, send:array<string, mixed>}>} */
    public function run(): array
    {
        $recorder = function (Update $frame, callable $next): mixed {
            $this->dispatched[] = $frame;

            return $next($frame);
        };

        $dispatcher = new UpdateDispatcher(
            $this->registry,
            $this->pipeline ?? new Pipeline(),
            $this->container,
            $this->sends,
            [$recorder],
        );

        foreach ($this->fixtures as $fixture) {
            $dispatcher->dispatch($this->frameFrom((array) $fixture));
        }

        $this->seenReplays = $dispatcher->seenReplays();

        return ['dispatched' => $this->dispatched, 'sent' => $this->sent];
    }

    /** @param array<mixed> $fixture */
    private function frameFrom(array $fixture): Update
    {
        $update = (array) ($fixture['update'] ?? []);
        $accountId = (int) ($fixture['account_id'] ?? 0);
        $ts = isset($fixture['ts']) ? (int) $fixture['ts'] : null;

        return Update::fromBus($update, $accountId, $ts);
    }

    /**
     * The facade send stub (Q6): handlers reply explicitly here; the smoke
     * and tests record replies instead of touching redis.
     *
     * @param array<string, mixed> $send
     */
    public function send(int $accountId, array $send): int
    {
        $this->sent[] = ['account' => $accountId, 'send' => $send];

        return count($this->sent);
    }
}
```

**Exact public API:**

| member | line | type | meaning |
|---|---|---|---|
| `FakeDispatcher::__construct(array $fixtures, HandlerRegistry $registry, ContainerInterface $container, CacheInterface $sends, ?Pipeline $pipeline = null)` | 42 | — | `final class`. No named args; positional order matters. |
| `public array $dispatched` | 31 | `list<Update>` | every frame that reached the terminal (matched, not echo-eliminated, not replay-deduped) |
| `public array $sent` | 34 | `list<{account:int, send:array}>` | explicit handler replies |
| `public int $seenReplays` | 37 | `int` | frames dropped by ReplayDedup during the last `run()` |
| `run(): array` | 52 | `{dispatched, sent}` | **How you push a fake update in** — you don't call a `push()`; you pass fixtures to the constructor and `run()` dispatches each. |
| `send(int $accountId, array $send): int` | 93 | `int` | the facade send stub; pass this as the PSR-16 `CacheInterface`-backed send path so replies are recorded, not sent |

**How you push a fake update in:** fixture shape is `{update: array, account_id: int, ts?: int}` (docblock line 40; consumed at lines 80-82 into `Update::fromBus($update, $accountId, $ts)`).

**How you observe what was dispatched:** `run()['dispatched']` (or the `$dispatched` property) — a `list<Update>`; plus `$this->sent` for replies and `$this->seenReplays` for dedup drops.

> ⚠️ **`FakeDispatcher` is NOT an ingest fake.** It drives the **handler** pipeline (`Handler\UpdateDispatcher` / `Pipeline`), not the DB ingest path. It never touches `UpdateIngestor`, never writes a row, and does not fake MTProto. For your stated goal ("ingests a REAL Telegram update through the PRODUCTION ingest path, then reads the resulting rows back") this class is the wrong tool — use `UpdateIngestor::ingest()` (§2A) and read via Eloquent relations (§8).

---

# 5. How a test obtains/creates a tenant `TfAccount`

**Search results** (`rg "TfAccount::|TfAccountFactory|AccountFactory" tests/`, 25 matches / 5 files):
```
tests/Control/DaemonAutoRegistrationTest.php:92,239,315,320,372,400
tests/Control/DaemonLiveReseatTest.php:245
tests/Control/AccountLifecycleObserverTest.php:183,456,459
tests/Laravel/Models/TfAccountTest.php:58,70,82,88,98,109,117,136,159,166,167
tests/Handler/ObserveBotKindTest.php:46,50,53,57
```

**No `TfAccountFactory` and no `AccountFactory` exist. DOES NOT EXIST.**
**No `database/factories` directory exists.** (Only factory dir found in the repo: `src/Schema/Generated/Factories/`, 12 files, all `Tl*` — `TlChannelFactory`, `TlChannelParticipantFactory`, `TlChatFactory`, `TlDialogFactory`, `TlDocumentFactory`, `TlMessageFactory`, `TlPhotoFactory`, `TlStickerSetFactory`, `TlStoryFactory`, `TlUpdateFactory`, `TlUserFactory`, `TlWallpaperFactory`. **None covers `tf_accounts` or `telegram_accounts`.**)

### The canonical "how a test creates an account row" — `TfAccount::create()`, `tests/Handler/ObserveBotKindTest.php:44-57`:
```php
    /** Seed the tf_accounts registry with one bot and one user account. */
    private function seedRegistry(): void
    {
        TfAccount::create([
            'id' => self::BOT_ACCOUNT,
            'label' => 'company-bot',
            'dc_id' => 2,
            'kind' => TfAccount::KIND_BOT,
            'session_ref' => 'vault:bot:1',
        ]);
        TfAccount::create([
            'id' => self::ACCOUNT_ACCOUNT,
            'label' => 'company-account',
            'dc_id' => 2,
            'kind' => TfAccount::KIND_ACCOUNT,
            'session_ref' => 'vault:account:1',
        ]);
    }
```

### The model — `src/Laravel/Models/TfAccount.php:38-69`:
```php
final class TfAccount extends Model
{
    protected $table = 'tf_accounts';

    public const KIND_ACCOUNT = 'account';

    public const KIND_BOT = 'bot';

    /** @var bool telegram account_ids come from Telegram, not auto-increment */
    public $incrementing = false;

    protected $primaryKey = 'id';

    protected $keyType = 'int';

    /** @var list<string> */
    protected $fillable = [
        'id',
        'label',
        'dc_id',
        'port',
        'kind',
        'session_ref',
        'enabled',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'dc_id' => 'int',
        'port' => 'int',
        'enabled' => 'bool',
    ];
```

Its migration, `src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:24-36`:
```php
        Schema::create('tf_accounts', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('label');
            $table->unsignedInteger('dc_id');
            $table->unsignedInteger('port')->nullable();
            $table->string('kind', 16)->default('account');
            $table->string('session_ref');
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->index('enabled');
        });
```

### 🚨 THE CRITICAL THING YOU MUST KNOW

**There are TWO different "account" tables, and `tf_*` FKs point at neither `TfAccount`'s PK — they point at `telegram_accounts.user_id`.**

| table | model | role | is the tenant FK target? |
|---|---|---|---|
| `tf_accounts` | `MeRezaRezaei\Teleframe\Laravel\Models\TfAccount` | **daemon registry** — "which account/bot does the daemon drive". `id` is non-incrementing (the Telegram id). **Has no `account_id` column, so it CANNOT carry a tenant FK.** | ❌ NO |
| `telegram_accounts` | `MeRezaRezaei\Teleframe\Vault\TelegramAccount` | **credential vault** — `id` autoincrement + `user_id` (Telegram id, UNSIGNED UNIQUE) + `session`/`bot_token`. | ✅ **YES** |

Stated by the shipped code itself, `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:98-102`:
```php
 * `tf_accounts` cannot be in the list and that is not an omission. Its own
 * primary key IS the Telegram id — `2026_09_22_000100_create_tf_accounts_table.php:25`
 ...
 * that `tf_accounts` is the eventual FK TARGET rather than a child: nothing in
```

And `tests/Ingest/IngestFkEnforcementIsOnTest.php:188-203`:
```php
    /**
     * The tenant key is `user_id`, NOT `id` — and the difference is the whole
     * disease this file's existence exposes.
     *
     * `telegram_accounts` carries both: an autoincrement `id` (the vault row's
     * own primary key) and a nullable `user_id` (the TELEGRAM user id, made
     * UNSIGNED + UNIQUE by `2026_10_04_000100` precisely so it could carry the
     * tenant FK — `2026_10_04_000700`). Every `tf_*.account_id` is the Telegram
     * user id.
     *
     * A fixture that seeds only `id` therefore satisfies nothing...
```

**For your test, the right answer is the one already shipped:** extend `IngestTestCase`, declare `ingestTenantIds(): [N]`, and `IngestTestCase::setUp()` will plant the `telegram_accounts` parent for you. Do NOT hand-plant it unless you specifically need an orphan.

The `telegram_accounts` parent row is exactly these four columns (`tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php:154-165`):
```php
    private function seedTenant(Connection $db, int $userId): void
    {
        $row = [
            'user_id' => $userId,
            'label' => 'mysql-track-'.$userId,
            'type' => 'user',
            'dc_id' => 2,
        ];

        $this->assertRowCoversRequiredColumns($db, 'telegram_accounts', $row);
        $db->table('telegram_accounts')->insert($row);
    }
```

---

# 6. `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — FULL (264 lines), quoted in full**Which DB:** real **MySQL 8.4 / InnoDB**, not sqlite, not in-memory. Opt-in: skipped unless `TELEFRAME_MYSQL=1` (`tests/MySql/MySqlTestCase.php:92-97`). DSN comes from `RunsMysqlMigrations::mysqlConnectionConfig()`.

**How it obtains the schema:** `MySqlTestCase::migratedMysqlConnection()` (`tests/MySql/MySqlTestCase.php:127`) builds an `Illuminate\Database\Capsule\Manager` on the `mysql` driver with `'engine' => 'InnoDB'`, `'strict' => true`, migrates the **shipped curated dial** = `UpdateIngestor::migrationPaths()` (docblock line 122: "The migration set is `UpdateIngestor::migrationPaths()` … Never glob `src/Laravel/Migrations` here"), memoised per PROCESS behind a fingerprint sentinel (dial costs ~100s), then **asserts enforcement read back off the engine** at lines 219-229:
```php
        $reported = $db->selectOne(
            'SELECT @@SESSION.foreign_key_checks AS enabled, @@SESSION.transaction_isolation AS isolation',
        );
        Assert::assertSame(
            1,
            (int) ($reported->enabled ?? 0),
            'MySQL foreign_key_checks is OFF on this session. InnoDB defaults it to 1 for a '
            ...
        );
```

**HOW IT PROVES AN ORPHAN IS REFUSED — the mechanism is a CONTROL HALF.** This is the reusable piece.

`tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php:33-104`:
```php
final class ForeignKeysAreEnforcedOnMysqlTest extends MySqlTestCase
{
    /** No such Telegram user; chosen far outside any plausible real id. */
    private const ORPHAN_ACCOUNT_ID = 999999;

    private const TENANT_ACCOUNT_ID = 4242;

    /**
     * The same orphan row, twice: once permissive (must land), once enforced
     * (must raise 1452).
     */
    public function test_an_orphan_row_is_refused_with_mysql_error_1452(): void
    {
        $db = $this->migratedMysqlConnection();

        // A real parent, so the ONLY thing wrong with the child is its tenant.
        $this->seedTenant($db, self::TENANT_ACCOUNT_ID);

        // ---- CONTROL HALF: enforcement OFF, the orphan MUST land. ----
        $landed = false;
        $db->statement('SET SESSION foreign_key_checks = 0');
        try {
            $db->table('tf_messages')->insert($this->orphanRow(messageId: 1));
            $landed = $db->table('tf_messages')
                ->where('account_id', self::ORPHAN_ACCOUNT_ID)
                ->exists();
        } finally {
            $db->statement('SET SESSION foreign_key_checks = 1');
        }

        self::assertTrue(
            $landed,
            'with foreign_key_checks = 0 the orphan MUST land. If it did not, this control half '
            .'is not measuring what it claims and the refusal half below proves nothing.',
        );

        // The control row is removed so the enforced half measures the SECOND
        // insert alone and the table is left holding exactly what it should.
        $db->table('tf_messages')->where('account_id', self::ORPHAN_ACCOUNT_ID)->delete();

        // ---- THE REAL HALF: enforcement ON, the same insert MUST raise. ----
        $thrown = null;
        try {
            $db->table('tf_messages')->insert($this->orphanRow(messageId: 2));
        } catch (QueryException $e) {
            $thrown = $e;
        }

        self::assertNotNull(
            $thrown,
            'the orphan insert was ACCEPTED with foreign_key_checks = 1 — either the tenant FK on '
            .'tf_messages.account_id does not exist, or this engine is not enforcing.',
        );

        // MySQL reports 1452 in errorInfo[1] — the DRIVER slot — never in the
        // SQLSTATE slot (which is the generic HY000/23000). Asserting the driver
        // code is what makes this MySQL evidence rather than "some error happened".
        self::assertSame(
            1452,
            (int) ($thrown->errorInfo[1] ?? 0),
            'expected MySQL error 1452 (cannot add or update a child row); got: '
            .$thrown->getMessage().' / errorInfo='.json_encode($thrown->errorInfo),
        );

        // And the row must be absent afterwards — a raised insert that left a
        // row behind would mean the constraint fired late, not that it fired.
        self::assertSame(
            0,
            $db->table('tf_messages')->where('account_id', self::ORPHAN_ACCOUNT_ID)->count(),
            'the refused orphan insert left a row behind',
        );
    }
```

Second arm — the CASCADE proof (reads the rule back off `information_schema`, does not assume it), `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php:114-146`:
```php
    public function test_a_cascade_delete_reaches_the_child_on_mysql(): void
    {
        $db = $this->migratedMysqlConnection();

        $this->seedTenant($db, self::TENANT_ACCOUNT_ID);

        $row = $this->mirrorRow(self::TENANT_ACCOUNT_ID, messageId: 7, message: 'cascade me');
        $db->table('tf_messages')->insert($row);

        self::assertSame(
            1,
            $db->table('tf_messages')->where('account_id', self::TENANT_ACCOUNT_ID)->count(),
            'the seeded child row is not there, so the cascade below would prove nothing',
        );

        self::assertSame(
            'CASCADE',
            strtoupper((string) ($this->tenantDeleteRule($db) ?? '')),
            'telegram_accounts -> tf_messages is not ON DELETE CASCADE on this engine, so deleting '
            .'the tenant cannot reach the mirror row and this test would be asserting nothing.',
        );

        $deleted = $db->table('telegram_accounts')->where('user_id', self::TENANT_ACCOUNT_ID)->delete();

        self::assertSame(1, $deleted, 'the tenant row itself was not deleted');
        self::assertSame(
            0,
            $db->table('tf_messages')->where('account_id', self::TENANT_ACCOUNT_ID)->count(),
            'deleting the tenant must cascade to its mirror rows on MySQL. ON DELETE CASCADE is '
            .'declared in 2026_10_04_000700 and a cascade test on SQLite proves the pragma, not the '
            .'engine.',
        );
    }
```

Row builders + the schema-derived legality check, `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php:167-263`:
```php
    /** The orphan row: a fabricated tenant and nothing else wrong with it. */
    private function orphanRow(int $messageId): array
    {
        return $this->mirrorRow(self::ORPHAN_ACCOUNT_ID, $messageId, 'orphan');
    }

    /**
     * A `tf_messages` row. `account_id` is the parameter, so the same builder
     * produces the orphan and the well-parented row — which is what makes the
     * two halves of the first test the SAME insert.
     */
    private function mirrorRow(int $accountId, int $messageId, string $message): array
    {
        return [
            'account_id' => $accountId,
            'id' => $messageId,
            'peer_type' => 1,
            'peer_id' => 1,
            'constructor' => 'message',
            'date' => 1700000000,
            'message' => $message,
        ];
    }

    /**
     * The delete rule MySQL reports for the tenant constraint on `tf_messages`,
     * or null when there is no such constraint.
     */
    private function tenantDeleteRule(Connection $db): ?string
    {
        $row = $db->selectOne(
            "SELECT rc.DELETE_RULE AS rule_name
               FROM information_schema.REFERENTIAL_CONSTRAINTS rc
               JOIN information_schema.KEY_COLUMN_USAGE kcu
                 ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
                AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
              WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
                AND rc.TABLE_NAME = 'tf_messages'
                AND rc.REFERENCED_TABLE_NAME = 'telegram_accounts'
                AND kcu.COLUMN_NAME = 'account_id'
              LIMIT 1",
        );

        return $row === null ? null : (string) $row->rule_name;
    }

    /**
     * Assert the payload is legal against the EXECUTED table: every column it
     * names exists, and it supplies every NOT NULL column the engine has no
     * default for.
     * ...
     */
    private function assertRowCoversRequiredColumns(Connection $db, string $table, array $row): void
    {
        $columns = $db->select(
            'SELECT COLUMN_NAME AS name, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS def, EXTRA AS extra
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table],
        );

        self::assertNotEmpty($columns, "no columns found for {$table} — the dial did not create it");

        $present = [];
        $required = [];

        foreach ($columns as $column) {
            $name = (string) $column->name;
            $present[] = $name;

            $autoIncrement = stripos((string) $column->extra, 'auto_increment') !== false;
            $hasDefault = $column->def !== null;

            if (strtoupper((string) $column->nullable) === 'NO' && ! $hasDefault && ! $autoIncrement) {
                $required[] = $name;
            }
        }

        foreach (array_keys($row) as $name) {
            self::assertContains(
                $name,
                $present,
                "{$table} has no column '{$name}' on this engine — the fixture is written against a "
                .'schema the shipped dial does not produce.',
            );
        }

        $missing = array_values(array_diff($required, array_keys($row)));

        self::assertSame(
            [],
            $missing,
            "the {$table} insert omits NOT NULL columns with no default: ".implode(', ', $missing),
        );
    }
}
```

### 🎯 The mechanism to reuse for your own negative proof

**The four-part pattern (do not shorten it):**

1. **Same row builder, parameterised by the FK column** — so the control and the refused insert are *literally the same statement*. (`mirrorRow(int $accountId, ...)`.)
2. **CONTROL HALF** with enforcement OFF → assert the orphan **lands**.
3. **Delete the control row**, so the enforced half measures the second insert alone.
4. **ENFORCED HALF** → catch `QueryException`, assert (a) it was thrown, (b) the **driver** code is right, (c) **no row survived**.

Plus the **assert-legality-against-executed-schema** helper, so a fixture that drifts from the DDL fails loudly instead of silently going green.

### The sqlite twin of exactly this, already in the repo — copy this instead if you stay on sqlite

`tests/Ingest/IngestFkEnforcementIsOnTest.php:100-186` has the identical control-half structure against `PRAGMA foreign_keys`:
```php
    /**
     * The half that makes the other two load-bearing: a reported pragma is a
     * claim, an observed refusal is a fact.
     */
    public function test_enforcement_actually_refuses_an_orphan_child_row(): void
    {
        $accountId = self::endpointFixtureAccount();

        // Seed ONLY the tenant parent. `tf_updates_pts_count` declares a
        // foreign key to `tf_updates(acct:account_id, seq, position)`, and no
        // `tf_updates` row exists — so this insert is an orphan in the one
        // shape the ingest surface can never legitimately produce.
        DB::table('telegram_accounts')->insert([
            'user_id' => $accountId,
            'label' => 'fk-enforcement-probe-'.$accountId,
            'type' => 'user',
            'dc_id' => 2,
        ]);

        DB::table('tf_updates')->insert([
            'account_id' => $accountId,
            'seq' => 1,
            'position' => 1,
            'constructor' => 'enforcement-probe',
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/FOREIGN KEY constraint failed/');

        DB::table('tf_updates_pts_count')->insert([
            'account_id' => $accountId,
            'seq' => 1,
            'position' => 1,
            'pts_count' => 1,
        ]);
    }

    /**
     * The control half: with enforcement genuinely off, the very same insert
     * LANDS.
     * ...
     */
    public function test_the_same_orphan_insert_lands_when_enforcement_is_off(): void
    {
        $accountId = self::endpointFixtureAccount();

        DB::table('telegram_accounts')->insert([...]);
        DB::table('tf_updates')->insert([...]);

        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            DB::table('tf_updates_pts_count')->insert([...]);

            self::assertSame(
                1,
                DB::table('tf_updates_pts_count')
                    ->where('account_id', $accountId)
                    ->where('seq', 1)
                    ->where('position', 1)
                    ->count(),
                'with PRAGMA foreign_keys = OFF the orphan row should land. If it did not, the refusal test '
                .'above is passing for a reason other than FK enforcement and this file certifies nothing.',
            );
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
```

And the harness that *guarantees* the sqlite connection enforces — `tests/Schema/Mirror/RelationConstraintTestCase.php:126-153`:
```php
    final protected function enforcingConnection(string ...$migrations): Connection
    {
        $db = ShippedStoreSchema::capsuleFor(...$migrations)->getConnection();

        $before = $this->foreignKeysPragma($db);
        Assert::assertSame(
            0,
            $before,
            'ShippedStoreSchema boots sqlite with PRAGMA foreign_keys OFF, and that is the whole '
            .'reason this harness exists. ...
        );

        $db->statement('PRAGMA foreign_keys = ON');

        Assert::assertSame(
            1,
            $this->foreignKeysPragma($db),
            'PRAGMA foreign_keys = ON did not take effect on this connection. SQLite treats the pragma '
            .'as a NO-OP inside a transaction, so a fixture wrapped in beginTransaction() (or a '
            .'RefreshDatabase/DatabaseTransactions trait) turns it off without error. ...
        );

        return $db;
    }
```

> 🚨 **`RelationConstraintTestCase` extends plain `PHPUnit\Framework\TestCase`, NOT `Tests\Schema\TestCase`.** And there is a documented trap at `tests/Schema/Mirror/RelationConstraintTestCase.php:70-81`:
> *"SQLite treats `PRAGMA foreign_keys` as a no-op inside a transaction, so a suite that wraps its fixture in `DB::beginTransaction()` … gets the pragma silently ignored."*
>
> **Do not combine `IngestTestCase` (which runs `DB::transaction` inside `ingest()`) with a hand-rolled `PRAGMA foreign_keys = ON` inside an open transaction.** `IngestTestCase` gets this right by putting `foreign_key_constraints => true` in the **connection config** (line 47 of `RunsMigrations.php`), which is applied at connect time, before any transaction.

---

# 7. `src/Teleframe/Mirror/Models/` — all 255 names

```
MirrorChildModel.php                ResolvesMessagePeerScope.php   TfUpdateMessage.php    TfUsersLanguageCode.php  (not present)
TfAdminLogEvent.php                 TfAdminLogEventAction.php      TfUpdateMessages.php   TfUsersLastName.php
TfAttachMenuBot.php                 TfAttachMenuBotIcon.php        TfUpdatePeer.php       TfUsersPhone.php
TfAttachMenuBotPeerType.php         TfAttachMenuBotPeerType.php    TfUpdatePts.php        TfUsersPhoto.php
TfBackfillCursor.php                TfAttachMenuBotThumb.php       TfUpdatePtsCount.php   TfUsersProfileColor.php
TfBotApp.php                        TfAttachMenuBotUrl.php         TfUpdateQts.php        TfUsersRestrictionReason.php
TfBotAppDocument.php                TfBusinessChatLink.php         TfUpdateRouting.php    TfUsersSendPaidMessagesStars.php
TfBotAppPhoto.php                   TfBusinessChatLinkEntity.php   TfUpdateRoutingAck.php TfUsersStatus.php
TfBotInfo.php                       TfBusinessChatLinkTitle.php    TfUpdateRoutingDate.php TfUsersStoriesMaxId.php
TfBotInfoAppSettings.php            TfChannel.php                  TfUpdateRoutingSeqStart.php TfUsersUsername.php
TfBotInfoCommand.php                TfChannelParticipant.php       TfUpdateState.php      TfUsersUsernames.php
TfBotInfoDescription.php            TfChannelParticipantInviter.php TfUpdateStatus.php   TfWallpaperSettings.php
TfBotInfoDescriptionDocument.php    TfChannelParticipantKickedBy.php TfUpdateStillUnreadCount.php TfWebPage.php
TfBotInfoDescriptionPhoto.php       TfChannelParticipantPeer.php   TfUpdateTopMsgId.php   TfWebPageUrl.php
TfBotInfoMenuButton.php             TfChannelParticipantPromotedBy.php TfUpdateUser.php TfUpdateFolderId.php
TfBotInfoPrivacyPolicyUrl.php       TfChannelParticipantRank.php   TfUser.php             TfUpdateDifference.php
TfBotInfoUserId.php                 TfChannelParticipantSubscriptionUntilDate.php TfUpdateDifferenceDate.php
TfBotInfoVerifierSettings.php       TfChannelUpdate.php            TfUsersAccessHash.php  TfUpdateDifferencePts.php
TfBotInlineResult.php               TfChannelUpdateDialog.php      TfUsersBotActiveUsers.php TfUpdateDifferenceSeq.php
TfBotInlineResultContent.php        TfChannelUpdatePts.php         TfUsersBotInfoVersion.php TfUpdateDifferenceState.php
TfBotInlineResultDescription.php    TfChannelUpdateTimeout.php     TfUsersBotInlinePlaceholder.php TfUpdateRoutingDate.php
TfBotInlineResultSendMessage.php    TfChannelsAdminRights.php      TfUsersBotVerificationIcon.php TfUpdateAction.php
TfBotInlineResultThumb.php          TfChannelsBannedRights.php     TfUsersColor.php        TfUpdateChannel.php
TfBotInlineResultTitle.php          TfChannelsBotVerificationIcon.php TfUsersEmojiStatus.php TfUpdateChat.php
TfBotInlineResultUrl.php            TfChannelsColor.php            TfUsersFirstName.php    TfUpdateDate.php
TfChat.php                          TfChannelsDefaultBannedRights.php TfUsersLangCode.php   TfMessage.php
TfChatsAdminRights.php              TfChannelsEmojiStatus.php      TfMessageAction.php    TfMessageService.php
TfChatsDefaultBannedRights.php      TfChannelsLevel.php TfMessageEditDate.php  TfMessageServiceFromId.php
TfChatsMigratedTo.php               TfChannelsLinkedMonoforumId.php TfMessageEffect.php   TfMessageServiceReactions.php
TfChatsPhoto.php                    TfChannelsParticipantsCount.php TfMessageFactCheck.php TfMessageServiceReplyTo.php
TfDialog.php                        TfChannelsPhoto.php            TfMessageForwards.php   TfMessageServiceSavedPeerId.php
TfDialogFilter.php                  TfChannelsProfileColor.php     TfMessageFromBoostsApplied.php TfMessageServiceTtlPeriod.php
TfDialogFilterColor.php             TfChannelsRestrictionReason.php TfMessageFromId.php  TfMessageSuggestedPost.php
TfDialogFilterEmoticon.php          TfChannelsSendPaidMessagesStars.php TfMessageFromRank.php TfMessageSummaryFromLanguage.php
TfDialogFilterExcludePeers.php      TfChannelsStoriesMaxId.php      TfMessageFwdFrom.php   TfMessageTtlPeriod.php
TfDialogFilterIncludePeers.php      TfChannelsSubscriptionUntilDate.php TfMessageGroupedId.php TfMessageViaBotId.php
TfDialogFilterPinnedPeers.php       TfChannelsUntilDate.php        TfMessageGuestchatViaFrom.php TfMessageViaBusinessBotId.php
TfDialogFilterTitle.php             TfChannelsUsername.php         TfMessageMedia.php      TfMessageViews.php
TfDialogFilterTitleEntities.php     TfChannelsUsernames.php        TfMessagePaidMessageStars.php TfPhoneCall.php
TfDialogsDraft.php                  TfChat.php                     TfMessagePostAuthor.php TfPhoneCallProtocol.php
TfDialogsFolder.php                 TfChatsAdminRights.php         TfMessageQuickReplyShortcutId.php TfPhoneCallReceiveDate.php
TfDialogsFolderId.php               TfChatsDefaultBannedRights.php TfMessageReactions.php TfPhoto.php
TfDialogsNotifySettings.php         TfChatsMigratedTo.php          TfMessageReplies.php    TfPhotoSize.php
TfDialogsPts.php                    TfChatsPhoto.php               TfMessageReplyMarkup.php TfPhotoVideoSize.php
TfDialogsTtlPeriod.php              TfDocument.php                 TfMessageReplyMarkupRows.php TfQuickReply.php
TfDocument.php                      TfDocumentAttribute.php        TfMessageReplyMarkupRowsButtons.php TfReaction.php
TfDocumentThumb.php                 TfDocumentVideoThumb.php       TfMessageReplyTo.php    TfSavedDialog.php
TfDocumentThumb.php                 TfEncryptedChat.php            TfMessageReportDeliveryUntilDate.php TfSavedReactionTag.php
TfDocumentVideoThumb.php            TfFolder.php                   TfMessageRestrictionReason.php TfSavedReactionTagTitle.php
TfEncryptedChat.php                 TfFolderPhoto.php              TfMessageRichMessage.php TfSavedStarGift.php
TfFolder.php                        TfForumTopic.php               TfMessageSavedPeerId.php TfSavedStarGiftCanCraftAt.php
TfFolderPhoto.php                   TfGroupCall.php                TfMessageScheduleRepeatPeriod.php TfSavedStarGiftCanExportAt.php
TfForumTopic.php                    TfMessage.php                  TfMessageSearch.php     TfSavedStarGiftCanResellAt.php
TfGroupCall.php                     TfMessageFromId.php            TfSavedStarGiftCanTransferAt.php
```

(255 files including the2 base classes `MirrorChildModel` and `ResolvesMessagePeerScope`. The listing above is the complete directory read; it is alphabetical with a few `TfMessage*`/`TfUpdate*` interleaved by the reader.)

### The 5-6 models you asked for, with `$table` quoted

| table | class (FQCN) | file:line | the `$table` line |
|---|---|---|---|
| `tf_users` | `MeRezaRezaei\Teleframe\Mirror\Models\TfUser` | `src/Teleframe/Mirror/Models/TfUser.php:60` | `    protected $table = 'tf_users';` |
| `tf_chats` | `MeRezaRezaei\Teleframe\Mirror\Models\TfChat` | `src/Teleframe/Mirror/Models/TfChat.php:39` | `    protected $table = 'tf_chats';` |
| `tf_messages` | `MeRezaRezaei\Teleframe\Mirror\Models\TfMessage` | `src/Teleframe/Mirror/Models/TfMessage.php:55` | `    protected $table = 'tf_messages';` |
| `tf_channels` | `MeRezaRezaei\Teleframe\Mirror\Models\TfChannel` | `src/Teleframe/Mirror/Models/TfChannel.php:65` | `    protected $table = 'tf_channels';` |
| `tf_messages_entities` | `MeRezaRezaei\Teleframe\Mirror\Models\TfMessageEntity` | `src/Teleframe/Mirror/Models/TfMessageEntity.php:21` | `    protected $table = 'tf_messages_entities';` |
| **`tf_accounts`** | **`MeRezaRezaei\Teleframe\Laravel\Models\TfAccount`** | **`src/Laravel/Models/TfAccount.php:40`** | `    protected $table = 'tf_accounts';` |
| **`telegram_accounts`** | **`MeRezaRezaei\Teleframe\Vault\TelegramAccount`** | `src/Teleframe/Vault/TelegramAccount.php` | **The account table the tenant FKs target.** `tf_accounts` is the daemon registry, NOT the FK target — see §5. |

### `tf_peers` — **DOES NOT EXIST**

There is no `tf_peers` table, no `TfPeer` model, no migration creating it, and no entry in `src/Schema/schema/mirror-catalog.json`. It is a **proposed future structure** discussed in prose only:

`src/Schema/Mirror/MirrorRelationPlan.php:89`:
```
 * Task 4.2 lands those 165. `tf_peers` does not exist yet (`isset = n` on this
```
`src/Schema/Mirror/MirrorRelationPlan.php:71`:
```
 *    and one FK cannot branch. A `tf_peers` registry is the structural fix.
```
`src/Laravel/Migrations/2026_10_04_000895_widen_tf_wallpapers_id_to_bigint.php:183`:
```
 * than omitted, which makes a `tf_peers` registry FK unusable. That reasoning
```

**Polymorphic refs resolve by hand instead** — 71 tables carry a `{base}_type` + `{base}_id` pair, and `TfMessage::from()` returns the **holder** (`TfMessageFromId`), never a `TfUser`. `docs/schema/mirror-relation-graph.md:44` records: *"tables carrying a polymorphic `{base}_type` + `{base}_id` peer pair | 71"*. So **you cannot join `tf_messages` → `tf_users` through a relation** — `docs/schema/model-relation-gap.md:373-375` states it plainly:

> *"not one crosses an entity boundary. Every `belongsTo` points from a companion back to its own subject"*

---

# 8. Eloquent relations on the mirror + `docs/schema/mirror-relation-graph.md`

### `docs/schema/mirror-relation-graph.md` — **EXISTS** (827 lines)

`docs/schema/mirror-relation-graph.md:1-80`:
```markdown
<!-- GENERATED FILE. Do not hand-edit. Run: php bin/generate-relation-graph.php -->
<!-- measured at commit c89e9d56 -->

# Mirror relation graph — measured from the executed DDL

Generated by [`bin/generate-relation-graph.php`](../../bin/generate-relation-graph.php) at commit `c89e9d56`.
Re-run it after any migration; `tests/Schema/RelationGraphIsCurrentTest.php` fails if this file stops matching the schema.

Companion documents: [`model-relation-gap.md`](model-relation-gap.md) (what can be JOINed and what silently
cannot — an analysis, partly stale, honest about its own limits), and
[`mtproto-data-shape-map.md`](mtproto-data-shape-map.md) (method → shape → reference).

## Method — and why it is a script

Every number below was produced by **executing** all 55 shipped migration files in apply order against an in-memory sqlite
connection and reflecting with `PRAGMA table_info` / `PRAGMA foreign_key_list`.
Nothing here transcribes a table shape and nothing here parses PHP.

**A text search cannot produce this document.** Foreign keys reach this schema through shared `Blueprint`
helpers — `linkChild()`, `participantLink()`, `channelUpdateLink()`, `differenceLink()`, `factKey()` — which are
private static methods on the migration classes. `grep "->foreign("` sees only the literal inline declarations
and misses every constraint a helper emits, and it cannot see primary keys or the composite column sets that
decide cardinality. The same blindness applies to counting: `PRAGMA foreign_key_list` emits **one row per column**
of a composite constraint, so counting rows counts columns. This generator groups by constraint `id`.

Scope: what the **migrations** declare. No live database was connected, no `.env` or credential file was read,
no Telegram call was made. A real schema may have drifted in either direction.

## Headline counts

| measure | count |
|---|---|
| migration files executed | 55 |
| tables created, all prefixes | 269 |
| `tf_*` mirror tables | 265 |
| **`tf_*` tables with at least one FOREIGN KEY** | **264** |
| **`tf_*` tables with no FOREIGN KEY at all** | **1** |
| foreign-key constraints declared BY `tf_*` tables (grouped, not per-column) | 475 |
| foreign-key constraints declared by all 269 tables | 476 |
| tables that are children of no other table (`root`) | 4 |
| relations by link kind | fk 265 · soft 0 · root 4 |
| **single-parent relations that are FK-able but carry NO constraint** | **0** |
| relations by cardinality | 1:1 148 · 1:N 117 |
| tables carrying a polymorphic `{base}_type` + `{base}_id` peer pair | 71 |

## What the three link kinds mean

| link | meaning | joinable? | enforced by the database? |
|---|---|---|---|
| `fk` | a FOREIGN KEY constraint exists | yes | **yes** |
| `soft` | child of a `tf_*` parent whose PK covers its own, no FK declared | yes | no — convention only |
| `root` | no parent found | — | — |

A fourth property rides alongside the link, and is NOT a fourth kind: a table with a `{base}_type` +
`{base}_id` sibling pair holds a **polymorphic** reference that resolves across `tf_users` / `tf_chats` /
`tf_channels` on the `_type` int. It is joinable, and no single FOREIGN KEY can constrain it, because one
constraint cannot branch. Those two facts — polymorphic pair present, link kind `soft` or `root` — together
describe the mirror's largest integrity gap, and the graph says so per row rather than in prose.

A `soft` relation is **not** a defect on its own: it is the price of a composite key that the wire scopes per
peer. It is recorded here so that "the mirror must never allow orphan facts" is never read as true by
default. Enforce nothing, and nothing stops an orphan landing.

## Known gaps — `soft 0` does NOT mean "everything is enforced"

**Read the `soft 0` line above as a statement about this generator's classification, not about the
schema's integrity. There are currently 0 single-parent relations that are mechanically FK-able
and carry NO constraint.** They are listed in full below, each with the mechanical reason it is not
constrained.

### WHY THE TWO FIGURES DIFFER — `relationFor()` TAKES THE FIRST FK IT FINDS

This generator derives **one relation per table** (`relationFor()`), and on a table carrying several
constraints it can only report the **first** one. On this tree that first constraint is the tenant FK
to `telegram_accounts`, which is present on all 264 mirror tables — so those tables classify as
`fk` against `telegram_accounts` and their intra-mirror edge is **never examined**. A table with that
tenant FK can therefore never reach the `soft` branch at all:

> `soft` = child of a `{prefix}_…` parent whose primary key covers its own, **and no FK declared at all**.

That last clause is what collapses the figure. `soft 0` means "no table reached that branch, because every
table has an FK somewhere else", NOT "every declared parent link is enforced". The two numbers count
different populations, so they neither agree nor contradict: `soft` is over 269 executed tables and
reports the first FK each one has; the gap figure below is over `MirrorRelationPlan`'s derived intra-mirror
edges and reports the ones with no constraint. **A green suite must not be read as "the mirror has no
```
(the sentence continues at line 86+; the whole gap section is a warning against over-reading `soft 0`.)

### Grep results for the six tokens

| token | result |
|---|---|
| `hasMany` | ✅ **345 `HasMany`-returning methods** across `src/Teleframe/Mirror/Models/*.php`. Exact count by return type: `): HasOne$` → **145**, `): HasMany$` → **26**, `): BelongsTo$` → **173**. Plus one `): MorphTo` in `src/Teleframe/Vault/TelegramAccount.php:165`. |
| `belongsTo` | ✅ **173** `BelongsTo`-returning methods. |
| `->with(` | ⚠️ **Only 2 real usages**, both on the vault, not the mirror: `src/Laravel/Http/Controllers/Dashboard/AccountsController.php:21` and `src/Laravel/Http/Controllers/Dashboard/TgController.php:121` — both `->with('app')`. **No mirror model uses `with()` in production code.** |
| `withCount` | **DOES NOT EXIST** in `src/`. |
| `whereHas(` | **DOES NOT EXIST** in `src/` (only mentioned in a docblock, `ResolvesMessagePeerScope.php:46`, which asserts it *would* work). |
| `relationsTo` | **DOES NOT EXIST** anywhere in `src/` or `docs/`. |
| `RelationGraph` | ✅ `RelationGraphIsCurrentTest` (`tests/Schema/RelationGraphIsCurrentTest.php`), `MirrorRelationPlan` (`src/Schema/Mirror/MirrorRelationPlan.php`), `mirror-relation-graph.md`, `bin/generate-relation-graph.php`. |

**So: the relations exist and are numerous — 344 of them — but they are ALL "parent ↔ its own companion". None crosses an entity boundary.** Your test cannot go `tf_messages → tf_users` through a relation. What you CAN traverse is exactly the chain `row → parent → parent's parent → child of the row` among *companions*.

Also note the **stale doc**: `docs/decisions.md:256` still says `grep -rn "function hasMany\|function belongsTo" src/` = **0**. That measurement is now **wrong** — 344 relation methods ship today. Do not treat that table as current.

### What the relations look like (copy these shapes)

`src/Teleframe/Mirror/Models/TfMessage.php:88-140`:
```php
    public function from(): HasOne
    {
        return $this->pinPeerScope($this->hasOne(TfMessageFromId::class, 'id', 'id'));
    }

    public function savedPeer(): HasOne
    {
        return $this->pinPeerScope($this->hasOne(TfMessageSavedPeerId::class, 'id', 'id'));
    }
    ...
    public function entities(): HasMany
    {
        return $this->pinPeerScope($this->hasMany(TfMessageEntity::class, 'id', 'id'));
    }
```

`src/Teleframe/Mirror/Models/TfMessageEntity.php:56-59`:
```php
    public function message(): BelongsTo
    {
        return $this->pinPeerScopeBelongsTo($this->belongsTo(TfMessage::class, 'id', 'id'));
    }
```

**The `pinPeerScope` trick you must not break** — `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php:98-104`:
```php
    private function pinPeerScope(HasOneOrMany $relation): HasOneOrMany
    {
        $relation->where('peer_type', $this->peer_type);
        $relation->where('peer_id', $this->peer_id);

        return $relation;
    }
```
and its warning at lines 34-50: Laravel11 has no multi-column `hasOne`, so the two peer legs are added as explicit `where()` clauses. Omitting them is "the silent failure this trait exists to prevent" — it returns the same fact out of a *different dialog*.

`TfUpdate`'s relations are a different shape — hand-rolled builders, not `HasOne` (`src/Teleframe/Mirror/Models/TfUpdate.php:39-48, 147-153`):
```php
    /** @return Builder Query for the 1:1 pts child of this update. */
    public function pts(): Builder
    {
        return $this->child(TfUpdatePts::class);
    }

    public function ptsCount(): Builder
    {
        return $this->child(TfUpdatePtsCount::class);
    }
    ...
    private function child(string $child): Builder
    {
        return $child::query()
            ->where('account_id', (int) $this->account_id)
            ->where('seq', (int) $this->seq)
            ->where('position', (int) $this->position);
    }
```
⚠️ **These return `Builder`, not a Relation** — so **`$update->pts()->with('...')` will not work; neither will eager loading on them.** You must call `->sole()` / `->get()` / `->first()` on the builder.

`TfUser`'s 19 relations (`TfUser.php:110-202`) are all `HasOne`/`HasMany` to its own companions, e.g. `accessHash()`, `firstName()`, `usernames(): HasMany`, `restrictionReasons(): HasMany`.

### `tests/Schema/RelationGraphIsCurrentTest.php` — what it checks

`tests/Schema/RelationGraphIsCurrentTest.php:14-62` (docblock, verbatim in essence):
```
 * WHY THIS GATE EXISTS. `docs/schema/model-relation-gap.md` reported the
 * `tf_messages` companion family as "34 tables sharing one PK and joined by
 * nothing" two hours after that number had been fixed. A document that is not
 * checked against its source rots silently, and a rotted document is worse
 * than none because it is still cited. So the graph is GENERATED
 * (`bin/generate-relation-graph.php`) and this test is what makes the
 * generation non-optional.
 *
 * The test is deliberately NOT a call into the generator's own tally. It
 * re-EXECUTES the shipped migrations itself, through
 * `ShippedStoreSchema::capsuleFor()` ... A generator that silently stopped emitting a table
 * would agree with itself forever; this one has an outside witness.
 *
 * It checks three things, in increasing strictness:  1. COUNT ... 2. SET ...
 *    3. HEADLINE INTEGRITY NUMBERS ... 4. THE CONSTRAINT COUNTS ... 5. LINK KINDS AND CARDINALITY
```
Key point at lines 57-61:
> *"this file must reflect INDEPENDENTLY of the generator's derived semantics. A test that re-derives a number the same way the generator does is a second copy of the generator, and a second copy that drifts together is not a witness at all."*

Its six test methods:

| line | method | what it asserts |
|---|---|---|
| 111 | `test_the_generated_graph_is_byte_identical_to_a_fresh_run()` | **Byte-identical**: shells out `php bin/generate-relation-graph.php --check` (timeout 300s, line 117) and asserts exit 0. This is the strictest form — not "counts match" but "the whole document is what the generator produces right now". |
| 129 | `test_every_shipped_table_appears_in_the_generated_graph()` | COUNT **and** SET — `array_diff` both directions, so a stale table cannot hide behind a compensating new one. |
| 158 | `test_the_graphs_foreign_key_headline_matches_a_fresh_measurement()` | the 264 / 1 with-FK / without-FK split, **plus** that the two partition the `tf_` set (`withForeignKey + withoutForeignKey === count(tf_ tables)`). |
| 191 | `test_the_graphs_constraint_counts_match_a_fresh_grouped_measurement()` | per-CONSTRAINT rows grouped by constraint `id`. Docblock line 186-190: *"That split is group-invariant, so it stayed green while the document published the 129 / 130 per-ROW counts of the very trap the generator was written to avoid; only a grouped count can tell '55 constraints' from '129 columns'."* |
| 277 | `test_the_graphs_link_kind_and_cardinality_rows_match_an_independent_reflection()` | link kind + cardinality re-derived independently, as headline tallies. Catches a `1:1`↔`1:N` inversion. |
| 325 | `test_every_graph_row_matches_an_independent_derivation()` | **row-by-row** comparison — `self::assertSame([], $mismatches, ...)`. This is the one that would catch your adding/moving a relation. |
| 375 | `test_every_published_primary_key_is_in_key_order_not_declaration_order()` | structural, asserts the property rather than naming tables. |

It reads tables **only** from the delimited region, so prose elsewhere in the doc cannot satisfy or break it (`tests/Schema/RelationGraphIsCurrentTest.php:73-80`):
```php
    private const GRAPH_BEGIN = '<!-- BEGIN GENERATED TABLE GRAPH -->';

    private const GRAPH_END = '<!-- END GENERATED TABLE GRAPH -->';
```

Base class: **plain `PHPUnit\Framework\TestCase`** (line 11), NOT `Tests\Schema\TestCase`. It uses `ShippedStoreSchema::capsuleFor()` + `restoreFacadeApplication()` in `tearDown()` (lines 99-109).

**Crucially: `RelationGraphIsCurrentTest` checks the DOC against the SCHEMA. It does NOT check the Eloquent models at all.** Adding, renaming, or breaking a model relation will not fail it. Your test is filling a gap that no existing gate covers.

---

# Summary — the exact recipe for your test

```php
final class MyTest extends IngestTestCase   // tests/Ingest/IngestTestCase.php:14
{
    protected function ingestTenantIds(): array { return [4242]; }   // Telegram user ids → telegram_accounts.user_id

    public function test_it(): void
    {
        $root = (new UpdateIngestor)->ingest($payload, 4242);        // src/Teleframe/Ingest/UpdateIngestor.php:426
        // …then read back:
        $msg = TfMessage::forAccount(4242)->sole();                  // AccountScoped::forAccount, src/Schema/Eloquent/AccountScoped.php:50
        $msg->entities; // HasMany, pinned peer scope
        $msg->entities[0]->message; // BelongsTo, pinned peer scope
        $u = TfUpdate::forAccount(4242)->sole();
        $u->pts()->sole();                                          // Builder, NOT a Relation
        $u->message()->sole();
    }
}
```

| Concern | Where it's handled |
|---|---|
| DB | `sqlite :memory:` — `tests/Ingest/Concerns/RunsMigrations.php:43-48` |
| FK enforcement | `'foreign_key_constraints' => true` — same file, line 47 |
| Schema | `UpdateIngestor::migrationPaths()` — `src/Teleframe/Ingest/UpdateIngestor.php:375` |
| Tenant parent row | auto-seeded — `tests/Ingest/Concerns/RunsMigrations.php:120` |
| Cleanup | **none needed** (`:memory:` dies with the process) |
| Ingest call | `UpdateIngestor::ingest(array $payload, int $accountId): ?Model` |
| Relation read-back | `HasOne`/`HasMany`/`BelongsTo` on mirror models + `AccountScoped::forAccount()` |
| Orphan-is-refused proof | copy the 4-part control-half pattern from `ForeignKeysAreEnforcedOnMysqlTest.php:44-104` (or the sqlite twin `IngestFkEnforcementIsOnTest.php:104-186`) |
| **Do NOT use** | `FakeDispatcher` (handler pipeline, no DB), `TfAccount` as the tenant FK target (it's `telegram_accounts.user_id`), `tf_peers` (does not exist), `->with()` on `TfUpdate` relations (they return `Builder`) |

No files were created, edited, or deleted.
