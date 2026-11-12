In /home/me/Documents/projects/teleframe. One focused fix, finish in ONE turn.

Friction F15-1 from .brain/evidence/2026-10-15-v1-5-audit.md: `PassportServiceProvider::registerWire()` binds `PassportSupport::WIRE_KEY`, but the two login services are never handed it — `new PassportLoginService(...)` around PassportServiceProvider.php:413-424 and `new PassportAnonymousLoginService(...)` around :378-402 omit `wire:` and `documents:`, even though both constructors accept them (PassportLoginService.php:48-59, PassportAnonymousLoginService.php:154-166). Consequence: `PassportLoginService::documentCoverage()` (:382-383) falls back to `new PassportDocumentResolver(null, $this->wire)` with wire===null, so every section-4 FILE slot resolves to `PassportDocumentRefusal::WIRE_UNAVAILABLE` even in an install where the host bound `teleclient.passport.scope` correctly.

Fix: pass the resolved wire contract (and documents resolver) into both login services from the container. `UserScopePassportWire::__construct()` (:38-41) takes `?UserAccountScope $scope = null` and defers refusal to `call()` (:49), so passing it unconditionally is safe and cannot turn a silent failure into a boot failure.

You own ONLY: src/Laravel/Providers/PassportServiceProvider.php (and its two login-service call sites if a new file is genuinely required). Do NOT touch src/Teleframe/Bus/** or bin/** — another lane owns those. Do not commit.

Verify with `timeout -k 5 180 vendor/bin/phpunit tests/Passport/` — if that path does not exist, run `timeout -k 5 30 ls tests/ | grep -i passport` and run the single nearest Passport test file instead. Also run `timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel/Providers` and paste both. Never run the full suite or `composer verify`.

Write .brain/evidence/2026-10-15-fix-f15-1-wire-binding.md with the diff summary and pasted gate output, then reply with only: gates run and their exit codes, plus one line saying whether a document slot now resolves.

I'll start by reading the relevant files.

Now the fix:

Now the gates.

Now the probe (outside the repo, in `/tmp`):

Now I'll rewrite the probe to match the real row/assertion shapes.

The gate was observed failing pre-fix. Restoring and re-running everything on the fixed tree:

Now the evidence file.

Gates run (exit codes):

- `vendor/bin/phpunit tests/Passport/` — **0** (417 tests, 1983 assertions)
- `vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel/Providers` — **0** (no errors; that dir holds only `TeleframeServiceProvider.php`, so also ran the changed file `src/Laravel/PassportServiceProvider.php` — **0**)
- `vendor/bin/phpunit tests/Laravel/Http/Dashboard/PassportLoginFlowTest.php` — **0** (19 tests)
- `vendor/bin/phpunit tests/Laravel/Http/Dashboard/PassportAnonymousLoginFlowTest.php` — **0** (27 tests)
- throwaway probe (in `/tmp`, not in the repo): **1** on the pre-fix tree (`wire===null`), **0** after the fix (13 assertions)

A §4 FILE slot now resolves: with `teleclient.passport.scope` bound, the container-composed `PassportLoginService` returns a real decrypted `PassportDocument` carrying the original bytes, where it previously refused `WIRE_UNAVAILABLE`. Diff, path note (`src/Laravel/PassportServiceProvider.php`, not `Providers/`), and pasted gate output are in `.brain/evidence/2026-10-15-fix-f15-1-wire-binding.md`; nothing committed.
