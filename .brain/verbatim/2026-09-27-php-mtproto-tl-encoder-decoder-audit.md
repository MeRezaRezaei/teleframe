READ-ONLY audit in the PHP repo /home/me/Documents/projects/teleframe (branch main). Another agent works in this tree: DO NOT create/modify/delete any file, DO NOT run any git write command, DO NOT run phpunit/composer/test suite. Reason from source only. Wrap EVERY bash command in `timeout -k 5 <secs> <cmd>`. grep/file reads are fine.

TASK: verify, with file:line evidence, exactly what these classes do:

1. src/Core/MTProto/TL/TLEncoder.php — `encodeObject()`:
   - Does it read field names from the live TLRegistry signature, or from the caller's array? Quote the loop.
   - How is the `flags` word computed? Is it seeded from $args['flags'] and then OR'd with the bit of every declared conditional field FOUND in $args? Quote exactly.
   - What happens to an UNDECLARED key present in $args — silently ignored, exception, log? Quote the relevant lines.
   - Does it require/round a constructor id? What does it prepend?

2. src/Core/MTProto/TL/TLDecoder.php — `decodeObject()`: does it consult the registry, use the same flag-bit logic to decide which optional fields to read, and would a `reply_to` with flag bit 0 be silently omitted? Quote the flag-conditional read logic with line numbers.

3. src/Core/MTProto/TL/TLRegistry.php — does `signatureOf()` and `id()` lazily load src/Schema/schema/methods-mtproto.json? Which methods does the registry expose (id, signatureOf, others)? Does signatureOf() return fields each with keys name/type/flagWord/bit? Quote the field-array construction (where 'flagWord' and 'bit' keys get set) with line numbers.

4. Confirm whether `messages.sendMessage` and `inputReplyToMessage` and `messages.sendMedia` are actually present in src/Schema/schema/methods-mtproto.json with those constructor ids, and whether the JSON carries flag info (grep the file, bounded).

Return: a compact bullet report, each claim with file:line and a short verbatim quote of the deciding lines. No opinions, no suggestions. Flag explicitly if any of the 4 items is NOT as described.

I'll audit these files read-only.

# Audit report

## 1. `TLEncoder::encodeObject()` — `src/Core/MTProto/TL/TLEncoder.php:12-54`

- **Field names come from the live registry signature, not the caller's array.**
  - `:15` — `$fields = TLRegistry::signatureOf($constructor)->fields;`
  - `:18`, `:23`, `:30` — every loop is `foreach ($fields as $field)`, i.e. registry-driven. `$args` is only ever *read* (`:20`, `:25`, `:38`, `:48`, `:51`), never iterated.

- **Flags word: seeded from `$args['flags']`, then OR'd with the bit of every declared conditional field FOUND in `$args`.** Exactly two passes:
  - Seed, `:19-21`:
    ```php
    if ($field['type'] === 'flags' || $field['type'] === '#') {
        $flagWords[$field['name']] = (int)($args[$field['name']] ?? 0);
    }
    ```
  - OR pass, `:24-28`:
    ```php
    if ($field['flagWord'] !== null) {
        if (array_key_exists($field['name'], $args) && $args[$field['name']] !== null && $args[$field['name']] !== false) {
            $flagWords[$field['flagWord']] = ($flagWords[$field['flagWord']] ?? 0) | (1 << $field['bit']);
        }
    }
    ```
  - Only *declared* fields from `$fields` contribute bits — an undeclared key cannot set a bit. Truthiness gate is presence + `!== null` + `!== false` (so `0`/`''` still set the bit, matching `?true` semantics per the comment at `:39`).

- **UNDECLARED key present in `$args`: silently ignored.** No exception, no log, no warning. Evidence: the three loops iterate `$fields` only, so an extra key is never visited; the only throws are `:43` (bit clear for a *declared* field), `:49` (missing *declared* field), `:70-71` (nested `_` / unencodable type). `grep` for `array_diff_key|unknown|extra|Log|log` in the file returns no code hit (only the word "log" inside a docblock at `:83`).

- **Constructor id: not required, not rounded.** It is *prepended* as a 4-byte LE int resolved from the registry: `:14`
  ```php
  $bin = TLSerializer::packInt(TLRegistry::id($constructor));
  ```
  `TLRegistry::id()` (`:546-554`) throws `InvalidArgumentException` on an unknown constructor; it returns the stored id, which is the explicit `#id` when present else the computed CRC32 (registry `:510`: `$id = $parsed->hasExplicitId ? $parsed->id : self::crc32Canonical($canonicalLine);`). No caller-supplied id argument exists — it cannot be overridden or rounded.

## 2. `TLDecoder::decodeObject()` — `src/Core/MTProto/TL/TLDecoder.php:21-71`

- **Yes, it consults the registry**, twice: `:45` — `$name = TLRegistry::nameOf($id);` (unknown id → `RuntimeException`, `:46-49`); `:53` — `foreach (TLRegistry::signatureOf($name)->fields as $field)`.

- **Yes, same flag-bit logic, driven by the wire word, not by presence.** `:56-67`:
  ```php
  if ($fieldType === 'flags' || $fieldType === '#') {
      $flagWords[$fieldName] = TLSerializer::unpackInt($data, $offset);   // :57
      $result[$fieldName] = $flagWords[$fieldName];
      continue;
  }
  if ($field['flagWord'] !== null && isset($flagWords[$field['flagWord']])) {
      if (($flagWords[$field['flagWord']] & (1 << $field['bit'])) === 0) {
          continue; // bit clear: field absent from the wire                 // :62-64
      }
      $result[$fieldName] = self::decodeValue($fieldType, $data, $offset, $name);
      continue;
  }
  ```

- **A `reply_to` with flag bit 0 clear would be silently omitted** — the key never appears in `$result`, no exception, no log. Decided by `:62-64` above; the `continue` skips both the read and any marker. Conversely, if bit 0 is *set* on the wire but the bytes are absent, the read at `:65` underflows into `rawBytes`/`unpackInt` bounds checks and throws (`:24`, `:96`) — a different failure mode.

## 3. `TLRegistry` — `src/Core/MTProto/TL/TLRegistry.php`

- **`id()` and `signatureOf()` do NOT load `methods-mtproto.json`.** They call `self::boot()` (`:548`, `:572`). `boot()` (`:180-232`) registers only: the hardcoded `self::SCHEMA` array (`:51-178`, seeded `:186-188`), `UserScopeSchema::LINES` (`:192-194`), and `self::mirrorLines()` from `sources/api_full.tl` + `sources/mtproto_full.tl` (`:221-231`, file list `:239`, loader `:266-292`). The JSON is read in exactly two places, both *outside* the lookup path: `catalogueIds()` `:471-500` (`$raw = @file_get_contents(SchemaArtifacts::path('methods-mtproto.json'));` `:480`, used only by `mirrorIdDivergences()`), and `schema-manifest.json` in `catalogueLayer()` `:312`. So the premise "lazily load methods-mtproto.json" is **NOT as described** — the mirror `.tl` files are the lookup source, the JSON is a drift guard only.

- **Methods exposed** (all `public static`): `mirrorLines()` `:249`, `catalogueLayer()` `:304`, `idsAgree()` `:362`, `mirrorIdDivergenceReport()` `:392`, `mirrorIdDivergences()` `:428`, `register()` `:502`, `id()` `:546`, `signature()` `:556`, `signatureOf()` `:570`, `nameOf()` `:577`, `isRegistered()` `:594`, `crc32Canonical()` `:606`. Constants: `VECTOR` `:32`, `SCHEMA` `:51`, `MIRROR_FILES` `:239`, `KNOWN_MIRROR_DIVERGENCES` `:349`.

- **`signatureOf()` returns a `ParsedSignature`** (`:570-575`) — `static::$parsed[$name] ?? throw new InvalidArgumentException(...)`, parse-once cached. Its `$fields` is a `list` of arrays with **exactly the keys `name`, `type`, `flagWord`, `bit`** — not a `"flagWord"`-plus-`"bit"` pair set inside `TLRegistry`; the keys are set by the parser.

- **Field-array construction (where `flagWord`/`bit` get set): `src/Core/MTProto/TL/TLSignatureParser.php:78`**
  ```php
  $fields[] = ['name' => $fName, 'type' => $type, 'flagWord' => $flagWord, 'bit' => $bit];
  ```
  fed by `[$type, $flagWord, $bit] = self::parseType($line, $col);` at `:71`. The conditional form is decoded at `:126-137`, ending `:135` — `return [$inner, $word, (int) $digits];` for `flagsWord.N?T`; the `flags:#` mask returns `['#', null, null]` at `:110`; plain types return `[..., null, null]` (`:148`, `:158`, `:160`, `:163`). Declared shape: `src/Core/MTProto/TL/ParsedSignature.php:10` — `@phpstan-type SigField array{name: string, type: string, flagWord: string|null, bit: int|null}`.

## 4. Presence in `src/Schema/schema/methods-mtproto.json`

- **`messages.sendMessage` — PRESENT**, `"id": "0xfef48f62"` (`src/Schema/schema/methods-mtproto.json:22309-22310`).
- **`messages.sendMedia` — PRESENT**, `"id": "0x0330e77f"` (`src/Schema/schema/methods-mtproto.json:22028-22029`).
- **`inputReplyToMessage` — ABSENT from the JSON.** The file's only `inputReplyTo` occurrence is a description mentioning `inputReplyToMonoForum` at `:15239`; it is a *type* constructor, and the catalogue carries methods only (`TLRegistry:386-388`: "Only functions present in methods-mtproto.json are compared; the mirror also carries types"). It *is* registered, from the curated schema and the mirror: `src/Core/MTProto/TL/Schema/UserScopeSchema.php:254` — `inputReplyToMessage#3bd4b7c2 flags:# reply_to_msg_id:int ...` and `src/Schema/schema/sources/api_full.tl:1731` (same line). **Constructor id `3bd4b7c2` present in code/mirror, not in the JSON.**
- **The JSON does carry flag info**, per-param: `flag_word` and `bit` keys, e.g. `src/Schema/schema/methods-mtproto.json:22369-22374` for `reply_to`:
  ```json
  "name": "reply_to",
  "type": "InputReplyTo",
  "flag_word": "flags",
  "bit": 0,
  ```
  Non-conditional params carry `"flag_word": null, "bit": null` (e.g. `"name": "peer"` immediately above). Note: the `flags:#` word itself is **not** a params entry — verified `has flags param entry: False` — so the JSON's `flag_word: "flags"` is a dangling reference resolved only by the mirror `.tl` line, which is why `flagWord` reaches the encoder as the declared field `flags` (registry `UserScopeSchema.php:450`).
- Mirror-side confirmation of the same ids/fields, `src/Schema/schema/sources/api_full.tl:2439-2440`: `messages.sendMessage#fef48f62 flags:# ... reply_to:flags.0?InputReplyTo ...` and `messages.sendMedia#330e77f flags:# ... reply_to:flags.0?InputReplyTo media:InputMedia ...`.

## Deviations from the brief

- **Item 3 premise is wrong:** `signatureOf()`/`id()` do **not** lazily load `methods-mtproto.json`; they load the hardcoded `SCHEMA`, `UserScopeSchema::LINES`, and `sources/{api_full,mtproto_full}.tl`. The JSON is read only by the private `catalogueIds()` (drift guard) and `schema-manifest.json` by `catalogueLayer()`.
- **Item 4 partially wrong:** `inputReplyToMessage` is **not** present in `methods-mtproto.json`; it exists in `UserScopeSchema.php:254` and `api_full.tl:1731` with id `3bd4b7c2`. `sendMessage`/`sendMedia` are present with the expected ids.
- `flagWord`/`bit` keys are constructed in `TLSignatureParser.php:78`, not in `TLRegistry` — `TLRegistry` only caches the result (`TLRegistry.php:511`).
