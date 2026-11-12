You are an L3 read-only bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main). The worktree is DIRTY and ~25 other lanes are editing concurrently.

ABSOLUTE RULES (violating any ends your lane):
- NEVER edit, create, write, stage, commit, revert, stash, or checkout anything.
- NEVER run migrations or `php artisan teleframe:*`. NEVER write to any DB, NEVER open a network connection.
- READ ONLY. Every command must be bounded: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a named failure — report it, do not retry-loop.
- You MAY run `git -C /home/me/Documents/projects/teleframe status --short`, `git log`, `git show` (read-only) to understand history.
- Do NOT use `grep -r` over vendor/.

YOUR SCOPE — media download + the Store subsystem:
  src/Teleframe/Store/StoreService.php  (large; the core)
  src/Teleframe/Store/MediaReference.php, MediaType.php, MetadataMessage.php,
  src/Teleframe/Store/ObjectManifest.php, ReferencePolicy.php, StreamSealer.php,
  src/Teleframe/Store/Cache/, Queue/, Index/, Backup/, ChunkPlanner.php,
  src/Teleframe/Store/TelegramStoreChannel.php, TelegramTier.php, RemoteTierContract.php,
  and anything under src/Laravel/Media/ and src/Laravel/Store/ that StoreService calls into.
  Also grep the whole src/ for: `DownloadMedia`, `downloadFile`, `fread`, `stream_get_contents`,
  `file_get_contents`, `file_put_contents`, `tmpfile`, `tempnam`, `sys_get_temp_dir`,
  `copy(`, `fopen(`, `Content-Length`, `content-length`, `getRemoteSize`, `filesize`,
  `hash_file`, `sha256`, `sha1`, `fseek`, `feof`, `ftell`.

HUNT FOR (this is your assignment — quote code, name the concrete trigger, and REFUTE each suspicion you cannot confirm):

1. MEDIA DOWNLOAD paths. Every path that fetches a document/photo thumb or a full file. Look specifically for:
   a) allocate-then-check: a size limit that is checked AFTER the buffer/file is allocated or after the whole body is read.
   b) content-length trusted without comparing to actual bytes read (declared size vs bytes actually received).
   c) a partial write leaving a half-file that is then treated as complete (e.g. write, no bytes-written check, then insert row / mark complete).
   d) `fread`/`stream_get_contents` with NO length bound -> memory exhaustion from a hostile/compromised server.
   e) temp file with a PREDICTABLE name in a world-readable/temp directory -> symlink attack / TOCTOU. Check the mode of any created file/dir (0644 vs 0600).
   f) missing/absent size field -> what does the code do? Does it fall back to unbounded?

2. THE THUMB/SIZE LADDER. Telegram offers multiple thumbs/sizes per photo and video (Thumbnail sizes, PhotoSize/PhotoStrippedSize/VideoSize ladder, documentAttributeImageSize / documentAttributeVideo). Find the selection logic. Look for:
   - a loop that takes the FIRST hit rather than the first NON-EMPTY, so a 0-byte size is accepted as valid;
   - an absent/absorted ladder falling through to a wrong field (e.g. reading `$photo->sizes[0]` when the real key is `thumbs`, or `documentAttributeVideo` vs `documentAttributeImageSize`);
   - an index that assumes a contiguous ladder or assumes the largest is last;
   - selection that ignores `w`/`h` and just takes any.

3. `archiveMessageMedia` deliberately writes `content_sha256 => null` because it has NOT seen the bytes (StoreService.php around line 990, and the block ~944-950). Find EVERY consequence of that null:
   - a row whose hash is null being treated as "verified" / passing a hash check;
   - a later reader substituting bytes into that row WITHOUT re-verification;
   - a DELETION or reclaim path that trusts a null-hash row (e.g. decides "not stored, drop it" or "stored, skip fetch");
   - any comparison that is null-safe-ish (`?? `, `empty()`, `!=`) such that a NULL hash compares EQUAL to a real hash, or a NULL row is silently treated as matching.
   Read every reader of `content_sha256` and every comparison involving it.

METHOD: quote the code (with file:line), state the concrete trigger, and give a confidence + an explicit REFUTATION for anything you are not sure about. Distinguish "definitely a bug" from "suspicious" from "checked and correct".

RETURN FORMAT:
- numbered findings: severity (critical/high/med/low), file:line, defect, concrete trigger, confidence + refutation
- then a section "WHAT I CHECKED THAT IS CORRECT" (brief bullets)
- then "RULES OUT" (things you suspected and refuted, one line each)

Do not write any file. Return everything in your final message text.

I'll start by exploring the scope files and running the required greps.

Now let me run the mandated greps and read the core file.

Let me read the core files.

Now the channel — the fetch path and the thumb ladder.

Let me verify two suspicions empirically with bounded, read-only probes.

Let me verify a precedence question empirically — it decides whether one finding is real.

Confirmed a signature mismatch. Let me check every call site of these `fetch` closures.

Confirmed a real signature mismatch. Let me verify it end-to-end and check whether tests mask it.

I have enough verified evidence. Final check on the `get()`/reclaim download-loop bound before writing up.

All commands bounded, no `124`s, no writes, no migrations, no network. Report below.

---

# FINDINGS

## 1. CRITICAL — `fetch` closure arity mismatch breaks the entire object-read path (`get()`, `verify()`, cold `exists()`/`delete()`)

**Where the closure is built** — `src/Teleframe/Store/TelegramStoreChannel.php:964`:
```php
$entries[] = [
    'id' => (int) ($message['id'] ?? 0),
    'name' => $name,
    'media' => $message['media'] ?? null,
    'fetch' => fn (string $fetchName): string => self::downloadDocument($scope, $message),
];
```
It declares **one required parameter**.

**Where it is called with none** — `src/Teleframe/Store/StoreService.php:1518`:
```php
$wire = (string) ($entries[0]['fetch'] ?? '')();
```
and `src/Teleframe/Store/TelegramTier.php:273`:
```php
return (string) ($entry['fetch'])();
```

**Verified by probe** (production shape, read-only, `php -r`):
```
StoreService:1518 shape -> ArgumentCountError: Too few arguments to function {closure}(), 0 passed and exactly 1 expected
TelegramTier:273  shape -> ArgumentCountError: Too few arguments to function {closure}(), 0 passed and exactly 1 expected
```

**Concrete trigger.** Any `StoreService::get($bucket,$name)` or `verify()` whose chunk is not in the hot cache → `fetchChunkPlain()` → `findMessagesByName()`/`findMessagesByNameIn()` → `locate()` → `api['searchMessages']` → `searchEntries()` → `rowsToEntries()` → the 1-arg closure → `ArgumentCountError`. Same for `TelegramTier::manifestFor()` via `entryText()`, which `manifestSourceFor()` calls on **every local-row cache miss** (`StoreService.php:1648`) — so cold `exists()`, `size()`, `delete()` and `listRemoteObjects()` die too.

**Why it is worse than a plain crash:** `ArgumentCountError` extends `TypeError → Error → Exception`, and is **not** a `RuntimeException`. I verified that `catch (RuntimeException $e)` does **not** catch it. So the deliberate error handling is bypassed:
- `verify()` (`StoreService.php:1040`) only catches `RuntimeException` per chunk — the `Error` escapes the whole method.
- `TelegramTier::durableMediaFor()` (`:199`) `catch (RuntimeException)` does not catch it either.

**Why the test suite is green.** `tests/Support/FakeStoreApi.php:386` declares `'fetch' => fn (): string => …` — **zero** required args. The fake's signature is not the production signature, so no test exercises the real arity. The only test that touches the production closure shape, `tests/Store/TelegramStoreChannelWireKeyTest.php:288`, calls it correctly (`($entry['fetch'])('chunk-0.bin')`) — the opposite of both production call sites.

**Confidence: high (definitely a bug).** Refutation attempted: I checked whether the `(string)` cast rebinds the call and whether some wrapper normalizes arity — it does not, and `rowsToEntries` is the sole producer for both entry-returning methods (`findMessagesByName` at `:524` → `locate` → `searchMessages`; `findMessagesByNameIn` at `:905` → `searchMessages` directly). One production call site *does* match: `src/Teleframe/Backup/TelegramVault.php:228` `($entry['fetch'])($wire)` — which is exactly why the bug is invisible to the backup tests and why the correct signature is the 1-arg one.

---

## 2. HIGH — `materializeSource`/`resolveSource`: a stream whose `fstat` size is 0 produces a silently-empty "successful" upload

`StoreService.php:1226-1254`:
```php
if (is_resource($source)) {
    $stat = fstat($source);
    if ($stat === false) { throw … }
    return [$source, (int) $stat['size']];
}
```
and `:1303-1314`:
```php
if (is_resource($source)) {
    $copied = stream_copy_to_stream($source, $handle);
    if ($copied === false) { throw … } // length is NEVER compared
} else {
    $bytes = (string) $source;
    if (fwrite($handle, $bytes) !== strlen($bytes)) { throw … }   // bytes path IS checked
}
```

**Concrete trigger.** A *seekable* resource whose `fstat()['size']` is `0` while bytes are readable — e.g. a custom stream wrapper, or a `php://temp` not yet flushed. Then `$size = 0`, and `ChunkPlanner::planChunks(0, …)` returns one **empty** chunk (`:72-74`). `uploadInline()` uploads 0 bytes, and `ObjectManifest::new($name, 0, sha256(''), …)` yields a self-consistent, **valid** manifest with `size=0`. `upsertObject()` writes the row and `put()` returns `queued=false, object=…`. The caller gets success for content that was never stored, and the real bytes sitting in the temp file are discarded by `putFromJob`'s `@unlink`.

Note the asymmetry is explicit in the source: the **bytes** branch checks `fwrite(...) !== strlen($bytes)`; the **stream** branch only checks `=== false`. That is the missing length check in item 1(c) of the assignment.

**Confidence: medium.** The bytes-length check is genuinely absent (that part is certain). The *silent* outcome requires a seekable-but-size-0 stream: the common case (pipe, `php://input`, socket) fails loudly instead, because `ChunkPlanner::readPart()` does `fseek()` and throws `LogicException('source stream is not seekable')` (`:145-147`), and any seekable stream with a *wrong nonzero* size fails loudly at `:154-158` (`short read from source stream: expected N bytes, got M`). **Refutation of the strong form:** I cannot produce a seekable resource that reports size 0 and has data, so this is a latent hazard rather than a demonstrated exploit.

---

## 3. HIGH — queued upload path has *no* content verification, and the field designed for it is dead

`UploadJob` declares, `src/Teleframe/Store/Queue/UploadJob.php:59`:
```php
/** @var list<string>  $chunkShas  per-chunk sha256 (wire order) to verify against */
public readonly array $chunkShas = [],
```
Two independent facts make it inert:
- **Never populated.** `StoreService::buildJob()` (`:1257-1264`) constructs `new UploadJob($accountId,$bucket,$name,$mode,$source,$size, passphrase: $passphrase)` — `chunkShas` is omitted, so it defaults to `[]`.
- **Never checked.** `putFromJob()` (`:186-226`) never references `$job->chunkShas`.

**Concrete trigger.** `putFromJob()` trusts `$job->size` from the queue payload (`StoreService.php:210`) and calls `uploadInline(...)`. If the temp file is *shorter* than `$job->size`, `readPart()` throws `short read` → loud, fine. If the temp file is *longer*, or was replaced by a longer file inside the allowed root, the upload silently transmits only the first `$job->size` bytes — and since the manifest's `sha256` is computed **from what was actually read** (`uploadOneChunk` → `wholeCtx`), the resulting object is internally self-consistent. `verify()` on that object returns `ok=true`. The truncation is invisible to every check in this package.

`UploadJob::confine()` (`:133`) bounds the *path*, not the *content*, so a same-path file swap inside the registered root is enough.

**Confidence: high** on the two facts (both verified by reading the call sites); **medium** on exploitability, since it needs local write access to the job source dir at worker time.

---

## 4. MED — `TelegramStoreChannel::fetchDocument()` / `downloadDocument()`: unbounded buffer and no declared-size cross-check

`TelegramStoreChannel.php:667-684` (and the static twin at `:1019-1036`):
```php
$bytes = '';
$offset = 0;
while (true) {
    $file = ($this->resilient)('getFile', [... 'limit' => self::PART_SIZE]);
    $part = is_string($file['bytes'] ?? null) ? $file['bytes'] : '';
    if ($part === '') { break; }
    $bytes .= $part;                       // unbounded concatenation
    $offset += strlen($part);
    if (strlen($part) < self::PART_SIZE) { break; }
}
return $bytes;
```
`$document['size']` is present in `$message` (`:654`, `:1006`) and is **never compared** to `strlen($bytes)`. I grepped the loop body: no `size` reference.

- **Unbounded memory (1d).** No ceiling. For `durableMediaFor()` this is a full-object allocation feeding `hash('sha256', $bytes)`. The author states this plainly at `StoreService.php:603-617` ("reclaiming a 2 GB local file transiently holds 2 GB of RAM… There is no size ceiling on that path today"). **Acknowledged, not hidden** — I report it for completeness rather than as a discovery.
- **Declared vs received (1b).** A truncated transfer returns short bytes with no error.

**Refutation — the truncation half is NOT exploitable here.** I traced every consumer: `get()` and `verify()` route bytes through `fetchChunkPlain()`'s per-chunk `hash('sha256', $wire) !== $chunk['sha256']` (`:1521`) and the whole-object `assertAssembledHash()` (`:1741`) — both throw on mismatch. `TelegramTier::durableMediaFor()` hashes the bytes and that hash is compared to the local file in `reclaimLocal()` (`:884`) → mismatch → `REASON_CONTENT_MISMATCH`. A truncated manifest text → `MetadataMessage::parse()` throws. So every path **fails closed** on truncation. The missing size cross-check is defence-in-depth, not a live hole.

---

## 5. MED — `StorageMedia::readFromDisk()`: declared size drives the part count, no bytes-written check → a short upload advertised as complete

`src/Laravel/Media/StorageMedia.php:36-62`:
```php
$size = $storage->size($path);                    // declared
$stream = $storage->readStream($path);
…
$totalParts = (int)ceil($size / $chunkSize);
while (!feof($stream) && $partIndex < $totalParts) {
    $bytes = fread($stream, $chunkSize);
    if ($bytes === false || $bytes === '') { break; }   // silent early exit
    yield $partIndex => ['part_index'=>…, 'total_parts'=>$totalParts, …];
    $partIndex++;
}
```

**Concrete trigger.** The remote object is shorter than `size()` reports (eventual consistency, a truncated/corrupt object, or a driver returning a stale `size`). `fread` returns `''`, the loop breaks, and the generator yields **fewer** parts than the `total_parts` it advertises on every yielded frame — the caller uploads an incomplete big-file with the wrong part count. This is exactly assignment item 1(c). The mirror case (object *longer* than declared) silently drops the tail via the `$partIndex < $totalParts` bound.

**Severity justification.** I grepped the whole repo (excluding `vendor/`): `readFromDisk` has **no call sites** — only its own definition, plus graphify artifacts. It is a shipped public static on `src/Laravel/Media/` with zero consumers, so this is a latent trap for the next caller rather than live damage. Also cosmetic: `$isBig = $size > 10485760` (`:45`) is computed and yielded but the shape always uses big-file parts.

**Confidence: high** on the code defect; **low** on current impact (dead code).

---

## 6. MED — `UpdateStoredTstoreListener` writes a *stub* media row with `doc_id = 0` for `messageMediaWebPage`

`src/Laravel/Realtime/UpdateStoredTstoreListener.php:80-99`:
```php
$ctor = (string) ($media->getAttribute('constructor') ?? '');
if (! in_array($ctor, ['messageMediaDocument', 'messageMediaWebPage'], true)) {
    return;
}
// Presence row only: the mirror defers the nested Document object,
// so doc identity + size/mime stay 0/'' here.
$this->index->upsertMedia($accountId, $bucket, $msgId, [
    'media_type' => MediaType::Document->value,   // ← for a WEBPAGE too
    'doc_id' => 0, 'access_hash' => 0, 'file_reference' => '',
    'size' => 0, 'mime' => '', 'content_sha256' => null, …
]);
```

**Concrete trigger.** Any message in a declared DATA channel whose media constructor is `messageMediaWebPage` produces a row claiming a **Document** media type with `doc_id = 0`. A webpage message has no `Document` object at all. Downstream this is fail-closed — `publishByReference()` → `MediaReference::fromIndexRow()` → `build()` throws `media reference needs a positive doc_id` (`MediaReference.php:171`), and `reclaimLocal()` returns `REASON_INVALID_DOC_ID` (`StoreService.php:767`) — so no wrong publish and no wrong delete. The defect is a **mis-classified phantom row** in a truth table, and it also writes `media_type => document` where `MediaType` (the class docblock at `MediaType.php:30-33`, "Cycle 25 landmine") exists specifically to make that choice impossible to get wrong.

**Confidence: high** on the mis-classification. **Refutation of the worse form:** I could not demonstrate data loss or an unauthorised publish — every consumer refuses the `doc_id = 0` row. I also examined the related overwrite-ordering worry (two writers, same natural key `(account_id,bucket,msg_id)`, both via `updateOrInsert`) and it is a documented, benign last-writer-wins: `UpdateStored`'s stub lands at ingest, then `archiveMessageMedia`/`indexDataChannel` overwrite with real values — which is what the listener's own docblock at `:85-89` states it relies on.

---

## 7. LOW — `drop-local-after-index` is inert out of the box: **no writer in `src/` ever populates a non-null `content_sha256`**

Full grep of `src/` for `content_sha256` — every write site is `null`:
- `StoreService.php:454` (`indexDataChannel`)
- `StoreService.php:991` (`archiveMessageMedia`)
- `src/Laravel/Realtime/UpdateStoredTstoreListener.php:97`

Consequently `reclaimLocal()` reaches `:863-874`:
```php
$expected = $contentHash ?? $declared ?? $asserted;
if ($expected === null) {
    return new ReclaimOutcome(REFUSED, REASON_NO_CONTENT_PROOF);
}
```
and refuses every time under that posture (unless the caller supplies `$expect['content_sha256']` itself, which is the caller asserting its own bytes — a self-attestation, not a proof of remote durability).

**This is already documented** at `ReferencePolicy.php:123-130` ("no writer in this package currently populates a local `content_sha256`, so out of the box this posture refuses everything") and `StoreService.php:529`. Reported as a liveness/config gap, **not** a defect. Note it is the *safe* direction — and it is the correct one for the security property, per finding 8.

---

## 8. Verified item-3 analysis: the null `content_sha256` produces **no** exploitable consequenceI read every reader and every comparison of `content_sha256`. It is fail-closed at each one:

- **Normalisation defeats null-equality (the assignment's specific worry).** `StoreService.php:1191-1203`:
  ```php
  private static function contentHash(mixed $value): ?string
  {
      if (! is_string($value)) { return null; }
      $hex = strtolower(trim($value));
      if (strlen($hex) !== 64 || ! ctype_xdigit($hex)) { return null; }
      return $hex;
  }
  ```
  A DB `NULL` becomes PHP `null`, never `''` and never a hex string. So **no `??`/`empty()`/`!=` comparison can make a null hash equal a real hash.**
- **Every cross-check is double-null-guarded.** `:829` (`$asserted !== null && $declared !== null`), `:849`, `:856` — all three require *both* sides non-null before `hash_equals`. A null on either side skips the check rather than passing it, and the terminal `:864` refusal catches the all-null case.
- **The `??` chain is safe because the cold branch cannot yield null.** `$contentHash` is only ever `$live['content_sha256']` (`:819`), and `TelegramTier::durableMediaFor()` returns either `null` (→ `:789` refuses) or `'content_sha256' => hash('sha256',$bytes)` (`:209`), never null-in-an-array. So the documented "ORDER MATTERS" fix at `:836-861` holds.
- **No null-hash row is trusted by a deletion or reclaim path.** `reclaimLocal()` refuses with `no-content-proof` (`:870`) rather than deciding "not stored, drop it" or "stored, skip fetch".
- **A cache write cannot substitute unverified bytes into the row.** This was my main suspicion for "a later reader substituting bytes WITHOUT re-verification", and it is **refuted**: `cacheMediaRow()` (`:1131-1139`) does `$row + ['indexed_at_unix' => …]`, and `TelegramTier::mediaRowFromDocument()` (`:307-317`) **does not include a `content_sha256` key at all**. Laravel's `updateOrInsert` only sets the columns supplied, so the column is left untouched — a previously-good hash is neither clobbered nor fabricated. Even though `cacheMediaRow()` runs at `:820` *before* the content proof at `:884`, the row it writes is the remote's own identity (already validated by `sameReference()` at `:808`), and the class docblock correctly designates it "a cache write, and nothing more".

**No null-hash vulnerability exists.** The provenance asymmetry is enforced structurally, exactly as `StoreService.php:933-951` claims.

---

# WHAT I CHECKED THAT IS CORRECT

- **Per-chunk + whole-object verification on the read path.** `get()` (`:252-260`) accumulates a `hash_init('sha256')` over every chunk and calls `assertAssembledHash()`, which checks **both** declared size and digest (`:1733-1746`). The comment at `:236-242` is right that per-chunk checks alone read their expectations from the editable manifest, so the whole-object check is load-bearing — and it is present.
- **Manifest trust gate.** `assertManifestAuthenticated()` (`:1713-1724`) requires a passphrase + valid MAC for sealed objects before any byte is used; raw is honestly documented as having no MAC.
- **Sealed-chunk wire verification.** `fetchChunkPlain()` checks the wire (ciphertext) sha256 at `:1532` *and* the plaintext sha256 at `:1537` after `unsealChunk()`, plus `! $sealer->pulled()` at `:1570` so a truncated secretstream is rejected.
- **Cache hits are re-verified.** `:1506` — a cached plaintext chunk is compared against the manifest before being served, and sealed cache is gated on `allowCachedPlaintext` or a supplied key (`:1504-1505`).
- **`ChunkPlanner::readPart()` is well-behaved**: `fseek` checked for `-1` (`:145`), `stream_get_contents` length-bounded (`:149`), and an exact `strlen` comparison (`:154`). No unbounded `fread`/`stream_get_contents` anywhere in `src/Teleframe/Store/`.
- **Part-count caps.** `FREE_CAP`/`PREMIUM_CAP` are exact-cap arithmetic with the non-round-GiB caveat documented, and `planParts()` refuses a chunk over the cap (`:103-108`).
- **Temp-file hygiene — refutes assignment item 1(e).** `materializeSource()` uses `tempnam(sys_get_temp_dir(), 'tfstore-')` (`:1292`). I probed the real result: **mode `0600`**, six-character unpredictable suffix, and `tempnam` creates it `O_EXCL`. No predictable name, no symlink/TOCTOU window, no world-readable file. `UploadJob::confine()` then re-checks `realpath` containment, so `..`/symlink escape is closed. Compare `DumpWorkspace.php:83` which additionally `mkdir`s its own `0700` directory — the dump path is the belt-and-braces one, and the store path does not need it given `0600`.
- **Job-enqueue failure does not leak the temp file.** `StoreService.php:157-165` catches, calls `discardJobSource()`, rethrows; and `discardJobSource()` (`:1274-1281`) correctly no-ops for caller-supplied paths so a real user file is never unlinked.
- **Passphrase never rides the queue.** `UploadJob::fromArray()` refuses a sealed payload carrying key material (`:137-139`).
- **Upload seal policy.** `assertTargetSealPolicy()` (`:1590-1610`) refuses a raw put into a peer target that requires a seal, before any byte is written.
- **`MediaReference` validation.** `build()` (`:167-186`) refuses `doc_id <= 0` and empty `file_reference`; `fromIndexRow()` distinguishes *absent* `media_type` (→ Document, an old row) from *present but unrecognised* (→ named refusal) — the right split.
- **`findMessagesByNameIn` peer scoping** (`:905-910`) keeps chunk reads inside the peer the manifest came from, so a second peer cannot shadow a chunk by hash.
- **Reclaim TOCTOU narrowing.** `hashLocalFile()` is genuinely streamed via `hash_update_stream()` (`:1156`, never buffered) and is re-read immediately before the deleter (`:905-911`); the verified hash is handed to the deleter as an additive third argument.

---

# RULES OUT (suspected, then refuted)

- **Predictable / world-readable temp file** — refuted by probe: `tempnam` yields `0600` with a random 6-char suffix (`StoreService.php:1292`).
- **Truncated download treated as complete on the chunk read path** — refuted: per-chunk sha256 + whole-object sha256/size both throw; `durableMediaFor`'s hash is compared to the local file. Fail-closed everywhere.
- **Null `content_sha256` comparing equal to a real hash** — refuted: `contentHash()` (`:1191`) returns `null` for non-strings, and all three cross-checks are double-null-guarded.
- **A cache write substituting bytes into a null-hash row without re-verification** — refuted: `mediaRowFromDocument()` supplies no `content_sha256` key, so `updateOrInsert` leaves the column alone.
- **Delete/reclaim trusting a null-hash row as "stored, skip fetch"** — refuted: `REASON_NO_CONTENT_PROOF` at `:870`.
- **Unbounded `fread`/`stream_get_contents` in the Store package** — none exists; `readPart()` is length-bounded and exact-length-checked.
- **Thumb/size-ladder defects (assignment item 2)** — **not applicable: no ladder code exists.** There is no thumbnail selection anywhere in the scope. All three `inputDocumentFileLocation` sites hardcode `'thumb_size' => ''` (`MediaReference.php:140`, `TelegramStoreChannel.php:664`, `:1016`), i.e. full-file only. `''` is the correct encoding for "the whole file", so this is a **capability gap, not a defect** — there is no first-hit-vs-first-non-empty loop, no `$sizes[0]`/`thumbs` mis-keying, no index assuming a contiguous ladder, because there is no ladder to get wrong.
- **Missing `size` falling back to unbounded (assignment item 1f)** — refuted: an absent `size` becomes `0` (`indexDataChannel:452`, `archiveMessageMedia:989`), and that `0` is never used as a download bound — it is metadata carried into the row and omitted from the wire payload by `toInputMedia()`.
- **`$copied === false` check masking a short `stream_copy_to_stream`** — confirmed as a real gap in code, but the *silent* outcome additionally needs a seekable-size-0 stream; the common pipe/socket case fails loudly at `fseek`. Reported as finding 2 at medium, not high.
- **`stream_get_contents($handle, 0)` returning `''` for a zero-size chunk** — probed: it returns `''` with length `0`, which is exactly what `ChunkPlanner::planParts(0)` declares, so the `strlen` check at `:154` passes. Correct, not a bug.
