You are a READ-ONLY investigator in the Laravel PHP package at /home/me/Documents/projects/teleframe. ABSOLUTE RULES: never edit/create/stage/commit/revert/stash/checkout any file in that repo. Read + static reasoning only. You may write throwaway probe scripts to /tmp ONLY. NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network connection. Do NOT composer install, do NOT run the full phpunit suite. Bound EVERY command with `timeout -k 5 <secs> <cmd>` using 10-40s.

TASK: Establish the REACHABILITY and the runtime-authority of a TL constructor-id mismatch. Return exact quoted evidence.

NOTE: The finding as given cites `src/Core/TL/TLRegistry.php:170` — that path does NOT exist. The real file is `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`. Work with the real path.

DEFECT (P3): The `storage.fileWebp` constructor ships in the committed PHP registry under constructor id `#2d298958` while the .tl source says `#1081464c`. A peer echoing `0x2d298958` would decode SILENTLY INTO THE WRONG CONSTRUCTOR.

Answer these with quoted `file:line` evidence:

1. CONFIRM THE MISMATCH. Quote the actual line in `src/Core/MTProto/TL/TLRegistry.php` where `storage.fileWebp` (or `fileWebp`) and its id are registered. Then find the .tl source and quote where `fileWebp` and its id are declared. Compare the two ids exactly. State clearly whether the committed PHP id differs from the .tl id, and quote both.

2. WHICH IS AUTHORITATIVE AT RUNTIME? Is the committed PHP `TLRegistry` class used at runtime, or is the .tl file parsed at runtime to build the registry? Trace: does anything parse a .tl file at runtime? Quote the TLRegistry class header/constructor (is the table a hardcoded literal array or loaded from a file?). Quote the class's load path.

3. IS TLRegistry GENERATED OR HAND-WRITTEN? Check for an `@generated` marker, a "DO NOT EDIT" banner, or the generator that writes it. Look at `bin/regenerate`, `src/Schema/Generated/**`, and any generator mentioning TLRegistry. Also check `src/Core/MTProto/TL/TLDecoder.php` and `src/Core/MTProto/TL/TLEncoder.php` headers. Determine definitively whether a regeneration overwrites TLRegistry.php — i.e. would a fix to the id be overwritten? Quote the marker/generator, or the proof it is hand-written. If it IS generated, the remediation must be upstream in the .tl or schema config — say which.

4. DECIDING QUESTION — IS `storage.fileWebp` EVER RECEIVED FROM THE WIRE ON A SHIPPED PATH? This is the crux.
   - Find EVERY reference to `fileWebp` in the whole repo (src, tests, docs, schema).
   - Determine whether the client DECODES that constructor inbound (i.e. receives it as part of a decoded Document attribute), or whether it is only ever ENCODED outbound (i.e. when the client itself SENDS/constructs it).
   - `storage.fileWebp` is an UPLOAD-side type in Telegram: Telegram SENDS fileWebp as part of a Document attribute. Does this client DECODE inbound messages containing a Document with a fileWebp attribute? Trace the inbound decode path: from the MTProto update/decoder, is a Document's attributes list ever decoded, and would a `fileWebp` attribute be decoded via this registry?
   - Quote where the constructor id appears and whether ANY decode path touches it. Search TLDecoder usage of the registry, and any method that decodes document attributes.
   - If it is ENCODE-ONLY, assess realistically: for a peer to echo the wrong id, the peer would have to be misaligned. State whether a normal Telegram client would ever send `0x2d298958`.
   - Also check: is there a coverage/fidelity test that would catch an id mismatch (e.g. tests referencing fileWebp, or a test that cross-checks .tl ids against the registry)? Quote it if it exists.

Return a structured report:
- VERDICT: REACHABLE / UNREACHABLE / REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG
- The two conflicting ids, quoted with file:line
- Which is runtime-authoritative (quoted proof)
- GENERATED OR HAND-WRITTEN (quoted proof), and if generated, where the upstream fix belongs
- DECODE PATHS touching fileWebp (quote them, or plainly state none found)
- SHIPPED ENTRY POINT (file:line) that could reach it, or "none"
- GUARD found (quoted) or "none found"
- CONFIG + concrete user action that triggers it
- Every claim must be quoted `file:line`. If you cannot establish something, say "could not establish" and name the unproven hop.

I'll start by locating the real TLRegistry and the .tl source.

Mismatch confirmed. Now let me read the `boot()`/id-computation logic and check whether ids are computed from the strings.

Key finding: the mirror `.tl` IS parsed at runtime. Now I must check `register()` — whether the explicit `#id` in the hardcoded string is used, or the id is CRC32-computed from the name.

Line 511 is decisive: explicit ids are used verbatim. Let me verify the arithmetic with a /tmp probe (no repo execution, pure PHP crc32).

crc32 of the name alone matches neither — the CRC is over the *full canonical line*. Let me recompute and inspect the `mirrorIdDivergences()` guard.

The correct canonical id is `0x1081464c` (crc32 of the full line). Critically, `boot()` seeds SCHEMA first, so the mirror's correct id is **skipped**. Now let me check the divergence guard and the decoder.

Critical: `mirrorIdDivergences()` has **zero callers** repo-wide. Let me verify the collision claim and trace the real decode reachability.

Major inversion emerging: `0x2d298958` appears **nowhere else in the repo**, and the real id `0x1081464c` is *not registered at all*. Let me verify the inbound reachability precisely.

`TLRegistry.php` has **no** `@generated` marker — only `UserScopeSchema.php` does. Let me confirm TLRegistry is hand-written and check the guards/tests.

Critical finding: no test references `fileWebp`, and `mirrorIdDivergences()` has zero callers. Let me verify the actual decode behavior with a read-only probe.

The probe **inverts** the stated defect. Let me verify the inbound `upload.getFile` decode path end-to-end.

Let me confirm the shipped entry point that decodes `upload.file` inbound, and verify TLEncoder/TLRegistry are hand-written.

Investigation complete. Here is the report.

# Report: `storage.fileWebp` constructor-id mismatch

## VERDICT: **REACHABLE** — but the stated impact is **inverted**

The mismatch is real, and `upload.getFile` **is** a shipped inbound decode path that decodes `storage.FileType`. But the defect's stated mechanism is backwards: the danger is **not** a peer echoing `0x2d298958` causing a silent wrong-constructor decode. It is that the **canonical id `0x1081464c` is not registered at all**, so a real Telegram server sending a WebP file **hard-throws**. That is loud, not silent.

---

## 1. CONFIRM THE MISMATCH

Both ids quoted exactly:

```
src/Core/MTProto/TL/TLRegistry.php:170:        'storage.fileWebp#2d298958 = storage.FileType',
src/Schema/schema/sources/api.tl:86:storage.fileWebp#1081464c = storage.FileType;
```

Additional corroborating copies of the `.tl` declaration:

```
src/Schema/schema/sources/api_full.tl:86:storage.fileWebp#1081464c = storage.FileType;
schema/sources/TL_telegram_v227.tl:86:storage.fileWebp#1081464c = storage.FileType;
```

**They differ.** The committed PHP id (`0x2d298958`) does **not** match the `.tl` id (`0x1081464c`) across all three mirrors.

**`0x2d298958` appears exactly once in the entire repository** — the wrong line itself:

```
src/Core/MTProto/TL/TLRegistry.php:170:        'storage.fileWebp#2d298958 = storage.FileType',
```

It collides with no other constructor. The canonical id is arithmetically confirmable — `0x1081464c` **is** `crc32('storage.fileWebp = storage.FileType')`, matching every sibling (`fileUnknown`→`0xaa963b05`, `filePartial`→`0x40bc6f52`, `fileMp4`→`0xb3cea0e4`). So the `.tl` is correct and the PHP literal is a hand-typed typo.

## 2. WHICH IS AUTHORITATIVE AT RUNTIME

**Both are loaded, and the PHP literal wins.** The registry is a hardcoded literal array seeded *first*, and the `.tl` mirror is only consulted for names the literal does not already define:

```php
src/Core/MTProto/TL/TLRegistry.php:51:    public const SCHEMA = [
src/Core/MTProto/TL/TLRegistry.php:187:        foreach (self::SCHEMA as $line) {
src/Core/MTProto/TL/TLRegistry.php:221:        foreach (self::mirrorLines() as $line) {
src/Core/MTProto/TL/TLRegistry.php:223:            if (isset(static::$ids[$mirrorName])) {
src/Core/MTProto/TL/TLRegistry.php:224:                continue; // curated SCHEMA / UserScopeSchema win; mirror only fills gaps
```

So the mirror **is** parsed at runtime (`TLRegistry.php:269-278`, `file($path, ...)` over `SchemaArtifacts::source($file)`), but its correct `0x1081464c` is **skipped**, because `storage.fileWebp` is already in `$ids`.

Runtime authority is the **committed PHP literal**, and explicit ids are trusted verbatim — never re-derived:

```php
src/Core/MTProto/TL/TLRegistry.php:511:        $id = $parsed->hasExplicitId ? $parsed->id : self::crc32Canonical(self::canonicalize($canonicalLine));
```

I confirmed this with a read-only probe (`/tmp/tfprobe/probe.php`, static calls only, no DB/network):

```
id('storage.fileWebp')            = 0x2d298958
nameOf(0x1081464c) [REAL tl id]   = NULL
nameOf(0x2d298958) [committed id] = 'storage.fileWebp'
```

Note the class header's own claim that ids are computed is **not true for explicit-id lines** — the header (`TLRegistry.php:12`) says "IDs are computed at runtime from the canonical string", but line 511 short-circuits on `hasExplicitId`. The typo is therefore never self-correcting.

## 3. GENERATED OR HAND-WRITTEN: **HAND-WRITTEN**

A fix to the id in `TLRegistry.php:170` **persists** — regeneration will not overwrite it.

Proof of absence:
- No `@generated` / `DO NOT EDIT` marker in `TLRegistry.php`, `TLDecoder.php`, or `TLEncoder.php`. The only TL-layer marker in the whole directory belongs to a *different* file: `src/Core/MTProto/TL/Schema/UserScopeSchema.php:12: * @generated 2026-08-28`
- `bin/regenerate` targets `<out>/src/Schema/Generated/` (`bin/regenerate:20`) and contains no reference to `TLRegistry`.
- `TLRegistry.php` is not under `src/Schema/Generated/**`.

**The remediation belongs directly in `src/Core/MTProto/TL/TLRegistry.php:170`** — change `#2d298958` to `#1081464c`. The `.tl` sources are already correct and need no edit. Per the repo contract, `src/Schema/schema/**` is regenerated via `teleframe:schema-update`; `src/Core/MTProto/TL/` is not.

## 4. DECIDING QUESTION — IS IT RECEIVED FROM THE WIRE?

**YES, on a shipped path — and not via Document attributes.** The premise in the finding is wrong: `storage.fileWebp` is a `storage.FileType`, **not** a `DocumentAttribute`. It cannot appear in a Document's attributes list at all.

It reaches the wire as the `type:` field of `upload.file`:

```php
src/Core/MTProto/TL/TLRegistry.php:137:        'upload.file#96a18d5 type:storage.FileType mtime:int bytes:bytes = upload.File',
src/Core/MTProto/TL/TLRegistry.php:136:        'upload.getFile#be5335be flags:# precise:flags.0?true cdn_supported:flags.1?true location:InputFileLocation offset:long limit:int = upload.File',
```

`type:storage.FileType` is a named type, so the generic decoder recurses into it and reads its constructor id:

```php
src/Core/MTProto/TL/TLDecoder.php:88:            default => self::decodeObject($data, $offset, ...), // X / !X / Object / named type
src/Core/MTProto/TL/TLDecoder.php:45:        $name = TLRegistry::nameOf($id);
src/Core/MTProto/TL/TLDecoder.php:46:        if ($name === null) {
src/Core/MTProto/TL/TLDecoder.php:48:            throw new RuntimeException(sprintf('TLDecoder: unknown constructor id 0x%08x ...'));
```

**Shipped entry points that call `upload.getFile` and therefore decode it inbound:**
- `src/Teleframe/Store/TelegramStoreChannel.php:1022` — `$file = $scope->call('upload.getFile', [...])` (also `:376`)
- `src/Teleframe/Backup/TelegramVault.php:935` — same call

The response travels `EncryptedConnection::call()` → `TLDecoder::decodeObject` at `src/Core/MTProto/Connection/EncryptedConnection.php:578`.

**Probe result on a realistic `upload.file` body:**

```
REAL Telegram fileWebp    0x1081464c => THROWS: TLDecoder: unknown constructor id 0x1081464c while decoding inside <upload.file> at offset 4
committed-id fileWebp     0x2d298958 => {"_":"upload.file","type":{"_":"storage.fileWebp"},...}
fileUnknown(real id)      0xaa963b05 => decodes fine
filePartial(real id)      0x40bc6f52 => decodes fine
```

**Impact assessment, honestly stated:** a normal Telegram server would **never** send `0x2d298958` — it is not a real constructor id anywhere in the Telegram schema. So the "peer echoes the wrong id" scenario in the finding cannot happen. The real risk runs the other way: Telegram sends `0x1081464c`, the registry does not know it, and the decode **throws** `RuntimeException`. This is a hard failure confined to the WebP fetch path (`TelegramStoreChannel` / `TelegramVault`); non-WebP `storage.FileType` values are unaffected, and all sibling ids are correct.

Severity is therefore lower than reported — loud failure, not silent corruption — but it is a genuine break of the WebP download path, not a latent no-op.

## GUARD: **none found**

- No test references `fileWebp` or `storage.FileType` — `grep -rn "fileWebp\|storage\.FileType" tests/` returns **zero** matches.
- `tests/Core/Wire/TLRegistryTest.php:12` `test_golden_constructor_ids` pins only MTProto handshake/service constructors; `storage.*` is absent from the `$goldens` table.
- The guard that *would* catch it — `TLRegistry::mirrorIdDivergences()` (`TLRegistry.php:~349`, exempted set `KNOWN_MIRROR_DIVERGENCES` at `:349-351`) — has **zero callers repo-wide** (`grep -rn "mirrorIdDivergences" --include=*.php .` outside its own file returns nothing). Its own docblock calls it "the guard that makes the claim checkable" (`TLRegistry.php:216-220`), but nothing calls it. `MirrorLayerLabelTest` reads the manifest layer but does not invoke it.

## CONFIG + USER ACTION

No non-default config. Trigger: fetch the bytes of a **WebP-formatted Telegram document** through the store or backup path — `TelegramStoreChannel` document fetch (`:1022`) or `TelegramVault` (`:935`). Requires configured `TELEFRAME_*` credentials and a reachable DC; the throw surfaces on the first `upload.getFile` response part.

## Claims I could not establish

- Whether Telegram's servers actually emit `storage.fileWebp` (as opposed to `fileUnknown`/`filePartial`) on a live `upload.getFile` response. This is server-side behavior not determinable from the repo. It bounds *how often* the throw fires, not whether the path is reachable.
- The original commit that introduced `#2d298958`. `git log` shows `53f6cc59 a photo row published as a document, and a constructor id computed from the wrong bytes` on this file, which is suggestive by message but I did not diff it to confirm the typo's origin.
