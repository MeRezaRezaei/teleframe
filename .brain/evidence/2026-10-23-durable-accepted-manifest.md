# The durable accepted-manifest record — Cycle 38 (2026-10-23)

## The defect

`.brain/verbatim-goals.md:3750` (Cycle 39 Goal H, after Cycle 36/37):

> **The generation high-water mark is not durable** (a fresh process accepts
> whatever the bucket offers …). For a **backup**, a crash that silently
> restores an older generation is a real data-loss shape.

Cycles 36–37 fixed what one process can notice. A new process has no accepted
state at all, so the first reader of a rolled-back bucket reports the older
history as truth — and every consumer (`status`, `verify`, `restore`,
`prune`) believes it.

## The fix

A writer records the accepted state beside the set, outside the manifest
namespace:

```
teleframe-backup/<set>/state/accepted-manifest
  { generation, sequence, identity }        # sealed in sealed mode
```

- **Written by `putManifest()` after the slot is claimed and read back.** The
  record never regresses: a re-publish of an older generation at a higher slot
  leaves the existing record alone. Concurrent writers at the same generation
  keep the higher slot.
- **Read by `getLatestManifest()` before it judges the bucket.** The reader
  adopts the record when it is ahead of what this instance has seen, then
  applies the Cycle 37 rules — so the rollback and rewrite refusals now fire
  in a fresh process.
- **Sealed with the manifest key when a passphrase is configured.** The
  generation counter is part of what sealing the manifest hides; an unsealed
  record would leak exactly that, and the test pins it.
- **An existing but unreadable record throws.** Treating a corrupt record as
  "absent" would silently switch the tripwire off, which is the failure this
  record exists to prevent. A *missing* record means no writer of this version
  has published here yet, and is not an error.
- **Outside `manifests/` on purpose:** `isManifestKey` is a prefix test, so an
  older reader ignores the object and the set stays readable by the previous
  version.

## Red proofs (each pasted, then restored)

### 1. Reader does not adopt the record (adoption call removed)

```text
1) S3DurableTierTest::test_a_fresh_process_refuses_a_manifest_rollback_after_the_writer_recorded_it
Failed asserting that exception of type "RuntimeException" is thrown.
2) S3DurableTierTest::test_a_fresh_process_refuses_an_in_place_rewrite_of_the_accepted_slot
Failed asserting that exception of type "RuntimeException" is thrown.
```

### 2. Record written unsealed in a sealed set

```text
1) S3DurableTierTest::test_the_durable_record_is_sealed_when_the_set_is_sealed
RuntimeException: accepted-manifest record for set set-a is unreadable: it is
neither JSON nor a blob sealed under this set's manifest passphrase, and a
record that cannot be read must not silently disable the rollback tripwire
```

Restored → the sealed test passes (record sealed, rollback still refused from a
fresh process) and the suite is green.

## Gates

| Gate | Result |
| --- | --- |
| `vendor/bin/phpunit tests/Laravel/Store` | `OK (51 tests, 130 assertions)`, 34.4 s |
| `vendor/bin/phpunit tests/Backup` | `OK (235 tests, 1216 assertions)`, 74.3 s |
| `vendor/bin/phpunit tests/Standalone/PlainPhpLoadTest.php` | `OK (35 tests, 115 assertions)` |
| `phpstan --level=5 src/Laravel/Store` | `[OK] No errors` |
| `php bin/standalone-smoke.php` | rc=0 |
| `php bin/scan-credentials.php` | rc=0, 6086 files, 1235/1235 commits |
| `php bin/friction-gate.php --tier=fast` | 10 ran / 0 failed, 28.6 s |

## Limits, stated rather than implied

- **A whole-bucket rollback reverts the record too.** It cannot see that; no
  in-bucket anchor can. What it does see is the realistic accident: a manifest
  object restored by hand, a partially deleted set, an object replaced at its
  slot — from a fresh process.
- **A failed record write fails the backup after the manifest is published.**
  The record is the durability claim, so it is not swallowed; a caller that
  sees the exception should know the manifest object exists. This is a
  behaviour change for stores where the state object cannot be written.
- **Older deployments do not write the record**, so their sets have no durable
  protection until a writer of this version publishes one. They also ignore the
  object, so nothing breaks.
