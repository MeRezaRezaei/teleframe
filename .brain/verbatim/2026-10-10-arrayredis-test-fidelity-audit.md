You are an L3 READ-ONLY investigator in the repo /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto package called "teleframe").

CONTEXT: A hunt for "test-fidelity defects" — defects in production code that survived because a TEST DOUBLE lies about the shape of the thing it fakes. Three are already confirmed and are CONTEXT, not your task:
(1) tests/Support/ArrayRedis.php:295 fabricates an XPENDING summary row `['name'=>'total','pending'=>N]`; real Redis XPENDING returns `[count, minId, maxId, {consumer: n}]`. Production IngestConsumer::pendingTotal() (src/Teleframe/Bus/IngestConsumer.php:593) uses array_key_last($summary) so it reads the consumers map, making crash-reclaim dead code.
(2) tests/Support/FakeStoreApi.php:386 declares 'fetch' with ZERO args vs production fn (string $fetchName): string.
(3) tests/Core/MTProto/Transport/Obfuscated2CodecTest.php:70-71 is circular.

YOUR SLICE (only these files — do not wander into other slices):
- tests/Support/ArrayRedis.php (478 lines)
- every test that consumes ArrayRedis: grep for `ArrayRedis` across tests/ (e.g. tests/Bus/*, tests/Ingest/*)
- production side: src/Teleframe/Bus/* (IngestConsumer, LaravelRedisAdapter, any publisher/stream code), and the real Redis semantics it imitates. The composer requires predis/predis ^3.6 and illuminate/redis. READ THE REAL PREDIS SOURCE in vendor/predis/predis/src/Client.php and vendor/predis/predis/src/Command/* to get EXACT real return shapes for every command ArrayRedis stubs. Vendor dir is authoritative — use it, do not guess from memory.

METHOD — prove every claim by reading BOTH sides:
- For EVERY public method of ArrayRedis, find the real Redis/Predis counterpart and record: the real method name, real arity, real return type/shape (quote vendor source with file:line), vs the fake's.
- Report every: arity mismatch, return-shape mismatch, wrong key name, wrong array shape, wrong constant, wrong default, missing command, extra command, and any BEHAVIOURAL difference (an error the real one raises that the fake never raises — e.g. WRONGTYPE on wrong key type, NOAUTH, connection loss, Lua/scripting errors, XADD/XREAD semantics, XAUTOCLAIM/XCLAIM cursor semantics, XGROUP behaviour, blocking semantics, key expiry).
- Pay special attention to: stream commands (XADD, XREAD, XREADGROUP, XACK, XAUTOCLAIM, XCLAIM, XPENDING, XINFO), key expiry/TTL, MULTI/transaction support, Lua EVAL/EVALSHA (does ArrayRedis implement them at all? if absent, what production code paths would break under the fake?), SCAN, and type errors.
- Then find TESTS THAT PIN A BUG: tests whose expected value encodes the ArrayRedis lie rather than correct Redis behaviour. Quote the test line and the production line it should agree with.

RULES (ABSOLUTE):
- NEVER edit, create, stage, commit, revert, stash, or checkout anything in the repo. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Do NOT run the full test suite. Do not run phpunit at all — static reading only.
- You MAY write throwaway probe scripts to /tmp/fidelity/ ONLY.
- Bound every command: `timeout -k 5 <secs> <cmd>` with 10-60 secs. Exit 124 is a named failure to report, not a silent retry.

FIRST ACTION (before anything else): append one row to /tmp/fidelity/registry.md with: agent id, level L3, rung (EXECUTION), parent L2 test-fidelity lane, assigned artifact, start time. Create the file if needed.

DELIVERABLE: write your full findings to `/tmp/fidelity/slice-redis.md` as markdown. Then RETURN to me only: (a) the inventory table for your slice (class, file:line, what it fakes, real interface signature — verified), (b) your numbered divergences each with side-by-side quoted production vs fake snippets and file:line, (c) tautologies/bug-pinning tests you found, (d) a one-paragraph systemic read. Be dense and specific. Quote code. No speculation — if you did not verify it, say so.

I'll start with the registry, then read both sides.

Key finding forming: predis's `XADD::setArguments` expects options as an **array**, but `LaravelRedisAdapter` passes `'MAXLEN','~',$maxlen` as positional strings. Probing it directly.

Findings complete. Writing the deliverable.

Full report: `/tmp/fidelity/slice-redis.md`

## (a) Inventory — `ArrayRedis` (478 L) vs verified real interface

| ArrayRedis method | file:line | Real counterpart (vendor-verified) |
|---|---|---|
| `xadd(string,string,array,array): string` | :51 | `Predis\...\XADD.php:33-78` — options read from `$arguments[3]` **as an array** |
| `command(string,array): mixed` | :106 | `Illuminate\...\Connection.php:119-140` → `Predis\Client::__call` (`Client.php:334`); **any** verb |
| `xreadgroup(...)` | :146 | `XREADGROUP.php:28-64` — `[g,c,COUNT,BLOCK,NOACK,STREAMS,…]`, reply a **list** of `[stream,[[id,[f,v]],…]]` |
| `xack` :179 / `hset` :203 / `hdel` :132 / `hgetall` :196 / `hget` :254 / `xdel` :395 | | arity ✓; `HGETALL.php:33-46` parses RESP2 flat→assoc ✓ |
| `publish` :211 / `subscribe` :221 | | loopback; **adapter refuses both** (`LaravelRedisAdapter.php:232-240`, `:281-296`) |
| `del` :226 | | `DEL.php` returns **1**/key |
| `llen` :242 | | `LaravelRedisAdapter.php:303-314` TYPE-dispatch; `TYPE.php:33-50` |
| `expire(string,int): bool` | :259 | `EXPIRE.php` — sets a real TTL |
| `xpending(...)` | :274 | `XPENDING.php:53-70` → `[N, minId, maxId, {consumer:n}]` |
| `xautoclaim(...)` | :310 | `XAUTOCLAIM.php:24-43` argv builder, **no parseResponse** → RESP23-element list |
| `xrange` :351 | | `XRANGE.php:33-61` ✓ |
| `xrevrange` :379 | | `XREVRANGE extends XRANGE`; numeric (ms,seq) order + real range |
| `warpTime`/`streamEntries`/`hgetallCalls` | :417/:452/:194 | test-only, no Redis analogue |

Absent: `eval`, `multi`, `scan`, `xinfo`, `type`, `xclaim`, blocking `xread` — **checked clear**: the only Lua users (`RelayTicketBroker.php:208`, `BackupRunner.php:350`) take an Illuminate connection, not the contract.

## (b) Divergences (18; the load-bearing ones)

**D1 — MAXLEN is silently dropped: production never trims the stream.**
```php
// src/Teleframe/Bus/LaravelRedisAdapter.php:51
? $this->connection->command('xadd', [$stream, $fields, $id, 'MAXLEN', '~', $maxlen])
// vendor/…/Command/Redis/XADD.php:38
$options = $arguments[3] ?? [];   // the STRING 'MAXLEN'; every isset() below is false
```
Probe: `ARGV: ["tg:stream:updates","*","a","1"]` — trim gone. The double honours it (`ArrayRedis.php:79-97`). Defeats `RedisStreamSink.php:22-31` ("OOMs Redis within days") and `DL_MAXLEN=10_000`.

**D2 — XAUTOCLAIM count becomes the literal string `COUNT`.**
```php
// LaravelRedisAdapter.php:118-121
command('xautoclaim', [$stream,$group,$consumer,(string)$minIdleMs,$start,'COUNT',(string)$count])
// vendor/…/XAUTOCLAIM.php:26-36
$processedArguments = array_splice($arguments, 0, 5);
if ($arguments[0] !== null) array_push($processedArguments, 'COUNT', $arguments[0]);
```
Probe: `ARGV: [...,"60000","0-0","COUNT","COUNT"]` → `ERR syntax error`. Masked by D3.

**D3 — XPENDING: `pendingTotal()` reads the consumers map ⇒ reclaim is dead code.**
```php
// IngestConsumer.php:595-601$row = $summary[array_key_last($summary)] ?? null;   // predis index 3 = {consumer:n}
$count = $row['pending'] ?? $row[1] ?? 0;             // neither key exists → 0
// ArrayRedis.php:295 — matches NEITHER driver
$rows[] = ['name' => 'total', 'pending' => $total, 'min' => null, 'max' => null];
```
Executed: `XPENDING::parseResponse([3,'1-0','3-0',[['c1','2']]])` → `[3,"1-0","3-0",{"c1":2}]`. phpredis is equally wrong (`LaravelRedisAdapter.php:100-104` re-indexes, so `'consumers'` lands last) — phpredis's own shape **unverified** (no C source). Also `LaravelRedisAdapter.php:82-89` mis-slots the extended form; probe: `['s','g','-','+',100]` → `ARGV ["s","g"]`.

**D4 — `XGROUP CREATE` loses MKSTREAM.**
```php
// IngestConsumer.php:221-227 (and DaemonCommand.php:841)
['CREATE', STREAM, GROUP, '0', 'MKSTREAM']   // string
// vendor/…/XGROUP.php:56
if (array_key_exists(4, $arguments) && true === $arguments[4]) { … 'MKSTREAM' }
```
Probe: string → `ARGV ["CREATE",…,"0"]`; `true` → includes MKSTREAM. Double ignores arg 4 entirely (`ArrayRedis.php:126-127`) → fresh-Redis path untestable.

**D5 — no NOGROUP.** `ArrayRedis::xreadgroup()` never consults `$this->groups`; probe returns entries for a never-created group. `IngestConsumerTest.php:63-72` never calls `ensureGroup()` and still consumes.

**D6 — `'0'` re-read doesn't reset idle** (`ArrayRedis.php:163-169` touches no `deliveredAt`). Probe: after two 0-reads 61 s apart, `xautoclaim(60s)` still claims; real Redis resets idle on every delivery — inverting `IngestConsumer.php:108-132`'s slow-worker hazard.

**D7 — `xrevrange` ignores bounds and sorts lexically** (`:379-393`, `rsort`, never `inRange`/`compareIds`). Probe, 13 entries in1 ms: `xrevrange(s,'+','-',4)` → `100-9,100-8,100-7,100-6` (real: `100-12…100-9`); with bounds `105-0/102-0` it returned **all 13**. Consumer: `OpsReadModel.php:189-197`.

**D8** `del()` leaves groups+pending alive (real `DEL` destroys groups) — probe: re-CREATE throws BUSYGROUP where Redis succeeds. **D9** `del()` returns 2 for a key that is both stream and hash (real 1). **D10** no WRONGTYPE/NOAUTH/connection error at all. **D11** `expire()` discards `$seconds` — `STRIKE_TTL` and `UpdateDedup::TTL_SECONDS` unfalsifiable. **D12** `xautoclaim` returns only the phpredis shape; `$raw[1]` and `normalizeEntries`' pair branch (`IngestConsumer.php:625-631`) are dead in every test; cursor = last *claimed* not last *scanned*. **D13** returns XDEL'd entries with empty fields → silently dead-lettered as poison. **D14** `xadd` accepts stale/duplicate ids and overwrites in place. **D15** `hgetallCalls` is an instrument inside the double. **D16** loopback `publish` proves a path the adapter refuses; and `LaravelRedisAdapter.php:250-252` claims `phpversion('redis') is false` — on this host it is **6.3.0**, and Laravel defaults to `REDIS_CLIENT=phpredis`. **D17** `command()` implements 1 verb; `DoctorCommand.php:257,278` needs `ping`/`xinfo` — `DoctorHonestyTest` dodges with `createStub`. **D18** absent verbs — clear.

## (c) Tests that pin a bug
- **T1** `BusProductionDrainTest.php:531-537` — the helper *is* `IngestConsumer.php:595` re-implemented; `:473` can never fail.
- **T2** `IngestConsumerTest.php:329` "stale orphan reclaimed" — unreachable on predis; green only via the fabricated row. Same at `:441-478`, `IngestConsumerFleetSafetyTest.php:153-172`.
- **T3/T4/T5** `LaravelRedisAdapterStreamVerbsTest.php:80-97`, `:184-196`, `:125-143` — assert the array handed to `Connection::command()`, never the argv predis builds. T4 literally asserts D2 as a feature.
- **T6** `LaravelRedisAdapterTest.php:160` sends `true` — the form production never sends.
- **T7** `IngestCommandTest.php:185-193` `=== 'OK'` on a double that always returns OK.
- **T8** `UpdateDedupTest.php:41-46` `test_keys_expire` asserts the key **survives**.
- **T9** `OpsReadModelTest.php:96-104` seeds one DL entry — newest-first never observed.
- **T10** `ArrayRedisTest.php:109` `del(...) === 2` doesn't distinguish correct from double-counting.

## (d) Systemic read
The double is not a simplification of Redis but a **second, independent implementation of the bus verbs**, and it is more forgiving than Redis at exactly the points where Redis would have refused the production call. That is the mechanism: `LaravelRedisAdapter` hands predis an `XADD` whose MAXLEN predis silently drops (D1), an `XAUTOCLAIM` whose count predis turns into `COUNT` (D2), and an `XGROUP CREATE` whose string MKSTREAM predis drops (D4) — all executed correctly by the double, because the double never goes through predis' command classes. Its own lies stack a second layer: the fabricated `XPENDING` total row (D3) makes crash-reclaim look alive when `pendingTotal()` is 0 on both drivers — and D2/D3 currently mask each other, so fixing either alone converts a silent no-op into a thrown syntax error. Beneath that, the double invents the two guarantees the bus leans on hardest: that a group exists (D5) and that idle resets on re-delivery (D6, inverted rather than merely untested), making `ensureGroup()` and the per-process-consumer-name safety property unfalsifiable. Where it is faithful it is faithful wrongly — exact trim vs approximate, lexical order vs its own documented numeric comparator, double-counted DEL, and a reply shape matching `phpredis`, which is actually installed here and is Laravel's default. The most dangerous tests are the ones that assert the adapter's *input arrays* rather than the argv a driver builds from them: precise, well-commented, green against code that emits commands no Redis accepts. The generalisation: **a double that re-implements a library's command semantics is trustworthy only if it re-implements them by calling that library** — `ArrayRedis` calls nothing, so every shared property is coincidence and every differing property is a place production was never tested.
