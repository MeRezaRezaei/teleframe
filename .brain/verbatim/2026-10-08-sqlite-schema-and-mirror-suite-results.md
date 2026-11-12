You are a CHILD AGENT at level L2. You do EXACTLY the narrow measurement asked and NOTHING else. You must NOT edit, create, or delete any file in the repository. You are a METER, not a fixer. You may spawn L3 subagents to split the two suites if useful.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## THE MEASUREMENT

Run these two SQLite-backed suites and report the EXACT final summary line of each:

    cd /home/me/Documents/projects/teleframe && timeout -k 5 1800 vendor/bin/phpunit tests/Schema --no-coverage 2>&1
    cd /home/me/Documents/projects/teleframe && timeout -k 5 1800 vendor/bin/phpunit tests/Mirror --no-coverage 2>&1

Run them SEQUENTIALLY, not in parallel — both boot the full 57-file shipped migration dial on in-memory SQLite and running them at once makes the timings meaningless.

Known baseline for reference: the `tests/Mirror` schema gates reported `OK (206 tests, 2754 assertions)` after an earlier change. The change under test (already in the working tree, made by another agent) retires three mirror tables (`tf_channel_participants_inviter`, `tf_channel_participants_kicked_by`, `tf_channel_participants_promoted_by`) and adds three columns (`inviter_id`, `kicked_by`, `promoted_by`) to `tf_channel_participants`. Counts are EXPECTED to move.

These suites are large — expect several minutes each. That is why the timeouts are 1800 seconds.

## WHAT TO REPORT BACK — exactly this, nothing more

For EACH of the two suites:
1. The verbatim final summary line, e.g. `OK (206 tests, 2754 assertions)` or `FAILURES!`.
2. Exit code of that phpunit command.
3. Elapsed time PHPUnit reported.
4. For EVERY failing test: test name, the assertion message VERBATIM (do not paraphrase), and file:line.
5. Any "risky", "skipped", or "incomplete" counts, with the reason PHPUnit gave.

If a failure is clearly caused by a hardcoded count/constant that legitimately moved because three tables were retired, say so — but STILL quote it verbatim. Do not fix it.

NEVER copy the baseline numbers into your report. Report only what you measured.

## HARD RULES

- EVERY command must be bounded with `timeout -k 5 <secs>`. An unbounded command is a defect.
- If a command fails for an EXTERNAL reason (timeout, OOM, provider error), RETRY THE SAME COMMAND about every 10 seconds, up to 3 attempts. An external error is NOT a reason to narrow scope, abandon a suite, or declare a blocker.
- NEVER read `.env` or any file containing credentials, session strings, or access hashes. NEVER print a session value.
- NEVER run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate` against a real database.
- NEVER dial Telegram.
- DO NOT EDIT ANYTHING — no test pins, no migrations, no docs. Two agents share this worktree and an edit from you corrupts another agent's measurement. Report bugs with file:line and verbatim text instead.
- DO NOT run any git command that mutates state (`git add`, `commit`, `stash`, `checkout`). Read-only git is fine.
- DO NOT touch `src/Schema/schema/mirror-catalog.json` or `.opencode-ci/**` — other agents own those.

Return plain text. The verbatim summary lines and verbatim failure messages are the entire point of this task.

I'll run the two suites sequentially as a pure meter.
