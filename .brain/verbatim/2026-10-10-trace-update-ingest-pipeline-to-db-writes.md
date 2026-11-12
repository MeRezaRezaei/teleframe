READ-ONLY security audit in the PHP repo at /home/me/Documents/projects/teleframe.

ABSOLUTE RULES (violating any is a failure):
- NEVER edit/create/write/append/truncate/move/rename/stage/commit/revert/stash/checkout ANY file. Read-only investigation only.
- NEVER run migrations, NEVER run `php artisan *`, NEVER run composer install/update, NEVER run vendor/bin/phpunit, NEVER write to a database, NEVER make network requests.
- NEVER read or print `.env` contents or any real credential/session string (config KEYS and env var NAMES are fine, values are not).
- Wrap EVERY command in `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit code 124 is a named failure to report, never a silent retry.
- Do not touch .git except read-only git commands.
- ~25 other agent lanes are editing this tree CONCURRENTLY, so the tree is dirty and changing under you. That is expected. Do not "fix" anything you see, and do not report transient state as a finding.

ALSO: "[graphify] knowledge graph at graphify-out/. For focused questions, run graphify query with your question (scoped subgraph, usually much smaller than GRAPH_REPORT.md) instead of grepping raw files. Read GRAPH_REPORT.md only for broad architecture context."

QUESTION — trace EXACTLY what the "ingest"/DB-writing pipeline is attached to:

The codebase has these pieces: src/Teleframe/Ingest/, src/Teleframe/Handler/, src/Laravel/Realtime/ (listeners), the `UpdateStored` event, `UpdateStoredHandler`, `HandlerSink`, `UpdateDispatcher`, and src/Laravel/Services/EventDispatcherSink.php.

There are two possible upstream sources of updates:
(a) `MeRezaRezaei\Teleframe\Laravel\Events\TelegramUpdateReceived`, dispatched at src/Laravel/Http/Controllers/TelegramWebhookController.php:69 with a raw attacker-supplied request body array, and also at src/Laravel/Services/EventDispatcherSink.php:33.
(b) a DIFFERENT update type coming from the MTProto client / BotClient (an `Update` uprate / client update object).

Answer these, with file:line and QUOTED lines for every claim:
1. What is the concrete class/type of the update object that enters the ingest pipeline? Give the fully-qualified class name and its file path.
2. Which event/entrypoint actually feeds the DB-writing pipeline (UpdateStored, HandlerSink, UpdateDispatcher, etc.)? Trace the call chain from the upstream source to the first DB write.
3. Is `TelegramUpdateReceived` connected to that pipeline AT ALL — i.e. does any code path convert a `TelegramUpdateReceived` event into the pipeline's update type? Answer yes/no definitively and quote the evidence either way. If it is NOT connected, say so explicitly.
4. Does `EventDispatcherSink` (src/Laravel/Services/EventDispatcherSink.php) dispatch into the DB-writing pipeline, or does it only dispatch the Laravel event `TelegramUpdateReceived` and stop there? Quote the class in full if it is short.
5. What does `UpdateStored` carry, and what exactly writes to the database from it? Give table names, model classes, and the exact INSERT/upsert/create calls (quote them).

DELIVERABLE — terse, no padding. A numbered answer 1-5 with file:line + quoted lines. If a category has no real finding, say "no real finding" rather than padding. Do NOT speculate: if you cannot establish something, say "not established" and name what you searched.

I'll start with the graphify query, then trace the code directly.

Now let me trace the two paths concretely. The DB-writing pipeline's entry is `MirrorUpdateIngester`. Let me read it and the factory that wires it, plus check what `Update::fromMirror`/`fromBus` produce and confirm the `Update` FQCN.

Now let me nail Q3 (definitive connection check) and Q5 (exact writes). Let me check the provider registrations and whether anything listens to `TelegramUpdateReceived`.

Key finding forming: the provider registers listeners for `UpdateStored` but none for `TelegramUpdateReceived`. Let me confirm the actual DB-write entry chain and check `MirrorFactWriter::write` + who invokes `MirrorUpdateIngester::ingest` in runtime.

Now the IngestConsumer DB-write call and the MirrorIngesterFactory lines 140-160 & 230-245.

Now Q5 — exact DB write calls. Let me get the `MirrorFactWriter::write` body and the UpdateIngestor upsert calls.

I have everything needed. Let me confirm the `Update` FQCN declaration and the message table/model binding for the writeMessage path.

Investigation complete. Findings below.

---

## 1. Concrete class/type of the update object entering the pipeline

**Two distinct "update" types exist — do not conflate them:**

**(a) The handler-pipeline uprate — a real class:**
```
src/Teleframe/Handler/Update.php:5   namespace MeRezaRezaei\Teleframe\Handler;
src/Teleframe/Handler/Update.php:18  final class Update
```
FQCN: `MeRezaRezaei\Teleframe\Handler\Update`. It wraps a raw array + accountId (Update.php:20-27), and is built two ways — `fromBus()` (Update.php:82) and `fromMirror()` (Update.php:148).

**(b) What the DB-writer actually consumes — NOT a class, a plain decoded TL array:**
```
src/Teleframe/Ingest/UpdateIngestor.php:434  public function ingest(array $payload, int $accountId): ?Model
src/Teleframe/Ingest/MirrorUpdateIngester.php:56  public function ingest(ConnectionInterface $db, int $accountId, array $payload, string $table, callable $hydrate)
```
The wire object is `array<string,mixed>` (decoded TL constructor node, keyed by `_`). No client "update object" class exists — the MTProto/BotClient payload enters as a raw array.

## 2. What feeds the DB-writing pipeline (chain to first DB write)

`UpdateStored` / `HandlerSink` / `UpdateDispatcher` are the **downstream app-reaction** row. The actual DB write happens **upstream, before** any of them, via two parallel writers:

**Path A — legacy `UpdateIngestor`:**
```
UpdateIngestor.php:443  $root = DB::transaction(fn (): ?Model => $this->ingestImpl($payload, $accountId, $ctor));
UpdateIngestor.php:615  DB::table($table)->updateOrInsert([...'account_id'=>$accountId,'peer_type'=>$peerType,'peer_id'=>$peerId,'id'=>$id], $fill);   // writeMessage
UpdateIngestor.php:830  DB::table('tf_updates')->updateOrInsert($key, $row);   // writeUpdate
```
Reached from `Teleclient::ingest` (Teleclient.php:42) / `IngestConsumer` (IngestConsumer.php:471 `$root = $this->client->ingest($entry['update'], $entry['account_id']);`).

**Path B — NF5 mirror `MirrorUpdateIngester`:**
```
MirrorUpdateIngester.php:63  $fact = $this->decomposer->decompose($table, $accountId, $payload);
MirrorUpdateIngester.php:64  $write = $this->writer->write($db, $fact['rows']);
```
→ `MirrorFactWriter::write` (MirrorFactWriter.php:638) → `MirrorFactWriter.php:1435  $db->table($table)->upsert([$row], $primary);`
Reached from `IngestConsumer.php:469  ($this->mirrorIngester)($entry['update'], (int) $entry['account_id']);` → `MirrorIngesterFactory.php:153 $ingester->ingest(...)`.

**Chain to first DB write (canonical):**
`IngestConsumer::consumeOnce` → `IngestConsumer.php:471 client->ingest()` **or** `:469 mirrorIngester()` → `UpdateIngestor/MirrorUpdateIngester::ingest` → `updateOrInsert`/`upsert` → **then** `UpdateStored` dispatched (UpdateIngestor.php:445) → `UpdateStoredHandler` → `Update::fromMirror` → `UpdateDispatcher::dispatch`.

The handler pipeline consumes `Update`; it never writes the mirror rows.

## 3. Is `TelegramUpdateReceived` connected to the pipeline? — **NO**

**Definitively NOT connected.** No code path converts a `TelegramUpdateReceived` into the pipeline's `Update` or into ingest. Evidence:

- The provider registers listeners for `UpdateStored` only (TeleframeServiceProvider.php:995, :1001, :1009). **There is no `listen(TelegramUpdateReceived::class, …)` anywhere in `src/`.**
- Grep of all `src/` for `TelegramUpdateReceived` yields only three sites: the class itself, `EventDispatcherSink.php:33` (dispatcher), and `TelegramWebhookController.php:69` (dispatcher). No converter/listener.
- The pipeline is fed by `UpdateStored` (event row) or the Redis bus `HandlerSink` (bus row) — `UpdateStoredHandler.php:30 $this->dispatcher->dispatch(Update::fromMirror($stored->model, $stored->accountId));` — neither originates from `TelegramUpdateReceived`.

So the raw attacker-supplied webhook body (`TelegramWebhookController.php:69  TelegramUpdateReceived::dispatch($payload, $botToken);`) reaches host-app listeners only; it does **not** enter the DB-writing pipeline.

## 4. `EventDispatcherSink` — dispatches only `TelegramUpdateReceived` and stops

Full class (src/Laravel/Services/EventDispatcherSink.php, 50 lines):
```
19 class EventDispatcherSink implements UpdateSinkInterface
21-24  __construct(string $transport = '', ?int $accountId = null)
26 public function handle(array $update, ?string $source = null): bool
28          $accountId = $this->accountId ?? self::numericAccountId($source);
29-31       $transport = $this->transport !== '' ? $this->transport : ($accountId !== null ? 'mtproto-user' : 'bot-http');
33          TelegramUpdateReceived::dispatch($update, $source, $accountId, $transport);
35          return true;
```
`handle()` has exactly one side effect: `TelegramUpdateReceived::dispatch(...)`. It does **not** touch the ingest/handler pipeline. It is the default sink for the Bot-API/poller path (UpdatePollerService.php:105).

## 5. What `UpdateStored` carries, and what writes to the DB from it

**`UpdateStored` carries (src/Teleframe/Ingest/Events/UpdateStored.php:23-28):**
```
23  final class UpdateStored
25      public function __construct(
26          public readonly Model $model,     // Eloquent root (TfMessage / TfUpdate / mirror model)
27          public readonly int $accountId,
28      ) {}
```
It carries an **already-persisted** Eloquent `Model` + tenant id. **It writes nothing to the DB itself.**

**The DB writes happen BEFORE `UpdateStored`, in the ingestor, not from it.** The exact writes:

- `UpdateIngestor.php:615  DB::table($table)->updateOrInsert([...], $fill);` — message root, table `tf_messages` (or `tf_messages_service`); model `TfMessage`/`TfMessageService` (UpdateIngestor.php:556-557).
- `UpdateIngestor.php:830  DB::table('tf_updates')->updateOrInsert($key, $row);` — update root, table `tf_updates`.
- `MirrorFactWriter.php:1435  $db->table($table)->upsert([$row], $primary);` — generic mirror fact upsert (NF5 path).

`UpdateStored` is dispatched only **after** the write commits (UpdateIngestor.php:444-446 `$root = DB::transaction(...); if ($root !== null) { $this->events?->dispatch(new UpdateStored($root, $accountId)); }`), and its consumers are read-side (`UpdateStoredHandler`, `UpdateStoredCentrifugoListener`, `UpdateStoredTstoreListener`).

---

**Security note (from the trace):** the raw webhook array (`TelegramWebhookController.php:69`) is attacker-controlled and reaches `TelegramUpdateReceived` listeners, but it does **not** flow into the DB-writing pipeline — the DB pipeline is fed only by decoded MTProto/Bot-client arrays that pass the `_` constructor gate (`UpdateIngestor.php:436-441` throws `InvalidArgumentException` if `'_'` is empty). No `preg_*` or unsafe sink appears in this chain.

**Established by grep of:** all `src/` for `TelegramUpdateReceived`, `UpdateStored`, `UpdateIngestor`, `HandlerSink`, `UpdateSinkInterface`, `listen(`, and the ingest/write call sites quoted above. No speculative claims made.
