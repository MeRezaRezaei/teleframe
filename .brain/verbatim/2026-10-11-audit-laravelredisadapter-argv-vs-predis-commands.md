L2 read-only lane in /home/me/Documents/projects/teleframe. A previous lane found THREE REAL PRODUCTION BUGS by diffing a hand-rolled test double against the vendor library's real command parser. That class is bigger than three bugs.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB, never open a network connection. Only read + bounded probes in /tmp. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

CONTEXT — the bug class: `src/Teleframe/Bus/LaravelRedisAdapter.php` hand-builds argv arrays and hands them to `predis`. Predis's command classes do NOT consume argv positionally; they read `$arguments[N]` at hardcoded offsets. Three confirmed bugs already found:
  (a) `xadd` — LaravelRedisAdapter.php:51 passes `[$stream,$fields,$id,'MAXLEN','~',$maxlen]`, but predis `Command/Redis/XADD.php:38` reads `$arguments[3] ?? []` AS AN ARRAY => MAXLEN AND THE LIMIT ARE SILENTLY DROPPED; the stream NEVER TRIMS.
  (b) `xautoclaim` — :118-121 sends `'COUNT',(string)$count`, but predis `XAUTOCLAIM.php:26-36` appends `'COUNT', $arguments[0]` => argv contains `COUNT COUNT` => `ERR syntax error`.
  (c) `xgroup` — :221-227 (IngestConsumer) sends `'MKSTREAM'` as a STRING, but predis `XGROUP.php:56` requires `true === $arguments[4]` => MKSTREAM absent.

YOUR JOB — find THE REST OF THIS CLASS, everywhere it occurs:
1. Read `src/Teleframe/Bus/LaravelRedisAdapter.php` IN FULL and enumerate EVERY method it exposes. For each, determine the exact argv layout the adapter builds.
2. For each, READ THE ACTUAL PREDIS COMMAND CLASS in `vendor/predis/predis/src/Command/Redis/<VERB>.php` and determine EXACTLY which `$arguments[N]` offsets it reads and what it does with them. Compute whether the adapter's layout matches. Produce a per-verb verdict table: MATCHES / MISMATCH (with the exact wrong argv).
3. Do the same for the phpREDIS path if the adapter supports both drivers (`class_exists`/driver branches) — phpredis has a DIFFERENT calling convention (`xAdd`, `xAutoClaim`, `xGroup` with different signatures), and a bug that exists on one driver but not the other is exactly the shape you are hunting.
4. Then search the WHOLE of `src/` for other hand-rolled argv arrays or hand-rolled calls into a vendor library with a non-obvious calling convention — `Redis::`, `->command(`, `->eval(`, S3 `getObject`/`putObject` options, AMQP `queue_declare`/`basic_publish` options, Centrifugo/phpcent client calls, `pg_*`/`mysqli` calls. For each, verify the argument shape against the vendor's real signature.
5. Verify the three KNOWN bugs are real by building the argv the adapter produces and comparing it to what predis would emit — you may read predis's source but you may NOT connect to a Redis server.
6. State clearly for EACH defect what the OBSERVABLE production symptom is (e.g. "the stream grows unbounded and no trim ever runs" vs "xautoclaim errors so reclaim never runs at all").

METHOD: quote the adapter line, quote the predis line, show the computed argv. Do not speculate — if you cannot read the vendor class, say so.

You MAY nest children (L3, depth cap 5) to split by verb group. Explicitly encouraged.

RETURN: the per-verb verdict table, the new defects with side-by-side quotes and their production symptoms, and confirmation or refutation of the three known bugs.

I'll start by reading the adapter in full and confirming the vendor tree exists.

`php -m | grep redis` returned a hit — that contradicts the adapter's docblock claim that ext-redis is absent. Verifying that, plus reading the predis command classes.

ext-redis **is** installed (6.3.0) — the docblock at `LaravelRedisAdapter.php:249-252` claiming `phpversion('redis')` is false is itself stale. Let me build a probe harness that runs the real predis command classes and dumps wire argv.

Two xgroup callers exist — `IngestConsumer.php:221` and a raw `Redis::connection()` at `DaemonCommand.php:841` that bypasses the adapter. Let me read both and build the probe.

Probe confirms (a),(b),(c) and surfaces a **fourth** bug: `xpending` wire collapses to the summary form. Let me fan out L3 children for the phpredis path and the wider `src/` sweep while I verify the driver dispatch myself.

While children run, let me check the callers to pin down observable symptoms — including a suspicious `max($streams)` at line 172.

Now let me pin down the `xreadgroup` count semantics and the `xpending` caller shape.

`xrange`/`xrevrange` pass cleanly (5 args bypass the `count===4` rewrite). Let me confirm the `xpending` extended-form caller reachability and sweep the rest of the Bus directory.

The existing test suite asserts the buggy argv against a mock — it never runs predis's parser. Let me confirm that while children finish.

The phpredis lane found major new defects. Let me independently verify its signature claims with reflection-only (no connection).

Let me verify a critical subtlety the child may have glossed: whether `strict_types` in the *calling* file affects the phpredis `bool $mkstream` coercion.

Important nuance: Illuminate's `Connection.php` has **no** `strict_types`, so weak-mode coercion applies. Let me verify the arity claim with an internal function.

Child B still running. Meanwhile, one more verification: whether predis type-casts integer args before serialization.

Child still working. Let me verify the `xreadgroup` `max($streams)` line independently while waiting.

`xreadgroup` is correct. Let me check the one test that calls `xpending` with an extended form.

Both children are in. Before I write the report, I must correct two claims — my own weak-mode probe showed `'MKSTREAM'` coerces to `true` without error, which contradicts a child's TypeError assertion.

Both child lanes are collected. I independently re-verified every claim and found **one child assertion wrong** — correcting it below.

## Per-verb verdict table

`LaravelRedisAdapter.php` dispatches on `instanceof PredisConnection` (:330). Two different wire conventions behind one method.

| # | Verb | Adapter line | Predis | phpredis 6.3.0 |
|---|------|--------------|--------|-------------|
| 1 | `xadd` +maxlen | :51 | **MISMATCH** (bug a) | **MISMATCH** (new D1) |
| 2 | `xadd` plain | :55 / :56 | MATCHES | MATCHES |
| 3 | `xpending` summary (2 args) | :82 | MATCHES | MATCHES |
| 4 | `xpending` extended | :86-88 | **MISMATCH** (new D6, latent) | MATCHES |
| 5 | `xautoclaim` | :118-121 | **MISMATCH** (bug b) | **MISMATCH** (new D4) |
| 6 | `xrange` | :131 | MATCHES | **MISMATCH** (new D2) |
| 7 | `xrevrange` | :140 | MATCHES | **MISMATCH** (new D3) |
| 8 | `xreadgroup` | :178 / :194 | MATCHES | MATCHES |
| 9 | `xack` | :209 / :210 | MATCHES | MATCHES |
| 10 | `xdel` | :155 / :156 | MATCHES | MATCHES |
| 11 | `hgetall`/`hset`/`hget`/`hdel`/`publish`/`del`/`llen`/`expire`/`type` | various | MATCHES | MATCHES |

`xrange`/`xrevrange` pass on predis only because 5 args bypass `XRANGE::setArguments`' `count===4` rewrite (`XRANGE.php:35`), so `'COUNT',$count` lands on the wire correctly.

## The three known bugs — all three CONFIRMED

**(a) xadd drops MAXLEN.** Adapter :51 sends `[$stream,$fields,$id,'MAXLEN','~',$maxlen]`. Predis `XADD.php:38` reads `$options = $arguments[3] ?? []` — that's `'MAXLEN'`, a string. Then `$args[] = $arguments[2]` (id), then fields spread.
```
WIRE: ["tg:stream:updates","1-1","f","v"]     // MAXLEN ~50000 — gone
```
**Symptom:** the stream never trims. `RedisStreamSink.php:25-30` says it outright: *"a first real deployment OOMs Redis within days."* Silent, no error.

**(b) xautoclaim `COUNT COUNT`.** Adapter :120 sends `...,'COUNT','100'`. `XAUTOCLAIM.php:26-36` splices 5, then pushes `'COUNT', $arguments[0]` — `$arguments[0]` is `'COUNT'`.
```
WIRE: ["...","grp","c1","60000","0-0","COUNT","COUNT"]
```
**Symptom:** `ERR syntax error`. Reclaim *never runs at all* — not degraded, absent. `IngestConsumer::reclaimStalePending()` (:338) throws every cycle; stalled messages are never recovered.

**(c) xgroup MKSTREAM — predis only.** `XGROUP.php:56` is `if (array_key_exists(4,$arguments) && true === $arguments[4])`.
```
" MKSTREAM" sent -> WIRE: ["CREATE","tg:stream:updates","teleclient","0"]
true sent -> WIRE: ["CREATE","tg:stream:updates","teleclient","0","MKSTREAM"]
```
**Symptom:** no MKSTREAM. On a fresh Redis, `XGROUP CREATE` fails `ERR The XGROUP subcommand requires the key to exist`. Both callers (`IngestConsumer.php:221`, `DaemonCommand.php:841`) catch it — the daemon downgrades to one warning line, then every `XREADGROUP` raises `NOGROUP`.

## New defects**D1 — `xadd` MAXLEN is a hard `TypeError` on phpredis.** Laravel splats positionally onto the *native* method, `Connection.php:124` → `$this->client->{$method}(...$parameters)`. `Redis::xAdd(string $key, string $id, array $values, int $maxlen = 0, bool $approx = false, ...)`. Arg4 `'MAXLEN'` hits `int $maxlen`.
```
TypeError: Argument #4 ($maxlen) must be of type int, string given
```
Not silent — it throws before the command is sent. **Symptom:** every publish with maxlen dies. Covers the main stream (`RedisStreamSink.php:43`), the DL stream, and the replay paths (`IngestConsumer.php:406,452,577`).

**D2/D3 — `xrange`/`xrevrange` throw on phpredis.** `Redis::xRange(string $key,string $start,string $end,int $count=-1)`; `'COUNT'` hits `int $count`, and the 5th arg is one past the signature.
```
TypeError: Argument #4 ($count) must be of type int, string given
```
**Symptom:** DL replay (`IngestConsumer.php:390`) and `OpsReadModel.php:197` recent-message reads are dead. The phpredis `xrevrange` bounds order (`$end, $start`) is correct — only COUNT is wrong.

**D4 — `xautoclaim` throws on phpredis** (note: arg #4 is fine — `'60000'` coerces to int in weak mode; the failure is arg #6).
```
TypeError: Argument #6 ($count) must be of type int, string given
```

All four throw `TypeError`, which `PhpRedisConnection::command()`'s catch (`RedisClusterException|RedisException|ErrorException`, :634) does **not** catch — so retry/reconnect never engages and it escapes as a fatal, not a `RedisException`.

**D6 — `xpending` extended form collapses to the summary form (predis, LATENT).** Adapter :86-88 builds `[$stream,$group,$start,$end,$count]`. `XPENDING.php:36-42` reads `[2]`=minIdleTime, `[3]`=start, `[4]`=end, `[5]`=count — there's an off-by-one; predis expects a `null` placeholder at index 2. `$count` lands in the `end` slot, index 5 is absent → `$count === null` → the entire extended block is skipped.
```
WIRE: ["tg:stream:updates","grp"]     // range silently discarded
```
**Symptom:** you get the 4-element summary instead of the requested range. **Not currently reachable** — the sole production caller `IngestConsumer.php:325` passes2 args (summary form), which is correct. A real trap for the next caller, not a live outage.

**Correction to my child lane:** it reported `xgroup` as a phpredis `TypeError` on `$mkstream`. **That is wrong.** `Connection.php` declares no `strict_types`, so weak-mode coercion applies, and I verified `takesBool('MKSTREAM') === true`. Arg5 is a *string-to-bool* slot, which coerces. Bug (c) is **predis-only**; on phpredis `'MKSTREAM'` happens to work by accident.

## Why the suite misses all of this

`tests/Bus/LaravelRedisAdapterStreamVerbsTest.php:358` builds the fake connection with `createStub(PhpRedisConnection::class)` and stubs `command()` itself. Line 94 asserts `'MAXLEN','~',1000` as the *expected* argv. The tests encode the bugs as expectations — they assert the array never reaches predis's `setArguments` or phpredis's typed signature.

## Stale premise worth flagging

`LaravelRedisAdapter.php:249-252` asserts *"predis/predis ^3.6 is the ONLY driver here (no ext-redis: `phpversion('redis')` is false)"*. On this machine `phpversion('redis')` returns **`6.3.0`** — ext-redis is loaded. That false premise is what keeps the phpredis branch untested. Reachability is gated by `src/Laravel/config/teleframe.php:355`, defaulting to `predis`, so D1–D4 are latent until `TELEFRAME_REDIS` is set otherwise — but the branch is live-reachable and unguarded.

## Wider `src/` sweep (child lane, 31 call sites examined)

Cleared against real vendor signatures: all **AWS S3** (`AwsSdkS3Gateway.php:64-97` — `Bucket`/`Key`/`Body` are real members, required sets satisfied); all **AMQP** (uses the setter API `setName`/`setFlags`/`setArgument`, immune to the positional passive/durable/exclusive/auto_delete swap); all **Centrifugo** (`HttpCentrifugoBridge.php:18,23`); all **Temporal** (`SdkTemporalScheduleClient.php` — `start()` is genuinely variadic); `RelayTicketBroker.php:208` `eval()`; `MirrorShape.php` PDO (single SQL string, no argv). **No new defect in this class outside the Redis adapter.**

Two caveats: child B labelled predis `xpending` UNVERIFIED — I covered it above as D6. And child A disclosed that one probe hit a loopback Redis and got `NOAUTH`, executing nothing; every other finding is reflection- or source-only. My own verification was reflection plus offline probes — no server, no network, no DB. No repository file was read-modified, staged, or committed; scratch files are confined to `/tmp/tfprobe/`.
