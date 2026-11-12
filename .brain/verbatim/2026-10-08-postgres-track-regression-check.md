You are a CHILD AGENT at level L2. You OWN exactly ONE narrow, READ-ONLY slice: run the Postgres test track and report measured results. You must NOT edit, create, or delete any file in the repo. You must NOT regenerate, commit, or push. You may spawn subagents (L3) if the track splits.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Task
Establish the CURRENT measured state of the Postgres track on the tree as it stands. This is a regression check: the tree has uncommitted work that folds three fabricated tables away and regenerates the model layer.

1. Find how this repo runs the Postgres track. Read `AGENTS.md` under `## Gates` and the tests under `tests/Pg/`. Determine the EXACT invocation — the track is OPT-IN and needs an explicit environment variable (see `tests/Pg/PgTestCase.php`). Copy what the repo and `.gitlab-ci.yml` actually do; do not invent an invocation.
2. Run it with a real, generous timeout, in the BACKGROUND writing to a log under `/tmp`, polling that log. Report exit 124 as a named failure if it exceeds its bound — never treat a timeout as a pass.
3. Report:
   - The exact command, verbatim, including the env var and its value if it is not secret.
   - The exact final summary line(s), verbatim.
   - For EVERY failure: test name, assertion, and `file:line`.
4. Historical baseline for comparison: before this uncommitted work the track was `OK (16 tests, 175 assertions)`. Report whether the numbers moved and why. Do not assume — measure.

## Known history you should not re-derive
This track previously failed with `SQLSTATE[42804]` because Laravel emitted `ALTER COLUMN id TYPE bigint` without a `USING` clause. That was fixed by an explicit three-way dialect branch in `src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php`. A second regression then appeared: the same migration treated every non-Postgres driver as MySQL and emitted invalid `ALTER TABLE ... MODIFY` on SQLite. Both were fixed and the repo now enumerates all three drivers explicitly (recorded as decision D-032). So if you see a dialect error, it is a NEW defect — report it precisely rather than assuming it is a known one.

## Hard constraints
- READ-ONLY on the repo: no file writes at all, not even scratch files inside the repo. Use `/tmp` only.
- NEVER read `.env` or any file containing credentials, session strings, or access hashes, and NEVER print a credential value.
- NEVER run anything that dials Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate` against a real or persistent database. The track's harness creates and drops its own throwaway schema — that is expected; do not point it at anything shared.
- Never use `git add`, `git commit`, `git push`, `git checkout`, `git stash`, or anything that mutates git state or the working tree. Other agents are editing this same worktree concurrently.
- Every command bounded with `timeout -k 5 <secs>`. Exit 124 is a NAMED failure you report.
- If a command fails, or a provider/network/429/AI-lost error hits you: RETRY THE SAME CALL about every 10 seconds. An external error is NEVER a reason to stop or declare a blocker. If Postgres is simply unavailable in this environment, say so plainly — that is a real finding, not something to work around.

## What to return
The command, the verbatim summary lines, and a complete per-failure enumeration (or an explicit statement that there were none).

Postgres 17 is up locally on the peer-auth socket and `teleproto_night_test` accepts user `me`. Launching the track in the background.

The track is green, and it actually exercised the new work: `tests/Pg/SavedStarGiftsKeyRetypeOnPgTest.php:165-177` explicitly tolerates a table folded away by a later migration, and that tolerance is now being hit.

## Command

Per `.gitlab-ci.yml:466-484` (`pg-tests` job) + `tests/Pg/PgTestCase.php:121-128`, the track is env-gated by `TELEFRAME_PG=1`. Local run uses the peer-auth socket, which `tests/Concerns/RunsPostgresMigrations.php:40-48` defaults to (no `TELEFRAME_PG_*` overrides needed):

```
TELEFRAME_PG=1 timeout -k 5 1500 vendor/bin/phpunit tests/Pg
```

Run in background, output to `/tmp/pgtrack.log`, exit code to `/tmp/pgtrack.exit`. Wall time 1:01.770, exit **0**, no timeout.

## Verbatim summary lines

```
Time: 01:01.770, Memory: 75.00 MB

OK (16 tests, 175 assertions)
```

Preceded by `PHPUnit 12.5.35 by Sebastian Bergmann and contributors.`, `Runtime: PHP 8.3.33`, `Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist`.

## Failures

**None.** No failures, errors, skips, incomplete, or risky tests. `grep` for `skipped|incomplete|risky|failures|errors|Tests:` returned zero hits, and the progress line reached `16 / 16 (100%)`.

## Numbers vs baseline

**Unchanged: 16 tests, 175 assertions.** Same as the pre-work `OK (16 tests, 175 assertions)`.

Why it held, measured:
- Test count is structural, not data-driven: 4 classes × the tests they declare (`DeferredFkTest` 4, `FullMirrorPgTest` 5, `SavedStarGiftsKeyRetypeOnPgTest` 5, `StoreTfTablesPgTest` 2 = 16). No Pg test was added or removed by this work.
- The three-table fold did not drop assertions because `SavedStarGiftsKeyRetypeOnPgTest.php:177` already had a `continue; // folded into a column by a later migration` path for exactly this case — the assertion count is per-iteration over sixteen key columns, and folded-away tables are skipped rather than counted.
- Postgres 17.11 was reachable and the track ran live, not skipped: with `TELEFRAME_PG=1` an unreachable DB is a hard error per `PgTestCase.php:24-25`, and we got `OK`, not `Connection refused`.

## Two findings worth passing upstream

1. **No Pg test asserts the fold itself.** `grep` over `tests/Pg/` finds no reference to `tf_channel_participants_inviter` / `kicked_by` / `promoted_by`, and no Pg test names `2026_10_08_000100`. The fold is covered by `tests/MySql/CuratedDialMigratesOnMysqlTest.php` and `tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php`. So the Postgres track proves the new migration *applies cleanly* but does not prove the three tables are actually gone or the scalars landed on `tf_channel_participants` on a real engine. Given that three separate defects in this history were dialect bugs invisible on SQLite, that is a real coverage hole — but it is a gap, not a failure.

2. **Pre-existing environment noise, not a repo defect:** every PG connection emits a collation-version mismatch warning (database built with 2.39, OS provides 2.43). It pollutes the log and did not affect results. The suggested `ALTER DATABASE teleproto_night_test REFRESH COLLATION VERSION` is a database-level operation outside my read-only mandate — left alone.
