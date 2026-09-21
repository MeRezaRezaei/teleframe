# Handoff — Control layer — Relay terminal (2026-09-20, 17:0x UTC)

**Status: Wave 2 LANDED + committed at `c8fd1d38`** — green gate, then the
nest run was cut short by the crash. This doc is the resumable star.

---

## Goal (verbatim-anchored, byte-faithful)

Two verbatim fragments anchor this lane (fixed point = `docs/verbatim.md`,
see seams §2b chunk ids §C-wave):

- **Goal-chain rule:** "when one goal is done you shold not stop … the
  verbatim contains the next goal you should only change the goal and
  continue."
- **Control-layer objective (verbatim 2026-09-20, verbatim §2/1):** "sit in
  the middle" — a control seam where the app's **obfuscated2 relay
  transport terminal** is the flow: `RelayMessage`/`RelayFilter`/
  `RelayPipeline` onion, per-account lazy `AccountRelay`, `RelayServer` /
  `RelayListener`/`RelayCommand` (`teleframe:relay`) daemon terminal, update
  stream bridge, mod-pRegistry-shaped seam → so we can observe/modify/
  filter anything that "flows" through the account's real Telegram DC, and
  later the patched-GramJS client talks directly to our transport (Wave-C
  shape #2).

## Landed (this wave — verified, committed)

Commit `c8fd1d38` "feat(control): Wave 2 — relay terminal command + daemon
listener + config + tests":

- `src/Laravel/Console/RelayCommand.php` — `teleframe:relay` terminal
  command with config-driven account selection, `--once`, host/port
  overrides; FAILURE exit on disabled/no-account/unmatched-account.
- `src/Teleframe/Daemon/RelayListener.php` — `runPass`/`run`/`stop` seam,
  always-fast stop(), NullLogger default, obfuscated2 accept loop bounded
  per pass.
- `src/Laravel/config/teleframe.php` (+ provider seam) — `relay` section:
  enabled, per-account `{dcId, port}`, upstream DC host override.
- Tests: `RelayCommandTest` (4) + `RelayListenerTest` (4) — full round-trip
  through Artisan::call + real obfuscated2 codec.

## Gates (verified at commit; full suite)

- phpunit: **1232 tests / 15927 assertions green** (Wave 1 + 2).
- phpstan L5: clean **for all wave-2-owned files** (RelayCommand,
  RelayListener, config, provider, tests).
- Standalone smoke: exit 0.

## The one open gate (sibling-owned, NOT mine to fix)

`composer verify` is repo-wide and now reports **1 phpstan error** at
`src/Teleframe/Store/StreamSealer.php:45` (`property.onlyWritten` — a
property written but never read). This file is **untracked, mid-flight, in
the Store subsystem** — owned by a **sibling wave-C/Store agent**, not this
Control-layer lane. Per parallel-repo-safety I leave it untouched. The
Control-layer wave-2 gate itself was green at commit; the sibling's
in-flight file will gate-clean when ITS wave lands.

## Next agent must do

1. **Do NOT re-verify/fix `Store/StreamSealer.php`** — sibling-owner
   territory; coordinate, don't touch.
2. Wave-2's relay terminal is done. The next code goal from the verbatim
   chain is **Wave-C shape #2 — the patched-GramJS WS/HTTP transport
   terminal** (the true "connect to our system" client-in): bridge the
   patched client's transport into the obfuscated2 relay terminal, per the
   plan's "Remaining" section. Multi-account switching = swap the scope
   resolver behind the ticket.
3. Then **Wave D** (bake + second tgweb patch, requires
   `TELEGRAM_API_ID`/`HASH` build env) and **Wave E** (presence switch UX).
4. Re-read verbatim tail after each goal — goal-chain: change goal,
   continue, never stop at completion.
5. Keep AGENTS.md Console seam truthful (already lists `teleframe:relay`).

## Files touched this wave

`AGENTS.md`, `composer.json`, `docs/superpowers/plans/2026-09-20-control-layer.md`,
`src/Laravel/Console/RelayCommand.php`, `src/Teleframe/Daemon/RelayListener.php`,
`src/Laravel/config/teleframe.php`, `src/Laravel/Providers/TeleframeServiceProvider.php`,
`tests/Laravel/Console/RelayCommandTest.php`, `tests/Teleframe/Daemon/RelayListenerTest.php`.

## POST-HANDOFF LANDED (2026-09-21, new session)

Wave-C-shape-#2 bridging seam (the "Next agent must do" item #2) is now
landed + committed:

- `src/Teleframe/Control/RelayTerminal.php` + `src/Core/MTProto/Transport/RelayFrameDialBridge.php`
  (the framework-dial seam; multi-account = `swapScopeResolver()`, the
  `RelayFactory::terminalFor()` production wiring, all plain-PHP).
- **Coverage-gap fix:** `tests/Teleframe/` had never been in
  `phpunit.xml.dist` — the Control-seam tests were ungated. The `Teleframe`
  suite was added; full `composer verify` = 1310 tests/16199 assertions,
  phpstan L5 clean, `bin/standalone-smoke.php` exit 0.
- Stale `phpunit.verify.xml` scratch (excluded a then-WIP bridge test) removed.
- Next verbatim chain goals: Wave D (client patch + bake, needs
  `TELEGRAM_API_ID`/`HASH` build env) and Wave E (presence switch UX).
