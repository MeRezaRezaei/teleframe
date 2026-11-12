You are a TASK REVIEWER for Task 2.1 of the NF5 mirror-correctness plan in /home/me/Documents/projects/teleframe. Give TWO verdicts: SPEC COMPLIANCE and TASK QUALITY. This task is the root-cause fix for wrong primary keys across ~40 mirror tables, so read carefully.

Your three inputs, all files — read in this order:
1. The requirements (task brief): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-brief.md
2. The implementer's report (long — read §1 through the end, it carries the measurements): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-report.md
3. The review package (2 commits + stat + full diff, 92 KB): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-3ed4dc5d..1876cdbd.diff

## What the task was, and why it is load-bearing

`MirrorTableResolver::deriveKeyColumns()` picked primary-key columns from a COLUMN-NAME heuristic. Its own docblock admits rule 1 trusts the name `id` and "never asks what scope Telegram scopes it to"; rule 5 FABRICATED a `{$singular}_id` when no identity was found — a column no payload can ever fill, so rows routed there were silently dropped. One catalog entry (`tf_business_chat_links`) escaped the whole heuristic with an explicit `"key":["link"]`.

Two deliverables:
(a) a first-class `scoped_by` on catalog entries, modelled on that existing explicit-`key` escape hatch, sitting ABOVE the name heuristic in the control flow (because the heuristic's whole failure is that it cannot see the scope); and
(b) the behavioural change that matters MORE: rule 5 goes from FABRICATE to THROW, converting a silent fabrication into a loud, actionable failure.

The third test is the regression gate that matters most: a catalog entry whose `base[0]` is `id` but whose constructor carries a `peer:` scope, with NO `scopedBy` and NO `keyFrom`, must be REJECTED AT LOAD rather than silently keyed on a bare `id`. That is what stops the next regeneration re-creating a wrong key.

## Constraints that bind this task

- The explicit-`key` path must stay BYTE-IDENTICAL in behaviour — `tf_business_chat_links` still resolves to exactly `["link"]`, never a fabricated `singular_id`.
- Rule 1's `peer` expansion must keep working.
- `scopedBy` must return `[...$scopedBy, ...$naturalKey]` — that exact order, because Task 2.2's migration primary keys must match it.
- The throw message must name the table, the constructor, and the field carrying the scope: an error an engineer can act on without reading the resolver.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. These files are under `src/Schema/` so regex is permitted, but prefer `str_contains`.
- Never weaken an assertion; never delete or skip a test to get green. Where an existing test ENCODED THE DEFECT, the correct move is to correct the FIXTURE, keep/raise the assertion strength, and say why in the docblock.
- Comment density with a CORRECT measurement is a requirement — a comment carrying a wrong number is a defect, because that is the failure class this whole project keeps hitting.
- Dial ratchet: both pins 34, 34 migration files, none added.
- Never print a session value, `access_hash`, or DB password.

## Adjudicate these six implementer flags — do not accept them automatically

1. **A baseline test was RED and a separate narrow fix corrected it.** `tests/Ingest/MirrorDerivedKeyPlacesRowTest::test_bot_info_row_places_under_its_derived_key` used to assert the fabrication; it now asserts the throw via a `loudFailureOn()` helper that `self::fail()`s if no throw. Check: does it genuinely pin the NEW contract, is the assertion STRONGER than what it replaced (it claims the old "no row placed" guarantee was kept, plus landed-row and child-keyed-by-derived-value halves), and is the docblock honest about why the expectation changed?
2. **`tf_messages` deliberately did NOT get `scoped_by`.** Claim: the key is inherited by ~30 children, so declaring it widens their PKs into migrations Task 2.2 may not touch; measured cost of declaring it now was baseline 596 green -> 24 RED. Judge whether withholding it is correct engineering or whether it leaves the headline defect (`tf_messages` keyed on `(account_id,id)` while Telegram numbers messages PER CHAT) unaddressed at the generator level. Also verify the report's key claim that the scope must be `peer_id` and NOT `peer_type`, because `Message.peer_id` is a bare `long` on the wire while `Dialog.peer` is a nested Peer.
3. **Five entries still fabricate a key** — `tf_message_actions`, `tf_message_entities`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists` — all pre-existing `UNPLACEABLE_KEY_TABLES`, now degrading to a LOUD clue. Judge whether "loud degradation" is an acceptable end state for this task or a gap.
4. **Rule 4 (honour declared `base[0]`) was tried and REVERTED** because it made `tf_reactions` key on a fillable `emoticon NOT NULL`, collapsing `reactionEmpty`/`reactionPaid` silently. Judge that reasoning: is a fillable column genuinely worse than a fabricated one here, and is the revert justified?
5. **Out of declared scope:** `src/Schema/Mirror/MirrorCtorSplitter.php` was modified — claimed necessary else `tf_messages_service` re-derives a bare `id` from a scoped parent. Verify the necessity claim against the code.
6. **Out of declared scope:** a named divergence set in `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` for `tf_stars_subscriptions`, asserted EQUAL to the measured set so it cannot grow. Judge whether this is a legitimate pinned divergence or a test weakened to accommodate the new behaviour — this is exactly the "fix the test to match the code" anti-pattern, so scrutinise it hard.

## Also assess, as code quality

Is the new control flow in `deriveKeyColumns()` readable and correctly ordered? Are there any remaining paths where a fabricated or unresolvable key can still be produced silently? Does the catalog validation arm sit alongside the existing `assertDerivable` checks, and does it fire at LOAD (so a bad catalog fails early) rather than at write time? Is `MirrorTableEntry::$scopedBy` typed and defaulted in a way that cannot silently produce a wrong key?

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT fix anything. You review; you do not edit.

If a requirement lives in unchanged code or spans tasks and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it.

OUTPUT FORMAT:
SPEC: ✅ or ❌, per-requirement list (met / missing / extra).
QUALITY: Approved or Changes Requested, findings each labelled Critical / Important / Minor with file:line and a concrete fix.
Be concise and specific. No praise padding.

I'll read the three inputs in order.

## SPEC: ❌

| Requirement | Verdict |
|---|---|
| `MirrorTableEntry::$scopedBy` — list of base column names, resolved like `$key` | met (`MirrorTableEntry.php:66-72`, docblock-typed `?list<string>`) |
| `deriveKeyColumns()` returns `[...$scopedBy, ...$naturalKey]`, that exact order | met (verified: `tf_stars_subscriptions` → `['peer_type','peer_id','id']`) |
| `scoped_by` sits ABOVE the name heuristic | met (`MirrorTableResolver.php:176`, before `deriveNaturalKey()`) |
| Explicit-`key` path byte-identical; `tf_business_chat_links` → `["link"]`, no `business_chat_link_id` | met (probe: `keys=["link"]`) |
| Rule 1 `peer` expansion kept | met (untouched; probe: `tf_dialogs` → `peer_type/peer_id`, both `peer=true`, now `peer_id bigint` matching shipped DDL) |
| Rule 5 FABRICATE → THROW | met for the empty-base case (probe: throws) |
| **"…and rule 5 stops firing" when `scopedBy` is set** (brief, Interfaces) | **MISSING** — `base === []` + `scoped_by` set still throws, and the message claims "no `'key'` or `'scoped_by'` is declared" (probe: reproduced) |
| Validation arm alongside `assertDerivable`, firing at LOAD | met (`MirrorCatalog.php:406-422`, inside `assertEntryInvariants()`, reached by both `load()` and `fromEntries()`) |
| Throw message names table + constructor + scope-carrying field | met for the scope gate (`MirrorCatalog.php:518-538`, named `tf_probe` / `message` / `'peer_id'`) |
| Catalog JSON touched only for entries changed in Task 2.2 | **extra + harmful** — `tf_stars_subscriptions` was changed here (see Critical 1) |
| Three named tests created in `tests/Schema/MirrorScopedKeyDeclarationTest.php` | met (plus 7 measurement-driven tests) |
| Dial ratchet 34/34, no migration added | met (no migration in diff) |
| Zero regex outside allow-list | met (none in diff) |
| No assertion weakened / deleted / skipped | met for flag 1 and flag 6 (verified below) |
| Files touched confined to the declared list | two declared deviations (`MirrorTableEntry`, `MirrorCtorSplitter`), both justified; plus one out-of-scope test file, declared and justified |

## QUALITY: Changes Requested

**Critical1 — `src/Schema/schema/mirror-catalog.json:1331`: landing `scoped_by` on `tf_stars_subscriptions` produces the exact regression the report itself measured as unacceptable for `tf_messages`.** Proven by running the real decomposer + writer against the shipped migration: the parent places, but all four children now emit modelling-gap clues —
`tf_stars_subscriptions_pricing: column 'peer_type' is not in the shipped DDL — field not modelled, skipped` (same for `peer_id`, `title`, `chat_invite_hash`, `photo`). Re-running the identical probe against `3ed4dc5d:src/Schema/schema/mirror-catalog.json` yields `UNMAPPED: []` — so this is **newly introduced by this commit**. `IngestGateCommand.php:186-196` fails the run on `unmappedClues`, so `teleframe:ingest:gate`/backfill now fail for any account with `payments.starsStatus`. Report §6.3's "landed and works end to end" is contradicted. The `assertScopeDeclared()` children exemption exists for precisely this reason and was bypassed anyway. Fix: revert this one catalog edit and defer it to2.2 alongside the 4 children's columns+PK (same decision as `tf_messages`), and add the test that would have caught it — a `payments.starsStatus` write asserting `unmappedClues === []`.

**Important 2 — `src/Schema/Mirror/MirrorCatalog.php:406` / `:488`: `"scoped_by": []` silently silences the gate.** Proven: a peer-scoped entry (`base[0]=id`, `base[1]=peer pair`) with `scoped_by: []` loads and resolves to a bare `["id"]` — the exact defect this task exists to end, entered through the new field. `MirrorCtorSplitter.php` docblock even asserts "`scoped_by: []` must not be mistaken for 'declared'", but the parser does the opposite. Fix: mirror `MirrorCatalog.php:377` — `if ($e->scopedBy === []) throw … 'scoped_by must name at least one column'`.

**Important 3 — `src/Schema/Mirror/MirrorTableResolver.php:173-175` and `:236-242`: comment and message are both wrong on the `scopedBy` + empty-base path.** The comment says "With `scoped_by` set, rule 5 below is unreachable" (it is reachable — reproduced); the throw then tells the engineer to declare `scoped_by`, which is already declared. Fix: in the `scopedBy` branch return `array_values($entry->scopedBy)` when `base === []`, or branch the message; correct the comment either way.

**Important 4 — `src/Schema/Mirror/MirrorCatalog.php:518`: the `$e->children !== []` exemption is unconditional and unpinned.** 16 shipped entries have children; only `tf_messages` is peer-scoped among the undeclared ones today. Adding a peer-pair base field to `tf_chats`, `tf_users`, `tf_documents`… bypasses the gate forever with no test noticing. Fix: pin the exempt set the way `SCOPE_AWAITING_MIGRATION` is pinned — a test asserting the set of child-bearing peer-scoped-and-undeclared entries equals exactly `['tf_messages']`.

**Important 5 — silent fabrication is still reachable at load for a NEW entry (pre-existing class, now unpoliced).** `base[0] = 'title'` with no `key` loads and fabricates `x_id`; only the 5 known names are pinned, in `UNPLACEABLE_KEY_TABLES`. Fix (optional in2.1): a load-time arm refusing rule-4 fabrication unless the table is in an explicit allow-list, so the class cannot be joined silently.

**Minor 6 — `tests/Schema/MirrorScopedKeyDeclarationTest.php:29` says "5 of 36"; measured is 2 of 36** (`tf_messages`, `tf_stars_subscriptions`). **`:33` says "Both now declare `scoped_by`"** — `tf_messages` does not. Wrong numbers in a `MEASURED` block are the failure class this project keeps paying for. Also check `src/Schema/Mirror/MirrorTableEntry.php` docblock — that one says 2 of 36 correctly.

**Minor 7 — `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:212` and `:237` say "these three" / "the three exempted tables"; the constant holds one entry.** Align to the measured count.

**Minor 8 — `MirrorCatalog.php:518-538`: the scope-gate message hardcodes `(peer_type TINYINT + peer_id BIGINT)` and `"scoped_by":["peer_type","peer_id"]` while the trigger is derived generically.** If the curated spelling ever changes, the message lies. Derive the recommendation from the detected columns.

**Minor 9 — `MirrorTableEntry.php:66`: `$scopedBy` is inserted as the 8th positional parameter before `$keyFrom`/`$sources`.** Only one in-repo caller, so no live break, but it is a public-API positional change for a shipped package; a named-argument or append-at-end order would be cheaper.

## Flag adjudication

1. **Baseline-red fix — ACCEPTED.** `loudFailureOn()` `self::fail()`s when no throw, so re-fabrication goes red. Genuinely stronger: derive-time throw (new), six message clauses (new), `no row placed` kept against the shipped schema, `'bot_info_id'` still named, landed-row + child-keyed-by-derived-value halves untouched (`tests/Ingest/MirrorDerivedKeyPlacesRowTest.php:185-204`), sibling `tf_saved_star_gifts` still pins the rule-4 downstream clue. Docblock is honest about the fixture encoding the defect and why the two shapes differ. 10→23 assertions, nothing deleted/skipped/`@doesNotPerformAssertions`.
2. **`tf_messages` withheld — defensible sequencing, not a fix.** The 596→24 measurement is coherent and the deferral is pinned, so the refusal is honest; but the headline defect remains at the generator level and the exemption is unpinned (Important 4). The report's key claim **is correct**: `message.peer_id:Peer` is a bare `long` on the wire (`schema/sources/TL_telegram_v227.tl:121-122`), so `peer_type` has no payload source for messages and including it would itself be a fabrication — `peer_id`-only is the honest scope for 2.2. The inconsistency is that the same children argument was honoured for `tf_messages` and overridden for `tf_stars_subscriptions` (Critical 1).
3. **Five remaining fabrications — acceptable.** Only rule 5 was mandated; all five are pre-existing `UNPLACEABLE_KEY_TABLES`, already asserted and documented, and they degrade to a loud clue. Gap noted as Important 5 (a *new* entrant is still unpoliced).
4. **Rule 4 revert — justified.** A declared-but-fillable `base[0]` passes the fillability oracle while being a worse key (`tf_reactions` collapsing `reactionEmpty`/`reactionPaid` onto one `emoticon NOT NULL` row would satisfy every count-based assertion). Loud drop degrades to a clue; fillable wrong key corrupts silently. The measurement is recorded in the comment. Correct call.
5. **`MirrorCtorSplitter` necessity — CONFIRMED.** The splitter rebuilds `tf_messages_service` from `tf_messages` at load (`MirrorCatalog.php:255`) and drops any unrecognised field, so without `inheritedScopedBy()` the derived table re-derives a bare `id` — the same defect one file over, and the report's insistence that it inherit only columns whose source base field survives the ctor filter is right. Pinned at `MirrorScopedKeyDeclarationTest.php:230`. Currently unreachable in production (no shipped parent declares `scoped_by`), which is acceptable groundwork.
6. **`SCOPE_AWAITING_MIGRATION` — legitimate, not a weakened test.** The second test recomputes the measured mismatch set from scratch and asserts it **equals** the constant, so growth fails and completion instructs deletion of the constant. That is strictly stronger than a bare skip. Distinct from the two existing mechanisms, and the docblock correctly forbids adding `tf_messages`. Only defect is the "three" wording (Minor 7).

Control flow in `deriveKeyColumns()` reads correctly and is correctly ordered; `assertScopeDeclared()` sits with the other arms and fires at load; `$scopedBy` defaults to `null` and `readonly`. Remaining silent-wrong-key paths: `scoped_by: []` (Important 2), `scoped_by` + non-`id` `base[0]` (still reaches rule 4's fabrication), and rule 4 for new entries (Important 5). Dial ratchet, zero-regex and no-credentials constraints verified clean; touched suites re-run green (`22 tests / 73 assertions`, `16 / 86`).
