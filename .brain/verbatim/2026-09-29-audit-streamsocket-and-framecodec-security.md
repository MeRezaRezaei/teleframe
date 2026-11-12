READ-ONLY audit, FAST and SHALLOW, in the PHP repo /home/me/Documents/projects/teleframe. Do NOT write, edit, git add/commit/push/checkout/stash any file. Do NOT run the full test suite or `composer verify`. Do NOT open any socket, dial Telegram, or start any background process. Every command must be wrapped in a real timeout, e.g. `timeout -k 5 20 <cmd>`.

Read ONLY these two files, nothing else, and answer four narrow questions:
- /home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/StreamSocket.php (700 lines)
- /home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/FrameCodec.php (134 lines)

QUESTIONS:
1. SOCKS5 and HTTP CONNECT: is the proxy RESPONSE STATUS LINE actually PARSED, or is a "200" merely ASSUMED/assumed-success? Quote the exact lines. If a `407 Proxy Authentication Required`, a `3xx` redirect, or a SOCKS5 error reply (non-zero REP byte) comes back, what does the code do with the bytes — does it feed them into the TLS/MTProto stream, or does it detect the failure? Give file:line for the parse (or for the absence of one).
2. A proxy entry missing host or port: does it fall back to DIRECT silently, or does it log/warn/throw? Name the exact branch and the file:line. Also state what happens if the PROXY DIAL ITSELF fails (timeout/refused) — silent fallback to direct, or hard failure?
3. TLS: is certificate verification actually ON? Look for `verify_peer`, `verify_peer_name`, `CURLOPT_SSL_VERIFYPEER`, `ssl_verify_peer`, `verify => true/false`, stream context ssl options. Is peer name / SNI set (peer_name, SNI_server_name, connecting to a named host vs a raw IP)? file:line for each finding. Note also whether the code connects to a hostname or a bare IP, since that changes whether SNI is even meaningful.
4. In StreamSocket/FrameCodec: is a DECLARED message length bounded BEFORE allocating/reading it, or will a huge declared length be `read()` into a string of that size? Look at the read/`fread`/`readExact` calls and the length field they trust. file:line.

CONSTRAINTS:
- NEVER propose a regex. `src/Core/**` is STRICTLY ZERO-REGEX (phpstan-enforced `disallowedFunctionCalls`); suggesting `preg_*` there would itself be a finding.
- Session strings / auth keys are SECRETS. Never print a real value. Never read `.env`.
- If a suspicion clears once you read the call site, SAY SO explicitly — a cleared false positive is a result, and saying "this looks bad but is actually fine because X" is valuable.
- Do not do broad sweeps or read other files. Stay narrow and fast.

REPORT FORMAT (terse, one short paragraph or bullet per question, each with file:line, each marked CRITICAL/HIGH/MEDIUM/OK): the finding, or "CLEAN — checked file:line". No praise, no narrative, no summary of what the file does in general. Then one line: NUGGETS.

I'll read both files.

**1. Proxy response parsing — OK (both, real parse)**
- HTTP CONNECT: `readProxyHead($socket, "\r\n\r\n", ...)` StreamSocket.php:401, then `if (! str_starts_with($head, 'HTTP/1.1 200') && ! str_starts_with($head, 'HTTP/1.0 200'))` :402 → status line extracted :403-404 → `failProxy(...)` :405, which `fclose`s and throws (:608-612). A `407` or any `3xx` is detected and aborts before TLS/MTProto sees a byte.
- SOCKS5: reply read at :458, checked `if ($reply[0] !== "\x05" || $reply[1] !== "\x00")` :459 → `failSocks5Connect` :460 → `socks5ReplyMeaning` :549-562 names the REP code. Non-zero REP is detected, never fed forward.
- FALSE POSITIVE CLEARED: "200 is assumed" and "SOCKS5 REP ignored" are both not present.
- MEDIUM — `readProxyHead` :569-581 accumulates into `$data` with no cap; a malicious/broken proxy streaming an endless non-terminating header grows memory until timeout. Bounded by `stream_set_timeout` (:331) but not by size.

**2. Missing host/port and dial failure — OK (no silent direct fallback)**
- `:306-308` `if ($proxyHost === null || $proxyHost === '' || $proxyPort === null) throw new RuntimeException('...proxy config requires a host and a port')`. Also unknown type throws at `:300-302`. The docblock's "no silent fallback" claim holds in code.
- Proxy dial failure: `if (! $socket)` :321 → `logger?->error('teleframe.mtproto.socket.connect', ...)` :322-327 → `throw new RuntimeException("Failed to connect to proxy ...")` :328. Hard failure, not a fallback. Direct dial behaves the same at :204-211.
- FALSE POSITIVE CLEARED: silent-direct-fallback does not exist on either path.

**3. TLS verification — OK, with one MEDIUM on SNI-vs-name**
- Verification ON: `'verify_peer' => true, 'verify_peer_name' => true` :77; `peer_name` set from the resolved name :78-80; `cafile` :81-83. No `CURLOPT_SSL_VERIFYPEER`/`ssl_verify_peer` path exists (pure `stream_context_create` :191 / `stream_socket_enable_crypto` :251).
- Peer name = tunneled TARGET, never the proxy: resolved at `:182` before the proxy is known, `connectViaProxy` reuses it at `:340-347`; an IP literal falls back to `DEFAULT_TLS_PEER_NAME = 'dc.telegram.org'` :37, :126-128.
- MEDIUM — the dial is to a **bare IP** (`"tcp://{$host}:{$port}"` :192 with `Client::DC_IPS` literals, and `socks5AddressBlock` prefers a resolved IPv4 :493). So the TLS `peer_name` is the substituted name `dc.telegram.org`, not the dialled host; the option doubles as SNI, which is correct and deliberate, but it means the code depends on every DC cert carrying that SAN. Correct as written; flagged so the substitution is not mistaken for hostname-verified-as-connected.
- MEDIUM — `TF_INSECURE_TLS` :107-112 turns both flags off (:74) and drops `cafile`/`peer_name`; it is per-call (:94-101) and logs a warning :69-72, so it is not silent, but any process env can weaken every connection.

**4. Declared length bounded before read — OK**
- Abridged: length computed `:77-82`, bounded `if ($len < 1 || $len > self::MAX_FRAME)` :83 → throw :88 **before** `readExact($socket, $len)` :90. `MAX_FRAME = 2 MiB` :23.
- Intermediate: `unpack('V', readExact(4))` :119, same bound :120-126 before `readExact` :127.
- FALSE POSITIVE CLEARED: a huge declared length is rejected, not `read()` into.
- MEDIUM — `StreamSocket::read()` :669 and `readExact()` :691 enforce no ceiling themselves; they are a trust boundary only because these two FrameCodec callers bound first. A future caller that passes an unbounded length gets no protection (and `readExact`'s `'' +=` loop would grow the buffer). `readProxyHead` :573 shares that shape (see Q1).

NUGGETS: proxy handshake parsing is genuinely strict and closes the socket on every failure path; missing-proxy-config and dial failure both throw rather than fall back direct; both frame decoders bound length before reading; the real residual risks are the uncapped `readProxyHead` accumulation and `readExact`/`read` having no intrinsic length ceiling — both safe today only because of their callers.
