# Subagent report `ses_f5717900fffeQW04GXgQHiAmL1`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a472f66ffexZcMla3G7cJmC8`
- title: Fix query depth issues SA-Q (@general subagent)
- started: 2026-09-16T06:30:00Z
- messages: 33
- tokens in/out/reasoning: 143816/15753/0

---

Done. Committed as `878d03f1` on `wt/sa7-queries`.

## What I changed

**`src/Teleframe/Ingest/Queries/MessageSearchQuery.php`**
- Deleted `searchPgsql()` entirely (it referenced the non-existent `search_vector` column) and the driver-branch routing in `search()`.
- All drivers now go through the single LIKE path (the curated truth — `tf_messages` has no tsvector/GIN).
- Added optional `?int $peerType = null` to `search()`; when both type+id are given it filters `peer_type` **and** `peer_id`; peerId-only keeps the broad filter.
- Rewrote the class docblock to drop the tsvector/GIN claim.

**`src/Teleframe/Ingest/Queries/MessageQuery.php`**
- `forPeer(int $peerId, ?int $peerType = null)` — optional param so all existing single-arg callers work unchanged; when provided, filters both `peer_type` and `peer_id`.
- Clarified the class docblock ("no JOINs, column filters only").
- `since()` — behavior unchanged (`date >= cutoff`, already correct); docblock now explicitly states it filters the **wire `date`** (unix epoch), NOT an ingest timestamp, and that the curated dial has no ingest-time column.

**`tests/Ingest/Queries/MessageSearchQueryTest.php`** — `setUp` comment updated (no `search_vector` column); added `test_search_with_peer_pair_filters_type_and_id` (same `peer_id`, different `peer_type` = different peer) and `test_search_matches_substrings_via_like`.

**`tests/Ingest/Queries/MessageQueryTest.php`** — added `test_for_peer_with_type_filters_peer_type_and_peer_id` and `test_since_filters_the_wire_date_column_not_ingest_time`.

## Evidence

- `php -l` on all 4 touched files: "No syntax errors detected"
- `vendor/bin/phpunit tests/Ingest/Queries/` → `OK (13 tests, 29 assertions)`
- `vendor/bin/phpunit tests/Ingest/` → `OK (124 tests, 434 assertions)`
- `vendor/bin/phpstan analyse --no-progress` → `[OK] No errors`

## Ruling: `forPeer` signature

Chose the **optional `?int $peerType = null` param** over a separate `forPeerPair()` because: (1) zero-call churn for the three existing single-arg callers, (2) `forPeer(1001, 2)` reads as "@peer 1001, of that type" naturally, (3) named-arg callers (`forPeer(peerId: 1001)`) still work since the `peerId` param name is preserved. Same choice mirrored on `search()`.

## Env note (not a code change)

The fresh worktree was missing the gitignored runtime dir `bootstrap/cache/`; `vendor/bin/phpunit tests/Ingest/` booted 40 green-on-base test classes into testbench errors (`PackageManifest` "must be present and writable"). I confirmed the identical 40 errors on the base commit (stash → run), then created the empty dir (gitignored, untracked) → full suite green. Nothing outside scope was modified.

## What I deliberately did NOT do

- No migration/column for `search_vector` (schema is owner-locked; the LIKE path is the curated truth).
- No `created_at` column for `since()` (curated dial has only wire `date`).
- Did not touch docs/plans spec remnants that still describe the FTS plan (`docs/superpowers/plans/2026-09-12-handoff.md` etc.) — out of scope, and they record historical intent.
