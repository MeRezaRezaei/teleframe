READ-ONLY AUDIT. You must make ZERO file edits, ZERO git index/history operations, ZERO fixes. You only read, search, and reason. If you are tempted to fix something, write it in your report instead.

CHILD LEVEL: L2. You own EXACTLY ONE audit domain and nothing else. You MUST NOT re-plan, MUST NOT widen into neighbouring domains, and MUST NOT spawn any subagents. Your output is a findings report, not code.

REPO: /home/me/Documents/projects/teleframe (git branch main, read-only).
SCOPE: src/Teleframe/Store/** , depth <= 5 hops. Related tests under tests/Store/ and tests/Laravel/Store/.
Tools preference: use `graphify query "<question>"` (binary at /home/me/.local/bin/graphify, graph in graphify-out/) BEFORE deep manual reading. Then read the actual source to confirm.

YOUR DOMAIN: CHUNKING + MANIFEST TRUST
Audit for, with concrete proof:
1. Any whole-object / whole-chunk / full-file buffering that defeats chunking (memory amplification): unbounded reads, full file_get_contents, in-memory arrays of all chunk data, string concatenation accumulating a full object, no streaming.
2. Chunk-count and chunk-hash verification: is a manifest trusted without verifying every chunk? Can a manifest declare N chunks, fewer exist, or a chunk hash be skipped/unverified? Is partial verification possible? Is there a short-circuit (e.g. only first chunk checked) or early return before the full set is verified?
3. `restorable` / restoration eligibility flag: is it computed from verified data or from metadata/manifest alone? Can a partially-verified or tampered object be marked restorable?
4. Chunk boundary and size edge cases: empty object, single chunk, chunk count mismatch (more/fewer files than manifest), zero-length chunk, duplicate chunk indices, non-contiguous or out-of-order chunk indices, chunk file larger than declared size.
5. Off-by-one in chunk offset math (start/length/index) and integer handling for very large offsets.

HARD CONSTRAINTS
- ZERO regex rule: `preg_*()` and regex are BANNED in `src/Teleframe/**` and `src/Core/**`. Any fix you propose must not use regex. string functions / sscanf / TL tokenizer are the allowed idiom.
- Never read, print, or reference real secrets, `.env`, keys, passphrases, or session strings. Tests you propose must use dummy values.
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

I'll start by orienting on the Store module structure, then read the source.

## Objective
- Conduct a read-only L2 audit of chunking and manifest trust in `/home/me/Documents/projects/teleframe`.
- Produce only the requested evidence-based findings report; make no fixes or file/git mutations.

## Important Details
- Scope: `src/Teleframe/Store/**`, depth ≤ 5 hops; related `tests/Store/` and `tests/Laravel/Store/`.
- Audit: memory amplification, complete chunk count/hash verification, `restorable` trust basis, boundary/size/index edge cases, offset overflow/off-by-one, dead code, and good design/tests.
- Use `/home/me/.local/bin/graphify query "<question>"` with `graphify-out/` before deep manual reading, then confirm against source.
- Every command must use `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure.
- At most one focused test file, up to `timeout -k 5 120 vendor/bin/phpunit tests/Store/<SomeFile>.php`; no full suite, `composer verify`, sockets, network, Telegram/S3, or background processes.
- No subagents, scope expansion, edits, fixes, or git index/history operations.
- Never expose real secrets or inspect `.env`, keys, passphrases, or session strings; use dummy values only.
- No `preg_*()` or regex proposals

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I'll continue with the read-only audit. Let me start by orienting with graphify and the source tree.

## Objective
- Conduct a read-only L2 audit of chunking and manifest trust in `/home/me/Documents/projects/teleframe`.
- Produce only an evidence-based findings report; make no fixes or file/git mutations.

## Important Details
- Scope: `src/Teleframe/Store/**`, depth ≤ 5 hops; related `tests/Store/` and `tests/Laravel/Store/`.
- Audit memory amplification, complete chunk count/hash verification, `restorable` trust basis, boundary/size/index edge cases, offset overflow/off-by-one, dead code, and good design/tests.
- Use `/home/me/.local/bin/graphify query "<question>"` with `graphify-out/` before deep manual reading, then confirm against source.
- Every command must use `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure.
- At most one focused test file, up to `timeout -k 5 120 vendor/bin/phpunit tests/Store/<SomeFile>.php`; no full suite, `composer verify`, sockets, network, Telegram/S3, or background processes.
- No subagents, scope expansion, edits, fixes, or git index/history operations.
- Never expose real secrets or inspect `.env`, keys, passphrases, or session strings; use dummy values only.
- No `preg_*()` or regex proposals.

## Work State
### Completed
- Ran graphify query for chunk count, hash verification, and restorable trust; it returned 300 nodes but displayed only 59 due truncation.
- Identified primary audit targets: `ChunkPlanner`, `ObjectManifest`, `ManifestMac`, and `StoreServiceManifestTrustTest`.
- Inventoried PHP files under `src/Teleframe/Store/`.

### Active
- Manually inspect chunk planning, manifest serialization/verification, index persistence, and restore-trust logic against source.
- Review focused Store tests for missing boundary and corruption cases.

### Blocked
- (none)

## Next Move
1. Read `src/Teleframe/Store/ChunkPlanner.php`, `src/Teleframe/Store/ObjectManifest.php`, and `src/Teleframe/Store/ManifestMac.php`, tracing chunk count, offsets, hashes, and `restorable`.
2. Inspect `tests/Store/StoreServiceManifestTrustTest.php` and relevant adjacent tests, then run at most one focused PHPUnit file if source evidence warrants it.

## Relevant Files
- `src/Teleframe/Store/ChunkPlanner.php`: chunk boundaries, sizing, and offsets.
- `src/Teleframe/Store/ObjectManifest.php`: manifest metadata and chunk accounting.
- `src/Teleframe/Store/ManifestMac.php`: manifest integrity/authenticity verification.
- `src/Teleframe/Store/Index/StoreIndexContract.php`: index trust and persistence boundary.
- `src/Teleframe/Store/Index/EloquentStoreIndex.php`: persistent index behavior.
- `src/Teleframe/Store/Index/MemoryStoreIndex.php`: in-memory index behavior and amplification risk.
- `tests/Store/StoreServiceManifestTrustTest.php`: focused manifest trust and restorability tests.
- `docs/superpowers/specs/2026-09-20-telegram-store-design.md`: chunking and key-semantics design requirements.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only L2 audit of chunking and manifest trust in `/home/me/Documents/projects/teleframe`.
- Produce an evidence-based findings report; make no fixes or file/git mutations.

## Important Details
- Scope: `src/Teleframe/Store/**`, depth ≤ 5 hops; related `tests/Store/` and `tests/Laravel/Store/`.
- Audit memory amplification, complete chunk count/hash verification, `restorable` trust basis, boundary/size/index edge cases, offset overflow/off-by-one, dead code, and sound design/tests.
- Use `/home/me/.local/bin/graphify query "<question>"` with `graphify-out/` before deep manual reading, then confirm against source.
- Every command must use `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure.
- Run at most one focused test file, up to `timeout -k 5 120 vendor/bin/phpunit tests/Store/<SomeFile>.php`.
- Do not run the full suite, `composer verify`, network/socket operations, Telegram/S3 operations, or background processes.
- No subagents, scope expansion, edits, fixes, or git index/history operations.
- Never expose real secrets or inspect `.env`, keys, passphrases, or session strings; use dummy values only.
- Do not use `preg_*()` or propose regex solutions.

## Work State
### Completed
- Ran a graphify query covering chunk counts, hash verification, and `restorable` trust; it returned 300 nodes, with only 59 displayed due to truncation.
- Identified primary audit targets: `ChunkPlanner`, `ObjectManifest`, `ManifestMac`, and `StoreServiceManifestTrustTest`.
- Inventoried `src/Teleframe/Store/`, `src/Teleframe/Store/Index/`, `tests/Store/`, and `tests/Laravel/Store/`.

### Active
- Manually inspect chunk planning, manifest serialization/verification, index persistence, and restore-trust logic against source.
- Review focused Store tests for missing boundary, overflow, corruption, and amplification cases.

### Blocked
- (none)

## Next Move
1. Read and trace `src/Teleframe/Store/ChunkPlanner.php`, `src/Teleframe/Store/ObjectManifest.php`, and `src/Teleframe/Store/ManifestMac.php`, focusing on chunk counts, offsets, hashes, and `restorable`.
2. Inspect `tests/Store/StoreServiceManifestTrustTest.php` and adjacent tests; if source evidence warrants it, run one focused PHPUnit file.

## Relevant Files
- `src/Teleframe/Store/ChunkPlanner.php`: chunk boundaries, sizing, and offsets.
- `src/Teleframe/Store/ObjectManifest.php`: manifest metadata and chunk accounting.
- `src/Teleframe/Store/ManifestMac.php`: manifest integrity and authenticity verification.
- `src/Teleframe/Store/StoreService.php`: manifest trust, restore, and store orchestration.
- `src/Teleframe/Store/Index/StoreIndexContract.php`: index trust and persistence boundary.
- `src/Teleframe/Store/Index/EloquentStoreIndex.php`: persistent index behavior.
- `src/Teleframe/Store/Index/MemoryStoreIndex.php`: in-memory index behavior and amplification risk.
- `tests/Store/StoreServiceManifestTrustTest.php`: focused manifest trust and restorability tests.
- `tests/Store/ChunkArithmeticTest.php`: chunk arithmetic and boundary coverage.
- `tests/Store/ManifestTrustTest.php`: manifest integrity coverage.
- `tests/Store/ObjectManifestTest.php`: object manifest coverage.
- `tests/Store/ReferencePolicyTest.php`: reference validation and trust policy coverage.
- `tests/Laravel/Store/EloquentStoreIndexTest.php`: persistent index behavior.
- `docs/superpowers/specs/2026-09-20-telegram-store-design.md`: chunking and key-semantics requirements.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only L2 audit of chunking and manifest trust in `/home/me/Documents/projects/teleframe`.
- Produce an evidence-based findings report; make no fixes or file/git mutations.

## Important Details
- Scope: `src/Teleframe/Store/**`, depth ≤ 5 hops; related `tests/Store/` and `tests/Laravel/Store/`.
- Audit memory amplification, complete chunk count/hash verification, `restorable` trust basis, boundary/size/index edge cases, offset overflow/off-by-one, dead code, and sound design/tests.
- Use `/home/me/.local/bin/graphify query "<question>"` with `graphify-out/` before deep manual reading, then confirm against source.
- Every command must use `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure.
- Run at most one focused test file, up to `timeout -k 5 120 vendor/bin/phpunit tests/Store/<SomeFile>.php`.
- Do not run the full suite, `composer verify`, network/socket operations, Telegram/S3 operations, or background processes.
- No subagents, scope expansion, edits, fixes, or git index/history operations.
- Never expose real secrets or inspect `.env`, keys, passphrases, or session strings; use dummy values only.
- Do not use `preg_*()` or propose regex solutions.

## Work State
### Completed
- Ran a graphify query covering chunk counts, hash verification, and `restorable` trust; it returned 300 nodes, with only 59 displayed due to truncation.
- Identified primary targets: `ChunkPlanner`, `ObjectManifest`, `ManifestMac`, and `StoreServiceManifestTrustTest`.
- Inventoried `src/Teleframe/Store/`, `src/Teleframe/Store/Index/`, `tests/Store/`, and `tests/Laravel/Store/`.
- Confirmed target sizes: `ChunkPlanner.php` 162 lines, `ObjectManifest.php` 346 lines, `ManifestMac.php` 155 lines, and `StoreService.php` 1778 lines.

### Active
- Manually inspect chunk planning, manifest serialization/verification, index persistence, and restore-trust logic against source.
- Review focused Store tests for missing boundary, overflow, corruption, and amplification cases.

### Blocked
- (none)

## Next Move
1. Read and trace `src/Teleframe/Store/ChunkPlanner.php`, `src/Teleframe/Store/ObjectManifest.php`, and `src/Teleframe/Store/ManifestMac.php`, focusing on chunk counts, offsets, hashes, and `restorable`.
2. Inspect `tests/Store/StoreServiceManifestTrustTest.php` and adjacent tests; if source evidence warrants it, run one focused PHPUnit file.

## Relevant Files
- `src/Teleframe/Store/ChunkPlanner.php`: chunk boundaries, sizing, and offsets.
- `src/Teleframe/Store/ObjectManifest.php`: manifest metadata and chunk accounting.
- `src/Teleframe/Store/ManifestMac.php`: manifest integrity and authenticity verification.
- `src/Teleframe/Store/StoreService.php`: manifest trust, restore, and store orchestration.
- `src/Teleframe/Store/Index/StoreIndexContract.php`: index trust and persistence boundary.
- `src/Teleframe/Store/Index/EloquentStoreIndex.php`: persistent index behavior.
- `src/Teleframe/Store/Index/MemoryStoreIndex.php`: in-memory index behavior and amplification risk.
- `tests/Store/StoreServiceManifestTrustTest.php`: focused manifest trust and restorability tests.
- `tests/Store/ChunkArithmeticTest.php`: chunk arithmetic and boundary coverage.
- `tests/Store/ManifestTrustTest.php`: manifest integrity coverage.
- `tests/Store/ObjectManifestTest.php`: object manifest coverage.
- `tests/Store/ReferencePolicyTest.php`: reference validation and trust policy coverage.
- `tests/Laravel/Store/EloquentStoreIndexTest.php`: persistent index behavior.
- `docs/superpowers/specs/2026-09-20-telegram-store-design.md`: chunking and key-semantics requirements.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only L2 audit of chunking and manifest trust in `/home/me/Documents/projects/teleframe`.
- Produce an evidence-based findings report without fixes or file/git mutations.

## Important Details
- Scope: `src/Teleframe/Store/**`, depth ≤ 5 hops; related `tests/Store/` and `tests/Laravel/Store/`.
- Audit memory amplification, complete chunk count/hash verification, `restorable` trust basis, boundary/size/index edge cases, offset overflow/off-by-one, dead code, and sound design/tests.
- Use `/home/me/.local/bin/graphify query "<question>"` with `graphify-out/` before deep manual reading, then confirm findings against source.
- Every command must use `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure.
- Run at most one focused test file, up to `timeout -k 5 120 vendor/bin/phpunit tests/Store/<SomeFile>.php`.
- Do not run the full suite, `composer verify`, network/socket operations, Telegram/S3 operations, or background processes.
- No subagents, scope expansion, edits, fixes, or git index/history operations.
- Never expose real secrets or inspect `.env`, keys, passphrases, or session strings; use dummy values only.
- Do not use `preg_*()` or propose regex solutions.
- User requested continuation where next steps are clear; clarification is only needed if progress becomes uncertain.

## Work State
### Completed
- Ran a graphify query covering chunk counts, hash verification, and `restorable` trust; it returned 300 nodes, with only 59 displayed due to truncation.
- Identified primary targets: `ChunkPlanner`, `ObjectManifest`, `ManifestMac`, and `StoreServiceManifestTrustTest`.
- Inventoried `src/Teleframe/Store/`, `src/Teleframe/Store/Index/`, `tests/Store/`, and `tests/Laravel/Store/`.
- Confirmed target sizes: `ChunkPlanner.php` 162 lines, `ObjectManifest.php` 346 lines, `ManifestMac.php` 155 lines, `StoreIndexContract.php` 62 lines, and `StoreService.php` 1778 lines.

### Active
- Manually inspect chunk planning, manifest serialization/verification, index persistence, and restore-trust logic against source.
- Review focused Store tests for missing boundary, overflow, corruption, and amplification cases.

### Blocked
- (none)

## Next Move
1. Read and trace `src/Teleframe/Store/ChunkPlanner.php`, `src/Teleframe/Store/ObjectManifest.php`, and `src/Teleframe/Store/ManifestMac.php`, focusing on chunk counts, offsets, hashes, and `restorable`.
2. Inspect `tests/Store/StoreServiceManifestTrustTest.php` and adjacent tests; if source evidence warrants it, run one focused PHPUnit file.

## Relevant Files
- `src/Teleframe/Store/ChunkPlanner.php`: chunk boundaries, sizing, and offsets.
- `src/Teleframe/Store/ObjectManifest.php`: manifest metadata and chunk accounting.
- `src/Teleframe/Store/ManifestMac.php`: manifest integrity and authenticity verification.
- `src/Teleframe/Store/StoreService.php`: manifest trust, restore, and store orchestration.
- `src/Teleframe/Store/Index/StoreIndexContract.php`: index trust and persistence boundary.
- `src/Teleframe/Store/Index/EloquentStoreIndex.php`: persistent index behavior.
- `src/Teleframe/Store/Index/MemoryStoreIndex.php`: in-memory index behavior and amplification risk.
- `tests/Store/StoreServiceManifestTrustTest.php`: focused manifest trust and restorability tests.
- `tests/Store/ChunkArithmeticTest.php`: chunk arithmetic and boundary coverage.
- `tests/Store/ManifestTrustTest.php`: manifest integrity coverage.
- `tests/Store/ObjectManifestTest.php`: object manifest coverage.
- `tests/Store/ReferencePolicyTest.php`: reference validation and trust policy coverage.
- `tests/Laravel/Store/EloquentStoreIndexTest.php`: persistent index behavior.
- `docs/superpowers/specs/2026-09-20-telegram-store-design.md`: chunking and key-semantics requirements.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I'll continue the audit with source reading.

## Objective
- Conduct a read-only L2 audit of chunking and manifest trust in `/home/me/Documents/projects/teleframe`.
- Produce an evidence-based findings report without fixes or file/git mutations.

## Important Details
- Scope: `src/Teleframe/Store/**`, depth ≤ 5 hops; related `tests/Store/` and `tests/Laravel/Store/`.
- Audit memory amplification, complete chunk count/hash verification, `restorable` trust basis, boundary/size/index edge cases, offset overflow/off-by-one, dead code, and sound design/tests.
- Use `/home/me/.local/bin/graphify query "<question>"` with `graphify-out/` before deep manual reading, then confirm findings against source.
- Every command must use `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure.
- Run at most one focused test file, up to `timeout -k 5 120 vendor/bin/phpunit tests/Store/<SomeFile>.php`.
- Do not run the full suite, `composer verify`, network/socket operations, Telegram/S3 operations, or background processes.
- No subagents, scope expansion, edits, fixes, or git index/history operations.
- Never expose real secrets or inspect `.env`, keys, passphrases, or session strings; use dummy values only.
- Do not use `preg_*()` or propose regex solutions.
- Continue where next steps are clear; ask for clarification only if progress becomes uncertain.

## Work State
### Completed
- Ran graphify queries covering chunk counts, hashes, and `restorable`; the latest returned 376 nodes with 58 displayed due to truncation.
- Identified primary targets: `ChunkPlanner`, `ObjectManifest`, `ManifestMac`, and `StoreServiceManifestTrustTest`.
- Inventoried `src/Teleframe/Store/`, `src/Teleframe/Store/Index/`, `tests/Store/`, and `tests/Laravel/Store/`.
- Confirmed target sizes: `ChunkPlanner.php` 162 lines, `ObjectManifest.php` 346 lines, `ManifestMac.php` 155 lines, `StoreIndexContract.php` 62 lines, and `StoreService.php` 1778 lines.
- Began source reading of `src/Teleframe/Store/ChunkPlanner.php`; confirmed documented caps: `FREE_CAP = 2097152000`, `PREMIUM_CAP = 4194304000`, default `FREE_CAP`, and premium opt-in via `TELEFRAME_TSTORE_PREMIUM=1` or `premium: true`.
- Confirmed documented chunk layout: full chunks are exactly the account cap except the final short chunk, and uploads use `saveBigFilePart` plus `inputFileBig`.

### Active
- Manually trace chunk planning, manifest serialization/verification, index persistence, and restore-trust logic against source.
- Review focused Store tests for missing boundary, overflow, corruption, and amplification cases.

### Blocked
- (none)

## Next Move
1. Finish reading and tracing `src/Teleframe/Store/ChunkPlanner.php`, then inspect `src/Teleframe/Store/ObjectManifest.php` and `src/Teleframe/Store/ManifestMac.php` for chunk-count, offset, hash, MAC, and `restorable` guarantees.
2. Inspect `tests/Store/StoreServiceManifestTrustTest.php` and adjacent tests; if source evidence warrants it, run one focused PHPUnit file.

## Relevant Files
- `src/Teleframe/Store/ChunkPlanner.php`: chunk boundaries, sizing, offsets, caps, and upload mode.
- `src/Teleframe/Store/ObjectManifest.php`: manifest metadata and chunk accounting.
- `src/Teleframe/Store/ManifestMac.php`: manifest integrity and authenticity verification.
- `src/Teleframe/Store/StoreService.php`: manifest trust, restore, and store orchestration.
- `src/Teleframe/Store/Index/StoreIndexContract.php`: index trust and persistence boundary.
- `src/Teleframe/Store/Index/EloquentStoreIndex.php`: persistent index behavior.
- `src/Teleframe/Store/Index/MemoryStoreIndex.php`: in-memory index behavior and amplification risk.
- `tests/Store/StoreServiceManifestTrustTest.php`: focused manifest trust and restorability tests.
- `tests/Store/ChunkArithmeticTest.php`: chunk arithmetic and boundary coverage.
- `tests/Store/ManifestTrustTest.php`: manifest integrity coverage.
- `tests/Store/ObjectManifestTest.php`: object manifest coverage.
- `tests/Store/ReferencePolicyTest.php`: reference validation and trust policy coverage.
- `tests/Laravel/Store/EloquentStoreIndexTest.php`: persistent index behavior.
- `docs/superpowers/specs/2026-09-20-telegram-store-design.md`: chunking and key-semantics requirements.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
