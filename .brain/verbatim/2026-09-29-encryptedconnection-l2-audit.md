You are an L2 AUDIT agent (read-only) in the PHP package /home/me/Documents/projects/teleframe. Repo root is the working dir. Surface: THE MTPROTO CONNECTION STATE MACHINE.

YOU OWN EXACTLY ONE FILE: `src/Core/MTProto/Connection/EncryptedConnection.php` (1025 lines). Do not audit other files. You may READ anything for context (e.g. `src/Core/MTProto/Transport/FrameCodec.php`, `Client.php`).

YOU ARE L2: you do exactly the narrow thing asked. Do NOT re-plan, do NOT widen scope to other files, do NOT spawn subagents, do NOT propose a redesign. Do NOT edit any file — you are READ-ONLY. Do NOT run `git add/commit/push/checkout/stash`. Other agents are editing this tree concurrently. NEVER open a socket, dial anything, or start a server or background process. Every command gets a real timeout: `timeout -k 5 <secs> <cmd>`.

METHOD: read the WHOLE file first (all 1025 lines — do not skim; this is the highest-value file in the audit). Then for each finding, quote the exact `file:line` and construct the CONCRETE input that triggers it. `graphify query "EncryptedConnection obfuscated read write IV"` and `graphify query "who calls EncryptedConnection call callBatch"` are good starting points. Confirm everything by reading the code.

ALREADY FIXED — DO NOT RE-REPORT: the revoked-auth-key path is typed as `AuthKeyException` and is terminal. The wire speaks Layer 227 (`EncryptedConnection::LAYER`) while the schema catalogue is Layer 229 — that gap is INTENTIONAL, never report it. `StreamSocket::read()` short reads are safe because `readExact()` loops.

THE CORE QUESTIONS I NEED ANSWERED, each with quoted code:
1. **IV ROTATION — THE #1 SUSPECT.** MTProto 2f-of-2f obfuscated framing uses AES-CTR keyed with SHA-256 of (auth_key + outgoing/reverse nonce), and a 16-byte IV that is ROTATED PER MESSAGE: each message's IV becomes the low 16 bytes of the next. Audit: (a) is the IV rotated per message on the WRITE side? (b) does the READ side rotate IDENTICALLY — same direction, same update point, same byte order? A one-byte asymmetry (e.g. write rotates pre-encrypt, read rotates post-decrypt) is a silent IV DESYNC: every message after the first decrypts to garbage, and the symptom is a stream of decrypt exceptions with no obvious cause. Compare the two code paths LINE BY LINE and quote both.
2. **LENGTH DECODE AND HOSTILE LENGTH.** (a) Is the 4-byte message length decoded BEFORE the body is read? (b) Is a peer-declared length BOUNDED before any allocation/read? Find the exact bound. (c) What is the maximum? (d) Construct the concrete 4-byte hostile input: a peer that declares 0xFFFFFFFF, or 0x7FFFFFFF, or a length just past the bound — does the code (i) refuse cleanly with a named exception, (ii) `read()` into a string of that size (memory DoS / OOM kill), or (iii) allocate first and check later? Quote the allocation. (e) MTProto's own limit is 1MB per message unencrypted — is the bound the right order of magnitude, or is it so loose a hostile peer can force a multi-hundred-MB allocation?
3. **SALT / DH / AUTH-KEY ORDERING.** Is the sequence salt exchange -> DH -> auth key actually enforced in the state machine, or can a caller reach an encrypted read before the auth key exists (which would be a null/zero-key decrypt, i.e. garbage instead of an error)? What is the state variable and is it checked?
4. **READ LOOPS THAT CAN SPIN.** For EVERY `while(true)` / unbounded loop in this file: what is the REAL termination condition, can a malicious or slow peer hold it open indefinitely, and is any cap PER-CONNECTION or GLOBAL? TRACE each counter to its use and VERIFY the cap is actually reached — do not assume. A loop a peer can hold open by sending 1 byte/minute is a HIGH finding.
5. **PACKET CODEC / DECRYPT FAILURE**: on a failed decrypt or a bad CRC, does the code fail LOUDLY and terminally, or does it CONTINUE the loop and consume the next message — which after a desync is pure garbage, and is how a desync becomes an infinite garbage stream rather than one clean error? Quote it.
6. **`callBatch`**: does a batched multi-message write compute each message's encrypted length correctly and the total packet length exactly, or can an off-by-one make the declared length disagree with the bytes written? Quote the arithmetic.
7. **ANYTHING COMPARED WITH `==` INSTEAD OF `hash_equals`** — that is a timing side channel; grep the file and report each with file:line.
8. **HARD CONSTRAINTS — absolute**: `src/Core/**` is STRICTLY ZERO-REGEX — `preg_*()` is BANNED and phpstan-enforced; hand-written tokenizers and `sscanf`/string funcs are used instead. NEVER propose a regex here. If this file DOES call `preg_*()`, that IS a legitimate finding — report it with file:line. Session strings, `access_hash`, `auth_key` and all key material are SECRETS: never print a real value, never read a `.env`, never propose logging one. Do NOT run the full suite or `composer verify`. You may run ONE focused test only: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.

REPORT FORMAT (terse, no praise, no filler). Sections:
- `CRITICAL` — real wire defect: memory DoS, IV desync, short-read corruption, spin-forever. Each: `file:line`, exact mechanism, the CONCRETE triggering input, the minimal fix.
- `HIGH`
- `LOW`
- `FALSE POSITIVES AVOIDED` — looked broken on first read but is NOT, once the call site was read. A false positive avoided is a real result; include it.
- `DEAD` — a state, method or branch nothing reaches (grep for callers before believing a docblock).
- `NUGGETS` — three one-liners of hard-won knowledge about this file.
If you find nothing critical, say so plainly. Do not manufacture findings. Rank by blast radius x likelihood for a first real deployment on a real network.

I'll read the whole file first.

Now reading the collaborators (read-only) and grepping.
