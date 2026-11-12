You are a CHILD AGENT at level L2. You own exactly ONE narrow repair. Do NOT commit, push, stash, checkout, reset, or `git add` anything (no `git add -A`). Do not modify any file other than the ONE test file named below. Bound EVERY command with `timeout -k 5 <secs>`.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

YOUR TASK: repair `/home/me/Documents/projects/teleframe/tests/Schema/ChatAccessHashChildPlacesRowTest.php` so it passes, WITHOUT weakening, skipping or deleting any assertion.

## Measured facts (I verified these myself; do not re-derive from scratch, but you may re-check)

1. `src/Schema/schema/mirror-catalog.json` now splits the TL `Chat` union deliberately:
   - `tf_chats.ctors = ["chatEmpty","chat","chatForbidden"]`
   - `tf_channels.ctors = ["channel","channelForbidden"]`
   - `tf_channels` gained REAL base columns including `access_hash` ("BIGINT NOT NULL"), `title`, `date`, plus 28 bools.
   - This split is pinned by a ctor-exclusivity gate (do not touch the catalog — it is correct and committed).

2. TL proof (`schema/sources/TL_telegram_v227.tl:101-105`):
   - `chatEmpty#29562865 id:long`, `chat#41cbf256 ...` , `chatForbidden#6592a1a7 id:long title:string` — NONE carry `access_hash`.
   - `channel#1c32b11c ... access_hash:flags.13?long ...` — carries it.
   - `channelForbidden#17d493d5 ... access_hash:long` — carries it.

3. Measured decomposition behaviour (via MirrorFactDecomposer):
   - `decompose('tf_chats', 7, CHANNEL_PAYLOAD)` → **0 rows** (the channel ctor is not admitted on tf_chats any more — that is the deliberate split working).
   - `decompose('tf_channels', 7, CHANNEL_PAYLOAD)` → 3 rows: `tf_channels` (carrying `access_hash=-7424575095435594625` losslessly, `id=-1001232026269`, `title`, `date`, all 28 bools), `tf_channels_photo`, `tf_channels_participants_count`.
   - `decompose('tf_chats', 7, CHAT_PAYLOAD)` → 2 rows: `tf_chats`, `tf_chats_photo`.

4. `tf_chats_access_hash` (the child table the old test asserted on) is now an ORPHANED declaration: it is still in the catalog as a `tf_chats` child and the shipped migration `src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php` still creates the table, but NO ctor admitted on `tf_chats` carries `access_hash`, so the decomposer can never place a row in it. I verified this by decomposing all three `tf_chats` ctors. **Report this as a found defect but DO NOT fix it** (fixing it means touching the catalog or a migration, which is out of your scope and belongs to another lane).

## Current failures (verbatim, from a full run of the class)

```
1) ...ChatAccessHashChildPlacesRowTest::test_a_channel_payload_places_its_access_hash_value
tf_chats_access_hash holds no row for the mirrored channel — the hash cannot resolve a --peer
Failed asserting that null is not null.
/home/me/Documents/projects/teleframe/tests/Schema/ChatAccessHashChildPlacesRowTest.php:147

2) ...ChatAccessHashChildPlacesRowTest::test_without_the_shipped_table_the_same_row_raises_no_such_table
the decomposer no longer produces a tf_chats_access_hash row — this control and its migration are stale
Failed asserting that an array contains 'tf_chats_access_hash'.
/home/me/Documents/projects/teleframe/tests/Schema/ChatAccessHashChildPlacesRowTest.php:183
```

The other two test methods in the class pass.

## What to do

Re-point the class at the tables that GENUINELY hold the channel today — `tf_channels` (whose `access_hash` is now a real base column) — while preserving the class's actual purpose, which the docblock states: **a channel's `access_hash` must be STORED somewhere a `--peer` lookup can resolve, losslessly, and a plain `chat` must NOT carry one.** That asymmetry is the whole point of the class; keep asserting it.

Specifically:
- The main test must decompose the CHANNEL payload against `tf_channels` and assert the VALUE round-trips losslessly into the `tf_channels` base row (the negative signed TL long `-7424575095435594625` must survive as a signed 64-bit value; also assert the parent key `id=-1001232026269` is present so a `--peer=<id>` lookup finds it, and that the hash is non-zero, since 0 is Telegram's "unknown").
- The negative test must still assert that a `chat` ctor places NO access_hash row ANYWHERE — on `tf_channels` and on the now-orphaned `tf_chats_access_hash` (assert 0 rows in both). Adjust it to the real mechanism; it must still be a real assertion, not a tautology.
- The class docblock is now factually WRONG in several places (it says `tf_channels` "is NOT a catalog table", that all five Chat ctors belong to `tf_chats`, and cites the migration as the current fix). You MUST rewrite the docblock so it states the CURRENT truth, including: the deliberate ctors split, where the channel's hash now lives, and the orphan-table defect you found. Record in the docblock why the expectation moved.
- The catalog-validation test (`test_the_catalog_accepts_the_new_child_entry_through_its_own_validation`) currently PASSES — but its name and assertions describe the OLD world. Make sure whatever you leave still asserts something real about the CURRENT catalog (e.g. that `tf_channels` base carries `access_hash` and `tf_chats` base does not). Do not leave a test that asserts nothing meaningful.

## RULES (these matter more than making it green)
- NEVER weaken, skip, or delete an assertion to get green. When an assertion's premise is disproven, replace its fixture with a TRUE one and record WHY in the docblock. A test that no longer protects anything must be REPLACED by one that does.
- Do NOT invent counts. Any count you use must be measured.
- Do NOT touch any other file. Do not touch the catalog or migrations.

## REQUIRED PROOF — report BOTH HALVES for every repair
1. **Positive**: the class FAILING before your edit (verbatim output) and PASSING after (verbatim output). Run: `timeout -k 5 900 vendor/bin/phpunit tests/Schema/ChatAccessHashChildPlacesRowTest.php`
2. **Negative control**: prove the repaired test still catches the defect class it exists for. Copy the class to a scratch location under /tmp, break the invariant there (e.g. make the assertion depend on a value the decomposer does not actually produce, or point it at a table that does not exist), show the scratch copy FAILS, and confirm your real test file was NOT modified by the control. NOTE: two earlier control attempts in this project were silently no-ops — if your edit prints "changed: False" or the control passes when it should fail, your control proved NOTHING and you must redo it.

## Return
1. Root cause.
2. Exactly what you changed (per test method), and the rewritten docblock's key claims.
3. Verbatim before/after test output.
4. BOTH halves of the negative control, with proof the control was not a no-op.
5. The orphan-table defect you found, described precisely.
6. Anything you could not honestly close.

I'll start by reading the test file and the relevant schema facts.

Registering my lane first (doctrine gate), then verifying facts.

All facts confirmed. Now writing the repaired class.

Green. Now the negative control — three breaks, each must fail, and the real file must be provably untouched.

Two harness issues (file/class name mismatch, and a literal `\$` from my regex) — fixing both.

The guard caught a real corruption in my own control (a literal `\$` from the re.sub template) — good, that assert earns its place. Fixing with a lambda replacement.

All three controls fail exactly where intended. Final verification.

Done.

## 1. Root cause

The class asserted the old world. `mirror-catalog.json` deliberately split the five-ctor `Chat` union across two tables — `tf_chats.ctors = ["chatEmpty","chat","chatForbidden"]`, `tf_channels.ctors = ["channel","channelForbidden"]` — and promoted `access_hash` to a real **base column** on `tf_channels`. The `channel` ctor is therefore no longer admitted on `tf_chats` at all (measured: `decompose('tf_chats', …, CHANNEL_PAYLOAD)` → **0 rows**), so the row the class looked for in the `tf_chats_access_hash` child can never be produced. The premise behind the old docblock (`tf_channels` "is NOT a catalog table… a leftover the operator purged") is now false.

## 2. What changed (per method)

| Method | Change |
|---|---|
| `test_a_channel_payload_places_its_access_hash_value` | Decomposes `CHANNEL_PAYLOAD` against **`tf_channels`** (measured 3 rows: base + `_photo` + `_participants_count`; `inserted` compared to `count($rows)`, not invented). Keeps both guards (`inserted`, empty `unmappedClues`), the lossless negative-long value assertion, the `id=-1001232026269` parent key, and the non-zero check. |
| `test_without_the_shipped_table_…` | Renamed to `…the_shipped_channels_table_…` and re-pointed at `tf_channels`: drop the channels-domain migration, assert `hasTable('tf_channels') === false`, then the same write raises `QueryException: no such table: tf_channels`. Two guards added (exact-one-migration-dropped, table genuinely absent) so a green control can't be vacuous. Its old `assertContains('tf_chats_access_hash')` guard was premise-disproven, so it now guards `tf_channels` — the row that demonstrably exists. |
| `test_a_chat_ctor_without_the_fact_places_no_hash_row` | Renamed `…places_no_hash_row_anywhere`. Asserts **0 rows on `tf_channels` AND 0 on the orphaned `tf_chats_access_hash`**, after asserting both tables *exist* and after asserting the chat's own base row landed (`inserted == count(rows)`, `tf_chats` count == 1). Without those guards the 0-counts would be satisfied by a dead writer. |
| `test_the_catalog_accepts_the_new_child_entry_through_its_own_validation` | **Replaced** — it described the old world. Now `test_the_catalog_splits_the_chat_union_and_base_columns_the_hash_on_tf_channels`: asserts the two ctor lists exactly, disjointness, `["access_hash","BIGINT NOT NULL"]` in `tf_channels.base` and **absent** from `tf_chats.base`, plus the *resolved* table carries `access_hash`, keys on `["id"]`, and synthesizes no `tf_channels_access_hash` child. |
| **NEW** `test_the_catalog_still_declares_the_orphaned_hash_child_so_the_defect_is_visible` | Pin the found defect as a real assertion: the catalog edge and resolver child still exist, and decomposing **all three** admitted `tf_chats` ctors leaves `tf_chats_access_hash` at **0 rows**. If someone fixes the orphan, this goes red and says why. |

**Docblock rewritten** to state: the deliberate ctor split and its measured consequences (0 rows / 3 rows); that the hash is now a `tf_channels` base column and why that is *more* faithful to TL (3 of 5 ctors carry no hash); the signed-long rationale; the orphan defect; and a `## WHY THE EXPECTATION MOVED` section stating explicitly that no assertion was weakened, skipped or deleted — every old-world assertion was replaced by one describing the current world.

## 3. Before / after

**Before** (`78d3cd2f…` predecessor):
```
1) …::test_a_channel_payload_places_its_access_hash_value
tf_chats_access_hash holds no row for the mirrored channel — the hash cannot resolve a --peer
Failed asserting that null is not null. …:147
2) …::test_without_the_shipped_table_the_same_row_raises_no_such_table
the decomposer no longer produces a tf_chats_access_hash row — this control and its migration are stale
Failed asserting that an array contains 'tf_chats_access_hash'. …:183
FAILURES! Tests: 4, Assertions: 12, Failures: 2.
```
**After:**
```
.....                                                    5 / 5 (100%)
OK (5 tests, 31 assertions)
```

## 4. Negative control — both halves

All three scratch copies printed `changed: True` (asserted, not assumed), `php -l` clean, and each broke exactly one thing:

| Control | Break | Result |
|---|---|---|
| **A** — lossless value | assert `-7424575095435594626` instead of the wire value | **FAILED**: `Failed asserting that -7424575095435594625 is identical to -7424575095435594626.` (1 failure, other 4 green) |
| **B** — negative-half tautology | remove the `write()` call, defang both guards | **FAILED**: `the chat write did not land — an empty write would make the hash-row counts below vacuously true / Failed asserting that -1 is identical to 2.` — the guards demonstrably prevent the 0-counts going vacuous |
| **C** — stale-table guard | expect a table name the decomposer never emits | **FAILED**: `the decomposer no longer produces a tf_channels row — this control and its migration are stale` |

Not-a-no-op proof: real file md5 `78d3cd2f4b6abe5f85ad538def523806` **identical before and after** the controls; `diff` between real and ControlB exits1. One earlier harness attempt *was* caught as a no-op by an assert (my own `\$` corruption) and redone rather than reported as passing.

## 5. The orphan defect (reported, not fixed)

`tf_chats_access_hash` is **dead DDL**: still declared as a `tf_chats` child in `mirror-catalog.json` (`["access_hash","BIGINT NOT NULL"]`) **and** still created by `2026_09_29_000400_create_tf_chats_access_hash_table.php`, but no ctor admitted on `tf_chats` carries `access_hash` on the wire (TL v227:101-105 — `chatEmpty`/`chat`/`chatForbidden` have none). Measured over all three ctors: 0 rows, always. So it reads like a live hash store and can never hold one. Fix = remove the catalog child + drop the migration — out of my write scope; pinned by the new test instead.

## 6. Could not honestly close

- The orphan itself (§5) — deliberately left, now machine-visible rather than silent.
- The new orphan-pinning test asserts a defect rather than a desired state. If the catalog/migration lane removes the child, that test **will** go red by design; the failure message says so. It should be retired in that same change, not silently.
- I did not run `composer verify` or the wider Schema suite — my write set is one test file and I was told not to touch anything else; the 2 other dirty test classes are concurrent lanes'.
