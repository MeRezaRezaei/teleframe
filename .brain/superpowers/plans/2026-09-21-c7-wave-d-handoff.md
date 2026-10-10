# HANDOFF — control-layer C7 Wave D + merge to main (must-read for the next agent)

> Status: **CURRENT STATE OF MAIN** (2026-09-21). Wave E (C8) is DONE and the
> goal chain has been swapped to C7 (Wave D — live bake + second tgweb patch).
> This doc records where main stands, what the current goal is, and what the
> next agent must do. Reason this doc exists: the goal persists across
> sessions; this is the checkpoint so no agent ever re-derives state from
> scratch.

## 1. Repo state — verified clean and merged

- Working tree **clean**; current branch **main**; local `main` is 5 commits
  ahead of `origin/main` (fast-forwardable — `origin/main` is an ancestor).
- All other local branches are **0 commits ahead of main** — nothing left to
  merge into main; their work already landed.
- `composer.lock` is gitignored; secret-bearing paths (`.env`, `tgweb/`)
  verified gitignored.

### The 5 unpushed commits on main (control-layer chain)

| Commit | What |
|---|---|
| `8c9f1a6e` | Wave-C-shape-#2 bridging seam + Teleframe suite coverage fix (C4/C5 done) |
| `02cdc151` | docs(verbatim): ledger + fixed-point reflect the bridging seam (C4/C5) |
| `bb0142eb` | Wave D client-in bridging seam — `RelayFactory::bridgeFor()` seats vault scope on the frame-dial bridge |
| `6432417c` | Wave E presence-switch UX — presence feed + account switch (C8 done) |
| `5eea4707` | docs(plan): Wave E landed — presence feed + account switch (C8 done) |

## 2. Wave E (C8) — landed, gate-clean, archived in the goal system

- `src/Teleframe/Realtime/PresenceFeed.php` — deterministic announce of
  registry status onto `account:{id}:updates` via injected `CentrifugoBridge`;
  failures logged+dropped, never thrown. Provider-bound ONLY when
  `teleframe.realtime.url` is set.
- `RelayPresenceController` `show`/`touch` fan out through the feed. NOTE:
  `?PresenceFeed $feed = null` method params are NEVER resolved by Laravel
  (default-valued class params skip injection) — this lane fixed it by
  resolving the optional feed from the container in the method body
  (`presenceFeed()`).
- Switch seam: `POST accounts/{id}/switch` -> `RelaySwitchController`
  (tenant-scoped 404/401/422), `Laravel\Services\RelayActiveAccount`
  (opaque `relay:active:account` PSR-16 key, never a session string;
  returns fully-lazy `RelayFactory::terminalFor()` terminal), plus
  `Control\RelayAccountsCatalog` switch-menu list (no session strings).
- `RelayFrameDialBridge::lazy()` + `RelayFactory::bridgeFor()` — bridge
  surfaces an `EncryptedConnection` lazily seated on the SAME scope the
  onion/terminal resolve; `swapScopeResolver()` re-seats on another account.

### Gates (re-run 2026-09-21, all green)

- phpunit (phpunit.xml.dist incl. Teleframe suite): **1335 tests / 16294
  assertions / 8 skipped, exit 0**.
- phpstan level 5 (`vendor/bin/phpstan.phar analyse -c phpstan.neon.dist`):
  **No errors** (526 files).
- `php bin/standalone-smoke.php`: **45 checks, exit 0** (incl.
  `RelayFactory::bridgeFor` lazy seat + `RelayFrameDialBridge` pump).

## 3. ACTIVE GOAL — C7 Wave D (set in the goal system 2026-09-21)

Set via `set_goal`. Verbatim anchor (2026-09-17): "install version b of
telegram in this package and let it connect to our system so i can see the
accounts in action just like what i see in real telegram".

What C7 needs:
1. **Second tgweb patch authored** (Wave-C-shape-#2 transport bridging) —
   applied cleanly (`git apply --check`) against `tgweb/` HEAD `9cb10b2`,
   preserving the getDC hook from `0001-getdc-host-override.patch`.
2. **Bake proven live** against the REAL harness (`teleframe-app` path-repo
   consumer) with real `TELEGRAM_API_ID/HASH` + a real session — OR, if the
   real env/session is genuinely absent, the bake stays honestly pending
   (documented, never faked) while the patch + runner land non-live.
3. composer verify green + `bin/standalone-smoke.php` exit 0.
4. Docs truthful + committed (plan Wave D/C7, tgweb-patches README,
   verbatim-coverage C7).
5. Verbatim re-read -> next goal set (goal-swap, never stop).

### Reality check (2026-09-21, verified)

- This shell exports **0** `TELEGRAM_API_*` env vars (live bake gated HERE).
- The harness `teleframe-app/.env` contains the real ID/HASH (count checked
  only, never read/printed) — the live gate exists on the harness machine.
- `tgweb-patches/` today holds `0001-getdc-host-override.patch` +
  `README.md` only. `0002-relay-json-transport.patch` is documented as
  **permanently shelved** (JSON wire: NOT feasible inside the client transport
  abstraction; the landed terminus terminates binary MTProto-over-WebSocket —
  see README "JSON relay transport — feasibility design"). So the "second
  patch" must NOT be a JSON transport; it must be the Wave-C-shape-#2 binary
  bridging patch (or the runner that makes the bake reproducible).

### Decisions/rulings to carry forward

- Never fake a live gate: no dial claimed without real-harness verification.
- Zero credentials across seams, never committed, never logged.
- JSON wire format stays shelved (do NOT invent formats — match what exists).
- Layer 227 wire vs 229 schema gap is intentional — never "fix" it.
- Generated artifacts never hand-edited.
- Repo is static truth — docs/AGENTS.md must reflect reality after each wave.

## 4. File map for the next agent

| Path | Why it matters |
|---|---|
| `bin/build-tgweb.sh` | Build runner (applies patches, bk checks, forwards `TELEGRAM_WEB_LIVE_ENDPOINT`/`TG_DC_HOST` into the vite build) |
| `tgweb-patches/0001-getdc-host-override.patch` + `README.md` | patch 0001 (done) + README (shelved-0002 ruling + terminus docs) |
| `src/Core/MTProto/Transport/RelayFrameDialBridge.php` (lazy()) | server terminus the patched client's binary frames terminate into |
| `src/Laravel/Services/RelayFactory.php` (bridgeFor()) | builds the lazy bridge per account — no vault read/dial at build |
| `/home/me/Documents/projects/teleframe-app` | the REAL harness (path-repo consumer) — live bake target |
| `docs/superpowers/plans/2026-09-20-control-layer.md` | Wave D + Wave E sections (E marked LANDED; D lists remaining bake) |
| `docs/verbatim-report.md` | extracted-vs-completed report + gaps (C7 pending) |
| `docs/verbatim-coverage.md` | C8 done; C7 pending |
| `docs/verbatim.md` | fixed point — re-read at every compaction / goal swap |

## 5. What the next agent should do FIRST

1. Re-read `docs/verbatim.md` tail + `docs/verbatim-coverage.md` C7 row.
2. `git fetch` + `git pull --ff-only` (this handoff doc will be on origin/main
   after this session pushes) — then confirm tree clean + `git status`.
3. Get the real env: run the bake on the harness machine (or ask the operator
   to export `TELEGRAM_API_ID/HASH`), OR author the second binary bridging
   patch + extend `bin/build-tgweb.sh` for deterministic apply/check against
   `tgweb/` HEAD `9cb10b2`. Never fake the dial.
4. Gate: composer verify + smoke; commit; docs truthful; goal-swap.