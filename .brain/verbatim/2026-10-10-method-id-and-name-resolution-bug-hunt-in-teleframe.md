You are an L3 read-only bug-hunt child in the Teleframe repo at /home/me/Documents/projects/teleframe (git branch `main`, the working tree is DIRTY and ~25 other agent lanes are actively editing it concurrently).

## ABSOLUTE RULES (violating any of these fails the task)
- NEVER edit, create, write, append, stage, commit, revert, stash, or checkout ANY file. Not even a scratch file, not even a registry row. Read-only means read-only.
- NEVER run migrations. NEVER run `php artisan teleframe:*` (that includes `teleframe:regenerate`, `teleframe:schema-update`, `teleframe:backfill`, `teleframe:daemon`). NEVER write to any database.
- Every command MUST be bounded: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit code 124 is a NAMED FAILURE you must report, not retry silently.
- You MAY run read-only PHP one-liners (e.g. `timeout -k 5 30 php -r '...'`) that only READ files and print. You may run `composer` / `vendor/bin/phpunit` ONLY if purely read-only — you almost certainly will not need to.
- Do NOT run `bin/regenerate` or any `bin/generate-*.php` script in write mode — they overwrite generated trees that other lanes own.

## YOUR SLICE (the other two children cover the rest — do NOT duplicate)
**Method-id / constructor-id / crc32 correctness, and name→id resolution.**

### Established ground truths (already verified by the parent — trust these, re-verify if cheap)
- The WIRE encodes at MTProto **layer 227**. `src/Core/MTProto/Connection/EncryptedConnection.php:38` → `public const LAYER = 227;`
- The schema CATALOGUE is **layer 229** (`composer.json` `extra.telegram-layer` = 229; `src/Schema/schema/schema-manifest.json` = `{"layer": 229}`).
- That 227-vs-229 gap is DOCUMENTED AND INTENTIONAL. NEVER report it as a defect.
- TWO byte-identical layer-227 schema corpora exist:
  - `/home/me/Documents/projects/teleframe/schema/sources/TL_telegram_v227.tl` (top-level `schema/sources/`, git-tracked) — this is what the MODEL generator parses. `src/Schema/Generator/TeleframeSchemeLoader.php:98` globs `dirname(__DIR__,3).'/schema/sources'`, and `bin/audit-fidelity.php:654` does `TlParser::parseFile($root.'/schema/sources/TL_telegram_v227.tl')`.
  - `src/Schema/schema/sources/api_full.tl` — the WIRE MIRROR, self-identifies `// LAYER 227` at line 3039. Verified byte-identical to TL_telegram_v227.tl (`diff` → IDENTICAL).
- `src/Schema/schema/sources/api.tl` is layer 229 (`// LAYER 229` at line 3117) — the catalogue, NOT the wire.

### What to hunt
1. **Constructor-id / crc32 correctness.** TL constructor ids are embedded in generated code. Find any generated method or constructor whose embedded id does NOT match what the parser computes from the .tl. The classic failure is a copied id that silently targets the WRONG Telegram method — it would succeed against a real server but hit the wrong one.
   - Find the parser (`src/Schema/Generator/TlParser.php` or similar) and read EXACTLY how it computes the id (normalized declaration string → crc32). Note: MTProto crc32 uses the canonical "remove all characters that are not [0-9a-zA-Z_]" normalization of the constructor/method signature — confirm what this repo does and whether it matches.
   - SPOT-CHECK AT LEAST THESE HIGH-TRAFFIC ONES by recomputing the id yourself and comparing to the embedded value: `messages.getHistory`, `messages.sendMessage`, `updates.getDifference`, `messages.channelMessages`, `messages.search`.
   - Compare the .tl line against the generated PHP line. Quote BOTH with file:line.
2. **Method name → method-id resolution.** Read `src/Core/Schema/MethodRegistry.php` and `src/Core/Methods/Methods.php` (or wherever `__callStatic` lives, plus `src/Bot/Methods/`). Hunt for:
   - a fuzzy/normalised name match that can pick a SIBLING method (e.g. `messages.sendMessage` vs `messages.sendMedia`, or a prefix collision);
   - an ambiguous name that silently takes the FIRST match instead of erroring;
   - a name that SHOULD resolve but returns null and is then CALLED ANYWAY (a null→call would fatal or, worse, send a garbage id).
   - Look at how the fluent group resolution in `__callStatic` works (`Methods` groups) and whether an unknown group/method throws or silently no-ops.
3. **Bot API vs MTProto id space overlap** in the METHOD REGISTRY specifically: `src/Schema/schema/methods-botapi.json` and `methods-mtproto.json` both carry numeric ids. Per https://core.telegram.org/api/bots/ids these are DIFFERENT id spaces and MUST NOT be compared or joined. Check whether any code merges, cross-references, or shares an id map between the two. Also check whether a Bot API method id could be resolved through the MTProto path or vice versa.
4. **Regeneration fidelity for the method layer**: does anything hand-edit a generated file under `src/Core/Methods/Generated/` or `src/Bot/Methods/Generated/`? Check for an `@generated` marker on every file in those dirs, and grep for any code path that writes to them outside the generator. Report if a file is missing the marker.

### METHOD — mandatory
- For EVERY finding: quote the `.tl` line AND the corresponding PHP line, with file:line for both.
- REFUTE each suspicion before reporting it. If you suspect something and then find evidence it is correct, say so in your "RULES OUT" section — a refuted suspicion is as valuable as a confirmed finding. Do NOT pad the findings list with speculation.
- Distinguish CONFIRMED (you recomputed/ran it) from SUSPECTED (you reasoned it statically). Confidence must reflect that.

### You MAY spawn your own L4 children (depth cap 5) for independent sub-pieces (e.g. one for crc32 recomputation, one for name-resolution). If you do, each inherits ALL the absolute rules above, and you must collect every child you spawn before you finish. Prefer doing it yourself if the pieces are not truly independent.

## RETURN FORMAT (your final message, this exact structure)
1. `GROUND TRUTH` — the .tl the generator parses, and the verified layer statements with file:line.
2. `FINDINGS` — numbered. Each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, the defect, the concrete trigger, confidence, and the refutation check you ran.
3. `RULES OUT` — suspicions you investigated and REFUTED, with the evidence that refuted them.

Be rigorous and concise. A short report of real, refuted findings beats a long one padded with noise.

I'll start by establishing ground truth on the parser and generator before hunting.

Parallel-shaped slice: 4 independent read-only sub-pieces. Dispatching L4 children now, then doing the crc32 recomputation myself.

Three children away. Now the crc32 recomputation myself.

TlCanon keeps spaces; official MTProto crc32 strips them. Testing empirically against known ids.

My test used .tl lines I wrote from memory — invalid. Extracting the real lines from the source.

Real ids now in hand. Recomputing properly:

TlCanon reproduces all stated ids; my "official" impl does not. Deciding which is right with a known-good control id.

None of my three candidate algorithms reproduces `bc799737`. Brute-forcing the true canonical form.

Decisive control: `crc32("boolFalse = Bool") == bc799737` exactly. TlCanon was right, my "official" reimplementation was wrong. Now the full-file sweep.

Two distinct classes of mismatch here — separating padding artifacts from genuine disagreements.

All 5 remaining are likely artifacts of my own regex on huge constructor lines. Inspecting them directly.

These 5 are all `flags2:#` lines — my replica strips only one `#`. Running the **repo's actual** TlCanon class rather than my reimplementation.

Confirmed with the repo's real class. Isolating the root cause of the 5.

The 5 flagged all have `flags2:#`. Brute-forcing which normalization reproduces the stated ids.

5 failures, all `flags2:#` lines. The pivotal question: does the generator TRUST the stated id or abort? Reading the enforcement path.

Strict mode throws on crc mismatch — checking whether the 5 offending lines are on a strict path.

Strict mode is never enabled at any call site. Now the core check: generated PHP ids vs the .tl stated ids.

Generated files are builders; the wire ids live in methods-mtproto.json. Exhaustively cross-checking every id against the .tl.

One genuine id mismatch. Checking whether it's reachable on the wire before judging severity.

Two threads to close: the searchGlobal id gap and whether the 5 crc misses can produce an *invented* id on the id-less path.

No id-less lines carry `flags2:#`, so the "invented id" path can't trigger. Verifying searchGlobal's callable gate.

This class documents the layer gap explicitly. Checking whether searchGlobal is correctly gated as not-callable.

searchGlobal passes as callable despite differing ids. Critical question: which id does the encoder actually put on the wire?

The divergence is a **known, documented, named** exception. Confirming which id the encoder actually emits.

Confirmed known-and-tracked. Now collecting my three children.

Child 1 found a strong candidate. Verifying it independently before trusting it.

Confirmed independently: `2d298958` vs `1081464c` in all three corpora. Executing to prove the wire impact.

CONFIRMED and severe: the registry serves a bogus id and cannot decode the real one. Collecting the remaining children.

Still running (first-hit rule: it's beating, so I keep collecting). Meanwhile, collecting the third child.

Two children in. Collecting the last one (botapi overlap).

All three children collected. One last check on the F3 reachability claim before I finalize.

All three children collected and their key claims independently verified. Final report:

## 1. GROUND TRUTH

- **Generator's model `.tl`**: `schema/sources/TL_telegram_v227.tl`, globbed by `src/Schema/Generator/TeleframeSchemeLoader.php:98`.
- **Wire mirror `.tl`**: `src/Schema/schema/sources/api_full.tl:3039` → `// LAYER 227`; `diff` vs `schema/sources/TL_telegram_v227.tl` → **IDENTICAL**.
- **Catalogue `.tl`**: `src/Schema/schema/sources/api.tl:3117` → `// LAYER 229` (not the wire).
- **Wire layer**: `src/Core/MTProto/Connection/EncryptedConnection.php:38` → `public const LAYER = 227;`
- **Catalogue layer**: `src/Schema/schema/methods-mtproto.json` → `"layer":229`; `schema-manifest.json` → `{"layer": 229}`. The 227-vs-229 gap is documented and intentional — **not reported below**.
- **Id algorithm**: `src/Schema/Generator/TlCanon.php:27` (`normalize`) → `crc32` via `hash('crc32b', …)`, called at `TlParser.php:156` and `TeleframeSchemeLoader.php:213`.

## 2. FINDINGS

**1. HIGH — `storage.fileWebp` is encoded/decoded under an id Telegram never defined.** CONFIRMED by execution.
`src/Core/MTProto/TL/TLRegistry.php:170` — `'storage.fileWebp#2d298958 = storage.FileType',`
All three corpora say otherwise: `schema/sources/TL_telegram_v227.tl:86`, `src/Schema/schema/sources/api_full.tl:86`, `src/Schema/schema/sources/api.tl:86` — all `storage.fileWebp#1081464c`.
Ran: `TLRegistry::id('storage.fileWebp') = 0x2d298958`; `TLRegistry::nameOf(0x1081464c) = NULL`; `encodeObject(...)` emits bytes `5889292d`.
**Trigger:** any server reply carrying the real `0x1081464c` (inside `upload.file.type`) reaches `TLDecoder.php:45-48` and throws `RuntimeException`; conversely a peer echoing `0x2d298958` decodes silently into a wrong constructor — the worse direction.
*Refutation run:* swept all 2,398 id-bearing `api_full.tl` lines through `TLRegistry::id()`. Exactly **one** disagreement — this one. (43 apparent mismatches were my own hex-padding bug, corrected via `str_pad`.) *Why the shipped guard misses it:* `mirrorIdDivergenceReport()` compares only names present in `methods-mtproto.json` (`TLRegistry.php:450`); `storage.fileWebp` is a type, not a function, so the guard reports `unexpected:0` while this id is live.

**2. MEDIUM — `TlCanon` does not reproduce5 wire constructor ids; all have a second `flags2:#` token.** CONFIRMED with the repo's own class.
Sweeping all 2,410 explicit-id definitions with `TlCanon::normalize` gives exactly **5** mismatches: `user` (line 89, stated `31774388`), `channel` (104, `1c32b11c`), `channelFull` (108, `a04e8d3a`), `message` (121, `7600b9d3`), `userFull` (263, `6cbe645`). `stripHexId` (`TlCanon.php:43`) removes only the **leading** `#hexid`, leaving the `flags2:#` marker inside the hashed string. I brute-forced five candidate corrections (drop second `#`, drop all `#`, `#`→`int`, etc.) — **none** reproduce the stated ids, so I am not asserting which variant is correct.
**Impact is bounded, and this is why it is not higher:** stated ids are the wire truth and are what gets used (`TlParser.php:167-173`, `TeleframeSchemeLoader.php:215-220` both record-and-continue), and `strict` is **never** enabled at any of the 14 `parseFile()` call sites, so nothing throws. I confirmed **no id-less definition line anywhere carries `flags2:#`**, so the recompute-and-invent path (`TeleframeSchemeLoader.php:200`) cannot fire. Net effect today: the crc self-check is silently blind for 5 constructors.

**3. MEDIUM — `MethodRegistry` merges both id spaces into one unprefixed, unguarded map.** CONFIRMED (latent).
`src/Core/Schema/MethodRegistry.php:83` — `$methods[(string) $name] = …`, inside the `['mtproto' => …, 'bot-http' => …]` loop at `:67`. Bot API loads second, so a name collision silently lets **bot-http win** and the MTProto entry vanish. No `isset` guard, no test pinning disjointness.
**Trigger:** a Bot API method whose name equals one of the 21 bare undotted MTProto names (`ping`, `initConnection`, `destroy_session`) — then `apiOf('ping')` returns `'bot-http'` and `TeleframeClient::dispatch` (`src/Laravel/Services/TeleframeClient.php:63,67`) routes a user-account call to the HTTP bot client.

**4. MEDIUM — `MessagePlanValidator` applies MTProto grammar to a Bot API method with no `$method->api` check.** CONFIRMED; reachability SUSPECTED.
`src/Teleframe/Message/MessagePlanValidator.php:52-57` resolves via `MethodRegistry::get($methodName)` then `assertEntity` (`:126`) hard-requires `str_starts_with($type, 'messageEntity')`. Executed: `assertPlanValid([…entities…], 'sendMessage')` throws on a legitimate Bot API `MessageEntity` shape and accepts MTProto constructor form instead. `self::param($botParams,'message')` returns null (0 of 185 bot methods have a `message` param; it's `text`), so the `text` type check is **skipped entirely**. Reachability downgraded to SUSPECTED because all 7 in-repo call sites use the 1-arg default (`MessageCompiler.php:80,93,121`, `NotificationSender.php:141`) — I verified this.

**5. HIGH — the method-builder drift gate is not wired into any automated path.** CONFIRMED.
The only writer of `src/{Core,Bot}/Methods/Generated/` is `bin/generate-method-builders.php` (roots `:31`, `:327`; writes `:342`). `.github/workflows/` has **zero** references to it and `composer verify` is `["@guard","@test","@stan","@smoke"]`. **Trigger:** hand-edit any builder body, or add a curated entry and forget to regenerate — every gate stays green. `--check` exists but nothing runs it.

**6. LOW — `UserScopeSchema::LINES` overwrites `SCHEMA` ids unconditionally, and `--check` cannot see orphan files.** Both CONFIRMED statically. `TLRegistry.php:192` `register()` overwrites, while the mirror pass at `:223` is `continue`-guarded. 4 names overwrite with a *different* id today (all correct on the wire, by accident of ordering). Separately `bin/generate-method-builders.php:333-339` iterates `$groups` and never lists the directory (`scandir` is inside the non-check branch), so an orphan file is invisible — currently unreachable, since bot maps to one hardcoded class.

## 3. RULES OUT

- **TlCanon itself is wrong for normal definitions — REFUTED.** My first sweep appeared to show 142 mismatches; 137 were leading-zero padding artifacts of my own regex and 5 are Finding 2. Re-run with `str_pad` normalisation: **2405/2410 correct**. Spot-checks all pass: `messages.getHistory#4423e6c5` (`:2432`), `messages.sendMessage#fef48f62` (`:2439`), `updates.getDifference#19c2f763` (`:2688`), `messages.channelMessages#c776ba4e` (`:285`), `messages.search#29ee847a` (`:2433`) — all five recomputed identically. *Self-correction worth recording:* I initially concluded TlCanon was broken because my hand-written "official MTProto" reimplementation mismatched everything; a control on the universally-documented `boolFalse#bc799737` proved **my** algorithm wrong (`crc32("boolFalse = Bool") == bc799737` exactly), not theirs.
- **Catalogue-vs-wire id drift beyond `searchGlobal` — REFUTED.** All 823 catalogue ids checked against the mirror: exactly 1 mismatch, `messages.searchGlobal` (`0x6126a43c` vs `0x4bc6589a`). It is the single named entry in `KNOWN_MIRROR_DIVERGENCES` (`TLRegistry.php:349-351`), correctly bucketed `expected`, with the consequence documented in-place ("the registry serves #4bc6589a"). Not a defect.
- **Sibling/prefix collision in name→id lookup — REFUTED.** All lookups are exact `isset()`. 8 case/whitespace/underscore variants of `messages.sendMessage` all returned `isCallable=false`. No normalisation maps two names onto one entry.
- **Same method name in both artefacts — REFUTED.** `array_intersect_key` over823 × 185 → **0**; also 0 under lowercase, Pascal, and bare-name case-insensitive folding. Structurally stable: all 185 bot names start uppercase, 0 of 823 MTProto names do.
- **Cross-resolution between the two dispatch paths — REFUTED by execution.** `sendMessage`/`getMe`/`setWebhook` all REFUSED at `Client::assertEncodable` ("no TL schema signature"); `messages.sendMessage` ALLOWED. `BotClient.php:43-49` builds an HTTP URL and contains no reference to `MethodRegistry`/`TLRegistry`.
- **Numeric bot-id collision — REFUTED, structurally.** 0/185 bot records carry an `id`; the upstream `botapi-spec.json` carries none either, so `bin/generate-botapi-schema.php:34-41` emits no `id` key. The Bot API id space never enters the repo — there is no id to collide with.
- **Hand-edits or non-determinism in the 7 generated method files — REFUTED.** All 7 carry `@generated` (`Account.php:10`, `Auth.php:10`, `Contacts.php:10`, `Help.php:10`, `Messages.php:10`, `Users.php:10`, `Bots.php:10`). `--check` returned clean, tree hash identical before/after. No `time()`/`rand()`/`glob`/`usort` in the generator — `HEADER_DATE` is a hardcoded const, so the idempotence gate is deterministic.
- **A null from `describe()`/`isCallable()` flowing into a call — REFUTED.** No in-repo call site ignores either result; `Client::assertEncodable` (`Client.php:244-281`) runs before the offline branch and throws on both paths.
- **Silent no-op on a typo — REFUTED.** No `__call` exists on any generated group class; a typo throws `Call to undefined method`.
