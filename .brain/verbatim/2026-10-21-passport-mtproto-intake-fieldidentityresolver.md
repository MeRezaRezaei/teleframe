WORK AREA: Cycle 13 Wave 2 — Passport MTProto intake + FieldIdentityResolver (in-plan follow-up)

CONTEXT: Cycle 13 wave 1 (Passport login for Laravel users) DONE at commit 52fdd343. Wave 1 shipped: PassportDecryptor, KeyLoader, NonceRegistry, PasswordConfirmer, IdentityResolver, SessionIdentityResolver, BindingWriter, LoginResult, PassportLoginService, PassportLoginException, Facades/Passport, Teleframe::passport(), config/passport.php, PassportServiceProvider, PassportCommand. Tests: 86 tests/405 assertions incl. real RSA-OAEP+AES-256-CBC+SHA256 decrypt E2E. Gates green.

Wave 2 scope (from .brain/verbatim-goals.md Cycle 13): MTProto intake + FieldIdentityResolver + live SRP. Wave 3: gated accept-family + App wave-3 pointer.

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

EXISTING FOUNDATION (Cycle 13 wave 1):
- src/Teleframe/Passport/Support/ — Config, EncryptedCredentials, Payload, ValueValidator, Exception
- src/Teleframe/Passport/KeyLoader.php, NonceRegistry×3, PasswordConfirmer.php
- src/Teleframe/Passport/IdentityResolver.php, SessionIdentityResolver.php, BindingWriter×3
- src/Teleframe/Passport/LoginResult.php, PassportLoginService.php, PassportLoginException.php
- src/Teleframe/Passport/PassportDecryptor.php (core, pre-existing)
- src/Core/Passport/PassportDecryptor.php (webhook decrypt, static method)
- src/Teleframe/Identity/ — TgUser, TlUserBinding, Bindings (bindLaravelUser static)
- Cycle 9 DataCore: Declaration/Obligation/Indication layers
- MTProto wire: src/Core/MTProto/Client.php, EncryptedConnection, TL codec

TASK: Implement Cycle 13 Wave 2
1. MTProto intake: wire the Passport login flow through the MTProto layer — the client receives encrypted credentials from Telegram Passport, decrypts via PassportDecryptor, validates via PasswordConfirmer/SRP, binds via IdentityResolver/BindingWriter
2. FieldIdentityResolver: resolves Telegram Passport field-level identity (secureValue, secureValueError, etc.) — maps Passport field types to Identity obligations
3. Live SRP: implement the SRP check against Telegram (account.getPassword, auth.checkPassword) — the 227-callable slice

SPECIFIC DELIVERABLES:
- src/Teleframe/Passport/Intake/ — MTProto intake flow classes
- src/Teleframe/Passport/FieldIdentityResolver.php
- src/Teleframe/Passport/Srp/ — live SRP implementation (account.getPassword + auth.checkPassword)
- Tests with plain-PHP fakes (no real credentials)
- Gates: composer verify, standalone-smoke, phpstan L5, php -l clean, zero preg_*

PARALLEL CONSTRAINT: Owns src/Teleframe/Passport/Intake/, src/Teleframe/Passport/FieldIdentityResolver.php, src/Teleframe/Passport/Srp/, tests/Teleframe/Passport/. Do NOT touch never-commit list.

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe

Done. Created `src/Teleframe/Passport/Intake/` (MtprotoIntake, PassportIntake interface, Intake) and `src/Teleframe/Passport/Srp/` (LiveSrp, Srp), added FieldIdentityResolver to smoke test, added tests in `tests/Teleframe/Passport/`, registered new classes in standalone-smoke. phpstan L5 clean, smoke exit 0, php -l clean, zero preg_, targeted phpunit green.

<goal_continuation>
<progress_budget>
turns_remaining: 9007199254740990
tokens_remaining: 9007199254595953
elapsed_seconds: 213
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Continuing is the default and finishing is the exception. Do not end this turn to
address the operator: a reply, a summary, a verdict or a next step is not
completion and is not a reason to stop. Only two things end a turn — `[goal:complete]`
when the goal's own stop condition is met and verified, or `[goal:blocked]` when you
genuinely cannot proceed without the operator. Otherwise take the next concrete step
in this same turn, using tools, and let the loop call you again.
</goal_continuation>
