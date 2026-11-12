You are an L3 READ-ONLY investigator in the repo /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto package called "teleframe").

CONTEXT: A hunt for "test-fidelity defects" — production defects that survived because a TEST DOUBLE lies about the shape of the thing it fakes. Already confirmed, for CONTEXT only: tests/Support/ArrayRedis.php:295 fakes an XPENDING row in a shape real Redis never returns; tests/Support/FakeStoreApi.php:386 declares a `fetch` closure with zero args where production declares one required arg.

YOUR SLICE (only these files — do not wander into other slices):
- tests/Support/ArrayCache.php
- tests/Support/ArrayContainer.php
- tests/Support/ArrayLogger.php
- tests/Support/FakeProcessSpawner.php
- tests/Support/SleepRecorder.php
- tests/Support/RecordingConnection.php
- tests/Support/FakeUserScope.php AND tests/Notify/FakeUserScope.php (two copies — diff them against EACH OTHER too, a divergent copy is its own defect)
- tests/Stage/Support/StageContainer.php
- tests/Store/StoreScheduleUpsertDouble.php
- tests/Passport/FakeAtomicCacheStore.php
- tests/Identity/Support/TestAppUser.php, TestContactableUser.php, TestPlainUser.php
- tests/Laravel/Store/FakeS3Gateway.php is NOT yours (another slice owns it) — skip it.
And every test that consumes the above.

METHOD — prove every claim by reading BOTH sides:
1. For EVERY public method of each fake, find the REAL interface it stands in for — a PSR interface (PSR-3 LoggerInterface, PSR-6/PSR-16, Illuminate contracts, Symfony Console contracts, PHP's own), a production abstract class, or a production interface in src/. Record the real signature with file:line. For vendor interfaces, read vendor/ — it is authoritative.
2. Report every divergence: missing method, EXTRA method (a test can pass by calling something production does not have), wrong arity, wrong return type, wrong param name, wrong constant, wrong default, wrong exception TYPE, and behavioural differences — especially errors the real thing raises that the fake never raises (PSR-6 CacheException on failure, Psr\Log\InvalidArgumentException, Symfony's Command must return int, an atomic-lock CAS failure, an interface contract the fake violates such as returning a value outside the declared union).
3. Find TAUTOLOGIES: any fake method that is `return true` / `return []` / `return null` with no path to failure; any catch-all swallowing exceptions; any consuming assertion that cannot fail given the fake.
4. Find TESTS THAT PIN A BUG: tests whose expected value encodes the fake's wrong behaviour rather than correct behaviour — e.g. asserting that a silent degradation IS correct. Quote both sides.
5. Note for FakeAtomicCacheStore: whether it can actually simulate contention/CAS, and whether the tests that claim to test atomicity actually exercise a race.

RULES (ABSOLUTE):
- NEVER edit, create, stage, commit, revert, stash, or checkout anything in the repo. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Do NOT run the full suite — do not run phpunit at all; static reading only.
- You MAY write throwaway probe scripts to /tmp/fidelity/ ONLY.
- Bound every command: `timeout -k 5 <secs> <cmd>` with 10-60 secs. Exit 124 is a named failure to report, not a silent retry.

FIRST ACTION (before anything else): append one row to /tmp/fidelity/registry.md with: agent id, level L3, rung EXECUTION, parent L2 test-fidelity lane, assigned artifact, start time. Create the file if needed.

DELIVERABLE: write full findings to `/tmp/fidelity/slice-support.md` as markdown. Then RETURN only: (a) inventory table (class, file:line, what it fakes, verified real signature), (b) numbered divergences with side-by-side quoted snippets and file:line, (c) tautologies and bug-pinning tests, (d) a one-paragraph systemic read. Dense and specific. Quote code. No speculation — mark anything unverified.

I'll start by registering, then read both sides of every fake in my slice.

Registered. Now reading the slice files.

Now the real sides — vendor PSR interfaces and production contracts.

Now the production interfaces. Key question for `RedisAtomicCacheStore`: does it actually do an atomic GETDEL, and does the fake model CAS?

Now a probe to prove the atomicity claim: does the "concurrent" test pass with a NON-atomic store?

Proven. Writing the deliverable.

Full report at `/tmp/fidelity/slice-support.md`. Registry row appended. Nothing in the repo was touched (no edits, no phpunit, no artisan); the only probe is `/tmp/fidelity/probe-atomicity.php`.

## (a) Inventory

| Class | file:line | Fakes | Verified real signature |
|---|---|---|---|
| `ArrayCache` | `tests/Support/ArrayCache.php:14` | PSR-16 store | `Psr\SimpleCache\CacheInterface` — `vendor/psr/simple-cache/src/CacheInterface.php:18,34,46,53,67,83,96,113`. **All 8 signatures match exactly.** |
| `FakeAtomicCacheStore` | `tests/Passport/FakeAtomicCacheStore.php:21` | `AtomicCacheStore`+PSR-16 | `src/Teleframe/Passport/AtomicCacheStore.php:46` `getAndDelete(string): mixed`; counterpart `RedisAtomicCacheStore.php:89-159`. Signatures match. |
| `ArrayContainer` | `tests/Support/ArrayContainer.php:14` | PSR-11 | `vendor/psr/container/src/ContainerInterface.php:22,35`. Match. Production passes `$app` (`TeleframeServiceProvider.php:156`). |
| `StageContainer` | `tests/Stage/Support/StageContainer.php:14` | PSR-11 + `set`/`delete` | Same interface. **`Illuminate\Container\Container` has neither `set` nor `delete`** — only `bound:238, forgetInstance:1735, offsetSet:1855, offsetUnset:1865`. |
| `ArrayLogger` | `tests/Support/ArrayLogger.php:13` | PSR-3 | `vendor/psr/log/src/LoggerInterface.php:97` + `:95 @throws InvalidArgumentException`. Matches. |
| `FakeProcessSpawner` | `tests/Support/FakeProcessSpawner.php:20` | process seam | `src/Teleframe/Supervisor/ProcessSpawnerContract.php:27,30,36,42`. **All 4 match.** |
| `SleepRecorder` | `tests/Support/SleepRecorder.php:11` | sleeper | No iface; `BackfillWorker.php:54` default `Closure::fromCallable('sleep')`, invoked at `:196`, result discarded. **Faithful.** |
| `RecordingConnection` | `tests/Support/RecordingConnection.php:15` | `Illuminate\Database\Connection` | `vendor/.../Connection.php:424` `select($query,$bindings=[],$useReadPdo=true,array $fetchUsing=[])`, `:588` `statement($query,$bindings=[])`. **No signature divergence.** |
| `FakeUserScope` (Support) | `tests/Support/FakeUserScope.php:21` | `UserAccountScope` | `src/Core/Services/UserAccountScope.php:62`. **Type-correct (extends).** |
| `FakeUserScope` (Notify) | `tests/Notify/FakeUserScope.php:24` | "a live `UserAccountScope`" (`:10`) | **No parent, no interface.** Satisfies production only via `method_exists($scope,'call')` — `UserScopeTransport.php:232`, `DialogPeerResolver.php:147,152`. |
| `StoreScheduleUpsertDouble` | `tests/Store/StoreScheduleUpsertDouble.php:22` | Temporal client | `RecurringScheduleClient.php:47-53`, `TemporalScheduleClient.php:27`. Match. |
| `TestAppUser` / `TestContactableUser` / `TestPlainUser` | `…/TestAppUser.php:16`, `TestContactableUser.php:17`, `TestPlainUser.php:15` | Laravel users | Real `Authenticatable` trait + `AuthenticatableContract`. **Verified faithful.** |

## (b) Divergences (top 6 of 12)

**1. `StageContainer`'s extra `set()`/`delete()` open a branch production can never enter — and a test pins it.** HIGHEST.
```php
// src/Teleframe/Stage/StageMiddleware.php:262-269
if (! method_exists($this->container, 'set')) { return; }   // ALWAYS, in production
// tests/Stage/Support/StageContainer.php:19-27  — EXTRA methods, not on ContainerInterface
public function set(...) / public function delete(...)
```
```php
// tests/Stage/StageMiddlewareTest.php:193
self::assertSame(true, $flagInside);      // real container: containerSet() no-ops → null
```
In production the `FLAG` binding is never raised or cleared; the tests prove it is.

**2. `FakeAtomicCacheStore` cannot simulate contention; the "concurrent" test passes on a NON-atomic store.** Proven by running `NonceRegistryAtomicityTest:76-92`'s exact body against `ArrayCache`:
```
isAtomic() = false | assertSame(42,$first)=true | assertNull($second)=true
=> BOTH assertions hold on a non-atomic store: true
```
The two consumes are sequential source lines. PHP arrays have no interleaving point.

**3. `getAndDelete()` skips the Redis byte/serialize boundary.** `RedisAtomicCacheStore.php:89-92` does `self::unwrap($this->eval(...))` — real returns raw bytes; the fake returns the in-memory value and never unwraps, so `is_int()` at `CacheNonceRegistry.php:87` is untestable through it. `NonceRegistryAtomicityTest:113` passes for the wrong reason (stores the PHP string, not 9 serialized bytes).

**4. Both array doubles discard `$ttl`, and the one consumer that lives on TTL is tested only against them.**
```php
// tests/Support/ArrayCache.php:24-29
public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
{ $this->values[$key] = $value; return true; }   // $ttl never read
```
`EchoEliminator` never deletes — TTL is its only bound (`Middleware/EchoEliminator.php:104`). All 5 of its tests inject `ArrayCache`. The repo already knows: `tests/Handler/ReplayDedupTest.php:145-148` *"the in-memory defaults ignore TTL"* — now stale, `InMemoryCache.php:50-56` honours TTL.

**5. PSR-16 reserved characters `{}/()\\@:` raise nothing.** Probe, all 5 methods × both doubles: `NO THROW`. Blast radius is concrete — `EchoEliminator::key():119-122` concatenates an **on-the-wire** `random_id` (`:72-73`) into the key.

**6. `IdentityLock` has ZERO production callers.** `UpdateIngestor` runs every anchor `updateOrInsert` in `DB::transaction` (`:443,461,615,1151-1210`) and never acquires. Grep: only itself, `standalone-smoke.php:538` (`class_exists`), and the test. Yet `IdentityLockTest.php:12-14` asserts "identity resolution + anchor upsert serialize". `RecordingConnection::select/statement` also always succeed and bypass `Connection::run()`, so no `QueryException` is reachable.

Also: 7 `FakeProcessSpawner::isAlive()` never captures an exit code (real polls `proc_get_status` and captures as a side-effect, `SystemProcessSpawner.php:100-101`), so death is only ever detected because the test called `crash()`; `kill()` hard-codes `exitCode = null` where real records `exitCodeFrom(...)`. 8 two same-named `FakeUserScope` classes, one extends the real scope, one doesn't. 9 `startWorkflow():52` returns `'wf-should-not-be-used'` — the sentinel guarding the exact cadence-drop bug `TemporalSchedulePublisher.php:188` can cause, asserted nowhere. 10 `ArrayLogger::log()` never interpolates `{foo}` and accepts any level (no `InvalidArgumentException`) — **no current assertion depends on it**, so unexercised, not live.

## (c) Tautologies & bug-pinning tests

- **T1** `NonceRegistryAtomicityTest:151-164` — try/catch with **zero assertions outside it**; `forStore()` *returns* (`NonAtomicNonceStoreException.php:43-53`), the test's own `throw` provokes the catch. Cannot fail.
- **T2** The "concurrent" test (b)(2) — passes unchanged on `isAtomic() === false`. *Also B3.*
- **T3** Every failure path returns success: `ArrayCache:28,35,42,61,70`, `FakeAtomicCacheStore:55,62,70,96,108`, `RecordingConnection:29,36`, `StoreScheduleUpsertDouble:52`.
- **B1** `StageMiddlewareTest:193,199-200` pins the fake's `set`/`delete` as the production contract.
- **B2** `IdentityLockTest:12-14` pins a lock nothing acquires.
- **B3** `NonceRegistryAtomicityTest:76-92` pins sequential single-use as concurrency safety.

## (d) Systemic read

The doubles were written against the *interface*, not the *implementation's observable behaviour* — and every production substitute here (Laravel's container, a real PSR-16 store, Postgres, a real child process, Redis bytes, Temporal) carries capability and failure no interface exposes. Because `StageMiddleware` probes capability with `method_exists($container,'set')`, adding one extra method to a fake silently *creates* a production code path a real container cannot take, and the test then asserts that unreachable path — so a middleware feature is tested as working and ships as a no-op. `RecordingConnection` is the same shape one layer down: a double whose every method succeeds proves a guard with no caller. `FakeAtomicCacheStore` is the sharpest: its entire reason for existing is a concurrency property a single-threaded array makes unfalsifiable, and the test named `…_under_concurrent_consumes` passes unchanged against a store that says `isAtomic() === false`. `StoreScheduleUpsertDouble` is the counter-example that proves this is a decision rather than carelessness — it was deliberately built to emulate the *server's state* rather than record calls, which is exactly what is missing everywhere else.

**Unverified:** no current assertion depends on `ArrayLogger`'s non-interpolation (I read this slice's consumers only, not a full-tree sweep); intent behind the `method_exists` tolerance in `StageMiddleware` is unconfirmed — I report the fact, not the intent.
