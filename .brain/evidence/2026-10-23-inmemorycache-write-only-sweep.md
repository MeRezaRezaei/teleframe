# The replay-dedup store's leak: lazy expiry never bounds a write-only stream — Cycle 40 (2026-10-23)

## The defect

`.brain/verbatim-goals.md:3746` recorded it as the residual left after the TTL
fix:

> **`InMemoryCache` eviction is lazy**, so a lapsed key nobody reads stays in
> `$values`. Correctness is unaffected (`has`/`get` treat them as misses); a
> sweeper would need a clock seam the class deliberately lacks.

The residual understated it. `InMemoryCache` is the **shipped default** behind
`ReplayDedup` whenever the host binds no PSR-16 cache, and that consumer writes
one key per **distinct** update and only ever `has()`es the key of the update in
front of it:

```php
// src/Teleframe/Handler/Middleware/ReplayDedup.php:60-70
$key = self::KEY.':'.$update->accountId.':'.$update->updateId();
if ($this->seen->has($key)) { … return null; }
$this->seen->set($key, true, $this->ttl);
```

A distinct update's key is never looked up again, so `forgetIfLapsed()` is never
called for it. After its TTL it is a **miss**, but it is still physically in
`$values`. A daemon therefore grows one array entry per distinct update for its
whole life — the docblock's claim that lazy expiry *"keeps the registry from
growing without bound on a long-running daemon"* was false in exactly the
consumer the class ships behind.

The clock seam the residual said was missing already exists: the constructor
takes `?callable $now`, and `deadline()`/`forgetIfLapsed()` both use it. So the
sweep is a small, testable change rather than a design fork.

## The fix

`InMemoryCache` gained an amortised sweep:

- `SWEEP_THRESHOLD = 256` physical entries; below it the O(n) scan costs more
  than the garbage it removes.
- `set()` calls `sweepIfDue()` after storing. When `count($values) >= $sweepAt`
  it drops every entry whose expiry is `<= now`, then sets
  `sweepAt = max(SWEEP_THRESHOLD, 2 * count($values))`.
- The doubling means at least as many new writes as the surviving size are
  needed to pay for the next scan — amortised **O(1) per write**. If nothing
  could be swept (all keys immortal), the scan stops recurring instead of
  turning every write into a full walk.
- **Only lapsed entries are swept.** A `null`-TTL entry is never evicted
  (PSR-16), and a live TTL'd entry is untouched. This is not a revocation pass;
  a swept key was already a miss for `get()`/`has()`, so **no observable
  semantics changed**.
- The property docblock `@var array<string, int>` was corrected to
  `array<string, int|null>` — `deadline()` has always returned `null` for an
  immortal key, and PHPStan's `notIdentical.alwaysTrue` on the new `!== null`
  was reading the stale type, not a bug in the branch. The class docblock now
  states the real bound: lazy expiry per key, plus a sweep for the write-only
  stream, plus the immortal-key exception.

## Red proof

`$this->sweepIfDue()` removed from `set()` (the pre-fix behaviour):

```text
1) InMemoryCacheTtlTest::test_a_write_only_stream_of_lapsed_keys_is_physically_swept
a lapsed key nobody read must be swept, not merely reported missing
Failed asserting that an array does not have the key 'old-0'.

tests/Handler/InMemoryCacheTtlTest.php:280
FAILURES!
Tests: 1, Assertions: 2, Failures: 1.
```

Restored → the file is green.

## The two gates, in both directions

`test_a_write_only_stream_of_lapsed_keys_is_physically_swept`

- 300 distinct keys with a 10 s TTL, all lapsed, none re-read;
- precondition asserted: `old-0` is still physically present before the sweep
  window is crossed (proves the test is about lazy expiry, not about `has()`);
- 220 more writes cross the next threshold;
- `old-0` is physically gone, the physical store is **220** (live keys only, not
  520 written), and `new-219` still reads.

`test_the_sweep_never_drops_an_immortal_or_still_live_entry`

- 255 immortal keys + one short-TTL key, the short one lapses, then 300 more
  immortal writes cross the sweep;
- `immortal-0` and `immortal-b-299` still read; only the lapsed key is gone;
- a fresh live TTL entry survives a subsequent sweep inside its window.

## The neighbouring residual was STALE — measured, not argued

`.brain/verbatim-goals.md:3745` said:

> **The dispatcher's `FORWARD_CAP` is still not reached on the bus path.** …
> `ReplayDedup` kills a re-send one layer above the terminal.

That was true when the guard keyed every standalone update on a constant (the
pre-Goal-I mass-drop), because the map then held one key per account/constructor
and could never reach 1024. Goal I (`43cd235d`) made `forwardKey()` return a
per-payload identity (`u:<updateId>`), so every distinct bus update registers.

Measured, not assumed: `test_the_forward_registry_is_bounded_on_the_bus_path_
and_evicts_the_oldest` dispatches 1025 distinct bus updates through one
dispatcher and asserts:

- the physical `$forwarded` map is **exactly `FORWARD_CAP` (1024)** entries;
- after the deduplicator's window is advanced past, a re-send of the **evicted
  oldest** identity runs again (the FIFO eviction is real);
- a re-send of the **newest** identity still collapses.

Red proof — the cap branch removed from `rememberForwarded()`:

```text
1) DispatcherTest::test_the_forward_registry_is_bounded_on_the_bus_path_and_evicts_the_oldest
the FIFO cap must bound the registry on the bus path
Failed asserting that actual size 1025 matches expected size 1024.
FAILURES!
Tests: 1, Assertions: 3, Failures: 1.
```

Restored → `OK (1 test, 5 assertions)`. The residual should be read as closed:
the map is bounded, and the seen registry now has a sweep (above). No code
change was needed for this half; the ledger line was describing code that had
already been fixed by a later cycle.

## Gates

| Gate | Result |
| --- | --- |
| `vendor/bin/phpunit tests/Handler` | `OK (239 tests, 498 assertions)`, 6.8 s |
| `vendor/bin/phpunit tests/Handler/InMemoryCacheTtlTest.php tests/Handler/InMemoryCacheTest.php` | `OK (35 tests, 91 assertions)` |
| `vendor/bin/phpunit tests/Standalone/PlainPhpLoadTest.php` | `OK (35 tests, 115 assertions)` |
| `vendor/bin/phpstan analyse --level=5 src/Teleframe/Handler` | `[OK] No errors` (after the `int|null` docblock correction) |
| `php bin/standalone-smoke.php` | rc=0 |
| `php bin/scan-credentials.php` | rc=0, 6089 files, 1239/1239 commits, object set COMPLETE |
| `php bin/friction-gate.php --tier=fast` | 10 ran / 0 failed, 27.2 s (2 by-design skips) |

`tests/Handler` includes `CacheDifferentialTest`, which pins `InMemoryCache`
against `FilesystemCache` at the expiry boundary — it is green, which is the
differential half of "no observable semantics changed".

## Limits, stated rather than implied

- A store holding **only** immortal keys (`null` TTL) is still unbounded by
  design: PSR-16 says a null TTL never expires, and evicting those would be a
  silent correctness change. The bound this change buys is over TTL'd entries,
  which is what `ReplayDedup` and the send registries write.
- The bound is `SWEEP_THRESHOLD + keys written inside the current TTL window`,
  not a hard count: a genuine flood can legitimately hold more than 256 live
  keys. That is a time-bounded quantity, not a leak.
- The sweep is not a background timer. A store that goes idle keeps its last
  lapsed entries until the next `set()`; memory is bounded, not zeroed.
