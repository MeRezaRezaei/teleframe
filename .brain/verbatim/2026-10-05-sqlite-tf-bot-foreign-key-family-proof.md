You are lane `FKSQL-F5`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: prove the `tf_bot_*` family (19 relations across `tf_bot_infos`, `tf_bot_infos_description`, `tf_bot_inline_results`, `tf_bot_apps`, `tf_attach_menu_bots`) is constrained, GREEN, on **SQLite only**, with a bite proof that cannot disturb other lanes.

## ⛔ READ THIS FIRST — IT IS WHY THE LAST WAVE FAILED
The previous wave ran the **full MySQL dial rebuild (269 tables, hundreds of ALTERs) in TEN concurrent lanes against one MySQL server.** They thrashed it into stalls of 1282s/814s/691s, and every lane sat polling a log that never arrived. The operator stopped it. **That approach is banned.**

**YOUR HARD RULES:**
1. **SQLITE ONLY. Do not run anything against MySQL. Do not set `TELEFRAME_MYSQL=1`. Do not touch MySQL at all.** MySQL acceptance is going to GitLab CI on one runner. Not your job.
2. **NEVER POLL A LOG WAITING FOR A RUN TO FINISH.** No `sleep` loops, no `tail -f`, no repeated `pgrep` waiting. **Run in the FOREGROUND with a bounded `timeout`, read the output once.** Exceeding the timeout is exit 124 — a NAMED FAILURE you report, then move on. Looping on a slow run is a defect, not patience.
3. **Your bite proof MUST NOT mutate the shared migrations directory.** Six sibling lanes run right now; moving your file out makes their gates go red for the WRONG reason. Instead: **copy the dial to a `/tmp` scratch dir, delete YOUR file from the COPY, run the gate against the copy.**

## L1 CONTRACT
You owe exactly this family. Do NOT touch another family's migration or test, do NOT move the dial pins, do NOT regenerate the relation graph, do NOT `git commit`, do NOT edit `tests/MySql/**`. You MAY nest L2 subagents.

## YOUR ARTIFACTS (already on disk — verify, do not rewrite)
- `src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php`
- `tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php`

## ⭐ THE ONE HAZARD SPECIFIC TO YOUR FAMILY — TWO JOIN SHAPES
- `tf_attach_menu_bots_icons(account_id, bot_id) → tf_attach_menu_bots`
- `tf_attach_menu_bots_peer_types(account_id, bot_id) → tf_attach_menu_bots`

These two join on **`bot_id`**, not `id` — a different shape from the rest of the family. **Establish what the parent's ACTUAL key is by reading the schema; do not assume `(account_id, bot_id)` is unique.** If the parent has no UNIQUE index over those columns, the correct action is to **leave those two relations out and record the mechanical reason** — NOT to add a unique index (that would be widening/narrowing a key, which is forbidden). Your verdict on those two is the key open item in your report.

## THE FOUR RULES THIS WORK IS JUDGED BY
1. **No hand-written join column list** — every constraint routes through the migration's own derived helper(s). `grep -n 'foreign(' ` and report the count and where the calls are.
2. **No primary key widened or narrowed** to make a constraint fit.
3. **Every negative assertion ships with a control half.**
4. **Discover, do not transcribe.**

## STEPS
1. `php -l` both files.
2. **GREEN**: `timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php 2>&1 | tail -25`
3. **BITE PROOF ON A COPY** (see rule 3). Report BOTH directions verbatim.
4. **ANTI-ROT DELTA**: count the relations still reported against your five parents by `timeout -k 5 900 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u`. Report the number, not an expectation.
5. **YOUR RELATION COUNT**: measure it yourself. If it is not 19, **say so**.

## HARD CONSTRAINTS
- Every command carries a real timeout. Exit 124 is a NAMED failure you report.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test.**
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase.
- Never read `.env`, never print a session value or a real `access_hash`. Never contact Telegram.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- An external error is NOT a stop — retry about every 10 seconds, then report if it persists.

## REPORT BACK
`php -l` · `foreign(` count and location · GREEN output · bite proof both directions · **your verdict on the two `bot_id` relations, with the parent's actual key as runtime evidence** · anti-rot delta · relation count vs 19 · `git status --short`.

I'll start by orienting myself in the repo and checking the artifacts on disk.

Both artifacts are on disk. Let me lint and read them.

Both lint clean. One real `foreign()` call site (line 313) — line 57 is a doc comment. Let me read the migration's derived helper.

Migration is fully derived — one `foreign()` call in `botFactLink()` reading `$relation['columns']`. The docblock *claims* `tf_attach_menu_bots` has PK `(account_id, bot_id)`; I must measure that myself. First, the GREEN run in the foreground with a bounded timeout.

GREEN: 10 tests, 159 assertions, exit 0. Now the central open item — measuring the parent's **actual** key independently rather than trusting the docblock. Let me see the harness.

There's already a `test_every_bot_id_relation_references_its_parents_own_primary_key`. Let me write my **own independent probe** rather than trusting either. First, the harness API.

Now my own independent probe to measure the parent's real key — not trusting the docblock or the test.

My probe's container wiring is wrong (`db.schema` unbound) — a harness issue in my probe, not the product. Let me read how the test does it.

`capsuleFor()` binds `db.schema` correctly. Let me reuse the repo harness (independent of the test's *assertions*, same boot).

My probe **independently confirms** the docblock: `tf_attach_menu_bots` has a unique index `sqlite_autoindex_tf_attach_menu_bots_1` over `(account_id, bot_id)`, and both hazard children already declare FKs on exactly those legs. Let me confirm it's the *primary* key (not merely a UNIQUE) and measure the relation count myself.

Confirmed at source: `tf_attach_menu_bots` line 123 is `$table->primary(['account_id', 'bot_id'])` — `bot_id` **is** in the parent's PRIMARY KEY. Now let me measure the relation count myself.

Measured **19** relations, all declared, 0 undeclared. Now the bite proof. Let me see the existing bite-proof tests' structure, then run my **own** on a `/tmp` dial copy with my file deleted.

The test already has both halves (PROOF 6 control / PROOF 7 bite). Let me read its fixture helpers so my independent `/tmp`-copy proof mirrors them exactly.

Now my own bite proof on a `/tmp` dial copy. Let me get the placeholder helper and build it.

Now I'll build the bite proof: copy the dial to `/tmp`, delete my file from the copy, and run both directions.

My probe bug — `const` can't be captured via `use ($MINE)`. Fixing.

Usages inside the closures still say `$MINE`. Replacing with the bare constant.

Both ADMITTED — that's my bug, not the product's: I deleted my file from the copy, so Direction B never *had* it. Direction B must use a second copy that still contains it.

Bite proof is now a true differential: **A admitted (count=1), B refused (landed=0, FK, 23000)** — for both join shapes. Now the anti-rot delta.

The gate's remaining 6 are **all** `tf_dialog_filters` — a sibling lane's family (FK6), not mine. Let me confirm the delta against my five parents precisely.

Delta for my family is **0**; the 6 remaining are FK6's `tf_dialog_filters`. Now let me mechanically verify rules 1–3.

Rules 1–2 confirmed mechanically. Let me verify I left the shared migrations directory untouched.

All checks complete. No edit to either artifact — my file's mtime is still `Oct 5 11:56`, unchanged.

## FKSQL-F5 report — `tf_bot_*` family

**`php -l`** — both clean, exit 0:
- `src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php` → `No syntax errors detected`
- `tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php` → `No syntax errors detected`

**`foreign(` count — 2 hits, exactly 1 real call site**
- line 57 — docblock text that *quotes* the grep command itself
- **line 313 — the only call site**, inside `botFactLink()`, reading `$relation['columns']`
- `$table->` appears exactly once in the whole file (line 313). `$blueprint->` once (line 288, `down()`).

**GREEN (foreground, bounded, SQLite only)**
```
PHPUnit 12.5.35 — Runtime: PHP 8.3.33
..........                                                        10 / 10 (100%)
Time: 01:49.744, Memory: 56.50 MB
OK (10 tests, 159 assertions)     exit 0
```

**Bite proof — both directions, on `/tmp` dial copies (shared dir never mutated)**
Two copies: `dial-copy` (51 files, my file deleted) and `dial-with` (52, mine present). Both at `PRAGMA foreign_keys` read back as **1** — so direction A is genuinely *unconstrained*, not merely *unenforced*.
```
DIRECTION A (WITHOUT my migration)
  id-shape     tf_bot_infos_commands       → tf_bot_infos         leg=id     => ADMITTED (row landed, count=1)
  bot_id-shape tf_attach_menu_bots_icons   → tf_attach_menu_bots  leg=bot_id => ADMITTED (row landed, count=1)

DIRECTION B (WITH my migration)
  id-shape     tf_bot_infos_commands       → tf_bot_infos         leg=id     => REFUSED (landed=0, isFK=YES, SQLSTATE23000=YES)
  bot_id-shape tf_attach_menu_bots_icons   → tf_attach_menu_bots  leg=bot_id => REFUSED (landed=0, isFK=YES, SQLSTATE23000=YES)
```

### ⭐ Verdict on the two `bot_id` relations: CONSTRAIN them — `REFUSED` stays empty

I measured the parent's actual key rather than assuming `(account_id, bot_id)` uniqueness. From the engine's own index listing:

```
tf_attach_menu_bots → unique=true cols=(account_id,bot_id) name=sqlite_autoindex_tf_attach_menu_bots_1 => UNIQUE covering (account_id,bot_id): YES
```

and at source, `src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php:123` is `$table->primary(['account_id', 'bot_id'])`. So **`bot_id` is a column of the parent's PRIMARY KEY** — not merely a same-named column. The four other parents are PK `(account_id, id)`.

The engine also shows both hazard children already carrying the intended legs:
```
tf_attach_menu_bots_icons      -> tf_attach_menu_bots   cols=(account_id,bot_id)
tf_attach_menu_bots_peer_types -> tf_attach_menu_bots   cols=(account_id,bot_id)
```

**Action:** constrain. MySQL 8.4 will *not* raise 6125, so the prescribed remedy does not apply and **no key was touched**. Their own PKs are `['account_id','bot_id','position']` — a strict superset of the parent's key, which is exactly why the legs are the parent's `(account_id,bot_id)` and not the child's.

**Anti-rot delta: 0 for my five parents.** The gate exits **1** tree-wide on **6** relations, *all* `→ tf_dialog_filters` — sibling lane FK6's family (`…000870`), not mine. Nothing of mine remains:
```
TOTAL still-unconstrained tree-wide: 6
still reported against MY five parents: COUNT_MINE=0
breakdown by parent: 6 tf_dialog_filters
```
Independent confirmation from my own probe: `DECLARED_ON_PARENT=19, UNDECLARED=0`.

**Relation count: measured 19 — matches.** By parent: `tf_bot_infos` 7, `tf_inline_results` 6, `tf_attach_menu_bots` 2, `tf_bot_apps` 2, `tf_bot_infos_description` 2. Tree-wide plan counts `{singleParent:207, polymorphic:8, unconstrained:0}`; family tables 23.

**Four rules**
1. **No hand-written join list** — zero column literals in the file (`'account_id'`/`'bot_id'`/column arrays: none). All 19 route through `botFactLink()`'s one `$relation['columns']` read, so both shapes pass the same call site.
2. **No key widened or narrowed** — zero `->primary(`/`->unique(`/`->dropPrimary`/`->dropUnique`/`->dropConstrained` in the file.
3. **Negative assertions have control halves** — PROOF 6 (`test_the_orphans_are_admitted_without_this_migration`) pairs with PROOF 7, and self-asserts it withholds *exactly one* file (`assertSame(1, …)`) so the control cannot rot into a no-op.
4. **Discover, not transcribe** — one honest caveat: `FAMILY_NAMESPACES` (`['tf_bot_', 'tf_attach_menu_bots']`) is hand-named. It is namespace-level membership, **not** a join list, and it is gate-guarded rather than review-guarded — `test_every_family_namespace_table_that_has_a_family_parent_is_constrained` re-derives membership by its own ancestry code, so a wrong namespace or a skipped member fails there. No join column, table name, or count is transcribed.

**Constraints honoured** — SQLite only; no MySQL contact, `TELEFRAME_MYSQL` never set; no polling/`sleep`/`tail -f` (every run foreground with a real `timeout`); shared `src/Laravel/Migrations` read-only (bite proof used `/tmp` copies); no `git add`/`commit`/`stash`; no `tests/MySql/**` edits; no `.env` or session values read; probes live in `/tmp`, not the repo. Two probe bugs were mine and are fixed: an unbound `db.schema` (fixed by reusing `ShippedStoreSchema::capsuleFor`) and a `const` captured as a variable in a closure.

**`git status --short`** — identical in shape to the baseline I captured before starting; every entry is pre-existing or a sibling lane's (`tests/MySql/*`, `tests/Support/probe_fk9.php`, the other `…0008xx` families). My two artifacts are untracked and byte-unchanged (`7dc573fa…`, `6956b567…`).

**One thing for you to note:** the tree-wide anti-rot gate is red on `tf_dialog_filters` — that is FK6's, and it will clear when FK6 lands. Nothing here is blocking on it.
