# Redis-two live hot-reload proof — 2026-09-22

Deliverable for Cycle-5 item 3: an operator toggling one peer `store_only ↔
act_on` in the `tg_update_routing` table hot-swaps a **running** router
(covered by `MirrorIngesterFactoryRoutingCacheTest` + `tf_messages` mirror) by
refreshing the live `tg:routing:rules:{account}` Redis hash — **zero restart,
zero new RPC connection, zero reload channel side-effect observed**.

## Artifacts

- `tests/Ingest/HotReloadLiveTest.php` — the live-gated regression test.
  Skipped unless `TF_REDIS_TWO_LIVE=1` and a real Redis answers on
  `TF_REDIS_TWO_DSN` (same opt-in convention as `VaultTerminalLiveTest`).
- `bin/live-hot-reload-proof.php` — the headless plain-PHP proof harness
  (production deps only: laravel/framework Capsule + illuminate redis +
  predis, no testbench/phpunit), driving **the same assertion loop**.
- Dedicated namespace to guarantee no real-account pollution:

  | key | value |
  | --- | --- |
  | account | `999999001` |
  | peer | `3:42424242` (channel) |
  | hash | `tg:routing:rules:999999001` |
  | DB | isolated sqlite (in-memory in the phpunit run; temp file in the harness) |

## How to run

```bash
# needs the operator's real Redis with auth (address + password live in the
# app's environment, not the repo). The DSN is parsed at runtime; the
# password is never written into any committed file.

# harness (headless):
TF_REDIS_TWO_DSN="redis://:PASSWORD@127.0.0.1:6379" \
    php bin/live-hot-reload-proof.php
# exit 0 = PASS, non-zero + failing step otherwise

# phpunit gate:
TF_REDIS_TWO_LIVE=1 TF_REDIS_TWO_DSN="redis://:PASSWORD@127.0.0.1:6379" \
    vendor/bin/phpunit tests/Ingest/HotReloadLiveTest.php

# no env at all ⇒ phpunit reports the test as SKIPPED, the harness still
# tries the default tcp://127.0.0.1:6379 and must be stopped by Ctrl-C/ping
# when Redis is gated.
```

## The live gesture under test

1. **Seed** `act_on` for the peer via `UpdateRoutingRule::create(...)` — the
   provider-registered `RoutingSettingsObserver` (real code path,
   `TeleframeServiceProvider::boot`) refreshes the live hash and re-publishes
   `tg:bus:reload` (`StreamSchema::RELOAD_CHANNEL`).
2. **Router** (the `UpdateRouter` seam the daemon builds via
   `MirrorIngesterFactory::build` — `new UpdateRouter(DB::connection(), $cache)`)
   answers `act_on`; a mirror `tf_messages` row is stored and the
   `UpdateStored` event is dispatched.
3. **Operator flips** the DB row to `store_only` via the model — observer
   re-refreshes the live hash.
4. **The SAME router instance** now answers `store_only`; a second mirror row
   is still stored but `UpdateStored` is **no longer dispatched** (event
   stream switched — the "Redis two" requirement, no restart).
5. **Proven the answer comes from the hash**: the DB row is deleted via the
   query builder (deliberately bypassing the model observer so the hash stays
   warm); `explicitMode()` still returns `store_only` — a DB fallback read
   would return `null`. The hash field `3:42424242` itself still holds
   `store_only`.

## Observed run (2026-09-22, real Redis, harness)

```
== Redis-two live hot-reload proof — account 999999001, redis redis://:…@127.0.0.1:6379
  ✓ isolated sqlite source-of-truth ready (/tmp/…/teleframe-hot-reload-…)
  ✓ live Redis reachable at redis://:…@127.0.0.1:6379
  ✓ seeded act_on rule via UpdateRoutingRule (observer → live hash)
  ✓ router answers act_on (mode + explicitMode)
  ✓ flipped DB row to store_only via the model (observer → live hash)
  ✓ the SAME router instance now answers store_only
  ✓ answer comes from the live hash: DB row deleted, router still store_only

== REDIS-TWO LIVE HOT-RELOAD PROOF PASSED (zero restart, event stream switched) ==
```

phpunit gate run:

```
$ TF_REDIS_TWO_LIVE=1 TF_REDIS_TWO_DSN="redis://:…@127.0.0.1:6379" vendor/bin/phpunit tests/Ingest/HotReloadLiveTest.php
OK (1 test, 15 assertions)
```

## Cleanup verified

After the run the dedicated hash was confirmed gone and no residue keys were
left on the real Redis (`EXISTS tg:routing:rules:999999001 → 0`; neighbour
key `tg:routing:rules:42 → 0`). The isolated sqlite DB is dropped by the
harness / discarded with the testbench app.

## Notes drawn from the live environment

- Probe: the redis-cli DSN form used in the requirement sketch
  (`redis-cli -u tcp://…`) is invalid on redis-cli ("Invalid URI scheme" —
  redis-cli needs `redis://`); the working live probe is a predis ping
  through the production adapter (`RedisManager` → `connection()` →
  `command('ping')` → `PONG`), which is what the test/harness do first.
- The Redis gateway is auth-gated (`NOAUTH`) with ~1.2M keys (production
  data) → the sieve must be smarter than the gate itself: only the dedicated
  account namespace is ever touched.
- `LaravelRedisAdapter::subscribe()` deliberately throws for real pub/sub
  (no blocking subscribe inside an adapter) — publish is unit-pinned;
  the reload channel's *effect* is the hash refresh asserted on the router.