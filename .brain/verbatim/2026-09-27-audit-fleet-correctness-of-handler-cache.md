You are an L2 audit subagent. READ-ONLY. Repo /home/me/Documents/projects/teleframe. Surface: FLEET CORRECTNESS of the handler substrate's shared state.

Files in scope (read them fully):
- src/Teleframe/Handler/Middleware/EchoEliminator.php
- src/Teleframe/Handler/Middleware/ReplayDedup.php
- src/Teleframe/Handler/InMemoryCache.php
- src/Laravel/Services/TeleframeServiceProvider.php (find where the PSR-16 / PSR-3 / cache bindings are resolved)

Questions you must answer DEFINITIVELY with file:line evidence:
1. Which CacheInterface (PSR-16) instance do EchoEliminator and ReplayDedup actually receive at runtime? Trace every construction site: `new EchoEliminator(`, `new ReplayDedup(`, and any container bind. If there is a fallback to an in-memory array (InMemoryCache or a plain array) when no cache is bound, that is a CRITICAL cross-process finding — say so.
2. In a stock Laravel 11/12 install, what is the DEFAULT cache driver? Check the package's own config (src/Laravel/config/teleframe.php) and any composer/published config for a default `cache` key. If the package does not set one, name Laravel's stock default and the file that proves it in vendor/ (e.g. vendor/laravel/framework/src/Illuminate/Cache/CacheManager.php or config/cache.php stub in vendor/laravel/laravel). Cite it.
3. So: does echo suppression (a handler that ignores the bot's own outbound messages) and replay-dedup work CROSS-PROCESS on a multi-node fleet where each node has its own database/file cache? Answer YES or NO, with the line that proves it.
4. Is EchoEliminator even IN the pipeline by default? Who registers it, and can a host's build drop it silently? Is `onOwn` (the escape hatch) reachable and correct?
5. Any PSR-16 key that could be evicted / is volatile-only (e.g. stores in `array` driver) or that collides across accounts (a key missing the account id)?

METHOD: grep + read. Prove every claim by quoting the line. You MAY spawn your own L3 subagents (max 2) if it parallelizes, but do the synthesis yourself.

CONSTRAINTS: read-only, no edits, no git add/commit. src/Teleframe and src/Core are STRICTLY ZERO-REGEX by design — do not report "use regex" as a finding. Never read or print a .env value or any session string/credential. NEVER run the full test suite or composer verify; if you run a test, exactly one file, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Every command needs a timeout. Never ask a question whose answer is in the repo — read it and decide.

REPORT (terse, no praise): FLEET VERDICT (yes/no + the proving line) / CROSS-PROCESS (with evidence) / DEFAULT DRIVER (with the vendor line) / DEAD (anything unreachable, with grep counts) / NUGGETS (2-3 one-liners). Rank by blast radius.

I'll read the files in scope.

Note: `InMemoryCache::set` ignores TTL (lines 26–31). Now construction sites.

# FLEET AUDIT — handler substrate shared state

## FLEET VERDICT: **YES**, conditionally — and the condition is entirely the host's `CACHE_STORE`, which the package never sets or checks.
Proof chain:
- `src/Laravel/Providers/TeleframeServiceProvider.php:146-148` — `$app->bound(CacheInterface::class) ? $app->make(CacheInterface::class) : new InMemoryCache` (fallback **only** if unbound; Laravel always binds it, see below)
- `vendor/laravel/framework/src/Illuminate/Foundation/Application.php:1653` — `'cache.store' => [Repository, Repository::class, Psr\SimpleCache\CacheInterface::class]` (PSR-16 aliased to `cache.store`)
- `vendor/laravel/framework/src/Illuminate/Cache/CacheServiceProvider.php:22-24` — `$this->app->singleton('cache.store', fn ($app) => $app['cache']->driver())` → **whatever the default store is**

So on a stock install: cross-process works (default store is shared DB). On a fleet with `CACHE_STORE=file` or `array`: it silently does **not** — no warning, no exception, no log. The `InMemoryCache` branch is dead in Laravel but is the documented plain-PHP default (`src/Teleframe/Handler/InMemoryCache.php:14`).

## DEFAULT DRIVER
`vendor/laravel/framework/config/cache.php:18` — `'default' => env('CACHE_STORE', 'database')`.
The package's own config (`src/Laravel/config/teleframe.php`) sets **no** cache key for the handler substrate — the only `cache` keys are `tstore.cache` (`:516`, `'memory'`, unrelated, media store). So: stock `database` = shared = cross-process OK; anything node-local = broken and unannounced.

## CROSS-PROCESS EVIDENCE
- Shared-instance sharing: **NONE** — each node builds its own `EchoEliminator` + `ReplayDedup` over the *same* `$sends` handle (`src/Teleframe/Handler/UpdateDispatcher.php:93-94`), and the dispatcher is a per-process singleton (`TeleframeServiceProvider.php:145`; `src/Laravel/Console/DaemonCommand.php:925` builds one `HandlerSink` per daemon). All cross-process coordination is 100% delegated to the PSR-16 store. No shared PHP object can save it.
- The write side is equally cache-only: `src/Teleframe/Teleframe.php:369-370` and `src/Teleframe/App/AppRuntime.php:416-417` both call `remember()` on a freshly built `EchoEliminator` over the same container cache. Ingest-side read side: `src/Laravel/Providers/TeleframeServiceProvider.php:351-353` → `MirrorIngesterFactory.php:59` → `SelfOriginatedClassifier:86-95`. A node-local store means node A's send is invisible to node B's echo check **and** to node B's ingest classifier.

## DEAD
1. **`teleframe.handler.dedup_ttl` does not exist.** Documented at `src/Teleframe/Handler/Middleware/ReplayDedup.php:18` and `docs/superpowers/plans/2026-09-08-phase5a-uprate-router.md:17`, and repeated at `docs/superpowers/specs/2026-09-08-uprate-router-design.md:74`. Grep of `src/Laravel/config/teleframe.php` for `dedup_ttl` = **0 hits**; the provider (`:150-156`) never passes `dedupTtl`, so the window is the hardcoded `60` (`ReplayDedup.php:29`). Ops cannot widen it; a slow/retried bus re-runs handlers.
2. **`InMemoryCache::set` discards the TTL** — `src/Teleframe/Handler/InMemoryCache.php:26-31` stores the value and returns, ignoring `$ttl` entirely. In a long-lived plain-PHP daemon (or any unit of code holding this fallback) the send registry and the seen-registry grow without bound. Echo records never expire either.
3. **Asymmetric degradation on the no-PSR-16 path**: the dispatcher silently falls back (`TeleframeServiceProvider.php:148`) while the facade *hard-throws* — `src/Teleframe/Teleframe.php:366`: `'facade send requires a Psr\SimpleCache\CacheInterface binding'`. A plain-PHP host gets a dispatcher that looks like it dedups and does not, and a send path that refuses to run. Neither is a fleet-correct seam.

## BUGS / NUGGETS, ranked by blast radius
1. **Non-atomic dedup check-then-act — duplicate dispatch is possible fleet-wide.** `ReplayDedup.php:57` (`$this->seen->has($key)`) and `:65` (`$this->seen->set(...)`) are two separate round trips. Two nodes draining the same `tg:stream:updates` message concurrently both see "not seen" and both run the handler. The package already knows this exact hazard and built a seam for it — `src/Teleframe/Passport/AtomicCacheStore.php:13`: *"PSR-16 (CacheInterface) exposes get() and delete() as two separate round"* — and never applied it to `ReplayDedup`. This is the single worst fleet finding: it defeats the middleware's only job, and dedup is not idempotent for user handlers with side effects.
2. **`onOwn` can be shadowed by a sibling handler.** `EchoEliminator.php:50-52` re-matches with `HandlerMatcher`, which returns the **first** match by registration/priority (`src/Teleframe/Handler/HandlerMatcher.php:23-26` — plain `foreach`, first hit wins). If two handlers share a constructor and the higher-priority one has `onOwn: false`, the echo is dropped at `:56` and the `onOwn: true` handler below it never runs. The escape hatch is reachable and correctly plumbed (`Teleframe.php:93-95` → `HandlerRegistry.php:69` → `Handler.php:32`) — it is just decided by the wrong (first, not "any") match.
3. **Keys are account-scoped — no cross-account collision.** `EchoEliminator.php:89`: `self::KEY . ':' . $accountId . ':' . $id`; `ReplayDedup.php:55`: `self::KEY.':'.$update->accountId.':'.$update->updateId()`. Both carry the account id. No finding here.
4. **Not droppable, but bypassable.** `UpdateDispatcher.php:96` — `$this->middleware = [$eliminator, $dedup, ...$middleware]` — the two are prepended unconditionally, so a host cannot remove them via the `middleware` argument. They *can* be dropped wholesale by rebinding `UpdateDispatcher::class` (`TeleframeServiceProvider.php:145`) or by using `src/Teleframe/App/AppRuntime.php:416` / `src/Teleframe/Testing/FakeDispatcher.php:60`, which each construct their own onion.
