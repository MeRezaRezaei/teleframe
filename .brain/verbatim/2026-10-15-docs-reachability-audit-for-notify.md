You are lane `v11a-docs-reachability`, a READ-ONLY measurement scout for an audit in the repo /home/me/Documents/projects/teleframe (PHP/Laravel MTProto package). Do NOT edit any file. Do NOT run the full test suite (`vendor/bin/phpunit` with no path is FORBIDDEN). No git add/commit/push. Wrap every command: `timeout -k 5 <secs> <cmd>`.

GOAL: measure (a) whether the documented notify surface matches the shipped code at HEAD, and (b) whether a host that follows the docs can actually reach every documented feature from a bare install.

WHY THIS MATTERS: the audit's scoring basis is the operator's own words — "if the owner read the docs and ran the code, would the thing they asked for work?" A doc claim the code contradicts is a real friction, and a feature that exists but no install can reach is the same class of defect.

DO THIS:
1. Read docs/usage/notify.md in full. Also grep the rest of docs/ (`timeout -k 5 60 grep -rn "Notify\|notify" docs/*.md docs/usage/*.md | head -80`) for claims about the notification core outside that page. For EVERY factual claim in the docs about the notify core (config keys, env vars, console commands, class names, method names, defaults, what is enforced), verify it against the code and report: HOLDS / REFUTED (quote doc line + code line + what is actually true) / UNPROVEN.
2. REACHABILITY FROM A BARE INSTALL: starting from composer.json's `extra.laravel.providers` (grep it), which providers register; then for each documented entry point prove the wiring chain: config key → provider binding → facade/command → transport. Name every link that is missing. Specifically check: does anything bind `UserScopeTransport` by default, and what config key selects it; is `teleframe:notify work` / `teleframe:notify watch --check` really registered (find the command classes under src/Laravel/Console and the service provider that registers them); is `teleclient.notify.schedules` real and read.
3. THE WATCHDOG ("it can notify if something did not come into a log channel as a result of failures since if a database backup did not come it means something is breaking so the temporal schedule can be used to notify in case the update related to backup did not come in time"): read src/Teleframe/Notify/NoShowWatchdog.php, WatchState.php, WatchAlert.php, FileWatchAlertSink.php, WatchAlertSinkContract.php. Prove: how is the "backup did not arrive" condition detected, over what time window, where is state stored, what alert goes out and through which channel/topic, and is it ARMED by default or only when a config key is set? Cite file:line. Name anything the operator asked for that has no implementation (e.g. the temporal-scheduled variant vs the Laravel-scheduler variant).
4. Run these SAFE, FAST gates and paste their output + exit codes (these are the repo's own fast whole-tree gates, allowed):
   - `timeout -k 5 180 php bin/standalone-smoke.php`
   - `timeout -k 5 180 php bin/scan-credentials.php`
   - `timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Notify`
   - `timeout -k 5 240 vendor/bin/phpunit tests/Notify` — allowed because tests/Notify is a single area; if it exceeds the timeout, report exit 124 as a named failure and report the partial output.
   Do NOT run `composer verify`, `vendor/bin/phpunit` with no path, or tests/Ingest, tests/MySql, tests/Pg, tests/Schema.
5. List every test file in tests/Notify with what it claims to cover (one line each), and flag any notify capability whose ONLY evidence is a test that fakes the transport (i.e. proves the branch, not the wire).

RULES: distinguish "documented" from "shipped" from "reachable". A feature reachable only in tests is a friction. Evidence-dense markdown.

RETURN FORMAT:
## Docs/reachability audit
### Doc claims vs code (numbered table: doc line → claim → HOLDS/REFUTED/UNPROVEN → code line)
### Reachability chains (each documented entry point → OK / BROKEN at which link)
### Watchdog measurement
### Gate output (command, exit code, paste)
### Frictions found
### Commands run

I'll start by orienting myself in the repo and reading the docs.

Both fast gates are green. Now the notify core itself.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent session HTTP 400 canceled the child mid-run; the docs/reachability measurement and the fast gate runs must be finished for the v11-audit evidence file.

Resuming. Remaining verification items, then the report.

## Docs/reachability audit

Lane: `v11a-docs-reachability` · HEAD `ddd95817` · read-only (no file edited, nothing staged/committed).

### Doc claims vs code

| # | doc line (`docs/usage/notify.md`) | claim | verdict | code evidence |
|---|---|---|---|---|
| 1 | :5 | "Every call below was verified against the shipped source." | **REFUTED** | Three of the examples on the page do not run (rows 11, 24, 32) |
| 2 | :11-15 | Facade `…\Facades\Teleframe` alias `TF` proxies `Laravel\Services\TeleframeClient`; `user`/`fromSession`/`bot`/`botMtproto` live there, not on `Teleframe\Teleframe` | HOLDS | `composer.json:154` alias `TF`; `src/Laravel/Services/TeleframeClient.php:120,189,210,227` |
| 3 | :21-23 | `Teleframe::user()`, `user(accountId: 7)`, `forAccount(7)` | HOLDS | `TeleframeClient.php:120` (`?int $accountId` first param), `:167` |
| 4 | :26 | `Teleframe::fromSession('…', apiId:, apiHash:)` | HOLDS | `TeleframeClient.php:189-193` — exact named params match |
| 5 | :29-36 | `bot()`, `botMtproto()`, `userFromVault()`, `botFromVault('supportbot', transport: 'http')` | HOLDS | `TeleframeClient.php:210,227,280,302` — `botFromVault(..., string $transport = 'http', …)` at `:302` |
| 6 | :39 | `schemaLayer()` → 229 catalog /227 wire | HOLDS | `TeleframeClient.php:181`; `composer.json:141` `"telegram-layer": 229` |
| 7 | :42-43 | `dispatch(array): array`, `callMany(array): array` | HOLDS | `TeleframeClient.php:60,91` |
| 8 | :48 | `BotClient::call(string $method, array $params = []): array` | HOLDS | `src/Bot/Services/BotClient.php:43` |
| 9 | :113-114 | Facade `Notify`, accessor `teleclient.notify.service`, rebindable seam | HOLDS | `src/Teleframe/Notify/FacadeSupport.php:25`; `src/Laravel/Facades/Notify.php:43` |
| 10 | :122 | `Notify::log(Level::Info, 'backup completed', ['bytes' => 48127])` | HOLDS | `NotifyService.php:128`; facade `@method` `Facades/Notify.php:32` |
| 11 | **:126** | `->attachFile(new AttachmentFile(…))` | **REFUTED** | **No `attachFile()` exists.** `PendingNotify.php:98` is `attach(AttachmentFile $file)`; `:158` is the *getter* `attachmentFile()`. Doc copied the facade docblock's own bug (`src/Laravel/Facades/Notify.php:23`). `docs/usage/integration.md:688-696` already documents this correctly as `attach()` — the two pages contradict each other. |
| 12 | :127 | `->to('@ops-log', threadId: 12)` | HOLDS | `PendingNotify.php:74-77` — `$threadId` named arg binds |
| 13 | :132 | `Notify::report('deploy', [...], ['rev' => 'abc123'])` | HOLDS | `NotifyService.php:241` |
| 14 | :135 | `Notify::service()` returns the service root | HOLDS (fixed since integration.md was written) | `src/Laravel/Facades/Notify.php:54` is a real static method on the facade. **`docs/usage/integration.md:667-670` is the stale page** — it still says "There is no `service()` on `NotifyService`, so `Notify::service()` fatals". Two docs, one right, one wrong. |
| 15 | :138 | 8 PSR-3 levels, `Level::names()`, `Level::fromPsr3('info')` | HOLDS | `Level.php:18-25,28, 39` |
| 16 | :140-143 | `PendingNotify` immutable; `topic/level/to/with/premium/attach/send():array/queue():string` | HOLDS | `PendingNotify.php:62,68,74,86,92,98,107,117`; every fluent returns `new self`. Caveat: `queue()` is *not* inherently async — it enqueues through whatever seam is bound, which defaults to inline `sync`. |
| 17 | :145-147 | `Topic::predefined()`: `app.debug`↔1 … `app.emergency`↔8 + `backup`, `backup.missing`, `report`; row = name/level/description/chat/threadId/throttlePerHour | HOLDS | `Topic.php:43-53` (exactly 11 rows), `:30-37` |
| 18 | :148-150 | Tune via `teleframe.notify.topics`, seeds in `src/Laravel/config/notify.php`; `Topic::resolve`/`topicFor` | HOLDS | `src/Laravel/config/notify.php:288-300` (11 rows); `Topic.php:77,83` |
| 19 | **:153** | "50 MiB bot file upload **×2 premium**" | **REFUTED** | `CapabilityTable.php:117` `file_upload_bot` base 50 MiB `premiumMultiplier => 1.0`. The ×2 row is `file_upload_mtproto` (2 GiB ×2) at `:118`. 4096 text (`:114`), 1024 caption (`:115`), 30 msg/s ×4.5 (`:119`) all hold. |
| 20 | **:154** | "rate rows are **advisory** in this slice" | **REFUTED** | Rate rows are **enforced**: `NotifyService.php:643` `throw new NotifyException('notify send refused: …')`; `guardBudgets()` at `:584-625`; `teleframe.notify.budgets.enforce` defaults `true` (`config/notify.php:132`). The shipped config comment `config/notify.php:307` says the same stale thing ("enforcement of the rate rows is wave 3") — the doc copied the comment. |
| 21 | :155 | Premium honoring via `PremiumProbe`/`PremiumStatus`/`PendingNotify::premium()` | HOLDS | `NotifyService.php:104-119, 62-68`; `PendingNotify.php:92` |
| 22 | :160 | `teleframe:notify send` with `--brief/--topic/--level` | HOLDS | `NotifyCommand.php:64-68` signature, `:102-110` handler |
| 23 | :161 | `teleframe:notify topics` | HOLDS | `NotifyCommand.php:62` ACTIONS, `:112-127` |
| 24 | :162 | `teleframe:notify work --max=10` | HOLDS | `NotifyCommand.php:69` (`--max=1` default), `:129-149` |
| 25 | **:163** | `teleframe:notify watch --register=backup --every=86400` — "watchdog a topic" | **REFUTED (in effect)** | Registration is **in-memory and per-process** — the code says so itself (`NotifyCommand.php:169-172`: "Deliberately per-process: an ad-hoc CLI registration is a one-off decision for THIS run"), and `NoShowWatchdog::$registrations` (`NoShowWatchdog.php:77`) is a plain array. Run from cron once, it evaporates when the process exits. It only "works" when `--check` is in the *same* invocation. |
| 26 | :164 | `watch --touch=backup` records a heartbeat | HOLDS | `NotifyCommand.php:176-180` → `NoShowWatchdog::touch()` `:132` → `WatchState::touch()` `:39` |
| 27 | :165 | `watch --check` runs the no-show check, prints alerts | HOLDS | `NotifyCommand.php:182-193`, `:366-397` status table |
| 28 | :166 | `schedules --install` probe-installs the check on the schedule seam | HOLDS **but ships inert** | `NotifyCommand.php:206-244`; with the shipped `schedules=null` → `NullSchedulePublisher` (`NotifyServiceProvider.php:197-199`) whose `install()` reports `skipped`. An install that arms nothing is printed as a success row. |
| 29 | :173 | `default_chat` `''` = unconfigured, facade resolves/callable, sends throw, never silent-drop | HOLDS | `config/notify.php:26`; `NotifyService.php:204-207` (fluent) and `:460-463` (enqueue) both throw `NotifyException` before the queue |
| 30 | :174 | `inline_budget` default `800` | HOLDS | `config/notify.php:80`; `NotifyService.php:709` |
| 31 | :175 | `attachment_dir` `''` = system temp | HOLDS | `config/notify.php:83`; `NotifyServiceProvider.php:282-287` (empty → `sys_get_temp_dir()`, deliberately converted to `null` so both `?? sys_get_temp_dir()` fallbacks fire) |
| 32 | **:176** | `premium` "×2 file, ×4.5 rate rows" | **REFUTED in part** | ×2 is the *mtproto* row only; the **bot** file row is ×1.0 (`CapabilityTable.php:117-118`). Rates ×4.5 hold (`:119-121`). |
| 33 | **:177** | `queue` default `sync`; values `sync` \| `amqp` | **REFUTED** | Default is **`auto`**: `config/notify.php:199` `env('TELEFRAME_NOTIFY_QUEUE','auto')`; `NotifyServiceProvider.php:572, 625-648`. Four drivers, not two: `auto\|laravel\|amqp\|sync` (`:650, 662, 666, 673`). `auto` tries **AMQP before** the host queue, then the host queue, then a warned `sync` fallback — the opposite of what the doc's two-value list implies. |
| 34 | :178 | `schedules` `null` (off, probe only) \| `temporal` | HOLDS | `config/notify.php:275`; `NotifyServiceProvider.php:195-232` (reads it at resolve time, refuses unknown by name) |
| 35 | :179 | `capabilities` `[]` merges rows over the built-in table | HOLDS | `config/notify.php:311`; `NotifyServiceProvider.php:272` |
| 36 | :171-179 (table) | The config table is the notify config | **INCOMPLETE** | Eleven shipped keys are missing from the page: `transport`, `budgets.enforce`, `exceptions.{enabled,level,topic}`, `queue_connection`, `queue_name`, `queue_fallback`, `amqp.*` (8 keys), `premium_probe.{user_id,ttl_seconds}`, `user_scope.dialog_limit`, `schedules_dsn`. Only `integration.md:313-335` covers them — a host that reads `notify.md` alone cannot find them. |
| 37 | :181-198 | `MessageFactory::message()` / `new MessageFactory($compiler)` / `__invoke` / `media($name, $factory, $data)` | HOLDS (API) / UNPROVEN (return shape) | `src/Teleframe/Message/MessageFactory.php:66, 27, 43, 55` all exist; I did not trace `MessageCompiler` output, so the documented `['text','entities','reply_markup'?]` shape is unproven here. |
| 38 | :205-207 | Related links `store-backup.md`, `app-framework.md`, `mtproto.md` | HOLDS | all three exist in `docs/usage/` |
| 39 | `docs/handlers.md:227,337` | "the notify/log-channel case" | UNPROVEN / incidental | No code path ties `ignore()` to a notify topic; `EchoEliminator` is at `src/Teleframe/Handler/Middleware/EchoEliminator.php` and carries no topic notion. Reads as an illustrative aside, not a contract. |

### Reachability chains

**Entry points a bare install registers** — `composer.json:144-148`: `TeleframeServiceProvider`, `NotifyServiceProvider`, `StoreBackupServiceProvider`, `AppServiceProvider`, `PassportServiceProvider`, `SupervisorServiceProvider`. Aliases at `composer.json:151-159` include `Notify`.

| documented entry point | chain | verdict |
|---|---|---|
| `Notify::log/to/report` | facade `Notify` → `getFacadeAccessor()` = `NotifyCommand::SERVICE_KEY` = `teleclient.notify.service` (`Facades/Notify.php:43`, `FacadeSupport.php:25`) → singleton built in `NotifyServiceProvider::register()` `:247-315` | **OK** |
| …→ transport | `NotifyService` → `NotificationSender` → `NotificationTransportContract` singleton `NotifyServiceProvider::registerTransport()` `:493-536` → default `BotApiTransport` over the `BotClient` bound at `:243-245` | **OK** |
| **`UserScopeTransport`** | selected **only** by `teleframe.notify.transport='user_scope'` (`NotifyServiceProvider.php:496-504`; default `'bot'` at `config/notify.php:69`) → `LazyUserScope` + `DialogPeerResolver` + `MtProtoDocumentUploader` (`:519-534`) | **REACHABLE but UNDOCUMENTED** — `grep -rn "teleframe.notify.transport\|TELEFRAME_NOTIFY_TRANSPORT" docs/` returns **zero hits**. A host reading `docs/` cannot discover the only key that reaches the MTProto user sender, nor the `teleclient.notify.user_scope` / `.peer` / `.uploader` seams (`zero hits in docs/`), nor `teleclient.notify.premium.transport` (`zero hits in docs/`) |
| `teleframe:notify send/topics/work/watch/schedules` | class `src/Teleframe/Notify/NotifyCommand.php:51`, signature `:64-74`, ACTIONS `:62`; registered `NotifyServiceProvider::boot()` `:327-329` (`$this->commands([NotifyCommand::class])`, console only) | **OK** — all five actions real; not a `src/Laravel/Console/*Command.php` (the class lives in the Notify module, the 23 files in `src/Laravel/Console/` are the others) |
| `teleframe.notify.schedules` | declared `config/notify.php:275` → read `NotifyServiceProvider.php:195` inside the `SCHEDULES_KEY` singleton | **OK, read for real** (not dead config); `'null'` → `NullSchedulePublisher` = probe only |
| `watch --check` durable record | `WatchAlertSinkContract` ← `FileWatchAlertSink(self::alertLogPath($app))` (`NotifyCommand.php:301`), path from `teleframe.store.backup.watchdog.alert_log` (`:343`), default `storage/teleframe/watchdog-alerts.jsonl` (`:355`) | **OK** on both the fallback path and the provider path (`StoreBackupServiceProvider.php:241, 262-279`) |
| backup no-show **check cadence** | `StoreBackupServiceProvider::scheduleBackupWatchdogCheck()` `:668-688` → `$schedule->command('teleframe:notify watch --check')->hourly()->withoutOverlapping()` `:683` | **OK — armed by default**, gated on `teleframe.store.backup.enabled` (default **true**, `config/store-backup.php:60`) |
| backup no-show **registration** | derived, not held: `backupWatchSource()` `:347-361` → `['backup' => max(3600, 86400 × 2)] = 17280 s`; fed to the watchdog as `registrationSource` (`:240`) | **OK — armed by default**; also gated on `schedule.enabled` (default true, `config/store-backup.php:75`) |
| backup **heartbeat** | `DatabaseBackupService:176` `$this->watchdog?->touch('backup')` — **the only `touch()` in `src/`** | **BROKEN by default** — see friction #1 |
| **Temporal** no-show variant | `teleframe.notify.schedules='temporal'` + `teleframe:notify schedules --install` → `NotifyCommand.php:230-236` publishes activity `teleframe.notify.check-no-show`; served by `WorkflowTypeCatalog::CHECK_NO_SHOW_ALIAS` `:121` / `CheckNoShowActivity::TYPE` `:33` | **BROKEN for a bare install** — the worker is `bin/teleframe-worker` (`TemporalWorker::ENTRY_POINT` `:96`); `grep -rn "TemporalWorker" src/Laravel/` = **zero hits**, so no artisan command starts it. A host must wire its own worker process. Documented only in `docs/usage/integration.md:1031-1047`, never in `notify.md`. |

### Watchdog measurement

Operator's ask: *"it can notify if something did not come into a log channel as a result of failures since if a database backup did not come it means something is breaking so the temporal schedule can be used to notify in case the update related to backup did not come in time."*

- **Condition detection.** `NoShowWatchdog::check()` `src/Teleframe/Notify/NoShowWatchdog.php:148-170`. For each effective registration: `observed()` = probe answer if the probe returns an `int`, else `WatchState::lastSeen()` (`:238-249`). Alert when `lastSeen !== null && ($now - $lastSeen) > expected_every` (`:159-164`). **Window = the derived expectation, `max(3600, interval_seconds × watchdog_expect_multiplier)` = `max(3600, 86400×2) = 17280 s (4h 48m)** on a default install (`StoreBackupServiceProvider.php:356-359`; `config/store-backup.php:77,146`).
- **State.** `WatchState` over **PSR-16 `CacheInterface`**, key prefix `teleframe.notify.watch.` (`WatchState.php:33-36, 58-61`), one unix int per topic. Store resolution: host `CacheInterface` → host `CacheRepository::store()` → `InMemoryCache` (`StoreBackupServiceProvider.php:289-313`). **The last fallback is per-process**, so on a host that binds neither, the heartbeat cannot outlive the request and the watchdog is structurally blind.
- **Alert, two paths, order is the contract.** `emit()` `:265-305` → (1) `recordDurably()` `:319-334` writes `FileWatchAlertSink` **first and unconditionally** — one JSON line `{kind:"notify.watchdog.no-show", recorded_at, topic, expected_every_seconds, last_seen, age_seconds[, context]}` appended with `FILE_APPEND|LOCK_EX` to `storage/teleframe/watchdog-alerts.jsonl` (`FileWatchAlertSink.php:74-113`); a sink failure is **logged, never rethrown** `:327-333`. (2) PSR-3 at `alert` `:277`. (3) enqueue `NotificationJob{topic: "{topic}.missing", level: "alert", brief: "no update arrived for {topic} in {age}s"}` `:283-291` — target chat deliberately **not** carried; resolved from the registry at consume time, loud when unconfigured.
- **Channel/topic.** `{topic}.missing` → for the backup row that is **`backup.missing`**, a predefined `Level::Alert` row (`Topic.php:52`). It routes to the same queue/transport as the heartbeat by design (documented as an enhancement over the durable record, `WatchAlertSinkContract.php:11-28`).
- **Armed by default?** **The CHECK is: yes** — `teleframe.store.backup.enabled` defaults `true` (`config/store-backup.php:60`), so `StoreBackupServiceProvider:668-688` registers the hourly `teleframe:notify watch --check`. **The REGISTRATION is: yes**, derived from `schedule.enabled` (default `true`) × `masterEnabled()` (`:352`). **The HEARTBEAT is: no** — see friction #1.
- **Named but not implemented:**
1. **The Temporal-scheduled variant is not operable from a bare install.** `schedules --install` publishes a schedule naming activity `teleframe.notify.check-no-show`, and `bin/teleframe-worker` ships (`git ls-files` confirms; `bin/**` is on the public allowlist, `bin/public-manifest.txt:99`), but nothing in the package launches it and `notify.md` never mentions it.
  2. **"something did not come into a log channel" is implemented only for the backup topic.** `NotifyService::handle()` never calls `WatchState::touch()` — the only `touch('…')` in `src/` is `DatabaseBackupService.php:176`. So `--register=app.error --every=3600` registers a topic that **only** `teleframe:notify watch --touch=app.error` can ever satisfy. The `WatchState` docblock's claim that "every send to a watched topic records the heartbeat" (`WatchState.php:23-25`) is not true of any topic but `backup`.
  3. **The grace period is unbounded.** `check()` `continue`s on `lastSeen === null` (`:155-157`) and no `registered_at` is ever persisted, so a topic that has *never* been seen is silent forever, not for `expected_every`.

### Gate output

```
$ timeout -k 5 180 php bin/standalone-smoke.php
… ✓ Handler substrate constructs (registry/pipeline/update/dispatcher/cache)
  ✓ ReadOnlyVaultDispatch refuses a write in scope, passes reads
  ✓ ScopeTelegramReadOnly middleware constructs plain-PHP (fake auth resolver)
  ✓ RequireTelegramUserSession constructs plain-PHP + refuses a session-less call
EXIT=0
```
(full output: 122 lines, all `✓`, no `✗`)

```
$ timeout -k 5 180 php bin/scan-credentials.php
credential-guard: ACCEPTED (baseline .credential-guard-baseline) history@tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:1230: contiguous run, 300 chars, blob 1336458399af (value withheld)
credential-guard: ACCEPTED (baseline .credential-guard-baseline) history@docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:83: contiguous run, 1080 chars, blob 2d807c497cb3 (value withheld)
credential-guard: ACCEPTED (baseline .credential-guard-baseline) history@docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:109: contiguous run, 1080 chars, blob 9be568f8d98 (value withheld)
credential-guard: PASS with 3 receipted exposure(s) still reachable — purge them (SEC-3), then delete their line from .credential-guard-baseline
credential-guard: clean (5708 files scanned (git working tree (tracked + untracked)), min run 200, fragment on, history scanned (every commit reachable from all; 931 of 931 commits present, object set COMPLETE — not shallow, no object absent)
credential-guard: coverage: .gitignore paths not walked · binary scanned (5 file(s), 0 truncated at the prefix) · per-file cap 8388608 B · history depth all reachable from all
EXIT=0
```

```
$ timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Notify
Note: Using configuration file /home/me/Documents/projects/teleframe/phpstan.neon.dist.

 [OK] No errors
PHPSTAN_EXIT=0
```

```
$ timeout -k 5 240 vendor/bin/phpunit tests/Notify
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

...............................................................  63 / 269 ( 23%)
............................................................... 126 / 269 ( 46%)
............................................................... 189 / 269 ( 70%)
............................................................... 252 / 269 ( 93%)
.................                                               269 / 269 (100%)

Time: 00:00.320, Memory: 73.00 MB

OK (269 tests, 1018 assertions)
PHPUNIT_EXIT=0
```

No gate failed. No `composer verify`, no bare `phpunit`, no `tests/Ingest|MySql|Pg|Schema`.

### tests/Notify inventory (33 tests + 6 fakes)

| file | claims to cover |
|---|---|
| `AmqpQueueTest.php` | AMQP driver over an injected fake adapter: wire keys, enqueue→consume, handler-failure repost `attempts+1`, retry-cap → DL parking, lazy connect |
| `BackupWatchdogProcessBoundaryTest.php` | the process-boundary proof: heartbeat recorded by a backup run in one process, check in another |
| `CapabilityTest.php` | the 8 default capability rows, `merge()`, `effective()` premium multipliers, allow/truncate/refuse verdicts |
| `ExceptionRedactorTest.php` | strings that must be redacted before a chat, and strings that must survive intact |
| `ExceptionReporterDisabledWiringTest.php` | `exceptions.enabled=false` read at provider boot, not by mid-test toggle |
| `ExceptionReporterTest.php` | the reporter is a real send path; a notification failure never masks the reported exception |
| `ExceptionReporterWiringTest.php` | `enabled=true` + the host's **real** Laravel handler ⇒ the exception reaches the notify path with no host code |
| `FakeAmqpAdapter.php` / `FakeBotClient.php` / `FakeNotifyJob.php` / `FakeNotifyQueue.php` / `FakeQueueManager.php` / `FakeScopeDialer.php` / `FakeUserScope.php` / `OutgoingRequestSpy.php` / `RecordingQueue.php` | doubles (9 files, no `Test` suffix) |
| `LaravelQueueNotificationQueueTest.php` | the host-queue driver against hand-written fakes — no real database/redis backend |
| `NotifyAttachmentReachesTelegramTest.php` | on the **default** transport, `sendDocument` really carries the local file as multipart (via `OutgoingRequestSpy`, not a fake `BotClient`) |
| `NotifyBareInstallTest.php` | **the bare-install proof**: provider alone, nothing else bound, facade resolves and sends |
| `NotifyCapabilityGuardrailTest.php` | capability guardrails end-to-end |
| `NotifyPremiumProbeWiringTest.php` | `PremiumProbe` is bound and actually consulted (it was dead code in `src/`) |
| `NotifyServiceProviderTest.php` | `register()`+`boot()` in a Testbench app: zero TypeErrors, accessor resolves, config topic rows seed, sync driver |
| `NotifyTargetAndIdempotencyTest.php` | per-send target chat/thread wins over the topic row; idempotency |
| `OfflineNotifyDoesNotDestroyArtefactTest.php` | `live_mode` off ⇒ the offline marker throws instead of ACKing and unlinking the attachment |
| `PeerResolverSeamTest.php` | `DialogPeerResolver` against a recording scope double |
| `PendingNotifyNotifyServiceTest.php` | `PendingNotify` built through the service's gate |
| `PremiumProbeTest.php` | `users.getFullUser` id-matched vector, `unknown` fallbacks, TTL cache, never throws |
| `Psr3BridgeTest.php` | PSR-3 logger → the notify core |
| `QueueJobTest.php` | sync driver inline + canonical DL key; `NotificationJob` JSON wire round-trip; malformed payloads throw |
| `QueueRetryContractTest.php` | retry contract on the primary Laravel path (two defects the package's own docs denied) |
| `RateLimitPolicyTest.php` | rate-limit enforcement; the waiter is an injected seam that records requested seconds |
| `RateLimitedSendTest.php` | a Telegram-demanded rate limit is honoured/retried, and reported as honoured-not-error |
| `ScopeSeamTest.php` | `LazyUserScope` memoization + `MtProtoDocumentUploader` → `inputMediaUploadedDocument` |
| `SegmenterAttachmentTest.php` | context/file split; exception/trace keys never inlined; over-budget brief keeps a UTF-8-safe head, full text in the file |
| `TopicTest.php` | predefined rows, `defaults()`, `define/resolve/topicFor` totality |
| `UserScopeSenderTest.php` | the MTProto user-scope sender, **every assertion through injected seams** |
| `UserScopeTopicWireTest.php` | the forum topic actually lands (pins `message_thread_id` not being sent as `reply_to_msg_id`) |
| `UserScopeTransportReachabilityTest.php` | the reachability proof: a config value alone reaches a real `messages.sendMessage` on the user path, and refusals are loud |
| `WatchdogDurableAlertTest.php` | the durable record is written **before** the notification is attempted (F8) |
| `WatchdogFallbackDurableAlertWiringTest.php` | the **bare-console fallback** watchdog also carries the sink (`NotifyCommand.php:301`) |
| `WatchdogTest.php` | register/touch/check lifecycle over the real `InMemoryCache` under an injected clock; in-window no-alert, overdue alert, grace |

**Capabilities whose ONLY evidence is a faked transport** (branch proven, wire not):
- **UserScopeTransport end-to-end** — `UserScopeSenderTest`, `UserScopeTopicWireTest`, `PeerResolverSeamTest`, `ScopeSeamTest`, `UserScopeTransportReachabilityTest`, `NotifyPremiumProbeWiringTest` all run against `FakeUserScope` / `FakeScopeDialer` / injected resolvers. The shipped config says so itself: *"NOT PROVEN AGAINST LIVE TELEGRAM: nothing in this repo has ever run a user-scope notify send against a real account"* (`src/Laravel/config/notify.php:64-67`).
- **AMQP queue driver** — `FakeAmqpAdapter`; no `ext-amqp`, no broker.
- **Laravel-queue driver** — `FakeQueueManager`/`FakeNotifyQueue`.
- **`ext-amqp` readiness guard** (`AmqpUploadQueue::assertUsableIdentity`, `NotifyServiceProvider.php:775`) — proven only against a fake path.
- **The Temporal no-show activity** — `CheckNoShowActivity` is registered against the real SDK type but never against a live Temporal server (`TemporalWorker.php:83-85`: *"Treat live behaviour as untested."*).
- **Every watchdog alert** — recorded to a real file (`FileWatchAlertSink` against a tmp path, which is the strongest non-wire evidence in the suite) but the `{topic}.missing` notification rides `RecordingQueue`/`FakeNotifyQueue`.

Genuinely wire-level: `NotifyAttachmentReachesTelegramTest` (multipart body asserted via `OutgoingRequestSpy`) and `NotifyBareInstallTest`.

### Frictions found

1. **The watchdog can never fire on a default install — the heartbeat has no producer.** The check runs hourly and the `backup` registration is derived, but the *only* `touch('backup')` in the tree is `DatabaseBackupService.php:176`, and nothing runs a database dump by default: `teleframe.store.backup.schedule.publisher` is `null` and `package_schedule.enabled` defaults **false** (`config/store-backup.php:127`). Combined with the unbounded grace in `check()` (`:155-157`), a fresh install that followed the shipped instructions watches a topic that has never been seen and therefore **can never emit a no-show alert, ever**. This is exactly the operator's sentence: *"if a database backup did not come it means something is breaking"* — shipped, wired, armed, and silent. Acknowledged in `StoreBackupServiceProvider.php:690-701` (F7) as known, with the fix deliberately default-off.
2. **`teleframe.notify.transport` — the only key that reaches `UserScopeTransport` — is documented nowhere.** `grep -rn "teleframe.notify.transport\|TELEFRAME_NOTIFY_TRANSPORT" docs/` = 0 hits. The class is bound, real, tested, and undiscoverable. Same for the `teleclient.notify.user_scope` / `.peer` / `.uploader` / `premium.transport` seams (0 hits each). `notify.md:171-179` tables7 of 18 notify config keys.
3. **`notify.md:177` states the wrong queue default (`sync`) and the wrong driver set (2 of 4).** An operator reading it would set nothing, assume inline, and get `auto` — which, on a stock Laravel 13 install (`QUEUE_CONNECTION=database`), silently moves every notification onto the host queue instead, with no worker running unless they read `host-install.md:148-159`. The doc also omits `queue_fallback`, which is what turns that into a hard error.
4. **`notify.md:154` says rate rows are advisory; they throw.** `guardBudgets()` raises `NotifyException` on the default config, and `per_chat_rate = 1 msg/s` means two notifications to the same chat in the same second **refuse the second send** (`config/notify.php:126-129` warns about exactly this; `notify.md` does not).
5. **`notify.md:126` example does not run** — `->attachFile(...)` does not exist. The page contradicts `integration.md:677-696`, which documents the correct `attach()` and explicitly flags the facade docblock as wrong. The wrong text originates in the facade's own docblock (`src/Laravel/Facades/Notify.php:23`), so the fix is one line at the source and would retire the doc error too.
6. **`notify.md:163` documents a command that is a no-op when used as written.** `--register` is per-process by design and dies with the CLI; a host following the line from cron watches nothing.
7. **The Temporal variant the operator explicitly named is not reachable from a bare install.** `bin/teleframe-worker` ships but no artisan command runs it (`grep -rn TemporalWorker src/Laravel/` = 0 hits), and `notify.md` never mentions the worker. `schedules --install` with the default `schedules=null` prints a `skipped` row that reads like a success.
8. **`docs/usage/notify.md:135` vs `docs/usage/integration.md:667-670` — one of them is stale.** `Notify::service()` was implemented (`Facades/Notify.php:54`); `integration.md` still says it fatals. The two pages cannot both be right for a reader following cross-links.
9. **Two docs, one capability table.** `notify.md:153,176` say "50 MiB bot file upload ×2 premium"; `CapabilityTable.php:117` is `×1.0` and `:118` is the mtproto 2 GiB `×2`. The stale text is copied verbatim from the shipped config comment (`config/notify.php:304-307`), so both the code comment and the user-facing page carry it.
10. **`notify.md` §1-§5 page-level claim `:5` ("Every call below was verified against the shipped source") is false** on this page today — items 5, 6, 9 above are all counter-examples on that single page.
11. **`integrate` cosmetics:** `docs/usage/integration.md:807` says "22 commands total"; `ls src/Laravel/Console/*.php | wc -l` = **23** (`SuperviseCommand.php` is the twenty-third). `docs/handlers.md:227,337` "the notify/log-channel case" has no code counterpart — illustrative prose, not a contract.

### Commands run

```
git rev-parse --short HEAD; git status --porcelain; git log --oneline -5
grep -n laravel -A6 composer.json ; sed -n '130,200p' composer.json
php bin/standalone-smoke.php                     → EXIT 0
php bin/scan-credentials.php                     → EXIT 0
grep -rn "Notify|notify" docs/*.md docs/usage/*.md | head -80   (excl. notify.md)
ls -1 docs/usage/ ; ls -1 src/Teleframe/Notify/ ; ls -1 src/Laravel/Console/ ; ls -1 tests/Notify/
read docs/usage/notify.md (full, 208 lines)
read src/Teleframe/Notify/{NotifyService,Topic,Level,PendingNotify,NotifyCommand}.php
read src/Laravel/{NotifyServiceProvider,config/notify.php,Facades/Notify}.php
grep -n "const |SERVICE_KEY|QUEUE_KEY|SCHEDULES_KEY|WATCHDOG_KEY" src/Teleframe/Notify/FacadeSupport.php
grep -rn "WATCHDOG_KEY|NoShowWatchdog|WatchState|watchdog" src/ (filtered)
grep -rn "check-no-show" src/ ; grep -n TemporalWorker.php:180,96grep -rn "touch(" src/Teleframe/Store/ src/Laravel/   → single hit: DatabaseBackupService.php:176
sed -n 180,290 / 300,409 / 620,769 src/Laravel/StoreBackupServiceProvider.php
grep -n "'enabled'|interval_seconds|watchdog_expect_multiplier|alert_log" src/Laravel/config/store-backup.php
vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Notify   → [OK] No errors, EXIT 0
vendor/bin/phpunit tests/Notify                                          → OK (269 tests, 1018 assertions), EXIT 0
grep -n "public function |public static function " src/Laravel/Services/TeleframeClient.php
grep -n "public function call|sendMessage" src/Bot/Services/BotClient.php
sed -n '1,60p' src/Teleframe/Notify/AttachmentFile.php ; grep -n public function src/Teleframe/Message/MessageFactory.php
grep -n "4096|1024|50|send_rate|per_chat_rate|topic_budget|file_upload|..." src/Teleframe/Notify/CapabilityTable.php
grep -rn "teleframe.notify.transport|TELEFRAME_NOTIFY_TRANSPORT" src/ docs/   → docs: 0 hits
grep -rn "teleclient.notify.user_scope|teleclient.notify.premium.transport" docs/ → 0 hits
git ls-files bin/teleframe-worker ; head -20 bin/teleframe-worker
grep -n "bin" bin/public-manifest.txt ; sed -n '1,60p' .gitattributes
sed -n '655,700p' docs/usage/integration.md ; sed -n '220,245p' docs/handlers.md
for f in tests/Notify/*.php; sed -n '1,22p' "$f"; done   (docblock first lines)
```

No file was written or modified. No git add/commit/push. No full-suite run.
