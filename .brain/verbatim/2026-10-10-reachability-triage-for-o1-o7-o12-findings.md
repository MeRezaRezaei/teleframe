You are an L3 READ-ONLY reachability triage lane in the repo /home/me/Documents/projects/teleframe (a Laravel PHP package: Telegram MTProto client, Bot API bot map, daemon, and a stage/state middleware).

## ABSOLUTE RULES (violating any is a FAILURE)
- NEVER edit/create/stage/commit/revert/stash/checkout any file. Read + static reasoning only.
- NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network connection.
- You MAY write throwaway probe scripts to /tmp ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a NAMED FAILURE you must report, not retry silently.
- Do NOT `composer install` or run the full phpunit suite.

## WHY THIS LANE EXISTS
A prior wave produced ~27 CRITICAL/HIGH findings. Priority = blast-radius x REACHABILITY. Reachability is UNPROVEN. Your job: CAN A SHIPPED, CONFIGURED-BY-DEFAULT ENTRY POINT ACTUALLY REACH IT? Triaging REACHABILITY, not re-verifying.

## METHOD (per finding)
(a) Find the shipped entry point — artisan command (src/Laravel/Console/), HTTP route (src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php), daemon loop, or registered handler.
(b) Walk the call graph from that entry to the defect. Quote each hop (file:line).
(c) Find any guard / feature flag / default config that short-circuits it.
(d) Verdict REACHABLE / UNREACHABLE / REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG; for REACHABLE give exact config + concrete user action; quote the guard or say plainly none found.

Key context: config defaults in src/Laravel/config/teleframe.php. Bindings in src/Laravel/Providers/TeleframeServiceProvider.php. Supervisor default process list appeared to be "daemon,ingest" — verify in the config's 'supervisor' key. Also check docs/ and the command help text (the `signature`/`$description` of each command class) because O7 is about a DOCUMENTED invocation.

## YOUR FINDINGS — BOT / CONSOLE

**O1** `src/.../BotClient.php:49` + `src/Laravel/Http/Controllers/Dashboard/BotMapController.php:82` (locate the real paths — BotClient may be under src/Teleframe/BotMap/ or src/Bot/) — the bot token is placed in the URL PATH and Guzzle's redaction preserves the path, so any transport failure returns the LIVE TOKEN in a 502 response body.
- Determine: is BotMapController a SHIPPED, REGISTERED route? Grep DashboardRoutes.php and the whole routes layer for `bot` routes — if BotMapController is NOT registered in any route group, it may be dead code. Quote the registration or its absence.
- Who can hit it: is the dashboard route group behind auth middleware? Quote the middleware stack (lines ~55-75 of DashboardRoutes.php).
- Determine the concrete trigger: which config enables the Bot API transport (`TELEGRAM_BOT_TOKEN` present? `bot_token` config), and what user action causes a transport failure (bad token? Telegram unreachable? wrong URL?).
- Blast radius: is the token returned to the browser/operator only, or could it reach an unauthenticated party? Quote the response construction.

**O7** `src/Laravel/Console/DaemonCommand.php:164` / `:168` / `:217` — `--once` is only honoured under `--ingest-only`, so the DOCUMENTED one-shot cron invocation runs forever.
- Determine: read the command's `signature`, `$description`, and any help/example text (including docs/ mentions). Quote the exact documented invocation.
- Trace the option handling: where is `once` read, and what condition gates it. Quote lines 150-230.
- Is the daemon reachable by default (in the supervisor default "daemon,ingest")? Does a cron/scheduler entry exist that invokes it with `--once`? Grep docs/ and any scheduler definition.
- Blast radius: a cron job that never exits. Is that "silent resource leak" or "does it actually cause harm" (double-poll, duplicate ingest, port exhaustion)? Assess honestly.

**O12** `src/.../StageMiddleware.php:77-82` (locate exact path, likely src/Teleframe/Stage/) — the "flow complete" check runs BEFORE the constructor match, so a completed-but-unsubmitted state swallows EVERY update for that account, and no reset transition exists.
- Determine: is StageMiddleware shipped/registered by DEFAULT on the update path? Grep for where the middleware is applied — is it in the default middleware stack, an opt-in alias, or only attached in tests? THIS IS THE DECIDING QUESTION. Quote the registration or its absence.
- If registered: what sets the stage state, is there a reset transition (grep for `reset`, `transition`, `Stage` state writes), and can a user clear it via a shipped route/command? Quote.
- Concrete user action that triggers it, and blast radius (that account's updates silently stop being handled forever).

## DELIVERABLE — return ONLY this, no preamble
A markdown table, one row per finding (O1, O7, O12), columns:
| id | verdict | shipped entry point (file:line) | guard found (quoted) or "none found" | config + concrete user action that triggers it | blast radius |
Then:
- **REFUTED**: findings concluded UNREACHABLE-on-reachability-grounds despite a real defect — one short paragraph each. If BotMapController or StageMiddleware turns out to be unregistered/unused, that is a REFUTATION and must be stated prominently.
- **WEAK EVIDENCE**: findings whose reachability you could not establish; name the unproven hop.
Quote code for EVERY verdict.

I'll start by locating the relevant files.

All four files located. Now let me read the core files for all three findings.

Now the critical reachability questions. Let me check registrations.

Two critical negatives so far. Let me verify the provider and dispatcher wiring.

Now let me verify the actual leak mechanism empirically and read the remaining files.

Let me fix the probe and check O7 documentation + supervisor defaults.

Critical: I need to check whether the leak path actually exists, plus O7's `Daemon::run()` and O12's registration.

Final verification round.

No files touched by me (the dirty tree is the prior wave's residue). Report follows.

| id | verdict | shipped entry point (file:line) | guard found (quoted) or "none found" | config + concrete user action that triggers it | blast radius |
|---|---|---|---|---|---|
| **O1** | **UNREACHABLE** (on two independent grounds) | **None exists.** `BotMapController::macro()` is a static the *host* must invoke: `BotMapController.php:47` `$router->macro('telegramBotApi', …)`. Provider registers only two macros — `TeleframeServiceProvider.php:963` `telegramWebhook`, `:979` `telegramWeb`. `DashboardRoutes.php:70-118` lists every dashboard route; **no `BotMapController` among them**. | `docs/botmap.md:150` — *"The package does **not** wire the provider for you (Phase 5f constraint) — register the macro yourself"*. Plus two runtime guards: `BotMapController.php:63` `if ($secret === null …) return …500`; `:71` `if ($signature === '' \|\| ! hash_equals($expected, $signature)) return …401`. | Would require **non-default wiring**: host calls `BotMapController::macro()` **and** sets `teleframe.botmap.secret` (default is `env('TELEFRAME_BOTMAP_SECRET')` → `null`, `config/teleframe.php:122`). Only a party **holding the HMAC secret** can reach the `:82` 502 line. | Low. Even fully wired, the 502 body does **not** carry the live token — see REFUTED below. |
| **O7** | **REACHABLE** (real defect) | `teleframe:daemon` is shipped and in the supervisor default: `config/teleframe.php:377` `explode(',', (string) env('TELEFRAME_SUPERVISOR_PROCESSES', 'daemon,ingest'))`. Entry: `DaemonCommand::handle()` `:145`. | **Only `--ingest-only`.** `:167-169` `if ($ingestOnly) { return $this->runIngestLoop($once); }` — after that, `$once` (`:164`) is **never read again**; `:217` `$exitCode = $daemon->run();` and `Daemon.php:168` `public function run(): int` takes **no** once param, looping `:178` `while (! $this->shouldStop)`. | **Documented invocation is in the command's own help text**: `DaemonCommand.php:123` `{--once : Run one supervision cycle per account and exit}`, restated at `docs/usage/integration.md:885` *"Flags: `--once` (one supervision cycle per account, then exit)"*. Trigger: any default install with `teleframe.daemon.accounts` populated (or `tf_accounts` rows) where the operator follows the docs and runs `php artisan teleframe:daemon --once` as a cron/one-shot drain. | Moderate, **conditional**. The process never exits; SIGTERM/SIGINT *do* stop it (`:211-215`), but cron sends no signal. Under stock `crond` the job just never completes. Harm lands only if the operator backgrounds it (`&`) or uses a naive `while ! pgrep` wrapper: every tick adds an MTProto connection → Telegram flood limits, duplicate `teleclient` consumer-group members, duplicate ingest. **Bonus:** `--poll-only` (`:125`) is declared and **never read anywhere in the class** — same class of dead flag. |
| **O12** | **UNREACHABLE** (decisive) | **Not on the default onion.** `TeleframeServiceProvider.php:153-159` builds `new UpdateDispatcher(…, logger: …)` — **no middleware argument**; `UpdateDispatcher.php:100` `array $middleware = []` default → `:111` `$this->middleware = [$eliminator, $dedup, ...$middleware]`. **Zero references to `StageMiddleware` outside `src/Teleframe/Stage/`** (only `TelegramContext.php:28` mentions it in a comment). | Opt-in only: `docs/stages.md:53` hand-constructs `new StageMiddleware(registry: …, state: …, …)`. No container binding, no alias, no config key — grep for `teleframe.stage` in `src/` returns nothing. | Requires the host to **manually construct the middleware and inject it** into a private `UpdateDispatcher` constructor param. No config flag, no route, no command enables it. | Zero by default. |

---

## REFUTED

**O1 — token-leak-in-502 is refuted on three independent grounds.** *(1) No shipped route:* `BotMapController::macro()` is opt-in host wiring (`docs/botmap.md:150`), the provider registers only `telegramWebhook`/`telegramWeb` (`TeleframeServiceProvider.php:963,979`), and `DashboardRoutes.php:70-118` contains no bot-map route. Grep for `BotMapController` across `src/` returns only its own file. *(2) Two runtime guards* — `BotMapController.php:63` (500, no secret) and `:71` (401, HMAC) sit **before** the `:82` 502, so only a secret-holder reaches it. *(3) The leak mechanism itself does not survive contact with Laravel:* the finding's premise is that Guzzle redaction preserves the path, but `BotClient.php:54` passes `retry($this->retries, 100, throw: false)` and never calls `->throw()`, so **4xx/5xx raise no exception at all**. The two exceptions that can reach `catch (Throwable)` carry no token: `TelegramException` is built from Telegram's JSON (`BotClient.php:97`, `"Telegram Bot API [{$errorCode}]: {$description}"`), and transport failure becomes `Illuminate\Http\Client\ConnectionException` via `PendingRequest.php:2085` `new ConnectionException($e->getMessage(), 0, $e)` — a curl-level string. I probed this with a real `ConnectException` against a `Psr7\Request` carrying the token in the path: `getMessage()` = `cURL error 28: Operation timed out`, token absent; `__toString()` also token-free. Only exotic types (`TooManyRedirectsException`, `BadResponseException`) embed the URL, and neither is on Laravel's connect-failure path.

**O12 — refuted decisively on registration.** `StageMiddleware` never enters the shipped update onion. The only production construction site is `TeleframeServiceProvider.php:153`, which passes **no** `$middleware` argument, so `UpdateDispatcher.php:111` composes `[$eliminator, $dedup]` only. There is no container binding, no middleware alias, no config key, and no route or command that constructs it — `docs/stages.md:53` shows the host building it by hand. The underlying defect is nonetheless **real and correctly described**: `StageMiddleware.php:77-82` runs `if ($pending['complete']) { $this->submitFlow(…); return null; }` **before** the constructor gate at `:88` `if (! $this->registry->patternMatches($expects, $update->constructor())) return $next($update);`, so any completed-but-unsubmitted state swallows every update. `StageState` exposes only `finish()` (`:122`) and no `reset`/`clear`/`abandon` (grep confirms zero hits in `src/Teleframe/Stage/`), and `submitFlow` is what calls `finish` — so a `submitFlow` that throws before reaching `finish` leaves the account wedged permanently. But with no wiring, that blast radius is currently theoretical.

## WEAK EVIDENCE

- **O1, residual sub-claim:** I confirmed the token *is* recoverable from the exception's **URI object** (`$e->getRequest()->getUri()` contains it — probed: `str_contains(..., $tok) === YES`). So a caller that stringifies the *whole exception* or logs the request URI — e.g. a host's exception logger inside the `catch` at `BotMapController.php:81`, or Laravel's HTTP client event dispatcher, which receives `dispatchConnectionFailedEvent($request, $exception)` at `PendingRequest.php:2092` with that URI — would leak it. I did **not** trace whether any *shipped* teleframe code does this; the package's own path returns only `getMessage()`. **Unproven hop:** whether any host logger on the 502 path stringifies the URI rather than the message.
- **O7, blast-radius magnitude:** I established the *mechanism* (`--once` ignored outside `--ingest-only`; `Daemon::run()` unbounded) from source. The *harm* — whether the operator's cron wrapper actually overlaps — depends on their cron daemon and wrapper script, which is not in this repo. **Unproven hop:** concrete cron configuration. I confirmed no shipped scheduler invokes it: `TeleframeServiceProvider.php:933` schedules only `teleframe:backup run`, and `StoreBackupServiceProvider.php:643` only `teleframe:notify watch`; there is no literal `teleframe:daemon --once` anywhere in `docs/`, `README.md`, `llms.txt`, `examples/`, or `src/`.
