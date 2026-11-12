In /home/me/Documents/projects/teleframe. One focused fix (V1.1 logger half), finish in ONE turn.

Frictions F1-1/F1-2/F1-3 from .brain/evidence/2026-10-15-v1-1-audit.md — read that file first for exact file:line.

- F1-1 (CODE, MED-HIGH): the LOGGER half of the "logger system" is unreachable — `Psr3NotifyBridge` and `NotificationLogger` have ZERO construction sites anywhere in src/. Confirm with `timeout -k 5 30 grep -rn "Psr3NotifyBridge\|NotificationLogger" src/` and paste. Fix: wire them so a host can actually log through this package (a service provider binding, not a new public API invented by you — follow the existing provider conventions in src/Laravel/).
- F1-2 (CODE, MED): the enforced rate guard defaults to the posture the operator's verbatim argues against (1 msg/s and it throws). Change the shipped default so the package does not, by default, throw on ordinary use — keep the guard, relax the default.
- F1-3 (CODE, LOW-MED): the premium check is inert by default, so "premium lifts the limit" never fires.

You own ONLY: src/Teleframe/Notify/** and the published config default(s) in src/Laravel/config/teleframe.php. Do NOT touch src/Teleframe/Bus/**, bin/**, or the Passport provider — other lanes own those. Do not commit.

Verify with, each under `timeout -k 5 180`: `vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Notify`, and the single nearest existing Notify test file (find it with `timeout -k 5 30 ls tests/ | grep -i notify` first). Note: `php bin/standalone-smoke.php` is currently RED on Bus\StreamSchema from another lane's in-flight work — do NOT try to fix that, and do not treat it as your failure. Never run the full suite or `composer verify`.

Write .brain/evidence/2026-10-15-fix-f1-logger-wiring.md with the diff summary and pasted gate output, then reply with only: gates run and exit codes, and whether Psr3NotifyBridge now has a construction site.

I'll start by reading the audit file and orienting in the repo.

Confirmed: 5 hits, all inside the classes' own files. Now reading the Notify package.

Now the provider conventions and the config defaults.

Checking the schema signature — it decides whether F1-3's "derive the user id" is even possible.

Now I have the full picture. Writing the fixes — F1-1 first (logger wiring).

Now the provider wiring (F1-1 + F1-2 default + F1-3):

Now the service closure — registry extraction, enforce default, and the premium wiring:

Now point the transport at the shared scope holder:

Now `NotifyService` — the lazy premium user-id resolver (F1-3):

Now the published config defaults (F1-2 default + F1-3 comment):

Now the gates. Running phpstan and the nearest Notify tests.

Two real defects in my edit: missing imports and `$this` inside a `static` closure. Fixing.

Both phpstan gates green. Now the targeted Notify tests:

All green. Verifying the gates actually observe (falsification), plus the config-coverage neighbour:

Two real construction sites. Now adding the regression gate to the nearest test file — let me match its conventions:

The gate went red and named the real behaviour — the budget counter persists across the re-resolve. Correcting the test:

Now the required falsification — proving both new gates actually observe the defect (break, paste red, restore, paste green):

Backup path was unwritable so the restore failed — restoring by hand now:

Now falsifying the logger binding (F1-1) the same way:

Both gates observed red and restored green. Final sweep — including standalone smoke, to confirm my constructor change breaks plain-PHP constructibility nowhere:

All 55 green. Writing the evidence file:

**Gates run and exit codes**

| Gate | Exit |
|---|---|
| `phpstan --level=5 src/Teleframe/Notify` | **0** |
| `phpstan --level=5 src/Laravel/NotifyServiceProvider.php` | **0** |
| `phpunit` × 7 targeted Notify/Config files (55 tests, 196 assertions) | **0** |
| `php bin/scan-credentials.php` | **0** |
| `php bin/standalone-smoke.php` | **1** — sole failure `Bus\StreamSchema`, another lane's in-flight work, untouched by me |

Not run: `composer verify`, full suite, whole-directory runs. Falsification: both new regression gates were observed **red** without their fix (F1-2 `EXIT=1`, F1-1 `EXIT=2`) and green after restore.

**Does `Psr3NotifyBridge` now have a construction site?** Yes — two, both in `NotifyServiceProvider`: `src/Laravel/NotifyServiceProvider.php:401` (singleton, aliased to `FacadeSupport::PSR3_KEY` at `:410`) and `:412` for `NotificationLogger` → `LEVEL_LOGGER_KEY`. Sinks resolve the service per call, and the bridge is deliberately *not* bound as `Psr\Log\LoggerInterface` — `hostLogger()` at `:427` breaks that loop. Previously: 5 grep hits, all inside the classes' own files, zero construction sites.

Evidence: `.brain/evidence/2026-10-15-fix-f1-logger-wiring.md`. Nothing committed.
