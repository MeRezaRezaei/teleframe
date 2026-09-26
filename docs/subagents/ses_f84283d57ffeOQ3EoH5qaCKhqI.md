# Subagent report `ses_f84283d57ffeOQ3EoH5qaCKhqI`

- agent: `explore`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Gap analysis: keyboards/templates/stages/botmap (@explore subagent)
- started: 2026-09-07T12:28:52Z
- messages: 30
- tokens in/out/reasoning: 63341/15017/0

---

# Teleframe Framework-Layer Gap Mining — Read-Only Research Report

Sources inspected: `/home/me/Documents/projects/tele/teleframe` (src + vendor + docs), `/home/me/Documents/projects/tele/teleclient` (src + docs), `/tmp/opencode/nutgram` (precedent library, labeled **[Nutgram]**). All paths below are relative to these roots unless absolute.

---

## A. CONCEPT MAP per layer

### A1. Keyboard objects (routing source + injection prevention)

Vision (verbatim): `docs/superpowers/specs/2026-09-07-teleframe-vision-verbatim.md:127-136` — "if it receives this key from THIS keyboard, it should call that specific controller function… can prevent injections."

| Vision concept | Exists today | Where (file:line) | Gap |
|---|---|---|---|
| Keyboard/inline-keyboard builders | Yes — fluent builders, arrays in/out | `teleframe/src/Core/Types/InlineKeyboard.php:28-57` (`make/row/button`), static button helpers `:62-113`, `toArray() :120-123`; `ReplyKeyboard.php` (same file pattern) | Builders are anonymous value objects — no id, no registration, no key→action table |
| Callback button construction | Yes — raw `callback_data` passthrough | `InlineKeyboard.php:70-73` (`callbackButton(text, callbackData)`); docs example `docs/bot-client.md:26-40` | No keyboard identity embedded; any string accepted, no length/format guard (64-byte Bot API limit unenforced here) |
| Update→keyboard-object attribution | **[Nutgram]** partial — `InlineMenu` maps incoming `callback_data` → step method | **[Nutgram]** `src/Conversations/InlineMenu.php:100-119` (`data@method` convention, method-exists check `:110-112`, collision dedup by appending `@` `:114-116`), lookup at `:140-151` (`handleStep`) | Nutgram's identity = the raw `callback_data` string equality inside a serialized object — not a first-class "keyboard object"; dies on object shape change; no cross-instance registry |
| Key→controller routing table | **[Nutgram]** pattern-matched handler registry | **[Nutgram]** `src/Handlers/Listeners/UpdateListeners.php:200-203` (`onCallbackQueryData(pattern, callable)`), resolution `src/Handlers/ResolveHandlers.php:97-99` | Regex-based matching (`src/Handlers/Handler.php:104-109` uses `preg_*`) — **banned** by teleframe zero-regex rule (`teleframe/AGENTS.md` Hard rules) |
| Commands as routing source | Partial — bot can set/get commands | `teleframe/src/Bot/Services/BotClient.php:661-666` (`setMyCommands`), `:674-677` (`getMyCommands`) | No `/command → controller` registration layer; commands doc'd only as raw API call |
| Injection prevention (forged `callback_data`) | No | Nothing signs or verifies `callback_data`. Transport-level only: webhook secret `hash_equals` at `teleframe/src/Laravel/Http/Controllers/TelegramWebhookController.php:30-35` | Whole layer missing: deterministic keyboard ids, per-key action table, signature/HMAC of callback payload, replay scoping (see §C) |
| HMAC precedent in teleframe | Yes — Mini App initData | `teleframe/src/Laravel/Http/Middleware/VerifyMiniAppInitData.php:84-87` (`hash_hmac` + `hash_equals`), request-attribute context `:41` | Pattern exists; not applied to keyboards |
| Sodium/XChaCha20 availability | Split across repos | `teleclient/src/Backup/VaultCrypto.php:41-57,67-84` (Argon2id + XChaCha20-Poly1305 secretstream); `ext-sodium` required only in `teleclient/composer.json:35`; **absent** from `teleframe/composer.json:13-22` (has `ext-hash` `:17`) | Sodium arrives with Phase-2 module merge (unification spec `:73`); until then callback signing must ride `ext-hash` HMAC |

### A2. Message templates (Blade-for-Telegram)

Vision: `docs/superpowers/specs/2026-09-07-teleframe-vision-verbatim.md:140-146` — templates from the TL schema, "matching matrix and word places… cached inside the bootstrap cache just like Blades… representation layer… MVC for Telegram."

| Vision concept | Exists today | Where (file:line) | Gap |
|---|---|---|---|
| Compiler contract (compile/isExpired/compiled-path) | Yes — Laravel ships in teleframe vendor | `teleframe/vendor/laravel/framework/src/Illuminate/View/Compilers/CompilerInterface.php:13-29` | Interface is reusable as-is for a `MessageCompiler`; no teleframe implementation |
| Compiled-path hashing + mtime expiry + cache dir | Yes — Blade mechanics | `vendor/.../View/Compilers/Compiler.php:92-95` (`cachePath/xxh128('v2'.path).php`), `:105-134` (`isExpired` = missing file or src mtime ≥ compiled mtime), `:142-147` (ensure dir) | Directly mirrorable; but mtime-only expiry can't see schema-layer bumps (friction F6) |
| Compile-to-PHP pipeline | Yes — Blade | `vendor/.../View/Compilers/BladeCompiler.php:181-210` (`compile()`: read → `compileString` → hash-compare → atomic `replace`), `:275-330` (`compileString`: precompilers → `token_get_all` → `parseToken`), custom directives `:983`, conditions `:730` | Zero-regex constraint applies to any directive tokenizer teleframe writes (Blade itself is vendor, exempt) |
| Lazy compile + evaluate + memoization | Yes — engine | `vendor/.../View/Engines/CompilerEngine.php:60-96` (`isExpired → compile → evaluatePath`, `compiledOrNotExpired` memo `:36,91`) | — |
| View resolution (`view('name')` → path → instance) | Yes | `vendor/.../View/Factory.php:148-162` (`make` → `finder->find` → `viewInstance`), `FileViewFinder.php:29,68` (find + located-views cache) | Mirror = `message('welcome')` finder over a `resources/telegram-messages/` tree |
| Compile **target**: text + entity tree | **Already built** | `teleframe/src/Core/Entities/EntityParser.php:23-50` (`htmlToEntities` → `{text, entities}` via DOMDocument), `:58+` (`markdownToEntities`, zero-regex UTF-16 scanner) | The natural "word places + matching matrix" output exists; no template layer feeds it, no caching of results |
| TL-schema grounding of templates | Partial — schema registry | `teleframe/src/Core/Schema/MethodRegistry.php:26-55` (loads `methods-mtproto.json` + `methods-botapi.json`), `:84-87` (`apiOf`); artifacts at `src/Schema/schema/` | No notion of "template typechecks against `sendMessage`/`sendMediaGroup` param schema"; no entity-type checker (e.g. `TextBoldMessageEntity` offsets) |
| Bootstrap-cache storage | No teleframe analog | No `bootstrap/cache` usage anywhere in `teleframe/src/` (grep = 0 hits) | New `MessageCompiler` + cache path convention must be invented |
| Layer-version stamp (invalidation hook) | Yes — planned | Unification spec `docs/superpowers/specs/2026-09-07-teleframe-unification-design.md:87-89` (`schema-manifest.json` layer = truth; `Teleframe::schemaLayer()`) | Not yet wired into any cache key |

### A3. Stage machine (web-form logic → telegram-paced stages, same-route submit)

Vision: `docs/superpowers/specs/2026-09-07-teleframe-vision-verbatim.md:148-166` — "calls THE SAME ROUTE… with a flag that says the return data should be sent to the Telegram engine."

| Vision concept | Exists today | Where (file:line) | Gap |
|---|---|---|---|
| Multi-step state machine driven by updates | **[Nutgram]** `Conversation` | **[Nutgram]** `src/Conversations/Conversation.php:23` (`$step`), `next(step, type|closure)` `:90-103` (conditional steps by `UpdateType`/`MessageType`/closure `:92-96`), resolution `:153-174`, `end()` `:109-113` | Steps are **method names on a class** — imperative, not a declarative "stage set = form fields"; coupling to code shape (see F4) |
| Stage state persistence | **[Nutgram]** PSR-16 cache keyed (bot,userId,chatId,threadId) | **[Nutgram]** `src/Cache/ConversationCache.php:35-49` (`get` → `unserialize`), `:59-72` (`set` → `serialize`), key builder `src/Cache/BotCache.php:39-42`; TTL plumbed via constructor | Object-serialization (`__serialize` `Conversation.php:230-239`) — whole instance incl. `conditionalSteps` closures; teleframe mirror should store plain arrays |
| Conversation-first dispatch (stage intercepts updates) | **[Nutgram]** | `src/Nutgram.php:212-233` (`processUpdate`: conversation if active, else `resolveHandlers`), escape hatch `src/Handlers/ResolveHandlers.php:186-196` (a matching specific handler **terminates** the conversation) | Ordering question for teleframe's uprate router: registration (loop prevention) vs active stage (see F5) |
| Menu = keyboard + conversation combined | **[Nutgram]** `InlineMenu` | `src/Conversations/InlineMenu.php:55-58` (owns `InlineKeyboardMarkup`), `showMenu` `:173-195` (send/edit + `next('handleStep')`), message/chat id persistence `:18-23,187-188` | Closest single precedent for "keyboard object" — but identity still string-equality, serialized per chat |
| Web side: form validation flow | Yes — Laravel FormRequest | `vendor/laravel/framework/src/Illuminate/Foundation/Http/FormRequest.php:34-52` (`$redirect/$redirectRoute/$redirectAction`), `failedValidation → redirect` `:164-170`, `getRedirectUrl` `:178-190`, injectable `setRedirector` `:287-289` | The seam for "same route, telegram flag": a stage-aware FormRequest must not redirect — it must emit the **next-stage template** (unification: controllers only send predefined templates, verbatim `:163-166`) |
| Response-flag / telegram-context detection | Partial precedent | `VerifyMiniAppInitData.php:41` (`$request->attributes->set('telegram_user', …)`); container-bound context promised by unification D1/D2 (`teleframe-unification-design.md:19-20`, PSR-11 delegate `:36-37,51`) | No `TelegramContext` object, no header/route-param convention (see §D, OQ6) |
| Same-route final submit | No | Nothing composes an internal Laravel request from accumulated stage data | Adapter missing: stage data → `Request::create(route)` or sub-dispatch → same controller |
| Handler layer substrate | Planned Phase 3 | `teleframe-unification-design.md:74` (handler-as-data registry, middleware onion, `onMessage`); conversations explicitly deferred `:77-78` | Stage machine lands after Phase 3 substrate |

### A4. Bot map (third-party bots as function calls / API)

Vision: `docs/superpowers/specs/2026-09-07-teleframe-vision-verbatim.md:116-123` — "exposes the use of that bot as a function call, just the same way we made the MTProto schema map… bot-on-bot communication; user-API-to-bot."

| Vision concept | Exists today | Where (file:line) | Gap |
|---|---|---|---|
| Schema-map registry precedent | Yes — the pattern to copy | `teleframe/src/Core/Schema/MethodRegistry.php:15-87` (static registry over packaged JSON artifacts, `get/has/apiOf`) | Registry exists for **Telegram's** API surface only; no entries for third-party bots |
| Method → transport dispatch | Yes | `teleframe/src/Laravel/Services/TeleframeClient.php:47-56` (`dispatch()`: `MethodRegistry::apiOf` → `user()` MTProto or `bot()` Bot API); `user()` scope `:81-120` | Third-party bot = same wrapper parameterized by foreign token: `bot('token')` exists (`docs/bot-client.md:17-18`) but is unregistered/anonymous |
| Generic invocation wrapper (`call(method, params)`) | Yes | `teleframe/src/Bot/Services/BotClient.php:43-89` (retries, proxy, typed error), `API_BASE_URL :22` hard-wired to `api.telegram.org` | "Bot as function call" needs named-bot resolution layer on top (`BotMap::for('storebot')->priceList()` style) |
| Discovery (what can a bot do) | Primitive | `BotClient.php:674-677` (`getMyCommands`), `:661-666` (`setMyCommands`) — raw API only | No discovery/registration flow (getCommands at map registration vs manifest — OQ7); most bots expose no machine-readable surface → needs a capability manifest format |
| Auth (bot tokens) | Partial | `config/teleframe.php:9` (`bot_token`), dynamic tokens `docs/bot-client.md:17` | No token vault for third-party secrets, no per-bot scoping |
| Exposure as API (inbound surface precedent) | Yes — webhook | `teleframe/src/Laravel/Providers/TeleframeServiceProvider.php:59` (`Route::macro('telegramWebhook')`), `TelegramWebhookController.php:20-49` (secret-token gate, event dispatch, always-200 `:48`) | Outbound "call a bot via HTTP API" controller + HMAC/auth for callers doesn't exist |
| Bot-on-bot / user-API-to-bot transport | No | Nothing; BotClient speaks only to Telegram's endpoint | Entire channel missing (deep-link/inline-query relay or our-bot-mediated handshake is greenfield) |

### A5. Prior thinking in teleclient docs

Searched `teleclient/docs/**` for stage/conversation/keyboard/menu/inline: **no prior framework-layer thinking** — only ingest/schema/bus/daemon/backup plans (`docs/superpowers/plans/2026-08-28-p1…p4`). The only framework-layer documents live in teleframe: `2026-09-07-teleframe-vision-verbatim.md` (the upstream truth, nav index `:182-196` marks layers 9-12 "to design") and `2026-09-07-teleframe-unification-design.md` (substrate phases only; conversations/stage deferred `:77-78`).

---

## B. TEMPLATE COMPILATION design space

| Axis | Option | Mechanics (anchored in inspected code) | Trade-off |
|---|---|---|---|
| What compiles — syntax | (a) Blade-like `@tg bold` directives | Mirror `BladeCompiler::compileString` pipeline (`BladeCompiler.php:275-330`: precompiler → tokenizer → parseToken); custom directives via `directive()` pattern `:983` | Familiar; but teleframe must write a **zero-regex** tokenizer (Blade internals use regex but ship as vendor — exempt; teleframe `src/` is not, per AGENTS hard rule) |
| | (b) Plain PHP templates (recommended) | Template file returns `{text, entities, reply_markup?}` using `EntityParser::htmlToEntities` (`EntityParser.php:23-50`) — exactly how `PhpEngine` evaluates compiled views | Zero new syntax; `compile()` step then = validate + freeze a serialization plan, not syntax translation |
| | (c) JSON schema placeholders | Declarative `{matrix, places}` file; compiler resolves place → entity offsets via EntityParser | Safest for non-dev editing; loses logic (loops/partials) unless we invent a mini-language — YAGNI |
| Compiles TO | (a) Cached entity plan: `{text_template, entities: [{type, offset_var, length_var}]}` — the "matching matrix + word places" of the verbatim | Precompute static entities at compile; runtime substitutes variable spans and recomputes UTF-16 offsets (EntityParser already counts UTF-16 `:42-44,79`) | Fast path for `sendMessage`/`editMessageText`; typecheck against Bot API param schema via `MethodRegistry::get('sendMessage')` |
| | (b) PHP closure emitting full method params (`sendMediaGroup` albums, `reply_markup` from A1 keyboard objects) | Mirrors `CompilerEngine::evaluatePath` (`CompilerEngine.php:60-96`) | Covers media/albums where an entity tree alone is insufficient |
| Where cached | Bootstrap-cache pattern: `bootstrap/cache/telegram-messages/<xxh128>.php` | Copy `Compiler::getCompiledPath` (`Compiler.php:92-95`, `hash('xxh128','v2'.path)`), dir-ensure `:142-147`; atomic replace + content-hash skip like `BladeCompiler::compile` `:198-208` | Identical ops story to `view:clear` |
| | Config toggles: `teleframe.messages.cache` / `check_timestamps` | Precedent `ViewServiceProvider.php:101-103` (`view.cache`, `view.check_cache_timestamps`) | Dev hot-reload without cache clears |
| Invalidation | (a) mtime (Blade default) | `Compiler::isExpired` `:105-134` | Necessary, not sufficient |
| | (b) **Schema-layer bump** (required) | Cache key/path salted with `Teleframe::schemaLayer()` (unification `:87-89`); layer change = wholesale invalidation even when file mtimes unchanged | Prevents stale entity/param plans surviving a schema upgrade (F6) |
| | (c) Content-hash replace on recompile | `BladeCompiler.php:204-208` (compiled-hash compare) | Free win, copy verbatim |

---

## C. CALLBACK SECURITY design space

Constraint: `callback_data` = **1–64 bytes** (Bot API; **[Nutgram]** `src/Telegram/Limits.php:46` `CALLBACK_DATA_LENGTH = 64`, docblock `src/Telegram/Types/Keyboard/InlineKeyboardButton.php:52-54`). **[Nutgram]** `InlineMenu` already truncates to this limit (`InlineMenu.php:105`) and dedups collisions by appending `@` (`:114-116`).

Injection vectors identified: (1) modified clients can press "buttons" with arbitrary `callback_data` that was never attached to any keyboard the bot sent — the server must not treat a known string as proof of UI provenance; (2) **replay** — old keyboards on old messages stay clickable forever; (3) cross-chat/cross-user relay of a valid payload; (4) Nutgram-style plain-string dispatch silently routes any matching string with zero provenance (`InlineMenu.php:146-151`).

| Format | Layout (bytes) | Verification | Notes |
|---|---|---|---|
| (a) Plain registry id | `kb1:save:42` | Lookup in key→action table only | Smallest; **no** tamper protection — fails the verbatim's "prevent injections" clause unless table itself scopes per user+message |
| (b) Opaque handle | `x8f2c1a` → server-side store holds `{keyboardId, key, args, chat, user, msgId}` | Handle must exist + context match | Server state per button (redis/PSR-16); unlimited args; revocation = delete handle (rotation story is trivial); store is the new attack surface |
| (c) HMAC-signed compact | `v1:<kid>:<keyIdx>:<arg>:<sig16>` — 16-byte truncated `hash_hmac('sha256', payload, appKey)` → 32 hex chars ≈ too big; **use 8–10 bytes base64url (~12 chars)** leaving ~35 for ids/args | `hash_equals` recompute — precedent `VerifyMiniAppInitData.php:84-87` | Stateless, replay-safe only if `msgId`+`chatId` enter the MAC input (bind at send time); truncation to ≤10 bytes is the price of 64B — acceptable for button-press integrity (not financial auth) |
| (d) Sodium MAC (XChaCha/Poly1305) | same layout, `sodium_crypto_auth` | `VaultCrypto.php` proves sodium fluency (teleclient `:67-84`) | Blocked until `ext-sodium` joins teleframe composer (Phase 2 module merge, unification `:73`); no advantage over HMAC here |
| What a "keyboard object with identity" needs | Deterministic id (stable across deploys: content-hash of definition, like `Compiler.php:94` xxh128 pattern) + registered key→action table (the uprate route entry) + MAC over `(keyboardId, keyId, boundContext)` + **rotation**: version byte in payload; on schema/app key bump, unsigned-keyboards reject with "menu expired" answer (`answerCallbackQuery` exists: `BotClient.php:640-652`) | | Zero-regex rule: matcher = exact map lookup + `sscanf`-style split, never Nutgram's `preg` `Handler.php:104-109` |

---

## D. STAGE STATE design space

Map of storage options to what teleframe will own (per unification spec):

| Store | Precedent | Fit | Issues |
|---|---|---|---|
| PSR-16 array (null-object default) | Unification `:51` ("cache (PSR-16, array)" per-module seam); **[Nutgram]** `ConversationCache` runs on PSR-16 (`ConversationCache.php:13-25`) | Default for single-process/dev; exact seam the spec already reserves | Lost between FPM requests (PHP-FPM cold-process note, `docs/scaling.md:85`) — real deployments must delegate |
| Redis via PSR-16 adapter | teleclient Bus already owns Laravel-redis (`src/Bus/LaravelRedisAdapter.php` + `RedisStreamSink`, teleclient AGENTS architecture map); moves into teleframe at Phase 2 (`:73`) | Production default: per-stage TTL, atomic `getSet` for stage transitions, matches Nutgram key shape `{PREFIX}_{botId}_{userId}_{chatId}_{threadId}` (`BotCache.php:39-42`) | Multi-server safe; needs stage-record schema: `{stageSet, currentStage, data[], msgIds[]}` as **plain array** (not serialized object — F4) |
| `tl_` postgres tables | teleclient generated mirror layer (635 migrations, teleclient AGENTS) | Only if stage data is audit-worthy/durable (orders, KYC) | Heavy for conversational TTL state; better: stage pointer in redis + **final submitted data written by the same Laravel route as any web form** (verbatim `:159-161`) |
| Nutgram-style object serialization | **[Nutgram]** `serialize($conversation)` (`ConversationCache.php:69`) | Anti-pattern for teleframe | Refactors break live conversations mid-flight; closures need SerializableClosure dep (`Conversation.php:7,95`) |

Per-stage vs final validation: each stage validates its slice (inline `Validator::make` on the stage's field) and on failure re-sends the **same stage template** with errors — the FormRequest's `failedValidation` redirect (`FormRequest.php:164-170`) is replaced in telegram-context by template emission; **final** submit must run the web form's own FormRequest unchanged (that's what makes it "the same route").

Response-flag mechanism options (how a controller detects telegram-context): (1) container-bound `TelegramContext` (fits unification D2 PSR-11 delegate `:20`); (2) request attribute — precedent `VerifyMiniAppInitData.php:41`; (3) route parameter/subdomain. The flag also flips the **response sink**: instead of HTTP response, the controller's returned template goes to the Bot API (`BotClient::sendMessage` `:112-118`) — note the webhook controller currently returns fixed JSON `TelegramWebhookController.php:48`, so the flag must be honored above the controller, in a response interceptor.

---

## E. FRICTION inventory + OPEN QUESTIONS

### Frictions (8)

| # | Friction | Evidence |
|---|---|---|
| F1 | **Zero-regex rule vs handler routing** — Nutgram's pattern matcher (`preg_*`) cannot be ported; keyboard/uprate matching must be exact-map + `sscanf` style | `teleframe/AGENTS.md` Hard rules; **[Nutgram]** `Handler.php:104-109`; teleframe's own zero-regex precedent `RpcErrorCatalog` rework (`docs/superpowers/plans/2026-08-28-zero-regex-hardening.md:396-411`) |
| F2 | **Sodium split-brain** — signing precedents live in teleclient (`VaultCrypto.php`), `ext-sodium` not required by teleframe; `ext-hash` HMAC is the only immediately available primitive | `teleframe/composer.json:13-22` vs `teleclient/composer.json:35`; `VerifyMiniAppInitData.php:84-87` |
| F3 | **64-byte budget vs signed payloads** — full HMAC-SHA256 hex (64 chars) alone exhausts `callback_data`; forces truncated-MAC or server-side handle design (§C) | `Limits.php:46`; **[Nutgram]** truncation hack `InlineMenu.php:105` |
| F4 | **Nutgram stage state = serialized object graph** — couples live state to class shape + needs closure serialization dep; teleframe mirror must persist declarative arrays | `Conversation.php:230-239`; `ConversationCache.php:69`; `Conversation.php:7` |
| F5 | **Dispatch ordering conflict** — Nutgram: conversation-first with handler escape hatch (`Nutgram.php:216-222`, `ResolveHandlers.php:186-196`); verbatim demands loop-prevention-via-registration decide first (`vision-verbatim.md:40-51`). The uprate router needs one defined precedence: registration no-op (echo of our own sends) → active stage → keyboard object → general handler | verbatim `:40-51`; unification Phase 3 `:74` |
| F6 | **Blade expiry is mtime-only** — template cache would survive schema-layer bumps; invalidation key must add `schemaLayer()` | `Compiler.php:105-134`; unification `:87-89` |
| F7 | **Two-tier validation seam** — FormRequest is redirect-shaped (`FormRequest.php:164-190`); stage machine needs template-shaped failures per stage, while final submit must reuse the identical FormRequest so web and telegram can't drift | `FormRequest.php:164-190`; verbatim `:153-161` |
| F8 | **Webhook response contract** — controller always returns `{'ok':true}` 200 (`TelegramWebhookController.php:48`); a flagged telegram-context response (template → sendMessage) needs a response interceptor above HTTP semantics | `TelegramWebhookController.php:20-49` |

### Open questions for owner (8 total)

| # | Layer | Question | Options |
|---|---|---|---|
| Q1 | Templates | Template syntax? | (a) Plain PHP returning `{text, entities}` via `EntityParser` (recommended — zero new parser, zero-regex safe) / (b) Blade-like `@tg` directive layer / (c) declarative JSON matrix+places |
| Q2 | Templates | Cache the compiled entity **plan** (precomputed offsets) or the PHP closure? | (a) Entity plan for text messages, closure fallback for media albums / (b) closure only (simpler, slower) |
| Q3 | Keyboards | `callback_data` format? | (a) HMAC-signed compact w/ ≤10-byte truncated MAC + version byte (stateless) / (b) opaque server-side handle (stateful, revocable) / (c) plain registry ids scoped by user+msg (no crypto) |
| Q4 | Keyboards | Keyboard identity lifecycle: stable content-hash id across deploys, or per-deploy id (old menus die on deploy)? | (a) Content-hash (menus survive deploys) / (b) per-deploy (free rotation, forces re-issue) |
| Q5 | Stage | Stage-state home? | (a) PSR-16 array default + redis adapter from teleclient Bus (recommended, matches unification `:51`) / (b) `tl_stage_sessions` postgres table (durable/auditable) / (c) hybrid: pointer in cache, submitted data via the same web route |
| Q6 | Stage | Telegram-context flag mechanism? | (a) Container-bound `TelegramContext` object (unification D2) / (b) request attribute (Mini App precedent `:41`) / (c) route parameter |
| Q7 | Bot map | Third-party bot capability discovery? | (a) `getMyCommands` probe at registration (`BotClient.php:674-677`) + manual manifest for the rest (recommended) / (b) pure manual manifest / (c) convention-over-config (deep-link schema) |
| Q8 | Stage/Bot map | Does the final stage submit hit the same Laravel route via in-process `Request::create` sub-dispatch (no HTTP round-trip) or a real internal HTTP call? | (a) In-process sub-request (fast; flag carried in container) / (b) real HTTP (full middleware parity; needs loop-prevention care per verbatim `:40-51`) |

**Bottom line:** every layer already has a hard anchor in inspected code — template compilation targets `EntityParser` + Blade's compiler/cache mechanics (vendor, teleframe repo); keyboard routing has Nutgram's `InlineMenu`/`Conversation` as labeled precedents but must be rebuilt zero-regex with real callback identity; the stage machine maps onto the Phase-3 handler substrate + PSR-16 seam already reserved in the unification spec; the bot map is `MethodRegistry`/`TeleframeClient::dispatch`/`BotClient::call` re-parameterized by foreign bot tokens, with the webhook controller as the exposure precedent. Nothing in teleclient docs pre-empts these layers — the verbatim vision doc is the sole upstream source.
