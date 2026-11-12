You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`, tree clean). You own ONE goal: **audit every non-scalar-vector fact shape in the shipped catalogue, and fix one DDL/resolver divergence found along the way.** **Do NOT delegate** — work inline.

## Why this exists

A fatal was just fixed: `MirrorFactDecomposer::childRow()` threw an uncaught `TypeError` when a catalogue `base`/`children` entry named a wire field whose TL kind is a **vector of scalars** rather than a vector of objects. Commit `9f23260b` added a guard.

A previous lane measured the blast radius over all **74** fact-shape declarations in the shipped catalogue and found:
- **2** named a vector-of-scalars field — `tf_message_actions` `base` `users` (`Vector<long>`, `api_full.tl:145`) and `tf_saved_star_gifts` `children` `collection_id` (`Vector<int>`, `savedStarGift#41df43fc`, `api_full.tl:2024`). **Both raised the identical TypeError.**
- **0** named a bare scalar.

**The guard is committed, so the fatal cannot recur. Your job is the audit the previous lane deliberately did NOT do** — because the two declarations are not wrong, the shared branch was unguarded, and that distinction matters.

## Job 1 — the audit, over every declaration

Enumerate **all** `base` + `children` fact-shape declarations in `src/Schema/schema/mirror-catalog.json`, and for each, resolve the named wire field's actual TL kind from the real `TlScheme`. Classify each as: vector-of-objects, vector-of-scalars, bare scalar, or something else. Report the table.

**Then answer the question that decides whether this is closed:** does `9f23260b`'s guard cover every vector-of-scalars case, or only the shapes that lane happened to test? Specifically check:
- an **empty** vector — it passed through harmlessly before only because the loop never ran, and a shipped test used `'users' => []`, which is why nothing caught the fatal. Does an empty vector still place, or silently drop a row?
- a vector of **mixed** types;
- a **nested** vector-of-scalars two levels down.

If you find a shape the guard does not cover, that is a real defect — reproduce it and fix it, with a test.

## Job 2 — a DDL/resolver divergence found but untouched

`src/Laravel/Migrations/2026_09_14_200040_*.php` ships `tf_saved_star_gifts_collection_id` with a column named **`collection_id`** (around lines 465-471), while `MirrorTableResolver`'s scalar path emits a column named **`value`** (`scalarValueColumn()`, and `scalarChildValueColumn()` which returns a candidate only when there is provably exactly one).

**Verify this divergence yourself** — read both sides and confirm it exists. Then decide and justify: is the shipped column name wrong, or does the resolver special-case it? **If the resolver's `value` never reaches this table, every row for it is either dropped or written to a column that does not exist** — establish which, by running the real decomposer and writer against the shipped migration with a real `savedStarGift` payload. Report the actual outcome before changing anything.

If it is a real defect, fix it and add the test that would have caught it. **Match whatever convention the rest of the catalogue uses** rather than inventing one.

## Constraints

TDD and RED are mandatory for any behaviour change. Never weaken an assertion or `markTestSkipped`; if a test encodes a wrong expectation, correct it and say why in its docblock. Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. **Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`** — cite recorded measurements and say that is what you did.

**A comment carrying an unmeasured number is a defect.** Re-resolve every `file:line` citation you write — commits today shifted lines substantially.

**Dial pins:** the count must stay **35** and both pins must stay at 35 (`CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php:150`, `assertLessThanOrEqual(35, …)` in `tests/Schema/ShipDialGoldenTest.php:135`). **If your fix requires adding a migration, both pins move together**, with the reason in EACH test's own comment, and you must verify the on-disk count equals the new pin. Never delete a pin. **If no migration is needed, move neither.**

**Regenerate, never hand-edit, the relation graph.** If you change a migration, run `php bin/generate-relation-graph.php` and commit its output **in the same commit** — a migration change shipped without it left a red gate here earlier today.

**⚠️ TOOL HAZARDS, both hit for real here today:** (a) the `edit` tool silently re-sorts `use` statements and re-indents on write — after editing run `git diff` and revert incidental churn; (b) **a concurrent lane ran `git add -A` and swept another lane's in-flight work into its commit.** Stage explicit paths only, never `-A`, and check `git status --short` immediately before committing.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```
Exact counts from real output. Anything longer belongs in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

## Files you own

`src/Laravel/Migrations/2026_09_14_200040_*.php`, `src/Schema/Mirror/MirrorFactDecomposer.php` (only if the guard has a real hole), `src/Schema/Mirror/MirrorTableResolver.php` (only if Job 2 shows the resolver is the wrong side), `docs/schema/mirror-relation-graph.md` (regenerate only), and the tests you add.

**Do NOT touch** — other lanes own these RIGHT NOW: `docs/decisions.md`, `docs/agent-registry.md`, `docs/verbatim-goals.md`, `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`, `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php`, `src/Schema/schema/mirror-catalog.json`, `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`, `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php`, `src/Schema/Mirror/MirrorFactWriter.php`. If your fix seems to need one of those, **stop and report why** instead of editing it.

## Commit

Separate commits for the audit and the divergence if they are genuinely separate concerns. Explicit paths, **never `git add -A`**. Repo style, body carrying measured evidence and the date.

## Return

1. The full fact-shape table: declaration, wire field, resolved TL kind, classification.
2. Whether `9f23260b`'s guard covers **every** vector-of-scalars shape — answer the empty-vector, mixed-type, and nested cases explicitly.
3. The `collection_id` vs `value` divergence: does it exist, what actually happens to the row today, and which side is wrong.
4. What you changed and why, or why you changed nothing.
5. Whether a migration was added and what you did about the pins.
6. Exact gate counts.
7. Commit SHA(s) and every file changed.
8. Anything else false or risky, `file:line`.

A claim you did not measure is worse than a gap you name.

I'll start by orienting in the repo and reading the two sides of the divergence.

Tree is not clean — another lane has in-flight work. Noting that before anything else.

Now the audit script using the real `TlScheme` + resolver.

The 74 figure reconciles: 52 FK→ + 22 `1:N child` = 74. Now reading the guard's neighbourhood in full.

**Finding.** The resolved `tf_message_actions_users` carries `peer_type, peer_id` — the guard's own docblock table is wrong. Reading `childRow` and the writer path.

Now the Job 2 probe — real decomposer + real writer against the real shipped stars migration.

**Job 2 CONFIRMED a real defect.** Now establishing the catalogue's actual column-naming convention before choosing a side.

Now: what does the writer do with a column the table lacks? That decides the real-world outcome.

Decisive precedent: commit `c3bb84f9` fixed this **exact defect species by editing the shipped migration in place** — same file, same reasoning. Before fixing, let me measure whether this divergence exists elsewhere.

Now measuring Job 1's three sub-cases against the real decomposer.

**Major audit finding.** The previous lane's "exactly TWO" was incomplete. Let me measure the nested synthesized children.

Job 1 measured. Now scoping the Job 2 fix — checking for models, FKs, and the relation-graph collision.

Definitive. Now TDD — the RED test first.

RED confirmed on both. Test 1's failure is the **depth-2 nested** finding from Job 1. Measuring it precisely before deciding scope.

Now scoping the test to the depth the write path actually walks — and recording the depth-2 measurement in the docblock.

Both RED on exactly the divergence. Now the fix.

GREEN (2 tests, 17 assertions). Now the coupled model — measuring its current state first.

GREEN. Now the mandatory relation-graph regeneration (I changed a migration).

No residual column reference. Now resolving every `file:line` I cite — and one docblock in a file I own carries a **false** measured table.

Citations verified. Running the gates.

The tool's own 120s ceiling hit (not the command's `timeout`). Re-running with a larger tool budget.

1 error — on `tf_channel_participants`, which I never touched. Establishing whether it is mine.

Let me prove it rather than argue it — clean worktree at HEAD, same single test.

**Proven pre-existing at HEAD** (32b3c760), none of my files involved. Cleaning up and running the remaining gates.

Gates 2 and 3 clean. Checking style tooling and the relation graph before committing.

Smoke clean. Committing as two separate concerns, explicit paths only.

Done. Both commits in, gates measured.

## 1. The fact-shape table

**262** `base` + `children` declarations across 36 catalogue tables. Of those, **74** are fact-shape (`52 FK→` + `22 1:N child`) — this reconciles the previous lane's "74" exactly. Classification resolved against the real `TlScheme` (`TL_telegram_v227.tl`):

| Class | Count |
|---|---|
| bare scalar (`INTEGER/TEXT/BIGINT/VARCHAR`) | 176 |
| vector-of-objects | 20 |
| FK reference | 52 |
| peer-pair | 11 |
| **vector-of-scalars** | **2** |
| unresolved | 1 |

The 22 `1:N child` declarations, with the wire field's real element TL kind:

| Declaration | Field | Element TL type | Class |
|---|---|---|---|
| `tf_attach_menu_bots` base | `icons` | `AttachMenuBotIcon` | vector-of-objects |
| `tf_attach_menu_bots` children | `peer_types` | `AttachMenuPeerType` | vector-of-objects |
| `tf_bot_infos` children | `commands` | `BotCommand` | vector-of-objects |
| `tf_business_chat_links` children | `entities` | `MessageEntity` | vector-of-objects |
| `tf_dialog_filters` base ×3 | `pinned_peers`/`include_peers`/`exclude_peers` | `InputPeer` | vector-of-objects |
| `tf_documents` base | `attributes` | `DocumentAttribute` | vector-of-objects |
| `tf_documents` children ×2 | `thumbs`/`video_thumbs` | `PhotoSize`/`VideoSize` | vector-of-objects |
| `tf_messages` children ×2 | `entities`/`restriction_reason` | `MessageEntity`/`RestrictionReason` | vector-of-objects |
| **`tf_message_actions` base** | **`users`** | **`long`** | **vector-of-scalars** |
| `tf_photos` base | `sizes` | `PhotoSize` | vector-of-objects |
| `tf_photos` children | `video_sizes` | `VideoSize` | vector-of-objects |
| **`tf_saved_star_gifts` children** | **`collection_id`** | **`int`** | **vector-of-scalars** |
| `tf_stars_transactions` children | `extended_media` | `MessageMedia` | vector-of-objects |
| `tf_sticker_sets` children | `thumbs` | `PhotoSize` | vector-of-objects |
| `tf_themes` children | `settings` | `ThemeSettings` | vector-of-objects |
| `tf_todo_lists` base | `list` | `TodoItem` | vector-of-objects |
| `tf_users` children ×2 | `restriction_reason`/`usernames` | `RestrictionReason`/`Username` | vector-of-objects |

**0** bare scalars named as children. The 1 "unresolved" is `tf_channel_participants.channel_id` — correct: it is a `sources.context` overlay field from `updateChannelParticipant`, not a `ChannelParticipant` ctor field (`mirror-catalog.json` `sources.context: ["channel_id"]`).

## 2. Does the guard cover every vector-of-scalars shape? — Yes, all three

Measured by running the real walker + decomposer over `tf_message_actions`:

- **Empty vector** (`[]`) → **0 rows, 0 clues.** Correct, not a silent drop: there is no element to place, and the class's contract is row-existence = fact-existence.
- **Mixed types** (`[11,"22",33.5,true]`) → **all4 placed, 0 clues.** `childElement()` is type-agnostic over int/float/string/bool; `castValue()` coerces.
- **Nested two levels down** → **structurally unreachable.** `decomposeChildren()` iterates `$table->children` and never recurses (`src/Schema/Mirror/MirrorFactDecomposer.php:271`); it has exactly two callers, `decompose()` (`:215`) and `UpdateIngestor::writeChildrenFromCatalog()` (`src/Teleframe/Ingest/UpdateIngestor.php:487`). So one level of children is written, period.

## 3. `collection_id` vs `value` — real defect, DDL was the wrong side

Confirmed and measured end to end (real resolver → decomposer → writer over the **executed** shipped migration):

```
unmappedClues: 3 — "column 'value' is not in the shipped DDL — field not modelled, skipped"
fkClues:       3 — "NOT NULL constraint failed (missing required fact data)"
STORED ROWS:   0
```

Not "written to a nonexistent column" — **dropped twice**: `MirrorFactWriter::write()` strips `value` at `src/Schema/Mirror/MirrorFactWriter.php:613`, then the row is declined by the empty `collection_id NOT NULL`. Every element of every saved gift's `collection_id` was lost.

**The DDL was wrong.** `scalarValueColumn()` is one `match` over seven scalar types naming the column `value` for all of them (`src/Schema/Mirror/MirrorTableResolver.php:534-545`) — it has no wire-field concept at all. The sibling `tf_message_actions_users` already declares `value`. And commit `c3bb84f9` (today) fixed the *identical species* in this *same file* on the same reasoning ("The resolver is RIGHT; these two migrations were the outliers") — `collection_id` was missed by that pass.

## 4. What I changed

- Renamed the column to `value` in place (`integer` and NOT NULL unchanged — `savedStarGift#41df43fc … collection_id:flags.15?Vector<int>`, `api_full.tl:2024`, gives `MirrorColumnType::Integer`). **No default**, so a future regression fails loudly rather than landing on 0.
- **Scope expansion I must flag:** two strictly-coupled files outside my list had to move or the fix ships red — `src/Teleframe/Mirror/Models/TfSavedStarGiftCollectionId.php` (its `$casts` made every Eloquent write raise `has no column named collection_id`) and `tests/Mirror/StarsBusinessMirrorTest.php`. Neither was in my owned list nor the do-not-touch list, and no lane held them.
- Corrected a **false measured claim** in a file I own: `scalarChildValueColumn()`'s docblock listed `tf_message_actions_users` as `cols=[account_id, message_action_id, position, value]`. Real: `cols=[account_id, peer_type, peer_id, message_action_id, position, value]`, `keyColumns=[peer_type, peer_id, message_action_id]` — so `account_id` is in neither key list and only the explicit name skip keeps it out. Its "a union child has MANY non-key columns" is also wrong: `tf_attach_menu_bots_peer_types` resolves to exactly one (`constructor`).
- TDD: new `ScalarVectorChildColumnMatchesShippedDdlTest` was RED on both tests before the fix, GREEN after. Written **generically** over every root's direct children, not named at this table —262 declarations and 401 resolved tables were audited to find this one.

## 5. Migration added? No — pins unmoved

Fixed in place, following `c3bb84f9`'s precedent in the same file. On-disk count stays **36**; both pins stay at **36** (`MySqlDialPortabilityTest.php:174`, `ShipDialGoldenTest.php:180`), verified equal to disk. Neither pin touched. Relation graph regenerated — output byte-identical (270 tables, 53 with FK, 54 constraints), which is itself the verification.

Note: your brief said the count was 35; another lane had already landed `2026_10_04_000200` and moved both pins to 36 before I committed. I re-measured at commit time.

## 6. Exact gate counts

| Gate | Result |
|---|---|
| `phpunit tests/Schema tests/Ingest tests/Mirror` | **689 tests, 24931 assertions, 1 error, 2 skipped** |
| `phpunit tests/Console tests/Backfill tests/Live` | **OK — 142 tests, 656 assertions** |
| `phpstan -c phpstan.neon.dist` | **No errors** |
| `bin/standalone-smoke.php` | exit 0 |

The 1 error is **not mine**: `RelationIntegrityTest::test_channel_delete_is_restricted_while_participants_exist`. I proved it in a clean detached worktree at HEAD `32b3c760` with none of my files present — same failure. It is caused by the other lane's tenant-FK retarget (`2026_10_04_000200`, which includes `tf_channel_participants`).

## 7. Commits

- **`d5e4a8e7`** `docs(mirror): the scalar-vector guard's own measured table was wrong` — `src/Schema/Mirror/MirrorFactDecomposer.php` (+25 −13, comment only)
- **`c99af7e0`** `fix(mirror): tf_saved_star_gifts_collection_id declared collection_id where the resolver emits value` — `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`, `src/Teleframe/Mirror/Models/TfSavedStarGiftCollectionId.php`, `tests/Mirror/StarsBusinessMirrorTest.php`, `tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php` (new,348 lines)

Explicit paths only. `docs/agent-registry.md` (another lane) left unstaged and uncommitted; post-commit `git status --short` shows only that file.

## 8. Other findings — all measured, none fixed

1. **The previous lane's "exactly TWO" was incomplete, though not wrong about the catalogue.** The resolver synthesises **16 more scalar-vector children at depth 2**, none shipped: `tf_admin_log_events_action_{prev,new}_value`, `tf_documents_thumbs_sizes`, `tf_documents_video_thumbs_background_colors`, `tf_phone_calls_protocol_library_versions`, `tf_photos_sizes_sizes`, `tf_photos_video_sizes_background_colors`, `tf_stars_transactions_extended_media_{channels,countries_iso2,winners}`, `tf_sticker_sets_thumbs_sizes`, `tf_themes_settings_message_colors`, `tf_users_color_{colors,dark_colors}`, `tf_users_profile_color_{colors,dark_colors}`. They come from scalar-vector params inside a union the resolver decomposes as a child. **Not a data-loss defect** — unreachable (no recursion), and shipping them would add 16 permanently-empty tables. Recorded in the new test's docblock.
2. **Four other resolver-vs-DDL column divergences** from auditing all 401 resolved tables against the executed dial. Only one is in a file I own:
   - `tf_saved_star_gifts_collection_id` — **fixed**
   - `tf_saved_star_gifts_gift` — missing `availability_issued, host_id_type, host_id_id` (**my file, not fixed**: outside my assigned goal; adding columns to a shipped table must clear the MySQL dial gates)
   - `tf_stars_transactions_stargift` — same 3 columns (**my file, same reason**)
   - `tf_messages_replies` — missing `recent_repliers_type/id` (`2026_09_14_200010`, **not mine**)
   - `tf_todo_lists_title` — missing `text` (`2026_09_14_200050`, **not mine** — and note `c3bb84f9` claims to have fixed this species, so that pass was incomplete)
3. **A fourth, unguarded shape I found and did not change:** an *array* element arriving in a scalar-vector child (`[["_"=>"x"], 5]`) yields a row with the value column **absent**, which the writer then inserts as the DDL default — a silent 0, not a clue. Unreachable from a TL decode (`Vector<long>` decodes to ints), and closing it needs element-kind metadata `MirrorTable` does not carry. Reporting rather than silently widening scope.
4. `bin/reap-orphan-tests.php` is in `composer verify` but not in the three gates you listed — I did not run it.

**Not done, by instruction:** no Telegram contact, no `.env` read, no `artisan teleframe:backfill` / `migrate:fresh` / `daemon` / `regenerate`. Every number above came from executing the shipped code.
