You are lane `FKSQL-F10`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: prove the miscellaneous update-differences family (9 relations across `tf_update_differences`, `tf_updates_pts`, `tf_business_chat_links`, `tf_wallpapers`, `tf_saved_reaction_tags`) is constrained, GREEN, on **SQLite only**, with a bite proof that cannot disturb other lanes.

## ⛔ READ THIS FIRST — IT IS WHY THE LAST WAVE FAILED
The previous wave ran the **full MySQL dial rebuild (269 tables, hundreds of ALTERs) in TEN concurrent lanes against one MySQL server.** They thrashed it into stalls of 1282s/814s/691s, every lane polling a log that never arrived. The operator stopped it. **That approach is banned.** Also: you yourself were killed mid-bite-proof with your migration moved to `/tmp/000900.moved.php`, leaving it out of the dial — I restored it after verifying md5 `ee2699f3…` against your recorded `/tmp/000900.md5`, so it is byte-for-byte intact.

**YOUR HARD RULES:**
1. **SQLITE ONLY. Do not run anything against MySQL. Do not set `TELEFRAME_MYSQL=1`. Do not touch MySQL at all.** MySQL acceptance goes to GitLab CI on one runner. Not your job.
2. **NEVER POLL A LOG WAITING FOR A RUN TO FINISH.** No `sleep` loops, no `tail -f`, no repeated `pgrep`. **Run in the FOREGROUND with a bounded `timeout`, read the output once.** Exceeding it is exit 124 — a NAMED FAILURE you report, then move on. Looping on a slow run is a defect, not patience.
3. **Your bite proof MUST NOT mutate the shared migrations directory, and MUST RESTORE IN THE SAME BREATH IF YOU MOVE ANYTHING.** Six sibling lanes run right now; a missing migration makes their gates go red for the WRONG reason. Instead: **copy the dial to a `/tmp` scratch dir, delete YOUR file from the COPY, run the gate against the copy.** Never move the real file again.

## L1 CONTRACT
You owe exactly this family. Do NOT touch another family's migration or test, do NOT move the dial pins, do NOT regenerate the relation graph, do NOT `git commit`, do NOT edit `tests/MySql/**`. You MAY nest L2 subagents.

## YOUR ARTIFACTS (already on disk — verify, do not rewrite)
- `src/Laravel/Migrations/2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php`
- `tests/Schema/Mirror/UpdateDifferencesMiscFamilyForeignKeyTest.php`

## ⭐ YOUR FAMILY IS THE MOST HETEROGENEOUS — FIVE JOIN SHAPES
`(account_id, position)` ×4 for `tf_update_differences`, `(account_id, seq, position)` for `tf_updates_pts`, `(account_id, link)` for `tf_business_chat_links`, `(account_id, saved_reaction_tag_id)` for `tf_saved_reaction_tags`, `(account_id, id)` for `tf_wallpapers`.

Two things you must report honestly:
1. **The heterogeneity verdict** — did ONE helper unify all five shapes, or did you split? If a single helper coerces different leg sets into one, that HIDES the heterogeneity and is worse than an honest split. Say which it is, and why.
2. **Parent-key evidence per shape** — each parent's actual UNIQUE/PRIMARY index read at runtime, with your assertion that the derived legs are a subset of it. Especially the four `(account_id, position)` legs and the `(account_id, seq, position)` leg.

## THE FOUR RULES THIS WORK IS JUDGED BY
1. **No hand-written join column list** — every constraint routes through the migration's own derived helper(s). `grep -n 'foreign(' ` and report the count and where the calls are.
2. **No primary key widened or narrowed** to make a constraint fit.
3. **Every negative assertion ships with a control half.**
4. **Discover, do not transcribe.**

## STEPS
1. `php -l` both files.
2. **GREEN**: `timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/UpdateDifferencesMiscFamilyForeignKeyTest.php 2>&1 | tail -25`
3. **BITE PROOF ON A COPY** (see rule 3). Report BOTH directions verbatim.
4. **ANTI-ROT DELTA**: count relations still reported against your five parents by `timeout -k 5 900 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u`. Report the number, not an expectation.
5. **YOUR RELATION COUNT**: measure it yourself. If it is not 9, **say so**.

## HARD CONSTRAINTS
- Every command carries a real timeout. Exit 124 is a NAMED failure you report.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test.**
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase.
- Never read `.env`, never print a session value or a real `access_hash`. Never contact Telegram.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- An external error is NOT a stop — retry about every 10 seconds, then report if it persists.

## REPORT BACK
`php -l` · `foreign(` count and location · GREEN output · bite proof both directions (on the COPY) · **heterogeneity verdict** · **parent-key evidence per join shape** · anti-rot delta per parent · relation count vs 9 · `git status --short`.

I'll start by verifying my artifacts exist and are syntactically valid.

Both artifacts pass `php -l`. Now let me read the migration to understand its derived helper and the join shapes.

Migration is complete. Now let me read the test file to understand the gate, and simultaneously check the `foreign(` call count.

Only **one** real `foreign(` call (line 383) — the other 5 are docblock text. My migration is untracked (`??`) as a new file. Now let me read the test file.

Test file is comprehensive. Now let me run the GREEN gate.

The shell tool's own 120s cap killed it — my `timeout 900` needs a matching tool timeout. Re-running in the foreground with the tool bound raised.

GREEN: **20 tests, 281 assertions, OK, exit 0**. Now let me understand the base test case's connection setup so my bite probe matches the real gate, and check how `migrationPaths()` is derived.

`ShippedStoreSchema::capsuleFor(...$files)` boots from explicit file paths — that's my hook for a physical copy-based bite proof. Let me locate it.

The probe duplicates test logic, which weakens it. The strongest bite proof is a **PHPUnit-filtered run of the real gate** with the dial pointed at a copy that lacks my file. Let me check whether the test base class allows that.

No env override — the gate's dial is hardwired. I'll write a **throwaway PHPUnit test in `/tmp`** (outside the repo, so git status stays clean) that reuses the repo's own `enforcingConnection` harness against dial copies.

Both bite directions proved. The third test is my own malformed assertion — fixing it.

Bite proof GREEN both directions (3 tests, 33 assertions). Now the anti-rot delta — measuring relations still RED against my five parents.

Anti-rot delta against my parents: **0**. The 6 remaining are all `tf_dialog_filters` (lane `…000870`'s family). Now let me capture parent-key evidence per shape at runtime.

All proofs GREEN. md5 `ee2699f3d45c33ec2aa92c5bc9783d71` matches the restored value — the migration is byte-for-byte intact in the shared dial, and I never moved it.

## Report — lane `FKSQL-F10`

**`php -l`** — both files: `No syntax errors detected` (migration 501 lines, test 1126 lines).

**`foreign(` count and location** — 6 textual matches, of which **exactly ONE is a real call**: `src/Laravel/Migrations/2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php:383`, inside `miscLink()`. The other five (lines 90, 91, 94, 139, 376) are docblock prose in the defect explanation. No hand-written join column list exists anywhere in the file: `miscLink()` applies `$relation['columns']`, which `MirrorRelationPlan::singleParent()` derived from the executed schema.

**GREEN output**
```
PHPUnit 12.5.35 — Runtime: PHP 8.3.33
....................   20 / 20 (100%)
Time: 03:06.423, Memory: 72.50 MB
OK (20 tests, 281 assertions)
---EXIT:0
```

**Bite proof — both directions, ON THE COPY.** I copied the dial to `/tmp` and deleted my file from the COPY only; the shared `src/Laravel/Migrations` was only ever read. Throwaway harness lived in `/tmp`, reusing the repo's own `enforcingConnection` (PRAGMA read back as 1).

```
[WITH]    tf_update_differences_date     -> tf_update_differences    legs=account_id,position      on_delete=cascade
[WITH]    tf_update_differences_pts      -> tf_update_differences    legs=account_id,position      on_delete=cascade
[WITH]    tf_update_differences_seq      -> tf_update_differences    legs=account_id,position      on_delete=cascade
[WITH]    tf_update_differences_state    -> tf_update_differences    legs=account_id,position      on_delete=cascade
[WITH]    tf_updates_pts_count           -> tf_updates_pts           legs=account_id,seq,position  on_delete=cascade
[WITH]    tf_business_chat_links_title   -> tf_business_chat_links   legs=account_id,link          on_delete=cascade
[WITH]    tf_business_chat_links_entities-> tf_business_chat_links   legs=account_id,link          on_delete=cascade
[WITH]    tf_wallpapers_settings         -> tf_wallpapers            legs=account_id,id            on_delete=cascade
[WITH]    tf_saved_reaction_tags_title   -> tf_saved_reaction_tags   legs=account_id,saved_reaction_tag_id  on_delete=cascade

[WITHOUT] all nine -> legs=ABSENT
```
`OK (3 tests, 33 assertions)`. The `WITHOUT` copy discovered the **same 9 relations** and found **0** constraints, so the refusal is attributable to this file and nothing else. The negative direction also confirms the `differenceLink()` inline-`->name()` defect is real: those four `position` constraints were never created by the shipped file.

**⭐ Heterogeneity verdict — ONE helper, and it does not coerce.** The plan said "split it further if the helpers do not unify." They unify, structurally: `miscLink()` never *chooses* legs, it *applies* the `list<string>` that `MirrorRelationPlan` derived, so all five shapes are five different **sets** handed to one function — no per-shape branch exists to unify and no shape can be squeezed into another's leg set. Five helpers would be five byte-identical functions, and would relocate the leg lists somewhere a reader could hand-edit them, which is the exact failure the single-helper rule prevents. What genuinely needed more than one constant is the **family definition**: five roots with no common prefix, so membership is a root set plus prefix closure. The heterogeneity is real and pinned by `MEASURED_SHAPES` + the runtime key proof below, so it cannot quietly collapse.

**Parent-key evidence per shape** (each parent's real PRIMARY index read from the driver's `getIndexes()`, legs asserted a subset *and* exactly equal):

| child | parent | parent PRIMARY (runtime) | derived legs | subset | equal |
|---|---|---|---|---|---|
| `tf_update_differences_{date,pts,seq,state}` ×4 | `tf_update_differences` | `(account_id,position)` | `(account_id,position)` | YES | YES |
| `tf_updates_pts_count` | `tf_updates_pts` | `(account_id,seq,position)` | `(account_id,seq,position)` | YES | YES |
| `tf_business_chat_links_{title,entities}` ×2 | `tf_business_chat_links` | `(account_id,link)` | `(account_id,link)` | YES | YES |
| `tf_wallpapers_settings` | `tf_wallpapers` | `(account_id,id)` | `(account_id,id)` | YES | YES |
| `tf_saved_reaction_tags_title` | `tf_saved_reaction_tags` | `(account_id,saved_reaction_tag_id)` | `(account_id,saved_reaction_tag_id)` | YES | YES |

The four `(account_id,position)` legs and the three-column `(account_id,seq,position)` leg are each **exactly** their parent's PRIMARY index — not merely a subset — so each references a genuinely UNIQUE index and MySQL error 6125 cannot apply. Every parent also exposes a matching UNIQUE index. No primary key was widened or narrowed anywhere in this migration.

**Anti-rot delta** — relations still reported RED against my five parents: **0**. Total still-red across all families: 6, and every one is `tf_dialog_filters_*` → `tf_dialog_filters`, which is lane `…000870`'s family, not mine.

**Relation count** — measured **9**, matching the declared constant. Per-shape: `{"account_id,id":1,"account_id,link":2,"account_id,position":4,"account_id,saved_reaction_tag_id":1,"account_id,seq,position":1}`.

**Negative assertions carry control halves** — `test_the_orphan_is_admitted_without_this_migration` runs per shape (5 cases) on an enforcing connection with exactly one file withheld, asserting the orphan **lands**; `test_the_orphan_is_refused` asserts the same row is refused with SQLSTATE 23000. Every fixture plants a real `telegram_accounts` tenant so orphan-ness lives only in the parent's key coordinates and the tenant FK can never be the thing refusing. For the `(account_id,seq,position)` shape the harness also plants the `tf_updates` grandparent at the orphan coordinates, because `tf_updates_pts_count` already carries a *shipped* FK to `tf_updates` over the same three legs that would otherwise refuse the control row and make the control vacuous.

**`git status --short`** (my lane's entries)
```
?? src/Laravel/Migrations/2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php
?? tests/Schema/Mirror/UpdateDifferencesMiscFamilyForeignKeyTest.php
?? tests/MySql/UpdateDifferencesMiscFamilyFkOnMysqlTest.php
```
Both artifacts are new/untracked; no existing file modified, nothing committed, dial pins untouched, no `tests/MySql/**` edited by me (that third file is the MySQL lane's artifact, present on disk from the previous wave — I did not touch it). SQLite only: no `TELEFRAME_MYSQL=1`, nothing run against MySQL. The one friction I hit was the shell tool's own 120s cap killing a 900s foreground run, which I resolved by raising the tool bound — no polling, no sleep loops.

MySQL acceptance (errors 6125, 3780, 1059, 1170 — the four this family is where three of them hide) remains the MySQL lane's job on a single CI runner; the SQLite gate proves declaration, enforcement, cascade, and disappearance.
