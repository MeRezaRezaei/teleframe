You are implementing ONE slice of a verified gap in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`, clean tree, HEAD 32f2690f). Read /home/me/Documents/projects/teleframe/AGENTS.md FIRST and obey it (especially: zero `preg_*` in `src/`, never hand-edit generated artifacts, plain-PHP-constructible modules).

## Context (already verified — do not re-litigate)
The package has a `SchedulePublisher` seam and a `RecurringScheduleClient` interface meant to arm RECURRING schedules, but **the only implementors in the whole tree are anonymous classes inside tests**. So `TELEFRAME_STORE_BACKUP_SCHEDULES=temporal` and `TELEFRAME_APP_SCHEDULES=temporal` can only ever throw. The user (verbatim) said: "i prefer ... temporral for shcduls we have them both installed baremetal in this os".

Key facts:
- `src/Teleframe/Store/Schedules/TemporalScheduleClient.php` — one method `startWorkflow(string $workflow, string $taskQueue, array $args): string`.
- `src/Teleframe/Store/Schedules/RecurringScheduleClient.php` — extends it, adds `createOrUpdateSchedule(string $scheduleId, string $activity, int $intervalSeconds, string $taskQueue, array $args = []): string`. Idempotent by schedule id, per its docblock.
- `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php` — consumes the interface; has `missingClientMessage()`.
- `composer.json` has `temporal/sdk: ^2.19` in **require-dev** and `vendor/temporal/sdk` IS installed. So a real SDK-backed client can be written and tested here, but must ship as an OPTIONAL runtime dependency.
- Read the actual SDK API yourself from `vendor/temporal/sdk/` (namespace `Temporal\`) before writing anything. Do not guess method names.

## YOUR SLICE — you own EXACTLY these files, and no others
NEW:
- `src/Teleframe/Store/Schedules/SdkTemporalScheduleClient.php`
- `src/Teleframe/Store/Schedules/TemporalClientResolver.php`
- `tests/Store/SdkTemporalScheduleClientTest.php`
- `docs/superpowers/specs/2026-09-27-temporal-schedule-client.md`

Another agent is concurrently editing `src/Laravel/StoreBackupServiceProvider.php`, `src/Laravel/AppServiceProvider.php`, `CHANGELOG.md` and `tests/Laravel/BackupSchedulePublisherTest.php`. **DO NOT TOUCH THOSE.** Do not run `git add -A`, do not commit, do not run `composer verify` (slow, and the tree is shared).

## REQUIRED CONTRACT (the other agent codes against this exact shape — do not rename)
```php
namespace MeRezaRezaei\Teleframe\Store\Schedules;

final class SdkTemporalScheduleClient implements RecurringScheduleClient
{
    public function __construct(object $scheduleClient, private string $namespace = 'default') {}
    // $scheduleClient is a Temporal SDK schedule client object; typed as object so the
    // class loads with the SDK absent. No constructor-time dialing.
    public function startWorkflow(string $workflow, string $taskQueue, array $args): string;
    public function createOrUpdateSchedule(string $scheduleId, string $activity, int $intervalSeconds, string $taskQueue, array $args = []): string;
    public static function sdkMissingMessage(int $scheduleCount = 0): string;   // names temporal/sdk + the composer require
}

final class TemporalClientResolver
{
    // $hostBound: a host-bound RecurringScheduleClient, or null.
    public function __construct(private ?RecurringScheduleClient $hostBound = null) {}
    // Resolution order: host-bound client WINS -> then the SDK-backed client ->
    // then throw a RuntimeException whose message is SdkTemporalScheduleClient::sdkMissingMessage().
    // NEVER silently returns a null/no-op publisher.
    public function resolve(string $dsn, string $namespace = 'default'): RecurringScheduleClient;
}
```

## Non-negotiables
1. The SDK must be touched ONLY behind `class_exists` guards, so the classes load and the whole `src/` stays plain-PHP constructible with the SDK absent. Nothing may typehint an SDK class in a signature or a property.
2. `createOrUpdateSchedule` must be genuinely idempotent by schedule id: calling it twice refreshes ONE schedule (use the SDK's upsert/describe-and-update, not "create"), and it must honour `intervalSeconds` as a real interval spec. An `intervalSeconds <= 0` must be refused loudly, never coerced.
3. Tests must exercise the client against the **real SDK objects** (construct them from `vendor/temporal/sdk` and inject via the constructor, or use the SDK's own test doubles/`WorkflowReplayer`-adjacent facilities if they exist). A hand-rolled double of OUR OWN interface is forbidden for the idempotence/cadence proof — that is the exact false-green shape this goal exists to kill. If the SDK cannot be constructed without a live server, inject a real SDK service-client double (check `vendor/temporal/sdk` for `*ClientInterface` / mock-friendly interfaces) and assert on what was passed to the SDK.
4. Tests required: (a) two `createOrUpdateSchedule` calls with the same id produce ONE schedule, not two; (b) the interval passed to the SDK equals `intervalSeconds`; (c) `sdkMissingMessage()` names `temporal/sdk`; (d) the resolver returns the host-bound client when one is given (host wins); (e) the resolver throws with the named message when no host client exists and the SDK is unavailable/absent; (f) constructing the client dials nothing.
5. Zero `preg_*` anywhere in new code. No regex at all.
6. PHPDoc must state plainly: which SDK class is used, that it is an optional runtime dependency, and what happens when absent. Do not claim the capability is proven against a live Temporal server — it is not.
7. Follow the file conventions of the neighbouring classes (strict_types, final classes, rich PHPDoc with the reasoning, no Laravel container dependency in `src/Teleframe/`).

## Definition of done (verify yourself before reporting)
- `php -l` clean on all new files.
- `vendor/bin/phpunit tests/Store/SdkTemporalScheduleClientTest.php` green.
- `grep -rn 'preg_' src/Teleframe/Store/Schedules/SdkTemporalScheduleClient.php src/Teleframe/Store/Schedules/TemporalClientResolver.php` → empty.

## Report back (concise)
The exact public signatures you shipped, the SDK classes/methods you call, how you proved idempotence and cadence, the test output line, and anything the other agent must know to wire the providers.

I'll start by reading AGENTS.md and the existing seam files.

Now let me read the actual SDK API.

Now writing the client.

Now the resolver.

Green. Now let me see the 15 notices.

Both proofs are falsifiable. Now verify the "SDK absent" claim.

Now fix the `withInput` phpstan finding honestly.

Now the final verification sweep: SDK-absent proof again, neighbouring suites, and the regex check.

Done. All four files are mine, nothing else touched.

## Shipped signatures

`src/Teleframe/Store/Schedules/SdkTemporalScheduleClient.php`
```php
public function __construct(object $scheduleClient, string $namespace = 'default')  // readonly
public function namespace(): string
public function startWorkflow(string $workflow, string $taskQueue, array $args): string
public function createOrUpdateSchedule(string $scheduleId, string $activity, int $intervalSeconds, string $taskQueue, array $args = []): string
public static function sdkMissingMessage(int $scheduleCount = 0): string
```
`src/Teleframe/Store/Schedules/TemporalClientResolver.php`
```php
public function __construct(?RecurringScheduleClient $hostBound = null, ?Closure $sdkFactory = null)
public function hostBound(): ?RecurringScheduleClient
public function resolve(string $dsn, string $namespace = 'default'): RecurringScheduleClient
public static function sdkInstalled(): bool
```
`$scheduleClient` is `object` + `method_exists` duck typing; the only SDK symbols are `use` imports (which do not autoload). Verified: with an autoloader that refuses every `Temporal\*` class, both files load, `sdkInstalled()` is `false`, `resolve()` throws naming `temporal/sdk`, and the client throws by name.

## SDK classes/methods called
`ScheduleClientInterface::createSchedule()/getHandle()`, `ScheduleHandle::describe()/update()`, `Schedule`, `ScheduleSpec::withAddedInterval()`, `IntervalSpec::new()`, `StartWorkflowAction::new()->withTaskQueue/withWorkflowId/withWorkflowIdReusePolicy(AllowDuplicate)/withInput(EncodedValues::fromValues([$args]))/withStaticSummary()`, `ScheduleOptions::withNamespace()`, `WorkflowOptions::withTaskQueue()`, `WorkflowClientInterface::newUntypedWorkflowStub()/start()`; resolver builds `GRPC\ServiceClient::create($dsn)` + `ScheduleClient::create(..., ClientOptions::withNamespace())`.

## How idempotence + cadence are proven
`getHandle()` (no RPC) → `describe()`; only gRPC `NOT_FOUND` (5) means "create", every other error is rethrown. Exists → `update()`; absent → `createSchedule()`. Tests use the **real** SDK DTOs, `ScheduleMapper`, protobuf marshalling, `ScheduleClient`, `ScheduleHandle` and the real `ServiceClientException`; the only double is a stateful PHPUnit stub of the SDK's own `GRPC\ServiceClientInterface` (store keyed by id; duplicate create → `ALREADY_EXISTS`; absent describe → `NOT_FOUND`; update replaces).

Falsifiability was **checked, not assumed**: deleting the describe/upsert branch → 4 failures (`ALREADY_EXISTS`); replacing the interval with a constant → 4 failures.

## Output
```
OK (19 tests, 66 assertions)     vendor/bin/phpunit tests/Store/SdkTemporalScheduleClientTest.php
[OK] No errors                    phpstan --level=5 src/Teleframe/Store/Schedules/
grep -rn 'preg_' <both src files> → empty
OK (12 tests, 30 assertions)      TemporalSchedulePublisherTest + RecurringSchedulePublisherTest
```

## For the other agent (wiring)
- `new TemporalClientResolver($hostBound)` is the only call shape you need — the second arg is an optional test/host seam (`fn(string $dsn, string $namespace): ?RecurringScheduleClient`), default gives the real SDK-from-DSN path.
- Resolution order is **host binding → SDK → `RuntimeException(SdkTemporalScheduleClient::sdkMissingMessage())`**. It never returns null, so your "refuse at resolve time" throw can be replaced by: try `resolve($dsn, $namespace)`, catch and rethrow with a driver-naming prefix.
- Nothing dials: `GRPC\ServiceClient::create()` wraps a lazy connection factory, so binding at config time is safe.
- Two docblocks in the old publishers/interfaces still say "this package ships no implementor" — I did not edit them (out of my slice). They are now inaccurate and worth a CHANGELOG/doc pass.
- The `temporal` driver is no longer a guaranteed throw **only if the host has `temporal/sdk` + ext-grpc**; `TemporalClientResolver::sdkInstalled()` is the check.
