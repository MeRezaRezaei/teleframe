You are a CHILD AGENT at level L1: you OWN exactly ONE goal — extract the MISSION and the ordered GOAL INDEX from the operator's newest verbatim, measured against the repository as it actually is right now. You may nest subagents (L2/L3) to read the repo in parallel. You must NOT change any behaviour, and you must NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## The verbatim (read it WHOLE, from disk, before anything else)
`.brain/verbatim/2026-10-10-structure-then-remove-generators.md`
It is captured whole and unedited. Everything after the `---` rule labelled "Extraction notes" is NOT the operator's words — it is prior analysis and you may use it as a hypothesis, but you must verify it against the repo rather than trusting it.

## The operator's order, which IS the goal
1. make sure codes are logically sound
2. then let the generators be removed from the project
3. after that rely only on the structure we have from the Telegram MTProto
4. and that lets us make a map of all the relations and data structure — the operator recommends doing this with the MySQL / general database skills so the map is **profound**
5. rationale: after the main structure is made the only thing that remains is simple adjustments when Telegram updates things; data is always read through Eloquent; the ingest line separates data-handling-to-Telegram from app logic and makes loop prevention possible; handlers are Redis events carrying a single update id; the vision is that the package handles all concerns one developer has about Telegram.

## Your deliverable — TWO files, and nothing else

### File 1: `.brain/missions/2026-10-10-structure-then-remove-generators.md`
One mission, stated in the operator's terms, with:
- the verbatim quoted (whole, or the load-bearing passages verbatim);
- what it demands of the project;
- what "logically sound" must MEAN here to be checkable, not rhetorical;
- what "remove the generators" must MEAN precisely — and the honest risk it carries;
- what "rely only on the Telegram MTProto structure" means for the catalog and the fidelity auditor (are they deleted, demoted to proof-only, or kept? decide, and say why);
- what a "profound map" must contain to be worth the operator's recommendation of the MySQL/database skills.

### File 2: `.brain/plans/goals-index.md` (create it; it does not exist yet)
An ordered, check-markable goal index. One goal per row/block, each with:
- an ID (`G1`, `G2`, …), a one-line statement of the goal, the **acceptance predicate as a single runnable command**, and a checkbox.
- Goals MUST be ordered so that each is independently verifiable and none depends on an unstated assumption.
- Each goal must be small enough to be one lane's work, but the index as a whole must cover the whole verbatim.

## How to extract honestly — this is the part that matters
- **Measure before you assert.** For every claim about what exists, check it. Specifically: what generators actually exist and what each one produces; what depends on them; what the fidelity audit and the catalog are used for today; what the current gate status is. Use read-only commands with real timeouts.
- The operator explicitly recommends the **MySQL / general database skills** for the map. Look at whether those skills are available in this environment and say so concretely — if they are, name which ones and what each would contribute. If they are not available, say that plainly rather than pretending; that is a real finding.
- **Do not invent goals the operator did not ask for.** Extract what is there.
- **Do not soften step 1 into a formality.** "Make sure codes are logically sound" is a gate that must be passable-by-evidence. Decide what evidence closes it.
- The removal of generators is irreversible-ish and high blast radius. The index must make the **proof come before the removal**, and must name the rollback. Do not schedule the removal before the proof goal.

## Hard constraints
- Write ONLY those two files, under `.brain/`. Touch nothing else. No source edits, no test edits, no schema edits, no config edits.
- READ-ONLY on everything else. Do NOT run migrations, `bin/generate-mirror-shape.php` in write mode, `teleframe:regenerate`, `migrate:fresh`, `teleframe:backfill`, or `teleframe:daemon`. Do NOT contact Telegram.
- NEVER read `.env` or any file containing credentials, session strings, or access hashes; never print one.
- NEVER `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`. NEVER `git add -A`. Another swarm is working in this same worktree concurrently — do not disturb its files.
- Bound EVERY command with `timeout -k 5 <secs>`. On any provider/network/429/AI-lost error: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop or declare a blocker.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action: your level, goal, and the files you must not touch.

## What to return
1. The mission, in at most 10 lines.
2. The goal index as a compact table: ID · goal · acceptance command · depends on.
3. Your measured findings about what the generators are and what depends on them (this is the part that most needs to be true).
4. Whether the MySQL/database skills are actually available here, named.
5. Anything you could not determine, stated plainly.

I'll start by registering myself, then read the verbatim whole.

Registered. Now fanning out read-only measurement to L2s in parallel (Law 1), while I read the key files myself.

Measured enough. Writing the two deliverables.

Both files written. Nothing else touched; no commits.

## 1. Mission (10 lines)

1. Prove the code is logically sound — `bin/audit-fidelity.php` exits 0 **on MySQL**, not SQLite; blind spots closed; audit wired into CI; Eloquent graph proven traversable behaviourally; whole gate set green on the tree that will lose the generators.
2. Only then remove the generator **scripts**; keep every generated tree committed and hand-maintained, banner removed.
3. TL becomes the only authority — the TL sources and `methods-*.json` already are; `mirror-catalog.json` is **hand-maintained and runtime-loaded, so it is KEEP, never deleted**; `mirror-shape.json` becomes a frozen measurement; `audit-fidelity.php` is **PROMOTED** to a CI gate.
4. Then one map that **supersedes and absorbs** `mirror-relation-graph.md` rather than adding a fourth map.
5. Acceptance of the whole design is clause 6: maintenance cost when Telegram updates.
6. Proof before removal is enforced structurally — G6 is a rehearsal, G7 is the removal.
7. Rollback is named and rehearsed before the commit: tag + scratch-clone byte-identical regeneration.

## 2. Goal index

| ID | Goal | Acceptance command (excerpt) | Depends on |
|---|---|---|---|
| G1 | Fidelity invariant proven on MySQL | `php bin/audit-fidelity.php --engine=mysql --no-write` → `EXIT=0` | — |
| G2 | Auditor blind spots closed (4 parents, 386 columns) | grep `blind parent` → `0` | G1 |
| G3 | Fidelity audit wired into CI, report current | `grep -rq audit-fidelity .github/workflows/` + `--check` → `EXIT=0` | G1,G2 |
| G4 | Eloquent graph proven traversable behaviourally | 3 tests, `TELEFRAME_MYSQL=1` → `EXIT=0` | G1 |
| G5 | Gates green on the losing tree; tree quiescent | `git status --short -- src tests bin composer.json \| wc -l` → `0` | G4 |
| G6 | **REHEARSAL** — survivable + rollback proven | evidence file + `git tag -l teleframe-pre-generator-removal` non-empty | G1–G5 |
| G7 | **REMOVE** scripts; keep output; convert 2 indirect-CI tests; catalog untouched | absence loop → no `STILL PRESENT`, no `CATALOG DELETED` | **G6** |
| G8 | TL still the only authority after removal | `AUDIT=0` + `TL-AUTHORITY-INTACT` | G7 |
| G9 | Profound map, supersedes relation-graph, DB-skill authored | `test -f docs/schema/teleframe-relation-map.md`, ≥6 `## ` | G8 |
| G10 | Map is a checked artifact against the DDL | grep in `tests/` + `phpunit tests/Schema/` → `EXIT=0` | G9 |

## 3. Measured findings about the generators

- **34 files in `bin/`**, 10 of them artifact generators. `bin/regenerate` is a thin console runner over `SchemaRegenerator`; **it does NOT invoke the `generate-*.php` scripts** — the orchestrator of those six is `teleframe:schema-update` → `SchemaAuditCommand::pipelineSteps()`.
- **CI reality:** only `bin/regenerate` runs in CI directly (`regen-gates.yml`, job `regen-idempotence`). Two more run **indirectly via tests**: `generate-relation-graph.php --check` (shard-4, `RelationGraphIsCurrentTest.php:69`) and `generate-endpoint-coverage.php --check` (shard-7). **Six generators are in no CI and no test at all** — four of six have a `--check` mode nobody invokes; `generate-rpc-catalog.php` has no `--check` at all. `generate-mirror-shape.php` is likewise manual-only and needs a live MySQL+SQLite boot.
- **`mirror-catalog.json` is HAND-MAINTAINED** — no `@generated` marker, `generate-mirror-shape.php` contains zero hits for "catalog", no `bin/` script writes it. It is loaded on the **live ingest path** (`UpdateIngestor.php:751`, `MirrorIngesterFactory.php:60,223`, `IngestGateCommand.php:82`) and ships in the dist. **Deleting it breaks ingest.**
- **`mirror-shape.json` IS generated** (`"_generated": "MirrorShape — MEASURED from the shipped DDL"`), 258 tables, and its only producer needs a live MySQL boot. **This is the irreversibility:** after removal, no future migration can refresh it.
- **Fidelity auditor, measured:** `COPYING-GAP=0  STORAGE-TRANSLATION=41  DELIBERATE=0  UNEXPLAINED=10`, **exit 1**. 8 of the 10 are the auditor's *own* blindness (4 blind parents), not schema defects. 386 columns have no derivable TL provenance. **It is in no CI and no composer script**, and its committed report is **stale** (2026-10-08 vs HEAD 2026-10-10).
- **`COPYING-GAP=0` is measured on SQLite and is therefore incomplete** — SQLite cannot measure width or signedness (C1 `NOT MEASURABLE`), which is exactly the class of both C3 defects D-031 found.
- **The relation map already exists:** `docs/schema/mirror-relation-graph.md`, 823 lines, 262 tables, 467 grouped FK constraints, produced by executing all shipped migrations and reflecting with `PRAGMA foreign_key_list`.
- **Correction to a recorded decision:** D-025's "476 FKs, 0 relations" is now **stale** — 765 relation declarations exist across 234 generated and 195 mirror models. D-025's harder half (a declared-but-broken relation returns `null`, indistinguishable from an absent one) still stands.
- **Hazard carried into the mission:** `.brain/superpowers/plans/2026-10-04-fk-structure-continuation.md:461` records an unattributable process that episodically deleted `tf_message_entities` from `mirror-catalog.json`, reverted three times.

## 4. MySQL / database skills — named

**Available, in part.** `database-schema-designer` (`~/.config/opencode/skills/database-schema-designer/SKILL.md`, also in `~/.agents/skills` and `~/.claude/skills`) is the one the operator named. Plus `laravel-conventions`, `laravel-architecture`, `laravel-models`, `laravel-patterns`, `laravel-best-practices`, `laravel-query-builders`, `laravel-convention-auditor`.

**Not available:** there is **no MySQL-specific skill** — nothing named `mysql-*`. And `performing-sqlite-database-forensics`, `helix-query-*` (12) and `omni-db-backups` match a "database" name search and are **not** support for this.

**Engine reality:** MySQL 8.4.11 and Postgres 17.11 installed and listening, but MySQL refuses the OS user and no `postgres:17`/`mysql:8.4` container is running — **so `tests/Pg` (5 files) and `tests/MySql` (16 files) cannot be gates locally.** G1 and G4 must run in CI (`db-tracks.yml`).

## 5. What I could not determine

1. **The MySQL fidelity verdict** — `COPYING-GAP=0` on SQLite is incomplete and I will not vouch for it. G1 exists precisely because of this.
2. **Which gates are green today** — the newest recorded state is 2026-09-21; HEAD is 2026-10-10 with `2026_10_10_*` migrations and an uncommitted migration from a concurrent lane. I read artifacts; I did not run the suite.
3. **Whether the six unexecuted generators' committed output has drifted** — their `--check` modes are never invoked and running them is write-capable.
4. **Whether the 10 `UNEXPLAINED` rows are real defects** — the tool itself says 8 are its own blindness and "may NOT be acted on." I adjudicated none.
5. **Whether `mirror-shape.json` matches a fresh measurement** — requires a live MySQL boot.
6. **`src/Schema/Generated/Models/` ownership is ambiguous** — `generate-mirror-shape.php:320` targets it, but 0 of the 258 files carry its banner and the 247 `Tf*` mirror-shaped files are absent from it.
7. **Whether the two `--check` generators pass right now** — not run; the worktree has concurrent uncommitted migration changes that would change any result.
