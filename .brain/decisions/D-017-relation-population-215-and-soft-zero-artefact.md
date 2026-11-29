# D-017 — the relation population is 215 declared edges, and the graph's `soft 0` is an artefact of the tenant FK

**Level:** L1 (`mirror-relation-plan`), 2026-10-04
**Lane:** Phase 4 / Task 4.1 of `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`

Four decisions the plan did not make, each forced by a measurement. Every number below was
measured in this lane, on this tree, with the command shown. D-016.3 recorded the same
`nestedSources()` API mismatch independently for the endpoint lane; it is cross-referenced
rather than repeated.

## D-017.1 — `soft 0` in the committed relation graph is an ARTEFACT, and it reads like "nothing left to do"

**The committed graph says** (`docs/schema/mirror-relation-graph.md:41`, regenerated at
`45b2d4c8`, i.e. on the clean tree WITH the 265 tenant FKs):

```
| relations by link kind | fk 266 · soft 0 · root 4 |
```

**Measured cause.** `bin/generate-relation-graph.php`'s `relationFor()` returns ONE relation
per table and takes the FIRST foreign key it finds:

```php
if ($subjectForeignKeys !== []) {
    $fk = $subjectForeignKeys[0];
    return ['parent' => $fk['table'], ...];   // never reaches the soft branch
}
```

After Phase 0 every one of the 265 `tf_*` tables carries a tenant FK to
`telegram_accounts`, so `relationFor()` returns at line ~205 for all of them and the `soft`
branch at line ~215 is DEAD CODE on this tree. `soft 0` therefore measures "the tenant FK is
first in the list", not "every intra-mirror relation is enforced".

Confirmed by reflection over the same executed DDL:

```
$ timeout -k 5 200 php /tmp/mrp/measure.php
TABLES 270 MIRROR 266
MIRROR nonTenantFK=48 tenantOnlyFK=217 noFK=1
```

48 mirror tables carry a NON-tenant constraint, 217 carry only the tenant one, and 1
(`tf_accounts`) carries none — it has no `account_id` column at all, so it structurally
cannot carry a tenant FK and is not an obligation. So the tenant FK masks 217 tables' real
intra-mirror edges, and the graph cannot see them.

**Decision:** `MirrorRelationPlan` derives edges from the DDL by the same prefix + PK-coverage
rule, applied AFTER ignoring the tenant FK. It does not read the graph's `link` column, and
it does not reuse `relationFor()`'s first-FK shortcut. The graph generator itself is NOT
changed here — it is a generated artefact owned by `bin/generate-relation-graph.php`, and
rewriting its relation model is a separate concern from deriving the FK-able plan. What IS
done here is that `EveryFkableRelationHasAConstraintTest`'s docblock records the artefact, so
the next reader of `soft 0` is told it does not mean what it looks like.

## D-017.2 — the declared-edge source is the executed DDL, not `MirrorCatalog::nestedSources()`

**The plan's sketch** iterates `$catalog->nestedSources()` as `$parentCtor => $sources`, reads
each entry as an array with `'tl'` / `'tf'` keys, and calls `$catalog->tableForCtor()` /
`$catalog->has()`.

**Measured reality** (`src/Schema/Mirror/MirrorCatalog.php:897`):

```
$ php -r '… MirrorCatalog::load(SchemaArtifacts::path("mirror-catalog.json"), TlParser::parseFile(SchemaArtifacts::source("api_full.tl"))) …'
TABLES 37
NESTED_SOURCES_FLAT 32
  AttachMenuBots.bots → tf_attach_menu_bots | parentCtors=attachMenuBots | vector=1
  UserFull.bot_info → tf_bot_infos | parentCtors=userFull | vector=0
```

Three separate mismatches:

1. `nestedSources()` returns a **flat `list<MirrorNestedSource>`**, de-duplicated by
   `describe()` — not a `parentCtor => sources` map. Confirmed independently by D-016.3.
2. Entries are **objects** (`$source->tfName`, `$source->parentTlType`, `$source->field`),
   not arrays with `'tl'` / `'tf'` keys. (`src/Schema/Mirror/MirrorNestedSource.php`)
3. The population is **32 declared nested sources over 37 catalog tables**, against **266
   `tf_*` tables** in the shipped DDL. The catalog is the curated dial, not the whole mirror;
   the DDL is where the other ~229 tables live.

**Decision:** the edge population is derived from the **executed shipped DDL** (table-name
prefix + primary-key coverage, exactly the rule `relationFor()`'s soft branch documents),
and `MirrorCatalog` is consulted only for what it alone knows — which of the derived `tf_*`
tables the catalog actually declares, and the nested-source declarations it carries. A nested
source is a REACHABILITY declaration ("this object only ever arrives inside that field"), not
a parent-child FK edge, so folding it into the FK population would be a category error; it is
surfaced on the relation instead. This is why the constructor still takes a `MirrorCatalog`:
it gates the population on real declarations rather than on every `tf_*` name that happens to
exist.

**Alternatives considered:** (a) use `nestedSources()` as the plan sketched — yields 32
relations, which is 8% of the real population, and would have declared the phase nearly
finished; (b) drop the catalog entirely and take all 266 `tf_*` tables — over-broad, because
a table the catalog does not declare has no declared parent at all. (a) understates the
obligation and (b) invents edges; the chosen middle keeps both the catalog's authority and the
DDL's completeness.

## D-017.3 — a polymorphic relation is one whose legs carry `{base}_type`/`{base}_id` AND lack the parent's own `id`

**The plan's rule** is `isPolymorphic()`: true if any `*_type` / `constructor` column of the
parent appears among the candidate legs. On this tree that classifies **215 of 215** edges as
polymorphic, because `account_id`-scoped tables carry a `peer_type` or `owner_type` column in
their key routinely. A population where every member is exempt is not a classification.

**Measured:**

```
$ timeout -k 5 200 php /tmp/mrp/m2.php
POLY_TABLES 67
TABLES_WITH_TYPE_IN_PK 53
  e.g. tf_dialogs, tf_dialogs_draft, tf_dialogs_folder, …, tf_message_search
tf_dialogs PK account_id,peer_type,peer_id
tf_messages PK account_id,peer_type,peer_id,id
tf_messages_replies PK account_id,peer_type,peer_id,id
```

`tf_messages_replies` is a child of `tf_messages` over `(account_id, peer_type, peer_id, id)`
— and it is **NOT** polymorphic: the legs include the parent's own `id`, so they resolve to
exactly one parent row. `tf_dialogs_draft` at `(account_id, peer_type, peer_id)` **is**: the
`peer_id` resolves across `tf_users` / `tf_chats` / `tf_channels` on the `peer_type` int, so
one constraint cannot branch. The discriminator is precisely whether the leg set can single out
one parent row.

**Decision:** polymorphic ⟺ the legs contain a `{base}_type` + `{base}_id` sibling pair **and**
do not contain the parent's own `id`. **Measured: 8 polymorphic, 207 singleParent,
0 unconstrained.** `tf_peers` does not exist yet (`isset = n`) — it is Task 4.3, and its
absence is why these 8 are unenforced rather than merely un-derivable.

## D-017.4 — `candidateLegs()` intersects EVERY parent column, so it can never return `[]`, and `unconstrained` is therefore structurally 0

**The plan's sketch** builds legs by intersecting *all* parent columns with the child's
columns. A child that shares at least one column with its parent — and a parent and child in
the same family always share `account_id` — therefore always yields at least one leg. The
`unconstrained` population could not be non-empty even if the schema were badly keyed, which
makes it a branch that cannot fire.

**Decision:** the plan's intersection is kept as the FALLBACK, but the PRIMARY leg set is the
parent's **primary-key columns** (which is what a FOREIGN KEY must reference, and what makes
the relation enforceable rather than merely joinable). `unconstrained` is reserved for a child
whose parent's key columns do not survive the check. **Measured: 0** — every one of the 215
derived edges has its parent's key columns present, so `unconstrained` is empty on this tree.
The gate asserts the zero AND asserts that any future member names its keying gap, so the
branch is armed rather than merely unreachable.

**Why this matters for Task 4.2, and it is the plan's own Step 3 trap:** if a future relation
lands in `unconstrained`, the fix is a keying task of its own, never widening a parent key to
make a constraint fit. A widened parent with unwidened children produces children whose `id`
resolves to no parent row, which `docs/verbatim-goals.md` Cycle 44 records as the exact trap
reasoned about on `tf_messages`.

## D-017.5 — the catalog does NOT gate the population, because gating it collapses 215 edges to 1

**I implemented the population filter first, and measured what it cost.** Gating edges on
`MirrorCatalog::has($child) || in nestedSources()` — the reading D-017.2 originally argued for —
produced:

```
COUNTS {"singleParent":1,"polymorphic":0,"unconstrained":0}
```

**Measured cause.** The catalog holds 37 tables; the union with its nested sources is the same
37 (nested sources name tables already in the catalog). The DDL holds 266 `tf_*` tables. So
gating on the catalog keeps 37 of 266 and the prefix rule finds exactly **one** edge inside
them. Every one of the other 214 real edges was silently dropped, and the phase would have
reported "1 relation to do" while 165 constraints are missing.

**Decision:** the catalog ANNOTATES and never filters. `nestedSourceDeclaring()` attaches a
reachability note to a relation's `reason` when the catalog says something the DDL cannot —
that this child only ever arrives inside a named parent field, which is a different fact from
the one its key columns prove. The population stays the DDL's.

**This is D-017.2's own stated principle applied against its first draft:** a narrower
population is a smaller obligation. Choosing (a) — `nestedSources()` as the edge list — was
already rejected as 8% of the real population; gating on `has()` is the same error wearing a
different hat, and it is the one the plan's Global Constraints forbid by name ("DO NOT narrow
the population to make the numbers tidy: a narrower population is a smaller obligation"). The
gate would have been green and guarding 0.5% of the phase.

## D-017.6 — legs are the PARENT'S KEY, not the child's, and that correction moved the count 175 → 165

**The RED step measured 175**, deriving legs from the child's primary key. Implementing the
class properly surfaced that ten relations have a child key that is a strict SUPERSET of the
parent's:

```
CHILD tf_attach_menu_bots_icons PK=(account_id,bot_id,position)
  PARENT tf_attach_menu_bots PK=(account_id,bot_id)  => child PK is a SUPERSET? YES (extra: position)
CHILD tf_attach_menu_bots_peer_types PK=(account_id,bot_id,position)
  PARENT tf_attach_menu_bots PK=(account_id,bot_id)  => child PK is a SUPERSET? YES (extra: position)
CHILD tf_bot_infos_commands PK=(account_id,id,position)
  PARENT tf_bot_infos PK=(account_id,id)  => child PK is a SUPERSET? YES (extra: position)
```

A FOREIGN KEY over the child's full key references `(account_id, bot_id, position)` in a parent
keyed `(account_id, bot_id)` — a non-unique column set. **MySQL rejects that with error 6125
("parent key not unique")**, which the plan's Phase-1 preamble lists as one of the four
failures the MySQL track exists to make impossible.

**Decision:** legs = the parent's key columns, intersected with the child's real columns and
CHECKED against them. The full parent/child column intersection stays as the documented
fallback (D-017.4) so a genuinely joinable edge is never dropped silently. The extra
`position` is not information the constraint loses: it is what makes the relation 1:N, and it
stays in the child's own key.

**Consequence for the work list: 165, not 175.** Sizing Task 4.2 from the RED-step number
would have written ten constraints MySQL refuses, and the failure would have surfaced in the
MySQL lane as a migration that aborts — after the migrations were written. This is D-010's
shape in a new place: the earlier measurement was evidence the sweep was INCOMPLETE, and here
it was evidence it was measuring the wrong thing. The RED number is recorded in the commit
that produced it and superseded in this one, rather than quietly edited.
