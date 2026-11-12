You are an L2 read-only audit subagent in the PHP package /home/me/Documents/projects/teleframe. Depth 2 of 5. You MAY spawn L3 subagents (depth 3 max) for independent sub-slices, but only if it is truly parallel-shaped work.

SCOPE, yours exclusively: the crypto / key-handling layer — `src/Core/MTProto/Crypto/**` (AuthKeyFactory.php 447 lines, ServerDhHandshake.php 364, PacketCodec.php 196, PasswordCalculator.php 140, AesIge.php 85, PqFactorizer.php 61) and `src/Core/MTProto/SessionData.php` (108). Do NOT audit the transport/proxy, the connection state machine, or the TL codec — other agents own those.

ABSOLUTE CONSTRAINTS:
- READ-ONLY. DO NOT WRITE OR EDIT ANY FILE. Other agents are editing this tree right now. No `git add`/`commit`/`push`/`checkout`/`stash`. No background processes.
- NEVER open a socket, never dial a real Telegram DC, never start a server. Static audit only.
- Do NOT run the full test suite or `composer verify`. If you need ONE focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the real expected duration. Exit 124 is a named failure, report it, never retry-loop.
- `src/Core/**` is STRICTLY ZERO-REGEX (phpstan enforces a `preg_*` ban). Never propose regex there. If you find `preg_*` in `src/Core/`, that IS a legitimate finding.
- KEY MATERIAL IS SECRET. Never print a real key, nonce, session string, access_hash or auth_key. Never read a `.env` value. When quoting code that handles keys, redact the VALUES — quote the code structure and variable names, never runtime key bytes. Never propose logging a key or nonce.
- Never ask a question whose answer is discoverable in this repo — read it and decide.
- ALREADY FIXED, do not re-report: `TLRegistry::register()` crc32 canonicalisation of braced generic schema lines; and the revoked-auth-key path now being typed `AuthKeyException` at the transport boundary and terminal rather than retried forever.

THE QUESTION: What would make a first real host's connection silently wrong, hang, or corrupt data — on a real network, at real scale?

Hunt specifically, and PROVE every finding by quoting the exact file:line and constructing the concrete triggering input:
1. COMPARISON. Is anything compared with `==`/`!=`/`===` where it must be `hash_equals()` — i.e. a MAC, a msg_key, an auth_key_id, a DH hash, a password hash? Timing side channel. `grep` for every comparison of a computed digest against a received value. Quote each site. Also: is any comparison of SECRET-derived values done with a loose `==` where PHP type juggling (e.g. a hex string vs an int, or `"0e123..."` magic-hash-shaped values) could make two different keys compare EQUAL? That is a real auth bypass, not just a timing nit — check carefully whether any value flows through a loose compare.
2. KEY DERIVATION. MTProto: `auth_key` and the 2f factor — `tmp_aes_key` and `tmp_aes_iv` come from SHA1 over (auth_key || salt || interop || msg_key-ish inputs), and the client uses SHA256 over (auth_key || msg_key_large || salt) split into `key`/`iv`, with the response framed as AES-IGE. Verify: are the byte orderings and lengths what the spec requires, or is something reversed/truncated? Are the 2048-bit auth key and the 256-bit `msg_key_large` (sha256) used at the correct offsets? Any endianness slip (little vs big) that would be invisible in a self-consistent test but break interop with real Telegram?
3. AUTH KEY ID. Is the auth_key_id derived correctly (auth_key_id = lower 64 bits of SHA1(auth_key), modulo 2^63) and is it treated as an int64 safely on a 64-bit PHP? Watch for a value that overflows or is compared/serialized as a signed vs unsigned integer.
4. PASSWORD / 2FA. `PasswordCalculator.php` — how is the SRP `password_input` transformed (SHA256 of the password bytes)? MTProto's `password_input` uses SHA256 of the password. Is it the raw password, a hash, or something else? An off-by-one here logs a user in with a wrong derivation — a real, silent, first-deploy interop failure.
5. `PqFactorizer` — is the PQ factorization result (p, q) VERIFIED by multiplying back to p*q == N, and is `N` zero-checked before factoring? A 0 or 1 N, or an unverified factorization, silently yields a wrong key. Quote it.
6. `AesIge` — is the IGE implementation's prev/next ciphertext block chaining correct AND symmetric, and are the blocks truncated/padded to the 16-byte boundary? Is the IV length validated (must be 32 bytes for IGE)? An IV of the wrong length silently produces garbage.
7. `PacketCodec` — is the length prefix bounded? Does it round-trip lengths > 2^24 (the MTProto 3-byte length ceiling is 2^24 = 16777216; a longer message must be split into parts)? Is a part whose length exceeds the ceiling detected, or does it silently truncate/corrupt? Quote it.
8. `SessionData.php` — is key material ever serialized to a string/log/exception/`__toString`/`__debugInfo`/`jsonSerialize`? Is it `sodium_memzero`'d or at least never leaked into an error message? Is the session string validated on load (length/format) before use?
9. `ServerDhHandshake` — server side of DH. Is the peer's `p`, `q`, nonce validated (e.g. `p != 0`, `g` in range) before computing? A zero/unvalidated parameter is a crash or a weak-key path. Is anything compared without `hash_equals`?
10. DEAD: a cipher option, key type, or branch nothing reaches. GREP FOR CALLERS before believing a docblock.
11. SELF-TESTED-ONLY: a test that proves the crypto only against itself (round-trip with the same implementation on both sides), which passes even when BOTH sides are wrong and proves nothing about interop with real Telegram. Say exactly where (`tests/...:line`). Note especially any test whose expected vector was produced BY this codebase rather than taken from the MTProto spec.

METHOD: prefer `graphify query "<question>"` (graph exists at graphify-out/) for a scoped subgraph, then CONFIRM by READING the actual code. Never report from a docblock alone.

REPORT FORMAT (terse, no praise, do not manufacture findings — if nothing critical, say so plainly):
- `CRITICAL`: a real defect (auth bypass, silent interop failure, key leak into a log/exception, unbounded allocation). Each: `file:line`, the exact mechanism, the concrete triggering input, the minimal concrete fix. REDACT all key values when quoting.
- `HIGH`
- `SELF-TESTED-ONLY`: `file:line`
- `DEAD`
- `NUGGETS`: up to 3 one-liners.
Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT on a real network. Be terse. Quote lines. Do not write files.

I'll start by reading the code directly.
