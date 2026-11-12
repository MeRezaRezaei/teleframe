YOU ARE LEVEL 4. You report to a level-3 auditor. You own EXACTLY ONE narrow sub-slot: the PASSPORT + RELAY SCOPE read-back surfaces in /home/me/Documents/projects/teleframe (Laravel package + raw MTProto PHP engine) — i.e. the code that reads a STORED session string back out of storage and turns it into a live client, in these files ONLY:
  - src/Teleframe/Passport/AuthorizationImporter.php
  - src/Teleframe/Passport/ExportedAuthorization.php
  - src/Teleframe/Passport/ImportedAuthorization.php
  - src/Teleframe/Passport/AuthorizationExporter.php
  - src/Teleframe/Passport/SessionFingerprint.php  (if a file with that name or a class named SessionFingerprint exists anywhere in src/, find it)
  - src/Laravel/Services/RelayScope.php
  - src/Laravel/Services/ReadOnlyScope.php
  - src/Laravel/Services/RelayFactory.php
  - src/Laravel/Services/RelayActiveAccount.php
  - src/Teleframe/Control/RelaySession.php, RelaySessionRegistry.php, AccountRelay.php, RelayTerminal.php
  - src/Core/Services/UserAccountScope.php

ABSOLUTE CONSTRAINTS (violating any is a failure):
- READ-ONLY. Never write, create, edit, delete any file. Never run git add/commit/push. Do NOT create report files. Deliverable is your final message text only.
- Do NOT run the test suite, composer verify, phpstan, or any docker/redis/postgres/S3/background process. Reading files only.
- EVERY shell command MUST be wrapped in a timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report, never a silent retry.
- Session strings and API credentials are SECRETS: never read .env, never print a real session value, never quote an actual credential literal. You may quote CODE that handles them (variable names, function signatures, message strings).
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX (phpstan bans preg_* there). If you see a preg_* in those paths, report it as a finding. src/Laravel/** MAY use regex legitimately.
- Do NOT widen scope: do not audit durable storage internals (EncryptedCredentials/ciphertext), re-auth flows, retry/backoff loops, or console command UX. Only the READ-BACK path.

KNOWN CONTEXT you must build on: `MeRezaRezaei\Teleframe\Core\MTProto\SessionData::importString()` does base64_decode(strict) -> explode(':') -> throws InvalidArgumentException if bad base64 or count(parts) < 4. The inner authKey base64_decode is NOT strict and there is NO authKey length validation (should be 256 bytes) and no dcId range check. Also: `TeleframeClient::user()` (src/Laravel/Services/TeleframeClient.php:140) only calls importString() when the string is base64 AND contains ':', otherwise it silently treats the string as a RAW AUTH KEY. And `Core\MTProto\Client::ensureAuthKey()` (src/Core/MTProto/Client.php:478) only SKIPS the DH handshake when `strlen($authKey) === 256` — otherwise it silently generates a brand-new auth key and overwrites the session in place (absorbGeneratedKey, Client.php:511-515).

QUESTIONS TO ANSWER, each with file:line evidence:
1. In UserAccountScope, RelayScope, ReadOnlyScope, RelaySession, RelaySessionRegistry: how is the stored session string obtained and turned into a client/scope? Name each entry point method with file:line. Does any of them call SessionData::importString(), or do they delegate to TeleframeClient::user() (which has the silent-raw-authkey fallback)?
2. RelayActiveAccount (src/Laravel/Services/RelayActiveAccount.php): what exactly is persisted/retrieved as the "active account" context? Is the session string itself ever persisted to PSR-16 storage, or only an account id/dcId? file:line. If a session string IS persisted there, that is a security finding — report it.
3. AuthorizationImporter + ExportedAuthorization + SessionFingerprint: what is the exported authorization's wire format? Is there a VERSION MARKER / format version in it that is checked at read time (i.e. is a stored export migrated or format-checked when read back)? Cite file:line or state NONE. Does the importer validate anything about shape/length, and what does it do on a malformed payload — throw, or silently accept? file:line.
4. Does SessionFingerprint (or whatever the fingerprint class is) ever touch or validate the auth key itself? file:line.
5. Is there ANY place in these files where the auth key is length-checked (256 bytes expected) or the dcId is range-checked? Cite file:line or state NONE in these files.
6. RelayFactory + RelayTerminal: is a session string ever passed to / returned from these, and is a broken session turned into a silently broken terminal rather than an exception? file:line.
7. Note specifically: does ReadOnlyScope or any scope in your list let a caller reach the session string (a credential) through a public getter (i.e. credential leak through the object surface)? file:line.

OUTPUT: terse bullets with file:line. No praise, no filler, no long summary of what you read. If a file in your list does not exist, say so plainly. Do not write any files.

I'll read the files in scope.

**All 11 files exist.** `SessionFingerprint` exists only at `src/Teleframe/Passport/SessionFingerprint.php` (no other copy in `src/`).

**1. Session read-back entry points**
- `UserAccountScope` does NO read-back — it is *handed* a `SessionData`: constructor promotes `public MTProtoClient $mtproto, public SessionData $session` (src/Core/Services/UserAccountScope.php:30-33). Live-session accessors: `getSession()` :38-41, `__get('session')` :46-53, refresh-after-call :62-70. No `importString`, no session string.
- `RelayScope` is a pure holder — `public readonly object $client, int $dcId` (src/Laravel/Services/RelayScope.php:18-21); `connect()` is a deliberate no-op :31-34. No read-back.
- `ReadOnlyScope` never touches a session: ctor takes only a resolver `Closure` (src/Laravel/Services/ReadOnlyScope.php:40-43), flag is `isReadOnly()` :60-67. No session.
- `RelaySession` is a 4-field presence DTO — accountId/relayId/startedAt/lastSeenAt (src/Teleframe/Control/RelaySession.php:17-22). No session.
- `RelaySessionRegistry` is cache-only: `start()` :56, `stop()` :63, `touch()` :73, `write()` :89, `status()` :104, `active()` :132. No session.
- NONE of the five call `SessionData::importString()` (src/Core/MTProto/SessionData.php:45). NONE call `TeleframeClient::user()` directly. The actual read-back is one layer out: `RelayFactory::forAccount()` hands `fn(): RelayScope => $this->resolver->forAccount($ctx)` (src/Laravel/Services/RelayFactory.php:31-38) → `RelaySessionResolver::forAccount()` (src/Laravel/Services/RelaySessionResolver.php:47) → `defaultVaultLoader()` reads `$account->getAttribute('session')` :95 → `defaultClientFactory()` → `$client->user(session: $session, dcId: $dcId)` :122.
- ⇒ The silent raw-authkey fallback is LIVE on the relay read-back: `TeleframeClient::user()` at src/Laravel/Services/TeleframeClient.php:140 (same test repeated at :252) only calls `importString()` when the stored value is base64 **and** decodes to something containing `':'`; any other stored value becomes `authKey: $targetSession` verbatim (:142-146).

**2. RelayActiveAccount persistence — NO credential persisted (not a finding)**
- Writes `{account_id, dc_id, label, switched_at}` JSON (src/Laravel/Services/RelayActiveAccount.php:81-89); reads it back in `currentFor()` :180-205; generation is a monotonic int at `relay:active:generation[:scope]` :131-153. Account id + dcId only, never a session string. Key namespacing + `sanitizeScope()` :207-227.
- Weakness (not a credential leak): a malformed/garbage entry is silently swallowed as "no active account" — `!is_string($raw)||$raw===''` → null :183-185, `JsonException` → null :187-191, wrong field types → null :200-202. Also no dcId range check on read-back (:198-200 accepts any int).

**3. Exported-authorization wire format — VERSION MARKER: NONE**
- `ExportedAuthorization` mirrors Telegram's own `auth.exportedAuthorization#b434e2b8 id:long bytes:bytes` (src/Teleframe/Passport/ExportedAuthorization.php:8-10, 22-25). The `bytes` are Telegram's opaque serialized blob, not a versioned envelope this package defines. **No format version, no read-time version check, no migration path in any of the four files.** Nothing in this slice stores/re-reads the export itself — the exporter returns it in-memory (AuthorizationExporter.php:36-53) and the importer takes it as a call argument (AuthorizationImporter.php:56), so "stored export read back" does not occur here at all.
- Validation on read: `fromResponse()` requires id int-or-all-digits (:41-45) and non-empty string bytes (:47-51); `import()` requires `id > 0` (:58-62) and non-empty bytes (:64-66). Malformed ⇒ **throws** `PassportLoginException` in every branch; never silently accepted. Also refuses `auth.authorizationSignUpRequired` :76-81, non-array `user` :84-88, unusable user id :91-95.
- Gap: only non-emptiness — a 1-byte `bytes` blob passes both `fromResponse()` :47 and `import()` :64. No length/shape/version check.
- `ImportedAuthorization` (:33-37) is a plain data holder, credential-free `toArray()` :65-75, no validation of its own.

**4. SessionFingerprint never touches the auth key**
- It digests a *Laravel/browser session id* (the anonymous-login binding), not the MTProto auth key: `of()` (src/Teleframe/Passport/SessionFingerprint.php:45-55) throws on blank id :47-52, else `hash('sha256', $sessionId)` :54; `matches()` is `hash_equals` with blank-refusal :71-78. ⇒ Nothing in the Passport fingerprint path validates an auth key.

**5. authKey length / dcId range checks: NONE in these files**
- Grep for `256|importString|authKey|auth_key` across all 11 files returns only the three `hash('sha256'` strings in SessionFingerprint docblocks/code (:18, :30, :54). No `strlen($authKey) === 256` and no dcId bounds check anywhere in my list. `RelayContext` takes `public readonly int $dcId` unvalidated (src/Teleframe/Control/RelayContext.php:16-19) and it flows straight into the client factory (RelaySessionResolver.php:122).

**6. RelayFactory / RelayTerminal — no session string in or out; but a broken session becomes a silently broken terminal**
- `RelayFactory` never sees a session: it only forwards lazy closures (:31-38, :48-55, :69-76). `RelayTerminal` neither receives nor returns one; the default executor calls `$client->call($message->method, $message->params)` (src/Teleframe/Control/RelayTerminal.php:119) and wraps the reply :121-125.
- Terminal is NOT silently broken by its own logic: missing resolver → `RuntimeException` :86, scope without `call()` → `RuntimeException` :112-116.
- The real hazard is *deferral*: `RelayActiveAccount::switchFor()` returns a fully-constructed terminal (src/Laravel/Services/RelayActiveAccount.php:93) and `resolveScope()` only fires on the first OUTBOUND message (RelayTerminal.php:60-69, :82-94), so a corrupt vault session is not detected at switch time. Combined with Q1, the corruption is absorbed at `Client::ensureAuthKey()` (src/Core/MTProto/Client.php:478) — `strlen($authKey) !== 256` means a brand-new key is generated and the session overwritten in place (absorbGeneratedKey, src/Core/MTProto/Client.php:511-515). A malformed stored session is therefore **silently self-healed by destroying that account's authorization** rather than raising.

**7. Credential reachable through the public object surface — YES, in RelayScope / AccountRelay; NO in ReadOnlyScope**
- `ReadOnlyScope`: no session, no getter, nothing to leak (src/Laravel/Services/ReadOnlyScope.php:30-67).
- `RelayScope::$client` is `public readonly` (src/Laravel/Services/RelayScope.php:19), and it is a `UserAccountScope` whose `$session` is a public promoted property (src/Core/Services/UserAccountScope.php:32) with `getSession()` :38-41 and `__get('session')` :46-53. `SessionData::$authKey` is public (src/Core/MTProto/SessionData.php:17) and `exportString()` :28-36 re-derives the full credential. So `$relayScope->client->session->authKey` and `->exportString()` are unguarded public credential reads — no `__toString` scrubbing, no gate, no redaction.
- Same reachability one hop out: `AccountRelay::scope(): mixed` (src/Teleframe/Control/AccountRelay.php:51-54) is public and returns the holder verbatim; `RelayFactory::terminalFor()`/`bridgeFor()` return objects that resolve it lazily (:48-76).
- `RelaySession` / `RelayContext` / `RelayActiveAccount`: no credential on the surface.
