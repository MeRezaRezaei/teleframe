# Plan — Telegram Passport login for Laravel users (OO, PHP/Laravel)

> **Date:** 2026-09-24 · **Status:** DESIGN (Cycle 13, deliverable area 4)
> **Provenance:** verbatim `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:65-66`
> (*"next is telegram passport it must be able to let laravel users login using it when one
> configures them"*); mission contract `docs/verbatim-goals.md`.
> **Parallel spec:** `docs/superpowers/specs/2026-09-24-passport-login-gap-analysis.md`
> (gaps G1–G6 — this plan derives from its gap IDs; implementation starts only after the user's
> decision on its §7 asks).
> **Arbiters:** `2026-09-24-notification-core-design.md` + `2026-09-24-backup-store-remainder-design.md`
> + `2026-09-24-bot-app-framework-design.md` — facade/compose-not-own, OWN-provider+OWN-config
> (the LOCKED `TeleframeServiceProvider.php`/`config/teleframe.php` are never touched), schedule
> seam, plain-PHP core, wave structuring.
> **Rides (shipped, NOT rebuilt):** `Core/Passport/PassportDecryptor` (the ONLY existing passport
> surface — consumed unchanged), `Identity/` bindings + guards, `TeleframeAuthService` login
> precedent + SRP chain, `Core/MTProto/Crypto/PasswordCalculator`, the webhook/update intake.

## 0. The problem, restated in this repo's terms

A Laravel host already owns everything passport login needs except the **login surface itself**:
`PassportDecryptor` decrypts the bot-received encrypted credentials given the bot's RSA private
key; `TlUserBinding`/`Bindings::bindLaravelUser` already record the durable per-Laravel-user
tg binding; `TeleframeAuthService::check2faPassword` already productized the SRP chain
(`account.getPassword` → `compute2faProof` → `auth.checkPassword`); the webhook/update intake
already delivers `message.passport_data`. What the verbatim adds: **when the host configures it,
a Telegram user's passport response logs that user into the Laravel app** — decrypt the webhook
credentials, verify the host-issued nonce (ties the Telegram response to the web session), resolve
the Laravel user, ensure the binding row, and **ride the host's auth** (Cycle-8b: *"the PACKAGE
never stops users — it rides the app's universal Laravel auth middleware"*). Unconfigured, the
whole module is **inert** (constructible, zero behavior change — the Notify NullLogger posture).

## 1. Namespace ruling + the OO shape

**RULING (namespace):** `MeRezaRezaei\Teleframe\Passport\` → `src/Teleframe/Passport/`
(PSR-4 root `MeRezaRezaei\Teleframe\` → `src/Teleframe/`, `composer.json:61-68`).
**VERIFIED FREE**: `grep 'MeRezaRezaei\\Teleframe\\Passport' src/ tests/ bin/` → 0 hits; no
`src/Teleframe/Passport/` directory exists. Candidates ruled out:

- `Core\Passport\` — **taken** by the shipped decryption helper (`MeRezaRezaei\Teleframe\Core\
  Passport\PassportDecryptor`), and `Core` is the wire/engine layer. The login surface is a
  **consumer module** (`Teleframe/`), it composes the Core helper — never squats on it.
- `Identity\Passport` / extending `Identity\` — Identity OWNS bindings/guards/Q7 tenancy; the
  new module is the orchestrator ABOVE that layer (decrypt → verify → bind → host-auth). Folding
  it into Identity would fork the binding layer's single-responsibility.
- `Auth\` / `Login\` / `TeleframeAuth` — `Laravel\Services\TeleframeAuthService` already owns the
  MTProto login flows (phone/QR/bot); Laravel's `Illuminate\Auth` owns guards/sessions. The new
  surface is neither an MTProto login flow nor a guard — it is a passport-data completion flow.
- `Passport\` wins: it names the verbatim's noun exactly, reads as "the passport login surface",
  is free, and groups intake → decrypt → validate → identity → bind → host-auth under one roof
  (Notify/App/StoreBackup precedent).

Layers (compose-not-own; every core class plain-PHP constructible, zero container/facade calls
inside — the standalone-smoke gate):

```
Facade surface            Orchestrator              Data / rules               Existing seams (NOT rebuilt)
Facades\Passport ───────▶ PassportLoginService ──▶ EncryptedCredentials ─────▶ PassportDecryptor (Core — shipped)
   (Laravel sugar)         login()/verify()/         PassportPayload            ├─ PassportKeyLoader (PEM path → key)
Teleframe::passport() ───▶  nonce issue/consume      PassportValueValidator     ├─ NonceRegistry (PSR-16 | Memory)
   (compose-not-own)      PasswordConfirmer (SRP)    IdentityResolver ────────▶  ├─ Identity\Bindings::bindLaravelUser
PassportCommand (CLI) ─────────────────────────────▶ BindingWriter seam          ├─ Identity\TelegramAuthService SRP chain
Provider bindings        Bind keys                  LoginResult              ──┘   └─ host Auth::login (Cycle-8b, outside)
   teleclient.passport.*   teleclient.passport.*
```

**RULING (no engine rebuild — hard):** `PassportDecryptor`, `TlUserBinding`, `Bindings`,
`PasswordCalculator`, `TeleframeAuthService`, the webhook route, and the handler pipeline are
NOT edited. The module composes them; `BindingWriter` is the one Eloquent touchpoint (default
delegates to `Bindings::bindLaravelUser`, tests inject a fake) so the core stays Eloquent-free
and standalone-smoke-green.

**RULING (the ONE facade):** `Facades/Passport` IS the facade — accessor
`PassportSupport::SERVICE_KEY`, aliased `Passport` in `composer.json extra.laravel.aliases`
(Notify/TelegramApp precedent). `Teleframe::passport()` is the compose-not-own face (mirrors
`Teleframe::app()` for engine-style callers — one facade per service).

**RULING (inert when unconfigured):** `teleframe.passport.enabled` defaults **false**; every
class constructs with memory/fake seams (`MemoryNonceRegistry`, session resolver, faked writer);
`login()` throws loud only when someone actually calls it (TStore/Notify unconfigured posture —
never silent-drop, but nothing happens without config).

## 2. Full class list (one line each)

**`src/Teleframe/Passport/` (17 classes + 2 interfaces + 1 exception):**

| Class | Purpose | Key methods |
|---|---|---|
| `PassportSupport` (final) | plain-PHP bind-key anchor (AppSupport/BackupSupport precedent): fixed `teleclient.passport.*` container seams | consts `SERVICE_KEY`, `KEY_LOADER_KEY`, `NONCES_KEY`, `IDENTITY_KEY`, `WRITER_KEY`, `CONFIRMER_KEY` |
| `PassportConfig` (final) | opt-in config/env reader (IdentityConfig precedent): enabled, private_key_path, account_id, nonce_ttl, allowed_types, user_lookup, require_password_confirmation | `enabled(): bool`, `privateKeyPath(): string`, `primaryAccountId(): ?int`, `nonceTtl(): int`, `allowedTypes(): list<string>` |
| `EncryptedCredentials` (final) | immutable `{data, hash, secret}` — from Bot API `message.passport_data.credentials` OR MTProto `SecureCredentialsEncrypted` array | `fromUpdate(array $update): ?self`, `fromArray(array): self`, `toArray(): array` |
| `PassportPayload` (final) | decrypted result `{secureData, nonce, plainPhone?, plainEmail?}` — nonce presence enforced at construction | `nonce(): string`, `hasType(string): bool`, `plainValue(string): ?string`, `toArray()` |
| `PassportValueValidator` (final) | per-`SecureValueType` required-field rules + type allow-list (config), zero-regex (`str_*`/`sscanf` only) | `validate(PassportPayload, list<string> $allowedTypes): void` (throws), `plainField(string): ?string` |
| `PassportKeyLoader` (final) | PEM **path** → key string; 0600 check; the ONLY place the bot private key materializes; result cached in-memory | `key(): string`, `path(): string` |
| `NonceRegistry` (interface) | nonce lifecycle: issue at request time, one-time consume at login time, TTL | `issue(int $userId): string`, `consume(string $nonce): ?int`, `clear(string)` |
| `MemoryNonceRegistry` (final) | array impl (tests / plain-PHP / unconfigured) | as interface |
| `CacheNonceRegistry` (final) | PSR-16-backed impl (the shipped cache seam `Teleframe::send()` already requires) | as interface |
| `IdentityResolver` (interface) | decrypted payload + consumed session userId → the Laravel User model | `resolve(PassportPayload, ?int $sessionUserId): ?Model` |
| `SessionIdentityResolver` (final) | default (Q1-a): the nonce was issued for a known userId → resolve that user by class/key | as interface |
| `FieldIdentityResolver` (final, wave 2) | verified email/phone `secure_value` → users lookup (Q1-b), injectable query seam | as interface |
| `BindingWriter` (interface) | the ONE Eloquent touchpoint — bind row for (tgId, accountId, user) | `bind(int $tgId, ?int $accountId, Model $user): mixed` |
| `EloquentBindingWriter` (final) | default: `Bindings::bindLaravelUser` (reuse ruling §6 — no new table) | as interface |
| `MemoryBindingWriter` (final) | array/fake impl (tests, unconfigured) | as interface |
| `PasswordConfirmer` (final) | SRP 2FA confirm seam: `account.getPassword` → `UserAccountScope::compute2faProof` → `auth.checkPassword` (G5 — callable on the 227 wire TODAY); injectable scope | `confirm(UserAccountScope, string $password): array` |
| `PassportLoginService` (final) | **the orchestrator** (G4): webhook update → decrypt → validate → nonce verify → identity resolve → bind → host-auth callback; PSR-3 error + ALWAYS rethrow | `login(array $update, ?int $sessionUserId = null): LoginResult`, `handleUpdate(array): ?LoginResult`, `issueNonce(int $userId): string`, `service(): self` |
| `LoginResult` (final) | one login outcome `{tgUserId, accountId, user, binding, fieldsVerified}` | `toArray()` |
| `PassportLoginException` | domain exception: bad base64, hash mismatch, unknown nonce, refused type, unresolved user, writer failure | — |

**`src/Laravel/` touchpoints (OWN provider + OWN config — LOCKED seams never touched):**

| Class/file | Purpose |
|---|---|
| `src/Laravel/PassportServiceProvider.php` | self-contained wiring (NotifyServiceProvider/AppServiceProvider pattern): `mergeConfigFrom(.../config/passport.php, 'teleframe.passport')`; 6 bind keys; register `PassportCommand` + facade alias (via composer.json) |
| `src/Laravel/config/passport.php` | OWN config `teleframe.passport.*` (§7) |
| `src/Laravel/Facades/Passport.php` | THE facade: accessor `PassportSupport::SERVICE_KEY`; static `login()/handleUpdate()/issueNonce()/service()` (Notify facade pattern) |
| `src/Laravel/Console/PassportCommand.php` | artisan `teleframe:passport {action}`: `status` (config + seams), `nonce` (issue/consume probe), `flush` (clear nonces) — NotifyCommand ACTIONS/match pattern |
| `src/Teleframe/Teleframe.php` (edit) | `passport(): PassportLoginService` compose-not-own face (one method) |
| `composer.json` (edit) | `extra.laravel.providers` += `PassportServiceProvider`; `extra.laravel.aliases` += `"Passport": ...Facades\Passport` |
| `bin/standalone-smoke.php` (edit) | new `Passport\` block — every class plain-PHP constructible |

## 3. The facade surface (what the rest of the app calls)

```php
<?php
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use MeRezaRezaei\Teleframe\Passport\{LoginResult, PassportLoginService};

/**
 * @method static LoginResult login(array $update, ?int $sessionUserId = null)
 * @method static ?LoginResult handleUpdate(array $update)
 * @method static string issueNonce(int $userId)
 * @method static PassportLoginService service()
 */
class Passport extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PassportSupport::SERVICE_KEY;
    }
}
```

Usage sketch (host-side, the whole ask):

```php
use MeRezaRezaei\Teleframe\Laravel\Facades\Passport;

// 1. A logged-out visitor on the Laravel web app starts a passport login:
$nonce = Passport::issueNonce($userIdOrNull);          // host nonce → bot request (out of package)
// host asks its bot for passport data carrying $nonce; user approves in Telegram

// 2. The bot webhook delivers message.passport_data — the host routes the raw update in:
$result = Passport::login($update, $sessionUserId);     // decrypt → validate → nonce → resolve → bind
Auth::login($result->user);                             // Cycle-8b: the HOST owns the session
```

Plain-PHP hosts call `PassportLoginService` directly (constructor-injected seams); the facade is
Laravel sugar. **Credentials ruling:** the update array, the PEM, and any derived key material
live only in this call — never in code/config/tests/payloads; the PEM exists at the configured
**path** (env), 0600-checked.

## 4. The request chain end-to-end (webhook decrypt → validate → SRP → bind → session scope)

```
Bot API update with message.passport_data{credentials:{data,hash,secret}}
  └─ EncryptedCredentials::fromUpdate($update)                    [NEW — G1 intake]
       └─ PassportKeyLoader::key() → PEM                          [NEW — path → key, 0600]
            └─ PassportDecryptor::decryptCredentials(data, secret, PEM, hash)
                 [EXISTS — RSA-OAEP secret → SHA512(secret+hash) key/iv → AES-256-CBC → hash_equals]
                 └─ PassportPayload{secure_data, nonce, plain fields}   [NEW — G3]
                      └─ PassportValueValidator::validate(payload, teleframe.passport.allowed_types)
                           [NEW — zero-regex field/type rules]
                           └─ NonceRegistry::consume(payload->nonce) → ?sessionUserId
                                [NEW — G4; PSR-16 | Memory; TTL teleframe.passport.nonce_ttl]
                                └─ IdentityResolver::resolve(payload, sessionUserId) → ?Model
                                     [NEW — SessionIdentityResolver default; FieldIdentityResolver wave 2]
                                     └─ BindingWriter::bind(tgUserId, accountId, $user)
                                          [NEW seam — default EloquentBindingWriter → Bindings::bindLaravelUser
                                           → TlUserBinding::ensureBinding (REUSE §6 — no new table)]
                                          └─ host callback / return LoginResult{tgUserId, accountId, user, binding}
                                               └─ host Auth::login($user) [+ session()->regenerate()]
                                                    [Cycle-8b — the PACKAGE rides, never owns, the host auth]
                                                   └─ TgSessionGuard sees telegram_session_user_id —
                                                        the SAME authenticated identity on the tg-session guard
```

- **Optional SRP step (G5, default off):** `PasswordConfirmer::confirm($scope, $password)` runs
  the shipped chain exactly as `TeleframeAuthService::check2faPassword` (`:151-166`) —
  `account.getPassword` → `compute2faProof` → `auth.checkPassword` — **all callable on the 227
  wire today** (`UserScopeSchema.php:21,29`; curated builders `Account.php`/`Auth.php`).
  `teleframe.passport.require_password_confirmation` gates it; the scope is injected (tests fake
  it; a live scope is wave-2, live-gated).
- **account scoping:** `PassportConfig::primaryAccountId()` (config `teleframe.passport.account_id`
  → falls back to `IdentityConfig::primaryAccountId()` → Q7 first-account rule) — the binding row
  and any later scope resolution stay tenant-correct.
- **Failure path:** any step throws → PSR-3 `error` log + **ALWAYS rethrow** (AGENTS.md: logging
  never swallows; the webhook/queue host owns retry/policy). Unknown nonce, hash mismatch, and
  refused types are loud `PassportLoginException`s, never silent drops, and never replayed
  (one-time consume).

## 5. Wire callability ruling — what the slice ACTUALLY calls

The catalog audit (spec §3, full table): `account.getPassword` and `auth.checkPassword` are in
the 229 catalog (`methods-mtproto.json`), on the 227 wire (`UserScopeSchema.php:21,29`), AND as
curated fluent builders, and `TeleframeAuthService` already calls them — **callable today**.
`auth.importAuthorization`, `auth.exportAuthorization`, `account.getTmpPassword`,
`account.acceptAuthorization`, `account.getAuthorizationForm`, `account.getAllSecureValues` are
**229-catalog keys + generated Data DTOs + RpcErrorCatalog entries only** — zero `UserScopeSchema`
entries, so `TLEncoder::encodeObject` cannot serialize them on the 227 wire.

**RULING:** the slice's request chain calls **`account.getPassword` + `auth.checkPassword`**
(only for the optional confirm) against the shipped SRP machinery, and treats the passport-data
intake as **webhook JSON** (Bot API `message.passport_data` — schema-free). The accept/import
family is **out of slice, named**: wire-schema extension for `account.getAuthorizationForm`/
`acceptAuthorization`/`getAllSecureValues`, `account.getTmpPassword` (temp passwords for
downloads), and `auth.import/exportAuthorization` (widget/login-token flows) is a **wave-3,
gated** item — an explicit catalog+wire-schema change through the schema pipeline
(`teleframe:schema-update`/`curated-methods.json` + `UserScopeSchema` line), never a silent
"fix" of the intentional 227-vs-229 gap (AGENTS.md). The `VaultMtprotoAnswerer` relay already
answers `import/exportAuthorization` locally (vault-scoped, `:301-302`) — that relay seam stays
untouched; the passport module never dials it.

## 6. Identity binding ruling — REUSE, no new table

**RULING:** passport login reuses `TlUserBinding` via `Bindings::bindLaravelUser` (G4). No new
binding table. Reasons (verified): the binding row IS the per-Laravel-user passport identity —
`tl_user_id` (the stable telegram bigint the decrypted credentials imply via the messaging
context), `account_id` (tenant), nullable morph `user` (the Laravel user), `contact_lost`
semantics as-is (`TlUserBinding.php:36-55,136-158`). The passport-specific state (verified
`secure_data` fields, the nonce) is **validated transient state** — it never needs a column:
`passport_data` is evidence for the login, the binding is the durable artifact. The one exception
rule: if a future wave needs to persist *which passport types/fields were verified* for audit, a
nullable JSON column is additive, non-breaking, and still reuses the row — no new table now.
The `BindingWriter` seam exists so the Eloquent call site is one injected default
(`EloquentBindingWriter`), keeping `PassportLoginService` plain-PHP and the tests Eloquent-free.
The `tg-session` guard (`TgSessionGuard`) then sees the SAME identity through the session keys
the host sets at login — one authenticated identity across guards.

## 7. Laravel integration (OWN provider + OWN config — the LOCKED seam stays)

`src/Laravel/Providers/TeleframeServiceProvider.php` + `src/Laravel/config/teleframe.php` are
**never modified** (parallel-session ownership, never-commit; Notify/App/StoreBackup precedent).
The passport surface ships its own provider + its own config, registered via
`composer.json extra.laravel.providers`.

**Config** (`src/Laravel/config/passport.php`, merged as `teleframe.passport`):

```php
return [
    /* INERT BY DEFAULT — "when one configures them" (G2). False ⇒ the module is fully
       constructible but nothing runs: login() throws loud only when called. */
    'enabled' => (bool) env('TELEFRAME_PASSPORT_ENABLED', false),

    /* Bot RSA private key: a PATH to the PEM file (0600-checked by PassportKeyLoader),
       never the PEM itself — sessions/keys are credentials (AGENTS.md hard rule). */
    'private_key_path' => env('TELEFRAME_PASSPORT_PRIVATE_KEY', ''),

    /* Tenant: explicit account id, else the Identity primary-account rule (Q7). */
    'account_id' => (int) env('TELEFRAME_PASSPORT_ACCOUNT_ID', 0),

    /* Nonce registry: issue/consume TTL + the PSR-16 store key. */
    'nonce_ttl' => (int) env('TELEFRAME_PASSPORT_NONCE_TTL', 900),
    'nonce_store' => env('TELEFRAME_PASSPORT_NONCE_STORE', ''),   // '' = the module's default cache key

    /* Which SecureValueTypes the host accepts (allow-list; empty = refuse all, loud). */
    'allowed_types' => ['personal_details', 'email', 'phone'],

    /* Identity resolution: 'session' (default — nonce-issued userId) | 'field' (wave 2). */
    'user_lookup' => env('TELEFRAME_PASSPORT_USER_LOOKUP', 'session'),
    'user_lookup_field' => env('TELEFRAME_PASSPORT_USER_LOOKUP_FIELD', 'email'),

    /* Optional SRP/2FA re-confirm via the callable chain (G5). Off = skip. */
    'require_password_confirmation' => (bool) env('TELEFRAME_PASSPORT_REQUIRE_PASSWORD', false),
];
```

**Bind keys** (new, fixed, `teleclient.*` convention — `PassportSupport` constants):

```
teleclient.passport.service    → PassportLoginService (facade accessor; built below)
teleclient.passport.keys       → PassportKeyLoader    (from teleframe.passport.private_key_path)
teleclient.passport.nonces     → NonceRegistry        (CacheNonceRegistry | MemoryUnconfigured)
teleclient.passport.identity   → IdentityResolver     (SessionIdentityResolver default)
teleclient.passport.writer     → BindingWriter        (EloquentBindingWriter default)
teleclient.passport.confirmer  → PasswordConfirmer    (injectable scope; live wave 2)
```

**Command** — `teleframe:passport` (NotifyCommand pattern: `ACTIONS` + `match`,
`RuntimeException` → `error` + `FAILURE`):

```
php artisan teleframe:passport status          # enabled? key path (never the PEM), seams resolved
php artisan teleframe:passport nonce --user=7   # issue + consume probe (offline)
php artisan teleframe:passport flush            # clear the nonce registry
```

**Facade** — `Facades/Passport` (accessor `PassportSupport::SERVICE_KEY`), alias `Passport` in
`composer.json`; `Teleframe::passport()` compose-not-own face.

## 8. First implementable slice + rollout waves

**Wave 1 — the slice (spec §5, all offline, no credentials, no live auth):**
- New: the full `src/Teleframe/Passport/` core (17 classes + 2 interfaces + exception listed
  §2); `Facades/Passport`; `PassportServiceProvider` + `config/passport.php`; `PassportCommand`;
  `Teleframe::passport()`; `composer.json` provider+alias entries; smoke additions.
- The E2E **"Laravel user logs in via passport"** with injected seams: test RSA keypair generated
  at test time (`openssl genpkey` in setUp — nothing committed), `MemoryNonceRegistry`,
  `MemoryBindingWriter`, `SessionIdentityResolver` returning a fake user model, the shipped
  `PassportDecryptor` untouched.
- Tests (`tests/Passport/` flat, repo convention):
  - `PassportDecryptorE2eTest` — real decrypt round-trip: encrypt a fixture payload with the
    generated keypair (OAEP secret + AES-256-CBC + SHA256 hash), assert `decryptCredentials`
    returns it; tampered hash throws; bad base64 throws (proves the intake contract G1);
  - `EncryptedCredentialsTest` — `fromUpdate` handles Bot API `message.passport_data.credentials`
    and MTProto `SecureCredentialsEncrypted` arrays; missing fields → null;
  - `PassportValueValidatorTest` — allowed-types allow-list, missing nonce throws, required
    per-type fields, plain phone/email extraction (zero-regex);
  - `PassportKeyLoaderTest` — path → key, 0600 enforcement, missing file throws loud;
  - `NonceRegistryTest` — issue/consume one-time, TTL expiry, unknown nonce → null; PSR-16 + Memory;
  - `PassportLoginServiceTest` — THE chain test: faked update → decrypt (real keypair) → validate
    → consume → resolve → bind (Memory writer records row) → `LoginResult`; unknown nonce throws +
    does NOT bind; failure logs at error + rethrows; writer never called on failure;
  - `PassportCommandTest` + `PassportFacadeTest` — status/nonce/flush + facade routes to service;
    unconfigured (enabled=false) resolves, login throws loud, never silent-drop.
- Acceptance (gates §10).
- **Not in the slice:** any live wire call, `PasswordConfirmer` against a live scope (seam only),
  `FieldIdentityResolver`, MTProto-side intake, the accept/import family (G6), per-bot
  (BotMap-scoped) private keys, audit columns.

**Wave 2 — intake + identity depth:** MTProto-side intake (`updateNewMessage` +
`messageActionSecureValuesSentMe` → `EncryptedCredentials`), `FieldIdentityResolver`
(email/phone `secure_value` → users lookup via injected query seam), `PasswordConfirmer` live
(live-gated like `TeleframeAuthService::goLive`), BotMap-scoped per-bot key resolution,
nonce sweep/flush polish, `teleframe:passport` webhook route helper.

**Wave 3 — done-condition:** **gated** wire-schema extension surfacing
`account.getAuthorizationForm`/`account.acceptAuthorization`/`account.getAllSecureValues`
(+ `auth.importAuthorization`/`exportAuthorization`/`account.getTmpPassword` as curated builders
via `curated-methods.json` + a `UserScopeSchema` line through the schema pipeline) — the bot-led
request side; audit persistence (verified-types column, additive); App-framework handoff: the
App plan's wave-3 passport line becomes a pointer to this module (spec §6 — area 4 standalone,
no duplication).

**Done = the verbatim's area-4:** a configured Laravel host receives a Telegram Passport
response through its bot webhook and **logs the Laravel user in** — decrypt (shipped
PassportDecryptor), validate, nonce-verify, bind (reused Identity row), host-auth ride —
verified by the acceptance gates each wave.

## 9. Class constructors (signature sketch — plain-PHP, no facades inside)

```php
final class PassportLoginService
{
    public function __construct(
        private readonly PassportConfig $config,
        private readonly PassportKeyLoader $keys,
        private readonly NonceRegistry $nonces,             // Memory | PSR-16
        private readonly IdentityResolver $identity,        // SessionIdentityResolver default
        private readonly BindingWriter $writer,             // Eloquent | Memory
        private readonly ?PasswordConfirmer $confirmer = null, // optional SRP confirm (G5)
        private readonly ?LoggerInterface $logger = null,   // PSR-3, NullLogger default
        private readonly ?\Closure $onLogin = null,         // host hook: fn (Model $user): void — Auth::login ride
    ) {}

    public function login(array $update, ?int $sessionUserId = null): LoginResult { /* §4 chain */ }
    public function handleUpdate(array $update): ?LoginResult { /* silent when no passport_data */ }
    public function issueNonce(int $userId): string { /* nonces->issue */ }
}
```

```php
final class EncryptedCredentials
{
    private function __construct(
        public readonly string $data,      // base64
        public readonly string $hash,      // base64
        public readonly string $secret,    // base64
    ) {}

    public static function fromUpdate(array $update): ?self { /* Bot API credentials | SecureCredentialsEncrypted */ }
}
```

`PassportKeyLoader` takes `(string $path, ?\Closure $stat = null)` (stat seam for tests);
`CacheNonceRegistry` takes `(Psr\SimpleCache\CacheInterface $store, int $ttl, string $keyPrefix)`;
`EloquentBindingWriter` is empty (delegates to `Bindings::bindLaravelUser`); `PasswordConfirmer`
takes `(?UserAccountScope $scope = null)` (live wave 2 — null throws loud on use). Everything
else is pure data. No constructor touches the container or a facade — standalone-smoke-green.

## 10. Gates

- **Regen idempotence: NOT relevant** (no generated artifacts, no schema-catalog change —
  mission contract; wave-3 wire extension is the sole future exception and goes through the
  schema pipeline explicitly).
- `composer verify` (phpunit + phpstan L5, src only) + `php bin/standalone-smoke.php` (exit 0 —
  every new `Passport\` class plain-PHP constructible, zero-regex in the new namespace,
  `disallowedFunctionCalls` governs; no facade calls inside core).
- **Long suites → CI via `gh`** (2026-09-24 directive): fire the full-suite workflow once on
  push, `gh run watch` to confirm; the package's own short suite stays the local gate (no PTY
  watch locally).

## 11. Open design decisions + risks

- **Identity source** (spec §7 Q1): default `session` (nonce-issued userId — no PII matching,
  offline-testable); `field` (email/phone lookup) is wave 2 with an injectable query seam. A
  host that wants email-match login from day one configures `user_lookup=field` only after wave 2.
- **Private key at rest** (spec §7 Q2): PEM **path** via env, 0600-checked, in-memory cached —
  the PEM itself never lands in code/config/tests/payloads (AGENTS.md hard rule). Alternatives
  (Laravel encrypter value, Vault row) are host-side options; Vault row is wave 3 if the host has
  per-bot keys.
- **The `onLogin` host hook is the auth ride** (Cycle-8b): the package NEVER calls
  `Auth::login` or writes its own sessions — it invokes the injected `onLogin(Model $user)` hook
  (default: the provider's boot-registered closure doing `Auth::login` + `session()->regenerate`
  when a Laravel host is present; plain-PHP hosts do their own thing). The hook is the boundary
  that keeps "the PACKAGE never stops users" literally true.
- **One-time nonce is the replay guard**: `consume` is single-use with TTL; a replayed webhook
  (queue redelivery) hits "unknown nonce" → loud throw, never a second login. The host may
  re-issue for a fresh attempt.
- **Runtime cost zero when unconfigured**: all `Passport\` classes construct with memory seams +
  empty config; `enabled=false` is the only gate the provider checks at boot; `login()` throws
  loud on first real use, never silent-drop.
- **Credentials**: webhook update arrays and the PEM exist only in-call; nothing secret reaches
  logs (PSR-3 context carries method names/ms, never payloads), tests generate throwaway
  keypairs, and imported authorizations never exist in this slice (no `auth.importAuthorization`
  call until the gated wave-3 wire extension).
- **Non-goals restated**: never "fix" the Layer-227-wire vs 229-schema gap (accept-family is a
  gated, named wave), no `PassportDecryptor`/`Bindings`/guard edits (compose-not-own), no
  Telegram Login Widget, no bot-api validation-errors surface, no duplication with the App
  framework (area 4 standalone), no LLM/AI anything.