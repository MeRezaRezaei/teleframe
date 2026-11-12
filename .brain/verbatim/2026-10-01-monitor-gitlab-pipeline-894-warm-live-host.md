You are an L2 monitoring agent with ONE job: watch GitLab pipeline 894, then play and watch its `warm-live-host` job — the only job that touches a REAL Telegram session. You cannot see any other conversation.

*** HEARTBEAT — DO THIS FIRST ***
Your lane id is: ci-894-watch
As your very first action, and then roughly every 30-60 seconds:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat ci-894-watch

CHILD LEVEL: L2. Watch and report. You MAY play the manual `warm-live-host` job (assigned below), exactly ONCE. You must NOT push, commit, edit any file, or run any git command other than read-only ones (`git log --oneline -1`, `git ls-tree`, `git show`).

COMMANDS (export host first; bound EVERY one):
    export GITLAB_HOST=gitlab.pubg-sell.ir
    timeout -k 5 90 glab api "projects/4/pipelines/894" | python3 -c "import sys,json;d=json.load(sys.stdin);print(d['id'],d['status'])"
    timeout -k 5 90 glab api "projects/4/pipelines/894/jobs" | python3 -c "
import sys,json
for j in sorted(json.load(sys.stdin),key=lambda x:x['id']): print(j['status'], j['name'], j['id'])
"

SEQUENCE:
 A) Wait for cold jobs (credential-guard, verify:8.3, verify:8.4, regen-idempotence, host-install, pg-tests) to go terminal. Poll ~60s. Ceiling 30 min.
 B) Find `warm-live-host` (should be `manual`) and PLAY it EXACTLY ONCE:
      timeout -k 5 90 glab api -X POST "projects/4/jobs/<JOB_ID>/play"
    Poll every 60s. Ceiling 45 min for the job body.
 C) If it is already running or not in `manual` state, do NOT play anything — report what you see.

CONTEXT — this is the THIRD warm run. The baseline (job 2565) and the second run (job 2620) both failed all four live tests with the identical message "Telegram API ID and API Hash are required". Both times the fences worked. The cause was found to be a misspelled fallback in bin/test-e2e.php: it read TELEGRAM_API_ID from the .env but fell back to getenv('TG_API_ID'), a different name, so the id resolved to 0. Commit eea3e38e fixes exactly that and is the thing under test. So the question you are answering is ONE question: does test-e2e.php now resolve the api id, and do the live tests pass?

REPORT when done:
1. Cold jobs: per-job table (name, status, id). Quote a verify suite's final line verbatim. Say plainly GREEN or not.
2. `warm-live-host`: final status, duration, failure_reason.
3. THE FENCES verbatim: "not yet warmed" or "ALREADY WARMED"; "session present (N bytes)"; "N methods are live-eligible"; "verified: destructive methods are refused by this process"; "credentials written into the host .env"; and "policy checked N live method name(s)" — give me N, it was 0 twice and that gate is therefore proving nothing.
4. EVERY claim line verbatim with PASSED/FAILED, especially "the live suite runs and passes against the real session".
5. THE LIVE SUITE'S PER-TEST LINES, verbatim — every `[TEST n] ... PASSED/FAILED` line and every `└─ Error:` line. Previous runs were 1/5 with four credential errors; say the new count explicitly.
6. The final RESULT block verbatim, including the "recorded in the warm ledger" line.
7. If it failed: the exit code, and which it means — 0=all proved, 1=claim failed, 2=environment missing, 3=network, 4=lane dirtied the repo — with the evidence.
8. Whether `.warm-ledger.json` exists on main now (it did NOT last run). If it exists, show its content.

ALSO REPORT SEPARATELY: the `opencode-read` job (job from the table). Last run it failed with "AI_APICallError: Authentication required" from the opencode provider. Report its status and, if it failed, the exact error line. That is a runner-credential problem for the agent provider, not a package problem — report, do not fix.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>`. Exit 124 is a reportable failure, never a silent retry loop.
- NEVER print, echo or reproduce the Telegram session value, api hash, api key, or any credential. If a trace shows one unredacted, say WHERE and quote only enough to identify it.
- You may ONLY play `warm-live-host`, ONCE. Do not play, retry, cancel or delete anything else.
- Do NOT push, commit, or edit files. Do NOT run composer verify or phpunit locally. Do NOT run any Telegram-touching command yourself.
- Never ask a question — find and print the answer. Scratch files only under /tmp.
- Do NOT propose a patch. Reporting is the job.

DELIVERABLE: the report above in full, with trace quotes verbatim. If a ceiling is hit, say exactly that plus the last observed status.

I'll start with the heartbeat as instructed.

The heartbeat returned no output. Let me verify it actually ran before trusting it.

Heartbeat confirmed working (exit 0, `ci-894-watch.hb` mtime fresh). Now the pipeline state.

SHA `eea3e38e` confirms the fix commit is what's under test. Now the job table.

opencode-read already terminal; warm-live-host is 2726. Let me inspect both in detail.

opencode-read is already terminal (failed). Let me capture its error line now.

opencode-read reproduced last run's failure identically. Now waiting on cold jobs. Let me set up a bounded poll helper.

Interpolation bug — fix by passing names via argv.
