# What Has Been Done — teleframe

Recovery report for crashed sessions. Compiled 2026-09-21 from the repo itself (`git log`, `src/`, `docs/`), the memory corpus (`.brain/verbatim-report.md`, `.brain/verbatim-coverage.md`), the master roadmap, and the latest handoffs. Claims cite a short commit hash or the doc they came from. Items I could not verify from the repo are marked **[UNVERIFIED]**.

## 1. Repo at a glance

`merezarezaei/teleframe` is a single Composer package (`composer.json:2`) combining the **MTProto 2.0 wire engine** (user + bot), the **Bot HTTP API**, mini-app/Passport auth, the **consumer layer** (Ingest, Bus, Daemon, Backfill, Backup, Store), a one-class handler facade, and the **Laravel glue** (the former separate `teleclient` package, archived and merged in Phase 2). Namespaces: `MeRezaRezaei\Teleframe\{Core,Bot,Laravel,Schema,Teleframe}`. The wire speaks **Layer 227** (`EncryptedConnection::LAYER`) while the schema catalog advertises **Layer 229** (`composer extra.telegram-layer: 229`) — the 227/229 gap is intentional and must never be "fixed". Current HEAD: `1b28bcc9` on `main` ("docs(handoff): Wave D bake + harness connect checkpoint…"), tree clean, `main` is **3 commits ahead of `origin/main`** (`1b28bcc9`, `74e18897`, `37586f84`). Repo history begins at `fbb8e78e` (2026-08-27, initial Teleproto release); *teleframe-origin* verbatim sessions begin 2026-09-03. 358 commits total.

## 2. Done by layer

### MTProto wire — `src/Core/MTProto/`
- `Client` / `Connection\EncryptedConnection` / `Connection\PlainConnection` — handshake, blocking `call()` + `callBatch()`, `invokeWithLayer` wrap, gzip, bad-server-salt; live-verified wire fixes (`714f09f9`, `3185cf70`, `a710732c`).
- `Crypto\` — `AuthKeyFactory` (DH handshake, self-verifying fingerprint), `PqFactorizer`, `AesIge`, `PacketCodec` (MTProto 2.0 envelope), `PasswordCalculator` (2FA SRP).
- `TL\` — zero-regex `TLRegistry` + `TLEncoder`/`TLDecoder`, `TLSignatureParser`, `TLSerializer`, schema under `TL/Schema/` (`UserScopeSchema`).
- `Transport\` — `FrameCodec` (abridged `0xef` default + intermediate `0xee`), `StreamSocket`, plus the relay terminals below; `SessionData` holds auth-key/session state.

### Schema + Methods pipeline — `src/Core/Schema/`, `src/Schema/`
- `MethodRegistry` (two JSON catalogs), `SchemaDiffer` audit, `SchemaLayer` resolver + cache salt (`65d24b7d`). Catalogs at `src/Schema/schema/methods-{mtproto,botapi}.json`; curated dial at `src/Schema/config/curated-methods.json`. (AGENTS.md previously cited `schema/…` — corrected to `src/Schema/…` in the 2026-09-21 management pass.)
- `teleframe:schema-update` — diff + regenerate + stamp, **no implicit migrate** (`e1bdedbb`); layer-229 `schema-manifest.json` (`5c2587cd`); `teleframe:regenerate` / `bin/regenerate`. Generated builders in `src/Core/Methods/Generated/` (Account, Auth, Contacts, Help, Messages, Users) + `src/Bot/Methods/Generated/Bots.php`.
- NF5 mirror reverse-engineering: hand-authored models under `src/Teleframe/Mirror/Models/` + `src/Schema/Generated/{Models,Data,Factories}`, curated-dial migrations (`src/Laravel/Migrations/2026_09_14_*`), MySQL 8.4 live-proof (`24d7c60f`), write-path fixes (`1a5b0c84`).

### Services / Laravel glue — `src/Laravel/`, `src/Core/Services/`, `src/Bot/Services/`
- `TeleframeClient` entry points (`user` / `fromSession` / `bot` / `botMtproto`), `UserAccountScope`, `BotClient`/`BotAccountScope`.
- `TeleframeAuthService` — phone / QR / bot login, 2FA, DC migration; `teleframe:login`. Credential vault (`7a120c43`, `4191c271`): `Vault`, `TelegramApp`, `TelegramAccount` (user/bot kinds), `VaultCrypto`, `Vault*Command`s.
- `TeleframeServiceProvider` (delegate-container wiring only), config key `teleframe`, facades `TF`/`Teleframe`/`TStore`, `Route::telegramWebhook` macro, `tg.miniapp` middleware; dashboard/web controllers incl. `TelegramWebController` (embedded telegram-tt at `/tg`, `e89b459d`).

### Exceptions — `src/Core/Exceptions/`
- `TelegramException`, `DcMigrationException`; `Rpc/` typed catalog: `RpcErrorCatalog` (regenerated from committed `errors.json`), `RpcExceptionResolver`, `RpcErrorException`, `FloodWaitException`, `AuthKeyException`, `SessionPasswordNeededException`, `PasswordHashInvalidException`, `PhoneCodeException`, `PhoneNumberException`, `ApiIdException` (`f6502fc2`/`282016a9`/`6245d3ea` — layer-227 catalog, 780 descriptions).
- PSR-3 seam (`6ad060ec`): silent `NullLogger` default; `TeleframeClient` logs RPC/batch failures and always rethrows.

### Consumer modules — `src/Teleframe/`
- **Ingest** (Postgres truth, `UpdateStored`): `UpdateIngestor`, `MirrorUpdateIngester`, `UpdateRouter`, `PtsWatermark`, `TtlJanitor`, `SafeDelete`, `RouteIdempotency`, `SelfOriginatedClassifier`, `Queries/*` (`8730ba9d`).
- **Bus**: `RedisStreamSink` (`tg:stream:updates`), `IngestConsumer` (group `teleclient`), `RouteTable` (`tg:bus:routes`), `StreamSchema`, `UpdateDedup`, `LaravelRedisAdapter` (`086e3a58`).
- **Daemon**: `Daemon`, `AccountWorker`, `AccountPoller`, `WorkerInterface`, `RelayListener` (`f6516531`). **Backfill**: `BackfillWorker`, `DialogDiscovery`, `FetchQueue` (`ed91fc54`), whole-history discovery (`5d094bd4`).
- **Backup**: `BackupRunner`, `Chunker`, `TelegramVault`, `VaultCrypto`, `Restorer`, `Verifier`, `Pruner`, `InMemoryVault` (`26e0e4d7`).

### Handler substrate — `src/Teleframe/Handler/`
- `HandlerRegistry` (`on`/`onMessage`), zero-regex `HandlerMatcher` (exact / `prefix*` / `*`, first-match + priority), `Pipeline` (26-line onion), `UpdateDispatcher` (DI invoke, lazy hydration), `Middleware\EchoEliminator` (send-time PSR-16 registry, `onOwn`) + `Middleware\ReplayDedup`, `Subscriptions\UpdateStoredHandler`, `HandlerSink`, `InMemoryCache`, `Keyboard/`, `Testing\FakeDispatcher` (`45015212`).

### Control layer C1–C8 — relay seam ("sit in the middle")

| # | Chunk | Status (source: `.brain/verbatim-report.md`) |
|---|---|---|
| C1 | Obfuscated2 relay terminal (`RelayServer`, `Obfuscated2Codec`/`Cipher`, spec-fixed `b0c127b6`) | done ✓ `c8fd1d38` / `1b21b016` |
| C2 | Observe/modify/filter onion + lazy `AccountRelay` (`RelayMessage`, `RelayFilter`, `RelayPipeline`) | done ✓ `622ae6a6` |
| C3 | Update-stream bridge (`AccountUpdateStream`, bus → INBOUND) | done ✓ `1b21b016` |
| C4 | Client-in terminus (`RelayTerminal` + `RelayFrameDialBridge`, `pumpFrame`/`swapScopeResolver`) | done ✓ `8c9f1a6e` |
| C5 | Multi-account = swap scope resolver (`RelayFactory::terminalFor`) | done ✓ `8c9f1a6e` |
| C6 | Harness connective (`RelayPresenceController`, tgweb getDC hook, `bridgeFor`) | done ✓ `531c6a23`/`bb0142eb` |
| C7 | Wave D live bake + second tgweb patch (needs `TELEGRAM_API_ID/HASH`) | **pending — live-gated**; seam landed `bb0142eb` |
| C8 | Wave E presence-switch UX (`PresenceFeed`, `RelaySwitchController`, `RelayActiveAccount`, `RelayAccountsCatalog`) | done ✓ `6432417c` |

Also: Wave A ticket surface (`a1033bf1`) — `RelayTicketBroker`, `POST …/ticket` + single-use `POST …/redeem`, session never leaves server; Wave C#2 WebSocket `/apiws` terminal (`WebSocketFrameCodec`, `WebSocketRelayServer`, `f4d4ff9a`; binary WS subprotocol `04211756`).

### Storage directive S1–S11 — `src/Teleframe/Store/` (source: `2026-09-20-telegram-store.md`)

All chunks done ✓; Wave 9 landing `506f5bc7`, migration `2026_09_20_000100_create_tf_store_tables.php`.

- **S1/S2/S4 archiving + sealing + metadata** — `StoreService` put/get + `teleframe:tstore` (W6/W7); `StreamSealer` sealed-or-raw `--mode` (W1/W6); pretty-printed `TFSTORE1` markdown (`MetadataMessage`, W1).
- **S3 media hash index** — `tf_store_media` records file_reference/unique_id + content sha256; index walk, live listener, `archiveMessageMedia` (W3/W6/W9).
- **S5/S6/S7 registry, cache, facade** — `ChannelRegistry` + `TFREGISTRY1` sync (W1/W2/W6); `MinioHotCache`/`MemoryHotCache` TTL+LRU, fail-soft (W4); `TStore` facade + `Teleframe::store()` (W7).
- **S8/S9/S10/S11 chunks, queue, schedules, substrate** — `ChunkPlanner` 4 GiB premium / 2 GiB free, 512 KiB parts (W1/W2); `SyncUploadQueue` + `AmqpUploadQueue` durable `tstore.upload` (W5); `SchedulePublisher` seam + `NullSchedulePublisher`/`TemporalSchedulePublisher` (W8); `UpdateStoredTstoreListener` + one-shot CLI, single-shot semantics test-proven (W6/W7/W9).

### tgweb-patches — `tgweb-patches/`
- `0001-getdc-host-override.patch` — `getDC()` choke point + `PromisedWebSockets`/`HttpStream` override + `vite.config.ts` bake; unset = stock Telegram, byte-identical (`1b21b016`; README `531c6a23`, refreshed `bb0142eb`).
- `bin/build-tgweb.sh` applies patches (`git apply --check`) and forwards `TELEGRAM_WEB_LIVE_ENDPOINT`/`TG_DC_HOST` into the build.
- `0002-relay-json-transport.patch` — **does not exist; permanently shelved** (JSON wire infeasible inside the client transport abstraction — README design section).
- Harness connective lives in `/home/me/Documents/projects/teleframe-app` (separate Laravel path-repo consumer, **not** a git repo): `RelayBridgeController`, `GET /teleframe/relay/bridge` → `{ok, account_id, dc_id, bridge:'seated', dialed:false}`.

## 3. Done by timeline

| Date | Phase | Representative commits |
|---|---|---|
| 2026-08-27→29 | Origin engine (Teleproto): codec, TL, crypto DH, live auth; batching/session demux | `fbb8e78e`, `d967ba1b`, `a710732c`, `467ce5d2` |
| 2026-09-05 | Package decomposition into `packages/{core,schema,laravel,bot}` | `8f2924de`, `168988f5`, `ded5cc86`, `9418b077`, `f313faef` |
| 2026-09-06 | Consolidation, rename Teleproto→Teleframe, single root package | `73401f4e`, `d8919767`, `1865abb5`, `e12a7ba9` |
| 2026-09-07 | Phase 0 standalone foundation + Phase 1 schema pipeline (layer 229) | `3a88278d`, `65d24b7d`, `e1bdedbb`, `5c2587cd` |
| 2026-09-08 | Phase 2 module merge (teleclient archived) + Phases 3, 4, 5a–5d | `8730ba9d`…`ccf2d2d2`, `45015212`, `f3aa9f19`, `41761b0c` |
| 2026-09-09 | Phase 5e–5g (stage/botmap/miniapp), vault, PSR-3 seam, live-readiness | `8efc6b5c`, `7a120c43`, `6ad060ec` |
| 2026-09-12→16 | NF5 mirror reverse-engineering, curated dial, proxy + deep PSR-3, queries | `ae141cbf`, `1a5b0c84`, `24d7c60f`, `f64b3da2`, `e531f346` |
| 2026-09-18→20 | Telegram Web client integration (`/tg`); verbatim rebuild (16 days, 282 entries); control Waves A/B/1/2; TStore Waves 1–8 | `e89b459d`, `c5727f00`, `a1033bf1`, `1b21b016`, `c8fd1d38`, `f4d4ff9a` |
| 2026-09-21 | TStore Wave 9, control Waves C#2/D seam/E, handoffs | `506f5bc7`, `8c9f1a6e`, `bb0142eb`, `6432417c`, `74e18897`, `1b28bcc9` |

## 4. Verification evidence

Documented green at the 2026-09-21 control-layer checkpoints (`8c9f1a6e`/`6432417c`; `.brain/verbatim-report.md` + both handoffs):

- `composer verify` — **1335 tests / 16294 assertions / 8 skipped**, exit 0 (re-run **2026-09-21 management pass**, `@test` + `@stan`; regeneration idempotence is the separate regen gate, not part of `composer verify`).
- PHPStan level 5 — **526 files, no errors**.
- `php bin/standalone-smoke.php` — **exit 0, 45 checks**, incl. bridgeFor lazy seat and `RelayFrameDialBridge` seat-without-dialing.
- Postgres track `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` — **11 tests / 144 assertions**, OK.
- `git status --short` empty on `main` at each checkpoint.
- Earlier: TStore Wave 9 full suite 1281 tests / 16121 assertions (`506f5bc7`, via `phpunit.verify.xml`); Wave-C seam 1310 / 16199 (`8c9f1a6e`).

## 5. Known gaps / not done

From `.brain/verbatim-report.md` Gaps + AGENTS.md known-limitations, with repo checks:

- **C7 Wave D live bake** — not done; needs real `TELEGRAM_API_ID`/`TELEGRAM_API_HASH` build env + real harness. Shell exports none; harness `.env` holds creds but the audit found **0 sqlite session rows**. Never fake it (`a342af06`).
- **Proxy tunneling** — **VERIFIED IMPLEMENTED 2026-09-21**: `src/Core/MTProto/Transport/StreamSocket.php` has full `connectViaProxy` + `httpTunnel` (HTTP CONNECT) + `socks5Tunnel` (RFC 1928, user/pass + no-auth, domain and IP bind replies), TLS applied to the tunneled stream not the proxy hop, missing host/port falls back to direct (`f64b3da2`, 09-16/18). `verbatim-report.md` + old AGENTS.md "inert @todo" lines were **stale** — corrected in AGENTS.md this pass.
- **Deep MTProto PSR-3 wiring** — **VERIFIED 2026-09-21**: `LoggerInterface` threaded through `Client`, `PlainConnection`/`EncryptedConnection`, `StreamSocket`, `FrameCodec`, `AuthKeyFactory` (`e531f346`, `54ba2118`, `e8562508`, `0fb20111`, 09-16). The OLD "next extension point, not yet wired" statement was **stale** — corrected in AGENTS.md this pass.
- **PSR-7/17 not used** (design): illuminate/http is the Laravel HTTP seam; MTProto is raw TCP. **Layer 227 wire vs 229 schema** — intentional, never "fix". **`tgweb-patches/0002`** JSON transport permanently shelved (design only).
- Generated-artifact paths in AGENTS.md drifted (`schema/…`, `generated/**` vs actual `src/Schema/…`; generated models in `src/Schema/Generated/` + `src/Teleframe/Mirror/Models/`) — **fixed in AGENTS.md 2026-09-21 management pass.**

## 6. Next steps / path forward

From the three `2026-09-21-*` handoffs:

1. **Wave D live bake (C7)** — the only remaining verbatim ask (2026-09-17: "let it connect to our system … see the accounts in action"). When the operator supplies `TELEGRAM_API_ID`/`TELEGRAM_API_HASH`: run `bin/build-tgweb.sh`, bake the dist, verify end-to-end against the real harness, author the second **binary** bridging patch (NOT JSON, preserving the `0001` getDC hook), then finish the tgweb patch to the `account:{id}:updates` / relay endpoints.
2. **Goal-chain rule** (verbatim 2026-09-20): on completion re-read `.brain/verbatim.md` tail, extract the next goal, and continue; keep `.brain/verbatim-coverage.md` + `.brain/verbatim-report.md` current.
3. Confirm/close the proxy + deep-PSR-3 **[UNVERIFIED]** items above.
4. **Operator-gated infra** (not CI): MinIO `127.0.0.1:9010`, RabbitMQ `tstore.upload`, Temporal `127.0.0.1:7233`.
