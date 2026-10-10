# Subagent report `ses_f2cd89a74ffec4FAw1tfcDS0F8`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2cd924a9ffek4L8MLf8ku4P2a`
- title: Survey schema pipeline (@explore subagent)
- started: 2026-09-24T11:22:49Z
- messages: 27
- tokens in/out/reasoning: 267517/19912/255

---

# Schema-Driven Code-Generation Pipeline — Inventory Report

## 1. `src/Schema/` structure

```
src/Schema/
├── SchemaArtifacts.php            (67 ln)  — locates packaged schema JSON/TL in repo vs vendor install
├── config/curated-methods.json    (652 B)  — the curated dial: 20 mtproto + 10 bot-http method names
├── schema/
│   ├── methods-mtproto.json       (1.10 MB) — parsed mtproto catalog, 823 methods, layer 229, "_generated": true
│   ├── methods-botapi.json        (390 KB)  — parsed Bot API catalog, 185 methods, layer stamped 229
│   ├── schema-manifest.json       (21 B)    — {"layer": 229} stamp (update path)
│   └── sources/  api.tl (281 KB), api_full.tl, mtproto.tl, mtproto_full.tl, botapi-spec.json,
│                   errors.json (RPC error db), extracted.json (MadelineProto docs)
├── Generator/                     — CODE GEN ENGINE
│   ├── SchemaRegenerator.php      (338 ln) — orchestrator (model/DTO/factory + manifest gate + ship dial)
│   ├── TeleframeSchemeLoader.php  (336 ln) — TL→TlScheme adapter via TLSignatureParser
│   ├── TlParser.php               (261 ln) — legacy clean-room TL parser (still present)
│   ├── TlCanon.php                (91 ln)  — crc32 canonicalizer
│   ├── Naming.php                 (374 ln) — TL↔PHP/SQL naming, domain classification (TYPE_TO_DOMAIN map)
│   ├── ModelGenerator.php         (144 ln) — emits Eloquent models
│   ├── DtoGenerator.php           (287 ln) — emits spatie/laravel-data DTOs (Types + Methods)
│   ├── FactoryGenerator.php       (122 ln) — emits Laravel factories
│   ├── MigrationGenerator.php     (390 ln) — LEGACY emitter (13 domain DDL builders + route table); DISABLED
│   ├── CodeWriter.php             (39 ln)  — BANNER '// GENERATED — do not edit; run artisan teleframe:regenerate'
│   ├── Manifest.php               (43 ln)  — schema-manifest.json payload + sha256 hash
│   └── Model/  TlScheme(101) TlConstructor(82) TlMethod(82) TlParam(159) TlType(46) — metamodel classes
├── Generated/                     — OUTPUT TREE (wiped + rewritten each regen)
│   ├── Models/        12 files   (TlUser, TlMessage, TlChat, TlChannel, TlUpdate, TlDialog, TlDocument,
│   │                             TlPhoto, TlStickerSet, TlStory, TlWallpaper, TlChannelParticipant)
│   ├── Data/Types/    2,317 files — per-TL-constructor DTO + TlXAbstractData union bases
│   ├── Data/Methods/    799 files — per-RPC-method Request DTOs
│   ├── Factories/       12 files  (TlUserFactory, …)
│   └── schema-manifest.json       — counts {types 664, constructors 1685, methods 799, files 3}, layer 227,
│                                    crc_mismatches (7), sha256 hash
├── Eloquent/                      — HAND-AUTHORED substrate the generated models extend
│   TlAnchorModel(43) AccountScoped(64) PeerResolution(100) AccountContext(97) AccountScope(31)
│   PeerIdTool(54) PeerShapeTool(81) TfMirrorModel(20) TfChildModel(16)
├── Mirror/                        — RUNTIME mirror write path (NOT codegen): MirrorCatalog(124),
│   MirrorTableResolver(725) MirrorFactDecomposer(306) MirrorFactWriter(57) MirrorFieldDecomposer(129),
│   MirrorChunkDecomposer(124) MirrorCtorSplitter(85), Ddl/{MirrorColumn,MirrorColumnType}
└── skills/
    ├── README.md
    └── telegram-methods/          30 generated `.md` pages, `<!-- @generated -->` stamped
```

Separate TL mirror tree at repo root: `schema/sources/{TL_telegram_v227.tl (273 KB), TL_mtproto_v1.tl, TL_secret.tl}` — **the** regeneration input. `src/Schema/schema/sources/` is the *update-path* input (tdesktop api.tl + mtproto.tl + errors.json + extracted.json + botapi-spec.json).

## 2. What the pipeline emits TODAY — two distinct paths

**Path A — `teleframe:regenerate` (Models/DTOs/Factories)**, `SchemaRegenerator::regenerate()` (`src/Schema/Generator/SchemaRegenerator.php:69-125`):

1. `glob` `*.tl` + `*.tdl` in schemas dir
2. `parseAll()` → `TeleframeSchemeLoader::parseFile()` per file (max layer of `// LAYER N` wins) — merge into one `TlScheme`
3. `gate()` — abort if constructor count drifts > ±30% vs committed manifest (`MAX_CTOR_DRIFT_RATIO`, skip via `--force`)
4. `(new ModelGenerator)->generate($combined)` — step `generate()` → 12 domain models
5. `(new DtoGenerator)->generate($combined)` — steps `abstractBase()` + `ctorData()` + `methodData()`
6. `(new FactoryGenerator)->generate($combined)` — step `generate()` → 12 factories
7. `wipe()` — recursive `removeTree()` of `Generated/{migrations,Models,Data,Factories}` + manifest
8. `writeAll()` → `Models/`, `Data/`, `Factories/`
9. `Manifest::build()` + `Manifest::hash()` → `Generated/schema-manifest.json`
10. `shipMigrations()` (only with `--ship`) — writes **nothing new** today (see §4); classifies existing ship-dir files: ship-set rewrite > APP_OWNED_MIGRATIONS allow-list preserve > GENERATED-banner unlink (opt-in `--prune`) > unrecognized warn+leave

**Key fact:** `MigrationGenerator` is **not invoked** by `SchemaRegenerator` — auto-migration generation is disabled per owner verbatim ("i dont want the auto generation any more"; `tests/Schema/ShipDialGoldenTest.php:10-23`). `bin/regenerate --ship` is effectively a no-op (empty migFiles array). The class survives as legacy (HANDOFF.md P2: delete it).

**Path B — `teleframe:schema-update` / `teleframe:schema-audit`**, `SchemaAuditCommand::pipelineSteps()` (`src/Laravel/Console/SchemaAuditCommand.php:85-97`) — six bin steps:

| # | Step (bin) | Emits | Extent |
|---|---|---|---|
| 1 | `bin/generate-method-schema.php` | `src/Schema/schema/methods-mtproto.json` | 823 methods |
| 2 | `bin/generate-botapi-schema.php` (+ `stampBotapiLayer()`) | `src/Schema/schema/methods-botapi.json` | 185 methods |
| 3 | `bin/generate-method-builders.php` | `src/Core/Methods/Generated/{Account,Auth,Contacts,Help,Messages,Users}.php` + `src/Bot/Methods/Generated/Bots.php` | 6+1 group files, 30 builders (20 mtproto + 10 bot-http); `--check` drift mode |
| 4 | `bin/generate-skill-files.php` | `src/Schema/skills/telegram-methods/*.md` | 30 files |
| 5 | `bin/generate-rpc-catalog.php` | `src/Core/Exceptions/Rpc/RpcErrorCatalog.php` | 2,439 ln |
| 6 | `bin/generate-userscope-schema.php` | `src/Core/MTProto/TL/Schema/UserScopeSchema.php` | 647 ln, `@generated 2026-08-28` |

**Stamping mechanism:** `CodeWriter::BANNER` (`// GENERATED — do not edit; run artisan teleframe:regenerate`) on all PHP files in Path A; `@generated` in Core/Bot method builders; `<!-- @generated -->` in skill MD files; `"_generated": true` + sha-256 manifest hash for JSON artifacts; `crc_mismatches` recorded (stated id trusted, computed crc stored) — 7 mismatches currently (msg_container, decryptedMessageMediaDocument, user, channel, channelFull, message, userFull).

## 3. TL mirror declaration source

**Source file** (one definition per line): `schema/sources/TL_telegram_v227.tl` — 227 layer mirror; headers `// LAYER N`, `---types---` / `---functions---` sections, MadelineProto `===N===` fences skipped.

Concrete examples (verbatim from `TL_telegram_v227.tl`):
```
user#31774388 flags:# self:flags.10?true ... id:long access_hash:flags.0?long
    first_name:flags.1?string username:flags.3?string photo:flags.5?UserProfilePhoto
    usernames:flags2.0?Vector<Username> ...  = User;
message#7600b9d3 flags:# out:flags.1?true id:int from_id:flags.8?Peer peer_id:Peer
    date:int message:string media:flags.9?MessageMedia entities:flags.7?Vector<MessageEntity>
    ...  = Message;
messages.sendMessage#fef48f62 flags:# no_webpage:flags.1?true peer:InputPeer
    message:string random_id:long ...  = Updates;
```

**Parsed form** `methods-mtproto.json` — envelope `{_generated, api, layer, layers:{schema:229,errors:227}, source, methods}`; per method: `{id: "0xfef48f62", params: [{name, type, flag_word, bit, description}], return, docs, errors, description}`.

**Metamodel fidelity** (the answer to "does it carry types/cardinality/relations/natural keys"):
- **Types**: Yes — `TlType` (tagged union) → `TlConstructor` → `TlParam` with kind taxonomy: `scalar | ref | vector | nat | true | generic`, plus `conditional()` `[flagWord, bit]`, `isBare()`, `isAny()` (`TlParam.php:132-158`). Scalar mapping in `Naming::dbType()`.
- **Cardinality**: partial — `Vector<T>` → bare PHP `array` in DTOs, JSONB `tl_data` in SQL; no explicit 1:1/1:N/M:N cardinality model in the generator metamodel.
- **Relations**: **No** — refs are name-only; no FK edges, no relation objects in codegen. Relations exist only in the **runtime** MirrorCatalog (below).
- **Natural keys**: **No** — no natural-key/unique-constraint declaration; PK/unique schemes are hardcoded inside `MigrationGenerator::ddl*()` bodies.

**The closest thing to a data-core declaration** is `docs/superpowers/specs/2026-09-11-telegram-mirror-catalog.json` (24.7 KB, 1,700 ln, 35 tables: `tf_users`, `tf_messages`, `tf_stars_business`…). Each entry declares `{tl, ctors[], base[] (col→"TYPE NOT NULL" | "1:N child" | "FK→Type" | "peer_type TINYINT + peer_id BIGINT"), bools[], children[]}`. It **does** carry types, cardinality (`1:N child`), relations (`FK→…`), and peer shapes — but it is consumed only at **runtime** by `MirrorCatalog`/`MirrorFactWriter` (ingest write path), entirely disconnected from codegen (the mirror generator stage was `git rm`'d per `2026-09-14-mtproto-reverse-engineering-verbatim-clarification.md:21`).

## 4. `src/Laravel/Migrations/` — 24 files

- **16 curated hand-authored** `tf_*` (`2026_09_14_2000xx_create_tf_*_tables.php`): users, chats, channels, dialogs, messages, message_entities, message_medias, documents, photos, web_pages, sticker_sets, updates, channel_participants, stars_business, bots, misc — all without any `@generated` marker (golden-tested, `ShipDialGoldenTest::test_curated_migrations_are_hand_authored`)
- **2 hand-authored aux**: `2026_09_14_299999_create_tf_foreign_keys.php`, `2026_09_20_000100_create_tf_store_tables.php`
- **6 app-owned** (`SchemaRegenerator::APP_OWNED_MIGRATIONS:146-153`): `create_tl_user_bindings`, `create_telegram_apps`, `create_telegram_accounts`, `add_user_id_to_telegram_accounts`, `create_tg_update_routing`, `create_tf_accounts` — never purged, exempt from ship set
- Provider loads the dir via `loadMigrationsFrom(dirname(__DIR__).'/Migrations')`.

Note the naming dialect differs from `MigrationGenerator::DATE_TOKEN` (`2026_08_28_000001_create_<domain>_table.php`) — the shipped files use `2026_09_14_2000xx_..._tables.php` (legacy era), confirming the generator and the ship dir have diverged.

## 5. Validation / Request / Event generation — **0 pipeline hits (confirmed)**

- Greps for `FormRequest`, `Validator::make`, `Illuminate\Validation`, `rules()`, `Event` in `src/Schema/Generator/` and all `bin/generate-*.php`: **zero matches**.
- The only FormRequest/Validator classes in `src/` are **hand-authored** consumer layer: `src/Teleframe/Stage/StageFormRequest.php` (abstract, `extends FormRequest`), `StageValidator.php`, `src/Teleframe/Handler/ValidatedUpdate.php` ("the FormRequest analog"), plus `StageSet::submitFormRequest()` (refers to the host app's own FormRequest by class name). Laravel Events (`TelegramUpdateReceived` etc.) are hand-written in `src/Laravel/Events/` — never emitted by the pipeline. The `*Request*` names in `Generated/Data/` are TL type/method names (`RequestPeerType`, `TlMessagesRequestWebViewData`…), not Laravel Request classes.
- Corroborating source: `docs/verbatim-goals.md:627` — "no validator/Request/Event auto-generation anywhere in src/ (grep 0 hits); the shipped generator covers schema→migration→model/DTO/factory only."

## 6. Plain-PHP entry points & flags

- **`bin/regenerate`** (51 ln): boots vendor autoload, wraps `RegenerateCommand` in a minimal Illuminate `Container` + Symfony Console — no artisan needed. Usage: `php bin/regenerate [--force] [--schemas=DIR] [--out=DIR] [--ship]`.
- **Artisan twin**: `src/Laravel/Console/RegenerateCommand.php` (75 ln), signature `teleframe:regenerate` with flags: `--force` (bypass ±30% ctor-drift gate), `--schemas=`, `--out=`, `--ship` (publish curated dial to `<out>/src/Laravel/Migrations`), **`--prune`** (with `--ship`: unlink stale GENERATED-banner migrations; default warns-and-leaves; never deletes allow-listed/hand-authored files).
- Path-B entry: `bin/generate-*.php` scripts (6) driven by `teleframe:schema-update` (`SchemaUpdateCommand.php`; `--no-fetch`, `--dry-run`) and audited by `teleframe:schema-audit` (`--write`). `generate-method-builders.php` and `generate-userscope-schema.php` also expose `--check` (drift gate, exit 1 on diff).
- Orchestrator/DI: `TeleframeServiceProvider` binds `SchemaRegenerator`; `SchemaArtifacts`/`TeleframeSchemeLoader::defaultSourcesDir()` resolve sources for repo, path-repo, or vendor installs. Config: `teleframe.schema_sources` (env `TELEFRAME_SCHEMA_SOURCES`), `teleframe.ship_namespaces` (`config/teleframe.php:256-260`).

---

### Quick-reference counts

| Artifact kind | Count / extent | Source step |
|---|---|---|
| Eloquent models | 12 files / 245 ln | `ModelGenerator::generate` |
| DTO — Types (union base + ctor DTOs) | 2,317 files / 75,847 ln | `DtoGenerator::{abstractBase,ctorData}` |
| DTO — Methods (Request DTOs) | 799 files / 21,441 ln | `DtoGenerator::methodData` |
| Factories | 12 files / 355 ln | `FactoryGenerator::generate` |
| Migrations (shipped, hand-authored) | 24 files | curated dial (generator disabled) |
| Curated method builders | 7 files (6 Core + 1 Bot), 30 builders | `generate-method-builders.php` |
| Skill markdown pages | 30 files | `generate-skill-files.php` |
| RPC error catalog | 1 file / 2,439 ln | `generate-rpc-catalog.php` |
| UserScope schema | 1 file / 647 ln | `generate-userscope-schema.php` |
| JSON catalogs | methods-mtproto 823, methods-botapi 185 | steps 1–2 |
| Validation/Request/Event codegen | **0** | — |

Gap-analysis-relevant finding: the feature target (declarative data-core driving validators/requests/events) has **no emission seam today** — codegen reads only the `.tl` union metamodel (no constraints/relations/natural keys) and stops at model/DTO/factory; the only relation/cardinality-bearing declaration (mirror-catalog.json) feeds runtime ingest, not generation.
