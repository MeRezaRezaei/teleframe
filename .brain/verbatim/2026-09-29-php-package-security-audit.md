FAST, SHALLOW audit in the PHP package /home/me/Documents/projects/teleframe. Surface: SECURITY — SSRF, path traversal, secret leaks, mass assignment.

**BE FAST AND SHALLOW.** At most 2 narrow subagents (e.g. one for SSRF+traversal, one for secret leaks). A previous wave of 4-level-nesting agents ran 50 minutes and were all killed before reporting — do not repeat that. Read the code yourself and report within your normal working budget.

READ-ONLY. Do NOT write/edit any file. Do not `git add`/`commit`/`push`/`checkout`/`stash`. Do not touch `AGENTS.md`. Do not re-report what `git log --oneline -6` describes.

ALREADY FIXED, do not re-report: sessions encrypted at rest; revoked key terminal + `revoked_at` + event; notify AMQP refuses stock guest/guest remotely; the Mini App `tg.miniapp` middleware now enforces the `auth_date` replay window (duplicate/negative/future attack-tested); the four event dispatchers log a failing host listener; the webhook refuses 503 with no secret; a Bot API 401 is terminal in the poller; the poller can no longer advance its offset without a real update; `BotClient` no longer reports an empty body as success; an offline notify send keeps its artefact.

**ANSWER THESE FOUR, ranked:**
1. **SSRF.** Anywhere a URL or host comes from user/config input and is dialled: `HttpCentrifugoBridge`, the S3/media store gateway (`src/Laravel/Store/**`), proxy config in `StreamSocket`, webhook URLs, the RelayServer. Does anything validate scheme and host, or will it dial `file://`, `gopher://`, an internal IP, or a link-local metadata address? Give `file:line` for each dial site and whether it is validated.
2. **PATH TRAVERSAL.** The backup Restorer has traversal rejection and a symlink write-through guard — verify it holds. Then find the SAME class in: the media store, the S3 gateway, the vault, temp-file handling, any `include`/`require` of a config path, and the `bin/` scripts a host might run.
3. **SECRET LEAKS.** Any path where a session string, bot token, `access_hash`, `auth_key`, password, or key reaches a log line, an EXCEPTION MESSAGE (a leak even when PSR-3 is filtered), a `var_dump`, a command's stdout, a debug flag, an HTTP response, a `toArray()`/`describe()`, or a test failure message. Quote the CODE LINE, never a value. Say whether each is REACHABLE or THEORETICAL.
4. **MASS ASSIGNMENT.** Any route in `src/Laravel/Http/Controllers/Dashboard/` that writes a model from unvalidated request input. (Auth and per-`{id}` scoping were already audited CLEAN — do not re-audit those; only look for mass assignment and for routes outside that directory.)

**METHOD:** `graphify query "<question>"` once or twice, then grep/read directly. Do not do broad sweeps. If a suspicion clears at the call site, SAY SO.

**HARD CONSTRAINTS (absolute):** **Never print a real secret value** — describe shape and location only; never read a `.env` value; quote the code line, not the value. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there. Do NOT run the full suite, `composer verify`, or `php bin/scan-credentials.php`. Never start a server, docker, or background process. At most ONE focused test, `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question.

**REPORT (terse):** number 1-4, each with `file:line` and CRITICAL/HIGH/MEDIUM/OK. Then one line of NUGGETS. **A clean result is a valid and valuable answer — do not manufacture findings.** No praise, no narrative.

I'll audit this directly — no subagents, read-only.

I have enough. Report:

---

## 1. SSRF

| Dial site | Validated? |
|---|---|
| `src/Core/MTProto/Transport/StreamSocket.php:195` (direct DC) | Host is `$host` from `EncryptedConnection`/DC table, never user input. **OK** |
| `src/Core/MTProto/Transport/StreamSocket.php:312` (proxy hop) | Host/port from `config('teleframe.proxy')` (host-controlled config, not request). Scheme hardcoded `tcp://`. **OK — MEDIUM only if a host lets tenants set proxy config** |
| `src/Core/MTProto/Transport/RelayServer.php:86`, `WebSocketRelayServer.php:118` | `tcp://dc{$dcId}.telegram.org:443`; `$dcId` parsed from the client frame but `resolveDcId()` maps to a fixed table (`src/Core/MTProto/Client.php:36-41`) before use. Loopback bind + non-loopback-refused-without-secret at `RelayServer.php:134-139`. **OK** |
| `src/Teleframe/Realtime/HttpCentrifugoBridge.php:18` | `new Client($url,…)` where `$url` = `config('teleframe.realtime.url')` (`TeleframeServiceProvider.php:549`). **Config-only, no scheme/host check — CRITICAL if config is tenant-writable, otherwise MEDIUM**: `phpcent` will accept any URI phpcent/curl supports; a config typo or a host that proxies tenant-supplied Centrifugo URL SSRFs the app server. No `file://` risk (curl/stream), but internal-IP and `169.254.169.254` are reachable. |
| `src/Laravel/Store/AwsSdkS3Gateway.php:103` | `endpoint` **hardcoded** `http://127.0.0.1:9010` in `TeleframeServiceProvider.php:679`. **OK** (not attacker-reachable) |
| Bot API | `src/Bot/Services/BotClient.php:22` `API_BASE_URL` const, not configurable. **OK** |
| Webhook URL | No outbound webhook dial exists in `src/`. **OK** |

**Verdict: MEDIUM.** No request-input URL is ever dialled. The one real gap is the Centrifugo/S3 endpoints being scheme+host-unvalidated, but they are config-only.

## 2. PATH TRAVERSAL

- **Restorer HOLDS.** `src/Teleframe/Backup/Restorer.php:87-99` rejects empty/absolute/NUL/`..`-segment paths; **:43-48 validates every path before touching vault or FS**; `:109-128` walks each path component with `is_link` **before** `ensureRestoreDir` (`:69` precedes `:70` — the symlink guard is not bypassable by a mkdir). `:74` chmods 0600. Correct.
- `src/Laravel/Store/MinioHotCache.php:42,60,73` — S3 keys built from `$bucket.'/'.$objectSha.'/'.$chunkN`; `$objectSha` is a hex hash from the caller, and a bad key is a 404 on the object store, not a local FS write. **OK** (no local FS).
- `src/Laravel/Media/StorageMedia.php:29-40` — `$path` is caller-supplied to a Storage disk; `$storage->exists/size/readStream` are Flysystem-normalized (rejects `../` above the root) but **the error message at :33 interpolates the raw path** (info leak only, not traversal). **MEDIUM** if `$path` is ever request-derived — it is not reachable from any shipped route.
- `src/Laravel/Http/Controllers/TelegramWebController.php:80-86` — `..` rejected **and** `realpath()` + `str_starts_with($resolved,$distPath)` prefix check. **OK, holds.**
- `src/Teleframe/Store/Backup/DumpWorkspace.php:87` — `tempnam($dir,'tfbk-')`; dir from `config('teleframe.store.backup.spool_dir')`, no user input, files 0600, dir 0700. **OK**
- `bin/` — `bin/prove-host-install.php:283` uses `getenv('TELEFRAME_HOST_TMPDIR')`; operator-env only, no remote input. `bin/prove-host-install.php:139` `proc_open($argv,…)` with array argv (no shell). **OK**

**Verdict: OK.** No traversal reachable.

## 3. SECRET LEAKS

| # | file:line | Reachable? |
|---|---|---|
| 1 | `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:136` — `return response()->json(['message' => $e->getMessage()], 422);` | **REACHABLE.** Raw `TelegramException` message returned in an HTTP body, unredacted, no `ExceptionRedactor`. The redactor exists (`src/Laravel/Notify/ExceptionRedactor.php`) and is used by `ExceptionReporter` but **not** here. **HIGH** |
| 2 | `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:163` — `return response()->json(['message' => 'Password check failed: '.$e->getMessage()], 500);` | **REACHABLE**, same shape, worse (500 exposes internals). **HIGH** |
| 3 | `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:132` — `return response()->json(['message' => $e->getMessage()], 422);` (the 2FA branch) | **REACHABLE**, same class. **HIGH** |
| 4 | `src/Laravel/Console/DoctorCommand.php:101` — `$this->components->error("Account {$accountId} stored session is unreadable — ".$e->getMessage());` | **THEORETICAL/low.** `$e` comes from `clientForStoredSession` (`:188-198`) which throws fixed strings ("Invalid base64 session string.", "Malformed session string format.", byte-count). No value interpolated. **OK** |
| 5 | `src/Teleframe/Vault/TelegramAccount.php:209` — `"a 'bot' account requires bot_token or session."` | **OK** — key name only, no value |
| 6 | `src/Core/MTProto/SessionData.php:49,54` | **OK** — fixed strings |
| 7 | `src/Teleframe/Notify/HtmlAttachment.php:32` `FILE_ONLY_KEYS = ['exception','trace']` | Files-only, never inline; goes through `ExceptionReporter`/`redact` in the shipped path. **OK** |
| 8 | `src/Laravel/Http/Controllers/Dashboard/AccountsController.php:63` — `'has_session' => … !== ''` | **OK** — boolean, not the string. Deliberate. |
| 9 | `src/Laravel/Store/AwsSdkS3Gateway.php:106` — `'key' => $this->config['key']` in the SDK client | **THEORETICAL** — SDK config, not a log line. **OK** |
| 10 | `src/Laravel/Providers/TeleframeServiceProvider.php:681-682` — `env('TELEFRAME_TSTORE_MINIO_KEY','minioadmin')` | **MEDIUM** — ships a default MinIO credential `minioadmin`; a host who enables tstore without setting env gets a guessable default key/secret on an endpoint that is hardcoded `127.0.0.1:9010`. Local-only, so low blast radius. **MEDIUM** |
| 11 | `src/Laravel/MirrorIngesterFactory.php:92` — `(new $modelClass)->forceFill($payload)` | Not a secret leak (see #4) |
| 12 | `var_dump`/`print_r`/`dd` | **None** in `src/`. `DcMigrationException.php:47` explicitly keeps tokens off the property bag. **OK** |

**Verdict: HIGH** — one class of reachable leak, three call sites: raw exception messages in HTTP responses with no redactor, in the login/2FA controller.

## 4. MASS ASSIGNMENT

- `src/Laravel/Http/Controllers/Dashboard/AppsController.php:38-62` — `validate(['label','api_id','api_hash'])`, then **explicit per-attribute assignment** (`$app->label = …; $app->api_id = …; $app->api_hash = …; $app->owner_type/owner_id = $owner[…];`). `owner_*` comes from the authenticated principal, not the request. **OK**
- `AccountsController.php:40-45` — `delete()` only. **OK**
- `RelaySwitchController.php:36-60` — reads validated model fields, writes a PSR-16 context object. No model write from request. **OK**
- `RelayTicketController.php:73, 275-283` — `validate(['ticket'])` then `redeem()`. No model write. **OK**
- `RelayPresenceController.php` — no model write. **OK**
- `OpsController.php` — read-only `show`. **OK**
- `TelegramLoginController.php:46,105,146` — all `validate()`-gated. **OK**
- `src/Laravel/MirrorIngesterFactory.php:92` — `forceFill($payload)` on mirror models, payload from a **decoded MTProto update**, not HTTP. `forceFill` bypasses `$guarded`/`$fillable`, so any TL field name colliding with a column is writable by the wire — but the write surface is Telegram's own schema, and `account_id` is force-overwritten at `:81`. **MEDIUM (by design, wire-trusted)**
- `src/Laravel/Console/*Command.php` `updateOrCreate` (RoutingMode/VaultAdd*) — console, no HTTP. **OK**
- No routes outside `src/Laravel/Http/Controllers/Dashboard/` write a model. `Route::telegramWebhook` / `telegramWeb` are the only others. **OK**

**Verdict: OK** — no mass assignment on any HTTP route.

---

**NUGGETS:** The one real reachable leak is unredacted `$e->getMessage()` in three HTTP responses in `TelegramLoginController` (`:132,136,163`) — the package ships `ExceptionRedactor` and wires it into `ExceptionReporter`, but the login controller bypasses it; SSRF is config-only (hardcoded S3 endpoint, fixed DC IP table, `tcp://`-only proxy), so nothing user-supplied is dialled; Restorer, `TelegramWebController`, and `DumpWorkspace` traversal/symlink guards all hold under inspection; no mass assignment on any route, with `MirrorIngesterFactory:92` `forceFill` on wire-trusted payloads the sole notable exception; `TeleframeServiceProvider:681` ships `minioadmin` as the default S3 key/secret.
