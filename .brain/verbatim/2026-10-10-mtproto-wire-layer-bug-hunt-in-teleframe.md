L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Only read. Bound every command: `timeout -k 5 <secs> <cmd>` (10-40s for reads); exit 124 is a named failure to report, not a silent retry.

YOUR SUBSYSTEM: the MTProto wire layer — `src/Core/MTProto/` in full (Client, Connection/EncryptedConnection, Crypto/, TL/, Transport/, SessionData.php, FrameCodec, AuthKeyFactory, StreamSocket, PlainConnection, Obfuscated2Codec).

HUNT FOR REAL DEFECTS, in priority order:
1. Frame parsing: length/alignment off-by-one, partial reads, a frame split across TCP segments not being reassembled, a read returning 0 bytes treated as EOF when it is not, infinite loop risk when a frame yields fewer bytes than expected.
2. Cryptographic misuse: key/IV reuse, nonces, msg_id sequencing and the msg_id/date-vs-server-time rule, auth key confirmation, padding leaks of length.
3. Concurrency/atomicity: blocking `call()` plus `callBatch()` demux by inner msg_id — a duplicate or out-of-order msg_id, a response arriving for an unknown msg_id, a batch response set never fully drained.
4. Resource leaks: sockets/streams never closed on error paths, missing finally blocks, connections retained after exception.
5. Proxy paths (`connectViaProxy`, `httpTunnel`, `socks5Tunnel`): a proxy entry missing host/port silently falls back to direct (stated behaviour — verify whether it is actually silent or logs), TLS applied to the wrong hop, buffer handling in the tunnel.
6. Obfuscated2 transport: the protocol's obfuscation must be validated; a length/alignment bug there corrupts every packet.
7. Zero-regex violations: `preg_*()` in `src/Core/**` is FORBIDDEN and phpstan enforces it. Report ANY occurrence with file:line.
8. Type/overflow: 64-bit ids, int128/int256 handling, bytes decoded as text (MySQL error 1366 is exactly "a TL bytes field decoded as text").

METHOD: read carefully; for each candidate, construct a concrete failure scenario (what input/state causes the bad outcome). Do NOT report style opinions or theoretical concerns — only a defect with a reachable trigger. If you suspect something, try to REFUTE it by reading further; if you cannot, report as SUSPECTED with confidence and the refutation attempt made.

You MAY nest subagents (your children are L3, depth cap 5) to parallelise across Connection/Crypto/TL/Transport — explicitly encouraged.

RETURN a numbered findings list. For each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, one-sentence defect statement, concrete trigger, confidence with refutation attempt noted. Then a "RULES OUT" section for things checked and found correct. Quote real code. Never claim a defect you did not actually find in the source.

I'll start by mapping the subsystem, then fan out subagents across the sub-areas.

No `preg_*` in `src/Core/` — rule 7 clean. Dispatching L3 children across the sub-areas while I take Client + Connection myself.

Now my own lane: Client.php, Connection/EncryptedConnection.php, PlainConnection.php, SessionData.php.

# MTProto Wire Layer — L2 Bug-Hunt Report

**Scope:** `src/Core/MTProto/` in full. Split across 3 L3 children (Crypto/TL succeeded; Transport ran >1h without returning — its scope was re-verified by me directly and is marked as such). No files were modified.

---

## FINDINGS

### 1. CRITICAL — the auth-key DH handshake bypasses the configured proxy entirely
`src/Core/MTProto/Client.php:643`

```php
$plain = PlainConnection::connect($host, $port, logger: $this->logger);
```

`PlainConnection::connect()` accepts `proxy`, `tls`, `peerName`, `cafile` (`PlainConnection.php:51-60`) — none are passed. Named-arg call ⇒ all default to `null`/`false`. The encrypted leg *does* pass them (`Client.php:690-698`).

**Trigger:** any account whose session has no 256-byte auth key yet (`strlen($this->session->authKey) === 256` guard at `:639`). `setProxy()` is wired in production at `src/Laravel/Services/TeleframeClient.php:158` and `:269`. On a fresh/rotated key the client dials `149.154.x.x:443` **directly** — in a network where the proxy is the only route, the handshake hangs or fails; where it isn't blocked, it leaks the real source IP, defeating the operator's intent. The asymmetry is the proof: an existing-key session is proxied, only the bootstrap is not. `setTls()` is dropped on the same path (arguably correct — MTProto handshake is plaintext — but it is not the caller's intent and is never reconciled).

**Confidence: HIGH.** Refutation attempt: searched for another handshake path — `openSocket()` (`Client.php:182`) *does* pass the proxy, but `grep -rn openSocket src/ tests/` returns **only its own declaration**: dead code. No other caller.

---

### 2. HIGH — msg_id replay window is inverted and single-sided, disabling the mandated30s/300s check
`src/Core/MTProto/Crypto/PacketCodec.php:151` (child lane, verified against the spec)

```php
151:  if (($messageId >> 32) >= time() + 300) {
```

Spec (`core.telegram.org/mtproto/description`, Important Checks) requires a **two-sided** window: reject msg_ids **>30s in the future** and **>300s in the past**. This rejects only **300s in the future** — the wrong constant on the wrong side, and **no past bound at all**. The comment at `:146-147` encodes the same mistake, so it reads as deliberate.

**Trigger:** capture any server→client packet, replay it >300s later; `$messageId >> 32` is in the past, the guard passes, `:172-178` returns it as normal.

**Confidence: HIGH** on deviation, MEDIUM-HIGH on impact. Refutation: grepped `EncryptedConnection.php` for inbound msg_id tracking — only outbound `nextMessageId()` exists; the window is not re-checked downstream. Did not hold. (The related "retain last N inbound ids" requirement is also absent — `decryptPacket` is stateless by design.)

---

### 3. HIGH — `unpackString` advances `$offset` past end-of-buffer on truncated padding; a short frame decodes as complete
`src/Core/MTProto/TL/TLSerializer.php:63-64` (child lane, reproduced)

```php
64:            $offset += $padding;
```
Payload is bounds-checked at `:58` and `:75`; the **padding term is not**.

**Trigger:** `chatForbidden#6592a1a7 id:long title:string` — encode 20 bytes, truncate the trailing 2 padding bytes → an 18-byte buffer decodes with **no throw**, `$offset == 20 > strlen == 18`, returning a well-formed `['_' => 'chatForbidden', 'id' => 42, 'title' => 'Hello']`.

**Confidence: HIGH** (reproduced). Refutation attempt — "the next field read catches the overshoot": **holds for non-terminal strings** (confirmed: `auth.sentCodeTypeMissedCall` with padding stripped *does* throw), **fails for terminal strings**, which is the case that matters.

---

### 4. HIGH — `packString` silently truncates any string ≥ 16 MiB
`src/Core/MTProto/TL/TLSerializer.php:38-42` (child lane, reproduced)

```php
39:            $header = "\xfe" . substr(pack('V', $len), 0, 3);
```
24-bit length field, **no max-length guard**. `packString(str_repeat('Z', 16777216))` declares length `0` and unpacks 0 bytes — 16 MiB lost, no exception. `getConstants()` confirms **no string cap exists** (only `MAX_VECTOR_ITEMS`).

**Confidence: HIGH** on mechanism, **latent** on reachability. Refutation: current callers are RSA modulus/exponent (`AuthKeyFactory.php:127-128`) and 512 KiB / 4 MiB chunks (`BackupRunner.php:111`), all under 16 MiB. **Refutation holds for present callers** — latent HIGH, not live. `MAX_BATCH_CONTAINER_BYTES` bounds batches only, not arbitrary single messages.

---

### 5. HIGH — relay accept loop blocks forever on one silent connection (no read timeout)
`src/Core/MTProto/Transport/RelayServer.php:216-218` + `:177-180` — **found by me directly** (the Transport child never returned)

```php
216:            for (; ;) {
217:                $this->serveOnce($server);
```
```php
177:            $header = self::readExact($client, Obfuscated2Codec::HEADER_SIZE);
```
`acceptLoop` serves **sequentially and forever**; `readExact` (`:332-344`) loops on `fread` until 64 bytes arrive, and **no `stream_set_timeout` is ever set on `$client`** — `grep -n 'stream_set_timeout' RelayServer.php` returns nothing (only `stream_socket_accept`'s 30s accept timeout at `:161`, which is a different call).

**Trigger:** open a TCP connection to the relay listener and send zero bytes. `readExact` blocks indefinitely → no timeout ever fires → **every subsequent client is never accepted**. One connection permanently wedges the relay. Compare `StreamSocket`, which sets `stream_set_timeout` at `:362` and carefully bounds every read.

**Confidence: HIGH.** Refutation attempt: looked for a timeout on the accept path and for the `finally` to unblock — neither exists; the `finally` at `:200-209` only runs *after* the blocking read returns.

---

### 6. MEDIUM — SRP `A` sent to the wire without the spec-mandated 256-byte pad
`src/Core/MTProto/Crypto/PasswordCalculator.php:136` (child lane)

```php
132:  $M1 = hash('sha256', $pXorG.$salt1Hash.$salt2Hash.$AForHash.$BForHash.$K, true);
136:      'A' => $A->toBytes(),
```
Every *hashed* use is correctly padded (`:84, :85, :101, :102, :122`); the value actually **transmitted** is not. phpseclib's `BigInteger::toBytes()` strips leading zeros (verified: 129-byte input → 128 bytes). Schema is `inputCheckPasswordSRP A:bytes`.

**Trigger:** `A = g^a mod p` is ~uniform over [1,p−1], so P(top byte == 0x00) = **1/256** — on ~0.4% of 2FA attempts the server receives a **255-byte** `A` while `M1` was computed over the 256-byte padded form.

**Confidence: MEDIUM** (deviation HIGH, impact MEDIUM). Refutation: could not verify whether Telegram's server zero-extends the received `A`; every reference implementation pads to 256. Not refuted. *(The sibling `g_b` at `AuthKeyFactory.php:251` uses `toHex()`, which does **not** strip — the child tested it and withdrew it. Asymmetry is in phpseclib, not this code.)*

---

### 7. MEDIUM — `callMany()` read-timeout retry re-sends the already-answered first request
`src/Core/MTProto/Client.php:463-482` — **found by me directly**

```php
474:                    $remaining = $bodies;
475:                    $firstKey = array_key_first($remaining);
476:                    $results = [$firstKey => $conn->call(...)];   // succeeds479:                    return $results + $conn->callBatch($remaining); // times out here
...
482:                return $conn->callBatch($bodies);   // retry: FULL $bodies, incl. $firstKey
```
`$bodies` is deliberately left unmutated (the comment at `:466-473` explains why the *batch* must not shrink) — but on retry `isInited()` is now true, so line 482 takes the single-container branch and re-sends `$firstKey`, whose result was **already received**.

**Trigger:** any read timeout on the `callBatch` leg of a not-yet-inited connection (fresh session, slow DC). `$firstKey` is then sent twice.

**Confidence: HIGH** on the code fact, MEDIUM on severity. The comment's own stated invariant ("the resend must be the same batch") contradicts what the code does. Impact depends on idempotency: `messages.sendMessage`'s `random_id` de-duplicates, `messages.deleteMessages` / `forwardMessages` / `updateProfile` do not.

---

### 8. MEDIUM — `int128`/`int256` encode has no length validation, unlike the `packInt128` it bypasses
`src/Core/MTProto/TL/TLEncoder.php:63` (child lane)

```php
63:  $type === 'int128' || $type === 'int256' => str_pad((string)$value, $type === 'int128' ? 16 : 32, "\x00", STR_PAD_LEFT),
```
`str_pad` does **not truncate**. The same file's `TLSerializer::packInt128` (`:115-117`) *does* assert `strlen === 16` — and `TLEncoder` never calls it.

**Trigger:** 20 bytes in → 20 bytes out where the schema declares 16; `TLDecoder::rawBytes` (`:93-101`) reads 16 and leaves **4 unconsumed**, so every subsequent field of the enclosing object is read at the wrong offset.

**Confidence: HIGH** mechanism, **latent**. Refutation: current producers are `random_bytes(16)`/`random_bytes(32)` — exact length. Holds for present callers.

---

### 9. MEDIUM — `unpackInt` uses unsigned `V`, so every negative TL `int` decodes as a large positive
`src/Core/MTProto/TL/TLSerializer.php:151-159` (child lane, measured)

```php
156:  ... unpack('V', ...)
```
`packInt(-1)` → `ffffffff` → `unpackInt` → **4294967295**. Same for the whole negative half of the int32 domain.

**Confidence: HIGH** (measured). Refutation: tested constructor ids — a high-bit id (`0xf3ed4c73`) round-trips exactly and `nameOf()` resolves it (64-bit `PHP_INT_SIZE`), so **ids are safe**. Not refuted for *value* fields (`error_code`, `dc_id`, signed lengths). `long` is self-consistent (`'P'` both ways).

---

### 10. MEDIUM — encoder sets flag bits from explicit `flags` even when the field argument is absent
`src/Core/MTProto/TL/TLEncoder.php:19-21` + `:37-46` (child lane)

The second pass *adds* bits for present args but never **clears** bits whose arg is missing; the third pass `continue`s past the missing field, leaving the bit **set on the wire with no payload behind it**.

**Confidence: MEDIUM** (mechanism reproduced; round-trip asymmetry confirmed byte-identical, so it only bites on first encode). Refutation: exactly one caller passes explicit `flags` repo-wide (`src/Bot/Services/BotAccountScope.php:39`) and it targets `auth.importBotAuthorization`, which has **no conditional fields**. Refutation **holds** — latent trap.

---

### 11. MEDIUM — msg_id parity is never checked on receive
`src/Core/MTProto/Crypto/PacketCodec.php:148-150` (child lane)
Spec: "msg_id has even parity for messages from client to server, and odd parity for server to client." Only `$messageId <= 0` is checked; `$fromServer` never constrains parity.
**Refutation: partially held** — the x=0/x=8 key derivation (`PacketCodec.php:118, :121`) already blocks replaying a client→server packet onto the server→client path, so the rule is largely redundant for that attack. Does nothing for a same-direction violation.

---

### 12. MEDIUM — `bad_msg_notification` aborts the batch drain mid-flight, stranding sibling results
`src/Core/MTProto/Connection/EncryptedConnection.php:652-659` (inside `absorbBatchBody`)
The file deliberately **defers** `rpc_error` until every sibling is drained (`:698-713`, rationale at `:700-706`). `bad_msg_notification` throws immediately from the same loop, with no such protection — re-introducing exactly the stranding the deferral was built to prevent. Sibling `rpc_results` then arrive as strays on the next call. Self-healing via the stray cap, but the cap is 8 (`:65`).
**Refutation:** I could not construct a path where a `bad_msg_notification` arrives *without* invalidating the siblings' answers, so I rate this MEDIUM, not HIGH.

---

### 13. LOW — doc/code contradiction: a proxy missing host/port **throws**, it does not "fall back to direct"
`src/Core/MTProto/Transport/StreamSocket.php:337-339` — **found by me directly**
```php
337:  if ($proxyHost === null || $proxyHost === '' || $proxyPort === null) {
338:      throw new RuntimeException('StreamSocket: proxy config requires a host and a port');
```
`AGENTS.md` ("Known gaps") states: *"A proxy entry missing host or port falls back to a direct connection."* The code does the opposite — and `createConnection` (`:225`, `:261`) has no fallback branch. The **secure** behaviour is implemented; the **documented** one is wrong. Answering brief item 5 directly: the fallback is neither silent nor present — it is loud. Docs must be corrected, code must not.

### 14. LOW — `readProxyHead` grows `$data` without bound
`src/Core/MTProto/Transport/StreamSocket.php:600-612` — `while (!str_contains($data, $boundary)) { $data .= fread(...,8192); }`. A malicious/broken proxy streaming header bytes slowly (1B/s) never trips the stream timeout, so `$data` grows until OOM. Needs a hostile proxy; not reachable against Telegram.

### 15. LOW — SRP/DH range checks omit the recommended small-subgroup bound
`AuthKeyFactory.php:242`, `ServerDhHandshake.php:270` — spec-mandated `1 < g_a,g_b < dh_prime−1` **is** implemented; the *"recommended"* `2^{1984} < g_a,g_b` bound is not. `g` is pinned to 3 with a known safe prime (`:66-74`), which constrains subgroup structure.

### 16. LOW — `$seconds << 32` overflows to negative in 2038
`PacketCodec.php:33` — verified: `(2147483648 << 32) | 123 === -9223372036854775685`. Twelve years out; not reachable today.

---

### SUSPECTED (not counted) — obfuscated2 to-client key/IV derivation may not match the spec
`src/Core/MTProto/Transport/Obfuscated2Codec.php:131-134` — **found by me directly**

```php
131:  $decryptKey = substr($window, 0, 32);
132:  $decryptIv  = substr($window, 32, 16);
133:  $encryptKey = substr($reversed, 0, 32);
134:  $encryptIv  = substr($reversed, 32, 16);
```
Since `strrev(window) = strrev(IV₁₆) ‖ strrev(KEY₃₂)`, `$encryptKey` = **strrev(IV₁₆) ‖ strrev(KEY₃₂)[0:16]** — i.e. the IV is folded into the key. The construction I believe the spec requires is *reverse key and IV separately*: `encryptKey = substr($reversed, 16, 32)`, `encryptIv = substr($reversed, 0, 16)`.

**Confidence: LOW/SUSPECTED — I am reporting this as an open question, not a finding.** Refutation attempts, all unsuccessful: (a) `tests/Core/MTProto/Transport/Obfuscated2CodecTest.php:70-71` asserts `substr(strrev($window),0,32)` — but that test is **self-referential** (built by the same author against the same assumption), so it proves nothing about the wire; (b) GramJS `TCPObfuscated.ts/.js` 404s on `main` and `master`; (c) GitHub code search API returns 401 unauthenticated; (d) MadelineProto and Pyrogram paths 404. **This needs one authoritative reference (GramJS/MTProxy/TDesktop) to settle.** It would be CRITICAL if confirmed — it corrupts every packet in the to-client direction.

---

## RULES OUT

**Zero-regex — clean.** `grep -rn 'preg_' src/Core/` returns **nothing**. Independently re-verified by both the TL and Crypto children and by me. Rule 7 satisfied across the whole wire layer.

**AES-IGE — correct in both directions** (child, spec-verified). Encrypt `AesIge.php:38-46`: `c = E(p ⊕ c_{i−1}) ⊕ p_{i−1}`. Decrypt `:72-80`: `p = D(c ⊕ p_{i−1}) ⊕ c_{i−1}`. Round-trip byte-exact. Non-multiple-of-16 rejected loudly both ways (`:28-33`, `:65-67`) — no silent zero-pad.

**Key/IV derivation — byte-for-byte per spec** (child). `msg_key` `PacketCodec.php:83` = middle 128 bits, x=0/x=8 at `:82`/`:118`. `deriveKeys` `:188-194` matches the spec block exactly. IV is msg_key-dependent in both directions → no (key,IV) reuse. Padding `:73-79` yields 12–27 random bytes, total ≡ 0 mod 16, **random** → no length leak. `auth_key_id` = last 8 of SHA1(auth_key), compared with `hash_equals`. `'P'` used consistently for all u64-LE; no `J`/`P`/`Q`/`q` mixing.

**DH handshake + RSA_PAD — correct** (child). `tmp_aes_key/iv` `:311-325`; `new_nonce_hash1` `:102-104`; `server_salt` XOR `:55`; auth_key left-padded to 256 `:269-270`; `fingerprintBytesOf` `:115-133` with the bit-63 mask on both sides at `:173-185` (so a high-sign-bit fingerprint cannot defeat key selection). The child initially suspected the RSA_PAD `>144` guard as CRITICAL, then **refuted itself against the spec** — pq ≤ 2⁶³−1 makes inner data ~100 bytes.

**SRP derivation — fully correct** (child, re-derived against `core.telegram.org/api/srp`): `PH1`/`PH2` (PBKDF2-SHA512 ×100000, 64 bytes) `:88-91`; `k` `:84-85`; `u` `:101-102`; `t = (B − k·v) mod p` with positive-modulo correction `:113-117`; `s_a` `:119-120`; `M1` `:125-132`. `g=3` and the safe prime pinned **before** any exponentiation `:23-31`. `srp_B` exactly 256 bytes, `0< B < p`, `u ≠ 0` all checked.

**PQ factorization — sound** (child): Pollard rho, `g = gcd(|x−y|, n)` is a divisor by construction, retries on `g == n`, all BigInteger (no int truncation), returns `[smaller, larger]` per the spec's p<q.

**Frame parsing — correct** (me). `FrameCodec::receiveAbridgedMessage:77-89`: `0x7f` → 3-byte LE via `unpack('V', readExact(3)."\x00")` ✓; `$len = $len4 << 2`; `len < 1 || len > MAX_FRAME` rejects both 0 and overflow ✓. **A frame split across TCP segments is correctly reassembled** — `StreamSocket::readExact:838-846` loops `while (strlen($buffer) < $length)`, and `read():748-811` returns the result of ONE read with an exhaustive three-shape classification: timeout (`false` + `timed_out` → **retried within a bounded budget, never read as EOF**), genuine EOF (`''` + `eof`, raised at once), hard read error (`false` without `timed_out`, raised at once). The retry only ever re-issues a read that consumed **zero** bytes → cannot desync. `write():662-677` loops on `fwrite` and raises on `0`/`false`. No infinite loop: every read is deadline-bounded.

**Proxy TLS is applied to the right hop** (me). `connectViaProxy` dials the proxy with plain `tcp://` (`:343`), runs the tunnel (`:364-368`), and only *then* calls `enableTargetTls` (`:370-379`). `enableTargetTls:271-307` wraps the already-tunnelled stream and closes the socket on failure. Certificate peer name is the **target**, resolved at `:213` *before* the proxy is known.

**SOCKS5 — protocol-correct** (me). Greeting offers exactly one method,0x02 with creds (`:459`) / 0x00 without (`:475`); RFC 1929 sub-negotiation VER/ULEN/UNAME/PLEN/PASSWD (`:466`) with the 255-byte bounds checked (`:454`, `:483`); CONNECT `VER CMD RSV ATYP addr port` (`:486`) with `socks5AddressBlock:520-528` emitting `"\x03".chr(len).$host` — **the 1-byte domain-name length prefix is present**; reply REP is checked (`:490`) and the variable-length **BND.ADDR+BND.PORT is fully consumed per ATYP** (`:496-512`), so the first payload byte stays aligned.

**HTTP CONNECT is not fooled by a split response** (me). `readProxyHead:600-612` loops until `\r\n\r\n` — the "headers split across two TCP segments" bug is absent. (Residual bytes past the boundary would be dropped, but for CONNECT the target has nothing to send before the client's first byte, so it is unreachable — see finding 14 for the unbounded-growth variant.)

**Obfuscated2 cipher is symmetric and offset-correct** (me). `Obfuscated2Cipher::xcrypt:71-87` advances a **per-direction** counter by exactly `strlen($data)` — so chunk boundaries at arbitrary byte counts stay locked to both peers. `xcryptAt:98-112` seeds AES-CTR at `iv + (offset>>4)` and skips `offset & 15`, so a mid-stream offset never re-issues a consumed counter. `addToCounter:118-136` is correct 128-bit BE carry. Header sanity guards (`0xEF` lead, bytes 4-8 zero, forbidden prefixes) all precede key derivation (`:109-123`). *(The *derivation* itself is the open SUSPECTED item above.)*

**Batch demux / msg_id demux — sound** (me). `call()` demuxes strictly by `req_msg_id` (`:836-843`); strays are capped at `MAX_STRAY_RESULTS=8` (`:853-869`) and never returned as the answer. `callBatch()` allocates **inner ids before the outer id** (`:444` then `:453`) so the outer is strictly greater, and uses `nextContainerSeqNo()` (even) with the counter **not consumed** — the invocation order makes `container == max(inner)+1` hold. `callBatch` clears `batchRequestBodies` in a `finally` (`:489-493`). `$results` can only be incomplete when `$errors !== []`, and that throws first (`:585-592`). `assertBatchWithinBounds:390-407` enforces both documented limits **before** any I/O.

**No resource leaks reachable** (me + child). I specifically tested the candidate "socket not closed when `writeInit` throws": **refuted** — `$socket` is a local, and PHP frees the stream resource when the frame unwinds. `Client::ensureAuthKey:660-663` closes the plain connection on error; `callToHost:620-624` has a `finally`; `RelayServer::serveOnce:200-209` closes **both** sockets in a `finally`, which also covers the `pump()` write-failure throw at `:323` that has no `finally` of its own.

**`MtprotoServerSession` — defensively coded** (me). `decodeRequest:178` bounds-checks `offset+16` before the header unpack; `:187` bounds-checks `bodyLen` against the **actual** payload length; the `$count` read at `:169` on a 4–7 byte payload yields `null`, and `null < 1` → throws. `peelInvokeAfterMsg:318-324` is length-guarded. `nextServerMessageId:414` yields ≡1 (mod 8), odd, strictly increasing.

**TL layer** (child). Zero regex. All four fixed-width readers validate **before** slicing/unpacking — verified empirically, every truncated variant throws, never a silent short read. **All 2452 registered signatures walked programmatically: 0 fields reference an undefined flag word and 0 have duplicate field names** — the CRITICAL-class flags-bit failure the brief warned about is **absent**. `bit >= 31` never occurs (0 hits). Boxed/bare `Vector` collapsed correctly by `TLSignatureParser:146-161`; 0 bare `Vector` types survive. `MAX_VECTOR_ITEMS = 10000` enforced on **both** decode paths. Registry integrity: 2452 names / 2555 ids, **0 ids mapped to 2 names**, `mirrorIdDivergenceReport` clean.

**`SessionData`** (me). `authKey` is **excluded from `toArray()`** by default (`:79-95`) — the credential cannot ride into a log line or API response silently. Legacy4-field import supported (`:53-63`).

---

## Lane note (honest)

The **Transport L3 child (`aae1597c…`) ran >1h and never returned** — its reply line was cached and unchanged for ~30 minutes. Per the first-hit rule I did not cancel on a cached line; I waited it out, then released the lane and **re-verified its entire scope myself** (proxy paths, TLS hop, SOCKS5, HTTP CONNECT, `FrameCodec`, `readExact`, `Obfuscated2Cipher`, `Obfuscated2Codec`, `RelayServer`, `RelayFrameDialBridge`). Findings 5, 13, 14 and the SUSPECTED obfuscated2 item are **mine, from direct reading** — not child output. Nothing in this report is attributed to that child.
