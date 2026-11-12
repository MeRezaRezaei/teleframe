READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe (Laravel package + raw MTProto engine).

YOU ARE LEVEL 3. You own EXACTLY ONE narrow sub-slot: THE RESTORE PATH — how a stored session string is read back and turned into a live client, and what happens when it is corrupt/truncated/wrong-shape. You must NOT audit durable storage internals, re-auth flows, retry/backoff loops, or console command UX — other agents own those. Do not widen. You may spawn your own subagents (level 4) if you find genuinely independent sub-slots.

ABSOLUTE CONSTRAINTS:
- READ-ONLY. Never write/create/edit/delete any file. Never run git commit/add/push. Deliverable is a text report only.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX (phpstan bans preg_* there). Never propose regex there. src/Laravel/**, src/Schema/**, src/Bot/** may use regex.
- Session strings and API credentials are SECRETS. Never print a real session value, never read .env, never quote actual credential literals. You may quote CODE that handles them.
- Do NOT run the full test suite, composer verify, or any docker/S3/background process. One focused test only if truly needed: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- EVERY shell command MUST be wrapped: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you report, never a silent retry.

KNOWN CONTEXT: src/Core/MTProto/SessionData.php::importString() does base64_decode(strict) -> explode(':') -> throws InvalidArgumentException on bad base64 or count($parts) < 4. NOTE the bug surface: the inner authKey base64_decode at line 59 is NOT strict, and there is NO validation of authKey length (should be 256 bytes) or dcId range. Assess the consequences.

SCOPE — read:
- src/Laravel/Services/TeleframeClient.php (all four entry points: user / fromSession / bot / botMtproto)
- src/Core/Services/UserAccountScope.php
- src/Laravel/Services/ReadOnlyScope.php, RelayScope.php, RelaySessionResolver.php, RelayFactory.php, RelayActiveAccount.php
- src/Core/MTProto/Connection/EncryptedConnection.php + Client.php (how the imported SessionData is installed into the connection; is authKey validated? is msgId/seqNo re-synced?)
- src/Teleframe/Control/RelayFrameDialBridge.php if present, src/Teleframe/Passport/AuthorizationImporter.php + ExportedAuthorization.php + SessionFingerprint.php
- tests/: grep for tests covering fromSession, importString, SessionData, auth service, scope resolution. Report WHICH session-restore test files exist and exactly what they assert (file:line). Is the fromSession path exercised at all?

ANSWER PRECISELY, each with file:line evidence:
1. Is there a real code path that reads a stored session and builds a live client? Name the entry point(s) and file:line. Is it exercised by a test? Cite the test file:line, or state plainly NO TEST EXISTS.
2. Corrupt/truncated session: trace exactly what happens. Does an exception propagate to the caller, is it caught and turned into a broken client, or is it silent? Note that a 4-field string with an empty/short authKey passes importString() — what does EncryptedConnection/Client then do (handshake attempt? immediate throw? infinite retry?).
3. Is the auth key ever length-validated (256 bytes expected) anywhere? Cite file:line or state none.
4. serverSalt / serverTimeDelta / seqNo handling on restore: is a stale or missing salt detected, or does the client just proceed and get runtime RPC errors? Cite file:line.
5. Is a stored session ever MIGRATED/formatted-checked at read time (version marker in the exported string)? Cite file:line or state none.

OUTPUT FORMAT: terse bullets with file:line. No praise, no filler, no summary of what you read. Separate "WORKS" (one line each) from "PROBLEMS" (each: file:line, symptom in one sentence, MINIMAL concrete fix). Order PROBLEMS by blast radius, worst first.

I'll start by reading the core files in scope.

`RelayFrameDialBridge.php` is absent despite AGENTS.md documenting it. Reading core files.

Found a silent-corruption path already at `TeleframeClient.php:140`. Reading the connection layer.

Now the connection layer, plus I'll fan out two independent read-only sub-slots (test survey, Passport/relay side) to level-4 agents.

Core analysis done. Collecting the two level-4 subagents.

One correction to verify before reporting: whether the mutated session gets written back to storage (determines P1 severity).

Both level-4 agents collected. One subagent claim corrected by direct test: non-strict `base64_decode` never returns `false` (returns `""`/partial), so there is no `TypeError` — a silently short key.

---

# RESTORE-PATH AUDIT

## WORKS
- `src/Laravel/Services/TeleframeClient.php:189-202` — `fromSession()` → `user()` is a real read-back entry point; `userFromVault()` :280-294 and `RelaySessionResolver.php:112-123` (vault→client) reach the same `user()` seam.
- `src/Laravel/Services/TeleframeClient.php:167-176` — `forAccount()` is a clean alias, no divergent logic.
- `src/Core/MTProto/SessionData.php:28-39` / `:97-107` — export/import round-trip preserves `dcId`, `userId`, `serverTimeDelta`, `serverSalt` byte-stably.
- `src/Core/MTProto/Connection/EncryptedConnection.php:109` — persisted `serverSalt` is carried into the new connection, so a valid salt survives reconnect.
- `src/Core/MTProto/Connection/EncryptedConnection.php:339-340, 461, 636-639` — a stale salt is self-healed on the live path: one resend with `new_server_salt`, then `RuntimeException` (`:377`, `:478`). No infinite retry.
- `src/Core/MTProto/Connection/EncryptedConnection.php:968-972` — the refreshed salt is mirrored back onto the shared `SessionData`, so the fix is persistable.
- `src/Laravel/Services/RelayActiveAccount.php:81-89` — persists only `{account_id, dc_id, label, switched_at}`; **no session string is written to PSR-16**.
- `src/Laravel/Services/RelayScope.php:18-21` — deliberately carries only `client` + `dcId`; the session string stays inside the resolver.
- `src/Laravel/Services/RelaySessionResolver.php:55-61` — a *missing* session throws a clear `RuntimeException` and echoes no credential.
- `src/Teleframe/Passport/AuthorizationImporter.php` (`fromResponse` :41-51, `import` :58-66) — every malformed-payload branch **throws** `PassportLoginException`; never silently accepted.
- `src/Teleframe/Passport/SessionFingerprint.php:45-55` — digests a Laravel/browser session id, never the MTProto auth key.

## PROBLEMS

**1. `src/Laravel/Services/TeleframeClient.php:140` — a corrupt stored session string is silently reinterpreted as a raw auth key, destroying the account's authorization instead of erroring.**
Verified: for `"not-base64-!!!"`, valid-base64-without-colon, or any garbled blob, `str_contains(base64_decode($s, true) ?: '', ':')` is `false`, so control falls to `:143-147` and the entire corrupt string becomes `authKey`. Then `src/Core/MTProto/Client.php:478` sees `strlen !== 256` and runs a **full DH handshake** (`:482-497`), and `absorbGeneratedKey` `:511-515` **overwrites the session in place with a brand-new unauthorized key** while leaving `userId` intact. Net effect: no exception, no warning (only an `info` `teleframe.mtproto.handshake.ok` at `:485`), a scope that still claims to be bound to the account, and every authenticated RPC failing later as an opaque `AUTH_KEY_UNREGISTERED`. Same defect duplicated at `:252` for `botMtproto()`.
*Minimal fix* (Laravel — no regex needed): in `user()`, replace the `str_contains` heuristic with an explicit discriminator — `if (strlen($s) === 256) { raw key } else { SessionData::importString($s); }` and let `InvalidArgumentException` propagate. Raw-key callers already pass exactly-256-byte keys (`tests/Laravel/TeleframeClientTest.php:77`).

**2. `src/Core/MTProto/Client.php:478` — "no key yet" and "corrupt key" are indistinguishable, so corruption is silently self-healed by re-handshake.**
`if (strlen($authKey) === 256) return;` treats a 3-byte or 9-byte key as equivalent to a fresh session. This is the amplifier that turns problem 1 from a visible error into silent de-authorization.
*Minimal fix* (Core — no regex): `if ($this->session->authKey === '' || strlen($this->session->authKey) === 256) { return $this->session; }` followed by `throw new RuntimeException('MTProto: corrupt session — auth key is neither empty nor 256 bytes.')`. Empty stays legal because the login flow legitimately handshakes first.

**3. `src/Core/MTProto/SessionData.php:59` — the auth key is decoded non-strictly and never length-checked, so a 4-field string with a corrupt key segment imports as a valid `SessionData`.**
Verified: `base64_decode("!!!!")` returns `""` (not `false`), and `importString` on `dcId:authKey::userId:delta` yields `authKeyLen=0`; on `2:QUJD:123:0` yields `authKeyLen=3`. Both return normally. A zero-length or 3-byte key is indistinguishable from a real one until the wire.
*Minimal fix* (Core — no regex): after `:59`, `$key = base64_decode($parts[1], true); if ($key === false || ($key !== '' && strlen($key) !== 256)) { throw new InvalidArgumentException('Session auth key is not 256 bytes.'); }`. Allow `''` so pre-auth sessions still import.

**4. `src/Core/MTProto/SessionData.php:58` — `dcId` is cast with no range check, so a corrupt `dcId` silently mis-routes to the wrong datacenter.**
Verified: `dcId: 99` imports fine; `src/Core/MTProto/Client.php:549-551` then does `DC_IPS[99] ?? DC_IPS[2]`, silently connecting to **DC 2 with a key belonging to DC 99** — an unrecoverable `AUTH_KEY_UNREGISTERED` that looks like a credential problem.
*Minimal fix* (Core — no regex): `$dcId = (int) $parts[0]; if ($dcId < 1 || $dcId > 5) { throw new InvalidArgumentException('Session dcId out of range.'); }`.

**5. `src/Core/MTProto/Connection/EncryptedConnection.php:104-110` — the connection constructor accepts any `SessionData` with zero key validation, and problem 3/4 reach it unfiltered.**
It copies `serverSalt` and nothing else; there is no gate between "a `SessionData` object exists" and "this key is usable".
*Minimal fix* (Core — no regex): keep the constructor dumb but have `Client::connectEncrypted` (`src/Core/MTProto/Client.php:523`) assert `strlen($session->authKey) === 256` before constructing, so a direct `new EncryptedConnection(...)` caller cannot bypass the guard either.

**6. `src/Core/MTProto/SessionData.php:30-36, 57-63` — the exported string has no version marker and no `seqNo`, so the format is unmigratable and `seqNo` is dead data.**
`exportString()` writes 5 fields and never `seqNo`; `importString()` never reads it. `EncryptedConnection` never consumes it either — `contentCounter` is always initialized to `-1` (`:95`) and wire seq always comes from `nextContentSeqNo()`/`nextContainerSeqNo()` (`:329`, `:451`), and msgId is time-derived (`:954`), not restored. So a stored session silently loses any seq continuity, and there is no field that could ever signal a format change.
*Minimal fix* (Core — no regex): append a 6th field `formatVersion` (`exportString` `:30-36`) with `importString` reading `$parts[5] ?? 1` (`:57-63`) and throwing on an unknown version; either round-trip `seqNo` or delete the field so it stops implying a guarantee it does not provide.

**7. `src/Laravel/Services/TeleframeClient.php:140` vs `src/Core/MTProto/Client.php:252-254` — the same corrupt session yields opposite error behaviour in offline vs live mode.**
Offline mode throws `RuntimeException('Session AuthKey is required…')` — a message that blames a missing key, not a corrupt session. Live mode silently re-handshakes. An operator debugging in dry-run gets a misleading error while production silently loses the session.
*Minimal fix*: with fix #1/#2 in place both modes throw at construction; no extra work needed. Note this is the only place the corrupt-session case currently produces *any* error at all.

**8. `tests/` — the corrupt/truncated-session path has ZERO coverage; both `importString` throws are unasserted.**
`src/Core/MTProto/SessionData.php:49` and `:54` are never asserted anywhere. All three `importString` call sites in the suite pass well-formed output: `tests/Core/MTProto/SessionDataArrayTest.php:58`, `tests/Core/Wire/KeepaliveTest.php:292` and `:299` (a *valid* legacy 4-field string, not a truncated one). `fromSession` itself is exercised exactly once, happy-path only: `tests/Laravel/TeleframeClientTest.php:103` (call at `:119`, asserts `userId`/`dcId`/`authKey` round-trip `:121-123`). No test feeds a non-empty non-256-byte key into `src/Core/MTProto/Client.php:478`; the only short-key tests use `authKey: ''` (`tests/Core/Wire/ClientLiveModeTest.php:69`). `tests/Vault/VaultClientTest.php:32` actively **locks in** the problem-1 fallback: it stores `'session' => 'sess-main'` and asserts it becomes the authKey verbatim, so a 9-byte garbage string is enshrined as a passing case.
*Minimal fix*: add one table-driven test over `{bad base64, 1/2/3 fields, empty authKey segment, non-numeric dcId, dcId 99, 3-byte authKey}` asserting `InvalidArgumentException` from both `SessionData::importString()` and `TeleframeClient::fromSession()`; then change `tests/Vault/VaultClientTest.php:25` to store a real 256-byte key so it stops pinning the fallback branch.

**9. `src/Core/Services/UserAccountScope.php:32, 38-41, 46-53` + `src/Laravel/Services/RelayScope.php:19` — the auth key is reachable unguarded from any relay terminal's public surface.**
`$scope->session` is a public promoted `SessionData`, plus `getSession()` and `__get('session')`; `SessionData::$authKey` is public (`src/Core/MTProto/SessionData.php:17`) and `exportString()` re-derives the whole credential. So `$relayScope->client->session->authKey` is one property read away, and `AccountRelay::scope()` (`src/Teleframe/Control/AccountRelay.php:51-54`) hands the holder out verbatim. This defeats the deliberate care shown in `RelaySessionResolver.php:22-25` ("the session string stays internal to this class") — the resolver protects the string, then the scope republishes the key.
*Minimal fix* (Core — no regex): make `UserAccountScope::$session` non-public and expose only `getSession()` for internal callers, or drop the `__get('session')` magic accessor at `:46-53`, which is the widest leak and has no test pinning it.

**10. `AGENTS.md` documents `src/Teleframe/Control/RelayFrameDialBridge.php` — the file does not exist.**
`ls src/Teleframe/Control/` shows no such file, and no `RelayFrameDialBridge` class exists anywhere in `src/`. The docblock claiming it provides `lazy()`, `withFramePump()`, `swapScopeResolver()` and `RelayFactory::bridgeFor()` describes an absent class, so a reader auditing the restore path will look for a seam that does not exist.
*Minimal fix*: reconcile `AGENTS.md`'s `Control` row against `src/Teleframe/Control/` (either the file is unwritten work, or the doc is stale).

**11. `src/Teleframe/Control/RelayTerminal.php:60-69, 82-94` + `src/Laravel/Services/RelayActiveAccount.php:93` — a corrupt session is not detected at switch time; detection is deferred to the first outbound message.**
`switchFor()` returns a fully-constructed terminal, so the operator gets a successful switch response for an account whose stored session is garbage, and the failure surfaces later as an unrelated-looking RPC error.
*Minimal fix* (Laravel — no regex): have `RelaySessionResolver::forAccount()` (`src/Laravel/Services/RelaySessionResolver.php:47-71`) parse the session eagerly via `SessionData::importString()` (replacing the client factory's string hand-off at `:122`) so a corrupt string throws at switch, keeping the session string out of the returned `RelayScope`.
