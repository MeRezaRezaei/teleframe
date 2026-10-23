# Pinning the accepted manifest to its slot, not its generation — Cycle 37 (2026-10-23)

## What Cycle 36 got wrong

Cycle 36 (`7a22a6cd`) closed the in-process rollback hole by remembering the
accepted manifest's `sha256(bytes)` and refusing **any** same-generation read
with different bytes.

That rule is too broad, and this cycle's first new test proved it by turning a
legitimate outcome into an exception. `BackupRunner::nextGeneration()` is
read-then-add and the runner deliberately proceeds unlocked when the set lock
is unavailable, so two concurrent runs both read the same latest generation
and both publish `N+1` — at **different slots**, with different bodies:

```text
1) S3DurableTierTest::test_two_runs_publishing_the_same_generation_at_different_slots_are_both_accepted
RuntimeException: manifest rewrite refused for set set-a: slot 2 at generation 6
was already accepted with different bytes, so the accepted manifest was
replaced in place
```

A generation NUMBER is not unique. Refusing the second run's manifest would
make ordinary concurrency fail, which is worse than the hole it closed.

## The corrected rule

The accepted state is pinned to the **slot** (and the bytes at that slot),
because this class never rewrites a slot — `putIfAbsent` is what claims it.
A read is refused when:

- `generation < acceptedGeneration` — the existing rollback tripwire;
- `generation == acceptedGeneration` **and** `sequence < acceptedSequence` —
  the accepted object is gone and an older post of the same generation won;
- `generation == acceptedGeneration` **and** `sequence == acceptedSequence`
  **and** the bytes differ — the accepted object was replaced in place.

Anything else is accepted: a higher generation, or the same generation at a
higher slot (the legitimate concurrent-run case). Accepting updates the
pinned slot, generation and identity.

## Red proofs (each pasted, then restored)

### 1. Generation-pinned identity (Cycle 36's rule) refuses a legitimate concurrent run

```text
1) S3DurableTierTest::test_two_runs_publishing_the_same_generation_at_different_slots_are_both_accepted
RuntimeException: manifest rewrite refused for set set-a: slot 2 at generation 6
was already accepted with different bytes, so the accepted manifest was
replaced in place
```

### 2. Sequence-regression branch disabled

```text
1) S3DurableTierTest::test_losing_the_accepted_slot_to_an_older_post_of_the_same_generation_is_refused
Failed asserting that exception of type "RuntimeException" is thrown.
```

### 3. Identity branch (from Cycle 36, still valid)

```text
1) S3DurableTierTest::test_a_rewrite_inside_an_accepted_generation_is_refused_in_process
Failed asserting that exception of type "RuntimeException" is thrown.
```

Green after restore: `OK (48 tests, 122 assertions)`.

## Gates

| Gate | Result |
| --- | --- |
| `vendor/bin/phpunit tests/Laravel/Store` | `OK (48 tests, 122 assertions)`, 29.2 s |
| `vendor/bin/phpunit tests/Standalone/PlainPhpLoadTest.php` | `OK (35 tests, 115 assertions)` |
| `phpstan --level=5 src/Laravel/Store` | `[OK] No errors` |
| `php bin/standalone-smoke.php` | rc=0 |
| `php bin/scan-credentials.php` | rc=0, 6085 files, 1233/1233 commits |

## Still open

The durable high-water mark — a fresh process has no pinned slot, so it still
accepts whatever the bucket offers. Unchanged residual at
`.brain/verbatim-goals.md:3750`.
