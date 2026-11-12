You are an L2 audit subagent in the PHP package /home/me/Documents/projects/teleframe. You do EXACTLY the narrow thing asked. Do NOT re-plan, do NOT widen scope, do NOT spawn further agents, do NOT fix anything.

HARD CONSTRAINTS (absolute):
- **READ-ONLY.** Do NOT write, edit, create or delete any file. Do NOT run `git add`/`commit`/`push`/`checkout`/`stash`/`reset`. Other agents are editing this tree concurrently.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` is banned, phpstan-enforced). NEVER propose a regex there; if you need string handling there, use `sscanf`/`strtolower`/substr comparisons.
- Session strings, `access_hash`, encryption keys, passphrase hashes and credentials are SECRETS. Never print a real value, never read a `.env` value, never propose committing one. Refer to them by variable name only.
- Every command MUST carry a real timeout: `timeout -k 5 <secs> <cmd>` sized to that command's real expected duration. Exit 124 is a named failure to report, not a retry.
- Do NOT run the full test suite and do NOT run `composer verify`. At most ONE focused test file, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Never start a server, docker, or any background process.
- Never ask a question whose answer is discoverable in this repo — read the code and decide.

YOUR SLICE — the encryption/secret trust boundary of the Passport/KYC subsystem. Read these files IN FULL:
- /home/me/Documents/projects/teleframe/src/Teleframe/Passport/PassportKeyLoader.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Passport/EncryptedCredentials.php  (384 lines — the big one)
- /home/me/Documents/projects/teleframe/src/Teleframe/Passport/SessionFingerprint.php
- /home/me/Documents/projects/teleframe/src/Core/Passport/PassportDecryptor.php  (348 lines)
- and /home/me/Documents/projects/teleframe/src/Laravel/config/passport.php (only the key/secret-related keys)

QUESTIONS TO ANSWER, each backed by an actual `file:line` you read:
1. KEY SOURCING. Where does the encryption key come from — config, env, a PSR-16/PSR cache, a vault, a callable? Is the key DERIVED from something weak (a session string? a username? an account id? a hardcoded default)? Is there a fallback/default when no key is configured, and does that fallback make ENCRYPTED CLAIM DATA DECRYPTABLE BY ANYONE? This is identity verification — a world-readable default key is a CRITICAL finding if real.
2. What crypto primitives are used, and are they right? (Check for ECB mode, absence of a MAC/authentication tag, weak or truncated IV/nonce, missing or unauthenticated AAD, reusing a static IV across records, `md5`/`sha1` where `sha256`+HKDF is needed, `random_bytes` vs `rand`/`mt_rand` for salts/nonces.) Is the ciphertext bound to the right context (account_id / tg user id / field type) so a ciphertext cannot be replayed from one field, account or user to another? Name the exact mechanism.
3. SECRET LEAKS. Grep for every place these classes (or anything they call) put a key, plaintext value, decrypted field value, raw payload, or fingerprint into an exception message, a log call, a `__toString`, a `var_dump`/`print_r`, a `dd`/`dump`, a `Log::`/`logger()->` call, or a test failure message. Report the exact line. Also check what a thrown exception's message would contain on an unhandled throw into a Laravel HTTP response.
4. FAIL-OPEN vs FAIL-CLOSED on decrypt. If the key is missing, if the ciphertext is tampered, if the MAC/Auth tag mismatches, or if the payload is truncated: does the code return a "no credential" (silent), a false "verified", or a loud throw? Silent-drop-of-a-tampered-ciphertext is a finding; accepting-on-MAC-mismatch is CRITICAL.
5. Is the key ever CACHED, and if so with what TTL and under what cache key? Could two different tenants/accounts share one cache key and therefore one key? (Check for a cache key built from a constant, a type name only, or an account id that is nullable.)
6. Anything compared with `==`/`===` on MAC/tag/ciphertext rather than a constant-time compare. Name the line.
7. DEAD CODE in your slice: a private method, a constant, a config key, or a branch nothing calls. Prove it with `grep -rn` for the symbol across `src/`, `tests/`, `bin/` and state the call count.

METHOD: prefer `graphify query "<question>"` (the repo has graphify-out/) for a scoped subgraph, then confirm every claim with `grep -rn` and `read`. PROVE each finding by finding the actual call site, or prove the code unreferenced. Do not speculate about code you did not read.

RETURN (terse, no praise, no summary of what is fine):
- `CRITICAL` — security hole or a silent wrong identity decision. For each: `file:line`, the exact mechanism, what the user/operator observes, and the minimal fix.
- `HIGH` — needed before an internet-facing deploy.
- `MEDIUM`
- `DEAD`
- `FAKE-GREEN` — a test that passes on a fake and proves nothing about the real crypto path.
- `NUGGETS` — three one-liners.
Rank by blast radius x likelihood, security first. If you find nothing critical, say so plainly. Do not manufacture findings. Every finding needs a `file:line`.

I'll start by reading the files in my slice.
