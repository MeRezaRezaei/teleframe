# MIRROR — `getTable()` on a class that is not a model

**Date:** 2026-10-16
**Closes:** the pre-existing error in `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php`
that had been reported-but-unowned since the fan-in.

## The failure, as it stood

```
1) ...MirrorAndBackfillAvoidTheUpdateKeyspaceTest::test_two_mirror_facts_keep_their_own_rows
Error: Call to undefined method MeRezaRezaei\Teleframe\Mirror\Models\UnmappedEntityPeer::getTable()
  src/Laravel/MirrorIngesterFactory.php:626
Tests: 10, Assertions: 41, Errors: 1.
```

## Root cause

`MirrorIngesterFactory::modelClassFor()` enumerates `Mirror/Models/*.php` and filtered candidates with
`class_exists()`. That guard is **false for a trait** — which is why the concerns in that directory were
correctly skipped — but it is **true for an ordinary class**. `UnmappedEntityPeer` is
`final class … extends RuntimeException`: the exception the peer-resolution traits throw, parked in the
Models directory on purpose. It passed the guard, was constructed with `new $class`, and then
`$model->getTable()` fatalled on it.

The assumption *"every class in Models/ is table-backed"* was the defect. **The model must not gain a
table** — adding one would paper over the miscategorisation and create a real table for an exception
class. The fix belongs at the call site:

```php
if (! is_subclass_of($class, Model::class)) {
    continue;
}
```

## Authorship, stated honestly because it is confusing

The first dispatch (`418ca8ed`) was killed by an upstream `child_rejected` — but it had **already
written the guard** before dying. The re-dispatch (`5b610c30`) found the work done, correctly reported
*"nothing was authored by me"*, and did the part that actually mattered: established the root cause
from the classes, and **reproduced the red at HEAD** (byte-identical, same `:626`) to prove the
committed state still has the defect and the fix is real rather than coincidental.

## The sweep — one instance, no second

A reflection probe over all 232 files in the directory found **228 concrete models, 3 traits (already
skipped by `class_exists`), 1 non-model (`UnmappedEntityPeer`), 0 abstract**. So
`is_subclass_of(…, Model::class)` drops **0** real models, and no `isAbstract()` branch was added —
nothing could have exercised one. The three sibling enumerators of that directory are already guarded.

Every other `glob`/`ReflectionClass` site in `src/` enumerates `.tl`/`.tdl` files, unlinks scratch
files, or reflects on one named class.

## Verified by the orchestrator, not taken on the lane's word

| check | result |
|---|---|
| `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php` | `OK (10 tests, 43 assertions)` |
| `phpstan --level=5 src/Laravel` | `[OK] No errors`, exit 0 |

The assertion count moved 41 → 43: the file carries uncommitted assertions from other in-flight work
in this tree, so the quoted baseline of 41 was already stale.

## A second unowned red this surfaced

The sweep found `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php` **red**
(`Tests: 2, Assertions: 13, Failures: 1`, ~267 unconstrained `Schema/Generated/Models\TlUser::*`
relations). Proven unrelated — it fails identically with the factory reverted and never loads it.

**This is the second time today that fixing one thing surfaced an unrelated pre-existing red nobody
owned.** Dispatched separately as `d6c9aa9e`. It is the strongest argument yet for the friction gate:
these accumulate precisely because nobody is looking.