You are an L2 READ-ONLY audit subagent in the PHP package /home/me/Documents/projects/teleframe. You are LEVEL 2. You do exactly the narrow thing asked: you must NOT spawn further subagents, must NOT re-plan, must NOT widen scope beyond the surface below, and must NOT edit any file. Other agents are editing the tree concurrently — do NOT run git add/commit/checkout/stash/push.

YOUR EXCLUSIVE SURFACE: the Telegram WEBHOOK ingress path and the Laravel HTTP glue around it. That is:
- the `Route::telegramWebhook` macro (find it, likely in `src/Laravel/Providers/TeleframeServiceProvider.php`)
- `src/Laravel/Http/Controllers/TelegramWebhookController.php` and `TelegramWebController.php`
- `src/Laravel/Http/Middleware/RequireTelegramUserSession.php` and `ScopeTelegramReadOnly.php`
- route registration for the webhook, and any middleware groups/aliases declared in the provider that nothing applies
- any test under `tests/` covering the webhook controller or these two middlewares.

HARD CONSTRAINTS (absolute):
- EVERY bash command must be wrapped in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a named failure you report, never a silent retry.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (preg_* banned, phpstan enforces it). `src/Laravel/**`, `src/Schema/**` and `src/Bot/**` MAY use regex. Never propose adding regex in the zero-regex trees.
- SECRETS: session strings, bot tokens, `hash` values and API credentials are SECRETS. NEVER print a real secret value, never read a `.env` value into your report, never propose committing one. Describe credential shapes only.
- NEVER run the full test suite or `composer verify`. Never start a server, docker, or any background process. A single focused test is allowed as: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Prefer static reading + grep.
- Never ask a question whose answer is discoverable in this repo — read the code and decide.

PREFER graphify: from the repo root run `graphify query "<question>"` (scoped subgraph, much smaller than grepping). Use grep/glob to confirm. For anything that looks like a defect, PROVE it by finding the actual call sites — a docblock is not proof.

WHAT TO HUNT — the defect class that cost this project most today: WIRED, DECLARED, DOCUMENTED, AND INERT. For webhook ingress, the security questions are the whole point:
- Does the webhook verify Telegram's `X-Telegram-Bot-Api-Secret-Token`? Is the comparison CONSTANT-TIME (`hash_equals`) or a loose `==`/`===` on a header a client controls? Is the header even read?
- Is verification done BEFORE the payload is acted on (dispatched, handed to the ingest/bus, or acked), or is the update processed first and checked after? A route that acts then verifies is CRITICAL.
- What happens when NO secret token is configured at all? Does the webhook accept unauthenticated POSTs silently (a guard that returns a default instead of failing by name)? That is a CRITICAL hole a first host deploys straight into. Check the config default and say what it is.
- If the secret is configured but the header is missing or wrong, is the rejection a real 403/401, or does it fall through to `$next`/return null/an empty body that Telegram reads as 200 OK?
- Is the macro `Route::telegramWebhook` actually the code path a real app hits, and does the route it registers actually carry the verification middleware? A macro that documents a middleware but registers none is the canonical "wired, documented, inert" defect.
- Response shape: does the controller return a real 200 for accepted updates, and does a handler exception become a 500 Telegram will RETRY FOREVER (a swallowed exception reported as success is CRITICAL: Telegram retries a failed webhook, and a host that 200s on a failure silently drops updates)? Report the exact try/catch structure and the status code returned on each path.
- `RequireTelegramUserSession` and `ScopeTelegramReadOnly`: are they registered as aliases/middleware anywhere, and are they applied to anything? If nothing references them, they are DEAD. If they redirect/fail, is the failure by name?
- An empty `return`, a `TODO`, a `throw new RuntimeException('not implemented')`, or a stub-shaped method pretending to work.
- Tests that assert the controller responds 200 with a request built by hand — i.e. that prove nothing about the real header/secret interaction (FAKE-GREEN).

ALREADY FIXED — do NOT re-report any of this: temporal/sdk is a real `require`; one `TELEFRAME_TEMPORAL_TASK_QUEUE` knob drives both arm and serve; the RabbitMQ upload path no longer acks-and-deletes on failure; the notify AMQP path reconnects and refuses stock guest/guest remotely; the daemon drains the Redis bus and creates its consumer group; the Redis adapter has xpending/xautoclaim/xrange/xdel/hdel/MAXLEN; `teleframe:routing` is the only routing write path; a revoked auth key is terminal and recorded as `revoked_at` with a `TelegramSessionRevoked` event; `MediaReference::$media_type` is a `MediaType` enum; `TLRegistry::register()` canonicalises a schema line before crc32.

REPORT FORMAT — terse, structured, no praise, no file-tree summary, ranked by blast radius x likelihood for a FIRST REAL DEPLOYMENT:
- `CRITICAL`: silent wrong behaviour or a security hole a first host would hit. Each: `file:line`, what happens, what the user observes, the minimal concrete fix.
- `FRICTION`: works but costs a host time or a support ticket. Same shape.
- `DEAD`: unreachable code, dead config, stub-shaped methods. `file:line` + proof it is unreferenced.
- `FAKE-GREEN`: tests that pass without the real dependency.
- `NUGGETS`: three one-line notes worth keeping.
If you find nothing critical, say so plainly — do NOT manufacture findings. A short honest report is better than a padded one. Return the report as your final message.

I'll start by locating the surface.

## CRITICAL

**`src/Laravel/Http/Controllers/TelegramWebhookController.php:30` — webhook is UNVERIFIED by default, silently.**
`$configuredSecret` comes from `config('teleframe.webhook_secret')` (`src/Laravel/config/teleframe.php:58` = `env('TELEGRAM_WEBHOOK_SECRET')`, default **null**) with a `getenv('TELEGRAM_WEBHOOK_SECRET')` fallback. `if (!empty($configuredSecret))` means: unset → the whole verification block is skipped → **any anonymous POST to the route is accepted, dispatched into `TelegramUpdateReceived`, and 200'd**. A first deploy (env not set, no warning, no log line) is a fully open write-injection surface into the event/ingest pipeline. The docblock at `:15` claims "Validates secret tokens" unconditionally — the class contradicts its own contract.
Minimal fix: when no secret is configured, do not silently allow — either refuse by name (`500`/`503` with a `teleframe.webhook_secret is not configured` body, or a `logger()->critical`) or gate the route out of the router entirely; and set the env in `.env.example` as a required entry with a comment.

**`src/Laravel/Http/Controllers/TelegramWebhookController.php:34-40` — a configured secret that never reaches Telegram bricks the ingress.**
No caller anywhere in `src/` ever calls `setWebhook` with `secret_token` (`grep -rn setWebhook src/` → only `src/Bot/Services/BotClient.php:686` defining the generic wrapper, never invoked; the one call in `tests/Laravel/TeleframeClientTest.php:236` passes no options). So a host that sets `TELEGRAM_WEBHOOK_SECRET` but registered its webhook with a stock/other tool gets **403 on every real update** — silent total update loss, retried by Telegram and never seen. Second fallback `config('teleframe.secret_token')` (`:24`) is a key that exists nowhere (`ConfigKeyRegistry` lists only `teleframe.webhook_secret`) — dead config, a plausible typo that reads as a supported alias.

**`src/Laravel/Http/Controllers/TelegramWebhookController.php:41-49` — a handler exception becomes an uncaught 500; Telegram retries it forever.**
Exact structure: verification → `$request->json()->all()` → `isset($payload['update_id'])` → `TelegramUpdateReceived::dispatch($payload, $botToken)` with **no try/catch and no `ShouldQueue`/afterResponse** — then `return new JsonResponse(['ok' => true])`. Any listener throw propagates out of the controller → Laravel 500 → Telegram re-delivers the same `update_id` indefinitely. Neither swallow-and-200 (silent drop) nor crash is correct here.
Minimal fix: catch `\Throwable` around the dispatch, log via PSR-3, and return `200 {"ok":true}` only if the update was durably queued (ingest), or return a 5xx deliberately with an idempotency guard keyed on `update_id` in the intake path.

## FRICTION

**`TelegramWebhookController.php:30-36` — the good parts (for the record, verified):** comparison IS `hash_equals`, the header IS read, verification runs BEFORE the payload is touched, and a wrong/missing header is a real **403** with a JSON body (not a fall-through, not a 200). No defect in the constant-time or ordering itself.
**`:41` — synchronous dispatch inside the HTTP request.** Any slow handler (DB ingest, MTProto call) extends the response past Telegram's timeout window → Telegram retries → the same update is processed twice. No `update_id` idempotency is visible in this class.
**`:44-49` — a payload without `update_id` is 200'd and silently discarded.** A Telegram-side or proxy-mangled body produces a permanent, invisible drop.

## DEAD

- `src/Laravel/Http/Controllers/TelegramWebhookController.php:24` — `config('teleframe.secret_token')` fallback: key appears nowhere in `src/Laravel/config/teleframe.php` nor `tests/Config/ConfigKeyRegistry.php`. Unreachable configuration branch.
- `tests/Laravel/Http/` contains **no** `TelegramWebhookControllerTest.php` — the whole ingress class is untested (only `TelegramWebControllerTest.php` and `RequireTelegramUserSessionTest.php` exist).
- `Route::telegramWebhook` (`src/Laravel/Providers/TeleframeServiceProvider.php:895-897`) registers the route with **zero middleware** — `$router->post($uri, TelegramWebhookController::class)`, no `->middleware([...])`. It relies entirely on the in-controller check above, so the route itself is unauthenticated to the framework and every host that adds its own throttle/CSRF-free POST route inherits the CRITICAL above. Not a false finding, but it means there is no defence-in-depth layer.
- `TelegramWebController` (203 lines) is **not** stub-shaped: all 404 paths are explicit and `serveFile`/`resolveDistPath` are real. No finding.

## FAKE-GREEN

- `tests/Config/ConfigKeyRegistry.php:229` asserts `teleframe.webhook_secret` is a *known key* — it proves the key is registered, not that anything reads it, that it is ever set, or that verification fires. The critical hole above passes that test.
- No test constructs a request carrying `X-Telegram-Bot-Api-Secret-Token` at all (`grep` across `tests/` finds the header string only in `src/` and the Bot API spec JSON), so the `hash_equals` branch, the 403 path, and the empty-secret bypass are all unexercised.

## NUGGETS

- `RequireTelegramUserSession` and `ScopeTelegramReadOnly` are **not** dead: `tg.auth` / `tg.readonly` are aliased at `TeleframeServiceProvider.php:892`/`:883`, applied to the `/tg` macro (`:915`) and to the whole dashboard group (`DashboardRoutes.php:67`), and `RequireTelegramUserSession` fails closed on a throwing resolver — correct by design.
- `ScopeTelegramReadOnly::terminate` closes only a frame the *same request* opened (request attribute, not instance state) — Octane-safe; `ReadOnlyVaultDispatch` docblocks confirm the console/daemon path never runs it, so the guard genuinely does not exist off-HTTP.
- `TELEFRAME_*` is the house env prefix, but the webhook secret is `TELEGRAM_WEBHOOK_SECRET` — the one un-prefixed knob in the config file, and the easiest one a host forgets.
