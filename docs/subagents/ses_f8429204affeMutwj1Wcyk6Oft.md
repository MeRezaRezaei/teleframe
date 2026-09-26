# Subagent report `ses_f8429204affeMutwj1Wcyk6Oft`

- agent: `explore`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Gap analysis: uprate routing layer (@explore subagent)
- started: 2026-09-07T12:27:54Z
- messages: 28
- tokens in/out/reasoning: 83538/14078/0

---

All sources verified. Here is the gap-analysis report.

---

# TELEFRAME GAP-MINING REPORT — Routing Layer (Phase 3 substrate)

**Sources verified on disk:** Laravel framework vendor present in BOTH repos (teleclient copy cited throughout; teleframe has identical copy at `teleframe/vendor/laravel/framework/src/Illuminate/...`). Teleframe surfaces, teleclient Bus/Ingest, Nutgram at `/tmp/opencode/nutgram/` — all read first-hand. Owner vision cross-checked against `teleframe/docs/superpowers/specs/2026-09-07-teleframe-vision-verbatim.md` and `2026-09-07-teleframe-unification-design.md` (Phase 3 = "Handler Layer + Facade"; D8 = DB-first response routing contract).

---

## A. CONCEPT MAP — Laravel → teleframe today → gap

Legend: **TC** = `teleclient/src`, **TF** = `teleframe/src`, **IL** = `teleclient/vendor/laravel/framework/src/Illuminate`, **NG** = `/tmp/opencode/nutgram/src`.

| # | Laravel concept (cite) | Teleframe equivalent that EXISTS (cite) | The GAP |
|---|---|---|---|
| 1 | **Route declaration** — `Router::get/post` (IL/Routing/Router.php:158–230), fluent `RouteRegistrar` (IL/Routing/RouteRegistrar.php), route files loaded via `Router::loadRoutes()` (IL/Routing/Router.php:521) | Ops-level only: `RouteTable::set()` writes pattern→target into Redis hash `tg:bus:routes` (TC/Bus/RouteTable.php:38–41); ad-hoc closures: `UpdatePollerService::filter()` (TF/Laravel/Services/UpdatePollerService.php:110–114) and `$onUpdate` callback (UpdatePollerService.php:540–555); `PollCommand` display-only callback (TF/Laravel/Console/PollCommand.php:43–47). Nutgram comparator: `CollectHandlers::onUpdate()` registers handler-as-data (NG/Handlers/CollectHandlers.php:115–119) | **No developer-facing declarative vocabulary.** Nothing like `Update::on('updateNewMessage', [Controller::class,'handle'])` exists. Routes are Redis strings set by hand/script, not code; pattern strings are the only "URI". No route names, no grouping, no `routes/` file, no registration phase the framework owns |
| 2 | **Route compilation/caching** — `CompiledRouteCollection` with Symfony `CompiledUrlMatcher` (IL/Routing/CompiledRouteCollection.php:15–22, 116–130); `route:cache` serializes to `bootstrap/cache` (IL/Foundation/Console/RouteCacheCommand.php:12, 52) | `HotReloadRouter` caches table snapshot + reload via pub/sub channel `tg:bus:reload` (TC/Bus/HotReloadRouter.php:39, 47–66). BUT `IngestConsumer` constructs a **fresh `RouteTable` per entry** (`new RouteTable($this->redis)` inside `handleEntry`, TC/Bus/IngestConsumer.php:129) — i.e. an `HGETALL` per update | **No compile step, no cache artifact, no invalidation contract.** Redis hash order is the match priority (RouteTable.php:57–63 "FIRST pattern in hash order wins") — priority is an accident of insertion order, not declared intent. Compiled-regex/precomputed-matcher equivalent absent |
| 3 | **Route matching** — `Route::matches()` + validator chain (IL/Routing/Route.php:340), `Router::findRoute()` (IL/Routing/Router.php:773); params extracted via `RouteParameterBinder` | `RouteTable::match()` — **prefix-only string match on `_` constructor**, single trailing `*` allowed, no regex/no glob by design (zero-regex rule) (TC/Bus/RouteTable.php:53–66). Nutgram comparator: `Handler::matching()` builds named-param regex `/{name}/` with constraints (NG/Handlers/Handler.php:41, 87–131) — banned here by the preg_* gate | **No parameter capture, no constraints, no command parsing.** `updateNewMessage*` is the ceiling of expressiveness. Cannot express "/start {arg}", callback-data patterns, chat-type constraints, or per-account scoping at match time. No 404-equivalent semantics: unmatched = silent default ingest (RouteTable.php:65 returns null) |
| 4 | **Middleware pipeline** — `Pipeline` onion (IL/Routing/Pipeline.php), `MiddlewareNameResolver` aliases+groups (IL/Routing/MiddlewareNameResolver.php:19–66), `SortedMiddleware` priority, kernel `middlewareGroups` (IL/Foundation/Http/Kernel.php:64); `gatherRouteMiddleware` (IL/Routing/Router.php:832) | One alias only: `tg.miniapp` (TF/Laravel/Providers/TeleframeServiceProvider.php:56). Sinks exist as pre-routing taps: `EventDispatcherSink` (TF/Laravel/Services/EventDispatcherSink.php:26–36), `RedisStreamSink` (TC/Bus/RedisStreamSink.php:27–42). Nutgram comparator adopted as pattern per D2: `MiddlewareChain::middleware()` prepends `Link` (NG/Middleware/MiddlewareChain.php:14–20); unification spec Phase 3 explicitly plans "middleware onion (26-line chain)" | **No onion, no groups, no aliases registry, no priority ordering** for update flow. The sink is a single slot (`UpdatePollerService::setSink()`, UpdatePollerService.php:94–98), not a chain. Nothing composable runs between route match and handler |
| 5 | **FormRequest validation** — `FormRequest` with `validationData()` (IL/Foundation/Http/FormRequest.php:141), `failedValidation()` → redirect/422 (FormRequest.php:164), `validated()` (FormRequest.php:243); container triggers it via `ValidatesWhenResolvedTrait::validateResolved()` (IL/Validation/ValidatesWhenResolvedTrait.php:17–32) — i.e. **validation fires as a side-effect of DI resolution** | Nothing. Handlers receive raw `array<string,mixed>` (`UpdateSinkInterface::handle(array $update...)` TF/Core/Contracts/UpdateSinkInterface.php:25; `UpdateStored($model, $accountId)` TC/Ingest/Events/UpdateStored.php:20–24). Only sugar: `TelegramUpdateReceived::getMessage()/getCallbackQuery()` (TF/Laravel/Events/TelegramUpdateReceived.php:62–75) | **No validation object, no DI-triggered validation, no failure semantics.** No equivalent of "validation failed → auto-reply 'bad input'". Payload truth exists post-ingest (spatie DTOs generated in TC/generated/Data) but nothing binds an uprate to a validated DTO. The mirror's models are per-constructor, not per-route-input |
| 6 | **Controller resolution + DI** — `Route::runController()` → `ControllerDispatcher::dispatch()` (IL/Routing/Route.php:263–267); `resolveClassMethodDependencies` injects by type-hint (IL/Routing/ControllerDispatcher.php:38–62); container `make()` instantiates (IL/Routing/Route.php:269–286) | Nothing. Handlers today are Closures only: `$onUpdate` (UpdatePollerService.php:187, 552–554), `onStored` closure in consumer (TC/Bus/IngestConsumer.php:51–52, 142–144). No controller class is ever resolved from a route target — RouteTable targets are **stream names**, not callables (RouteTable.php:27) | **`[Controller::class, 'method']` strings never become invocations.** No method-parameter injection (no `TlInstanceModel`, no `UpdateRequest`, no route params). Route target vocabulary must grow from `stream-name` to `action` — today that would be a type change on the Redis hash values |
| 7 | **Response return path** — controller return → `prepareResponse()` (IL/Routing/Router.php:799–824), `Pipeline::handleCarry` converts `Responsable` (IL/Routing/Pipeline.php:24–28); exceptions → `Handler::render()` (IL/Foundation/Exceptions/Handler.php:600, 664, 712, 794) | Outbound exists engine-side: `BotClient::call('sendMessage'...)` (TF/Bot/Services/BotClient.php:43, 112), `UserAccountScope::call('messages.sendMessage')`, facade `TP::user()->sendMessage(...)` (teleframe/docs/quickstart.md §b). Response-ingest exists: `Teleclient::ingestResponse()` → `UpdateIngestor::ingestResponse()` route-dedup (TC/Ingest/UpdateIngestor.php:241–269, D8). **But nothing links them**: sink/handler return `bool` only (UpdateSinkInterface.php:25), consumer `handleEntry` discards handler results | **No "return becomes reply".** A handler cannot return a message/array/Response and have the framework send it on the same account+peer. No exception→response mapping (FloodWaitException etc. bubble to dead-letter at best, IngestConsumer.php:145–156). Web-and-Telegram "same controller, two platforms" (vision §Services) has zero plumbing |
| 8 | **Route model binding** — explicit `Router::bind()` (IL/Routing/Router.php:1196), implicit `ImplicitRouteBinding::resolveForRoute()` scans signature params subclassing `UrlRoutable` (IL/Routing/ImplicitRouteBinding.php:23–29) | The mirror IS a binding-ready store: identity anchoring per `(account, tl_id)` (TC/Ingest/UpdateIngestor.php:411–430), `EntityAggregator` user/chat/channel with `currentInstance`, `UpdateStored` carries the root `TlInstanceModel` (UpdateStored.php:21). Vision names the target API `User::findTF(telegram_user_id)` + `HasTelegram`/`HasUserTelegram` (vision-verbatim.md:71–101) | **No bridge from update → Eloquent/App model.** `from_id`/`peer_id` on `tl_message` are UUID FKs into mirror tables (TC/generated/migrations/2026_08_28_000215_create_tl_message_table.php:43,46), never resolved to an app `User`. No `UrlRoutable`-style interface, no `findTF`, no traits. Route params (chat_id/user_id extracted from update) can't be auto-bound |
| 9 | **Route caching / rate limiting** — `route:cache` (see row 2); `RateLimiter::for($name, Closure)` named limiters (IL/Cache/RateLimiter.php:48), `ThrottleRequests` middleware `tooManyAttempts`/`hit` (IL/Routing/Middleware/ThrottleRequests.php:157–170). Nutgram comparator: per-handler/group/global `RateLimit` middleware injected at resolve (NG/Handlers/ResolveHandlers.php:234–260) | None for updates. Flood-wait exists engine-side only as backoff: `secondsToWait()` clamps FLOOD_WAIT (UpdatePollerService.php:127–141). Unification spec defers "conversations system, rate limiting" explicitly (unification-design.md:77–78) | **No named limiter registry, no per-route throttle, no per-user/per-chat decay buckets.** A controller reacting to every updateNewMessage has no framework guard against Telegram-side 429/FLOOD_WAIT storms other than poller sleep. Redis (already required for Bus) is an unused natural fit |

---

## B. LOOP-PREVENTION design space

### B1. The echo anatomy — how self-originated updates actually return

| Transport | What we send | What Telegram echoes back | Detectable marker |
|---|---|---|---|
| MTProto user (`messages.sendMessage`, TL:2439 takes `random_id:long`) | RPC returns `Updates` containing **`updateMessageID {id:int, random_id:long}`** (TL_telegram_v227.tl:315) + `updateNewMessage{message{out:true, id}}` | **Later**, the same message arrives again via `updates.getDifference` as `updateNewMessage` with `message.out = true` (poller wraps raw: UpdatePollerService.php:411–416) | `out=true` + message `id`; early id↔random_id map from the RPC response's `updateMessageID` |
| Bot API (`sendMessage`, BotClient.php:112) | RPC returns the sent `Message` object directly | Bot's **own** messages do NOT come back via `getUpdates`/webhook — but **bot↔bot** conversations DO loop (each bot receives the other's reply), and `message` echoes of the human account owner typing from their phone arrive if acting as user-bot | None on `out` (Bot API message has no out flag from our perspective) — registry of sent `message_id`+`chat_id` is the only cross-cutting key |
| User account, human owner typing on phone | nothing (not framework-sent) | `updateNewMessage` with **`out=true` too** | ⚠️ **`out=true` alone CANNOT distinguish framework-sent from human-owner-sent** — this is the core subtlety that forces a registry |

### B2. What state already exists (no new tables needed for the core key)

| Artifact | Cite | Loop-relevant content |
|---|---|---|
| `tl_message` anchor table | TC/generated/migrations/2026_08_28_000215_create_tl_message_table.php:26,42–46 | `out` boolean, `tl_id` (message id), `from_id` UUID, `peer_id` UUID — per `(account_id, tl_id)` identity (UpdateIngestor.php:413–416) |
| `updateMessageID` mirrored rows | TC/generated/Models/TlUpdateUpdateMessageID.php:26; migration `..._create_tl_update_table.php:721` | `random_id` + `id` — **the random_id→msg_id mapping is already persisted by the mirror** whenever a response containing it is ingested (via `ingestResponse`, UpdateIngestor.php:241–269) |
| Outbound seam (single choke point) | TF/Laravel/Services/TeleframeClient.php:47 `dispatch()`, :81 `user()`, :162 `bot()`; raw scopes `UserAccountScope::call` / `BotClient::call` | Every framework-visible send passes here — the place a sent-registry would be written if we own the call |
| Bus entry shape | TC/Bus/StreamSchema.php:38–47 | Canonical `{account_id, update, ts}` — registry key must ride alongside, not inside (byte-stable codec) |

### B3. Placement options for the "registered-to-respond → eliminate" rule

| Level | Mechanism (cite) | Elimination semantics | Pros / Cons |
|---|---|---|---|
| **Poller/sink level** (pre-stream) | Inside `UpdatePollerService::processUpdate()` before `sink->handle()` (UpdatePollerService.php:540–555), or a decorating sink | Drop self-originated updates **before** they enter the stream — the vision's "must not reach this layer" literally | / Poller is per-process, has no DB; registry lookup means Redis/DB hit per update; ALSO eliminates them from the truth mirror — violates the two-layer separation (vision: "the way the update handler keeps the database updated stays intact") |
| **Consumer level** (post-stream, pre-route) | In `IngestConsumer::handleEntry()` beside the existing RouteTable match (TC/Bus/IngestConsumer.php:129–137): check registry, then `ack` without forwarding/fire | Mirror still gets the truth (default ingest path can run first at :140); only the **routing fan-out** is suppressed | / Consumer already owns retry/DL semantics (:145–156) — a registry miss is just another disposition; CONS: every consumer replica needs the registry hot; consumer currently constructs RouteTable per entry (perf note from row 2) |
| **Route level** (post-match, as first middleware) | A built-in `EliminateSelfOriginated` middleware inserted by the router before handler (onion per D2/unification Phase 3) | Only routes **registered to respond** get elimination (vision: "whatever is registered to respond can be eliminated") — non-responding routes (analytics-only) still see own messages | / Most faithful to verbatim rule; per-route opt-out trivial; CONS: self-updates still traverse stream+matching; middleware must be unremovable-by-accident (default-on) or the loop returns |
| **Send-time level** (prevent the echo classification problem) | In `TeleframeClient::dispatch()` / scope `call()`: persist `(account_id, random_id, peer, msg_id?)` **at send**; reconcile msg_id from `updateMessageID` in the response (BotClient returns raw array; MTProto response contains it) | Registry is authoritative **before** the echo ever arrives — `out=true && id ∈ registry` = framework-sent; `out=true && id ∉ registry` = human owner | / Only option that survives the phone-typing subtlety (B1 row 3); CONS: must capture sends that bypass the facade (raw `call()`), needs TTL/GC, and Bot API sends need a separate `(bot_id, chat_id, message_id)` write from the RPC return |

### B4. Registry key candidates

| Key | Covers | Cite for availability |
|---|---|---|
| `(account_id, random_id)` | MTProto sends, from send-time through echo (msg id learned later) | random_id in sendMessage (TL:2439), in `updateMessageID` (TL:315), in mirror rows (B2) |
| `(account_id, peer_id, message_id)` | Post-reconciliation MTProto + all Bot API sends | `tl_message(peer_id, tl_id)` migration :42–46; Bot API returns `message_id` (BotClient.php:114 returns full result) |
| `out` flag alone | — | migration :26 — **insufficient alone** (B1 row 3), only useful as pre-filter: `out=false` never needs a registry lookup |

**Minimal state object:** one row per send — `{account_id, random_id?, peer_ref, message_id?, sent_at, route_that_sent_it?}` — the last field enables per-route attribution ("this echo belongs to the keyboard X flow"), matching the vision's keyboard-identity ambition (vision-verbatim.md:125–136).

---

## C. UPRATE object design space

### C1. Fields — what exists today to compose from

| Candidate field | Source that exists (cite) | Notes |
|---|---|---|
| `update: array` (raw TL / Bot API) | StreamSchema canonical (StreamSchema.php:38–47); `UpdateSinkInterface::handle($update, $source)` (UpdateSinkInterface.php:25) | Non-negotiable baseline; byte-stable codec already defined |
| `account_id: int` | Stream entry (StreamSchema.php:41); `RedisStreamSink::accountIdFor()` derives from source incl. bot tokens (RedisStreamSink.php:51–64) | Tenancy key of the whole mirror (UpdateIngestor anchors per account, :371) |
| `source: string` ('mtproto-user'\|'bot-http') | `EventDispatcherSink` transport derivation (EventDispatcherSink.php:28–31); `TelegramUpdateReceived::$source` (TelegramUpdateReceived.php:24) | Auth-trio relevant (vision §Three auth approaches) |
| `model: TlInstanceModel` (mirrored root) | `UpdateIngestor::ingest()` returns root post-commit (UpdateIngestor.php:220–225); `UpdateStored($model, $accountId)` (UpdateStored.php:20–24) | The "mirrored root model" — already the event contract; D8 says events OUT carry Eloquent models |
| `ts: int` | Stream entry (StreamSchema.php:43) | Already on the wire |
| `self_originated: bool` / `sent_by_route: ?string` | **Nothing exists** — would come from the B4 registry | Loop-prevention verdict must ride the uprate or be re-derived per handler |
| `keyboard_identity: ?string` | **Nothing exists** — keyboard objects are vision-layer (verbatim :125–136) | Reserve now or add later; affects route matching (callback-data → keyboard → controller) |
| `update_id` (Bot API) / pts context (MTProto) | Bot: TelegramWebhookController checks `update_id` (TelegramWebhookController.php:39); MTProto pts in poller state (UpdatePollerService.php:66–80) | Dedup/ordering key candidate |

### C2. Construction point options

| Option | Where | What it implies (cite) |
|---|---|---|
| **In consumer, pre-ingest** (raw uprate) | `IngestConsumer::handleEntry()` after decode (:119), before/instead of RouteTable match (:129) | Handler sees raw array; mirror write and handler run can diverge (handler fast, mirror retrying); validation must be hand-rolled; **loop-check must be its own step** |
| **After `UpdateStored`** (mirrored uprate) | The `onStored` hook (:142–144) — currently a Closure; would become uprate construction + route dispatch | Handler gets the hydrated root model for free (row-8 binding mostly solved); but routing then happens **post-DB-write**, and `UpdateStored` fires on **every** ingest pass — even no-op re-ingests return the reused root (:220, content aggregation :496–505) → **uprate would fire on replays** unless deduped by update identity |
| **Two-stage** (raw uprate routed → hydration inside handler via DI) | Route match on raw `_` constructor (cheap, RouteTable semantics), model hydration as an injected dependency (`TlMessage` type-hint → container resolves via mirror) | Matches Laravel's own split (match on request, bind models later, ImplicitRouteBinding.php:23–29); keeps stream consumer lean; hydration cost only when the handler asks |

---

## D. FRICTION inventory — what devs face today reacting to updates

| # | Friction | Evidence (cite) |
|---|---|---|
| 1 | **Two parallel, mutually exclusive hook mechanisms** — Laravel-event path (`EventDispatcherSink` → `TelegramUpdateReceived`, EventDispatcherSink.php:33) vs Redis path (`RedisStreamSink` → stream → `IngestConsumer` → `onStored` closure, RedisStreamSink.php:31, IngestConsumer.php:142). Picking a sink is manual wiring (`UpdatePollerService::setSink()`, :94–98); the two carry different payloads (event: raw+source+transport; consumer closure: root model+account) |
| 2 | **Docware bootstrap, no reaction surface** — quickstart documents only outbound sends (TP::bot()->sendMessage, quickstart.md §a–b); `teleproto:poll` **pretty-prints updates and discards them** (PollCommand.php:43–47 `displayUpdateSummary`); there is no documented path from "update arrived" to "my code ran" short of hand-composing poller+sink or consumer |
| 3 | **No testing surface** — no equivalent of Nutgram `RunningMode\Fake` (NG/RunningMode/Fake.php:17–50 injects a synthetic update through the full pipeline) or Laravel's `Illuminate\Testing`; every sink/consumer must be faked by hand; live behavior (pts state machine, UpdatePollerService.php:240–386) is only exercisable with real credentials (live gates, AGENTS.md) |
| 4 | **Routing is ops, not code** — patterns live in a Redis hash (`tg:bus:routes`, RouteTable.php:40), set via `hset` calls with **hash-order-dependent priority** (:57–63); no route file in the repo, no review-able declaration, no `route:list`-style introspection beyond `RouteTable::all()` |
| 5 | **Self-echo hazard with zero tooling** — replying to `updateNewMessage` on a user session re-triggers on your own reply (B1); nothing anywhere marks or filters self-originated updates; the `out` column exists in the mirror (migration :26) but is never consulted by any dispatch path |
| 6 | **Replay/duplicate delivery to handlers** — consumer is at-least-once (pending-redelivery by design, IngestConsumer.php:77–92; gap/resync replays, UpdatePollerService.php:331–374) and `UpdateStored` fires per ingest **pass** (UpdateIngestor.php:223) even when rows were content-reused (:496–505) — handlers must self-dedup with no framework identity key (`update_id`? pts? not exposed) |
| 7 | **Raw-array payload ergonomics** — handlers destructure nested TL arrays by hand; only helpers in existence are `getMessage()/getCallbackQuery()` on the Laravel event (TelegramUpdateReceived.php:62–75); no param extraction (Nutgram `Handler::matching()` named params, Handler.php:97–131, has no counterpart), no validation object (row A5) |
| 8 | **No return/reply path** — handler results are discarded (`bool` contract, UpdateSinkInterface.php:25; consumer ignores ingest return beyond root, :140–144); sending a reply requires manually re-acquiring the right scope (`TP::user()`/`TP::bot()` vs the account the update came from) — the account context is dropped between intake and handler |

---

## E. OPEN QUESTIONS for the owner (decide before the Phase 3 plan)

| # | Question | Options |
|---|---|---|
| 1 | **Where do uprate routes live as source of truth?** | (a) In-code declarations (Laravel-style `updates.php` / `Update::on(...)`), compiled INTO the Redis hash at boot — code wins, hash becomes a cache; (b) Redis hash stays the truth, code merely a writer (current RouteTable semantics, ops-hot-reload retained via HotReloadRouter); (c) Code-only, drop the Redis hash — in-process routing like Nutgram, bus forwarding becomes an implementation detail |
| 2 | **Loop-elimination placement (B3)?** | (a) Consumer level, default-on before fan-out (mirror unaffected, single choke point); (b) Route level as built-in first middleware (faithful to "registered-to-respond" verbatim, per-route escape hatch); (c) Send-time registry + consumer check as a pair (strictest — only registry members are eliminated, `out=true` from the owner's phone still routes) |
| 3 | **Registry key + what counts as "sent by us" (B4)?** | (a) `(account_id, random_id)` primary, msg-id reconciled from `updateMessageID` (MTProto-first); (b) `(account, peer, message_id)` primary written from every RPC return (covers Bot API + bot↔bot loops, no random_id dependency); (c) Both, random_id early + msg_id late (two-phase like Telegram itself) |
| 4 | **Uprate construction point (C2)?** | (a) Pre-ingest raw uprate (routing on raw `_`, handler may out-run the mirror); (b) Post-`UpdateStored` mirrored uprate (model in hand, but replay-fires and DB-coupled); (c) Two-stage — raw match now, model hydration via DI inside the handler |
| 5 | **Handler execution model?** | (a) In-consumer synchronous (blocks ingest batch; retry/DL semantics reuse IngestConsumer.php:145–182); (b) Forward to per-app target stream + dedicated worker (current RouteTable forwarding model, :131–137, extended); (c) Synchronous fast-path + async escape hatch (`Update::on(...)->deferred()`) |
| 6 | **Response-path contract (A7)?** | (a) Handler returns void — replies always explicit via facade (status quo, zero magic); (b) Handler returns array/message-spec → framework sends on same account+peer the uprate arrived from; (c) Full Laravel `Response` reuse — same controller serves web + Telegram (vision §stage machine endgame), Telegram engine renders the V-layer |
