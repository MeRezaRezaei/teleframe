# 2026-09-21 — Wave D bake + harness connect handoff (goal chain checkpoint)

State of `merezarezaei/teleframe` @ main, `74e18897` — control-layer chain C1–C8
fully landed; Wave D bake/harness parked at the live-dial user-opt-in gate.

## What is landed (verified, not assumed)

| Commit | What |
| --- | --- |
| `8c9f1a6e` | Wave-C-shape-#2 bridging seam (RelayTerminal + RelayFrameDialBridge, terminalFor) |
| `6432417c` | Wave E presence-switch UX (presence feed + account switch, C8 done) — sibling |
| `bb0142eb` | Wave D client-in seam: `RelayFactory::bridgeFor()` + `RelayFrameDialBridge::lazy()` |
| `74e18897` | Plan Wave D section: harness client-in seam + bake = user-opt-in step |

### Engine seam (bb0142eb) — honest-lazy, mine
- `RelayFactory::bridgeFor(RelayContext): RelayFrameDialBridge` → same vault
  account `forAccount()`/`terminalFor()` serve; builds on `RelayFrameDialBridge::lazy()`.
- `RelayFrameDialBridge::lazy(callable)` — connection + SessionData derived from
  the scope client's `getSession()` on FIRST use; building never reads vault /
  decodes a session string / dials. `swapScopeResolver()` re-seats the same
  bridge on another account (multi-account behind the ticket), drops the cache.
- `surface()`/`lease()`/`pumpFrame()` route through the derived connection.
- Tests (verified): `RelayFactoryTest` + `RelayFrameDialBridgeTest` 11/40 —
  lazy-build, same-scope seating, swap-seam switch, terminal+bridge one-account e2e.
- `tgweb-patches/README.md`: stale "terminus NOT landed" ruling corrected;
  JSON 0002 wire design permanently shelved (no invented formats).

### Harness seam (teleframe-app — NOT a git repo, verified `.git` absent)
- `GET /teleframe/relay/bridge` → `RelayBridgeController` (invokable, container
  `RelayFactory`): builds `RelayFrameDialBridge::lazy(fn() => $relay->scope())`
  for the config daemon account; returns `{ok, account_id, dc_id, bridge:'seated',
  dialed:false}` — identity-only, no session decode, zero dialing.
- Files: `app/Http/Controllers/RelayBridgeController.php`,
  `app/Providers/AppServiceProvider.php` (singleton `RelaySessionResolver` +
  `RelayFactory`), `routes/web.php`, `tests/Feature/RelayBridgeTest.php`
  (verified 1/1, 3 asserts, no session in body).
- `teleframe-app` has NO `.git` — no commit-over risk; exercise care if it
  ever becomes a repo.

## Gates (all independently re-run, exit 0)
- `composer verify` — 1335 tests / 16294 assertions, phpstan 526/526 L5 clean.
- `bin/standalone-smoke.php` — exit 0 (incl. bridgeFor check).
- `TELEGRAM_PG=1 vendor/bin/phpunit tests/Pg` — 11 tests / 144 assertions OK.
- `git status --short` → empty on main.

## Open / next (user-opt-in, never fake)
- **Live dial proof** (the only remaining verbatim ask, 2026-09-17 "let it
  connect to our system... see the accounts in action"): bake a tgweb client
  (`bin/build-tgweb.sh`, REQUIRED `TELEGRAM_API_ID`/`HASH`, optional
  `TELEGRAM_WEB_LIVE_ENDPOINT` / `TG_DC_HOST` alias) and dial against the REAL
  harness. Harness `.env` has the creds, but the audit found **0 sqlite session
  rows** — verify live before any dial claim; never fake it.
- Chain rule (verbatim 2026-09-20): when a goal is done, extract the next goal
  from verbatim and CONTINUE — do not stop. C7 row in
  `docs/verbatim-coverage.md` says exactly this ("bake itself = live opt-in gate").

## Refs
- Verbatim: `docs/verbatim.md` tail (2026-09-21 harness FACT) +
  `docs/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md`.
- Plan: `docs/superpowers/plans/2026-09-20-control-layer.md` Wave D section.
- Coverage ledger: `docs/verbatim-coverage.md` §2c control-layer chain C1–C8.