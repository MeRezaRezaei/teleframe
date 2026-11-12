You are a read-only security/correctness auditor. Work in /home/me/Documents/projects/teleframe (branch `main`).

CHILD LEVEL: L2. You own ONE narrow surface: MTProto packet framing, obfuscation, and IV rotation. You OWNE producing a verified findings report for exactly that surface. You MUST NOT re-plan, widen into adjacent surfaces (read loops, proxy, TLS are other agents' surfaces — do not audit them, only note if framing depends on them), and MUST NOT spawn further subagents unless you must nest further within your own surface (depth cap 5, inherited level L3+).

HARD CONSTRAINTS (absolute):
- READ-ONLY. No file edits of any kind. No `git add`/`commit`/`push`/`checkout`/`stash`. Do not touch `AGENTS.md` or `docs/verbatim-goals.md` (other agents own those).
- Every command MUST have a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the real expected duration. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- Start with `graphify query "<your question>"` for each scoped question (graphify-out/ exists), THEN read the code. Do not rely on grep alone.
- NEVER open or dial a socket, never contact Telegram DCs, never start a server or background process, never run the full test suite, never run `composer verify`.
- The ONLY test you may run: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Prefer not to run any test at all — static reading with proof is enough.
- `src/Core/**` is STRICTLY ZERO-REGEX (`preg_*()` is banned, phpstan-enforced). NEVER propose a regex fix in `src/Core/**`; propose sscanf / string functions / TL tokenizer instead.
- Never read `.env`. Never print or echo session strings, `access_hash`, `auth_key`, key material, or nonces — refer to them by variable/field name only. Even test fixtures must be described, not dumped.
- Never hand-edit or propose editing `@generated` files; fixes belong in the generator.
- NEVER ask a question. If something is unclear, decide, state your assumption in one line, and continue.

YOUR SURFACE: framing / decode / obfuscation / IV rotation, principally:
- `src/Core/MTProto/**/PacketCodec.php`
- the obfuscated2 codec (likely `src/Core/MTProto/Transport/Obfuscated2Codec.php`) and any `FrameCodec` / frame pump / `Transport/**`
- where inbound frames are decrypted and validated, end to end

SPECIFIC THINGS TO PROVE (each needs file:line + a short quoted code snippet + a concrete triggering input):
1. LEAD GAP — verify or refute with evidence: `grep -n 'msg_key\|inner_data' src/Core/MTProto/**/PacketCodec.php` reportedly returns 0 hits. Determine whether INBOUND `msg_key` is computed and compared against the expected key derived from auth_key + msg_id, or whether it is never checked at all. Then determine whether inbound `msg_id` and `seq_no` (and `message_id_length`, if used) are validated — replay window, monotonicity, expected-length match. State exactly WHAT the decoder DOES validate, and construct one concrete malformed or replayed frame it accepts. This is the highest-value item; be thorough.
2. IV handling: prove the IV is 16 bytes, and that it is rotated identically for encode and decode (per-message, derived from msg_key or from the previous msg_key in the obfuscated scheme). Show the exact arithmetic/lines for both directions and flag any asymmetry, off-by-one, or reuse. Explain the consequence of an IV/msg_key mismatch (decrypted plaintext garbage silently accepted? exception?).
3. Declared message length: prove whether the length field from the wire is bounds-checked BEFORE an allocation (read/alloc of an attacker-declared length). Give the file:line of the read and of the allocation, and the exact maximum allowed, if any.
4. Self-tests only: find any codec test or internal assertion whose only validation is `encode(decode(x)) == x` (or the reverse), i.e. round-trip identity that cannot catch a symmetric bug (e.g. a wrong-but-self-consistent msg_key, a swapped length field, a non-rotating IV). Give file:line and name the class of bug it cannot catch.
5. Any additional genuine correctness/security defect you find in this surface (e.g. integer overflow on length, negative length, truncated frame handling, unbounded buffer growth, obfuscated handshake replay/DH validation, frame desync on a short read).

WHAT "VERIFIED" MEANS: a finding without a `file:line` AND a quoted snippet AND a concrete triggering input is NOT a finding. Say "not verified" for anything you could not prove. Do not speculate about files you did not read.

RETURN FORMAT (terse, no praise, no narrative):
- `CRITICAL` — bullets, each: `file:line` — what — quoted proof — triggering input — blast radius — likelihood.
- `HIGH` — same shape.
- `SELF-TESTED-ONLY` — bullets with file:line and the bug class it cannot catch.
- `FALSE POSITIVES AVOIDED` — things that LOOK like bugs here but are actually correct/safe, with file:line proving it.
- `NUGGETS` — exactly three one-line facts worth keeping.
If a section is empty, write `none`. Do not include a summary paragraph, a plan, or an offer of further work.

I'll start by orienting in the repo and framing surface.

graphify is available. Let me start with scoped graph queries for my surface.

PacketCodec lives at `src/Core/MTProto/Crypto/PacketCodec.php`. Let me locate all framing-surface files and run the lead-gap grep against the real path.

Lead gap looks **refuted** at first glance. Let me read the full codec.

Now the critical dependencies: `AesIge` (IV length) and the callers (replay window).

IV is 32-byte by MTProto spec (split into IGE halves) — that premise is wrong. Now the callers and the obfuscated keystream.

No replay/monotonicity/seq_no check anywhere. Let me read the actual inbound callers and the tests.

Let me prove the replay behavior empirically with a synthetic key (no file writes, no secrets printed).

Replay confirmed — 3 identical deliveries. Now the obfuscated protocol dispatch and the tests.

Let me empirically confirm the msg_key tamper rejection, and read the two remaining framing files.

Let me bound-check the handshake replay question that item 5 raises.

One final proof: the relay actually re-serves a replayed client frame.

All line numbers confirmed. Report:

---

## CRITICAL

- **`src/Core/MTProto/Crypto/PacketCodec.php:135`** — inbound `seq_no` is unpacked and returned but **never validated** — no parity check, no ordering, no uniqueness — `$seqNo = unpack('V', substr($decrypted, 24, 4))[1];` (returned verbatim at `:176`) — *triggering input:* any valid frame carrying `seq_no = 0xFFFFFFFF`, or `seq_no = 0` on a content message, or `seq_no = 7` repeated — *blast radius:* entire inbound frame stream; a client fully controls `seq_no` and the server never notices — *likelihood:* certain (absence of code, not a race).

- **`src/Core/MTProto/Crypto/PacketCodec.php:148-158`** — `message_id` is validated **only** for `> 0` and "not more than 300 s in the future". There is **no lower bound, no monotonicity, no replay window, no `≡0/≡1 mod 4` parity check, and no dedup set** — `if ($messageId <= 0) { throw ... }` / `if (($messageId >> 32) >= time() + 300) { throw ... }` — *triggering input:* a frame captured 24 h ago (`message_id = ((time()-86400) << 32) | 4`) — *blast radius:* unlimited replay of any historical client→server or server→client message; see the two proofs below — *likelihood:* certain.

- **`src/Core/MTProto/Connection/MtprotoServerSession.php:194`** — the relay's inbound single-message branch forwards the unvalidated `message_id` straight into request handling — `$requests[] = $this->decodeOne($payload, $message['message_id'], $message['seq_no']);` — *triggering input:* the replayed 24 h-old `ping` frame proven below — *blast radius:* `VaultMtprotoAnswerer::serveEncrypted` (`:231`) answers **every** decode, re-executing non-idempotent RPCs (`messages.sendMessage`, `account.*`, payments) against a **logged-in vault identity** — *likelihood:* high on any attacker with one captured frame.

- **`src/Core/MTProto/Connection/MtprotoServerSession.php:181`** — the `msg_container` branch reads each inner `msg_id` raw from attacker-controlled plaintext and uses it unvalidated — `$msgId = unpack('P', substr($payload, $offset, 8))[1];` → `:190 $this->decodeOne(..., $msgId, $seqNo)` — *triggering input:* a container whose inner `msg_id` duplicates a previously served one (outer envelope carries a *fresh* `message_id` to satisfy `:148`) — *blast radius:* replay that also evades any future outer-envelope-only window, because the deduplication key is the unvalidated inner id — *likelihood:* high.

### Empirical proof (synthetic key generated in-process, never printed)

**Proof 1 — the decoder itself accepts unlimited replays** (`PacketCodec::decryptPacket`, 104-byte frame, `message_id` hi-word = 2 days past):

```
delivery #1 ACCEPTED  msg_id_hi_unixtime=1790510555  seq_no=7  payload=...synthetic-rpc-body
delivery #2 ACCEPTED  msg_id_hi_unixtime=1790510555  seq_no=7  payload=...synthetic-rpc-body
delivery #3 ACCEPTED  msg_id_hi_unixtime=1790510555  seq_no=7  payload=...synthetic-rpc-body
```

**Proof 2 — the relay re-SERVES a replayed client frame** (`MtprotoServerSession::decodeRequest`, `ping` body, `message_id` hi-word = 24 h past, `msg_id ≡ 4 mod 4` = a *non-content* id, served regardless):

```
replay #1 SERVED  method=ping  msg_id=1790597106:4  seq_no=1
replay #2 SERVED  method=ping  msg_id=1790597106:4  seq_no=1
```

## HIGH

- **`src/Core/MTProto/Crypto/PacketCodec.php` (no such test exists)** — the `msg_key` integrity check at `:126-130` is the decoder's single most important control, and **no test in the repo asserts it fires**. Verified: `grep -rn 'msg_key\|msgKey\|integrity' tests/` returns zero hits in `tests/Core/MTProto/` and `tests/Core/Wire/`; the only `msg_key` occurrence in tests is `tests/Core/MtprotoCryptoAndTlTest.php:250`, which *reproduces* the same formula to build input. *Triggering input:* `test` that flips one bit of packet bytes 8..24 and expects `RuntimeException`. *Blast radius:* the control could be silently deleted or inverted with a green suite. *Likelihood:* certain as a gap (I confirmed the control currently works — see FALSE POSITIVES).

- **`tests/Core/MTProto/Connection/MtprotoServerSessionTest.php:276-336`** — the test named `test_server_frames_obey_gramjs_sequence_rules` asserts the relay's **outbound** frames obey GramJS parity/monotonicity rules, creating a false impression that the rules are enforced. *Triggering input:* the Proof-2 replay (non-content `msg_id ≡ 4 mod 4`, duplicate `seq_no`) is served although the test's own comment says *"GramJS `MTProtoState.isMessageSequenceInvalid` rejects an even seq_no"*. *Blast radius:* a reviewer reads the passing test as inbound validation; it validates only the direction the relay controls. *Likelihood:* certain (proven by Proof 2 passing the same session object the test uses).

## SELF-TESTED-ONLY

- **`tests/Core/MtprotoCryptoAndTlTest.php:95`** — `test_mt_proto_packet_codec_encryption_and_decryption` is pure `encryptPacket`→`decryptPacket` identity. **Cannot catch:** a wrong-but-self-consistent `msg_key` slice (`substr(...,0,16)` instead of `substr(...,8,16)` at `PacketCodec.php:83`), a swapped `sha256a`/`sha256b` in `deriveKeys` (`:191-192`), or a wrong `x` base (`:82`) — all would round-trip perfectly green. The repo **has** known-answer hex vectors for `AuthKeyFactory`/`ServerDhHandshake`/`TL` (`tests/Core/Wire/AuthKeyFactoryOfflineTest.php:36`) but **none for `PacketCodec`** — the KAT gap is the root cause.

- **`tests/Core/MtprotoCryptoAndTlTest.php:250,260-261`** — `craftPacketWithHeaderOverrides`/`deriveKeysForTest` is a *second copy* of the same formulas, not an independent oracle. **Cannot catch:** a change applied to both the source and this copy in the same commit (the most likely refactor failure mode).

- **`tests/Core/Wire/FrameCodecTest.php:22`** — `test_frame_round_trip_over_loopback` uses `FrameCodec` on both ends. **Cannot catch:** a symmetric intermediate-framing bug (e.g. swapping little/big endian on *both* `wrapPayload` and `receiveMessage`). *Mitigated but not eliminated* by `:15`, which pins the wire prefix independently.

- **`tests/Core/Wire/FrameCodecAbridgedTest.php:31`** — round-trip identity. **Cannot catch:** a symmetric abridged bug such as the `0x7F` threshold being off by one on both sides. *Mitigated* by `:13` and `:21`, which pin `"\x0a"` and `"\x7f"` literally.

## FALSE POSITIVES AVOIDED

- **"The IV is not 16 bytes."** — `PacketCodec.php:192` builds a **32-byte** `aes_iv` and that is **correct per MTProto 2.0**: `substr($sha256b, 0, 8) . substr($sha256a, 8, 16) . substr($sha256b, 24, 8)`. `AesIge` then splits it into the two IGE halves — `src/Core/MTProto/Crypto/AesIge.php:20` `if (strlen($iv) !== 32) { throw ... }`, `:24-25` `$iv1 = substr($iv, 0, 16); $iv2 = substr($iv, 16, 16);`. The task's "prove the IV is 16 bytes" premise is wrong; the code is right.

- **"IV rotation is asymmetric between encode and decode."** — it is symmetric. Encode `PacketCodec.php:82` `$x = $toServer ? 0 : 8;` → `:86 deriveKeys($authKey, $msgKey, x: $x)`. Decode `:118` `$x = $fromServer ? 8 : 0;` → `:121 deriveKeys($authKey, $msgKey, x: $x)`. Both call the same `deriveKeys` (`:186-195`) with the same `msg_key`, so the IV is per-message and re-derived independently each direction — no state to desync. There is **no** chaining on this layer by design.

- **"A wrong `msg_key` produces silently-accepted garbage."** — it does not. Decrypt derives the AES key/IV *from the wire `msg_key`* (`:111`, `:121`), so a wrong `msg_key` yields wrong-key garbage, and `:128-130` then rejects it. Verified: flipping one bit of the `msg_key` **and** of the ciphertext each both produce `MTProto packet integrity check failed: msg_key mismatch.`; a 39-byte frame gives `MTProto packet too short.`; a ragged ciphertext gives `Cipher length must be multiple of 16`. **The reported LEAD GAP is REFUTED** — the real path is `src/Core/MTProto/Crypto/PacketCodec.php` (not `src/Core/MTProto/**/PacketCodec.php`, which was a broken glob), and `msg_key` **is** computed and compared at `:127-130`.

- **"Attacker-declared length is used before a bounds check."** — both framers check first. `FrameCodec.php:83-89` (`if ($len < 1 || $len > self::MAX_FRAME)`) precedes `readExact` at `:90`; `:120-126` precedes `:127`. `PacketCodec.php:162-168` (`$dataLen < 1 || $dataLen > strlen($decrypted) - 32`) precedes `substr` at `:170`, and since `$decrypted` is the already-materialised plaintext, the `substr` cannot over-allocate regardless. Caps: `FrameCodec.php:23` `MAX_FRAME = 2 MiB`; `WebSocketFrameCodec.php:56` `MAX_FRAME_LENGTH = 16 MiB` with the negative-wrap case also rejected at `:239` (`if ($len < 0 || $len > self::MAX_FRAME_LENGTH)`) after `unpack('J', ...)` at `:232`.

- **"The `dc_id` in the obfuscated header enables SSRF."** — `RelayServer.php:231` `if ($headerDcId >= 1 && $headerDcId <= 150) { return $headerDcId; } return $this->defaultDcId;` range-checks the attacker-supplied int16 before it reaches the `"tcp://dc{$dcId}.telegram.org:443"` default resolver at `:86`.

- **"An unkeyed obfuscated2 listener is an open proxy."** — `RelayServer.php:136-140` refuses the bind outright: `if ($this->acceptSecret === null && ! self::isLoopbackHost($this->listenHost)) { ... throw new RuntimeException(...) }`, and the token is `hash_equals`-checked at `:174` before any header parse.

- **"Obfuscated keystream is reused across calls."** — `Obfuscated2Cipher.php:78-84` advances a per-direction counter by exactly `strlen($data)`, seeded to 64 for from-client (`:56`) and 0 to-client; `xcryptAt` (`:98-112`) seeds CTR at `$iv + ($offset >> 4)` and skips `$offset & 0x0F`, so a mid-block offset never re-issues a consumed counter. `addToCounter` (`:118-136`) is a correct ripple-carry BE add.

- **"The obfuscated2 header is a replay/DH-downgrade vector."** — the per-connection key window is client-chosen by design (the codec is a byte proxy, `Obfuscated2Codec.php:37-42` says so), the sanity guards at `:109-123` reject the `0xEF` lead, all-zero 4..8 and forbidden init prefixes, and the DH handshake in `ServerDhHandshake` is nonce- and state-guarded (`:175`, `:199`, `:253` `assertNonceEcho`; `:172`, `:246` state guards) with a `1 < g_b < p-1` range check at `:270-272` blocking the small-subgroup case.

## NUGGETS

1. The `msg_key` integrity control is **correct and present** at `PacketCodec.php:127-130` — the reported LEAD GAP was a broken shell glob, not a missing check; the real gap is the *absence of any `message_id` replay window* (`:148-158` bounds only the future).
2. The MTProto `aes_iv` is 32 bytes by spec and is split into IGE `iv1`/`iv2` at `AesIge.php:24-25`; both encode and decode derive it per-message from the verified `msg_key` via the same `deriveKeys`, so there is no IV state to desync.
3. There are known-answer hex vectors for the handshake and TL layers but **none for `PacketCodec`**, which is why a wrong-but-self-consistent `msg_key` or KDF would stay green across the whole suite.
