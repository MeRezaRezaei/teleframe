# Subagent report `ses_f33630431ffe9SYkArbZF2DKYX`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Fix W-09 W-12 W-17 account state (@general subagent)
- started: 2026-09-23T04:53:55Z
- messages: 133
- tokens in/out/reasoning: 258294/85696/0

---

All three findings done. Worked through the blocker and delivered everything plus ledger.

**Key blocker solved:** the symlinked `vendor/` autoloads the MAIN tree's `src/` (classmap paths resolve through the symlink), so every earlier test run was testing main-tree code. Built a bootstrap (`/tmp/…/opencode/fe-bootstrap.php`) that rewrites `MeRezaRezaei\Teleframe*` classmap entries to this worktree and verified with `ReflectionClass` that worktree code now loads.

**W-09 (in place):** `RelaySwitchController::store()` now switches via `switchFor($this->scopeId($request), …)` with a new `scopeId()` (`UserClass#<id>` or `'anonymous'`); `RelayVaultTerminalFactory` gained optional ctor `?string $scope` and scoped `currentFor`/`currentGenerationFor` reads (global keys untouched = BC complete). Tests: `test_switching_one_tenant_does_not_repoint_another_tenant` + new `AccountStateW09Test` (two-tenant independence, BC, factory re-seat).

**W-17 (in place):** `Message\EntityParser` → `MarkdownEntityParser` (file+class, `MessagePlanValidator`, test, fixture, `docs/templates.md`), mirrored CONTRACT docblock on both parsers, and `EntityParserW17Test` proving no `Teleframe\Message\EntityParser` reference survives in `src/` and `html()`/`markdown()` still delegate identically.

**W-12 (patch lane):** reconstructed the snapshot `Teleframe.php` + `HandlerRegistry`, fixed `accountScoped()` to normalize non-`'*'` scopes to `(int)` (so `observe('7')` fires and collapses with `observe(7)` under first-match-wins). Red→green verified (9 tests/16 assertions). Patch installed at `inspection-snapshot/fixes-for-main/W12-observe-int-scope.patch`, `--3way`-capable, applies clean to the snapshot == main tree today; README FIX-FE section added.

Verified: `php -l` clean on all touched PHP, zero-regex clean, **76 tests / 214 assertions OK** across W-09 + Message suites. `.ledger/fix-fe.md` written (with the autoload quirk flagged for the integrator) and `COMPLETE: fe - 2026-09-23` appended to `wave2-status.txt`.
