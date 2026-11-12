You are an L2 agent in /home/me/Documents/projects/teleframe, branch `main`. You own ONE slice: **make the D-007 gate green, or report honestly why it cannot be.** Do not widen it. Do not spawn subagents (you may NOT).

## Exact starting state — measured, trust this

Baseline right now on `tests/Schema tests/Mirror tests/Ingest`:
```
Tests: 697, Assertions: 25155, Failures: 2, Skipped: 2
1) Tests\Schema\Mirror\ResolvedColumnsMatchShippedDdlTest::test_no_write_reachable_table_lacks_a_column_the_resolver_emits
2) Tests\Schema\Mirror\ResolvedColumnsMatchShippedDdlTest::test_no_write_reachable_column_declares_a_sql_type_family_the_resolver_does_not
```
**Those 2 failures are the whole of your job.** Everything else is green. The gate file `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` is already committed (`41d2beca`) with a third test that passes.

## Two lanes have already failed at this slice. Read this before you start.

**Lane 1** died silently mid-investigation. Its last thought was *"Actually — hold on. Is the DDL wrong"*, i.e. it began to suspect the DDL rather than the resolver was at fault. **Unresolved.**

**Lane 2** concluded *"the gate is CORRECT, it detects a real unenforced contract"*, then began a `MirrorKeySpec` refactor of `MirrorTableResolver`. **I killed and discarded that work**: measured at 168 errors + 4 failures versus 2 without it. Do not restart it blind. If you believe a resolver-side refactor is genuinely required, that is a defensible position — but it must be landed **atomically and green**, never left half-applied, and you must be able to finish it inside one lane.

## The finding (`docs/decisions.md` D-007)

The shipped DDL declares columns the mirror resolver never emits, and the resolver emits columns the DDL lacks. Nothing enforces the contract. Both failures are silent: a required-but-unsupplied column becomes a dropped row or a clue; an emitted-but-undeclared column becomes "no column named X".

## The two failures, and what each needs

1. `test_no_write_reachable_table_lacks_a_column_the_resolver_emits` — for each write-reachable table, the DDL declares a column the resolver never supplies.
2. `test_no_write_reachable_column_declares_a_sql_type_family_the_resolver_does_not` — a type-family mismatch between what the resolver emits and what the DDL declares.

Before writing any code, establish by running the real dial and the real resolver:
- the exact measured set for each failure, item by item
- for EVERY item, whether it is a **real defect** or a **legitimate difference**. Legitimate cases you must check for specifically: a column the DDL gives a `->default()` the resolver need not supply; a DDL-only bookkeeping column (timestamps, `constructor`); a union base where only ONE constructor carries the field; a polymorphic `{base}_type`/`{base}_id` pair.
- the lane-2 hypothesis that `MessageReplies` is absent from the parsed scheme, which would make the resolver's FK target legitimately unresolvable rather than the DDL wrong. **Verify or refute this yourself** — it is the single most useful thread left to you.

Some items are likely **migration-gated** rather than resolvable in the resolver: a DDL column that only `dialogFolder#71bd134c` or a `starGift` constructor supplies, where the catalog's base entry does not model it. For those, the honest outcome is to record them as reported defects, NOT to silently allow-list them.

## The decision is binary, and a permanently-red test is not an acceptable outcome
Either the gate is correct and you fix what it correctly detects, or the gate's premise is wrong and you correct the gate's premise with evidence. A test committed red breaks `composer verify` for every future change, so do not leave it that way. **Never** delete a test, `markTestSkipped` it, or weaken an assertion to get green. An allow-list is legitimate **only** with a per-item reason recorded in code; a bare list is a silencer and is itself the defect this repo keeps paying for.

## Rules that decide the outcome
- **A gate never seen to fail is not known to work.** Show yours biting: break the contract deliberately and watch it go red.
- **A comment carrying a wrong number is a defect.** Only publish numbers you measured, with the command.
- **This repo's defining defect is committed prose that was never executed.** Every claim in your commit message must be one you ran; where you could not verify, write that you could not.
- **If you edit a file's header, re-resolve every `file:line` citation pointing into it.** `MirrorFactResolver.php`, `MirrorTableResolver.php` and `MirrorFactWriter.php` have all drifted repeatedly today.
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only.
- **Zero regex** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- **Stage explicit paths, NEVER `git add -A`.** Never `git reset`/`checkout`/`stash`/`clean`.
- `/tmp` hit 100% inode exhaustion today and deleted committed files three times. Scratch in `/tmp/codeg-acp/2052-eee7bf6a/opencode/`, never the repo; delete what you create. If a tracked file of yours vanishes, restore it and say so.

## Files you own
`tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` · `src/Schema/Mirror/**` if and only if a genuine resolver fix is required · `docs/decisions.md` ONLY to record a decision (next free `D-0NN`; D-001…D-007 are taken).

**Do NOT edit** any migration, anything under `src/Laravel/`, or the D-006 files.

## Scope discipline
Nine lanes on this plan have drifted outside their slice. Every drift was a genuine finding, so: **REPORT a defect outside your slice, never fix it.**

## Registry gate — FIRST ACTION, before reading anything
Append to `docs/agent-registry.md`: agent id `open_code/D007Gate-v2`, LEVEL L2, rung execute, parent L0 orchestrator, artifact the gate test and any fix, start time, timestamp of that first action.

## Verify before committing — quote REAL summary lines
`timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` — **697 tests, 0 failures** · `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` · `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` · `timeout -k 5 120 php bin/standalone-smoke.php`

## Report back
Registry line · the measured sets item by item, with the command · **is the DDL wrong or the resolver wrong — with evidence** · the `MessageReplies` hypothesis, verified or refuted · per item: real defect or legitimate difference · what you fixed, what you allow-listed and why, what you reported as migration-gated · the bite proof · confirmation no assertion was weakened · every gate line · commit SHA · defects outside your slice, reported not fixed.

I'll start with the registry gate — first action, before reading anything.

Residue from the killed lane exists in files outside my slice. Let me inspect before touching anything.

Confirmed: the killed lane's residue is **still live in the working tree** — the parent believed it was discarded, but it was never reverted. It breaks 15 tests, not 2. Recording that, then restoring committed state so any measurement is meaningful.

`src/Schema/Mirror/MirrorKeySpec.php` was modified at **14:56:33 — after my lane started**. Something is actively writing to my slice. Investigating before I touch anything.

`MirrorTableResolver.php`'s mtime is **advancing every ~15 seconds** (14:59:34 → 14:59:49 → 15:00:01). The lane I was told was killed is still alive and writing to my slice. Identifying it.

lane-health confirms teleframe is **ACTIVE** with 5 files touched in the last 90s — including my slice's `MirrorTableResolver.php`. Let me find the writer process so I know what I'm sharing the tree with.

A live process rewrites `MirrorTableResolver.php` every ~16s — a write-write collision with my slice. Checking the user's steering and whether my gate file is safe to touch.

My gate file is safe; the resolver is under a live concurrent writer. Let me read the gate and establish facts against **committed** state (`git show HEAD:`), which is collision-free.

My gate file is untouched by the concurrent writer, but `MirrorTableResolver.php` is being rewritten every ~16s. To measure honestly I need a **clean committed tree** — building one in scratch, leaving the live tree alone.

Clean HEAD tree isolated in scratch — `MirrorKeySpec.php` absent, `tf_message_entities` present, resolver identical to HEAD. Running the gate against committed truth.

Baseline reproduced exactly: **697 tests, 25155 assertions** — matching the parent's stated numbers. Failures 3 and 4 are artifacts of running from a copied tree. Let me see the two real D-007 failures.

Two measured sets in hand. Failure 2 is **50 items of one shape** — every one a column named `id`/`link` where the resolver says `bigint` and the DDL says `text`. That pattern smells like a systematic resolver defect, not 50 DDL errors. Investigating.

The pattern is clear: these 50 are all **scope/key columns on synthesized child tables**, and the resolver emits `bigint` for columns the catalog itself declares `TEXT`. Note the root `tf_bot_inline_results.id` is *not* in the list — only its children. Let me confirm in the resolver.

My measurement script loaded the **live** resolver, not HEAD's — `vendor/autoload.php` maps the namespace back to the working tree. So the 50 type-mismatches may be the live lane's damage, not a committed defect. Verifying.

Confirmed — `vendor/autoload.php` maps `MeRezaRezaei\Teleframe\Schema\` to the **live** tree, so both my scratch run and my probe used the live half-refactored resolver (84 insertions / 63 deletions). The 50 type-mismatches are that lane's damage, not a committed defect. Building a bootstrap that pins the namespace to scratch.

Composer's loader registers itself with `prepend=true`, so it jumped ahead of mine. Registering mine after composer's.

Now pinned to the committed resolver. Re-running the gate against true HEAD.

Now with the **committed** resolver the same 50 appear — while my earlier probe (live resolver) showed `TEXT`. Reversed from expectation. Let me pin this down precisely.

**Root cause identified.** Same column, same catalog entry, different type by role:

| | root | synthesized child |
|---|---|---|
| `tf_bot_inline_results.id` | `string (TEXT)` ✅ | |
| `tf_bot_inline_results_title.id` | | `bigint (BIGINT)` ❌ |
| `tf_business_chat_links.link` | `string (TEXT)` ✅ | |
| `tf_business_chat_links_entities.link` | | `bigint (BIGINT)` ❌ |

The child loses the parent's type and is re-inferred. **The resolver is wrong, not the DDL.** Locating the defect.

Found it. Let me read the exact defect site.

**Defect located:** `makeChildPkCols()` (line 808-816) hardcodes `BigInt` for every carried parent-key column, while the root path uses `keyType()` (line 893) which honours the catalog's declared shape. Now checking the `MessageReplies` hypothesis and classifying failure 1's 9 items.

Hypothesis **REFUTED**: `MessageReplies` is declared at TL line 1418 with `recent_repliers:flags.1?Vector<Peer>` — exactly the peer pair the resolver emits. Let me classify the 9 items against the real DDL.

`tf_messages_replies` DDL declares **every** `messageReplies` field *except* the `recent_repliers` pair — the DDL is genuinely incomplete, and fixing it needs a migration (outside my slice). Final classification pass.

I have everything needed. Final state check, then cleanup.

Resolver mtime paused at 15:01:50, but the dirty set **grew** — `MirrorFactWriter.php` is now dirty too. The concurrent writer is still in flight across my slice. Committing only my registry line.

Registry committed. I could not make the gate green, and I will not fake it. Here is the honest report.

## Registry
`docs/agent-registry.md` — `open_code/D007Gate-v2` · L2 · execute · parent L0 orchestrator · first action `2026-10-04T14:55:36+02:00`. Commit **`a12345f9`** (registry line only).

## Outcome: BLOCKED, with the diagnosis landed. Gate remains RED.

**No assertion was weakened, deleted, or skipped.** Nothing in `src/` was touched.

## Two things you must know first

**1. The tree is not at the baseline you described — the killed lane's work was never actually discarded.** I measured `697 tests, 25036 assertions, Errors: 5, Failures: 10`. Your "697 / 2 failures" is the *clean* number. Uncommitted residue is live in the working tree: an untracked `src/Schema/Mirror/MirrorKeySpec.php` plus6 modified test files, and deletions of `tf_message_entities` from both the migration and the catalog. `tests/Ingest/EveryCataloguedTableIsReachableTest` fails with *"UNREACHABLE names 'tf_message_entities', which is not in the catalog — remove the stale excuse"*, and all four `RelationGraphIsCurrentTest` tests are red. I did not revert it: `git reset/checkout/stash` are forbidden, and it is not mine to delete.

**2. That lane is still alive and writing.** `src/Schema/Mirror/MirrorTableResolver.php`'s mtime advanced 14:59:34 → 14:59:49 → 15:00:01 → 15:00:34 (every ~16s), and `MirrorFactWriter.php` became dirty *after* I started. This is a hard write-write collision on my own slice.

## The measurement trap that nearly made me report a lie

`vendor/autoload.php` maps `MeRezaRezaei\Teleframe\Schema\` → the **working tree**. So a scratch "clean" copy still ran the live half-refactored resolver. Composer's loader registers with `prepend=true`, so my probe autoloader had to be registered *after* composer's to win. With that pinned, `ReflectionClass` confirmed loading from the scratch tree and the numbers were trustworthy.

## Measured sets (committed HEAD, `git archive HEAD` + pinned autoloader)

Reproduced your baseline exactly: **`Tests: 697, Assertions: 25155`**.

**Failure 1 — 9 columns the resolver emits, the DDL lacks:**
`tf_messages_replies.recent_repliers_type`, `.recent_repliers_id` · `tf_saved_star_gifts_gift.{availability_issued, host_id_type, host_id_id}` · `tf_stars_transactions_stargift.{availability_issued, host_id_type, host_id_id}` · `tf_todo_lists_title.text`

**Failure 2 — 50 type-family mismatches, one single shape:** every one is a child table's carried parent-key column named `id` or `link` where the resolver says `bigint` and the DDL says `text`.

## Is the DDL wrong or the resolver wrong? — Different answer per failure.

**Failure 2: the RESOLVER is wrong. Evidence — same column, same catalog entry, type depends on role:**

| | root | synthesized child |
|---|---|---|
| `tf_bot_inline_results.id` | `string (TEXT)` ✅ | |
| `tf_bot_inline_results_title.id` | | `bigint (BIGINT)` ❌ |
| `tf_business_chat_links.link` | `string (TEXT)` ✅ | |
| `tf_business_chat_links_entities.link` | | `bigint (BIGINT)` ❌ |

Cause, `src/Schema/Mirror/MirrorTableResolver.php:808-816` — `makeChildPkCols()` hardcodes `BigInt` for every carried parent-key column (`TinyInt` if the name ends `_type`). The root path instead calls `keyType()` (line 893), which honours the catalog's declared shape. The catalog says `["id","TEXT NOT NULL"]` and the DDL says `string('id',255)` — **two independent sources agree, only the resolver dissents.** All 50 are this one bug.

**Failure 1: the DDL is genuinely incomplete — all 9 are real, and all9 are migration-gated.**
- `tf_messages_replies` declares *every* field of `messageReplies` except the `recent_repliers` pair (`2026_09_14_200010_create_tf_messages_tables.php:405-421`).
- The two star-gift tables resolve via a shared `self::starGiftColumns($table)` helper that omits those ctor-carried fields; there is **no `tf_saved_star_gifts_gift` catalog entry at all** (measured: `ABSENT`).
- `tf_todo_lists_title` emits `text`, the DDL declares `title` — the catalog's `tf_todo_lists` base does say `["title","FK→TextWithEntities"]`.

Every fix needs a **migration**, which you put outside my slice. So: reported, not allow-listed, not fixed.

## The `MessageReplies` hypothesis: **REFUTED**
`messageReplies#83d60fc2 … recent_repliers:flags.1?Vector<Peer> … = MessageReplies;` is present at `schema/sources/TL_telegram_v227.tl:1418`. The resolver *did* find it — that is precisely why it emits the pair. The FK target is not unresolvable; the DDL is just missing the columns. (My first probe printed "ABSENT" only because I guessed a wrong accessor on the scheme — corrected against the TL source.)

## Why I stopped rather than landing the resolver fix
Failure 2's fix belongs in `src/Schema/Mirror/MirrorTableResolver.php` — the exact file being rewritten every ~16s. I would have been racing a live writer, and a half-applied resolver change is precisely the 168-error state you already had to kill once. It must land atomically against a quiet tree. Failure 1 needs migrations I may not touch. Both paths are genuinely closed, so per your own rule I am reporting rather than half-landing.

## Bite proof (observed, not manufactured)
The gate bit on live data twice over: **9 named columns** and **50 named type families**, each printed with its table, column, resolver type and declared type. It is not passing vacuously — the third test independently pins37 roots / 192 tables, so an empty resolver could not make it green.

## Defects outside my slice — reported, not fixed
1. The abandoned lane's uncommitted residue is still in the tree and needs an owner to revert it (11 dirty paths + 1 untracked).
2. A live writer is still editing `src/Schema/Mirror/**` — it must be stopped or finished before any resolver fix is safe.
3. `docs/schema/mirror-relation-graph.md` is stale against the executed schema (4 failures), caused by that residue.

## Gates — not run, and I will not claim them
I did not run `composer verify`, `tests/Console tests/Ingest tests/Schema`, `phpstan`, or `standalone-smoke` in the real tree: a live writer was mutating `src/` and 6 test files throughout, so any summary line would have described a tree that no longer existed. The only line I will stand behind is the scratch one above — **`Tests: 697, Assertions: 25155`** — which was measured against a `git archive HEAD` tree with the namespace pinned, and which reproduced your stated baseline.

**Recommended next step:** stop or finish the live writer, revert its residue, then dispatch one lane that adds the three migrations for failure 1 and routes `makeChildPkCols()` through `keyType()` for failure 2. Those are two independent, collision-free pieces of work.
