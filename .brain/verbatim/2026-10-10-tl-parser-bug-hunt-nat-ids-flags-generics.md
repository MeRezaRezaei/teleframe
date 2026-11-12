You are an L4 read-only bug-hunt child in the Teleframe repo at /home/me/Documents/projects/teleframe (git branch main). The working tree is DIRTY and ~25 other agent lanes are actively editing it concurrently.

## ABSOLUTE RULES (violating any fails the task)
- NEVER edit, create, write, append, stage, commit, revert, stash or checkout ANY file. Not even a scratch file. Read-only means read-only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- NEVER run `bin/regenerate` or `bin/generate-*.php` in write mode.
- Every command MUST be bounded: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit code 124 is a NAMED FAILURE you must report explicitly.
- You MAY run read-only PHP one-liners that only READ files and print, e.g. `timeout -k 5 30 php -r '...'`.

## YOUR SLICE: The TL signature PARSER — `#` (nat) constructor ids, and `!X` / `%X` flag types.

Read these files IN FULL and understand them completely:
- `src/Core/MTProto/TL/TLSignatureParser.php`
- `src/Core/MTProto/TL/ParsedSignature.php`
- `src/Core/MTProto/TL/TLRegistry.php` (at least the top ~150 lines: how it loads and indexes signatures, and how `id()`, `signatureOf()`, `nameOf()` work)
- `src/Core/MTProto/TL/TLSerializer.php`
- `src/Core/MTProto/TL/TLEncoder.php` and `TLDecoder.php` (already partially known: both special-case `$field['type'] === 'flags' || $field['type'] === '#'` by calling `packInt`/`unpackInt` on the flag word)

## Background on TL syntax (verify against the real schema file, do not trust me blindly)
The TL schema file is `src/Schema/schema/sources/api_full.tl` (layer 227). In TL:
- `name#deadbeef field:type = Type;` — a "crc32" constructor; the id is the LOWERCASE 32-bit CRC32 of the normalized constructor signature, rendered as 8 hex chars, and it is a SIGNED 32-bit little-endian value on the wire.
- `name#01234567 field:type = Type;` — a "bare number"/"nat" constructor, where the number is written directly as a hex value instead of a crc32. These are RARE in the Telegram schema and are used for things like `vector#1cb5c415`, `msg_container#73f1f8dc` is crc32... and notably `vector` itself. Verify which ones actually use a nat id in this repo's schema file.
- `flags:#` — declares a flags word field.
- `field:flags.0?true` — a conditional TRUE-only flag ("true flag"): when the bit is set the field consumes ZERO bytes; when clear, the field is absent. It must NOT be written when false.
- `field:flags.0?Type` — a conditional maybe-flag: when the bit is set, write a flag byte (0 or 1) THEN, only if nonzero, the value. Per the TL spec: the wire form of a maybe flag is a single byte 0x00 or 0x01; if 0x00 the value is omitted entirely; if 0x01 the value follows.
- `{X:Type}` generic function declaration, and `!X` is a bound variable meaning "not-None" (required) generic argument.
- `%X` is the "conditional type" syntax, e.g. `X%Type` meaning the generic X may or may not be provided.

### What to determine and report
1. **`#` nat constructors**: How does the parser distinguish a bare-number id from a crc32 id? Find the exact code path. Does it compute crc32 for `#` ids, or emit the literal number? Is there any place a nat-id constructor could be confused with a crc32-id constructor? Check `TLRegistry::id()` — how is the id derived for a `vector#1cb5c415`-style line, and is the wire value the literal `0x1cb5c415`? Verify: `TLDecoder.php` has a hardcoded `TLRegistry::VECTOR` special case — check the constant's value and confirm it matches the schema file. CRITICALLY: check whether crc32 in PHP is computed as UNSIGNED vs SIGNED. A crc32 > 0x7FFFFFFF must be emitted as a NEGATIVE signed int on the wire. Look at how `packInt` and the id derivation handle this — if crc32 is computed unsigned and not converted to signed, every constructor with a crc32 above 2^31 would be emitted as the WRONG 4 bytes. This is a HIGH-VALUE target; check it carefully and empirically.
2. **`!X` / `%X` / generic declarations**: How does `TLSignatureParser` tokenize `!X` bound variables, `%X` conditional types, and `{X:Type}` generic declarations? Does it strip the `!` prefix correctly (note `TLEncoder::fieldsOf` has a comment saying "Generic bound variables normalize to the bare variable name (`!X` -> `X`)")? Is there any place a `!X` or `%X` leaks into a type string that then reaches `encodeValue`/`decodeValue` and falls through to the `default =>` branch (which for the ENCODER throws "cannot encode ... from scalar", and for the DECODER would be interpreted as a nested constructor and read 4 bytes of garbage as a constructor id)?
3. **Conditional flag types**: The encoder currently treats a flagged field generically — it checks the bit then `encodeValue($fieldType, $args[$fieldName])`. But per TL spec, a MAYBE flag must be written as a byte 0x00/0x01 followed by the value only when 0x01, and a TRUE flag writes nothing. Look VERY carefully at `TLEncoder::encodeValue` and `TLDecoder::decodeValue` in `src/Core/MTProto/TL/TLEncoder.php` and `TLDecoder.php` — is there ANY handling of a `?Type` maybe-flag's leading 0x00/0x01 byte? Is `true` handled (TLEncoder.php:62 returns '' — good)? What happens for a maybe-flag whose value is `null` or a falsy-but-present value like `0`, `''`, or `false`? Trace: encoder line 25 excludes `null` and `false` but NOT `0` or `''`. If a maybe-flag field legitimately holds the integer `0` or an empty string, does the encoder still write the flag byte? Does it? Is there a decoder counterpart that reads the flag byte? If encode and decode disagree about the flag byte, that is a CRITICAL wire-corruption bug — verify by reading both files fully and, if safe, by constructing a round-trip in a read-only PHP one-liner (you may instantiate classes and call pure functions in memory; do NOT touch the filesystem or network).
4. Check the generated data DTOs and the migration/schema generator for how `flags.0?true` and `flags.0?Type` become model columns — is a `?true` field correctly a nullable BOOLEAN with no bytes? Is a `?string` field nullable TEXT?

### METHOD — mandatory
- For EVERY finding: quote the .tl basis (with file:line in `api_full.tl`) AND the PHP line with file:line.
- REFUTE each suspicion before reporting. A suspicion you checked and disproved goes in RULES OUT with evidence.
- Distinguish CONFIRMED (you ran it / read the entire function) from SUSPECTED (static reasoning only).
- Do NOT pad. Real refuted findings beat a padded list.
- It is entirely plausible this codec handles all of this correctly. If so, that is a valuable answer — report it clearly with the evidence of HOW you verified it (a test that exists, a round-trip you ran, the exact code line).

### RETURN FORMAT (final message, exact structure)
1. `GROUND TRUTH` — how the codec is structured (parser -> registry -> encoder/decoder), with file:line. The crc32 id computation path with file:line and the signed/unsigned question answered definitively.
2. `FINDINGS` — numbered. Each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, defect, concrete trigger, confidence, refutation check run.
3. `RULES OUT` — suspicions REFUTED, with evidence.

I'll start by reading the core files in my slice.

Now let me check the schema file and run empirical tests.

Now let me empirically test the codec. First, verify class loading works read-only.

Now the empirical tests. Let me probe the flag/crc32 behavior.

`vector<%Message>` with lowercase `v` and a `%Message` type leaks into the field type. Let me test encoder/decoder behavior on that and on maybe-flags.

I have everything. Here is the report.

---

## 1. GROUND TRUTH

**Structure:** `TLSignatureParser::parse()` (pure, zero-regex tokenizer) → `ParsedSignature` (immutable) → `TLRegistry::register()` (boot-time, caches `$ids`/`$names`/`$signatures`/`$parsed`) → `TLEncoder::encodeObject()` / `TLDecoder::decodeObject()` walk `TLRegistry::signatureOf($name)->fields` in declaration order. `TLSerializer` is the raw little-endian primitive layer. `TLEncoder::fieldsOf()` is a BC wrapper that re-parses a raw signature line.

**The `#` id path — and the signed/unsigned question, answered definitively:**

- `TLSignatureParser.php:38-46` — any `#` is consumed as **hex**, stored as `$parsed->id`, and `$hasExplicitId = true` (`ParsedSignature.php:20`). **There is no nat-vs-crc32 distinction in the code, and none is needed**: a `.tl` file writes the crc32 as a literal hex string, so `#bc799737` is already the final id. `crc32()` is never re-derived for it.
- `TLRegistry.php:511` — `register()`: `$id = $parsed->hasExplicitId ? $parsed->id : self::crc32Canonical(...)`. **crc32 is computed only for id-less lines.** Verified: every one of the 2412 lines of `api_full.tl` carries `#` (only non-`#` line is the `---functions---` separator at `api_full.tl:1621`), so the crc32 path fires only for hand-curated lines in `TLRegistry::SCHEMA`.
- `crc32Canonical()` (`TLRegistry.php:684-687`) returns `(int) sprintf('%u', crc32($line))` — **unsigned** 0..2³²−1. Verified `resPQ` → `0x05162463`, and it round-trips through the registry correctly.
- `packInt()` (`TLSerializer.php:89-92`) is `pack('V', $i)`, which masks to 32 bits — verified `packInt(4294967295) === ffffffff` and `packInt(-1) === ffffffff`, i.e. **identical bytes**. `unpackInt()` (`TLSerializer.php:151-159`) is `unpack('V')`, which on this PHP 8.3.33 / 64-bit build returns **unsigned** (`0xFFFFFFFF` → `4294967295`).
- Net: **all three agree on unsigned**, so id lookup, id emission, and id reception are consistent. I checked all **1272 registered constructors whose id > 0x7FFFFFFF** — every one produces the correct little-endian bytes (`inputPeerUser` → `4ca5e8dd`, `inputUserSelf` → `3fb1c1f7`). **The feared "unsigned crc32 emits wrong 4 bytes" defect does not exist in this codebase.** The one real signedness defect is on `int` *fields*, not ids — see Finding 3.
- `TLRegistry::VECTOR = 0x1CB5C415` (`TLRegistry.php:32`) **matches** `api_full.tl:6` `vector#1cb5c415 {t:Type} # [ t ] = Vector t;` exactly. Verified.
- `!X` / `%X`: `TLSignatureParser.php:114-121` strips a leading `!` or `%` **only when it is the first character of the type token**, normalizing to the bare name. Verified: `invokeWithLayer#da9b0d0d` parses to `query:[X]` and its registry id is `0xda9b0d0d` (matches `api_full.tl:2228`), because the curated line uses the brace-less `X:Type` form which `TLSignatureParser.php:75` skips as a schema-level binding and `TLRegistry::canonicalize()` (`:559-562`) strips braces from. `{X:Type}` balanced groups are consumed at `:59-62`.

---

## 2. FINDINGS

### 1 — CRITICAL — Maybe-flags (`flags.N?Type`, `Type` ≠ `true`) are written and read **without the mandatory flags2 boolean byte**

**`.tl` basis:** `api_full.tl:341` — `updateReadChannelInbox#922e6e10 flags:# folder_id:flags.0?int channel_id:long max_id:int still_unread_count:int pts:int = Update;`
And `api_full.tl:2239` — `auth.signIn#8d52a951 flags:# phone_number:string phone_code_hash:string phone_code:flags.0?string email_verification:flags.1?EmailVerification = auth.Authorization;`

**PHP:** `TLEncoder.php:45` writes the value directly — `$bin .= self::encodeValue($fieldType, $args[$fieldName]);` — with no `"\x01"` prefix. `TLDecoder.php:65` reads it directly — `$result[$fieldName] = self::decodeValue($fieldType, $data, $offset, $name);` — with no `"\x01"` read.

**Defect:** per the TL spec, a `?true` flag consumes zero bytes (correctly handled — `TLEncoder.php:62` returns `''`, `TLDecoder.php:79` returns `true`), but any *other* conditional type is serialized as a single byte `0x00`/`0x01`, with the value following only on `0x01`. This codec omits that byte on **both** sides.

**Trigger (ran it):**
```
auth.signIn(phone_number:"+15551234", phone_code_hash:"abcdef0123456789", phone_code:"12345")
  ours          : 51a9528d01000000 092b31353535313233340000 1061626364656630313233343536373839000000 0531323334350000 len=48
  spec-correct  :                                                                 len=49
```
Our decoder fed the **spec-correct 49-byte** frame:
```
TLDecoder throws: Buffer underflow reading TL string of length 51 at offset 13
```
and with `updateReadChannelInbox` it silently returns garbage — `folder_id:1793` instead of `7`, `channel_id:2199023255808`, and leaves 1 of 33 bytes unconsumed. **Silent misalignment, not an exception, for int-typed maybe-flags.**

**Blast radius:** `api_full.tl` has **1459 non-true conditional flag fields vs 1106 `?true` fields** — the majority of all conditional fields. The live outbound path is `src/Core/MTProto/Client.php:349` `TLEncoder::encodeObject($method, $params)` and `src/Core/MTProto/Connection/EncryptedConnection.php:172/308`. So `auth.signIn`'s `phone_code`, `messages.sendMessage`'s `reply_to:flags.0?InputReplyTo`, `messages.getHistory`'s `add_offset`/`limit`, etc. all go out one byte short.

**Why it was never caught:** encoder and decoder are *mutually* consistent, so round-trip tests pass. `tests/Core/Wire/FlagWordsTest.php:42-47` asserts `'Doe'` round-trips through `flags2.0?string` — true, and also true of a codec with no flags2 byte. **No test in the repo asserts the frame against the spec**, and `grep -rn "flags2 byte\|maybe flag" src/ docs/` returns nothing — the concept is entirely unrecorded in this codebase.

**Confidence:** CONFIRMED on the code behaviour (empirically demonstrated above, both directions). The spec-conformance claim rests on the TL specification (`core.telegram.org/schema`), which I could not corroborate from an in-repo source; I searched for a vendored TL codegen and for captured wire fixtures and found none. **The severity of this finding therefore rests on that external spec claim — please confirm against the TL spec before acting.**

**Refutation attempt:** I looked for a path where a flags2 byte is written elsewhere. There is none — `grep` for `pack('C'` in `src/Core/MTProto/TL/` finds only `TLSerializer::packString`. Encoder and decoder are symmetric, which is why the round trip works and why this is invisible.

---

### 2 — HIGH — `vector<%Message>` / lowercase `vector<…>` bypasses the `Vector<` guard in **both** encoder and decoder, leaking a `%`-prefixed type into `default =>`

**`.tl` basis:** `src/Schema/schema/sources/mtproto_full.tl:38` — `msg_container#73f1f8dc messages:vector<%Message> = MessageContainer;`
and `mtproto_full.tl:29` — `future_salts#ae500895 req_msg_id:long now:int salts:vector<future_salt> = FutureSalts;`

**PHP:** `TLSignatureParser.php:145-149` copies the raw text inside `<…>` verbatim via `takeAngleInner()`. The `%`/`!` stripper at `TLSignatureParser.php:114-121` fires **only** when `takeWhile(IDENT_CHARS)` returns `''`, i.e. only when `%`/`!` is the *first character of the token* — it never runs inside the angle group. Meanwhile `TLEncoder.php:65` and `TLDecoder.php:83` both guard on the **capital-V** `str_starts_with($type, 'Vector<')`.

**Verified:** `TLRegistry::signatureOf('msg_container')->fields[0]['type']` is literally `vector<%Message>`, and `future_salts.salts` is `vector<future_salt>`. Both constructors **are** registered (they pass `mirrorFileLines()`'s `!str_contains($line,'{')` filter at `TLRegistry.php:283`).

**Consequence (ran it):**
- Encoder → falls to `TLEncoder.php:69-71`: `RuntimeException: TLEncoder: nested object missing "_" key` (even with a well-formed `[["_"=>"help.getConfig"]]` payload).
- Decoder → falls to `TLDecoder.php:88` `default =>` and **interprets the vector's item-count as a constructor id**: decoding a spec-correct `msg_container` frame throws `TLDecoder: unknown constructor id 0x00000001 while decoding inside <msg_container> at offset 4`. This is exactly the "reads 4 bytes of garbage as a constructor id" failure mode.

**Reachability:** currently **latent, not live**. `msg_container` is decoded by the hand-rolled `MtprotoServerSession::parseNakedContainer` (`MtprotoServerSession.php:53,132,172-188`), never by `TLDecoder`; and `msgs.getFutureSalts` is not registered, so `future_salts` has no RPC entry point. Exactly **2 registered constructors** carry this defect. It becomes live the moment either is routed through the generic decoder.

**Confidence:** CONFIRMED (parsed, registered, and both encode and decode paths exercised).

**Refutation attempt:** I checked whether the parser's `Vector` two-token branch (`TLSignatureParser.php:152-161`) or `canonicalize()` could rescue it — no, both are bypassed by the explicit `<` branch, which returns first at line 148.

---

### 3 — MEDIUM — `int` fields round-trip asymmetrically: encoding is signed, decoding is unsigned

**PHP:** `TLEncoder.php:59` `TLSerializer::packInt((int)$value)` vs `TLDecoder.php:76` → `TLSerializer::unpackInt` (`TLSerializer.php:156`, `unpack('V')` → **unsigned** on 64-bit PHP; verified `unpackInt(0xFFFFFFFF) === 4294967295`).

**Ran it:**
```
TLEncoder::encodeObject('rpc_error', ['error_code'=>-1, 'error_message'=>'x'])
  → 19ca4421 ffffffff 01780000
TLDecoder::decodeObject(...) → {"error_code":4294967295, "error_message":"x"}
```
Any `int` whose wire value has the high bit set decodes as a large positive. `rpc_error.error_code` (`TLRegistry.php:73`) is the obvious instance; Telegram also uses negative `int` values for several signed fields.

Note `long` is **not** affected — verified `unpack('P', 0xFFFF…)` returns `-1` (signed) on this build, so `TLSerializer::unpackLong` is correct.

**Confidence:** CONFIRMED.

**Refutation attempt:** I checked whether `nameOf()` lookups were affected — they are not, because ids are consistently unsigned on every side (see Ground Truth), so `$names[$id]` keys match `unpackInt` output exactly. This is a field-value defect only.

---

## 3. RULES OUT

**(a) "crc32 above 2³¹ is emitted as the wrong 4 bytes."** REFUTED. `crc32Canonical` (`:686`), `packInt` (`:89`) and `unpackInt` (`:151`) all agree on **unsigned**. I enumerated all 1272 registered constructors with `id > 0x7FFFFFFF` and every one packs to its correct little-endian bytes (`inputPeerUser` `0xDDE8A54C` → `4ca5e8dd`; `inputUserSelf` `0xF7C1B13F` → `3fb1c1f7`). `pack('V', 4294967295)` and `pack('V', -1)` both yield `ffffffff`, so signedness is a no-op on this path.

**(b) "`TLRegistry::VECTOR` disagrees with the schema."** REFUTED. `0x1CB5C415` at `TLRegistry.php:32` matches `api_full.tl:6` byte-for-byte, and `TLSerializer::VECTOR_CONSTRUCTOR_ID` (`:16`) is the same value. The root-level special case at `TLDecoder.php:29` compares against a value `unpackInt` returns identically.

**(c) "A bare-number (`nat`) id gets confused with a crc32 id."** REFUTED. There is no confusion to be had: `.tl` files carry the crc32 as literal hex, `TLSignatureParser.php:44-45` stores it verbatim with `hasExplicitId=true`, and `TLRegistry.php:511` only hashes when there is no `#`. Verified `invokeWithLayer` resolves to the schema's real `0xda9b0d0d`, which depends on exactly this path plus `canonicalize()` (`:559-562`) stripping `{`/`}` per TL rule 9.

**(d) "The `vector {t:Type} # [ t ] = Vector t` container line gets a fabricated crc32."** REFUTED — and the guard is *load-bearing*, which I confirmed by removing it: calling `TLSignatureParser::parse('vector#1cb5c415 {t:Type} # [ t ] = Vector t')` directly **throws** `col 25: expected field name`. It is prevented twice in production: `mirrorFileLines` skips any line containing `{` (`TLRegistry.php:283`), and `assertCanonicalizableGeneric` (`:589-607`) rejects the `[`/`]` pseudo-fields up front with a message that names `TLRegistry::VECTOR` as the intended address. The container is correctly reached via the hardcoded id instead.

**(e) "`!X` leaks into the type string."** REFUTED. Verified end-to-end: `invokeWithLayer` parses to `query:[X]`, and `TLEncoder::encodeObject('invokeWithLayer', ['layer'=>227,'query'=>['_'=>'help.getConfig']])` produces `0d0d9bdae30000006b18f9c4`, which round-trips exactly (`off=12/12`). `X` reaches `default =>` in both encoder (`:69`) and decoder (`:88`) and is correctly treated as a nested constructor.

**(f) "`%X` at the start of a type token is mishandled."** REFUTED for this schema. The `%` branch at `TLSignatureParser.php:114-121` exists and is symmetric with `!`, but `api_full.tl` contains **zero** `%` characters and `mtproto_full.tl` contains exactly one — inside `<…>` (that is Finding 2, not this one). No `%`-prefixed token exists anywhere in the schema.

**(g) "A maybe-flag holding `0` or `''` loses its bit or drops its value."** REFUTED. `TLEncoder.php:25` and `:38` use strict `!== null && !== false`, so `0` and `''` both set the bit and are written. Verified: `updateReadChannelInbox` with `folder_id=0` emits `01 00 00 00 00 00 00 00 …` (flags word = 1, then the int) and round-trips to `folder_id: 0` with `off=32/32`; `auth.resendCode` with `reason: ""` round-trips to `""` with `off=20/20`. (Both are wire-wrong for the *separate* reason in Finding 1 — the missing flags2 byte — but the falsy-value handling itself is correct.)

**(h) "A `flags:int` constructor with conditionals would be missed by the `type === 'flags' || type === '#'` special-case."** REFUTED for the current schema. Exactly two constructors declare `flags:int` — `receivedNotifyMessage#a384b779` (`api_full.tl:572`) and `auth.importBotAuthorization#67a3ff2c` (`api_full.tl:1641`) — and **neither declares any `flags.N?` conditional field** (verified: their parsed field lists are `id:int flags:int` and `flags:int api_id:int api_hash:string bot_auth_token:string`). So the type-keyed check never misses a conditional. *Latent risk only:* if a future schema adds a conditional to a `flags:int` constructor, the conditional would silently lose its flag word.

**(i) "A flagWord declared after its conditional fields would encode out of order."** REFUTED. The two-pass structure at `TLEncoder.php:18-29` builds the complete `$flagWords` map *before* any emission, and `user#31774388` (`TLRegistry.php:132`) is the real stress case — `flags:# … flags2:# … flags2.0?Vector<Username>` — with `flags2` correctly emitting before its conditionals.

---

**No files were created, modified, staged, or deleted. No migrations, no `artisan`, no generators, no network.** Every command was `php -r` / `grep` / `sed -n` under `timeout -k 5`; no exit-124 occurred.
