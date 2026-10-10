# Subagent report `ses_f2cd883f2ffefg0hquX4RK248f`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2cd924a9ffek4L8MLf8ku4P2a`
- title: Survey mirror + handler substrate (@explore subagent)
- started: 2026-09-24T11:22:55Z
- messages: 42
- tokens in/out/reasoning: 233737/20733/82

---

# Teleframe generated-artifact + runtime-substrate inventory

All paths under `/home/me/Documents/projects/teleframe/`. Read-only survey; nothing modified.

---

## 1. `src/Teleframe/Mirror/` — mirror models

**Location:** `src/Teleframe/Mirror/Models/` (the whole `Mirror/` tree is a flat `Models/` dir). **218 files**, 9,951 lines total.

Breakdown:
- **217 `Tf*` models** + 1 helper base `MirrorChildModel.php`
- **Hand-written — zero `@generated`/`GENERATED` markers** anywhere in the dir (grep 0 hits)
- Inheritance split (all `final class`):
  - `extends TfMirrorModel` — **34** root/parent tables (e.g. `TfUser` 204 lines, `TfChannel` 204, `TfUpdate` 154, `TfMessage` 119)
  - `extends TfChildModel` directly — **143** NF5 child fact/vector tables (11–44 lines each, e.g. `TfChatsAdminRights` 84)
  - `extends MirrorChildModel` — **41** update-domain children (`TfUpdatePts`, `TfUpdateAction`, `TfChannelUpdate*`, …)

**Base classes** (`src/Schema/Eloquent/`, all hand-written):
- `TfMirrorModel.php` (20 ln): abstract, `Model`; `$incrementing=false`, `keyType='int'`, `primaryKey='id'`, `timestamps=false` — composite natural key (account_id + TL id), Eloquent gets scalar stand-in.
- `TfChildModel.php` (16 ln): extends TfMirrorModel; `primaryKey='parent_id'`.
- `MirrorChildModel.php` (22 ln, in Mirror/Models/): extends TfChildModel; `primaryKey='account_id'`.
- `AccountScoped.php` (64 ln): bootable trait, `AccountScope` global scope + `forAccount`/`acrossAccounts` builders. Used by **182** models; the ~36 `MirrorChildModel` descendants deliberately do **not** (they're only reached through parents' composite-key builders).
- `TlAnchorModel.php` (43 ln): the *other* domain surface (generated Tl models) — `tl_data` array cast, `constructor_id` accessor.

**Declarations:** `$guarded = []` on 177, `$fillable` on 40, `$casts` on **217** (int/bool mostly). Relations are real Eloquent `hasOne/hasMany` keyed on `'id'` (e.g. `TfMessage` has 12: `from()`, `media()`, `entities()`, `views()`, …) **or** builder accessors for composite keys — `TfUpdate` has 18 `child(TfChild::class)` accessors + `childKey(): array{account_id,seq,position}` returning an account-scoped `Builder` (no `->find()` across accounts).

**Samples read:** `TfUpdate.php` (154 ln), `TfMessage.php` (119 ln), `TfChatsAdminRights.php` (84 ln), `MirrorChildModel.php` (22 ln).

---

## 2. `src/Schema/Generated/` — generator output

**3,140 files**, every one stamped `// GENERATED — do not edit; run artisan teleframe:regenerate` (`CodeWriter::BANNER`).

| Area | Count | Shape |
|---|---|---|
| `Data/Types/` | 2,317 | 633 abstract union bases (`Tl*AbstractData extends Spatie\LaravelData\Data`) + 1,684 final leaves |
| `Data/Methods/` | 799 | 779 `Tl*Data` RPC request DTOs + 20 non-Tl system types (`DestroySessionData`, `InvokeWithLayerData`, …) |
| `Models/` | 12 | `TlUser/TlMessage/TlUpdate/…` → `extends TlAnchorModel`, `use AccountScoped, PeerResolution`, `$guarded = []`, `$table = 'tf_messages'` etc. |
| `Factories/` | 12 | one per generated model, `extends Illuminate\Database\Eloquent\Factories\Factory` |
| `schema-manifest.json` | — | `layer: 227`, counts `types 664 / constructors 1685 / methods 799`, `crc_mismatches` list, hash (stamped at regen) |

**DTO anatomy** (sample: `UserData.php` 104 ln + its base `TlUserAbstractData.php` 59 ln + leaf `UserEmptyData.php` 19 ln):
- Constructor = public promoted params, nullables for optional/flag fields, nested types referenced as other DTOs/abstract bases.
- `TL_FLAG_BITS` const maps camelCase flag param → `[word, bit]`; the abstract base's `static hydrate(array $payload)` dispatches on `$payload['_']` constructor name (zero-regex `tlWireKey()` camel→snake).
- **No `fromArray`, no casts, no validation metadata** — hydration is Spatie `Data::from()`/`hydrate()` only. Abstract union bases all share one `hydrate`; leaf request DTOs carry `public const METHOD` + `method()` (sample `TlMessagesSendMessageData.php`, 47 ln).

**Factories** (sample `TlMessageFactory.php`, 26 ln): `$model = TlMessage::class` + `definition(): array` with 3 minimal defaults (`'flags'=>1, 'tl_id'=>2, 'peer_id'=>1003`).

**Generator engine** (`src/Schema/Generator/`, 18 files): `SchemaRegenerator.php` (338 ln — the regen orchestrator, ship/purge logic, W-04 banner-aware), `DtoGenerator.php` (287), `ModelGenerator.php` (144), `FactoryGenerator.php` (122), `MigrationGenerator.php` (390 — DDL builders produce `tl_data` jsonb-era TDLib tables), `CodeWriter.php` (banner), `TlParser/TlScheme/TlType/TlConstructor/TlParam/TlMethod`, `TeleframeSchemeLoader`, `Manifest`, `Naming`, `TlCanon`. NF5 mirror side: `src/Schema/Mirror/` (12 files: `MirrorCatalog`, `MirrorTableResolver`, `MirrorFactDecomposer`, `MirrorFieldDecomposer`, `MirrorCtorSplitter`, `Ddl/MirrorColumn{Type}`, …).

**Migrations:** `MigrationGenerator` emits domain/route migrations only during regen; `--ship` copies curated-namespace files to `src/Laravel/Migrations/`. **Crucially: none of the 24 current files in `src/Laravel/Migrations/` carry the GENERATED banner — the whole ship-set there is hand-authored today** (the ship purge preserves bannerless files with a W-04 warning).

---

## 3. `src/Teleframe/Handler/` — event/handler substrate

Files (+ line counts): `HandlerRegistry.php` (114 — the handler table, code-wins, `on()`/`onMessage()`/`instance()`, match grammar exact / `prefix*` / `*` / single `%s`), `HandlerMatcher.php` (57 — zero-regex, first-match-wins), `UpdateDispatcher.php` (196 — DI-flavored invoke: `Update`/`ValidatedUpdate`/`TelegramContext` get the frame, other classes resolve from PSR-11, `string $arg` = sscanf token; logs errors, always rethrows), `Pipeline.php` (37 — 26-line onion), `Update.php` (106 — immutable uprate VO, `updateId()` sha1, `fromBus`/`fromMirror`), `ValidatedUpdate.php` (80), `HandlerSink.php` (28), `Handler.php` (62 record), `HandlerMatch.php` (27), `TelegramContext.php` (33), `InMemoryCache.php` (78), `MultipleSscanfTokensException.php` (15), `Middleware/EchoEliminator.php` (90), `Middleware/ReplayDedup.php` (52), `Subscriptions/UpdateStoredHandler.php` (32 — `UpdateStored` event → `Update::fromMirror` → dispatcher), `Keyboard/{Menu,MenuRouter,CallbackData,KeyboardRegistry}.php`.

### All concrete event classes (9) — no framework traits, plain DTOs (Illuminate `Events\Dispatcher`-compatible)
| Event | Path | Lines |
|---|---|---|
| `UpdateStored` | `src/Teleframe/Ingest/Events/UpdateStored.php` | 29 |
| `MessagesDeleted` | `src/Teleframe/Ingest/Events/MessagesDeleted.php` | 21 |
| `RoutingSettingsChanged` | `src/Teleframe/Ingest/Events/RoutingSettingsChanged.php` | 49 |
| `AccountAdded` | `src/Teleframe/AccountLifecycle/AccountAdded.php` | 47 |
| `BotAdded` (extends AccountAdded) | `src/Teleframe/AccountLifecycle/BotAdded.php` | 21 |
| `AccountRemoved` | `src/Teleframe/AccountLifecycle/AccountRemoved.php` | 36 |
| `TelegramUpdateReceived` | `src/Laravel/Events/TelegramUpdateReceived.php` | 76 |
| `TelegramGapDetected` | `src/Laravel/Events/TelegramGapDetected.php` | 55 |
| `TelegramResynced` | `src/Laravel/Events/TelegramResynced.php` | 39 |

Dispatch sites (12 `dispatch(new …)`): `Ingest/RoutingEventGateway.php:57`, `Ingest/SafeDelete.php:44`, `Ingest/UpdateIngestor.php:163,193`, `Ingest/RoutingSettingsObserver.php:71`, `AccountLifecycle/AccountLifecycleObserver.php:112`, `Laravel/Console/DaemonCommand.php:627,632,653`, plus static `Event::dispatch` on the three Laravel Events. Listener wiring: `Laravel/Providers/TeleframeServiceProvider.php` — `UpdateStored → UpdateStoredHandler` (620), `→ UpdateStoredCentrifugoListener` (626), `→ UpdateStoredTstoreListener` (634); `UpdateRoutingRule::observe(RoutingSettingsObserver::class)` (540).

**`ValidatedUpdate`** = the only "declared-rules" artifact in the handler path: `rules(): array` hard-coded (`from`/`chat`/`message` shape), `valid()`/`errors()` explicit, zero failure magic. Consumed solely by `UpdateDispatcher:152-153`; test `tests/Handler/ValidatedUpdateTest.php`.

---

## 4. Request / validation substrate

No FormRequest subclasses except one abstract base; no `Validator::` or `ValidationException` usage outside the Stage module.

**Touch points (complete):**
1. **`Stage` module** — the only "declare rules → validate → dispatch" machinery today:
   - `src/Teleframe/Stage/StageFormRequest.php` (75 ln) — **the single abstract base**: `extends Illuminate\Foundation\Http\FormRequest`, declares `abstract rules()`, static `rulesFor()`, `validateStageData()`, `stageErrors()` so one rules() serves both the web leg (container) and the telegram leg (plain array, no container).
   - `src/Teleframe/Stage/StageValidator.php` (71 ln) — standalone `Illuminate\Validation\Factory` (ArrayLoader + `en` Translator); `validate()/data()/errors()`, throws `StageValidationException` (`Stage/Exceptions/StageValidationException.php`).
   - `src/Teleframe/Stage/StageMiddleware.php` (281 ln) — per-stage/per-field `rulesFor($stage,$field)` validation, Q20 in-process `Request::create` sub-dispatch.
   - `src/Teleframe/Stage/StageSet.php` (600+ ln) — `define(name, declarative shape map)` + fluent `stage()/field()/…/compile()`, `submit(uri, FormRequestClass)`.
2. **Dashboard controllers** (inline `$request->validate([…])`, no request classes): `Dashboard/AppsController.php:38`, `Dashboard/TelegramLoginController.php:46,105,146`, `Dashboard/RelayTicketController.php:63`.
3. **`Message/MessagePlanValidator.php`** (224 ln) — `assertPlanValid()` for compiled message plans (`MessageCompiler.php:80,93,121`).
4. **`Handler/ValidatedUpdate.php`** — see §3.
5. `Identity/Guards/TgWebAppGuard|TgSessionGuard::validate()` — auth-guard credential checks, not data validation.

**No principle of "input validation from data declarations" exists in code** — nearest gestures are the `ValidatedUpdate` docblock ("FormRequest analog") and Stage's "declare once, both legs share".

---

## 5. `src/Laravel/Http/Controllers/Dashboard/` + `src/Laravel/Models/`

Controllers (9 files): `AccountsController.php` (67), `AppsController.php` (105), `DashboardController.php` (24), `DashboardRoutes.php` (112 — routes incl. relay/presence/switch), `RelayPresenceController.php` (95), `RelaySwitchController.php` (86), `RelayTicketController.php` (98), `TelegramLoginController.php` (258) + `Concerns/` (`ConcernsScopesVault`).

Models — **only 2 in `src/Laravel/Models/`**, both hand-written, no generated markers, plain Eloquent:
- **`TfAccount.php`** (86 ln): table `tf_accounts`, `$fillable` (7 cols), `$casts` (dc_id/port int, enabled bool), `incrementing=false` (Telegram ids), model-owned `booted()` → `AccountLifecycleObserver` (hot AccountAdded/BotAdded/AccountRemoved signalling).
- **`UpdateRoutingRule.php`** (75 ln): table `tg_update_routing`, `MODE_ACT_ON`/`MODE_STORE_ONLY`, `DEFAULT_PEER_TYPE=0`/`DEFAULT_PEER_ID=0`, fillable+casts; observed by `RoutingSettingsObserver` → `RoutingSettingsChanged`.

Vault models live outside Laravel/Models: `src/Teleframe/Vault/TelegramAccount.php` (139 ln) and `TelegramApp.php` (68 ln) (`encrypted` casts; used by the dashboard controllers). Migration: `2026_09_22_000100_create_tf_accounts_table.php` (42 ln) mirrors TfAccount's columns + `enabled` index.

**Migrations (24 files, all hand-authored, no GENERATED banner):** 6 app-table migrations (`tl_user_bindings`, `telegram_apps`, `telegram_accounts`, `add_user_id…`, `tg_update_routing`, `tf_accounts`) + 17 `2026_09_14_20*_create_tf_*_tables.php` NF5 curated-dial migrations + `2026_09_14_299999_create_tf_foreign_keys.php`. Sample: `2026_09_14_200010_create_tf_messages_tables.php` (484 ln) — composite PKs `(account_id, id[, position])`, flags as `boolean NOT NULL DEFAULT false`, peer shapes as `{field}_type/{field}_id` pairs, positioned 1:N vectors, FKs deferred to the 299999 file. So DDL + model + casts are **triplicated by hand** (migration ↔ Tf* model ↔ DTO) with no shared source of truth.

---

## 6. Declaration / indication / obligation / constraint vocabulary

- **In `src/` PHP:** essentially none of the Cycle-9 vocabulary. The word "metamodel" appears only for the *TL-schema generator's* fork metamodel (`SchemaRegenerator.php:13` "loads the metamodel …", `TeleframeSchemeLoader.php:16,179` "feeds the fork metamodel"); `HandlerRegistry.php:8` "declarations live here, in code" (handler-table sense); `MirrorTableResolver` comments use "declare". **No `DataDeclaration`, `Constraint`, `Obligation`, or `Indication` classes exist anywhere.**
- **In `docs/`:** the target is documented but unimplemented —
  - `docs/verbatim-goals.md` **Cycle 9 (lines 612–627)**: "Data-core metamodel: declare data + constraints, the rest of the app generates from it" — mission = gap writeup → OO design (`DataDeclaration/Constraint/Obligation/Indication`) → regenerator emits validators/requests/events from TL mirror declarations → ask-the-user gate. "Reality it faces" states: *no spec/plan dated 09-09+ exists under `docs/superpowers/{specs,plans}/`; no validator/Request/Event auto-generation anywhere in `src/` (grep 0 hits); the shipped generator covers schema→migration→model/DTO/factory only.* (My survey confirms every claim.)
  - `docs/verbatim/2026-09-09-app-core-design.md` — the source philosophy verbatim (the only places "indication/obligation" appear).
  - `docs/superpowers/specs/2026-09-07-teleframe-unification-design.md:86` — "mirror metamodel → migrations/models/DTOs/factories" (current generator scope).
  - `docs/superpowers/specs/2026-09-07-framework-layers-gap-analysis.md:20` — "No dev-facing declarative vocabulary … code never declares routes" (pre-existing gap note).

---

## Gap-analysis highlights (what exists vs. what's missing for a data-core metamodel)

| Need | Exists today | Missing |
|---|---|---|
| Data declarations | TL `.tl` sources + `TlType/TlConstructor/TlParam` metamodel (Layer 227 in generated manifest, 229 catalog) | No user-facing data-declaration layer; DTOs carry no validation metadata |
| Constraints | TL flag bits / nullability in DTO ctor; `$casts` in models; DB defaults in migrations | No constraint objects; migrations/models/DTOs hand-triplicated |
| Validation | `StageFormRequest` (1 abstract base) + `StageValidator` + inline controller `validate()` | No rules generated from declarations; `ValidatedUpdate` rules hard-coded |
| Requests | 799 generated RPC request DTOs | No HTTP request classes (only StageFormRequest), none generated |
| Events | 9 plain-DTO events + observers + provider wiring | None generated from data declarations |
| Generation | SchemaRegenerator → migrations/models/DTOs/factories; NF5 Mirror machinery | No validators/requests/events emission (goal's first slice) |
