You are an L4 read-only bug-hunt child in the Teleframe repo at /home/me/Documents/projects/teleframe (git branch `main`, working tree DIRTY, ~25 other agent lanes editing concurrently).

## ABSOLUTE RULES (violating any fails the task)
- NEVER edit, create, write, append, stage, commit, revert, stash, or checkout ANY file. Not even a scratch file. Read-only means read-only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- Every command MUST be bounded: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit 124 is a NAMED FAILURE to report, not retry silently.
- You MAY run read-only PHP one-liners (`timeout -k 5 30 php -r '...'`) that only READ files and print.
- Do NOT run `bin/regenerate` or any `bin/generate-*.php` in write mode.

## YOUR NARROW SLICE: Bot API vs MTProto ID-space overlap

Established ground truth (trust it):
- Wire layer is MTProto layer 227 (`src/Core/MTProto/Connection/EncryptedConnection.php:38`).
- Schema CATALOGUE is layer 229. That 227-vs-229 gap is DOCUMENTED AND INTENTIONAL — NEVER report it as a defect.
- `src/Schema/schema/methods-mtproto.json` and `src/Schema/schema/methods-botapi.json` BOTH carry numeric ids. Per https://core.telegram.org/api/bots/ids these are DIFFERENT id spaces and MUST NOT be compared or joined.

### Hunt specifically for
1. Does any code MERGE, CROSS-REFERENCE, JOIN, or SHARE an id map between the two registries? Look at `src/Core/Schema/MethodRegistry.php` (loads both JSONs), `SchemaDiffer` (`src/Core/Schema/SchemaDiffer.php`), `src/Schema/Generator/SchemaRegenerator.php`, and anything else that reads `methods-botapi.json` or `methods-mtproto.json`.
2. Could a Bot API method id be resolved through the MTProto dispatch path, or an MTProto id through the Bot API path? Trace both entry points (`src/Bot/Methods/`, `src/Core/Methods/`) and prove or disprove cross-resolution.
3. Do the two id spaces actually COLLIDE numerically? Quantify it: read both JSON files read-only and compute the size of the intersection of numeric ids, and list a few colliding ids with their two different names. This is the evidence that makes the finding concrete — an intersection of size 0 would RULES OUT the "silent cross-wiring" theory for the shared-map case while a large intersection makes it live.
4. Is there a single shared lookup table keyed by bare number or by bare method name where a collision could silently pick the wrong one? Check key normalisation.

## METHOD — mandatory
- Quote code with exact `file:line`.
- REFUTE each suspicion before reporting. Put refuted ones in RULES OUT. Do NOT pad findings with speculation.
- Distinguish CONFIRMED (you computed/ran it) from SUSPECTED (reasoned statically).
- Use read-only `php -r` to decode the JSON and compute the intersection — that is cheap and makes the finding CONFIRMED rather than guessed. Use `json_decode(file_get_contents(...), true)`. First INSPECT the JSON shape (print the top-level keys and one sample record) before assuming the structure.

## RETURN FORMAT (exact structure)
1. `GROUND TRUTH` — the two id spaces, their file paths, and the JSON record shape, with file:line.
2. `FINDINGS` — numbered; each with severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, the defect, the concrete trigger, confidence, and the refutation check you ran.
3. `RULES OUT` — suspicions investigated and REFUTED, with the evidence.

Be rigorous and concise.

I'll start by inspecting the JSON shapes and the registry code.

## 1. GROUND TRUTH

**The two id spaces and their files**

| | MTProto | Bot API |
|---|---|---|
| File | `src/Schema/schema/methods-mtproto.json` | `src/Schema/schema/methods-botapi.json` |
| `api` key | `"mtproto"` | `"bot-http"` |
| Methods | 823 | 185 |
| Numeric ids | **823 / 823 records carry `"id"`** (`"0xf3ed4c73"` hex) | **0 / 185 records carry `"id"`** |
| Name style | `namespace.method` lowerCamel (`messages.sendMessage`), 21 bare names (`ping`, `initConnection`, …) | single camelCase token (`sendMessage`, `getMe`) |

**JSON record shape** — top-level envelope keys:

- mtproto: `_generated, api, layer, layers, source, wire, methods` (`layer:229`, `layers:{schema:229,errors:227}`)
- botapi: `_generated, api, layer, source, methods` (`layer:229`)

`methods` is an object keyed by method name. Sample mtproto record (`methods-mtproto.json`, `account.acceptAuthorization`):
`{"id":"0xf3ed4c73","params":[{name,type,flag_word,bit,description}],"return":"Bool","docs":…,"errors":[…],"description":…,"wire":{callable,blocked_by,reason,envelope,envelope_reason,client_built}}`

Sample botapi record (`methods-botapi.json`, `addStickerToSet`):
`{"docs":…,"description":…,"params":[{name,type,required,description}],"required":[…],"returns":[…],"errors":[]}` — **no `id`, no `return`, no `wire`**.

`TelegramMethod::fromArtifact` (`src/Core/Schema/TelegramMethod.php:53-92`) is the one shape adapter both records flow through; it defaults `id` to `''` when absent (line 83), so a bot entry materialises with `id === ''`, not a fabricated number.

**Key consumers of both files:** `src/Core/Schema/MethodRegistry.php:67`, `src/Schema/Generator/{Request,Event,Validator}Generator.php` (curated-name union only, `:125/:181/:182`), `src/Laravel/Console/SchemaAuditCommand.php:51-54,369`, `bin/generate-botapi-schema.php`, `bin/generate-method-schema.php:80` (the only place an `id` is *written*).

---

## 2. FINDINGS

### F1 — `MethodRegistry` flattens both id spaces into ONE name-keyed map with an unconditional overwrite and no collision guard
**Severity: MEDIUM** (latent; not currently triggerable)
**Location:** `src/Core/Schema/MethodRegistry.php:67-85`

```php
67: foreach (['mtproto' => 'methods-mtproto.json', 'bot-http' => 'methods-botapi.json'] as $api => $file) {
80:     foreach ($envelope['methods'] as $name => $raw) {
82:         $entry['api'] = $api;
83:         $methods[(string) $name] = TelegramMethod::fromArtifact((string) $name, $entry);
```

This is the only place the two id spaces are MERGED, and it merges them into a single `array<string, TelegramMethod>` keyed by **bare name**, with no `api` prefix on the key and no `isset()` guard on line 83. Bot API is loaded second, so on any name collision the **bot-http entry silently wins** and the mtproto entry vanishes from the registry.

**Concrete trigger:** Telegram ships a Bot API method whose name equals an existing MTProto function name — the 21 bare undotted mtproto names (`ping`, `initConnection`, `invokeWithLayer`, `destroy_session`, …) are the realistic exposure, since only those can ever match a bot token's camelCase name. After that, `apiOf('ping')` (`MethodRegistry.php:205`) returns `'bot-http'`, so `TeleframeClient::dispatch()` (`src/Laravel/Services/TeleframeClient.php:63,67-69`) routes a *user-account MTProto call* to the Bot API HTTP client, and `AppRuntime::assertCatalogModeMatches` (`src/Teleframe/App/AppRuntime.php:366,373-378`) would reject a user-mode app that legitimately calls it.

**Confidence: CONFIRMED that the overwrite is unguarded** (executed the exact loop body against a synthetic colliding name — winner api was `bot-http`). **CONFIRMED that it is currently unreachable** (see F2 evidence).

**Refutation check I ran:** grepped `MethodRegistry.php` and `tests/Core/Schema/MethodRegistryTest.php` for `overwrite|collide|disjoint` — **zero hits**. There is no guard and no test pinning name-disjointness, so nothing would fail loudly if this became live.

### F2 — Numeric id intersection is EMPTY, and it is empty by construction, not by luck
**Severity: informational (this is the refutation, recorded as a finding because it is the load-bearing evidence)**
**Location:** computed read-only from both JSONs.

```
mtproto records with id: 823, without: 0
botapi records with id:   0, without: 185
distinct mtproto ids: 823   duplicate ids WITHIN mtproto: 0
NUMERIC ID INTERSECTION (mtproto ∩ botapi) = 0
```

Root cause is upstream: `src/Schema/schema/sources/botapi-spec.json` (`PaulSonOfLars/telegram-bot-api-spec`) carries **`id` in 0 of 185 raw method records** (verified by decoding the raw spec, not just the generated artifact), and `bin/generate-botapi-schema.php:34-41` therefore emits no `id` key at all. So the Bot API id space from https://core.telegram.org/api/bots/ids **never enters this repository**. Any "silent cross-wiring by numeric id" theory is dead on arrival — there is no bot id to collide with.

**A numeric id collision is not merely absent, it is uncomputable here.** I cannot quantify what it *would* be if the spec carried ids, and I am not going to guess.

### F3 — `MessagePlanValidator` resolves a method name through the merged registry and applies MTProto grammar to a Bot API method
**Severity: MEDIUM**
**Location:** `src/Teleframe/Message/MessagePlanValidator.php:50-57, 214-223`

```php
50: public static function assertPlanValid(array $plan, string $methodName = 'messages.sendMessage'): array
52:     $method = MethodRegistry::get($methodName);
55:     'text'        => self::param($method->params, 'message'),
57:     'reply_markup' => self::param($method->params, 'reply_markup'),
```

There is **no `$method->api` check anywhere in this class.** It reads whichever entry the shared name map returns and then applies the MTProto plan grammar unconditionally — including `assertEntity` (line 126), which hard-requires `str_starts_with($type, 'messageEntity')`, an MTProto constructor namespace.

**Concrete trigger, executed:**
```
assertPlanValid(['text'=>'hi','entities'=>[['type'=>'bold','offset'=>0,'length'=>2]]], 'sendMessage')
  => THROW: Entity in plan [sendMessage] must declare a `_` key naming a messageEntity* constructor.

assertPlanValid(['text'=>'hi','entities'=>[['_'=>'messageEntityBold','offset'=>0,'length'=>2]]], 'sendMessage')
  => OK {"text":"hi","entities":[{"_":"messageEntityBold","offset":0,"length":2}]}
```
So passing the **bot-http** name `sendMessage` accepts a plan in MTProto constructor form and rejects the *actual* Bot API `MessageEntity` shape. And the mapping is wrong for that space independently: `self::param($botParams,'message')` returns **null** (verified: `botapi params named message: 0` across all 185 methods — the Bot API param is `text`), so `$allowed['text']` is `null` and **no type check is performed at all** for that key.

**Confidence: CONFIRMED** (executed against the real registry). **Reachability: SUSPECTED, not confirmed** — every in-repo caller uses the default (`src/Teleframe/Notify/NotificationSender.php:141`, `src/Teleframe/Message/MessageCompiler.php:80,93,121` all call `assertPlanValid($plan)`; grep for `assertPlanValid(<arg>,` found **zero** call sites passing a method name). A host calling `assertPlanValid($plan, 'sendMessage')` directly would hit it.

### F4 — `describe()` reports `crc32 => 0` for bot-http names
**Severity: LOW (documented, deliberate, but the value is a live trap)**
**Location:** `src/Core/Methods/Methods.php:219-228`

```php
219: $signature = '';
220: $crc32 = 0;
221: if ($entry->api === 'mtproto') {
224:     $crc32 = TLRegistry::id($method);
```
Verified: `describe('sendMessage')` returns `{"api":"bot-http","crc32":0,"source":""}`. The docblock at lines 157-160 states this is deliberate. It is correct behaviour, but `0` is a *valid-looking* constructor id rather than a null sentinel, so any host that feeds `crc32` into a hand-rolled encoder puts a fabricated id on the wire instead of failing. No in-repo consumer does this (grep: `Methods::describe` has zero call sites outside its own file). Flagging as LOW, not a defect.

---

## 3. RULES OUT

**R1 — "A Bot API method id could be resolved through the MTProto dispatch path."** REFUTED, executed.
Reflected into `Client::assertEncodable` (`src/Core/MTProto/Client.php:244`) and drove the real gate:
```
sendMessage   => REFUSED: MTProto: method 'sendMessage' is not encodable — no TL schema signature…
getMe         => REFUSED
setWebhook    => REFUSED
messages.sendMessage => ALLOWED
```
`TLRegistry::signatureOf('sendMessage')` throws `TLRegistry: unknown constructor 'sendMessage'` (TLRegistry is built solely from `sources/api_full.tl`, the MTProto mirror — `TLRegistry.php:480` reads **only** `methods-mtproto.json`). The two dispatch entry points cannot cross-resolve.

**R2 — "An MTProto id could be resolved through the Bot API path."** REFUTED. `src/Bot/Services/BotClient.php:43-49` builds `https://api.telegram.org/bot{token}/{method}` and posts. Verified by grep: `BotClient.php` contains **no** reference to `MethodRegistry` or `TLRegistry`, and Bot API ids are never in the repo (F2). There is no lookup table on that path to cross-wire.

**R3 — "The shared name-keyed map can currently be silently cross-wired."** REFUTED for the present catalogue; the *hazard* is retained as F1. Measured over both live artifacts:
```
name intersection : 0  (823 ∩ 185)
normalised (lowercase, strip _ - space): 0
pascal-form intersection (Naming::pascal): 0
bare-mtproto-name vs bot name, case-insensitive: 0
```
Structural reason it cannot drift open: **all 185 bot names start with `A-Z`; zero of 823 mtproto names do.** Second guard: `Methods::__callStatic` (`src/Core/Methods/Methods.php:263`) resolves a group by `ucfirst($name)` against the six `Core\Methods\Generated` group classes — checked all 185 bot names against `{Account,Auth,Contacts,Help,Messages,Users}`: **0 hits**, so `Methods::getMe()` cannot fall through into an MTProto group.

**R4 — "`SchemaDiffer` / `SchemaAuditCommand` cross-compare the two id spaces."** REFUTED. `SchemaDiffer::diff(array $old, array $new)` (`src/Core/Schema/SchemaDiffer.php:23-54`) is a pure per-envelope `array_diff_key`/`array_intersect_key` over one `methods` map; it never sees both. Callers always pass like-for-like pairs: `SchemaAuditCommand.php:68-69` and `SchemaUpdateCommand.php:136-139` all wire `$oldMtproto→$newMtproto` and `$oldBotapi→$newBotapi`. It keys on **name**, not id, so no id comparison happens at all.

**R5 — "`TLRegistry` joins a bot id into the wire id map."** REFUTED. `TLRegistry::catalogueIds()` (`TLRegistry.php:471-500`) reads exactly one file, `methods-mtproto.json` (line 480), and only entries where `isset($entry['id'])`. `mirrorIdDivergences()` (line 429) compares mirror `.tl` against that mtproto-only map. Bot API is structurally absent.

**R6 — "The generators merge curated entries across the two spaces into one collision-prone map."** REFUTED as a *defect*. `RequestGenerator.php:125`, `EventGenerator.php:181`, `ValidatorGenerator.php:182` each union `['mtproto','bot-http']` curated names into one `$set` — but that set is a **membership filter only** (used at `RequestGenerator.php:101` `isset($this->curatedMethods()[$declaration->name])` against MTProto `.tl` declarations), never a lookup that returns an entry, so no wrong-api selection is possible. Curated-name intersection measured: **0** (20 mtproto, 10 bot-http). `bin/generate-method-builders.php:253-256` additionally *asserts* `$method->api === $api` and errors out on mismatch.

**R7 — "The 227-wire vs 229-catalogue gap is a defect."** Out of scope by instruction; not investigated, not reported.
