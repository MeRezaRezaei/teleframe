# Subagent report `ses_f26976e3affe9deBI5OiSl1xqT`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_f26f13c47ffe4L3KXPk1I0R5Lk`
- title: Extraction round 3 (@general subagent)
- started: 2026-09-25T16:31:44Z
- messages: 35
- tokens in/out/reasoning: 115039/5289/8035

---

I have a verified candidate. Here is my finding.

---

## 1. THE NEXT GOAL (quoted from the verbatim, never paraphrased)

> *"next is telegram passport it must be able to let laravel users login using it when one configures them"*
> — `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:65-66`

This is the user's own words for release area 4. The ledger filed the *unbuilt remainder* of this line as "in-plan wave-3, NOT a new goal" twice (`docs/verbatim-goals.md:712`, `:726`) and rejected it a third time in Cycle 16 (`:841` is not it, but `:841` lists the rejections; the passport ruling is at `:720` "Also visible (deferred)"). Per your instruction — the user's words decide, not the ledger's bookkeeping — **it is a goal, and the check mark on Cycle 13 does not cover it.**

## 2. Success criteria in the verbatim's own terms

- *"it must be able to let laravel users login using it"* — a Laravel user actually **logs in** through Telegram Passport: the package talks to Telegram's passport endpoints and turns the returned `auth.Authorization` into a usable, bound login for that Laravel user. Today it never speaks to Telegram's passport at all.
- *"when one configures them"* — opt-in: `TELEFRAME_PASSPORT_ENABLED=false` stays byte-for-byte inert (zero behaviour change); configured ⇒ the login works.
- Nothing about 2FA, decrypt, or binding may regress (Cycle 13's shipped 86-test suite must stay green).

## 3. The verified code gap

| Fact | Evidence |
|---|---|
| The shipped "Passport login" only ever decrypts a **Bot-API webhook blob** and binds a row — it never calls Telegram | `src/Teleframe/Passport/PassportLoginService.php:132-232` (the whole §4 chain: enabled gate → `EncryptedCredentials::fromUpdate` → `PassportDecryptor::decryptCredentials` → validate → nonce → identity → bind → host hook). The **only** Telegram RPCs anywhere in `src/Teleframe/Passport/` are `account.getPassword` + `auth.checkPassword` at `src/Teleframe/Passport/PasswordConfirmer.php:63,66` — and that is **2FA password confirmation, not Passport**. |
| The whole Passport facade is 4 methods, none Telegram-facing | `src/Laravel/Facades/Passport.php:28-31` (`login`, `handleUpdate`, `issueNonce`, `service`); CLI is `status\|nonce\|flush` at `src/Laravel/Console/PassportCommand.php:38,41` |
| `auth.importAuthorization` / `exportAuthorization` / `help.getPassportConfig` / `account.acceptAuthorization` are called from **nowhere** in `src/` or `tests/` | `rg "importAuthorization\|exportAuthorization\|getPassportConfig\|acceptAuthorization" src/ tests/ --glob '!*.json'` → hits only in `src/Schema/schema/sources/api.tl:2295-2296,2355,2778`, the 229 catalog, the error catalog (`src/Core/Exceptions/Rpc/RpcErrorCatalog.php:1594,1863,2299`), the generated DTO `src/Schema/Generated/Data/Methods/TlAuthImportAuthorizationData.php:14`, the read-only allow-list, and the browser-relay answerer `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:301-302` — **zero callers in the login path** |
| They are **not** in the documented Layer-227 scope closure | `rg -c "importAuthorization\|exportAuthorization\|acceptAuthorization\|getAuthorizationForm\|getAllSecureValues" src/Core/MTProto/TL/Schema/UserScopeSchema.php` → **0**; the file's `auth.*` set is 16 lines (`UserScopeSchema.php:26-41`) and none is the passport family |
| **The repo's own design doc ruled this gap WRONG** — and the wrong ruling is why it was never built | `docs/superpowers/specs/2026-09-24-passport-login-gap-analysis.md:73-76` marks the accept/import family "**NO** — not wire-callable", and `:102` gates it as G6 "wire-schema extension (gated, wave 3)". **But the real Layer-227 TL file the wire schema is generated from contains the entire family:** `/home/me/Documents/projects/MadelineProto/src/TL_telegram_v227.tl:2242-2243` (`auth.exportAuthorization#e5bfffcd`, `auth.importAuthorization#a57a7dad`), `:2298-2299` (`account.getAuthorizationForm`, `account.acceptAuthorization`), `:2719` (`help.getPassportConfig#c661ad08`). They are simply missing from the **hand-curated seed list** at `bin/generate-userscope-schema.php:28-42`. |
| Test suite proves only decrypt→bind, never a Telegram passport RPC | `tests/Passport/PassportLoginServiceTest.php` — 20 tests, all named around decrypt/nonce/identity/hook/confirm; 8 test files, zero passport-RPC tests |

**Why this is not the "227 vs 229 is intentional" gap:** nothing here reconciles the 229 catalog down to 227 or changes the wire layer. The constructors already exist in the shipped v227 mirror (`src/Schema/schema/sources/api_full.tl:2242-2243` is byte-identical to MadelineProto's v227 file, and `TLRegistry::boot()` at `src/Core/MTProto/TL/TLRegistry.php:186-200` already loads it). The work is (a) add the passport family to the curated seed so the *documented scope* declares it, and (b) build the login path that uses it — the same "documented scope" contract the repo already honours for `auth.sendCode`, `auth.checkPassword`, etc.

## 4. Mission plan (5 steps)

1. **Re-verify + correct the G6 ruling** in `docs/superpowers/specs/2026-09-24-passport-login-gap-analysis.md:73-76,102` with the `TL_telegram_v227.tl:2242-2243,2719` evidence (the family is v227, not 229-only), and state plainly that the AGENTS.md "never fix the 227/229 gap" rule is not in play: no layer change, no catalog reconciliation, official `#id`s only, zero crc guesswork.
2. **Put the passport family on the documented wire scope**: add `help.getPassportConfig`, `auth.importAuthorization`, `auth.exportAuthorization`, `account.getAuthorizationForm`, `account.acceptAuthorization` to the seed at `bin/generate-userscope-schema.php:28-42`; regenerate; pin drift via the existing `bin/generate-userscope-schema.php:207` DRIFT check plus `tests/Core/Wire/TLRegistryTest.php` and `tests/Core/MTProto/TL/ParsedSignatureUserScopeTest.php`.
3. **Build the login path** in `src/Teleframe/Passport/` as new plain-PHP-constructible classes alongside the shipped ones (never touching `PasswordConfirmer`'s 2FA role): a `PassportRequest`/`PassportConfig`-fetch surface (`help.getPassportConfig`), an `AuthorizationImporter` that calls `auth.importAuthorization` through the injected `UserAccountScope` seam, and result handling for the real refusals (`PASSWORD_REQUIRED` → hand off to the existing `PasswordConfirmer`; `SecureValueError` → per-field errors, never a silent drop). Wire `teleframe:passport import` onto the existing command.
4. **Honour "when one configures them"**: everything inert behind `TELEFRAME_PASSPORT_ENABLED=false` (`src/Laravel/config/passport.php:27`); the 86 existing Passport tests stay green untouched; add the facade/CLI docblock lines next to `src/Laravel/Facades/Passport.php:28-31` and `PassportCommand.php:38`.
5. **Gates:** `composer verify` (phpunit + phpstan L5) + `php bin/standalone-smoke.php` + `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg`; `src/Teleframe/**` stays `preg_*`-free; new tests pin (a) `auth.importAuthorization` is dispatched with the official `#a57a7dad` id, (b) `PASSWORD_REQUIRED` routes to the confirmer, (c) unconfigured ⇒ no dispatch at all.

**Not blocked:** no credentials, no live Telegram account, no browser interaction, no GitLab, no destructive history rewrite. Every step is a local code + test change.
