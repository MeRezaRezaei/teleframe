MEASURE lane V1.5 (Telegram Passport). Repo: /home/me/Documents/projects/teleframe. READ-ONLY — do not edit, do not commit. Every command needs `timeout -k 5 <secs>`.

The operator's requirement, verbatim:
> "next is telegram passport it must be able to let laravel users login using it when one configures them" (`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:65-66`)

And the bar he set TWICE, because he uses Passport in all his apps:
> "you shoould have used one of bots in my dedicated telegram account for this work to make sure passprt is working since i am goin to use this passport in a lot of my apps and it must work falwlessly" (`.brain/verbatim/2026-10-01-notes.md:855`)
> "sure passprt is working since i am goin to use this passport in a lot of my apps and it" (`.brain/verbatim/2026-10-02-ingest-flow-vision-and-live-account.md:45`)

Measure the WHOLE Passport surface, because a prior audit already recorded that the DOCUMENT half is absent:
> "PASSPORT-DOC — the Telegram Passport document surface is absent: no `help.getFile` download, no `SecureData` decrypt wired into any production path (only counted), no `setPassportDataErrors`. The login chain cannot read a document payload at all."

Confirm or refute that, with file:line for each of the three.

WHAT TO MEASURE:
1. `timeout -k 5 30 ls -1 src/Teleframe/Passport/` — every class.
2. The three gaps above:
   `timeout -k 5 30 grep -rniE "help\.getFile|getFile|SecureData|decrypt|setPassportDataErrors|PassportDataError" src/Teleframe/Passport/ src/Laravel/ | head -30`
   For each of the three, state BUILT / PARTIAL / ABSENT with file:line.
3. CONFIGURABILITY: "when one configures them" — what config keys does a host set? `timeout -k 5 60 grep -n "passport" src/Laravel/config/teleframe.php | head -20`. Report the exact keys and whether each is actually READ somewhere in src/ (a key that is documented but never read is a friction point).
4. HOST LOGIN vs PACKAGE PERMISSIONS — the operator's correction: "these are two apps one is package the other is real laravel … the login should happen in app and it passes the thing for package but package usese the universal laravel auth middleware and therfore permessions … now what you show me does not have login page and i think you did not seprated these two specific concerns". Check: does the package ship a login PAGE/ROUTE of its own? `timeout -k 5 60 grep -rniE "Route::|login|auth" src/Laravel/Http/Controllers/ src/Laravel/Providers/TeleframeServiceProvider.php 2>/dev/null | grep -i passport | head -20`. Report whether the host owns the page and the package only consumes the identity, or the package intrudes.
5. EVIDENCE: `timeout -k 5 30 ls -1 tests/Passport/` and report whether any test exercises a real bot account, or all are fakes. Note the 3 test files that exist and what they cover.
6. A recorded contradiction to check: "`docs/telegram-passport.md` line 129 says the engine 'writes the binding **and logs the user in**'. Five lines later, line 134, it says **'The package never calls `Auth::login` itself — that is the host's ride.'** Both cannot be true." — confirm with `timeout -k 5 30 sed -n '125,140p' docs/telegram-passport.md`.

Return: a table (surface · file:line · verdict), then the config-keys-read-but-unused list, then the login/permission separation verdict, then one line: the single biggest gap toward "must work flawlessly across my apps". No preamble.

I'll measure the whole Passport surface.

The listing has 51 classes and no `PassportDecryptor`, yet tests and docblocks name one. Locating it.

`PassportDecryptor` exists in `src/Core/Passport/` — the audit's "absent" needs refining. Checking wiring, config, and routes.

Config grep returned empty — locating the real config path and the doc contradiction.

Now the config parity question and whether a login PAGE (view) exists.

Package does ship a view + routes. Now: the shipped config file, the view, and whether tests touch a real bot.

## Surface table

| Surface | file:line | Verdict |
| --- | --- | --- |
| **Document half** — `help.getFile` download | zero code hits; only a docblock mention at `src/Teleframe/Passport/SecureValueTraversal.php:35` | **ABSENT** — confirmed. No `help.getFile`/`getFile` call anywhere in the Passport path |
| **`SecureData` decrypt** | `src/Core/Passport/PassportDecryptor.php:97` (class), `:163` (`decryptDataCredentials`); AES envelope wired live at `PassportLoginService.php:205` and `PassportAnonymousLoginService.php:359` | **REFUTE the audit's "absent" → PARTIAL.** The decryptor EXISTS and the top-level `EncryptedCredentials` envelope IS on the production path. But the nested per-document `decryptDataCredentials()`/`decryptFileCredentials()` are **never invoked from `src/`** — the code says so itself at `PassportCredentialsVerifier.php:165` |
| **`setPassportDataErrors`** | only `src/Schema/schema/methods-botapi.json:7387` + `botapi-spec.json:9625` (catalog data); zero implementation; docs admit it at `docs/usage/passport.md:43`, `docs/schema/capability-method-matrix.md:188` | **ABSENT** — confirmed. Zero code |
| **Base64 envelope decrypt → validate → nonce → identity** | `PassportLoginService.php:195-222`, `PassportAnonymousLoginService.php:355-379` | **BUILT** — the identity half is complete |
| **Login page / view** | `src/Laravel/resources/views/passport.blade.php`; rendered at `PassportController.php:135` | **BUILT** — a real Blade page exists |
| **Login routes** | `DashboardRoutes.php:182` (`passport/login/start`), `:184` (`passport/login/callback`) | **BUILT, opt-in** — gated by `anonymous_login`, default `false` |
| **Class count** | 51 in `src/Teleframe/Passport/` + 1 in `src/Core/Passport/` | — |

## Config keys read but unused

Every one of the 20 keys in `src/Laravel/config/passport.php` has a live reader. **Zero dead keys** — the parity test at `tests/Passport/PassportConfigConfigParityTest.php:31` pins this. Friction points found instead are near-misses:

- `login_rate_limit` — read at exactly **one** site (`DashboardRoutes.php:171`); a host wiring `PassportController` outside the shipped route group gets no rate limit at all.
- `nonce_store`, `require_password_confirmation`, `nonce_ttl` — 8/2/3 reads respectively: read, but only reachable through the Laravel route group, not via the facade path.
- `require_atomic_nonce`, `public_key`, `bot_id`, `bot_username` — read but **not** in the parity test's `LARAVEL_PUBLISHED_KEYS` list (`:31`), so the contract the test pins is narrower than the config file it describes.

## Login / permission separation verdict

**Correctly separated — the operator's correction is satisfied, with a documented opt-in exception.**

- Host owns the session by default: `PassportLoginService.php:323` and `PassportAnonymousLoginService.php:441` invoke an injected `onLogin` closure and never call `Auth::login` themselves.
- The provider installs a default ride (`PassportServiceProvider.php:429`, `hostLoginRide`) that calls `Auth::guard()->login()` + session regenerate **only when `auth` is bound** (`:439`) — and it is the *same* ride for both the attach and anonymous flows, so Laravel's standard middleware/permissions apply to a Passport session with no separate permission system.
- The package **does** ship a page and routes, but they are the anonymous-login capability, default-off, with rate limiting and unknown-user policy — the escape hatch for "login should happen in the app", not a replacement for it.

**The recorded contradiction at `docs/telegram-passport.md:129`/`:134` is STALE — those line numbers no longer say that.** The file is 286 lines; `:129` is a closing `}`, `:134` is prose about a login button. The real text is at `:252-259`, and it is not a contradiction: it says the package never calls Auth *itself*, while the **default injected ride** does call `Auth::guard()->login()`. Both are true because one is the class and the other is the host-supplied closure. It was self-resolved in `c2dd8621 feat(passport): Telegram Passport can now LOG A USER IN`.

## Evidence

**37 test files, 385 test methods — and not one exercises a real bot.** Zero `markTestSkipped`, zero `getenv()`, zero `curl_`/`fsockopen`/`stream_socket_client` in `tests/Passport/`. All wire traffic runs through `MemoryPassportWire` / `UserScopePassportWire` (53 double usages). The operator's bar was stated **three times** (`.brain/verbatim/2026-10-01-notes.md:855`, `.brain/verbatim/2026-10-02-ingest-flow-vision-and-live-account.md:45`): *"it must work flawlessly"*. That bar has **never been met** — nothing has ever sent a real `message.passport_data.credentials` update to this engine.

**Biggest gap: the document half is a counted stub — `help.getFile` is absent and `SecureData`/`SecureFile` decrypt is reachable only from tests, so any `allowed_types` beyond `personal_details`/`email`/`phone` silently yields a login with no document, and no live-bot test exists to catch it before it reaches your other apps.**
