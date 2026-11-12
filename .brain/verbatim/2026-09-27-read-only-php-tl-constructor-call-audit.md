READ-ONLY AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main). You are ONE of several parallel auditors. Other agents share this worktree CONCURRENTLY and are also editing it.

⛔ ABSOLUTE: You must NOT edit, create, move or delete ANY file anywhere. Do not run any `git` command that writes (no add/commit/checkout/stash/apply). Do not run formatters, codemods, `composer install/update`, or anything that mutates the tree. Do not run the test suite, `composer verify`, or `php bin/scan-credentials.php`. Reading files and running read-only shell commands (rg, cat, php on a checker script) is all you need. If you believe a fix is required, DO NOT apply it — report it.

YOUR SLICE — these five subdirectories of `src/Teleframe/` ONLY:
- `src/Teleframe/BotMap/**`
- `src/Teleframe/Control/**`
- `src/Teleframe/Daemon/**`
- `src/Teleframe/Ingest/**`
- `src/Teleframe/App/**`

BACKGROUND — the defect class being hunted:
`TLEncoder::encodeObject()` (src/Core/MTProto/TL/TLEncoder.php) iterates the registry's DECLARED field list and looks up each value in the caller's `$params` array BY NAME (`$args[$field['name']]`). So:
1. an UNDECLARED key in $params is SILENTLY DROPPED (never reaches the wire);
2. a MISSING required declared field makes encode THROW `RuntimeException: TLEncoder: missing field '<name>' for <constructor>`;
3. key ORDER in $params is irrelevant — the encoder reorders by declaration. DO NOT report key-ordering. Only NAMES matter;
4. a near-miss typo is worst: silently dropped AND the real field is then missing, so it throws.

CHECKER (already installed, use it via bash, always with a timeout):
```
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php --list '<method>'
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php '<method>' '<key1>' '<key2>' ...
```
`--list` prints every declared field with position and type. The 2nd form prints DECLARED or UNDECLARED per key. Exit 3 = method not in TLRegistry AT ALL (report separately as a distinct, possibly worse defect). The tool prints a harmless PHP Warning about `$signature` — expected, ignore it.

KNOWN SITES in your slice (from an initial grep — verify each AND find every other site in those five directories):
- src/Teleframe/BotMap/Http/BotMapController.php:78  `$map->for($bot)->call($method, $params)`
- src/Teleframe/BotMap/BotMap.php:220  `$client->call('getMyCommands', [])`
- src/Teleframe/BotMap/BotEntry.php:72  `$this->client->call($method, $params)` ; :99 `$this->client->call('getMyCommands', [])`
- src/Teleframe/Control/RelayTerminal.php:119  `$client->call($message->method, $message->params)` — method name is DYNAMIC, from a relay message. Trace where `RelayMessage`'s method/params are CONSTRUCTED across the whole repo (src/Teleframe/Control/**, plus anything that builds RelayMessage: AccountUpdateStream, RelayFrameDialBridge, RelayAccountsCatalog, RelayMessage, RelayFilter, RelayPipeline) and check those literal method names + keys.
- src/Teleframe/Daemon/AccountWorker.php:196  `$this->inner->call($method, $params)` — dynamic method name; trace the origin of `$method`/`$params`.
- src/Teleframe/Ingest/MtprotoChunkFetcher.php:33  `$this->client->call('updates.getState', [])` ; :51 `$this->client->call('updates.getDifference', $params)`
- src/Teleframe/App/AppRuntime.php:34,135,150 — these look like DOCBLOCKS/comments only (`transport->call('messages.getHistory', …)`). Verify whether they are comments or real code. If comments, find where the real `messages.getHistory` call is built and check its keys. Also check src/Teleframe/App/AppCall.php:65 and src/Teleframe/App/AppRuntime.php:271.

Determine for BotMap: `getMyCommands` is a Bot API method (not dotted) — verify whether BotMap's client reaches the TL encoder or the Bot HTTP API, and say so explicitly with file:line evidence of the transport.

Sweep those five directories for ANY other TL invocation: `->call(`, `->callMany(`, `['method' => ..., 'params' => ...]`, `->invoke(`, `->request(`, `->send(`, `invokeWithLayer`, `initConnection`, and any `$params = [...]` array literal later passed to a call. `updates.getDifference` is a high-value target — check its declared fields carefully (it takes `flags`, `pts`, `pts_total_limit`, `date`, `qts`, `date_limit`, `pts_limit`, and an `id` vector in newer layers) and report the exact keys you find. Also `updates.getState` (zero params) — verify nothing extra is sent.

REPORT BACK, precisely:
1. COVERAGE AS A NUMBER: exact count of TL constructor call sites you enumerated in your slice, and how many distinct methods.
2. MISMATCHES: file:line, method, key sent, key that IS declared, the RAW tlcheck.php output as evidence, and the failure mode (silently dropped / throws with that exact message / harmless).
3. CLEAN: methods whose keys all checked out, with counts.
4. UNRESOLVED: anything you could not trace (dynamic method names, spread, array_merge), with file:line and why.
5. METHODS NOT IN TLRegistry AT ALL (exit 3), with the exact tlcheck exit code and output.

Be exhaustive and exact. Report findings; do NOT fix anything.

I'll start by exploring my slice and the checker tool.

## AUDIT REPORT — slice: `src/Teleframe/{BotMap,Control,Daemon,Ingest,App}`

---

## 1. COVERAGE

**12 call/enumeration sites enumerated.** Breakdown:

| # | Site | Reaches TL encoder? |
|---|---|---|
| 1 | `Ingest/MtprotoChunkFetcher.php:33` `updates.getState` | **YES** (direct `Core\MTProto\Client`) |
| 2 | `Ingest/MtprotoChunkFetcher.php:51` `updates.getDifference` | **YES** |
| 3 | `Control/RelayTerminal.php:119` (dynamic) | **YES** in production |
| 4 | `Daemon/AccountWorker.php:196` (dynamic) | **YES** |
| 5 | `App/AppRuntime.php:263,266` `[$transport,'call'](…)` (dynamic) | **YES** in `user` mode |
| 6 | `App/AppRuntime.php:154` `$scope->getHistory(…)` → 1 hop → `messages.getHistory` | **YES** (adjacent) |
| 7 | `App/AppRuntime.php:191` `$scope->sendMessage(…)` → 1 hop → `messages.sendMessage` | **YES** (adjacent) |
| 8 | `BotMap/Http/BotMapController.php:78` | **NO** — Bot HTTP API |
| 9 | `BotMap/BotEntry.php:72` | **NO** — Bot HTTP API |
| 10 | `BotMap/BotEntry.php:99` `getMyCommands` | **NO** — Bot HTTP API |
| 11 | `BotMap/BotMap.php:220` `getMyCommands` | **NO** — Bot HTTP API |
| 12 | `BotMap/BotTransport.php:29-31` `invoke()` → `BotEntry::command` | **NO** — Bot HTTP API |

**7 TL-reaching sites**, of which **4 have fully checkable literal method names** and **3 are fully dynamic**.
**4 distinct literal TL methods**: `updates.getState`, `updates.getDifference`, `messages.getHistory`, `messages.sendMessage`.
**2 unbounded dynamic method sets** (RelayTerminal, AppRuntime::runCall).

**Sweep patterns run, all clean (zero hits) in the five dirs:** `->callMany(`, `invokeWithLayer`, `initConnection`, `->send(` on a transport, `['method' => …, 'params' => …]` used as a *call* literal. `RouteIdempotency.php:71` builds `['method'=>…, 'params'=>…]` but it is a **DB idem-key row**, not a call. `AppCall.php:65` / `AppRuntime.php:271` are `'method'` array **keys** (payload/log context), not calls. `->dispatch(` hits in the slice are all Laravel **event** dispatches (`Ingest/UpdateIngestor.php:191,221`, `Ingest/SafeDelete.php:44`, `Ingest/RoutingSettingsObserver.php:71`, `Ingest/RoutingEventGateway.php:57`) — not Telegram dispatches.

---

## 2. MISMATCHES

**NONE.** Zero key-name mismatches, zero silently-dropped keys, zero encode-throwing calls found in this slice.

### Evidence per checked site

**`updates.getState` — `Ingest/MtprotoChunkFetcher.php:33`, params `[]`**
```
$ timeout -k 5 60 php .../tlcheck.php --list 'updates.getState'
PHP Warning:  Undefined property: ...$signature ... on line 45
signature: 
exit=0
```
Declared field list is **empty** — and the call sends `[]`. Nothing extra sent. **CLEAN.**

**`updates.getDifference` — `Ingest/MtprotoChunkFetcher.php:45-51`, params `['pts','date','qts']`**
```
$ timeout -k 5 60 php .../tlcheck.php --list 'updates.getDifference'
  pos 0: flags : #
  pos 1: pts : int
  pos 2: pts_limit : int flagWord=flags.1
  pos 3: pts_total_limit : int flagWord=flags.0
  pos 4: date : int
  pos 5: qts : int
  pos 6: qts_limit : int flagWord=flags.2
signature: 
exit=0

$ timeout -k 5 60 php .../tlcheck.php 'updates.getDifference' 'pts' 'date' 'qts'
DECLARED   pts : int (pos 1)
DECLARED   date : int (pos 4)
DECLARED   qts : int (pos 5)
exit=0
```
`flags` is **auto-computed** by `TLEncoder::encodeObject:14-17` (type `#`/flags, `(int)($args['flags'] ?? 0)`), so omitting it is correct, not a missing-field. `pts_limit`/`pts_total_limit`/`qts_limit` are flag-gated optionals, correctly absent. All three required fields present. **CLEAN.**

**`messages.getHistory` — `App/AppRuntime.php:154` → `Core/Services/UserAccountScope.php:180-189`**
```
$ timeout -k 5 60 php .../tlcheck.php 'messages.getHistory' 'peer' 'offset_id' 'offset_date' 'add_offset' 'limit' 'max_id' 'min_id' 'hash'
DECLARED   peer : InputPeer (pos 0)
DECLARED   offset_id : int (pos 1)
DECLARED   offset_date : int (pos 2)
DECLARED   add_offset : int (pos 3)
DECLARED   limit : int (pos 4)
DECLARED   max_id : int (pos 5)
DECLARED   min_id : int (pos 6)
DECLARED   hash : long (pos 7)
exit=0
```
8/8 declared, none undeclared. **CLEAN** (out-of-slice file, reported as adjacent evidence).

**`messages.sendMessage` — `App/AppRuntime.php:191` → `UserAccountScope.php:85-89`**
```
$ timeout -k 5 60 php .../tlcheck.php 'messages.sendMessage' 'peer' 'message' 'random_id'
DECLARED   peer : InputPeer (pos 9)
DECLARED   message : string (pos 11)
DECLARED   random_id : long (pos 12)
exit=0
```
3/3 declared. **CLEAN** (adjacent). Caveat: `$options` is `array_merge`d in unchecked — see UNRESOLVED #3.

---

## 3. CLEAN

| Method | Keys sent | Keys declared | Site |
|---|---|---|---|
| `updates.getState` | 0 | 0 | `Ingest/MtprotoChunkFetcher.php:33` |
| `updates.getDifference` | 3 (`pts`,`date`,`qts`) | 3 of 3 required (flags auto, 3 optionals) | `Ingest/MtprotoChunkFetcher.php:51` |
| `messages.getHistory` | 8 | 8/8 | `App/AppRuntime.php:154` → `UserAccountScope.php:180` |
| `messages.sendMessage` | 3 | 3/3 | `App/AppRuntime.php:191` → `UserAccountScope.php:85` |

**Traced dynamic origins — both verified clean:**

- **`Daemon/AccountWorker.php:196`** — the anonymous-class `call()` override wraps a `UserAccountScope` and is passed to `UpdatePollerService::pollUser()` at `AccountWorker.php:128`. Origin of `$method`/`$params` is therefore exactly two literals in `src/Laravel/Services/UpdatePollerService.php`:
  - `:310` `$user->call('updates.getState')` — **no params at all** (clean)
  - `:352-357` `$user->call('updates.getDifference', ['pts','pts_total_limit','date','qts'])` — all 4 declared (`pts` pos1, `pts_total_limit` pos3 flagWord=flags.0, `date` pos4, `qts` pos5). **CLEAN.** No third method is ever dispatched through this wrapper.

- **`Control/RelayTerminal.php:119`** — `$message->method`/`$message->params`. Repo-wide, `new RelayMessage(...)` occurs at exactly 3 places:
  1. `Control/AccountUpdateStream.php:104` — `RelayMessage::INBOUND, 'update', $payload` — **INBOUND**, short-circuited by `RelayTerminal.php:62-64` before `defaultExecutor()` is ever reached. Never encoded.
  2. `Control/RelayTerminal.php:121` — the *reply*, INBOUND. Never encoded.
  3. `src/Laravel/Services/RelayVaultTerminalFactory.php:202` — `RelayMessage::OUTBOUND, $method, $params`. **This is the sole OUTBOUND producer** (out of slice; traced as instructed).
  - `Control/RelayFilter.php`, `Control/RelayPipeline.php`, `Control/RelayAccountsCatalog.php` — grepped: **zero** `call(`, zero RelayMessage construction. `Core/MTProto/Transport/RelayFrameDialBridge.php` — grepped: **zero** `RelayMessage`, zero `call(`, zero dotted method literals. Confirmed none of the named files build TL params.
  - `$method`/`$params` at `RelayVaultTerminalFactory.php:202` come from `dispatch(): callable` (`:179`), whose only in-repo consumer is `src/Teleframe/Notify/NotificationSender.php:98` (`fn (string $method, array $params) => $this->dispatch(...)`) — which passes Bot API methods (`sendMessage`/`sendDocument`) to a `NotificationTransportContract`, a **different** transport from the MTProto relay path. No literal MTProto method name reaches `RelayTerminal:119` from anywhere in this repo.

---

## 4. UNRESOLVED

1. **`Control/RelayTerminal.php:119` — genuinely unbounded at runtime.** `$message->method` originates from an external WebSocket/request frame relayed through `RelayVaultTerminalFactory::dispatch()`. Nothing in this repo constrains it to the MTProto catalog, and unlike `AppRuntime` there is **no `MethodRegistry::apiOf()` guard** on this path. A relay client sending `messages.sendMessage` with a typo'd key (e.g. `recipient` instead of `peer`) gets exactly the hunted failure mode: silent drop + `RuntimeException: TLEncoder: missing field 'peer' for messages.sendMessage`. **Cannot be checked statically** — by design it is a host-input surface.

2. **`App/AppRuntime.php:263,266` — `[$transport,'call']($appCall->method, $appCall->params)`.** `AppCall` is a pure data row (`App/AppCall.php:33-38`); the only in-repo producer is `src/Laravel/AppServiceProvider.php:330-335`, which reads `method`/`params` **verbatim from Laravel config** (`teleframe.app.apps[*].calls[*]`). `assertCatalogModeMatches()` (`AppRuntime.php:363-381`) validates only that the **method name** exists in `MethodRegistry` and belongs to the right API — it performs **no param-key validation whatsoever**. A config-declared `messages.sendMessage` with `['message_id'=>…]` (instead of `peer`) fails with the encoder error at runtime, and nothing in `App/` catches it earlier. **Unresolvable statically** — the params are user config, not code.

3. **`App/AppRuntime.php:191` → `UserAccountScope.php:85-89`:** `$options` is `array_merge`d into the base three keys. The three base keys are verified clean; the merged `$options` keys are caller-supplied and **not statically checkable**. Same class of risk as #2.

4. **`Ingest/RouteIdempotency.php:71`** builds `['method' => $method, 'params' => self::sortedKeys($params)]` — verified to be a **DB idempotency-key row**, not a call argument. Not a defect; listed for completeness since the sweep pattern matched it.

---

## 5. METHODS NOT IN TLRegistry (exit 3)

```
$ timeout -k 5 60 php .../tlcheck.php 'getMyCommands'
METHOD-UNKNOWN getMyCommands
exit=3
```

**Sites:** `BotMap/BotMap.php:220`, `BotMap/BotEntry.php:99` (and dynamically `BotMap/Http/BotMapController.php:78` / `BotMap/BotEntry.php:72` / `BotMap/BotTransport.php:31`, where the method comes from the URL segment).

**Verdict: NOT a defect — this method must not be in TLRegistry.** BotMap's client is on the **Bot HTTP API**, not MTProto. Evidence chain:

- `BotMap/BotMap.php:198-210` `createClient()` returns `new BotClient($token)` typed `MeRezaRezaei\Teleframe\Bot\Services\BotClient` (imported at `BotMap.php:9`); a custom factory is rejected unless it also returns a `BotClient` (`BotMap.php:202-203`).
- `src/Bot/Services/BotClient.php:44-77` `call()` builds `$url = self::API_BASE_URL . $this->botToken . '/' . $method` (`:24` `API_BASE_URL = 'https://api.telegram.org/bot'`) and issues `$request->asJson()->post($url, $params)` via Laravel's `HttpFactory` (`:29`).
- **No `TLRegistry`, no `TLEncoder`, no `Client`, no `EncryptedConnection` appears anywhere in `src/Bot/Services/BotClient.php`.** Bot API has no constructor-id registry and no `flags`/vector encoding, so the encoder's declared-field lookup never applies.

---

## 6. VERDICT ON THE `App/AppRuntime.php:34,135,150` SUSPECT LINES

**All three are comments, not code.** `:34` is inside the class-level docblock (lines 17-43) describing the composed chain. `:135` is inside the `read()` docblock. `:150` is inside an **exception message string literal** in `AppException`. The real `messages.getHistory` call reached from this file is `AppRuntime.php:154 → UserAccountScope.php:180`, and it is **clean** (8/8 declared, evidence in §2).

**No fixes required anywhere in this slice.** Two structural hardening opportunities exist (no key validation on `AppRuntime::runCall` and on `RelayTerminal`'s relay-frame path), but neither is an observed mismatch — reporting only, not applying.
