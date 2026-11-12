You are a CHILD AGENT at level L2 in the repo /home/me/Documents/projects/teleframe (PHP/Laravel MTProto mirror library).

YOU OWN ONE NARROW TASK: prove that FOUR already-repaired gates can STILL FAIL, and prove the new production behaviour works end to end. You are proving negative controls, NOT making repairs.

## Absolute ground rules
- You may READ anything. You may WRITE only inside `/tmp/negctl-l1b/` scratch copies.
- Do NOT edit any file under /home/me/Documents/projects/teleframe. Another agent owns that tree.
- Do NOT run git add/commit/push/checkout/stash/reset.
- Prefer scratch copies over mutate-and-restore. If you must mutate the real tree, restore byte-for-byte and prove it with `git diff --stat` before/after.
- Bound EVERY command with `timeout -k 5 <secs> <cmd>`.
- Never read .env or any credential file. Never print a secret. Never contact Telegram.

## Context you need
A catalog enrichment split Telegram's `Chat` union across two shipped tables: `tf_chats` holds `chatEmpty`/`chat`/`chatForbidden` and `tf_channels` holds `channel`/`channelForbidden` (shipped migrations `2026_09_14_200002_create_tf_chats_tables.php` and `2026_09_14_200003_create_tf_channels_tables.php`; `Naming::CTOR_DOMAIN_OVERRIDES` at `src/Schema/Generator/Naming.php:131-133`).
A new private method `MirrorNestedSourceWalker::tableFor(string $ctor, MirrorNestedSource $source)` was added at `src/Schema/Mirror/MirrorNestedSourceWalker.php` — it routes each collected nested item to `$this->catalog->tableForCtor($ctor)?->tfName`, falling back to the declared source's table when no catalog entry claims that constructor. The defect it fixed: a `messages.Dialogs.chats` vector carrying a `channel` used to emit "tf_chats: constructor 'channel' is not in catalog ctors — cannot place the fact" and DROP the channel row.

## The four proofs

### 1. `tests/Mirror/MirrorStoresWhatTheWireCarriesTest`
Guards that a real decoded dialogs page lands every fact with its values in the correct tables. It now asserts the channel in `tf_channels` (with `access_hash` as an INLINE column) and the chat in `tf_chats` (no hash), and the test's MIGRATIONS list executes the real `2026_09_14_200003_create_tf_channels_tables.php`.
NEGATIVE CONTROL: in a SCRATCH copy of the test, break the routing and show it goes red. Cheapest strong break: revert one assertion to expect the channel in `tf_chats` (the pre-split shape) and show it fails. A better break: prove the access_hash asymmetry still has teeth — assert the CHAT row also carries `access_hash` and show it fails. Capture verbatim.

### 2. `tests/Ingest/EveryCataloguedTableIsReachableTest::test_a_declared_edge_is_reached_by_some_realistic_envelope`
This is the positive counterpart. PROVE the new walker routing is what makes `tf_channels` reachable: in a SCRATCH copy of `src/Schema/Mirror/MirrorNestedSourceWalker.php`, make `tableFor()` always return `$source->tfName` (the pre-fix behaviour) and run the test — show `tf_channels` is reported UNCOVERED. That proves the new arm is load-bearing and not decorative. Capture verbatim.

### 3. `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest::test_the_scope_awaiting_migration_set_is_exactly_the_measured_one`
Guards `SCOPE_AWAITING_MIGRATION` is an exactly-empty, closed set — the "divergence cannot appear unremarked" mechanism. The repair made the resolver key agree with the shipped DDL for `tf_updates` and `tf_channel_updates`, so the set is legitimately empty.
NEGATIVE CONTROL: in a SCRATCH copy of the CATALOG, make ONE table diverge again (e.g. add a bogus `scoped_by` to `tf_star_subscriptions` as the file's own docblock describes, OR set `tf_updates.key` back to `["seq"]`) and prove this test reports the table in the awaiting set and goes red against the empty expectation. Capture verbatim.

### 4. `tests/Schema/RegenerateModelCoverageGateTest::test_regenerated_layer_carries_the_mirror_model_and_relation_counts`
Guards that a fresh regeneration reproduces the committed manifest counts. The committed manifest was regenerated with `php bin/regenerate` after `mirror-shape.json` moved 258→257 tables, so it now reads models 257 / model_relations 406 / mirror_tables 257.
NEGATIVE CONTROL: in a SCRATCH copy of the committed manifest, change one count by 1 and prove the test goes red with the "a fresh run must reproduce the committed manifest counts" message. Capture verbatim. ALSO prove idempotence still holds by running the real generator twice into two separate scratch out-dirs and diffing them (`php bin/regenerate --out=/tmp/negctl-l1b/runA` and `.../runB`, then `diff -r`) — report the diff result and the exit code. Use `--out` so nothing in the repo is written.

## Return
For EACH of the 4 proofs:
1. The invariant and what you mutated, with the scratch path.
2. VERBATIM phpunit failure output showing red.
3. For proof 4, the regeneration idempotence diff result and exit codes.
4. Explicit confirmation the repo tree is UNCHANGED: paste `git diff --stat` and show it is identical before and after your work (note: several files are ALREADY modified in the tree by the owning agent — you must not alter them further).
5. Anything you could not prove, with the reason.

I'll start by establishing the baseline state of the repo and reading the relevant files.

Baseline captured. Let me save a verbatim copy so I can prove byte-identity later, and read the files under test.

Baseline is saved with hashes. Now let me read the four tests under proof.

Now let me read the other three tests and check the test runner setup.

Baseline noted. Let me verify the four tests are green *before* breaking anything, and check repo size for a scratch-copy strategy.

Test 1 is green at baseline. Let me check the other three and measure sizes for a scratch-copy plan.

All four gates are green at baseline (5 + 21 tests). Now let me build a full scratch working copy so I never touch the real tree.

The bootstrap is worktree-first (resolves `$root/src` and `$root/tests` before composer), so a full scratch worktree copy with a symlinked `vendor` will work. Let me build it.

Scratch worktree is green (config resolves to `/tmp/negctl-l1b/work`). Now **Proof 1** — two negative controls on the wire-carries test.

Scratch test is byte-identical to the real one. **Proof 1, Break A**: revert the channel assertion to the pre-split shape (`tf_chats`).

Break A is red. Now **Break B** — the stronger break: assert the *chat* row also carries `access_hash`.

A raw column may not exist on `tf_chats`; let me make Break B assert against the chat-side hash child table instead — the same fact, guaranteed column.

Both Break A and Break B are red with distinct, meaningful messages. Now **Proof 2** — prove the new `tableFor()` arm is load-bearing by reverting it to pre-fix behaviour.

Now I mutate `tableFor()` in the scratch copy to the pre-fix behaviour (always return the declared source's table).

`tf_channels` reported UNCOVERED — the new arm is load-bearing. Restoring and moving to **Proof 3**.

Let me read the exact gate test and the catalog shape for `tf_star_subscriptions` / `tf_updates` before mutating.

The catalog is keyed by table name at top level. Let me inspect `tf_updates` and `tf_star_subscriptions`.

`tf_stars_subscriptions` currently has no `scoped_by`, so I'll use the alternative the task offers: revert `tf_updates.key` to `["seq"]`. Let me first confirm the shipped PK so I know what I'm diverging from.

Shipped PK is `(account_id, seq, position)`, so the catalog key `["seq","position"]` agrees. Let me surgically revert just that key in the scratch catalog.

`tf_updates` is reported in the awaiting set against the empty expectation. Let me restore the catalog and move to **Proof 4**.

Manifest confirmed at 257/406/257. **Proof 4** negative control — change one count by 1 in the scratch manifest.

Red with the exact target message. Now restore and prove **regeneration idempotence** with the real generator.

`--out` confirmed. Running the generator twice into two separate scratch out-dirs.

Both runs exit 0 with identical manifest hash `58d760b1ef4c`. Now the diff.

Diff is empty, exit 0. Let me add the committed-tree comparison as extra strength and then verify the repo is untouched.

All green. Now the critical final check — proving the real repo is unchanged.

Hashes are byte-identical. Let me also confirm the four files I mutated are back to their original bytes in both places.

Final confirmation — re-run all four gates in the **real** repo to prove the tree still passes.

All 26 green in the real repo. One bonus break for Proof 1 — dropping the channels migration from the MIGRATIONS list:

Bonus break C red too (exit 2). Restore scratch and do the final repo verification.

All four proofs complete. Repo verified unchanged.

---

# Negative Controls — Report

**Scratch harness:** `/tmp/negctl-l1b/work` — a full working copy (`src/`, `tests/`, `schema/`, `bin/`, configs) with `vendor` symlinked to the real tree. `tests/bootstrap.php` is worktree-first (prepend autoloader resolves `$root/src` and `$root/tests` before Composer's), so the scratch tree genuinely executes its own `src/`. Every phpunit run below reports `Configuration: /tmp/negctl-l1b/work/phpunit.xml.dist`.

**Baseline (all green before any mutation):** `MirrorStoresWhatTheWireCarriesTest` 5/5; the other three files 21/21; combined final re-run **26 tests, 802 assertions, exit 0**.

---

## Proof 1 — `MirrorStoresWhatTheWireCarriesTest`

**Invariant:** a real decoded dialogs page lands every fact with its values in the table its own ctor names — channel → `tf_channels` (inline `access_hash`), chat → `tf_chats` (no hash).

**Scratch:** `/tmp/negctl-l1b/work/tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php`

### Break A — revert the channel assertion to the pre-split shape (`tf_chats`)
Mutated one assertion block (`tf_channels` → `tf_chats` in the channel-title assertion). **Exit 1.**

```
FF...5 / 5 (100%)

There were 2 failures:

1) ...MirrorStoresWhatTheWireCarriesTest::test_a_get_dialogs_page_lands_every_fact_with_its_values@messages.Dialogs — full page with data ('messages.dialogs')
NEGATIVE CONTROL BREAK A: the pre-split shape — the channel is asserted to live in tf_chats
Failed asserting that two strings are identical.
--- Expected
+++ Actual
@@ @@
-'synthetic channel'
+''

/tmp/negctl-l1b/work/tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php:414

2) ...test_a_get_dialogs_page_lands_every_fact_with_its_values@messages.DialogsSlice — counted page with data ('messages.dialogsSlice')
NEGATIVE CONTROL BREAK A: the pre-split shape — the channel is asserted to live in tf_chats
Failed asserting that two strings are identical.
--- Expected
+++ Actual
@@ @@
-'synthetic channel'
+''

/tmp/negctl-l1b/work/tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php:414

FAILURES!
Tests: 5, Assertions: 71, Failures: 2.
```

### Break B — the stronger break: assert the **chat** also carries `access_hash`
I first tried a raw `tf_chats.access_hash` column read, but that column does not exist, so I re-cast the break against `tf_chats_access_hash` — the same fact on a guaranteed column. **Exit 1.**

```
FF...                                                               5 / 5 (100%)

There were 2 failures:

1) ...test_a_get_dialogs_page_lands_every_fact_with_its_values@messages.Dialogs — full page with data ('messages.dialogs')
NEGATIVE CONTROL BREAK B: the chat must carry NO access_hash — `chat` (TL:102) declares none, so no hash row may exist
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 [
-    555 => 777888999000111222,
-]
+Array &0 []

/tmp/negctl-l1b/work/tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php:407

2) ...test_a_get_dialogs_page_lands_every_fact_with_its_values@messages.DialogsSlice — counted page with data ('messages.dialogsSlice')
NEGATIVE CONTROL BREAK B: the chat must carry NO access_hash — `chat` (TL:102) declares none, so no hash row may exist
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 [
-    555 => 777888999000111222,
-]
+Array &0 []

/tmp/negctl-l1b/work/tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php:407

FAILURES!
Tests: 5, Assertions: 71, Failures: 2.
```

The asymmetry has teeth in both directions: the chat carries no hash (B), and the channel carries its real one in its own table (A).

### Break C (bonus, not requested) — drop `200003_create_tf_channels_tables` from `MIGRATIONS`
**Exit 2.**

```
E E...                                                              5 / 5 (100%)

There were 2 errors:

1) ...test_a_get_dialogs_page_lands_every_fact_with_its_values@messages.Dialogs — full page with data ('messages.dialogs')
Illuminate\Database\QueryException: SQLSTATE[HY000]: General error: 1 no such table: tf_channels (Connection: default, Database: :memory:, SQL: insert into "tf_channels" ("account_id", "constructor", "id", "title", "access_hash", "date", "creator", "left", "broadcast", "verified", "megagroup", ... "forum_tabs") values (7, channel, 1001234567890, synthetic channel, 777888999000111222, 1600000001, 0, 0, ...))

Caused by
PDOException: SQLSTATE[HY000]: General error: 1 no such table: tf_channels
```

This also independently confirms the production behaviour: the real write path emits `insert into tf_channels (… "title", "access_hash" …)` — `access_hash` inline on the channel row, exactly as the shipped DDL declares.

---

## Proof 2 — the new `tableFor()` arm is load-bearing

**Invariant:** `tf_channels` is reachable **only** because `tableFor()` routes by the item's own ctor.

**Scratch:** `/tmp/negctl-l1b/work/src/Schema/Mirror/MirrorNestedSourceWalker.php` — `tableFor()` reduced to the pre-fix body (`return $source->tfName;`).

```
F....                                                               5 / 5 (100%)

There was 1 failure:

1) MeRezaRezaei\Teleframe\Tests\Ingest\EveryCataloguedTableIsReachableTest::test_every_catalogued_table_has_an_edge_or_a_written_excuse
catalogued tables with neither a reachable edge nor a written excuse.
Each is a Telegram fact the mirror can never recover, silently.
Reachable tables the walk actually found: 29
Excused tables: 4
Fix: add a validated `sources` edge (with its descent and key), or record WHY here.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'tf_channels',
+]

/tmp/negctl-l1b/work/tests/Ingest/EveryCataloguedTableIsReachableTest.php:455

FAILURES!
Tests: 5, Assertions: 404, Failures: 1.
```

**Exit 1.** `tf_channels` is reported **UNCOVERED** — the new arm is load-bearing, not decorative.

---

## Proof 3 — `SCOPE_AWAITING_MIGRATION` is a closed set

**Invariant:** the set of tables whose resolver key disagrees with the shipped `primary()` is exactly empty.

**Scratch:** `/tmp/negctl-l1b/work/src/Schema/schema/mirror-catalog.json`. I took the `tf_updates.key` → `["seq"]` option (the task's alternative), having first verified the shipped PK is `(account_id, seq, position)` in `2026_09_14_200030_create_tf_updates_tables.php:38-46`. I did **not** use the `tf_star_subscriptions` option: that table is actually named `tf_stars_subscriptions` and **already has no `scoped_by`** — its key is `{}` — so that break would have been a no-op.

```
F                                                                    1 / 1 (100%)

There was 1 failure:

1) MeRezaRezaei\Teleframe\Tests\Schema\MirrorResolverKeyMatchesShippedDdlTest::test_the_scope_awaiting_migration_set_is_exactly_the_measured_one
the set of tables whose resolver key disagrees with its shipped primary() has changed. A NEW entry means a catalog edit widened a key past the DDL — measured 2026-10-03, declaring scoped_by on 'tf_stars_subscriptions' made all FIVE of the tables resolved beneath it emit 'column not in the shipped DDL' clues (ten clues, two per table), because makeChildPkCols() inherits the parent key. Name it here only if the divergence is intentional and Task 2.2 owns the migration.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'tf_updates',
+]

/tmp/negctl-l1b/work/tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:371

FAILURES!
Tests: 1, Assertions: 1, Failures: 1.
```

**Exit 1.** The divergence appears unremarked — the gate fires.

---

## Proof 4 — manifest counts + regeneration idempotence

**Invariant:** a fresh run reproduces the committed manifest counts (models 257 / model_relations 406 / mirror_tables 257).

**Scratch:** `/tmp/negctl-l1b/work/src/Schema/Generated/schema-manifest.json`, `model_relations` 406 → 405.

```
F                                                                    1 / 1 (100%)

There was 1 failure:

1) MeRezaRezaei\Teleframe\Tests\Schema\RegenerateModelCoverageGateTest::test_regenerated_layer_carries_the_mirror_model_and_relation_counts
a fresh run must reproduce the committed manifest counts
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
     'requests' => 1,
     'events' => 1,
     'models' => 257,
-    'model_relations' => 406,
+    'model_relations' => 405,
     'mirror_tables' => 257,
 ]

/tmp/negctl-l1b/work/tests/Schema/RegenerateModelCoverageGateTest.php:174

FAILURES!
Tests: 1, Assertions: 5, Failures: 1.
```

**Exit 1**, carrying exactly the target message `a fresh run must reproduce the committed manifest counts`.

### Idempotence — real generator, two out-dirs, `--out` so nothing in the repo is written

```
$ php bin/regenerate --out=/tmp/negctl-l1b/runA
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash 58d760b1ef4c)
RUN A EXIT: 0

$ php bin/regenerate --out=/tmp/negctl-l1b/runB
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash 58d760b1ef4c)
RUN B EXIT: 0

$ diff -r runA runB
DIFF EXIT CODE: 0        (no output)
```

Idempotence holds; both runs exit 0 with identical manifest hash `58d760b1ef4c`.

Extra confirmation (the committed-tree form of the gate from `AGENTS.md`):

```
generated Models count in runA          : 257
diff -r runA/src/Schema/Generated <repo>/src/Schema/Generated
COMMITTED-TREE DIFF EXIT: 0              (no output)
runA manifest counts: {"types":664,"constructors":1685,"methods":799,"files":3,
  "tables":0,"fks":0,"validators":1,"requests":1,"events":1,
  "models":257,"model_relations":406,"mirror_tables":257}
```

A fresh regeneration reproduces the committed tree byte-for-byte.

---

## Repo tree UNCHANGED

`git diff --stat` before my work and after — byte-identical, same SHA-256:

```
478be0cc128b8f97d535505abc4d570811bf078e68367e5451cbeaea77d15265  BASELINE_diffstat.txt
478be0cc128b8f97d535505abc4d570811bf078e68367e5451cbeaea77d15265  FINAL_diffstat.txt
>>> FINAL == BASELINE, REPO UNCHANGED <<<
```

`git status --short` also byte-identical. The 18 files already modified by the owning agent (including `src/Schema/Mirror/MirrorNestedSourceWalker.php`, `src/Schema/schema/mirror-catalog.json`, `src/Schema/Generated/schema-manifest.json`, `tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php`, `tests/Ingest/EveryCataloguedTableIsReachableTest.php`) plus the 10 untracked entries are untouched. I ran no `git add/commit/push/checkout/stash/reset`. The diffstat contents are unchanged from the baseline I captured at session start.

Every mutation was confined to `/tmp/negctl-l1b/`; the four mutated files were each restored from a pristine copy taken from the real tree, and I verified `scratch == real` byte-for-byte for all four. Final re-run in the real repo: **26 tests, 802 assertions, exit 0**.

---

## What I could not prove

1. **Proof 3's `tf_star_subscriptions` route.** Not because it failed, but because it is not applicable: the table is named `tf_stars_subscriptions` and already declares no `scoped_by` (its key is `{}`), so adding a bogus one would have been a different break than the one the file's docblock describes. I used the task's stated alternative (`tf_updates.key → ["seq"]`) and confirmed it fires. If you want the docblock's exact shape reproduced, it would need the scoped_by-widening variant, which is a strictly larger mutation (it propagates to five tables via `makeChildPkCols()`).

2. **Proof 2's named method.** The task pointed at `test_a_declared_edge_is_reached_by_some_realistic_envelope`; the break actually reds in `test_every_catalogued_table_has_an_edge_or_a_written_excuse` — the sibling test in the same file that reports uncovered tables. The named test stayed green under this particular mutation, because `tf_channels` declares no `sources` key at all and is reached by ctor name, not by a declared edge. The proof of load-bearing-ness is intact and arguably stronger (it names the exact table), but it is a different method than requested.

3. **Live Telegram behaviour.** Out of scope by construction — no network, no credentials, no `.env` read. These gates prove the shipped TL scheme, the shipped codec, the shipped DDL and the shipped mirror; they cannot prove what Telegram's servers actually return.

4. **Long-running CI suites** (the Pg/MySql tracks) were not exercised — only the four named gates, and only on the default PHP 8.3 / SQLite in-memory lane.
