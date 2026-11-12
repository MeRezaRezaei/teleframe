READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP package). You are an L2 agent, depth 2. You own ONE narrow question. Do NOT edit/write ANY file. Do NOT git add/commit/checkout/stash. Do NOT run the full test suite or `composer verify`. Do NOT start redis/docker/background processes. EVERY bash command must be wrapped in a real timeout, e.g. `timeout -k 5 60 grep -rn ... `. You MAY spawn your own L3 subagents if the question splits.

QUESTION — FLEET / CROSS-PROCESS CORRECTNESS: are these three stateful features correct when the host runs MORE THAN ONE PROCESS (a `teleframe:daemon` ingest process on node A + `php artisan queue:work`/an FPM web request that sends on node B, possibly a different machine)?

The three features:
1. ECHO SUPPRESSION — `src/Teleframe/Handler/Middleware/EchoEliminator.php` (reads a PSR-16 cache written by `src/Teleframe/Teleframe.php::send()` around line 360-376 and by `src/Teleframe/App/AppRuntime.php::rememberSend()` around line 399-425).
2. REPLAY DEDUP — `src/Teleframe/Handler/Middleware/ReplayDedup.php` (PSR-16 `has()`/`set()`).
3. Also check `src/Teleframe/Ingest/SelfOriginatedClassifier.php` which reads `EchoEliminator::KEY.':'.$accountId.':'.$value` straight off the same cache.

Answer definitively, with `file:line` and quoted code:

A. RESOLUTION: find EVERY place a `Psr\SimpleCache\CacheInterface` is resolved for these three. For each, quote the resolution expression. Specifically: does `src/Laravel/Providers/TeleframeServiceProvider.php` bind `Psr\SimpleCache\CacheInterface` itself, or does it merely do `$app->bound(CacheInterface::class) ? $app->make(...) : new InMemoryCache`? If the latter, then the store is whatever the HOST configured. Report: is there a config key in `src/Laravel/config/teleframe.php` that lets the host point these at a dedicated shared store (e.g. a `cache` / `store` / `redis` key)? If NO such key exists, say so — that is the finding.

B. DEFAULT: what cache store does a stock Laravel app use, and does this repo pin one anywhere (grep `CACHE_STORE`, `cache.default`, `cache.stores` in src/ and any config/, .env.example, .gitlab-ci.yml, examples/)? Is there an `array` or `file` or `InMemoryCache` fallback that would be selected in some plausible default configuration?

C. FALLBACK: `src/Teleframe/Handler/InMemoryCache.php` is a per-process array. Name EVERY production path that can end up with it (quote the lines). Then state plainly: if a host's cache store is per-node (`file`) or per-process (`array`), what breaks — echo suppression, dedup, or both — and what is the user-visible symptom?

D. ATOMICITY: `ReplayDedup` does `$seen->has($key)` then `$seen->set(...)` (two round-trips, not atomic). PSR-16 has an `add()` for exactly this. Confirm from the code that `add()` is never used, and state the concurrency consequence for two consumers on two nodes processing the same redelivered entry simultaneously.

E. Report the TTLs in seconds for both middlewares and where each TTL is configured from (constructor default vs config key), quoting lines.

Report format, terse: A/B/C/D/E, each with `file:line` + quoted line + one-sentence verdict. End with one line: `FLEET VERDICT: CORRECT / BROKEN under <condition>`. No praise. No speculation without a quote.

I'll start by locating the files in question.
