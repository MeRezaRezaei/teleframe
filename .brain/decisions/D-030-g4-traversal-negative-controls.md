# D-030 — G4 behavioural traversal proof: three relations READ BACK on real MySQL, and each one has been seen RED

- **Lane:** `g4-traversal` (L1), child of the G orchestrator
- **Date:** 2026-10-11
- **Status:** decided and landed (uncommitted — the integrator stages)
- **Supersedes nothing.** Next free number in `.brain/decisions/`.

---

## 1. The decision

**Add ONE new file, `tests/MySql/RelationGraphTraversesOnMysqlTest.php`, containing
three traversal tests plus one harness-contract test, and prove each traversal test
fails when its relation is broken.**

The alternatives were rejected on evidence, not taste:

| option | why not |
| --- | --- |
| widen `EveryForeignKeyIsReachableThroughARelationTest`'s `MODEL_DIRECTORIES` to include `src/Schema/Generated/Models/` | it would flip 36 keys from "open" to "reachable" and is a **real** finding — but it is a change to another lane's gate, and it is a COUNT gate. Widening it proves 36 more declarations are visible; it still proves no relation returns a row. Out of scope for G4, and **reported** in §5 rather than fixed here. |
| add a fourth test walking `tf_messages` end to end | `tf_messages` has 22 columns and a `(account_id, peer_type, peer_id, id)` key; the fixture cost is high and every extra NOT NULL column is a chance for a fixture failure to be misread as a relation failure. `tf_bot_infos` carries the same proof with four rows. |
| reuse `AnUpdateIsReadableBackThroughItsRelationsTest` on MySQL | it is a **sqlite** ingest-lane test (`IngestTestCase`). It proves the chain on the default engine; the point of G4 is that the answer can differ per engine (MySQL rejects FKs sqlite accepts — 3780, 6125, 1059, 1170). |

## 2. What each test proves, and the silent failure it catches

| test | relation | silent failure it is the only gate for |
| --- | --- | --- |
| `test_a_declared_hasOne_and_its_belongsTo_return_the_row_that_was_written` | `TfBotInfo::userId()` ⇄ `TfBotInfoUserId::botInfo()` | a `hasOne` declared against a column the row does not carry, or on a key that cannot match. Returns `null`, indistinguishable from "no row". |
| `test_a_declared_hasMany_returns_exactly_its_own_children_and_no_other_parents` | `TfBotInfo::commands()` | the collection gaining a **sibling parent's** or **another tenant's** rows. That is the cross-tenant-data failure: it renders, with the wrong rows, and throws nothing. |
| `test_a_relation_the_static_gate_leaves_open_still_traverses_and_stays_in_its_tenant` | `TfTodoLists::todoListsTitle()` ⇄ `TfTodoListsTitle::todoLists()` | the same cross-tenant read, on a key the static gates are **structurally unable** to comment on (§3). |

The fourth test, `test_no_account_context_is_filtering_the_decoys_away`, exists because
without it the two cross-tenant assertions would be green for the wrong reason:
`AccountScope` is a global scope that is a documented **no-op** with no
`AccountContext`, and `MySqlTestCase` binds no `config`, so
`AccountContext::configDefault()` returns null. If a context WERE active the scope
would filter the decoys away before any relation could return one. That test pins the
harness precondition, so the leak assertions are attributable to the RELATION.

## 3. The third test is a relation the reachability gate files as DELIBERATELY OPEN

`EveryForeignKeyIsReachableThroughARelationTest` cannot see this relation:

- the parent `tf_todo_lists` is in its `PARENTS_WITHOUT_TL_PROVENANCE` set, and
- its `MODEL_DIRECTORIES` (`:1176-1181`) does not include
  `src/Schema/Generated/Models/`, where BOTH sides are declared —
  `TfTodoLists::todoListsTitle()` at `TfTodoLists.php:64` and
  `TfTodoListsTitle::todoLists()` at `TfTodoListsTitle.php:59`.

So "deliberately open" there is a statement about what the gate RECOGNISES, not about
what is declared. Decided here by reading a row back.

**The honest limit, recorded rather than left to be discovered:** this proves the
RELATION TRAVERSES GIVEN A ROW. It does **not** prove any writer produces such a row —
`2026_09_14_200050_create_tf_misc_tables.php:166-170` records that
`tf_todo_lists_title` is unreachable from the wire because the parent's `todo_list_id`
is synthetic and unfillable. A relation that works on a row nothing writes is still a
relation that works, and it is still the only evidence obtainable about this key.

## 4. THE NEGATIVE CONTROLS — verbatim, both halves

Method: a `/tmp/g4-neg/` copy of `src/Teleframe/Mirror/Models/` and
`src/Schema/Generated/Models/`, plus a bootstrap that prepends an autoloader
resolving exactly those two namespaces to the scratch copies. The **unmodified** test
file in `tests/` runs against the **broken** relation. The break is in the RELATION,
never in the test — breaking the test would prove nothing about the test.

```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_g4_trav \
  php vendor/bin/phpunit --bootstrap /tmp/g4-neg/bootstrap.php \
  --no-configuration tests/MySql/RelationGraphTraversesOnMysqlTest.php
```

### A — hasOne keyed on a column that cannot match

`TfBotInfo::userId()` → `return $this->hasOne(TfBotInfoUserId::class, 'user_id', 'account_id');`

```
F...                                                                4 / 4 (100%)

There was 1 failure:

1) MeRezaRezaei\Teleframe\Tests\MySql\RelationGraphTraversesOnMysqlTest::test_a_declared_has_one_and_its_belongs_to_return_the_row_that_was_written
TfBotInfo::userId() returned no row. The row exists (proved above), so the relation is broken — which is indistinguishable from "no row" for every caller in src/.
Failed asserting that null is not null.

/home/me/Documents/projects/teleframe/tests/MySql/RelationGraphTraversesOnMysqlTest.php:210

FAILURES!
Tests: 4, Assertions: 24, Failures: 1.
```

### B — hasMany with the tenant leg dropped (cross-tenant leak)

`TfBotInfo::commands()` → `new HasMany(TfBotInfoCommand::query(), $this, 'id', 'id')`,
bypassing the trait's leg pinning.

```
.F..                                                                4 / 4 (100%)

There was 1 failure:

1) MeRezaRezaei\Teleframe\Tests\MySql\RelationGraphTraversesOnMysqlTest::test_a_declared_has_many_returns_exactly_its_own_children_and_no_other_parents
the hasMany returned rows that are not exactly this parent's three. A sibling under the SAME tenant or a row under the OTHER tenant has leaked in.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
 Array &0 [
     0 => 'about',
-    1 => 'help',
-    2 => 'start',
+    1 => 'decoy-tenant-b',
+    2 => 'help',
+    3 => 'start',
 ]

/home/me/Documents/projects/teleframe/tests/MySql/RelationGraphTraversesOnMysqlTest.php:312

FAILURES!
Tests: 4, Assertions: 22, Failures: 1.
```

The cross-tenant row `decoy-tenant-b` is in the collection, with **no error anywhere**.
A count assertion would have passed; a `not-null` assertion would have passed.

### C — the deliberately-open relation with the tenant leg dropped

`TfTodoLists::todoListsTitle()` → `new HasMany(TfTodoListsTitle::query(), $this, 'todo_list_id', 'todo_list_id')`

```
..F.                                                                4 / 4 (100%)

There was 1 failure:

1) MeRezaRezaei\Teleframe\Tests\MySql\RelationGraphTraversesOnMysqlTest::test_a_relation_the_static_gate_leaves_open_still_traverses_and_stays_in_its_tenant
the open-keyed relation returned the OTHER tenant's title. It resolved to something, which is why a count- or not-null assertion would have passed.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
 Array &0 [
     0 => 'tenant-a-list',
+    1 => 'tenant-b-list',
 ]

/home/me/Documents/projects/teleframe/tests/MySql/RelationGraphTraversesOnMysqlTest.php:398

FAILURES!
Tests: 4, Assertions: 26, Failures: 1.
```

Each control fails **exactly one** test and leaves the other three green, so each is
attributable to its own break rather than to a broken harness.

## 5. Findings REPORTED, not fixed

1. **`EveryForeignKeyIsReachableThroughARelationTest`'s `MODEL_DIRECTORIES`
   (`:1176-1181`) omits `src/Schema/Generated/Models/`.** Measured by the L2 research
   lane: re-running the gate's own `reachability()` predicate over the wider relation
   index flips **36 of 293** "deliberately open" keys to reachable. The remaining 257
   are the D-028 credential-vault keys and are genuinely uncovered. Not fixed here —
   it is another lane's gate, and widening it is a scope decision.
2. **The same test's docblock numbers are stale.** Live output is `REACHABLE 167 of 460
   foreign-key constraints (764 legs). DELIBERATELY OPEN: 293 key(s) across 14
   parent(s)`. The task brief quoted 165 / 476 / 310; the docblocks at `:207`, `:238`,
   `:292` print a per-parent breakdown that no longer matches. `OPEN_KEY_BUDGET` is
   `310` (`:198`) and is a CEILING, currently green at 293.
3. **`tf_todo_lists_title` carries a `text` column the create migration does not
   declare** — added by `2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php`
   and made NOT NULL by `2026_10_10_000200_require_tf_todo_lists_title_text.php`.
   Found the honest way: the fixture was written from the create migration and the
   insert was refused with MySQL error **1364 "Field 'text' doesn't have a default
   value"**. Corrected by reading `information_schema.COLUMNS` off the engine. This is
   a fixture bug, not a repository defect.

## 6. A QUIET WRONG ANSWER THIS TEST ITSELF CONTAINED

The first draft of test 2 called `$collection->first()` and then `$collection->pluck()`
on the **same** `HasMany`. A relation shares one builder, so the `limit 1` the first
call applied silently narrowed the second: the collection reported **one** row
(`['start']`) where three had been written, and the run was red for no visible reason.

Fixed by fetching once (`->get()`) and asserting on that one value — which is also why
the final test asserts the exact SET rather than the size. This is the same failure
class the file exists to rule out, one level down, and it is recorded here rather than
quietly corrected.

## 7. What this decision would be falsified by

- If a future migration re-parents `tf_todo_lists_title` onto a table the gate DOES scan,
  this test's premise (§3) expires — it should then be moved out of the "gate leaves
  this open" framing, though the traversal assertion itself stays valid.
- If a writer is ever added that fills `tf_todo_lists_title`, the honest limit in §3
  lifts and the test should say so in its docblock.