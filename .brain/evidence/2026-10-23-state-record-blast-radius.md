# The durable record's blast radius — Cycle 39 (2026-10-23)

## The question

Cycle 38 (`c3c4d7ad`) added a second kind of object to a backup set:

```
teleframe-backup/<set>/state/accepted-manifest
```

It had to be proven that no existing consumer of the set mistakes that object
for a chunk or a manifest — a verifier that samples it, a history walk that
ranks it, or a GC that deletes it would each be a new failure created by the
fix. The GC is the one that would be silent: deleting the record restores the
rollback blind spot the record exists to close, and the next prune would look
healthy while doing it.

## What was checked, and the answer

| Consumer | Path | Verdict |
| --- | --- | --- |
| `Verifier::verify` / `verifyWithKey` | `getLatestManifest()` + the manifest's `chunk_hashes` | **unaffected** — it never enumerates the bucket |
| `listManifests` / `listManifestChunkHashes` / `readManifests` | `list(…/manifests/)` | **invisible** — prefix-scoped (Cycle 35), and `isManifestKey` is a `manifests/` prefix test |
| `nextManifestSequence` / `putManifest` | `list(…/manifests/)` | **invisible** |
| `Pruner` inventory | `findMessagesByName('')` → `list(…/<set>/)` | **sees it, must not delete it** — the listed name is `mstate/accepted-manifest`; `Pruner::isChunkName` requires exactly 64 lowercase hex chars, so it is structurally exempt |
| `Pruner` delete | `delete($name)` → `chunks/<name>` | **cannot reach it** — the state key has no `chunks/` prefix |
| `Pruner::wireNamesFor` | the manifest's chunk address book | **unaffected** — it maps chunk addresses only |
| `Restorer` / `BackupCommand` | `listManifests` | **invisible** |
| older readers | whole-tree listing paths | **ignored on purpose** — `isManifestKey` is a prefix test, so the object is not read as a manifest |

The GC sees the record and leaves it alone. That is a property of the NAME,
not of the object, so it needs a test rather than an inspection: the name is
one constant away from becoming chunk-shaped.

## The regression test

`tests/Laravel/Store/S3DurableTierTest.php::
test_the_durable_record_survives_a_prune_and_still_refuses_a_rollback`

- two manifests (generations 5 and 6), one live chunk, a real
  `Pruner::prune($vault, [$chunk], 'set-a')` pass on the real
  `S3DurableVault` over `FakeS3Gateway` (no lock seam is pinned, so the prune
  takes `BackupRunner`'s documented "Redis unavailable ⇒ proceed unlocked"
  path — the real inventory walk and the real `delete()` calls run);
- asserts `pruned === 0` — the accepted-state record included — and the state
  key is still present;
- then deletes the newest manifest object (the realistic accident a prune is
  followed by) and asserts a FRESH vault still refuses the rollback, which is
  only possible if the record survived.

## Red proof

`STATE_OBJECT` moved to `chunks/bbbb…` — the one placement where the GC does
not exempt it (a future regression this test is written to catch):

```text
1) S3DurableTierTest::test_the_durable_record_survives_a_prune_and_still_refuses_a_rollback
nothing in this set is an orphan — the state record included
Failed asserting that 1 is identical to 0.

/home/codeh/Documents/projects/teleframe/tests/Laravel/Store/S3DurableTierTest.php:842
FAILURES!
Tests: 1, Assertions: 1, Failures: 1.
```

Source restored (`git diff --stat src/Laravel/Store/S3DurableVault.php` empty),
then green:

```text
OK (1 test, 4 assertions)
```

## Gates

| Gate | Result |
| --- | --- |
| `vendor/bin/phpunit tests/Laravel/Store` | `OK (52 tests, 134 assertions)`, 32.5 s |
| `vendor/bin/phpunit tests/Backup/PrunerTest.php` | `OK (15 tests, 42 assertions)` |
| `vendor/bin/phpunit tests/Standalone/PlainPhpLoadTest.php` | `OK (35 tests, 115 assertions)` |
| `vendor/bin/phpstan analyse --level=5 src/Laravel/Store` | `[OK] No errors` |
| `php bin/standalone-smoke.php` | rc=0 |
| `php bin/scan-credentials.php` | rc=0, 6087 files, 1237/1237 commits, object set COMPLETE |
| `php bin/friction-gate.php --tier=fast` | 10 ran / 0 failed, 27.5 s (2 by-design skips) |

## Limits, stated rather than implied

- This proves the CURRENT name is exempt. It does not make any future state
  object exempt automatically: moving the record under `chunks/`, or changing
  `findMessagesByName` so non-chunk names lose their `m` prefix and can look
  hex-shaped, reddens this test only if the new name is 64 lowercase hex.
  The test is the tripwire for the specific regression that matters.
- The prune in this test is the unlocked path. The lock-held skip path is
  covered by `tests/Backup/PrunerTest.php::
  test_prune_skips_entirely_when_a_backup_holds_the_set_lock`, which does not
  involve S3 at all.
