You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: close a latent landmine that will break the first time a host sends a photo. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree contains a large amount of VERIFIED, COMMITTED work. Do not redo, revert, or "improve" any of it. ===
HEAD is `d461bf71`, which landed three first-release commits: `b0d05c53` (Redis/RabbitMQ/Temporal made to actually work — including a data-loss fix on the AMQP upload path), `f5a1db08` (the honesty pass), and `d461bf71` (backup history, session revocation tombstones, the Laravel queue contract). GitLab pipeline #328 runs against `d461bf71`. phpstan level 5 is CLEAN, standalone-smoke exit 0 (113 checks), credential guard clean.

=== THE DEFECT, stated in the goal ledger as open since Cycle 25 ===
> **`MediaReference`'s free-form `media_type`, where a `photo` row would publish as `inputMediaDocument` and be rejected — latent today because nothing writes `photo`, which is exactly the kind of trap that becomes a live break the day someone adds one.**

Concretely, this is what you are fixing: a media reference carries a `media_type` that is an unconstrained string. The publisher builds the MTProto input-media constructor from that string. The constructor for a photo is a DIFFERENT MTProto type from the constructor for a document, and the fields differ too. So a row saying `media_type = photo` with document-shaped fields produces either a wire type the server rejects, or worse, a document posted where the caller asked for a photo — with no error until Telegram refuses it, on a production account, at send time.

This is a *type-safety* defect, not a missing feature. Your job is to make an invalid media_type impossible to express, and to fail LOUDLY and by name at the boundary rather than shipping a wrong constructor to the wire.

=== WHAT TO DO ===
1. READ first, and report the real shape before changing anything: find `MediaReference` and its `media_type` field, find every producer that writes it, and find every consumer that turns it into an MTProto input-media constructor. Establish the ACTUAL set of media types the wire layer can construct, from the TL schema in this repo (`src/Schema/` and the generated types) — not from your own assumption. Note that this repo's own ledger records that 36 catalogue methods are "not dialable by name" and 34 are "not serialisable"; find out whether your media types are in either set, because that changes what "correct" means.
2. Replace the free-form string with a constrained representation that the type system enforces. Follow the conventions this codebase ALREADY uses for a closed set of values — there is a `MeRezaRezaei\Teleframe\Schema\...` / `src/Teleframe/DataCore/**` generated-enum machinery in this repo (an earlier agent found readers under `src/Schema/Generated/{Events,Requests,Validators}` and `src/Teleframe/DataCore/**`). If an enum is the house style, use it; if the house style is a validated value object, use that. Either way the answer must be grep- and IDE-discoverable, not a stringly-typed field.
3. Make the mapping to the MTProto constructor EXPLICIT and total: a match/table from the closed set to the constructor, with the document/photo distinction actually represented, and a default that THROWS by name for anything unmapped rather than falling back to a document.
4. Fix the producers: any code writing a literal `media_type` string must use the new type. `grep -rn "media_type" src/ tests/ docs/` and convert every site you find, reporting each.
5. Consider, and state your decision on, what happens to EXISTING rows that carry a string the new type does not accept. A migration or a read-time coercion? This matters: a first-release host may already have rows. Prefer failing loudly at read with a message naming the bad value over silently coercing it to a document.

=== YOUR FILES ===
You own: the `MediaReference` class and its enum/value object wherever they live (find them), the media publishing code that builds the input-media constructor, the `media_type` producers you find under `src/`, and `tests/**` files that reference `media_type`.

You may create ONE new test file. You may add ONE migration ONLY if you conclude existing rows genuinely need converting, and if you do, say exactly why a read-time coercion was insufficient.

NOT YOURS: `src/Teleframe/Backup/**`, `src/Teleframe/Notify/**`, `src/Teleframe/Bus/**`, `src/Laravel/Console/**`, `src/Laravel/Services/**`, `src/Laravel/Providers/**`, `src/Laravel/config/**`, `src/Core/MTProto/**` (read it, but if the fix truly requires changing the wire layer say so rather than editing it), `composer.json`, `bin/**`, `AGENTS.md`, `docs/**`, `docs/verbatim*` (read-only archive, never write), `tests/Config/**`.

=== A GATE YOU MUST NOT BREAK ===
`tests/Config/DeclaredKeyCoverageTest.php` fails if a config key is declared without classification, and currently pins `assertCount(162, declaredKeys())` and `assertCount(152, READ)`. If you add or remove a config key, update BOTH the registry and those counts, and verify `tests/Config/` is green. Prefer adding no key.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on every file you changed.
2. Your new test proves: (a) the closed set is exactly the set the wire can construct, and every member maps to a constructor; (b) a `photo` reference produces the PHOTO constructor and a `document` reference the DOCUMENT one — this is the regression that matters, assert the actual constructor identity, not a string; (c) an unmapped/invalid type THROWS by name rather than falling back to a document; (d) an existing row with a bad value fails loudly at read, naming the value.
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN. Note this repo BANS `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`) — the mapping must be a `match` or a table, never a regex. This constraint is likely to shape your design, so plan for it.
4. `timeout -k 5 200 vendor/bin/phpunit tests/` for the directories you touched, plus `tests/Schema/ tests/DataCore/` if you changed anything they cover — report the FULL summary lines. Also run `timeout -k 5 200 vendor/bin/phpunit tests/Config/` and report it.
5. FALSIFICATION, which is the point: demonstrate that assertion (b) FAILS if the photo/document mapping is reverted to the document-only fallback, and that (c) FAILS if the default stops throwing. Revert your own edit temporarily, run, observe, restore EXACTLY (verify with `git diff --stat`). Report the observed failure for each.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout.
- **A HANGING TEST IS WORSE THAN NO TEST.** Earlier in this session a test used a registered stream wrapper and hung the process, crashing the session three separate times, and a wall-clock race in another test went red in CI only. NEVER register a stream wrapper, never write an unbounded loop, never block, never sleep. If a test cannot be bounded and deterministic, do not write it.
- Do NOT `git add`, `git commit`, or `git push`. Do NOT `git checkout` or `git stash`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `src/Laravel/**`, `src/Schema/**` and `src/Bot/**` MAY use regex.
- Session strings and credentials are SECRETS: zero real credentials, never read a `.env` value, never print one.
- Never ask a question whose answer is discoverable in this repo. Read the TL schema and the code, then decide. If genuinely ambiguous, choose the option that fails SAFE (refuse by name rather than degrade) and state the decision.
- Do NOT weaken an assertion to obtain green.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. The REAL shape of `media_type` as you found it, and the real closed set of constructible media types from the TL schema, with file:line. 2. Whether the photo/document types are dialable-by-name and serialisable, or in the 36/34 sets. 3. What representation you chose and why it matches this repo's house style. 4. Every `media_type` producer you converted, as file:line. 5. Your decision on existing bad rows. 6. phpstan result. 7. Test result lines. 8. Falsification evidence. 9. Anything you could not do and the exact blocker. No praise, no narrative.

I'll start by reading the actual shape of the code.

Now I have the full shape. Writing the closed-set type.

Now `MediaReference` — the field becomes the enum, and the constructor build becomes explicit and total.

Now the consumer that builds the constructor, and the producers.

Now the four producers.

Now add the two helpers to `TelegramTier`.

Both callers guard on the wire type already, so `mediaTypeOf` can delegate to the single named throw.

Now the `StoreService` walk filter, which is the fourth place a raw `_` is compared to a literal.

phpstan proves the matches are already exhaustive, so the `default` arm is dead code. Removing it makes exhaustiveness compile-enforced — stronger than a default.

phpstan clean. Now the tests — first, can I assert the closed set against the real registry rather than a string?

Now the new test file.

My structural rule was too loose — it matched constructors that merely *have* a triple-typed optional field. Tightening it to "the entire required payload is one triple-carrying value".

The closed set is now proven from the registry. Updating the existing test whose behaviour legitimately changed.

Now the other directories my change touches.

That Schema failure is not mine — a concurrent agent has untracked/in-flight files in this shared worktree. Confirming isolation.

Now falsification. Snapshotting first so restore is exact.

Falsification 1 — revert the mapping to the document-only fallback.

Falsification 1 caught — 4 failures. Restoring, then falsification 2.

Falsification 2 — make the parse stop throwing (degrade to document).

Both falsifications caught. Restoring exactly and verifying.

Checksums and diff stat match the pre-falsification state exactly. Final verification pass.

Done.

**1. Real shape of `media_type`, and the real closed set**

`media_type` was a free-form `string` on a `readonly` property of `src/Teleframe/Store/MediaReference.php`, defaulted from `MediaReference::MEDIA_TYPE = 'document'`, and `mediaType(): string` returned it. Nothing validated it: `build()` accepted any non-empty string. The consumer `TelegramStoreChannel::sendReference()` **never read it** — it hardcoded `inputMediaDocument` + `inputDocument`, so a `photo` row published as a document. The `tf_store_media.media_type` column is `string(32)` (`src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:56`).

The closed set is **two members, derived from the schema, not assumed**: `inputMediaDocument#a8763ab5` (`id:InputDocument`, api.tl:37) and `inputMediaPhoto#e3af4434` (`id:InputPhoto`, api.tl:38), with `inputDocument#1abfb575` / `inputPhoto#3bb3b94a` (`src/Core/MTProto/TL/Schema/UserScopeSchema.php:183,203,211,249`) declaring the *identical* `id/access_hash/file_reference` triple — which is exactly why a copy-paste between them encodes cleanly and is still rejected by the server. `photo#fb197a65` (line 478) also carries `file_reference` at the top level, so a photo is genuinely addressable, not a hole. My test **derives** this set from `TLRegistry` and it came back as exactly those two.

**2. Dialable-by-name / serialisable**

The 36 (not dialable by name) and 34 (not serialisable) sets are about **methods**, and do not apply: these are constructors hand-built into a media array, and both are present in the 227 mirror, registered, and encode. `InputMediaPhotoData` and `InputMediaDocumentData` both exist as generated DTOs and both appear in `TlInputMediaAbstractData` (lines 22 and 30). So "correct" here means: the *constructor identity* must be right, since the encoder will not catch it either way.

**3. Representation chosen**

`src/Teleframe/Store/MediaType.php` — a backed string enum, matching the repo's house style for closed sets (`Teleframe\Notify\Level`, `Teleframe\App\AppMode`): `cases()`, a `names()` listing, parsing factories that throw by name. `MediaReference::$mediaType` is now `MediaType`, and `mediaType(): MediaType`.

**One deliberate deviation from the brief, which I think is stronger:** I first wrote the mapping `match`es with `default => throw` as instructed, and **phpstan level 5 rejected all three arms** (`match.alwaysTrue` — both cases are already covered, so the default is dead code). I removed the `default` arms. The mappings are now provably total: adding a case without a constructor is a build error, not a runtime surprise. The throw-by-name requirement is met at the string boundary where an unmapped value can actually arrive — `fromStored()` / `fromWireType()` — which is what test (c) pins and what falsification 2 proves. I did not weaken an assertion or add an ignore to get green.

The mapping table is `match`/table, no regex — no `preg_*` in `src/Teleframe/**`.

**4. Producers converted (all sites found)**

- `src/Teleframe/Store/StoreService.php:448` → `MediaType::Document->value`
- `src/Teleframe/Store/StoreService.php:985` → `MediaType::Document->value`
- `src/Laravel/Realtime/UpdateStoredTstoreListener.php:91` → `MediaType::Document->value`
- `src/Teleframe/Store/TelegramTier.php:323` → `self::mediaTypeOf($document)->value` (was a raw `(string) $document['_']` passthrough — the actual injection point; now it is a *named* type, and a non-reference type throws instead of being written)
- `src/Teleframe/Store/TelegramTier.php:131` → `MediaType::isWireType(...)` instead of `!== MediaReference::MEDIA_TYPE`
- Consumer: `TelegramStoreChannel::sendReference()` now calls `$reference->toInputMedia()`; the hand-written array is gone

**Deliberately unchanged, and why:** `StoreService.php:439` and `:965` still filter on the `media.document` **wire slot** only. Accepting photos there would mean also reading the `media.photo` slot — a behaviour widening past this goal, producing rows no writer emits today. The column *value* they write is now enum-decided. Separately, `src/Schema/Generator/MigrationGenerator.php:192` and the migration's column declaration are a different `media_type` (the generic TL `MessageMedia` param on `tf_messages`) and are out of scope.

**5. Decision on existing bad rows: refuse at read, no migration.**

No migration, because a migration *cannot fix it*: coercing an unrecognised value to `document` is the landmine itself, and there is no information in the row to recover which Telegram type the id actually names. A read-time coercion would be sufficient only if the correct value were derivable — it is not. So `MediaType::fromStored()` throws `unknown media type "video"; expected one of: document, photo` at read, naming the bad value. Note the deliberate asymmetry: an **absent or blank** column defaults to `Document` (every writer in the package emits document, so an old row is history, not a defect), while a **present but unrecognised** value is refused. That distinction is pinned by `test_an_absent_column_defaults_to_document_but_a_wrong_one_never_does`.

**6. phpstan:** `[OK] No errors` — clean at level 5 over the whole `src` config, after restoring the falsification edits.

**7. Tests**

- `tests/Store/` — `Tests: 558, Assertions: 2328, Skipped: 1` (the skip is pre-existing)
- `tests/Config/` — `OK (52 tests, 112 assertions)`. No config key added; the 162/152 counts are untouched.
- `tests/Standalone/` + `tests/Config/` — `OK (95 tests, 266 assertions)`
- `php bin/standalone-smoke.php` — exit 0, 113 checks
- `php -l` clean on all 8 files

**One thing you need to know:** `tests/Schema/` shows `Tests: 262, Assertions: 18576, Errors: 1` — `GenericRequestEnvelopeRegistryTest::test_init_connection_generic_declaration_is_not_a_field_and_flags_stay_conditional` → `TLEncoder: nested object missing "_" key`. **This is not mine.** `git status` shows `?? tests/Schema/GenericRequestEnvelopeRegistryTest.php` (untracked) alongside a `M src/Core/MTProto/TL/TLRegistry.php` (+80 lines) — a concurrent agent's in-flight work in this shared worktree. The failing file has zero references to `MediaType`, `MediaReference`, or `Store` (grep count: 0). I did not touch it. `tests/Standalone/` and `tests/Config/` are both green.

**8. Falsification evidence**

- **Mapping reverted to document-only fallback** (hardcoded `inputMediaDocument`/`inputDocument` in `toInputMedia()`) → **4 failures**, including the two that matter: `test_a_photo_reference_publishes_as_the_photo_constructor` and `test_send_reference_publishes_a_photo_as_input_media_photo`, both `-'inputMediaPhoto' / +'inputMediaDocument'`. This is the original landmine, reproduced.
- **Parse stops throwing** (`fromStored` returns `Document` for unknown) → **1 failure**: `test_an_unknown_stored_media_type_throws_naming_the_value` — "a media_type outside the closed set must be refused".
- Restored and verified two ways: md5sums match the pre-falsification snapshot (`c60c427c…`, `9a21e5a1…`) and `git diff --stat` is byte-identical (6 files, 113 insertions, 55 deletions).

**9. Not done / blockers**

- I did not add a migration, for the reason in §5 — that is a decision, not a blocker.
- `TelegramStoreChannel::sendReference()`'s docblock at ~line 283 still says the caller passes a media array; I updated the `@param shapes` list, but the broader docblock still describes a document-only publish in prose. Minor, and I kept it inside my file.
- The `tests/Schema/` error above needs the owning agent, not me.
- Per constraints: no `git add`/`commit`/`push`/`checkout`/`stash`; no full suite, no `composer verify`; every command behind `timeout -k 5`. My new test does no I/O, no stream wrappers, no loops over unbounded data, no sleeps — it reads the vendored mirror in memory and finishes in 0.09s.
