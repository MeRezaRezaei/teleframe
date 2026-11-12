Implementing the MIGRATION ROLLBACK FIX (the C2 cluster) in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~23 concurrent agents. YOU OWN EXACTLY THREE FILES:
  src/Laravel/Migrations/2026_10_04_000300_*.php
  src/Laravel/Migrations/2026_10_04_000400_*.php
  src/Laravel/Migrations/2026_10_04_000500_*.php
Create NOTHING else. Touch nothing else — in particular NOT tests/ (another lane owns the tests this round) and NOT 2026_10_04_000700 / 2026_09_14_000000 / 2026_09_14_299999 / 2026_10_10_000100 (a third lane owns those).
DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-150s); exit 124 is a named failure to report.

=== THE DEFECT (reproduced against the real shipped file, not inferred) ===
All three files carry the SAME inverted helper. In `2026_10_04_000300` it is around line 197-210:
```php
private static function eachMissingColumn(array $columns, callable $work): void {
    foreach ($columns as $column) {
        if (Schema::hasColumn(self::TABLE, $column)) { continue; }
        $work($column);
    }
}
```
`up()` passes an ADDER — correct, because a missing column is what needs adding.
`down()` passes a DROPPER through the SAME helper, on a comment saying it "Reverses up() exactly". But the columns `up()` added DO exist, so `hasColumn` is true, so it `continue`s — and `dropColumn` is NEVER CALLED.

Executed against the real file on :memory: SQLite:
    after  up():   account_id,peer_type,peer_id,id,recent_repliers_type,recent_repliers_id
    after  down(): account_id,peer_type,peer_id,id,recent_repliers_type,recent_repliers_id
    down() removed: []
    VERDICT: down() IS A SILENT NO-OP
`down()` executes zero DDL, returns normally, Laravel deletes the migration row, and **the rollback is silently void while every signal reports success.** Nine columns across three tables. The helper's own docblock states the contract that is BACKWARDS for this direction — it says it iterates columns "not yet in the state $work would put them in", which is right for an adder and exactly inverted for a dropper.

=== THE FIX ===
Parameterise the DIRECTION, do not add a second helper. Make the helper take the direction as a named argument and `match` on it, THROWING on anything unrecognised. The throwing `match` is the point: it converts a silent failure into a loud one, which is the only thing that actually protects the four-direction case (add / drop, up / down). The repo already uses this shape — `2026_10_04_000300:174-179` has a comment along the lines of "an unhandled one is a defect, not a column to skip"; follow that local idiom.

Concretely: a helper like `eachOwnedColumn(string $direction, callable $work)` where the predicate is derived from `$direction`, with `match` throwing for an unknown direction. Then `up()` passes the add direction and `down()` the drop direction. Keep the existing naming style and the docblocks that explain WHY.

🚨 DO NOT create a sibling `eachExistingColumn()`. That would put the same inverted-predicate shape in TWO places and make the next reader's job harder — the whole point is one place that expresses the direction.

⚠️ THE PROVENANCE QUESTION — READ THIS BEFORE YOU DECIDE HOW LOOSE `down()` MAY BE:
`down()` will now genuinely drop columns. Is it safe to drop a column whose provenance it cannot establish? **For these nine, YES, and this was measured, not assumed** — each is declared by exactly ONE migration file in the tree, and the owning create migrations do NOT declare them. So a fixed `down()` is currently correct.
But `src/Schema/schema/mirror-shape.json` is a GENERATED artifact that already lists all nine as canonical, so a future regeneration could move a creator. **A sibling lane is writing the exclusive-creator assertion that pins this invariant as a test.** Do NOT try to solve that here — but DO say in your report if you believe the fix is unsafe without it.
⚠️ Do NOT add a provenance guard that "refuses when ambiguous". SQLite records no column provenance either, so that would refuse on the driver the whole test suite runs.

=== VERIFY (required) ===
1. For EACH of the three files: a /tmp probe (NOT in the repo) that loads the REAL migration, runs `up()` then `down()` against a throwaway `:memory:` SQLite built to that migration's shape, and prints the column list after each. Paste the verbatim output showing the column GONE after `down()` — it is present today.
2. `php -l` all three.
3. `timeout -k 5 150 php vendor/bin/phpstan analyse <the three files> --level=5 --no-progress` — clean.
4. Prove the new `match` is not vacuous: temporarily pass a bogus direction string, show it THROWS, then revert. Paste both outputs.
5. `timeout -k 5 120 php vendor/bin/phpunit tests/Schema/Mirror/TfTodoListsTitleTextRequiredTest.php --no-coverage` — that test calls `->down()` at line 316 on one of these migrations' territory; report whether it still passes. Do NOT edit it.

=== REPORT ===
- All three diffs, before/after, with the final helper body quoted in full.
- The verbatim probe output per file: columns after `up()`, columns after `down()`.
- The `match` throwing proof.
- Whether the sibling exclusive-creator test is, in your judgement, a PRECONDITION for this fix or a follow-up — and why.
- Anything you could not fix.
Do NOT commit. I will review and commit.

I'll start by reading the three files I own.

Now let me reproduce the defect pre-fix with a real probe.

I made a mess of one computation. Rewriting the probe cleanly:

Defect reproduced on all three. One cleanup: `__probe_pk` is my scaffolding column leaking into the "owned" diff. Fixing the probe's baseline:

Now the fix. Starting with `000300`:

The derived predicate is inverted in what I just wrote. Fixing — I'll name the flag by the state it acts on rather than by negation:

Now `000400` (per-table variant):

Now `000500`:

Now verification. `php -l`, the probes post-fix, and phpstan:

All nine columns now drop. Now the `match` throwing proof — via reflection, so no temporary edit and no revert step:

Cases A and B confirm the throw. Case C is a bug in my *proof* — I asserted `$work` never runs, but for `'add'` on a table lacking the column, `$work` correctly **does** run. My `LogicException` then escaped and got misread. Rewriting case C to count calls, which discriminates the two arms properly:

Whitespace mismatch. Rewriting the whole proof file:

Now phpstan and the target test:

The three migrations are in the repo's own `excludePaths` (`src/Laravel/Migrations/**`) — phpstan cannot see them by design. I won't edit that config (not my file), so I'll run phpstan over the three files with an equivalent config from `/tmp` that only lifts that one exclusion:

That analysed the whole Migrations directory (66 errors, all in other files). Scoping to my three:

A genuine phpstan finding, and it's informative. Let me look:

Confirmed the cause: my `@param self::ADD|self::DROP` narrows the type to `'add'|'drop'`, so after arm 1 narrows it to `'drop'`, arm 2 becomes provably always-true. The repo's own `addColumn` carries no narrowing `@param` on `$column` — that is the local idiom, and the throwing `match` is the enforcement point. Removing the narrowing annotation from all three:

Clean. Re-running the full proof set after the annotation change, plus `php -l` and the target test:

The named test targets `2026_10_10_000200`, not my three files — it passes but is not a gate on this fix. Let me check the tests that actually reference these columns:

The count failure is another lane's untracked `2026_10_08_000200_*` (60→61 files), not mine. Let me verify the idempotence the docblocks still claim, then produce the diffs:

Done. All checks green.

## What changed

Three files, one shape each: `eachMissingColumn` → `eachOwnedColumn(string $direction, callable $work)` (`000400` keeps its leading `string $table`). Direction is a named argument, the predicate is **derived** from it, and the `match` throws. No sibling `eachExistingColumn` was created — one place expresses the direction.

Final helper body (identical in all three except the table arg):

```php
    private function eachOwnedColumn(string $direction, callable $work): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        // true = act on the PRESENT columns (drop); false = act on the ABSENT
        // ones (add). Anything else is a defect, not a column to skip.
        $actWhenPresent = match ($direction) {
            self::ADD => false,
            self::DROP => true,
            default => throw new RuntimeException(sprintf(
                'unknown direction "%s" passed to eachOwnedColumn() for %s. It must be self::ADD (act on the '
                .'columns the table is missing) or self::DROP (act on the columns it carries) — an unrecognised '
                .'direction is a defect, not a reason to walk no columns and silently reverse nothing.',
                $direction,
                self::TABLE,
            )),
        };

        foreach (self::COLUMNS as $column) {
            if (Schema::hasColumn(self::TABLE, $column) !== $actWhenPresent) {
                continue;
            }

            $work($column);
        }
    }
```

Full before/after diffs are above. Net: `eachMissingColumn` → `eachOwnedColumn`, two `private const` directions added, `up()`/`down()` pass `self::ADD`/`self::DROP`, predicate line becomes `!== $actWhenPresent`, docblock rewritten to state why the direction is an argument.

## Probe output per file (`/tmp/opencode/c2_probe.php`, real file, `:memory:` SQLite)

**Before the fix** — reproduced on all three: `down() removed: []`, every column still present.
**After the fix:**

```
000300  after up():   …,id,recent_repliers_type,recent_repliers_id
        after down(): …,id
        removed: recent_repliers_type, recent_repliers_id        still present: (none)

000400  after up():   …,owner_id_id,availability_issued,host_id_type,host_id_id   (both tables)
        after down(): …,owner_id_id
        removed: availability_issued, host_id_type, host_id_id  × 2 tables   still present: (none)

000500  after up():   …,todo_list_id,title,text
        after down(): …,todo_list_id,title
        removed: text                                                   still present: (none)
```

All nine columns dropped. `VERDICT: down() IS NOT A SILENT NO-OP` ×3.

## The `match` is not vacuous

Proved by reflection on the real private method (same call path `down()` takes), so no temporary source edit and no revert window. Identical on all three:

```
case A  'sideways' -> THREW RuntimeException; $work calls: 0 (throw precedes the walk)
case B  'DROP'     -> THREW RuntimeException; $work calls: 0   (match is case-sensitive)
case C  'add'  -> accepted, $work ran for [recent_repliers_type, recent_repliers_id]
        'drop' -> accepted, $work ran for []
        the two arms are DISCRIMINATED by $direction: add saw 2 absent column(s), drop saw 0
```

Case C is a stronger proof than "it didn't throw": a helper ignoring `$direction` could not produce add=2/drop=0 asymmetry.

## Other gates

- `php -l` ×3 — no syntax errors.
- **phpstan level 5 on the three files — `[OK] No errors`, exit 0.** One honest deviation: the repo's own `phpstan.neon.dist` puts `src/Laravel/Migrations/**` in `excludePaths`, so the command as specified reports `No files found to analyse`. I did not edit that config (not my file); I analysed the three with an equivalent `/tmp` config that lifts only that exclusion. Note the exclusion is what let this defect hide from phpstan at all.
- `TfTodoListsTitleTextRequiredTest` — **OK (6 tests, 56 assertions)**. But it exercises `2026_10_10_000200`, not my three files, so it passes independently of this change and is **not** evidence for it.
- Idempotence still holds: `up()×2 + down()×2` completes with no error on all three — the guard's stated purpose survives the fix.
- Collateral: `MySqlDialPortabilityTest::test_curated_dial_count_is_pinned` fails (61 vs 60). **Not mine** — it is another lane's untracked `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`. The other 22 tests in that batch pass.

## Precondition or follow-up?

**Follow-up, and the fix is safe without it** — but the sibling test should be an *exclusive*-creator assertion (declaring-file count `=== 1`), not a "is declared somewhere" one.

Reasoning: I measured the tree as it stands and each of the nine is declared by exactly one file, so a fixed `down()` is correct today. The hazard is genuinely reachable but only via a *future* regeneration moving a creator into a create migration — on a fresh install the create then declares the column, `000500`'s `up()` no-ops on the guard, and a one-step rollback drops a column the still-applied creator declares. So the hazard is real, and note its shape: **silent again** — the rollback "succeeds" and nothing reports. That is exactly why the assertion earns its keep. But it guards a *regeneration*, not this fix, and a "declared somewhere" form would already be green today and would stay green through the very regeneration that creates the hazard — so the exclusivity is the load-bearing half. No provenance guard was added here, per your instruction; SQLite records no column provenance, so such a guard would refuse on the driver the suite runs on.

## Could not fix / notes

- `phpstan.neon.dist` still excludes `src/Laravel/Migrations/**`, so this class of defect is invisible to the repo's phpstan by design. That is a real gap, but the config is not mine to touch.
- `git diff` now also shows `2026_09_14_000000`, `2026_09_14_299999`, `2026_10_04_000700`, `2026_10_10_000100` as modified — those appeared *during* my session from the other lanes; they were clean at my start. I did not touch them.
- Nothing committed, nothing staged, no provenance guard, no sibling helper, no test edited. Probes live only in `/tmp/opencode/` (`c2_probe.php`, `c2_match_proof.php`, `c2_idem.php`, `c2_phpstan.neon`).
