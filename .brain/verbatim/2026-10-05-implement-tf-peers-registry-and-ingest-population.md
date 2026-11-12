You are lane `TF-PEERS`, level **L1**, in the Teleframe repo at `/home/me/Documents/projects/teleframe`.

FIRST ACTION (before reading anything else): append one row to `docs/agent-registry.md` in the existing table format:
`| TF-PEERS | L1 | Phase 4.3 — the polymorphic peer registry, and proof the ingest path populates it | src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php + tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php + tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php | <UTC timestamp> | running |`

## THE GOAL
Phase 4 Task 4.3 of `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`: create a `tf_peers` registry so the **polymorphic** relation set becomes constrainable instead of merely excused.

Measured on this tree: **71 tables carry a polymorphic `{base}_type` + `{base}_id` pair.** One FOREIGN KEY cannot branch on a type int, so these are the relations `MirrorRelationPlan::polymorphic()` classifies and excuses with the reason "a single FOREIGN KEY cannot branch on a type int. The structural fix is a `tf_peers` registry that both arms point at; until it ships this relation is unenforced and a join across it can return nothing."

You do NOT commit. The orchestrator's integrator lane commits everything.

## ⚠️ THE HAZARD THAT MAKES THIS TASK FAIL IF RUSHED — READ TWICE
> A registry that is never populated turns every existing join into an FK violation — the database stops accepting real Telegram data, which is the **opposite** of the operator's requirement that it "insert without error". **So: Step 1 is PROVE THE REGISTRY IS POPULATED BEFORE YOU CONSTRAIN ANYTHING AGAINST IT.**

**YOUR SCOPE IS THE REGISTRY AND ITS POPULATION ONLY.** Specifically:
- **IN SCOPE:** create the `tf_peers` table; make the ingest path write a registry row for every distinct `(peer_type, peer_id)` it encounters; prove that with a test on SQLite and on real MySQL.
- **OUT OF SCOPE: adding foreign keys from the 71 polymorphic tables onto `tf_peers`.** That is explicitly a follow-on, one family at a time, each with a green ingest test first. **You must NOT add those FKs.** If you find yourself wanting to, that is the trap the plan warns about. Land the registry, prove it is populated, report the population count, and stop there. Leave `MirrorRelationPlan::polymorphic()` excuses exactly as they are — every relation not yet routed through `tf_peers` must keep naming its mechanism, because the anti-rot gate asserts the excuse EXISTS and cannot tell whether it is still TRUE.

## DERIVE, NEVER TRANSCRIBE
- The polymorphic population and its reasons come from `MirrorRelationPlan::polymorphic()` — **but note a sibling lane `MRP-LEG-FIX` is concurrently editing `src/Schema/Mirror/MirrorRelationPlan.php`.** Do NOT edit that file, do NOT assume its current output is final, and do NOT block on it. Read it read-only if you need it; if you need a count, take it and label it "as of this tree state".
- The peer shapes the wire produces are in `tests/Ingest/Concerns/HasNestedUpdateFixtures.php` (the `peerChannel#channel_id` and `peerUser#user_id` conventions) and `tests/Ingest/Concerns/HasEndpointFixtures.php`. Read both.
- Where the peer discriminator is derived from today is `src/Schema/Mirror/MirrorTableResolver.php` and `src/Schema/Mirror/MirrorFactWriter.php`. **A sibling lane is ALSO editing those two files right now.** Read them, do not edit them; if your registry must hook the same seam, **report the required hook precisely (file, method, what to call and with what) rather than editing a file another lane owns.** Coordinate by report, not by collision.

## THE TABLE SHAPE
- `tf_peers(account_id, peer_type, peer_id, …)` — the primary key must be the triple, since that is the identity a polymorphic arm actually has.
- **Every shape comes from executing the shipped migrations, never from a hand-written table list.** Read `src/Schema/Mirror/MirrorTableResolver.php` for how sibling tables are declared and follow the same Blueprint helper conventions the other mirror-fact migrations use (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) — verify their real signatures by reading the migrations.
- The 265 tenant FKs from commit `7dd07b4a` (`src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`) target **`telegram_accounts.user_id`**, not `id`. Your table carries `account_id`, so it needs the same tenant FK, discovered the same way (by executed schema, not a transcribed list).
- Migration stem: `2026_10_04_001000_create_tf_peers_table.php`. **Stems 000800 through 000900 are TAKEN by nine concurrent FK-family lanes** — if 001000 is taken, take the next free stem and say so.

## TDD — THE RED STEP IS NOT OPTIONAL
1. Write `tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php` FIRST, with the population assertion at its centre: ingest a realistic fixture carrying several peer shapes, then read the registry back and assert **one row per distinct `(peer_type, peer_id)` in the payload**. Confirm it is **red** (the table does not exist / nothing is written) before implementing. A test that was supposed to be red and came back green guards nothing.
2. Create the migration, hook the ingest path, re-run: green.
3. **Prove the gate bites:** move YOUR migration to `/tmp/`, confirm the test goes red, move it back. Paste both outputs.

## MySQL IS MANDATORY FOR THE TABLE, NOT FOR THE FKs
```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_peers timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php
```
**You use `tf_peers` and nobody else may** — `MySqlTestCase::dropAndCreateMysqlDatabase()` DROPS whatever name it is given, and ten lanes share one scratch server. Scratch account `teleframe_track`@`127.0.0.1`, throwaway password committed in `tests/Concerns/RunsMysqlMigrations.php`; `sudo mysql` works over the socket; MySQL 8.4.11 on 127.0.0.1:3306. **Never read `.env`. Never print a session value or a real credential.**

Write the MySQL gate with a **control half**: the same insert twice — once with `SET SESSION foreign_key_checks = 0` (must LAND) and once at 1 (must RAISE, asserting MySQL's own **1452** from `$e->errorInfo[1]`, the driver slot, never the SQLSTATE slot) — for your table's own tenant FK.

**A lane named `MYSQL-HARNESS-REPAIR` is concurrently fixing two measured defects in the shared harness** (the dial is applied twice because `migrationPaths()` returns the migrations dir PLUS the two entity files that also live inside it → `1050 Table already exists`; and the scratch grant is database-scoped so a per-lane DB name is refused with `1142 ALTER command denied`). If you hit either, that is the KNOWN concurrent defect, NOT your table: record it, verify your SQLite half, and **retry your MySQL half at the end**. Never work around it by editing `tests/MySql/MySqlTestCase.php` or `tests/Concerns/**`.

## FILES YOU OWN (and only these)
- `src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php` (new)
- `tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php` (new)
- `tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php` (new)
- **plus, if and only if the ingest hook cannot live in a file you own: report the exact required change and DO NOT make it.**
- your own row in `docs/agent-registry.md`

**Do NOT touch any other file.** In particular do NOT touch `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the dial pins — single-file hot spot, integrator owns them), `docs/schema/mirror-relation-graph.md` (generated; D-012 — never regenerate from a dirty tree), `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorTableResolver.php`, `src/Schema/Mirror/MirrorRelationPlan.php`, or any stem 000800–000900. Do not run `git add`, `git commit`, `git stash`, `git checkout --`, or `git clean` — twenty lanes share this worktree.

## GLOBAL CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report.
- Never `markTestSkipped` to reach green. Never weaken an assertion. Never delete a test. If an existing test encodes a defect, fix the FIXTURE and record why in its docblock.
- **ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.**
- D-010: a hand-fixed instance proves the sweep was INCOMPLETE.
- D-013: every number you publish carries the command that produced it.

## REPORT BACK (paste real output)
- The `tf_peers` shape you shipped and where every column came from (derived, not transcribed).
- **The measured registry population after ingesting a multi-peer-shape fixture**: how many distinct `(peer_type, peer_id)` in the payload, how many rows in the registry, and the command that proved they match.
- **The polymorphic population count** and where you read it from, labelled "as of this tree state".
- RED before / GREEN after, verbatim.
- Migration-removal control output.
- MySQL verbatim summary line, which error code your refusal observed, from which slot.
- **The exact ingest-path hook you needed, if you could not land it** — file, method, what to call and with what — so the integrator can wire it.
- Explicit confirmation that you added NO foreign keys from the 71 polymorphic tables onto `tf_peers`.
- Anything that contradicts this task description — say so plainly.

I'll start with the registration row, then read the context.

Registered. Now let me read the context in parallel.
