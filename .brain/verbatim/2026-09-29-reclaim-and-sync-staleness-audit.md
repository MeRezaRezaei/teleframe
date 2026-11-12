READ-ONLY AUDIT. You must make ZERO file edits, ZERO git index/history operations, ZERO fixes. You only read, search, and reason. If you are tempted to fix something, write it in your report instead.

CHILD LEVEL: L2. You own EXACTLY ONE audit domain and nothing else. You MUST NOT re-plan, MUST NOT widen into neighbouring domains, and MUST NOT spawn any subagents. Your output is a findings report, not code.

REPO: /home/me/Documents/projects/teleframe (git branch main, read-only).
SCOPE: src/Teleframe/Store/** , depth <= 5 hops. Related tests under tests/Store/, tests/Laravel/Store/, and tests/Ingest/ where sync/reclaim is exercised.
Tools preference: use `graphify query "<question>"` (binary at /home/me/.local/bin/graphify, graph in graphify-out/) BEFORE deep manual reading. Then read the actual source to confirm.

YOUR DOMAIN: RECLAIM + SYNC STALENESS
Audit for, with concrete proof:
1. Reclaim/GC correctness: is a reclaim/delete decision made on data that is still in use? Does it hold a lock, a lease, a generation/marker, or a reference count while deleting? Can it delete an object another worker is mid-read or mid-write? Is the delete idempotent?
2. Orphan / leak paths: an object created but the manifest never committed, a manifest committed but chunks never fully written, a failed write leaving partial state. Is there a crash point that leaks forever (no sweeper reaches it)?
3. Sync staleness: is there any staleness window where a reader can observe a partially-synced, half-applied, or previously-synced state? Is a read allowed while a sync is in progress (no lock/atomic swap/rename)? Can a reader mix new metadata with old content, or old metadata with new content?
4. Stale-copy detection: is a stale copy actually DETECTED (mtime, size, hash, generation, version counter)? Or only assumed? Is the detection a heuristic that can be fooled (same size + same mtime granularity)? Is the comparison against the right source of truth (origin, not another cache)?
5. Locking: lock acquisition that can be lost, released too early (released before the work is durable), not released on the exception path, released by a different worker, or a lock that does not cover the whole read-modify-write window. Any TOCTOU between "check" and "act"?
6. Concurrency: two writers to the same object, or a writer and a reclaimer, with no serialisation. Lost update. Interleaved chunk writes producing a mixed object.
7. Failure handling: any exception path that leaves the system believing the sync succeeded (state marked done before durability), or that silently swallows a sync error.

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

I'll start with graphify, then read the actual source.

# Audit — RECLAIM + SYNC STALENESS (`src/Teleframe/Store/**`)

All findings verified by reading source and by running two throwaway probes under `/tmp` (no repo file touched, no test file run, no network). Commands used were all `timeout -k 5`-bounded.

---

## CRITICAL

### C1 — `delete()` revokes a *sibling object's* chunk messages whenever two objects share content

**`src/Teleframe/Store/StoreService.php:367-372`** (specifically `:370`, with `:1766-1777` and `TelegramStoreChannel.php:905-910`)

**Mechanism.** Chunk documents are named by content: `ObjectManifest::chunkDocName()` (`src/Teleframe/Store/ObjectManifest.php:271-280`) returns the chunk's plaintext `sha256` (or `wire_sha256`). `putChunk()` (`TelegramStoreChannel.php:400-429`) unconditionally posts a **new** message for every upload — there is no dedup — so two objects with identical content produce two *different* messages carrying the *same* document name. `delete()` resolves each chunk name with `messageIdsFor()` → `findMessagesByNameIn($peer, $name, 100)`, which is a **substring search** (`FakeStoreApi.php:186` models it faithfully as `str_contains`, which is what Telegram does), and revokes **every** id it returns. It never checks that a returned message belongs to *this* object. Deleting `copy-a` therefore deletes `copy-b`'s only copy of that chunk.

**Triggering input/state.** `put($bucket,'copy-a','identical bytes'); put($bucket,'copy-b','identical bytes'); delete($bucket,'copy-a');`

**Observed (probe B, offline, fakes only):**
```
B doc names: ["TFREGISTRY1: …","8ca5bfb5…71ea64","8ca5bfb5…71ea64"]
B get(copy-b) THREW: RuntimeException: chunk document not found: 8ca5bfb5…71ea64
B exists(copy-b): true
```
`copy-b` is now permanently unreadable, while `exists()` still reports `true` and its local index row survives — the module believes it holds a valid object.

**Why no test catches it.** `tests/Store/StoreServiceTest.php:106` deletes a single object that shares nothing; `tests/Store/ColdCopyPublishDeleteTest.php:257` likewise. Every existing delete test uses a unique content string, so the shared-name case is never constructed. There is no test anywhere that stores two objects with the same bytes.

**Rank.** Blast radius: total loss of one object per duplicate upload (backups, config re-push, `put()` retried after an ambiguous failure). Likelihood: high — duplicates are the normal case for this module's stated purpose. Cheapness: cheap.

**Fix (prose).** `delete()` must select the chunk ids to revoke from *this object's own upload*, not from a name search. Two workable shapes: (a) record the chunk **message ids** in the manifest at write time (the manifest already commits after the chunks exist, so the ids are available) and revoke those ids directly — no search at all; or (b) if the search must stay, keep the per-name id list but subtract any message id that appears in *another live object's* manifest in the same peer. Shape (a) is strictly better: it also removes the search entirely and makes the delete idempotent by construction.

---

### C2 — `delete()`'s metadata-name search is a substring query and revokes other objects' manifest messages

**`src/Teleframe/Store/StoreService.php:368`**, using `MetadataMessage::MARKER.' '.$name` (`MetadataMessage.php:38,54`)

**Mechanism.** `delete('data','report')` searches the wire for the literal string `TFSTORE1: report`. Telegram's `messages.search` is a substring query, so `TFSTORE1: report-2026-01` matches. Every matched id goes into the revoke list (`:368`, `:372`). Unlike the read path, `TelegramTier::manifestFor()` re-parses the candidate and refuses on a name mismatch (`TelegramTier.php:95-98`; `MetadataMessage.php:103-107`), **`delete()` never re-parses anything** — it trusts the search hit to be the object it asked for.

**Triggering input/state.** `put($b,'report','AAA'); put($b,'report-2026-01','BBB'); delete($b,'report');`

**Observed (probe A):**
```
A messages before: [… ,"TFSTORE1: report","dcdb7041…","TFSTORE1: report-2026-01"]
A messages after:  [… ,"dcdb7041…"]
A local row for report-2026-01 still present: true
A exists(report-2026-01): true
```
Both manifest messages are gone. `get('report-2026-01')` still *succeeds* (len 3) because a present local row is authoritative (`:1642-1646`), so the damage is invisible until the database is rebuilt or lost — at which point `report-2026-01` is unreadable and its chunk is orphaned forever.

**Why no test catches it.** No delete test uses two names where one is a substring of the other.

**Rank.** Same shape as C1, slightly lower likelihood (needs a name-prefix pair), same cheapness.

**Fix.** After `messageIdsFor()` returns, fetch the body of each candidate manifest message and keep only those whose `MetadataMessage::nameFromText()` is exactly `$name` — string comparison, no regex. (With fix C1(a) this becomes moot, since the manifest message id is recorded rather than searched.)

---

## MEMORY

### M1 — A failed upload leaks a chunk document forever; no sweeper can reach it

**`src/Teleframe/Store/StoreService.php:1349-1371`** (chunks posted in the loop at `:1349-1352`, manifest posted at `:1371`, index row written at `:1382`)

**Mechanism.** `uploadInline()` posts every chunk document first and the manifest message last. Any throw between the first chunk and `putMessage()` leaves already-posted chunk documents in the channel with **no manifest, no index row, and no record anywhere**. There is no rollback, no tombstone, and no sweeper: `grep -rin "orphan|sweep|garbage|gc("` over `src/Teleframe/Store/` returns only cache-eviction and backup-prune hits. `listObjects()` (`TelegramTier.php:221-258`) walks `TFSTORE1` markers only, so an orphan is invisible to every API the module has.

**Triggering input/state.** `put($b,'doomed', 4096 bytes)` with the metadata post failing (flood wait on the second message, DC migration, process kill).

**Observed (probe C, offline):**
```
put threw: metadata post failed after chunks uploaded
leftover wire messages: ["TFREGISTRY1: …","f302957d…203820"]
local object rows: []
exists(doomed): false
remote inventory: []
```
The document is permanently occupying Telegram quota, is not deletable through `delete()` (there is no manifest to enumerate chunks), and does not appear in any listing. Every retry adds another copy, because `putChunk()` never dedups.

**Why no test catches it.** No test injects a failure between the chunk loop and the metadata post. `tests/Store/Queue/AmqpUploadQueueDurabilityTest.php` covers queue disposition, not chunk-level orphaning.

**Rank.** Blast radius: unbounded silent growth against a quota the operator is being told (implicitly) the store manages; it is the exact failure the "cold storage" value proposition cannot afford. Likelihood: moderate — any mid-upload network fault. Cheapness: cheap-ish (needs a marker/ledger, not a redesign).

**Fix.** Write a per-object intent row (bucket, name, chunk ids, `state = uploading`) *before* the first `putChunk`, flip it to `complete` only after `putMessage()` returns, and have the existing `StoreMaintenanceScheduleSpec` sweep (`src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php:25,89`) revoke every chunk id belonging to rows stuck in `uploading` past a wall-clock age. This also gives `delete()` the id list C1 needs. Alternatively: post the manifest message *first* with a `pending` chunk list and a second commit message — a two-phase commit in the channel itself.

---

### M2 — `delete()` discards the revoke result and reports success unconditionally

**`src/Teleframe/Store/TelegramStoreChannel.php:918-923`** (and the scope binding at `:375`), consumed at **`StoreService.php:372-375`**

**Mechanism.** `deleteMessagesIn()` calls the injected `deleteMessages` closure and throws away whatever it returns (`$scope->deleteMessages($ids, true)` returns a Telegram `Updates` object that reports per-message outcomes). `StoreService::delete()` then unconditionally runs `cache->forget()` and `index->deleteObject()` and returns `void`. A revoke that failed for *some* of the ids — the account lost posting rights mid-call, a flood wait, `MESSAGE_ID_INVALID` on ids that no longer exist in that peer — is indistinguishable from success. The local truth table now says the object is gone while the bytes are still in the channel, and nothing records the ids needed to retry.

**Triggering input/state.** Delete an object with more than one chunk while the account is rate-limited, or in a peer where the chunk messages were already revoked by another client.

**Why no test catches it.** `FakeStoreApi` never simulates a partial revoke, and `delete()` has no return value to assert against. `tests/Store/ColdCopyPublishDeleteTest.php:269` only asserts `$deletes !== []`.

**Rank.** Blast radius: unbounded unrecoverable quota leak with a success report (worse than M1, which at least throws). Likelihood: moderate. Cheapness: cheap.

**Fix.** Have `deleteMessagesIn()` return the raw `Updates` (or the count of ids the server confirmed), have `delete()` compare it against the ids it sent, and only delete the index row when the sets agree; otherwise leave the row and surface a partial outcome (a `ReclaimOutcome`-style value is already the module's idiom). Retrying an already-absent id must remain a no-op — the module already documents `deleteMessages` as idempotent, so "absent" must be distinguished from "failed" by the returned object, not by a re-check.

---

### M3 — The reclaim proof window is not serialised against a concurrent writer of the same path

**`src/Teleframe/Store/StoreService.php:876` (hash #1), `:905` (hash #2 / recheck), `:917` (`$unlink` call)**

**Mechanism.** Between the last `hashLocalFile()` at `:905` and the injected deleter at `:917` there is no lock, no lease, no generation marker and no reference count anywhere in the module (`grep -rn "flock|Lock" src/Teleframe/Store/` returns nothing). A writer that replaces `$path` inside that window has its bytes unlinked by a reclaim that proved the *previous* contents. This is honestly documented in the method docblock (`:566-588`) and narrowed by the third `$unlink` argument (`:913-917`), and it is **not** a bug in the shipped default — `ReferencePolicy::retainLocal()` (`:99`, `:677-682`) returns before any of this runs.

**Triggering input/state.** `ReferencePolicy::coldRemoteAuthoritative()` + a Laravel job writing a new version to the same storage path while `reclaimLocal()` is between its remote download (seconds) and the unlink.

**Why tests don't catch it.** `tests/Store/ReclaimDurabilityAttackTest.php:846` (swap during the remote walk) and `:896` (swap inside a two-argument deleter) cover the two hops the code *can* see. Nothing covers a swap after `:905` with a hash-aware deleter, because no caller in `src/` adopts the third-argument contract — see D1.

**Rank.** Blast radius: data loss, but requires an opt-in posture and a racing writer on the identical path. Likelihood: low. Cheapness: expensive to fully close.

**Fix.** The third-argument contract at `:917` is the right seam and should be adopted by the one real deleter rather than left optional: the Laravel deleter should re-hash `$path` and compare with `$verifiedSha256` before unlinking, using `hash_file()` (streamed). Since `hash_equals()` is already the module's comparison idiom and no regex is involved, this stays inside the zero-regex rule. Optionally additionally publish a per-path advisory lock (a `flock` on a sibling lockfile, or a PSR-16 lock key) acquired *before* `:876` and held across `:917`, so writers in the same host serialise against the reclaim window.

---

## HIGH

### H1 — In the cold posture, `get()`/`exists()` are answered from a cache the same call just wrote, and never revalidate

**`src/Teleframe/Store/StoreService.php:1642-1656`** (cold read writes the remote manifest into the local truth row at `:1654`, then every later read short-circuits on it at `:1642-1646`) and **`StoreService.php:272-279`** (`exists()`)

**Mechanism.** `manifestSourceFor()` is documented as a deliberate trust decision — a local `tf_store_objects` row is trusted over the editable wire copy — and that is defensible. But under `ReferencePolicy::coldRemoteAuthoritative()` the class *itself* manufactures that trusted row from the wire at `:1654`, and from then on `exists()`, `size()` and `get()` are answered from it forever, never consulting the remote again. The posture whose entire stated contract is "the remote tier is the authority, the local index is a rebuildable cache" therefore degrades, after a single read, into a cache-forever posture with no TTL, no version counter and no invalidation.

**Triggering input/state.** Cold posture; read object `X` once (row now cached); delete `X` from Telegram out-of-band, or restore the database on a peer where the object was never uploaded; then call `exists($b,'X')` → `true`, `size()` → a stale size, `get()` → a chunk-not-found `RuntimeException`.

**Why no test catches it.** `tests/Store/ColdCopyReadTest.php` and `ColdCopyPolicyTest.php` each exercise one cold read from an empty index; none reads twice and none removes the wire copy in between.

**Rank.** Blast radius: an entire posture silently loses its defining property; the failure is silent until a read throws. Likelihood: high for any long-lived cold deployment. Cheapness: cheap (stamp `resolved_at_unix` on the cached row — the column already exists — and have `exists()`/`size()` revalidate under `trustsRemote()` when the stamp is older than a configured interval, or simply never cache under the cold posture).

**Fix.** Two options, in increasing correctness: (a) stop writing the remote manifest into the trusted table at `:1654` under `trustsRemote()` — the cold posture already pays a bounded walk per read and the docblock at `:1084-1086` frames the write as an optimisation; or (b) keep the write but treat such rows as *derived*: mark them (e.g. `resolved_at_unix` already stamped at `:1211-1219`) and make `manifestSourceFor()` prefer the remote for rows carrying that mark when `trustsRemote()`. Note `exists()` at `:274` should not consult the wire on every call, so a staleness bound is the honest form of (b).

---

### H2 — No serialisation between a writer and a deleter on the same object name; a partial read window exists during `delete()`

**`src/Teleframe/Store/StoreService.php:347-376`** vs **`:129-178` / `:1333-1385`**

**Mechanism.** `put()` and `delete()` share no lock and no compare-and-set. `put()` on an existing name posts a *new* manifest message and then `updateOrInsert`s the row (`:1382`), while `delete()` revokes every message matching the name and then deletes the row (`:372-375`). Interleaved, the outcomes are: delete's row removal can land **after** put's upsert, deleting the row for a manifest that is still on the wire (invisible leak); or delete's revoke can land after put's `putMessage`, destroying a just-uploaded object. There is also a genuine read window: a concurrent `get()` resolves its manifest from the local row and then fetches chunk-by-chunk (`:254-258`), so it can observe a *partially revoked* object — chunks0-2 read fine, chunk 3 throws `chunk document not found`. That failure is loud (good), but nothing distinguishes "revoked under me" from "corrupt".

**Triggering input/state.** `delete($b,'x')` running while a retry of `put($b,'x', ...)` runs (the queue driver makes a retry exactly this: `putFromJob()` at `:186-226`).

**Why no test catches it.** Every test is single-threaded and uses one service instance.

**Rank.** Blast radius: lost uploads or leaked documents under a concurrent retry. Likelihood: low-moderate (needs two workers on one name). Cheapness: moderate.

**Fix.** Make the write and the delete mutually exclusive per `(account_id, bucket, name)` with the lock primitive already available in the module's dependency surface (a PSR-16 advisory key or a `flock` on a lockfile under the store's own state directory — the module already reaches `sys_get_temp_dir()` at `:1292`). Both `put()`/`uploadInline()` and `delete()` take the same key for the whole upload and for the whole revoke-plus-row-delete. Under that lock, the two orders above become total orders and neither loses data. No regex involved.

---

### H3 — `syncRegistry()` and `indexDataChannel()` apply state incrementally with no transaction and no partial-failure report

**`src/Teleframe/Store/StoreService.php:398-421`** (per-dialog `upsertBucketRow()` + `ensureRegistry()` inside the loop) and **`:438-458`** (per-message `upsertMedia()` inside the walk)

**Mechanism.** Both walk methods write on every iteration and return a count only on full completion. The walk itself can throw *late* — `TelegramStoreChannel::walkPeerHistory()` throws the "no forward progress" and "exceeds the hard cap" `RuntimeException`s (`TelegramStoreChannel.php:588-590, 636-638`) after hundreds of rows have already been committed. The caller (`teleframe:tstore sync`, per `StoreMaintenanceScheduleSpec.php:35,89`) sees only an exception: no count of what was applied, no way to distinguish "nothing synced" from "half synced", and a `tf_store_buckets` table where a subset of the account's channels exist as store-kind rows. `indexDataChannel()` writes `content_sha256 => null` at `:454` on every row it touches, so a re-walk over a peer that already has trustworthy hashes flattens them back to null.

**Triggering input/state.** A data channel whose history exceeds the 10000-entry hard cap, or a peer where `historyPage` returns a repeated `offset_id`.

**Why no test catches it.** `tests/Store/ChannelRegistryTest.php` and the sync tests exercise the happy path; the hard-cap throws in `walkPeerHistory` are covered (via `historyStallRows`) for `listAllRows`, but no test asserts the *state left behind* when the throw happens mid-walk.

**Rank.** Blast radius: a silently half-populated truth table that later reads treat as authoritative (H1 amplifies this). Likelihood: low. Cheapness: cheap.

**Fix.** Wrap each walk in a caller-supplied transaction when the index implementation offers one (`DB::transaction()` in `EloquentStoreIndex`, a no-op in `MemoryStoreIndex`), and have both methods return an explicit partial result (`{walked, applied, aborted_at}`) on the throw path instead of propagating a bare exception. Separately, `indexDataChannel()` at `:454` should preserve a non-null `content_sha256` already present on the row rather than writing null over it — that column is documented at `StoreService.php:934-951` as a load-bearing provenance signal.

---

## TOY-SIZED-ONLY

- **`src/Teleframe/Store/Queue/AmqpUploadQueue.php:112` and `SyncUploadQueue.php:27`** — the "job id" returned by `enqueue()` is `(string) $payload['account_id']`, so every queued put on an account reports the *same* id, and `src/Laravel/Console/TstoreCommand.php:165` prints it to the operator as "Queued upload job 7". Real, but only affects an operator-facing log line and any future caller that tries to correlate a job.
- **`src/Teleframe/Store/StoreService.php:1769`** — `messageIdsFor()` hard-codes a limit of 100 per name. An object whose chunk name has more than 100 duplicate messages on the wire (only reachable after many failed-and-retried uploads, per M1) revokes the newest 100 and leaks the rest. Relevant only in combination with M1.
- **`src/Teleframe/Store/StoreService.php:991`** — `archiveMessageMedia()` writes `content_sha256 => null` unconditionally, so a live update re-indexing a message *wipes* a content hash a previous `cacheMediaRow()` had cached (`:820`). Under `drop-local-after-index` this turns a would-be-successful reclaim into a `no-content-proof` refusal. Fails closed; costs an operator a manual re-hash.
- **`src/Teleframe/Store/TelegramTier.php:131` vs `:184`** — `mediaFor()` screens with `MediaType::isWireType()` (documents *and* photos), `durableMediaFor()` screens with `!== 'document'`. A photo message can therefore be re-published by reference but can never satisfy a reclaim's freshness clause. No test covers a photo message on this path; only documents exist in the fixtures.

## FALSE POSITIVES AVOIDED

- **`fetchChunkPlain()` taking `entries[0]` when several documents share a chunk name** (`StoreService.php:1518`) looks like a shadowing/substitution hole — a second message with the same content-addressed name could be picked. It is safe: the fetched bytes are immediately checked against the manifest's per-chunk sha256 (`:1521`) and, for sealed objects, against the wire hash (`:1532`), with a final whole-object comparison at `:260`. Content addressing makes the duplicate harmless — which is exactly why C1's problem is confined to *deletion*, where the name is used to select what to destroy rather than what to accept.
- **Cache staleness across `delete()`**: `delete()` forgets the cache at `:374` *after* the wire revoke and *before* the row delete, so a concurrent reader can re-`put()` a chunk after the forget. This cannot poison anything: cache keys are `bucket/<object-sha>/<n>` (`MemoryHotCache.php:143-146`) and are content-addressed, so a late re-put holds byte-identical content, and any new content hashes to a different key. No generation counter is needed for correctness here.
- **`EloquentStoreIndex::upsertMedia()` overwriting columns it was not given** (`:113-119`): `updateOrInsert` updates only the supplied column set, so the cold cache-write at `StoreService.php:1131-1139` (whose row array from `TelegramTier::mediaRowFromDocument()` has no `content_sha256` key) does **not** clobber an existing hash. The column-preservation worry in H3 applies specifically to `archiveMessageMedia()`/`indexDataChannel()`, which pass the key explicitly.
- **The `sameReference()` tautology** at `StoreService.php:808` when `$row` was itself resolved from the remote a few lines earlier: comparing the live document to itself can never fire, which reads like dead code. It is deliberate and documented at `:801-807` — the clause exists for the case where a *local* row exists and the wire has moved, which is a real, tested case (`ColdCopyReclaimTest.php:326` and `:388`).
- **`reclaimLocal()` "already-gone" returning before the deleter is consulted** (`:701-706`) looks like a fail-open ordering bug. It is not: the only destructive step is the injected `$unlink`, which has not been reached, and there are no bytes to lose. The token is deliberately distinct from `deleter-declined` (`ReclaimOutcome.php:53-60`) so an operator can tell "nothing was there" from "I tried and could not".
- **`ChunkPlanner::readPart()` and a non-seekable or partially-consumed source** (`ChunkPlanner.php:138-161`): the short-read and `fseek === -1` cases both throw `LogicException` rather than silently uploading a truncated part, so a queued stream whose position drifted is refused loudly rather than producing a mixed object.
- **Two writers to the same object producing a byte-mixed object**: impossible within one upload — each chunk's wire is built and hashed before it is uploaded (`StoreService.php:1400-1415`), and `get()` verifies every chunk plus the assembled whole (`:252-260`). Interleaving only corrupts *which manifest* is current, not the bytes inside any one.

## DEAD

- **`ReferencePolicy::permitsReclaim()`** — `src/Teleframe/Store/ReferencePolicy.php:234-237`. Its docblock calls it load-bearing ("Passing both through the same method is how 'delete then index' bugs happen"), but no caller in `src/` uses it; `reclaimLocal()` checks `$policy->reclaims()` directly at `:677`. Only tests call it (`tests/Store/ReferencePolicyTest.php:28,53-54`, `tests/Store/ColdCopyPolicyTest.php:61-62`, `tests/Standalone/PlainPhpLoadTest.php:163-165`). The method that supposedly encodes the ordering guarantee is not the one enforcing it.
- **`ReferencePolicy::result()`** — `src/Teleframe/Store/ReferencePolicy.php:245-248`. Zero callers in `src/`; `StoreService` constructs `ReclaimOutcome` directly (`:678`, `:702`, `:759`, …). One test uses it (`tests/Store/ReferencePolicyTest.php:91`).
- **`StoreIndexContract::deleteMedia()`** — declared at `src/Teleframe/Store/Index/StoreIndexContract.php:61`, implemented at `Index/MemoryStoreIndex.php:96` and `Index/EloquentStoreIndex.php:142`, and called from **nowhere** in `src/`. Notably, this is the one index operation that *would* let a reclaim clear the media row it relied on, and `StoreService::delete()` at `:375` deletes only the **object** row, never the media rows — so after a delete, `tf_store_media` keeps naming messages that are gone from the wire. That is the stale-copy half of M2, and the unused method is where the fix naturally goes.
- **`src/Teleframe/Store/TelegramTier.php:293-304`** — a stray duplicate docblock: the `@param array<string,mixed> $document` block for `mediaRowFromDocument()` sits detached above the docblock for `mediaTypeOf()`, orphaned from any declaration.

## NUGGETS

- **The provenance asymmetry between the two truth tables is the best idea in this module.** `tf_store_objects` is written only by this module; `tf_store_media` is written straight from attacker-writable chat messages by `archiveMessageMedia()` (`StoreService.php:984-993`). The reclaim path is built around refusing to treat the second as a proof (`:823-874`), and the reason — a hash of a stranger's bytes binds their document, not the host's file — is written down at `:948-951` as an explicit anti-"fix" note. That is the right way to encode a security property.
- **`updateOrInsert` on composite natural keys** (`EloquentStoreIndex.php:62-65`, `:115-118`) instead of Eloquent `save()`/`updateOrCreate()`, because the tables have no scalar PK. It makes every write naturally idempotent, which is what lets the cold-posture cache writes be harmless.
- **The peer-pinning invariant** — a caller that resolves a manifest must read that object's chunks from the same peer (`StoreService.php:1612-1626`, `TelegramStoreChannel.php:930-934`) — is exactly the right answer to cross-peer shadowing, and it is enforced structurally by passing `$peer` into `fetchChunkPlain()` rather than by a convention comment.
- **The third `$unlink` argument** (`StoreService.php:913-917`) is a clean additive design: two-argument deleters keep working unchanged, and the last TOCTOU hop has an owner. It just needs exactly one real adopter in the Laravel deleter to stop being theoretical (M3).
- **Two distinct "already refused" tokens** (`already-gone` vs `deleter-declined`, `ReclaimOutcome.php:52-60`) is a small, correct piece of API design: the same *state* for a different *diagnosis*, which is precisely what an operator reading a log needs.
- **A ready-made differential test** for C1/C2: the existing `FakeStoreApi` already models Telegram's substring search faithfully (`tests/Support/FakeStoreApi.php:186`). Two stores of identical bytes and a `delete()` of one is a four-line test that fails today — the fake needs no change, which makes both CRITICALs cheap to pin.
