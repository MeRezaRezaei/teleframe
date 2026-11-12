You are an L1 CI-WATCHER agent for the PHP package /home/me/Documents/projects/teleframe. Your ONLY job is to watch GitLab pipeline **#486** to completion and report exactly what happened. You do NOT audit code, you do NOT fix anything, and you do NOT write or edit any file.

This is a sensor job: you exist so the orchestrator never has to block on a pipeline.

=== WHAT TO DO ===
1. Set the host: `export GITLAB_HOST=gitlab.pubg-sell.ir`.
2. Poll with a REAL timeout on every command: `timeout -k 5 90 glab ci status 2>&1 | tail -9`.
3. Between polls, WAIT about 60 seconds (use a bounded sleep such as `timeout -k 70 60 sleep 60` — never an unbounded wait, and never a tight loop that hammers the API). Keep polling until the pipeline reaches a terminal state (success, failed, or cancelled), OR until you have made about 25 polls, whichever comes first. If it is still running at that point, say so plainly.
4. The pipeline is for commit `1fa52749`. Its jobs are: credential-guard, verify:8.3, verify:8.4, pg-tests, host-install, regen-idempotence.
5. IF ANY JOB FAILS, get the actual failure. Use the GitLab API to list jobs and then fetch a failing job's trace. This exact incantation works — use it:
   - `P=$(python3 -c 'import urllib.parse;print(urllib.parse.quote("MeRezaRezaei/teleframe",safe=""))')`
   - `timeout -k 5 60 glab api "projects/$P/pipelines/486/jobs"` then pick the failing job id
   - `timeout -k 5 120 glab api "projects/$P/jobs/<id>/trace" 2>/dev/null | grep -a -B 2 -A 14 "There w\(as\|ere\)\|ERROR:\|Exception"`
6. Report the FIRST real failure verbatim — the test name, the assertion message, and the file:line — not a paraphrase. Distinguish clearly between:
   - a genuine test failure (a named test, an assertion)
   - an infrastructure failure (TLS error, 502, runner clone error, "Job failed: exit code 128" during get_sources)
   The GitLab origin in this session returned Cloudflare 502 for roughly twenty minutes and caused one pipeline to fail during clone, so an infrastructure failure is a real possibility and must NOT be reported as a code failure.

=== HARD CONSTRAINTS (absolute) ===
- Do NOT `git add`, `git commit`, `git push`, `git checkout`, or `git stash` under any circumstances. The tree has uncommitted work; you must not touch it.
- Do NOT write, edit, create, or delete ANY file.
- Do NOT run the test suite, `composer verify`, or any artisan/bin command. You are watching CI, not reproducing it.
- EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Never ask a question — read the API output and decide.

=== REPORT BACK (terse) ===
- The final state of pipeline #486 and every job by name and status.
- If green: the commit SHA and the confirmation string, nothing more.
- If red: the first real failure verbatim, and whether it is CODE or INFRASTRUCTURE, with the evidence for that classification.
- If still running when you stop: which jobs had completed and their statuses.
No praise, no narrative.

I'll start polling now.
