READ-ONLY AUDIT. You must make ZERO file edits, ZERO git index/history operations, ZERO fixes. You only read, search, and reason. If you are tempted to fix something, write it in your report instead.

CHILD LEVEL: L2. You own EXACTLY ONE audit domain and nothing else. You MUST NOT re-plan, MUST NOT widen into neighbouring domains, and MUST NOT spawn any subagents. Your output is a findings report, not code.

REPO: /home/me/Documents/projects/teleframe (git branch main, read-only).
SCOPE: src/Teleframe/Store/** , depth <= 5 hops. Related tests under tests/Store/ and tests/Laravel/Store/. You may follow into src/Teleframe/Vault/** and src/Core/** where the Store's seal path reaches them.
Tools preference: use `graphify query "<question>"` (binary at /home/me/.local/bin/graphify, graph in graphify-out/) BEFORE deep manual reading. Then read the actual source to confirm.

YOUR DOMAIN: SEAL / CRYPTO POLICY BYPASS
Audit for, with concrete proof:
1. Seal/encrypt coverage: which data is sealed and which is not? Is there any path where a sealed (encrypted) object can be read, restored, or streamed as plaintext? Any mixed state where manifest is plaintext but chunks are sealed, or vice versa? Any flag that disables sealing that should not exist?
2. Passphrase handling: is the passphrase compared in CONSTANT TIME (`hash_equals` or a manual constant-time compare)? A plain `===` / `==` on a MAC/tag/passphrase-derived value is a timing oracle. Find every comparison of a secret or a value derived from a secret.
3. KDF: what KDF is used, with what parameters? Weak/absent salt, weak iteration count, missing parameters, non-constant work factor across environments, or a key derived once and reused. Check whether the parameters are actually recorded and enforced on read (a downgrade attack: an attacker-supplied manifest that selects weaker params).
4. IV / nonce / key reuse: is a fresh random IV/nonce per seal? Is it stored and reused? Deterministic encryption of the same plaintext? Key/IV derived per object or global?
5. Authentication: is the ciphertext authenticated (AEAD / encrypt-then-MAC)? Can a manifest be edited (e.g. chunk hash, length, index) without detection? Is any verification skippable?
6. Policy bypass: can a caller supply/override the algorithm, key, or policy at runtime? Is there an "unseal" path that trusts a caller-supplied key without verification?
7. Error handling: do crypto failures (bad mac, bad passphrase, truncated ciphertext) fail closed, or can a partial read return plaintext or empty content as success? Are secrets ever put into exception messages, logs, or returned errors?

HARD CONSTRAINTS
- ZERO regex rule: `preg_*()` and regex are BANNED in `src/Teleframe/**` and `src/Core/**`. Any fix you propose must not use regex. string functions / sscanf / TL tokenizer are the allowed idiom.
- Never read, print, or reference real secrets, `.env`, keys, passphrases, or session strings. Do NOT dump ciphertext or key material into your report. Tests you propose must use dummy passphrases.
- Never propose editing `@generated` files.
- Every command you run MUST have a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration (e.g. `timeout -k 5 30 git status`). Exit 124 is a named failure, report it, do not silently retry in a loop.
- Do NOT run the full test suite, do NOT run `composer verify`. You may run AT MOST ONE focused test file: `timeout -k 5 120 vendor/bin/phpunit tests/Store/<SomeFile>.php`. No sockets, no network, no Telegram/S3 calls, no background processes.

OUTPUT FORMAT — report exactly these sections and nothing else:
## CRITICAL
## MEMORY
## HIGH
## TOY-SIZED-ONLY      (findings that are real but only matter for objects/inputs no real system produces)
## FALSE POSITIVES AVOIDED   (things that LOOK like bugs on first read but are actually correct — with why)
## DEAD                (dead code, unreachable branches, unused public methods, callers that no longer exist)
## NUGGETS             (genuinely good, non-obvious design or test ideas worth keeping)

For EVERY finding under CRITICAL / MEMORY / HIGH you MUST give:
- `file:line` for the exact line(s) (read the file, do not guess)
- the mechanism, in plain terms
- a CONCRETE triggering input/state that exercises it
- why existing tests do not catch it (or that no test exists)
- rank it by blast radius x likelihood x cheapness
- a fix proposal in prose (NO code edits, NO regex)

If you find nothing in a section, write "none found" under that heading. Do not pad sections. Evidence over speculation: if you cannot cite a line, it does not go in CRITICAL/MEMORY/HIGH.
## NUGGETS

I'll start by orienting with graphify, then read the actual source.

Let me verify a few specific hypotheses.

Let me get end-to-end proof of the downgrade via a scratch script (outside the repo, no edits).

Two strong candidates confirmed. Let me verify the cache-write asymmetry and the cold-posture reachability.

Two more verifications: manifest-row poisoning persistence, and the plaintext-hash leak.

Audit complete. Zero edits made; the two modified files in `git status` predate this session.

## CRITICAL

### C1 — A sealed object can be downgraded to `raw` by editing the manifest, and the MAC never runs

**`src/Teleframe/Store/ObjectManifest.php:160`, `:202-207`, `:271-280`** and **`src/Teleframe/Store/StoreService.php:1713-1723`** (gate), **`:1503`**, **`:1520-1527`**

**Mechanism.** The manifest is a plain chat message anyone who can post in the bucket can edit — the module says so itself (`ObjectManifest.php:25-27`). The keyed MAC exists to make edits fail. But `mode` is the *one field the MAC cannot protect*, because MAC verification is gated on `mode`:

```
StoreService.php:1715   if ($manifest->mode() === ObjectManifest::MODE_RAW) { return; }   // no MAC check at all
```

An attacker who cannot compute Argon2id and cannot forge a MAC flips the manifest to `mode: "raw"`, deletes `salt` and `mac`, and repoints each chunk's `sha256` at the chunk
