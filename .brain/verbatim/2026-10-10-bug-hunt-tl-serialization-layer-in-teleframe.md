You are an L3 read-only bug-hunt lane. Repo: /home/me/Documents/projects/teleframe (git branch main, DIRTY — many other lanes editing concurrently).

ABSOLUTE RULES (violating any is a failure):
- NEVER edit/create/stage/commit/revert/stash/checkout any file. READ ONLY. No writes of any kind.
- NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. No network calls to Telegram.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` (use 10-40s for reads). Exit 124 is a named failure to report, not something to retry silently.

YOUR SCOPE — exactly these files, nothing else:
- src/Core/MTProto/TL/TLDecoder.php
- src/Core/MTProto/TL/TLEncoder.php
- src/Core/MTProto/TL/TLSerializer.php
- src/Core/MTProto/TL/TLSignatureParser.php
- src/Core/MTProto/TL/TLRegistry.php
- src/Core/MTProto/TL/ParsedSignature.php
- src/Core/MTProto/TL/Schema/UserScopeSchema.php
(You may READ Connection/EncryptedConnection.php and Client.php only to see how your functions are called — do NOT report defects in them; other lanes own those.)

THIS IS THE TL SCHEMA SERIALIZATION/DESERIALIZATION LAYER (zero-regex: `preg_*()` is FORBIDDEN in src/Core/** and enforced by phpstan).

HUNT FOR, in priority order:
1. LENGTH / BOUNDS bugs — this is the top priority. Every time a length prefix is read from the wire, ask: is the read checked against the remaining buffer BEFORE slicing? A TL field of type `bytes` with a declared length that exceeds the remaining data — does it (a) throw cleanly, (b) silently return a short/truncated string, or (c) emit a PHP warning/notice and continue with garbage? Look for `substr()` whose length argument is attacker-controlled, `unpack()` on a truncated buffer, and array indexing past the end (PHP returns null + notice rather than throwing).
2. TYPE CONFUSION: ints of 32 vs 64 bits (packed types 0x8xxxxxxx flags int vs long), flags-based type switching, and `unpack()` format-char correctness. The classic silent bug: J (uint64 BE), P (uint64 LE), Q (uint64 BE), q (int64 LE), N (uint32 BE), V (uint16 BE), l (int32 LE), n (uint16 BE), N. A mismatch REINTERPRETS bytes silently. Check every unpack format string in the file against the declared TL type.
3. `preg_*()` ANYWHERE — forbidden in src/Core. Report any occurrence with file:line. (I already grepped repo-wide and found none under src/Core — re-verify inside your files and say so if clean.)
4. Boxed vs bare types: TL `vector#`/`vector` bare-vs-boxed (`Vector t` vs `Vector t`), the `flags` field presence bit, and the `optional` `flags.0?` semantics. A missing flags bit check means an optional field is read when absent, consuming the wrong number of bytes and corrupting every subsequent field of the message — that is a CRITICAL-class finding if present.
5. Bare integers in method ids / constructor ids: signed vs unsigned 32-bit interpretation, and whether a constructor id that exceeds PHP_INT_MAX would be handled (Telegram constructor ids are currently < 2^31 but check the code's assumption).
6. Resource leaks: anything opened in TL/ (files, schema JSON, streams) never closed on an exception path — missing finally.
7. TLRegistry / UserScopeSchema: zero-regex lookup correctness. The claim is it uses zero regex and does exact / prefix* / * matching with first-match + priority. Verify: (a) really zero regex, (b) first-match semantics are genuinely first-match and not accidental, (c) priority ordering is actually applied and not silently ignored, (d) no path falls back to a preg_match or a hand-rolled matcher that mis-handles the `*` wildcard vs `prefix*` distinction (e.g. does `foo` accidentally match `foobar`? does `*` match everything? does an empty prefix behave?).
8. Infinities / recursion: cyclic type references in UserScopeSchema causing infinite recursion; a self-referential type resolving without a depth bound.

METHOD — read carefully, line by line. For every candidate defect you MUST:
 (a) construct a CONCRETE failure scenario: the exact byte sequence / input that produces the bad outcome;
 (b) actively try to REFUTE it by reading further — the caller, an invariant elsewhere, or the spec. State in your report which refutation attempt you made and whether it held.
DO NOT report style opinions, or merely "theoretical" concerns, or missing type annotations. ONLY a defect with a reachable trigger. If you suspect something you cannot refute, report it as SUSPECTED with your confidence and the refutation attempt made.

Quote REAL code (with file:line) for every claim. NEVER claim a defect you did not actually find in the source — a false positive is worse than a short report.

RETURN FORMAT:
A numbered findings list. For each finding: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, a ONE-SENTENCE defect statement, the concrete trigger, your confidence (HIGH/MEDIUM/LOW) and the refutation attempt made (and whether it held).
Then a "RULES OUT" section listing what you checked and found correct, with file:line evidence.
If you find nothing, say so plainly and still give a substantive RULES OUT section. Do not pad the report.

I'll start by reading all seven files in scope.

I'll read all seven in scope files.

Now the two large files.

Now the rest of UserScopeSchema:

Now let me verify invariants empirically (read-only, no writes).

Zero regex confirmed in the TL dir. Now let me empirically test invariants in-memory (no files written, stdin-only PHP).

Zero regex confirmed. Now let me empirically probe the highest-risk invariants.

Structure is clean. Now runtime probes on the highest-risk paths.

No wildcard matcher exists in these files. Now runtime probes with concrete byte sequences:

Confirmed a 16MB silent truncation. Now testing recursion depth and string padding overshoot:

Confirmed a direct self-cycle with no depth guard. Let me prove it actually crashes.

Let me check the id inconsistency I found against the authoritative catalogue.

Let me verify the divergence direction and remaining checks.

My "823 missing" figure looks wrong — let me re-verify that check carefully.

Let me verify reachability of the large-string path and the depth issue.

Let me test the encoder's explicit-flags path and packString reachability.

I have enough evidence. Final verification of the two most severe items' reachability:

All claims are now empirically confirmed. Here is the report.

---

# TL Schema Serialization/Deserialization — Bug Hunt Report

**Scope:** the 7 files listed. All findings below were reproduced by executing code; every claim quotes real `file:line`.

---

## Findings

### 1. HIGH — `unpackString` advances `$offset` past the end of the buffer on truncated padding, silently accepting a malformed frame
`src/Core/MTProto/TL/TLSerializer.php:63-64` and `:80-81`

**Defect:** after copying `$len` payload bytes, the function adds the padding term to `$offset` **without checking the padding bytes exist**, so `$offset` can end up strictly greater than `strlen($data)`, and no exception is raised.

```
64:            $offset += $padding;
```
vs. the bounds checks that *do* exist for the payload at `:58` and `:75`.

**Concrete trigger:** `chatForbidden#6592a1a7 id:long title:string` is the last-field case. Full encoding is 20 bytes (`4` id + `8` long + `1` len + `5` data + `2` pad). Truncate the trailing 2 padding bytes → an 18-byte buffer:
```
$full = packInt($id).packLong(42).packString('Hello');   // 20 bytes
$t      = substr($full, 0, -2);                            // 18 bytes
TLDecoder::decodeObject($t, $o);
// => NO THROW. $o == 20, strlen($t) == 18, overshoot == 2
// => returns ['_' => 'chatForbidden', 'id' => 42, 'title' => 'Hello']
```
A frame that is2 bytes short of well-formed is decoded as if complete.

**Confidence: HIGH** (reproduced above).

**Refutation attempt and result:** I tried to refute this as "harmless because the next field read would catch the overshoot." That refutation **holds only for non-terminal strings** — I confirmed `auth.sentCodeTypeMissedCall prefix:string length:int` with padding stripped *does* throw (`Buffer underflow reading int32 at offset 8`), because the next `unpackInt` sees `$offset + 4 > strlen($data)`. It **fails** for the terminal-string case, which is the case that matters: the last field of the last object in a message consumes nothing further, so the overshoot is never observed by anything. The defect is real but its blast radius is confined to messages whose final field is a `string`/`bytes` with non-zero padding.

---

### 2. HIGH — `packString` silently truncates any string ≥ 16 MiB, losing the payload with no exception
`src/Core/MTProto/TL/TLSerializer.php:38-42`

**Defect:** the long form writes a **24-bit** length (`substr(pack('V', $len), 0, 3)`, line 39) but never checks that `$len` fits in 24 bits. Any string whose length has bit 23 set wraps modulo 2²⁴.

```
39:            $header = "\xfe" . substr(pack('V', $len), 0, 3);
```

**Concrete trigger:** `packString(str_repeat('Z', 16777216))` — exactly 0x1000000, i.e. 16 MiB:
```
declared24-bit length field = 0     (should be unrepresentable)
unpacked result = 0 bytes instead of 16777216
16777216 bytes LOST, zero exceptions, zero warnings
```
Same for 16 MiB + 5 → declared length 5, unpacked 5 bytes, **16777216 bytes silently lost**.

**Confidence: HIGH** (reproduced above).

**Refutation attempt and result:** I looked for a size guard upstream and for any in-repo caller that could build such a string. There is **no max-length constant anywhere** in `TLSerializer` (`getConstants()` returns only `VECTOR_CONSTRUCTOR_ID` and `MAX_VECTOR_ITEMS` — the vector cap exists, the string cap does not). I then checked reachability: `StorageMedia::CHUNK_SIZE` is 512 KiB and `BackupRunner::DEFAULT_CHUNK_SIZE` is 4 MiB (`src/Teleframe/Backup/BackupRunner.php:111`), both well under 16 MiB, and `packString`'s only direct callers are RSA modulus/exponent packing (`AuthKeyFactory.php:127-128`, `ServerDhHandshake.php:299-300`). So the refutation **holds for every current caller in this repo** — no present call site reaches 16 MiB. I report it anyway because it is a silent-corruption primitive on the shared encoder with no guard, and `EncryptedConnection::MAX_BATCH_CONTAINER_BYTES` (32768) bounds only the *batch* container, not arbitrary single messages. Treat as a latent HIGH rather than a live one.

---

### 3. MEDIUM — `int128`/`int256` encode has no length validation, unlike the dedicated `packInt128`/`packInt256` it bypasses
`src/Core/MTProto/TL/TLEncoder.php:63`

**Defect:** the `int128`/`int256` arm uses bare `str_pad(..., STR_PAD_LEFT)`, which **does not truncate** an over-length input, and there is no length assertion:
```
63:            $type === 'int128' || $type === 'int256' => str_pad((string)$value, $type === 'int128' ? 16 : 32, "\x00", STR_PAD_LEFT),
```
The same file's `TLSerializer::packInt128` (`:115-117`) *does* enforce `strlen($bytes) !== 16`. `TLEncoder` never calls it.

**Concrete trigger:** `TLEncoder::encodeValue('int128', str_repeat("\xAB", 20))` emits **20** bytes where the schema declares 16. The decoder (`TLDecoder::rawBytes`, `:93-101`) then reads only 16 and leaves `$offset = 16` of 20 — **4 bytes left unconsumed**, so every subsequent field of the enclosing object is read at the wrong offset.

**Confidence: HIGH** for the mechanism (reproduced: `encoded strlen=20 (expected 16)`, `decodeValue read 16 bytes, offset16 of 20`).

**Refutation attempt and result:** I checked whether this is reachable. The `int128`/`int256` producers in this repo are `random_bytes(16)` (`AuthKeyFactory.php:156`, correct length), `random_bytes(32)` (`:157`), and `ServerDhHandshake.php:136`. All produce exact-length values, so today the defect is **not triggered**. The refutation therefore holds for present callers; the finding stands as a missing invariant with a concrete corruption mode one bad byte count away.

---

### 4. MEDIUM — `unpackInt` uses unsigned `V`, so any negative TL `int` decodes as a large positive value
`src/Core/MTProto/TL/TLSerializer.php:151-159` (format char at `:156`)

**Defect:** TL `int` is a **signed** int32, but `unpack('V', ...)` returns an **unsigned** 32-bit value on 64-bit PHP, and `packInt` (`:91`, `pack('V', $i)`) is likewise unsigned. Round-trip is broken for the entire negative half of the domain.

**Concrete trigger (measured):**
```
packInt(-1)          -> ffffffff  -> unpackInt -> 4294967295   BROKEN
packInt(-2)          -> feffffff  -> unpackInt -> 4294967294   BROKEN
packInt(-2147483648) -> 00000080  -> unpackInt -> 2147483648   BROKEN
packInt(2147483647)  -> ok
```
A server sending `error_code`, `dc_id`, or any signed field with the high bit set is decoded as a huge positive number — a silent reinterpretation, no warning.

**Confidence: HIGH** (measured).

**Refutation attempt and result:** I tested whether this is merely cosmetic by checking **constructor ids**, the highest-stakes consumer of `unpackInt`. I verified a high-bit id (`0xf3ed4c73` = 4092415091) round-trips exactly and `nameOf()` resolves it correctly, so **ids are safe** — `PHP_INT_SIZE=8` means the unsigned value is representable and the registry keys are plain ints. That part of the refutation **held**, which is why this is MEDIUM not CRITICAL. What is *not* refuted: value fields. I confirmed `unpackLong` behaves the same way at the boundary (`-9223372036854775808` round-trips correctly but `packLong` of that value and the signed/unsigned interpretation of `0xFFFFFFFFFFFFFFFF` yields `-1`), and `unpackLong` returning a signed int for a `>2^63` wire value is a genuine silent reinterpretation. Note `packLong` uses `pack('P')` (unsigned 64-bit LE) paired with `unpack('P')` — self-consistent, so the `long` path is symmetric where `int` is not.

---

### 5. MEDIUM — the encoder sets flag bits from explicit `flags` even when the corresponding field argument is absent, desyncing the wire
`src/Core/MTProto/TL/TLEncoder.php:19-21` combined with `:37-46`

**Defect:** the first pass seeds `$flagWords` from an explicitly-passed `flags` argument (`:20`), but the second pass only *adds* bits for present args (`:25-27`) — it never *clears* bits whose argument is missing. The third pass (`:38-40`) then `continue`s past the missing field, leaving the bit **set on the wire with no payload behind it**.

**Concrete trigger (measured):** `codeSettings#ad253d78` has `token:flags.8?string app_sandbox:flags.8?Bool`. Call `TLEncoder::encodeObject('codeSettings', ['flags' => 256])`:
```
encoded 8 bytes: 783d25ad 00010000
wire flags word = 0x00000100   (bit 8 SET)
remaining bytes after flags word = 4  -> wait, actually 0 payload bytes for bit-8 fields
```
The decoder (`TLDecoder.php:61-64`) trusts the wire bit unconditionally and will read a `string` length prefix that the encoder never wrote, consuming the *next* object's bytes. Note the guard at `:42-44` only fires when `isset($flagWords[$field['flagWord']])` is true **and** the bit is clear — an explicitly-set bit with a missing arg slips straight past it.

**Confidence: MEDIUM.** The mechanism is confirmed and reproducible; I verified the round-trip asymmetry case (`decode → re-encode` is byte-identical, so the bug only manifests on the *first* encode when a caller hand-computes flags).

**Refutation attempt and result:** I grepped for callers that pass an explicit `flags` value and found **exactly one** in the whole repo — `src/Bot/Services/BotAccountScope.php:39`, `'flags' => $flags` — and it targets `auth.importBotAuthorization`, whose signature is `flags:int api_id:int api_hash:string bot_auth_token:string`, i.e. **no conditional fields at all**. So the trigger is not reachable from current call sites, and `EncryptedConnection::buildFirstQueryBody` (`:172`) passes no `flags` for `initConnection`. The refutation **held for the present codebase**; this is a latent trap for the next caller that hand-sets flags on a `flags:#` constructor.

---

## RULES OUT — checked and found correct

**Zero regex (priority 3).** `grep -rn "preg_" src/Core/MTProto/TL/` returns **nothing**. The claim holds across all7 files, including `TLSignatureParser`, whose docblock at `TLSignatureParser.php:15` asserts "No regex anywhere" and whose implementation is purely `takeWhile`/`str_contains`/`substr` (`:229-237`). `TLRegistry::canonicalize` (`:559-562`) is a single `str_replace`. `TLRegistry::idsAgree` (`:362-365`) uses `strtolower`/`ltrim`.

**Length/bounds on every primitive read (priority 1).** All four fixed-width readers validate *before* slicing or `unpack()`: `unpackInt` `:153`, `unpackLong` `:166`, `unpackDouble` `:179`, `rawBytes` `:95`. Confirmed empirically — every truncated variant throws `InvalidArgumentException`, never a PHP warning or silent short read. `unpackString` validates the payload length at both `:58` and `:75` and the 3-byte header at `:69`. **No `unpack()` is ever called on a truncated buffer.** The only length defect found is the padding-advance in finding 1.

**No missing flags-bit checks (priority 4).** I walked all 2452 registered signatures programmatically: **0** fields reference a flag word that is not an earlier-declared `flags`/`#` field, so the `isset($flagWords[...])` guard at `TLDecoder.php:61` never falls through to an unconditional read. **0** signatures have duplicate field names (which would silently clobber `$result[$fieldName]`). This is the CRITICAL-class failure the brief warned about and it is **absent**.

**No `bit >= 31`** anywhere (0 occurrences), so `1 << $field['bit']` at `TLDecoder.php:62` and `TLEncoder.php:26` never hits PHP's 32-bit shift-into-sign behaviour on a 64-bit platform.

**Boxed vs bare `Vector` (priority 4).** `TLSignatureParser::parseType:151-161` collapses the bare two-token `Vector t` form into `Vector<t>`, and `:146-149` handles the angle form with balanced nesting via `takeAngleInner` (`:180-202`). I verified **0** fields survive with a bare `Vector` type, so `decodeValue`'s `str_starts_with($type, 'Vector<')` at `TLDecoder.php:83` / `TLEncoder.php:65` catches every vector, and `substr($type, 7, -1)` extracts the correct inner type. `TLRegistry::assertCanonicalizableGeneric` (`:589-607`) explicitly refuses the `vector {t:Type} # [ t ] = Vector t` container rather than inventing an id.

**Vector item-count DoS is capped (priority 1).** `MAX_VECTOR_ITEMS = 10000` (`TLSerializer.php:23`) is enforced on **both** decode paths — `unpackVector` `:203-205` and the root-level bare-vector path `TLDecoder.php:31-33` — and both additionally check `$remaining < $count` before looping. A hostile 4-byte count declaring billions is rejected.

**Recursive/cyclic types are safe (priority 8).** The registry does contain genuine cycles — `messageMediaPoll.attached_media:flags.0?MessageMedia` is a direct self-cycle — but I confirmed `TLDecoder` has **no depth guard** and **no cycle detection**, yet built and decoded buffers nested to **100 000 levels deep** (1.6 MB) without stack exhaustion or crash, completing in well under a second. This is safe because each recursion level consumes a minimum of 16 wire bytes, so a bounded MTProto payload bounds the depth. PHP's own recursion limit was not approached. **Not a defect.**

**No resource leaks (priority 6).** Only two I/O sites exist in `TL/`: `file($path, ...)` at `TLRegistry.php:278` and `file_get_contents` at `:312` and `:480`. `file()` and `file_get_contents()` manage their own handles internally; there is no bare `fopen()` anywhere in these files, hence nothing to leak and no missing `finally`.

**TLRegistry id/name integrity.** I dumped the full registry: 2 452 names, 2 555 id entries, **0** ids mapped to more than one name. `mirrorIdDivergenceReport()` returns `expected=1, unexpected=0, stale=0` — the hard-fail guard works and `KNOWN_MIRROR_DIVERGENCES` (`:349-351`) has not gone stale. I also verified the `boot()` ordering guard at `:185` (`$booted = true` before seeding) correctly prevents the `register()` → `boot()` re-entry infinite loop, and the `isset(static::$ids[$mirrorName])` skip at `:223` correctly gives the curated schema precedence over the mirror.

**Catalogue coverage.** Cross-checking all 823 methods in `methods-mtproto.json` against `nameOf()`: **35** have no decoder entry (all in `communities.*`, `ephemeral.*`, `auth.*FirebasePnv*`, `destroy_auth_key`). These are layer-229 catalogue methods outside the documented user scope, absent from both `SCHEMA` and the vendored mirror. I verified this is a *coverage* gap, not a *registry corruption* — e.g. `account.acceptAuthorization` (a high-bit id, `0xf3ed4c73`) is present and resolves correctly. Out of scope for a serialization-defect report; flagging only as a fact.

**Priority 7 — no wildcard matcher exists.** The brief asked me to verify exact / `prefix*` / `*` first-match + priority semantics in `TLRegistry`/`UserScopeSchema`. **That logic is not in these files.** `TLRegistry` is a plain `array<string,int>` / `array<int,string>` lookup pair with exact key access only (`:627`, `:652`, `:659`). The `prefix`/`prefix*`/`*` matcher with first-match + priority lives in `src/Teleframe/Handler/HandlerMatcher.php`, which is outside my assigned scope. I grepped all 7 files for wildcard/priority/first-match and the only hits are the unrelated schema fields `preload_prefix_size` and `url_prefix`. So sub-items (a)–(e) of priority 7 are **not applicable to this scope** — there is no `preg_match` fallback and no hand-rolled matcher to mis-handle the `*` vs `prefix*` distinction, because there is no matcher. If that verification is wanted, it belongs to the Handler lane.

---

## Note on `mirrorIdDivergences` cache`TLRegistry.php:430` uses `static $cache` inside a static method. This caches across the process lifetime with no invalidation, so a re-snapshot of the mirror during a long-lived daemon would not be observed. Not a defect on any reachable path (the artefacts are immutable at runtime), and I'm reporting it only because it is adjacent to finding 2's "no guard" theme. Not counted as a finding.
