You are doing READ-ONLY evidence verification in the PHP repo /home/me/Documents/projects/teleframe (branch main, worktree is shared — do NOT modify ANY file, do NOT run git write commands, do NOT commit).

GOAL: re-derive, from the CODE ONLY, the honest completion score and the CURRENT remaining blocker for "Version One" capability **V1.2 — Telegram as permanent backup storage**. The owner's words are in docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-47 (READ IT YOURSELF first) and are roughly: s3 (external tier, PARTIAL — the owner's own word), chunks of 2097152000 bytes (1.953125 GiB) by default / 4194304000 bytes (3.90625 GiB) with `premium: true` and NEVER 4 GiB, password-protected, metadata as the message context, channel/group targets.

The goals index currently records V1.2 = **84/100** with the blocker: "The s3/external tier is partial, and that is the owner's own word in the goal text, so it is not a deduction against the goal — the deduction is that a *cold* copy still depends on the local index and the local file until the reclamation policy is switched (`ReferencePolicy`, Cycle 16, `retain-local` is the default, so the default posture does not yet free anything)." Blocker type recorded: WORDING. NOTE: the audit says this blocker was WRONG — `ReferencePolicy`'s own docblock itself claimed a wiring gap that commit ab1961bc then CLOSED. So the recorded blocker may describe a codebase that no longer exists.

YOU MUST VERIFY EACH CLAIM AGAINST THE CODE, with file:line:

1. Read `ReferencePolicy` (find it under src/Teleframe/Store/ presumably). What EXACTLY does its docblock claim is unwired? Is that claim still true? What config key drives it now, and is that key read by the provider? Commit ab1961bc added `tests/Config/ReferencePolicyConfigWiringTest.php` — read that test and read the production code it covers; does the wiring actually exist, or does the test only assert a config key is present?
2. What is the DEFAULT posture? Is `retain-local` still the default? file:line for the default. Then state the honest cost of that default in one sentence: what does it mean for disk/duplication that a default install does not free the local copy?
3. Is a *cold* copy actually reachable now — i.e. can an operator switch the policy and get a store where the local file is reclaimable? Trace: config key -> policy resolution -> the reclaim path. file:line each hop. If it is reachable, the old blocker is stale.
4. Commit cab000e9 fixed a backup wire bug: "the backup `file_total_parts` wire bug — every backup over 10 MB threw, on a key the schema does not declare." Verify: was this a SILENT wire defect (encoder dropping an undeclared key without complaint)? Read the fix, find the encoder, and state exactly why the schema does not declare the key and what the encoder did with it. file:line.
5. Commit 442be577 "two store-channel wire bugs". Read that commit. What were the two bugs, were they loud or silent, and are they fixed? file:line. Also: does the store CHANNEL upload path now use the real service methods (see commit c536d77b "a worker tick now reaches the real service method the command reaches")?
6. Commit eb623778 "reclaim's five fail-opens (four closed, TOCTOU narrowed)". Read it. What is the RESIDUAL TOCTOU? Is it closed or only narrowed? Quote the code/comment that says so, with file:line. This limit must be recorded honestly in the rewrite.
7. Verify each V1.2 sub-claim individually with file:line: s3/external tier; default 2097152000 chunk; premium 4194304000; never 4 GiB (find the guard); password protection; metadata as message context; channel/group targets.
8. Read `docs/verbatim-goals.md` lines 1332-1460 and report the CURRENT recorded V1.2 score and blocker verbatim-quoted.

HARD RULES: do not edit files. Every bash command wrapped in `timeout -k 5 <secs>`. Never run the full `vendor/bin/phpunit` or `composer verify`. Short focused suites only, e.g. `timeout -k 5 120 vendor/bin/phpunit tests/Config/ReferencePolicyConfigWiringTest.php`.

RETURN: a compact report with (a) the V1.2 sub-claims each VERIFIED / PARTIAL / ABSENT with file:line; (b) whether the recorded blocker is STALE (code no longer matches it) and the file:line that proves it; (c) your proposed score out of 100 and whether it RISES, STAYS or FALLS from 84, with reasoning; (d) the current blocker in one honest sentence plus honest type (CODE / WORDING / DECISION), including the residual TOCTOU as a stated limit; (e) anything unverified. No file edits.

I'll start by reading the owner's words and then verifying each claim against the code.

Now let me locate the key files and read the relevant commits.

The docblock at lines 40-60 now claims the wiring EXISTS. Let me check what it used to claim, and verify the production wiring.

The wiring exists. Let me read the production code the test covers.

Wiring confirmed. Now let me trace the reclaim path end-to-end.

Now let me read the recorded goals index entry and the key commits.

Now let me verify the encoder behavior and the remaining sub-claims.

There IS an S3 gateway. Let me read it plus the password/metadata/targets claims.

Now let me verify the "metadata as message context" claim and run the focused tests.

All verification complete. No files were modified (the one dirty file, `AGENTS.md`, was already dirty in the shared worktree before I started — I only ran read/grep/`git show`/`git log`/focused phpunit).

---

# V1.2 — "Telegram as permanent backup storage" re-derivation from code

## (a) Sub-claims, each verified against the code

| Sub-claim | Verdict | file:line |
|---|---|---|
| s3 / external tier | **PARTIAL** | `src/Laravel/Store/S3GatewayContract.php:19-31` (get/put/delete/list — real, 4 methods); `src/Laravel/Store/AwsSdkS3Gateway.php:18,40,56,65,73` (real AWS SDK impl, 113 lines). But it is wired **only as the TStore hot cache**, not as a backup destination: `src/Laravel/Providers/TeleframeServiceProvider.php:628-635` (`MinioHotCache` behind `teleframe.tstore.cache === 'minio'`), `:639-648` (S3 binding, endpoint/bucket **hardcoded** to `127.0.0.1:9010` / `teleframe-tstore`, only key+secret from env). Declared non-goal in the spec: `docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md:213-215` — *"the FTP/rsync side of the verbatim umbrella … TStore's S3 role is the hot cache"*; restated `docs/superpowers/plans/2026-09-24-backup-store-remainder-design.md:407`. **No ftp, no rsync anywhere in `src/`.** |
| default chunk 2097152000 | **VERIFIED** | `src/Teleframe/Store/ChunkPlanner.php:53` (`FREE_CAP = 524288 * 4000`), `:70` (`$cap = $premium ? PREMIUM_CAP : FREE_CAP`), `:64` (`$premium = false` default). Config default false: `src/Laravel/config/teleframe.php:517`. Provider hands it through: `TeleframeServiceProvider.php:761`. Consumed at `StoreService.php:1324`. |
| premium 4194304000 | **VERIFIED** | `ChunkPlanner.php:51,55` (`PREMIUM_MAX_PARTS = 8000`), `:70`. Test pins the exact byte value: `tests/Store/ChunkArithmeticTest.php:38-44`. |
| **never 4 GiB** (the guard) | **VERIFIED** | The cap *is* the guard: `ChunkPlanner.php:103-108` — `planParts()` throws `InvalidArgumentException` if `chunkSize > PREMIUM_CAP`, "split first via planChunks". Second guard on the backup path: `src/Teleframe/Backup/BackupRunner.php:259-263` — `setConfig` refuses a chunk_size over `ChunkPlanner::PREMIUM_CAP` with the message naming "4 GiB, 512 KiB parts * %d". Prose guard test: `ChunkArithmeticTest.php:35,43-44` assert `assertNotSame(2 * 1024**3, FREE_CAP)` and `assertNotSame(4 * 1024**3, PREMIUM_CAP)`. |
| password protection | **VERIFIED** | `StoreService.php:145-146` (sealed mode **requires** a passphrase: `'sealed objects require a passphrase'`); `:148` + `:1565-1585` `assertTargetSealPolicy()` refuses a raw put to any peer target that `requiresSeal()`. `src/Teleframe/Store/Backup/PeerTarget.php:57` (sealed is the **default** mode), `:113-122` (`requiresSeal()` true for group targets or sealed mode — *"sealed is REQUIRED on member/public targets — 'put pass on whatever you send there'"*). Crypto: `src/Teleframe/Store/StreamSealer.php:16-18,54` (XChaCha20-Poly1305 secretstream, one per chunk-document) + `src/Teleframe/Store/ManifestMac.php:12` (keyed BLAKE2b `mac` on the metadata message). Seal policy re-checked on the queued path too: `StoreService.php:197`. |
| metadata as message context | **VERIFIED** | `src/Teleframe/Store/MetadataMessage.php:38` (`MARKER = 'TFSTORE1:'`), `:44-56` `render()` — the message is `TFSTORE1: <name>` + a fenced `json` block of the `ObjectManifest`; written at `StoreService.php:1346` (`$channel->putMessage(MetadataMessage::render($manifest))`); located by `StoreService.php:361,1651`. Manifest body: `src/Teleframe/Store/ObjectManifest.php:285-303` (`toArray()`). |
| channel/group targets | **VERIFIED** | `src/Teleframe/Store/Backup/PeerTarget.php:57-58,99-108` (row → `inputPeer()`, `toRow()` emits only `has_passphrase`, never the secret); `src/Teleframe/Store/Backup/PeerTargetRegistry.php:40-42,63-90` (`fromConfig()`, `targets()` **throws `BackupException` on the first bad row** — loud, never silently dropped). Membership seam: `src/Teleframe/Store/Backup/PeerMembership.php:51-54,97-115` (`ensureMember()` → `channels.inviteToChannel`, `joinPublic()`, `hasPostRights()`). Composed at the put site with a null scope that throws at first use, not at construction: `src/Laravel/Providers/TeleframeServiceProvider.php:580-606`. Config rows: `src/Laravel/config/store-backup.php:114-140` (`peer_id`/`access_hash`/`peer_type`). |

---

## 1. `ReferencePolicy` docblock vs. reality

**What the docblock claimed (before `5fc8f093`):** the Laravel provider *"is outside `src/Teleframe/` and is therefore the remaining wiring gap"*. Diff `5fc8f093` replaces that with *"WHICH IS WIRED: `ab1961bc` reads `teleframe.tstore.reference_policy` / `TELEFRAME_REFERENCE_POLICY` in the Laravel provider and hands it to `StoreService`'s constructor"*. **The old claim was false and is now corrected in-tree** — `src/Teleframe/Store/ReferencePolicy.php:50-57`.

**Config key:** `teleframe.tstore.reference_policy` / `TELEFRAME_REFERENCE_POLICY` — declared at `src/Laravel/config/teleframe.php:628`, documented at `:595-627`.

**Is it read by the provider?** Yes, with the value reaching the ctor:
- `src/Laravel/Providers/TeleframeServiceProvider.php:747-749` — `ReferencePolicy::fromString($config->get('teleframe.tstore.reference_policy'))`
- `src/Laravel/Providers/TeleframeServiceProvider.php:762` — `referencePolicy: $referencePolicy`
- `src/Teleframe/Store/StoreService.php:99` — `$this->referencePolicy = $referencePolicy ?? ReferencePolicy::retainLocal();`

**Does the test only assert the key is present?** No — `tests/Config/ReferencePolicyConfigWiringTest.php` has two distinct layers. `:74-84` asserts the key is *declared* (ConfigKeyRegistry). `:100-113` sets the config, **forgets the singleton** (`:69-72`), re-resolves the real `StoreService` off `TstoreCommand::SERVICE_KEY`, and asserts `referencePolicy()->mode() === 'cold-remote-authoritative'` — i.e. it exercises the real provider closure, the real `fromString()`, and the real ctor. `:115-126` does the same for `drop-local-after-index`; `:164-175` pins the loud `InvalidArgumentException` on a typo; `:177-190` pins blank → safe default.

Ran it: `timeout -k 5 180 vendor/bin/phpunit tests/Config/ReferencePolicyConfigWiringTest.php` → **OK (7 tests, 15 assertions)**. **The wiring genuinely exists.**

---

## 2. Default posture — `retain-local` is still the default

Three independent defaults, all inert:
- `src/Laravel/config/teleframe.php:628` — `env('TELEFRAME_REFERENCE_POLICY', ReferencePolicy::RETAIN_LOCAL)`
- `src/Teleframe/Store/ReferencePolicy.php:161-163` — unset/blank → `return self::retainLocal();`
- `src/Teleframe/Store/StoreService.php:99` — ctor default `?? ReferencePolicy::retainLocal()`
- Enforced at the decision point: `StoreService.php:670-675` — `if (! $policy->reclaims()) return new ReclaimOutcome(RETAINED, REASON_POLICY_RETAINS);` — and `ReferencePolicy.php:194-198` — `reclaims()` is false for `retain-local`.

**Honest cost in one sentence:** a default install never frees a single local byte, so every byte written to the store is duplicated for the life of the host disk — the owner's stated goal ("we delete something in main laravel storage but its hash in telegram is still in database") does not hold out of the box, and disk usage grows at 2× the stored set for as long as the default stands.

---

## 3. Is a cold copy reachable? **YES — every hop traced**

| Hop | file:line |
|---|---|
| Config key declared | `src/Laravel/config/teleframe.php:628` |
| Provider reads it | `src/Laravel/Providers/TeleframeServiceProvider.php:747-749` |
| Handed to ctor | `src/Laravel/Providers/TeleframeServiceProvider.php:762` |
| Stored on the service | `src/Teleframe/Store/StoreService.php:99` |
| Read by the reclaim path | `src/Teleframe/Store/StoreService.php:662` (`$policy ??= $this->referencePolicy;`) |
| Posture gate | `StoreService.php:670-675` + `ReferencePolicy.php:194-198` |
| **Local index bypassed under cold** | `StoreService.php:724-729` — `if ($policy->trustsRemote() && $row === null) { $live = $this->tier->durableMediaFor(…); $row = $live['row']; }` |
| **Remote is the proof, not the cache** | `StoreService.php:780-814` — re-asks the tier on *this* call, refuses `remote-document-gone` (`:788-791`) and `reference-drift` (`:806-809`); cache written back at `:813` and read by no proof |
| Bytes bound to the document | `StoreService.php:829-864` — `$expected = $contentHash ?? $declared ?? $asserted`; `no-content-proof` (`:836-839`); `hashLocalFile()` vs `hash_equals` (`:859-864`) |
| Second local re-hash before the deleter | `StoreService.php:880-886` — `content-changed-before-delete` |
| Deleter invoked | `StoreService.php:892` — `$unlink($disk, $path, $expected)` |
| Operator surface | `src/Laravel/Facades/TStore.php:32` — `@method static ReclaimOutcome reclaimLocal(...)` |

`tests/Store/ColdCopyConfigWiringTest.php:540-545` proves the reclaim-then-republish round trip; `tests/Store/ColdCopyReclaimTest.php:202,222` proves the "**no local media row**" precondition. Ran: `tests/Store/ColdCopyConfigWiringTest.php` + `tests/Store/ReferencePolicyTest.php` → **OK (17 tests, 84 assertions)**. `tests/Store/ReclaimDurabilityAttackTest.php` → **OK (22 tests, 118 assertions)**.

**⇒ The recorded blocker is STALE.** The specific thing it named — *"a cold copy still depends on the local index and the local file"* — is now false: under `cold-remote-authoritative` a missing local row is explicitly a cache miss, not evidence of absence (`StoreService.php:724-729`; `ReferencePolicy.php:200-213`), and the local file is *hashed and compared* against a fresh remote download (`:851-864`).

---

## 4. `cab000e9` — was the `file_total_parts` defect silent?

**Not silent — but the *drop* was, and that distinction is the point.**

- **Why the schema does not declare it:** `upload.saveBigFilePart#de7b673d` declares `file_id:long file_part:int file_total_parts:int bytes:string`. The caller sent `total_parts`, which is **not a field of that constructor at all**. Four independent sources agree: `src/Schema/schema/sources/api.tl:2758`, `api_full.tl:2699`, `src/Core/MTProto/TL/TLRegistry.php:135`, `src/Schema/schema/methods-mtproto.json:33140`.
- **What the encoder did with it — exactly:** `src/Core/MTProto/TL/TLEncoder.php:30` iterates **`TLRegistry::signatureOf($constructor)->fields`**, i.e. the *declared* fields, and at `:48` does `if (! array_key_exists($fieldName, $args))` → `throw new RuntimeException("TLEncoder: missing field '{$fieldName}' for {$constructor}")` (`:49`). So `total_parts` is **silently dropped** — never read, no complaint — and the *declared* field is then absent, which **throws**. Net: **loud failure, silent cause.**
- **Blast radius:** every backup > 10 MB died on part 0; < 10 MB took the `upload.saveFilePart` branch (no part-count field) and was fine. That is the case the feature exists for.
- **Fixed:** `src/Teleframe/Backup/TelegramVault.php:602-612` (comment + `$params['file_total_parts'] = $totalParts;` at `:612`).
- **Falsified, not asserted:** `tests/Backup/TelegramVaultUploadKeyTest.php` last two tests feed the OLD key to the real encoder and require the real throw, then the new key and require a clean round-trip. Ran alongside the store-channel suite: **OK (15 tests, 401 assertions)**.

---

## 5. `442be577` — the store channel's two wire bugs

**W1 — `sendReference` sent the wrong shape.** `TelegramStoreChannel.php:451-455` sent `document` + `force_file`; `inputMediaDocument#a8763ab5` declares only `id:InputDocument` (non-flag, position 2). **LOUD** (`TLEncoder: missing field 'id' for inputMediaDocument`). Cause: copy-paste from the adjacent `sendDocument` (`:359` `'force_file' => true` is `inputMediaUploadedDocument` flags.4 — *correct there*).
**The second half was SILENT and is the important one:** the value was an `inputDocumentFileLocation` (an `InputFileLocation` belonging to `upload.getFile`), not an `inputDocument`. A rename-only fix **encodes cleanly** and would still be server-rejected, because the encoder dispatches on `_` and never type-checks a bare union. Fixed at `src/Teleframe/Store/TelegramStoreChannel.php:480-489` (`'id' => ['_' => 'inputDocument', …]`).

**W2 — `uploadPart` sent `total_parts`.** Same class as `cab000e9`, on `putChunk` — the store channel's fundamental operation, so it threw on **every** chunk. **LOUD.** Fixed at `src/Teleframe/Store/TelegramStoreChannel.php:330-347` (`'file_total_parts' => $totalParts;` at `:347`).

**Both fixed, and proved twice.** `tests/Store/TelegramStoreChannelWireKeyTest.php` (696 lines, 9 tests) — test 7 feeds the old `total_parts`, test 8 the old `document`/`force_file`, test 9 proves **the rename-only fix encodes and is still wrong**. Ran with the vault suite: **OK (15 tests, 401 assertions)**.

**Does the store channel upload path use the real service methods?** Yes, and precisely: the worker's store-maintenance tick resolves the **same container key the command resolves** — `src/Teleframe/Store/Schedules/Worker/StoreSyncActivity.php:110` (`SERVICE_SEAM = 'teleclient.tstore.service'`) ≡ `src/Laravel/Console/TstoreCommand.php:57` (`SERVICE_KEY = 'teleclient.tstore.service'`) — and calls the **real** `StoreService::syncRegistry()` at `StoreSyncActivity.php:180` (real method at `StoreService.php:380`). Likewise `StoreService::prune()` (`:1034`) for the hot-cache-prune tick. The channel's own upload path is production code, not a double: the wire-key test drives the **real** `TelegramStoreChannel::scopeApi($scope)` map, not a hand-built imitation.

---

## 6. `eb623778` — the residual TOCTOU is **NARROWED, NOT CLOSED**

Three parts, and the code says so itself:

- **LOCAL swap before the deleter: CLOSED.** `src/Teleframe/Store/StoreService.php:559-564` — *"This method hashes `$path` AFTER the (slow) remote consult and again immediately before the deleter"*; enforcement at `:880-886`.
- **LOCAL swap INSIDE the deleter: NOT CLOSED, and not closeable here.** `src/Teleframe/Store/StoreService.php:565-572` — *"LOCAL swap, INSIDE the deleter: **NOT CLOSED**, and not closeable here. The deleter is the last call this method makes, so no check placed before it can observe what the deleter itself does."* Mitigated only by an **opt-in, unenforced** third argument: `:888-892` — *"The third argument is additive … a deleter that re-verify closes the last hop."* Param contract at `:638-644`: *"a deleter that declares it **SHOULD** re-hash `$path`."*
  **Proof it is still open:** `tests/Store/ReclaimDurabilityAttackTest.php:896-918` — a two-arg deleter that swaps the file mid-call still yields `assertTrue($outcome->freedBytes())` and the unrelated bytes die, with the assertion message *"the store cannot see this, by design"*. The closing test (`:930+`) only closes it when the **deleter** adopts the contract.
- **REMOTE swap: not re-checked, and a LIVENESS limit, not a data-loss one.** `StoreService.php:573-581` — *"It cannot make the wrong file pass — the bytes compared are the local ones, and a substituted document holding different bytes would have failed clause (d) — so this is a LIVENESS limit … not a data-loss one."*

**And no deleter in the package adopts the contract.** `grep -rn "reclaim" src/Laravel/Console/` → **zero hits**. Reclaim is reachable **only** via the facade (`TStore.php:32`) or a direct `StoreService` call — no command, no loop, no queue driver. This also makes `ReferencePolicy.php:44-48` and `config/teleframe.php:618` themselves overclaim ("reachable from a facade, a scheduled command and a reclaim loop" — the latter two do not exist; `StorePruneActivity` reclaims *hot-cache* bytes, a different thing). That overclaim makes the default **more** conservative than stated, so it does not inflate the capability.

**One more unfixed limit, self-documented:** `StoreService.php:596-610` — a cold reclaim buffers the whole remote document to hash it, so reclaiming a 2 GB file transiently holds 2 GB of RAM, with **no size ceiling**, and `:612-618` — a dry run is now the *most* expensive branch, not the cheapest.

---

## 8. Currently recorded V1.2 score and blocker — verbatim

`docs/verbatim-goals.md:1346` (table row):

> `| V1.2 | **Telegram as permanent backup storage** — s3 (external tier, partial), chunks of 2097152000 bytes (1.953125 GiB) by default / 4194304000 bytes (3.90625 GiB) with `premium: true` (never 4 GiB), password-protected, metadata as the message context, channel/group targets | `:38-47` | **84 / 100** | scored |`

`docs/verbatim-goals.md:1376` (scoring-pass row):

> `| V1.2 | **84** | The s3/external tier is **partial**, and that is the owner's own word in the goal text, so it is not a deduction against the goal — the deduction is that a *cold* copy still depends on the local index and the local file until the reclamation policy is switched (`ReferencePolicy`, Cycle 16, `retain-local` is the default, so the default posture does not yet free anything). Channel/group targets are now supported, which is what moved this off its earlier reading. | **WORDING** (code is fine; the s3 partial is declared in the goal itself) |`

There is also a later, non-scoring mention at `docs/verbatim-goals.md:1749-1751`: *"`f5628079` — V1.2 closed: a cold copy is actually cold under the named `cold-remote-authoritative` posture, with `retain-local` kept as the shipped default on purpose and V1.2's honest cost stated rather than hidden."* — which already contradicts the 84's stated deduction.

---

## (b) Is the recorded blocker STALE?

**YES — the substantive half is STALE; the residual is true but is a different, smaller claim.**

**Proof:** the blocker asserts *"a **cold** copy still depends on the local index and the local file"*. Under `cold-remote-authoritative` the local index is explicitly demoted to a rebuildable cache and the local file is *read and hashed* against a fresh remote download before it may be freed:

- `src/Teleframe/Store/StoreService.php:724-729` — cold posture resolves the row **from the remote** when no local row exists; the local index is never a precondition.
- `src/Teleframe/Store/StoreService.php:780-814` — the remote is re-asked **on this call**; the cached row is written back "as a performance fact, read by no proof" (`:813`).
- `src/Teleframe/Store/StoreService.php:851-864` — the local bytes are hashed and `hash_equals`-compared to the document Telegram actually holds.
- And the wiring that makes the posture operator-selectable **exists**: `TeleframeServiceProvider.php:747-749,762` + `config/teleframe.php:628`, pinned by `tests/Config/ReferencePolicyConfigWiringTest.php:100-113` (7 tests green).

The remaining true fragment — *"`retain-local` is the default, so the default posture does not yet free anything"* — is a **deliberate, documented ruling** (`ReferencePolicy.php:40-60`, `config/teleframe.php:616-622`), and it is the only part that should survive the rewrite.

---

## (c) Proposed score: **87 / 100 — RISES from 84**

Reasoning, stated so you can disagree with the arithmetic:

- **Removed deduction (was the bulk of the 16-point gap):** the blocker named a codebase that no longer exists. The cold-copy claim is closed and reachable from config. That is worth back.
- **Not deducted, per the index's own ruling:** the s3 external tier is the owner's own word (`verbatim:39-40` — *"the s3 is good"*) and the spec deliberately re-scoped it to a non-goal (`:213-215`). Keeping the index's stance: not a deduction.
- **Still deducted — the default is inert (~6 pts):** real, but now honestly a *decision*, not a defect. Recorded as such.
- **Still deducted — reclaim has no shipped deleter and no command/loop (~6 pts, a CODE gap the old blocker did not name):** `grep -rn "reclaim" src/Laravel/Console/` returns **zero**. An operator who sets `TELEFRAME_REFERENCE_POLICY=cold-remote-authoritative` gets a store where the local file *is* reclaimable, but must still write the `$unlink` callable themselves — and the last-TOCTOU protection lives *inside* that callable they have not written. This is a new, smaller, and **more actionable** blocker than the one it replaces.
- **Stated limit, lightly deducted (~3 pts):** residual TOCTOU inside the deleter is open and unenforced; plus the unbounded-RAM remote hash (`StoreService.php:596-610`).

A jump to 90+ would be dishonest: the capability is real and proven, but no shipped code path performs the free, so the owner's words still do not hold out of the box.

---

## (d) Current blocker — one honest sentence, with type

> **The cold-copy half is real, proven and operator-selectable from `teleframe.tstore.reference_policy`, but the package ships no `teleframe:reclaim` command, no reclaim loop and no `$unlink` deleter that adopts the verified-hash contract, so out of the box nothing is ever freed (the documented `retain-local` default) and the last TOCTOU hop — a swap made *inside* the deleter, `StoreService.php:565-572`, narrowed but **not closed**, closed only if a deleter re-verifies the hash the store hands it as a third argument (`:888-892`), an opt-in nothing enforces — remains open.**

**Honest type: CODE** (a small, concrete gap: no shipped deleter / no reclaim entry point) **layered over a DECISION** (the inert default, `ReferencePolicy.php:40-60`, deliberately ruled) — and **not WORDING**, because the currently recorded WORDING classification rests on a claim the code no longer supports.

**Residual TOCTOU to be recorded verbatim in the rewrite:** *"A swap made inside the deleter is not observable by the store — the deleter is the last call `reclaimLocal()` makes. The store narrows the window by re-hashing immediately before the call and hands the verified sha256 to the deleter as a third argument, but nothing in this package adopts that contract, so the hop is open by default. Proven open, not asserted: `tests/Store/ReclaimDurabilityAttackTest.php:896-918` shows a two-argument deleter that swaps the file mid-call still frees the unrelated bytes, with `freedBytes()` true."*

---

## (e) Unverified / out of scope

1. **No live Telegram run.** Every fixture is spec-derived. Confirms the repo's standing limit (`verbatim-goals.md:1756-1762`) — nothing I ran proves a corrected backup or a cold reclaim lands against real Telegram.
2. **No full suite / `composer verify` run** — per instructions. Focused suites only: `ReferencePolicyConfigWiringTest` (7/15), `ReclaimDurabilityAttackTest` (22/118), `ColdCopyConfigWiringTest` + `ReferencePolicyTest` (17/84), `TelegramStoreChannelWireKeyTest` + `TelegramVaultUploadKeyTest` (15/401). **All green.**
3. **ftp / rsync: confirmed ABSENT from `src/`** by grep, but I did not read every one of the 700+ `src/` files individually — the spec non-goal at `:213-215` corroborates the grep.
4. **`S3GatewayContract::list()` at `:31` has no test coverage I located**, and the gateway's endpoint/region/bucket are hardcoded (`TeleframeServiceProvider.php:640-643`) with no config key — I did not confirm whether that is deliberate or an oversight.
5. **`MediaReference::fromIndexRow` latent trap** — reported-not-fixed in `442be577`; I did not independently re-verify the `tf_store_media.media_type` free-form claim.
6. **The worktree was already dirty**: `git status --short` shows `M AGENTS.md` before I ran anything. I did not touch it, and I did not stage or commit anything.
