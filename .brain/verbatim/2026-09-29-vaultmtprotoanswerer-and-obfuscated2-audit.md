READ-ONLY audit, FAST and SHALLOW, in the PHP repo /home/me/Documents/projects/teleframe. Do NOT write, edit, git add/commit/push/checkout/stash any file. Do NOT run the full test suite or `composer verify`. Do NOT open any socket, dial Telegram, or start any background process. Every command must be wrapped in a real timeout, e.g. `timeout -k 5 20 <cmd>`.

Read ONLY these files, nothing else:
- /home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/VaultMtprotoAnswerer.php (581 lines) — focus especially on the `while (true)` serve loop at/around line 172
- /home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/Obfuscated2Codec.php (170 lines)
- /home/me/Documents/projects/teleframe/src/Core/MTProto/Transport/Obfuscated2Cipher.php (137 lines)

QUESTIONS:
1. VaultMtprotoAnswerer serve loop: what is the loop's REAL termination condition? Trace the exit/break/return paths precisely with file:line. Can a remote peer hold the connection open indefinitely (a `while (true)` that only exits on client disconnect but has no idle/read timeout, no max lifetime, no byte budget)? Is there a read timeout on the underlying stream? Report exactly what is missing.
2. Is there ANY cap on a single connection — max lifetime, max messages, max bytes, or an idle timeout — and is there any GLOBAL cap, e.g. a total concurrent-connection limit or a total-connections-served cap? Look for any counter/limit. State plainly if there is none.
3. Obfuscated2 read/write side: is the IV rotated/advanced per MESSAGE on BOTH the encrypt and the decrypt path, identically? An asymmetry between them desyncs silently and corrupts the stream after the first frame. Compare the read (decrypt) IV update and the write (encrypt) IV update line by line and give file:line for each. If they are symmetric, say so explicitly and cite both.
4. Obfuscated2: any validation of the peer's obfuscation header / tag before use? Anything an attacker-controlled value feeds into unbounded work (e.g. a length or offset taken straight from the wire and used in a read/alloc/substr)?

CONSTRAINTS:
- NEVER propose a regex. `src/Core/**` is STRICTLY ZERO-REGEX (phpstan-enforced `disallowedFunctionCalls`); suggesting `preg_*` there would itself be a finding.
- Session strings / auth keys are SECRETS. Never print a real value. Never read `.env`.
- If a suspicion clears once you read the call site, SAY SO explicitly — a cleared false positive is a result.
- Do not do broad sweeps or read other files. Stay narrow and fast.

REPORT FORMAT (terse, one short bullet or paragraph per question, each with file:line, each marked CRITICAL/HIGH/MEDIUM/OK): the finding, or "CLEAN — checked file:line". No praise, no narrative. Then one line: NUGGETS.

I'll read the three files.

- **Q1 — MEDIUM (idle-capable) / HIGH (no lifetime or volume cap).** `while (true)` at VaultMtprotoAnswerer.php:172-195 has exactly one exit: `nextFrame()` returning `null` at :174-176 (plus the exception path :196). `nextFrame()` (:473-490) returns `null` **only** at :482-484 when `readPlain(self::READ_TIMEOUT_S)` returns `null`, and `READ_TIMEOUT_S = 5` (:84) is passed down — so a per-read timeout parameter exists, but the loop condition is purely "peer keeps sending". Missing: no max connection lifetime, no max message/RPC count, no cumulative byte budget, no `msgs_ack`/ping-driven idle reap (a `ping_delay_disconnect` request from the peer at :239 is *answered*, never enforced). A peer emitting ≥1 byte per 5s holds one PHP process and one socket open forever. Secondary: `$chunk === ''` at :486 `continue`s with no iteration cap — a link returning empty strings without blocking is an unbounded busy spin (I was scoped out of `WebSocketObfuscated2Link`, so this is unverified). The DH loop at :159-165 has the same shape, no step cap.

- **Q2 — HIGH: no cap of any kind, and no global cap.** Per-connection the *only* limits in this file are `MAX_FRAME = 2 MiB` (:82, enforced :516) and the 5s read timeout (:84). There is no max lifetime, no max messages, no max bytes, no max concurrent connections, and no total-connections-served counter anywhere in these 581 lines. State plainly: one ticket holder can pin N processes; whether a cap exists upstream (relay listener) is outside the files I was allowed to read.

- **Q3 — OK / CLEAN, symmetric.** Decrypt path Obfuscated2Cipher.php:79 (`xcryptAt($data, decryptKey, decryptIv, $this->fromClientFed)`) + advance :80 (`+= $length`). Encrypt path :82 (`xcryptAt($data, encryptKey, encryptIv, $this->toClientFed)`) + advance :83 (`+= $length`). Identical structure, identical `$length = strlen($data)` (:73), identical early-out at :74-76, and each direction owns a separate counter seeded correctly (`fromClientFed = 64` at :56, `toClientFed = 0` at :36, matching Obfuscated2Codec.php:143 which xcrypts the header tail at offset 56, and :133-134 which derives the to-client key/IV from `strrev`). Explicitly symmetric — no desync, no IV reuse across calls.

- **Q4 — OK, CLEAN (one false positive cleared).** Header is validated before any use: exact 64-byte length :99-103, leading `0xEF` :109, bytes 4-8 all-zero :114, plain-transport/TLS prefix collision :119 (Obfuscated2Codec.php:69-77), and the **encrypted tag** decrypted at :139-144 then matched against `TAGS` with a hard throw on no-match :146-152. The unbounded-work suspicion is **cleared**: the wire-supplied frame length is computed at Obfuscated2Codec.php:511/515 and range-checked `$len < 1 || $len > MAX_FRAME` at VaultMtprotoAnswerer.php:516 — *before* the `strlen` compare :519 and both `substr` calls :523-524, so no attacker length reaches an alloc. `dcId` (:156) is a 2-byte unpack, bounded. `addToCounter` (:118-136) is a fixed 16-iteration carry loop over a 16-byte IV. Note the codec itself authenticates nobody (documented Obfuscated2Codec.php:37-42: the pre-header HMAC guard lives in RelayServer, outside scope) — a cleared concern only if that guard is actually enabled.

NUGGETS: idle-only timeout (5s, :84) is the sole liveness bound — no lifetime/volume/global cap; per-frame length IS bounded before any substr (:516 vs :523), clearing the alloc-DoS suspicion; Obfuscated2Cipher encrypt/decrypt IV handling is provably symmetric (:79-83); zero regex used or needed in `src/Core` (string funcs + `unpack` only, per :69-70).
