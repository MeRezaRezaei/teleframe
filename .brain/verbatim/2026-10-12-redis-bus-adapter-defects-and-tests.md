L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. NARROW SCOPE — price exactly FOUR questions about the Redis bus adapter and its test doubles. Be fast and decisive.

CONTEXT: a hunt found three PRODUCTION Redis bugs that no test can see, plus four more on the phpredis branch. The finding ledger is at `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md` — read ONLY the sections "LANE: Test-fidelity class (de65efab)" and "WAVE 5 · LANE: Vendor-argv adapter class (1ac7e09a)". Do not read the whole ledger.

CONFIRMED DEFECTS:
- `src/Teleframe/Bus/LaravelRedisAdapter.php:51` builds `[$stream,$fields,$id,'MAXLEN','~',$maxlen]` but predis `Command/Redis/XADD.php:38` reads `$arguments[3] ?? []` AS AN ARRAY — so MAXLEN AND THE LIMIT ARE SILENTLY DROPPED. MEASURED on a live Redis 8.0.5: 500 XADDs at maxlen=50 gave XLEN=500 (never trims) vs 61 for the correct shape. Consequence: `RedisStreamSink.php:25-30` says "a first real deployment OOMs Redis within days" — and it does.
- `:118-121` sends `'COUNT',(string)$count` and predis `XAUTOCLAIM.php:26-36` appends `'COUNT', $arguments[0]` → argv contains `COUNT COUNT` → `ERR COUNT must be > 0`.
- `IngestConsumer.php:221-227` sends `'MKSTREAM'` as a STRING; predis `XGROUP.php:56` requires `true === $arguments[4]` → MKSTREAM absent → `ERR The XGROUP subcommand requires the key to exist` on a fresh Redis. Both callers catch it, then every XREADGROUP raises NOGROUP.
- phpredis branch (`Connection.php:124` splats positionally onto the native typed methods): `xadd`/`xrange`/`xrevrange`/`xautoclaim` all throw `TypeError` (a string lands on an `int $param`). `PhpRedisConnection::command()` catches `RedisClusterException|RedisException|ErrorException` — NOT `TypeError` — so retry never engages and it escapes as a fatal. Latent only because config defaults to `predis`.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB, never open a network connection to Redis. READ-ONLY. Only read + bounded probes in /tmp. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure to report. Do NOT run the test suite.

Q1 — THE FIX FOR THE ARGV. Options: (a) hand-build the argv so predis's `setArguments()` produces the right wire form; (b) stop hand-building and delegate to predis's command OBJECTS — construct `new XADD($stream, $id, $fields, $maxlen)` and call `$connection->executeCommand($cmd)`, letting predis own the offsets; (c) use Lua (`EVAL`) for anything with options. For each: verify feasibility by reading the actual predis command classes in `vendor/predis/predis/src/Command/Redis/`, state the signature, and state what happens on the phpredis branch. **Which single fix repairs BOTH drivers?** Or does the adapter need to branch explicitly per driver (it already does at `:330` via `instanceof PredisConnection`)?

Q2 — PHPREDIS. Options: (a) fix the four call sites to pass typed native arguments; (b) DROP phpredis support (remove the branch, document predis-only); (c) keep both and accept the risk. For each: verify whether `ext-redis` appears in composer.json `require`, `require-dev`, or `suggest`; find every `phpversion('redis')` or driver-detection site; check whether `LaravelRedisAdapter.php:249-252` (which asserts "no ext-redis: phpversion('redis') is false") is now false on a machine WITH ext-redis loaded. **Is dropping a driver a breaking change for anyone?** What does `config('teleframe.redis_client')` expose to a host today?

Q3 — `ArrayRedis`. The test double `tests/Support/ArrayRedis.php` is a SECOND implementation of the bus verbs, more forgiving than Redis exactly where Redis refuses. And `tests/Bus/BusProductionDrainTest.php:611` defines a THIRD (`BusArrayRedisConnection`) whose `maxlen()` re-parses positionally the very MAXLEN predis discards, so the bounded-stream test passes BECAUSE the double recovers what the real driver destroys. Options: (a) delete both doubles and require a live Redis for those tests (env-gated, fail-closed, like the `LaravelRedisAdapterTest::liveManager()` pattern already in the tree at `:117-150`); (b) rewrite `ArrayRedis` to delegate to predis's own command classes over an in-memory transport; (c) leave them and rely on a new wire-argv test that pushes the adapter's argv through predis's REAL classes and asserts `getArguments()` — which a prior lane wrote in ~40 lines and which catches 3/3 offline in under a second. For each: state cost, what breaks, and what it can and cannot catch (a double built on predis's arg-builder inherits predis's bugs but not Redis's RESPONSES — server errors, Lua atomicity, TTL).

Q4 — THE TEST THAT IS CURRENTLY PINNING THE BUG. `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php:93-94` asserts the INPUT array `['xadd',[STREAM,[...],'*','MAXLEN','~',1000]]` — the defect as its expectation. What must that assertion become once the adapter is fixed? And `tests/Bus/LaravelRedisAdapterTest.php` already has env-gated live tests that skip on every run because no workflow sets `TELECLIENT_REDIS_TEST_HOST` — traced individually, NONE of the three bugs would be caught even with a live Redis, because the round-trip test calls xadd with no maxlen, never calls xautoclaim, and `createGroup()` passes the BOOL (correct form). **So a live-Redis service alone buys nothing: what are the THREE ASSERTIONS that must be added to make it buy something?**

FOR EACH: options, verified feasibility with quoted source, cost, what makes it worse, recommendation, early signal, and what must ship together.

RETURN: a compact brief, one section per question. Mark UNVERIFIED claims explicitly.

I'll start by reading the specified ledger sections and the key source files.

All four questions priced. Evidence: offline `predis` argv probe (`/tmp/tfprobe/argv.php`, no client, no network) + vendor source reads + `ReflectionMethod` on the live ext-redis 6.3.0.

---

# Q1 — THE FIX FOR THE ARGV

**Measured baseline (probe output, verbatim):**

```
XADD CURRENT   (adapter :51 predis)  ["tg:stream:updates","*","a","1"]          ← MAXLEN GONE
XADD FIX (options array @3)         ["tg:stream:updates","MAXLEN","~",1000,"*","a","1"]
XAUTOCLAIM CURRENT (:118-121)       ["...","c1","60000","0-0","COUNT","COUNT"]    ← COUNT COUNT
XAUTOCLAIM FIX (count as arg5)      ["...","c1","60000","0-0","COUNT",100]
XGROUP CURRENT (string 'MKSTREAM')  ["CREATE","tg:stream:updates","teleclient","0"]
XGROUP FIX (bool true)              ["CREATE","tg:stream:updates","teleclient","0","MKSTREAM"]
XPENDING CURRENT (:86-88)           ["tg:stream:updates","teleclient"]            ← range discarded
XPENDING FIX (null placeholder)     ["tg:stream:updates","teleclient","-","+",25]
```

### (a) hand-build the argv so `setArguments()` produces the wire form — **RECOMMENDED**
Feasible, verified. `XADD.php:38` is `$options = $arguments[3] ?? []`, so index 3 must be an **array** with predis's own keys `trimming` / `trim` / `limit`, not the literal `'MAXLEN','~',$maxlen`. `XAUTOCLAIM.php:26-36` splices 5 and pushes `'COUNT', $arguments[0]` — so pass **6** args with the count bare. `XGROUP.php:56` is `true === $arguments[4]`. Cost: ~12 lines in `LaravelRedisAdapter` + one line each in `IngestConsumer:221-227` and `DaemonCommand:841`. Also catches the latent XPENDING off-by-one (predis reads `[2]=minIdleTime` and needs a `null` there). **phpredis branch:** does not apply — that branch must be fixed separately (see Q2); option (a) alone leaves phpredis throwing.

### (b) delegate to predis command objects — **feasible on predis only, and the suggested form is a trap**
`new XADD($stream, $id, $fields, $maxlen)` **does not work**: `ReflectionClass(XADD)->getConstructor() === false`, and `Predis\Command\Command` has **no `__construct`** — so every constructor argument is *silently discarded* and you would send a bare `XADD`. The real form is `(new XADD())->setArguments([...])` then `$this->connection->client()->executeCommand($cmd)`; both links verified (`Connection.php:81 public function client()`, `Client.php:415 public function executeCommand()`). Costs: (i) predis-only — there is no command-object layer under ext-redis, so it does **not** repair the second driver; (ii) it bypasses `Connection::command()`, losing the `CommandExecuted`/`CommandFailed` events Laravel fires on every call — an observability regression on the hot path. Upside is nil: predis's `setArguments()` *is* what `command()` already calls.

### (c) Lua / `EVAL` for anything with options — **REJECT**
Feasible (RelayTicketBroker already uses `eval`), but wrong instrument: Lua cannot repair a wrong *argv shape*, and it converts one round trip into a script-upload + eval, loses the typed command surface, and does nothing for phpredis. Worst of both on cost, identical on reach.

### Raw-escape-hatch variant (found while verifying; recorded, not recommended)
Both symmetric primitives exist: `Predis\Client::executeRaw(array $arguments, &$error)` and `Redis::rawCommand(string $command, mixed $args)`. One shared argv array *would* drive both drivers. **But it is wrong for the main stream key**: `XADD extends PrefixableCommand` (prefixed) while predis's `RawCommand` does not implement `prefixKeys`, so keys would silently lose Laravel's client prefix and break `LaravelRedisAdapterTest::test_xreadgroup_returns_requested_keys_under_a_prefix`. phpredis `rawCommand` prefix behaviour is **UNVERIFIED** (not probed; would need a live server).

### **Which single fix repairs BOTH drivers?**
**None.** No argv array can serve both: predis needs `[stream, fields, id, <options array>]` and phpredis needs `[stream, id, fields, int $maxlen, bool $approx]` — different types at the same positions. The adapter **must** keep the `instanceof PredisConnection` branch at `:330`, and both halves must be written. Recommendation: **(a), branch-aware, one correct shape per driver**, and make the branch a named seam (`assertDriver()`) rather than an inline `instanceof` repeated four times.

**Early signal:** the probe — it turns each of the three defects into a 1-line red/green with no server, in <1s.

**Must ship together:** (1) the argv probe as a real test; (2) the two input-shape assertions in `LaravelRedisAdapterStreamVerbsTest`; (3) the `DaemonCommand:841` + `IngestConsumer:221-227` `MKSTREAM` string→`true`; (4) the XPENDING null-placeholder fix. Fixing `:51` alone leaves the stream bounded but reclaim dead and a fresh Redis broken.

---

# Q2 — PHPREDIS

**Verified facts:**
- `composer.json`: `predis/predis` is in **`require-dev`** (line 58) and **`suggest`** (line 64). **`ext-redis` appears in none of `require` / `require-dev` / `suggest`.**
- `src/Laravel/config/teleframe.php:326-355` — `redis_client` is annotated **"INERT — read by nothing… setting TELEFRAME_REDIS changes no driver anywhere."** Confirmed by grep: the only readers anywhere are `tests/Config/ConfigKeyRegistry.php:297` and `tests/Console/IngestCommandTest.php:45`, both of which only echo the key back.
- Driver selection therefore comes from **the host's own Laravel config**: `vendor/laravel/framework/config/database.php:163` → `'client' => env('REDIS_CLIENT', 'phpredis')`. **Laravel's default is phpredis.**
- `extension_loaded('redis') === true`, `phpversion('redis') === '6.3.0'` on this machine → `LaravelRedisAdapter.php:251-252` ("phpversion('redis') is false") is **false here**, as the ledger claims.
- Native signatures (`ReflectionMethod`, verbatim): `xAdd(string $key, string $id, array $values, int $maxlen = 0, bool $approx = false, bool $nomkstream = false)`, `xRange(string $key, string $start, string $end, int $count = -1)`, `xRevRange(string $key, string $end, string $start, int $count = -1)`, `xAutoClaim(string $key, string $group, string $consumer, int $min_idle, string $start, int $count = -1, bool $justid = false)`, `xGroup(string $operation, ?string $key, ?string $group, ?string $id_or_consumer, bool $mkstream = false, int $entries_read = -2)`.
- `PhpRedisConnection::command():634` catches `RedisClusterException|RedisException|ErrorException` — a `TypeError` is none of these. `Connection::command():123` catches `Throwable`, dispatches `CommandFailed`, and **rethrows**. So retry never engages and it escapes as fatal. Confirmed.
- The phpredis branch is **load-bearing in 4 more src files**, not just the adapter: `BackupRunner.php:69/379/391`, `RelayTicketBroker.php:207`, `RedisAtomicCacheStore.php:186`, plus test doubles `tests/Backup/LockRedisConnection.php` and `BackupStalenessTest.php:320`.

### (a) fix the four call sites to pass typed native arguments — **RECOMMENDED**
`xadd` → `[$stream,$id,$fields,$maxlen,true]`; `xrange`/`xrevrange` → drop the `'COUNT'` token, `[$k,$a,$b,$count]`; `xautoclaim` → `[$s,$g,$c,$idle,$start,$count]`. Six lines. Makes both drivers correct, which is what the class docblock already promises ("normalized here and **verified against a live server**" — a claim the code does not support). Also makes `LaravelRedisAdapterTest::driverProvider()`'s phpredis leg meaningful instead of dead.

### (b) DROP phpredis — **REJECT, and it is not cheap**
Cost is far wider than the adapter:4 src files dispatch on `PhpRedisConnection`, 4 test files construct it, and the class docblock + `docs/bus.md:13` + `docs/usage/integration.md:75,103,277,1143` **document phpredis as supported**. **Breaking change for anyone who followed the docs** — and note the docs are *doubly* wrong: the documented switch (`TELEFRAME_REDIS=phpredis`) is inert, so such a host is running on Laravel's `REDIS_CLIENT` default, which is **phpredis**. Dropping the branch breaks exactly the people the docs told to be there. A drop would also convert a *silent trim* failure into a *fatal TypeError* for them — arguably a fair trade, but it must be a major-version decision, not a bug fix.

### (c) keep both and accept the risk — **REJECT**
The risk is not latent. It is the Laravel default for any host with ext-redis installed and no explicit `REDIS_CLIENT`, and it produces **fatal TypeErrors on every publish-with-maxlen, every DL replay, every xrevrange read** (`RedisStreamSink.php:51`, `IngestConsumer:406,452,577,390`, `OpsReadModel:197`). Also note the corollary nobody has priced: **`predis/predis` is `require-dev` only**, so a production `--no-dev` install has no predis at all — `isPredis()` is false and the phpredis branch is what runs.

**What `config('teleframe.bus.redis_client')` exposes to a host today:** a key with **zero readers**. It returns `'predis'` by default regardless of what is installed or connected, and setting `TELEFRAME_REDIS` changes no driver anywhere. Three docs sites instruct hosts to use it.

**Recommendation:** (a) **plus** a hard, named failure when neither driver is present, **plus** delete the false premise at `:249-252` and correct `docs/usage/integration.md` to say the driver is the host's `database.redis.client`.

**Early signal:** `php artisan tinker` → `config('database.redis.client')` with and without `REDIS_CLIENT` set; then one `xadd` with maxlen against that connection.

**Must ship together:** the 4 typed call sites; a `Redis` driver-guard test asserting `isPredis()` agrees with the loaded extension; the docblock/docs correction; and the "no driver installed → loud failure" guard (otherwise `--no-dev` hosts silently take the phpredis path).

---

# Q3 — `ArrayRedis` and `BusArrayRedisConnection`

Blast radius measured: **27 test files** reference the doubles (`grep -rl ArrayRedis tests/`), of which `tests/Bus/BusProductionDrainTest.php:611` (`BusArrayRedisConnection`, with its own positional `maxlen()` re-parse at `:620-628` and its own `xautoclaim` count re-parse at `:637`) is the one that *recovers what the real driver destroys*.

### (a) delete both doubles, require live Redis (env-gated, fail-closed) — **REJECT as a primary move**
Cost: 27 files must stop skipping or stop running; the whole Bus/Ingest/Control surface goes dark on every local run and on every CI job that has no Redis service (today: **all of them** — no workflow sets `TELECLIENT_REDIS_TEST_*`, no workflow declares a `redis` service). What it buys: real responses, real server errors, real TTL, real Lua atomicity. What it cannot buy: nothing — it is strictly the most faithful option. What makes it worse: a fail-closed gate that can never fire is a gate nobody trusts; `LaravelRedisAdapterTest` is the proof — 3 test methods, skipped forever, and *even with* a live Redis it catches none of the three bugs (see Q4).

### (b) rewrite `ArrayRedis` to delegate to predis's command classes — **REJECT as written; ACCEPT scoped to option-bearing verbs**
Cost: predis has **no in-memory transport**; you would hand-write a `Predis\ConnectionInterface` implementation. And it cannot survive as a wholesale rewrite: `ArrayRedis::command()` only implements `xgroup`, and `subscribe()` promises a **synchronous loopback-echo** that no predis command class provides (the adapter's own docblock refuses that semantic at `:232-240` for exactly this reason). Verdict: delegate *only* the argv→wire step for the four option-bearing verbs (that is Q1 option (c), applied inside the double). **Inherits predis's arg bugs** by construction, and still **inherits none of Redis's responses** — no server errors, no Lua atomicity, no TTL, no RESP-shape divergence.

### (c) a wire-argv test that pushes the adapter's argv through predis's **real** classes and asserts `getArguments()` — **RECOMMENDED (ship now)**
~40 lines, offline, <1s, catches **3/3** (verified above: the probe is exactly this test, and the three defect lines are reproducible without a server). It is the only option that is simultaneously cheapest, always-on, and driver-truthful — it asserts against the vendor's own builder rather than a hand-written expectation. Cannot catch: server-side rejections, RESP2/RESP3 shape divergence, TTL, Lua atomicity, phpredis typed-arg binding.

**Recommendation:** (c) immediately as the always-on guard; (b)-scoped-to-verbs as the structural follow-on so the double can never again be *more forgiving* than the driver at the points where the driver refuses; keep (a) for the 3–4 assertions a live server alone can prove.

**Early signal:** the probe script itself — run it before and after the adapter change and count red lines.

**Must ship together:** the argv test; the rewritten input-shape assertions in `LaravelRedisAdapterStreamVerbsTest`; and a marker on `ArrayRedis` recording that it re-implements verbs rather than delegating, so the next reader inherits the caveat rather than rediscovering it (the ledger's own top-3 fix #4 says the same).

---

# Q4 — THE TEST THAT IS CURRENTLY PINNING THE BUG

**Verified:** `LaravelRedisAdapterStreamVerbsTest.php:93-94` asserts `['xadd',[STREAM,['a'=>'1'],'*','MAXLEN','~',1000]]` and `['xadd',[STREAM,'*',['a'=>'1'],'MAXLEN','~',1000]]` — the defect **as the expectation**. Its `connection()` at `:358-370` `createStub`s the connection and stubs `command()` itself, so the array is captured **before** predis's `setArguments()` ever runs. `:191` pins `'COUNT','100'`; `:130-142` pins the XPENDING array that predis then discards wholesale.

**What the assertion must become.** Not a different array — the same call, **routed through predis's own class**, so the assertion is on the wire, not the input:

```php
// predis leg
$c = new \Predis\Command\Redis\XADD();
$c->setArguments(['tg:stream:updates', ['a' => '1'], '*', ['trimming' => 'MAXLEN', 'trim' => ['~', 1000]]]);
$this->assertSame(['tg:stream:updates','MAXLEN','~',1000,'*','a','1'], $c->getArguments());
```
and for phpredis the same intent asserted against `Redis::xAdd`'s reflection signature (`int $maxlen, bool $approx`) rather than as an argv array. The `xautoclaim` and `xgroup` expectations change the same way (`…,'0-0',100` → `…,'0-0','COUNT',100`; `'MKSTREAM'` → `true` → `[...,'MKSTREAM']`). **Keep the stub-argv tests too** — they are correct about *driver argument order* (predis fields-before-id vs phpredis id-before-fields is genuinely right at `:49` vs `:61`) — but demote them from "the contract" to "what we hand the driver", and add the wire layer above them.

### Why a live-Redis service alone buys nothing (verified)
`LaravelRedisAdapterTest` has 3 test methods; `liveManager():117-150` marks them skipped unless a usable server answers `PING`, and `TELECLIENT_REDIS_TEST_HOST` appears in **no workflow, no composer script, no phpunit config**. Even with a live server:
1. `:44-45` calls `xadd` with **no maxlen** → D2 is invisible.
2. the file **never calls `xautoclaim`** → D3 is invisible.
3. `createGroup():160` passes `['CREATE',$stream,'tg-test','0', true]` — the **bool**, i.e. the *correct* form — while production `IngestConsumer.php:221-227` and `DaemonCommand.php:841` send the **string** `'MKSTREAM'` → D4 is invisible. The test is asserting a form production never emits.

### The THREE assertions a live Redis must add
1. **`xadd` honours `maxlen`.** Loop 500 `xadd`s with `['maxlen' => 50]`, then `assertLessThanOrEqual(100, xlen($stream))` (allow overshoot for `~`). *Catches D2 — the OOM.*
2. **`xautoclaim` runs and claims.** `xadd` + `XGROUP CREATE …0` + `XREADGROUP` (deliver, never ack) + warp `minIdleMs` low + `xautoclaim(...)` → assert it returns the entry and raises **no** `ERR syntax error`. *Catches D3 — reclaim is currently absent, not degraded.*
3. **MKSTREAM on a fresh key, via the production path.** Do **not** reuse `createGroup()`; call `IngestConsumer::ensureGroup()` against a stream that does not exist, then `assertTrue(...)` and a following `xreadgroup()` returns without `NOGROUP`. *Catches D4 — the fresh-Redis deployment failure.*

**Recommendation:** add the three live assertions **and** the offline argv test in the same change. The offline one is the one that actually runs today; the live one is the one that keeps being honest when a vendor ships a new stream command.

**Early signal:** set `TELECLIENT_REDIS_TEST_HOST`, run `vendor/bin/phpunit tests/Bus/LaravelRedisAdapterTest.php` **before** the adapter fix — the three new assertions must go red, not green, or they are not testing what you think.

**Must ship together:** the argv test (always-on), the three live assertions, a `redis` service + `TELECLIENT_REDIS_TEST_HOST` in one workflow, a `failOnSkipped`-equivalent guard on that job (the CI lane records `verify-php.yml` counts skips as passes), and deleting/replacing the `createGroup()` helper that asserts the bool production never sends.

---

**UNVERIFIED:** phpredis `rawCommand` prefix behaviour; whether `Predis\Client::executeRaw` retries identically to `executeCommand` (both route through `executeCommand`, so likely yes — not measured); the live-Redis measurement of `XLEN` after500 `XADD`s (ledger-measured at 8.0.5, not re-run here — no network used, per instructions).
