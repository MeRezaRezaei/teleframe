Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY. You own exactly ONE file. No exceptions.

=== YOUR JOB: a shipped GATE is blind, so it fails a correct migration ===

The file `tests/Schema/MySqlDialPortabilityTest.php` contains a line-scanner class
`PortabilityScanner` (declared at the bottom of that same file, after the test class).
It enforces the MySQL identifier limit rule `MySQL-1059`: a foreign-key constraint name
must be <= 64 characters.

THE DEFECT, measured and reproduced:

    vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php
    1) ...::test_foreign_key_names_stay_within_64_chars
    2026_09_14_299999_create_tf_foreign_keys.php: line 88: [MySQL-1059] auto FK name
    'tf_messages_reply_markup_rows_buttons_account_id_id_parent_position_tf_reply_markup_buttons_row_fk_foreign'
    exceeds 64 chars — add ->name(...)

That migration is CORRECT. Line 88 reads:

    $table->foreign(['account_id', 'id', 'parent_position'], 'tf_reply_markup_buttons_row_fk')
        ->references(['account_id', 'id', 'position'])
        ->on('tf_messages_reply_markup_rows')
        ->cascadeOnDelete();

The name `tf_reply_markup_buttons_row_fk` (30 chars) is passed as the SECOND ARGUMENT of
`foreign()`. Verified against the framework source, this is honoured:
`vendor/laravel/framework/src/Illuminate/Database/Schema/Blueprint.php:752` `foreign($columns, $name = null)`
passes `$name` to `indexCommand('foreign', $columns, $name)`, and `Blueprint.php:1790`
does `$index = $index ?: $this->createIndexName($type, $columns)` — so a non-null `$name`
means NO auto name is ever generated. The generated SQL uses the explicit name.

The scanner misses it because `PortabilityScanner::nameArgument()` (around line 354) only
does `strpos($stmt, '->name(')`. It has no notion of the second-argument form. So it
falls through to computing the AUTO name (`$currentTable.'_'.implode('_', $columns).'_foreign'`)
for a constraint that was explicitly named — a false positive on correct code.

Note the repo already uses the OTHER legal form elsewhere:
`src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:244,253,262`
use `->name('fk_...')`. So BOTH forms are in the dial and only one is understood.

=== WHAT TO DO ===

Teach `PortabilityScanner` the second-argument form, so both spellings are understood:

- `->name('literal')`                                  (already handled)
- `->name($table . '_' . implode('_', $columns) . '_foreign')`  (existing best-effort eval — read `evaluateNameArgument()` and keep it working)
- `foreign([...], 'literal')`                          (NEW — the blind spot)
- `foreign('col', 'literal')`                          (NEW — single-column string form)
- `foreign([...])` with no name anywhere                (auto name — keep current behaviour)

The rule must still fire correctly when the EXPLICIT name is itself over 64 chars
(there is already a branch for that — do not weaken it).

Read the existing helpers (`parenArgument`, `evaluateNameArgument`, `foreignKeyColumns`)
and reuse them rather than writing a parallel parser. The scanner is deliberately
best-effort: when a name expression cannot be statically evaluated it must return
"no violation", never a guess. Preserve that.

=== PROOF YOU OWED (all three, quoted) ===

1. RED FIRST — show the failure exists before your fix:
   `timeout -k 5 300 vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php`
2. GREEN after — the real dial passes:
   `timeout -k 5 300 vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php`
3. THE GATE IS NOT JUST BLIND BUT HARMLESS-LOOKING — add a case to the EXISTING
   `test_scanner_flags_every_antipattern_in_a_fake_dial()`'s `contaminatedDial()` proving
   the scanner now RECOGNISES the second-argument form, in both directions:
   (a) an over-long explicit second-arg name IS flagged, and
   (b) a SHORT explicit second-arg name is NOT flagged (this is the exact false positive
       you are fixing — it must be pinned by a test, or the blindness returns silently).
   Then prove (a) and (b) by running that test.

Then run the suites your change can reach and quote the tail:
    timeout -k 10 900 vendor/bin/phpunit tests/Schema
    timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
    timeout -k 5 120 php bin/scan-credentials.php

Note `tests/Schema` also currently has 2 ERRORS in `tests/Ingest/MirrorDerivedKeyPlacesRowTest`
— NO, those are in tests/Ingest, NOT your file. You must NOT touch
`tests/Ingest/MirrorFactWriterPrimaryKeyGuardTest.php`, `src/Schema/Mirror/MirrorFactWriter.php`,
or `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` — another lane owns those.
If `tests/Schema` shows failures in files you do not own, REPORT them, do not fix them.

RULES:
- Repo hard rule: ZERO regex in `src/` outside the allow-list. `tests/` already uses
  `preg_match` freely (this file does), so the scanner may too. But if your fix would
  need regex in `src/`, it is wrong.
- Do not commit. Do not push. Leave the change in the working tree.
- Do not edit any file other than `tests/Schema/MySqlDialPortabilityTest.php`.

RETURN: the diff summary, and for EACH of the three proofs the exact command and its
verbatim output tail. If any proof does not pass, say so plainly — do not claim green
you did not observe.

I'll start by reading the file I own.

Now the RED proof — reproduce the failure before touching anything.

RED confirmed. Verifying the migration is indeed correct:

Diagnosis confirmed. Surveying every `foreign(` spelling in the real dial so the fix covers all shapes:

Root cause confirmed. Now the fix — teaching the scanner the second-argument form:

Now the two new helpers, reusing `parenArgument` rather than writing a parallel parser:

Also scoping `foreignKeyColumns` to the first argument — it currently swallows the name into the column list:

Now proof 2 — GREEN on the real dial:

Green. Now proof 3 — pinning the blindness in **both** directions so it cannot silently return:

Proof3 passes — but I must check assertion (b) actually **pins** anything. `fk_tfrl_overflow_named` would never appear in the *old* auto-name message either, so that assertion may be vacuous. Let me verify what the scanner really emits:

Exactly 3 — the correct three. Now let me prove the count pin actually **fails on the old code** (old scanner + this same fake dial):

Old = **4**, new = **3**. The extra one is the exact false positive (line 27: a 22-char name flagged as a 101-char "auto" name). So the count is the load-bearing pin — my `assertStringNotContainsString` alone was indeed vacuous. Strengthening it:

Now a mutation check — is the pin load-bearing? I'll disable only the new branch and confirm the test goes red:

Mutation → both tests fail; restored → green. Pins are load-bearing in both directions. Now the wider suites:

All green. Confirming I touched only my one file:

Done. All three proofs observed green, plus a mutation check proving the pins are load-bearing.

## Diff summary — `tests/Schema/MySqlDialPortabilityTest.php` only (+175/−6)

| Change | Where |
|---|---|
| `foreignSecondArgument()` — reads arg 2 of `foreign(...)`, both `['a','b'],'n'` and `'col','n'` | new, reuses `parenArgument` |
| `splitTopLevelArguments()` — splits on top-level commas only (quote/bracket/`()` aware) | new |
| `foreignKeyViolations()` — collects **both** explicit spellings (`->name()` and 2nd arg); fires if *either* exceeds64; returns early when any explicit name exists | `:311` |
| `foreignKeyColumns()` — scopes to the **first** argument; it previously folded a trailing constraint name into the column list (that is why the red message ended `..._parent_position_tf_reply_markup_buttons_row_fk_foreign`) | `:376` |
| `contaminatedDial()` — added (a) over-long 2nd-arg name, (b) 22-char 2nd-arg name on columns whose auto name is 85 chars | `:190` |
| `test_scanner_flags_every_antipattern_in_a_fake_dial()` — pins both directions **and** an exact count of 3 | `:139` |

Best-effort contract preserved: `evaluateNameArgument()` still returns `null` on any unevaluable expression, and a null evaluation is never a violation. The over-long explicit-name branch is unchanged in strength.

## Proof 1 — RED (before the fix)

```
timeout -k 5 300 vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php
```
```
1) …::test_foreign_key_names_stay_within_64_chars
FK constraint name over 64 chars:
2026_09_14_299999_create_tf_foreign_keys.php: line 88: [MySQL-1059] auto FK name
'tf_messages_reply_markup_rows_buttons_account_id_id_parent_position_tf_reply_markup_buttons_row_fk_foreign'
exceeds 64 chars — add ->name(...)
Tests: 6, Assertions: 13, Failures: 1.
EXIT=1
```

## Proof 2 — GREEN (real dial)

```
timeout -k 5 300 vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php
```
```
...... 6 / 6 (100%)
OK (6 tests, 16 assertions)
EXIT=0
```

## Proof 3 — the gate is recognised, in both directions

```
timeout -k 5 300 vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php --filter test_scanner_flags_every_antipattern_in_a_fake_dial
```
```
.                                                                   1 / 1 (100%)
OK (1 test, 6 assertions)
EXIT=0
```

Scanner output on the fake dial — exactly the3 correct names, the 22-char one absent:
```
line 18: [MySQL-1059] auto FK name 'tf_really_long_..._flag_foreign' exceeds 64 chars — add ->name(...)
line 32: [MySQL-1059] explicit FK name 'fk_really_long_explicit_name_over_sixty_four_chars_...' exceeds 64 chars
line 41: [MySQL-1059] explicit FK name 'fk_second_argument_explicit_name_over_sixty_four_chars_...' exceeds 64 chars
-- total: 71059: 3
```
Old scanner, same fake dial — **4**, the extra one being `line 27: …'tf_really_long_..._flag_fk_tfrl_overflow_named_foreign' exceeds 64 chars`, i.e. a 22-char name reported as a 101-char auto name. That is the false positive.

**Mutation check** (I disabled only `foreignSecondArgument` and restored it): `Tests: 6, Assertions: 14, Failures: 2` — both the real-dial test and the fake-dial test went red, so neither pin is vacuous. Worth noting: my initial `assertStringNotContainsString` **was** vacuous on its own (the old message names the invented auto name, never the real one); the `assertCount(3, …)` is what actually pins it.

## Reachable suites

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema        → OK (229 tests, 18514 assertions)   EXIT=0
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress → [OK] No errors   EXIT=0
timeout -k 5 120 php bin/scan-credentials.php           → PASS (2 receipted baseline exposures)  EXIT=0
```

No failures in `tests/Schema`, so nothing to report there. `tests/Ingest/MirrorFactWriterPrimaryKeyGuardTest.php` and `src/Schema/Mirror/MirrorFactWriter.php` were not touched by me; `git status` shows the latter no longer modified, which is the other lane's business. Uncommitted, unpushed, in the working tree.

One judgement call I made without asking, recorded here: I tightened `foreignKeyColumns` rather than leaving it over-collecting. It is unreachable for the auto-name path (that branch only runs when no explicit name exists), so this cannot weaken the gate — and I verified it against every `foreign()` spelling in the real dial (`['a','b']` and `'account_id'` forms both yield identical column lists).
