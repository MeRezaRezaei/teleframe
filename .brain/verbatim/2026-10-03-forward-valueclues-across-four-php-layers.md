You are editing PHP source in the repo /home/me/Documents/projects/teleframe. Other agents are working in this SAME shared working tree right now. Touch ONLY the four files listed under FILE OWNERSHIP. Do not `git add`, `git commit`, or `git push`. Do not modify any other file, even if a test seems to need it.

## CHILD LEVEL: L3
You own ONE narrow mechanical task: forward an existing return-array key through four layers. You must NOT re-plan the design, re-decide labels, widen scope to other files, or spawn subagents.

## CONTEXT (verified, do not re-derive)

`src/Schema/Mirror/MirrorFactWriter::write()` already returns FOUR keys — `inserted`, `fkClues`, `unmappedClues`, `valueClues`. `valueClues` is the bucket for "this VALUE does not fit the column the DDL gives it" (MySQL driver codes 1265/1364/1366/1406, Postgres SQLSTATE 22001).

**DO NOT EDIT `src/Schema/Mirror/MirrorFactWriter.php`.** It is correct already. Do not read-modify it.

Each of your four files REBUILDS a narrower array instead of forwarding the writer's, so `valueClues` is silently dropped. Your job is to add the key at each of those sites.

The three buckets name three DIFFERENT axes and must stay distinct — never fold `valueClues` into `fkClues`:
- `fkClues`       a RELATIONSHIP the mirror lacks (FK / NOT NULL)
- `unmappedClues` the shipped DDL does not MODEL the field
- `valueClues`    the VALUE does not fit the column the DDL gives it

## FILE OWNERSHIP (exclusively yours — edit these four, nothing else)

1. `src/Teleframe/Ingest/MirrorResultIngester.php`
   - `ingest()` accumulates `$written['fkClues']` into `$clues` and `$written['unmappedClues']` into `$unmapped` (around lines 93-96), and returns a 3-key array at line 99.
   - Add a `$values = []` accumulator, accumulate `$written['valueClues']`, and add `'valueClues' => $values` to the returned array.
   - Update the `@return array{...}` phpdoc on `ingest()` to include `valueClues: list<string>`.

2. `src/Teleframe/Ingest/MirrorUpdateIngester.php`
   - `ingest()` returns a 6-key array at lines 74-81 including `'unmappedClues' => $write['unmappedClues']`.
   - Add `'valueClues' => $write['valueClues'],` and update the `@return` phpdoc shape.

3. `src/Teleframe/Ingest/MirrorChunkSync.php`
   - NOTE: this file is at `src/Teleframe/Ingest/`, NOT `src/Schema/Mirror/`. It exists.
   - `sync()` returns a 6-key array at lines 64-71.
   - Add `'valueClues' => $write['valueClues'],` and update the `@return` phpdoc shape.

4. `src/Laravel/MirrorIngesterFactory.php`
   - `buildResultRoute()`'s `@return` phpdoc (line 167) — add `valueClues: list<string>`.
   - `buildResultMirror()`: TWO sites.
     a) line 245, the NOT-ADMITTED early return `['mirrored' => false, 'inserted' => 0, 'fkClues' => [], 'unmappedClues' => []]` — add `'valueClues' => []`. This matters: the shape must be the same on both branches or every reader gets an undefined-key warning on the not-admitted path.
     b) lines 250-255, the rebuild — add `'valueClues' => $written['valueClues'],`.
   - `buildResultMirror()`'s `@return` phpdoc (line 233) — add `valueClues: list<string>`.
   - ALSO update the `@return` phpdoc at line 203 that documents the returned shape in prose.

## HARD CONSTRAINTS

- **Byte-identical on the empty path.** When there are no value faults, nothing about existing behaviour may change. You are only adding array keys that are empty in that case; do not add any conditional output, logging, or new side effect in these four files.
- House style: use `str_contains` / `in_array` / `in`. No regex. No new dependencies. `declare(strict_types=1)` already present — keep it.
- Preserve existing comment style: the codebase uses long explanatory docblocks that cite file:line provenance. Add a SHORT comment at each site explaining that the key must be forwarded because the layer rebuilds rather than forwards — 2 to 5 lines, not an essay. Do NOT rewrite, shorten, or "improve" any existing docblock or comment; several were deliberately corrected and their wording is load-bearing.
- Do NOT change `valueClues` handling in any way beyond forwarding it. Do not add validation, do not add it to any failure/exit-code condition, do not reorder existing keys.
- Leave `$written['inserted']` accounting exactly as it is.

## VERIFY BEFORE YOU REPORT (all commands must carry a timeout, duration right after the flags)

```
timeout -k 5 20 php -l src/Teleframe/Ingest/MirrorResultIngester.php
timeout -k 5 20 php -l src/Teleframe/Ingest/MirrorUpdateIngester.php
timeout -k 5 20 php -l src/Teleframe/Ingest/MirrorChunkSync.php
timeout -k 5 20 php -l src/Laravel/MirrorIngesterFactory.php
timeout -k 10 600 vendor/bin/phpunit tests/Ingest tests/Schema --no-coverage
```

The phpunit run must be green. If a test fails, it is YOUR regression — fix your own edit. Do not "fix" it by editing a test file (tests are not yours).

Then run:
```
timeout -k 5 30 git diff --stat -- src/Teleframe/Ingest/MirrorResultIngester.php src/Teleframe/Ingest/MirrorUpdateIngester.php src/Teleframe/Ingest/MirrorChunkSync.php src/Laravel/MirrorIngesterFactory.php
```
`src/Laravel/MirrorIngesterFactory.php` may show pre-existing modifications from another lane — that is expected. Make sure YOU only changed the clue-key sites; use `git diff` on that file and confirm your changes are confined to the four sites named above.

## REPORT BACK

1. The exact diff of each of the four files (`git diff` on each, the real lines you changed).
2. Verbatim tail of the phpunit run showing green.
3. Verbatim `php -l` output for all four files.
4. Confirmation that you changed nothing outside those four files.

I'll start by reading the four files I own.

Now file 2:

Now file 3:

Now file 4 — four sites:

Now verify — lint all four, then the suite.

One unintended byte change to revert — my edit added a trailing newline to `MirrorResultIngester.php`:

Re-running the suite against the exact final bytes (the newline revert touched the file):

Done. `valueClues` is now forwarded through all four layers.

## 1. The diffs

### `src/Teleframe/Ingest/MirrorResultIngester.php`
```diff
-     * @return array{inserted: int, fkClues: list<string>, unmappedClues: list<string>}
+     * @return array{inserted: int, fkClues: list<string>, unmappedClues: list<string>, valueClues: list<string>}
     public function ingest(ConnectionInterface $db, int $accountId, array $result): array
     {
         $inserted = 0;
         $clues = [];
         $unmapped = [];
+        // write() returns a FOURTH key — valueClues, the "this VALUE does not
+        // fit the column the DDL gives it" bucket, distinct from fkClues and
+        // unmappedClues. This layer REBUILDS a narrower array instead of
+        // forwarding the writer's, so the key must be re-added here or every
+        // value fault is dropped on the floor.
+        $values = [];
 
 foreach ($this->walker->collect($result) as $fact) {
@@
             $clues = [...$clues, ...$written['fkClues']];
             $unmapped = [...$unmapped, ...$written['unmappedClues']];
+            $values = [...$values, ...$written['valueClues']];
         }
 
-        return ['inserted' => $inserted, 'fkClues' => $clues, 'unmappedClues' => $unmapped];
+        // valueClues forwarded last: same axis as its writer-side key, kept out
+        // of fkClues/unmappedClues rather than folded into them.
+        return [
+            'inserted' => $inserted,
+            'fkClues' => $clues,
+            'unmappedClues' => $unmapped,
+            'valueClues' => $values,
+        ];
```
(`$inserted` accounting untouched; the file's original missing-trailing-newline is preserved.)

### `src/Teleframe/Ingest/MirrorUpdateIngester.php`
```diff
      *     unmappedClues: list<string>,
+     *     valueClues: list<string>,
      *     emitted: bool,
@@
             'unmappedClues' => $write['unmappedClues'],
+            // This return REBUILDS a narrower array rather than forwarding
+            // write()'s, so write()'s fourth key — valueClues, the "value does
+            // not fit the column the DDL gives it" axis — must be named here
+            // too or it is silently dropped by this layer.
+            'valueClues' => $write['valueClues'],
             'emitted' => $emitted,
```

### `src/Teleframe/Ingest/MirrorChunkSync.php`
```diff
      *     unmappedClues: list<string>,
+     *     valueClues: list<string>,
      * }
@@
             'unmappedClues' => $write['unmappedClues'],
+            // This return REBUILDS a narrower array rather than forwarding
+            // write()'s, so write()'s fourth key — valueClues, the "value does
+            // not fit the column the DDL gives it" axis — must be named here
+            // too or the gate loses every value fault on the chunk.
+            'valueClues' => $write['valueClues'],
         ];
```

### `src/Laravel/MirrorIngesterFactory.php` — all four sites
```diff
@@ buildResultRoute() @return (line 167)
-     * @return callable(array<string, mixed>, int): array{inserted: int, fkClues: list<string>, unmappedClues: list<string>}
+     * @return callable(array<string, mixed>, int): array{inserted: int, fkClues: list<string>, unmappedClues: list<string>, valueClues: list<string>}

@@ buildResultMirror() prose shape (line 203)
-     * `{mirrored: bool, inserted: int, fkClues: list<string>, unmappedClues: list<string>}` and writes
+     * `{mirrored: bool, inserted: int, fkClues: list<string>, unmappedClues: list<string>, valueClues: list<string>}` and writes

@@ buildResultMirror() @return (line 233)
-     * @return callable(string, array<string, mixed>, int): array{mirrored: bool, inserted: int, fkClues: list<string>, unmappedClues: list<string>}
+     * @return callable(string, array<string, mixed>, int): array{mirrored: bool, inserted: int, fkClues: list<string>, unmappedClues: list<string>, valueClues: list<string>}

@@ buildResultMirror() NOT-ADMITTED early return (line 245)
-                return ['mirrored' => false, 'inserted' => 0, 'fkClues' => [], 'unmappedClues' => []];
+                return ['mirrored' => false, 'inserted' => 0, 'fkClues' => [], 'unmappedClues' => [], 'valueClues' => []];

@@ buildResultMirror() rebuild (lines 250-255)
                 'unmappedClues' => $written['unmappedClues'],
+                // This callable REBUILDS a narrower array rather than forwarding
+                // the route's, so the route's valueClues — the "value does not
+                // fit the column the DDL gives it" axis — must be named here or
+                // it never reaches the caller. The not-admitted branch above
+                // carries the same key empty, so both branches share one shape.
+                'valueClues' => $written['valueClues'],
```
Existing comment text around the not-admitted branch is unchanged — only the array literal grew a key.

## 2. PHPUnit tail (green, exit 0)
```
....................................                    485 / 485 (100%)

Time: 01:22.759, Memory: 135.00 MB

OK, but some tests were skipped!
Tests: 485, Assertions: 19514, Skipped: 1.
EXIT=0
```
The 1 skip is pre-existing and unrelated. Re-run against the final bytes after the newline revert.

## 3. `php -l`
```
No syntax errors detected in src/Teleframe/Ingest/MirrorResultIngester.php
No syntax errors detected in src/Teleframe/Ingest/MirrorUpdateIngester.php
No syntax errors detected in src/Teleframe/Ingest/MirrorChunkSync.php
No syntax errors detected in src/Laravel/MirrorIngesterFactory.php
```

## 4. Scope
`git status --short` on the four owned paths shows only ` M` on those four; `git diff --stat` shows `4 files changed, 39 insertions(+), 7 deletions(-)`. No other file touched, no test file touched, nothing staged/committed/pushed, `MirrorFactWriter.php` untouched.

Two notes for the integrator:
- **I found and reverted one unintended byte change of my own**: my first edit to `MirrorResultIngester.php` appended a trailing newline (the file had none). Reverted; the file is byte-stable there now.
- **`MirrorIngesterFactory.php` had no pre-existing uncommitted modifications** — the whole14-line diff there is mine, confined to the four named sites. If another lane expected its own in-flight edits in that file, they are not present; worth checking that lane's state before it resumes.
