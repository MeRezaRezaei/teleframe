You are a CHILD AGENT at level L2. You own ONE narrow DIAGNOSIS task over exactly THREE files. You may nest further (L3), but you may NOT widen scope.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe  (a PHP/Laravel/Telegram package repo)

## YOUR OWNERSHIP — exactly these three files
1. `tests/Schema/ChatAccessHashChildPlacesRowTest.php`
2. `tests/Schema/EndpointCoverageDocIsCurrentTest.php`
3. `tests/Schema/EveryUpdateEndpointIsClassifiedTest.php`

## CRITICAL FRAMING — read this before anything else
A parent agent was briefed that all three were red because tenant-bearing `tf_*` tables gained foreign keys to `telegram_accounts`, and that the fix was for each test to declare its tenants via `ingestTenantIds()`. **MEASURED EVIDENCE SAYS THAT IS WRONG for these three.** They are your diagnosis target.

The measured verbatim failures:
```
1) Tests\Schema\ChatAccessHashChildPlacesRowTest::test_a_channel_payload_places_its_access_hash_value
tf_chats_access_hash holds no row for the mirrored channel — the hash cannot resolve a --peer
Failed asserting that null is not null.
tests/Schema/ChatAccessHashChildPlacesRowTest.php:147

2) Tests\Schema\ChatAccessHashChildPlacesRowTest::test_without_the_shipped_table_the_same_row_raises_no_such_table
the decomposer no longer produces a tf_chats_access_hash row — this control and its migration are stale
Failed asserting that an array contains 'tf_chats_access_hash'.
tests/Schema/ChatAccessHashChildPlacesRowTest.php:183

3) Tests\Schema\EndpointCoverageDocIsCurrentTest::test_the_generated_document_matches_a_fresh_classification
docs/schema/endpoint-coverage.md is stale.
STALE: .../docs/schema/endpoint-coverage.md does not match a fresh classification.
Run: php bin/generate-endpoint-coverage.php
Failed asserting that 1 is identical to 0.

4) Tests\Schema\EndpointCoverageDocIsCurrentTest::test_the_generator_writes_no_file_when_checking
--check must pass on a freshly generated document
Failed asserting that 1 is identical to 0.

5) Tests\Schema\EveryUpdateEndpointIsClassifiedTest::test_the_classification_covers_every_ctor_the_catalog_names
updates.channelDifferenceEmpty is declared by tf_channel_updates yet classified rpc-result
Failed asserting that an array contains 'rpc-result'.
```

Already measured facts:
- All three extend plain `PHPUnit\Framework\TestCase` — they do NOT extend `IngestTestCase` and do NOT use the `RunsMigrations` trait.
- `EndpointCoverageDocIsCurrentTest.php` and `EveryUpdateEndpointIsClassifiedTest.php` contain NO database access at all: grep for `DB::table`, `->insert`, `telegram_accounts`, `account_id`, `Capsule`, `Schema::` returns ZERO hits. They read the catalog JSON and a generated markdown doc.
- `tf_chats_access_hash` appears **0 times** in `src/Schema/schema/mirror-catalog.json` in BOTH the committed HEAD version and the current working tree — so its absence is NOT caused by any uncommitted edit. The table exists only as a hand-authored migration (`src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php`) plus generated models and a mirror-shape entry.

## YOUR JOB
For each of the three classes, determine and REPORT:
1. Is there ANY tenant/foreign-key/`telegram_accounts` involvement at all? Prove it either way (quote the greps).
2. What is the ACTUAL cause of its red, stated precisely, with file:line evidence on BOTH sides: the assertion that fails, and the product-side fact that contradicts it (the catalog entry, the decomposer constant, the resolver behaviour, the generated doc).
3. Is this (a) a genuine PRODUCT defect — the shipped catalog/resolver/decomposer no longer produces what the shipped migration + generated models + BackfillCommand all expect; or (b) a stale TEST whose control should be updated; or (c) collateral from another agent's in-flight work?
4. Is it owned by the CONCURRENT LANE? The following are being actively edited RIGHT NOW by another agent and you must NOT edit them or anything that would depend on their unfinished change: `src/Schema/schema/mirror-catalog.json`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `src/Schema/Mirror/MirrorNestedSourceWalker.php`, `src/Schema/Generated/schema-manifest.json`, `src/Teleframe/Mirror/Models/TfChannelParticipant.php`, `bin/verify-shard-partition.php`, `composer.json`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Laravel/Console/ReindexSearchCommand.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`.
5. Your RECOMMENDATION: leave it to the concurrent lane, or what exactly would have to change (name the file and the change) — and whether that change is inside or outside your ownership.

You MAY edit your three files ONLY if — and only if — you find a genuinely necessary, self-contained fix that does NOT depend on the concurrent lane's unfinished work AND does not weaken, skip or loosen any assertion. In practice this is likely to be nothing; a careful diagnosis with no edit is a perfectly good, and probably the correct, outcome. **Do not manufacture work.** If you edit nothing, say so plainly and justify it.

## HARD RULES
- NEVER weaken, skip, delete or loosen an assertion. NEVER reduce a test count. NEVER disable FK enforcement or relax any constraint.
- Do NOT edit `src/` at all. Do NOT edit `src/Schema/schema/mirror-catalog.json`. Do NOT edit `docs/schema/endpoint-coverage.md` by regenerating it (another lane owns it) — you may READ it.
- NEVER run: `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`, `git add -A`, `php bin/regenerate`, `php artisan teleframe:regenerate`, `php artisan migrate`, `migrate:fresh`, `teleframe:regenerate`, `teleframe:backfill`, `teleframe:daemon`. In particular you must NOT run `php bin/generate-endpoint-coverage.php` in write mode — if you run it at all, only in `--check` mode, and prefer not to.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>`. A full run of these three takes ~60-90s, so allow ~300s. Exit 124 is a NAMED FAILURE — report it, never call it a pass, never retry silently.
- On provider/network/429/AI-lost error: RETRY THE SAME CALL every ~10 seconds, indefinitely.
- Shared worktree: other agents are editing concurrently. Run `git status --short` before and after, never revert or clean anything you did not create, and never stage anything.

## RETURN TO ME
A per-class verdict table: class | FK/tenant involved? | actual root cause (file:line both sides) | genuine product defect / stale test / concurrent-lane collateral | recommended fix (file + change) | inside or outside your ownership. Then any evidence you gathered. Then `git status --short` and confirmation of exactly which files (if any) you edited.

I'll start by reading my three owned files and running the diagnostic greps.

Now the FK/tenant greps — proving point 1 either way.

Found the smoking gun. Let me confirm what the concurrent lane changed in the catalog.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Interrupted by an upstream provider failure, not by anything in your work. You were mid-diagnosis of the three tests/Schema classes, last seen probing the decomposer against the HEAD catalog. Your session and your gathered evidence are intact — pick your original diagnosis back up and report the verdict.

Diagnosis complete. **I edited nothing** — justification below.

## Verdict table

| class | FK / tenant involved? | actual root cause (both sides) | verdict | recommended fix | in my ownership? |
|---|---|---|---|---|---|
| `ChatAccessHashChildPlacesRowTest` | **NO** — proved below | `MirrorFactDecomposer.php:171-175` returns `['rows'=>[],'clues'=>[…]]` when `payload['_'] ∉ $entry->ctors`. Catalog `tf_chats.ctors` = `["chatEmpty","chat","chatForbidden"]`; `channel`/`channelForbidden` live on `tf_channels.ctors`. So `decompose('tf_chats', channel-payload)` → **0 rows**. The child edge `["access_hash","BIGINT NOT NULL"]` still sits on `tf_chats` (so test 4 passes and the resolver still synthesises `tf_chats_access_hash`) but is **unreachable**. | **concurrent-lane collateral** (in-flight) + pre-existing shipped-artifact contradiction | Leave it. The lane is already moving `access_hash` onto `tf_channels` **base** (catalog diff: `tf_channels.base` `[id]` → `[id,title,access_hash,date]`), i.e. retiring `tf_chats_access_hash`. That decision is not mine. | **NO** — fix is in `mirror-catalog.json` + the migration + `TfChatsAccessHash.php`, all outside/owned elsewhere |
| `EndpointCoverageDocIsCurrentTest` | **NO** — zero DB/tenant hits | Doc claims `root-fact | 0` and "0 `update*` ctors across all entry `ctors` lists". Fresh classification: **`root-fact = 11`, 18 `update*` ctors declared** (`tf_updates` 11, `tf_channel_updates` 3, `tf_update_differences` 4). `--check` exits 1. | **genuine committed drift** (stale *generated doc*, not a stale test) — **proven pre-existing** | Regenerate `docs/schema/endpoint-coverage.md` | **NO** — explicitly excluded from my ownership |
| `EveryUpdateEndpointIsClassifiedTest` | **NO** — zero DB/tenant hits | `EndpointCoverage.php:273-302` checks `resultType !== 'Update' && !carriesUpdateWatermark ⇒ KIND_RPC_RESULT` **before** the root-fact/nested-source branch at `:322/:333`. 7 catalog-declared `update*` ctors are names, not `Update` results, so they land rpc-result/update-carrier; test `:170` demands root-fact\|nested-source. | **stale TEST assertion colliding with a deliberate product decision** (the carrier/result kinds were added 2026-10-05 per `EndpointCoverage.php:92-100`) | Reconcile on the product side (`EndpointCoverage` precedence) — **not** by weakening the test | **NO** |

## Evidence

**1. FK/tenant involvement: NO, for all three.**

Grep for `DB::table|->insert|telegram_accounts|account_id|Capsule|Schema::|IngestTestCase|RunsMigrations|foreign|Foreign|referenc` across all three files returned hits **only** in `ChatAccessHashChildPlacesRowTest` (lines 31, 56, 126, 145, 175, 202, 220, 270) and **zero** in the other two — confirming the brief's measured fact. Those hits are not tenant FKs:

- `src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php:62-68` — `Schema::create` with three columns + `primary(['account_id','id'])`, **no `foreign()` call at all**. Its own docblock says "NO FK constraints".
- `ShippedStoreSchema::capsuleFor()` (`tests/Store/ShippedStoreSchema.php:92-101`) runs **only** the two named migration files into in-memory SQLite. `telegram_accounts` is never created, so a tenant FK is structurally impossible to be involved.
- `account_id` is a plain `unsignedBigInteger` scoping column, never a foreign key.
- `2026_10_04_000880_add_tf_chats_family_foreign_keys.php:28` constrains `tf_chats_access_hash → tf_chats` (parent PK), **not** `→ telegram_accounts` — and it isn't even loaded by this test.

`EndpointCoverageDocIsCurrentTest` and `EveryUpdateEndpointIsClassifiedTest` do no I/O beyond `file_get_contents`/`filemtime`/`exec` and in-memory catalog+scheme parsing.

**2. Both sides of class 1, proven by execution.** Probe (`/tmp/probe4.php`) classifying a real `channel` payload:

```
== HEAD     tf_chats rows: []      == WORKTREE tf_chats rows: []
== HEAD     tf_channels rows: ["tf_channels","tf_channels_photo","tf_channels_participants_count"]
tf_chats    ctors: ["chatEmpty","chat","chatForbidden"]
tf_channels ctors: ["channel","channelForbidden"]
```

`tf_chats.children` and `tf_chats.ctors` are **byte-identical at HEAD and in the worktree** — so the concurrent lane's catalog edit did not cause this. Note the migration's own docblock now contains a **false statement**: "`tf_channels` is NOT a catalog table — it appears nowhere in the NF5 spec and nothing in `src/` writes it." `tf_channels` has been a catalog entry at HEAD with 22 generated models and 5 decomposer entries.

**3. Both sides of class 2, and proof it predates the lane.** I copied the generator to `/tmp/genprobe/` with only the output path redirected (repo doc untouched) and diffed:

```
-| root-fact   | 0   |      +| root-fact   | 11  |
-| unmodelled  | 163 |      +| unmodelled  | 152 |
-| **0** `update*` ctors   +| **18** `update*` ctors
```

Then I classified against **both** catalogs separately — byte-identical:

```
== HEAD     {"update-carrier":6,"rpc-result":6,"root-fact":11,"nested-source":0,"log-only":0,"unmodelled":152}
== WORKTREE {"update-carrier":6,"rpc-result":6,"root-fact":11,"nested-source":0,"log-only":0,"unmodelled":152}
```

The doc (last regenerated at `838025af`) is stale against **HEAD's own catalog**. Not lane collateral.

Also worth flagging: `test_the_generator_writes_no_file_when_checking` fails at **line 57** (the exit-code assertion), *not* at lines 60-61 — the read-only control still holds. Regenerating the doc fixes it with **no test change at all**.

**4. Both sides of class 3, and the mismatch set.** Against HEAD catalog the same 7 mismatches appear as against the worktree:

```
updates.channelDifferenceEmpty    via tf_channel_updates  => rpc-result
updates.channelDifferenceTooLong  via tf_channel_updates  => rpc-result
updates.channelDifference         via tf_channel_updates  => update-carrier
updates.differenceEmpty           via tf_update_differences => rpc-result
updates.difference                via tf_update_differences => update-carrier
updates.differenceSlice           via tf_update_differences => update-carrier
updates.differenceTooLong         via tf_update_differences => rpc-result
```

`EndpointCoverage.php:273-279` states the rule deliberately ("Not a constructor of `Update` ⇒ this is an RPC RESULT, whatever the catalog declares"), and its docblock `:92-100` documents the carrier/result kinds as added 2026-10-05 for exactly these constructors. The test's converse check at `:162-176` predates that and was never updated. Fixing it by narrowing the allowed kinds at `:170-172` would **weaken an assertion** — banned for me.

## Why I edited nothing

Every candidate fix is either (a) a design decision owned by another lane — whether a channel's `access_hash` lives in `tf_chats_access_hash` (child table, unreachable) or `tf_channels.access_hash` (base column, the direction the concurrent lane is already moving), or (b) a regeneration of a doc I was explicitly told not to regenerate, or (c) a weakening of an assertion I am forbidden to weaken. There is no self-contained, non-weakening fix available inside these three files. Manufacturing one would have meant either inventing a product decision or silently loosening a gate.

```
$ git status --short
 M .brain/agent-registry.md          M src/Schema/Mirror/MirrorFactDecomposer.php
 M bin/verify-shard-partition.php    M src/Schema/Mirror/MirrorNestedSourceWalker.php
 M composer.json                      M src/Schema/schema/mirror-catalog.json
 M src/Laravel/Providers/…ServiceProvider.php   M src/Teleframe/Ingest/MessageSearchIndexer.php
 M src/Schema/Generated/schema-manifest.json    M src/Teleframe/Mirror/Models/TfChannelParticipant.php
 M tests/Concerns/ShardPartitionTest.php       M tests/Ingest/DeleteUpdateRemovesTheMessageTest.php
 M tests/Ingest/EveryCataloguedTableIsReachableTest.php  M tests/Mirror/BareDiscriminatorColumnTest.php
 M tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php M tests/Mirror/UpdatesMirrorTest.php
 M tests/New/CrossAccountQueryTest.php   M tests/Schema/MirrorCatalogShipsInMigrationsTest.php
?? a.txt  ?? bin/ci-definitions.php  ?? docs/agent-registry.md  ?? docs/schema/decomposition-footprint.md
?? f.txt  ?? src/Laravel/Console/ReindexSearchCommand.php
?? src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php
?? tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php  ?? tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php
```

**Files I edited: none.** All my probes and the redirected generator copy live in `/tmp` (`probe1-4.php`, `cat-head.json`, `fresh-coverage.md`, `genprobe/`). Nothing staged, nothing reverted, nothing cleaned. The working tree matches what I found on entry except `tests/New/CrossAccountQueryTest.php` (new) and `tests/Concerns/ShardPartitionTest.php`, which another lane touched while I ran.
