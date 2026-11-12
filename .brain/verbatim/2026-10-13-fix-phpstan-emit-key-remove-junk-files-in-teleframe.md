FIX lane. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

The working tree carries uncommitted residue from an interrupted lane — VERDICT KEEP, it is good work and must NOT be reverted. But it leaves the repo RED and has 3 junk scratch files. Fix exactly these things, nothing else.

TASK 1 — the phpstan failure. `vendor/bin/phpstan analyse --level=5` currently fails with 1 error at src/Teleframe/Ingest/MirrorUpdateIngester.php:101, return.type: the method's docblock declares an `emit` key (shape `array{routed, dispatched, listeners_ran, scheduled, outcome}|null`) but the returned array has no `emit` key — it ends at `'emit_scheduled' => $emitScheduled`. An audit confirmed `grep -n "'emit'"` returns nothing in that file, so the richer array computed by `emitOutcome()` is threaded in and then dropped. The interrupt cut exactly there.

Decide the correct fix yourself after reading the file and its callers:
- If the `emit` key is genuinely part of the contract callers need, add it to the returned array.
- If it is vestigial and the docblock overstates the contract, fix the docblock instead.
Prove which is right by finding who consumes this return value — do not guess. If no caller reads `emit`, say so and take the honest option, but note that dropping a computed value the lane deliberately built is a silent-loss risk of exactly the class this repo is hunting, so weigh that explicitly in one line.

TASK 2 — delete exactly these three junk scratch artifacts (an audit confirmed all three are junk; you are authorized to remove ONLY these):
- /home/me/Documents/projects/teleframe/a.txt — 2471-line bare TL schema dump, duplicated, unreferenced
- /home/me/Documents/projects/teleframe/f.txt — 2410-line near-identical copy, scratch
- /home/me/Documents/projects/teleframe/schema/schema — a symlink pointing at its own parent (a loop); remove the symlink with `rm` (NOT `rm -r`, which would follow it). Verify src/Schema/schema is untouched afterwards.

Do NOT delete anything else untracked. In particular these are REAL residue and must survive: src/Laravel/Console/ReindexSearchCommand.php, src/Teleframe/Passport/PassportCredentialsVerifier.php, the widen_bytes_columns migration, docs/agent-registry.md, docs/schema/decomposition-footprint.md, and every test file.

Verify, quoting real output:
- timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Ingest
- timeout -k 5 300 vendor/bin/phpunit tests/Ingest/RoutingEventGatewayTest.php
- timeout -k 5 30 git status --short
Note: the full tests/Ingest suite STALLS on this machine and does so on clean HEAD too — it is pre-existing and NOT your problem. Run the single named test file, not the whole directory.

HARD RULES: Never hand-edit @generated artifacts — src/Schema/schema/methods-*.json and src/Schema/schema/sources/*.tl are pipeline-generated. Zero regex is absolute in src/Teleframe and src/Core. Do NOT touch src/Laravel/**, src/Core/**, src/Schema/**, composer.json, tests/Schema/**, tests/Core/**, tests/Backup/** — other lanes are editing those right now. Every command needs `timeout -k 5 <secs>`. Do not commit.

Return: which fix you chose for task 1 and why (2 lines), confirmation the 3 files are gone and src/Schema/schema intact (1 line), then per-command exit code + last 3 lines.

I'll start by reading the file and its callers.

No caller reads `emit` — but the lane deliberately built `RoutingEventGateway::emitOutcome()` (+321 lines) and this layer explicitly calls it instead of `emit()` with the comment "the richer array is carried ALONGSIDE it, never in place of it". The docblock is the contract; the interrupt cut the return statement. Adding the key.

**Task 1 — chose to ADD the `emit` key.** No caller reads it today (`grep -rn "\['emit'\]" src/ tests/` → empty; the one production caller, `MirrorIngesterFactory::mergeClueReports()`, folds only `inserted` + `TfIngestClue::buckets()`), but the lane deliberately built `RoutingEventGateway::emitOutcome()` (+321 lines) and this layer calls it *instead of* `emit()` with the inline promise "the richer array is carried ALONGSIDE it, never in place of it" — the docblock is that promise's written form, so weakening it is the loss, not the fix. Weighing it explicitly: dropping it would be silent-loss of the exact class this repo hunts, because the layer that can compute those four facts is the only one that ever could, and nothing downstream can ask it again.

**Task 2** — all three junk artifacts removed (`a.txt`, `f.txt`, `schema/schema` all `No such file or directory`); `src/Schema/schema` intact with its 6 entries incl. both `methods-*.json` and `sources/`. All real residue survived: `ReindexSearchCommand.php`, `PassportCredentialsVerifier.php`, the `widen_bytes_columns` migration, `docs/agent-registry.md`, `decomposition-footprint.md`, all test files.

```
vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Ingest   → exit 0
  [OK] No errors

vendor/bin/phpunit tests/Ingest/RoutingEventGatewayTest.php               → exit 0
  OK (14 tests, 68 assertions)

git status --short                                                        → exit 0
  ?? docs/agent-registry.md
  ?? docs/schema/decomposition-footprint.md
  ?? src/Laravel/Console/ReindexSearchCommand.php
  ?? src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php
  ?? src/Teleframe/Passport/PassportCredentialsVerifier.php
  ...
```

Diff to source: one added key `'emit' => $emit,` with a comment —6 lines in `src/Teleframe/Ingest/MirrorUpdateIngester.php` only. Nothing committed. (The three extra `M tests/App|tests/Backup|tests/Laravel` entries in the final status are other lanes editing concurrently, not me.)
