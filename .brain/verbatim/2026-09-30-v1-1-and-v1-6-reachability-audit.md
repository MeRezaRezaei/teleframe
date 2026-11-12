You are an L2 measurement agent. Repo root: /home/me/Documents/projects/teleframe (PHP Telegram MTProto + Laravel package). READ-ONLY: you MUST NOT create, edit, or delete ANY file in the repo. Scratch files only under /tmp. Never commit, never push, never touch .env or any real Telegram session string. EVERY command must be wrapped in a real timeout: `timeout -k 5 <secs> <cmd>` (grep 30, artisan 120, one phpunit file 180). Do NOT run `composer verify` or the full phpunit suite — those belong to CI. Bounded targeted runs only. Never ask a question; find and print the answer.

METHOD: falsify, do not confirm. Assume each capability is BROKEN until code plus a real executed run say otherwise. A claim you did not execute is UNVERIFIED and must be labelled that way.

Your surface: measure two of this package's six "Version One" capabilities and report pass/fail/unverified with file:line evidence.

CAPABILITY V1.1 — Notification / logger core. Operator's words (docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-36): notification/logger via bot into a channel/supergroup, DIFFERENT TOPICS AS PREDEFINED LOG LEVELS, queue-shaped sending, "telegram has limits for message length and files" so long content splits into a FILE section plus a MESSAGE context/metadata section, and the injected files must render in a browser like a Laravel exception does (final HTML). Plus enhanced checks for what can be sent, premium vs not (premium removes the limit).

CAPABILITY V1.6 — Bot/user app framework. Operator's words (same file, :68-77): apps responding to updates and/or scheduling Telegram calls, "if i want to connect my ai to read my telegram messages and answer them i should be able to", with data models, database observers, Redis hot reload, and the package handling the Telegram part behind a facade.

THE CLASSIC DEFECT TO HUNT (this repo's ledger says it has happened repeatedly): a path that is fully implemented and looks wired but is UNREACHABLE in any real install. Specifically check: is every production code path actually reachable from a shipped config key / container binding / service provider, or does it dead-end? A previous cycle found `UserScopeTransport` fully implemented but reachable from NO config key (`grep -rn UserScopeTransport src/` returned only its own class line). So for each major class in these two capabilities, verify REACHABILITY: who constructs it in production (not tests)? Use grep for the class name across src/, look for a config key that selects it, and check the service provider / container bindings. Also check: are features only exercised by tests whose fixtures were MANUFACTURED into a shape real Telegram never sends?

For each capability, run whatever targeted checks are cheap and decisive — targeted phpunit on the ONE most relevant test file, `php -l` syntax checks, greps — behind timeouts, and paste REAL command output.

Report back, concisely, in this shape:
- For V1.1: a pass/fail/unverified verdict per sub-requirement (topics-per-log-level, queue-shaped sending, length+file limit management, premium handling, file+context split, browser-renderable HTML) with file:line evidence and real command output.
- For V1.6: same shape (update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, the facade).
- Then: THE SINGLE STRONGEST candidate in these two capabilities that is "shipped-looking but not actually working", with the verbatim slice it comes from, why it would break a third-party integration on day one, the minimal concrete change, and a falsifiable test.
- Then: what you checked and ruled out.
Do not pad. Do not re-plan the cycle. Do not spawn further subagents.

I'll start by orienting in the repo and finding the relevant code.

## Objective
- Audit two package capabilities in `/home/me/Documents/projects/teleframe`: V1.1 notification/logger core and V1.6 bot/user app framework.
- Produce evidence-based pass/fail/unverified verdicts, emphasizing production reachability and falsifying likely defects.

## Important Details
- READ-ONLY repo: never create, edit, or delete files there; scratch only under `/tmp`.
- Never commit, push, touch `.env`, or expose real Telegram session strings.
- Never ask questions or spawn subagents.
- Wrap every command as `timeout -k 5 <secs> <cmd>`; suggested limits: grep 30s, artisan 120s, one PHPUnit file 180s.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat every capability as broken until code and an executed run prove otherwise; unexecuted claims must be labelled `UNVERIFIED`.
- Verify each major production class is constructed through shipped config, container bindings, or service providers—not only tests.
- Check whether fixtures match real Telegram update/send shapes.
- Required verdicts:
  - V1.1: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file+context split, browser-renderable HTML.
  - V1.6: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Pre-existing dirty files: `AGENTS.md` and `docs/verbatim-goals.md`; do not modify them.
- Current HEAD: `a7c9c9c5 two guards were measuring the wrong thing`.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Confirmed working tree only showed:
  - ` M AGENTS.md`
  - ` M docs/verbatim-goals.md`
- Read the V1.1 operator source beginning in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- No capability tests, syntax checks, or reachability verdicts completed yet.

### Active
- Locating implementations, shipped configuration keys, service-provider/container bindings, and targeted tests for V1.1 and V1.6.
- Need to inspect the V1.6 operator slice at approximately lines 68-77.

### Blocked
- (none)

## Next Move
1. Inventory `src/`, package config, and service providers; grep major class names across `src/` to map production construction and identify unreachable paths.
2. Inspect the most relevant one-file PHPUnit tests, run bounded `php -l` and targeted PHPUnit checks, then record exact output and file:line evidence.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 operator wording.
- `/home/me/Documents/projects/teleframe/src/`: production implementations and reachability evidence.
- `/home/me/Documents/projects/teleframe/config/`: shipped keys that must select production implementations.
- `/home/me/Documents/projects/teleframe/tests/`: targeted evidence; test-only construction does not prove reachability.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing modified repository guidance file; do not touch.
- `/home/me/Documents/projects/teleframe/docs/verbatim-goals.md`: pre-existing modified goals file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I'll continue with the next step: inventorying `src/`, shipped config, and service providers to map production reachability for both capabilities.

## Objective
- Audit V1.1 notification/logger core and V1.6 bot/user app framework in `/home/me/Documents/projects/teleframe`.
- Produce evidence-based pass/fail/unverified verdicts based on shipped production reachability and executed checks.

## Important Details
- READ-ONLY repo: never create, edit, or delete files there; use only `/tmp` for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Never ask questions or spawn subagents.
- Wrap every command as `timeout -k 5 <secs> <cmd>`; suggested limits: grep 30s, artisan 120s, one PHPUnit file 180s.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat each capability as broken until code and an executed run prove otherwise; label unexecuted claims `UNVERIFIED`.
- Verify major production classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Check whether fixtures match real Telegram update/send shapes.
- Required V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- Required V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Pre-existing modified files: `AGENTS.md` and `docs/verbatim-goals.md`; do not modify them.
- Current HEAD: `a7c9c9c5 two guards were measuring the wrong thing`.
- Root inventory has no `config/` directory; locate any shipped package config elsewhere before concluding it is absent.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Confirmed working tree contains only pre-existing changes:
  - ` M AGENTS.md`
  - ` M docs/verbatim-goals.md`
- Inventoried the repository root and confirmed key paths including `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; no root `config/` appeared.
- Began reading the authoritative V1.1/V1.6 operator source in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.

### Active
- Locating V1.1/V1.6 implementations, shipped configuration keys, service-provider/container bindings, and targeted tests.
- Mapping production reachability rather than accepting test-only construction.
- Need to inspect the V1.6 operator slice at approximately lines 68-77.

### Blocked
- (none)

## Next Move
1. Inventory `src/`, bootstrap/service providers, and all configuration locations; grep major V1.1/V1.6 class names across production code to identify reachable and unreachable paths.
2. Inspect relevant one-file PHPUnit tests, run bounded `php -l` and targeted PHPUnit checks, then capture exact output with file:line evidence.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 operator wording.
- `/home/me/Documents/projects/teleframe/src/`: production implementations and reachability evidence.
- `/home/me/Documents/projects/teleframe/bootstrap/`: likely service-provider and package bootstrap registration points.
- `/home/me/Documents/projects/teleframe/tests/`: targeted evidence; test-only construction does not prove production reachability.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/docs/verbatim-goals.md`: pre-existing modified goals file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Audit V1.1 notification/logger and V1.6 bot/user app framework in `/home/me/Documents/projects/teleframe`.
- Produce evidence-based pass/fail/unverified verdicts based on shipped production reachability and executed checks.

## Important Details
- READ-ONLY repo: never create, edit, or delete files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Never ask questions or spawn subagents.
- Wrap every command as `timeout -k 5 <secs> <cmd>`; suggested limits: grep 30s, artisan 120s, one PHPUnit file 180s.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat each capability as broken until code and an executed run prove otherwise; label unexecuted claims `UNVERIFIED`.
- Verify major production classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Check whether fixtures match real Telegram update/send shapes.
- Required V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- Required V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Pre-existing modified files: `AGENTS.md` and `docs/verbatim-goals.md`; do not modify them.
- Current HEAD: `a7c9c9c5 two guards were measuring the wrong thing`.
- No root `config/` directory has appeared; locate package configuration elsewhere before concluding it is absent.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Confirmed working tree contains only pre-existing changes:
  - ` M AGENTS.md`
  - ` M docs/verbatim-goals.md`
- Inventoried the root and confirmed `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; no root `config/` appeared.
- Read the V1.6 operator slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`; it requires general MTProto user/bot Telegram activity, Telegram Passport login, update-triggered apps, scheduled calls, database-backed behavior, Redis hot reload, and a simple facade.
- Inventoried major production areas under `src/Teleframe/`, including `AccountLifecycle`, `App`, `BotMap`, `DataCore`, `Handler`, `Passport`, `Realtime`, and `Vault`.
- Inventoried `src/Core/Services/UserAccountScope.php` and Laravel services including `EventDispatcherSink.php`, `RelayFactory.php`, `TeleframeAuthService.php`, `TeleframeClient.php`, and `UpdatePollerService.php`.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.

### Active
- Locating V1.1/V1.6 implementations, shipped configuration keys, service-provider/container bindings, and targeted tests.
- Mapping production reachability rather than accepting test-only construction.
- Determining where package configuration lives despite the absent root `config/` directory.

### Blocked
- (none)

## Next Move
1. Grep major V1.1/V1.6 class names and configuration keys across `src/`, `bootstrap/`, and all configuration locations; trace provider/container construction paths.
2. Inspect relevant one-file PHPUnit tests, run bounded `php -l` and targeted PHPUnit checks, and capture exact output with file:line evidence.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 operator wording.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: major framework implementations.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel integration, auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/bootstrap/`: likely service-provider and package registration points.
- `/home/me/Documents/projects/teleframe/tests/`: targeted evidence; test-only construction does not prove production reachability.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/docs/verbatim-goals.md`: pre-existing modified goals file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Audit V1.1 notification/logger and V1.6 bot/user app framework in `/home/me/Documents/projects/teleframe`.
- Produce evidence-based pass/fail/unverified verdicts based on shipped production reachability and executed checks.

## Important Details
- READ-ONLY repo: never create, edit, or delete files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Never ask questions or spawn subagents.
- Wrap every command as `timeout -k 5 <secs> <cmd>`; suggested limits: grep 30s, artisan 120s, one PHPUnit file 180s.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat each capability as broken until code and an executed run prove otherwise; label unexecuted claims `UNVERIFIED`.
- Verify major production classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Check whether fixtures match real Telegram update/send shapes.
- Required V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- Required V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Pre-existing modified files are `AGENTS.md` and `docs/verbatim-goals.md`; do not modify them.
- Current HEAD: `a7c9c9c5 two guards were measuring the wrong thing`.
- No root `config/` directory appeared, but package configuration may live elsewhere; do not conclude it is absent until all configuration locations are checked.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Confirmed working tree contains only pre-existing changes:
  - ` M AGENTS.md`
  - ` M docs/verbatim-goals.md`
- Inventoried the root and confirmed `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; no root `config/` appeared.
- Read the V1.6 operator slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`; it requires general MTProto user/bot Telegram activity, Telegram Passport login, update-triggered apps, scheduled calls, database-backed behavior, Redis hot reload, and a simple facade.
- Inventoried `src/Teleframe/`: `AccountLifecycle`, `App`, `Backfill`, `Backup`, `BotMap`, `Bus`, `Control`, `Daemon`, `DataCore`, `Handler`, `Identity`, `Ingest`, `Message`, `Mirror`, `Notify`, `Passport`, `Realtime`, `Repositories`, `Stage`, `Store`, `Supervisor`, `Testing`, `Vault`, `Teleclient.php`, and `Teleframe.php`.
- Inventoried `src/Teleframe/App/`: `AppCall.php`, `AppCallSpec.php`, `AppDefinition.php`, `AppException.php`, `AppMode.php`, `AppRegistry.php`, `AppResponder.php`, `AppRuntime.php`, `AppSupport.php`, `AppTransportResolver.php`, and `AppTrigger.php`.
- Inventoried `src/Teleframe/DataCore/`: `Declaration`, `Declarations`, `Indication`, and `Obligation`.
- Inventoried `src/Teleframe/Passport/`, including `PassportAnonymousLoginService.php`, `PassportLoginService.php`, `PassportPayload.php`, `PassportProfile.php`, `PassportWireContract.php`, `PassportWireLogin.php`, nonce registries, identity resolvers, binding writers, and authorization import/export services.
- Inventoried `src/Core/Services/UserAccountScope.php` and Laravel services including `EventDispatcherSink.php`, `RelayFactory.php`, `TeleframeAuthService.php`, `TeleframeClient.php`, and `UpdatePollerService.php`.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.

### Active
- Locating V1.1/V1.6 implementations, shipped configuration keys, service-provider/container bindings, and targeted tests.
- Tracing production construction paths for notification, logger, app framework, Passport, Telegram calls, data models, observers, Redis reload, and facade capabilities.
- Determining where package configuration lives despite the absent root `config/` directory.

### Blocked
- (none)

## Next Move
1. Grep V1.1/V1.6 class names and configuration keys across `src/`, `bootstrap/`, `composer.json`, and all configuration locations; trace provider/container construction.
2. Inspect targeted tests, run bounded `php -l` and one-file PHPUnit checks, and capture exact output with file:line evidence.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 operator wording.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: declaration and behavior model areas.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: likely V1.1 notification implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel integration, auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/bootstrap/`: likely service-provider and package registration points.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery and autoload metadata.
- `/home/me/Documents/projects/teleframe/tests/`: targeted evidence; test-only construction does not prove production reachability.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/docs/verbatim-goals.md`: pre-existing modified goals file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Audit V1.1 notification/logger and V1.6 bot/user app framework in `/home/me/Documents/projects/teleframe`.
- Produce evidence-based pass/fail/unverified verdicts based on shipped production reachability and executed checks.

## Important Details
- READ-ONLY repo: never create, edit, or delete files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Never ask questions or spawn subagents.
- Wrap every command as `timeout -k 5 <secs> <cmd>`; suggested limits: grep 30s, artisan 120s, one PHPUnit file 180s.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat each capability as broken until code and an executed run prove otherwise; label unexecuted claims `UNVERIFIED`.
- Verify major production classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Check whether fixtures match real Telegram update/send shapes.
- Required V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- Required V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Pre-existing modified files are `AGENTS.md` and `docs/verbatim-goals.md`; do not modify them.
- Current HEAD: `a7c9c9c5 two guards were measuring the wrong thing`.
- No root `config/` directory is visible, but package configuration may live elsewhere.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Confirmed working tree contains only pre-existing changes:
  - ` M AGENTS.md`
  - ` M docs/verbatim-goals.md`
- Inventoried the root: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; no root `config/`.
- Read the V1.6 operator slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`; it requires general MTProto user/bot Telegram activity, Telegram Passport login, update-triggered apps, scheduled calls, database-backed behavior, Redis hot reload, and a simple facade.
- Inventoried `src/Teleframe/`, including `App`, `DataCore`, `Passport`, `Notify`, and Laravel integration areas.
- Inventoried `src/Teleframe/App/`: `AppCall.php`, `AppCallSpec.php`, `AppDefinition.php`, `AppException.php`, `AppMode.php`, `AppRegistry.php`, `AppResponder.php`, `AppRuntime.php`, `AppSupport.php`, `AppTransportResolver.php`, and `AppTrigger.php`.
- Inventoried `src/Teleframe/DataCore/`: `Declaration`, `Declarations`, `Indication`, and `Obligation`.
- Inventoried `src/Teleframe/Passport/`, including login, payload/profile, wire-contract/login, nonce, identity resolver, binding writer, and authorization import/export services.
- Inventoried `src/Core/Services/UserAccountScope.php` and Laravel services including `EventDispatcherSink.php`, `RelayFactory.php`, `TeleframeAuthService.php`, `TeleframeClient.php`, and `UpdatePollerService.php`.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed `bootstrap/` currently contains only `bootstrap/cache/`; no provider files appeared there.
- Confirmed `src/Teleframe/Notify/` contains substantial V1.1 implementation classes, including `AmqpNotificationQueue.php`, `NotificationJob.php`, `NotificationQueueContract.php`, `NotificationSender.php`, `NotifyService.php`, attachment/segmenter classes, premium handling, rate limiting, and transport classes.
- Attempted `grep` against nonexistent `src/Laravel/TeleframeServiceProvider.php`; exact error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`.
- Confirmed `composer.json` package discovery references:
  - `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider`
  - `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`
- Confirmed `composer.json` documents `ext-amqp` as required by the `tstore` and `notify` RabbitMQ queue drivers.

### Active
- Locating the actual Laravel provider and package configuration paths.
- Tracing V1.1/V1.6 implementations through shipped configuration, service providers, and container bindings.
- Verifying production construction paths for notification, logger, app framework, Passport, Telegram calls, data models, observers, Redis reload, and facade capabilities.
- Identifying targeted tests and real Telegram-shaped fixtures.
- Determining whether notification queue/premium/rate-limit behavior is production-reachable.

### Blocked
- (none)

## Next Move
1. Locate `NotifyServiceProvider.php` and other package providers with bounded `find`/`grep`, then trace their container bindings and configuration sources across `src/`, `bootstrap/`, `composer.json`, and tests.
2. Inspect targeted V1.1/V1.6 tests, run bounded `php -l` and one-file PHPUnit checks, and capture exact output with file:line evidence.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 operator wording.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: declaration and behavior model area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: V1.1 notification implementation classes.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/bootstrap/`: contains only `cache/`; no visible shipped provider files.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/tests/`: targeted evidence; test-only construction does not prove production reachability.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/docs/verbatim-goals.md`: pre-existing modified goals file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue a read-only audit of V1.1 notification/logger and V1.6 bot/user app framework in `/home/me/Documents/projects/teleframe`.
- Issue evidence-based pass/fail/unverified verdicts based on shipped production reachability and executed targeted checks.

## Important Details
- User directive: continue when next steps are clear; ask clarification only if progress is uncertain.
- Repository is strictly read-only: never create, edit, or delete files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Never spawn subagents.
- Wrap every command as `timeout -k 5 <secs> <cmd>`; suggested limits: grep 30s, artisan 120s, one PHPUnit file 180s.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat each capability as broken until code and an executed run prove otherwise; mark unexecuted claims `UNVERIFIED`.
- Verify major classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Check whether fixtures match real Telegram update/send shapes.
- Required V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- Required V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Pre-existing modified files are `AGENTS.md` and `docs/verbatim-goals.md`; do not modify them.
- Current HEAD: `a7c9c9c5 two guards were measuring the wrong thing`.
- No root `config/` directory is visible, but package configuration lives under `src/Laravel/config/`.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Confirmed working tree contains only pre-existing changes:
  - ` M AGENTS.md`
  - ` M docs/verbatim-goals.md`
- Inventoried root areas: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; no root `config/`.
- Read the authoritative V1.1/V1.6 slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- Inventoried implementation areas for `App`, `DataCore`, `Passport`, `Notify`, account scoping, and Laravel auth/relay/client/update-poller services.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed `bootstrap/` currently contains only `bootstrap/cache/`.
- Confirmed substantial V1.1 implementation under `src/Teleframe/Notify/`, including AMQP queue, notification job/sender/service, segmentation, attachments, premium handling, rate limiting, and transports.
- Confirmed `composer.json` package discovery references:
  - `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider`
  - `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`
- Confirmed `composer.json` requires `ext-amqp` for `tstore` and `notify` RabbitMQ queue drivers.
- Located shipped providers:
  - `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`
- Located package configs:
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`
- Resolved the earlier stale-path error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`; the actual path is `src/Laravel/Providers/TeleframeServiceProvider.php`.
- Identified targeted V1.1 tests, including:
  - `/home/me/Documents/projects/teleframe/tests/Notify/NotifyServiceProviderTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/NotifyPremiumProbeWiringTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/NotifyBareInstallTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/OfflineNotifyDoesNotDestroyArtefactTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/PendingNotifyNotifyServiceTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/NotifyCapabilityGuardrailTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/NotifyTargetAndIdempotencyTest.php`
- Identified targeted V1.6 tests under `tests/App/`, `tests/Identity/`, and `tests/Passport/`, including runtime, schedule, facade, reachability, Passport login/profile, and Telegram facade contract coverage.

### Active
- Reading the located providers and configuration files to trace production bindings and merge/load paths.
- Tracing notification queue, topic routing, premium/rate-limit, attachment, HTML, and logger construction beyond test-only wiring.
- Tracing app runtime, update responder, scheduler, Telegram transport, Redis reload, facade, DataCore persistence, and DB observer production reachability.
- Comparing targeted test fixtures with real Telegram update and send shapes.
- Selecting and executing bounded `php -l` and one-file PHPUnit checks while capturing exact output.

### Blocked
- (none)

## Next Move
1. Read `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`, `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`, and the other located providers plus `src/Laravel/config/*.php`; trace config sources, bindings, facades, boot paths, and production constructors.
2. Inspect the strongest targeted tests, then run bounded `timeout -k 5 30 php -l <file>` checks and selected `timeout -k 5 180 vendor/bin/phpunit <single-file>` checks; capture exact output and file:line evidence for final verdicts.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 requirements.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: central shipped provider and likely production registration path.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: V1.1 bindings, configuration loading, and facade wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`: Passport production bindings.
- `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`: application-level registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`: supervisor/runtime registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`: store-backup registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: notification defaults and transport/queue configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`: core package configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`: Passport configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`: application configuration source.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`: store backup configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: notification implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: data model and behavior declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/tests/Notify/`: targeted notification and production-wiring evidence.
- `/home/me/Documents/projects/teleframe/tests/App/`: targeted app framework evidence.
- `/home/me/Documents/projects/teleframe/tests/Passport/`: targeted Passport evidence.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, provider, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/docs/verbatim-goals.md`: pre-existing modified goals file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue a strictly read-only audit of V1.1 notification/logger and V1.6 bot/user app framework production reachability in `/home/me/Documents/projects/teleframe`.
- Issue evidence-based pass/fail/unverified verdicts using shipped wiring and executed targeted checks.

## Important Details
- Continue when next steps are clear; ask clarification only if progress is uncertain.
- Never create, edit, or delete repository files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Never spawn subagents.
- Wrap every command as `timeout -k 5 <secs> <cmd>`: grep 30s, artisan 120s, one PHPUnit file 180s.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat capabilities as broken until code plus an executed run prove otherwise; mark unexecuted claims `UNVERIFIED`.
- Verify major classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Compare fixtures against real Telegram update/send shapes.
- V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Pre-existing modified files are `AGENTS.md` and `docs/verbatim-goals.md`; do not modify them.
- Current HEAD: `a7c9c9c5 two guards were measuring the wrong thing`.
- No root `config/` directory is visible; package configuration lives under `src/Laravel/config/`.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Confirmed working tree contains only pre-existing changes:
  - ` M AGENTS.md`
  - ` M docs/verbatim-goals.md`
- Inventoried root areas: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; `bootstrap/` contains only `bootstrap/cache/`.
- Read the authoritative V1.1/V1.6 slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- Inventoried implementation areas for `App`, `DataCore`, `Passport`, `Notify`, account scoping, and Laravel auth/relay/client/update-poller services.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed substantial V1.1 implementation under `src/Teleframe/Notify/`, including AMQP queue, notification job/sender/service, segmentation, attachments, premium handling, rate limiting, and transports.
- Confirmed `composer.json` package discovery references:
  - `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider`
  - `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`
- Confirmed `composer.json` requires `ext-amqp` for `tstore` and `notify` RabbitMQ queue drivers.
- Located shipped providers:
  - `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`
- Located package configs:
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`
- Resolved stale-path error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`; actual path is `src/Laravel/Providers/TeleframeServiceProvider.php`.
- Began reading `src/Laravel/Providers/TeleframeServiceProvider.php` and `src/Laravel/NotifyServiceProvider.php`; returned content was truncated before full wiring analysis.
- Identified targeted V1.1 tests:
  - `/home/me/Documents/projects/teleframe/tests/Notify/NotifyServiceProviderTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/NotifyPremiumProbeWiringTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/NotifyBareInstallTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/OfflineNotifyDoesNotDestroyArtefactTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/PendingNotifyNotifyServiceTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/NotifyCapabilityGuardrailTest.php`
  - `/home/me/Documents/projects/teleframe/tests/Notify/NotifyTargetAndIdempotencyTest.php`
- Identified targeted V1.6 tests under `tests/App/`, `tests/Identity/`, and `tests/Passport/`, covering runtime, schedule, facade, reachability, Passport login/profile, and Telegram facade contracts.

### Active
- Reading the located providers and configuration files to trace production bindings, config merge/load paths, facade registration, and constructors.
- Tracing notification queue, topic routing, premium/rate-limit, attachment, HTML, and logger construction beyond test-only wiring.
- Tracing app runtime, update responder, scheduler, Telegram transport, Redis reload, facade, DataCore persistence, and DB observer production reachability.
- Comparing targeted fixtures with real Telegram update and send shapes.
- Selecting bounded `php -l` and one-file PHPUnit checks while capturing exact output.

### Blocked
- (none)

## Next Move
1. Finish reading `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`, `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`, the remaining providers, and `src/Laravel/config/*.php`; record config sources, bindings, facades, boot paths, and production constructors with file:line evidence.
2. Inspect the strongest targeted tests, then run bounded `timeout -k 5 30 php -l <file>` checks and selected `timeout -k 5 180 vendor/bin/phpunit <single-file>` checks, capturing exact output.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 requirements.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: central shipped provider and production registration path.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: V1.1 bindings, configuration loading, and facade wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`: Passport production bindings.
- `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`: application-level registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`: supervisor/runtime registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`: store-backup registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: notification defaults and transport/queue configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`: core package configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`: Passport configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`: application configuration source.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`: store backup configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: notification implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: data model and behavior declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/tests/Notify/`: targeted notification and production-wiring evidence.
- `/home/me/Documents/projects/teleframe/tests/App/`: targeted app framework evidence.
- `/home/me/Documents/projects/teleframe/tests/Passport/`: targeted Passport evidence.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, provider, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/docs/verbatim-goals.md`: pre-existing modified goals file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue a strictly read-only production-reachability audit of V1.1 notification/logger and V1.6 bot/user app framework features in `/home/me/Documents/projects/teleframe`.
- Issue evidence-based pass/fail/unverified verdicts from shipped wiring and executed targeted checks.

## Important Details
- Never create, edit, or delete repository files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Never spawn subagents.
- Wrap every command as `timeout -k 5 <secs> <cmd>`: grep 30s, Artisan 120s, one PHPUnit file 180s.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat capabilities as broken until code plus an executed run prove otherwise; mark unexecuted claims `UNVERIFIED`.
- Verify major classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Compare fixtures against real Telegram update/send shapes.
- V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Pre-existing modified files are `AGENTS.md` and `docs/verbatim-goals.md`; do not modify them.
- Current HEAD: `a7c9c9c5 two guards were measuring the wrong thing`.
- No root `config/` directory is visible; package configuration lives under `src/Laravel/config/`.
- `composer.json` discovers `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider` and facade `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`.
- `composer.json` requires `ext-amqp` for `tstore` and `notify` RabbitMQ queue drivers.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Confirmed working tree contains only pre-existing changes:
  - ` M AGENTS.md`
  - ` M docs/verbatim-goals.md`
- Inventoried root areas: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; `bootstrap/` contains only `bootstrap/cache/`.
- Read the authoritative V1.1/V1.6 slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- Inventoried implementation areas for `App`, `DataCore`, `Passport`, `Notify`, account scoping, and Laravel auth/relay/client/update-poller services.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed substantial V1.1 implementation under `src/Teleframe/Notify/`, including AMQP queue, notification job/sender/service, segmentation, attachments, premium handling, rate limiting, and transports.
- Located shipped providers:
  - `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`
- Located package configs:
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`
- Resolved stale-path error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`; actual path is `src/Laravel/Providers/TeleframeServiceProvider.php`.
- Located targeted V1.1 tests under `tests/Notify/`, including:
  - `NotifyServiceProviderTest.php`
  - `NotifyPremiumProbeWiringTest.php`
  - `NotifyBareInstallTest.php`
  - `OfflineNotifyDoesNotDestroyArtefactTest.php`
  - `PendingNotifyNotifyServiceTest.php`
  - `NotifyCapabilityGuardrailTest.php`
  - `NotifyTargetAndIdempotencyTest.php`
- Located targeted V1.6 tests under `tests/App/`, `tests/Identity/`, and `tests/Passport/`, covering runtime, schedule, facade, reachability, Passport login/profile, and Telegram facade contracts.

### Active
- Reading `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php` and `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`; initial reads were truncated before complete wiring analysis.
- Reading remaining providers and `src/Laravel/config/*.php` to trace config merge/load paths, facade registration, production bindings, and constructors.
- Tracing notification queue, topic routing, premium/rate-limit, attachment, HTML, and logger construction beyond test-only wiring.
- Tracing app runtime, update responder, scheduler, Telegram transport, Redis reload, facade, DataCore persistence, and DB observer production reachability.
- Comparing targeted fixtures with real Telegram update and send shapes.
- Selecting bounded `php -l` and one-file PHPUnit checks while capturing exact output.

### Blocked
- (none)

## Next Move
1. Finish reading the full provider and configuration files; record config sources, bindings, facades, boot paths, and production constructors with file:line evidence.
2. Inspect the strongest targeted tests, then run bounded `timeout -k 5 30 php -l <file>` and selected `timeout -k 5 180 vendor/bin/phpunit <single-file>` checks, capturing exact output.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 requirements.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: central shipped provider and production registration path.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: V1.1 bindings, configuration loading, and facade wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`: Passport production bindings.
- `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`: application-level registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`: supervisor/runtime registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`: store-backup registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: notification defaults and transport/queue configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`: core package configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`: Passport configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`: application configuration source.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`: store backup configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: notification implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: data model and behavior declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/tests/Notify/`: targeted notification and production-wiring evidence.
- `/home/me/Documents/projects/teleframe/tests/App/`: targeted app framework evidence.
- `/home/me/Documents/projects/teleframe/tests/Passport/`: targeted Passport evidence.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, provider, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/docs/verbatim-goals.md`: pre-existing modified goals file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue a strictly read-only production-reachability audit of V1.1 notification/logger and V1.6 bot/user app framework features in `/home/me/Documents/projects/teleframe`.
- Issue evidence-based pass/fail/unverified verdicts from shipped wiring and executed targeted checks.

## Important Details
- Never create, edit, or delete repository files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Do not spawn subagents; this task-specific constraint overrides the general parallel-subagent doctrine.
- Wrap every command as `timeout -k 5 <secs> <cmd>`: grep 30s, Artisan 120s, one PHPUnit file 180s.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat capabilities as broken until code plus an executed run prove otherwise; mark unexecuted claims `UNVERIFIED`.
- Verify major classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Compare fixtures against real Telegram update/send shapes.
- V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Pre-existing modified files are `AGENTS.md` and `docs/verbatim-goals.md`; do not modify them.
- Current HEAD: `a7c9c9c5 two guards were measuring the wrong thing`.
- No root `config/` directory is visible; package configuration lives under `src/Laravel/config/`.
- `composer.json` discovers `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider` and facade `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`.
- `composer.json` requires `ext-amqp` for `tstore` and `notify` RabbitMQ queue drivers.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Confirmed working tree contains only pre-existing changes:
  - ` M AGENTS.md`
  - ` M docs/verbatim-goals.md`
- Inventoried root areas: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; `bootstrap/` contains only `bootstrap/cache/`.
- Read the authoritative V1.1/V1.6 slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- Inventoried implementation areas for `App`, `DataCore`, `Passport`, `Notify`, account scoping, and Laravel auth/relay/client/update-poller services.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed substantial V1.1 implementation under `src/Teleframe/Notify/`, including AMQP queue, notification job/sender/service, segmentation, attachments, premium handling, rate limiting, and transports.
- Located shipped providers:
  - `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`
- Located package configs:
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`
- Resolved stale-path error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`; actual path is `src/Laravel/Providers/TeleframeServiceProvider.php`.
- Located targeted V1.1 tests under `tests/Notify/`, including:
  - `NotifyServiceProviderTest.php`
  - `NotifyPremiumProbeWiringTest.php`
  - `NotifyBareInstallTest.php`
  - `OfflineNotifyDoesNotDestroyArtefactTest.php`
  - `PendingNotifyNotifyServiceTest.php`
  - `NotifyCapabilityGuardrailTest.php`
  - `NotifyTargetAndIdempotencyTest.php`
- Located targeted V1.6 tests under `tests/App/`, `tests/Identity/`, and `tests/Passport/`, covering runtime, schedule, facade, reachability, Passport login/profile, and Telegram facade contracts.
- Began direct reads of `src/Laravel/Providers/TeleframeServiceProvider.php` and `src/Laravel/NotifyServiceProvider.php`; both initial outputs were truncated before complete wiring analysis.

### Active
- Finishing provider and `src/Laravel/config/*.php` reads to trace config merge/load paths, facade registration, boot paths, production bindings, and constructors with file:line evidence.
- Tracing V1.1 notification queue, topic routing, premium/rate-limit, attachment, HTML, and logger construction beyond test-only wiring.
- Tracing V1.6 app runtime, update responder, scheduler, Telegram transport, Redis reload, facade, DataCore persistence, and DB observer production reachability.
- Comparing targeted fixtures with real Telegram update and send shapes.
- Selecting bounded `php -l` and single-file PHPUnit checks while capturing exact output.

### Blocked
- (none)

## Next Move
1. Finish full reads of the providers and configuration files; record config sources, bindings, facades, boot paths, and production constructors with file:line evidence.
2. Inspect the strongest targeted tests, then run bounded `timeout -k 5 30 php -l <file>` and selected `timeout -k 5 180 vendor/bin/phpunit <single-file>` checks, capturing exact output.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 requirements.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: central shipped provider and production registration path.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: V1.1 bindings, configuration loading, and facade wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`: Passport production bindings.
- `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`: application-level registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`: supervisor/runtime registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`: store-backup registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: notification defaults and transport/queue configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`: core package configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`: Passport configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`: application configuration source.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`: store backup configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: notification implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: data model and behavior declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/tests/Notify/`: targeted notification and production-wiring evidence.
- `/home/me/Documents/projects/teleframe/tests/App/`: targeted app framework evidence.
- `/home/me/Documents/projects/teleframe/tests/Passport/`: targeted Passport evidence.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, provider, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/docs/verbatim-goals.md`: pre-existing modified goals file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing with the active audit. Reading the providers and configs in full.

## Objective
- Continue a strictly read-only production-reachability audit of V1.1 notification/logger and V1.6 bot/user app framework features in `/home/me/Documents/projects/teleframe`.
- Issue evidence-based pass/fail/unverified verdicts from shipped wiring and executed targeted checks.

## Important Details
- Never create, edit, or delete repository files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Do not spawn subagents; this task-specific constraint overrides the general parallel-subagent doctrine.
- Wrap every command as `timeout -k 5 <secs> <cmd>`: grep 30s, Artisan 120s, one PHPUnit file 180s.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat capabilities as broken until code plus an executed run prove otherwise; mark unexecuted claims `UNVERIFIED`.
- Verify major classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Compare fixtures against real Telegram update/send shapes.
- V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Pre-existing modified files are `AGENTS.md` and `docs/verbatim-goals.md`; do not modify them.
- Current HEAD: `a7c9c9c5 two guards were measuring the wrong thing`.
- No root `config/` directory is visible; package configuration lives under `src/Laravel/config/`.
- `composer.json` discovers `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider` and facade `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`.
- `composer.json` requires `ext-amqp` for `tstore` and `notify` RabbitMQ queue drivers.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Confirmed working tree contains only pre-existing changes:
  - ` M AGENTS.md`
  - ` M docs/verbatim-goals.md`
- Inventoried root areas: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; `bootstrap/` contains only `bootstrap/cache/`.
- Read the authoritative V1.1/V1.6 slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- Inventoried implementation areas for `App`, `DataCore`, `Passport`, `Notify`, account scoping, and Laravel auth/relay/client/update-poller services.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed substantial V1.1 implementation under `src/Teleframe/Notify/`, including AMQP queue, notification job/sender/service, segmentation, attachments, premium handling, rate limiting, and transports.
- Located shipped providers:
  - `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`
- Located package configs:
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`
- Resolved stale-path error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`; actual path is `src/Laravel/Providers/TeleframeServiceProvider.php`.
- Located targeted V1.1 tests under `tests/Notify/`, including:
  - `NotifyServiceProviderTest.php`
  - `NotifyPremiumProbeWiringTest.php`
  - `NotifyBareInstallTest.php`
  - `OfflineNotifyDoesNotDestroyArtefactTest.php`
  - `PendingNotifyNotifyServiceTest.php`
  - `NotifyCapabilityGuardrailTest.php`
  - `NotifyTargetAndIdempotencyTest.php`
- Located targeted V1.6 tests under `tests/App/`, `tests/Identity/`, and `tests/Passport/`, covering runtime, schedule, facade, reachability, Passport login/profile, and Telegram facade contracts.
- Began direct provider/config reads; all three returned outputs were truncated before full wiring analysis:
  - `src/Laravel/Providers/TeleframeServiceProvider.php` only reached approximately line 38.
  - `src/Laravel/NotifyServiceProvider.php` only reached approximately line 38.
  - `src/Laravel/config/notify.php` only reached approximately line 38.
- Captured preliminary `notify.php` evidence:
  - Lines 5–10 say `NotifyServiceProvider` merges the file under `teleframe.notify`, hosts may publish overrides, and the facade resolves `teleclient.notify.service`.
  - Lines 12–15 describe eight PSR-3 levels mapped to forum topic `message_thread_id` values, merged over `TopicRegistry::defaults()`.
  - Line 26 defines `default_chat` from `TELEFRAME_NOTIFY_CHAT`; comments say an empty target remains constructible/callable and transport sends throw rather than silently dropping.
  - Lines 30–38 begin transport documentation for Bot API versus user-scoped delivery; this is configuration commentary, not yet independently verified wiring.

### Active
- Finishing chunked/line-ranged reads of both providers and all package configs to trace config merge/load paths, facade registration, boot paths, production bindings, and constructors with file:line evidence.
- Reading `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`; it was planned in the latest read batch but no result is present yet.
- Tracing V1.1 notification queue, topic routing, premium/rate-limit, attachment, HTML, and logger construction beyond test-only wiring.
- Tracing V1.6 app runtime, update responder, scheduler, Telegram transport, Redis reload, facade, DataCore persistence, and DB observer production reachability.
- Comparing targeted fixtures with real Telegram update and send shapes.
- Selecting bounded `php -l` and single-file PHPUnit checks while capturing exact output; no bounded checks have yet been recorded.

### Blocked
- (none)

## Next Move
1. Read the providers and config files in bounded line ranges, then record exact config sources, bindings, facades, boot paths, and production constructors.
2. Inspect the strongest targeted tests, then run bounded `timeout -k 5 30 php -l <file>` and selected `timeout -k 5 180 vendor/bin/phpunit <single-file>` checks, capturing exact output.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 requirements.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: central shipped provider and production registration path.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: V1.1 bindings, configuration loading, and facade wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`: Passport production bindings.
- `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`: application-level registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`: supervisor/runtime registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`: store-backup registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: notification defaults and transport/queue configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`: core package configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`: Passport configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`: application configuration source.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`: store backup configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: notification implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: data model and behavior declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/tests/Notify/`: targeted notification and production-wiring evidence.
- `/home/me/Documents/projects/teleframe/tests/App/`: targeted app framework evidence.
- `/home/me/Documents/projects/teleframe/tests/Passport/`: targeted Passport evidence.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, provider, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: pre-existing modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/docs/verbatim-goals.md`: pre-existing modified goals file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue a strictly read-only production-reachability audit of V1.1 notification/logger and V1.6 bot/user app framework features in `/home/me/Documents/projects/teleframe`.
- Issue evidence-based pass/fail/unverified verdicts from shipped wiring and executed targeted checks.

## Important Details
- Never create, edit, or delete repository files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Do not spawn subagents.
- Wrap commands: `timeout -k 5 30 <grep>`, `timeout -k 5 120 <artisan>`, and `timeout -k 5 180 vendor/bin/phpunit <single-file>`.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat capabilities as broken until code plus an executed run prove otherwise; mark unexecuted claims `UNVERIFIED`.
- Verify major classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Compare fixtures against real Telegram update/send shapes.
- V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Latest repository state supersedes earlier state: HEAD is `147f9e7a`; `git status --short` shows:
  - ` M AGENTS.md`
  - ` M src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`
  - ` M src/Teleframe/Ingest/UpdateIngestor.php`
  - `?? tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`
  - `?? tests/Ingest/MessageChildSetParityTest.php`
- Treat all listed working-tree files as user-owned; do not modify them.
- No root `config/` directory is visible; package configuration lives under `src/Laravel/config/`.
- `composer.json` discovers `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider` and facade `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`.
- `composer.json` requires `ext-amqp` for `tstore` and `notify` RabbitMQ queue drivers.

## Work State
### Completed
- Confirmed recent commits previously observed:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Inventoried root areas: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; `bootstrap/` contains only `bootstrap/cache/`.
- Read the authoritative V1.1/V1.6 slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- Inventoried implementation areas for `App`, `DataCore`, `Passport`, `Notify`, account scoping, and Laravel auth/relay/client/update-poller services.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed substantial V1.1 implementation under `src/Teleframe/Notify/`, including AMQP queueing, notification job/sender/service, segmentation, attachments, premium handling, rate limiting, and transports.
- Located shipped providers:
  - `src/Laravel/AppServiceProvider.php`
  - `src/Laravel/PassportServiceProvider.php`
  - `src/Laravel/NotifyServiceProvider.php`
  - `src/Laravel/SupervisorServiceProvider.php`
  - `src/Laravel/Providers/TeleframeServiceProvider.php`
  - `src/Laravel/StoreBackupServiceProvider.php`
- Located package configs:
  - `src/Laravel/config/app.php`
  - `src/Laravel/config/teleframe.php`
  - `src/Laravel/config/store-backup.php`
  - `src/Laravel/config/passport.php`
  - `src/Laravel/config/notify.php`
- Resolved stale-path error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`; actual path is `src/Laravel/Providers/TeleframeServiceProvider.php`.
- Located targeted V1.1 tests under `tests/Notify/`, including:
  - `NotifyServiceProviderTest.php`
  - `NotifyPremiumProbeWiringTest.php`
  - `NotifyBareInstallTest.php`
  - `OfflineNotifyDoesNotDestroyArtefactTest.php`
  - `PendingNotifyNotifyServiceTest.php`
  - `NotifyCapabilityGuardrailTest.php`
  - `NotifyTargetAndIdempotencyTest.php`
- Located targeted V1.6 tests under `tests/App/`, `tests/Identity/`, and `tests/Passport/`, covering runtime, schedule, facade, reachability, Passport login/profile, and Telegram facade contracts.
- Began direct provider/config reads; prior outputs were truncated near line 38.
- Captured preliminary `notify.php` evidence:
  - Lines 5–10 state that `NotifyServiceProvider` merges the file under `teleframe.notify`, hosts may publish overrides, and the facade resolves `teleclient.notify.service`.
  - Lines 12–15 describe eight PSR-3 levels mapped to forum topic `message_thread_id` values, merged over `TopicRegistry::defaults()`.
  - Line 26 defines `default_chat` from `TELEFRAME_NOTIFY_CHAT`; comments claim an empty target remains constructible/callable and transports throw rather than silently drop.
  - Lines 30–38 begin transport documentation for Bot API versus user-scoped delivery; wiring remains independently unverified.
- Measured key files:
  - `src/Laravel/Providers/TeleframeServiceProvider.php`: 1049 lines
  - `src/Laravel/NotifyServiceProvider.php`: 1005 lines
  - `src/Laravel/config/notify.php`: 312 lines
  - `src/Laravel/config/teleframe.php`: 684 lines
  - `src/Laravel/AppServiceProvider.php`: 341 lines
  - `src/Laravel/PassportServiceProvider.php`: 478 lines
  - Total: 3869 lines

### Active
- Reading the large providers and configs in bounded line ranges to trace merge/load paths, facade registration, boot paths, production bindings, and constructors with file:line evidence.
- Tracing V1.1 queue, topic routing, premium/rate-limit, attachment, HTML, and logger construction beyond test-only wiring.
- Tracing V1.6 app runtime, update responder, scheduler, Telegram transport, Redis reload, facade, DataCore persistence, and DB observer production reachability.
- Comparing targeted fixtures with real Telegram update and send shapes.
- Selecting bounded `php -l` and single-file PHPUnit checks while capturing exact output; no bounded checks have yet been recorded.

### Blocked
- (none)

## Next Move
1. Read `TeleframeServiceProvider.php`, `NotifyServiceProvider.php`, `AppServiceProvider.php`, `PassportServiceProvider.php`, and the relevant configs in bounded line ranges; record exact config sources, bindings, facades, boot paths, and production constructors.
2. Inspect the strongest targeted tests, then run bounded `timeout -k 5 30 php -l <file>` and selected `timeout -k 5 180 vendor/bin/phpunit <single-file>` checks, capturing exact output.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 requirements.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: central shipped provider and production registration path.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: V1.1 bindings, configuration loading, and facade wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`: Passport production bindings.
- `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`: application-level registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`: supervisor/runtime registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`: store-backup registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: notification defaults and transport/queue configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`: core package configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`: Passport configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`: application configuration source.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`: store backup configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: notification implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: data model and behavior declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/tests/Notify/`: targeted notification and production-wiring evidence.
- `/home/me/Documents/projects/teleframe/tests/App/`: targeted app framework evidence.
- `/home/me/Documents/projects/teleframe/tests/Passport/`: targeted Passport evidence.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, provider, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: user-owned modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`: currently modified user-owned file; do not touch.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: currently modified user-owned file; do not touch.
- `/home/me/Documents/projects/teleframe/tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`: currently untracked user-owned test; do not touch.
- `/home/me/Documents/projects/teleframe/tests/Ingest/MessageChildSetParityTest.php`: currently untracked user-owned test; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the read-only audit — reading the large providers and configs now.

## Objective
- Continue a strictly read-only production-reachability audit of V1.1 notification/logger and V1.6 bot/user app framework features in `/home/me/Documents/projects/teleframe`, issuing evidence-based verdicts from shipped wiring and executed targeted checks.

## Important Details
- Never create, edit, or delete repository files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Do not spawn subagents.
- Wrap commands: `timeout -k 5 30 <grep>`, `timeout -k 5 120 <artisan>`, and `timeout -k 5 180 vendor/bin/phpunit <single-file>`.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat capabilities as broken until code plus an executed run prove otherwise; mark unexecuted claims `UNVERIFIED`.
- Verify major classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Compare fixtures against real Telegram update/send shapes.
- V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Latest repository state supersedes earlier state: HEAD is `147f9e7a`; `git status --short` shows:
  - ` M AGENTS.md`
  - ` M src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`
  - ` M src/Teleframe/Ingest/UpdateIngestor.php`
  - `?? tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`
  - `?? tests/Ingest/MessageChildSetParityTest.php`
- Treat all listed working-tree files as user-owned; do not modify them.
- No root `config/` directory is visible; package configuration lives under `src/Laravel/config/`.
- `composer.json` discovers `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider` and facade `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`.
- `composer.json` requires `ext-amqp` for `tstore` and `notify` RabbitMQ queue drivers.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Inventoried root areas: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; `bootstrap/` contains only `bootstrap/cache/`.
- Read the authoritative V1.1/V1.6 slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- Inventoried implementation areas for `App`, `DataCore`, `Passport`, `Notify`, account scoping, and Laravel auth/relay/client/update-poller services.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed substantial V1.1 implementation under `src/Teleframe/Notify/`, including AMQP queueing, notification job/sender/service, segmentation, attachments, premium handling, rate limiting, and transports.
- Located shipped providers:
  - `src/Laravel/AppServiceProvider.php`
  - `src/Laravel/PassportServiceProvider.php`
  - `src/Laravel/NotifyServiceProvider.php`
  - `src/Laravel/SupervisorServiceProvider.php`
  - `src/Laravel/Providers/TeleframeServiceProvider.php`
  - `src/Laravel/StoreBackupServiceProvider.php`
- Located package configs:
  - `src/Laravel/config/app.php`
  - `src/Laravel/config/teleframe.php`
  - `src/Laravel/config/store-backup.php`
  - `src/Laravel/config/passport.php`
  - `src/Laravel/config/notify.php`
- Resolved stale-path error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`; actual path is `src/Laravel/Providers/TeleframeServiceProvider.php`.
- Located targeted V1.1 tests under `tests/Notify/`, including:
  - `NotifyServiceProviderTest.php`
  - `NotifyPremiumProbeWiringTest.php`
  - `NotifyBareInstallTest.php`
  - `OfflineNotifyDoesNotDestroyArtefactTest.php`
  - `PendingNotifyNotifyServiceTest.php`
  - `NotifyCapabilityGuardrailTest.php`
  - `NotifyTargetAndIdempotencyTest.php`
- Located targeted V1.6 tests under `tests/App/`, `tests/Identity/`, and `tests/Passport/`, covering runtime, schedule, facade, reachability, Passport login/profile, and Telegram facade contracts.
- Measured key files:
  - `src/Laravel/Providers/TeleframeServiceProvider.php`: 1049 lines
  - `src/Laravel/NotifyServiceProvider.php`: 1005 lines
  - `src/Laravel/config/notify.php`: 312 lines
  - `src/Laravel/config/teleframe.php`: 684 lines
  - `src/Laravel/AppServiceProvider.php`: 341 lines
  - `src/Laravel/PassportServiceProvider.php`: 478 lines
  - Total: 3869 lines
- Began direct reads of `src/Laravel/NotifyServiceProvider.php` and `src/Laravel/config/notify.php`; tool output was truncated before full registration details.
- Captured preliminary `notify.php` evidence:
  - Lines 5–10 state that `NotifyServiceProvider` merges the file under `teleframe.notify`, hosts may publish overrides, and the facade resolves `teleclient.notify.service`.
  - Lines 12–15 describe eight PSR-3 levels mapped to forum topic `message_thread_id` values, merged over `TopicRegistry::defaults()`.
  - Line 26 defines `default_chat` from `TELEFRAME_NOTIFY_CHAT`; comments claim an empty target remains constructible/callable and transports throw rather than silently drop.
  - Lines 30–38 begin transport documentation for Bot API versus user-scoped delivery; wiring remains independently unverified.

### Active
- Reading the large providers and configs in bounded ranges to trace merge/load paths, facade registration, boot paths, production bindings, and constructors with file:line evidence.
- Tracing V1.1 queue, topic routing, premium/rate-limit, attachment, HTML, and logger construction beyond test-only wiring.
- Tracing V1.6 app runtime, update responder, scheduler, Telegram transport, Redis reload, facade, DataCore persistence, and DB observer production reachability.
- Comparing targeted fixtures with real Telegram update and send shapes.
- Selecting bounded `php -l` and single-file PHPUnit checks; no bounded checks have yet been recorded.

### Blocked
- (none)

## Next Move
1. Continue bounded reads of `TeleframeServiceProvider.php`, `NotifyServiceProvider.php`, `AppServiceProvider.php`, `PassportServiceProvider.php`, and relevant configs, recording exact config sources, bindings, facades, boot paths, and production constructors.
2. Inspect the strongest targeted tests, then run bounded `timeout -k 5 30 php -l <file>` and selected `timeout -k 5 180 vendor/bin/phpunit <single-file>` checks while capturing exact output.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 requirements.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: central shipped provider and production registration path.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: V1.1 bindings, configuration loading, and facade wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`: Passport production bindings.
- `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`: application-level registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`: supervisor/runtime registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`: store-backup registrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: notification defaults and transport/queue configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`: core package configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`: Passport configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`: application configuration source.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`: store-backup configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: notification implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: data model and behavior declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/tests/Notify/`: targeted notification and production-wiring evidence.
- `/home/me/Documents/projects/teleframe/tests/App/`: targeted app framework evidence.
- `/home/me/Documents/projects/teleframe/tests/Passport/`: targeted Passport evidence.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, provider, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: user-owned modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`: currently modified user-owned file; do not touch.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: currently modified user-owned file; do not touch.
- `/home/me/Documents/projects/teleframe/tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`: currently untracked user-owned test; do not touch.
- `/home/me/Documents/projects/teleframe/tests/Ingest/MessageChildSetParityTest.php`: currently untracked user-owned test; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue a strictly read-only production-reachability audit of V1.1 notification/logger and V1.6 bot/user app framework features in `/home/me/Documents/projects/teleframe`, issuing evidence-based verdicts from shipped wiring and executed targeted checks.

## Important Details
- Never create, edit, or delete repository files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Do not spawn subagents.
- Wrap commands: `timeout -k 5 30 <grep>`, `timeout -k 5 120 <artisan>`, and `timeout -k 5 180 vendor/bin/phpunit <single-file>`.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat capabilities as broken until code plus an executed run prove otherwise; mark unexecuted claims `UNVERIFIED`.
- Verify major classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Compare fixtures against real Telegram update/send shapes.
- V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Last observed repository state: HEAD `147f9e7a`; `git status --short` showed:
  - ` M AGENTS.md`
  - ` M src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`
  - ` M src/Teleframe/Ingest/UpdateIngestor.php`
  - `?? tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`
  - `?? tests/Ingest/MessageChildSetParityTest.php`
- Treat all listed working-tree files as user-owned; do not modify them.
- No root `config/` directory is visible; package configuration lives under `src/Laravel/config/`.
- `composer.json` discovers `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider` and facade `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`.
- `composer.json` requires `ext-amqp` for `tstore` and `notify` RabbitMQ queue drivers.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Inventoried root areas: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; `bootstrap/` contains only `bootstrap/cache/`.
- Read the authoritative V1.1/V1.6 slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- Inventoried implementation areas for `App`, `DataCore`, `Passport`, `Notify`, account scoping, and Laravel auth/relay/client/update-poller services.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed substantial V1.1 implementation under `src/Teleframe/Notify/`, including AMQP queueing, notification job/sender/service, segmentation, attachments, premium handling, rate limiting, and transports.
- Located shipped providers:
  - `src/Laravel/AppServiceProvider.php`
  - `src/Laravel/PassportServiceProvider.php`
  - `src/Laravel/NotifyServiceProvider.php`
  - `src/Laravel/SupervisorServiceProvider.php`
  - `src/Laravel/Providers/TeleframeServiceProvider.php`
  - `src/Laravel/StoreBackupServiceProvider.php`
- Located package configs:
  - `src/Laravel/config/app.php`
  - `src/Laravel/config/teleframe.php`
  - `src/Laravel/config/store-backup.php`
  - `src/Laravel/config/passport.php`
  - `src/Laravel/config/notify.php`
- Resolved stale-path error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`; actual path is `src/Laravel/Providers/TeleframeServiceProvider.php`.
- Located targeted V1.1 tests under `tests/Notify/`, including:
  - `NotifyServiceProviderTest.php`
  - `NotifyPremiumProbeWiringTest.php`
  - `NotifyBareInstallTest.php`
  - `OfflineNotifyDoesNotDestroyArtefactTest.php`
  - `PendingNotifyNotifyServiceTest.php`
  - `NotifyCapabilityGuardrailTest.php`
  - `NotifyTargetAndIdempotencyTest.php`
- Located targeted V1.6 tests under `tests/App/`, `tests/Identity/`, and `tests/Passport/`, covering runtime, schedule, facade, reachability, Passport login/profile, and Telegram facade contracts.
- Measured key files:
  - `src/Laravel/Providers/TeleframeServiceProvider.php`: 1049 lines
  - `src/Laravel/NotifyServiceProvider.php`: 1005 lines
  - `src/Laravel/config/notify.php`: 312 lines
  - `src/Laravel/config/teleframe.php`: 684 lines
  - `src/Laravel/AppServiceProvider.php`: 341 lines
  - `src/Laravel/PassportServiceProvider.php`: 478 lines
  - Total: 3869 lines
- Began direct reads of `src/Laravel/NotifyServiceProvider.php` and `src/Laravel/config/notify.php`; output was truncated before full registration details.
- Confirmed shipped `mergeConfigFrom()` sources:
  - `src/Laravel/AppServiceProvider.php:72` merges `src/Laravel/config/app.php` as `teleframe.app`
  - `src/Laravel/NotifyServiceProvider.php:146` merges `src/Laravel/config/notify.php` as `teleframe.notify`
  - `src/Laravel/PassportServiceProvider.php:72` merges `src/Laravel/config/passport.php` as `teleframe.passport`
  - `src/Laravel/StoreBackupServiceProvider.php:90` merges `src/Laravel/config/store-backup.php` as `teleframe.store.backup`
  - `src/Laravel/Providers/TeleframeServiceProvider.php:113` merges `src/Laravel/config/teleframe.php` as `teleframe`
- Confirmed provider lifecycle locations:
  - `AppServiceProvider.php`: `register()` line 70, `boot()` line 83
  - `PassportServiceProvider.php`: `register()` line 70, `boot()` line 92
  - `NotifyServiceProvider.php`: `register()` line 144, `boot()` line 318
  - `StoreBackupServiceProvider.php`: `register()` line 88, `boot()` line 105
  - `SupervisorServiceProvider.php`: `register()` line 40, `boot()` line 49
  - `Providers/TeleframeServiceProvider.php`: `register()` line 111, `boot()` line 804
- Located facade accessor implementations:
  - `src/Laravel/Facades/Notify.php:41`
  - `src/Laravel/Facades/Teleframe.php:127`
  - `src/Laravel/Facades/TelegramApp.php:90`
  - `src/Laravel/Facades/Passport.php:42`
  - `src/Laravel/Facades/TStore.php:40`
  - `src/Laravel/Facades/StoreBackup.php:44`
- Found Passport alias wiring at `src/Laravel/PassportServiceProvider.php:89`.
- Captured preliminary `notify.php` evidence:
  - Lines 5–10 state that `NotifyServiceProvider` merges the file under `teleframe.notify`, hosts may publish overrides, and the facade resolves `teleclient.notify.service`.
  - Lines 12–15 describe eight PSR-3 levels mapped to forum topic `message_thread_id` values, merged over `TopicRegistry::defaults()`.
  - Line 26 defines `default_chat` from `TELEFRAME_NOTIFY_CHAT`; comments claim an empty target remains constructible/callable and transports throw rather than silently drop.
  - Lines 30–38 begin transport documentation for Bot API versus user-scoped delivery; wiring remains independently unverified.

### Active
- Reading targeted provider ranges around `register()`/`boot()` to capture exact bindings, aliases, facade accessors, queue setup, logger construction, and production constructors.
- Tracing V1.1 queue, topic routing, premium/rate-limit, attachment, HTML, and logger construction beyond test-only wiring.
- Tracing V1.6 app runtime, update responder, scheduler, Telegram transport, Redis reload, facade, DataCore persistence, and DB observer production reachability.
- Comparing targeted fixtures with real Telegram update and send shapes.
- Selecting bounded `php -l` and single-file PHPUnit checks; no bounded checks have yet been recorded.

### Blocked
- (none)

## Next Move
1. Read targeted ranges around `NotifyServiceProvider.php:144-400`, `Providers/TeleframeServiceProvider.php:111-250,804-900`, and relevant `AppServiceProvider.php`, `PassportServiceProvider.php`, `SupervisorServiceProvider.php`, and facade bodies, recording exact file:line production wiring.
2. Inspect the strongest targeted tests, then run bounded `timeout -k 5 30 php -l <file>` and selected `timeout -k 5 180 vendor/bin/phpunit <single-file>` checks while capturing exact output.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 requirements.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: central shipped provider; config merge at line 113, `register()` at 111, `boot()` at 804.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: V1.1 bindings; config merge at line 146, `register()` at 144, `boot()` at 318.
- `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`: Passport config merge, alias, and lifecycle wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`: application config and lifecycle wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`: supervisor/runtime lifecycle wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`: store-backup config, bindings, and alias wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: notification defaults, topics, targets, transports, and queue configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`: core package configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`: Passport configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`: application configuration source.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`: store-backup configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/Facades/Notify.php`: notification facade accessor.
- `/home/me/Documents/projects/teleframe/src/Laravel/Facades/Teleframe.php`: core facade accessor.
- `/home/me/Documents/projects/teleframe/src/Laravel/Facades/TelegramApp.php`: app framework facade accessor.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: notification implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: data model and behavior declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/tests/Notify/`: targeted notification and production-wiring evidence.
- `/home/me/Documents/projects/teleframe/tests/App/`: targeted app framework evidence.
- `/home/me/Documents/projects/teleframe/tests/Passport/`: targeted Passport evidence.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, provider, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: user-owned modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`: modified user-owned file; do not touch.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: modified user-owned file; do not touch.
- `/home/me/Documents/projects/teleframe/tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`: untracked user-owned test; do not touch.
- `/home/me/Documents/projects/teleframe/tests/Ingest/MessageChildSetParityTest.php`: untracked user-owned test; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue a strictly read-only production-reachability audit of V1.1 notification/logger and V1.6 bot/user app framework features in `/home/me/Documents/projects/teleframe`.
- Produce evidence-based verdicts from shipped wiring plus bounded, executed targeted checks.

## Important Details
- Never create, edit, or delete repository files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Do not spawn subagents.
- Wrap commands: `timeout -k 5 30 <grep>`, `timeout -k 5 120 <artisan>`, and `timeout -k 5 180 vendor/bin/phpunit <single-file>`.
- Do not run `composer verify` or the full PHPUnit suite; use bounded targeted checks.
- Treat capabilities as broken until code plus an executed run prove otherwise; mark unexecuted claims `UNVERIFIED`.
- Verify major classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Compare fixtures against real Telegram update/send shapes.
- V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Last observed repository state: HEAD `147f9e7a`; `git status --short` showed:
  - ` M AGENTS.md`
  - ` M src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`
  - ` M src/Teleframe/Ingest/UpdateIngestor.php`
  - `?? tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`
  - `?? tests/Ingest/MessageChildSetParityTest.php`
- Treat all listed working-tree files as user-owned; do not modify them.
- No root `config/` directory is visible; package configuration lives under `src/Laravel/config/`.
- `composer.json` discovers `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider` and facade `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`.
- `composer.json` requires `ext-amqp` for `tstore` and `notify` RabbitMQ queue drivers.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Inventoried root areas: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; `bootstrap/` contains only `bootstrap/cache/`.
- Read the authoritative V1.1/V1.6 slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- Inventoried implementation areas for `App`, `DataCore`, `Passport`, `Notify`, account scoping, and Laravel auth/relay/client/update-poller services.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed substantial V1.1 implementation under `src/Teleframe/Notify/`, including AMQP queueing, notification job/sender/service, segmentation, attachments, premium handling, rate limiting, and transports.
- Located shipped providers:
  - `src/Laravel/AppServiceProvider.php`
  - `src/Laravel/PassportServiceProvider.php`
  - `src/Laravel/NotifyServiceProvider.php`
  - `src/Laravel/SupervisorServiceProvider.php`
  - `src/Laravel/Providers/TeleframeServiceProvider.php`
  - `src/Laravel/StoreBackupServiceProvider.php`
- Located package configs:
  - `src/Laravel/config/app.php`
  - `src/Laravel/config/teleframe.php`
  - `src/Laravel/config/store-backup.php`
  - `src/Laravel/config/passport.php`
  - `src/Laravel/config/notify.php`
- Resolved stale-path error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`; actual path is `src/Laravel/Providers/TeleframeServiceProvider.php`.
- Located targeted V1.1 tests under `tests/Notify/`, including:
  - `NotifyServiceProviderTest.php`
  - `NotifyPremiumProbeWiringTest.php`
  - `NotifyBareInstallTest.php`
  - `OfflineNotifyDoesNotDestroyArtefactTest.php`
  - `PendingNotifyNotifyServiceTest.php`
  - `NotifyCapabilityGuardrailTest.php`
  - `NotifyTargetAndIdempotencyTest.php`
- Located targeted V1.6 tests under `tests/App/`, `tests/Identity/`, and `tests/Passport/`, covering runtime, schedule, facade, reachability, Passport login/profile, and Telegram facade contracts.
- Measured key files:
  - `src/Laravel/Providers/TeleframeServiceProvider.php`: 1049 lines
  - `src/Laravel/NotifyServiceProvider.php`: 1005 lines
  - `src/Laravel/config/notify.php`: 312 lines
  - `src/Laravel/config/teleframe.php`: 684 lines
  - `src/Laravel/AppServiceProvider.php`: 341 lines
  - `src/Laravel/PassportServiceProvider.php`: 478 lines
  - Total: 3869 lines
- Confirmed shipped `mergeConfigFrom()` sources:
  - `src/Laravel/AppServiceProvider.php:72` merges `src/Laravel/config/app.php` as `teleframe.app`
  - `src/Laravel/NotifyServiceProvider.php:146` merges `src/Laravel/config/notify.php` as `teleframe.notify`
  - `src/Laravel/PassportServiceProvider.php:72` merges `src/Laravel/config/passport.php` as `teleframe.passport`
  - `src/Laravel/StoreBackupServiceProvider.php:90` merges `src/Laravel/config/store-backup.php` as `teleframe.store.backup`
  - `src/Laravel/Providers/TeleframeServiceProvider.php:113` merges `src/Laravel/config/teleframe.php` as `teleframe`
- Confirmed provider lifecycle locations:
  - `AppServiceProvider.php`: `register()` line 70, `boot()` line 83
  - `PassportServiceProvider.php`: `register()` line 70, `boot()` line 92
  - `NotifyServiceProvider.php`: `register()` line 144, `boot()` line 318
  - `StoreBackupServiceProvider.php`: `register()` line 88, `boot()` line 105
  - `SupervisorServiceProvider.php`: `register()` line 40, `boot()` line 49
  - `Providers/TeleframeServiceProvider.php`: `register()` line 111, `boot()` line 804
- Located facade accessor implementations:
  - `src/Laravel/Facades/Notify.php:41`
  - `src/Laravel/Facades/Teleframe.php:127`
  - `src/Laravel/Facades/TelegramApp.php:90`
  - `src/Laravel/Facades/Passport.php:42`
  - `src/Laravel/Facades/TStore.php:40`
  - `src/Laravel/Facades/StoreBackup.php:44`
- Found Passport alias wiring at `src/Laravel/PassportServiceProvider.php:89`.
- Captured `notify.php` evidence:
  - Lines 5–10 state that `NotifyServiceProvider` merges the file under `teleframe.notify`, hosts may publish overrides, and the facade resolves `teleclient.notify.service`.
  - Lines 12–15 describe eight PSR-3 levels mapped to forum topic `message_thread_id` values, merged over `TopicRegistry::defaults()`.
  - Line 26 defines `default_chat` from `TELEFRAME_NOTIFY_CHAT`; comments claim an empty target remains constructible/callable and transports throw rather than silently drop.
  - Lines 30–38 begin transport documentation for Bot API versus user-scoped delivery; wiring remains independently unverified.
- Read `NotifyServiceProvider.php:140+` and confirmed:
  - Line 141 declares one inline-fallback warning per process.
  - `register()` merges config, resolves config, then invokes `registerQueue($config)` and `registerTransport($config)` at lines 144–152.
  - Lines 154–167 register an `ExceptionReporter` singleton, default-disabled via `teleframe.notify.exceptions.enabled`, with `exceptionSink()` and `LoggerInterface`/`NullLogger`.
  - Lines 169–174 begin a lazily constructed `PremiumProbe` singleton using `self::PREMIUM_TRANSPORT_KEY`, configured TTL, and a logger; whether that transport key is always shipped-bound remains to be traced.

### Active
- Reading targeted provider ranges around `register()`/`boot()` to capture exact bindings, aliases, facade accessors, queue setup, logger construction, and production constructors.
- Tracing `ExceptionReporter::boot()` host-exception-handler wiring, `exceptionSink()`, premium transport reachability, and the remainder of `NotifyServiceProvider.php:169-400`.
- Tracing V1.1 queue, topic routing, premium/rate-limit, attachment, HTML, and logger construction beyond test-only wiring.
- Tracing V1.6 app runtime, update responder, scheduler, Telegram transport, Redis reload, facade, DataCore persistence, and DB observer production reachability.
- Comparing targeted fixtures with real Telegram update and send shapes.
- Selecting bounded `php -l` and single-file PHPUnit checks; no bounded checks have yet been recorded.

### Blocked
- (none)

## Next Move
1. Read `NotifyServiceProvider.php:169-400`, `Providers/TeleframeServiceProvider.php:111-250,804-900`, relevant `AppServiceProvider.php`, `PassportServiceProvider.php`, `SupervisorServiceProvider.php`, and facade bodies, recording exact production wiring.
2. Inspect the strongest targeted tests, then run bounded `timeout -k 5 30 php -l <file>` and selected `timeout -k 5 180 vendor/bin/phpunit <single-file>` checks while capturing exact output.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 requirements.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: central shipped provider; config merge at line 113, `register()` at 111, `boot()` at 804.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: V1.1 bindings; config merge at line 146, queue/transport registration at 150–152, `ExceptionReporter` at 161–167, `PremiumProbe` beginning at 171, `boot()` at 318.
- `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`: Passport config merge, alias, and lifecycle wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`: application config and lifecycle wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`: supervisor/runtime lifecycle wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`: store-backup config, bindings, and alias wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: notification defaults, topics, targets, transports, and queue configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`: core package configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`: Passport configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`: application configuration source.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`: store-backup configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/Facades/Notify.php`: notification facade accessor.
- `/home/me/Documents/projects/teleframe/src/Laravel/Facades/Teleframe.php`: core facade accessor.
- `/home/me/Documents/projects/teleframe/src/Laravel/Facades/TelegramApp.php`: app framework facade accessor.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: notification implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: data model and behavior declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/tests/Notify/`: targeted notification and production-wiring evidence.
- `/home/me/Documents/projects/teleframe/tests/App/`: targeted app framework evidence.
- `/home/me/Documents/projects/teleframe/tests/Passport/`: targeted Passport evidence.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, provider, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: user-owned modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`: modified user-owned file; do not touch.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: modified user-owned file; do not touch.
- `/home/me/Documents/projects/teleframe/tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`: untracked user-owned test; do not touch.
- `/home/me/Documents/projects/teleframe/tests/Ingest/MessageChildSetParityTest.php`: untracked user-owned test; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue a strictly read-only production-reachability audit of V1.1 notification/logger and V1.6 bot/user app framework features in `/home/me/Documents/projects/teleframe`.
- Produce evidence-based verdicts from shipped wiring plus bounded, executed targeted checks.

## Important Details
- Never create, edit, or delete repository files; use `/tmp` only for scratch work.
- Never commit, push, modify `.env`, or expose real Telegram session strings.
- Do not spawn subagents.
- Wrap commands: `timeout -k 5 30 <grep>`, `timeout -k 5 120 <artisan>`, and `timeout -k 5 180 vendor/bin/phpunit <single-file>`.
- Do not run `composer verify` or the full PHPUnit suite.
- Treat capabilities as broken until code plus an executed run prove otherwise; mark unexecuted claims `UNVERIFIED`.
- Verify major classes are constructed through shipped config, container bindings, or service providers—not only tests.
- Compare fixtures against real Telegram update/send shapes.
- V1.1 checks: topics-per-log-level, queue-shaped sending, length/file limits, premium handling, file/context split, and browser-renderable HTML.
- V1.6 checks: update-response apps, scheduled Telegram calls, data models, DB observers, Redis hot reload, and a facade.
- Final report must include real command output, file:line evidence, the strongest shipped-looking defect with verbatim slice/minimal fix/falsifiable test, and ruled-out candidates.
- Last observed repository state: HEAD `147f9e7a`; `git status --short` showed:
  - ` M AGENTS.md`
  - ` M src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`
  - ` M src/Teleframe/Ingest/UpdateIngestor.php`
  - `?? tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`
  - `?? tests/Ingest/MessageChildSetParityTest.php`
- Treat all listed working-tree files as user-owned; do not modify them.
- No root `config/` directory is visible; package configuration lives under `src/Laravel/config/`.
- `composer.json` discovers `MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider` and facade `MeRezaRezaei\Teleframe\Laravel\Facades\Notify`.
- `composer.json` requires `ext-amqp` for `tstore` and `notify` RabbitMQ queue drivers.

## Work State
### Completed
- Confirmed recent commits:
  - `a7c9c9c5 two guards were measuring the wrong thing`
  - `cd39399c a redelivered update was a dead letter, not a duplicate row`
  - `b877ef87 Cycle 37: the mirror writer inserts, so a redelivered update is a dead letter`
  - `3a1f4e50 the author of every backfilled message was mirrored as 0`
  - `5d87174b the mirror recorded that a message was deleted and never deleted it`
- Inventoried root areas: `src/`, `tests/`, `bootstrap/`, `docs/`, `schema/`, and `vendor/`; `bootstrap/` contains only `bootstrap/cache/`.
- Read the authoritative V1.1/V1.6 slice in `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`.
- Inventoried implementation areas for `App`, `DataCore`, `Passport`, `Notify`, account scoping, and Laravel auth/relay/client/update-poller services.
- Found no direct `config(` matches in `src/Teleframe/Teleframe.php`.
- Confirmed substantial V1.1 implementation under `src/Teleframe/Notify/`, including AMQP queueing, notification job/sender/service, segmentation, attachments, premium handling, rate limiting, and transports.
- Located shipped providers:
  - `src/Laravel/AppServiceProvider.php`
  - `src/Laravel/PassportServiceProvider.php`
  - `src/Laravel/NotifyServiceProvider.php`
  - `src/Laravel/SupervisorServiceProvider.php`
  - `src/Laravel/Providers/TeleframeServiceProvider.php`
  - `src/Laravel/StoreBackupServiceProvider.php`
- Located package configs:
  - `src/Laravel/config/app.php`
  - `src/Laravel/config/teleframe.php`
  - `src/Laravel/config/store-backup.php`
  - `src/Laravel/config/passport.php`
  - `src/Laravel/config/notify.php`
- Resolved stale-path error: `grep: src/Laravel/TeleframeServiceProvider.php: No such file or directory`; actual path is `src/Laravel/Providers/TeleframeServiceProvider.php`.
- Located targeted V1.1 tests under `tests/Notify/`, including:
  - `NotifyServiceProviderTest.php`
  - `NotifyPremiumProbeWiringTest.php`
  - `NotifyBareInstallTest.php`
  - `OfflineNotifyDoesNotDestroyArtefactTest.php`
  - `PendingNotifyNotifyServiceTest.php`
  - `NotifyCapabilityGuardrailTest.php`
  - `NotifyTargetAndIdempotencyTest.php`
- Located targeted V1.6 tests under `tests/App/`, `tests/Identity/`, and `tests/Passport/`, covering runtime, schedule, facade, reachability, Passport login/profile, and Telegram facade contracts.
- Measured key files:
  - `src/Laravel/Providers/TeleframeServiceProvider.php`: 1049 lines
  - `src/Laravel/NotifyServiceProvider.php`: 1005 lines
  - `src/Laravel/config/notify.php`: 312 lines
  - `src/Laravel/config/teleframe.php`: 684 lines
  - `src/Laravel/AppServiceProvider.php`: 341 lines
  - `src/Laravel/PassportServiceProvider.php`: 478 lines
  - Total: 3869 lines
- Confirmed shipped `mergeConfigFrom()` sources:
  - `src/Laravel/AppServiceProvider.php:72` merges `src/Laravel/config/app.php` as `teleframe.app`
  - `src/Laravel/NotifyServiceProvider.php:146` merges `src/Laravel/config/notify.php` as `teleframe.notify`
  - `src/Laravel/PassportServiceProvider.php:72` merges `src/Laravel/config/passport.php` as `teleframe.passport`
  - `src/Laravel/StoreBackupServiceProvider.php:90` merges `src/Laravel/config/store-backup.php` as `teleframe.store.backup`
  - `src/Laravel/Providers/TeleframeServiceProvider.php:113` merges `src/Laravel/config/teleframe.php` as `teleframe`
- Confirmed provider lifecycle locations:
  - `AppServiceProvider.php`: `register()` line 70, `boot()` line 83
  - `PassportServiceProvider.php`: `register()` line 70, `boot()` line 92
  - `NotifyServiceProvider.php`: `register()` line 144, `boot()` line 318
  - `StoreBackupServiceProvider.php`: `register()` line 88, `boot()` line 105
  - `SupervisorServiceProvider.php`: `register()` line 40, `boot()` line 49
  - `Providers/TeleframeServiceProvider.php`: `register()` line 111, `boot()` line 804
- Located facade accessor implementations:
  - `src/Laravel/Facades/Notify.php:41`
  - `src/Laravel/Facades/Teleframe.php:127`
  - `src/Laravel/Facades/TelegramApp.php:90`
  - `src/Laravel/Facades/Passport.php:42`
  - `src/Laravel/Facades/TStore.php:40`
  - `src/Laravel/Facades/StoreBackup.php:44`
- Found Passport alias wiring at `src/Laravel/PassportServiceProvider.php:89`.
- Captured `notify.php` evidence:
  - Lines 5–10 state that `NotifyServiceProvider` merges the file under `teleframe.notify`, hosts may publish overrides, and the facade resolves `teleclient.notify.service`.
  - Lines 12–15 describe eight PSR-3 levels mapped to forum topic `message_thread_id` values, merged over `TopicRegistry::defaults()`.
  - Line 26 defines `default_chat` from `TELEFRAME_NOTIFY_CHAT`; comments claim an empty target remains constructible/callable and transports throw rather than silently drop.
  - Lines 30–38 begin transport documentation for Bot API versus user-scoped delivery.
- Confirmed `NotifyServiceProvider.php` wiring:
  - Line 141 declares one inline-fallback warning per process.
  - `register()` merges config, resolves config, then invokes `registerQueue($config)` and `registerTransport($config)` at lines 144–152.
  - Lines 154–167 register a default-disabled `ExceptionReporter` singleton using `teleframe.notify.exceptions.enabled`, `exceptionSink()`, and `LoggerInterface`/`NullLogger`.
  - Lines 169–174 lazily construct `PremiumProbe` from `self::PREMIUM_TRANSPORT_KEY`, configured TTL, and an available logger.
  - Lines 177–193 document a `NotifyCommand::SCHEDULE` seam selecting configured Temporal versus host-bound client and refusing resolution rather than silently degrading; binding begins at line 194.
- Confirmed `Providers/TeleframeServiceProvider.php` production wiring:
  - Lines 115–123 register `AccountContext`, `SchemaRegenerator`, `UpdateIngestor`, `EntityAggregator`, `Teleclient`, and `HandlerRegistry` singletons.
  - `UpdateIngestor` receives the host `Dispatcher` at lines 117–119.
  - Lines 125–143 document and register a `LoggerInterface` singleton using `teleframe.logging.logger`, falling back to `NullLogger`; provider-order/host-override behavior still needs proof.
  - Line 145 begins `UpdateDispatcher` construction with host bindings.
  - Lines 806–814 load dashboard views and register `UpdateRoutingRule::observe(RoutingSettingsObserver::class)` for every app.
  - Lines 816–827 publish config, dashboard, and miniapp assets in console.
  - Lines 829 onward register console commands.
- Read `src/Laravel/Facades/Notify.php` completely:
  - `getFacadeAccessor()` at lines 41–44 returns `NotifyCommand::SERVICE_KEY`.
  - Documentation claims unconfigured notifications remain resolvable/callable and throw on first transport use rather than silently dropping.

### Active
- Finish exact `NotifyServiceProvider.php:169-400` bindings, including schedule resolution, transport keys, service construction, and `boot()` exception-handler wiring.
- Verify whether the `LoggerInterface` registration in `Providers/TeleframeServiceProvider.php:129-143` actually preserves a host binding or whether provider order/config behavior defeats the documented precedence.
- Trace `ExceptionReporter::boot()`, `exceptionSink()`, premium transport reachability, and `PremiumProbe` construction through shipped config/container bindings.
- Trace V1.1 queue, topic routing, premium/rate-limit, attachment, HTML, and logger construction beyond test-only wiring.
- Trace V1.6 app runtime, update responder, scheduler, Telegram transport, Redis reload, facade, DataCore persistence, and DB observer production reachability.
- Read remaining `AppServiceProvider.php`, `PassportServiceProvider.php`, `SupervisorServiceProvider.php`, provider command lists, and facade bodies.
- Compare targeted fixtures with real Telegram update and send shapes.
- Inspect strongest targeted tests and select bounded `php -l` and single-file PHPUnit checks; no bounded checks have yet been recorded.

### Blocked
- (none)

## Next Move
1. Finish provider/facade tracing, then inspect the strongest targeted tests for logger precedence, bare install behavior, premium handling, app update response, scheduled calls, persistence, and observer wiring.
2. Run bounded checks such as `timeout -k 5 30 php -l <file>` and selected `timeout -k 5 180 vendor/bin/phpunit <single-file>` commands, capturing exact output before assigning final verdicts.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: authoritative V1.1 and V1.6 requirements.
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: central shipped provider; config merge at line 113, core singletons at 115–145, `boot()` at 804, observer at 814.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: V1.1 bindings; queue/transport registration at 150–152, `ExceptionReporter` at 161–167, `PremiumProbe` at 171, schedule binding beginning at 194, `boot()` at 318.
- `/home/me/Documents/projects/teleframe/src/Laravel/PassportServiceProvider.php`: Passport config merge, alias, and lifecycle wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php`: application config and lifecycle wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/SupervisorServiceProvider.php`: supervisor/runtime lifecycle wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`: store-backup config, bindings, and alias wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php`: notification defaults, topics, targets, transports, and queue configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php`: core package and logger configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/passport.php`: Passport configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php`: application configuration source.
- `/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`: store-backup configuration.
- `/home/me/Documents/projects/teleframe/src/Laravel/Facades/Notify.php`: notification facade accessor returning `NotifyCommand::SERVICE_KEY`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Facades/Teleframe.php`: core facade accessor.
- `/home/me/Documents/projects/teleframe/src/Laravel/Facades/TelegramApp.php`: app framework facade accessor.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php`: package entry point; no direct `config(` references found.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/`: notification implementation area.
- `/home/me/Documents/projects/teleframe/src/Teleframe/App/`: bot/user app framework implementation.
- `/home/me/Documents/projects/teleframe/src/Teleframe/DataCore/`: data model and behavior declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/`: Telegram Passport implementation.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: account-scope production service.
- `/home/me/Documents/projects/teleframe/src/Laravel/Services/`: Laravel auth, relay, dispatch, client, and update-poller services.
- `/home/me/Documents/projects/teleframe/tests/Notify/`: targeted notification and production-wiring evidence.
- `/home/me/Documents/projects/teleframe/tests/App/`: targeted app framework evidence.
- `/home/me/Documents/projects/teleframe/tests/Passport/`: targeted Passport evidence.
- `/home/me/Documents/projects/teleframe/composer.json`: package discovery, facade, provider, and AMQP dependency metadata.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: user-owned modified repository guidance; do not touch.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`: modified user-owned file; do not touch.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: modified user-owned file; do not touch.
- `/home/me/Documents/projects/teleframe/tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`: untracked user-owned test; do not touch.
- `/home/me/Documents/projects/teleframe/tests/Ingest/MessageChildSetParityTest.php`: untracked user-owned test; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
