You are an L2 read-only audit subagent in the PHP package /home/me/Documents/projects/teleframe. Depth 2 of 5. You MAY spawn L3 subagents (depth 3 max) for independent sub-slices, but only if it is truly parallel-shaped work.

SCOPE, yours exclusively: the socket / transport / proxy layer — `src/Core/MTProto/Transport/StreamSocket.php` (670 lines, carries SOCKS5 + HTTP/S CONNECT proxy tunnelling) and the OTHER files in `src/Core/MTProto/Transport/` EXCEPT `Obfuscated2Codec.php`, `Obfuscated2Cipher.php` and `WebSocketObfuscated2Link.php` (another agent owns the obfuscated2 cipher specifically). Do NOT audit the connection state machine, the TL codec, or crypto key derivation — other agents own those.

ABSOLUTE CONSTRAINTS:
- READ-ONLY. DO NOT WRITE OR EDIT ANY FILE. Other agents are editing this tree right now. No `git add`/`commit`/`push`/`checkout`/`stash`. No background processes.
- NEVER open a socket, never dial a real host, never start a server. Static audit only — reason about bytes, do not send them.
- Do NOT run the full test suite or `composer verify`. If you need ONE focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the real expected duration. Exit 124 is a named failure, report it, never retry-loop.
- `src/Core/**` is STRICTLY ZERO-REGEX (phpstan enforces a `preg_*` ban). Never propose regex there. If you find `preg_*` in `src/Core/`, that IS a legitimate finding.
- Session strings, access_hash, auth_key and key material are SECRETS: never print a real value, never read a `.env` value, never propose logging one.
- Never ask a question whose answer is discoverable in this repo — read it and decide.
- ALREADY FIXED, do not re-report: `TLRegistry::register()` crc32 canonicalisation of braced generic schema lines; and the revoked-auth-key path now being typed `AuthKeyException` at the transport boundary and terminal rather than retried forever.

THE QUESTION: What would make a first real host's connection silently wrong, hang, or corrupt data — on a real network, at real scale?

Hunt specifically, and PROVE every finding by quoting the exact file:line and constructing the concrete triggering input:
1. PROXY TUNNELLING (highest value). `StreamSocket` supports SOCKS5 and HTTP/S CONNECT. Is the CONNECT request CRLF-terminated (`\r\n`)? Is the response STATUS LINE PARSED before the tunnel is used, or is `200` ASSUMED? Concretely: if a proxy returns `407 Proxy Authentication Required`, or `301`/`302` a redirect, or a captive-portal HTML error page — does the code connect anyway and feed that HTML/binary garbage into the MTProto stream, where it will be parsed as frames and silently corrupt? Quote the exact response-handling code. Is the response header read TERMINATED (is it bounded — could a proxy that never sends a blank line hang it forever)?
2. Is the SOCKS5 handshake itself parsed, or assumed? Is the SOCKS5 reply code checked (0x00 success vs 0x01 general failure / 0x05 connection refused)? For SOCKS5, is username/password auth (RFC 1929, method 0x02) handled, and is method negotiation checked, or is 0x00 (no auth) assumed?
3. TLS. WHICH sockets get TLS and which do not? Is certificate verification actually ON (`verify_peer`/`verify_peer_name`, CA bundle, `peer_name` set) or is it dev-default-off? Is the SNI / `peer_name` set to the HOSTNAME rather than the IP? Is TLS applied to the tunneled stream and NOT to the proxy hop (correct) or wrongly to both? A missing CA bundle path or a false `verify_peer` is a critical finding. Quote the context/stream options.
4. Is the proxy host/port VALIDATED before being dialed, or is a config value (`TELEFRAME_*` env / config key) dialed blindly? Can an empty/zero/negative port or a missing host silently fall through to DIRECT connection (so a user who configured a proxy silently gets no proxy, and their traffic goes out in the clear)? Quote the fallback logic.
5. SHORT READS. Every `fread`/`stream_get_contents`/`read()` call: does it handle a short read (fewer bytes than requested)? Socket reads return what arrived, not what you asked for. Check header reads, TLS handshake reads, proxy response reads, and any framed read. Also check `stream_set_blocking`, `stream_set_timeout` and whether a 0-byte read is distinguished from EOF.
6. READ LOOPS THAT CAN SPIN. For EVERY `while (true)` / unbounded loop: what is the ACTUAL termination condition, and can a malicious or broken peer (or a half-open TLS connection) keep it alive indefinitely? Is the cap per-connection or global?
7. Does the socket apply read/write timeouts at all, and are they sized to a real expectation? A socket with no timeout on a real network hangs a worker forever.
8. DEAD: a transport, cipher option, or branch in your files nothing reaches. GREP FOR CALLERS before believing a docblock or a config option.
9. SELF-TESTED-ONLY: a test that proves the codec/proxy only against a self-consistent pair — `encode(decode(x)) == x` passes even when BOTH sides are wrong and proves nothing about interop with a real proxy. Say exactly where (`tests/...:line`). Look for whether the proxy tests use a fake that itself was written to match the implementation.

METHOD: prefer `graphify query "<question>"` (graph exists at graphify-out/) for a scoped subgraph, then CONFIRM by READING the actual code. Never report from a docblock alone.

REPORT FORMAT (terse, no praise, do not manufacture findings — if nothing critical, say so plainly):
- `CRITICAL`: a real wire defect (proxy bypass, TLS verification off, unbounded read, memory DoS, short-read corruption, spin-forever). Each: `file:line`, the exact mechanism, the concrete triggering input, the minimal concrete fix.
- `HIGH`
- `SELF-TESTED-ONLY`: `file:line`
- `DEAD`
- `NUGGETS`: up to 3 one-liners.
Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT on a real network. Be terse. Quote lines. Do not write files.

I'll start by orienting in the transport layer.

Let me read the primary file and query the graph in parallel.
