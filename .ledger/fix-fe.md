# FIX-FE — senior-inspection fixes (W-09, W-12, W-17)

Agent: fe (fix lane). Findings source:
`docs/test-reports/2026-09-22-senior-inspection.md` (W-09 MEDIUM tenant-broken
ACTIVE switch, W-12 MEDIUM numeric-string observe scope never fires, W-17
MEDIUM EntityParser name collision).

Lane split: W-09 + W-17 touch files that exist at the worktree `HEAD` (commit
`6de04a7e`) and are fixed **in place** in this worktree (delivered with the
worktree's own integration diff). W-12 targets the WIP-only
`Teleframe::observe()` surface (absent from `HEAD`) and is delivered as a git
patch against the snapshot state (== main tree today) in
`inspection-snapshot/fixes-for-main/`.

## Harness note (autoload quirk — integrator MUST read)

`vendor/` in this worktree is a symlink to the main tree's vendor. The main
vendor's generated classmap resolves `MeRezaRezaei\Teleframe\*` to the **main
tree's** `src/` (paths through the symlink), so a plain
`vendor/bin/phpunit --bootstrap vendor/autoload.php` executes MAIN-tree code,
not this worktree's. All runs here used
`/tmp/…/opencode/fe-bootstrap.php` (loads the symlinked autoloader, then
rewrites every `MeRezaRezaei\Teleframe*` classmap entry whose `/src/` or
`/tests/` suffix exists in the worktree to the worktree path, and prepends the
composer PSR-4 prefixes). Keep that technique in mind when re-verifying.

## W-09 — ACTIVE account must be tenant-scoped (fixed in place)

Found state: `RelayActiveAccount` already carried a scoped API
(`switchFor`/`currentFor`/`currentGenerationFor`, `SCOPE_GLOBAL`, sanitized
scope keys; keys `relay:active:account[:scope]`, `relay:active:generation[:scope]`;
BC preserved via global-scope keys) — prior partial FE work, not wired or
tested. This lane completed the wiring:

- `src/Laravel/Http/Controllers/Dashboard/RelaySwitchController.php` —
  `store()` now calls `switchFor($this->scopeId($request), …)`; new
  `scopeId()` returns the authenticated owner `UserClass#<id>` (same
  `owner_type:owner_id` pair ConcernsScopesVault scopes accounts by) or
  `'anonymous'` for a null user. A tenant switch writes
  `relay:active:account:<owner>` and bumps only
  `relay:active:generation:<owner>`.
- `src/Laravel/Services/RelayVaultTerminalFactory.php` — optional 5th ctor
  param `?string $scope = null`; `dispatch()`/`currentGeneration()` route
  through `currentFor($scope)`/`currentGenerationFor($scope)` when a scope is
  set, else the legacy global keys (BC). A long-lived consumer bound to one
  tenant re-seats only on ITS OWN generation — a cross-tenant switch can no
  longer pivot it.
- Tests: `tests/Laravel/Http/Dashboard/RelaySwitchTest.php` — existing tests
  assert `currentFor($scopeId)` and `current()` (global) stays null after a
  tenant switch; new `test_switching_one_tenant_does_not_repoint_another_tenant`.
  New `tests/Laravel/AccountStateW09Test.php` (3 tests): two tenants switch
  independently, a scoped switch leaves the legacy global context + generation
  untouched, and the terminal factory re-seats only on its own scope's
  generation (dispatch harness brute-forcing accounts 11/22/33).

## W-12 — `observe(int|string)` numeric-string scope (WIP-only patch lane)

`Teleframe::observe('7', …)` never fired: `accountScoped()` compared the
string scope to the **int** `Update->accountId` with strict `!==`. Only `'*'`
(int spelling) worked. Fix normalizes once before the closure is built:
`$accountId = $accountId === '*' ? '*' : (int) $accountId;` — `'7'` and `7`
collapse to the same scope (first-match-wins applies), `'*'` still matches
every account, non-numeric strings become 0 (harmless no-op scope per the
documented string = wildcard contract).

`inspection-snapshot/fixes-for-main/W12-observe-int-scope.patch` — two hunks:
`src/Teleframe/Teleframe.php` (accountScoped normalization) +
`tests/Handler/ObserveApiTest.php` (two new tests: numeric-string scope fires
only for its account and skips the foreign frame; int vs numeric-string of the
same scope collapse to a single first-match registration). README entry added
to `inspection-snapshot/fixes-for-main/README.md` (FIX-FE section).

Verified red→green: numeric-string tests FAIL on the pre-fix snapshot
(`[7,7]` expected, `[]` got) and PASS after the fix — 9 tests / 16 assertions
on the extended ObserveApiTest via the worktree harness with the snapshot
Teleframe + HandlerRegistry mapped in (worktree `HEAD` lacks both `observe()`
and `HandlerRegistry::reset()`, which the main tree has). Patch applies clean
(`git apply --check`) against the reconstructed snapshot and reproduces the
fixed tree byte-for-byte.

## W-17 — EntityParser name collision (fixed in place)

Two classes named `EntityParser` in adjacent namespaces (`Core\Entities` DOM/
MarkdownV2 parser vs `Teleframe\Message` conventional-input adapter). Renamed
the Message-layer adapter (least invasive — 2 src references vs 5 for the
Core class) and shared a documented wire contract so they can never drift:

- `src/Teleframe/Message/EntityParser.php` → `MarkdownEntityParser.php`
  (class renamed; Q13 adapter docblock unchanged).
- `src/Teleframe/Message/MessagePlanValidator.php` — `EntityParser::`
  `ENTITY_EXTRA_KEYS` → `MarkdownEntityParser::`.
- `tests/Message/EntityParserTest.php` →
  `MarkdownEntityParserTest.php` (16 tests renamed).
- `tests/Message/fixtures/templates/markup.php` — import + call renamed.
- `docs/templates.md` — API example updated.
- `src/Core/Entities/EntityParser.php` + `MarkdownEntityParser.php` — mirrored
  CONTRACT docblock (`{'_','offset','length'}` in UTF-16 units, text travels
  with entities, cross-reference both classes).
- New `tests/Message/EntityParserW17Test.php` (7 tests): no
  `Teleframe\Message\EntityParser` string survives anywhere in `src/`; the
  adapter class resolves to `MarkdownEntityParser.php`; `html()`/`markdown()`
  still delegate to the Core parser (identical output); both parsers emit the
  shared shape; `MessagePlanValidator` reads the renamed constant.

## Verification evidence

- `php -l` clean on all touched PHP (6 src files + 5 test/fixture files).
- Zero-regex: `rg preg_` clean in `src/Teleframe/Handler/`,
  `src/Teleframe/Message/`, and `src/Core/Entities/EntityParser.php`.
- `vendor/bin/phpunit --no-configuration --bootstrap <fe-bootstrap>`
  (worktree classmap override) on: `AccountStateW09Test`,
  `RelayActiveAccountTest`, `RelayVaultTerminalFactoryTest`, `RelaySwitchTest`
  (Testbench), and the full `tests/Message/` suite → **76 tests, 214
  assertions, OK**.
- W-12 patch: `git apply --check` clean on the reconstructed snapshot; red
  confirmed pre-fix, green post-fix (9 tests / 16 assertions).