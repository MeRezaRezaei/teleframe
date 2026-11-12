You are an L3 read-only bug-hunt lane. Repo: /home/me/Documents/projects/teleframe (git branch main, DIRTY — many other lanes editing concurrently).

ABSOLUTE RULES (violating any is a failure):
- NEVER edit/create/stage/commit/revert/stash/checkout any file. READ ONLY. No writes of any kind.
- NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. NEVER open a real network socket to any host (no proxy tests against live hosts).
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` (use 10-40s for reads). Exit 124 is a named failure to report, not something to retry silently.

YOUR SCOPE — exactly these files, nothing else:
- src/Core/MTProto/Transport/StreamSocket.php   (PROXY PATHS: connectViaProxy, httpTunnel, socks5Tunnel — highest priority here)
- src/Core/MTProto/Transport/FrameCodec.php
- src/Core/MTProto/Transport/Obfuscated2Codec.php
- src/Core/MTProto/Transport/Obfuscated2Cipher.php
- src/Core/MTProto/Transport/Obfuscated2Exception.php
- src/Core/MTProto/Transport/RelayServer.php
- src/Core/MTProto/Transport/RelayFrameDialBridge.php
(You may READ Connection/EncryptedConnection.php, Client.php, Connection/PlainConnection.php, SessionData.php only to see how your functions are called — do NOT report defects in them; other lanes own those.)
SKIP entirely (another lane owns them): WebSocketObfuscated2Link.php, WebSocketFrameCodec.php, WebSocketRelayServer.php, VaultMtprotoAnswerer.php.

HUNT FOR, in priority order:

1. PROXY PATHS (top priority — connectViaProxy, httpTunnel, socks5Tunnel in StreamSocket.php):
   - TLS APPLIED TO THE WRONG HOP. For an HTTP CONNECT proxy, TLS must be applied to the tunnel to the ORIGIN, NOT to the proxy hop. For SOCKS5 with remote DNS, TLS after the handshake. Read exactly where stream_socket_enable_crypto / tls:// is applied relative to the tunnel establishment. Getting this backwards = plaintext to the origin, TLS to the proxy, total breakage.
   - A proxy entry missing host or port: AGENTS.md claims it "falls back to a direct connection". VERIFY whether that fallback is actually SILENT or whether it LOGS. Read the exact branch. If it silently connects direct, is that a credential-leak/security-relevant defect? Report the file:line of the exact branch and what it actually does.
   - SOCKS5 protocol correctness: version byte 0x05, the offered methods list (must include 0x00 no-auth; 0x02 is user/pass), the address-type byte (0x01 IPv4, 0x03 domain name with a length-prefixed name, 0x04 IPv6) and the LENGTH of the domain-name field. The classic bug: sending a domain name without its 1-byte length prefix, or forgetting that ATYP=0x03 requires the name length. Check whether the reserved byte positions line up.
   - SOCKS5 reply handling: is the reply code checked at all? Are leftover bytes in the buffer after the SOCKS reply header correctly consumed so that the first TLS/application read is not desynchronised by the residual bytes?
   - HTTP CONNECT: does it read the FULL response headers up to CRLFCRLF, or does it read one chunk and assume? A proxy that returns the response in two TCP segments (headers split) is THE classic bug — partial read treated as complete.
   - Buffer handling in the tunnel: any shared buffer reused across tunnel + TLS reads without accounting for already-consumed bytes.

2. FRAME PARSING (FrameCodec.php): length/alignment off-by-one, a frame split across TCP segments not being reassembled, a read() returning 0 bytes or false being treated as EOF when it is not, an infinite loop when a frame yields fewer bytes than expected. Check the MTProto framing rules: length prefix is little-endian uint32, total length includes the 4-byte prefix, and the payload length must be divisible by 4 — check every one of those is actually enforced.

3. OBFUSCATED2 (Obfuscated2Codec / Obfuscated2Cipher): a length/alignment bug here corrupts every packet. Verify against the MTProto obfuscated2 spec: the first 56 bytes are the obfuscation key derived by reversing/interleaving protocol tag + random bytes; every 4th 32-bit word from the 8th word onward is XORed with the key's corresponding word; the FIRST 56 bytes are NOT obfuscated. Check: is the 56-byte boundary exactly right (words 8..n, i.e. byte offset 32 onward)? Is the encrypt and the DECRYPT symmetric — decrypt must apply the identical XOR schedule, and an asymmetric implementation is a CRITICAL interop bug. Is the stream cipher state carried across frames within a session, and is the SAME offset/frame index used for both directions?

4. RESOURCE LEAKS: sockets/streams never closed on error paths, missing finally blocks, a socket retained after an exception. Check every `throw` inside the connect path: is the socket closed before rethrowing?

5. Zero-regex: `preg_*()` is FORBIDDEN in src/Core/**. Report ANY occurrence with file:line. (I already grepped repo-wide and found none under src/Core — re-verify in your files and say so if clean.)

6. Type/overflow: 64-bit length handling, `unpack()` format-char correctness, bytes decoded as text.

METHOD — read carefully, line by line. For every candidate defect you MUST:
 (a) construct a CONCRETE failure scenario: the exact input / byte sequence / proxy behaviour that produces the bad outcome;
 (b) actively try to REFUTE it by reading further — the caller, an invariant elsewhere, or the protocol spec. State which refutation attempt you made and whether it held.
DO NOT report style opinions, or merely "theoretical" concerns. ONLY a defect with a reachable trigger. If you suspect something you cannot refute, report it as SUSPECTED with your confidence and the refutation attempt made.

Quote REAL code (with file:line) for every claim. NEVER claim a defect you did not actually find in the source — a false positive is worse than a short report.

RETURN FORMAT:
A numbered findings list. For each finding: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, a ONE-SENTENCE defect statement, the concrete trigger, your confidence (HIGH/MEDIUM/LOW) and the refutation attempt made (and whether it held).
Then a "RULES OUT" section listing what you checked and found correct, with file:line evidence.
If you find nothing, say so plainly and still give a substantive RULES OUT section. Do not pad the report.

I'll start by reading the files in scope.

Now let me verify some callers and invariants.

Let me verify a few runtime behaviors empirically (in-process, AF_UNIX socket pair — no network, no writes).

Now let me verify the obfuscated2 offset convention against any reference/test vectors in the repo, and check `is_resource` after `fclose`.

Let me verify the obfuscated2 keystream offset against the actual protocol spec.

Let me verify the obfuscated2 spec against the authoritative source.

Let me verify two spec points against authoritative sources.

Let me verify the two remaining spec points and check for a destructor.

Let me verify the obfuscated2 tail-offset against the authoritative reference implementation.

Let me verify the obfuscated2 key/offset convention against a real client implementation.

Let me verify the intermediate framing spec and confirm reachability.

Let me verify the intermediate-framing length convention and confirm reachability.

Let me run decisive empirical tests on the candidate defects.

Let me verify my top candidates empirically and against the spec.

Let me verify the intermediate-framing length semantics and the remaining candidates.

Let me run final verification on my top candidates.

Let me verify the intermediate framing convention and check remaining candidates.

Let me empirically confirm the HTTP CONNECT residual-bytes candidate and check the intermediate framing convention.

Confirmed a real defect. Now let me verify the SOCKS5 bind-address over-read and the abridged `>= 0x7F` boundary.

Let me confirm the intermediate-framing reachability and the abridged boundary.

Let me verify the bridge leak reachability.

I have enough verified evidence. Let me do a final confirmation on the two obfuscated2 questions.

Two final verifications: the relay read stall and the intermediate length convention.
