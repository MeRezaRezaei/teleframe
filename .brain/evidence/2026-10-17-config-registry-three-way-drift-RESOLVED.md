# `tests/Config` three-way drift — RESOLVED

Date: 2026-10-17
Closes: `.brain/evidence/2026-10-17-config-registry-three-way-drift.md`
Falsifies the recommended fix in: `.brain/evidence/2026-10-17-suite-wide-red-sweep.md` (Rank 2)

## The two failures

`vendor/bin/phpunit tests/Config` — deterministic, order-independent (reproduced under
`--order-by=random --random-order-seed=1` and `=2`, identical failure set and identical
assertion count both times):

```
1) DeclaredKeyCoverageTest::test_no_classified_key_has_vanished_from_the_config_files
   teleframe.backup.sets.default.premium
   teleframe.backup.sets.default.peer_id
   teleframe.backup.sets.default.peer_type
   tests/Config/DeclaredKeyCoverageTest.php:59

2) DeclaredKeyCoverageTest::test_the_registry_still_covers_the_whole_declared_surface
   Failed asserting that actual size 173 matches expected size 176.
   tests/Config/DeclaredKeyCoverageTest.php:185
```

One shared root cause. `ConfigKeyRegistry` classifies **5** `backup.sets.default.*` keys
(`excludes` :135, `premium` :145, `peer_id` :153, `peer_type` :154, `paths` :155) while
`src/Laravel/config/teleframe.php` declared only **two** (`paths`, `excludes`). 5 − 2 = 3,
which is exactly both failures.

## ⛔ The recommended fix was wrong, and this is why it matters

The sweep report recommends:

> "Three deleted lines clear both failures." — classification: TEST DEFECT, a stale fixture.

**Rejected.** Deleting the three registry entries would have turned a red safety test green
**by removing the safety**. All three keys are read by shipped production code. Verified, not
inferred:

| key | live reader | evidence |
| --- | --- | --- |
| `premium` | `BackupRunner::premiumFlag()` | `src/Teleframe/Backup/BackupRunner.php:610` reads `$setConfig['premium'] ?? null` and **throws `InvalidArgumentException` on a non-bool** |
| `peer_type` | vault-factory bind | `src/Laravel/Providers/TeleframeServiceProvider.php:518` `(string) ($setRow['peer_type'] ?? TelegramVault::PEER_CHANNEL)` |
| `peer_id` | vault-factory bind | `TeleframeServiceProvider.php:524-525` `$setRow['peer_id'] ?? null` → `?int`, passed to `TelegramVault::forScope()` at :527-533 |

`$setConfig` / `$setRow` is `config('teleframe.backup.sets.'.$setId)` —
`src/Laravel/Console/BackupCommand.php:94`.

The provider's own comment states the defect outright:

> "nothing ever handed it a value, so the two documented set-row keys were reachable only by
> building the vault by hand, **and declaring them here without this would have made them
> config read by nothing**." — `TeleframeServiceProvider.php:504-506`

And `ConfigKeyRegistry.php:141-144` already knew: premium "had been read since the F12 fix
with no config file declaring it, which is the same defect shape as this registry's own
READ_CONDITIONAL paragraph records for target.peer_id."

So this was never a stale fixture. It was **shipped production code reading three config keys
the package never declared** — undiscoverable to an operator, and untyped for a key whose
reader throws on a non-bool.

## The fix — declare the three, behaviour-neutral

`src/Laravel/config/teleframe.php`, in the `backup.sets.default` row, after `excludes`:

```php
'premium'   => (bool) env('TELEFRAME_BACKUP_SETS_DEFAULT_PREMIUM', false),
'peer_type' => null,
'peer_id'   => null,
```

`peer_type`/`peer_id` are declared **null on purpose, not defaulted to a value**. The bind
writes `$setRow['peer_type'] ?? PEER_CHANNEL`, so a null lands on `TelegramVault`'s own
defaults (`PEER_CHANNEL`, `peerId null`, find-or-create by title) — exactly the path the line
took before the keys existed. Baking `PEER_CHANNEL` in would make that fallback unreachable
and turn an unset row into a hard bind.

### Proof of behaviour-neutrality

```
declared present : premium=yes  peer_type=yes  peer_id=yes
peerType resolves: PEER_CHANNEL   <- pre-change fallback PEER_CHANNEL (same)
peerId   resolves: NULL           <- pre-change fallback null (same)
premiumFlag input : false  -> false; null would also give false (same)
```

### Proof of reachability (the keys are not dead config)

The registry test only proves *classification*. The code read above proves the keys are
*consumed*. Both halves are needed: classification alone is bookkeeping, consumption alone
is invisible to the operator.

## Gate — observed failing, then green

```
BEFORE:  Tests: 76, Assertions: 1649, Failures: 2.        (exit 1)
AFTER:   OK (76 tests, 1653 assertions)                  (exit 0)
BACKUP:  OK (218 tests, 1186 assertions)                 (exit 0, 68.3s — unaffected)
```

`Backup` re-run green because `premium`/`peer_type`/`peer_id` are read on that path and a
wrong default would have shown up there.

## Counts

declared 173 + 3 = **176** = registry 176. Both assertions now agree **because the drift is
gone**, not because a number was edited.
