CONTEXT lane, teleframe repo at /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command bounded with `timeout -k 5 <secs>`.

Goal: recover the FULL G1-G10 goal chain and its acceptance criteria verbatim, so a new plan quotes the operator's own words rather than a paraphrase.

1. `timeout -k 5 30 ls -1 .brain/missions/ .brain/plans/` — inventory the mission and plan files. Then read the mission that owns the G-chain: `timeout -k 5 60 cat .brain/missions/2026-10-10-structure-then-remove-generators.md` (if that name is wrong, find the right one by grepping for `G1` under .brain). Report its FULL text if under 400 lines, else its structure plus every section that states an acceptance criterion.

2. Report G1 through G10 verbatim from `.brain/plans/goals-index.md`: for each, the Goal line, the Acceptance line, Depends-on, and Rollback. Use `sed -n` to get the exact ranges — do not summarise them.

3. Report the ordered tiering section that follows the goal table (the part that says which goals run first and which are blocked-locally), verbatim.

4. Read `.brain/decisions.md` and report VERBATIM the full text of every decision that constrains this chain. At minimum: D-024 (the audit's own authority handling), D-031 (Postgres found a fidelity gap MySQL could not), D-032 (the other engines / three dialect defects), D-025, D-034 (if present). Use `timeout -k 5 30 grep -n "^## D-" .brain/decisions.md` for the index first, then `sed -n` per range.

5. Report the recorded "blocked-locally" claim verbatim: the note that says MySQL 8.4.11 and Postgres 17.11 are installed and listening but MySQL refuses the OS user and no service container is running. `timeout -k 5 30 grep -rn "blocked-locally\|installed and listening\|refuses the OS user" .brain/ | head -10` plus 12 lines of context. Then TEST whether it is still true: `timeout -k 5 10 printenv TELEFRAME_MYSQL TELEFRAME_MYSQL_DATABASE TELEFRAME_PG; echo "env-exit=$?"` and `timeout -k 5 10 ss -ltnp 2>/dev/null | grep -E ':(3306|5432)' || echo "no mysql/postgres listener"`.

6. Report the operator's OWN words for this work: `timeout -k 5 60 grep -rn "audit\|fidelity" .brain/verbatim/2026-10-05-notes.md 2>/dev/null | head -20` and quote any operator sentence (role=user prose, not agent dispatch text) that states the requirement. Mark clearly which quotes are the operator and which are agent text.

Return ONLY those six answers, quoting verbatim. No preamble.

I'll work through these six items with bounded commands.

The mission filename is correct. Reading it and the other index files in parallel.

Mission (361 lines, full text above) and goals-index read. Now the tiering section, the decision ranges, and the blocked-locally claim + live test.

# 1. The mission that owns the G-chain

`timeout -k 5 30 ls -1 .brain/missions/ .brain/plans/` →
- `.brain/missions/`: `2026-10-10-structure-then-remove-generators.md`, `2026-10-11-teleframe-defect-hunt-24-lanes.md`, `2026-10-12-defect-hunt-execution-plan.md`, `2026-10-12-defect-hunt-options-8-lanes.md`
- `.brain/plans/`: `2026-10-06-d031-scalar-keys.md`, `2026-10-13-fk-integration-and-hard-failure.md`, `goals-index.md`, `logs`, `next-goals-index.md`

The name in the task was correct. `.brain/missions/2026-10-10-structure-then-remove-generators.md` is **361 lines**, so below is its **FULL text verbatim**.

---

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
| `laravel-best-practices` | `~/.config/opencode/skills/laravel-best-practices/` | Query performance, N+1, model/migration rules. |
| `laravel-query-builders` | `~/.agents/skills/laravel-query-builders/` | Query patterns; relationship constraints. |
| `laravel-convention-auditor` | `~/.agents/skills/laravel-convention-auditor/` | Runnable auditor; catches model↔migration drift. |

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

---

# 2. G1–G10 verbatim from `.brain/plans/goals-index.md`

Header, verbatim:

> # Goal index — verbatim `2026-10-10-structure-then-remove-generators`
>
> **Mission:** `.brain/missions/2026-10-10-structure-then-remove-generators.md`
> **Verbatim:** `.brain/verbatim/2026-10-10-structure-then-remove-generators.md`
>
> Every acceptance command is copy-pasteable, runnable from the repository root, and exits
> non-zero on failure. `timeout` bounds are part of the command. **No goal is check-marked —
> the repo was not verified against any of them by the extracting lane.**

## Phase A — "make sure codes are logically sound" (mission §3)

### G1 — The fidelity invariant must be proven on an engine that can actually see it
- **Goal:** Run the fidelity audit against **MySQL 8.4**, which measures key width and
  signedness, and require zero unexplained divergence. `COPYING-GAP=0` measured on SQLite
  proves nothing — SQLite's affinity collapses `integer()`/`bigInteger()`/`tinyInteger()`
  and reports width and signedness not at all, and the two defects D-031 found were
  precisely width/signedness defects.
- **Acceptance:** `timeout -k 5 600 php bin/audit-fidelity.php --engine=mysql --no-write; echo "EXIT=$?"` → `EXIT=0`
- **Depends on:** nothing. **Rollback:** none needed (read-only; `--no-write`).
- **Note:** `--engine=mysql` DROPs and CREATEs its database (`bin/audit-fidelity.php:388-389`)
  and needs a reachable MySQL with credentials. **Locally unavailable** — MySQL 8.4.11 is
  installed and listening but refuses the OS user, and no container is running. **This goal
  must run in CI** (`db-tracks.yml` has a `mysql:8.4` service), or with
  `TELEFRAME_MYSQL=1` against a provisioned server.

### G2 — Close the auditor's blind spots instead of waiving them
- **Goal:** Eliminate the 4 blind parent tables (`tf_bot_infos_description`, `tf_store_buckets`,
  `tf_update_routing`, `tf_updates_pts`) that account for 8 of the 10 `UNEXPLAINED` rows, and
  give every one of the 386 provenance-less columns a written, individually-justified reason.
  A blind spot is a hole in the proof, and the proof is what authorises the removal.
- **Acceptance:** `timeout -k 5 120 grep -c 'blind parent' <(timeout -k 5 600 php bin/audit-fidelity.php --engine=mysql --no-write 2>&1)` → `0`
- **Depends on:** **G1** (you cannot close blind spots against a verdict you do not have).
- **Rollback:** all changes are to catalog/TL-annotation artifacts, `git revert` restores them.

### G3 — The fidelity audit must become a gate that runs on every push
- **Goal:** Wire `bin/audit-fidelity.php` into CI. It is currently **manual and red**: zero
  references in `.github/workflows/`, `.gitlab-ci.yml`, or `composer.json`, and
  `docs/schema/fidelity-audit.md` is **stale** (dated 2026-10-08, HEAD 2026-10-10) so `--check`
  exits 1. A proof nobody runs is not a proof.
- **Acceptance:** `timeout -k 5 30 grep -rq 'audit-fidelity' .github/workflows/ && timeout -k 5 120 php bin/audit-fidelity.php --check; echo "EXIT=$?"` → `EXIT=0`
- **Depends on:** **G1**, **G2** (a gate wired to a red audit is a permanently red build).
- **Rollback:** revert the workflow file; no source is touched.

### G4 — The Eloquent graph must be proven traversable BEHAVIOURALLY, on a real engine
- **Goal:** Ingest an update through the **production path**, read it back through Eloquent
  with the chain validating each other (row → parent → parent's parent → a child of the row),
  and prove an **orphan is NOT readable through the graph**. Source inspection cannot close
  this — a declared-but-broken relation returns `null`, indistinguishable from an absent one
  (D-025). The relation layer itself is built: 765 relation declarations across 234 generated
  and 195 mirror models, superseding D-025's stale "0 relations".
- **Acceptance:** `timeout -k 5 900 env TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php; echo "EXIT=$?"` → `EXIT=0`
- **Depends on:** **G1** (a copy that is not faithful cannot be traversed meaningfully).
- **Rollback:** revert the test files; no production change.

### G5 — The whole gate set must be green ON THE TREE THAT WILL LOSE THE GENERATORS
- **Goal:** Re-establish the full gate record, because the recorded green numbers in
  `.brain/repo-status.md` are from **2026-09-21** and HEAD is 2026-10-10 with migrations dated
  `2026_10_10_*` and an uncommitted `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`
  from a concurrent lane. A proof collected on a different tree is not a proof of this one.
  This goal also requires the worktree to be **quiescent** — no in-flight lanes.
- **Acceptance:** `timeout -k 5 60 git status --short -- src tests bin composer.json | wc -l` → `0`
- **Depends on:** **G4**. **Rollback:** n/a (measurement only).
- **Note:** once the tree is quiescent, the real acceptance is CI green on all four
  workflows (`verify-php.yml`, `db-tracks.yml`, `regen-gates.yml`, `security.yml`) for that
  exact commit. The `git status` predicate is the *precondition* this goal must first establish
  and keep establishing; do not read it as a substitute for the CI run.

## Phase B — "let the generators be removed from project" (mission §4)

### G6 — REHEARSE the removal on a scratch clone and prove the rollback works
- **Goal:** Before any deletion lands, prove on a scratch clone that the removal is
  (a) survivable — `audit-fidelity.php` and `generate-relation-graph.php` still run with the
  generator scripts absent, and (b) reversible — a pre-removal tag restores every deleted
  script and the tree regenerates byte-identically. This goal **writes nothing** in the real
  worktree; it is the rehearsal the removal PR's verdict depends on.
- **Acceptance:** rehearsal recorded at `.brain/evidence/generator-removal-rehearsal.md` containing the literal tag name, the clone path, and the byte-identical regeneration result, and `timeout -k 5 30 git tag -l 'teleframe-pre-generator-removal'` → non-empty
- **Depends on:** **G1, G2, G3, G4, G5** — all five. This is the gate that makes G7 safe.
- **Rollback:** scratch clone is disposable; `git tag -d teleframe-pre-generator-removal` if abandoned.

### G7 — REMOVE the generator scripts; keep the output, committed and hand-maintained
- **Goal:** Delete the scripts; keep every generated tree, committed, with the `@generated`
  banner removed because `bin/regenerate` will no longer exist to run. **Also convert, not
  delete, the two tests that exec generator scripts** (`RelationGraphIsCurrentTest` shard-4,
  `EndpointCoverageDocIsCurrentTest` shard-7) — otherwise two green shards turn red on the
  removal commit itself. **Do NOT touch `mirror-catalog.json`:** it is hand-maintained, has no
  `@generated` marker, and is loaded on the live ingest path
  (`UpdateIngestor.php:751`, `MirrorIngesterFactory.php:60,223`, `IngestGateCommand.php:82`).
- **Acceptance:** `timeout -k 5 30 bash -c 'for f in regenerate generate-mirror-shape.php generate-method-schema.php generate-botapi-schema.php generate-method-builders.php generate-rpc-catalog.php generate-userscope-schema.php generate-skill-files.php generate-endpoint-coverage.php; do [ -e "bin/$f" ] && echo "STILL PRESENT: bin/$f"; done; [ -f src/Schema/schema/mirror-catalog.json ] || echo "CATALOG DELETED — VIOLATION"; timeout -k 5 30 grep -rl "@generated" src/Schema/Generated src/Core/Methods/Generated src/Bot/Methods/Generated 2>/dev/null | wc -l' | grep -q . && echo "REVIEW ABOVE"` with **zero** `STILL PRESENT` and **zero** `CATALOG DELETED` lines, plus a clean `git status --short -- src/Schema/Generated src/Core/Methods/Generated src/Bot/Methods/Generated | wc -l` → `0`
- **Depends on:** **G6**. **Rollback:** `git tag teleframe-pre-generator-removal` then
  `git checkout teleframe-pre-generator-removal -- bin/` restores every script. The tag is
  created in G6 and MUST exist before this commit lands.
- **Blast radius to record:** 3,390 files / 14 MB in `src/Schema/Generated/` stop having a
  producer; `mirror-shape.json` (258 tables) becomes a **frozen measurement** that no live
  MySQL boot can ever refresh again.
- **⚠ Concurrent-worktree hazard:** `.brain/superpowers/plans/2026-10-04-fk-structure-continuation.md:461`
  records an unattributable process that episodically deleted `tf_message_entities` from
  `mirror-catalog.json` plus a migration and two tests, reverted three times. Its instruction:
  *"If those four paths go dirty unexpectedly, do not 'fix' the tests to accommodate it."*
  Any lane touching removal must carry this.

### G8 — Prove the TL is still the ONLY authority after the removal
- **Goal:** With every generator script gone, the shipped schema must still be provably a copy
  of Telegram's data model. `audit-fidelity.php` is pure proof (zero generator dependency: it
  reads committed TL + committed catalog + the executed schema) and should survive intact —
  this goal proves it did. Also confirm the runtime authorities are untouched: TL sources
  (`UpdateIngestor.php:750`, `MirrorIngesterFactory.php:59,222`), `methods-mtproto.json`
  (`MethodRegistry.php:67`), `methods-botapi.json`, `RpcErrorCatalog.php`, `UserScopeSchema.php`,
  and the 7 generated method-builder classes `use`d by `Methods.php:8-14`.
- **Acceptance:** `timeout -k 5 600 php bin/audit-fidelity.php --engine=mysql --no-write; echo "AUDIT=$?"; timeout -k 5 30 grep -rq 'MirrorCatalog::load\|SchemaArtifacts::' src/Teleframe src/Core src/Laravel && echo "TL-AUTHORITY-INTACT"` → `AUDIT=0` and `TL-AUTHORITY-INTACT` present
- **Depends on:** **G7**. **Rollback:** `git revert` the G7 commit.

## Phase C — "make a map of all the relations and data structure" (mission §6)

### G9 — Author the profound map, using the database skills the operator recommended
- **Goal:** Produce ONE map that **supersedes and absorbs** `docs/schema/mirror-relation-graph.md`
  rather than becoming a fourth map — that document is already a relation map (823 lines, 262
  tables, 467 grouped FK constraints) generated by executing all shipped migrations and
  reflecting with `PRAGMA foreign_key_list`. The new map must add what it lacks: the
  certain/opaque split (D-034), UTF-16 entity offsets that must never be joined, fetch-order
  dependencies, Eloquent traversal rules (relation ⇒ real declared FK, never a name prefix;
  cardinality from the executed key, never the class name), the ingest seam and its loop
  prevention, and **per-table maintenance cost** — the honest measure of clause 6's promise.
  Author it with `database-schema-designer` (`~/.config/opencode/skills/database-schema-designer/`)
  plus `laravel-conventions`, `laravel-architecture`, `laravel-models`, `laravel-patterns`,
  `laravel-best-practices`, `laravel-query-builders`, `laravel-convention-auditor`.
- **Acceptance:** `timeout -k 5 30 test -f docs/schema/teleframe-relation-map.md && timeout -k 5 30 grep -c '^## ' docs/schema/teleframe-relation-map.md` → a count ≥ 6
- **Depends on:** **G8** (a map authored while generators still exist describes the tree the map exists to replace).
- **Rollback:** n/a — new file only; delete it.
- **Honest limits recorded in the mission:** there is **no MySQL-specific skill** — nothing
  named `mysql-*` exists. `performing-sqlite-database-forensics`, `helix-query-*` and
  `omni-db-backups` match a "database" name search and are **not** support for this. Every
  figure in the map must carry the command that reproduces it, or it is not profound.

### G10 — The map must be a checked artifact, not a document that rots
- **Goal:** `mirror-relation-graph.md` is currently protected by
  `tests/Schema/RelationGraphIsCurrentTest.php:69`, which execs
  `bin/generate-relation-graph.php --check` — and that generator is deleted by G7. The map must
  keep an equivalent staleness guarantee expressed against the **committed DDL** rather than
  against a script that no longer exists. Without this, the map silently becomes fiction on
  the first migration after removal.
- **Acceptance:** `timeout -k 5 120 grep -rq 'teleframe-relation-map' tests/ && timeout -k 5 600 vendor/bin/phpunit tests/Schema/; echo "EXIT=$?"` → `EXIT=0`
- **Depends on:** **G9**. **Rollback:** revert the test file.

---

# 3. The ordered tiering section that follows the goal table, verbatim

Two pieces exist. First the header note (lines 10–12), verbatim:

> ⚠ **G7 (the removal) is scheduled after G1–G6 on purpose.** Removing `bin/generate-mirror-shape.php`
> permanently ends the ability to re-measure `mirror-shape.json`, which is the artifact the
> whole Eloquent relation layer is derived from. The proof comes first or the rollback is
> the only thing left.

Then the **Summary** table (lines 156–170) verbatim:

> | ID | Goal | Acceptance (excerpt) | Depends on |
> |---|---|---|---|
> | G1 | Fidelity invariant proven on MySQL, not SQLite | `audit-fidelity.php --engine=mysql --no-write` → `EXIT=0` | — |
> | G2 | Auditor blind spots closed (4 parents, 386 columns) | grep `blind parent` → `0` | G1 |
> | G3 | Fidelity audit wired into CI + committed report current | `grep -rq audit-fidelity .github/workflows/` + `--check` → `EXIT=0` | G1, G2 |
> | G4 | Eloquent graph proven traversable behaviourally on real engine | 3 targeted tests, `TELEFRAME_MYSQL=1` → `EXIT=0` | G1 |
> | G5 | Full gate set green on the tree that loses the generators; tree quiescent | `git status --short -- src tests bin composer.json \| wc -l` → `0` | G4 |
> | G6 | **REHEARSAL** — removal survivable + rollback proven on scratch clone | evidence file + `git tag -l teleframe-pre-generator-removal` non-empty | G1–G5 |
> | G7 | **REMOVE** generator scripts; keep output; convert the 2 indirect-CI tests; catalog untouched | absence loop → no `STILL PRESENT`, no `CATALOG DELETED`; generated trees clean | **G6** |
> | G8 | TL still the only authority after removal | `AUDIT=0` + `TL-AUTHORITY-INTACT` | G7 |
> | G9 | Profound map supersedes `mirror-relation-graph.md`, authored with the DB skills | `test -f docs/schema/teleframe-relation-map.md`, ≥6 `## ` sections | G8 |
> | G10 | Map is a checked artifact with a staleness gate against the DDL | grep in `tests/` + `phpunit tests/Schema/` → `EXIT=0` | G9 |

Then the blocked-locally note (lines 172–174), verbatim:

> **Blocked-locally goals:** G1, G4 (and the MySQL half of G5) need a reachable MySQL with
> credentials. MySQL 8.4.11 and Postgres 17.11 are installed and listening, but MySQL refuses
> the OS user and no `postgres:17` / `mysql:8.4` service container is running. **Run these in
> CI** (`db-tracks.yml` has both service containers), never with a guessed credential.

The mission's own order statement (mission §7, lines 353–358) is the other half of the tiering, verbatim:

> - **G7 (the removal) must not be scheduled before G1–G6 are closed**, because the removal
>   deletes the only producer of `mirror-shape.json` and therefore permanently ends the
>   ability to refresh the measurement the whole structure was derived from.
> - **G9 (the map) genuinely depends on G8**, not merely on G7: a map authored before the
>   removal describes a tree that still has generators, which is the thing the map exists to
>   replace.

---

# 4. Decisions that constrain the chain — VERBATIM

Index first, verbatim from `timeout -k 5 30 grep -n "^## D-" .brain/decisions.md`:

```
2:## D-020 — The `tf_dialog_filters` depth-1 refusals stay UNCONDITIONAL; a migration must not produce a per-driver schema
46:## D-021 — `tf_peers` is NOT the fix for polymorphic references; the `(0,0)` sentinel makes it unachievable as specified
103:## D-022 — The ingest harness ran with FK enforcement SILENTLY OFF; that is now a defect with a fix and an assertion
148:## D-023 — The shipped dial could not migrate on MySQL AT ALL; integer WIDTH is as binding as signedness
193:## D-024 — The fidelity audit's OWN authority handling was defective; its output must not be acted on until fixed
244:## D-025 — The Eloquent layer is the operator's stated FINAL RESULT, and it is essentially unbuilt: 476 FKs, 0 relations
278:## D-026 — CROSS-TENANT DATA LEAK in `TfMessage::entities()`: the relation constrains 3 of a 4-leg FK
324:## D-027 — `AccountScope` is FAIL-OPEN by design: with no active context it returns every tenant's rows
401:## D-028 — ONE canonical model layer, and BOTH of them must pin the tenant leg
457:## D-029 — `teleframe:regenerate` was deleting 253 models on every CI push, and the idempotence gate certified the mutilation
527:## D-031 — POSTGRES FOUND A REAL FIDELITY GAP THAT MySQL COULD NOT: `int` cannot auto-cast to `bigint`
612:## D-032 — "the other engines" is where assumptions live: three dialect defects, ONE shape
696:## D-033 — the canonical tenant key is `telegram_accounts.user_id`, and all 264 tenant FKs already point at it
790:## D-034 — Heavy Telegram data stays RELATIONAL, and the archive answer is "a bounded replay buffer, not a document store"
993:## D-035 — GitHub Actions is the only CI runner; GitLab is reduced to the private/public separation, and the split is enforced by a gate
1068:## D-036 — The agent's documentation moves OUT of `docs/` and INTO `.brain/`; `docs/` is retired as a location and keeps only user-facing module documentation
```

Note: **D-030 does not exist** in this file — the sequence jumps D-029 → D-031.

## D-024 (lines 193–243) — VERBATIM

> ## D-024 — The fidelity audit's OWN authority handling was defective; its output must not be acted on until fixed
>
> **Date:** 2026-10-05 · **Lane:** `FIDELITY` (tool landed at 76 KB, lane itself failed on a prompt rejection) · **L0 verified before acting**
>
> ### The finding that mattered
> `bin/audit-fidelity.php` produced **2 COPYING-GAP, 0 STORAGE-TRANSLATION, 0 DELIBERATE, 255 UNEXPLAINED**, and its two largest buckets recommended destructive action. **Both buckets are wrong, and acting on either would have moved the mirror AWAY from Telegram** — the precise inversion the copy-don't-design directive exists to prevent.
>
> ### Defect 1 (C5, the 255): the audit looked for descent in the wrong place
> It asked whether the CHILD table is a top-level key in `src/Schema/schema/mirror-catalog.json`, concluded "the catalog declares no path", and proposed **dropping the constraint**. But the catalog declares descent inside the **parent's `base` column spec** as an `FK→Type` marker. Measured:
>
> ```
> $ python3 -c "…d['tf_bot_apps']['base']…"
>   ['photo', 'FK→Photo']
> ```
>
> And the TL — the specification of record — plainly nests it:
>
> ```
> botApp#95fcd1d6 … photo:Photo document:flags.0?Document … = BotApp;
> ```
>
> So `tf_bot_apps_photo → tf_bot_apps` is a **faithful copy** of Telegram, and the audit proposed deleting it. Note `document:flags.0?Document` is **conditional** and carries no `FK→` marker, so that one descent genuinely is undeclared in the catalog — a real but minor catalog gap, and a different finding from the one reported.
>
> **This is the same failure shape as `tf_messages_service`**, which the copy directive was written to prevent: a key-shape/column-name heuristic overruling the catalog. Here the audit ran the heuristic *instead of* the catalog, and this time 255 constraints were in scope rather than one.
>
> ### Defect 2 (C7, the key recommendations): tenant and FK-derived columns were stripped twice
> The audit reported `ours: the executed primary key, tenant column aside, is []` and recommended `make the primary key [id] in that order`. Measured:
>
> ```php
> Schema::create('tf_stars_transactions_description', function (Blueprint $table) {
>     self::factKey($table, 'id');
>     $table->text('description');
>     $table->primary(['account_id', 'id']);      // <-- already the key
> });
> ```
>
> The table's key is **already** `(account_id, id)`. The tool strips `account_id` as the tenant column, then strips `id` as an FK-derived column, and finds nothing — concluding "no key". Its recommendation would make the primary key `[id]` **alone**, which is wrong twice over: it is not unique across tenants, and it discards the tenant scoping the whole mirror is built on.
>
> ### The rule this establishes
> **An audit's own authority handling is subject to audit, and an audit that recommends destructive action must have its recommendations verified against the engine before any of them are executed.** A tool that says "255 unexplained, drop these constraints" is a hypothesis about 255 constraints, not a verdict — and this session has now twice found that a plausible-looking mechanical verdict was inverted (`tf_messages_service`, and now the 255).
>
> Concretely, for the fidelity audit to be trustworthy:
> - **Descent must be read from the catalog's `FK→` markers on the parent's `base` spec, AND cross-checked against the TL's declared field types** — a constructor field whose type is another constructor IS the nesting. The TL is the authority; the catalog is a generated convenience artifact and is demonstrably incomplete.
> - **Tenant columns and FK-derived `id` columns must be normalised ONCE, not twice**, and a table whose PK is `(account_id, id)` must be recognised as having key `[id]` scoped by tenant — never as having no key.
> - **Conditional fields (`flags.N?Type`) must be distinguished from unconditional ones** when judging whether a descent is declared.
>
> ### What is NOT in doubt
> The tool's real value is unaffected: it runs, it exits non-zero only on unexplained divergence, it reads both authorities at run time rather than from transcribed lists, and it already found **two genuine COPYING-GAPs** that stand on their own — `tf_stars_transactions_extended_media.id` declared `varchar` where the TL says `int`, and `tf_stars_transactions_stargift.id` declared `varchar` where the TL says `long` (64-bit). Both are real infidelity: a Telegram `long` is 64 bits and a 32-bit column is a **truncation, not a translation**.
>
> It also reports **1115 columns with no derivable TL provenance**, which is a coverage statement about the audit rather than a verdict, and must not be read as 1115 defects.

## D-025 (lines 244–277) — VERBATIM

> ## D-025 — The Eloquent layer is the operator's stated FINAL RESULT, and it is essentially unbuilt: 476 FKs, 0 relations
>
> **Date:** 2026-10-05 · **Lane:** integrator measurement, `ELOC-MODELS` + `ELOC-REACH` dispatched
>
> ### The measurement
> The operator's criterion names the deliverable explicitly:
> > *"the final result is the laravel eloquent model containing all data and relations can ingest whatever update comes to the system"*
>
> Measured on this tree, the same commit that proves 476 foreign keys on real MySQL 8.4.11:
>
> | measure | value |
> |---|---:|
> | `grep -rn "function hasMany\|function belongsTo" src/` | **0** |
> | models in `src/Laravel/Models/` | 3 |
> | models in `src/Schema/Generated/Models/` | **12**, for **265** mirror tables |
> | repo-wide `extends Model` | 15 |
> | size of a generated model | **20 lines** — `protected $table`, `protected $guarded = []` |
>
> **So the relational truth exists, is proven on two engines, and is reachable from nothing.** Every hour of FK work made the DDL a correct copy of Telegram's data model and made it *more* correct — and simultaneously built it further from the object graph an application actually traverses. The gap between "the schema is right" and "the models contain the data and relations" is the whole of the remaining work, and it was invisible because every gate written so far tests the **DDL**, never the **Eloquent**.
>
> ### Why this is the natural end of the copy-don't-design arc
> Telegram's `.tl` is not only a column list — it is a **graph**: every `Vector<X>` and every `X field` in a constructor declares that X is an entity *related to* the entity holding it. A mirror that stores the columns but declares none of those relationships has copied Telegram's **shapes** and not its **structure**. That is precisely the infidelity the directive names, in the one place it had not yet been measured: *"our job is not designing, it is copying"* — and a relational store that cannot traverse its own foreign keys has copied the nouns and thrown away the verbs.
>
> ### The rule relations are derived by — and it is not optional
> A relation must correspond to a **real declared FOREIGN KEY read from the executed schema**. Never infer one from a **name prefix** or a column-shape guess.
>
> This is not caution, it is a measured scar: a name-prefix match produced a **false foreign key between two tables Telegram stores as siblings** (`tf_messages_service → tf_messages`), which silently discarded **every `messageService` update** and rolled back 18 rows apiece. **A name prefix is a heuristic; the declared FK is the authority.** And where a table has no FK, it gets **no relation** — inventing one fabricates a relationship Telegram does not have.
>
> ### Cardinality is derived from the executed key, never from the class name
> `hasOne` is only correct when the child's key is **unique**. A child keyed `(account_id, id, position)` is `hasMany`, and reading it as `hasOne` silently returns one arbitrary row. That confusion already cost this project once today: a `oneToOne` test that was really reading "fk legs == parent PK", true for **208 of 211** edges, which produced **23 false copying-gaps**.
>
> ### What "done" means for this
> Not "models exist". It is: **every foreign key reachable through a declared relation**, proven **behaviourally** — an update ingested through the production path and read back through Eloquent, with the chain validating each other (row → parent → parent's parent → a child of the row), and an orphan **not** readable through the graph. A declared-but-broken relation returns null and is indistinguishable from an absent one, so source inspection alone cannot close this.

## D-031 (lines 527–611) — VERBATIM

> ## D-031 — POSTGRES FOUND A REAL FIDELITY GAP THAT MySQL COULD NOT: `int` cannot auto-cast to `bigint`
>
> **Date:** 2026-10-06 · **Integrator, first local `tests/Pg` run** · **UNRESOLVED, reported**
>
> ### The finding
> ```
> SQLSTATE[42804]: Datatype mismatch: 7 ERROR:  column "id" cannot be cast automatically to type bigint
> HINT:  You might need to specify "USING id::bigint".
> SQL: alter table "tf_saved_star_gifts_gift" alter column "id" type bigint, …
> ```
> Six of four files' tests fail this way. `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` is *trying* to repair the key and **fails on Postgres**.
>
> ### Why this is exactly the infidelity the copy directive is about
> `src/Schema/schema/mirror-catalog.json` and the fidelity audit already record it as **C3**:
>
> | | |
> |---|---|
> | table | `tf_stars_transactions_stargift` / `tf_saved_star_gifts_gift` |
> | TL says | `long` — "a signed 64-bit value" |
> | the column is | **varchar** |
> | the audit's own verdict | *"declare it int width 64; a Telegram `long` is 64 bits and a 32-bit column is a truncation, not a translation"* |
>
> So the column is not merely narrow, it is the **wrong type entirely** — a `varchar` standing in for a 64-bit integer. And the migration attempting the repair cannot complete it.
>
> ### 🔴 WHY MYSQL NEVER FOUND IT, AND WHY THAT IS THE POINT
> MySQL **silently widens** `int → bigint`. The MySQL track is green — OK (68 tests, 3220
> assertions) on real 8.4.11 — and it will stay green while this is wrong, because on that
> engine the retype *succeeds*. **Postgres refuses the implicit cast, so it is the only one of
> the two engines that can tell us the column was never the right type.**
>
> This is the strongest evidence yet for the standing rule that **SQLite alone is not a
> sufficient truth gate**: SQLite reports `integer` for both `integer()` and `bigInteger()`,
> MySQL widens quietly, and only Postgres raises 42804. Three engines, three different
> silences, one defect.
>
> ### The decision NOT taken here
> The repair needs `USING id::bigint` **and** the data present must be castable — a varchar
> holding a non-numeric value would fail the `USING` cast too. So the honest order is:
> 1. measure what `tf_saved_star_gifts_gift.id` actually contains,
> 2. if numeric, retype via `bigint` with an explicit `USING`,
> 3. if not, the column's *contents* are the infidelity, not its type, and the data is wrong
> before the schema is.
>
> **I have not touched the migration.** Changing a shipped column type is a schema decision,
> and this one is entangled with an already-recorded fidelity gap (C3) and its sibling (C5,
> where the audit says `gift_num` is a scalar on the wire but a live child table exists here
> — a fabricated relationship). Landing a partial fix for C3 while C5 is open would make the
> audit *less* honest, not more.
>
> `tests/Pg` is opt-in per `AGENTS.md` and has therefore never run on a regular loop, which
> is why a defect a Postgres migration hits on its first execution sat open. **A gate nobody
> runs is not a gate** — the same sentence as D-029's shard partition, arriving from the other
> direction.
>
> ### D-031 ADDENDUM — the root cause is a shared helper, and it affects 42 tables, not one
> Measured, not inferred:
> ```php
> // src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:559
> private static function factKey(Blueprint $table, string $key): void
> {
>     $table->unsignedBigInteger('account_id');
>     $table->string($key, 255);        // ← $table->id is varchar(255)
> }
> ```
> `grep -c "factKey($table"` → **42 call sites**. So `tf_saved_star_gifts_gift.id` is not one
> mistyped column: it is the output of a helper that types **every** union-parent key as
> `varchar(255)` because the TL calls those constructors `scalar`, and a scalar was given the
> most permissive column that would hold it.
>
> **That is the actual infidelity, stated plainly: `scalar` in the `.tl` means "one value of
> unspecified width", and the mirror resolved that ambiguity by choosing `varchar` for
> everything — which is safe to write and wrong to read.** A Telegram `long` arriving through
> that path becomes text, and a Postgres migration that later tries to give it back its real
> type has no numeric guarantee to cast from.
>
> So the fix is NOT one `USING id::bigint`. It is a **typing decision per TL constructor**:
> each `scalar` field must be resolved to the width the wire actually uses (`long` → bigint,
> `int` → integer), which is exactly the work the fidelity audit's C3 row describes and exactly
> what cannot be done by widening a column after the fact.
>
> **Consequence for sequencing, and it is the important part:** this is a schema-wide decision
> touching 42 tables and their children, entangled with C5's fabricated `gift_num` child table.
> It cannot be landed as a drive-by. It needs its own plan, and until that plan runs, `tests/Pg`
> is the gate that will keep saying so — which is precisely why it must not stay opt-in.

## D-032 (lines 612–695) — VERBATIM

> ## D-032 — "the other engines" is where assumptions live: three dialect defects, ONE shape
>
> **Date:** 2026-10-06 · **Integrator · closed at `66ed903f`**
>
> Three separate defects in one session shared a single shape: **a branch written for the two
> engines you happened to test, silently wrong on the third.**
>
> | # | code assumed | reality | who found it |
> |---|---|---|---|
> | 1 | `->change()` emits a legal ALTER | Postgres needs `USING id::bigint`; MySQL widens silently | `tests/Pg` on its first run |
> | 2 | seeding `telegram_accounts.id` plants the tenant | the retargeted FK reads `user_id` (D-022) | `tests/Pg` |
> | 3 | `isPostgres()` ⇒ else is MySQL | the **else** was SQLite, and `MODIFY` is MySQL-only | **`bin/audit-fidelity.php` crashing** |
>
> Number 3 was mine, introduced while fixing number 1, and it is the one worth remembering:
>
> ```
> SQLSTATE[HY000]: General error: 1 near "MODIFY": syntax error
> SQL: ALTER TABLE `tf_saved_star_gifts_gift` MODIFY `id` BIGINT
> ```
>
> A two-way dialect branch is a three-way bug waiting for the third engine, **and the
> least-tested engine is the one nobody remembers to enumerate.** It was caught by the fidelity
> audit *crashing* — not by a gate of mine reporting a problem, which is the worst way to
> discover your own regression: the tool that was previously producing a report produced
> nothing at all, and only the exit code said so.
>
> ### The rule, and it replaces hand-written dialect pairs
> **Enumerate every driver explicitly and let an unrecognised one fall through to the schema
> builder, which already knows the dialect.** Never let `else` mean "MySQL". The fix:
>
> ```php
> if ($this->driver() === 'pgsql') { /* … USING id::bigint … */ return; }
> if ($this->driver() === 'mysql') { /* … MODIFY … BIGINT … */  return; }
> // any other driver, SQLite included: the builder already knows the dialect
> Schema::table($table, fn (Blueprint $b) => $b->bigInteger('id')->change());
> ```
>
> SQLite accepts neither form and cannot express the width at all — so letting the builder
> choose is not a fallback, it is the **correct** answer for that engine, and the audit then
> *measures* the shape instead of the migration pretending to enforce it.
>
> ### Why this belongs in doctrine and not a commit message
> The identical shape already appeared in test fixtures, where a literal scan for
> `'account_id' => N` missed every id delivered as a **method argument** (`upsertBucket(7, …)`),
> and in a table-count pin that was only ever re-measured on the engine whose number was
> believed. **All four were invisible on the engine that was green.** The common defect is not
> dialect-specific: it is treating the surface you tested as the surface that exists.
>
> ### C5 CLOSED — and the lesson is that ONE table broke FOUR gates, each reporting a DIFFERENT honest number
>
> **Date:** 2026-10-06, committed `5cfa93ed`. The audit is the proof:
> `comparisons=82 COPYING-GAP=6` → `comparisons=81 COPYING-GAP=5`.
>
> Folding `gift_num` onto `tf_saved_star_gifts_gift` retired a table **and** an edge, and every
> gate that touched it reported a different **true** number:
>
> | gate | what it said | the truth |
> |---|---|---|
> | `CuratedDialMigratesOnMysqlTest` | the table must exist | it scraped `Schema::create` — history, not survival |
> | MySQL tenant-FK floor | 264 expected, 263 found | `000700` pins what **it** saw; the final dial has one less |
> | `TenantAccountForeignKeyTest` | count mismatch | its `down()`-refusal proof never reached the guard it exists to test |
> | `TfMessagesServiceIsNotAChildTest` | 207 ≠ 206 | one derived relation legitimately disappeared |
>
> **"How many tenant tables exist" has TWO honest answers depending on WHEN you ask**, and no
> single constant can hold both. So the migration keeps **264** — genuinely what it saw, and it
> must refuse on a mismatch by design — while the two gates that measure the **final** dial take
> pin-minus-retired.
>
> ### The two wrong first attempts, kept because they are the reusable part
> 1. **Decrementing the pin to 263.** `000700` really does discover 264 at its point in the dial
>    and refuses on a mismatch. Moving the pin does not fix a run; it **breaks an install**.
> 2. **Counting every `tf_*` constant.** The fold declares `CHILD`, a column, and two constraint
>    names; my first retirement scan matched all four and computed `264 - 4 = 260`. Only what is
>    passed to a `drop` counts. **A migration's constants are not its table list** — and a scan
>    that treats them as one returns a *plausible* wrong number, which is the most expensive
>    kind of wrong.
>
> ### A near-miss worth recording
> A gate that scrapes `Schema::create` to assert what the dial **produces** is really asserting
> what it once **created**. Until the first migration dropped a table, those two questions were
> indistinguishable — so the assertion looked airtight right up until it became wrong.

## D-034 (lines 790–992) — PRESENT, VERBATIM

> ## D-034 — Heavy Telegram data stays RELATIONAL, and the archive answer is "a bounded replay buffer, not a document store"
>
> **Date:** 2026-10-08 · **Lane:** L0, from a 4-lane read-only research wave (storage inventory · charset/collation audit · TL→SQL type audit · online architecture research) · **Supersedes:** nothing
>
> ### The question asked
>
> The operator asked two questions: (1) should heavy Telegram data live in an **archive store**, and if the
> relations are certain, can it be archived anyway or must it stay in a relational DB? (2) the data-type and
> utf-charset selections need to be efficient and correct.
>
> The second question had a real defect inside it, and finding it is part of this decision.
>
> ### Decision 1 — RELATIONAL is the store. No document store, no ClickHouse, no Parquet lake.
>
> Telegram's relations are not merely "certain"; they are **first-party documented and stable**. The authority
> says so in the protocol itself:
>
> - `https://core.telegram.org/api/peers` — the peer `id` is "a unique 64-bit ID… **This field should be used as
>   primary key** in the channel, chat and user databases."
> - `https://core.telegram.org/api/bots/ids` — the user/chat/channel id sequences **overlap**, so the type leg
>   is mandatory. This is why `peer_type` + `peer_id` travel together everywhere in the mirror.
> - `https://core.telegram.org/tdlib/getting-started` — "Each message belongs to some chat and has a unique
>   identifier within that chat." That is exactly why `tf_messages` is keyed
>   `(account_id, peer_type, peer_id, id)` and **not** `(account_id, id)`: a 2-column key silently overwrote
>   **80.98%** of a real account's history (`src/Teleframe/Ingest/UpdateIngestor.php:590-604`).
>
> The decisive evidence is Telegram's **own reference client**. TDLib's `MessageDb.cpp`:
>
> ```sql
> CREATE TABLE IF NOT EXISTS messages (dialog_id INT8, message_id INT8, …, data BLOB, …, text STRING, …,
>   PRIMARY KEY (dialog_id, message_id))
> ```
>
> **One row per message, keyed on the documented stable relation, with the payload as one opaque blob.** That is
> Telegram answering this exact question, and the answer is a **hybrid**: relations for identity, a blob for
> payload, one denormalised text column plus an FTS5 external-content index.
>
> A document store is disqualified by its own vendor documentation. ClickHouse:
> "[ClickHouse] has no notion of foreign keys… referential integrity is left to the user to manage at an
> application level" (`clickhouse.com/docs/guides/clickhouse/data-modelling/schema-design`); its own
> denormalisation rules say "**Avoid denormalizing high cardinality relationships**" and "**Avoid
> denormalization on frequently updated data**" — and a Telegram message has `views`, `forwards` and
> `reactions` counters that mutate for years, with unbounded nested 1:N (`entities`, media, reactions). Those
> are precisely the two shapes ClickHouse tells you not to denormalise. It also cannot serve B-tree secondary
> indexes, because "there are no individual rows on the disk to add to the index".
>
> **The honest limit of this evidence, recorded because a decision built on hearsay is worthless:** the widely
> quoted Telegram "64 clusters, sharded MySQL, denormalised message rows" figures are **secondhand**. A
> first-party fetch of `/api/datacenter`, `/techfaq`, `/api/peers`, `/api/entities`, `/constructor/message`,
> `/api/bots/ids` and `/faq` returned **no** cluster count, shard count, MySQL version or denormalisation
> rationale, and `core.telegram.org/api/schema` + `/library/storages` are 404. The server source is closed. **This
> decision does not rest on those numbers** — it rests on the protocol documentation and TDLib above, which are
> first-party and fetched.
>
> ### Decision 2 — the "archive" is a BOUNDED REPLAY BUFFER, and it already exists.
>
> The operator's "archive or not" is the wrong axis, because the repo already answered it. **The raw update is
> never archived at all.** The raw JSON lives only in the Redis stream until ack, then is gone; only decomposed
> columns persist.
>
> - Split point: `src/Teleframe/Bus/IngestConsumer.php:464-478`.
> - The legacy JSONB column was deliberately removed — `src/Teleframe/Ingest/UpdateIngestor.php:28-31`:
>   "Phase C re-pointed the write path off the legacy contract (constructor_id FK, **tl_data JSONB**, extracted
>   legacy columns…)" and "**No tl_data**, no constructor_id".
> - `tf_updates` is the update fact log and has **four** columns, none of them the payload
>   (`2026_09_14_200030_create_tf_updates_tables.php:40-46`), with the rule at `:25-26`: "Optional flag-gated
>   fields become 1:1 child tables (zero nullable, **zero JSON**)".
>
> So the existing design is already the right one: bounded stream (≈50 000 entries, `RedisStreamSink.php:31`) +
> dead-letter (10 000, `IngestConsumer.php:89`) + unbounded decomposed mirror + **no TTL** (`TtlJanitor.php:24-29`
> — `TTL_TABLES` is an explicitly empty array). `docs/bus.md:42` states the intent outright: "Postgres is the
> truth — **do not treat the stream as update history**."
>
> **Adding an archive store would be net-negative:** it duplicates the truth, and the one thing an archive is
> for — replaying what you no longer have — is already served by `src/Teleframe/Backfill/` (quota-sliced
> `messages.getHistory`) with its cursor in `tf_backfill_cursors`.
>
> ### Decision 3 — the certain/opaque split, which is where the data-type rules live
>
> **Certain → typed integer + index + real FK.** `account_id` (`bigint`, FK → `telegram_accounts.user_id`,
> 260 cross-layer FKs); `peer_id`+`peer_type`; `from_id_type`/`from_id_id`; `reply_to_*`; `channel_id`,
> `max_id`, `read_max_id`; `document_id`; `access_hash` (`bigint` — "required to generate InputPeer");
> `dc_id` (`int`, a file is downloadable only from its DC).
>
> **Opaque → TEXT/bytes, never relationally indexed.** `file_reference` and `waveform` (TL `bytes`);
> `quote_text`; `entities.language`/`url`/`old_text`; the whole `tf_message_medias` subtree; the `constructor`
> discriminator tag.
>
> **The one that must never be joined:** `tf_messages_entities.offset`/`length` are **UTF-16 code-unit** offsets
> (`EntityParser.php:392-398` computes them via `mb_convert_encoding(…'UTF-16LE')/2`). They are therefore **not**
> byte or codepoint offsets into `tf_messages.message` and can never serve as a join key.
>
> ### Decision 4 — the data-type corrections this research forces
>
> 1. **`bytes` → lowercase hex in `TEXT` is CORRECT and stays.** Zero `binary`/`blob`/`varbinary` columns exist
>    across all 57 migrations; `bin2hex()` at `MirrorFactDecomposer.php:717` is the only encode, `hex2bin()` at
>    the MTProto call. Rationale (`bin/audit-fidelity.php:673-677`): MySQL/InnoDB cannot index a BLOB without a
>    prefix length, and hex is pure ASCII so the utf8mb4 4-bytes-per-char reservation never applies.
> 2. **⚠ THE TWO "COPYING-GAP" ID COLUMNS ARE A FALSE POSITIVE — DO NOT RETYPE THEM.** The committed
>    `docs/schema/fidelity-audit.md` demands `tf_stars_transactions_extended_media.id` and
>    `tf_stars_transactions_stargift.id` become INT/BIGINT. **They must not.** Both are the **parent key leg**
>    carried down by `factKey()` → `string($key, 255)`, i.e. `starsTransaction#13659eb0 … id:string`, an opaque
>    Telegram handle. The audit compared it against an unrelated union member's `id`. The tool's own uncommitted
>    diff measures the real consequence on MySQL 8.4.11: `ALTER … MODIFY id BIGINT NOT NULL` →
>    `SQLSTATE[HY000] 3780 Referencing column 'id' and referenced column 'id' … are incompatible`, and "were it
>    possible it would **TRUNCATE** Telegram's opaque transaction id into an integer — the exact infidelity this
>    tool exists to catch, committed by the tool that was reporting it." **Blast radius if acted on wrongly: 21
>    sibling children of `tf_stars_transactions` all carry the same leg.**
> 3. **`message.id` is TL `int` (32-bit), and `integer()` is CORRECT.** `message#7600b9d3 … id:int date:int`.
>    13 `->integer('id')` occurrences are right, not defects. What is `long`: `user.id`, `chat.id`, `channel.id`,
>    `via_bot_id`, `paid_message_stars`, `effect`, `grouped_id`.
> 4. **Money is not double.** The 4 `double` columns are all durations (`tf_documents.duration`,
>    `video_start_ts`×2, `tf_photos.video_start_ts`). Stars are integer-units + `nanos`
>    (`starsAmountColumns()`, `2026_09_14_200040:574-579`).
> 5. **`int128`/`int256` → TEXT → PHP `string` is currently LATENT, not live.** Zero occurrences in
>    `mirror-catalog.json`/`mirror-shape.json`; they exist only in the MTProto layer and on two API methods'
>    `public_key`, which reaches no `tf_*` table. It becomes live the moment a `public_key` field is mirrored —
>    at which point `numeric(39,0)`/`numeric(77,0)` is the fix. (The repo's `int256` width of 78 is over by one
>    digit; signed 2²⁵⁵−1 is **77** digits, verified locally via GMP. Harmless, but asymmetric with `int128`'s
>    exact 39.)
> 6. **`!X` drives NOTHING in the mirror.** `TlParam::isAny()` has exactly two callers repo-wide, both in
>    `DtoGenerator.php`. Nullability comes entirely from the hand-curated shape string's `NOT NULL` suffix, so
>    `flags.N?X` conditional fields and bare `%X` are **indistinguishable from the storage layer**. That is the
>    structural gap; C4 currently reports 0 findings because it compares against the same curation.
>
> ### Alternatives considered and rejected
>
> - **ClickHouse for messages.** Rejected on its own docs: no FKs, no B-tree secondary indexes, and its
>   denormalisation guidance is violated by the exact shape of the data. Independent research found **no**
>   published ClickHouse Telegram-message schema — a query for one returned "No results found". The pattern is
>   unproven for this workload, not merely suboptimal.
> - **MongoDB.** Could not be evaluated: all four MongoDB manual URLs returned 404 to the fetcher. **Any claim
>   about MongoDB here is uncited and undecided**, and this decision does not rest on it.
> - **Archive the decomposed mirror to object storage (Parquet/S3 Glacier).** Rejected **for now**, on cost
>   arithmetic rather than principle: archived objects carry **40 KB** of metadata each and Glacier tiers carry
>   **90-day / 180-day** minimum durations (aws.amazon.com/s3/pricing), so per-message files are a bad fit —
>   it would need large batched files. **Revisit when a retention window is actually declared**, which the repo
>   currently states nowhere.
> - **A hybrid storing the payload as a blob beside the relations (TDLib's exact shape).** **Not rejected — it
>   is the strongest candidate and is NOT yet decided.** It would collapse the permitted 40-rows-per-message
>   footprint toward TDLib's 1. But it trades away queryable decomposed columns, and the repo's own value
>   proposition is the decomposed mirror. **This is the live fork, and it needs the operator's call** — see below.
> - **Switching search to an engine-native FTS.** Rejected: the repo's documented position (`…000300:19-39`) is
>   that the three shipped drivers have structurally divergent full-text stories and that tokenising in PHP is
>   the only path byte-identical on all three. That remains correct. Note the FTS5 objection is **narrower than
>   the docblock implies** — Telegram's own client uses `CREATE VIRTUAL TABLE messages_fts USING fts5(text,
>   content='messages', …)` with delete/insert triggers — so "not expressible portably" is a choice about the
>   three drivers, not a property of SQLite.
>
> ### What would make this wrong
>
> - **The one genuine fork, for the operator to decide:** keep full decomposition (40 tables reachable per
>   message, everything queryable) **or** adopt TDLib's hybrid (1 row + a payload blob + a denormalised text
>   column, dramatically fewer rows, payload opaque until parsed). The deciding number is **how many of the 40
>   tables a typical channel post actually touches** — the schema *permits* 40, but a plain text post may touch
>   6. **That is measurable only against live mirror data, and it is the measurement I would take before
>   revisiting this.**
> - Measured data access patterns that never touch the child tables would falsify the decomposition's value.
> - A retention requirement that exceeds what Postgres on one host holds — the repo states **no** row volume, no
>   growth rate and no retention window anywhere in `docs/scaling.md`, which is itself the finding: every cost
>   comparison above is conditional on a window nobody has declared.
> - Evidence that Telegram's own server has moved off MySQL. **No first-party evidence either way exists.**
>
> ### Two live defects found by this research that are NOT part of the decision
>
> Recorded here because they are facts, cheap to fix, and each would silently corrupt data:
>
> 1. **⚠ `bytes` is `string('bytes', 2048)` in the curated dial ⇒ a hard cap of 1024 raw bytes**, because the
>    content is hex-ASCII. Three columns (`2026_09_14_200020:68`, `…021:36`, `…023:56`). **No docblock justifies
>    the 2048**, and the audit's own canonical expectation for `bytes` is unbounded `text`. Overflow raises MySQL
>    1406/1265 — both in `VALUE_NOT_STORABLE_MYSQL_CODES` (`MirrorFactWriter.php:349`) — so such a row is
>    **silently skipped as a per-row degradation**, not surfaced. `MirrorFieldDecomposer::hexLengthForBytes()`
>    returns 0 unconditionally and is **never called**.
> 2. **⚠ No Unicode normalisation exists anywhere in `src/`.** `mb_strtolower()` is the only case-folding and it
>    produces neither NFC nor NFD, so a decomposed `é` (e+U+0301) and a precomposed `é` (U+00E9) index as two
>    different tokens and neither matches the other — the exact failure UAX #15 exists to prevent. The search
>    path depends on byte-identical agreement between writer and reader tokenizer
>    (`src/Teleframe/Ingest/MessageSearchIndexer.php:175-181`), so canonical equivalence breaks it **silently, in
>    the direction that produces false negatives**. UAX #15: "If two strings x and y are canonical equivalents, then
>    `toNFC(x) = toNFC(y)`" — and normalisation "is also used **when storing text** to ensure that the text is
>    stored in a consistent representation". Apply **NFC only**; UAX #15 warns Normalization Forms KC and KD
>    "must not be blindly applied to arbitrary text" because they erase formatting distinctions and break
>    round-tripping.
>
> ### Correction recorded, because a wrong premise costs more than a wrong answer
>
> **A second premise error, found by the lane that fixed defect 2, and it was mine.** I cited
> `src/Teleframe/Message/MessageSearchIndexer.php` in the dispatch brief. **That file does not exist.** The real
> path is **`src/Teleframe/Ingest/MessageSearchIndexer.php`** — it lives under `Ingest/`, not `Message/`. The
> executing lane checked the path instead of trusting the brief, found the real file, and worked there; a lane
> that had obeyed the brief literally would have created a duplicate class at a path nothing autoloads from the
> package root. **An agent that verifies a brief's paths against the tree is worth more than one that obeys it.**
>
> The brief's premise that `varchar(191)` is this repo's convention is **false**. It occurs **exactly once**, on
> an **unindexed** column (`tf_store_objects.mime`), and matches MySQL's *legacy* 767-byte arithmetic. The
> enforced rule is **`string(…, 255)`** — `tests/Schema/MySqlDialPortabilityTest.php:577-578`: "string PK column
> must be `string('id', 255)`". A second premise correction: MySQL's docs never state "255 utf8mb4 chars = 1020
> bytes" as a rule; the documented DYNAMIC ceiling is **768 characters** (3072 bytes). The repo's arithmetic is
> correct and conservative (255 ≪ 768), but its phrasing describes a byte count the docs do not present as a
> threshold.

---

# 5. The "blocked-locally" claim, verbatim — and whether it is still true

## The three recorded sites

`timeout -k 5 30 grep -rn "blocked-locally\|installed and listening\|refuses the OS user" .brain/` →
```
.brain/plans/goals-index.md:29:  installed and listening but refuses the OS user, and no container is running. **This goal
.brain/plans/goals-index.md:173:credentials. MySQL 8.4.11 and Postgres 17.11 are installed and listening, but MySQL refuses
.brain/missions/2026-10-10-structure-then-remove-generators.md:284:  17.11 are both installed and listening, but MySQL refuses the OS user (no verified
```

**`goals-index.md:27-30` (G1 Note), verbatim:**

> - **Note:** `--engine=mysql` DROPs and CREATEs its database (`bin/audit-fidelity.php:388-389`)
>   and needs a reachable MySQL with credentials. **Locally unavailable** — MySQL 8.4.11 is
>   installed and listening but refuses the OS user, and no container is running. **This goal
>   must run in CI** (`db-tracks.yml` has a `mysql:8.4` service), or with
>   `TELEFRAME_MYSQL=1` against a provisioned server.

**`mission §6.1`, verbatim:**

> - **A real-engine proof is currently unavailable locally.** MySQL 8.4.11 and Postgres
>   17.11 are both installed and listening, but MySQL refuses the OS user (no verified
>   credential path) and no `postgres:17` / `mysql:8.4` container is running. `tests/Pg`
>   (5 files) and `tests/MySql` (16 files) are gated on `TELEFRAME_PG=1` / `TELEFRAME_MYSQL=1`
>   plus a reachable server. **The map's engine-dependent claims must therefore run in CI,
>   where the service containers exist — not locally.**

## TEST — is it still true?

```
$ timeout -k 5 10 printenv TELEFRAME_MYSQL TELEFRAME_MYSQL_DATABASE TELEFRAME_PG; echo "env-exit=$?"
env-exit=1
```
→ **all three env vars are UNSET.** No output; `printenv` exit 1 means none were found. Both DB tracks would be **skipped**, not run, as-is.

```
$ timeout -k 5 10 ss -ltnp 2>/dev/null | grep -E ':(3306|5432)'
LISTEN 0      151                      127.0.0.1:3306       0.0.0.0:*
LISTEN 0      70                       127.0.0.1:33060      0.0.0.0:*
LISTEN 0      300                      127.0.0.1:5432       0.0.0.0:*
```

**Verdict — the claim is HALF STALE:**

| Part of the claim | Status now |
|---|---|
| "MySQL 8.4.11 and Postgres 17.11 … installed and listening" | ✅ **STILL TRUE** — `:3306` and `:5432` both LISTEN on 127.0.0.1 |
| "no `postgres:17` / `mysql:8.4` service container is running" | ✅ consistent with local listeners (127.0.0.1, not container-published ports) |
| "MySQL refuses the OS user (no verified credential path)" | ⚠ **NOT RE-TESTED** — the claim stands as recorded, but I did not attempt a connection, so it is carried forward as recorded, not as measured today |
| goals needing a reachable MySQL | ❌ **still blocked locally** — `TELEFRAME_MYSQL` unset means `tests/MySql` will not even attempt a connection |

So: **G1, G4, and the MySQL half of G5 remain unrunnable locally.** A credential path, or CI, is still required. Do not read the open listeners as availability.

---

# 6. The operator's OWN words

The grep you specified hit `.brain/verbatim/2026-10-05-notes.md` and returned **agent dispatch text**, not operator prose — that file is a session log of 13,948 `>`-quoted dispatch lines, and every `audit`/`fidelity` hit in it is an instruction written *to* a lane. Those are **AGENT text**, not the operator's.

The operator's words live in the small dated verbatim files. Here they are, with provenance marked.

## OPERATOR — verbatim of2026-10-05, `.brain/verbatim/2026-10-05-copy-telegram-not-design-the-database.md`

Recorded under `## The operator`, dated `2026-10-05`:

> set this goal and continue until verifying it is like i am saying and it is the clue to fixing this is telegram has desgined a database base on these data the only thing we should do is doing the same thing and we should use the real world facts about database design and use them and what ever breaks it means we did not implement like the telegram sice our job is not desgining its copying and this is your next verbatim and goal

The three load-bearing requirements inside it, operator's own words:
- *"telegram has desgined a database base on these data the only thing we should do is doing the same thing"*
- *"what ever breaks it means we did not implement like the telegram sice our job is not desgining its copying"*
- *"set this goal and continue until verifying it is like i am saying"* — the stop condition is **verification**, not delivery.

## OPERATOR — verbatim of 2026-10-10, `.brain/verbatim/2026-10-10-structure-then-remove-generators.md`

Captured whole and unedited; this is the verbatim the whole G-chain hangs on:

> commit your work and continue until the moment my verbatims required for data structure we are going to make sure codes are logically found then we are going to let the generatores removed from project and after that we are ralaying on only the structure we have from the telegram mtproto and then this lets us make a map of all the realtions and data structrure i recomand using mysql or in general data base skills so you can make it porfound the reason is after all when we made the main strucutre the only thing that remains is simple adjustments in times that telegram updates things and the rest of data is always is in our data base query ablr uinsg eloquant models and its not an easy tihng but its very powerfull since the line of ingest lets us seprate the concern of data handling to telgram from what ever logic our app has and makes the loop preventation possible plus the fact that handleers will be events of redis carrying single id of update and the rest of app just provide data to the exact place it should handle this structure lets development of any app using telgram becomes very easy since my vision is to make this package to handle all the concerns one dev has about telegram and this is my new verbatim go on it

The four clauses that *are* the G-chain, in the operator's words: *"make sure codes are logically found"* → *"let the generatores removed from project"* → *"relying on only the structure we have from the telegram mtproto"* → *"make a map of all the realtions and data structrure … so you can make it porfound"*.

## AGENT TEXT — the same files' commentary, clearly marked

Everything under headings like `### The load-bearing clauses, quoted`, `### What this says, in the order it says it`, `### Extraction notes (added after capture, not part of the verbatim)`, and `### Why this is the sharpest version of a theme already in the archive` is **agent extraction, not the operator**. The 2026-10-05 file says so itself: the quoted operator block sits under `## The operator`; the interpretive sections follow it.

The one sentence in those files that **is** the operator's, quoted inline as a quotation rather than paraphrased:

> *"our job is not designing, it is copying"*

— mission §3.1 quotes this as the doctrine `bin/audit-fidelity.php` already encodes, and D-024/D-025 quote the same line. It is the operator's phrase (rendered with the typo corrected in the mission's rendering; in the raw2026-10-05 capture it reads *"our job is not desgining its copying"*).

Also operator's own words, quoted inside D-025:

> *"the final result is the laravel eloquent model containing all data and relations can ingest whatever update comes to the system"*

This is what G4's behavioural proof discharges.
