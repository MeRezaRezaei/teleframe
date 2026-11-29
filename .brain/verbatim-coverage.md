# Verbatim Coverage Ledger — teleframe

Maintained per the verbatim-goal-anchoring skill. Sources searched 2026-09-20 during the rebuild (`ses_f42066417` continuation) and the completion wave (V1–V4 audit + F content-fix). Status: `done` (extracted), `empty` (no user content), `mirror` (duplicates of opencode.db, no extra content), `n/a` (not applicable), `unsalvageable` (referenced but no retrievable body).

## 1. Source inventory

| Source | Location | Status | Notes |
|---|---|---|---|
| opencode main sessions (canonical) | `~/.local/share/opencode/opencode.db` | done | 66 core teleframe/tgweb sessions in the teleframe dirs (55 in `projects/teleframe`, 1 `teleframe-psr3`, 1 `teleframe-automation-6-run-47`, 9 `teleframe-automation-7-run-48`; 6762 msgs / 29223 parts), PLUS 5 teleframe-origin main-agent sessions: `ses_f9ab17d2d` (`/home/me`, 2026-09-03), `ses_f948ee367` (`projects/tele`, 09-04→09-09), `ses_f7a16fc6` (`projects/tele`, 09-09), `ses_f79ac6da8` (fork of f7a16fc6, 09-09), `ses_f41d0a883` (`projects/teleframe`, 09-20). 284 verbatim entries 2026-09-03 → 2026-09-20 (16 days); 289 with the 2026-09-22 live sessions (17 days). |
| opencode subagent sessions | same db | excluded | agent `general`/`explore`/`goal-verify` dispatch prompts + reports are agent-authored, not user verbatim (ruling §5). |
| repo-side vision verbatim | `.brain/verbatims/teleframe-vision.md` | done | raw framework-vision text, committed `6be43eb5` (2026-09-13); referenced, not duplicated. |
| codeg classic | `~/.local/share/codeg/codeg.db` | mirror | mirror-only db (no message table). 11 conversations bound to teleframe folders (8 `teleframe` + 1 `psr3` + 1 `automation-6` + 1 `automation-7`; the 2 largest ids 247/248 hold 164/220 msgs); their `external_ids` point at opencode.db sessions — duplicates of the canonical source, ZERO unique verbatim. |
| codeg app | `~/.local/share/app.codeg/chat-sessions/` | empty | only `.opencode/goals` scaffolding in one 2026-09-06 session dir; no teleframe transcripts. |
| opencode CLI sessions (`cli-*`) | opencode stores / Nowledge Mem index | unsalvageable | ids `1789895551-6a674f`, `1789895619-6a674f`, `1787960154-477473` survive only as residual keywords inside the Nowledge Mem LanceDB index; no session body is retrievable from any store. |
| other AI-tool stores | `~/.claude`, `~/.codex`, `~/.cursor`(+server), `~/.gemini`, other top-level `~/.local/share/*.db` | empty | existence scan 2026-09-20: no file containing `teleframe` (claude holds no persisted content; live lock observed on teleframe-psr3 only). |
| in-repo `.agent-data/`, docs | `teleframe/.agent-data/`, `docs/` | n/a | no chat transcripts; `.brain/verbatims/` holds only the vision doc; `.brain/verbatim/` is this ledger's own output (25 dated files through 2026-09-25). |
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
| 2026-09-20 | 3 | 38 | done — appends while the day is ongoing (4 sessions incl. codeg storage directive) |
| 2026-09-22 | 1 | 5 | done — 5 entries across 2 files: singleton-handler constraint; Redis-two recon + company-account vision → Cycle 4 §2d; Laravel-session read-only scoping → Cycle 6; "429 is upstream, always full power" process directive, recorded in .brain/verbatim/2026-09-22-*.md; senior-inspection requirement (inspection-cycle origin) → Cycle I |
| 2026-09-23 | 1 | 1 | done — fix-wave completion + merge + re-scan (request #3) → Cycle 7 |
| 2026-10-11 | 2 | 4 | done — see §10. 35 main sessions existed that day; 45 user-role parts; only 4 carried operator words |
| 2026-10-12 | 3 | 26 | done — see §10. 47 main sessions existed that day; 76 user-role parts; only 26 carried operator words |
| 2026-10-13 | 82 | 30 | done — see §11. 124 user-role parts; 30 carried operator words |
| 2026-10-14 | 6 | 6 | done — see §11. 17 user-role parts; 6 carried operator words |
| 2026-10-15 | 87 | 62 | done — see §11. 197 user-role parts; 62 carried operator words |
| 2026-10-16 | 57 | 50 | done — see §11. 123 user-role parts; 50 carried operator words; 8 of them only reachable after the repo-moved-home fix |
| 2026-10-17 | 71 | 63 | done (snapshot at 22:45 UTC; the day was still running) — see §11. 145 user-role parts; 63 carried operator words |
| 2026-10-21 | 1 | 1 | done — add proxy support to teleframe (WEB proxy, tdesktop-web-proxy-bridge-v1) |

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

The new verbatim (.brain/verbatim.md tail) decomposes into these chunks:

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

The 2026-09-22 verbatim (.brain/verbatim.md tail, 2 entries: the singleton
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
| H7 | Redis-two LIVE hot-reload proof against a running daemon | done ✓ Cycle 5 (item 3) — `tests/Ingest/HotReloadLiveTest.php` (live-gated `TF_REDIS_TWO_LIVE=1`) + `bin/live-hot-reload-proof.php` PASS 15 assertions against real Redis; evidence `.brain/evidence/2026-09-22-redis-two-live-proof.md` |

Total: **290 entries, 18 message-days** (2026-09-03 → 2026-09-23), all byte-verified against the DB (zero diffs after the F fix pass).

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
## 6. 2026-09-24 additions (5 new verbatim blocks, 1 message-day)

| # | Chunk | Status | Ruling |
|---|---|---|---|
| N1 | 2026-09-24 "follow ALL verbatims" directive (`.brain/verbatim/2026-09-24-follow-all-verbatims.md`) | done (active) | Already operational: every goal-making point reads the FULL archive (all 25 dated files + directives), never only the last |
| N2 | 2026-09-24 CI-via-gh directive (`.brain/verbatim/2026-09-24-ci-gates-via-gh.md`) | done (superseded 2026-09-25) | At creation: long gates dispatched to `.github/workflows/run-tests.yml` via `gh workflow run` + async poll; workflow had workflow_dispatch + regen-idempotence. **Superseded 2026-09-25 by the user's GitHub→GitLab switch (Directive D):** that workflow was deleted in `56b40abe` and `.gitlab-ci.yml` is the live config; GitLab runs remain credit-deferred by user decision, local gates carry the truth meanwhile. |
| N3 | 2026-09-24 release scope (`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`) | **all 5 areas landed 2026-09-24/25** (status repaired 2026-09-25) | FIVE deliverable areas for "a version of this package to be ready": **(1) notification/logger core — LANDED** — extraction #10 returned it as the Cycle 10 mission, appended to `.brain/verbatim-goals.md` (Cycle 10, `[x]`): topics as log levels, queue-backed, constraint/premium-aware, context+file split with browser-renderable files, facade send pipeline, missing-update/backup watchdog via temporal schedule; **(2) telegram-as-permanent-backup-store — LANDED** — TStore waves 1-9, acceptance S1-S11 all ✓ (commit `506f5bc7`, 4 GiB chunks, password, index management, hot/cold media-hash reuse), then the Cycle-11 remainder delivered what grep proved missing: DB dump surface + `tstore.backup` schedule default + `backup.missing` watchdog (wave 1 `9f71e3dc`) and channel/group non-bot targets + restorer + prune + Temporal seam (wave 2 `c3435efd`, CI green); laravel db dump on schedules ✓; **(3) ANY telegram activity via MTProto calls, user + bot — LANDED (engine core, hardened 2026-09-25)** — this area is the package's spine rather than a separate cycle: raw `Client`/`EncryptedConnection`/`TL` call path, `Methods` fluent groups and `Laravel\Services\TeleframeClient` (`user`/`fromSession`/`bot`/`botMtproto`) are shipped, and extraction #10–#13 mapped areas 1, 2, 4, 5 only (area 3 never became a separate goal because no gap was found); the 2026-09-25 fix wave hardened exactly this path (batch rpc_error drain-before-raise, skip-with-cap for strays, `StreamSocket` verifyPeer pin, `TLSerializer`/`TLDecoder` bounds) and `composer verify` pins it with 1977 tests including the real crypto/TL suites; **(4) telegram passport login for laravel users — LANDED** — Cycle 13 waves A-C (`52fdd343`, 86 tests/405 assertions, real RSA-OAEP + AES-256-CBC + SRP), checkbox repaired 2026-09-25; **(5) bot/user app framework — LANDED (release blocker closed)** — Cycle 12 wave 1 `723b367c` shipped the 11-class app-definition surface + `Facades/TelegramApp` + `Teleframe::app()` + `teleframe:app` command, CI `36067956356` SUCCESS: respond-to-updates through the shipped handler pipeline, scheduled calls on the SchedulePublisher seam, ONE facade. Waves 2-3 (farms, hot-reload, `TemporalAppScheduler`, `AppAiBridge`) are EXPLICIT in-plan follow-ups recorded as "NOT new goals" (`.brain/verbatim-goals.md` Cycle 12 §W2/W3) and were correctly NOT fabricated as delivered — verified absent on disk 2026-09-25. Cycle 9 (data core metamodel, `[x]`) is the foundation it builds on. |
| N4 | 2026-09-24 security directive (`.brain/verbatim/2026-09-24-security-directive-no-session-in-client.md`) | done (active) + **archive leak remediated 2026-09-25** | Ruled Cycle 8a (endpoint-issued per-user sessions): the real Telegram session string must NEVER reach the client; each Laravel user gets a SEPARATE NEW session at OUR endpoint (browser↔relay DH), middleware layers enforce. Supersedes the Cycle-8 seeded-session approach. **SEC-1/2 (2026-09-25):** the rule had been broken by the archive itself — a real 1080-char session string in a pasted SQL error at `.brain/verbatim/2026-09-14-...md:83,94`; redacted in place (marker + provenance note) and `bin/scan-credentials.php` (in `composer verify` + GitLab `guard` stage) now fails the build on any committed session-shaped blob. **SEC-3 remains user-gated:** session revocation in Telegram + history purge of the 2 reachable blobs. |
| N5 | 2026-09-24 separation of concerns (`.brain/verbatim/2026-09-24-separation-of-concerns-package-vs-laravel.md`) | done (active) | Ruled Cycle 8b: two apps — the Laravel app owns login + user-gating; the package rides the universal Laravel auth middleware and generates only the per-user MTProto-style session; app policies attach AFTER the package's MTProto network layer |

Total: **295 entries, 19 message-days** (2026-09-03 → 2026-09-24).

## 7. 2026-09-25 addition (archive-completeness directive)

| # | Chunk | Status | Ruling |
|---|---|---|---|
| N6 | Full-power review, crash restart, Redis backup-lock ruling, GitHub→GitLab CI switch, CI deferral, fix-everything, usage docs, and verbatim completeness (`.brain/verbatim/2026-09-25-full-power-review-fix-gitlab-ci-and-verbatim-completeness.md`) | done (verified) | Eight raw user directives are stored in the dated file and in the `.brain/verbatim.md` raw block; derived meaning is explicitly labeled and is not counted as user text. |

Total: **303 entries, 20 message-days** (2026-09-03 → 2026-09-25).

Independent archive check (2026-09-25): 25 dated files existed then, all with index rows. **Superseded by §8: the archive now holds 31 files (21 generated + 10 curated), 548 entries, 21 message-days.** One row was not concrete: `2026-09-24-notification-logger-backup-and-bot-framework.md` showed Entries = 0 because it stores text unquoted; `entry_count()` now counts structurally and cannot report 0 for a file holding text. Remaining unchecked browser-E2E goals are explicitly user-owned in `.brain/verbatim-report.md`; they are not missing archive entries.

## 8. 2026-09-25 extractor repair + self-hosted CI seam (Cycle 15)

The ledger above was written against the old extractor. Cycle 15 changed what
"covered" means, so the numbers and the purity ruling are restated here.

### 8a. What changed in the extractor (`bin/build-verbatim-teleframe.py`)

| Change | Why | Evidence |
|---|---|---|
| Cumulative aggregate (`.brain/verbatim.md` = index + every day, chronological) | The old file was a rolling index + latest-day copy, so it broke the "never rolling latest-only" invariant and hid 2026-09-25 entirely | 21 days, 548 entries appended in order; days demoted to H2 under one H1 |
| Index row per **curated** file as well as per extracted day | 10 curated files had no index row, so they were invisible to the "index every verbatim" rule | 21 day rows + 10 curated rows; curated counts computed as quoted blocks minus the `> Source:` block |
| STRUCTURAL subagent filter `s.parent_id IS NULL` + dispatched-task metadata sessionIds | The old filter was an agent-NAME allow-list, so any subagent lane named `goal` leaked its dispatch prompt into the archive as user text | Both sources resolve to the same 3,282 sessions across 19 agent lanes |
| CONTENT markers for the plugin's **parentless** fan-out sessions | The goal plugin creates parentless `agent='goal'` sessions whose only user part is a prompt this agent wrote; no structural field separates them (verified: the human's message and a dispatch prompt are both `role=user` text parts with the same part/message key shape) | 148 parts dropped, every one listed with session id, timestamp, reason and first line in `.brain/verbatim/.agent-text-review.md` |
| `redact()` on every extracted text | A regeneration used to re-commit the SEC-1 credential; the rule was documented but not enforced on the write path | base64-shaped runs ≥ `VERBATIM_MIN_RUN` (200) replaced by a sha256-prefixed marker before disk; the value is never printed |
| Blank quote lines render `>`, and `.gitattributes` marks the archive `-whitespace` | The archive must be byte-for-byte: the user's own trailing spaces are content, and `git diff --check` must not "fix" them | `git diff --check` clean, exit 0, with the raw bytes preserved |

### 8b. No information lost

The 2026-09-20 regeneration dropped 38 lines of agent-authored "harness app
FACT" prose that had been misfiled inside a verbatim day file. It is preserved
at `.brain/verbatim/2026-09-21-harness-app-fact.md`, headed **NOT VERBATIM —
relocated agent note**, and indexed as such. The verbatim text it sat next to
is preserved independently: the GDPR storage directive it followed is still in
`2026-09-20-verbatim-history-rebuild-and-control-layer.md` under its properly
attributed session.

### 8c. Current totals

Total (as measured on 2026-09-25, **superseded by §11** — the archive has grown
five days and three files since): **548 canonical entries, 91 session groups, 21
message-days** (2026-09-03 → 2026-09-25) across 21 generated day files, plus
**10 curated files** = 31 files, all 31 carrying an index row in
`.brain/verbatim.md`.

The pre-repair figure of 634 included 148 agent-authored parts and is retired;
303 was the curated-only count and never counted the DB-derived days.

### 8d. N2 ruling superseded (CI is self-hosted GitLab)

N2 above records the GitHub Actions path. The user's 2026-09-25 directive
("i provided glab comamnd line and codeg mcp to my gitlab both the same place
for doing ci things its our self hosted way insted of github limitations")
replaces it: CI is the self-hosted GitLab at `gitlab.pubg-sell.ir`, reached
through the `glab` CLI and the codeg `gitlab` MCP. GitHub's limits are not the
constraint, so the GitHub billing block is retired as a blocker.

Measured 2026-09-25: host **up** (`/api/v4/version` → 401, not the old 503);
`glab` configured but its **token is invalid**; the codeg `gitlab` MCP is
**not connected** (`client not connected (state: Error)`); `git ls-remote`
over https → 128 not-found/no-permission, over ssh → hangs. So the remaining
blocker is **authentication**, owner-actionable, and it is not a code or
config problem: `.gitlab-ci.yml` is well-formed (4 stages, 5 jobs) and its
steps were each run locally green — `composer validate --strict` exit 0,
credential guard clean over 4,483 tracked files, `bin/regenerate` idempotent
(two runs, identical trees).

## 9. 2026-09-25 — Master-goal incident + the archive's own near-miss (Cycle 15c)

| # | Chunk | Status | Ruling |
|---|---|---|---|
| N7 | "its time to do set super goal and doing the verbatims" (the Brain skill document, pasted in full) | done (verified) | Two things happened. (1) **Step-0 gate INCIDENT**: the master goal was `paused` (user interruption) while the stop condition was unmet — 0 consecutive empty extractions, 3 goals queued. Diagnosed, privacy gate run first (`isPrivate: true` → `.brain/` tracked, NOT gitignored), goal re-asserted, cycle continued. (2) **The directive exposed a real defect**: the extractor would have dropped this very message, because the pasted Brain document was in `AGENT_SKILL_DOC_HEADERS` as an unconditional "agent dispatch body" marker. Fixed with a structural tie-breaker — those markers now apply only in a **one-user-part** session, which is what a dispatch session is. Parts dropped 148 → 126, entries 548 → 574, leak scan across `.brain/verbatim/` still returns zero dispatch prompts. |

**Why §9 matters more than a normal ledger row:** the archive's failure mode is not
"too noisy", it is "silently loses the user's words". This cycle found the
extractor about to do exactly that, on the message that said "doing the
verbatims". Every exclusion therefore stays auditable in
`.brain/verbatim/.agent-text-review.md`, and the ambiguous cases (a pasted
document, a bare instruction line) are decided by session structure rather than
by a string list that rot.

## 10. 2026-10-12 — extraction pass closing the 2026-10-11 / 2026-10-12 gap

**What the gap was.** The cumulative archive and the per-day index both stopped
at **2026-10-10**. Two working days (2026-10-11, 2026-10-12) of real operator
speech were never extracted, even though the sessions existed and the source DB
was reachable. A single curated quote from 2026-10-12 had been captured out of
band (`2026-10-12-two-repo-git-flow.md`) but was never indexed in either table
of `verbatim.md`, and no day section existed for it.

**Volume measured, not assumed** (from `~/.local/share/opencode/opencode.db`,
`session.directory LIKE '%teleframe%'`, `message.data.$.role='user'`,
`part.data.$.type='text'`):

| Day | main sessions | user-role text parts | operator-word entries stored |
|---|---|---|---|
| 2026-10-11 | 35 | 45 | 4 |
| 2026-10-12 | 47 | 76 | 26 |

The ratio is the point: on these two days the overwhelming majority of
`role=user` parts are **agent-authored lane briefs** written by the orchestrator,
not operator speech. Storing raw `role=user` would have made the archive mostly
dispatch prompts. The §5 ruling already excludes these; this pass applied it
mechanically.

**Classification actually used** (extractor: `/tmp/vb/extract.py`, read-only, run
out-of-tree; nothing was added under `src/`):

- Drop a part when, after stripping harness boilerplate, **no operator words
  remain**. Briefs are free-form prose with no fixed opening, so a prefix list
  alone was not sufficient — a lane signature set (`⚠️ SHARED TREE`, `YOU OWN`,
  `Do NOT commit`, `HARD RULES`, `=== YOUR TASK ===`, `delegate_to_agent`, …) is
  applied anywhere in the body as well. This caught one live brief on 2026-10-12
  (18:37:48, "Closing the LAST TWO PRODUCTION PATHS…") that began with an
  ordinary English verb and would have survived a prefix-only rule.
- **Keep** an `[automatic recovery]` part inline **when the operator appended
  words to it**, and drop it when it is pure boilerplate. This matches the
  existing archive convention (10-03 → 10-10 all store the prefix inline).
- **Keep** pasted skill documentation inline with its trailing ask, per §5
  ("Pasted skill documentation inside user messages is kept inline"). Three
  brain-skill pastes on 2026-10-12 carry real asks ("are we done? if not why
  you stoped?" ×2, "find out and fill the verbatims for teleframe project
  here") and are stored in full, not stripped to the ask.
- For the goal-plugin `⚠️ Replacing active goal:` event (2026-10-11 05:29:37),
  both operator goal texts are kept and only the machine footer
  ("Start working toward this goal now…" onward) is dropped. No earlier day
  contained such an event, so this is the first instance and it is recorded here
  rather than silently normalised.

**Cross-directory check.** Non-dispatch user text also exists on these days under
`projects/brain`, `projects/pubg-sell.ir`, `/opt/vpn` and `/tmp/ws-exp/*`. Those
were checked for `teleframe` mentions: every hit was a dispatch prompt for
another repo, or the brain-skill work itself. **No teleframe-scoped operator text
was missed by scoping to the `teleframe` directory.**

**PRE-EXISTING DEFECT FOUND, NOT FIXED — dispatch briefs already in the archive.**
Scanning the existing day files for lane-brief signatures found agent-authored
briefs already stored as if they were verbatim:

| day file | brief-signature lines |
|---|---|
| 2026-10-04-notes.md | 75 |
| 2026-10-05-notes.md | 54 |
| 2026-10-02-notes.md | 19 |
| 2026-09-27-notes.md | 13 |
| 2026-10-03-notes.md | 10 |
| 2026-09-24-notes.md | 8 |
| 2026-10-01 / 2026-09-29 | 4 each |
| 2026-10-08 / 2026-10-10 | 2 each |
| 2026-09-25-notes.md | 1 |

Both new day files score **0** on the same scan. The older files were **left
untouched on purpose**: a correct repair requires re-extracting those days with
the same classifier (their briefs are interleaved with genuine operator text, so
a line-level deletion would risk cutting his words), and that is a separate,
deliberate pass — not something to do silently inside a gap-closing change.
This is the next verbatim task.

## 11. 2026-10-17 — extraction pass closing the 2026-10-13 → 2026-10-17 gap

**What the gap was.** §10 closed 10-11 and 10-12 and nothing moved after it: the
cumulative archive and the per-day index both stopped at **2026-10-12**. Five
working days of real operator speech — 211 entries, including *"is the tests
solved all ?"*, the operator's own question of 2026-10-17 16:44 — were never
extracted, even though the sessions existed and the store was reachable.

**Volume measured, not assumed.** From the opencode store (`mode=ro`),
`session.directory LIKE '%teleframe%'`, `message.data.$.role='user'`,
`part.data.$.type='text'`:

| Day | sessions | user text parts | in extractor scope | synthetic (control-plane) | **kept** | dropped | session groups in the day file |
|---|---:|---:|---:|---:|---:|---:|---:|
| 2026-10-13 | 82 | 124 | 123 | 7 | **30** | 86 | 2 |
| 2026-10-14 | 6 | 17 | 17 | 3 | **6** | 8 | 2 |
| 2026-10-15 | 87 | 197 | 197 | 3 | **62** | 132 | 6 |
| 2026-10-16 | 57 | 123 | 123 | 6 | **50** | 67 | 6 |
| 2026-10-17 | 71 | 145 | 145 | 12 | **63** | 70 | 4 |
| **total** | **281** | **606** | **605** | **31** | **211** | **363** | **20** |

The reconciliation is exact: 605 = 211 kept + 363 dropped + 31 synthetic. The
ratio is the same finding §10 recorded, at the same severity: on these days the
overwhelming majority of `role=user` parts are **agent-authored lane briefs**.
Storing raw `role=user` would have put 363 dispatch prompts into the archive.

**Classification actually used** — now part of the committed extractor
(`bin/build-verbatim-teleframe.py`), not an out-of-tree script:

- **Lane-signature set, matched ANYWHERE in the body, case-insensitively.** The
  six §10 names (`⚠️ SHARED TREE`, `YOU OWN`, `Do NOT commit`, `HARD RULES`,
  `=== YOUR TASK ===`, `delegate_to_agent`) plus the rest of the set as measured
  here (`do not edit`, `read-only`, `Touch NOTHING`, `Touch ONLY`, `exclusive`,
  `Own ONLY`, `own one turn`, `lane node`, `=== YOUR LANE`, `Your full lane
  spec`, `Repo:`, `repo at `, `Every command bounded`, `timeout -k 5`,
  `write ONE file`, `DO NOT SCRAPE`, a lane-name backtick, …). It is **not smaller than
  §10's**: the §10 script is gone from the box, so the set was reconstructed
  from the ledger's own examples and then widened by everything the 606-part
  corpus actually contains. Widening is safe here, narrowing is not.
- **Recovery parts.** `[automatic recovery]` is kept inline (the archive has
  stored it that way since 2026-10-03) **only when the operator appended words to
  it**; 12 pure-boilerplate parts were dropped. Measured across the whole
  corpus, 146 recovery parts carry his words and 392 do not.
- **Pasted skill documentation stays inline with its trailing ask** (§5), decided
  by session structure and not by the string: a pasted document arriving in a
  LIVE conversation is his paste (26 kept here, including 8 copies of
  `# brain-testing` and 2 of `# Verbatim Goal Anchoring`, each with its trailing
  ask); the same markers inside a one-part session are the agent pasting into its
  own lane. This is the §9 incident's tie-breaker, and it matters — a pasted
  brain-skill body contains `delegate_to_agent` and `HARD RULES` itself, so a
  signature-only rule would have eaten it.
- **Goal-plugin `⚠️ Replacing active goal:` events: NONE on these five days.**
  Checked, as §10 asked. The only textual occurrence is *inside* a lane brief
  quoting this ledger, which is a brief and was dropped as one. The rule is
  implemented anyway (both operator goal texts kept, machine footer from
  `Start working toward this goal now…` dropped) and it is what makes 10-11
  reproduce byte-for-byte.
- **Never a subagent dispatch prompt as operator text.** The dispatch prompt for
  *this very pass* (2026-10-17 20:29:08, one-part session, title "Close 5-day
  verbatim extraction gap") was dropped as a lane brief and is listed in
  `.brain/verbatim/.agent-text-review.md`. **Flagged, not hidden:** its wording is
  the operator's own, re-shaped by the dispatcher. The archive's rule is
  authorship-in-session, and §5 forbids filing a dispatch prompt as his text; if
  a later ruling says otherwise, that one entry moves.

**Every drop is auditable, per §9.** `.brain/verbatim/.agent-text-review.md` now
lists **1462** dropped parts (was 846), each with session id, timestamp, reason
and first line. Across these five days:

| reason | parts |
|---|---:|
| `lane-brief:'do not commit'` | 120 |
| `agent-prompt-prefix:'This delegated task was interrupted'` (resume prompt) | 92 |
| `lane-brief:'you own'` | 46 |
| `agent-prompt-prefix:'You are '` | 29 |
| `lane-brief:'lane node'` | 16 |
| `lane-brief:'timeout -k 5'` | 14 |
| `recovery-boilerplate-only` | 12 |
| `agent-prompt-prefix:'READ-ONLY '` | 11 |
| `lane-brief:'⚠️ shared tree'` | 10 |
| `lane-brief:'do not edit'` | 8 |
| `lane-brief:'hard rules'` | 2 |
| `lane-brief:'own only'` | 2 |
| `lane-brief:'read-only'` | 1 |
| *(31 synthetic control-plane parts, excluded in SQL)* | 31 |

**Two scoping defects found and fixed, both measured.**

1. **The repo moved home and the extractor's directory list had not.** All five
   days' `role=user` text was being read from `/home/me/...`; the operator's own
   sessions since **2026-10-16** live in `/home/codeh/Documents/projects/teleframe`
   (147 user parts, 112 sessions). Left as it was, 10-16 lost 8 entries and 10-17
   lost 3 — including *"i noticed the brain skills is not installed and porballbly
   other skills i need you to install them…"*. That directory is now in `DIRS`.
2. **Two other paths match `LIKE '%teleframe%'`** — the literal
   `/home/me/Documents/projects/teleframe</workingdir>` and `/tmp/teleframe`. All
   **7** of their user parts were read: every one is an agent-authored lane brief
   (L1/L2 agent briefs, a `FIX lane` brief). Zero operator words, so both stay
   out, and the fact is recorded rather than assumed.

**Reproducibility, checked rather than claimed.** The extended extractor was run
into a scratch directory and diffed against the committed files:

- **byte-identical** for all 13 previously reproducible day files
  (2026-09-27 → 2026-10-09) and for **2026-10-11**;
- **2026-10-12 differs by exactly one entry, in the safe direction**: this
  classifier KEEPS the 31 KB `# The Brain — Master Autonomous Companion` paste at
  19:10:10 that ends with his own ask — *"we should become ready for version one
  requirements that i said before in verbatims this is your goal"* — which §10's
  script dropped. Keeping it is §5 and §9; the committed file was left untouched.
- `LANE_RULES_FROM = 2026-10-11` scopes every new layer forward, so a full
  re-run cannot silently perform the sibling purity repair below.
- New `VERBATIM_DAYS=YYYY-MM-DD..YYYY-MM-DD` writes only the day files in range
  and refuses to rebuild the cumulative aggregate from a partial day set.

**Day 2026-10-17 is a snapshot, not a closed day.** The pass ran at 22:45 UTC on
2026-10-17; everything the operator said afterwards is absent and must be
appended, per the §5 convention that an ongoing day's file keeps growing.

**STILL OPEN — the sibling purity task, untouched here.** The pre-existing
defect §10 measured is unchanged: 2026-10-04 (75), 10-05 (54), 10-02 (19),
09-27 (13), 10-03 (10), 09-24 (8), 10-01 / 09-29 (4 each), 10-08 / 10-10
(2 each), 09-25 (1) day files still carry agent-authored briefs. The five new
day files score **0** on the same scan. Correcting the old ones requires
re-extracting those days with this classifier, which is a separate deliberate
pass.

**Two operator goal texts are visible in the review file and are NOT in the
archive** — 2026-10-07 07:15:54 (*"Make the teleframe mirror a faithful COPY of
the database Telegram itself designed…"*) and 2026-10-10 19:51:33 (*"Execute the
2026-10-10 verbatim in its stated order: (1) prove the code is logically…"*).
They are goal-plugin events on days extracted before this rule existed, so they
stay out of those files; before this pass they were dropped silently by the SQL
filter, and now they are dropped with a named reason. They belong to the same
re-extraction pass, not to this one.

### 11c. Totals after this pass

- **21 generated day files** (2026-09-27 → 2026-10-17), **1825 entries**.
- **44 curated files**, **1069 entries**.
- **65 files, 2894 entries — and every one of the 65 carries an index row** in
  `.brain/verbatim.md` (measured against the directory, not assumed). Three
  curated 2026-10-17 files that had no row were given one in this pass.
- **43 indexed dates**, 2026-09-03 → 2026-10-17.
- `.brain/verbatim.md` cumulative aggregate: **22 day sections, 1827 entries**
  (1825 generated + the 2 entries of the curated 2026-10-15 section).

---

## 12. Two of the operator's own goal texts are NOT in the archive, and cannot be recovered from this host

Recorded 2026-10-18, goal 46.83. **This is a permanent, unrecoverable loss, not a
task with an owner.** It is written here so that every later reader who counts
entries knows what the count excludes.

### What is missing

Two `role=user` parts, both of them the operator setting a goal in his own words
through the goal plugin:

| when | session | recoverable prefix |
|---|---|---|
| 2026-10-07 07:15:54 UTC | `ses_ef4a1e806ffeRIWkHhesNM0x7F` | `⚠️ Replacing active goal: "Make the teleframe mirror a faithful COPY of the database Telegram itself designed ` |
| 2026-10-10 19:51:33 UTC | `ses_ef4a1e806ffeRIWkHhesNM0x7F` | `⚠️ Replacing active goal: "Execute the 2026-10-10 verbatim in its stated order: (1) prove the code is logicall` |

Both prefixes are cut mid-word: `…itself designed ` and `…prove the code is logicall`.
Neither is in `2026-10-07-notes.md`, nor in `2026-10-10-notes.md`, nor in the
cumulative `.brain/verbatim.md` — measured, `grep -c` returns 0 in all three.

### Why they were dropped

`exclusion_reason()` classifies a goal-plugin event as control-plane and excludes
it. That is the right default — a `⚠️ Replacing active goal:` line emitted by the
harness is machine text — but these two events are the operator's *words inside* the
harness's framing, and the classification does not look inside the quoted text. The
script's own review-file header states the rule this breaks: *"The human's raw words
must never be dropped silently."*

### Why they cannot be recovered here

The only surviving copy is `.brain/verbatim/.agent-text-review.md`, which stores
~95 characters per dropped part (lines 780 and 882). The source of record is
unreadable:

```
$ python3 -c "sqlite3.connect('file:/home/me/.local/share/opencode/opencode.db?mode=ro',uri=True)"
/home/me/.local/share/opencode/opencode.db FAIL OperationalError unable to open database file
/home/codeh/.local/share/opencode/opencode.db OK
```

`/home/me` is a different user's home; the process running this work is `codeh` and
gets **permission denied**. So the full text of both entries exists nowhere
reachable from this machine.

### The consequence, stated so it cannot be quietly inherited

Any goal whose only statement was inside one of those two strings is not derivable
from the archive. §11's sibling-purity task is in the same position and for the
same reason — it requires re-extracting days whose only source is this DB. **Both
are closed as unrecoverable-on-this-host, not deferred.** A future pass that claims
to run them is either running on the machine that owns `/home/me`, or is inventing
text.

### A hypothesis this ledger records because it was REFUTED

§11's open items invite a "purity repair" driven by `LANE_SIGNATURES`. Do not build
it. Those signatures include `read-only`, `do not commit`, `do not edit`, `exclusive`,
`repo at ` and `timeout -k 5`; as bare substrings they hit far more of the 2550
stored entries than the shipped rule ever would. **Measured 2026-10-18 by
`bin/verify-verbatim-archive.sh`:** the shipped `exclusion_reason` drops **0**, the
same filter over all 43 `LANE_SIGNATURES` hits **1129**, and over the seven recorded
names hits **383**. An earlier hand-written probe recorded **399**, and that figure
does **not** reproduce on this tree — no subset of up to four signatures unions to
it, the curated files' quoted blocks add nothing, and case-sensitive matching gives
324. It is kept here only so a later reader knows it was checked and not found. If a
run of the gate ever does report 399, the archive changed, not the reading.

Executed against the archive, the SHIPPED rule drops **0** of 2550, because
`PASTED_DOC_MARKERS` is tested before the signature set and every in-scope signature
hit is a pasted skill document. The rule is correct. A sweep built on the
fingerprint list would have deleted his words, and it would have looked like a
cleanup. `bin/verify-verbatim-archive.sh` now reports both numbers side by side so
the two can never be confused again.
