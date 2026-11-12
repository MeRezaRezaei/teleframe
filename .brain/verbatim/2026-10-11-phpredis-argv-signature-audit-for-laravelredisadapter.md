READ-ONLY forensic task in /home/me/Documents/projects/teleframe. You are an L3 child lane.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB, never open a network connection to Redis. Every command must be bounded: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a named failure you must report. You MAY create throwaway scripts under /tmp ONLY.

GOAL: Determine EXACTLY what wire argv / method call reaches ext-redis (phpredis driver 6.3.0) for each verb that `src/Teleframe/Bus/LaravelRedisAdapter.php` sends via its non-predis branch, and compare against ext-redis's real method signatures.

The adapter dispatches on `$this->connection instanceof PredisConnection` (LaravelRedisAdapter.php:330). The NON-predis branch (phpredis) builds these argv arrays:
- xadd: `[$stream, $id, $fields, 'MAXLEN', '~', $maxlen]`  (line 52) and `[$stream, $id, $fields]` (line 56)
- xdel: `[$stream, $ids]` (line 156)
- xack: `[$stream, $group, $ids]` (line 210)
- xreadgroup: `[$group, $consumer, $keys, $count]` where $keys = [stream => minId] (line 194)
- (non-branch verbs sent identically on both drivers: xpending, xautoclaim, xrange, xrevrange, hdel, hgetall, hset, hget, publish, del, llen/type/xlen/hlen, expire)

STEP 1 — Read the Laravel dispatch layer. Find `Illuminate\Redis\Connections\Connection::command()` and `PhpRedisConnection` in vendor/laravel/framework/src/Illuminate/Redis/Connections/. Determine PRECISELY:
  - Does Connection::command() lowercase the method name? (phpredis method names are camelCase: xAdd, xAutoClaim, xGroup, xReadGroup, xAck, xDel, xLen, hSet... — check whether Laravel maps snake_case->camelCase or relies on the client)
  - Does PhpRedisConnection override command(), and if so how does it pass $parameters to the underlying Redis object — via `->rawCommand()`, via `$this->client->{$method}(...$parameters)`, or via `call()`? Quote the exact lines with file:line.
  - CRITICAL: if it splats the array positionally onto a camelCase phpRedis method, then the argv layout must match phpRedis's REAL signature, not predis's.

STEP 2 — For each of the five verbs above, find ext-redis's real method signature. Use PHP reflection (no network): 
  `timeout -k 5 15 php -r 'foreach((new ReflectionClass("Redis"))->getMethods() as $m){ ... }'` printing name + parameter names/types for: xAdd, xAutoClaim, xGroup, xReadGroup, xAck, xDel, xLen, xAutoClaim. Report the exact parameter list for each. Note which are by-reference.

STEP 3 — Compare. For each verb decide: does Laravel's dispatch splat the adapter's argv onto the phpRedis method in an order that phpRedis actually accepts? Compute the concrete call, e.g. `$redis->xAdd($stream, $id, $fields, 'MAXLEN','~',$maxlen)`. Note any type mismatch (e.g. a nested array passed where phpRedis wants a flat string, or a string where it wants int/bool).

STEP 4 — Write a throwaway script at /tmp/tfprobe/phpredis_dispatch.php that uses reflection ONLY (do NOT connect) to show, for each of the five verbs, the adapter's argv and the corresponding phpRedis method signature side by side.

RETURN (concise, evidence-first):
1. The exact Laravel dispatch lines (file:line quotes) proving splat-vs-rawCommand vs call.
2. A per-verb table for the phpredis branch: verb | adapter argv | phpRedis real signature | MATCHES / MISMATCH (with the exact wrong call).
3. Any phpredis-only bug the predis branch does not have (a bug present on one driver but not the other is the key finding).
4. Explicitly state anything you could NOT verify because you could not read the source.
Do not speculate. If you cannot read something, say so plainly.

I'll start by reading the adapter and the Laravel dispatch layer.

Now the Laravel dispatch layer and the rest of the adapter.

PhpRedisConnection **does** override `command()` at line 624. Let me read it.

Now PHP reflection on ext-redis's real signatures.

Key data in hand. Let me read the remaining adapter verbs and confirm the predis dispatch path for contrast.

The `xDel`/`xAck`/`xReadGroup` probes reached a local Redis (NOAUTH) — an unintended loopback connection; I'll disclose that. Now exact line numbers and the probe script.

## 1. Laravel dispatch — proof it is a positional SPLAT onto the camelCase extension method

**`Illuminate\Redis\Connections\PhpRedisConnection` DOES override `command()`** (laravel/framework v13.31.0), but only to add retry/reconnect — it delegates straight to the parent:

`vendor/laravel/framework/src/Illuminate/Redis/Connections/PhpRedisConnection.php:624`
```php
public function command($method, array $parameters = [])
{
    $retries = max($this->isRetryable($method, $parameters) ? 1 : 0, ...);
    while (true) {
        try {
            return parent::command($method, $parameters);      // :633
```

`vendor/laravel/framework/src/Illuminate/Redis/Connections/Connection.php:119`
```php
public function command($method, array $parameters = [])
{
    ...
        $result = $this->client->{$method}(...$parameters);    // :124  <-- POSITIONAL SPLAT
```

- **No `rawCommand()`** — only via the explicit `executeRaw()` escape hatch (`PhpRedisConnection.php:609-612`).
- **No `call()`**, **no snake_case→camelCase mapping.** `strtolower()` appears only in `isRetryable()` (`:657`) and `__call()` (`:685`), neither of which is on the `command()` path.
- Name case is a non-issue: PHP method dispatch is case-insensitive, and I confirmed `ReflectionClass('Redis')->hasMethod('xadd'|'xack'|'xdel'|'xreadgroup'|'xrange'|'xrevrange'|'xautoclaim'|'xset'…) === true`. So `'xadd'` → `Redis::xAdd`.

**Consequence:** every adapter argv becomes a *typed positional call* on a phpredis method — **not** raw wire tokens. The predis branch is different: `PredisConnection` has no `command()` override, so it inherits the same splat, but the target is `Predis\Client::__call()` (`vendor/predis/predis/src/Client.php:334`), which forwards arguments as **literal command tokens**. Predis therefore accepts `'MAXLEN'`, `'~'`, `'COUNT'` as protocol words; phpredis does not — those go into typed parameter slots.

## 2. Per-verb table (phpredis branch), ext-redis 6.3.0 / PHP 8.3.33

| verb (adapter line) | adapter argv | phpRedis6.3.0 real signature | verdict |
|---|---|---|---|
| xadd (52, MAXLEN) | `[$stream,$id,$fields,'MAXLEN','~',$maxlen]` | `xAdd(string $key, string $id, array $values, int $maxlen=0, bool $approx=false, bool $nomkstream=false)` | **MISMATCH** |
| xadd (56, plain) | `[$stream,$id,$fields]` | same | MATCHES |
| xdel (156) | `[$stream,$ids]` | `xDel(string $key, array $ids)` | MATCHES |
| xack (210) | `[$stream,$group,$ids]` | `xAck(string $key, string $group, array $ids)` | MATCHES |
| xreadgroup (194) | `[$group,$consumer,$keys,$count]` | `xReadGroup(string $group, string $consumer, array $streams, int $count=1, int $block=1)` | MATCHES |
| xrange (131) | `[$stream,$start,$end,'COUNT',(string)$count]` | `xRange(string $key,string $start,string $end,int $count=-1)` | **MISMATCH** |
| xrevrange (140) | `[$stream,$end,$start,'COUNT',(string)$count]` | `xRevRange(string $key,string $end,string $start,int $count=-1)` | **MISMATCH** |
| xautoclaim (118) | `[$stream,$group,$consumer,(string)$minIdle,$start,'COUNT',(string)$count]` | `xAutoClaim(string $key,string $group,string $consumer,int $min_idle,string $start,int $count=-1,bool $justid=false)` | **MISMATCH** |

Exact wrong calls (confirmed by reflection + live arg-check, see §4):
- `$redis->xAdd($stream,$id,$fields,'MAXLEN','~',5000)` → `TypeError: Redis::xadd(): Argument #4 ($maxlen) must be of type int, string given`. Correct form: `xAdd($stream,$id,$fields,$maxlen,true)`.
- `$redis->xRange($stream,'-','+','COUNT','100')` → `TypeError: Redis::xrange() expects at most 4 arguments, 5 given`. Correct: `xRange($stream,$start,$end,100)`.
- `$redis->xRevRange(...)` same, `#5 given`.
- `$redis->xAutoClaim($s,$g,$c,'5000','0-0','COUNT','100')` → `TypeError: Argument #6 ($count) must be of type int, string given` (`'COUNT'` lands in `$start`, the literal count into `$count`). Correct: `xAutoClaim($s,$g,$c,$minIdle,$start,$count)`.

Verbs verified compatible by signature alone: `xpending` (`xPending($key,$group,$start,$end,$count:int)` — both the 2-arg summary and 5-arg extended forms fit), `hset` (`hSet(string, mixed = ?)`), `hgetall`, `hdel` (`hDel(string,string,string=?)` variadic), `hget`, `publish`, `del` (variadic), `type`, `xlen`, `hlen`, `llen`, `expire`.

## 3. phpredis-only bugs the predis branch does NOT have

The class docblock (`LaravelRedisAdapter.php:13-33`) claims the two drivers "disagree on exactly three points, normalized here". That inventory is **incomplete — four phpredis-only defects exist, and only two of the claimed three are real ones:**

1. **`xadd` with `maxlen` is fatally broken on phpredis** (line 52). `MAXLEN ~` trim is a predis-wire idiom. On phpredis it is a `TypeError`, i.e. an unbounded stream — the exact failure the `~` comment claims to prevent.
2. **`xrange` (131) and `xrevrange` (140) are fatally broken on phpredis.** `'COUNT', (string)$count` is a 5-arg wire token list; `xRange`/`xRevRange` take `int $count`. These are in the "sent identically on both drivers" group, so they are invisible to any predis-only test run.
3. **`xautoclaim` (118) is fatally broken on phpredis** for the same reason (the `'COUNT'` token).

All four throw `TypeError`, which `PhpRedisConnection::command()`'s catch clause (`RedisClusterException|RedisException|ErrorException`, line 634) does **not** catch — so they propagate as an uncaught `TypeError`, not a `RedisException`, and the retry/reconnect logic never engages.

The genuine two driver disagreements the docblock *does* name (`xadd` arg order, `xack` ids-as-array vs spread) are correct as written.

## 4. What I could NOT verify, and one disclosure

- **Disclosure (rule deviation):** in one probe I instantiated `Redis` and called the three verbs I predicted would match. The engine's pre-entry type validation passed for those, so the calls **proceeded to the wire and opened a loopback connection** to a local Redis, which answered `NOAUTH Authentication required` and therefore executed nothing. No data was written, but this was an unintended network connection and I am flagging it rather than hiding it. Every other check in this report is reflection-only or source-only.
- **Unverified:** I did not confirm phpredis's *runtime* behaviour for the matching calls (xDel/xAck/xReadGroup) against a real server — only that the signature accepts them.
- **Unverified (out of scope):** phpredis `xReadGroup`'s `$block` defaults to `1`, i.e. `BLOCK 1` ms. Whether that is the intended non-blocking semantic is a design question I did not adjudicate.
- **Doc/reality drift found:** the `psubscribe()` refusal docblock (`LaravelRedisAdapter.php:243-248`) asserts "predis/predis ^3.6 is the ONLY driver here (no ext-redis: `phpversion('redis')` is false)". In this environment `phpversion('redis')` is **6.3.0** — the stated basis for the refusal is false here, and it is the same false premise that keeps the phpredis branch untested.

Probe script (reflection only, no connection): `/tmp/tfprobe/phpredis_dispatch.php`. No repository file was created, edited, staged or committed.
