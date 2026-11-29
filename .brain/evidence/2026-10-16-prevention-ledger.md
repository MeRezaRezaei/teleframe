# PREVENTION DETECTION — the ledger, and why it exists as a ledger

**Date:** 2026-10-16
**Operator's words:** *"I expect a week of work on frictions and prevention detection tests."*

The second half is the durable half. A friction fixed once is worth its fix. A friction **class**
given a check that fires *before* the defect ships is worth the rest of the week.

## The classes, and whether one exists yet

| # | friction class | how it bit | prevention check | proven red? |
|---|---|---|---|---|
| 1 | A config key read under a prefix nothing declares | 3× — F12 peer keys; F13 trigger declaration; **me, today**, adding 61 lines under `teleframe.backup.*` | `tests/Laravel/Support/ConfigKeyDeclarationGateTest.php` | **yes, twice, independently** |
| 2 | A directory enumerator whose guard looks sufficient but is not (`class_exists` is false for a trait, true for an ordinary class) | fatal `getTable()` on an exception class parked in `Models/`, taking every mirror write | `tests/Mirror/DirectoryEnumeratorGuardsDiscriminateTest.php` | **yes, independently** |
| 3 | A declare-time invariant that does not reach its non-declare callers | `AppDefinition::define()` refused a space in an app name; `TemporalWorker` took raw pairs and accepted it | `tests/App/WorkerPairRepresentabilityTest.php` | yes (refusal-at-construction) |
| 4 | A gate whose single bound conflates legitimate and defective populations | 267 unconstrained relations counted as one class; the real class was 22 of them | `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php` | **yes — all three bounds** |
| 5 | A gate that reports a defect because it read the wrong subject | claim-drift at 16 candidates, ≥13 false | `bin/check-claim-drift.php` scope resolution | **yes — 4/4 planted false, 5/5 true silent** |
| 6 | A gate that cries wolf about a correctly-wired check | `shard-partition` reported ORPHANED; it was wired one hop through `run-phpunit-shard.php` | `bin/friction-gate.php` transitive coverage resolution | **yes — false orphan gone, real orphan still caught** |

## The two new checks, verified by me rather than by report

**#1 — dead config prefix.** 190 value reads across 126 distinct keys, against 266 declared keys from
5 `mergeConfigFrom()` prefixes. Three reads are tolerated, each with a stated reason (two are `??`
aliases whose primary key IS declared; one is a deliberate undeclared escape hatch).

I planted **my own** defect rather than reusing the lane's, because the trap I fell into today is the
one worth proving:

```
src/Laravel/Console/BackupCommand.php:785  teleframe.store.backup.max_age_hours  (read via get())
    nearest declared key: teleframe.backup.max_age_hours   ← this is where it actually lives
```

`teleframe.store.…` resolves **only** because `StoreBackupServiceProvider.php:100` merges
`store-backup.php` there. `teleframe.php` is a *different file* with a top-level `backup` key. The
gate's message says so explicitly, because the file name does not tell you. Restored, green.

**#2 — directory enumerators.** There are exactly **2** class-building enumerators in `src/`, both now
guarded, **0 unguarded**: `MirrorIngesterFactory.php:621` and `SchemaRegenerator.php:432,439`. The
other 10 directory-source sites never build a class name, so a weak *class* guard cannot defeat them.

I weakened the guard myself and watched it fail:

```
MirrorIngesterFactory.php:621: guard exists is EXISTENCE-ONLY over a directory holding 1 concrete
class(es) the consumer cannot use — MeRezaRezaei\Teleframe\Mirror\Models\UnmappedEntityPeer.
Tests: 3, Assertions: 8, Failures: 1.
```

Restored byte-identical, `OK (3 tests, 509 assertions)`.

## What "proven red" means here, and why I insist on it

Every row above was made to fail against a **planted defect** and observed red, then restored and
observed green. A check nobody saw fail is not a check — it is an assumption. The converse matters
just as much: every row above is **green on a clean tree**, because a gate that cries wolf gets
switched off, and a switched-off gate is worse than no gate because it converts a missing check into
a trusted one.

## What is still uncovered

- No automated check prevents a **documentation claim** from being false in the *first* place —
  `check-claim-drift` reports candidates but exits 0 by design, and its coverage of class-shaped and
  command-shaped claims is still conservative.
- The **operator-gated** frictions (live Telegram account walk, funded Passport allowlist, real
  Temporal workflow) cannot be prevented by a test that never runs against a live resource; they stay
  gated.
- Nothing here is committed. That needs the operator's explicit authorization and is the only thing
  they can decide.