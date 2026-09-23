# FIX-FF ledger — docs/config findings (W-16 W-27 W-28 W-29 W-30 W-31 W-32 W-42)

Fix agent: FIX-FF (docs-config ownership). Worktree
`/home/me/Documents/projects/teleframe-inspect`, branch
`inspection/2026-09-22-senior-test`. Main tree untouched (read-only).

## Findings closed

### W-16 (MEDIUM) — AGENTS.md path drift: controllers/PresenceFeed
- `RelayPresenceController`/`RelaySwitchController` really live in
  `src/Laravel/Http/Controllers/Dashboard/`; `PresenceFeed` in
  `src/Teleframe/Realtime/` (ns `MeRezaRezaei\Teleframe\Realtime`).
- AGENTS.md Consumer-modules row now states the TRUE paths + routes
  `DashboardRoutes.php:71-77` (verified: lines 71-77 = presence + switch).
- Code not moved.

### W-28 (LOW) — PresenceFeed under Teleframe/Realtime/
- Covered by the W-16 AGENTS.md fix (row now cites `src/Teleframe/Realtime/`);
  namespace drift recorded, no code move.

### W-29 (LOW) — SessionData is a file, not a directory
- AGENTS.md MTProto-wire cell now reads `SessionData.php (a single class
  file, not a directory)`. Verified against `src/Core/MTProto/SessionData.php`.

### W-30 (LOW) — 7 undocumented teleframe:* commands
- Console row now lists ALL 17 commands (was 10) incl. `daemon`,
  `ingest:gate`, `tstore`, `vault-add-account`, `vault-add-app`, `vault-list`,
  `vault-use-default`. Counted `protected $signature` in every
  `src/Laravel/Console/*.php` = 17, one class per file — matches the row.

### W-31 (LOW) — 13 modules absent from contract rows
- Added "More Teleframe" row: `{BotMap,Identity,Message,Mirror,Realtime,
  Repositories,Stage,Store,Testing,Vault}` (10 dirs — matched `ls`)
- Added "More Laravel" row: `{Events,Http,Media,Models,Realtime,Store,Stubs}`
  + `{config,resources}` (14 dirs — matched `ls`).
- Corrected Handler row: `Testing/` is NOT under `Handler/` (it is a
  sibling `src/Teleframe/Testing/`, ns `MeRezaRezaei\Teleframe\Testing`);
  Handler row now cites `Middleware/`, `Subscriptions/` only + points at
  `Teleframe/Testing/` for `FakeDispatcher`.

### W-32 (LOW) — tests/ mirror is coverage-based, not literal
- Gates/NOTES wording now: "`tests/` mirrors `src/` by coverage area, one
  test class per file (not a literal directory tree — e.g. Ingest/Bus/…
  sit flat under `tests/`, only Control/Daemon/Realtime nest under
  `tests/Teleframe/`)". Verified layout.

### W-27 (hygiene) — AMQP guest/guest + SessionData credential
- `config/teleframe.php:334-341`: fail-fast comment above `amqp` block —
  guest/guest must be explicitly validated outside local dev before
  `teleframe:tstore work` dials the broker (creds at `:344-345`).
- `TelegramAccount.php:69-80`: cast docblock warns `session` /
  `bot_token` are credentials (`session` = `SessionData::exportString()`
  auth-key blob) — never log/dump/commit; encrypted-at-rest via `encrypted`
  casts. `php -l` clean.

### W-42 (MEDIUM) — Daemon::allFailed([]) semantics
- allFailed() EXISTS in this worktree (private, `Daemon.php`) → in-place fix.
- Docblock (`Daemon.php:179-190`) defines semantics: empty input ⇒ FALSE
  (a no-seat roster is a clean no-op, never the exit-1 give-up path);
  true only when non-empty AND every account is past the whole backoff
  ladder. Guard added `Daemon.php:192`.
- New test `tests/Daemon/DaemonAllFailedW42Test.php` (4 cases: empty ⇒
  false, partial ⇒ false, single past-ladder ⇒ true, all past-ladder ⇒
  true). WIP-only patch path not taken (allFailed is committed, not WIP).

## Verification

- `vendor/bin/phpunit --filter DaemonAllFailedW42Test --no-coverage`
  (config's new `<coverage>` block needs xdebug coverage mode; --no-coverage
  is required in this env): **OK (4 tests, 4 assertions)**.
- `php -l` on `src/Laravel/config/teleframe.php`,
  `src/Teleframe/Vault/TelegramAccount.php`,
  `src/Teleframe/Daemon/Daemon.php`, `tests/.../DaemonAllFailedW42Test.php`:
  all clean.
- Rows re-read against `ls` + `grep signature` + route file: all match.

## Files changed (FIX-FF scope only)

- `AGENTS.md`
- `src/Laravel/config/teleframe.php`
- `src/Teleframe/Vault/TelegramAccount.php`
- `src/Teleframe/Daemon/Daemon.php`
- `tests/Daemon/DaemonAllFailedW42Test.php`
- `.ledger/fix-ff.md` (this file)

No WIP-only patch emitted (W-42 handled in-place). No other `src/**` file
touched.