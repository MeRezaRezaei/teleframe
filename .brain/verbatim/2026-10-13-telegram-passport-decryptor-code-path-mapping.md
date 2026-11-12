READ-ONLY research task in the PHP repo at /home/me/Documents/projects/teleframe. Do NOT modify any file. Do NOT run the test suite. Do NOT read .env. Do NOT contact Telegram. Every bash command must be prefixed with `timeout -k 5 30`.

GOAL: map the exact production code path that decrypts a real Telegram `message.passport_data.credentials` value, so I can write a live-gate test that feeds a REAL captured credential through the REAL decryptor.

PART A — find the decryptor and its entry point.
1. Locate the classes that decrypt `EncryptedCredentials` / `SecureData` / `SecureFile` from Telegram's Passport wire format. Likely under `src/Teleframe/Passport/` (e.g. `SecureValueTraversal.php`, `EncryptedCredentials.php`, `PassportCredentialsVerifier.php`, `FieldIdentityResolver.php`) and possibly `src/Teleframe/BotMap/`. Give exact namespaces, class names, file:line.
2. For the class that actually performs the AES-IGE / AES-CBC decryption of a Telegram `EncryptedPassportElement` (or the `SecureData`/`SecureDataEncrypted`/`SecurePlainPhone` variants), give the FULL public method signature with parameter names, types and defaults, in order, plus file:line. I need to call it correctly.
3. Report exactly how the decryption key material is supplied: is it an `auth.authorization` private key, a public key, a bot token, or a credential secret from env? Name the env variable or config key the key material comes from, and which class reads it (file:line). Look especially at `PassportKeyLoader.php`.
4. Report the EXACT shape of the input it expects: is it a Telegram constructor name string (e.g. `'encryptedPassportElement'`), a JSON string, a base64 blob, or a decoded TL array? Show a concrete existing example of the input from a test fixture or docblock, with file:line.

PART B — existing offline evidence I can build on.
5. Read `tests/Passport/PassportDecryptorE2eTest.php`, `tests/Passport/EncryptedCredentialsTest.php`, `tests/Passport/SecureValueTraversalTest.php`, `tests/Passport/SpecCredentialFactory.php` and `tests/Passport/PassportWireLoginTest.php`. For each: what exactly does it prove today, and does it use REAL Telegram bytes or synthetic/fabricated ones? I need to know precisely what is already proven so my live gate only adds what is genuinely missing. Cite file:line for the key assertions.
6. Is there anywhere in `tests/` a fixture of a REAL captured Telegram passport payload (base64/hex blob committed to the repo)? If yes give the path and how it is loaded. If no, say NO explicitly — that matters, because it means the offline decrypt test is synthetic.
7. Read `src/Teleframe/Passport/PassportLoginService.php` and `src/Teleframe/Passport/PassportProfileFetcher.php` for the production entry point that receives `message.passport_data` from Telegram and hands it to the decryptor. Give the exact public signatures (file:line) of the entry method(s) and the ordered call chain down to the AES routine.

PART C — where does a live run get the credential from?
8. Search for the "read-only token vault" concept: `src/Laravel/Services/ReadOnlyVaultDispatch.php` — read it fully and report what it refuses and why, with file:line. I need to know whether a live gate that calls an `auth.*` token-minting method through that dispatch is refused, and what the refusal message is.
9. Report whether there is any code path today that would let a LIVE test obtain a real passport credential for a test account without a human driving a Telegram app. If the answer is no, say NO plainly.

DELIVERABLE: a single dense markdown report with exact signatures and `file:line` citations, plus an explicit yes/no for each numbered question. No prose padding. Do not propose fixes; I need the facts so my test code compiles first try.

I'll start by setting the goal, then map the code.

# Telegram Passport decrypt path — production code map (READ-ONLY)

Repo: `/home/me/Documents/projects/teleframe`. Nothing modified, no suite run, no `.env` read, no network.

---

## PART A — the decryptor and its entry point

### A1. Which classes exist, and which one actually decrypts

| Role | FQCN | File |
|---|---|---|
| **The AES/RSA decryptor (the only one)** | `MeRezaRezaei\Teleframe\Core\Passport\PassportDecryptor` | `src/Core/Passport/PassportDecryptor.php` |
| Intake DTO (3 base64 strings + §6 claims) | `MeRezaRezaei\Teleframe\Passport\EncryptedCredentials` | `src/Teleframe/Passport/EncryptedCredentials.php:81` |
| Consumer-level integrity re-assertion | `MeRezaRezaei\Teleframe\Passport\PassportCredentialsVerifier` | `src/Teleframe/Passport/PassportCredentialsVerifier.php` |
| `values:Vector<SecureValue>` walker (**never decrypts**) | `MeRezaRezaei\Teleframe\Passport\SecureValueTraversal` | `src/Teleframe/Passport/SecureValueTraversal.php:93` |
| Key materialization (path → PEM) | `MeRezaRezaei\Teleframe\Passport\PassportKeyLoader` | `src/Teleframe/Passport/PassportKeyLoader.php:29` |
| Orchestrator / production entry | `MeRezaRezaei\Teleframe\Passport\PassportLoginService` | `src/Teleframe/Passport/PassportLoginService.php:29` |
| Decrypted-blob DTO | `MeRezaRezaei\Teleframe\Passport\PassportPayload` | `src/Teleframe/Passport/PassportPayload.php` |
| Claim-based identity seam | `MeRezaRezaei\Teleframe\Passport\FieldIdentityResolver` (`resolve()` at `:105`) | `src/Teleframe/Passport/FieldIdentityResolver.php:85` |

**NO** passport code in `src/Teleframe/BotMap/`. **NO** separate `EncryptedCredentials`/`SecureFile` decryptor elsewhere — `src/Core/Passport/PassportDecryptor.php` is the single AES routine.

### A2. FULL public signatures of the class that performs the AES — `PassportDecryptor`

All methods are **`static`**, all parameters are **required and non-defaulted**, order is exactly as written.

```php
namespace MeRezaRezaei\Teleframe\Core\Passport;

// src/Core/Passport/PassportDecryptor.php:121-126  — the ENVELOPE (what a real
// message.passport_data.credentials feeds). All three envelope fields are base64.
public static function decryptCredentials(
    string $encryptedData,    // base64 of AES-CBC `data`
    string $encryptedSecret,  // base64 of RSA-OAEP-sealed `secret`
    string $privateKeyPem,    // RSA private key, PEM string
    string $hash              // base64 of SHA-256 over the PADDED plaintext
): array                     // array<string,mixed> — the decrypted Credentials JSON

// src/Core/Passport/PassportDecryptor.php:163-168 — §4 nested SecureData.data.
// ALL FOUR ARGUMENTS RAW bytes (NOT base64).
public static function decryptDataCredentials(
    string $ciphertext,      // raw SecureData.data bytes
    string $dataHash,        // raw 32-byte data_hash
    string $encryptedSecret, // raw RSA-OAEP-sealed secret
    string $privateKeyPem
): string                   // decrypted JSON, undecoded

// src/Core/Passport/PassportDecryptor.php:186-191 — §4 SecureFile, over DOWNLOADED bytes. All RAW.
public static function decryptFileCredentials(
    string $fileContent,
    string $fileHash,        // raw 32-byte file_hash
    string $encryptedSecret,
    string $privateKeyPem
): string                   // decrypted file bytes
```

**⚠ Positional-order trap:** `decryptCredentials` order is **data, secret, pem, hash** — *not* the JSON field order (`data, hash, secret`). `PassportLoginService.php:205-210` is the reference call.

Private shared body: `decryptAesPayload(string $ciphertext, string $rawHash, string $encryptedSecret, string $privateKeyPem): string` at `:220-225`. Constants: `DECRYPT_ERROR = 'Failed to decrypt Passport credentials.'` (`:102`), `PADDING_MIN = 32` (`:105`), `PADDING_MAX = 255` (`:108`).

Algorithm (`:230-267`): `openssl_private_decrypt(..., OPENSSL_PKCS1_OAEP_PADDING)` → `hash('sha512', $secret.$rawHash, true)` → key `[0,32]`, iv `[32,16]` → `openssl_decrypt('aes-256-cbc', OPENSSL_RAW_DATA|OPENSSL_ZERO_PADDING)` → `hash_equals(hash('sha256',$padded,true), $rawHash)` at `:263` → `stripPadding()` at `:317`.

Exceptions: `RuntimeException`. One **distinct** message escapes the uniform one — `'Invalid base64 passport payload.'` (`:131`) when strict base64 fails; everything else is `DECRYPT_ERROR`.

### A3. How key material is supplied

**RSA private key, PEM, read from a FILE PATH.** Not a bot token. Not an `auth.*` key. Not an env-held secret value.

| Fact | Citation |
|---|---|
| Env var | `TELEFRAME_PASSPORT_PRIVATE_KEY` → `src/Laravel/config/passport.php:31` (`'private_key_path'`) |
| Config key | `teleframe.passport.private_key_path` |
| Read by | `PassportKeyLoader::loadFromDisk()` — `src/Teleframe/Passport/PassportKeyLoader.php:70-98` |
| Public API | `PassportKeyLoader::__construct(string $path, ?\Closure $stat = null)` at `:39-42`; `key(): string` at `:56`; `path(): string` at `:45` |
| Container binding | `teleclient.passport.keys` = `PassportSupport::KEY_LOADER_KEY`, wired at `src/Laravel/PassportServiceProvider.php:114-117` |
| Consumed at | `PassportLoginService.php:200` and `:208` via `$this->keys->key()` |

**Hard gates in `PassportKeyLoader` that a live gate must satisfy:**
- File must exist / `stat()` readable → else `PassportLoginException('PassportKeyLoader: private key PEM missing at <path>')` (`:77`).
- **Permission bits must be owner-only**: `(mode & 0o077) !== 0` → refuse, `:83-88`. So `chmod 600` on the PEM is mandatory.
- Non-empty readable PEM → else `:92-95`.
- The `$stat` closure (`:41`) is a test seam; omit it in production.

**The public key half** (what you hand Telegram so it can encrypt to you) is `teleframe.passport.public_key` / `TELEFRAME_PASSPORT_PUBLIC_KEY` (`src/Laravel/config/passport.php:133`), read by `PassportConfig::publicKey()` (`src/Teleframe/Passport/PassportConfig.php:370`) and passed to `AuthorizationFormService::request(int $botId, string $scope, string $publicKey)` (`src/Teleframe/Passport/AuthorizationFormService.php:55`) / `accept(...)` (`:93`).

**For a live gate you do not need `PassportKeyLoader` at all** — you can `file_get_contents()` the PEM and pass the string directly, since `decryptCredentials()` takes a `string $privateKeyPem`. That bypasses the permission gate, which is legitimate for a test but means the gate does **not** prove `PassportKeyLoader` works.

### A4. Exact input shape — YES/NO answer

- **Is it a constructor-name string?** NO.
- **Is it a JSON string?** NO.
- **Is it a base64 blob?** Partly — the *envelope* path takes three **separate** base64 strings.
- **Is it a decoded TL array?** NO. The decryptor never sees a TL array; `EncryptedCredentials` translates the array into three strings first.

**Shape:** four separate `string` arguments, no arrays, no objects, no constructor name. A real `message.passport_data.credentials` must be unpacked first:

```php
$creds = EncryptedCredentials::fromUpdate($update);        // ?self, null if absent
$json  = PassportDecryptor::decryptCredentials(
    $creds->data, $creds->secret, $pem, $creds->hash       // all base64 strings
); // ['secure_data'=>[…], 'nonce'=>'…']
```

Decrypted output must contain a non-empty `nonce` or `PassportPayload` refuses (`src/Teleframe/Passport/PassportPayload.php:107-113`).

**Concrete existing examples of the input:**

1. **Test fixture — Bot API shape** (the exact array shape you'll have from a webhook): `tests/Passport/EncryptedCredentialsTest.php:21-40`
```php
EncryptedCredentials::fromUpdate([
    'update_id' => 1,
    'message' => [
        'from' => ['id' => 42],
        'passport_data' => [
            'credentials' => [
                'data'   => 'dGhlLWRhdGE=',      // = "the-data"
                'hash'   => 'dGhlLWhhc2g=',      // = "the-hash"
                'secret' => 'dGhlLXNlY3JldA==',  // = "the-secret"
            ],
        ],
    ],
]);
```
2. **Docblock with named arguments:** `docs/usage/passport.md:161-189` (`encryptedData:`, `encryptedSecret:`, `privateKeyPem:`, `hash:`).
3. **MTProto root shape:** `tests/Passport/EncryptedCredentialsTest.php:43-56`; real typed action shape built from generated DTOs in `tests/Passport/MtprotoPassportClaimsTest.php` (imports at `:21-31`).

**Encoding split that a live gate must respect:** envelope (`decryptCredentials`) = base64; nested MTProto (`decryptDataCredentials` / `decryptFileCredentials`) = **raw bytes both ways**. A base64 string handed to the nested routines is refused by the 32-byte hash length check (`src/Core/Passport/PassportDecryptor.php:226`) / `decodeBase64Hash` (`:286`).

---

## PART B — existing offline evidence

### B5. Per-file: what is proven, and are the bytes real?

| File | Proves | Bytes |
|---|---|---|
| **`tests/Passport/PassportDecryptorE2eTest.php`** (236 L) | Real round-trip through the real decryptor on a **spec-transcribed** fixture. Key assertions: exact payload returns `assertSame` (`:55`); UTF-8 + nested `secure_data` survives (`:76`); envelope really carries Telegram padding, not bare JSON — `strlen($padded) % 16 === 0` and `substr($padded, ord($padded[0])) === $json` (`:88-93`); tampered 1-bit hash throws (`:102-123`); non-32-byte hash refused (`:125`); bad base64 data/secret throws (`:138`,`:153`); wrong private key throws (`:168`); **every** refusal carries the identical `DECRYPT_ERROR` string (`:186-221`, assert at `:218`). | **SYNTHETIC.** `setUp()` (`:32-35`) builds `new SpecCredentialFactory` → a fresh `openssl_pkey_new` RSA-2048 per test. |
| **`tests/Passport/EncryptedCredentialsTest.php`** (292 L) | Intake/routing only, **no crypto**. Bot API `message.passport_data.credentials` extraction (`:21`, asserts `:37-40`); MTProto root shape (`:43`); null on no credentials (`:58`); quiet on empty fields (`:76`); loud `fromArray` (`:86`,`:94`); `toArray` round-trip (`:112`); constructor-less `messageAction…` refused (`:140`,`:168`); `values`-less credential action still recognised but claimless (`:193`); foreign action refused (`:217`); all documented coordinates recognised (`:287`). | **SYNTHETIC — trivially.** `'data'=>'dGhlLWRhdGE='` = the ASCII bytes `the-data`. Not decryptable material. |
| **`tests/Passport/SecureValueTraversalTest.php`** (650 L) | Traversal **completeness and polarity**, explicitly *not* decryption. Generated DTOs yield the same claims as the wire spelling (`:52`, `:109`); every §7 branch visited — `['data','front_side','selfie','translation','files']` (`:141`, assert `:169-172`), `secureDataCount()===1`, `fileCount()===5` (`:173-174`); absent branch not visited (`:180`); nested `SecureData` reached but **never** an identity channel (`:195`); `plain_data` on a document type refused (`:231`); unnamed type = refusal not wildcard (`:375`); disagreement ⇒ no claim (`:292`); domain-case/trailing-dot normalisation (`:473`); appended leaf can neither choose nor deny identity (`:545`). | **SYNTHETIC.** Ciphertext fields are literal strings `'cipher'` / `'secret'` (`:185`, `:206`). |
| **`tests/Passport/SpecCredentialFactory.php`** (303 L) | Not a test — the shared **spec-faithful envelope builder**. Per-run RSA keypair (`:55-77`), never commits a key. `seal()` (`:110`) / `sealPadded()` (`:130`) / `sealDataCredentials()` (`:149`) / `sealFileCredentials()` (`:172`) / `pad()` (`:195`, asserts divisibility `:203`) / `credentialsHash()` = SHA-256 over **padded plaintext** (`:266`) / `sealSecret()` = RSA-OAEP (`:272`) / `encrypt()` = AES-256-CBC + `OPENSSL_ZERO_PADDING` (`:288`). | **SYNTHETIC BY CONSTRUCTION.** Its own docblock (`:11-19`) states the prior fixtures "pinned the bug". |
| **`tests/Passport/PassportWireLoginTest.php`** (283 L) | A **different** chain: `auth.importAuthorization`, not passport decryption. Configured module turns an authorization into a bound login (`:39`; asserts `tgUserId===4242` `:54`, methods `['auth.importAuthorization']` `:59`); official constructor id `a57a7dad` + exact params (`:62`, asserts `:71-75`); `PASSWORD_REQUIRED` routed to the 2FA confirmer and retried exactly once (`:82`, assert `:97`); unrouteable2FA ⇒ named `PasswordRequiredException` (`:104`, `:123`, `:132`); **unconfigured module dispatches nothing** (`:147`, assert `:171`); non-2FA refusal rethrown with typed `previous` (`:185`). | **SYNTHETIC** (`MemoryPassportWire`, `RecordingConfirmer`). Touches **zero** passport crypto. |

**Bonus (the per-step proofs you are implicitly building on):** `tests/Passport/PassportSpecConformanceTest.php` (509 L) has 20 tests pinning each spec step individually — RSA-OAEP-only (`:47`, PKCS#1v1.5 refused `:72`), `SHA512(secret+hash)` slicing (`:98`), **hash over the AES input, not the ciphertext** (`:138`, `:163`, `:181`), PKCS#7-shaped ciphertext refused (`:211`), padding 32/255 round-trip (`:260`), bad padding byte refused (`:303`, `:334`), `decryptDataCredentials` round-trip (`:386`, refusals `:416`/`:433`), `decryptFileCredentials` refusals (`:450`, `:467`). Also `tests/Core/PassportDecryptorTest.php:24` (55 L) re-runs the envelope at the engine's floor, same factory.

**Net: what is already proven** = the algorithm is correct *against a faithful transcription of the spec*, on *synthetic* material. **What is NOT proven anywhere** = that the algorithm accepts bytes Telegram actually emits.

### B6. Is a REAL captured Telegram passport payload committed anywhere in `tests/`?

# **NO.**

Evidence:
- Grep for base64 literals ≥80 chars across `tests/` and `docs/` returns exactly one file — `tests/Core/Wire/AuthKeyFactoryOfflineTest.php` — which is MTProto **auth-key** material, entirely unrelated to passport.
- Same for hex blobs ≥80 chars: only that same file.
- Every `credentials` literal in `tests/Passport/*.php` is a placeholder: `'d'`, `'h'`, `'s'`, `'x'`, `'y'`, `'z'`, `'raw-secret'`, `'raw-bytes'`, `'nor this $$$'`, `'dGhlLWRhdGE='` — see `tests/Passport/EncryptedCredentialsTest.php:31,49,79,97-100,117,123,152,173,200,223,259,266,271,278`, `tests/Passport/MtprotoPassportClaimsTest.php:176,203,490`, `tests/Passport/SecureValueTraversalTest.php:185`.
- `docs/reference/telegram-passport-official.md` contains **no** captured payload either (it is the vendored normative text).

**Conclusion: the offline decrypt test is 100% synthetic. Your live gate is adding the only real-bytes evidence in the repo.**

### B7. Production entry point + ordered call chain

`PassportProfileFetcher` is **NOT** the passport-data intake — it is `help.getPassportConfig#c661ad08` (country/language profile only, `src/Teleframe/Passport/PassportProfileFetcher.php:38-42`). It never touches credentials.

**Entry signatures:**

```php
// src/Teleframe/Passport/PassportLoginService.php:114
public function handleUpdate(array $update, ?int $sessionUserId = null): ?LoginResult

// src/Teleframe/Passport/PassportLoginService.php:79  — non-nullable on purpose
public function login(array $update, int $sessionUserId): LoginResult

// src/Teleframe/Passport/PassportLoginService.php:144
public function issueNonce(int $userId): string

// src/Teleframe/Passport/PassportLoginService.php:150
public function service(): self
```

Facade accessor `teleclient.passport.service` (`src/Teleframe/Passport/PassportSupport.php:36`); container binding registered in `src/Laravel/PassportServiceProvider.php`.

**Ordered chain (all in `PassportLoginService::chain()` at `:167`):**

```
handleUpdate($update, $sessionUserId)            :114
 └─ EncryptedCredentials::updateCarriesCredentials($update)   :123 → null if none
 └─ null-session ⇒ LOUD refuse :127-133
 └─ login($update, $sessionUserId)                            :135 └─ chain()                                               :167
        (a) config->enabled() else throw                      :170
        (b) EncryptedCredentials::fromUpdate($update)         :176 → null ⇒ throw
            └─ sentValuesAction()  [message.action | :260
                 messageService.action | message_service.action | action]
        (c0) PassportCredentialsVerifier::assertCredentialsEnvelope($creds, $keys->key())   :200
             └─ RSA-OAEP decrypt → SHA512(secret+rawHash) → AES-256-CBC → hash_equals   :171-182
        (c)  PassportDecryptor::decryptCredentials( :205-210   ◄── THE AES ROUTINE
                 $credentials->data,
                 $credentials->secret,
                 $this->keys->key(), // PassportKeyLoader::key() → :56
                 $credentials->hash,
             )
             └─ decryptAesPayload()                          :220
                  ├─ openssl_private_decrypt OAEP            :231
                  ├─ SHA512(secret+rawHash) → key/iv          :240-242
                  ├─ openssl_decrypt aes-256-cbc ZERO_PADDING:247
                  ├─ hash_equals(sha256($padded), $rawHash)  :263
                  └─ stripPadding()  [32..255, ord(p[0])]    :317
        (d)  new PassportPayload($decrypted, $creds->claims) :219  (nonce required, :110)
        (e)  (new PassportValueValidator)->validate($payload, $config->allowedTypes())  :222
        (f)  $nonces->consume($payload->nonce())  else throw  :227
        (g)  $sessionUserId !== $consumedUserId ⇒ throw      :266 $identity->resolve($payload, $consumedUserId)   :272
        (h)  optional PasswordConfirmer                       :282-299
        (i)  SenderUserId::resolve($update) ⇒ tgId > 0        :305 / :450
        (j)  $writer->bind(...) + recordProvenance()          :313 / :320
        (k)  $onLogin($user)                                  :327
        (l)  return new LoginResult(...)                      :331
```

**For a live gate that only wants the decrypt,** stop after (c): `EncryptedCredentials::fromUpdate()` → `PassportCredentialsVerifier::assertCredentialsEnvelope()` → `PassportDecryptor::decryptCredentials()`. Steps (a)–(k) require a live Eloquent `users` row, an issued nonce, and a bound session.

---

## PART C — where a live run gets the credential

### C8. `ReadOnlyVaultDispatch` — what it refuses and why

`src/Laravel/Services/ReadOnlyVaultDispatch.php` (216 L).

```php
public const ERROR_CODE    = 400;                    // :52
public const ERROR_MESSAGE = 'READONLY_SCOPE_FORBIDDEN';  // :54

// :144-151
public function __construct(
    callable $dispatch,
    private readonly ReadOnlyScope $scope,
    private readonly ?RelayReadOnlyGrants $grants = null,
    private readonly bool $enforce = true,
)

// :168-179
public function __invoke(string $method, array $params, ?array $grant = null): array
```

**Refusal mechanics** — `:170-176`: it does **not** throw. It returns a synthetic RPC error array **without ever calling the wrapped dispatch**:
```php
['_'] => 'rpc_error', 'error_code' => 400, 'error_message' => 'READONLY_SCOPE_FORBIDDEN'
```

**Arming** — `mustRefuse()` at `:189-200`: read-only if `scope->isReadOnly()` (`:191`) **OR**, when a registry is wired and `$enforce`, `$grants->isReadOnly($grant)` (`:199`). Deny-by-default: an undeterminable grant is read-only. With **no** registry, historical scope-only behaviour is preserved (`:195`); `$enforce = false` is the documented opt-out (`:148`).

**The allow-list IS the contract** — `isReadOnlyMethod()` at `:202-215`. Prefix-allowed namespaces (`:57-62`): `updates.`, `contacts.get`, `channels.get`, `photos.get`. Exact-name reads (`:82-130`), including `help.getPassportConfig` at `:119`.

**`auth.*` — the direct answer to your question:**

> **YES, a live gate calling any `auth.*` token-minting method through `ReadOnlyVaultDispatch` IS refused**, whenever the scope or the connection grant is read-only.

- `auth.*` is **never** prefix-whitelisted (`:64-71`). `AUTH_WRITE_METHODS` at `:72-75` names the two transfer primitives explicitly — **`auth.exportLoginToken`** and **`auth.exportAuthorization`** — as latent account-takeover primitives, and `isReadOnlyMethod()` returns `false` for them first thing (`:204-206`).
- `READ_ONLY_METHODS` (`:82-130`) contains **no `auth.*` entry at all**. So *every* `auth.*` — `auth.exportLoginToken`, `auth.exportAuthorization`, `auth.importAuthorization`, `auth.importLoginToken`, `auth.logOut`, `auth.cancelCode` — is refused under a read-only scope. (`:27-30` documents this.)
- Refusal message, verbatim: **`READONLY_SCOPE_FORBIDDEN`**, error code `400`, in `['_'=>'rpc_error', 'error_code'=>400, 'error_message'=>'READONLY_SCOPE_FORBIDDEN']`.
- The namespace rationale for the `help.`/contacts discipline: `:19-30` and the `help.*` comment at `:106-110`.

**Important for your gate:** this dispatch is only one door. `VaultMtprotoAnswerer` (`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`) **answers every `auth.*` locally and in-memory, never on the wire** — table at `:404-407` (`auth.exportLoginToken`, `auth.importLoginToken`, `auth.importAuthorization`, `auth.exportAuthorization`), with any other `auth.*` falling through to a Bool answer at `:420-424`. It fabricates `auth.authorization` TL bytes at `:551-560`. So a token minted through that path is a **fake self**, never a transferable real session.

### C9. Can a live test obtain a REAL passport credential without a human driving a Telegram app?

# **NO.**

Facts, not inference:

1. **No schema method requests passport credentials.** Grepping the whole method catalogue for any passport identifier yields exactly **three** hits:
   - `help.getPassportConfig` (MTProto) — returns a country/language profile only; it carries no user data and no encrypted credentials.
   - `help.PassportConfig` — the same thing, as a type.
   - `setPassportDataErrors` (Bot API) — a **writer**: it reports validation errors back, it cannot request or retrieve anything.
2. **Telegram's Passport flow is user-initiated by construction.** The host encrypts `{nonce, hash}` into a URL payload, Telegram's app renders it, the **user** approves, and only then does Telegram push `message.passport_data` (Bot API) or `messageActionSecureValuesSentMe` (MTProto) inbound. There is no server-side pull.
3. **The package's own surfaces cannot synthesise one.** `AuthorizationFormService` (`:55`, `:93`) sends `public_key`/`value_hashes` **out** and receives `authorization`/`value_hashes` back. `PassportProfileFetcher::fetch()` (`:38`) gets a config profile. `teleframe:passport` (`src/Laravel/Console/PassportCommand.php:54-59`) offers only `status`, `nonce`, `flush`, `import` — `import` runs `auth.importAuthorization`, which imports a **login authorization**, not passport credentials.
4. **The relay/vault path cannot help either** — see C8: `auth.*` is refused by `ReadOnlyVaultDispatch` and faked by `VaultMtprotoAnswerer`.

**Consequence for your gate:** a real credential can only enter the process as an **externally supplied captured payload** (a human completes the flow, you capture `message.passport_data.credentials` verbatim, and the gate feeds those three base64 strings in). Your gate is a **replay-of-captured-bytes** gate, not an acquire-from-Telegram gate. That is achievable and is the only route — but the nonce inside the real blob will be a spent one, so if you route through `PassportLoginService::login()` you must expect step (f) `$nonces->consume()` to throw `'unknown or expired passport nonce: the response cannot be replayed'` (`src/Teleframe/Passport/PassportLoginService.php:229-231`). Calling `PassportDecryptor::decryptCredentials()` directly sidesteps that entirely, which is presumably why you want the decryptor specifically.

---

## Quick compile-reference (exact strings for your test)

```php
use MeRezaRezaei\Teleframe\Core\Passport\PassportDecryptor;
use MeRezaRezaei\Teleframe\Passport\EncryptedCredentials;
use MeRezaRezaei\Teleframe\Passport\PassportCredentialsVerifier;

// A: from a real webhook update array
$creds = EncryptedCredentials::fromUpdate($update);       // ?EncryptedCredentials
$creds->data; $creds->hash; $creds->secret;               // readonly non-empty base64 strings
$creds->claims; // PassportVerifiedClaims

// B: from a captured {data,hash,secret} array
$creds = EncryptedCredentials::fromArray(['data'=>…,'hash'=>…,'secret'=>…]); // throws on malformed

// C: envelope decrypt — base64 everywhere
$json = PassportDecryptor::decryptCredentials(
    $creds->data, $creds->secret, $pem, $creds->hash
); // array, must contain 'nonce'

// D: optional independent integrity re-assertion, same args
PassportCredentialsVerifier::assertCredentialsEnvelope($creds, $pem);   // void, throws RuntimeException

// E: nested §4 — RAW bytes everywhere, NO base64_decode
$plain = PassportDecryptor::decryptDataCredentials(
    $rawSecureDataBytes, $raw32ByteDataHash, $rawRsaSealedSecret, $pem
);
$bytes = PassportDecryptor::decryptFileCredentials(
    $downloadedCiphertextBytes, $raw32ByteFileHash, $rawRsaSealedSecret, $pem
);

// F: key loader (needs chmod 600 on the PEM path)
$loader = new PassportKeyLoader($path);        // 2nd arg ?\Closure $stat = null
$pem2 = $loader->key();                       // PassportLoginException on perms/missing
```

<goal_continuation>
<progress_budget>
turns_remaining: 9007199254740990
tokens_remaining: 9007199254610785
cost_remaining_usd: 9007199254740991.00
elapsed_seconds: 273
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>
