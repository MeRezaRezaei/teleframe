# Verbatim Goals Report — teleframe

Extracted-vs-completed ledger for the verbatim-goal chain (per
`docs/verbatim/*.md`, `docs/verbatim-coverage.md`, and the goal-swap rule
"when one goal is done you should not stop it … only change the goal and
continue"). Sources are byte-preserved in `docs/verbatim/`; this file is the
pull-out on completion status and gaps.

## Control layer ("sit in the middle") — relay seam

Verbatim anchors: 2026-09-17 ("install version b of telegram in this package
and let it connect to our system so i can see the accounts in action just like
what i see in real telegram … the person can switch between them … just by
sitting in between") and 2026-09-20 tail ("the fact is we are sittign in the
middle of telegram an dowrld …").

| # | Chunk | Status |
|---|---|---|
| C1 | Obfuscated2 relay transport terminal (`RelayServer`, `RelayListener`/`RelayCommand`) | done ✓ `c8fd1d38` |
| C2 | Observe/modify/filter onion + per-account lazy `AccountRelay` (`RelayFilter`/`RelayPipeline`) | done ✓ |
| C3 | Update-stream bridge (bus → INBOUND relay message; `AccountUpdateStream`) | done ✓ |
| C4 | Wave-C shape #2 — client-in terminus (`RelayTerminal` + `RelayFrameDialBridge`) | done ✓ `8c9f1a6e` |
| C5 | Multi-account = swap the scope resolver behind the ticket (`RelayFactory::terminalFor` shares one lazy resolver) | done ✓ `8c9f1a6e` |
| C6 | Client-in harness connective (`RelayPresenceController`, tgweb getDC hook, bridgeFor lazy seam) | done ✓ `531c6a23` / `8c9f1a6e` + Wave E |
| C7 | Wave D — live bake + second tgweb patch (needs `TELEGRAM_API_ID`/`HASH` build env) | **pending — live-gated, opt-in** |
| C8 | Wave E — presence-switch UX | done ✓ (this wave) |

## Storage directive (2026-09-20, ~14:30 UTC)

Verbatim anchor: "a thing i forgot … archive view of snapshot-06-09 … store it
somewhere that i can retrive it later … made in the telegram app …".

| # | Chunk | Status |
|---|---|---|
| S1–S11 | Backup→Store archiving, per-file seal, media hash index, channel registry, MinIO hot cache, `TStore` facade, 4 GiB chunk manager, upload queue, Temporal schedules, single-shot substrate | done ✓ W1–W9 |

## Completed (Wave E detail)

- Presence feed plumbing: `Realtime\PresenceFeed` reads `RelaySessionRegistry`
  and publishes the account's online/offline state onto its Centrifugo
  `account:{id}:updates` channel via the injected `CentrifugoBridge`; the
  dashboard presence endpoints fan their status out through it. Bound in the
  service provider only when `teleframe.realtime.url` is configured (absent
  host = silent, byte-for-byte).
- Account-switch UX: `POST accounts/{id}/switch` → `RelaySwitchController`
  renders the tenant-scoped vault account ACTIVE via `Laravel\Services\RelayActiveAccount`
  (opaque `relay:active:account` PSR-16 key, never a session string) and
  returns a fresh `RelayFactory::terminalFor()` terminal — fully lazy, no
  vault read, no client build, no dial. Switch menu data via
  `Control\RelayAccountsCatalog` (live sessions + identity, no session strings).
- Client-in connective (same wave): `RelayFrameDialBridge::lazy()` + 
  `RelayFactory::bridgeFor()` — a bridge surfaces an `EncryptedConnection`
  lazily seated on the SAME scope the onion/terminal resolve; the ctor-seated
  pair is only the fixture/test shape. `swapScopeResolver()` re-seats a bridge
  on another account on next use.

## Gaps / not done (honest)

- **C7 Wave D (live bake)** — requires real `TELEGRAM_API_ID`/`TELEGRAM_API_HASH`
  build env; it is an opt-in live gate, never part of CI, and no dial is ever
  claimed without real-harness verification. Pending operator action.
- Proxy tunneling for `StreamSocket` remains `@todo` (inert by design).
- The deep MTProto transport internals are the next logging extension point
  (psr-3 seam delivered 2026-09-09, not yet wired below `TeleframeClient`).

## Verification evidence

- `composer verify` green on this wave: **1335 tests / 16294 assertions /
  8 skipped**; PHPStan level 5 **526 files, no errors**; regeneration
  idempotence passes.
- `php bin/standalone-smoke.php` exit 0, **45 checks** incl.
  `RelayFactory::bridgeFor builds a lazy frame-dial bridge without resolving
  the vault` and `RelayFrameDialBridge constructs + seats a pump without
  dialing`.