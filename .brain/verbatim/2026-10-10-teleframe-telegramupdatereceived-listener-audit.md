READ-ONLY security audit task in the PHP repo /home/me/Documents/projects/teleframe. ABSOLUTE RULES: you must NEVER edit/create/write/append/truncate/move/rename/stage/commit/revert/stash/checkout ANY file. NEVER run migrations, NEVER run `php artisan *`, NEVER run composer install/update, NEVER run vendor/bin/phpunit, NEVER write to a database, NEVER make network requests. NEVER read or print `.env` contents or any real credential/session string (config KEYS and env var NAMES are fine, values are not). Wrap EVERY command in `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit code 124 is a named failure you report, never retry silently. Do not touch .git except read-only git. ~25 other agent lanes are editing concurrently, so the tree is dirty and changing under you — expected.

QUESTION TO ANSWER (one narrow question, be precise):

In this repo, `MeRezaRezaei\Teleframe\Laravel\Events\TelegramUpdateReceived` is dispatched by src/Laravel/Http/Controllers/TelegramWebhookController.php:69 with a raw attacker-supplied array from the request body. Find EVERY listener/subscriber/sink in `src/` that reacts to `TelegramUpdateReceived` (Laravel `Event::listen`, `$listen` arrays, `ShouldHandleEvents`, `#[Listen]`, `EventServiceProvider` style registration, or any class that reads the event). Grep `src/` exhaustively for the class name and for the registration surfaces.

Then, for each listener you find, trace what it writes to the database (table name, model class, INSERT/upsert call) and whether ANY schema validation of the update array happens on the way.

Additionally answer: what does the "ingest" pipeline (src/Teleframe/Ingest/, src/Teleframe/Handler/, src/Laravel/Realtime/ listeners, the `UpdateStored` event, `UpdateStoredHandler`, `HandlerSink`, `UpdateDispatcher`) actually consume? Is `TelegramUpdateReceived` connected to it at all, or is the ingest path fed by a DIFFERENT event (e.g. `Update` from MTProto/BotClient via `EventDispatcherSink` in src/Laravel/Services/EventDispatcherSink.php)? Be exact about which event the DB-writing pipeline is attached to.

ALSO: grep src/Laravel/Migrations/ and src/Schema/Generated/ for any UNIQUE index or primary key on a column named like `update_id`, `updateId`, `message_id`, or similar, and report whether any of the mirror tables (tf_messages, tf_dialogs, tf_users, etc.) or ingest tables have a uniqueness constraint that would make an INSERT idempotent. Quote the exact index declaration lines you find (or state clearly that none exist for update_id).

DELIVERABLE (terse, no padding):
1. A list of every TelegramUpdateReceived listener found: file:line, quoted registration + quoted DB-write call, target table + model.
2. If there are ZERO listeners: say so explicitly and quote the grep result proving it (the search pattern and the empty/exhaustive result), and name what the actual DB-writing pipeline is attached to instead.
3. The uniqueness/dedup index findings with quotes.
4. Any UPDATE-shaped validation (or its absence) found on the path.
Be concrete. If a category is clean, say "no real finding" — do not pad.

I'll start by locating the event class and dispatch site, then fan out the listener hunt.

Only 3 references to the class name exist. Let me read them, check registration surfaces (including wildcard listeners, which wouldn't name the class), and fan out the two deep traces in parallel.

Now the registration surfaces that would *not* contain the class name — wildcard listeners are the only way a listener can react without naming the event.

The graphify index polluted that output. Re-running scoped, and checking the test references that appeared.

That repo-wide grep hit a large JSON blob. Using the Grep tool for clean results.

Conclusive for `src/`. Let me quote the actual event registrations in the service provider while the subagents finish.

Service provider confirms: zero `TelegramUpdateReceived` registrations. Re-arming the wait (batch timed out — polling one at a time).

Ingest trace returned. Let me verify its key quotes directly before reporting, and collect the index lane.

`MirrorFactWriter.php` is not at the path the subagent claimed. Let me locate it and get exact line numbers.

Verifying the second lane's headline claims before I report them.

Both lanes verified. Two corrections to their raw output that I caught by re-reading: `MirrorFactWriter.php` is at `src/Schema/Mirror/`, not `src/Teleframe/Ingest/`.

## 1. Every `TelegramUpdateReceived` listener in `src/`: **ZERO**

The event class is **never listened to anywhere in `src/`**. All `src/` references are the definition plus two dispatch sites.

```
src/Laravel/Events/TelegramUpdateReceived.php:14:      class TelegramUpdateReceived          ← definition
src/Laravel/Services/EventDispatcherSink.php:33:       TelegramUpdateReceived::dispatch(...) ← dispatch
src/Laravel/Http/Controllers/TelegramWebhookController.php:69: TelegramUpdateReceived::dispatch($payload, $botToken); ← dispatch
```

Exhaustive search (short name + FQCN, all file types, repo-wide) returned **only** those three `src/` sites, plus test/doc hits. All registration surfaces in `src/` — `Event::listen`, `$events->listen`, `#[Listen]`, `ShouldHandleEvents`, `getSubscribedEvents`, `$listen` arrays, `EventServiceProvider` — are exhausted and contain no reference to this event. There is **no wildcard `'*'` listener** in `src/Laravel/` (the three `'*'` hits are `TfIngestClue::TABLE_ANY`, unrelated).

The complete listener registration set is:
```php
src/Laravel/Providers/TeleframeServiceProvider.php:995:   $events->listen(UpdateStored::class, UpdateStoredHandler::class);
src/Laravel/Providers/TeleframeServiceProvider.php:1001:  $events->listen(UpdateStored::class, UpdateStoredCentrifugoListener::class);
src/Laravel/Providers/TeleframeServiceProvider.php:1009:  $events->listen(UpdateStored::class, UpdateStoredTstoreListener::class);
src/Laravel/Providers/TeleframeServiceProvider.php:1021:  $events->listen(TelegramSessionRevoked::class, static function (...): void {
```

The only `Event::listen(TelegramUpdateReceived::class, ...)` calls in the repo are in `tests/Laravel/UpdatePollerTest.php:304,325,346` and `tests/Laravel/Events/TelegramEventListenerFailureTest.php:44,57,112,129` — all throwaway closures capturing the event, **no DB writes**. `docs/bot-client.md:92` documents `Event::listen(TelegramUpdateReceived::class, ...)` as a **host-facing extension point** — host code, not package code.

## 2. What the DB-writing pipeline is actually attached to

**`TelegramUpdateReceived` is NOT connected to the ingest/DB pipeline at all.** It is a dead-end host notification hook. `EventDispatcherSink::handle()` has exactly one side effect (`EventDispatcherSink.php:33`) and returns; it never touches ingest.

The DB pipeline runs **upstream of every event**, fed by the Redis bus:

```
IngestConsumer.php:469/471  → UpdateIngestor::ingest() or MirrorUpdateIngester::ingest()
   UpdateIngestor.php:436   $ctor = (string) ($payload['_'] ?? '');     ← the only shape gate
   UpdateIngestor.php:443   $root = DB::transaction(fn (): ?Model => $this->ingestImpl(...));
   UpdateIngestor.php:615   DB::table($table)->updateOrInsert([...'account_id','peer_type','peer_id','id'], $fill);   // tf_messages*
   UpdateIngestor.php:830   DB::table('tf_updates')->updateOrInsert($key, $row);
   Schema/Mirror/MirrorFactWriter.php:1435   $db->table($table)->upsert([$row], $primary);
   UpdateIngestor.php:445   $this->events?->dispatch(new UpdateStored($root, $accountId));   ← AFTER the write commits
```

`UpdateStored` carries an **already-persisted** `Model` + accountId (`Ingest/Events/UpdateStored.php:23-28`) and **writes nothing**. Its consumers are read-side: `UpdateStoredHandler.php:30 → Update::fromMirror(...) → UpdateDispatcher`.

So: the handler pipeline consumes `MeRezaRezaei\Teleframe\Handler\Update`; the DB writers consume **raw decoded TL arrays**, reached via `IngestConsumer` from the bus, **never** from the webhook controller.

## 3. Uniqueness / dedup indexes

**No `update_id` / `updateId` / `update_uid` column exists in any table.** `grep -rn "update_id\|update_uid" src/Laravel/Migrations/ src/Schema/Generated/` → **empty**. No raw `CREATE UNIQUE INDEX` anywhere in `src/`.

`updateId` exists only at runtime as a PSR-16 cache key — `Handler/Middleware/ReplayDedup.php:55` — and it explicitly **skips the event path**: `ReplayDedup.php:51  if ($update->source === 'event') { return $next($update); }`.

Idempotency comes from **composite PKs + upsert**, quoted:
```php
2026_09_14_200030_create_tf_updates_tables.php:45    $table->primary(['account_id', 'seq', 'position']);
2026_09_14_200010_create_tf_messages_tables.php:211   $table->primary(['account_id', 'peer_type', 'peer_id', 'id']);
2026_09_14_200001_create_tf_users_tables.php:98      $table->primary(['account_id', 'id']);
2026_09_14_200004_create_tf_dialogs_tables.php:71     $table->primary(['account_id', 'peer_type', 'peer_id']);
2026_09_14_000001_create_tg_update_routing_table.php:28  $table->unique(['account_id', 'peer_type', 'peer_id']);
```
Complete `unique(` inventory is 6 calls; **none is on a mirror fact table**. Duplicate inserts therefore **converge (upsert), never duplicate** — except `tf_ingest_clues`, which deliberately has no PK.

**Real finding (drift):** the generated layer cannot see unique indexes. `Schema/Generated/schema-manifest.json` reports `tables: 0`; generated models carry only a scalar PK proxy (`Generated/Models/TlUpdate.php:39  protected $primaryKey = 'position';`) with a docblock admitting the real key is the composite. All 6 `unique` constraints exist **only** in migrations.

## 4. UPDATE-shaped validation

**None on the webhook path.** `TelegramWebhookController.php:63` gates on shape only:
```php
if (!empty($payload) && isset($payload['update_id'])) {
    TelegramUpdateReceived::dispatch($payload, $botToken);
}
```
No schema validation, no key/type checking — `$payload` is `$request->json()->all()` straight through to the host listeners. The array *is* attacker-controlled.

**This is not currently exploitable into the DB**, because the dispatch target has zero listeners in `src/`. The real gate is the constructor-node check that exists one path *away* and is never reached from HTTP:
```php
UpdateIngestor.php:436-441   $ctor = (string) ($payload['_'] ?? '');
                             if ($ctor === '') { throw new \InvalidArgumentException(...); }
```

**The standing risk is the extension point, not the package.** `docs/bot-client.md:89-92` instructs hosts to write exactly this listener:
```php
Event::listen(TelegramUpdateReceived::class, function (TelegramUpdateReceived $event) { ... });
```
A host that trusts that doc and reads `$event->update` into Eloquent writes the raw body unvalidated. `EventDispatcherSink` feeds the same event from the MTProto/Bot-client path (`EventDispatcherSink.php:33`), so a host listener cannot distinguish trusted MTProto traffic from a webhook POST — the event carries a `source` field (`'mtproto-user'|'bot-http'`) but nothing enforces its use.

One nuance worth flagging: `ConcernsDispatchEvent.php:48-52` swallows *all* listener throwables and only logs (`$logger->error('teleframe.event.listener_failed', ...)`). A host listener that throws mid-write fails **silently to the host** while the webhook still returns `200` — so a partially-written malicious update would leave no trace at the HTTP layer.

No files were modified; no timeout (124) occurred on any command.
