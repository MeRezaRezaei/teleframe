READ-ONLY audit in the PHP repo /home/me/Documents/projects/teleframe (branch main). DO NOT EDIT ANY FILE. DO NOT run any git write command. Do not run the full test suite or composer verify. Wrap every bash command in `timeout -k 5 <secs>`. Read-only tools (read/grep/glob) are preferred; you may run short read-only commands like `git show`, `git log`, `git status` but never `git commit`/`checkout`/`stash`/`reset`.

You are verifying capability **V1.6 — Bot/user app framework** in the Teleframe package. The owner's requirement: "we need a way to make bot and user apps that are going to respond to some updates and or schedule telegram calls ... with data models database observers redis hot reload ... it's supposed to have this concern to handle the telegram part for me and just give me a facade in codes".

Report ONLY on these two claims, with exact `absolute/path.php:LINE` citations for every assertion. Quote the deciding lines verbatim where it matters.

**CLAIM 1 — the ONE facade.**
- Find the class `TelegramApp` (grep for `class TelegramApp` under /home/me/Documents/projects/teleframe/src). Give its absolute path and total line count.
- Find `Teleframe::app()` (likely a static method in `src/Teleframe/Teleframe.php` and/or a facade in `src/Laravel/Facades/`). Give file:line for the facade class, the facade docblock accessor, and the `app()` method.
- Is `TelegramApp` genuinely the SINGLE entry point for defining an app? Or can apps be defined/registered by other routes (a registry, service provider auto-discovery, config, a boot-time scan, a container binding) IN ADDITION to the facade? Look at `src/Teleframe/App/AppRegistry.php`, `src/Teleframe/App/AppDefinition.php`, `src/Teleframe/App/AppSupport.php`, and the service provider(s) under `src/Laravel/`. Report every distinct way an app can get registered.
- Read `AppRegistry.php` fully and explain: what it stores, how `AppDefinition`s are keyed, whether it validates loudly on unknown/duplicate keys, and whether a definition can be registered WITHOUT going through the facade.

**CLAIM 2 — the respond path (app receives an update and answers).**
- Read `src/Teleframe/App/AppResponder.php` and `src/Teleframe/App/AppRuntime.php` FULLY.
- Then determine: when an update arrives, which pipeline dispatches it into the app framework? Trace from the update arrival to the app's answer, and identify whether the app's answer goes out through the SHIPPED handler pipeline (`src/Teleframe/Handler/` — specifically `UpdateDispatcher.php`, `Pipeline.php`, `HandlerRegistry.php`, `HandlerMatcher.php`, `Update.php`) or through some separate/private path inside `src/Teleframe/App/`.
- CRITICAL: report whether `AppResponder`/`AppRuntime` build their own `Update` object and invoke their own copy of the matching, or whether they delegate to the shipped `HandlerRegistry`/`HandlerMatcher`/`UpdateDispatcher`/`Pipeline`. This is the question: is the app framework a THIN FACADE over the shipped handler pipeline, or a parallel second pipeline? Cite the exact lines where a handler is looked up/matched and where the send happens.
- Name the exact method that performs the Telegram send on the respond path (file:line), and whether it goes through `AppTransportResolver` / `UserAccountScope` / the real `Client` (i.e. a real MTProto call) or a stub.
- Also state: is the app framework's own `AppMode`/`AppTrigger`/`AppCallSpec` matching zero-regex and consistent with the repo's hard rule (no `preg_*` in `src/Teleframe/Handler/*` and `src/Core/*`)? Run a grep for `preg_` in `src/Teleframe/App/` and report the result exactly.

Return a compact structured report: for CLAIM 1 and CLAIM 2, a verdict of VERIFIED / PARTIAL / ABSENT, each backed by file:line, plus verbatim quotes of the 3-6 deciding lines. List anything you could NOT verify. Be adversarial and precise; do not speculate without a citation.

I'll audit this systematically. Let me start with parallel searches to map the territory.

Two `TelegramApp` classes exist. Let me read the facade, the registry, and the core app files.

Now the core of CLAIM 2 — the responder and runtime, read fully.

Now the service provider, the `Teleframe::app()` face, and the shipped dispatch path.

Config seeding at boot exists — a second registration route. Let me read the provider fully plus both `app()` faces.

Now the shipped handler pipeline — is it the same table `UpdateDispatcher` reads?

Critical: does production wire `UpdateDispatcher` to the SAME `HandlerRegistry::instance()` that `AppResponder` writes to?

Found the shared-table wiring. Let me confirm the production `UpdateDispatcher` construction and the update-arrival entries.

Final verification: the send target reality, `AppMode`, and the `$sends` injection gap.

Audit complete. Findings below.

---

# V1.6 Audit — Bot/user app framework

## CLAIM 1 — the ONE facade → **VERIFIED** (facade exists and is live), **PARTIAL** on "single entry point" (5 distinct registration routes)

### The class `TelegramApp`

Two distinct `TelegramApp` classes exist — a facade and a Vault model. Both cited, because a bare grep for `class TelegramApp` is ambiguous:

| FQCN | Path | Lines |
|---|---|---|
| `MeRezaRezaei\Teleframe\Laravel\Facades\TelegramApp` | `/home/me/Documents/projects/teleframe/src/Laravel/Facades/TelegramApp.php:88` | **94** |
| `MeRezaRezaei\Teleframe\Vault\TelegramApp` | `/home/me/Documents/projects/teleframe/src/Teleframe/Vault/TelegramApp.php:29` | 81 |

The app-framework one is the Facade (`/home/me/Documents/projects/teleframe/src/Laravel/Facades/TelegramApp.php`, 94 lines). The name collision is acknowledged in the source itself at line 62-65.

**Facade class** — `/home/me/Documents/projects/teleframe/src/Laravel/Facades/TelegramApp.php:88`
**Facade accessor** — `/home/me/Documents/projects/teleframe/src/Laravel/Facades/TelegramApp.php:90-93`:
```php
protected static function getFacadeAccessor(): string
{
    return AppSupport::SERVICE_KEY;
}
```
`AppSupport::SERVICE_KEY = 'teleclient.app.service'` — `/home/me/Documents/projects/teleframe/src/Teleframe/App/AppSupport.php:32`.

**`app()` methods** — two, both present:
- `/home/me/Documents/projects/teleframe/src/Laravel/Facades/Teleframe.php:83-86`:
```php
public static function app(): AppRuntime
{
    return self::compose()->app();
}
```
- `/home/me/Documents/projects/teleframe/src/Teleframe/Teleframe.php:289-301` — the compose-not-own face, with a loud throw:
```php
if (! $this->container->has(AppSupport::SERVICE_KEY)) {
    throw new \RuntimeException('no app service bound in the container');
}
```

### Is it the SINGLE entry point? **No — 5 distinct registration routes**

Adversarially, apps reach the registry by five independent paths, **not** all through the facade:

1. **Facade** — `TelegramApp::define()` / `::register()` → `AppRuntime` (`/home/me/Documents/projects/teleframe/src/Laravel/Facades/TelegramApp.php:70-71` → `AppRuntime.php:79-82` and `:204-211`).
2. **Second facade** — `Teleframe::app()->register(...)` (`/home/me/Documents/projects/teleframe/src/Laravel/Facades/Teleframe.php:83`).
3. **Config seeding** — `teleframe.app.apps` rows, seeded inside the registry singleton at resolve time. `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php:157-163`:
```php
foreach ((array) ($config->get('teleframe.app.apps') ?? []) as $row) {
    ...
    $registry = $registry->define(self::appDefinition($row));
}
```
   Config file: `/home/me/Documents/projects/teleframe/src/Laravel/config/app.php` (`'apps' => [` row, ~line 40).
4. **Boot-time auto-install** — the provider's `boot()` installs every seeded app's triggers with **no facade call at all**. `/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php:139-143`:
```php
foreach ($runtime->registry()->all() as $app) {
    $runtime->responder()->install($app);
}
```
5. **Artisan CLI** — `teleframe:app` (`/home/me/Documents/projects/teleframe/src/Laravel/Console/AppCommand.php`), which resolves the runtime directly at `:248-252` and installs triggers at `:76`.

Plus a **container-binding override** route: a host may rebind `AppSupport::SERVICE_KEY` / `REGISTRY_KEY` / `TRANSPORT_KEY` / `SCHEDULES_KEY` (`/home/me/Documents/projects/teleframe/src/Teleframe/App/AppSupport.php:32-41`), and `teleframe.app.transport` accepts a host callable verbatim (`/home/me/Documents/projects/teleframe/src/Laravel/AppServiceProvider.php:180-183`).

**Verdict: PARTIAL on "the ONE facade."** The facade is real, complete, and mechanically checkable — but config-seeded apps reach the pipeline without the developer ever touching it, so "just give me a facade" is one of several equivalent doors, not the only one. This is arguably a feature (declarative config + auto-boot), but it is not a single entry point.

### `AppRegistry.php` — read fully (70 lines)

**What it stores:** one flat map. `/home/me/Documents/projects/teleframe/src/Teleframe/App/AppRegistry.php:22-23`:
```php
/** @var array<string, AppDefinition> */
private array $apps = [];
```

**How keyed:** by the app's own `name` string, read off the definition at `AppRegistry.php:33` (`$name = $app->name;`) and written at `:39` (`$this->apps[$name] = $app;`). No namespacing, no tenant scope, no mode in the key.

**Validates loudly?** Yes, on **both** axes, and it is genuinely loud — not a silent clobber:
- **Duplicate** — `AppRegistry.php:35-37`:
```php
if (isset($this->apps[$name])) {
    throw new AppException("App [{$name}] is already defined; a name is first-exact-match and is never redefined.");
}
```
- **Unknown resolve** — `AppRegistry.php:51`:
```php
return $this->apps[$name] ?? throw new AppException("Unknown app [{$name}].");
```

A second layer of validation lives in `AppDefinition::define()` at declare time — non-empty name (`/home/me/Documents/projects/teleframe/src/Teleframe/App/AppDefinition.php:41-43`), and every trigger/call element type-checked (`:47-58`, `:62-73`), so **config errors surface at declare time, never at dispatch** (stated at `AppDefinition.php:33-35`).

**Can a definition be registered WITHOUT the facade? YES — trivially.** `AppRegistry::define(AppDefinition $app)` is a **public** method (`AppRegistry.php:31`) on a plain-PHP-constructible class. The class docblock states its own posture at `AppRegistry.php:17-18`:
```
Plain-PHP constructible, zero container/facade calls — the
standalone-smoke discipline.
```
So `new AppRegistry()` + `->define($def)` is a complete, container-free registration path, and the provider uses
