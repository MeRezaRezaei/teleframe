You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: the **handler substrate** — the whole `src/Teleframe/Handler/**` tree plus the `Teleframe` facade. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents (registry, matcher, pipeline/middleware, dispatcher, echo-eliminator, sink, dedup) in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

**FIRST STEP, MANDATORY:** run `git log --oneline -8` and read those five commit messages in full.

**CRITICAL CONTEXT FOR YOUR LANE — THIS IS YOUR PRIMARY DELIVERABLE.** An earlier audit proved a host that registered `onMessage('updateNewMessage', …)` received NOTHING: nothing in `src/` could write `MODE_ACT_ON`, and the daemon never consumed the bus in default mode. Both were JUST fixed. **So your job is to CONFIRM the handler path is genuinely reachable end to end now, and to find whatever is STILL broken in it.** Verify it — do not assume the fix landed. Trace a real update from arrival to a user's closure and find every place the path can still stop SILENTLY. If it is not fully reachable, that is your top finding.

**THEN AUDIT:** what would make a registered handler silently never fire, fire once when it should fire twice, or receive the wrong payload?
- Every point the path can stop silently. Does an exception in a middleware abort the onion — and is that VISIBLE to the host or swallowed?
- **THE MATCHER** is zero-regex BY DESIGN (exact / `prefix*` / `*`, first-match + priority). Verify the precedence is TOTAL and DETERMINISTIC: two handlers of equal priority? a `prefix*` vs a `*`? Is "first match" registration order (stable) or hash order (UNSTABLE ACROSS PROCESSES)? An unstable order under a fleet is a real production bug — answer definitively.
- **THE ECHO ELIMINATOR** (send-time registry with an `onOwn` escape hatch). With TWO processes (ingest + a web request that sends), does it work CROSS-PROCESS or is it per-process in-memory? The project's own notes say every PSR-16 consumer resolves the host's DEFAULT cache, and a stock Laravel install is `database`/`file` — PER NODE. So on a SCALED fleet, does echo suppression and replay-dedup silently fail? High-value — answer with evidence.
- **DEDUP**: at-least-once means a crash mid-batch redelivers. Is dedup on the ingest path and does it work? An earlier audit found `Bus\UpdateDedup` had ZERO production callers — check whether that is STILL true.
- Dead code: a method, middleware, subscription, or config key nothing reaches. `grep` for callers.
- FAKE-GREEN: a test passing on an in-memory double and proving nothing about a real fleet.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`glob`/`read`. PROVE every finding by quoting the line and naming the call sites.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — the matcher is zero-regex BY DESIGN, so "the matcher should use regex" is a WRONG finding; find a real defect instead. Session strings and credentials are SECRETS: never print a real value, never read a `.env` value. Do NOT run the full suite or `composer verify`; never start Redis, docker, or any background process; one focused test only, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question whose answer is discoverable in this repo — read and decide.

**REPORT (terse):** `CRITICAL` (a registered handler that silently never fires, or fires wrongly: `file:line`, mechanism, what the user observes, minimal fix) / `REACHABILITY VERDICT` (is the path end to end alive now? one paragraph, with the line that proves it either way) / `FLEET` (definitive yes/no on cross-process correctness, with evidence) / `FRICTION` / `DEAD` / `FAKE-GREEN` / `NUGGETS` (three one-liners). Rank by blast radius × likelihood. No praise. If you find nothing critical, say so plainly.

I'll start with the mandatory first step.

Now let me survey the handler tree and dispatch parallel L2 audits.

Dispatching 4 parallel L2 auditors, then I'll trace the core path myself.

Now my own primary deliverable — the end-to-end reachability trace.

Found something significant. Verifying the `forwardKey` on the event path.

Confirming the CRITICAL finding by executing the real classes.
