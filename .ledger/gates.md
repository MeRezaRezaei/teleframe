# Gate report — INSPECTOR-GATES-FINISH — 2026-09-22

Worktree: `/home/me/Documents/projects/teleframe-inspect` (HEAD `6de04a7e`,
branch `inspection/2026-09-22-senior-test`; `vendor/` is a symlink to the main
tree). Main tree never written. No long-lived processes, no Redis/services touched.

**Overall: 3 of 5 gates PASS; 1 gate FAIL (php -l lint); 1 gate PASS-with-note
(composer verify passes but is blind to the lint failure).**

---

## 1. composer verify (phpunit + phpstan) — PASS (exit 0)

- Command: `composer verify` (= `composer test` + `composer stan`
  → `phpunit` then `phpstan.phar analyse -c phpstan.neon.dist`)
- Log: `.ledger/gates-composer-verify.log`
- Exit code: 0 (log tail shows both sub-gates green; no failure output)

Key output (tail):

```
OK, but some tests were skipped!
Tests: 1364, Assertions: 16563, Skipped: 9.
...
 [OK] No errors
```

Notes:
- PHPUnit: 1364/1364 pass, 9 skipped (skips are the normal opt-in/live-gate skips).
- PHPStan level 5, `src` only: no errors.
- Repeated `WARNING: database "teleproto_night_test" has a collation version
  mismatch` lines are environment noise (PG collation 2.39 vs OS 2.43), not
  test failures.
- **Caveat:** phpstan `excludePaths` contains `src/Schema/Generated/**`
  (phpstan.neon.dist:12), so this gate cannot detect the parse errors found by
  the lint gate below. PHPUnit never loads the affected classes.

## 2. standalone smoke — PASS (exit 0)

- Command: `php bin/standalone-smoke.php`
- Log: `.ledger/gates-standalone-smoke.log`
- Exit code: 0 (all 45 checks printed `✓`, zero failures, no error output)

Key output (tail):

```
  ✓ RelayTerminal dispatches outbound + produces the inbound reply (fake scope)
  ✓ RelayFrameDialBridge constructs + seats a pump without dialing
  ✓ RelayFactory::bridgeFor builds a lazy frame-dial bridge without resolving the vault
```

Every module constructible plain-PHP as required. No failures to quote.

## 3. Pg track — PASS (exit 0)

- Command: `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg`
- Log: `.ledger/gates-pg.log`
- Exit code: 0 (ran to completion; final line green)

Key output (tail):

```
Time: 00:03.649, Memory: 61.00 MB

OK (11 tests, 144 assertions)
```

Ran against unix-socket peer auth. Same benign collation-mismatch warnings as
above; no failures.

## 4. Regeneration idempotence (run 1 → run 2) — PASS

- Command run 1 (previous session): `php bin/regenerate --ship`
  → `.ledger/gates-regen-run1.log`, `-status.txt`, `-diff.txt`
- Command run 2 (this session): `php bin/regenerate --ship` — **exit code 0**
  → `.ledger/gates-regen-run2.log`, `-status.txt`, `-diff.txt`

Run-2 output (byte-identical to run 1):

```
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash 0b5d3c1aa3d0)
shipped: 0 curated migrations to /home/me/Documents/projects/teleframe/src/Laravel/Migrations (dial: auth, messages, users, channels, updates, help, contacts)
```

Working tree after run 2 (`git status --short`):

```
 M docs/verbatim-goals.md
 M docs/verbatim.md
?? .ledger/
?? inspection-snapshot/
```

`git diff --stat`:

```
 docs/verbatim-goals.md | 168 ++++++++++----------------------------
 docs/verbatim.md       | 217 ++-----------------------------------------------
 2 files changed, 53 insertions(+), 332 deletions(-)
```

Comparison vs run-1 recorded state:

- `diff run1-status.txt run2-status.txt` → **identical**
- `diff run1-diff.txt run2-diff.txt` → **identical**
- Manifest hash identical across runs (`0b5d3c1aa3d0`).

**Verdict: PASS.** Run 2 produced no new diff vs run 1's recorded state. The
`docs/verbatim*.md` modifications are pre-existing worktree edits (not produced
by the regenerator — the regen touches only `src/Schema/Generated/**` and the
migration dial), and the untracked `.ledger/` / `inspection-snapshot/` are
inspection artifacts. No generated file differs from HEAD.

## 5. PHP lint (`php -l` sweep) — FAIL (non-zero)

- Command: `find src tests bin -name '*.php' -print0 2>/dev/null | xargs -0 -n1 php -l 2>&1 | grep -v 'No syntax errors' || echo LINT-CLEAN`
- Result: **FAIL** — first failure aborts `xargs` ("exited with status 255;
  aborting"); an exhaustive per-file loop was then run and found **11 files**
  with parse errors (all in `src/Schema/Generated/Data/Methods/`, all committed
  at HEAD, none modified by either regen run).
- Never printed `LINT-CLEAN`.

Failures quoted verbatim (one per file, same error):

```
PHP Parse error:  syntax error, unexpected token "$", expecting variable in src/Schema/Generated/Data/Methods/InvokeAfterMsgsData.php on line 22
Errors parsing src/Schema/Generated/Data/Methods/InvokeAfterMsgsData.php
```

The 11 affected files (all `php -l` errors, line 22 in each):

1. `src/Schema/Generated/Data/Methods/InvokeAfterMsgsData.php`
2. `src/Schema/Generated/Data/Methods/InvokeAfterMsgData.php`
3. `src/Schema/Generated/Data/Methods/InvokeWithLayerData.php`
4. `src/Schema/Generated/Data/Methods/InvokeWithoutUpdatesData.php`
5. `src/Schema/Generated/Data/Methods/InitConnectionData.php`
6. `src/Schema/Generated/Data/Methods/InvokeWithBusinessConnectionData.php`
7. `src/Schema/Generated/Data/Methods/InvokeWithGooglePlayIntegrityData.php`
8. `src/Schema/Generated/Data/Methods/InvokeWithReCaptchaData.php`
9. `src/Schema/Generated/Data/Methods/InvokeWithApnsSecretData.php`
10. `src/Schema/Generated/Data/Methods/InvokeWithMessagesRangeData.php`
11. `src/Schema/Generated/Data/Methods/InvokeWithTakeoutData.php`

Offending source quoted verbatim (`InvokeAfterMsgsData.php:21-26`, identical
shape in all 11; confirmed present at HEAD via `git show HEAD:...` and
unmodified by either regen run — `git diff HEAD -- src/Schema/Generated/` is
empty):

```php
    public function __construct(
    public mixed ${X,
    public array $msgIds,
    public mixed $query,
    ) {
    }
```

`public mixed ${X,` is not valid PHP (the generator emits a literal `${X`
parameter — evidently the TL result type `X` interpolated into a property
placeholder without a closing/valid variable name). Attempting
`class_exists(...InvokeAfterMsgsData)` fatals with the same parse error.

Why other gates missed it:

- phpstan: `excludePaths: src/Schema/Generated/**` (phpstan.neon.dist:8-12) —
  the entire generated mirror is outside analysis.
- phpunit: no test autoloads these 11 DTO classes (grep shows only TL
  signature-string mentions in `TLSignatureParserTest`, not the Data classes).
- smoke: exercises only modules that construct; the layered-invoke Data DTOs
  are not loaded.

Any runtime path that resolves these request DTOs (layered invokes /
`initConnection` family) will fatal at class load. This is a generator bug in
the schema pipeline (`teleframe:regenerate` output is byte-stable — it
reproduces the broken file identically, which is why the idempotence gate
still passes).

---

## Summary table

| Gate | Command | Exit | Verdict |
| --- | --- | --- | --- |
| composer verify | `composer verify` | 0 | PASS (1364 tests OK; phpstan `[OK] No errors`) |
| standalone smoke | `php bin/standalone-smoke.php` | 0 | PASS (45/45 ✓) |
| Pg track | `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` | 0 | PASS (11 tests, 144 assertions) |
| regen idempotence | `php bin/regenerate --ship` ×2 | 0 / 0 | PASS (run-2 status+diffstat identical to run-1; hash `0b5d3c1aa3d0`) |
| php -l lint | `find … \| xargs -0 -n1 php -l` | ≠0 | **FAIL** — 11 parse errors in `src/Schema/Generated/Data/Methods/*` (`public mixed ${X,`) |
