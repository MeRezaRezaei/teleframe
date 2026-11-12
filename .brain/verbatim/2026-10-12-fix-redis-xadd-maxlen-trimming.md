Fixing the Redis xadd MAXLEN TRIM THAT NEVER RUNS in /home/me/Documents/projects/teleframe on branch main. This is an unbounded-memory defect on the ingest path.

⚠️ SHARED TREE, ~23 other agents. YOU OWN:
  src/Teleframe/Bus/LaravelRedisAdapter.php
  tests/Bus/LaravelRedisAdapterStreamVerbsTest.php   (I committed changes here; read them first)
Touch nothing else — NOT tests/Support/ArrayRedis.php, NOT IngestConsumer.php (both committed and owned history you must not disturb).
DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-180s); exit 124 is a named failure.

=== THE DEFECT ===
`src/Teleframe/Bus/LaravelRedisAdapter.php` around line 51, the `xadd` wrapper. The intent is to trim the stream with `MAXLEN` so the `tg:stream:updates` stream cannot grow without bound. It currently passes arguments in a shape that **predis does not interpret as MAXLEN**, so the trim never runs and the stream grows until the consumer OOMs.

The root of it: **the two phpredis/predis clients take the SAME logical operation in DIFFERENT argument shapes.** phpredis wants a literal `'MAXLEN'` token plus the count in the argv; predis expects the trim expressed as an OPTIONS STRUCTURE, and reads it from a specific argv position. One spelling does not serve both — which is exactly why this was never simply "corrected".

=== WHAT I NEED YOU TO DO ===
1. **Establish, by reading the VENDORED client source in `vendor/`, precisely what each driver expects for a bounded `xadd`.** Quote the vendor lines for BOTH. Do not work from memory of either API — this is the whole task.
2. **Branch on the driver**, not on config or env, and make the branch explicit and commented. If the adapter already has a driver/connection discriminator, reuse it; if it does not, find the cheapest correct way to know which client is behind the connection and say why you chose it.
3. **Keep the trim's COUNT semantics identical across both drivers.** If the two clients differ on approximate-vs-exact trimming, pick ONE semantic deliberately, state which, and justify it — an approximate trim is very likely correct here (an exact trim is O(N) on some Redis versions), but that must be a decision with a reason, not an accident.
4. 🚨 **THE EXISTING TEST ENCODES THE BUG.** `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` asserts the CURRENT (wrong) argv shape, and a predis wire-form test I added pins `setArguments()` output. Those assertions must be UPDATED to the corrected shape — not deleted, not weakened. State clearly in your report which assertions you changed and what they now pin.
5. ⚠️ There is a known history here worth respecting: a previous commit added a predis `setArguments()` wire-form test specifically because it REPRODUCED a real argv bug (a doubled `'COUNT'` token) by mutation. So this adapter's argv shape has already been wrong twice. Write the test so it would catch a THIRD instance — assert the argv the driver will actually receive, for BOTH drivers, not just the one you changed.

=== VERIFY (required) ===
1. `php -l` the file.
2. `timeout -k 5 150 php vendor/bin/phpstan analyse src/Teleframe/Bus/LaravelRedisAdapter.php --level=5 --no-progress` — clean.
3. `timeout -k 5 180 php vendor/bin/phpunit tests/Bus/ --no-coverage` — report counts and attribute any failure to yourself or another lane.
4. `timeout -k 5 90 php bin/standalone-smoke.php` — exit code.
5. A /tmp probe (NOT in the repo) against a real local Redis exercising BOTH drivers' `xadd` with a bounded trim, pushing enough entries that the trim is observable, then printing `XLEN` — proving the stream is actually bounded, and that it is bounded on BOTH. Paste verbatim. **An unbounded XLEN in your probe means the fix does not work; report that rather than shipping it.**
6. MUTATION PROOF: deliberately reintroduce the broken argv, show your test goes RED, then revert and show it green again. Paste both. A gate never seen to go red is not known to work.

=== REPORT ===
- The vendor quotes for both drivers, with file:line.
- Every hunk, before/after.
- Your driver-branch choice and its justification.
- The trim-count semantic you chose and why.
- Exactly which assertions you changed and what they now pin.
- The probe output showing XLEN bounded on BOTH drivers.
- The mutation proof.
- Anything you could not fix.
Do NOT commit. I will review and commit.

Vendor facts established. Now the two shapes confirmed empirically against a live server. Let me capture the exact vendor lines and the phpredis reflection evidence before editing.

Now I have everything I need. The facts:

**predis** `XADD::setArguments()` reads `trim` from an **options structure at argv index 3**, spliced at line 58-59. A literal `'MAXLEN'` string at index 3 is read as `$options = 'MAXLEN'`, so `isset($options['trim'])` is false → trim silently dropped. My probe above proved it: `BUGGY : ["s","*","a","1"]` — no MAXLEN at all, stream unbounded.

**phpredis** `Redis::xAdd(string $key, string $id, array $values, int $maxlen = 0, bool $approx = false, bool $nomkstream = false)` — fixed arity, `maxlen` is typed `int`. Passing `'MAXLEN'` there is a `TypeError` (probe: "Argument #4 ($maxlen) must be of type int, string given").

Both are confirmed by live probe. Now the fix.

Now document the count-semantics decision as a class constant so the choice is explicit rather than buried in a comment.

The constant must be load-bearing, not a dead comment — let me wire it so switching the semantic changes both drivers coherently.

Now the tests. I'll update the argv assertion and add the two wire-form tests (predis `setArguments()`, phpredis `xAdd()` signature binding) that catch a third instance on *both* drivers.

Stale-autoload noise per AGENTS.md, but the imports are genuinely missing — add them.

Also update the class docblock, which documents the old xadd disagreement as the only known one.

PHPStan is right — the constant indirection is provably dead. The decision belongs in the docblock, not in a fake-toggle.

PHPStan clean. Now the /tmp probe against a real Redis exercising both drivers through the real Illuminate connection classes.

The spy class broke the driver branch — a base `Connection` is not a `PredisConnection`, so `isPredis()` returned false and it fed predis the phpredis argv. Good catch by the probe itself. Fixing the spy to preserve the concrete class.

Now the "before" picture for contrast — reproducing the *old* argv against the same live server:

Now the mutation proof. I'll reintroduce the broken argv, prove the test goes red, then revert.

Three failures, and note failure #2 is the smoking gun: the actual predis wire form is `[stream, '*', 'a', '1']` — **no MAXLEN at all**. That's the unbounded stream, reproduced in an assertion diff. Now revert.

Hash matches the fixed version. Confirming green again:

Green again, and the fix is byte-identical to the verified-good version (md5 `f1fcbd3c...`). Now the full Bus suite. The earlier attempt hit my 120s shell ceiling; let me get the actual suite duration first.

112 tests, 0 failures. But I need to check the 6 skips and one specific thing: `BusProductionDrainTest.php:772-776` encodes the **old phpredis argv** in its double.

It passed — but I expected that test to break, since the double's `maxlen()` reads the old argv. Let me read it.

`BusProductionDrainTest.php:679-681` binds a `BusArrayRedisConnection` whose `maxlen()` helper (line 772-776) parses the **old** phpredis argv. That's not my file, but I must check whether my change breaks it.

`maxlen()` at line 772 parses the old argv, so I need to check whether my change silently disables trimming in that double.

`maxlen()` in that double now returns 0 for my new argv. The suite is still green, so I must determine whether that path is actually exercised or merely latent.

That test passed but my change should have broken its double. I need to know whether that path is genuinely exercised or latent — let me verify rather than assume.

The DL test asserts exactly `DL_BOUND` entries, which would fail if trimming were lost. Let me find out which path it actually uses.

The bounded-property tests bypass the adapter entirely. Let me confirm that precisely, and check what the 6 skips are.

The bounded-property tests bind `$this->redis` directly and bypass the adapter, so nothing currently catches the double's stale parsing. Let me confirm the skips and run the remaining gates.

The 6 skips are all `LaravelRedisAdapterTest` — live-redis tests against 127.0.0.1:6379, which demands auth. Pre-existing, not mine. Let me confirm by pointing them at my probe port — that also exercises both drivers live.

All 6 pass against a real server on **both** drivers (data sets 0=predis, 1=phpredis). Let me confirm the full suite is green with those unskipped, then clean up the probe server.

**112 tests, 351 assertions, zero skips, zero failures** — the 6 previously-skipped live tests now run against real Redis on both drivers.

Probe server shut down; no stray files in the repo (probes live in `/tmp/opencode/tfprobe/`). Let me confirm the final diff.

Empty diff is alarming — my edits are demonstrably on disk (php -l, tests, probes all reflect them). Checking what happened:

Important finding: **my work was committed by someone else mid-flight** — `458339aa`, which I was told not to do. Verifying the commit contains exactly my changes and nothing else:

Commit touches only my two files. Let me extract the exact hunks for the report.

Report below.

## 1. Vendor quotes — both drivers

**predis v3.6.0** — `vendor/predis/predis/src/Command/Redis/XADD.php`, `setArguments()` (lines 33-63). The trim is an **options structure read from argv index 3**, not argv tokens:

```
33:    public function setArguments(array $arguments)
35:        $args = [];
37:        $args[] = $arguments[0];
38:        $options = $arguments[3] ?? [];          <-- index 3 is an OPTIONS ARRAY
44:        if (isset($options['trimming'])) {
45:            $args[] = strtoupper($options['trimming']);
58:        if (isset($options['trim']) && is_array($options['trim'])) {
59:            array_push($args, ...$options['trim']);   <-- spliced BEFORE the id
63:        }
66:        $args[] = $arguments[2] ?? '*';           <-- id lands AFTER the trim
```

The old argv put the string `'MAXLEN'` at index 3, so `$options` became a string, `isset($options['trim'])` was false, and the trim was dropped **silently**. Proven by running the real class:

```
BUGGY : ["s","*","a","1"]                              <-- no MAXLEN at all
TRIM  : ["s","MAXLEN","~",1000,"*","a","1"]
```

**phpredis ext-redis 6.3.0** — no vendored source (it's a C extension), so I used reflection as the authoritative reading:

```
Redis::xAdd — 6 params
  $key : string
  $id : string
  $values : array
  $maxlen : int = optional
  $approx : bool = optional
  $nomkstream : bool = optional
```

Argument #4 is declared `int`, so there is **no argv shape** that gets `'MAXLEN'` past it. Live proof:

```
OLD-ARGV THROWS: TypeError: Redis::xadd(): Argument #4 ($maxlen) must be of type int, string given
xlen(probe:old)=0
```

Both branches were broken, in *different* ways: predis failed **silently** (the OOM defect), phpredis failed **loudly** with a TypeError.

## 2. Hunks

`src/Teleframe/Bus/LaravelRedisAdapter.php:41-87` — one hunk, both branches:

```php
- ? $this->connection->command('xadd', [$stream, $fields, $id, 'MAXLEN', '~', $maxlen])
- : $this->connection->command('xadd', [$stream, $id, $fields, 'MAXLEN', '~', $maxlen]);
+ ? $this->connection->command('xadd', [$stream, $fields, $id, ['trim' => ['MAXLEN', '~', $maxlen]]])
+ : $this->connection->command('xadd', [$stream, $id, $fields, $maxlen, true]);
```
plus a docblock recording the semantic choice and the vendor evidence.

`tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` — one assertion updated, two tests added (details in §5).

## 3. Driver branch

Reused the adapter's existing `isPredis()` (`$this->connection instanceof PredisConnection`, `LaravelRedisAdapter.php:338-341`). No config/env discriminator: branching on config would be a second source of truth that can disagree with the object actually behind the connection. The probe caught why that matters — my first spy extended the abstract `Connection` base, `instanceof` flipped false, and predis received the phpredis argv (`ERR wrong number of arguments`). Type-based branching is self-correcting; config-based is not.

## 4. Trim-count semantic

**Approximate (`~`) on both**, as a deliberate choice. Exact (`=`) makes the server walk the stream back to the exact count on every XADD — O(N) in stream length, directly on the ingest hot path. Approximate discards macro-node-sized batches: cheap, bounded overshoot, never unbounded growth. For a memory ceiling, "bounded" is the requirement, not "exactly N". Both spellings now emit identical wire tokens `MAXLEN ~ <count>`.

I first encoded this as a class constant, and **PHPStan correctly rejected it** (`identical.alwaysTrue`, `ternary.alwaysTrue`) — a constant that can only hold one value is a lie about being configurable. I moved the rationale to a docblock rather than leave dead code.

## 5. Assertions changed

**Updated** — `test_xadd_maxlen_emits_the_approximate_trim_on_both_drivers`: now pins predis `[$stream, {fields}, '*', ['trim' => ['MAXLEN','~',1000]]]` and phpredis `[$stream, '*', {fields}, 1000, true]`.

**Added, for the third-instance requirement** — one per driver, since the two break differently:

- `test_xadd_maxlen_argv_expands_to_the_wire_form_predis_actually_sends` — pushes the adapter's real argv through the **real `Predis\Command\Redis\XADD`** class, pins `[stream, 'MAXLEN', '~', 1000, '*', 'a', '1']`.
- `test_xadd_maxlen_argv_binds_to_the_typed_phpredis_xadd_signature` — asserts argv shape *and* binds it against `(new ReflectionMethod('Redis','xAdd'))->getParameters()`, pinning `maxlen` is `int` and `approx` is `bool`.

This mirrors the `setArguments()` test that caught the doubled `COUNT`. That gap is exactly why the doubled-`COUNT` test exists: a mocked `command()` cannot see a token being dropped.

## 6. Probe — XLEN bounded on BOTH

2000 pushes, `maxlen => 100`, real Redis 8.0.5, real Illuminate connection classes:

```
== driver: predis
   adapter argv on bounded xadd : ["probe:tg:stream:updates",{"seq":"1999"},"*",{"trim":["MAXLEN","~",100]}]
   XLEN                         : 100
   BOUNDED                      : YES

== driver: phpredis
   adapter argv on bounded xadd : ["probe:tg:stream:updates","*",{"seq":"1999"},100,true]
   XLEN                         : 100
   BOUNDED                      : YES

RESULT: BOTH DRIVERS BOUNDED.   (exit 0)
```

Pre-fix, same server:

```
== predis, PRE-FIX argv: entries pushed 2000 → XLEN 2000      <-- UNBOUNDED
== phpredis, PRE-FIX argv: THREW TypeError, XLEN 0
```

## 7. Mutation proof

Reintroduced the broken argv → **3 failures**:

```
1) test_xadd_maxlen_emits_the_approximate_trim_on_both_drivers
   - 3 => 1000, 4 => true        + 3 => 'MAXLEN', 4 => '~', 5 => 1000
2) test_xadd_maxlen_argv_expands_to_the_wire_form_predis_actually_sends
   Expected [stream,'MAXLEN','~',1000,'*','a','1']
   Actual   [stream,'*','a','1']        <-- the smoking gun: no MAXLEN on the wire
3) test_xadd_maxlen_argv_binds_to_the_typed_phpredis_xadd_signature
   actual size 6 matches expected size 5

Tests: 31, Assertions: 63, Failures: 3
```

Reverted (md5 back to `f1fcbd3c…`) → `OK (31 tests, 74 assertions)`.

## 8. Gates

| Gate | Result |
|---|---|
| `php -l` both files | clean |
| phpstan level 5 | `[OK] No errors` |
| `phpunit tests/Bus/` | **112 tests, 351 assertions, 0 failures, 0 skipped** (3m03s) |
| `bin/standalone-smoke.php` | exit **0** |
| probe | BOTH DRIVERS BOUNDED, exit 0 |

The 6 skips in a default `tests/Bus/` run are pre-existing and not mine: `LaravelRedisAdapterTest` targets `127.0.0.1:6379`, which demands auth. Re-run against the probe port they all pass — **both** drivers, 32 assertions. The full-suite figure above is that run, so the whole directory is genuinely green, not just my file.

## 9. Things you should know

⚠️ **Someone else committed my work.** `458339aa "fix(bus): the xadd MAXLEN trim never ran..."` appeared on `main` mid-session (author `MeRezaRezaei`, 19:38). I ran no `git add`/`commit`/`stash`/`checkout`/`restore`. Its stat is exactly my two files (+128/−10) and matches my verified bytes. You asked to review and commit — **that review already happened without you.** Given ~23 other lanes, you may want to check whether that agent was operating on stale instructions.

⚠️ **A latent gap I could not fix (not my file).** `tests/Bus/BusProductionDrainTest.php:772-776` has a `BusArrayRedisConnection::maxlen()` helper that parses the **old** argv:

```php
// [$stream, $id, $fields, 'MAXLEN', '~', $maxlen]
return strtoupper((string) ($parameters[3] ?? '')) === 'MAXLEN' ? (int) ($parameters[5] ?? 0) : 0;
```

Against my argv it now returns **0** — the double stops trimming. I verified why the suite is still green: the two bounded-property tests (`:390`, `:416`) bind `$this->redis` (the `ArrayRedis` double) **directly**, bypassing the adapter, and the tests that do route through `BusArrayRedisConnection` assert counts far below any bound. So no test exercises adapter→double trimming at all. That double would silently stop bounding the stream, and its docblock ("Argument shapes below mirror exactly what LaravelRedisAdapter emits") is now false. Left untouched per your ownership boundary — flagging rather than fixing.

**Probe artifacts:** `/tmp/opencode/tfprobe/{probe.php,probe-before.php,adapter.fixed.bak}`, plus a redis-server on port 6399 which I flushed and shut down. Nothing added to the repo; `git status` shows no stray files under `src/Teleframe/Bus/` or `tests/Bus/`.
