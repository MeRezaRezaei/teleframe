# Plan — Notification/Logger Core: topics-as-levels → queue → constraint-checked, context/file-split send + temporal watchdog (OO, PHP/Laravel)

> **Date:** 2026-09-24 · **Status:** DESIGN (Cycle 10 mission step 1)
> **Provenance:** verbatim `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md` (deliverable area 1:
> *"first the notification system its more like logger system … it can use different topics as different
> predefined log levels … it's just like using a queue … the message context and the metadata and a brief start …
> injected into files … browser renders them like if it is laravel exception … enhanced check on what one can
> send or cannot also if they have premium or not … the facade for calling a special kind of work … the temporal
> schedule can be used to notify in case the update related to backup did not come in time"*; done = *"it can
> notify it can log it can report"*); mission contract `docs/verbatim-goals.md:637-648`.
> **Parallel spec:** `docs/superpowers/specs/2026-09-24-notification-core-gap-analysis.md` (gap writer — this plan
> derives from its gap IDs G1–G11; implementation starts only after the user's decision on its §6 asks).

## 0. The problem, restated in this repo's terms

Today a "notification" is either a raw `BotClient::sendMessage()` call (quickstart (a)),
a per-notifiable Laravel channel (`Identity/Channels/TelegramChannel`), or an echo-elimination
registry write (`Teleframe::send()` — NOT delivery). What the verbatim demands is a **core logging
surface**: callers log/report through ONE facade; the core routes by **topic = predefined log level**
into a Telegram channel (bot / bot session / bot-managed supergroup, forum-thread-aware), **queues**
the send, **checks what can physically be sent** (length/file/premium — data-driven), **splits** the
payload into an inline brief+metadata message and a browser-renderable HTML file attachment, runs the
whole thing through ONE shared send process (bot-service and notifier identical), and — the gap
watchdog — **notifies when an expected update (e.g. a backup heartbeat) did NOT arrive in time** via
the temporal-schedule seam. The send substrate (`MessageFactory`/`MessagePlanValidator`/`BotClient`),
the queue seam (`UploadQueueContract` shape), the schedule seam (`SchedulePublisher`), the resilience
wrapper (`ResilientCall`), the constraint-vocabulary precedent (Cycle-9 `DataCore`), and the PSR-3
logger seam all already ship — the core composes them, never reinvents them.

## 1. Namespace ruling + the OO shape

**RULING (namespace):** `MeRezaRezaei\Teleframe\Notify\` → `src/Teleframe/Notify/` (PSR-4 root
`MeRezaRezaei\Teleframe\` → `src/Teleframe/`, `composer.json:61-68`). Candidates ruled out:
- `Notification\` — the verbatim's own word is *"notifier"* and the Laravel per-user channel already owns
  the `Notification` word (`Illuminate\Notifications` + `Identity\Channels\TelegramChannel`); reuse would collide with that axis.
- `Logging\` — the PSR-3 seam (`teleframe.logging.*`) and `LoggerInterface` bindings already own "logging";
  routing logs into a bus and swallowing-silence rules live there. The new module is the *sender* half.
- `Notify\` wins: it names the verb itself (*"it can notify"*), it is not taken anywhere in `src/` (grep 0),
  and it groups both halves — the topic/level router AND the send/queue/watchdog pipeline.

Layers (mirroring the compose-not-own facade rule of `src/Teleframe/Teleframe.php:33-41`):

```
Facade surface            Orchestrator              Data / rules               Transport / seams
Facades\Notify ─────────▶ NotifyService ─────────▶ Level, TopicRegistry ─────▶ NotificationQueueContract
   (Laravel sugar)        (plain-PHP, wires        CapabilityTable+Checker      Sync | Amqp drivers
   PSR-3 bridge  ───────▶  everything below)       Segmenter + Renderers        NotifySender ─▶ ResilientCall
   NotifyCommand (CLI)                             NotificationJob (payload)        └─▶ BotClient (Bot API)
                                                  NoShowWatchdog ── WatchState ─▶ SchedulePublisher seam (Temporal)
```

Every core class is **plain-PHP constructible** (constructor wires, no facade calls inside — the
standalone-smoke gate) and **zero-regex** (`str_*`/`sscanf` only, phpstan `disallowedFunctionCalls`).

## 2. Full class list (one line each)

**`src/Teleframe/Notify/` (26 classes + 3 enums/DTO groups):**

| Class | Purpose | Key methods |
|---|---|---|
| `Level` (enum) | PSR-3 backed levels `debug|info|notice|warning|error|critical|alert|emergency` | `fromPsr3(string): self`, `defaultTopic(): string` |
| `TopicDefinition` (final) | immutable topic row: name, level, chat, threadId, throttle, attachHtml | `toRow(): array`, `chatOr(int\|string $fallback)` |
| `TopicRegistry` (final) | name ⇒ `TopicDefinition`; level⇒topic default map; first-match + exact | `define(TopicDefinition): self`, `resolve(string): TopicDefinition`, `topicFor(Level): TopicDefinition`, `topics(): array`, `compile(): self` |
| `CapabilityTable` (final) | DATA rows {feature, base, unit, premiumMultiplier} — the extendable limit source | `row(string): ?array`, `merge(array): self`, `effective(string $feature, bool $premium): int` |
| `CapabilityContext` (final) | read-only {premium: bool, transport: 'bot'\|'mtproto'} | — |
| `CapabilityVerdict` (final) | result of one capability check | `allowed(): bool`, `reason(): ?string`, `effective(): int`; factories `allowed()/truncated()/refused()` |
| `CapabilityChecker` (final) | the "enhanced check" — text/file/rate rows, premium honored, refusal reasons | `checkText(CapabilityContext, string): CapabilityVerdict`, `checkFile(CapabilityContext, int $bytes, string $mime): CapabilityVerdict` |
| `AttachmentFile` (final) | file payload {name, path, mime, bytes} | `toArray(): array`, `fromArray(array): self` |
| `AttachmentRenderer` (interface) | renders the long section to a file | `render(string $title, array $context, string $body, string $dir): AttachmentFile` |
| `HtmlAttachmentRenderer` (final) | self-contained HTML (inline CSS, escaped values, trace frames) — laravel-exception style | `render(...)`, `esc(string $v): string` |
| `Segmentation` (final) | the two-section result {brief, metadataBlock, attachment?} | `toArray(): array` |
| `Segmenter` (final) | split rule: brief+metadata inline, long body/context/trace → file | `split(Level, string $brief, array $context, ?string $body, int $inlineBudget): Segmentation` |
| `NotificationJob` (final) | queue payload DTO (UploadJob style) — topic/level/brief/context/attachment/target/premium/attempts | `toArray(): array`, `fromArray(array): self` |
| `NotificationTarget` (final) | where it lands {chat: int\|string, threadId: ?int} | `params(): array` (chat_id + message_thread_id) |
| `NotificationQueueContract` (interface) | the queue seam (3-method, mirrors UploadQueueContract) | `enqueue(NotificationJob): string`, `consume(callable, int): int`, `isAsync(): bool`, `deadLetterName(): string` |
| `SyncNotificationQueue` (final) | inline default driver — no broker, correct ordering | `enqueue` runs handler inline; `consume` no-op |
| `AmqpNotificationQueue` (final) | durable `tframe.notify` on `teleframe.notify` exchange, ack-after-handler, DL `tframe.notify.dl`, loud without ext-amqp | `enqueue/consume/isAsync/deadLetterName` |
| `PendingNotify` (final) | immutable fluent build from `NotifyService::to()` | `level(Level)`, `attach(AttachmentFile)`, `chat(int\|string, ?int $threadId)`, `premium(bool)`, `send(): array` |
| `NotificationPlan` (final) | compiled wire shape {method, params, attachment?} handed to the sender | `toArray(): array` |
| `NotifySender` (final) | **THE ONE shared send process**: plan → `ResilientCall` → `BotClient` (Bot API; MTProto scope slot wave 3); logs failures at error + ALWAYS rethrows | `send(NotificationPlan, CapabilityContext): array` |
| `NotifyService` (final) | orchestrator: log/to/report/watch/checkNoShow; wires checker→segmenter→queue→sender | `log(Level, string, array, ?string): string`, `to(string, string, array): PendingNotify`, `report(string, array, array): string`, `watch(...)`, `checkNoShow(): list<WatchAlert>` |
| `WatchRegistration` (final) | watchdog config {topic, expectEverySeconds, probe?} | `topic(): string` |
| `WatchState` (final) | PSR-16-backed last-seen bookkeeping per topic | `touch(string, int)`, `lastSeen(string): ?int`, `clear(string)` |
| `NoShowWatchdog` (final) | gap detector: expected heartbeat did NOT arrive → alert | `register(WatchRegistration)`, `touch(string)`, `check(): list<WatchAlert>` |
| `WatchAlert` (final) | one no-show finding {topic, expectedEvery, lastSeen, age} | `toNotify(): array` (topic `X.missing`, level `alert`) |
| `TemporalWatchScheduler` (final, host side) | `SchedulePublisher`-shaped adapter for Temporal (127.0.0.1:7233) — activity `teleframe.notify.check-no-show` drains `NoShowWatchdog::check()` | `install(array): array`, `describe(): string` |
| `Psr3NotifyBridge` (final) | `LoggerInterface` impl → `NotifyService::log()` (topic = level's default topic) | `log($level, $message, array $context)` |
| `NotifyException` | domain exception for refused sends / broken queues | — |

**`src/Laravel/` touchpoints:**

| Class/file | Purpose |
|---|---|
| `src/Laravel/Facades/Notify.php` | facade, accessor `NotifyCommand::SERVICE_KEY`; static `log()/to()/report()/watch()/service()` |
| `src/Laravel/Console/NotifyCommand.php` | artisan `teleframe:notify {action}`: `send` (probe one), `topics` (list), `work --max=N` (drain queue), `watch` (state + check), `schedules` (probe/install Temporal) — constants `SERVICE_KEY = teleclient.notify.service`, `QUEUE_KEY = teleclient.notify.queue`, `SCHEDULES_KEY = teleclient.notify.schedules` (TstoreCommand pattern `TstoreCommand.php:24-40`) |
| `src/Laravel/Providers/TeleframeServiceProvider.php` (edit) | bind 3 keys: queue (sync\|amqp default sync), schedules (null default), service (builds `NotifyService`); register the facade alias + command |
| `src/Laravel/config/teleframe.php` (edit) | `teleframe.notify.*` block (below) |

Bind-key ruling: new keys keep the fixed `teleclient.*` convention (AGENTS.md hard rule names
`teleclient.backfill.*`, `teleclient.backup.*`; tstore uses `teleclient.tstore.*`).

## 3. The Notify facade surface (what the rest of the app calls)

```php
<?php
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use MeRezaRezaei\Teleframe\Laravel\Console\NotifyCommand;
use MeRezaRezaei\Teleframe\Notify\{Level, NotifyService, PendingNotify};

/**
 * @method static string log(Level $level, string $brief, array $context = [], ?string $topic = null)
 * @method static PendingNotify to(string $topic, string $brief, array $context = [])
 * @method static string report(string $title, array $sections, array $context = [])
 * @method static \MeRezaRezaei\Teleframe\Notify\WatchRegistration watch(string $topic, int $expectEverySeconds, ?callable $probe = null)
 * @method static NotifyService service()
 */
class Notify extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return NotifyCommand::SERVICE_KEY;
    }
}
```

Usage sketch (the done-triple):

```php
use MeRezaRezaei\Teleframe\Laravel\Facades\Notify;
use MeRezaRezaei\Teleframe\Notify\Level;

Notify::log(Level::Info, 'backup completed', ['set' => 'default', 'bytes' => 48127]);          // notify
Notify::to('app.warning', 'ingest stalled', ['account_id' => 7])
    ->attachFile('ingest-stalled.html', $html, 'text/html')
    ->chat('@ops-log', threadId: 12)
    ->send();                                                                                    // notify w/ file
Notify::report('deploy', ['tasks' => [...]], ['rev' => 'abc123']);                               // report
Notify::watch('backup', expectEverySeconds: 3600);                                               // gap watchdog
```

Plain-PHP hosts call `NotifyService` directly (same constructor-injected seams); the facade is Laravel sugar.

## 4. Topic = log-level routing model

**RULING:** a topic IS a log-level, plus a placement and a throttle. Ship the 8 PSR-3 levels as
predefined topics; `app.*` topics default to the one notify chat; a **forum supergroup** maps each
level to its own `message_thread_id` (bot-managed supergroup with topics — the verbatim's strong
reading). Registry is typed data (`TopicRegistry::define()` rows), extendable by hosts via config merge; no YAML.

```php
// default topics (ship in src/Teleframe/Notify/Topics.php, plain PHP array + TopicRegistry::defaults())
'app.debug'      => Level::Debug,      // thread_id 1  (chat via config teleframe.notify.default_chat)
'app.info'       => Level::Info,       // thread_id 2
'app.notice'     => Level::Notice,     // thread_id 3
'app.warning'    => Level::Warning,    // thread_id 4
'app.error'      => Level::Error,      // thread_id 5
'app.critical'   => Level::Critical,   // thread_id 6
'app.alert'      => Level::Alert,      // thread_id 7
'app.emergency'  => Level::Emergency,  // thread_id 8
// domain topics (heartbeats + reports) — data rows, hosts may add/merge:
'backup'         => Level::Info,   // heartbeat channel for backup runs
'backup.missing' => Level::Alert,  // watchdog destination (G10)
'report'         => Level::Notice, // report() lands here
```

- `Level::defaultTopic()`: `'app.'.$level->value` — the PSR-3 bridge (G2) routes through this.
- `TopicRegistry::resolve('app.error')` → definition carrying `{chat, threadId, throttlePerHour}`;
  unknown topic at `send()` throws `NotifyException` ("unknown topic") — loud, like `BotMap::for()`.
- `throttlePerHour` row: an operator budget (default null = no local throttle); enforcement is wave 3
  (a `PSR-16` counter), the row exists from day one.

## 5. The queue model

**RULING: reuse the package's own queue seam shape — NOT Laravel's queue.** Reasons (verified):
the package already owns a minimal 3-method queue contract (`UploadQueueContract`) whose sync default
keeps every module plain-PHP-constructible and standalone-smoke-green; Laravel's queue requires host
connection/worker infrastructure and would couple the engine to a framework queue driver the package
does not control. Same rationale as the S9 ruling (`AmqpUploadQueue.php:17-21`: "the sync queue is the
default; choosing amqp is choosing the broker"). A Laravel-queue adapter stays a documented host-side
option, never the package default.

- **Drivers:** `SyncNotificationQueue` (inline, default — "queue" semantics preserved: caller hands the
  job to the consume handler immediately); `AmqpNotificationQueue` (durable queue `tframe.notify` bound
  to topic exchange `teleframe.notify`; ack-after-handler exactly like `AmqpUploadQueue.php:64-78`;
  constructor throws loudly without ext-amqp).
- **Payload shape** (`NotificationJob::toArray()` — JSON on the wire):

```json
{
  "job_id": "01J…ulid",
  "topic": "app.error",
  "level": "error",
  "brief": "ingest stalled",
  "context": {"account_id": 7},
  "attachment": {"name": "ingest-stalled.html", "path": "/tmp/tframe-attach/…html", "mime": "text/html", "bytes": 12842},
  "target": {"chat": "@ops-log", "thread_id": 5},
  "premium": false,
  "attempts": 0,
  "created_at": 1756116000
}
```

- **Failure/retry:** consumer acks after the handler returns (handler owns failures). Retry cap = 3
  attempts (`attempts` field); a job that still fails lands on the **dead-letter queue**
  `tframe.notify.dl` (matching the bus DL precedent `tg:stream:dead-letter` — opaque wire key, never
  renamed); never infinite redelivery. Flood waits are NOT slept in-line beyond the cap — `NotifySender`
  wraps `ResilientCall` (cap 120s, rethrow beyond; `ResilientCall.php:75-81`) so the queue/worker owns
  long waits (BackfillWorker posture).

## 6. Constraint model: what one can send — data-driven table + checker

**RULING:** capability limits are DATA rows (`CapabilityTable`), never hardcoded magic in checker
logic. A row IS a decision (Cycle-9 constraint philosophy: `docs/.../2026-09-09-data-core-metamodel-design.md:71-93`).
`premium_multiplier` honors the user's *"if they have premium the limit will be lost"* (`:25`).

| feature | base | unit | premium_multiplier | source |
|---|---|---|---|---|
| `text_message` | 4096 | chars | 1.0 (message length is not premium-raised) | Bot API `sendMessage` |
| `caption` | 1024 | chars | 1.0 | Bot API media captions |
| `media_album` | 10 | items | 1.0 | Bot API `sendMediaGroup` |
| `file_upload` (bot) | 50 | MiB | 1.0 | Bot API upload |
| `file_upload` (mtproto) | 2 | GiB | 2.0 → 4 GiB | MTProto + premium raise (tstore precedent `config/teleframe.php:344`) |
| `send_rate` | 30 | msg/s aggregate | **4.5** | user's ~4.5× + Telegram's documented premium raise |
| `per_chat_rate` | 1 | msg/s | **4.5** | Bot API per-chat pacing |
| `topic_budget` | 60 | msg/h | **4.5** | operator throttle row (G10-alert avoids self-flood) |

```php
$verdict = (new CapabilityChecker((new CapabilityTable)->merge($hostRows)))
    ->checkText(new CapabilityContext(premium: true, transport: 'bot'), $brief); // 'bot' → 4096, ×1
$fileVerdict = $checker->checkFile($ctx, $bytes, 'text/html');                    // 50 MiB bot / 2 GiB mtproto
```

Verdict semantics: `allowed` (send as-is); `truncated` (brief trimmed to cap with a `… [truncated]`
marker — the Segmenter then keeps full text in the attachment); `refused` (file exceeds cap or mime
unacceptable — `NotifyException` with the reason; nothing silently drops). Premium flag source: explicit
per-send/per-topic flag for the first slice (spec §6 Q4: live `users.getFullUser` probe is a later
best-effort — silent failure).

## 7. Context/file split: what's in the message, what's the file, how the browser renders it

**RULING (per the verbatim `:17-22`):** the Telegram message carries the **brief start + context
metadata**; the long section becomes ONE **rendered-HTML document attachment** (laravel-exception
style) — this is the ship default; a markdown/pre view stays a later non-breaking `AttachmentRenderer`.

- **In the message text** (`Segmenter`): `[{LEVEL badge}] {topic} · {ISO-8601 timestamp}` on line 1,
  then `brief` (head of the long text, ≤ `teleframe.notify.inline_budget` default 800 chars, entity-
  formatted via the existing `MessagePlanValidator`-validated plan), then the compact metadata block
  (`context` as `key=value` pairs, ≤ the same budget; trace/exception keys are NEVER inlined).
- **In the file**: the full body (when present), the full context dump, any `exception`/`trace` frames,
  and the raw payload `<pre>` — everything that would blow the caps. `HtmlAttachmentRenderer` writes a
  self-contained HTML5 document: inline CSS (dark/light), all values `htmlspecialchars`-escaped, sectioned
  (title → metadata table → trace frames → raw context), zero external refs (browser-safe from disk).
  File name `report-{date}-{topic}.{ext}`, written into a temp dir seam (`teleframe.notify.attachment_dir`,
  default `storage/framework/teleframe-attachments` — the `FilesystemCache` precedent).
- **Send shape:** message via `sendMessage` (parsed plan); attachment via `sendDocument` with
  `caption = brief` (caption trimmed to 1024 by the checker). Both go through the ONE sender
  (`NotifySender`), so bot-service and notifier are byte-identical past the facade — *"the process of
  sending won't change"* (`:29-30`).

## 8. Temporal watchdog: detecting a no-show backup update

The verbatim's example: a database backup that does not arrive in the log channel within the expected
window means something is breaking (`:33-36`). **RULING:** the watchdog sits on the SAME
`SchedulePublisher`-shaped seam tstore already exposes — null by default; hosts bind a Temporal
implementation (`teleclient.notify.schedules` → `TemporalWatchScheduler`, Temporal SDK already a dev
dependency, DSN `127.0.0.1:7233` — `config/teleframe.php:359-361` pattern).

- `NoShowWatchdog::register(topic: 'backup', expectEverySeconds: 3600)`: the backup flow's normal
  `Notify::log(Level::Info, 'backup completed', …)` is the **heartbeat** — each send to topic `backup`
  calls `WatchState::touch()` (PSR-16 last-seen timestamp; the same cache seam the facade's `send()`
  already requires, `Teleframe.php:286-291`).
- `NoShowWatchdog::check()` (pure, offline-testable): for each registration, if
  `now - lastSeen > expectEverySeconds` (and lastSeen exists) → `WatchAlert{topic, expectedEvery, lastSeen,
  age}`. No lastSeen yet = grace period, no alert (registration is not a false alarm).
- Alert action: `Notify::to($topic . '.missing', "no update arrived for {topic} in {age}s", […])
  ->level(Level::Alert)->send()` — a dedicated `*.missing` topic (spec §6 Q5) so operators can mute it
  without throttling the level topics.
- **Temporal wiring (host side):** `TemporalWatchScheduler::install([...])` registers a schedule/workflow
  `teleframe.notify.watchdog` (interval = min over registrations) whose activity calls
  `NoShowWatchdog::check()` and fires each alert through `NotifyService`; broken Temporal stays a null
  default (schedules off — probe-only, exactly `NullSchedulePublisher::describe()` posture). The in-process
  `check()` is slice-2-testable without Temporal; the Temporal adapter is a thin install/describe shell.

## 9. First implementable slice (vertical — facade → topic=level → queue → one bot send, tested)

**Scope (the spec §5 vertical):**
- New code: `src/Teleframe/Notify/` = `Level`, `TopicDefinition`, `TopicRegistry`(+`Topics.php` defaults),
  `CapabilityTable`, `CapabilityContext`, `CapabilityVerdict`, `CapabilityChecker`,
  `AttachmentFile`, `AttachmentRenderer`, `HtmlAttachmentRenderer`, `Segmentation`, `Segmenter`,
  `NotificationJob`, `NotificationTarget`, `NotificationQueueContract`, `SyncNotificationQueue`,
  `PendingNotify`, `NotificationPlan`, `NotifySender`, `NotifyService`, `NotifyException` (21 classes).
- Laravel: `Facades/Notify`, `Console/NotifyCommand`, provider bindings (3 keys + command + alias),
  `config/teleframe.php` `notify` block:

```php
'notify' => [
    'default_chat' => env('TELEFRAME_NOTIFY_CHAT', ''),          // '@channel' | chat_id | forum supergroup id
    'inline_budget' => (int) env('TELEFRAME_NOTIFY_INLINE_BUDGET', 800),
    'attachment_dir' => env('TELEFRAME_NOTIFY_ATTACHMENT_DIR', ''),
    'queue' => env('TELEFRAME_NOTIFY_QUEUE', 'sync'),            // sync | amqp
    'amqp' => [ 'host' => env('TELEFRAME_NOTIFY_AMQP_HOST', '127.0.0.1'), /* port/vhost/user/password like tstore */ ],
    'schedules' => env('TELEFRAME_NOTIFY_SCHEDULES', 'null'),    // null | temporal
    'schedules_dsn' => env('TELEFRAME_NOTIFY_TEMPORAL_DSN', '127.0.0.1:7233'),
    'topics' => [],                                              // host merges extra TopicDefinition rows
],
```

- **Not in the slice:** `AmqpNotificationQueue` (needs a live broker), `Psr3NotifyBridge`,
  `NoShowWatchdog`/`WatchState`/`WatchAlert`/`TemporalWatchScheduler` (designs §8 land in wave 2),
  rate-limit enforcement, MTProto user-scope sender, report multi-section polish.
- **Tests** (`tests/Notify/`, flat per repo convention):
  - `LevelTopicRegistryTest` — level⇒topic default map, resolve/compile, unknown-topic throws;
  - `CapabilityCheckerTest` — 4096/1024/50MiB verdicts, `truncated`, `refused`, premium ×4.5/×2 rows;
  - `SegmenterTest` — inline budget split, trace⇒file, brief truncation marker;
  - `NotifySenderTest` — shared send through a faked `BotClient` terminal (SendMessage/SendDocument
    spied), flood path via `ResilientCall` (injected sleeper, cap rethrow);
  - `NotifyServiceTest` — facade-less: `log()`→sync queue→sender→fake transport returns job id;
    `report()` attaches HTML; `to()->send()` sets `message_thread_id` from the topic row.
- **Acceptance (exact):**
```
php -l src/Teleframe/Notify/*.php src/Laravel/Facades/Notify.php src/Laravel/Console/NotifyCommand.php
vendor/bin/phpunit tests/Notify
composer verify        # phpunit (full suite) + phpstan L5 + standalone-smoke
php bin/standalone-smoke.php   # every new core class plain-PHP-constructible, exit 0
```

## 10. Rollout plan → the done-condition

- **Wave 1 (this slice):** vertical above; done = `Notify::log`/`to`/`report` reach one real bot send
  with capability-check + HTML split, offline-tested; gates green.
- **Wave 2:** `AmqpNotificationQueue` + `work` drain; `Psr3NotifyBridge` (logger→topic); **watchdog**:
  `NoShowWatchdog` + `WatchState` + `TemporalWatchScheduler` wired through `teleclient.notify.schedules`
  (null default first, backup heartbeat as the worked example — the gap alert fires via `backup.missing`).
- **Wave 3 (done-condition met):** rate-limit enforcement (rows exist), MTProto user-scope target
  (resolved through the existing vault/scope rules — credentials never in payloads), report multi-section
  renderer polish, optional Laravel-queue host adapter (documented, non-default).
- **Done = the verbatim triple:** *"it can notify"* (facade → topic → queue → send), *"it can log"*
  (PSR-3 bridge + level topics), *"it can report"* (report() with browser-renderable HTML attachment),
  plus the gap watchdog — verified by the acceptance gates each wave.

## 11. Gates

- **Regen idempotence: NOT relevant** (no schema change, no generated artifacts — mission contract).
- `composer verify` (phpunit + phpstan L5, src only) + `php bin/standalone-smoke.php` (exit 0) — every
  new class plain-PHP constructible, zero-regex in `src/Teleframe/Notify/`.
- **Long suites → CI via `gh`** (2026-09-24 directive): fire the full-suite workflow once on push,
  `gh run watch` to confirm; the package's own short suite stays the local gate.

## 12. Open design decisions + risks

- **Topic as forum thread vs flat channel** (spec §6 Q2): design defaults to `message_thread_id`
  support on every topic row — a flat channel simply ignores `threadId`; no code fork either way.
- **Premium signal source** (§6 Q4): per-send flag first; live probe later. The checker treats "unknown
  premium" as false (conservative — caps apply), never crashes.
- **`MessagePlanValidator` stays the plan gate**: `NotifySender` feeds `assertPlanValid`-compatible
  plans; the capability checker is an ADDITIONAL pre-send gate, never a rewrite of plan validation.
- **Rate rows are data, enforcement is later**: shipping `send_rate ×4.5` without enforcement could
  mislead — the design doc's `topic_budget`/`send_rate` rows are marked "enforcement wave 3" in the
  config comment so operators are not promised throttling that does not exist yet.
- **Watchdog grace period**: a registration with no heartbeat yet must NOT alert (false alarm on first
  deploy) — encoded in `NoShowWatchdog::check()` (spec §8).
- **Credentials**: queue payloads carry chat ids/thread ids only, never session strings or tokens —
  the Sender resolves credentials through `BotClient`/vault seams at consume time.
- **Runtime cost zero when unconfigured**: `NotifyService` with the null/sync defaults is fully
  constructible and callable pre-credentials (sends throw on first transport use, matching the TStore
  unconfigured posture — `Facades/TStore.php:20-25`); the facade degrades to loud, never silent-drop.