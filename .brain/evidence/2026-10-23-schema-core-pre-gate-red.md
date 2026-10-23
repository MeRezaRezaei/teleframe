# schema-core pre-gate check — two RED tests found and repaired on HEAD 97259399 (2026-10-23)

The mutation gate refuses to measure a red suite, and the first schema-core
launch after `97259399` proved why that refusal is worth the cost. Its initial
PHPUnit run failed before a single mutant was measured:

```
1) ...\Tests\Schema\HorizontalEntityRelationsKillsTest::test_scalar_forward_flags
Failed asserting that false is true.
tests/Schema/HorizontalEntityRelationsKillsTest.php:403
Tests: 102, Assertions: 8758, Failures: 1.
```

A direct run of the same file showed two failures, not one (the gate's run is
random-ordered and stopped reporting the second after the first failed test):

```
1) ...HorizontalEntityRelationsKillsTest::test_scalar_forward_flags   :403
2) ...HorizontalEntityRelationsKillsTest::test_scalar_reverse_flags   :419
Tests: 43, Assertions: 730, Failures: 2.
```

A second red surfaced only when the WHOLE slice config was run:

```
1) ...RegenerationGoldenTest::test_regeneration_is_deterministic_and_matches_committed_pin
committed manifest pin drifted
--- Expected (COMMITTED_MANIFEST_SHA256)
-'ca3ba350b41cba37ed451182d839bd9fd718df1fb36e72634d9dc40d51d98f1e'
+++ Actual (sha256 of src/Schema/Generated/schema-manifest.json)
+'8dd9de98508d20148b13cdec0b88d21016ce000a168296efea223f4b17c84786'
tests/Schema/RegenerationGoldenTest.php:310
```

Both are real, both are deterministic, and both were introduced by `4609d9a7`
(the relation-constraint commit) whose CI never ran because the mirror is dark.

## Red 1 — the scalar-relation kill tests outlived their shape

`HorizontalEntityRelations::emitScalarEntity()` is reached only through
`catalogEntityColumns()`. On the shipped artifacts at HEAD that method is
**empty**. Measured with a probe that replays every gate in the method:

```
{"nocol":0,"unenf":5,"nodclare":0,"notint":0,"constrained":2}
  constrained tf_channel_participants.channel_id
  constrained tf_channel_updates.channel_id
```

`4609d9a7` regenerated `mirror-shape.json` and the reflected shape now reports
those two columns as declared foreign keys, so the "not already constrained"
gate rejects both. `relationsFor()` therefore emits **no non-peer
`BelongsTo`/`HasMany` at all** (probe: `belongsTo=87`, all `usesPeerTrait=true`;
`hasMany=242`, every one peer-scoped or tenant-root `account_id`). The two tests
asserted "at least one such relation exists in the shipped shape" — a premise
the shape legitimately lost. They went red saying nothing about the code under
test.

Repair: both tests now build a synthetic shape + catalog (`scalarFixture()`)
containing one unconstrained `user_id`, which is exactly the mechanism
`emitScalarEntity()` owns, and assert the generated bodies by name. The
production shape is not pretended to still carry the edge.

Red-proof (hand mutations of `emitScalarEntity`, `--filter test_scalar_`,
source restored and verified byte-identical afterwards):

| mutation | result |
| --- | --- |
| forward `usesPeerTrait` false→true | **KILLED** |
| forward `nullable` false→true | **KILLED** |
| reverse `usesPeerTrait` false→true | **KILLED** |
| reverse `nullable` false→true | **KILLED** |

## Red 2 — the manifest pin lagged a deliberate regeneration

`4609d9a7` regenerated `src/Schema/Generated/schema-manifest.json`:

```
         "models": 257,
-        "model_relations": 650,
+        "model_relations": 666,
...
-    "hash": "15877a54987d13560b8f5c2343fa3dcf9c4e5de93adbd3788ff6fdedd236e8e2",
+    "hash": "5b8d6ae8da875cc719893add6630060ae1c910a80511a8fc87cfe336050b12cd",
```

but left `RegenerationGoldenTest::COMMITTED_MANIFEST_SHA256` at
`ca3ba350…`, the sha256 of the **pre-regeneration** manifest (verified:
`git show 72173142:src/Schema/Generated/schema-manifest.json | sha256sum` →
`ca3ba350…`; `git show 4609d9a7:…` and `HEAD:…` both → `8dd9de98…`).

The test's own earlier assertions passed first — two runs are identical and a
fresh `bin/regenerate` reproduces the committed manifest — so the re-pin below
records a measurement of a deterministic generator, not a number moved to hide
drift (the distinction its docblock warns about). Re-pinned to
`8dd9de98508d20148b13cdec0b88d21016ce000a168296efea223f4b17c84786`, with the
`4609d9a7` relation delta named inline.

## After both repairs — the slice is green before measurement

```
$ .vendor/bin/phpunit -c infection/schema-core/phpunit.xml
Time: 01:15.307, Memory: 137.00 MB
OK (664 tests, 26150 assertions)
```

Nothing in `src/Schema/Generator/*` or `src/Schema/Mirror/*` changed in either
repair, so the mutation population is unchanged.
