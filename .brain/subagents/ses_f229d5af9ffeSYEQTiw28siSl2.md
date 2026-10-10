# Subagent report `ses_f229d5af9ffeSYEQTiw28siSl2`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f229e185effeRI3TKG5l6AijS3`
- title: Verify capability wiring goals (@explore subagent)
- started: 2026-09-26T11:03:44Z
- messages: 41
- tokens in/out/reasoning: 89502/12887/9758

---

Audit complete. No files were modified — `git status` shows only pre-existing uncommitted work (verbatim archive, `StoreBackupServiceProvider.php`, auth files) that predates this audit.

---

# G1 — Daemon live re-seat + singleton handler: **VERIFIED** (2 caveats)

**Real code, wired into the real loop:**
- `src/Teleframe/Daemon/Daemon.php:119` `seat()`, `:144` `unseat()`, `:152` `seatedIds()`; no-op re-seat guard at `:127-129` (`if (isset($this->accounts[$accountId])) { return; // keep the seated worker's connection — no reconnect }`).
- `DaemonCommand`: `armReloadWatch():457`, `noteReloadPayload():472` (`:475` `JSON_THROW_ON_ERROR`, `:480` kind filter), `reseatAccounts():496`, `planReseat():679` (pure diff), `buildDaemon():434` — and critically `DaemonCommand.php:445`:
  ```php
  $daemon->onLoop(fn () => $this->reseatAccounts($daemon));
  ```
  so reseat is on the real rotation, not just reachable.
- `HandlerRegistry::instance():35` is a real static singleton (`:24 private static ?self $instance`, `:37 return self::$instance ??= new self`). `TeleframeServiceProvider.php:110` binds `HandlerRegistry::class` → `HandlerRegistry::instance()`; `Teleframe::observe():132` / `ignore():157` are real and route through `$this->container->get(HandlerRegistry::class)`.
- `tests/Control/DaemonLiveReseatTest.php` = 6 tests, real Eloquent `TfAccount` rows against a real migrated `tf_accounts` table, real `Daemon::run()` loop, real `armReloadWatch` + `resolveAccounts` + `buildDaemon`. Test 5 asserts `[1 => 1, 2 => 1] $state->builds` and `[1 => 3, 2 => 1] $state->runs` — real loop behaviour, not a double's return.
- **Route seeder IS invoked.** `TeleframeServiceProvider.php:209` binds `ROUTE_SEEDER_KEY` → the real `AccountRouteSeeder` (singleton at `:188-207`); `DaemonCommand::seedRoute():577` is called on seat (`:527`) and `forgetRoute():595` on unseat (`:515`).

**Caveat 1 — `SESSION_RESOLVER_KEY` is not bound anywhere in `src/`.**
`rg SESSION_RESOLVER_KEY src/ tests/` returns only the const definition (`DaemonCommand.php:99`) and its two reads (`:548,552`) plus **one** test binding: `tests/Control/DaemonAutoRegistrationTest.php:188`. The code itself is honest (`DaemonCommand.php:96-98`: *"Unbound by default: registry-only accounts are dialed only when the host binds one"*), but the ledger line 236 (*"`DaemonCommand::resolveAccounts` dials registry-only rows via the new `SESSION_RESOLVER_KEY` seam"*) **overstates**: the package ships no dialer. A registry-only row with no config-seed entry is skipped with a warning (`:287-290`).

**Caveat 2 — "on reload" is really "per rotation" on a real host.**
`armReloadWatch` swallows everything (`DaemonCommand.php:463-465 catch (Throwable)`), and the real adapter always throws:
```php
// src/Teleframe/Bus/LaravelRedisAdapter.php:112-115
throw new LogicException(
    'LaravelRedisAdapter cannot honor the synchronous loopback subscribe() semantic; '.
    'bind the in-memory double in tests and use a dedicated pub/sub loop in daemons.',
);
```
So the reload watcher is inert in production; the registry re-read is the real path. The code says so; the goal headline is loose.

---

# G2 — Notification core: **OVERSTATED** — the `backup.missing` claim is **FALSE** end-to-end

**Present and reachable:**
- `src/Teleframe/Notify/` — 24 classes ✓
- `src/Laravel/NotifyServiceProvider.php` registered in `composer.json` `extra.laravel.providers` ✓
- `src/Laravel/config/notify.php` ✓ · `src/Laravel/Facades/Notify.php` ✓ + `Notify` alias ✓
- `teleframe:notify send|topics|work|watch|schedules` — `src/Teleframe/Notify/NotifyCommand.php:49` (note: in the **Notify** module, not `src/Laravel/Console/`), registered at `NotifyServiceProvider.php:131-133` ✓
- Capability table: real + reachable (`CapabilityTable` merged at `NotifyServiceProvider.php:100`, `CapabilityCheck` used by `NotifyService`; `PremiumStatus` real at `NotifyService.php:81,130,173`) ✓
- **The CLI/facade path is genuinely end-to-end:** `teleframe:notify send` → `NotifyFacade::log` (`NotifyCommand.php:93`) → `NotifyService` → sync queue (`NotifyServiceProvider.php:148-152`) → `NotificationSender`.

**Contradicting code #1 — `PremiumProbe` is dead outside tests.**
`rg PremiumProbe src/ tests/` → 1 hit in `src/` (its own file). The provider uses a config boolean instead:
```php
// src/Laravel/NotifyServiceProvider.php:119
premium: (bool) ($config->get('teleframe.notify.premium') ?? false),
```
So "the premium probe" is a class with no caller. `docs/usage/notify.md:155` still tells users "rate honoring is behind `PremiumProbe`/`PremiumStatus`".

**Contradicting code #2 — the AMQP driver is refused by the provider that would use it.**
`AmqpNotificationQueue` ships and implements `NotificationQueueContract`, but:
```php
// src/Laravel/NotifyServiceProvider.php:155-157
if ($driver === 'amqp') {
    throw new RuntimeException('teleframe.notify.queue=amqp needs the wave-2 AmqpNotificationQueue (durable tframe.notify) — sync is the shipped default.');
}
```
Only a host rebinding `QUEUE_KEY` can reach the class that already exists. "sync+AMQP queue both backed by one contract" is true of the *class*, not of the *shipped configuration*.

**Contradicting code #3 — CRITICAL: nothing in `src/` outside the Notify module ever calls Notify.**
`rg "Facades\\Notify|Notify::" src/ --glob '!src/Teleframe/Notify/**'` → 2 hits, both in prose docblocks (`config/notify.php:36`, `ExceptionReporter.php:17`).

**Contradicting code #4 — CRITICAL: the store never alerts `backup.missing`.**
The bound watchdog is constructed with **no alert sender**:
```php
// src/Laravel/StoreBackupServiceProvider.php:184
return new NoShowWatchdog(new WatchState($cache, 'teleframe.notify.watch.'));
```
`NoShowWatchdog.php:47-51` defaults `$notify = null`, and `emit()` short-circuits:
```php
// src/Teleframe/Notify/NoShowWatchdog.php:186-188
if ($this->notify === null) {
    return;
}
```
So a missed dump produces only a PSR-3 `alert()` line — and the engine's default logger is `NullLogger` (`AGENTS.md` known-gaps). Cycle 11 criterion (2) (*"a missed dump fires the Cycle-10 `backup.missing` NoShowWatchdog alert"*) is **false as shipped**. No test asserts the enqueue (`rg "backup\.missing" tests/Store/Backup/` → 0 hits).

**Contradicting code #5 — nothing ever calls `check()` on the store-bound watchdog.**
`TstoreCommand::schedule()` (`:451-464`) only reads `isRegistered`/`registrations`/`lastSeen`. And the boot-time registration is invisible to the notify CLI, because registrations live in a private in-memory array:
```php
// src/Teleframe/Notify/NoShowWatchdog.php:43-45
/** @var array<string, array{expected_every: int, probe: ?callable}> topic ⇒ registration */
private array $registrations = [];
```
`NotifyCommand::watchdog():234-254` builds a **brand-new** `NoShowWatchdog` from the container, so `teleframe:notify watch --check` cannot see the store's `register('backup')` (`StoreBackupServiceProvider.php:456`). The two halves of the chain don't meet.

**Bonus:** `ExceptionReporter` (Cycle 19 Task 1, `[x]` at line 928) is bound as a container singleton (`NotifyServiceProvider.php:55`) but is **not hooked to Laravel's exception handler anywhere in `src/`** — `rg "reportable|ExceptionHandler" src/Laravel/` → 0 hits. It is inert unless the host wires it.

---

# G3 — backup DB dump + schedule: **VERIFIED** (the specific claim holds)

- All four classes exist: `DatabaseDumper.php`, `MysqlDumper.php`, `PostgresDumper.php`, `DatabaseBackupService.php` (18 files total in `src/Teleframe/Store/Backup/`).
- `teleframe:tstore backup` subcommand: `TstoreCommand.php:56` ACTIONS list, `:97` match arm, `:302 backup()`.
- `registerSchedules()` genuinely resolves the key — `StoreBackupServiceProvider.php:246-281`:
  - `null` → `return new NullSchedulePublisher;` (`:260-262`)
  - `temporal` → `return new TemporalSchedulePublisher(dsn: ..., taskQueue: ...)` (`:265-274`)
  - unknown → `throw new RuntimeException("unknown teleframe.store.backup.schedule.publisher \"{$driver}\" - expected null|temporal.")` (`:277-280`)
- `tests/Laravel/BackupSchedulePublisherTest.php` is a **real** Testbench test on the real provider, not a double: 4 tests asserting a real `TemporalSchedulePublisher` instance with `$publisher->dsn() === '10.0.0.5:7233'`, `expectException(RuntimeException::class)` on `'carrier-pigeon'`, and no-dial-on-construct. ✓

**Caveat:** no package code calls `install()` at boot. `registerBackupWatchdog()` (`:434-457`) is boot-time but only registers the *watchdog expectation*; `TstoreCommand::schedule()` (`:444-447`) only calls `describe()`. `TemporalBackupScheduler::install()` (`src/Teleframe/Store/Backup/TemporalBackupScheduler.php:67`) is reached only if a host calls it. So criterion (1) — *"`TELEFRAME_STORE_BACKUP_SCHEDULES=temporal` actually installs the recurring dump"* — is half true: the **publisher is real**, the **install call is host-driven**.

---

# G4 — App framework: **VERIFIED** — and the quoted blocker is **GONE**

- `src/Teleframe/App/` 11 classes ✓ · `Facades/TelegramApp.php` ✓ + composer alias ✓ · `AppServiceProvider` in composer.json providers ✓ · `Teleframe::app()` at `src/Teleframe/Teleframe.php:289` ✓
- Reachable from a real command: `teleframe:app register|list|calls|run` registered at `AppServiceProvider.php:83-84`, and `calls --install` really installs:
  ```php
  // src/Laravel/Console/AppCommand.php:126
  $status = $this->service()->installCalls();
  // → src/Teleframe/App/AppRuntime.php:89
  return $this->schedules->install($payload);
  ```
- **The Cycle-16 rejection note (line 848) is stale.** It says: *"the gap is real (`AppServiceProvider.php:156` throws "needs the wave-2 TemporalAppScheduler")"*. That string exists **nowhere in `src/`** (`rg "TemporalAppScheduler" src/` → 0 hits). It was replaced by real wiring in commit `c9b596e4`:
  ```php
  // src/Laravel/AppServiceProvider.php:265-176 (TemporalSchedulePublisher arm)
  return new TemporalSchedulePublisher(
      dsn: (string) ($config->get('teleframe.app.schedules_dsn') ?? '127.0.0.1:7233'),
      taskQueue: (string) ($config->get('teleframe.app.schedules_task_queue') ?? 'default'),
  );
  ```
  The module is **better** than the entry claims.

---

# G5 — Passport wire path: **VERIFIED** — dispatched from a real artisan command

- `src/Teleframe/Passport/` — 35 classes incl. `PassportLoginService`, `AuthorizationImporter`, `AuthorizationExporter`, `PasswordConfirmer`, `PassportWireLogin`, `UserScopePassportWire`, `PassportConfig`, `AuthorizationFormService` ✓
- `Facades/Passport.php` ✓ + composer alias ✓ · `PassportServiceProvider` registered ✓ and registers `PassportCommand` at `:90-91` ✓
- **The wire path is real and dispatched from `teleframe:passport import`:**
  `PassportCommand.php:52` `ACTIONS = ['status','nonce','flush','import']` → `:171 import()` → `:200 $this->wireLogin()->login($id, $bytes, $user, ...)` → `PassportWireLogin::login():75` (opt-in gate at `:82-84` dispatches **nothing** when unconfigured) → `importWith2faRoute():146` → `AuthorizationImporter::import()` → `auth.importAuthorization#a57a7dad` (`AuthorizationImporter.php:10-11`, `PassportWireContract.php:55`) → `UserScopePassportWire::call():52` → `UserAccountScope::call()`.
  `PASSWORD_REQUIRED` really routes to the existing `PasswordConfirmer` and retries once (`PassportWireLogin.php:150-186`), with a hidden CLI prompt at `PassportCommand.php:210`.
- **The curated seed really contains the family:**
  ```php
  # bin/generate-userscope-schema.php:50-52
  'auth.exportAuthorization', 'auth.importAuthorization',
  'help.getPassportConfig',
  'account.getAuthorizationForm', 'account.acceptAuthorization',
  ```
  and it is live in the wire schema: `src/Core/MTProto/TL/Schema/UserScopeSchema.php:36` carries the real constructor line, `src/Schema/schema/methods-mtproto.json:3610` has `"id": "0xa57a7dad"`.

**Caveats:** the `Passport` facade accessor is `PassportSupport::SERVICE_KEY` (webhook path only — its 4 `@method` lines are still `login/handleUpdate/issueNonce/service`, none wire-facing). The wire half is reachable via the CLI or the `WIRE_LOGIN_KEY` seam, not the facade. And `UserScopePassportWire.php:56-59` throws loud without a host-bound `UserAccountScope` (*"no scope, no dispatch"*) — honest, but it means the shipped default cannot dial.

---

# G6 — MediaReference + `publishByReference` + `sendReference`: **VERIFIED**

- `TelegramStoreChannel::sendReference(array $peer, MediaReference $reference, string $caption = ''): int` — `src/Teleframe/Store/TelegramStoreChannel.php:292` ✓
- `StoreService::publishByReference()` — `src/Teleframe/Store/StoreService.php:358`; resolves via `$this->index->findMedia()` (`:364`), throws `RuntimeException` on a missing row (`:366-369`, *"silently re-uploading is exactly the cost this feature exists to remove"*), then delegates to `sendReference` (`:371-376`) — no temp file, no bytes.
- `MediaReference` refuses bad input: `:135` `'media reference needs a positive doc_id'`, `:139` `'media reference needs a non-empty file_reference'`.
- **`uploadPartCalls === 0` is really asserted** against the real counter (`tests/Support/FakeStoreApi.php:31,79`):
  - `tests/Store/TelegramStoreChannelReferenceTest.php:58,83`
  - `tests/Store/StoreServiceReferenceTest.php:75,99,130` (`:99` = "a missing index row must not trigger an upload")
- Reachable: `TStore` forwards via `__callStatic` to the real `StoreService` (`src/Laravel/Facades/TStore.php:32,41-44`), so the `@method` line is accurate documentation of a working call. Facade-only — there is no `teleframe:tstore` subcommand for it.

---

# G7 — ReferencePolicy + `reclaimLocal`: **VERIFIED**

- `src/Teleframe/Store/ReferencePolicy.php` — `RETAIN_LOCAL = 'retain-local'` (`:47`), `DROP_LOCAL_AFTER_INDEX` (`:49`), `VALID` (`:51`), `fromString()` (`:76`, loud on unknown).
- `StoreService::reclaimLocal()` at `src/Teleframe/Store/StoreService.php:413`.
- **Default retain-local is genuinely inert** — it returns before touching the row or the deleter:
  ```php
  // :421
  $policy ??= ReferencePolicy::retainLocal();
  // :427-435
  // The safe default must not even look at the row: adopting this method
  // with no policy configured has to be a no-op, not a lookup.
  if (! $policy->reclaims()) {
      return new ReclaimOutcome(ReclaimOutcome::RETAINED, ReclaimOutcome::REASON_POLICY_RETAINS);
  }
  ```
- **The re-publish-after-reclaim test really exists and is load-bearing** — `tests/Store/StoreServiceReclaimTest.php:126-150` `test_republish_still_works_after_the_local_file_is_freed`: reclaims → `assertTrue($reclaim->freedBytes())` → re-publishes → `:145`
  ```php
  self::assertSame(0, $this->api->uploadPartCalls, 'republish after reclaim must still upload nothing');
  ```
  plus `:147-148` asserting the `file_reference` actually reached the wire.

**Minor (not one of the 8 criteria):** mission-plan item 3 (*"Laravel adapter in `src/Laravel/Store/`"*) was **not** shipped — that directory holds only `AwsSdkS3Gateway.php`, `MinioHotCache.php`, `S3GatewayContract.php`.

---

# G8 — Durable backfill cursor: **VERIFIED** (one path in the prompt is wrong)

- `src/Teleframe/Backfill/CursorStoreContract.php` ✓ · `MemoryCursorStore.php` ✓
- **`EloquentCursorStore` is at `src/Teleframe/Backfill/EloquentCursorStore.php`, NOT `src/Laravel/Backfill/EloquentCursorStore.php`** as your prompt states (`find src -name "*CursorStore*"` returns all three under `src/Teleframe/Backfill/`). The goal entry (line 855) never states a path, so this is a prompt error, not a ledger error.
- Migration: `src/Laravel/Migrations/2026_09_25_000300_create_tf_backfill_cursors_table.php` ✓ (`tf_backfill_cursors`).
- Binding: `BackfillCommand::CURSOR_STORE_KEY = 'teleclient.backfill.cursor-store'` (`:61`) → bound at `TeleframeServiceProvider.php:273` to a closure returning `new EloquentCursorStore` ✓.
- `BackfillCommand` really loads and uses it: `resolveCursorStore():456` (loud — `:479` throws if the seam returns a non-`CursorStoreContract`), called at `:158`; `cursorsFor()` at `:195`; `upsertCursor()` at `:265,282,305,329`; terminal-peer filter before the queue at `:184`; `--no-persist` opt-out at `:459-461`; `--restart` at `:179-206`.
- **The "min not max" DESC claim is real in both stores:**
  ```php
  # src/Teleframe/Backfill/MemoryCursorStore.php:48,55
  return max(0, $incoming);
  return min($stored, $incoming);
  # src/Teleframe/Backfill/EloquentCursorStore.php:44,46
  $stored === 0 => max(0, $incoming),
  default => min($stored, $incoming),
  ```
- **Stale docblock worth quoting** — it still denies the shipped feature, 20 lines above its own implementation:
  ```php
  # src/Laravel/Console/BackfillCommand.php:38-39
  * the invocation. Durable cross-run cursors remain the Phase 4
  * persistence story (docs/bus.md).
  ```

---

# G9 — Package-owned supervisor: **VERIFIED**

- `src/Teleframe/Supervisor/` — 10 classes ✓
- `teleframe:supervise` (`src/Laravel/Console/SuperviseCommand.php:44`) registered at `src/Laravel/SupervisorServiceProvider.php:52-53` ✓
- Provider auto-discovered in `composer.json:128` ✓
- **Loud refusal on unknown process:** `ProcessCatalog.php:79` `throw UnknownProcessException::for($name, $this->names());`, `UnknownProcessException extends RuntimeException` (`:17`), and `:111` *"The FIRST unknown name aborts the whole batch"*. Pinned by `tests/Supervisor/SupervisorTest.php:182,196`.
- **Process set is the package's own:** `config('teleframe.supervisor.processes')` (`SuperviseCommand.php:160`), closed catalog `daemon` / `ingest` / `tstore-work` / `relay` (`ProcessCatalog.php:33-36`).
- **`docs/scaling.md` genuinely rewritten** — `:11-13`:
  > "since Cycle 20 the package ships the thing that keeps those processes alive: **`teleframe:supervise`**. You no longer paste a `config/horizon.php` and write a polling job — the package supervises its own long-running commands."

  The old `config/horizon.php`-to-paste + `App\Jobs\PollTelegramAccount` text the entry indicts is gone. The entry's honest limits (`OpsReadModel::SUPERVISOR_STATE_KEY` unbound, daemon rotation `not-recorded`, `teleframe:daemon` not renamed) match the code.

---

# Scoreboard

| Goal | Verdict | One-line reason |
|---|---|---|
| **G1** Daemon re-seat + singleton handler | **VERIFIED** (2 caveats) | Real, loop-wired, real-DB test; but `SESSION_RESOLVER_KEY` has no `src/` binding and the reload watcher is inert on real Redis. |
| **G2** Notification core | **OVERSTATED** | Module + CLI + facade are real; `PremiumProbe` has no caller, AMQP is refused by its own provider, and the store **never** alerts `backup.missing` (`$notify` is null at `StoreBackupServiceProvider.php:184`). |
| **G3** Backup dump + schedule | **VERIFIED** | `registerSchedules()` really resolves the key and throws on unknown; test asserts the real class. Caveat: no package code calls `install()`. |
| **G4** App framework | **VERIFIED** | Real command, real facade, real schedule install. The quoted `TemporalAppScheduler` throw no longer exists. |
| **G5** Passport wire | **VERIFIED** | `teleframe:passport import` really dispatches `auth.importAuthorization#a57a7dad`; the seed really contains the family. |
| **G6** MediaReference | **VERIFIED** | Methods real, `uploadPartCalls === 0` asserted in 4 places. |
| **G7** ReferencePolicy | **VERIFIED** | Default inert before row lookup; the reclaim-then-republish test is real. |
| **G8** Backfill cursor | **VERIFIED** | Real binding, real migration, real `min()` in both stores. (Path differs from your prompt.) |
| **G9** Supervisor | **VERIFIED** | Real command, auto-discovered provider, loud unknown-process refusal, docs genuinely rewritten. |

**The one place "exists but never called" bites hardest is G2** — the `backup.missing` watchdog chain has two independent breaks (no alert sender bound; registrations in memory so the two halves never meet) and `NothingRate` in the package ever emits an alert on its own initiative.
