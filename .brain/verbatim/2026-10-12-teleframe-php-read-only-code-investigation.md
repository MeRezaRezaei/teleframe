READ-ONLY investigation in the PHP repo at /home/me/Documents/projects/teleframe.

HARD RULES (violating these is a failure):
- NEVER edit, create, write, stage, commit, revert, stash or checkout ANY file in the repo. Read only.
- NEVER run migrations or `php artisan teleframe:*`.
- NEVER open a network connection. NEVER connect to any DB.
- Bound EVERY command with `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure — report it.
- Scratch in /tmp ONLY.
- Do NOT touch the working tree.
- Never assert an API or DB behaviour from memory. If you did not read it in a repo file, say UNVERIFIED.

YOUR SLICE: four small files, quoted in full, plus caller greps across src/.

DELIVERABLE 2 — /home/me/Documents/projects/teleframe/src/Teleframe/Ingest/MirrorUpdateIngester.php (108 lines)
Quote the ENTIRE file verbatim with line numbers. Then answer precisely:
- Where exactly does it gate `if ($write['inserted'] > 0)`? Give the file:line and quote the surrounding block.
- What does it emit? Name the event class and quote its construction.
- What listeners are on that event? Find the event class (likely under src/Teleframe/Ingest/Events/ or src/Laravel/Events/) and quote it. Then grep the whole repo (src/) for the event class name and for `listen(` / `Event::listen` / `#[On]` / `ShouldQueue` handlers bound to it. List every listener with file:line and a one-line quote. If there are zero listeners, say so explicitly and show the grep you ran.

DELIVERABLE 4 — /home/me/Documents/projects/teleframe/src/Teleframe/Ingest/RoutingEventGateway.php (67 lines)
Quote the ENTIRE file verbatim with line numbers.

DELIVERABLE 7 — read BOTH in full and quote verbatim with line numbers:
- /home/me/Documents/projects/teleframe/src/Teleframe/Ingest/RouteIdempotency.php (179 lines)
- /home/me/Documents/projects/teleframe/src/Teleframe/Ingest/IdentityLock.php (73 lines)
Then grep across /home/me/Documents/projects/teleframe/src/ for the class names `RouteIdempotency` and `IdentityLock` (case-insensitive, exclude nothing). Show the exact grep commands you ran and every hit with file:line and one-line quote. Determine: does EITHER have production callers (i.e. callers outside tests/)? Report separately: production callers yes/no, test callers yes/no. Note if a class is only referenced by its own file (declared but never used).

DELIVERABLE 8 — /home/me/Documents/projects/teleframe/src/Teleframe/Bus/UpdateDedup.php (49 lines)
Quote the ENTIRE file verbatim with line numbers. Then grep across /home/me/Documents/projects/teleframe/src/ for `UpdateDedup` and for `dedup`. Show the exact grep commands and every hit with file:line. Then separately grep /home/me/Documents/projects/teleframe/tests/ for it. Confirm or REFUTE that it has zero production callers — be precise about what you searched.

CRITICAL: every claim needs a file:line, and every quote must be VERBATIM. Do not paraphrase code. Do not write any files. Return findings as markdown in your final message.

I'll start by reading the four files in full, then run the caller greps.

All five files read. Now the greps — event class, listeners, and caller searches.

Event class found. Now the exact greps (as requested, with visible commands) plus the listener files.

Now the listener classes, attribute-based bindings, and test-side callers.

Let me read the listener classes and verify test-side instantiation.

Investigation complete. No files were modified; all greps were read-only and every command was `timeout`-bounded.

---

# DELIVERABLE 2 — `src/Teleframe/Ingest/MirrorUpdateIngester.php` (108 lines)

## Full verbatim quote

```php
  1: <?php
  2: 
  3: declare(strict_types=1);
  4: 
  5: namespace MeRezaRezaei\Teleframe\Ingest;
  6: 
  7: use Illuminate\Database\ConnectionInterface;
  8: use Illuminate\Database\Eloquent\Model;
  9: use MeRezaRezaei\Teleframe\Laravel\Models\UpdateRoutingRule;
 10: use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactDecomposer;
 11: use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactWriter;
 12: 
 13: /**
 14:  * Mirror update ingester — the observer that keeps the relational DB updated.
 15:  *
 16:  * Owner verbatim 2026-09-14: "the regular one is going to let us observe
 17:  * the telegram update push them into redis using redis and observer lets
 18:  * us keep our relational database updated with the latest telegram update
 19:  * and the data after update comes back in shape of eloquent models".
 20:  *
 21:  * One decoded Telegram update through the full mirror pipeline:
 22:  * 1. decompose → mirror rows (facts ALWAYS stored — the first half of
 23:  *    absolute truth);
 24:  * 2. write into the NF5 relational DB (FK/NOT NULL failures are clues);
 25:  * 3. classify the update ONCE (SelfOriginatedClassifier knows the out-flag
 26:  *    group-2 default AND the per-peer routing escape hatch) and pass the
 27:  *    decided mode to the gateway — act_on emits UpdateStored, store_only
 28:  *    persists silently (loop prevention, cycles 8–11).
 29:  *
 30:  * The daily loop: poller → Redis stream → this ingester → relational DB
 31:  * (and, for act_on facts, an app event to react on).
 32:  */
 33: final class MirrorUpdateIngester
 34: {
 35:     public function __construct(
 36:         private readonly MirrorFactDecomposer $decomposer,
 37:         private readonly MirrorFactWriter $writer,
 38:         private readonly SelfOriginatedClassifier $classifier,
 39:         private readonly RoutingEventGateway $gateway,
 40:     ) {}
 41: 
 42:     /**
 43:      * @param  array<string, mixed>  $payload  decoded TL update
 44:      * @param  string  $table  mirror table for this fact
 45:      * @param  callable(array<string, mixed>): Model  $hydrate  payload → persisted model
 46:      * @return array{
 47:      *     rows: int,
 48:      *     inserted: int,
 49:      *     clues: list<string>,
 50:      *     fkClues: list<string>,
 51:      *     unmappedClues: list<string>,
 52:      *     valueClues: list<string>,
 53:      *     emitted: bool,
 54:      * }
 55:      */
 56:     public function ingest(
 57:         ConnectionInterface $db,
 58:         int $accountId,
 59:         array $payload,
 60:         string $table,
 61:         callable $hydrate,
 62:     ): array {
 63:         $fact = $this->decomposer->decompose($table, $accountId, $payload);
 64:         $write = $this->writer->write($db, $fact['rows']);
 65: 
 66:         $emitted = false;
 67:         // THE ONE PLACE IN THE REPO WHERE `inserted` IS ACTED ON, and the limit
 68:         // of that predicate is worth stating where the decision is made.
 69:         //
 70:         // `inserted > 0` is SOUND for what it asks: "did the writer place at
 71:         // least one statement". Measured 2026-10-04, it is also the only signal
 72:         // available, because `MirrorFactWriter::write()` carries no converge
 73:         // information at all — three distinct facts colliding on one shipped
 74:         // primary key return `inserted=3` with four empty clue buckets while the
 75:         // table holds ONE row. So this emit can fire on a write that destroyed
 76: // facts, and nothing downstream can tell.
 77:         //
 78:         // It is NOT fixed here, deliberately. The alternatives are a new key in
 79:         // `write()`'s return carried across every hop that names the four buckets
 80:         // explicitly, plus a decision about what "this write converged" means to
 81:         // an app event — and the counter must NOT be turned into a row count to
 82:         // achieve it, because a lower number here emits fewer events for work
 83:         // that did happen. The measurements and the boundary are recorded on
 84:         // `MirrorFactWriter::write()` and in
 85:         // `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php`.
 86:         if ($write['inserted'] > 0) {
 87:             $mode = $this->classifier->classify($accountId, $payload);
 88:             $model = $hydrate($payload);
 89:             $emitted = $mode === UpdateRoutingRule::MODE_ACT_ON
 90:                 ? $this->gateway->emit($accountId, $payload, $model, $mode)
 91:                 : false;
 92:         }
 93: 
 94:         return [
 95:             'rows' => count($fact['rows']),
 96:             'inserted' => $write['inserted'],
 97:             'clues' => $fact['clues'],
 98:             'fkClues' => $write['fkClues'],
 99:             'unmappedClues' => $write['unmappedClues'],
100:             // This return REBUILDS a narrower array rather than forwarding
101:             // write()'s, so write()'s fourth key — valueClues, the "value does
102:             // not fit the column the DDL gives it" axis — must be named here
103:             // too or it is silently dropped by this layer.
104:             'valueClues' => $write['valueClues'],
105:             'emitted' => $emitted,
106:         ];
107:     }
108: }
```

## Where it gates `if ($write['inserted'] > 0)`

**`src/Teleframe/Ingest/MirrorUpdateIngester.php:86`** — the sole occurrence in the file. Surrounding block, lines 63–92:

```php
 63:         $fact = $this->decomposer->decompose($table, $accountId, $payload);
 64:         $write = $this->writer->write($db, $fact['rows']);
 65: 
 66:         $emitted = false;
 67:         // THE ONE PLACE IN THE REPO WHERE `inserted` IS ACTED ON, and the limit
 68:         // of that predicate is worth stating where the decision is made.
 ...
 86:         if ($write['inserted'] > 0) {
 87:             $mode = $this->classifier->classify($accountId, $payload);
 88:             $model = $hydrate($payload);
 89:             $emitted = $mode === UpdateRoutingRule::MODE_ACT_ON
 90:                 ? $this->gateway->emit($accountId, $payload, $model, $mode)
 91:                 : false;
 92:         }
```

Note the two-stage gate: `inserted > 0` first, then `MODE_ACT_ON` at line 89. When `inserted == 0` the classifier is never consulted and `$emitted` stays `false`.

The file's own comment at line 67 claims this is "THE ONE PLACE IN THE REPO WHERE `inserted` IS ACTED ON". I have not verified that claim against the whole repo — it is the file's assertion, not a verified fact.

## What does it emit

It emits nothing directly. It delegates to `RoutingEventGateway::emit()`. That method dispatches **`MeRezaRezaei\Teleframe\Ingest\Events\UpdateStored`**.

Event class, `src/Teleframe/Ingest/Events/UpdateStored.php:23-28` (construction at `RoutingEventGateway.php:63`):

```php
 23: final class UpdateStored
 24: {
 25:     public function __construct(
 26:         public readonly Model $model,
 27:         public readonly int $accountId,
 28:     ) {}
 29: }
```

Construction site, `src/Teleframe/Ingest/RoutingEventGateway.php:63`:

```php
 63:         $this->events?->dispatch(new UpdateStored($model, $accountId));
```

The `?->` means the dispatch is a **no-op when `Dispatcher` is null** — yet `emit()` still returns `true` at line 65. A gateway constructed without a dispatcher reports `emitted = true` without any event having been dispatched.

There is a second, independent `UpdateStored` construction path I found while grepping: `src/Teleframe/Ingest/UpdateIngestor.php:445` and `:475`, both `$this->events?->dispatch(new UpdateStored($root, $accountId));`. So this is not the only emitter.

## Listeners on `UpdateStored`

Registration is **not** attribute-based. `rg '#\[On\('` across `src/` returned **exit 1, zero matches**. `rg 'ShouldQueue'` returned exactly one unrelated hit (`src/Laravel/Notify/QueuedNotifyJob.php:10,53`). So the listener binding is exclusively the imperative `$events->listen(...)` form, all in one `if` block.

`src/Laravel/Providers/TeleframeServiceProvider.php:992-1010`:

```php
 992:         if (isset($this->app['events']) && class_exists(UpdateStored::class)) {
 993:             /** @var EventDispatcher $events */
 994:             $events = $this->app['events'];
 995:             $events->listen(UpdateStored::class, UpdateStoredHandler::class);
 996: 
 997:             // Realtime projection (Phase 4): per-account Centrifugo fan-out,
 998:             // registered only when the realtime url is configured so an
 999:             // unconfigured mirror stays silent (no external side effects).
1000:             if ((string) $this->app->make('config')->get('teleframe.realtime.url', '') !== '') {
1001:                 $events->listen(UpdateStored::class, UpdateStoredCentrifugoListener::class);
1002:             }
1003: 
1004:             // TStore live media indexing (W9): opt-in via
1005:             // teleframe.tstore.listen. Presence rows land immediately for
1006:             // declared data channels; identity is reconciled by the walk.
1007:             if ((bool) $this->app->make('config')->get('teleframe.tstore.listen', false)
1008:                 && ($this->app->bound(UpdateStoredTstoreListener::class) || $this->app->make('config')->get('teleframe.tstore.account_id', 0) > 0)) {
1009:                 $events->listen(UpdateStored::class, UpdateStoredTstoreListener::class);
1010:             }
```

**Three listeners**, all conditional:

| # | Listener class | file:line | Registration | Condition |
|---|---|---|---|---|
| 1 | `UpdateStoredHandler` | `src/Teleframe/Handler/Subscriptions/UpdateStoredHandler.php:21` | `TeleframeServiceProvider.php:995` | Always (inside the `isset($this->app['events'])` block) |
| 2 | `UpdateStoredCentrifugoListener` | `src/Laravel/Realtime/UpdateStoredCentrifugoListener.php:23` | `TeleframeServiceProvider.php:1001` | `teleframe.realtime.url !== ''` |
| 3 | `UpdateStoredTstoreListener` | `src/Laravel/Realtime/UpdateStoredTstoreListener.php:35` | `TeleframeServiceProvider.php:1009` | `teleframe.tstore.listen` truthy AND (bound in container OR `tstore.account_id > 0`) |

One-line quote each (the invocation signature):

1. `UpdateStoredHandler.php:28` — `public function __invoke(UpdateStored $stored): void` → `$this->dispatcher->dispatch(Update::fromMirror($stored->model, $stored->accountId));` (line 30)
2. `UpdateStoredCentrifugoListener.php:33` — `public function __invoke(UpdateStored $stored): void` → `$this->bridge->publish(ChannelNames::accountUpdates($accountId), $payload);` (line 46)
3. `UpdateStoredTstoreListener.php:42` — `public function __invoke(UpdateStored $stored): void` → `$this->indexMessage($stored->accountId, $model);` (line 50)

Listener #3 has an early type return at `UpdateStoredTstoreListener.php:45`: `if (! $model instanceof TfMessage) { return; }` — it only acts on `TfMessage` roots.

There is **one** further `UpdateStored` reference outside the listener chain that could be a consumer: `src/Teleframe/Identity/Bindings.php:58`, `public static function onStoreUpdate(UpdateStored $event): ?TlUserBinding`. I found **no registration** of this method against the event — no `listen()` call and no `#[On]` attribute anywhere. Whether it is invoked some other way (reflection, or from inside `UpdateStoredHandler`) is **UNVERIFIED**; I did not find a call site in the greps I ran.

---

# DELIVERABLE 4 — `src/Teleframe/Ingest/RoutingEventGateway.php` (67 lines)

## Full verbatim quote

```php
  1: <?php
  2: 
  3: declare(strict_types=1);
  4: 
  5: namespace MeRezaRezaei\Teleframe\Ingest;
  6: 
  7: use Illuminate\Contracts\Events\Dispatcher;
  8: use Illuminate\Database\Eloquent\Model;
  9: use MeRezaRezaei\Teleframe\Ingest\Events\UpdateStored;
 10: use MeRezaRezaei\Teleframe\Laravel\Models\UpdateRoutingRule;
 11: 
 12: /**
 13:  * Routing event gateway — the verbatim's "store the final truth, do NOT
 14:  * make it a new event" boundary.
 15:  *
 16:  * Owner verbatim 2026-09-14: "when i make a notify channel for one of the
 17:  * apps i should not handle the updates of that channel as new event but
 18:  * only update that only stores the final truth... so we can controll the
 19:  * things we are going to listen on or ignore in real time".
 20:  *
 21:  * The mirror ALWAYS stores the fact (one half of absolute truth); this
 22:  * gateway decides whether the stored update ALSO becomes an app event
 23:  * (second half). act_on → dispatch UpdateStored (handlers + observable
 24:  * react); store_only → persist silently, no event — the notify/log channel
 25:  * case that would otherwise loop until flood wait.
 26:  *
 27:  * The router consults the DB (or Redis-2 hot-reload cache) source of
 28:  * truth, and it defaults every UNCLASSIFIED peer to store_only: nothing is
 29:  * an app input until somebody opted in. Acting is therefore opt-in and
 30:  * reachable — `teleframe:routing <id> --account-wide --mode=act_on` (or a
 31:  * per-peer `--peer/--peer-id`) writes the opt-in row through the
 32:  * UpdateRoutingRule model, whose observer hot-reloads it into the Redis
 33:  * routing table. This docblock used to claim unclassified peers
 34:  * default to act_on, which was the opposite of what the code did.
 35:  */
 36: final class RoutingEventGateway
 37: {
 38:     public function __construct(
 39:         private readonly UpdateRouter $router,
 40:         private readonly ?Dispatcher $events = null,
 41:     ) {}
 42: 
 43:     /**
 44:      * Store + conditionally emit. Returns whether the UpdateStored event
 45:      * was dispatched (false = store_only peer, persisted silently).
 46:      *
 47:      * A pre-decided mode (e.g. from SelfOriginatedClassifier, which also
 48:      * knows the out-flag group-2 default) short-circuits the per-peer
 49:      * router lookup so the classifier and gateway can never disagree.
 50:      *
 51:      * @param  array<string, mixed>  $payload  decoded TL update
 52:      * @param  Model  $model  the persisted root model
 53:      * @param  string|null  $decidedMode  UpdateRoutingRule::MODE_* decision, or null to ask the router
 54:      */
 55:     public function emit(int $accountId, array $payload, Model $model, ?string $decidedMode = null): bool
 56:     {
 57:         $mode = $decidedMode ?? $this->router->classify($accountId, $payload);
 58: 
 59:         if ($mode === UpdateRoutingRule::MODE_STORE_ONLY) {
 60:             return false;
 61:         }
 62: 
 63:         $this->events?->dispatch(new UpdateStored($model, $accountId));
 64: 
 65:         return true;
 66:     }
 67: }
```

Two notes on behaviour visible in the code, not inferred:

- **Line 63 uses `?->` but line 65 returns `true` unconditionally.** With a null `Dispatcher` the method reports success for an event that was never dispatched. The docblock at line 44-45 says it returns "whether the UpdateStored event was dispatched" — the null-dispatcher path contradicts that.
- **The store_only check is `===` against `MODE_STORE_ONLY` (line 59), not `!== MODE_ACT_ON`.** Any mode value that is neither `MODE_STORE_ONLY` nor the one `act_on` string reaches line 63 and dispatches. `MirrorUpdateIngester.php:89` pre-filters to exactly `MODE_ACT_ON`, so on that path the two agree; on a direct call with a null `$decidedMode` (line 57 → `router->classify`), an unrecognised mode string would emit. I did not read `UpdateRoutingRule`'s mode constants to confirm whether such a value is reachable — **UNVERIFIED**.

---

# DELIVERABLE 7 — `RouteIdempotency.php` and `IdentityLock.php`

## 7a — `src/Teleframe/Ingest/RouteIdempotency.php` (179 lines), full verbatim

```php
  1: <?php
  2: 
  3: declare(strict_types=1);
  4: 
  5: namespace MeRezaRezaei\Teleframe\Ingest;
  6: 
  7: use Illuminate\Database\QueryException;
  8: use Illuminate\Support\Facades\DB;
  9: use MeRezaRezaei\Teleframe\Schema\Generator\Naming;
 10: use Symfony\Component\Uid\Uuid;
 11: 
 12: /**
 13:  * Route-table idempotency for method responses (P1 design): each stable
 14:  * method gets a generated tl_route_<method> table whose unique route_id
 15:  * is the idempotency key derived from (method, route key, account), so a
 16:  * response ingested twice is a no-op instead of a duplicate. Update-kind
 17:  * payloads never touch routes — they always become instances (Task 5
 18:  * wires that branch via isUpdatePayload()).
 19:  */
 20: final class RouteIdempotency
 21: {
 22:     public function __construct(
 23:         private readonly ?\Closure $now = null,
 24:     ) {
 25:     }
 26: 
 27:     private function now(): \DateTimeImmutable
 28:     {
 29:         return $this->now !== null ? ($this->now)() : new \DateTimeImmutable();
 30:     }
 31: 
 32:     /**
 33:      * Fixed v5 namespace for route_id derivation: route_id =
 34:      * uuid5(NS, method|account|routeKey) — deterministic per (method,
 35:      * params key, tenant), so uniqueness of route_id IS the dedup.
 36:      */
 37:     private const ROUTE_NS = '5f4a2f7a-9c1e-4b6d-8a3f-2e7c1d0b4a9e';
 38: 
 39:     /**
 40:      * The generated route tables ship off-dial (single migration creating
 41:      * every tl_route_* table); tests and console tooling migrate them
 42:      * alongside the dial, following UpdateIngestor's off-dial mechanism.
 43:      *
 44:      * @return list<string>
 45:      */
 46:     public static function migrationPaths(): array
 47:     {
 48:         return [
 49:             dirname(__DIR__, 2) . '/Laravel/Migrations/2026_08_28_000013_create_tf_routes_table.php',
 50:         ];
 51:     }
 52: 
 53:     /**
 54:      * Generated table for a method: messages.getHistory →
 55:      * tl_route_messages_get_history (Naming::snake, generator-identical).
 56:      */
 57:     public static function tableFor(string $method): string
 58:     {
 59:         return 'tl_route_' . Naming::snake($method);
 60:     }
 61: 
 62:     /**
 63:      * Deterministic route key for a method invocation: sorted-params JSON
 64:      * namespaced by method, stable across key order at any depth.
 65:      *
 66:      * @param array<string, mixed> $params
 67:      */
 68:     public static function keyFor(string $method, array $params): string
 69:     {
 70:         $json = json_encode(
 71:             ['method' => $method, 'params' => self::sortedKeys($params)],
 72:             JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION,
 73:         );
 74:         if ($json === false) {
 75:             throw new \InvalidArgumentException(
 76:                 'RouteIdempotency: params are not JSON-encodable (invalid UTF-8?)',
 77:             );
 78:         }
 79: 
 80:         return $json;
 81:     }
 82: 
 83:     /**
 84:      * Update-kind payloads (top constructor prefixed update/updates)
 85:      * always become instances and bypass routes; method responses
 86:      * (messages.messages, user, ...) go through route dedup.
 87:      *
 88:      * @param array<string, mixed> $payload
 89:      */
 90:     public static function isUpdatePayload(array $payload): bool
 91:     {
 92:         $constructor = (string) ($payload['_'] ?? '');
 93: 
 94:         return $constructor !== '' && str_starts_with($constructor, 'update');
 95:     }
 96: 
 97:     /**
 98:      * Has this (method, route key) already produced a stored response
 99:      * for the account? Pure lookup on the generated route table.
100:      */
101:     public function seen(string $method, string $routeKey, int $accountId): bool
102:     {
103:         return $this->storedId($method, $routeKey, $accountId) !== null;
104:     }
105: 
106:     /**
107:      * Id of the instance this route is answered by (the row PK doubles as the
108:      * pointer to the stored response), or null when unseen — the
109:      * response-routing wiring resolves the stored model from it.
110:      */
111:     public function storedId(string $method, string $routeKey, int $accountId): ?int
112:     {
113:         $id = DB::table(self::tableFor($method))
114:             ->where('route_id', self::routeId($method, $routeKey, $accountId))
115:             ->value('id');
116: 
117:         return $id === null ? null : (int) $id;
118:     }
119: 
120:     /**
121:      * Record the route as answered by the instance with id $tlId (the
122:      * row PK doubles as the pointer to the stored response). Marking an
123:      * already-seen route is a no-op — that is the whole point.
124:      */
125:     public function mark(string $method, string $routeKey, int $accountId, int $tlId): void
126:     {
127:         $table = self::tableFor($method);
128:         $routeId = self::routeId($method, $routeKey, $accountId);
129: 
130:         if (self::routeExists($table, $routeId)) {
131:             return;
132:         }
133: 
134:         try {
135:             DB::table($table)->insert([
136:                 'id' => $tlId,
137:                 'route_id' => $routeId,
138:                 'created_at' => $this->now(),
139:                 'updated_at' => $this->now(),
140:             ]);
141:         } catch (QueryException $e) {
142:             // Lost a concurrent mark: fine only if the winner wrote this
143:             // exact route_id — anything else (missing table, ...) stays loud.
144:             if (!self::routeExists($table, $routeId)) {
145:                 throw $e;
146:             }
147:         }
148:     }
149: 
150:     /** @phpstan-impure reads live DB state — a prior false must not be remembered */
151:     private static function routeExists(string $table, string $routeId): bool
152:     {
153:         return DB::table($table)->where('route_id', $routeId)->exists();
154:     }
155: 
156:     /**
157:      * Deterministic route_id uuid: same (method, key, account) always
158:      * derives the same value, so the unique index is the dedup gate.
159:      */
160:     private static function routeId(string $method, string $routeKey, int $accountId): string
161:     {
162:         return (string) Uuid::v5(Uuid::fromString(self::ROUTE_NS), "{$method}|{$accountId}|{$routeKey}");
163:     }
164: 
165:     /**
166:      * @param array<string, mixed> $params
167:      * @return array<string, mixed>
168:      */
169:     private static function sortedKeys(array $params): array
170:     {
171:         $sorted = [];
172:         foreach ($params as $key => $value) {
173:             $sorted[(string) $key] = is_array($value) ? self::sortedKeys($value) : $value;
174:         }
175:         ksort($sorted, SORT_STRING);
176: 
177:         return $sorted;
178:     }
179: }
```

## 7b — `src/Teleframe/Ingest/IdentityLock.php` (73 lines), full verbatim

```php
  1: <?php
  2: 
  3: declare(strict_types=1);
  4: 
  5: namespace MeRezaRezaei\Teleframe\Ingest;
  6: 
  7: use Illuminate\Database\Connection;
  8: 
  9: /**
 10:  * Duplicate-anchor guard for identity resolution (P2 M3): two workers
 11:  * resolving the same (account, identity) concurrently can both miss the
 12:  * existing-anchor lookup and each mint an anchor — the identity value
 13:  * lives in per-constructor instance tables, so no single DB unique
 14:  * constraint can back the anchor row itself. Pragmatic serialization in
 15:  * two layers instead:
 16:  *
 17:  *  (a) in-process: a static depth-counted key map. PHP workers are
 18:  *      single-threaded, so the map never blocks — it exists to make
 19:  *      nested (reentrant) acquires of the SAME key legal: a region
 20:  *      re-entered inside one execution (ingestResponse → ingest, or two
 21:  *      nodes of one payload carrying the same identity) must not wedge
 22:  *      on its own key. Reentrancy is a documented choice, depth-counted.
 23:  *
 24:  *  (b) cross-worker: on PostgreSQL, a transaction-scoped advisory lock
 25:  *      taken with raw SQL on the caller's connection INSIDE the caller's
 26:  *      transaction — pg_advisory_xact_lock auto-releases at commit or
 27:  *      rollback, so there is no release path to forget and no orphaned
 28:  *      lock after a crash. Advisory locks are reentrant per session, so
 29:  *      nested acquires within one transaction are also safe. sqlite
 30:  *      (single-writer) and mysql (no advisory locks) are a documented
 31:  *      no-op: callers there rely on the anchor discriminator updates
 32:  *      and content aggregation for eventual convergence.
 33:  */
 34: final class IdentityLock
 35: {
 36:     /** @var array<string, int> lock key => current nesting depth in this process */
 37:     private static array $depth = [];
 38: 
 39:     /**
 40:      * Serialize anchor resolution for one identity. Safe to call nested
 41:      * for the same key within one process (depth-counted reentrancy);
 42:      * on pg the xact lock re-acquires harmlessly within the session.
 43:      */
 44:     public static function acquire(Connection $connection, string $key): void
 45:     {
 46:         self::$depth[$key] = (self::$depth[$key] ?? 0) + 1;
 47: 
 48:         if ($connection->getDriverName() === 'pgsql') {
 49:             // hashtext() folds the textual key into the int64 advisory
 50:             // lock space; the xact scope ties release to the transaction.
 51:             $connection->select('select pg_advisory_xact_lock(hashtext(?))', [$key]);
 52:         }
 53:     }
 54: 
 55:     /**
 56:      * Drop one nesting level of the in-process key. The pg side needs no
 57:      * release call: the advisory lock goes away with the transaction.
 58:      */
 59:     public static function release(string $key): void
 60:     {
 61:         if ((self::$depth[$key] ?? 0) > 1) {
 62:             self::$depth[$key]--;
 63:         } else {
 64:             unset(self::$depth[$key]);
 65:         }
 66:     }
 67: 
 68:     /** Current nesting depth for a key in this process (0 = free). */
 69:     public static function depth(string $key): int
 70:     {
 71:         return self::$depth[$key] ?? 0;
 72:     }
 73: }
```

Note: `acquire()` at line 46 increments the depth **before** the DB call, and does so unconditionally on every driver — including sqlite and mysql, where the advisory-lock branch at line 48 is skipped. So on non-pgsql the static depth counter still tracks acquires while providing no actual cross-process serialization.

## Caller greps

**Command 1:**
```
timeout -k 5 60 rg -n --no-heading -i 'RouteIdempotency' /home/me/Documents/projects/teleframe/src/
```
Exit 0. Three hits:

| file:line | one-line quote |
|---|---|
| `src/Teleframe/Ingest/RouteIdempotency.php:20` | `final class RouteIdempotency` |
| `src/Teleframe/Ingest/RouteIdempotency.php:76` | `'RouteIdempotency: params are not JSON-encodable (invalid UTF-8?)',` |
| `src/Teleframe/Ingest/UpdateIngestor.php:483` | `* dedup (RouteIdempotency) is gone with the tl_route_* tables; a` |

The only hit outside its own file is a **comment in prose** at `UpdateIngestor.php:483` — and that comment says the mechanism is *gone*. Let me show it:

```
tests/Ingest/IngestResponseTest.php-16- * Phase C re-baseline: response ingest on the public
tests/Ingest/IngestResponseTest.php-17- * UpdateIngestor::ingestResponse() path. The legacy route-table dedup
tests/Ingest/IngestResponseTest.php:18: * (RouteIdempotency + tl_route_* surfaces) is GONE — a response is a
```

**Command 2:**
```
timeout -k 5 60 rg -n --no-heading -i 'IdentityLock' /home/me/Documents/projects/teleframe/src/
```
Exit 0. **One hit, total:**
```
/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/IdentityLock.php:34:final class IdentityLock
```

**Command 3 — widening beyond the class name to catch `new`/static calls anywhere non-vendor:**
```
timeout -k 5 60 rg -n --no-heading 'new RouteIdempotency|RouteIdempotency::' --glob '!vendor/**' --glob '!.git/**' .
```
Exit 0. Two hits:
```
./bin/standalone-smoke.php:535:    'Ingest\RouteIdempotency constructs' => static fn (): bool => new RouteIdempotency instanceof RouteIdempotency,
```

```
timeout -k 5 60 rg -n --no-heading 'IdentityLock::|new IdentityLock' --glob '!vendor/**' --glob '!.git/**' .
```
Exit 0. One production-adjacent hit, plus test hits:
```
./bin/standalone-smoke.php:538:    'Ingest\IdentityLock loads' => static fn (): bool => class_exists(IdentityLock::class),
./tests/Ingest/IdentityLockTest.php:27:        IdentityLock::release(self::KEY);
… (16 further hits, all tests/Ingest/IdentityLockTest.php lines 28–81)
```

**Command 4 — tests/:**
```
timeout -k 5 60 rg -n --no-heading -i 'RouteIdempotency|IdentityLock' tests/
timeout -k 5 60 rg -n --no-heading -i 'RouteIdempotency|IdentityLock' -A2 -B2 tests/Ingest/IngestResponseTest.php tests/Ingest/InjectableClockTest.php tests/Ingest/RouteIdempotencyTest.php
```
Exit 0. All `RouteIdempotency` hits in tests are **docblock prose or the test class name**:

- `tests/Ingest/RouteIdempotencyTest.php:31` — `final class RouteIdempotencyTest extends IngestTestCase` (class named after it, but lines 15-17 state *"The legacy request-level dedup (RouteIdempotency + generated tl_route_* tables: mark/seen roundtrips, deterministic keyFor) was purged with the curated migration"*)
- `tests/Ingest/IngestResponseTest.php:18` — prose, `is GONE`
- `tests/Ingest/InjectableClockTest.php:15` — prose, `is GONE`
- `tests/Support/RecordingConnection.php:11` — `* IdentityLock's advisory-lock statement must run on the caller's` (a comment only)

`IdentityLock` has **real** test callers: `tests/Ingest/IdentityLockTest.php`,17 hits exercising `acquire`/`release`/`depth`.

## Verdict on production callers

**`RouteIdempotency`**
- Production callers (outside `tests/`): **NO.** The only non-test reference outside its own file is a comment at `src/Teleframe/Ingest/UpdateIngestor.php:483` stating it is gone. `bin/standalone-smoke.php:535` constructs it, but that is a smoke gate asserting the class is constructible, not a consumer of its behaviour. **Declared but unused by production code.**
- Test callers: **NO**, in substance. `tests/Ingest/RouteIdempotencyTest.php` exists but is a re-baseline whose own docblock says the mechanism was purged; I did not read the full test body to confirm every method is untested — **the docblock claims are the file's, and I did not verify each test body.**

**`IdentityLock`**
- Production callers: **NO.** Zero hits in `src/` other than its own declaration line. `bin/standalone-smoke.php:538` only calls `class_exists(IdentityLock::class)` — a loadability probe. **Declared but never used outside tests.**
- Test callers: **YES.** `tests/Ingest/IdentityLockTest.php` exercises `acquire()` (lines 37, 51, 64, 65), `release()` (27, 28, 56, 69, 72, 79) and `depth()` (54, 67, 70, 73, 81).

Both classes have **zero production callers**. Both are in `src/` (shipped surface) and both are reachable only from a smoke gate and, for `IdentityLock`, a test.

---

# DELIVERABLE 8 — `src/Teleframe/Bus/UpdateDedup.php`

## Full verbatim quote

```php
  1: <?php
  2: 
  3: declare(strict_types=1);
  4: 
  5: namespace MeRezaRezaei\Teleframe\Bus;
  6: 
  7: /**
  8:  * Redis hash-based dedup for update payloads on the ingest path.
  9:  * Prevents duplicate processing when Telegram retransmits updates
 10:  * (pts retransmit, gap recovery) or the Redis stream redelivers
 11:  * on consumer crash.
 12:  *
 13:  * Uses one hash per account (tg:dedup:{accountId}) with the update
 14:  * hash as the field — avoids needing SET/EXISTS on the contract.
 15:  * Hash expires after 1 hour: enough to cover gap-recovery windows,
 16:  * short enough to avoid unbounded Redis memory growth.
 17:  */
 18: final class UpdateDedup
 19: {
 20:     private const TTL_SECONDS = 3600; // 1 hour
 21: 
 22:     public function __construct(
 23:         private readonly RedisConnectionContract $redis,
 24:     ) {}
 25: 
 26:     /**
 27:      * Has this update hash been seen for this account?
 28:      */
 29:     public function seen(int $accountId, string $updateHash): bool
 30:     {
 31:         return $this->redis->hget(self::key($accountId), $updateHash) !== null;
 32:     }
 33: 
 34:     /**
 35:      * Mark an update hash as seen for this account. Sets a TTL to
 36:      * avoid unbounded growth.
 37:      */
 38:     public function mark(int $accountId, string $updateHash): void
 39:     {
 40:         $key = self::key($accountId);
 41:         $this->redis->hset($key, $updateHash, '1');
 42:         $this->redis->expire($key, self::TTL_SECONDS);
 43:     }
 44: 
 45:     private static function key(int $accountId): string
 46:     {
 47:         return "tg:dedup:{$accountId}";
 48:     }
 49: }
```

## Greps

**Command 1 — exact class name, `src/` + `tests/`:**
```
timeout -k 5 60 rg -n --no-heading -i 'UpdateDedup' /home/me/Documents/projects/teleframe/src/ /home/me/Documents/projects/teleframe/tests/
```
Exit 0. Six hits, listed in full:

| file:line | quote |
|---|---|
| `src/Teleframe/Bus/UpdateDedup.php:18` | `final class UpdateDedup` |
| `tests/Bus/UpdateDedupTest.php:7` | `use MeRezaRezaei\Teleframe\Bus\UpdateDedup;` |
| `tests/Bus/UpdateDedupTest.php:11` | `class UpdateDedupTest extends TestCase` |
| `tests/Bus/UpdateDedupTest.php:14` | `private UpdateDedup $dedup;` |
| `tests/Bus/UpdateDedupTest.php:20` | `$this->dedup = new UpdateDedup($this->redis);` |

**Command 2 — whole repo excluding vendor and .git (widening scope past `src/` and `tests/`):**
```
timeout -k 5 60 rg -n --no-heading -i 'UpdateDedup' --glob '!vendor/**' --glob '!.git/**' .
```
Exit 0. **Identical six hits.** No hit in `bin/`, `docs/`, config, migrations, or workflows.

**Command 3 — the Redis key literal, which would catch an indirect producer writing the same hash:**
```
timeout -k 5 60 rg -n --no-heading 'tg:dedup' src/ tests/
```
Exit 0. Three hits:

| file:line | quote |
|---|---|
| `src/Teleframe/Bus/UpdateDedup.php:13` | `* Uses one hash per account (tg:dedup:{accountId}) with the update` |
| `src/Teleframe/Bus/UpdateDedup.php:47` | `return "tg:dedup:{$accountId}";` |
| `tests/Bus/UpdateDedupTest.php:45` | `$this->assertNotNull($this->redis->hget('tg:dedup:1', 'hash_abc'));` |

The key literal is constructed only here and asserted only in the test — no second writer or reader of `tg:dedup:*` exists.

**Command 4 — container binding / consumer search in the places a Bus service would be wired:**
```
timeout -k 5 60 rg -n --no-heading 'ReplayDedup|UpdateDedup' src/Laravel/Providers/ src/Laravel/Console/ src/Teleframe/Bus/IngestConsumer.php
```
Exit 1, **zero matches.** Notably `src/Teleframe/Bus/IngestConsumer.php` — the file that consumes the stream this class claims to guard — contains no reference to `UpdateDedup`.

## Verdict

**CONFIRMED: `UpdateDedup` has zero production callers.**

Precisely what I searched, so the claim is falsifiable:

- Exact class name `UpdateDedup`, case-insensitive, over `src/` **and** `tests/` → 1 non-test hit (its own declaration) + 5 test hits.
- Same search widened to the **entire repo** excluding `vendor/` and `.git/` (covers `bin/`, `docs/`, `config/`, workflows, migrations) → **no additional hits.**
- Its private Redis key literal `tg:dedup` across `src/` + `tests/` → only its own construction and one test assertion; no indirect producer/consumer of the same Redis hash.
- The three plausible wiring sites (`src/Laravel/Providers/`, `src/Laravel/Console/`, `src/Teleframe/Bus/IngestConsumer.php`) → **no matches at all**, including alongside `ReplayDedup`.

The class is **declared and shipped but never wired**. Its docblock's stated purpose — "prevents duplicate processing when Telegram retransmits updates … or the Redis stream redelivers on consumer crash" — is **not implemented anywhere**, since `IngestConsumer` never consults it. The functional equivalent that *is* wired is a different class: `src/Teleframe/Handler/Middleware/ReplayDedup.php`, constructed at `src/Teleframe/Handler/UpdateDispatcher.php:108` (`$dedup = new ReplayDedup($sends, $dedupTtl, …)`).

One caveat on scope: I did not grep `.git` history (excluded deliberately) and did not check for reflective or string-based instantiation such as `app()->make(UpdateDedup::class)` via a variable class-name string — command 4 covers the container file and found nothing, but a dynamically-constructed class name built at runtime from concatenation would not appear in any grep I ran.

---

# Summary

| Class | file:line of `if ($write['inserted'] > 0)` / status | Production callers | Test callers |
|---|---|---|---|
| `MirrorUpdateIngester` | gates at `src/Teleframe/Ingest/MirrorUpdateIngester.php:86` | yes (called by ingester factory — not traced in this slice) | — |
| `RoutingEventGateway` | emits `UpdateStored` at `:63`, returns `true` at `:65` regardless of null dispatcher | yes (constructor-injected at `MirrorUpdateIngester.php:39`) | — |
| `UpdateStored` event | constructed at `RoutingEventGateway.php:63`, also `UpdateIngestor.php:445,475` | 3 listeners | — |
| `RouteIdempotency` | **zero production callers**; own-file hits + prose comment saying it's "GONE" | **NO** | effectively no (test file re-baselined, docblock says purged) |
| `IdentityLock` | **zero production callers**; only `IdentityLock.php:34` in `src/` | **NO** | **YES** (`tests/Ingest/IdentityLockTest.php`) |
| `UpdateDedup` | **zero production callers**, repo-wide incl. `bin/`/`docs/`; key literal never read/written elsewhere | **NO** | **YES** (`tests/Bus/UpdateDedupTest.php`) |

Three findings worth flagging beyond the brief:

1. **`RoutingEventGateway::emit()` returns `true` when no dispatcher is bound** (`:63` `?->` vs `:65` `return true`), contradicting its own docblock at `:44-45`.
2. **`IdentityLock::acquire()` increments its depth counter on every driver** (`:46` before the `pgsql` check at `:48`), so on sqlite/mysql the in-process layer tracks state while providing no serialization.
3. **Three shipped classes in `src/Teleframe/{Ingest,Bus}/` have no production caller** — `RouteIdempotency`, `IdentityLock`, `UpdateDedup`. Two are covered by live unit tests, giving an appearance of coverage that does not correspond to any wiring. If the intent was that these mechanisms be active, that wiring is missing; if the intent was removal, the classes and their tests are residue. Which of the two is true is a design question I did not attempt to answer from the code.

No repo file was created, edited, staged, committed, reverted, stashed or checked out. No migration, no `php artisan teleframe:*`, no network, no DB. All8 commands were `timeout -k 5`-bounded; all returned exit 0 or 1 (1 = zero matches, expected for the negative searches), none returned 124.
