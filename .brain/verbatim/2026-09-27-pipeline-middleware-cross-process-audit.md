You are an L2 AUDIT subagent. Repo: /home/me/Documents/projects/teleframe (PHP, src/Teleframe/**).

LEVEL CONTRACT: you are L2. Do EXACTLY the one narrow thing below. Do NOT re-plan, do NOT widen scope (you MAY nest, depth limit 5, only if a further independent split appears).

HARD READ-ONLY: do NOT write/edit ANY file. Do NOT git add/commit/push/checkout/stash/reset. Other agents are editing this tree concurrently.
HARD CONSTRAINTS:
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. Never suggest adding preg_*.
- Never print a real session string / credential / .env value. Never read .env.
- Do NOT run the full suite or `composer verify`. No Redis, docker, or background processes. At most ONE focused test file, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command must be wrapped in a real timeout.
- Never ask a question whose answer is in the repo — read and decide.

YOUR ONE LANE: **Pipeline onion, exception visibility, and CROSS-PROCESS correctness of EchoEliminator + ReplayDedup.**

Files: `src/Teleframe/Handler/Pipeline.php`, `src/Teleframe/Handler/Middleware/EchoEliminator.php`, `src/Teleframe/Handler/Middleware/ReplayDedup.php`, `src/Teleframe/Handler/InMemoryCache.php`, plus the PSR-16 resolution in `src/Laravel/Providers/TeleframeServiceProvider.php` and `src/Laravel/config/teleframe.php`.

Answer with `file:line` + the quoted line:
1. **Onion abort semantics.** In `Pipeline.php`, if a middleware `handle()` THROWS: does the onion abort? Do the inner stages run? Is the exception re-thrown to the host, or swallowed? Is it LOGGED? Trace into `UpdateDispatcher` — does a throwing middleware prevent the user's handler from EVER running while the host sees success? That is the worst shape; prove or disprove it. Also: is there a try/catch that logs at `error` and continues, and does that mean a broken middleware disables handlers SILENTLY?
2. **Ordering of middleware.** Is the order of EchoEliminator vs ReplayDedup vs the terminal (handler) fixed, reversed, or dependent on a config array whose default is empty? If a host configures ZERO middleware, does echo suppression / dedup silently not run at all — and what does the user observe then (their own sent message loops back into their handler)? Is the DEFAULT non-empty?
3. **THE FLEET QUESTION — answer YES or NO with evidence.** The PSR-16 cache: which concrete class does `TeleframeServiceProvider` resolve for the handler cache, and what does `config('teleframe.cache.store')` / `CACHE_STORE` default to? A stock Laravel 10/11/12 install defaults to `database` or `file` — PER NODE. So: with the ingest in a daemon process and the SEND in a web request (possibly a different node), does
   (a) EchoEliminator's send-time registry — written by the sender, read by whom? — actually SUPPRESS an echo cross-process, or only intra-process?
   (b) ReplayDedup — written where, read where — work cross-process, and what happens on a second node?
   If the answer is "per-process/per-node only", state precisely what breaks: name the concrete user-visible symptom (own message re-enters handler on node A but not node B; a crash-replayed update runs handlers twice because node B's dedup store is empty; the dedup entry TTL vs the replay window).
   Prove it with: the cache store resolution line, the TTL setting, the key naming, and the fact that `InMemoryCache` (src/Teleframe/Handler/InMemoryCache.php) exists and what binds it and when. If `InMemoryCache` is what the handler middleware actually get, say so bluntly.
4. **Dedup correctness**: is the dedup key narrow enough that two DIFFERENT updates collide (e.g. keyed by peer only, or by a truncated hash, or by update_id that a crash resets)? Is it marked before or after the handler runs (crash window)? Show the ordering.
5. **Dead code**: any method/constructor param/config key on EchoEliminator, ReplayDedup or Pipeline with zero callers in src/. grep each. List with counts.
6. `onOwn` escape hatch: quote where it is read, and what happens if a host does NOT set it (does the own-message still get through, or get silently dropped?).

Useful: graphify may exist at graphify-out/ — `graphify query "<question>"` for a scoped subgraph, then confirm with grep/glob/read. Verify it exists before relying on it.

DELIVERABLE (terse, no praise, every claim with file:line + quoted line):
- `ONION` — exception semantics, with the deciding lines.
- `MIDDLEWARE ORDER` — fixed or config-driven, and the default.
- `FLEET` — definitive YES/NO on cross-process correctness, with the evidence chain.
- `DEDUP` — key, ordering, crash window.
- `DEAD` — unreached members with grep counts.
- `FINDINGS` — ranked by blast radius x likelihood: file:line, mechanism, observable symptom, minimal fix.
If you find nothing critical, say so plainly.
