You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: the **Bot HTTP API** and **Mini App auth**. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents to audit sub-surfaces in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. This is a READ-ONLY audit. Other agents are editing the tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== CONTEXT: what this project has already fixed, so you do NOT re-report it ===
A long first-release pass just landed. Already fixed and committed: temporal/sdk moved to `require` and the worker ships in dist; one `TELEFRAME_TEMPORAL_TASK_QUEUE` knob drives both arm and serve sides; the RabbitMQ upload path no longer acks-and-deletes the file on failure (bounded requeue + a real `tstore.upload.dl` dead-letter); the notify AMQP path reconnects, refuses stock guest/guest remotely, and `auto` now prefers a configured broker; the daemon drains the Redis bus every rotation and creates its consumer group; the Redis adapter gained `xpending`/`xautoclaim`/`xrange`/`xdel`/`hdel`/`MAXLEN`; `teleframe:routing` is the only routing write path; a revoked auth key is terminal and recorded as `revoked_at` with a `TelegramSessionRevoked` event; `MediaReference::$media_type` is now a `MediaType` enum; `TLRegistry::register()` now canonicalises a schema line before crc32. IGNORE all of that. You are auditing the BOT HTTP API and MINI APP surfaces only.

=== YOUR AUDIT QUESTION ===
For the Bot HTTP API (`src/Bot/**`) and Mini App auth (`Route::telegramWebhook` macro, the `tg.miniapp` middleware, `src/Laravel/Http/Middleware/**`, Mini App controllers, `src/Laravel/Stubs/miniapp`): **what would make this silently fail, half-work, or be wrong for a first real host application?**

Look specifically for the defect class that cost this project the most today: **wired, declared, documented, and inert.** Concretely hunt for:
- A config key that is declared but read by nothing (dead config). There is a registry at `tests/Config/ConfigKeyRegistry.php` classifying keys READ/DEAD — cross-check against it and report any NEW inconsistency.
- A method, event, listener, or middleware registered in a provider that nothing ever dispatches or triggers.
- A guard/refusal that returns a default instead of failing by name.
- A test that passes with a fake and proves nothing about the real transport.
- Input validation that trusts a client-supplied value (Mini App init data is a CLIENT value: is the hash recomputed server-side, is the auth date checked for freshness, is the query string parsed safely?).
- A webhook route that does not verify Telegram's secret token, or verifies it after acting on the payload.
- A catch block that swallows, or a `catch (\Throwable)` that hides a real failure.
- Dead code: a class, method, or branch nothing reaches (`grep` for callers before believing a docblock).
- An empty `return`, a TODO, a `throw new RuntimeException('not implemented')`, or a stub-shaped method pretending to work.

=== METHOD ===
Prefer `graphify query "<question>"` from the repo root — it gives a scoped subgraph far smaller than grepping. Use `grep`/`glob` to confirm. For anything that looks like a defect, PROVE reachability or unreachability by finding the actual call sites.

=== HARD CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED there and phpstan enforces it. Never propose adding regex in those trees. `src/Laravel/**`, `src/Schema/**` and `src/Bot/**` MAY use regex.
- Session strings, bot tokens, `hash` values and API credentials are SECRETS: never print a real value, never read a `.env` value into your report, never propose committing one. Mini App `initData` in your report must be described, never reproduced.
- Do NOT run the full test suite or `composer verify`. Never start a server, docker, or any background process. If you need a single focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse, structured) ===
- `CRITICAL`: silent wrong behaviour or a security hole a first host would hit. Each: `file:line`, what happens, what the user observes, the minimal concrete fix.
- `FRICTION`: works but costs a host time or a support ticket. Same shape.
- `DEAD`: unreachable code, dead config, stub-shaped methods. `file:line` + proof it is unreferenced.
- `FAKE-GREEN`: tests that pass without the real dependency.
- `NUGGETS`: three one-line notes worth keeping.
Rank everything by blast radius × likelihood for a FIRST REAL DEPLOYMENT. No praise, no file-tree summary. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start with a scoped graph query and a real look at the surfaces.

Four L2 audits dispatched in parallel. Waiting for results.
