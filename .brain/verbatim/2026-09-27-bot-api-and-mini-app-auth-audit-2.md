You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: the **Bot HTTP API** (`src/Bot/**`) and **Mini App auth** (the `Route::telegramWebhook` macro, the `tg.miniapp` middleware, Mini App controllers, `src/Laravel/Stubs/miniapp`). Depth <= 5. You MAY and SHOULD spawn your own L2 subagents to audit sub-surfaces in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

**FIRST STEP, MANDATORY:** run `git log --oneline -8` and read those five commit messages in full. They are detailed and authoritative about what was just fixed across Temporal packaging, RabbitMQ durability, notify AMQP, the Redis bus, routing, session revocation, backup, doctor, `MediaType`, and `TLRegistry`. Do NOT re-report anything they describe.

**THEN AUDIT:** what would make this silently fail, half-work, or be wrong for a first real host? Hunt the defect class that cost this project most today — **wired, declared, documented, and inert**:
- A config key declared but read by nothing. A registry at `tests/Config/ConfigKeyRegistry.php` classifies keys READ/DEAD — cross-check it and report any NEW inconsistency.
- A method, event, listener, or middleware registered in a provider that nothing dispatches. (Note: an earlier pass saw `TelegramUpdateReceived::dispatch()` wrapped in `catch (\Throwable) {}` — verify whether that swallows a real dispatch failure, and if so, what a host observes.)
- A guard that returns a default instead of failing by name.
- **Mini App `initData` is CLIENT input.** Is the hash recomputed server-side? Is `auth_date` checked for freshness? Is the query parsed safely, and are DUPLICATE keys handled (a duplicate `hash=` — which value wins)?
- A webhook route that does not verify Telegram's secret token, or verifies it AFTER acting on the payload.
- A swallowed exception, a `catch (\Throwable)` hiding a real failure, an empty `return`, a TODO, a stub-shaped method pretending to work.
- Dead code: a class, method, or branch nothing reaches. `grep` for callers before believing a docblock.
- A test that passes with a fake and proves nothing about the real transport.

**METHOD:** prefer `graphify query "<question>"` from the repo root for a scoped subgraph (much smaller than grepping), then confirm with `grep`/`glob`/`read`. PROVE every finding by finding the actual call sites.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced) — never propose regex there; `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` may use regex. Session strings, bot tokens, `hash` values and credentials are SECRETS: never print a real value, never read a `.env` value, never propose committing one; describe Mini App `initData`, never reproduce it. Do NOT run the full suite or `composer verify`; never start a server, docker, or any background process; one focused test only, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question whose answer is discoverable in this repo — read and decide.

**REPORT (terse):** `CRITICAL` (silent wrong behaviour or security hole: `file:line`, what happens, what the user observes, minimal fix) / `FRICTION` / `DEAD` (with proof) / `FAKE-GREEN` / `NUGGETS` (three one-liners). Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT. No praise, no file-tree summary. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start with the mandatory commit read.

Now dispatching the other two lanes in parallel.

Three L2 lanes are in flight. Meanwhile I'll audit my own lane: the `TelegramUpdateReceived::dispatch()` catch(\Throwable) question.
