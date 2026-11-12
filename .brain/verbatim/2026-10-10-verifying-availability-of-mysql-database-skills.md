You are a CHILD AGENT at level L2. You own ONE narrow task: PROVE whether database/MySQL skills are actually available in this environment. You are STRICTLY READ-ONLY — do not create, edit, or delete any file. No `git add/commit/push/checkout/stash/reset`. Never read `.env`.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

BOUND EVERY COMMAND with `timeout -k 5 <secs> <cmd>`.

## THE CLAIM TO TEST
An operator recommended using "MySQL or in general data base skills so you can make it [the relation/data-structure map] profound". We must state PLAINLY whether such skills exist here and name them. Do not pretend. Do not invent.

## DO THIS
1. Enumerate the available skills directories. Look at:
   - `/home/me/.config/opencode/skills/`
   - `/home/me/.agents/skills/`
   - `/home/me/.claude/skills/`
   - any `.claude/skills`, `.config/opencode/skills`, `.opencode/skills` inside /home/me/Documents/projects/teleframe
   - any project-local `.brain/superpowers/` skills
   List directory names only (one line each), then FILTER for anything matching (case-insensitive): `mysql`, `database`, `db`, `sql`, `schema`, `postgres`, `sqlite`, `prisma`, `eloquent`, `laravel`, `migration`, `index`, `query`.
   For each MATCH, read its SKILL.md (or front-matter only — just enough) and report: exact path, exact skill name, its one-line description, and what it would CONTRIBUTE to authoring a relational map of a Telegram MTProto mirror schema (tables, keys, indexes, normalization, query patterns).
2. Also check whether the agent runtime itself advertises skills: report if there is any `opencode.json`/`.opencode/opencode.json` skill config, or an `skills` key listing available skills. Read it if present.
3. Check what DB tooling is ACTUALLY installed and usable locally (read-only checks only — `--version` / `--help`, NEVER connect to a server, NEVER run migrations): `command -v mysql mysqld mariadb psql sqlite3 docker`. For each found, report its version. Note explicitly whether a MySQL/Postgres SERVER is reachable or whether only the client exists (you may run `command -v` and `docker ps` — `docker ps` is read-only).
4. Report whether the repo's own DB-related test tracks exist: `ls tests/Pg tests/MySql` in /home/me/Documents/projects/teleframe, and name the test files. This tells us whether a real-engine proof is even possible locally.
5. Note the phpstan/composer dev dependencies relevant to DB schema work from composer.json `require-dev` (just the names).

## WHAT TO RETURN (dense, no preamble)
- Verdict line: `SKILLS AVAILABLE: YES/NO` and `DB SERVER REACHABLE: YES/NO/UNKNOWN`.
- Table of every matching skill: name | path | one-line contribution to a relational map.
- Table of DB tooling: binary | present? | version.
- tests/Pg and tests/MySql file listing (names only, with counts).
- composer require-dev DB-related packages.
- A plain, honest statement: would using these skills be "recommended by the operator and available", "recommended but NOT available", or "available in part"? Name exactly which part.

I'll investigate systematically, read-only.

**SKILLS AVAILABLE: YES** (DB/schema skills present; no MySQL-specific skill) · **DB SERVER REACHABLE: YES for clients+servers on localhost, but NOT verified usable** (3306 & 5432 listen; MySQL refused auth for the `me` OS user — no usable credential path verified)

## Matching skills (all paths verified; front-matter read)

| Skill | Path | Contribution to a relational map of the MTProto mirror |
|---|---|---|
| `database-schema-designer` | `/home/me/.config/opencode/skills/database-schema-designer/SKILL.md` | **The core one.** Normalization (1NF→3NF), indexing strategy, constraint design, migration patterns, perf. Directly authors tables/keys/indexes for `tf_*`. |
| `laravel-convention-auditor` | `/home/me/.config/opencode/skills/laravel-convention-auditor/SKILL.md` | Verifies a model's inferred table actually has a migration; catches name-vs-path and table-name drift. Runnable script. |
| `laravel-conventions` | `/home/me/.config/opencode/skills/laravel-conventions/SKILL.md` | N+1 prevention, transactions, enum casting, API-resource boundaries — the correctness rules the thin laravel-* skills omit. |
| `laravel-architecture` | `/home/me/.agents/skills/laravel-architecture/SKILL.md` | Domain-first boundaries incl. migrations, models, cross-layer seams — decides whether the map is per-domain or one big schema. |
| `laravel-patterns` | `/home/me/.config/opencode/skills/laravel-patterns/SKILL.md` | Eloquent ORM relations + resource/queue patterns; relation-definition conventions. |
| `laravel-best-practices` | `/home/me/.agents/skills/laravel-best-practices/SKILL.md` | N+1/query performance, model & migration rules (explicit trigger on "Eloquent queries"). |
| `laravel-models` | `/home/me/.agents/skills/laravel-models/SKILL.md` | **Relationships, casts, custom builders, accessors** — the relation half of the map (hasMany/belongsTo wiring). |
| `laravel-query-builders` | `/home/me/.agents/skills/laravel-query-builders/SKILL.md` | Typed reusable queries, filter composition, relationship constraints — query-pattern column. |
| `laravel-security` | `/home/me/.config/opencode/skills/laravel-security/SKILL.md` | Eloquent safety (mass-assignment, query injection) — relevant to mirror ingestion. |
| `laravel-tdd` | `/home/me/.config/opencode/skills/laravel-tdd/SKILL.md` | Test strategy for the schema work; pairs with tests/Pg + tests/MySql tracks. |
| `laravel-testing` | `/home/me/.agents/skills/laravel-testing/SKILL.md` | Feature/DB assertions, factories, datasets — how to prove the map. |
| `laravel-verification` | `/home/me/.config/opencode/skills/laravel-verification/SKILL.md` | env checks + verification loop before merge. |
| `laravel-dtos` / `laravel-enums` / `laravel-actions` | `.agents/skills/…` | DTO boundaries, backed-enum storage columns (status enums in the mirror), action classes. Secondary. |
| `performing-sqlite-database-forensics` | `/home/me/.agents/skills/…/SKILL.md` | **Not useful here** — SQLite B-tree/WAL forensics, not schema design. |
| `helix-query-*` (12 skills), `omni-db-backups` | `.agents/skills/helix-query-*/`, `omni-db-backups` | **Not useful** — HelixDB graph query DSL / OmniRoute SQLite lifecycle. No relational-schema value. |
| `firecrawl-developer-index`, `firecrawl-research-index` | `.agents/skills/` | Name-matched on "index" only; web research, not DB. |

**Runtime config:** `/home/me/.config/opencode/opencode.json:146-150` — `"skills": { "paths": ["/home/me/.agents/skills"] }`, and `"permission": { "skill": "allow" }` (line 187). So `.agents/skills` is the **loaded** set; `.config/opencode/skills` and `.claude/skills` exist on disk but are outside the declared `skills.paths`. `database-schema-designer` is in **all three** roots, so it is loadable either way.

## DB tooling

| Binary | Present | Version |
|---|---|---|
| `mysql` | yes `/usr/bin/mysql` | 8.4.11-0ubuntu0.26.04.1 |
| `mysqld` | yes `/usr/sbin/mysqld` | 8.4.11-0ubuntu0.26.04.1 (systemd unit **active**,127.0.0.1:3306 LISTEN) |
| `mariadb` | **no** | — |
| `psql` | yes `/usr/bin/psql` | 17.11 (Ubuntu pgdg 24.04); 127.0.0.1:5432 LISTEN |
| `sqlite3` | yes | 3.46.1 |
| `docker` | yes | 28.1.1 |

`docker ps` (read-only) shows **no mysql/postgres container running**; `docker images` has `mysql:8.4` cached. So no `postgres:17`/`mysql:8.4` service container as the AGENTS.md gate expects. `mysqladmin ping` → `Access denied for user 'me'@'localhost' (using password: NO)` — server is up, credential is the blocker (and `.env` is off-limits per instructions).

## Test tracks (real-engine proof possible)

`tests/Pg` — **5 files**: `DeferredFkTest.php`, `FullMirrorPgTest.php`, `PgTestCase.php`, `SavedStarGiftsKeyRetypeOnPgTest.php`, `StoreTfTablesPgTest.php`

`tests/MySql` — **16 files**: `MySqlTestCase.php`, `MysqlTrackIsReachableTest.php`, plus 14 proof tests — `BackfillCrawlReachesMessageIdOneOnMysqlTest`, `CuratedDialMigratesOnMysqlTest`, `DropFalseSiblingForeignKeyOnMysqlTest`, `EveryClassifiedEndpointIngestsOnMysqlTest`, `ForeignKeysAreEnforcedOnMysqlTest`, `PolymorphicRelationsResolveThroughTfPeersOnMysqlTest`, `TfBotFamilyFkOnMysqlTest`, `TfBytesColumnsAreUnboundedOnMysqlTest`, `TfChannelParticipantsFamilyFkOnMysqlTest`, `TfChannelsFamilyFkOnMysqlTest`, `TfDialogFiltersFamilyFkOnMysqlTest`, `TfSavedStarGiftsFamilyFkOnMysqlTest`, `TfUsersFamilyFkOnMysqlTest`, `UpdateDifferencesMiscFamilyFkOnMysqlTest`.

These require `TELEFRAME_PG=1` / `TELEFRAME_MYSQL=1` + reachable servers — both tracks are gated on credentials not held here.

## composer require-dev (DB/schema-relevant)

`orchestra/testbench` (^10||^11 — Laravel app harness for migrations), `phpunit/phpunit` ^12, `fakerphp/faker` ^1.23 (factories/seed data), `phpstan/phpstan` ^1.10||^2.0 + `spaze/phpstan-disallowed-calls` ^4.14 (static checks incl. the zero-regex rule), `laravel/pint` ^1.13, `mockery/mockery` ^1.6, `nunomaduro/collision` ^8, `spatie/laravel-ignition` ^2.4, `predis/predis` ^3.6, `aws/aws-sdk-php` ^3.395, `chillerlan/php-qrcode` ^6.
No DB-driver dev packages: PDO drivers come via `ext-pdo` + the host app's config; no `doctrine/dbal` (so no cross-engine schema diff tooling).

## Plain statement

**Recommended by the operator and available — in part, and the part is large.**

- **Available and directly on-point:** `database-schema-designer` (normalization, indexes, constraints, migrations) plus the Laravel stack (`laravel-conventions`, `laravel-architecture`, `laravel-models`, `laravel-patterns`, `laravel-best-practices`, `laravel-query-builders`, `laravel-convention-auditor`). These are enough to author a thorough relation/data-structure map.
- **Not available:** there is **no MySQL-specific skill** — nothing named `mysql-*`. MySQL-specific knowledge would have to come from the MySQL 8.4 client/`--help` or the `tf_*FkOnMysqlTest` files themselves.
- **Available but irrelevant:** the `helix-query-*` family, `omni-db-backups`, `performing-sqlite-database-forensics` (graph/DB-forensics, not relational schema design). A search for "database skills" returns them; they should not be counted as support.
- **Caveat on runtime loading:** only `/home/me/.agents/skills` is in the configured `skills.paths`; `laravel-convention-auditor`, `laravel-conventions`, `laravel-patterns`, `laravel-security`, `laravel-verification`, `laravel-tdd` live *only* under `.config/opencode/skills` and may not be auto-loadable without a path change. `database-schema-designer` exists in all three roots, so it is safe.
- **Real-engine verification is not available right now:** both DB servers are listening but no working credential path was verified (MySQL denied the OS user), and no `postgres:17`/`mysql:8.4` service container is running — so `tests/Pg` and `tests/MySql` cannot currently be run as gates.
