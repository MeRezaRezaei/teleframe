FIX lane. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

Your exclusive files: `tests/Schema/MySqlDialPortabilityTest.php` and `tests/Schema/ShipDialGoldenTest.php`. Touch NOTHING else.

CI just went red with a failure you can reproduce locally in about 40 seconds:

```
2) MeRezaRezaei\Teleframe\Tests\Schema\MySqlDialPortabilityTest::test_curated_dial_count_is_pinned
curated dial count drifted from 60 files
Failed asserting that actual size 61 matches expected size 60.
/__w/teleframe/teleframe/tests/Schema/MySqlDialPortabilityTest.php:462
```

The repo has 61 migration files; the pin says 60. The 61st is
`src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`.

This is already documented as Task 0 of `.brain/plans/2026-10-13-fk-integration-and-hard-failure.md`. Do exactly that task, nothing more.

1. Reproduce it yourself first:
   `timeout -k 5 300 vendor/bin/phpunit --no-coverage tests/Schema/MySqlDialPortabilityTest.php 2>&1 | tail -20`
   and confirm the count: `ls -1 src/Laravel/Migrations/*.php | wc -l`
2. Read BOTH pin sites and their surrounding comments before editing:
   `MySqlDialPortabilityTest.php` around lines 440-470 — this one asserts EXACTLY, so it must go 60 → 61.
   `ShipDialGoldenTest.php` around lines 355-400 — this one is a CEILING (`assertLessThanOrEqual(61, ...)`), so it must go 61 → 62.
3. Move BOTH in the same commit. Write the reason into BOTH comments, naming the 61st file explicitly. The existing comment at MySqlDialPortabilityTest.php:450-456 already states the rule: "if and when it is committed, this constant goes to 61 in that same commit."
4. Verify both, quoting real output:
   - timeout -k 5 300 vendor/bin/phpunit --no-coverage tests/Schema/MySqlDialPortabilityTest.php
   - timeout -k 5 300 vendor/bin/phpunit --no-coverage tests/Schema/ShipDialGoldenTest.php
   - ls -1 src/Laravel/Migrations/*.php | wc -l

HARD RULES: Never hand-edit @generated artifacts. Do NOT touch src/Laravel/Migrations/**, src/Schema/**, src/Teleframe/**, src/Core/**, composer.json, docs/schema/**, or any other test file — sibling lanes own those. One test class per file; edit in place. Every command needs `timeout -k 5 <secs>`. Do NOT commit — leave the change in the working tree and report it; the orchestrator stages explicitly.

Return: the old and new value at each of the two pin sites with file:line, then per-command exit code + last 3 lines.

I'll start by reproducing the failure.

Reproduced. Now reading both pin sites.

Both pins confirmed. The 61st file is now **committed** (`git ls-files` = 61), which is exactly the precondition the comments said would trigger the bump.

That LSP diagnostic is at line 801 (`$m[1]` inference), far from my edit and pre-existing. Now the ceiling.

Now verifying both.

Both pins moved, both files green, nothing else touched, nothing committed.

## Pin sites

| Site | Kind | Old | New | Line |
|---|---|---|---|---|
| `tests/Schema/MySqlDialPortabilityTest.php:475` | exact `assertCount` | `CURATED_DIAL_COUNT = 60` | `CURATED_DIAL_COUNT = 61` | value + docblock |
| `tests/Schema/ShipDialGoldenTest.php:396` | ceiling `assertLessThanOrEqual` | `61` | `62` | assertion line (now 411) |

Reason written into **both** comments, naming `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php` explicitly, plus the falsifier in each ("if the dial moves again, this moves with it, in either direction").

The key fact I verified rather than inferred: the file is now **tracked**, `git ls-files src/Laravel/Migrations/ | wc -l` = 61. Both existing comments were written against a *dirty* tree — ShipDialGoldenTest explicitly recorded "the 61st file is still UNTRACKED and belongs to a concurrent lane" and left the ceiling at 61 on purpose. That precondition has now fired, which is exactly what MySqlDialPortabilityTest:450-455 said would happen: "if and when it is committed, this constant goes to 61 in that same commit."

## Verification

```
timeout -k 5 300 vendor/bin/phpunit --no-coverage tests/Schema/MySqlDialPortabilityTest.php
EXIT=0
Time: 00:00.044, Memory: 32.50 MB
OK (6 tests, 16 assertions)
```

```
timeout -k 5 300 vendor/bin/phpunit --no-coverage tests/Schema/ShipDialGoldenTest.php
EXIT=0
Time: 00:00.007, Memory: 32.50 MB
OK (6 tests, 39 assertions)
```

```
ls -1 src/Laravel/Migrations/*.php | wc -l
61
```

Two notes worth your attention:

- I fixed a latent inconsistency at the old `ShipDialGoldenTest.php:396`: the assertion was `assertLessThanOrEqual(61, ...)` but its failure message read `'curated dial must stay under 62 migrations total'`. The message now says "at or under 62" and matches the ceiling.
- An LSP diagnostic fires at `MySqlDialPortabilityTest.php:801` (`return $m[1]` — "Expected type 'array', Found 'string'"). It is pre-existing, ~80 lines below my edit, in a `preg_match_all` helper I did not touch. Consistent with the stale-autoload noise `AGENTS.md` documents, but flagging it since it surfaced during my edit.

Left uncommitted in the working tree as instructed — `git status --short` shows only the two assigned test files modified.
