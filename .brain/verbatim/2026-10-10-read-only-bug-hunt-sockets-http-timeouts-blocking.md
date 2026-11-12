You are an L3 read-only bug-hunt child (slice C: sockets/connections, resource release, outbound HTTP timeouts, blocking calls) inside a larger L2 performance lane in the repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing concurrently).

ABSOLUTE RULES — violating any of these fails your lane:
- NEVER edit, create, write, stage, commit, revert, stash, or checkout any file. Read-only.
- NEVER run database migrations. NEVER run `php artisan teleframe:*`. NEVER write to any DB. NEVER connect to any DB or to any external network service.
- Running `vendor/bin/phpunit` is FORBIDDEN.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure, not a silent retry.
- Read-only git only.

YOUR SLICE (other children cover SQL queries/indexes and memory/batching):
1. CONNECTION / SOCKET EXHAUSTION: any place a stream, socket, or file handle is opened per iteration or per request WITHOUT a guaranteed close. IMPORTANT CONTEXT FROM A PRIOR WAVE: `EncryptedConnection` (src/Core/MTProto/Connection/) has NO `__destruct` — that is already known, do not re-report it, but DO check whether every caller closes it explicitly and whether an exception path leaks it. Beyond that: find EVERY OTHER class holding a resource (stream_socket_client, fopen, fsockopen, curl handles, PDO, Redis connections, a file handle in a decoder) that has no destructor AND no guaranteed release on the error path. For each, check the try/finally structure honestly.
2. OUTBOUND HTTP CLIENTS — THIS IS A REQUIRED DELIVERABLE. Enumerate EVERY construction of an outbound HTTP client in src/ (curl_init, new GuzzleHttp\Client, Illuminate Http facade, file_get_contents over http, stream_context_create with a URL, any custom HTTP wrapper). For EACH one, determine and report whether it sets: connect timeout, read/total timeout, and what happens on a non-2xx response (is the body checked, is the error thrown or swallowed). KNOWN: src/Teleframe/Realtime/HttpCentrifugoBridge.php:18 does `new Client($url, $apikey, $secret)` and sets NO curl timeout — already known, still include it in the table for completeness but do not write it up as a new finding. Find every OTHER one. Also check src/Laravel/Console/DoctorCommand.php:111 and src/Laravel/Media/ (S3/storage gateway) and src/Teleframe/Store/.
3. BLOCKING INSIDE A TRANSACTION OR HOT LOOP: a synchronous network call (Telegram RPC, HTTP, S3, Redis pipeline) issued INSIDE a database transaction, or inside a hot loop with no timeout. Trace src/Teleframe/Ingest/ and src/Teleframe/Daemon/ specifically: is any RPC or HTTP issued between a BEGIN and a COMMIT? That holds a DB transaction open across a network round trip.
4. ALGORITHMIC WASTE (O(n^2)): an array_search / in_array / array_keys over the same array inside a loop over that array; a repeated json_decode of the same payload; a strpos/substr scan over a huge blob inside a loop; re-reading or re-parsing a file per iteration. Check the TL tokenizer/parser and the schema registry in src/Core/ and src/Schema/ — those are startup-and-hot paths.

METHOD:
- Quantify: "one socket per N messages", "one TCP connect per poll tick", "connect timeout unbounded => a hung Telegram server pins a worker forever".
- REFUTE every suspicion you do not report — one line on why the handle is actually released or the call is actually bounded.
- Only reachable defects. No style nits. Quote exact file:line.
- Note: src/Teleframe/Ingest/MessageSearchIndexer.php is currently MODIFIED in the working tree by another lane — read on-disk.

RETURN FORMAT (your final message is the only thing the parent sees — be complete and self-contained):
1. Numbered findings. Each: SEVERITY (high/med/low) | file:line | defect in one sentence | scale at which it bites, quantified | confidence | refutation.
2. A REQUIRED TABLE: every outbound HTTP client construction — columns: file:line | construction | connect timeout (yes/no/value) | read/total timeout (yes/no/value) | error handling (thrown / swallowed / ignored). Include the known HttpCentrifugoBridge row.
3. A REQUIRED LIST: every class holding a resource — class | what it holds | has __destruct (y/n) | guaranteed release on success path (y/n) | guaranteed release on exception path (y/n).
4. "RULED OUT" list of tested-and-rejected suspicions with reasons.
Dense, no filler. Do not ask questions; decide and report.

I'll start by mapping the resource-holding and network-call surface in `src/`.

Let me examine the key resource-holding and HTTP client files in parallel.

Let me examine the S3 gateway, StoreService fopen handles, and the Ingest/Daemon transaction paths.

StoreService's fopen paths look properly guarded with try/finally. Let me check the Ingest/Daemon transaction boundaries and the TL parser hot paths.

Let me check the transaction boundaries in Ingest for network calls and examine the TL parser/registry hot paths.

Let me examine the Ingestor transaction path and the RPC/ingest implementation closely.

Let me trace whether any network/RPC call fires inside the ingest transaction.

The ingest transaction is pure DB (search index is DB-only) — no RPC inside. Let me check the Daemon loop and socket-per-tick patterns, plus the TL parser hot paths.

TLRegistry caches well. Let me check `mirrorFileLines` (potential repeated file reads), MethodRegistry, and the socket lifecycle in RelayListener/StreamSocket.

Let me examine RelayServer::serveOnce to check per-client upstream socket closure, and the command-level socket opens.

RelayServer is properly guarded with try/finally. Now let me check WebSocketRelayServer, StreamSocket, the phpcent client's curl behavior, and remaining socket opens.

phpcent vendor dir isn't present locally. Let me find the actual Client class and its transport.

Let me check the phpcent Client defaults (constructor) — since HttpCentrifugoBridge never calls `setTimeoutOption`.

Confirmed: phpcent Client's `connectTimeoutOption`/`timeoutOption` default to null, and curl only applies them if truthy. HttpCentrifugoBridge never sets them → unbounded. Let me verify the bridge's caller error handling and check remaining fopen handles for try/finally.

Let me check the Centrifugo listener error handling and DumpWorkspace release, plus the AMQP/Notify timeouts.

Now let me check the AMQP/Notify connection lifecycle and the tokenizer/per-iteration parsing for algorithmic waste.

The tokenizer dedups via a hash-set (O(n), no O(n²)) — good. Let me check TLDecoder/signature parser for algorithmic waste and the Backfill/Bus hot loops.

TLSignatureParser/TLDecoder are single-pass column cursors — no O(n²). Let me fix the Bus grep and check the account worker's update polling for socket lifecycle.

Let me check the AWS SDK client construction (timeouts), the SchemaRegenerator repeated reads, and the BackfillWorker hot loop.

Let me do a final sweep: AWS SDK default timeouts, any Guzzle/Http facade usage, and confirm no other HTTP client constructions.

Found two more HTTP clients via `Illuminate\Http\Client\Factory`. Let me examine their timeout configuration.

BotClient has a 30s total timeout but let me verify connect timeout and check `TeleframeClient`'s HttpFactory usage.

Let me confirm the AWS SDK's effective default timeouts and check the StoreService sealChunk spool (a resource returned across a loop).

The spool `$wire` is released by `unset()` (refcount →0, immediate close). Let me verify AWS SDK default timeout values and check the DoctorCommand ProbeConnectivity region + finalize the resource list.

Let me do final targeted checks: socket opens inside loops, and how BackfillWorker/connection lifecycle closes.

Let me verify the resolveSource caller at line 150 has proper try/finally.

Let me check whether `DumpWorkspace::release()` is guaranteed on the exception path by its caller.

Let me verify whether `TLRegistry::mirrorLines()` (which re-reads source files per call) is on any hot/repeated path.

I have complete coverage. Compiling the report.

---

# BUG-HUNT SLICE C — sockets/connections, resource release, outbound HTTP timeouts, blocking calls
**Repo:** `/home/me/Documents/projects/teleframe` (branch `main`, dirty, read-only lane)

---

## 1. NUMBERED FINDINGS

### F1 — MEDIUM — `src/Laravel/Store/AwsSdkS3Gateway.php:112-131` — S3/MinIO client built with NO read/total timeout, on a per-chunk hot path
`AwsSdkS3Gateway::client()` constructs `new S3Client([...])` setting only `version/region/endpoint/path_style/credentials` — it never sets `connect_timeout` (SDK falls back to its own ~3.1 s standard default, so connect IS bounded) and never sets an http **read/total** timeout. `getHttpRequestTimeoutInMillis()` returns `null` in the shipped defaults (`vendor/aws/aws-sdk-php/src/DefaultsMode/Configuration.php:44-113`, base data has `connectTimeoutInMillis` but **no** `httpRequestTimeoutInMillis`), so Guzzle applies **no read timeout**. The gateway's `get()` (`src/Laravel/Store/AwsSdkS3Gateway.php:63-77`) wraps the call in `catch (\Throwable) { return false; }`, but that catch can never fire in time — with no read timeout, a MinIO/S3 endpoint that accepts the TCP connection then stops responding blocks the worker **forever** before any exception is thrown.
**Scale:** one `gateway->get()` per chunk on every MinIO-hot-cache miss and per object-decode in `S3DurableVault` (`src/Laravel/Store/MinioHotCache.php:45`, `src/Laravel/Store/S3DurableVault.php:177/421`). A 4 GB object = ~dozens of sequential `getObject` calls; a single hung read pins the process indefinitely, and because the swallow is downstream of the hang, the `catch` provides no protection.
**Confidence:** medium-high (verified the AWS defaults resolve to a null read timeout; verified `get()` is per-chunk via `MinioHotCache`/`S3DurableVault`).
**Refutation attempt:** rejected — I checked whether the SDK injects a read timeout by default; it does not. The `catch(\Throwable)` looks like a bound but is not one.

### F2 — LOW — `src/Teleframe/Daemon/RelayListener.php:41,44-49` — listening socket held with no `__destruct`
`RelayListener` stores the bound listen socket in `$this->server` (`listenSocket()`, line 44-49) and has **no `__destruct`** and no explicit close. Release only happens via `RelayServer::acceptLoop()`'s `finally { fclose($server); }` (`src/Core/MTProto/Transport/RelayServer.php:219-220`) or at process exit.
**Scale:** exactly **one** socket per listener process for its whole lifetime — not per message, not per tick. This is one fd for the daemon's lifetime, not exhaustion.
**Confidence:** high that no destructor exists; high that it is not a practical leak (one long-lived listen socket).
**Refutation:** refuted as a real defect — a single listener socket held for the process lifetime is by design; per-iteration exhaustion does not occur. Reported only for the required resource list.

*(No other resource/socket/blocking defect reached the reporting bar — see §4 RULED OUT.)*

---

## 2. REQUIRED TABLE — every outbound HTTP client construction in `src/`

| file:line | construction | connect timeout | read/total timeout | error handling |
|---|---|---|---|---|
| `src/Teleframe/Realtime/HttpCentrifugoBridge.php:18` | `new Client($url,$apikey,$secret)` (phpcent → curl) — **KNOWN** | **NO** — `setConnectTimeoutOption` never called; default `null` (phpcent `Client.php:22,490`) | **NO** — `setTimeoutOption` never called; default `null` (`Client.php:23,492`) | thrown by phpcent on non-200 (`Client.php:524`); caught+logged by `UpdateStoredCentrifugoListener` (`src/Laravel/Realtime/UpdateStoredCentrifugoListener.php:53-58`) |
| `src/Bot/Services/BotClient.php:28` | `new HttpFactory()` → `Illuminate\Http` (Guzzle) | **YES (10 s)** — Laravel default `'connect_timeout'=>10` (`PendingRequest.php:269`), not overridden | **YES (30 s)** — explicit `->timeout($this->timeout)`, `$timeout=30` default (`BotClient.php:25,52`); plus `retry(3,…)` | thrown — `TelegramException` on `!$json['ok']` / bad status (`BotClient.php:96-100`); non-2xx explicitly handled |
| `src/Laravel/Store/AwsSdkS3Gateway.php:120` | `new S3Client([...])` (AWS SDK → Guzzle) | YES (~3.1 s SDK standard default; not set by caller) | **NO** — `httpRequestTimeoutInMillis` default is null → no Guzzle read timeout. **See F1** | `get()`: **swallowed** → `catch(\Throwable) return false` (line 74); `put/delete/list`: thrown |

**Correction to the prompt's leads:** `src/Laravel/Console/DoctorCommand.php:111` `new Client(...)` is **not** an HTTP client — the import is `MeRezaRezaei\Teleframe\Core\MTProto\Client` (raw-TCP MTProto wire over `StreamSocket`), whose transport IS bounded (`stream_set_timeout` + connect timeout, `src/Core/MTProto/Transport/StreamSocket.php:226,245`). Excluded from the HTTP table for that reason.

---

## 3. REQUIRED LIST — every class holding a resource

| class | what it holds | `__destruct` | released on success | released on exception |
|---|---|---|---|---|
| `EncryptedConnection` (src/Core/MTProto/Connection/) | MTProto socket | **n** (known/documented) | y (callers close) | callers close — see note |
| `StreamSocket` | socket (returned to caller) | n/a (static factory) | n/a | n/a |
| `RelayServer` / `WebSocketRelayServer` | listen socket + per-client/upstream sockets | n | **y** — `acceptLoop` `finally fclose($server)` (`RelayServer.php:219`); `serveOnce` `finally fclose($upstream+$client)` (`RelayServer.php:201-207`) | y (same finally) |
| `RelayListener` (src/Teleframe/Daemon/) | listen socket `$this->server` | **n** (F2) | y — via acceptLoop/process exit | y — via process exit |
| `DumpWorkspace` (Store/Backup) | spool file handles (`$ledger[].handle`) | **n** | y — `release($queued)` (`DatabaseBackupService.php:172`) | y — `catch { release(false) }` (`:181`) |
| `StoreService` | upload fopen handles + `php://temp` spool | n | y — every `fopen` in `try/finally fclose` (`StoreService.php:150/175,199/214,1149/1160,1297/1321`); spool released by `unset($wire)` (`:1412`) | y (same finally) |
| `DatabaseRestorer` | restore fopen handle | n | y | y — `finally` (`DatabaseRestorer.php:143`) |
| `AwsSdkS3Gateway` | SDK-managed curl handle | n | n/a (SDK-managed; gateway is long-lived) | n/a |
| `phpcent Client` | curl handle | n | y — per-request close (`curl_close` on PHP<8, GC on 8+) | y |
| `MessageSearchIndexer` | none (no file/socket handles) | — | — | — |

*EncryptedConnection note (per prompt, not re-reported as a finding): every construction site I traced closes it explicitly on both paths — `RelayServer::serveOnce`/`WebSocketRelayServer::serveOnce` close client+upstream in `finally`, `RelayListener`/daemon own lifetime closes on stop/exit. No exception-path leak found beyond the known missing destructor.*

---

## 4. RULED OUT (tested and rejected)

- **RPC/HTTP inside a DB transaction (`src/Teleframe/Ingest/`).** `UpdateIngestor::ingest/ingestBatch` wrap `DB::transaction(...)` (`UpdateIngestor.php:443,461`), and the search indexer runs inside it (`MessageSearchIndexer::index` → `DB::table(...)->delete/insert`, `MessageSearchIndexer.php:403-427`). **The whole transaction body is DB-only** — no RPC/HTTP. The `UpdateStored` event dispatch happens **after** `DB::transaction` returns (`UpdateIngestor.php:444-446`). `MirrorChunkSync:63` wraps only `$writer->write()` (pure DB). → **No network round-trip is held open across a BEGIN/COMMIT.** Refuted.
- **`MessageSearchIndexer` O(n²).** Word de-dup uses a **hash-set** (`$tokens[$token]=true` → `array_keys`, `MessageSearchIndexer.php:307,313`), i.e. O(n) hash inserts, not `in_array`/`array_search` over an array. `explode(' ')` is single-pass. → Refuted; no quadratic scan, no repeated `json_decode` (indexer never json_decodes).
- **TL tokenizer/registry hot path (`src/Core/MTProto/TL/`, `src/Schema/`).** `TLSignatureParser` is a single-pass column-cursor (`parseType`/`takeAngleInner`/`skipBalancedBraces` advance `$col`, lines 102-236) — no repeated scan. `TLDecoder` loops are per-field over `TLRegistry::signatureOf()`'s cached `ParsedSignature` (`TLDecoder.php:53`); `TLRegistry` parses once into static `$parsed`/`$ids` (`TLRegistry.php:35-46`) and `boot()` is guarded by `static::$booted` (`:180-185`). `mirrorLines()` re-reads `.tl` files per call but is reached only from `boot()` (once, `:221`) and the diagnostic `mirrorIdDivergences()` (`:441`) — **not** per-RPC. `MethodRegistry::load()` memoizes via `self::$methods` (`MethodRegistry.php:59-60`). → Refuted; no O(n²), no per-iteration file re-parse on a hot path.
- **Socket-per-poll-tick / socket-per-message.** `AccountWorker::run` builds the scope **once** (`$scope ??= $this->buildScope($dc)`, `AccountWorker.php:126`) and reuses the fd across FloodWait/unexpected-error retries — the opposite of a leak; it deliberately avoids reconnect-per-tick. → Refuted.
- **Relay `serveOnce` per-client leak.** Both relay terminals close `$client` and `$upstream` in a `finally` (`RelayServer.php:201-207`, `WebSocketRelayServer.php:244-249`), and upstream sockets are created with a 3 s connect timeout (`RelayServer.php:86`). → Refuted; per-connection, properly released.
- **`StoreService` upload spool handle leak.** The `php://temp` spool returned by `sealChunk` is released via `unset($wire)` right after `putChunk` (`StoreService.php:1409-1412`) — refcount → 0 → immediate close; no `fclose` needed and none leaks across the chunk loop. All other `fopen`s are `try/finally`. → Refuted.
- **Redis/AMQP unbounded blocking in a loop.** AMQP sets `heartbeat=30, connect/read/write_timeout` (`AmqpUploadQueue.php:100-103`); the notify side rebuilds the channel on disconnect (`NotifyServiceProvider.php:826-838`). Redis consumer uses blocking `xReadGroup` with the documented design tradeoff (`LaravelRedisAdapter.php:255-290`), not an accidental unbounded call. → Refuted as a *new* defect.
- **`BackfillWorker` unbounded sleep.** Flood-wait sleep is chunked through an injected sleeper (`BackfillWorker.php:52-54,196`), so a stop flag lands ~1 s; the `$fetch` network call is injected (not hard-wired here). → Refuted for this slice (the RPC itself is upstream of this file).

---

**Net:** two findings — one MEDIUM (F1, unbounded S3 read timeout on a per-chunk path, masked by a `catch` that can't fire in time) and one LOW (F2, single long-lived listen socket with no destructor). The `EncryptedConnection` known gap is confirmed unchanged and its callers close it on all paths. No O(n²), no RPC-inside-transaction, and no per-iteration socket/handle exhaustion were reachable.
