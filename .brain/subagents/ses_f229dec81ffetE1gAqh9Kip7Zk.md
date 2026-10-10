# Subagent report `ses_f229dec81ffetE1gAqh9Kip7Zk`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f229e9d49ffeDTQMD52KXGxvpT`
- title: Audit vault crypto + scopes (@explore subagent)
- started: 2026-09-26T11:03:07Z
- messages: 70
- tokens in/out/reasoning: 101961/16812/13036

---

I now have a complete picture. Here is the audit.

---

# SECURITY AUDIT — Teleframe (read-only)

# AREA A: Vault / backup encryption

There are **three distinct crypto stacks** in this package. They must not be conflated:

| Stack | Cipher | Authenticated? | KDF |
|---|---|---|---|
| **A1** DB vault columns (`session`, `bot_token`, `api_hash`) | Laravel `encrypted` cast → host `config('app.cipher')`, default `aes-256-cbc` | **Encrypt-then-HMAC** (not AEAD, but authenticated) | Host `APP_KEY` directly — **no KDF at all** |
| **A2** `Backup\VaultCrypto` (backup chunks, manifest, bot tokens) | `xchacha20-poly1305` secretstream | **Yes, true AEAD** | Argon2id, 16-byte random salt |
| **A3** `Store\StreamSealer` (tstore large objects) | `xchacha20-poly1305` secretstream | **Yes, true AEAD** | Argon2id via A2's `deriveKey` |

---

### A1 — DB vault columns

**Q1 — Cipher + mode. AEAD or bare encrypt?**

Not AEAD under the framework default, but **authenticated**. `src/Teleframe/Vault/TelegramAccount.php:84-85`:

```php
        'session' => 'encrypted',
        'bot_token' => 'encrypted',
```

`src/Teleframe/Vault/TelegramApp.php:46`:
```php
        'api_hash' => 'encrypted',
```

The cast resolves to Laravel's `Encrypter`. `vendor/laravel/framework/src/Illuminate/Encryption/Encrypter.php:38-43`:
```php
        'aes-128-cbc' => ['size' => 16, 'aead' => false],
        'aes-256-cbc' => ['size' => 32, 'aead' => false],
        'aes-128-gcm' => ['size' => 16, 'aead' => true],
        'aes-256-gcm' => ['size' => 32, 'aead' => true],
```

For a non-AEAD cipher the MAC is a separate HMAC — `Encrypter.php:120-122` and `:230`:
```php
        $mac = self::$supportedCiphers[strtolower($this->cipher)]['aead']
            ? '' // For AEAD-algorithms, the tag / MAC is returned by openssl_encrypt...
            : $this->hash($iv, $value, $this->key);
```
```php
        return hash_hmac('sha256', $iv.$value, $key);
```

**Verdict: NOT malleable.** The HMAC is encrypt-then-MAC over `iv||value` with a distinct key derivation, so a DB-write attacker cannot tamper with the plaintext undetected. The answer to the audit question as posed ("an unauthenticated mode means stored ciphertext is malleable") is **no** — this stack is authenticated, just not AEAD. If the host sets `APP_CIPHER=AES-256-GCM` it becomes genuine AEAD.

**Q2 — Key derivation.**

The key is the host's raw `APP_KEY`, used **directly** as the encryption key. There is **no KDF, no salt, no stretching** in this stack — `EncryptionServiceProvider.php:32`:
```php
            return (new Encrypter($this->parseKey($config), $config['cipher']))
```

Flag assessment: "derived from `hash('sha256', $password)`" — **not what happens.** No `hash('sha256', ...)` of a password, no committed key. The key is `APP_KEY` from env. This is Laravel's standard posture and is **not a package defect** — the package contributes zero key material and hardcodes nothing. `grep 'cipher' src/` returns nothing: the package never configures a cipher of its own, so it inherits the host's. Acceptable.

**Q3 — Nonce/IV.**

`Encrypter.php:106` — fresh `random_bytes` IV per encryption, no reuse:
```php
        $iv = random_bytes(openssl_cipher_iv_length(strtolower($this->cipher)));
```

Storage is explicit and parseable — `Encrypter.php:117-124`:
```php
        $iv = base64_encode($iv);
        $tag = base64_encode($tag ?? '');

        $mac = self::$supportedCiphers[strtolower($this->cipher)]['aead']
            ? '' // For AEAD-algorithms, the tag / MAC is returned by openssl_encrypt...
            : $this->hash($iv, $value, $this->key);

        $json = json_encode(['iv' => $iv, 'value' => $value, 'mac' => $mac, 'tag' => $tag], JSON_UNESCAPED_SLASHES);
```

**Verdict: sound.** No deterministic IV, no counter, no plaintext-hash-derived IV. The IV is stored alongside the ciphertext in the JSON envelope.

**Q4 — MAC verified on read? Constant-time?**

Yes, and it **throws**. `Encrypter.php:172-176`:
```php
        if ($this->shouldValidateMac()) {
            $validMac = $this->validMacForKey($payload, $key);
```
`Encrypter.php:191-193`:
```php
        if ($this->shouldValidateMac() && $validKey === null) {
            throw new DecryptException('The MAC is invalid.');
        }
```
`Encrypter.php:303-307` — **constant-time**:
```php
        return hash_equals(
            $this->hash($payload['iv'], $payload['value'], $key), $payload['mac']
        );
```

No `==` comparison of a MAC anywhere in `src/`. `grep 'hash_equals' src/` returns 11 hits, all correct usage. **Do not re-audit this.**

**Q5 — Does the key/session get logged or serialized into JSON?**

**The key: no.** The `APP_KEY` never enters package code. **The session: a real finding — see CONFIRMED-1 below.**

**Q6 — Backup vault (`src/Teleframe/Backup/`).**

**Cipher: true AEAD.** `src/Teleframe/Backup/VaultCrypto.php:75-83`:
```php
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
        $cipher = sodium_crypto_secretstream_xchacha20poly1305_push(
            $state,
            $plaintext,
            '',
            SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL,
        );

        return $header . $cipher;
```

**Nonce: fresh random per encryption, prepended to the ciphertext.** The 24-byte secretstream header is produced by `init_push` (libsodium generates a random nonce internally) and prepended at line 83. Parse-back at `:98-105`:
```php
        $header = substr($blob, 0, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);

        try {
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
            $result = sodium_crypto_secretstream_xchacha20poly1305_pull(
                $state,
                substr($blob, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES),
            );
```

**KDF: Argon2id, properly salted.** `VaultCrypto.php:32-56`:
```php
    public static function newSalt(): string
    {
        return random_bytes(self::SALT_BYTES);
    }
```
```php
        return sodium_crypto_pwhash(
            self::KEY_BYTES,
            $passphrase,
            $salt,
            SODIUM_CRYPTO_PWHASH_OPSLIMIT_MODERATE,
            SODIUM_CRYPTO_PWHASH_MEMLIMIT_MODERATE,
            SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13,
        );
```
16-byte random salt, 3 passes, 256 MiB memory limit. Salt length is enforced at `:43-47`. This is a **correct, modern KDF** — nothing to flag.

**Tag verified on read, throws (does not `return false`).** `VaultCrypto.php:110-118`:
```php
        if ($result === false) {
            throw new RuntimeException('Decryption failed: corrupted chunk');
        }

        [$plain, $tag] = $result;

        if ($tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
            throw new RuntimeException('Decryption failed: chunk stream is not FINAL');
        }
```
Also `sodium_crypto_pwhash` failures surface as `SodiumException`, rethrown as `RuntimeException` at `:106-108`. **Solid. Do not re-audit.**

**Salt reuse across runs is intentional and safe** — same salt, same key, but a *fresh random secretstream nonce per chunk per call*, so no nonce reuse. `BackupRunner.php:22-28` documents it:
```php
 * Chunk keys are the PLAINTEXT sha256 from Chunker, deliberately not a
 * ciphertext hash: secretstream encryption is non-deterministic (fresh
 * random header per call), so ciphertext addressing would defeat cross-run
 * dedup.
```

**The manifest key is deterministic and channel-derived — see CONFIRMED-2.**

**Backup file on disk: the plaintext SQL dump IS written unencrypted to a spool file.** `DumpWorkspace.php:78-90`:
```php
        $path = tempnam($dir, 'tfbk-');
        if ($path === false) {
            throw new BackupException('cannot create a spool file in: '.$dir);
        }

        $handle = fopen($path, 'w+b');
```
`DatabaseBackupService.php:110-124` — dump to plaintext spool, *then* seal on upload:
```php
            $dumpResult = $this->dumper->dump($target, $workspace);
            $objectName = $dumpResult->objectName();
            ...
            $put = $this->store->put(
                $this->bucket(),
                $objectName,
                $dumpResult->path,
                ObjectManifest::MODE_SEALED,
```
Mitigations: dir `0700` (`DumpWorkspace.php:74`), file `0600` via `tempnam`, spool unlinked on inline/failed runs (`:123-125`). The on-the-wire copy is sealed. Reasonable for a spool, but a full DB dump does sit unencrypted on disk for the duration of a run — see CONFIRMED-3.

**A3 — `Store\StreamSealer` (tstore):** also genuine AEAD XChaCha20-Poly1305 with a fresh header, and it validates the FINAL tag **and** rejects premature FINAL (`StreamSealer.php:146-154`). `get()` also cross-checks wire and plaintext sha256 (`StoreService.php:890-896`). **Solid.**

**A-side "genuinely solid, do not re-audit" list:** Argon2id KDF; secretstream nonce handling; tag-verified-or-throw on every decrypt path; `hash_equals` for every MAC; fresh `random_bytes` IV; no committed key material; no session/key in any PSR-3 log call (grep of `logger->` across `Vault/`, `Backup/`, `RelaySessionResolver` returns only non-secret fields); `Restorer` validates every manifest path before touching the filesystem (`Restorer.php:44-49`); restore writes are `chmod 0600` (`:74`); `PeerTarget::toRow()` emits only a `has_passphrase` bool, never the passphrase (`PeerTarget.php:99-108`); dashboard serializers expose only `has_session` and a masked `api_hash` (`AccountsController.php:60`, `AppsController.php:97-105`).

---

# AREA B: Authorization scopes

### B1 — The guard: class + allow/deny mechanism

**Guard:** `src/Laravel/Services/ReadOnlyVaultDispatch.php`.

**Deny-by-default.** The branch is `ReadOnlyVaultDispatch.php:130-138`:
```php
        if ($this->scope->isReadOnly() && ! $this->isReadOnlyMethod($method)) {
            return [
                '_' => 'rpc_error',
                'error_code' => self::ERROR_CODE,
                'error_message' => self::ERROR_MESSAGE,
            ];
        }

        return ($this->dispatch)($method, $params);
```

`isReadOnlyMethod` is an allow-list, not a block-list — `:141-150`:
```php
    private function isReadOnlyMethod(string $method): bool
    {
        foreach (self::READ_ONLY_PREFIXES as $prefix) {
            if (str_starts_with($method, $prefix)) {
                return true;
            }
        }

        return in_array($method, self::READ_ONLY_METHODS, true);
    }
```

Any method not matching a prefix or an exact name is refused. The list is genuinely conservative — see the in-file honesty note at `:19-20`:
```php
 * The allow-list IS the contract — nothing is a write block-list, so a
 * write/state-changing method can never be smuggled past by omission:
```

Prefixes (`:44-50`) — deliberately narrow, no namespace carrying writes is prefix-whitelisted wholesale:
```php
    private const READ_ONLY_PREFIXES = [
        'updates.',
        'contacts.get',
        'channels.get',
        'photos.get',
        'auth.export',
    ];
```

`photos.get` is safe (only `photos.getUserPhotos` matches; `photos.deletePhotos` / `updateProfilePhoto` / `uploadProfilePhoto` do not). `contacts.get*` is safe (`addContact`, `importContacts`, `block`, `deleteContacts` excluded). `channels.get*` is safe (`createChannel`, `deleteChannel`, `editAdmin`, `leaveChannel` excluded). `auth.export` is safe because `VaultMtprotoAnswerer` answers `auth.*` locally before the dispatch is ever reached (`VaultMtprotoAnswerer.php:315-322`).

**Refusal is an `rpc_error`, not an exception** — the browser client gets a TL error frame, not a dropped connection. Reasonable design.

### B2 — Mutating-family coverage

I enumerated all 823 MTProto methods in `src/Schema/schema/methods-mtproto.json` and checked each mutating family against the allow-list.

| Family | Example mutators present in schema | Covered? |
|---|---|---|
| `messages.*` send/edit/delete/forward | `sendMessage`, `sendMedia`, `editMessage`, `deleteMessages`, `forwardMessages`, `sendReaction`, `saveDraft`, `clearAllDrafts`, `readMessageContents` | **BLOCKED** — none in `READ_ONLY_METHODS` |
| `messages.get*/search` (reads) | `getDialogs`, `getHistory`, `getMessages`, `search` | allowed (intended) |
| `photos.*` | `deletePhotos`, `updateProfilePhoto`, `uploadProfilePhoto` | **BLOCKED** — only `photos.get` prefix exists |
| `stickers.*` | `createStickerSet`, `setStickerSetThumb`, `deleteStickerSet`, `changeSticker` | **BLOCKED** — no prefix, no exact name |
| `upload.*` | `saveFilePart`, `saveBigFilePart`, `getFile`, `reuploadCdnFile` | **BLOCKED** — no prefix. *Note:* the backup vault's own upload loop is therefore refused in a read-only scope, which is correct |
| `contacts.*` | `addContact`, `importContacts`, `block`, `deleteContacts`, `setBlocked` | **BLOCKED** — only `contacts.get`/`search`/`resolve*` allowed |
| `chats.*` | **0 methods in this layer** (folded into `messages.*`) | n/a |
| `chatMembers.*` | **0 methods in this layer** (folded into `channels.*`) | n/a |
| `channels.*` | `createChannel`, `deleteChannel`, `editAdmin`, `editBanned`, `inviteToChannel`, `joinChannel`, `leaveChannel`, `deleteMessages`, `updateUsername` | **BLOCKED** — only `channels.get` prefix |
| `auth.*` | `exportAuthorization`, `dropTempAuthKeys`, `resetAuthorizations`, `logOut`, `signIn` | **BLOCKED** — answerer answers `auth.*` locally at `:315-322`, never reaching dispatch |
| `users.*` | `getUsers`, `getFullUser` (no `updateStatus` in this layer) | reads allowed; `setSecureValueErrors` **BLOCKED** |
| `account.*` | `updateProfile`, `updateUsername`, `updateStatus`, `updateEmojiStatus`, `setPrivacy`, `deleteAccount`, `getTmpPassword`, `resetPassword`, `changePhone`, `saveSecureValue`, `deleteSecureValue`, `registerDevice` | **BLOCKED** — only `get*` + `checkUsername` allowed |
| `phone.*` | all 43 (no `block`/`unblock` in this layer) | **BLOCKED** — no prefix at all |
| `privacy.*` / `draft.*` | **0 methods in this layer** | n/a (`draft.*` folded into `messages.saveDraft`, which is blocked) |
| `help.*` non-get | `editUserInfo`, `saveAppLog`, `setBotUpdatesStatus`, `acceptTermsOfService`, `hidePromoData`, `dismissSuggestion` | **BLOCKED** — verified absent from the list; the in-file note at `:81-85` is accurate and I confirmed all 6 are missing while all 19 `help.get*` are present |

**No mutating family in this layer falls through the allow-list.** The guard's contract holds.

### B3 — Does the guard cover the fuzzy-dispatch path?

**Yes for the relay path, no for the library path.** These are two different things.

The guard sits at the **string-method boundary**, i.e. the correct place. `RelayVaultTerminalFactory.php:169-172`:
```php
            $reply = $this->relay->send(
                new RelayMessage(RelayMessage::OUTBOUND, $method, $params),
                $this->terminal,
            );
```
The `$method` is a plain string handed straight to `ReadOnlyVaultDispatch::__invoke(string $method, array $params)`. So `Methods::__callStatic` (`src/Core/Methods/Methods.php:61`) cannot bypass it — that only constructs a builder; the builder's output still lands on the same string dispatch. Same for `UserAccountScope::call()` and `MTProtoClient::call()`. **A guard checking only named PHP methods would be bypassable here; this one is not.** Genuinely solid.

**But the guard is scoped to exactly one seam — and the raw client is trivially reachable.** See CONFIRMED-4 and CONFIRMED-5.

### B4 — Entry-point coverage and the unscoped-client accessor

**The guard is opt-in AND single-seam.** `RelayVaultTerminalFactory.php:185-187`:
```php
        if ($this->readOnlyScope !== null) {
            $terminal = new ReadOnlyVaultDispatch($inner, $this->readOnlyScope);
        }
```

`ReadOnlyScope.php:60-67` — off unless a frame is open or an operator pins it:
```php
    public function isReadOnly(): bool
    {
        if ($this->resolver !== null && ($this->resolver)()) {
            return true;
        }

        return $this->references > 0;
    }
```

`TeleframeServiceProvider.php:396` binds it with **no resolver**:
```php
        $this->app->singleton(ReadOnlyScope::class, static fn (): ReadOnlyScope => new ReadOnlyScope);
```

So the guard is only ever active when `ScopeTelegramReadOnly` has opened a frame (`ScopeTelegramReadOnly.php:45-47`):
```php
        if ($this->hasUserSession()) {
            $this->scope->begin();
        }
```

**Bot API path is entirely outside the guard.** `BotClient::call()` (`src/Bot/Services/BotClient.php:43`) has no scope check whatsoever, and `BotAccountScope` extends `UserAccountScope` whose `call()` (`:62`) is equally unchecked. There is **no bot-token scope** — the audit's premise of a separate bot-token scope does not exist in this codebase.

**`UserAccountScope` leaks the raw client through a public property.** `src/Core/Services/UserAccountScope.php:28-31`:
```php
    public function __construct(
        public MTProtoClient $mtproto,
        public SessionData $session
    ) {}
```

Anyone who can obtain a scope can call `$scope->mtproto->call('messages.sendMessage', [...])` and completely bypass `ReadOnlyVaultDispatch`. See CONFIRMED-5.

---

# CONFIRMED FINDINGS

### CONFIRMED-1 — Vault models have no `$hidden`; decrypted session/token serialize into any array/JSON response
**Severity: MEDIUM**

`src/Teleframe/Vault/TelegramAccount.php:47-66` declares `$fillable` including `session` and `bot_token`, and `$casts` at `:84-85` mark them `encrypted`, but the class declares **no `$hidden`, no `$visible`, and no `$appends`** anywhere (grep across `src/Teleframe/Vault/*.php` returns nothing). Same for `TelegramApp.php` and its `api_hash`.

The `encrypted` cast means `toArray()` / `toJson()` / `->toArray()` on a model instance returns the **plaintext** session string, bot token, and api_hash. Any code path that serializes the model — a resource, a debug response, a `Model::preventLazyLoading` violation dump, an exception context, a `->load('app')` chain — leaks the full MTProto auth key.

The two shipped dashboard controllers are **safe** because they hand-roll allow-list serializers rather than calling `toArray()`:
- `AccountsController.php:60`: `'has_session' => $account->session !== null && $account->session !== '',`
- `AppsController.php:91`: `'api_hash' => $this->mask($hash),`

So the exposure is latent, not currently exploited in-package — but the model itself offers zero defense. A host application adding a `TelegramAccountResource` gets the auth key in its API response. The fix is three lines: `protected $hidden = ['session', 'bot_token'];` and `protected $hidden = ['api_hash'];`.

Note `credentials()` (`TelegramAccount.php:109-121`) also returns the plaintext session in an array by design — that is legitimate (it feeds the client factory), but it means the plaintext is routinely in application memory.

### CONFIRMED-2 — Telegram backup manifest key is deterministic and derived only from a low-entropy channel access hash
**Severity: MEDIUM**

`src/Teleframe/Backup/TelegramVault.php:366-369`:
```php
    private function manifestKey(): string
    {
        return sodium_crypto_generichash(self::MANIFEST_STREAM_KEY_CONTEXT.$this->channelAccessHash);
    }
```

The manifest is AEAD-sealed with this key instead of the passphrase (`putManifest`, `:208`):
```php
        $sealed = VaultCrypto::encryptChunk($this->manifestKey(), $json);
```

The key is `BLAKE2b-256( "teleframe-backup:vault-manifest:v1:" || access_hash )` — **no salt, no passphrase, no KDF**. A channel `access_hash` is a 64-bit-ish Telegram-assigned value stored in the local `channel_id`/`access_hash` index rows and known to every member of the backup channel. Anyone who can read the manifest (any channel member, since manifests are ordinary channel text messages) and who can guess or obtain the access hash can decrypt the manifest, which contains `salt`, `chunk_hashes`, and **every backed-up file path**.

The code is honest about the weakness in its own docblock (`:360-364`):
```php
     * generic-hash over the access hash, so the sealed manifest key never
     * depends on the user passphrase (putManifest takes none) yet differs
     * per backup channel. The access hash is resolved by channelId() (every
     * caller resolves before sealing/decrypting); access_hash 0 still yields
     * a deterministic key, just a weaker one.
```

**Chunk contents remain protected** — those use the Argon2id passphrase key. The exposure is metadata: file paths, sizes, chunk inventory, and the salt. If any backed-up path is sensitive (e.g. `.../vault/.env` relative paths under a Laravel root), that leaks.

Compounding: `access_hash` of `0` yields a *constant, publicly computable* key from the source code alone. `TelegramVault.php:365` acknowledges this ("just a weaker one") rather than refusing.

### CONFIRMED-3 — Database dump spooled to disk in plaintext before sealing
**Severity: LOW-MEDIUM**

`src/Teleframe/Store/Backup/PostgresDumper.php:155` pipes the child's stdout straight into the spool handle:
```php
        $proc = proc_open($argv, $descriptors, $pipes, $cwd, $env);
```
into `DumpWorkspace.php:83`:
```php
        $handle = fopen($path, 'w+b');
```

The full plaintext `pg_dump`/`mysqldump` output exists on local disk from `dump()` until the sealing upload completes (`DatabaseBackupService.php:110-124`). Mitigations are real but partial: dir `0700` (`:74`), file `0600` (`tempnam` default), unlink on inline/failure (`:123-125`). But `release($keepQueued=true)` (`:160`) **deliberately keeps the plaintext file on disk** for a queued worker, and the queue payload carries the passphrase in cleartext JSON (see CONFIRMED-6). A crash, an OOM kill, or a container restart between dump and unlink leaves a full unencrypted database dump in `sys_get_temp_dir()/teleframe-dumps` with no reaper.

The config comment at `store-backup.php:21` claims credentials are never in "manifests/index rows/**queue payloads**/logs" — the queue-payload half of that claim is contradicted by CONFIRMED-6.

### CONFIRMED-4 — The read-only guard is a no-op in the actual relay process
**Severity: MEDIUM-HIGH (deployment-dependent)**

This is the most consequential Area B finding. The guard is enforced in a **long-running console process**, but the frame that activates it is opened by an **HTTP middleware** in a **different process**.

The frame opener is HTTP-only — `ScopeTelegramReadOnly.php:43-55`:
```php
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->hasUserSession()) {
            $this->scope->begin();
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $this->scope->end();
    }
```
It is bound as a route middleware (`TeleframeServiceProvider.php:626`):
```php
            $router->aliasMiddleware('tg.readonly', ScopeTelegramReadOnly::class);
```

But the guarded dispatch is consumed by the **relay daemon**, not by any HTTP request. `RelayCommand.php:180-185`:
```php
                $vaultFactory = ($this->vaultFactoryResolver)();
                $answerer = new VaultMtprotoAnswerer(
                    $vaultFactory->dispatch(),
                    $rsaKeyValue,
                    $this->logger,
                );
```
and `:87`:
```php
        $this->vaultFactoryResolver = $vaultFactoryResolver ?? static fn (): RelayVaultTerminalFactory => app(RelayVaultTerminalFactory::class);
```

`teleframe:relay` is a standalone `php artisan` process (`RelayCommand.php:61-65`). It resolves `ReadOnlyScope` from the container (`TeleframeServiceProvider.php:396`, no resolver → `isReadOnly()` always `false`). **No HTTP middleware ever runs in that process, so `begin()` is never called, so `isReadOnly()` is permanently false, so `ReadOnlyVaultDispatch` is a permanent pass-through.**

`ReadOnlyScope` is a plain in-process counter with no cross-process state (`ReadOnlyScope.php:32-35`):
```php
    private int $references = 0;

    /** @var (Closure(): bool)|null */
    private readonly ?Closure $resolver;
```

The only way to make the guard actually enforce in the relay is for the operator to rebind `ReadOnlyScope` with an always-true resolver. Grepping for that rebind finds it **only in a test** — `tests/Laravel/Services/ReadOnlyVaultDispatchTest.php:145`:
```php
        $scope = new ReadOnlyScope(static fn (): bool => true);
```

So the shipped default configuration gives: full account control via the relay WebSocket, to any browser client that redeems a ticket. The ticket is the only thing standing between an anonymous socket and full write access. That may well be the intended design (the ticket is minted by an authenticated, tenant-scoped controller), but the code comments repeatedly claim the read-only guard covers the relay dispatch — `RelayVaultTerminalFactory.php:73-76`:
```php
     * @param  ReadOnlyScope|null  $readOnlyScope  when injected, dispatch() is wrapped in
     *                                             ReadOnlyVaultDispatch so a read-only scope (Laravel-user
     *                                             session) refuses state-changing RPCs; null keeps the raw
     *                                             dispatch with zero overhead (standalone default)
```
The "Laravel-user session" that it references does not exist in the relay process. This is a documentation/architecture mismatch that could mislead a reviewer into believing the guard is live.

**Mitigating:** `WebSocketRelayServer.php:188-197` does enforce a one-shot ticket before the upgrade, and `RelayTicketController` is tenant-scoped. So this is not an unauthenticated hole. It is a *documented control that does not fire*.

### CONFIRMED-5 — Public `UserAccountScope::$mtproto` leaks the completely unscoped client
**Severity: MEDIUM**

`src/Core/Services/UserAccountScope.php:28-31`:
```php
    public function __construct(
        public MTProtoClient $mtproto,
        public SessionData $session
    ) {}
```

`UserAccountScope::call()` (`:62-70`) is likewise completely unchecked, and the class is what `TeleframeClient::user()` returns (`TeleframeClient.php:161`):
```php
        return new UserAccountScope($mtproto, $sessionData);
```

`MTProtoClient::call()` (`src/Core/MTProto/Client.php:166`) has no scope parameter at all. So the moment any code holds a `UserAccountScope` — which the relay, the daemon, the backfill worker, the backup vault, and any host app using `Teleframe` all do — it can issue arbitrary RPCs and completely bypass `ReadOnlyVaultDispatch`. The guard protects exactly one call site out of many.

The relay's own construction path demonstrates this: `RelaySessionResolver::defaultClientFactory()` (`:118`) hands the raw scope to `RelayScope` with a `public readonly object $client` (`RelayScope.php:18-20`):
```php
    public function __construct(
        public readonly object $client,
        public readonly int $dcId,
    ) {}
```

`RelayFrameDialBridge::lease()` / `surface()` (`src/Core/MTProto/Transport/RelayFrameDialBridge.php:135`, `:168`) reach the same client and can dial a real `EncryptedConnection` from it — again with no scope check.

### CONFIRMED-6 — Store passphrase serialized in cleartext into the AMQP queue payload
**Severity: MEDIUM**

`src/Teleframe/Store/Queue/UploadJob.php:44-46`:
```php
            'chunk_shas' => $this->chunkShas,
            'passphrase' => $this->passphrase,
        ];
```

`AmqpUploadQueue::enqueue()` (`src/Teleframe/Store/Queue/AmqpUploadQueue.php:52-55`) JSON-encodes that payload and publishes it to a **durable queue**:
```php
    public function enqueue(array $payload): string
    {
        $message = json_encode($payload, JSON_THROW_ON_ERROR);
        $this->publish($message);
```

The backup path wires exactly this: `DatabaseBackupService.php:116-124` calls `put(..., MODE_SEALED, $this->passphrase, ..., $queued)`, which builds the job at `StoreService.php:634`:
```php
            return new UploadJob($this->accountId, $bucket, $name, $mode, $source, $size, passphrase: $passphrase);
```

So the **Argon2id passphrase protecting a full database dump** sits in cleartext JSON on a durable RabbitMQ queue (`QUEUE = 'tstore.upload'`, `AmqpUploadQueue.php:23`). Anyone with broker read access (or a management UI, or a DLQ snapshot) recovers the passphrase and decrypts every backup. It is also durable: an acked-but-retained message, a shovel, or a monitoring agent that dumps the queue exposes it indefinitely.

This directly contradicts the package's own stated runtime posture at `src/Laravel/config/store-backup.php:18-21`:
```php
| Runtime posture: DB credentials are env-at-run ONLY (MYSQL_PWD /
| PGPASSWORD in the forked dump process env — ps-safe) — never argv,
| never config, never manifests/index rows/queue payloads/logs. There is
| deliberately NO TELEFRAME_STORE_BACKUP_PASSWORD key, ever.
```
The DB *connection* credential is indeed handled well (env-at-run, `PostgresDumper.php:49` `PASSWORD_ENV = 'PGPASSWORD'`). But the *encryption* passphrase protecting the dump **is** in a queue payload.

---

# UNPROVEN SUSPICIONS

- **Non-constant-time integrity compares in `StoreService`** (not MACs, so likely benign). `src/Teleframe/Store/StoreService.php:879`, `:890`, `:895` use `!==` on sha256 digests, and `:866` uses `===`:
  ```php
            if (hash('sha256', $wire) !== $chunk['sha256']) {
  ```
  These are content-integrity checks against a value in the *authenticated* manifest, not authentication tags, and the real auth is the secretstream tag. Timing attacks on sha256-of-plaintext are not practical here. I could not prove exploitability; flagging only because a `hash_equals` audit rule would flag them.
- **`AEAD` for the DB vault is host-dependent and I cannot quote the host config.** The package never sets a cipher (`grep -rn "'cipher'" src/` → no hits), so the effective mode is whatever the host's `config('app.cipher')` says. I quoted the framework's supported set; I cannot quote this repo's effective value. If a host sets `AES-256-GCM`, A1 is AEAD; the default is CBC+HMAC.
- **Whether the `InMemoryVault` fake is ever reachable in production.** `src/Teleframe/Backup/InMemoryVault.php:47` stores manifests in the clear:
  ```php
        $this->messages[] = ['id' => $this->nextId(), 'name' => 'TBMANIFEST1:' . $json, 'is_manifest' => true];
  ```
  Docblock calls it a "fake"/"tool". I found no production binding for it, but I did not exhaustively trace every container binding and artisan command.
- **Whether any host-facing `toArray()` path on the vault models exists today.** CONFIRMED-1 establishes that the models are undefended, but I only proved the *capability*, not an in-package call site that triggers it. The two shipped controllers are safe.
- **`scan-credentials.php` gate coverage.** `AGENTS.md` states `php bin/scan-credentials.php` enforces "no committed session strings / .env files". I did not read `bin/scan-credentials.php`, so I cannot confirm it also covers queue payloads or the CONFIRMED-6 pattern.
- **Relay ticket lifetime/entropy.** `RelayTicketBroker` was not read line-by-line; I confirmed the ticket is one-shot and the redeem route is intentionally unauthenticated, but did not audit the broker's own storage TTL or token entropy beyond noting `bin2hex(random_bytes(32))` at `BackupRunner.php:212` is used for the backup lock, not the ticket.
