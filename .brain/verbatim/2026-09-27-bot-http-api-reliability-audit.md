You are an L2 read-only audit agent. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package).

SCOPE (only this): src/Bot/** — the Bot HTTP API client.
Files: src/Bot/Methods/Generated/Bots.php, src/Bot/Services/BotClient.php, src/Bot/Services/BotAccountScope.php, src/Schema/schema/methods-botapi.json (the bot method catalog), src/Schema/Generated/** entries for bot methods, and the tests that cover them (grep tests/ for BotClient / BotAccountScope / bot).

QUESTION: what would make the Bot HTTP API silently fail, half-work, or be wrong for a FIRST REAL HOST APPLICATION?

Hunt specifically:
- Is the bot token ever logged, echoed into an exception message, or written into a log line? Trace every use of the token value — a token in an exception message is a real secret leak for a first host. Never print a real token; just cite the line.
- Base URL construction: is it built by string concat with the token inline (https://api.telegram.org/bot<TOKEN>/METHOD)? Is there any `http` vs `https` fallback? Is there a configurable base URL for a local Bot API server, and is that config key READ by anything or dead?
- Error handling: what happens on a non-2xx response? On a JSON body with `ok: false`? Is the Telegram `error_code`/`description` surfaced, or swallowed into a generic exception? Is there a swallowed `catch (\Throwable)` or an empty return?
- Retries: is there retry/backoff on 429 and on 5xx, and does it respect Telegram's `retry_after`? A first host that gets rate-limited silently drops messages otherwise.
- Timeouts: is there a connect/total timeout on the HTTP call, or does it hang forever? Is the timeout configurable and is that key read?
- What HTTP client is used — Guzzle, Laravel's Http facade, curl, raw fopen? A raw call with no verify/no timeout is a real finding. Check for `CURLOPT_SSL_VERIFYPEER` disabled, `verify => false`, or `http://`.
- `src/Bot/Methods/Generated/Bots.php` is GENERATED. Check whether the generator (`src/Schema/config/curated-methods.json`, `php artisan teleframe:regenerate`) and the class agree — i.e. does the hand-visible method set match the committed JSON? A generated class referencing a method the registry does not know = a runtime "method not found" for a host.
- Dead code: any method on BotClient or a Bot method that nothing in src/ or tests/ calls. `grep` for callers before believing a docblock.
- Any test that passes with a fake HTTP client and proves nothing about the real request (URL shape, headers, JSON encoding).

METHOD: prefer `cd /home/me/Documents/projects/teleframe && timeout -k 5 30 graphify query "..."` for a scoped subgraph; confirm every claim with grep/read. PROVE each finding by quoting the actual line(s) (file:line). For unreachability, find the actual call sites or state plainly that you found none.

HARD CONSTRAINTS: READ-ONLY. Do not write, edit, or create any file. Do not git add/commit/push/checkout/stash. Other agents are editing this tree right now. Every command MUST have a timeout (`timeout -k 5 N ...`). Never run the full test suite or `composer verify`; if you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Never start a server/docker/background process. NEVER print a real session string, bot token, hash value, or .env value; describe the shape only. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — `preg_*()` is banned there (phpstan enforces it); `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` MAY use regex. Never propose regex in src/Teleframe/** or src/Core/**. Never ask a question whose answer is in the repo — read and decide.

ALREADY FIXED — do not re-report: temporal/sdk require+worker in dist tarball; TELEFRAME_TEMPORAL_TASK_QUEUE knob; RabbitMQ upload DLQ; notify AMQP reconnect/guest-guest/auto; daemon Redis bus drain + consumer group; Redis xpending/xautoclaim/xrange/xdel/hdel/MAXLEN; teleframe:routing sole write path; revoked auth key terminal + revoked_at; MediaReference media_type MediaType enum; TLRegistry::register canonicalises before crc32.

RETURN (terse markdown, no praise, no file-tree summary): sections CRITICAL / FRICTION / DEAD / FAKE-GREEN. Each finding: `file:line` — what happens — what a host observes — minimal concrete fix. Ranked by blast radius x likelihood for a FIRST REAL DEPLOYMENT. If you find nothing critical in your scope, say so plainly — do not manufacture findings. Every claim must cite file:line and, for unreachability, the absence of call sites.

I'll audit the Bot HTTP client scope.
