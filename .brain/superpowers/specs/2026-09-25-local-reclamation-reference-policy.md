# Local reclamation after the hash row is durable — Cycle 16 W2 (gap analysis + seam ruling)

**Verbatim this answers** (`docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:52-60`):

> "one kind of backup is the kind that we do pure since we want to use the hash
> that telegram gives us as media hash somewhere else like a private channel
> that we store our backups of pictures and for posting them in our public
> channel we just pass the hash telegram gives **this kind is very important it
> helps keeping storage of laravel free** and also using the content as needed
> this helps archiving data very easy too **since we delete something in main
> laravel storage but its hash in telegram is still in database and the file is
> in the channel we can store big data and keep our hot data and cold data
> intact.**"

## What W1 already delivered, and what it did not

Cycle 14 built the ADDRESSING half. `MediaReference` +
`StoreService::publishByReference()` make a document already in Telegram
re-publishable by `(doc_id, access_hash, file_reference)` alone — pinned by
`uploadPartCalls === 0` in `tests/Store/TelegramStoreChannelReferenceTest.php`
and `tests/Store/StoreServiceReferenceTest.php`.

The word that was left unbuilt is **"we delete something in main laravel
storage"**. W1's own docblock says so: local reclamation is "possible later".
Until it is not later, the local disk keeps growing, which is the opposite of
"it helps keeping storage of laravel free".

## The gap, measured

| Fact | Where |
|---|---|
| `publishByReference()` stops at delegating to the channel | `src/Teleframe/Store/StoreService.php:358` |
| Every `@unlink` in the store is a **temp spool** cleanup, never a user file | `StoreService.php:173,533,552,570`; `Backup/DumpWorkspace.php:124` |
| No policy object, no reclaim method, no test existed | `rg "ReferencePolicy\|drop-local\|retain-local\|reclaimLocal" src/ tests/` → 0 hits |
| The gate that must precede any delete already exists and is durable | `StoreIndexContract::findMedia()` `src/Teleframe/Store/Index/StoreIndexContract.php:56`, written by `EloquentStoreIndex::upsertMedia()` `:113-119` |
| The facade exposed nothing that frees a local file | `src/Laravel/Facades/TStore.php` (12 methods, no reclaim) |

## The ruling

**1. Ordering is the feature, so the code enforces it, not the caller.**
`reclaimLocal()` resolves and validates the index row *before* the deleter is
reachable. "Delete then index" is silent data loss: until the row exists, the
local file is the ONLY copy of those bytes. This is why the row check is inside
the method rather than in the CLI/facade that calls it.

**2. Default is inert.** `ReferencePolicy::retainLocal()` is the default, and
the retain branch returns before it even looks at the index. Shipping this
method changes nothing for an operator who has not configured a policy — the
property that makes it safe to merge.

**3. `src/Teleframe/` never reaches a disk.** `bin/standalone-smoke.php` forbids
`Illuminate` under `src/Teleframe/`, so the deleter is an **injected
callable** (`(string $disk, string $path): bool`). A policy that could reach a
disk by itself is a policy nobody can dry-run, and a filesystem that cannot be
substituted is a filesystem that cannot be tested. Laravel wiring belongs in
`src/Laravel/Store/`, as it does for every other store adapter.

**4. Refusals are loud and typed, never silent.** Three states, and the
distinction is the point an operator needs when a disk keeps filling:

- `retained` — the policy chose not to act. A decision, not a failure.
- `reclaimed` — the row was proven durable and the bytes are gone.
- `refused` — the caller asked for something unsafe. **Nothing was touched**,
  and `reason` is a stable machine token.

A `bool` return cannot distinguish "kept on purpose" from "refused", and a
caller that treats the second as the first is how disk quietly fills up. Hence
`ReclaimOutcome`, and hence `freedBytes()` being true only for a real deletion
— a dry run decides *without* deleting and must never report that it freed
anything.

**5. A row that cannot address a document is not a durable row.** A
non-empty `file_reference` plus a positive `doc_id` is exactly what
`publishByReference()` needs to re-publish with zero uploads. Anything less and
the hash does not stand in for the bytes, so both are refusals rather than
"probably fine".

**6. Deleting is idempotent, not fatal.** The deleter returning `false` (path
already gone) reports `refused`/`already-gone`; it is not an error, because
re-running a reclaim over a partially-reclaimed store is normal.

**7. An unwritable or absent index fails loud.** The one thing this class must
never do is degrade to "delete anyway" — that inverts the whole safety argument.

## The load-bearing test

`test_republish_still_works_after_the_local_file_is_freed` — reclaim first, then
`publishByReference()`, asserting `uploadPartCalls === 0`. This is the only test
that proves the feature is not destructive. If reclaim ever succeeds and
republish then needs local bytes, W2 has turned "keep our hot data and cold data
intact" into data loss, and this test is what catches it.

## Shipped

- `src/Teleframe/Store/ReferencePolicy.php` — `retain-local` (default) /
  `drop-local-after-index`; unknown modes throw.
- `src/Teleframe/Store/ReclaimOutcome.php` — `retained` / `reclaimed` /
  `refused` + stable reason tokens + `freedBytes()`.
- `StoreService::reclaimLocal()` — ordering enforced, dry-run, injected deleter.
- `TStore` facade docblock entry.
- `bin/standalone-smoke.php` check + `tests/Standalone/PlainPhpLoadTest.php`
  lockstep (both prove plain-PHP constructibility).
- `tests/Store/ReferencePolicyTest.php` (9 tests) and
  `tests/Store/StoreServiceReclaimTest.php` (12 tests, incl. republish-after-reclaim).

Zero-regex holds in all new files.
