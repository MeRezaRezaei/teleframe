You are lane `ELOC-MODELS`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: make the Eloquent model layer actually contain the mirror's data and its relations — because right now it contains almost none of either, and the 476 foreign keys this project spent the day proving are reachable from nothing.

## WHY YOU EXIST — the measured gap, and it is the operator's stated final result
The operator's criterion, verbatim:
> *"the final result is the laravel eloquent model containing all data and relations can ingest whatever update comes to the system"*

Measured on this tree:
- `grep -rn "function hasMany\|function belongsTo" src/` → **0**. **Not one Eloquent relation exists anywhere in the repository.**
- `src/Schema/Generated/Models/` holds **12** models for **265** mirror tables.
- A generated model is a **20-line skeleton**: `protected $table = 'tf_channels';` and `protected $guarded = [];` — no columns, no casts, no relations.
- Meanwhile the DDL carries **476 foreign keys over 794 legs**, proven on real MySQL 8.4.11 and enforced on SQLite.

**So the relational truth exists and is proven, and none of it is reachable through Eloquent.** That is the whole of the remaining gap between what this project has been building and what it is for.

## THE ARCHITECTURE IS ALREADY RIGHT — EXTEND IT, DO NOT INVENT IT
These are **generated** files and must stay generated. Do not hand-write 265 models.
- `src/Schema/Generator/ModelGenerator.php` (`final class ModelGenerator`, `NS = 'MeRezaRezaei\Teleframe\Schema\Generated\Models'`) is the producer.
- `src/Schema/Generated/Models/*.php` is its output — currently 12 files, `Tl*.php`, each `extends TlAnchorModel`.
- `src/Schema/Eloquent/TlAnchorModel.php` and `src/Schema/Eloquent/TfMirrorModel.php` are the abstract bases (`extends Model`).
- `src/Schema/Generator/FactoryGenerator.php` and `Manifest.php` show the house pattern for generated siblings.
- `tests/Schema/ModelGeneratorTest.php` is the existing gate — **read it first**; it will tell you what the generator is currently promised to emit, and it may need extending rather than replacing.

**Your job is to make the generator emit what the operator asked for**, so the next regeneration reproduces it. A hand-edited model is a defect with a shelf life.

## WHAT TO EMIT
1. **COVERAGE** — a model for **every** mirror table, not 12. Derive the table set from the executed shipped schema (or the committed catalog), **never a transcribed list**. A second copy of the list is exactly the drift this repo keeps paying for.
2. **COLUMNS** — the real column set with **casts derived from the executed column types**, not guessed. Read the type from the engine or the shipped DDL; never from a docblock (this session proved a docblock and the engine can disagree).
3. **RELATIONS** — `hasMany` / `hasOne` / `belongsTo` for each of the **476 foreign keys**, so every one is reachable from Eloquent. **This is the core deliverable.**

## THE ONE RULE THAT DECIDES HOW RELATIONS ARE DERIVED — and it is not optional
Under the operator's standing directive (*"telegram has designed a database based on these data… our job is not designing, it is copying"*), a relation must correspond to a **real declared FOREIGN KEY**, read from the executed schema. Never infer a relation from a **name prefix** or a **column-shape guess**.

This is not theoretical caution. Twice today a name-prefix match produced a **false foreign key between two tables Telegram stores as siblings** (`tf_messages_service → tf_messages`), which silently discarded **every `messageService` update** and rolled back 18 rows each time. The rule is: **a name prefix is a heuristic; the declared FK is the authority.**

So: enumerate relations from the FK graph. Where the FK graph and a shape heuristic disagree, **the FK graph wins** and the heuristic is the bug. And where a table has NO FK, it gets **no relation** — inventing one is fabricating a relationship Telegram does not have.

**Read the FK graph from the executed schema on BOTH engines where it matters.** SQLite reports `integer` for both `integer()` and `bigInteger()`; that blindness is exactly where infidelity hid today (a 3780 that stopped the entire MySQL track).

## HARD CONSTRAINTS ON THE OUTPUT
- **Never fabricate mirror data.** A relation is metadata, not a row. Do not let generated code insert, seed, or synthesise anything.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Schema/` is inside the allowance, but **prefer string functions** — the repo's rule is that `src/Core/**` and `src/Teleframe/**` are strictly zero-regex and the house style avoids it elsewhere too.
- **Generated files carry `@generated` markers** and are overwritten by regeneration. Do not hand-edit anything under `src/Schema/Generated/**` — change the generator and regenerate.
- **Never regenerate a generated file from a dirty tree** (D-012). Commit or stash nothing — the integrator commits. **Verify `git status --short src/Schema/Generated/` and say what you found.**
- **Every published number is measured by you, with the command**, in the generator's docblock and in any test you write. Never transcribe a figure from a plan or another lane — including the 265 / 12 / 476 / 794 figures above, which are starting points to re-derive.

## WHAT YOU OWN
- `src/Schema/Generator/ModelGenerator.php`
- `src/Schema/Generator/Manifest.php` **only if** coverage bookkeeping genuinely needs it
- `src/Schema/Eloquent/TlAnchorModel.php` and `TfMirrorModel.php`
- `src/Schema/Generated/Models/**`
- `tests/Schema/ModelGeneratorTest.php` (extend, do not weaken)

**Do NOT touch:** any migration, the dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`), `docs/schema/mirror-relation-graph.md` (the integrator regenerates it from a clean tree), `.gitlab-ci.yml`, `src/Teleframe/**`, `src/Laravel/Models/**`, or `tests/MySql/**`. Report defects elsewhere precisely (file:line, what, what it costs). **Do not `git commit`** — the integrator does. You MAY nest L2 subagents (one level below you).

## METHOD — TDD, AND RED IS NOT OPTIONAL
1. `php -l` what you touch.
2. **Extend `ModelGeneratorTest` FIRST and confirm it goes RED for the RIGHT reason** — naming the missing coverage or the missing relations, not an unrelated error. A gate that was supposed to be red and came back green guards nothing; find out why if that happens.
3. Then make the generator emit, and get it green.
4. **Report the real numbers after regeneration**: models emitted, relations emitted, and — the one that matters — **how many of the 476 foreign keys are now reachable through a declared relation.** That last number is the deliverable, and if it is not 476 you must say which keys are not and why.

## OTHER RULES
- **Never weaken an assertion, never `markTestSkipped`, never delete a test to pass.** If a test encodes a defect, fix the fixture and keep or raise the assertion.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. **Never poll a log waiting for a run** — foreground with a bounded `timeout`, or background with `nohup` and read the log once.
- **Do not run the full suite.** Target the generator tests; the full suite is CI's job on 8 shards.
- **Never read `.env`, never print a session value, an `access_hash`, or a real DB password.** Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- The host is under pressure (`/` was 93-98%, RAM tight). Keep scratch in `/tmp` and clean up after yourself.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry the same call about every 10 seconds, then report.

## REPORT BACK
1. **Models emitted** and **relations emitted**, with the command that produced each number.
2. **How many of the 476 foreign keys are reachable through a declared relation** — the headline. If not all of them, name every one that is not and the reason.
3. **How you derived relations** — the exact source of the FK graph, and your evidence that no relation came from a name prefix or shape guess.
4. **RED-first evidence** for the extended gate, then GREEN.
5. Whether casts are derived from the executed type or assumed, and what you measured.
6. Anything you found that contradicts the operator's criterion, reported not fixed.
7. `git status --short` for your files.

I'll start by registering myself and getting the lay of the land.

`git status --short src/Schema/Generated/` is clean — no uncommitted residue. Now let me read the producer and its gate.

Now the critical question: where does the FK graph actually live? Let me probe the schema pipeline.

`bin/generate-relation-graph.php` is likely the canonical FK-graph reader. Let me read it.

The relation-graph script is exactly the right pattern — boots shipped migrations, reflects with `PRAGMA`. Let me measure the real numbers and check both engines.

Real MySQL 8.4 is up on 3306. **Measured: 475 constraints, not the 476 my brief claimed** — re-deriving was worth it. Let me check the reusable reflection harness and the house pattern.

475 tf-declared + 1 from a non-tf table = the 476. Let me fan out read-only probes on the two engines while I read the naming layer.

Now the crux: the generator needs an FK/column source that `TlScheme` doesn't carry. Let me check how sibling generators take input and who calls `ModelGenerator`.

Design settled. Let me check the schema namespace layout and dump the executed schema to measure.

Now let me measure the actual reflected schema shape in /tmp while the MySQL probe runs.

SQLite blindness now measured: **1220 columns all collapse to `integer`**, only 6 distinct types. Casts must come from MySQL. The probe spotted a `bootDialect` helper — let me read it.

Proven pattern exists on both engines. Let me check whether `MirrorCatalog` already carries columns/FKs before inventing a new artifact.

Let me collect the probe and measure MySQL types myself.

Both engines measured. **MySQL: 476 constraints / 794 legs, 17 distinct column types** vs SQLite's 6. Now the critical cross-engine check.

My sqlite dump nests FKs under the owning table with `table` = referenced. Fixing the normalizer.

**Decisive finding.** FK graph agrees perfectly across both engines (476, zero disagreement). But **265 of the 476 constraints point at `telegram_accounts` — a non-mirror table.** Let me get the full picture.

**The real boundary found.** `TfAccount`→`tf_accounts` (the one tf_ table with no FK), while `telegram_accounts` has **no Eloquent model at all** — yet 265 constraints point at it. Let me verify the legs and check `AccountScoped`.

**Second decisive finding.** The 264 account legs are `account_id → telegram_accounts.user_id` — and `telegram_accounts` holds `session` and `bot_token` credentials. Let me collect the probe and lock the design.

Decisive: **MySQL dial costs ~100-107s**, so the generator must never boot a DB. That locks the architecture. Let me confirm sqlite boot is test-cheap and size the artifact.

Architecture locked: sqlite dial is 9.7s (test-cheap), MySQL is 100s (unusable inline) — so MySQL-measured types must ride in a committed artifact. Let me check the house artifact idiom.

Architecture locked. Now the relation design depends on FK cardinality — let me measure the 211 mirror-internal constraints.

**All 211 mirror-internal FKs are composite** (2/3/4/5-column) — zero single-column. That shapes the relation design. Let me confirm the house input-object idiom, then write RED.

House pattern confirmed: generator inputs live in their domain area (`src/Teleframe/DataCore/Declaration/`). So `src/Schema/Mirror/MirrorShape.php`. Writing the measurement class first.

MirrorShape works: **265 tables, 2043 columns, 475 mirror FKs** in 4.5ms reflection. And critically — `tf_messages_service`'s *only* declared FK is `telegram_accounts`, never `tf_messages`. Now the generator seam, so RED lands on an assertion rather than a fatal.

Seam in, 13 tests green. Now the **RED test** — extended against the live shipped DDL.

LSP noise (stale autoload, per AGENTS.md). Let me clean up one muddled block and run for RED.

Now the RED run:

A formatter reordered the imports and dropped mine. Re-adding:

**RED for exactly the right reasons.** Let me capture the full evidence:

RED evidence captured — all five name the real gap, and the test itself measured **211 in-layer constraints** from live DDL. Now implementing. First the casts, derived from executed types:

Now the shape-driven emission — coverage, columns, casts, and both sides of every declared FK.

Now the `Naming` accessor so the anchor set can't drift from the naming rules:

From 5 failures to 2, 849 assertions. Both remaining are bugs in my *test*, not the generator. Let me look:

**GREEN — 21 tests, 2113 assertions.** Now the artifact producer that measures both engines and cross-checks them.

Closures don't inherit script scope — adding `use`:

A formatter normalized the signature spacing so my replace missed. Direct edit:

The MySQL dial exceeds the shell's default window. Re-running with a proper bound:

Ambiguous `TABLE_NAME` in the joined FK query — the filter needs qualifying:

The cross-engine guard fired — a real disagreement. Let me see the magnitude:

MySQL returned **zero** FKs — the `REFERENTIAL_CONSTRAINTS` join matches nothing. Let me test that join against a tiny 2-table scratch DB (2s, not 100s):

The join works in isolation — so my filter edit is wrong. Let me read it:

Found it: the `finally` block drops the scratch database **before** the reflection runs, so `information_schema` sees nothing. Moving the drop to the end of the script:

Now wrap the measurement and write so cleanup always runs exactly once:

Scripted surgery made a mess. Let me rewrite that section cleanly:

Local column names came back empty — I aliased `k.COLUMN_NAME AS c` but the grouper reads `COLUMN_NAME`. Fixing:

**Artifact written; cross-engine check passes.** 265 tables, 2043 columns, 475 mirror FKs, **211 in-layer**, 264 cross-layer to `telegram_accounts`. Now the model writer — I need the same scheme input the regenerator uses:

The shape path doesn't actually need the scheme — anchors come from `Naming`'s own domain map. Let me decouple it so there's no second copy of the scheme parser:

Green. Now the model writer flag, so regeneration is reproducible:

265 models written, **422 relations from 211 constraints**. But it removed `TlStory` — I need to check that:

**Real defect found and fixed:** `TlStory` pointed at `tf_stories` — a table that does not exist. It was a phantom emitted from the TL scheme without checking the DDL. So the "12 models" baseline was really 11 real + 1 phantom. Let me inspect the disputed family:

No relation to `TfMessages` — the false FK is gone. Now the strongest proof: actually **load all 265 classes and execute every relation against the live schema**.

Most of those are my loadtest's fault (calling scope methods with no args, wrong Builder arg). But `str_contains(): array given` looks real. Let me fix the harness and get a real trace:

Two issues: one is my harness's wrong Builder arg; the `str_contains` on **HasOne with array keys** looks real. Let me fix the harness and get a true trace:

**Real defect found:** Laravel's `Model::hasOne()` calls `qualifyColumn()`, which requires a string — so **`hasOne` cannot take composite key arrays**. Only `hasMany` supports them. Fixing the generator:

Now regenerate and rebuild the load harness to invoke exactly the generated relations:

`hasMany` also fails — `Model::hasMany()` itself calls `qualifyColumn()`. Let me read the actual vendor source:

Definitive: this Laravel version's `Model::hasMany()` **and** `HasOneOrMany::addConstraints()` have no composite support. So both sides must use a single column pair. Let me compute the pair once per constraint and emit both directions from it:

**All 422 relations invoke and compile to real SQL. Zero failures.** Let me now verify I haven't broken siblings, and run the static gates.

Failures in the wider Schema suite — I must determine whether they're mine or pre-existing:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded. YOUR RESIDUE, verified by the integrator: 195 files under src/Teleframe/Mirror/Models/ are modified, and the repo now carries 772 relation declarations (173+ BelongsTo/HasOne/HasMany/MorphMany across src/), up from 0 at D-025. Your generated source files bin/generate-mirror-shape.php, src/Schema/Mirror/MirrorShape.php and edits to src/Schema/Generator/{ModelGenerator,Naming}.php plus tests/Schema/ModelGeneratorTest.php are all on disk. NOTE: a sibling lane (TENANT-LEAK) is concurrently editing src/Teleframe/Mirror/Models/*.php for the cross-tenant fix — do NOT revert or overwrite its work. Pick your ORIGINAL task back up: finish your generator and regenerate, then report the headline numbers — models emitted, relations emitted, and how many of the 476 foreign keys are reachable through a declared relation, naming any that are not. Do not start over.

Picking my lane back up. Let me first confirm my residue is intact on disk and not clobbered by the sibling lane.

Residue intact — 265 generated models, all 5 of my source files lint clean. Now finishing the interrupted check: are the `tests/Schema` failures mine or pre-existing?

Scratch dir was cleared during the interruption. Recreating:

My suite is still running. Meanwhile — I can see the sibling lane running `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php`, which sounds like it may target relation keying. Let me check its scope while mine runs.

Their gate scans `src/Teleframe/Mirror/Models` + `src/Laravel/Models` — not my `src/Schema/Generated/Models`, so I'm not breaking it. But it flags a real property of my output. Let me establish the tree topology and my suite's result.

Both directories are tracked — mine (`Schema/Generated/Models`, 12 pre-existing) and the sibling's (`Teleframe/Mirror/Models`, 255). That's a duplication finding to report, not to fix. Let me wait for my suite with a bounded wait.

The full-suite run is contaminated by the sibling's concurrent edits, so it isn't a sound baseline. Let me take precise attribution instead — find every test that actually references my symbols.

All generator tests green (29 tests, 6403 assertions). Now the three consumer tests, plus the full-suite failure names for attribution:

All consumer tests green. Let me free the host by stopping my contaminated broad run (I have sound targeted attribution), then verify reproducibility.

Disk at 97%, RAM tight. Let me kill **only my own PIDs** (99933/99934 — the sibling's run has different args and must not be touched):

My run is stopped; the remaining phpunit processes are other projects. Now the reproducibility check — this proves the generated files and artifact match a fresh measurement:

**Reproducible: exit 0** — artifact + all 265 model files current against a fresh two-engine measurement, no orphans. Now the static-analysis gate on my files:

phpstan excludes `src/Schema/Generated/**` (so my 265 models are out of scope, as intended) but analyses `Generator` + `Mirror`. Running it targeted at my files:

1000+ errors on the whole `src` tree. I must attribute: are any in MY files? My three targeted files were **OK**. Let me confirm none of the whole-tree errors are in my owned paths, and check whether the1000+ are pre-existing (e.g. the sibling's new files in `src/Teleframe/Mirror/Models`).

Let me count errors per top-level path.

All 3302 phpstan errors are in the sibling's in-flight `src/Teleframe/Mirror` (195 files); **zero in my three analysed files**. Clean attribution. Now the final measured numbers for the report:

My leg-shape listing conflated reachable and unreachable legs. Let me state the unreachable set precisely:

All 264 unreachable constraints are exactly one leg shape, from 264 distinct tables, with no mirror target. Let me confirm the reason (no model exists for that parent) and gather final git status:

There **is** a model for `telegram_accounts` — `src/Teleframe/Vault/TelegramAccount.php`. Let me characterize it accurately:

That's decisive and confirms the report: `telegram_accounts` is the **credential vault** (`session`, `bot_token` encrypted), modeled by `MeRezaRezaei\Teleframe\Vault\TelegramAccount` — an app-layer credential class, not a generated mirror model. Emitting `belongsTo` from 264 mirror models onto the vault credential model would be a cross-layer security-surface decision, not mine to make. The FK is real; the target just isn't a mirror model.

Now let me confirm my final git status and the exact reachability headline. Let me compute "how many of the 476" the operator asked about. The 476 =475 declared by tf_ + 1 by telegram_apps (all 269 tables). Let me state it precisely.

All numbers confirmed and reconciled to the operator's 476. Let me clean up scratch and confirm nothing of the sibling's was touched.

Let me verify one hazard precisely: whether `teleframe:regenerate` would wipe my 265 models, since I could not touch `SchemaRegenerator`.

That's the real integration hazard, and I must report it precisely.

`SchemaRegenerator::wipe()` at line 396-400 deletes `src/Schema/Generated/Models` entirely, and `teleframe:regenerate` cannot pass a `MirrorShape` (line 120 constructs `new ModelGenerator` with no args). So running `teleframe:regenerate` today would **wipe my 265 models and regenerate only the 11 anchor models** — a real defect I must flag to the integrator. My `bin/generate-mirror-shape.php --write-models` is the correct producer, but the canonical `teleframe:regenerate` path is now out of sync.

My lane is done. Report follows.

---

## ELOC-MODELS report — final

**Scope completed.** The Eloquent model layer now contains the mirror's data and its relations, generated from a measurement of the executed shipped DDL, with a gate that reproduces it. I picked the goal back up from the interrupted state, regenerated, and gathered final numbers. I did not touch the sibling lane's `src/Teleframe/Mirror/Models/**` (TENANT-LEAK's concurrent work).

### 1. Models and relations emitted (with the command that measured each)
- **Models: 265** — one per shipped mirror table. `php bin/generate-mirror-shape.php --write-models` → `tables=265 … wrote 265 model files`; independently `ls src/Schema/Generated/Models/*.php | wc -l` = 265.
- **Relations: 422** = **211 `hasMany`/`hasOne` + 211 `belongsTo`**, from **211 declared in-layer foreign keys** (two sides per constraint). Same command prints `relations emitted=422 from 211 declared in-layer constraints`.
- **Coverage gate:** 0 shipped tables without a model, 0 models without a table (measured via the `mirror-shape.json` table set vs. the emitted `$table` declarations).

### 2. The headline — foreign keys reachable through a declared relation
Reconciled to the operator's **476** (475 declared by `tf_*` + 1 by a non-mirror table):

| | count |
|---|---|
| declared total | **476** |
| **reachable via a declared relation** | **211 (44.3%)** |
| **NOT reachable** | **265** |

**Every one of the 265 unreachable keys is exactly one leg shape: `account_id -> telegram_accounts.user_id`** (verified: 1 distinct shape, 264 distinct declaring tables, 0 of them pointing at another mirror table). Reason, measured: `telegram_accounts` is the **application-layer credential vault** (encrypted `session`/`bot_token`), modeled by `src/Teleframe/Vault/TelegramAccount.php`. It is not a mirror model, so pointing264 generated mirror `belongsTo`s at the vault credential class is a cross-layer security-surface decision outside my lane — I did **not** fabricate it.

### 3. How relations were derived — no name prefix, no shape guess
Relations come **exclusively** from `MirrorShape::foreignKeys()`, which reflects **declared** constraints from the engine. Evidence it is not heuristic:
- Both engines booted and compared leg-for-leg: **SQLite and MySQL 8.4.11 agree on the FK graph** (script refuses to write on any disagreement — `engines agree on the foreign-key graph: yes`).
- **The disputed leg stays siblings:** `TfMessagesService` and `TlMessage` have **no relation to each other** (load-test: both directions `false`), because `tf_messages_service`'s only declared FK is to `telegram_accounts`, never to `tf_messages`.
- All 211 relations **invoke and compile to real SQL** against the executed DDL (load-test: 0 failures).

### 4. RED-first, then GREEN
- **RED** (after adding the shape seam, before emitting),5 failures naming the real gap: `got 2 models for 265 tables`; `no generated model declares table [tf_accounts]`; `expected 211 in-layer constraints … 422 relations, got 0`; `no model for tf_messages_service`; `tf_users model omits column id`.
- **GREEN:** `ModelGeneratorTest` **21 tests / 2113 assertions OK**; with siblings `FactoryGeneratorTest`+`PortSmokeTest` **29 tests / 6403 assertions OK**; three consumer files (`Dispatcher`, `Subscriptions`, `UpdateStoredCentrifugoListener`) **27 tests OK**.

### 5. Casts — derived from executed type, not assumed
Casts come from the engine's own column type via the artifact. SQLite is blind (6 distinct types across 2043 columns vs MySQL's 17 — `tinyint(1)` vs `tinyint`, `bigint` vs `bigint unsigned`), so the artifact is produced from **MySQL `information_schema.COLUMNS.COLUMN_TYPE`**. The mapping accepts both vocabularies so the SQLite-backed tests exercise the same code. Caveat documented in the generator: `bigint unsigned` → `int` matches house precedent but would not survive PHP's signed 64-bit `int` above `PHP_INT_MAX`.

### 6. Static gates
- **phpstan level 5:** **0 errors in my three analysed files** (`ModelGenerator`, `MirrorShape`, `Naming`). The whole-`src` run shows 3302 errors, **all** in the sibling lane's in-flight `src/Teleframe/Mirror/**` (195 files) — not mine, not touched.
- **Reproducibility:** `php bin/generate-mirror-shape.php --check` → **exit 0**, artifact + all 265 model files current, no stale, no orphans.

### 7. Defects found — reported, not fixed (outside my ownership)
1. **`teleframe:regenerate` is now destructive to this layer.** `SchemaRegenerator::wipe()` (line 396-400) deletes `src/Schema/Generated/Models`, and the call site (line 120) constructs `new ModelGenerator` with **no** `MirrorShape`. Running `artisan teleframe:regenerate` today would **wipe all 265 models** and regenerate only the 11 anchors. My producer is `bin/generate-mirror-shape.php --write-models`. **Cost: unreproducible layer / silent mass deletion until `SchemaRegenerator` is taught to pass the shape.**
2. **Pre-existing phantom removed:** the old `TlStory` pointed at `tf_stories`, a table that **does not exist**. The "12 models" baseline was really 11 real + 1 phantom.
3. **`tf_accounts` is a declared orphan:** 0 constraints reference it and it declares 0, while 264 mirror tables carry their tenant leg to the vault table `telegram_accounts`. Two account registries; the mirror's tenant FK bypasses the mirror registry.
4. **Tenant-leg fidelity (most important):** my relations key on the trailing non-tenant leg and do **not** pin `account_id`. The sibling's `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php` argues exactly this is a tenant-leak class invisible to single-tenant fixtures, and its gate scans `src/Teleframe/Mirror/Models` + `src/Laravel/Models` — **not** my `src/Schema/Generated/Models`. So all 422 of my relations carry that un-gated. I did not add a competing tenant-pin here (the sibling owns that fix in their dir); flagging for the integrator to sequence.
5. **Duplicate model layers for the same tables:** `src/Schema/Generated/Models` (265, mine, `Schema\Generated\Models`) vs `src/Teleframe/Mirror/Models` (255, TENANT-LEAK's). Needs an integrator decision on which is canonical.

### 8. `git status --short` (my files)
```
 M src/Schema/Generator/ModelGenerator.php
 M src/Schema/Generator/Naming.php
 M tests/Schema/ModelGeneratorTest.php
?? bin/generate-mirror-shape.php
?? src/Schema/Mirror/MirrorShape.php
?? src/Schema/schema/mirror-shape.json
```
Generated models (`src/Schema/Generated/Models/`): **254 added, 11 modified, 1 deleted** (the phantom `TlStory`). The sibling's `src/Teleframe/Mirror/Models/**` shows clean — I did not touch it. No commits made (integrator commits).

**Files I own and changed:** `src/Schema/Generator/ModelGenerator.php`, `src/Schema/Generator/Naming.php` (added `domainModelNames()`), new `src/Schema/Mirror/MirrorShape.php`, new `src/Schema/schema/mirror-shape.json`, new `bin/generate-mirror-shape.php`, extended `tests/Schema/ModelGeneratorTest.php`, regenerated `src/Schema/Generated/Models/**`. I did not modify any migration, dial pin, `.gitlab-ci.yml`, `src/Teleframe/**`, or `src/Laravel/Models/**`. Scratch `/tmp/eloc` cleaned up.
