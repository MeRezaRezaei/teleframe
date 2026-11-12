You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: the **raw MTProto wire layer** — `src/Core/MTProto/**` (transport, connection, crypto, TL codec). Depth <= 5. You MAY and SHOULD spawn your own L2 subagents (transport/proxy, connection state machine, crypto/key handling, TL codec) in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

**FIRST STEP, MANDATORY:** run `git log --oneline -8` and read those five commit messages in full. Two wire-layer items are already fixed: `TLRegistry::register()` now canonicalises a schema line before crc32 (a braced `{X:Type}` generic previously hashed to the WRONG constructor id — 0x59729436 instead of 0xcb9f372d — and a wrong id throws nothing); and the revoked-auth-key path is typed as `AuthKeyException` at the transport boundary and is terminal. Do NOT re-report those.

**THEN AUDIT:** what would make a first real host's connection silently wrong, hang, or corrupt data — on a real network, at real scale?
- **THE CONNECTION STATE MACHINE.** MTProto requires: salt exchange → DH key exchange → auth key, then 2f-of-2f obfuscated framing with keyed AES-CTR and a rotating 16-byte IV. Audit: is the IV rotated per message, and does the READ side rotate identically? Is the message length decoded before the body, and is a hostile length bounded BEFORE allocating? What happens on a message declaring an enormous length — does it `read()` into a string that size (a memory DoS) or refuse?
- **SHORT READS.** A socket can return fewer bytes than requested. Does the frame codec treat a short read as a full message? That is a classic silent-corruption bug — check every read loop.
- **READ LOOPS THAT CAN SPIN.** For EVERY `while(true)` in the tree: what is the actual termination condition, and can a malicious or broken peer keep it alive indefinitely? Is the cap per-connection or global?
- **PROXY TUNNELLING.** `StreamSocket` supports SOCKS5 and HTTP/S CONNECT. Is the CONNECT request CRLF-terminated and the response status line PARSED before the tunnel is used, or is `200` assumed? If a proxy returns `407` or a redirect, does the code connect anyway and feed HTML into the MTProto stream? Is the proxy host/port validated, or is a config value dialed blindly?
- **TLS.** Which sockets get TLS and which do not, and is that correct for a first release? Is certificate verification actually ON?
- **CRYPTO.** Key derivation, the 2f factor, the auth key id. Is anything compared with `==` instead of `hash_equals`? Is a key or nonce ever logged or placed in an exception message?
- **OBFUSCATED2** transport in `src/Core/MTProto/Transport/`: is obfuscation applied and stripped symmetrically?
- **DEAD**: a transport, cipher option, or branch nothing reaches. `grep` for callers before believing a docblock.
- **SELF-TESTED-ONLY**: a test that proves the codec against a self-consistent pair only — `encode(decode(x)) == x` passes even when BOTH sides are wrong, and proves nothing about interop with real Telegram. Say where this happens.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph, then confirm by READING the code. PROVE every finding by quoting the line, and construct the concrete input that triggers it.

**HARD CONSTRAINTS (absolute):** **`src/Core/**` is STRICTLY ZERO-REGEX** (`preg_*()` banned, phpstan-enforced; the TL tokenizer is hand-written) — never propose regex there; code violating it IS a legitimate finding. Session strings, `access_hash`, `auth_key` and key material are SECRETS: never print a real value, never read a `.env` value, never propose logging one. Do NOT run the full suite or `composer verify`. **Never open a socket, never dial a real Telegram DC, never start a server or any background process.** Static audit only; one focused test only with `timeout -k 5 120 vendor/bin/phpunit <single-file>`. **NEVER hand-edit or propose editing a file carrying an `@generated` marker** (`src/Core/Methods/Generated/**`, `src/Schema/Generated/**`) — a CI `regen-idempotence` job enforces it and the fix belongs in the generator. EVERY command gets a real timeout. Never ask a question whose answer is discoverable in this repo — read and decide.

**REPORT (terse):** `CRITICAL` (a real wire defect — memory DoS, short-read corruption, IV desync, spin-forever, proxy bypass: `file:line`, exact mechanism, the concrete triggering input, minimal fix) / `HIGH` / `SELF-TESTED-ONLY` (with file:line) / `DEAD` / `NUGGETS` (three one-liners). Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT on a real network. No praise. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start with the mandatory commit read.

Dispatching 4 L2 subagents in parallel, then I'll verify the highest-risk files myself.
