NARROW FIX — ONE FILE, in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~23 other concurrent agents. YOU OWN EXACTLY ONE FILE:
  tests/Bus/LaravelRedisAdapterStreamVerbsTest.php
DO NOT edit any other file. DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`. Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-120s).

TWO TESTS IN YOUR FILE ARE NOW RED. They are red because they pinned a BUG, not because anything regressed. Fixing them is the job.

WHAT CHANGED (commits 1a7a8519 and a19231a9 — do not revert):
`src/Teleframe/Bus/LaravelRedisAdapter.php::xautoclaim()` previously appended the literal `'COUNT'` to its argv:
    [$stream, $group, $consumer, (string)$minIdleMs, $start, 'COUNT', (string)$count]
predis's `XAUTOCLAIM::setArguments()` does `array_splice($arguments, 0, 5)` and then, only if a sixth argument exists, pushes its OWN 'COUNT' followed by that sixth. So the caller's literal 'COUNT' landed at `$arguments[0]` and the wire became:
    ["…","c1","60000","0-0","COUNT","COUNT"]
which Redis rejects. phpredis takes six positional args where the sixth is an int, so the string silently cast to 0.

The adapter now passes SIX positional arguments with the count as an INT and no 'COUNT' literal:
    [$stream, $group, $consumer, (string)$minIdleMs, $start, $count]

THE TWO RED TESTS:
  * test_xautoclaim_sends_the_same_argv_on_both_drivers
  * test_xautoclaim_honours_an_explicit_start_and_count
They assert the adapter's HANDED-OVER argv (the array the adapter passes to
`command()`), not the wire form. They currently expect index 5 === 'COUNT' and
index 6 === '100'. The correct expectation is index 5 === 10 (or whatever count the
test asks for), with exactly SIX elements and NO 'COUNT' literal.

YOUR JOB:
1. Update those two assertions to the corrected six-argument shape. Make them
   assert BOTH that there is no literal 'COUNT' token and that the count is the
   sixth argument — not merely that some index holds a number.
2. While you are there: this test class is the file that PINNED the defect, which
   is exactly why it needs a durable guard rather than a corrected constant. Add a
   test that feeds the adapter's argv through predis's OWN command class
   (`new \Predis\Command\Redis\XAUTOCLAIM()` then `->setArguments($argv)`) and
   asserts `getArguments()` produces the correct WIRE form. That test fails if the
   adapter ever regresses to passing a literal 'COUNT', and it is the check that
   was missing when this shipped green. If the class's `connection()` stubs
   `command()`, note that such a stub means predis's setArguments never runs — say
   so in your report.
3. DO NOT change any assertion about `xadd`/MAXLEN. That defect is still OPEN and
   unfixed: `LaravelRedisAdapter.php:51` passes MAXLEN as a string where predis
   reads `$arguments[3]` as an OPTIONS ARRAY, so no trim is emitted at all. If you
   notice the xadd assertions encode the wrong shape, REPORT it — do not "correct"
   them, because correcting them would make them red against an unfixed production
   defect.

VERIFY (required):
1. `timeout -k 5 120 php vendor/bin/phpunit tests/Bus/LaravelRedisAdapterStreamVerbsTest.php --no-coverage` — ALL GREEN, and report the final count.
2. `timeout -k 5 120 php vendor/bin/phpunit tests/Bus/LaravelRedisAdapterTest.php --no-coverage` — report (do not fix; live-Redis tests may skip).
3. `php -l tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` — clean.
4. Proof your new wire-form test actually bites: temporarily reintroduce the
   literal 'COUNT' IN THE TEST'S OWN COPY OF THE ARGV (not in production code —
    do NOT edit the adapter), run the test, show it FAILS, then revert. Paste both
    outputs.

REPORT: every hunk before/after, both phpunit counts, the mutation proof (failing
then passing), what you found about the xadd/MAXLEN assertions, and anything you
could not fix. Do NOT commit.

I'll start by reading the test file I own.

All 29 green. Now the mutation proof — reintroduce the literal `'COUNT'` in the test's own argv copy.

The mutation reproduces the exact production defect (`COUNT COUNT` on the wire). Reverting:

All green. Final diff of my file:

# REPORT

## Hunks changed (only `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php`)

**1. Import added** — `use Predis\Command\Redis\XAUTOCLAIM;` (needed by the new wire-form test).

**2. `test_xautoclaim_sends_the_same_argv_on_both_drivers`** — expected argv corrected from 7 elements ending `'COUNT','100'` to 6 elements ending `100`; plus a structural loop asserting `count()===6`, no case-insensitive `'COUNT'` token anywhere, and `$argv[5]` is the unquoted count. This catches "some index holds a number" regressions, not just the constant.

**3. `test_xautoclaim_honours_an_explicit_start_and_count`** — `'COUNT','10'` → `10`, plus the same three structural assertions (`count`, no `COUNT`, index5 is the *requested* count, not the default).

**4. NEW `test_xautoclaim_argv_expands_to_the_wire_form_predis_actually_sends`** — takes the argv the real adapter handed to `command()` and feeds it through `new XAUTOCLAIM` → `setArguments()` → asserts `getArguments() === [STREAM, GROUP, 'c2', '60000', '42-0', 'COUNT', 10]`.

**On your stub question — yes, and it is load-bearing:** `connection()` stubs `command()`, so predis's `setArguments()` never runs for any other test in this class. That is exactly why a wire-invalid argv was indistinguishable from a wire-valid one, and why this defect shipped green. The new test is the only one in the file that executes the real command class.

## Mutation proof

Inserted a literal `'COUNT'` into the test's own argv copy (production adapter untouched):

```
1) ...test_xautoclaim_argv_expands_to_the_wire_form_predis_actually_sends
predis supplies exactly one COUNT, immediately before the count
Failed asserting that two arrays are identical.
     4 => '42-0',
     5 => 'COUNT',
-    6 => 10,
+    6 => 'COUNT',
FAILURES! Tests: 1, Assertions: 1, Failures: 1.
```

That is the exact `COUNT COUNT` wire form from the production bug. Reverted, then:

```
OK (29 tests, 60 assertions)
```

## Verify results

1. `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` — **OK (29 tests, 60 assertions)**, 29/29.
2. `tests/Bus/LaravelRedisAdapterTest.php` — **6/6, all skipped** (live-Redis gate, no assertions run). Untouched, as instructed.
3. `php -l` — no syntax errors.
4. Mutation proof above (fail → pass).

## xadd/MAXLEN findings — NOT corrected, per instruction

The xadd assertions do encode the wrong shape, and I left them alone:

- `test_xadd_maxlen_emits_the_approximate_trim_on_both_drivers` (line ~93) asserts `['xadd', [STREAM, FIELDS, '*', 'MAXLEN', '~', 1000]]`. The comment claims "the integer is passed through unquoted (the driver stringifies argv)" — that is the assumption the open defect rests on.
- Per your report, predis's `XADD` reads `$arguments[3]` as an **options array**, so `'MAXLEN'` as a string never emits a trim. The assertion is currently a description of the adapter's intent, not of the wire.

Two things worth flagging to whoever fixes it:
- The phpredis branch (`[STREAM, '*', FIELDS, 'MAXLEN','~',1000]`) may well be correct — phpredis *does* want the literal. If so the two lines are not symmetric and the test name "on both drivers" is misleading.
- A predis wire-form test of the same shape I added for XAUTOCLAIM would catch this immediately; I did not add one, because asserting the *correct* wire form would necessarily go red against the unfixed adapter.

## Notes

- A concurrent agent rewrote my `new \Predis\Command\Redis\XAUTOCLAIM()` to an imported `new XAUTOCLAIM` while I was working. I kept their form (runs green) but flag it since I own this file nominally — you may want to confirm no other agent is editing it.
- Nothing committed. `git diff` above is the complete change set for my one file.
