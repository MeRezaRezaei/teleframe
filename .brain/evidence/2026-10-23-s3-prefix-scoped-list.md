# Prefix-scoped S3 listing — Cycle 35 (2026-10-23)

## The defect, precisely

`.brain/verbatim-goals.md:3657` (Cycle 39 Goal G) measured it:

> `S3GatewayContract::list()` takes no prefix, so `listManifests()` and
> `findMessagesByName()` each walk the **whole bucket**. Measured with 50,000
> cache objects: **`listManifests()` = 55.6 ms per call, every call.**

That is the *shipped* configuration, not a contrived one: the provider binds
the backup tier to the **same** `S3GatewayContract` the hot cache uses, so the
bucket a backup lists is also the bucket thousands of media chunks live in.
Filtering the returned rows in PHP hides the cost; it cannot refund the
request. Every history read, every verify and every prune paid it, and the
longer listing widened the manifest-claim race window fixed in Cycle 34.

## The fix

`list(?string $prefix = null)` on `S3GatewayContract`, scoped **at the store**:

- `AwsSdkS3Gateway` puts `Prefix` into the `ListObjectsV2` input; a null/empty
  prefix sends none (an explicit whole-bucket walk, not `Prefix=""` by
  accident).
- Every implementation returns only keys starting with the prefix — the
  in-memory doubles (`FakeS3Gateway`, `InterleavingS3Gateway`,
  `SmokeS3Gateway`) filter with `str_starts_with`. Semantics are identical to
  S3's; only the cost differs, and that difference is what the new test
  asserts.

Call sites that know their namespace now push it down:

| Call site | Prefix |
| --- | --- |
| `S3DurableVault::listManifests()` (`:339`) | `teleframe-backup/<set>/chunks/` |
| `S3DurableVault::findMessagesByName()` (`:424`) | `teleframe-backup/<set>/` |
| `S3DurableVault::readManifests()` (`:474`) | `teleframe-backup/<set>/manifests/` |
| `S3DurableVault::nextManifestSequence()` (`:671`) | `teleframe-backup/<set>/manifests/` |
| `MinioHotCache::forget()` (`:87`) | `<bucket>/<objectSha>/` |

Left unscoped **on purpose**, because the question spans the bucket and a
prefix would be a wrong answer rather than a faster one:

- `MinioHotCache::evict()` — eviction selects the coldest entries across every
  bucket in the cache.
- `MinioHotCache::stats()` — totals are defined over the whole cache.

## Red proofs (each pasted, then restored)

All three mutations were applied together, the suites run, then restored and
re-run green.

### 1. Vault call sites reverted to an unscoped walk

```text
1) S3DurableTierTest::test_vault_listings_push_their_namespace_down_to_the_store
the history walk asks the store for this set only — present-set and manifest index alike
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
 Array &0 [
-    0 => 'teleframe-backup/set-a/chunks/',
-    1 => 'teleframe-backup/set-a/manifests/',
+    0 => null,
+    1 => null,
 ]
```

### 2. `MinioHotCache::forget()` reverted

```text
1) MinioHotCacheTest::test_forget_walks_only_the_object_prefix_at_the_store
the eviction walk is scoped at the store, so its cost tracks this object, not the bucket
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
 Array &0 [
-    0 => 'b/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa/',
+    0 => null,
 ]
```

### 3. AWS `Prefix` assignment removed

```text
2) AwsSdkS3GatewayTest::test_list_sends_the_prefix_down_to_the_store
Failed asserting that null is identical to 'set-a/chunks/'.
```

Green after restore: `OK (44 tests, 112 assertions)`.

## Gates

| Gate | Result |
| --- | --- |
| `vendor/bin/phpunit tests/Laravel/Store` | `OK (44 tests, 112 assertions)`, 29.6 s |
| `vendor/bin/phpunit tests/Standalone/PlainPhpLoadTest.php` | `OK (35 tests, 115 assertions)` |
| `phpstan --level=5 src/Laravel/Store` | `[OK] No errors` |
| `php bin/standalone-smoke.php` | rc=0 |
| `php bin/scan-credentials.php` | rc=0, 6083 files, 1229/1229 commits |

## Not done deliberately

- **No live MinIO re-measurement.** The 55.6 ms figure is the Cycle 39
  measurement this change is anchored to; what is verified here is the
  request shape (the `Prefix` parameter reaches the command), not a fresh
  timing. A timing claim would need a populated live bucket, which this host
  does not have.
- **`listManifests()` still makes two scoped calls** (chunks, then manifests)
  because they are two different namespaces. That is 2 small requests instead
  of 1 bucket-wide one; collapsing them would need a single namespace layout,
  a storage-format change with no correctness gain.
