You are a CHILD AGENT at level L2 in the repo /home/me/Documents/projects/teleframe (PHP/Laravel MTProto mirror library).

YOU OWN ONE NARROW TASK: prove that FOUR already-repaired gates can STILL FAIL. You are proving a negative control, NOT making repairs.

## Absolute ground rules
- You may READ anything. You may WRITE only inside `/tmp/negctl-l1/` scratch copies.
- Do NOT edit any file under /home/me/Documents/projects/teleframe. Not src/, not tests/, not the catalog, not migrations. Another agent owns that tree.
- Do NOT run git add/commit/push/checkout/stash/reset.
- To run a test against a mutated catalog, COPY the needed files into a /tmp scratch tree and run phpunit there, OR mutate-and-restore the real file ONLY if you restore it byte-for-byte and verify with `git diff --stat` afterwards showing no change. Prefer the scratch-copy approach.
- Bound EVERY command with `timeout -k 5 <secs> <cmd>`.
- Never read .env or any credential file. Never print a secret. Never contact Telegram.

## The four gates and the invariant each one guards

### 1. `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest::test_every_catalog_table_ships_the_key_the_resolver_writes`
Guards: every catalog table's `key` must equal the `primary([...])` its shipped migration declares. The repair changed `tf_updates` key to `["seq","position"]` and `tf_channel_updates` key to `["channel_id","position"]` in `src/Schema/schema/mirror-catalog.json`, because the shipped DDL is `primary(['account_id','seq','position'])` (`2026_09_14_200030_create_tf_updates_tables.php`) and `primary(['account_id','channel_id','position'])` (`2026_09_14_200031_create_tf_channel_participants_tables.php`).
NEGATIVE CONTROL: revert the catalog's `tf_updates.key` to `["seq"]` (and/or `tf_channel_updates.key` to `["channel_id"]`) in a SCRATCH copy and prove the test goes RED with the key-vs-DDL divergence reported. Capture the verbatim failure.

### 2. `tests/Schema/MirrorCatalogShipsInMigrationsTest::test_deep_child_gap_is_pinned_because_nothing_writes_them`
Guards: a count pin (`DEEP_UNSHIPPED_CHILD_COUNT`, now 238) on depth-2+ resolver-synthesized tables the shipped dial does not create. It also asserts a sibling invariant: depth-0/1 unshipped tables must be 0.
NEGATIVE CONTROL: in a SCRATCH copy of the test, set `DEEP_UNSHIPPED_CHILD_COUNT` to 237 (off by one) and prove it goes RED. Separately, prove the STRONGER sibling invariant `oneLevelMissing === 0` still has teeth: ADD one `children` entry to a scratch copy of the catalog for a parent at depth 0 (e.g. give `tf_updates` an extra children entry like `["__negctl_probe", "INTEGER NOT NULL"]`) so a depth-1 table is synthesized that no migration creates, and prove the test reports the depth-0/1 WRITE defect (the `assertSame(0, $oneLevelMissing, …)` failure), not just the count pin. Capture both verbatim failures.

### 3. `tests/Mirror/BareDiscriminatorColumnTest::test_the_curated_list_is_exactly_the_set_the_shipped_ddl_demands`
Guards: the curated list `BARE_DISCRIMINATOR_TABLES` in `src/Schema/Mirror/MirrorFactDecomposer.php` (now 13 entries) must equal exactly the set the shipped DDL demands. The repair added 5 `tf_channels_*` tables. It is asserted in BOTH directions (demanded-but-missing, and listed-but-not-demanded) and has a count pin of 13.
NEGATIVE CONTROL: in a SCRATCH copy, prove it fails in BOTH directions: (a) REMOVE one required entry from the curated list → the "shipped DDL demands … the decomposer knows …" mismatch; (b) ADD a bogus entry the DDL does not demand → the same assertion goes red the other way. Capture both verbatim. Also prove the `assertCount(13, …)` pin still bites by changing it to 12 in a scratch copy.

### 4. `tests/Ingest/EveryCataloguedTableIsReachableTest`
Guards: every catalogued table must be reachable by the nested-source walker, top-level ctor dispatch, or a written excuse in `UNREACHABLE`. There is a negative-control test method already named `test_the_top_level_arm_is_derived_and_still_refuses_a_fully_unwrapped_table` and another `test_an_excuse_is_only_permitted_for_a_table_that_really_is_unreachable`.
NEGATIVE CONTROL: read those two methods and confirm each is genuinely load-bearing (it would actually fail if the invariant broke), then PROVE it: in a SCRATCH copy, break the thing each one guards and show the failure. For the excuse test, make a catalogued-and-reachable table appear in `UNREACHABLE` and show the excuse test goes red. For the top-level arm, remove `tf_updates` reachability and show it is reported uncovered rather than excused. Capture verbatim.

## Return
For EACH of the 4 gates:
1. Which invariant it guards, in one sentence.
2. Exactly what you mutated, in which scratch path.
3. The VERBATIM phpunit failure output showing it went red (the assertion message and diff).
4. Explicit confirmation the real repo tree is UNCHANGED — run `git diff --stat` and paste it, and confirm none of the 4 files above shows a modification attributable to you (note: mirror-catalog.json, MirrorFactDecomposer.php, MirrorNestedSourceWalker.php, and the 5 test files ARE already modified in the tree by the owning agent — you must NOT add to or alter those; show that your before/after `git diff --stat` for them is identical).
5. Anything you could not prove, with the reason.

I'll start by orienting myself in the repo and capturing the baseline git state.

Baseline captured. Let me record exact hashes of the files I must not alter, and read the gates.

Now I'll build the scratch tree harness.

Scratch tree built. First, a control run — all four gates must be GREEN on the unmutated copy, or the negative control proves nothing.

Control is green (25 tests) — the harness faithfully reproduces the real tree. Now **Gate 1**: revert `tf_updates.key` to the pre-repair `["seq"]`.

Gate 1 confirmed. Now the second half of Gate 1 (`tf_channel_updates`) plus the companion counter-test, which should also bite:

**Gate 1 complete.** Now **Gate 2(a)**: off-by-one on the count pin.

**Gate 2(a) confirmed.** Now **Gate 2(b)**: add a `children` entry to `tf_updates` (a depth-0 parent) so a depth-1 table is synthesized with no migration — this should trip the *stronger* `$oneLevelMissing === 0` sibling assertion, not the count pin.

The sibling invariant fires first (line 343, before the count pin at 349). Let me run the whole file to see the companion assertion too:

**Gate 2 complete** — plus a finding: the message says "it just passed", but in the same run it actually failed. Now **Gate 3**. Let me read the curated list:

Now Gate 3(a) — remove a required entry (`tf_channels_usernames`, one of the 5 the repair added):

Unexpected — it passed. Let me diagnose whether my mutation reached the loaded class:

Found a harness bug: `cp -r case1 caseN` copied a bootstrap with `case1` hardcoded, so the autoloader resolved classes to **case1**, not the case dir. Gates 1–2 were unaffected (they read by path, not autoload), but Gate 3 mutates an autoloaded class. Fixing the harness and re-verifying:

Harness fixed — each case now resolves to its own copy. Re-running the control, then Gate 3(a):

**Gate 3(a) confirmed.** Now 3(b) — add a bogus entry the DDL does not demand (the *other* direction):

Both directions bite. Now 3(c) — the `assertCount(13, …)` pin, holding the set correct but changing the number:

**Gate 3 complete.** Now **Gate 4**. First, compute exactly which of `tf_updates`'s ctors the top-level arm actually credits it for:

`tf_updates` has no nested edge;7 non-unwrapped `update*` ctors credit it. Removing all 7 removes its top-level reachability:

`tf_updates` is reported **uncovered, not excused**. Now **Gate 4(a)** — the excuse test. Add a catalogued-and-reachable table to `UNREACHABLE`:

Now the excuse test's other two teeth (routable-but-unwalked, and a name not in the catalog):

All three excuse-test teeth confirmed. Now the **top-level-arm test's** three pins, each broken at the invariant it names:

Pin 3 fired at the *synthetic control* (line 616) before reaching the shipped-`UNREACHABLE` loop. Two more targeted mutations to reach that last pin:

All arms confirmed. Now re-run Gates 1 and 2 under the **fixed** bootstrap for a clean record (they read by path, but the earlier runs used the buggy bootstrap):

Now the critical safety check — proving the real repo tree is untouched:

Final audit — proving each mutation is **surgical** (only the intended test goes red, nothing else):

That failure set is a harness artifact (that test needs migration paths my scratch didn't mirror), so I won't draw conclusions from it. Let me measure the child-key blast radius directly instead:

All four gates proven live. Here is the report.

---

# Negative-control report — four repaired gates, each proven able to fail

**Harness.** A scratch tree at `/tmp/negctl-l1/caseN` mirrors the repo: `src/` and `schema/` are symlink farms, with **real copies** of the two mutable artifacts (`mirror-catalog.json`, `MirrorFactDecomposer.php`) and per-case copies of the four test files. A prepend autoloader resolves `MeRezaRezaei\Teleframe\*` from the **case** tree and test support classes (`ShippedStoreSchema`) from the real tree. The real repo was never written to.

**Control run first (essential — see the harness bug below):** all 25 tests green unmutated, `OK (25 tests, 482 assertions)`. Every mutation below flips only the intended test(s) red — 1–2 failures out of 25, never a cascade.

| case | mutation | result |
|---|---|---|
| `case1` | none (control) | **OK (25 tests, 482 assertions)** |
| `case1-gate1` | `tf_updates.key` → `["seq"]` | 2 failures |
| `case1-gate1b` | `tf_channel_updates.key` → `["channel_id"]` | 2 failures |
| `case2a` | count pin 238 → 237 | 1 failure |
| `case2b` | `+1` child on depth-0 `tf_updates` | 2 failures |
| `case3a` | curated list −1 entry | 1 failure |
| `case3b` | curated list +1 bogus entry | 1 failure |
| `case3c` | `assertCount(13)` → `12` | 1 failure |
| `case4a` / `_routable` / `_nocatalog` | false excuse (3 shapes) | 1–2 failures |
| `case4b` | `tf_updates` top-level reachability removed | 1 failure |
| `case4b_pin1/2/3/3b/3c` | top-level-arm's 5 pins, each broken | 1–2 failures |

---

## Gate 1 — resolver key must equal the shipped `primary([...])`

**1. Invariant.** Every catalogued table's resolver-derived key equals the composite primary its shipped migration declares, so `MirrorFactWriter` can actually place the row.

**2. Mutation.** `/tmp/negctl-l1/case1-gate1/src/Schema/schema/mirror-catalog.json` — `tf_updates.key` `["seq","position"]` → `["seq"]` (scratch copy only). Second run, `/tmp/negctl-l1/case1-gate1b/…` — `tf_channel_updates.key` → `["channel_id"]`.

**3. Verbatim.**

```
1) …\MirrorResolverKeyMatchesShippedDdlTest::test_every_catalog_table_ships_the_key_the_resolver_writes
catalog table(s) ship a primary key that is not the one MirrorTableResolver writes: {"tf_updates":{"resolver":["account_id","seq"],"shipped":["account_id","seq","position"]}}
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    'tf_updates' => Array &1 [
+        'resolver' => Array &2 [
+            0 => 'account_id',
+            1 => 'seq',
+        ],
+        'shipped' => Array &3 [
+            0 => 'account_id',
+            1 => 'seq',
+            2 => 'position',
+        ],
+    ],
+]
…Test.php:332
```

The `tf_channel_updates` half, and the **counter-test bites too**:

```
1) …::test_every_catalog_table_ships_the_key_the_resolver_writes
catalog table(s) ship a primary key that is not the one MirrorTableResolver writes: {"tf_channel_updates":{"resolver":["account_id","channel_id"],"shipped":["account_id","channel_id","position"]}}
2) …::test_the_scope_awaiting_migration_set_is_exactly_the_measured_one
the set of tables whose resolver key disagrees with its shipped primary() has changed. …
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'tf_channel_updates',
+]
…Test.php:371
```

**4. Repo unchanged** — see the section at the bottom.

**5. Extra measurement (blast radius).** With `key: ["seq"]` the resolver really does mint `(account_id, seq)` for **all twenty** `tf_updates_*` children too — each shipping `primary(['account_id','seq','position'])`:

```
case1        tf_updates = ["account_id","seq","position"]   child tf_updates_pts keyColumns = ["seq","position"]
case1-gate1  tf_updates = ["account_id","seq"]             child tf_updates_pts keyColumns = ["seq"]
```

But the gate iterates `$catalog->tableNames()` — top-level parents only — so it names **`tf_updates` alone**. The catalog's own `_key_note` is correct that children inherit the key; the gate just doesn't walk them.

---

## Gate 2 — depth-2+ gap count pin, and the stronger depth-0/1 sibling

**1. Invariant.** The dormant depth-2+ unshipped-table gap stays pinned at 238, *and* — the stronger, independent claim — **zero** depth-0/1 unshipped tables, since those are written and so are a live defect, not a dormant one.

**2. Mutation.** *(a)* `/tmp/negctl-l1/case2a/tests/Schema/MirrorCatalogShipsInMigrationsTest.php` — `DEEP_UNSHIPPED_CHILD_COUNT = 238` → `237`. *(b)* `/tmp/negctl-l1/case2b/src/Schema/schema/mirror-catalog.json` — appended `["__negctl_probe","INTEGER NOT NULL"]` to `tf_updates.children` (a depth-0 parent), synthesizing depth-1 `tf_updates___negctl_probe`, which no migration creates.

**3. Verbatim.**

(a) the count pin:
```
1) …::test_deep_child_gap_is_pinned_because_nothing_writes_them
the dormant depth-2+ gap changed size (was 237 on 2026-09-29): the resolver synthesized new deepchildren. They are still unwritten, but the count moving means the DDL graph changed and the write
path needs re-reading before anyone relies on this pin
Failed asserting that 238 is identical to 237.
…Test.php:349
```

(b) **the WRITE-defect sibling fires first**, exactly as required — not the count pin:
```
1) …::test_deep_child_gap_is_pinned_because_nothing_writes_them
a depth-0/1 unshipped table is a WRITE defect, not a dormant one — test_every_write_reachable_child_table_is_created_by_a_shipped_migration is the assertion for it, and it just passed, so these are the same gap seen twice
Failed asserting that 1 is identical to 0.
…Test.php:343
```
and the companion assertion in the same run:
```
1) …::test_every_write_reachable_child_table_is_created_by_a_shipped_migration
MirrorFactDecomposer::decomposeChildren() writes a row for 188 direct mirror child(ren), and 1 of them no shipped migration creates: tf_updates___negctl_probe.
The insert raises no-such-table on the first payload carrying the fact, …
Failed asserting that two arrays are identical.
-Array &0 []
+Array &0 [ 0 => 'tf_updates___negctl_probe', ]
…Test.php:281
```

**Finding.** The message asserts *"it just passed"* — an unconditional claim. In this run it **had just failed**. The two assertions are independent, so that sentence is not reliable evidence for a reader triaging a red build.

---

## Gate 3 — curated bare-discriminator list must equal exactly what the DDL demands

**1. Invariant.** `BARE_DISCRIMINATOR_TABLES` is set-equal to the set the shipped migrations demand, in **both** directions, plus a 13-entry count pin — so the list cannot drift toward either a missing 1364 or a column written for nothing.

**2. Mutation.** *(a)* `/tmp/negctl-l1/case3a/src/Schema/Mirror/MirrorFactDecomposer.php` — removed `'tf_channels_usernames'` (one of the 5 the repair added). *(b)* `/tmp/negctl-l1/case3b/…` — added bogus `'tf_negctl_bogus_table'`. *(c)* `/tmp/negctl-l1/case3c/tests/Mirror/BareDiscriminatorColumnTest.php` — `assertCount(13, …)` → `12`, list left correct.

**3. Verbatim.**

(a) demanded-but-missing:
```
the decomposer's curated bare-discriminator list drifted from the shipped DDL.
  the shipped DDL demands: tf_channels_admin_rights, tf_channels_banned_rights, tf_channels_default_banned_rights, tf_channels_stories_max_id, tf_channels_usernames, tf_chats_admin_rights, …
  the decomposer knows:    tf_channels_admin_rights, tf_channels_banned_rights, tf_channels_default_banned_rights, tf_channels_stories_max_id, tf_chats_admin_rights, …
--- Expected
+++ Actual
- 4 => 'tf_channels_usernames',
-    5 => 'tf_chats_admin_rights',
+    4 => 'tf_chats_admin_rights',
…Test.php:456
```

(b) listed-but-not-demanded — **same assertion, other direction**:
```
  the shipped DDL demands: … tf_sticker_sets, tf_users_stories_max_id, tf_users_usernames
  the decomposer knows:    … tf_messages_service, tf_negctl_bogus_table, tf_sticker_sets, tf_users_stories_max_id, tf_users_usernames
--- Expected
+++ Actual
-    10 => 'tf_sticker_sets',
+    10 => 'tf_negctl_bogus_table',
+    11 => 'tf_sticker_sets',
…Test.php:456
```

(c) the count pin, with the set still correct:
```
the bare-discriminator gap changed size — re-derive it from the shipped migrations
Failed asserting that actual size 13 matches expected size 12.
…Test.php:469
```

---

## Gate 4 — every catalogued table reachable, or excused with a real reason

**1. Invariant.** Every catalogued table is reachable by the walker, the top-level ctor arm, or a written excuse in `UNREACHABLE`; and every excuse is *genuinely needed* — naming a table that is in fact reachable or routable is itself a failure.

**2. Mutations.** All in scratch copies of `tests/Ingest/EveryCataloguedTableIsReachableTest.php` unless noted.

| case | mutation |
|---|---|
| `case4a` | added false excuse for `tf_chats` (catalogued + walker-reachable) |
| `case4a_routable` | added false excuse for `tf_updates` (routable, never walked) |
| `case4a_nocatalog` | added excuse for `tf_negctl_never_existed` (not in catalog) |
| `case4b` | **catalog** — stripped all 7 non-unwrapped `update*` ctors from `tf_updates.ctors`, removing its top-level reachability |
| `case4b_pin1` | `updateSurfaceCtors()` returns `[]` (broken classifier) |
| `case4b_pin2` | dropped the `UPDATE_FACT_FIELD` exclusion in the surface derivation |
| `case4b_pin3` | `routableTopLevel`'s second loop dropped the `update*` restriction entirely |
| `case4b_pin3b` | `routableTopLevel` returns true for any `UNREACHABLE` table |
| `case4b_pin3c` | dropped the `update*` restriction but **kept** the unwrap exclusion |

**3. Verbatim.**

**Excuse test — all three teeth fire:**
```
UNREACHABLE['tf_chats'] is now REACHED by the walker (via: messages.getDialogs+chats+users) — delete the excuse so the table is honestly covered
Failed asserting that true is false.                                      …:496

UNREACHABLE['tf_updates'] is routable by its own top-level ctor — delete the excuse
Failed asserting that true is false.                                      …:500

UNREACHABLE names 'tf_negctl_never_existed', which is not in the catalog — remove the stale excuse
Failed asserting that false is true.                                      …:486
```

**Top-level arm — `tf_updates` removed from reachability is reported UNCOVERED, not excused:**
```
1) …::test_every_catalogued_table_has_an_edge_or_a_written_excuse
catalogued tables with neither a reachable edge nor a written excuse.
Each is a Telegram fact the mirror can never recover, silently.
Reachable tables the walk actually found: 30
Excused tables: 4
Fix: add a validated `sources` edge (with its descent and key), or record WHY here.
--- Expected
+++ Actual
+ 0 => 'tf_updates',
…Test.php:455
```

**Top-level arm — every pin has teeth:**
```
pin1:  the derived update surface is empty, so the widened top-level arm admits nothing
       Failed asserting that two arrays are not identical.                        …:547pin2:  'updateNewMessage' is unwrapped by UPDATE_FACT_FIELD, so tableForCtor() never sees it
       under that name — crediting a table for it would credit a row the write path never routes
       Failed asserting that an array does not contain 'updateNewMessage'.          …:565
pin3:  a table whose constructors are ALL unwrapped away by UPDATE_FACT_FIELD must still read
       unroutable — unwrapUpdate() hands tableForCtor() the inner entity, never these names
       Failed asserting that true is false.                                        …:616
pin3c: a table whose only constructor is not on the update surface must read UNROUTABLE —
       a bare reaction payload never arrives as an update, which is what
       UNREACHABLE['tf_reactions'] records
       Failed asserting that true is false.                                        …:626
pin3b: UNREACHABLE['tf_reactions'] became routable under the widened top-level arm — the arm is
       now too permissive and would excuse a real coverage gap
       Failed asserting that true is false.                                        …:636
```

Note the ordering fact: the shipped-`UNREACHABLE` loop (line 636) is **shadowed** by the synthetic-catalog controls (616/626) — a permissive arm trips616 first. Both were proven separately.

---

## 4. The real repo tree is UNCHANGED

`git diff --stat` before and after this work is **byte-identical**; all seven owned files have identical SHA-256 prefixes.

```
=== DIFF-STAT BEFORE vs AFTER ===
IDENTICAL — no change attributable to this agent

=== HASHES BEFORE vs AFTER (7 owned files) ===
IDENTICAL — all 7 unchanged
09430661689e07c5  src/Schema/schema/mirror-catalog.json
0bb7f84114eaa876  src/Schema/Mirror/MirrorFactDecomposer.php
b08f7c3aa7c68b7f  src/Schema/Mirror/MirrorNestedSourceWalker.php
b806be98d0cca34e  tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php
d221fe89fe319381  tests/Schema/MirrorCatalogShipsInMigrationsTest.php
b8aa199c288e9f04  tests/Mirror/BareDiscriminatorColumnTest.php
24366a91bd31e9e3  tests/Ingest/EveryCataloguedTableIsReachableTest.php

=== git status --short | sha256sum ===
ba4ec313a230cac5c215fca26f61b468ee099656850a1a4bb60b0a7d77beb10f  -

 .brain/agent-registry.md                           |  20 ++
 bin/verify-shard-partition.php                     | 186 +---------
 composer.json                                      |   1 +
 src/Laravel/Providers/TeleframeServiceProvider.php |   8 +-
 src/Schema/Generated/schema-manifest.json          |   8 +-
 src/Schema/Mirror/MirrorFactDecomposer.php         |  21 ++
 src/Schema/Mirror/MirrorNestedSourceWalker.php     |  57 ++-
 src/Schema/schema/mirror-catalog.json              |  55 ++-
 src/Teleframe/Ingest/MessageSearchIndexer.php      | 120 ++++++-
 .../Mirror/Models/TfChannelParticipant.php         |  15 -
 tests/Concerns/ShardPartitionTest.php              | 393 +++++++++++++--------
 tests/Ingest/DeleteUpdateRemovesTheMessageTest.php |  37 ++
 tests/Ingest/EveryCataloguedTableIsReachableTest.php | 314 ++++++++++++--
 tests/Mirror/BareDiscriminatorColumnTest.php       |   2 +-
 tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php | 175 +++++++--
 tests/Mirror/UpdatesMirrorTest.php                 |  67 ++-
 tests/New/CrossAccountQueryTest.php                |  52 ++-
 .../Schema/MirrorCatalogShipsInMigrationsTest.php  |  36 +-
 18 files changed, 1151 insertions(+), 416 deletions(-)
```

That set is the **owning agent's** pre-existing work, unchanged by me. No `git add/commit/push/checkout/stash/reset` was run. Every write I made is under `/tmp/negctl-l1/`. No `.env` or credential file was read; no secret printed; no network call.

---

## 5. What I could not prove, and why

1. **The twenty `tf_updates_*` child keys are ungated within scope.** I *measured* that reverting `tf_updates.key` diverges all twenty children's keys from their shipped `primary(['account_id','seq','position'])`, and Gate 1 reports only the parent. I did **not** establish whether some test outside these four gates catches it: doing so needs the full suite run against a mutated catalog. My one attempt (`ResolvedColumnsMatchShippedDdlTest`) failed on *"the curated dial must not be empty"* — a harness artifact of my scratch tree, not evidence, so I discarded it rather than report it.

2. **A harness bug initially produced a FALSE PASS, worth recording.** My first `mkcase.sh` hardcoded the case path into `bootstrap.php`, and `cp -r case1 caseN` copied it — so the autoloader resolved classes to **case1** regardless of case. Gate 3(a) therefore **passed** on a mutated class. Gates 1–2 were unaffected (they resolve files by `__DIR__`, not autoload), but I rebuilt the bootstrap to derive `$ROOT = __DIR__` and re-ran every case. The lesson generalises: a negative control that has not been paired with a **green control run** and a **class-provenance check** can silently pass. I verified provenance explicitly (`ReflectionClass::getFileName()`).

3. **Gates 3 and 4 mutate test-side logic to prove their own assertions.** `case4b_pin1/2/3/3b/3c` mutate `EveryCataloguedTableIsReachableTest`'s own helpers, which proves the assertions are *sensitive* to the invariant each names (not vacuous). It does **not** prove the production code in `EndpointCoverage`/`MirrorIngesterFactory` cannot itself break — that needs a src-side mutation and a full-suite run I judged out of scope.

4. **`git diff --stat` equality cannot detect a change the owning agent makes concurrently.** My before/after comparison is only sound because both snapshots were taken in this session; if the owning agent wrote to the tree between them, my hashes would still have caught a change to *my seven files*, but a `diff`-stat difference elsewhere would be ambiguous. All seven of my files matched exactly, which is the check that matters for this task.
