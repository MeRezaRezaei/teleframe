# D-022 — `tf_messages_service` is a SIBLING of `tf_messages`, not a child: drop the constraint, never fabricate the parent

- **Lane:** `SVC-FK` (L1), child of the `teleframe-L0-v2resume` L0 orchestrator
- **Date:** 2026-10-05
- **Status:** decided and landed (uncommitted — the integrator commits)
- **Supersedes nothing.** Extends `D-022` in `docs/decisions.md`? **No** — the L0's
  `D-022` is *"the FK pragma was silently off in the ingest harness"*; this file
  takes the next free number in `.brain/decisions/` and is titled distinctly.

---

## 1. The decision

**A — drop the false foreign key. Do NOT write the parent row to satisfy it.**

`src/Laravel/Migrations/2026_10_04_001200_drop_false_sibling_foreign_keys.php`
drops `tf_messages_service → tf_messages`, and
`MirrorRelationPlan::reflect()` refuses to derive that edge at all.

## 2. What it does to the DATA — the whole point

Two fixes were on the table. Both make the suite green. They are not the same act.

| | **A — drop the constraint (chosen)** | **B — write the `tf_messages` anchor row** |
| --- | --- | --- |
| the `messageService` row | lands in `tf_messages_service` | lands in `tf_messages_service` **and** a phantom `tf_messages` row |
| what the mirror claims | one service message, which is what arrived | a service message **and a content message of that id in that peer** |
| `MessagesUnion` on read-back | returns the service message | returns a **phantom content message** for every read receipt in the account's history |
| a dropped row is | **absent** — visible, countable, repairable by a re-run of `teleframe:backfill` over the pts range | **present and indistinguishable from truth** |
| can a later pass tell it apart? | yes — the row is not there | **no** |

A service message IS the message. `messageService#7a800e0a` carries its own `id`
and its own `peer_id` and references no other message, so there is no content
message behind it for the anchor row to stand for. Option B does not make the
constraint true; it makes the *data* false so the *constraint* reads true.

That is the repo's own existing rule, in two places:

- `MirrorFactWriter`'s class docblock — never a fabricated key;
- `tests/Schema/Mirror/FabricatedMediaKeyTest.php::test_a_null_pk_column_never_becomes_a_fabricated_key`.

And it is the worse failure in the operator's own terms: *"whatever comes to the
system can't be a surprise of relational data."* A fabricated parent row is
exactly a surprise of relational data, and it is worse than the silent drop,
because the drop announces itself and the fabrication does not.

**The cost of A, stated rather than discovered:** service messages that were lost
while the constraint was live stay lost until a backfill re-reads them. That is a
repair with an owner and a command, not a lie with neither.

## 3. The evidence the decision rests on

### 3.1 RED, measured in this lane, SQLite, FK enforcement ON

```
timeout -k 5 900 vendor/bin/phpunit --no-coverage \
    tests/Ingest/ServiceMessageIsNotAChildOfMessagesTest.php
```

| measurement                                            | value |
|--------------------------------------------------------|-------|
| a real `messageService#7a800e0a` payload written      | **0 rows** |
| rows in `tf_messages`                                   | 0      |
| rows in `tf_messages_service`                           | 0      |
| `tf_messages_service_from_id` (its own child)           | 0      |
| the engine's refusal                                    | `SQLSTATE[23000] … 19 FOREIGN KEY constraint failed` |

Two distinct loss shapes, both measured, and the difference matters for triage:

- **`UpdateIngestor::ingest()`** writes the parent with a bare
  `DB::table($table)->updateOrInsert(...)` (`UpdateIngestor.php:607`), so the FK
  violation **raises** and takes the enclosing `DB::transaction` with it. A
  service message arriving on the nested route (`updateNewMessage.message`)
  therefore rolls back the `tf_updates` fact row and all 17 of its children.
- **The bus seam** (`MirrorIngesterFactory::build()` → `MirrorFactWriter::write()`)
  **catches** it into `fkClues` and reports `inserted: 0`. That is the operator's
  named failure signal firing on ordinary traffic.

The catch is CORRECT as a mechanism — it is the only enforcement available for
the polymorphic peer pair. The outcome was wrong because the constraint it fired
on was never true.

### 3.2 GREEN, the operator's criterion in one assertion

`tests/Ingest/ServiceMessageIsNotAChildOfMessagesTest.php`, 7 tests / 30
assertions, `OK`:

| step                                     | `inserted` | `fkClues` | rows held |
|------------------------------------------|------------|-----------|-----------|
| the service message, first delivery      | ≥ 1        | **0**     | 1         |
| the same payload, delivered twice more   | —          | 0         | **1** (not 2, not 3) |
| its decomposed child `_from_id`          | —          | 0         | 1         |
| `tf_messages`                             | —          | —         | **0** |

Re-delivery is asserted **three** times, not twice, because "it lands the second
time" is satisfied by an append-only writer and "it holds one row" by a writer
that refuses the second. Three deliveries separate those.

### 3.3 THE CONTROL HALF — the tenant FK is still enforced on that same path

The same writer, the same table, the same row shape, under an `account_id` with no
`telegram_accounts` parent:

- `inserted` is **0**;
- `fkClues` has **exactly 1** entry — refused AND still caught, because removing
  the catch would trade a silent drop for an un-ingestible update;
- the row is **not held**;
- the raw query path with nothing catching **raises** `QueryException` naming
  FOREIGN KEY.

Without this half, "it lands now" is unfalsifiable: dropping the one false
constraint and dropping every constraint produce the same green.

### 3.4 The six TRUE constraints are untouched

`tf_messages_service_from_id`, `_saved_peer_id`, `_reply_to`, `_reactions`,
`_ttl_period` and `tf_messages_service_action` each keep a constraint to
`tf_messages_service`, asserted in both files and discovered from the live schema
by name prefix. Each is decomposed from a service row the SAME payload writes, so
their parent always resolves. A "drop the whole family" fix would have removed six
real constraints and left six silent gaps — which is why the half is a gate and
not a hope.

## 4. The hand-check: what `messageService` IS on the wire

`src/Schema/schema/sources/api.tl:125`, read by hand:

```
messageService#7a800e0a flags:# out:flags.1?true mentioned:flags.4?true
media_unread:flags.5?true reactions_are_possible:flags.9?true
silent:flags.13?true post:flags.14?true legacy:flags.19?true id:int
from_id:flags.8?Peer peer_id:Peer saved_peer_id:flags.28?Peer
reply_to:flags.3?MessageReplyHeader date:int action:MessageAction
reactions:flags.20?MessageReactions ttl_period:flags.25?int = Message;
```

**Why it has no parent message:**

1. It is a **member of the `Message` UNION** (`= Message`), a **peer** of
   `message#7600b9d3` and `messageEmpty` — not a subtype of either. A union member
   is not derived from another member.
2. It carries **its own `id:int` and its own `peer_id:Peer`**. Identity is
   self-contained. Nothing in the body names another message row.
3. Its only back-reference is `reply_to:MessageReplyHeader`, which carries a
   `reply_to_msg_id` **integer** plus a decomposed `{type,id}` peer pair — an
   identifier, not an in-band reference. That is exactly why the shipped
   `tf_messages_service_reply_to` child is DECOMPOSED rather than FK'd, and why
   `MirrorRelationPlan` reports 8 relations as polymorphic instead of
   constraining them.
4. `MirrorCtorSplitter` states it in code: *"Message and MessageService are
   disjoint constructor variants and must not share one table"*. It SPLITS
   `messageService` out of the merged `tf_messages` catalog entry and removes it
   from `tf_messages['ctors']`. A table produced by splitting one constructor out
   of another is a **sibling**.
5. The write path agrees, in the one place that decides where a message goes:
   `$table = self::MESSAGE_TABLES[$ctor] ?? 'tf_messages'` with
   `MESSAGE_TABLES = ['messageService' => 'tf_messages_service']` — EXCLUSIVE. No
   `tf_messages` row is written for this constructor, on any input, ever.

And the DDL hid the defect perfectly: both tables carry the **identical** primary
key `(account_id, peer_type, peer_id, id)` — MEASURED — so the constraint was
writable and looked reasonable.

## 5. Stopping the derivation from re-inventing the relation

This is the part that makes the fix durable rather than cosmetic. Dropping the
FK alone leaves `MirrorRelationPlan` still deriving the edge, so it reappears in
the anti-rot gate's population and the next regeneration writes it back.

**`000800`'s own docblock already records this class as known, not a one-off:**
its `REFUSED` list declines one edge of this shape for a *sibling* table and calls
it *"a DEFECT in `MirrorRelationPlan`'s leg derivation"*, and its
`familyRelations()` filter says the refusal *"holds only by ACCIDENT"*. So the
right fix is in the derivation.

### 5.1 The rule

**Two SUBJECT ROWS cannot be parent and child.** A subject row is a table the
catalog routes a top-level TL constructor to: written straight from its own
decoded payload node. Two subject rows have two independent origins and no
payload ever produces both, so the edge between them has no parent row to resolve
to, on any input, ever.

`MirrorRelationPlan::sibling()` is a new, **reported** population — a refusal is
never a silent skip, and every entry carries the constructor it was split out of
plus the reason.

### 5.2 Why the catalog and NOT the DDL

The tempting alternative is a shape rule: two tables with identical keys, or a
child that adds no column. Both are dead, and the reason is the defect itself —
`tf_messages_service` and `tf_messages` **ARE** keyed identically, which is
precisely why the name-prefix rule misreads them and why a legal-looking
constraint was writable.

Measured on this tree: **every one of the 207** derived relations has a child whose
columns are all present in the parent. That predicate separates **nothing**. The
DDL genuinely cannot tell a subject row from a decomposed child. The catalog can,
because it knows which table a constructor routes to.

### 5.3 Why a null catalog must NOT disable the rule

All thirteen shipped FK-family migrations call
`MirrorRelationPlan::fromConnection($connection)` with **no catalog**. Under the
old contract a null meant "the DDL is the whole population" — true for the three
populations, no longer true for this one. Honouring the null as "no sibling
detection" would leave all thirteen one regeneration away from writing the false
constraint again, which is the defect this population exists to end.

So a null is resolved from the committed artifact
(`MirrorRelationPlan::resolvedCatalog()`), loaded once per process.
**MEASURED cost:** `parse api_full.tl: 0.044s / load catalog: 0.004s / total:
0.048s`. A missing artifact **throws** rather than degrading to "no sibling
detection", because degrading IS the silent re-invention of the bug.

### 5.4 MEASURED blast radius — once, not assumed

| measurement                        | before | after |
|------------------------------------|-------:|------:|
| `singleParent`                     | 207    | **206** |
| `sibling` (refused)                | 0      | **1**   |
| `polymorphic`                      | 8      | 8      |
| `unconstrained`                    | 0      | 0      |
| relations removed                  | —      | **1**  |
| relations APPEARED                 | —      | **0**  |

One removed, none appeared. Both directions are asserted on every run by
`tests/Schema/Mirror/TfMessagesServiceIsNotAChildTest.php` — including
`singleParent + sibling === 207`, because both a spurious removal and a dropped
refusal are silent otherwise.

**A fresh install now creates nothing to drop**: `000800` filters
`singleParent()`, and the edge is no longer in it. MEASURED by executing the whole
54-file dial on the fixed tree — `tf_messages_service` comes out carrying ONE
foreign key, the tenant one. `001200` therefore only does work on an install that
already ran `000800`, which is exactly the broken population, and it is idempotent
elsewhere.

## 6. Alternatives considered and rejected

| alternative | why rejected |
| --- | --- |
| **B — write the `tf_messages` anchor row** | fabricates mirror data; §2. |
| **Drop only the FK, leave the derivation** | one regeneration from re-introducing it; §5. |
| **Add `tf_messages_service` to `000800`'s `REFUSED` list** | `000800` is committed and long since applied — an in-place edit never runs again. A refusal there is also *accidental*, by that file's own admission. |
| **Rename the table** (drop the `_service` suffix) | changes the model's table, every query, and `MessagesUnion`'s pair. Enormous blast radius for a constraint that was simply wrong. |
| **Relax the FK to `MATCH SIMPLE` / make the parent optional** | SQLite and MySQL still require a parent row to exist. A nullable leg would make the constraint *vacuous* — the 3780-refusal trick this repo has already rejected for reading as enforced when it is not. |
| **Populate `tf_messages` for real service messages** | that IS option B. |

## 7. What would make this decision wrong

1. **A wire change** giving `messageService` a back-reference to a real
   `tf_messages` row. Watch: a new `message*` param of type `Message` appearing in
   `api.tl`. `tf_messages_service_is_not_a_child_test` fails loudly if the catalog
   stops splitting the constructor out.
2. **A second write path that DOES write a `tf_messages` row for
   `messageService`.** Then the edge becomes real and the constraint should come
   back. The gate asserts the row count is 0 on every ingest, so this is caught at
   the point it happens rather than after.
3. **A different writer reaching the service surface outside the ctor route.** The
   rule is derived from the catalog's ctor→table mapping, so a writer that ignores
   that mapping would not be seen by the derivation — only by the row-count arms.

## 8. Provenance

- Wire: `src/Schema/schema/sources/api.tl:125` (`messageService#7a800e0a`)
- Splitter: `src/Schema/Mirror/MirrorCtorSplitter.php` (class docblock, `apply()`)
- Route: `src/Teleframe/Ingest/UpdateIngestor.php` (`MESSAGE_TABLES`, `writeMessage()`)
- Bad constraint: `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php`
  (`messageLink()`, `familyRelations()` — name-prefix membership)
- Catch that hid it: `src/Schema/Mirror/MirrorFactWriter.php` (`catch (QueryException)`,
  FOREIGN KEY arm → `fkClues`)
- Anti-rule: `tests/Schema/Mirror/FabricatedMediaKeyTest.php::test_a_null_pk_column_never_becomes_a_fabricated_key`
- Gates: `tests/Ingest/ServiceMessageIsNotAChildOfMessagesTest.php` (7 tests / 30 assertions),
  `tests/Schema/Mirror/TfMessagesServiceIsNotAChildTest.php` (5 tests / 36 assertions),
  `tests/MySql/DropFalseSiblingForeignKeyOnMysqlTest.php` (**written, NOT run** — `MYSQL-ONE` owns MySQL)