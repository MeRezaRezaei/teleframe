# Vault `/apiws` Terminal — terminate the browser WS into the managed vault scope

**Date:** 2026-09-21
**Status:** DESIGN (no code changes)
**Goal (verbatim):** "so we can just have a telegram web client to show user what
is inside our telegram accounts and in the middle we can control what data is
passing to the client like we can show all accounts related to one user just by
passing them as accounts the person can switch between them."

**Success criteria**
1. `/tg` renders the vault account's chats logged in via OUR relay with **zero
   stock QR/phone login**.
2. Switching accounts re-seats the WS terminal's scope and the browser follows.
3. Wire proof: browser-shaped session frames decode as the **vault
   `EncryptedConnection`**, not a fresh anonymous auth.

**Design lineage (read, not reinvented):**
`2026-09-18-telegram-web-client-integration.md` (Phases 2–3),
`2026-09-20-control-layer.md` (Waves A–E, C1–C8),
`docs/verbatim-report.md` (RELAY TERMINAL SHIPPED + browser-visible gap).

---

## 1. CONSTRAINT REVIEW

### 1.1 What the two specs mandate

- **2026-09-18 plan** — serve telegram-tt at `/tg`, route it through the engine,
  "sit in the middle": show all accounts (switchable), modify folder/chat
  structure, control data. The browser **cannot speak raw TCP**; it dials
  `wss://…/apiws` (RFC6455) and runs obfuscated2 **inside** binary WS messages
  (`TCPObfuscated.ts` uses `AbridgedPacketCodec`). Client-in requires a patched
  transport so the client's `getDC()`/`getWebSocketLink()` point at us.
- **2026-09-20 control-layer plan** — C4/C5: the client-in terminus is
  `RelayTerminal` + `RelayFrameDialBridge`; **"multi-account switching = swap
  the scope resolver behind the ticket"**; `RelayFactory::terminalFor()` and
  `bridgeFor()` already share one lazy `RelaySessionResolver` per account.
  C6 provides the tgweb getDC hook + `RelayPresenceController`; C7 the live
  bake; C8 `RelayActiveAccount` (`relay:active:account`, PSR-16) + switch route.
- `bridgeFor`/`lazy()` seats a vault `EncryptedConnection` **without dialing**
  and `swapScopeResolver()` is the re-seat point (`RelayFrameDialBridge.php:117`
  / `:194`). `terminalFor` dispatches OUTBOUND calls against the same scope
  (`RelayFactory.php:48`).

### 1.2 What reality changed (audit, re-verified in code)

| Fact | Evidence | Consequence |
| --- | --- | --- |
| `/apiws` is a **pure obfuscated2 byte-proxy**; the vault scope is unwired | `WebSocketRelayServer::serveOnce` :135–146 → `upstreamResolver` :140 → `pump` :146; the resolver in `RelayCommand.php:163–180` dials the **real DC** | The browser gets a real anonymous Telegram session and asks for its own login. |
| The served bundle is **stock telegram-tt** for auth | `verbatim-report.md:114–128`; no session/auth patch in `tgweb-patches/` | Even with our endpoint, the client runs `start()` → `checkAuthorization` → QR/phone. |
| GramJS **hardcodes `SERVER_KEYS`** and rejects unknown DH fingerprints | `tgweb/src/lib/gramjs/crypto/RSA.ts:11`, `Authenticator.ts:74–83` (`SecurityError`) | A relay-local RSA identity is invisible unless the vendored key list is patched. |
| GramJS uses the auth key when present, else does DH | `MTProtoSender.ts:586,596` (`if (!this.authKey.getKey()) doAuthentication`); `TelegramClient.ts:295/1313`; `auth.ts:99` `checkAuthorization` = `updates.getState` | If the browser ends up with a relay-established key and `updates.getState` succeeds, **`authFlow` is never entered** — zero stock login. |
| Requests use abridged framing + batched containers | `TCPObfuscated.ts` `PacketCodecClass = AbridgedPacketCodec`; `MTProtoState.ts` server parity `SERVER_MSG_ID_PARITY = 1n` | The terminal must speak abridged + `msg_container` + server-direction packet parity. |
| Engine crypto is complete both ways | `PacketCodec::encryptPacket(..., toServer)` / `decryptPacket(..., fromServer)`; `AuthKeyFactory` (`PqFactorizer`, `tmpAesKey/Iv`, `newNonceHash1`); phpseclib+gmp present | A **server-side** DH/RSA/session is buildable from existing recipes. |

### 1.3 Hard rules that bind this design

- **Wire Layer 227 vs schema 229 stays intentional** — never "fix" it. The
  answerer reuses `EncryptedConnection::LAYER = 227` (`:38`) unchanged.
- **Zero regex in `src/Core` + `src/Teleframe/Handler`** (Control follows it
  too). New Core classes use string funcs / `unpack` / `sscanf` only.
- **`@generated` never hand-edited.** New classes are hand-written; no
  `src/Schema/**` or `src/*/Methods/Generated/**` edits.
- **Fixed bind keys stay fixed**: `teleclient.backfill.scope-resolver`,
  `teleclient.backfill.ingester`, `teleclient.backup.vault-factory`; Redis keys
  `tg:stream:updates` / group `teleclient` / `tg:bus:routes` / DL stay opaque.
- **Session strings are credentials** — the vault auth key must never enter the
  browser, a log line, or a JSON payload. This is the tie-breaker in §2.

---

## 2. APPROACH

### 2.1 Decision

**Shape (a) — full MTProto answerer.** The `/apiws` server terminates obfuscated2
**and** the MTProto session, plays "Telegram" to the browser, and answers every
RPC by dispatching it against the **vault `EncryptedConnection`**; it returns the
results as MTProto `rpc_result`s re-encrypted to the browser. `auth.*` is
answered locally from the vault identity and **anonymous auth is never
forwarded upstream**.

The class that plays Telegram is **`VaultMtprotoAnswerer`**
(`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`), composed of:

| Class | Layer | Role |
| --- | --- | --- |
| `WebSocketObfuscated2Link` | Core/Transport | Extracted WS↔obfuscated2 **plaintext duplex** (read decrypted WS payloads, write encrypted binary frames). Owns the byte boundary currently at `WebSocketRelayServer.php:299/346`. |
| `ServerDhHandshake` | Core/Crypto | Server half of the auth-key exchange: `resPQ` → decrypt `req_DH_params` (relay RSA private key) → `server_DH_params_ok` → `set_client_DH_params` → `dh_gen_ok`. Reuses `PqFactorizer`, `AuthKeyFactory::tmpAesKey/tmpAesIv/newNonceHash1/serverSalt`, phpseclib RSA. |
| `MtprotoServerSession` | Core/Connection | Server-direction encoder/decoder: abridged plain framing, `msg_container`, `invokeWithLayer`/`invokeAfterMsg` unwrap, `PacketCodec` with `fromServer:false`/`toServer:false`, server msg_id parity (odd), even seq_no, `new_session_created`. |
| `VaultMtprotoAnswerer` | Core/Transport | Glue: link → handshake → session loop; maps each decoded request to a **dispatch callable** `(string $method, array $params): array`; encodes `rpc_result`; forwards vault pushes as `updates`. |
| `RelayVaultTerminalFactory` | Laravel/Services | Builds the dispatch callable from `RelayFactory` + `RelayActiveAccount`: runs `AccountRelay`'s onion, calls `RelayTerminal` against the same lazy scope, re-seats on switch. |

### 2.2 How the browser gets an auth key (the sub-decision)

The answerer **plays the DC handshake itself**. To do that, the browser must
trust the relay's RSA identity. Therefore the design includes a **second tgweb
patch** (`tgweb-patches/0002-relay-server-key.patch`): register the relay's
`{fingerprint, n, e}` in the vendored `SERVER_KEYS`
(`src/lib/gramjs/crypto/RSA.ts:11`), sourced at build time from a build env (the
private key stays server-side, generated once and kept in the harness `.env`).

- This keeps the browser flow **stock GramJS**: `req_pq_multi` → DH → encrypted
  session, no app-level session bootstrap, and **no vault credential in JS**.
- The relay's RSA private key is a **relay-local identity**, not a Telegram
  credential; it authenticates the handshake to *our* terminal only.

*A seed-key shortcut (patch GramJS `_connect` to accept
`globalThis.TELEGRAM_WEB_RELAY_AUTH_KEY`, relay mints the key) reaches the same
`VaultMtprotoAnswerer` with less crypto, but is a smaller *increment*, not a
different shape; it is the fallback in §5.3 if the DH server slips.*

### 2.3 Why not (b) and (c)

- **(b) session-injection terminal** (hand the browser the vault auth key) —
  violates "session strings are credentials": the vault key lands in browser
  memory and any XSS/devtools read is a full account takeover. Also makes switch
  require re-injecting a new key into the live page. Rejected.
- **(c) hybrid: byte-forward normal traffic, intercept only `auth.*`** — the
  browser's auth key belongs to an **anonymous** session at the real DC. After
  answering `auth.*` locally, the DC still does not associate that key with the
  vault user, so `messages.getDialogs` forwarded upstream returns empty/`401`,
  and the vault is unreachable. It cannot satisfy criterion 1 or 3. Rejected.

Shape (a) is the only one that renders vault data while keeping the credential
server-side, and it is exactly C4/C5: all traffic passes `RelayMessage` →
`RelayPipeline` → `RelayTerminal` → vault scope, so "control what data is
passing" is structural, and account switch is the existing
`swapScopeResolver()` re-seat.

---

## 3. PLUMBING

### 3.1 `WebSocketRelayServer` — where resolve → answerer → pump happens

Current flow (verified): handshake :108–117; header over WS :122–133; dcId
:135; upstream resolver :140; cipher + pump :145–146.

Insertion (new optional 5th ctor arg `?callable $answerer = null`; existing
4-arg call sites and tests are unaffected):

```
// WebSocketRelayServer::serveOnce  (around :132–146)
$parsed = Obfuscated2Codec::parseHeader($header);
$dcId   = $this->resolveDcId($parsed['dc_id']);          // :135  (default-DC fallback)
if ($dcId === null) return;

$cipher = Obfuscated2Cipher::fromParsedHeader($parsed);  // moved up from :145
$lead   = substr($stream, Obfuscated2Codec::HEADER_SIZE);

if ($this->answerer !== null) {                          // NEW seam (after :138)
    ($this->answerer)($client, $cipher, $lead, $dcId, $parsed['protocol']);
    return;                                              // terminal served; no upstream dial
}

$upstream = ($this->upstreamResolver)($dcId, $parsed['protocol']);  // :140 unchanged
if (! is_resource($upstream)) return;
$this->pump($client, $upstream, $cipher, $lead);          // :146 unchanged (byte-proxy path)
```

- Extract the decrypt boundary (`:299` lead decrypt, `:338` `drainFrames`,
  `:346` payload decrypt, `frameLength` :252) into
  `WebSocketObfuscated2Link` so both the byte-proxy `pump()` and the answerer
  share one implementation. `pump()` keeps its public signature.
- The answerer seam never touches the upstream resolver, so **stock clients and
  the existing loopback tests keep the exact byte-proxy behavior**.

### 3.2 Header / DC id → `RelayContext`

- The tgweb obfuscated2 header writes **no dc id** (bytes 60–62 random) —
  `Obfuscated2Codec::parseHeader` yields a value outside 1..150 and
  `resolveDcId()` (`:270`) falls back to `$defaultDcId` (already proven by
  `WebSocketRelayServerTest::test_ws_relay_routes_a_header_with_no_dc_id...`).
- The answerer treats the **listener**, not the header, as the account binding:
  `RelayCommand` constructs one terminal per configured account and passes the
  account's `RelayContext` into its dispatch callable. The parsed `dcId` is
  carried as the vault dial target (`RelayContext::$dcId`, used by
  `RelaySessionResolver::forAccount` :47) and as the `initConnection` echo.
- `label` = config label; `liveEndpoint` = the listener endpoint.

### 3.3 `RelayActiveAccount` — re-seat on switch

- `RelayActiveAccount::switchTo()` (`src/Laravel/Services/RelayActiveAccount.php:35`)
  already persists `relay:active:account` (opaque context, never a session
  string). Add a monotonic **generation** alongside it (new fixed key
  `relay:active:generation`, bumped inside `switchTo`).
- `RelayVaultTerminalFactory` reads `RelayActiveAccount::current()` +
  generation **on every dispatch** (cheap PSR-16 read) and holds the seated
  `AccountRelay`/`RelayTerminal` keyed by generation. On a generation change it
  drops the cache and re-seats `RelayFactory::forAccount(newCtx)` (whose scope
  resolver is lazy — no dial at re-seat). This is the concrete form of
  "swap the scope resolver behind the ticket" for a **live WS**.
- Because the browser's relay auth key is unchanged, the same WS session simply
  starts returning account B's data on the next RPC. `RelayActiveAccount` still
  never sees the session string.

### 3.4 Lifecycle

1. **Connect** — RFC6455 101 with `Sec-WebSocket-Protocol: binary` (existing
   `WebSocketFrameCodec::handshakeResponse`); obfuscated2 header; `resolveDcId`;
   answerer chosen. `ServerDhHandshake` seats browser auth key `K_b`, plus a
   server-generated `session_id`/`server_salt`; `MtprotoServerSession` sends a
   `new_session_created`.
2. **First auth** — browser sends `invokeWithLayer{initConnection{help.getConfig}}`.
   Unwrap → dispatch `help.getConfig` on the vault scope (first use dials the
   vault `EncryptedConnection`, exactly `RelayFrameDialBridge::seated()`:
   `lazy()` :91 / `seated()` :194) → `rpc_result`. Then
   `checkAuthorization` sends `updates.getState`; proxied to the vault → success
   ⇒ **`authFlow` is never entered**.
3. **Post-auth** — each request → `RelayMessage(OUTBOUND)` → `AccountRelay`
   onion → `RelayTerminal` (`:60`, default executor `call()` :119) → vault RPC →
   `RelayMessage(INBOUND)` → `rpc_result`. Vault pushes (from
   `AccountUpdateStream`) → `RelayMessage(INBOUND)` → encode `updates` →
   `writePlain` to the browser. A reader loop on the vault connection feeds
   this leg.
4. **Disconnect** — WS close/EOF tears down the link; the vault scope may stay
   cached for the next connection.
5. **Switch** — `RelaySwitchController` → `RelayActiveAccount::switchTo(newCtx)`
   (context + generation) → factory re-seats on next dispatch. To make the
   app refetch, emit a synthetic `updates`/`updatesTooLong` (or a WS close so
   GramJS's `autoReconnect` re-inits) after the re-seat; `PresenceFeed` already
   publishes `account:{id}:updates` for the UI.

### 3.5 `auth.*` interception table (never forwarded upstream)

| Client method | Answer |
| --- | --- |
| `updates.getState`, `users.getUsers`/`getFullUser(self)` | proxied to the vault (this is what makes `checkAuthorization` pass) |
| `auth.sendCode` / `auth.resendCode` | synthetic `auth.sentCode` that never yields a real SMS; the app should not reach here because step 2 passed |
| `auth.exportLoginToken` / `auth.importLoginToken` / `auth.acceptLoginToken` (QR) | answered locally as already-authorized; no token is minted against the vault |
| `auth.exportAuthorization` / `auth.importAuthorization` (media DC) | answered locally with a relay-scoped token so media senders also seat on the vault |
| `auth.logOut` | no-op success (never logs out the vault) |
| `initConnection` / `invokeWithLayer` / `invokeAfterMsg` / `msg_container` / `msgs_ack` / `ping_delay_disconnect` | unwrapped / batched / acked / pong'd by `MtprotoServerSession` |

---

## 4. WIRE PROOF PLAN

### 4.1 Offline phpunit (no live creds) — the criterion-3 proof

`tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php` (loopback,
`pcntl_fork`, deadline-guarded reads like `WebSocketRelayServerTest`):

**Fixtures**
- Vault side: `SessionData(1, $vaultKey)` with a random 256-byte `$vaultKey`; a
  fake scope whose `client` exposes `getSession(): SessionData` and
  `call($method, $params)` that *records* the method and returns a canned array.
  This is the exact shape `RelayFrameDialBridge::seated()` accepts
  (`:207` `->client`, `:217` `getSession`).
- Browser side: `Obfuscated2CodecTest::clientHeader($dc, 'abridged')` (existing
  helper) + `WebSocketFrameCodec::frame(..., mask:true)`; a browser auth key
  `$browserKey` seated by completing `ServerDhHandshake` (or, in the seed-key
  variant, injected).

**Steps**
1. Fork a child running one answerer `serveOnce` (ephemeral port).
2. Parent performs the RFC6455 handshake, sends the obfuscated2 header, then one
   abridged-framed MTProto packet:
   `PacketCodec::encryptPacket($body, $browserKey, $sessionId, $salt, $seqNo, toServer:true, messageId:even)`
   where `$body = invokeWithLayer(227, initConnection(..., help.getConfig))`
   (engine-built via `EncryptedConnection::buildFirstQueryBody` :143).
3. **Assertion A (the proof):** the recorded vault dispatch is
   `help.getConfig`, and the packet the fake vault upstream received decodes with
   `PacketCodec::decryptPacket($frame, $vaultKey, fromServer:false)` — i.e. the
   browser-shaped session frame **decodes as the vault `EncryptedConnection`,
   not a fresh anonymous auth**.
4. **Assertion B:** the reply frame read back decodes with `$browserKey`
   (`fromServer:true`) to an `rpc_result` whose `req_msg_id` equals the request's
   `msg_id` and whose `result` equals the canned vault result.
5. **Assertion C (switch):** dispatch factory generation bump → a second request
   records vault account B's scope; the browser's key is unchanged.

**Commands**
```bash
vendor/bin/phpunit tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php
vendor/bin/phpunit tests/Core/MTProto/Crypto/ServerDhHandshakeTest.php   # transcript fixtures vs samples-auth_key
composer verify   # full gate; phpstan L5 + zero-regex disallowed-calls still enforced
```
`ServerDhHandshakeTest` replays the published sample-auth-key transcript
(already used by `AuthKeyFactory`) against the **server** roles.

### 4.2 Live-gated opt-in (harness, NO guard)

`teleframe-app` harness, real vault session (account id **1724372757 / Ana**):
```bash
# harness root; TELEGRAM_SESSION_1 already in .env (never committed)
TELEFRAME_RELAY_LIVE=1 vendor/bin/phpunit --filter VaultTerminalLiveTest
# or: php artisan teleframe:relay --socket=websocket  then a browser-shaped driver
```
`VaultTerminalLiveTest` (skipped unless `TELEFRAME_RELAY_LIVE=1`; never in CI):
starts the answerer on an ephemeral port, drives a browser-shaped client through
the full DH + encrypted session, calls `users.getFullUser(inputUserSelf)`, and
asserts `id === 1724372757`, `first_name === 'Ana'`, `self === true`. Per AGENTS,
live gates are opt-in and never faked.

---

## 5. RISKS

### 5.1 Browser still shows stock login — the auth state machine

- **Failure mode:** `checkAuthorization` (`auth.ts:99`) → `updates.getState`
  fails or is not proxied, so `start()` (`TelegramClient.ts:1313`) enters
  `authFlow` and renders QR/phone; or a QR path (`auth.exportLoginToken`) leaks
  through and mints a real token.
- **Defeat:** step 2 proxies `updates.getState`/`users.getUsers(self)` from the
  **vault** connection so authorization is observed as already-true; the §3.5
  table answers `auth.*` locally and **never forwards anonymous auth upstream**.

### 5.2 DH/RSA — GramJS rejects an unknown server fingerprint

- **Failure mode:** `Authenticator.ts:74–83` walks
  `resPQ.serverPublicKeyFingerprints` against the hardcoded `SERVER_KEYS`
  (`RSA.ts:11`); a relay key absent from that map throws
  `SecurityError('could not find a valid key')`; a wrong server computation
  fails `new_nonce_hash1` (`AuthKeyFactory::newNonceHash1`).
- **Defeat:** `tgweb-patches/0002-relay-server-key.patch` registers the relay
  fingerprint/`n`/`e` in `SERVER_KEYS`; `ServerDhHandshakeTest` proves the full
  server handshake against the published transcript before any bake. If the DH
  server slips, the §2.2 seed-key fallback reaches the same answerer with a
  one-line `_connect` patch — no vault key in JS.

### 5.3 Framing/session/parity desync → blank client or silent re-login

- **Failure modes:** server msg_id **parity must be odd** (GramJS
  `SERVER_MSG_ID_PARITY = 1n`, `MTProtoState.ts:37`) while
  `PacketCodec::generateMessageId` is ≡0 mod4 (use the explicit `$messageId`
  parameter); batch containers (`0x73F1F8DC`) and `invokeWithLayer`/`initConnection`
  must be unwrapped; `session_id`/`server_salt` must be established by
  `new_session_created`; a **stale stock auth key cached in the browser**
  (localStorage from a previous real login) makes the answerer see an unknown
  `auth_key_id`.
- **Defeat:** `MtprotoServerSession` owns server-direction msg_id/seq_no
  generation and reuses `PacketCodec`'s directional flags; on unknown
  `auth_key_id` it answers transport error `-404` (or closes) so GramJS re-runs
  DH; the 0002 patch also namespaces/clears the relay session so a stock key can
  never be reused.

### 5.4 Secondary

- **Multi-connection / media DCs:** GramJS opens extra `/apiws` senders
  (`TelegramClient.ts` borrows an exported sender); each connection runs its own
  `VaultMtprotoAnswerer` but must resolve the **same** active vault context via
  `RelayActiveAccount`.
- **`@generated` / bind keys:** untouched — no schema or bind-key changes in
  this design.
- **Zero-regex:** all new Core/Transport classes must stay `preg_*`-free (phpstan
  `disallowedFunctionCalls` is the gate).

---

## 6. FILES (planned)

**New (engine)**
- `src/Core/MTProto/Transport/WebSocketObfuscated2Link.php`
- `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`
- `src/Core/MTProto/Connection/MtprotoServerSession.php`
- `src/Core/MTProto/Crypto/ServerDhHandshake.php`
- `src/Laravel/Services/RelayVaultTerminalFactory.php`
- `tgweb-patches/0002-relay-server-key.patch`
- tests: `VaultMtprotoAnswererTest`, `ServerDhHandshakeTest`,
  `RelayVaultTerminalFactoryTest`, `VaultTerminalLiveTest` (live-gated)

**Modified (engine)**
- `src/Core/MTProto/Transport/WebSocketRelayServer.php` (answerer seam; extract link)
- `src/Laravel/Console/RelayCommand.php` (wire the answerer for `--socket=websocket`)
- `src/Laravel/Services/RelayActiveAccount.php` (generation key)
- `src/Laravel/config/teleframe.php` (`relay.vault_terminal`, `relay.rsa_key`)
- `tgweb-patches/README.md`, `docs/verbatim-report.md` (gap closed)

**Read-only (harness)**
- `teleframe-app/config/teleframe.php`, `.env` (`TELEGRAM_SESSION_1`, real account)
