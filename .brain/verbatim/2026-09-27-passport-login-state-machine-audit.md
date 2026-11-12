You are an L2 read-only audit subagent (depth 2) in the PHP package /home/me/Documents/projects/teleframe. You own ONE narrow slice: the Passport LOGIN STATE MACHINE and the nonce / pending-login registries. You may spawn a few L3 helpers if a sub-question is separable. You MUST NOT write, edit, create, stage, commit, push, checkout or stash ANY file. Read-only. Other agents are editing the tree concurrently.

HARD CONSTRAINTS (absolute):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED (phpstan enforces). Never propose regex there. `src/Laravel/**` MAY use regex.
- Session strings, `access_hash`, encryption keys, API credentials are SECRETS: never print a real value, never read a `.env` value.
- NEVER run the full test suite or `composer verify`. Never start a server, docker, or any background process. One focused test at most: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command must carry a real timeout, e.g. `timeout -k 5 20 grep ...`.
- Never ask a question whose answer is discoverable in this repo — read it and decide.

THIS IS AN AUTHENTICATION STATE MACHINE. Wrong transitions here = account takeover or a permanent lockout. Weight findings accordingly.

FILES IN YOUR SLICE (read all fully):
- src/Teleframe/Passport/PassportLoginService.php
- src/Teleframe/Passport/PassportAnonymousLoginService.php
- src/Teleframe/Passport/PassportWireLogin.php
- src/Teleframe/Passport/PassportWireContract.php
- src/Teleframe/Passport/UserScopePassportWire.php
- src/Teleframe/Passport/MemoryPassportWire.php
- src/Teleframe/Passport/PasswordConfirmer.php + PasswordConfirmerContract.php + PasswordRequiredException.php
- src/Teleframe/Passport/PendingLoginRegistry.php + CachePendingLoginRegistry.php + MemoryPendingLoginRegistry.php + PendingLoginTicket.php + PendingLoginBinding.php
- src/Teleframe/Passport/NonceRegistry.php + CacheNonceRegistry.php + MemoryNonceRegistry.php + AtomicCacheStore.php + RedisAtomicCacheStore.php + NonAtomicNonceStoreException.php
- src/Teleframe/Passport/SessionFingerprint.php, SenderUserId.php, IdentityResolver.php, SessionIdentityResolver.php, FieldIdentityResolver.php
- src/Teleframe/Passport/LoginResult.php, PassportLoginException.php
- tests: tests/Passport/PassportLoginServiceTest.php, tests/Passport/PassportAnonymousLoginServiceTest.php, tests/Passport/PassportWireLoginTest.php, tests/Passport/NonceRegistryTest.php, tests/Passport/NonceRegistryAtomicityTest.php, tests/Passport/PendingLoginRegistryTest.php, tests/Passport/PasswordConfirmerTest.php (if it exists), tests/Passport/SessionFingerprintTest.php, tests/Passport/SenderUserIdTest.php, tests/Passport/UserScopePassportWireTest.php, tests/Passport/PassportNonceConformanceTest.php, tests/Passport/PassportNonceBindingTest.php, tests/Passport/PassportSessionBindingTest.php
- Most tests use a `FakeUserScope`. FIND IT (`timeout -k 5 20 grep -rn 'class FakeUserScope' tests/`) and establish exactly what it fakes. Say precisely which claims it makes unprovable.

QUESTIONS TO ANSWER — prove each by quoting the exact line AND its call site, or prove unreferenced with an empty grep:
1. **STATE MACHINE DOUBLE-ADVANCE.** Enumerate every state transition (nonce issued → consumed, ticket created → consumed, password required → provided, hash submitted → verified, anonymous login started → completed). For EACH: can it be performed twice? Is consumption ATOMIC (check-then-act vs a single atomic Redis op — see `RedisAtomicCacheStore` and `NonAtomicNonceStoreException`)? Is a nonce/ticket ever DELETED before it is fully validated, so a validation failure burns it (a self-inflicted denial)?
2. **SESSION BINDING.** `SessionFingerprint` + `SenderUserId` + `IdentityResolver`/`SessionIdentityResolver`/`FieldIdentityResolver` — what exactly is the payload bound to, and can a valid payload captured from session X be replayed under session Y? Is the fingerprint derived from a value an attacker can influence or read (e.g. user-agent only, or a value present in the request body)?
3. **IDENTITY CONFUSION.** If the encrypted payload names a DIFFERENT user than the session the request arrives on, what is the outcome? Is there a check, and is it a HARD failure or a preference? Trace the actual comparison.
4. **PASSWORD CONFIRMATION.** Can the 2FA/password confirmation step be SKIPPED? Is `PasswordRequiredException` caught and turned into a retry, or does it escape? Is the confirmed password ever stored/logged?
5. **ATOMICITY FALLBACK.** `NonAtomicNonceStoreException` — what is the CALLER's response when the store is non-atomic? If it degrades to an in-memory registry while running multi-node, do nodes share nonce state? Trace what actually happens.
6. **SILENT CATCHES.** List every `catch (\Throwable)`, bare `catch`, and empty-return in your slice. Judge each for whether it hides a security-relevant failure.
7. **DEAD CODE.** Any method, interface method, constant, or exception in your slice with zero callers across src/ and tests/. Note specifically whether `MemoryPassportWire` / `MemoryNonceRegistry` / `MemoryPendingLoginRegistry` are reachable from PRODUCTION code paths (grep the service provider and any non-test binding) or exist only for tests.
8. **FAKE-GREEN.** Name explicitly: which real-MTProto behaviour is UNPROVEN because everything runs through `FakeUserScope` / `MemoryPassportWire`? Specifically: is the actual `auth.authorizationSignUp`/`SignIn` RPC request shape, the `request`/hash round-trip, the `dcId`/layer, and the real "user declined / hash invalid" Telegram error mapping ever exercised? 

OUTPUT FORMAT — terse, no praise. For each finding:
- Severity: CRITICAL / HIGH / MEDIUM / DEAD / FAKE-GREEN
- `file:line` (exact)
- The exact mechanism (quote the offending line)
- What the user/host actually observes
- The minimal concrete fix (a specific edit, not a direction)
If a suspicion is unfounded, one line under `RULED OUT:`. If you find nothing critical, say so plainly.
Return ONLY the report text as your final result.

I'll start by reading all files in the slice.
