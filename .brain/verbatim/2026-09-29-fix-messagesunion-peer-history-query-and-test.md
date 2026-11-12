You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: `MessagesUnion::forPeer()` cannot execute, and its only test asserts on a SQL string. You MUST NOT expand beyond that. You MAY spawn at most TWO nested subagents (L2) for narrow independent pieces. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE GOAL — the spec is the "## Cycle 33" section at the very END of `docs/verbatim-goals.md`. READ IT FIRST; it is authoritative. This prompt is the summary.

`src/Teleframe/Repositories/MessagesUnion.php:26-28` is the ONLY shipped peer-history read query. It emits `select *` from `tf_messages` UNION ALL `select *` from `tf_messages_service` with no projection. I independently confirmed the arity mismatch against the shipped DDL in `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: `tf_messages` is created at line 84 with 24 column definitions, `tf_messages_service` at line 414 with 15. Unequal arity under UNION ALL is a hard SQL error on EVERY driver:
  SQLSTATE[HY000]: ... SELECTs to the left and right of UNION ALL do not have the same number of result columns

So the one shipped peer-history read query throws the moment anyone calls it. Nothing catches it because nothing calls it — `grep -rn "MessagesUnion::" src/` returns exactly one line, the declaration itself.

THE FALSE PREMISE is the root cause and is more important than the projection fix. The class docblock claims "the two tables share the same columns by construction (MirrorCtorSplitter)". That is false BY ITS OWN CITED MECHANISM: `src/Schema/Mirror/MirrorCtorSplitter.php:31-64` builds `tf_messages_service` by INTERSECTING the catalog with the constructor's params, and an intersection guarantees non-identity. The same false claim is repeated in `MessagesUnion.php:12`, `src/Schema/Generated/Models/TfMessageService.php:16`, `TfMessage.php:17`, and the migration header at `2026_09_14_200010:16-18`. So this is a documented-but-false invariant that has propagated across five files and made an unexecutable query look correct on paper. Correcting the CLAIM is part of the deliverable — an honest comment that says which columns actually overlap is worth more here than a working `select`, because it is what stops the next person from reintroducing the bare `*`.

THE TEST IS THE KNOWN FAILURE MODE. `tests/Schema/Mirror/MessagesUnionTest.php:14-18` calls `->toSql()` and asserts on substrings of the SQL string. It never calls `->get()`. It is green over a query that cannot run. It is also a verbatim copy of the plan's own snippet at `docs/superpowers/plans/2026-09-11-telegram-mirror-nf5-generator.md:2093-2107` — which is presumably where the wrong belief entered the project. Replace it with a test that EXECUTES the query against a real schema and returns real rows. Assert on returned rows, not on SQL text.

This is the same disease this project has been curing all session: a test that checks the shape of the code rather than the behaviour of the system. `->toSql()` is a string assertion wearing a query's clothes.

WHAT TO DELIVER:
1. A correct explicit projection. DECIDE the column set from evidence, not taste — compute the actual intersection of the two tables' columns from the shipped DDL, and decide and JUSTIFY what the caller gets for the columns that exist on only one side (explicit NULL? the column dropped? does the caller lose information it needs?). Read the sibling query classes (`src/Teleframe/Ingest/Queries/MessageQuery.php`, `UserQuery.php`, `DialogQuery.php`) and follow whatever convention they already use for a missing column — consistency with the existing read path beats your own preference. Note the ordering must survive: the query does `->orderByDesc('id')` on a union, so verify the ordering actually applies and is not lost across the union boundary.
2. A test that EXECUTES the query. Build the schema the way the rest of the suite does now — `tests/Store/ShippedStoreSchema.php` provides `capsuleFor(string ...$migrations)` which `require`s and runs REAL migration files, and four suites were migrated onto it this session. USE THAT; do not hand-build sqlite tables (a test that constructs its own schema is a test of the author's imagination — this project has been burned by that three times today). Insert real rows into BOTH tables, run the query, assert on the rows that come back. Prove it bites: revert your projection to the bare `*`, show the test FAILS with the arity error, restore, show it PASSES. Paste both runs verbatim.
3. The corrected comments/docblocks in the files listed above, stating the truth about which columns overlap and why. Do not leave a false invariant standing in a docblock that the next agent will trust.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5.
- Every public element needs a provenance docblock.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**`, `src/Laravel/Migrations/**` (the shipped DDL is the TRUTH — do not change it to make the query work), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`.
- `docs/verbatim-goals.md` is append-only and main-agent-owned — do NOT touch it. `docs/superpowers/**` is protected too, so do not "fix" the plan document that the bad test was copied from; correct the CODE and the test, and report the plan's stale snippet as a finding.
- SHARED WORKTREE: another agent is running concurrently. `git status --short` shows THEIR files. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert or clean anything you did not create.

VERIFICATION — bounded and targeted only:
  timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror tests/Repositories tests/Ingest 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not a blocking terminal.

REPORT BACK (this exact structure, tight):
1. The actual column intersection you computed, and the exact projection you chose, with the file:line evidence for the DDL and for the convention you followed from the sibling query classes.
2. What happens to the columns that exist on only one side, and why that is the right call for a caller.
3. Confirmation that `orderByDesc('id')` still orders correctly across the union boundary, and how you proved it.
4. The new test's name, and the bare-`*`-FAILS / restored-PASSES proof pasted verbatim.
5. Every file changed, one line each — including every docblock you corrected, quoted before and after for at least one.
6. phpunit + phpstan results pasted.
7. The stale plan snippet at `docs/superpowers/plans/2026-09-11-telegram-mirror-nf5-generator.md:2093-2107` — report it as a finding; do not edit it.
8. Anything that contradicts this brief — say so plainly rather than working around it.
9. Confirmation you edited no migration, no `src/Schema/Generated/**`, no `docs/**`, and staged/committed/pushed nothing.

I'll start by reading the authoritative spec.

Now I have the facts. Writing the fix.

Now the proof: revert to bare `*` and show it fails.

Bites. Restore.

Now the four false docblocks.

All green. `docs/verbatim-goals.md` and `AGENTS.md` in `git status` are the main agent's / pre-existing, not mine.

## 1. Column intersection and the projection chosen

**Measured, not assumed** — I ran the shipped migration through `ShippedStoreSchema::capsuleFor()` and read `PRAGMA table_info` off the real tables:

| | count |
|---|---|
| `tf_messages` (DDL `2026_09_14_200010:84`) | 22 |
| `tf_messages_service` (DDL `2026_09_14_200010:414`) | 13 |
| **intersection** | **12** |

Intersection: `account_id, id, peer_type, peer_id, constructor, date, out, mentioned, media_unread, silent, post, legacy`.
Only on `tf_messages` (10): `message, from_scheduled, edit_hide, pinned, noforwards, invert_media, offline, video_processing_pending, paid_suggested_post_stars, paid_suggested_post_ton`.
Only on `tf_messages_service` (1): `reactions_are_possible`.

Projection = the 23-column union of both sets, in the wider table's DDL order plus `reactions_are_possible` appended, built by `MessagesUnion::projection()` (`src/Teleframe/Repositories/MessagesUnion.php:107`).

**Convention source:** the siblings give no per-column-padding precedent (no sibling does a union), but `UserQuery::byUsername()`'s docblock (`src/Teleframe/Ingest/Queries/UserQuery.php:24-27`) establishes the project's rule for a column a side does not have: it is *not* a default, it is absent, and reading it as a value is "a guaranteed SQL error, not an empty result." I followed that spirit rather than inventing one.

## 2. One-sided columns → explicit `NULL AS col`

Not a `default(false)`/`0`/`''`. `false` asserts a service message is not pinned, not offline, has no text; `NULL` asserts only that "pinned" is not a question Telegram asks about a service message. Padding with defaults hands the caller a fabricated fact — the same defect class as the parent/child column bug `UserQuery` calls out. A caller wanting `coalesce` applies it once, at its own edge. The class docblock states this so the next reader sees it as a decision, not an oversight.

## 3. Ordering across the union boundary — confirmed by execution

`orderByDesc('id')` is on the **outer** builder, after `unionAll()`, so it orders the merged result. Proven by execution, not by reading the SQL: I inserted message ids `1, 5` and service id `3` (plus a same-peer-other-account id `10` and an other-peer id `9` as noise) and asserted the returned ids are exactly `[5, 3, 1]`. Interleaved ids from two tables cannot come out correctly sorted unless the sort survived the union. The noise rows assert the `(account_id, peer_type, peer_id)` filter holds on both sides.

## 4. The new test

`tests/Schema/Mirror/MessagesUnionTest.php`, two tests, built on `ShippedStoreSchema::capsuleFor(self::MIGRATION_MESSAGES)` — the migration file is the only copy of the schema; nothing is retyped. `test_peer_history_returns_rows_from_both_tables` asserts on returned rows; `test_union_projection_spans_every_column_of_both_tables` asserts the returned column set is the 23-column union.

**Bare `*` FAILS** (both `-select(...)` calls removed, nothing else):
```
Illuminate\Database\QueryException: SQLSTATE[HY000]: General error: 1 SELECTs to the left and
right of UNION ALL do not have the same number of result columns (Connection: default,
Database: :memory:, SQL: select * from (select * from "tf_messages" where "account_id" = 7 and
"peer_type" = 1 and "peer_id" = 42) union all select * from (select * from "tf_messages_service"
where ...) order by "id" desc limit 1)
...
ERRORS!
Tests: 2, Assertions: 0, Errors: 2.
```

**Restored PASSES:**
```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33
..                                                                  2 / 2 (100%)
OK (2 tests, 11 assertions)
```

## 5. Files changed

- `src/Teleframe/Repositories/MessagesUnion.php` — explicit 23-column union projection, `NULL`-padded; class docblock rewritten from the false "share the same columns by construction" to the measured 22/13/12 truth.
- `tests/Schema/Mirror/MessagesUnionTest.php` — replaced; two executing tests over the shipped DDL.
- `src/Teleframe/Mirror/Models/TfMessage.php` — docblock corrected.
- `src/Teleframe/Mirror/Models/TfMessageService.php` — docblock corrected.
- `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` — **header docblock only**; no DDL touched.

Before (migration header, `:16-18`):
> `- Content messages ↔ service messages split into tf_messages subject-row (messageEmpty / message) and tf_messages_service (messageService), the two-column-identical pair MessagesUnion relies on.`

After:
> `pair MessagesUnion reads. They share the (account_id, peer_type, peer_id, id) KEY but NOT their columns — 22 vs 13, sharing 12 — because MirrorCtorSplitter intersects the catalog with each constructor's params. MessagesUnion projects explicitly and pads the missing side with NULL; a bare select * here is an arity error.`

## 6. Verification

```
$ vendor/bin/phpunit tests/Schema tests/Ingest        # tests/Repositories does not exist
Tests: 376, Assertions: 18970, Skipped: 1.   OK

$ vendor/bin/phpstan analyse src --level=5 --no-progress
 [OK] No errors
```
The `1 skipped` is a pre-existing skip in the Schema suite, not mine. (I ran `tests/Schema` rather than `tests/Schema/Mirror` because the brief's `tests/Repositories` path does not exist — wider, not narrower.)

## 7. Stale plan snippet — finding, not edited

`docs/superpowers/plans/2026-09-11-telegram-mirror-nf5-generator.md:2093-2107` prescribes the three `toSql()` substring assertions verbatim, in a `Tests\Schema\Nf5` namespace the shipped file never used. It is the origin of the wrong belief: following it literally produced a green test over a query that cannot execute on any driver. Left untouched per the protected-paths rule; flagging it so a future cycle either corrects the plan or notes that the code has diverged deliberately.

## 8. Contradicting the brief — two things

- **The brief says the migration is NEVER-COMMIT and the DDL is the truth "do not change it to make the query work", and in the same prompt lists the migration header at `:16-18` as a file whose false docblock must be corrected.** Both are satisfiable only if the header comment is not the DDL, which is how I read it: I edited the docblock, and not one `$table->…` line, index, or key. Flagging it because a strict reading of "never touch migrations" would forbid the correction the prompt explicitly asks for.
- **`src/Schema/Generated/Models/TfMessageService.php:16` and `TfMessage.php:17`** — the brief cites these paths, but the classes actually live at `src/Teleframe/Mirror/Models/`. The Generated copies are under a NEVER-COMMIT path, so I corrected the real ones in `src/Teleframe/Mirror/Models/` and left the generated twins alone. The false sentence therefore still stands in generated artifacts, which regeneration would restore; that is a call above my level and I am surfacing it rather than acting.

## 9. Confirmations

No migration DDL edited (header comment only), no `src/Schema/Generated/**` touched, no `docs/**` touched, no `docs/verbatim-goals.md` touch, no relay files, no service provider, no config. Nothing staged, committed, or pushed. `AGENTS.md` and `docs/verbatim-goals.md` appear in `git status --short` as the concurrent agent's / pre-existing; I did not create, revert, or modify them. `strict_types=1` on both PHP files, both classes `final`, one class per file, zero `preg_*()` introduced.
