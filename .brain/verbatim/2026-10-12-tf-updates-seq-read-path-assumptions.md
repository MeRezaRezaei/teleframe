READ-ONLY INVESTIGATION. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package, branch main). Do NOT modify, create, or delete ANY file. Do NOT run git add/commit/stash/checkout/restore. Bound every command with `timeout -k 5 <secs> <cmd>` (use 15-60s).

CONTEXT: Table `tf_updates` has PRIMARY KEY (account_id, seq, position), `seq` integer, `position` smallInteger. It is written by `src/Teleframe/Ingest/UpdateIngestor.php::writeUpdate()`. `seq` currently holds the delivering container's seq, and is 0 for "seq-less" updates.

QUESTION: What does the READ path assume about `seq` — specifically about its ORDERING and its MAGNITUDE?

Find and report with file:line citations and verbatim quotes:

1. Every read of the `tf_updates` table or the `TfUpdate` model (`MeRezaRezaei\Teleframe\Mirror\Models\TfUpdate`, plus any generated `TfUpdates*` models). Search all of src/, tests/, docs/.

2. For each read: does it `orderBy('seq')`, `orderByDesc('seq')`, `max('seq')`, compare `seq` for high-water-mark purposes, filter `where('seq', ...)` with a literal, or filter `where('seq', '>', ...)` / `>=`? Quote the ordering clauses.

3. CRITICAL: find any code that treats a stored `seq` as a "high water mark" — e.g. reading the last/max seq for an account and then filtering `where('seq','>',$max)` to fetch only newer updates, or reconstructing a resume/ack pointer from it. Quote it. This is the thing a badly-chosen seq would silently break.

4. Any place that ASSUMES seq is non-negative or that seq 0 has a special meaning (a sentinel), or that compares a seq against a Telegram `pts`/`qts`/`seq` value.

5. Search `src/Teleframe/Handler/`, `src/Teleframe/Bus/`, `src/Teleframe/Repositories/`, `src/Teleframe/Realtime/`, `src/Laravel/` for anything that surfaces or orders updates to consumers (API responses, feeds, dashboards).

6. Report the max observed magnitude: is `seq` a small per-delivery counter or potentially large? Check tests/ fixtures for realistic seq values and any documented Telegram semantics.

Report ONLY findings with citations. Be concise and factual; quote the decisive lines verbatim. Do not propose a fix.

I'll investigate the read path for `seq` in `tf_updates`.

Now let me search for the ordering and filtering patterns across the whole repo.

Investigation complete. Findings below.

## 1. Every read of `tf_updates` / `TfUpdate`

**Production reads (src/) — all are key-equality lookups, never ordered:**

| Site | Clause |
|---|---|
| `src/Teleframe/Ingest/UpdateIngestor.php:842` | `TfUpdate::forAccount($accountId)->where('seq', $seq)->where('position', $position)->first()` — re-read-back after write |
| `src/Teleframe/Ingest/UpdateIngestor.php:1145-1149` | `->where('account_id', $key['account_id'])->where('seq', $key['seq'])->where('position', $key['position'])->delete()` (child purge) |
| `src/Teleframe/Ingest/UpdateIngestor.php:830` | `DB::table('tf_updates')->updateOrInsert($key, $row)` (write) |
| `src/Teleframe/Mirror/Models/TfUpdate.php:132-138` | `child()` → `->where('account_id', …)->where('seq', (int) $this->seq)->where('position', (int) $this->position)` — every child relation |
| `src/Teleframe/Mirror/Models/TfUpdateRouting.php:58,67,75` | same three-column equality for `date()`, `seqStart()`, `ack()` |
| `src/Teleframe/Handler/UpdateDispatcher.php:544-559` | reads `childKey()` from the in-memory model, not the DB |

**The single `orderBy('seq')` in the whole repo** is a data migration, not a read:

`src/Laravel/Migrations/2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:299`
```php
->orderBy('account_id')
->orderBy('seq')
->orderBy('position')
->chunk(self::CHUNK, function ($rows) use ($child, $column): void {
```
That is chunk stability, not semantic ordering.

## 2. Ordering / magnitude filters

**There are none.** Repo-wide search for `orderBy('seq')`, `orderByDesc('seq')`, `max('seq')`, `latest('seq')`, `where('seq','>')`, `where('seq','>=')`, `whereIn('seq',…)` yields exactly one hit — the migration above.

Tests read `tf_updates` with equality filters only, e.g. `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:175`, `tests/Schema/AnUpdateIsReadableBackThroughItsRelationsTest.php:353`. Two tests order by `position`, never `seq`: `tests/Ingest/RpcResultsPlaceNoFakeUpdateRowTest.php:163-165` and `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:695-698`.

## 3. High-water-mark usage — none exists

No code reads max/last `seq` from `tf_updates` and re-filters. The resume/ack machinery is **entirely separate** and lives in Redis, keyed on `pts`, not on the stored `seq`:

`src/Teleframe/Ingest/PtsWatermark.php:29-43`
```php
public function get(int $accountId): ?array
{
    $raw = $this->redis->hgetall(self::stateKey($accountId));
    if ($raw === [] || !isset($raw['pts'])) {
        return null;
    }
    return [
        'pts'  => (int) $raw['pts'],
        'date' => (int) ($raw['date'] ?? 0),
        'qts'  => (int) ($raw['qts'] ?? 0),
        'seq'  => (int) ($raw['seq'] ?? 0),
    ];
}
```
Note the liveness test is `!isset($raw['pts'])` — the watermark keys off `pts`. `src/Teleframe/Ingest/PtsWatermark.php:62-73` is the only monotonicity rule in the area, and it is on **channel pts**, not seq:
```php
if ($current !== null && (int) $current >= $pts) {
    return; // already ahead
}
```

`src/Laravel/Services/UpdatePollerService.php:321` initializes the poller cursor with seq pinned to 0 regardless of what the container carries:
```php
$this->sequenceState = ['pts' => $pts, 'date' => $date, 'qts' => $qts, 'seq' => 0];
```
and `:386` / `:691` adopt `(int) ($state['seq'] ?? 0)` from `updates.getState` — a **server** seq, never the stored `tf_updates.seq`.

## 4. Non-negative / zero-sentinel assumptions

Zero is a real semantic marker, and it is explicitly load-bearing as "no identity":

`src/Teleframe/Handler/UpdateDispatcher.php:544-559`
```php
if (method_exists($model, 'childKey')) {
    $parts = $model->childKey();
    $discriminating = false;
    foreach ($parts as $column => $value) {
        // The account scope is not a discriminator: it is already a
        // component of the enclosing key, and it is never zero for a
        // real row.
        if ((string) $column === 'account_id') {
            continue;
        }
        if ((int) $value !== 0) {
            $discriminating = true;
        }
    }
    return $discriminating ? implode('-', array_map('strval', $parts)) : null;
}
```
A `(account_id, 0, 0)` key returns `null` — deliberately **undeduplicated** and forwarded. The docblock at `:446-457` states the consequence verbatim:

> "the standalone (non-container) write path calls `UpdateIngestor::writeUpdate($payload, $accountId, $ctor)` with the default `$seq = 0, $position = 0` … so EVERY standalone update of a given (account, constructor) is stored at the SAME key `(account_id, 0, 0)`. Verified by execution: two distinct `updateUserStatus` events both yield `7-0-0`."

Same sentinel at `src/Teleframe/Handler/UpdateDispatcher.php:48`: "the shared standalone slot every seq-less update of that constructor overwrites".

No non-negative constraint: the column is plain `$table->integer('seq')` (`src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php:42`) — signed, no unsigned, no CHECK.

The difference-family `seq` is explicitly a **different** quantity and is deliberately not used as a delivery seq — `src/Teleframe/Ingest/UpdateIngestor.php:1041-1046`:
> "The container's delivering seq (payload.seq — `updates` / `updatesCombined`; the difference family carries none at top level, and its `state.seq` is the window marker rather than a delivery seq, so it reads as 0) becomes the seq of every member row"

## 5. Consumer surfaces

**Nothing in `src/Teleframe/Handler/`, `src/Teleframe/Bus/`, `src/Teleframe/Repositories/`, `src/Teleframe/Realtime/`, or `src/Laravel/` reads `tf_updates` or `TfUpdate` to surface or order updates to consumers.** Search for `TfUpdate\b|tf_updates` across `src/Laravel/Http/`, `Realtime/`, `Bus/`, `Repositories/`, `Laravel/Services/` returns nothing; the only `orderBy` in `src/Laravel/Http/` is `->latest('id')` on `AccountsController.php:22`.

The only consumer-adjacent use is the event-dispatch identity above (dedupe guard, which *declines* to use the `(0,0,·)` key). Bus frames reach handlers via the Redis stream, not by re-querying `tf_updates`.

## 6. Magnitude

`seq` is a per-container counter with modest values. Fixture distribution (`tests/`, grep of `'seq' => N`): `1`×41, `0`×19, `5`×9, `9`×8, `4`×4, `3`×4, `2`×4, `12`×4, `7`×3, `40`×3, `202`×3, `92`×2, `91`×2, `4242`×2, plus singletons up to `950`/`903`/`900`/`772`/`771`/`545`/`540`/`535`/`515`. `seq_start` appears only as `0` and `1`.

Documented semantics — `src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php:13-19`:
> "tf_updates — Update* fact log. PK (account_id, seq, position): account_id is the tenant/credential parent key, seq is the delivering container's seq (0 for the seq-less short dials: updateShortMessage & co.), and position is the update's index within that container (0 for a lone update)."

Declared Telegram origin — `src/Core/MTProto/TL/Schema/UserScopeSchema.php:630`:
> `'updatesCombined#725b04c3 updates:Vector<Update> users:Vector<User> chats:Vector<Chat> date:int seq_start:int seq:int = Updates'`

Storage type is `integer` (32-bit signed), not `bigInteger` — a bound the tests never approach.

## Summary

The read path assumes **nothing** about `seq` ordering or magnitude. Every read is a three-column equality against the composite key. The only ordering in the repo is migration chunking. No high-water-mark, resume, or ack pointer is reconstructed from stored `seq` — that role is held by Redis `pts` via `PtsWatermark`. The one place `seq` *is* interpreted is `UpdateDispatcher::eventRowKey()`, where zero is an explicit "no identity" sentinel that *suppresses* dedupe rather than driving it.
