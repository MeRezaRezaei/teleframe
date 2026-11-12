You are implementing ONE slice of a verified gap in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`, clean tree, HEAD 32f2690f). Read /home/me/Documents/projects/teleframe/AGENTS.md FIRST and obey it (zero `preg_*` in `src/`, never hand-edit generated artifacts, modules must stay plain-PHP constructible).

## Context (already verified — do not re-litigate)
The package declares two `temporal` schedule-driver config keys, but BOTH can only ever throw, because the `RecurringScheduleClient` interface they need has no production implementor:
- `src/Laravel/config/store-backup.php:52` → `'publisher' => env('TELEFRAME_STORE_BACKUP_SCHEDULES', 'null')`, resolved at `src/Laravel/StoreBackupServiceProvider.php:363-416` (`:374` resolves, `:376-378` null → NullSchedulePublisher, `:380-408` temporal → resolves a host-bound client else throws at `:400-401`, `:413-415` unknown → throws).
- `src/Laravel/config/app.php:64` → `'schedules' => env('TELEFRAME_APP_SCHEDULES', 'null')`, `:67` `schedules_dsn`, `:71` `schedules_task_queue`; wired in `src/Laravel/AppServiceProvider.php` (around `:150-170`) which builds a real `TemporalSchedulePublisher` but throws when no client is bound.

Consequence: the recurring backup dump and the recurring app call — both named explicitly by the user ("i prefer ... temporral for shcduls we have them both installed baremetal in this os") — have no reachable path that is not host-written PHP.

Another agent is CONCURRENTLY creating the production client these providers need. You do not write it. Its contract, which you code against:

```php
namespace MeRezaRezaei\Teleframe\Store\Schedules;

final class TemporalClientResolver
{
    public function __construct(private ?RecurringScheduleClient $hostBound = null) {}
    // host-bound client WINS -> SDK-backed client -> throws RuntimeException naming temporal/sdk.
    public function resolve(string $dsn, string $namespace = 'default'): RecurringScheduleClient;
}
```

## YOUR SLICE — you own EXACTLY these files, and no others
EDIT:
- `src/Laravel/StoreBackupServiceProvider.php` (only the schedule-publisher resolution, ~`:363-416`)
- `src/Laravel/AppServiceProvider.php` (only the schedule-publisher resolution, ~`:150-170`)
- `tests/Laravel/BackupSchedulePublisherTest.php` (the fake client at `:159` and the missing-client assertions around `:93`)
- `CHANGELOG.md` (only lines ~`:270-290`, the capability-3 schedule note)
ADD (tests only):
- one new test file under `tests/App/` covering the app-driver resolution

**DO NOT create or edit** anything under `src/Teleframe/Store/Schedules/`, `docs/superpowers/specs/`, or `tests/Store/` — another agent owns those. DO NOT run `git add -A`. DO NOT commit. DO NOT run the full `composer verify` (slow; tree is shared).

## What to change
1. **Both providers** resolve their `temporal` driver through `TemporalClientResolver` instead of demanding a host binding. A host-bound `RecurringScheduleClient` in the container still WINS (backward compatibility: every existing third-party implementor keeps working untouched). With no host binding, the resolver returns the package's own SDK-backed client when `temporal/sdk` is installed, and throws the named refusal when it is not.
2. The current "throw at resolve time" behaviour must REMAIN for the genuinely-missing case (no host client AND no SDK) — never a silent degrade to `NullSchedulePublisher`. A silently-disabled backup schedule while the host believes it is armed is the worst available failure.
3. `null` stays the shipped default (no behaviour change for an existing host). An UNKNOWN driver value still throws loudly. Nothing may resolve or dial at boot — the binding must stay lazy so `php bin/standalone-smoke.php` still constructs every module with no container.
4. `CHANGELOG.md:274-283` currently tells the reader `TELEFRAME_STORE_BACKUP_SCHEDULES=temporal` arms the recurring dump, with a narrower note at `:283`. Correct it to the truth AFTER your change: it arms the schedule using either a host-bound client or the package's optional SDK-backed client, and refuses by name when neither is available. State the optional dependency honestly. Do not overstate: there is still no live-Temporal-server verification in this repo.
5. Tests: keep the existing `null`-default, unknown-driver-loud, and no-dial-on-construct pins; keep the missing-client assertion but update it to the NEW message (it must still name the class/package to bind or install); add a pin that a host-bound client still wins; add the app-driver equivalent in the new test file.

## Verification you must run and paste
- `php -l` on both edited providers.
- `vendor/bin/phpunit tests/Laravel/BackupSchedulePublisherTest.php` and your new `tests/App/` file.
- `grep -rn 'preg_' src/Laravel/StoreBackupServiceProvider.php src/Laravel/AppServiceProvider.php` → must show only pre-existing hits, none added by you.

## Report back (concise)
The exact diff shape of both provider resolutions, the new/changed test names, the CHANGELOG wording you settled on, and any place where the SDK-absent path could still silently no-op.

I'll start by reading AGENTS.md and the files I own.

Now the import.

Now the CHANGELOG.

Now verification.

Good, `app-call-status-ping` is right. Re-running:

The resolver landed. Re-running:

Done. Only my four files (+ the new test) touched; `docs/verbatim-goals.md` and the two `src/Teleframe/Store/Schedules/*` files are the other agent's. Nothing staged, nothing committed.

**Diff shape (identical in both providers)**
```php
if ($driver === 'temporal') {
    $dsn = (string) ($config->get('<…>.dsn') ?? '127.0.0.1:7233');

    $client = $app->bound(TemporalScheduleClient::class)
        ? $app->make(TemporalScheduleClient::class)     // host binding WINS verbatim
        : (new TemporalClientResolver)->resolve($dsn);  // SDK-backed, or throws by name

    return new TemporalSchedulePublisher(dsn: $dsn, client: $client, taskQueue: …);
}
```
The old `if ($client === null) throw …missingClientMessage()` block is gone; the refusal now comes from the resolver, still at resolve time. `null` default and the unknown-driver throws are untouched; both bindings stay deferred singletons. `StoreBackupServiceProvider.php:409`, `AppServiceProvider.php:245`; both got the `use …Schedules\TemporalClientResolver;` import (note: the App import was silently dropped once by a concurrent write and I re-added it — worth a glance if that file moves again).

**Tests**
- `tests/Laravel/BackupSchedulePublisherTest.php`: replaced `test_the_temporal_driver_refuse_s_at_config_time_and_names_what_is_missing` (now expects `temporal/sdk` in the message) and `test_the_refusal_does_not_claim_the_sdk_is_a_runtime_dependency` → `test_the_refusal_names_the_missing_temporal_sdk_and_never_degrades_to_the_null_publisher`; added `test_a_host_bound_recurring_client_still_wins_over_the_packaged_sdk_client`. Kept: null default, honest 'skipped', unknown-driver loud, no-dial-on-construct, host client injected from config DSN, daily dump recurs.
- New `tests/App/AppScheduleDriverTest.php` (6 tests): null default, temporal refuses naming `temporal/sdk`, refusal never degrades to null, host-bound client wins + `app-call-status-ping` recurs every 1800s on `app-calls`, unknown driver loud, no dial on construct.

**CHANGELOG** (capability-3, `:272-292`): `temporal` now arms "through `TemporalClientResolver`" — host-bound client wins verbatim, else the package's own **optional** `temporal/sdk`-backed client when installed, constructed lazily (nothing dials at boot), `temporal/sdk` explicitly not a production dependency (require-dev); with neither it "refuses at config time by name, stating what to bind or install" and never degrades to `null`. Added: same resolver backs `TELEFRAME_APP_SCHEDULES`, and an explicit "**No live-Temporal-server verification exists in this repo**" line. The config-file comments at `src/Laravel/config/app.php:53-59` and `store-backup.php` still say the old thing — not my files, left for the config owner.

**Verification**
- `php -l` clean on both providers (and both test files).
- `vendor/bin/phpunit tests/Laravel/BackupSchedulePublisherTest.php tests/App/AppScheduleDriverTest.php` → `OK (15 tests, 33 assertions)`.
- `grep -rn 'preg_'` on both providers → no hits (exit 1), nothing added.
- Also ran `php bin/standalone-smoke.php` → exit 0.

**Where the SDK-absent path could still silently no-op:** nowhere in this wiring — no host client + no SDK is a `RuntimeException` at resolve time, and no branch falls back to `NullSchedulePublisher`. The residual risks are (a) a host that binds only the one-shot `TemporalScheduleClient` still gets a one-shot publisher, which reports "started ONCE, not recurring" in its status rather than arming a cadence — honest, but a host that ignores status text believes the calls recur; (b) if `grpc` is loaded and `temporal/sdk` classes exist but the DSN is unreachable, the client is constructed lazily and the failure surfaces at `install()`/first schedule write, not at resolve — loud, but later than the refusal.
