L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB. Only read. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: TELEGRAM PROTOCOL / SCHEMA CORRECTNESS against the wire. Establish these ground truths FIRST, by reading, then hunt for violations:
- The WIRE speaks Layer 227 (`EncryptedConnection::LAYER`). The schema CATALOGUE is Layer 229 (`composer extra.telegram-layer`). This gap is DOCUMENTED AND INTENTIONAL — never report it as a defect.
- File of record: `src/Schema/schema/sources/api_full.tl` self-identifies `// LAYER 227` (line ~3039); `api.tl` is layer 229. `TL_telegram_v227.tl` also exists. Verify which one the generator actually parses and say so.

HUNT:
1. Layer drift INSIDE the shipped code: any place a layer-229 constructor/method name is used on the 227 wire, or vice versa. Check `src/Core/Methods/`, `src/Bot/Methods/`, `MethodRegistry` (`src/Schema/schema/methods-mtproto.json`, `methods-botapi.json`), and `Methods::__callStatic` group resolution. A method that does not exist at 227 would fail only at RUNTIME against a real server.
2. Constructor-id / crc32 correctness: the TL constructor ids are embedded in generated code. Find any generated method or constructor whose embedded id does not match the one the parser would compute from the .tl (the classic failure is a copied id that silently targets the WRONG Telegram method). Spot-check the highest-traffic ones (messages.getHistory, messages.sendMessage, updates.getDifference, messages.channelMessages, messages.search) by recomputing.
3. Method name → method-id resolution: a name that resolves to the WRONG method (a fuzzy/normalised match picking a sibling), an ambiguous name silently taking the first, or a name that should resolve but returns null and is then called anyway.
4. Bot API vs MTProto id space: Bot API dialog ids and MTProto peer ids overlap ([core.telegram.org/api/bots/ids](https://core.telegram.org/api/bots/ids)). Find every place the two are compared, joined or converted WITHOUT the documented transform, and every place a signed 64-bit bot id passes through JSON where a JS consumer would lose precision above 2^53.
5. `int128`/`int256`/`#` (nat) and `!X`/`%X` flags: verify the runtime codec cannot silently corrupt them. Prior analysis says int128/int256 reach only two API methods' `public_key` and are not mirrored — confirm, and state what happens if one ever IS mirrored.
6. `bytes` vs `string` confusion: MySQL error 1366 is exactly "a TL bytes field decoded as text". Find any place a bytes value is passed where a string is expected, or decoded as text.
7. Entity offsets: verify against [core.telegram.org/api/entities](https://core.telegram.org/api/entities) that offsets/lengths are UTF-16 code units everywhere they are produced or consumed, and that no code slices a UTF-8 string with them.
8. Regeneration fidelity: does anything hand-edit a generated file, and does `bin/regenerate` actually reproduce the committed tree?

METHOD: for each finding, quote the .tl line AND the PHP line. REFUTE each suspicion.

You MAY nest children (L3, depth cap 5) — split method-id/crc32 | layer drift+botapi ids | bytes/flags/entity offsets. Explicitly encouraged.

RETURN: numbered findings (severity, file:line, defect, trigger, confidence+refutation) PLUS the ground-truth table of which .tl the generator parses and the verified layer statements. Then "RULES OUT".

I'll start by establishing ground truths, then fan out. Let me first probe the environment and register per protocol.

Two structural facts already: `TL_telegram_v227.tl` lives at a **top-level `schema/sources/`**, not under `src/Schema/`. Let me pin which `.tl` the generator actually parses.

Two distinct 227 corpora confirmed. Let me verify the loader logic and file identity before fanning out.

Ground truths locked. Now registering and fanning out to L3 children per the three-way split.

Registration row suppressed — this lane is under an explicit read-only ABSOLUTE RULE (never edit/create), which overrides the doctrine's write-a-row gate. Noting it in my return. Fanning out now.

Three L3 children dispatched. While they work, I'll do my own cross-cutting checks on the regenerate fidelity question (item 8), which no child owns exclusively.

`src/Schema/Generated: files=0` is unexpected — the committed-tree regeneration gate compares against it. Let me verify.

My glob was non-recursive — 3389 files live under subdirs. Let me check markers properly and run the idempotence gate to a temp out-dir (never the repo).

AGENTS.md claims every generated path carries `@generated`, but `src/Schema/Generated/` has **zero**. Let me check whether a different marker is used before reporting.

All 3389 marked `GENERATED — do not edit` (a different string than AGENTS.md claims). Now the idempotence gate, run to `/tmp` only — never the repo.

Regeneration runs in background (bounded by its own child commands). Let me continue cross-cutting checks while it runs and the children work.

Both runs produced identical manifest hash. But "regenerated: 3 files" against a committed tree of 3389 is a red flag. Let me diff properly.

Idempotent (3390 files, A==B). Now the committed-tree comparison per the documented gate.

6-model drift (264 vs 258). The working tree is dirty with concurrent lanes — I must distinguish committed drift from in-flight uncommitted work.

Working tree `src/Schema/Generated` is **clean vs HEAD**, so this is genuine committed drift. Let me identify the 6 models.

Only the manifest differs — all 3389 PHP files are byte-identical, yet the manifest counts 264 vs 258. Let me pin down what the 6 are.

Notable: the committed manifest declares **264 models / 420 relations** but only **258 model files exist**. Also `crc_mismatches` is a built-in gate — let me read it.

The manifest self-reports **7 `crc_mismatches`** and `layer: 227`. Let me determine whether those mismatches are real or a broken crc routine — high value.

My first normalization wrongly included the `#id` digits. MTProto strips the id first — recomputing properly.

Let me validate my crc routine against a known-good canonical id before trusting any mismatch claim.

**Crucial refutation**: my own routine mismatches even canonical known-good ids. My crc implementation is wrong, not the repo. The correct algorithm is a rolling CRC32 with a custom polynomial, not PHP's `crc32()`.

Still wrong — I'm hand-rolling a known-tricky algorithm. The repo already has a correct implementation. Let me use the shipped parser's own crc rather than invent one.

The repo uses `crc32b` (byte-order-swapped), not `crc32`. Let me verify with the repo's own code — this is the authoritative check.

Now let me check whether these 5 are genuine or a known-normalization artifact, and verify high-traffic method ids with the repo's own machinery.

Methods live under `types`. Let me run the high-traffic spot-check properly.

All 4 resolvable high-traffic ids MATCH. Let me check the real name for channelMessages and diagnose the 5 mismatches.

`messages.channelMessages` is a **constructor**, not a method — my lookup only scanned `methods`. Let me verify its id and diagnose the 5 mismatches.

A potential real signal: `messages.channelMessages` is at line 285 of the wire file but absent from parsed types. Let me verify carefully before claiming it.

Let me diagnose the root cause of the 5 crc mismatches — that's the highest-value open question.

Types are keyed by type name; the mismatches are constructor-level. Let me diagnose the `user` constructor — is the `.tl` itself drifted, or the normalizer?

Let me check git history on the `.tl` sources — hand-editing would explain the mismatches (hunt item 8).

Commit `76545272` mentions regenerate silently deleting models. Let me check the manifest drift against that history.

Key lead: HEAD manifest claims **264 models** but the tree and regeneration both give **258**. Let me confirm whether the manifest was hand-edited.

Manifest says 264, disk and regeneration both say 258 — a real 6-model drift. Let me confirm, then collect children.

Confirmed committed drift. Now collecting the three L3 children.

Child1 delivered a strong report. Collecting the other two.

Child3 (codec/entities) still running. Re-arming the wait — I must not end my turn on a running lane.

Still running. Per the first-hit rule, a registered child that has produced work is collected, not cancelled. Meanwhile, let me independently verify the highest-severity claim from child1 myself — `storage.fileWebp`.

Independently confirmed — this is the standout finding. Let me verify the runtime consequence directly.

Independently confirmed: the real `.tl` id `0x1081464c` is **undecodable** while a wrong id is live. Re-arming the wait on child3.

No offset computation there. Let me find where entity offsets are actually produced — this is the UTF-16 question in my own scope.

Validation uses `CoreEntityParser::getUtf16Length()` — the correct primitive. Let me verify its implementation.

Correct UTF-16 code-unit counting (surrogate pairs = 2 units). Now let me check consumers that *slice* with these offsets.

Those substr calls are URL/line splitting, not entity-offset slicing. Re-arming the wait on child3.

All three children collected. Let me independently verify the CRITICAL `file_reference` finding before reporting it.

Confirmed: `file_reference:bytes` → `$table->text()` → raw `(string)` cast. Let me do a final check on the manifest drift before writing up.

All findings verified. Reporting.

---

# PROTOCOL / SCHEMA CORRECTNESS — HUNT REPORT

**Compliance:** read-only throughout. No file created/edited/staged/committed/reverted/stashed/checked-out. No migrations, no `php artisan teleframe:*`, no DB writes. All commands `timeout -k 5`-bounded 10–40s. **One named failure: my first `get_delegation_status(wait_ms=60000)` returned MCP error -32001 (MCP-layer timeout, not a command exit-124); retried at 55000ms.** Regeneration ran only to `/tmp`, never the repo. **Registry row deliberately NOT written** — the doctrine's registration gate requires a file write, which this lane's ABSOLUTE RULE forbids; the doctrine defers to an explicit no-write order.

## GROUND TRUTH TABLE

| Fact | File of record | Verified |
|---|---|---|
| **Wire layer = 227** | `src/Core/MTProto/Connection/EncryptedConnection.php:38` `const LAYER = 227` | read + live read-back |
| **Catalogue layer = 229** | `composer.json:141`, `src/Schema/schema/schema-manifest.json:2` | read |
| **Generator parses** `schema/sources/TL_telegram_v227.tl` | `TeleframeSchemeLoader.php:98` globs `dirname(__DIR__,3).'/schema/sources'`; `bin/audit-fidelity.php:654` | read + executed |
| **Wire mirror** = `src/Schema/schema/sources/api_full.tl`, `// LAYER 227` @ **:3039** | — | read |
| **Catalogue** = `src/Schema/schema/sources/api.tl`, `// LAYER 229` @ **:3117** | — | read |
| `TL_telegram_v227.tl` ⇄ `api_full.tl` | `diff` → **IDENTICAL** (byte-for-byte) | executed |
| Parser-computed layer | `TlParser::parseFile("api_full.tl")->layer` = **227** | executed |

**Answering your question directly:** the generator parses the **top-level `schema/sources/`** corpus, not `src/Schema/schema/sources/`. They are byte-identical, so no drift — but the task brief's framing was right that both exist, and the live one is the top-level one. `regenerated: … 664 types, 1685 constructors, 799 methods`.

The 227-wire / 229-catalogue gap is documented and intentional. **Not reported as a defect anywhere below.**

## FINDINGS

**1 — CRITICAL — `storage.fileWebp` encoded under an id Telegram never defined** · `src/Core/MTProto/TL/TLRegistry.php:170`
`.tl` (all three corpora, `:86`): `storage.fileWebp#1081464c = storage.FileType;` — PHP ships `storage.fileWebp#2d298958`.
I executed it: `TLRegistry::id('storage.fileWebp') = 2d298958`; `nameOf(0x1081464c) = NULL`.
**Trigger:** any server reply carrying the real id → `TLDecoder` throws; conversely a peer echoing `0x2d298958` decodes *silently into the wrong constructor* — the worse direction. **Confidence: CONFIRMED by execution.** A full sweep of all 2,398 id-bearing lines found exactly this one disagreement. The shipped guard misses it because `mirrorIdDivergenceReport()` compares only *functions*; this is a *type*.

**2 — CRITICAL — raw binary into `utf8mb4` TEXT: this is your MySQL 1366** · `StoreService.php:451,988`
`api_full.tl` `file_reference:bytes` → `2026_09_20_000100_create_tf_store_tables.php:59` `$table->text('file_reference')` (no charset — **0 migrations declare any charset/collation**) → written raw as `(string)($document['file_reference'] ?? '')`. I confirmed the Store layer applies **no** `bin2hex` to this value (the only 2 hits are vault-salt/MAC), and confirmed raw provenance: `TelegramStoreChannel.php:663,1015` feeds the same field into `inputDocumentFileLocation`, which *requires* binary. **Trigger:** any byte ≥ 0x80 invalid in utf8mb4, or a NUL → 1366, and the `updateOrInsert` aborts the caller's transaction. The only test uses `base64_encode('ref-bytes')` — pure ASCII, structurally cannot reproduce it. **Confidence: CONFIRMED.**

**3 — HIGH — `tf_documents_attributes.waveform` is a 127-raw-byte ceiling; the in-flight fix misses it** · `2026_09_14_200020:43`
`api_full.tl:636` `waveform:flags.2?bytes` → `$table->string('waveform', 255)`. The column is hex-flagged, so hex doubles width → 255 chars = **127 raw bytes**. The in-flight `2026_10_08_000200_…widen_bytes_columns` names `waveform` in its own docblock as exceeding 1024 raw bytes, but its `COLUMNS` constant lists only three `*.bytes` thumbs columns. **Docblock and code disagree; the code is what runs.** **Trigger:** voice note waveform >127 bytes → MySQL 1406, which *is* in `MirrorFactWriter::VALUE_NOT_STORABLE_MYSQL_CODES` → **row silently skipped**. `grep waveform tests/` → zero hits; unwatched. **Confidence: CONFIRMED.**

**4 — HIGH — committed manifest is stale: says 264 models, tree and regeneration both say 258** · `src/Schema/Generated/schema-manifest.json`
I ran the documented gate to `/tmp` only. **A≡B (idempotent, 3390 files).** All 3389 PHP files are byte-identical — **only the manifest differs**: `models: 258 vs 264`, `model_relations: 408 vs 420`, hash mismatch. `src/Schema/Generated/` is **clean vs HEAD**, so this is genuine committed drift, not concurrent work. Last touched by `5cfa93ed`. **Confidence: CONFIRMED** — the regeneration-idempotence gate (item 8) does reproduce the tree *except* this stale manifest, which it does not catch because both files agree on the PHP.

**5 — HIGH — `api_full.tl`'s `// LAYER 227` label is false, and the guard structurally cannot catch it** · `api_full.tl:3039`
`TLRegistry.php:202-213` says so in its own words: *"this mirror is LAYER-229 content"*. Independently measured: **787 of 790** function lines are byte-identical to the 229 catalogue, including `suggested_post:flags.22?`/`rich_message:flags.23?`. `TLRegistry.php:371-377` claims the id check *"would have caught"* this — it cannot, because both files declare `#fef48f62`. Executed the guard: returns 1 entry (`messages.searchGlobal`), 0 unexpected. `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:272` actively **pins** the false label. Three mutually contradictory layer labels in-repo. **No live misbehaviour — a detection hole plus contradictory labels.** **Confidence: CONFIRMED.**

**6 — HIGH — Bot-API group/channel ids are unresolvable in the notify path** · `DialogPeerResolver.php:125`
Index keyed by raw positive MTProto id (`:178,194`); the `chat_id` received is Bot-API. `:36-38` explicitly *declines* the `-100` transform — inverting the problem, since the **inbound** id is what needs converting. **Trigger:** `Topic::define(..., chat: -1001232026269)` → throws `NotifyException`; child executed `-1001232026269` and `-424242` (both throw), while `1232026269` resolves. Fails **loud** — no misdelivery. The only `-100` strip in the tree is `BackfillCommand.php:441-455`, unshared. **Confidence: CONFIRMED by execution.**

**7 — HIGH — `TLEncoder` bypasses its own `int128`/`int256` guards** · `TLEncoder.php:63`
`TLSerializer::packInt128/256` (`:113,124`) enforce length and throw; `encodeValue` uses `str_pad((string)$value, …)`. Executed: `12345` → **ASCII digits `3132333435`**, not an LE integer; 20 bytes → 20 bytes → **stream desync**. Safe today only because every live caller passes exactly-16-byte `random_bytes`. **Confidence: CONFIRMED (executed).**

**8 — HIGH — method-builder drift gate is wired into nothing** · `bin/generate-method-builders.php`
Sole writer of `src/{Core,Bot}/Methods/Generated/`. `.github/workflows/` has **zero** references; `composer verify` = guard+test+stan+smoke. `--check` exists but nothing runs it. **Trigger:** hand-edit a builder body or forget to regenerate → every gate stays green.

**9 — MEDIUM — `MethodRegistry` merges both id spaces into one unprefixed map** · `MethodRegistry.php:83`
`$methods[(string)$name]` inside the mtproto/bot-http loop (`:67`); bot loads **second**, so a name collision silently lets bot-http win. No guard, no disjointness test. *Latent — see RULES OUT 4.*

**10 — MEDIUM — `MessagePlanValidator` applies MTProto grammar to Bot API methods** · `MessagePlanValidator.php:52-57,126`
No `$method->api` check; `assertEntity` hard-requires `str_starts_with($type,'messageEntity')`. Executed: throws on a legitimate Bot API `MessageEntity` shape. Reachability **SUSPECTED** — all 7 in-repo call sites use the 1-arg default.

**11 — MEDIUM — the mirror crc self-check is blind for 5 constructors** · `TlCanon.php:43`
`user`, `channel`, `channelFull`, `message`, `userFull` — all carry a second `flags2:#` that `stripHexId` leaves inside the hashed string. **Bounded impact:** stated ids are the wire truth and are what's used; `strict` is never enabled at any of the 14 `parseFile()` sites, so nothing throws. I confirmed **no id-less line carries `flags2:#`**, so the invent-path cannot fire. Five candidate corrections all failed to reproduce — **I am not asserting which variant is correct.**

**12 — MEDIUM — `int` decodes unsigned but encodes signed** · `TLEncoder.php:59` vs `TLDecoder.php:76`
Executed: `error_code: -1` → encodes `ffffffff` → decodes as **4294967295**. `long` unaffected (`unpack('P')` is signed).

**13 — MEDIUM — the Redis bus silently *corrupts* `bytes`** · `StreamSchema.php:57-62`
`JSON_INVALID_UTF8_SUBSTITUTE` is payload-wide, not text-scoped as the docblock claims. Measured `fffe0041` → `efbfbdefbfbd0041`, **irreversibly lossy**. Note the asymmetry: the bus corrupts *quietly* while the raw path 1366s *loudly*.

**14 — MEDIUM/LATENT — `MirrorKeySpec::childColumns()` drops the `hex` flag** · `MirrorKeySpec.php:133`
Rebuilds `new MirrorColumn($name,$type)`, omitting `hex`. Live at `MirrorTableResolver.php:811`. I ran the real resolver over all 903 tables: `keyColumns ∩ hexColumns` → **NONE**. Unreachable today; a trap for the next catalog entry.

**15 — MEDIUM — the documented workaround for #6 is unrepresentable** · `UserScopeTransport.php:373`
The docblock says "put a ready InputPeer array on the topic row", but `Topic::__construct` types it `int|string|null` — an operator following it hits a TypeError.

**16 — LOW** — `trim()` on raw `bytes` (`StoreService.php:757`) → NUL-only reference trims to `''`. **Fix with #2, not after**: widening to `longBlob` *promotes* this from latent to active. Two notify test fixtures (`PeerResolverSeamTest.php:38`, `UserScopeTransportReachabilityTest.php:119`) use negative chat ids, which real MTProto never sends — **the only assertions covering a "supergroup", passing only because the fixture contradicts Telegram.** `HistoryIngestContractTest.php:76` pins a Bot-API-spelled id as "the shape DialogDiscovery produces" (it isn't). No wire-conformance test pins the encoder against a captured frame — `FakeHandshakeServer` reuses `TLEncoder`, so the suite is circular.

**⭐ Your int128/int256 question — prior analysis REFUTED and corrected.** int256 is *not* the only exposure. `TLRegistry.php:53,57` hardcode `resPQ nonce:int128` and `req_DH_params` — these are the **live MTProto DH handshake** (`AuthKeyFactory.php:203`). `int256` truly is confined to `api_full.tl:2918,2939` `public_key`, and no code calls those methods.
**If one ever were mirrored** (traced and confirmed): raw binary → `utf8mb4` → **MySQL 1366 → row silently skipped, no exception.** Not overflow, not TypeError, not base64 corruption, not hex. It is unmirrored **mechanically, not by policy** — `resPQ`/`req_DH_params` aren't `.tl` types (hardcoded) and `phone.*` are methods, so no mirror entry *can* exist. **The safety is an accident of schema placement; nothing enforces it.**

## RULES OUT

1. **Layer drift in shipped code — REFUTED.** All 29 hardcoded Telegram method-name literals present in **both** corpora (`wire=1 cat=1` for every one). All 23 `NOT_IN_WIRE_MIRROR` methods have **zero** call sites. 229-only fields (`rich_message`/`suggested_post`) appear only in migration columns and comments, never as encoder input.
2. **High-traffic method ids — ALL MATCH.** Recomputed with the repo's own `TlCanon`: `messages.getHistory#4423e6c5`, `messages.sendMessage#fef48f62`, `updates.getDifference#19c2f763`, `messages.search#29ee847a` — all identical. `messages.channelMessages#c776ba4e` is a **constructor**, not a method (my first lookup wrongly scanned only `methods`).
3. **Entity offsets — REFUTED, correctly UTF-16.** `EntityParser.php:395-400` implements the spec verbatim (`mb_convert_encoding` → `strlen`/2). Measured emoji→2, CJK→2, Persian→4; executed `htmlToEntities("<b>🎉</b> tail")` → `length 2` (bytes would say 4, codepoints 1). Used at all 12 producer sites with **no parallel implementation** anywhere, so no site can drift. No `substr`/`strlen` consumes an entity offset.
4. **Bot API ⇄ MTProto numeric id collision — REFUTED structurally.** 0 of 185 bot records carry an `id`; the upstream spec carries none, so no Bot API id ever enters the repo. **0/823 MTProto vs 0/185 bot name collisions** (also0 under lowercase/Pascal folding). Cross-resolution refused by execution: `sendMessage` rejected at `Client::assertEncodable`.
5. **Signed-64-bit through JSON — NO FINDINGS.** All 38 `json_encode` sites traced. `access_hash` (the strongest candidate) **never** reaches any of them. Centrifugo ships a per-dialog counter and uses `sprintf('%d')` for channel names (verified 64-bit-safe). `JSON_BIGINT_AS_STRING` absent but unneeded — every JS-reachable value is bounded well under 2^53.
6. **Mirror layer writing raw binary — REFUTED.** `MirrorFactDecomposer.php:626-631` hex-encodes on `$column->hex`; ran the real resolver, **48 columns carry `hex=true`**, pinned by `MirrorBytesColumnEncodingTest`. **The mirror is correct** — #2/#3 are Store-path exceptions, not a mirror bug.
7. **Maybe-flag missing byte — REFUTED (this refuted a child's CRITICAL).** That byte belongs to TDL's `Maybe<T>`, not `flags.N?Type`; `Maybe<` appears **0 times** in all three schemas. Corroborated: 1459 non-true conditional fields vs 1106 `?true` — if each were a byte short the library could never call Telegram.
8. **crc32 > 2³¹, nat-vs-crc ids, `!X` leakage — REFUTED.** All 1272 constructors >`0x7FFFFFFF` pack correctly; `.tl` carries literal hex so crc is computed only for id-less lines; `TLRegistry::VECTOR = 0x1CB5C415` matches `api_full.tl:6`.
9. **Hand-edits in generated method files — REFUTED.** All 7 carry `@generated`; `--check` clean; no `time()`/`rand()`/`glob`/`usort` in the generator.
10. **Name-collision / null-into-call / silent no-op — REFUTED.** All lookups exact `isset()`; 8 variants of `messages.sendMessage` all `isCallable=false`; `assertEncodable` runs before the offline branch and throws; no `__call` exists, so a typo throws.

**Self-correction worth recording:** I twice nearly reported a false positive on the *checker*. My first "142 crc mismatches" were leading-zero padding artifacts of my own regex (137 of them). Then my hand-rolled "official MTProto" crc mismatched *everything* — a control on the universally documented `boolFalse#bc799737` proved **my** algorithm wrong (`crc32("boolFalse = Bool") == bc799737`), not the repo's. The repo uses `hash('crc32b', …)` (`TlCanon.php:27`) — byte-order-swapped, which is why plain `crc32()` failed. Two children independently made the same class of error and self-corrected; all three required a known-good control to separate "the code is broken" from "my probe is broken."

**Two caveats on confidence.** Findings #1, #3, #7, #12 were re-executed by me directly, not just reported by a child. But **`DialogPeerResolver` (#6) and `MessagePlanValidator` (#10) were not re-executed by me** — they carry the children's execution results; treat them as high-confidence-but-single-sourced. And #1's *runtime* consequence (which of the two directions fires first) is reasoned from the decoder, not observed against a live server.
