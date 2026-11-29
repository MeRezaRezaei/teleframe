# PLAN LOG — CHANGELOG: Requirements 4 & 5

**Plan:** `.brain/plans/2026-10-13-fk-integration-and-hard-failure.md`
**Companion logs:** `…-summary.md` · `…-risks.md` · `…-considerations.md`

## What changed, relative to the brief this plan replaces

### CHANGED — the headline figure is wrong in the old brief

| | old brief | measured at HEAD `14c7c370` |
|---|---|---|
| soft links | 171 | **0** |
| families remaining | 9 (one down) | **0 — all twelve migrations are on disk** |
| unconstrained single-parent relations | implied large | **0**, proven three ways |

**Why the old figure was wrong:** it predates the family migrations. They landed between
that brief and now. A plan built on it would have re-dispatched work that is already
committed — the exact "sweep believed it was complete and was not" pattern D-010 names,
running in reverse.

### CHANGED — the shape of obligation 5

The old brief treated obligation 5 as a single tenant-FK proof. It is not: **7 of 11 families
already ship a dedicated MySQL proof** and **4 do not**. The work splits by family instead
of being one open item.

### ADDED — T1, the red pin

Not in the old brief at all. `CURATED_DIAL_COUNT = 60` is asserted by `assertCount`, not by
`assertLessThanOrEqual`, so 61 files fails it. **A red gate on a clean tree**, invisible to
anyone reading the migration directory.

### ADDED — T2, the stale generated stamp

Not in the old brief. `docs/schema/mirror-relation-graph.md:2` reads `measured at commit
7a06e62b`; HEAD is `14c7c370`; `6603387e` and `7a06e62b` both touched
`src/Laravel/Migrations/`. D-012 rule 1: *"A stale generated stamp is a red gate, and the fix
is as cheap as the detection."*

### ADDED — T6, the lying citation

`.github/workflows/db-tracks.yml:499` cites `.gitlab-ci.yml:585-717` as its source. That
range does not contain the job; `.gitlab-ci.yml` has exactly one job, `publish-public`.

### UNCHANGED — deliberately

- The operator's two binding rules (no hand-written join lists; never change a primary key to
  fit a constraint) are quoted verbatim and remain the plan's stop conditions.
- `unconstrained = 0` is not treated as completion. It is the starting measurement.

## Decisions this plan makes

| # | decision | alternative rejected | where recorded |
|---|---|---|---|
| P-1 | Plan the six residual items, not the nine stale families | execute the old brief literally | Task 0–4 |
| P-2 | Task 2 writes **no migration** | constrain the 8 polymorphic relations now | `.brain/decisions.md` (the executing agent records the outcome) |
| P-3 | MySQL proofs are written locally and proven in CI only | add a local MySQL server | measured: both env vars unset |
| P-4 | Task 4 fixes the citation rather than adding a GitLab mysql job | re-create the cited job | the job already exists on GitHub and passed |

## Not decided here, on purpose

Whether any of the 8 polymorphic or 1 sibling relations *can* be constrained without a key
change. That is a per-relation judgement requiring the executed schema, and the operator's
rule is **flag, do not migrate**. Task 2 records the answer; it does not pre-guess it.

## Measurement provenance — every figure and its command

| figure | command |
|---|---|
| anti-rot gate GREEN, 4/26, 40.6s | `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` |
| `singleParent 198 · polymorphic 8 · unconstrained 0 · sibling 1` | MEASUREMENT lane bootstrap: 61 migrations executed on in-memory sqlite, then `MirrorRelationPlan::fromConnection()` |
| `tables 261 (tf_ 257) · with FK 256 · without FK 1 · constraints 459` | `timeout -k 5 300 php bin/generate-relation-graph.php` |
| `fk 257 · soft 0 · root 4`; 71 polymorphic pairs; 0 unconstrained | same, read from the generated document |
| 61 migration files | `ls -1 src/Laravel/Migrations/*.php \| wc -l` |
| `CURATED_DIAL_COUNT = 60` | `tests/Schema/MySqlDialPortabilityTest.php:457`, asserted `:462-466` |
| golden ceiling 61 | `tests/Schema/ShipDialGoldenTest.php:396` |
| 18 MySql test files, 7 family FK gates | `ls -1 tests/MySql/` |
| MySQL not runnable here | `printenv TELEFRAME_MYSQL` → unset; `printenv TELEFRAME_MYSQL_DATABASE` → unset |
| `mysql-tests` job exists on GitHub, not GitLab | `grep -n "mysql-tests\|mysql:8.4\|TELEFRAME_MYSQL" .gitlab-ci.yml` → 0 matches; `db-tracks.yml:499,518,564-569,752` |
| tree clean at HEAD | `git status --short` → empty; `git log --oneline -8` |
| the 12 residue paths are committed | `git diff --stat -- src/Laravel/Migrations src/Schema/Mirror tests/Schema/Mirror tests/Backfill` → empty |

## One thing the MEASUREMENT lane did that it should not have

It ran `php bin/generate-relation-graph.php` in a **read-only** lane, which writes the
tracked document. The result was left in the tree as a dirty `docs/schema/mirror-relation-graph.md`.
It is a *correct* regeneration and Task 1 regenerates it properly from a clean tree anyway,
so nothing is lost — but a read-only lane that writes is a lane that can silently invalidate
another lane's baseline. **Recorded here rather than quietly fixed.**