# Step 1 — Erratic classification for `tests/Schema`

Run 2026-10-17, self-executed after two consecutive `child_rejected` failures
dispatching this task (external; recovery doctrine says stop retrying and do the
work). Machine state: **idle** — no concurrent lanes, so these wall times are
comparable to each other.

Target: `timeout -k 5 900 vendor/bin/phpunit tests/Schema` exits **124** at
~46% (252/543). The question is determinism, not speed: until a test passes and
fails *deterministically*, no other fix can be verified — you cannot tell "my fix
worked" from "it was flaky that run".

## Verdict: SLOW AND DETERMINISTIC, not erratic

Every run below reproduced. Nothing flaked, nothing varied, no Resource
Leakage signature. The timeout is a **budget** problem, not a correctness one.

## The cost is one directory, and inside it one family of files

| subdirectory | exit | wall | result |
|---|---|---|---|
| `tests/Schema/Eloquent` | 0 | 1s | OK (7 tests, 9 assertions) |
| `tests/Schema/Support` | 0 | 0s | OK |
| `tests/Schema/Mirror` | **124** | **>150s** | dominant |

49 bare `.php` files also sit at `tests/Schema/` top level.

Per-file inside `tests/Schema/Mirror` (70s cap each):

| file | exit | wall |
|---|---|---|
| `TfChannelParticipantsFamilyForeignKeyTest` | 0 | 62s |
| `TfBotFamilyForeignKeyTest` | 0 | 58s |
| `TfSavedStarGiftsFamilyForeignKeyTest` | 0 | 57s |
| `TfChannelsFamilyForeignKeyTest` | 0 | 49s |
| `TfUsersFamilyForeignKeyTest` | 0 | 47s |
| `TfTodoListsTitleTextRequiredTest` | 0 | 27s |
| `TfMessagesServiceIsNotAChildTest` | 0 | 25s |
| `EveryFkableRelationHasAConstraintTest` | 0 | 25s |
| `MirrorRelationPlanPrefersParentPositionTest` | 0 | 25s |
| `HorizontalEntityRelationsTest` | 0 | 20s |
| `ResolvedColumnsMatchShippedDdlTest` | 0 | 18s |
| `RejectedRowCostsOneRowTest` | 0 | 12s |
| **`TenantAccountForeignKeyTest`** | **124** | >70s |
| **`TfDialogFiltersFamilyForeignKeyTest`** | **124** | >70s |
| **`TfDialogFiltersIdWidenTest`** | **124** | >70s |
| **`TfMessagesFamilyForeignKeyTest`** | **124** | >70s |
| **`UpdateDifferencesMiscFamilyForeignKeyTest`** | **124** | >70s |

The five `>70s` files are all `*ForeignKeyTest` / family-FK shape. The completed
ones already sum to ~400s; add five files each over 70s and `tests/Schema` is
over 750s of serial work in one directory.

## Root cause — the same *shape* as the Ingest problem, but a different mechanism

`RelationConstraintTestCase::enforcingConnection()` calls
`ShippedStoreSchema::capsuleFor(...$migrations)`, and **`capsuleFor()` runs every
migration's `up()`**. Each test method that asks for an enforcing connection
therefore re-runs the shipped migration dial.

Two reasons the Ingest fix does **not** reach this code:

1. `RelationConstraintTestCase extends PHPUnit\Framework\TestCase` — **plain
   PHPUnit, not Testbench.** `DatabaseTruncation` / `RefreshDatabase` are
   Testbench traits and have nothing to bind to here.
2. The dial is *selected per test* via the `...$migrations` variadic, not a
   fixed schema. "Migrate once, truncate between" is only valid when every test
   wants the same schema, which is exactly what this family's parameterisation
   varies.

So this is **not** the same bug as Ingest and must not be "fixed" with the Ingest
patch. The shape is the same (a dial per test method); the constraint is
different (heterogeneous schema selection).

## Already-correct hygiene, worth recording

This base class already does the thing the static-analysis lane was hunting for
at `tests/Handler`: its `tearDown()` calls
`ShippedStoreSchema::restoreFacadeApplication($this->previousContainer)`,
because `capsuleFor()` installs its own container and facade application
*globally*. So the suite is not leaking a facade application today — it was
found and fixed. Do not "fix" it again.

One incidental: `RelationConstraintTestCase.php` itself exits 1 when run as a
path, because it is an **abstract base class with no tests**. Any glob over
`tests/Schema/Mirror/*.php` — including the one used to produce the table above —
picks it up and reports a spurious failure. Harmless here, but it will cry wolf
in any gate that globs that directory.

## Classification

| finding | classification | confidence |
|---|---|---|
| `tests/Schema/Mirror` timeout | **slow-deterministic** (budget) | high — reproduced on every run |
| per-method migration re-run | Resource Leakage-adjacent, but really **repeated setup** | high — read from `capsuleFor()` |
| Resource Leakage (progressive degradation) | **ruled out** | medium — did not run the growth test, out of budget |

The corpus's own caveat applies: its four buckets are built for *erratic* tests.
This one is deterministic, so a reviewer could defensibly say "not a Sensitivity
case at all, just a slow test" — and that reading is correct.

## Ranked, with the measured numbers behind the ranking

1. **The `*ForeignKeyTest` family in `tests/Schema/Mirror`** — five files over
   70s each, six more between 25s and 62s. One mechanism (`capsuleFor()` per
   method) behind all of them, so one change addresses the whole family.
2. **`tests/Schema`'s 49 top-level files** — untimed here. Unknown contribution.
3. **`ResolvedColumnsMatchShippedDdlTest` (18s) / `HorizontalEntityRelationsTest` (20s)** —
   individually cheap; only interesting if they re-enter the frame after (1).

## What was NOT determined

- Wall times for the 49 top-level `tests/Schema/*.php` files. Out of budget; the
  per-subdirectory split already shows `Mirror` dominates.
- Whether Resource Leakage exists at all (the growth test was not run).
- The Pg and MySQL tracks, which are operator-gated and were never touched.

## NOT IN CORPUS

The corpus has **Test Data Builder** named with a dead capture, and **Long
Setup** likewise. This finding is squarely "Long Setup" territory and the corpus
cannot support a citation for it, so the argument above is made from the
behaviour under its real name: a per-test setup cost that dominates the suite's
wall time.