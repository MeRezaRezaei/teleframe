MEASURE lane V1.1 (notification/logger core). Repo: /home/me/Documents/projects/teleframe. READ-ONLY — do not edit, do not commit. Every command needs `timeout -k 5 <secs>`.

The operator's requirement, verbatim (`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-36`):
> "first the notification system its more like logger system but no one uses telegram for high rate of notifications it can happen inside a channel using a bot or inside bot session or inside a supergroup managing by the bot so it can use different topics as different predefined log levels so things are more managed and it's just like using a queue to queue sending that message into that channel … its constraints must have been managed since telegram has limits for message length and files so the log or whatever it is in shape separates into two sections one is long section that will be files and one is the message context and the metadata and a brief start of things gets into context the rest will be injected into files and those files should contain way that lets browser renders them like if it is laravel exception the exception should be rendered and the final html gets there … for this section you must do an enhanced check on what one can send or cannot also if they have premium or not since if they have premium the limit will be lost … the process of sending won't change and most of the time you can see the correct way of it inside telegram codes so this is the first thing and it's too important also it's the core it can notify it can log it can report even it can notify if something did not come into a log channel as a result of failures since if a database backup did not come it means something is breaking so the temporal schedule can be used to notify in case the update related to backup did not come in time."

Break it into SIX checkable obligations and report each with a named file:line and a verdict BUILT / PARTIAL / ABSENT / WRONG:
1. Sends into a channel-via-bot, a bot session, or a supergroup topic — and a topic is selectable as a PREDEFINED LOG LEVEL (a level->topic mapping the operator can configure).
2. Premium-aware limits: the message-length and file-size caps actually consulted, and whether premium is detected.
3. Two-section output: brief context+metadata in the message, the long remainder injected into files.
4. Files are BROWSER-RENDERABLE — an exception payload becomes final HTML.
5. Queue-like: sending is queued, not synchronous.
6. **It can notify when something did NOT arrive** — the absence detector, and the temporal-schedule path that fires when a backup update did not come in time.

HOW TO MEASURE:
- `timeout -k 5 30 ls -1 src/Teleframe/Notify/` and read the classes.
- `timeout -k 5 60 grep -rniE "premium|topic|log_level|logLevel|MAX_MESSAGE|4096|forward_limit" src/Teleframe/Notify/ src/Laravel/config/teleframe.php | head -30`
- `timeout -k 5 30 ls -1 tests/Notify/ 2>/dev/null` — count the test files; read `docs/handlers.md` or any notify doc.
- `timeout -k 5 30 grep -rniE "absent|missing|watchdog|heartbeat|did not arrive" src/ docs/ --include='*.php' --include='*.md' | head -20`
- Report what config keys exist for the operator to wire this into a host app.

Return: a six-row table (obligation · file:line · verdict · one line of evidence), then "the single biggest gap in V1.1" in one line. No preamble.

I'll measure the notification/logger core against the six obligations.

Rich implementation. Now reading the specific classes to pin file:line evidence.

Now verifying wiring: config keys, HTML attachment integration, watchdog schedule, and premium probe connection.

Reading the notify config and confirming the exception→HTML path plus watchdog scheduling.

Checking the notify console command registration and the watchdog cron wiring.

Confirming transport coverage and the watchdog→queue emit seam for final line refs.

| # | Obligation | file:line | Verdict | Evidence |
|---|---|---|---|---|
| 1 | Channel/bot-session/supergroup-topic sends; topic = configurable predefined log level | `src/Teleframe/Notify/Topic.php:83` (`topicFor(Level)`), `:69` (`define()` carries chat + `threadId`); `src/Teleframe/Notify/BotApiTransport.php:45`; `src/Teleframe/Notify/UserScopeTransport.php:264,309` (`message_thread_id` → `reply_to`) | **BUILT** | Level→topic registry with per-row `chat` + `thread_id`; Bot API and MTProto user-session transports both carry the forum topic id (MTProto via `reply_to`/`InputReplyTo`, documented at `:64`). |
| 2 | Premium-aware message/file caps actually consulted; premium detected | `src/Teleframe/Notify/CapabilityTable.php:113-121`; `CapabilityCheck.php:29,43,57,75,96`; `NotifyService.php:104` (`premiumStatus()`), `:251` (`checkFile` on real rendered bytes); `PremiumProbe.php:79` | **BUILT** | Nine data-driven rows (text 4096, caption 1024, album 10, bot file 50 MiB, MTProto 2 GiB ×2, rates ×4.5) with `premiumMultiplier`; live probe reads `user.premium` from `users.getFullUser`, TTL-cached, never throws — unknown = not-premium (conservative caps). |
| 3 | Two-section: brief+metadata inline, long remainder into files | `src/Teleframe/Notify/MessageSegmenter.php:56` (`split()`), `:99` (`inlineBrief`), `:134` (`metadataBlock`), `:170` (`needsFile`); `NotifyService.php:128-151` | **BUILT** | Splitter emits inline `text` + `metadata_block`, pushes `exception`/`trace` (and overflow) into an attachment; the full brief is preserved in the file when the inline copy is truncated. |
| 4 | Files browser-renderable; exception payload → final HTML | `src/Teleframe/Notify/HtmlAttachment.php:29` (`text/html`), `:45` (`render()` → writes file), `:83` (`document()` builds standalone HTML with inline CSS at `:225`); wired `src/Laravel/NotifyServiceProvider.php:285,303`; `ExceptionReporter.php:93` | **BUILT** | Self-contained HTML document with Context table, Exception/Trace block, Details sections and embedded stylesheet; `ExceptionReporter` feeds `report()` so an exception reaches Telegram as rendered HTML. |
| 5 | Queue-like, not synchronous | `src/Teleframe/Notify/NotifyService.php:452-482` (`enqueue()`); `AmqpNotificationQueue.php:108`; `src/Laravel/NotifyServiceProvider.php:571` (driver bind); `NotifyCommand.php:61` (`work` action drains) | **BUILT** | Three drivers (`amqp` durable topic-exchange, `laravel` host queue, `sync` fallback, default `auto`), dead-letter queue, retry contract; every send path (`log()`, `report()`, watchdog alerts) terminates in `queue->enqueue()`. |
| 6 | Notify when something did NOT arrive (absence detector + temporal schedule) | `src/Teleframe/Notify/NoShowWatchdog.php:126` (`check()`), `:236` (`emit()` → `enqueue` on `{topic}.missing`); `WatchState.php:35` (durable PSR-16); `src/Laravel/StoreBackupServiceProvider.php:643` (`hourly()` cron), `:310` (`backupWatchSource`) | **BUILT** | Durable last-seen per topic; every send to a watched topic touches the heartbeat; overdue topics raise `WatchAlert` routed to a separate `{topic}.missing` topic at `Level::Alert`. Backup expectation derived from `interval_seconds × watchdog_expect_multiplier` (3600 s floor) and polled hourly — plus the Temporal/Null schedule seam. |

**Operator-wiring config** — `src/Laravel/config/notify.php` (own config file, not `teleframe.php`): `default_chat`, per-level `topics[]` rows (`level`/`chat`/`thread_id`/`throttle_per_hour`), `transport` (bot|user_scope), `user_scope.dialog_limit`, `inline_budget`, `attachment_dir`, `premium`, `premium_probe.{user_id,ttl_seconds}`, `budgets.enforce`, `exceptions.{enabled,level,topic}`, `queue` (auto|amqp|laravel|sync), `queue_connection`/`queue_name`/`queue_fallback`, `amqp.{host,port,vhost,user,password}`. Backup watchdog via `teleframe.store.backup.schedule.{enabled,interval_seconds,watchdog_expect_multiplier}`.

**The single biggest gap in V1.1:** the absence detector's own alert rides the same notify queue and transport as the heartbeat it is watching (`NoShowWatchdog.php:252` → `enqueue`), so when a queue or transport failure is the *cause* of the silence — the exact scenario the operator described — the alert is lost too, falling back only to a local PSR-3 line that nobody outside the host can see.
