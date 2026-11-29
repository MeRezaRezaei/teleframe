# A three-way config inconsistency, surfaced by Infection's initial test run

Run 2026-10-17, during `brain-test-proof` step (a).

## How it was found, and a correction

Installing Infection and running it for the first time caused its **initial test
run** to fail. The initial run is not the mutation run — it is Infection
establishing a baseline. Its order is random by default.

That first suggested the failure was order-dependent, and I said so. **That was
wrong, and I am recording the correction because I have made this class of error
repeatedly this session.** It is **not** order-dependent:

| run | result |
|---|---|
| `tests/Config` in **default** order | `Tests: 76, Assertions: 1649, Failures: 2` |
| `DeclaredKeyCoverageTest` alone, seeds 1–4 | FAILURES on every seed |
| working tree **stashed to HEAD~1** (before this session's commits) | `actual size 173 matches expected size 176` — **same failure** |

**Pre-existing, reproducible, and not order-dependent.** It fails in CI's normal
ordering too, which means it is one of the failures behind the red gate — it is
simply one this session never ran, because no gate I executed covered
`tests/Config`.

## The failure

```
MeRezaRezaei\Teleframe\Tests\Config\DeclaredKeyCoverageTest::
  test_the_registry_still_covers_the_whole_declared_surface
Failed asserting that actual size 173 matches expected size 176.
--- Expected
+++ Actual
+   'teleframe.backup.sets.default.premium',
+   'teleframe.backup.sets.default.peer_id',
+   'teleframe.backup.sets.default.peer_type',
```

Three keys are **unclassified** in `ConfigKeyRegistry`, and the test's hardcoded
counts expect 176 declared where 173 exist.

## The actual inconsistency — three artefacts disagree

| artefact | says |
|---|---|
| test hardcoded counts | 176 declared, 166 READ, 5 DEAD, 0 READ_BUT_IGNORED, 5 READ_CONDITIONAL |
| `src/Laravel/config/teleframe.php` | declares `premium` at **line 621**; declares **neither `peer_id` nor `peer_type`** |
| `ConfigKeyRegistry` | classifies **none** of the three |

So, precisely:

1. **`teleframe.backup.sets.default.premium` is REAL.** It is in the config file
   and it is read — by `BackupRunner::premiumFlag()`. Its only fault is that
   nobody classified it in the registry. That is the exact defect this registry
   exists to prevent: a declared key drifting into the dead-config class
   unnoticed.
2. **`peer_id` and `peer_type` do not exist at all.** They are counted by the
   test as declared, but the config file has no such keys.

## What the docblock claims, and why it does not match reality

`DeclaredKeyCoverageTest.php:180-184` documents the intent for all three:

> *"2026-10-16 (backup per-set peer/tier keys): three keys added on the shipped
> `sets.default` row — `peer_type`, `peer_id`, `premium` … The inverse defect: the
> code consumed these and no config file declared them. `premium` was already READ
> by `BackupRunner::premiumFlag()`; `peer_type` and `peer_id` had NO reader at all,
> so declaring them is only correct alongside the vault-factory wiring that now
> supplies them."*

The docblock describes a state that **the config file does not realise**. Only
`premium` was actually added. The vault-factory wiring that the docblock names as
the precondition for declaring `peer_id`/`peer_type` either does not exist or does
not supply them.

## Why this is not a test to "fix"

Both available fixes are wrong until a decision is made, and the decision is not
derivable from a test count:

- **Correct the counts to 174/165** — only correct if `peer_id`/`peer_type` are
  deliberately NOT public config. Then the docblock is lying about an
  intentional surface, and the "inverse defect" it describes is unfixed.
- **Add `peer_id`/`peer_type` to the config and classify all three** — only
  correct if a vault-factory supplies them, because a declared key with **no
  reader** is precisely the dead-config class this registry exists to catch. Adding
  them without a reader would make the gate *stop* catching the thing it was built
  for.

**What is needed is to establish whether the vault-factory wiring named in the
docblock exists.** That is a question about `src/Teleframe/Backup/` and the
`sets.default` construction path, not about a number in a test.

## Reported, not guessed

This lane's scope was mutation measurement. It found this instead, which is the
procedure working — a suite that has never been run under a tool that runs it in
a different order surfaced a red that no gate in this repo currently covers.

`tests/Config` is not in any shard I executed this session, and no local gate
included it. **That is itself the finding: the config-coverage gate is red and
nothing local reports it.**