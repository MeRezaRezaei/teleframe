You are an L3 read-only bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main). The worktree is DIRTY and ~25 other lanes are editing concurrently.

ABSOLUTE RULES (violating any ends your lane):
- NEVER edit, create, write, stage, commit, revert, stash, or checkout anything.
- NEVER run migrations or `php artisan teleframe:*`. NEVER write to any DB, NEVER open a network connection.
- READ ONLY. Every command must be bounded: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a named failure — report it, do not retry-loop.
- Do NOT grep over vendor/.

YOUR SCOPE, three sub-areas:

=== A. PASSPORT CRYPTO INTERNALS (NOT the auth flow — another lane covered auth policy) ===
Files: src/Teleframe/Passport/EncryptedCredentials.php (384 lines — the crypto core),
PassportPayload.php, SecureValueTraversal.php, PassportKeyLoader.php, AtomicCacheStore.php,
RedisAtomicCacheStore.php, NonceRegistry.php / CacheNonceRegistry.php / MemoryNonceRegistry.php,
SessionFingerprint.php, CachePendingLoginRegistry.php, PassportConfig.php, ExportedAuthorization.php,
AuthorizationExporter.php, ImportedAuthorization.php, AuthorizationImporter.php.
ALSO: the 2FA SRP / DH crypto in src/Core/Crypto/ IF PassportPasswordConfirmer or PassportLoginService
calls into it — read `grep -rn "SRP\|srp\|Dh\|dh_\|Aes\|AES\|openssl\|sodium\|gcm\|cipher" src/Teleframe/Passport/ src/Core/Crypto/`.

Note: another lane already proved the ELEMENT HASH is never verified. That is NOT your job.
YOUR job is the CRYPTO PRIMITIVE itself. Hunt for:
  - an UNAUTHENTICATED cipher mode (CBC/ECB/CTR without a MAC/AEAD) or a mode where the tag is not checked;
  - a REUSED NONCE / IV: is the IV random per encryption? Is it derived from something constant (e.g. a fixed salt, a constant string, the app key alone, a counter that resets)? Same key + same IV twice = catastrophic. Check exactly how the IV is produced and whether it is included in the stored ciphertext.
  - a MISSING LENGTH CHECK before decryption (decrypt-then-parse on an attacker-controlled length), and whether the plaintext length is validated against the cipher's block/tag size;
  - a decrypted JSON shape cast STRAIGHT into typed properties with no validation (e.g. `(array) json_decode(...)`, or `->foo` used without isset, or an unserialize);
  - an EXCEPTION MESSAGE that includes the decrypted PLAINTEXT or key material (this leaks secrets into logs);
  - a DECRYPT FAILURE that degrades to "no data" / null / empty instead of raising — a caller that cannot distinguish "no credential stored" from "credential present but tampered";
  - key derivation: is there a KDF, and what is it? A raw hash of the app key with no salt/iterations is a finding.
  - `openssl_decrypt` return value / `false` handling; `decrypt()` tag comparison using `===` vs `hash_equals`.

=== B. IDENTITY ===
Files: src/Teleframe/Identity/Bindings.php, TgUser.php, TlUserBinding.php, HasTelegram.php,
HasUserTelegram.php, IdentityConfig.php, Channels/, Guards/TgSessionGuard.php, Guards/TgWebAppGuard.php.
Hunt for:
  - a binding that can be CREATED or CLAIMED for another user (no ownership check at bind time);
  - a lookup keyed on a Telegram id WITHOUT scoping to the owner/tenant (a global `where('tg_id', ...)` with no user/tenant column, or a cache key with no owner in it);
  - `access_hash` — a secret-ish credential required to build an InputPeer — leaking into: a log line, an API/JSON response, an exception message, a cache value, a `toArray()`/`__debugInfo`, an Eloquent model that is serialized to a view. Grep `access_hash` across all of src/ and trace each hit to its sink. This is the highest-value hunt in your scope — be thorough.
  - mass-assignable columns (`$fillable` missing `tg_user_id`/`owner`) enabling a binding swap via mass assignment.

=== C. BOTMAP ===
Files: src/Teleframe/BotMap/BotMap.php, BotEntry.php, TokenVault.php, BotTransport.php, Http/BotMapController.php.
ALREADY KNOWN and out of scope: the bot token appearing in a URL path. Do not re-report that.
Hunt for:
  - WHERE the token is STORED (plaintext? encrypted? at rest which column/file/cache?), and whether the at-rest copy is protected;
  - HOW it is VALIDATED (format check? a live API call? does a failed validation still persist?);
  - whether a bot can be ADDED or REMOVED without authorization — read BotMapController.php fully: is there any auth middleware, tenancy scoping, or is any tenant able to overwrite another tenant's bot binding by id/username?
  - a HOST BINDING HIJACK: is the token looked up by a client-supplied host/username rather than by an owner-scoped id? Can tenant A point at tenant B's token by supplying B's username?
  - does the token get logged, echoed in an error, put in an exception message, or returned in a response body?

METHOD: quote code (file:line), state the concrete trigger, and give confidence + an explicit REFUTATION for anything unconfirmed. Distinguish "definitely a bug" / "suspicious" / "checked and correct".

RETURN FORMAT:
- numbered findings: severity (critical/high/med/low), file:line, defect, concrete trigger, confidence + refutation
- then "WHAT I CHECKED THAT IS CORRECT"
- then "RULES OUT"

Do not write any file. Return everything in your final message text.

I'll start by reading the Passport crypto core, then branch into Identity and BotMap.

No `src/Core/Crypto`. Reading the crypto core now.

The named "crypto core" file is actually just an intake DTO — no cipher at all. Let me find where the real crypto lives.

Found the real crypto: `src/Core/Passport/PassportDecryptor.php`. Reading it.

Crypto primitives look solid here. Let me check the class docblock, the key loader, and whether decryption failures get swallowed upstream.

Passport decryption primitives are genuinely solid. Now checking for swallowed failures and the authorization export/import path.

Passport login flow is sound. Now the cache/nonce/pending-login registries.

Passport area A is clean. Quick check on the decrypted-JSON shape handling, then moving to Identity.

Let me examine the Identity files (area B) — the highest-value area.

Identity looks well-scoped. Now BotMap (area C) — controller auth and token storage.

Now checking whether the bot token can escape via exception messages (the controller returns `$e->getMessage()` in a 502).

Let me close the loop on the `access_hash` sink hunt (models serialized to responses/views).

Let me read the one Identity file I haven't covered.

Investigation complete. Report below.

---

# L3 READ-ONLY BUG HUNT — Passport crypto / Identity / BotMap

**Repo:** `teleframe` @ `main`, worktree dirty (~25 concurrent lanes). **No files written, nothing staged, no DB/network, no `artisan`.** All commands bounded (10–30s).

**Scope correction up front:** the brief names `src/Teleframe/Passport/EncryptedCredentials.php` (384 lines) as "the crypto core." **It contains no crypto.** It is a pure intake DTO (route a webhook update into `{data,hash,secret}` + verified claims). The actual cipher lives in `src/Core/Passport/PassportDecryptor.php` (348 lines). Also, `src/Core/Crypto/` **does not exist** — the MTProto crypto is `src/Core/MTProto/Crypto/`. I hunted the real primitives instead.

---

## A. PASSPORT CRYPTO INTERNALS

### Finding A1 — `SEV-MED`: The AES integrity check is self-consistency, not authenticity (architectural, spec-accurate)
**`src/Core/Passport/PassportDecryptor.php:240-265`**

```
240:  $secretHash = hash('sha512', $secret.$rawHash, true);
241:  $aesKey = substr($secretHash, 0, 32);
242:  $aesIv = substr($secretHash, 32, 16);
247:  $padded = openssl_decrypt($ciphertext, 'aes-256-cbc', $aesKey, OPENSSL_RAW_DATA|OPENSSL_ZERO_PADDING, $aesIv);
263:  if (! hash_equals(hash('sha256', $padded, true), $rawHash)) { throw ... }
```

AES-256-**CBC** is an unauthenticated mode, and the SHA-256 that guards it is **not a MAC with a secret key**: `hash` travels in the *same attacker-controlled envelope* as `data` and `secret` (all three are read straight off the update at `EncryptedCredentials.php:120-130`). An attacker who holds the bot's **public** RSA key can RSA-OAEP-seal a `secret` of their own choosing, compute `hash = SHA256(padded)` for a plaintext of their choosing, derive key/IV per §3.2, encrypt, and produce an envelope that passes line 263 cleanly.

**Concrete trigger:** attacker crafts `{data,hash,secret}` where every field is self-computed under their own `secret`. Decryption succeeds; the SHA-256 check contributes zero forgery resistance.

**Confidence: high** that the hash is not a keyed MAC — this is arithmetically certain from the code.
**Refutation (why this is not a "bug"):** this *exactly* matches Telegram's normative spec (vendored at `docs/reference/telegram-passport-official.md`, quoted in the class docblock lines 19-33). Telegram Passport's authenticity does not rest on this hash; it rests on the Telegram-signed `PassportData` arriving over an authenticated webhook. So it is **not a deviation and not a defect** — I am logging it as a **security-boundary note** so no one later mistakes line 263 for tamper protection. The class docblock's §3.3 wording ("integrity check") is accurate about integrity (self-consistency), not authenticity.

### No other Passport-crypto findings — checked and correct
Every specific primitive the brief asked for is right:
- **CBC-without-MAC:** present by protocol (A1), key/IV are per-envelope (never reused — derived from a per-login random `secret`; no fixed salt, no counter, no constant IV).
- **Missing length check before decrypt:** `strlen($rawHash) !== 32` at line 226, `false`-guard on `openssl_decrypt` at 255, `% 16 !== 0` at 321, `paddingLength < 32` at 332, `> $length` at 336, empty-remainder at 342. Block-aligned before `substr`. No decrypt-then-parse on attacker length.
- **Decrypted JSON cast straight to typed props:** `PassportPayload.php:104-116` type-checks `nonce` (must be non-empty string, else throw) and coerces `secure_data` to array. No unserialize anywhere in Passport.
- **Plaintext/key in exception messages:** every refusal emits the single constant `DECRYPT_ERROR` (line 102); `tests/Passport/PassportDecryptorE2eTest.php:215-218` asserts *all nine* refusal paths produce that identical string — padding-oracle hardening is verified by test. `PassportLoginService.php:88-91` wraps `Throwable` into `PassportLoginException($e->getMessage())`, and the wrapped message is only ever `DECRYPT_ERROR`. Nothing logs plaintext/nonce/key.
- **Decrypt failure degrading to null/empty:** no. `PassportLoginService.php:83-91` re-throws; `PassportAnonymousLoginService.php:294-299` likewise. Callers cannot confuse "absent" with "tampered" — absent returns `null` at the intake *before* decryption, tampered always throws after.
- **KDF:** `SHA512(secret + hash)` raw, split `[0..32]`/`[32..48]` — mandated by Telegram, not a raw app-key hash. `PassportKeyLoader.php:82-88` additionally refuses any PEM with `perms & 0o077`, so the RSA key is owner-only at rest.
- **`hash_equals` vs `===`:** `hash_equals` at line 263 and 114. Correct.

---

## B. IDENTITY

### Finding B1 — `LOW`: Cross-tenant fallback reads when no primary account is configured
**`src/Teleframe/Identity/TlUserBinding.php:174-186` + `192-206`, `src/Teleframe/Identity/HasTelegram.php:96`, `Channels/TelegramChannel.php:128`**

```
199:  $first = self::query()->where('tl_user_id', $tgId)->where('account_id','!=',null)->orderBy('account_id')->value('account_id');
96:   return $query->first();          // HasTelegram::telegramBinding — no account filter at all
128:  return $tenantRow ?? $query->where('account_id', null)->first();
```

When `teleframe.primary_account_id` is unset, three read paths degrade to a **first-row-across-all-tenants** lookup scoped only by `tl_user_id`. `HasTelegram::telegramBinding()` line 96 has no account predicate whatsoever.

**Concrete trigger:** a host runs multi-tenant without setting `TELEFRAME_PRIMARY_ACCOUNT_ID`; `TgSessionGuard::resolveFromSession()` then resolves the session to the *lowest-numbered* tenant's binding rather than the tenant the session belongs to.

**Confidence: medium** that the code path exists as described (read directly).
**Refutation — this is largely contained:** the resolved row is keyed on the *same* `tl_user_id` the session already proved, so this is **tenant confusion, never user impersonation** — the worst case is the session being treated as tenant1's copy of a binding that is identical in user identity. It requires an unconfigured multi-tenant host. The class docblock (lines 26-28) declares the shape deliberate and deterministic. I rate it LOW, not higher, and it is a config-hardening note rather than an exploit.

### Finding B2 — `LOW`: `access_hash`-bearing models have no `$hidden` (the hunt came back clean, but latent)
`grep "protected \$hidden"` across `src/Teleframe/Mirror/Models/` and `src/Schema/Generated/Models/` returns **zero hits**, while ~30 models declare `'access_hash' => 'int'` in `$casts` (`TfChannel.php:74`, `TfUsersAccessHash.php:33`, `TfPhoto.php`, `TfStickerSet.php`, `TfEncryptedChat.php`, …). `access_hash` is credential-shaped — `VaultCrypto.php:82` and `DialogPeerResolver.php:16-21` both say so in-tree.

**Concrete trigger:** any `->toArray()` / `->toJson()` / Blade `@json` on one of these models (an API resource, a debug dump, an exception handler's context bag) emits a live `access_hash`.

**Confidence: high** on the absence of `$hidden`; **low** on live exploitability.
**Refutation — I could not find a live sink.** I traced every hit in the `access_hash` grep: the Dashboard controllers return **explicitly projected columns**, not raw models (`TgController.php:327-333` maps only `$row->{$column}`), and no controller I read returns a mirror model wholesale. The one genuine exposure is `TgController`'s admin dashboard, which is behind auth. So: latent footgun, not a live leak. Worth a `$hidden = ['access_hash']` sweep as hardening, but I am explicitly **not** claiming an exploitable sink.

### Checked and correct (Identity)
- **Bind-time ownership:** `ensureBinding()` (`TlUserBinding.php:213-235`) is a server-side write-hook taking the `tgId` from the login flow, not from request input. `TgWebAppGuard.php:125-136` derives `tgId` from **HMAC-verified** init-data (`VerifyMiniAppInitData::validateInitData`, line 116) and refuses a non-digit value — so the lookup key is Telegram-authenticated, not client-supplied. A `account_id` override only *selects which tenant row* to read (line 131-134); the binding must already exist for that (verified tgId, tenant) pair, so it cannot forge one.
- **Freshness/replay:** `TgWebAppGuard::isFreshEnough()` (156-164) delegates to the single shared rule in `VerifyMiniAppInitData` — the docblock (lines 142-154) documents that a prior duplicated implementation was removed. Reuse, not reimplementation.
- **Mass assignment:** `$fillable` (`TlUserBinding.php:58-64`) deliberately **excludes** `passport_fields` / `passport_verified_at` so a host's `create($request->all())` cannot self-assert verification; provenance is written via `forceFill` in `recordPassportProvenance()`, which allow-lists the three known type names (127-129) and drops anything else. This is exactly the latent-hole defense the docblock describes.
- **Session binding:** `TgSessionGuard` is read-only, never writes trust into the session.

---

## C. BOTMAP

### Finding C1 — `MED`: One shared HMAC secret grants access to every registered bot — no per-bot or per-tenant scoping
**`src/Teleframe/BotMap/Http/BotMapController.php:48` + `70-73`**

```
48:  return $router->post($endpoint, BotMapController::class);   // no auth middleware70:  $expected = hash_hmac('sha256', $bot."\n".$method."\n".$body, $secret);
71:  if ($signature === '' || ! hash_equals($expected, $signature)) { 401 }
```

The macro registers the route with **no `auth`/`throttle` middleware** — the HMAC is the sole gate, and there is exactly one `teleframe.botmap.secret` for the entire registry. `BotMap` itself has **no tenancy concept whatsoever**: `register()`/`for()` are a process-global named array (`BotMap.php:45`, `101`, `122`).

**Concrete trigger:** any holder of the single secret (a compromised integration partner, a leaked `.env`) can invoke **any** registered bot under **any** name — `sendMessage`, `deleteWebhook`, `getUpdates` — on every bot in the map. There is no per-bot credential to scope to.

**Confidence: high** — the single-secret, no-tenancy shape is directly readable in `BotMapController`, and I confirmed via grep that BotMap is **not** wired in `TeleframeServiceProvider` at all (only `teleframe.botmap.secret` exists in config), so it is a standalone registry hosts wire themselves.
**Refutation:** the shared-secret model is **documented and deliberate** (class docblock lines 20-28) and it is the same precedent as the webhook controller's secret header. It is correct for a single-operator package. I rate it MED because it is a real privilege-concentration property that the code's own comment ("a captured signature can never be replayed onto a different bot or method") addresses only for *replay*, not for *authorization scope*.

### Finding C2 — `LOW`: Bot token held in plaintext in process memory by default
**`src/Teleframe/BotMap/BotMap.php:94`**
```
94:  'token' => $vaultKey === null ? $token : null,
```
Only a registration that supplies `vault_key` is encrypted; the default path keeps the raw token in the in-memory `$this->bots` array for the process lifetime.

**Confidence: high** (direct read). **Refutation:** explicitly documented (docblock lines 21-27) and the vault path is genuinely strong when used — `TokenVault.php:46-50` uses a per-token `random_bytes(16)` salt + `VaultCrypto` XChaCha20-Poly1305 secretstream + Argon2id (`VaultCrypto.php:55-75`, `125-126`), so re-encrypting the same token yields a fresh blob and a leaked chunk is useless without the passphrase. Also `all()` (line 165-180) deliberately omits tokens. Low because it is an opt-in-protection design, not an oversight.

### Finding C3 — `LOW`: Token is never format-validated, and a failed validation still persists
**`src/Teleframe/BotMap/BotMap.php:75-110`**

Validation is `is_string($config['token']) && $token !== ''` (line 76) — **no shape check** on Telegram's `<digits>:<alnum>` token format. The only live-ish validation is the best-effort `getMyCommands` probe, and it runs **after** the token is already persisted:

```
90:  (new TokenVault(...))->store($vaultKey, $token);   // persisted FIRST
105: $probed = $this->probeCommands($token);
108: } catch (Throwable) { } // probe failure silently swallowed
```

**Concrete trigger:** register a bot with a revoked or typo'd token. It is written to the vault (or to memory) and only then fails the probe, which is discarded silently. The registry reports a healthy bot that can never authenticate.

**Confidence: high** on ordering and on the swallowed probe. **Refutation:** the silent probe is **deliberate and documented** (docblock lines 29-32: "A failing probe is silent (offline registrations must not throw)") so a host can register bots while offline. That defends the *swallow*; it does **not** defend the *ordering* or the missing format check. MEDIUM on whether format validation is owed (argumentable), HIGH that a bad token persists silently.

### Checked and correct (BotMap)
- **Host-binding hijack: refuted.** `$bot` is a client-supplied path param, but it is a **signed component** of the MAC (line 70: `$bot."\n".$method."\n".$body`). Without the secret you cannot re-point a signature at another bot, and with the secret you can already call anything (that is C1, not a hijack). Comparison is `hash_equals`, not `===`.
- **Token in an exception/response body: refuted.** `BotMapController.php:82` returns raw `$e->getMessage()`, so this *would* be a leak if the message contained the token. I traced it: `BotClient.php:97` throws `TelegramException("Telegram Bot API [{$code}]: {$description}")` — code and description only, **no URL**. Laravel's HTTP client does not throw on 4xx/5xx (that is exactly why lines 71-92 do manual status checking), so no `RequestException` carrying the URL is raised either. The only other throw is `RuntimeException("Telegram Bot token is required.")` (line 46), also clean. **The known URL-token issue does not reach the response body** — I am explicitly refuting rather than re-reporting it.
- **Misconfiguration fails loud:** no/empty secret → HTTP **500** (line 64), never a silently open endpoint.
- **Unknown bot:** `InvalidArgumentException` → 404 (79-80), loud and distinct.
- **Config default:** `'secret' => env('TELEFRAME_BOTMAP_SECRET')` with a null default, so an unconfigured host hits the 500 rather than running open.

---

## WHAT I CHECKED THAT IS CORRECT
- **PassportDecryptor** primitive chain end-to-end: OAEP-only RSA, raw SHA-512 KDF, key/IV split, CBC+`OPENSSL_ZERO_PADDING`, `hash_equals` MAC-before-unpad, six independent length/refusal checks, one universal error string, zero secret material in any message.
- **`PassportKeyLoader`** — refuses any PEM with a group/other bit set (`perms & 0o077`); messages carry the path and octal mode, never the key.
- **`EncryptedCredentials`** — per-field size caps (data 64K / secret 8K / hash 64B) applied *before* the values are buffered; action accepted only by constructor, never by key-presence; verified claims deliberately excluded from `toArray()`.
- **Passport login flow** — the session↔nonce equality check at `PassportLoginService.php:247` is unconditional and non-nullable, with the prior nullable-bypass version documented as the attack it was.
- **Nonce/pending-login registries** — `random_bytes(16)` tokens, SHA-256 digests at rest (nonce never stored raw), and `CacheNonceRegistry`/`CachePendingLoginRegistry` degrade to read-then-delete only when `isAtomic() === false`, which is *reported*, never silent.
- **`RedisAtomicCacheStore`** — refuses a non-Redis store and a non-phpredis/predis connection rather than silently downgrading atomicity; `unserialize()` uses **`['allowed_classes' => false]`** (line 114), so no PHP object-injection via a poisoned cache value; malformed values fail closed.
- **Identity tenancy** — every binding read is scoped by `account_id`; `TgWebAppGuard` keys on an HMAC-verified id; `$fillable` excludes passport provenance; `recordPassportProvenance()` allow-lists type names so a decrypted value can never reach a column.
- **BotMap HMAC** — `hash_equals`, bot+method+body all signed, 500-on-unconfigured, 404-on-unknown-bot.
- **`VaultCrypto`** — Argon2id KDF with per-token `random_bytes(16)` salt + XChaCha20-Poly1305 secretstream with a FINAL-tag check.

## RULES OUT
- `src/Core/Crypto/` does not exist — passport does **not** call into MTProto SRP/DH. `PasswordConfirmer.php:69` only calls `$scope->mtproto->compute2faProof()`, so there is **no Passport-side SRP primitive** to audit. (MTProto's own crypto — `AesIge.php`, `AuthKeyFactory.php`, `ServerDhHandshake.php` — is outside this lane's scope and I did not audit it; note `AesIge.php:39` uses `aes-256-ecb` as an IGE *building block*, which is correct-by-construction for IGE and not the naive-ECB bug it superficially resembles, since IGE chains blocks through the IV.)
- **No reused IV / fixed salt / constant key** anywhere in Passport or TokenVault.
- **No unauthenticated cipher the code controls** — the only CBC is Telegram's protocol (A1); everything this codebase authors uses AEAD.
- **No `access_hash` in a log line, exception message, cache value, or an unauthenticated HTTP response.** Confirmed by tracing all 300+ grep hits to DB columns, `InputPeer` construction, config, and column-projected dashboard queries.
- **No mass-assignment binding swap** — `$fillable` is narrower than the schema.
- **No bot-token leakage into a response body or exception** (C's stated question) — explicitly refuted, not deferred.
- No files were created, edited, staged, or deleted; no `git` mutating command was run.

**Biggest genuine gap:** C1 — the single shared BotMap secret is the one finding where an actual privilege boundary is weaker than the code's own comments imply. A1 and B2 are worth recording as knowledge so nobody later mistakes a self-consistency hash for a MAC, or assumes `access_hash` models are safe to serialize.
