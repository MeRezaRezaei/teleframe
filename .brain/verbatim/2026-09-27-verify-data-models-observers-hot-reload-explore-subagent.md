READ-ONLY audit in the PHP repo /home/me/Documents/projects/teleframe (branch main). DO NOT EDIT ANY FILE. DO NOT run any git write command. Do not run the full test suite or composer verify. Wrap every bash command in `timeout -k 5 <secs>`. Read-only tools (read/grep/glob) preferred.

You are verifying capability **V1.6 — Bot/user app framework** in the Teleframe package. The owner asked for: "we need a way to make bot and user apps that are going to respond to some updates and or schedule telegram calls ... with data models database observers redis hot reload and whatever we did for this project until now".

The goal is a BOT/USER **APP FRAMEWORK** — apps an operator defines with a facade. Verify these three named halves, each with exact absolute `path:line` citations:

**A) DATA MODELS for apps.**
- Is there a persistence layer for app definitions / app state? Search `src/Laravel/Migrations/` and `src/Laravel/Models/` for anything app-framework related (grep for `app`, `apps`, `tf_app`, `AppDefinition`, `AppState`, `app_call` — be careful, "apps" also means Telegram API apps).
- Is there a migration that stores app definitions in the DB, or does the framework keep app definitions in PHP code only (i.e. a class the user writes)? Answer definitively: are app definitions CODE-ONLY (a PHP class/closure registered through the facade) or DB-backed?
- If DB-backed: give the migration file:line, the table name, the columns, and the Eloquent model file:line. If code-only, say so explicitly and cite where the definitions live (`AppDefinition.php` etc.).
- Note the earlier prompt's suspicion: "a config key declared but not read" and "a test that does not run" are candidate defects — check whether any app-model code path is unreachable.

**B) DATABASE OBSERVERS.**
- Find Eloquent observers related to app/tenant lifecycle. Known: `src/Teleframe/AccountLifecycle/` emits `AccountAdded`/`AccountRemoved`/`BotAdded` lifecycle events. Verify with file:line: the observer class, what it observes (`TfAccount`?), and which events it emits.
- CRITICAL QUESTION: is the observer mechanism GENERAL (any registered observer/hook for any model, that an app could subscribe to) or is it a FIXED, APP-FRAMEWORK-SPECIFIC set of three events that an app cannot extend? Quote the deciding lines. This decides whether the owner's "database observers" phrase is met as a general capability or only as the package's own internal account/bot lifecycle.
- Also check `src/Teleframe/Stage/` (stage-state registry + middleware) — is that a general "react to DB state" seam an app can use? file:line.

**C) REDIS HOT RELOAD.**
- Find the hot-reload mechanism for apps. Look for a Redis pub/sub channel, a reload signal, `AccountLifecycle`'s "best-effort reload signal on the bus reload channel for daemons", and any `HotReload`/`Reload*` classes. grep for `reload` (case-insensitive) across `src/Teleframe/App/`, `src/Teleframe/AccountLifecycle/`, `src/Teleframe/Bus/`.
- Determine: can a host PUBLISH a reload that a running daemon/app picks up so a changed app definition takes effect WITHOUT a restart? file:line for both the publish side and the subscribe/consume side.
- Report the exact Redis key/channel name, and whether the key is read at all (a declared-but-never-read key is a defect — check with a grep for the constant's literal value across all of `src/` and `tests/`).
- Is the reload best-effort/silent (swallowed) or loud on failure? Quote it.

Return a compact structured report: verdict VERIFIED / PARTIAL / ABSENT for each of A, B, C, each with file:line and verbatim quotes of the deciding lines. Explicitly separate "real and complete" from "partly deferred" and "declared but never read". List anything you could NOT verify. Be adversarial; do not assert without a citation.

I'll start by exploring the repository structure to understand the layout, then dig into each of the three halves.

A `src/Teleframe/App/` directory exists. Let me explore it and the other target directories in parallel.

Note: `2026_09_09_000200_create_telegram_apps_table.php` is likely Telegram API apps, not app-framework. Let me read the App framework files.

`telegram_apps` is a credential vault, not app definitions. Now let me sweep for any app-framework DB persistence and read the rest of the App module.

No app-definition migration exists. Let me read the facade, provider, config, and command.

App definitions are config-seeded into an in-memory registry. Let me read the config file and the support/runtime classes fully.

Note `AppSupport::REGISTRY_KEY` exists as a constant while the provider uses a private literal. Let me check whether these constants are actually read anywhere.

`AppSupport::REGISTRY_KEY` is a dead constant (provider has a private literal duplicate). Now part B — the observer.

Now the decisive question for B: is the observer general? Let me check `TfAccount`'s wiring and the `Stage` seam.

Two key findings emerging. Let me read the config's "INERT" comment and the daemon's subscribe side.

The config's `reload_channel` is *self-documented* as INERT. Now the critical C question: does any reload path reload **app definitions**, or only the account registry?

Confirmed: **zero** reload references in `src/Teleframe/App/`. Let me verify what `HotReloadLiveTest` actually covers, and examine the `Stage` seam.

`Stage` is a form-flow registry, not a DB observer. Let me confirm that and read the second observer plus the App runtime/responder.

Let me check the design doc for explicitly deferred scope, and verify the facade contract test's claim.

Decisive: the design doc explicitly defers app hot-reload to "Wave 2". Let me read those exact lines and check for persistence scope.

Let me check the design doc on persistence, verify the hot-table claim, and inspect the INERT-config test.

Let me verify the hot-table contract and check the remaining app config keys are actually read.

Let me verify precisely whether the app `schedules_dsn` / `schedules_task_queue` keys are read.

Let me check the config-key gate (which should catch declared-but-never-read keys) and confirm what `Teleframe::observe()` actually is.

I have everything needed. Here is the audit.

---

# V1.6 — Bot/user app framework: audit of A / B / C

**Repo:** `/home/me/Documents/projects/teleframe` @ `main` (only `AGENTS.md` dirty; I made no edits, ran no git writes, no full suite).
**Module under test:** `src/Teleframe/App/` (12 files) + `src/Laravel/AppServiceProvider.php` + `src/Laravel/Facades/TelegramApp.php`.

## Summary

| Half | Verdict | One-line reason |
|---|---|---|
| **A) Data models for apps** | **ABSENT** (deliberate, code-only by design) | Zero migrations, zero Eloquent models for app definitions. Registry is a process-local `array` seeded from `teleframe.app.apps` config. |
| **B) Database observers** | **PARTIAL** | Real and working, but **FIXED** to `TfAccount` + 3 events. Not a general observer seam an app can extend. `Stage/` is a form-flow, not a DB seam. |
| **C) Redis hot reload** | **PARTIAL** — works for *accounts/routing*, **ABSENT for apps** | A real reload channel exists and is consumed, but its `kind` filter is `accounts`/`routing` only. App hot-reload is explicitly deferred to "Wave 2". |

---

## A) DATA MODELS — VERDICT: ABSENT (code-only, by design)

### Definitive answer: app definitions are **CODE-ONLY / CONFIG-ONLY**. There is NO DB persistence for them.

**Negative evidence (the whole migration + model surface):**
- `src/Laravel/Migrations/` — 29 files; the only app-ish name is `2026_09_09_000200_create_telegram_apps_table.php`, and it is the **credential vault for my.telegram.org API apps, not app definitions**:
  > `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php:10` — `* Credential vault (apps): one row per my.telegram.org application.`
  > `:20` — `Schema::create('telegram_apps', …)` with columns `id, label, owner_type, owner_id, api_id, api_hash, timestamps`.
- `src/Laravel/Models/` contains exactly **two** models: `TfAccount.php`, `UpdateRoutingRule.php`. No app model.
- Grep for `tf_apps|tf_app_|apps_table|app_definitions|AppDefinition|AppState` across all migrations + `src/Schema/` returns **one** hit, and it is just a filename allow-list entry, not a definition store:
  > `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php:176` — `'2026_09_09_000200_create_telegram_apps_table.php',`

**Where definitions actually live (positive citations):**
- The definition value object: `/home/me/Documents/projects/teleframe/src/Teleframe/App/AppDefinition.php:17` `final class AppDefinition` — "Plain data only — no container, no facade, standalone-smoke-green" (`:12`).
- The store is an **in-memory array**, not a table:
  > `/home/me/Documents/projects/teleframe/src/Teleframe/App/AppRegistry.php:22-23`
  > ```php
  > /** @var array<string, AppDefinition> */
  > private array $apps = [];
  > ```
- It is seeded from **config** at container-resolve time:
  > `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php:155-157`
  > ```php
  > $this->app->singleton(self::REGISTRY_KEY, static function () use ($config): AppRegistry {
  >     $registry = new AppRegistry;
  >     foreach ((array) ($config->get('teleframe.app.apps') ?? []) as $row) {
  > ```
  Declared at `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php:40` — `'apps' => [ … ]` (shipped as an all-commented empty array, `:41-50`).
- Owner-facing facade: `/home/me/Documents/projects/teleframe/src/Laravel/Facades/TelegramApp.php:88` `class TelegramApp extends Facade`, accessor `AppSupport::SERVICE_KEY` (`:92`).

**Adversarial note on scope:** this is *not* a stub or a TODO — the design doc never scoped app persistence at all. Grep for `persist|data model|code.only|in.memory|not persisted` over `docs/superpowers/plans/2026-09-24-bot-app-framework-design.md` returns **no** persistence item. The "Done" statement is explicitly the facade surface:
> `…2026-09-24-bot-app-framework-design.md:393-397` — "**Done = the verbatim's area-5:** a developer defines a bot or user app in plain PHP … and *"just give me a facade in codes to call for what i want from it"* is literally `TelegramApp::…`"

So A is a **scoping gap against the owner's phrasing** ("data models"), not an implementation failure. The framework is real and complete for the facade program; the DB half of the owner's sentence does not exist.

### Unreachable / dead code found in A

1. **Dead constant — `AppSupport::REGISTRY_KEY` is declared but never read.**
   > `/home/me/Documents/projects/teleframe/src/Teleframe/App/AppSupport.php:35` — `public const REGISTRY_KEY = 'teleclient.app.registry';`
   
   Grep for `AppSupport::REGISTRY_KEY` across `src/` **and** `tests/` → **zero** references. The provider carries a private duplicate literal instead:
   > `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php:68` — `private const REGISTRY_KEY = 'teleclient.app.registry';`
   
   And its docblock is now factually **stale**:
   > `AppServiceProvider.php:63-66` — "…the registry key stays a literal here until AppSupport grows a REGISTRY_KEY constant — the string is the contract"
   
   `AppSupport` **does** grow the constant; the provider never switched. The *seam itself is fine* (the literal string is bound at `:155` and resolved in tests), so this is cosmetic debt, not a broken container key.

2. **Facade docblock example is semantically wrong** (signature-valid, argument-incorrect). The facade claims mechanical checking:
   > `TelegramApp.php:26-27` — "EVERY EXAMPLE BELOW IS EXECUTABLE AND IS CHECKED MECHANICALLY (TelegramAppFacadeContractTest resolves every `@method` line in this docblock, and every static call site in it, against AppRuntime)"
   
   But the example at `TelegramApp.php:44` passes an **account id into the peer slot**:
   > `TelegramApp.php:44` — `$recent = TelegramApp::read($u->accountId, 20);`
   
   The real signature's first parameter is `$peer`, not `$accountId`:
   > `AppRuntime.php:142` — `public function read(int|string|array $peer, int $limit = 50, ?AppMode $mode = null, int $offsetId = 0): array`
   
   The `@method` line itself is correct (`TelegramApp.php:78` — `read(int|string|array $peer, …)`), and the contract test only checks **names**, not argument semantics:
   > `tests/App/TelegramAppFacadeContractTest.php:74-77` — `foreach ($annotated as $method) { … $target->hasMethod($method), … }`
   
   So the guarantee is narrower than advertised. Copied verbatim, the owner's flagship example reads history for *peer == accountId*.

---

## B) DATABASE OBSERVERS — VERDICT: PARTIAL (real, but FIXED and NOT app-extensible)

### The observer is real, wired, and load-bearing

- **Observer class:** `/home/me/Documents/projects/teleframe/src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php:32` `final class AccountLifecycleObserver`
- **What it observes:** `TfAccount` only. Handlers are typed to that one model — `:52` `created(TfAccount $account)`, `:57` `updated(...)`, `:62` `deleted(...)`.
- **Where it is wired (model-owned, not provider):**
  > `/home/me/Documents/projects/teleframe/src/Laravel/Models/TfAccount.php:82-85`
  > ```php
  > protected static function booted(): void
  > {
  >     self::observe(AccountLifecycleObserver::class);
  > }
  > ```
- **Events emitted** (`emit()`, `:101-119`):
  > `:112` — `$this->events->dispatch(new AccountRemoved($accountId, $kind, $label, $change));`
  > `:117-119` — `$this->events->dispatch($kind === TfAccount::KIND_BOT ? new BotAdded($accountId, $label, $change) : new AccountAdded($accountId, TfAccount::KIND_ACCOUNT, $label, $change));`
  
  Classes: `AccountLifecycle/AccountAdded.php`, `AccountRemoved.php`, `BotAdded.php`.
- **A second observer exists**, for routing rules: `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php:777` — `UpdateRoutingRule::observe(RoutingSettingsObserver::class);` (`src/Teleframe/Ingest/RoutingSettingsObserver.php:36`).

### THE CRITICAL ANSWER: FIXED, not general. An app cannot extend it.

There is **no observer registry, no subscription API, no host-registration hook**. The entire `observe()` surface in `src/` is exactly two hardcoded call sites:

```
src/Laravel/Providers/TeleframeServiceProvider.php:777: UpdateRoutingRule::observe(RoutingSettingsObserver::class);
src/Laravel/Models/TfAccount.php:84:                       self::observe(AccountLifecycleObserver::class);
```

The deciding lines:
> `TfAccount.php:21-24` — "The lifecycle observer (AccountLifecycleObserver) is registered through the model's own `booted()` hook — Cycle-4 wiring is **model-owned**, the provider does NOT observe (documented in the Cycle-4 RFC)."

The observer is also **not container-registered as a service** — it is resolved by class name string only, and its `$events` dispatcher is constructor-injected, defaulting to `null`, which silently disables all three events:
> `AccountLifecycleObserver.php:103-105`
> ```php
> if ($this->events === null) {
>     return;
> }
> ```
>
> (`TfAccount::booted()` passes only the class name, so Laravel's container builds it with the `null` default at `:49` `private readonly ?Dispatcher $events = null`.) So a bare `TfAccount` write with no container-provided `Dispatcher` publishes **no** lifecycle events at all.

**Consequence for the owner:** "database observers" is met only as the package's **own internal account/bot lifecycle** — a fixed, three-event, one-model mechanism. An app author wanting "react when *my* table changes" must write and register their own Eloquent observer by hand; the framework offers no seam for it. Note the events themselves (`AccountAdded` etc.) are plain public classes, so an app *can* listen for them via Laravel's `Event::listen` — that is ordinary framework behaviour, not something this module provides.

### `src/Teleframe/Stage/` — NOT a "react to DB state" seam

It is a **multi-step conversational form-flow** state machine, backed by PSR-16, not Eloquent and not an observer mechanism:
> `/home/me/Documents/projects/teleframe/src/Teleframe/Stage/StageState.php:9-12` — "Per-account stage state (Phase 5e, Q17). Purely PLAIN ARRAYS — never serialized objects — persisted through any **PSR-16** store, so a restart over a filesystem/redis store resumes the exact flow with zero loss."
> `/home/me/Documents/projects/teleframe/src/Teleframe/Stage/StageState.php:30` — `public const KEY_PREFIX = 'teleframe.stage.state.';`
> `/home/me/Documents/projects/teleframe/src/Teleframe/Stage/StageRegistry.php:9-10` — "Registry of active StageSets (Phase 5e). Mirrors the HandlerMatcher constructor grammar…"
> Plus `StageMiddleware.php`, `StageFormRequest.php`, `StageValidator.php`, `StageSet.php`, `Exceptions/`.

An app can reuse it as a flow-progress store, but it reacts to **conversation turns**, not to database mutations. **No file in `src/Teleframe/Stage/` observes a model.**

**B is PARTIAL:** the mechanism is real and correct for its narrow purpose, but "database observers" as a *general app-facing capability* is **ABSENT**.

---

## C) REDIS HOT RELOAD — VERDICT: PARTIAL (real channel; **no app-definition reload**)

### The channel is real and IS read

- **Exact name:** `/home/me/Documents/projects/teleframe/src/Teleframe/Bus/StreamSchema.php:28` — `public const RELOAD_CHANNEL = 'tg:bus:reload';`
- **It is read** — bound/asserted, not a phantom: `tests/Bus/StreamSchemaTest.php:20` — `self::assertSame('tg:bus:reload', StreamSchema::RELOAD_CHANNEL);` plus live subscribes in `tests/Control/AccountLifecycleObserverTest.php:47`, `DaemonLiveReseatTest.php:205`, `DaemonAutoRegistrationTest.php:214`.

### Publish side (works, best-effort)

> `/home/me/Documents/projects/teleframe/src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php:88-93`
> ```php
> $redis->publish(StreamSchema::RELOAD_CHANNEL, json_encode([
>     'kind' => self::RELOAD_KIND,      // 'accounts'
>     'account_id' => (int) $account->id,
>     'change' => $change,
> ], JSON_THROW_ON_ERROR));
> ```
> A second publisher: `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateRoutingCache.php:66-69` — publishes `{'kind' => 'routing', 'account_id' => …}` on the same channel.

### Subscribe side (works, best-effort)

> `/home/me/Documents/projects/teleframe/src/Laravel/Console/DaemonCommand.php:462-464`
> ```php
> $this->busAdapter()->subscribe(StreamSchema::RELOAD_CHANNEL, function (string $channel, string $payload): void {
>     $this->noteReloadPayload($payload);
> });
> ```

### THE DECIDING CONSTRAINT: the kind filter excludes apps

> `/home/me/Documents/projects/teleframe/src/Laravel/Console/DaemonCommand.php:482-484`
> ```php
> if (is_array($decoded) && ($decoded['kind'] ?? null) === AccountLifecycleObserver::RELOAD_KIND) {
>     $this->reloadRequested = true;
> }
> ```
> The consumer accepts **`accounts`** only. `routing` publishes on the channel, and this consumer ignores it. No `apps` kind is published or consumed anywhere.

**And there is no reload machinery in the App module at all:**
> `grep -rniE "reload|hot.?reload" src/Teleframe/App/` → **zero matches (exit 1)**.

The `HotReloadLiveTest` that exists is about **routing rules**, not apps:
> `/home/me/Documents/projects/teleframe/tests/Ingest/HotReloadLiveTest.php:29-33` — "an operator toggles one peer `store_only↔act_on` in the DB, the daemon's same built-ingester seam re-reads via the `tg:routing:rules:{account}` hash refreshed by RoutingSettingsObserver… with ZERO restart."

### Deferred, explicitly and in writing

> `docs/superpowers/plans/2026-09-24-bot-app-framework-design.md:375-377` — "**Not in the slice:** multi-account app farms, **`'apps'` hot-reload kind**, passport login flow, AI provider wiring…"
> `:381` — "**Wave 2 — farms + hot reload:** … `'apps'` reload kind on `tg:bus:reload` (daemon reseat pattern, handlers.md §7)…"
> `:464-466` — "**Hot reload participation** (§6 Q5): `'apps'` kind on `tg:bus:reload` is **wave 2** — slice registrations are boot + programmatic (still hot via the shared table, which is read live at dispatch)."

**What *is* hot for apps today** (the in-process substitute — real, but not Redis):
> `/home/me/Documents/projects/teleframe/src/Teleframe/Handler/HandlerRegistry.php:30-33` — "The process-wide handler table. Registrations made through this instance are **hot**: dispatch-time matchers (HandlerMatcher + EchoEliminator) read the table live, so accounts, bots and handler routes added at runtime are picked up without restart by every already-running consumer."
> `/home/me/Documents/projects/teleframe/src/Teleframe/App/AppResponder.php:16-18` — "Registrations are hot — the shared table is read live at dispatch, so an app installed at runtime is picked up by every already-running consumer without restart."

So: `TelegramApp::define()` called **in the same process** is live, but there is **no cross-process Redis signal** to make a *changed* app definition take effect without a restart. Worse, change is structurally impossible after registration: `AppRegistry` is first-exact-match and refuses redefinition —
> `/home/me/Documents/projects/teleframe/src/Teleframe/App/AppRegistry.php:36` — `throw new AppException("App [{$name}] is already defined; a name is first-exact-match and is never redefined.");`
and the handler table is **append-only with no removal API**:
> `/home/me/Documents/projects/teleframe/src/Teleframe/App/AppResponder.php:21-26` — "The shared hot table is append-only by design (the shipped HandlerRegistry has no removal API and is deliberately untouched: hard rule)… Rewriting the shared table would be an engine change this module never makes."

`uninstall()` only **counts** tagged rows; it removes nothing:
> `/home/me/Documents/projects/teleframe/src/Teleframe/App/AppResponder.php:94-97`
> ```php
> public function uninstall(string $name): int
> {
>     return $this->taggedCount($name);
> }
> ```

### Loud or silent? — **Silent / swallowed, by explicit design**

> `/home/me/Documents/projects/teleframe/src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php:94-98`
> ```php
> } catch (\Throwable) {
>     // Bus redis down mid-publish (predis ConnectionException, phpredis
>     // RedisException, …) — the reload signal is best-effort; an account
>     // write must never hard-fail on the bus (W-13).
> }
> ```
> `:80-86` — if no redis resolves, `publish()` `return`s; events still fire.
> `/home/me/Documents/projects/teleframe/src/Laravel/Console/DaemonCommand.php:465-467` — `catch (Throwable) { // no loopback-capable bus → rely on the per-rotation registry re-read }`
> `:476-480` — a malformed payload is `return`ed on `JsonException`.

Also honest and worth quoting — the subscribe is often **inert in production**:
> `DaemonCommand.php:452-457` — "when the bus honors the loopback `subscribe()` semantic… **A real pub/sub loop needs its own process (LaravelRedisAdapter refuses)**, so failures are swallowed — the registry re-read in `reseatAccounts()` is the no-restart path."

The no-restart guarantee for **accounts** therefore comes from the per-rotation re-read (`reseatAccounts()`, `:498-503`), not from pub/sub.

---

## "Declared but never read" — the earlier prompt's suspicion: CONFIRMED, but *governed*

The suspicion is **true and it is in the Bus block, not the App module**:

> `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php:307-313` — "ONLY `connection` is read… `stream` / `group` / `reload_channel` / `redis_client` are **INERT (dead-config audit 2026-09-27: declared, documented, READ BY NOTHING)**."
> `:330-331` — `// INERT — read by nothing; the reload channel is StreamSchema::RELOAD_CHANNEL.` / `'reload_channel' => StreamSchema::RELOAD_CHANNEL,`

Grep for `teleframe.bus.reload_channel` in `src/`: **no reader** — the code uses `StreamSchema::RELOAD_CHANNEL` directly. I.e. editing that config row changes nothing at runtime.

**However this is not hidden rot** — it is allow-listed and gate-enforced:
> `/home/me/Documents/projects/teleframe/tests/Config/ConfigKeyRegistry.php:246-252`
> ```php
> public const DEAD = [
>     'teleframe.bus.group',
>     'teleframe.bus.redis_client',
>     'teleframe.bus.reload_channel',
>     'teleframe.bus.stream',
>     'teleframe.tstore.bucket_prefix',
> ];
> ```
plus an honesty check that a key's comment must *say* it is dead: `ConfigKeyRegistry.php:451-472` (`marksAsDishonest()`, markers `'dead'`, `'inert'`, `'read by nothing'`, …), enforced by `tests/Config/DeadKeyRegressionTest.php` + `DeclaredKeyCoverageTest.php`.

**Two things the suspicion got slightly wrong:**
1. `tests/Console/IngestCommandTest.php:35-42` (`test_config_bus_section_is_sourced_from_stream_schema`) **does run** and **does assert** the inert keys — it is a "test that does not run"? **No.** It runs; it merely pins *documentation* (config == constant) and gives false assurance that these are tunable. Not a broken test, a misleading one.
2. The **App module's** config keys are all genuinely read: `teleframe.app.apps` (`AppServiceProvider.php:157`), `teleframe.app.schedules` (`:217`), `teleframe.app.schedules_dsn` (`:241`), `teleframe.app.schedules_task_queue` (`:259`), `teleframe.app.transport` (`:180`). The docblock at `config/app.php:70-72` claims the task-queue key is "Read by the provider" — **that claim is true**; this class of defect was already fixed for apps. `AppSupport::REGISTRY_KEY` (§A) is the only app-side dead declaration.

---

## Real and complete vs. partly deferred vs. absent

**Real and complete**
- Facade-first app definition + declarative trigger grammar: `Facades/TelegramApp.php:88`, `AppDefinition.php:39`, `AppTrigger`, `AppResponder.php:60`.
- Reachability in every consuming process (a previously-broken path, fixed): `AppServiceProvider.php:127-144` `installTriggers()` in `boot()`; regression tests `tests/App/AppReachabilityInDaemonProcessTest.php:108,148`, `AppReachabilityUnconfiguredBootTest.php:56`, `AppReachabilityIntakeTest.php`.
- Scheduled calls: `AppCallSpec::installSpec` → `SchedulePublisher`; driver wiring + loud refusal `AppServiceProvider.php:214-265`; `AppRuntime::runCall()` rethrows (`AppRuntime.php:267-278`).
- Account lifecycle observer + reload publish/consume, both covered by tests (`tests/Control/AccountLifecycleObserverTest.php:93,152,365`).
- In-process hot handler table: `HandlerRegistry.php:30-33`.

**Partly deferred (documented, with a wave assignment)**
- App hot-reload via Redis: design doc `:375`, `:381`, `:464-466` → **Wave 2**.
- Multi-account app farms, `TemporalAppScheduler`, `AppAiBridge`, trigger command-sugar: design doc `:375-377`, `:386-391`.
- `uninstall()` is a counting stub, not a removal: `AppResponder.php:94-97`.

**Absent**
- Any app persistence layer (migration/model/table) — §A.
- Any general/registrable DB-observer seam for apps — §B.
- Any `'apps'` reload kind on `tg:bus:reload` — §C.
- Any `HotReload`/`Reload*` class in `src/` (only the test filename `tests/Ingest/HotReloadLiveTest.php`, routing-scoped).

---

## Could NOT verify (stated, not guessed)

1. **Runtime behaviour** — no test suite, no `composer verify`, no container boot. All conclusions are static-read only. In particular I did not execute the `ConfigKeyRegistry` dead-key gates, so I cannot confirm they currently *pass*, only that the declarations and allow-list exist as quoted.
2. **`telegram_apps` semantics at runtime** — I confirmed the migration's intent from its docblock/columns; I did not trace every reader of the `Vault\TelegramApp` model.
3. **Whether `teleframe:app register`'s process actually still installs** — I read `AppServiceProvider::installTriggers()` and the idempotence comment (`:140-141`) but did not run `tests/App/AppCommandTest.php`.
4. **Whether a host's `teleframe.app.apps` closures survive config caching** — `config/app.php:33-34` states "config files are executed PHP, so closures are legal rows". I did not test a `config:cache` round-trip, which is a well-known way to break closure config values. **This is a real untested risk I flag rather than assert.**
5. **`LaravelRedisAdapter` loopback `subscribe()` semantics** — `DaemonCommand.php:456` asserts it "refuses"; I did not read the adapter to confirm, so the daemon's *live* (vs. per-rotation) reload path is unverified.
6. **Git history** — read-only audit of the working tree; I did not check whether A/B/C were once more complete and regressed, and made no `git log`/`git show` calls.
