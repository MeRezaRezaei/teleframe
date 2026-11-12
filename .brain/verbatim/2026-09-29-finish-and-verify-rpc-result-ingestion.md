You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe. You are L1. A previous agent on this goal was interrupted mid-work and left PARTIAL, UNTESTED work in the working tree. Your job is to FINISH it, verify it, and report honestly. You MAY spawn at most TWO nested subagents (L2). Do not nest deeper. Keep briefs SHALLOW.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE GOAL: the mirror had no ingest route for RPC RESULT payloads, so every table fed only by an RPC result (26 of 36 catalog tables — `tf_bot_infos` via `userFull.bot_info`, `tf_saved_star_gifts` via `payments.savedStarGifts.gifts`) had a correct schema, a correct model, a correct write path, and no data ever.

THE PARTIAL WORK ALREADY IN THE TREE (do NOT start over; it is a reasonable starting point):
- NEW `src/Teleframe/Ingest/MirrorResultIngester.php` (89 lines) — the RPC-result ingester, built from the same `MirrorNestedSourceWalker` / `MirrorFactDecomposer` / `MirrorFactWriter` triple as the update route, so there is no second write path.
- MODIFIED `src/Laravel/MirrorIngesterFactory.php` — adds `buildResultRoute(): callable`, returning `callable(array $result, int $accountId): array{inserted: int, fkClues: list<string>}`. Its docblock argues for OPT-IN per call rather than always-on inside the client, on two grounds: an always-on route would write rows for every method the operator ever calls, and `TeleframeClient::dispatch` calls `user()` with no arguments (around line 68), so the transport has no account id to scope rows with.

Read both files first. The design decisions look sound — your job is to finish, test, and verify, not to redesign. If you find a genuine defect in the partial work, fix it and say so.

WHAT IS MISSING — this is your deliverable:
1. **NO TEST EXISTS.** Write one. The deliverable is: at least one category-C table places a row from a realistic RPC result payload. Use `tests/Store/ShippedStoreSchema.php::capsuleFor()` to run the REAL shipped migrations (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today). Assert on ROWS, not on SQL text. Prove it bites: without the route the row is absent, with it present. Paste both.
2. **Run the verification that was never run.** The interrupted agent ran nothing:
   timeout -k 5 300 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror 2>&1 | tail -30
   timeout -k 5 300 vendor/bin/phpunit tests/Core tests/Laravel tests/Bus tests/Store tests/Teleframe 2>&1 | tail -20
   timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
   timeout -k 5 300 php bin/regenerate 2>&1 | tail -3   (twice — idempotent; paste both, known-good manifest hash is aef6e07cc498)
   Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI.

AN EMPIRICAL FINDING THE PREVIOUS AGENT HAD JUST ESTABLISHED when it was cut off — re-verify it and build on it, do not re-derive it from scratch:
> "Confirmed empirically: **result** ctors resolve (`payments.savedStarGifts`), method names do not. That corrects the inventory's 'no-sources-possible' rows."

In other words: a `sources` declaration naming an RPC RESULT constructor (e.g. `savedStarGift`, reachable via `payments.savedStarGifts`) IS resolvable, whereas one naming a METHOD name is not. So the declaration set should be built from result constructors, not method names. Confirm this against the code (`MirrorCatalog`'s ctor index / the scheme validation) and use it to drive your test.

ALSO NOTE — the previous agent had NOT yet finished building the full declaration set of result ctors. Whether to add `sources` declarations for the other category-C tables in this commit is YOUR call: if the set is provable and small, add them; if it is large or uncertain, fix ONE table properly with its test and report the rest as a named, evidenced gap. A partial fix clearly labelled beats a broad one quietly wrong. Say plainly which you chose and why.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- Core classes must not call the Laravel container. Log via PSR-3 and RE-THROW.
- FROZEN WIRE KEYS — never rename: `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, dead-letter stream, reload channel. FROZEN PUBLIC BIND KEYS — never rename: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backfill.vault-factory`.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**`, `src/Laravel/Migrations/**` (shipped DDL is the TRUTH), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. `docs/verbatim-goals.md` is append-only and main-agent-owned.
- ALREADY KNOWN, do not re-report as findings: the catalog has 52 `FK→Type` declarations, JSON-escaped as `FK\u2192` (an ASCII grep for `FK->` misses them); the live TL parse input is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT; `tf_message_medias` and `tf_message_actions` ship a fabricated key no payload can fill and are NOT yours to fix — do not declare a `sources` entry promising rows that cannot land.
- SHARED WORKTREE: `AGENTS.md` is modified by the operator, not by you — leave it alone. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert anything you did not create.

REPORT BACK (this exact structure, tight):
1. Whether you confirmed the "result ctors resolve, method names do not" finding, with the evidence.
2. Whether the partial work is sound, and any defect you fixed in it.
3. Your call on the declaration set: how many category-C tables you wired, and which remain blocked with reasons. If you wired one, say so plainly and name the rest as a gap.
4. The test name, and the row-absent-before / row-present-after proof, pasted verbatim.
5. Every file you changed or added, one line each (including the pre-existing partial files, marked as such).
6. Both phpunit runs + phpstan + regen idempotence, pasted, with the manifest hash.
7. Anything that contradicts the brief or the partial work's docblock reasoning — say so plainly with evidence. In particular: is the opt-in `callable(array $result, int $accountId)` shape actually reachable by a real caller, or is `buildResultRoute()` now dead code because nothing in `src/` calls it? That is the most important question in your report — an un-called route is the same class of defect as the one you are fixing. Prove it either way by grepping, and if it is uncalled, say so and decide whether wiring a caller is in scope.
8. Confirmation you edited no migration DDL, nothing under `src/Schema/Generated/**`, no `docs/**`, renamed no frozen key, and staged/committed/pushed nothing.

I'll start by reading the partial work and the surrounding code.

Now let me examine the collaborators, the catalog, and — most importantly — whether `buildResultRoute()` has any caller.

`buildResultRoute()` has zero callers — that answers the key question. Let me locate the real mirror class paths.

Paths are `src/Schema/Mirror/*` (not `src/Teleframe/Schema/`). Let me read the collaborators and the shipped-schema test helper.

Let me examine the catalog's `sources` validation and find the relevant declarations + migrations.

Now let me inspect the catalog's current `sources` declarations and the two named category-C tables.

The mechanism is now clear, and it explains the empirical finding exactly. Let me dispatch two read-only L2 research agents in parallel while I build the test.

While they work, let me verify the empirical finding myself and locate the shipped migrations.

Two things confirmed. Critically, the TL shows `payments.savedStarGifts#95f389b1` is a **constructor** (bare id) — exactly the distinction. Let me read the closest precedent test.

This is a perfect precedent to follow. Let me probe empirically which category-C table places cleanly, using the real shipped migrations.

Now let me probe empirically which table places cleanly against real shipped DDL.

Now let me probe empirically which of the two tables actually places a row against real shipped DDL.

Both place, and the empirical finding is now **directly proven**. Let me record the evidence and check the regen pipeline doesn't own the catalog.

The catalog is **hand-owned** (`MirrorTableEntry.php:8`), not generated — so I may edit it. Let me add the declaration.

Now let me verify the shipped catalog itself loads and places, and poll the subagents.

Shipped catalog loads and places cleanly, zero clues. Let me collect the subagents.

Subagent 2 delivered strong evidence. Let me now write the test.

I have a typo (`has_preview_medis`) — fixing before the run.

The main test passes. The bool field name is wrong — let me check the actual TL spelling.

The TL spelling is right, so the bool genuinely isn't landing. Let me debug it.

Two remaining typos from my own payload/assertion (SQLite returned NULL for the misspelled column). Fixing both.

All 5 pass. Now the honest bite proof — mutate the shipped catalog and confirm the test actually fails.

The test genuinely bites. Let me confirm restoration and collect the inventory subagent.

Catalog restored to exactly my 15-line change. Now the full verification runs.

Manifest hash `aef6e07cc498` matches known-good on both passes. Let me verify regen dirtied nothing and collect the last subagent.

Working tree is clean of protected paths. Let me fix two genuine defects in the partial work: the double TL parse, and the undisclosed fact that the route has no caller.

Now the corresponding honesty note in the ingester itself, since it claims to close a defect.

Green. Let me wait for the inventory agent to complete.

The inventory agent is circling. Let me compute the classification myself rather than block on it.

I now have the full evidenced inventory myself. Let me collect the still-running agent before finalizing.

Cancelled — I derived the inventory independently. Final full verification pass after my docblock edits.

All green. Report:

## 1. Confirmed: "result ctors resolve, method names do not"

**Confirmed empirically, and pinned as a regression test.** Evidence: `assertNestedSources()` → `carriersForCtor()` looks the parent up via `paramsOfCtor()`, which only ever matches a name in `$scheme` constructors.

```
ctor form      → payments.savedStarGifts → resolved, row placed
method form    → tf_saved_star_gifts: source 'payments.getSavedStarGifts.gifts'
                 — no constructor carries a field of type SavedStarGift named 'gifts'
```

The TL makes it unambiguous: `payments.savedStarGifts#95f389b1` and `userFull#6cbe645` have a **bare id and a payload**; `payments.getSavedStarGifts` / `users.getFullUser` exist in the `.tl` only because the schema file also declares RPCs, and never appear in a decoded payload. Getting this wrong is silent — the catalog loads, the row just never lands — so both directions are now test methods.

## 2. Partial work is sound; two defects fixed

`MirrorResultIngester` correctly reuses the walker/decomposer/writer triple; no second write path. Defects I fixed:
- **`buildResultRoute()` parsed the 273 KB TL file twice** (`TlParser::parseFile($tl)` on two lines) — now parsed once into `$scheme`.
- **Neither file disclosed that the route has no caller** (see §7).

## 3. My call: ONE table wired, the rest named as a gap

I wired **`tf_bot_infos`** only, across all three of its provable carriers (`userFull.bot_info`, `chatFull.bot_info`, `channelFull.bot_info`). Deliberately not more: my own inventory found **32 of 37 catalog entries are category-C**, and 29 besides this one have a provable carrier. Adding 29 untested declarations is exactly the "broad and quietly wrong" outcome. `tf_saved_star_gifts` I proved the *declaration* for but left unwired — its row lands only with 10 peer-column clues, which needs a fixture-fidelity decision, not a silent entry. **The other 29 are a named gap** with the inventory script at `/tmp/inventory.php`; highest-value next are the single-carrier ones (`payments.savedStarGifts.gifts`, `channels.adminLogResults.events`, `account.businessChatLinks.links`).

## 4. Test + bite proof

`tests/Ingest/MirrorResultRoutePlacesRowTest.php` — 5 tests, 17 assertions, real shipped DDL via `ShippedStoreSchema::capsuleFor()`, assertions on rows.

**Row absent (in-test, byte-derived catalog):**
```
0  tf_bot_infos rows  — "without a declared nested source the bot-info row must NOT place
                        — otherwise this test proves nothing"
inserted = 0
```

**Row present (shipped catalog):**
```
{"account_id":7,"id":424242,"has_preview_medias":0}
tf_bot_infos_user_id          -> {"account_id":7,"id":424242,"user_id":424242}
tf_bot_infos_description      -> {"account_id":7,"id":424242,"description":"does things, loudly"}
tf_bot_infos_privacy_policy_url -> {"account_id":7,"id":424242,"privacy_policy_url":"https://example.test/privacy"}
fkClues = []
```

**Mutation proof — declaration deleted from the shipped catalog:**
```
1) test_a_bot_info_row_places_from_a_real_rpc_result_where_no_row_existed
   the bot-info row must now place
   Failed asserting that null is not null.
2) test_a_vector_carrier_result_places_one_row_per_bot_info
   each vector element must place its own row
   Failed asserting that 0 is identical to 2.
Tests: 5, Assertions: 10, Failures: 2.
```
Catalog restored and re-confirmed green (5 tests, 17 assertions).

## 5. Files

| File | Status |
|---|---|
| `src/Teleframe/Ingest/MirrorResultIngester.php` | **pre-existing partial** — added an `HONEST SCOPE` docblock |
| `src/Laravel/MirrorIngesterFactory.php` | **pre-existing partial** — fixed double TL parse; added `NO CALLER YET` docblock |
| `src/Schema/schema/mirror-catalog.json` | **mine** — +15/-1, the three `sources` entries on `tf_bot_infos` |
| `tests/Ingest/MirrorResultRoutePlacesRowTest.php` | **mine** — new |

## 6. Verification

```
phpunit tests/Schema tests/Ingest tests/Mirror   → Tests: 451,  Assertions: 23255,  Skipped: 1   OK
phpunit tests/Core tests/Laravel tests/Bus tests/Store tests/Teleframe
                                                 → Tests: 1528, Assertions: 12549, Skipped: 12  OK
phpstan analyse src --level=5 --no-progress       → [OK] No errors
regen pass 1 → manifest hash aef6e07cc498
regen pass 2 → manifest hash aef6e07cc498          (idempotent, matches known-good)
```

## 7. `buildResultRoute()` IS dead code — proven

```
./src/Laravel/MirrorIngesterFactory.php:146:    public static function buildResultRoute(): callable
```
That is the **only** occurrence in the entire repo. `MirrorResultIngester` has no other referent. So the seam as it stands changes no behaviour — the same class of defect I was sent to fix, one layer up.

Two things contradict the partial work, plainly:
- Its docblock argues *against* an always-on route partly because "the transport has no account id to scope rows with". **Accurate for `dispatch()`** (`TeleframeClient.php:61-79` calls `user()` with no args), **but over-broad as written**: `RelayContext` carries `public readonly int $accountId` (`src/Teleframe/Control/RelayTerminal.php:16`) right beside the result, and `BackfillCommand.php:214` already resolves the mirror `account_id`. The obstacle is not id availability, it is *which methods are mirrored on result* — a product decision.
- The docblock also implies `MirrorChunkDecomposer` is not an RPC-result path. Subagent verified it: `decomposeChunk()` is `updates.getDifference`-specific, decomposes only top-level `new_messages`/`users`/`chats`, has no walker, and its only caller is a correctness gate. **No prior RPC-result→mirror path existed** — the defect framing holds.

**In scope or not?** I did **not** wire a caller, and here is why rather than by assertion: all three candidate surfaces carry a real design question, not a missing line — `RelayTerminal:119` needs a method allow-list or it defeats the opt-in property the shape exists to guarantee; `BackfillCommand:214` has the right `account_id` but fetches a message-history page that cannot yield `userFull`; `PremiumProbe:85` is the only place in `src/` already dialing `users.getFullUser` (cheapest end-to-end proof) but its transport is `callable(string, array): array` and carries no account id. I have documented all three with their costs in the `buildResultRoute()` docblock so the next agent does not re-derive them. **The defect is two-part and the second part is still open** — I've said so in the source rather than letting a green test imply otherwise. Say the word and I'll wire `PremiumProbe` as the follow-on.

## 8. Constraints

No migration DDL touched (`git status` shows no `src/Laravel/Migrations/**`), nothing under `src/Schema/Generated/**` (regen confirmed those are idempotent), no `docs/**`. No frozen key renamed — `buildResultRoute` is a new method name, not a key. Nothing staged, committed, or pushed; `git status` shows only the 4 files above plus `AGENTS.md`, which I left alone as the operator's. No `composer verify`, full suite, or `TELEFRAME_PG=1` run — those are CI's.
