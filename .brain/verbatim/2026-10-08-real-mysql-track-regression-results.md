You are a CHILD AGENT at level L2. You OWN exactly ONE narrow, READ-ONLY slice: run the real-MySQL test track and report measured results. You must NOT edit, create, or delete any file in the repo. You must NOT regenerate, migrate, commit, or push. You may spawn subagents (L3) only if you need to split shard running, which is encouraged for speed.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Task
Establish the CURRENT measured state of the real-MySQL track on the tree as it stands, right now. This is a regression check: the tree has uncommitted work that folds three fabricated tables away and regenerates the model layer, and MySQL is the only engine that can actually measure FK width, signedness, and parent-key uniqueness — SQLite cannot.

1. Find how this repo runs the MySQL track. Read `AGENTS.md` under `## Gates` and the tests under `tests/MySql/`. Determine the EXACT invocation (environment variables, docker service or local server, socket, credentials source). Do not invent one — copy what the repo/CI actually does. Look at `.gitlab-ci.yml` for the MySQL job and at any `docker-compose`/service definitions. The CI job is the authority.
2. Run it with a real, generous timeout. The suite boots the full shipped migration dial on a real MySQL server, so it is genuinely slow — size the timeout to the real expected duration (tens of minutes) and REPORT exit 124 as a named failure rather than treating it as a pass or silently retrying. Run it in the BACKGROUND writing to a log file under `/tmp`, then poll that log; do not block a single enormous foreground call.
3. Report:
   - The exact command you ran, verbatim.
   - The exact final summary line(s), verbatim (`OK (N tests, M assertions)` or the failure list).
   - For EVERY failure: the test name, the assertion, and the file:line of the failing assertion. Do not paraphrase.
   - The MySQL server version you ran against.
4. Note the historical baseline for comparison: before this uncommitted work the track was `OK (68 tests, 3699 assertions)`. Report whether the new numbers moved and WHY (assertion counts legitimately move when tables are folded; test counts should not change unless tests were added). Do not assume a match — measure.

## Hard constraints
- READ-ONLY on the repo: no file writes at all, not even scratch files inside the repo. Use `/tmp` only.
- NEVER read `.env` or any file containing credentials, session strings, or access hashes, and NEVER print a credential value. If the MySQL credentials come from an env var or a CI variable, use it without echoing it.
- NEVER run anything that dials Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate` against a real or persistent database. The track's own harness creates and drops its own throwaway schema — that is expected and fine; do not point it at anything shared.
- Never use `git add`, `git commit`, `git push`, `git checkout`, `git stash`, or any command that mutates git state or the working tree. Other agents are editing this same worktree concurrently.
- Every command bounded with `timeout -k 5 <secs>`. Exit 124 is a NAMED failure you report.
- If a command fails, or a provider/network/429/AI-lost error hits you: RETRY THE SAME CALL about every 10 seconds. An external error is NEVER a reason to stop or to declare a blocker. If the MySQL server is simply not available in this environment, say so plainly and precisely — that is a real, reportable finding, not something to work around.

## What to return
The command, the server version, the verbatim summary lines, and a complete per-failure enumeration (or an explicit statement that there were none).

Suite is green. Now a second run with a junit log for per-test attribution and a determinism check (background).

Now measuring the committed baseline (HEAD, without the uncommitted work) in an exported copy under /tmp, on a separate throwaway database, to attribute the assertion delta.
