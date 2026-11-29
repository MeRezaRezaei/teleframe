# Goal index — verbatim `2026-10-10-structure-then-remove-generators`

**Mission:** `.brain/missions/2026-10-10-structure-then-remove-generators.md`
**Verbatim:** `.brain/verbatim/2026-10-10-structure-then-remove-generators.md`

Every acceptance command is copy-pasteable, runnable from the repository root, and exits
non-zero on failure. `timeout` bounds are part of the command. **No goal is check-marked —
the repo was not verified against any of them by the extracting lane.**

⚠ **G7 (the removal) is scheduled after G1–G6 on purpose.** Removing `bin/generate-mirror-shape.php`
permanently ends the ability to re-measure `mirror-shape.json`, which is the artifact the
whole Eloquent relation layer is derived from. The proof comes first or the rollback is
the only thing left.

---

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

---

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

---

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

## Summary

| ID | Goal | Acceptance (excerpt) | Depends on |
|---|---|---|---|
| G1 | Fidelity invariant proven on MySQL, not SQLite | `audit-fidelity.php --engine=mysql --no-write` → `EXIT=0` | — |
| G2 | Auditor blind spots closed (4 parents, 386 columns) | grep `blind parent` → `0` | G1 |
| G3 | Fidelity audit wired into CI + committed report current | `grep -rq audit-fidelity .github/workflows/` + `--check` → `EXIT=0` | G1, G2 |
| G4 | Eloquent graph proven traversable behaviourally on real engine | 3 targeted tests, `TELEFRAME_MYSQL=1` → `EXIT=0` | G1 |
| G5 | Full gate set green on the tree that loses the generators; tree quiescent | `git status --short -- src tests bin composer.json \| wc -l` → `0` | G4 |
| G6 | **REHEARSAL** — removal survivable + rollback proven on scratch clone | evidence file + `git tag -l teleframe-pre-generator-removal` non-empty | G1–G5 |
| G7 | **REMOVE** generator scripts; keep output; convert the 2 indirect-CI tests; catalog untouched | absence loop → no `STILL PRESENT`, no `CATALOG DELETED`; generated trees clean | **G6** |
| G8 | TL still the only authority after removal | `AUDIT=0` + `TL-AUTHORITY-INTACT` | G7 |
| G9 | Profound map supersedes `mirror-relation-graph.md`, authored with the DB skills | `test -f docs/schema/teleframe-relation-map.md`, ≥6 `## ` sections | G8 |
| G10 | Map is a checked artifact with a staleness gate against the DDL | grep in `tests/` + `phpunit tests/Schema/` → `EXIT=0` | G9 |

**Blocked-locally goals:** G1, G4 (and the MySQL half of G5) need a reachable MySQL with
credentials. MySQL 8.4.11 and Postgres 17.11 are installed and listening, but MySQL refuses
the OS user and no `postgres:17` / `mysql:8.4` service container is running. **Run these in
CI** (`db-tracks.yml` has both service containers), never with a guessed credential.