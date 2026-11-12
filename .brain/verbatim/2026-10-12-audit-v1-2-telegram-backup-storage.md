You are a READ-ONLY audit lane in the PHP/Laravel package repo at /home/me/Documents/projects/teleframe (teleframe: an MTProto/Telegram mirror library for Laravel). This is a re-scoring audit of ONE Version-One capability against the CURRENT code. Do NOT modify, create, or delete ANY file. Do NOT git add/commit/push/stash/checkout. Instrument ONLY in /tmp.

## Context
The operator's Version One = SIX capabilities (V1.1-V1.6), recorded in `.brain/verbatim-goals.md` around line 1332-1450. The last scoring was 2026-09-27. Since then 386 commits landed, so the scores are STALE. Your job: determine V1.2's CURRENT honest score.

## Your capability: V1.2 — Telegram as permanent backup storage
Operator's words (from `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-47`): "converts telegram into a permanent backup storage with ftp or rsync or s3 api the s3 is good and it should treat telegram as a backup storage".
Ledger claim (scored 84 -> 88 on 2026-09-27, Cycle 25):
- A cold copy depending on local index/file was "FALSE as stated": `f5628079` made the read path resolve from the remote tier (`PROOF_REMOTE_DOCUMENT`), `ab1961bc` made the posture selectable from `teleframe.tstore.reference_policy`.
- An attack pass found the durability proof was REFERENCE-shaped not CONTENT-shaped: `content_sha256` was written null and never read, so the proof was "document 777 is addressable" not "these bytes are document 777". Five cases failed OPEN — and a fail-open here DELETES A HOST'S DATA. `eb623778` closed four (different hash, stale cache, attacker-authored row, caller-supplied row) and NARROWED the fifth.
- Residual: `retain-local` remains the shipped default deliberately (flipping would unlink a stranger's disk on install). TOCTOU inside an injected deleter is NARROWED not closed (deleter is last call, guard is a third argument nothing enforces). `fetchDocument()` buffers the whole remote object, so a 2 GB reclaim transiently holds 2 GB. `REASON_CONTENT_CHANGED` is labelled untested.
- Chunking: chunks of 2097152000 bytes (1.953125 GiB) default / 4194304000 (3.90625 GiB) with `premium: true`, never 4 GiB. Password-protected. Metadata as the message context. Channel/group targets.

Relevant code: `src/Teleframe/Backup/` (TelegramVault, VaultInterface, InMemoryVault, Pruner, and any Restorer/Verifier), `src/Teleframe/Store/` (MediaReference, MediaType, ChunkPlanner, ReferencePolicy), `src/Laravel/Console/BackupCommand.php`, `src/Laravel/Store/S3DurableVault.php`, config `teleframe.tstore.*`.

## What to do
1. VERIFY each ledger claim above against CURRENT code (read the files; do not trust the ledger). For each state VERIFIED-STILL-CLOSED / REGRESSED / CHANGED with file:line evidence.
2. HUNT for NEW defects, in particular:
   - Is `content_sha256` ACTUALLY written and READ now on every fetch/restore path? Trace both ends. A proof written but never read is the exact defect that was supposedly closed.
   - Are there ANY remaining fail-OPEN cases in the restore/verify path? (fail-open here = data loss). Name each and whether it is closed, narrowed, or open.
   - Prune/retain: can a prune destroy a generation that is still the only copy, or silently drop older generations? Is the lock TTL correct for a long prune run?
   - Chunk sizing: is the 4 GiB / premium boundary enforced exactly (never exceed Telegram's 2 GB / 4 GB limits)? Is the reassembly path correct for a multi-chunk object?
   - Encryption/password: is a wrong password a LOUD failure or a silent wrong-decrypt? Is the metadata/context stored such that a restore is verifiable?
   - Reachability: is every backup class actually wired from a shipped install (config binding / service provider), or defined-but-unreachable?
3. For each defect: severity (data-loss / silent-wrong / unreachable / cosmetic), file:line, the falsifiable claim, and the MINIMAL concrete change that closes it.
4. Score V1.2 CURRENTLY 0-100 with reasoning. If lower than 88, say so and why.

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*`.
- Never hand-edit generated artifacts (`src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`).
- A claim you did not verify by reading code is NOT a finding. Distinguish VERIFIED from UNVERIFIED.
- Do NOT run the full test suite (~75 min). Narrow targeted tests only, always `timeout -k 5 <secs>`.
- Session strings are credentials — never commit .env, tests never need real credentials.

## Return
(1) Table: each ledger claim -> VERIFIED/REGRESSED/CHANGED + evidence; (2) each NEW defect with severity + file:line + minimal fix; (3) CURRENT score out of 100 with reasoning; (4) anything UNDETERMINED. Quote real code, never invent a line number.

I'll start by orienting in the repo and reading the ledger claims.

Working tree has uncommitted changes touching exactly the V1.2 files. Let me check the scope before reading.

Graph is stale (doesn't reflect the uncommitted work). Reading actual files — note the working tree has uncommitted changes to exactly the V1.2 files, which is material context.

Key observation already: `getChunk()` (TelegramVault.php:222-235) fetches bytes and returns them without hashing. Let me trace where integrity is actually checked.

`Restorer::restore()` (Restorer.php:57-63) decrypts chunks but never compares `sha256(plaintext)` to the address. Let me confirm across the rest of the surface.

Found a recent full-ledger evidence file. I'll verify independently rather than trust it. Let me read the core Store reclaim logic and ReferencePolicy.

Now the actual reclaim proof body — the fail-open question hinges on lines 680-1000.

Found a likely gap in the restore path. Let me verify carefully — reading Chunker, VaultCrypto, and the command surface.

Critical finding forming. Let me verify no hash check exists anywhere in the restore path, and read the Pruner + command surface.

Confirmed a candidate fail-open. Let me prove it with a targeted test rather than reasoning alone — first read the test double and Pruner.

Confirmed by reading: `Restorer::restore()` (Restorer.php:57-63) decrypts but never compares `sha256(plaintext)` to the content address. `Verifier` does check this (Verifier.php:63,121) — the restore path does not. Let me prove this empirically.

Empirically confirmed: restore returns **silently wrong bytes** while the Verifier catches the same substitution. Now let me check Pruner, wiring, and chunk sizing.

Pruner has no empty-keep-set refusal at the Pruner level (lines 202-225). Let me check the caller and wiring.

Now let me check ChunkPlanner's boundaries and the S3 vault (the operator's "s3 is good" path).

S3 vault's `getChunk` also returns bytes unverified. Let me confirm the restore gap applies there too, and check wiring/reachability.

Wiring confirmed. Let me verify the uncommitted changes and run the targeted backup tests to confirm current state is green.

Backup suite green (177 tests) — so this is not a known-failing area, it's an untested case. Let me confirm the skipped test and check the retain-local default wiring.

Backup suite is fully green. Let me test the second data-loss hypothesis: an empty keep-set mass wipe.

A test explicitly asserts empty-keep-set prunes everything. Let me read its stated reasoning — and check whether the evidence ledger's "refused" claim is accurate.

Let me verify the remaining ledger claims (fetchDocument buffering, REASON_CONTENT_CHANGED) precisely.

Let me confirm the remaining claims: the cold-posture hash source, and reachability of the telegram driver.

One final consolidation check before reporting.

## Audit scope note

Audited against the **current working tree**, which has uncommitted changes to 7 V1.2 files (`TelegramVault`, `InMemoryVault`, `Pruner`, `VaultInterface`, `BackupCommand`, `S3DurableVault`, `TeleframeServiceProvider`). `Restorer.php` is **not** among them, so finding D1 predates and survives that work. Backup suite is green (177 tests, 1 skipped = live smoke), so what follows is not a known-failing area — it is an untested case.

---

## (1) Ledger claims → current state

| # | Ledger claim | State | Evidence |
|---|---|---|---|
| 1 | `f5628079` read path resolves from remote tier (`PROOF_REMOTE_DOCUMENT`) | **VERIFIED-STILL-CLOSED** | `ReferencePolicy.php:86` defines the token; `:224` `durabilityProof()` returns it only under `trustsRemote()`; `StoreService.php:733` and `:789` call `$this->tier->durableMediaFor(...)` on **this call**, not the cache |
| 2 | `ab1961bc` posture selectable from `teleframe.tstore.reference_policy` | **VERIFIED-STILL-CLOSED** | `config/teleframe.php:742` `env('TELEFRAME_REFERENCE_POLICY', ReferencePolicy::RETAIN_LOCAL)`; `TeleframeServiceProvider.php:847` reads it into the `StoreService` ctor. `ReferencePolicy::of()` throws on an unknown value (`:175`) — never a silent fallback |
| 3 | `content_sha256` written **and** read;5 fail-opens closed | **VERIFIED — both ends traced** | **Written:** `TelegramTier.php:209` `hash('sha256',$bytes)` from a fresh download. **Read:** `StoreService.php:828` (caller), `:829` (row), `:850` (remote vs declared), `:857` (remote vs asserted), `:864` (fold), compared against `hashLocalFile` at `:877–890`. Fail-opens all closed: identity `:718`, stale cache `:788`, binding conflict `:830/:857`, no-proof `:865–875`, remote-gone `:790–800` |
| 4 | `retain-local` remains shipped default deliberately | **VERIFIED-STILL-CLOSED** | `config/teleframe.php:742`; reasoning on record at `ReferencePolicy.php:40–60`. `drop-local-after-index` still refuses everything out of the box (documented `:123–130`) — fail-closed, correct |
| 5 | TOCTOU inside injected deleter is **narrowed, not closed** | **VERIFIED — still open as stated** | `StoreService.php:918` `$unlink($disk,$path,$expected)`; third arg accepted, enforced by nothing. Matches the ledger exactly |
| 6 | `fetchDocument()` buffers the whole remote object | **VERIFIED-STILL-OPEN** | `TelegramStoreChannel.php:652–683`: `$bytes .= $part` in a `while(true)`, no ceiling. A 2 GB reclaim transiently holds 2 GB |
| 7 | `REASON_CONTENT_CHANGED` labelled untested | **VERIFIED — still untested** | Defined `ReclaimOutcome.php:86`, sole use `StoreService.php:910`, **zero** references in `tests/` |
| 8 | Chunks 1.953125 GiB default / 3.90625 GiB premium, never 4 GiB | **VERIFIED** | `ChunkPlanner.php:53` `FREE_CAP = 524288*4000 = 2097152000`; `:55` `PREMIUM_CAP = 524288*8000 = 4194304000`. Both < 4 GiB (4294967296). Backup module separately caps at `BackupRunner.php:349` |

---

## (2) New defects

### D1 — Restore performs **no content verification** (silent-wrong; the same defect class the ledger scored as closed, on the adjacent path)

`src/Teleframe/Backup/Restorer.php:57–63`
```php
foreach ($entry['chunks'] as $hash) {
    if (! is_string($hash)) { throw new RuntimeException(...); }
    $parts[] = VaultCrypto::decryptChunk($key, $vault->getChunk($hash));
}
$content = Chunker::reassemble($parts);
```
The plaintext is **never** compared to `$hash`, and the reassembled content is **never** compared to the manifest's declared `size` (`BackupRunner.php:299`). `TelegramVault::getChunk():222–235` and `S3DurableVault::getChunk():174–183` likewise return fetched bytes unverified.

I proved this empirically (`/tmp/opencode/probe/restore-swap-probe.php`) by serving chunk1's legitimate ciphertext at chunk 0's address:
```
=== RESTORE RETURNED NORMALLY ===
expected: AAAAAAAABBBBBBBB
actual  : BBBBBBBBBBBBBBBB
RESULT: *** SILENTLY WRONG BYTES RESTORED — no exception, no warning ***
control — Verifier::verifyWithKey would say: CORRUPT
```
So `Verifier` catches the substitution and **`Restorer` does not** — and `restore` is a separate action, never chained to `verify` (`BackupCommand.php:214` vs `:229`).

Why it is in-scope, not theoretical: this module's stated threat model is a semi-trusted channel (hence AEAD manifests, the generation rollback tripwire, ciphertext addressing). An attacker who can post in the backup channel downloads any existing chunk's ciphertext, re-uploads it under another chunk's document name, and the AEAD decrypts **cleanly** — the bytes are authentic, just not the bytes that were asked for. On a **legacy manifest** (no `wire_chunks`, `TelegramVault.php:224` `?? $hash`) document names *are* the plaintext addresses and are visible to any channel member, making the substitution trivial to construct.

Aggravating: `TelegramVault.php:585` asserts *"a mislabelled document still fails its hash"* — that claim is true in `Verifier` and **false on the restore path**, so a reader auditing this file would be misled.

**Minimal fix** — `Restorer.php:61`:
```php
$plain = VaultCrypto::decryptChunk($key, $vault->getChunk($hash));
if (! hash_equals($hash, hash('sha256', $plain))) {
    throw new RuntimeException("chunk {$hash} does not match its content address");
}
$parts[] = $plain;
```

### D2 — Partial restore left on disk after a failure (silent-partial; incident-time hazard)

`Restorer.php:71` writes each file inside the fetch loop. Paths *are* all validated up-front (`:43–48`, and the traversal test proves no write happens for that case), but a decryption or content failure on file 5 of 10 leaves files 1–4 written. The CLI returns non-zero (`BackupCommand.php:110`) but the target now holds a plausible-looking partial tree, and nothing marks it incomplete.
**Minimal fix:** restore into `$targetDir/.teleframe-staging/`, then rename into place only after the whole set verifies.

### D3 — Pruner takes the runner's lock but never refreshes it (narrow TOCTOU on a destructive path)

`BackupRunner` refreshes from its per-chunk loop (`BackupRunner.php:274–277`, `LOCK_TTL_SECONDS = 21600`, refreshed every 7200 s). `Pruner::pruneReportingLock()` acquires the **same** key (`:195`) and walks + deletes (`:212–225`) with **no refresh call anywhere** in the file. A prune exceeding 6 h loses the exact protection that justifies its deletions, after which a concurrent backup's freshly-uploaded chunks (not in the keep-set — the keep-set is built from published manifests, `:203`) become deletable.
**Minimal fix:** call `BackupRunner::refreshSetLock()` inside the prune loop and abort on `lost`, mirroring `refreshLockOrAbort()`.

### D4 — Pruner has no empty-keep-set refusal (cosmetic/contained)

`Pruner.php:202–225` will delete every chunk-shaped entry when the keep-set is empty; `tests/Backup/PrunerTest.php:97` *asserts* this. At the CLI it is contained by the manifest precondition (`BackupCommand.php:296`) plus the `--force` gate (`:307`), and reaching it needs three consecutive generations of zero-chunk backups. Worth a guard, not a blocker. Note the repo's own `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md:35` claims "empty-keep-set mass wipe (refused, :256-260)" — **that claim is inaccurate**; those lines are docblock text.

---

## (3) Current score: **78 / 100** (down from 88)

The Store cold-copy half genuinely earns its credit — the proof is content-shaped on both ends, all five fail-opens are closed, the remote is re-consulted per call, and `retain-local` remains the safe default. Chunk caps are exact, prune sits behind an explicit `--force` consent gate with a named destruction report, every class is reachable (`TeleframeServiceProvider.php:410–497`), and a wrong passphrase is a **loud** `Decryption failed` (`VaultCrypto.php:157`), not a silent wrong-decrypt.

The deduction is D1. The operator's own bar was that a fail-open in this capability *"DELETES A HOST'S DATA"* — and the restore path fails open in exactly the way that bar names, on the action the whole capability exists to serve. Scoring it 88 would credit the Store path for a fix while the *same* defect class sits unfixed one directory over, on the path an operator trusts most. −6 for D1, −2 for D2, −2 for D3.

## (4) Undetermined

- **Live Telegram behaviour** — `LiveVaultSmokeTest` is skipped (needs `TELECLIENT_LIVE=1` + real session). Real-channel upload/download, the 512 KiB part loop, and `messages.search` lag are unexercised here.
- **Whether any legacy (pre-`wire_chunks`) backup sets exist in the wild** — determines whether D1's trivial attack path is live or only the hardened one.
- **`3f`-class claim in the ledger** that `f5628079`/`ab1961bc`/`eb623778` are the closing commits — I verified the *code state*, not the commit attribution.
