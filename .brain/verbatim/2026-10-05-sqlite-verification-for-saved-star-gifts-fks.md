You are lane `FKSQL-F4`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: prove the `tf_saved_star_gifts` family (16 relations across `tf_saved_star_gifts` and `tf_saved_star_gifts_gift`) is constrained, GREEN, on **SQLite only**, with a bite proof that cannot disturb other lanes.

## ⛔ READ THIS FIRST — IT IS WHY THE LAST WAVE FAILED
The previous wave ran the **full MySQL dial rebuild (269 tables, hundreds of ALTERs) in TEN concurrent lanes against one MySQL server.** They thrashed it into stalls of 1282s/814s/691s, and every lane sat polling a log that never arrived. The operator stopped it. **That approach is banned.**

**YOUR HARD RULES:**
1. **SQLITE ONLY. Do not run anything against MySQL. Do not set `TELEFRAME_MYSQL=1`. Do not touch MySQL at all.** MySQL acceptance for this family is going to GitLab CI, owned by one runner. It is not your job.
2. **NEVER POLL A LOG WAITING FOR A RUN TO FINISH.** No `sleep` loops, no `tail -f`, no repeated `pgrep` waiting. **Run a command in the FOREGROUND with a bounded `timeout` and read its output once.** If it exceeds the timeout, that is exit 124 — a NAMED FAILURE you report, then move on. Looping on a slow run is a defect, not patience.
3. **Your bite proof MUST NOT mutate the shared migrations directory.** Six sibling lanes are running right now. Moving your file out of the shared dial makes every sibling's gate go red for the WRONG reason. Instead: **copy the whole migrations directory to a `/tmp` scratch dir, delete YOUR file from the COPY, and run the gate against the copy.**

## L1 CONTRACT
You owe exactly this family. Do NOT touch another family's migration or test, do NOT move the dial pins (the integrator holds those), do NOT regenerate the relation graph, do NOT `git commit`, do NOT edit `tests/MySql/**`. You MAY nest L2 subagents.

## YOUR ARTIFACTS (already on disk — verify, do not rewrite)
- `src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php`
- `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php`

## ⭐ THE ONE HAZARD SPECIFIC TO YOUR FAMILY
The `tf_saved_star_gifts_message` and `…_from_id` legs must resolve to the gift's **OWN primary key read from the executed schema**, not merely a column of the same name. A same-named column is not the same thing. **Prove it**: assert the leg columns are a subset of the parent's actual UNIQUE/PRIMARY index, read at runtime — not transcribed.

## THE FOUR RULES THIS WORK IS JUDGED BY
1. **No hand-written join column list** — every constraint routes through the migration's own derived helper. `grep -n 'foreign(' ` and report the count and where the calls are.
2. **No primary key widened or narrowed** to make a constraint fit. If a relation could only be constrained with a key change, leave it out with a recorded mechanical reason.
3. **Every negative assertion ships with a control half.**
4. **Discover, do not transcribe.**

## STEPS
1. `php -l` both files.
2. **GREEN**: `timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php 2>&1 | tail -25`
3. **BITE PROOF ON A COPY** (see rule 3). Report BOTH directions verbatim.
4. **ANTI-ROT DELTA**: count `→ tf_saved_star_gifts` and `→ tf_saved_star_gifts_gift` relations still reported by `timeout -k 5 900 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u`. Report the number, not an expectation.
5. **YOUR RELATION COUNT**: measure it yourself. If it is not 16, **say so** — a hand-fixed figure proves the sweep was incomplete, never that the table was right.

## HARD CONSTRAINTS
- Every command carries a real timeout. Exit 124 is a NAMED failure you report.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test.**
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase.
- Never read `.env`, never print a session value or a real `access_hash`. Never contact Telegram.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- An external error is NOT a stop — retry about every 10 seconds, then report if it persists.

## REPORT BACK
`php -l` · `foreign(` count and location · GREEN output · bite proof both directions · **your parent-key resolution evidence for the `.._message` and `.._from_id` legs** · anti-rot delta · relation count vs 16 · `git status --short`.

I'll start with syntax checks and reading my artifacts.

Both lint clean. Now reading my two artifacts.

Now let me count `foreign(` calls and check the seam APIs for my bite-proof probe.

`foreign(` = 2 grep hits: line 87 is a docblock mention, line 335 is the **one real call**. Now GREEN:

GREEN: **OK (10 tests, 113 assertions)**, 1m43s. Now the bite proof. Checking the dial seam so my probe can point at a copy:

Found a live flag: `UpdateIngestor::migrationPaths()` currently carries an **unrestored "BITE-PROBE (temporary)"** that re-introduces the D-018 duplicate-anchor defect. Not mine to touch — reporting it. Now building the bite proof on a copy:

Copy made, my file deleted **from the copy only**; real shared dial untouched (52 files intact). Now the bite probe:

Bite proven both directions. Now the anti-rot delta:

Only 6 relations remain red across the whole repo. Filtering for my family:

My family is at **0**; the 6 remaining belong to `tf_dialog_filters` (a sibling lane mid-flight — `000870` is untracked, not mine). Now measuring my relation count independently, two ways:

COUNT 2 was a probe bug (`in_array` strict against a `true`-valued map). Fixing it to a genuinely independent second derivation:

## Report — `FKSQL-F4` (L1), `tf_saved_star_gifts` family, SQLite only

**`php -l`** — both clean. `No syntax errors detected` on the migration and on the test.

**`foreign(` count and location** — `grep -c` returns **2**, and both are accounted for: line 87 is a docblock mention ("`grep -n 'foreign(' ` below this line finds exactly one call"), line **335** is the one real call, inside `savedStarGiftLink()`. So **exactly 1 executable call site**, routing every constraint through the single derived helper. No hand-written join column list exists anywhere in the file.

**GREEN** — `OK (10 tests, 113 assertions)`, 1m43.760s, exit 0. No skips, no warnings.

**Bite proof (on a `/tmp` copy, both directions verbatim)**

```
=== DIRECTION A: dial WITHOUT my migration (the /tmp COPY, my file deleted) ===
[NO-MIGRATION / copy] PRAGMA foreign_keys = 0 | files applied = 51 | child FKs to parent: [user_id]
[NO-MIGRATION / copy] ORPHAN INSERT -> LANDED. rows in child = 1

=== DIRECTION B: dial WITH my migration (the REAL shared dial, untouched) ===
[WITH-MIGRATION / real dial] PRAGMA foreign_keys = 1 | files applied = 52 | child FKs to parent: [account_id,id | user_id]
[WITH-MIGRATION / real dial] ORPHAN INSERT -> REFUSED. SQLSTATE 23000 present: YES | message: SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed
```

The control is attributable: without my file the child carries only the tenant FK `[user_id]` and the orphan lands; with it a second FK `[account_id,id]` appears and the same row is refused with SQLSTATE 23000. Tenant planted in both directions, so the tenant constraint cannot be what refuses. **Shared dial never mutated** — I copied 52 files to `/tmp/fk-sql-f4/migrations-copy`, deleted `000840` from the *copy* (51 there), and confirmed the real dial still holds 52 files. Nothing staged, nothing committed.

**⭐ Parent-key resolution for the `.._message` and `.._from_id` legs** — read at runtime from the engine's index catalog, not transcribed:

```
tf_saved_star_gifts PRIMARY = [account_id,id]
tf_saved_star_gifts_gift PRIMARY = [account_id,id]

tf_saved_star_gifts_message
  columns at runtime   : [account_id,id,text]
  has same-named 'message'? : NO
  legs used            : [account_id,id]
  legs SUBSET of parent PRIMARY? YES
tf_saved_star_gifts_from_id
  columns at runtime   : [account_id,id,from_id_type,from_id_id]
  has same-named 'from_id'? : NO
  legs used            : [account_id,id]
  legs SUBSET of parent PRIMARY? YES
```

Neither hazard-named child has a same-named column at all — `from_id` is stored decomposed as `from_id_type` + `from_id_id` — so a name-based leg had nowhere to land and would have failed at `ALTER TABLE` rather than silently binding the wrong pair. The adjacent shape that *can* bite is asserted too: `msg_id`/`saved_id` exist as payload columns and are correctly not used as legs.

**Anti-rot delta** — **0** for both `→ tf_saved_star_gifts` and `→ tf_saved_star_gifts_gift`. Repo-wide only 6 relations remain red, all `tf_dialog_filters_*` (a sibling lane mid-flight; `000870` is untracked). Not mine.

**Relation count vs 16 — it IS 16**, measured two independent ways that agree:
- `MirrorRelationPlan` family-filtered, as the migration derives: **16** (15 under `tf_saved_star_gifts`, 1 — `gift_num` — under `…_gift`)
- Independent longest-prefix derivation not consulting `MirrorRelationPlan` at all: **16**. AGREE: YES.

No primary key widened or narrowed. The one table where that temptation exists is `tf_saved_star_gifts_collection_id`, PK `(account_id,id,position)` — it resolves to `(account_id,id)` with `position` retained in its own key; `REFUSED` is empty because no relation needed an exception.

**`git status --short`** — my two artifacts are the only ones I own, both still untracked (`??`), byte-unchanged: I edited nothing this run. Everything else in the tree is sibling-lane residue.

**One flag for you, not mine to touch:** `src/Teleframe/Ingest/UpdateIngestor.php:266` `migrationPaths()` currently carries an **unrestored** marker — `// BITE-PROBE (temporary, restored immediately after): re-introduce the D-018 defect — carry the anchors unconditionally`. It returns `array_merge([$dial], entityMigrationPaths(), $offDial)`, so the two entity anchors are listed twice. On sqlite that is absorbed by `CREATE TABLE IF NOT EXISTS`, which is why it is invisible here — and it would fire on a real MySQL lane with `1050 Table already exists`. Someone left a probe armed in a file every lane reads. It needs restoring to `array_merge([$dial], $offDial)`.
