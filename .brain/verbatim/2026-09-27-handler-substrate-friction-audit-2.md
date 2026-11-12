You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: the **handler substrate** — the whole `src/Teleframe/Handler/**` tree plus the `Teleframe` facade. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents (registry, matcher, pipeline/middleware, dispatcher, echo-eliminator, sink, dedup) in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. Read-only audit. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== CRITICAL CONTEXT FOR YOUR LANE ===
An earlier audit proved a host that registered `onMessage('updateNewMessage', …)` received NOTHING: nothing in `src/` could ever write `MODE_ACT_ON`, and the daemon never consumed the bus in default mode. BOTH are now fixed (`teleframe:routing` exists and is registered; the daemon drains every rotation).

**So your primary job is to CONFIRM the handler path is genuinely reachable end to end now, and to find whatever is STILL broken in it.** If it is not fully reachable, that is your top finding — verify it rather than assuming the fix landed. Trace a real update from arrival to a user's closure and find every place the path can still stop SILENTLY.

Also already fixed, out of scope: Temporal packaging, the RabbitMQ upload data-loss fix, notify AMQP reconnect/credentials, the Redis consumer group, stream bounds, reclaim verbs, revoked-session handling, the `MediaType` enum, `TLRegistry` canonicalisation.

=== YOUR AUDIT QUESTION ===
**What would make a registered handler silently never fire, fire once when it should fire twice, or receive the wrong payload, for a first real host?**

Hunt for:
- **REACHABILITY.** Every point the path can stop silently. Does an exception in a middleware abort the rest of the onion — and is that visible to the host, or swallowed?
- **THE MATCHER** is zero-regex by design (exact / `prefix*` / `*`, first-match + priority). Verify the precedence is TOTAL and DETERMINISTIC: two handlers of equal priority? a `prefix*` vs a `*`? Is "first match" registration order (stable) or hash order (UNSTABLE ACROSS PROCESSES)? An unstable order under a fleet is a real production bug — answer it definitively.
- **THE ECHO ELIMINATOR** (Q2d send-time registry with an `onOwn` escape hatch). If the host runs TWO processes (ingest + a web request that sends), does the registry work CROSS-PROCESS or is it per-process in-memory? The project's own notes say every PSR-16 consumer resolves the host's DEFAULT cache, and a stock Laravel install is `database`/`file` — PER NODE. So on a SCALED fleet, does echo suppression and replay-dedup silently fail? High-value question — answer with evidence.
- **DEDUP**: at-least-once delivery means a crash mid-batch redelivers. Is dedup on the ingest path, and does it work? An earlier audit found `Bus\UpdateDedup` had ZERO production callers — check whether that is STILL true.
- **Dead code**: a method, middleware, subscription, or config key nothing reaches. `grep` for callers before believing a docblock.
- **FAKE-GREEN**: a test that passes on an in-memory double and proves nothing about a real fleet.
- Swallowed exceptions, empty returns, stub-shaped methods.

=== METHOD ===
Prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`glob`/`read`. PROVE every finding by quoting the line and naming the call sites.

=== HARD CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. The matcher is zero-regex BY DESIGN, so "the matcher should use regex" is a WRONG finding — find a real defect instead.
- Session strings and credentials are SECRETS: never print a real value, never read a `.env` value.
- Do NOT run the full test suite or `composer verify`. Never start Redis, docker, or any background process. If you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse) ===
- `CRITICAL`: a registered handler that silently never fires, or fires wrongly. Each: `file:line`, the exact mechanism, what the user observes, the minimal concrete fix.
- `REACHABILITY VERDICT`: is the path end to end alive now? One paragraph, with the line that proves it either way.
- `FLEET`: a definitive yes/no on cross-process correctness (echo suppression, dedup), with evidence.
- `FRICTION` / `DEAD` / `FAKE-GREEN`.
- `NUGGETS`: three one-line notes worth keeping.
Rank by blast radius × likelihood. No praise. If you find nothing critical, say so plainly.

I'll start by mapping the handler substrate.

Now fanning out L2 subagents in parallel while I prove the dispatcher's parameter resolution myself.
