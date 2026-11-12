You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE narrow goal. **DO NOT SPAWN ANY SUBAGENTS.** A previous attempt at this exact goal failed silently because its subagent never returned and the parent hung. You must do the work YOURSELF, in this context. This is a small, well-scoped fix.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. **AND KEEP EVERY COMMAND UNDER 100 SECONDS** — the shell tool has a hard 120s ceiling, and when it fires it kills the shell but leaves the phpunit child running FOREVER as an orphan. Two such orphans from this project were found alive 6h48m later, deadlocked in a futex wait, having consumed nothing and holding nothing. Never run a suite here that can exceed ~90s; run narrow paths only. If a run aborts, re-run it narrower rather than raising the limit.

THE DEFECT. `starGiftUnique` (TL) carries a field `availability_issued:int` which has NO column in the shipped DDL. `MirrorFactWriter` catches only FK-violation and NOT-NULL-violation exceptions and RETHROWS everything else, so a `QueryException` escapes `ingest()` and the call blows up. The parent row lands first, so the failure is partial and confusing: some data written, then an exception.

This is reachable from a real account with collectible gifts — via `payments.getSavedStarGifts`, which was just made well-formed, so this path is now live.

THE REAL QUESTION, which is the important part: is this a per-type problem, or is `MirrorFactWriter`'s catch policy wrong in general? A TL payload legitimately carries fields the shipped DDL does not model — that is NORMAL for a mirror, not a data error. So the principled fix is almost certainly at the WRITER's policy: a column the DDL does not have is an unmapped field, which should be skipped (the decomposer already exists to select what fits) or surfaced as a clue, not thrown.

**But beware the opposite failure.** The writer's rethrow is DELIBERATE and correct: a constraint violation means a real bug and must not be swallowed. Do NOT broaden the catch. Find the NARROW, principled line — for example, distinguish "the DDL has no such column" (a modelling gap, skippable) from "the DDL has it and the value violates a constraint" (a real bug, must throw). Read `MirrorFactWriter` first and see whether the SQLSTATE/driver error carries enough information to tell those apart. On SQLite and MySQL and Postgres the error text for an unknown column differs, and you need a distinction that works on all three, because the project runs all three (see the pg-tests CI job). If a clean cross-driver distinction is NOT possible with the information available, say so plainly and propose the narrowest safe alternative — do not fake a distinction that breaks on another driver.

DELIVERABLES:
1. `MirrorFactWriter` (find it under `src/Schema/Mirror/`) — read its catch policy and implement the narrow fix, with a comment explaining WHY the line is drawn there and why the rethrow stays.
2. A test that runs the REAL shipped migrations via `tests/Store/ShippedStoreSchema.php::capsuleFor()` (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today). The test feeds a payload containing a `starGiftUnique` with `availability_issued` set, and asserts (a) the call does NOT throw, (b) the parent row lands, and (c) a genuine constraint violation STILL throws — that second assertion is the one that stops your fix from being a blanket swallow, so do not omit it.
3. Prove the test bites: with the old policy, the payload throws; with the fix, it does not. Paste both.
4. Report whether other TL types carry fields with no DDL column (a quick scan of the scheme against the DDL is fine) — if the same uncaught exception can fire from other types, say how many and name them. Do NOT fix them; report them.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at the top of every PHP file. Every class `final`, one class per file (except abstract bases).
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- Logging is PSR-3 and **logging never swallows** — if you decide to skip an unmapped field, that is a deliberate modelling decision, not a log-and-forget.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**`, `src/Laravel/Migrations/**` (the shipped DDL is the TRUTH — do NOT add an `availability_issued` column to make the exception go away; that is the wrong fix and it is exactly how this became a bug), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`, and `src/Schema/schema/mirror-catalog.json` (you should not need it). `docs/verbatim-goals.md` is append-only and main-agent-owned.
- SHARED WORKTREE: `AGENTS.md` is the operator's, not yours — leave it. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert anything you did not create.

VERIFICATION — narrow only, each under 100s:
  timeout -k 5 90 vendor/bin/phpunit tests/Mirror tests/Schema 2>&1 | tail -20
  timeout -k 5 90 vendor/bin/phpunit tests/Ingest 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -15
Do NOT run the full suite, full `composer verify`, or `TELEFRAME_PG=1` — those belong to GitLab CI and are far too slow for this shell.

REPORT BACK (tight, this exact structure):
1. The current catch policy in `MirrorFactWriter`, quoted, and the exact line you drew and why.
2. Whether a cross-driver distinction (sqlite / mysql / postgres) is possible from the information available, with the evidence — the SQLSTATE codes or error shapes you actually observed, per driver where you could observe them, and where you could not, say so.
3. The test name, and the throws-before / no-throw-after proof pasted verbatim, PLUS the constraint-violation-still-throws assertion.
4. Other TL types with fields that have no DDL column: how many, which ones, and whether each can fire the same uncaught exception.
5. Every file changed, one line each.
6. Both narrow phpunit runs + phpstan, pasted.
7. Anything that contradicts this brief — say so plainly with evidence.
8. Confirmation you edited no migration DDL, nothing under `src/Schema/Generated/**`, no `docs/**`, and staged/committed/pushed nothing.

I'll start by reading the actual code.

Now let me reproduce the actual failure and observe error shapes.

MySQL 8.4 available via sudo. Let me probe its error shapes.

Now I have the evidence. Let me implement.

Now propagate the new key through the callers so the clue is not swallowed.

Now the gate command and backfill surface the new clue channel:

Now the test, against the real shipped migration.

Remove that pointless helper.

Now prove test 2 bites — revert the writer to the old policy temporarily.

The test bites. Restoring the fix.

AGENTS.md was already dirty before I started — not mine, leaving it. Now the mandated verification runs.

Now the TL-scheme vs DDL scan for other unmodelled fields.

A missing *table* would now be silently skipped. That's wrong — guard it.

Let me add a test pinning that missing-table behaviour, then re-verify everything.

Let me match the established pattern rather than force null in tearDown.

Work is complete and verified.

## Report

### 1. The catch policy, and the line I drew

**Before** (`src/Schema/Mirror/MirrorFactWriter.php:43-51`):

```php
} catch (QueryException $e) {
    $message = $e->getMessage();
    if (str_contains($message, 'FOREIGN KEY') || str_contains($message, 'foreign key')) {
        $fkClues[] = "{$table}: FK constraint failed — {$message}";
    } elseif (str_contains($message, 'NOT NULL') || str_contains($message, 'not null')) {
        $fkClues[] = "{$table}: NOT NULL constraint failed (missing required fact data) — {$message}";
    } else {
        throw $e;
    }
}
```

**The line is NOT drawn in the catch — it is drawn before the insert.** The writer now asks the database what columns the table has (`getColumnListing`, one query per table, cached for the run) and drops any row key the DDL does not have, recording it in a new `unmappedClues` channel. That is the whole distinction:

- **DDL has no such column** → modelling gap → field dropped, clue reported, the rest of the row (and the parent row) still land.
- **DDL has it and the value violates it** → real bug → the existing rethrow, untouched.

Why here and not in the catch: see §2. The catch gained exactly **one** narrow arm (`isUnknownColumn()`) as a backstop for connections that cannot be introspected; every other QueryException still rethrows.

### 2. Cross-driver distinction — SQLSTATE alone is **not** sufficient; DDL introspection is

Measured on this machine, all three drivers live (MySQL 8.4 via a throwaway local user, Postgres via unix-socket peer auth, sqlite in-memory):

| driver | unknown column | NOT NULL violation |
|---|---|---|
| **MySQL 8.4** | `SQLSTATE 42S22`, driver `1054`, `Unknown column 'nope' in 'field list'` | `SQLSTATE 23000`, driver `1048`, `Column 'name' cannot be null` |
| **Postgres** | `SQLSTATE 42703`, driver `7`, `column "nope" of relation … does not exist` | `SQLSTATE 23502`, driver `7`, `null value … violates not-null constraint` |
| **SQLite** | `SQLSTATE HY000`, driver `1`, `table t has no column named nope` | `SQLSTATE HY000`, driver `1`, `NOT NULL constraint failed` |

**The honest answer: a catch-based, error-derived distinction works on MySQL and Postgres and does NOT work on SQLite.** SQLite reports `HY000` for *every* error it can raise — I confirmed unknown-column, NOT NULL, and a column-count mismatch all return `HY000`/1 — so on SQLite any SQLSTATE rule is a coin flip and the only remaining signal is message text. A rule that is a text guess on SQLite and a code on the others is exactly the fake distinction the brief warned about.

So the primary path does not infer anything from errors at all: it **asks the DDL**. `getColumnListing` is exact and behaves identically on all three drivers, and it answers the real question ("is this column modelled?") rather than the proxy ("did the server phrase this a particular way?"). The catch arm exists only for a non-`Illuminate\Database\Connection` implementation that cannot be introspected, and it uses the per-driver codes where they exist, falling back to SQLite's two exact phrases **scoped to `HY000`** so a NOT NULL / FK / UNIQUE failure can never be mistaken for a modelling gap.

### 3. Test, and the before/after proof

`tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php` — `UnmappedMirrorFieldIsAModellingGapTest`. It builds the row through the real `MirrorCatalog` + `MirrorTableResolver` + `MirrorFactDecomposer` and runs the **shipped migration** via `ShippedStoreSchema::capsuleFor()`. Four tests.

**Throws BEFORE** (`test_the_unfiltered_insert_throws_on_an_unmodelled_column`, the raw path the writer took):

```
Illuminate\Database\QueryException: SQLSTATE[HY000]: General error: 1 table tf_saved_star_gifts_gift has no column named availability_issued (…, SQL: insert into "tf_saved_star_gifts_gift" ("account_id", "constructor", "id", …, "num", "availability_issued") values (7, starGiftUnique, 9001, …, 3))
```

**With the OLD writer in place** (`git stash` of my change, same test file):

```
1) …UnmappedMirrorFieldIsAModellingGapTest::test_an_unmodelled_tl_field_no_longer_breaks_the_write
Illuminate\Database\QueryException: SQLSTATE[HY000]: General error: 1 table tf_saved_star_gifts_gift has no column named availability_issued (…, "num", "availability_issued") values (7, starGiftUnique, 9001, …, 3))
…
2) …::test_a_real_constraint_violation_on_a_modelled_column_still_throws
Illuminate\Database\QueryException: SQLSTATE[HY000]: … has no column named availability_issued
ERRORS!
Tests: 3, Assertions: 3, Errors: 2.
```

**With the fix**:

```
....                                                                4 / 4 (100%)
OK (4 tests, 17 assertions)
```

**The constraint-violation-still-throws assertion** — this is the one that stops the fix being a blanket swallow:

```php
public function test_a_real_constraint_violation_on_a_modelled_column_still_throws(): void
{
    $db = $this->connection();
    $writer = new MirrorFactWriter;
    $rows = $this->decompose(self::ACCOUNT)[0]['rows'];

    self::assertSame(2, $writer->write($db, $rows)['inserted'], 'the first write must place');

    // The identical rows again: same account_id, same parent id. Nothing
    // here is an unmodelled column — this is the DDL refusing a duplicate.
    try {
        $writer->write($db, $rows);
        self::fail('a duplicate-key violation must still throw');
    } catch (QueryException $e) {
        self::assertStringContainsString('UNIQUE', $e->getMessage());
        self::assertStringContainsString('tf_saved_star_gifts', $e->getMessage());
    }
}
```

Two extra properties are pinned by the first two tests: `(a)` no throw, `(b)` parent row lands **and** the gift row lands with `availability_total` (a sibling field the DDL *does* model) intact — so the fix drops one field, not the fact.

### 4. Other TL types with fields that have no DDL column

Full scan: all 36 catalog parents → 185 resolved tables, compared against a live sqlite built from **all 24 shipped migrations**. **7 tables carry 9 unmodelled columns, and all 7 could fire the identical uncaught exception:**

| table | unmodelled columns | fires? |
|---|---|---|
| `tf_saved_star_gifts_gift` | `availability_issued`, `host_id_type`, `host_id_id` | **yes, verified** — both the plain and the `host_id`-bearing payload |
| `tf_stars_transactions_stargift` | `availability_issued`, `host_id_type`, `host_id_id` | yes — same `StarGift` union, reachable via `payments.getStarsTransactions` |
| `tf_messages_replies` | `recent_repliers_type`, `recent_repliers_id` | **yes, verified** |
| `tf_todo_items_title` | `text` | **yes, verified** — DDL names the column `title`, the union expands it to `text` |
| `tf_todo_lists_title` | `text` | **yes, verified** — same rename |
| `tf_saved_star_gifts_message` | `text` | yes — same rename (`message` → `text`) |
| `tf_saved_star_gifts_collection_id` | `value` | yes — same rename (`collection_id` → `value`) |

The last three are a distinct sub-class worth naming: the resolver names the child column after the **inner TL field** (`TextWithEntities.text`, `int.value`) while the shipped DDL names it after the **catalog field** (`title`, `message`, `collection_id`). That is a naming-convention mismatch in the resolver, not a missing migration — and per the brief I have **not** fixed it; it is reported.

Also found: `tf_messages_rich_message` is a resolved table with **no migration at all**. That one is *not* an unknown-column case — it raises `no such table`, which is a different (and larger) defect, so I deliberately excluded it from the skip path (see §7).

### 5. Files changed

- `src/Schema/Mirror/MirrorFactWriter.php` — DDL-introspecting pre-filter drops unmodelled columns into a new `unmappedClues` channel; one narrow `isUnknownColumn` catch arm as backstop; rethrow preserved.
- `src/Teleframe/Ingest/MirrorResultIngester.php` — propagates `unmappedClues`.
- `src/Teleframe/Ingest/MirrorUpdateIngester.php` — propagates `unmappedClues`.
- `src/Teleframe/Ingest/MirrorChunkSync.php` — propagates `unmappedClues`.
- `src/Laravel/MirrorIngesterFactory.php` — return-shape docblocks + propagation for both mirror routes.
- `src/Laravel/Console/IngestGateCommand.php` — reports unmapped fields as their own row/line; deliberately **not** a FAILURE (an unmodelled field is not a broken ingest path).
- `src/Laravel/Console/BackfillCommand.php` — prints `mirror unmapped field:` warnings at both call sites.
- `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php` — **new**, 4 tests.

### 6. Verification (all narrow, all under 100 s)

```
$ timeout -k 5 90 vendor/bin/phpunit tests/Mirror tests/Schema
....................................                        292 / 292 (100%)
Time: 00:16.009, Memory: 163.00 MB
OK (292 tests, 22723 assertions)
```

```
$ timeout -k 5 90 vendor/bin/phpunit tests/Ingest
OK, but some tests were skipped!
Tests: 180, Assertions: 650, Skipped: 1.
```

```
$ timeout -k 5 90 vendor/bin/phpstan analyse src --level=5 --no-progress
Note: Using configuration file /home/me/Documents/projects/teleframe/phpstan.neon.dist.
 [OK] No errors
```

Zero `preg_*` in every file I touched. The full suite, `composer verify` and `TELEFRAME_PG=1` were not run — they belong in CI.

### 7. Things that contradict the brief, said plainly

1. **"SQLSTATE codes or error shapes … per driver where you could observe them" — I observed all three**, but the finding inverts the premise: on SQLite there is nothing to distinguish. `HY000` is returned for unknown-column, NOT NULL and column-count mismatch alike. Any SQLite rule based on SQLSTATE is uninformative, which is the concrete evidence for why the fix interrogates the DDL rather than the error.

2. **The brief assumed the fix is an error-shaped catch arm. It cannot be one, cleanly.** A catch arm would have to be text matching on SQLite. I therefore made the catch arm a *backstop* and put the real work in a pre-insert DDL query. Cost: one extra `getColumnListing` per distinct table per `write()` call. That is the deliberate trade — I bought cross-driver exactness at the price of a schema query, and cached the listing so a 200-row write costs one query per table, not per row.

3. **A missing TABLE would have been silently swallowed by my first attempt.** I caught this while probing: Laravel returns `[]` from `getColumnListing` for an unknown table (no exception), so my filter stripped every column and skipped the row with a cheerful clue. `tf_messages_rich_message` would have vanished that way. I fixed it (empty listing ⇒ no filtering ⇒ the insert raises `no such table` as before) and pinned it in a fourth test. This is a real bug I introduced and removed, not a hypothetical.

4. **The clue channel is wider than the brief asked for.** Rather than folding unmapped fields into `fkClues`, I added a separate `unmappedClues` key and propagated it through four ingesters, two factory routes and two console commands, because a modelling gap and a broken ingest path are different signals and `IngestGateCommand` already treats non-empty `fkClues` as a **failure**. Folding them together would have made every collectible-gift ingest report failure. That is why the touched-file count is higher than the minimum.

5. **I did NOT add `availability_issued` to any migration**, and I did not touch `src/Schema/Generated/**`, `mirror-catalog.json`, any relay file, `TeleframeServiceProvider.php`, `teleframe.php`, or anything under `docs/**`. Nothing staged, committed or pushed — `git diff --cached` is empty, `HEAD` is still `cc4c4614`. `AGENTS.md` shows as modified in `git status`, but that was **already dirty before I started**; I did not create that change and left it alone.
