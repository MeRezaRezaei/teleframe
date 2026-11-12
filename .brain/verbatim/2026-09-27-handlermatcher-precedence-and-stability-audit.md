You are an L2 AUDIT subagent. Repo: /home/me/Documents/projects/teleframe (PHP, src/Teleframe/**).

LEVEL CONTRACT: you are L2. Do EXACTLY the one narrow thing below. Do NOT re-plan, do NOT widen scope (you MAY nest, depth limit 5, only if a further independent split appears).

HARD READ-ONLY: do NOT write/edit ANY file. Do NOT git add/commit/push/checkout/stash/reset. Other agents are editing this tree concurrently.
HARD CONSTRAINTS:
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. The matcher is zero-regex BY DESIGN (exact / `prefix*` / `*`). "The matcher should use regex" is a WRONG finding — find a real defect instead. Do not suggest preg_*.
- Never print a real session string / credential / .env value. Never read .env.
- Do NOT run the full suite or `composer verify`. No Redis, docker, or background processes. At most ONE focused test file, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command must be wrapped in a real timeout.
- Never ask a question whose answer is in the repo — read and decide.

YOUR ONE LANE: **HandlerMatcher + HandlerRegistry + HandlerMatch precedence, determinism, and stability.**

Files: `src/Teleframe/Handler/HandlerMatcher.php`, `HandlerRegistry.php`, `HandlerMatch.php`, `Handler.php`, and `src/Teleframe/Handler/Keyboard/MenuRouter.php` + `KeyboardRegistry.php` (the second matcher).

Answer DEFINITIVELY, quoting `file:line` and the line itself:
1. **Total order?** Is precedence a TOTAL, DETERMINISTIC order over all registered handlers? Two handlers with EQUAL priority — what happens, and is it specified? Does priority default to 0 and collide silently?
2. **prefix\* vs \*** — for pattern `'*'` and pattern `'newMessage*'` and event `'newMessage'`, which wins? What about `'*'` registered FIRST vs LAST? Is the wildcard/prefix/ specificity ranking actually implemented, or is it purely "first match in registration order"?
3. **Registration order vs hash order — THE PRODUCTION QUESTION.** Determine HOW the candidate list is ordered. Specifically: does any `array` get iterated whose keys are user-supplied strings (e.g. keyed by event name or by handler id) such that iteration order is insertion order in one process but differs across processes (e.g. after a config/JSON decode, a service-provider array, or a `static` cache)? If the container/registry is rebuilt per process and handlers are registered in a different order in a different process (e.g. `EventServiceProvider` order, config file order, wildcard catch-all registered by a package auto-discovery before the host's), then "first match" is a **different handler on a different node** — an unstable order under a fleet. ANSWER YES OR NO DEFINITIVELY with the exact code that establishes the order, and if unstable, show the two orders that differ and what the user observes (handler A fires on web node, handler B fires on the daemon).
4. **Hot reload**: `src/Teleframe/Ingest/AccountRouteSeeder.php` mentions a "catch-all seeder" and "hot-reload". Does a catch-all `*` handler/rule registered by the package SHADOW a host's explicit handler under first-match? Quote the ordering that proves it.
5. Dead code: any public method on HandlerMatcher/HandlerRegistry/HandlerMatch/MenuRouter/KeyboardRegistry with ZERO callers in src/ (grep for each). List them with the grep evidence.
6. **Wrong payload / fire-once-when-twice**: can the same handler match twice for one update (e.g. registered under two patterns, or matcher returning multiple)? Is `first-match` enforced, and where? Can a handler that should fire twice (e.g. two distinct peers) fire once due to a cache keyed too coarsely? Check `UpdateRoutingCache` and `InMemoryCache` if the matcher consults them.

Useful: graphify may exist at graphify-out/ — `graphify query "<question>"` for a scoped subgraph, then confirm with grep/glob/read. Verify it exists before relying on it.

DELIVERABLE (terse, no praise, every claim with file:line + quoted line):
- `ORDER` — exactly how candidates are ordered, with the proving line.
- `TIES` — equal-priority and prefix-vs-wildcard behavior, with evidence.
- `STABILITY` — YES/NO stable across processes, with the concrete divergence if NO, and what the operator observes.
- `DEAD` — unreached methods with grep counts.
- `FINDINGS` — ranked by blast radius x likelihood, each with file:line, mechanism, observable symptom, minimal fix.
If you find nothing critical, say so plainly.
