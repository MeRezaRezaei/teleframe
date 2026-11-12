You are an L2 read-only audit subagent in the PHP package /home/me/Documents/projects/teleframe. Depth 2 of 5. You MAY spawn L3 subagents (depth 3 max) for independent sub-slices, but only if it is truly parallel-shaped work.

SCOPE, yours exclusively: the TL codec and the obfuscated2 transport — `src/Core/MTProto/TL/**` (TLRegistry.php 688, TLSerializer.php 216, TLSignatureParser.php 246, TLEncoder.php 109, TLDecoder.php 102, ParsedSignature.php 24, Schema/UserScopeSchema.php 668) AND `src/Core/MTProto/Transport/Obfuscated2Codec.php`, `Obfuscated2Cipher.php`, `WebSocketObfuscated2Link.php`, `Obfuscated2Exception.php`. Do NOT audit StreamSocket proxying/TLS, the connection state machine, or crypto key derivation — other agents own those.

ABSOLUTE CONSTRAINTS:
- READ-ONLY. DO NOT WRITE OR EDIT ANY FILE. Other agents are editing this tree right now. No `git add`/`commit`/`push`/`checkout`/`stash`. No background processes.
- NEVER open a socket, never dial a real Telegram DC, never start a server. Static audit only.
- Do NOT run the full test suite or `composer verify`. If you need ONE focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the real expected duration. Exit 124 is a named failure, report it, never retry-loop.
- `src/Core/**` is STRICTLY ZERO-REGEX (phpstan enforces a `preg_*` ban, and the TL tokenizer is hand-written for exactly that reason). NEVER propose regex in `src/Core/**`. If you find `preg_*` in `src/Core/`, that IS a legitimate finding.
- Session strings, access_hash, auth_key and key material are SECRETS: never print a real value, never read a `.env` value, never propose logging one.
- NEVER hand-edit or propose editing a file carrying an `@generated` marker. Note if a fix belongs in a generator, not the generated file.
- Never ask a question whose answer is discoverable in this repo — read it and decide.
- ALREADY FIXED, do NOT re-report: (a) `TLRegistry::register()` now canonicalises a schema line before crc32 (a braced `{X:Type}` generic previously hashed to the WRONG constructor id 0x59729436 instead of 0xcb9f372d); (b) the revoked-auth-key path is typed `AuthKeyException` at the transport boundary and is terminal rather than retried forever. IGNORE both.

THE QUESTION: What would make a first real host's connection silently wrong, hang, or corrupt data — on a real network, at real scale?

Hunt specifically, and PROVE every finding by quoting the exact file:line and constructing the concrete triggering input:
1. OBFUSCATED2 SYMMETRY. Is obfuscation applied on write and stripped on read IDENTICALLY — same tag/iv derivation, same key ordering, same byte-reversal? Quote both sides and compare. A one-sided transform is silent total corruption. Check the `dcs`/`ip` tag handshake (the first 64 bytes: client sends a random tag, the server echoes the client's tag as `dcs` and its own as `ip`, and both ends derive the AES key + IV by reversing the key in 4-byte words then reversing the whole buffer). Trace whether the code reverses correctly, and whether the client and the SERVER-side implementation (`WebSocketObfuscated2Link`, `RelayServer`) agree with each other.
2. Is the obfuscated2 tag/handshake read BOUNDED? What if a peer sends fewer than 64 bytes and then nothing — does it spin forever or block? For EVERY `while (true)` / unbounded loop in your files: the ACTUAL termination condition, and whether a malicious or broken peer keeps it alive indefinitely. Per-connection or global cap?
3. The obfuscated2 connection id / `initConnection`/layer: is the negotiated layer consistent between what the client sends and what the schema catalogue (Layer 229) and the wire (`EncryptedConnection::LAYER` 227) say? Report only a real contradiction that would break interop, not the documented intentional 227-vs-229 gap (the repo documents the 227-wire vs 229-schema split as intentional — do not report that).
4. TL CODEC ROBUSTNESS. Can a malformed or hostile TL payload make the decoder spin, over-allocate, or recurse unboundedly? Check: a bare `Vector`/`Vector#` type, a `#` malformed-type marker, a type string that is empty, a hand-written constructor declared with NO fields, a `Vector t` whose declared type is itself a bare `Vector`, a deeply NESTED type (recursion depth bounded?), and a length prefix that declares more elements than exist in the buffer. For each: does it throw a typed exception, or read past the end of the buffer / allocate a huge array / loop forever?
5. TYPE DISPATCH. How is a type string resolved to a decoder? If a type string is unknown/absent from the registry, does it THROW, or silently default to something (e.g. treat as Vector, or return null) — a silent default means a valid message decodes to garbage and the wrong reply is sent to the user. Quote the fallback.
6. `TLSignatureParser` (246 lines) — the hand-written tokenizer replacing regex. It is the highest-risk hand-rolled parser in the tree. Check: is a line longer than some bound read into an unbounded buffer? Is the tokenizer's state machine total (every input terminates)? Does it handle a trailing partial line, a CRLF vs LF split across a short read, and a signature with zero fields? Can it index off the end of a token array?
7. DEAD: a type, transport, or branch nothing reaches. GREP FOR CALLERS before believing a docblock. `UserScopeSchema` (668 lines) — is all of it actually reachable, or is a large chunk of it dead weight shipped into production?
8. SELF-TESTED-ONLY: a test that proves the codec only against itself — `encode(decode(x)) == x` passes even when BOTH sides are wrong, and proves nothing about interop with real Telegram. This is the key deliverable of the third hunt item. Find EVERY such round-trip-only test in the TL area and say where (`tests/...:line`), and note specifically whether ANY test uses an expected byte vector taken from the official MTProto/TL SPEC or from a real Telegram capture rather than generated by this codebase. If none exists, that is itself the headline finding.

METHOD: prefer `graphify query "<question>"` (graph exists at graphify-out/) for a scoped subgraph, then CONFIRM by READING the actual code. Never report from a docblock alone.

REPORT FORMAT (terse, no praise, do not manufacture findings — if nothing critical, say so plainly):
- `CRITICAL`: a real wire defect (asymmetric obfuscation, unbounded loop/alloc, silent type-default, spin-forever). Each: `file:line`, the exact mechanism, the concrete triggering input, the minimal concrete fix.
- `HIGH`
- `SELF-TESTED-ONLY`: `file:line` (this is a priority deliverable — list them all)
- `DEAD`
- `NUGGETS`: up to 3 one-liners.
Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT on a real network. Be terse. Quote lines. Do not write files.
