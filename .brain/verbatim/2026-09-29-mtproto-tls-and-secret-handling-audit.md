You are a read-only cryptography and secret-handling auditor. Work in /home/me/Documents/projects/teleframe (branch `main`).

CHILD LEVEL: L2. You own ONE narrow surface: TLS policy and secret handling across the MTProto wire layer. You OWNE producing a verified findings report for exactly that surface. You MUST NOT re-plan, widen into adjacent surfaces (MTProto framing/msg_key validation, read-loop termination, SOCKS5/CONNECT parsing are other agents' surfaces — do not audit them), and MUST NOT spawn further subagents unless you must nest further within your own surface (depth cap 5, inherited level L3+).

HARD CONSTRAINTS (absolute):
- READ-ONLY. No file edits of any kind. No `git add`/`commit`/`push`/`checkout`/`stash`. Do not touch `AGENTS.md` or `docs/verbatim-goals.md` (other agents own those).
- Every command MUST have a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the real expected duration. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- Start with `graphify query "<your question>"` for each scoped question (graphify-out/ exists), THEN read the code. Do not rely on grep alone.
- NEVER open or dial a socket, never contact Telegram DCs, never run openssl against a live endpoint, never start a server or background process, never run the full test suite, never run `composer verify`.
- The ONLY test you may run: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Prefer not to run any test at all.
- `src/Core/**` is STRICTLY ZERO-REGEX (`preg_*()` is banned, phpstan-enforced). NEVER propose a regex fix in `src/Core/**`.
- Never read `.env`. Never print or echo session strings, `access_hash`, `auth_key`, key material, or nonces — refer to them by variable/field name only, and never paste a real or fixture value. Quote code lines that HANDLE a secret, but redact nothing by paraphrase: if a quoted line itself would expose a live value, quote only the surrounding expression shape.
- Never hand-edit or propose editing `@generated` files.
- NEVER ask a question. If something is unclear, decide, state your assumption in one line, and continue.

YOUR SURFACE:
A. TLS: every place `src/Core/MTProto/**` creates a TLS stream (`stream_socket_enable_crypto`, `stream_context_create` with `ssl` options, or equivalent).
B. Secret comparison: every comparison of a secret/key/nonce/MAC against an expected value.
C. Secret exposure: every log call, exception message, `var_dump`/`print_r`/`sprintf`/`__toString`/`json_encode`/`serialize` in `src/Core/**` that could carry key material, a session string, or a plaintext frame.

SPECIFIC THINGS TO PROVE (each needs file:line + a short quoted code snippet + a concrete triggering condition):
1. Certificate verification: is `verify_peer` enabled, and is `verify_peer_name` enabled? Quote the exact `ssl` context options array at file:line. Construct what an attacker-controlled or MITM'd endpoint would achieve if a flag is off. State the consequence for a client that presents an `auth_key`-derived session.
2. SNI / peer name: is a peer name / SNI actually set, and does it match the host being dialled (e.g. a Telegram DC hostname)? Quote it. Flag the case where verification is configured but no peer name is supplied (verification silently degrades or is skipped by the stream wrapper).
3. TLS version / cipher policy: is there any restriction at all (protocol floor, `crypto_method`), or is it left to the system default? Quote the options. Note only if it is a real, exploitable weakness, not a style preference.
4. TLS applied to the correct hop: state, per file:line, whether TLS wraps the socket to the DC and whether, when a proxy tunnel is used, TLS is applied to the tunneled stream (post-CONNECT) and NOT to the proxy hop itself. A TLS layer applied to the wrong hop, or applied twice, is a finding — quote the call sites and the order.
5. `hash_equals` vs `==`/`===`/`strcmp`: find EVERY comparison in this surface where one side is `auth_key`, `msg_key`, a key/nonce, a password, or a MAC. For each: file:line, the operator used, and the verdict (constant-time or not). `==` on secrets is `hash_equals` territory — but only report it as a finding if you can show it is reachable with attacker-controlled length/content; otherwise list it under `FALSE POSITIVES AVOIDED` with a note.
6. Secret exposure: for each log/exception/interpolation site that could carry a secret, file:line + quoted code + what would land in the log on the triggering path. Explicitly check the PSR-3 logging seam in `Client`, `EncryptedConnection`, `StreamSocket`, `FrameCodec`, `AuthKeyFactory` (the engine logs through `Psr\Log\LoggerInterface`, default `NullLogger`): does any of them log a payload, a raw frame, a hex dump of a key, or a session string at `error`/`debug` level?
7. Crypto primitive sanity, only if you can prove a defect: AES-IGE direction/feedback swapped between encrypt and decrypt, key/nonce reuse across sessions, a random source that is not `random_bytes`, a DH parameter check that is absent, or a 2FA SRP step that compares a secret with `==`.

WHAT "VERIFIED" MEANS: a finding without a `file:line` AND a quoted snippet AND a concrete triggering condition is NOT a finding. Say "not verified" for anything you could not prove. Do not speculate about files you did not read.

RETURN FORMAT (terse, no praise, no narrative):
- `CRITICAL` — bullets, each: `file:line` — what — quoted proof — triggering condition — blast radius — likelihood.
- `HIGH` — same shape.
- `SELF-TESTED-ONLY` — bullets with file:line: crypto/TLS tests that only assert round-trip or that a call happened, and therefore cannot catch a disabled `verify_peer` or a non-constant-time comparison. Name the missing assertion.
- `FALSE POSITIVES AVOIDED` — things that LOOK like bugs here but are actually correct/safe (e.g. a `===` on a value that is not attacker-controlled, a `==` on a length), with file:line proving it.
- `NUGGETS` — exactly three one-line facts worth keeping.
If a section is empty, write `none`. No summary paragraph, no plan, no offer of further work.

I'll start by orienting with graphify, then read the code.

## `CRITICAL`

none

## `HIGH`

- `src/Core/MTProto/Client.php:523` — the `auth_key` DH handshake is dialed **directly, with no proxy and no TLS**, bypassing every socket setting the operator configured — `$proxyConfig`, `tlsEnabled`, `tlsPeerName`, `tlsCaFile` are all dropped:
  `src/Core/MTProto/Client.php:523` — `$plain = PlainConnection::connect($host, $port, logger: $this->logger);`
  Contrast the encrypted leg, `src/Core/MTProto/Client.php:569-576` — `StreamSocket::createConnection(host: $host, port: $port, proxy: $this->proxyConfig, logger: $this->logger, cafile: $this->tlsCaFile, peerName: $this->tlsPeerName, tls: $this->tlsEnabled)`.
  Triggering condition: any session whose `authKey` is not already 256 bytes (`src/Core/MTProto/Client.php:519` — `if (strlen($this->session->authKey) === 256) { return $this->session; }`) with `setProxy([...])` configured, i.e. the very first call of every new account/session. The handshake then goes out from the host's real IP to `Client::DC_IPS[$dcId]:443` (`src/Core/MTProto/Client.php:592-594`) regardless of the tunnel.
  Blast radius: (a) the configured proxy is silently bypassed for the handshake, so the real client IP reaches Telegram even when the operator routed traffic through a proxy — an egress-control/privacy failure and a broken assumption for anyone relying on a proxy for reachability; (b) this is the **only** leg on the wire with no `auth_key` protecting it, and it is the one leg TLS/CA configuration could have covered. The handshake itself is not plaintext-secret-bearing (nonces are client-random; the DH blob is RSA-sealed), and `AuthKeyFactory::assertKnownDhParams` (`src/Core/MTProto/Crypto/AuthKeyFactory.php:70-73`) pins the prime, so an on-path attacker gains a relay/drop position and full traffic metadata but cannot derive or substitute the key.
  Likelihood: deterministic on first use of any session without a cached 256-byte key, whenever a proxy is configured. Confirmed sole call site: `grep -rn "PlainConnection::connect" src/` returns this one line.

- `src/Core/MTProto/Transport/RelayServer.php:86` and `src/Core/MTProto/Transport/WebSocketRelayServer.php:118` — the relay's upstream leg to the Telegram DC is an unauthenticated plaintext TCP connect to an OS-resolved DNS name, with no TLS and no server authentication:
  `src/Core/MTProto/Transport/RelayServer.php:86` — `$socket = @stream_socket_client("tcp://dc{$dcId}.telegram.org:443", $errno, $errstr, 3.0);`
  (identical at `src/Core/MTProto/Transport/WebSocketRelayServer.php:118`).
  Note also `src/Core/MTProto/Transport/RelayServer.php:187` — `$upstream = ($this->upstreamResolver)($dcId, $parsed['protocol']);` — the parsed transport tag is passed but this default resolver ignores it, so a client negotiating `secure-intermediate` still gets a plain leg.
  Triggering condition: any default-constructed relay (no `$upstreamResolver` injected — the production path) plus a DNS answer for `dc{$dcId}.telegram.org` that an attacker controls (poisoned resolver, hostile network, `/etc/hosts`).
  Blast radius: no server authentication on the DC hop. What the attacker does **not** get: `auth_key` material or plaintext — the relayed frames are AES-256-IGE under the client's `auth_key` and gated by `PacketCodec` `auth_key_id` (`src/Core/MTProto/Crypto/PacketCodec.php:114`) and `msg_key` (`src/Core/MTProto/Crypto/PacketCodec.php:128`) checks, both `hash_equals`. What they do get: full bidirectional relay, silent drop/reorder of any frame, and complete traffic metadata (direction, sizes, timing) for every message. This is the standard MTProto obfuscated2 threat model rather than a broken implementation, but it is the only DC-dial in `src/Core/**` with no peer verification of any kind.
  Likelihood: low-to-moderate (requires DNS control), but impact on availability/metadata is total for the affected account.

- `src/Core/MTProto/Transport/StreamSocket.php:251` — no TLS protocol floor on the client handshake; `STREAM_CRYPTO_METHOD_TLS_CLIENT` accepts whatever the linked libcrypto will negotiate, including TLS 1.0/1.1 and CBC suites:
  `src/Core/MTProto/Transport/StreamSocket.php:251` — `$enabled = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);`
  No `crypto_method`, no `STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT` (confirmed defined, value 33) and no cipher list appears anywhere in `src/Core/**` (`grep -rn "crypto_method\|STREAM_CRYPTO_METHOD" src/Core/` returns only this one site).
  Triggering condition: an active MITM on the opt-in TLS path **and** a linked libcrypto that still permits TLS < 1.2 for the client role (the box here runs OpenSSL 3.0.13 in PHP, 3.5.5 system-wide; whether TLS 1.0 is actually reachable was not verified — I did not dial anything).
  Blast radius: downgrade to a pre-1.2 CBC handshake on the stream that carries MTProto frames. Constrained: `tls` defaults to `false` (`src/Core/MTProto/Client.php:65` — `protected bool $tlsEnabled = false;`), so this affects only callers that opted in via `setTls(true)`.
  Likelihood: conditional on host libcrypto config; not verified on this machine.

## `SELF-TESTED-ONLY`

- `tests/Core/MTProto/LoggingSeamTest.php:117-127` — asserts only metadata shape: `assertSame(1, $calls[1]['context']['messages']); assertGreaterThan(0, $calls[1]['context']['bytes']);`. Missing assertion: that no recorded context anywhere contains a substring of the session's `authKey` or of `SessionData::exportString()`. Nothing in the suite would fail if a future edit added `'auth_key' => bin2hex($authKey)` to a log context.
- `tests/Core/MTProto/Transport/StreamSocketPeerNameTest.php:220-241` (`test_direct_path_does_not_silently_ignore_a_tls_request`) — asserts `assertStringStartsWith('TLS', (string) ($crypto['protocol'] ?? ''))`. Missing assertion: that the negotiated protocol is at least TLS 1.2, which is why the `STREAM_CRYPTO_METHOD_TLS_CLIENT` floor gap above is invisible to the suite.
- `tests/Core/MTProto/Transport/StreamSocketPeerNameTest.php:245-262` (`test_client_encrypted_path_honours_the_proxy_configuration`) — reflection-invokes `connectEncrypted` and asserts `CONNECT 127.0.0.1:443` reached the proxy. Missing assertion: any equivalent test for `ensureAuthKey` / the `PlainConnection::connect` call at `src/Core/MTProto/Client.php:523`. The proxy-honouring property is asserted for the *encrypted* leg only, which is exactly the leg that is wired correctly, so the one unwired leg is uncovered.
- `tests/Core/MTProto/Transport/RelayServerTest.php`, `RelayTcpGuardW10Test.php`, `WebSocketRelayServerTest.php` — all inject their own `$upstreamResolver` (loopback echo), so the default resolver at `src/Core/MTProto/Transport/RelayServer.php:86` / `WebSocketRelayServer.php:118` is never executed. Missing assertion: that the default upstream resolver establishes any transport-level authentication of the DC it dials.

## `FALSE POSITIVES AVOIDED`

- `src/Core/MTProto/Crypto/ServerDhHandshake.php:176` — `if ((int) ($req['public_key_fingerprint'] ?? -1) !== $this->fingerprintWireValue())` is a non-constant-time `!==` on attacker-controlled content, but the value is `SHA1(TL_string(n) ‖ TL_string(e))` over the **relay's public** RSA key (`src/Core/MTProto/Crypto/ServerDhHandshake.php:291-296`). It is a public constant, not a secret; a timing difference leaks nothing.
- `src/Core/MTProto/Crypto/PacketCodec.php:139-142` — `sprintf('MTProto session_id mismatch: expected %d, got %d.', ...)` interpolates a session id. `session_id` is a client-chosen random echoed on the wire (`src/Core/MTProto/Connection/EncryptedConnection.php:108`), not key material.
- `src/Core/MTProto/Connection/EncryptedConnection.php:216-222` — `hash_equals((string) $pingId, (string) ($pong['ping_id'] ?? ''))` is correct, and the accompanying `var_export($pong['ping_id'], true)` in the exception message is a server-supplied integer, not a secret.
- `src/Core/MTProto/Connection/EncryptedConnection.php:141` / `src/Core/MTProto/Connection/PlainConnection.php:95` — `'error' => $e->getMessage()` is logged at `error`. Every reachable exception in `src/Core/MTProto/**` interpolates only lengths, offsets, constructor ids and integers; the `grep` for `sprintf`/`var_dump`/`json_encode`/`__toString` in `src/Core/` found no site that formats a key, nonce or frame.
- `src/Core/MTProto/Transport/StreamSocket.php:188` — the same `$options` (carrying `ssl` → `peer_name`) is passed to `stream_context_create` for the **proxy** socket at `src/Core/MTProto/Transport/StreamSocket.php:318`. This is not TLS-on-the-wrong-hop: the transport is `tcp://` (`StreamSocket.php:310`), so the `ssl` block is inert there; the only `stream_socket_enable_crypto` call in the file is `src/Core/MTProto/Transport/StreamSocket.php:251`, invoked on the post-handshake stream at `:216` (direct) and `:340` (tunnelled) — post-CONNECT, post-SOCKS5, exactly once per connection, and never on the proxy socket.
- `src/Core/MTProto/Transport/StreamSocket.php:74` — `return ['verify_peer' => false, 'verify_peer_name' => false];` looks like a silent verification kill switch, but it is reached only from `verificationDisabled()` (`:94-101`) via an explicit `verifyPeer: false` or `TF_INSECURE_TLS`, it is per-call with no static state (`:96-101`), and it always logs `teleframe.mtproto.socket.tls_verification_disabled` at `warning` (`:69-72`). `tests/Core/MTProto/Transport/StreamSocketPeerNameTest.php:365-395` pins both properties.
- All 15 secret comparisons in `src/Core/**` use `hash_equals` (`grep -rn "hash_equals" src/Core/`): `RelayServer.php:174`, `EncryptedConnection.php:216`, `ServerDhHandshake.php:190,357,360`, `AuthKeyFactory.php:71,87,90,278,340`, `PacketCodec.php:114,128`, `PasswordCalculator.php:28`, `PassportDecryptor.php:263`. `grep -rn "strcmp\|strcasecmp" src/Core/` returns nothing. No `==`/`===` on any `auth_key`, `msg_key`, nonce, key, or MAC was found.
- `src/Core/MTProto/SessionData.php:74-92` — `toArray()` omits `auth_key` by default and requires an explicit `$includeAuthKey` opt-in, with the reason documented at `:63-72`. Not an exposure surface.
- `src/Core/MTProto/Crypto/AesIge.php:36-47` vs `:70-81` — encrypt and decrypt are not direction-swapped: encrypt is `c = E(p ⊕ iv1) ⊕ iv2` with `iv1←c, iv2←p`; decrypt is `p = D(c ⊕ iv2) ⊕ iv1` with the same feedback update. Correct IGE in both directions.
- All randomness in `src/Core/MTProto/**` is `random_bytes` or `BigInteger::randomPrime` (`grep -rn "mt_rand\|uniqid\|rand(" src/Core/MTProto/` returns nothing): `AuthKeyFactory.php:156,157,245,255,368,372`, `ServerDhHandshake.php:136,214,228`, `PasswordCalculator.php:97`, `EncryptedConnection.php:108`, `MtprotoServerSession.php:117`, `WebSocketFrameCodec.php:190`, `VaultMtprotoAnswerer.php:393`. SRP exponent `a` is `random_bytes(256)` at `PasswordCalculator.php:97`; `PasswordCalculator` compares no secret with `==` (group and scalar checks at `:23-53` use `BigInteger::compare` against public constants).
- `src/Core/MTProto/Transport/WebSocketRelayServer.php:188-190` — the one-shot relay ticket is compared by a caller-supplied `$ticketValidator` callable, not by `==` in `src/Core`; the equality decision lives outside this package's surface, so no in-repo claim either way.

## `NUGGETS`

1. `StreamSocket`'s TLS is genuinely well-built: `verify_peer` + `verify_peer_name` + a `peer_name` pinned to the inner target (`src/Core/MTProto/Transport/StreamSocket.php:77-85`, default `dc.telegram.org` at `:37`) — and `tests/Core/MTProto/Transport/StreamSocketPeerNameTest.php:110-140` proves it end-to-end with a real lying CONNECT proxy, not a mock.
2. The auth_key is never logged, hex-dumped or interpolated anywhere in `src/Core/**`; every `FrameCodec`, `EncryptedConnection`, `Client` and `AuthKeyFactory` log context is lengths, ids, constructor names and hosts only (`src/Core/MTProto/Transport/FrameCodec.php:31-128`).
3. `SessionData` is a plain class with a public `$authKey` and no `__debugInfo()`, so any `var_dump`/`dd`/exception-context dump of a `SessionData` object would print the raw key — no in-repo caller does this, and the repo's own `DcMigrationException` shows the contrasting deliberate pattern at `src/Core/Exceptions/DcMigrationException.php:12,47`.
