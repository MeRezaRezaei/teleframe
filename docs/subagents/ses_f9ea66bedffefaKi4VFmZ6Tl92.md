# Subagent report `ses_f9ea66bedffefaKi4VFmZ6Tl92`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f9ebac07cffe90lNOsplBNWBg5`
- title: Explore teleproto codebase structure (@explore subagent)
- started: 2026-09-02T09:00:55Z
- messages: 10
- tokens in/out/reasoning: 153112/6341/0

---

I now have a complete and thorough understanding of the codebase. Let me compile my findings into a comprehensive report.

# Teleproto Codebase Exploration Report

## 1. Overall Directory Structure (Top 3 Levels)

```
/home/me/Documents/projects/teleproto/              (Laravel package, PHP 8, MITP MTProto 2.0 + Bot API)
├── AGENTS.md                    # Architecture map + hard rules + gates
├── bin/                         # PHP CLI generators (dev scripts, exempt from zero-regex)
│   ├── generate-method-schema.php      # mtproto JSON artifact
│   ├── generate-botapi-schema.php      # bot-http JSON artifact
│   ├── generate-method-builders.php    # regenerates src/Methods/Generated/*
│   ├── generate-rpc-catalog.php        # RpcErrorCatalog.php
│   ├── generate-skill-files.php        # skills/telegram-methods/*.md
│   ├── generate-userscope-schema.php   # UserScopeSchema.php
│   ├── teleproto / test-e2e.php / live-walkthrough.php
├── config/
│   ├── curated-methods.json     # THE dial: which methods get fluent builders
│   └── teleproto.php            # package config (defaults, live_mode)
├── schema/                      # Committed generated artifacts (NEVER hand-edit)
│   ├── methods-mtproto.json     # 812 methods, layer 229
│   ├── methods-botapi.json      # 185 methods
│   └── sources/                 # api.tl, mtproto.tl, api_full.tl, mtproto_full.tl, errors.json, botapi-spec.json, extracted.json
├── src/
│   ├── Schema/                  # KNOWS what methods exist
│   │   ├── MethodRegistry.php   # static registry over the two artifacts
│   │   ├── TelegramMethod.php   # readonly value object (no behavior)
│   │   └── SchemaDiffer.php     # pure diff logic (no I/O)
│   ├── Methods/                 # BUILDS method requests
│   │   ├── Methods.php          # fluent entry point (static groups)
│   │   └── Generated/           # @generated builders (Auth, Account, Bots, Contacts, Help, Messages, Users)
│   ├── MTProto/                 # raw wire engine
│   │   ├── Client.php           # stateless RPC facade (offline stub / live)
│   │   ├── SessionData.php
│   │   ├── Connection/PlainConnection.php, EncryptedConnection.php
│   │   ├── Crypto/  (AuthKeyFactory, PacketCodec, AesIge, PqFactorizer, PasswordCalculator, TL...)
│   │   ├── TL/     (TLRegistry, TLEncoder, TLDecoder, TLSerializer, ParsedSignature, TLSignatureParser, Schema/UserScopeSchema)
│   │   └── Transport/ (StreamSocket, FrameCodec)
│   ├── Services/                # higher-level scopes + entry point
│   │   ├── TeleprotoClient.php  # the Laravel manager (user/bot/botMtproto/fromSession/dispatch/callMany)
│   │   ├── UserAccountScope.php, BotAccountScope.php, BotClient.php
│   │   ├── TeleprotoAuthService.php, UpdatePollerService.php, EventDispatcherSink.php
│   ├── Exceptions/ (TelegramException, DcMigrationException, Rpc/*)
│   ├── Http/ (TelegramWebhookController, Middleware/VerifyMiniAppInitData)
│   ├── Types/ (InputPeer, InputUser, InputChannel, InputFile, InputMedia, InlineKeyboard, ReplyKeyboard, InputContact)
│   ├── Entities/EntityParser.php, Media/StorageMedia.php, Passport/PassportDecryptor.php
│   ├── Events/ (TelegramUpdateReceived, TelegramGapDetected, TelegramResynced)
│   ├── Contracts/UpdateSinkInterface.php
│   ├── Facades/ (Teleproto, TP), Support/ (EnvFile, TerminalQr)
│   └── TeleprotoServiceProvider.php
├── docs/superpowers/
│   ├── specs/ 2026-08-27-core-design, 2026-08-28-wire-path, 2026-08-28-hardening-method-layer
│   └── plans/ batching, wire-path, zero-regex, method-layer-schema-pipeline
├── tests/, skills/telegram-methods/, examples/, vendor/
```

---

## 2. The three specs (docs/superpowers/specs/)

Three dated specs describe the layered design intent:

- **`2026-08-27-teleproto-core-design.md`** — Boundaries: engine is wire-level only; NO DTOs, NO Eloquent, NO handler routing (delegated to higher packages). All endpoints return raw `array<string, mixed>`. `src/Types/` produce exact array shapes.

- **`2026-08-28-mtproto-wire-path-design.md`** — The wire: intermediate framing (`0xee`), CRC32 constructor IDs computed at runtime in `TLRegistry`, RSA key at `src/MTProto/resources/`, offline stub vs live (`live=true`), first RPC wrapped in `invokeWithLayer(LAYER=227, ...)`. Out of scope: handler DSLs, DTOs, Redis/Postgres sinks.

- **`2026-08-28-hardening-method-layer-design.md`** — The method-object layer. Key decisions:
  - **Zero regex in `src/`** (`preg_*` banned, enforced by phpstan disallowed-calls).
  - **Full schema = derived data; curated builders = API.** "Coverage is a dial, not a door."
  - `TelegramMethod` readonly VO + `MethodRegistry::get/has/apiOf` — **knowledge, no behavior**.
  - Builders **generated** from `config/curated-methods.json` into `src/Methods/Generated/` + `Methods::` static entry; `toRequest(): array` at the boundary.
  - **Invoker stays separated**: existing `EncryptedConnection`/`BotClient`; thin `TeleprotoClient::dispatch(array $request)` picks invoker by catalog api kind.
  - "Three consumers, one source of truth": runtime (dispatch), docs, AI skills.

---

## 3. MethodRegistry / TelegramMethod (KNOWING what methods exist)

```php
// src/Schema/MethodRegistry.php — static, idempotent, lazy-loads both artifacts
final class MethodRegistry {
    private static ?array $methods = null; // array<string, TelegramMethod>
    public static function load(): void;   // reads schema/methods-{mtproto,botapi}.json
    public static function get(string $name): TelegramMethod;      // throws if unknown
    public static function has(string $name): bool;
    public static function apiOf(string $name): string;            // 'mtproto'|'bot-http'
}
```

`load()` iterates both artifacts and injects an `api` key (`'mtproto'` / `'bot-http'`) into each raw entry, then calls `TelegramMethod::fromArtifact()`. **Note:** the registry is `static` — no DI, no injection, no persistence. The registry is keyed purely by **method name**; the `api` kind lives in the registry.

```php
// src/Schema/TelegramMethod.php — immutable readonly value object
final readonly class TelegramMethod {
    public function __construct(
        public string $name, public string $api,
        public string $id,            // crc id like '0xc4f9186b' (mtproto only)
        public array  $params,        // list<{name,type,flag_word,bit,required,description}>
        public string $returnType, public string $docs, public string $description,
        public array  $errors, public array $required, public array $returns,
    ) {}
    public static function fromArtifact(string $name, array $raw): self;
    public function paramNames(): array;
}
```

Artifacts:
- `schema/methods-mtproto.json` — envelope `{_generated, api:"mtproto", layer:229, layers:{schema:229,errors:227}, source, methods{name:{id,params[{name,type,flag_word,bit,description}],return,docs,errors}}}` — **812 methods**.
- `schema/methods-botapi.json` — envelope `{_generated, api:"bot-http", source, methods{name:{docs,description,params[{name,type,required,description}],required[],returns[],errors[]}}}` — **185 methods**.

**Critical layer detail (from AGENTS.md):** `EncryptedConnection::LAYER` and `RpcErrorCatalog::LAYER` are **227**, while the packaged `schema/methods-mtproto.json` is **229**. They intentionally differ; do not "fix" one to match without running the full schema-update pipeline + live gate.

`SchemaDiffer` is pure I/O-free diff logic used by the `teleproto:schema-audit`/`schema-update` commands (added/removed/changed methods + layer bump).

---

## 4. The Generated builders + Methods entry (BUILDING requests)

Each curated method gets a fluent builder class in `src/Methods/Generated/<Group>.php`. Pattern (e.g. `MessagesSendMessageBuilder`):

```php
final class MessagesSendMessageBuilder {
    private array $p = [];                       // parameter bag (snake_case keys)
    public function peer(mixed $peer): self { $this->p['peer'] = $peer; return $this; }
    // ... one method per param, camelCase → snake_case key ...
    public function toRequest(): array {         // validates required params
        $missing = [];
        foreach (['peer','message','random_id'] as $required) {
            if (! array_key_exists($required, $this->p)) $missing[] = $required;
        }
        if ($missing !== []) throw new \InvalidArgumentException('messages.sendMessage: missing ...');
        return array_merge(['_' => 'messages.sendMessage'], $this->p);  // ← THE boundary: plain array
    }
}
```

Group class (`Messages`, `Bots`, ...) exposes one method per curated entry returning the builder. `Methods` is the static entry point:

```php
// src/Methods/Methods.php
Methods::messages()->sendMessage()->peer([...])->randomId(1)->toRequest();       // → ['_'=>'messages.sendMessage', ...]
Methods::bots()->sendMessage()->chatId('@ch')->text('hi')->toRequest();          // → ['_'=>'sendMessage', ...]
// __callStatic resolves groups generically by class name; unknown groups throw
```

The **produced request is a plain array** whose `_` key names the method. The builder does **not** itself know how to execute — it stops at `toRequest()`.

---

## 5. The dispatch / execution layer (EXECUTING + routing by method-kind)

```php
// src/Services/TeleprotoClient.php
public function dispatch(array $request): array {
    $name = (string)($request['_'] ?? '');
    $api  = MethodRegistry::apiOf($name);   // ← couples METHOD-KNOWLEDGE to EXECUTION
    unset($request['_']);
    return $api === 'mtproto' ? $this->user()->call($name, $request)
                              : $this->bot()->call($name, $request);
}
```

**This `dispatch()` is the single coupling point between "knowing what methods exist" and "executing them."** It consults `MethodRegistry` (schema layer) purely to pick the transport, then hands the raw params to either:
- `UserAccountScope::call($name, $params)` → `MTProto\Client::call()` (wire), or
- `BotClient::call($name, $params)` → HTTP Bot API.

The invokers themselves (`EncryptedConnection`, `BotClient`) know **nothing** about the schema catalog — they execute whatever name/params array they're given. The schema only informs routing.

`TeleprotoClient` also exposes factory methods: `user()`, `forAccount()`, `fromSession()`, `bot()`, `botMtproto()` returning `UserAccountScope` / `BotClient` / `BotAccountScope`; plus `callMany()` for batched MTProto.

**Invoker internals:**
- `MTProto\Client::call()` — offline stub when `live=false` (returns `['_'=>'rpc_result','method'=>...,...]`); live path pre-validates via `TLEncoder::encodeObject`, lazily opens/keeps an `EncryptedConnection`, sends keepalive ping if idle > 45 s.
- `EncryptedConnection::call()`/`callBatch()` — wraps first query in `invokeWithLayer(LAYER=227, initConnection(...))`, demuxes rpc_results strictly by `req_msg_id`, handles `bad_server_salt` resend, `gzip_packed`, `rpc_error` → `RpcExceptionResolver`.
- `BotClient::call()` — HTTP POST to `https://api.telegram.org/bot<token>/<method>` via Laravel Http with retries/proxy.

---

## 6. The update handling loop (HANDLING)

Lives in **`src/Services/UpdatePollerService.php`** (the "handling loop"), decoupled from the method/schema layers:

- **`pollBot(BotClient $bot, ...)`** — HTTP long-poll loop over `getUpdates`, advancing `offset`.
- **`pollUser(UserAccountScope $user, ...)`** — MTProto loop implementing the `updates.getDifference` **state machine** (state/intermediate_state adoption, differenceSlice continuation, differenceTooLong pts reset, gap/resync). It calls `$user->call('updates.getDifference', [...])` — note this is a **raw string method call**, not a curated builder (getDifference isn't in curated-methods.json).
- Updates flow into a pluggable `UpdateSinkInterface` (default `EventDispatcherSink`) which dispatches the Laravel `TelegramUpdateReceived` event; also optional inline `onUpdate` closure and a `filter()` predicate.
- Backoff logic in `secondsToWait()` (FloodWait / 429 handling).

`EventDispatcherSink::handle()` is **transport-enrichment** only — it derives whether the source is an MTProto user (numeric account id) vs Bot API (`id:token`) to tag the dispatched event. It does not consult the schema registry.

The **update handling loop is therefore fully separate** from the method-knowledge/execution machinery: it only needs a scope object (`UserAccountScope`/`BotClient`) capable of `call()`, plus a sink.

---

## 7. layer dependency / coupling map

```
[Schema] MethodRegistry / TelegramMethod   ← KNOWS WHAT METHODS EXIST (name → api kind, params, id)
    ▲
    │ apiOf()  (only consumer)
[Services] TeleprotoClient::dispatch()     ← SINGLE COUPLING POINT: schema knowledge → transport selection
    │
    ├──► UserAccountScope::call() ──► MTProto\Client::call()
    │                                   ├──► TLRegistry/TLEncoder (wire constructor IDs/encode)
    │                                   └──► EncryptedConnection::call()/callBatch() (Layer 227)
    └──► BotClient::call() ──► HTTP Bot API

[Methods] Methods:: + Generated\* builders  ──► toRequest(): array   (BUILD requests; NO execution)
    ▲  produces the array that dispatch() consumes
[Services] UpdatePollerService / EventDispatcherSink ──► update events   (HANDLING loop; separate)
```

**Key imports / class references:**
- `MethodRegistry` (Schema) is referenced ONLY by `TeleprotoClient::dispatch()`. Nothing in the wire/TL layer touches it.
- `Methods`/`Generated` builders are **not referenced by any execution code** — they're a consumer-facing convenience that outputs arrays for `dispatch()`. (`TeleprotoClient::dispatch` accepts the same array shape.)
- `TLRegistry` (in `MTProto/TL/`) is a **separate, runtime CRC32 registry** (`name ↔ id`) built from curated `SCHEMA` lines + `UserScopeSchema` + a gap-fill from `schema/sources/*_full.tl`. This is the *wire's* notion of "what methods exist" — **distinct from** `Schema\MethodRegistry` (the *catalog's* notion). They are two parallel registries that never meet.
- `UpdatePollerService` depends only on `UserAccountScope`/`BotClient` + `UpdateSinkInterface` + `Events`; it does not import `Schema` or `Methods`.

---

## 8. Where the coupling lives (your specific question)

There are **three distinct "method" concerns** currently interleaved at exactly one seam:

1. **Knowing what methods exist** — two parallel registries:
   - `Schema\MethodRegistry` (catalog: 812 mtproto + 185 botapi, layer 229) — drives **dispatch routing**.
   - `MTProto\TL\TLRegistry` (wire: runtime CRC32 ids, Layer 227) — drives **sending/decoding**.
   
   **Coupling risk:** the same method name is looked up in *both* registries in two different layers (Schema for `apiOf()`, TL for encoding inside `Client::call`), and they encode **different layer versions** (229 vs 227). `dispatch()` routes solely on `apiOf()`, then the wire uses `TLEncoder`/`TLRegistry` independently.

2. **Executing them** — `EncryptedConnection`/`BotClient`, transport-agnostic about the catalog.

3. **Update handling** — `UpdatePollerService`/`EventDispatcherSink`, entirely separate.

The **concrete coupling** is `TeleprotoClient::dispatch()`: it is the only place where *method knowledge* (the Schema registry's `api` kind) is used to pick an *executor*. Everything above that line (builders → array) and below it (scopes → wire) are cleanly decoupled by the `array<string,mixed>` boundary (the `_` key).

**Notable observations / looseness:**
- `dispatch()` assumes the built request carries `_` = method name and that the catalog knows it. Hand-written `UserAccountScope::call('messages.sendMessage', ...)` calls (abundant in `UserAccountScope.php`) bypass `dispatch()` and the Schema registry entirely — they go straight to the wire with a *string literal* method name (validated only by `TLRegistry`/`TLEncoder` at encode time, not by the catalog). So there are **two execution paths**: the catalog-driven `dispatch()` and the direct, uncatalogued `$scope->call($string, ...)`.
- `UserAccountScope` itself holds a large body of hardcoded typed helpers (`sendMessage`, `sendMedia`, `getHistory`, ...) that duplicate — at hand-written PHP level — what the generated builders express, and these also aren't driven by the registry.
- The entire schema catalog is `static`/global, so it's not injectable — relevant if you want the "execution" layer to consume knowledge without importing a static.

**Bottom line:** "knowing what methods exist" (schema catalog), "building request arrays" (generated builders), "executing" (wire/HTTP), and "update handling" (poller) are each cleanly separated and connected only through **plain arrays** — with one explicit seam (`dispatch()` ↔ `ModuleRegistry.apiOf()`) and one latent duplicated registry (TLRegistry at a different layer version).
