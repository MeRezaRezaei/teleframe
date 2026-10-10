# Notification/Logger Core — Gap Analysis (2026-09-24 verbatim, deliverable area 1 → Cycle 10)

> Mission: Cycle 10 step 1. Produced per the mission contract
> (`docs/verbatim-goals.md:637-648`, extraction #10) — this file IS the "safe stored
> artifact" the gap spec step demands. Every inventory claim below was verified by
> opening the file (skeptical stance — the mission brief's seam list was treated as
> hypothesis, not truth). The user is asked AFTER this lands — Section 6 is the ask.
> The sibling design doc (`docs/superpowers/plans/2026-09-24-notification-core-design.md`)
> derives from THIS file's gap IDs; write order was spec → plan, so the plan's G# refs
> are stable below.

## 1. Executive summary

The user's 2026-09-24 release-scope verbatim puts **the notification/logger core first**
— *"this is the first thing and it's too important also it's the core"* — and defines done as
*"it can notify it can log it can report"* (`docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:31-36`).
The requirement decomposes into: **topics as predefined log levels** delivered into a
Telegram channel via bot/bot-session/bot-managed supergroup (`:10-13`), **queue-backed
sending** into that channel (`:14-15`), a **two-section split** — brief context + metadata
in the message, the long part *"injected into files … that lets browser renders them like
if it is laravel exception"* (`:17-22`), an **enhanced capability check incl. premium**
(`:24-26`), **one shared send process** behind a facade whether the send is bot-service or
notifier (`:27-31`), and a **temporal-schedule gap watchdog** — *"it can notify if something
did not come into a log channel … the update related to backup did not come in time"*
(`:33-36`).

Repo reality: the **send process exists** (`src/Teleframe/Message/` plan compile +
`MessagePlanValidator` + `BotClient::sendMessage`), **facade precedent exists**
(`src/Laravel/Facades/`), **queue + temporal seams exist** (`Store/Queue/AmqpUploadQueue`,
`Store/Schedules/SchedulePublisher` null-by-default), **quota-aware calls exist**
(`Store/ResilientCall`), **constraint vocabulary precedent exists** (Cycle-9 `DataCore`
Declaration/Constraint OO), and a **PSR-3 logger seam exists** (silent NullLogger default).
But **zero** of the notification-core specifics exist: no topic/level registry, no notify
queue/payload, no send-capability checker (grep for premium/capability-check → 0 hits),
no context/file segmenter, no HTML attachment renderer, no no-show watchdog. The core is a
**new module** that must *wrap* those seams, not reinvent them.

## 2. The requirement as quoted slices (verbatim file line refs)

- **Logger-like core, topics as levels** — *"first the notification system its more like
  logger system but no one uses telegram for high rate of notifications it can happen
  inside a channel using a bot or inside bot session or inside a supergroup managing by
  the bot so it can use different topics as different predefined log levels so things are
  more managed"* (`:10-13`).
- **Queue-backed sending** — *"it's just like using a queue to queue sending that message
  into that channel with the way it should get there"* (`:14-15`).
- **Two-section split** — *"its constraints must have been managed since telegram has
  limits for message length and files so the log or whatever it is in shape separates into
  two sections one is long section that will be files and one is the message context and
  the metadata and a brief start of things gets into context the rest will be injected
  into files and those files should contain way that lets browser renders them like if it
  is laravel exception the exception should be rendered and the final html gets there"*
  (`:16-22`).
- **Enhanced capability check + premium** — *"you must do an enhanced check on what one
  can send or cannot also if they have premium or not since if they have premium the limit
  will be lost"* (`:24-26`).
- **Facade over ONE shared send process** — *"having the facade for calling a special kind
  of work is the predefined of them since all of these or other actions needs some
  calculations that are the same whether you want to send a message as bot service or as
  notifier the process of sending won't change and most of the time you can see the correct
  way of it inside telegram codes"* (`:27-31`).
- **First, important, the core; done-triple** — *"this is the first thing and it's too
  important also it's the core it can notify it can log it can report"* (`:31-32`).
- **Gap watchdog via temporal schedule** — *"it can notify if something did not come into a
  log channel as a result of failures since if a database backup did not come it means
  something is breaking so the temporal schedule can be used to notify in case the update
  related to backup did not come in time"* (`:33-36`).

## 3. What EXISTS in this repo vs the requirement

| Demand | Status | Evidence (file:line, verified) |
|---|---|---|
| Named message-template send process | **EXISTS** | `MessageFactory::message/resolve/media` (`src/Teleframe/Message/MessageFactory.php:35-69`); `MessageCompiler::compile/compileFrom` (`MessageCompiler.php:72-122`); plan `{text, entities, reply_markup?}` validated against `MethodRegistry` params, NOT capped (`MessagePlanValidator.php:50-207` — no length/file limit anywhere); `FilesystemCache` PSR-16 store (`FilesystemCache.php:27`). |
| Bot send transport (HTTP Bot API) | **EXISTS** | `BotClient::sendMessage/sendDocument/call` (`src/Bot/Services/BotClient.php:43-207`, retries + proxy, `API_BASE_URL`). Facade entry `TF::bot()` (`src/Laravel/Facades/Teleframe.php:24-27`). Quickstart (a) is literally "fire-and-forget notifications" (`docs/quickstart.md:12-27`). |
| Per-USER notification channel (Laravel-native) | **EXISTS — different axis** | `TelegramChannel` + `TelegramMessage` (`src/Teleframe/Identity/Channels/TelegramChannel.php:35-191`): `routeNotificationForTelegram` / binding routing, default sender = `BotClient::sendMessage`, null-skip semantics. This is per-notifiable delivery; it has NO topics/levels/queue/caps. Do not conflate (spec §7). |
| PSR-3 logger seam | **EXISTS** | Optional `?LoggerInterface` (NullLogger default) threaded through `UpdateDispatcher` (`src/Teleframe/Handler/UpdateDispatcher.php:37-53`), `TeleframeClient` (`src/Laravel/Services/TeleframeClient.php:29-42`), all `Core/MTProto` transport (`Client.php:63`, `EncryptedConnection.php:103`, `StreamSocket.php:86`…); provider binds `LoggerInterface` singleton → FQCN → `NullLogger` (`src/Laravel/Providers/TeleframeServiceProvider.php:110-121`); config `teleframe.logging.logger` (`src/Laravel/config/teleframe.php:138-151`). The logger-to-topic bridge does NOT exist. |
| Queue seam | **EXISTS — store-specific** | `UploadQueueContract {enqueue(array): string, consume(callable,int): int, isAsync(): bool}` (`src/Teleframe/Store/Queue/UploadQueueContract.php:15-32`); `SyncUploadQueue` inline default (`SyncUploadQueue.php:15-38`); `AmqpUploadQueue` durable `tstore.upload` on topic exchange `teleframe.tstore`, ack-after-handler, loud without ext-amqp (`AmqpUploadQueue.php:23-96`); payload DTO `UploadJob` (`UploadJob.php:18-80`). No notify queue/payload exists (grep `notify` in `src/Teleframe/Store/` → 0). |
| Temporal / schedule seam | **EXISTS — store-specific** | `SchedulePublisher {install(array): array, describe(): string}` (`src/Teleframe/Store/Schedules/SchedulePublisher.php:14-21`); `NullSchedulePublisher` default (`NullSchedulePublisher.php:14-31`); provider binds `teleclient.tstore.schedules` → null by default, host rebinds Temporal (`TeleframeServiceProvider.php:513-515`); `temporal/sdk` already a dev dependency (`composer.json:58`); tstore config `teleframe.tstore.schedules*/` (`config/teleframe.php:359-361`). No watchdog probe/no-show concept exists. |
| Quota-aware remote calls | **EXISTS** | `ResilientCall` (FLOOD_WAIT cap + DC-migrate rebuild + maxAttempts, `src/Teleframe/Store/ResilientCall.php:32-95`); `BackfillWorker` quota slice + MAX_ATTEMPTS + dead/budget statuses (`src/Teleframe/Backfill/BackfillWorker.php:24-137`). |
| Declarative constraint vocabulary | **EXISTS — precedent only** | Cycle-9 `DataCore` `Constraint` hierarchy + `ObligationFactory` + `ValidatorEmitter` (`src/Teleframe/DataCore/`, plan `docs/.../2026-09-09-data-core-metamodel-design.md`); `StageValidator::data($data,$rules)` + `StageFormRequest` (`src/Teleframe/Stage/StageValidator.php`, `StageFormRequest.php`). THE pattern to mirror for the capability check — data rows, not magic constants. |
| Named bot registry + capability manifest | **EXISTS — send-capability ≠ bot-capability** | `BotMap::register/for` + `BotEntry::command()` + `getMyCommands` probe (`src/Teleframe/BotMap/BotMap.php:34-250`). `capabilities` = method-whitelist manifest; nothing checks WHAT A SEND may carry (length/file/premium). |
| Facade precedent | **EXISTS** | `Teleframe`/`TF` facades (accessor `TeleframeClient::class`, `src/Laravel/Facades/Teleframe.php:42-63`); `TStore` facade (accessor `Teleclient.tstore.service`, `TStore.php:37-43`); one-class compose-not-own `Teleframe` (`src/Teleframe/Teleframe.php:42-458`, `store()` resolves `TstoreCommand::SERVICE_KEY` `Teleframe.php:239-251`). Bind-key convention `teleclient.*` (`AGENTS.md` hard rule + `TstoreCommand.php:24-40`). |
| Topic=level routing, send-capability checker, segmenter, HTML renderer, watchdog, notify facade/service | **MISSING** (grep `premium|capability|topic|watchdog` in `src/Teleframe/Notify/```, `src/Teleframe/Handle` → 0 relevant hits; no `src/Teleframe/Notify/` dir at all). |

Layer sanity: wire speaks **227** (`EncryptedConnection::LAYER`), schema catalog **229**
(`composer.json` `telegram-layer`) — the intentional gap is untouched by this module; the
notifier sends through the existing plan/transport surfaces only.

## 4. THE GAPS

**G1 — No topic=level routing model.** Evidence: zero `Level`/`Topic` concept anywhere;
`TelegramChannel` routes per notifiable, not per topic (`TelegramChannel.php:74-106`). Why:
the verbatim's core demand (`:12-13`). OO: `Level` enum (PSR-3 backed words debug…emergency)
+ `TopicDefinition` (name, level, chat, thread_id, throttle) + `TopicRegistry` (name ⇒
definition; default mapping level⇒topic). Effort S, risk L.

**G2 — No logger→topic bridge.** Evidence: PSR-3 seam exists but terminates in `NullLogger`
by default (`TelegramServiceProvider.php:110-121`); nothing converts a PSR-3 log call into a
topic send. Why: *"it's more like logger system"* (`:10`). OO: `Psr3NotifyBridge implements
LoggerInterface` → `NotifyService::log()`. Effort S, risk L.

**G3 — No target abstraction (channel / bot session / bot-managed supergroup + forum
thread).** Evidence: sends hard-code a chat id/username (`BotClient::sendMessage(int|string
$chatId…)` `BotClient.php:112-118`); a supergroup-with-topics (forum) send needs
`message_thread_id`, which no surface carries. Why: `:11-12`. OO: target row on
`TopicDefinition`/`PendingNotify` {chat: int|string, threadId: ?int}; sender maps to
`message_thread_id`. Effort S, risk L.

**G4 — No notification queue seam/payload.** Evidence: the only queue contract is
store-shaped (`UploadQueueContract`, `UploadJob` with `source_path` for a pre-read
tempfile — `UploadJob.php:23-33`); no notify-shaped job (topic/level/brief/context/
attachment). Why: *"it's just like using a queue"* (`:14`). OO: `NotificationQueueContract`
(mirroring the 3-method shape) + `SyncNotificationQueue` (inline default) +
`AmqpNotificationQueue` (durable `tframe.notify`, DL `tframe.notify.dl`, ack-after-handler
matching `AmqpUploadQueue.php:64-78`) + `NotificationJob` DTO. Effort M, risk M.

**G5 — No ONE shared send process.** Evidence: bot-service sends = `BotClient::call()`
directly (`BotClient.php:43-89`); the facade's `send()` is an echo-elimination registry
write, NOT delivery (`src/Teleframe/Teleframe.php:284-300`); `MessageFactory`'s plan stops
at a valid plan (`MessageCompiler.php:72-98`). The "calculations that are the same whether
… bot service or as notifier" (`:28-29`) are: plan-validate → capability-check → segment →
send-through-transport-with-resilience. OO: `NotifySender` (single `send(NotificationPlan,
CapabilityContext)` wrapping `ResilientCall` + `BotClient`; MTProto scope slot later).
Effort M, risk M.

**G6 — No context/file segmenter.** Evidence: no two-section split anywhere; `TelegramMessage`
carries one text blob (`TelegramMessage.php:28-41`). Why: `:17-20`. OO: `Segmenter::split()`
→ {brief (≤ inline budget), metadata block, attachment?}; rule: brief+metadata inline,
long body/context/trace → file. Effort S-M, risk M (the split rule IS the product).

**G7 — No browser-renderable attachment.** Evidence: `sendDocument` exists but nothing
renders HTML; `StorageMedia::readFromDisk` is the only file-read seam. Why: *"lets browser
renders them like if it is laravel exception … the final html"* (`:19-22`). OO:
`AttachmentRenderer` interface + `HtmlAttachmentRenderer` (self-contained HTML, inline CSS,
escaping, exception/trace frames). Ruling: **rendered HTML attachment** is the ship default
(a markdown/pre view stays a later non-breaking option). Effort M, risk M.

**G8 — No enhanced capability check incl. premium.** Evidence: grep for premium in
`src/Teleframe/` → 0 (only tstore `teleframe.tstore.premium` config `config/teleframe.php:344`);
`MessagePlanValidator` validates shape, never size (`MessagePlanValidator.php:50-96`); no
`sendDocument` size guard. Why: `:24-26` (*"if they have premium the limit will be lost"*).
OO: `CapabilityTable` (DATA rows: feature/base/unit/premium_multiplier — text 4096, caption
1024, album 10, file Bot-API 50 MiB / MTProto 2 GiB→4 GiB, send-rate 30 msg/s × 4.5, per-chat
1 msg/s × 4.5, topic-budget 60/h × 4.5 — with `premium_multiplier` honored by the checker,
never hardcoded in logic) + `CapabilityChecker::check(CapabilityContext{premium, transport},
…) : CapabilityVerdict{allowed|truncated|refused, reason, effective}`. CITE: premium rate
~4.5× is the user's own number and Telegram's documented premium raise; it lives in the
table as data. Effort M, risk L.

**G9 — No Notify facade/service.** Evidence: facade precedent exists (TStore) but no
`teleclient.notify.*` bind key, no `Facades/Notify`, no service class, no provider wiring,
no config block. Why: `:27` "facade for calling a special kind of work". OO: `NotifyService`
(orchestrator, plain-PHP constructible), `Facades/Notify` (accessor
`NotifyCommand::SERVICE_KEY = teleclient.notify.service`), `Console/NotifyCommand`
(keys/actions mirroring `TstoreCommand.php:24-42`), config `teleframe.notify.*`.
Effort M, risk L.

**G10 — No no-show (gap) watchdog.** Evidence: `SchedulePublisher` only installs/describes
(`SchedulePublisher.php:16-20`); nothing tracks "expected heartbeat of topic X" or raises an
alert on absence. Why: `:33-36` (*"notify if something did not come into a log channel …
backup did not come in time"*). OO: `WatchRegistration` (topic + expectEverySeconds +
probe) + `WatchState` (PSR-16 last-seen) + `NoShowWatchdog` (`register/touch/check`) +
`WatchAlert`; Temporal wiring via the existing seam shape (`install/describe`) so the
host-side `TemporalWatchScheduler` mirrors `TemporalSchedulePublisher`. Effort M, risk M.

**G11 — Notify sends are not flood-resilient / quota-aware.** Evidence: `BotClient` retries
HTTP only (`BotClient.php:49-56`); `ResilientCall` (flood/migrate) is used by TStore but
never by a sender path. Why: a notifier hammering `sendMessage` WILL hit FLOOD_WAIT
(`ResilientCall.php:20-30`). OO: `NotifySender` wraps `ResilientCall` (flood cap 120s,
rethrow beyond cap — worker/queue owns the wait, matching `BackfillWorker`'s posture).
Effort S, risk L.

## 5. The first implementable slice

**Smallest vertical that proves the done-triple (notify/log/report) end-to-end:**

- **Facade** `Facades/Notify` → **topic=level** `Level`+`TopicRegistry` (default topics for
  the 8 PSR-3 levels, each mapping to the notify chat) → **queue** `NotificationQueueContract`
  + `SyncNotificationQueue` (inline default; `AmqpNotificationQueue` explicitly wave 2) →
  **one shared send** `NotifySender` (plan-validate → `CapabilityChecker` → `Segmenter` →
  `BotClient::sendMessage`/`sendDocument`, wrapped in `ResilientCall`), tested offline with
  a faked BotClient terminal.
- **Capability check** (G8) ships in the slice: `CapabilityTable` rows text/caption/file/
  premium, `CapabilityChecker` returning `truncated`/`refused` verdicts — the premium flag
  is honored from day one.
- **Segmenter + HTML attachment** (G6+G7) minimal: brief + metadata inline; long body →
  `HtmlAttachmentRenderer` temp HTML → `sendDocument` with caption = brief (caption ≤ 1024
  enforced by the checker).
- **Out of the slice (wave 2+):** AMQP notify queue, `Psr3NotifyBridge`, `NoShowWatchdog` +
  `TemporalWatchScheduler` (G10), MTProto user-scope sender, report multi-section polish.
  The watchdog is designed (§ plan) but its wiring needs the Temporal host seam, exactly
  like tstore's schedules — null default first.
- **Idempotence/regen:** no generated artifacts, no schema change — regen gates are
  explicitly NOT relevant (mission contract). New reversible provider bindings + config keys
  only.
- **Verification:** `vendor/bin/phpunit tests/Notify`; `composer verify` (phpunit + phpstan
  L5 + standalone-smoke — every new core class plain-PHP constructible, no facade calls
  inside core); long suites fired to CI via `gh` per the 2026-09-24 directive.

## 6. Open questions FOR THE USER (the "ask me after" gate)

1. **First-slice scope:** the vertical above (notify facade → topic=level → sync queue → one
   bot send, with capability check + HTML attachment), or also fold in the AMQP queue driver
   (needs a live broker to test) and/or the PSR-3 bridge?
2. **Supergroup-with-topics**: the strong reading of *"different topics as different
   predefined log levels"* is a **forum supergroup where each level = one `message_thread_id`**.
   Ship that as the default topic→chat mapping, or flat channel first with forum threads as
   a later option?
3. **Capability data source:** ship the built-in `CapabilityTable` rows (4096/1024/10/
   50MiB/2GiB, premium ×2 file, ×4.5 rate) as the package default, with hosts merging their
   own rows via config — or derive anything from the schema layer? (Recommended: built-in
   data table + config merge; the schema catalog has no limit vocabulary.)
4. **Premium signal:** where does the per-account `premium` flag come from — explicit
   per-send flag (recommended), per-target config, or a live `users.getFullUser` probe
   (best-effort, silent failure)?
5. **Watchdog alert routing:** the backup no-show alert goes to topic `backup.missing`
   (a dedicated alert topic) vs the `app.emergency` level topic (recommended: dedicated
   topic so operators can mute throttles separately)?
6. **Queue default:** inline `sync` (recommended — works with zero infra, matches tstore)
   vs AMQP by default?

## 7. RISKS + non-goals

- **Never "fix" the Layer-227-wire vs Layer-229-schema gap.** The notifier sends through the
  existing plan + transport surfaces; no schema/wire edits.
- **Do NOT conflate with the Laravel per-user channel.** `TelegramChannel`
  (`src/Teleframe/Identity/Channels/`) is per-notifiable delivery (Q9). The notification
  core is per-TOPIC log routing. The design leaves `TelegramChannel` untouched; the core
  MAY later feed it as a target, not vice versa.
- **Session strings remain credentials.** Targets carry `chat_id`/`@username` and thread
  ids, never session strings; the MTProto sender (wave 3) resolves sessions through the
  same vault/scope rules as everything else.
- **Zero-regex hard rule.** All new `src/Teleframe/Notify/*` code is zero-regex (the
  existing `str_*`/`sscanf` vocabulary); phpstan `disallowedFunctionCalls` governs.
- **Not YAML, not magic constants.** The capability table and topic registry are typed PHP
  data (Cycle-9 style) — a row IS a decision; the checker contains no hardcoded numbers.
- **Logger must never swallow** (AGENTS.md seam): logging failures in `NotifySender` go to
  the PSR-3 logger at `error` and ALWAYS rethrow — the notify queue's retry/DL owns
  recovery, not silent drops.
- **Non-goals for the first slice:** AMQP driver, Temporal watchdog, MTProto user-scope
  sender, `Psr3NotifyBridge`, report/section polish, rate-limit enforcement (the row ships
  in the table; enforcement is wave 3).
- **No duplication of `2026-09-08-bot-map-design.md` or `2026-09-08-identity-bindings-design.md`.**
  This spec sits orthogonal: those cover who a bot/user IS and which methods a named bot may
  dial; this one covers WHAT a notification may carry and WHERE it lands.