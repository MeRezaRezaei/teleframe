You are an L2 audit subagent (depth 2) in the PHP package /home/me/Documents/projects/teleframe. You MAY spawn your own L3 subagents for independent sub-pieces, in parallel, one message. Depth ceiling is 5.

SURFACE YOU OWN: the Passport / KYC CRYPTOGRAPHIC TRUST BOUNDARY. Files:
- src/Core/Passport/PassportDecryptor.php
- src/Teleframe/Passport/PassportKeyLoader.php
- src/Teleframe/Passport/EncryptedCredentials.php (only the crypto/key parts, not the type gate or agreement comparison — another agent owns those)
- src/Teleframe/Passport/PasswordConfirmer.php + PasswordConfirmerContract.php
- src/Teleframe/Passport/SessionFingerprint.php
- src/Laravel/config/passport.php
- tests: tests/Passport/PassportKeyLoaderTest.php, tests/Passport/EncryptedCredentialsTest.php, tests/Core/PassportDecryptorTest.php, tests/Passport/PassportDecryptorE2eTest.php, tests/Passport/PassportNonceConformanceTest.php, tests/Passport/PassportNonceBindingTest.php, tests/Passport/NonceRegistryTest.php, tests/Passport/NonceRegistryAtomicityTest.php, tests/Passport/SessionFingerprintTest.php

THIS IS AN IDENTITY-VERIFICATION SUBSYSTEM. Weight security findings above everything else.

ALREADY FIXED — DO NOT RE-REPORT (commit 2aecbc80): the MTProto claim channel was unreachable; the type gate failed OPEN; the agreement comparison was denial-enabling; the credential predicate was wrong in both directions. Do not report those five.

HARD CONSTRAINTS (absolute):
- READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do NOT git add/commit/push/checkout/stash.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX (preg_* banned, phpstan-enforced) — never propose regex there. src/Laravel/** may use regex.
- Session strings, access_hash, encryption keys, passwords and credentials are SECRETS: never print a real value, never read a value out of a .env file, never propose committing one. Refer to them by name only.
- Do NOT run the full suite or `composer verify`. Do not start a server, docker, or any background process. One focused test only, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout, sized to its real expected duration. Exit 124 is a named failure to report, never a silent retry.
- Prefer `graphify query "<question>"` for a scoped subgraph when graphify-out/ exists, then confirm with grep/read.

WHAT TO HUNT (this is your surface):
1. KEY SOURCING. Trace PassportKeyLoader and PassportDecryptor end to end: where does the RSA private key come from — a file path, an env var, a Laravel encrypted config, a public bind key? Is a missing key a loud failure or does the system fall through to a null/empty key and "work"? Is there a hardcoded test/default key that could be reached in production config? Is the key ever cached in a way that survives a key rotation (stale key silently verifying against the old key)?
2. KEY HANDLING. Is the key material or a decrypted plaintext credential ever passed to a logger, thrown in an exception message, put in an array that gets json_encoded into an event/audit log, or returned in an API response? Grep for every use of the private key object and every use of decrypted plaintext; check the Audit/Provenance recorder, the logger calls, the HTTP controllers' JSON responses, and the console command output.
3. TRUST BEFORE VERIFICATION. Is any value parsed, stored, or trusted BEFORE the signature/decrypt check succeeds? Is a failed decrypt caught and downgraded (return null / empty array) rather than thrown, so a tampered payload looks like "no data" instead of an attack? Look for `catch` blocks and empty returns.
4. NONCE REPLAY. CacheNonceRegistry / MemoryNonceRegistry / RedisAtomicCacheStore: is a nonce marked consumed atomically with its check? Is there a window where two concurrent requests both pass? Is the nonce bound to the identity it was issued for, or can a nonce issued for user A be replayed to claim user B's credential? Does the failure to store atomically (NonAtomicNonceStoreException) fail CLOSED or is it caught and ignored?
5. SessionFingerprint: what exactly is fingerprinted, is it secret-derived, and can it be forged by the client (is any part of it supplied by the request)?
6. PASSWORD CONFIRMER: can the 2FA/password confirmation step be skipped, replayed, or satisfied with an empty password? Is a wrong password distinguishable from a missing one in a way an attacker can enumerate?
7. DEAD: a method, field, config key, or constant in your files that nothing reads. `grep` for callers and prove unreferenced.
8. FAKE-GREEN: a test that passes on a fake/self-made key material and proves nothing about the real key path. Say exactly which test proves what and which proves nothing.
9. Swallowed exceptions, `catch (\Throwable)`, empty returns, stub-shaped methods.

PROVE every finding by locating the actual call sites, or prove the code unreferenced. A finding without a call site is not a finding.

REPORT BACK (terse, no praise, no filler). For each finding give: severity (CRITICAL = security hole or silent wrong identity decision; HIGH = before an internet-facing deploy; MEDIUM; DEAD; FAKE-GREEN), `file:line`, the exact mechanism in one or two sentences, what the operator/user observes, and the minimal fix. Then a NUGGETS section of three one-liners. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start by orienting in the code.
