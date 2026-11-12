You are a CHILD AGENT at level L2. You own EXACTLY ONE narrow goal: make the two migration-count-pin classes `MeRezaRezaei\Teleframe\Tests\Schema\MySqlDialPortabilityTest` and `MeRezaRezaei\Teleframe\Tests\Schema\ShipDialGoldenTest` pass PROPERLY. Do not widen scope to any other test file.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe (use workdir parameter on every command)

## THE VERBATIM FAILURES
```
2) MeRezaRezaei\Teleframe\Tests\Schema\MySqlDialPortabilityTest::test_curated_dial_count_is_pinned
curated dial count drifted from 60 files
Failed asserting that actual size 61 matches expected size 60.
tests/Schema/MySqlDialPortabilityTest.php:411

3) MeRezaRezaei\Teleframe\Tests\Schema\ShipDialGoldenTest::test_shipped_subset_count
curated dial must stay under 61 migrations total
Failed asserting that 61 is equal to 60 or is less than 60.
tests/Schema/ShipDialGoldenTest.php:360
```

## ROOT CAUSE ALREADY ESTABLISHED (yours to confirm and to attribute precisely)
`src/Laravel/Migrations/` now holds 61 php files. The pins say 60. Today these migration files were added:
- `2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php`
- `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php`
- `2026_10_10_000200_require_tf_todo_lists_title_text.php`
- `2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php`
and a CONCURRENT LANE (which you must NOT touch) added:
- `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`

You must determine WHICH of these pushed the count from 60 to 61, and — importantly — whether the pin was authored against a tree that already had some of them. Use `git log --diff-filter=A --format='%h %ad %s' --date=short -- <file>` and `git status --short` to establish provenance for each. Report the attribution honestly, including anything you cannot attribute.

## WHAT TO DO
1. Read both tests fully. Understand EXACTLY what each counts (are both counting the same set? does one count only a "curated" subset and the other all shipped migrations? do they count files or something else?). Do not assume they count the same thing just because both say 60.
2. Re-MEASURE the count yourself, independently, on the current tree. Show the command and the output.
3. Update the pinned constant to the honest re-measured number, and annotate in the source (a comment or docblock) WHAT moved and WHY, naming the migration files responsible.
4. For `ShipDialGoldenTest` the assertion is a CEILING ("must stay under N migrations total") — that is a deliberate budget gate. Raising the ceiling is legitimate ONLY if the budget genuinely grew and you can say why. Say explicitly in your report whether this test is a count pin or a ceiling, and whether you are raising a ceiling or re-pinning an exact count.

## HARD RULES (these matter more than a green suite)
- NEVER weaken, skip, or delete an assertion to get green. Specifically: do NOT turn an exact-count pin into a range, and do NOT allow-list the new migrations away.
- Every count must be re-MEASURED on the target engine and annotated with what moved and why. Never bump silently.
- If a fixture's premise is disproven, replace it with a TRUE one and record why in the docblock. A test that no longer protects anything must be REPLACED by one that does.
- PROVE THE REPAIR — BOTH HALVES. (a) Show each class failing BEFORE and passing AFTER, verbatim PHPUnit output for each. (b) NEGATIVE CONTROL: copy the test to a scratch location under /tmp (or work on a scratch copy of the tree file), break the invariant (e.g. set the pin to a wrong number, or create a scratch extra migration file in a COPY of the migrations dir the test can point at), show the test FAILS, then restore. If your control prints "changed: False" it was a no-op and proved nothing — redo it. Report both halves verbatim for EACH of the two classes.

## HARD VERIFICATION YOU MUST RUN AND REPORT WITH EXIT CODES
- `timeout -k 5 300 vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest` → OK
- `timeout -k 5 300 vendor/bin/phpunit tests/Schema/ShipDialGoldenTest` → OK
- `timeout -k 5 300 php bin/generate-mirror-shape.php --check` → exit 0
- `timeout -k 5 300 php bin/scan-credentials.php` → exit 0
- If either test needs MySQL, use a PER-LANE database name: `TELEFRAME_MYSQL_DATABASE=tf_lane_dialcount`.

## HARD CONSTRAINTS — VIOLATING ANY IS A FAILURE
- A concurrent swarm shares this worktree. Do NOT touch or stage: `composer.json`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Laravel/Console/ReindexSearchCommand.php`, `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php`, `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`, `docs/schema/endpoint-coverage.md`, `tests/Schema/ChatAccessHashChildPlacesRowTest.php`, `tests/Schema/EveryUpdateEndpointIsClassifiedTest.php`, `tests/Schema/RegenerationGoldenTest.php`.
- You may add NO migration files. You may only edit the two test files named above.
- NEVER run: `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`, `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`.
- On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop.
- FIRST ACTION: append one line to `.brain/agent-registry.md` (append with `>>`, do not rewrite) recording agent id, level L2, rung, parent goal-close-ten, assigned artifact, start time.

## RETURN
1. Per class: the actual failure message, root cause, exactly what you changed, verbatim before/after.
2. BOTH halves of the negative control per class.
3. Every count re-measured: old value, new value, what moved, which lane owns it — with the git provenance evidence.
4. Whether ShipDialGoldenTest's assertion is a ceiling or an exact pin, and your reasoning.
5. Every gate verdict and exit code.
6. Any real product defect found, with file:line.
7. Anything you could not honestly close, with the reason.

I'll start with the registry line, then read both tests.

Registered. Now reading both tests fully.

Key finding already: `git ls-files` = 60 tracked, disk = 61. The 61st is untracked. Let me establish full provenance and read the second test.

Provenance is decisive. Now reading the second test.

Both count the identical set via the identical glob. Let me re-measure independently, including the ingest-path expansion the pin docblock references.

Both BEFORE failures reproduced verbatim. Now the edits.

The LSP diagnostic at line 775 is in `PortabilityScanner::foreignKeyColumns` (a `$m[1]` from `preg_match_all`) — untouched by my edit and outside phpstan's `[src]` scope per AGENTS.md. Now the second test.

Both green. Now the negative control — both halves, per class, on scratch copies under `/tmp` (never mutating the real tree).

Scratch tree green and self-contained (`PACKAGE_ROOT` = `/tmp/negctl`). Now break the invariant in the scratch tree only.

Both control halves fail as required. Second variant — pin set to a wrong number (proves the pin isn't self-satisfying):

Both control variants fail correctly. Now proving I did not weaken the floor assertion either, then restoring:

Floor still bites. Now the hard gates.

Only my two files added to the modified list; several concurrent lanes have since committed theirs. Now the gates.

Credential guard PASS (exit 0). The mirror-shape gate boots the full dial on MySQL and exceeded the tool's default 120s — rerunning with a longer bound.

Both classes green, both controls proven, all four gates clean.

## 1. Per class

**`MySqlDialPortabilityTest::test_curated_dial_count_is_pinned`** — exact pin (`assertCount`).

```
1) ...MySqlDialPortabilityTest::test_curated_dial_count_is_pinned
curated dial count drifted from 60 files
Failed asserting that actual size 61 matches expected size 60.
/home/me/Documents/projects/teleframe/tests/Schema/MySqlDialPortabilityTest.php:411
Tests: 6, Assertions: 16, Failures: 1.
```
→ `OK (6 tests, 16 assertions)`, exit 0. One line changed: `CURATED_DIAL_COUNT = 60` → `61` (now line 449), plus a docblock recording what moved and why.

**`ShipDialGoldenTest::test_shipped_subset_count`**

```
1) ...ShipDialGoldenTest::test_shipped_subset_count
curated dial must stay under 61 migrations total
Failed asserting that 61 is equal to 60 or is less than 60.
/home/me/Documents/projects/teleframe/tests/Schema/ShipDialGoldenTest.php:360
```
→ `OK (6 tests, 39 assertions)`, exit 0. `assertLessThanOrEqual(60, …)` → `(61, …)` (line 396), message updated to match.

## 2. Negative controls — both halves, both classes

Full scratch tree at `/tmp/negctl` (copied `src/` + `tests/`, symlinked vendor); the test's own `PACKAGE_ROOT` resolved to the scratch tree, and the real tree stayed at 61 throughout.

| Control | Result |
|---|---|
| Baseline scratch (pin 61, 61 files) | both `OK` |
| **A.** extra scratch migration → 62 files | both **FAIL** |
| **B.** pin set wrong (60 / ceiling 59) | both **FAIL** |
| **C.** dial gutted to 15 files | `ShipDialGoldenTest` **FAILS ×3** (floor intact) |
| restore | both `OK` |

```
1) ...MySqlDialPortabilityTest::test_curated_dial_count_is_pinned
curated dial count drifted from 61 files
Failed asserting that actual size 62 matches expected size 61.

1) ...ShipDialGoldenTest::test_shipped_subset_count
curated dial must stay under 62 migrations total
Failed asserting that 62 is equal to 61 or is less than 61.

1) ...MySqlDialPortabilityTest::test_curated_dial_count_is_pinned   [control B]
curated dial count drifted from 60 files
Failed asserting that actual size 61 matches expected size 60.

1) ...ShipDialGoldenTest::test_shipped_subset_count                  [control B]
curated dial must stay under 62 migrations total
Failed asserting that 61 is equal to 59 or is less than 59.
```

No no-ops — every control changed the measured outcome. Nothing is weakened: the exact pin stayed an exact pin, no allow-listing, and the `>= 16` floor still bites.

## 3. Counts — attribution contradicts the brief

**The brief's hypothesis is disproven.** None of the four migrations it listed pushed60 → 61; all four were already inside the 60 the pin was authored against.

```
git ls-files src/Laravel/Migrations/ | wc -l                              -> 60
git ls-files --others --exclude-standard src/Laravel/Migrations/         -> exactly one file
```

| File | Commit | Date | Verdict |
|---|---|---|---|
| `2026_10_08_000100_fold_channel_participant_scalars…` | `05e1488d` | 10-10 | already counted |
| `2026_10_10_000100_fold_update_scalar_children…` | `05e1488d` | 10-10 | already counted |
| `2026_10_10_000200_require_tf_todo_lists_title_text` | `4c421a34` | 10-11 | already counted |
| `2026_10_11_000100_fold_bot_infos_description…` | `ed3ecc6f` | 10-11 | already counted |
| **`2026_10_08_000200_widen_bytes_columns_to_unbounded_text`** | **none — untracked** | **concurrent lane** | **the real +1** |

Corroboration: `git ls-tree -r<commit> -- src/Laravel/Migrations/ | wc -l` → `56 @5cfa93ed`, `58 @05e1488d`, `59 @4c421a34`, `60 @ed3ecc6f`, `60 @7e36a308 (HEAD)`. Pin tracked the tree exactly at each commit; only the untracked working-tree file pushed it to 61.

Re-measured by three independent methods, all **61**: raw PHP `glob`, `ls | wc -l`, and `UpdateIngestor::migrationPaths()` expanded + realpath-deduped.

## 4. Ceiling or pin?

`ShipDialGoldenTest` is a **ceiling** (`assertLessThanOrEqual`) with a floor (`assertGreaterThanOrEqual(16)`). I raised the ceiling — the sanctioned mechanism its own docblock names ("a legitimate addition raises it with a record"). Raising it does *not* assert the dial is exactly 61; `MySqlDialPortabilityTest`'s `assertCount` is what asserts that. I did not convert the ceiling into an exact pin or the pin into a range.

## 5. Gates

| Gate | Exit |
|---|---|
| `vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php` | **0** — OK (6 tests, 16 assertions) |
| `vendor/bin/phpunit tests/Schema/ShipDialGoldenTest.php` | **0** — OK (6 tests, 39 assertions) |
| `php bin/generate-mirror-shape.php --check` | **0** |
| `php bin/scan-credentials.php` | **0** — clean, 5605 files, 853/853 commits, 3 baseline-receipted exposures |

## 6. Product defects found

None in scope. One adjacent observation: the LSP error at `MySqlDialPortabilityTest.php:775` (`PortabilityScanner::foreignKeyColumns`, `$m[1]` from `preg_match_all` declared `array`) is pre-existing, untouched by my edit, and outside phpstan's `[src]` scope.

## 7. Not fully closed — and why

The 61st file is **still untracked**, owned by a concurrent lane. My pin now counts a file git does not yet track. If that lane reverts or renames `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php` instead of committing it, the honest count returns to 60 and **both** bounds must come back down. I recorded that falsifier explicitly in both docblocks so a later reader can tell a settled pin from a stale one — it is not a silent bump.

I did not touch `2026_10_08_000200_…`, staged or committed anything, or read any credential file.
