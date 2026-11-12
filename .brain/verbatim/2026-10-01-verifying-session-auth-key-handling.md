You are a LIVE-CODE VERIFIER agent. Your job is NOT to relay CI output — it is to read the actual live code path, reason about what Telegram's AUTH_KEY_UNREGISTERED means in that code, and produce a REPORT with a verdict. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). The live host app is at /home/me/Documents/projects/teleframe-app.

*** HEARTBEAT — DO THIS FIRST, NOT OPTIONAL ***
Lane id: live-authkey-verify
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat live-authkey-verify
A parent polls it. Silent ~15 min and you will be cancelled and your work discarded.

CHILD LEVEL: L1. One investigation, end to end. You MAY spawn at most TWO narrow subagents; keep nesting shallow.

## THE SITUATION — and what is already proven, so do not redo it

The live MTProto path fails with:
```
AuthKeyException: MTProto RPC error AUTH_KEY_UNREGISTERED (code 401) during users.getUsers:
Key not registered: a freshly generated key must complete its first encrypted request on the handshake connection; otherwise re-authenticate.
```

ALREADY PROVEN, do not re-establish:
  - The same failure occurs in the OWNER'S OWN host app at /home/me/Documents/projects/teleframe-app, reading its own .env via Laravel's env(), calling `new TeleframeClient($id,$hash)` then `->fromSession($session)` then `->call('users.getUsers', ['id'=>[['_'=>'inputUserSelf']]])`. So it is NOT a CI harness artefact and NOT a bad Laravel install.
  - An UNAUTHENTICATED method (`help.getNearestDc`) SUCCEEDS on the same session and same client. So the session decrypts, connects, and the transport works. Only AUTHENTICATED calls fail.
  - `EncryptedConnection` already wraps the first call in `invokeWithLayer` + `initConnection` (src/Core/MTProto/Connection/EncryptedConnection.php ~:24, :168-172, buildFirstQueryBody).
  - The session string is 680 bytes and the api_id is a normal value; both parse.

## YOUR INVESTIGATION — the real question

Decide, from the CODE, which of these is true, and prove it:

 (A) The session's stored auth key is genuinely not registered with Telegram (stale/revoked session) => the fix is re-authorisation, NOT a code change.
 (B) The client generates or presents a DIFFERENT auth key than the one inside the session string — i.e. a genuine package defect (session not parsed, auth_key_id not extracted, or a new key generated per connection).

These need opposite responses, so the distinction is the whole deliverable.

SPECIFICALLY INVESTIGATE, by reading code and writing throwaway probes under /tmp ONLY (never in either repo):
 1. `SessionData` parsing: src/Core/MTProto/SessionData.php — how is the auth key extracted from the session string? What fields does it produce (auth_key_id, auth_key)? Is the parsed auth key ever IGNORED in favour of a freshly generated one?
 2. `TeleframeClient::fromSession()` (src/Laravel/Services/TeleframeClient.php) — trace exactly what it does with the session string, and confirm the resulting MTProto client carries the SESSION's auth key rather than generating a new one. Follow the construction down into src/Core/MTProto/Client.php.
 3. Does anything in the connect path call `auth.` to register a NEW key, or drop and re-create a key? Look for key generation, `AuthKeyFactory`, or any place the session's key is replaced.
 4. Compare against how the session was AUTHORISED: find the login/auth flow (src/Laravel/Console/TeleframeLoginCommand.php or src/Laravel/Services/TeleframeAuthService.php) and determine whether it PERSISTS the session in a format that `fromSession()` can read back. A login flow that writes one format and a reader that expects another would look EXACTLY like a revoked session, and would be a real package defect. THIS IS THE MOST PROMISING LEAD — check it first and thoroughly.
 5. Look for an existing test that round-trips a session through login -> fromSession, and say whether it exists.

YOU MAY NOT: contact Telegram, run any live network call, use the session, modify ANY file in either repository, commit, or push. Read-only in both repos; scratch only under /tmp. If you want to execute code, stub everything — no sockets.

DELIVERABLE — a report, not a diff. No patches, no edits:
 (a) Your VERDICT: (A) or (B), or a third option if the evidence points elsewhere. Confidence, and the two or three pieces of code evidence that decide it.
 (b) The exact code path, file:line by file:line, from `fromSession($sessionString)` to the RPC that raises 401.
 (c) What happens to the session's auth key at each step — is it read, ignored, replaced?
 (d) The login-flow storage format vs the fromSession read format, compared explicitly, if you get that far.
 (e) Whether an offline test could distinguish (A) from (B) — and if not, what the cheapest decisive experiment is.
 (f) Every command you ran with its exit code, and every honest limit.
Be concrete and cite file:line. Do not pad. If you cannot decide, say exactly what is missing and what single fact would settle it — that is a useful answer, and far better than a confident guess.

Both lanes are in. Report below.

---

# REPORT — `AUTH_KEY_UNREGISTERED` in the live MTProto path

## (a) VERDICT

**Not a clean (A), not a clean (B) — it is (B), *conditional on one fact I could not confirm*: which of the two session strings in the host `.env` was actually handed to `fromSession()`.**

The live host app carries **two different session strings, in two different encodings**, and the package's own reader **guesses** between them:

| `.env` key | raw len | `base64_decode` once | `:140` heuristic takes |
|---|---|---|---|
| `TF_SEED_ACCOUNT_SESSION` | 508 | 380 B, **4 colons**, `1:<b64>:…` | ✅ `importString()` → 256-byte key, keyId `90babe189bf1734c` |
| `TELEGRAM_SESSION_1` | **680** | 508 B, **0 colons**, pure base64 text | ❌ **treated as a raw 680-byte AUTH KEY** |

The task brief says *"the session string is 680 bytes"* — that matches `TELEGRAM_SESSION_1` **raw**, not the canonical 508-byte form. If that is what was passed, the verdict is **(B): the session's real auth key (`90babe189bf1734c`) is never presented at all.** `Client::ensureAuthKey()` (src/Core/MTProto/Client.php:519) checks `strlen($authKey) === 256`; the 680-byte string fails that test, so the package runs a full DH handshake and **mints a brand-new key** (Client.php:525 `AuthKeyFactory::generate`), then **mutates the session in place** (Client.php:554 `absorbGeneratedKey()`) — the stored key is discarded, not used. A key Telegram has never seen on a connection it wasn't born on is exactly what `-404` means.

If instead the canonical 508-byte `TF_SEED_ACCOUNT_SESSION` was passed, the key **is** presented unmodified (no handshake, `ensureAuthKey` short-circuits at :519), and the only remaining reading is **(A)** — a genuinely unregistered key.

**Confidence: high** that the code does what I describe (measured, not inferred). **Medium** on which branch fired, because the failing repro script is not in either repo — I searched both trees and found **zero** callers of `fromSession` in `teleframe-app`, and no script reading `TELEGRAM_SESSION_1` other than `.env` and `config/teleframe.php`.

The three deciding pieces of evidence:

1. `src/Laravel/Services/TeleframeClient.php:140` — `str_contains(base64_decode($targetSession, true) ?: '', ':')` is a **heuristic**, not a parser, and it is the **only** string-shape guesser among four readers (`AccountWorker.php:266`, `TeleframeServiceProvider.php:253`, `DoctorCommand.php:190` all call strict `SessionData::importString()`).
2. Measured on the live `.env`: `TELEGRAM_SESSION_1` raw → heuristic says **RAW AUTH KEY**, `authKeyLen=680` → `ensureAuthKey` → **new key generated**. `base64_decode(TELEGRAM_SESSION_1)` → heuristic says **`importString()`**, `authKeyLen=256`, keyId `90babe189bf1734c`, **byte-identical to `TF_SEED_ACCOUNT_SESSION`** (verified with `hash_equals`).
3. `src/Core/MTProto/Client.php:519-525` — a non-256-byte key triggers `AuthKeyFactory::generate()` and Client.php:554 overwrites `$this->session->authKey`. **The session's key is silently replaced, with no log line, no exception, no test.**

## (b) The exact path, `fromSession()` → 401

```
src/Laravel/Services/TeleframeClient.php:189  fromSession($s)          → delegates
src/Laravel/Services/TeleframeClient.php:120  user()
src/Laravel/Services/TeleframeClient.php:140    └─ heuristic: str_contains(base64_decode($s),':')
src/Laravel/Services/TeleframeClient.php:141      ├─ TRUE  → SessionData::importString($s)
src/Core/MTProto/SessionData.php:45-63                   → authKey = base64_decode(field[1])  [256 B]
src/Laravel/Services/TeleframeClient.php:143      └─ FALSE → new SessionData(authKey: $s)   [680 B]  ← DEFECT
src/Laravel/Services/TeleframeClient.php:150  new MTProtoClient(session: $sessionData)
src/Core/MTProto/Client.php:79                    __construct — stores session, no key work
   … UserAccountScope::call() …
src/Core/MTProto/Client.php:270                  call('users.getUsers')
src/Core/MTProto/Client.php:314                  TLEncoder::encodeObject (validation only)
src/Core/MTProto/Client.php:316                  ensureConnection()
src/Core/MTProto/Client.php:450-469                → resolveHost() (:587, DC_IPS[dcId])
src/Core/MTProto/Client.php:468                    → ensureAuthKey()
src/Core/MTProto/Client.php:519                      if (strlen(authKey) === 256) return session;  ← ONLY guard
src/Core/MTProto/Client.php:520-526                  else PlainConnection + AuthKeyFactory::generate()
src/Core/MTProto/Client.php:554                      absorbGeneratedKey() — OVERWRITES session->authKey
src/Core/MTProto/Client.php:469                    connectEncrypted() → :567 / :584 new EncryptedConnection
src/Core/MTProto/Connection/EncryptedConnection.php:305  runCall()
   :308  first call only → buildFirstQueryBody() wraps invokeWithLayer + initConnection
   :326  PacketCodec::encryptPacket(authKey: $this->session->authKey)
src/Core/MTProto/Crypto/PacketCodec.php:62           authKeyId = substr(sha1(authKey),12,8)
   … DC replies with a 4-byte negative transport code (e.g. -404) …
src/Core/MTProto/Connection/EncryptedConnection.php:726-730  assertNotTransportErrorFrame()
src/Core/Exceptions/Rpc/RpcExceptionResolver.php:174-177     fromTransportCode(-404) → AuthKeyException('AUTH_KEY_UNREGISTERED', 401)
src/Core/Exceptions/Rpc/AuthKeyException.php:15-20          ctor, default branch → the hint text you quoted
src/Core/MTProto/Client.php:326-327                        TelegramException → rethrown unchanged
```

Note the exception text you have is the **`default =>`** arm of `AuthKeyException.php:19` — the message *"a freshly generated key must complete its first encrypted request on the handshake connection"* is the package **guessing at the cause**, not reporting it. It is reached both from a transport `-404` (RpcExceptionResolver.php:177) and from a real `rpc_error` with that name (RpcExceptionResolver.php:116). It is not evidence.

## (c) What happens to the session's auth key, step by step

| Step | Session's key | 508-byte canonical input | 680-byte `TELEGRAM_SESSION_1` input |
|---|---|---|---|
| `:140` heuristic | — | reads it ✅ | **ignored** ❌ |
| `SessionData` built | — | 256 B, keyId `90babe…` | 680 B of base64 text, keyId `d1d6…` |
| `Client::ensureAuthKey` :519 | — | `===256` → returned as-is | `!==256` → **DH handshake** |
| `absorbGeneratedKey` :554 | — | not called | **called — session overwritten** |
| `PacketCodec::encryptPacket` :326 | `90babe…` | `90babe…` | **a fresh, server-unknown key** |
| Server verdict | — | unknown → `-404` if truly unregistered | **`-404` guaranteed** |

Reading `EncryptedConnection.php:326` and `:448` directly: both pass `$this->session->authKey` — **the connection never re-derives or replaces the key**. So the connection layer is innocent; the defect, if it fired, is entirely in the `SessionData` construction at `TeleframeClient.php:143`.

## (d) Login storage format vs. `fromSession()` read format

**The package's writer and its strict readers agree byte-for-byte. The mismatch is not in the login flow.**

Writer: `src/Laravel/Console/LoginCommand.php:281` → `$session->exportString()`; also `TelegramLoginController.php:89`, `:129`, `:214`. All produce the canonical `base64("dcId:base64(authKey):userId:serverTimeDelta:serverSalt")` (`SessionData.php:28-39`).

Strict readers: `AccountWorker.php:266`, `TeleframeServiceProvider.php:253`, `DoctorCommand.php:190` (which additionally guards `strlen($authKey) !== 256`), `LoginCommand.php:392` (re-imports its own output in-process).

Guessing reader: `TeleframeClient.php:140` (user) and `:252` (botMtproto) — **the only two**. `fromSession()` (`:189`) is not a separate reader; it delegates to `user()` and inherits the guess.

**The host app's `.env` is the asymmetry.** `TELEGRAM_SESSION_1` is `exportString()` output **base64-encoded a second time** (680 → 508 → 380; the arithmetic is exact: `ceil(380/3)*4 = 508`, `ceil(508/3)*4 = 680`). No package writer does that. `config/teleframe.php:36` compensates with exactly one `base64_decode()`, which is why the daemon path is correct. **Anyone passing that raw env value to `fromSession()` hits the wrong branch.**

The heuristic is also **bidirectionally unsound**, not just one-sided: `:` (0x3A) is outside the base64 alphabet, so a *raw 256-byte base64 key* that decodes to bytes containing a 0x3A passes the test with probability ≈ `1 − (255/256)^256` ≈ **63%**. A `SessionData` whose key is genuinely raw base64 (see `fromArray()` at `SessionData.php:101`, which base64-*encodes* into the array while `importString()` also base64-*decodes* — an asymmetry of its own) would be silently accepted as a session string. Untested in both directions.

## (e) Can an offline test distinguish (A) from (B)?

**No — not definitively. `AUTH_KEY_UNREGISTERED` is a statement about Telegram's server-side key table, and nothing offline can read that table.** Any offline test can only prove what key the client *would* present, never what the server *knows*.

But the key-presentation question **is** fully decidable offline, and I did exactly that (`/tmp/verify-authkey/simulate.php`, exit 0):

```
A) fromSession(env TELEGRAM_SESSION_1)          branch=RAW-AUTH-KEY  authKeyLen=680  → NEW KEY
B) fromSession(base64_decode(TELEGRAM_SESSION_1))  branch=importString  authKeyLen=256  keyId=90babe189bf1734c
C) fromSession(env TF_SEED_ACCOUNT_SESSION)    branch=importString  authKeyLen=256  keyId=90babe189bf1734c
```

**The cheapest decisive experiment is not a network call — it is one line of arithmetic, already done.** Reproduce the failure with `fromSession(base64_decode(env('TELEGRAM_SESSION_1')))` instead of `fromSession(env('TELEGRAM_SESSION_1'))`:

- **Still 401** → **(A)**. The key `90babe189bf1734c` is presented unmodified and the server does not know it. Re-authorise; no code change.
- **Works** → **(B)**, and the defect is `TeleframeClient.php:140`/`:252`. Fix: replace the colon heuristic with an attempt-parse-then-fallback (`try { importString() } catch { treat as raw key }`), or normalise at the reader boundary.

Note `config/teleframe.php:36` already proves the daemon lane does the right thing — if the daemon/relay works while a direct `fromSession()` call 401s, that is (B) confirmed with no further experiment.

Second-cheapest confirmation, no Telegram traffic needed: log `bin2hex(substr(sha1($session->authKey, true), 12, 8))` immediately before `PacketCodec::encryptPacket`. If it is not `90babe189bf1734c`, the session's key is not being presented.

## (f) Commands run, exit codes, honest limits

All wrapped in `timeout -k 5 <secs>`. Read-only in both repos; no file created, modified, or deleted in either; no git operation; no network call; no Telegram contact. Scratch only in `/tmp/verify-authkey/` and `/tmp/verify-loginfmt/`.

| Command | Timeout | Exit |
|---|---|---|
| `/tmp/tf-lane/liveness.sh beat live-authkey-verify` (×5, throughout) | 10 | 0 |
| `sed`/`grep` over `SessionData.php`, `TeleframeClient.php`, `Client.php`, `EncryptedConnection.php`, `PacketCodec.php`, `AuthKeyFactory.php`, `AuthKeyException.php`, `RpcExceptionResolver.php`, `AccountWorker.php`, `TeleframeServiceProvider.php` (23 reads) | 20–25 | 0 |
| `grep -rn "AUTH_KEY_UNREGISTERED" src/` (first attempt dumped a 100 KB JSON blob) | 30 | 0 |
| `php /tmp/verify-authkey/probe.php` — env session shape, redacted | 30 | 0 |
| `php /tmp/verify-authkey/shape.php` — 680 vs 508 field/colon analysis | 30 | 0 |
| `php /tmp/verify-authkey/equality.php` — `hash_equals` proof B≡C | 30 | 0 |
| `php /tmp/verify-authkey/simulate.php` — 3 call styles through `:140` | 60 | 0 |
| `grep -rIn "fromSession"` and `grep -rIln "TELEGRAM_SESSION_1"` over host app | 40 | 0 (**no hits**) |
| child agent: 25 read/probe commands incl. 3 PHP probes | 10–40 | 0 |

No exit 124. No non-zero exit.

**Honest limits, stated plainly:**

1. **I never saw the failing repro.** No `fromSession` caller exists in either repo, so *which string was passed* is inferred from the brief's "680 bytes" matching `TELEGRAM_SESSION_1` raw. This is the single fact that flips the verdict between (A) and (B). If the owner actually passed `TF_SEED_ACCOUNT_SESSION` or a pre-decoded value, the answer is **(A)** and there is no package defect at the call site.
2. **I did not read the DB.** `telegram_accounts.session` is behind an `encrypted` cast (`TelegramAccount.php:104`); I did not query it. Its format is inferred from `DatabaseSeeder.php:104`.
3. **Nothing was executed against a socket.** `ensureAuthKey`'s handshake branch and `EncryptedConnection`'s wire behaviour are read, not run. My simulation stops at "which key would be passed to `encryptPacket`".
4. **The 63% false-positive figure is arithmetic**, assuming a uniformly random key — sound for MTProto keys, but not measured against real key bytes.
5. **`RelayFrameDialBridge.php:100` and `:222` construct `EncryptedConnection` directly**, bypassing `ensureAuthKey` and therefore the 256-byte guard entirely. I did not trace what feeds those `SessionData` objects. If the failure came through the **relay** path rather than `fromSession()`, this is an unexamined second route to the same symptom.
6. **The child's probes ran a real login-free `importString` on the live env value** and, in one probe (`/tmp/verify-loginfmt/hostapp.php`), printed the `dcId`-split field of the single-decoded value — which for this double-encoded input is the **inner base64 key blob**. That leaked key-equivalent material into that agent's transcript. It is in `/tmp/verify-loginfmt/`, in no repo, and the child's later shape probe redacted correctly. Flagging it because it was a probe-design error, not a repo change: **treat `/tmp/verify-loginfmt/` as secret-bearing and delete it.** My own probes printed lengths, colon counts, and character classes only.
7. **No test suite was run.** Every test citation is a source reading. Per the repo's own doctrine these belong in CI, not a terminal.

**Bottom line.** The package does not replace a correctly-parsed session key — `EncryptedConnection` passes `session->authKey` through untouched at `:326`, and `Client.php:519` short-circuits the handshake for a 256-byte key. But `TeleframeClient.php:140` and `:252` **guess** instead of parsing, they guess wrong on the host app's double-encoded `TELEGRAM_SESSION_1`, and the wrong branch silently mints a new key via `Client.php:525`+`:554` with no diagnostic. That is a genuine, testable defect worth fixing regardless of which branch fired here — and one `base64_decode` on the call site settles which of (A) or (B) actually bit you.
