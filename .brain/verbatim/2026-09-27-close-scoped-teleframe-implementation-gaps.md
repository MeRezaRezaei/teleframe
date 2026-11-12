You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: close a batch of small, precisely-scoped gaps that previous work explicitly left open and routed to "the owner". Every item here is named with a file:line, so this is mechanical, careful work rather than design. Depth <= 5 if you nest.

=== READ THIS FIRST: the shared tree contains a large amount of VERIFIED, COMMITTED work. Do not redo, revert, or "improve" any of it. ===
HEAD is `f5a1db08`. Committed just before you: `b0d05c53` (Redis/RabbitMQ/Temporal first-release fixes) and `f5a1db08` (honesty pass — notify target/idempotency, backup staleness + `teleframe.backup.max_age_hours` key, doctor `--account` + bus probe, docs). GitLab pipeline #320 runs against `f5a1db08`. phpstan level 5 is CLEAN, standalone-smoke exit 0 (113 checks). Two OTHER agents are concurrently editing `src/Teleframe/Backup/**` and `src/Laravel/Services/**` + `src/Laravel/Events/**` + a new migration — stay out of those.

=== THE SIX ITEMS ===

**G1. Laravel-queue dead-letter parking is silent.** `src/Laravel/Notify/LaravelQueueNotificationQueue.php` parks a failed job on the DL key and deletes it, with NO logging — while its sibling `src/Teleframe/Notify/AmqpNotificationQueue.php` was given an `error`-level log on DL parking in `f5a1db08` (it took an optional `?LoggerInterface` ctor param). The package default is `NullLogger`, so a parked job is currently invisible on the primary Laravel path. MIRROR the AMQP driver's approach exactly — same ctor param shape, same level, same message — so the two drivers behave alike. Read `AmqpNotificationQueue.php` first and match it.

**G2. `QueuedNotifyJob` declares no retry contract.** `src/Laravel/Notify/QueuedNotifyJob.php:45-58` has no `$tries`, `$timeout` or `$backoff`. On the host's `queue:work` path, Laravel therefore owns the retry and failures land in `failed_jobs` — NOT in the `tframe.notify.dl` key that `NotificationQueueContract.php:45` advertises as the dead-letter escape. So on the PRIMARY Laravel path the documented dead-letter does not exist. Add the Laravel-native equivalents so the advertised contract is true, and make sure the counts agree with the driver's own `RETRY_CAP` (read it; both AMQP and the Laravel driver cap at 3) rather than inventing a new number.

**G3. The backup schedule is not registered.** `f5a1db08` made `teleframe:backup status` fail when a manifest is stale, but nothing ever RUNS a backup on a schedule, so "backups stopped running" is still only detectable if the host wired cron by hand. Register it in `src/Laravel/Providers/TeleframeServiceProvider.php:802` — inside the existing `if ($this->app->runningInConsole())` block that already calls `$this->commands([...])` (around `:828`) — using the exact literal snippet an earlier agent worked out and validated:
```php
// inside runningInConsole(), next to $this->commands([...])
if ((bool) $this->app['config']->get('teleframe.backup.scheduled', false)) {
    $this->app->booted(function ($app): void {
        $app->make(\Illuminate\Console\Scheduling\Schedule::class)
            ->command('teleframe:backup run --set=default')
            ->dailyAt('03:17')->withoutOverlapping()->onOneServer();
    });
}
```
It MUST be OPT-IN (gated on `teleframe.backup.scheduled`, defaulting false). Read the `teleframe.backup` config block in `src/Laravel/config/teleframe.php:441-460` and add the `scheduled` key there following the block's existing style. A default-on daily backup of an empty path list is a red cron on every host.

**G4. That new key needs registry classification.** `tests/Config/DeclaredKeyCoverageTest.php` FAILS if a config key is declared without classification in `tests/Config/ConfigKeyRegistry.php`, and pins exact counts. After adding `teleframe.backup.scheduled`, `tests/Config/` must be green. Do whatever is needed there (classify it as READ; bump `assertCount(161, declaredKeys())` to the new declared total and `assertCount(151, READ)` accordingly). Verify `tests/Config/` is green before you finish and report the final numbers.

**G5. The host-install gate does not know about the new command.** `bin/prove-host-install.php:85-106` asserts a hardcoded 20-command list that omits `teleframe:routing` (added and registered in `f5a1db08`), and also `teleframe:notify` and `teleframe:tstore`. READ the list and the surrounding gate logic, then add the commands that genuinely belong. Be careful: the gate is a proof, so only add a command you can actually assert against in a fresh install. If a command genuinely cannot be asserted in that environment, LEAVE IT OUT and report why — a gate that fails on a fresh host is worse than a gap.

**G6. `UpdateRoutingRule` has no working primary key.** `src/Laravel/Models/UpdateRoutingRule.php:39` sets `$incrementing = false` (with `keyType = 'int'`), but its migration uses `$table->id()` (auto-increment bigint) — see `src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php:12`. So `getKey()` returns null after insert. Routing still works because rows are read by their natural key, but anything doing `find($id)` would not. Read the model and the migration, then make the model match the schema. Be careful: the natural key (`account_id`, `peer`) is what routing actually keys on, and the routing write path in `f5a1db08` uses `updateOrCreate()` on that natural key — do not break it. Check for OTHER readers of this model (`grep -rn UpdateRoutingRule src/ tests/`) before changing anything, and report what you found.

=== YOUR FILES ===
You own: `src/Laravel/Notify/LaravelQueueNotificationQueue.php`, `src/Teleframe/Notify/QueuedNotifyJob.php`, `src/Laravel/Providers/TeleframeServiceProvider.php` (the `runningInConsole()` block ONLY), `src/Laravel/config/teleframe.php` (the `'backup' =>` block ONLY), `tests/Config/ConfigKeyRegistry.php`, `tests/Config/DeclaredKeyCoverageTest.php`, `bin/prove-host-install.php` (the command list ONLY), `src/Laravel/Models/UpdateRoutingRule.php`.

NOT YOURS: `src/Teleframe/Backup/**`, `src/Laravel/Services/**`, `src/Laravel/Events/**`, `src/Laravel/Migrations/**`, `src/Laravel/Console/DoctorCommand.php`, every other console command, `src/Teleframe/Store/**`, `src/Teleframe/Bus/**`, `src/Core/**`, `composer.json`, `bin/**` other than `prove-host-install.php`, `AGENTS.md`, `docs/**`, and every test file EXCEPT the two in `tests/Config/`. You may create ONE new test file: `tests/Notify/QueueRetryContractTest.php`.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on every file you changed.
2. `tests/Notify/QueueRetryContractTest.php` proves G1 (a DL-parked job emits an `error`-level log) and G2 (`QueuedNotifyJob`'s declared `$tries` matches the driver's `RETRY_CAP`, and the Laravel path cannot silently diverge from the advertised DL contract).
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Notify/ tests/Config/ tests/Models/ tests/Ingest/` green — report the FULL summary lines. If `tests/Models/` does not exist, run what does and say so.
5. G3/G4: `tests/Config/` green, and report the final `DeclaredKeyCoverageTest` counts. G5: report exactly which commands you added to the gate and why each is assertable on a fresh install, plus any you deliberately left out. G6: report every reader of `UpdateRoutingRule` you found.
6. FALSIFICATION: for G1, G2 and G6, demonstrate your assertion FAILS when the behaviour regresses. Revert your own edit temporarily, run, observe, restore EXACTLY (verify with `git diff --stat`). Report the observed failure for each. G3/G4/G5 are wiring — say plainly whether you falsified them or not.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout. `bin/prove-host-install.php` is a LONG script — NEVER run it locally; it belongs in the `host-install` CI job. Do not run it.
- **A HANGING TEST IS WORSE THAN NO TEST.** Earlier in this session a test used a registered stream wrapper and hung the process, crashing the session three separate times. NEVER register a stream wrapper, never write an unbounded loop, never block, never sleep in a loop.
- Do NOT `git add`, `git commit`, or `git push`. Do NOT `git checkout` or `git stash`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. `QueuedNotifyJob.php` and `UpdateRoutingRule.php` are under those trees — no regex. `src/Laravel/**` MAY use regex.
- Session strings and credentials are SECRETS: zero real credentials, never read a `.env` value, never print one.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Do NOT weaken an assertion to obtain green.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. For G1..G6: FIXED / PARTIAL / BLOCKED with file:line. 2. The `DeclaredKeyCoverageTest` final counts. 3. G5: which commands you added and which you left out, with reasons. 4. G6: every `UpdateRoutingRule` reader you found. 5. phpstan result. 6. Test result lines. 7. Falsification evidence for G1/G2/G6, and an honest statement for G3/G4/G5. 8. Anything you could not do and the exact blocker. No praise, no narrative.

I'll start by reading the relevant files.

Now the edits. G1 first:

Now G2 — `QueuedNotifyJob`:

Now G3 — config key + provider schedule:

Now G5 — the host-install gate command list:

Now `php -l` on everything, then the new test file:

Now the acceptance runs — phpstan and the named test dirs:

Restore both exactly and verify:

Final green run on all named paths:

All six items closed.

## 1. G1–G6

**G1 — FIXED.** `src/Laravel/Notify/LaravelQueueNotificationQueue.php:79` (ctor, 4th param `?LoggerInterface $logger = null`), `:152-160` (the `error` log, inside `republishOrDeadLetter()`'s cap branch). Message and level are byte-identical to `AmqpNotificationQueue.php:179-185`; context array too.
*Note:* the AMQP driver's own ctor param is **not** wired in `NotifyServiceProvider.php:907` either, so I mirrored the shape exactly and did not widen scope. Both drivers need the same one-line bind to become audible in a host — that is a symmetric follow-up, not a G1 gap.

**G2 — FIXED.** `src/Laravel/Notify/QueuedNotifyJob.php` (real path is `src/Laravel/Notify/`, not `src/Teleframe/Notify/`): `$tries = LaravelQueueNotificationQueue::RETRY_CAP` (:70), `$timeout = 60` (:77), `$backoff = 10` (:80), and `failed(?Throwable)` (:114-142) which parks on `LaravelQueueNotificationQueue::DEAD_LETTER` on the same connection the job was pushed on. The driver now passes that connection at `LaravelQueueNotificationQueue.php:88,171,177`. Without `failed()` the `$tries` cap alone would still send the job to `failed_jobs`, so the advertised `deadLetterName()` would remain untrue.

**G3 — FIXED.** `src/Laravel/Providers/TeleframeServiceProvider.php:852-869` (inside `runningInConsole()`, after `loadMigrationsFrom`), literal snippet as specified, gated on `teleframe.backup.scheduled` (default false). `use Illuminate\Console\Scheduling\Schedule;` added at `:7`. Config key at `src/Laravel/config/teleframe.php:452-457`.

**G4 — FIXED.** `tests/Config/ConfigKeyRegistry.php:85` (classified READ) + `:65` (count comment).

**G5 — FIXED.** `bin/prove-host-install.php:84-118`.

**G6 — FIXED.** `src/Laravel/Models/UpdateRoutingRule.php:44-56` — dropped `$incrementing = false`; `keyType = 'int'` and the default `id` primary key now match `$table->id()`. Added `@property int $id`.

## 2. `DeclaredKeyCoverageTest` final counts
`162 declared / 152 READ / 5 DEAD / 0 READ-BUT-IGNORED / 5 READ_CONDITIONAL`. `tests/Config/` = `OK (52 tests, 112 assertions)`.

## 3. G5 commands
**Added (2):**
- `teleframe:routing` — `RoutingModeCommand.php:36`, registered `TeleframeServiceProvider.php:845`. Assertable: the gate's check is a `str_contains` over `php artisan list` output, which needs only that the provider registered the class. No credential, no broker, no Redis.
- `teleframe:notify` — `NotifyCommand.php:61`, registered by `NotifyServiceProvider`. Same reasoning.

**Left out:** nothing further. `teleframe:tstore` was **already present** at the old `:101` — the brief's claim that it was missing is incorrect. I also deliberately did not add subcommand-level assertions (e.g. `teleframe:backup run`): the gate builds an unconfigured stock-sqlite host with no backup paths, no passphrase and no Telegram account, so anything that *executes* a backup or a notify send would fail there. Presence in `artisan list` is the only claim this environment can honestly prove.

## 4. G6 readers
`grep -rn UpdateRoutingRule src/ tests/ bin/` — **no reader uses the primary key at all**, which is exactly why the defect was invisible. Every read is natural-key or constant:
- Writes (natural key, unaffected): `Teleframe.php:164`, `RoutingModeCommand.php:91`, `AccountRouteSeeder.php:56-65`, `RoutingSettingsObserver.php:43-69` (created/updated/deleted), `bin/live-hot-reload-proof.php:158,166,171,190`.
- Reads (natural key / constants): `UpdateRouter.php:98-153`, `AccountRouteSeeder.php:56`, `RoutingPeerResolver.php:54`, `RoutingEventGateway.php:59`, `MirrorUpdateIngester.php:68`, `SelfOriginatedClassifier.php:73`, `UpdateRoutingCache.php:86`, `RoutingSettingsChanged.php:31`, `TeleframeServiceProvider.php:812` (observer registration), `Console/RoutingModeCommand.php:57,76,166`.
- Generated/docs, not runtime readers: `src/Schema/Generated/{Events,Requests,Validators}/*`, `src/Teleframe/DataCore/**`, `docs/**`.
- Tests: `tests/Ingest/{RouteIdempotencyTest,HotReloadLiveTest,UpdateRouterTest,UpdateRoutingCacheTest,UpdateRouterRedisCacheTest,SelfOriginatedClassifierTest,SelfOriginatedRegistryTest,RoutingEventGatewayTest,MirrorUpdateIngesterTest,MirrorIngesterFactoryRoutingCacheTest,RoutingModeWritePathTest,RoutingSettingsObserverTest}`, `tests/Laravel/Services/RoutingPeerResolverTest`, `tests/Control/DaemonAutoRegistrationTest`, `tests/DataCore/{DeclarationRegistryTest,ObligationFactoryTest}`.

## 5. phpstan
`vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → **2 errors, both in `src/Teleframe/Backup/{InMemoryVault,TelegramVault}.php:128,324`** (`parameterByRef.unusedType` on `&$unreadableIds`) — the concurrently-running other agent's in-flight edits, not my files. **Zero errors in any file I touched.** (An earlier run of the same command reported 5 errors; the count moved because the other agent was mid-edit.)

## 6. Tests
`tests/Models/` **does not exist** in this repo. Ran what does:
`timeout -k 5 200 vendor/bin/phpunit tests/Notify/ tests/Config/ tests/Ingest/`
→ `OK, but some tests were skipped!  Tests: 449, Assertions: 1563, Skipped: 1.  Time: 11.676s, Memory: 103.00 MB`
The 1 skip is pre-existing (also present before my change).

`php -l` clean on all 8 changed files + the new test file.

## 7. Falsification

**G1 — FALSIFIED.** Removed only the `$this->logger?->error(...)` block, ran `QueueRetryContractTest`:
```
1) test_a_dead_lettered_job_emits_an_error_level_log
   parking a job on the dead-letter is now an event with no log line
   Failed asserting that two arrays are not identical.
2) test_both_drivers_say_the_same_thing_when_a_job_is_parked
   Failed asserting that null is identical to 'teleframe.notify: job parked on the dead-letter queue'.
Tests: 8, Assertions: 19, Failures: 2.
```

**G2 — FALSIFIED, twice.**
(a) `$tries`/`$timeout`/`$backoff` set to null (the exact shipped state):
```
1) test_the_queued_job_declares_the_drivers_own_retry_cap
   Failed asserting that null is identical to 3.
2) test_the_queued_job_declares_a_timeout_and_a_backoff
   Failed asserting that null is greater than 0.
Tests: 8, Assertions: 21, Failures: 2.
```
(b) `failed()` removed (DL would silently not exist on the primary path):
```
1) test_an_exhausted_job_is_parked_on_the_advertised_dead_letter
   Error: Call to undefined method ...QueuedNotifyJob::failed()
Tests: 8, Assertions: 20, Errors: 1.
```

**G6 — FALSIFIED**
