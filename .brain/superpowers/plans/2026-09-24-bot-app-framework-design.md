# Plan — Bot/User App Framework: declarative apps (triggers → shipped pipeline, scheduled calls → schedule seam) + one facade (OO, PHP/Laravel)

> **Date:** 2026-09-24 · **Status:** DESIGN (Cycle 12, deliverable area 5)
> **Provenance:** verbatim `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:68-77`
> (*"we need a way to make bot and user apps that are going to respond to some updates and or
> schedule telegram calls they do"* … *"saying something in chats triggers our bots"* …
> *"it's a core package that is going to let me make programs of telegram using it … just give me
> a facade in codes to call for what i want from it"*); mission contract
> `docs/verbatim-goals.md` (area 5).
> **Parallel spec:** `docs/superpowers/specs/2026-09-24-bot-app-framework-gap-analysis.md`
> (gaps G1–G7 — this plan derives from its gap IDs; implementation starts only after the user's
> decision on its §6 asks).
> **Extends:** `docs/.../2026-09-20-telegram-store.md` (TStore waves 1–9, S1–S11 discipline),
> `docs/.../2026-09-24-notification-core-design.md` + `2026-09-24-backup-store-remainder-design.md`
> (the facade/compose-not-own pattern + the schedule-seam + plain-PHP-core pattern), `docs/handlers.md`
> (the handler substrate).
> **This module = a THIN declarative crust over the shipped substrate — NOT an engine rebuild.**

## 0. The problem, restated in this repo's terms

Today "making a bot program" means hand-wiring: a host calls
`Teleframe::onMessage()`/`observe()` itself, resolves `TeleframeClient::bot()`
or `user()` ad hoc, and — if it wants a *recurring* telegram call — hand-builds
an `installSpec` array against the `SchedulePublisher` seam with no app-level
naming, no mode mapping, no registry. What the verbatim demands is a **core
program surface**: a developer declares an **app** (name, mode `bot`|`user`,
chat triggers → handler callbacks, scheduled telegram calls) in plain PHP, the
framework **registers the triggers onto the SHIPPED handler pipeline** (no
engine edits), **composes the scheduled calls onto the EXISTING schedule seam**
(`app-call-{name}` installSpec, `NullSchedulePublisher` default), resolves the
**per-mode transport** at call time (ids/usernames only — never sessions), and
hands the developer **ONE code-facing facade** (`TelegramApp::define()`,
`TelegramApp::register()`, `TelegramApp::list()`, …). Everything below is
compose-not-own: every class plain-PHP constructible, zero facade calls inside
the core, standalone-smoke-green.

## 1. Namespace ruling + the OO shape

**RULING (namespace):** `MeRezaRezaei\Teleframe\App\` → `src/Teleframe/App/`
(PSR-4 root `MeRezaRezaei\Teleframe\` → `src/Teleframe/`, `composer.json`
autoload). **VERIFIED FREE**: `grep namespace MeRezaRezaei\\Teleframe\\App`
over `src/` → 0 hits; no `src/Teleframe/App/` directory exists. Candidates
ruled out:

- `Teleframe\BotApp` / `Teleframe\UserApp` — the verbatim's own words are
  *"bot **and** user apps"* (`:68`) under ONE roof; splitting the surface into
  two namespaces would fork the facade and the registry. One surface, one mode
  enum.
- `Teleframe\TelegramApp` — **collides with the shipped Vault model**
  `Vault\TelegramApp` (API-app credentials, `src/Teleframe/Vault/TelegramApp.php`,
  consumed by `LoginCommand.php:43-48`). Same short noun, different meaning;
  a module namespace must not squat on it.
- `Teleframe\Programs` / `Teleframe\Apps` — "programs of telegram" is the
  verbatim's metaphor, not a namespace; plurals against the singular-tenant
  precedent (`Notify`, `Store`, `Handler`, `Control`).
- `Bot\` / `UserApp` — `src/Bot/` already owns the Bot API transport +
  generated methods and is bot-only; the verbatim demands both modes.
- `App\` wins: it reads as "an app built ON teleframe", names the verbatim's
  core-package colloquialism, is free, and groups definition + respond +
  scheduled-call + registry under one roof. (The facade short-name
  `TelegramApp` lives in `Laravel\Facades`, a distinct FQCN from the Vault
  model — noted in the spec §7; `AppDefinition` is the module's noun for a
  program.)

Layers (mirroring the compose-not-own facade rule; every core class
plain-PHP constructible, zero container/facade calls inside — the
standalone-smoke gate):

```
Facade surface               Orchestrator              Declarative data          Existing seams (NOT rebuilt)
Facades\TelegramApp ───────▶ AppRuntime ────────────▶ AppMode (enum) ──────────▶ HandlerRegistry::on/onMessage
   (Laravel sugar)           (register/installCalls/   AppDefinition               (+ $tag 'app:{name}')
Teleframe::app() ──────────▶  runCall)                 AppTrigger                    └▶ UpdateDispatcher (unchanged)
   (compose-not-own face)                            
AppCommand (CLI) ──────────▶ AppTransportResolver ───▶ AppCall                  ▶ SchedulePublisher seam (null|Temporal)
                               mode → scope            AppCallSpec ──installSpec──▶   'app-call-{name}' payload
Provider bindings ─────────▶ AppRegistry (name⇒def)    AppSupport (bind keys)      ▶ TeleframeClient::user/bot/botMtproto
   teleclient.app.*                                                                   ├▶ Core/Methods catalog (runCall target)
                                                                                     └▶ vault scopes (sessions at call time)
```

**RULING (no engine rebuild — hard):** `HandlerRegistry`, `HandlerMatcher`,
`UpdateDispatcher`, `Pipeline`, `HandlerSink`, `Update` are NOT edited.
`AppResponder` only *registers onto* the shared registry using the shipped
grammar and the shipped `$tag` pass-through (`HandlerRegistry.php:61-69`);
dispatch runs the shipped `UpdateDispatcher` byte-for-byte. The scheduled-call
path rides the existing `SchedulePublisher` seam exactly like
`BackupScheduleSpec`/`NotifyCommand::schedules()` did; `NullSchedulePublisher`
stays the default.

**RULING (the ONE facade):** `Facades/TelegramApp` IS the facade — accessor
`AppSupport::SERVICE_KEY` (`teleclient.app.service`), aliased `TelegramApp` in
`composer.json extra.laravel.aliases` (Notify/StoreBackup precedent; the
archive engine keeps its own `TStore` facade — compose-not-own: one facade per
service). `Teleframe::app()` is the compose-not-own face on the one-class
`Teleframe` facade for engine-style callers (mirrors `store()` :
`Teleframe.php:241`, `storeBackup()` :262; `__call` one-hop :335 covers the
rest). The verbatim's *"just give me a facade in codes"* (`:76`) reads as the
named facade; the compose-not-own face is the architect convenience.

## 2. Full class list (one line each)

**`src/Teleframe/App/` (11 classes + 1 enum):**

| Class | Purpose | Key methods |
|---|---|---|
| `AppMode` (enum) | backed `bot`\|`user` — one roof for both app kinds | `transportName(): string` |
| `AppTrigger` (final) | ONE declarative trigger: shipped matcher grammar (\*, exact, `Foo*`, `/start %s` — zero extras) → handler callback | `toArray(): array` |
| `AppCall` (final) | ONE scheduled telegram call: name, intervalSeconds, catalog method, params | `toArray(): array` |
| `AppDefinition` (final) | immutable declarative app: name, mode, triggers, calls (the program) | `define(string $name, AppMode $mode, array $triggers = [], array $calls = []): self`, `triggerFor(string): ?AppTrigger` |
| `AppRegistry` (final) | name ⇒ `AppDefinition`; first exact-match + hot table (add at runtime) | `define(AppDefinition): self`, `resolve(string): AppDefinition`, `all(): array` — unknown name → `AppException` (loud, `BotMap::for()` posture) |
| `AppResponder` (final) | the app→pipeline registration bridge (G3): registers each trigger onto the SHIPPED `HandlerRegistry` under `tag 'app:{name}'` | `install(AppDefinition, HandlerRegistry): int` (count installed), `uninstall(string $name, HandlerRegistry): int` |
| `AppCallSpec` (final) | builds the `SchedulePublisher->install()` payload from an app's calls (G4) | `installSpec(AppDefinition): array`, `callId(AppDefinition, AppCall): string` |
| `AppTransportResolver` (final) | mode → scope at call time (G5); injectable for tests | `resolve(AppMode): mixed` (bot → `TeleframeClient::bot()`, user → `TeleframeClient::user()`), `resolveFor(AppDefinition): mixed` |
| `AppRuntime` (final) | **the orchestrator**: register apps, install calls onto the schedule seam, run one call, resolve transports | `register(AppDefinition): string`, `installCalls(): array` (per-schedule status), `runCall(string $app, string $call): mixed`, `registry(): AppRegistry`, `responder(): AppResponder`, `schedules(): SchedulePublisher` |
| `AppSupport` (final) | plain-PHP bind-key anchor (Notify `FacadeSupport` precedent) | consts `SERVICE_KEY`, `SCHEDULES_KEY`, `TRANSPORT_KEY` |
| `AppCommand` (final) | artisan `teleframe:app {action}`: `register` (re-register all defined apps), `list` (registry), `calls` (installSpec preview + install), `run` (`--app= --call=` offline probe) | `handle(): int` (NotifyCommand pattern: ACTIONS + match + RuntimeException → error + FAILURE) |
| `AppException` | domain exception: unknown app/call, refused transport, failed schedule install | — |

**`src/Laravel/` touchpoints (OWN provider + OWN config — the LOCKED
`TeleframeServiceProvider.php`/`config/teleframe.php` are NEVER touched):**

| Class/file | Purpose |
|---|---|
| `src/Laravel/Facades/TelegramApp.php` | THE facade: accessor `AppSupport::SERVICE_KEY`; static `define()/register()/list()/calls()/runCall()/service()` (Notify facade pattern `src/Laravel/Facades/Notify.php:39-44`) |
| `src/Laravel/AppServiceProvider.php` | self-contained wiring: `mergeConfigFrom(.../config/app.php, 'teleframe.app')`; 3 bind keys; boot: seed `teleframe.app.apps` into the registry + publish config + register `AppCommand` (NotifyServiceProvider/StoreBackupServiceProvider pattern) |
| `src/Laravel/config/app.php` | OWN config `teleframe.app.*` (below §7) |
| `src/Teleframe/Teleframe.php` (edit) | `app(): AppRuntime` compose-not-own face (one method; the `__call` one-hop already forwards the rest) |
| `composer.json` (edit) | `extra.laravel.providers` += `AppServiceProvider`; `extra.laravel.aliases` += `"TelegramApp": ...Facades\TelegramApp` |
| `bin/standalone-smoke.php` (edit) | new `App\` block — every class plain-PHP constructible |

## 3. The facade surface (what the rest of the app calls)

```php
<?php
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use MeRezaRezaei\Teleframe\App\{AppCall, AppDefinition, AppMode, AppRuntime, AppSupport, AppTrigger};

/**
 * @method static AppDefinition define(string $name, AppMode $mode, array $triggers = [], array $calls = [])
 * @method static string register(AppDefinition $app)          // → AppRuntime::register
 * @method static array list()                                  // registry rows
 * @method static array calls()                                 // installSpec preview for all registered apps
 * @method static mixed runCall(string $app, string $call)      // offline/on-demand scheduled-call probe
 * @method static AppRuntime service()
 */
class TelegramApp extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AppSupport::SERVICE_KEY;
    }
}
```

Usage sketch — the verbatim's program surface (`:68-77`):

```php
use MeRezaRezaei\Teleframe\Laravel\Facades\TelegramApp;
use MeRezaRezaei\Teleframe\App\{AppCall, AppMode, AppTrigger};
use MeRezaRezaei\Teleframe\Handler\Update;

$respond = AppTrigger::on('updateNewMessage', function (Update $u): void {
    // $u->array carries the message; reply through the facade when the app
    // owns a send-capable scope — the AI read/answer case is EXACTLY this
    // trigger + a send (LLM wiring stays host-owned, wave 3 AppAiBridge).
    if (($u->array['message']['text'] ?? '') === '/ping') {
        TelegramApp::service()->sendPong($u->accountId);   // host closure owns the actual send
    }
});

TelegramApp::define('echo-bot', AppMode::Bot,
    triggers: [$respond],
    calls:    [AppCall::every('status-ping', 3600, 'messages.sendMessage', ['peer' => '@ops', 'message' => 'alive'])],
);
TelegramApp::register(TelegramApp::list('echo-bot'));

TelegramApp::calls();                          // installSpec preview: app-call-status-ping
TelegramApp::runCall('echo-bot', 'status-ping'); // invoke the catalog method now (offline probe)
```

Plain-PHP hosts call `AppRuntime` directly (same constructor-injected seams);
the facade is Laravel sugar. The `AppDefinition` type carries ONLY declarative
data — a host may also seed apps via `teleframe.app.apps` config rows (§7),
registered at provider boot (G6).

## 4. The respond path chain (chat triggers → the SHIPPED pipeline)

RULING: an app responds **through the exact shipped handler machinery** — the
app surface only adds registration. Chain:

```
update arrives (bus entry OR UpdateStored event)
  └─ Update::fromBus / Update::fromMirror           [EXISTS — the ONE uprate]
       └─ UpdateDispatcher::dispatch(Update)        [EXISTS — unchanged]
            ├─ EchoEliminator → ReplayDedup onion   [EXISTS — pipeline + middleware]
            ├─ HandlerMatcher over SHARED HandlerRegistry
            │     └─ FIRST-MATCH-WINS now includes
            │          {match: 'updateNewMessage', handler: <app callback>,
            │           priority, onOwn, tag: 'app:echo-bot'}            [AppResponder::install — the ONLY new step]
            └─ terminal invoke (DI-flavored: Update / ValidatedUpdate /
                 TelegramContext / container params / %s arg)            [EXISTS — UpdateDispatcher::invoke]
```

- `AppResponder::install()` loops `AppDefinition::triggers()` →
  `HandlerRegistry::on($trigger->match, $trigger->handler, $trigger->priority,
  $trigger->onOwn, 'app:'.$app->name)` — the `$tag` parameter is
  introspection/identity only (nothing in the pipeline reads it:
  `HandlerRegistry.php:61-69`), exactly what app scoping needs.
- Registrations are HOT: the shared registry is read live at dispatch time, so
  an app defined at runtime (config, CLI, or a Redis reload wave 2) is picked
  up by every already-running consumer without restart (handlers.md §7
  hot-table contract).
- App callbacks follow the substrate's handler forms: closure
  `fn (Update $u): void`, PSR-11-addressable invokable class, or
  `[Class::class, 'method']` (`UpdateDispatcher::resolve`).
- Echo elimination + replay dedup apply to app handlers automatically (they
  are the SAME pipeline) — an app that replies via the facade's send never
  re-triggers on its own echo (handlers.md §3).
- Synthetic offline drive for tests: `FakeDispatcher` (real registry, real
  onion, real matcher; only transport faked — handlers.md §4).

## 5. The scheduled-call path chain (apps schedule telegram calls)

RULING: an app's calls ride the **existing `SchedulePublisher` seam** with the
**`app-call-{name}` payload key**, exactly as `BackupScheduleSpec` did for
`backup-dump` and `NotifyCommand::schedules()` did for
`teleframe.notify.watchdog`. `NullSchedulePublisher` remains the default
(schedules off, `describe()` explains the Temporal rebind posture). Payload
shape (JSON on the wire):

```json
{
  "app-call-status-ping": {
    "interval_seconds": 3600,
    "activity": "telegram.app.run-call echo-bot status-ping",
    "app": "echo-bot",
    "call": "status-ping"
  }
}
```

Chain (run path):

```
AppRuntime::installCalls()
  └─ AppCallSpec::installSpec(AppDefinition)  → 'app-call-{name}' payload
       └─ SchedulePublisher::install($payload)   [EXISTS seam — null default returns 'skipped']
            └─ host activity fires 'telegram.app.run-call {app} {call}'
                 └─ AppRuntime::runCall($app, $call)
                      └─ AppTransportResolver::resolveFor(AppDefinition)   [mode → scope at call time]
                           └─ catalog method invoke (Core/Methods __callStatic / BotClient)  [EXISTS]
                                └─ PSR-3 error log + ALWAYS rethrow (queue/schedule host owns retry)
```

- `AppCall::every(name, intervalSeconds, method, params)` — `method` is a
  catalog name (e.g. `messages.sendMessage`, or a Bot API method for bot
  mode); `params` is `array<string, mixed>` (ids/usernames/peer refs — NEVER
  session strings). `runCall` resolves the app's mode transport and invokes;
  a `mode`-mismatched method refuses loud (`AppException`) in the slice
  (spec §6 Q4 recommended).
- `AppCommand calls --install` probes `install()`; `AppCommand run --app=
  echo-bot --call= status-ping` runs one call inline (the offline probe, no
  schedule host required). Unconfigured → transport resolution throws loud on
  first use (TStore posture), never silent-drop.
- Wave 2: a `TemporalAppScheduler` host adapter composed over the SAME
  `SchedulePublisher` seam (the `TemporalBackupScheduler` pattern,
  `StoreBackupServiceProvider.php:275-286`).

## 6. Transport/identity ruling (mode → scope, sessions stay credentials)

RULING (G5): an app's **mode maps to the shipped transport matrix**;
`AppTransportResolver` is the single seam:

| AppMode | Transport | Resolved via (existing) | Notes |
|---|---|---|---|
| `bot` | HTTP Bot API `BotClient` | `TeleframeClient::bot()` (`TeleframeClient.php:210-218`) | default token from host config; token *references* allowed, tokens never embedded in `AppDefinition` |
| `bot` (mtproto override, wave 2) | `BotAccountScope` | `TeleframeClient::botMtproto()` (:227+) | same posture |
| `user` | MTProto `UserAccountScope` | `TeleframeClient::user()` (:120-162) or vault `userFromVault` (:280) | default session via existing scope/vault rules; opaque `session_ref` (daemon pattern) |

- **App data carries ids/usernames only.** `AppTrigger`, `AppCall`, and every
  declarative field NEVER carry session strings, auth keys, or tokens
  (AGENTS.md hard rule; spec §7). The resolver is an injected callable
  (`?callable(AppMode): mixed`), so hosts feed their own vault/dc rules and
  tests feed fakes.
- **Identity axis stays orthogonal.** `TgUser`/`TlUserBinding`/`Bindings`
  (Laravel user ↔ tg id) is untouched; the app framework's "identity" is
  *which account/bot the app dials*, resolved at call time. Multi-account app
  farms (per-app account-resolver into `observe()`/vault scopes) are wave 2.
- Per-app transport override (a `bot`-mode app calling a user-mode method) is
  refused in the slice — `runCall` validates against the app's own mode
  (spec §6 Q4).

## 7. Laravel integration (OWN provider + OWN config — the LOCKED seam stays)

The archive `TeleframeServiceProvider.php` and `config/teleframe.php` are
**never committed/touched** (parallel-session ownership, never-commit). The app
surface ships like Notify/StoreBackup: its own provider + its own config,
registered via `composer.json extra.laravel.providers`.

**Config** (`src/Laravel/config/app.php`, merged as `teleframe.app`):

```php
return [
    /* AppDefinition seeds — registered at provider boot (G6). Rows map 1:1
       onto AppDefinition::define(): name/mode/triggers/calls. Triggers and
       calls are declared as arrays of the same data rows the facade takes. */
    'apps' => [],

    /* Schedule seam: 'null' (off — probe only) or 'temporal' (wave 2).
       The app-call schedules land on this seam, like backup/tstore. */
    'schedules' => env('TELEFRAME_APP_SCHEDULES', 'null'),
    'schedules_dsn' => env('TELEFRAME_APP_TEMPORAL_DSN', '127.0.0.1:7233'),

    /* Optional transport resolver override — a callable(AppMode): mixed.
       Absent: the provider builds the default from TeleframeClient. */
    'transport' => null,
];
```

**Bind keys** (new, fixed, `teleclient.*` convention — `AppSupport` constants):

```
teleclient.app.service     → AppRuntime  (facade accessor; built from the four below)
teleclient.app.registry    → AppRegistry (seeded from teleframe.app.apps at boot)
teleclient.app.transport   → callable(AppMode): mixed  (default: TeleframeClient::bot/user)
teleclient.app.schedules   → SchedulePublisher  (NullSchedulePublisher default; Temporal rebind)
```

**Command** — `teleframe:app` (NotifyCommand pattern: `ACTIONS` +
`match`, `RuntimeException` → `error` + `FAILURE`):

```
php artisan teleframe:app register                 # re-register defined apps onto the shared pipeline
php artisan teleframe:app list                     # registry rows (name, mode, triggers, calls)
php artisan teleframe:app calls [--install]        # installSpec preview / probe-install via the schedule seam
php artisan teleframe:app run --app=echo-bot --call=status-ping   # one scheduled call now (offline probe)
```

**Facade** — `Facades/TelegramApp` (accessor `AppSupport::SERVICE_KEY`), alias
`TelegramApp` in `composer.json`; `Teleframe::app()` compose-not-own face.

## 8. First implementable slice + rollout waves

**Wave 1 — the slice (spec §5): ONE app def → respond through the shipped
pipeline → one scheduled call via the schedule seam → the facade.**

- New: `AppMode`, `AppTrigger`, `AppCall`, `AppDefinition`, `AppRegistry`,
  `AppResponder`, `AppCallSpec`, `AppTransportResolver`, `AppRuntime`,
  `AppSupport`, `AppException` (11 classes + enum); `Facades/TelegramApp`;
  `AppServiceProvider` + `config/app.php`; `AppCommand`; `Teleframe::app()`;
  `composer.json` provider + alias entries; smoke additions.
- Tests (`tests/App/` flat, repo convention):
  - `AppDefinitionTest` — immutable rows, define/resolve, triggerFor, unknown
    name throws `AppException`;
  - `AppResponderTest` — install writes `tag 'app:{name}'` registrations onto a
    plain `HandlerRegistry` (count, matcher sees the trigger, uninstall
    removes);
  - `FakeDispatcherAppTest` — the END-TO-END respond path: define an
    `echo-bot` with an `updateNewMessage` trigger, drive `FakeDispatcher` with
    one update, assert the callback ran through the REAL pipeline (echo
    eliminator + replay dedup + DI invoke) and the reply went out;
  - `AppCallSpecTest` — installSpec shape `app-call-{name}` with
    interval/activity/app/call keys;
  - `AppRuntimeTest` — runCall through a faked transport (faked resolver +
    spied method invoke), mode mismatch refuses, schedule install through a
    faked `SchedulePublisher`, failure logged at error + rethrown;
  - `TelegramAppFacadeTest` — facade routes to the service root; unconfigured
    transport throws loud, never silent-drop;
  - `AppCommandTest` — register/list/calls/run actions.
- Acceptance (gates §10).
- **Not in the slice:** multi-account app farms, `'apps'` hot-reload kind,
  passport login flow, AI provider wiring, trigger command-sugar, per-call
  transport override, `TemporalAppScheduler`, `AppAiBridge`.

**Wave 2 — farms + hot reload:** per-app account-resolver (mode + accountId →
`observe()`/vault scopes; `TeleframeClient::userFromVault`/`botFromVault`
:id→scope), `'apps'` reload kind on `tg:bus:reload` (daemon reseat pattern,
handlers.md §7), `AppCommand` polish, notify-topic integration (an app replying
via `Facades/Notify::to()` as the answer channel), `TemporalAppScheduler`
over the schedule seam.

**Wave 3 — done-condition polish:** passport login flow for Laravel users
(verbatim `:65-66` — the `Identity` guards + `auth.importAuthorization`
family), **`AppAiBridge`** (the verbatim's AI read-and-answer seam, `:70-71`:
trigger surface = read, a send = answer; the bridge names the host-owned LLM
hook, never ships a provider), trigger command-sugar (`/foo` →
updateNewMessage + `%s`), report/state polish.

**Done = the verbatim's area-5:** a developer defines a bot or user app in
plain PHP, chat triggers run the shipped pipeline (echo-safe, deduped,
hot-table), the app's recurring telegram calls ride the schedule seam, and
*"just give me a facade in codes to call for what i want from it"* is
literally `TelegramApp::…` — verified by the acceptance gates each wave.

## 9. Class constructors (signature sketch — plain-PHP, no facades inside)

```php
final class AppDefinition
{
    /**
     * @param  list<AppTrigger>  $triggers
     * @param  list<AppCall>     $calls
     */
    private function __construct(
        public readonly string $name,
        public readonly AppMode $mode,
        public readonly array $triggers = [],
        public readonly array $calls = [],
    ) {}

    public static function define(string $name, AppMode $mode, array $triggers = [], array $calls = []): self { /* validation: name non-empty, triggers/calls typed */ }
}
```

```php
final class AppRuntime
{
    public function __construct(
        private readonly AppRegistry $registry,
        private readonly SchedulePublisher $schedules,          // NullSchedulePublisher default
        private readonly ?callable $transport = null,           // fn (AppMode): mixed — default TeleframeClient::bot/user
        private readonly ?LoggerInterface $logger = null,       // PSR-3, NullLogger default
        private readonly ?\Closure $now = null,                 // injected clock (tests)
    ) {}

    public function register(AppDefinition $app): string { /* registry + AppResponder::install → pipeline */ }
    public function installCalls(): array { /* AppCallSpec → $this->schedules->install() — per-schedule status */ }
    public function runCall(string $app, string $call): mixed { /* resolve transport → catalog invoke → log+rethrow */ }
}
```

`AppResponder` takes `(AppRegistry $registry, ?HandlerRegistry $handlerTable =
null)` (defaults to `HandlerRegistry::instance()` — the shared hot table; tests
inject a plain table). `AppTransportResolver` takes `(?callable $resolve =
null)` (default derives from `TeleframeClient`). Everything else is pure data.
No constructor touches the container or a facade — standalone-smoke-green.

## 10. Gates

- **Regen idempotence: NOT relevant** (no generated artifacts, no schema
  change — mission contract; the app surface composes existing seams).
- `composer verify` (phpunit + phpstan L5, src only) + `php bin/standalone-smoke.php`
  (exit 0 — every new `App\` class plain-PHP constructible, zero-regex in the
  new namespace, `disallowedFunctionCalls` governs; no facade calls inside
  core).
- **Long suites → CI via `gh`** (2026-09-24 directive): fire the full-suite
  workflow once on push, `gh run watch` to confirm; the package's own short
  suite stays the local gate (no PTY watch locally).

## 11. Open design decisions + risks

- **Facade naming** (spec §6 Q1): `Facades/TelegramApp` + `Teleframe::app()`
  is the design default (Notify/StoreBackup parity); the short-name overlap
  with `Vault\TelegramApp` is namespace-safe (distinct FQCN) and documented —
  alternative (e.g. `Facades/App`) loses the verbatim's noun. User decides.
- **Trigger grammar depth** (§6 Q3): slice exposes the SHIPPED grammar only;
  command-sugar is a wave-3 non-breaking add — no user code breaks.
- **Scheduled-call mode enforcement** (§6 Q4): slice refuses calls outside the
  app's own mode (config error, loud); per-call override is wave 3.
- **Hot reload participation** (§6 Q5): `'apps'` kind on `tg:bus:reload` is
  wave 2 — slice registrations are boot + programmatic (still hot via the
  shared table, which is read live at dispatch).
- **AI seam** (§6 Q6): `AppAiBridge` name only; the read+answer loop is
  already buildable from the trigger surface + a send — the LLM wiring stays
  host-owned, never a shipped provider.
- **Runtime cost zero when unconfigured**: all `App\` classes construct with
  empty registry + null schedules + default transport; `register`/`runCall`
  throw loud on first transport use (TStore/Notify unconfigured posture),
  never silent-drop; the facade resolves and is callable pre-credentials.
- **Credentials**: `AppDefinition`/`AppCall`/payloads carry names, ids,
  usernames, peer refs only; sessions/tokens are resolved at call time
  through the injected transport/vault scopes (`session_ref` opaque).
- **The `$tag` hook is the contract**: `AppResponder` relies on
  `HandlerRegistry::on(..., tag:)` which already ships (`HandlerRegistry.php:61-69`)
  — if a future registry drops `$tag`, the responder's uninstall/identity
  introspection degrades to registry snapshots, never a dispatch-path change.
- **Non-goals restated**: never "fix" the Layer-227-wire vs 229-schema gap, no
  `BotMap`/`Identity` duplication, no passport in the slice, no LLM provider.