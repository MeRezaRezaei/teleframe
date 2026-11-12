You are lane `FKSQL-F6`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: prove the `tf_channel_participants` + `tf_channel_updates` family (9 relations) is constrained, GREEN, on **SQLite only**, with a bite proof that cannot disturb other lanes.

## ⛔ READ THIS FIRST — IT IS WHY THE LAST WAVE FAILED
The previous wave ran the **full MySQL dial rebuild (269 tables, hundreds of ALTERs) in TEN concurrent lanes against one MySQL server.** They thrashed it into stalls of 1282s/814s/691s, every lane polling a log that never arrived. The operator stopped it. **That approach is banned.**

**YOUR HARD RULES:**
1. **SQLITE ONLY. Do not run anything against MySQL. Do not set `TELEFRAME_MYSQL=1`. Do not touch MySQL at all.** MySQL acceptance goes to GitLab CI on one runner. Not your job.
2. **NEVER POLL A LOG WAITING FOR A RUN TO FINISH.** No `sleep` loops, no `tail -f`, no repeated `pgrep`. **Run in the FOREGROUND with a bounded `timeout`, read the output once.** Exceeding it is exit 124 — a NAMED FAILURE you report, then move on. Looping on a slow run is a defect, not patience.
3. **Your bite proof MUST NOT mutate the shared migrations directory.** Six sibling lanes run right now. Instead: **copy the dial to a `/tmp` scratch dir, delete YOUR file from the COPY, run the gate against the copy.**

## L1 CONTRACT
You owe exactly this family. Do NOT touch another family's migration or test, do NOT move the dial pins, do NOT regenerate the relation graph, do NOT `git commit`, do NOT edit `tests/MySql/**`. You MAY nest L2 subagents.

## YOUR ARTIFACTS (already on disk — verify, do not rewrite)
- `src/Laravel/Migrations/2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php`
- `tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php`

## THE JOIN SHAPES IN YOUR FAMILY — TWO OF THEM
`(account_id, channel_id, user_id)` for the `tf_channel_participants` legs, and `(account_id, channel_id, position)` for the `tf_channel_updates` legs. The leg derivation fix (`MirrorRelationPlanPrefersParentPositionTest`) has landed and is green, but **verify the derivation yourself**: confirm each parent's actual UNIQUE index really covers that exact column set, read at runtime. Read the parent tables' definitions — do not assume.

## THE FOUR RULES THIS WORK IS JUDGED BY
1. **No hand-written join column list** — every constraint routes through the migration's own derived helper. `grep -n 'foreign(' ` and report the count and where the calls are.
2. **No primary key widened or narrowed** to make a constraint fit.
3. **Every negative assertion ships with a control half.**
4. **Discover, do not transcribe.**

## STEPS
1. `php -l` both files.
2. **GREEN**: `timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php 2>&1 | tail -25`
3. **BITE PROOF ON A COPY** (see rule 3). Report BOTH directions verbatim.
4. **ANTI-ROT DELTA**: count relations still reported against `tf_channel_participants` and `tf_channel_updates` by `timeout -k 5 900 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u`. Report the number, not an expectation.
5. **YOUR RELATION COUNT**: measure it yourself. If it is not 9, **say so**.

## HARD CONSTRAINTS
- Every command carries a real timeout. Exit 124 is a NAMED failure you report.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test.**
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase.
- Never read `.env`, never print a session value or a real `access_hash`. Never contact Telegram.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- An external error is NOT a stop — retry about every 10 seconds, then report if it persists.

## REPORT BACK
`php -l` · `foreign(` count and location · GREEN output · bite proof both directions · **parent-key evidence for BOTH join shapes, read at runtime** · anti-rot delta · relation count vs 9 · `git status --short`.

I'll start by verifying my artifacts exist and are syntactically valid.

Registering per the gate, then linting.

Both lint clean. Now the GREEN run (foreground, bounded).

GREEN: 10 tests, 122 assertions. Now the `foreign(` audit and parent-key evidence.

One `foreign(` call site, zero `addForeignKey`. Now runtime parent-key evidence — I need the test's bootstrap to read the executed schema myself.

Now I'll write an independent runtime probe (in `/tmp`, not the repo) to read both parents' actual UNIQUE indexes from the built SQLite schema.

Parents' keys confirmed at runtime. But my children loop printed nothing — I must check whether `getTableListing()` returns prefixed names, not assume.

Names are schema-qualified `main.*` — that's why my first children loop printed nothing. Correcting the probe.

Both legs == parent PK exactly, 9 family FKs live. Now the bite proof on a `/tmp` copy.

Bite proof: copy the dial to `/tmp`, delete my file from the **copy** only.

Now the bite proof itself — a real orphan row on each shape, both directions, against the copy.

Scope bug in my probe — `$COPY` not declared global.

I guessed fixture columns — wrong. Reading the actual fixtures the suite uses instead of guessing.

Now fixing my probe's fixtures to the real column sets, read from the schema.

My probe used `_pts` (no `peer_type`); the suite's witness for that shape is `_dialog`. Fixing.

Both directions clean. Now the anti-rot delta.

Zero of mine. Let me see the 6 that remain and the gate's own summary.

My 9 are landed; the 6 remaining are `tf_dialog_filters` (lane FKSQL-F5, migration `000870`). Now I'll measure my own relation count independently rather than trusting the test's constant.

Measured 9, matching the brief. Now verifying rule 3 (control halves) and the leg-derivation fix actually landed.

Now confirming I disturbed no sibling lane: shared tree untouched by me, only `/tmp` scratch used.

Lane FKSQL-F6 complete. Report:

**`php -l`** — both files clean, exit 0.

**`foreign(` count and location** — `grep -c` = 3 raw hits, but **one is code**: line 323, the single call inside `channelFamilyLink()`. The other two are prose (line 109 docblock, line 379 comment). `addForeignKey` count = **0**. No transcribed leg list anywhere in the file.

**GREEN** — `OK (10 tests, 122 assertions)`, exit 0, 1:51.

**Bite proof, both directions** (on a `/tmp` copy; shared dial untouched, still 52 files):

| | A: migration deleted from copy | B: migration present |
|---|---|---|
| family FKs | 0 | 2 |
| orphan on `(account_id,channel_id,user_id)` | **LANDED** count=1 | **REFUSED** SQLSTATE=23000 `19 FOREIGN KEY constraint failed` |
| orphan on `(account_id,channel_id,position)` | **LANDED** count=1 | **REFUSED** SQLSTATE=23000 `19 FOREIGN KEY constraint failed` |
| control (parent planted first) | LANDED | LANDED |
| cascade on parent delete | **NOT CASCADED** | **CASCADED** (1→0) |

**Parent-key evidence, read at runtime** from `PRAGMA index_list`/`getIndexes` on the built schema (not the docblock):
- `tf_channel_participants` — sole index `sqlite_autoindex_…_1`, unique=1, origin=pk, cols `[account_id,channel_id,user_id]` — **exactly** the participants join shape.
- `tf_channel_updates` — sole index, unique=1, origin=pk, cols `[account_id,channel_id,position]` — **exactly** the updates join shape.
- All 9 legs are `PRAGMA foreign_key_list` legs equal to the parent PK, `on_delete=CASCADE`. Each child's own PK is **identical** to its legs (9/9, drift 0) — no key was widened or narrowed. Leg-derivation fix confirmed green separately: `MirrorRelationPlanPrefersParentPositionTest` OK (4 tests, 29 assertions).

**Anti-rot delta** — gate reports **6** relations RED total, **0** against `tf_channel_participants` or `tf_channel_updates`. The 6 are all `tf_dialog_filters_*` → `tf_dialog_filters`, i.e. lane FKSQL-F5's family (migration `000870`, still on disk). Gate exit 1 is theirs, not mine.

**Relation count** — measured myself: **9** (6 participants + 3 updates), matching the brief. Family is 11 tables / 207 single-parent relations dial-wide.

**`git status --short`** (mine only) — `M docs/agent-registry.md` (registration + completion rows); both artifacts still untracked-new. I did not commit, add -A, stash, or touch any sibling lane's migration or test, nor `tests/MySql/**`.

Two notes worth flagging to you: SQLite cannot raise MySQL's 1452/3780/6125/1059/1170, so this lane proves declaration, bite, cascade and identifier budget only — the MySQL acceptance stays with CI on one runner. And my first probe printed an empty children list because `getTableListing()` returns schema-qualified `main.*` names; the corrected probe is the one whose output is quoted above.
