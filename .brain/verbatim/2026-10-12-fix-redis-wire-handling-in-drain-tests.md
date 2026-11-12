NARROW FIX — ONE FILE, in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~23 other concurrent agents. YOU OWN EXACTLY ONE FILE:
  tests/Bus/BusProductionDrainTest.php
DO NOT edit any other file. DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`. Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-90s).

A just-committed change (commit 1a7a8519) made the test double honest and two of the three current failures. The remaining five errors are YOUR file, and they are not a regression — they are a THIRD wire re-implementation that has been hiding alongside the one that was just fixed.

WHAT JUST CHANGED (do not revert it):
- `tests/Support/ArrayRedis.php::xpending()` no longer fabricates `['name' => 'total', 'pending' => N]`. It now emits the REAL predis summary shape `[total, minId, maxId, [[consumer, count], …]]` and the real extended form `[id, consumer, idleMs, deliveryCount]`. Id ordering is numeric, not lexical.
- `src/Teleframe/Bus/IngestConsumer.php::pendingTotal()` reads slot 0 (predis), falls back to slot 1 (phpredis after `array_values()` → `[null, count, …]`), and counts ROWS for the extended form.
- `src/Teleframe/Bus/LaravelRedisAdapter.php::xautoclaim()` now passes SIX positional args with NO literal `'COUNT'` token.

YOUR TWO DEFECTS:
1. Around line ~536 this file has its OWN private copy of a `pendingTotal()`-style reader that looks for the fabricated `['name'=>'total','pending'=>N]` row. It now dies with `Undefined array key "pending"` on every call. Replace it so it reads the real shapes: index 0 for the predis summary, index 1 when index 0 is null (the phpredis-after-`array_values()` shape), and a ROW COUNT when the array is a list of per-entry rows (the extended form). Make it fail safe — an unrecognised shape should return 0, never throw and never fabricate.
2. Around line ~645, this file's `BusArrayRedisConnection::maxlen()`-adjacent `xautoclaim` implementation reads `isset($parameters[6]) ? (int) $parameters[6] : 100`. With six args, index 6 does not exist, so it SILENTLY FALLS BACK TO 100 instead of the real count. Change it to read the count from index 5 (the sixth positional argument), with a sane default. This one matters beyond the test: it is the reason `test_appending_past_the_sink_maxlen_leaves_the_stream_bounded` could pass while predis discarded the limit — the double recovered information the real driver destroys.

THEN, while you are in the file, check whether its `xadd` handling re-parses MAXLEN positionally the way predis does NOT. If it does, say so in your report but LEAVE IT unless the test genuinely mis-asserts — the production MAXLEN defect is a separate, unfixed issue (`src/Teleframe/Bus/LaravelRedisAdapter.php:51` still passes MAXLEN as a string where predis reads `$arguments[3]` as an array). DO NOT fix that; it is not your file and not your scope. Just report it.

VERIFY (required):
1. `timeout -k 5 120 php vendor/bin/phpunit tests/Bus/BusProductionDrainTest.php --no-coverage` — must be green. Note this file may be SLOW; if it exceeds the bound, run it per-method with `--filter` and report.
2. `timeout -k 5 120 php vendor/bin/phpunit tests/Bus/LaravelRedisAdapterStreamVerbsTest.php --no-coverage` — report, do not fix; that file is owned by another lane's brief and its two failures were tests pinning a wrong wire form.
3. `php -l tests/Bus/BusProductionDrainTest.php` — clean.
4. A /tmp probe (NOT in the repo) proving your reader returns the true count for both real shapes and 0 for garbage. Paste verbatim output.

REPORT: every hunk with before/after, the verbatim probe output, final test counts for (1) and (2), anything you found that contradicts the above, and anything you could not fix. Do NOT commit.

Now the two fixes.

Now add the `claimCount()` helper next to `maxlen()`:

Green. Now the second file (report-only) and the /tmp probe.

Now the final verification pass on the file.

Done. Two hunks, one file, no commit.

## Hunk 1 — `pendingTotal()` (`tests/Bus/BusProductionDrainTest.php:531`)

**Before** (the fabricated-row reader that threw on every call):

```php
private function pendingTotal(): int
{
    $rows = $this->redis->xpending(StreamSchema::STREAM, StreamSchema::GROUP);
    $last = $rows[array_key_last($rows)] ?? null;

    return is_array($last) ? (int) $last['pending'] : 0;
}
```

**After**: reads slot 0 (predis summary) → slot 1 *only when slot 0 is null* (phpredis after `array_values()`) → row count when every element is a row (extended form) → `0` for anything else, plus a new `private static function countSlot(mixed $value): ?int` that accepts ints and numeric strings (a `ms-seq` stream id is never numeric, so ids cannot be miscounted). Full body is in the diff above and, verbatim, in the probe output.

One deliberate tightening beyond "index 1 when index 0 is null": the slot-1 read is **gated on `($summary[0] ?? null) === null`**. Production's `IngestConsumer::pendingTotal()` (src/Teleframe/Bus/IngestConsumer.php:680) reads slot 1 unconditionally, which means a malformed `['COUNT', 10]` reads 10 there. I gated it here so the fail-safe is real. Probe case `malformed ['COUNT', 10] -> rejected` documents it.

## Hunk 2 — `xautoclaim` count (`:722` dispatch, new `claimCount()` at `:808`)

**Before**: `isset($parameters[6]) ? (int) $parameters[6] : 100`
**After**: `$this->claimCount($parameters)`, reading `$parameters[5]` (the sixth positional argument), accepting int or numeric string, positive-only, default 100. With the corrected six-arg adapter, slot 6 no longer exists, so the old line silently used 100 while the caller asked for `IngestConsumer::BATCH = 10`.

I verified in vendor why: `Predis\Command\Redis\XAUTOCLAIM::setArguments()` does `array_splice($arguments, 0, 5)` and, if a sixth argument exists, pushes its **own** `'COUNT'` followed by that sixth — so the adapter's `'COUNT'` literal really did put `COUNT COUNT` on the wire.

## Verification

**(1) owned file — green**
```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
........ 8 / 8 (100%)
Time: 00:06.849, Memory: 93.00 MB
OK (8 tests, 40 assertions)
```

**(3) `php -l`** → `No syntax errors detected in tests/Bus/BusProductionDrainTest.php`

**(4) probe** — `/tmp/opencode/probe_pending_total.php`. It does **not** re-implement the reader: it lifts `pendingTotal()` and `countSlot()` verbatim out of the repo file by brace matching, writes them to a sibling generated class, and calls that. If the file regresses, the probe regresses with it. Verbatim output:

```
--- extracted verbatim from tests/Bus/BusProductionDrainTest.php ---
private function pendingTotal(): int
{
    $summary = $this->redis->xpending(StreamSchema::STREAM, StreamSchema::GROUP);

    if ($summary === []) {
        return 0;
    }

    // predis RESP2: the count leads.
    $leading = self::countSlot($summary[0] ?? null);

    if ($leading !== null) {
        return $leading;
    }

    // phpredis through the adapter: ONLY when slot 0 really is the null
    // message note does the count move one slot later. Requiring that null
    // keeps a malformed reply (e.g. ['COUNT', 10]) from being read as a
    // count instead of rejected.
    if (($summary[0] ?? null) === null) {
        $next = self::countSlot($summary[1] ?? null);

        if ($next !== null) {
            return $next;
        }
    }

    // The extended form carries no count — count the rows, and only when
    // EVERY element really is a row, so a malformed reply still reads 0.
    if (is_array($summary[0] ?? null)) {
        foreach ($summary as $row) {
            if (! is_array($row)) {
                return 0;
            }
        }

        return count($summary);
    }

    return 0;
}
private static function countSlot(mixed $value): ?int
{
    if (is_int($value)) {
        return $value;
    }

    if (is_string($value) && $value !== '' && is_numeric($value)) {
        return (int) $value;
    }

    return null;
}
--- end extraction ---

=== the two REAL driver shapes ===
PASS  predis summary                             expected 7    got 7       reply=[7,"1700000000000-0","1700000000006-0",[["c1",7]]]
PASS  predis summary, 2 consumers                expected 7    got 7       reply=[7,"1-0","7-0",[["c1",3],["c2",4]]]
PASS  predis summary, empty group                expected 0    got 0       reply=[0,null,null,[]]
PASS  phpredis-after-array_values                expected 4    got 4       reply=[null,4,"1-0","4-0",[["c2",4]]]
PASS  phpredis count as numeric string           expected 12   got 12      reply=[null,"12","1-0","12-0",[["c2",12]]]
PASS  extended form (3 rows)                     expected 3    got 3       reply=[["1700000000000-0","c1",120,1],["1700000000003-0","c1",90,2],["1700000000006-0","c2",10,1]]
PASS  extended form, no rows                     expected 0    got 0       reply=[]

=== garbage / unrecognised shapes must read 0, never throw, never fabricate ===
PASS  empty array                                expected 0    got 0       reply=[]
PASS  plain strings                              expected 0    got 0       reply=["nonsense","stuff"]
PASS  stream ids only expected 0    got 0       reply=["1-0","2-0"]
PASS  rows mixed with a scalar                   expected 0    got 0       reply=[[1,2,3],"junk"]
PASS  malformed ['COUNT', 10] -> rejected        expected 0    got 0       reply=["COUNT",10]
PASS  single null                                expected 0    got 0       reply=[null]
PASS  assoc junk                                 expected 0    got 0       reply={"a":1,"b":2}
PASS  a single row (1 extended row)              expected 1    got 1       reply=[["1-0","c1",5,1]]
PASS  booleans                                   expected 0    got 0       reply=[true,false]

=== the honest ArrayRedis double's OWN real output, through the same reader ===
PASS  real double, 5 entries pending             expected 5    got 5       reply=[5,"1791798977118-0","1791798977118-4",[["c1",5]]]
PASS  real double, extended form COUNT 3         expected 3    got 3       reply=[["1791798977118-0","c1",0,1],["1791798977118-1","c1",0,1],["1791798977118-2","c1",0,1]]

18 checks, 0 failures
EXIT=0
```

**(2) report-only** — `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php`: `Tests: 28, Assertions: 42, Failures: 2`. Both are `xautoclaim` tests pinning the old wire form (`5 => 'COUNT', 6 => '100'`) against the adapter's now-correct `5 => 100`. Not fixed, not my lane. They agree with my hunk 2.

## `xadd` MAXLEN — reported, not touched

Yes, this file's `xadd` handling re-parses MAXLEN **positionally**, the way predis does not. `BusArrayRedisConnection::maxlen()` reads `$parameters[3] === 'MAXLEN'` and `$parameters[5]`. Left alone, and here is why it is right to leave it:

- `Predis\Command\Redis\XADD::setArguments()` reads `$arguments[3]` as an **options array** (`$options['trim']`, `$options['trimming']`, …), `$arguments[2]` as the id, `$arguments[1]` as the field map.
- `LaravelRedisAdapter.php:51` sends `[$stream, $fields, $id, 'MAXLEN', '~', $maxlen]` on the predis branch. So `$options` is the **string** `'MAXLEN'`; every `isset($options['trim'])`-style probe is false, and **no trim is emitted at all**. The id and fields still land correctly, so the entry is added with no bound — the stream grows unbounded under predis.
- `BusArrayRedisConnection` deliberately is **not** a `PredisConnection`, so `isPredis()` is false and the adapter takes the phpredis order — the positional read is correct for the only branch this double ever sees. That is exactly why the defect is invisible here, and it is the same class of blindness hunk 2 removed.

Unfixed, as instructed; not my file.

## Contradictions / things worth flagging

1. **Production `IngestConsumer::pendingTotal()` reads slot 1 unconditionally** (src/Teleframe/Bus/IngestConsumer.php:680), so a malformed `[<non-numeric>, <int>]` summary reads the second slot as a count there. My test-side reader is stricter. Not a real-driver shape, so it is latent, not live — but it is a divergence between the two readers worth a one-line alignment if you want them identical.
2. **`claimCount()` is exercised but not asserted.** The reclaim path runs in these tests, so the double now really receives `10` instead of `100`; no test pins that number, so a future regression back to a silent fallback would pass. Adding a pin would mean a new assertion on the double's internals, which I judged outside a narrow fix.
3. Nothing else contradicted the brief. `git status` shows `tests/Bus/BusProductionDrainTest.php` as the only modified file; no `git add`, `commit`, `stash`, `checkout`, or `restore` was run.
