Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; the pipeline is created automatically; a red pipeline is a later-cycle to-do, not a stop. Locally you may run `php -l`, `vendor/bin/phpstan analyse --level=5 <your paths>`, `php bin/standalone-smoke.php`, and SHORT focused suites for the files you touched. Do NOT commit. Do NOT push. Just leave the work in the tree and report.

## YOUR SLICE: two schedule seams build a publisher and never ARM it
You own EXACTLY: `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/NotifyServiceProvider.php`, `src/Laravel/Console/TstoreCommand.php`, `src/Laravel/Console/NotifyCommand.php`, `src/Teleframe/Store/Schedules/`, and test files under `tests/Laravel/`, `tests/Notify/`, `tests/Store/`.
DO NOT touch `src/Laravel/StoreBackupServiceProvider.php` (it is the worked example — READ it), `src/Laravel/config/`, `src/Teleframe/Store/` outside `Schedules/`, `src/Teleframe/Passport/`, `src/Schema/`, `docs/`, `CHANGELOG.md`, `docs/verbatim*`, `phpunit.xml.dist`, `bin/`.

## The gap, verified
`ab1961bc` wired the drivers for the tstore and notify schedule seams: `teleframe.tstore.schedules` and `teleframe.notify.schedules` now select `null`|`temporal`, prefer a host-bound `RecurringScheduleClient`, else the optional `temporal/sdk` client, else refuse by name at resolve time. `docs/store.md` now says the honest thing: **"It builds a describable publisher, not an armed job. Nothing calls `install()` on this seam, so no tstore maintenance schedule fires."**

Verify that claim yourself first — `grep -rn 'SCHEDULES_KEY' src/Laravel/`. The backup seam DOES arm (`StoreBackupServiceProvider.php:540` makes the publisher and hands it to the scheduler). The tstore seam is only read by `TstoreCommand::schedules()` at `:380`, which prints `describe()`. The notify seam likewise.

**So the user's ask — *"i prefer rabit mq to be used as queue and temporral for shcduls we have them both installed baremetal in this os"* — is still only half met for two of the three schedule seams.** The driver can be selected; nothing arms it.

## The goal
1. **Make the tstore maintenance schedules actually arm**, on the same lazy, no-dial-at-boot posture the backup seam uses. Mirror `StoreBackupServiceProvider.php:368-434` and `:540` rather than inventing a second shape. Whatever produces the specs (`StreamSchema::STRIKES_KEY`, the hot-cache prune, the media index — read the `SchedulePublisher` docblock and `BackupScheduleSpec` for the established shape) must flow through `install()`.
2. **Make the notify schedules actually arm**, if the notify core has recurring work that belongs on this seam. If it genuinely has none, say so with evidence and do NOT invent work to justify the wiring — an honest "this seam has nothing to arm, and here is why" is a better outcome than a fabricated schedule.
3. **Never arm at boot.** The binding stays a deferred singleton; nothing resolves, dials, or writes during `register()`. `php bin/standalone-smoke.php` must still exit 0 with no container — that is the real check.
4. **Never arm twice.** `install()` is idempotent by schedule id (`SdkTemporalScheduleClient` upserts), but arming on every command invocation would be a new failure mode. Decide and document WHERE arming happens: once per process, on an explicit command, on a lifecycle hook. Whatever you choose, a second call must not stack or duplicate.
5. **`null` stays the shipped default.** A package that silently starts dumping a production database, or firing maintenance jobs, on install is a surprise — that ruling is in the ledger and is not yours to relitigate. An UNKNOWN driver still throws loudly.

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. Short focused suites green: `vendor/bin/phpunit tests/Laravel/ tests/Notify/ tests/Store/` (these are focused, not the full suite — that is allowed).
3. `vendor/bin/phpstan analyse --level=5 src/Laravel/ src/Teleframe/Store/Schedules/` → `[OK] No errors`.
4. `grep -rn 'preg_' src/Laravel/ src/Teleframe/Store/Schedules/` → no NEW hits.
5. `php bin/standalone-smoke.php` exits 0.
6. **Falsify, and report the counts**: remove the `install()` call and confirm a test fails; arm twice and confirm a test catches the duplicate; set the default driver to something armed and confirm a test fails. A wiring change with no test that can fail is the same defect class as a dead config key.
7. If you conclude the notify seam has nothing to arm, prove it by listing the recurring work you looked for and where it is or is not.

Report concisely: what now arms and where, the arming-point decision and why, the notify verdict, falsification counts, gate output, and anything left with its exact file:line.

I'll start by reading AGENTS.md and the relevant code.

Now I'll write the maintenance spec class.

Now the command's arming path:

The backup seam turns out to be stranded too. Let me verify before deciding:

Now the command/provider-level arming test:

Now remove the redundant provider registration inside the boot test and fix the null-instance watchdog binds:

Now the full focused suite:

Green. Now the other gates:

Now falsification. Experiment A — remove the `install()` call:

Now move the arming-test double into its own file too:

Done. All gates green, nothing committed.

## What now arms, and where

**Arming-point decision: an explicit artisan action, opt-in behind `--install`, on the action that already owns each seam.** Not boot, not every invocation. Reasoning, recorded in code at `src/Laravel/Console/TstoreCommand.php:390-420`:
- not boot — a provider that armed on every web request/queue tick dials Temporal from a request, and the `'null'`-default ruling isn't mine to relitigate;
- not every invocation — then `tstore ls` would upsert two schedules, a new failure mode;
- so one operator action, matching the two shapes already in the tree (`app calls --install`, `notify schedules --install`).

| Seam | Arming entry point | Payload producer |
|---|---|---|
| tstore maintenance | `teleframe:tstore schedules --install [--every-prune=N --every-sweep=N]` → `TstoreCommand.php:451` | **new** `src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php` |
| store backup | `teleframe:tstore schedule --install` → `TstoreCommand.php:693` | existing `BackupScheduleSpec` |
| notify | `teleframe:notify schedules --install` → `src/Teleframe/Notify/NotifyCommand.php:227` (**already existed**) | existing, inline in the command |

`teleframe.tstore.schedules` now arms two real jobs: `tstore-hot-cache-prune` → `teleframe:tstore prune` (`StoreService::prune()` is `$cache->evict()`, local, argument-free) and `tstore-registry-sweep` → `teleframe:tstore sync`. Cadences are ctor/CLI args, not config keys — `src/Laravel/config/` isn't my file and reading an undeclared key is the defect AppServiceProvider had to undo.

**The two I deliberately did NOT invent:** `STRIKES_KEY` — `IngestConsumer.php:382` sets `EXPIRE` on that hash per write, so a strike retires itself; a periodic prune deletes nothing. Media index — the `listen` config comment settles it (`index` "is always available and exact", live indexing is the listener's job), and `index` takes a bucket argument, so it is not expressible as one schedule without inventing a bucket-discovery contract. Both exclusions are named with reasons in `StoreMaintenanceScheduleSpec::describe()`.

**A third seam was also stranded, contrary to the brief.** `StoreBackupServiceProvider.php:540` makes the publisher and hands it to the scheduler — but `grep -rn 'scheduler->install' src/` returned nothing: `TemporalBackupScheduler::install()` had **no production caller at all**. All three seams were describe-only. Fixed inside my file (`TstoreCommand::schedule()`), needing zero changes to `StoreBackupServiceProvider`.

`TeleframeServiceProvider.php` and `NotifyServiceProvider.php` needed nothing — bindings were already correct (deferred singleton, driver select, refuse-by-name). I touched neither.

## Notify verdict: it has recurring work, and it was already armable

One recurring job exists in 30 files: the no-show watchdog check (`NoShowWatchdog::check()`, `teleframe:notify watch --check`). Everything else is event-driven or self-managing: sends/queue drains (RabbitMQ's own consumer loop), `PremiumProbe` (TTL cache), `RateLimitPolicy` (a window check, not a sweep), topics/capabilities (declarative). So: nothing invented, and **no new notify arming point** — a second one would be a duplicate shape. The real deliverable was honesty: `NullSchedulePublisher` was *withholding* `teleframe.notify.schedules` and `teleframe.tstore.schedules` from the operator text precisely because no armed seam existed. Both now name the driver **and** its `--install` command, with the machine check (every named key is really read) still green.

## Falsification counts

| Experiment | Caught by |
|---|---|
| A — `install()` removed from the arming path | **4** (1 error, 3 failures) in `tests/Laravel/TstoreScheduleArmingTest.php` |
| B — spec ids made non-deterministic (re-arm stacks) | **7** (4 in `StoreMaintenanceScheduleSpecTest`, 1 error + 2 failures in `TstoreScheduleArmingTest`) |
| C — shipped default flipped to `temporal` (config reverted immediately, `git diff` clean) | **3** (mine + both `SchedulesDriverWiringTest` default assertions) |

The doubles store one entry per schedule id (server semantics), so stacking shows as a second registry entry, and the op log distinguishes `create` from `update` — `['create','create','update','update']`.

## Gates

- `php -l`: clean on all 9 files I touched.
- `vendor/bin/phpunit tests/Laravel/ tests/Notify/ tests/Store/` → **971 tests, 3692 assertions, 0 failures**, 2 skipped (pre-existing SDK/opt-in skips).
- `vendor/bin/phpstan analyse --level=5 src/Laravel/ src/Teleframe/Store/Schedules/` → **`[OK] No errors`**.
- `grep -rn 'preg_' src/Laravel/ src/Teleframe/Store/Schedules/` → **0**.
- `php bin/standalone-smoke.php` → **exit 0**.

## Left over, exact

- `docs/store.md:69` — "It builds a describable publisher, not an armed job. Nothing calls `install()` on this seam" is now **false**. `docs/` is not my slice.
- `docs/usage/integration.md:284` — same claim, same reason.
- `src/Laravel/config/teleframe.php:541-556` and `src/Laravel/config/notify.php:186-212` — comment blocks still assert "nothing ever calls install() on these seams" and that the null text must not name them. Both now stale.
- `bin/standalone-smoke.php` — does not construct `StoreMaintenanceScheduleSpec` (`bin/` not my slice). Mirrored by `tests/Store/StoreMaintenanceScheduleSpecTest.php::test_it_is_plain_php_constructible_with_no_arguments`.
- `tests/Standalone/PlainPhpLoadTest.php` — the docblock says keep it in lockstep with the smoke script; same reason.
- `AGENTS.md` is dirty in the worktree from another agent; I did not touch it and did not commit anything.
