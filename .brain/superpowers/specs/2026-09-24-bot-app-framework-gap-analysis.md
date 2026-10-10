# Bot/User App Framework — Gap Analysis (2026-09-24 verbatim, deliverable area 5 → Cycle 12)

> Mission: Cycle 12 step 1 — DESIGN, deliverable area 5 ("bot and user apps …
> programs of telegram"). Produced per the mission contract. Every inventory
> claim below was verified by opening the file (skeptical stance — the
> mission brief's seam list was treated as hypothesis, not truth). The user is
> asked AFTER this lands — Section 6 is the ask. The sibling design doc
> (`docs/superpowers/plans/2026-09-24-bot-app-framework-design.md`) derives
> from THIS file's gap IDs; write order was spec → plan, so the plan's G#
> refs are stable below.

## 1. Executive summary

The user's 2026-09-24 verbatim closes with the **bot/user app framework** —
*"we need a way to make bot and user apps that are going to respond to some
updates and or schedule telegram calls they do"* … *"it's a core package that
is going to let me make programs of telegram using it"* … *"just give me a
facade in codes to call for what i want from it"*
(`docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:68-77`).
The requirement decomposes into: **one program surface for BOTH bot and user
apps** (`:68-69`), **chat triggers that fire our bots** (`:71-72`), **scheduled
telegram calls** (`:69`), an **AI read-and-answer use-case** the surface must
make trivially possible (`:70-71`), and the reading that everything rides on —
*"the power we have here with data models database observers redis hot reload
and whatever we did for this project until now"* (`:72-74`): the framework is a
**thin declarative crust over the shipped substrate**, plus **ONE code-facing
facade** (`:76-77`).

Repo reality: the **handler substrate ships** (`HandlerRegistry::on/onMessage`
with hot `tag` pass-through, zero-regex `HandlerMatcher`, DI-flavored
`UpdateDispatcher`, the 26-line `Pipeline` onion, `Update::fromBus/fromMirror`
uprates, account-scoped `observe()`), **facade precedent exists**
(`Facades/Notify` + `FacadeSupport`, `Facades/StoreBackup` + `BackupSupport`,
compose-not-own `Teleframe::store()/storeBackup()`), the **schedule seam
exists** (`SchedulePublisher` null-by-default, `installSpec` payload shape
proven by `BackupScheduleSpec`/`NotifyCommand::schedules()`), **identity seams
exist** (`TgUser`/`TlUserBinding`/`Bindings`, vault `TelegramApp` credential
model), and the **transport matrix exists** (`TeleframeClient::user/bot/
botMtproto` + vault scopes + the generated `Core/Methods` catalog for what a
scheduled call can invoke). But **zero** of the app-framework specifics exist:
no declarative app-definition surface, no app registry, no app→pipeline
registration bridge, no scheduled-call composition, no `teleclient.app.*` bind
keys, no facade. The framework is a **new thin module** that must *wrap* those
seams — an explicit NON-engine-rebuild (the design ruling; handler machinery
stays untouched).

## 2. The requirement as quoted slices (verbatim file line refs)

- **Bot AND user apps, one roof** — *"we need a way to make bot and user apps
  that are going to respond to some updates and or schedule telegram calls
  they do and so on"* (`:68-69`).
- **Chat triggers fire our bots** — *"saying something in chats triggers our
  bots"* (`:71-72`).
- **AI read-and-answer must be buildable on it** — *"consider something like
  this if i want to connect my ai to read my telegram messages and answer them
  i should be able to"* (`:70-71`).
- **Rides everything already built** — *"things that lets me make effective
  bots using the power we have here with data models database observers redis
  hot reload and whatever we did for this project until now"* (`:72-74`).
- **It is a core package for making programs of telegram** — *"in fact it's a
  core package that is going to let me make programs of telegram using it"*
  (`:74-75`).
- **The deliverable is a facade** — *"it supposed to have this concern to
  handle the telegram part for me and just give me a facade in codes to call
  for what i want from it"* (`:75-77`).

## 3. What EXISTS in this repo vs the requirement

| Demand | Status | Evidence (file:line, verified) |
|---|---|---|
| Declarative app-definition surface (name, mode bot\|user, triggers, scheduled calls) | **MISSING** | No `AppDefinition`-like class anywhere; `src/Teleframe/App/` does not exist. Closest: `Notify` topics are data rows, `BotMap::register` is a named-BOT capability manifest (`src/Teleframe/BotMap/BotMap.php:34-250`) — neither is a program with triggers + calls. |
| One code-facing facade for "programs of telegram" | **MISSING** | Facade precedent exists (Notify/StoreBackup/TStore) but no `teleclient.app.*` bind key, no `Facades/TelegramApp`, no `Teleframe::app()` face (Teleframe.php has `store()` :241, `storeBackup()` :262, `__call` one-hop :335 — nothing app-shaped). |
| Chat triggers → bot responds (the respond path) | **EXISTS — substrate complete, no app surface** | `HandlerRegistry::on/onMessage($match, $handler, $priority, $onOwn, $tag)` with hot-registration `$tag` pass-through (`src/Teleframe/Handler/HandlerRegistry.php:61-82` — tag is "identity + introspection data for consumers of the shared hot table", precisely the app-scoping hook); zero-regex matcher grammar `*`/exact/`FooBar*`/`/start %s` (`HandlerMatcher.php:38-55`, `sscanf` only); DI-flavored invoke (`UpdateDispatcher.php:137-175` — `Update`/`ValidatedUpdate`/`TelegramContext`/container params); the onion `EchoEliminator` + `ReplayDedup` first (`UpdateDispatcher.php:56-60`); both intake rows collapse into ONE uprate (`Update::fromBus` :82, `Update::fromMirror` :95 — mirror path matches the `*` catch-all, `Update.php:91-94`); account-scoped `observe()` on `Teleframe` (docs/handlers.md §6 — a wrapped `*` handler that checks `accountId`; same pipeline). |
| Handler pipeline itself | **EXISTS — and must stay untouched (ruling)** | The whole `src/Teleframe/Handler/` seam is shipped and tested (`Pipeline.php` 26-line onion :27-36, `UpdateDispatcher`, `HandlerSink`). The app surface REGISTERS onto it; no engine edit. |
| Scheduled telegram calls (the schedule path) | **EXISTS — seam only, no app composition** | `SchedulePublisher {install(array): array, describe(): string}` (`src/Teleframe/Store/Schedules/SchedulePublisher.php:14-21`); `NullSchedulePublisher` default "schedules off" posture (`NullSchedulePublisher.php:14-31`); installSpec payload shape proven twice: `BackupScheduleSpec` → `{backup-dump => {interval_seconds, activity}, backup-watchdog-check => {...}}` and `NotifyCommand::schedules()` → `{teleframe.notify.watchdog => {interval_seconds, activity, registrations}}` (`NotifyCommand.php:208-227`). Nothing composes an "app owns a recurring telegram call" yet. |
| What a scheduled call can invoke | **EXISTS** | Generated fluent method catalog: `Methods::messages()/users()/contacts()/…` + `__callStatic` (`src/Core/Methods/Methods.php:27-61`), `src/Core/Methods/Generated/{Account,Auth,Contacts,Help,Messages,Users}.php`, validated by `MethodRegistry` against Layer-229 schema; bot-side `src/Bot/Methods/Generated/`. |
| Transport matrix for mode bot\|user | **EXISTS** | `TeleframeClient::user()` (`src/Laravel/Services/TeleframeClient.php:120-162`, MTProto `UserAccountScope`), `bot()` (:210-218, HTTP `BotClient`), `botMtproto()` (:227+), vault scopes `userFromVault`/`botFromVault` (:280/:302), daemon opaque `session_ref` (handlers.md §7). Sessions are credentials — resolved at call time, never embedded. |
| App/user identity binding | **EXISTS — orthogonal axis** | `TgUser`/`HasUserTelegram` (`src/Teleframe/Identity/`), `TlUserBinding::bindingFor`/`Bindings::bindLaravelUser` (`Bindings.php:29-41`). This is Laravel-user ↔ tg-id binding; the app framework targets *which account/bot an app dials* — related but not the same axis (design §6). |
| AI read-and-answer use-case | **MISSING — by design, named as a wave** | Nothing LLM-shaped exists; the verbatim's ask (`:70-71`) is satisfied by the trigger surface (read) + a send (answer) — the LLM wiring itself is host-owned (design §8 wave 3 `AppAiBridge` seam name). |
| Facade precedent (the pattern to copy) | **EXISTS** | `Facades/Notify` accessor `NotifyCommand::SERVICE_KEY` (`src/Laravel/Facades/Notify.php:39-44`); `FacadeSupport` plain-PHP bind-key anchor (`src/Teleframe/Notify/FacadeSupport.php:22-31`); OWN provider + OWN config, registered via `composer.json extra.laravel.providers`, deliberately NOT touching the LOCKED `TeleframeServiceProvider`/`teleframe.php` (`NotifyServiceProvider.php:26-35`, `StoreBackupServiceProvider.php:36-44`; config files `src/Laravel/config/notify.php`, `store-backup.php`). Alias pattern: `composer.json extra.laravel.aliases` (`Notify`, `StoreBackup`). |
| Plain-PHP constructibility + offline test harness | **EXISTS** | `bin/standalone-smoke.php` (Notify block precedent); `FakeDispatcher` drives the REAL pipeline, only transport faked (`docs/handlers.md §4`, `src/Teleframe/Testing/`); tests flat under `tests/`. |

Layer sanity: wire **227**, schema catalog **229** — the intentional gap is
untouched; app scheduled calls invoke through the EXISTING catalog + scope
surfaces only.

## 4. THE GAPS

**G1 — No declarative app-definition surface.** Evidence: nothing named App
anywhere; `BotMap` covers named bots as method-whitelists, not programs.
Why: the verbatim's central demand — *"make bot and user apps that are going
to respond to some updates and or schedule telegram calls"* (`:68-69`). OO:
`AppMode` enum (`bot`|`user`) + `AppDefinition` (name, mode, triggers list,
calls list) as an immutable declarative plain-PHP class + `AppTrigger` (one
match → handler callback, using the SHIPPED matcher grammar) + `AppCall`
(one scheduled telegram call: name, interval, method, params) + `AppRegistry`
(name ⇒ definition). Effort S, risk L.

**G2 — No single code-facing facade.** Evidence: facade precedent (Notify/
StoreBackup) but no `teleclient.app.*`, no `Facades/TelegramApp`. Why:
*"just give me a facade in codes to call for what i want from it"* (`:76-77`).
OO: `AppSupport` bind-key anchor (Notify `FacadeSupport` precedent) +
`Laravel\Facades\TelegramApp` (accessor `AppSupport::SERVICE_KEY`) +
`Teleframe::app()` compose-not-own face (mirrors `store()`/`storeBackup()`).
Effort S, risk L.

**G3 — No app→pipeline registration bridge.** Evidence: the shared
`HandlerRegistry` is registerable by anyone but nothing turns an
`AppDefinition` trigger list into registrations; the `$tag` parameter exists
precisely for hot-registration identity (`HandlerRegistry.php:61-69` docblock)
and is unused by any shipped module. Why: *"saying something in chats triggers
our bots"* (`:71-72`) must ride the existing pipeline untouched. OO:
`AppResponder::install(AppDefinition, HandlerRegistry)` — one `on()` per
trigger under `tag: 'app:{name}'`; dispatch runs the shipped
`UpdateDispatcher` byte-for-byte (NO engine edits — hard rule). Effort S, risk L.

**G4 — No scheduled-call composition.** Evidence: the SchedulePublisher seam
installs/describes only; `BackupScheduleSpec` and `NotifyCommand::schedules()`
prove the payload shape but no app-level spec exists. Why: *"schedule telegram
calls they do"* (`:69`). OO: `AppCallSpec::installSpec(AppDefinition): array`
→ `{'app-call-{name}' => ['interval_seconds' => int, 'activity' =>
'telegram.app.run-call {app} {call}']}` handed to the EXISTING
`SchedulePublisher` (null default → 'skipped', exactly the
`BackupScheduleSpec`/`NotifyCommand` posture); `AppRuntime::runCall(app, call)`
invokes the catalog method through a per-mode transport. Effort S, risk M.

**G5 — No per-app transport resolution.** Evidence: `user()/bot()/botMtproto()`
all exist but are called ad hoc; nothing maps `AppMode::Bot|User` to a scope
for a defined app; sessions are never carried in payloads anywhere (correct).
Why: mode is part of the definition (`:68` "bot and user apps"); targets carry
ids/usernames, never sessions (AGENTS.md hard rule). OO: `AppTransportResolver`
(`resolve(AppMode): mixed` — `bot` → `TeleframeClient::bot()`, `user` →
`TeleframeClient::user()`; vault/dc rules at call time; injectable for tests).
Effort S, risk L.

**G6 — No app lifecycle / hot-reload hook.** Evidence: `tg:bus:reload` kinds
`accounts`/`routing` ship (`AccountLifecycle` observer, handlers.md §7) but no
app-kind payload; config has no app seeds. Why: *"database observers redis hot
reload and whatever we did"* (`:73-74`) — the app surface should participate,
not own a parallel bus. OO: config seed rows (`teleframe.app.apps`) registered
at provider boot; `AppCommand register|list|calls|schedules`; hot-reload kind
`'apps'` on the existing reload channel = wave 2 (daemon reseat pattern).
Effort M, risk M.

**G7 — No test/offline harness for apps.** Evidence: `FakeDispatcher` drives
the real pipeline; nothing tests an AppDefinition end-to-end offline. Why: the
plain-PHP/standalone-smoke discipline (every new module green without
credentials). OO: `tests/App/*` + smoke block; trigger dispatch through
`FakeDispatcher`, runCall through a faked transport. Effort S, risk L.

## 5. The first implementable slice

**Smallest vertical that proves the verbatim end-to-end (one app, respond +
schedule, one facade):**

- **Facade** `Facades/TelegramApp` (accessor `AppSupport::SERVICE_KEY =
  teleclient.app.service`) + `Teleframe::app()` compose-not-own face.
- **Definition** `AppMode` + `AppDefinition::define('echo-bot', AppMode::Bot,
  triggers: [...], calls: [...])` — declarative, immutable, zero-regex.
- **Respond path** `AppResponder::install()` registers the app's triggers on
  the SHIPPED `HandlerRegistry` under `tag 'app:{name}'` → dispatch via the
  SHIPPED `UpdateDispatcher` (echo eliminator + replay dedup + DI invoke) —
  proven offline with `FakeDispatcher` (one `updateNewMessage` → the app's
  callback replies through the facade's send).
- **Schedule path** `AppCallSpec::installSpec()` → `app-call-{name}` payload on
  the EXISTING `SchedulePublisher` seam (`NullSchedulePublisher` default →
  'skipped' + `describe()` posture); `AppRuntime::runCall()` invoked offline
  with a faked transport to prove a catalog method fires.
- **Out of the slice (wave 2+):** multi-account app farms (per-app
  account-resolver into `observe`/vault scopes), hot-reload kind `'apps'`,
  `AppCommand` complete surface (slice carries register/list/schedules),
  passport login flow (verbatim `:65-66` — a separate area), AI read/answer
  seam (`AppAiBridge`, wave 3 — named, not built).
- **Idempotence/regen:** no generated artifacts, no schema change — regen
  gates NOT relevant; new reversible provider bindings + OWN config file only
  (app ships as its own provider, `src/Laravel/AppServiceProvider.php` +
  `src/Laravel/config/app.php`, like Notify/StoreBackup — the LOCKED
  `TeleframeServiceProvider`/`teleframe.php` are never touched).
- **Verification:** `vendor/bin/phpunit tests/App`; `composer verify`
  (phpunit + phpstan L5 + standalone-smoke — every new core class plain-PHP
  constructible, zero facade calls inside core); long suites → CI via `gh`
  (2026-09-24 directive).

## 6. Open questions FOR THE USER (the "ask me after" gate)

1. **Facade shape:** `Facades/TelegramApp` + `Teleframe::app()` (recommended —
   mirrors Notify/StoreBackup exactly), or the `Teleframe::app()` one-class
   face alone? (Design ruling in the sibling doc: facade is THE deliverable,
   the compose-not-own face is the archive-engine convenience.)
2. **First-slice app example:** ship the worked example as an
   `echo-bot`-style respond app (trigger → reply) or a domain app (e.g. an
   `observer` app that logs message counts to a Notify topic)? (Recommended:
   `echo-bot` — smallest vertical; notify integration is a wave-2 wiring.)
3. **Trigger grammar surface:** expose the FULL shipped grammar in
   `AppTrigger` (`*`/exact/prefix/`/start %s` — zero extras), or add
   command-sugar (`/foo` → updateNewMessage + message.text sscanf) in the
   slice? (Recommended: full shipped grammar only — sugar is wave 3,
   non-breaking.)
4. **Scheduled-call method scope:** `runCall` may invoke any catalog method
   (Bot API `BotClient` for bot-mode; MTProto scope for user-mode) — should
   the slice restrict calls to the app's own mode transport (recommended), or
   allow explicit per-call transport override?
5. **Hot-reload participation:** wire the `'apps'` reload kind in wave 2 via
   the existing `tg:bus:reload` channel (recommended), or keep app
   registration boot-only for now?
6. **AI seam:** the verbatim's AI read/answer (`:70-71`) is achieved by the
   trigger surface + send; confirm the LLM wiring stays host-owned (an
   `AppAiBridge` wave-3 name, never a built-in provider).

## 7. RISKS + non-goals

- **NEVER rebuild the engine (the design ruling).** `HandlerRegistry`,
  `UpdateDispatcher`, `Pipeline`, `HandlerMatcher`, `HandlerSink` are
  untouched; `AppResponder` only registers onto the shared table (the `$tag`
  parameter exists for exactly this). The design doc's chain must show every
  step as an EXISTING seam.
- **Session strings remain credentials.** `AppDefinition`/`AppCall` carry
  names, ids, usernames, bot tokens*refs* — never sessions; transport is
  resolved at call time through the injected `TeleframeClient`/vault scopes
  (`session_ref` opaque, daemon pattern).
- **`TelegramApp` is NOT the Vault model.** `Vault\TelegramApp` is the API-app
  credentials model (`src/Teleframe/Vault/TelegramApp.php`, used by
  `LoginCommand.php:43-48`); the new facade short-name `TelegramApp` lives in
  `Laravel\Facades` — distinct FQCN, distinct noun (credentials vs program).
  The plan's namespace ruling rules OUT `Teleframe\TelegramApp` as a module
  namespace on exactly this collision.
- **Zero-regex hard rule.** All new `src/Teleframe/App/*` code is zero-regex
  (`str_*`/`sscanf` only); phpstan `disallowedFunctionCalls` governs.
- **Logger must never swallow** (AGENTS.md seam): `AppRuntime`/`runCall`
  failures log at `error` and ALWAYS rethrow — the schedule host owns retry;
  the facade degrades to loud on unconfigured transport (TStore posture).
- **Layer-227-wire vs 229-schema gap stays** — scheduled calls invoke through
  the existing MethodRegistry catalog; no wire/schema edits.
- **Non-goals for the first slice:** multi-account app farms, `'apps'`
  hot-reload kind, passport login flow, AI provider wiring, trigger
  command-sugar, per-call transport override, Laravel-user binding flows
  (Identity axis stays orthogonal).
- **No duplication of** `2026-09-08-bot-map-design.md` (who a bot IS + which
  methods it may dial) or `2026-09-08-identity-bindings-design.md` (Laravel
  user ↔ tg id). This spec sits on top: the PROGRAM surface that composes
  responder + scheduler + transport.