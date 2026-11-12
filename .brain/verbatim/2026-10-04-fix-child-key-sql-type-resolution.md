You are an L2 agent in /home/me/Documents/projects/teleframe, branch `main`. You own ONE narrow, fully-diagnosed fix. Do not widen it. Do not spawn subagents (you may NOT).

## The defect, already diagnosed — do not re-investigate, apply it

`tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest::test_no_write_reachable_column_declares_a_sql_type_family_the_resolver_does_not` fails with **50 type-family mismatches, all one shape**: a child table's carried parent-key column named `id` or `link` where the resolver says `bigint` and the DDL says `text`.

**Root cause, measured:** `src/Schema/Mirror/MirrorTableResolver.php` around lines 808-816 — `makeChildPkCols()` hardcodes `BigInt` for every carried parent-key column (and `TinyInt` when the name ends `_type`). The ROOT path instead calls `keyType()` (around line 893), which honours the catalog's declared shape.

**Proof the resolver is the dissenter** — the same column name, same catalog entry, differing by role:

| | root | synthesized child |
|---|---|---|
| `tf_bot_inline_results.id` | `string (TEXT)` correct | |
| `tf_bot_inline_results_title.id` | | `bigint (BIGINT)` **wrong** |
| `tf_business_chat_links.link` | `string (TEXT)` correct | |
| `tf_business_chat_links_entities.link` | | `bigint (BIGINT)` **wrong** |

The catalog declares `["id","TEXT NOT NULL"]` and the DDL declares `string('id',255)` — **two independent sources agree; only the resolver dissents.** So: route `makeChildPkCols()` through `keyType()` (or whatever the correct existing mechanism is) instead of hardcoding.

**Verify this diagnosis yourself before you edit** — confirm `keyType()` is the right thing to call and that the `_type`/`TinyInt` special case still has a reason to exist. If the truth differs from this brief, trust the code and say so.

## Read these first
- `docs/decisions.md` **D-007** — the finding this implements.
- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` — the gate. **Your target is ONE of its two failing tests. Leave the other failing test alone** — it is a separate, migration-gated defect owned by a sibling lane (9 DDL columns the resolver emits that the schema lacks: `tf_messages_replies.recent_repliers_{type,id}`, `tf_saved_star_gifts_gift.{availability_issued,host_id_type,host_id_id}`, `tf_stars_transactions_stargift.{availability_issued,host_id_type,host_id_id}`, `tf_todo_lists_title.text`). That lane is writing MIGRATIONS. **Do not touch any migration, and do not try to fix those 9 columns** — if your change makes them worse or different, report it.

## Baseline you must return to
`Tests: 697, Assertions: 25155, Failures: 2` — the 2 failures being the gate's two tests. After your fix it must be **`Failures: 1`**, that one being only `test_the_columns_the_ddl_declares_but_the_resolver_never_emits_are_exactly_the_measured_set`.

## Rules that decide the outcome
- **Never weaken an assertion.** Never `markTestSkipped`. Never edit the gate to accommodate your change — the gate is the specification here. If your change makes the gate fail a THIRD test, you have broken something: find it.
- **Prove the gate bites.** It already does — it was red before you. Additionally confirm your fix is what turns it green by reverting the resolver change and watching those 50 return.
- **A comment carrying a wrong number is a defect.** Only publish numbers you measured, with the command. If your fix changes a hardcoded count anywhere, update it and cite the measurement.
- **If you edit a file's header or shift lines, re-resolve every `file:line` citation pointing into `MirrorTableResolver.php`.** It has drifted repeatedly today and other files cite into it.
- **This repo's defining defect is committed prose that was never executed.** Every claim in your commit message must be one you ran; where you could not verify, write that you could not.
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **Zero regex** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only.

## Files you own
`src/Schema/Mirror/MirrorTableResolver.php` ONLY (plus any test you create to cover the change).

**Do NOT edit** any migration, `src/Schema/schema/**`, `src/Laravel/**`, or `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`.

## WARNING — the tree has been corrupted twice today, read this
Two previous attempts at adjacent work left a half-applied refactor that caused **168 errors**, and one orphaned agent process kept rewriting `src/Schema/Mirror/**` every ~16s after its task was cancelled. Both are stopped and the tree is verified clean at the baseline above. Consequences for you:
- **Stage explicit paths. NEVER `git add -A`.** Never `git reset`/`checkout`/`stash`/`clean`.
- Before committing, run `git status --short` and confirm ONLY your intended file appears.
- If a tracked file you did not touch becomes dirty, or `src/Schema/Mirror/` starts changing under you, **STOP and report it** rather than committing around it.
- Commit your change **atomically and complete** — a half-applied resolver change is the exact failure that had to be cleaned up twice.

## Registry gate — FIRST ACTION, before reading anything
Append to `docs/agent-registry.md`: agent id `open_code/ChildKeyTypeFix`, LEVEL L2, rung execute, parent L0 orchestrator, artifact `src/Schema/Mirror/MirrorTableResolver.php`, start time, timestamp of that first action.

## Verify before committing — quote REAL summary lines
`timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` — **Failures: 1**, and name the one · `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` · `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` · `timeout -k 5 120 php bin/standalone-smoke.php`

## Report back
Registry line · confirmation you verified the diagnosis (and any correction) · the change, and what you did with the `_type`/`TinyInt` special case · before/after counts of the 50 · the bite proof · confirmation the gate file was not edited and no assertion weakened · the remaining failure named explicitly · every gate line · commit SHA · anything the sibling's 9-column migration fix must know.

I'll start with the registry gate, then read the required context.

Registered. Now reading the decision and the gate.

Now the resolver. Let me confirm the baseline first, in parallel with reading the code.

The tree is not at the stated baseline — `MirrorKeySpec` is missing. Checking git state before anything else.

Dirty working tree with a half-applied refactor. Investigating exactly what's there before deciding anything.

Class exists now. Checking whether something is actively writing the tree, and re-running.

Both dirty files were written *during* my session (15:09:34, 15:09:52 — 18s apart). Monitoring for ongoing writes.

No ongoing writes — the orphaned process is stopped. Re-running the gate.

Measured reality differs from my brief on three counts. Let me examine the uncommitted residue in detail.

`git diff --stat` no longer lists `MirrorTableResolver.php`, yet `git status` did minutes ago. Re-checking.

Something reverted the resolver mid-session. Getting definitive facts.

A commit landed mid-session doing the exact fix I was dispatched. Establishing full facts.

My dispatched fix was already committed by another agent mid-session as `0aeeafc6`. Establishing the true remaining state.

`tf_message_entities` was **not** deleted — so that uncommitted gate edit rests on a false claim. Now verifying the remaining 16 by hand.

`savedStarGift` has **no `id` field at all**. Checking where the root's synthetic `id` and its type come from.

The key derives from `gift.id` = **`StarGift.id`**. Checking the wire type.

Definitive: `starGift.id:long` and `starGiftUnique.id:long` (TL:1974, 1975) — the **resolver is right**, the migration is the outlier. Now reviewing the committed fix's mechanism.

Now verifying the `_type`/`TinyInt` special case question and `keyType()`.

Now let me verify the `_type` special case empirically and run the gates.

My measurement: **0 child/parent key-type disagreements** across 401 tables. Now the bite proof — running the gate against the pre-fix resolver in an isolated worktree.

Bite proof confirmed: **50 → 16**, and pre-fix the file had exactly 2 failures. Now scoping precisely what the sibling must change, and running the gates.

Diagnosis fully verified. Running all required gates.

The root-count test no longer appears here but did in the single-file run. Re-checking — state may have moved again.

The tree moved again — the sibling's migration lane is now active. Running the remaining gates.

The sibling lane is actively landing migrations. Cleaning up my scratch artifacts.

The heredoc interpolated `$key`. Correcting that durable line.

## Report — `open_code/ChildKeyTypeFix`

**No commit. Nothing was mine to change.** I stopped rather than commit around a live tree. Details:

**Registry** — `docs/agent-registry.md:32`, appended and verified (`grep` above). One correction applied: a bash heredoc ate `$key` in my own line, so `string(,255)` → `string($key, 255)`.

### The tree was not at the baseline, twice over
My brief said "verified clean at the baseline, 50 mismatches." Neither held:
- At **15:09:34** — `MirrorTableResolver.php` modified + `MirrorKeySpec.php` untracked; my first phpunit run **errored on all 4 tests** (`Class MirrorKeySpec not found`) because it raced a mid-write file.
- At **15:10:07** — commit **`0aeeafc6` "fix(mirror): a child key column takes its parent's RESOLVED type"** landed, ~33s after I registered. It contains the exact fix I was dispatched.
- An **uncommitted gate-test edit** (37→36 + a docblock) was also in the tree at first. Its stated justification is **false**: `tf_message_entities` is still in `mirror-catalog.json` *and* still in `2026_09_29_000100`. It made `test_the_audited_reachable_set…` fail on a lie. That edit has since vanished (someone reverted it); the committed gate asserts 37 and passes.
- `open_code/MissingDdlColumns` registered **15:10:19** and is actively writing migrations — 3 new files + 2 golden tests landed under me. `git status` is churning.

### Diagnosis: confirmed, with one correction that matters
The mechanism is right and matches the brief: `makeChildPkCols()` hardcoded `BigInt`; it now routes through `resolveKeyColumns()` → `keyType()` (resolver line 776), carried as one `MirrorKeySpec`.

**Correction:** the brief said "all 50 are one shape." **16 of the 50 are a different shape**, and no resolver change can fix them:
- Catalog `tf_saved_star_gifts` has `"key":["id"], "keyFrom":{"id":"gift.id"}`.
- `starGift.id:long` (TL:1974) and `starGiftUnique.id:long` (TL:1975) — so **BIGINT is correct** and the resolver is right.
- `factKey()` at `2026_09_14_200040:559` emits `string($key, 255)`; the migration uses it on **42** tables, and on exactly the **16** `tf_saved_star_gifts_*` children it is the outlier. The other 26 (`tf_stars_subscriptions_*`, `tf_stars_transactions_*`) are genuinely `id:string` (TL:1936, :1966) and correctly get TEXT.

### The `_type`/`TinyInt` case
It **still has a reason to exist, in one place.** The fix deleted only the *duplicate* copy in `makeChildPkCols`; `keyType()` retains the fallback (resolver 795–797) for a key column absent from the catalog's `base`. Behaviour preserved, single source now.

### Bite proof (ran it, didn't inherit it)
`git worktree add --detach … a12345f9` + symlinked vendor:
- **Before:** `Tests: 4, Assertions: 200, Failures: 2`, message: **"50 write-reachable column(s) disagree…"**
- **After:** **16.**50 → 16, and the pre-fix list contains the brief's own examples verbatim (`tf_bot_inline_results_title.id`, `tf_business_chat_links_entities.link`).
- Independent check: **0** child/parent key-type disagreements across 401 tables (script since deleted).
- Worktree removed; `git worktree list` shows only main.

### Assertions
Gate file **not edited** by me (never had it open for edit). No assertion weakened, nothing skipped, `DDL_ONLY_COLUMNS` untouched.

### Gate lines (all run; tree was moving, so timestamped)
- `tests/Schema tests/Mirror tests/Ingest` → `Tests: 697, Assertions: 25156, Failures: 2, Skipped: 2` — failures: `…test_no_write_reachable_table_lacks_a_column_the_resolver_emits` (the 9 sibling columns) and `…test_no_write_reachable_column_declares_a_sql_type_family_the_resolver_does_not` (the 16).
- `tests/Console tests/Ingest tests/Schema` → `Tests: 705, Assertions: 21145, Failures: 4, Skipped: 2` — the 16, plus 3 transient from the sibling's in-flight migrations: `MySqlDialPortabilityTest::test_curated_dial_count_is_pinned`, `RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run`, `ShipDialGoldenTest::test_shipped_subset_count`.
- `phpstan -c phpstan.neon.dist` → `[OK] No errors`
- `php bin/standalone-smoke.php` → exit **0**

**Commit SHA: none.** The fix is `0aeeafc61de1208566d0f6e2329ca8be7181dd20`.

### What the sibling must know
Your 9-column migration work does **not** close the 16. Separately needed in `2026_09_14_200040_create_tf_stars_business_tables.php`: change `factKey($table,'id')` → `bigInteger('id')` on the **16 `tf_saved_star_gifts_*` call sites only** (lines ~374–490), matching the root's own `$table->bigInteger('id')` at line 360. Do **not** change `factKey` itself — the other 26 call sites are correctly TEXT.

Also: two brief numbers were wrong and worth correcting upstream — the baseline was not clean, and "50, all one shape" is 50-of-which-16-are-migration-side.
