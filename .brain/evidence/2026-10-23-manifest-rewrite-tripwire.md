# The manifest tripwire's second half — Cycle 36 (2026-10-23)

> **CORRECTED BY CYCLE 37 — read this first.** The rule described below refused
> *any* same-generation read with different bytes. That is too broad: two
> unlocked concurrent runs legitimately publish generation `N+1` at different
> slots, and the rule made the second one throw. The shipped rule pins the
> accepted identity to the SLOT (plus a sequence-regression check), not to the
> generation. See `.brain/evidence/2026-10-23-manifest-slot-pinned-identity.md`
> and the Cycle 37 entry in `.brain/verbatim-goals.md`. The red proofs and gates below remain
> accurate for the code as it stood at `7a22a6cd`; the *scope* of the refusal
> is what changed.

## The defect, precisely

`.brain/verbatim-goals.md:3750` (Cycle 39 Goal H):

> **The generation high-water mark is not durable** and the tripwire does not
> fire in-process on an equal-generation rollback. […] `getLatestManifest:207`
> compares `bestGeneration < $this->highestGeneration`, and when the reverted
> newest manifest still leaves an older generation as the maximum the values
> are *equal*, not less, so no throw.

`N < N` is false. A rewrite that keeps the generation number and swaps the
body therefore reads to this instance as the state it already accepted, and
the reverted history is handed to the caller with no complaint. That is the
same data-loss shape as a cross-process rollback, one level narrower: the
tripwire exists, fires on a drop, and is structurally blind to an in-place
rewrite.

## The fix (in-process half)

`getLatestManifest()` now remembers the **identity** of the bytes it accepted,
not just the generation number:

- `readManifests()` carries each entry's `bytes` (the exact object body read,
  sealed or plain) alongside `data`/`generation`/`sequence`. Comparing decoded
  arrays would let a re-serialised payload pass for the accepted one.
- `acceptedManifestIdentity` = `sha256(bytes)` for `highestGeneration`.
- A read that finds the **same** generation with a **different** identity
  throws `manifest rewrite refused for set …` instead of silently returning
  it. Lower-than-accepted still throws the existing rollback message. Higher
  is accepted and replaces the identity.

The durable half — a high-water mark that survives a process restart, because
the accepted state lives only in this instance's memory and the bucket is
exactly what a rollback reverts — is **not** addressed here and remains the
recorded residual at `.brain/verbatim-goals.md:3750`.

## Red proof (pasted, then restored)

Mutation: replace the equal-generation branch with `if (false)`.

```text
1) S3DurableTierTest::test_a_rewrite_inside_an_accepted_generation_is_refused_in_process
Failed asserting that exception of type "RuntimeException" is thrown.
```

Restored → the same test passes, and the companion guard
(`test_reading_the_same_newest_manifest_twice_is_not_a_rewrite`) stays green
in both directions — an identity check that fired on a stable bucket would
break every polling caller.

## Gates

| Gate | Result |
| --- | --- |
| `vendor/bin/phpunit tests/Laravel/Store` | `OK (46 tests, 117 assertions)`, 29.1 s |
| `vendor/bin/phpunit tests/Standalone/PlainPhpLoadTest.php` | `OK (35 tests, 115 assertions)` |
| `phpstan --level=5 src/Laravel/Store` | `[OK] No errors` |
| `php bin/standalone-smoke.php` | rc=0 |
| `php bin/scan-credentials.php` | rc=0, 6084 files, 1231/1231 commits |

## Deliberate limits

- **One instance only.** A fresh process has no accepted identity, so it
  accepts whatever the bucket currently offers — that is the durable-HWM
  residual, unchanged and named.
- **No history rewrite detection across generations beyond the accepted one.**
  The check spans the newest manifest this instance accepted; older generations
  are not pinned. Pinning all of them would need durable per-generation state,
  the same design question as the HWM.
