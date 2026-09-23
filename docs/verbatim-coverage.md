# Verbatim Coverage Ledger — teleframe

Maintained per the verbatim-goal-anchoring skill. Sources searched 2026-09-20 during the rebuild (`ses_f42066417` continuation) and the completion wave (V1–V4 audit + F content-fix). Status: `done` (extracted), `empty` (no user content), `mirror` (duplicates of opencode.db, no extra content), `n/a` (not applicable), `unsalvageable` (referenced but no retrievable body).

## 1. Source inventory

| Source | Location | Status | Notes |
|---|---|---|---|
| opencode main sessions (canonical) | `~/.local/share/opencode/opencode.db` | done | 66 core teleframe/tgweb sessions in the teleframe dirs (55 in `projects/teleframe`, 1 `teleframe-psr3`, 1 `teleframe-automation-6-run-47`, 9 `teleframe-automation-7-run-48`; 6762 msgs / 29223 parts), PLUS 5 teleframe-origin main-agent sessions: `ses_f9ab17d2d` (`/home/me`, 2026-09-03), `ses_f948ee367` (`projects/tele`, 09-04→09-09), `ses_f7a16fc6` (`projects/tele`, 09-09), `ses_f79ac6da8` (fork of f7a16fc6, 09-09), `ses_f41d0a883` (`projects/teleframe`, 09-20). 282 verbatim entries 2026-09-03 → 2026-09-20 (16 days); 284 with the 2026-09-22 live session (17 days). |
| opencode subagent sessions | same db | excluded | agent `general`/`explore`/`goal-verify` dispatch prompts + reports are agent-authored, not user verbatim (ruling §5). |
| repo-side vision verbatim | `docs/verbatims/teleframe-vision.md` | done | raw framework-vision text, committed `6be43eb5` (2026-09-13); referenced, not duplicated. |
| codeg classic | `~/.local/share/codeg/codeg.db` | mirror | mirror-only db (no message table). 11 conversations bound to teleframe folders (8 `teleframe` + 1 `psr3` + 1 `automation-6` + 1 `automation-7`; the 2 largest ids 247/248 hold 164/220 msgs); their `external_ids` point at opencode.db sessions — duplicates of the canonical source, ZERO unique verbatim. |
| codeg app | `~/.local/share/app.codeg/chat-sessions/` | empty | only `.opencode/goals` scaffolding in one 2026-09-06 session dir; no teleframe transcripts. |
| opencode CLI sessions (`cli-*`) | opencode stores / Nowledge Mem index | unsalvageable | ids `1789895551-6a674f`, `1789895619-6a674f`, `1787960154-477473` survive only as residual keywords inside the Nowledge Mem LanceDB index; no session body is retrievable from any store. |
| other AI-tool stores | `~/.claude`, `~/.codex`, `~/.cursor`(+server), `~/.gemini`, other top-level `~/.local/share/*.db` | empty | existence scan 2026-09-20: no file containing `teleframe` (claude holds no persisted content; live lock observed on teleframe-psr3 only). |
| in-repo `.agent-data/`, docs | `teleframe/.agent-data/`, `docs/` | n/a | no chat transcripts; `docs/verbatims/` holds only the vision doc; `docs/verbatim/` is this ledger's own output (16 day files). |
| ancestor-era repos | `projects/tele` (64 sess), `projects/teleproto` (145), `MadelineProto` (88), `telegram-client` (1) | excluded | separate-repo history predating the teleframe origin (see ruling §5). |

## 2. Per-day coverage

| Date | Sessions | Verbatim entries | Status |
|---|---|---|---|
| 2026-09-03 | 1 | 2 | done (origin: combine teleproto/telegram-client) |
| 2026-09-04 | 1 | 9 | done (package decomposition) |
| 2026-09-05 | 1 | 3 | done (engine extraction) |
| 2026-09-06 | 1 | 16 | done (teleframe naming + merge) |
| 2026-09-07 | 1 | 34 | done (teleclient→teleframe merge) |
| 2026-09-08 | 1 | 10 | done (consolidation / git discipline) |
| 2026-09-09 | 3 | 53 | done (app-core design; 11+15+27 across 3 sessions incl. fork #2) |
| 2026-09-12 | 1 | 2 | done |
| 2026-09-13 | 6 | 29 | done (2 agent dispatch prompts removed) |
| 2026-09-14 | 1 | 41 | done (2 pty_exited control blocks removed) |
| 2026-09-15 | 3 | 20 | done |
| 2026-09-16 | 1 | 23 | done (8 pty_exited blocks removed) |
| 2026-09-17 | 1 | 1 | done |
| 2026-09-18 | 1 | 2 | done (4 pty_exited blocks removed) |
| 2026-09-19 | 1 | 1 | done |
| 2026-09-20 | 3 | 36 | done — appends while the day is ongoing |
| 2026-09-22 | 1 | 4 | done — 4 entries (singleton-handler constraint; Redis-two recon + company-account vision → Cycle 4 §2d; Laravel-session read-only scoping → Cycle 6; "429 is upstream, always full power" process directive, recorded in docs/verbatim/2026-09-22-*.md) |

## 2c. 2026-09-20/21 control-layer chain ("sit in the middle") — relay seam

The verbatim 2026-09-20 tail ("the fact is we are sittign in the middle of
telegram an dowrld …") plus the goal-chain rule ("when one goal is done you
shold not stop it the verbatim contains the next goal you should only change
the goal and continue") drive a second decomposition — the Control/relay lane:

| # | Chunk | Status |
|---|---|---|
| C1 | Obfuscated2 relay transport terminal (`RelayServer`, Wire-spec proxy inert; `RelayListener`/`RelayCommand` daemon terminal) | done ✓ 2026-09-20 Wave 2 contiguous jump + `c8fd1d38` |
| C2 | Observe/modify/filter onion + per-account lazy `AccountRelay` (`RelayFilter`/`RelayPipeline`, filter onion shared on both legs) | done ✓ (Wave 2 + Wave-C package) |
| C3 | Update-stream bridge (bus → INBOUND relay message) | done ✓ (`AccountUpdateStream`) |
| C4 | Wave-C shape #2 — patched client WS/HTTP transport bridges into `EncryptedConnection` with a managed vault session: `RelayTerminal` (transport terminal, OUTBOUND dispatch → RPC reply as INBOUND, lazy scope) + `RelayFrameDialBridge` (seats managed vault `SessionData` behind a lazily-dialed `EncryptedConnection`, `withFramePump()`, `swapScopeResolver()` multi-account switch) | done ✓ 2026-09-21 `8c9f1a6e` |
| C5 | Multi-account = swap the scope resolver behind the ticket (`RelayFactory::terminalFor` shares one lazy resolver with the filter onion) | done ✓ 2026-09-21 `8c9f1a6e` |
| C6 | Client-in harness connective (teleframe-app path-repo consumer, `tgweb-patches` getDC hook, `RelayPresenceController`) | done ✓ (`531c6a23` pins the harness; presence API) |
| C7 | Wave D — live bake + second tgweb patch (needs `TELEGRAM_API_ID`/`HASH` build env) | DONE ✓ 2026-09-21 live against real Telegram (see Wave-D bake evidence): anonymous dial OK (handshake `getNearestDc` 149.154.167.51:443, DC 2), authorized dial `users.getFullUser` self identity **1724372757 / Ana / @ShareYourLinkManager / self:1** via seed + daemon-config paths, **REAL ACCOUNT ACTION** `sendMessage`→Saved Messages **message_id=101074** (406ms) then `getHistory` read-back shows **id=101074 "ping" top of the real chat**, production relay seam leases dc=1 userId=1724372757 with real EncryptedConnection surface, harness GET `/teleframe/relay/bridge` → `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`, GET `/tg` serves built telegram-tt (200, 30/30 assets, no broken refs), **RELAY TERMINAL SHIPPED**: tgweb rebaked to dial `ws://127.0.0.1:8766/apiws` (worker `worker-CjYj1bZI.js`, api creds baked, zws now fallback), `teleframe:relay --socket=websocket` on 8766 upstream `149.154.175.53:443`, and a genuine engine-built obfuscated2 client THROUGH the relay got **`resPQ` 0x05162463 back from the real DC** (upstream `0xef` init fix in RelayCommand + RelayServer/WebSocketRelayServer default resolvers). code seam `bb0142eb`. **Open leg:** browser client `/tg` login still stock (human QR/phone one scan away on our now-real path; vault-scope session-injection terminal is the documented future seam) — exact path in verbatim-report. |
| C8 | Wave E — presence-switch UX (presence feed onto `account:{id}:updates` + `RelaySwitchController`/`RelayActiveAccount` switch + `RelayAccountsCatalog` switch menu; provider-bound `PresenceFeed`; `bridgeFor()`/`lazy()` client-in connective) | done ✓ 2026-09-21 (this wave, commit after `8c9f1a6e`) |

Legal byte-blocks per the 2026-09-20 directive arrive latest in this file (and
its by-day copy), commit-by-commit per the goal chain.

## 2b. 2026-09-20 storage directive (codeg session, ~14:30 UTC) — NEW chain

The new verbatim (docs/verbatim.md tail) decomposes into these chunks:

| # | Chunk | Status |
|---|---|---|
| S1 | Backup→Store: archiving capability (post data to TG for later use elsewhere) | done ✓W6/W7 (StoreService put/get, `teleframe:tstore`) |
| S2 | Per-file visibility: sealed (password) OR raw (no password) | done ✓W1/W6 (StreamSealer, `--mode raw\|sealed`) |
| S3 | Data-channel kind: index Telegram final hashes of media (file_reference/unique_id + our sha256) | done ✓W3/W6/W9 (tf_store_media, index walk, live listener, `archiveMessageMedia`; content sha256 lazy) |
| S4 | File posts carry pretty-printed JSON metadata as markdown (spottable in Telegram) | done ✓W1 (TFSTORE1 marker + fenced pretty JSON) |
| S5 | Channel registry structures pushed so any fresh login rediscovers data/backup channels | done ✓W1/W2/W6 (ChannelRegistry, sync) |
| S6 | Channel-as-bucket MinIO hot cache: fetch TG → MinIO fast delivery, evict cold, API intact, separate from Laravel storage | done ✓W4 (MemoryHotCache/MinioHotCache, TTL+LRU prune, fail-soft) |
| S7 | Laravel facade like Filesystem but Telegram-backed | done ✓W7 (`TStore` facade, `Teleframe::store()`) |
| S8 | 4 GiB chunk manager (Telegram exact cap) | done ✓W1/W2 (ChunkPlanner 512 KiB parts, premium 4 GiB / free 2 GiB) |
| S9 | Upload queue or no-queue; RabbitMQ queue (baremetal) | done ✓W5 (SyncUploadQueue + AmqpUploadQueue, tstore.upload) |
| S10 | Temporal schedules (baremetal) | done ✓W8 (SchedulePublisher seam + NullSchedulePublisher bound; TemporalSchedulePublisher in agent D wave) |
| S11 | Update-handler substrate + single-shot Telegram usable for all of it | done ✓W6/W7/W9 (StoreService handler helper, CLI one-shot, `UpdateStoredTstoreListener`; single-shot semantics proven by test) |
|

## 2d. 2026-09-22 company-account directive (live main-agent session, ~23:xx UTC) — NEW chain

The 2026-09-22 verbatim (docs/verbatim.md tail, 2 entries: the singleton
constraint; the Redis-two recon + "handle a telegram account for the rest of a
compnay" vision) decomposes into these chunks:

| # | Chunk | Status |
|---|---|---|
| H1 | HandlerRegistry singleton — one table per process (`HandlerRegistry::instance()`), Laravel binding delegates, late `on()`/`onMessage()` registrations hot (dispatch reads the table live) | done ✓ Cycle 4 (composer verify 1367, smoke exit 0) |
| H2 | Redis-two recon — the 2026-09-14 routing layer IS the real-time listen/ignore control (`tg:bus:reload`, `tg:routing:rules:{account}` hash, `UpdateRouter` cache-first / DB fallback, `RoutingEventGateway`, `RoutingSettingsObserver` → `RoutingSettingsChanged`) | done ✓ Cycle 4 |
| H3 | Redis-two seam proof — `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php`: cache reaches the daemon ingest seam (fresh mode after refresh, no DB hit — spy), null-cache BC path routes from DB truth | done ✓ Cycle 4 (phpunit 1376 OK) |
| H4 | Company-account observe/react surface — `Teleframe::observe()`/`ignore()`, `docs/handlers.md` §6, `tests/Handler/ObserveApiTest.php` | done ✓ Cycle 4 |
| H5 | Account/bot lifecycle hot events — `tf_accounts` registry + `TfAccount` + migration, `AccountLifecycleObserver` (`AccountAdded`/`AccountRemoved`/`BotAdded` + best-effort `tg:bus:reload` kind 'accounts' publish), `tests/Control/AccountLifecycleObserverTest.php` + `tests/Laravel/Models/TfAccountTest.php` | done ✓ Cycle 4/5 |
| H6 | Live daemon re-seat on `tg:bus:reload` 'accounts' — mutable worker set, zero restart | done ✓ Cycle 5 (item 1) — `src/Teleframe/Daemon/Daemon.php` mutable seat set (`seat`/`unseat`/`seatedIds`), `DaemonCommand::reseatAccounts()` per-rotation diff (`planReseat`), `tests/Control/DaemonLiveReseatTest.php` 6 tests; `session_ref → SessionData` resolver `@todo` remains |
| H7 | Redis-two LIVE hot-reload proof against a running daemon | done ✓ Cycle 5 (item 3) — `tests/Ingest/HotReloadLiveTest.php` (live-gated `TF_REDIS_TWO_LIVE=1`) + `bin/live-hot-reload-proof.php` PASS 15 assertions against real Redis; evidence `docs/evidence/2026-09-22-redis-two-live-proof.md` |

Total: **284 entries, 17 message-days** (2026-09-03 → 2026-09-22), all byte-verified against the DB (zero diffs after the F fix pass).

## 3. Fork / duplicate sessions

- `ses_f79ac6da8ffezUnmLsR9DjrpBV` — fork #2 of `ses_f7a16fc6` ("app core design", 2026-09-09) with 27 real user parts; stored as its own entries (non-duplicate content). No byte-identical fork sets exist; 28 same-text repeats in the corpus are distinct DB rows at distinct timestamps (genuine re-sends).
- Lineage handled by the origin extraction: `ses_f948ee367` (long-running `projects/tele` build session) spans 09-04→09-09 and was split per UTC day; fork #2 above overlaps it on 09-09 — entries kept separately, dedupe (ts,text) applied.

## 4. Resume-attempt sessions

- `ses_f41d0a883ffen5qffhDJWVPN6G` (2026-09-20, goal) — "Resume session ses_f42066417…"; real verbatim entries kept inline (incl. the 10:07–10:17 and 12:55 turns).
- `ses_f42066417ffeCCWIS4k5rvS4Vt` (2026-09-20, goal) — the broken session; its guidance "when one goal is done you should not stop it the verbatim contains the next goal you should only change the goal and continue" is the active goal-chaining rule (2026-09-20).

## 5. Ruling

- Verbatim = user (role=user) text parts of main-agent sessions (`build`/`goal`/`codeg`) for this repo, across ALL teleframe/tgweb-relevant directories plus the teleframe-origin sessions (the `/home/me` origin and `projects/tele` sessions that birth the repo), stored byte-for-byte (spelling untouched, per user rule). Pasted skill documentation inside user messages is kept inline — it is user-supplied context.
- **DB text is authoritative**: CRLF and all bytes are preserved exactly; entries are never normalized or re-stamped from memory.
- Subagent dispatch prompts (agent `general`/`explore`/`goal-verify`) are agent-authored → excluded. On 2026-09-20, 2 such prompts that had slipped into the 09-13 file were removed.
- `synthetic:true` parts (goal-plugin auto-continuations, compaction notices) are control-plane text → excluded. On 2026-09-20 the 14 `<pty_exited>` process-exit control blocks (with their `Use pty_read…` hints) that had slipped into 09-14/16/18 were removed — they are machine text, not user words; the CRLF fidelity issue they carried is dissolved by removal.
- Duplicate parts (same timestamp+text) within a session are stored once.
- Ancestor-era sessions (`projects/tele` beyond the 4 origin sessions, `projects/teleproto`, `MadelineProto`, `telegram-client`) are archived-repo history, not this repo's verbatim → excluded; recorded in §1 for transparency. Re-opening them is a possible future extension if the operator asks for the pre-teleframe era.
- `cli-*` handoff sessions are unsalvageable (no body in any store) → excluded with cause.
- Extraction is reproducible: `bin/build-verbatim-teleframe.py` (committed 2026-09-20) re-generates the full set; ongoing sessions append to the current day's file.