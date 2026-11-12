READ-ONLY SECURITY AUDIT — teleframe PHP repo at /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agent lanes editing concurrently).

HARD ABSOLUTE RULES (violating any is a critical failure):
- NEVER edit, create, write, append, truncate, move, rename, stage, commit, revert, stash or checkout ANY file. Read-only means read-only.
- NEVER run migrations, NEVER run `php artisan *`, NEVER run `composer install/update`, NEVER run vendor/bin/phpunit.
- NEVER write to any database. NEVER make network requests.
- NEVER read or print `.env` contents or any real credential/session string. You may read config keys and env var NAMES, never values.
- Wrap EVERY command in a timeout: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit code 124 is a NAMED FAILURE you must report, not retry silently.
- Do not touch .git, do not run git checkout/reset/clean. `git status`/`git log`/`git grep` (read-only) are fine.

YOUR SLICE: SECRET LEAKAGE + DESERIALIZATION + TIMING ATTACKS.

A) SECRET LEAKAGE at RUNTIME. The repo already has a credential guard `php bin/scan-credentials.php` that scans the TREE, not runtime output — so runtime leakage is invisible to it and is exactly what we are hunting.
Find every place a Telegram session string (a ~256-char session credential), bot token, `access_hash`, `auth_key`, `TF_VAULT_KEY`, or a vault passphrase could reach:
  - a log line (grep for logger/psr-3 `->log(`, `->error(`, `->warning(`, `->info(`, `->debug(`, `error_log(`, `trigger_error`, `fwrite(STDERR)`, `$this->io->error(`, `->warn(` etc.)
  - an exception message / `RuntimeException("...{$secret}...")` / stack trace
  - a CLI `--verbose` / `-vvv` output path in src/Laravel/Console/
  - a PSR-16 cache KEY (does any raw secret or its prefix go into a cache key string? keys can be dumped)
  - a URL query string or a URL built for an outbound request
  - a filesystem PATH
  - a `var_dump`/`print_r`/`dd`/`dump`/`ray`/`json_encode` of an object holding credentials
  - a log CONTEXT array (a structured log field carrying the secret)
Trace concretely: name the class + method + line where the secret enters, and the sink where it exits. Quote the code for every finding.
Look especially at: src/Teleframe/Vault/, src/Teleframe/BotMap/, src/Teleframe/Backup/, src/Teleframe/Store/, src/Core/MTProto/ (SessionData, AuthKeyFactory, PacketCodec), src/Laravel/Services/TeleframeClient.php, src/Laravel/Console/, src/Teleframe/Passport/, src/Core/Passport/, src/Laravel/Providers/TeleframeServiceProvider.php.

B) DESERIALIZATION / CODE EXEC. Investigate these known sites IN DETAIL and hunt for more:
  - src/Teleframe/Message/FilesystemCache.php:189 `unserialize((string) $this->filesystem->get($path), ['allowed_classes' => false])` — Determine: (1) is `allowed_classes: false` genuinely safe (it yields __PHP_Incomplete_Class, no gadget execution)? (2) Where does `$path` come from — is it built from anything an ATTACKER controls? (3) is the cache file itself attacker-writable (world-writable dir? a shared/tmp path? a path inside a public webroot?) (4) what is the ORIGIN of the data written into it — could a Telegram peer influence the bytes? Read the whole file plus every caller.
  - src/Teleframe/Passport/RedisAtomicCacheStore.php:114 `@unserialize($raw, ['allowed_classes' => false])` — same questions; who can write that Redis key?
  - src/Laravel/Notify/LaravelQueueNotificationQueue.php:196 `unserialize($command, ['allowed_classes' => [QueuedNotifyJob::class]])` — what queue is this, is the payload reachable by an attacker?
  - src/Teleframe/Message/MessageCompiler.php around lines 170-185: `extract($data, EXTR_SKIP); return include $path;` — Determine where `$data` and `$path` come from. Is `$path` a user/Telegram-controlled value (i.e. LOCAL FILE INCLUSION / arbitrary template include)? Is `$data` attacker controlled (variable overwrite / LFI)? Read the ENTIRE file and every caller of the compiler.
  - Also grep for: `eval(`, `create_function(`, `call_user_func(` with a variable, `call_user_func_array`, `preg_replace` with the `/e` modifier, `extract(`, `include`/`require` with a variable path, `assert()` with a string, `$$var` variable variables, `array_map` with a string callback, `ReflectionFunction`/`Closure::fromCallable` on user data, `unserialize` without `allowed_classes`.
  - PHP object injection: any place `json_decode($s)` WITHOUT `JSON_THROW_ON_ERROR`/associative, or that decodes into a class.

C) TIMING ATTACKS. Find any `==`, `===`, `!=`, `!==`, `strpos(...)===0`, `substr(...)===` or `strcmp` comparison applied to a SECRET, a MAC, an HMAC, a password, a token, an auth key, or a hash, where `hash_equals` (or a length-check-then-hash_equals) should be used instead. Include PSR-16 cache/TTL token comparison, relay ticket comparison, vault passphrase comparison, webhook secret comparison, miniapp initData hash comparison, session-string comparison, and backup passphrase/verifier comparison. Note: a leak in an error MESSAGE saying "expected X got Y" for a secret comparison is also a finding.
Already known-good (do NOT re-report, but DO verify you agree): the `hash_equals` uses in src/Core/MTProto/Crypto/*, src/Core/MTProto/Crypto/PacketCodec.php, src/Core/Passport/PassportDecryptor.php, src/Teleframe/Backup/Verifier.php, src/Teleframe/Store/StoreService.php, src/Core/MTProto/Transport/RelayServer.php:174, src/Laravel/Http/Middleware/VerifyMiniAppInitData.php:87, src/Laravel/Http/Controllers/TelegramWebhookController.php:32. If you find one of these is actually WRONG (wrong argument order, wrong variable, compared after a length check that leaks, or bypassable), that IS a finding — say so loudly.

METHOD — REFUTE AGGRESSIVELY. A previous wave verified some things as sound, so this codebase is better than average. For every candidate finding, actively try to REFUTE it before reporting: is the input actually attacker-controlled, or is it operator config / a server-side constant / a value the app itself wrote? Is the sink reachable? Does an earlier guard already block it? DISCARD anything you cannot make concrete with a named attacker-controlled input and an exact path from input to sink. NO generic checklist items. NO "consider adding rate limiting". NO style nits. If a file looks scary but the input is provably operator-supplied config, say so and move on.

RETURN FORMAT: a numbered list of findings. For each: SEVERITY (Critical/High/Medium/Low/Not-a-bug), file:line, the exact QUOTED code, the named ATTACKER-CONTROLLED INPUT, the exact path from that input to the sink, and a CONFIDENCE field plus an explicit REFUTATION ATTEMPT (what you checked that could have killed it and why it survived). Then a section "RULED OUT" listing what you checked and cleared, with a one-line reason each. Be terse. If you find nothing real in a category, say "no real finding" — do not pad.

I'll start by orienting in the repo and confirming read-only posture before diving in.

Let me verify the specific sites named in the slice actually exist before reading them.

Reading the four named sites in full, plus sweeping for the other dangerous-function classes.

Now the other two deserialization sites and the callers of MessageCompiler.

Now the broad dangerous-function sweep and caller analysis in parallel.

Redis EVAL hits are Lua, not PHP `eval` — ruling those out. Now tracing who controls `$name` into `MessageCompiler::compile()`, and sweeping secret comparisons.

`MessageFactory::message()` is the public entry. Let me check whether any Telegram-controlled value reaches the template `$name`, and sweep for secret comparisons that are NOT hash_equals.

`TlParam.php:37` is schema-generator token matching, not a secret. Let me broaden the timing sweep and read the relay ticket broker.

Relay ticket is a cache-key lookup, not a comparison. Let me read it fully and start the runtime-logging leakage sweep.

Grep needs `-e` for the arrow pattern. Redoing the logging sink sweep.

Logging contexts look disciplined. Let me verify the highest-risk ones concretely: proxy credentials in socket connect, and RPC params in connection call.

Checking whether `$proxyEndpoint` embeds proxy credentials (that would be a real leak in every connect log line).

Proxy endpoint carries host:port only, no credentials — ruled out. Now the console verbose path and vault/backup secret handling.

`ExceptionRedactor` looks purpose-built for this. Reading it plus the vault-adding commands.

`LoginCommand` prints the session string — need to confirm it's opt-in. And I must verify the known-good `hash_equals` sites as instructed.

`VerifyMiniAppInitData` verified sound — correct arg order, freshness enforced after. Now the webhook controller, relay server, and the nonce registry behind the Redis store.

Verifying the two attack-surface chains: what controls the template `$name`, and whether any secret reaches a URL or the Doctor config dump.

Strong lead: `DoctorCommand:101` prints `$e->getMessage()` from session parsing. Checking whether `SessionData` embeds the session string in its exceptions.

SessionData exceptions are constant strings — the DoctorCommand lead is refuted. Now the remaining sweeps: debug sinks, length-precheck patterns, and vault crypto errors.

No debug-dump sinks in `src/`. Verifying the `__debugInfo` claim on exception/credential classes — that's the one path where a `var_dump()` of an object would leak.

Checking whether any *other* Eloquent model carries credential columns without `$hidden`.

Three models matched credential tokens without `$hidden`. Checking exactly which columns they hold.

`access_hash` on two store-index models with no `$hidden`. Checking whether these are ever serialized into an API response — that decides report vs. rule-out.

Two last checks: the provider secret comparison at line 1113 (not in the known-good list) and the BotMap signature verify.

Audit complete. I worked strictly read-only (reads, greps, `git status` only — no writes, no `php artisan`, no composer, no DB, no network, all commands `timeout`-wrapped, no exit-124s).

# FINDINGS

## A) SECRET LEAKAGE AT RUNTIME

**1. — Low — `src/Teleframe/Store/Index/Models/TfStoreMedia.php:46` and `TfStoreBucket.php:46`**
```php
'access_hash' => 'int',
```
`access_hash` is a Telegram auth credential (in-scope per the slice) and sits in no `$hidden` array, unlike the vault models which correctly hide theirs:
```php
// src/Teleframe/Vault/TelegramAccount.php:93
protected $hidden = ['session', 'bot_token'];
```
A host app doing `json($media)` / `->toArray()` on these models leaks `access_hash`.
**Attacker-controlled input:** none required — this is a *disclosure-by-serialization* gap, reachable whenever a host returns these models.
**Path:** model attribute → `toArray()`/`toJson()` → HTTP response or log context.
**Refutation attempt:** I grepped every use of `TfStoreMedia`/`TfStoreBucket` in `src/` — they appear **only** in `belongsTo`/`hasMany` relation definitions (`src/Schema/Generated/Models/TfStoreMedia.php:67`) and never in a controller, API resource, or log context. **No in-repo sink exists.** It survives only as a defense-in-depth gap; the sink would be in host code I cannot see. Confidence: Medium that it's a real latent risk, Low that it's currently exploitable.

**2. — Low — `src/Laravel/Services/RelayTicketBroker.php:82-83`**
```php
$this->cache->put(
    self::CACHE_PREFIX.$ticket,
```
The relay ticket is a **bearer credential** (`redeemGrant` grants account access) embedded verbatim in a PSR-16 cache key. Keys are enumerable via `SCAN`/`MONITOR`/keyspace notifications, and the ticket is minted at line 78 as `Str::uuid().'.'.bin2hex(random_bytes(32))` with TTL `max(60, ...)`.
**Refutation attempt:** entropy is strong (122 + 128 bits, `random_bytes`), TTL is short, single-use via atomic GETDEL, and reading the keyspace requires Redis access — a precondition equal to full compromise. The ticket is *designed* to be an opaque opaque handle. Not attacker-triggerable without prior Redis access. Confidence: Low that this is exploitable; it is a genuine key-hygiene nit, reported for completeness only.

**No real finding** for: logging (`StreamSocket` logs host/port/proxy-endpoint only; `$proxyEndpoint = "tcp://{$proxyHost}:{$proxyPort}"` at line 341 carries **no credentials**), `EncryptedConnection::call` (logs method name + byte counts, never `$args`), `--verbose`/`-vvv` (no Verbosity handling anywhere in `src/Laravel/Console/`), URL query strings (`tg://login?token=` is Telegram's own QR deep link, the designed mechanism), or object dumps (no `var_dump`/`print_r`/`dd`/`ray` in `src/`; `DcMigrationException::__debugInfo` at line 52 correctly exposes `hasToken: bool` and not the token).

## B) DESERIALIZATION / CODE EXEC

**No real finding.** All four named sites are sound. Answering your sub-questions concretely:

**`FilesystemCache.php:189` — Not-a-bug.**
1. `allowed_classes => false` **is** genuinely safe: it yields `__PHP_Incomplete_Class`, whose `__wakeup`/`__destruct` are never invoked, so no gadget executes. Belt-and-braces: `set()` at line 67 **refuses** objects outright, so the store can never contain one.
2. `$path` is **not** attacker-controlled in any meaningful sense — the only writer is `MessageCompiler::cacheKey()` (line 168) returning `sha1(...)`, always 40 hex chars. `pathFor()` therefore always produces `<dir>/<40hex>.cache`. `assertKey()` additionally bans `/`, `\`, `..`-reachable chars, and enforces ≤64 chars.
3. Cache dir is `<pkgroot>/bootstrap/cache/telegram-templates`, created `0755` (line 41) — not world-writable, and in a Laravel host the package root is under `vendor/`, not a webroot.
4. Origin is app-written only (`MessageCompiler::compile` line 95 stores a validated plan). A Telegram peer cannot influence the bytes.

**`RedisAtomicCacheStore.php:114` — Not-a-bug, fails closed.** `allowed_classes => false` blocks gadgets; the sole writer is `CacheNonceRegistry::issue()` storing a plain `int` under `sha`-sourced nonce keys. The value is then gated by `is_int($userId) ? $userId : null` (CacheNonceRegistry.php:87), so injected bytes are rejected, not accepted. An attacker able to write the Redis key could forge `i:<victimId>;` directly — but that is total Redis compromise, and this unserialize is not the weak link.

**`LaravelQueueNotificationQueue.php:196` — Not-a-bug.** `allowed_classes => [QueuedNotifyJob::class]` is a strict single-class allow-list. Property injection is closed downstream: `unserialize` bypasses the constructor, so `$payload`/`$deadLetter` can be set arbitrarily, but `NotificationJob::fromArray()` (line 72+) hard-checks `is_string`/`is_array` and validates `$level` against `in_array(..., self::LEVELS, true)`. Precondition is write access to the queue backend (`jobs` table / Redis), i.e. prior compromise. Not a standalone finding.

**`MessageCompiler.php:176-180` — Not-a-bug, no LFI.**
```php
$render = static function (array $data, string $path): mixed {
    extract($data, EXTR_SKIP);
    return include $path;
};
```
`$path` is **not** attacker-controlled: `assertTemplateName()` (line 195) rejects empty, `/`, `\`, and any `..` prefix — traversal is structurally impossible, and templates live in an operator-owned directory. `extract(..., EXTR_SKIP)` correctly refuses to overwrite the two closure parameters `$data`/`$path`, which is exactly the right guard. I traced every caller (`MessageFactory::resolve/__invoke/media`, `NotificationSender::plan`, `StageMiddleware::send`) — `$name` is always an operator-registered literal or a lookup key into an operator-defined map (`$set->errorFor()`, `$set->promptFor()`), never raw Telegram input.

**Dangerous-function sweep: clean.** No PHP `eval()` (all `eval` hits are Redis Lua `->eval()` on connection objects — `RelayTicketBroker`, `BackupRunner`, `RedisAtomicCacheStore`), no `create_function`, no `assert(string)`, no `/e` modifier, no `call_user_func`/`_array`, no `$$var`, no `Closure::fromCallable` on user data. All 3 `unserialize` sites use `allowed_classes`.

## C) TIMING ATTACKS

**No real finding.** I agree with all eight known-good sites and verified each rather than assuming:

- `VerifyMiniAppInitData.php:87` — correct `hash_equals($calculatedHash, $hash)` order (known-first), and the `auth_date` freshness gate (line 108) is correctly placed *after* the MAC check. Sound.
- `TelegramWebhookController.php:32` — correct order; the `!empty()` guard correctly skips when unconfigured.
- `RelayServer.php:174` — `acceptToken()` returns exactly `AUTH_TOKEN_BYTES` (64) hex chars, so operands are fixed-length; the check happens before any header parse or upstream proxying. Sound.
- `SessionFingerprint.php:77` — `hash_equals` with an explicit `'' `rejection **before** the call, correctly closing the `hash_equals('','')` edge case.
- `AuthKeyFactory`, `PacketCodec`, `ServerDhHandshake`, `PassportDecryptor`, `Verifier`, `StoreService`, `ManifestMac` — all correct-order `hash_equals`.

Additionally sound and *not* on your list: `BotMapController.php:71` (HMAC + correct order, no secret in error text), `CallbackData.php:99`, `WarmLedger.php:96/121`, `TeleframeServiceProvider.php:1113` (compares two operator config values; the thrown `RuntimeException` deliberately interpolates **neither** secret). No `strlen(...) !== strlen(...)` precheck precedes any `hash_equals` (the only `strlen`-precheck hits are a phone-number validator and a migration comment).

# RULED OUT

| Candidate | Why it died |
|---|---|
| `DoctorCommand.php:101` prints `$e->getMessage()` from session parsing | `SessionData` throws only the constant strings `'Invalid base64 session string.'` / `'Malformed session string format.'` (lines 49, 54) — no interpolation, so the session string cannot ride out. |
| `DaemonCommand.php:152` prints `session_string` | It prints the literal placeholder `env('TELEGRAM_SESSION_123456')` inside example config text. No real value. |
| `LoginCommand.php:309-310` prints the full session string | Gated behind explicit `--show-session` opt-in (line 307); the default table truncates to `substr(...,0,24).'...'.substr(...,-12)`. Documented deliberate export. |
| `StreamSocket` proxy logging | `$proxyEndpoint` is `tcp://host:port` — no username/password. `socks5Tunnel`/`httpTunnel` do not log. |
| `EncryptedConnection` RPC logging | Logs `method`, `count`, `bytes`, `ms`, `phase` — never `$args` or payloads. |
| Redis `->eval()` calls flagged as `eval()` | All are `$connection->eval(LUA_SCRIPT, ...)` — server-side Lua, not PHP eval. |
| `TlParam.php:37` `===` on `$token` | Schema-generator TL token matching, not a secret. |
| `UpdateIngestor.php:424` `strncmp` | Path-prefix match, not a credential. |
| `TfAccount::$session_ref` unhidden | `session_ref` is an opaque vault *reference*, explicitly never a session string (docblock lines 17-18). |
| Unserialization DoS in `FilesystemCache` | Requires write access to a 0755 app-owned dir under `vendor/`. |

**Bottom line:** the only two items I could not fully dismiss are defense-in-depth gaps (unhidden `access_hash` on internal store-index models; relay ticket used as a cache key), and neither has an attacker-reachable path I could name inside this repository. The four named deserialization sites and the entire timing surface hold up under refutation.
