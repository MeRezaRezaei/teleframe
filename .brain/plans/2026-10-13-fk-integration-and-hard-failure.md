# PLAN — Requirements 4 & 5: FK integration, and FK failure that hits hard

**Date:** 2026-10-13 · **Stage:** PLAN (rung 4) · **Source goals:** V2 obligations 4 and 5
**Operator's words:**
- obligation 4 — *"the database is fully FK-integrated"*
- obligation 5 — *"if a foreign key fails it hits things all"*

**Companion logs (read them, do not skip):**
`.brain/plans/logs/2026-10-13-fk-integration-summary.md` ·
`…-changelog.md` · `…-risks.md` · `…-considerations.md`

---

## THE HEADLINE, because it invalidates the plan you would write from the old brief

**Requirement 4 is ~95% done and the old figure is stale.** The earlier brief said
*"171 soft links remain, one family down, nine to go."* That is false against HEAD
`14c7c370`. Measured twice, independently, today:

| measurement | command | result |
|---|---|---|
| unconstrained single-parent relations | `vendor/bin/phpunit tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` | **exit 0 — GREEN**, 4 tests / 26 assertions, 40.6s |
| `MirrorRelationPlan::unconstrained()` | plan class run against 61 executed migrations | **0** |
| graph's own "single-parent relations FK-able but carrying NO constraint" | `php bin/generate-relation-graph.php` | **0** — *"None. Every singleParent relation carries a real constraint."* |
| soft links by link kind | same | **soft 0** (was 171) |

`MirrorRelationPlan::counts()` at HEAD: `singleParent 198 · polymorphic 8 · unconstrained 0 · sibling 1`
— **207 relations across 39 parent tables.**

**All 12 family migrations already exist on disk** (`2026_10_04_0008{00,10,…,90}` +
`001200`), plus the tenant sweep `000700`. The work landed. The plan below therefore
does **not** dispatch nine families. It closes what is actually open.

---

## WHAT IS ACTUALLY OPEN — six items, ranked by blast radius

| # | item | measured fact | severity |
|---|---|---|---|
| **T1** | `MySqlDialPortabilityTest` pin is RED | `CURATED_DIAL_COUNT = 60` (`tests/Schema/MySqlDialPortabilityTest.php:457`) asserted **exactly** at `:462-466`; measured **61** files | **a red gate on a clean tree** |
| **T2** | generated graph is stamped behind HEAD | `docs/schema/mirror-relation-graph.md:2` says `measured at commit 7a06e62b`; HEAD is `14c7c370`; `6603387e` and `7a06e62b` both touched migrations | **`RelationGraphIsCurrentTest` red** (D-012 rule 1) |
| **T3** | 4 families have no dedicated MySQL FK proof | no `tests/MySql/…FkOnMysqlTest.php` for `tf_messages`, `tf_stars_transactions`, `tf_chats`, `tf_stars_subscriptions` — 7 of 11 do | obligation 5 gap |
| **T4** | 8 polymorphic + 1 sibling relations carry no constraint | `counts()` above; **71** tables carry a `{base}_type`+`{base}_id` pair | declared gap |
| **T5** | 1 `tf_*` table has no FOREIGN KEY at all | graph: `tables 261 (tf_ 257) · with FK 256 · without FK 1` | needs naming |
| **T6** | `db-tracks.yml` cites a job that does not exist | `.github/workflows/db-tracks.yml:499` cites `.gitlab-ci.yml:585-717` as its source; `.gitlab-ci.yml` has one job, `publish-public` | doc rot |

---

## TASK 0 — UNBLOCK THE TREE (do this first; everything else sits on it)

**Files:** `tests/Schema/MySqlDialPortabilityTest.php:457` · `tests/Schema/ShipDialGoldenTest.php:396`

- [ ] **Step 1 — Confirm the failure yourself, do not trust this document.**
  ```bash
  timeout -k 5 300 vendor/bin/phpunit --no-coverage tests/Schema/MySqlDialPortabilityTest.php 2>&1 | tail -20
  ```
  Expected: RED naming 60 vs 61. **If it is green, stop and report — the pin moved.**

- [ ] **Step 2 — Move BOTH pins in the same commit.** `MySqlDialPortabilityTest.php:457`
  → `61`; `ShipDialGoldenTest.php:396` → `62` (it is a ceiling, so it must stay one above).
  **The reason goes in BOTH comments** — `MySqlDialPortabilityTest.php:450-456` already
  states the rule: *"if and when it is committed, this constant goes to 61 in that same commit."*
  Write what the 61st file is: `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`.

- [ ] **Step 3 — Prove both pins now agree.**
  ```bash
  ls -1 src/Laravel/Migrations/*.php | wc -l
  timeout -k 5 300 vendor/bin/phpunit --no-coverage tests/Schema/ShipDialGoldenTest.php 2>&1 | tail -10
  ```

---

## TASK 1 — REGENERATE THE GRAPH FROM A CLEAN TREE (D-012)

**D-012 is binding and was paid for:** a graph regenerated in a dirty tree encodes another
lane's uncommitted work inside a file nobody reads.

- [ ] **Step 1 — The tree must be clean before you regenerate.**
  ```bash
  git status --short
  ```
  Anything other than `docs/schema/mirror-relation-graph.md` is a **STOP**. Park it
  (`git stash push --include-untracked`), regenerate, then `git stash pop`. Do not
  generate around another lane's edits.

- [ ] **Step 2 — Regenerate.**
  ```bash
  php bin/generate-relation-graph.php
  ```
  Report the headline line verbatim: `tables N (tf_ N) · with FK N · without FK N · constraints N`.

- [ ] **Step 3 — The stamp must be the last commit that touched `src/Laravel/Migrations/`.**
  ```bash
  head -2 docs/schema/mirror-relation-graph.md
  git log --format=%h -1 -- src/Laravel/Migrations/
  ```
  **These two must be equal.** They will NOT equal `git rev-parse --short HEAD`, and that is
  by design: `bin/generate-relation-graph.php:606-608` stamps the last migration-touching
  commit because the gate byte-compares the document against a fresh run — a HEAD-derived
  stamp would move on every unrelated commit and the gate would fire constantly. Its
  docblock at `:587-604` says so. **An earlier draft of this plan wrongly said "the stamp must
  be HEAD" and told the agent to stop if it was not; that instruction was factually wrong and
  would have made the agent refuse the very task this plan exists to perform.**

- [ ] **Step 4 — The gate.**
  ```bash
  timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/RelationGraphIsCurrentTest.php 2>&1 | tail -20
  ```

- [ ] **Step 5 — Reconcile, do not adjust.** The FK-bearing count should **rise** by the
  number of tables constrained. If a number moved the wrong way, a constraint did not
  apply — find out why before committing a graph that contradicts the schema (D-013:
  *"reconcile the numbers"*; a graph that contradicts the schema is worse than a stale one).

---

## TASK 2 — NAME THE FIVE RESIDUAL GAPS (obligation 4's tail)

No new migration in this task. **This task exists so nothing is left unlabelled** — and
an unlabelled gap is the exact failure this whole programme was written to stop.

- [ ] **Step 1 — Name the one table with no FOREIGN KEY.**
  ```bash
  grep -E '^\| *[a-z_]+ *\|' docs/schema/mirror-relation-graph.md | head -5
  ```
  Better: read the graph's own "without FK" row. Report the table and whether it is
  legitimately constraint-free (a root with no parent) or a hole.

- [ ] **Step 2 — Name the 8 polymorphic relations and the 1 sibling.**
  ```bash
  php -r 'require "vendor/autoload.php";
  // mirror bin/generate-relation-graph.php bootstrap, then:
  //   $p = MirrorRelationPlan::fromConnection($conn);
  //   foreach ($p->polymorphic() as $r) { echo $r["child"]." -> ".$r["parent"]." (".implode(",",$r["columns"]).")\n"; }
  //   print_r($p->sibling()); print_r($p->counts());'
  ```
  **Every one must carry a `reason` naming the mechanical cause.** D-025: *"A relation must
  correspond to a real declared FOREIGN KEY read from the executed schema. Never infer one
  from a name prefix or a column-shape guess."*

- [ ] **Step 3 — Do NOT build the `tf_peers` registry.** D-021 recorded that decision:
  `tf_peers` is **not** the fix for polymorphic references, and a registry that is never
  populated turns every existing join into an FK violation — the database stops accepting
  real Telegram data. Reading D-021 is part of this step.

- [ ] **Step 4 — Record the outcome** as a new decision in `.brain/decisions.md`: what the
  8 + 1 are, why each is unconstrainable **without a key change**, and what would make it
  wrong.

---

## TASK 3 — THE FOUR MISSING MySQL PROOFS (obligation 5)

**This is obligation 5's real content:** *"if a foreign key fails it hits things all"* is only
satisfied when the failure is **demonstrated on the engine the data lives in.**

Seven of eleven families already ship this. Four do not:

| family | SQLite gate | MySQL gate | exists? |
|---|---|---|---|
| `tf_messages` | ✅ | — | **MISSING** |
| `tf_stars_transactions` | ✅ | — | **MISSING** |
| `tf_chats` | ✅ | — | **MISSING** |
| `tf_stars_subscriptions` | ✅ | — | **MISSING** |

**Do NOT run these locally.** `TELEFRAME_MYSQL` and `TELEFRAME_MYSQL_DATABASE` are both unset
here (measured), so every class skips at `setUp()`. Write them; prove them in CI.

- [ ] **Step 1 — Copy the template verbatim, then change only the family.**
  `tests/MySql/TfChannelsFamilyFkOnMysqlTest.php` is the shape. Extend `MySqlTestCase`
  (`:127` `final protected function migratedMysqlConnection(): Connection`), use
  `HasEndpointFixtures` where a payload is needed, and seed the tenant keyed on
  `user_id` — **never `id`** (D-033: `telegram_accounts.user_id` is the canonical tenant key).

- [ ] **Step 2 — The refusal half, and it must read the DRIVER slot.**
  ```php
  // verbatim from tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php:90-95
  self::assertSame(
      1452,
      (int) ($thrown->errorInfo[1] ?? 0),
      'expected MySQL error 1452 (cannot add or update a child row); got: '
      .$thrown->getMessage().' / errorInfo='.json_encode($thrown->errorInfo),
  );
  ```
  Asserting SQLSTATE proves nothing — it is the generic `HY000`/`23000`.

- [ ] **Step 3 — The CONTROL half, in the same test. This is not optional.**
  ```php
  // verbatim shape from ForeignKeysAreEnforcedOnMysqlTest.php:51-71
  $landed = false;
  $db->statement('SET SESSION foreign_key_checks = 0');
  try {
      $db->table('tf_messages')->insert($this->orphanRow(messageId: 1));
      $landed = $db->table('tf_messages')->where('account_id', self::ORPHAN_ACCOUNT_ID)->exists();
  } finally {
      $db->statement('SET SESSION foreign_key_checks = 1');
  }
  self::assertTrue($landed, 'with foreign_key_checks = 0 the orphan MUST land. If it did not, '
      .'this control half is not measuring what it claims and the refusal half below proves nothing.');
  $db->table('tf_messages')->where('account_id', self::ORPHAN_ACCOUNT_ID)->delete();
  ```
  The `finally` matters: without it a raise below leaves the session permissive for every
  later assertion in the process. Also assert `SELECT @@SESSION.foreign_key_checks` is back to `1`.

- [ ] **Step 4 — Assert enforcement was ON before you measured it** (D-022: *"A gate that
  cannot prove it is enabled is not a gate."*). `MySqlTestCase.php:219-229` already reads
  `SELECT @@SESSION.foreign_key_checks`; keep that assertion in force.

- [ ] **Step 5 — The gate must REFUSE to skip.** `mysqlTrackEnabled()` returns `true`
  unconditionally on `TELEFRAME_MYSQL=1` *before opening a socket* (`RunsMysqlMigrations.php:147-164`),
  so under the force flag there is no skip path — an unreachable server raises the real
  PDO error. Do not add a skip.

- [ ] **Step 6 — Prove it bites.** Do NOT prove this locally (you cannot). State in the commit
  message that the proof is CI-only, and name the job.

---

## TASK 4 — CI PROOF AND THE STALE CROSS-REFERENCE

- [ ] **Step 1 — Fix the lying citation.** `.github/workflows/db-tracks.yml:499` cites
  `.gitlab-ci.yml:585-717` as the source of its mysql-tests blocks. **That job does not
  exist** — `.gitlab-ci.yml` has exactly one job, `publish-public`. Either repoint the
  citation at `.github/workflows/db-tracks.yml` itself or delete it. A comment that points
  at a file that cannot answer the question is worse than no comment.

- [ ] **Step 2 — Confirm the job that actually runs your new tests.**
  `db-tracks.yml:499` `mysql-tests:` · service `mysql:8.4` (`:518`) · `TELEFRAME_MYSQL: "1"`
  · runs `vendor/bin/phpunit tests/MySql` (`:752`). Last observed run of this job: **success**.

- [ ] **Step 3 — Push and report `CI running (run <id>) — watcher pending`.**
  Do not wait. Do not report it green. `glab ci status` first (the mirror must succeed
  before GitHub has a branch — see `AGENTS.md`), then `gh run watch`.

---

## THE TWO RULES THAT BOUND THIS WORK — from the operator, verbatim

From `.brain/verbatim/2026-10-04-notes.md:12117`:

> *"A hand-written join column list is forbidden by the plan's global constraints — if a
> family needs one, flag it as BLOCKED with the reason."*

From the same file, line 12118:

> *"never widen a primary key to make a constraint fit, because a widened parent with
> unwidened children produces children whose `id` resolves to no parent row, which is a NEW
> inconsistency. Flag every such case."*

Corroborated by D-023: *"change it only in the direction that cannot orphan, and prove by
enumeration that no narrower reference exists."* D-020 already rejected both directions for
the 6 `tf_dialog_filters` refusals.

**Consequence for this plan:** if Task 2's 8 polymorphic + 1 sibling relations can only be
constrained by a key change, **you stop and record them — you do not migrate them.** The
on-delete scope is also fixed by D-004: **CASCADE + RESTRICT for `tf_*`, nothing else.**
`SET NULL` is outside the mirror family.

---

## COMPLETION CRITERIA — each with the command that proves it

1. `ls -1 src/Laravel/Migrations/*.php | wc -l` agrees with **both** dial pins. → Task 0 Step 3
2. `EveryFkableRelationHasAConstraintTest` is **green** — already is; prove it, do not assume. → `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php`
3. The graph is regenerated from a **clean** tree and its stamp **is** HEAD. → Task 1 Step 3
4. **Every** residual relation (8 polymorphic + 1 sibling + the 1 FK-less table) is **named with a mechanical reason**. → Task 2
5. **All 11** families have a MySQL half asserting **1452 from `errorInfo[1]`** plus the **control half**. → Task 3
6. The credential guard is clean. → `timeout -k 5 120 php bin/scan-credentials.php` (exit 0)
7. CI is running behind the push — **reported as running, never as green**. → Task 4 Step 3

## WHAT THIS PLAN DELIBERATELY DOES NOT DO

- **Does not dispatch nine FK families.** They landed. That instruction is stale and acting
  on it would duplicate shipped migrations.
- **Does not build the `tf_peers` polymorphic registry.** D-021 rejected it.
- **Does not widen or narrow a primary key** to make a constraint fit — Task 2 records those
  cases instead.
- **Does not run the MySQL track locally.** It cannot run here; both variables are unset.
- **Does not run the full suite locally** (`AGENTS.md`, D-036). Targeted files only.
- **Does not regenerate the graph in a dirty tree** (D-012).