You are an L4 read-only bug-hunt child in the Teleframe repo at /home/me/Documents/projects/teleframe (git branch `main`, working tree DIRTY, ~25 other agent lanes editing concurrently).

## ABSOLUTE RULES (violating any fails the task)
- NEVER edit, create, write, append, stage, commit, revert, stash, or checkout ANY file. Not even a scratch file. Read-only means read-only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- Every command MUST be bounded: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit 124 is a NAMED FAILURE to report, not retry silently.
- You MAY run read-only PHP one-liners (`timeout -k 5 30 php -r '...'`) that only READ files and print.
- Do NOT run `bin/regenerate` or any `bin/generate-*.php` in write mode.

## YOUR NARROW SLICE: method NAME -> method-ID resolution

Established ground truth (trust it):
- Wire layer is MTProto layer 227 (`src/Core/MTProto/Connection/EncryptedConnection.php:38` -> `public const LAYER = 227;`).
- Schema CATALOGUE is layer 229. That 227-vs-229 gap is DOCUMENTED AND INTENTIONAL — NEVER report it as a defect.
- Two byte-identical layer-227 corpora: `/home/me/Documents/projects/teleframe/schema/sources/TL_telegram_v227.tl` (what the MODEL generator parses) and `src/Schema/schema/sources/api_full.tl` (the WIRE MIRROR, `// LAYER 227` at line 3039). `src/Schema/schema/sources/api.tl` is layer 229 (`// LAYER 229` at line 3117) — catalogue, not wire.

### Files to read
- `src/Core/Schema/MethodRegistry.php` — loads `src/Schema/schema/methods-mtproto.json` + `src/Schema/schema/methods-botapi.json`
- `src/Core/Methods/Methods.php` — the fluent group resolution / `__callStatic`
- `src/Bot/Methods/` (incl. `Generated/Bots.php`) — the bot-side entry surface
- anything `__callStatic` / `__call` / magic-method related under `src/Core/Methods/`, `src/Bot/Methods/`, `src/Laravel/Services/`

### Hunt specifically for
1. A fuzzy or normalised name match that can pick a SIBLING method — e.g. `messages.sendMessage` vs `messages.sendMedia` vs `messages.sendChatAction`, or any prefix collision. A wrong sibling resolves to a valid id and silently hits the WRONG Telegram method against a real server.
2. An ambiguous name that silently takes the FIRST match instead of raising an error. Name the exact ambiguous pair and show the first-match line with file:line.
3. A name that SHOULD resolve but returns null and is then CALLED ANYWAY — a null that flows into a call path would either fatal or, worse, transmit a garbage id. Trace whether the null is guarded.
4. How the fluent GROUP resolution in `__callStatic` works, and whether an unknown GROUP or unknown METHOD throws or silently no-ops. Silent no-op on an unknown method name means a typo'd method name is invisible.
5. Any case-sensitivity or whitespace/underscore normalisation in the lookup key that could map two distinct method names onto one entry.

## METHOD — mandatory
- For EVERY finding, quote the code with exact `file:line`.
- REFUTE each suspicion before reporting it. A refuted suspicion is as valuable as a confirmed finding — put those in RULES OUT. Do NOT pad findings with speculation.
- Distinguish CONFIRMED (you ran it / traced it concretely) from SUSPECTED (reasoned statically). Confidence must reflect that.
- Use read-only `php -r` one-liners to actually exercise resolution logic where feasible (e.g. require the class files if they are side-effect free, or reimplement the exact lookup key transform and demonstrate the collision). Be careful: do NOT boot Laravel or touch the DB.

## RETURN FORMAT (exact structure)
1. `GROUND TRUTH` — the resolution mechanism in 3-5 sentences with file:line.
2. `FINDINGS` — numbered; each with severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, the defect, the concrete trigger (a literal call someone could make), confidence CONFIRMED/SUSPECTED, and the refutation check you ran.
3. `RULES OUT` — suspicions investigated and REFUTED, with the evidence that refuted them.

Be rigorous and concise. A short report of real findings beats a long padded one.

I'll start by reading the core resolution files.

Now the data-level checks — cross-artifact name collisions.

Found something. Let me verify the id mismatches and check the dispatch/call paths.

My id comparison was flawed (zero-padding). Redoing properly, and tracing the actual call paths.

Only `messages.searchGlobal` differs — the documented known divergence. Now tracing the call path for null-flows.

Now let me verify the curated-vs-mirror id conflicts concretely, and whether the divergence guard sees them.

Interesting — `auth.cancelCode` curated=0x1f04049f but registry serves 0x1f040578. Let me find which layer wins.

Significant. Let me verify these ids against the authoritative corpora.

Confirmed a real divergence. Now verifying the encoder path and load-order semantics.

Now let me test the remaining hunt items: `__callStatic` group resolution edge cases, and whether a null from `describe()`/`isCallable()` flows into a call.

I have everything I need. Let me confirm the decode-side impact of the one real defect.

Investigation complete. Report:

---

## 1. GROUND TRUTH

Name→id resolution has **two independent exact-match maps, no fuzzy layer anywhere**. `MethodRegistry::load()` (`src/Core/Schema/MethodRegistry.php:80-84`) builds `$methods[$name] = …` keyed by the **verbatim JSON object key** from `methods-mtproto.json` / `methods-botapi.json`; `has()` (`:197`), `get()` (`:185`), `apiOf()` (`:207`) are all bare `isset()`/`??` on that array — no `strtolower`, no `trim`, no prefix scan. The wire id comes from a *second* map, `TLRegistry::$ids` (`src/Core/MTProto/TL/TLRegistry.php:35`), keyed by constructor name and populated in `boot()` (`:186-231`) in three ordered passes: `SCHEMA` const → `UserScopeSchema::LINES` → mirror files. **Pass 2 and pass 3 differ**: the mirror loop *skips* names already registered (`TLRegistry.php:223 if (isset(static::$ids[$mirrorName])) continue;`), but `UserScopeSchema::LINES` is registered via plain `register()` (`:192-194`), which **overwrites unconditionally** (`$ids[$name] = $id` at `:513`). `TLEncoder::encodeObject` resolves through exactly this map (`src/Core/MTProto/TL/TLEncoder.php:14`), and `TLDecoder` reverses it via `nameOf()` (`src/Core/MTProto/TL/TLDecoder.php:45`). `Methods::__callStatic` (`src/Core/Methods/Methods.php:263`) is a group-name → class lookup only, never a method-name lookup.

## 2. FINDINGS

### 1. MEDIUM — `storage.fileWebp` resolves to a constructor id Telegram never defined; invisible to the shipped divergence guard

`src/Core/MTProto/TL/TLRegistry.php:170`
```php
'storage.fileWebp#2d298958 = storage.FileType',
```
All three authoritative corpora say `0x1081464c`:
- `schema/sources/TL_telegram_v227.tl:86` → `storage.fileWebp#1081464c`
- `src/Schema/schema/sources/api_full.tl:86` → `storage.fileWebp#1081464c`
- `src/Schema/schema/sources/api.tl:86` → `storage.fileWebp#1081464c`

**CONFIRMED** by execution:
```
TLRegistry::id("storage.fileWebp") = 0x2d298958   (corpora say 0x1081464c)
TLEncoder::encodeObject("storage.fileWebp",[]) first 4 bytes = 5889292d  => 0x5889292d
real Telegram id 0x1081464c LE bytes                             = 4c468110
TLRegistry::nameOf(0x1081464c) = NULL   => TLDecoder throws "unknown constructor id 0x1081464c"
```
**Concrete trigger:** a server reply containing `storage.fileWebp#1081464c` (e.g. inside `upload.file.type`) hits `TLDecoder.php:45-48` and throws `RuntimeException`. Conversely a peer echoing the curated `0x2d298958` decodes cleanly under a name/id pair Telegram never published — a silently-wrong decode, which is the worse direction.

**Why the guard misses it:** `mirrorIdDivergences()` compares **only** mirror-vs-catalogue for names present in `methods-mtproto.json` (`TLRegistry.php:450 if (... || ! isset($catalogue[$name])) continue;`). `storage.fileWebp` is a **type**, not a function — confirmed `isset($m["storage.fileWebp"]) === false`. So `mirrorIdDivergenceReport()` returns `unexpected: 0, expected: 1, stale: 0` — green — while this wrong id is live in `$ids`. The guard compares artefact **A** against artefact **B**; the defect is in a third source, `TLRegistry::SCHEMA`, which pass 3 can never correct because pass 3's `continue` guard shields it. This is the exact "a gate that cannot see its own sources" failure mode.

**Refutation check I ran:** swept all 2,398 id-bearing `api_full.tl` lines, resolved each through `TLRegistry::id()`, compared to the file's own id. **Exactly one** name disagrees — this one. `auth.cancelCode`, `boolTrue`, `inputCheckPasswordEmpty` all initially looked wrong in an earlier pass; that was my own 7-vs-8-hex-digit padding bug, not theirs. Re-run with `str_pad` normalisation showed the 43 others resolve identically. Impact is bounded (no catalogue method takes a `storage.FileType` param — verified, 0 hits), which is why this is MEDIUM and not CRITICAL.

### 2. LOW — `UserScopeSchema::LINES` silently overrides `TLRegistry::SCHEMA` ids, with no conflict detection

`src/Core/MTProto/TL/TLRegistry.php:192-194` (register) vs `:223` (skip):
```php
foreach (UserScopeSchema::LINES as $line) {
    self::register($line);          // register() overwrites $ids[$name] — no isset guard
}
...
foreach (self::mirrorLines() as $line) {
    if (isset(static::$ids[$mirrorName])) {
        continue;                   // mirror only fills gaps
    }
```
**CONFIRMED**: 62 names are registered twice. 58 overwrite with an **identical** id (harmless). **4 overwrite with a *different* id**, and the SCHEMA value is the wrong one in every case — `auth.cancelCode` `1f04049f`→`1f040578`, `boolTrue` `997275b4`→`997275b5`, `inputCheckPasswordEmpty` `acd9bf6d`→`9880f658`, `help.getConfig`/`help.getNearestDc`/`auth.importBotAuthorization` crc32→explicit. All three corpora confirm the `UserScopeSchema` values are correct. So the current wire output is right — but only by accident of file ordering, with the correcting pass unnamed and unguarded. There is no mechanism that would notice if a future `UserScopeSchema` edit reintroduced a bad id the way `storage.fileWebp` did at `:170`. **Trigger:** add any line to `UserScopeSchema::LINES` with a typo'd id; it wins over both the SCHEMA const and the mirror, and the divergence guard still reports green. Severity LOW today (current ids are correct), reported because the mechanism is a latent silent-wrong-id path identical in shape to Finding 1.

### 3. LOW — `Methods::MESSAGES()` resolves; the sibling `Methods::Bots()` throws. Case handling is inconsistent

`src/Core/Methods/Methods.php:263`
```php
$class = ($name === 'bots' ? '…\Bot\Methods\Generated\Bots' : '…\Core\Methods\Generated\'.ucfirst($name));
```
**CONFIRMED**: `Methods::MESSAGES()` → `Messages` (PHP class names are case-insensitive, so `ucfirst('MESSAGES')` → class `MESSAGES` resolves to `Messages`), while `Methods::Bots()` and `Methods::bOts()` both throw `BadMethodCallException`. **Trigger:** `Methods::BOTS()` throws but `Methods::MESSAGES()` works. No wrong-sibling risk — only6 generated groups exist and none collide. Cosmetic; noted because it makes the group surface's case behaviour look arbitrary.

## 3. RULES OUT

- **Sibling/prefix collision in name lookup (`sendMessage` vs `sendMedia` vs `sendChatAction`) — REFUTED.** Every lookup is exact `isset($array[$name])`. Exercised 8 case/whitespace/underscore variants (`Messages.sendmessage`, `MESSAGES.SENDMESSAGE`, `messages.sendMessage `, ` messages.sendMessage`, `messages_sendMessage`, `messages.send_message`, `messages.SendMessage`) — all returned `isCallable=false`, `describe()=null`. No normalisation maps two names onto one entry; the map is strictly one-name-one-entry.

- **Case-insensitive / whitespace duplicate keys inside either artefact — REFUTED.** Folded all 823 mtproto + 185 botapi keys through `strtolower()`: zero collisions. The 9 underscore-bearing keys (`req_pq_multi`, `destroy_session`, …) are MTProto service constructors, correctly distinct names, not artefacts of normalisation.

- **Same method name present in BOTH artefacts (mtproto vs bot-http) — REFUTED.** `array_intersect_key` → **0 overlaps** across 823 × 185. `MethodRegistry::load()`'s `:83 $methods[(string)$name] = …` would silently last-wins on a collision, so this was worth proving — and it is clean.

- **Duplicate names across/within the mirror `.tl` files — REFUTED.** `api_full.tl` ∩ `mtproto_full.tl` name sets = **0**; 0 intra-file duplicates in either. So the first-wins `continue` at `TLRegistry.php:223` never has to break a real tie.

- **Catalogue-vs-wire id drift beyond `messages.searchGlobal` — REFUTED.** Compared all 823 catalogue ids against `TLRegistry::id()`. Exactly 1 mismatch: `messages.searchGlobal` catalogue `0x6126a43c` vs wire `0x4bc6589a`. This is the **documented, intentional** entry in `KNOWN_MIRROR_DIVERGENCES` (`TLRegistry.php:349-351`), and `mirrorIdDivergenceReport()` correctly buckets it as `expected`. Not a defect.

- **A null from `describe()`/`isCallable()` flowing into a call — REFUTED (no unguarded consumer).** `describe()` returns null at three points (`Methods.php:180, :226`) and both `isCallable()` (`:150`) and `MethodRegistry::isCallable()` (`:103`) are pure predicates with no call sites anywhere in `src/` that ignore the result — grep for `isCallable(` returns only the definitions and doc comments. The two real consumers of the name→transport decision both **throw on failure**: `AppRuntime::assertCatalogModeMatches` (`src/Teleframe/App/AppRuntime.php:365-370`) catches `InvalidArgumentException` and rethrows as `AppException`; `Client::assertEncodable` (`src/Core/MTProto/Client.php:244-281`) runs **before** the offline-mode branch (`:311`) and calls `MethodRegistry::unsupportedReason()` then `TLRegistry::signatureOf()`, throwing on both paths. `TeleframeClient::dispatch` (`src/Laravel/Services/TeleframeClient.php:63`) calls `apiOf()` unguarded, which throws `InvalidArgumentException` for an unknown name — loud, and logged-and-rethrown at `:73-80`.

- **Silent no-op on a typo'd method or group name — REFUTED.** `Methods::sendMessage()`, `Methods::Help2()`, `Methods::__construct()`, `Methods::a b()` all throw `BadMethodCallException`. Inside a group, `messages()->sendMesage()` throws `Error: Call to undefined method` — there is **no `__call` on any generated group class** (grep for `function __call` under `src/Core/Methods` and `src/Bot/Methods` returns exactly one hit: `Methods.php:261`). A typo cannot be swallowed.

- **227-wire vs 229-catalogue gap — REFUTED, per instruction.** Never treated as a defect; excluded from the sweep above by comparing against the **mirror** corpora, not the catalogue.
