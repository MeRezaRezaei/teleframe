# SECURITY AUDIT — teleframe wire, crypto, relay/control terminal, sessions, backup vault, secrets

Inspector: INSPECTOR-SEC
Target: clean checkout of HEAD 6de04a7e (worktree `/home/me/Documents/projects/teleframe-inspect`; main tree read-only)
Method: full read of `src/Core/MTProto/{Crypto,Connection,Transport,Client,SessionData}`, the relay/control chain (`Control/*`, `Laravel/Services/Relay*`, `Dashboard` relay controllers + routes), Laravel glue/services, `Teleframe/Vault/*`, `Teleframe/Backup/*`, config; spec-conformance review of every crypto primitive; targeted greps for secrets in `src/`+`tests/`.

Severity summary: **1 HIGH, 4 MEDIUM, 4 LOW.** Core MTProto crypto is spec-correct and sound. The dominant risk is the **/apiws vault terminal — an unauthenticated RPC surface over the ACTIVE vault account**; secondary structural risks are unconstrained relay-RSA key size, single-global ACTIVE account state, and the secret-less open relay on the raw TCP leg.

---

## HIGH

### H1 — /apiws vault terminal authenticates nobody: any DH-completing client dispatches arbitrary RPCs against the ACTIVE vault account

Chain, end to end:

1. `WebSocketRelayServer::serveOnce` (`src/Core/MTProto/Transport/WebSocketRelayServer.php:112`) completes an RFC6455 upgrade (`WebSocketFrameCodec::parseHandshake`, `WebSocketFrameCodec.php:82-129` — validates upgrade/GET/key only, **no Origin, no bearer, no ticket**), reads the 64-byte obfuscated2 header, then hands ANY client to the answerer at `:160`: `($this->answerer)($client, ...)`.
2. `VaultMtprotoAnswerer::__invoke` (`VaultMtprotoAnswerer.php:80`) runs the transparent DH (`ServerDhHandshake`) and then decrypts and dispatches every decoded RPC. The only method gate is `str_starts_with($method, 'auth.')` → answered LOCALLY with `boolTrue` (`:195-199`). **Everything else** — `messages.*`, `contacts.*`, `account.*` (incl. `account.deleteAccount`, `account.updateProfile`), `files.*`, `upload.*` — goes through `($this->dispatch)($method, $params)` (`:202`), i.e. full execution against the vault scope.
3. The DH authenticates the CLIENT to nothing: `ServerDhHandshake::handleReqPqMulti` (`ServerDhHandshake.php:126`) advertises `server_public_key_fingerprints` in resPQ **to anyone** (`:147`); `req_DH_params` requires only a fingerprint match, nonce echo, and RSA-PAD SHA256 integrity (`:152-224`) — no secret attests identity. Any peer (or dropped board code) can complete the seated DH and start dispatching.
4. The ONE genuine guard is the socket bind: `relay.listen_host` defaults to `127.0.0.1` (`src/Laravel/config/teleframe.php:222`). Serving remote tgweb browsers is the whole point of this terminal, so exposing it is the normal configuration.
5. The ticket mechanism does NOT protect the socket: `RelayTicketBroker::redeem` is called only from the web `RelayTicketController::redeem` (`src/Laravel/Http/Controllers/Dashboard/RelayTicketController.php:54-60`); no relay/answerer code ever checks a ticket. This contradicts the `RelayCommand` docblock claim that "The listeners only serve obfuscated2 clients that can mint a relay ticket (vault scope)" (`src/Laravel/Console/RelayCommand.php:24-26`) — doc/behavior drift.

Impact: any peer that can reach the relay port gets read/write/control (destructive methods included) over whatever account `RelayActiveAccount` currently marks ACTIVE — effective Telegram account takeover, one step from the single shared `relay:active:*` state (see M2). Suggested remediation: authenticate the WS upgrade (ticket as `Authorization`/query/Sec-WebSocket-Protocol), an RPC method allowlist, and pin each peer/session to one fixed account instead of the process-global ACTIVE.

## MEDIUM

### M1 — Relay RSA key size is never enforced

`RelayCommand.php:129-137` validates only that the configured value `RSA::load(...) instanceof RSA`; `ServerDhHandshake::rsa()` (`ServerDhHandshake.php:300-325`) extracts modulus/public/private exponent for any strength with no minimum-bits check. A 512/768-bit relay key can be factored offline; with the private exponent an attacker forges the terminal's own `req_DH_params` leg → full MITM of the terminal DH. The key is relay-local (never a Telegram credential — documented `ServerDhHandshake.php:28-29`, `config/teleframe.php:231-232`), so the compromise is impersonation of the terminal, not direct account-key theft — still, enforce ≥2048.

### M2 — ACTIVE account is one global switch; tenant A re-points tenant B's sessions

`RelayActiveAccount` persists under fixed PSR-16 keys `relay:active:account` / `relay:active:generation` (`src/Laravel/Services/RelayActiveAccount.php:34-36`) with **no owner/tenant namespace**. `RelaySwitchController` scopes only the account *lookup* tenant-wise, then `switchTo(new RelayContext(...))` (`RelaySwitchController.php:44`) writes the GLOBAL context. `RelayVaultTerminalFactory::dispatch` re-seats its cached relay/terminal as soon as the generation changes (`src/Laravel/Services/RelayVaultTerminalFactory.php:72-75`) — so one authenticated tenant's switch pivots every live browser session (and, per H1, every anonymous attacker) onto the new ACTIVE account. Cross-tenant interference + the terminal effectively being single-rooted.

### M3 — Raw TCP relay leg is a secret-less open proxy to Telegram DCs

`RelayServer::serveOnce` (`src/Core/MTProto/Transport/RelayServer.php:88-127`) parses the obfuscated2 header in "accept mode … no secret" (`Obfuscated2Codec.php:12-14`) and byte-forwards to `dc{id}.telegram.org:443`; the upstream dial is itself unauthenticated (`RelayCommand::upstreamResolver`, `RelayCommand.php:217-234`). Anyone with network reach to a listener gets an anonymous MTProto proxy through this host and a free traffic tunnel to Telegram's DCs, respecting nothing. Same no-secret accept mode feeds the WebSocket leg (H1). Mitigated only by the loopback default bind.

### M4 — `RelayTicketBroker::redeem` is a get-then-delete TOCTOU

`redeem()` (`src/Laravel/Services/RelayTicketBroker.php:63-87`) reads the cache entry, then `forget($key)` — not atomic. Two concurrent redeems can both observe the not-yet-consumed payload and both pass, breaking the "redeem exactly once" contract the class docblock promises (`:13-23`). A `GETDEL` (Redis) / `GETSET` / Lua / lock closes it. Impact is modest today (redeem only reveals `account_id`/`dc_id`), but the ticket is the intended gate for the whole control layer.

## LOW

### L1 — StreamSocket TLS never verifies the peer

`StreamSocket::createConnection` hardcodes `verify_peer => false, verify_peer_name => false` (`src/Core/MTProto/Transport/StreamSocket.php:52-56`); when a proxy + `$tls` is used the tunneled stream is upgraded without authenticating the target (`:152-160`). MTProto's own end-to-end encryption makes this defense-in-depth rather than a break, but it silently defeats any operator expectation of authenticated TLS to a DC/proxy and eliminates tamper-evidence at the transport layer.

### L2 — RFC6455 frame length unconstrained → slow-stream memory DoS on the relay

`WebSocketFrameCodec::parseFrame` trusts the client's declared length, including the 64-bit encoding (`WebSocketFrameCodec.php:211-217`, completeness check `:227-229`). A client declaring a 2⁶³-byte BINARY frame and feeding one trickle at dial-up speed grows `$carry` without bound in `WebSocketObfuscated2Link::readPlain` (`WebSocketObfuscated2Link.php:117`) and `WebSocketRelayServer::drainFrames` (`WebSocketRelayServer.php:244`). Contrast: the abridged framing *inside* the answerer is properly capped at 2 MiB (`VaultMtprotoAnswerer.php:53,275`) and `FrameCodec` likewise (`FrameCodec.php:23,83,120`) — the WS layer has no equivalent max-frame guard.

### L3 — Backup vault metadata is plaintext wherever the chunks live

The manifest (file paths, sizes, salt) is a `TBMANIFEST1:`-prefixed base64 **plaintext text message** (`src/Teleframe/Backup/TelegramVault.php:186-192`, marker `:31`); chunk documents are NAMED and captioned by their **plaintext sha256** (`BackupRunner.php:15-20`, `TelegramVault.php:161-171`) — deliberately, for stable cross-run dedup. Content is well-encrypted (XChaCha20-Poly1305, see Sound), so this is a metadata exposure: Telegram's index and anyone with channel access learn the backup's file names/paths/sizes, stable across runs. Also on the restore path: `mkdir(..., 0777, true)` and writes through any pre-existing symlink in the target tree are not contained (`Restorer.php:65-72`); hostile-manifest traversal (`..`, absolute, NUL) IS correctly rejected upfront (`Restorer.php:85-97`).

### L4 — Config/credential hygiene notes (no fix needed, decisions to record)

- `tstore.amqp` defaults come pre-populated with `guest`/`guest` (`src/Laravel/config/teleframe.php:338-339`); harmless only because AMQP ingestion is opt-in.
- Vault at rest: `api_hash`, `session`, `bot_token` use Laravel's `encrypted` cast (`TelegramAccount.php:69-76`, `TelegramApp.php:43-47`) — fine, but note anybody holding DB + `APP_KEY` decrypts; there is no per-field key rotation story.
- `SessionData::exportString` is an unauthenticated base64 bundle (`src/Core/MTProto/SessionData.php`) — by design a credential; persistence is only the encrypted vault / documented `.env`, never the cache; `RelayContext` deliberately excludes it (`RelayContext.php:8-11`) — good.
- No real secret material in tests (grep-clean); `EnvExampleTest` asserts `.env.example` ships empty credential keys.
- `WEBHOOK_SECRET`, `BOTMAP_SECRET`, `CENTRIFUGO_SECRET` all comply with the env-driven pattern.

---

## Sound (spec-conformance reviewed, no findings)

- **AesIge** (`Crypto/AesIge.php`): correct IGE chaining in both directions.
- **PacketCodec**: MTProto 2.0 msg_key = AES-session-subkey `[88+x : 120+x]` of the whole padded plaintext; key/iv derived from `SHA256(msg_key .. substr(auth_key, x, 36))`; padding 12–1024, multiple of 16; client/server direction aware.
- **Obfuscated2Codec/Obfuscated2Cipher**: header `[8:40]`/`[40:56]` decrypt pair; to-client key/iv from the reversed 48-byte blob; tail decrypted at keystream offset 56; traffic continues at payload offset 64 — matches the transport-obfuscation spec.
- **AuthKeyFactory**: hardcoded official DH prime with **equality** check (server's prime never trusted); `g_a` range-checked in (1, p−1); full 256-byte `b`; RSA-PAD temp-key + zero-IV protocol exactly as specified; `new_nonce_hash1`/`new_nonce_hash2` = SHA1-with-16-byte-tail; auth-key fingerprint = last 8 of SHA1 with top bit masked.
- **ServerDhHandshake (server half)**: client/server nonce echo via `hash_equals`; `p*q` must refactor the handed pq; client `g_b` bounds-checked; RSA-PAD SHA256 integrity enforced; `dh_prime` pinned to the known prime (never negotiated).
- **PasswordCalculator (SRP)**: KDF and `srp_B`/`u` validation match the 2FA SRP spec.
- **VaultCrypto**: Argon2id KDF (16-B salt, 256 MiB MODERATE), per-chunk XChaCha20-Poly1305 secretstream with **mandatory FINAL tag** ⇒ truncation/reorder/tamper fails loud (`VaultCrypto.php:75-121`). Informational: consider a higher opslimit for long-lived backup material.
- **Frame bounds/timeouts**: `FrameCodec` + `VaultMtprotoAnswerer` cap payloads at 2 MiB; answerer uses a 5 s read timeout; relay is silent by default (NullLogger).
- **Ticket value**: uuid + 32 random bytes (288 bits) — unguessable.
- **Session-string discipline** (AGENTS.md hard rule) is honored in code: never in cache/relay objects, only the encrypted DB vault or `.env`.

---

## Posture

Core MTProto crypto (DH, RSA-PAD, IGE, obfuscated2, SRP, backup AEAD) is spec-correct and defensible; the package's secret-handling disciplines (encrypted vault casts, session strings never entering relay state) are consistently honored. The relay/control layer, however, shipped an externally reachable RPC surface whose only gates are a loopback bind and a method-prefix blocklist (H1 + M2). Fixing that — real connection authentication, a method allowlist, per-peer account pinning, RSA ≥2048 enforcement, and a max WS frame — is the whole security diff between "design" and "deployable."