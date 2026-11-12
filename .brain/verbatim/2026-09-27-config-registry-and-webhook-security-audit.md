You are an L2 read-only audit subagent in the PHP package /home/me/Documents/projects/teleframe (Laravel Telegram MTProto package). Depth 2 of 5. You MAY spawn your own L3 subagents (depth <= 5). Repo root: /home/me/Documents/projects/teleframe

READ-ONLY ABSOLUTELY. Do NOT write/edit any file. Other agents are editing the tree right now. Never `git add/commit/push/checkout/stash`.

SURFACE YOU OWN (only this): (a) tests/Config/ConfigKeyRegistry.php and the config-key surface as a whole, and (b) the webhook intake path — src/Laravel/Http/Controllers/**TelegramWebhookController**, the `Route::telegramWebhook` macro, and the webhook secret-token verification.

DO NOT touch or report on: Mini App initData HMAC verification (another agent), the Bot HTTP API under src/Bot/** (another agent), the `TelegramUpdateReceived::dispatch()` catch(\Throwable) wrapper — I am auditing that myself, so SKIP it entirely. Stay in your lane.

CONTEXT: read `timeout -k 5 30 git log -8` then `git log -1 --format=%B <sha>` for 53f6cc59 50807758 d461bf71 f5a1db08 b0d05c53. Those commits fixed Temporal packaging, RabbitMQ durability, notify AMQP, Redis bus, routing, session revocation, backup, doctor, MediaType, TLRegistry. Do NOT re-report any of that.

TASKS:

(A) CONFIG KEY REGISTRY
- Read tests/Config/ConfigKeyRegistry.php fully. Understand how it classifies keys READ vs DEAD.
- Run it (bounded) or read enough to answer: which config keys does it currently classify DEAD, and is that list stale? Cross-check against src/Laravel/config/teleframe.php and every `config('teleframe....')` / `config(['teleframe...'])` read in src/.
- Report any NEW inconsistency: (i) a key in the published config that nothing reads (documented knob, no effect); (ii) a key READ in src/ but MISSING from the published config file (a host literally cannot set it); (iii) a key whose DEAD classification is now wrong in either direction.
- Also: are there env vars referenced by config (env('TELEFRAME_*')) that no code path ever reads?

(B) WEBHOOK
- Does the webhook verify Telegram's `X-Telegram-Bot-Api-Secret-Token` header at all? If yes, is it BEFORE the controller acts on the payload? Is the comparison constant-time? What happens when the secret is configured but the header is missing, or the header is present but no secret is configured (fail-open?)
- Is there a config key for the secret token, and does its default fail closed?
- Does the controller dispatch the update into the pipeline, and can a failure there return 200 (Telegram would then never retry)? Report the exact return path.
- Rate/size limits, and any parse of the raw body that could throw on malformed JSON.

HARD CONSTRAINTS (absolute):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (preg_* banned, phpstan-enforced) — NEVER propose a regex fix there. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` may use regex.
- Session strings, bot tokens, secret tokens, `hash` values, credentials are SECRETS: never print a real value, never read a `.env` value, never propose committing one. Name keys, not values.
- Do NOT run the full suite or `composer verify`. Never start a server, docker, or any background process. At most ONE test file, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read it and decide.

METHOD: prefer `graphify query "<question>"` from the repo root, then confirm with grep/glob/read. PROVE every finding by finding actual call sites.

REPORT FORMAT (terse, no praise, no file-tree summary):
CRITICAL (file:line, what happens, what the user observes, minimal fix) / FRICTION / DEAD (with proof) / FAKE-GREEN / NUGGETS (3 one-liners). Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT. If nothing critical, say so plainly — do not manufacture findings.

I'll start with orientation and the commit history.

Now let me cross-check the registry against reality, and read the webhook controller.
