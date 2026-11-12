You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: the **handler substrate** — the whole `src/Teleframe/Handler/**` tree plus the `Teleframe` facade. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents to audit sub-surfaces in parallel (registry, matcher, pipeline/middleware, dispatcher, echo-eliminator, sink, dedup) — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. This is a READ-ONLY audit. Other agents are editing the tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== CONTEXT: what this project has already fixed, so you do NOT re-report it ===
A long first-release pass just landed and is out of scope for you EXCEPT where noted: Temporal SDK in `require`; the RabbitMQ durability fix; the daemon drains the Redis bus every rotation; `teleframe:routing` now exists and is REGISTERED, and is the only write path that turns a route into `MODE_ACT_ON`; `MediaType` enum; `TLRegistry` canonicalisation.

**But note this one, it is directly in your lane and RECENTLY fixed — verify it, do not re-report it as new:** before those fixes, a host that registered `onMessage('updateNewMessage', …)` received NOTHING, because nothing in `src/` could ever write `MODE_ACT_ON`, and the daemon never consumed the bus in its default mode. Both are now fixed. YOUR JOB IS TO CONFIRM the handler path is now genuinely reachable end to end, and to find whatever is STILL broken in it. If it is not fully reachable, that is your top finding.

=== YOUR AUDIT QUESTION ===
For the handler substrate: **what would make a registered handler silently never fire, fire once when it should fire twice, or receive the wrong payload, for a first real host?**

Hunt specifically for:
- **Reachability.** Trace one concrete path: a real update arriving → the bus → the consumer → the router → the handler pipeline → the user's closure. Find every place that path can STOP SILENTLY. Does an exception in a middleware abort the rest of the onion? Is that intentional and visible?
- **The matcher** is described as zero-regex with exact / `prefix*` / `*` matching, first-match + priority. Verify the precedence rules are actually total and deterministic: what happens with two handlers of equal priority? With a `prefix*` vs a `*`? Is "first match" registration-order (stable) or hash order (unstable across processes)? An unstable order under a fleet is a real bug.
- **The echo eliminator** (Q2d send-time registry with an `onOwn` escape hatch). If the host runs TWO processes (ingest + a web request that sends), does the registry work cross-process, or is it per-process in-memory? The project's own notes say every PSR-16 consumer resolves the host's DEFAULT cache, and a default Laravel install is `database`/`file` — per-node. So on a SCALED fleet, does echo suppression and replay-dedup silently fail? This is a high-value question; answer it with evidence.
- **Dedup**: at-least-once delivery means a crash mid-batch redelivers. Is there dedup on the ingest path, and does it work? (Note: an earlier audit found `Bus\UpdateDedup` had ZERO production callers — check whether that is still true.)
- **Dead code**: a method, middleware, subscription, or config key nothing reaches. `grep` for callers before believing a docblock.
- **A test that passes on an in-memory double and proves nothing about a real fleet.**
- Swallowed exceptions, empty returns, TODO/stub-shaped methods.

=== METHOD ===
Prefer `graphify query "<question>"` from the repo root for a scoped subgraph. Use `grep`/`glob`/`read` to confirm. For every finding, PROVE it by finding the actual call sites, or prove the code is unreferenced.

=== HARD CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED there and phpstan enforces it. Never propose regex in those trees — the matcher is zero-regex BY DESIGN, so a finding that "the matcher should use regex" is wrong; find a real defect instead. `src/Laravel/**` may use regex.
- Session strings and credentials are SECRETS: never print a real value, never read a `.env` value into your report.
- Do NOT run the full test suite or `composer verify`. Never start Redis, docker, or any background process. If you need a single focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse, structured) ===
- `CRITICAL`: a registered handler that silently never fires, or fires wrongly. Each: `file:line`, what happens, what the user observes, the minimal concrete fix.
- `FRICTION`: works but costs a host time. Same shape.
- `DEAD`: unreachable code, dead config, stub-shaped methods, with proof.
- `FAKE-GREEN`: tests that pass without a real driver or a real second process.
- `NUGGETS`: three one-line notes worth keeping.
Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT. No praise, no file-tree summary. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start by orienting in the handler substrate tree.

Now fanning out L2 auditors in parallel across the sub-surfaces while I hold the central path.

Collecting my L2 auditors.
