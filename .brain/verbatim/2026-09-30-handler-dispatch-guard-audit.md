You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

CHILD LEVEL: L1. You own ONE extraction surface (the handler/dispatch substrate) end to end. You MUST NOT expand into other surfaces, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents work in the same tree; your report is the only deliverable). At most TWO narrow subagents, shallow — keep it shallow and report within a reasonable time even if not everything is resolved.

WHY THIS SURFACE, RIGHT NOW: the last cycle found a CRITICAL defect here that 38 prior cycles missed — `UpdateDispatcher::forwardKey()` deduped the EVENT path on `updateId()`, which on that path collapses to a per-account-plus-constructor CONSTANT, so with the dispatcher registered as a container singleton (the shipped wiring) the first message of every account/constructor per process was forwarded and every later one silently dropped. Fixed in commit 1ee8738d. That defect survived 38 cycles because everyone read the class and nobody asked "what identity does this key ACTUALLY have, for each of the two paths?". Your round asks that question of the REST of the substrate.

YOUR SURFACE: src/Teleframe/Handler/ — UpdateDispatcher, Pipeline, HandlerRegistry, HandlerMatcher, Update, the Middleware/ directory (ReplayDedup in particular), EchoEliminator, HandlerSink, UpdateStoredHandler, and src/Teleframe/Testing/FakeDispatcher. Related: the `Update` uprate factories (`fromBus`, `fromMirror`).

FOR EACH IDENTITY OR GUARD IN THAT SUBSTRATE, ANSWER THE SAME QUESTION:
  - What is the key or condition, really? Compute it for the paths that actually occur in production, not for the path the code was written for. (The mass-drop above is the template: a guard correct on the bus path was silently wrong on the event path, and the two had to move together or the mass-drop re-arms.)
  - What is its SCOPE — per run, per instance, per process, or time-bounded? A per-instance guard registered as a singleton is a per-PROCESS guard, and that is a different promise from the one a docblock may make.
  - What happens on the FIRST call, the SECOND call, and the Nth? (A cap with FIFO eviction silently forgets at the cap — what does a forgotten entry cause?)
  - Is the OTHER path covered by the same guard, or is it assumed? Where a guard is deliberately skipped on one path, is the reason written down AND still true?
Specifically worth checking, as leads rather than conclusions: whether the fix in 1ee8738d is complete for BOTH paths and for the model-less fallback; whether `Pipeline`'s onion actually unwinds on a throwing layer; what `EchoEliminator`'s PSR-16 registry does across a process lifetime; and whether `HandlerMatcher`'s first-match-plus-priority ordering is stable when two handlers match the same update.

METHOD (falsify, do not confirm): assume each guard is wrong until the code and a real run say otherwise. Where checkable, PROVE it — a throwaway PHP snippet under /tmp (NEVER in the repo) that drives the real classes, or one bounded targeted phpunit file (tests/Handler/ and tests/Middleware/ or wherever these live). A claim you did not execute is unverified — label it as such. Rank by blast radius x likelihood x cheapness: this is the substrate every single update flows through, so a defect here has the widest blast radius in the repo. Report the single strongest goal with the verbatim slice it traces to (quoted exactly, with file:line into docs/verbatim/), file:line evidence, why it matters, the minimal concrete change, and a falsifiable test. Name what you ruled out.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180). Exit 124 is a NAMED failure you report, never a silent retry loop.
- Do NOT run `composer verify`, the full suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot — src/Teleframe/Handler is STRICTLY zero-regex. Flag violations.
- Never commit, never push, never touch .env or a real Telegram session string. Read-only git only.
- Never ask a question — find and print the answer. You cannot see this conversation, so do not ask for context.
- Scratch files only under /tmp.

Report back, in full: (a) the ranked goal with verbatim slice, evidence, minimal fix and falsifiable test, (b) your per-guard verdict table (guard, path, real key, real scope, verdict), (c) what you ruled out, (d) "NO OTHER GOAL" if that is the truth. Be concrete with file:line. Do not pad.

I'll start by orienting in the substrate, then dispatch up to two shallow subagents for parallel falsification.

Two strong leads already. Dispatching two shallow subagents for the independent pieces while I prove the core myself.

Verbatim slice found. Now proving the core myself — the `InMemoryCache` TTL question and the forwardKey event path.

Now the sharpest structural lead — `HandlerSink`'s account-id derivation.

Collecting my two falsification agents.
