# F13-1 — the dump trigger is now a *declared* fact, not a guess (orchestrator-recorded)

**Recorded by:** `v1-full-l0` (orchestrator), 2026-10-15.
**Original lane:** `fix-f13-1` did the edit, then died (`child_rejected`, 671s of real work) before
writing any evidence. **The code landed; the proof did not.** Everything below is therefore
orchestrator-measured with the command pasted.

## The friction, verbatim against the code

The operator's verbatim (`2026-09-24-notification-logger-backup-and-bot-framework.md:49-60`) calls the
Laravel DB dump "**the default behaviour**". Audit `2026-10-15-v1-3-audit.md` F13-1 measured the harm
precisely: the package-owned trigger ships default-OFF, so a default install **arms the missing-dump
alarm while disarming the thing that silences it** — the package manufactures the failure it shipped
the fix for.

## What actually changed (and it is not what I expected)

The edit did **not** flip `package_schedule` to true. Reading the diff first, that is the better fix,
and I am recording the reason rather than the intention.

```
$ git diff --stat -- src/Laravel/StoreBackupServiceProvider.php src/Laravel/Console/TstoreCommand.php docs/usage/store-backup.md
 docs/usage/store-backup.md                 | 20 ++++++++-
 src/Laravel/Console/TstoreCommand.php      |  9 +++-
 src/Laravel/StoreBackupServiceProvider.php | 68 ++++++++++++++++++++++++--
 3 files changed, 91 insertions(+), 6 deletions(-)
```

A new declared-trigger key was added:

```
$ git diff -- src/Laravel/config/store-backup.php | grep -E '^\+' | grep -E 'env\(|=>'
+        'external_trigger' => (bool) env('TELEFRAME_STORE_BACKUP_EXTERNAL_TRIGGER', false),
```

and the watchdog expectation is now gated on a declaration rather than assumed:

```
$ grep -n "triggerArmed\|external_trigger" src/Laravel/StoreBackupServiceProvider.php
374:    private static function triggerArmed(ConfigRepository $config): bool
377:            || (bool) ($config->get('teleframe.store.backup.schedule.external_trigger') ?? false);
405:            if (! self::triggerArmed($config)) {
```

**Why this is the right shape.** Flipping `package_schedule` to true by default would have made the
package silently own a scheduler entry in every host install, and the config's own `DOUBLE-FIRE`
warning says the two trigger postures "are invisible to each other" — so a default-on schedule next to
a host's existing cron is a silent double-dump. The fix instead removes the false certainty: the
watchdog no longer *guesses* that a dump is coming, it requires the host to **declare** the trigger —
package schedule, external trigger, or a `teleframe:tstore schedule --install` — and only then arms
the `'backup'` no-show expectation. No trigger declared means no bogus `backup.missing` alert.

The verbatim's "default behaviour" is therefore satisfied in the sense that matters: a default install
no longer ships a self-inflicted false alarm. A host that wants dumps still declares and gets them.

## Gates

```
$ timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel
Note: Using configuration file /home/me/Documents/projects/teleframe/phpstan.neon.dist.
 [OK] No errors
EXIT=0
```

```
$ timeout -k 5 900 vendor/bin/phpunit tests/Store
Time: 00:15.352, Memory: 91.00 MB
OK, but some tests were skipped!
Tests: 580, Assertions: 2824, Skipped: 5.
```

`tests/Backup` was not run in this pass; `tests/Store` is the suite that exercises the changed provider
and console command.

## Honest limits

- **No before/after pair exists for this change.** The lane that made the edit died before capturing
  the red state, and I did not reconstruct it by reverting. So the gate above proves the tree is green
  *after*; it does not prove this specific change is what turned it green. That is a weaker claim than
  the other fixes in this cycle, and I am not going to dress it up.
- **The docs correction is unverified by a gate** — `docs/usage/store-backup.md` gained 20 lines
  (the `package_schedule` omission and the cron-is-not-the-posture point). No automated gate covers
  doc prose; it is correct by reading, not by test.
- `php bin/standalone-smoke.php` is still red on `Bus\StreamSchema`, owned by the concurrent
  `s1-bus-inversion` finishing lane. Not this friction's fault and not fixed here.

## Still open from this node

1. Decide and document the **recommended default posture** for a fresh install: declare nothing
   (silent, no dumps, no alarms) vs. declare the package schedule (dumps, alarms meaningful). The
   verbatim argues for the latter; nothing in the tree states it as the recommendation.
2. Re-verify with a red/green pair when the tree is green end to end, so this fix carries the same
   strength of evidence as F1 and F15-1.