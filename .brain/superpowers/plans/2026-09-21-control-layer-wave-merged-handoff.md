# Handoff — Control layer — Wave D + Wave E (2026-09-21)

**Status: Wave D + Wave E LANDED + committed on `main`** — full gates green,
tree clean. This doc is the resumable star for the next agent in the goal
chain.

---

## Goal (verbatim-anchored, byte-faithful)

- **Goal-chain rule (verbatim 2026-09-20):** "when one goal is done you shold
  not stop it the verbatim contains the next goal you should only change the
  goal and continue."
- **Control-layer objective (verbatim 2026-09-17):** "install version b of
  telegram in this package and let it connect to our system so i can see the
  accounts in action just like what i see in real telegram … the person can
  switch between them … just by sitting in between."

## Landed (verified, committed)

- **`8c9f1a6e`** (prior wave) — Wave-C shape #2: `RelayTerminal` +
  `RelayFrameDialBridge` (managed vault `SessionData` → lazily-dialed
  `EncryptedConnection`, `withFramePump()`, `swapScopeResolver()`),
  `RelayFactory::terminalFor()`, Teleframe suite added to phpunit.xml.dist,
  stale `phpunit.verify.xml` removed.
- **`bb0142eb`** — Wave D client-in bridging seam: `RelayFrameDialBridge::lazy()`
  (derive connection+SessionData from a caller-supplied scope resolver on first
  use; build never resolves the vault / decodes a session string / dials;
  `swapScopeResolver()` re-seats the same bridge on another account),
  `RelayFactory::bridgeFor()` (the production client-in seam for the SAME vault
  account `forAccount()`/`terminalFor()` serve), tgweb README refresh (terminus
  now LANDED; JSON 0002 stays shelved; live bake stays opt-in), tests.
- **`6432417c`** — Wave E presence-switch UX (C8 done):
  - `src/Teleframe/Realtime/PresenceFeed.php` — reads `RelaySessionRegistry`,
    publishes online/offline onto the Centrifugo `account:{id}:updates` channel
    via injected `CentrifugoBridge`; deterministic per announce; publish
    failures logged (PSR-3) and dropped, never thrown into the request.
  - `RelayPresenceController` show/touch now fan the current status out through
    the feed (`?PresenceFeed` nullable — unconfigured host stays silent).
    Provider binds `PresenceFeed` singleton only when
    `teleframe.realtime.url` is set.
  - `POST accounts/{id}/switch` → `RelaySwitchController` (tenant-scoped via
    `ConcernsScopesVault`, 404 foreign / 422 sessionless) +
    `Laravel\Services\RelayActiveAccount` (opaque `relay:active:account` PSR-16
    key, returns fresh lazy `RelayFactory::terminalFor()` — never a session
    string, never dials).
  - `src/Teleframe/Control/RelayAccountsCatalog.php` — switch menu: live
    relayed accounts + identity via injected resolver; int-keyed; no session
    strings; never dials.
- **`5eea4707`** — docs(plan): Wave E landed (plan doc reflects 6432417c).

## Gates (verified at final commit on `main`)

- phpunit: **1335 tests / 16294 assertions / 8 skipped** green.
- phpstan L5: **526 files, no errors**.
- Regeneration idempotence (composer verify): passes.
- `bin/standalone-smoke.php`: **exit 0, 45 checks** (incl.
  `RelayFactory::bridgeFor builds a lazy frame-dial bridge without resolving
  the vault`).

## Coverage ledger (docs/verbatim-coverage.md §2c)

C1–C6 done; **C8 done (this wave)**; **C7 pending — Wave D live bake + second
tgweb patch, REQUIRES real `TELEGRAM_API_ID`/`TELEGRAM_API_HASH` build env**
(opt-in live gate, never part of CI, no dial claimed without real-harness
verification). The storage directive chain S1–S11 is done (W1–W9).

## Next agent must do

1. **C7 (Wave D live bake) is the remaining control-layer chunk and is
   operator-gated**: it needs the real API id/hash build env and a real
   harness (teleframe-app path repo, `tgweb-patches` getDC hook). Do NOT fake
   it, do NOT claim a live dial without real credentials. When the operator
   supplies the build env, run `bin/build-tgweb.sh`, bake the dist, and verify
   end-to-end; then finish the second tgweb patch to the 
   `account:{id}:updates` / relay endpoints.
2. No further offline-extractable goal remains in the covered verbatim —
   re-read `docs/verbatim.md` tail + `docs/verbatim-coverage.md` after each
   goal; if a new message-day appears, extract it byte-faithfully
   (`bin/build-verbatim-teleframe.py`), re-derive the next goal, change the
   goal, continue.
3. Keep `docs/verbatim-report.md` (extracted vs completed + gaps) and the
   coverage ledger current on every wave.

## Files touched this wave (6432417c)

`AGENTS.md`, `docs/verbatim-coverage.md`, `docs/verbatim-report.md` (new),
`src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php`,
`src/Laravel/Http/Controllers/Dashboard/RelayPresenceController.php`,
`src/Laravel/Http/Controllers/Dashboard/RelaySwitchController.php` (new),
`src/Laravel/Providers/TeleframeServiceProvider.php`,
`src/Laravel/Services/RelayActiveAccount.php` (new),
`src/Teleframe/Control/RelayAccountsCatalog.php` (new),
`src/Teleframe/Realtime/PresenceFeed.php` (new),
`tests/Laravel/Http/Dashboard/RelayPresenceTest.php`,
`tests/Laravel/Http/Dashboard/RelaySwitchTest.php` (new),
`tests/Laravel/Services/RelayActiveAccountTest.php` (new),
`tests/Teleframe/Control/RelayAccountsCatalogTest.php` (new),
`tests/Teleframe/Realtime/PresenceFeedTest.php` (new).