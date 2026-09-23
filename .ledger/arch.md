# ARCH AUDIT — teleframe vs AGENTS.md contract

Inspector: INSPECTOR-ARCH
Target: clean checkout of HEAD 6de04a7e (worktree `/home/me/Documents/projects/teleframe-inspect`)
Method: directory verification, static grep scan, tokenizer-based PSR-4 sweep (3694 PHP files under src/), reference-count dead-code scan (src+tests+bin+config+docs, non-generated), marker scan.

Contract-drift summary: **8 drift items — 0 hard-missing pieces, 0 stub classes, 0 PSR-4 mismatches, 0 confirmed dead classes among non-generated code.** Gravity: 1 MEDIUM-path, 7 LOW/doc-staleness, 2 info-only. The 227-wire vs 229-schema gap is REAL and correctly documented as intentional — never "fix" it.

---

## 1. Single-package layout

Contract claims `src/Core/MTProto/{Client,Connection/EncryptedConnection,Crypto,TL,Transport,SessionData}`, `src/Core/Schema + src/Core/Methods + src/Bot/Methods/Generated`, `MethodRegistry` loading both JSON catalogs, `SchemaDiffer`, `src/Laravel/{Services,Console,Http,Providers}`, `src/Teleframe/{Ingest,Bus,Daemon,Backfill,Backup,Control,Handler,Teleframe.php,Teleclient.php}`, `tests/` mirrors `src/`.

| Claim | Reality | Verdict |
| --- | --- | --- |
| `Connection/EncryptedConnection` | `src/Core/MTProto/Connection/EncryptedConnection.php` :: LAYER=227, call()@233, callBatch()@395, invokeWithLayer wrap @282 | present |
| `Crypto/` | AesIge, AuthKeyFactory, PacketCodec, PasswordCalculator, PqFactorizer, ServerDhHandshake | present |
| `TL/` zero-regex registry + codec | TLRegistry, TLDecoder, TLEncoder, TLSerializer, TLSignatureParser, ParsedSignature | present |
| `Transport/` | FrameCodec, Obfuscated2*, StreamSocket, RelayServer, RelayFrameDialBridge, WebSocket*, VaultMtprotoAnswerer | present |
| `SessionData` | **single file** `src/Core/MTProto/SessionData.php` — NOT a directory | MINOR: contract's path listing implies dir; shipped as file. Harmless, doc nit |
| `MethodRegistry` loads BOTH JSONs | `MethodRegistry.php:34` loops `methods-mtproto.json` + `methods-botapi.json`; `src/Schema/schema/` holds both + manifest + sources/ | present |
| `Methods::__callStatic` fluent groups | `Methods.php:61`; fluent groups messages/users/contacts/account/auth/help | present |
| `SchemaDiffer` | `src/Core/Schema/SchemaDiffer.php` | present |
| `src/Bot/Methods/Generated` | `Bots.php` (980 lines) | present |
| Exceptions | TelegramException, DcMigrationException, Rpc/{RpcExceptionResolver,RpcErrorCatalog,…} | present |
| `src/Laravel/{Services,Console,Http,Providers}` | all four hold files (see §4, §5) | present |
| `src/Teleframe/{Ingest,Bus,Daemon,Backfill,Backup,Control,Handler}` + faces | all populated (Ingest 24 classes, Bus 6, Daemon 4, Backfill 3, Backup 8, Control 9, Handler 19) | present |
| `tests/` mirrors src/ | files exist per module (Ingest 30, Bus 8, Daemon 3, Backfill 4, Backup 11, Control 5, Handler 18 test classes); but tests/Teleframe/ holds only Control/Daemon/Realtime — remaining module tests sit flat under tests/{Ingest,Bus,…} | LOW: mirror is coverage-based, not a literal tree mirror; doc oversimplifies |

**Present-but-undefined in AGENTS.md** (modules exist without any contract row): `src/Teleframe/{BotMap,Identity,Message,Mirror,Realtime,Repositories,Stage,Store,Testing,Vault}` and `src/Laravel/{Events,Facades,Media,Migrations,Models,Realtime,Store,Stubs,config}` plus `src/Laravel/Http/Controllers/Dashboard/`. LOW — AGENTS.md under-reports the layout; not a code defect.

## 2. Layer gap (227 vs 229)

- `EncryptedConnection::LAYER = 227` — `src/Core/MTProto/Connection/EncryptedConnection.php:38` ✔
- `composer.json extra.telegram-layer = 229` — `composer.json:92` ✔
- Intentionality confirmed twice: AGENTS.md §Hard-rules states never "fix" it; `src/Core/Schema/SchemaLayer.php:17` comments the wire floor vs schema ceiling. **Gap is real, intended, correctly documented. PASS — do not touch.**

## 3. Consumer modules depth-check

Contract-named relay seam pieces — every one exists:
`Control/{AccountRelay,AccountUpdateStream,RelayAccountsCatalog,RelayFilter,RelayMessage,RelayPipeline,RelaySession,RelaySessionRegistry,RelayTerminal}`; `Laravel/Services/{RelayFactory,RelayActiveAccount,RelaySessionResolver}`; `Core/MTProto/Transport/RelayFrameDialBridge` (+RelayServer, Obfuscated2Codec). Seam methods verified: `RelayFactory::terminalFor/bridgeFor` (:48/:69), `RelayFrameDialBridge::lazy/swapScopeResolver/withFramePump` (:91/:117/:148).

Discrepancies:
- **MEDIUM — path drift vs contract:** contract (and this audit's §3 brief) places `RelayPresenceController`/`RelaySwitchController` in `src/Laravel/Services/`; reality is `src/Laravel/Http/Controllers/Dashboard/{RelayPresenceController,RelaySwitchController}.php`. DashboardRoutes.php:71-77 wires `GET/POST accounts/{id}/presence` (+ `presence/touch`) and `POST accounts/{id}/switch` exactly as contracted. Fix: correct AGENTS.md path.
- **LOW — namespace drift:** contract says `Realtime\PresenceFeed`; file is `src/Teleframe/Realtime/PresenceFeed.php` (ns `MeRezaRezaei\Teleframe\Realtime`), NOT `Laravel\Realtime`. `CentrifugoBridge` likewise at `src/Teleframe/Realtime/`. `src/Laravel/Realtime/` holds only two UpdateStored listener classes.
- Dead code: reference scan found **zero** non-generated classes with no out-of-file FQCN reference. OK.

## 4. Console commands

All 10 contract commands registered: `teleframe:login|poll|doctor|schema-audit|schema-update|regenerate|ingest|backfill|backup|relay` ✔.
**7 extra commands exist that AGENTS.md never lists:** `teleframe:daemon` (DaemonCommand), `teleframe:ingest:gate`, `teleframe:tstore`, `teleframe:vault-add-account`, `teleframe:vault-add-app`, `teleframe:vault-list`, `teleframe:vault-use-default`. Notably the contract documents the Daemon module but omits its `teleframe:daemon` command. LOW — doc gap.

## 5. Laravel glue

All present: `Providers/TeleframeServiceProvider.php` (delegate-container only; `tg.miniapp` alias @522, `Router::macro('telegramWebhook')` @525); facades `TF.php` + `Teleframe.php` (in `src/Laravel/Facades/`); config `src/Laravel/config/teleframe.php` (key `teleframe`); env prefix `TELEFRAME_*` everywhere (e.g. `TELEFRAME_TSTORE_MINIO_KEY` @provider:428, `TELEFRAME_DASHBOARD_PREFIX` @config:170). Middleware `Http/Middleware/VerifyMiniAppInitData.php`. PASS.

## 6. Public API stability

`src/Teleframe/Teleframe.php` — real compose-not-own facade, 18 public methods, no TODO/@todo/stub; throws only domain `RuntimeException`s for unbound container keys and a final `BadMethodCallException` for unknown module calls (:225 — behaves like `__callStatic`, not a stub). `src/Teleframe/Teleclient.php` ingest-only. PASS.

## 7. Dead / duplicate / stub / markers

- **Duplicate shortnames (2):**
  - `Teleframe` — `Laravel\Facades\Teleframe` vs `Teleframe\Teleframe`. Legitimate facade pattern; not a defect.
  - **`EntityParser` — `Core\Entities\EntityParser` (DOM/HTML→MessageEntity) vs `Message\EntityParser` (MarkdownV2→text/entities).** Real name collision across two namespaces doing near-identical jobs with no shared interface. MEDIUM — risk of importing the wrong one; suggest aligning names or extracting a common contract.
- Stub scan (`LogicException not-implemented`): none in src/.
- `TODO|FIXME|XXX|HACK` in src/: **8 hits, all in generated `Core/Exceptions/Rpc/RpcErrorCatalog.php`** (Telegram's own `TODO_*` error-code names) — effectively zero real markers.
- Generated-layer note (info): ~1000 `Schema/Generated/**` DTOs/factories are never FQCN-referenced (loaded via string-built class names / data-driven registries). Expected for the schema pipeline; not actionable as dead code.

## 8. Composer / PSR-4 integrity

Tokenizer sweep across 3694 PHP files vs the five `psr-4` maps (Core/, Bot/, Laravel/, Schema/, root Teleframe/): **0 mismatches** — every class's namespace resolves to its exact file path (dir + case). Spot-checked namespaces resolve cleanly (MeRezaRezaei\Teleframe\{Core,Bot,Laravel,Schema,Teleframe}.  autoload-dev maps (Tests\ + per-ns) match tests/ tree. PASS.

---

## Severity-ranked findings

| # | Finding | file:line/class | Severity | Suggested fix |
| --- | --- | --- | --- | --- |
| F1 | Presence/switch controllers live in `Http/Controllers/Dashboard/`, not `Laravel/Services/` as contract states | `src/Laravel/Http/Controllers/Dashboard/{RelayPresenceController,RelaySwitchController}.php` | MEDIUM | Update AGENTS.md path (code is fine, behavior verified via routes) |
| F2 | `EntityParser` name collision in two namespaces | `src/Core/Entities/EntityParser.php` vs `src/Teleframe/Message/EntityParser.php` | MEDIUM | Rename one (e.g. `MarkupEntityParser`) or extract shared interface |
| F3 | `Realtime\PresenceFeed` lives under `Teleframe/Realtime/`, not `Laravel/` (ns `MeRezaRezaei\Teleframe\Realtime`) | `src/Teleframe/Realtime/PresenceFeed.php:31` | LOW | Correct AGENTS.md namespace reference |
| F4 | `SessionData` is a file, contract-path implies directory | `src/Core/MTProto/SessionData.php` | LOW | Doc wording nit |
| F5 | 7 undocumented `teleframe:*` commands (daemon, ingest:gate, tstore, vault-×4) | `src/Laravel/Console/{Daemon,IngestGate,Tstore,Vault*}*.php` | LOW | Add rows/commands to AGENTS.md Console row |
| F6 | Whole modules absent from contract: Teleframe/{BotMap,Identity,Message,Mirror,Realtime,Repositories,Stage,Store,Testing,Vault} + Laravel/{Events,Media,Migrations,Models,Store,Stubs,Realtime} | `src/Teleframe/…`, `src/Laravel/…` | LOW | AGENTS.md under-reports layout; document them |
| F7 | tests/ mirror not literal (module tests flat under tests/, only Control/Daemon/Realtime nested) | `tests/` | LOW | Wording; coverage exists |
| F8 | Layer 227/229 gap — verified real + intentional | `EncryptedConnection.php:38`, `composer.json:92`, `SchemaLayer.php:17` | INFO | Keep as-is; never "fix" |

**No claimed piece is missing; no stub/PSR-4/dead-code defects found.** The audit's structural weaknesses are doc-contract staleness (F1/F3/F4/F5/F6/F7) plus one real naming hazard (F2).