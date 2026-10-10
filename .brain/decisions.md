
## D-020 — The `tf_dialog_filters` depth-1 refusals stay UNCONDITIONAL; a migration must not produce a per-driver schema

**Date:** 2026-10-05 · **Lane:** `FKSQL-F7` escalated it; L0 decided · **Plan:** `2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` Task 1

### The question the lane escalated

`FKSQL-F7` measured that the plan's stated two-level chain does not hold as written:

| depth | relation | parent `id` type | child `id` type | outcome |
|---|---|---|---|---|
| 1 | 6 relations → `tf_dialog_filters` | **`int`** | `bigint` | **REFUSED** — MySQL `ERROR 3780 (HY000)`: referencing and referenced column `'id'` are incompatible |
| 2 | `tf_dialog_filters_title_entities` → `tf_dialog_filters_title` | `bigint` | `bigint` | **CONSTRAINED**, and it bites |

The lane's proposal was to **gate the `REFUSED` filter on the connection driver**, so SQLite — whose type affinity is dynamic and would accept the depth-1 leg — gets a constraint MySQL cannot take. It correctly declined to implement it, because it changes what "constrained" means for the family and is not an L1 call.

### The decision: REJECT driver-gating. Keep the refusal unconditional.

**Why.** A migration is a *schema* migration: it runs once per install, and the driver active at install time decides which constraints exist in the deployed database. Gating on the driver therefore does not merely "relax the test" — it makes **the development database and the production database differ in their integrity properties**, with the local one strictly stronger:

- a developer on SQLite would see 6 constraints that MySQL silently lacks, and would ship believing those joins are enforced;
- a green SQLite suite would then describe a schema that does not exist on the engine the operator named as the truth track.

That is precisely the failure mode the plan refuses: *"Manufacturing payloads would produce a green suite describing a mirror nobody built."* A **false-negative integrity claim is worse than a recorded, honest gap** — it converts a known hole into an unknown one. The whole point of this work is that *"a soft link is invisible until a query fails, which is the failure the owner named."*

The plan's completion criterion is satisfied by the refusal as written: every FK-able relation carries a real constraint **or names a mechanical reason**. This family names a *measured* one, on real 8.4.11, with the probe output recorded in the migration's own docblock — not a guess.

### The alternatives, and why each loses

- **A. Narrow a CHILD's `id` from `bigint` to `int`.** Rejected: a primary-key change. Produces children whose `id` resolves to no parent where the parent is wide — a *new* inconsistency, worse than the uniform state it replaced. Explicitly forbidden by the plan's rule 2.
- **B. Widen the PARENT's `id` from `int` to `bigint`.** Rejected: same rule. A widened parent with unwidened children is the exact new inconsistency above, and it rewrites a shipped table's key.
- **C. Gate `REFUSED` on the driver.** Rejected: creates a per-driver schema (above).
- **D. Leave `REFUSED` unconditional and assert the gap loudly.** **CHOSEN.** The gate keeps reporting all 6 with their reason, the migration docblock carries the measured 3780 and the four-table probe, and `down()` refuses on drivers that do not record constraint names rather than guessing.

### What would make this wrong

- If the project ever declares SQLite a *non-authoritative* development engine and runs the full FK-integrity suite on MySQL in CI as the gate, the calculus changes: driver-gating would then only widen local coverage without ever being trusted. **This decision must be revisited if a CI lane starts gating merges on the SQLite schema's constraint set.**
- If `tf_dialog_filters.id` is ever widened to `bigint` by a future migration, the 6 refusals become constrable with no key change and **must** be landed then. The mechanical reason in `REFUSED` is the thing to re-check, not the count.
- If a real query is ever observed failing on one of these 6 legs in production, that is evidence the gap is not theoretical and the fix must be a data/type migration, not a test relaxation.

### Consequences recorded

- `REFUSED` in `2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php` stays a **static, driver-independent** filter. It is not dead code: its membership, shape and count arithmetic are asserted by the family's own gate.
- The tree-wide anti-rot gate stays **red on exactly these 6 relations** until (a) the parent key is widened by a migration, or (b) this decision is revisited. That redness is *correct and load-bearing*, not a shortfall.

## D-021 — `tf_peers` is NOT the fix for polymorphic references; the `(0,0)` sentinel makes it unachievable as specified

**Date:** 2026-10-05 · **Lane:** `TF-PEERS2` (L1) · **Plan:** `2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` Task 6 (Phase 4.3)

### The task, and the stop condition it carried

Task 6 asked for a `tf_peers` registry so the tables carrying a `{base}_type` + `{base}_id` pair could resolve their parent through a table both arms point at. It shipped with an explicit stop condition: **prove the registry is POPULATED before constraining anything against it**, because

> a registry that is never populated turns every existing join into an FK violation — the database stops accepting real Telegram data.

**Population is 0, and it is not fixable by populating better.** So the FK was not created. That is the specified outcome, and the measurement behind it is the finding.

### The decisive measurement: an absent optional peer is STORED as `(0,0)`, not omitted

38 `{table}.{base}` sites declare `{base}_id BIGINT NOT NULL DEFAULT 0`. A real forwarded message produced a stored `tf_messages_fwd_from` row with `saved_from_id_type = 0` and `saved_from_peer_type = 0`.

A registry of **resolved** peers has no `(account_id, 0, 0)` row — `(0,0)` names no peer at all. So the FK would **reject a real Telegram message.** The migration that introduced the newest of these columns says so itself: *"`DEFAULT 0` is also the correct PEER value, not a placeholder."* This is not a population-quality problem; the row that needs a registry entry does not identify a peer, so no amount of population fixes it. The only ways through are a `(0,0)` sentinel row — which makes the FK **vacuous**, since the orphan case is exactly the one it would admit — or changing 38 shipped columns, which is a key change and forbidden.

### Two further obstacles, both measured

- **No single choke point.** `MirrorFactWriter::placeRow()` does hold peer halves as plain ints and is a viable hook, but `UpdateIngestor` writes `tf_messages`, `tf_messages_service` and five `tf_updates_*` tables via bare `updateOrInsert`, and `MessageSearchIndexer` writes `tf_message_search` — none through the writer. Population therefore cannot be made **provably complete**, which is precisely the property an FK requires.
- **The population is not homogeneous.** 16 of the 17 distinct bases are peer-shaped; **`venue` is `TEXT`** (a GeoPoint, not a Peer) in 3 tables — categorically un-referenceable by a BIGINT registry.

### The plan's figures did not survive re-derivation

| measure | measured | plan/brief |
|---|---:|---:|
| `MirrorRelationPlan::polymorphic()` relations | **8** | 52 |
| distinct child tables | **8** | — |
| tables with a `{base}_type`+`{base}_id` pair | **67** | 71 |
| distinct bases | **17** | 1 implied |

Three independent paths agreed on 8 / 67 / 17. **A hand-fixed figure proves a sweep was incomplete** — `71` and `52` are unsupported by any reproducible definition, so future work must re-derive rather than cite them.

### Which excuses survive

- ✅ **STILL TRUE** — "a single FOREIGN KEY cannot branch on a type int"; the relations are unenforced; a join can return nothing.
- ❌ **NOW STALE** — *"The structural fix is a `tf_peers` registry that both arms point at."* Measured insufficient on three independent grounds. **The excuse's diagnosis is right and its prescription is wrong.** The anti-rot gate asserts the excuse *exists*, never that it is still *true* — so this is exactly the drift the plan warned about, and it is now corrected rather than left standing.

### What is shipped instead

`tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php` is a **green live gate**, not a permanently-red pending test. It converts the finding into assertions that are green now and go **red the moment someone adds the FK without population** — including an anti-rot scan for FKs pointing at the registry, whose control half asserts the FK reader observes the known `2026_10_04_000700` tenant constraints, so "no offenders" cannot be vacuous. Its failure message is written as good news worth chasing, not a regression to silence.

The MySQL twin asserts the registry's **absence** on the target engine and proves FK mechanics with a registry-free probe (`tf_dialogs_pts` → `tf_dialogs`), so it never references `tf_peers`. **Written but deliberately NOT run locally** — the `mysql-tests` CI job owns MySQL acceptance on one runner.

### What would make this wrong

- If `(0,0)` is later given a real peer meaning — e.g. a sentinel row that genuinely denotes "no peer" and is inserted by a single choke point that provably covers every write path — the FK becomes constructible and this decision must be revisited.
- If an ingest refactor lands a single choke point that every `tf_*` write passes through, the completeness objection dissolves and population becomes provable.
- If a real query is ever observed failing on one of the 8 polymorphic relations, the gap stops being theoretical; the fix would then be a data/type migration, not a constraint.

### Consequences recorded

- **No `2026_10_04_001000_*` migration exists, by decision.** The dial stays at 52.
- `MirrorRelationPlan`'s `tf_peers` excuse is corrected to name the `(0,0)` sentinel and the missing choke point as the blockers.
- Phase 4.3 is closed as **not achievable as specified, with evidence** — not as skipped, and not as a task quietly abandoned.

## D-022 — The ingest harness ran with FK enforcement SILENTLY OFF; that is now a defect with a fix and an assertion

**Date:** 2026-10-05 · **Lane:** `LIVE-ORDER` found it, L0 verified it at the source level, `FK-ENFORCE` fixes it

### The mechanism, verified — not inferred

`tests/Ingest/Concerns/RunsMigrations.php::defineIngestDatabase()` builds its sqlite connection as:

```php
$app['config']->set('database.connections.ingest', [
    'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
]);
```

and Laravel's `Illuminate\Database\Connectors\SQLiteConnector::configureForeignKeyConstraints()` opens with (read from the installed source, not from memory):

```php
if (! isset($config['foreign_key_constraints'])) {
    return;                      // bare early-out — enforcement OFF, silently
}
```

Omit the key and `PRAGMA foreign_keys` stays `0`. **No exception, no warning, no log line.** Laravel treats the key as opt-in, so a config array that simply forgets it gets a database that accepts anything.

### Why this is the most consequential finding of the session

Every "no FK clue" reading in the ingest suite was measured against a database that was **not checking**. A suite that cannot detect an integrity breach cannot certify integrity — which is precisely the operator's criterion: *"the integrity of data in the database means everything."*

This also explains an otherwise baffling prior observation: of 27 failures in `tests/Ingest`, **11 were the tenant-FK disease** (rows inserted at `account_id=42` with no `telegram_accounts` parent, refused by the 265 tenant FKs) and **9 more were that same disease arriving SWALLOWED into `fkClues`** — the breach caught and filed, so the test failed on an insert count instead of the FK error that actually happened. Those fixtures were broken, and they were passing **only because nothing was checking**. A swallowed integrity failure presents as an unrelated symptom; that is what "not checking" buys you.

### The decision

1. **Turn enforcement ON** in the harness, and **assert it is on** — read `PRAGMA foreign_keys` back and assert `1`. Without that assertion the next edit can silently disable it again, which is exactly how this defect survived. A gate that cannot prove it is enabled is not a gate.
2. **Account for every test that changes colour, honestly.** Expect real breakage: fixture disease, and — more importantly — **VACUOUS tests**, ones that asserted an insert count which passed only because the row was silently dropped. Those are the most valuable finds in the ledger, because they were passing while checking nothing.
3. **A red suite with an honest ledger beats a green one obtained by exemption.** Nothing gets skipped or weakened to improve the number. If a test can only pass by not enforcing, it was never a test.

### Note the tension with the "no NULL FK" criterion, and how it resolves

The operator wants no NULL FK after a full history. But `telegram_accounts.app_id` is **nullable and points at a never-seeded `telegram_apps`** — the schema already prefers a NULL FK there, and that is why the 175-endpoint sweep is clean. So "no NULL FK" cannot be a blanket rule; it means **no NULL FK standing in for a relation that should have been captured**. The distinction is exactly what `docs/schema/null-fk-inventory.md` is being built to make, verdict by verdict: LEGITIMATE (genuinely optional in the domain) vs DEFECT (the parent should always have been there).

### What would make this wrong

- If some ingest path *depends* on writing orphans — e.g. a deliberate two-phase writer that lands a child before its parent and repairs later. Measured: it does not; the 175-endpoint sweep produced zero, and re-delivery alone converges. But if a future path does, the assertion will say so loudly rather than silently permitting it.
- If `foreign_key_constraints => true` turns out to break a legitimate deferred-FK workflow (the repo has a `DeferredFkTest` and a "legacy-track philosophy" for polymorphic peers). The polymorphic peer pair cannot be FK'd at all — one composite FK cannot branch on a type int — which is why `MirrorFactWriter` catches rather than raises. That catch stays; this decision only makes sure the *rest* of the schema is genuinely enforced around it.

## D-023 — The shipped dial could not migrate on MySQL AT ALL; integer WIDTH is as binding as signedness

**Date:** 2026-10-05 · **Lane:** `MYSQL-ONE` measured it, `WP-3780` fixes it

### The finding

The first `tests/MySql` run that ever reached a migrated schema errored on **every** test:

```
PDOException: SQLSTATE[HY000]: General error: 3780 Referencing column 'id' and
referenced column 'id' in foreign key constraint
'tf_wallpapers_settings_udiff_parent_fk' are incompatible.
Driver code 3780 ($e->errorInfo[1]).
```

`2026_09_29_000100_create_tf_mirror_gap_tables.php` declares, **15 lines apart in the same shipped file**:

```
tf_wallpapers           id  integer()      (:162)   PRIMARY (account_id, id)
tf_wallpapers_settings  id  bigInteger()   (:177)
```

**Both legs are signed, and it still fails.** A MySQL `FOREIGN KEY` requires the referenced and referencing columns to agree on signedness *and* integer width, and satisfying one does not satisfy the other. That was already learned the hard way in the `tf_dialog_filters` family — where `2026_10_04_001100` widened the parent and made six refused legs landable — but that lesson was never generalised into a sweep, which is why the identical defect survived fifteen lines away in a file nobody was looking at.

### Why it survived: SQLite structurally cannot see it

`Illuminate\Database\Schema\Grammars\SQLiteGrammar` returns `'integer'` for both `integer()` and `bigInteger()`. So on SQLite the parent and child are indistinguishable and the composite FK is accepted. **This is not a test that was too weak; it is an engine that cannot express the property.** It is the concrete content of the plan's warning that SQLite "cannot express 1452, 3780, 6125, 1059, 1170" — and it is why the MySQL truth track had to exist at all rather than being a nicety.

### The decision, and the rule it establishes

Widen the **narrow** side. This is safe in one direction only, and the direction is the whole substance:

- **Widening a parent that is the NARROW side is safe.** Its children already carry the wider type, so widening moves the parent *toward* them and **no row is stranded**. This is the `tf_dialog_filters` case and the `tf_wallpapers` case.
- **Narrowing strands rows**, and widening past children that stayed narrow strands rows the other way — a child whose `id` resolves to no parent. That is a NEW inconsistency, strictly worse than the uniform state it replaced.

So the rule is not "never change a key" — it is **change it only in the direction that cannot orphan, and prove by enumeration that no narrower reference exists.** Every such change must be a NEW migration (`001100`, `001300`), never an in-place edit to a shipped file, because an in-place edit leaves every install that already ran the original with a schema nobody can reconcile.

### The lesson worth more than the fix

Two families, one day, the identical defect, and a **third** occurrence would have been found only by exercising the engine. Meanwhile `php bin/standalone-smoke.php`, the SQLite suite, and every SQLite gate were green throughout. The generalisable statement: **a gate run on an engine that cannot express a property is not evidence about that property** — it is evidence about a different schema, and it reads exactly like evidence about the real one.

### What this cost, measured

Because the dial could not migrate, the MySQL truth track had **never produced a single test result** across its entire existence — and every one of the four CI-side defects found earlier (`MYSQL_DATABASE` unset, a fence broken by its own quoting, `?:` collapsing an empty password, a 30m timeout) had to be found and fixed *before* this one became visible. Four defects in front of the real one.

## D-024 — The fidelity audit's OWN authority handling was defective; its output must not be acted on until fixed

**Date:** 2026-10-05 · **Lane:** `FIDELITY` (tool landed at 76 KB, lane itself failed on a prompt rejection) · **L0 verified before acting**

### The finding that mattered
`bin/audit-fidelity.php` produced **2 COPYING-GAP, 0 STORAGE-TRANSLATION, 0 DELIBERATE, 255 UNEXPLAINED**, and its two largest buckets recommended destructive action. **Both buckets are wrong, and acting on either would have moved the mirror AWAY from Telegram** — the precise inversion the copy-don't-design directive exists to prevent.

### Defect 1 (C5, the 255): the audit looked for descent in the wrong place
It asked whether the CHILD table is a top-level key in `src/Schema/schema/mirror-catalog.json`, concluded "the catalog declares no path", and proposed **dropping the constraint**. But the catalog declares descent inside the **parent's `base` column spec** as an `FK→Type` marker. Measured:

```
$ python3 -c "…d['tf_bot_apps']['base']…"
  ['photo', 'FK→Photo']
```

And the TL — the specification of record — plainly nests it:

```
botApp#95fcd1d6 … photo:Photo document:flags.0?Document … = BotApp;
```

So `tf_bot_apps_photo → tf_bot_apps` is a **faithful copy** of Telegram, and the audit proposed deleting it. Note `document:flags.0?Document` is **conditional** and carries no `FK→` marker, so that one descent genuinely is undeclared in the catalog — a real but minor catalog gap, and a different finding from the one reported.

**This is the same failure shape as `tf_messages_service`**, which the copy directive was written to prevent: a key-shape/column-name heuristic overruling the catalog. Here the audit ran the heuristic *instead of* the catalog, and this time 255 constraints were in scope rather than one.

### Defect 2 (C7, the key recommendations): tenant and FK-derived columns were stripped twice
The audit reported `ours: the executed primary key, tenant column aside, is []` and recommended `make the primary key [id] in that order`. Measured:

```php
Schema::create('tf_stars_transactions_description', function (Blueprint $table) {
    self::factKey($table, 'id');
    $table->text('description');
    $table->primary(['account_id', 'id']);      // <-- already the key
});
```

The table's key is **already** `(account_id, id)`. The tool strips `account_id` as the tenant column, then strips `id` as an FK-derived column, and finds nothing — concluding "no key". Its recommendation would make the primary key `[id]` **alone**, which is wrong twice over: it is not unique across tenants, and it discards the tenant scoping the whole mirror is built on.

### The rule this establishes
**An audit's own authority handling is subject to audit, and an audit that recommends destructive action must have its recommendations verified against the engine before any of them are executed.** A tool that says "255 unexplained, drop these constraints" is a hypothesis about 255 constraints, not a verdict — and this session has now twice found that a plausible-looking mechanical verdict was inverted (`tf_messages_service`, and now the 255).

Concretely, for the fidelity audit to be trustworthy:
- **Descent must be read from the catalog's `FK→` markers on the parent's `base` spec, AND cross-checked against the TL's declared field types** — a constructor field whose type is another constructor IS the nesting. The TL is the authority; the catalog is a generated convenience artifact and is demonstrably incomplete.
- **Tenant columns and FK-derived `id` columns must be normalised ONCE, not twice**, and a table whose PK is `(account_id, id)` must be recognised as having key `[id]` scoped by tenant — never as having no key.
- **Conditional fields (`flags.N?Type`) must be distinguished from unconditional ones** when judging whether a descent is declared.

### What is NOT in doubt
The tool's real value is unaffected: it runs, it exits non-zero only on unexplained divergence, it reads both authorities at run time rather than from transcribed lists, and it already found **two genuine COPYING-GAPs** that stand on their own — `tf_stars_transactions_extended_media.id` declared `varchar` where the TL says `int`, and `tf_stars_transactions_stargift.id` declared `varchar` where the TL says `long` (64-bit). Both are real infidelity: a Telegram `long` is 64 bits and a 32-bit column is a **truncation, not a translation**.

It also reports **1115 columns with no derivable TL provenance**, which is a coverage statement about the audit rather than a verdict, and must not be read as 1115 defects.

## D-025 — The Eloquent layer is the operator's stated FINAL RESULT, and it is essentially unbuilt: 476 FKs, 0 relations

**Date:** 2026-10-05 · **Lane:** integrator measurement, `ELOC-MODELS` + `ELOC-REACH` dispatched

### The measurement
The operator's criterion names the deliverable explicitly:
> *"the final result is the laravel eloquent model containing all data and relations can ingest whatever update comes to the system"*

Measured on this tree, the same commit that proves 476 foreign keys on real MySQL 8.4.11:

| measure | value |
|---|---:|
| `grep -rn "function hasMany\|function belongsTo" src/` | **0** |
| models in `src/Laravel/Models/` | 3 |
| models in `src/Schema/Generated/Models/` | **12**, for **265** mirror tables |
| repo-wide `extends Model` | 15 |
| size of a generated model | **20 lines** — `protected $table`, `protected $guarded = []` |

**So the relational truth exists, is proven on two engines, and is reachable from nothing.** Every hour of FK work made the DDL a correct copy of Telegram's data model and made it *more* correct — and simultaneously built it further from the object graph an application actually traverses. The gap between "the schema is right" and "the models contain the data and relations" is the whole of the remaining work, and it was invisible because every gate written so far tests the **DDL**, never the **Eloquent**.

### Why this is the natural end of the copy-don't-design arc
Telegram's `.tl` is not only a column list — it is a **graph**: every `Vector<X>` and every `X field` in a constructor declares that X is an entity *related to* the entity holding it. A mirror that stores the columns but declares none of those relationships has copied Telegram's **shapes** and not its **structure**. That is precisely the infidelity the directive names, in the one place it had not yet been measured: *"our job is not designing, it is copying"* — and a relational store that cannot traverse its own foreign keys has copied the nouns and thrown away the verbs.

### The rule relations are derived by — and it is not optional
A relation must correspond to a **real declared FOREIGN KEY read from the executed schema**. Never infer one from a **name prefix** or a column-shape guess.

This is not caution, it is a measured scar: a name-prefix match produced a **false foreign key between two tables Telegram stores as siblings** (`tf_messages_service → tf_messages`), which silently discarded **every `messageService` update** and rolled back 18 rows apiece. **A name prefix is a heuristic; the declared FK is the authority.** And where a table has no FK, it gets **no relation** — inventing one fabricates a relationship Telegram does not have.

### Cardinality is derived from the executed key, never from the class name
`hasOne` is only correct when the child's key is **unique**. A child keyed `(account_id, id, position)` is `hasMany`, and reading it as `hasOne` silently returns one arbitrary row. That confusion already cost this project once today: a `oneToOne` test that was really reading "fk legs == parent PK", true for **208 of 211** edges, which produced **23 false copying-gaps**.

### What "done" means for this
Not "models exist". It is: **every foreign key reachable through a declared relation**, proven **behaviourally** — an update ingested through the production path and read back through Eloquent, with the chain validating each other (row → parent → parent's parent → a child of the row), and an orphan **not** readable through the graph. A declared-but-broken relation returns null and is indistinguishable from an absent one, so source inspection alone cannot close this.

## D-026 — CROSS-TENANT DATA LEAK in `TfMessage::entities()`: the relation constrains 3 of a 4-leg FK

**Date:** 2026-10-05 · **Found by:** lane `ELOC-REACH`, in the behavioural read-back test · **Severity: high — data disclosure between tenants** · **NOT FIXED, reported**

### The defect, verified at the source
```php
// src/Teleframe/Mirror/Models/TfMessage.php:136-139
public function entities(): HasMany
{
    return $this->pinPeerScope($this->hasMany(TfMessageEntity::class, 'id', 'id'));
}

// src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php:98-104
private function pinPeerScope(HasOneOrMany $relation): HasOneOrMany
{
    $relation->where('peer_type', $this->peer_type);
    $relation->where('peer_id', $this->peer_id);

    return $relation;
}
```

The declared foreign key on `tf_message_entities` is **four columns**: `(account_id, peer_type, peer_id, id)`. The relation constrains **three**: `id`, then `peer_type`, `peer_id`. **`account_id` is never added.**

`AccountScoped::forAccount()` scopes the **root query only**. A relation re-queries from the parent's key, and that key carries **no tenant leg** — so the tenant boundary is silently absent from every message-scoped relation built through `pinPeerScope`.

### Why it leaks, concretely
A Telegram message id is unique **per peer**, not globally. Two accounts legitimately hold the same `(peer_type, peer_id, id)`. The relation's three-leg predicate therefore matches across tenants. `ELOC-REACH` demonstrated it: **a message under tenant 7 returned 3 entity rows belonging to tenant 8.**

`tests/Schema/AccountIsolationTest.php` does not cover this, and no gate could have: **every gate written before today tests the DDL, never the Eloquent**, and the DDL is correct here — the constraint genuinely exists. Only *traversing* the relation exposes it.

### Why it matters against the operator's criterion
> *"integrity of data in database means everything here since we are dealing with another live server doing things"*

This is the direct violation of that sentence. The mirror is multi-tenant by construction — 265 tenant foreign keys onto `telegram_accounts.user_id` — and this relation hands one tenant another's message entities.

### The rule this establishes
**A relation must constrain every leg of the foreign key it stands for, including the tenant.** Pinning "the peer legs" is not sufficient, because the peer legs do not include the tenant. Where a child is keyed `(account_id, …)` and the parent's local key is not itself tenant-unique, the relation **must** carry `account_id`.

Corollary: **`pinPeerScope` is the wrong abstraction name and the wrong contract.** It pins exactly two of the legs that matter and silently drops the one that enforces isolation. Anything routed through it is suspect until measured.

### How it was found, which is the transferable part
Not by reading the relation. By a test that **ingested real rows for two tenants and then traversed the relation**. A declared-but-broken relation returns rows rather than null, so it is indistinguishable from a working one under any assertion short of actually reading it — and this one returned **the wrong tenant's data**, which only a cross-tenant fixture can reveal.

**A relation gate that seeds one tenant cannot find this class of bug at all.** Every relation fixture must seed **two tenants with colliding local keys**.

## D-027 — `AccountScope` is FAIL-OPEN by design: with no active context it returns every tenant's rows

**Date:** 2026-10-05 · **Found by:** integrator, reading the scope while triaging D-026 · **Status: recorded, blast radius NOT yet measured**

### The code, and its own docblock
```php
// src/Schema/Eloquent/AccountScope.php
/**
 * Global Eloquent scope that filters by `account_id` matching the
 * current {@see AccountContext}.  When no context is active the scope
 * is a no-op (returns all rows).
 */
public function apply(Builder $builder, Model $model): void
{
    $accountId = AccountContext::current();

    if ($accountId !== null) {
        $builder->where($model->qualifyColumn('account_id'), $accountId);
    }
}
```

and

```php
// src/Schema/Eloquent/AccountContext.php
return $instance->current ?? self::configDefault();
```

So the tenant boundary is **opt-in**: it exists only while something has set an `AccountContext`. If nothing has — a controller that forgot, a console command, a queue worker, a test — the scope applies **no constraint at all** and the query returns **every tenant's rows**. `AccountScoped::forAccount()` reinforces the shape: it calls `withoutGlobalScope(AccountScope::class)` and adds its own predicate, and a separate wrapper exists whose stated purpose is to "see all accounts".

### Why this is more consequential than D-026
D-026 leaks across tenants **through a relation even when a context is active**. This one leaks **across tenants on the root query when no context is active** — which is the far more common path, and the one no existing gate can see: a test that sets a context is testing the *scoped* case by construction. `AccountIsolationTest` covers `AccountContext::set(42)` and `reset()`; it cannot cover "a caller never set one", because that caller's behaviour is indistinguishable from an intentional administrative read.

The mirror is multi-tenant by construction — **265 tenant foreign keys** onto `telegram_accounts.user_id` — so the DDL's isolation guarantee is only as good as this runtime scope. A schema that refuses cross-tenant inserts, behind an ORM that silently returns cross-tenant rows, has not achieved the integrity the operator asked for:
> *"integrity of data in database means everything here since we are dealing with another live server doing things"*

### The decision, and it is NOT "flip it and hope"
Fail-closed is the correct default — **but only if nothing legitimately depends on the open case**, and that has not been measured. Flipping it blind would break every administrative path: backfill, the ingest gate, exports, migrations, and the console commands that are *supposed* to see all accounts.

So the shape of the fix is fixed now, and the measurement decides the sequencing:
1. **Measure the blast radius first** — every call site that queries an `AccountScoped` model with no active context. Until that number exists, this is a *suspected* defect, not a confirmed one, and the decision record must not pretend otherwise.
2. **Fail closed by default**, and make the cross-account read an **explicit, named opt-in** — which the codebase already has. The dangerous direction is a boundary that is silently off; the safe direction is one that is silently on.
3. **Every legitimate administrative path must be found and made explicit**, not preserved by accident. A path that only works because isolation was off is a path whose behaviour nobody has ever stated.

### What would make this wrong
- If the package's contract is deliberately "an unbound context means an administrative console", then fail-open is a **documented, intended** property and the fix is not to flip it but to make the administrative path the only way to get it — plus a loud warning when a context-free query happens in a request rather than a console.
- If a real consumer legitimately runs context-free per-request queries today, flipping it breaks them, and that break is worth surfacing loudly rather than papering over with a default that re-opens the hole.

### D-027 AMENDED — MEASURED. The scope is not "fail-open", it is a DEAD CONSTRAINT: zero producers in production.
Lane `SCOPE-BLAST`, 2026-10-05. **The lane did not flip the scope, and that was correct.**

```bash
timeout -k 5 30 grep -rnE "AccountContext::(for|set)\(" src/     # → exit 1, ZERO producers
```
Every `AccountContext::for(` / `::set()` in the repository is inside **`tests/`**. `TeleframeServiceProvider.php:117` **binds** the singleton and never **sets** it, and `src/Laravel/Http/Middleware/` contains **zero** `AccountContext` references. So `AccountScope::apply()` contributes **no filtering to production at all** — it is not a boundary that fails open, it is a boundary that was routed around.

**Proved by executed SQL, with a control half** (`AccountScopeFailOpenProofTest`, OK 11 tests / 38 assertions):
- fail-open half → `select * from "scope_blast_anchors"` — **no `account_id` predicate at all**, `rows=3 tenants=[101,202]`, tenant B's row returned;
- control half → `AccountContext::for(101, …)` → `where "…"."account_id" = ?`, `rows=2 tenants=[101]`;
- default half → `config('teleframe.primary_account_id')=NULL` with the key genuinely **present** (`present=YES`, `bound=YES`), so the null comes from the shipped default, not absent config.

**Blast radius, 38 call sites** (15 EXPLICIT-ADMIN survive · **19 LEGITIMATE-ADMINISTRATIVE would BREAK** · 3 LATENT-LEAK · 5 UNPROVEN). The lane flagged its own arithmetic: **15+19+3 = 37, not 38**, a residual it refused to force into the total. That honesty is why the number is usable.

**Bucket C is not a fail-open leak.** All three sit on `TelegramAccount` / `TelegramApp`, the tenant registry, which carries **no `account_id`** and was never governed by this scope. `RelayTicketController.php:83` returns `dc_id` for the named account behind ticket possession; `AppsController.php:52` is deliberate with a written DB-UNIQUE rationale. **The mirror domain surface is not leaking**: `TgController` uses `forAccount()` at all four mirror sites, and `ConcernsScopesVault` is already fail-closed.

**The worse second endpoint.** When `TELEFRAME_PRIMARY_ACCOUNT_ID` *is* set, `current()` silently pins **every read of every tenant to one account** — no error, and it looks like working multi-tenant code.

**A global scope will NEVER cover all of it.** **45 ungoverned models** carry tenant rows without the trait — the `Model → TfMirrorModel → TfChildModel → MirrorChildModel` chain **boots nothing**, so governance is per-file — plus **~15 raw `DB::table`/`DB::query` bypasses**. Any future flip would leave those untouched by construction.

### The verdict: sequence, do not flip
**There is no working isolation to harden — only two bad endpoints and a dead constraint.** Flipping now breaks the 19 legitimate-administrative sites and the 5 unproven ones, and fixes **zero** mirror leaks. Required order:
1. **Establish a context in production** — request middleware plus queue/daemon. Nothing sets one today, so a fail-closed flip returns zero rows nearly everywhere. Prerequisite #1.
2. **Make trait engagement real.** Boot the trait on the child-model chain, and give the 45 ungoverned tables and ~15 raw query paths their own tenant discipline.
3. **Only then** flip. And note `where($col, null)` compiles to `whereNull` and still names the column, so a `where($col, null)`-shaped flip is a **hard SQL error**, not a quiet empty — the flip must use a constant predicate or throw deliberately. `TfAccounts.php:21` (table `tf_accounts`, no `account_id`, zero consumers) needs handling regardless.
4. `set()` is **never called anywhere in `src/`**, so the whole `for()`/`set()` API is unused in production — the seam was routed around rather than relied upon. That is the finding, not a detail.

## D-028 — ONE canonical model layer, and BOTH of them must pin the tenant leg

**Date:** 2026-10-05 · **Lanes:** `ELOC-MODELS` (265 models) + `TENANT-LEAK` (255 models) · **Integrator decision**

### The situation
Two independently-generated model layers now exist for the **same** mirror tables:

| layer | count | namespace | produced by |
|---|---:|---|---|
| `src/Schema/Generated/Models/` | **265** | `Schema\Generated\Models` | `bin/generate-mirror-shape.php` |
| `src/Teleframe/Mirror/Models/` | **255** | `Teleframe\Mirror\Models` | a sibling generator |

Both carry relations. Neither is canonical yet, and **both were built without the tenant leg** — which is not a style difference but a security defect (D-026).

### The decision: `src/Teleframe/Mirror/Models/` is canonical
Chosen because it is the layer that **already has the tenant fix and the tenant gate**, and because `src/Schema/Generated/Models` is a `@generated` tree that `SchemaRegenerator::wipe()` **deletes wholesale** — a location that a security invariant should not depend on.

**The rule this establishes: a security property must not live only in a regenerable tree.** If a property can be erased by running a documented command, it is not a property of the system; it is an artefact of one generation run. The tenant pin belongs in a hand-maintained base class (`TfMirrorModel` / a shared trait) that every regenerated model inherits, so regeneration cannot remove it.

So the sequence is:
1. **Apply `PinsDeclaredForeignKeyLegs` to the generated layer as well** — derived from `MirrorShape::foreignKeys()`, positionally paired, never transcribed. 0 of 265 currently carry it, so all **422** relations there are un-gated for exactly the leak just closed.
2. **Then** collapse the two layers onto one canonical namespace, so there is a single model class per table and no consumer can pick the ungated one by accident.
3. **Then** teach `SchemaRegenerator` to pass the `MirrorShape` — see below.

### `teleframe:regenerate` is a landmine and must be fixed before anyone runs it
`SchemaRegenerator::wipe()` (line 396-400) deletes `src/Schema/Generated/Models`, and the call site (line 120) constructs `new ModelGenerator` with **no** `MirrorShape`. Running `artisan teleframe:regenerate` today would **wipe all 265 models and regenerate only the 11 anchor models**, with no error. The generator has a safety gate at line 211 ("refuse to wipe the generated tree when the ctor count") — **that gate counts constructors, not mirror tables, so it will not catch this.** A command that silently deletes 254 files is worse than one that refuses to run.

### What is NOT decided here
Whether the 264 `account_id → telegram_accounts.user_id` relations should exist at all. `telegram_accounts` is the **credential vault** (encrypted `session`/`bot_token`), so pointing a mirror `belongsTo` at it is a cross-layer security-surface question with a real answer — but it is the operator's call on data-boundary policy, not a mechanical fix, and it stays open rather than being decided by whichever lane touches it last.

### Related, and still open
- `tf_accounts` is a **declared orphan**: 0 constraints reference it, it declares 0, while 264 mirror tables carry their tenant leg to `telegram_accounts`. **Two account registries exist, and the mirror's tenant FK bypasses the mirror's own.** That is a fidelity divergence from Telegram's model — Telegram has one account — and per the copy-don't-design directive the mirror should have one too.
- **Eager loading is not fixed and cannot be** with Laravel's `addEagerConstraints()`, which matches one `whereIn` key. Named, not hidden.
- `AccountScope` remains a **dead constraint** (D-027): zero producers in production. The model layer being correct does not help while the runtime scope is inert.

### D-028 AMENDED — why the derivation is deliberately DUPLICATED rather than imported (lane `ELOC-TENANT`)
The tenant pin must exist in **both** model layers. The first copy is `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php` (committed `01c174bf`); the second is `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php` (committed `aa1b2f37`), `use`d by `TfMirrorModel.php:33` and `TlAnchorModel.php:39`.

**Why not one trait in a shared parent?** Because `src/Schema/` has **zero code references to `src/Teleframe/`** — all 30 apparent hits were prose in `skills/*.md`. Importing the Teleframe trait upward would **invert the layering**, putting the higher layer's dependency into the lower one. So the copy is the correct call, and it is kept honest three ways:
1. **The executable-code diff is 3 deltas, all semantically null** — namespace, an inlined local, explicit parens on a `??`/`===`.
2. **The widened gate scans BOTH layers with one predicate and one population**, so drift between the copies fails a test rather than accumulating silently. Proved it can fail: with the pin removed, `EveryRelationConstrainsItsWholeDeclaredKeyTest` reports `Failures: 1` with every offender in `Schema\Generated\Models`.
3. **phpstan's 36 added errors of the same generic-variance class the committed trait already contributes were deliberately NOT chased.** Whole-`src` is already 3303 red; deviating from the canonical copy to shave a count on an already-red gate is precisely the drift the widened gate exists to catch.

**The generalisable rule: when duplication is forced by layering, compensate with a gate that reads both copies — never with a refactor that inverts the dependency, and never by editing one copy until it stops matching the other.**

**The placement rule, proven rather than argued:** the pin is `use`d by the two **base classes**, never written into the 265 emitted files. `git status` shows **0 modifications** under `src/Schema/Generated/Models`, and regenerating reproduced the tree byte-for-byte (md5 `25f6f379` before and after) with the two-tenant test still green. That is D-028's requirement satisfied in the only way that counts — **a security property that a regeneration can erase is an artefact of one generation run, not a property of the system.**

### The `teleframe:regenerate` landmine — STILL LIVE, and the pin does not defuse it
`SchemaRegenerator` constructs `ModelGenerator` with **no** `MirrorShape`. Running `artisan teleframe:regenerate` would wipe `src/Schema/Generated/Models` and emit only the 11 anchors. The pin **survives** the wipe — the emitted models still `extends TfMirrorModel` — but only **254 models would exist to inherit it instead of 265**, and the 11 anchors declare **0 relations**. So the leak does not return; the **coverage** collapses. Fixing this is urgent on its own schedule and is deliberately not absorbed into a tenant-pin lane.

### Two docblocks that assert things the code does not do — recorded so they are not believed
1. **The generator's docblock says the dropped `account_id` leg "is enforced by `AccountScope`."** False: `AccountScope::apply()` no-ops without a context, and `AccountContext::set()`/`::for()` have **zero callers in `src/`** (D-027). **All 682 docblock lines in the generated layer defer to that false claim.**
2. **It also claims the inverse side "passes the FULL composite column arrays."** All 211 `hasMany` pass **two scalar strings** — `tenantPair()` returns one pair. The claimed asymmetry does not exist.

A generated document that repeats a false claim 682 times is worse than no document: it converts an unverified assumption into an apparent authority. Both are corrected at the generator, which is the only place a fix survives regeneration.

## D-029 — `teleframe:regenerate` was deleting 253 models on every CI push, and the idempotence gate certified the mutilation

**Date:** 2026-10-05 · **Lane:** `REGEN-SAFE` · **Fixed:** `76545272`

### The defect, and why the green build hid it
`SchemaRegenerator::wipe()` deleted `src/Schema/Generated/Models`, and the Models pass constructed `ModelGenerator` with **no `MirrorShape`** — so regeneration emitted the 11 anchors and nothing else. Before: **12 models, 0 relations**. After: **265 models, 422 relations**.

The part that matters is not the command, it is the pipeline. `.gitlab-ci.yml:414` ran

```yaml
- php bin/regenerate            # no --out: IN-REPO, on every push
```
and `:419` then asserted the generated tree was clean.

**So CI deleted all 265 models, regenerated 11 anchors, and reported the mutilated tree as idempotent.** The idempotence gate could not catch the deletion **because the deletion was the operation under test** — it compared a destroyed tree against itself and called that a pass. This is the third instance today of the same shape: a gate that is *green about the wrong population* (the 255 "unexplained" audit rows, the 184 tables judged with no key read, and now this).

### The coverage gate compares three populations, and only one is authoritative
| | population | rule |
|---|---|---|
| **A** | mirror tables in the measured shape (`MirrorShape::tableNames()`) | **the authority** |
| **B** | model files about to be written | must **equal** A — the table→class map is a bijection |
| **C** | model files currently on disk | refuse if **C > B** |

Measured refusing values: `B=12, A=265` → refuses (shortfall 253 — the historical landmine); `C=265, B=3` → refuses; `A=0` → refuses; `A>0` with `0` relations → refuses. `--force` does **not** bypass the narrowing arm: force means "accept the constructor drift", **not** "delete files whose producer did not run".

### The old ±30% gate could not work, and was deliberately not widened
Constructor counts come from the **TL scheme**; the model layer comes from the **executed DDL**. Truncating the mirror therefore moved that number by **exactly zero**. A gate that cannot tell 265 from 11 is not a gate, and widening a constant would have hidden the defect rather than fixed it.

### The rule this adds
**A gate's population must be the one the property is actually about, and a destructive step must never be the thing a gate is verifying.** If a check runs the very operation whose damage it is meant to detect, the check is a rubber stamp. The idempotence assertion is now valid only because regeneration reproduces the tree byte-for-byte (`diff -rq` empty across 3397 files; two runs share hash `b8924e46`).

### Named and still owed
- `.gitlab-ci.yml:414` still runs a destructive in-repo step. Now harmless because regeneration is faithful, but a pipeline should not delete a tree to prove it can rebuild it — the two `--out` runs at `:411-412` already prove reproducibility without touching the repo.
- `src/Schema/Generated/migrations` remains in the wipe list while `MigrationGenerator` has **zero callers**, so a hand-placed file there would be deleted and never recreated.
- `tests/Concerns/RunsPostgresMigrations.php:200` still feeds that path.
- `RegenerationGoldenTest` was **already red** before this change (a stale `assertLessThan(50)` against 265 on disk) — re-derived to a measured 200–300 band.

### D-030 — the whole suite is green LOCALLY, and the MySQL track gained 305 assertions

**Date:** 2026-10-06 · **Integrator, measured after the unplanted-tenant sweep**

Every directory measured locally, one bounded run each (GitLab CI was ignored — upstream
failures made its output unreliable, and two suites it reported as failing were already
green locally):

| suite | result |
|---|---|
| **MySql (real 8.4.11)** | **OK (68 tests, 3220 assertions)** |
| Schema | OK (515 tests, 25910 assertions) |
| Core | OK (426 tests, 8227 assertions) |
| Laravel | OK (446 tests, 1829 assertions) |
| Mirror | OK (92 tests, 4534 assertions) |
| Handler | OK (186 tests, 392 assertions) |
| Backup | 172 tests / 1043 assertions, 1 skip |
| Bus | OK (109 tests, 287 assertions), 6 skips |
| Backfill 46/234 · Credentials 75/285 · Console 95/491 · Identity 78/146 · Message 55/127 · Daemon 19/42 · Live 15/49 · Standalone 44/164 · Bot 8/15 | |

`php bin/scan-credentials.php` exit 0 · `php bin/verify-shard-partition.php` exit 0 (4499 tests, every test in exactly one shard) · regeneration byte-for-byte reproducible at exit 0.

**THE NUMBER THAT MATTERS MOST IS THE ASSERTION COUNT, NOT THE TEST COUNT.** MySQL went **2915 → 3220 assertions**, +305, with the same 68 tests. Every one of those is an assertion that used to be **skipped and now executes**, because foreign-key enforcement stopped the fixture short of the code under test. The suite did not grow more thorough by adding tests — it grew more thorough by *un-skipping the ones it already had*.

That is the whole arc of the FK work in one line: a gate that was green because it was not reaching the code is worth less than a gate that is red until it does.

### The three ways I got the DIAGNOSIS wrong, recorded because they are the reusable lesson
1. **A stall is not a hang.** `tests/Schema` sat at 39% and I blamed a test. It was host contention (load 21) plus a stale log; the suite is fine in ~9 minutes on an idle box.
2. **A liveness check that matches a wrapper lies.** What looked like a hanging test was the `timeout` process sitting in `do_wait` after its child had exited with `OK (11 tests, 35 assertions)`. Checking `/proc/PID/wchan` and the log's own last line is what separated busy from finished.
3. **A command that produced no log may never have run.** A `--debug` run "hung" with an empty log because the launching shell was itself killed. Absence of output was absence of execution, not evidence of a hang.

**A false-positive diagnosis costs more than a slow one: it sends you editing the wrong file, and the edit then has to be reverted.**

## D-031 — POSTGRES FOUND A REAL FIDELITY GAP THAT MySQL COULD NOT: `int` cannot auto-cast to `bigint`

**Date:** 2026-10-06 · **Integrator, first local `tests/Pg` run** · **UNRESOLVED, reported**

### The finding
```
SQLSTATE[42804]: Datatype mismatch: 7 ERROR:  column "id" cannot be cast automatically to type bigint
HINT:  You might need to specify "USING id::bigint".
SQL: alter table "tf_saved_star_gifts_gift" alter column "id" type bigint, …
```
Six of four files' tests fail this way. `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` is *trying* to repair the key and **fails on Postgres**.

### Why this is exactly the infidelity the copy directive is about
`src/Schema/schema/mirror-catalog.json` and the fidelity audit already record it as **C3**:

| | |
|---|---|
| table | `tf_stars_transactions_stargift` / `tf_saved_star_gifts_gift` |
| TL says | `long` — "a signed 64-bit value" |
| the column is | **varchar** |
| the audit's own verdict | *"declare it int width 64; a Telegram `long` is 64 bits and a 32-bit column is a truncation, not a translation"* |

So the column is not merely narrow, it is the **wrong type entirely** — a `varchar` standing in for a 64-bit integer. And the migration attempting the repair cannot complete it.

### 🔴 WHY MYSQL NEVER FOUND IT, AND WHY THAT IS THE POINT
MySQL **silently widens** `int → bigint`. The MySQL track is green — OK (68 tests, 3220
assertions) on real 8.4.11 — and it will stay green while this is wrong, because on that
engine the retype *succeeds*. **Postgres refuses the implicit cast, so it is the only one of
the two engines that can tell us the column was never the right type.**

This is the strongest evidence yet for the standing rule that **SQLite alone is not a
sufficient truth gate**: SQLite reports `integer` for both `integer()` and `bigInteger()`,
MySQL widens quietly, and only Postgres raises 42804. Three engines, three different
silences, one defect.

### The decision NOT taken here
The repair needs `USING id::bigint` **and** the data present must be castable — a varchar
holding a non-numeric value would fail the `USING` cast too. So the honest order is:
1. measure what `tf_saved_star_gifts_gift.id` actually contains,
2. if numeric, retype via `bigint` with an explicit `USING`,
3. if not, the column's *contents* are the infidelity, not its type, and the data is wrong
   before the schema is.

**I have not touched the migration.** Changing a shipped column type is a schema decision,
and this one is entangled with an already-recorded fidelity gap (C3) and its sibling (C5,
where the audit says `gift_num` is a scalar on the wire but a live child table exists here
— a fabricated relationship). Landing a partial fix for C3 while C5 is open would make the
audit *less* honest, not more.

`tests/Pg` is opt-in per `AGENTS.md` and has therefore never run on a regular loop, which
is why a defect a Postgres migration hits on its first execution sat open. **A gate nobody
runs is not a gate** — the same sentence as D-029's shard partition, arriving from the other
direction.

### D-031 ADDENDUM — the root cause is a shared helper, and it affects 42 tables, not one
Measured, not inferred:
```php
// src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:559
private static function factKey(Blueprint $table, string $key): void
{
    $table->unsignedBigInteger('account_id');
    $table->string($key, 255);        // ← $table->id is varchar(255)
}
```
`grep -c "factKey($table"` → **42 call sites**. So `tf_saved_star_gifts_gift.id` is not one
mistyped column: it is the output of a helper that types **every** union-parent key as
`varchar(255)` because the TL calls those constructors `scalar`, and a scalar was given the
most permissive column that would hold it.

**That is the actual infidelity, stated plainly: `scalar` in the `.tl` means "one value of
unspecified width", and the mirror resolved that ambiguity by choosing `varchar` for
everything — which is safe to write and wrong to read.** A Telegram `long` arriving through
that path becomes text, and a Postgres migration that later tries to give it back its real
type has no numeric guarantee to cast from.

So the fix is NOT one `USING id::bigint`. It is a **typing decision per TL constructor**:
each `scalar` field must be resolved to the width the wire actually uses (`long` → bigint,
`int` → integer), which is exactly the work the fidelity audit's C3 row describes and exactly
what cannot be done by widening a column after the fact.

**Consequence for sequencing, and it is the important part:** this is a schema-wide decision
touching 42 tables and their children, entangled with C5's fabricated `gift_num` child table.
It cannot be landed as a drive-by. It needs its own plan, and until that plan runs, `tests/Pg`
is the gate that will keep saying so — which is precisely why it must not stay opt-in.

## D-032 — "the other engines" is where assumptions live: three dialect defects, ONE shape

**Date:** 2026-10-06 · **Integrator · closed at `66ed903f`**

Three separate defects in one session shared a single shape: **a branch written for the two
engines you happened to test, silently wrong on the third.**

| # | code assumed | reality | who found it |
|---|---|---|---|
| 1 | `->change()` emits a legal ALTER | Postgres needs `USING id::bigint`; MySQL widens silently | `tests/Pg` on its first run |
| 2 | seeding `telegram_accounts.id` plants the tenant | the retargeted FK reads `user_id` (D-022) | `tests/Pg` |
| 3 | `isPostgres()` ⇒ else is MySQL | the **else** was SQLite, and `MODIFY` is MySQL-only | **`bin/audit-fidelity.php` crashing** |

Number 3 was mine, introduced while fixing number 1, and it is the one worth remembering:

```
SQLSTATE[HY000]: General error: 1 near "MODIFY": syntax error
SQL: ALTER TABLE `tf_saved_star_gifts_gift` MODIFY `id` BIGINT
```

A two-way dialect branch is a three-way bug waiting for the third engine, **and the
least-tested engine is the one nobody remembers to enumerate.** It was caught by the fidelity
audit *crashing* — not by a gate of mine reporting a problem, which is the worst way to
discover your own regression: the tool that was previously producing a report produced
nothing at all, and only the exit code said so.

### The rule, and it replaces hand-written dialect pairs
**Enumerate every driver explicitly and let an unrecognised one fall through to the schema
builder, which already knows the dialect.** Never let `else` mean "MySQL". The fix:

```php
if ($this->driver() === 'pgsql') { /* … USING id::bigint … */ return; }
if ($this->driver() === 'mysql') { /* … MODIFY … BIGINT … */  return; }
// any other driver, SQLite included: the builder already knows the dialect
Schema::table($table, fn (Blueprint $b) => $b->bigInteger('id')->change());
```

SQLite accepts neither form and cannot express the width at all — so letting the builder
choose is not a fallback, it is the **correct** answer for that engine, and the audit then
*measures* the shape instead of the migration pretending to enforce it.

### Why this belongs in doctrine and not a commit message
The identical shape already appeared in test fixtures, where a literal scan for
`'account_id' => N` missed every id delivered as a **method argument** (`upsertBucket(7, …)`),
and in a table-count pin that was only ever re-measured on the engine whose number was
believed. **All four were invisible on the engine that was green.** The common defect is not
dialect-specific: it is treating the surface you tested as the surface that exists.

### C5 CLOSED — and the lesson is that ONE table broke FOUR gates, each reporting a DIFFERENT honest number

**Date:** 2026-10-06, committed `5cfa93ed`. The audit is the proof:
`comparisons=82 COPYING-GAP=6` → `comparisons=81 COPYING-GAP=5`.

Folding `gift_num` onto `tf_saved_star_gifts_gift` retired a table **and** an edge, and every
gate that touched it reported a different **true** number:

| gate | what it said | the truth |
|---|---|---|
| `CuratedDialMigratesOnMysqlTest` | the table must exist | it scraped `Schema::create` — history, not survival |
| MySQL tenant-FK floor | 264 expected, 263 found | `000700` pins what **it** saw; the final dial has one less |
| `TenantAccountForeignKeyTest` | count mismatch | its `down()`-refusal proof never reached the guard it exists to test |
| `TfMessagesServiceIsNotAChildTest` | 207 ≠ 206 | one derived relation legitimately disappeared |

**"How many tenant tables exist" has TWO honest answers depending on WHEN you ask**, and no
single constant can hold both. So the migration keeps **264** — genuinely what it saw, and it
must refuse on a mismatch by design — while the two gates that measure the **final** dial take
pin-minus-retired.

### The two wrong first attempts, kept because they are the reusable part
1. **Decrementing the pin to 263.** `000700` really does discover 264 at its point in the dial
   and refuses on a mismatch. Moving the pin does not fix a run; it **breaks an install**.
2. **Counting every `tf_*` constant.** The fold declares `CHILD`, a column, and two constraint
   names; my first retirement scan matched all four and computed `264 - 4 = 260`. Only what is
   passed to a `drop` counts. **A migration's constants are not its table list** — and a scan
   that treats them as one returns a *plausible* wrong number, which is the most expensive
   kind of wrong.

### A near-miss worth recording
A gate that scrapes `Schema::create` to assert what the dial **produces** is really asserting
what it once **created**. Until the first migration dropped a table, those two questions were
indistinguishable — so the assertion looked airtight right up until it became wrong.

---

## D-033 — the canonical tenant key is `telegram_accounts.user_id`, and all 264 tenant FKs already point at it

**What was decided.** `telegram_accounts.user_id` — the bare 64-bit `long` Telegram user id — is the
canonical tenant key. Every mirror table's `account_id` FK references it. No tenant FK targets
`telegram_accounts.id`. `id` remains an auto-increment surrogate for local row addressing only.

**This closes D-028, and it closes it in the direction the fix already went.** The open question was
which of two columns the tenant FKs should aim at. They should aim at `user_id`, and after the
`000100` (unsigned + unique parent fix) → `000200` (retarget the six) → `000700` (bulk add the rest)
sequence they already do. So D-028 was never a pending migration; it was a **pending justification**.

### The TL evidence, and why it settles the question rather than merely supporting it

```
src/Schema/schema/sources/api_full.tl:88   userEmpty#d3bc4b7a id:long = User;
src/Schema/schema/sources/api_full.tl:89   user#31774388 flags:# … bot:flags.14?true … id:long access_hash:flags.0?long … = User;
src/Schema/schema/sources/api_full.tl:22   inputUser#f21158c6 user_id:long access_hash:long = InputUser;
src/Schema/schema/sources/api_full.tl:73   peerUser#59511722 user_id:long = Peer;
```

1. **`id:long` is unconditional.** It carries no `flags.N?` qualifier, so every `user` — including
   `userEmpty` — has one. It is the only unconditional numeric field in the constructor.
2. **`account_id` occurs 0 times** in `api_full.tl`, `api.tl`, `mtproto.tl` and `mtproto_full.tl`.
   **Telegram has no notion of an account id distinct from a user id.** This is the decisive line,
   and it is independent of any convention this repo invented.
3. **There is no box type.** `longUserId` / `LongUserId` / `UserId` occur 0 times across all four
   files. The 64-bit width is declared bare: `long ? = Long;` (mtproto.tl:4).
4. **A bot is a user.** `bot:flags.14?true` is a *flag on `user`*, with `id:long` unconditional
   beside it. Bots share the id space, so a tenant key cannot be bot-vs-user distinct.
5. **The auth-key layer is disjoint from the user-identity layer.** `authorization#ad01d61d`
   (api_full.tl:656) carries `hash:long`, not a user id; the identity arrives only nested in a
   `User` via `auth.authorization#2ea2c0d4 … user:User` (api_full.tl:232). So an account's "auth
   identity" and its "tenant identity" are different things, and only the latter is a real key.

### The repo facts, measured

`telegram_accounts`: `id` = BIGINT UNSIGNED auto-increment PK (`2026_09_09_000201:24`);
`user_id` = nullable `bigInteger` at create (`:28`), made UNSIGNED **and UNIQUE** by
`2026_10_04_000100_make_user_id_unsigned_unique.php`. Nothing back-fills one from the other, so a
row may legitimately be `id=1, user_id=NULL` — the surrogate exists to address the row, the natural
key exists to be referenced.

The six `.ID` declarations survive only as **shipped history**. `2026_10_04_000200_retarget_tenant_foreign_keys.php`
retargets exactly those six (`tf_updates`, `tf_update_routing`, `tf_update_state`,
`tf_channel_participants`, `tf_channel_updates`, `tf_update_differences`) to `user_id`; `000700` adds
`{table}_acc_tenant_fk → user_id` for the remaining 258 via a discovery loop asserting
`EXPECTED_TENANT_TABLES = 264`. **6 + 258 = 264, and 0 effective FKs point at `.ID`.**

### Why the signedness coupling forces this migration ORDER (not just this target)

Create ships `user_id` **signed** while every `tf_*.account_id` is **unsigned**, and MySQL rejects
that pairing at DDL with **ERROR 3780**. The parent must therefore be fixed *before* the children
reference it, and a child cannot reference `user_id` until it is UNIQUE. Hence the three-step order
`000100` (unsigned+unique) → `000200` (retarget the six) → `000700` (bulk add). The order is not
stylistic; each step is a precondition of the next.

### What the gates already assert (so nothing needed changing)

`TenantForeignKeyTargetTest`, `TenantAccountForeignKeyTest:393`, `RelationIntegrityTest:260` and
`Pg/DeferredFkTest:188` all assert `user_id` already. `CuratedDialMigratesOnMysqlTest` filters on
count only, not on `REFERENCED_COLUMN_NAME`, so it is target-agnostic and passes either way — worth
knowing, because it means that gate could **not** have caught a regression here.

### Alternatives considered and rejected

- **`.ID` as the tenant key.** Rejected: it is an auto-increment surrogate absent from the TL, it is
  not Telegram's identity, and it makes every install's tenant ids depend on insertion order.
- **A separate `account_id` concept.** Rejected by a direct negative: the string occurs zero times
  in all four TL files.
- **Making `user_id` NOT NULL.** Deliberately **not** done. A tenant-less credential row is a real
  state here (an authorized session not yet bound to a user id), and forcing NOT NULL would trade a
  representable state for a migration-order hazard. NULL is what the create migration already says.

### What would make this wrong

- Evidence that Telegram distinguishes an account from a user anywhere in a layer **above** 227, or
  in the server's SQL schema (the `.tl` files describe the wire API, not Telegram's own tables).
  That would reopen the question of what a *tenant* means, though not of what a *user id* is.
- Evidence that an install must accept two accounts sharing one `user_id` — which would falsify the
  UNIQUE in `000100` and with it the FK target's required parent uniqueness.
- A real FK observed in the wild pointing at `telegram_accounts(id)` for a `tf_*` table, which would
  mean the retarget was wrong rather than merely later.

### One correction recorded, because a wrong premise is more expensive than a wrong answer

The research brief asserted `schema/sources/TL_telegram_v227.tl` was the file of record and that it
does not exist. **Both halves were wrong: the path exists**, and the layer-227 schema is *also*
present at `src/Schema/schema/sources/api_full.tl` (self-identifying `// LAYER 227` at line 3039;
`api.tl` is layer 229). The substantive conclusion was re-verified against the real file — `account_id`
0 occurrences, `id:long` unconditional — before being accepted. **A lane that reports "your premise is
wrong" must be checked on the premise before its conclusion is used.**

---

## D-034 — Heavy Telegram data stays RELATIONAL, and the archive answer is "a bounded replay buffer, not a document store"

**Date:** 2026-10-08 · **Lane:** L0, from a 4-lane read-only research wave (storage inventory · charset/collation audit · TL→SQL type audit · online architecture research) · **Supersedes:** nothing

### The question asked

The operator asked two questions: (1) should heavy Telegram data live in an **archive store**, and if the
relations are certain, can it be archived anyway or must it stay in a relational DB? (2) the data-type and
utf-charset selections need to be efficient and correct.

The second question had a real defect inside it, and finding it is part of this decision.

### Decision 1 — RELATIONAL is the store. No document store, no ClickHouse, no Parquet lake.

Telegram's relations are not merely "certain"; they are **first-party documented and stable**. The authority
says so in the protocol itself:

- `https://core.telegram.org/api/peers` — the peer `id` is "a unique 64-bit ID… **This field should be used as
  primary key** in the channel, chat and user databases."
- `https://core.telegram.org/api/bots/ids` — the user/chat/channel id sequences **overlap**, so the type leg
  is mandatory. This is why `peer_type` + `peer_id` travel together everywhere in the mirror.
- `https://core.telegram.org/tdlib/getting-started` — "Each message belongs to some chat and has a unique
  identifier within that chat." That is exactly why `tf_messages` is keyed
  `(account_id, peer_type, peer_id, id)` and **not** `(account_id, id)`: a 2-column key silently overwrote
  **80.98%** of a real account's history (`src/Teleframe/Ingest/UpdateIngestor.php:590-604`).

The decisive evidence is Telegram's **own reference client**. TDLib's `MessageDb.cpp`:

```sql
CREATE TABLE IF NOT EXISTS messages (dialog_id INT8, message_id INT8, …, data BLOB, …, text STRING, …,
  PRIMARY KEY (dialog_id, message_id))
```

**One row per message, keyed on the documented stable relation, with the payload as one opaque blob.** That is
Telegram answering this exact question, and the answer is a **hybrid**: relations for identity, a blob for
payload, one denormalised text column plus an FTS5 external-content index.

A document store is disqualified by its own vendor documentation. ClickHouse:
"[ClickHouse] has no notion of foreign keys… referential integrity is left to the user to manage at an
application level" (`clickhouse.com/docs/guides/clickhouse/data-modelling/schema-design`); its own
denormalisation rules say "**Avoid denormalizing high cardinality relationships**" and "**Avoid
denormalization on frequently updated data**" — and a Telegram message has `views`, `forwards` and
`reactions` counters that mutate for years, with unbounded nested 1:N (`entities`, media, reactions). Those
are precisely the two shapes ClickHouse tells you not to denormalise. It also cannot serve B-tree secondary
indexes, because "there are no individual rows on the disk to add to the index".

**The honest limit of this evidence, recorded because a decision built on hearsay is worthless:** the widely
quoted Telegram "64 clusters, sharded MySQL, denormalised message rows" figures are **secondhand**. A
first-party fetch of `/api/datacenter`, `/techfaq`, `/api/peers`, `/api/entities`, `/constructor/message`,
`/api/bots/ids` and `/faq` returned **no** cluster count, shard count, MySQL version or denormalisation
rationale, and `core.telegram.org/api/schema` + `/library/storages` are 404. The server source is closed. **This
decision does not rest on those numbers** — it rests on the protocol documentation and TDLib above, which are
first-party and fetched.

### Decision 2 — the "archive" is a BOUNDED REPLAY BUFFER, and it already exists.

The operator's "archive or not" is the wrong axis, because the repo already answered it. **The raw update is
never archived at all.** The raw JSON lives only in the Redis stream until ack, then is gone; only decomposed
columns persist.

- Split point: `src/Teleframe/Bus/IngestConsumer.php:464-478`.
- The legacy JSONB column was deliberately removed — `src/Teleframe/Ingest/UpdateIngestor.php:28-31`:
  "Phase C re-pointed the write path off the legacy contract (constructor_id FK, **tl_data JSONB**, extracted
  legacy columns…)" and "**No tl_data**, no constructor_id".
- `tf_updates` is the update fact log and has **four** columns, none of them the payload
  (`2026_09_14_200030_create_tf_updates_tables.php:40-46`), with the rule at `:25-26`: "Optional flag-gated
  fields become 1:1 child tables (zero nullable, **zero JSON**)".

So the existing design is already the right one: bounded stream (≈50 000 entries, `RedisStreamSink.php:31`) +
dead-letter (10 000, `IngestConsumer.php:89`) + unbounded decomposed mirror + **no TTL** (`TtlJanitor.php:24-29`
— `TTL_TABLES` is an explicitly empty array). `docs/bus.md:42` states the intent outright: "Postgres is the
truth — **do not treat the stream as update history**."

**Adding an archive store would be net-negative:** it duplicates the truth, and the one thing an archive is
for — replaying what you no longer have — is already served by `src/Teleframe/Backfill/` (quota-sliced
`messages.getHistory`) with its cursor in `tf_backfill_cursors`.

### Decision 3 — the certain/opaque split, which is where the data-type rules live

**Certain → typed integer + index + real FK.** `account_id` (`bigint`, FK → `telegram_accounts.user_id`,
260 cross-layer FKs); `peer_id`+`peer_type`; `from_id_type`/`from_id_id`; `reply_to_*`; `channel_id`,
`max_id`, `read_max_id`; `document_id`; `access_hash` (`bigint` — "required to generate InputPeer");
`dc_id` (`int`, a file is downloadable only from its DC).

**Opaque → TEXT/bytes, never relationally indexed.** `file_reference` and `waveform` (TL `bytes`);
`quote_text`; `entities.language`/`url`/`old_text`; the whole `tf_message_medias` subtree; the `constructor`
discriminator tag.

**The one that must never be joined:** `tf_messages_entities.offset`/`length` are **UTF-16 code-unit** offsets
(`EntityParser.php:392-398` computes them via `mb_convert_encoding(…'UTF-16LE')/2`). They are therefore **not**
byte or codepoint offsets into `tf_messages.message` and can never serve as a join key.

### Decision 4 — the data-type corrections this research forces

1. **`bytes` → lowercase hex in `TEXT` is CORRECT and stays.** Zero `binary`/`blob`/`varbinary` columns exist
   across all 57 migrations; `bin2hex()` at `MirrorFactDecomposer.php:717` is the only encode, `hex2bin()` at
   the MTProto call. Rationale (`bin/audit-fidelity.php:673-677`): MySQL/InnoDB cannot index a BLOB without a
   prefix length, and hex is pure ASCII so the utf8mb4 4-bytes-per-char reservation never applies.
2. **⚠ THE TWO "COPYING-GAP" ID COLUMNS ARE A FALSE POSITIVE — DO NOT RETYPE THEM.** The committed
   `docs/schema/fidelity-audit.md` demands `tf_stars_transactions_extended_media.id` and
   `tf_stars_transactions_stargift.id` become INT/BIGINT. **They must not.** Both are the **parent key leg**
   carried down by `factKey()` → `string($key, 255)`, i.e. `starsTransaction#13659eb0 … id:string`, an opaque
   Telegram handle. The audit compared it against an unrelated union member's `id`. The tool's own uncommitted
   diff measures the real consequence on MySQL 8.4.11: `ALTER … MODIFY id BIGINT NOT NULL` →
   `SQLSTATE[HY000] 3780 Referencing column 'id' and referenced column 'id' … are incompatible`, and "were it
   possible it would **TRUNCATE** Telegram's opaque transaction id into an integer — the exact infidelity this
   tool exists to catch, committed by the tool that was reporting it." **Blast radius if acted on wrongly: 21
   sibling children of `tf_stars_transactions` all carry the same leg.**
3. **`message.id` is TL `int` (32-bit), and `integer()` is CORRECT.** `message#7600b9d3 … id:int date:int`.
   13 `->integer('id')` occurrences are right, not defects. What is `long`: `user.id`, `chat.id`, `channel.id`,
   `via_bot_id`, `paid_message_stars`, `effect`, `grouped_id`.
4. **Money is not double.** The 4 `double` columns are all durations (`tf_documents.duration`,
   `video_start_ts`×2, `tf_photos.video_start_ts`). Stars are integer-units + `nanos`
   (`starsAmountColumns()`, `2026_09_14_200040:574-579`).
5. **`int128`/`int256` → TEXT → PHP `string` is currently LATENT, not live.** Zero occurrences in
   `mirror-catalog.json`/`mirror-shape.json`; they exist only in the MTProto layer and on two API methods'
   `public_key`, which reaches no `tf_*` table. It becomes live the moment a `public_key` field is mirrored —
   at which point `numeric(39,0)`/`numeric(77,0)` is the fix. (The repo's `int256` width of 78 is over by one
   digit; signed 2²⁵⁵−1 is **77** digits, verified locally via GMP. Harmless, but asymmetric with `int128`'s
   exact 39.)
6. **`!X` drives NOTHING in the mirror.** `TlParam::isAny()` has exactly two callers repo-wide, both in
   `DtoGenerator.php`. Nullability comes entirely from the hand-curated shape string's `NOT NULL` suffix, so
   `flags.N?X` conditional fields and bare `%X` are **indistinguishable from the storage layer**. That is the
   structural gap; C4 currently reports 0 findings because it compares against the same curation.

### Alternatives considered and rejected

- **ClickHouse for messages.** Rejected on its own docs: no FKs, no B-tree secondary indexes, and its
  denormalisation guidance is violated by the exact shape of the data. Independent research found **no**
  published ClickHouse Telegram-message schema — a query for one returned "No results found". The pattern is
  unproven for this workload, not merely suboptimal.
- **MongoDB.** Could not be evaluated: all four MongoDB manual URLs returned 404 to the fetcher. **Any claim
  about MongoDB here is uncited and undecided**, and this decision does not rest on it.
- **Archive the decomposed mirror to object storage (Parquet/S3 Glacier).** Rejected **for now**, on cost
  arithmetic rather than principle: archived objects carry **40 KB** of metadata each and Glacier tiers carry
  **90-day / 180-day** minimum durations (aws.amazon.com/s3/pricing), so per-message files are a bad fit —
  it would need large batched files. **Revisit when a retention window is actually declared**, which the repo
  currently states nowhere.
- **A hybrid storing the payload as a blob beside the relations (TDLib's exact shape).** **Not rejected — it
  is the strongest candidate and is NOT yet decided.** It would collapse the permitted 40-rows-per-message
  footprint toward TDLib's 1. But it trades away queryable decomposed columns, and the repo's own value
  proposition is the decomposed mirror. **This is the live fork, and it needs the operator's call** — see below.
- **Switching search to an engine-native FTS.** Rejected: the repo's documented position (`…000300:19-39`) is
  that the three shipped drivers have structurally divergent full-text stories and that tokenising in PHP is
  the only path byte-identical on all three. That remains correct. Note the FTS5 objection is **narrower than
  the docblock implies** — Telegram's own client uses `CREATE VIRTUAL TABLE messages_fts USING fts5(text,
  content='messages', …)` with delete/insert triggers — so "not expressible portably" is a choice about the
  three drivers, not a property of SQLite.

### What would make this wrong

- **The one genuine fork, for the operator to decide:** keep full decomposition (40 tables reachable per
  message, everything queryable) **or** adopt TDLib's hybrid (1 row + a payload blob + a denormalised text
  column, dramatically fewer rows, payload opaque until parsed). The deciding number is **how many of the 40
  tables a typical channel post actually touches** — the schema *permits* 40, but a plain text post may touch
  6. **That is measurable only against live mirror data, and it is the measurement I would take before
  revisiting this.**
- Measured data access patterns that never touch the child tables would falsify the decomposition's value.
- A retention requirement that exceeds what Postgres on one host holds — the repo states **no** row volume, no
  growth rate and no retention window anywhere in `docs/scaling.md`, which is itself the finding: every cost
  comparison above is conditional on a window nobody has declared.
- Evidence that Telegram's own server has moved off MySQL. **No first-party evidence either way exists.**

### Two live defects found by this research that are NOT part of the decision

Recorded here because they are facts, cheap to fix, and each would silently corrupt data:

1. **⚠ `bytes` is `string('bytes', 2048)` in the curated dial ⇒ a hard cap of 1024 raw bytes**, because the
   content is hex-ASCII. Three columns (`2026_09_14_200020:68`, `…021:36`, `…023:56`). **No docblock justifies
   the 2048**, and the audit's own canonical expectation for `bytes` is unbounded `text`. Overflow raises MySQL
   1406/1265 — both in `VALUE_NOT_STORABLE_MYSQL_CODES` (`MirrorFactWriter.php:349`) — so such a row is
   **silently skipped as a per-row degradation**, not surfaced. `MirrorFieldDecomposer::hexLengthForBytes()`
   returns 0 unconditionally and is **never called**.
2. **⚠ No Unicode normalisation exists anywhere in `src/`.** `mb_strtolower()` is the only case-folding and it
   produces neither NFC nor NFD, so a decomposed `é` (e+U+0301) and a precomposed `é` (U+00E9) index as two
   different tokens and neither matches the other — the exact failure UAX #15 exists to prevent. The search
   path depends on byte-identical agreement between writer and reader tokenizer
   (`src/Teleframe/Ingest/MessageSearchIndexer.php:175-181`), so canonical equivalence breaks it **silently, in
   the direction that produces false negatives**. UAX #15: "If two strings x and y are canonical equivalents, then
   `toNFC(x) = toNFC(y)`" — and normalisation "is also used **when storing text** to ensure that the text is
   stored in a consistent representation". Apply **NFC only**; UAX #15 warns Normalization Forms KC and KD
   "must not be blindly applied to arbitrary text" because they erase formatting distinctions and break
   round-tripping.

### Correction recorded, because a wrong premise costs more than a wrong answer

**A second premise error, found by the lane that fixed defect 2, and it was mine.** I cited
`src/Teleframe/Message/MessageSearchIndexer.php` in the dispatch brief. **That file does not exist.** The real
path is **`src/Teleframe/Ingest/MessageSearchIndexer.php`** — it lives under `Ingest/`, not `Message/`. The
executing lane checked the path instead of trusting the brief, found the real file, and worked there; a lane
that had obeyed the brief literally would have created a duplicate class at a path nothing autoloads from the
package root. **An agent that verifies a brief's paths against the tree is worth more than one that obeys it.**

The brief's premise that `varchar(191)` is this repo's convention is **false**. It occurs **exactly once**, on
an **unindexed** column (`tf_store_objects.mime`), and matches MySQL's *legacy* 767-byte arithmetic. The
enforced rule is **`string(…, 255)`** — `tests/Schema/MySqlDialPortabilityTest.php:577-578`: "string PK column
must be `string('id', 255)`". A second premise correction: MySQL's docs never state "255 utf8mb4 chars = 1020
bytes" as a rule; the documented DYNAMIC ceiling is **768 characters** (3072 bytes). The repo's arithmetic is
correct and conservative (255 ≪ 768), but its phrasing describes a byte count the docs do not present as a
threshold.

---

## D-035 — GitHub Actions is the only CI runner; GitLab is reduced to the private/public separation, and the split is enforced by a gate

**Date:** 2026-10-08 · **Lane:** L0 (platform decision, made directly by the operator) · **Supersedes:** the implicit "GitLab CE is the CI of record" posture carried by `.gitlab-ci.yml`

### The decision

1. **All CI/CD moves to GitHub Actions** on GitHub-hosted runners. `origin`
   (`https://github.com/MeRezaRezaei/teleframe`) becomes the code of record for CI, not a read-only mirror.
2. **GitLab is demoted to exactly one job: private/public separation.** It keeps the full private repository
   (`teleframe-private`) and the job that produces the public tree. Every verification lane — the PHP 8.3/8.4
   matrix, the sharded suite, the pg and mysql tracks, regen idempotence, the credential guard — leaves GitLab.
3. **The public repository contains zero internal scaffolding.** `.brain/`, `.ledger/`, `.opencode-ci/`,
   `inspection-snapshot/`, `docs/verbatim/`, `docs/subagents/`, `docs/evidence/`, `docs/agent-registry.md`,
   `docs/agent-identities.md`, `docs/decisions.md`, `docs/plans/`, `HANDOFF.md`, `.warm-ledger.json` and
   `.credential-guard-baseline` are private-only, and **a gate fails the build if any of them is tracked.**
4. **The public tree is produced by an explicit ALLOWLIST, not a denylist.** A denylist is a list of the
   internal things we remembered; an allowlist is a list of the things that are genuinely public, and it fails
   closed when something new is added.

### Why

The decisive fact is not a feature comparison — it is that **the self-hosted GitLab instance is the thing that
is cooking.** On the operator's own host, `ruby` (the GitLab monolith) holds ~1.1 GB RSS and a
`runner-refejash-*` container is live on a box reporting ~811 MB free of 63 GB, alongside two Qdrant instances,
the Laravel stack, and several long-running agent processes. GitHub-hosted runners move every job off that box
entirely, and GitLab's genuine advantages (integrated registry/packages/SAST) sit in the Ultimate tier, which a
free CE instance does not have — so the current arrangement buys the RAM cost and none of the payoff.

The cost side is genuinely zero: this repository is public, and GitHub's own billing reference states Actions
usage "is free for self-hosted runners and for public repositories that use standard GitHub-hosted runners."
Not a free tier — free.

The porting cost is real but mechanical: `.gitlab-ci.yml` is 1272 lines across 9 stages and 14 job groups, and it
carries a large amount of hard-won institutional knowledge (shard timings, the 3600 s composer budget, the 1 G
`memory_limit`, `GIT_DEPTH: 0` as a coverage requirement rather than a speed setting). That knowledge is
preserved in the port as comments — a port that keeps the commands and drops the reasoning would produce a
pipeline that cannot be reasoned about later, which is worse than the pipeline it replaces.

The allowlist over the denylist is the load-bearing part of point 4: this repository has 5568 tracked files and
gained 442 files under `docs/` alone. A denylist would have let `docs/agent-registry.md` and `.warm-ledger.json`
through, and would keep passing as the internal surface grew.

### Alternatives considered and rejected

- **Keep self-hosted GitLab and tune it.** Rejected: the constraint is the host, not the configuration. Six other
  projects share that runner, and the honest fix for "it competes with its neighbours" is more runners or no
  runner.
- **GitLab.com SaaS.** Rejected as a migration of equal cost: it re-solves the same problem with a different
  vendor, and public-repository CI minutes are not free there, whereas on GitHub they are.
- **Another self-hosted CI server (Woodpecker, Forgejo Actions, Drone).** Rejected: it is strictly *more*
  infrastructure to maintain than the thing being replaced, which is the opposite of the operator's stated goal.
  This remains the right answer only if a future requirement forbids any code leaving the host — at which point
  it becomes a `needs`-on-network decision, not a default.
- **History rewrite (`git filter-repo`) to strip the private paths.** Rejected: rewriting history would
  invalidate every existing open reference and break GitHub pull requests, in exchange for a tidier log. The split
  is done with a forward strip commit plus a per-path `merge=ours` attribute, so both repositories keep a
  shared, mergeable history.

### What would make this wrong

- **If GitHub ever rate-limits or deprecates free Actions on public repositories**, or the operator needs
  ephemeral-runner isolation guarantees that hosted runners do not provide, the cost model inverts and
  Woodpecker/Forgejo become the answer. The vendor's own billing page is the tripwire.
- **If public PR contribution volume grows enough that a hand-cherry-picked merge-back becomes a real queue**,
  the one-way private→public direction becomes the bottleneck and a second sync direction is owed.
- **If a private path must be *shared* with the public repo** (a spec, a changelog entry, a security advisory),
  the allowlist must gain a documented exception rather than the file leaking into a denylist gap.

**Open, and deliberately not decided here:** whether the private repository is a superset *branch* of the public
one or a separate repository entirely. The first keeps a single mergeable history; the second keeps zero coupling.
The strip commit plus per-path `merge=ours` makes the superset branch viable today, and that is the shape
implemented.

---

## D-036 — The agent's documentation moves OUT of `docs/` and INTO `.brain/`; `docs/` is retired as a location and keeps only user-facing module documentation

**Date:** 2026-10-08 · **Lane:** L0 (operator's ruling, executed by a 2-lane wave) · **Supersedes:** the split of D-035 only in one respect — it names `.brain/**` as the agent's home instead of describing the agent's docs as living "under docs/"

### The decision

The operator's words: *"inside all of those repos the docs must be merged into .brain the docs is the
old system and the codeg superpowers default not my brain and not suitable for keeping in project
publicly."*

`docs/` was two things at once: a public documentation surface and the private home of the agent's
own doctrine. Sixteen paths moved from the first into the second:

```
docs/verbatim.md  docs/verbatim/  docs/verbatims/     -> .brain/
docs/verbatim-{report,coverage,goals}.md              -> .brain/
docs/superpowers/  docs/subagents/  docs/evidence/    -> .brain/
docs/test-reports/  docs/plans/  docs/decisions.md    -> .brain/
docs/agent-registry.md  docs/agent-identities.md     -> .brain/
docs/repo-status.md  docs/what-has-been-done.md      -> .brain/
```

`docs/` keeps 37 files: `quickstart.md`, the per-module pages, and `usage/`, `reference/`, `schema/`,
`skills/`. Those are documentation for someone USING the package, and they ship.

### Why

`docs/` was the old system and `.brain/` is the operator's own. The codeg `superpowers` corpus under
`docs/superpowers/` is a vendored default, not his brain, and it is not what should be kept in a public
project. The split is not merely tidiness: `docs/` is inside the public allowlist's blast radius, and
442 tracked files there meant the public surface was defined by "whatever is not on the denylist"
rather than by intent. Moving the agent's material to `.brain/` — which is unconditionally private —
means the public `docs/` is now a short, explicit list.

### The two things this had to get right, and how

**1. Six symlinks pointed the other way.** `.brain/verbatim`, `.brain/plans` and four
`verbatim-*.md` files were symlinks INTO `docs/`. After the move they would have been dangling, and
`.brain/verbatim -> ../docs/verbatim` would have pointed at itself once the real directory arrived at
`.brain/verbatim`. They were removed as links — `rm`, verified with `[ -L ]` first — and the real
files placed underneath. `find .brain -xtype l` is empty.

**2. The verbatim generator writes to hardcoded paths.** `bin/build-verbatim-teleframe.py` had four
output paths (`VDIR`, `REPO_VDIR`, `AGENT_REVIEW_PATH`, `verbatim_md_path`) plus six path strings it
EMITS into the generated file. Changing only the four outputs would have produced a `.brain/verbatim.md`
whose own index still pointed at `docs/verbatim/`. All ten were changed, and the generator was re-run
to prove it is idempotent at its new home and that it creates nothing back under `docs/`.

### Alternatives considered and rejected

- **Keep `docs/superpowers/` public as design documentation.** Rejected: it is a vendored default, not
  the operator's own work, and publishing 107 files of it is exactly the "not suitable for keeping in
  project publicly" case.
- **Symlink `docs/` internal paths at `.brain/` instead of moving.** Rejected: git tracks symlinks, so
  a symlink in the public tree is a public link into a private path — and the allowlist would have to
  permit a symlink whose target the public repository does not have.
- **Rewrite the residual ~5,860 path references inside the raw verbatim archive.** Rejected: those are
  quoted historical text. Rewriting paths inside them alters recorded history, which is the one thing
  the archive exists to prevent. Navigational references (115 of them, in `ENTRYPOINT.md`,
  `repo-status.md`, `verbatim-coverage.md` and the `verbatim.md` index region) were fixed; the quoted
  body was not, and that boundary is deliberate.

### What would make this wrong

- **If a public reader needs the design specs**, this makes them unreachable from the public repository
  and the honest fix is a written `docs/superpowers/README.md` saying so — which `AGENTS.md`'s new
  "Specs and plans" section now does in prose.
- **If a tool outside this repository reads `docs/verbatim.md`**, it now finds nothing. The only known
  consumer is the generator, which was changed.
- **If a `.gitattributes` or a CI job hardcodes a `docs/` path**, this move breaks it silently. The
  known consumers were checked and updated; a path outside this repository would not be caught.

**Result:** 442 → 37 files in `docs/`, 11 → 411 in `.brain/`, and the exported public tree re-verified
green by the same gate — 5085 published, 488 held back, zero leaks.
