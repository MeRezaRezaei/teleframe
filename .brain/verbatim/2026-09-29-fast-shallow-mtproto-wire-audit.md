FAST, SHALLOW audit in the PHP package /home/me/Documents/projects/teleframe. Surface: the raw MTProto wire, `src/Core/MTProto/**`.

**BE FAST AND SHALLOW.** You may spawn AT MOST 2 subagents, and they must be narrow. A previous wave of 4-level-nesting agents ran 50 minutes and were all killed before reporting — that is the failure this brief is designed to avoid. Read the code yourself; use subagents only for the two clearly separable halves. Finish and report within your normal working budget. A fast partial answer beats a complete one that never arrives.

READ-ONLY. Do NOT write/edit any file. Do not `git add`/`commit`/`push`/`checkout`/`stash`. Do not touch `AGENTS.md`.

Do NOT re-report what `git log --oneline -4` describes. ALREADY FIXED: `TLRegistry::register()` canonicalises before crc32; revoked auth key is terminal; `StreamSocket::read()`'s short-read contract is documented and `readExact()` already loops correctly.

**ANSWER THESE SIX, each with `file:line`:**
1. `grep -n 'msg_key\|inner_data' src/Core/MTProto/Connection/PacketCodec.php` — does it return 0 hits? If so, state exactly what validation the codec DOES perform on inbound frames, and what a hostile peer could therefore get away with. This is the highest-value question here.
2. Is the 16-byte IV rotated per message, and does the READ side rotate identically? An asymmetry desyncs silently.
3. Is a declared message length bounded BEFORE allocating, or will a huge declared length be `read()` into a string of that size?
4. `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:172` is an unaudited `while (true)` serve loop. What is its real termination condition? Can a peer hold it open indefinitely? Is any cap per-connection or global?
5. `StreamSocket` SOCKS5 + HTTP CONNECT: is the response status line PARSED, or is `200` assumed? A `407` or redirect would feed HTML into the MTProto stream. A proxy entry missing host/port falls back to DIRECT — silent or loud?
6. Is certificate verification actually ON for the TLS sockets? Is SNI/peer name set?

**METHOD:** `graphify query "<question>"` is available and fast — use it once or twice, then read code directly. Do not do broad sweeps. If a suspicion clears once you read the call site, SAY SO — a false positive avoided is a result.

**HARD CONSTRAINTS (absolute):** **`src/Core/**` is STRICTLY ZERO-REGEX** (`preg_*()` banned, phpstan-enforced) — never propose regex there; violating it IS a finding. Keys/session values are SECRETS — never print a real value, never read `.env`. Do NOT run the full suite or `composer verify`. **Never open a socket, never dial Telegram, never start a background process.** You may run ONE focused test file, `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Never propose editing an `@generated` file. EVERY command gets a real timeout. Never ask a question.

**REPORT (terse):** number your answers 1-6. For each: the finding or "CLEAN — checked `file:line`". Mark severity CRITICAL/HIGH/OK. Then one line of NUGGETS. No praise, no narrative.

I'll start with a quick orientation and the grep that answers question 1.

Note: the brief's path is wrong — `PacketCodec.php` is in `Crypto/`, not `Connection/`. Dispatching the two separable halves while I read the crypto core.

Both halves are running. I read the crypto core myself — that's the highest-value question.

Question 1's premise resolves: the grep path was wrong, and the real codec *does* verify `msg_key`. Now the frame-length and IV-rotation questions.

Q3 is answered: bounded at 2 MB **before** the read. Now the IV-rotation symmetry — that lives in `Obfuscated2Cipher`, so I'll verify it directly rather than trust the delegation.

Q2 is clean — and I've spotted the one way it could desync. Two last cheap checks:

Now collecting both delegated halves.

First half is in and it clears the proxy suspicions. Waiting on the second.

**1. `msg_key` / `inner_data` validation — premise is wrong, the file is elsewhere.** CRITICAL (real gap, different shape than asked)
`Connection/PacketCodec.php` **does not exist**; the codec is `src/Core/MTProto/Crypto/PacketCodec.php`. Grepping the brief's path returns 0 hits *only because the path is wrong*. The real codec **does** validate: auth-key id `hash_equals` at Crypto/PacketCodec.php:114, **msg_key recompute + `hash_equals` at :127-130**, optional `expectedSessionId` replay guard at :138 (wired at Connection/EncryptedConnection.php:564 and :785), positive + not-future `message_id` at :148-158, and payload-length-vs-plaintext at :162-168.
**What a hostile peer gets away with:** `seq_no` is parsed at :135 and **never checked** — no continuity, no monotonicity; `message_id` has **no replay/dedup cache**, so any *captured* valid frame re-sent indefinitely passes all checks (msg_key is valid, session matches, not future). Padding is not validated for 12–1024 range. Replay of server responses is the real exposure, not forgery.

**2. IV rotation symmetric.** CLEAN — Obfuscated2Cipher.php:79 (decrypt, `+= $length` :80) and :82 (encrypt, `+= $length` :83); single `$length` at :73, single early-out :74. Per-direction counters seeded :56 (`fromClientFed = 64`) / :36 (`toClientFed = 0`). I independently confirmed **no `new Obfuscated2Cipher(...)` anywhere in `src/`** — the only construction paths seed the 64-byte header offset, so the one real desync vector is not reachable. **False positive avoided.**

**3. Declared length bounded BEFORE read.** CLEAN — FrameCodec.php:23 `MAX_FRAME = 2 MiB`; abridged bound at :83 throws at :88 *before* `readExact` at :90; intermediate bound at :120 before :127. Reconfirmed independently. **False positive avoided.** MEDIUM: `StreamSocket::read()`/`readExact()` carry no intrinsic ceiling — safe only because both callers bound first.

**4. `VaultMtprotoAnswerer` serve loop.** HIGH — `while (true)` at VaultMtprotoAnswerer.php:172-195 has one exit: `nextFrame()` → `null` (:174-176), which happens **only** on the 5s read timeout (`READ_TIMEOUT_S = 5`, :84, via :482-484). No max lifetime, no max message count, no byte budget, no concurrency cap, no total-served counter anywhere in the 581 lines. A peer sending ≥1 byte per 5s pins one PHP process + one socket **indefinitely**; `ping_delay_disconnect` is answered (:239) but never enforced. Secondary: `$chunk === ''` → `continue` at :486 has no iteration cap (unverified busy-spin, link class out of scope). Per-frame size *is* capped (`MAX_FRAME`, :82/:516).

**5. Proxy status lines PARSED, not assumed — and no silent direct fallback.** CLEAN — HTTP CONNECT checks `HTTP/1.1 200` / `HTTP/1.0 200` at StreamSocket.php:402 then `failProxy()` (fclose+throw, :405, :608-612); SOCKS5 checks ver byte + zero REP at :459 → `failSocks5Connect` :460. Missing host/port **throws** at :306-308; dial failure logs + throws at :321-328. **Both stated suspicions are false positives — `200` is not assumed and the fallback is not silent.** MEDIUM: `readProxyHead` :569-581 accumulates with no size cap (timeout-bounded, not memory-bounded).

**6. TLS verification ON, SNI set.** CLEAN — `verify_peer => true, verify_peer_name => true` at StreamSocket.php:77, `peer_name` :78-80, `cafile` :81-83 (pure `stream_context_create`; no curl path). Peer name is the tunneled **target**, never the proxy (:182, reused :340-347); IP literal substitutes `dc.telegram.org` (:37, :126-128), and since `peer_name` doubles as SNI this is correct as written. MEDIUM: `TF_INSECURE_TLS` :107-112 disables both flags and drops `cafile`/`peer_name` from process env — it warns (:69-72), so loud, not silent.

NUGGETS: **4 of the brief's 6 suspicions did not survive the code** (proxy parsing, direct fallback, frame bounds, IV symmetry) — verified twice, cleared. The two real findings are unrelated to the brief's guesses: **unbounded per-connection lifetime on the answerer** (no cap of any kind, :172) and **no `seq_no` validation / no replay cache** in the codec (Crypto/PacketCodec.php:135) permitting replay of any captured valid frame; the brief's stated Q1 path is simply the wrong file, and the codec it points at is stricter than assumed.
