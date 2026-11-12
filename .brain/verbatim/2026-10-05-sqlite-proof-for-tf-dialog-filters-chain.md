You are lane `FKSQL-F7`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: prove the `tf_dialog_filters` + `tf_dialog_filters_title` family (7 relations, a TWO-LEVEL chain) is constrained, GREEN, on **SQLite only**, with a bite proof that cannot disturb other lanes.

## ⛔ READ THIS FIRST — IT IS WHY THE LAST WAVE FAILED
The previous wave ran the **full MySQL dial rebuild (269 tables, hundreds of ALTERs) in TEN concurrent lanes against one MySQL server.** They thrashed it into stalls of 1282s/814s/691s, every lane polling a log that never arrived. The operator stopped it. **That approach is banned.**

**YOUR HARD RULES:**
1. **SQLITE ONLY. Do not run anything against MySQL. Do not set `TELEFRAME_MYSQL=1`. Do not touch MySQL at all.** MySQL acceptance goes to GitLab CI on one runner. Not your job.
2. **NEVER POLL A LOG WAITING FOR A RUN TO FINISH.** No `sleep` loops, no `tail -f`, no repeated `pgrep`. **Run in the FOREGROUND with a bounded `timeout`, read the output once.** Exceeding it is exit 124 — a NAMED FAILURE you report, then move on. Looping on a slow run is a defect, not patience.
3. **Your bite proof MUST NOT mutate the shared migrations directory.** Six sibling lanes run right now. Instead: **copy the dial to a `/tmp` scratch dir, delete YOUR file from the COPY, run the gate against the copy.**

## L1 CONTRACT
You owe exactly this family. Do NOT touch another family's migration or test, do NOT move the dial pins, do NOT regenerate the relation graph, do NOT `git commit`, do NOT edit `tests/MySql/**`. You MAY nest L2 subagents.

## YOUR ARTIFACTS (already on disk — verify, do not rewrite)
- `src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php`
- `tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php`

## ⭐ YOUR FAMILY IS A TWO-LEVEL CHAIN — PROVE BOTH DEPTHS INDEPENDENTLY
1. `tf_dialog_filters_title(account_id, id) → tf_dialog_filters` — the child leg.
2. `tf_dialog_filters_title_entities(account_id, id) → tf_dialog_filters_title` — the **grandchild** leg, whose parent is the child from (1).

Report these two depths **separately**. One combined green hides which depth is actually proven. Confirm `tf_dialog_filters_title`'s actual key covers the grandchild's legs, read at runtime — do not assume `(account_id, id)` is its key.

## THE FOUR RULES THIS WORK IS JUDGED BY
1. **No hand-written join column list** — every constraint routes through the migration's own derived helper. `grep -n 'foreign(' ` and report the count and where the calls are.
2. **No primary key widened or narrowed** to make a constraint fit.
3. **Every negative assertion ships with a control half.**
4. **Discover, do not transcribe.**

## STEPS
1. `php -l` both files.
2. **GREEN**: `timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php 2>&1 | tail -25`
3. **BITE PROOF ON A COPY** (see rule 3). Report BOTH directions verbatim.
4. **ANTI-ROT DELTA**: count relations still reported against `tf_dialog_filters` and `tf_dialog_filters_title` by `timeout -k 5 900 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u`. Report the number, not an expectation.
5. **YOUR RELATION COUNT**: measure it yourself. If it is not 7, **say so**.

## HARD CONSTRAINTS
- Every command carries a real timeout. Exit 124 is a NAMED failure you report.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test.**
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase.
- Never read `.env`, never print a session value or a real `access_hash`. Never contact Telegram.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- An external error is NOT a stop — retry about every 10 seconds, then report if it persists.

## REPORT BACK
`php -l` · `foreign(` count and location · GREEN output · bite proof both directions · **two-depth evidence reported separately** · anti-rot delta · relation count vs 7 · `git status --short`.

I'll start by verifying my artifacts on disk.

Registered, both files lint clean. Now inspecting the migration's constraint routing.

Exactly one `foreign(` call site (line 452) inside one helper, zero regex. Let me read the derivation logic.

Key finding: the migration has a **non-empty `REFUSED` list** — 6 depth-1 legs refused for MySQL ERROR 3780. Running the decisive proof now.

GREEN confirmed. Now the two-depth evidence and the counts — reading the tests that prove each depth separately.

Now the runtime-key proof, the measured counts, and the anti-rot delta.

Anti-rot delta = **6** (exactly my REFUSED set; the grandchild is absent because it IS constrained). Now the harness, to drive the bite proof on a scratch copy.

The test has its own withhold arm. Let me read the orphan bite tests and the dial source.

Found something important. Let me verify it and locate the connection helpers.

Now I have what I need. Let me read the enforcement helper and the orphan-row builder for the scratch-copy bite proof.

Now building the scratch-copy bite probe in /tmp (shared dial untouched).

Bite proof holds both directions. The `(none)` leg line is a real finding — SQLite doesn't record FK names. Let me get the runtime-read key evidence directly.

All measured. Final integrity check — shared dial untouched.

## FKSQL-F7 — L1 report

**1. `php -l`** — both clean, exit 0 (migration 635 lines, test 1181 lines).

**2. `foreign(` — 2 textual hits, 1 actual call site**
- `…:58` — docblock sentence (`grep -n 'foreign('` finds exactly one call)
- `…:452` — **the only call**, inside the single helper `filterLink()` (`…:450`), fed `$relation['columns']` — never a literal leg list. One helper, two parents, by design.
- Zero regex in the file (`preg_`/`->match(`/explode: none).

**3. GREEN** — `OK (12 tests, 237 assertions)`, 02:58, exit 0.

**4. Bite proof — scratch copy only, shared dial never written**
```
scratch dial: 52 files at /tmp/fkdf-f7/dial

--- DIRECTION A: WITHOUT 2026_10_04_000870_... (deleted from the /tmp COPY) ---
  migration present : NO
  orphan row        : ADMITTED (no constraint bit)
  detail            : rows in tf_dialog_filters_title_entities = 1

--- DIRECTION B: WITH 2026_10_04_000870_... (in the /tmp COPY) ---
  migration present : YES
  orphan row        : REFUSED (constraint bit)
  detail            : Illuminate\Database\QueryException: SQLSTATE[23000]: Integrity
                     constraint violation: 19 FOREIGN KEY constraint failed
```
Same row, real tenant, real root filter planted in both — so only the depth-2 leg can differ. Enforcement verified on (PRAGMA read back 0→1).

**5. Two depths, reported separately — the premise does not hold**

- **Depth 1 — `tf_dialog_filters_title` → `tf_dialog_filters`: NOT CONSTRAINED.** Runtime FK listing: it carries exactly **one** FK, `(account_id) → telegram_accounts`, and **none** to `tf_dialog_filters`.
- **Depth 2 — `tf_dialog_filters_title_entities` → `tf_dialog_filters_title`: CONSTRAINED, and it bites.** Runtime: `(account_id, id) → tf_dialog_filters_title on_delete=CASCADE`.
- **Grandparent key read at runtime, not assumed:** `tf_dialog_filters_title` PRIMARY KEY = **`(account_id, id)`** (off `PRAGMA table_info`), which exactly equals the grandchild's leg — confirmed at runtime, not transcribed.

The test asserts this inversion in the open rather than hiding it (`…:682-690`: *"the chain is enforced only at its DEEPER hop… must not be reported as one"*), and `test_the_depth_1_orphan_lands_because_the_depth_1_leg_is_refused` ships the depth-1 landing with a fabricated-tenant control proving the connection really enforces. Cause: `REFUSED` (6 entries) — MySQL ERROR 3780, `tf_dialog_filters.id` is `integer` while the children's `id` is `bigInteger`.

**6. Anti-rot delta — 6**, exactly the refused set; the grandchild is absent because it *is* constrained:
```
tf_dialog_filters_color(account_id,id)        → tf_dialog_filters
tf_dialog_filters_emoticon(account_id,id)      → tf_dialog_filters
tf_dialog_filters_exclude_peers(account_id,id) → tf_dialog_filters
tf_dialog_filters_include_peers(account_id,id) → tf_dialog_filters
tf_dialog_filters_pinned_peers(account_id,id)  → tf_dialog_filters
tf_dialog_filters_title(account_id,id)         → tf_dialog_filters
```

**7. Relation count — 7, measured by me.** Prefix-derived family inventory off the engine: 8 tables − `tf_dialog_filters` root = **7**. Matches `MEASURED_RELATIONS=7`; 6 refused, 1 constrained.

**8. `git status --short`** (mine) — `?? …000870_add_tf_dialog_filters_family_foreign_keys.php`, `?? …/TfDialogFiltersFamilyForeignKeyTest.php` (both untouched, mtimes 12:10/12:24 predate my 13:07 start), ` M docs/agent-registry.md` (my one registration line). 62 dirty paths total, none of them mine beyond those. No commit, no stash, no MySQL, no `.env`, no `TELEFRAME_MYSQL`.

---

### ⛔ Two findings for you, L0 — neither is my file, so I did not touch either

1. **Live, un-restored temporary bite-probe in `src/Teleframe/Ingest/UpdateIngestor.php:279-282`** — uncommitted, and its own comment says *"temporary, restored immediately after"*. It was **not** restored:
   ```php
   // BITE-PROBE (temporary, restored immediately after):
   return array_merge([$dial], self::entityMigrationPaths(), $offDial);
   ```
   HEAD is the *defective* `array_merge([$dir], entityMigrationPaths())`; the working tree carries the D-018 dedup fix (`$offDial`) **and** this probe that re-introduces the duplicate-anchor defect. Every consumer that iterates the list itself (`MySqlTestCase::migratedMysqlConnection()`, `tests/Backfill/*`, `tests/Concerns/RunsMysqlMigrations`) gets `2026_09_14_200030`/`200031` twice → MySQL `1050 Table already exists`. My own gate is immune (its `migrations()` dedupes by `realpath`), which is why my lane is green and would not have caught it. **This is exactly what will break the MySQL acceptance lane.** Fix belongs to whichever lane owns UpdateIngestor.

2. **The refusal is a MySQL-only reason applied on every driver.** ERROR 3780 is a MySQL type-compatibility error; SQLite's type affinity is dynamic and would accept the depth-1 leg. Because `REFUSED` is an unconditional static filter (`…:566`), the SQLite tree ships with the depth-1 hole open — proven above, verbatim. My decision, recorded: **gate the refusal on the connection driver** so SQLite gets the constraint it can actually take, while MySQL keeps 3780. I did not implement it — it changes what "constrained" means for this family and is your call, not an L1 scope call.

Also worth knowing: **SQLite records no FK names** (`name=NULL` for every constraint), which is why my first probe printed `depth-2 leg: (none)` in direction B despite the constraint existing and biting. `down()` already refuses on unnamed drivers (`…:407-419`) rather than guessing, so this is defended, not a defect.
