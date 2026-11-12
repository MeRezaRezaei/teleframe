You are lane `ELOC-REACH`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: prove that every foreign key in the mirror is reachable through a declared Eloquent relation — and that an update can be ingested and then read back through that relation graph. Today **zero** relations exist, so this is a gate that must go red first and pin the deliverable.

## WHY YOU EXIST
The operator's criterion:
> *"the final result is the laravel eloquent model containing all data and relations can ingest whatever update comes to the system"*

Measured: `grep -rn "function hasMany\|function belongsTo" src/` → **0**. The DDL carries **476 foreign keys over 794 legs**, proven on real MySQL 8.4.11. **None of it is reachable through Eloquent.**

A sibling lane (`ELOC-MODELS`) is building the models and relations **in parallel with you**. **You own NO production file** — that is the collision boundary that lets both proceed.

## YOUR DELIVERABLE — a gate that is RED now and must go GREEN when relations land
`tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php`

**Design it so it fails today for the RIGHT reason** — "0 of 476 keys reachable", not an import error or a syntax error. Check whether the model files even exist before you assume an import; a gate that fails on a missing class proves nothing about relations.

### What it must assert
1. **Totality.** Enumerate the foreign keys from the **executed shipped schema** — never a transcribed list — and assert that **each one** is the target of a declared relation method on some model. Report the count reachable vs total, both from your own measurement.
2. **Direction.** A relation must point the **right way**: the child's FK names the parent, so `belongsTo` belongs on the child and `hasMany`/`hasOne` on the parent. A relation that points the wrong way is worse than a missing one, because it silently returns nothing.
3. **Cardinality, from the DDL — never assumed.** `hasOne` is only correct when the child's key is unique; if the child key is `(account_id, id, position)`, the correct relation is `hasMany`. **Derive it from the executed key**, not from the class name. This exact confusion produced 23 false findings earlier today when a `oneToOne` test was really reading "fk legs == parent PK", true for 208 of 211 edges.
4. **A live behavioural half, not only source inspection.** Source inspection proves a method is *declared*; it does not prove it *works*. Ingest a real payload, then traverse the relation with Eloquent and assert the parent actually comes back. A declared-but-broken relation returns null and looks identical to an absent one.

### The control half — mandatory
The negative direction must fail. Remove or invert one relation and confirm the gate goes red naming that specific key. **A gate that cannot fail is not a gate**, and this repo has shipped several that could not — including one that was green while executing **zero assertions**, and one whose "1:1" test was true for 208 of 211 edges.

## THE READ-BACK PROOF — the operator's actual words
> *"can ingest whatever update comes to the system"* and *"integrity of data in database means everything"*

A second test file, `tests/Schema/AnUpdateIsReadableBackThroughItsRelationsTest.php`:
- ingest a real update through the production ingest path,
- read it back **through Eloquent relations**, not through a raw `DB::table()` query — a raw query proves the row exists, not that the object graph reaches it,
- assert the **chain validates each other**: the row's parent, the parent's own parent, and a child of the row all resolve,
- and assert the **negative**: an orphan that the DDL would refuse must NOT be readable through the graph. If it is, the relation is not enforcing anything and the gate is decorative.

**Both files go RED first.** Report the RED for the right reason before you report anything else.

## CONSTRAINTS
- **You own exactly two new test files.** That is your entire write surface.
- **Do NOT edit** `src/**`, any migration, the dial pins, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, `tests/MySql/**`, or any existing test. If an existing test conflicts with your finding, **report it** — do not "fix" it by editing.
- **Do not `git commit`.** The integrator commits. **Do not `git add -A`.**
- **Register the files if needed** — `tests/Schema/` is already registered; verify rather than assume, because a new `tests/` directory must be in `phpunit.xml.dist` or `TestSuiteRegistrationTest` fails.

## RULES
- **Never hand-write a table name, column list, or key list.** Derive everything from the executed schema or the committed catalog.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** If a test encodes a defect, fix the fixture and keep or raise the assertion.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. **Never poll a log waiting for a run.**
- **Do not run the full suite** — CI runs it on 8 shards. Target your files and `tests/Ingest`.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`; `tests/` may use regex.
- Never read `.env`, never print a session value, an `access_hash`, or a real DB password. Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- The host is under pressure (`/` was 93-98%, RAM tight). Keep scratch in `/tmp`, clean up after yourself.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry the same call about every 10 seconds, then report.

## THE COORDINATION POINT — report this explicitly
Your lane and `ELOC-MODELS` run **concurrently**. When you go RED, **say exactly what shape of relation would turn each failing key green** — the method name, the declaring model, the direction, and the cardinality. That list is what the integrator hands to `ELOC-MODELS` to unblock it, and it is the most useful thing you can produce. Derive it from the executed FK graph, so it is a specification rather than a wish list.

## REPORT BACK
1. **RED evidence for both files**, with the failure being the right one (keys unreachable, not a missing class).
2. **The specification**: for each unreachable key — child table, parent table, the relation that would fix it, its direction, and the cardinality **derived from the child's executed key**. This is the deliverable.
3. **Totals measured**: how many foreign keys exist, how many are reachable now (**expected 0**), with the commands.
4. **Your control half**, proving the gate fires.
5. Whether cardinality had to differ from the obvious reading anywhere, and where.
6. Anything that contradicts the operator's criterion, reported not fixed.
7. `git status --short` for your files.

I'll start by orienting in the repo and understanding what exists before writing anything.

Confirmed: 0 relations. Let me map the model layer and the executed schema.

`tests/Schema` is registered — good. Now let me fan out three read-only investigations in parallel (no file collision: all read-only).

While those run, let me establish my own ground truth on the FK graph — that's the core measurement my gate depends on.

MySQL server **is** up (access denied = live server, socket present). And there are two docs directly on-topic. Let me read them.

Critical find: `bin/generate-relation-graph.php` already **executes** the shipped migrations against in-memory sqlite and reflects `PRAGMA foreign_key_list`. That's my substrate. Let me examine it.

The generator is exactly the substrate I need. Let me find whether a test already boots migrations into in-memory sqlite (line 372 mentions one).

There's a sibling gate in the same family — the ideal template. Let me read it.

A `ShippedStoreSchema` helper exists. Let me read it plus the sibling gate that already builds the FK graph.

Excellent template. `MirrorRelationPlan` + `MirrorCatalog` are the proven derivation substrate. Let me read them.

Let me collect the subagent findings while I map model classes to tables.

I typo'd an id. Also the first agent hints models may not exist — that's critical for my gate's design. Let me check both.

Let me map tables→models precisely myself — my gate depends on this mapping.

A sibling lane is **already landing relations** (`TfChannelsColor::channel()`). Let me measure the live count.

Important: relations already exist (340 methods, 195 models). Let me verify their provenance — committed or a lane writing now.

Relations are **committed** at HEAD (340 methods, 195 models) — my brief's "zero relations" premise is stale. Let me measure the real gap and inspect base classes.

340 relation methods are already committed. Let me measure the **real** gap with a probe script before writing the gate.

I have what I need. Let me collect the subagent reports and write a probe to measure the real gap.

Let me write a probe script in /tmp to measure the real gap (read-only, no repo writes).

**476 constraints / 794 legs — exactly the operator's figures**, reproduced from executed DDL. Fixing the PHP version issue:

The function is declared after use. Let me hoist it.

`$this_matchesParent(` — I prefixed the call with `$`, making it a *variable* function call. But more importantly, regex-parsing method bodies is fragile. Let me use the far stronger approach: **actually instantiate the models and inspect real Relation objects** — which also proves direction and columns.

`reachable: 0` but 340 relations exist — and "257 relation instances" looks wrong. Let me verify whether that's reality or my probe's bug before reporting anything.

My probe had a real bug — I filtered by method *name* (`channel()`, not `belongsTo`), so it found only 1 relation per model. Filtering by **return type** instead:

The original `if` was multi-line. Removing the orphaned brace:

Now the real numbers: **340 relation instances, 166 reachable, 310 unreachable**. Let me analyze the unreachable set.

Let me validate my cardinality derivation against real executed keys before I trust it.

A discrepancy to settle before I build a deliverable on it — let me verify `tf_users`' FKs directly from a fresh boot.

Now I have ground truth. Note `tf_update_state` PK is `account_id` alone (unique → hasOne) while `tf_users` is `(account_id,id)` (→ hasMany). Let me check the ingest path findings.

`IngestTestCase` gives sqlite + full dial + FK enforcement + tenant seeding. Let me verify that and read the "recipe" summary.

Excellent, a proven recipe. Let me confirm the ingest test case and a working payload fixture.

`IngestTestCase` is exactly what I need. Let me find a proven payload fixture and the real relation methods.

A proven fixture trait with synthetic credentials. Let me see the main message payload and an existing test that reads back through relations.

`NestedIngestTest` is the exact proven pattern. Let me read its full setup to mirror it.

I now have everything. Let me check the relation read-back path (`$stored->message()`) and the FK-enforcement negative pattern.

Let me check the tenant side — 264 of 310 unreachable FKs point at `telegram_accounts`.

My `n_parents` heuristic was wrong. The operator's rule is purely "is the child's FK column-set unique". Let me recompute correctly.

Now the key remaining measurement: wrong-way and wrong-cardinality relations among the 340 declared.

Zero wrong-way and zero wrong-cardinality — but I must check the inverse (declared `hasOne` where the child key is NOT unique), which would be the real defect.

Measurements are clean and consistent. Let me confirm the read-back pattern and the orphan-refusal harness before writing.

I have all the proven patterns. Now writing the first gate file.

I left a bug in `modelClasses()` — it uses `MODEL_DIRECTORIES` directly instead of `modelDirectories()`, plus a leftover odd expression. Fixing both:

Global-class imports need explicit `use` in namespaced files. Let me fix those and the leftover expression.

That was my leftover garbage expression. Removing it:

Clean. But this test extends `TestCase` (Testbench) which has **no DB configured** — my gate needs the shipped migrations executed. Let me wire the environment and run it.

RED for the right reason on the main gate (310 unreachable keys). But **4 failures are my own harness bugs**, not findings. Fixing each:

**166 of 476** — matching my independent probe exactly. Now fixing my four harness bugs.

Bug 1: `expectedCardinality` is called per-iteration but `declaredRelations` indexes by *declaring* table — the real issue is the control picks an FK covered by **two** relations (child `belongsTo` *and* parent `hasMany`).

I need to declare `$hits` and close the foreach properly.

There's a stray `}` closing the foreach early. Removing it:

Now updating the control halves to remove **all** covering edges, and fixing the reversed-relation return shape:

Now the direction control — it must invert **all** covers too:

Now bug 3: the cardinality "loose" check compared `'hasOne'` against a class short name `'HasOne'` (case mismatch). And bug 4: `telegram_accounts` genuinely has no model — that's a **finding**, so the spec assertion must permit it explicitly.

Both control halves now pass — the gate provably bites. Two failures left: the genuine 310-key RED, the cardinality one, and the spec-shape assertion.

"declared hasmany, child key says hasMany" — my `strtolower` made the comparison case-inconsistent. Comparing normalized-to-lowercase on both sides:

Now the spec assertion: `telegram_accounts` genuinely has no model — that's a real finding, so the assertion must accept that shape as actionable.

Cardinality now passes (0 real defects). The remaining spec failure is the `telegram_accounts`/`telegram_apps` no-model finding — a genuine gap. Let me confirm and inspect the spec output quality.

My regex requires `on <model>` but the spec says "on Model : HasOne". Let me align the spec format with the pattern.

The pattern requires a camelCase name; my derived name is snake_case. Let me make the derived method name match repo convention (singular entity).

The `i` flag didn't help — the pattern needs a **camelCase identifier** after the parens. Let me fix the pattern properly.

**Exactly one failure remains — the real RED.** 4 control/spec/cardinality tests pass. File 1 is done. Now file 2, the read-back proof.

Two of my own bugs — missing default arg and undefined constant. The other 2 arms (including the negative) already pass.

The main read-back test passes. This failure needs investigation — it could be a real tenant-isolation defect or my test's error.

The scope is driven by `AccountContext`, not by `forAccount()`. Let me verify whether this is a real defect or my test's misunderstanding.

Now I understand. `forAccount()` scopes the *root* query, but a **relation's** query re-joins from the parent's key. Let me confirm the exact mechanism.

Both tenants ingest the **same** message id (1186). Let me verify whether this is genuine cross-tenant leakage through the relation.

This is a **real defect**, not a test artifact. `hasMany(..., 'id', 'id')` matches on `id` alone — dropping `account_id` — so it crosses tenants. Let me prove it definitively.

Genuine cross-tenant leakage. Let me verify it's not a fixture artifact — message ids are only unique per-peer, so two accounts legitimately share id 1186.

**Confirmed a real, serious defect.** The FK is 4-column `(account_id, peer_type, peer_id, id)` but `entities()` matches on `id` alone — and `id` is NOT unique. Let me confirm the correct cardinality is `hasMany` (it is — position varies).

Let me check whether the existing `AccountIsolationTest` already covers this — if so, my finding may contradict a passing test.

No existing test covers relation-level tenant isolation. My finding is new and genuine. Let me run the targeted suites to confirm I broke nothing.

Registration passes. Let me verify I didn't break the neighbouring suites I depend on.

All neighbouring suites green. Let me generate the deliverable specification and verify my write surface.

The spec is dominated by "NO MODEL for telegram_accounts" — accurate but less useful. The real blocker is one shared missing parent model. Let me quantify the true breakdown.

The specification is actionable. Let me verify my write surface and clean up scratch.

Those `src/` and `ModelGeneratorTest.php` changes are **not mine** — the concurrent `ELOC-MODELS` lane. Let me confirm.

Confirmed — those are the concurrent lane's in-flight work, not mine. Let me clean up scratch and do a final verification.

Both files RED for genuine, distinct reasons. Lane complete.

## 1. RED evidence — both files, failing for the right reason

```
Tests: 10, Assertions: 357, Failures: 2
```

**File 1** — `EveryForeignKeyIsReachableThroughARelationTest`: 6 tests, 4 green, **1 RED**:
```
REACHABLE 166 of 476 foreign-key constraints (794 legs)
```
Failure is *keys unreachable*, not a missing class — 310 keys listed by name. The population self-check passes, and both control halves pass.

**File 2** — `AnUpdateIsReadableBackThroughItsRelationsTest`: 4 tests, 3 green, **1 RED** (finding #6 below). The read-back chain, the cross-tenant contrast, the orphan refusal, and the orphan-lands control all pass.

Both registered: `TestSuiteRegistrationTest` OK (2 tests). Neighbours green: `AccountIsolationTest` + `IngestFkEnforcementIsOnTest` + `NestedIngestTest` → OK (22 tests).

## 2. The specification (the deliverable)

**255 of the 310 are one shared blocker:** no Eloquent model for `telegram_accounts`. Every `tf_*` tenant FK needs it. Write that one model and 255 keys unblock at once.

**55 are distinct work.** Split by cardinality derived from the child's executed key:

| Shape | Count | Example |
|---|---|---|
| `hasOne` on parent (child FK set **is** unique) | 38 | `tf_channel_participants_inviter(account_id,channel_id,user_id) → tf_channel_participants` → `HasOne` on `TfChannelParticipant` |
| `hasMany` on parent **or** `belongsTo` on child (FK set **not** unique) | 17 | `tf_channel_participants(account_id,channel_id) → tf_channels` → `HasMany` on `TfChannel`, or `belongsTo` on `TfChannelParticipant` |

Full 310-line spec is attached to the failure message of file 1.

## 3. Totals measured

```
FK constraints (grouped): 476      FK legs (columns): 794
tables created: 269                models: 257 (194 with ≥1 relation)
declared relation instances: 340   REACHABLE: 166   UNREACHABLE: 310
```
`timeout -k 5 250 php vendor/bin/phpunit --no-coverage tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php`

476/794 reproduce the operator's figures exactly — grouped by constraint `id`, since `PRAGMA foreign_key_list` emits one row per column.

## 4. Control half — the gate fires

Two halves, both green:
- **Removal**: deletes every covering relation, requires the predicate to flip to unreachable *naming that key*.
- **Inversion**: re-labels a covering `belongsTo` → `hasMany`, requires reachability to drop.

Both initially **failed** — the first because a key covered from *both* sides stayed reachable. I fixed the predicate, not the assertion.

I also caught myself: my first probe filtered relations by method *name* and reported "0 reachable" — a false zero. The gate filters by **return type**.

## 5. Cardinality differing from the obvious reading

Yes, in **294 of 476** cases. `hasOne` is correct for only 182. The load-bearing cases:

- `tf_update_state(account_id)` → PK is `account_id` **alone** → **`hasOne`**, while every sibling table is `(account_id,id)` → `hasMany`. Same tenant FK, opposite cardinality.
- `tf_messages_reply_markup_rows(account_id,peer_type,peer_id,id)` → child PK adds `position` → `hasMany`.
- `tf_attach_menu_bots_icons(account_id,bot_id)` → PK `(account_id,bot_id,position)` → `hasMany`.

My first derivation used a multi-parent heuristic and got 1 `hasOne`; the executed-key rule gives 182. The heuristic was wrong and I discarded it.

## 6. Contradicts the operator's criterion — reported, not fixed

**Cross-tenant leakage in `TfMessage::entities()`.** Declared `hasMany(TfMessageEntity::class, 'id', 'id')` — matches `id` alone. The FK is 4-column `(account_id, peer_type, peer_id, id)`; `id` is not unique, and message ids are unique only per-peer. A message under tenant 7 returned **3 entity rows belonging to tenant 8**.

`pinPeerScope` re-adds `peer_type`/`peer_id` but **never `account_id`**. `AccountScoped::forAccount()` scopes the root query only — a relation re-queries from the parent key, which carries no tenant leg. `tests/Schema/AccountIsolationTest.php` does not cover this. `src/**` is not my surface; reported in the failure message.

Also: **zero wrong-way and zero wrong-cardinality relations** among the 340 declared — the sibling lane's work is directionally and cardinally sound. Its gap is *coverage*, not correctness.

## 7. `git status --short` — my files

```
?? tests/Schema/AnUpdateIsReadableBackThroughItsRelationsTest.php
?? tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php
```
`M src/Schema/Generator/{ModelGenerator,Naming}.php`, `M tests/Schema/ModelGeneratorTest.php`, `?? src/Schema/Mirror/MirrorShape.php` are the **concurrent `ELOC-MODELS` lane's** in-flight work (mtimes interleave with mine) — untouched by me. No commit, no `git add`. Scratch cleaned from `/tmp`.

**For the integrator:** hand `ELOC-MODELS` the `telegram_accounts` model first — it is 82% of the remaining work and unblocks 255 keys.
