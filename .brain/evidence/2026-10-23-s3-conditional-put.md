# The S3 seam's conditional put — Cycle 34 (2026-10-23)

## The defect, precisely

`S3GatewayContract` was `get` / `put` / `delete` / `list`. There was no write
that could CLAIM a name, so `S3DurableVault::putManifest()` claimed a manifest
slot with **get → put → get-back**.

The read-back was itself a repair (Cycle 39 Goal E) and it stops one run whose
bytes are replaced *before* it reads back. It cannot stop this sequence, which
needs no unusual timing at all:

```
1.  A lists the bucket, chooses slot N, and finds N free.
2.  B listed before A wrote, so B also chooses slot N — legitimately.
3.  B puts its manifest at N and reads N back: B sees B, returns success.
    B's generation is now real; B's caller has been told the backup exists.
4.  A puts at N. Unconditional. B's bytes are replaced.
5.  A reads N back: A sees A, returns success.
```

Both runs report success. B's whole generation is gone. Nothing in the old
method could have observed step 4, because the only check that could have
refused it was the read-back at step 5, which runs after the damage.

## The fix

`putIfAbsent(string $key, string $bytes): bool` on `S3GatewayContract`:

- **true** only when this call created the object;
- **false** only when a live object already occupied the key;
- **throw** when the store is unreachable. A silent `false` here would read to
  every caller as "someone else owns it", so a down store must not masquerade
  as an occupied one.

`AwsSdkS3Gateway` sends `PutObject` with `IfNoneMatch: '*'` and maps
`412 PreconditionFailed` to `false`; everything else propagates.
`S3DurableVault::putManifest()` step 2 is now the conditional claim, and the
read-back stays as a post-condition for writers outside this class (an older
version, a hand-run `aws s3 cp`, a store that ignores the header).

The interface now carries `@phpstan-impure` on every method, with the reason
written in the interface docblock: this is a remote store, so two identical
calls may legitimately disagree. PHPStan had remembered step 1's `get()` miss
and used it to declare the comparison at step 3 impossible — the annotation is
load-bearing, not decoration.

## Red → green, measured

The red proof is a new interleaving hook, `onManifestWrite()`, which lands the
rival BETWEEN the "is it free?" check and the write. That is the window a
read-back structurally cannot see.

```
--- step 2 reverted to an unconditional put
1) S3DurableTierTest::test_a_manifest_claim_cannot_destroy_a_rival_that_already_succeeded
the taken slot is yielded, not overwritten — we publish one slot on
Failed asserting that two strings are identical.
-'2'
+'1'
Tests: 1, Assertions: 1, Failures: 1.

--- step 2 restored to putIfAbsent
OK (1 test, 4 assertions)
```

The AWS driver's two halves were red-proved separately:

```
--- both 412 branches disabled
ERROR  AwsException: Precondition failed
       test_put_if_absent_maps_precondition_failed_to_false

--- every failure swallowed into false
FAILED "Failed asserting that exception of type AwsException is thrown."
       test_put_if_absent_propagates_a_failure_that_is_not_a_taken_slot
```

(The 412 mapping has two independent signals — HTTP status and
`getAwsErrorCode()` — so disabling only one branch leaves the test green. The
red proof disables both; that is recorded here because "I disabled the guard and
it stayed green" is exactly the false negative a one-branch probe produces.)

## Gates on the committed tree

| gate | command | result |
| --- | --- | --- |
| store + standalone unit | `vendor/bin/phpunit tests/Laravel/Store tests/Standalone/PlainPhpLoadTest.php` | `OK (74 tests, 216 assertions)`, 29.1 s |
| static analysis | `vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel/Store` | `[OK] No errors` |
| smoke | `php bin/standalone-smoke.php` | rc=0 |
| credentials | `php bin/scan-credentials.php` | rc=0, clean, 6082 files, history 1227/1227 commits complete |
| friction (fast) | `php bin/friction-gate.php --tier=fast` | 10 ran, 0 failed, 23.0 s |

`bin/standalone-smoke.php` failed to LOAD when the interface gained the method
(`SmokeS3Gateway contains 1 abstract method`) — that is the interface change
being loud, which is the behaviour we want from a contract. Its double was
updated in the same commit.

## Not done, deliberately

- No live MinIO run. The AWS path is exercised through the SDK's own
  `MockHandler` (real command plumbing, zero network), and the 412 mapping is
  asserted against a real `AwsException` carrying a 412 response. A live
  bucket would add nothing to the claim this commit makes.
- `Pruner` / `listManifests` were not changed: they read slots, they do not
  claim them.
