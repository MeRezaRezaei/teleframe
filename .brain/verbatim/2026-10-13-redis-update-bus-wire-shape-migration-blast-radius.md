S1 PHASE 0 lane A — BLAST RADIUS. Repo: /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command needs `timeout -k 5 <secs>`.

We are about to change the wire shape of the Redis update bus. The stream key `tg:stream:updates` and consumer group `teleclient` are FROZEN (`AGENTS.md` — renaming them breaks live streams), but the ENTRY SHAPE is changing: it will go from `{account_id, update, ts}` (the entire decoded update inlined, `src/Teleframe/Bus/StreamSchema.php:50-52`) to carrying an ID of the committed row instead of the payload.

A half-migrated fleet drops every update silently, so the consumer list must be COMPLETE before anything is written.

DELIVERABLE: an exhaustive inventory.

1. EVERY writer to the stream:
   `timeout -k 5 60 grep -rniE "xadd|tg:stream:updates|RedisStreamSink|StreamSchema::encode" src/ bin/ tests/ --include='*.php' | head -40`
   For each writer: file:line, and whether it encodes via `StreamSchema::encode()` or writes a raw shape.

2. EVERY reader:
   `timeout -k 5 60 grep -rniE "xreadgroup|xread\(|xack|StreamSchema::decode|consumer.*group|->group\(" src/ tests/ --include='*.php' | head -50`
   For each reader: file:line, and — this is the part that matters — **which fields of the entry it actually reads**. If it reads `entry['update']` it breaks; if it reads only `account_id` and `ts` it does not. Quote the read.

3. The canonical decode path: read `src/Teleframe/Bus/StreamSchema.php` IN FULL and report the exact current entry shape, every validation `decode()` performs, and every field name. This becomes the compatibility surface.

4. Tests that pin the current shape:
   `timeout -k 5 60 grep -rrlE "StreamSchema|stream:updates|RedisStreamSink" tests/ | head -20`
   List every test file that will need updating, with the assertion that pins the old shape.

5. Check for OTHER redis consumers outside the bus (realtime/centrifugo, tstore, daemon) that read the same stream:
   `timeout -k 5 60 grep -rniE "xread|xadd|xack" src/Laravel/Realtime src/Teleframe/Realtime src/Teleframe/Store src/Teleframe/Daemon 2>/dev/null | head -30`

6. REPORT THE ORDERING FACT: confirm from the code whether anything currently guarantees the stream write happens after the DB commit. Cite `src/Teleframe/Ingest/Events/UpdateStored.php` (ShouldDispatchAfterCommit) and the producer path `src/Teleframe/Daemon/AccountWorker.php` / `src/Laravel/Console/DaemonCommand.php`.

Return: three lists — writers (file:line · shape), readers (file:line · fields read · BREAKS/SAFE), tests-to-update (file · assertion). Then the ordering confirmation in one paragraph. Then one line: the single riskiest reader. No preamble.

I'll run the inventory now.

## WRITERS| # | file:line | shape written |
|---|---|---|
| 1 | `src/Teleframe/Bus/RedisStreamSink.php:43-51` | **The only primary writer.** `xadd(StreamSchema::STREAM, '*', ['account_id'=>(string)$id, 'update'=>StreamSchema::encode([...]), 'ts'=>(string)$ts], ['maxlen'=>50000])`. Encodes via `StreamSchema::encode()`. Payload inlined. |
| 2 | `src/Teleframe/Bus/IngestConsumer.php:407` | DL replay → main stream. **Raw shape pass-through**: `$payload = $fields; unset(reason,error); xadd(STREAM,'*',$payload,...)`. No encode. Re-publishes whatever fields the DL entry had. |
| 3 | `src/Teleframe/Bus/IngestConsumer.php:496` | Routed forward → target stream. **Raw shape pass-through**: `xadd($target,'*',$fields,...)`. No encode. |
| 4 | `src/Teleframe/Bus/IngestConsumer.php:658` | Dead-letter publish → `tg:stream:dead-letter`. **Raw shape pass-through**: `xadd(DL,'*',$fields + $tag,...)`. |
| 5 | `bin/standalone-smoke.php:178` | `SmokeRedis::xadd` test double — not a writer of record. |

Two of the four real writers (`#2`, `#3`, `#4`) copy `$fields` verbatim and never call `encode()` — a shape migration that only changes `RedisStreamSink` leaves these three emitting/forwarding whatever they received, i.e. the DL and routed-target streams become mixed-version by construction.

## READERS

| # | file:line | fields read | verdict |
|---|---|---|---|
| 1 | `src/Teleframe/Bus/IngestConsumer.php:478` | `$entry = StreamSchema::decode($fields['update'] ?? '');` then `$entry['update']` at **:493** (`RouteTable::matchIn($routes, $entry['update'])`), **:504** (`($this->onRouted)($entry['update'], (int) $entry['account_id'])`), **:524** (`($this->mirrorIngester)($entry['update'], (int) $entry['account_id'])`), **:549** (`$this->client->ingest($entry['update'], $entry['account_id'])`), plus `$entry['account_id']` at :555 | **BREAKS** — reads the full payload four separate times |
| 2 | `src/Teleframe/Bus/IngestConsumer.php:637` | `StreamSchema::decode($fields['update'] ?? '');` in `retryable()` | **BREAKS** — throws on the new shape, DL replay would classify every new entry as poison and refuse to replay |
| 3 | `src/Teleframe/Bus/IngestConsumer.php:266, 278` | `xreadgroup(GROUP, consumer, [STREAM => BATCH], '0' / '>')` — entry ids only, no fields | **SAFE** (transport) |
| 4 | `src/Teleframe/Bus/IngestConsumer.php:663` | `xack(STREAM, GROUP, [$entryId])` — id only | **SAFE** |
| 5 | `src/Teleframe/Bus/IngestConsumer.php:326, 339` | `xpending` / `xautoclaim` — summary counts + entry ids | **SAFE** |
| 6 | `src/Laravel/Console/DoctorCommand.php:244-343` | `XINFO GROUPS` / `XLEN` — group presence and counts | **SAFE** |
| 7 | `src/Teleframe/Supervisor/OpsReadModel.php:200-206` | DL entries: `$fields['reason']`, `$fields['error']`, `$fields['account_id']`, `$fields['ts']` — **never `$fields['update']`** | **SAFE**, conditional on `account_id` + `ts` surviving as top-level Redis fields |
| 8 | `src/Teleframe/Control/AccountUpdateStream.php:24-90` | Reader is an **injected `Closure(): array<string,mixed>\|null`**; expects a decoded update array. No live-bus wiring exists anywhere in `src/` (only `tests/Teleframe/Control/`). | **SAFE today** (never dialed), but the seam's *contract* is "return one decoded update" — whoever wires it in production will break |
| 9 | `src/Laravel/Console/IngestCommand.php:74`, `src/Laravel/Console/DaemonCommand.php:945` | `ensureGroup()` — group creation only | **SAFE** |

No `xread`/`xadd`/`xack` exists anywhere under `src/Laravel/Realtime`, `src/Teleframe/Realtime`, `src/Teleframe/Store`, or `src/Teleframe/Daemon` — the zero-hit result is real, not a path error. Centrifugo (`UpdateStoredCentrifugoListener`), tstore, and the daemon reach the stream only *through* `IngestConsumer`, so there is exactly one payload-consuming reader in the fleet.

## TESTS TO UPDATE

| file | assertion that pins the old shape |
|---|---|
| `tests/Bus/StreamSchemaTest.php:30` | `assertStringStartsWith('{"account_id":42,"update":', $first)` — byte-prefix, key order |
| `tests/Bus/StreamSchemaTest.php:26-27` | encode is key-order-independent |
| `tests/Bus/StreamSchemaTest.php:59` | `assertSame($entry, StreamSchema::decode(StreamSchema::encode($entry)))` round-trip |
| `tests/Bus/StreamSchemaTest.php:73-77` | data provider `'json string'`, `'missing update key'`, `'update not an array'`, `'missing ts key'` — literal JSON payloads |
| `tests/Bus/RedisStreamSinkTest.php:34` | `assertSame($update, StreamSchema::decode($fields['update'])['update'])` |
| `tests/Bus/RedisStreamSinkTest.php:39` | `$entry = StreamSchema::decode($fields['update'])` |
| `tests/Bus/IngestConsumerTest.php:99-100` | seeds `'update' => 'this is not json'` as a poison entry |
| `tests/Bus/IngestConsumerTest.php:119` | `assertSame($routed, StreamSchema::decode($targets[0][1]['update'])['update'])` — routed-target payload |
| `tests/Bus/IngestConsumerTest.php:174` | `StreamSchema::decode($dead[0][1]['update'])['update']` — DL payload |
| `tests/Bus/IngestConsumerTest.php:367-370, 393` | encode-then-decode round-trip through the routed path |
| `tests/Bus/IngestConsumerTest.php:421-422` | `'update' => StreamSchema::encode([...])` poison/retryable fixture |
| `tests/Bus/BusProductionDrainTest.php:500` | `xadd(STREAM,'*',['update' => 'not-json-'.$i])` |
| `tests/Bus/BusProductionDrainTest.php:595-598` | `'account_id'=>'42', 'update'=>StreamSchema::encode([...])` end-to-end drain fixture |
| `tests/Bus/IngestConsumerFleetSafetyTest.php:189-195` | routed-update fixture seeded raw on the stream |
| `tests/Bus/LaravelRedisAdapterTest.php:46-56, 104` | `xadd($stream,'*',['account_id'=>'42','update'=>'{"x":1}'])` + exact-entry assertions |
| `bin/standalone-smoke.php:549` | `StreamSchema::decode(StreamSchema::encode($entry)) === $entry` |

`tests/Bus/RouteTableTest.php`, `RouteTableSnapshotCostTest.php`, `LaravelRedisAdapterStreamVerbsTest.php`, `tests/Config/ConfigKeyRegistry.php`, `tests/Standalone/PlainPhpLoadTest.php`, `tests/Laravel/DoctorHonestyTest.php`, `tests/Laravel/Console/SuperviseCommandTest.php`, `tests/Supervisor/OpsReadModelTest.php`, `tests/Control/*`, `tests/Ingest/SeqLessFrameKeyedUpdateTest.php`, `tests/App/AppReachabilityIntakeTest.php` reference `StreamSchema`/`RedisStreamSink` for **constants and construction only** — no shape assertion, no update.

## ORDERING

Nothing guarantees the stream write happens after the DB commit — **the opposite holds, and it is structural, not incidental.** `UpdatePollerService::processUpdate()` (`src/Laravel/Services/UpdatePollerService.php:723`) calls `$this->sink->handle($update, $source)` on the raw update as it arrives off the wire; `RedisStreamSink::handle()` (`src/Teleframe/Bus/RedisStreamSink.php:39-54`) xadds immediately and returns `true`. **No database is touched anywhere on this path** — `AccountWorker::run()` (`src/Teleframe/Daemon/AccountWorker.php:107`) hands the sink to `AccountPoller`, and `DaemonCommand.php:475` is the only production construction site of `RedisStreamSink`. The commit happens strictly *downstream*, in the consumer: `IngestConsumer::handleEntry()` calls `$this->client->ingest($entry['update'], $entry['account_id'])` (`IngestConsumer.php:549`), which is where the root transaction and `UpdateStored` live — and `UpdateStored` implements `ShouldDispatchAfterCommit` (`src/Teleframe/Ingest/Events/UpdateStored.php:53`), which is enforced by `Illuminate\Events\Dispatcher::dispatch()` registering the listeners as a transaction callback, exactly as the docblock documents. So the marker guarantees *commit-before-listeners* on the consumer side; it says nothing about the producer side, because the producer is upstream of the commit. **The row the new entry would have to reference does not exist at the moment the entry is written** — it is created by the very consumer that would read the id. The migration cannot be a payload→id swap on the entry; it inverts the direction of data flow, and the id only becomes available on the consumer's *output* side.

**Riskiest reader: `src/Teleframe/Bus/IngestConsumer.php:478` (`handleEntry`) — four separate `entry['update']` reads through three distinct downstream consumers (route matcher, mirror ingester, BC `ingest()` face), all of which become `null` under the new shape and fail silently rather than loudly.**
