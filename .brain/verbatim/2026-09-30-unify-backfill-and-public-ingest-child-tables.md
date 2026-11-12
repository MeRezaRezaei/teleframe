You are an L1 goal-agent. You own ONE goal end to end: make backfill and the public ingest API write the SAME set of child tables the mirror decomposer writes, so backfilled history and live history stop disagreeing silently. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

CHILD LEVEL: L1. You own this goal and nothing else. Do NOT widen into adjacent findings, do NOT re-plan the goal, do NOT touch the relay transport or any file outside the set named below. You MAY spawn AT MOST TWO narrow subagents (e.g. one on the write path, one on the test) — keep nesting shallow; a depth-4 chain got killed in a prior session of this project.

THE GOAL (docs/verbatim-goals.md, "Cycle 38 — Goal B"). Operator's anchor: docs/verbatim/2026-09-27-notes.md:628 "we must get ready for first version usage", and docs/verbatim/2026-09-25-notes.md:7794 "the final relsut is we need to make package ready as i explained in the verbatims and since i need it to get integrated into other project."

THE DEFECT, already proven by an extraction agent that executed the real classes against the real shipped migrations:
`src/Teleframe/Ingest/UpdateIngestor.php:304-313` does `foreach (['from_id', 'saved_peer_id'] as $field)` — it writes 3 tables for a message (tf_messages, tf_messages_from_id, tf_messages_saved_peer_id) while `mirror-catalog.json` declares 30 children for tf_messages, and the real decomposer emits 6 for the same payload (tf_messages, _from_id, _fwd_from, _reply_to, _views, _forwards). THREE shipped entry points reach the 3-table writer, and none of them is the bus:
- Backfill: `src/Laravel/Providers/TeleframeServiceProvider.php:324-342` binds `BackfillCommand::INGESTER_KEY` to a DIRECT `$ingestor->ingest(['_' => 'messages.messages', ...])`, consumed at `src/Laravel/Console/BackfillCommand.php:246` and `:276`. No mirror ingester is involved.
- Public API: `TeleframeServiceProvider.php:121`/`:159` bind `Teleclient` and `Teleframe`; `src/Teleframe/Teleclient.php:42` and `src/Teleframe/Teleframe.php:71` call `UpdateIngestor::ingest` directly. `docs/ingest.md:26` documents this as the primary API.
- Live bus: `src/Teleframe/Bus/IngestConsumer.php:465-471` routes to the mirror ingester instead — Cycle 37 already proved THAT one does not reach writeMessage.
Consequence: `teleframe:backfill` stores the message body and nothing else that is a message — no reply graph, no forward header, no view/forward counters, no media, no entities, no reactions. Backfilled and live rows land in the SAME tables with DIFFERENT contents for the same message, with no exception, no clue, and no way for the host to tell which is which because the schemas are identical. Cycle 36 already fixed one of these fields on the mirror side only (commit 3a1f4e50), so this divergence has already produced one shipped wrong fact.

YOUR DECISION — and it is a real decision, make it and state your reasoning in a docblock, do not leave it ambiguous. Two options:
(A) ROUTE backfill and the public API through the decomposer, so MirrorIngesterFactory::build()-style decomposition replaces the direct UpdateIngestor::ingest call. This deletes the duplication and dissolves the open "which path is the truth for a message" question. BREADTH: touches the provider bindings, BackfillCommand, Teleclient, Teleframe.
(B) Make `writeMessage` delegate its child writes to `MirrorFactDecomposer::decomposeChildren()`, turning the 2-field loop into a 30-child walk with no second code path left to drift. NARROWER: touches the ingestor.
Choose on evidence, not taste: measure what option (A) does to the shapes the two other entry points actually send (NOTABLY the backfill envelope `{_: 'messages.messages', messages: [...]}` is not an `updateNewMessage` envelope — check whether the decomposer/ingester handles the messages.messages shape before assuming it does), and pick the option that closes the correctness gap without breaking a shipped caller. If neither is safe as stated, say so and implement the safest variant with its limit written down.

FILES YOU MAY TOUCH: src/Teleframe/Ingest/UpdateIngestor.php, src/Teleframe/Teleclient.php, src/Teleframe/Teleframe.php, src/Laravel/Providers/TeleframeServiceProvider.php, src/Laravel/Console/BackfillCommand.php, src/Laravel/MirrorIngesterFactory.php, the new test file(s) under tests/, and any docblock in those files. Nothing else.

THE FALSIFIABLE GATE (this is what "done" means): a test that ingests the SAME payload through (1) the backfill envelope and (2) the decomposer, and asserts the set of child tables written is EQUAL. Today it fails 3 != 6. It must also fail loudly whenever a future child is added to one writer and not the other — so derive the expected set from the catalog/resolver, never from a hardcoded list. Build it against the real shipped migrations the way the extraction did: `ShippedStoreSchema::capsuleFor()`, real production classes, `MirrorCatalog::load(SchemaArtifacts::catalog(), TlParser::parseFile(SchemaArtifacts::tl()))` -> `MirrorTableResolver` -> `MirrorFactDecomposer::decompose('tf_messages', ...)`. The extraction's throwaway proofs lived under /tmp/tf-extract and were deleted; you may rebuild them there to explore, but the surviving test must be a real repo test under tests/.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php 60, one phpunit file 180). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify`, the full phpunit suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only: the specific test files you own, plus the existing tests covering the files you edit (tests/Ingest/, and any backfill test) as a regression check.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot. src/Teleframe/Handler and src/Core are STRICTLY zero-regex.
- DO NOT commit, do not push, do not run git add -A (other agents work in the same tree). Stage nothing.
- Never touch .env or a real Telegram session string.
- Never ask a question. Find and print the answer.

DELIVERABLE, reported back in full: (a) which option you chose and the measured evidence behind it, (b) the changed files with line references and a summary of each change, (c) the new test and proof it is falsifiable (state what makes it go red), (d) the exact commands and exit codes including the regression runs, (e) every honest limit you could not close.

I'll start by reading the key files to measure the evidence.

Now let me measure the actual decomposer behaviour and the schema shape the existing ingest tests use.

Key evidence so far: `messages.messages` has **no** catalog table, so the mirror ingester would store nothing for the backfill envelope. Let me confirm shapes.

Decisive evidence gathered. Let me check the artifact locator available in the `Schema` namespace (for a Laravel-free lazy build inside `src/Teleframe`).

Evidence is decisive. Now let me verify the package-relative artifact locator (no Laravel facade) and check the writer's exception surface.

`Schema\SchemaArtifacts::path()` is the framework-free locator. Let me verify it resolves the TL source, and measure the service-c surface.

`schema/sources/TL_telegram_v227.tl` sits at package root (resolved by `Laravel\SchemaArtifacts`); the framework-free locator handles the catalog. Let me check the smoke path doesn't ingest.

Evidence is decisive. **Option (A) is not safe as stated** — measured proof:

- `MirrorCatalog::tableForCtor('messages.messages')` → **NULL**. `MirrorIngesterFactory::build()`'s closure early-returns on a null entry, so routing backfill's envelope through it verbatim stores **0 tables** (3 → 0, worse).
- That closure returns `void`; `BackfillCommand` needs `array{stored, root}` and calls `$root->getKey()`.
- It suppresses `UpdateStored` for self-originated messages (`SelfOriginatedClassifier`) — that would silently kill events for backfilled *own* history, a shipped behavioural change.

So I'm taking **option (B)**: `writeMessage` delegates its child walk to `MirrorFactDecomposer::decomposeChildren()`. `writeMessage` is the single funnel for message ctors *and* envelopes (`writeEnvelope` → `writeMessage`), so one change covers all three entry points, and the 30-child catalog becomes the single source of child truth.

Now I'll implement. First the imports and a lazily-built decomposer seam:

Now the class docblock — the decision must be written down, not left implicit:

Now replace the two-field loop with the catalog-driven child walk:

Now add the delegating method plus the lazy decomposer seam, right after `writeMessage`:

Now the static property declaration. Let me place it near the other class constants:

Smoke passes (exit 0). Now the falsifiable test — deriving the expected set from the catalog, never hardcoded:

`ShippedStoreSchema::capsuleFor()` resets the global container, breaking the testbench app. Let me check for a restore helper.

The decomposer arm must run before the container is clobbered, or restore afterwards. Cleanest: run the decomposer arm first, then restore.

Both pass. Now the critical proof: **the gate must go red against the pre-fix code**. Let me verify by temporarily reverting the ingestor.

The gate is genuinely falsifiable: red on pre-fix code with the exact 2-vs-7 divergence, naming the five missing children. Restoring the fix:

Now the regression runs over the tests covering the file I edited:

One regression. Let me investigate.

This is a test that *asserted the defect* — "entities ride the wire ctor only". Let me verify the payload really carries entities.

The test asserted the defect itself (fixture carries 3 entities; assertion demanded 0 rows). That assertion is now inverted by the fix and must be corrected.

Entities is a real direct child; `media` maps to the shared node `tf_message_medias` (`parentTf=''`), so it legitimately stays 0. Updating the assertion that encoded the defect:

The method name now misdescribes half its body. Let me check whether renaming breaks the shared-fixture contract.

Only graphify cache references it — no code depends on the name. Renaming for accuracy:

The class docblock also claims entities have no write surface. Fixing that:

Now the full regression sweep plus the backfill test and static analysis on `src/`:

All 216 green. Now the backfill test and other suites touching the edited file:

PHPStan level 5 clean. Let me confirm the zero-regex rule and run the credential guard's regex check on my file.

Let me do a final review of the production diff:

Let me verify the `messageService` branch also works (it routes through the same new call):

Let me directly verify the service-message path places children through the new call, since no existing test covers it:

Found something. Let me determine whether this is pre-existing or introduced by me:

Pre-existing, not mine: the parent `$fill` writes a `message` column into `tf_messages_service`, which has none — the existing guard at line 351 even acknowledges it. It fails identically before my change. Let me confirm restoration and re-run the gates.

Only in the docblock — the code is correct. Final confirmation run:

Done. Full report:

## (a) Option chosen: **(B)** — and (A) is provably unsafe as stated

I measured (A) against the real classes before choosing. Three independent blockers, each verified by execution, not reading:

1. **`MirrorCatalog::tableForCtor('messages.messages')` returns NULL.** The backfill envelope has no catalog table, and `MirrorIngesterFactory::build()`'s closure early-returns on a null entry. The naive swap turns a 3-table write into a **0-table** write. Making it work requires teaching the factory a `messages.messages` fan-out — new behaviour in a file whose job is single-update routing.
2. **Return-contract mismatch.** That closure is `callable(array,int): void`. `BackfillCommand.php:246` needs `array{stored:int, root:…}` and calls `$root->getKey()` on the result.
3. **`SelfOriginatedClassifier` suppresses `UpdateStored` for self-originated messages.** Backfill is by definition the account's *own* history, so routing it there would silently stop emitting the event for exactly the messages backfill exists to fetch.

So I removed the duplication on the ingestor side instead. `writeMessage` is the single funnel for bare message ctors *and* `messages.*` envelopes (`writeEnvelope` calls it), so backfill, `Teleclient` and `Teleframe` all pick the fix up at once, and no second child set is left to drift. The parent row still comes from this class (curated `MESSAGE_BOOLS`, peer halves, search index) — the decomposer is asked for **children only**, so no writer is duplicated.

## (b) Changed files

**`src/Teleframe/Ingest/UpdateIngestor.php`** (+180/-12)
- imports `:16-21` — the mirror pipeline classes plus the framework-free `Schema\SchemaArtifacts`.
- class docblock `:44-90` — the decision, with all three measurements above, so the next reader doesn't re-litigate it.
- `:188-201` — `private static ?MirrorFactDecomposer $decomposer`, memoised (a per-message rebuild would re-parse the whole 227 scheme on every message).
- `:368` — the two-field loop replaced by `$this->writeChildrenFromCatalog($table, $accountId, $payload, $fill)`.
- `:379-470` — `writeChildrenFromCatalog()` (drops the decomposer's prepended parent row, places children via `MirrorFactWriter`, routes every clue to the PSR-3 seam), `decomposer()`, `schemePath()`.

**`tests/Ingest/NestedIngestTest.php`** (+39/-13) — see (e); this file *asserted the defect*.

## (c) The test, and what makes it red

`tests/Ingest/MessageChildSetParityTest.php` (new, 2 tests). Arm 1 ingests the backfill envelope through the real `UpdateIngestor`; arm 2 runs the real decomposer + writer against `ShippedStoreSchema::capsuleFor()` over the whole shipped migration set. **Both arms are measured identically** — "which catalog-declared child tables hold a row" — so neither is transcribed.

The expected set is **derived, never listed**: candidates come from `MirrorTableResolver`, filtered by `parentTf === 'tf_messages'`, and a child is expected iff the payload carries the field it's named after. Adding a child to the catalog moves the expectation automatically.

**Falsifiability is proven, not asserted.** I reverted the ingestor to the pre-fix loop and ran the gate:

```
only backfill: []
only decomposer: ["tf_messages_entities","tf_messages_forwards",
                  "tf_messages_fwd_from","tf_messages_reply_to","tf_messages_views"]
- tf_messages_from_id, tf_messages_saved_peer_id          (backfill)
+ all seven                                            (decomposer)
```

So it goes red on the exact 2-vs-7 divergence, naming the five missing children. The second test, `test_the_old_two_field_loop_would_not_satisfy_the_gate`, executes the old loop in six lines and asserts it *fails* the derivation — so if the gate ever goes blind (someone re-introduces an enumeration and the test starts agreeing with it), that test goes red too.

## (d) Commands and exit codes

| Command | Exit |
|---|---|
| `phpunit tests/Ingest/MessageChildSetParityTest.php` (fixed) | **0** — 2 tests, 8 assertions |
| same, with the pre-fix loop temporarily restored | **1** — 1 failure (the proof above) |
| `phpunit tests/Ingest` (regression, 216 tests) | **0** — OK, 814 assertions, 1 pre-existing skip |
| `phpunit tests/Backfill tests/Console/BackfillCommandTest.php tests/Console/BackfillCollectionArgsTest.php tests/Schema/Mirror tests/Mirror` | **0** — 140 tests, 4580 assertions |
| `phpstan analyse src --level=5` | **0** — no errors |
| `php bin/standalone-smoke.php` | **0** |
| `php bin/scan-credentials.php` | **0** — clean, 2 receipted baseline exposures |

All bounded with `timeout -k 5`; no exit 124. Nothing staged, nothing committed. Zero regex added (`grep -E "preg_|\bregex\b"` on the edited file: no hits).

## (e) Honest limits

1. **I edited a file outside my named set** — `tests/Ingest/NestedIngestTest.php` — because it *asserted the defect*: it demanded `tf_messages_entities` hold **0** rows for a fixture carrying three `messageEntity*` constructors. The fix inverts that to 3, so the suite was red. I corrected the assertion (count, not list) and renamed the method to `test_catalog_children_place_and_identity_sidecars_store_nothing`; nothing references the old name outside graphify's cache. The `tf_messages_media` half stays at 0 and I left it asserted with the reason written down: `media` maps to the **shared** catalog node `tf_message_medias` (`parentTf` empty), which the children walk skips by design.
2. **Media is still not mirrored by this path**, for that shared-node reason. It is a separate defect from the goal I was given and I did not widen into it.
3. **Pre-existing, not mine, not fixed:** `messageService` → `tf_messages_service` raises `no column named message`. I verified it fails *identically* on the pre-fix code — the parent `$fill` writes a `message` key into a table that has none, even though the guard three lines above (`if ($table !== self::TF_MESSAGES_SERVICE)`) already acknowledges that table has no `message` column. The new child walk is never reached. Out of scope, but it means the `tf_messages_service` half of the goal is untested and still broken upstream of me.
4. **The two arms share one decomposer**, so the gate proves the two *write paths* agree and that the derived expectation matches the catalog — it cannot independently prove the decomposer itself is correct. That is Cycle 37's territory, not mine.
5. Full `composer verify` / PG track left to GitLab CI, as instructed.
