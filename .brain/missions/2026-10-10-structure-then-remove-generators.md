# Mission — 2026-10-10 — "make the structure, then remove the generators"

**Source verbatim:** `.brain/verbatim/2026-10-10-structure-then-remove-generators.md`
**Extracted by:** `open_code/StructureThenRemoveGenerators` (L1) · **Lane level:** L1
**Status:** ACTIVE — the goal index is `.brain/plans/goals-index.md`.

---

## 1. The verbatim, whole and unedited

> commit your work and continue until the moment my verbatims required for data structure we are going to make sure codes are logically found then we are going to let the generatores removed from project and after that we are ralaying on only the structure we have from the telegram mtproto and then this lets us make a map of all the realtions and data structrure i recomand using mysql or in general data base skills so you can make it porfound the reason is after all when we made the main strucutre the only thing that remains is simple adjustments in times that telegram updates things and the rest of data is always is in our data base query ablr uinsg eloquant models and its not an easy tihng but its very powerfull since the line of ingest lets us seprate the concern of data handling to telgram from what ever logic our app has and makes the loop preventation possible plus the fact that handleers will be events of redis carrying single id of update and the rest of app just provide data to the exact place it should handle this structure lets development of any app using telgram becomes very easy since my vision is to make this package to handle all the concerns one dev has about telegram and this is my new verbatim go on it

### The load-bearing clauses, quoted

| # | Clause | What it orders |
|---|---|---|
| 1 | *"we are going to make sure codes are logically found"* | **Gate 1 — proof of soundness, BEFORE any removal.** |
| 2 | *"then we are going to let the generatores removed from project"* | **Goal 2 — remove the generators.** Ordered strictly after 1. |
| 3 | *"after that rely only on the structure we have from the telegram mtproto"* | **Goal 3 — TL becomes the only authority.** |
| 4 | *"then this lets us make a map of all the realtions and data structrure"* | **Goal 4 — the relation map.** Depends on 3. |
| 5 | *"i recomand using mysql or in general data base skills so you can make it porfound"* | **Method constraint on Goal 4.** |
| 6 | *"the only thing that remains is simple adjustments in times that telegram updates things"* | **The optimisation target: maintenance cost, not the structure.** |
| 7 | *"the rest of data is always is in our data base query ablr uinsg eloquant models"* | **Eloquent is the operator's final result** — measured as unbuilt at D-025. |
| 8 | *"the line of ingest lets us seprate the concern of data handling to telgram from what ever logic our app has and makes the loop preventation possible"* | **Ingest is the seam.** Loop prevention is a property of the seam. |
| 9 | *"handleers will be events of redis carrying single id of update"* | **Handlers carry one update id, not payloads.** |
| 10 | *"this package to handle all the concerns one dev has about telegram"* | **The vision clause.** Not a deliverable; the reason for 1–4. |

---

## 2. What it demands of the project

Five ordered demands. The order is the operator's and it is load-bearing: each is
unsafe to attempt before its predecessor is closed by evidence.

1. **Prove the code is logically sound.** Not "tests pass" — a positive statement that
   the shipped relational structure is a faithful copy of Telegram's own data model,
   with no divergence that no storage reason explains.
2. **Remove the generators from the project.** The generator scripts stop being part of
   the deliverable. The *output* stays — it becomes hand-maintained, not regenerated.
3. **Rely only on the MTProto structure.** The `.tl` scheme becomes the single authority.
4. **Map all relations and data structure.** A first-class, deep, navigable artifact.
5. **Sustain it cheaply.** Clause 6 is the acceptance test of the whole design: after
   the structure exists, the only work Telegram may cause is *simple adjustments*.

---

## 3. What "logically sound" must MEAN here — checkable, not rhetorical

The word is the gate the whole verbatim hangs on, so it gets a definition with a
command per clause. A goal is not "sound" until **all** of these are true:

### 3.1 The fidelity invariant holds on a real engine

`bin/audit-fidelity.php` already encodes the operator's own doctrine — *"our job is not
designing, it is copying"* — as seven checks (C1 key width/signedness, C2 FK targets a
unique parent index, C3 column type vs TL, C4 nullability vs TL, C5 relations vs TL then
catalog, C6 cardinality vs wire, C7 primary key vs wire identity).

**MEASURED NOW** (`php bin/audit-fidelity.php --no-write`, SQLite):

```
verdicts  comparisons=51  COPYING-GAP=0  STORAGE-TRANSLATION=41  DELIBERATE=0  UNEXPLAINED=10
```

`COPYING-GAP=0` — but **the SQLite run explicitly cannot measure width or signedness**
(C1 is `NOT MEASURABLE ON THIS ENGINE`), and the two previously-identified C3 defects
were precisely width/signedness defects. **`COPYING-GAP=0` on SQLite is therefore an
incomplete result and closes nothing.** The MySQL run (`--engine=mysql`) is the one that
counts, and it has not been run against the current tree.

- **Sound means:** `php bin/audit-fidelity.php --engine=mysql` exits **0**.
- **Not sufficient:** exit 0. The tool's own exit contract is
  `UNEXPLAINED > 0 ? 1 : 0`, and 8 of the current 10 are the *audit's* blindness (4 blind
  parent tables), not schema defects. A blind auditor reporting 0 is not proof.

### 3.2 The auditor's blind spots are closed, not waived

386 columns have no derivable TL provenance. The auditor cannot resolve 4 parent tables
(`tf_bot_infos_description`, `tf_store_buckets`, `tf_update_routing`, `tf_updates_pts`).
**Sound means:** the blind-parent list is empty, or every remaining blind column carries a
written, individually-justified reason. A blind spot is a hole in the proof, and the whole
point of clause 1 is that the proof is the thing that authorises the removal.

### 3.3 The audit is a gate that runs, not a tool that is run by hand

**MEASURED:** `audit-fidelity` appears **nowhere** in `.github/workflows/`, `.gitlab-ci.yml`,
or `composer.json`. It is a manual tool. Its committed report is **STALE** —
`docs/schema/fidelity-audit.md` is dated 2026-10-08, HEAD is 2026-10-10, and
`--check` reports STALE and exits 1.

- **Sound means:** the audit (or a gate wrapping it) executes in CI on every push, and a
  committed report that is provably current.

### 3.4 The Eloquent layer reaches the relational truth — behaviourally

Clause 7 (*"the rest of data is always is in our data base query ablr uinsg eloquant
models"*) is the operator's stated final result. **MEASURED NOW:** 765 relation
declarations exist across `src/Schema/Generated/Models` (234 files) and
`src/Teleframe/Mirror/Models` (195 files) — this **supersedes D-025's "476 FKs, 0
relations"**, which is now stale. So the relation layer is built.

But D-025's second half stands and is the harder half: *"a declared-but-broken relation
returns null and is indistinguishable from an absent one, so source inspection alone
cannot close this."*

- **Sound means:** an update ingested through the **production path** is read back
  through Eloquent with the chain validating each other (row → parent → parent's parent →
  a child of the row), **and an orphan is not readable through the graph** — proven on a
  real engine, not inferred from source.

### 3.5 The whole existing gate set is green on the current tree

The recorded green numbers in `.brain/repo-status.md` are from **2026-09-21**; HEAD is
2026-10-10 and there are migrations dated `2026_10_10_*`. Those numbers are three weeks
stale and predate the current tree, including a concurrent lane's uncommitted
`2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`.

- **Sound means:** credential guard, phpstan (level 5), standalone smoke, full PHPUnit,
  regen idempotence, and the MySQL **and** Postgres tracks all run green **on the tree as
  it will be when the generators are removed**. A proof collected on a different tree is
  not a proof of this one.

### 3.6 What "logically sound" does NOT mean — recorded so it is not smuggled in

- It does **not** mean "the generators produced clean output". That is a property of the
  generators, and clause 2 removes them.
- It does **not** mean "the DDL has no defects". D-034 records real, accepted
  `STORAGE-TRANSLATION` divergences (41 of them) that are correct.
- It does **not** mean "the suite is green". D-029 records a gate that was green because
  it was deleting the population it claimed to check.

---

## 4. What "remove the generators" must MEAN precisely

### 4.1 The definition

**Delete the generator SCRIPTS. Keep the generated OUTPUT, committed, hand-maintained.**

The output is not "generated" after this change — it becomes source, exactly like
`src/Laravel/Migrations/**` already is. The `@generated` banner is removed because it
would become a lie: `bin/regenerate` would no longer exist to run.

This distinction is the whole of clause 2. A reading that deletes the output would delete
3,390 files and the 462 foreign keys they encode, and the verbatim nowhere asks for that.

### 4.2 MEASURED — what each generator is and what depends on it

34 files in `bin/`. The artifact-producing ones, with what actually consumes their output:

| generator | output | consumed by | in CI? |
|---|---|---|---|
| `bin/regenerate` (orchestrates `SchemaRegenerator`) | `src/Schema/Generated/**` (3,390 files, 14 MB) + `--ship` → curated migrations | **runtime autoload** + tests that `proc_open` it (`RegenerationGoldenTest`, `DataCoreReGenerationTest`, `RegenerateModelCoverageGateTest`) | **YES** — `regen-gates.yml` job `regen-idempotence` |
| `bin/generate-mirror-shape.php` | `mirror-shape.json` (663 KB, 258 tables) + `src/Schema/Generated/Models/**` | **runtime** (`MirrorShape::artifactPath()` ← `SchemaRegenerator.php:104`) | **NO.** Manual only. Requires live MySQL **and** SQLite. |
| `bin/generate-relation-graph.php` | `docs/schema/mirror-relation-graph.md` (823 lines) | a **test** execs it: `tests/Schema/RelationGraphIsCurrentTest.php:69` | **YES, indirectly** — `verify-php.yml` shard-4 |
| `bin/generate-endpoint-coverage.php` | `docs/schema/endpoint-coverage.md` | a **test** execs it: `tests/Schema/EndpointCoverageDocIsCurrentTest.php:66` | **YES, indirectly** — `verify-php.yml` shard-7 |
| `bin/generate-method-schema.php` | `methods-mtproto.json` (1.3 MB) | **runtime** — `MethodRegistry`, `SchemaLayer`, `TLRegistry`, `MirrorResultPolicy` | NO |
| `bin/generate-botapi-schema.php` | `methods-botapi.json` (390 KB) | **runtime** — same `src/Core/Schema/*` consumers | NO |
| `bin/generate-method-builders.php` | `src/Core/Methods/Generated/*` (6), `src/Bot/Methods/Generated/Bots.php` | **runtime** — `Methods.php:8-14` `use`s all 7 | NO |
| `bin/generate-rpc-catalog.php` | `RpcErrorCatalog.php` (139 KB) | **runtime** — `RpcExceptionResolver`, `PassportRefusal` | NO. **Has no `--check` mode at all.** |
| `bin/generate-skill-files.php` | 30 `.md` skill files | tests + docs | NO |
| `bin/generate-userscope-schema.php` | `UserScopeSchema.php` (92 KB) | **runtime** — `TLRegistry`, `PassportWireContract` | NO |

The orchestration split matters: **`bin/regenerate` does NOT invoke the `generate-*.php`
scripts.** The orchestrator of the six `generate-*` scripts is
`teleframe:schema-update` → `SchemaAuditCommand::pipelineSteps()`. `generate-mirror-shape`,
`generate-relation-graph` and `generate-endpoint-coverage` are standalone.

### 4.3 MEASURED — what is hand-maintained and must NOT be swept up

- **`src/Schema/schema/mirror-catalog.json` is HAND-MAINTAINED.** No `@generated` marker;
  `generate-mirror-shape.php` contains zero occurrences of the word "catalog"; no `bin/`
  script writes it. It is a **routing table** and it is loaded on the **live ingest path**
  — `UpdateIngestor.php:751`, `MirrorIngesterFactory.php:60,223`,
  `IngestGateCommand.php:82` — plus ~20 test classes, and it ships in the dist
  (`MirrorCatalogDistPackagingTest`). **Deleting it breaks ingest.** It is 39 top-level
  entries; it is a **hand artifact that must be KEPT**.
- **`mirror-shape.json` IS generated** (`"_generated": "MirrorShape — MEASURED from the
  shipped DDL"`), and its only producer is `generate-mirror-shape.php`, which **requires a
  live MySQL boot**. It is what `ModelGenerator` builds the Eloquent relation layer from.
  After removal, `mirror-shape.json` becomes a **frozen measurement** — and if the DDL
  ever changes again, nothing can refresh it. **This is the single hardest consequence
  and is why §4.5 forbids removal before the relations are proven.**

### 4.4 MEASURED — the honest risk, stated without softening

1. **Irreversibility of the measurement.** `mirror-shape.json` is a *measurement of the
   shipped DDL taken on two engines*. Once `generate-mirror-shape.php` is deleted, that
   measurement can never be refreshed. Every future migration becomes a **hand-maintained
   change to a derived artifact with no producer and no verifier**. This is not a
   theoretical risk — it is the reason clause 1 must close on *this* tree.
2. **The proof must survive the removal, not precede it as a snapshot.** `audit-fidelity.php`
   is pure proof — zero generator dependency, it reads committed TL + committed catalog +
   the executed schema — so it survives. But two *indirect* CI gates exec generator
   scripts: `RelationGraphIsCurrentTest` and `EndpointCoverageDocIsCurrentTest`. Removing
   those scripts turns two green shards red **on the removal commit itself**. The removal
   PR must therefore convert those two tests, not delete them.
3. **Four C1 defects may still be hiding.** `COPYING-GAP=0` was measured on SQLite, which
   cannot see width or signedness — the exact class of the two C3 defects D-031 found.
4. **A recorded hostile event exists.** `.brain/superpowers/plans/2026-10-04-fk-structure-continuation.md:461`
   records an unattributable process that **episodically deleted `tf_message_entities` from
   `mirror-catalog.json`** plus a migration and two tests, reverted three times. Its own
   instruction: *"If those four paths go dirty unexpectedly, do not 'fix' the tests to
   accommodate it."* Any lane touching removal must carry this.
5. **The tree is not clean and is being written concurrently.** `git status` shows
   modified `composer.json`, `TeleframeServiceProvider.php`, `MessageSearchIndexer.php`,
   untracked `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`,
   `ReindexSearchCommand.php`, and two new tests. The removal must not be scheduled until
   the tree is quiescent — a proof taken on a moving tree proves nothing.

### 4.5 The rollback, named

The removal is **one revertable commit, tagged, and reversible with a single
`git revert`/`git checkout <tag> -- bin/`** — and that reversibility must be *proved
before* the commit lands, not asserted. Concretely:

- Take `git tag teleframe-pre-generator-removal` at the removal's parent commit.
- The removal PR must contain the deletion of scripts **and** the `@generated` banner
  removal **and** the two indirect-CI-test conversions **and nothing else**.
- The acceptance predicate for the removal includes a rehearsal: on a scratch clone, the
  tag restores every deleted script and the tree regenerates byte-identically. If the
  rehearsal fails, the removal does not land.

---

## 5. What clause 3 means for the catalog and the fidelity auditor — DECIDED

Clause 3: *"rely only on the structure we have from the telegram MTProto."*

The alternatives were **delete**, **demote to proof-only**, or **keep as-is**. The
decision is a **split by measured consumption class, not a single verdict**:

| Artifact | Decision | Why — measured |
|---|---|---|
| **TL sources** (`schema/sources/*.tl`) | **KEEP — and they are ALREADY the authority** | Loaded at runtime by `UpdateIngestor.php:750`, `MirrorIngesterFactory.php:59,222`, `IngestGateCommand.php:81`. They are not build inputs. Clause 3 is already true of them. |
| **`methods-mtproto.json` / `methods-botapi.json`** | **KEEP — already the authority** | `MethodRegistry.php:67`, `SchemaLayer.php:43`. Runtime. |
| **`mirror-catalog.json`** | **KEEP, and explicitly promote it — do not demote it** | It is the **hand-maintained ctor→table routing table**, loaded on the live ingest path. Demoting it to "proof" would break ingest. It is *not* a generator artifact, so clause 2 never reached it. |
| **`mirror-shape.json`** | **KEEP as a FROZEN measurement, and demote its `@generated` claim** | Its producer needs a live MySQL boot and dies with clause 2. It becomes hand-maintained. Its truth claim changes from "measured" to "was measured at commit X". |
| **`bin/audit-fidelity.php`** | **KEEP — PROMOTE to a CI gate** | Pure proof, zero generator dependency, so it survives removal intact. It is the instrument clause 1 needs, and it is the mechanism that keeps the TL authoritative *after* the generators are gone. |
| **`docs/schema/fidelity-audit.md`** | **KEEP, and require it to be CURRENT** | Currently stale (2026-10-08 vs HEAD 2026-10-10). |
| **`bin/generate-relation-graph.php` + `mirror-relation-graph.md`** | **KEEP the artifact; CONVERT the gate** | The relation map is goal 4's predecessor. The generator execs into `RelationGraphIsCurrentTest` (shard-4). Keep the staleness guarantee by re-expressing it as a check against the committed DDL, not by deleting the check. |
| **`bin/generate-mirror-shape.php`, `generate-method-*.php`, `generate-botapi-*.php`, `generate-rpc-catalog.php`, `generate-userscope-schema.php`, `generate-skill-files.php`, `generate-endpoint-coverage.php`** | **DELETE (the scripts), KEEP the output** | §4.1. |

**The reasoning, in one line:** clause 3 says the **TL** is the authority — and every
gate that compares the shipped schema against the TL is *more* aligned with clause 3
than the generators are. So clause 2's removal, correctly scoped, **strengthens** clause 3
rather than weakening it. What must not be deleted is anything that *reads* the TL at
runtime; what must be deleted is anything that *writes* an artifact from it.

---

## 6. What a "profound" map must contain to justify the recommendation

Clause 4 + clause 5. A map that only restates what `mirror-relation-graph.md` already
says is not profound — **that document already is a relation map** (823 lines, 262
tables, 467 grouped FK constraints, generated by executing all shipped migrations and
reflecting with `PRAGMA foreign_key_list`). Clause 4 therefore **supersedes and absorbs**
it rather than adding a fourth map.

### 6.1 It must be grounded in real relational-design practice, not plausibility

Clause 5 (*"i recomand using mysql or in general data base skills so you can make it
porfound"*) names the method. **MEASURED — the skills are available:**

| Skill | Path | Contribution |
|---|---|---|
| `database-schema-designer` | `~/.config/opencode/skills/database-schema-designer/SKILL.md` (also in `~/.agents/skills` and `~/.claude/skills`) | **The named one.** Normalisation 1NF→3NF, index strategy, constraint design, migration patterns, performance. |
| `laravel-conventions` | `~/.config/opencode/skills/laravel-conventions/` | N+1, transactions, Form Requests, enum casting, resource boundaries. |
| `laravel-architecture` | `~/.agents/skills/laravel-architecture/` | Domain boundaries; migrations ↔ models ↔ cross-layer seams. |
| `laravel-models` | `~/.agents/skills/laravel-models/` | The relation half: relationships, casts, builders. |
| `laravel-patterns` | `~/.config/opencode/skills/laravel-patterns/` | Eloquent relation conventions, queue/resource patterns. |
| `laravel-best-practices` | `~/.agents/skills/laravel-best-practices/` | Query performance, N+1, model/migration rules. |
| `laravel-query-builders` | `~/.config/opencode/skills/laravel-query-builders/` | Query patterns; relationship constraints. |
| `laravel-convention-auditor` | `~/.config/opencode/skills/laravel-convention-auditor/` | Runnable auditor; catches model↔migration drift. |

**Honest caveats, stated so the recommendation is not over-read:**
- **There is no MySQL-specific skill.** Nothing named `mysql-*` exists. MySQL-specific
  judgement must come from the MySQL 8.4 client, from `tests/MySql/**` (16 files), or from
  D-031/D-032/D-034 — not from a skill.
- `performing-sqlite-database-forensics`, `helix-query-*` (12), and `omni-db-backups`
  match a name search for "database" and are **not** support for this. They are forensics,
  a graph query DSL, and a backup CLI.
- **A real-engine proof is currently unavailable locally.** MySQL 8.4.11 and Postgres
  17.11 are both installed and listening, but MySQL refuses the OS user (no verified
  credential path) and no `postgres:17` / `mysql:8.4` container is running. `tests/Pg`
  (5 files) and `tests/MySql` (16 files) are gated on `TELEFRAME_PG=1` / `TELEFRAME_MYSQL=1`
  plus a reachable server. **The map's engine-dependent claims must therefore run in CI,
  where the service containers exist — not locally.**

### 6.2 The map must answer the questions a developer actually has

A profound map of *this* mirror is not a table list. It is the answer to six questions,
each of which the operator's own rationale implies:

1. **What is the graph?** Every table, its primary key, its declared foreign keys as the
   ENGINE reports them, its cardinality, its `{base}_type`+`{base}_id` polymorphic pairs
   (71 tables), and which tables are roots (4). *Already partly in `mirror-relation-graph.md`;
   the map must extend it with the parts below, not restate it.*
2. **Which relations are certain and which are opaque?** D-034 already drew this line and
   the map must carry it: **certain** = typed integer + index + real FK (`account_id`,
   `peer_id`+`peer_type`, `reply_to_*`, `access_hash`, `dc_id`); **opaque** = TEXT/bytes,
   never relationally indexed (`file_reference`, `waveform`, `quote_text`, the
   `tf_message_medias` subtree). And the one that **must never be joined**:
   `tf_messages_entities.offset`/`length` are **UTF-16 code-unit** offsets
   (`EntityParser.php:392-398`) and are therefore not byte/codepoint offsets into
   `tf_messages.message`.
3. **How is each entity REACHED, and what must be fetched first?** `mtproto-data-shape-map.md`
   answers method → shape → reference, and names the failure: *"lacking a dependant data
   might lead to query fail"*. The map must carry the **fetch-order dependency**: a row
   whose reference has no companion cannot be joined later.
4. **How does a developer traverse it in Eloquent?** Per D-025: a relation corresponds to
   a **real declared FK read from the executed schema** — never inferred from a name
   prefix (which once produced a false FK between two tables Telegram stores as siblings,
   silently discarding every `messageService` update). Cardinality comes from the executed
   key, never from the class name: `hasOne` only when the child's key is unique; a child
   keyed `(account_id, id, position)` is `hasMany`. **And every relation must be marked
   with whether it is proven traversable by the behavioural test or merely declared.**
5. **What does the ingest line guarantee, and where does loop prevention live?** Clause 8.
   The map must show the seam: `Ingest/` writes, `Bus/` carries a single update id,
   `Handler/` consumes it, and the *same* seam is what prevents a handler's own write from
   re-entering ingest. Clause 9 makes the payload law explicit: **handlers are Redis events
   carrying a single update id, not a payload.**
6. **What is the maintenance cost when Telegram updates?** Clause 6 is the acceptance test
   of the design, so the map must include, per affected table, the **exact edit** a schema
   change requires now that no generator runs — which is the honest measure of whether
   clause 6's promise ("simple adjustments") holds.

### 6.3 The falsifier — what would prove the map is NOT profound

Recorded so it cannot be graded generously: the map is **not** profound if it is a
transcription, if any number is not reproducible by a command, or if it asserts
reachability it has not read back through Eloquent. The existing `mirror-relation-graph.md`
sets the standard worth matching — *"Every number below was produced by **executing** all
57 shipped migration files in apply order … A text search cannot produce this document."*
Every figure in the new map must carry the command that reproduces it.

---

## 7. The order, and what makes it irreversible

```
G1 prove (MySQL) ─→ G2 blind spots ─→ G3 gate it ─→ G4 behavioural ─→ G5 green tree
                                                                        │
                                                            ┌───────────┘
                                                            ▼
                                          G6 removal REHEARSAL ─→ G7 REMOVE ─→ G8 survive-check
                                                                                        │
                                                            ┌───────────────────────────┘
                                                            ▼
                                          G9 map ─→ G10 map-gate
```

- **G7 (the removal) must not be scheduled before G1–G6 are closed**, because the removal
  deletes the only producer of `mirror-shape.json` and therefore permanently ends the
  ability to refresh the measurement the whole structure was derived from.
- **G9 (the map) genuinely depends on G8**, not merely on G7: a map authored before the
  removal describes a tree that still has generators, which is the thing the map exists to
  replace.

## 8. The goal index

`.brain/plans/goals-index.md` — 10 goals, each with a single runnable acceptance command.