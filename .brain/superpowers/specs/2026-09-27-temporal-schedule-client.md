# Temporal schedule client — spec (2026-09-27)

## The gap

The package ships a `SchedulePublisher` seam and a `RecurringScheduleClient`
interface meant to arm **recurring** Temporal schedules. The only implementor of
either interface in the whole tree was an anonymous class inside a test. So:

- `TELEFRAME_STORE_BACKUP_SCHEDULES=temporal` could only ever reach the
  "no client is bound" refusal in `TemporalSchedulePublisher::install()`,
- and both provider wirings had to **throw** for driver `temporal`.

The user asked for this by name: *"i prefer ... temporral for shcduls we have
them both installed baremetal in this os"*. The SDK is already in
`vendor/temporal/sdk` (`require-dev: ^2.19`). The seam was never the missing
piece — the implementor was.

## What ships

Two new classes, both in `MeRezaRezaei\Teleframe\Store\Schedules`:

| File | Role |
| --- | --- |
| `SdkTemporalScheduleClient.php` | The first in-tree `RecurringScheduleClient`, backed by the real Temporal PHP SDK. |
| `TemporalClientResolver.php` | Where a `RecurringScheduleClient` comes from: host binding → SDK → loud refusal. |

Nothing else changes. `TemporalSchedulePublisher`, `TemporalScheduleClient` and
`RecurringScheduleClient` are untouched.

## Public surface (do not rename — providers code against this)

```php
final class SdkTemporalScheduleClient implements RecurringScheduleClient
{
    public function __construct(object $scheduleClient, private string $namespace = 'default');
    public function namespace(): string;
    public function startWorkflow(string $workflow, string $taskQueue, array $args): string;
    public function createOrUpdateSchedule(string $scheduleId, string $activity, int $intervalSeconds, string $taskQueue, array $args = []): string;
    public static function sdkMissingMessage(int $scheduleCount = 0): string;
}

final class TemporalClientResolver
{
    public function __construct(
        private readonly ?RecurringScheduleClient $hostBound = null,
        ?Closure $sdkFactory = null,   // seam: (string $dsn, string $namespace): ?RecurringScheduleClient
    );
    public function hostBound(): ?RecurringScheduleClient;
    public function resolve(string $dsn, string $namespace = 'default'): RecurringScheduleClient;
    public static function sdkInstalled(): bool;
}
```

`$scheduleClient` is typed `object`, not an SDK class, so the file **loads with
the SDK absent**. The second resolver argument is a seam so the "SDK unavailable"
branch is testable; omitting it gives the default SDK-from-DSN behaviour.
`new TemporalClientResolver($hostBound)` — the only shape a provider needs — is
unaffected.

## SDK classes used

All behind runtime `class_exists` / `method_exists` guards; none appears in a
signature or property.

| SDK symbol | Used for |
| --- | --- |
| `Temporal\Client\ScheduleClientInterface` | `createSchedule()`, `getHandle()` |
| `Temporal\Client\Schedule\Schedule` | the schedule DTO |
| `Temporal\Client\Schedule\Spec\ScheduleSpec` / `Spec\IntervalSpec` | the cadence |
| `Temporal\Client\Schedule\Action\StartWorkflowAction` | activity + task queue + input |
| `Temporal\Common\IdReusePolicy::AllowDuplicate` | a tick may re-run while the last run is open |
| `Temporal\Client\Schedule\ScheduleHandle` | `describe()` / `update()` |
| `Temporal\Client\Schedule\ScheduleOptions` | namespace on the create path |
| `Temporal\Client\WorkflowOptions` | task queue for the one-shot half |
| `Temporal\Client\WorkflowClientInterface` | `newUntypedWorkflowStub()` / `start()` |
| `Temporal\Client\ServiceClient` + `Temporal\Client\ScheduleClient` + `ClientOptions` | built by the resolver from the DSN |

`temporal/sdk` remains an **optional runtime dependency** (`require-dev` in this
package, by design — the engine must install without Temporal). A host opts in
with `composer require temporal/sdk`.

## Idempotence: describe, then create-or-update

Temporal's `CreateSchedule` RPC fails with `ALREADY_EXISTS` on a second create.
A boot-time `install()` therefore has to upsert:

```
handle = scheduleClient->getHandle($scheduleId, $namespace)   // no RPC
try    { handle->describe();  /* exists */ }
catch (NOT_FOUND) { scheduleClient->createSchedule($schedule, $options, $scheduleId); }
else              { handle->update($schedule); }            // ONE schedule, refreshed
```

Only a gRPC `NOT_FOUND` (code 5) means "create it". Every other failure — auth,
transport, DNS — is **rethrown**, so a broken install is never mistaken for a
first-time create and a duplicate backup is never silently stacked.

The action's workflow id is the schedule id with `AllowDuplicate`, deliberately:
the server's default (`Unspecified`) resolves to terminate-if-running, which would
kill the run in progress whenever a tick overlapped the last one.

`intervalSeconds <= 0` is refused with `InvalidArgumentException` **before any
RPC** — a non-positive cadence is not "no cadence", it is an unthrottled loop.

## Resolution order

1. A host-bound `RecurringScheduleClient` **wins**, unconditionally.
2. Otherwise the SDK-backed client, built from the DSN.
3. Otherwise `RuntimeException` whose message is
   `SdkTemporalScheduleClient::sdkMissingMessage()` — it names `temporal/sdk` and
   `composer require temporal/sdk`.

It never returns `null` or a no-op publisher.

## Nothing dials

`Temporal\Client\ServiceClient::create()` wraps a *lazy* connection factory (a
closure producing the gRPC stub on first use), so building the client opens no
socket. The resolver is usable at config/resolution time; a resolver that dialled
would open a queue connection during a Laravel boot.

## How this is proven

`tests/Store/SdkTemporalScheduleClientTest.php` — 19 tests, 66 assertions.

Nothing fakes `RecurringScheduleClient` or any of our own interfaces for the
idempotence and cadence proofs. Real: the SDK DTOs, the SDK's `ScheduleMapper`
and protobuf marshalling, `ScheduleClient`, `ScheduleHandle`, `WorkflowOptions`,
and `Temporal\Exception\Client\ServiceClientException` thrown with a real gRPC
`NOT_FOUND` status.

Doubled: exactly one chokepoint — the SDK's own
`Temporal\Client\GRPC\ServiceClientInterface`, as a PHPUnit stub given **stateful
server semantics** (a store keyed by schedule id; create on a duplicate answers
`ALREADY_EXISTS`; describe on an absent id answers `NOT_FOUND`; update replaces
in place).

- (a) two `createOrUpdateSchedule` calls with one id → one schedule, and the exact
  call order `Describe, Create, Describe, Update`;
- (b) the interval read back out of the stored proto equals `intervalSeconds` for
  900, 1 and 86400, and a cadence change mutates the one schedule;
- (c) `sdkMissingMessage()` names `temporal/sdk` and the composer require;
- (d) the resolver returns the host-bound instance, over DSN, namespace and an
  available SDK;
- (e) the resolver throws that exact message when the SDK is unusable;
- (f) constructing the client issues no RPC and registers no schedule.

Plus: a real `TemporalSchedulePublisher` driving this client through `install()`
twice still yields one schedule with the stated cadence; `startWorkflow` returns
the execution id; non-positive intervals are refused before any RPC; a client
missing the schedule (or workflow) surface is refused **by name** rather than
silently doing nothing.

**Falsifiability was checked, not assumed.** Deleting the describe/upsert branch
makes 4 tests fail with `ALREADY_EXISTS`; replacing the interval with a constant
makes 4 fail. These are not green-by-construction tests.

The SDK-absent claim is separately proven by loading both classes with an
autoloader that refuses every `Temporal\*` class: both load, `sdkInstalled()`
returns `false`, and `resolve()` throws the named message.

## Not proven — stated plainly

**No live Temporal server is involved anywhere in this slice.** These tests show
the requests this package hands the SDK are well-formed, idempotent by id, and
carry the stated cadence. They do **not** show that a server accepts them, nor
that it fires on time. A live gate stays opt-in and separate, exactly like every
other live gate in this repo.

## Conventions held

`strict_types`, `final`, rich PHPDoc carrying the reasoning, no Laravel container
dependency in `src/Teleframe/`, and **zero regex** (`grep -rn 'preg_'` on both
new source files is empty).
