You are an L2 read-only audit agent. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package).

SCOPE (only this): the Telegram WEBHOOK path.
Files: src/Laravel/Http/Controllers/TelegramWebhookController.php, the `Route::telegramWebhook` macro (find where it is registered — likely src/Laravel/TeleframeServiceProvider.php or a macro file), src/Laravel/Http/Controllers/TelegramWebController.php, the webhook routes file(s), and the tests that cover them (grep tests/ for webhook / Webhook / secretToken / secret_token / setWebhook / set_webhook).

QUESTION: what would make the webhook silently fail, half-work, or be WRONG for a FIRST REAL HOST APPLICATION?

Hunt specifically:
- Does the webhook route verify Telegram's `X-Telegram-Bot-Api-Secret-Token`? Is the configured secret READ by the handler, or only by the setWebhook call (i.e. registered on Telegram's side but never checked on the way in)? Quote both sides.
- If it IS checked: is it compared with a constant-time comparison (`hash_equals`) or a loose `==`/`===`? Is it checked BEFORE the payload is acted on / dispatched / persisted, or after? Order matters — quote the order in the method body.
- If the secret is NOT configured (empty/missing), does the handler REJECT everything (safe) or ACCEPT everything (a hole)? This is the "guard that returns a default instead of failing by name" defect class.
- Header retrieval: is it `$request->header(...)` (case-insensitive via Symfony) or a raw `$_SERVER['HTTP_...']` lookup? A raw lookup with the wrong casing is a silent hole on some servers.
- Is the route registered with the right HTTP method and inside a group with the right middleware? Would a host's CSRF middleware (`web` group) reject a Telegram POST — is `VerifyCsrfToken` excluded for this route? If it isn't excluded, EVERY webhook silently 419s for a first host. Check `src/Laravel/Http/Middleware/` and any `except`/csrf exclusions.
- Does the response to Telegram return a valid 200 quickly, and does a handler failure still 200 (so Telegram does not retry into a storm)? Trace what happens when the dispatcher throws.
- Any swallowed \Throwable, empty return, TODO, or stub-shaped method in this path.
- Any test that passes with a fake and proves nothing about the real secret-token check or the real route registration.

METHOD: prefer `cd /home/me/Documents/projects/teleframe && timeout -k 5 30 graphify query "..."` for a scoped subgraph; confirm every claim with grep/read. PROVE each finding by quoting the actual line(s) (file:line). For unreachability, find the actual call sites or state plainly that you found none.

HARD CONSTRAINTS: READ-ONLY. Do not write, edit, or create any file. Do not git add/commit/push/checkout/stash. Other agents are editing this tree right now. Every command MUST have a timeout (`timeout -k 5 N ...`). Never run the full test suite or `composer verify`; if you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Never start a server/docker/background process. NEVER print a real session string, bot token, hash value, or .env value; describe the shape only. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — `preg_*()` is banned there (phpstan enforces it); `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` MAY use regex. Never propose regex in src/Teleframe/** or src/Core/**. Never ask a question whose answer is in the repo — read and decide.

ALREADY FIXED — do not re-report: temporal/sdk require+worker in dist tarball; TELEFRAME_TEMPORAL_TASK_QUEUE knob; RabbitMQ upload DLQ; notify AMQP reconnect/guest-guest/auto; daemon Redis bus drain + consumer group; Redis xpending/xautoclaim/xrange/xdel/hdel/MAXLEN; teleframe:routing sole write path; revoked auth key terminal + revoked_at; MediaReference media_type MediaType enum; TLRegistry::register canonicalises before crc32.

RETURN (terse markdown, no praise, no file-tree summary): sections CRITICAL / FRICTION / DEAD / FAKE-GREEN. Each finding: `file:line` — what happens — what a host observes — minimal concrete fix. Ranked by blast radius x likelihood for a FIRST REAL DEPLOYMENT. If you find nothing critical in your scope, say so plainly — do not manufacture findings. Every claim must cite file:line and, for unreachability, the absence of call sites.

I'll audit the webhook path.

Audit complete.

## CRITICAL

**1. `src/Laravel/Events/TelegramUpdateReceived.php:44` — every listener exception is swallowed, and the controller still returns 200 → the update is lost forever.**
```
43:  Event::dispatch(new static($update, $botToken, $accountId, $transport));
44:  } catch (\Throwable) {
45:  }
```
Order in the controller: `TelegramWebhookController.php:45` dispatches, `:48` returns `['ok'=>true]`. So a host whose first handler throws (bad DB, missing column, mis-scoped account) sees: bot "works", HTTP 200, Telegram deletes the update from the queue, **no retry, no log, no exception**. The host loses messages permanently and has zero signal. This is worse than a 500: a 500 would at least make Telegram redeliver and surface the stack trace.
- Host observes: silent total update loss; only detectable by noticing "nothing happens".
- Fix: catch, then `report($e)` (or `Log::error`) and rethrow a 5xx **only for transport/infrastructure errors**, or — better and smallest — rethrow so Laravel returns 500 and Telegram redelivers. Never discard silently.

**2. `src/Laravel/Http/Controllers/TelegramWebhookController.php:30` — a missing/empty secret ACCEPTS EVERYTHING (fail-open guard).**
```
30:  if (!empty($configuredSecret)) {
31:      $receivedHeader = $request->header('X-Telegram-Bot-Api-Secret-Token');
32:      if (!$receivedHeader || !hash_equals((string)$configuredSecret, (string)$receivedHeader)) {
33:          return new JsonResponse(['error' => 'Invalid secret token'], 403);
34:      }
35:  }
```
The default config value is `null` (`src/Laravel/config/teleframe.php:58` — `'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET')`), so out of the box the endpoint is an **unauthenticated, publicly POSTable update injector**: anyone who learns the URL can inject arbitrary `TelegramUpdateReceived` payloads into the host's business logic. The package's own sibling guard does the opposite — `src/Teleframe/BotMap/Http/BotMapController.php:63-65` returns **500** when its secret is unconfigured and its docblock calls that the right posture. The webhook is the odd one out.
- Host observes: no error, no log, endpoint is an open relay for forged updates.
- Fix: mirror BotMap — `if ($configuredSecret === null || $configuredSecret === '') { return new JsonResponse(['error' => 'teleframe.webhook_secret is not configured'], 500); }` before the header check.

**3. Nothing in `src/` ever passes `secret_token` to `setWebhook` — the secret is never *registered* on Telegram's side, and no call site exists to align it.** `src/Bot/Services/BotClient.php:686-688` accepts it only as a caller-supplied option; the only callers anywhere are `tests/Laravel/TeleframeClientTest.php:236` (`$bot->setWebhook('https://example.com/hook')` — no `secret_token`). Meanwhile `docs/bot-client.md:77` tells the host the route registers "with secret token security" — that claim is false as written: the host must hand-pass the secret, and a mismatch is undetectable from inside the package.
- Host observes: two silent failure modes. (a) Host sets `TELEGRAM_WEBHOOK_SECRET` but forgets `secret_token` on `setWebhook` → Telegram sends no header → **every** POST 403 → Telegram retries → permanent retry storm on a first deploy. (b) Host sets `secret_token` but no env → per finding #2 the endpoint is open.
- Fix: ship a helper/console command that reads `config('teleframe.webhook_secret')` and calls `setWebhook($url, ['secret_token' => $secret])` from the same source, or at minimum correct the doc line.

## FRICTION

**4. `src/Laravel/Providers/TeleframeServiceProvider.php:895-897` — the macro inherits whatever middleware group the host's file supplies; no CSRF posture of its own.**
```
895: $router->macro('telegramWebhook', function (string $uri = 'telegram/webhook') use ($router) {
896:     return $router->post($uri, TelegramWebhookController::class);
897: });
```
No `->withoutMiddleware(VerifyCsrfToken::class)`. A host following the common Laravel habit of putting it in `routes/web.php` gets `419` on **every** Telegram POST — total silent failure. The package's docs do steer to `routes/api.php` (`docs/bot-client.md:73-78`, `docs/usage/integration.md:162`), and the contrast with the `telegramWeb` macro (`:909-918`) which *does* pin its own middleware stack (`['tg.auth','tg.readonly']`) makes the omission look like an oversight rather than a decision. Note the macro also **lacks a route name** (`:897` returns the Route unnamed; `telegramWeb` names itself `->name('telegram.web')` at `:917`), so a host cannot reverse-route a webhook URL for `setWebhook`.
- Fix: return the route with `->withoutMiddleware(VerifyCsrfToken::class)` and `->name('telegram.webhook')`, both honoured whether the host is in `web` or `api`.

**5. `src/Laravel/Http/Controllers/TelegramWebhookController.php:37-46` — a body that is not a JSON object with `update_id` is dropped with a 200.**
```
37: $payload = $request->json()->all();
39: if (!empty($payload) && isset($payload['update_id'])) {
45:     TelegramUpdateReceived::dispatch($payload, $botToken);
48: return new JsonResponse(['ok' => true]);
```
Any proxy/WAF that re-encodes the body, or a `Content-Type` mismatch, makes `$request->json()` empty → every update dropped, all 200s, no log. There is no dead-letter and no counter. Line 41-44 additionally swallows a `config()` failure into `$botToken = null` without comment (benign, but silent).
- Fix: when the payload is empty or lacks `update_id`, `Log::warning` with `update_id`/`content-type` before returning 200 — keeps Telegram from retry-storming while leaving a trail.

**6. `src/Laravel/Http/Controllers/TelegramWebhookController.php:41,45` — the webhook path is wired only to the Laravel event, never to the package's own handler pipeline.** `TelegramUpdateReceived` has **zero** listeners in `src/` (grep for `TelegramUpdateReceived::class` in `src/` returns no registration; the only feed is `EventDispatcherSink.php:33` via `UpdatePollerService.php:102`, i.e. the *polling* path). `HandlerSink` (`src/Teleframe/Handler/HandlerSink.php:24`) is the bridge that feeds `UpdateDispatcher`/`HandlerRegistry`, and it is fed from the bus, not from this controller. A first host that registers `Route::telegramWebhook()` expecting the documented `HandlerRegistry`/`onMessage` handlers to fire sees **nothing happen**; only a hand-written `Event::listen` (as `docs/bot-client.md:33-38` shows) works.
- Fix: either dispatch through `HandlerSink` when the pipeline is bound, or state the limitation next to the macro in `docs/usage/integration.md:162`.

**7. Config key shape inconsistency.** `TelegramWebhookController.php:24` reads `config('teleframe.webhook_secret') ?? config('teleframe.secret_token')`, but `teleframe.secret_token` does not exist anywhere in `src/Laravel/config/teleframe.php` (only `webhook_secret` at `:58`); the second read is dead. The env var is `TELEGRAM_WEBHOOK_SECRET` (no `TELEFRAME_` prefix) unlike every other key in the file (`TELEFRAME_BOTMAP_SECRET`, `TELEFRAME_CENTRIFUGO_SECRET`, …), and the `getenv` fallbacks at `:25` and `:27` hardcode the same un-prefixed name.

## DEAD

- `src/Laravel/Http/Controllers/TelegramWebhookController.php:24` — `config('teleframe.secret_token')` has no definition and no writer; unreachable branch.
- `src/Laravel/Http/Controllers/TelegramWebhookController.php:25,27` — the `getenv('TELEGRAM_WEBHOOK_SECRET')` fallbacks are only reached when `config()` does not exist (outside Laravel entirely) or throws; the controller is a Laravel invokable controller, so those are effectively unreachable. No call site constructs it outside `tests/Laravel/TeleframeClientTest.php:370`.
- No shipped route file registers the webhook: `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php` contains no `webhook` match, and the provider only defines the macro. Registration is entirely the host's job — correct by design, but worth stating since it is the point of failure in #3/#4.

## FAKE-GREEN

**`tests/Laravel/TeleframeClientTest.php:368-378` — the only test in the webhook path; it proves the no-secret branch and nothing else.**
```
370: $controller = new ...TelegramWebhookController();
371-374: Request::create('/telegram/webhook','POST', ..., json_encode(['update_id'=>101, ...]))
376: $response = $controller($req);
377: $this->assertEquals(200, $response->getStatusCode());
```
- It never sets a secret, so it never enters the `hash_equals` branch at `:30-35` — deleting the entire secret check would leave this test green.
- It never sends the `X-Telegram-Bot-Api-Secret-Token` header, so header retrieval (`:31`) is untested.
- It constructs the controller directly and calls it, so **route registration, HTTP method, and CSRF group** (findings #3, #4) are provably untested — `Route::telegramWebhook` appears in zero tests (grep: only `src/Providers/TeleframeServiceProvider.php:896` and a comment in `BotMapController.php:42`).
- It asserts nothing about dispatch, so the swallowed `\Throwable` in finding #1 has no coverage either.
- Minimal fix: three cases — secret set + wrong header → 403 and **no** event dispatched; secret set + `hash_equals`-correct header → 200 with a listener having received the payload; a listener that throws → assert the documented behaviour (currently: silent 200), so the intended choice becomes explicit. Plus one `Route::getRoutes()` assertion that `telegram/webhook` exists as POST with CSRF excluded.
