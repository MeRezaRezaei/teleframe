# Spec — Telegram Passport login for Laravel users: gap analysis

> **Date:** 2026-09-24 · **Status:** GAP ANALYSIS (Cycle 13, deliverable area 4)
> **Provenance:** verbatim `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:65-66`
> (*"next is telegram passport it must be able to let laravel users login using it when one
> configures them"*) — the ONLY passport ask in the cycle; mission contract `docs/verbatim-goals.md`.
> **Parallel plan:** `docs/superpowers/plans/2026-09-24-passport-login-design.md` (design derives
> from the gap IDs G1–G6 below; implementation starts only after the user's decision on §7).
> **Read alongside:** the three shipped arbiters — `2026-09-24-notification-core-design.md`,
> `2026-09-24-backup-store-remainder-design.md`, `2026-09-24-bot-app-framework-design.md` (facade/
> compose-not-own, OWN-provider+OWN-config, schedule seam, plain-PHP core, wave structuring).
>
> **⚠ CORRECTION (2026-09-25, Cycle 18) — the G6 ruling below was WRONG.** Lines 24–27, 73–78,
> 81–91, 102, 128–130 and 152–153 as originally written marked the passport/authorization family
> "NO — not wire-callable" and gated it as a wave-3 item. It **was** wire-callable: the
> constructors carry their official layer-227 `#id`s in the real TL file the wire schema is
> generated from —
> `/home/me/Documents/projects/MadelineProto/src/TL_telegram_v227.tl:2242` `auth.exportAuthorization#e5bfffcd`,
> `:2243` `auth.importAuthorization#a57a7dad`, `:2298` `account.getAuthorizationForm#a929597a`,
> `:2299` `account.acceptAuthorization#f3ed4c73`, `:2719` `help.getPassportConfig#c661ad08` — and the
> same lines sit in the shipped mirror `src/Schema/schema/sources/api_full.tl` that `TLRegistry::boot()`
> loads. They were missing only from the **hand-curated seed** at `bin/generate-userscope-schema.php:28-42`,
> so `UserScopeSchema::LINES` never carried them. See §3.1 for the full correction. **The 227-vs-229
> rule is NOT in play** (see §3.1).

## 1. The ask, restated in this repo's terms

A Laravel host configures passport login; a Telegram user then logs into that Laravel app
**using Telegram Passport**. Concretely: the host owns a bot (BotMap/vault token), requests
passport data from a Telegram user, receives the end-to-end-encrypted passport payload through
the bot (webhook/update), **decrypts it with the bot's RSA private key** (the shipped
`PassportDecryptor`), verifies the host-issued `nonce`, resolves WHICH Laravel user this is,
records the durable tg-user↔Laravel-user binding (Identity), and **rides the host's auth** to
complete the login. When nothing is configured, the whole surface is **inert** — zero behavior
change (the "when one configures them" soft rule, Notify NullLogger posture).

This is NOT the Telegram Login Widget *widget* (the hosted oauth `telegram.me/auth`) and NOT the bot
API `setPassportDataErrors` validation surface — it is the **passport-data login flow**. The
authorization-transfer *methods* (`auth.exportAuthorization`/`auth.importAuthorization`) are a
DIFFERENT feature and remain out of scope as a product goal; what shipped on 2026-09-25 is the
package's ability to CALL them (§3.1) so a host can complete a passport login from a Telegram
`auth.Authorization` when one is issued to it.

## 2. What EXISTS today (inventory — cite, not claim)

| Seam | Where | What it gives the passport flow |
|---|---|---|
| **Passport decryption** | `src/Core/Passport/PassportDecryptor.php` (87 lines, the ONLY passport surface) | `PassportDecryptor::decryptCredentials(string $encryptedData, string $encryptedSecret, string $privateKeyPem, string $hash): array` — RSA-OAEP/PKCS1 secret decrypt (`:39-54`), AES-256-CBC key+iv from `SHA512(secret+hash)` (`:62-64`), SHA-256 integrity via `hash_equals` (`:80-83`), `json_decode` → credentials array. Static, `RuntimeException` on every failure. **Exactly the decrypt step the login needs.** |
| **Identity bindings** | `src/Teleframe/Identity/` | `TlUserBinding` (morph Laravel User, `tl_user_id`, `account_id`, `contact_lost`; `bindingFor` `:97`, `ensureBinding` `:136`); `Bindings::bindLaravelUser(Model $user, int $tgId, ?int $accountId)` (`Bindings.php:29-32`) — the durable per-Laravel-user binding row (Q8: binding outlives deletion, unique (tl_user_id, account_id)); `IdentityConfig::primaryAccountId()` (Q7 tenancy); guards `TgSessionGuard`/`TgWebAppGuard` (session tg id → binding → Laravel User). |
| **Login precedent** | `src/Laravel/Services/TeleframeAuthService.php` (295 lines) | Phone/QR/bot login flows, sessions carried in `SessionData` (never strings in code), `goLive()` gate. **`check2faPassword` `:151-166` is the SRP precedent: `account.getPassword` → `$user->mtproto->compute2faProof(...)` → `auth.checkPassword`.** |
| **SRP crypto** | `src/Core/MTProto/Crypto/PasswordCalculator.php`, `UserAccountScope::compute2faProof` | `srp_B < p`, `srp_B % p != 0`, `u == 0` guards — the full 2FA proof math rides here. |
| **Wire types for passport crypto** | `src/Core/MTProto/TL/Schema/UserScopeSchema.php` | `account.getPassword#548a30f5` (`:21`), `auth.checkPassword#d18b4d16` (`:29`), `account.password` with `new_secure_algo`/`secure_random` (`:22`), `SecureCredentialsEncrypted`/`secureData`/`SecureValue`/`SecureFile`/`securePasswordKdfAlgo*` (`:523-545`), and the delivery vehicle `updateNewMessage#1f2b0afd` + `messageActionSecureValuesSentMe#1b287353` carrying `values` + `credentials` (`:598`, `:348`). |
| **Webhook/update intake** | `Route::telegramWebhook` macro (provider), `Handler` pipeline, Ingest | Bot API updates (incl. `message.passport_data` = `EncryptedPassportElement[]` + `credentials{data,hash,secret}`) arrive through the shipped webhook/update path — the future intake is a consumer, not a new transport. |
| **Schema catalog + error catalog** | `src/Schema/schema/methods-mtproto.json`, `src/Core/Exceptions/Rpc/RpcErrorCatalog.php` | 229 catalog HAS the full passport/authorization family; `RpcErrorCatalog` knows `PASSWORD_REQUIRED` (`:456` — "must configure 2FA to use Telegram Passport"), the `USER_ONLY` list names `auth.importAuthorization` (`:2299`), `account.acceptAuthorization` (`:1594`), `account.getTmpPassword` (`:1649`). |
| **OWN-provider precedent** | `src/Laravel/{NotifyServiceProvider,StoreBackupServiceProvider,AppServiceProvider}.php` + `src/Laravel/config/{notify,store-backup,app}.php` | The passport surface ships as **its own provider + own config** (`composer.json extra.laravel.providers` + `aliases` `:93-103`); `src/Laravel/Providers/TeleframeServiceProvider.php` + `src/Laravel/config/teleframe.php` are **LOCKED — never touched**. |
| **Host-auth ruling (Cycle-8b)** | `docs/evidence/2026-09-23-cycle8-session-seed.md:694-695` | *"the PACKAGE never stops users — it rides the app's universal Laravel auth middleware"* — login + user-gating are the LARAVEL APP's; the package completes the auth and the host's `Auth::login` owns the session. |
| **Bind-key convention** | AGENTS.md hard rules + `AppSupport`/`BackupSupport` | New keys keep the fixed `teleclient.*` convention (`teleclient.passport.*`). |

## 3. Telegram Passport login — the flow reality, and the callable-on-wire audit

**The documented flow** (core.telegram.org/passport): a service (bot) requests passport data by
issuing a request that carries a host-generated **`nonce`** and the bot's **public key**. The
user approves in their Telegram client; the bot then receives the encrypted payload:

- **Bot API side (the slice's intake):** an update with `message.passport_data` —
  `EncryptedPassportElement[]` plus `credentials{data, hash, secret}` (base64). Secret is
  encrypted with the bot's **private key**; `data` is AES-256-CBC with key/iv derived from
  secret+hash (exactly what `PassportDecryptor` does).
- **MTProto side (wave 2 intake):** `updateNewMessage` → `messageActionSecureValuesSentMe`
  carrying `values` + `credentials` (`UserScopeSchema.php:348`) — same decryption contract.
- **Decrypted credentials** → JSON `{ secure_data: {...}, nonce }`. The host verifies `nonce`
  (binds the response to the host session), extracts the identity signal (a verified
  email/phone `secure_value`, or the Laravel user id captured when the nonce was issued),
  **binds** `tl_user_id` → Laravel User (Identity), and **rides host auth** (`Auth::login`
  + session regeneration — Cycle-8b), never storing a session string.
- **The password/SRP step:** passport requests require the user to have a 2FA cloud password
  when the API demands re-confirmation; the shipped SRP machinery (`account.getPassword` →
  `PasswordCalculator`/`compute2faProof` → `auth.checkPassword`) is the exact chain
  `TeleframeAuthService::check2faPassword` already productized. **This IS callable on the
  shipped wire.**

**Callable-on-wire audit (what the slice can ACTUALLY call on the Layer-227 wire):**

| Method | 229 catalog (`methods-mtproto.json`) | 227 wire schema (`UserScopeSchema.php`) | Curated builder (`Core/Methods/Generated/`) | Wire-callable today? |
|---|---|---|---|---|
| `account.getPassword` | ✓ (`:21`) | ✓ | ✓ (`Account.php`, 5 builders) | **YES** — SRP step |
| `auth.checkPassword` | ✓ | ✓ (`:29`) | ✓ (`Auth.php`, 5 builders) | **YES** — SRP step |
| `auth.importAuthorization` | ✓ | ✓ **since 2026-09-25** (seed addition, §3.1) | ✓ (`Auth.php`) | **YES** — was wrongly "NO" |
| `auth.exportAuthorization` | ✓ | ✓ **since 2026-09-25** (§3.1) | ✓ (`Auth.php`) | **YES** — was wrongly "NO" |
| `account.getAuthorizationForm` | ✓ | ✓ **since 2026-09-25** (§3.1) | ✓ (`Account.php`) | **YES** — was wrongly "NO" |
| `account.acceptAuthorization` | ✓ | ✓ **since 2026-09-25** (§3.1) | ✓ (`Account.php`) | **YES** — was wrongly "NO" |
| `help.getPassportConfig` | ✓ | ✓ **since 2026-09-25** (§3.1) | ✓ (`Help.php`) | **YES** — was wrongly "NO" |
| `account.getTmpPassword` | ✓ | ✗ (0 hits) | ✗ | **NO** — genuinely absent from the seed and not needed for passport |
| `account.getAllSecureValues` | ✓ | ✗ (0 hits) | ✗ | **NO** — genuinely absent from the seed and not needed for passport |
| Bot API catalog (`methods-botapi.json`) | 0 passport/auth methods | n/a (HTTPS JSON) | n/a | n/a — decrypt path needs no schema |

### 3.1 THE G6 RULING WAS WRONG — corrected 2026-09-25 (Cycle 18)

The original audit answered the wrong question. It asked *"is this method in `UserScopeSchema`?"*,
found zero hits, and concluded *"not wire-callable"*. But `UserScopeSchema` is a **generated
closure built from a hand-curated seed list** (`bin/generate-userscope-schema.php:28-42`), not
from the TL file's full contents — so a zero there is evidence about the SEED, never about the
protocol. The layer-227 TL file the seed is parsed from carries all five constructors with their
**official** `#id`s, verbatim (`/home/me/Documents/projects/MadelineProto/src/TL_telegram_v227.tl`,
mirrored byte-for-byte in the shipped `src/Schema/schema/sources/api_full.tl` that `TLRegistry::boot()`
loads):

| Line | Constructor (official id, verbatim) |
|---|---|
| `:2242` | `auth.exportAuthorization#e5bfffcd dc_id:int = auth.ExportedAuthorization` |
| `:2243` | `auth.importAuthorization#a57a7dad id:long bytes:bytes = auth.Authorization` |
| `:2298` | `account.getAuthorizationForm#a929597a bot_id:long scope:string public_key:string = account.AuthorizationForm` |
| `:2299` | `account.acceptAuthorization#f3ed4c73 bot_id:long scope:string public_key:string value_hashes:Vector<SecureValueHash> credentials:SecureCredentialsEncrypted = Bool` |
| `:2719` | `help.getPassportConfig#c661ad08 hash:int = help.PassportConfig` |

**Why the 227-vs-229 rule is NOT in play.** AGENTS.md's rule is about the gap between the wire's
**layer** and the schema **catalogue's** layer (227 on the wire vs 229 in
`src/Schema/schema/methods-mtproto.json`) and forbids "fixing" it by reconciling the two. Nothing
here does that: the wire layer is **unchanged at 227**, the catalogue is **unchanged at 229**, and no
constructor was invented, back-computed, or crc-guessed. The five lines are copied **verbatim from
layer 227 itself** with their official ids. What changed is one thing only: a hand-maintained list
of layer-227 methods was incomplete. Filling in an omission in a seed list is not a layer change
and is not a catalogue reconciliation.

**What was shipped (Cycle 18).** The five constructors were appended to
`bin/generate-userscope-schema.php`'s `$seedRequests`, `UserScopeSchema::LINES` was regenerated, and
`php bin/generate-userscope-schema.php --check` reports `userscope-schema: clean`. On top of that
the module gained the real wire path: `PassportWireContract` (the injected `call()` seam),
`UserScopePassportWire` / `MemoryPassportWire`, `AuthorizationExporter` / `AuthorizationImporter`
(`auth.importAuthorization#a57a7dad` → `auth.Authorization` → bound login), `PassportProfileFetcher`
(`help.getPassportConfig#c661ad08`), `AuthorizationFormService` (`account.getAuthorizationForm#a929597a`
/ `account.acceptAuthorization#f3ed4c73`, surfacing `secureValueError` per field), and
`PassportWireLogin` — the orchestrator that turns the returned `auth.Authorization` into a
`LoginResult` (bind + host-auth ride). `PASSWORD_REQUIRED` routes to the EXISTING
`PasswordConfirmer` (its 2FA role untouched); a refusal that is neither is rethrown, never dropped.


## 4. Gap analysis — G1..G6

| # | Gap | EXISTS | MISSING | First-slice? |
|---|---|---|---|---|
| **G1** | Webhook credentials → decrypt surface | `PassportDecryptor::decryptCredentials` (exact 4-param contract) | An intake DTO turning the webhook update (`message.passport_data.credentials`) / MTProto `SecureCredentialsEncrypted` array into `{data, hash, secret}` + a PEM-key loader (the Decryptor takes a PEM string; nothing resolves it from a path safely) | ✅ |
| **G2** | Opt-in config surface ("when one configures them") | Notify/tstore OWN-config posture | `teleframe.passport.*` own config + own provider; **unconfigured ⇒ module fully inert** (constructible, zero behavior change — NullLogger/Notify posture); configured ⇒ enabled + key path + account + rules | ✅ |
| **G3** | Validation of the decrypted payload | `PassportValueValidator`-shaped rules exist only in wire type docs | nonce presence + format, type allow-list per config, per-`SecureValueType` required-field checks (zero-regex), phone/email plain extraction | ✅ |
| **G4** | Login/binding orchestration | `Bindings::bindLaravelUser` + `TlUserBinding::ensureBinding` (rows exist), IdentityConfig tenancy | The orchestrator that composes decrypt → nonce verify → identity resolve → bind → host-auth ride; a **nonce registry** (PSR-16-backed issue/consume, TTL) tying the Telegram response to the initiating Laravel session/user | ✅ |
| **G5** | Wire SRP/2FA step | `account.getPassword`+`auth.checkPassword` callable, `PasswordCalculator`, `check2faPassword` precedent | A thin `PasswordConfirmer` seam composing the SAME chain — injectable scope, offline-testable, default-off (optional confirm) | ✅ (seam, offline) |
| **G6** | The accept/import wire family | 229 catalog + Data DTOs + error catalog; **wrongly believed absent from the 227 wire** — the constructors are in the layer-227 TL file with their official ids (§3.1), and the seed was completed on 2026-09-25 | ~~wire-schema extension (gated, wave 3)~~ **DONE (2026-09-25)**: the 5 constructors are in `$seedRequests` and `UserScopeSchema::LINES`; the wire path is `PassportWireContract` + `AuthorizationExporter`/`AuthorizationImporter` + `PassportProfileFetcher` + `AuthorizationFormService` + `PassportWireLogin`. `account.getTmpPassword`/`account.getAllSecureValues` remain genuinely out of scope (not needed for passport) | ✅ corrected + shipped |

## 5. First-slice definition (the vertical, all offline)

The E2E **"Laravel user logs in via passport"** with the wire seam injected — no credentials,
no live auth:

1. `EncryptedCredentials::fromUpdate($updateArray)` — extract from Bot API
   `message.passport_data.credentials` `{data, hash, secret}`.
2. `PassportKeyLoader` — PEM path (config) → key string (0600-checked); tests generate a throwaway
   RSA pair with `openssl` CLI at test time (nothing committed).
3. `PassportDecryptor::decryptCredentials(data, secret, pem, hash)` — **UNCHANGED shipped class**.
4. `PassportValueValidator` + `PassportPayload` — nonce present, types allow-listed, required
   fields per type (zero-regex `str_*`/`sscanf`).
5. `NonceRegistry` (interface + Memory + PSR-16 impls) — `issue(userId)` at request time,
   `consume(nonce)` → userId at login time, TTL.
6. `IdentityResolver` (interface + `SessionIdentityResolver` default) — decrypted payload +
   consumed userId → Laravel `Model`.
7. `BindingWriter` (interface + Eloquent default wrapping `Bindings::bindLaravelUser` + Memory
   fake) — the ONLY Eloquent touchpoint; core stays plain-PHP.
8. `PassportLoginService::login(...)` — composes 1–7, returns `LoginResult`, PSR-3 error log +
   **ALWAYS rethrow**; the provider's boot-time `login` callback / host `Auth::login` rides
   outside (Cycle-8b).
9. Laravel: `PassportServiceProvider` (OWN) + `config/passport.php` (OWN) + `Facades/Passport`
   + `PassportCommand` + `Teleframe::passport()` + `composer.json` provider/alias + smoke block.

**Not in the slice** (as originally scoped, 2026-09-24): any live wire call, the accept/import
family (G6), MTProto-side intake (wave 2), `FieldIdentityResolver` email/phone lookup (wave 2),
`PasswordConfirmer` against a live scope (wave 2, live-gated), BotMap-scoped per-bot keys (wave 2).
**As of 2026-09-25 (Cycle 18) the live wire call and the accept/import family are NO LONGER out of
the slice** — both shipped (§3.1); `PasswordConfirmer` keeps its 2FA role and is now the refusal
route for `PASSWORD_REQUIRED`.

## 6. App-framework overlap note (Cycle-12 wave 3) — RULED OUT

The App plan (`2026-09-24-bot-app-framework-design.md`) lists *"passport login flow for Laravel
users (verbatim `:65-66` — the `Identity` guards + `auth.importAuthorization` family)"* as its
**wave-3 polish** and *"passport login flow"* under **"Not in the slice"** (`:376`, `:386-388`).
**RULING:** area 4 is the **standalone deliverable** — this module owns passport login; the App
framework ships bot/user apps and must NOT duplicate it. The overlap note is one line in the App
plan ("passport = its own module, see the passport design"); the App slab's wave-3 line becomes a
pointer, not an implementation.

## 7. User-ask notes (decide before implementation)

- **Q1 — what identifies the Laravel user?** (a) the userId captured when the nonce was issued
  (login started from a web session — **design default**, no PII matching), (b) a verified
  passport field (email/phone → users lookup — wave 2). Default (a) for the slice.
- **Q2 — private key at rest:** (a) PEM **path** via env, 0600-checked (**design default** —
  never the PEM itself in config/code/tests), (b) Laravel encrypter-stored value, (c) a Vault row
  (wave 3). Sessions/keys never land in code/config/tests (AGENTS.md hard rule).
- **Q3 — require the 2FA/SRP confirm on login?** Default **off** (the SRP chain is callable and
  exposed as the `PasswordConfirmer` seam; requiring it is a config flag).
- **Q4 — accept-family wire extension in scope?** Originally answered **out** (G6, named, wave 3,
  gated) on the mistaken belief that the family was not on the wire. **Re-answered IN on
  2026-09-25** (§3.1): the family is in layer 227 with official ids, the seed omission is filled,
  and the wire path ships. The slice no longer works over webhook JSON only.

## 8. Non-goals (restated)

Not the hosted Telegram Login **Widget** (the auth methods behind it are now CALLABLE, §3.1, but
building that product is still not the goal), not `PassportDecryptor` modification (shipped,
consume-not-own), not bot-api validation-errors surface, not a new wire layer, never "fix" the
227-vs-229 gap, no catalogue reconciliation, no schema layer change, no generated artifacts, no
LLM/AI anything.