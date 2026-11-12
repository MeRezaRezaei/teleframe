You are a L2 falsification agent. Repo: /home/me/Documents/projects/teleframe (PHP Telegram MTProto + Laravel package). READ-ONLY on the repo: you MUST NOT edit, create, commit or push ANY file inside the repo. All scratch files go under /tmp only (mkdir -p /tmp/l2echo). Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` (grep 30, php snippet 60, composer dump-autoload 120). Exit 124 is a NAMED failure you report, never a silent retry loop. Do NOT run `composer verify` or the full phpunit suite.

GOAL: decide, with EXECUTED evidence, one question about the handler substrate's EchoEliminator and the event path.

CLASS A — src/Teleframe/Handler/Middleware/EchoEliminator.php
  - Its `__invoke` (lines 38-57) reads `$update->array['random_id']` and `$update->array['msg_id']`.
  - The event path builds its uprate in src/Teleframe/Handler/Update.php `fromMirror()` (lines 111-130): `$array` is either `[]` or exactly `['_'] => $constructor`. It NEVER contains random_id or msg_id.
  - HYPOTHESIS TO FALSIFY: therefore on the event path the eliminator's `lookup()` always receives '' and returns null, so `return $next($update)` always runs — i.e. the echo eliminator is STRUCTURALLY BLIND on the event path and can never eliminate a self-echo there.

TASKS
 1. Prove the class-level fact by EXECUTION, not by reading: write a throwaway PHP file under /tmp/l2echo that requires the repo's vendor/autoload.php (repo has vendor/ installed — check first; if vendor is missing, report that and stop, do NOT run composer install), constructs a REAL `EchoEliminator` with a real PSR-16 cache implementation that is available in the repo's vendor (find one — e.g. a PSR-16 array/in-memory implementation; check `src/Teleframe/Handler/InMemoryCache.php` first, it is in-repo and likely implements CacheInterface), calls `remember()` with `{random_id:'12345', msg_id:'99', sent_at:...}`, then invokes it with (a) a `Update` built via `Update::fromMirror($model, $accountId)` where `$model` is a real Eloquent model instance available in-repo (look for the mirror models under src/Teleframe/Mirror/ — you may be able to instantiate one with `new` without a DB connection; if a DB connection is required, instead build the Update by calling `new Update(['_'=>'updateNewMessage'], 1, 'event', 123, false, null)` which is byte-equivalent in the field that matters) and (b) an `Update` built via `Update::fromBus(['_'=>'updateNewMessage','random_id'=>'12345'], 1, 123)`. Record which of the two is eliminated (returns null = eliminated) and which passes through. Print the exact return values.
 2. Now find out whether the blind spot is actually HARMFUL in production, i.e. whether something ELSE supplies self-origin detection on the event path. Read src/Teleframe/Ingest/SelfOriginatedClassifier.php (especially around line 96 where it reads `EchoEliminator::KEY.':'.$accountId.':'.$value`) and answer concretely: does the classifier mark event-path updates self-originated BEFORE the dispatcher pipeline runs, using a different lookup key/shape than EchoEliminator's? If yes, name the exact call path (who calls the classifier, with what argument, and whether its verdict reaches `Update::$selfOriginated`). If no, say so with file:line.
 3. Also check the ECHO WRITER side: src/Teleframe/Teleframe.php lines ~360-375 and src/Teleframe/App/AppRuntime.php lines ~405-420. For each writer, report exactly which field names it puts into the `$send` array (`random_id`? `msg_id`? `id`?), because a writer that stores `id` while the eliminator reads `msg_id` would be a second, independent blind spot. Quote the exact array literal from each site with file:line.
 4. Zero-regex check: confirm src/Teleframe/Handler/Middleware/EchoEliminator.php, Update.php, src/Teleframe/Ingest/SelfOriginatedClassifier.php contain no `preg_`/`preg_match` calls (grep each file). Report any violation with file:line — src/Teleframe/ is STRICTLY zero-regex.

REPORT BACK (concise, no padding):
 - VERDICT: is EchoEliminator structurally blind on the event path? CONFIRMED / REFUTED, with the exact executed output that proves it.
 - The severity call: is the blindness compensated by another mechanism (name it, file:line) or is it a live infinite-echo-loop risk on the event path? Show the evidence, do not assert.
 - Field-name mismatches between writers and reader, with file:line.
 - Zero-regex violations, or "none".
 - Anything you could NOT execute, labelled UNVERIFIED.
Do not fix anything. Report only.

I'll start by checking the repo and the relevant files.

Now let me find the classifier's callers, the writer sites, and mirror models.

Now the executed proof script:

Now the end-to-end pipeline proof (real dispatcher, real handler, event path):

My escape-hatch row used the wrong normalized peer pair. Re-running with the correct one:

The escape hatch didn't fire — the classifier reads `peer_id` at top level but my payload nests it under `message`. Testing both shapes:

Repo untouched (`git status --porcelain` empty); all scratch in `/tmp/l2echo`.

## VERDICT: **CONFIRMED** — EchoEliminator is structurally blind on the event path

Executed (`/tmp/l2echo/proof.php`, real `EchoEliminator` + real in-repo PSR-16 `Handler\InMemoryCache`, `remember(['random_id'=>'12345','msg_id'=>'99'])` written first; registry keys `teleframe.handler.sends:1:12345` and `:1:99` both verified PRESENT):

```
== (a) EVENT PATH via Update::fromMirror(real TfUpdate) ==
  source           = 'event'
  array            = {"_":"updateNewMessage"}
  array[random_id] = NULL
  array[msg_id]    = NULL
  RESULT           = 'PASSED_THROUGH(selfOriginated=false)'

== (a2) new Update(['_'=>'updateNewMessage'], 1, 'event') ==
  RESULT           = 'PASSED_THROUGH(selfOriginated=false)'

== (b) BUS PATH via Update::fromBus(['_'=>..,'random_id'=>'12345']) ==
  RESULT           = NULL   (null = ELIMINATED)
== (b2) BUS PATH with msg_id='99' only ==  RESULT = NULL
```

End-to-end through the **real** `UpdateDispatcher` (real `Pipeline`, real registered handler, one shared registry, `/tmp/l2echo/pipeline.php`):

```
EVENT path (UpdateStoredHandler -> fromMirror) : return='HANDLER_RAN'  handlers_run=["updateNewMessage"]
BUS   path (fromBus, random_id=12345)          : return=NULL          handlers_run=[]
```

Same update, same registry entry, same handler — the event path runs the handler on our own send. `fromMirror` (Update.php:122-123) can only ever produce `[]` or `['_'=>$ctor]`, so `$randomId`/`$msgId` (EchoEliminator.php:40-41) are always `''`, `lookup()` short-circuits at EchoEliminator.php:78, and line 46 always runs. The `onOwn: true` escape hatch is equally dead there — the registry match is never even computed.

## Severity: compensated at ingest, but the compensation uses a *different shape* and its verdict never reaches `Update::$selfOriginated`

`SelfOriginatedClassifier::registryMatchesOwnSend()` (SelfOriginatedClassifier.php:84-104) reads the **same key** `EchoEliminator::KEY.':'.$accountId.':'.$value` (line 96) but off the **full decoded TL payload**, which *does* carry `random_id`/`msg_id`. Call path: `MirrorUpdateIngester::ingest()` → `MirrorUpdateIngester.php:67` → `SelfOriginatedClassifier::classify()` → mode → `RoutingEventGateway::emit()` (RoutingEventGateway.php:59-61) which **suppresses `UpdateStored` entirely** for `store_only`. Executed with sqlite `:memory:` (`/tmp/l2echo/classifier.php`):

```
classify(our own send) = store_only     (registry hit; event never dispatched)
```

So in the default configuration the blindness is covered *upstream* — the update dies before the pipeline. But the verdict does **not** reach the uprate: `classify()` return type is `string` (a MODE), `Update::$selfOriginated` defaults to `false` (Update.php:25) and is written only at EchoEliminator.php:49 — i.e. **only on the bus path**. `RoutingEventGateway.php:63` dispatches `new UpdateStored($model, $accountId)`, which carries no self-origin field at all.

Live residual risk, executed (`/tmp/l2echo/escape.php`): an explicit per-peer `act_on` rule is a documented escape hatch (SelfOriginatedClassifier.php:66-71), and when `classify()` returns `act_on` the update **is** dispatched onto the event path — where the eliminator cannot touch it:

```
payload peer_id at TOP level        -> classify = act_on    (re-admitted; eliminator blind)
payload peer_id NESTED in message  -> classify = store_only
```

That is not a free-floating infinite loop: it needs a self-sent update *and* an explicit `act_on` rule on its peer, and the common `updateNewMessage` shape nests the peer under `payload['message']['peer_id']` while SelfOriginatedClassifier.php:60 reads `$payload['peer_id']` at the top level only, so that shape stays suppressed. UNVERIFIED: whether any real payload shape in this repo has a top-level `peer_id` alongside `out`/`random_id` — I did not enumerate the TL schema, so the reachable set of escape shapes is unconfirmed.

## Writer field names — no `id`/`msg_id` mismatch

- `src/Teleframe/Teleframe.php:360-378` — **no array literal**; it forwards the caller's `$send` verbatim to `remember($accountId, $send)` (line 370). It has no production caller (only the facade wrapper `src/Laravel/Facades/Teleframe.php:112`, itself uncalled), so the field names are entirely the caller's choice; a caller passing only `id` would write nothing.
- `src/Teleframe/App/AppRuntime.php:403-407` — the only live writer:
  ```php
  $row = ['sent_at' => $this->now()];
  foreach (['random_id', 'msg_id', 'id'] as $field) {
      $value = (string) ($result[$field] ?? '');
      if ($value !== '') {
          $row[$field === 'id' ? 'msg_id' : $field] = $value;
  ```
  It reads `random_id`, `msg_id` **and `id`**, and **normalises `id` → `msg_id`** (line 407). Reader and writer agree. No second blind spot here.

## Zero-regex: **none**
`grep -n "preg_"` over `EchoEliminator.php`, `Update.php`, `SelfOriginatedClassifier.php` — no matches in any of the three.

## UNVERIFIED
- Whether a real TL payload with a top-level `peer_id` + self-send exists (would decide if the escape-hatch residual is reachable in production).
- Whether `TeleframeServiceProvider` passes a non-null `$sends` to `MirrorIngesterFactory::build()` (line 382) at runtime — the classifier's registry branch is off when it is `null` (SelfOriginatedClassifier.php:86-88), which would remove the compensation entirely. I read the wiring but did not boot a host.
- `tests/` were not run (per instructions); no `composer verify`.
