You are an L4 read-only HARNESS DISCOVERY agent (parent: L3 `decomposition-footprint`, repo /home/me/Documents/projects/teleframe).

LEVEL CONTRACT: You are L4. You OWNE exactly one thing: a precise, quoted map of HOW to boot the repo's Postgres mirror schema in a scratch database and drive one synthetic `messages.channelMessages` update through the REAL ingest path. You MUST NOT edit ANY file, MUST NOT create any file in the repo, MUST NOT run git add/commit/checkout/stash/revert. You MAY write throwaway probe scripts under /tmp/codeg-acp/3871141-aca4a881/opencode/ ONLY (never in the repo). You MUST NOT create or drop any database named anything other than `tf_footprint_<random>` — concurrent agent lanes drop each other's databases, so NEVER touch a shared/default database name. Actually, to be safe: DO NOT create or drop ANY database at all. Just REPORT the exact procedure; a sibling lane will execute it.

CRITICAL: the repo working tree is DIRTY and other agents are editing it right now. Never modify anything in the repo.

INVESTIGATE AND REPORT, WITH REAL QUOTED OUTPUT (file:line and actual code you read):

1. `tests/Concerns/RunsPostgresMigrations.php` — read it fully. How does it connect? Which env vars (`TELEFRAME_PG`, `TELEFRAME_PG_DSN`, `DB_*`, …)? What exactly does it migrate and into what connection? Quote the connection/migrate code.

2. `tests/Pg/PgTestCase.php` — read it fully. What does a Pg test class get? Is there a base TestCase it extends, and what bootstrap (Orchestra Testbench? a phpunit bootstrap? a testbench.yaml? a TestCase in tests/) sets up the Laravel app so `src/Laravel/Console/*` artisan commands and Eloquent are usable? Give the exact class chain and the exact file paths. Quote the class declaration lines.

3. `tests/Pg/FullMirrorPgTest.php` — read it. This is likely the closest existing analogue to what I need: does it already write message facts into Postgres? Does it construct a realistic `message`/`update` shape? QUOTE the fixture/helper it uses to build a message update — that is the single most valuable thing you can give me. Show me the actual constructor calls and the array keys, verbatim, so I can reuse them.

4. Find how the real ingest path is entered. Read `src/Teleframe/Ingest/UpdateIngestor.php` — report: its constructor signature, the public method that takes one update and writes it (name + signature + line), and around lines 780-840 report what it does with key children (the purge-and-rewrite). Quote it.

5. Read `src/Schema/Mirror/MirrorFactWriter.php::write()` — report its exact signature, what type the first argument is, and how it chooses the table. Report whether there is any seam/hook/interface I could decorate to COUNT which table it writes (e.g. does it call `$connection->table(...)`, `DB::table(...)`, an Eloquent model, or a query-builder method? are those resolvable/overridable via a container binding?). This determines whether I can count tables by decorating. Quote the actual write statements.

6. Report whether `MirrorFactWriter` is constructed via a container binding (search `src/Laravel/MirrorIngesterFactory.php` and `src/Laravel/TeleframeServiceProvider.php`) — quote the binding lines. This tells me whether I can swap in a counting subclass at runtime.

7. Check `phpunit.xml` / `phpunit.xml.dist` for the testsuite names and any `TELEFRAME_PG` gating, and report whether `vendor/` is installed (does `vendor/bin/phpunit` exist?). Quote the relevant config.

METHOD RULES: every command bounded with `timeout -k 5 <secs> <cmd>` (30s for reads, 60s for php probes). Exit 124 is a NAMED FAILURE you report.

NEVER FABRICATE. If something does not exist, say UNDETERMINED / DOES NOT EXIST. Do not invent a class name or a method signature — if you state one, you read it.

RETURN: the numbered findings above, each with real quoted code and `file:line`, plus every command you ran with its exit code, plus a final section "EXACT RECIPE" giving the shortest concrete sequence of steps to (a) create scratch db `tf_footprint_<rand>`, (b) migrate the mirror schema into it, (c) instantiate the real UpdateIngestor with a counting decorator on MirrorFactWriter, (d) feed it one synthetic channel post, (e) count distinct tables written. Be honest if any step is not achievable and say exactly which one.

I'll investigate systematically, reading each file fully and reporting with real quoted output.

TL scheme file missing at the expected path — that's critical for the decomposer. Verifying.

Counting-connection seam proven. Now the decisive end-to-end probe on in-memory sqlite (no PG, no DB file).

The `--path` array needed `array_values()`. Now the full end-to-end probe.

The `$config['name']` key was the missing piece. Full end-to-end now.

Both counting methods proven. Let me verify the PG path viability without creating a database.

All findings verified. Writing the report.

Report complete. Full findings at `/tmp/codeg-acp/3871141-aca4a881/opencode/probe/REPORT.md`. Summary of what matters:

## The four things you asked for that I could prove

**1. `MirrorFactWriter` is `final` — a counting subclass is NOT achievable.** `src/Schema/Mirror/MirrorFactWriter.php:269`, reflection-confirmed `isFinal() === true`. There is also **no container binding**: `TeleframeServiceProvider` never names it, and all three construction sites are inline (`UpdateIngestor.php:703`, `MirrorIngesterFactory.php:64` and `:229` — the last two inside `static` methods). Probe output: `container_bound_MirrorFactWriter=false`.

**2. But the CONNECTION is the seam, and I proved counting works.** `write(ConnectionInterface $db, array $rows)` (`:638`) writes via `$db->table($table)->upsert([$row], $primary)` (`:1435`). `UpdateIngestor:703` passes `DB::connection()`, so `DatabaseManager::extend()` + `purge()` swaps it for a `Connection` subclass. Real run: **22 distinct tables** for the `updateNewMessage` fixture, **4** for `messages.channelMessages`.

**3. ⚠️ You must filter to writes, not count `table()` calls.** `writeUpdate()` fires **18 unconditional DELETEs** across `UPDATE_CHILD_TABLES` *before* any INSERT (`deleteUpdateChildren()`, `:1110-1119`). Real numbers: 43 SQL statements = 10 INSERT + 18 DELETE. Distinct INSERT tables: **8** vs 22 tables touched. On PG just query `pg_stat_user_tables.n_tup_ins`.

**4. `messages.channelMessages`' `channels:` vector is NOT mirrored** by `UpdateIngestor` — only messages. `FullMirrorPgTest:141-145` says so explicitly. Channel sidecars need `MirrorIngesterFactory`/`MirrorNestedSourceWalker`, a different entry point.

## Three gotchas that each cost me a failed run

1. Config must be set **after** `Testbench::create()`, not in the `$resolvingCallback` (runs before config loads).
2. `$config['name'] = $name` inside the `extend()` closure is **mandatory** — otherwise `DatabaseManager.php:204` raises `Undefined array key "driver"`.
3. `'--path' => array_values($paths)` — raw `migrationPaths()` throws `TypeError` at `Migrator.php:581`.

## On your DB constraint

I created and dropped **nothing**. For (a) I recommend the schema route over a database anyway — verified read-only that user `me` can `CREATE SCHEMA`, and it's exactly what `RunsPostgresMigrations` does. The `CREATE DATABASE` variant is **untested by me**; I can't claim it works.

**The one step I did not execute** is the PG-specific connection construction in (c). The *mechanism* is proven on sqlite, but handing a raw PDO bypasses `PostgresConnector` — so the config's `search_path` will not be honoured and you must `SET search_path` yourself. I flagged that inline.
