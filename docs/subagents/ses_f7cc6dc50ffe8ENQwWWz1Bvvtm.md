# Subagent report `ses_f7cc6dc50ffe8ENQwWWz1Bvvtm`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Phase 5f bot map (@general subagent)
- started: 2026-09-08T22:52:35Z
- messages: 80
- tokens in/out/reasoning: 313021/68236/0

---

Phase 5f (Bot Map) is complete and green. All proof gates pass:

1. `composer dump-autoload` — OK
2. `vendor/bin/phpunit tests/BotMap` — **OK (37 tests, 92 assertions)**
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — **[OK] No errors**
4. `composer verify` — **[OK] No errors** (827 tests; the PG collation warnings are pre-existing env noise, not failures)

**Files added** (only under the phase-5f allowlist):
- `src/Teleframe/BotMap/` — `BotMap.php`, `BotEntry.php`, `TokenVault.php`, `BotTransport.php`, `Http/BotMapController.php`
- `tests/BotMap/` — `BotMapTest.php`, `BotEntryTest.php`, `TokenVaultTest.php`, `BotTransportTest.php`, `BotMapControllerTest.php`, `Support/RecordingBotClient.php`
- Docs: `docs/botmap.md`, `docs/superpowers/specs/2026-09-08-bot-map-design.md`, `docs/superpowers/plans/2026-09-08-phase5f-bot-map.md`

**Fixes made during proofing:**
- `BotMap.php`: `?callable` promoted property → untyped property fed via `Closure::fromCallable` (PHP forbids callable property types)
- `BotMapController.php`: macro closure made non-static (Laravel binds `$this`); `self::` const ref in closure → explicit class ref
- `TokenVault.php`: blob framing changed to fixed 16-byte salt prefix (raw salt can contain `\x00`, breaking stream-split)
- `BotEntry.php`: `$capabilities` defaulted to `[]`
- `BotMap.php`/controller: phpstan `instanceof.alwaysTrue` resolved by typing the client-factory closure as `: mixed` and trusting the container's `make()` contract
- Dropped one invalid map-level test (separate instance can't share registrations)

Nothing committed — coordinator commits. 5e files in the tree (`Stage/`, `docs/stages.md`, `TelegramContext.php`) were pre-existing and untouched.
