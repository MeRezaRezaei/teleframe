You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`, tree CLEAN). You own ONE narrow goal: **refresh two docblocks that were falsified by a change already committed.** Nothing else. You may nest L2 subagents for narrow checks; they must not edit files you did not assign them.

## Background

Commit `737d095d` ("fix(mirror): tf_message_medias was keyed inside a scope it never declared") widened `tf_message_medias`' primary key to `(account_id, peer_type, peer_id, message_media_id)`, because `message#7600b9d3` numbers `id:int` **per chat** — so `(account_id, message_media_id)` was never an identity.

That commit updated these two docblocks' *neighbourhood* but left two statements behind that the change itself falsified. Both were flagged independently, by two different reviewers.

## Defect 1 — `src/Schema/Mirror/MirrorCatalog.php:177-185`

This comment claims `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest::test_a_table_whose_key_no_payload_can_fill_is_left_undeclared` "pins them as permanently unreachable" — where "them" is `tf_message_medias` and `tf_message_actions`.

**It does not.** `tf_message_medias` was removed from that list on 2026-10-03, and it now *does* carry an edge — asserted by a test that exists at `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:475`. The comment is stale and now actively misleading: it tells a reader that a table which demonstrably works is unreachable.

**Verify this yourself before editing** — read `MirrorDeclaredSourcesPlaceRowTest` in full, establish exactly which tables the array now holds, and confirm what `:475` asserts. Then rewrite the comment so it describes the situation as it is. Keep whatever part of it is still true (the synthetic parent-link column genuinely is one that no `MessageMedia` constructor carries; the `context: ["id"]` overlay genuinely is what fills it).

## Defect 2 — `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:469`

The docblock says **"Two** tables now DO carry an edge". The `foreach` immediately below, at `:478`, holds **one**. Read it and confirm. Correct the number — and if the correct number is "One", make sure the sentence around it still parses and still says something true.

`737d095d` edited this very file and left this behind, so the stale number has been sitting in a file that was otherwise being maintained.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```
Report exact counts from real output. Longer runs belong in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

## Constraints

Comment-only changes unless you find a real code defect — if you do, report it rather than fixing it unasked. Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. Never weaken an assertion or `markTestSkipped`. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. **A comment carrying an unmeasured number is a defect** — measure the array, then write the number you measured.

**If you edit a header or docblock containing `file:line` citations, re-resolve every citation into that file.** Commits earlier today shifted lines in several files.

**Files you own:** `src/Schema/Mirror/MirrorCatalog.php`, `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php`.

**Do NOT touch:** `docs/decisions.md` (orchestrator's, untracked), `docs/agent-registry.md`, `docs/schema/mirror-relation-graph.md` (generated — `php bin/generate-relation-graph.php`, never hand-edit), `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Mirror/BareDiscriminatorColumnTest.php`, `src/Schema/Mirror/MirrorTableResolver.php`, `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php`, `tests/Schema/Mirror/FabricatedMediaKeyTest.php` — other lanes own those RIGHT NOW.

## Commit

One commit, **explicit paths, never `git add -A`**. Subject `docs(mirror):`, blank line, body carrying the array you measured and what each stale claim asserted instead.

## Return

1. What the array at `MirrorDeclaredSourcesPlaceRowTest` actually holds now — the tables, by name.
2. What `:475` asserts, quoted.
3. The before/after wording of both docblocks.
4. Exact gate counts.
5. The commit SHA.
6. Anything else stale or false you found in these two files, `file:line`.

A claim you did not measure is worse than a gap you name.

I'll start by reading the two files I own and the test that falsified the claims.

Now let me measure the actual catalog state. I'll dispatch two L2 checkers in parallel (read-only) while I inspect the catalog myself.

Two L2 checkers dispatched in parallel. Now my own measurement while they run:

Critical detail: `scopedBy` came back null. Let me re-measure with the raw JSON key names:

Measured. Now let me check the `$undeclared` list and start editing while the L2s finish.

Now Defect 1 — the `MirrorCatalog.php` comment:

Now Defect 2 — the stale "Two" in the test docblock:

Now let me collect both L2 checkers before running gates:

Independent measurement matches mine exactly. Collecting the second checker:

Both checkers corroborate my measurements. The second surfaced three more stale numbers in my file and a live cross-file contradiction. Let me tighten one attribution in my own edit — I carried a number I did not personally measure:

The "7 of 10 pages" figure is inherited, not measured by me. Let me attribute it rather than assert it as my own:

Let me verify the two cited test files exist and the diff is clean:

A duplicated line slipped into my edit. Fixing:

Now the gates. Both are bounded; phpunit first:

The harness capped at 120s. Re-running with a larger harness budget so my `timeout` wrapper is the real bound:

579 passed, 2 skipped, 0 failures. Now phpstan:

Both gates green. Committing my two files only, explicit paths:

Done. Commit `4b89050c`, two files, comment-only.

## 1. What the array actually holds

Two different arrays, both measured from the shipped `mirror-catalog.json` (36 tables total, **29** declare a `sources` edge, **7** do not):

**`:455` `$undeclared`** — 4 entries, all with NO `sources` key at all:
`tf_message_entities`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`

**`:478` `foreach`** — **1** entry: `tf_message_medias`

Neither `tf_message_medias` nor `tf_message_actions` is in `$undeclared`. Both do declare edges:
- `tf_message_medias`: `[{"ctor":"message","field":"media","context":["id","peer_id"]}]`, `scoped_by ["peer_type","peer_id"]`
- `tf_message_actions`: `[{"ctor":"messageService","field":"action","context":["id"]}]`, no `scoped_by`

## 2. What `:475` asserts, quoted

```php
foreach (['tf_message_medias'] as $table) {
    $sources = $catalog->table($table)->sources;
    self::assertNotNull($sources, "{$table} now has a fillable key and must declare the edge that fills it");
```
plus `sources[0]['field'] === 'media'`, `sources[0]['context'] === ['id','peer_id']`, `scopedBy === ['peer_type','peer_id']`, `keyFrom === ['message_media_id'=>'id']`, and `keySource(...key[0]) === 'id'`.

## 3. Before/after

**`MirrorCatalog.php`** — deleted `pins them as permanently unreachable` and the stale `context: ["id"]`. Kept the still-true parts (synthetic parent-link column no constructor carries; overlay fills it). Added: `id` alone isn't an identity so medias overlays `["id","peer_id"]`; both entries measured to carry edges so neither is unreachable; medias is asserted positively and proven by `FabricatedMediaKeyTest`; **actions overlays `["id"]` alone and is asserted by neither test** — this arm is load-bearing for an untested table.

**`MirrorDeclaredSourcesPlaceRowTest.php:466`** — "Two tables now DO carry an edge and DO place a row" → "**ONE** table now DOES carry an edge and DOES place a row: `tf_message_medias`, the single entry in the array below." Names the table and points at the array so the number can't drift again; `their edge`→`its edge`, `their keyFrom`→`its keyFrom`.

## 4. Gates
- `phpunit tests/Schema tests/Ingest` → **Tests: 579, Assertions: 20214, Skipped: 2**, 0 failures (both skips pre-existing)
- `phpstan analyse -c phpstan.neon.dist` → **[OK] No errors**

Both ran locally under bound. No pipeline fired; nothing green is claimed unobserved.

## 5. SHA
`4b89050c86a3455355b808ddc5e1089f3f00ebe8`

## 6. Other stale/false claims I found but did NOT touch

**A live contradiction — the important one.** `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` (note: `tests/Schema/`, **not** `tests/Schema/Mirror/`) carries `'tf_message_actions' => ['message_action_id']` in `UNPLACEABLE_KEY_TABLES` (~:155), and this test file at **:440-447** says the actions edge "was written, validated, and then **REVERTED**" and "the honest state is unchanged" — while the shipped catalog **does** declare that edge. Also **:400-401** ("two entries left this list") contradicts that same paragraph. This is a possible real code/test defect, so per your instruction I reported rather than fixed it. It needs a ruling on which side is authoritative.

**Falsified numbers, same file, not in my scope:**
- **:383** "twenty-one edges rather than five" → measured **29**
- **:26** "Thirty-four tables shipped with no edge" → measured **36** at first commit `07aef20` (0 edges)

**Stale citations:** **:442** `MirrorResolverKeyMatchesShippedDdlTest` — `Class::method()` resolves, so not false, but the real path is one level shallower than the sibling citations. `:431` and `:436` paths both exist and are correct.
