# Round 2 — Architecture vs AGENTS.md + layer invariants (2026-09-23)

Inspector: read-only senior weakness inspector. Branch main @ 5e7e447c (HEAD).
Scope: structure/layout conformity vs AGENTS.md single-package table, wire vs
schema layer split, Control relay chain, handler substrate, console catalog,
top-level layout drift. Generated-artifact content and the intentional 227/229
layer gap were out of scope by instruction.

## Checks performed (evidence)

1. SessionData single-file: `src/Core/MTProto/SessionData.php` exists (class file,
   no `__DIR__/SessionData/` directory). No sibling directory. src/Core/MTProto/
   contents: `Client.php, Connection/, Crypto/, SessionData.php, TL/, Transport/, resources/`.
2. MethodRegistry dual load: `src/Core/Schema/MethodRegistry.php:34` iterates
   `['mtproto' => 'methods-mtproto.json', 'bot-http' => 'methods-botapi.json']`
   through `SchemaArtifacts::path()` (src/Schema/SchemaArtifacts.php:44-48 → resolves to
   `Schema/schema/` both in-worktree and vendor layouts). Both files exist:
   `src/Schema/schema/methods-mtproto.json` (1.1 MB), `methods-botapi.json` (390 KB).
   `EncryptedConnection::LAYER = 227` (src/Core/MTProto/Connection/EncryptedConnection.php:38)
   vs 229 catalog gap confirmed present (intentional, not flagged).
3. Faces: `TeleframeClient` retains `user()`, `fromSession()`, `bot()`,
   `botMtproto()` (src/Laravel/Services/TeleframeClient.php:120,189,210,227),
   plus `userFromVault`/`botFromVault`. Ingest-only `Teleclient` present:
   src/Teleframe/Teleclient.php:23. `Teleframe` face present.
4. Control relay chain intact:
   - `RelayTerminal` OUTBOUND→bound client call, reply→INBOUND (src/Teleframe/Control/RelayTerminal.php:57,99,122).
   - `RelayFrameDialBridge` lazy dial + `swapScopeResolver()`:117 + `withFramePump()`:148; `RelayFactory::terminalFor()` (src/Laravel/Services/RelayFactory.php:48), `bridgeFor`.
   - `RelayServer` + `Obfuscated2Codec` in src/Core/MTProto/Transport/.
   - Presence API: `GET accounts/{id}/presence` (RelayPresenceController::show)
     DashboardRoutes.php:79; `POST accounts/{id}/presence/touch` :80;
     `POST accounts/{id}/switch` :85. `PresenceFeed` → `account:{id}:updates`
     via CentrifugoBridge (present in src/Teleframe/Realtime/).
5. Handler substrate: HandlerRegistry.php:21, HandlerMatcher:14 (exact/prefix/wildcard),
   Pipeline.php:17, UpdateDispatcher.php:29 (private `invoke()` :137), EchoEliminator
   at Handler/Middleware/EchoEliminator.php:23 (PSR-16 `CacheInterface` :9, Q2d send-time
   registry, `put()` :61), FakeDispatcher at Teleframe/Testing/FakeDispatcher.php:28.
   Zero `preg_*` in src/Teleframe/Handler/ subdirs; no matches in UpdateDispatcher/HandlerMatcher/HandlerRegistry.
6. Console catalog: exactly 17 files under src/Laravel/Console/, one class each
   (SchemaAuditCommand has one real class; the extra grep hit was the `namespace` line).
   Signature names match the documented 17 (`teleframe:login, poll, doctor, schema-audit,
   schema-update, regenerate, ingest, ingest:gate, backfill, backup, relay, daemon, tstore,
   vault-add-account, vault-add-app, vault-list, vault-use-default`).
7. Layout scan (find src/{Teleframe,Core} -maxdepth 2 -type d) vs AGENTS.md table: see findings below.

## Findings

### R2-AR-1 — MEDIUM
**Evidence:** `src/Teleframe/AccountLifecycle/` exists (AccountAdded.php,
AccountLifecycleObserver.php, AccountRemoved.php, BotAdded.php). Not mentioned
anywhere in AGENTS.md (grep count 0). Added today (commit 5bc1ab3e,
2026-09-23, WIP-lane patch 5bc1ab3e / 76d0fc38) — HEAD is 5e7e447c. Wired into
existing code: DaemonCommand.php:11-14 imports AccountAdded/AccountLifecycleObserver/
AccountRemoved/BotAdded; Laravel/Models/TfAccount.php:8 uses AccountLifecycleObserver.
**Issue:** a new top-level module under `src/Teleframe/` that the single-package
layout table does not document at all; presumably part of the Daemon/vault
auto-registration work but undocumented structure drift.
**Recommendation:** document `AccountLifecycle` in AGENTS.md (More Teleframe or
Control row) with its DaemonCommand/TfAccount wiring; or if considered a detail
of the Daemon module, state that explicitly so the table and tree agree.

### R2-AR-2 — LOW
**Evidence:** AGENTS.md Message row reads `MessageFactory/MessageCompiler/EntityParser`,
implying EntityParser lives under `src/Teleframe/Message/`. Actual:
`class EntityParser` is at `src/Core/Entities/EntityParser.php:26`
(namespace MeRezaRezaei\Teleframe\Core\Entities); `src/Teleframe/Message/`
holds MessageFactory, MessageCompiler, MarkdownEntityParser (no EntityParser).
Moved into Core on 2026-09-06 consolidation (d8919767), present ever since.
**Issue:** AGENTS.md table inverts EntityParser's layer — the merged consumer
layer's Message module does not contain it; the Core entry does not list `Entities/`.
**Recommendation:** update AGENTS.md: put `Entities (EntityParser)` in the Core
row and drop EntityParser from the Message row (keep MessageFactory/MessageCompiler/MarkdownEntityParser).

### R2-AR-3 — LOW
**Evidence:** `src/Core/{Contracts,Passport,Support,Types}/` contain classes with
zero mentions in AGENTS.md: Contracts/SignalSink.php, Contracts/UpdateSinkInterface.php
(added 2026-09-07, 3a88278d, Phase 0 Task 5), Passport/PassportDecryptor.php,
Support/EnvFile.php, Support/TerminalQr.php, Types/{InlineKeyboard,InputChannel,
InputContact,InputFile,InputMedia,InputPeer,InputUser,ReplyKeyboard}.php (all dated
2026-09-06, d8919767 — predate the 2026-09-09 audit).
**Issue:** not new same-day drift (unlike R2-AR-1) but the "single-package layout"
table does not enumerate these Core sub-namespaces, so the documented layer map is
incomplete; a future reader cannot tell where input types / passport crypto /
contract interfaces live from AGENTS.md.
**Recommendation:** add a short "More Core" row (or extend the Services row) covering
`Entities/`, `Types/` (input type DTOs), `Passport/`, `Contracts/` (sink seam),
`Support/` (EnvFile, TerminalQr), citing what each holds.

## Clean checks

- SessionData single-file confirmed; no SessionData/ directory.
- MethodRegistry loads both methods-{mtproto,botapi}.json via SchemaArtifacts; both files resolve (R2-CLEAN).
- TeleframeClient user/fromSession/bot/botMtproto + Teleclient ingest-only face present (R2-CLEAN).
- Control relay chain (RelayTerminal/RelayFrameDialBridge/RelayServer+Obfuscated2Codec/presence+switch routes) intact (R2-CLEAN).
- Handler substrate (HandlerRegistry/HandlerMatcher/Pipeline/UpdateDispatcher/EchoEliminator Q2d PSR-16/FakeDispatcher) intact, zero regex in src (R2-CLEAN).
- Console: 17 commands, one class per file, names match documented list (R2-CLEAN).

## Severity summary

CRITICAL 0 · HIGH 0 · MEDIUM 1 · LOW 2 · CLEAN-CHECKS 6

## Follow-up (2026-09-23)

R2-AR-1 fixed: `AccountLifecycle` documented in AGENTS.md Consumer modules row.
R2-AR-2 and R2-AR-3 (EntityParser at src/Core/Entities vs documented under
Teleframe\Message; src/Core/{Contracts,Passport,Support,Types} undocumented):
accepted documentation debt for now — not fixed this pass.