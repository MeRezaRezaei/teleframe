READ-ONLY SECURITY AUDIT — teleframe PHP repo at /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agent lanes editing concurrently).

HARD ABSOLUTE RULES (violating any is a critical failure):
- NEVER edit, create, write, append, truncate, move, rename, stage, commit, revert, stash or checkout ANY file. Read-only means read-only.
- NEVER run migrations, NEVER run `php artisan *`, NEVER run `composer install/update`, NEVER run vendor/bin/phpunit.
- NEVER write to any database. NEVER make network requests.
- NEVER read or print `.env` contents or any real credential/session string. You may read config keys and env var NAMES, never values.
- Wrap EVERY command in a timeout: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit code 124 is a NAMED FAILURE you must report, not retry silently.
- Do not touch .git; read-only git (`git status`, `git log`, `git grep`) is fine.

YOUR SLICE: PATH TRAVERSAL / ARBITRARY FILE WRITE + INJECTION (shell & SQL) + SSRF + RATE LIMIT.

CONTEXT: Telegram-controlled means ATTACKER-CONTROLLED. A malicious Telegram peer (a stranger who messages the account, joins a group, is in a contact's dialog, or is served by a malicious/buggy bot) can choose: a sticker set name, a custom emoji name, a dialog/peer name, a username, a channel title, a file name / `file_name` field, a `file_reference`, a `file_path` on Telegram's CDN, a `mime_type`, a `dc_id`, a message `text`, an entity offset/length, a `thumb` location, a bot username used to build a t.me link. Every one of those is attacker input. A user account's OWN input is "authenticated attacker" — still a finding if it crosses a trust boundary (another tenant, the server filesystem, the DB).

A) PATH TRAVERSAL / ARBITRARY FILE READ OR WRITE.
Prior waves already verified `assertSafeRelativePath` and `assertWriteTargetSafe` on the BACKUP RESTORE path and confirmed them sound — do NOT re-report those, but do read them to learn the house pattern.
Hunt the OTHER paths. Find every place a filename, cache key, bucket name, peer name, chat title, user name, sticker/emoji set name, export name, log name or temp name — ESPECIALLY anything derived from Telegram data — reaches a filesystem path. Grep for: `file_put_contents`, `fopen`, `mkdir`, `unlink`, `rename`, `copy`, `Filesystem::`, `->put(`, `->get(`, `->delete(`, `Storage::`, `pathinfo`, `basename`, `realpath`, `DIRECTORY_SEPARATOR`, `getcwd()`, `sys_get_temp_dir`, `tempnam`, `tempfile`.
Pay specific attention to:
  - src/Teleframe/Store/ (StoreService, the S3/media store, chunk paths, media download) — a Telegram `file_path` or a chunk id reaching a local path is a traversal.
  - src/Teleframe/Message/FilesystemCache.php — how is the cache filename/key derived, and does anything attacker-influenced land in it?
  - src/Teleframe/Backup/ (BackupRunner, Verifier, vault) — the safe-path helpers are only as good as their CALLERS; find a caller that skips them or normalises differently.
  - src/Laravel/Media/StorageMedia.php
  - any export / dump / log / temp file writer in src/Laravel/Console/ and src/Laravel/Notify/
  - src/Teleframe/Store/Backup/* (PostgresDumper, MysqlDumper, DatabaseRestorer) — the spool/temp files.
For each: is the name sanitised, and is the SANITISATION COMPLETE? A common bug is `basename()` applied AFTER a concatenation, or a check that forbids `..` but allows an absolute path, or `str_replace('/', '', ...)` applied once when the value can contain `..\/`. Also check null-byte handling and whether the check runs on the RAW value while the write uses a TRANSFORMED one (or vice versa).

B) INJECTION — SHELL.
Already confirmed sound: the dumpers in src/Teleframe/Store/Backup/ use an argv ARRAY with `proc_open` (safe), and src/Teleframe/Supervisor/SystemProcessSpawner.php:56 `proc_open($spec->command, ...)` claims argv is an array.
VERIFY those claims yourself (read the code, confirm `$spec->command` can never be a STRING — a string there is shell=True and is a Critical RCE). Then find EVERY OTHER shell exec: `proc_open`, `exec`, `shell_exec`, `system`, `popen`, `passthru`, `pcntl_exec`, `Symfony\Process`, `Illuminate\Support\Process`. Also check src/Laravel/Console/SchemaAuditCommand.php:345 and src/Laravel/SupervisorServiceProvider.php. For each: is the argument list an array or a string? If a string, is any part built from config, a method argument, a Telegram-controlled value, or an env value? Note that `Process::fromShellCommandline()` and `new Process("cmd")` are shell. Also check `escapeshellarg` usage — its ABSENCE in a string-command path is the finding.

C) INJECTION — SQL.
Grep `DB::raw`, `selectRaw`, `whereRaw`, `havingRaw`, `orderByRaw`, `groupByRaw`, `unions`, `->raw`, and any string-concatenated SQL, in src/ (NOT the Migrations directory — those `DB::raw("('')")` defaults are static literals and are not findings).
Find every raw fragment built by INTERPOLATING a variable rather than by binding. `DB::raw` with a bound placeholder is fine; `DB::raw("... $userInput ...")` is SQL injection. Also check ORDER BY / column-name interpolations (`orderByRaw($x)` where $x comes from a request), `whereRaw` with a LIKE built from user input, and `LIKE '%{$x}%'` patterns. Also check any raw SQL in src/Schema/ and src/Teleframe/ that builds identifiers from Telegram data.

D) SSRF.
Find every outbound HTTP request: `file_get_contents` with a URL, `curl_*`, Guzzle/`Http::`, `fopen` on a URL, stream wrappers, `imagecreatefromurl`, any "download" of a Telegram file. For each, determine where the URL comes from:
  - Is it a Telegram CDN URL derived from Telegram data (a `file_path` under `https://{dc}.telegram.org/...`)? Then check: is the HOST pinned to the Telegram CDN, or can the path/host be influenced such that the host is attacker-chosen? A `file_path` containing `@evil.com/` or `//evil.com/` or a leading `/` that flips the authority is a real SSRF — verify how the URL is CONSTRUCTED (string concat vs a real URL parser) and whether the DC id (which selects the host) is validated against a known list.
  - Is it from config (`config('teleframe....')`) or a method argument? Then an operator/host-app caller controls it — say whether that crosses a tenant boundary.
  - Is there any redirect-following (`allow_redirects`, Guzzle default follows redirects) that would let a Telegram-controlled 302 reach an internal address (169.254.169.254 metadata, 127.0.0.1, the DB)?
  - Is `file_get_contents` used with a stream context that disables `ssl_verify_peer`?

E) RATE LIMITING / ABUSE — but ONLY concrete.
Find an endpoint or console command an AUTHENTICATED (or unauthenticated) user can invoke repeatedly with NO throttle that exhausts a real resource: a reindex, an export, a prune, a backup/restore, a re-sync, a poll burst. For each, name the exact entry point, whether it is HTTP-reachable or CLI-only (a CLI-only command under an authenticated operator shell is usually NOT a finding — say so), whether any throttle exists (check src/Laravel/Http/Middleware for a throttle middleware and the provider for RateLimiter::for definitions), and the concrete resource it exhausts (DB CPU, a fork bomb, disk fill, Redis memory, Telegram flood-wait ban of the ACCOUNT — note that an un-throttled action that triggers a Telegram API flood-wait can get the user's OWN MTProto account rate-limited/banned, which is a real user-impacting DoS). NO generic "add rate limiting" advice.

METHOD — REFUTE AGGRESSIVELY. The codebase is better than average. For every candidate: is the input actually attacker-controlled, or is it operator config / a server-side constant / a value the app itself wrote on a trusted path? Is the sink reachable from an untrusted entry point? Does an earlier guard already block it? DISCARD anything you cannot make concrete with a named attacker-controlled input and an exact path from input to sink. NO generic checklist items. NO style nits.

RETURN FORMAT: a numbered list of findings. Each: SEVERITY (Critical/High/Medium/Low/Not-a-bug), file:line, exact QUOTED code, the named ATTACKER-CONTROLLED INPUT, the exact path from input to sink, CONFIDENCE, and an explicit REFUTATION ATTEMPT (what you checked that could have killed it and why it survived). Then "RULED OUT" with one line each. Be terse. If a category has no real finding, say "no real finding" — do not pad.

I'll start by orienting in the repo and mapping the sinks for my slice.

Now let me map all sinks in parallel. I'll fan out across the categories at once since they're independent searches.

Now let me read the key sink files in parallel.

Now let me verify the `ProcessSpec` type declaration (the critical RCE question) and the ProcessCatalog (where the argv comes from).

Shell seam `ProcessSpec` is `readonly array` — typed, so a string is impossible. Now the dumpers + all filesystem sinks.

Shell seam is fully argv-array based. Now the filesystem sinks — the biggest surface. Let me grep broadly and read the Store + FilesystemCache.

Now the highest-signal files: cache key derivation, media store, and Telegram store channel (where `file_path` arrives).

FilesystemCache is sound (`strcspn` blocks `/ \ : @` → no traversal). Now the Store layer — `sourcePath`, chunk paths, and where Telegram `file_path` lands.

Let me look at where Telegram `file_path`/`file_name` becomes a local path — the TelegramStoreChannel and any media download.

Now let me examine the Notify attachment writers and the Vault/Restore callers — these write files based on names that could carry Telegram-derived data.

Now the core SSRF + download path. Let me read TelegramStoreChannel around the download and file_path handling.

Now the SSRF hunt — outbound HTTP and Telegram CDN URL construction.

The `dc{id}.telegram.org` relay host construction is interesting. Let me read RelayCommand and RelayListener — is `dc_id` validated and does the host get overridden?

The relay host is from a server-side account DC int + CLI override — not attacker data. Let me now check the S3/MinIO gateway (key derivation) and any Guzzle/Http usage, plus the download/`getFile` flow.

No Guzzle/Http facade anywhere — transport is raw MTProto TCP, not HTTP. Let me confirm the `dataKey` derivation and check for any Bot-API-style HTTP download.

Let me examine the SQL candidates closely — the search query is actively being edited (dirty), so it's high-value.

SQL in search is fully bound. Now let me check the Dashboard controllers (orderByRaw with request input) and rate limiting / throttle middleware.

Let me check routes, throttle middleware, RateLimiter definitions, and the presence/switch endpoints (which trigger Telegram API calls).

Dashboard routes are `auth` + `tg.readonly` but no throttle. Let me check whether `switch`/`presence touch` trigger real Telegram RPC (flood-wait → account ban risk).

Switch is lazy (PSR-16 write, no RPC). Let me check the presence touch + ticket endpoints for real Telegram dispatch, and the poll/backfill commands.

Let me examine BackupRunner (a caller of the safe-path helpers — the task asks me to verify callers normalise correctly) and the Backup path handling.

Let me hunt where Telegram-derived names (file_name, thumb, avatar, sticker) reach local disk — and check the S3 gateway's local-disk mode.

No Telegram-derived name reaches a local path (`file_name` only goes to the Telegram API / DB column). Let me verify the last few: the uploader's local read, and that the expensive commands are CLI-only.

`TelegramWebController:173` does `response()->file($file)` — an HTTP-reachable local file read. That's a prime candidate. Let me read it and the webhook macro.

The `TelegramWebController` path traversal guard is robust — it rejects `..`, then uses `realpath` and checks `str_starts_with($resolved, $distPath)` — a proper containment check. The `{path}` route param... let me verify it's constrained (a `../` in the URL would be normalized by the router, and the `str_contains('..')` check catches it regardless). This is well-guarded. 

Now let me finalize the two remaining questions: confirm the backfill/poll/ingest expensive commands are CLI-only, and verify the webhook route's throttle status.

Now let me confirm the CLI-only nature of the expensive commands and check for any `Http::` / rate-limiter definitions I may have missed.

Let me verify the last arbitrary-file-read candidate: `UploadJob->sourcePath` (read via `fopen`) and its root confinement.

UploadJob confinement via `realpath` containment is sound. Let me confirm the queue path always goes through `fromArray`, and do a final sweep for interpolated SQL and the dirty search indexer.

Two final threads to close: Passport (an HTTP boundary) and the phone-login flood-wait angle. Let me check both.

Passport is all MTProto RPC — no HTTP, no SSRF. The phone-login path does a real `auth.sendCode`. Let me confirm it's a live RPC with no internal throttle.

One solid candidate found (phone-login flood/SMS-bomb). Let me verify the actively-edited search indexer for any raw/path issue, then close out.

# Security Audit — Path Traversal / File R/W · Injection (Shell & SQL) · SSRF · Rate Limit

**One finding.** The rest of this slice is clean — this codebase holds up. Details below, then RULED OUT.

---

## Findings

### 1. Unthrottled phone-login `start` → SMS-bomb arbitrary numbers + burns the shared Telegram rate budget (flood-wait / ban risk)
**SEVERITY: Medium** (authenticated-gated; real impact in a multi-tenant host)

- **file:line:** `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:105` (route) → `src/Laravel/Services/TeleframeAuthService.php:100` (sink)
- **QUOTED:**
  ```php
  // DashboardRoutes.php — inside the group whose middleware is ['web','auth','tg.readonly'], NO throttle:
  $router->post('telegram/start', [TelegramLoginController::class, 'start'])->name('teleframe.telegram.start');
  ```
  ```php
  // TeleframeAuthService::sendPhoneCode() — a full lazy MTProto handshake + auth.sendCode, per call:
  return $this->sendCodeOnDc($phone, $apiId, $apiHash, $dc, $sessionData);
  ```
- **ATTACKER-CONTROLLED INPUT:** the `phone` field (validated only as `string|min:8|max:20`) and `app_id`. Any authenticated dashboard user picks an arbitrary phone number.
- **PATH:** `POST /teleframe/telegram/start` → `TelegramLoginController::start` (no throttle, service instance is per-request) → `sendPhoneCode` → fresh handshake + `auth.sendCode` to the target phone, once per request, unbounded.
- **RESOURCE EXHAUSTED:** (a) each call spends the shared `api_id/api_hash` Telegram rate budget — the service's own docblock flags this (`"resend costs a real account rate budget (PHONE_NUMBER_FLOOD …)"`, `TeleframeAuthService.php:29`), so repeated calls drive the app's Telegram credentials toward flood-wait/ban; (b) unlimited SMS auth-codes to an arbitrary attacker-chosen phone number (SMS-bombing) using the app's account.
- **CONFIDENCE: High** that the route carries no throttle and each request performs a live `auth.sendCode`. **Medium** on real-world impact — the default dashboard guard is the host's `auth`, so in a single-tenant self-hosted panel the caller is effectively the operator (low value); in the multi-tenant deployments this package explicitly supports (W-09 tenant scoping throughout the controllers), any tenant user can burn the *shared* credential's rate budget and spam arbitrary numbers.
- **REFUTATION ATTEMPT:** Checked for an internal limiter — the only per-instance counter (`$resends`) governs the *separate* `resendCode()` method, not `sendCode`, and the service is re-instantiated per request, so it never carries across requests. Confirmed the package ships a `throttle:N,1` only on the *anonymous passport* pair (`registerAnonymousPassportRoutes`, line 175) — the phone-login path, which equally costs rate budget, has none. Searched for a host-global `RateLimiter::for` covering this route: none defined by the package. Survived all checks.

---

## RULED OUT (one line each)

**A) Path traversal / arbitrary file R/W**
- `FilesystemCache` — `assertKey` uses `strcspn($key,'{}()/\@:')`, so `/ \ :` can never enter the filename; no traversal. *(src/Teleframe/Message/FilesystemCache.php:196)*
- **Telegram-derived names never reach a local path.** `file_name` only ever goes to the Telegram API (`documentAttributeFilename`, an upload attribute) or a DB column (`tf_documents.file_name`); `thumb`/`avatar`/`sticker`/emoji names are stored as DB columns. Media bytes live in object-storage keys (`bucket/sha256/n`) or `php://temp` — no `file_name`→local-fs. *(TelegramStoreChannel.php:358/988, TelegramVault.php:180/901, MtProtoDocumentUploader.php:104)*
- `UploadJob->sourcePath` (read via `fopen`, deleted via `unlink`) — `fromArray` calls `confine()`: `realpath` + root-with-separator containment before any open; `putFromJob` always routes through `fromArray`. Blocks symlink/`..` escape. *(UploadJob.php:167/UploadJob.php:confine, StoreService.php:188)*
- `TelegramWebController` (`GET /tg/{path}` → `response()->file`) — rejects `..`, then `realpath` + `str_starts_with($resolved,$distPath)` containment; route is behind `tg.auth`. *(TelegramWebController.php:78-92, TeleframeServiceProvider.php:983)*
- `HtmlAttachment` filename — `slug()` replaces `/ \ :` and spaces with `-`; server-generated title, not raw attacker path. *(HtmlAttachment.php:50, slug())*
- `BackupRunner::collectFiles` — `$relative` derived via `basename()` (files) or `substr` relative to root (dirs); `$paths` are operator-CLI source dirs, not Telegram data. *(BackupRunner.php:523)*
- Backup-restore path (`assertSafeRelativePath`/`assertWriteTargetSafe`) — already verified sound by prior waves; re-confirmed the caller (`Restorer.php:47`) applies it before `file_put_contents`. Not re-reported.
- `StorageMedia::readFromDisk` — `$path`/`$disk` are method args (operator code), not Telegram data; no untrusted entry point reaches it.

**B) Shell injection**
- `ProcessSpec::$command` is `public readonly array` — a string is impossible (type-enforced, `declare(strict_types=1)`); `ProcessCatalog` supplies only `list<string>` artisan argv. `proc_open($spec->command,…)` therefore never hits shell. *(ProcessSpec.php:34, SystemProcessSpawner.php:56)*
- `PostgresDumper`/`MysqlDumper`/`DatabaseRestorer` `proc_open` all receive `array $argv` (built as `[BINARY, '--flag', …]`); no string command. *(PostgresDumper.php:159, MysqlDumper.php:154, DatabaseRestorer.php:169)*
- `SchemaAuditCommand::runProcess(array $command)` — typed array; `SchemaUpdateCommand` passes literal argv (`[PHP_BINARY,…]` / `['curl','-fsSL',…,$constUrl]`). *(SchemaAuditCommand.php:343, SchemaUpdateCommand.php:52/119)*
- No `escapeshellarg` anywhere — correct, because there is no string-command path. No `Process::fromShellCommandline`/`new Process(string)`/`shell_exec`/`exec`/`system`/`popen`/`pcntl_exec` in `src/`.

**C) SQL injection**
- The only interpolated `DB::raw` is `MessagesUnion::projection` — `$column` comes from `private const MESSAGE_COLUMNS/SERVICE_COLUMNS` (fixed literals), never attacker input. *(MessagesUnion.php:136-137)*
- All other raw fragments use bound placeholders: `havingRaw('COUNT(DISTINCT token) = ?',[…])`, `whereRaw('LOWER(?)…',[$username])`, `selectRaw('COUNT(*)…')`. *(MessageSearchQuery.php:167, UserQuery.php:48)*
- No `orderByRaw`/`whereRaw` fed by request input anywhere in `src/` (Migrations excluded per scope). Search indexer writes via bound `->insert($rows)`, zero-regex tokenizer. *(MessageSearchIndexer.php:426)*

**D) SSRF**
- **No HTTP client exists in the runtime path** — no Guzzle/`Http::` facade anywhere. All Telegram file transfer is raw MTProto over TCP (`upload.getFile`, `auth.sendCode`, `help.getPassportConfig`); there is no CDN URL to poison. Passport builds no request-derived URL. *(TelegramStoreChannel.php:670, PassportWireContract.php)*
- `curl` only in `SchemaUpdateCommand` (dev-only artisan command) against hardcoded `const FETCHES` URLs, via argv array — no attacker input. *(SchemaUpdateCommand.php:36/52)*
- Relay upstream host `"dc{$accountDcId}.telegram.org"` — `dc_id` is a server-side **int** from the account row (CLI override only); interpolated as int into `stream_socket_client`, not attacker-chosen host. *(RelayCommand.php:292)*
- No redirect-following / `ssl_verify_peer` disabling anywhere (no HTTP layer to configure).

**E) Rate limit / abuse**
- All expensive operations (`teleframe:backfill`, `:poll`, `:ingest`, `:backup`, `:reindex`, `:relay`, `:daemon`) are `extends Command` (artisan CLI-only) under an operator shell → **not a finding**.
- Dashboard `switch` / `presence` / `ticket` endpoints carry no throttle but are **lazy / no-RPC** (PSR-16 + Redis registry writes; switch does not dial) → no resource to exhaust. Tenant-scoped (W-09) and `tg.readonly`-guarded.
- Anonymous passport login pair **is** throttled (`throttle:N,1`, default10/min, IP-keyed) — correctly covers the unauth credential surface. *(DashboardRoutes.php:175)*
- (The one real gap is Finding 1, the authenticated phone-login `start`.)

---

**No Critical findings.** No path traversal, no shell RCE, no SQLi, no SSRF reachable from attacker-controlled input. Read-only audit respected — no files, DB, or network were touched; only `git status`/`grep`/`sed`/`cat` under `timeout`.
