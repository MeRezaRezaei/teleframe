You are an L2 audit agent in the PHP package /home/me/Documents/projects/teleframe. READ-ONLY: do not write/edit any file, no git add/commit/checkout/stash. Another agent is editing the tree. NEVER print a real secret value, never cat .env. Every command gets `timeout -k 5 N`. Do NOT run the full test suite or composer verify. Do not start servers.

YOU ARE LEVEL L2. Do exactly the narrow thing asked. Do not re-plan, do not widen scope, do not spawn further subagents.

SUB-SURFACE: Passport CRYPTO / NONCE / SESSION TRUST BOUNDARY. Read these files in full:
- src/Core/Passport/PassportDecryptor.php
- src/Teleframe/Passport/PassportKeyLoader.php
- src/Teleframe/Passport/EncryptedCredentials.php
- src/Teleframe/Passport/NonceRegistry.php
- src/Teleframe/Passport/CacheNonceRegistry.php
- src/Teleframe/Passport/MemoryNonceRegistry.php
- src/Teleframe/Passport/NonAtomicNonceStoreException.php
- src/Teleframe/Passport/AtomicCacheStore.php
- src/Teleframe/Passport/RedisAtomicCacheStore.php
- src/Teleframe/Passport/SessionFingerprint.php
- src/Teleframe/Passport/SenderUserId.php
- src/Laravel/config/passport.php
Corresponding tests: tests/Core/PassportDecryptorTest.php, tests/Passport/PassportKeyLoaderTest.php, tests/Passport/EncryptedCredentialsTest.php, tests/Passport/NonceRegistry*.php, tests/Passport/SessionFingerprintTest.php, tests/Passport/SenderUserIdTest.php, tests/Passport/FakeAtomicCacheStore.php, tests/Passport/SpecCredentialFactory.php

QUESTIONS TO ANSWER (security weighted highest):
1. KEY SOURCING: where does the passport RSA private key come from? Is it read from a file path, env, or a host-provided callback? What happens on a missing/unreadable/malformed key — throw, or silently return something? Can a fallback/default key be silently used (e.g. a test key, or a hardcoded value) in production? Is a key passphrase handled/logged? Does any error message or exception message embed key material, PEM bytes, or a passphrase?
2. Is the key or any credential ever logged, var_dumped, put in an exception message, or returned in a debug/toArray path? Grep for error paths.
3. Encrypt-then-decrypt: is there a MAC/integrity check on the decrypted payload, or is it a bare RSA/private-decrypt? Can a tampered ciphertext decrypt to garbage without detection? Is any value trusted before verification?
4. NONCE REGISTRY: read CacheNonceRegistry and RedisAtomicCacheStore. Is nonce consumption ATOMIC (single round trip / Lua / WATCH / SETNX-style), or read-then-delete (a TOCTOU race letting one nonce be used twice)? Is the memory impl a legitimate in-memory stand-in (mark it FAKE-GREEN if tests rely on it for the security property)? Is there a TTL/expiry on nonces, and can an expired/absent nonce be treated as "fresh"? Can NonAtomicNonceStoreException be swallowed anywhere?
5. SESSION FINGERPRINT / SenderUserId: what binds a passport payload to a session? Is the fingerprint derived from something an attacker controls (e.g. a client-supplied value, a user id, an IP the user can change)? Can the same payload be replayed from a different session? Read every call site of the fingerprint builder and of SenderUserId (grep) to prove who supplies the inputs.
6. Any swallowed `catch (\Throwable)`, empty return, TODO, or stub-shaped method in these files.
7. DEAD CODE: for every public method/constant/config key in these files, grep for callers across src/ and tests/. Report ones with zero callers.

Note: `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (preg_* banned, phpstan-enforced) — never propose a regex there. Config for zero-regex is src/Laravel/**.

Return a TERSE structured report: `CRITICAL` (file:line, what happens, what the user observes, minimal concrete fix), `FRICTION`, `DEAD` (with proof of zero callers), `FAKE-GREEN`. Every finding must be proven by an actual call site or an actual zero-caller grep. No praise, no file-tree summary. If nothing critical, say so plainly.

I'll read the files in full.

Now reading the core files.

Now the nonce registry family.

Now the call-site proofs. Grepping for key sourcing, fingerprint/SenderUserId consumers, and swallowed throws.
