# Subagent report `ses_f3cfa03e7ffe8eSsBCYUFiqiJ6`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d15199effea0lSnmFijRIiNv`
- title: Implement RelayFactory::bridgeFor seam (@general subagent)
- started: 2026-09-21T08:12:24Z
- messages: 61
- tokens in/out/reasoning: 121544/44158/0

---

Wave D deliverable complete.

**Files changed**
- `src/Laravel/Services/RelayFactory.php` — added `bridgeFor()`
- `src/Core/MTProto/Transport/RelayFrameDialBridge.php` — added `lazy()` + lazy-seat path
- `tests/Laravel/Services/RelayFactoryTest.php` — 4 new tests + `BridgeStubClient`
- `bin/standalone-smoke.php` — one new smoke check
- `tgweb-patches/README.md` — stale "NOT landed" claims fixed + terminus subsection

**RelayFactory::bridgeFor(RelayContext $ctx): RelayFrameDialBridge** — builds the client-in frame-dial seam for the same vault account the onion/terminal serve; delegates to `RelayFrameDialBridge::lazy()` over the account's `AccountRelay::scope()`, so building either never resolves the scope (same `forAccount()` ladder). The connection + `SessionData` are derived from the scope client's `getSession()` on first `surface()`/`lease()`/`pumpFrame()` — never dialed, session string never decoded in the factory, and `swapScopeResolver()` is the multi-account switch.

**RelayFrameDialBridge: YES, changed (minimal, ctor untouched).** Could not seat an `EncryptedConnection` lazily with a readonly connection ctor, so I added the sanctioned `static lazy(callable $seatScope)` factory + `seated()` (resolver → `client->getSession()` → `new EncryptedConnection($session)`); `swapScopeResolver()` on the lazy path swaps the seat resolver and drops the cached connection. Ctor path unchanged (existing test/smoke green).

**Tests added** — `test_bridge_for_account_stays_lazy_until_first_use`, `test_bridge_surface_is_seated_on_the_same_account_scope_the_onion_uses`, `test_bridge_swap_scope_resolver_switches_account_without_build_time_read`, `test_terminal_outbound_and_bridge_frame_pump_share_one_account`.

**Verify** — `RelayFactoryTest`: `OK (10 tests, 37 assertions)`; `RelayFrameDialBridgeTest`: `OK (1 test, 3 assertions)`; `php -l` clean on all 4 PHP files; `standalone-smoke.php` exit 0 (45/45 ✓). Scoped phpstan level 5 on both changed src files: `[OK] No errors`.

**Deviation** — full `composer verify`'s phpstan stage is red solely on the untracked Wave E file `RelayAccountsCatalog.php` (reproduced with my changes stashed → pre-existing; Wave E is explicitly off-limits here), so I proved my files clean via a copy of the project config scoped to the two src files I touched.
