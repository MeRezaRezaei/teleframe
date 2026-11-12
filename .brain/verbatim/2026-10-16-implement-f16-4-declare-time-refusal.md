In /home/me/Documents/projects/teleframe, close friction F16-4 from .brain/evidence/2026-10-15-v1-6-audit.md — the false red in a diagnostic, whose correct fix is a declare-time refusal that is a host-visible behaviour change. Read that audit section first for the exact file:line and what the false red is.

Context: a previous lane fixed the adjacent F16-5 by making a refused install reported-but-not-fatal, because F16-1's wider guard would otherwise kill boot(). F16-4 is the related but separate item: something currently reports a false red in a diagnostic where the honest answer is to refuse at declare time instead. Decide whether that host-visible refusal is actually correct, and if it is, implement it in a way that fails loudly and early rather than producing a misleading diagnostic later.

Prove it with a real gate: run the nearest existing test (find with timeout -k 5 30 ls tests/ | grep -iE "app|handler|boot") before AND after, pasting both, and confirm the new behaviour is asserted rather than merely implied.

You own only the file(s) the audit names for F16-4, plus the test file you create or extend. Do NOT touch src/Teleframe/Bus/**, tests/Bus/**, tests/Ingest/**, src/Teleframe/Backup/**, src/Teleframe/Ingest/**, or src/Laravel/config/** — other work is in flight there. Do not commit.

Verify with, each pasted: timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress on the package you touched, the test dir from above, and timeout -k 5 300 php bin/standalone-smoke.php.

If you conclude the host-visible refusal is wrong and the diagnostic should stand, say so plainly with evidence and write that instead of forcing the change.

Write .brain/evidence/2026-10-15-fix-f16-4-declare-refusal.md and reply with only: whether you implemented the refusal yes/no, the before and after test exit codes, and the phpstan and smoke exit codes.

I'll start by reading the audit section for F16-4.

Confirmed the false red, and found it is worse than audited: the (app,call)→type mapping is **non-injective**. Now writing the test first, to get a real RED.

RED confirmed (5 failures, exit 1). Now adding the audit-named agreement test to `AppCallSpecTest.php`.

**Implemented the refusal: YES.** `AppDefinition::define()` now refuses a name holding the wire separator (space) — call names always, app names only when the app declares a call — with `InvalidArgumentException` naming the row, the offending half, and an accepted replacement. Nothing is trimmed (§1.4 in the evidence), and it fails at declare time, before any schedule is armed. Measured finding beyond the audit: the (app,call)→type mapping is **non-injective** — `('my app','status-ping')` and `('my','app status-ping')` render the identical type — which is why no `parseAppCall()` fix exists.

**Test exit codes** (`vendor/bin/phpunit`)
- before: `tests/App/AppCallSpecTest.php` = **0** (6 tests, 20 assertions) · `tests/App` = **0** (141 tests, 491 assertions)
- RED on unmodified src: new file **1** (5 failures) · extended `AppCallSpecTest` **1** (1 failure)
- after: `tests/App/AppCallSpecTest.php` = **0** (9 tests, 81 assertions) · new `AppNameRepresentsOnTheWireTest` = **0** (7 tests, 19 assertions) · `tests/App` = **0** (160 tests, 1747 assertions)

**phpstan** (`--level=5 --no-progress`)
- `src/Teleframe/App` = **0**
- `tests/App` = **1** — 36 errors, **0 in the two files I own**; all in other lanes'/pre-existing files (per-file table in evidence §4). CI's phpstan scope is `src` only.

**`php bin/standalone-smoke.php` = 0**

Not committed. Residuals recorded, not absorbed: `AppCallSpec.php:89`'s now-false parenthetical (audit-fenced file) and the `bin/teleframe-worker --app='my app'` CLI path, which can still register an unrepresentable type.
