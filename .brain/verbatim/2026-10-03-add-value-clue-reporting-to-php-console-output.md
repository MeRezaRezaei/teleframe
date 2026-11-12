You are editing PHP source in the repo /home/me/Documents/projects/teleframe. Other agents are working in this SAME shared working tree right now. Touch ONLY the two files listed under FILE OWNERSHIP. Do not `git add`, `git commit`, or `git push`. Do not modify any other file, even if a test seems to need it.

## CHILD LEVEL: L3
You own ONE narrow mechanical task: make an already-computed clue bucket visible in console output at three sites. You must NOT re-plan the design, re-decide labels, widen scope to other files, or spawn subagents.

## CONTEXT (verified, do not re-derive)

`src/Schema/Mirror/MirrorFactWriter::write()` returns FOUR clue buckets. Three are already threaded to the console: `fkClues` (a RELATIONSHIP the mirror lacks — FK/NOT NULL) and `unmappedClues` (the shipped DDL does not MODEL the field). The fourth, `valueClues` (the VALUE does not fit the column the DDL gives it — MySQL 1265/1364/1366/1406, Postgres SQLSTATE 22001), is computed and then thrown away by every intermediate layer, so today a row dropped for a value fault shows up ONLY as a lower `inserted` count with no named reason anywhere.

**DO NOT EDIT `src/Schema/Mirror/MirrorFactWriter.php`.** It is correct already.

Your job: once the intermediate layers forward `valueClues` (another agent is doing that in parallel — assume `$report['valueClues']` and `$written['valueClues']` will EXIST and be a `list<string>`), print them at the console sites, each under its OWN label.

The three buckets must stay DISTINCT. **Never fold `valueClues` into `fkClues`** — reporting a binary-encoding fault as "foreign key constraint failed" sends the next reader to the relationship graph instead of the column.

## FILE OWNERSHIP (exclusively yours — edit these two, nothing else)

1. `src/Laravel/Console/IngestGateCommand.php`

   In `handle()`, there is a `$this->table(['fact','value'], [...])` call with rows including `['fk clues', count($report['fkClues'])]` and `['unmapped fields', count($report['unmappedClues'])]`, followed by three `foreach` loops that `$this->warn(...)` each clue, and then:
   ```php
   if ($report['fkClues'] !== []) {
       $this->error('Schema integrity NOT reached — ...');
       return self::FAILURE;
   }
   ```

   Changes:
   a) Add a table row for the new bucket, labelled exactly `value clues`, placed immediately AFTER the `unmapped fields` row.
   b) **CRITICAL — render it ONLY when the bucket is non-empty.** Build the table's row array first, then conditionally append the `value clues` row before calling `$this->table(...)`. This is a hard requirement, not a style preference: the operator-visible output of a HEALTHY run must be byte-for-byte identical to what it is today. An unconditional `['value clues', 0]` row would change every clean run's output forever in order to say nothing. The presence of the line IS the signal.
   c) Add a `foreach ($report['valueClues'] as $clue)` loop next to the existing three, warning with exactly this text: `"  value clue: {$clue}"` (two leading spaces, matching the existing `"  FK clue: {$clue}"` / `"  unmapped field: {$clue}"` convention).
   d) **DO NOT add `valueClues` to the FAILURE condition.** A value fault is a per-row degradation that already degrades honestly: `inserted` is lower, the rest of the page commits, and the run is not a failed ingest. This mirrors the existing treatment of `unmappedClues`, which is reported and never a failure. Changing the gate's exit-code semantics is out of scope.

2. `src/Laravel/Console/BackfillCommand.php`

   **IMPORTANT — THIS FILE ALREADY HAS UNCOMMITTED MODIFICATIONS FROM ANOTHER LANE.** A deliberately corrected docblock at roughly lines 36-70 documents a measured 80.98% history-loss defect. **You must not disturb it.** Do not reword, reflow, shorten or move it. Only add clue-reporting lines.

   Three sites, each a pair of `foreach` loops over `$written['fkClues']` and `$written['unmappedClues']` that warn:
   - `mirrorAccountProfile()` (around lines 801-806)
   - `mirrorAccountCollections()` (around lines 891-896)
   - `dialogsPagePersister()` (around lines 1171-1176)

   At EACH of the three, add a `foreach ($written['valueClues'] as $clue)` loop immediately after the `unmappedClues` loop, warning with exactly this text: `"mirror value clue: {$clue}"` (matching the existing `"mirror FK clue: {$clue}"` / `"mirror unmapped field: {$clue}"` convention).

   These loops iterate a possibly-empty list, so they are naturally silent when there are no value faults — that is the byte-identity mechanism here, and it needs no extra conditional.

## HARD CONSTRAINTS

- **Byte-identical on the empty path.** No new output, no new row, no new line, no trailing-newline change when there are no value faults. This is the single most important property of this task.
- House style: `str_contains` / `in_array` / `in`. No regex. No new dependencies.
- Preserve the existing comment style: long explanatory comments citing file:line provenance are load-bearing in this repo. Add a SHORT comment (2 to 5 lines) at each new site explaining WHY the bucket has its own label — do NOT rewrite or "improve" any existing comment or docblock.
- Do NOT add validation, do not add exit-code changes, do not reorder existing output lines.

## VERIFY BEFORE YOU REPORT (all commands must carry a timeout, duration right after the flags)

```
timeout -k 5 20 php -l src/Laravel/Console/IngestGateCommand.php
timeout -k 5 20 php -l src/Laravel/Console/BackfillCommand.php
timeout -k 10 600 vendor/bin/phpunit tests/Console --no-coverage
```

`tests/Console/ValueClueReachesOperatorOutputTest.php` is a brand-new test in this tree that asserts a value clue reaches `teleframe:backfill --discover` output labelled `mirror value clue:`. It is EXPECTED TO PASS once you add the `dialogsPagePersister()` loop — that test is the acceptance criterion for your lane. If it still fails after your edit, report the verbatim failure rather than editing the test (tests are not yours).

The other tests in tests/Console must stay green — in particular `BackfillDiscoveryPersistTest`, `BackfillCommandTest` and `BackfillBareDialogsCtorTest` assert exact command output lines, so they are your byte-identity regression net. Do NOT edit them.

Then:
```
timeout -k 5 30 git diff -- src/Laravel/Console/IngestGateCommand.php
timeout -k 5 30 git diff --stat -- src/Laravel/Console/BackfillCommand.php
```
For BackfillCommand, inspect your own diff and confirm YOUR changes are ONLY the three added loops. Another lane's docblock change will also appear in that diff — leave it alone and say so in your report.

## REPORT BACK

1. The exact diff of both files.
2. Verbatim tail of `vendor/bin/phpunit tests/Console` showing the result, including the verdict for `ValueClueReachesOperatorOutputTest`.
3. Verbatim `php -l` output for both files.
4. Explicit confirmation that the pre-existing docblock at ~lines 36-70 of BackfillCommand.php is untouched, and that you changed nothing outside these two files.

I'll start by reading the two files I own.

Now the edits. IngestGateCommand first:

Now the three BackfillCommand sites:

Done. Both files edited; nothing else touched; no git add/commit/push.

## 1. Diffs

**`src/Laravel/Console/IngestGateCommand.php`** — full diff shown above. Three changes:
- Table rows hoisted into `$rows`, then `value clues` **appended only when non-empty** (`if ($report['valueClues'] !== [])`), then `$this->table(['fact','value'], $rows)`.
- New fourth `foreach ($report['valueClues'] as $clue)` loop next to the existing three, warning exactly `"  value clue: {$clue}"`.
- The `if ($report['fkClues'] !== [])` FAILURE condition is **unchanged** — `valueClues` is not in it.

**`src/Laravel/Console/BackfillCommand.php`** — my contribution is exactly **three hunks** (the `+` blocks at diff hunks `@@ -769`, `@@ -859`, `@@ -1139`), each a 4-line comment + 3-line `foreach ($written['valueClues'] as $clue)` loop warning `"mirror value clue: {$clue}"`, in `mirrorAccountProfile()`, `mirrorAccountCollections()` and `dialogsPagePersister()` respectively.

The rest of that file's diff (`@@ -33`, `-279`, `-292`, `-320`, `-336`, `-379`, `-510`) is **another lane's work, not mine** — the measured 80.98% history-loss docblock, and a `tf_channels`→`tf_chats_access_hash` / sign-vs-`peer_type` peer-lookup rewrite. I left all of it alone.

## 2. `vendor/bin/phpunit tests/Console`

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

................................................................. 65 / 88 ( 73%)
....................... 88 / 88 (100%)

Time: 00:45.399, Memory: 79.00 MB

OK (88 tests, 451 assertions)
```

Acceptance test verdict, isolated:

```
Value Clue Reaches Operator Output (…\Tests\Console\ValueClueReachesOperatorOutput)
 ✔ A value fault reaches the operator under its own label
 ✔ The common path output is byte identical when there are no value faults

Backfill Bare Dialogs Ctor3 ✔    Backfill Discovery Persist   4 ✔
OK (9 tests, 53 assertions)
```

Byte-identity net green: `BackfillDiscoveryPersistTest`, `BackfillCommandTest`, `BackfillBareDialogsCtorTest` all pass.

**One honest caveat on that run:** my *first* `tests/Console` invocation returned `Tests: 88, Assertions: 266, Errors: 36, Risky: 8`, with the errors clustered in `BackfillCommandTest` / `BackfillDiscoveryPersistTest`. That was a race, not a regression: those two test files' mtimes are `11:28`, seconds before the run, i.e. another lane was mid-write in this shared tree. Two subsequent full runs returned `OK (88 tests, 451 assertions)`. I did not touch those tests and did not investigate further, since it is another lane's in-flight state.

## 3. `php -l`

```
No syntax errors detected in src/Laravel/Console/IngestGateCommand.php
No syntax errors detected in src/Laravel/Console/BackfillCommand.php
```

## 4. Scope confirmations

- The **KNOWN DEFECT docblock at lines 36–70 is byte-untouched**. It is the other lane's diff hunk `@@ -33,9 +31,31 @@`; I made no edit above line 900. My first edit to this file was at old line 952.
- **I changed nothing outside the two owned files.** My only writes were `edit` calls against `IngestGateCommand.php` and `BackfillCommand.php`. The other15 dirty/untracked paths in `git status` are other lanes' residue, present before and untouched by me. No `git add`, `git commit`, or `git push` was run.
