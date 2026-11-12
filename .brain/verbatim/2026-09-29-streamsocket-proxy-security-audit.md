READ-ONLY narrow audit, child level L2, in /home/me/Documents/projects/teleframe. SCOPE: ONE file only — `src/Core/MTProto/Transport/StreamSocket.php` (700 lines). Be fast: read it, answer, report. Do not read anything else except `grep -n` over `src/Core/` and `src/Laravel/config/teleframe.php` for proxy keys. Do NOT write or edit any file. Do NOT run git write commands. Do NOT spawn subagents. Do NOT run composer verify or the full test suite. Every shell command: `timeout -k 5 20 <cmd>`. NEVER open a socket, never dial anything, never start a server.

Rules: `src/Core/**` is STRICTLY ZERO-REGEX (`preg_*` banned) — any `preg_` hit is a finding. Session strings, access_hash, auth_key and any proxy password are SECRETS — never print a real value, never propose logging a secret. Never hand-edit any `@generated` file.

ALREADY FIXED — do NOT report: `read()` short-read contract is documented; the internal `readExact()` loops correctly. No short-read bug there.

ANSWER THESE, each with `file:line` + the LITERAL quoted source line:
1. HTTP CONNECT. Quote the exact request assembly for `httpTunnel`. Is the request line terminated with `\r\n`? Is there a correct terminating blank line `\r\n\r\n`? Is a `Host:` header present? Is `Content-Length: 0` sent?
2. RESPONSE PARSING. Is the proxy's status line PARSED before the tunnel is used, or is success assumed? Quote the parse. If a proxy returns `HTTP/1.1 407 Proxy Authentication Required\r\n\r\n`, or `302`, or `200` followed by an HTML body — does the code proceed to read MTProto frames out of that response? Give the exact bytes that break it, and quote the absence of the check.
3. SOCKS5. Quote the greeting bytes sent, and quote where the server's REP byte is validated (or not) — 0x00 vs 0x05 vs 0xFF. Then quote the bound-address skip: is it handled for address TYPE 4 (IPv4) vs 3 (domain, variable length) vs 4-with-16-bytes (IPv6)? A fixed skip on a domain reply desyncs the stream — quote what is actually done.
4. AUTH. If a proxy user/password is configured, quote the `Proxy-Authorization: Basic <base64>` line. Is it CRLF-terminated? Is it sent unconditionally, or only after a 407 challenge? Is the credential ever interpolated into an exception message or a log? Compared with `==` anywhere?
5. VALIDATION + FALLBACK. Quote how host/port come from config. Are they validated (non-empty, port in 1-65535) before being dialed? If the proxy entry is missing host OR port, does the code fall back to a DIRECT connection? Quote the condition. Is that fallback a security-relevant silent bypass of an operator's proxy?
6. TLS. Quote the full stream context / TLS options. Is certificate verification ON (`verify_peer`, `verify_peer_name`, `allow_self_signed => false`)? Is SNI/`peer_name` set? Can a config flag turn verification OFF? Quote any `VERIFY_NONE` / `allow_self_signed => true` reachable from config. State which sockets get TLS and which do not.
7. TIMEOUTS. Quote the `stream_socket_client` call and any `stream_set_timeout`. Is there a connect timeout AND a read timeout? A proxy that accepts TCP then never replies would block forever — is that possible?

OUTPUT: terse, no praise. `CRITICAL:` (file:line + quoted line + precise mechanism + the CONCRETE triggering input in literal bytes + one-sentence minimal fix), `HIGH:`, `DEAD:` (a method/branch nothing reaches — grep for callers first), `NUGGETS:` (max 3 one-liners). If nothing critical, write `CRITICAL: none found`. Do not manufacture findings. Mark anything uncertain UNSURE with lines quoted.

I'll read the file.
