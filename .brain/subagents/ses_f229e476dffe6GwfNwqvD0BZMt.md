# Subagent report `ses_f229e476dffe6GwfNwqvD0BZMt`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f229e9d49ffeDTQMD52KXGxvpT`
- title: Audit logging + debug residue (@explore subagent)
- started: 2026-09-26T11:02:44Z
- messages: 29
- tokens in/out/reasoning: 106707/12059/9645

---

# Security Audit — Credentials Reaching Logs or Disk
**Target:** `/home/me/Documents/projects/teleframe` · read-only · no files modified
**Scope:** session strings, auth keys, bot tokens

---

## Headline

**The PSR-3 logging seam is clean.** All **103** PSR-3 call sites in `src/` were read with context: **zero** interpolate a session string, auth key, or bot token. There are **zero `__toString` methods** in `src/`, so no object can emit a secret through string interpolation. **Zero** `dd`/`dump`/`var_dump`/`print_r`/`die`/`echo`-to-STDOUT leaks in `src/`.

Three real findings, all **outside** the PSR-3 seam:
1. **`LoginCommand` prints the full session string to stdout** (CONFIRMED, deliberate).
2. **No `$hidden` on the two credential-bearing Eloquent models** — `encrypted` casts decrypt on read, so default serialization emits plaintext auth keys/tokens (CONFIRMED missing control, currently latent).
3. **`examples/live-login.php` prints the full session string** (CONFIRMED).

There is **no redaction helper** anywhere in the codebase.

---

## 1. Logging call sites

103 PSR-3 sites across 35 files, all read with 8–10 lines of context.

### Result: no secret reaches a log context

Representative samples of what *is* logged — metadata only:

`src/Core/MTProto/Transport/FrameCodec.php:65-68` — byte counts only, never payload:
```php
$logger?->debug('teleframe.mtproto.wire.frame.send', [
    'length' => strlen($payload),
    'framed' => strlen($frame),
]);
```

`src/Core/MTProto/Crypto/AuthKeyFactory.php:272-275` — **this is the key-exchange path** and it logs the key *length*, not the key:
```php
$logger->debug('teleframe.mtproto.authkey.derived', [
    'dc' => $dcId,
    'key_length' => strlen($authKey),
]);
```
**CONFIRMED FINE** — highest-risk site in the repo, and it is metadata-only. Severity: none.

`src/Core/MTProto/Client.php:24` — the contract is documented in-source:
```php
 * Logging is optional and silent by default (NullLogger). Metadata only — session
```
**CONFIRMED FINE.** Severity: none.

Also verified FINE (no secret interpolated): `EncryptedConnection.php` (15 sites — method name, host, port, byte counts, `$e->getMessage()`), `PlainConnection.php` (9), `StreamSocket.php` (6 — proxy credentials at `:272` build a `Proxy-Authorization` header that is **never** logged), `VaultMtprotoAnswerer.php` (7), `IngestConsumer.php` (6), `TeleframeClient.php:73-78, 96-103`, `Supervisor.php:280-305` (name + pid + exit code), `UpdateDispatcher.php:142-149` (constructor/handler class/account id), `AuthorizationExporter.php:46-48`, `AuthorizationFormService.php:66-70, 123-127`, `PresenceFeed.php:54-57`, `AppRuntime.php:127-134`, `ServerDhHandshake.php:96-100, 278-280` (logs `key_length => 256` hardcoded).

### One structural propagation channel (SUSPICION, not a leak)

~30 sites pass `$e->getMessage()` — or the whole `$e` object — into a log context. Example `src/Teleframe/Realtime/PresenceFeed.php:54-57`:
```php
$this->logger?->error('teleframe.realtime: presence publish failed', [
    'account_id' => $accountId,
    'exception' => $e->getMessage(),
]);
```
This is **not** a leak today (item 2 proves no exception message in the package carries a secret), but it means *any future* secret-bearing exception message automatically lands in host logs with no interception point. Sites passing the whole object (which Monolog serializes via `jsonSerialize`): `src/Teleframe/Daemon/RelayListener.php:65`, `src/Teleframe/App/AppRuntime.php:132`, `src/Teleframe/Notify/NotifyService.php:198`. Severity: **low / architectural** — consider a PSR-3 processor that redacts known credential keys.

---

## 2. Exception messages that interpolate a variable

**840** interpolated `throw new` sites. Sampled all secret-adjacent ones by variable name (`$session`, `$sessionString`, `$authKey`, `$token`, `$passphrase`, `$secret`, `$apiHash`, `$password`, `$key`).

### Result: no secret interpolated — with one exception

`src/Teleframe/BotMap/TokenVault.php:64` and `:67` — **looked** dangerous, is not. `$key` is the vault *label*, not the token:
```php
throw new RuntimeException("Stored bot token [{$key}] blob is malformed (too short).");
```
Verified by reading `store()`/`retrieve()`: `$key` is the lookup label, `$token` is the separate parameter and is never interpolated. **CONFIRMED FINE.** Severity: none.

`src/Core/MTProto/Crypto/AuthKeyFactory.php` — 18 throws across the key exchange, all constructor names or counts:
```php
throw new RuntimeException('AuthKeyFactory: DH params rejected ('.$serverDhObj['_'].')');   // :210
throw new RuntimeException('AuthKeyFactory: bad resPQ');                                    // :164
```
**CONFIRMED FINE** — the auth-key derivation path never embeds key material. Severity: none.

`src/Laravel/Services/TeleframeAuthService.php:411, 432` — response *constructor names* only:
```php
throw new RuntimeException('TeleframeAuthService: unexpected QR login response '.$name);
```
**CONFIRMED FINE.** Severity: none.

### FINDING — raw payload in an exception message (SUSPICION)

`src/Teleframe/Bus/StreamSchema.php:78`:
```php
throw new InvalidArgumentException('Bus entry must be a JSON object, got: '.$payload);
```
The entire raw bus payload is concatenated into the message. **Unproven as a credential leak**: the branch is only reached when `json_decode` yields a non-array, and entries are always written by `encode()` as objects — so in practice this fires only on corrupt or foreign data. A base64 session string stuffed into the stream *would* satisfy the branch. I verified it does **not** reach a log: the decode catch at `src/Teleframe/Bus/IngestConsumer.php:287-299` logs only the entry id:
```php
$this->logger->warning('bus entry does not decode; dead-lettered verbatim', [
    'entry' => $entryId,
]);
```
It does reach disk verbatim via `$this->deadLetter($fields)` (line 295) — but that is the documented poison-payload forensic design, and bus entries are message updates, not credentials. Severity: **low** — but drop `$payload`, the entry id is the useful part.

---

## 3. `__toString` methods

```
$ rg -n 'function __toString' src/
(no matches)
```

**CONFIRMED: zero `__toString` methods in `src/`.** Nothing in the package can emit a secret through string interpolation of an object. Severity: none. Do not re-audit this.

---

## 4. Leftover debug calls

### FINDING — full session string printed to stdout (CONFIRMED)

`src/Laravel/Console/LoginCommand.php:297-299`:
```php
$this->line('<fg=cyan>Exported Session String:</>');
$this->line("<fg=yellow>{$sessionString}</>");
```
`$sessionString = $session->exportString()` (line 280) — per `src/Core/MTProto/SessionData.php:28-39` that string **is** the base64 auth key (`dcId:base64(authKey):userId:...`, then base64 again). The command also prints a partial at `:293`:
```php
['Session String', substr($sessionString, 0, 24).'...'.substr($sessionString, -12)],
```
The vault write at `:282` precedes it, and the `.env` write is a separate `confirm()` at `:302` — so the stdout print is unconditional. **CONFIRMED credential to stdout.** Interactive TTY only, and operator-initiated, but stdout is routinely captured by `script`, CI, systemd, or a supervisor. Severity: **medium-high** — this is the one place a session string is deliberately printed; gate it behind the same `confirm()` as the `.env` write, or print only the fingerprint.

### FINDING — same leak in a shipped example (CONFIRMED)

`examples/live-login.php:48`:
```php
echo "\nExported session string:\n{$sessionString}\n\n";
```
Examples are tracked (4 files in `examples/`) and are the most copy-pasted surface in the package. Severity: **medium**.

### Lower-severity debug output

`src/Laravel/Console/AppCommand.php:175` — raw RPC result to console:
```php
$this->line($encoded === false ? var_export($result, true) : $encoded);
```
App-call results can contain **message text** (PII, not a credential). Severity: **low**.

`examples/live-doctor.php:61` — `print_r($result);` raw `help.getNearestDc` response. DC list only. Severity: **informational**.

`inspection-snapshot/wip/bin/live-hot-reload-proof.php:85` — `printf("== ... account %d, redis %s\n", $accountId, $dsn);` — a DSN **can embed a Redis password**. Outside the composer autoload, a WIP proof dir. Severity: **low** (not package surface).

### Verified harmless — do not re-audit

- `src/Schema/Generator/SchemaRegenerator.php:233,240` — `error_log(sprintf('[teleframe][W-04] ... %s', $name), 4);` writes a **migration filename** to the SAPI error log. Fine.
- `src/Core/MTProto/Connection/EncryptedConnection.php:194` — `var_export($pong['ping_id'], true)` — `ping_id` is an int. Fine.
- `src/Laravel/Console/PassportCommand.php:118` — `var_export($consumed, true)` — a bool. Fine.
- `src/Teleframe/Notify/HtmlAttachment.php:162,172` `dump()` and `DatabaseDumper::dump()` — domain methods (HTML render, mysqldump/pg_dump), not debug dumps.
- **`fwrite` in `src/`: 15 hits, every one to a file handle or socket (`$handle`, `$spool`, `$socket`, `$pipes[0]`). Zero writes to `STDERR`.** Confirmed clean.
- `src/Laravel/config/app.php:42` — `'echo-bot'` is an app *label* in a comment. Fine.
- No `dd()`, `dump()`, `var_dump()`, `print_r()`, `ray()`, `die()`, `exit()`, or bare `echo` in `src/` leaks anything.

---

## 5. `src/Core/MTProto/SessionData.php`

Read in full (89 lines).

| Method | Present? | Verdict |
|---|---|---|
| `__toString` | **No** | Cannot leak via interpolation |
| `__debugInfo` | **No** | See below |
| `jsonSerialize` | **No** | Not auto-serialized |
| `toArray` | **Yes** | Returns the auth key |

`src/Core/MTProto/SessionData.php:66-76` — `toArray()` **is** a full credential accessor:
```php
public function toArray(): array
{
    return [
        'dc_id' => $this->dcId,
        'auth_key' => base64_encode($this->authKey),
```
I traced every `toArray()` that reaches a logger: `src/Teleframe/Passport/AuthorizationImporter.php:101` logs `$imported->toArray()`, but `ImportedAuthorization::toArray()` (`src/Teleframe/Passport/ImportedAuthorization.php:65-75`) returns only `user_id`/name/username/terms — verified credential-free. `src/Teleframe/Passport/AuthorizationExporter.php:48` logs `$authorization->toArray()`, which is `ExportedAuthorization::toArray()` (`src/Teleframe/Passport/ExportedAuthorization.php:63-69`) → `id` + `bytes_length` only — verified. **`SessionData::toArray()` is called by no logger.** Severity: none as shipped.

### FINDING — `SessionData` has no `__debugInfo` (CONFIRMED, latent)

`src/Core/MTProto/SessionData.php:15-22` — the auth key is a **promoted public property**:
```php
public function __construct(
    public int $dcId,
    public string $authKey,
```
With no `__debugInfo`, `var_dump()`, `print_r()`, or a Laravel `dd()` of a `SessionData` prints the **raw 256-byte auth key**. Not reached by any log or exception trace today (verified — no site logs a `SessionData`). Severity: **low**, debug-time only. Fix: a four-line `__debugInfo()` returning `auth_key => '[redacted: 256 bytes]'`.

### FINDING — no `$hidden` on the credential-bearing models (CONFIRMED control gap — the strongest finding)

`src/Teleframe/Vault/TelegramAccount.php:56-86`:
```php
protected $fillable = [
    ...
    'session',
    'bot_token',
    ...
];

protected $casts = [
    ...
    'session' => 'encrypted',
    'bot_token' => 'encrypted',
];
```
```
$ rg -n 'hidden' src/Teleframe/Vault/
(no matches)
```
Laravel's `encrypted` cast **decrypts on attribute read**, and default Eloquent `toArray()`/`toJson()`/`jsonSerialize()` applies casts then filters `$hidden` — which is empty here. So a wholesale serialization of a `TelegramAccount` emits the **decrypted session string and bot token**. Same shape at `src/Teleframe/Vault/TelegramApp.php:46` (`'api_hash' => 'encrypted'`, also no `$hidden`).

The intent is documented in-source and currently unenforced — `src/Teleframe/Vault/TelegramAccount.php:68-75`:
```php
 * Credential columns — never log, dump, or commit their raw values.
 * ...
 * `bot_token` is equivalently sensitive. Both are encrypted at rest via
 * the `encrypted` casts below. Guard: exportString output must never be
 * written to logs, exception messages, tests, or sessions-bound metrics.
```
"encrypted at rest" is true; "never emitted" is convention only.

I confirmed **no shipped call site serializes the model wholesale** — this is latent, not a live leak:
- `src/Laravel/Http/Controllers/Dashboard/AccountsController.php:24` — `->map(fn (TelegramAccount $account): array => self::payload($account))` — explicit projection.
- `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:198-200` — `'account' => AccountsController::payload($account->fresh('app'))`.
- `src/Laravel/resources/views/dashboard.blade.php:163` — renders `acc.has_session ? 'encrypted' : '-'`.

**But the model is trivially and *accidentally* leachable by any host**: `return $account;` from a controller, `Log::info($account)` (Monolog normalizes via `jsonSerialize()` → `toArray()`), a queue job payload, or an `ApiResource`. Severity: **high as a hardening gap**, zero today. Fix: add `protected $hidden = ['session', 'bot_token'];` to `TelegramAccount` and `$hidden = ['api_hash'];` to `TelegramApp`. Cheap, and it converts a documented convention into an enforced one.

---

## 6. Raw RPC bodies reaching a logger or exception

**CONFIRMED: no raw request or response body is ever passed to a logger.** All wire logging is `strlen()`, method name, or constructor id. During key exchange the body *is* an auth key, and the log sites there carry only `dc` + `key_length` (`AuthKeyFactory.php:272-275`, `:288-291`).

**CONFIRMED: no auth-path exception message embeds a body** — all 18 `AuthKeyFactory` throws and all 6 `TeleframeAuthService` throws use constructor names, counts, or static text (see item 2).

**The only raw-payload-in-exception is** `src/Teleframe/Bus/StreamSchema.php:78` (item 2) — a bus entry, not a wire body.

### SUSPICION — bot token reachable via a host-app HTTP exception (unproven in-repo)

`src/Bot/Services/BotClient.php:27-28` and `:49`:
```php
public string $botToken,
public ?array $proxyConfig = null,
...
$url = self::API_BASEUrl . $this->botToken . '/' . $method;
```
and `:63` folds proxy credentials into a URL:
```php
$proxyUrl = "{$proxyType}://{$auth}{$this->proxyConfig['host']}:{$this->proxyConfig['port']}";
```
Both are public promoted properties with no `__debugInfo`, so a `dd($client)` dumps the token. **`src/Bot/` contains zero logging** (verified: no `logger`/`Log::`/`LoggerInterface` reference anywhere in `src/Bot/`), and the package's own error path is safe — `src/Bot/Services/BotClient.php:85`:
```php
throw new TelegramException("Telegram Bot API [{$errorCode}]: {$description}", (int)$errorCode);
```
— `$description` comes from Telegram's JSON, no token. **The residual risk:** Illuminate/Guzzle connection-failure exceptions carry the full request URL in their message. This codebase logs `$e->getMessage()` in ~30 places elsewhere, so a host that applies the same pattern to a `BotClient` failure would put `…/bot<TOKEN>/sendMessage` and `user:pass@` into its logs. I could not find an in-repo handler that does this — **unproven**. Severity: **medium**, as a latent vector rather than a present defect.

### Verified fine — disk writes of credentials are encrypted

`src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:220-227` parks the session string in a cache entry, and it is **encrypted at rest** with a 15-minute TTL:
```php
Cache::put(
    self::CACHE_PREFIX.$loginId,
    Crypt::encryptString(json_encode($state, JSON_THROW_ON_ERROR)),
    now()->addMinutes(self::CACHE_TTL_MINUTES),
);
```
The parked `$state` (`:87`) holds `session`, `api_hash`, `phone_code_hash` — none of it is returned to the browser; `:96-99` and `:130-134` return only ids and status text. **CONFIRMED FINE.** Severity: none.

Also fine: `src/Laravel/Console/VaultListCommand.php:30,47` prints only `Label/api_id` and `Label/Type/Telegram ID/app_id/dc_id` — no session, token, or hash. `src/Teleframe/Supervisor/ProcessState.php:37-48` — the `--status` JSON exposes only `name/status/pid/restarts/last_exit_code/backoff/next_attempt_at`, **not** `ProcessSpec::$env`. `src/Core/MTProto/Transport/RelayServer.php:139` names the *missing* accept secret but never prints its value. `src/Core/Exceptions/Rpc/AuthKeyException.php` and `RpcErrorException.php` build messages from RPC error strings and hints only.

---

## Redaction helpers

**There is no redaction/masking helper for logs or exceptions.** Two functions matched a name search; neither is a logging control:

`src/Laravel/Http/Controllers/Dashboard/AppsController.php:96-104` — masks `api_hash` for the **JSON API response** only:
```php
private function mask(string $secret): string
{
    $len = strlen($secret);
    if ($len <= 6) {
        return str_repeat('•', $len);
    }

    return substr($secret, 0, 4).str_repeat('•', max(4, $len - 8)).substr($secret, -4);
}
```
Note this still reveals 8 of 32 hex characters of the api_hash (`'1234••••••••••••••••••••••••••••5678'`) — a partial-disclosure weakness in a *different* area (API responses, not logs). Severity: **low, out of audit scope** — flagging for the API-surface audit.

`src/Laravel/Services/RelayActiveAccount.php:221-227` — `sanitizeScope()` is **cache-key hygiene**, stripping control characters so a scope cannot inject key separators. Not redaction. Fine.

Nothing was found to be "used at the log/exception sites" because no such helper exists.

---

## Findings table

| # | Location | Label | Severity |
|---|---|---|---|
| 1 | `src/Laravel/Console/LoginCommand.php:299` | **CONFIRMED** — full session string (base64 auth key) to stdout, unconditional | medium-high |
| 2 | `src/Teleframe/Vault/TelegramAccount.php:56-86` (no `$hidden`) + `TelegramApp.php:46` | **CONFIRMED** missing control — `encrypted` cast decrypts on read; default serialization emits plaintext session/token/api_hash. Latent (all shipped call sites use explicit projections) | **high (hardening)** |
| 3 | `examples/live-login.php:48` | **CONFIRMED** — full session string echoed | medium |
| 4 | `src/Bot/Services/BotClient.php:27-28, 49, 63` | **SUSPICION** — token + proxy creds in public props/URL; `src/Bot/` has zero logging; leak requires a host logging a Guzzle connection error | medium (latent) |
| 5 | `src/Core/MTProto/SessionData.php:15-22` | **CONFIRMED** — no `__debugInfo` on a class with `public string $authKey`; `dd`/`var_dump` prints the key | low (debug-time) |
| 6 | `src/Teleframe/Bus/StreamSchema.php:78` | **SUSPICION** — raw payload concatenated into an exception message; does not reach a log | low |
| 7 | `src/Laravel/Http/Controllers/Dashboard/AppsController.php:96-104` | **CONFIRMED** — `mask()` reveals first 4 + last 4 chars of api_hash (API response, not a log) | low (out of scope) |
| 8 | `src/Laravel/Console/AppCommand.php:175` | **CONFIRMED** — raw RPC result to console (message text = PII, not a credential) | low |
| 9 | ~30 log sites passing `$e->getMessage()` / `$e` | **SUSPICION** — architectural propagation channel; harmless today | low |

**Two one-line fixes close findings 2 and 5**, and one `confirm()` gate closes 1.

## Genuinely fine — do not re-audit

- **Zero `__toString`** in `src/`.
- **All 103 PSR-3 sites** — metadata only; `Client.php:24` documents the contract.
- `AuthKeyFactory.php:272-275, 288-291` — key-exchange path logs `key_length` (int), never the key.
- `EncryptedConnection.php`, `PlainConnection.php`, `FrameCodec.php`, `StreamSocket.php`, `MtprotoServerSession.php`, `ServerDhHandshake.php`, `RelayServer.php`, `VaultMtprotoAnswerer.php` — the entire MTProto wire layer.
- **Proxy credentials** (`StreamSocket.php:272`) build a header that is never logged.
- `TelegramLoginController.php:220-227` — parked login state is `Crypt::encryptString`'d, 15-min TTL, never returned to the browser.
- `AccountsController.php:24`, `dashboard.blade.php:163` — explicit projections / `has_session ? 'encrypted'`.
- `ProcessState.php:37-48` — supervisor `--status` JSON excludes `ProcessSpec::$env`.
- `VaultListCommand.php`, `RelayCommand.php:136`, `TokenVault.php:64/67` (label, not token), `AuthKeyException`/`RpcErrorException`, `ImportedAuthorization::toArray()`, `ExportedAuthorization::toArray()`.
- **All 15 `fwrite` calls in `src/`** target file/socket handles — **zero** STDERR writes.
- `src/Bot/` has **no logging at all**.
