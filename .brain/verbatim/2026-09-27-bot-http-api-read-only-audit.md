You are an L2 READ-ONLY audit subagent in the PHP package /home/me/Documents/projects/teleframe. You are LEVEL 2. You do exactly the narrow thing asked: you must NOT spawn further subagents, must NOT re-plan, must NOT widen scope beyond the Bot HTTP API surface, and must NOT edit any file. Other agents are editing the tree concurrently — do NOT run git add/commit/checkout/stash/push.

YOUR EXCLUSIVE SURFACE: the Bot HTTP API — `src/Bot/Services/BotClient.php`, `src/Bot/Services/BotAccountScope.php`, `src/Bot/Methods/Generated/Bots.php`, and anything in `src/` or `tests/` that constructs, calls, fakes, or documents them.

HARD CONSTRAINTS (absolute):
- EVERY bash command must be wrapped in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a named failure you report, never a silent retry.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (preg_* banned, phpstan enforces). `src/Laravel/**`, `src/Schema/**` and `src/Bot/**` MAY use regex. Never propose adding regex in the zero-regex trees.
- SECRETS: session strings, bot tokens, `hash` values and API credentials. NEVER print a real secret value, never read a `.env` value into your report, never propose committing one. Describe credential shapes only.
- NEVER run the full test suite or `composer verify`. Never start a server, docker, or any background process. A single focused test is allowed as: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. In practice, prefer static reading + grep; you can almost certainly answer without running tests.
- Never ask a question whose answer is discoverable in this repo — read the code and decide.

PREFER graphify: from the repo root run `graphify query "<question>"` (scoped subgraph, much smaller than grepping). Use grep/glob to confirm. For anything that looks like a defect, PROVE reachability or unreachability by finding the actual call sites — a docblock is not proof.

WHAT TO HUNT — the defect class that cost this project most today: WIRED, DECLARED, DOCUMENTED, AND INERT. Concretely, for the Bot HTTP API surface:
- A method, constant, config key, event or route registered/announced that nothing ever calls or dispatches. DEAD = unreferenced; prove it with the actual absence of callers.
- A guard or refusal that returns a sensible-looking default instead of failing by name.
- A test that passes against a fake/stub transport and therefore proves nothing about the real Telegram HTTP transport (e.g. a fake that never exercises URL construction, HTTP status handling, JSON error parsing, retry/timeout behaviour, or Telegram's `ok:false` + `error_code` envelope).
- A `catch` block that swallows, or a `catch (\Throwable)` that hides a real failure. A catch that logs but returns a success-shaped value counts.
- An empty `return`, a `TODO`, a `throw new RuntimeException('not implemented')`, or a stub-shaped method pretending to work.
- Error handling on the real transport: is Telegram's `{"ok":false,"error_code":N,"description":"..."}` envelope actually detected and surfaced, or does a non-2xx or ok:false body get treated as data? Are timeouts/retries real?
- Anything a FIRST REAL HOST APPLICATION would trip over: a missing config key, a binding that only exists if a provider registers it, a method that assumes a global.

ALREADY FIXED — do NOT re-report any of this: temporal/sdk is a real `require`; one `TELEFRAME_TEMPORAL_TASK_QUEUE` knob drives both arm and serve; the RabbitMQ upload path no longer acks-and-deletes on failure (bounded requeue + `tstore.upload.dl`); the notify AMQP path reconnects, refuses stock guest/guest remotely, `auto` prefers a configured broker; the daemon drains the Redis bus and creates its consumer group; the Redis adapter has xpending/xautoclaim/xrange/xdel/hdel/MAXLEN; `teleframe:routing` is the only routing write path; a revoked auth key is terminal and recorded as `revoked_at` with a `TelegramSessionRevoked` event; `MediaReference::$media_type` is a `MediaType` enum; `TLRegistry::register()` canonicalises a schema line before crc32.

REPORT FORMAT — terse, structured, no praise, no file-tree summary, ranked by blast radius x likelihood for a FIRST REAL DEPLOYMENT:
- `CRITICAL`: silent wrong behaviour or a security hole a first host would hit. Each: `file:line`, what happens, what the user observes, the minimal concrete fix.
- `FRICTION`: works but costs a host time or a support ticket. Same shape.
- `DEAD`: unreachable code, dead config, stub-shaped methods. `file:line` + proof it is unreferenced.
- `FAKE-GREEN`: tests that pass without the real dependency.
- `NUGGETS`: three one-line notes worth keeping.
If you find nothing critical, say so plainly — do NOT manufacture findings. A short honest report is better than a padded one. Return the report as your final message.

I'll start by reading the Bot HTTP API surface directly.

## CRITICAL

**1. Empty body is reported as a successful send — `src/Bot/Services/BotClient.php:71-80`**

```php
if ($json === null && $response->body() === '') {
    return ['ok' => true, 'result' => ['_' => 'bot_result', 'method' => $method, 'params' => $params]];
}
```

- **What happens:** any response with a 2xx status and an empty body is converted into a fabricated `ok:true` envelope. No exception, no log, no null return.
- **What a user observes:** `$bot->sendMessage($chat, 'deploy finished')` returns `ok:true`. Nothing was sent. In production this is reachable through any captive proxy / WAF / corporate middlebox that answers 200 with an empty body. In tests it is *guaranteed*: `Http::fake(['.../getMe' => ...])` registers a URL-specific stub (`Factory::stubUrl`, `Factory.php:395-419`) that `return;`s on a non-match, and the chain falls through to the catch-all `static::response()` = 200 with a null body (`Factory.php:339-342`, `Factory::psr7Response` accepts `null`). So **any host test that fakes one Bot API URL and then calls another gets a green `ok:true` for the unstubbed one.** This is the project's exact most-expensive defect class, wired into the single choke point of the Bot API.
- **Minimal fix:** delete the branch. An empty body is a transport failure, not data. If a `Response` arrives with an empty body, fall through to the existing `!$json` arm at `:82`, which already throws `TelegramException` naming the HTTP status. Do not synthesise a result envelope anywhere in this method.

**2. `tests/Laravel/TeleframeClientTest.php:130-143` makes a real network call to production Telegram inside the unit suite**

- **What happens:** `testBotAccountWithDynamicToken` builds `new TeleframeClient(defaultBotToken: ...)` with no `http:` argument, so `$this->http` is null (`TeleframeClient.php:39`, `:45`) and `BotClient::__construct` falls back to `new HttpFactory()` (`BotClient.php:33`). `$customBot->sendMessage('@chat', ...)` then dials `https://api.telegram.org` for real, asserting `TelegramException` code 401.
- **What a user observes:** the suite depends on outbound internet to a third party. Offline/air-gapped CI fails with `ConnectionException` (not `TelegramException`); online CI rate-limits or is blocked by an egress proxy. The rest of the file's siblings (`testBotClientWithHttpFake` :145, `testBotClientTypedMethods` :220, `testDispatchRoutesBotHttpRequestThroughBotClientHttp` :433) all inject a faked `Factory`, so this is the lone outlier — and it is the only test that "proves" the real error path.
- **Minimal fix:** replace with an injected faked `Factory` returning `['ok' => false, 'error_code' => 401, 'description' => 'Unauthorized']` with status 401, then `assertSame(401, $e->getCode())` and `assertStringContainsString('Unauthorized', ...)`. The assertion is unchanged; the network dependency is gone.

## FRICTION

**3. Bot API credentials land in the PSR-3 log verbatim — `src/Laravel/Services/TeleframeClient.php:63-76` + `BotClient.php:49`**

`BotClient` puts the token in the URL (Telegram's own scheme), and `dispatch()` logs `$e->getMessage()` under `teleframe.rpc.failed`. Laravel's `ConnectionException` embeds the full request URI in its message (`Factory::failedConnection`, `Factory.php:307-311`: `"... for {$request->toPsrRequest()->getUri()}"`). A host behind a flaky egress therefore writes a **live bot token into every log aggregator** on each poll failure. A bot token is a full account credential for the bot. Minimal fix: log a redacted URL (`str_replace($token, '***', $e->getMessage())`, or add a BotClient-level context scrubber) in `dispatch()`'s catch block before handing the message to the logger.

**4. `proxyConfig`, `timeout` and `retries` are unreachable from configuration — `BotClient.php:27-30`**

There is no `teleframe.bot_proxy` / `bot_timeout` / `bot_retries` key (grepped `src/Laravel/config/teleframe.php`: no `bot_proxy|bot_timeout|bot_retries` hit). The only ways to set them are the explicit `Teleframe::bot($token, $proxy)` call, or the constructor. Both in-tree builders ignore them entirely: `NotifyServiceProvider.php:243-245` constructs `new BotClient((string) config('teleframe.bot_token'))` with no proxy/timeout/retries, and `TelegramChannel.php:188` constructs `new BotClient($token)` inline. A host behind a proxy gets MTProto proxied and the Bot HTTP path going **direct** — sends time out against a 30s default while the MTProto path works. Minimal fix: add the three keys under `teleframe` in the config and pass them in the `NotifyServiceProvider` binding and the `TelegramChannel` default sender.

**5. `TelegramChannel` builds a private `BotClient` per message, unfakeable — `TelegramChannel.php:188`**

`new BotClient($token)->sendMessage(...)` constructs a fresh `Illuminate\Http\Client\Factory` (via `BotClient.php:33`) on every single send and is not container-resolved. A host's own `Http::fake()` in the `Http` facade **cannot intercept it** — only the tests in this repo work because they pass `http:` explicitly. A host writing tests for their channel either skips them or hits Telegram. It also defeats connection reuse. Minimal fix: resolve the client from the container once (`$app->make(BotClient::class)` / `Teleframe::bot($token)`) and cache it per token.

**6. 429 flood control is retried on a 100 ms budget, ignoring `retry after N` — `BotClient.php:53-55`**

`$request->retry($this->retries, 100, throw: false)` retries on any non-2xx, including Telegram's 429 whose body says `retry after 30`. Three extra doomed requests are burned in 200 ms, then `TelegramException` is thrown and `UpdatePollerService::secondsToWait` sleeps correctly. Correct outcome, wasteful attempts, and each retry is a request Telegram counts. Minimal fix: pass a `$when` callback returning `false` for 429 (or for any 4xx), e.g. `$request->retry($this->retries, 100, fn ($e, $req) => $e instanceof ConnectionException || $e->response->serverError(), throw: false)`. Note `throw: false` itself is **correct** and must stay — it is what lets the `!$json` arm at `:82` see the 429 body and surface `error_code`.

## DEAD

None in the exclusive surface. `BotAccountScope::login()` is live (reached via `TeleframeAuthService::loginBot`, asserted at `TelefremeClientTest.php:429`); the `Bots` builders are live via `Methods::bots()` (`src/Core/Methods/Methods.php:263`) and `TeleframeClient::dispatch`; `API_BASE_URL` is the only construction site for the request URL. The ~40 convenience wrappers on `BotClient` are unreferenced in-tree but are the package's public surface for hosts, not dead code.

## FAKE-GREEN

- `tests/Laravel/TeleframeClientTest.php:145-175` and `:220-238` — the only `BotClient::call()` transport tests. Both stub **every** URL they call, so neither reaches the empty-body branch; combined with finding **1**, the suite cannot regress into reporting a fabricated `ok:true`. No test asserts a 429/5xx/4xx body, and no test exercises the `!$json` → `TelegramException` arm with a *real* `error_code`; the one test that does reach it (`:140-142`) does so over the live network (finding **2**). Add a faked `['ok'=>false,'error_code'=>429,'description'=>'Too Many Requests: retry after 25']` case asserting `getCode() === 429` and that the description survives into the message — `RateLimitPolicy` parses the string `"[429]"` from exactly that message (`RateLimitPolicy.php:246`), so it is load-bearing and currently unproven on the real transport.
- `tests/Bot/BotPackageTest.php:26-30` — `new BotClient('123:abc', [])` asserts only the return type. It cannot fail on anything in `call()`.

## NUGGETS

- The Telegram `{"ok":false,"error_code":N,"description":"..."}` envelope **is** correctly detected and surfaced (`BotClient.php:82-86`) — the transport's error handling is sound apart from the empty-body hole; do not "fix" the throw arm when removing branch 1.
- Bot tokens are in the URL by Telegram's design, not by choice here — the leak in finding 3 is the *logging*, not the URL construction.
- The zero-regex rule is not at risk anywhere in `src/Bot/**`; no finding above requires touching `src/Teleframe/**` or `src/Core/**`.
