You are a READ-ONLY auditor, child level L2, in the PHP package /home/me/Documents/projects/teleframe. You owe ONE narrow thing: an audit of the MTProto CONNECTION STATE MACHINE. You must NOT fix anything, MUST NOT widen scope to other files/surfaces, MUST NOT spawn further subagents (L2 — do exactly this and nothing else), and MUST NOT ask any question — read and decide.

HARD CONSTRAINTS (absolute):
- **STRICTLY READ-ONLY.** Do NOT write/edit any file. Do NOT run git add/commit/push/checkout/stash. Other agents are editing this tree right now.
- **`src/Core/**` is STRICTLY ZERO-REGEX** (`preg_*()` banned, phpstan-enforced; the TL tokenizer is hand-written). Never propose regex there. Any `preg_*` call in `src/Core/**` IS a legitimate finding — report it.
- Session strings, access_hash, auth_key, key material are SECRETS. Never print a real value, never read a `.env`, never propose logging a key/nonce/iv.
- Never open a socket, never dial a real Telegram DC, never start a server or background process. Static reading only.
- Do NOT run the full test suite or `composer verify`. You may run at most ONE focused test file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Every command gets a real `timeout -k 5 <secs>`.

ALREADY FIXED — do NOT re-report these (prior commits cover them):
- `TLRegistry::register()` now canonicalises a schema line before crc32; the wrong-id bug is fixed.
- The revoked-auth-key path is typed `AuthKeyException` at the transport boundary and is terminal.
- `StreamSocket::read()` short-read contract is documented; the internal `readExact()` caller loops correctly. Do NOT report a short-read bug there.
- random_id memoisation, NotificationJob target, revoked_at tombstone — all already done.

YOUR SCOPE — read these files in full and trace their call sites:
- `src/Core/MTProto/Connection/EncryptedConnection.php` (1025 lines — the main event)
- `src/Core/MTProto/Connection/PlainConnection.php`
- `src/Core/MTProto/Client.php` (the call()/callBatch() loop and its read loop)
- `src/Core/MTProto/Transport/FrameCodec.php`
- `src/Core/MTProto/Crypto/PacketCodec.php`
- `src/Core/MTProto/Crypto/AesIge.php`
- `src/Core/MTProto/SessionData.php`
Also grep for every `while (true)` / `while(true)` / `for (;;)` in `src/Core/MTProto/**` and identify the actual termination condition of each.

QUESTIONS YOU MUST ANSWER WITH QUOTED LINES (file:line + the literal source text):
1. IV ROTATION. MTProto obfuscated2 AES-CTR uses a 16-byte IV where bytes 0-3 are the little-endian message offset and bytes 4-15 are the key's 8-byte msg_key (reversed/zeroed per spec). Find the encrypt side and the decrypt side. Does each construct the IV per-message from the CURRENT offset? Do they construct it IDENTICALLY (byte order, msg_key placement, zeroing of bytes 4-7)? An asymmetry desyncs the stream and the only symptom is a decrypt failure far downstream. Quote both IV constructions side by side and diff them mentally.
2. HOSTILE LENGTH / MEMORY DoS. When the frame length is decoded (length prefix, or the 0x7f163f7f obfuscated tag), is it BOUNDED before any allocation or `read()`? If a peer declares 0x7fffffff (2 GiB), what exactly happens? Does the code `str_repeat`/allocate/read a string of the declared size, or refuse? Is the bound per-message sane vs the 2^24 MTProto max? Quote the allocation site(s) and the bound(s).
3. READ LOOPS THAT CAN SPIN. For EVERY `while(true)` in scope: the ACTUAL termination condition, and whether a malicious or broken peer (or a socket that returns 0 bytes / EOF) holds it open indefinitely. Is there an idle/read timeout? Is the cap per-connection or global? Is the cap ENFORCED on the exception path too (i.e. can an early `return`/`throw` inside the loop skip the increment)? Quote the loop header and the break conditions.
4. PACKET LENGTH VALIDITY. MTProto requires `length` to be a multiple of 4 and `>= 16` (after the transport header). Is that checked? A length not divisible by 4 misaligns every subsequent frame. Same question for a length of 0 or negative.
5. AUTH KEY / MSG KEY. Is anything compared with `==` or `===` where `hash_equals` is required? Grep for `==` in the comparison positions across the Crypto/ and Connection/ trees. Is the msg_key / auth_key_id ever placed in an exception message or log line? Quote the comparison(s) or state plainly that all are `hash_equals`.
6. LAYER / salt. `invokeWithLayer` wrap: is layer 227 consistent everywhere? Is the salt exchange (`req_pq_multi`) result actually USED for the DH exchange, or is a hardcoded/session salt re-used? Quote it.

OUTPUT FORMAT — terse, no praise, no filler:
`CRITICAL:` findings — each as `file:line` + the exact quoted line + the precise mechanism + the CONCRETE triggering input (byte values, a specific declared length, a specific proxy response line — not "a malicious peer"). Then the MINIMAL fix in one sentence.
`HIGH:` same shape, less severe.
`NUGGETS:` up to 3 one-liners.
If a category is empty, say `CRITICAL: none found` plainly. DO NOT MANUFACTURE FINDINGS. Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT against a real Telegram DC. If you are unsure whether something is a bug, say "UNSURE" and quote the lines so the parent can decide. Every claim must be traceable to a line you actually read.

I'll start by reading the files in scope.

Let me verify the unbounded-count loop behaviour in the container parsers.

## CRITICAL

**1. The socket's read timeout is the 10-second *connect* timeout, applied for the connection's whole life, and a timeout is misreported as EOF.**
```
src/Core/MTProto/Client.php:544          $socket = StreamSocket::createConnection(
src/Core/MTProto/Client.php:545-552         host / port / proxyConfig / logger / cafile / peerName / tls   ← no `timeout:` argument
src/Core/MTProto/Transport/StreamSocket.php:173    float $timeout = 10.0,     ← the default that is actually used
src/Core/MTProto/Transport/StreamSocket.php:213        stream_set_timeout($socket, self::streamTimeout($timeout));
src/Core/MTProto/Transport/StreamSocket.php:376-381    return $seconds > self::MIN_STREAM_TIMEOUT_SECONDS ? $seconds : …   → 10
```
```
src/Core/MTProto/Transport/StreamSocket.php:671-677
        $chunk = @fread($socket, $length);
        if ($chunk === false || $chunk === '') {
            $logger?->error('teleframe.mtproto.socket.read_failed', ['length' => $length]);
            throw new RuntimeException('StreamSocket: EOF while reading');
```
`fread` on a blocking stream whose `stream_set_timeout` fires returns `''` with `stream_get_meta_data()['timed_out'] === true` — indistinguishable here from a real close. The file itself does the check 60 lines earlier for the proxy path and not here:
```
src/Core/MTProto/Transport/StreamSocket.php:622      $timedOut = ! empty(stream_get_meta_data($socket)['timed_out']);
```
**Triggering input:** a live DC that takes >10 s to answer one RPC — `updates.getDifference` on a cold account, `messages.getMessages` over a slow inter-DC hop. `fread` yields `''` → `RuntimeException('StreamSocket: EOF while reading')` → `Client::call` (`src/Core/MTProto/Client.php:302-311`) catches `RuntimeException` and calls `$this->close()`, so the healthy socket is evicted and the *next* call re-runs the full `req_pq_multi → req_DH_params → set_client_DH_params` handshake. The log says "EOF" for what is a timeout, so an operator debugs a network reset that never happened. Note this is the same 10 s that `Client::KEEPALIVE_IDLE_SECONDS = 45.0` (`src/Core/MTProto/Client.php:49`) sits above.

**Minimal fix:** give `StreamSocket::read()` a `stream_get_meta_data($socket)['timed_out']` branch that throws a distinct timeout error, and give the encrypted path its own read timeout (`createConnection(..., timeout: 60.0)` or a separate `readTimeout` arg) instead of reusing the connect deadline.

## HIGH

**2. The single-call receive loop's three poison caps can all be bypassed — a `msgs_ack`/`new_session_created`-only container advances none of them, and there is no total frame cap or wall-clock deadline.**
```
src/Core/MTProto/Connection/EncryptedConnection.php:780        while (true) {
```
Inside the container branch the loop delegates to:
```
src/Core/MTProto/Connection/EncryptedConnection.php:918-926        if ($name === 'new_session_created') { … $salt = …; continue; }     ← no counter
src/Core/MTProto/Connection/EncryptedConnection.php:927-934        if (in_array(TLRegistry::id($name), $transientIds, true)) { … continue; }  ← no counter
```
`$transients` is only incremented for a *bare* transient frame (`:789-790`), `$strays` only for a foreign `rpc_result` (`:839` → `tallyStrayResult`), `$outOfBand` only for the six enumerated update ctors (`:816`, `:832`). The container path increments none of them, so the documented "at most `MAX_TRANSIENT_MESSAGES` … then the stream is declared broken" does not hold there. **Triggering input:** a peer that answers with a steady stream of abridged frames, each one a `msg_container` whose only member is `msgs_ack` (constructor `0x62d6b459`) — the loop never terminates, and because bytes keep arriving the 10 s read timeout never fires either. The batch sibling is correctly bounded, which is the asymmetry:
```
src/Core/MTProto/Connection/EncryptedConnection.php:550-558        $frameCap = count($pending) * 3 + 10;  … if ($framesRead >= $frameCap) throw …
```
Against a genuine DC this needs Telegram itself to misbehave, so likelihood is low — but the guard was added specifically for "an adversarial/unbounded stream" (`:53`) and it does not cover this path. **Minimal fix:** add a total `$framesRead` counter to `receiveDecodedResponse` capped the way `receiveBatchResults` already is.

**3. `bad_msg_notification` is handled on the bare path and inside a batch, but not inside a single-call container — it is returned as the answer and destroys the diagnostic.**
```
src/Core/MTProto/Connection/EncryptedConnection.php:345-352        if (($result['_'] ?? '') === 'bad_msg_notification') { throw … code %d for msg_id %s (seq %d) }
src/Core/MTProto/Connection/EncryptedConnection.php:652-659        if ($name === 'bad_msg_notification') { throw … }        ← batch path
src/Core/MTProto/Connection/EncryptedConnection.php:935-941        if ($name === 'rpc_result' && … ) { … }  return ['message' => $body, 'salt' => $salt];   ← single-call path: no such check
```
**Triggering input:** a container holding `[bad_msg_notification{error_code:16, bad_msg_id:N, bad_msg_seqno:M}]` — `parseNakedContainer` returns it as the actionable body, `receiveDecodedResponse:821` returns it, and `runCall:360` throws the generic `"unexpected response 'bad_msg_notification'"`. The error code and the offending `msg_id`/`seq_no` are lost, and the generic `RuntimeException` makes `Client::call` evict a connection that is merely out of seq_no. **Minimal fix:** hoist the `bad_msg_notification` check into `parseNakedContainer` next to the `new_session_created` and stray checks.

**4. Inbound frame cap is 2 MiB, an eighth of the protocol's 2^24 maximum — a legitimately large response is refused outright.**
```
src/Core/MTProto/Transport/FrameCodec.php:23     private const MAX_FRAME = 2 * 1024 * 1024;
src/Core/MTProto/Transport/FrameCodec.php:82-89  $len = $len4 << 2;  if ($len < 1 || $len > self::MAX_FRAME) { … throw new RuntimeException("FrameCodec: invalid abridged frame length {$len}"); }
```
The bound is correctly applied *before* `readExact` (`:90`) — a declared `0x7fffffff` cannot allocate; the 3-byte form maxes at `0xFFFFFF << 2` = 64 MiB and is refused. The problem is the ceiling, not the floor: an `updates.getDifference` / `messages.getMessages` container over 2 MiB is a hard protocol error rather than a slow read, and the outbound side is capped at 32 KiB (`:73 MAX_BATCH_CONTAINER_BYTES`) so nothing warns you the inbound cap is tighter than the wire. **UNSURE** whether real DCs frame above 2 MiB on a single abridged frame — that is the question the parent should settle. **Minimal fix:** raise `MAX_FRAME` to 2^24 (or make it configurable) and keep the pre-allocation check.

**5. `PacketCodec` validates the declared payload length only against the buffer, never against the `length % 4 == 0` / `>= 16` rules.**
```
src/Core/MTProto/Crypto/PacketCodec.php:136,162,170
        $dataLen = unpack('V', substr($decrypted, 28, 4))[1];
        if ($dataLen < 1 || $dataLen > strlen($decrypted) - 32) { throw … }
        $payload = substr($decrypted, 32, $dataLen);
```
To answer the question precisely: length `0` **is** rejected (`$dataLen < 1`), negative is impossible (`unpack('V')` is unsigned), and a non-multiple-of-4 length **cannot** misalign subsequent frames here — the stream is delimited by the abridged frame, not by this field, and `AesIge::decrypt` already rejects any ciphertext whose length is not a multiple of 16 (`src/Core/MTProto/Crypto/AesIge.php:65-67`). So this is spec non-conformance, not a desync: a `dataLen` of 5 or of `strlen($decrypted)-32` (zero padding) is accepted and produces a payload that fails later in `TLDecoder` with an unrelated message. **Minimal fix:** add `$dataLen % 4 !== 0 || $dataLen < 16` to the existing bound so the error names the real fault.

**6. The HTTP-proxy header read is the only unbounded read in the tree.**
```
src/Core/MTProto/Transport/StreamSocket.php:569-581
        $data = '';
        while (! str_contains($data, $boundary)) {
            $chunk = @fread($socket, 8192);
            if ($chunk === false || $chunk === '') { self::failProxyRead($socket, $what); }
            $data .= $chunk;
        }
```
No size cap, unlike its WebSocket twin which does bound itself:
```
src/Core/MTProto/Transport/WebSocketRelayServer.php:378-380        if (strlen($buffer) > 16 * 1024) { throw new RuntimeException('…handshake request too large'); }
```
**Triggering input:** an HTTP proxy (or a MITM on a plaintext `http://` proxy hop) that answers `CONNECT 149.154.167.51:443 HTTP/1.1\r\nX-Pad: ` and then streams filler without ever sending `\r\n\r\n` — `$data` grows 8 KiB per read for the full 10 s window. **Minimal fix:** cap `$data` at 16 KiB and throw, mirroring `readHandshakeRequest`.

## NUGGETS

- **Q1 (IV rotation) — the premise does not match the code, and there is no asymmetry to find.** There is no per-message IV anywhere: obfuscated2 here is a *stream* cipher with one 16-byte IV per direction and a monotonic byte offset (`src/Core/MTProto/Transport/Obfuscated2Cipher.php:71-87`), and encrypt and decrypt are literally the same static method:
  ```
  src/Core/MTProto/Transport/Obfuscated2Cipher.php:79        $out = self::xcryptAt($data, $this->decryptKey, $this->decryptIv, $this->fromClientFed);
  src/Core/MTProto/Transport/Obfuscated2Cipher.php:82        $out = self::xcryptAt($data, $this->encryptKey, $this->encryptIv, $this->toClientFed);
  src/Core/MTProto/Transport/Obfuscated2Cipher.php:102       $counter = self::addToCounter($iv, $offset >> 4);
  ```
  Offsets line up: the header tail is decrypted at offset 56 for 8 bytes and `fromParsedHeader` seeds the counter at `HEADER_SIZE` = 64 (`:56-57`), and `addToCounter` is big-endian over all 16 bytes (`:118-136`), which is what OpenSSL's `aes-256-ctr` does. Directions are not swapped at any call site (`RelayServer.php:195/197`, `WebSocketObfuscated2Link.php:90/134/167`). Separately: the DC-facing client never uses obfuscated2 at all — `Client::connectEncrypted` writes a bare `"\xef"` (`src/Core/MTProto/Client.php:553`).
- **Q5 is clean.** Every secret comparison in the Crypto/ and Connection/ trees is `hash_equals`: auth_key_id `src/Core/MTProto/Crypto/PacketCodec.php:114`, msg_key `:128`, ping_id `src/Core/MTProto/Connection/EncryptedConnection.php:216`, dh_prime `src/Core/MTProto/Crypto/AuthKeyFactory.php:71`, nonce/server_nonce `:87`/`:90`, new_nonce_hash1 `:278`, SHA-1 prefix `:340`. The `==`/`===` that remain are ints, lengths and constructor names (`PlainConnection.php:130` zero-auth-key-id, `AuthKeyFactory.php:163`/`179` nonce and *public* key fingerprint). No auth_key, msg_key, nonce, iv or session string appears in any exception message or log context anywhere in scope.
- **Q6 is clean.** Layer 227 has exactly one definition and one use (`EncryptedConnection.php:38` and `:309`), and the salt helper is *not* silently hardcoded: `AuthKeyFactory::serverSalt()` (`src/Core/MTProto/Crypto/AuthKeyFactory.php:53-56`) is never called from `src/` at all, and `generate()` returns a `SessionData` with `serverSalt` defaulting to 0 (`:282-286`) — which is what the spec requires for the first packet on a new auth key. The real salt arrives later via `new_session_created` / `bad_server_salt` and is mirrored into the session at `EncryptedConnection.php:968-972`.
