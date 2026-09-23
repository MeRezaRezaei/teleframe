# Round 2 — MTProto Crypto + Transport Security (read-only inspection)

Branch `main` @ 5e7e447c. Scope: `src/Core/MTProto/` — `Crypto/`, `Connection/`,
`Transport/`, `SessionData.php`. Findings are weaknesses, not confirmed exploits.

## Findings

### R2-MS-1 MEDIUM — ServerDhHandshake uses a fixed, tiny constant pq (101·65537)
`src/Core/MTProto/Crypto/ServerDhHandshake.php:53-55,142`

```php
private const PQ_FACTOR_1 = 101;
private const PQ_FACTOR_2 = 65537;
...
$this->pq = (new BigInteger(self::PQ_FACTOR_1))->multiply(new BigInteger(self::PQ_FACTOR_2))->toBytes();
```

Every req_pq returns the *same* 21-bit semiprime; the server's "factorization
proof" (the client splitting pq inside req_DH_params) is a sham — any client can
hardcode p/q. MTProto requires a per-session random pq (~31–63 bit primes), also
giving an anti-DoS/anti-impersonation property at the inbound terminal. The DH
secrecy itself survives (2048-bit safe prime + random secret), so this is not a
key-recovery bug, but it removes the mode's only proof-of-work and is a spec
violation observable by any client of the relay.

Recommendation: generate a fresh random semiprime (two random primes p<q within
2^31..2^63) per handshake, and factor/issue it in resPQ as the official server
does.

### R2-MS-2 LOW — DH exponents are uniform 256-byte, not bounded to [2, p-2] (spec recommends 2^2048..2^(2048+63))
`src/Core/MTProto/Crypto/AuthKeyFactory.php:245`
`src/Core/MTProto/Crypto/ServerDhHandshake.php:200`

```php
$b = new BigInteger(random_bytes(256), 256);
...
$secret = new BigInteger(random_bytes(256), 256);
```

No floor `>= 2` or `<= p-2` assertion on the chosen exponent before modPow.
Practically the chance of a degenerate exponent is negligible, but MTProto
explicitly recommends secret exponents in `[2^2048, 2^(2048+63))`; a plain
random 2048-bit value loses the extra 63 bits and omits the invariant check
entirely. Client-side g_a (AuthKeyFactory.php:242) and server-side g_b
(ServerDhHandshake.php:256) range checks ARE present and correct — that half is clean.

Recommendation: check `1 < b < p-1` and bias the exponent into the upper range.

### R2-MS-3 MEDIUM — Obfuscated2Codec documents header sanity rules but never enforces them
`src/Core/MTProto/Transport/Obfuscated2Codec.php:15-24` (doc) vs `:76-128` (parseHeader)

The class comment specifies: first byte must not be `0xef`, bytes 0-4 must not
collide with plain-transport init markers, bytes 4-8 must not be all zero.
`parseHeader()` only enforces `strlen($header) === HEADER_SIZE` and a known
decrypted tag. Degenerate headers (leading `0xef`, zero window, colliding
prefixes) are accepted and key-derive normally. For an unkeyed/loopback listener
(which the W-10 auth note already warns is an open proxy) this lets peers drive
protocol/transport confusion and denies the spec's degenerate-keystream guard.

DC id is range-mitigated downstream (`RelayServer::resolveDcId` accepts 1..150 and
falls back to the default DC on anything else), so the missing piece is the raw
header checks.

Recommendation: in `parseHeader`, reject `$header[0] === "\xEF"`, `substr($header,4,4) === "\0\0\0\0"`, and any plain-transport init collision before deriving keys.

### R2-MS-4 LOW — Client DH: no length validation of `server_nonce` from resPQ
`src/Core/MTProto/Crypto/AuthKeyFactory.php:166`

```php
$serverNonce = $resPqObj['server_nonce'];
```

A resPQ carrying a non-16-byte `server_nonce` passes straight into
`tmpAesKey`/`tmpAesIv` (lines 222-223) and every later nonce-echo compares the
same malformed length via `hash_equals` — all future echoes then "match", so a
length-malformed nonce can be carried through to a derived auth key instead of
aborting the handshake. Server replica (ServerDhHandshake:141) correctly uses
`random_bytes(16)`; the client side never asserts the length.

Recommendation: `if (strlen($serverNonce) !== 16) throw` immediately after resPQ.

### R2-MS-5 LOW — PacketCodec::decryptPacket: no message_id monotonicity / seq_no parity check (replay staleness)
`src/Core/MTProto/Crypto/PacketCodec.php:146-158`

`message_id` is checked positive and ≤ 300 s future, but there is no "must be
strictly newer than the last accepted id" and no `seq_no` parity/increase check.
An attacker who captured a previous authenticated packet of the same session can
re-deliver it — it passes msg_key integrity and session_id binding — injecting a
stale update/pong/ack into a freshly reconnected session that reuses persisted
salt/session state. Impact is bounded (rpc_results still demux by req_msg_id),
so this is a hardening gap, not a plaintext/key break.

Recommendation: track last-seen `message_id`/`seq_no` per session and reject
non-monotonic or wrong-parity server messages.

### R2-MS-6 LOW — StreamSocket HTTP CONNECT reads the proxy response without a size cap
`src/Core/MTProto/Transport/StreamSocket.php:403-415`

```php
$data = '';
while (! str_contains($data, $boundary)) {
    $chunk = @fread($socket, 8192);
    ...
    $data .= $chunk;
}
```

A misconfigured or malicious proxy can stream bytes indefinitely (no cap on
`strlen($data)`, no timeout enforcement inside the loop beyond the socket's
stream timeout) → unbounded memory growth at client connect time. SOCKS5 paths
(`readProxyBytes`) are bounded and fine.

Recommendation: cap accumulated head at e.g. 64 KiB (and enforce a deadline).

### R2-MS-7 LOW — SessionData/auth material handling is clean; one doc mismatch: proxy fallback
`src/Core/MTProto/Transport/StreamSocket.php:165-169`

```php
if ($proxyHost === null || $proxyHost === '' || $proxyPort === null) {
    throw new RuntimeException('StreamSocket: proxy config requires a host and a port');
}
```

Code REJECTS a proxy entry missing host/port (safe). `AGENTS.md` ("a proxy entry
missing host/port falls back to direct") claims a silent **fallback to direct**
— which would be a credential-leak vector (tunneled traffic goes unproxied).
Code is the safer behavior; only the doc is wrong. Fix the doc, keep the throw.

### R2-MS-8 LOW — 2FA SRP: no abort when the derived shared secret S degenerates to 0
`src/Core/MTProto/Crypto/PasswordCalculator.php:83-91`

```php
$kgx = $k->multiply($gx);
$diff = $srpB->subtract($kgx)->divide($p)[1];
...
$S = $diff->modPow($exp, $p);
```

`assertSrpScalarsValid` (lines 20-32) does check `0 < B < p`, `B mod p != 0` and
`u != 0` — all constant-time-safe BigInteger compares, no `==` on digests. The one
missing guard is `$diff === 0` (B ≡ k·g^x ⇒ S=0 ⇒ K becomes a public constant).
Within an authenticated MTProto session the server is trusted, so impact is
hardening-only: add `if ($diff->equals(new BigInteger(0))) throw` (re-fetch
account.getPassword), and sanity-check `g` (2 ≤ g < p) while at it.

### R2-MS-9 INFO — Nonce echo compared with `!==` instead of hash_equals
`src/Core/MTProto/Crypto/AuthKeyFactory.php:163`

```php
if ($resPqObj['_'] !== 'resPQ' || $resPqObj['nonce'] !== $nonce) {
```

The nonce travels in cleartext on the wire, so a timing leak here has no
practical value; purely a consistency/style deviation from the `hash_equals`
pattern used everywhere else in the handshake.

## Clean checks (verified, no action)

- **2FA SRP**: no `==`/`===` digest compare anywhere in the password path — scalars
  and `u` validated (PasswordCalculator.php:20-32); `hash_equals` used for every
  digest (msg_key, RSA-PAD sha256, new_nonce_hash1, acceptSecret token, nonce
  echoes).
- **DH params (client)**: prime pinned by equality to KNOWN 2048-bit safe prime,
  `g` bounded 2..7 (AuthKeyFactory.php:66-74); g_a/g_b range checks on both halves.
- **AES-IGE**: no ECB/one-shot misuse; per-packet keys derive from auth_key +
  msg_key (PacketCodec.deriveKeys), handshake uses one-time tmp keys, RSA-PAD uses
  fresh random temp_key + zero IV per attempt (spec) — no IV reuse.
- **MTProto 2.0 padding**: 12–1024 bytes random, length forced to multiple of 16
  (PacketCodec.php:73-79); msg_key verified via hash_equals BEFORE fields are used.
- **Obfuscated2 key derivation**: from-client key/iv = header[8:56] forward,
  to-client = reverse of the same 48-byte window — matches the obfuscation spec;
  CTR keystream offset tracked per direction (Obfuscated2Cipher) so none is reused.
- **StreamSocket**: TLS applied to the tunneled stream post-handshake, never the
  proxy hop (StreamSocket.php:199-207); peer verification ON by default,
  TF_INSECURE_TLS opt-out explicit; proxy username/password never logged; SOCKS5
  auth minimal-privilege (only requested method offered). Frame size capped at 2 MiB
  (FrameCodec MAX_FRAME).
- **Session persistence**: auth key material appears only in SessionData
  export/toArray (by-design credential, vault-encrypted per TelegramAccount.php:71);
  every PSR-3 log context in Client/EncryptedConnection/AuthKeyFactory is metadata
  (dc, lengths, method, error strings) — no session string, no auth key, no payload;
  logger defaults to NullLogger (silent by default). No key material in any
  exception message found.

## Disposition (2026-09-23)

### R2-MS-3 MEDIUM — Obfuscated2Codec header sanity rules — FIXED

`parseHeader()` now enforces the checks the class doc always promised, before
any key derivation: leading `0xef` is rejected, bytes 4-8 all-zero rejected,
and bytes 0-4 colliding with a plain-transport init prefix
(`HEAD`/`POST`/`GET ` /`OPTI`, TLS ClientHello `16030102`,
`\xEE\xEE\xEE\xEE`, `\xDD\xDD\xDD\xDD` — the exact vendored-GramJS
`FORBIDDEN_OBFUSCATED_PREFIXES` set) rejected, all throwing
`Obfuscated2Exception` (already caught + connection dropped by
`RelayServer::serveOnce` / `WebSocketRelayServer`).

- `src/Core/MTProto/Transport/Obfuscated2Codec.php:69-77` (`FORBIDDEN_PREFIXES`),
  `:105-125` (three guards in `parseHeader`).
- Byte-for-byte compatibility preserved: the GramJS-shaped test helper
  (`clientHeader`) and the live probes pass unchanged; `0xee` as a lone first
  byte remains accepted (`test_plain_transport_markers_in_the_nonce_are_accepted`),
  and dc_id sanity stays downstream of `RelayServer::resolveDcId` (1..150, else
  default) because the vendored tgweb writes a random 16-bit dc — no dc check
  was added here.
- Tests: 3 new rejection tests in
  `tests/Core/MTProto/Transport/Obfuscated2CodecTest.php:111-149`. Run:
  `vendor/bin/phpunit tests/Core/MTProto/Transport/` — **61 tests, 425 assertions,
  OK**; `vendor/bin/phpstan` on the file — clean.

### R2-MS-1 MEDIUM — ServerDhHandshake fixed 101·65537 pq — FIXED (real, not a false positive)

Read `ServerDhHandshake.php` (server half, plays "Telegram" to the browser/apiws
client): the pq is NOT derived from received data — `handleReqPqMulti()` issued
`PQ_FACTOR_1 * PQ_FACTOR_2` (101·65537, 21-bit) on *every* req_pq_multi, and
101/65537 is not an internal test vector (it reaches every resPQ; the transcript
tests are the consumers, not the source). So the finding is real: any client
could hardcode p/q (no proof-of-work, spec violation observable on the wire).

Fix: fresh random semiprime per handshake — `freshPq()` draws two
`BigInteger::randomPrime(32)` primes (∈ [2^31, 2^32), product ~62-64 bits, the
spec's fattable pq window; `PqFactorizer` proven against it by the transcript
tests). The primes are not retained; the existing `p*q === pq` check
(`:194`) verifies the client's req_DH_params factorization, so a skipped/replayed
factorization is caught exactly as the official server does.

- `src/Core/MTProto/Crypto/ServerDhHandshake.php` — removed `PQ_FACTOR_1/2`
  consts; `:137` (`$this->pq = $this->freshPq()`), `:160-166` (`freshPq()`).
- Tests: new `ServerDhHandshakeTest::test_every_handshake_issues_a_fresh_random_semiprime_pq`
  (`:233`) — asserts pq differs across handshakes, is not [101,65537], sits in
  62-64 bits, and factorizes back. Run:
  `vendor/bin/phpunit tests/Core/MTProto/Crypto/` — **13 tests, 123 assertions, OK**;
  `tests/Core/Wire/{PqFactorizerTest,AuthKeyFactoryOfflineTest}` — 25 tests OK;
  phpstan on the file — clean.
- Out of scope (unchanged): `tests/Core/Wire/FakeHandshakeServer.php:99-100`
  keeps the constant 21-bit pq — test-only fake, not the audited server half.

Note: R2-MS-2 / R2-MS-4..9 (LOW/INFO) remain untouched — not part of this
disposition.
---

## Disposition — R2-MS-9 (2026-09-23, verification pass)

**INFORMATIONAL (closed).** Style-only deviation: `AuthKeyFactory.php:163` still
uses `!==` for the cleartext nonce echo. The nonce travels in cleartext, so a
timing leak has no practical value; every digest compare in the handshake already
uses `hash_equals`. No action required — finding closed as informational.
