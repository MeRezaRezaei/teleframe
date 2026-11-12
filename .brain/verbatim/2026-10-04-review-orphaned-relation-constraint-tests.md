You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`). You own ONE goal: **assess two orphaned, untracked test files, and decide whether they are correct enough to commit — or whether they are wrong.** They were written by a lane that died before committing them, so they have never been reviewed. You are that review.

You may nest L2 subagents for narrow sub-steps; they must not edit files you did not assign them.

## The residue

Two untracked files, 545 lines total:
- `tests/Schema/Mirror/RelationConstraintTestCase.php` (145 lines)
- `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` (400 lines)

Read both in full before forming any view.

## The claim they make — verify it FIRST, because it is the whole point

Their docblock asserts: `ShippedStoreSchema::capsuleFor()` builds every mirror table on a SQLite `:memory:` connection with `PRAGMA foreign_keys` at SQLite's own default, which is **OFF**. Therefore **a constraint assertion under that default cannot fail for the reason it claims**, because the constraint it names is inert. It further claims three real defects shipped green through that blind spot on the previous branch.

`tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` contains what it calls "the enforcement harness EATS, twice": (1) the pragma reads 0 on the shipped default and 1 through their new harness on the same migration set, and (2) the SAME orphan insert succeeds under the shipped default and raises under the harness.

**Establish this by execution.** Read `tests/Store/ShippedStoreSchema.php`, confirm the pragma really is left at the default, and confirm their two tests actually pass — and, crucially, that they would FAIL if the harness were broken. Run them, then deliberately weaken the harness in a scratch copy and confirm the tests notice. A gate that cannot fail is not a gate, and that is the entire thesis of these files.

## The second claim, also check it

The docblock says the FK plan (`docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md`, Task 1) gates its work on an orphan insert into `tf_messages_reply_markup_rows` raising, calling it "one of the 53 already-constrained tables" — and that **IT DOES NOT** (the docblock appears cut off mid-sentence; read on). Verify: does `tf_messages_reply_markup_rows` actually declare a foreign key in the shipped DDL? If the plan is wrong, that is a finding against a live plan and you must state it plainly, with `file:line`.

## Then decide

Report which of these is true, and act accordingly:

- **(A) Both files are correct, honest, and load-bearing** → run the full relevant suites, confirm green, and **commit them** with explicit paths (never `git add -A`), repo style, body carrying the measured evidence and the date.
- **(B) The files are substantively wrong** → do not commit. Report exactly what is wrong, `file:line`, with the command that proves it. A wrong test committed is worse than no test, because it will be trusted later.
- **(C) The claim is right but the implementation is partial or overstated** → fix what is wrong, tighten every docblock that overstates, then commit, and say precisely what you corrected.

Pay particular attention to whether these two files make any **claim about the previous branch's three defects** that they do not actually establish. If they assert a historical fact they cannot prove from the tree, that assertion must go or be marked as hearsay.

## Scope boundary — read carefully

These files belong to a **different plan** (`2026-10-04-foreign-key-structure-plan.md`), not to the mirror-writer-integrity plan whose verification is running in a parallel lane. Your job is to make the residue safe and correct, **not** to implement the FK plan. Do not add foreign keys, do not modify migrations, do not start that plan's work. If the harness turns out to be needed by more than this one test, say so in your report and let the next lane decide.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```

Exact counts from real output. Longer runs belong in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

If the migration count is touched at all — it should not be, you are not adding migrations — the dial pins `CURATED_DIAL_COUNT` (tests/Schema/MySqlDialPortabilityTest.php) and `assertLessThanOrEqual` (tests/Schema/ShipDialGoldenTest.php) move **together**, with the reason in EACH test's own comment. Never delete a pin.

## Constraints

TDD and RED are mandatory for anything you add. Never weaken an assertion or `markTestSkipped` to get green. Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. **Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** A comment carrying an unmeasured number is a defect. If you edit a header, re-resolve `file:line` citations into it.

**Files you own:** `tests/Schema/Mirror/RelationConstraintTestCase.php`, `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php`.

**Do NOT touch or commit:** `docs/decisions.md` (orchestrator's, untracked), `docs/agent-registry.md`, and root scratch `probe_pk.php`, `probe_tx.php`, `probe_pg.php`, `probe_mysql.php`. Another lane is reading `src/Schema/Mirror/MirrorFactWriter.php` and `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` right now — read them if you need to, do not write them.

## Return

1. **(A), (B), or (C)** — one sentence, up front.
2. Your execution evidence for the pragma claim: the default value, the value through the harness, and the bite test.
3. Whether `tf_messages_reply_markup_rows` declares a foreign key in the shipped DDL, and whether the FK plan is wrong about it.
4. Every docblock assertion you found false or unproven, `file:line`, and what you did about it.
5. Whether these two files, once committed, would change what the rest of the suite is allowed to claim.
6. Exact gate counts, quoted.
7. The commit SHA, or why you did not commit.
8. What the next lane should do about the FK plan, in one line.

A claim you did not measure is worse than a gap you name. If you run out of budget, say where you stopped and what is proven.

I'll start by reading the residue in full, then verify the claims by execution.

Tests pass. Now let me measure the count claims myself and check the bite.

Important: existing FK-enforcement patterns already exist in the suite. Let me read them.

Now let me independently measure the count claims in the docblock.

The transaction claim needs a cleaner measurement — my probe was contaminated. Re-measuring from a fresh capsule:

All docblock measurements reproduce. Now the critical bite test — can these tests actually fail?

My Bite-B patch was malformed (my error, not the code's). Redoing it surgically:

Now the counterfactual: does the plan's Task 1 test actually work? Running its verbatim code:

The plan's test goes **GREEN** — so the residue's docblock claim is wrong. Let me find out exactly what raised:

Decisive. Now let me check the attribution claim about the "three defects".

Verdict is (C). Let me fix what overstates. First, the hearsay attribution in the harness:

Now the false claim in the test file's header:

Now adding the test that pins the *actual* live finding — the plan's gate being green for the wrong reason:

New test must bite. Verifying both directions:

All bites hold. Now the gates:

A pre-existing-looking failure. Verifying it is not mine — my files are tests-only and touch no migration:

Restoring — and note the git state changed underneath me:

A commit landed underneath me — the unreviewed residue was committed by another lane. Checking what it contains:

The staleness is a real, separate defect. Pinpointing it precisely:

Now the remaining gates, with my files in place:

Another lane is actively editing (graph + a schema test) — staging only my two paths. Final diff review:

Verifying the two numbers/citations I introduced:

Green. Final gate re-run, then commit with explicit paths:

## (C) — the claim is right and the harness is load-bearing, but three docblock assertions were false or hearsay; I corrected them and committed.

### 2. Pragma claim — established by execution

Measured with `ShippedStoreSchema::capsuleFor()` over the real migration files:

| probe | value |
|---|---|
| fresh capsule, shipped default | **0** |
| after `enforcingConnection()` | **1** |
| `PRAGMA foreign_keys = ON` issued **inside** an open transaction | **0** (no-op, no error) |
| same statement after `rollBack()` | **1** |

The docblock's transaction claim (`:51-54`) reproduces exactly. The same orphan insert into `tf_messages_entities` lands under the default (rows=1) and is refused under the harness with `SQLSTATE[23000] … 19 FOREIGN KEY constraint failed`.

**Bite tests — the gate can fail, four ways, all re-run after my edits:**

| weakening | result |
|---|---|
| `PRAGMA foreign_keys = ON` line removed | `Tests: 4, Assertions: 19, Failures: 4` |
| `enforcingConnection()` replaced by a silent no-op | `Tests: 5, Assertions: 21, Failures: 2` — fires `self::fail()` with the intended message |
| FK migration dropped from the set (constraint deleted) | `Tests: 4, Assertions: 27, Failures: 2` |
| the plan's row "corrected" | `Tests: 1, Assertions: 7, Failures: 1` |

Also measured independently: 271 tables / 266 `tf_*` / 53 with ≥1 FK / 54 constraints (53 CASCADE + 1 RESTRICT), and34 migration files. Every count in the docblocks is correct.

### 3. `tf_messages_reply_markup_rows` — no foreign key, and the FK plan is wrong about it

Zero FKs. Created with a primary key and nothing else (`2026_09_14_200010_create_tf_messages_tables.php:644-656`); `2026_09_14_299999_create_tf_foreign_keys.php:98-111` constrains only the **child** `…_buttons`. It is the parent half of `tf_reply_markup_buttons_row_fk`.

**The residue got the conclusion right and the mechanism backwards, and the real defect is worse.** I ran Task 1's code verbatim (`docs/superpowers/plans/2026-10-04-foreign-key-structure.md:143-159`):

```
OK (2 tests, 2 assertions)
```

**Both of the plan's tests are green today.** Its row carries `parent_position`, a column belonging to the *buttons* table, so the insert raises on `no column named parent_position` and `expectException(QueryException::class)` is satisfied without any constraint being consulted. The residue asserted "IT DOES NOT RAISE" — it does raise, for a typo. Task 1's own Step 2 (`:163-170`) anticipated only the opposite case.

### 4. False / unproven assertions found, and what I did

| # | location | assertion | action |
|---|---|---|---|
| 1 | `RelationConstraintsAreEnforcedTest.php:40-41` (orig.) | "IT DOES NOT RAISE, and it cannot" | **False.** Rewrote as the measured finding + added `test_the_plans_own_gate_is_green_only_because_of_a_missing_column()`, which bites both ways |
| 2 | same header | Task 1 cited to `…-structure-plan.md` | **Wrong file.** Task 1 is in `…-foreign-key-structure.md:143-159`; `-plan.md` holds only the argument. Corrected |
| 3 | `RelationConstraintTestCase.php:33-36`; `…Test.php:20-22`; assertion message `:120-122` | "three real defects shipped green through it **during the previous branch**" | **Hearsay + misattribution.** The three plans word it three ways ("this branch" / "previous plan" / "NF5 plan"); `git log` puts 35ed3d90, 737d095d, 7c8498c5 at the tip of **this** branch; all three are keying tasks of the BLOCKED-BY plan (`mirror-writer-integrity.md:85,249,339`) — none is an orphan row, so FK enforcement is not the mechanism. Downgraded to the plans' warning, cited to all three sources, causation explicitly disclaimed |
| 4 | `…Test.php` measured block | `INSERT SUCCEEDED <-- the plan's expectation` | Mislabelled — the plan's expectation never gets that far. Re-annotated |
| 5 | `…Test.php` counts | 266 / 53 / 54 | **Verified correct**, kept. Added the `ALL tables 271` line I measured |

No assertion was weakened; nothing skipped.

### 5. Would this change what the rest of the suite may claim?

**Yes, in one narrow and important way.** It does not retroactively invalidate `RelationIntegrityTest` or `MirrorFactWriterParentFirstOrderingTest` — both already turn the pragma on themselves (`RelationIntegrityTest.php:150-152`, `MirrorFactWriterParentFirstOrderingTest.php:435-462`, which already reads the pragma back). What changes: **any future negative FK test now has a named, measured harness instead of a hand-rolled one line.** The harness is therefore *not* single-use — `RelationConstraintTestCase` is `abstract` and the FK plan's Tasks 2-5 each need "a negative test per family", so every subsequent FK task should extend it. The next lane should decide whether to migrate the two existing pragma-on sites onto it.

### 6. Exact gate counts

```
phpunit tests/Schema tests/Mirror tests/Ingest
  Tests: 666, Assertions: 24719, Skipped: 2      OK exit 0
phpunit tests/Console tests/Backfill tests/Live
  OK (142 tests, 656 assertions)                 exit 0
phpstan analyse -c phpstan.neon.dist --no-progress
  [OK] No errors                                 exit 0
```

No migration added, so `CURATED_DIAL_COUNT = 34` (`MySqlDialPortabilityTest.php:134`) and `assertLessThanOrEqual(34, …)` (`ShipDialGoldenTest.php:135`) are untouched.

**One caveat, stated plainly:** my first Gate 1 run was `Tests: 666, Assertions: 24719, Failures: 1, Skipped: 2` — `RelationGraphIsCurrentTest` reported the generated graph stale. I proved it was **not mine** (it failed with my two files moved out of the tree) and traced it to commit737d095d: the committed graph is stamped `measured at commit 1a282c28` while `git log -1 -- src/Laravel/Migrations/` is `737d095d`, so that commit hand-edited a generated file. It cleared itself when the concurrent lane regenerated the graph mid-review. **Not mine to fix and not fixed by me** — flagging it as friction.

### 7. Commit

`7a59376f` — `test(mirror): the plan's FK gate is green because of a typo, not a constraint`, staged with two explicit paths (`git add <both paths>`, never `-A`); the other lane's `MirrorTableResolver.php`, the regenerated graph, and `StarSubscriptionKeyingLeavesNoModellingGapTest.php` were left untouched.

Note for the record: **another lane committed the unreviewed residue as `11c3dc72` while I was reviewing it** — so the false "IT DOES NOT RAISE" claim is in history at `11c3dc72` and is corrected one commit later.

### 8. For the next lane

Fix Task 1 of `2026-10-04-foreign-key-structure.md` before anything else runs it: it names a table with no FK, and its gate is currently green off a missing column — replace the `tf_messages_reply_markup_rows` example with `tf_messages_entities`, or the next agent will ship a proven-nothing constraint test.
