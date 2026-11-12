You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: the **Bot HTTP API** and **Mini App auth**. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents to audit sub-surfaces in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. Read-only audit. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== ALREADY FIXED — do NOT re-report any of it ===
Five commits just landed: temporal/sdk moved to `require` and the worker now ships in the dist tarball; one `TELEFRAME_TEMPORAL_TASK_QUEUE` knob drives both the arm and serve sides; the RabbitMQ upload path no longer acks-and-deletes the file on failure (bounded requeue + a real `tstore.upload.dl` dead-letter); the notify AMQP path reconnects, refuses stock guest/guest against a remote broker, and `auto` now prefers a configured broker; the daemon drains the Redis bus every rotation and creates its consumer group; the Redis adapter gained `xpending`/`xautoclaim`/`xrange`/`xdel`/`hdel`/`MAXLEN`; `teleframe:routing` is the only routing write path; a revoked auth key is terminal, recorded as `revoked_at`, and refuses by name; `MediaReference::$media_type` is a `MediaType` enum; `TLRegistry::register()` canonicalises a schema line before crc32.

=== YOUR AUDIT QUESTION ===
For the Bot HTTP API (`src/Bot/**`) and Mini App auth (the `Route::telegramWebhook` macro, the `tg.miniapp` middleware, Mini App controllers, `src/Laravel/Stubs/miniapp`): **what would make this silently fail, half-work, or be wrong for a first real host application?**

Hunt the defect class that cost this project most today: **wired, declared, documented, and inert.** Concretely:
- A config key declared but read by nothing. A registry at `tests/Config/ConfigKeyRegistry.php` classifies keys READ/DEAD — cross-check it and report any NEW inconsistency.
- A method, event, listener, or middleware registered in a provider that nothing dispatches.
- A guard that returns a default instead of failing by name.
- A test that passes with a fake and proves nothing about the real transport.
- **Mini App `initData` is CLIENT input.** Is the hash recomputed server-side? Is the `auth_date` checked for freshness? Is the query string parsed safely, and are DUPLICATE keys handled (a duplicate `hash` key in a query string — which parser wins?)?
- A webhook route that does not verify Telegram's secret token, or verifies it AFTER acting on the payload.
- A swallowed exception, a `catch (\Throwable)` hiding a real failure, an empty `return`, a TODO, or a stub-shaped method pretending to work.
- Dead code: a class, method, or branch nothing reaches. `grep` for callers before believing a docblock.

=== METHOD ===
Prefer `graphify query "<question>"` from the repo root for a scoped subgraph (much smaller than grepping). Confirm with `grep`/`glob`/`read`. For every finding, PROVE reachability or unreachability by finding the actual call sites.

=== HARD CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED there and phpstan enforces it. Never propose regex in those trees. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` MAY use regex.
- Session strings, bot tokens, `hash` values and API credentials are SECRETS: never print a real value, never read a `.env` value, never propose committing one. Describe Mini App `initData`, never reproduce it.
- Do NOT run the full test suite or `composer verify`. Never start a server, docker, or any background process. If you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse) ===
- `CRITICAL`: silent wrong behaviour or a security hole a first host would hit. Each: `file:line`, what happens, what the user observes, the minimal concrete fix.
- `FRICTION`: works but costs a host time.
- `DEAD`: unreachable code, dead config, stub-shaped methods, with proof.
- `FAKE-GREEN`: tests that pass without the real dependency.
- `NUGGETS`: three one-line notes worth keeping.
Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT. No praise, no file-tree summary. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start by orienting on the surface.

Dispatching L2 auditors in parallel across the sub-surfaces.
