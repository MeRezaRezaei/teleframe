You are an L4 read-only bug-hunt child in the Teleframe repo at /home/me/Documents/projects/teleframe (git branch main). The working tree is DIRTY and ~25 other agent lanes are actively editing it concurrently.

## ABSOLUTE RULES (violating any fails the task)
- NEVER edit, create, write, append, stage, commit, revert, stash or checkout ANY file. Not even a scratch file. Read-only means read-only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- NEVER run `bin/regenerate` or `bin/generate-*.php` in write mode.
- Every command MUST be bounded: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit code 124 is a NAMED FAILURE you must report explicitly.
- You MAY run read-only PHP one-liners that only READ files and print.

## CONTEXT
There is a MySQL error 1366 "Incorrect string value" being seen somewhere in production. That is exactly the signature of a Telegram `bytes` TL field being stored/decoded as TEXT. In the Telegram TL schema, `bytes` fields hold RAW BINARY of arbitrary length, while `string` fields hold UTF-8 text. Many of them are semantically swapped in Telegram's own schema (e.g. photo `bytes`, file `bytes`, and notably `SecureFileHash`/`sha256` are `bytes`), so getting this wrong is realistic.

The TL schema file is `src/Schema/schema/sources/api_full.tl` (layer 227). Mirror models are in `src/Teleframe/Mirror/Models/`. Migrations are in `src/Laravel/Migrations/`.

IMPORTANT: a migration `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php` is UNTRACKED and IN-FLIGHT — another lane is actively writing it. You may READ it for context but do NOT modify it and do NOT treat it as settled truth. Report what it does.

## YOUR SLICE: `bytes` vs `string` column typing and text handling in the mirror/migration layer.

### Hunt for all of these, and report the concrete `.tl field -> PHP class/property -> migration column` pairing with file:line for each:
1. A `bytes` TL field being written into a **VARCHAR/TEXT column with a restrictive charset** (utf8mb4 has a 4-byte-per-char limit; raw binary with bytes >= 0xF0 as a lead byte, or NUL bytes / invalid UTF-8 sequences, will be TRUNCATED or REJECTED by MySQL with error 1366 or a silent truncation). This is the highest-value target.
2. A `bytes` column value being **decoded as text**, trimmed (`trim()`), lowercased (`strtolower`/`mb_strtolower`), `strpos`/`preg_match` pattern-matched, or otherwise treated as a string in PHP.
3. A `string` TL field written into a `bytes` column (a `longBlob`/`binary` column) — this breaks UTF-8 searches and can truncate at a NUL byte.
4. Any `bytes` field where the generated PHP model/model class declares a typed property that cannot hold binary (e.g. a `hex:` cast that silently corrupts, or an int cast, or a typed `string` property with a regex cast).

### How to do it well (be systematic, this is the real work):
- Enumerate the `bytes` fields in `src/Schema/schema/sources/api_full.tl`. Note especially `bytes` fields that appear in types the project actually mirrors (photo, document/file, thumb, document attributes, secure files, phone/contact vcard-ish, encrypted files, `SecureFileHash`, `FileHash`).
- For each mirror model in `src/Teleframe/Mirror/Models/`, find its corresponding migration under `src/Laravel/Migrations/` and read the DECLARED COLUMN TYPE. Look for `$table->string(...)`, `$table->text(...)`, `$table->binary(...)`, `$table->longText(...)`, `$table->json(...)`.
- CRITICAL: check whether these tables specify a `charset`/`collation`. Default in Laravel/MySQL is often `utf8mb4`. A raw-binary `bytes` value going into a utf8mb4 column is THE bug. Report which tables explicitly set charset vs which inherit the DB default.
- Look for casts in the model files: `casts()`, `$casts` property, `AsHex`/`hex:` casts, accessors/mutators. A `hex:` cast on a raw-binary field is correct; a `hex:` cast PLUS writing into a utf8mb4 TEXT column is contradictory.
- Check the schema for `Data` DTOs under `src/Schema/Generated/Data/Types/` for the same types — do they type a `bytes` field as `?string` and does anything then assume it's UTF-8?

### METHOD — mandatory
- For EVERY finding: quote the .tl basis AND the migration/model line, both with file:line.
- REFUTE each suspicion before reporting. Checked-and-clean goes in RULES OUT with evidence.
- Distinguish CONFIRMED (you read the whole column definition / ran it) from SUSPECTED (static reasoning).
- Do NOT pad. A concrete, high-confidence pairing beats ten speculative ones.
- It is entirely plausible this layer is actually correct (a `bytes` column may be correctly declared as `longBlob`/`binary`). If so, report that clearly with evidence — that is a valuable answer. Be honest either way.

### RETURN FORMAT (final message, exact structure)
1. `GROUND TRUTH` — the runtime TL encode/decode path for `bytes`/`string` with file:line (read `src/Core/MTProto/TL/TLSerializer.php` for packString/unpackString and report EXACTLY what packString does — does it length-prefix with a TL-style varint? does unpackString do any UTF-8 validation or trim? does it strip NUL bytes?), and which mirror tables declare an explicit charset.
2. `FINDINGS` — numbered. Each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, defect, concrete trigger, confidence, refutation check run.
3. `RULES OUT` — suspicions REFUTED, with evidence.

I'll start by orienting on the schema and the serializer ground truth.

Now the serializer ground truth and the `bytes` field enumeration.

Ground truth on the serializer is clean (byte-oriented, no UTF-8 validation, no trim, no NUL stripping). Now the mirror columns.

Significant. Now the charset declarations and the in-flight migration.

The in-flight migration makes a load-bearing claim — that `bytes` is stored as lowercase hex. I must verify that at the source before believing it.

The `bin2hex()` is gated on `$column->hex`. Let me read the gate and find which columns are actually marked.

The critical question: is `hex` actually `true` for every shipped bytes column? Let me check the resolver.

Now the key question: does the hex flag propagate to **child/nested** tables (`tf_photos_sizes.bytes`, `tf_documents_thumbs.bytes`)?

Now the decisive path: `unionDecompose` builds `tf_photos_sizes` / `tf_documents_thumbs`. Does it set hex?

Let me check the remaining column-building path (`resolveChildField`) and the model casts.

Found a candidate gap at `MirrorTableResolver.php:394`. Let me verify whether a catalog bytes child actually flows through it.

Found the gate. Now: can a `bytes` field actually reach `resolveChildField` (the un-hex'd path at line 394)?

Now the decisive test: do any catalog-declared **scalar child** fields map to a TL `bytes` field? That path (`resolveChildField`, line 394) passes no hex flag.

Now let me run the real resolver read-only to enumerate which columns carry the hex flag, and cross-check against shipped DDL.

Now the critical cross-check: declared DDL types for these 48 hex columns, and what the in-flight migration actually widens.

Major lead: `waveform` is a hex column but declared `VARCHAR(255)`, and the in-flight migration widens only `bytes`. Let me map every hex column to its DDL.

Confirmed `1366` is in the skip-list. Now let me check the text-handling angle and the remaining paths.

Important: `trim()` is applied to `file_reference`. I need to determine whether that's the hex form (safe) or raw wire binary (corrupting).

Let me confirm which form `tf_store_media.file_reference` holds — hex or raw.

The `$document` source is decisive. Let me trace it to determine hex vs raw.

This is the key lead: `$document` here is the raw update array, not the mirror. Let me verify the provenance.

The listener is explicitly a doc_id-less promptness path. Let me see whether it writes `file_reference` at all, and check the second tstore writer.

Critical: `file_reference` from the raw update array written into a utf8mb4 TEXT column. Let me confirm the raw-update provenance definitively.

The test fixture uses `base64_encode(...)` — I must determine whether the live update array carries raw binary or base64.

This is decisive. Let me confirm the DTO's declared type and whether raw binary survives the DTO/bus path.

This is the smoking gun. Let me read the full sanitizer context — this is where raw binary gets mangled.

Critical lead confirmed. Let me verify the tstore write path's byte form and the charset default.

Decisive: `fetchDocument` passes `file_reference` **raw** into a TL request. Let me confirm no hex conversion exists anywhere on that path, and check the entry points.

Docs confirm "the bus path that has raw bytes". Let me verify the write path's error handling and the `waveform` ceiling.

Let me verify the `waveform` overflow and whether the raw-byte path is actually wired.

Both writers confirmed writing raw `file_reference` into a utf8mb4 TEXT column. Let me do a final refutation pass on the mirror layer being clean.

## 1. GROUND TRUTH

**Runtime TL encode/decode — byte-exact, no text handling (`src/Core/MTProto/TL/TLSerializer.php`)**

- `packString()` `:28-43` — `strlen()` length prefix (1 byte if ≤253, else `\xfe` + 3-byte LE24), then NUL padding to a 4-byte boundary. **It is byte-length, never character-length**, and it never validates UTF-8. A `bytes` value and a `string` value with identical bytes produce identical output — **the wire format does not distinguish them at all**.
- `unpackString()` `:48-84` — returns `substr()` of exactly `$len` bytes. **No UTF-8 validation, no `trim()`, no NUL stripping, no `mb_*` call.** Verified: the file contains no `trim`/`strtolower`/`mb_`/`preg_` anywhere.
- `packInt128` `:113` / `packInt256` `:124` — raw passthrough, only length-checked.
- Consequence: **`bytes` vs `string` is decided entirely above this layer.** The serializer cannot be the source of a 1366.

**Charset — zero explicit declarations, repo-wide**

`grep -rn "charset|collation" src/Laravel/Migrations/*.php` over all **37** `Schema::create` migrations returns **nothing**. Every table inherits the DB default, i.e. `utf8mb4`. So *any* raw binary reaching any column in this schema is a 1366 candidate. No `binary`/`blob` column is declared anywhere.

**The mirror layer's actual rule — hex, and it is enforced**

`MirrorFactDecomposer::castValue()` `:631` → `$column->hex ? $this->encodeBytes($v) : $v`; `encodeBytes()` `:715-718` → `bin2hex()`. The `hex` flag is set in **three** places, all of which I verified against the live resolver:

| Column-building path | File:line | hex set? |
|---|---|---|
| union scalar param | `MirrorTableResolver.php:637` `$param->baseType()==='bytes'` | ✅ |
| scalar vector element | `MirrorTableResolver.php:543` `scalarValueColumn()` | ✅ |
| catalog base field | `MirrorTableResolver.php:926` `isBytesBaseField()` | ✅ |

I ran the real resolver against the real `.tl` (469 tables): **48 columns carry `hex=true`** — `tf_documents.file_reference`, `tf_photos.file_reference`, `tf_documents_attributes.waveform`, `tf_photos_sizes.bytes`, `tf_documents_thumbs.bytes`, `tf_chats_photo.stripped_thumb`, etc. **The mirror layer is correct.** Every mirrored `bytes` field is lowercase hex — pure ASCII, safe in utf8mb4. `MirrorBytesColumnEncodingTest` independently pins this.

---

## 2. FINDINGS

### 1 — CRITICAL · `tf_store_media.file_reference` receives **raw binary** → utf8mb4 TEXT → MySQL 1366**This is your production error.** It is *not* in the mirror layer — it is in the TStore layer, which has no hex encoding at all.

- `.tl` basis: `src/Schema/schema/sources/api_full.tl:538` — `document#8fd4c4d8 … file_reference:bytes … = Document;`
- Column: `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:59` — `$table->text('file_reference');` (no charset → utf8mb4)
- Writers, all passing the **raw decoded update array** through unchanged:
  - `src/Teleframe/Store/StoreService.php:988` (`archiveMessageMedia`) — `'file_reference' => (string) ($document['file_reference'] ?? '')`
  - `src/Teleframe/Store/StoreService.php:451` (`indexDataChannel`) — same
  - `src/Teleframe/Store/TelegramTier.php:313` (`mediaRowFromDocument`) — same, feeding `:147` and `:208`
  - lands in `EloquentStoreIndex::upsertMedia` `src/Teleframe/Store/Index/EloquentStoreIndex.php:115-118` — `DB::table('tf_store_media')->updateOrInsert(...)`, **no try/catch, no hex**

**Proof the value is raw, not hex and not base64.** The same `$document['file_reference']` is fed straight into an outbound TL request that *requires* binary:
`src/Teleframe/Store/TelegramStoreChannel.php:663` and `:1015` — `'file_reference' => $document['file_reference'] ?? ''` inside an `inputDocumentFileLocation` request. `TelegramStoreChannel.php:52` documents the `$message` input as "the direct form taking a **raw message row**". Since a hex string would corrupt every download, **the array must carry raw bytes.** There is no `hex2bin()`/`bin2hex()` anywhere in `src/Teleframe/Store/` (verified).

`docs/store.md:139` corroborates the provenance explicitly: *"takes the raw TL update array … **(the bus path that has raw bytes)**."*

**Trigger.** `document.file_reference` is arbitrary binary. Any run containing a byte ≥ `0x80` that is not a valid utf8mb4 sequence, or a NUL inside a `VARCHAR`, is rejected. Verified: `mb_check_encoding("\xff\xfe\x00\x41\xf0\x9f\x98\x80","UTF-8") === false`. A `document.file_reference` legitimately contains `0xFE`/`0xFF` lead bytes with high probability, so this fires routinely — and because the write is unguarded, it **aborts the caller's transaction** rather than degrading to a clue.

**Confidence: CONFIRMED** on every link in the chain (column type, each writer, the absence of encoding, and raw provenance via the download path). The one thing I could not run is a live MySQL insert — see the caveat below.

**Refutation check run.** I tried hard to refute this on three axes and each failed to clear it:
- *"It's hex like the mirror."* Refuted — no `bin2hex` in `src/Teleframe/Store/`; the download path would break if it were hex.
- *"It's base64 like the DTO docblock claims."* Refuted as the *write* form — `tests/Store/StoreServiceTest.php:261` feeds `base64_encode('ref-bytes')` into `archiveMessageMedia`, but that is a **test fixture**, and base64 is still ASCII so it would not raise 1366. The real caller passes the decoded update.
- *"It's protected downstream."* Refuted — `updateOrInsert` has no guard.

⚠️ **Why no test caught it:** the only test on this path (`tests/Store/StoreServiceTest.php:261`, `:306`) uses `base64_encode('ref-bytes')`, which is **valid ASCII** — it can never reproduce 1366. That is why this survives a green suite.

⚠️ **Caveat on the bus:** if the update arrived via the Redis bus, `StreamSchema::encode()` (`src/Teleframe/Bus/StreamSchema.php:57-62`) applies `JSON_INVALID_UTF8_SUBSTITUTE`, which I measured rewrites `\xff\xfe` → `efbfbd efbfbd` — **corrupting but no longer 1366**. So a 1366 points at the *in-process/raw* path (`TELEFRAME_TSTORE_LISTEN` or a handler calling `archiveMessageMedia` directly), not the bus. See Finding 2.

---

### 2 — HIGH · the Redis bus silently **corrupts** `bytes` via `JSON_INVALID_UTF8_SUBSTITUTE`

- `src/Teleframe/Bus/StreamSchema.php:57-62` — `JSON_INVALID_UTF8_SUBSTITUTE`
- docblock `:36-40` justifies it as *"Real Telegram payloads may carry invalid UTF-8 (binary in message text/entities)"* — it names message **text**, but the substitution is **payload-wide**, so `bytes` fields are hit too.
- Measured: `"fffe0041"` → `"efbfbdefbfbd0041"`. **Irreversibly lossy.** The hex that reaches the mirror downstream (`hexColumns` via `bin2hex`) is then hex-of-corrupted-bytes.

Note the interaction with Finding 1: the bus path fails *quietly* (corruption); the raw path fails *loudly* (1366). Different bugs, same column family, and the corruption one is the more dangerous because nothing raises.

**Confidence: CONFIRMED** (measured the exact encoder flags, twice: invalid sequences substituted, NUL bytes preserved).

---

### 3 — HIGH · `tf_documents_attributes.waveform` is `VARCHAR(255)` = **127 raw bytes**, and the in-flight migration misses it

- `.tl` basis: `api_full.tl:636` — `documentAttributeAudio#9852f9c6 flags:# … waveform:flags.2?bytes = DocumentAttribute;`
- Hex-flagged by the resolver (verified live): `tf_documents_attributes.waveform` is in the 48-column `hexColumns` set
- Column: `src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php:43` — `$table->string('waveform', 255)->default(DB::raw("('')"));`
- **Hex doubles the width**, so 255 chars is a **127-raw-byte** ceiling — *8× tighter* than the 2048-char `bytes` columns the in-flight migration targets.

**The in-flight migration's own docblock names `waveform` as a value that "exceed[s] [1024 raw bytes] routinely" (`:26`, `:31`, `:48`, `:69`, `:78`) — but its `COLUMNS` constant (`:365-369`) lists only `tf_documents_thumbs.bytes`, `tf_photos_sizes.bytes`, `tf_sticker_sets_thumbs.bytes`.** `tf_documents_attributes.waveform` is **not widened**. The docblock and the code disagree; the code is what runs.

**Trigger.** A voice note whose waveform exceeds 127 raw bytes → hex >255 chars → MySQL **1406**, which **is** in `MirrorFactWriter::VALUE_NOT_STORABLE_MYSQL_CODES` (`src/Schema/Mirror/MirrorFactWriter.php:351` = `[1265, 1364, 1366, 1406]`) → **row silently skipped, no exception, no log.** The document mirrors without its audio attribute and nothing says so.

**Confidence: CONFIRMED** — column type read in full, hex flag verified by running the resolver, overflow arithmetic verified, skip-list read at `:351`. I could not measure a real waveform length from a live account.

**Refutation check run.** Searched for any later migration widening `waveform`: `grep -rn "waveform" src/Laravel/Migrations/` returns exactly one hit, the `200020` create. Searched for a test pinning waveform capacity: `grep -rn "waveform" tests/` → **no hits at all**. It is unwatched.

---

### 4 — MEDIUM · `trim()` applied to a `bytes` value

- `src/Teleframe/Store/StoreService.php:757` — `$fileReference = trim((string) ($row['file_reference'] ?? ''));`
- `src/Teleframe/Store/StoreService.php:1177` (`sameReference`) — `trim(...) === trim(...)`
- `src/Teleframe/Store/TelegramTier.php:136`, `:189` — `trim(...) === ''`

On the **hex** form this is harmless (hex is `[0-9a-f]`, no whitespace). On the **raw** form — which Finding 1 establishes is what these sites actually carry — `trim()` **strips leading/trailing `\x00`, `\x20`, `\t`, `\n`, `\r`, `\x0B`**. A `file_reference` starting `0x20` loses that byte, and a reference consisting **entirely** of NULs (`"\x00\x00…"`) trims to `''` → the row is judged **not addressable** and a reclaim is refused, or `sameReference` treats two *different* documents as identical.

**Confidence: SUSPECTED** — the code is confirmed and the trigger depends on Finding 1's provenance holding, which I verified statically but could not execute end-to-end. Note this makes the 1366 fix **non-trivial**: if the column is changed to `longBlob`, `trim()` becomes an actual correctness bug, not a latent one.

---

### 5 — LOW · `fileHash.hash` / `SecureFile` hashes are not mirrored at all

`api_full.tl:1155` `fileHash#f39b035c offset:long limit:int hash:bytes`, and `:1166` `secureFile#7d09c27e … file_hash:bytes secret:bytes`. These `bytes` fields are the ones your brief specifically suspected. **Refuted as a live defect:** they appear in **none** of the 469 resolved mirror tables and **none** of the 48 `hexColumns` — the mirror simply does not carry `secureFile`/`FileHash` types. Recorded here because it is the answer to "is `SecureFileHash` mishandled": it is **not mirrored**, so it cannot be mistyped.

---

## 3. RULES OUT

| Suspicion | Verdict | Evidence |
|---|---|---|
| **`packString`/`unpackString` corrupt or normalize bytes** | **REFUTED** | `TLSerializer.php:28-84` read in full. `strlen`/`substr`/`ord`/`pack('V')` only. No `trim`, no `mb_*`, no `preg_*`, no UTF-8 check, no NUL strip. Byte-exact round trip. |
| **The mirror layer writes raw binary into a TEXT column** | **REFUTED** | `MirrorFactDecomposer.php:631` + `:715-718` hex-encode unconditionally on `$column->hex`. Ran the real resolver: 48 columns flagged, incl. `file_reference`, `waveform`, `stripped_thumb`, `bytes`. Independently pinned by `tests/Mirror/MirrorBytesColumnEncodingTest.php:153,160`. |
| **A `bytes` field can reach the un-hex'd path at `MirrorTableResolver.php:394`** | **REFUTED (latent only)** | `resolveChildField()` calls `fromShape($shape,$fieldName)` with the `$hex` default of `false` (`MirrorColumn.php:14`). I parsed `mirror-catalog.json` and cross-matched every scalar-shaped entry against its `.tl` ctor: **zero catalog scalar fields are `bytes`**. So it is unreachable today — but it is a live trap for the next catalog entry, and would silently write raw binary. Worth a guard. |
| **A `string` TL field lands in a binary/blob column** | **REFUTED** | No `binary`/`longBlob`/`blob` column is declared anywhere in `src/Laravel/Migrations/` (verified). Every column is text-typed, so the inverse mismatch is impossible today. |
| **A model casts a `bytes` field with a corrupting `hex:`/int/regex cast** | **REFUTED** | `TfPhotoSize.php:23-29` casts only `id`/`position`/`w`/`h`/`size` to `int`. `bytes` is deliberately **absent** — correct, since a hex cast would corrupt the stored hex. Same pattern in `TfDocumentThumb`, `TfPhoto`, `TfDocument`. `$guarded = []`, no accessors/mutators. |
| **Generated DTOs assume `bytes` is UTF-8** | **REFUTED** | `DocumentData.php:13` / `PhotoData.php:13` document base64 and `:23` declares `public string $fileReference`. ASCII-safe, and **no code path consumes these DTOs for the mirror or the store** — the mirror reads the decoder array directly. The docblock is stale relative to the hex rule, which is a documentation-drift risk (a future reader could "fix" the DTO to match base64 and split the encoding), but it is not a live defect. |
| **The in-flight migration's `db` reasoning is fabricated** | **CONFIRMED CORRECT** | `src/Schema/Mirror/MirrorFactDecomposer.php:626-631` is the real encode site and predates the migration. The migration does **not** edit the create files in place (`:330-338`) — correct convention. Its `COLUMNS` list (`:365-369`) genuinely covers the three `VARCHAR(2048)` columns I found. |
| **MySQL 1366 on `tf_documents_thumbs`/`tf_photos_sizes`** | **REFUTED as1366** | Those columns hold **hex**, which is ASCII. Their real failure mode is **1406** (over-length) → silent row skip, not 1366. Different error code, different severity. 1366 requires **raw** binary → which localizes the search to the TStore layer, i.e. Finding 1. |

---

## Summary

The mirror layer is **correct** and I can say so with evidence: every `bytes` field it stores is hex-encoded at a single audited site, into charset-inheriting `TEXT`/`VARCHAR` columns, which is safe because hex is pure ASCII.

Your1366 is **not** in the mirror layer. It is `tf_store_media.file_reference` (`create_tf_store_tables.php:59`), written **raw** by three writers in `src/Teleframe/Store/`, on a path the docs themselves label "the bus path that has raw bytes". It is unguarded, so it throws rather than degrading. The mirror's `bin2hex` protection is simply **not applied on this path** — `src/Teleframe/Store/` contains no hex encoding at all.

Highest-value follow-ups, in order: **Finding 1** (the actual 1366), **Finding 3** (`waveform` at 127 raw bytes, unwatched, silently skipped, and the in-flight migration's docblock already names it as too small — a real inconsistency between that file's prose and its `COLUMNS` list), **Finding 2** (silent bus corruption). Note that fixing Finding 1 by widening the column to `longBlob` would promote Finding 4's `trim()` from latent to active, so they should be fixed together.

*All commands bounded with `timeout -k 5`; no exit-124 timeouts occurred. Strictly read-only — no file was modified, no migration or `artisan teleframe:*` command run, no database touched.*
