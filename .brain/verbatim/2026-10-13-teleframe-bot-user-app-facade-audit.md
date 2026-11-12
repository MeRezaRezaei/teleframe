MEASURE lane V1.6 (bot/user app framework). Repo: /home/me/Documents/projects/teleframe. READ-ONLY — do not edit, do not commit. Every command needs `timeout -k 5 <secs>`.

The operator's requirement, verbatim (`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:67-77`):
> "also we need a way to make bot and user apps that are going to respond to some updates and or schedule telegram calls they do and so on. consider something like this if i want to connect my ai to read my telegram messages and answer them i should be able to or saying something in chats triggers our bots and things that lets me make effective bots using the power we have here with data models database observers redis hot reload and whatever we did for this project until now in fact it's a core package that is going to let me make programs of telegram using it it supposed to have this concern to handle the telegram part for me and just give me a facade in codes to call for what i want from it."

Break into SEVEN checkable obligations, each with file:line and verdict BUILT / PARTIAL / ABSENT:
1. Register a bot/user app that responds to updates (the "saying something in chats triggers our bots" path).
2. Schedule Telegram calls from an app (declarative, not hand-written jobs).
3. Data models usable by the app.
4. Database observers usable by the app.
5. Redis as the update carrier — and check the operator's own design clause: "handlers will be events of redis carrying single id of update" (from `.brain/missions/2026-10-10-structure-then-remove-generators.md`, load-bearing clause 9). So: does a handler receive ONE update id, or a payload? That distinction is the contract.
6. Hot reload of app config without a redeploy.
7. **The facade is the whole product surface** — "just give me a facade in codes to call for what i want from it". Measure how much of the capability is reachable THROUGH the facade versus requiring the host to reach into internals.

HOW TO MEASURE:
- `timeout -k 5 30 ls -1 src/Teleframe/App/` and `timeout -k 5 30 ls -1 src/Laravel/Facades/`
- `timeout -k 5 30 cat src/Laravel/Facades/TelegramApp.php 2>/dev/null | head -60` — count the facade's methods; that number IS the product surface.
- Redis payload: `timeout -k 5 60 grep -rniE "update_id|updateId|json_decode|payload" src/Teleframe/Bus/ src/Laravel/Realtime/ | head -20` — does the bus carry an id or a payload?
- Hot reload: `timeout -k 5 60 grep -rniE "hot.?reload|reload|reseat|config_changed|watch" src/Teleframe/App/ src/Laravel/Console/ | head -20`
- Observers: `timeout -k 5 60 grep -rniE "Observer|observe\(" src/ | head -20`
- `timeout -k 5 30 ls -1 tests/App tests/Teleframe 2>/dev/null` and report coverage count.

Return: the seven-row table, the facade method count stated as a number, the Redis payload verdict (id vs payload) with file:line, then one line: the single biggest gap. No preamble.

I'll measure each obligation against the shipped tree.

Verbatim confirmed. Now the facade surface and the internals.

Two greps came back empty. Reading the facade directly rather than trusting a pattern miss.

Facade is a `Illuminate\Support\Facade` subclass — no real methods, it delegates. Counting `@method` declarations and checking the runtime behind it.

Facade = 14 methods, and AppRuntime implements exactly those 14. Now the load-bearing clause-9 check: does a handler receive one update id, or a payload?

StreamSchema::decode is the crux. Reading it to see what fields the entry carries.

Bus carries full payload `{account_id, update, ts}` — not a single update id. Checking whether an id-keyed truth exists downstream (the DB mirror) and what `AppTrigger` hands the handler.

Confirmed: handler receives the full `Update $u` object (with `$u->array` payload), not a single update id. Now the remaining five obligations — observers, models, scheduling, hot reload, tests.

Observers and hot reload exist — but I need to check whether they're *app-reachable*, not just substrate-internal. Checking models, scheduling, and whether reload touches app definitions.

Facade = 14 methods. Let me confirm the schedule worker path and the data-model surface.

All seven obligations measured. Compiling the table.

## Lane V1.6 — Bot/User App Framework

| # | Obligation | Evidence (file:line) | Verdict |
|---|---|---|---|
| 1 | Register app responding to updates | `src/Teleframe/App/AppTrigger.php:49` (`on()`), `src/Teleframe/App/AppResponder.php:39` (installs onto `HandlerRegistry` under `app:{name}`), `src/Teleframe/App/AppRuntime.php:79` (`define()`) | **BUILT** |
| 2 | Declarative scheduled Telegram calls | `src/Teleframe/App/AppCall.php:50` (`every()`), `src/Teleframe/App/AppCallSpec.php:49` (`installSpec()`), `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php`, `src/Laravel/Console/AppCommand.php` (`install`/`run`) | **BUILT** |
| 3 | Data models usable by app | 248 files in `src/Teleframe/Mirror/Models/`, `src/Laravel/Models/TfAccount.php` | **BUILT** |
| 4 | Database observers | `src/Laravel/Providers/TeleframeServiceProvider.php:876` (`UpdateRoutingRule::observe()`), `src/Laravel/Models/UpdateRoutingRule.php:30` | **BUILT** |
| 5 | Redis as update carrier — one update id? | `src/Teleframe/Bus/StreamSchema.php:50-52` | **BUILT (bus) / ABSENT (id contract)** |
| 6 | Hot reload without redeploy | `src/Laravel/Console/DaemonCommand.php:571` (`armReloadWatch`), `:543` (`reseatAccounts`) | **PARTIAL** — accounts reload, app defs do not |
| 7 | Facade = whole product surface | `src/Laravel/Facades/TelegramApp.php` (14 methods) | **PARTIAL** |

### Facade method count: **14**

`define, register, list, apps, calls, installCalls, runCall, transport, read, answer, resolve, registry, responder, schedules` — and `AppRuntime` (`src/Teleframe/App/AppRuntime.php:79-313`) implements exactly those 14, so the docblock is contract-accurate, checked mechanically by `tests/App/TelegramAppFacadeContractTest.php`. Coverage: **18 test files in `tests/App`**, 5 dirs in `tests/Teleframe`.

### Redis payload verdict: **payload, not id**

`StreamSchema::encode()` (`src/Teleframe/Bus/StreamSchema.php:50-52`) serializes the canonical entry as `{account_id, update, ts}` — `update` is the **entire decoded update array** inlined into the stream entry (`:52`). `decode()` (`:73-103`) validates it is a full array and rejects anything that isn't. There is no `update_id` field in the schema at all; the handlers bound by obligation 1 receive a closure over the whole `Update $u` (`src/Teleframe/App/AppTrigger.php:25-31`, matching the facade's own example at `TelegramApp.php:38-49`, which reads `$u->array['message']`). This **contradicts the operator's load-bearing clause 9** (`.brain/missions/2026-10-10-structure-then-remove-generators.md:25` — *"Handlers carry one update id, not payloads"*). The id-keyed truth exists downstream only in the Postgres mirror (`UpdateStored` at `src/Teleframe/Ingest/Events/UpdateStored.php:53-58` carries an Eloquent `Model`), so the separation the operator wanted is architecturally present but not on the bus wire itself.

### Biggest gap

**Obligation 5 — the Redis bus carries the full update payload inline instead of a single update id, directly violating clause 9's "handlers will be events of redis carrying single id of update"; every downstream consumer therefore re-hydrates state the mirror already owns, rather than the bus being a thin id-carrier over the DB truth.**
