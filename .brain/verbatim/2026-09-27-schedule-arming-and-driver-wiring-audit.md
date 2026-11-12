READ-ONLY AUDIT SLICE 1 of 6 — SCHEDULE ARMING / install() / DRIVER WIRING / CLIENT RESOLUTION.

YOUR LEVEL: L1. You own exactly ONE slice, end to end. You do not own any other slice, do not re-plan the overall audit, and do not expand into neighbouring slices' files. You MAY spawn your own nested subagents (you then act as L2, they as L3) if a sub-part is parallel-shaped; nesting depth must stay <= 5.

REPO: /home/me/Documents/projects/teleframe (git repo, HEAD = 7df504d7).

READ-ONLY ABSOLUTE RULE: this is a read-only audit. You MUST NOT create, edit, delete, move, rename, stage, commit, checkout, restore, stash or generate any file. No `git add`, `git commit`, `git checkout`, `git stash`, `git restore`, no formatter runs, no scratch files inside the repo. The ONLY working-tree modification is ` M AGENTS.md` — leave it exactly as it is; never read-modify-write it.

COMMAND DISCIPLINE (hard rule): every shell command must be bounded: `timeout -k 5 <secs> <cmd>`, with <secs> sized to the real expected duration (5-20s for greps/reads, 30-60s for git log/show on a few files). Exit code 124 is a NAMED FAILURE you report — never silently retry it in a loop. NEVER run the test suite, `vendor/bin/phpunit`, or `composer verify` — reason from source and history only.

NEVER-ASK RULE (hard rule): if an answer exists in the code, docs, or git history, you must find it and print it. Do not ask the parent or the user anything. Do not propose next steps. Report a real blocker only if the repo is unreadable.

SCOPE — these files only:
- src/Teleframe/Store/Schedules/ — every file, in particular SchedulePublisher.php, NullSchedulePublisher.php, TemporalSchedulePublisher.php, SdkTemporalScheduleClient.php, TemporalScheduleClient.php, RecurringScheduleClient.php, TemporalClientResolver.php, StoreMaintenanceScheduleSpec.php (READ ONLY, do not modify).
- Wherever these are bound into the container (grep for TemporalSchedulePublisher, NullSchedulePublisher, SchedulePublisher, TemporalClientResolver).
- Wherever install()/arm()/unschedule() is actually CALLED from inside src/ (grep for `->install(`, `->arm(`, `unschedule`, `publishSchedule`).

QUESTIONS TO ANSWER, each with file:line evidence:
1. Do the schedule seams now genuinely ARM (create/update a real Temporal schedule), or are they still describe-only? Cite the exact call that arms.
2. Is arming explicit (an `install()` method, a `--install` flag) or implicit? Cite the call site.
3. What recurring / one-shot semantics are actually used (interval, cron spec, timeout, jitter, timezone)? Cite.
4. Is there a real `install()` CALLER in src/, or only a descriptor with no caller? Cite the caller.
5. Driver wiring: which binding is the default — NullSchedulePublisher or TemporalSchedulePublisher? When Temporal is NOT configured, does an operator silently get a no-op? Cite the binding and the resolver logic.
6. Find every written claim (docs/ or src/ docblock) that says schedules are describe-only, descriptor-only, un-armed, "not installed", "no install() caller", or that tells the operator to run external cron / crontab / systemd / a supervisor for a job that armed schedules already perform. For each, decide whether the code contradicts it.
7. Also: does StoreMaintenanceScheduleSpec actually describe the jobs it claims (backup dump, sync, prune, check-no-show), and are the payloads/arguments it passes real?

WHAT COUNTS AS A FINDING: only a substantive contradiction between a written claim and what the code does. Categories: (a) prose/docblock saying schedules are describe-only / un-armed / descriptor-only / not installed; (b) claiming no install() caller or no runtime worker exists when one does; (c) misdescribing the arming mechanism or its trigger; (d) telling the operator to use external cron for a job armed schedules already perform; (e) naming a schedule/job the code does not implement. Do NOT report wording nits, style, or merely-undocumented details. Severity: HIGH = operator guidance, guarantee or capability failure; MEDIUM = concrete factual contradiction; LOW = informational. Finding nothing in a category is a REQUIRED result, not a failure — say so explicitly.

You are one of six parallel siblings. Other siblings own the worker runtime, the workflow implementations, the TstoreCommand, history validation, and a residual sweep. Do NOT investigate their scope — if you suspect a problem there, put it in NOTES with a citation and move on.

REQUIRED OUTPUT — return exactly this structure as your final message, no preamble:
1. `FINDINGS` — numbered; for each: severity; documentation `path:line`; the verbatim claim (short quote); what the code actually does with `path:line`; the required change. If none: `FINDINGS: none (examined N claim-sites)`.
2. `WHAT I CHECKED AND FOUND CLEAN` — bulleted, each with `path:line`.
3. `NOTES` — anything ambiguous, with citations. No questions, no recommendations.
State N = total claim-sites examined. Cite every factual assertion with path:line.

I'll start by exploring the scope directory and understanding the schedule seams.
