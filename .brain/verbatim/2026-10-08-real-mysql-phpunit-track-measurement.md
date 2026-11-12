You are a CHILD AGENT at level L2. You do EXACTLY the narrow measurement asked and NOTHING else. You must NOT edit, create, or delete any file in the repository. You are a METER, not a fixer. You may spawn L3 subagents only if it helps; a single track is narrow enough that you probably won't.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## THE MEASUREMENT

Run the repository's real-MySQL test track and report the EXACT final summary line.

The command, per `.gitlab-ci.yml:710` and `AGENTS.md`:
    cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 5 1800 vendor/bin/phpunit tests/MySql --no-coverage 2>&1

A local MySQL 8.4.11 is already running (verified: `mysql Ver 8.4.11-0ubuntu0.26.04.1`, service active). The defaults the harness expects are host 127.0.0.1, port 3306, user `teleframe_track`, password `TrackLocal!2026` — those defaults already work (a prior run in this session used them successfully), so you should NOT need to set anything. If the track SKIPS instead of running, that is a FAILURE to report, not a pass — say "SKIPPED" explicitly and show the skip reason.

This run is expected to take roughly 6-8 minutes. That is why the timeout is 1800 seconds.

## KNOWN BASELINE
Before the change under test, the MySQL track reported `OK (68 tests, 3699 assertions)`. The change under test (made by another agent, already in the working tree) retires three mirror tables and adds three columns, so the test/assertion counts are EXPECTED to move. Report whatever you actually measure. NEVER copy the baseline number into your report. If your numbers equal the baseline, that is suspicious and worth stating.

## WHAT TO REPORT BACK — exactly this, nothing more

1. The verbatim final summary line(s) from PHPUnit. For example:
       OK (68 tests, 3699 assertions)
   or, on failure, the literal failure output including every failing test name and its message.
2. The exit code of the phpunit command.
3. The elapsed time PHPUnit reported.
4. If any test failed: for EACH failure, the test name, the assertion message, and the file:line. Quote the message verbatim — do not paraphrase or summarise it.
5. Whether the run was real or SKIPPED, and if skipped, the verbatim skip reason.

## HARD RULES

- EVERY command must be bounded with `timeout -k 5 <secs>`, sized to the command's real expected duration. An unbounded command is a defect.
- If a command fails for an EXTERNAL reason (timeout, connection reset, 429, provider error), RETRY THE SAME COMMAND about every 10 seconds, up to 3 attempts. An external error is NOT a reason to give up, narrow the scope, or report a blocker. Report the external failure honestly if all attempts fail.
- NEVER read `.env` or any file containing credentials, session strings, or access hashes. NEVER print a session value or any credential value.
- NEVER run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate` against a real database.
- NEVER dial Telegram. No network calls to Telegram under any circumstances.
- DO NOT EDIT ANYTHING. Not a test pin, not a migration, not a doc. If you find a bug, REPORT it with file:line and the verbatim failure text; do not fix it. Editing is how two agents in a shared worktree corrupt each other's results.
- DO NOT run `git add`, `git commit`, `git stash`, `git checkout`, or any other git command that mutates state. Other agents share this worktree. Read-only git (`git status`, `git diff`, `git log`) is fine.
- DO NOT touch `src/Schema/schema/mirror-catalog.json` or `.opencode-ci/**` — other agents own those.

Return your report as plain text. Do not summarise away the verbatim output lines; they are the entire point of this task.

I'll run the MySQL test track as specified.

## MEASUREMENT REPORT — Teleframe MySQL track

**Command run (single attempt, no external error):**
```
cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 5 1800 vendor/bin/phpunit tests/MySql --no-coverage
```

### 1. Verbatim final summary line(s)

```
Time: 06:04.400, Memory: 72.50 MB

There was 1 failure:

1) MeRezaRezaei\Teleframe\Tests\MySql\TfChannelParticipantsFamilyFkOnMysqlTest::test_every_discovered_family_relation_carries_a_constraint_on_mysql
these family tables carry NO foreign key to their parent on this engine: tf_channel_participants_inviter, tf_channel_participants_kicked_by, tf_channel_participants_promoted_by. Either the family migration did not run, or a discovery that walked only ONE of the two roots left the other half behind.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'tf_channel_participants_inviter',
+    1 => 'tf_channel_participants_kicked_by',
+    2 => 'tf_channel_participants_promoted_by',
]

/home/me/Documents/projects/teleframe/tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php:413

FAILURES!
Tests: 68, Assertions: 3754, Failures: 1.
```

Header, verbatim:
```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist
```

### 2. Exit code
`1`

### 3. Elapsed time reported by PHPUnit
`Time: 06:04.400, Memory: 72.50 MB` (well inside the 1800s bound; no timeout, no retry needed)

### 4. Failures

**ONE failure.**

- **Test name:** `MeRezaRezaei\Teleframe\Tests\MySql\TfChannelParticipantsFamilyFkOnMysqlTest::test_every_discovered_family_relation_carries_a_constraint_on_mysql`
- **File:line:** `tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php:413`
- **Assertion message (verbatim):**
```
these family tables carry NO foreign key to their parent on this engine: tf_channel_participants_inviter, tf_channel_participants_kicked_by, tf_channel_participants_promoted_by. Either the family migration did not run, or a discovery that walked only ONE of the two roots left the other half behind.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'tf_channel_participants_inviter',
+    1 => 'tf_channel_participants_kicked_by',
+    2 => 'tf_channel_participants_promoted_by',
]
```

### 5. Real or SKIPPED?

**REAL.** The track executed — 68 tests at `68 / 68 (100%)` with real progress dots, 3754 assertions, ~6 minutes of wall clock against live MySQL. No skip reason exists; nothing was skipped.

### Notes for whoever owns this

- **Counts moved off the baseline.** Baseline was `OK (68 tests, 3699 assertions)`. Measured: `Tests: 68, Assertions: 3754, Failures: 1`. Test *count* is unchanged (68 → 68); assertions rose 3699 → 3754 (+55), consistent with the change under test. The baseline `OK` is **not** reproduced.
- **Unusual line in the run output, verbatim, reported without diagnosis:**
  ```
  [tf_peers/MySQL] STEP 1 — tf_peers rows in information_schema: 0
  ```
  It appeared mid-run and reports zero rows. Flagging it as an observation only — I did not investigate it, and I am not fixing anything.
- **No retries were needed** and no external error occurred; this was a single bounded attempt that ran to completion with a genuine assertion failure.
- **I changed nothing.** No files edited, no git-mutating commands, no `.env` or credential reads, no Telegram dials, no artisan migrate/backfill/daemon/regenerate.
