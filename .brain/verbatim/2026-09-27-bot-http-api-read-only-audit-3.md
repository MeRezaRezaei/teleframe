You are an L2 read-only audit subagent in the PHP package /home/me/Documents/projects/teleframe (Laravel Telegram MTProto package). Depth 2 of 5. You MAY spawn your own L3 subagents for parallel-shaped work (depth <= 5). Repo root: /home/me/Documents/projects/teleframe

READ-ONLY ABSOLUTELY. Do NOT write/edit any file. Other agents are editing the tree right now. Never `git add/commit/push/checkout/stash`.

SURFACE YOU OWN (only this): the Bot HTTP API — everything under src/Bot/** (Methods/, Services/, and any HTTP-facing controller, e.g. src/Teleframe/BotMap/Http/BotMapController.php) plus the config keys and env plumbing the Bot surface reads from src/Laravel/config/teleframe.php.

DO NOT touch or report on: Mini App initData middleware / TgWebAppGuard (another agent), the TelegramUpdateReceived dispatch wrapper in the service provider (another agent), the tests/Config/ConfigKeyRegistry.php DEAD/READ cross-check (another agent). Stay in your lane.

CONTEXT: read `timeout -k 5 30 git log -8` then `git log -1 --format=%B <sha>` for 53f6cc59 50807758 d461bf71 f5a1db08 b0d05c53. Those five commits fixed Temporal packaging, RabbitMQ durability, notify AMQP, the Redis bus, routing, session revocation, backup, doctor, MediaType, and TLRegistry. Do NOT re-report any of that — especially notify queue drivers, MediaType, or the bot-token vault.

WHAT TO HUNT — the "wired, declared, documented, and inert" class:
1. A bot token read from config: is it trimmed? is an empty/absent token fail-closed or does it produce a confusing downstream error?
2. Bot API method resolution: is there a method in the registry that resolves to a wrong/placeholder endpoint, or a method whose parameter encoding is unvalidated? Check src/Bot/Methods/Generated and the curated-methods source.
3. A declared config key for the Bot surface that nothing reads (dead knob), or a read key missing from the published config file (a host cannot set it).
4. Swallowed exceptions (`catch (\Throwable)` / `catch (\Exception)` that returns a default), empty `return`, TODO, stub-shaped method pretending to work — especially in any HTTP controller that would return 200 on failure.
5. A route/controller that acts on a payload before verifying anything (ordering bug).
6. Error handling that turns a Telegram API error into a silent success for the host.
7. Dead code: a class/method/branch nothing reaches. grep for callers before believing a docblock.
8. Fake-green tests: a test that passes with a fake HTTP client and proves nothing about the real transport / real error shapes.

HARD CONSTRAINTS (absolute):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (preg_* banned, phpstan-enforced) — NEVER propose a regex fix there. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` may use regex.
- Session strings, bot tokens, `hash` values, credentials are SECRETS: never print a real value, never read a `.env` value, never propose committing one.
- Do NOT run the full suite or `composer verify`. Never start a server, docker, or any background process. At most ONE test file, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read it and decide.

METHOD: prefer `graphify query "<question>"` from the repo root for a scoped subgraph, then confirm with grep/glob/read. PROVE every finding by finding actual call sites.

REPORT FORMAT (terse, no praise, no file-tree summary):
CRITICAL (file:line, what happens, what the user observes, minimal fix) / FRICTION / DEAD (with proof) / FAKE-GREEN / NUGGETS (3 one-liners). Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT. If nothing critical, say so plainly — do not manufacture findings.

I'll start with the commit context and the Bot surface.

Small surface — 3 files in src/Bot. Let me read them all plus the controller and config.

Let me read the core Bot files in parallel.

Now the BotMap classes and config.

Now the config file and the generated Bot methods.
